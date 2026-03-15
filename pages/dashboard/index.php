<?php
/**
 * ComptaSaaS OHADA - Dashboard Principal
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;

$auth = Auth::getInstance();

// Vérifier l'authentification
if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$user = $auth->getSafeUser();
$tenant = $auth->tenant();
$db = Database::getInstance();

// Configurer le schéma du tenant
if ($tenant) {
    $db->setTenant($tenant['id']);
}

// Récupérer les statistiques (simulées pour l'instant car tables pas encore créées)
$stats = [
    'ecritures' => 0,
    'factures_en_attente' => 0,
    'tresorerie' => 0,
    'clients' => 0,
    'fournisseurs' => 0,
    'employes' => 0
];

// Vérifier les jours restants d'essai
$trialDaysLeft = 0;
if ($tenant && $tenant['subscription_status'] === 'trial' && $tenant['trial_ends_at']) {
    $trialEnds = strtotime($tenant['trial_ends_at']);
    $trialDaysLeft = max(0, ceil(($trialEnds - time()) / 86400));
}

$pageTitle = 'Tableau de bord';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<!-- Bannière essai gratuit -->
    <?php if ($tenant && $tenant['subscription_status'] === 'trial'): ?>
    <div class="bg-gradient-to-r from-ohada-green to-blue-600 rounded-lg p-4 mb-6 text-white flex items-center justify-between">
        <div class="flex items-center space-x-3">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>
                <strong><?= $trialDaysLeft ?> jours</strong> restants sur votre essai gratuit
            </span>
        </div>
        <a href="<?= BASE_URL ?>/pages/subscription/"
           class="bg-white text-ohada-green px-4 py-2 rounded-lg font-medium hover:bg-gray-100 transition">
            Choisir un plan
        </a>
    </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">
            Bonjour, <?= htmlspecialchars($user['prenom'] ?? $user['nom']) ?> !
        </h1>
        <p class="text-gray-500 mt-1">
            Voici un aperçu de votre activité - <?= htmlspecialchars($tenant['raison_sociale'] ?? '') ?>
        </p>
    </div>

    <!-- Cartes statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Trésorerie -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Trésorerie</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1">
                        <?= number_format($stats['tresorerie'], 0, ',', ' ') ?> <span class="text-sm font-normal">FCFA</span>
                    </p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/pages/tresorerie/" class="text-sm text-ohada-green hover:underline mt-3 inline-block">
                Voir détails &rarr;
            </a>
        </div>

        <!-- Factures en attente -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Factures en attente</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= $stats['factures_en_attente'] ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/pages/facturation/" class="text-sm text-ohada-green hover:underline mt-3 inline-block">
                Gérer les factures &rarr;
            </a>
        </div>

        <!-- Clients -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Clients</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= $stats['clients'] ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/pages/tiers/?type=client" class="text-sm text-ohada-green hover:underline mt-3 inline-block">
                Voir les clients &rarr;
            </a>
        </div>

        <!-- Écritures -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Écritures ce mois</p>
                    <p class="text-2xl font-bold text-gray-800 mt-1"><?= $stats['ecritures'] ?></p>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/pages/comptabilite/ecritures/" class="text-sm text-ohada-green hover:underline mt-3 inline-block">
                Saisir une écriture &rarr;
            </a>
        </div>
    </div>

    <!-- Actions rapides et activité récente -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Actions rapides -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Actions rapides</h2>

                <div class="space-y-3">
                    <a href="<?= BASE_URL ?>/pages/comptabilite/ecritures/saisie.php"
                       class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <div class="w-10 h-10 bg-ohada-green rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">Nouvelle écriture</p>
                            <p class="text-xs text-gray-500">Saisir une écriture comptable</p>
                        </div>
                    </a>

                    <a href="<?= BASE_URL ?>/pages/facturation/nouvelle.php"
                       class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <div class="w-10 h-10 bg-blue-600 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">Créer une facture</p>
                            <p class="text-xs text-gray-500">Facture client ou fournisseur</p>
                        </div>
                    </a>

                    <a href="<?= BASE_URL ?>/pages/tresorerie/operation.php"
                       class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <div class="w-10 h-10 bg-orange-500 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">Opération de trésorerie</p>
                            <p class="text-xs text-gray-500">Banque, Caisse ou Mobile Money</p>
                        </div>
                    </a>

                    <a href="<?= BASE_URL ?>/pages/rapports/"
                       class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                        <div class="w-10 h-10 bg-purple-600 rounded-lg flex items-center justify-center mr-3">
                            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div>
                            <p class="font-medium text-gray-800">Voir les rapports</p>
                            <p class="text-xs text-gray-500">Balance, Bilan, Résultat</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Plan actuel -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mt-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Votre abonnement</h2>

                <div class="flex items-center justify-between mb-4">
                    <div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium
                            <?= $tenant['subscription_status'] === 'trial' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' ?>">
                            <?= $tenant['subscription_status'] === 'trial' ? 'Essai gratuit' : ucfirst($tenant['plan_code'] ?? 'Starter') ?>
                        </span>
                    </div>
                </div>

                <div class="space-y-2 text-sm text-gray-600">
                    <p class="flex justify-between">
                        <span>Utilisateurs</span>
                        <span class="font-medium">1 / <?= $tenant['max_users'] ?? 1 ?></span>
                    </p>
                    <p class="flex justify-between">
                        <span>Entreprises</span>
                        <span class="font-medium">1 / <?= ($tenant['max_companies'] ?? 1) == -1 ? '∞' : ($tenant['max_companies'] ?? 1) ?></span>
                    </p>
                </div>

                <a href="<?= BASE_URL ?>/pages/subscription/"
                   class="block w-full text-center mt-4 py-2 border border-ohada-green text-ohada-green rounded-lg hover:bg-ohada-green hover:text-white transition">
                    Gérer l'abonnement
                </a>
            </div>
        </div>

        <!-- Activité récente et graphiques -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Graphique placeholder -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Évolution de la trésorerie</h2>
                    <select class="text-sm border border-gray-300 rounded-lg px-3 py-1">
                        <option>Ce mois</option>
                        <option>3 derniers mois</option>
                        <option>Cette année</option>
                    </select>
                </div>

                <div class="h-64 bg-gray-50 rounded-lg flex items-center justify-center">
                    <div class="text-center text-gray-400">
                        <svg class="w-12 h-12 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/>
                        </svg>
                        <p>Graphique disponible après saisie des données</p>
                    </div>
                </div>
            </div>

            <!-- Dernières opérations -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Dernières opérations</h2>
                    <a href="<?= BASE_URL ?>/pages/comptabilite/ecritures/" class="text-sm text-ohada-green hover:underline">
                        Voir tout
                    </a>
                </div>

                <div class="text-center py-8 text-gray-400">
                    <svg class="w-12 h-12 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    <p>Aucune opération récente</p>
                    <a href="<?= BASE_URL ?>/pages/comptabilite/ecritures/saisie.php"
                       class="inline-block mt-3 text-sm text-ohada-green hover:underline">
                        Commencer à saisir vos écritures
                    </a>
                </div>
            </div>

            <!-- Rappels et alertes -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-semibold text-gray-800 mb-4">Rappels</h2>

                <div class="space-y-3">
                    <div class="flex items-center p-3 bg-yellow-50 rounded-lg border border-yellow-200">
                        <svg class="w-5 h-5 text-yellow-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-yellow-800">Configuration initiale</p>
                            <p class="text-xs text-yellow-600">Complétez les paramètres de votre entreprise</p>
                        </div>
                        <a href="<?= BASE_URL ?>/pages/settings/" class="ml-auto text-yellow-600 hover:text-yellow-800">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>

                    <div class="flex items-center p-3 bg-blue-50 rounded-lg border border-blue-200">
                        <svg class="w-5 h-5 text-blue-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <div>
                            <p class="text-sm font-medium text-blue-800">Importez votre plan comptable</p>
                            <p class="text-xs text-blue-600">Personnalisez le plan comptable SYSCOHADA</p>
                        </div>
                        <a href="<?= BASE_URL ?>/pages/settings/plan_comptable.php" class="ml-auto text-blue-600 hover:text-blue-800">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
