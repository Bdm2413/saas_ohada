<?php
/**
 * ComptaSaaS OHADA - Sidebar Navigation
 */

// Déterminer la page active
$currentPath = $_SERVER['REQUEST_URI'] ?? '';
$currentPage = basename(dirname($currentPath));

// Fonction pour vérifier si un menu est actif (éviter redéclaration)
if (!function_exists('isMenuActive')) {
    function isMenuActive($paths) {
        global $currentPath;
        foreach ((array)$paths as $path) {
            if (strpos($currentPath, $path) !== false) {
                return true;
            }
        }
        return false;
    }
}

// Structure du menu - seulement les pages existantes
$menuItems = [
    [
        'id' => 'dashboard',
        'label' => 'Tableau de bord',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
        'url' => BASE_URL . '/pages/dashboard/',
        'paths' => ['/dashboard/'],
        'feature' => null
    ],
    [
        'id' => 'comptabilite',
        'label' => 'Comptabilité',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>',
        'paths' => ['/comptabilite/'],
        'feature' => 'comptabilite',
        'submenu' => [
            ['label' => 'Saisie d\'écritures', 'url' => BASE_URL . '/pages/comptabilite/ecritures/saisie.php', 'paths' => ['/saisie.php']],
            ['label' => 'Journal', 'url' => BASE_URL . '/pages/comptabilite/ecritures/', 'paths' => ['/ecritures/']],
            ['label' => 'Balance', 'url' => BASE_URL . '/pages/comptabilite/rapports/balance.php', 'paths' => ['/rapports/balance']],
        ]
    ],
    [
        'id' => 'facturation',
        'label' => 'Facturation',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
        'paths' => ['/facturation/'],
        'feature' => 'facturation',
        'submenu' => [
            ['label' => 'Nouvelle facture', 'url' => BASE_URL . '/pages/facturation/factures/nouvelle.php', 'paths' => ['/nouvelle.php']],
            ['label' => 'Liste des factures', 'url' => BASE_URL . '/pages/facturation/factures/', 'paths' => ['/factures/']],
        ]
    ],
    [
        'id' => 'tresorerie',
        'label' => 'Trésorerie',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
        'paths' => ['/tresorerie/'],
        'feature' => 'tresorerie',
        'submenu' => [
            ['label' => 'Vue d\'ensemble', 'url' => BASE_URL . '/pages/tresorerie/', 'paths' => ['/tresorerie/index']],
            ['label' => 'Nouvelle opération', 'url' => BASE_URL . '/pages/tresorerie/operation.php', 'paths' => ['/operation.php']],
            ['label' => 'Import relevés', 'url' => BASE_URL . '/pages/tresorerie/import.php', 'paths' => ['/import.php']],
            ['label' => 'Imputations', 'url' => BASE_URL . '/pages/tresorerie/imputations.php', 'paths' => ['/imputations.php']],
        ]
    ],
    [
        'id' => 'rapports',
        'label' => 'États financiers',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>',
        'paths' => ['/etats/'],
        'feature' => null,
        'submenu' => [
            ['label' => 'Bilan', 'url' => BASE_URL . '/pages/comptabilite/etats/bilan.php', 'paths' => ['/bilan.php']],
            ['label' => 'Compte de résultat', 'url' => BASE_URL . '/pages/comptabilite/etats/resultat.php', 'paths' => ['/resultat.php']],
        ]
    ],
];

// Menu secondaire (bas de sidebar)
$secondaryMenu = [
    [
        'id' => 'settings',
        'label' => 'Correspondance',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
        'url' => BASE_URL . '/pages/settings/correspondance.php',
        'paths' => ['/correspondance.php'],
        'admin' => true
    ],
    [
        'id' => 'subscription',
        'label' => 'Abonnement',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
        'url' => BASE_URL . '/pages/subscription/',
        'paths' => ['/subscription/'],
        'admin' => false
    ],
];
?>

