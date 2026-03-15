<?php
/**
 * ComptaSaaS OHADA - Compte de Résultat SYSCOHADA
 * Format conforme au SYSCOHADA Révisé
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Comptabilite/Rapports.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Comptabilite\Rapports;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$rapports = new Rapports();

// Paramètres
$dateDebut = $_GET['date_debut'] ?? date('Y-01-01');
$dateFin = $_GET['date_fin'] ?? date('Y-m-d');

// Obtenir les données
$resultatData = $rapports->getCompteResultat($dateDebut, $dateFin);

// Structure du compte de résultat SYSCOHADA (en cascade)
$structureResultat = [
    'activites_ordinaires' => [
        'produits_exploitation' => [
            'title' => 'PRODUITS D\'EXPLOITATION',
            'items' => [
                ['ref' => 'TA', 'label' => 'Ventes de marchandises', 'comptes' => ['701', '702', '703'], 'type' => 'credit'],
                ['ref' => 'TB', 'label' => 'Ventes de produits fabriqués', 'comptes' => ['702', '703', '704', '705', '706'], 'type' => 'credit'],
                ['ref' => 'TC', 'label' => 'Travaux, services vendus', 'comptes' => ['704', '705', '706'], 'type' => 'credit'],
                ['ref' => 'TD', 'label' => 'Production stockée', 'comptes' => ['73'], 'type' => 'credit'],
                ['ref' => 'TE', 'label' => 'Production immobilisée', 'comptes' => ['72'], 'type' => 'credit'],
                ['ref' => 'TF', 'label' => 'Subventions d\'exploitation', 'comptes' => ['71'], 'type' => 'credit'],
                ['ref' => 'TG', 'label' => 'Autres produits', 'comptes' => ['75', '781', '791'], 'type' => 'credit'],
                ['ref' => 'TH', 'label' => 'Transferts de charges d\'exploitation', 'comptes' => ['781'], 'type' => 'credit'],
            ]
        ],
        'charges_exploitation' => [
            'title' => 'CHARGES D\'EXPLOITATION',
            'items' => [
                ['ref' => 'RA', 'label' => 'Achats de marchandises', 'comptes' => ['601'], 'type' => 'debit'],
                ['ref' => 'RB', 'label' => 'Variation de stocks de marchandises', 'comptes' => ['6031'], 'type' => 'debit'],
                ['ref' => 'RC', 'label' => 'Achats de matières premières', 'comptes' => ['602'], 'type' => 'debit'],
                ['ref' => 'RD', 'label' => 'Variation de stocks de matières premières', 'comptes' => ['6032'], 'type' => 'debit'],
                ['ref' => 'RE', 'label' => 'Autres achats', 'comptes' => ['604', '605', '608'], 'type' => 'debit'],
                ['ref' => 'RF', 'label' => 'Variation de stocks d\'autres approvisionnements', 'comptes' => ['6033'], 'type' => 'debit'],
                ['ref' => 'RG', 'label' => 'Transports', 'comptes' => ['61'], 'type' => 'debit'],
                ['ref' => 'RH', 'label' => 'Services extérieurs', 'comptes' => ['62', '63'], 'type' => 'debit'],
                ['ref' => 'RI', 'label' => 'Impôts et taxes', 'comptes' => ['64'], 'type' => 'debit'],
                ['ref' => 'RJ', 'label' => 'Autres charges', 'comptes' => ['65'], 'type' => 'debit'],
                ['ref' => 'RK', 'label' => 'Charges de personnel', 'comptes' => ['66'], 'type' => 'debit'],
                ['ref' => 'RL', 'label' => 'Dotations aux amortissements', 'comptes' => ['681'], 'type' => 'debit'],
                ['ref' => 'RM', 'label' => 'Dotations aux provisions', 'comptes' => ['691'], 'type' => 'debit'],
            ]
        ],
        'produits_financiers' => [
            'title' => 'PRODUITS FINANCIERS',
            'items' => [
                ['ref' => 'TJ', 'label' => 'Revenus financiers', 'comptes' => ['77'], 'type' => 'credit'],
                ['ref' => 'TK', 'label' => 'Gains de change', 'comptes' => ['776'], 'type' => 'credit'],
                ['ref' => 'TL', 'label' => 'Reprises de provisions financières', 'comptes' => ['797', '787'], 'type' => 'credit'],
                ['ref' => 'TM', 'label' => 'Transferts de charges financières', 'comptes' => ['787'], 'type' => 'credit'],
            ]
        ],
        'charges_financieres' => [
            'title' => 'CHARGES FINANCIÈRES',
            'items' => [
                ['ref' => 'RO', 'label' => 'Frais financiers et charges assimilées', 'comptes' => ['67'], 'type' => 'debit'],
                ['ref' => 'RP', 'label' => 'Pertes de change', 'comptes' => ['676'], 'type' => 'debit'],
                ['ref' => 'RQ', 'label' => 'Dotations aux provisions financières', 'comptes' => ['697', '687'], 'type' => 'debit'],
            ]
        ]
    ],
    'hao' => [
        'produits_hao' => [
            'title' => 'PRODUITS HAO',
            'items' => [
                ['ref' => 'TQ', 'label' => 'Produits des cessions d\'immobilisations', 'comptes' => ['82'], 'type' => 'credit'],
                ['ref' => 'TR', 'label' => 'Produits HAO', 'comptes' => ['84', '86', '88'], 'type' => 'credit'],
            ]
        ],
        'charges_hao' => [
            'title' => 'CHARGES HAO',
            'items' => [
                ['ref' => 'RS', 'label' => 'Valeurs comptables des cessions d\'immobilisations', 'comptes' => ['81'], 'type' => 'debit'],
                ['ref' => 'RT', 'label' => 'Charges HAO', 'comptes' => ['83', '85'], 'type' => 'debit'],
            ]
        ]
    ],
    'impots' => [
        'participation_impots' => [
            'title' => 'PARTICIPATION ET IMPÔTS',
            'items' => [
                ['ref' => 'RV', 'label' => 'Participation des travailleurs', 'comptes' => ['87'], 'type' => 'debit'],
                ['ref' => 'RW', 'label' => 'Impôts sur le résultat', 'comptes' => ['89'], 'type' => 'debit'],
            ]
        ]
    ]
];

/**
 * Calculer le montant d'une ligne
 */
