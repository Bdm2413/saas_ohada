<?php
/**
 * ComptaSaaS OHADA - Bilan SYSCOHADA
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
$comparatif = isset($_GET['comparatif']);

// Obtenir les données du bilan
$bilanData = $rapports->getBilan($dateDebut, $dateFin);

// Structure du bilan SYSCOHADA
$structureBilan = [
    'actif' => [
        'immobilise' => [
            'title' => 'ACTIF IMMOBILISÉ',
            'ref' => 'AD',
            'items' => [
                ['ref' => 'AA', 'label' => 'Frais d\'établissement', 'comptes' => ['201']],
                ['ref' => 'AB', 'label' => 'Charges à répartir', 'comptes' => ['202']],
                ['ref' => 'AC', 'label' => 'Primes de remboursement des obligations', 'comptes' => ['206']],
                ['ref' => 'AD', 'label' => 'Immobilisations incorporelles', 'comptes' => ['21']],
                ['ref' => 'AE', 'label' => 'Terrains', 'comptes' => ['22']],
                ['ref' => 'AF', 'label' => 'Bâtiments', 'comptes' => ['23']],
                ['ref' => 'AG', 'label' => 'Installations et agencements', 'comptes' => ['231', '232', '233']],
                ['ref' => 'AH', 'label' => 'Matériel, mobilier et actifs biologiques', 'comptes' => ['24']],
                ['ref' => 'AI', 'label' => 'Matériel de transport', 'comptes' => ['245']],
                ['ref' => 'AJ', 'label' => 'Avances et acomptes versés sur immobilisations', 'comptes' => ['25']],
                ['ref' => 'AK', 'label' => 'Titres de participation', 'comptes' => ['26']],
                ['ref' => 'AL', 'label' => 'Autres immobilisations financières', 'comptes' => ['27']],
            ]
        ],
        'circulant' => [
            'title' => 'ACTIF CIRCULANT',
            'ref' => 'BJ',
            'items' => [
                ['ref' => 'BA', 'label' => 'Actif circulant HAO', 'comptes' => ['48']],
                ['ref' => 'BB', 'label' => 'Stocks et en-cours', 'comptes' => ['31', '32', '33', '34', '35', '36', '37', '38']],
                ['ref' => 'BG', 'label' => 'Créances et emplois assimilés', 'comptes' => ['40', '41', '42', '43', '44', '45', '46', '47']],
            ]
        ],
        'tresorerie' => [
            'title' => 'TRÉSORERIE-ACTIF',
            'ref' => 'BT',
            'items' => [
                ['ref' => 'BQ', 'label' => 'Titres de placement', 'comptes' => ['50']],
                ['ref' => 'BR', 'label' => 'Valeurs à encaisser', 'comptes' => ['51']],
                ['ref' => 'BS', 'label' => 'Banques, chèques postaux, caisse', 'comptes' => ['52', '53', '54', '55', '56', '57', '58']],
            ]
        ]
    ],
    'passif' => [
        'capitaux' => [
            'title' => 'CAPITAUX PROPRES ET RESSOURCES ASSIMILÉES',
            'ref' => 'CP',
            'items' => [
                ['ref' => 'CA', 'label' => 'Capital', 'comptes' => ['101']],
                ['ref' => 'CB', 'label' => 'Apporteurs capital non appelé (-)', 'comptes' => ['109'], 'negatif' => true],
                ['ref' => 'CC', 'label' => 'Primes liées au capital social', 'comptes' => ['105']],
                ['ref' => 'CD', 'label' => 'Écarts de réévaluation', 'comptes' => ['106']],
                ['ref' => 'CE', 'label' => 'Réserves indisponibles', 'comptes' => ['111']],
                ['ref' => 'CF', 'label' => 'Réserves libres', 'comptes' => ['112', '113', '118']],
                ['ref' => 'CG', 'label' => 'Report à nouveau (+ ou -)', 'comptes' => ['12']],
                ['ref' => 'CH', 'label' => 'Résultat net de l\'exercice (+ ou -)', 'comptes' => ['13']],
                ['ref' => 'CI', 'label' => 'Subventions d\'investissement', 'comptes' => ['14']],
                ['ref' => 'CJ', 'label' => 'Provisions réglementées', 'comptes' => ['15']],
            ]
        ],
        'dettes_financieres' => [
            'title' => 'DETTES FINANCIÈRES ET RESSOURCES ASSIMILÉES',
            'ref' => 'DF',
            'items' => [
                ['ref' => 'DA', 'label' => 'Emprunts et dettes financières diverses', 'comptes' => ['16', '17']],
                ['ref' => 'DB', 'label' => 'Dettes de location-acquisition', 'comptes' => ['178']],
                ['ref' => 'DC', 'label' => 'Provisions pour risques et charges', 'comptes' => ['19']],
            ]
        ],
        'passif_circulant' => [
            'title' => 'PASSIF CIRCULANT',
            'ref' => 'DJ',
            'items' => [
                ['ref' => 'DH', 'label' => 'Dettes circulantes HAO', 'comptes' => ['48']],
                ['ref' => 'DI', 'label' => 'Clients, avances reçues', 'comptes' => ['419']],
                ['ref' => 'DG', 'label' => 'Fournisseurs d\'exploitation', 'comptes' => ['40']],
                ['ref' => 'DK', 'label' => 'Dettes fiscales et sociales', 'comptes' => ['42', '43', '44']],
                ['ref' => 'DL', 'label' => 'Autres dettes', 'comptes' => ['45', '46', '47']],
            ]
        ],
        'tresorerie_passif' => [
            'title' => 'TRÉSORERIE-PASSIF',
            'ref' => 'DT',
            'items' => [
                ['ref' => 'DQ', 'label' => 'Banques, crédits d\'escompte', 'comptes' => ['564']],
                ['ref' => 'DR', 'label' => 'Banques, crédits de trésorerie', 'comptes' => ['565']],
                ['ref' => 'DS', 'label' => 'Banques, découverts', 'comptes' => ['566']],
            ]
        ]
    ]
];

/**
 * Calculer le total d'une ligne du bilan
 */
