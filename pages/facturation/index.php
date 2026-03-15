<?php
/**
 * ComptaSaaS OHADA - Module Facturation
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Facturation/Facture.php';
require_once SRC_PATH . '/Modules/Facturation/Devis.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Facturation\Facture;
use ComptaSaaS\Modules\Facturation\Devis;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$facture = new Facture();
$devis = new Devis();

// Statistiques du mois en cours
$debutMois = date('Y-m-01');
$finMois = date('Y-m-t');

$statsFactures = $facture->getStats($debutMois, $finMois);
$statsDevis = $devis->getStats($debutMois, $finMois);

// Factures impayées
$impayees = $facture->getImpayees();
$totalImpaye = array_sum(array_column($impayees, 'reste_a_payer'));
$nbEnRetard = count(array_filter($impayees, fn($f) => $f['urgence'] === 'en_retard'));

$pageTitle = 'Facturation';
include dirname(__DIR__, 2) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-8">
        <h1 class="text-2xl font-bold text-gray-800">Facturation</h1>
        <p class="text-gray-500 mt-1">Gérez vos devis, bons de commande et factures</p>
    </div>

    <!-- Statistiques -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Factures du mois</p>
                    <p class="text-2xl font-bold text-gray-800"><?= $statsFactures['nb_factures'] ?? 0 ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-500 mt-2">
                <?= number_format($statsFactures['total_facture'] ?? 0, 0, ',', ' ') ?> FCFA
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Devis en attente</p>
                    <p class="text-2xl font-bold text-gray-800"><?= ($statsDevis['nb_brouillons'] ?? 0) + ($statsDevis['nb_envoyes'] ?? 0) ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
            </div>
            <p class="text-sm text-green-600 mt-2">
                <?= $statsDevis['nb_acceptes'] ?? 0 ?> accepté(s)
            </p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Encaissé ce mois</p>
                    <p class="text-2xl font-bold text-green-600"><?= number_format($statsFactures['total_regle'] ?? 0, 0, ',', ' ') ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <p class="text-sm text-gray-500 mt-2">FCFA</p>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 <?= $nbEnRetard > 0 ? 'border-red-200' : '' ?>">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500">Impayés</p>
                    <p class="text-2xl font-bold <?= $totalImpaye > 0 ? 'text-red-600' : 'text-gray-800' ?>">
                        <?= number_format($totalImpaye, 0, ',', ' ') ?>
                    </p>
                </div>
                <div class="w-12 h-12 <?= $nbEnRetard > 0 ? 'bg-red-100' : 'bg-gray-100' ?> rounded-lg flex items-center justify-center">
                    <svg class="w-6 h-6 <?= $nbEnRetard > 0 ? 'text-red-600' : 'text-gray-500' ?>" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
            <?php if ($nbEnRetard > 0): ?>
            <p class="text-sm text-red-600 mt-2"><?= $nbEnRetard ?> facture(s) en retard</p>
            <?php else: ?>
            <p class="text-sm text-gray-500 mt-2">FCFA</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Accès rapides -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <a href="<?= BASE_URL ?>/pages/facturation/factures/nouvelle.php"
           class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition group">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-ohada-green rounded-lg flex items-center justify-center mr-4 group-hover:scale-110 transition">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800">Nouvelle facture</h3>
                    <p class="text-sm text-gray-500">Créer une facture client</p>
                </div>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/pages/facturation/devis/nouveau.php"
           class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition group">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-blue-600 rounded-lg flex items-center justify-center mr-4 group-hover:scale-110 transition">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800">Nouveau devis</h3>
                    <p class="text-sm text-gray-500">Créer un devis</p>
                </div>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/pages/facturation/factures/"
           class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition group">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-purple-600 rounded-lg flex items-center justify-center mr-4 group-hover:scale-110 transition">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800">Liste factures</h3>
                    <p class="text-sm text-gray-500">Consulter les factures</p>
                </div>
            </div>
        </a>

        <a href="<?= BASE_URL ?>/pages/facturation/clients/"
           class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 hover:shadow-md transition group">
            <div class="flex items-center">
                <div class="w-12 h-12 bg-orange-500 rounded-lg flex items-center justify-center mr-4 group-hover:scale-110 transition">
                    <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-800">Clients</h3>
                    <p class="text-sm text-gray-500">Gérer les clients</p>
                </div>
            </div>
        </a>
    </div>

    <!-- Sections principales -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Factures récentes -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="font-semibold text-gray-800">Dernières factures</h2>
                <a href="<?= BASE_URL ?>/pages/facturation/factures/" class="text-sm text-ohada-green hover:underline">
                    Voir tout
                </a>
            </div>
            <div class="divide-y divide-gray-100">
                <?php
                $dernieresFactures = $facture->getByStatut('envoyee', null, null);
                $dernieresFactures = array_slice($dernieresFactures, 0, 5);
                if (empty($dernieresFactures)):
                ?>
                <div class="p-8 text-center text-gray-500">
                    Aucune facture récente
                </div>
                <?php else: ?>
                <?php foreach ($dernieresFactures as $f): ?>
                <a href="<?= BASE_URL ?>/pages/facturation/factures/voir.php?id=<?= $f['id'] ?>"
                   class="flex items-center justify-between p-4 hover:bg-gray-50 transition">
                    <div>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($f['numero']) ?></p>
                        <p class="text-sm text-gray-500"><?= htmlspecialchars($f['client_nom'] ?? 'Client') ?></p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold text-gray-800"><?= number_format($f['montant_ttc'], 0, ',', ' ') ?></p>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                            <?php
                            switch ($f['statut']) {
                                case 'brouillon': echo 'bg-gray-100 text-gray-600'; break;
                                case 'envoyee': echo 'bg-blue-100 text-blue-600'; break;
                                case 'partiel': echo 'bg-yellow-100 text-yellow-600'; break;
                                case 'payee': echo 'bg-green-100 text-green-600'; break;
                                default: echo 'bg-gray-100 text-gray-600';
                            }
                            ?>">
                            <?= ucfirst($f['statut']) ?>
                        </span>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Factures impayées -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="font-semibold text-gray-800">
                    Impayées
                    <?php if ($nbEnRetard > 0): ?>
                    <span class="ml-2 text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded-full">
                        <?= $nbEnRetard ?> en retard
                    </span>
                    <?php endif; ?>
                </h2>
                <span class="text-sm font-semibold text-red-600">
                    <?= number_format($totalImpaye, 0, ',', ' ') ?> FCFA
                </span>
            </div>
            <div class="divide-y divide-gray-100">
                <?php if (empty($impayees)): ?>
                <div class="p-8 text-center text-gray-500">
                    <svg class="w-12 h-12 mx-auto text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="mt-2 text-green-600">Toutes les factures sont payées !</p>
                </div>
                <?php else: ?>
                <?php foreach (array_slice($impayees, 0, 5) as $imp): ?>
                <a href="<?= BASE_URL ?>/pages/facturation/factures/voir.php?id=<?= $imp['id'] ?>"
                   class="flex items-center justify-between p-4 hover:bg-gray-50 transition
                          <?= $imp['urgence'] === 'en_retard' ? 'bg-red-50' : '' ?>">
                    <div>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($imp['numero']) ?></p>
                        <p class="text-sm text-gray-500"><?= htmlspecialchars($imp['client_nom'] ?? 'Client') ?></p>
                        <p class="text-xs text-gray-400">
                            Échéance: <?= date('d/m/Y', strtotime($imp['date_echeance'])) ?>
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-semibold <?= $imp['urgence'] === 'en_retard' ? 'text-red-600' : 'text-gray-800' ?>">
                            <?= number_format($imp['reste_a_payer'], 0, ',', ' ') ?>
                        </p>
                        <?php if ($imp['urgence'] === 'en_retard'): ?>
                        <span class="text-xs text-red-600">En retard</span>
                        <?php elseif ($imp['urgence'] === 'proche'): ?>
                        <span class="text-xs text-yellow-600">Échéance proche</span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Menu rapide -->
    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Modules</h2>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="<?= BASE_URL ?>/pages/facturation/devis/" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <svg class="w-5 h-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <span class="text-gray-700">Devis</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/facturation/bons-commande/" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <svg class="w-5 h-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span class="text-gray-700">Bons de commande</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/facturation/avoirs/" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <svg class="w-5 h-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/>
                </svg>
                <span class="text-gray-700">Avoirs</span>
            </a>
            <a href="<?= BASE_URL ?>/pages/facturation/reglements/" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                <svg class="w-5 h-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span class="text-gray-700">Règlements</span>
            </a>
        </div>
    </div>
</div>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
