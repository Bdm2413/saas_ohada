<?php
/**
 * ComptaSaaS OHADA - Configuration Principale
 *
 * SaaS de comptabilité conforme au SYSCOHADA Révisé
 *
 * @author ComptaSaaS OHADA
 * @version 1.0.0
 */

// Empêcher l'accès direct
if (!defined('SAAS_OHADA')) {
    define('SAAS_OHADA', true);
}

// Mode développement
define('DEBUG_MODE', true);

// Configuration des erreurs
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Chemins de base
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('SRC_PATH', ROOT_PATH . '/src');
define('PAGES_PATH', ROOT_PATH . '/pages');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('UPLOAD_PATH', STORAGE_PATH . '/uploads');
define('LOGS_PATH', STORAGE_PATH . '/logs');

// URL de base
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . '://' . $host . '/saas_ohada');
define('ASSETS_URL', BASE_URL . '/public/assets');

// Configuration de l'application
define('APP_NAME', 'ComptaSaaS OHADA');
define('APP_VERSION', '1.0.0');
define('APP_DESCRIPTION', 'Solution SaaS de comptabilité conforme au SYSCOHADA Révisé');

// Configuration de session
define('SESSION_NAME', 'comptasaas_session');
define('SESSION_LIFETIME', 7200); // 2 heures

// Configuration JWT
define('JWT_SECRET', 'votre_cle_secrete_a_changer_en_production'); // À changer !
define('JWT_EXPIRY', 86400); // 24 heures

// Configuration des uploads
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024); // 10 MB
define('ALLOWED_EXTENSIONS', ['pdf', 'xlsx', 'xls', 'csv', 'png', 'jpg', 'jpeg']);

// Devises supportées
define('DEFAULT_CURRENCY', 'XOF');
define('SUPPORTED_CURRENCIES', ['XOF', 'XAF', 'EUR', 'USD', 'GBP']);

// Plans d'abonnement
define('SUBSCRIPTION_PLANS', [
    'starter' => [
        'name' => 'Starter',
        'price_monthly' => 15000,
        'price_yearly' => 150000,
        'max_users' => 1,
        'max_companies' => 1,
        'features' => ['comptabilite', 'rapports_base', 'export_pdf']
    ],
    'pro' => [
        'name' => 'Pro',
        'price_monthly' => 35000,
        'price_yearly' => 350000,
        'max_users' => 5,
        'max_companies' => 3,
        'features' => ['comptabilite', 'facturation', 'tresorerie', 'rapports_complets', 'export_excel', 'multi_banques']
    ],
    'enterprise' => [
        'name' => 'Enterprise',
        'price_monthly' => 75000,
        'price_yearly' => 750000,
        'max_users' => -1, // Illimité
        'max_companies' => -1,
        'features' => ['comptabilite', 'facturation', 'tresorerie', 'rh_paie', 'api_access', 'support_prioritaire', 'multi_devises']
    ]
]);

// Autoloader simple
spl_autoload_register(function ($class) {
    // Convertir namespace en chemin de fichier
    $prefix = 'ComptaSaaS\\';
    $base_dir = SRC_PATH . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

// Timezone
date_default_timezone_set('Africa/Douala');

// Locale pour les formats français
setlocale(LC_ALL, 'fr_FR.UTF-8', 'fr_FR', 'French');
