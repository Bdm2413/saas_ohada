<?php
/**
 * ComptaSaaS OHADA - Liste des factures
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Facturation/Facture.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Facturation\Facture;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$factureModel = new Facture();

// Filtres
$statut = $_GET['statut'] ?? '';
$dateDebut = $_GET['date_debut'] ?? date('Y-m-01');
$dateFin = $_GET['date_fin'] ?? date('Y-m-t');
$recherche = $_GET['q'] ?? '';

// Récupérer les factures
if ($recherche) {
    $factures = $factureModel->rechercher($recherche, $dateDebut, $dateFin);
} elseif ($statut) {
    $factures = $factureModel->getByStatut($statut, $dateDebut, $dateFin);
} else {
    $factures = $factureModel->rechercher('', $dateDebut, $dateFin);
}

// Statistiques
$stats = $factureModel->getStats($dateDebut, $dateFin);

$pageTitle = 'Factures';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="<?= BASE_URL ?>/pages/facturation/" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Factures</h1>
                <p class="text-gray-500 text-sm"><?= count($factures) ?> facture(s) trouvée(s)</p>
            </div>
        </div>

        <a href="<?= BASE_URL ?>/pages/facturation/factures/nouvelle.php"
           class="px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-ohada-green/90 transition flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
            </svg>
            Nouvelle facture
        </a>
    </div>

    <!-- Statistiques rapides -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-gray-800"><?= $stats['nb_factures'] ?? 0 ?></div>
            <div class="text-sm text-gray-500">Total</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-gray-500"><?= $stats['nb_brouillons'] ?? 0 ?></div>
            <div class="text-sm text-gray-500">Brouillons</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-blue-600"><?= $stats['nb_envoyees'] ?? 0 ?></div>
            <div class="text-sm text-gray-500">Envoyées</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-yellow-600"><?= $stats['nb_partielles'] ?? 0 ?></div>
            <div class="text-sm text-gray-500">Partielles</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-green-600"><?= $stats['nb_payees'] ?? 0 ?></div>
            <div class="text-sm text-gray-500">Payées</div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                <input type="text" name="q" value="<?= htmlspecialchars($recherche) ?>"
                       placeholder="N° facture, client, objet..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                <select name="statut" class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Tous</option>
                    <option value="brouillon" <?= $statut === 'brouillon' ? 'selected' : '' ?>>Brouillon</option>
                    <option value="envoyee" <?= $statut === 'envoyee' ? 'selected' : '' ?>>Envoyée</option>
                    <option value="partiel" <?= $statut === 'partiel' ? 'selected' : '' ?>>Partiellement payée</option>
                    <option value="payee" <?= $statut === 'payee' ? 'selected' : '' ?>>Payée</option>
                    <option value="annulee" <?= $statut === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Du</label>
                <input type="date" name="date_debut" value="<?= $dateDebut ?>"
                       class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Au</label>
                <input type="date" name="date_fin" value="<?= $dateFin ?>"
                       class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg text-sm hover:bg-gray-700">
                Filtrer
            </button>
        </form>
    </div>

    <!-- Liste des factures -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <?php if (empty($factures)): ?>
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="mt-4 text-gray-500">Aucune facture trouvée</p>
            <a href="<?= BASE_URL ?>/pages/facturation/factures/nouvelle.php"
               class="mt-4 inline-flex items-center text-ohada-green hover:underline">
                Créer une facture
            </a>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">N°</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Objet</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant TTC</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Reste dû</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Statut</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($factures as $f): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <a href="voir.php?id=<?= $f['id'] ?>" class="font-medium text-ohada-green hover:underline">
                                <?= htmlspecialchars($f['numero']) ?>
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?= date('d/m/Y', strtotime($f['date_facture'])) ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-800">
                            <?= htmlspecialchars($f['client_nom'] ?? '-') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?= htmlspecialchars(substr($f['objet'] ?? '', 0, 40)) ?>
                            <?= strlen($f['objet'] ?? '') > 40 ? '...' : '' ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-right font-semibold text-gray-800">
                            <?= number_format($f['montant_ttc'], 0, ',', ' ') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-right <?= ($f['montant_ttc'] - $f['montant_regle']) > 0 ? 'text-red-600 font-semibold' : 'text-green-600' ?>">
                            <?= number_format($f['montant_ttc'] - $f['montant_regle'], 0, ',', ' ') ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                <?php
                                switch ($f['statut']) {
                                    case 'brouillon': echo 'bg-gray-100 text-gray-600'; break;
                                    case 'envoyee': echo 'bg-blue-100 text-blue-700'; break;
                                    case 'partiel': echo 'bg-yellow-100 text-yellow-700'; break;
                                    case 'payee': echo 'bg-green-100 text-green-700'; break;
                                    case 'annulee': echo 'bg-red-100 text-red-700'; break;
                                    default: echo 'bg-gray-100 text-gray-600';
                                }
                                ?>">
                                <?= ucfirst($f['statut']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <a href="voir.php?id=<?= $f['id'] ?>" class="text-gray-500 hover:text-gray-700" title="Voir">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>
                                <a href="pdf.php?id=<?= $f['id'] ?>" class="text-gray-500 hover:text-gray-700" title="PDF">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </a>
                                <?php if ($f['statut'] === 'brouillon'): ?>
                                <a href="modifier.php?id=<?= $f['id'] ?>" class="text-blue-500 hover:text-blue-700" title="Modifier">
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

        <!-- Totaux -->
        <div class="p-4 bg-gray-50 border-t border-gray-100">
            <div class="flex justify-end space-x-8 text-sm">
                <div>
                    <span class="text-gray-500">Total TTC:</span>
                    <span class="font-bold text-gray-800 ml-2">
                        <?= number_format($stats['total_facture'] ?? 0, 0, ',', ' ') ?> FCFA
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">Encaissé:</span>
                    <span class="font-bold text-green-600 ml-2">
                        <?= number_format($stats['total_regle'] ?? 0, 0, ',', ' ') ?> FCFA
                    </span>
                </div>
                <div>
                    <span class="text-gray-500">Reste à encaisser:</span>
                    <span class="font-bold text-red-600 ml-2">
                        <?= number_format($stats['total_impaye'] ?? 0, 0, ',', ' ') ?> FCFA
                    </span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
