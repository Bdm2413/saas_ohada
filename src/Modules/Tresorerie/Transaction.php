<?php
/**
 * ComptaSaaS OHADA - Modèle Transaction de Trésorerie
 */

namespace ComptaSaaS\Modules\Tresorerie;

use ComptaSaaS\Core\Model;

class Transaction extends Model
{
    protected string $table = 'transactions_tresorerie';

    protected array $fillable = [
        'compte_bancaire_id',
        'date_operation',
        'date_valeur',
        'type',
        'categorie',
        'reference',
        'libelle',
        'montant',
        'tiers_id',
        'statut',
        'ecriture_id',
        'source',
        'fichier_import',
        'ligne_import',
        'rapproche',
        'date_rapprochement'
    ];

    /**
     * Obtenir les transactions d'un compte
     */
    public function getByCompte(int $compteBancaireId, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $sql = "SELECT t.*, pt.raison_sociale as tiers_nom
                FROM {$this->table} t
                LEFT JOIN plan_tiers pt ON t.tiers_id = pt.id
                WHERE t.compte_bancaire_id = ?";
        $params = [$compteBancaireId];

        if ($dateDebut) {
            $sql .= " AND t.date_operation >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND t.date_operation <= ?";
            $params[] = $dateFin;
        }

        $sql .= " ORDER BY t.date_operation DESC, t.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Obtenir les transactions non imputées
     */
    public function getNonImputees(?int $compteBancaireId = null): array
    {
        $sql = "SELECT t.*, cb.libelle as compte_libelle, cb.type as compte_type
                FROM {$this->table} t
                JOIN comptes_bancaires cb ON t.compte_bancaire_id = cb.id
                WHERE t.statut = 'Non imputé'";
        $params = [];

        if ($compteBancaireId) {
            $sql .= " AND t.compte_bancaire_id = ?";
            $params[] = $compteBancaireId;
        }

        $sql .= " ORDER BY t.date_operation DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Importer des transactions depuis un fichier Excel/CSV
     */
    public function importerFichier(int $compteBancaireId, array $lignes, string $fichier): array
    {
        $importees = 0;
        $doublons = 0;
        $errors = [];

        try {
            $this->db->beginTransaction();

            foreach ($lignes as $index => $ligne) {
                try {
                    // Validation minimum
                    $dateOp = $ligne['date_operation'] ?? $ligne['date'] ?? null;
                    if (empty($dateOp)) {
                        $errors[] = "Ligne " . ($index + 1) . ": Date manquante";
                        continue;
                    }

                    // Détecter le type et montant
                    $montant = 0;
                    $type = 'Decaissement';

                    if (isset($ligne['montant_entree']) && $ligne['montant_entree'] > 0) {
                        $type = 'Encaissement';
                        $montant = (float) $ligne['montant_entree'];
                    } elseif (isset($ligne['montant_sortie']) && $ligne['montant_sortie'] > 0) {
                        $type = 'Decaissement';
                        $montant = (float) $ligne['montant_sortie'];
                    } elseif (isset($ligne['credit']) && (float)$ligne['credit'] > 0) {
                        $type = 'Encaissement';
                        $montant = abs((float) str_replace([' ', ','], ['', '.'], $ligne['credit']));
                    } elseif (isset($ligne['debit']) && (float)$ligne['debit'] > 0) {
                        $type = 'Decaissement';
                        $montant = abs((float) str_replace([' ', ','], ['', '.'], $ligne['debit']));
                    } elseif (isset($ligne['montant'])) {
                        $montant = abs((float) str_replace([' ', ','], ['', '.'], $ligne['montant']));
                        $type = isset($ligne['type']) && $ligne['type'] === 'credit' ? 'Encaissement' : 'Decaissement';
                    }

                    if ($montant <= 0) {
                        $errors[] = "Ligne " . ($index + 1) . ": Montant invalide";
                        continue;
                    }

                    $reference = $ligne['reference'] ?? '';
                    $dateFormatted = date('Y-m-d', strtotime($dateOp));

                    // Vérifier les doublons
                    if (!empty($reference) && $this->existeDeja($compteBancaireId, $dateFormatted, $reference, $montant)) {
                        $doublons++;
                        continue;
                    }

                    $this->create([
                        'compte_bancaire_id' => $compteBancaireId,
                        'date_operation' => $dateFormatted,
                        'date_valeur' => isset($ligne['date_valeur']) ? date('Y-m-d', strtotime($ligne['date_valeur'])) : null,
                        'type' => $type,
                        'categorie' => $ligne['categorie'] ?? null,
                        'reference' => $reference,
                        'libelle' => $ligne['libelle'] ?? $ligne['description'] ?? 'Import',
                        'montant' => $montant,
                        'statut' => 'non_imputee',
                        'source' => 'Import',
                        'fichier_import' => $fichier,
                        'ligne_import' => $index + 1
                    ]);

                    $importees++;
                } catch (\Exception $e) {
                    $errors[] = "Ligne " . ($index + 1) . ": " . $e->getMessage();
                }
            }

            $this->db->commit();

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }

        return [
            'importees' => $importees,
            'doublons' => $doublons,
            'errors' => $errors,
            'total' => count($lignes)
        ];
    }

    /**
     * Imputer une transaction (créer l'écriture comptable)
     */
    public function imputer(int $transactionId, array $lignesEcriture): ?int
    {
        $transaction = $this->find($transactionId);
        if (!$transaction || $transaction['statut'] === 'Imputé') {
            return null;
        }

        // Récupérer le compte bancaire
        $compteBancaire = $this->db->fetchOne(
            "SELECT * FROM comptes_bancaires WHERE id = ?",
            [$transaction['compte_bancaire_id']]
        );

        if (!$compteBancaire) {
            throw new \Exception("Compte bancaire non trouvé");
        }

        try {
            $this->db->beginTransaction();

            // Déterminer le journal
            $journal = match($compteBancaire['type']) {
                'Banque' => 'BQE',
                'Caisse' => 'CAI',
                'MobileMoney' => 'MOM',
                default => 'OD'
            };

            // Générer le numéro d'écriture
            $annee = date('Y', strtotime($transaction['date_operation']));
            $prefix = strtoupper($journal) . '-' . $annee . '-';
            $result = $this->db->fetchOne(
                "SELECT numero_ecriture FROM ecritures WHERE numero_ecriture LIKE ? ORDER BY id DESC LIMIT 1",
                [$prefix . '%']
            );
            $sequence = 1;
            if ($result) {
                preg_match('/(\d+)$/', $result['numero_ecriture'], $matches);
                $sequence = ((int) ($matches[1] ?? 0)) + 1;
            }
            $numeroEcriture = $prefix . str_pad($sequence, 6, '0', STR_PAD_LEFT);

            // Créer l'écriture
            $ecritureId = $this->db->insert('ecritures', [
                'numero_ecriture' => $numeroEcriture,
                'date_ecriture' => $transaction['date_operation'],
                'journal' => $journal,
                'libelle' => $transaction['libelle'],
                'reference_piece' => $transaction['reference'],
                'montant_total' => $transaction['montant'],
                'statut' => 'Brouillon',
                'source_type' => 'transaction',
                'source_id' => $transactionId
            ]);

            // Créer les lignes
            // Ligne 1 : Compte de trésorerie
            $this->db->insert('lignes_ecriture', [
                'ecriture_id' => $ecritureId,
                'compte' => $compteBancaire['compte_comptable'],
                'libelle' => $transaction['libelle'],
                'debit' => $transaction['type'] === 'Encaissement' ? $transaction['montant'] : 0,
                'credit' => $transaction['type'] === 'Decaissement' ? $transaction['montant'] : 0
            ]);

            // Lignes de contrepartie
            foreach ($lignesEcriture as $ligne) {
                $this->db->insert('lignes_ecriture', [
                    'ecriture_id' => $ecritureId,
                    'compte' => $ligne['compte'],
                    'libelle' => $ligne['libelle'] ?? $transaction['libelle'],
                    'debit' => $transaction['type'] === 'Decaissement' ? ($ligne['montant'] ?? $transaction['montant']) : 0,
                    'credit' => $transaction['type'] === 'Encaissement' ? ($ligne['montant'] ?? $transaction['montant']) : 0,
                    'tiers_id' => $ligne['tiers_id'] ?? null
                ]);
            }

            // Mettre à jour la transaction
            $this->update($transactionId, [
                'statut' => 'Imputé',
                'ecriture_id' => $ecritureId
            ]);

            $this->db->commit();

            return $ecritureId;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Calculer le solde d'un compte
     */
    public function calculerSolde(int $compteBancaireId, ?string $dateFin = null): float
    {
        $compte = $this->db->fetchOne(
            "SELECT solde_initial FROM comptes_bancaires WHERE id = ?",
            [$compteBancaireId]
        );

        $soldeInitial = (float) ($compte['solde_initial'] ?? 0);

        $sql = "SELECT
                    COALESCE(SUM(CASE WHEN type = 'Encaissement' THEN montant ELSE 0 END), 0) as encaissements,
                    COALESCE(SUM(CASE WHEN type = 'Decaissement' THEN montant ELSE 0 END), 0) as decaissements
                FROM {$this->table}
                WHERE compte_bancaire_id = ?";
        $params = [$compteBancaireId];

        if ($dateFin) {
            $sql .= " AND date_operation <= ?";
            $params[] = $dateFin;
        }

        $result = $this->db->fetchOne($sql, $params);

        return $soldeInitial + ($result['encaissements'] ?? 0) - ($result['decaissements'] ?? 0);
    }

    /**
     * Statistiques de trésorerie
     */
    public function getStatsPeriode(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "1=1";
        $params = [];

        if ($dateDebut) {
            $where .= " AND date_operation >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND date_operation <= ?";
            $params[] = $dateFin;
        }

        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as nb_operations,
                COALESCE(SUM(CASE WHEN type = 'Encaissement' THEN montant ELSE 0 END), 0) as total_encaissements,
                COALESCE(SUM(CASE WHEN type = 'Decaissement' THEN montant ELSE 0 END), 0) as total_decaissements,
                COUNT(CASE WHEN statut = 'Non imputé' THEN 1 END) as non_imputees
             FROM {$this->table}
             WHERE {$where}",
            $params
        ) ?: [];
    }

    /**
     * Obtenir les transactions par statut
     */
    public function getByStatut(string $statut, ?int $compteBancaireId = null, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $sql = "SELECT t.*, cb.nom as compte_nom, cb.type as compte_type, cb.compte_comptable
                FROM {$this->table} t
                JOIN comptes_bancaires cb ON t.compte_bancaire_id = cb.id
                WHERE 1=1";
        $params = [];

        if ($statut) {
            $sql .= " AND t.statut = ?";
            $params[] = $statut;
        }

        if ($compteBancaireId) {
            $sql .= " AND t.compte_bancaire_id = ?";
            $params[] = $compteBancaireId;
        }

        if ($dateDebut) {
            $sql .= " AND t.date_operation >= ?";
            $params[] = $dateDebut;
        }

        if ($dateFin) {
            $sql .= " AND t.date_operation <= ?";
            $params[] = $dateFin;
        }

        $sql .= " ORDER BY t.date_operation DESC, t.id DESC";

        // Transformer le résultat pour ajouter montant_entree et montant_sortie
        $results = $this->db->fetchAll($sql, $params);

        return array_map(function($row) {
            $row['montant_entree'] = $row['type'] === 'Encaissement' ? $row['montant'] : 0;
            $row['montant_sortie'] = $row['type'] === 'Decaissement' ? $row['montant'] : 0;
            return $row;
        }, $results);
    }

    /**
     * Effectuer un virement interne entre comptes
     */
    public function virementInterne(
        int $compteSourceId,
        int $compteDestinationId,
        float $montant,
        string $date,
        string $libelle,
        int $userId
    ): array {
        if ($compteSourceId === $compteDestinationId) {
            throw new \Exception("Les comptes source et destination doivent être différents.");
        }

        if ($montant <= 0) {
            throw new \Exception("Le montant doit être supérieur à zéro.");
        }

        try {
            $this->db->beginTransaction();

            // Créer la transaction de sortie (source)
            $transactionSortieId = $this->create([
                'compte_bancaire_id' => $compteSourceId,
                'date_operation' => $date,
                'type' => 'Decaissement',
                'categorie' => 'virement_interne',
                'reference' => 'VI-' . date('YmdHis'),
                'libelle' => $libelle,
                'montant' => $montant,
                'statut' => 'non_imputee',
                'source' => 'Manuel'
            ]);

            // Créer la transaction d'entrée (destination)
            $transactionEntreeId = $this->create([
                'compte_bancaire_id' => $compteDestinationId,
                'date_operation' => $date,
                'type' => 'Encaissement',
                'categorie' => 'virement_interne',
                'reference' => 'VI-' . date('YmdHis'),
                'libelle' => $libelle,
                'montant' => $montant,
                'statut' => 'non_imputee',
                'source' => 'Manuel'
            ]);

            // Récupérer les comptes pour l'écriture
            $compteSource = $this->db->fetchOne("SELECT * FROM comptes_bancaires WHERE id = ?", [$compteSourceId]);
            $compteDest = $this->db->fetchOne("SELECT * FROM comptes_bancaires WHERE id = ?", [$compteDestinationId]);

            // Créer l'écriture comptable de virement interne
            $journal = 'OD'; // Opérations diverses pour virements internes
            $annee = date('Y', strtotime($date));
            $prefix = $journal . '-' . $annee . '-';

            $result = $this->db->fetchOne(
                "SELECT numero_ecriture FROM ecritures WHERE numero_ecriture LIKE ? ORDER BY id DESC LIMIT 1",
                [$prefix . '%']
            );
            $sequence = 1;
            if ($result) {
                preg_match('/(\d+)$/', $result['numero_ecriture'], $matches);
                $sequence = ((int) ($matches[1] ?? 0)) + 1;
            }
            $numeroEcriture = $prefix . str_pad($sequence, 6, '0', STR_PAD_LEFT);

            // Créer l'écriture
            $ecritureId = $this->db->insert('ecritures', [
                'numero_ecriture' => $numeroEcriture,
                'date_ecriture' => $date,
                'journal' => $journal,
                'libelle' => $libelle,
                'montant_total' => $montant,
                'statut' => 'Brouillon',
                'source_type' => 'virement_interne',
                'created_by' => $userId
            ]);

            // Ligne débit : compte destination
            $this->db->insert('lignes_ecriture', [
                'ecriture_id' => $ecritureId,
                'compte' => $compteDest['compte_comptable'],
                'libelle' => $libelle,
                'debit' => $montant,
                'credit' => 0
            ]);

            // Ligne crédit : compte source
            $this->db->insert('lignes_ecriture', [
                'ecriture_id' => $ecritureId,
                'compte' => $compteSource['compte_comptable'],
                'libelle' => $libelle,
                'debit' => 0,
                'credit' => $montant
            ]);

            // Mettre à jour les transactions
            $this->update($transactionSortieId, ['statut' => 'imputee', 'ecriture_id' => $ecritureId]);
            $this->update($transactionEntreeId, ['statut' => 'imputee', 'ecriture_id' => $ecritureId]);

            $this->db->commit();

            return [
                'transaction_sortie_id' => $transactionSortieId,
                'transaction_entree_id' => $transactionEntreeId,
                'ecriture_id' => $ecritureId
            ];

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Vérifier si une transaction existe déjà (détection de doublons)
     */
    public function existeDeja(int $compteBancaireId, string $date, string $reference, float $montant): bool
    {
        $result = $this->db->fetchOne(
            "SELECT id FROM {$this->table}
             WHERE compte_bancaire_id = ? AND date_operation = ? AND reference = ? AND montant = ?
             LIMIT 1",
            [$compteBancaireId, $date, $reference, $montant]
        );

        return $result !== null;
    }
}
