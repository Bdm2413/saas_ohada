<?php
/**
 * ComptaSaaS OHADA - Page Abonnements / Tarifs
 */

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once SRC_PATH . '/Core/Auth.php';

use ComptaSaaS\Core\Auth;

$auth = Auth::getInstance();
$isLoggedIn = $auth->check();
$tenant = $auth->tenant();
$currentPlan = $tenant['plan_code'] ?? null;

// Plans d'abonnement
$plans = [
    [
        'code' => 'demarrage',
        'name' => 'Démarrage',
        'price_monthly' => 5000,
        'price_yearly' => 50000,
        'users' => 1,
        'popular' => false,
        'features' => [
            'Comptabilité de base',
            'Balance & Grand livre',
            'Bilan & Compte de résultat',
            'Plan comptable (250 comptes)',
            '1 compte bancaire',
            'Export PDF',
            'Support par email'
        ],
        'not_included' => [
            'Facturation',
            'Multi-devises',
            'Gestion RH & Paie'
        ]
    ],
    [
        'code' => 'essentiel',
        'name' => 'Essentiel',
        'price_monthly' => 9900,
        'price_yearly' => 99000,
        'users' => 3,
        'popular' => false,
        'features' => [
            'Tout le plan Démarrage +',
            'Facturation illimitée',
            'Devis & Bons de commande',
            'Gestion des tiers',
            'Multi-banques',
            'Multi-devises',
            'Export Excel',
            'Support chat en direct'
        ],
        'not_included' => [
            'Budget',
            'Gestion RH & Paie',
            'API'
        ]
    ],
    [
        'code' => 'pro',
        'name' => 'Pro',
        'price_monthly' => 14900,
        'price_yearly' => 149000,
        'users' => 5,
        'popular' => true,
        'features' => [
            'Tout le plan Essentiel +',
            'Plan comptable illimité',
            'Budget & Suivi budgétaire',
            'Rapprochement bancaire',
            'Gestion des stocks',
            'Écritures récurrentes',
            '40 centres analytiques',
            'Rapports avancés',
            'Support prioritaire'
        ],
        'not_included' => [
            'Gestion RH & Paie',
            'API'
        ]
    ],
    [
        'code' => 'enterprise',
        'name' => 'Enterprise',
        'price_monthly' => 29900,
        'price_yearly' => 299000,
        'users' => 25,
        'popular' => false,
        'features' => [
            'Tout le plan Pro +',
            'Gestion RH complète',
            'Bulletins de paie',
            'Déclarations sociales',
            'Déclarations fiscales',
            'API complète',
            'Sync Excel',
            'Rôles personnalisés',
            'Workflows automatisés',
            'Dashboards personnalisés',
            'Backup & Restauration',
            'Support dédié + Formation'
        ],
        'not_included' => []
    ]
];

