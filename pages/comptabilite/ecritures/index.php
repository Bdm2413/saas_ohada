<?php
/**
 * ComptaSaaS OHADA - Liste des écritures comptables
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Core/Model.php';
require_once SRC_PATH . '/Modules/Comptabilite/Ecriture.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;
use ComptaSaaS\Modules\Comptabilite\Ecriture;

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

$ecritureModel = new Ecriture();

// Filtres
$journal = $_GET['journal'] ?? '';
$dateDebut = $_GET['date_debut'] ?? date('Y-m-01');
$dateFin = $_GET['date_fin'] ?? date('Y-m-t');
$recherche = $_GET['q'] ?? '';

// Récupérer les journaux pour le filtre
$journaux = $ecritureModel->getJournaux();

// Récupérer les écritures
if ($recherche) {
    $ecritures = $ecritureModel->rechercher($recherche, $dateDebut, $dateFin);
} else {
    $ecritures = $ecritureModel->getByPeriode($dateDebut, $dateFin, $journal ?: null);
}

// Statistiques
$stats = $ecritureModel->getStats();

$pageTitle = 'Écritures comptables';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Écritures comptables</h1>
            <p class="text-gray-500 mt-1">Gérez vos écritures et journaux</p>
        </div>
        <a href="saisie.php"
           class="mt-4 md:mt-0 inline-flex items-center px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-green-700 transition">
            <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Nouvelle écriture
        </a>
    </div>

    <!-- Statistiques -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Total écritures</p>
            <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['total']) ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Brouillons</p>
            <p class="text-2xl font-bold text-orange-600"><?= number_format($stats['brouillons']) ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Validées</p>
            <p class="text-2xl font-bold text-green-600"><?= number_format($stats['valides']) ?></p>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Montant total</p>
            <p class="text-2xl font-bold text-gray-800"><?= number_format($stats['montant_total'], 0, ',', ' ') ?></p>
        </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Journal</label>
                <select name="journal" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green">
                    <option value="">Tous les journaux</option>
                    <?php foreach ($journaux as $j): ?>
                    <option value="<?= $j['code'] ?>" <?= $journal === $j['code'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($j['code'] . ' - ' . $j['libelle']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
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
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                <input type="text" name="q" value="<?= htmlspecialchars($recherche) ?>"
                       placeholder="N° écriture, libellé..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green">
            </div>
            <div class="flex items-end">
                <button type="submit"
                        class="w-full px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                    Filtrer
                </button>
            </div>
        </form>
    </div>

    <!-- Liste des écritures -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <?php if (empty($ecritures)): ?>
        <div class="text-center py-12">
            <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-gray-500 mb-4">Aucune écriture trouvée</p>
            <a href="saisie.php" class="text-ohada-green hover:underline">Créer votre première écriture</a>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">N° Écriture</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Journal</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($ecritures as $e): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <a href="voir.php?id=<?= $e['id'] ?>" class="text-ohada-green hover:underline font-medium">
                                <?= htmlspecialchars($e['numero_ecriture']) ?>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            <?= date('d/m/Y', strtotime($e['date_ecriture'])) ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-1 rounded bg-gray-100 text-gray-700 text-xs font-medium">
                                <?= htmlspecialchars($e['journal']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-800">
                            <?= htmlspecialchars(mb_substr($e['libelle'], 0, 50)) ?><?= mb_strlen($e['libelle']) > 50 ? '...' : '' ?>
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800">
                            <?= number_format($e['montant_total'], 0, ',', ' ') ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($e['statut'] === 'Validé'): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full bg-green-100 text-green-800 text-xs font-medium">
                                Validé
                            </span>
                            <?php else: ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full bg-orange-100 text-orange-800 text-xs font-medium">
                                Brouillon
                            </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end space-x-2">
                                <a href="voir.php?id=<?= $e['id'] ?>" class="text-gray-400 hover:text-gray-600" title="Voir">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <?php if ($e['statut'] === 'Brouillon'): ?>
                                <a href="modifier.php?id=<?= $e['id'] ?>" class="text-gray-400 hover:text-blue-600" title="Modifier">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
