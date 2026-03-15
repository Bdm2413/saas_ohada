<?php
/**
 * ComptaSaaS OHADA - Rapports Comptables
 */

namespace ComptaSaaS\Modules\Comptabilite;

use ComptaSaaS\Core\Database;

class Rapports
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Générer la Balance Générale
     */
    public function balanceGenerale(?string $dateDebut = null, ?string $dateFin = null, bool $avecSoldesNuls = false): array
    {
        $where = "e.statut = 'Validé'";
        $params = [];

        if ($dateDebut) {
            $where .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        $sql = "SELECT
                    pc.compte,
                    pc.intitule,
                    pc.classe,
                    pc.type,
                    COALESCE(SUM(le.debit), 0) as total_debit,
                    COALESCE(SUM(le.credit), 0) as total_credit,
                    COALESCE(SUM(le.debit), 0) - COALESCE(SUM(le.credit), 0) as solde
                FROM plan_comptable pc
                LEFT JOIN lignes_ecriture le ON pc.compte = le.compte
                LEFT JOIN ecritures e ON le.ecriture_id = e.id AND {$where}
                GROUP BY pc.compte, pc.intitule, pc.classe, pc.type";

        if (!$avecSoldesNuls) {
            $sql = "SELECT * FROM ({$sql}) AS balance
                    WHERE total_debit > 0 OR total_credit > 0";
        }

        $sql .= " ORDER BY compte";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Générer la Balance par classe
     */
    public function balanceParClasse(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $balance = $this->balanceGenerale($dateDebut, $dateFin);

        $parClasse = [];
        foreach ($balance as $ligne) {
            $classe = $ligne['classe'];
            if (!isset($parClasse[$classe])) {
                $parClasse[$classe] = [
                    'classe' => $classe,
                    'libelle' => $this->getLibelleClasse($classe),
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'solde' => 0,
                    'comptes' => []
                ];
            }
            $parClasse[$classe]['total_debit'] += $ligne['total_debit'];
            $parClasse[$classe]['total_credit'] += $ligne['total_credit'];
            $parClasse[$classe]['solde'] += $ligne['solde'];
            $parClasse[$classe]['comptes'][] = $ligne;
        }

        return $parClasse;
    }

    /**
     * Générer le Grand Livre
     */
    public function grandLivre(?string $compte = null, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "e.statut = 'Validé'";
        $params = [];

        if ($compte) {
            $where .= " AND le.compte LIKE ?";
            $params[] = $compte . '%';
        }
        if ($dateDebut) {
            $where .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        $sql = "SELECT
                    le.compte,
                    pc.intitule as compte_intitule,
                    e.date_ecriture,
                    e.numero_ecriture,
                    e.journal,
                    le.libelle,
                    e.reference_piece,
                    le.debit,
                    le.credit,
                    le.lettrage
                FROM lignes_ecriture le
                JOIN ecritures e ON le.ecriture_id = e.id
                LEFT JOIN plan_comptable pc ON le.compte = pc.compte
                WHERE {$where}
                ORDER BY le.compte, e.date_ecriture, e.id";

        $lignes = $this->db->fetchAll($sql, $params);

        // Regrouper par compte avec soldes progressifs
        $grandLivre = [];
        $compteActuel = null;
        $solde = 0;

        foreach ($lignes as $ligne) {
            if ($compteActuel !== $ligne['compte']) {
                $compteActuel = $ligne['compte'];
                $solde = 0;

                $grandLivre[$compteActuel] = [
                    'compte' => $compteActuel,
                    'intitule' => $ligne['compte_intitule'],
                    'total_debit' => 0,
                    'total_credit' => 0,
                    'solde' => 0,
                    'lignes' => []
                ];
            }

            $solde += ($ligne['debit'] - $ligne['credit']);
            $ligne['solde_progressif'] = $solde;

            $grandLivre[$compteActuel]['lignes'][] = $ligne;
            $grandLivre[$compteActuel]['total_debit'] += $ligne['debit'];
            $grandLivre[$compteActuel]['total_credit'] += $ligne['credit'];
            $grandLivre[$compteActuel]['solde'] = $solde;
        }

        return $grandLivre;
    }

    /**
     * Générer le Journal Centralisateur
     */
    public function journalCentralisateur(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "e.statut = 'Validé'";
        $params = [];

        if ($dateDebut) {
            $where .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        $sql = "SELECT
                    e.journal,
                    j.libelle as journal_libelle,
                    COUNT(DISTINCT e.id) as nb_ecritures,
                    SUM(le.debit) as total_debit,
                    SUM(le.credit) as total_credit
                FROM ecritures e
                JOIN code_journal j ON e.journal = j.code
                JOIN lignes_ecriture le ON e.id = le.ecriture_id
                WHERE {$where}
                GROUP BY e.journal, j.libelle
                ORDER BY e.journal";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Générer la Balance Âgée Clients
     */
    public function balanceAgeeClients(?string $dateReference = null): array
    {
        $dateRef = $dateReference ?? date('Y-m-d');

        $sql = "SELECT
                    pt.code as client_code,
                    pt.raison_sociale as client_nom,
                    le.compte,
                    SUM(CASE WHEN le.lettrage IS NULL THEN le.debit - le.credit ELSE 0 END) as solde_non_lettre,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture > ? - INTERVAL '30 days' THEN le.debit - le.credit
                        ELSE 0
                    END) as tranche_0_30,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture BETWEEN ? - INTERVAL '60 days' AND ? - INTERVAL '31 days' THEN le.debit - le.credit
                        ELSE 0
                    END) as tranche_31_60,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture BETWEEN ? - INTERVAL '90 days' AND ? - INTERVAL '61 days' THEN le.debit - le.credit
                        ELSE 0
                    END) as tranche_61_90,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture < ? - INTERVAL '90 days' THEN le.debit - le.credit
                        ELSE 0
                    END) as tranche_plus_90
                FROM lignes_ecriture le
                JOIN ecritures e ON le.ecriture_id = e.id
                LEFT JOIN plan_tiers pt ON le.tiers_id = pt.id
                WHERE le.compte LIKE '411%' AND e.statut = 'Validé'
                GROUP BY pt.code, pt.raison_sociale, le.compte
                HAVING SUM(CASE WHEN le.lettrage IS NULL THEN le.debit - le.credit ELSE 0 END) <> 0
                ORDER BY pt.raison_sociale";

        return $this->db->fetchAll($sql, [$dateRef, $dateRef, $dateRef, $dateRef, $dateRef, $dateRef]);
    }

    /**
     * Générer la Balance Âgée Fournisseurs
     */
    public function balanceAgeeFournisseurs(?string $dateReference = null): array
    {
        $dateRef = $dateReference ?? date('Y-m-d');

        $sql = "SELECT
                    pt.code as fournisseur_code,
                    pt.raison_sociale as fournisseur_nom,
                    le.compte,
                    SUM(CASE WHEN le.lettrage IS NULL THEN le.credit - le.debit ELSE 0 END) as solde_non_lettre,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture > ? - INTERVAL '30 days' THEN le.credit - le.debit
                        ELSE 0
                    END) as tranche_0_30,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture BETWEEN ? - INTERVAL '60 days' AND ? - INTERVAL '31 days' THEN le.credit - le.debit
                        ELSE 0
                    END) as tranche_31_60,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture BETWEEN ? - INTERVAL '90 days' AND ? - INTERVAL '61 days' THEN le.credit - le.debit
                        ELSE 0
                    END) as tranche_61_90,
                    SUM(CASE
                        WHEN le.lettrage IS NULL AND e.date_ecriture < ? - INTERVAL '90 days' THEN le.credit - le.debit
                        ELSE 0
                    END) as tranche_plus_90
                FROM lignes_ecriture le
                JOIN ecritures e ON le.ecriture_id = e.id
                LEFT JOIN plan_tiers pt ON le.tiers_id = pt.id
                WHERE le.compte LIKE '401%' AND e.statut = 'Validé'
                GROUP BY pt.code, pt.raison_sociale, le.compte
                HAVING SUM(CASE WHEN le.lettrage IS NULL THEN le.credit - le.debit ELSE 0 END) <> 0
                ORDER BY pt.raison_sociale";

        return $this->db->fetchAll($sql, [$dateRef, $dateRef, $dateRef, $dateRef, $dateRef, $dateRef]);
    }

    /**
     * Calculer le résultat de l'exercice
     */
    public function calculerResultat(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $balance = $this->balanceGenerale($dateDebut, $dateFin);

        $charges = 0;
        $produits = 0;

        foreach ($balance as $ligne) {
            $classe = $ligne['classe'];
            if ($classe == 6) {
                $charges += $ligne['solde'];
            } elseif ($classe == 7) {
                $produits += abs($ligne['solde']);
            } elseif ($classe == 8) {
                // Charges HAO et impôts (solde débiteur = charge)
                if ($ligne['solde'] > 0) {
                    $charges += $ligne['solde'];
                } else {
                    $produits += abs($ligne['solde']);
                }
            }
        }

        $resultat = $produits - $charges;

        return [
            'charges' => $charges,
            'produits' => $produits,
            'resultat' => $resultat,
            'type' => $resultat >= 0 ? 'Bénéfice' : 'Perte'
        ];
    }

    /**
     * Générer les données du Bilan
     */
    public function genererBilan(?string $dateFin = null): array
    {
        $balance = $this->balanceGenerale(null, $dateFin);

        $actif = ['immobilise' => [], 'circulant' => [], 'tresorerie' => []];
        $passif = ['capitaux' => [], 'dettes' => [], 'tresorerie' => []];

        $totalActif = 0;
        $totalPassif = 0;

        foreach ($balance as $ligne) {
            $classe = $ligne['classe'];
            $solde = $ligne['solde'];

            switch ($classe) {
                case 1: // Capitaux propres et dettes financières
                    if ($solde < 0) { // Créditeur = Passif
                        $passif['capitaux'][] = $ligne;
                        $totalPassif += abs($solde);
                    } else {
                        $actif['immobilise'][] = $ligne;
                        $totalActif += $solde;
                    }
                    break;

                case 2: // Actif immobilisé
                    $actif['immobilise'][] = $ligne;
                    $totalActif += $solde;
                    break;

                case 3: // Stocks
                    $actif['circulant'][] = $ligne;
                    $totalActif += $solde;
                    break;

                case 4: // Tiers
                    if ($solde > 0) { // Créances
                        $actif['circulant'][] = $ligne;
                        $totalActif += $solde;
                    } else { // Dettes
                        $passif['dettes'][] = $ligne;
                        $totalPassif += abs($solde);
                    }
                    break;

                case 5: // Trésorerie
                    if ($solde > 0) {
                        $actif['tresorerie'][] = $ligne;
                        $totalActif += $solde;
                    } else {
                        $passif['tresorerie'][] = $ligne;
                        $totalPassif += abs($solde);
                    }
                    break;
            }
        }

        return [
            'actif' => $actif,
            'passif' => $passif,
            'total_actif' => $totalActif,
            'total_passif' => $totalPassif
        ];
    }

    /**
     * Libellé des classes
     */
    private function getLibelleClasse(int $classe): string
    {
        $libelles = [
            1 => 'Ressources durables',
            2 => 'Actif immobilisé',
            3 => 'Stocks',
            4 => 'Tiers',
            5 => 'Trésorerie',
            6 => 'Charges',
            7 => 'Produits',
            8 => 'Autres charges et produits',
            9 => 'Comptes analytiques'
        ];

        return $libelles[$classe] ?? 'Classe ' . $classe;
    }

    /**
     * Obtenir les données du Bilan pour les états financiers
     * Retourne les soldes par compte avec débit/crédit séparés
     */
    public function getBilan(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "e.statut = 'Validé'";
        $params = [];

        if ($dateDebut) {
            $where .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        // Comptes de classes 1 à 5 (bilan)
        $sql = "SELECT
                    pc.compte,
                    pc.intitule,
                    pc.classe,
                    COALESCE(SUM(le.debit), 0) as solde_debiteur,
                    COALESCE(SUM(le.credit), 0) as solde_crediteur
                FROM plan_comptable pc
                LEFT JOIN lignes_ecriture le ON pc.compte = le.compte
                LEFT JOIN ecritures e ON le.ecriture_id = e.id AND {$where}
                WHERE pc.classe IN (1, 2, 3, 4, 5)
                GROUP BY pc.compte, pc.intitule, pc.classe
                HAVING COALESCE(SUM(le.debit), 0) > 0 OR COALESCE(SUM(le.credit), 0) > 0
                ORDER BY pc.compte";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Obtenir les données du Compte de Résultat
     * Retourne les soldes par compte avec débit/crédit séparés pour classes 6, 7, 8
     */
    public function getCompteResultat(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "e.statut = 'Validé'";
        $params = [];

        if ($dateDebut) {
            $where .= " AND e.date_ecriture >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND e.date_ecriture <= ?";
            $params[] = $dateFin;
        }

        // Comptes de classes 6, 7, 8 (résultat)
        $sql = "SELECT
                    pc.compte,
                    pc.intitule,
                    pc.classe,
                    COALESCE(SUM(le.debit), 0) as solde_debiteur,
                    COALESCE(SUM(le.credit), 0) as solde_crediteur
                FROM plan_comptable pc
                LEFT JOIN lignes_ecriture le ON pc.compte = le.compte
                LEFT JOIN ecritures e ON le.ecriture_id = e.id AND {$where}
                WHERE pc.classe IN (6, 7, 8)
                GROUP BY pc.compte, pc.intitule, pc.classe
                HAVING COALESCE(SUM(le.debit), 0) > 0 OR COALESCE(SUM(le.credit), 0) > 0
                ORDER BY pc.compte";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Exporter les données en PDF (à implémenter avec une librairie PDF)
     */
    public function exporterPdf(string $type, array $data, array $options = []): string
    {
        // Cette méthode nécessite une librairie PDF comme TCPDF ou DOMPDF
        // Pour l'instant, retourner un message
        throw new \Exception("L'export PDF nécessite l'installation d'une librairie PDF (TCPDF ou DOMPDF).");
    }

    /**
     * Calculer les Soldes Intermédiaires de Gestion (SIG)
     */
    public function calculerSIG(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $resultat = $this->getCompteResultat($dateDebut, $dateFin);

        $sig = [];

        // Fonction helper pour calculer un total
        $calcTotal = function($comptes, $type = 'debit') use ($resultat) {
            $total = 0;
            foreach ($resultat as $row) {
                foreach ($comptes as $prefix) {
                    if (strpos($row['compte'], $prefix) === 0) {
                        if ($type === 'debit') {
                            $total += $row['solde_debiteur'] - $row['solde_crediteur'];
                        } else {
                            $total += $row['solde_crediteur'] - $row['solde_debiteur'];
                        }
                    }
                }
            }
            return abs($total);
        };

        // Marge brute sur marchandises
        $venteMarchandises = $calcTotal(['701'], 'credit');
        $achatMarchandises = $calcTotal(['601', '6031'], 'debit');
        $sig['marge_brute_marchandises'] = $venteMarchandises - $achatMarchandises;

        // Marge brute sur matières
        $productionVendue = $calcTotal(['702', '703', '704', '705', '706'], 'credit');
        $achatMatieres = $calcTotal(['602', '6032'], 'debit');
        $sig['marge_brute_matieres'] = $productionVendue - $achatMatieres;

        // Valeur ajoutée
        $productionStockee = $calcTotal(['73'], 'credit');
        $productionImmobilisee = $calcTotal(['72'], 'credit');
        $autresAchats = $calcTotal(['604', '605', '608', '6033'], 'debit');
        $transports = $calcTotal(['61'], 'debit');
        $servicesExterieurs = $calcTotal(['62', '63'], 'debit');

        $sig['valeur_ajoutee'] = $sig['marge_brute_marchandises'] + $sig['marge_brute_matieres']
            + $productionStockee + $productionImmobilisee
            - $autresAchats - $transports - $servicesExterieurs;

        // EBE (Excédent Brut d'Exploitation)
        $subventions = $calcTotal(['71'], 'credit');
        $impotsTaxes = $calcTotal(['64'], 'debit');
        $chargesPersonnel = $calcTotal(['66'], 'debit');

        $sig['ebe'] = $sig['valeur_ajoutee'] + $subventions - $impotsTaxes - $chargesPersonnel;

        // Résultat d'exploitation
        $autresProduits = $calcTotal(['75', '791', '781'], 'credit');
        $autresCharges = $calcTotal(['65'], 'debit');
        $dotationsAmort = $calcTotal(['681'], 'debit');
        $dotationsProvisions = $calcTotal(['691'], 'debit');

        $sig['resultat_exploitation'] = $sig['ebe'] + $autresProduits - $autresCharges - $dotationsAmort - $dotationsProvisions;

        // Résultat financier
        $produitsFinanciers = $calcTotal(['77', '797', '787'], 'credit');
        $chargesFinancieres = $calcTotal(['67', '697', '687'], 'debit');

        $sig['resultat_financier'] = $produitsFinanciers - $chargesFinancieres;

        // Résultat des activités ordinaires
        $sig['resultat_activites_ordinaires'] = $sig['resultat_exploitation'] + $sig['resultat_financier'];

        // Résultat HAO
        $produitsHAO = $calcTotal(['82', '84', '86', '88'], 'credit');
        $chargesHAO = $calcTotal(['81', '83', '85'], 'debit');

        $sig['resultat_hao'] = $produitsHAO - $chargesHAO;

        // Résultat net
        $participationImpots = $calcTotal(['87', '89'], 'debit');

        $sig['resultat_net'] = $sig['resultat_activites_ordinaires'] + $sig['resultat_hao'] - $participationImpots;

        return $sig;
    }
}
