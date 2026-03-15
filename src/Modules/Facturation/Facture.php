<?php
/**
 * ComptaSaaS OHADA - Modèle Facture
 */

namespace ComptaSaaS\Modules\Facturation;

use ComptaSaaS\Core\Model;

class Facture extends Model
{
    protected string $table = 'factures';

    protected array $fillable = [
        'numero',
        'type',           // facture, avoir
        'date_facture',
        'date_echeance',
        'client_id',
        'objet',
        'conditions_paiement',
        'devise',
        'taux_change',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'montant_regle',
        'statut',         // brouillon, envoyee, partiel, payee, annulee
        'notes',
        'devis_id',
        'bon_commande_id',
        'ecriture_id',
        'created_by'
    ];

    /**
     * Générer le prochain numéro de facture
     */
    public function genererNumero(string $type = 'facture'): string
    {
        $prefix = $type === 'avoir' ? 'AV' : 'FA';
        $annee = date('Y');
        $prefixComplet = $prefix . '-' . $annee . '-';

        $result = $this->db->fetchOne(
            "SELECT numero FROM {$this->table}
             WHERE numero LIKE ? AND type = ?
             ORDER BY id DESC LIMIT 1",
            [$prefixComplet . '%', $type]
        );

        if ($result) {
            preg_match('/(\d+)$/', $result['numero'], $matches);
            $sequence = ((int) ($matches[1] ?? 0)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefixComplet . str_pad($sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Créer une facture avec ses lignes
     */
    public function creerAvecLignes(array $entete, array $lignes): ?int
    {
        try {
            $this->db->beginTransaction();

            // Générer le numéro si non fourni
            if (empty($entete['numero'])) {
                $entete['numero'] = $this->genererNumero($entete['type'] ?? 'facture');
            }

            // Calculer les totaux
            $montantHT = 0;
            $montantTVA = 0;

            foreach ($lignes as &$ligne) {
                $prixUnitaire = (float) ($ligne['prix_unitaire'] ?? 0);
                $quantite = (float) ($ligne['quantite'] ?? 1);
                $remise = (float) ($ligne['remise_pourcent'] ?? 0);
                $tauxTVA = (float) ($ligne['taux_tva'] ?? 18);

                $ligne['montant_ht'] = $prixUnitaire * $quantite * (1 - $remise / 100);
                $ligne['montant_tva'] = $ligne['montant_ht'] * $tauxTVA / 100;
                $ligne['montant_ttc'] = $ligne['montant_ht'] + $ligne['montant_tva'];

                $montantHT += $ligne['montant_ht'];
                $montantTVA += $ligne['montant_tva'];
            }

            $entete['montant_ht'] = $montantHT;
            $entete['montant_tva'] = $montantTVA;
            $entete['montant_ttc'] = $montantHT + $montantTVA;
            $entete['montant_regle'] = $entete['montant_regle'] ?? 0;
            $entete['date_saisie'] = date('Y-m-d H:i:s');

            // Créer la facture
            $factureId = $this->create($entete);

            // Créer les lignes
            foreach ($lignes as $index => $ligne) {
                $this->db->insert('lignes_facture', [
                    'facture_id' => $factureId,
                    'ordre' => $index + 1,
                    'reference' => $ligne['reference'] ?? null,
                    'designation' => $ligne['designation'],
                    'description' => $ligne['description'] ?? null,
                    'quantite' => $ligne['quantite'] ?? 1,
                    'unite' => $ligne['unite'] ?? 'unité',
                    'prix_unitaire' => $ligne['prix_unitaire'],
                    'remise_pourcent' => $ligne['remise_pourcent'] ?? 0,
                    'taux_tva' => $ligne['taux_tva'] ?? 18,
                    'montant_ht' => $ligne['montant_ht'],
                    'montant_tva' => $ligne['montant_tva'],
                    'montant_ttc' => $ligne['montant_ttc'],
                    'compte_produit' => $ligne['compte_produit'] ?? '701000'
                ]);
            }

            $this->db->commit();
            return $factureId;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Obtenir une facture avec ses lignes
     */
    public function getAvecLignes(int $id): ?array
    {
        $facture = $this->find($id);
        if (!$facture) {
            return null;
        }

        // Récupérer le client
        $facture['client'] = $this->db->fetchOne(
            "SELECT * FROM plan_tiers WHERE id = ?",
            [$facture['client_id']]
        );

        // Récupérer les lignes
        $facture['lignes'] = $this->db->fetchAll(
            "SELECT * FROM lignes_facture WHERE facture_id = ? ORDER BY ordre",
            [$id]
        );

        return $facture;
    }

    /**
     * Obtenir les factures par client
     */
    public function getByClient(int $clientId): array
    {
        return $this->db->fetchAll(
            "SELECT f.*, pt.raison_sociale as client_nom
             FROM {$this->table} f
             JOIN plan_tiers pt ON f.client_id = pt.id
             WHERE f.client_id = ?
             ORDER BY f.date_facture DESC",
            [$clientId]
        );
    }

    /**
     * Obtenir les factures par statut
     */
    public function getByStatut(string $statut, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $sql = "SELECT f.*, pt.raison_sociale as client_nom
                FROM {$this->table} f
                LEFT JOIN plan_tiers pt ON f.client_id = pt.id
                WHERE f.statut = ?";
        $params = [$statut];

        if ($dateDebut) {
            $sql .= " AND f.date_facture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND f.date_facture <= ?";
            $params[] = $dateFin;
        }

        $sql .= " ORDER BY f.date_facture DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Rechercher des factures
     */
    public function rechercher(string $query, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $searchTerm = '%' . strtolower($query) . '%';

        $sql = "SELECT f.*, pt.raison_sociale as client_nom
                FROM {$this->table} f
                LEFT JOIN plan_tiers pt ON f.client_id = pt.id
                WHERE (LOWER(f.numero) LIKE ? OR LOWER(f.objet) LIKE ?
                       OR LOWER(pt.raison_sociale) LIKE ?)";
        $params = [$searchTerm, $searchTerm, $searchTerm];

        if ($dateDebut) {
            $sql .= " AND f.date_facture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND f.date_facture <= ?";
            $params[] = $dateFin;
        }

        $sql .= " ORDER BY f.date_facture DESC LIMIT 100";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Enregistrer un règlement
     */
    public function enregistrerReglement(int $factureId, float $montant, string $date, string $mode, ?string $reference = null): bool
    {
        $facture = $this->find($factureId);
        if (!$facture) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Enregistrer le règlement
            $this->db->insert('reglements', [
                'facture_id' => $factureId,
                'date_reglement' => $date,
                'montant' => $montant,
                'mode_paiement' => $mode,
                'reference' => $reference
            ]);

            // Mettre à jour le montant réglé
            $nouveauMontantRegle = $facture['montant_regle'] + $montant;
            $nouveauStatut = $facture['statut'];

            if ($nouveauMontantRegle >= $facture['montant_ttc']) {
                $nouveauStatut = 'payee';
                $nouveauMontantRegle = $facture['montant_ttc'];
            } elseif ($nouveauMontantRegle > 0) {
                $nouveauStatut = 'partiel';
            }

            $this->update($factureId, [
                'montant_regle' => $nouveauMontantRegle,
                'statut' => $nouveauStatut
            ]);

            $this->db->commit();
            return true;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Valider une facture (créer l'écriture comptable)
     */
    public function valider(int $id, int $userId): ?int
    {
        $facture = $this->getAvecLignes($id);
        if (!$facture || $facture['statut'] !== 'brouillon') {
            return null;
        }

        try {
            $this->db->beginTransaction();

            // Déterminer le journal
            $journal = $facture['type'] === 'avoir' ? 'VTE' : 'VTE';

            // Générer le numéro d'écriture
            $annee = date('Y', strtotime($facture['date_facture']));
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
                'date_ecriture' => $facture['date_facture'],
                'journal' => $journal,
                'libelle' => 'Facture ' . $facture['numero'] . ' - ' . $facture['client']['raison_sociale'],
                'reference_piece' => $facture['numero'],
                'montant_total' => $facture['montant_ttc'],
                'statut' => 'Validé',
                'source_type' => 'facture',
                'source_id' => $id,
                'created_by' => $userId
            ]);

            // Ligne client (débit 411)
            $compteClient = '411' . str_pad($facture['client_id'], 6, '0', STR_PAD_LEFT);
            $this->db->insert('lignes_ecriture', [
                'ecriture_id' => $ecritureId,
                'compte' => $compteClient,
                'libelle' => 'Facture ' . $facture['numero'],
                'debit' => $facture['type'] === 'facture' ? $facture['montant_ttc'] : 0,
                'credit' => $facture['type'] === 'avoir' ? $facture['montant_ttc'] : 0,
                'tiers_id' => $facture['client_id']
            ]);

            // Lignes produits (crédit 7xx)
            foreach ($facture['lignes'] as $ligne) {
                $this->db->insert('lignes_ecriture', [
                    'ecriture_id' => $ecritureId,
                    'compte' => $ligne['compte_produit'],
                    'libelle' => $ligne['designation'],
                    'debit' => $facture['type'] === 'avoir' ? $ligne['montant_ht'] : 0,
                    'credit' => $facture['type'] === 'facture' ? $ligne['montant_ht'] : 0
                ]);
            }

            // Ligne TVA (crédit 4431)
            if ($facture['montant_tva'] > 0) {
                $this->db->insert('lignes_ecriture', [
                    'ecriture_id' => $ecritureId,
                    'compte' => '4431',
                    'libelle' => 'TVA collectée',
                    'debit' => $facture['type'] === 'avoir' ? $facture['montant_tva'] : 0,
                    'credit' => $facture['type'] === 'facture' ? $facture['montant_tva'] : 0
                ]);
            }

            // Mettre à jour la facture
            $this->update($id, [
                'statut' => 'envoyee',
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
     * Créer un avoir à partir d'une facture
     */
    public function creerAvoir(int $factureId): ?int
    {
        $facture = $this->getAvecLignes($factureId);
        if (!$facture) {
            return null;
        }

        $entete = [
            'type' => 'avoir',
            'date_facture' => date('Y-m-d'),
            'client_id' => $facture['client_id'],
            'objet' => 'Avoir sur facture ' . $facture['numero'],
            'devise' => $facture['devise'],
            'taux_change' => $facture['taux_change'],
            'statut' => 'brouillon',
            'created_by' => $facture['created_by']
        ];

        return $this->creerAvecLignes($entete, $facture['lignes']);
    }

    /**
     * Statistiques de facturation
     */
    public function getStats(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "type = 'facture'";
        $params = [];

        if ($dateDebut) {
            $where .= " AND date_facture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND date_facture <= ?";
            $params[] = $dateFin;
        }

        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as nb_factures,
                COALESCE(SUM(montant_ttc), 0) as total_facture,
                COALESCE(SUM(montant_regle), 0) as total_regle,
                COALESCE(SUM(montant_ttc - montant_regle), 0) as total_impaye,
                COUNT(CASE WHEN statut = 'brouillon' THEN 1 END) as nb_brouillons,
                COUNT(CASE WHEN statut = 'envoyee' THEN 1 END) as nb_envoyees,
                COUNT(CASE WHEN statut = 'partiel' THEN 1 END) as nb_partielles,
                COUNT(CASE WHEN statut = 'payee' THEN 1 END) as nb_payees
             FROM {$this->table}
             WHERE {$where}",
            $params
        ) ?: [];
    }

    /**
     * Obtenir les factures impayées
     */
    public function getImpayees(): array
    {
        return $this->db->fetchAll(
            "SELECT f.*, pt.raison_sociale as client_nom,
                    (f.montant_ttc - f.montant_regle) as reste_a_payer,
                    CASE
                        WHEN f.date_echeance < CURRENT_DATE THEN 'en_retard'
                        WHEN f.date_echeance < CURRENT_DATE + INTERVAL '7 days' THEN 'proche'
                        ELSE 'normal'
                    END as urgence
             FROM {$this->table} f
             LEFT JOIN plan_tiers pt ON f.client_id = pt.id
             WHERE f.type = 'facture' AND f.statut IN ('envoyee', 'partiel')
             ORDER BY f.date_echeance ASC"
        );
    }
}