function calculerMontantLigne(array $bilanData, array $comptes, bool $negatif = false): float
{
    $total = 0;
    foreach ($bilanData as $row) {
        foreach ($comptes as $compte) {
            if (strpos($row['compte'], $compte) === 0) {
                $total += $row['solde_debiteur'] - $row['solde_crediteur'];
            }
        }
    }
    return $negatif ? -$total : $total;
}

/**
 * Calculer le total d'une section
 */
function calculerTotalSection(array $bilanData, array $section): float
{
    $total = 0;
    foreach ($section['items'] as $item) {
        $total += calculerMontantLigne($bilanData, $item['comptes'], $item['negatif'] ?? false);
    }
    return $total;
}

// Calculer les totaux
$totalActifImmobilise = calculerTotalSection($bilanData, $structureBilan['actif']['immobilise']);
$totalActifCirculant = calculerTotalSection($bilanData, $structureBilan['actif']['circulant']);
$totalTresorerieActif = calculerTotalSection($bilanData, $structureBilan['actif']['tresorerie']);
$totalActif = $totalActifImmobilise + $totalActifCirculant + $totalTresorerieActif;

$totalCapitaux = calculerTotalSection($bilanData, $structureBilan['passif']['capitaux']);
$totalDettesFinancieres = calculerTotalSection($bilanData, $structureBilan['passif']['dettes_financieres']);
$totalPassifCirculant = calculerTotalSection($bilanData, $structureBilan['passif']['passif_circulant']);
$totalTresoreriePassif = calculerTotalSection($bilanData, $structureBilan['passif']['tresorerie_passif']);
$totalPassif = $totalCapitaux + $totalDettesFinancieres + $totalPassifCirculant + $totalTresoreriePassif;