function calculerMontantResultat(array $data, array $comptes, string $type): float
{
    $total = 0;
    foreach ($data as $row) {
        foreach ($comptes as $compte) {
            if (strpos($row['compte'], $compte) === 0) {
                if ($type === 'credit') {
                    $total += $row['solde_crediteur'] - $row['solde_debiteur'];
                } else {
                    $total += $row['solde_debiteur'] - $row['solde_crediteur'];
                }
            }
        }
    }
    return abs($total);
}

// Calculer tous les totaux
$totaux = [];

// Produits d'exploitation
$totalProduitsExpl = 0;
foreach ($structureResultat['activites_ordinaires']['produits_exploitation']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalProduitsExpl += $montant;
}
$totaux['XA'] = $totalProduitsExpl;

// Charges d'exploitation
$totalChargesExpl = 0;
foreach ($structureResultat['activites_ordinaires']['charges_exploitation']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalChargesExpl += $montant;
}
$totaux['XB'] = $totalChargesExpl;

// Résultat d'exploitation
$resultatExploitation = $totalProduitsExpl - $totalChargesExpl;
$totaux['XC'] = $resultatExploitation;

// Produits financiers
$totalProduitsFinanciers = 0;
foreach ($structureResultat['activites_ordinaires']['produits_financiers']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalProduitsFinanciers += $montant;
}
$totaux['TN'] = $totalProduitsFinanciers;

// Charges financières
$totalChargesFinancieres = 0;
foreach ($structureResultat['activites_ordinaires']['charges_financieres']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalChargesFinancieres += $montant;
}
$totaux['RR'] = $totalChargesFinancieres;

// Résultat financier
$resultatFinancier = $totalProduitsFinanciers - $totalChargesFinancieres;
$totaux['XD'] = $resultatFinancier;

