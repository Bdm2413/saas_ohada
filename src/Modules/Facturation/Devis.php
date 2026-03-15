<?php
/**
 * ComptaSaaS OHADA - Modèle Devis
 */

namespace ComptaSaaS\Modules\Facturation;

use ComptaSaaS\Core\Model;

class Devis extends Model
{
    protected string $table = 'devis';

    protected array $fillable = [
        'numero',
        'date_devis',
        'date_validite',
        'client_id',
        'objet',
        'introduction',
        'conditions',
        'devise',
        'taux_change',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut',         // brouillon, envoye, accepte, refuse, expire
        'notes',
        'created_by'
    ];

    /**
     * Générer le prochain numéro de devis
     */
    public function genererNumero(): string
    {
        $annee = date('Y');
        $prefix = 'DV-' . $annee . '-';

        $result = $this->db->fetchOne(
            "SELECT numero FROM {$this->table}
             WHERE numero LIKE ?
             ORDER BY id DESC LIMIT 1",
            [$prefix . '%']
        );

        if ($result) {
            preg_match('/(\d+)$/', $result['numero'], $matches);
            $sequence = ((int) ($matches[1] ?? 0)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . str_pad($sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Créer un devis avec ses lignes
     */
    public function creerAvecLignes(array $entete, array $lignes): ?int
    {
        try {
            $this->db->beginTransaction();

            // Générer le numéro si non fourni
            if (empty($entete['numero'])) {
                $entete['numero'] = $this->genererNumero();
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

            // Créer le devis
            $devisId = $this->create($entete);

            // Créer les lignes
            foreach ($lignes as $index => $ligne) {
                $this->db->insert('lignes_devis', [
                    'devis_id' => $devisId,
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
                    'montant_ttc' => $ligne['montant_ttc']
                ]);
            }

            $this->db->commit();
            return $devisId;

        } catch (\Exception $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    /**
     * Obtenir un devis avec ses lignes
     */
    public function getAvecLignes(int $id): ?array
    {
        $devis = $this->find($id);
        if (!$devis) {
            return null;
        }

        // Récupérer le client
        $devis['client'] = $this->db->fetchOne(
            "SELECT * FROM plan_tiers WHERE id = ?",
            [$devis['client_id']]
        );

        // Récupérer les lignes
        $devis['lignes'] = $this->db->fetchAll(
            "SELECT * FROM lignes_devis WHERE devis_id = ? ORDER BY ordre",
            [$id]
        );

        return $devis;
    }

    /**
     * Transformer un devis en facture
     */
    public function transformerEnFacture(int $devisId, int $userId): ?int
    {
        $devis = $this->getAvecLignes($devisId);
        if (!$devis || $devis['statut'] !== 'accepte') {
            return null;
        }

        $facture = new Facture();

        $entete = [
            'type' => 'facture',
            'date_facture' => date('Y-m-d'),
            'date_echeance' => date('Y-m-d', strtotime('+30 days')),
            'client_id' => $devis['client_id'],
            'objet' => $devis['objet'],
            'conditions_paiement' => $devis['conditions'],
            'devise' => $devis['devise'],
            'taux_change' => $devis['taux_change'],
            'statut' => 'brouillon',
            'devis_id' => $devisId,
            'created_by' => $userId
        ];

        $lignes = [];
        foreach ($devis['lignes'] as $ligne) {
            $lignes[] = [
                'reference' => $ligne['reference'],
                'designation' => $ligne['designation'],
                'description' => $ligne['description'],
                'quantite' => $ligne['quantite'],
                'unite' => $ligne['unite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'remise_pourcent' => $ligne['remise_pourcent'],
                'taux_tva' => $ligne['taux_tva']
            ];
        }

        $factureId = $facture->creerAvecLignes($entete, $lignes);

        if ($factureId) {
            // Marquer le devis comme facturé
            $this->update($devisId, ['statut' => 'facture']);
        }

        return $factureId;
    }

    /**
     * Transformer un devis en bon de commande
     */
    public function transformerEnBonCommande(int $devisId, int $userId): ?int
    {
        $devis = $this->getAvecLignes($devisId);
        if (!$devis || $devis['statut'] !== 'accepte') {
            return null;
        }

        $bonCommande = new BonCommande();

        $entete = [
            'type' => 'client',
            'date_commande' => date('Y-m-d'),
            'tiers_id' => $devis['client_id'],
            'objet' => $devis['objet'],
            'devise' => $devis['devise'],
            'taux_change' => $devis['taux_change'],
            'statut' => 'brouillon',
            'devis_id' => $devisId,
            'created_by' => $userId
        ];

        $lignes = [];
        foreach ($devis['lignes'] as $ligne) {
            $lignes[] = [
                'reference' => $ligne['reference'],
                'designation' => $ligne['designation'],
                'description' => $ligne['description'],
                'quantite' => $ligne['quantite'],
                'unite' => $ligne['unite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'remise_pourcent' => $ligne['remise_pourcent'],
                'taux_tva' => $ligne['taux_tva']
            ];
        }

        return $bonCommande->creerAvecLignes($entete, $lignes);
    }

    /**
     * Accepter un devis
     */
    public function accepter(int $id, ?string $dateAcceptation = null): bool
    {
        $devis = $this->find($id);
        if (!$devis || !in_array($devis['statut'], ['brouillon', 'envoye'])) {
            return false;
        }

        return $this->update($id, [
            'statut' => 'accepte',
            'date_acceptation' => $dateAcceptation ?? date('Y-m-d')
        ]);
    }

    /**
     * Refuser un devis
     */
    public function refuser(int $id, ?string $motif = null): bool
    {
        $devis = $this->find($id);
        if (!$devis || !in_array($devis['statut'], ['brouillon', 'envoye'])) {
            return false;
        }

        return $this->update($id, [
            'statut' => 'refuse',
            'motif_refus' => $motif
        ]);
    }

    /**
     * Dupliquer un devis
     */
    public function dupliquer(int $id): ?int
    {
        $original = $this->getAvecLignes($id);
        if (!$original) {
            return null;
        }

        $entete = [
            'date_devis' => date('Y-m-d'),
            'date_validite' => date('Y-m-d', strtotime('+30 days')),
            'client_id' => $original['client_id'],
            'objet' => $original['objet'],
            'introduction' => $original['introduction'],
            'conditions' => $original['conditions'],
            'devise' => $original['devise'],
            'taux_change' => $original['taux_change'],
            'statut' => 'brouillon',
            'created_by' => $original['created_by']
        ];

        return $this->creerAvecLignes($entete, $original['lignes']);
    }

    /**
     * Statistiques des devis
     */
    public function getStats(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $where = "1=1";
        $params = [];

        if ($dateDebut) {
            $where .= " AND date_devis >= ?";
            $params[] = $dateDebut;
        }
        if ($dateFin) {
            $where .= " AND date_devis <= ?";
            $params[] = $dateFin;
        }

        return $this->db->fetchOne(
            "SELECT
                COUNT(*) as nb_devis,
                COALESCE(SUM(montant_ttc), 0) as total_devis,
                COUNT(CASE WHEN statut = 'brouillon' THEN 1 END) as nb_brouillons,
                COUNT(CASE WHEN statut = 'envoye' THEN 1 END) as nb_envoyes,
                COUNT(CASE WHEN statut = 'accepte' THEN 1 END) as nb_acceptes,
                COUNT(CASE WHEN statut = 'refuse' THEN 1 END) as nb_refuses,
                COALESCE(SUM(CASE WHEN statut = 'accepte' THEN montant_ttc ELSE 0 END), 0) as total_accepte
             FROM {$this->table}
             WHERE {$where}",
            $params
        ) ?: [];
    }

    /**
     * Vérifier et marquer les devis expirés
     */
    public function marquerExpires(): int
    {
        return $this->db->execute(
            "UPDATE {$this->table}
             SET statut = 'expire'
             WHERE statut IN ('brouillon', 'envoye')
             AND date_validite < CURRENT_DATE"
        );
    }
}
