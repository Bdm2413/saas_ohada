<?php
/**
 * ComptaSaaS OHADA - Nouvelle facture
 */

require_once dirname(__DIR__, 3) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';
require_once SRC_PATH . '/Core/Database.php';
require_once SRC_PATH . '/Modules/Facturation/Facture.php';

use ComptaSaaS\Core\Auth;
use ComptaSaaS\Core\Database;
use ComptaSaaS\Modules\Facturation\Facture;

$auth = Auth::getInstance();

if (!$auth->check()) {
    header('Location: ' . BASE_URL . '/pages/auth/login.php');
    exit;
}

$db = Database::getInstance();
$factureModel = new Facture();

// Récupérer les clients
$clients = $db->fetchAll("SELECT * FROM plan_tiers WHERE type IN ('client', 'client_fournisseur') AND is_active = TRUE ORDER BY raison_sociale");

$message = '';
$messageType = '';

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth->validateCsrf($_POST['csrf_token'] ?? '');

    $entete = [
        'type' => 'facture',
        'date_facture' => $_POST['date_facture'] ?? date('Y-m-d'),
        'date_echeance' => $_POST['date_echeance'] ?? date('Y-m-d', strtotime('+30 days')),
        'client_id' => (int) ($_POST['client_id'] ?? 0),
        'objet' => trim($_POST['objet'] ?? ''),
        'conditions_paiement' => $_POST['conditions_paiement'] ?? 'Paiement à 30 jours',
        'devise' => 'XOF',
        'taux_change' => 1,
        'statut' => 'brouillon',
        'notes' => $_POST['notes'] ?? null,
        'created_by' => $auth->user()['id']
    ];

    // Récupérer les lignes
    $lignes = [];
    $designations = $_POST['designation'] ?? [];
    $quantites = $_POST['quantite'] ?? [];
    $unites = $_POST['unite'] ?? [];
    $prixUnitaires = $_POST['prix_unitaire'] ?? [];
    $tauxTva = $_POST['taux_tva'] ?? [];

    for ($i = 0; $i < count($designations); $i++) {
        if (!empty(trim($designations[$i]))) {
            $lignes[] = [
                'designation' => trim($designations[$i]),
                'quantite' => (float) str_replace([' ', ','], ['', '.'], $quantites[$i] ?? '1'),
                'unite' => $unites[$i] ?? 'unité',
                'prix_unitaire' => (float) str_replace([' ', ','], ['', '.'], $prixUnitaires[$i] ?? '0'),
                'taux_tva' => (float) ($tauxTva[$i] ?? 18),
                'compte_produit' => '701000'
            ];
        }
    }

    // Validation
    if (!$entete['client_id']) {
        $message = 'Veuillez sélectionner un client.';
        $messageType = 'error';
    } elseif (empty($lignes)) {
        $message = 'Veuillez ajouter au moins une ligne.';
        $messageType = 'error';
    } else {
        try {
            $factureId = $factureModel->creerAvecLignes($entete, $lignes);

            if ($factureId) {
                header('Location: voir.php?id=' . $factureId . '&created=1');
                exit;
            } else {
                $message = 'Erreur lors de la création de la facture.';
                $messageType = 'error';
            }
        } catch (Exception $e) {
            $message = 'Erreur : ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

$pageTitle = 'Nouvelle facture';
include dirname(__DIR__, 3) . '/includes/components/header.php';
?>

<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <!-- En-tête -->
    <div class="mb-6">
        <div class="flex items-center space-x-4">
            <a href="<?= BASE_URL ?>/pages/facturation/factures/" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Nouvelle facture</h1>
                <p class="text-gray-500 text-sm">Créez une nouvelle facture client</p>
            </div>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="mb-6 p-4 rounded-lg <?= $messageType === 'success' ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-red-800 border border-red-200' ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="factureForm" x-data="factureForm()">
        <input type="hidden" name="csrf_token" value="<?= $auth->generateCsrf() ?>">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Colonne principale -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Informations générales -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Informations générales</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Client *</label>
                            <select name="client_id" required x-model="clientId" @change="loadClientInfo()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                                <option value="">Sélectionnez un client</option>
                                <?php foreach ($clients as $client): ?>
                                <option value="<?= $client['id'] ?>" data-email="<?= htmlspecialchars($client['email'] ?? '') ?>">
                                    <?= htmlspecialchars($client['raison_sociale']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date de facture *</label>
                            <input type="date" name="date_facture" value="<?= date('Y-m-d') ?>" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Objet *</label>
                            <input type="text" name="objet" required placeholder="Ex: Prestation de services janvier 2026"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Date d'échéance</label>
                            <input type="date" name="date_echeance" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Conditions de paiement</label>
                            <select name="conditions_paiement"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                                <option value="Paiement comptant">Paiement comptant</option>
                                <option value="Paiement à 30 jours" selected>Paiement à 30 jours</option>
                                <option value="Paiement à 45 jours">Paiement à 45 jours</option>
                                <option value="Paiement à 60 jours">Paiement à 60 jours</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Lignes de facture -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">Lignes de facture</h2>
                        <button type="button" @click="addLine()"
                                class="px-3 py-1 text-sm bg-ohada-green text-white rounded-lg hover:bg-ohada-green/90">
                            + Ajouter une ligne
                        </button>
                    </div>

                    <div class="space-y-4">
                        <template x-for="(ligne, index) in lignes" :key="index">
                            <div class="border border-gray-200 rounded-lg p-4 relative">
                                <button type="button" @click="removeLine(index)" x-show="lignes.length > 1"
                                        class="absolute top-2 right-2 text-red-500 hover:text-red-700">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>

                                <div class="grid grid-cols-12 gap-3">
                                    <div class="col-span-12 md:col-span-5">
                                        <label class="block text-xs text-gray-500 mb-1">Désignation</label>
                                        <input type="text" :name="'designation[]'" x-model="ligne.designation" required
                                               placeholder="Description du produit/service"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    </div>
                                    <div class="col-span-4 md:col-span-2">
                                        <label class="block text-xs text-gray-500 mb-1">Quantité</label>
                                        <input type="number" :name="'quantite[]'" x-model="ligne.quantite" min="0" step="0.01"
                                               @input="calculateLine(index)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-right">
                                    </div>
                                    <div class="col-span-4 md:col-span-1">
                                        <label class="block text-xs text-gray-500 mb-1">Unité</label>
                                        <input type="text" :name="'unite[]'" x-model="ligne.unite"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm">
                                    </div>
                                    <div class="col-span-4 md:col-span-2">
                                        <label class="block text-xs text-gray-500 mb-1">Prix unitaire</label>
                                        <input type="number" :name="'prix_unitaire[]'" x-model="ligne.prix_unitaire" min="0"
                                               @input="calculateLine(index)"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm text-right">
                                    </div>
                                    <div class="col-span-6 md:col-span-1">
                                        <label class="block text-xs text-gray-500 mb-1">TVA %</label>
                                        <select :name="'taux_tva[]'" x-model="ligne.taux_tva" @change="calculateLine(index)"
                                                class="w-full px-2 py-2 border border-gray-300 rounded-lg text-sm">
                                            <option value="0">0%</option>
                                            <option value="18">18%</option>
                                        </select>
                                    </div>
                                    <div class="col-span-6 md:col-span-1">
                                        <label class="block text-xs text-gray-500 mb-1">Total HT</label>
                                        <div class="px-3 py-2 bg-gray-50 rounded-lg text-sm text-right font-semibold"
                                             x-text="formatNumber(ligne.montant_ht)"></div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Notes -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Notes</h2>
                    <textarea name="notes" rows="3" placeholder="Notes internes ou commentaires..."
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent"></textarea>
                </div>
            </div>

            <!-- Colonne latérale -->
            <div class="space-y-6">
                <!-- Totaux -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 sticky top-4">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Récapitulatif</h2>

                    <div class="space-y-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Total HT</span>
                            <span class="font-semibold" x-text="formatNumber(totaux.ht) + ' FCFA'"></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">TVA (18%)</span>
                            <span class="font-semibold" x-text="formatNumber(totaux.tva) + ' FCFA'"></span>
                        </div>
                        <div class="border-t border-gray-200 pt-3">
                            <div class="flex justify-between">
                                <span class="font-bold text-gray-800">Total TTC</span>
                                <span class="text-xl font-bold text-ohada-green" x-text="formatNumber(totaux.ttc) + ' FCFA'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 space-y-3">
                        <button type="submit" name="action" value="brouillon"
                                class="w-full px-4 py-3 bg-gray-100 text-gray-700 rounded-lg font-medium hover:bg-gray-200 transition">
                            Enregistrer en brouillon
                        </button>
                        <button type="submit" name="action" value="valider"
                                class="w-full px-4 py-3 bg-ohada-green text-white rounded-lg font-medium hover:bg-ohada-green/90 transition">
                            Enregistrer et valider
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function factureForm() {
    return {
        clientId: '',
        lignes: [
            { designation: '', quantite: 1, unite: 'unité', prix_unitaire: 0, taux_tva: 18, montant_ht: 0 }
        ],
        totaux: { ht: 0, tva: 0, ttc: 0 },

        addLine() {
            this.lignes.push({
                designation: '',
                quantite: 1,
                unite: 'unité',
                prix_unitaire: 0,
                taux_tva: 18,
                montant_ht: 0
            });
        },

        removeLine(index) {
            if (this.lignes.length > 1) {
                this.lignes.splice(index, 1);
                this.calculateTotals();
            }
        },

        calculateLine(index) {
            const ligne = this.lignes[index];
            ligne.montant_ht = ligne.quantite * ligne.prix_unitaire;
            this.calculateTotals();
        },

        calculateTotals() {
            let totalHT = 0;
            let totalTVA = 0;

            this.lignes.forEach(ligne => {
                totalHT += ligne.montant_ht;
                totalTVA += ligne.montant_ht * ligne.taux_tva / 100;
            });

            this.totaux.ht = totalHT;
            this.totaux.tva = totalTVA;
            this.totaux.ttc = totalHT + totalTVA;
        },

        formatNumber(num) {
            return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(num || 0);
        },

        loadClientInfo() {
            // Charger les informations du client si nécessaire
        }
    }
}
</script>

<?php include dirname(__DIR__, 3) . '/includes/components/footer.php'; ?>
