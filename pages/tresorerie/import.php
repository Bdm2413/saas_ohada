<?php
/**
 * ComptaSaaS OHADA - Import de relevés bancaires
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Modules/Tresorerie/CompteBancaire.php';
require_once SRC_PATH . '/Modules/Tresorerie/Transaction.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Modules\Tresorerie\CompteBancaire;
use ComptaSaaS\Modules\Tresorerie\Transaction;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$compteBancaire = new CompteBancaire();
$transaction = new Transaction();

// Récupérer les comptes bancaires pour le select
$comptes = $compteBancaire->getAll();
$comptesBank = array_filter($comptes, fn($c) => in_array($c['type'], ['banque', 'mobile_money']));

$message = '';
$messageType = '';
$resultats = null;

// Traitement du formulaire d'import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['fichier'])) {
    $auth->validateCsrf($_POST['csrf_token'] ?? '');

    $compteBancaireId = (int) ($_POST['compte_bancaire_id'] ?? 0);
    $fichier = $_FILES['fichier'];

    if (!$compteBancaireId) {
        $message = 'Veuillez sélectionner un compte bancaire.';
        $messageType = 'error';
    } elseif ($fichier['error'] !== UPLOAD_ERR_OK) {
        $message = 'Erreur lors du téléchargement du fichier.';
        $messageType = 'error';
    } else {
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));

        if (!in_array($extension, ['csv', 'xlsx', 'xls'])) {
            $message = 'Format de fichier non supporté. Utilisez CSV ou Excel.';
            $messageType = 'error';
        } else {
            try {
                // Parser le fichier
                $lignes = parseReleveBancaire($fichier['tmp_name'], $extension);

                if (empty($lignes)) {
                    $message = 'Le fichier est vide ou le format n\'est pas reconnu.';
                    $messageType = 'error';
                } else {
                    // Importer les transactions
                    $resultats = $transaction->importerFichier($compteBancaireId, $lignes, $fichier['name']);

                    $message = sprintf(
                        'Import terminé : %d transactions importées, %d ignorées (doublons).',
                        $resultats['importees'],
                        $resultats['doublons']
                    );
                    $messageType = 'success';
                }
            } catch (Exception $e) {
                $message = 'Erreur lors de l\'import : ' . $e->getMessage();
                $messageType = 'error';
            }
        }
    }
}

/**
 * Parser un fichier de relevé bancaire
 */
function parseReleveBancaire(string $chemin, string $extension): array
{
    $lignes = [];

    if ($extension === 'csv') {
        $lignes = parseCsv($chemin);
    } else {
        // Pour Excel, utiliser PhpSpreadsheet si disponible
        if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            $lignes = parseExcel($chemin);
        } else {
            // Fallback : essayer de lire comme CSV
            $lignes = parseCsv($chemin);
        }
    }

    return $lignes;
}

/**
 * Parser un fichier CSV
 */
function parseCsv(string $chemin): array
{
    $lignes = [];
    $handle = fopen($chemin, 'r');

    if (!$handle) {
        return $lignes;
    }

    // Détecter le délimiteur
    $firstLine = fgets($handle);
    rewind($handle);
    $delimiter = strpos($firstLine, ';') !== false ? ';' : ',';

    // Lire l'en-tête
    $header = fgetcsv($handle, 0, $delimiter);
    if (!$header) {
        fclose($handle);
        return $lignes;
    }

    // Normaliser les noms de colonnes
    $header = array_map(function($col) {
        return strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '_', $col)));
    }, $header);

    // Mapper les colonnes
    $mapping = detecterColonnes($header);

    // Lire les lignes
    while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
        if (count($row) < 3) continue;

        $ligne = extraireLigne($row, $header, $mapping);
        if ($ligne) {
            $lignes[] = $ligne;
        }
    }

    fclose($handle);
    return $lignes;
}

/**
 * Détecter les colonnes du fichier
 */
