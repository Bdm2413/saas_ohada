<?php
/**
 * ComptaSaaS OHADA - Modèle Tenant (Entreprise cliente)
 */

namespace ComptaSaaS\Modules\Tenant;

use ComptaSaaS\Core\Model;

class Tenant extends Model
{
    protected string $table = 'tenants';

    protected array $fillable = [
        'raison_sociale',
        'sigle',
        'forme_juridique',
        'capital',
        'rccm',
        'numero_contribuable',
        'regime_fiscal',
        'adresse',
        'ville',
        'pays',
        'code_postal',
        'telephone',
        'email',
        'site_web',
        'devise',
        'langue',
        'fuseau_horaire',
        'logo_url',
        'subscription_plan_id',
        'subscription_status',
        'trial_ends_at',
        'subscription_ends_at',
        'is_active'
    ];

    /**
     * Créer un nouveau tenant avec son schéma
     */
    public function createWithSchema(array $data): ?int
    {
        try {
            $this->db->beginTransaction();

            // Générer le nom du schéma
            $data['schema_name'] = 'tenant_' . time() . '_' . substr(md5(uniqid()), 0, 6);

            // Créer le tenant
            $tenantId = $this->create($data);

            // Créer le schéma dédié
            $this->db->createTenantSchema($tenantId);

            $this->db->commit();

            return $tenantId;
        } catch (\Exception $e) {
            $this->db->rollback();
            error_log("Erreur création tenant: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtenir le tenant avec son plan
     */
    public function findWithPlan(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT t.*, sp.code as plan_code, sp.name as plan_name, sp.features as plan_features,
                    sp.max_users, sp.max_companies
             FROM tenants t
             LEFT JOIN subscription_plans sp ON t.subscription_plan_id = sp.id
             WHERE t.id = ?",
            [$id]
        );
    }

    /**
     * Compter les utilisateurs du tenant
     */
    public function countUsers(int $tenantId): int
    {
        $result = $this->db->fetchOne(
            "SELECT COUNT(*) as count FROM users WHERE tenant_id = ? AND deleted_at IS NULL",
            [$tenantId]
        );
        return (int) $result['count'];
    }

    /**
     * Vérifier si le tenant peut ajouter des utilisateurs
     */
    public function canAddUser(int $tenantId): bool
    {
        $tenant = $this->findWithPlan($tenantId);
        if (!$tenant) return false;

        // -1 = illimité
        if ($tenant['max_users'] == -1) return true;

        $currentUsers = $this->countUsers($tenantId);
        return $currentUsers < $tenant['max_users'];
    }

    /**
     * Vérifier si l'abonnement est actif
     */
    public function hasActiveSubscription(int $tenantId): bool
    {
        $tenant = $this->find($tenantId);
        if (!$tenant) return false;

        $status = $tenant['subscription_status'];

        // En période d'essai
        if ($status === 'trial' && $tenant['trial_ends_at']) {
            return strtotime($tenant['trial_ends_at']) > time();
        }

        // Abonnement actif
        return $status === 'active';
    }

    /**
     * Mettre à jour le statut d'abonnement
     */
    public function updateSubscriptionStatus(int $tenantId, string $status): bool
    {
        return $this->update($tenantId, ['subscription_status' => $status]);
    }

    /**
     * Obtenir les tenants expirés
     */
    public function getExpiredTrials(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM tenants
             WHERE subscription_status = 'trial'
             AND trial_ends_at < NOW()
             AND is_active = TRUE"
        );
    }

    /**
     * Statistiques du tenant
     */
    public function getStats(int $tenantId): array
    {
        // Passer au schéma du tenant
        $this->db->setTenant($tenantId);

        $stats = [
            'users' => $this->countUsers($tenantId)
        ];

        // Compter les écritures
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM ecritures");
        $stats['ecritures'] = (int) ($result['count'] ?? 0);

        // Compter les factures
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM factures");
        $stats['factures'] = (int) ($result['count'] ?? 0);

        // Compter les tiers
        $result = $this->db->fetchOne("SELECT COUNT(*) as count FROM plan_tiers");
        $stats['tiers'] = (int) ($result['count'] ?? 0);

        return $stats;
    }
}
