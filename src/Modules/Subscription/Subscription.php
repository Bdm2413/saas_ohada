<?php
/**
 * ComptaSaaS OHADA - Modèle Subscription (Abonnements)
 */

namespace ComptaSaaS\Modules\Subscription;

use ComptaSaaS\Core\Model;

class Subscription extends Model
{
    protected string $table = 'subscriptions';

    protected array $fillable = [
        'tenant_id',
        'plan_id',
        'billing_cycle',
        'starts_at',
        'ends_at',
        'status',
        'cancelled_at',
        'cancellation_reason',
        'last_payment_at',
        'next_payment_at',
        'amount',
        'currency'
    ];

    /**
     * Obtenir l'abonnement actif d'un tenant
     */
    public function getActiveForTenant(int $tenantId): ?array
    {
        return $this->db->fetchOne(
            "SELECT s.*, sp.code as plan_code, sp.name as plan_name, sp.features,
                    sp.max_users, sp.max_companies
             FROM subscriptions s
             JOIN subscription_plans sp ON s.plan_id = sp.id
             WHERE s.tenant_id = ? AND s.status = 'active'
             ORDER BY s.created_at DESC
             LIMIT 1",
            [$tenantId]
        );
    }

    /**
     * Créer un nouvel abonnement
     */
    public function createSubscription(int $tenantId, int $planId, string $billingCycle = 'monthly'): ?int
    {
        // Obtenir le plan
        $plan = $this->db->fetchOne("SELECT * FROM subscription_plans WHERE id = ?", [$planId]);
        if (!$plan) return null;

        // Calculer les dates
        $startsAt = date('Y-m-d H:i:s');
        $endsAt = $billingCycle === 'yearly'
            ? date('Y-m-d H:i:s', strtotime('+1 year'))
            : date('Y-m-d H:i:s', strtotime('+1 month'));

        $amount = $billingCycle === 'yearly' ? $plan['price_yearly'] : $plan['price_monthly'];

        // Annuler les anciens abonnements actifs
        $this->db->update('subscriptions', ['status' => 'cancelled'], "tenant_id = ? AND status = 'active'", [$tenantId]);

        // Créer le nouvel abonnement
        $subscriptionId = $this->create([
            'tenant_id' => $tenantId,
            'plan_id' => $planId,
            'billing_cycle' => $billingCycle,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => 'active',
            'amount' => $amount,
            'currency' => $plan['currency'] ?? 'XOF',
            'next_payment_at' => $endsAt
        ]);

        // Mettre à jour le tenant
        $this->db->update('tenants', [
            'subscription_plan_id' => $planId,
            'subscription_status' => 'active',
            'subscription_ends_at' => $endsAt
        ], 'id = ?', [$tenantId]);

        return $subscriptionId;
    }

    /**
     * Annuler un abonnement
     */
    public function cancel(int $subscriptionId, string $reason = null): bool
    {
        $subscription = $this->find($subscriptionId);
        if (!$subscription) return false;

        // Mettre à jour l'abonnement
        $this->update($subscriptionId, [
            'status' => 'cancelled',
            'cancelled_at' => date('Y-m-d H:i:s'),
            'cancellation_reason' => $reason
        ]);

        // Mettre à jour le tenant (reste actif jusqu'à la fin de la période)
        $this->db->update('tenants', [
            'subscription_status' => 'cancelled'
        ], 'id = ?', [$subscription['tenant_id']]);

        return true;
    }

