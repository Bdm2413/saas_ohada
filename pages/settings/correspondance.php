<?php
/**
 * ComptaSaaS OHADA - Gestion du Tableau de Correspondance
 * Mapping des comptes SYSCOHADA vers les positions des états financiers
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Comptabilite/TableCorrespondance.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Comptabilite\TableCorrespondance;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$correspondance = new TableCorrespondance();

// Filtres
$classe = isset($_GET['classe']) ? (int) $_GET['classe'] : null;
$tableau = $_GET['tableau'] ?? '';
$search = $_GET['search'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

// Messages
$message = '';
$messageType = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'Token CSRF invalide. Veuillez rafraîchir la page.';
        $messageType = 'error';
    } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $data = [
            'compte' => (int) ($_POST['compte'] ?? 0),
            'classe' => (int) ($_POST['classe'] ?? 0),
            'libelle' => trim($_POST['libelle'] ?? ''),
            'tableau' => $_POST['tableau'] ?? 'Bilan',
            'bd' => trim($_POST['bd'] ?? '') ?: null,
            'bc' => trim($_POST['bc'] ?? '') ?: null,
            'rd' => trim($_POST['rd'] ?? '') ?: null,
            'rc' => trim($_POST['rc'] ?? '') ?: null,
        ];

        // Validation
        if ($data['compte'] < 1000 || $data['compte'] > 9999) {
            $message = 'Le compte doit être un nombre à 4 chiffres (1000-9999).';
            $messageType = 'error';
        } elseif ($data['classe'] < 1 || $data['classe'] > 9) {
            $message = 'La classe doit être comprise entre 1 et 9.';
            $messageType = 'error';
        } elseif (empty($data['libelle'])) {
            $message = 'Le libellé est obligatoire.';
            $messageType = 'error';
        } else {
            try {
                if ($action === 'create') {
                    // Vérifier que le compte n'existe pas déjà
                    $existing = $correspondance->findByCompte($data['compte']);
                    if ($existing) {
                        $message = 'Ce compte existe déjà dans le tableau de correspondance.';
                        $messageType = 'error';
                    } else {
                        $correspondance->create($data);
                        $message = 'Correspondance créée avec succès.';
                        $messageType = 'success';
                    }
                } else {
                    $id = (int) ($_POST['id'] ?? 0);
                    $correspondance->update($id, $data);
                    $message = 'Correspondance mise à jour avec succès.';
                    $messageType = 'success';
                }
            } catch (Exception $e) {
                $message = 'Erreur : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $correspondance->delete($id);
            $message = 'Correspondance supprimée avec succès.';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Erreur : ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'sync') {
        try {
            $nbUpdated = $correspondance->synchroniserPlanComptable();
            $message = "{$nbUpdated} compte(s) du plan comptable mis à jour.";
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Erreur : ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    } // Fin du else CSRF
}

// Récupérer les données
$allData = $correspondance->getAll();

// Filtrer
$filtered = array_filter($allData, function($item) use ($classe, $tableau, $search) {
    if ($classe && $item['classe'] != $classe) return false;
    if ($tableau && $item['tableau'] != $tableau) return false;
    if ($search && stripos($item['libelle'], $search) === false && strpos((string)$item['compte'], $search) === false) return false;
    return true;
});

// Pagination
$total = count($filtered);
$totalPages = ceil($total / $perPage);
$offset = ($page - 1) * $perPage;
$items = array_slice($filtered, $offset, $perPage);

// Statistiques
$stats = $correspondance->getStats();

// Positions disponibles
$positionsBilan = TableCorrespondance::POSITIONS_BILAN_ACTIF + TableCorrespondance::POSITIONS_BILAN_PASSIF;
$positionsResultat = TableCorrespondance::POSITIONS_RESULTAT;

$pageTitle = 'Tableau de correspondance SYSCOHADA';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8" x-data="correspondanceManager()">
    <!-- En-tête -->
    <div class="mb-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Tableau de correspondance SYSCOHADA</h1>
                <p class="text-gray-500 mt-1">Mapping des comptes vers les positions des états financiers</p>
            </div>
            <div class="flex items-center space-x-3">
                <form method="POST" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                    <input type="hidden" name="action" value="sync">
                    <button type="submit" class="px-4 py-2 border border-gray-300 rounded-lg text-sm hover:bg-gray-50"
                            onclick="return confirm('Synchroniser le plan comptable avec le tableau de correspondance ?')">
                        <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Synchroniser
                    </button>
                </form>
                <button @click="openModal()" class="px-4 py-2 bg-ohada-green text-white rounded-lg text-sm hover:bg-ohada-green/90">
                    <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Ajouter
                </button>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Statistiques -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 text-center">
            <div class="text-2xl font-bold text-gray-800"><?= $stats['total'] ?? 0 ?></div>
            <div class="text-xs text-gray-500">Total</div>
        </div>
        <div class="bg-blue-50 rounded-lg shadow-sm border border-blue-100 p-4 text-center">
            <div class="text-2xl font-bold text-blue-600"><?= $stats['bilan'] ?? 0 ?></div>
            <div class="text-xs text-blue-600">Bilan</div>
        </div>
        <div class="bg-purple-50 rounded-lg shadow-sm border border-purple-100 p-4 text-center">
            <div class="text-2xl font-bold text-purple-600"><?= $stats['resultat'] ?? 0 ?></div>
            <div class="text-xs text-purple-600">Résultat</div>
        </div>
        <div class="bg-green-50 rounded-lg shadow-sm border border-green-100 p-4 text-center">
            <div class="text-2xl font-bold text-green-600"><?= $stats['positions_bd'] ?? 0 ?></div>
            <div class="text-xs text-green-600">Positions BD</div>
        </div>
        <div class="bg-orange-50 rounded-lg shadow-sm border border-orange-100 p-4 text-center">
            <div class="text-2xl font-bold text-orange-600"><?= $stats['positions_bc'] ?? 0 ?></div>
            <div class="text-xs text-orange-600">Positions BC</div>
        </div>
        <div class="bg-red-50 rounded-lg shadow-sm border border-red-100 p-4 text-center">
            <div class="text-2xl font-bold text-red-600"><?= $stats['positions_rd'] ?? 0 ?></div>
            <div class="text-xs text-red-600">Positions RD</div>
        </div>
        <div class="bg-teal-50 rounded-lg shadow-sm border border-teal-100 p-4 text-center">
            <div class="text-2xl font-bold text-teal-600"><?= $stats['positions_rc'] ?? 0 ?></div>
            <div class="text-xs text-teal-600">Positions RC</div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Recherche</label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                       placeholder="Compte ou libellé..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Classe</label>
                <select name="classe" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Toutes les classes</option>
                    <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?= $i ?>" <?= $classe == $i ? 'selected' : '' ?>>Classe <?= $i ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tableau</label>
                <select name="tableau" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Tous</option>
                    <option value="Bilan" <?= $tableau === 'Bilan' ? 'selected' : '' ?>>Bilan</option>
                    <option value="Résultat" <?= $tableau === 'Résultat' ? 'selected' : '' ?>>Compte de Résultat</option>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-gray-800 text-white rounded-lg text-sm hover:bg-gray-700">
                    Filtrer
                </button>
            </div>
            <div class="flex items-end">
                <a href="?" class="w-full px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-50 text-center">
                    Réinitialiser
                </a>
            </div>
        </form>
    </div>

    <!-- Tableau -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100">
            <span class="text-sm text-gray-600"><?= $total ?> correspondance(s) trouvée(s)</span>
        </div>

        <?php if (empty($items)): ?>
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="mt-4 text-gray-500">Aucune correspondance trouvée</p>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Compte</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Classe</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Tableau</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">BD</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">BC</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">RD</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">RC</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($items as $item): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-mono font-semibold text-gray-800">
                            <?= $item['compte'] ?>
                        </td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium
                                <?php
                                $colors = [
                                    1 => 'bg-blue-100 text-blue-800',
                                    2 => 'bg-green-100 text-green-800',
                                    3 => 'bg-yellow-100 text-yellow-800',
                                    4 => 'bg-orange-100 text-orange-800',
                                    5 => 'bg-purple-100 text-purple-800',
                                    6 => 'bg-red-100 text-red-800',
                                    7 => 'bg-teal-100 text-teal-800',
                                    8 => 'bg-gray-100 text-gray-800',
                                ];
                                echo $colors[$item['classe']] ?? 'bg-gray-100 text-gray-800';
                                ?>">
                                <?= $item['classe'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?= htmlspecialchars($item['libelle']) ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium
                                <?= $item['tableau'] === 'Bilan' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800' ?>">
                                <?= $item['tableau'] ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($item['bd']): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 text-green-800"
                                  title="<?= htmlspecialchars($positionsBilan[$item['bd']] ?? $item['bd']) ?>">
                                <?= $item['bd'] ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($item['bc']): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-orange-100 text-orange-800"
                                  title="<?= htmlspecialchars($positionsBilan[$item['bc']] ?? $item['bc']) ?>">
                                <?= $item['bc'] ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($item['rd']): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-100 text-red-800"
                                  title="<?= htmlspecialchars($positionsResultat[$item['rd']] ?? $item['rd']) ?>">
                                <?= $item['rd'] ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($item['rc']): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-teal-100 text-teal-800"
                                  title="<?= htmlspecialchars($positionsResultat[$item['rc']] ?? $item['rc']) ?>">
                                <?= $item['rc'] ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-300">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center space-x-2">
                                <button @click="editItem(<?= htmlspecialchars(json_encode($item)) ?>)"
                                        class="text-blue-600 hover:text-blue-800" title="Modifier">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('Supprimer cette correspondance ?')">
                                    <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Supprimer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="p-4 border-t border-gray-100 flex items-center justify-between">
            <div class="text-sm text-gray-500">
                Page <?= $page ?> sur <?= $totalPages ?>
            </div>
            <div class="flex space-x-2">
                <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&classe=<?= $classe ?>&tableau=<?= urlencode($tableau) ?>&search=<?= urlencode($search) ?>"
                   class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">
                    Précédent
                </a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>&classe=<?= $classe ?>&tableau=<?= urlencode($tableau) ?>&search=<?= urlencode($search) ?>"
                   class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">
                    Suivant
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Modal -->
    <div x-show="showModal" x-cloak
         class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
         @click.self="showModal = false">
        <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full mx-4 max-h-[90vh] overflow-y-auto">
            <div class="p-6 border-b border-gray-100">
                <h3 class="text-lg font-semibold text-gray-800" x-text="editMode ? 'Modifier la correspondance' : 'Nouvelle correspondance'"></h3>
            </div>

            <form method="POST" class="p-6">
                <input type="hidden" name="csrf_token" value="<?= Auth::generateCsrfToken() ?>">
                <input type="hidden" name="action" x-bind:value="editMode ? 'update' : 'create'">
                <input type="hidden" name="id" x-bind:value="formData.id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Compte (4 chiffres) *</label>
                        <input type="number" name="compte" x-model="formData.compte" required
                               min="1000" max="9999" placeholder="Ex: 1011"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Classe *</label>
                        <select name="classe" x-model="formData.classe" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?= $i ?>"><?= $i ?> - <?php
                                $labels = [
                                    1 => 'Ressources durables',
                                    2 => 'Actif immobilisé',
                                    3 => 'Stocks',
                                    4 => 'Tiers',
                                    5 => 'Trésorerie',
                                    6 => 'Charges',
                                    7 => 'Produits',
                                    8 => 'HAO & Impôts'
                                ];
                                echo $labels[$i];
                            ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Libellé *</label>
                    <input type="text" name="libelle" x-model="formData.libelle" required
                           placeholder="Intitulé du compte"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tableau *</label>
                    <div class="flex space-x-4">
                        <label class="flex items-center">
                            <input type="radio" name="tableau" value="Bilan" x-model="formData.tableau"
                                   class="mr-2 text-ohada-green">
                            <span>Bilan</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="tableau" value="Résultat" x-model="formData.tableau"
                                   class="mr-2 text-ohada-green">
                            <span>Compte de Résultat</span>
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            BD <span class="text-xs text-gray-400">(Bilan Débit)</span>
                        </label>
                        <input type="text" name="bd" x-model="formData.bd" maxlength="10"
                               placeholder="Ex: AI, AC"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            BC <span class="text-xs text-gray-400">(Bilan Crédit)</span>
                        </label>
                        <input type="text" name="bc" x-model="formData.bc" maxlength="10"
                               placeholder="Ex: CA, PC"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            RD <span class="text-xs text-gray-400">(Résultat Débit)</span>
                        </label>
                        <input type="text" name="rd" x-model="formData.rd" maxlength="10"
                               placeholder="Ex: RA, RK"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            RC <span class="text-xs text-gray-400">(Résultat Crédit)</span>
                        </label>
                        <input type="text" name="rc" x-model="formData.rc" maxlength="10"
                               placeholder="Ex: TA, TJ"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg uppercase">
                    </div>
                </div>

                <!-- Légende des positions -->
                <div class="mb-6 p-4 bg-gray-50 rounded-lg text-xs">
                    <div class="font-semibold mb-2">Légende des positions courantes :</div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <div class="font-medium text-blue-600 mb-1">Bilan Actif (BD)</div>
                            <div class="text-gray-600">AI=Actif immobilisé, AC=Actif circulant, TA=Trésorerie</div>
                        </div>
                        <div>
                            <div class="font-medium text-orange-600 mb-1">Bilan Passif (BC)</div>
                            <div class="text-gray-600">CA=Capital, PC=Passif circulant, DF=Dettes financières</div>
                        </div>
                        <div>
                            <div class="font-medium text-red-600 mb-1">Charges (RD)</div>
                            <div class="text-gray-600">RA-RW=Charges par nature</div>
                        </div>
                        <div>
                            <div class="font-medium text-teal-600 mb-1">Produits (RC)</div>
                            <div class="text-gray-600">TA-TR=Produits par nature</div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" @click="showModal = false"
                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Annuler
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-ohada-green/90">
                        <span x-text="editMode ? 'Mettre à jour' : 'Créer'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function correspondanceManager() {
    return {
        showModal: false,
        editMode: false,
        formData: {
            id: null,
            compte: '',
            classe: 1,
            libelle: '',
            tableau: 'Bilan',
            bd: '',
            bc: '',
            rd: '',
            rc: ''
        },

        openModal() {
            this.editMode = false;
            this.formData = {
                id: null,
                compte: '',
                classe: 1,
                libelle: '',
                tableau: 'Bilan',
                bd: '',
                bc: '',
                rd: '',
                rc: ''
            };
            this.showModal = true;
        },

        editItem(item) {
            this.editMode = true;
            this.formData = {
                id: item.id,
                compte: item.compte,
                classe: item.classe,
                libelle: item.libelle,
                tableau: item.tableau,
                bd: item.bd || '',
                bc: item.bc || '',
                rd: item.rd || '',
                rc: item.rc || ''
            };
            this.showModal = true;
        }
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