function detecterColonnes(array $header): array
{
    $mapping = [
        'date' => null,
        'reference' => null,
        'libelle' => null,
        'debit' => null,
        'credit' => null,
        'montant' => null
    ];

    foreach ($header as $index => $col) {
        if (preg_match('/date|dt/', $col)) {
            $mapping['date'] = $index;
        } elseif (preg_match('/ref|reference|num/', $col)) {
            $mapping['reference'] = $index;
        } elseif (preg_match('/lib|description|motif|intitule/', $col)) {
            $mapping['libelle'] = $index;
        } elseif (preg_match('/debit|sortie|out/', $col)) {
            $mapping['debit'] = $index;
        } elseif (preg_match('/credit|entree|in/', $col)) {
            $mapping['credit'] = $index;
        } elseif (preg_match('/montant|amount|valeur/', $col)) {
            $mapping['montant'] = $index;
        }
    }

    return $mapping;
}

/**
 * Extraire une ligne de données
 */
function extraireLigne(array $row, array $header, array $mapping): ?array
{
    // Date obligatoire
    $dateIndex = $mapping['date'] ?? 0;
    $dateStr = $row[$dateIndex] ?? null;

    if (!$dateStr) return null;

    // Parser la date (formats courants)
    $date = null;
    $formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d'];
    foreach ($formats as $format) {
        $d = DateTime::createFromFormat($format, trim($dateStr));
        if ($d) {
            $date = $d->format('Y-m-d');
            break;
        }
    }

    if (!$date) return null;

    // Référence
    $reference = $row[$mapping['reference'] ?? 1] ?? '';

    // Libellé
    $libelle = $row[$mapping['libelle'] ?? 2] ?? '';

    // Montants
    $montantEntree = 0;
    $montantSortie = 0;

    if (isset($mapping['debit']) && isset($mapping['credit'])) {
        $montantSortie = parseNumber($row[$mapping['debit']] ?? '0');
        $montantEntree = parseNumber($row[$mapping['credit']] ?? '0');
    } elseif (isset($mapping['montant'])) {
        $montant = parseNumber($row[$mapping['montant']] ?? '0');
        if ($montant >= 0) {
            $montantEntree = $montant;
        } else {
            $montantSortie = abs($montant);
        }
    }

    if ($montantEntree == 0 && $montantSortie == 0) {
        return null;
    }

    return [
        'date_operation' => $date,
        'reference' => trim($reference),
        'libelle' => trim($libelle),
        'montant_entree' => $montantEntree,
        'montant_sortie' => $montantSortie
    ];
}

/**
 * Parser un nombre
 */
function parseNumber(string $value): float
{
    $value = trim($value);
    if ($value === '' || $value === '-') return 0;

    // Supprimer les espaces et caractères non numériques (sauf . , -)
    $value = preg_replace('/[^\d.,\-]/', '', $value);

    // Gérer les formats français (1 234,56) et anglais (1,234.56)
    if (preg_match('/,\d{2}$/', $value)) {
        // Format français
        $value = str_replace([' ', '.'], '', $value);
        $value = str_replace(',', '.', $value);
    } else {
        // Format anglais
        $value = str_replace([' ', ','], '', $value);
    }

    return (float) $value;
}

