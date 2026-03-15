<?php
/**
 * ComptaSaaS OHADA - Point d'entrée principal
 *
 * SaaS de comptabilité conforme au SYSCOHADA Révisé
 */

require_once __DIR__ . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;

$auth = Auth::getInstance();

// Rediriger vers le dashboard si connecté, sinon vers la landing page
if ($auth->check()) {
    header('Location: ' . BASE_URL . '/pages/dashboard/');
    exit;
}

// Page d'accueil / Landing page
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Comptabilité SYSCOHADA Révisé en ligne</title>
    <meta name="description" content="Solution SaaS de comptabilité conforme au SYSCOHADA Révisé. Gérez votre comptabilité, facturation, trésorerie et paie en toute simplicité.">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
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
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Inter', sans-serif; }

        .gradient-ohada {
            background: linear-gradient(135deg, #008751 0%, #0369a1 100%);
        }

        .hero-pattern {
            background-color: #008751;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .float-animation {
            animation: float 3s ease-in-out infinite;
        }
    </style>
</head>
<body class="bg-white">
    <!-- Navigation -->
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-sm border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-2">
                    <svg class="h-8 w-8 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                    <span class="text-xl font-bold text-gray-800">ComptaSaaS</span>
                </div>

                <div class="hidden md:flex items-center space-x-8">
                    <a href="#features" class="text-gray-600 hover:text-ohada-green">Fonctionnalités</a>
                    <a href="<?= BASE_URL ?>/pages/subscription/" class="text-gray-600 hover:text-ohada-green">Tarifs</a>
                    <a href="#contact" class="text-gray-600 hover:text-ohada-green">Contact</a>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="<?= BASE_URL ?>/pages/auth/login.php" class="text-gray-600 hover:text-ohada-green font-medium">
                        Se connecter
                    </a>
                    <a href="<?= BASE_URL ?>/pages/auth/register.php"
                       class="bg-ohada-green text-white px-5 py-2 rounded-lg font-medium hover:bg-green-700 transition">
                        Essai gratuit
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-pattern gradient-ohada pt-32 pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="text-white">
                    <div class="inline-flex items-center px-3 py-1 bg-white/20 rounded-full text-sm mb-6">
                        <span class="w-2 h-2 bg-ohada-yellow rounded-full mr-2"></span>
                        100% conforme SYSCOHADA Révisé
                    </div>

                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold leading-tight mb-6">
                        La comptabilité africaine,
                        <span class="text-ohada-yellow">enfin</span> moderne.
                    </h1>

                    <p class="text-xl text-white/80 mb-8 max-w-lg">
                        Solution SaaS complète pour gérer votre comptabilité, facturation, trésorerie et paie.
                        Conçue pour les entreprises OHADA.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="<?= BASE_URL ?>/pages/auth/register.php"
                           class="inline-flex items-center justify-center bg-white text-ohada-green px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition transform hover:scale-105">
                            Commencer gratuitement
                            <svg class="ml-2 w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                        <a href="#demo"
                           class="inline-flex items-center justify-center border-2 border-white/50 text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-white/10 transition">
                            <svg class="mr-2 w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Voir la démo
                        </a>
                    </div>

                    <p class="text-white/60 text-sm mt-4">14 jours gratuits · Sans carte bancaire · Annulez à tout moment</p>
                </div>

                <div class="hidden lg:block">
                    <div class="bg-white rounded-2xl shadow-2xl p-6 float-animation">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-sm font-medium text-gray-500">Tableau de bord</span>
                            <span class="text-xs text-gray-400">Jan 2026</span>
                        </div>
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div class="bg-green-50 rounded-lg p-4">
                                <p class="text-xs text-gray-500">Trésorerie</p>
                                <p class="text-2xl font-bold text-green-600">+12.5M</p>
                            </div>
                            <div class="bg-blue-50 rounded-lg p-4">
                                <p class="text-xs text-gray-500">Factures</p>
                                <p class="text-2xl font-bold text-blue-600">47</p>
                            </div>
                        </div>
                        <div class="h-32 bg-gray-50 rounded-lg flex items-end p-4 space-x-2">
                            <div class="w-8 bg-ohada-green/30 rounded" style="height: 40%"></div>
                            <div class="w-8 bg-ohada-green/50 rounded" style="height: 60%"></div>
                            <div class="w-8 bg-ohada-green/70 rounded" style="height: 45%"></div>
                            <div class="w-8 bg-ohada-green rounded" style="height: 80%"></div>
                            <div class="w-8 bg-ohada-green/80 rounded" style="height: 70%"></div>
                            <div class="w-8 bg-ohada-green/60 rounded" style="height: 90%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Logos de confiance -->
    <section class="py-12 bg-gray-50 border-b">
        <div class="max-w-7xl mx-auto px-4">
            <p class="text-center text-gray-500 text-sm mb-8">Conforme aux normes comptables de l'espace OHADA</p>
            <div class="flex flex-wrap justify-center items-center gap-8 opacity-60">
                <span class="text-2xl font-bold text-gray-400">OHADA</span>
                <span class="text-xl font-bold text-gray-400">SYSCOHADA</span>
                <span class="text-xl font-bold text-gray-400">CEMAC</span>
                <span class="text-xl font-bold text-gray-400">UEMOA</span>
            </div>
        </div>
    </section>

    <!-- Fonctionnalités -->
    <section id="features" class="py-20">
        <div class="max-w-7xl mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-4xl font-bold text-gray-800 mb-4">
                    Tout ce dont vous avez besoin
                </h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Une suite complète d'outils pour gérer efficacement votre entreprise
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- Comptabilité -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Comptabilité OHADA</h3>
                    <p class="text-gray-600">Plan comptable SYSCOHADA complet, écritures, balance, grand livre, bilan et compte de résultat.</p>
                </div>

                <!-- Facturation -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Facturation</h3>
                    <p class="text-gray-600">Devis, bons de commande, factures et avoirs. Envoi par email et WhatsApp.</p>
                </div>

                <!-- Trésorerie -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Trésorerie</h3>
                    <p class="text-gray-600">Banque, caisse et Mobile Money. Import de relevés et rapprochement bancaire.</p>
                </div>

                <!-- RH & Paie -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-purple-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">RH & Paie</h3>
                    <p class="text-gray-600">Gestion du personnel, bulletins de paie, CNPS et déclarations sociales.</p>
                </div>

                <!-- Rapports -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Rapports & Analyses</h3>
                    <p class="text-gray-600">Tableaux de bord, analyses financières et exports PDF/Excel.</p>
                </div>

                <!-- Multi -->
                <div class="bg-white rounded-xl p-6 border border-gray-100 hover:shadow-lg transition">
                    <div class="w-12 h-12 bg-teal-100 rounded-lg flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-2">Multi-devises</h3>
                    <p class="text-gray-600">XOF, XAF, EUR, USD et plus. Gestion des taux de change automatique.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Final -->
    <section class="py-20 gradient-ohada">
        <div class="max-w-4xl mx-auto px-4 text-center text-white">
            <h2 class="text-3xl md:text-4xl font-bold mb-6">
                Prêt à moderniser votre comptabilité ?
            </h2>
            <p class="text-xl text-white/80 mb-8">
                Rejoignez des centaines d'entreprises africaines qui nous font confiance
            </p>
            <a href="<?= BASE_URL ?>/pages/auth/register.php"
               class="inline-flex items-center bg-white text-ohada-green px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition transform hover:scale-105">
                Commencer gratuitement
                <svg class="ml-2 w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-gray-400 py-12">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 mb-8">
                <div>
                    <div class="flex items-center space-x-2 mb-4">
                        <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-white font-bold">ComptaSaaS</span>
                    </div>
                    <p class="text-sm">Solution SaaS de comptabilité conforme au SYSCOHADA Révisé</p>
                </div>

                <div>
                    <h4 class="text-white font-semibold mb-4">Produit</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#features" class="hover:text-white">Fonctionnalités</a></li>
                        <li><a href="<?= BASE_URL ?>/pages/subscription/" class="hover:text-white">Tarifs</a></li>
                        <li><a href="#" class="hover:text-white">Sécurité</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-semibold mb-4">Ressources</h4>
                    <ul class="space-y-2 text-sm">
                        <li><a href="#" class="hover:text-white">Documentation</a></li>
                        <li><a href="#" class="hover:text-white">Blog</a></li>
                        <li><a href="#" class="hover:text-white">API</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-white font-semibold mb-4">Contact</h4>
                    <ul class="space-y-2 text-sm">
                        <li>support@comptasaas.com</li>
                        <li>+237 6XX XXX XXX</li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-gray-800 pt-8 flex flex-col md:flex-row justify-between items-center">
                <p class="text-sm">&copy; <?= date('Y') ?> <?= APP_NAME ?>. Tous droits réservés.</p>
                <div class="flex space-x-6 mt-4 md:mt-0 text-sm">
                    <a href="#" class="hover:text-white">Conditions d'utilisation</a>
                    <a href="#" class="hover:text-white">Confidentialité</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