$pageTitle = 'Bilan SYSCOHADA';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="<?= BASE_URL ?>/pages/comptabilite/" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Bilan SYSCOHADA</h1>
                <p class="text-gray-500 text-sm">
                    Du <?= date('d/m/Y', strtotime($dateDebut)) ?> au <?= date('d/m/Y', strtotime($dateFin)) ?>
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

    <!-- Bilan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 print:grid-cols-2">
        <!-- ACTIF -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-ohada-green text-white p-4">
                <h2 class="text-lg font-bold">ACTIF</h2>
            </div>

            <div class="p-4">
                <?php foreach ($structureBilan['actif'] as $section): ?>
                <div class="mb-6">
                    <div class="flex justify-between items-center bg-gray-100 p-2 rounded font-semibold text-sm">
                        <span><?= $section['title'] ?></span>
                        <span class="text-gray-500"><?= $section['ref'] ?></span>
                    </div>

                    <table class="w-full text-sm mt-2">
                        <?php foreach ($section['items'] as $item):
                            $montant = calculerMontantLigne($bilanData, $item['comptes'], $item['negatif'] ?? false);
                        ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-10"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono <?= $montant < 0 ? 'text-red-600' : '' ?>">
                                <?= $montant != 0 ? number_format($montant, 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded mt-2 font-semibold text-sm">
                        <span>Total <?= $section['title'] ?></span>
                        <span class="font-mono"><?= number_format(calculerTotalSection($bilanData, $section), 0, ',', ' ') ?></span>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Total Actif -->
                <div class="flex justify-between items-center bg-ohada-green/10 p-3 rounded-lg font-bold border-2 border-ohada-green">
                    <span>TOTAL ACTIF</span>
                    <span class="font-mono text-lg"><?= number_format($totalActif, 0, ',', ' ') ?></span>
                </div>
            </div>
        </div>

        <!-- PASSIF -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="bg-blue-600 text-white p-4">
                <h2 class="text-lg font-bold">PASSIF</h2>
            </div>

            <div class="p-4">
                <?php foreach ($structureBilan['passif'] as $section): ?>
                <div class="mb-6">
                    <div class="flex justify-between items-center bg-gray-100 p-2 rounded font-semibold text-sm">
                        <span><?= $section['title'] ?></span>
                        <span class="text-gray-500"><?= $section['ref'] ?></span>
                    </div>

                    <table class="w-full text-sm mt-2">
                        <?php foreach ($section['items'] as $item):
                            $montant = calculerMontantLigne($bilanData, $item['comptes'], $item['negatif'] ?? false);
                            // Pour le passif, on prend le crédit - débit
                            $montant = -$montant;
                        ?>
                        <tr class="border-b border-gray-50 hover:bg-gray-50">
                            <td class="py-2 text-gray-500 w-10"><?= $item['ref'] ?></td>
                            <td class="py-2"><?= $item['label'] ?></td>
                            <td class="py-2 text-right font-mono <?= $montant < 0 ? 'text-red-600' : '' ?>">
                                <?= $montant != 0 ? number_format($montant, 0, ',', ' ') : '-' ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>

                    <div class="flex justify-between items-center bg-gray-50 p-2 rounded mt-2 font-semibold text-sm">
                        <span>Total <?= $section['title'] ?></span>
                        <span class="font-mono"><?= number_format(-calculerTotalSection($bilanData, $section), 0, ',', ' ') ?></span>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Total Passif -->
                <div class="flex justify-between items-center bg-blue-50 p-3 rounded-lg font-bold border-2 border-blue-600">
                    <span>TOTAL PASSIF</span>
                    <span class="font-mono text-lg"><?= number_format(-$totalPassif, 0, ',', ' ') ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Contrôle d'équilibre -->
    <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="font-semibold text-gray-800 mb-4">Contrôle d'équilibre</h3>
        <div class="grid grid-cols-3 gap-4 text-center">
            <div class="bg-green-50 rounded-lg p-4">
                <div class="text-sm text-gray-600">Total Actif</div>
                <div class="text-xl font-bold text-green-600"><?= number_format($totalActif, 0, ',', ' ') ?></div>
            </div>
            <div class="bg-blue-50 rounded-lg p-4">
                <div class="text-sm text-gray-600">Total Passif</div>
                <div class="text-xl font-bold text-blue-600"><?= number_format(-$totalPassif, 0, ',', ' ') ?></div>
            </div>
            <div class="<?= abs($totalActif + $totalPassif) < 1 ? 'bg-green-50' : 'bg-red-50' ?> rounded-lg p-4">
                <div class="text-sm text-gray-600">Écart</div>
                <div class="text-xl font-bold <?= abs($totalActif + $totalPassif) < 1 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= number_format($totalActif + $totalPassif, 0, ',', ' ') ?>
                </div>
            </div>
        </div>

        <?php if (abs($totalActif + $totalPassif) >= 1): ?>
        <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
            <p class="text-yellow-800 text-sm">
                <strong>Attention :</strong> Le bilan n'est pas équilibré. Vérifiez les écritures comptables.
            </p>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
@media print {
    .no-print { display: none !important; }
    body { font-size: 10px; }
    .bg-ohada-green { background-color: #2E7D32 !important; -webkit-print-color-adjust: exact; }
    .bg-blue-600 { background-color: #2563EB !important; -webkit-print-color-adjust: exact; }
}
</style>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
