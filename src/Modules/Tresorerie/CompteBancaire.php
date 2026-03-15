<?php
/**
 * ComptaSaaS OHADA - Modèle Compte Bancaire (Banque, Caisse, Mobile Money)
 */

namespace ComptaSaaS\Modules\Tresorerie;

use ComptaSaaS\Core\Model;

class CompteBancaire extends Model
{
    protected string $table = 'comptes_bancaires';

    protected array $fillable = [
        'libelle',
        'type',
        'banque',
        'numero_compte',
        'code_agence',
        'iban',
        'bic_swift',
        'operateur',
        'numero_telephone',
        'compte_comptable',
        'solde_initial',
        'date_solde_initial',
        'devise',
        'is_default',
        'is_active'
    ];

    /**
     * Obtenir tous les comptes actifs
     */
    public function getActifs(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE is_active = TRUE ORDER BY is_default DESC, type, libelle"
        );
    }

    /**
     * Obtenir les comptes par type
     */
    public function getByType(string $type): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE type = ? AND is_active = TRUE ORDER BY libelle",
            [$type]
        );
    }

    /**
     * Obtenir les banques
     */
    public function getBanques(): array
    {
        return $this->getByType('Banque');
    }

    /**
     * Obtenir les caisses
     */
    public function getCaisses(): array
    {
        return $this->getByType('Caisse');
    }

    /**
     * Obtenir les comptes Mobile Money
     */
    public function getMobileMoney(): array
    {
        return $this->getByType('MobileMoney');
    }

    /**
     * Obtenir le compte par défaut
     */
    public function getDefault(): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM {$this->table} WHERE is_default = TRUE AND is_active = TRUE LIMIT 1"
        );
    }

    /**
     * Définir un compte comme défaut
     */
    public function setDefault(int $id): bool
    {
        try {
            $this->db->beginTransaction();

            // Retirer le défaut des autres comptes
            $this->db->query("UPDATE {$this->table} SET is_default = FALSE");

            // Définir le nouveau défaut
            $this->update($id, ['is_default' => true]);

            $this->db->commit();
            return true;

        } catch (\Exception $e) {
            $this->db->rollback();
            return false;
        }
    }

    /**
     * Calculer le solde actuel d'un compte
     */
    public function getSoldeActuel(int $id): float
    {
        $compte = $this->find($id);
        if (!$compte) return 0;

        $soldeInitial = (float) ($compte['solde_initial'] ?? 0);

        $result = $this->db->fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN type = 'Encaissement' THEN montant ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN type = 'Decaissement' THEN montant ELSE 0 END), 0) as mouvements
             FROM transactions_tresorerie
             WHERE compte_bancaire_id = ?",
            [$id]
        );

        return $soldeInitial + (float) ($result['mouvements'] ?? 0);
    }

    /**
     * Obtenir tous les comptes avec leurs soldes
     */
    public function getAvecSoldes(): array
    {
        $comptes = $this->getActifs();

        foreach ($comptes as &$compte) {
            $compte['solde_actuel'] = $this->getSoldeActuel($compte['id']);
        }

        return $comptes;
    }

    /**
     * Obtenir le total de la trésorerie
     */
    public function getTotalTresorerie(): array
    {
        $comptes = $this->getAvecSoldes();

        $totaux = [
            'total' => 0,
            'banques' => 0,
            'caisses' => 0,
            'mobile_money' => 0,
            'nb_comptes' => count($comptes)
        ];

        foreach ($comptes as $compte) {
            $totaux['total'] += $compte['solde_actuel'];

            switch ($compte['type']) {
                case 'Banque':
                    $totaux['banques'] += $compte['solde_actuel'];
                    break;
                case 'Caisse':
                    $totaux['caisses'] += $compte['solde_actuel'];
                    break;
                case 'MobileMoney':
                    $totaux['mobile_money'] += $compte['solde_actuel'];
                    break;
            }
        }

        return $totaux;
    }

    /**
     * Vérifier si le numéro de compte existe déjà
     */
    public function numeroCompteExiste(string $numeroCompte, ?int $excludeId = null): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE numero_compte = ?";
        $params = [$numeroCompte];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetchOne($sql, $params) !== null;
    }

    /**
     * Suggérer le prochain compte comptable
     */
    public function suggererCompteComptable(string $type): string
    {
        $prefixes = [
            'Banque' => '521',
            'Caisse' => '571',
            'MobileMoney' => '581'
        ];

        $prefix = $prefixes[$type] ?? '521';

        $result = $this->db->fetchOne(
            "SELECT compte_comptable FROM {$this->table}
             WHERE compte_comptable LIKE ?
             ORDER BY compte_comptable DESC LIMIT 1",
            [$prefix . '%']
        );

        if ($result) {
            $num = (int) substr($result['compte_comptable'], 3) + 1;
            return $prefix . str_pad($num, 4, '0', STR_PAD_LEFT);
        }

        return $prefix . '0001';
    }
}