// Résultat des activités ordinaires
$resultatActivitesOrdinaires = $resultatExploitation + $resultatFinancier;
$totaux['XE'] = $resultatActivitesOrdinaires;

// Produits HAO
$totalProduitsHAO = 0;
foreach ($structureResultat['hao']['produits_hao']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalProduitsHAO += $montant;
}
$totaux['TS'] = $totalProduitsHAO;

// Charges HAO
$totalChargesHAO = 0;
foreach ($structureResultat['hao']['charges_hao']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalChargesHAO += $montant;
}
$totaux['RU'] = $totalChargesHAO;

// Résultat HAO
$resultatHAO = $totalProduitsHAO - $totalChargesHAO;
$totaux['XF'] = $resultatHAO;

// Participation et impôts
$totalParticipationImpots = 0;
foreach ($structureResultat['impots']['participation_impots']['items'] as $item) {
    $montant = calculerMontantResultat($resultatData, $item['comptes'], $item['type']);
    $totaux[$item['ref']] = $montant;
    $totalParticipationImpots += $montant;
}
$totaux['RX'] = $totalParticipationImpots;

// Résultat net
$resultatNet = $resultatActivitesOrdinaires + $resultatHAO - $totalParticipationImpots;
$totaux['XI'] = $resultatNet;

