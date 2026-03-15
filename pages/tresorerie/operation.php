<?php
/**
 * ComptaSaaS OHADA - Saisie d'opération de trésorerie
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Tresorerie/CompteBancaire.php';
require_once SRC_PATH . '/Modules/Tresorerie/Transaction.php';
require_once SRC_PATH . '/Modules/Comptabilite/PlanComptable.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Tresorerie\CompteBancaire;
use ComptaSaaS\Modules\Tresorerie\Transaction;
use ComptaSaaS\Modules\Comptabilite\PlanComptable;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$compteBancaire = new CompteBancaire();
$transaction = new Transaction();
$planComptable = new PlanComptable();

// Récupérer les comptes
$comptesTresorerie = $compteBancaire->getAll();
$comptesComptables = $planComptable->getAll();

// Filtrer les comptes de charges (6) et produits (7) pour la contrepartie
$comptesContrepartie = array_filter($comptesComptables, function($c) {
    $classe = substr($c['compte'], 0, 1);
    return in_array($classe, ['4', '6', '7']); // Tiers, charges, produits
});

$message = '';
$messageType = '';

// Mode édition
$editMode = false;
$transactionEdit = null;
if (isset($_GET['id'])) {
    $transactionEdit = $transaction->find((int) $_GET['id']);
    if ($transactionEdit) {
        $editMode = true;
    }
}

// Types d'opérations
$typesOperation = [
    'encaissement' => [
        'label' => 'Encaissement',
        'icon' => 'arrow-down',
        'color' => 'green',
        'exemples' => ['Règlement client', 'Virement reçu', 'Dépôt espèces']
    ],
    'decaissement' => [
        'label' => 'Décaissement',
        'icon' => 'arrow-up',
        'color' => 'red',
        'exemples' => ['Paiement fournisseur', 'Virement émis', 'Retrait espèces']
    ],
    'virement_interne' => [
        'label' => 'Virement interne',
        'icon' => 'switch-horizontal',
        'color' => 'blue',
        'exemples' => ['Banque vers caisse', 'Caisse vers Mobile Money']
    ]
];

// Catégories prédéfinies
$categories = [
    'encaissement' => [
        'vente' => 'Vente / Règlement client',
        'apport' => 'Apport en capital',
        'emprunt' => 'Emprunt bancaire',
        'subvention' => 'Subvention reçue',
        'autre_produit' => 'Autre produit'
    ],
    'decaissement' => [
        'achat' => 'Achat / Paiement fournisseur',
        'salaire' => 'Salaires et charges',
        'loyer' => 'Loyer et charges locatives',
        'impot' => 'Impôts et taxes',
        'bancaire' => 'Frais bancaires',
        'autre_charge' => 'Autre charge'
    ]
];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth->validateCsrf($_POST['csrf_token'] ?? '');

    $data = [
        'compte_bancaire_id' => (int) ($_POST['compte_bancaire_id'] ?? 0),
        'type_operation' => $_POST['type_operation'] ?? '',
        'date_operation' => $_POST['date_operation'] ?? '',
        'libelle' => trim($_POST['libelle'] ?? ''),
        'reference' => trim($_POST['reference'] ?? ''),
        'categorie' => $_POST['categorie'] ?? null,
        'montant_entree' => 0,
        'montant_sortie' => 0,
        'statut' => 'non_imputee'
    ];

    $montant = abs((float) str_replace([' ', ','], ['', '.'], $_POST['montant'] ?? '0'));

    if ($data['type_operation'] === 'encaissement') {
        $data['montant_entree'] = $montant;
    } elseif ($data['type_operation'] === 'decaissement') {
        $data['montant_sortie'] = $montant;
    } elseif ($data['type_operation'] === 'virement_interne') {
        // Virement interne : créer 2 transactions
        $compteDestination = (int) ($_POST['compte_destination_id'] ?? 0);
        if (!$compteDestination) {
            $message = 'Veuillez sélectionner le compte de destination.';
            $messageType = 'error';
        } else {
            try {
                $transaction->virementInterne(
                    $data['compte_bancaire_id'],
                    $compteDestination,
                    $montant,
                    $data['date_operation'],
                    $data['libelle'],
                    $auth->user()['id']
                );
                $message = 'Virement interne enregistré avec succès.';
                $messageType = 'success';
            } catch (Exception $e) {
                $message = 'Erreur : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }

    // Créer la transaction (sauf virement interne déjà traité)
    if ($data['type_operation'] !== 'virement_interne' && empty($message)) {
        // Validation
        if (!$data['compte_bancaire_id']) {
            $message = 'Veuillez sélectionner un compte.';
            $messageType = 'error';
        } elseif (!$data['date_operation']) {
            $message = 'La date est obligatoire.';
            $messageType = 'error';
        } elseif (!$data['libelle']) {
            $message = 'Le libellé est obligatoire.';
            $messageType = 'error';
        } elseif ($montant <= 0) {
            $message = 'Le montant doit être supérieur à zéro.';
            $messageType = 'error';
        } else {
            try {
                if ($editMode) {
                    $transaction->update($transactionEdit['id'], $data);
                    $message = 'Opération modifiée avec succès.';
                } else {
                    $transaction->create($data);
                    $message = 'Opération enregistrée avec succès.';
                }
                $messageType = 'success';

                // Imputation automatique si compte de contrepartie sélectionné
                if (!empty($_POST['compte_contrepartie']) && $_POST['creer_ecriture'] === '1') {
                    // TODO: Créer l'écriture comptable automatiquement
                }

            } catch (Exception $e) {
                $message = 'Erreur : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

$pageTitle = $editMode ? 'Modifier l\'opération' : 'Nouvelle opération';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-8">
        <div class="flex items-center space-x-4">
            <a href="<?= BASE_URL ?>/pages/tresorerie/" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><?= $editMode ? 'Modifier l\'opération' : 'Nouvelle opération de trésorerie' ?></h1>
                <p class="text-gray-500 mt-1">Enregistrez un encaissement, décaissement ou virement interne</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
        <?= htmlspecialchars($message) ?>
        <?php if ($messageType === 'success'): ?>
        <div class="mt-2">
            <a href="<?= BASE_URL ?>/pages/tresorerie/" class="text-green-700 font-medium hover:underline">
                Retour à la trésorerie
            </a>
            <span class="mx-2">|</span>
            <a href="<?= BASE_URL ?>/pages/tresorerie/operation.php" class="text-green-700 font-medium hover:underline">
                Nouvelle opération
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Sélection du type d'opération -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6" x-data="{ typeOperation: '<?= $transactionEdit['type_operation'] ?? 'encaissement' ?>' }">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Type d'opération</h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($typesOperation as $code => $type): ?>
            <label class="relative cursor-pointer">
                <input type="radio" name="type_operation_select" value="<?= $code ?>"
                       x-model="typeOperation" class="peer sr-only">
                <div class="p-4 border-2 rounded-lg transition-all
                            peer-checked:border-<?= $type['color'] ?>-500 peer-checked:bg-<?= $type['color'] ?>-50
                            hover:border-gray-300">
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-<?= $type['color'] ?>-100 flex items-center justify-center mr-3">
                            <?php if ($type['icon'] === 'arrow-down'): ?>
                            <svg class="w-5 h-5 text-<?= $type['color'] ?>-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/>
                            </svg>
                            <?php elseif ($type['icon'] === 'arrow-up'): ?>
                            <svg class="w-5 h-5 text-<?= $type['color'] ?>-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                            </svg>
                            <?php else: ?>
                            <svg class="w-5 h-5 text-<?= $type['color'] ?>-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="font-medium text-gray-800"><?= $type['label'] ?></span>
                            <p class="text-xs text-gray-500 mt-1"><?= implode(', ', $type['exemples']) ?></p>
                        </div>
                    </div>
                </div>
            </label>
            <?php endforeach; ?>
        </div>

        <!-- Formulaire -->
        <form method="POST" class="mt-8 space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $auth->generateCsrf() ?>">
            <input type="hidden" name="type_operation" :value="typeOperation">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Compte source -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        <span x-show="typeOperation !== 'virement_interne'">Compte</span>
                        <span x-show="typeOperation === 'virement_interne'">Compte source</span>
                    </label>
                    <select name="compte_bancaire_id" required
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        <option value="">Sélectionnez un compte</option>
                        <?php foreach ($comptesTresorerie as $compte): ?>
                        <option value="<?= $compte['id'] ?>" <?= ($transactionEdit['compte_bancaire_id'] ?? '') == $compte['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($compte['nom']) ?>
                            (<?= number_format($compte['solde_actuel'] ?? 0, 0, ',', ' ') ?> FCFA)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Compte destination (virement interne) -->
                <div x-show="typeOperation === 'virement_interne'">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Compte destination</label>
                    <select name="compte_destination_id"
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        <option value="">Sélectionnez un compte</option>
                        <?php foreach ($comptesTresorerie as $compte): ?>
                        <option value="<?= $compte['id'] ?>">
                            <?= htmlspecialchars($compte['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date de l'opération</label>
                    <input type="date" name="date_operation" required
                           value="<?= $transactionEdit['date_operation'] ?? date('Y-m-d') ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                </div>

                <!-- Référence -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Référence (optionnel)</label>
                    <input type="text" name="reference"
                           value="<?= htmlspecialchars($transactionEdit['reference'] ?? '') ?>"
                           placeholder="N° chèque, virement, reçu..."
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                </div>
            </div>

            <!-- Libellé -->
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Libellé / Description</label>
                <input type="text" name="libelle" required
                       value="<?= htmlspecialchars($transactionEdit['libelle'] ?? '') ?>"
                       placeholder="Description de l'opération"
                       class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
            </div>

            <!-- Montant -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Montant (FCFA)</label>
                    <input type="text" name="montant" required
                           value="<?= $transactionEdit ? number_format($transactionEdit['montant_entree'] ?: $transactionEdit['montant_sortie'], 0, ',', ' ') : '' ?>"
                           placeholder="0"
                           class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent text-right text-xl font-bold">
                </div>

                <!-- Catégorie -->
                <div x-show="typeOperation !== 'virement_interne'">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Catégorie</label>
                    <select name="categorie"
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        <option value="">Non catégorisé</option>
                        <template x-if="typeOperation === 'encaissement'">
                            <optgroup label="Encaissements">
                                <?php foreach ($categories['encaissement'] as $code => $label): ?>
                                <option value="<?= $code ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </template>
                        <template x-if="typeOperation === 'decaissement'">
                            <optgroup label="Décaissements">
                                <?php foreach ($categories['decaissement'] as $code => $label): ?>
                                <option value="<?= $code ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Option d'imputation automatique -->
            <div x-show="typeOperation !== 'virement_interne'" class="bg-gray-50 rounded-lg p-4">
                <label class="flex items-center">
                    <input type="checkbox" name="creer_ecriture" value="1"
                           class="w-4 h-4 text-ohada-green border-gray-300 rounded focus:ring-ohada-green">
                    <span class="ml-2 text-sm text-gray-700">Créer automatiquement l'écriture comptable</span>
                </label>

                <div class="mt-4" x-show="$refs.creerEcriture && $refs.creerEcriture.checked">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Compte de contrepartie</label>
                    <select name="compte_contrepartie"
                            class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        <option value="">Sélectionnez un compte</option>
                        <?php foreach ($comptesContrepartie as $compte): ?>
                        <option value="<?= $compte['compte'] ?>">
                            <?= $compte['compte'] ?> - <?= htmlspecialchars($compte['intitule']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-4 pt-4 border-t">
                <a href="<?= BASE_URL ?>/pages/tresorerie/"
                   class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg font-medium hover:bg-gray-50 transition">
                    Annuler
                </a>
                <button type="submit"
                        class="px-6 py-3 bg-ohada-green text-white rounded-lg font-medium hover:bg-ohada-green/90 transition">
                    <svg class="w-5 h-5 inline mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <?= $editMode ? 'Enregistrer les modifications' : 'Enregistrer l\'opération' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
