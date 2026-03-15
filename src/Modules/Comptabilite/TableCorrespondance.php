<?php
/**
 * ComptaSaaS OHADA - Modèle Tableau de Correspondance
 * Mapping des comptes SYSCOHADA vers les positions des états financiers
 */

namespace ComptaSaaS\Modules\Comptabilite;

use ComptaSaaS\Core\Model;

class TableCorrespondance extends Model
{
    protected string $table = 'table_correspondance';

    protected array $fillable = [
        'compte',
        'classe',
        'libelle',
        'tableau',
        'bd',
        'bc',
        'rd',
        'rc'
    ];

    /**
     * Position references for SYSCOHADA financial statements
     */
    public const POSITIONS_BILAN_ACTIF = [
        'AA' => 'Frais d\'établissement',
        'AB' => 'Charges à répartir',
        'AC' => 'Primes de remboursement des obligations',
        'AD' => 'Frais de recherche et développement',
        'AE' => 'Brevets, licences, logiciels',
        'AF' => 'Fonds commercial',
        'AG' => 'Immobilisations incorporelles en cours',
        'AH' => 'Terrains',
        'AI' => 'Bâtiments',
        'AJ' => 'Installations et agencements',
        'AK' => 'Matériel et outillage',
        'AL' => 'Matériel de transport',
        'AM' => 'Mobilier et matériel de bureau',
        'AN' => 'Matériel en cours',
        'AO' => 'Avances et acomptes',
        'AP' => 'Titres de participation',
        'AQ' => 'Prêts et créances non commerciales',
        'AR' => 'Dépôts et cautionnements',
        'AS' => 'Dépréciations immobilisations financières',
        'BA' => 'Actif circulant HAO',
        'BB' => 'Stocks de marchandises',
        'BC' => 'Matières premières',
        'BD' => 'Autres approvisionnements',
        'BE' => 'En-cours',
        'BF' => 'Produits finis',
        'BG' => 'Produits résiduels',
        'BH' => 'Stocks en cours de route',
        'BI' => 'Créances clients',
        'BJ' => 'Avances au personnel',
        'BK' => 'Autres créances',
        'BL' => 'Charges constatées d\'avance',
        'BQ' => 'Titres de placement',
        'BR' => 'Valeurs à encaisser',
        'BS' => 'Banques et caisse',
    ];

    public const POSITIONS_BILAN_PASSIF = [
        'CA' => 'Capital',
        'CB' => 'Capital non appelé (-)',
        'CC' => 'Primes liées au capital',
        'CD' => 'Écarts de réévaluation',
        'CE' => 'Réserves indisponibles',
        'CF' => 'Réserves libres',
        'CG' => 'Report à nouveau',
        'CH' => 'Résultat de l\'exercice',
        'CI' => 'Subventions d\'investissement',
        'CK' => 'Provisions réglementées',
        'DA' => 'Emprunts et dettes financières',
        'DB' => 'Dettes de crédit-bail',
        'DC' => 'Provisions pour risques à court terme',
        'DD' => 'Provisions pour risques à long terme',
        'DH' => 'Fournisseurs',
        'DI' => 'Clients avances reçues',
        'DJ' => 'Dettes fiscales et sociales',
        'DK' => 'État',
        'DL' => 'Associés',
        'DM' => 'Autres dettes',
        'DN' => 'Produits constatés d\'avance',
        'DQ' => 'Banques - crédits d\'escompte',
        'DR' => 'Banques - crédits de trésorerie',
        'DS' => 'Banques - découverts',
    ];

    public const POSITIONS_RESULTAT = [
        // Charges
        'RA' => 'Achats de marchandises',
        'RB' => 'Variation de stocks de marchandises',
        'RC' => 'Achats de matières premières',
        'RD' => 'Variation de stocks de matières premières',
        'RE' => 'Autres achats',
        'RF' => 'Variation de stocks autres',
        'RG' => 'Transports',
        'RH' => 'Services extérieurs',
        'RI' => 'Impôts et taxes',
        'RJ' => 'Autres charges',
        'RK' => 'Charges de personnel',
        'RL' => 'Dotations aux amortissements',
        'RM' => 'Dotations aux provisions',
        'RO' => 'Frais financiers',
        'RP' => 'Pertes de change',
        'RQ' => 'Dotations provisions financières',
        'RS' => 'Valeurs comptables cessions',
        'RT' => 'Charges HAO',
        'RV' => 'Participation des travailleurs',
        'RW' => 'Impôts sur le résultat',
        // Produits
        'TA' => 'Ventes de marchandises',
        'TB' => 'Ventes de produits fabriqués',
        'TC' => 'Travaux et services vendus',
        'TD' => 'Production stockée',
        'TE' => 'Production immobilisée',
        'TF' => 'Subventions d\'exploitation',
        'TG' => 'Autres produits',
        'TH' => 'Transferts de charges d\'exploitation',
        'TJ' => 'Revenus financiers',
        'TK' => 'Gains de change',
        'TL' => 'Reprises provisions financières',
        'TM' => 'Transferts charges financières',
        'TQ' => 'Produits des cessions',
        'TR' => 'Produits HAO',
    ];

