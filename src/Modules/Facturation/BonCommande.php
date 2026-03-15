<?php
/**
 * ComptaSaaS OHADA - Modèle Bon de Commande
 */

namespace ComptaSaaS\Modules\Facturation;

use ComptaSaaS\Core\Model;

class BonCommande extends Model
{
    protected string $table = 'bons_commande';

    protected array $fillable = [
        'numero',
        'type',           // client, fournisseur
        'date_commande',
        'date_livraison_prevue',
        'tiers_id',
        'objet',
        'devise',
        'taux_change',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut',         // brouillon, confirme, en_cours, livre, facture, annule
        'notes',
        'devis_id',
        'created_by'
    ];

    /**
     * Générer le prochain numéro de bon de commande
     */
    public function genererNumero(string $type = 'client'): string
    {
        $prefix = $type === 'fournisseur' ? 'BCF' : 'BCC';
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
     * Créer un bon de commande avec ses lignes
     */
    public function creerAvecLignes(array $entete, array $lignes): ?int
    {
        try {
            $this->db->beginTransaction();

            // Générer le numéro si non fourni
            if (empty($entete['numero'])) {
                $entete['numero'] = $this->genererNumero($entete['type'] ?? 'client');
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
            $entete['date_saisie'] = date('Y-m-d H:i:s');

            // Créer le bon de commande
            $bonId = $this->create($entete);

            // Créer les lignes
            foreach ($lignes as $index => $ligne) {
                $this->db->insert('lignes_bon_commande', [
                    'bon_commande_id' => $bonId,
                    'ordre' => $index + 1,
                    'reference' => $ligne['reference'] ?? null,
                    'designation' => $ligne['designation'],
                    'description' => $ligne['description'] ?? null,
                    'quantite' => $ligne['quantite'] ?? 1,
                    'quantite_livree' => 0,
                    'unite' => $ligne['unite'] ?? 'unité',
                    'prix_unitaire' => $ligne['prix_unitaire'],
                    'remise_pourcent' => $ligne['remise_pourcent'] ?? 0,
                    'taux_tva' => $ligne['taux_tva'] ?? 18,
                    'montant_ht' => $ligne['montant_ht'],
                    'montant_tva' => $ligne['montant_tva'],
                    'montant_ttc' => $ligne['montant_ttc']
                ]);
            }

            $this->db->commit();
            return $bonId;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Obtenir un bon de commande avec ses lignes
     */
    public function getAvecLignes(int $id): ?array
    {
        $bon = $this->find($id);
        if (!$bon) {
            return null;
        }

        // Récupérer le tiers
        $bon['tiers'] = $this->db->fetchOne(
            "SELECT * FROM plan_tiers WHERE id = ?",
            [$bon['tiers_id']]
        );

        // Récupérer les lignes
        $bon['lignes'] = $this->db->fetchAll(
            "SELECT * FROM lignes_bon_commande WHERE bon_commande_id = ? ORDER BY ordre",
            [$id]
        );

        return $bon;
    }

    /**
     * Confirmer un bon de commande
     */
    public function confirmer(int $id): bool
    {
        $bon = $this->find($id);
        if (!$bon || $bon['statut'] !== 'brouillon') {
            return false;
        }

        return $this->update($id, [
            'statut' => 'confirme',
            'date_confirmation' => date('Y-m-d H:i:s')
        ]);
    }

    /**
     * Enregistrer une livraison
     */
    public function enregistrerLivraison(int $id, array $quantitesLivrees, string $dateLivraison): bool
    {
        $bon = $this->getAvecLignes($id);
        if (!$bon || !in_array($bon['statut'], ['confirme', 'en_cours'])) {
            return false;
        }

        try {
            $this->db->beginTransaction();

            $toutLivre = true;

            foreach ($bon['lignes'] as $ligne) {
                $quantiteLivree = $quantitesLivrees[$ligne['id']] ?? 0;
                if ($quantiteLivree > 0) {
                    $nouvelleQuantiteLivree = $ligne['quantite_livree'] + $quantiteLivree;

                    $this->db->execute(
                        "UPDATE lignes_bon_commande SET quantite_livree = ? WHERE id = ?",
                        [$nouvelleQuantiteLivree, $ligne['id']]
                    );

                    if ($nouvelleQuantiteLivree < $ligne['quantite']) {
                        $toutLivre = false;
                    }
                } elseif ($ligne['quantite_livree'] < $ligne['quantite']) {
                    $toutLivre = false;
                }
            }

            // Mettre à jour le statut
            $nouveauStatut = $toutLivre ? 'livre' : 'en_cours';
            $this->update($id, [
                'statut' => $nouveauStatut,
                'date_derniere_livraison' => $dateLivraison
            ]);

            // Enregistrer la livraison
            $this->db->insert('livraisons', [
                'bon_commande_id' => $id,
                'date_livraison' => $dateLivraison,
                'details' => json_encode($quantitesLivrees)
            ]);

            $this->db->commit();
            return true;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Transformer un bon de commande en facture
     */
    public function transformerEnFacture(int $bonId, int $userId): ?int
    {
        $bon = $this->getAvecLignes($bonId);
        if (!$bon || !in_array($bon['statut'], ['livre', 'en_cours'])) {
            return null;
        }

        // Vérifier que c'est un BC client
        if ($bon['type'] !== 'client') {
            throw new \Exception("Seuls les bons de commande client peuvent être transformés en facture.");
        }

        $facture = new Facture();

        $entete = [
            'type' => 'facture',
            'date_facture' => date('Y-m-d'),
            'date_echeance' => date('Y-m-d', strtotime('+30 days')),
            'client_id' => $bon['tiers_id'],
            'objet' => $bon['objet'],
            'devise' => $bon['devise'],
            'taux_change' => $bon['taux_change'],
            'statut' => 'brouillon',
            'bon_commande_id' => $bonId,
            'devis_id' => $bon['devis_id'],
            'created_by' => $userId
        ];

        $lignes = [];
        foreach ($bon['lignes'] as $ligne) {
            // Utiliser la quantité livrée si disponible
            $quantite = $ligne['quantite_livree'] > 0 ? $ligne['quantite_livree'] : $ligne['quantite'];

            $lignes[] = [
                'reference' => $ligne['reference'],
                'designation' => $ligne['designation'],
                'description' => $ligne['description'],
                'quantite' => $quantite,
                'unite' => $ligne['unite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'remise_pourcent' => $ligne['remise_pourcent'],
                'taux_tva' => $ligne['taux_tva']
            ];
        }

        $factureId = $facture->creerAvecLignes($entete, $lignes);

        if ($factureId) {
            $this->update($bonId, ['statut' => 'facture']);
        }

        return $factureId;
    }

    /**
     * Statistiques des bons de commande
     */
    public function getStats(?string $type = null, ?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "1=1";
        $params = [];

        if ($type) {
            $where .= " AND type = ?";
            $params[] = $type;
        }
        if ($dateDebut) {
            $where .= " AND date_commande >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND date_commande <= ?";
            $params[] = $dateFin;
        }

        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as nb_bons,
                COALESCE(SUM(montant_ttc), 0) as total_commande,
                COUNT(CASE WHEN statut = 'brouillon' THEN 1 END) as nb_brouillons,
                COUNT(CASE WHEN statut = 'confirme' THEN 1 END) as nb_confirmes,
                COUNT(CASE WHEN statut = 'en_cours' THEN 1 END) as nb_en_cours,
                COUNT(CASE WHEN statut = 'livre' THEN 1 END) as nb_livres,
                COUNT(CASE WHEN statut = 'facture' THEN 1 END) as nb_factures
             FROM {$this->table}
             WHERE {$where}",
            $params
        ) ?: [];
    }
}
