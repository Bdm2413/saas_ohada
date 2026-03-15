<?php
/**
 * ComptaSaaS OHADA - Header/Layout avec Sidebar
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;

$auth = Auth::getInstance();
$currentUser = $auth->getSafeUser();
$tenant = $auth->tenant();

// Titre de la page par défaut
$pageTitle = $pageTitle ?? 'ComptaSaaS OHADA';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= APP_NAME ?></title>

    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Configuration Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        ohada: {
                            green: '#008751',
                            yellow: '#FCD116',
                            red: '#CE1126',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js avec plugin collapse -->
    <script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/collapse@3.x.x/dist/cdn.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Styles personnalisés -->
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
        }

        .gradient-ohada {
            background: linear-gradient(135deg, #008751 0%, #0369a1 100%);
        }

        .glass-effect {
            backdrop-filter: blur(10px);
            background-color: rgba(255, 255, 255, 0.8);
        }

        /* Scrollbar personnalisée pour la sidebar */
        .sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sidebar-scroll::-webkit-scrollbar-thumb {
            background: #4B5563;
            border-radius: 2px;
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Toast notifications */
        .toast {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Collapse animation */
        [x-cloak] { display: none !important; }
    </style>

    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body class="bg-gray-50 min-h-screen">

<?php if ($auth->check()): ?>
    <!-- Inclure la Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Top Bar Mobile -->
    <header class="lg:hidden fixed top-0 left-0 right-0 z-40 bg-white shadow-sm h-16">
        <div class="flex items-center justify-between h-full px-4">
            <!-- Bouton menu -->
            <button id="openSidebar" class="p-2 rounded-lg text-gray-600 hover:bg-gray-100">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <!-- Logo -->
            <a href="<?= BASE_URL ?>/pages/dashboard/" class="flex items-center space-x-2">
                <svg class="h-8 w-8 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span class="font-bold text-gray-800">ComptaSaaS</span>
            </a>

            <!-- Avatar utilisateur -->
            <div class="w-8 h-8 bg-ohada-green rounded-full flex items-center justify-center">
                <span class="text-white text-sm font-medium">
                    <?= strtoupper(substr($currentUser['prenom'] ?? $currentUser['nom'] ?? 'U', 0, 1)) ?>
                </span>
            </div>
        </div>
    </header>

    <!-- Top Bar Desktop -->
    <header class="hidden lg:block fixed top-0 left-64 right-0 z-30 bg-white shadow-sm h-16">
        <div class="flex items-center justify-between h-full px-6">
            <!-- Breadcrumb / Titre page -->
            <div>
                <h1 class="text-xl font-semibold text-gray-800"><?= htmlspecialchars($pageTitle) ?></h1>
            </div>

            <!-- Actions rapides + User -->
            <div class="flex items-center space-x-4">
                <!-- Recherche globale -->
                <div class="relative hidden xl:block">
                    <input type="text" placeholder="Rechercher..."
                           class="w-64 pl-10 pr-4 py-2 text-sm border border-gray-200 rounded-lg focus:ring-2 focus:ring-ohada-green focus:border-transparent">
                    <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <!-- Notifications -->
                <button class="relative p-2 text-gray-600 hover:bg-gray-100 rounded-lg">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    <span class="absolute top-1 right-1 w-2 h-2 bg-red-500 rounded-full"></span>
                </button>

                <!-- Exercice actuel -->
                <div class="flex items-center px-3 py-1.5 bg-gray-100 rounded-lg text-sm">
                    <svg class="w-4 h-4 text-gray-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-gray-700">Exercice <?= date('Y') ?></span>
                </div>

                <!-- Bouton action rapide -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center px-4 py-2 bg-ohada-green text-white rounded-lg hover:bg-green-700 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        Nouveau
                    </button>
                    <div x-show="open" @click.away="open = false"
                         class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-1 z-50 fade-in">
                        <a href="<?= BASE_URL ?>/pages/comptabilite/ecritures/saisie.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            Ecriture comptable
                        </a>
                        <a href="<?= BASE_URL ?>/pages/facturation/factures/nouvelle.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Facture
                        </a>
                        <a href="<?= BASE_URL ?>/pages/tresorerie/operation.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <svg class="w-4 h-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                            Opération trésorerie
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenu principal avec margin pour sidebar -->
    <main class="lg:ml-64 pt-16 min-h-screen">
        <div class="p-4 lg:p-6">
<?php else: ?>
    <!-- Layout sans sidebar pour pages non connectées -->
    <main>
<?php endif; ?>