    /**
     * Récupérer toutes les correspondances
     */
    public function getAll(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} ORDER BY compte"
        );
    }

    /**
     * Récupérer toutes les correspondances par classe
     */
    public function getByClasse(int $classe): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE classe = ? ORDER BY compte",
            [$classe]
        );
    }

    /**
     * Récupérer les correspondances par tableau (Bilan/Résultat)
     */
    public function getByTableau(string $tableau): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE tableau = ? ORDER BY compte",
            [$tableau]
        );
    }

    /**
     * Trouver la correspondance pour un compte à 4 chiffres
     */
    public function findByCompte(int $compte): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM {$this->table} WHERE compte = ?",
            [$compte]
        );
    }

    /**
     * Obtenir la correspondance pour un numéro de compte complet
     * Extrait les 4 premiers chiffres et cherche la correspondance
     */
    public function getForCompte(string $compteComplet): ?array
    {
        // Extraire les 4 premiers chiffres
        $quatreChiffres = (int) substr($compteComplet, 0, 4);

        return $this->findByCompte($quatreChiffres);
    }

    /**
     * Récupérer les positions utilisées pour le Bilan
     */
    public function getPositionsBilan(): array
    {
        $positions = ['actif' => [], 'passif' => []];

        $result = $this->db->fetchAll(
            "SELECT DISTINCT bd, bc FROM {$this->table} WHERE tableau = 'Bilan'"
        );

        foreach ($result as $row) {
            if (!empty($row['bd'])) {
                $positions['actif'][$row['bd']] = self::POSITIONS_BILAN_ACTIF[$row['bd']] ?? $row['bd'];
            }
            if (!empty($row['bc'])) {
                $positions['passif'][$row['bc']] = self::POSITIONS_BILAN_PASSIF[$row['bc']] ?? $row['bc'];
            }
        }

        ksort($positions['actif']);
        ksort($positions['passif']);

        return $positions;
    }

    /**
     * Récupérer les positions utilisées pour le Compte de Résultat
     */
    public function getPositionsResultat(): array
    {
        $positions = ['charges' => [], 'produits' => []];

        $result = $this->db->fetchAll(
            "SELECT DISTINCT rd, rc FROM {$this->table} WHERE tableau = 'Résultat'"
        );

        foreach ($result as $row) {
            if (!empty($row['rd'])) {
                $positions['charges'][$row['rd']] = self::POSITIONS_RESULTAT[$row['rd']] ?? $row['rd'];
            }
            if (!empty($row['rc'])) {
                $positions['produits'][$row['rc']] = self::POSITIONS_RESULTAT[$row['rc']] ?? $row['rc'];
            }
        }

        ksort($positions['charges']);
        ksort($positions['produits']);

        return $positions;
    }

    /**
     * Agréger les soldes par position pour le Bilan
     */
    public function agregerBilanParPosition(array $balanceData): array
    {
        $bilan = [
            'actif' => [],
            'passif' => [],
            'total_actif' => 0,
            'total_passif' => 0
        ];

        foreach ($balanceData as $compte) {
            // Obtenir la correspondance
            $corr = $this->getForCompte($compte['compte']);
            if (!$corr) continue;

            $soldeDebiteur = $compte['solde_debiteur'] ?? 0;
            $soldeCrediteur = $compte['solde_crediteur'] ?? 0;
            $soldeNet = $soldeDebiteur - $soldeCrediteur;

            // Position débit (actif)
            if (!empty($corr['bd'])) {
                $pos = $corr['bd'];
                if (!isset($bilan['actif'][$pos])) {
                    $bilan['actif'][$pos] = [
                        'reference' => $pos,
                        'libelle' => self::POSITIONS_BILAN_ACTIF[$pos] ?? $pos,
                        'brut' => 0,
                        'amort' => 0,
                        'net' => 0
                    ];
                }
                if ($soldeNet > 0) {
                    $bilan['actif'][$pos]['brut'] += $soldeNet;
                    $bilan['actif'][$pos]['net'] += $soldeNet;
                }
            }

            // Position crédit (passif ou amortissement)
            if (!empty($corr['bc'])) {
                $pos = $corr['bc'];

                // Si c'est une position d'actif, c'est un amortissement
                if (isset(self::POSITIONS_BILAN_ACTIF[$pos])) {
                    if (!isset($bilan['actif'][$pos])) {
                        $bilan['actif'][$pos] = [
                            'reference' => $pos,
                            'libelle' => self::POSITIONS_BILAN_ACTIF[$pos] ?? $pos,
                            'brut' => 0,
                            'amort' => 0,
                            'net' => 0
                        ];
                    }
                    if ($soldeCrediteur > 0) {
                        $bilan['actif'][$pos]['amort'] += $soldeCrediteur;
                        $bilan['actif'][$pos]['net'] -= $soldeCrediteur;
                    }
                } else {
                    // C'est un passif
                    if (!isset($bilan['passif'][$pos])) {
                        $bilan['passif'][$pos] = [
                            'reference' => $pos,
                            'libelle' => self::POSITIONS_BILAN_PASSIF[$pos] ?? $pos,
                            'montant' => 0
                        ];
                    }
                    if ($soldeCrediteur > $soldeDebiteur) {
                        $bilan['passif'][$pos]['montant'] += ($soldeCrediteur - $soldeDebiteur);
                    }
                }
            }
        }

        // Calculer les totaux
        foreach ($bilan['actif'] as $pos) {
            $bilan['total_actif'] += $pos['net'];
        }
        foreach ($bilan['passif'] as $pos) {
            $bilan['total_passif'] += $pos['montant'];
        }

        // Trier par référence
        ksort($bilan['actif']);
        ksort($bilan['passif']);

        return $bilan;
    }

    /**
     * Agréger les soldes par position pour le Compte de Résultat
     */
    public function agregerResultatParPosition(array $balanceData): array
    {
        $resultat = [
            'charges' => [],
            'produits' => [],
            'total_charges' => 0,
            'total_produits' => 0,
            'resultat_net' => 0
        ];

        foreach ($balanceData as $compte) {
            // Obtenir la correspondance
            $corr = $this->getForCompte($compte['compte']);
            if (!$corr) continue;

            $soldeDebiteur = $compte['solde_debiteur'] ?? 0;
            $soldeCrediteur = $compte['solde_crediteur'] ?? 0;

            // Position charges (RD)
            if (!empty($corr['rd'])) {
                $pos = $corr['rd'];
                if (!isset($resultat['charges'][$pos])) {
                    $resultat['charges'][$pos] = [
                        'reference' => $pos,
                        'libelle' => self::POSITIONS_RESULTAT[$pos] ?? $pos,
                        'montant' => 0
                    ];
                }
                // Les charges sont au débit
                $resultat['charges'][$pos]['montant'] += max(0, $soldeDebiteur - $soldeCrediteur);
            }

            // Position produits (RC)
            if (!empty($corr['rc'])) {
                $pos = $corr['rc'];
                if (!isset($resultat['produits'][$pos])) {
                    $resultat['produits'][$pos] = [
                        'reference' => $pos,
                        'libelle' => self::POSITIONS_RESULTAT[$pos] ?? $pos,
                        'montant' => 0
                    ];
                }
                // Les produits sont au crédit
                $resultat['produits'][$pos]['montant'] += max(0, $soldeCrediteur - $soldeDebiteur);
            }
        }

        // Calculer les totaux
        foreach ($resultat['charges'] as $pos) {
            $resultat['total_charges'] += $pos['montant'];
        }
        foreach ($resultat['produits'] as $pos) {
            $resultat['total_produits'] += $pos['montant'];
        }
        $resultat['resultat_net'] = $resultat['total_produits'] - $resultat['total_charges'];

        // Trier par référence
        ksort($resultat['charges']);
        ksort($resultat['produits']);

        return $resultat;
    }

    /**
     * Mettre à jour le plan comptable avec les correspondances
     */
    public function synchroniserPlanComptable(): int
    {
        $updated = 0;

        // Récupérer tous les comptes du plan comptable
        $comptes = $this->db->fetchAll("SELECT id, compte FROM plan_comptable");

        foreach ($comptes as $compte) {
            $quatreChiffres = (int) substr($compte['compte'], 0, 4);
            $corr = $this->findByCompte($quatreChiffres);

            if ($corr) {
                $this->db->execute(
                    "UPDATE plan_comptable SET
                        quatre_chiffres = ?,
                        tableau = ?,
                        bd = ?,
                        bc = ?,
                        rd = ?,
                        rc = ?
                     WHERE id = ?",
                    [
                        $quatreChiffres,
                        $corr['tableau'],
                        $corr['bd'],
                        $corr['bc'],
                        $corr['rd'],
                        $corr['rc'],
                        $compte['id']
                    ]
                );
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Statistiques du tableau de correspondance
     */
    public function getStats(): array
    {
        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as total,
                COUNT(CASE WHEN tableau = 'Bilan' THEN 1 END) as bilan,
                COUNT(CASE WHEN tableau = 'Résultat' THEN 1 END) as resultat,
                COUNT(DISTINCT bd) as positions_bd,
                COUNT(DISTINCT bc) as positions_bc,
                COUNT(DISTINCT rd) as positions_rd,
                COUNT(DISTINCT rc) as positions_rc
             FROM {$this->table}"
        ) ?: [];
    }
}
