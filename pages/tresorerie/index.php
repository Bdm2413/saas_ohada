<?php
/**
 * ComptaSaaS OHADA - Module Trésorerie
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Core/Model.php';
require_once SRC_PATH . '/Modules/Tresorerie/CompteBancaire.php';
require_once SRC_PATH . '/Modules/Tresorerie/Transaction.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;
use ComptaSaaS\Modules\Tresorerie\CompteBancaire;
use ComptaSaaS\Modules\Tresorerie\Transaction;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$db = Database::getInstance();
$tenant = $auth->tenant();
if ($tenant) {
    $db->setTenant($tenant['id']);
}

$compteBancaireModel = new CompteBancaire();
$transactionModel = new Transaction();

// Récupérer les comptes avec leurs soldes
$comptes = $compteBancaireModel->getAvecSoldes();
$totaux = $compteBancaireModel->getTotalTresorerie();

// Statistiques du mois
$stats = $transactionModel->getStatsPeriode(date('Y-m-01'), date('Y-m-t'));

$pageTitle = 'Trésorerie';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Trésorerie</h1>
            <p class="text-gray-500 mt-1">Gérez vos comptes bancaires, caisses et Mobile Money</p>
        </div>
        <div class="mt-4 md:mt-0 flex space-x-3">
            <a href="import.php"
               class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                Importer relevé
            </a>
            <a href="operation.php"
               class="inline-flex items-center px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Nouvelle opération
            </a>
        </div>
    </div>

    <!-- Cartes soldes -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
        <!-- Total trésorerie -->
        <div class="bg-gradient-to-br from-ohada-green to-green-700 rounded-xl p-6 text-white">
            <p class="text-white/80 text-sm">Trésorerie totale</p>
            <p class="text-3xl font-bold mt-2">
                <?= number_format($totaux['total'], 0, ',', ' ') ?>
                <span class="text-lg font-normal">FCFA</span>
            </p>
            <p class="text-white/60 text-sm mt-2"><?= $totaux['nb_comptes'] ?> comptes actifs</p>
        </div>

        <!-- Banques -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <p class="text-gray-500 text-sm">Banques</p>
                <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-2">
                <?= number_format($totaux['banques'], 0, ',', ' ') ?>
            </p>
        </div>

        <!-- Caisses -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <p class="text-gray-500 text-sm">Caisses</p>
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-2">
                <?= number_format($totaux['caisses'], 0, ',', ' ') ?>
            </p>
        </div>

        <!-- Mobile Money -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <p class="text-gray-500 text-sm">Mobile Money</p>
                <div class="w-10 h-10 bg-purple-100 rounded-full flex items-center justify-center">
                    <svg class="w-5 h-5 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
            <p class="text-2xl font-bold text-gray-800 mt-2">
                <?= number_format($totaux['mobile_money'], 0, ',', ' ') ?>
            </p>
        </div>
    </div>

    <!-- Statistiques du mois -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center">
            <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mr-4">
                <svg class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">Encaissements (ce mois)</p>
                <p class="text-xl font-bold text-green-600">
                    +<?= number_format($stats['total_encaissements'] ?? 0, 0, ',', ' ') ?>
                </p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mr-4">
                <svg class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 13l-5 5m0 0l-5-5m5 5V6"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">Décaissements (ce mois)</p>
                <p class="text-xl font-bold text-red-600">
                    -<?= number_format($stats['total_decaissements'] ?? 0, 0, ',', ' ') ?>
                </p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 flex items-center">
            <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center mr-4">
                <svg class="w-6 h-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm text-gray-500">Opérations non imputées</p>
                <p class="text-xl font-bold text-yellow-600"><?= $stats['non_imputees'] ?? 0 ?></p>
            </div>
        </div>
    </div>

    <!-- Liste des comptes -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-800">Comptes de trésorerie</h2>
            <a href="compte-nouveau.php" class="text-ohada-green hover:underline text-sm">
                + Ajouter un compte
            </a>
        </div>

        <?php if (empty($comptes)): ?>
        <div class="text-center py-12">
            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            <p class="text-gray-500 mb-4">Aucun compte configuré</p>
            <a href="compte-nouveau.php" class="text-ohada-green hover:underline">Ajouter votre premier compte</a>
        </div>
        <?php else: ?>
        <div class="divide-y divide-gray-100">
            <?php foreach ($comptes as $compte): ?>
            <div class="px-6 py-4 hover:bg-gray-50 transition">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <!-- Icône selon le type -->
                        <div class="w-12 h-12 rounded-full flex items-center justify-center mr-4
                            <?php
                            echo match($compte['type']) {
                                'Banque' => 'bg-blue-100',
                                'Caisse' => 'bg-orange-100',
                                'MobileMoney' => 'bg-purple-100',
                                default => 'bg-gray-100'
                            };
                            ?>">
                            <?php if ($compte['type'] === 'Banque'): ?>
                            <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <?php elseif ($compte['type'] === 'Caisse'): ?>
                            <svg class="w-6 h-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                            <?php else: ?>
                            <svg class="w-6 h-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            <?php endif; ?>
                        </div>

                        <div>
                            <div class="flex items-center">
                                <h3 class="font-medium text-gray-800"><?= htmlspecialchars($compte['libelle']) ?></h3>
                                <?php if ($compte['is_default']): ?>
                                <span class="ml-2 px-2 py-0.5 text-xs bg-ohada-green text-white rounded-full">Défaut</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-sm text-gray-500">
                                <?= htmlspecialchars($compte['type']) ?>
                                <?php if ($compte['banque']): ?>
                                    - <?= htmlspecialchars($compte['banque']) ?>
                                <?php endif; ?>
                                <?php if ($compte['operateur']): ?>
                                    - <?= htmlspecialchars($compte['operateur']) ?>
                                <?php endif; ?>
                                <span class="text-gray-400 ml-2">
                                    (<?= htmlspecialchars($compte['compte_comptable']) ?>)
                                </span>
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <p class="text-xl font-bold <?= $compte['solde_actuel'] >= 0 ? 'text-gray-800' : 'text-red-600' ?>">
                            <?= number_format($compte['solde_actuel'], 0, ',', ' ') ?>
                            <span class="text-sm font-normal text-gray-500"><?= $compte['devise'] ?></span>
                        </p>
                        <a href="compte.php?id=<?= $compte['id'] ?>" class="text-sm text-ohada-green hover:underline">
                            Voir les opérations
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Opérations non imputées -->
    <?php if (($stats['non_imputees'] ?? 0) > 0): ?>
    <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-xl p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <svg class="w-6 h-6 text-yellow-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h3 class="font-medium text-yellow-800">
                        <?= $stats['non_imputees'] ?> opération(s) en attente d'imputation
                    </h3>
                    <p class="text-sm text-yellow-600">
                        Ces opérations n'ont pas encore d'écriture comptable associée
                    </p>
                </div>
            </div>
            <a href="imputations.php" class="px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition">
                Imputer maintenant
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
