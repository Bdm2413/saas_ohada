<?php
/**
 * ComptaSaaS OHADA - Modèle Plan Comptable SYSCOHADA
 */

namespace ComptaSaaS\Modules\Comptabilite;

use ComptaSaaS\Core\Model;

class PlanComptable extends Model
{
    protected string $table = 'plan_comptable';

    protected array $fillable = [
        'compte',
        'intitule',
        'classe',
        'quatre_chiffres',
        'tableau',
        'type',
        'nature',
        'bd', 'bc', 'rd', 'rc',
        'sens_normal',
        'lettrable',
        'rapprochable',
        'is_active'
    ];

    /**
     * Obtenir tous les comptes actifs
     */
    public function getActifs(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE is_active = TRUE ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes par classe
     */
    public function getByClasse(int $classe): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE classe = ? AND is_active = TRUE ORDER BY compte",
            [$classe]
        );
    }

    /**
     * Rechercher des comptes
     */
    public function search(string $query): array
    {
        $searchTerm = '%' . strtolower($query) . '%';
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE is_active = TRUE
             AND (LOWER(compte) LIKE ? OR LOWER(intitule) LIKE ?)
             ORDER BY compte
             LIMIT 50",
            [$searchTerm, $searchTerm]
        );
    }

    /**
     * Trouver un compte par numéro
     */
    public function findByNumero(string $compte): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM {$this->table} WHERE compte = ?",
            [$compte]
        );
    }

    /**
     * Obtenir les comptes de trésorerie (classe 5)
     */
    public function getCompteTresorerie(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE classe = 5 AND is_active = TRUE
             AND (compte LIKE '52%' OR compte LIKE '57%' OR compte LIKE '58%')
             ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes clients (411)
     */
    public function getComptesClients(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE compte LIKE '411%' AND is_active = TRUE
             ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes fournisseurs (401)
     */
    public function getComptesFournisseurs(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE compte LIKE '401%' AND is_active = TRUE
             ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes de charges (classe 6)
     */
    public function getComptesCharges(): array
    {
        return $this->getByClasse(6);
    }

    /**
     * Obtenir les comptes de produits (classe 7)
     */
    public function getComptesProduits(): array
    {
        return $this->getByClasse(7);
    }

    /**
     * Vérifier si un compte existe
     */
    public function compteExists(string $compte): bool
    {
        $result = $this->db->fetchOne(
            "SELECT 1 FROM {$this->table} WHERE compte = ?",
            [$compte]
        );
        return $result !== null;
    }

    /**
     * Obtenir la structure hiérarchique du plan comptable
     */
    public function getHierarchie(): array
    {
        $comptes = $this->getActifs();
        $hierarchie = [];

        foreach ($comptes as $compte) {
            $classe = $compte['classe'];
            if (!isset($hierarchie[$classe])) {
                $hierarchie[$classe] = [
                    'classe' => $classe,
                    'libelle' => $this->getLibelleClasse($classe),
                    'comptes' => []
                ];
            }
            $hierarchie[$classe]['comptes'][] = $compte;
        }

        return $hierarchie;
    }

    /**
     * Obtenir le libellé d'une classe
     */
    public function getLibelleClasse(int $classe): string
    {
        $libelles = [
            1 => 'Comptes de ressources durables',
            2 => 'Comptes d\'actif immobilisé',
            3 => 'Comptes de stocks',
            4 => 'Comptes de tiers',
            5 => 'Comptes de trésorerie',
            6 => 'Comptes de charges',
            7 => 'Comptes de produits',
            8 => 'Comptes des autres charges et produits',
            9 => 'Comptes analytiques'
        ];

        return $libelles[$classe] ?? 'Classe ' . $classe;
    }

    /**
     * Obtenir les comptes pour le bilan
     */
    public function getComptesBilan(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE nature = 'Bilan' AND is_active = TRUE
             ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes pour le résultat
     */
    public function getComptesResultat(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE nature = 'Resultat' AND is_active = TRUE
             ORDER BY compte"
        );
    }

    /**
     * Obtenir les comptes avec leurs correspondances
     */
    public function getAvecCorrespondance(): array
    {
        return $this->db->fetchAll(
            "SELECT pc.*, tc.libelle as corr_libelle,
                    COALESCE(pc.bd, tc.bd) as position_bd,
                    COALESCE(pc.bc, tc.bc) as position_bc,
                    COALESCE(pc.rd, tc.rd) as position_rd,
                    COALESCE(pc.rc, tc.rc) as position_rc
             FROM {$this->table} pc
             LEFT JOIN table_correspondance tc ON pc.quatre_chiffres = tc.compte
             WHERE pc.is_active = TRUE
             ORDER BY pc.compte"
        );
    }

    /**
     * Lier un compte à sa correspondance (via les 4 premiers chiffres)
     */
    public function lierCorrespondance(int $compteId): bool
    {
        $compte = $this->find($compteId);
        if (!$compte) return false;

        // Extraire les 4 premiers chiffres
        $quatreChiffres = (int) substr($compte['compte'], 0, 4);

        // Chercher la correspondance
        $corr = $this->db->fetchOne(
            "SELECT * FROM table_correspondance WHERE compte = ?",
            [$quatreChiffres]
        );

        if ($corr) {
            return $this->update($compteId, [
                'quatre_chiffres' => $quatreChiffres,
                'tableau' => $corr['tableau'],
                'bd' => $corr['bd'],
                'bc' => $corr['bc'],
                'rd' => $corr['rd'],
                'rc' => $corr['rc']
            ]);
        }

        return false;
    }

    /**
     * Créer un compte avec correspondance automatique
     */
    public function creerAvecCorrespondance(array $data): ?int
    {
        // Extraire la classe et les 4 premiers chiffres
        $compte = $data['compte'];
        $data['classe'] = (int) substr($compte, 0, 1);
        $quatreChiffres = (int) substr($compte, 0, 4);

        // Chercher la correspondance
        $corr = $this->db->fetchOne(
            "SELECT * FROM table_correspondance WHERE compte = ?",
            [$quatreChiffres]
        );

        if ($corr) {
            $data['quatre_chiffres'] = $quatreChiffres;
            $data['tableau'] = $corr['tableau'];
            $data['bd'] = $corr['bd'];
            $data['bc'] = $corr['bc'];
            $data['rd'] = $corr['rd'];
            $data['rc'] = $corr['rc'];
            $data['nature'] = $corr['tableau'] === 'Bilan' ? 'Bilan' : 'Resultat';
        }

        return $this->create($data);
    }

    /**
     * Obtenir les comptes par position de bilan (BD ou BC)
     */
    public function getByPositionBilan(string $position): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE is_active = TRUE AND (bd = ? OR bc = ?)
             ORDER BY compte",
            [$position, $position]
        );
    }

    /**
     * Obtenir les comptes par position de résultat (RD ou RC)
     */
    public function getByPositionResultat(string $position): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table}
             WHERE is_active = TRUE AND (rd = ? OR rc = ?)
             ORDER BY compte",
            [$position, $position]
        );
    }

    /**
     * Statistiques du plan comptable
     */
    public function getStats(): array
    {
        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as total,
                COUNT(CASE WHEN is_active = TRUE THEN 1 END) as actifs,
                COUNT(CASE WHEN quatre_chiffres IS NOT NULL THEN 1 END) as avec_correspondance,
                COUNT(CASE WHEN tableau = 'Bilan' THEN 1 END) as bilan,
                COUNT(CASE WHEN tableau = 'Résultat' THEN 1 END) as resultat
             FROM {$this->table}"
        ) ?: [];
    }
}
