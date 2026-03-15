<?php
/**
 * ComptaSaaS OHADA - Saisie d'écriture comptable
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Core/Model.php';
require_once SRC_PATH . '/Modules/Comptabilite/Ecriture.php';
require_once SRC_PATH . '/Modules/Comptabilite/PlanComptable.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;
use ComptaSaaS\Modules\Comptabilite\Ecriture;
use ComptaSaaS\Modules\Comptabilite\PlanComptable;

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
$planComptable = new PlanComptable();

$error = '';
$success = '';

// Récupérer les journaux
$journaux = $ecritureModel->getJournaux();

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        try {
            $entete = [
                'date_ecriture' => $_POST['date_ecriture'],
                'journal' => $_POST['journal'],
                'libelle' => $_POST['libelle'],
                'reference_piece' => $_POST['reference_piece'] ?? null,
                'statut' => 'Brouillon',
                'created_by' => $auth->user()['id']
            ];

            $lignes = [];
            $comptes = $_POST['compte'] ?? [];
            $libelles = $_POST['ligne_libelle'] ?? [];
            $debits = $_POST['debit'] ?? [];
            $credits = $_POST['credit'] ?? [];

            for ($i = 0; $i < count($comptes); $i++) {
                if (!empty($comptes[$i]) && ((float)$debits[$i] > 0 || (float)$credits[$i] > 0)) {
                    $lignes[] = [
                        'compte' => $comptes[$i],
                        'libelle' => $libelles[$i] ?? '',
                        'debit' => (float)($debits[$i] ?? 0),
                        'credit' => (float)($credits[$i] ?? 0)
                    ];
                }
            }

            if (count($lignes) < 2) {
                throw new \Exception('Une écriture doit avoir au moins 2 lignes.');
            }

            $ecritureId = $ecritureModel->creerAvecLignes($entete, $lignes);

            if ($ecritureId) {
                header('Location: voir.php?id=' . $ecritureId . '&created=1');
                exit;
            }

        } catch (\Exception $e) {
            $error = $e->getMessage();
        }
    }
}

$csrfToken = Auth::generateCsrfToken();
$pageTitle = 'Nouvelle écriture';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Saisie d'écriture comptable</h1>
            <p class="text-gray-500 mt-1">Créez une nouvelle écriture dans le journal de votre choix</p>
        </div>
        <a href="index.php" class="text-gray-600 hover:text-gray-800 flex items-center">
            <svg class="w-5 h-5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Retour à la liste
        </a>
    </div>

    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="form-ecriture" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

        <!-- En-tête de l'écriture -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">En-tête de l'écriture</h2>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label for="date_ecriture" class="block text-sm font-medium text-gray-700 mb-1">
                        Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="date_ecriture" name="date_ecriture" required
                           value="<?= date('Y-m-d') ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                </div>

                <div>
                    <label for="journal" class="block text-sm font-medium text-gray-700 mb-1">
                        Journal <span class="text-red-500">*</span>
                    </label>
                    <select id="journal" name="journal" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        <option value="">Sélectionner...</option>
                        <?php foreach ($journaux as $j): ?>
                        <option value="<?= $j['code'] ?>"><?= htmlspecialchars($j['code'] . ' - ' . $j['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="reference_piece" class="block text-sm font-medium text-gray-700 mb-1">
                        Référence pièce
                    </label>
                    <input type="text" id="reference_piece" name="reference_piece"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                           placeholder="N° facture, reçu...">
                </div>

                <div>
                    <label for="libelle" class="block text-sm font-medium text-gray-700 mb-1">
                        Libellé général <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="libelle" name="libelle" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"
                           placeholder="Description de l'opération">
                </div>
            </div>
        </div>

        <!-- Lignes de l'écriture -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800">Lignes de l'écriture</h2>
                <button type="button" onclick="ajouterLigne()"
                        class="inline-flex items-center px-3 py-2 bg-ohada-green text-white rounded-lg hover:bg-green-700 transition">
                    <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Ajouter une ligne
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full" id="table-lignes">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase w-40">Compte</th>
                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase w-32">Débit</th>
                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase w-32">Crédit</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="lignes-body">
                        <!-- Ligne 1 - Débit -->
                        <tr class="ligne-ecriture border-b">
                            <td class="px-3 py-2">
                                <input type="text" name="compte[]" required
                                       class="compte-input w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                                       placeholder="N° compte" autocomplete="off">
                                <div class="compte-suggestions hidden absolute z-10 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="ligne_libelle[]"
                                       class="w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                                       placeholder="Libellé de la ligne">
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" name="debit[]" step="0.01" min="0"
                                       class="debit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                                       placeholder="0">
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" name="credit[]" step="0.01" min="0"
                                       class="credit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                                       placeholder="0">
                            </td>
                            <td class="px-3 py-2">
                                <button type="button" onclick="supprimerLigne(this)"
                                        class="text-red-500 hover:text-red-700 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                        <!-- Ligne 2 - Crédit -->
                        <tr class="ligne-ecriture border-b">
                            <td class="px-3 py-2">
                                <input type="text" name="compte[]" required
                                       class="compte-input w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                                       placeholder="N° compte" autocomplete="off">
                                <div class="compte-suggestions hidden absolute z-10 bg-white border border-gray-300 rounded-lg shadow-lg max-h-48 overflow-y-auto"></div>
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="ligne_libelle[]"
                                       class="w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                                       placeholder="Libellé de la ligne">
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" name="debit[]" step="0.01" min="0"
                                       class="debit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                                       placeholder="0">
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" name="credit[]" step="0.01" min="0"
                                       class="credit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                                       placeholder="0">
                            </td>
                            <td class="px-3 py-2">
                                <button type="button" onclick="supprimerLigne(this)"
                                        class="text-red-500 hover:text-red-700 p-1">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr>
                            <td colspan="2" class="px-3 py-2 text-right font-semibold text-gray-700">TOTAUX</td>
                            <td class="px-3 py-2 text-right font-semibold text-gray-800" id="total-debit">0</td>
                            <td class="px-3 py-2 text-right font-semibold text-gray-800" id="total-credit">0</td>
                            <td></td>
                        </tr>
                        <tr id="row-ecart" class="hidden">
                            <td colspan="2" class="px-3 py-2 text-right font-semibold text-red-600">ÉCART</td>
                            <td colspan="2" class="px-3 py-2 text-center font-semibold text-red-600" id="ecart">0</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Boutons d'action -->
        <div class="flex justify-end space-x-4">
            <a href="index.php"
               class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                Annuler
            </a>
            <button type="submit" id="btn-submit"
                    class="px-6 py-3 bg-ohada-green text-white rounded-lg hover:bg-green-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                Enregistrer l'écriture
            </button>
        </div>
    </form>
</div>

<script>
// Template pour nouvelle ligne
const ligneTemplate = `
    <tr class="ligne-ecriture border-b">
        <td class="px-3 py-2">
            <input type="text" name="compte[]" required
                   class="compte-input w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                   placeholder="N° compte" autocomplete="off">
        </td>
        <td class="px-3 py-2">
            <input type="text" name="ligne_libelle[]"
                   class="w-full px-2 py-1 border border-gray-300 rounded focus:ring-1 focus:ring-ohada-green"
                   placeholder="Libellé de la ligne">
        </td>
        <td class="px-3 py-2">
            <input type="number" name="debit[]" step="0.01" min="0"
                   class="debit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                   placeholder="0">
        </td>
        <td class="px-3 py-2">
            <input type="number" name="credit[]" step="0.01" min="0"
                   class="credit-input w-full px-2 py-1 border border-gray-300 rounded text-right focus:ring-1 focus:ring-ohada-green"
                   placeholder="0">
        </td>
        <td class="px-3 py-2">
            <button type="button" onclick="supprimerLigne(this)"
                    class="text-red-500 hover:text-red-700 p-1">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
            </button>
        </td>
    </tr>
`;

// Ajouter une ligne
function ajouterLigne() {
    const tbody = document.getElementById('lignes-body');
    tbody.insertAdjacentHTML('beforeend', ligneTemplate);
    initCompteAutocomplete();
    calculerTotaux();
}

// Supprimer une ligne
function supprimerLigne(btn) {
    const lignes = document.querySelectorAll('.ligne-ecriture');
    if (lignes.length > 2) {
        btn.closest('tr').remove();
        calculerTotaux();
    } else {
        alert('Une écriture doit avoir au moins 2 lignes.');
    }
}

// Calculer les totaux
function calculerTotaux() {
    let totalDebit = 0;
    let totalCredit = 0;

    document.querySelectorAll('.debit-input').forEach(input => {
        totalDebit += parseFloat(input.value) || 0;
    });

    document.querySelectorAll('.credit-input').forEach(input => {
        totalCredit += parseFloat(input.value) || 0;
    });

    document.getElementById('total-debit').textContent = formatMontant(totalDebit);
    document.getElementById('total-credit').textContent = formatMontant(totalCredit);

    const ecart = Math.abs(totalDebit - totalCredit);
    const rowEcart = document.getElementById('row-ecart');
    const btnSubmit = document.getElementById('btn-submit');

    if (ecart > 0.01) {
        rowEcart.classList.remove('hidden');
        document.getElementById('ecart').textContent = formatMontant(ecart);
        btnSubmit.disabled = true;
    } else {
        rowEcart.classList.add('hidden');
        btnSubmit.disabled = false;
    }
}

// Formater un montant
function formatMontant(montant) {
    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant);
}

// Autocomplétion des comptes (simplifié - à améliorer avec AJAX)
function initCompteAutocomplete() {
    document.querySelectorAll('.compte-input').forEach(input => {
        input.addEventListener('input', function() {
            // TODO: Implémenter la recherche AJAX des comptes
        });
    });
}

// Événements sur les montants
document.addEventListener('input', function(e) {
    if (e.target.classList.contains('debit-input') || e.target.classList.contains('credit-input')) {
        calculerTotaux();
    }
});

// Initialisation
document.addEventListener('DOMContentLoaded', function() {
    initCompteAutocomplete();
    calculerTotaux();
});
</script>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
