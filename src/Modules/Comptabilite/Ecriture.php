<?php
/**
 * ComptaSaaS OHADA - Modèle Écriture Comptable
 */

namespace ComptaSaaS\Modules\Comptabilite;

use ComptaSaaS\Core\Model;

class Ecriture extends Model
{
    protected string $table = 'ecritures';

    protected array $fillable = [
        'numero_ecriture',
        'date_ecriture',
        'journal',
        'exercice_id',
        'libelle',
        'reference_piece',
        'num_piece',
        'tiers_id',
        'montant_total',
        'statut',
        'source_type',
        'source_id',
        'created_by'
    ];

    /**
     * Générer le prochain numéro d'écriture
     */
    public function genererNumero(string $journal, int $annee): string
    {
        $prefix = strtoupper($journal) . '-' . $annee . '-';

        $result = $this->db->fetchOne(
            "SELECT numero_ecriture FROM {$this->table}
             WHERE numero_ecriture LIKE ?
             ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );

        if ($result) {
            preg_match('/(\d+)$/', $result['numero_ecriture'], $matches);
            $sequence = ((int) ($matches[1] ?? 0)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Créer une écriture avec ses lignes
     */
    public function creerAvecLignes(array $entete, array $lignes): ?int
    {
        // Vérifier l'équilibre
        $totalDebit = 0;
        $totalCredit = 0;
        foreach ($lignes as $ligne) {
            $totalDebit += (float) ($ligne['debit'] ?? 0);
            $totalCredit += (float) ($ligne['credit'] ?? 0);
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new \Exception("L'écriture n'est pas équilibrée. Débit: {$totalDebit}, Crédit: {$totalCredit}");
        }

        try {
            $this->db->beginTransaction();

            // Générer le numéro si non fourni
            if (empty($entete['numero_ecriture'])) {
                $annee = date('Y', strtotime($entete['date_ecriture']));
                $entete['numero_ecriture'] = $this->genererNumero($entete['journal'], $annee);
            }

            $entete['montant_total'] = $totalDebit;
            $entete['date_saisie'] = date('Y-m-d H:i:s');

            // Créer l'en-tête
            $ecritureId = $this->create($entete);

            // Créer les lignes
            foreach ($lignes as $ligne) {
                $ligne['ecriture_id'] = $ecritureId;
                $this->db->insert('lignes_ecriture', [
                    'ecriture_id' => $ecritureId,
                    'compte' => $ligne['compte'],
                    'libelle' => $ligne['libelle'] ?? $entete['libelle'],
                    'debit' => $ligne['debit'] ?? 0,
                    'credit' => $ligne['credit'] ?? 0,
                    'tiers_id' => $ligne['tiers_id'] ?? null
                ]);
            }

            $this->db->commit();
            return $ecritureId;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Obtenir une écriture avec ses lignes
     */
    public function getAvecLignes(int $id): ?array
    {
        $ecriture = $this->find($id);
        if (!$ecriture) {
            return null;
        }

        $ecriture['lignes'] = $this->db->fetchAll(
            "SELECT le.*, pc.intitule as compte_intitule
             FROM lignes_ecriture le
             LEFT JOIN plan_comptable pc ON le.compte = pc.compte
             WHERE le.ecriture_id = ?
             ORDER BY le.id",
            [$id]
        );

        return $ecriture;
    }

    /**
     * Obtenir les écritures d'un journal
     */
    public function getByJournal(string $journal, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $sql = "SELECT e.*, COUNT(le.id) as nb_lignes
                FROM {$this->table} e
                LEFT JOIN lignes_ecriture le ON e.id = le.ecriture_id
                WHERE e.journal = ?";
        $params = [$journal];

        if ($dateDebut) {
            $sql .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        $sql .= " GROUP BY e.id ORDER BY e.date_ecriture DESC, e.id DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Obtenir les écritures d'une période
     */
    public function getByPeriode(string $dateDebut, string $dateFin, ?string $journal = null): array
    {
        $sql = "SELECT e.*, j.libelle as journal_libelle
                FROM {$this->table} e
                LEFT JOIN code_journal j ON e.journal = j.code
                WHERE e.date_ecriture BETWEEN ? AND ?";
        $params = [$dateDebut, $dateFin];

        if ($journal) {
            $sql .= " AND e.journal = ?";
            $params[] = $journal;
        }

        $sql .= " ORDER BY e.date_ecriture, e.id";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Valider une écriture
     */
    public function valider(int $id, int $userId): bool
    {
        return $this->update($id, [
            'statut' => 'Validé',
            'validated_by' => $userId,
            'validated_at' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Rechercher des écritures
     */
    public function rechercher(string $query, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $searchTerm = '%' . strtolower($query) . '%';

        $sql = "SELECT DISTINCT e.*, j.libelle as journal_libelle
                FROM {$this->table} e
                LEFT JOIN code_journal j ON e.journal = j.code
                LEFT JOIN lignes_ecriture le ON e.id = le.ecriture_id
                WHERE (LOWER(e.libelle) LIKE ? OR LOWER(e.numero_ecriture) LIKE ?
                       OR LOWER(e.reference_piece) LIKE ? OR LOWER(le.compte) LIKE ?)";
        $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];

        if ($dateDebut) {
            $sql .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        $sql .= " ORDER BY e.date_ecriture DESC LIMIT 100";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Dupliquer une écriture
     */
    public function dupliquer(int $id, string $nouvelleDate): ?int
    {
        $original = $this->getAvecLignes($id);
        if (!$original) {
            return null;
        }

        $entete = [
            'date_ecriture' => $nouvelleDate,
            'journal' => $original['journal'],
            'exercice_id' => $original['exercice_id'],
            'libelle' => $original['libelle'],
            'reference_piece' => null,
            'tiers_id' => $original['tiers_id'],
            'statut' => 'Brouillon',
            'created_by' => $original['created_by']
        ];

        $lignes = [];
        foreach ($original['lignes'] as $ligne) {
            $lignes[] = [
                'compte' => $ligne['compte'],
                'libelle' => $ligne['libelle'],
                'debit' => $ligne['debit'],
                'credit' => $ligne['credit'],
                'tiers_id' => $ligne['tiers_id']
            ];
        }

        return $this->creerAvecLignes($entete, $lignes);
    }

    /**
     * Extourner une écriture
     */
    public function extourner(int $id, string $dateExtourne): ?int
    {
        $original = $this->getAvecLignes($id);
        if (!$original) {
            return null;
        }

        $entete = [
            'date_ecriture' => $dateExtourne,
            'journal' => $original['journal'],
            'exercice_id' => $original['exercice_id'],
            'libelle' => 'Extourne: ' . $original['libelle'],
            'tiers_id' => $original['tiers_id'],
            'statut' => 'Brouillon',
            'source_type' => 'extourne',
            'source_id' => $id,
            'created_by' => $original['created_by']
        ];

        // Inverser débit/crédit
        $lignes = [];
        foreach ($original['lignes'] as $ligne) {
            $lignes[] = [
                'compte' => $ligne['compte'],
                'libelle' => $ligne['libelle'],
                'debit' => $ligne['credit'], // Inversion
                'credit' => $ligne['debit'], // Inversion
                'tiers_id' => $ligne['tiers_id']
            ];
        }

        return $this->creerAvecLignes($entete, $lignes);
    }

    /**
     * Supprimer une écriture (si brouillon)
     */
    public function supprimer(int $id): bool
    {
        $ecriture = $this->find($id);
        if (!$ecriture || $ecriture['statut'] !== 'Brouillon') {
            return false;
        }

        try {
            $this->db->beginTransaction();

            // Supprimer les lignes
            $this->db->delete('lignes_ecriture', 'ecriture_id = ?', [$id]);

            // Supprimer l'en-tête
            $this->delete($id);

            $this->db->commit();
            return true;

        } catch (\Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Obtenir les journaux
     */
    public function getJournaux(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM code_journal WHERE is_active = TRUE ORDER BY code"
        );
    }

    /**
     * Statistiques des écritures
     */
    public function getStats(?int $exerciceId = null): array
    {
        $where = $exerciceId ? "WHERE exercice_id = {$exerciceId}" : "";

        $stats = $this->db->fetchOne(
            "SELECT
                COUNT(*) as total,
                COUNT(CASE WHEN statut = 'Brouillon' THEN 1 END) as brouillons,
                COUNT(CASE WHEN statut = 'Validé' THEN 1 END) as valides,
                COALESCE(SUM(montant_total), 0) as montant_total
             FROM {$this->table} {$where}"
        );

        return $stats ?: ['total' => 0, 'brouillons' => 0, 'valides' => 0, 'montant_total' => 0];
    }
}