$pageTitle = 'Compte de résultat SYSCOHADA';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="<?= BASE_URL ?>/pages/comptabilite/" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Compte de résultat SYSCOHADA</h1>
                <p class="text-gray-500 text-sm">
                    Exercice du <?= date('d/m/Y', strtotime($dateDebut)) ?> au <?= date('d/m/Y', strtotime($dateFin)) ?>
                </p>
            </div>
        </div>

        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-300 rounded-lg text-sm hover:bg-gray-50">
                <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Imprimer
            </button>
            <a href="?date_debut=<?= $dateDebut ?>&date_fin=<?= $dateFin ?>&export=pdf"
               class="px-4 py-2 bg-ohada-green text-white rounded-lg text-sm hover:bg-ohada-green/90">
                <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Exporter PDF
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 mb-6">
        <form method="GET" class="flex items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date début</label>
                <input type="date" name="date_debut" value="<?= $dateDebut ?>"
                       class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Date fin</label>
                <input type="date" name="date_fin" value="<?= $dateFin ?>"
                       class="px-3 py-2 border border-gray-300 rounded-lg text-sm">
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg text-sm hover:bg-gray-700">
                Actualiser
            </button>
        </form>
    </div>

    <!-- Compte de résultat -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Activités d'exploitation -->
        <div class="border-b border-gray-200">
            <div class="bg-ohada-green text-white p-4">
                <h2 class="font-bold">ACTIVITÉS D'EXPLOITATION</h2>
            </div>

            <div class="p-4">
                <!-- Produits d'exploitation -->
                <div class="mb-4">
                    <div class="bg-green-50 p-2 rounded font-semibold text-sm text-green-800">
                        <?= $structureResultat['activites_ordinaires']['produits_exploitation']['title'] ?>
                    </div>
                    <table class="w-full text-sm mt-2">
                        <?php foreach ($structureResultat['activites_ordinaires']['produits_exploitation']['items'] as $item): ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-12"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono w-32">
                                <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-green-50 font-semibold">
                            <td class="py-2">XA</td>
                            <td class="py-2">TOTAL PRODUITS D'EXPLOITATION</td>
                            <td class="py-2 text-right font-mono"><?= number_format($totaux['XA'], 0, ',', ' ') ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Charges d'exploitation -->
                <div class="mb-4">
                    <div class="bg-red-50 p-2 rounded font-semibold text-sm text-red-800">
                        <?= $structureResultat['activites_ordinaires']['charges_exploitation']['title'] ?>
                    </div>
                    <table class="w-full text-sm mt-2">
                        <?php foreach ($structureResultat['activites_ordinaires']['charges_exploitation']['items'] as $item): ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-12"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono w-32">
                                <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-red-50 font-semibold">
                            <td class="py-2">XB</td>
                            <td class="py-2">TOTAL CHARGES D'EXPLOITATION</td>
                            <td class="py-2 text-right font-mono"><?= number_format($totaux['XB'], 0, ',', ' ') ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Résultat d'exploitation -->
                <div class="flex justify-between items-center bg-gray-100 p-3 rounded-lg font-bold mb-4">
                    <span><span class="text-gray-500 mr-2">XC</span> RÉSULTAT D'EXPLOITATION</span>
                    <span class="font-mono text-lg <?= $totaux['XC'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        <?= number_format($totaux['XC'], 0, ',', ' ') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Activités financières -->
        <div class="border-b border-gray-200">
            <div class="bg-blue-600 text-white p-4">
                <h2 class="font-bold">ACTIVITÉS FINANCIÈRES</h2>
            </div>

            <div class="p-4">
                <!-- Produits financiers -->
                <div class="mb-4">
                    <div class="bg-green-50 p-2 rounded font-semibold text-sm text-green-800">
                        <?= $structureResultat['activites_ordinaires']['produits_financiers']['title'] ?>
                    </div>
                    <table class="w-full text-sm mt-2">
                        <?php foreach ($structureResultat['activites_ordinaires']['produits_financiers']['items'] as $item): ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-12"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono w-32">
                                <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-green-50 font-semibold">
                            <td class="py-2">TN</td>
                            <td class="py-2">TOTAL PRODUITS FINANCIERS</td>
                            <td class="py-2 text-right font-mono"><?= number_format($totaux['TN'], 0, ',', ' ') ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Charges financières -->
                <div class="mb-4">
                    <div class="bg-red-50 p-2 rounded font-semibold text-sm text-red-800">
                        <?= $structureResultat['activites_ordinaires']['charges_financieres']['title'] ?>
                    </div>
                    <table class="w-full text-sm mt-2">
                        <?php foreach ($structureResultat['activites_ordinaires']['charges_financieres']['items'] as $item): ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-12"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono w-32">
                                <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="bg-red-50 font-semibold">
                            <td class="py-2">RR</td>
                            <td class="py-2">TOTAL CHARGES FINANCIÈRES</td>
                            <td class="py-2 text-right font-mono"><?= number_format($totaux['RR'], 0, ',', ' ') ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Résultat financier -->
                <div class="flex justify-between items-center bg-gray-100 p-3 rounded-lg font-bold mb-4">
                    <span><span class="text-gray-500 mr-2">XD</span> RÉSULTAT FINANCIER</span>
                    <span class="font-mono text-lg <?= $totaux['XD'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        <?= number_format($totaux['XD'], 0, ',', ' ') ?>
                    </span>
                </div>

                <!-- Résultat des activités ordinaires -->
                <div class="flex justify-between items-center bg-purple-100 p-3 rounded-lg font-bold">
                    <span><span class="text-gray-500 mr-2">XE</span> RÉSULTAT DES ACTIVITÉS ORDINAIRES (XC + XD)</span>
                    <span class="font-mono text-lg <?= $totaux['XE'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        <?= number_format($totaux['XE'], 0, ',', ' ') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Hors Activités Ordinaires -->
        <div class="border-b border-gray-200">
            <div class="bg-orange-500 text-white p-4">
                <h2 class="font-bold">HORS ACTIVITÉS ORDINAIRES (HAO)</h2>
            </div>

            <div class="p-4">
                <div class="grid grid-cols-2 gap-4 mb-4">
                    <!-- Produits HAO -->
                    <div>
                        <div class="bg-green-50 p-2 rounded font-semibold text-sm text-green-800">
                            PRODUITS HAO
                        </div>
                        <table class="w-full text-sm mt-2">
                            <?php foreach ($structureResultat['hao']['produits_hao']['items'] as $item): ?>
                            <tr class="border-b border-gray-50">
                                <td class="py-2 text-gray-500"><?= $item['ref'] ?></td>
                                <td class="py-2"><?= $item['label'] ?></td>
                                <td class="py-2 text-right font-mono">
                                    <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>

                    <!-- Charges HAO -->
                    <div>
                        <div class="bg-red-50 p-2 rounded font-semibold text-sm text-red-800">
                            CHARGES HAO
                        </div>
                        <table class="w-full text-sm mt-2">
                            <?php foreach ($structureResultat['hao']['charges_hao']['items'] as $item): ?>
                            <tr class="border-b border-gray-50">
                                <td class="py-2 text-gray-500"><?= $item['ref'] ?></td>
                                <td class="py-2"><?= $item['label'] ?></td>
                                <td class="py-2 text-right font-mono">
                                    <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>

                <!-- Résultat HAO -->
                <div class="flex justify-between items-center bg-gray-100 p-3 rounded-lg font-bold">
                    <span><span class="text-gray-500 mr-2">XF</span> RÉSULTAT HAO</span>
                    <span class="font-mono text-lg <?= $totaux['XF'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        <?= number_format($totaux['XF'], 0, ',', ' ') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Impôts -->
        <div class="border-b border-gray-200">
            <div class="bg-gray-700 text-white p-4">
                <h2 class="font-bold">PARTICIPATION ET IMPÔTS</h2>
            </div>

            <div class="p-4">
                <table class="w-full text-sm">
                    <?php foreach ($structureResultat['impots']['participation_impots']['items'] as $item): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2 text-gray-500 w-12"><?= $item['ref'] ?></td>
                        <td class="py-2"><?= $item['label'] ?></td>
                        <td class="py-2 text-right font-mono w-32">
                            <?= $totaux[$item['ref']] > 0 ? number_format($totaux[$item['ref']], 0, ',', ' ') : '-' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <!-- Résultat Net -->
        <div class="p-6 <?= $totaux['XI'] >= 0 ? 'bg-green-50' : 'bg-red-50' ?>">
            <div class="flex justify-between items-center">
                <div>
                    <span class="text-gray-500 text-sm">XI</span>
                    <h3 class="text-xl font-bold <?= $totaux['XI'] >= 0 ? 'text-green-800' : 'text-red-800' ?>">
                        RÉSULTAT NET
                    </h3>
                    <p class="text-sm text-gray-600">(Bénéfice + ou Perte -)</p>
                </div>
                <div class="text-right">
                    <span class="text-3xl font-bold font-mono <?= $totaux['XI'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                        <?= number_format($totaux['XI'], 0, ',', ' ') ?>
                    </span>
                    <p class="text-sm text-gray-500">FCFA</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Résumé -->
    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-800 mb-4">Synthèse</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600">Résultat d'exploitation</div>
                <div class="text-xl font-bold <?= $totaux['XC'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= number_format($totaux['XC'], 0, ',', ' ') ?>
                </div>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600">Résultat financier</div>
                <div class="text-xl font-bold <?= $totaux['XD'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= number_format($totaux['XD'], 0, ',', ' ') ?>
                </div>
            </div>
            <div class="text-center p-4 bg-gray-50 rounded-lg">
                <div class="text-sm text-gray-600">Résultat HAO</div>
                <div class="text-xl font-bold <?= $totaux['XF'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= number_format($totaux['XF'], 0, ',', ' ') ?>
                </div>
            </div>
            <div class="text-center p-4 <?= $totaux['XI'] >= 0 ? 'bg-green-100' : 'bg-red-100' ?> rounded-lg">
                <div class="text-sm <?= $totaux['XI'] >= 0 ? 'text-green-800' : 'text-red-800' ?>">Résultat net</div>
                <div class="text-xl font-bold <?= $totaux['XI'] >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= number_format($totaux['XI'], 0, ',', ' ') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print { display: none !important; }
    body { font-size: 9px; }
    .bg-ohada-green { background-color: #2E7D32 !important; -webkit-print-color-adjust: exact; }
    .bg-blue-600 { background-color: #2563EB !important; -webkit-print-color-adjust: exact; }
    .bg-orange-500 { background-color: #F97316 !important; -webkit-print-color-adjust: exact; }
    .bg-gray-700 { background-color: #374151 !important; -webkit-print-color-adjust: exact; }
}
</style>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