    /**
     * Renouveler un abonnement
     */
    public function renew(int $subscriptionId): bool
    {
        $subscription = $this->find($subscriptionId);
        if (!$subscription) return false;

        $newEndsAt = $subscription['billing_cycle'] === 'yearly'
            ? date('Y-m-d H:i:s', strtotime($subscription['ends_at'] . ' +1 year'))
            : date('Y-m-d H:i:s', strtotime($subscription['ends_at'] . ' +1 month'));

        $this->update($subscriptionId, [
            'ends_at' => $newEndsAt,
            'status' => 'active',
            'last_payment_at' => date('Y-m-d H:i:s'),
            'next_payment_at' => $newEndsAt
        ]);

        // Mettre à jour le tenant
        $this->db->update('tenants', [
            'subscription_status' => 'active',
            'subscription_ends_at' => $newEndsAt
        ], 'id = ?', [$subscription['tenant_id']]);

        return true;
    }

    /**
     * Changer de plan
     */
    public function changePlan(int $tenantId, int $newPlanId): ?int
    {
        $currentSub = $this->getActiveForTenant($tenantId);
        $billingCycle = $currentSub ? $currentSub['billing_cycle'] : 'monthly';

        return $this->createSubscription($tenantId, $newPlanId, $billingCycle);
    }

    /**
     * Obtenir les abonnements expirés
     */
    public function getExpired(): array
    {
        return $this->db->fetchAll(
            "SELECT s.*, t.raison_sociale, t.email
             FROM subscriptions s
             JOIN tenants t ON s.tenant_id = t.id
             WHERE s.status = 'active'
             AND s.ends_at < NOW()"
        );
    }

    /**
     * Obtenir les abonnements bientôt expirés (7 jours)
     */
    public function getExpiringSoon(): array
    {
        return $this->db->fetchAll(
            "SELECT s.*, t.raison_sociale, t.email
             FROM subscriptions s
             JOIN tenants t ON s.tenant_id = t.id
             WHERE s.status = 'active'
             AND s.ends_at BETWEEN NOW() AND NOW() + INTERVAL '7 days'"
        );
    }

    /**
     * Créer une facture d'abonnement
     */
    public function createInvoice(int $subscriptionId): ?int
    {
        $subscription = $this->find($subscriptionId);
        if (!$subscription) return null;

        $tenant = $this->db->fetchOne("SELECT * FROM tenants WHERE id = ?", [$subscription['tenant_id']]);
        if (!$tenant) return null;

        // Générer le numéro de facture
        $year = date('Y');
        $lastInvoice = $this->db->fetchOne(
            "SELECT invoice_number FROM subscription_invoices
             WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1",
            ["SAAS-{$year}-%"]
        );

        $sequence = 1;
        if ($lastInvoice) {
            preg_match('/SAAS-\d{4}-(\d+)/', $lastInvoice['invoice_number'], $matches);
            $sequence = ((int) ($matches[1] ?? 0)) + 1;
        }

        $invoiceNumber = sprintf("SAAS-%d-%05d", $year, $sequence);

        // Calculer les montants
        $subtotal = $subscription['amount'];
        $taxRate = 0.1925; // TVA 19.25% Cameroun
        $taxAmount = round($subtotal * $taxRate, 2);
        $total = $subtotal + $taxAmount;

        // Période
        $periodStart = date('Y-m-d', strtotime($subscription['starts_at']));
        $periodEnd = date('Y-m-d', strtotime($subscription['ends_at']));

        return $this->db->insert('subscription_invoices', [
            'subscription_id' => $subscriptionId,
            'tenant_id' => $subscription['tenant_id'],
            'invoice_number' => $invoiceNumber,
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $total,
            'currency' => $subscription['currency'],
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'status' => 'pending',
            'due_date' => date('Y-m-d', strtotime('+15 days'))
        ]);
    }

    /**
     * Obtenir les plans disponibles
     */
    public function getPlans(): array
    {
        return $this->db->fetchAll(
            "SELECT * FROM subscription_plans WHERE is_active = TRUE ORDER BY sort_order ASC"
        );
    }

    /**
     * Obtenir un plan par code
     */
    public function getPlanByCode(string $code): ?array
    {
        return $this->db->fetchOne(
            "SELECT * FROM subscription_plans WHERE code = ? AND is_active = TRUE",
            [$code]
        );
    }
}