$pageTitle = 'Tarifs & Abonnements';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - <?= APP_NAME ?></title>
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
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .gradient-ohada { background: linear-gradient(135deg, #008751 0%, #0369a1 100%); }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="gradient-ohada py-4">
        <div class="max-w-7xl mx-auto px-4 flex items-center justify-between">
            <a href="<?= BASE_URL ?>" class="flex items-center space-x-2 text-white">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span class="text-xl font-bold">ComptaSaaS</span>
            </a>
            <div class="flex items-center space-x-4">
                <?php if ($isLoggedIn): ?>
                <a href="<?= BASE_URL ?>/pages/dashboard/" class="text-white/80 hover:text-white">
                    Tableau de bord
                </a>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/pages/auth/login.php" class="text-white/80 hover:text-white">
                    Se connecter
                </a>
                <a href="<?= BASE_URL ?>/pages/auth/register.php"
                   class="bg-white text-ohada-green px-4 py-2 rounded-lg font-medium hover:bg-gray-100">
                    Essai gratuit
                </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="py-12">
        <div class="max-w-7xl mx-auto px-4">
            <!-- En-tête -->
            <div class="text-center mb-12">
                <h1 class="text-4xl font-bold text-gray-800 mb-4">
                    Choisissez votre plan
                </h1>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Des tarifs transparents et adaptés à chaque taille d'entreprise.
                    Commencez gratuitement pendant 14 jours.
                </p>

                <!-- Toggle Mensuel / Annuel -->
                <div class="flex items-center justify-center mt-8 space-x-4">
                    <span class="text-gray-600" id="label-monthly">Mensuel</span>
                    <button type="button" id="billing-toggle"
                            class="relative inline-flex h-6 w-11 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-gray-200 transition-colors duration-200 ease-in-out focus:outline-none"
                            role="switch" aria-checked="false">
                        <span class="translate-x-0 pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                              id="toggle-dot"></span>
                    </button>
                    <span class="text-gray-600" id="label-yearly">
                        Annuel
                        <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                            -17%
                        </span>
                    </span>
                </div>
            </div>

            <!-- Grille des plans -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <?php foreach ($plans as $plan): ?>
                <div class="relative bg-white rounded-2xl shadow-lg border-2 <?= $plan['popular'] ? 'border-ohada-green' : 'border-gray-100' ?> overflow-hidden">
                    <?php if ($plan['popular']): ?>
                    <div class="absolute top-0 left-0 right-0 bg-ohada-green text-white text-center py-1 text-sm font-medium">
                        POPULAIRE
                    </div>
                    <?php endif; ?>

                    <div class="p-6 <?= $plan['popular'] ? 'pt-10' : '' ?>">
                        <h3 class="text-xl font-bold text-gray-800"><?= $plan['name'] ?></h3>

                        <div class="mt-4">
                            <div class="flex items-baseline">
                                <span class="text-4xl font-bold text-gray-900 price-monthly">
                                    <?= number_format($plan['price_monthly'], 0, ',', ' ') ?>
                                </span>
                                <span class="text-4xl font-bold text-gray-900 price-yearly hidden">
                                    <?= number_format(round($plan['price_yearly'] / 12), 0, ',', ' ') ?>
                                </span>
                                <span class="ml-1 text-gray-500">FCFA/mois</span>
                            </div>
                            <p class="text-sm text-gray-500 mt-1">
                                <span class="price-monthly-total">
                                    soit <?= number_format($plan['price_monthly'] * 12, 0, ',', ' ') ?> FCFA/an
                                </span>
                                <span class="price-yearly-total hidden">
                                    soit <?= number_format($plan['price_yearly'], 0, ',', ' ') ?> FCFA/an
                                </span>
                            </p>
                        </div>

                        <p class="text-sm text-gray-600 mt-3">
                            <?= $plan['users'] ?> utilisateur<?= $plan['users'] > 1 ? 's' : '' ?>
                            <?= $plan['users'] > 1 ? '+ comptable' : '' ?>
                        </p>

                        <?php if ($isLoggedIn): ?>
                            <?php if ($currentPlan === $plan['code']): ?>
                            <button disabled
                                    class="w-full mt-6 py-3 px-4 bg-gray-100 text-gray-500 font-semibold rounded-lg cursor-not-allowed">
                                Plan actuel
                            </button>
                            <?php else: ?>
                            <a href="<?= BASE_URL ?>/pages/subscription/checkout.php?plan=<?= $plan['code'] ?>"
                               class="block w-full mt-6 py-3 px-4 text-center <?= $plan['popular'] ? 'bg-ohada-green text-white hover:bg-green-700' : 'border-2 border-ohada-green text-ohada-green hover:bg-ohada-green hover:text-white' ?> font-semibold rounded-lg transition">
                                Choisir ce plan
                            </a>
                            <?php endif; ?>
                        <?php else: ?>
                        <a href="<?= BASE_URL ?>/pages/auth/register.php?plan=<?= $plan['code'] ?>"
                           class="block w-full mt-6 py-3 px-4 text-center <?= $plan['popular'] ? 'bg-ohada-green text-white hover:bg-green-700' : 'border-2 border-ohada-green text-ohada-green hover:bg-ohada-green hover:text-white' ?> font-semibold rounded-lg transition">
                            Commencer l'essai
                        </a>
                        <?php endif; ?>

                        <p class="text-center text-xs text-gray-500 mt-2">14 jours d'essai gratuit</p>
                    </div>

                    <div class="border-t border-gray-100 p-6">
                        <ul class="space-y-3">
                            <?php foreach ($plan['features'] as $feature): ?>
                            <li class="flex items-start">
                                <svg class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span class="text-sm text-gray-600"><?= $feature ?></span>
                            </li>
                            <?php endforeach; ?>

                            <?php foreach ($plan['not_included'] as $feature): ?>
                            <li class="flex items-start opacity-50">
                                <svg class="w-5 h-5 text-gray-400 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                                <span class="text-sm text-gray-400"><?= $feature ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- FAQ -->
            <div class="mt-16 max-w-3xl mx-auto">
                <h2 class="text-2xl font-bold text-gray-800 text-center mb-8">Questions fréquentes</h2>

                <div class="space-y-4">
                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                        <h3 class="font-semibold text-gray-800">Puis-je changer de plan à tout moment ?</h3>
                        <p class="text-gray-600 mt-2">Oui, vous pouvez passer à un plan supérieur à tout moment. La différence sera calculée au prorata.</p>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                        <h3 class="font-semibold text-gray-800">Quels moyens de paiement acceptez-vous ?</h3>
                        <p class="text-gray-600 mt-2">Nous acceptons Orange Money, MTN Mobile Money, Wave, les cartes bancaires (Visa, MasterCard) et les virements bancaires.</p>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                        <h3 class="font-semibold text-gray-800">Mes données sont-elles sécurisées ?</h3>
                        <p class="text-gray-600 mt-2">Absolument. Vos données sont chiffrées et sauvegardées quotidiennement sur des serveurs sécurisés. Nous sommes conformes aux normes de sécurité internationales.</p>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6">
                        <h3 class="font-semibold text-gray-800">Proposez-vous une formation ?</h3>
                        <p class="text-gray-600 mt-2">Une documentation complète est disponible. Le plan Enterprise inclut une formation personnalisée. Des webinaires gratuits sont également organisés régulièrement.</p>
                    </div>
                </div>
            </div>

            <!-- CTA -->
            <div class="mt-16 bg-gradient-to-r from-ohada-green to-blue-600 rounded-2xl p-8 text-center text-white">
                <h2 class="text-2xl font-bold mb-4">Prêt à simplifier votre comptabilité ?</h2>
                <p class="text-white/80 mb-6 max-w-xl mx-auto">
                    Rejoignez des centaines d'entreprises africaines qui font confiance à ComptaSaaS OHADA
                </p>
                <a href="<?= BASE_URL ?>/pages/auth/register.php"
                   class="inline-block bg-white text-ohada-green px-8 py-3 rounded-lg font-semibold hover:bg-gray-100 transition">
                    Démarrer l'essai gratuit
                </a>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t mt-12 py-8">
        <div class="max-w-7xl mx-auto px-4 text-center text-sm text-gray-500">
            <p>&copy; <?= date('Y') ?> <?= APP_NAME ?> - Comptabilité SYSCOHADA Révisé</p>
            <p class="mt-2">
                <a href="#" class="hover:text-gray-700">Conditions d'utilisation</a> ·
                <a href="#" class="hover:text-gray-700">Politique de confidentialité</a> ·
                <a href="#" class="hover:text-gray-700">Contact</a>
            </p>
        </div>
    </footer>

    <script>
        // Toggle mensuel/annuel
        const toggle = document.getElementById('billing-toggle');
        const dot = document.getElementById('toggle-dot');
        let isYearly = false;

        toggle.addEventListener('click', () => {
            isYearly = !isYearly;

            if (isYearly) {
                dot.classList.remove('translate-x-0');
                dot.classList.add('translate-x-5');
                toggle.classList.remove('bg-gray-200');
                toggle.classList.add('bg-ohada-green');
            } else {
                dot.classList.remove('translate-x-5');
                dot.classList.add('translate-x-0');
                toggle.classList.remove('bg-ohada-green');
                toggle.classList.add('bg-gray-200');
            }

            // Toggle visibility des prix
            document.querySelectorAll('.price-monthly').forEach(el => el.classList.toggle('hidden', isYearly));
            document.querySelectorAll('.price-yearly').forEach(el => el.classList.toggle('hidden', !isYearly));
            document.querySelectorAll('.price-monthly-total').forEach(el => el.classList.toggle('hidden', isYearly));
            document.querySelectorAll('.price-yearly-total').forEach(el => el.classList.toggle('hidden', !isYearly));
        });
    </script>
</body>
</html>