<!-- Sidebar -->
<aside id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-gray-900 transform transition-transform duration-300 ease-in-out lg:translate-x-0 -translate-x-full">
    <!-- Logo -->
    <div class="flex items-center justify-between h-16 px-4 bg-gray-800">
        <a href="<?= BASE_URL ?>/pages/dashboard/" class="flex items-center space-x-2">
            <svg class="h-8 w-8 text-ohada-green" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
            </svg>
            <span class="text-white font-bold text-lg">ComptaSaaS</span>
        </a>
        <button id="closeSidebar" class="lg:hidden text-gray-400 hover:text-white">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <!-- Entreprise actuelle -->
    <div class="px-4 py-3 border-b border-gray-700">
        <p class="text-xs text-gray-500 uppercase tracking-wider">Entreprise</p>
        <p class="text-sm text-white font-medium truncate"><?= htmlspecialchars($tenant['raison_sociale'] ?? 'Mon entreprise') ?></p>
    </div>

    <!-- Menu principal -->
    <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto max-h-[calc(100vh-280px)]">
        <?php foreach ($menuItems as $item): ?>
            <?php
            // Vérifier si la fonctionnalité est disponible
            if ($item['feature'] && !$auth->hasFeature($item['feature'])) continue;

            $isActive = isMenuActive($item['paths']);
            $hasSubmenu = !empty($item['submenu']);
            ?>

            <?php if ($hasSubmenu): ?>
                <!-- Menu avec sous-menu -->
                <div x-data="{ open: <?= $isActive ? 'true' : 'false' ?> }" class="space-y-1">
                    <button @click="open = !open"
                            class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium rounded-lg transition-colors
                                   <?= $isActive ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>">
                        <span class="flex items-center">
                            <svg class="mr-3 h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <?= $item['icon'] ?>
                            </svg>
                            <?= $item['label'] ?>
                        </span>
                        <svg class="w-4 h-4 transition-transform" :class="{ 'rotate-90': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </button>

                    <div x-show="open" x-collapse class="ml-8 space-y-1">
                        <?php foreach ($item['submenu'] as $subitem): ?>
                            <?php $subActive = isMenuActive($subitem['paths']); ?>
                            <a href="<?= $subitem['url'] ?>"
                               class="block px-3 py-2 text-sm rounded-lg transition-colors
                                      <?= $subActive ? 'bg-ohada-green text-white' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                                <?= $subitem['label'] ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <!-- Menu simple -->
                <a href="<?= $item['url'] ?>"
                   class="flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors
                          <?= $isActive ? 'bg-ohada-green text-white' : 'text-gray-300 hover:bg-gray-800 hover:text-white' ?>">
                    <svg class="mr-3 h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <?= $item['icon'] ?>
                    </svg>
                    <?= $item['label'] ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <!-- Séparateur -->
    <div class="border-t border-gray-700 mx-4"></div>

    <!-- Menu secondaire -->
    <nav class="px-2 py-4 space-y-1">
        <?php foreach ($secondaryMenu as $item): ?>
            <?php
            if (isset($item['admin']) && $item['admin'] && !$auth->isAdmin() && !$auth->isOwner()) continue;
            $isActive = isMenuActive($item['paths']);
            ?>
            <a href="<?= $item['url'] ?>"
               class="flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors
                      <?= $isActive ? 'bg-gray-800 text-white' : 'text-gray-400 hover:bg-gray-800 hover:text-white' ?>">
                <svg class="mr-3 h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <?= $item['icon'] ?>
                </svg>
                <?= $item['label'] ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Profil utilisateur -->
    <div class="absolute bottom-0 left-0 right-0 p-4 bg-gray-800 border-t border-gray-700">
        <div class="flex items-center" x-data="{ open: false }">
            <div class="w-10 h-10 bg-ohada-green rounded-full flex items-center justify-center flex-shrink-0">
                <span class="text-white font-medium">
                    <?= strtoupper(substr($currentUser['prenom'] ?? $currentUser['nom'] ?? 'U', 0, 1)) ?>
                </span>
            </div>
            <div class="ml-3 flex-1 min-w-0">
                <p class="text-sm font-medium text-white truncate">
                    <?= htmlspecialchars(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')) ?>
                </p>
                <p class="text-xs text-gray-400 truncate"><?= htmlspecialchars($currentUser['email'] ?? '') ?></p>
            </div>
            <div class="relative">
                <button @click="open = !open" class="text-gray-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
                    </svg>
                </button>
                <div x-show="open" @click.away="open = false"
                     class="absolute bottom-full right-0 mb-2 w-48 bg-gray-700 rounded-lg shadow-lg py-1 z-50">
                    <a href="<?= BASE_URL ?>/pages/subscription/" class="block px-4 py-2 text-sm text-gray-200 hover:bg-gray-600">
                        Mon abonnement
                    </a>
                    <a href="<?= BASE_URL ?>/pages/auth/logout.php" class="block px-4 py-2 text-sm text-red-400 hover:bg-gray-600">
                        Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </div>
</aside>

<!-- Overlay mobile -->
<div id="sidebarOverlay" class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('openSidebar');
    const closeBtn = document.getElementById('closeSidebar');

    function openSidebar() {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    }

    function closeSidebar() {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);
});
</script>