$pageTitle = 'Import de relevés bancaires';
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
                <h1 class="text-2xl font-bold text-gray-800">Import de relevés bancaires</h1>
                <p class="text-gray-500 mt-1">Importez vos relevés bancaires au format CSV ou Excel</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- Formulaire d'import -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-8">
        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <input type="hidden" name="csrf_token" value="<?= $auth->generateCsrf() ?>">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Compte bancaire</label>
                <select name="compte_bancaire_id" required
                        class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                    <option value="">Sélectionnez un compte</option>
                    <?php foreach ($comptesBank as $compte): ?>
                    <option value="<?= $compte['id'] ?>">
                        <?= htmlspecialchars($compte['nom']) ?>
                        (<?= htmlspecialchars($compte['numero_compte'] ?? $compte['type']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Fichier de relevé</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-lg hover:border-ohada-green transition"
                     id="drop-zone">
                    <div class="space-y-1 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex text-sm text-gray-600">
                            <label for="fichier" class="relative cursor-pointer bg-white rounded-md font-medium text-ohada-green hover:text-ohada-green/80">
                                <span>Téléverser un fichier</span>
                                <input id="fichier" name="fichier" type="file" class="sr-only" accept=".csv,.xlsx,.xls" required>
                            </label>
                            <p class="pl-1">ou glisser-déposer</p>
                        </div>
                        <p class="text-xs text-gray-500">CSV, XLS, XLSX jusqu'à 10MB</p>
                        <p id="file-name" class="text-sm font-medium text-ohada-green hidden"></p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit"
                        class="px-6 py-3 bg-ohada-green text-white rounded-lg font-medium hover:bg-ohada-green/90 transition">
                    <svg class="w-5 h-5 inline mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    Importer le relevé
                </button>
            </div>
        </form>
    </div>

    <!-- Format attendu -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Format de fichier attendu</h2>

        <p class="text-gray-600 mb-4">
            Votre fichier doit contenir au minimum les colonnes suivantes :
        </p>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-2 text-left font-medium text-gray-700">Date</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-700">Référence</th>
                        <th class="px-4 py-2 text-left font-medium text-gray-700">Libellé</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-700">Débit</th>
                        <th class="px-4 py-2 text-right font-medium text-gray-700">Crédit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <tr>
                        <td class="px-4 py-2 text-gray-600">15/01/2026</td>
                        <td class="px-4 py-2 text-gray-600">VIR001</td>
                        <td class="px-4 py-2 text-gray-600">Virement client SARL ABC</td>
                        <td class="px-4 py-2 text-right text-gray-600"></td>
                        <td class="px-4 py-2 text-right text-gray-600">500 000</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 text-gray-600">16/01/2026</td>
                        <td class="px-4 py-2 text-gray-600">CHQ123</td>
                        <td class="px-4 py-2 text-gray-600">Paiement fournisseur XYZ</td>
                        <td class="px-4 py-2 text-right text-gray-600">150 000</td>
                        <td class="px-4 py-2 text-right text-gray-600"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6 p-4 bg-blue-50 rounded-lg">
            <h3 class="font-medium text-blue-800 mb-2">Colonnes reconnues automatiquement</h3>
            <ul class="text-sm text-blue-700 space-y-1">
                <li><strong>Date :</strong> date, dt, date_operation</li>
                <li><strong>Référence :</strong> ref, reference, num, numero</li>
                <li><strong>Libellé :</strong> lib, libelle, description, motif, intitule</li>
                <li><strong>Montants :</strong> debit/credit, sortie/entree, ou montant (positif/négatif)</li>
            </ul>
        </div>

        <div class="mt-4">
            <a href="<?= BASE_URL ?>/assets/templates/modele_releve_bancaire.csv"
               class="text-ohada-green hover:underline text-sm font-medium" download>
                <svg class="w-4 h-4 inline mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Télécharger le modèle CSV
            </a>
        </div>
    </div>
</div>

<script>
// Gestion du drag & drop
const dropZone = document.getElementById('drop-zone');
const fileInput = document.getElementById('fichier');
const fileName = document.getElementById('file-name');

['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    dropZone.addEventListener(eventName, highlight, false);
});

['dragleave', 'drop'].forEach(eventName => {
    dropZone.addEventListener(eventName, unhighlight, false);
});

function highlight() {
    dropZone.classList.add('border-ohada-green', 'bg-green-50');
}

function unhighlight() {
    dropZone.classList.remove('border-ohada-green', 'bg-green-50');
}

dropZone.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    fileInput.files = files;
    updateFileName();
}

fileInput.addEventListener('change', updateFileName);

function updateFileName() {
    if (fileInput.files.length > 0) {
        fileName.textContent = fileInput.files[0].name;
        fileName.classList.remove('hidden');
    }
}
</script>

<?php include dirname(__DIR__, 2) . '/includes/components/footer.php'; ?>
