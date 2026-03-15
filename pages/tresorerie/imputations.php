<?php
/**
 * ComptaSaaS OHADA - Imputations comptables
 * Permet d'associer les transactions bancaires aux écritures comptables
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

// Filtres
$compteBancaireId = (int) ($_GET['compte'] ?? 0);
$statut = $_GET['statut'] ?? 'non_imputee';
$dateDebut = $_GET['date_debut'] ?? date('Y-m-01');
$dateFin = $_GET['date_fin'] ?? date('Y-m-t');

// Récupérer les comptes pour le filtre
$comptes = $compteBancaire->getAll();

// Récupérer les transactions à imputer
$transactions = $transaction->getByStatut($statut, $compteBancaireId ?: null, $dateDebut, $dateFin);

// Récupérer les comptes comptables pour l'imputation
$comptesComptables = $planComptable->getAll();

// Comptes de charges et produits pour contrepartie
$comptesContrepartie = array_filter($comptesComptables, function($c) {
    $classe = substr($c['compte'], 0, 1);
    return in_array($classe, ['4', '6', '7']);
});

// Traitement d'une imputation
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $auth->validateCsrf($_POST['csrf_token'] ?? '');

    if ($_POST['action'] === 'imputer') {
        $transactionId = (int) ($_POST['transaction_id'] ?? 0);
        $compteContrepartie = $_POST['compte_contrepartie'] ?? '';
        $libelle = trim($_POST['libelle'] ?? '');

        if (!$transactionId || !$compteContrepartie) {
            $message = 'Veuillez sélectionner une transaction et un compte de contrepartie.';
            $messageType = 'error';
        } else {
            try {
                $trans = $transaction->find($transactionId);
                $compte = $compteBancaire->find($trans['compte_bancaire_id']);

                $montant = $trans['montant_entree'] ?: $trans['montant_sortie'];
                $isEntree = $trans['montant_entree'] > 0;

                // Construire les lignes d'écriture
                $lignes = [];

                if ($isEntree) {
                    // Encaissement : Débit compte bancaire, Crédit contrepartie
                    $lignes[] = [
                        'compte' => $compte['compte_comptable'],
                        'libelle' => $libelle ?: $trans['libelle'],
                        'debit' => $montant,
                        'credit' => 0
                    ];
                    $lignes[] = [
                        'compte' => $compteContrepartie,
                        'libelle' => $libelle ?: $trans['libelle'],
                        'debit' => 0,
                        'credit' => $montant
                    ];
                } else {
                    // Décaissement : Crédit compte bancaire, Débit contrepartie
                    $lignes[] = [
                        'compte' => $compteContrepartie,
                        'libelle' => $libelle ?: $trans['libelle'],
                        'debit' => $montant,
                        'credit' => 0
                    ];
                    $lignes[] = [
                        'compte' => $compte['compte_comptable'],
                        'libelle' => $libelle ?: $trans['libelle'],
                        'debit' => 0,
                        'credit' => $montant
                    ];
                }

                $ecritureId = $transaction->imputer($transactionId, $lignes);

                if ($ecritureId) {
                    $message = 'Transaction imputée avec succès. Écriture n°' . $ecritureId . ' créée.';
                    $messageType = 'success';

                    // Rafraîchir la liste
                    $transactions = $transaction->getByStatut($statut, $compteBancaireId ?: null, $dateDebut, $dateFin);
                } else {
                    $message = 'Erreur lors de l\'imputation.';
                    $messageType = 'error';
                }
            } catch (Exception $e) {
                $message = 'Erreur : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    } elseif ($_POST['action'] === 'imputer_lot') {
        // Imputation en lot
        $transactionIds = $_POST['transactions'] ?? [];
        $compteContrepartie = $_POST['compte_contrepartie_lot'] ?? '';

        if (empty($transactionIds)) {
            $message = 'Veuillez sélectionner au moins une transaction.';
            $messageType = 'error';
        } elseif (!$compteContrepartie) {
            $message = 'Veuillez sélectionner un compte de contrepartie.';
            $messageType = 'error';
        } else {
            $nbImputees = 0;
            $nbErreurs = 0;

            foreach ($transactionIds as $transactionId) {
                try {
                    $trans = $transaction->find((int) $transactionId);
                    if (!$trans) continue;

                    $compte = $compteBancaire->find($trans['compte_bancaire_id']);
                    $montant = $trans['montant_entree'] ?: $trans['montant_sortie'];
                    $isEntree = $trans['montant_entree'] > 0;

                    $lignes = [];
                    if ($isEntree) {
                        $lignes[] = ['compte' => $compte['compte_comptable'], 'libelle' => $trans['libelle'], 'debit' => $montant, 'credit' => 0];
                        $lignes[] = ['compte' => $compteContrepartie, 'libelle' => $trans['libelle'], 'debit' => 0, 'credit' => $montant];
                    } else {
                        $lignes[] = ['compte' => $compteContrepartie, 'libelle' => $trans['libelle'], 'debit' => $montant, 'credit' => 0];
                        $lignes[] = ['compte' => $compte['compte_comptable'], 'libelle' => $trans['libelle'], 'debit' => 0, 'credit' => $montant];
                    }

                    if ($transaction->imputer((int) $transactionId, $lignes)) {
                        $nbImputees++;
                    } else {
                        $nbErreurs++;
                    }
                } catch (Exception $e) {
                    $nbErreurs++;
                }
            }

            $message = "{$nbImputees} transaction(s) imputée(s) avec succès.";
            if ($nbErreurs > 0) {
                $message .= " {$nbErreurs} erreur(s).";
            }
            $messageType = $nbErreurs > 0 ? 'warning' : 'success';

            // Rafraîchir la liste
            $transactions = $transaction->getByStatut($statut, $compteBancaireId ?: null, $dateDebut, $dateFin);
        }
    }
}

// Statistiques
$stats = [
    'total' => count($transactions),
    'encaissements' => 0,
    'decaissements' => 0,
    'montant_entrees' => 0,
    'montant_sorties' => 0
];

foreach ($transactions as $t) {
    if ($t['montant_entree'] > 0) {
        $stats['encaissements']++;
        $stats['montant_entrees'] += $t['montant_entree'];
    } else {
        $stats['decaissements']++;
        $stats['montant_sorties'] += $t['montant_sortie'];
    }
}

$pageTitle = 'Imputations comptables';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <a href="<?= BASE_URL ?>/pages/tresorerie/" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Imputations comptables</h1>
                    <p class="text-gray-500 mt-1">Associez les mouvements bancaires aux écritures comptables</p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : ($messageType === 'warning' ? 'bg-yellow-50 text-yellow-800 border border-yellow-200' : 'bg-red-50 text-red-800 border border-red-200') ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Compte</label>
                <select name="compte" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="">Tous les comptes</option>
                    <?php foreach ($comptes as $compte): ?>
                    <option value="<?= $compte['id'] ?>" <?= $compteBancaireId == $compte['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($compte['nom']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Statut</label>
                <select name="statut" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                    <option value="non_imputee" <?= $statut === 'non_imputee' ? 'selected' : '' ?>>Non imputées</option>
                    <option value="imputee" <?= $statut === 'imputee' ? 'selected' : '' ?>>Imputées</option>
                    <option value="" <?= $statut === '' ? 'selected' : '' ?>>Toutes</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
                <input type="date" name="date_debut" value="<?= $dateDebut ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
                <input type="date" name="date_fin" value="<?= $dateFin ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-gray-800 text-white rounded-lg text-sm hover:bg-gray-700">
                    Filtrer
                </button>
            </div>
        </form>
    </div>

    <!-- Statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <div class="text-sm text-gray-500">Transactions</div>
            <div class="text-2xl font-bold text-gray-800"><?= $stats['total'] ?></div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <div class="text-sm text-gray-500">Encaissements</div>
            <div class="text-2xl font-bold text-green-600">+<?= number_format($stats['montant_entrees'], 0, ',', ' ') ?></div>
            <div class="text-xs text-gray-400"><?= $stats['encaissements'] ?> opération(s)</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <div class="text-sm text-gray-500">Décaissements</div>
            <div class="text-2xl font-bold text-red-600">-<?= number_format($stats['montant_sorties'], 0, ',', ' ') ?></div>
            <div class="text-xs text-gray-400"><?= $stats['decaissements'] ?> opération(s)</div>
        </div>
        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4">
            <div class="text-sm text-gray-500">Solde net</div>
            <div class="text-2xl font-bold <?= ($stats['montant_entrees'] - $stats['montant_sorties']) >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                <?= number_format($stats['montant_entrees'] - $stats['montant_sorties'], 0, ',', ' ') ?>
            </div>
        </div>
    </div>

    <!-- Liste des transactions -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100" x-data="{ selectedTransactions: [], showLotModal: false }">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-800">Transactions à imputer</h2>

            <button @click="showLotModal = true"
                    x-show="selectedTransactions.length > 0"
                    class="px-4 py-2 bg-ohada-green text-white rounded-lg text-sm hover:bg-ohada-green/90">
                Imputer <span x-text="selectedTransactions.length"></span> transaction(s)
            </button>
        </div>

        <?php if (empty($transactions)): ?>
        <div class="p-12 text-center">
            <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="mt-4 text-gray-500">Aucune transaction à afficher</p>
            <a href="<?= BASE_URL ?>/pages/tresorerie/import.php" class="mt-4 inline-block text-ohada-green hover:underline">
                Importer des relevés bancaires
            </a>
        </div>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <input type="checkbox"
                                   @change="selectedTransactions = $event.target.checked ? <?= json_encode(array_column($transactions, 'id')) ?> : []"
                                   class="w-4 h-4 text-ohada-green border-gray-300 rounded">
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Compte</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Référence</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Libellé</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($transactions as $t): ?>
                    <tr class="hover:bg-gray-50" x-data="{ showForm: false }">
                        <td class="px-4 py-3">
                            <input type="checkbox" value="<?= $t['id'] ?>"
                                   x-model="selectedTransactions"
                                   class="w-4 h-4 text-ohada-green border-gray-300 rounded">
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?= date('d/m/Y', strtotime($t['date_operation'])) ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?= htmlspecialchars($t['compte_nom'] ?? '-') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            <?= htmlspecialchars($t['reference'] ?? '-') ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-800">
                            <?= htmlspecialchars($t['libelle']) ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-right font-medium <?= $t['montant_entree'] > 0 ? 'text-green-600' : 'text-red-600' ?>">
                            <?= $t['montant_entree'] > 0 ? '+' : '-' ?>
                            <?= number_format($t['montant_entree'] ?: $t['montant_sortie'], 0, ',', ' ') ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <button @click="showForm = !showForm"
                                    class="text-ohada-green hover:text-ohada-green/80 text-sm font-medium">
                                Imputer
                            </button>
                        </td>
                    </tr>
                    <!-- Formulaire d'imputation inline -->
                    <tr x-show="showForm" x-cloak class="bg-gray-50">
                        <td colspan="7" class="px-4 py-4">
                            <form method="POST" class="flex items-end gap-4">
                                <input type="hidden" name="csrf_token" value="<?= $auth->generateCsrf() ?>">
                                <input type="hidden" name="action" value="imputer">
                                <input type="hidden" name="transaction_id" value="<?= $t['id'] ?>">

                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Compte de contrepartie</label>
                                    <select name="compte_contrepartie" required
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                        <option value="">Sélectionnez un compte</option>
                                        <?php foreach ($comptesContrepartie as $compte): ?>
                                        <option value="<?= $compte['compte'] ?>">
                                            <?= $compte['compte'] ?> - <?= htmlspecialchars(substr($compte['intitule'], 0, 40)) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="flex-1">
                                    <label class="block text-xs font-medium text-gray-700 mb-1">Libellé (optionnel)</label>
                                    <input type="text" name="libelle"
                                           placeholder="<?= htmlspecialchars($t['libelle']) ?>"
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                </div>

                                <div class="flex gap-2">
                                    <button type="button" @click="showForm = false"
                                            class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm hover:bg-gray-100">
                                        Annuler
                                    </button>
                                    <button type="submit"
                                            class="px-4 py-2 bg-ohada-green text-white rounded-lg text-sm hover:bg-ohada-green/90">
                                        Créer l'écriture
                                    </button>
                                </div>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Modal imputation en lot -->
        <div x-show="showLotModal" x-cloak
             class="fixed inset-0 bg-black/50 flex items-center justify-center z-50"
             @click.self="showLotModal = false">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full mx-4 p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Imputation en lot</h3>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $auth->generateCsrf() ?>">
                    <input type="hidden" name="action" value="imputer_lot">

                    <template x-for="id in selectedTransactions" :key="id">
                        <input type="hidden" name="transactions[]" :value="id">
                    </template>

                    <p class="text-gray-600 mb-4">
                        Vous allez imputer <strong x-text="selectedTransactions.length"></strong> transaction(s)
                        sur le même compte de contrepartie.
                    </p>

                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Compte de contrepartie</label>
                        <select name="compte_contrepartie_lot" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                            <option value="">Sélectionnez un compte</option>
                            <?php foreach ($comptesContrepartie as $compte): ?>
                            <option value="<?= $compte['compte'] ?>">
                                <?= $compte['compte'] ?> - <?= htmlspecialchars($compte['intitule']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button type="button" @click="showLotModal = false"
                                class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                            Annuler
                        </button>
                        <button type="submit"
                                class="px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-ohada-green/90">
                            Imputer toutes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
