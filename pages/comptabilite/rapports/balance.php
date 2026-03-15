<?php
/**
 * ComptaSaaS OHADA - Balance Générale
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Comptabilite/Rapports.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;
use ComptaSaaS\Modules\Comptabilite\Rapports;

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

$rapports = new Rapports();

// Filtres
$dateDebut = $_GET['date_debut'] ?? date('Y-01-01');
$dateFin = $_GET['date_fin'] ?? date('Y-m-d');
$vueParClasse = isset($_GET['par_classe']);

// Générer la balance
if ($vueParClasse) {
    $balance = $rapports->balanceParClasse($dateDebut, $dateFin);
} else {
    $balance = $rapports->balanceGenerale($dateDebut, $dateFin);
}

// Calculer les totaux
$totalDebit = 0;
$totalCredit = 0;
foreach ($balance as $ligne) {
    if ($vueParClasse) {
        $totalDebit += $ligne['total_debit'];
        $totalCredit += $ligne['total_credit'];
    } else {
        $totalDebit += $ligne['total_debit'];
        $totalCredit += $ligne['total_credit'];
    }
}

$pageTitle = 'Balance Générale';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Balance Générale</h1>
            <p class="text-gray-500 mt-1">
                Du <?= date('d/m/Y', strtotime($dateDebut)) ?> au <?= date('d/m/Y', strtotime($dateFin)) ?>
            </p>
        </div>
        <div class="mt-4 md:mt-0 flex space-x-2">
            <a href="?date_debut=<?= $dateDebut ?>&date_fin=<?= $dateFin ?>&export=pdf"
               class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                PDF
            </a>
            <a href="?date_debut=<?= $dateDebut ?>&date_fin=<?= $dateFin ?>&export=excel"
               class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Excel
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
                <input type="date" name="date_debut" value="<?= $dateDebut ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
                <input type="date" name="date_fin" value="<?= $dateFin ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green">
            </div>
            <div class="flex items-end">
                <label class="flex items-center">
                    <input type="checkbox" name="par_classe" <?= $vueParClasse ? 'checked' : '' ?>
                           class="w-4 h-4 text-ohada-green border-gray-300 rounded">
                    <span class="ml-2 text-sm text-gray-700">Grouper par classe</span>
                </label>
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="w-full px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                    Actualiser
                </button>
            </div>
        </form>
    </div>

    <!-- Balance -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <?php if (empty($balance)): ?>
        <div class="text-center py-12">
            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-gray-500">Aucune donnée pour la période sélectionnée</p>
        </div>
        <?php else: ?>

        <?php if ($vueParClasse): ?>
        <!-- Vue par classe -->
        <?php foreach ($balance as $classe): ?>
        <div class="border-b border-gray-200 last:border-b-0">
            <div class="bg-gray-50 px-4 py-3 flex items-center justify-between">
                <h3 class="font-semibold text-gray-800">
                    Classe <?= $classe['classe'] ?> - <?= $classe['libelle'] ?>
                </h3>
                <div class="flex space-x-6 text-sm">
                    <span class="text-gray-600">Débit: <strong><?= number_format($classe['total_debit'], 0, ',', ' ') ?></strong></span>
                    <span class="text-gray-600">Crédit: <strong><?= number_format($classe['total_credit'], 0, ',', ' ') ?></strong></span>
                    <span class="<?= $classe['solde'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        Solde: <strong><?= number_format($classe['solde'], 0, ',', ' ') ?></strong>
                    </span>
                </div>
            </div>
            <table class="w-full">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase w-24">Compte</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Intitulé</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-32">Débit</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-32">Crédit</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase w-32">Solde</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($classe['comptes'] as $compte): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono text-sm"><?= htmlspecialchars($compte['compte']) ?></td>
                        <td class="px-4 py-2 text-gray-800"><?= htmlspecialchars($compte['intitule']) ?></td>
                        <td class="px-4 py-2 text-right"><?= $compte['total_debit'] > 0 ? number_format($compte['total_debit'], 0, ',', ' ') : '' ?></td>
                        <td class="px-4 py-2 text-right"><?= $compte['total_credit'] > 0 ? number_format($compte['total_credit'], 0, ',', ' ') : '' ?></td>
                        <td class="px-4 py-2 text-right <?= $compte['solde'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                            <?= number_format($compte['solde'], 0, ',', ' ') ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>

        <?php else: ?>
        <!-- Vue normale -->
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase w-24">Compte</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Intitulé</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase w-32">Débit</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase w-32">Crédit</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase w-32">Solde D</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase w-32">Solde C</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($balance as $ligne): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 font-mono text-sm"><?= htmlspecialchars($ligne['compte']) ?></td>
                        <td class="px-4 py-2 text-gray-800"><?= htmlspecialchars($ligne['intitule']) ?></td>
                        <td class="px-4 py-2 text-right"><?= $ligne['total_debit'] > 0 ? number_format($ligne['total_debit'], 0, ',', ' ') : '' ?></td>
                        <td class="px-4 py-2 text-right"><?= $ligne['total_credit'] > 0 ? number_format($ligne['total_credit'], 0, ',', ' ') : '' ?></td>
                        <td class="px-4 py-2 text-right text-green-600">
                            <?= $ligne['solde'] > 0 ? number_format($ligne['solde'], 0, ',', ' ') : '' ?>
                        </td>
                        <td class="px-4 py-2 text-right text-red-600">
                            <?= $ligne['solde'] < 0 ? number_format(abs($ligne['solde']), 0, ',', ' ') : '' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-100 font-semibold">
                    <tr>
                        <td colspan="2" class="px-4 py-3 text-right">TOTAUX</td>
                        <td class="px-4 py-3 text-right"><?= number_format($totalDebit, 0, ',', ' ') ?></td>
                        <td class="px-4 py-3 text-right"><?= number_format($totalCredit, 0, ',', ' ') ?></td>
                        <td class="px-4 py-3 text-right text-green-600">
                            <?= number_format(array_sum(array_map(fn($l) => max(0, $l['solde']), $balance)), 0, ',', ' ') ?>
                        </td>
                        <td class="px-4 py-3 text-right text-red-600">
                            <?= number_format(abs(array_sum(array_map(fn($l) => min(0, $l['solde']), $balance))), 0, ',', ' ') ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
