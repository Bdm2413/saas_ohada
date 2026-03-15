<?php
/**
 * ComptaSaaS OHADA - Script d'installation
 *
 * Ce script crée la base de données et initialise les données
 * Supprimer ce fichier après l'installation !
 */

// Configuration de base
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configuration MySQL (identique à config/database.php)
$config = [
    'host' => 'localhost',
    'port' => 3306,
    'database' => 'comptasaas_ohada',
    'username' => 'root',
    'password' => '', // WAMP par défaut
    'charset' => 'utf8mb4'
];

// Chemins des fichiers SQL
$basePath = __DIR__;
$schemaFile = $basePath . '/database/schema_mysql.sql';
$seedCorrespondance = $basePath . '/database/seeds/table_correspondance_mysql.sql';
$seedPlanComptable = $basePath . '/database/seeds/plan_comptable_mysql.sql';

// Classe d'installation
class Installer
{
    private ?PDO $pdo = null;
    private array $config;
    private array $logs = [];
    private int $errors = 0;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function log(string $message, string $type = 'info'): void
    {
        $this->logs[] = ['type' => $type, 'message' => $message, 'time' => date('H:i:s')];
        if ($type === 'error') {
            $this->errors++;
        }
    }

    public function getLogs(): array
    {
        return $this->logs;
    }

    public function hasErrors(): bool
    {
        return $this->errors > 0;
    }

    /**
     * Étape 1: Connexion au serveur MySQL (sans base de données)
     */
    public function connectServer(): bool
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;charset=%s',
                $this->config['host'],
                $this->config['port'],
                $this->config['charset']
            );

            $this->pdo = new PDO($dsn, $this->config['username'], $this->config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true
            ]);

            $this->log("Connexion au serveur MySQL réussie", 'success');
            return true;

        } catch (PDOException $e) {
            $this->log("Erreur de connexion: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Étape 2: Créer la base de données
     */
    public function createDatabase(bool $reset = false): bool
    {
        try {
            $dbName = $this->config['database'];

            // Vérifier si la base existe déjà
            $stmt = $this->pdo->query("SHOW DATABASES LIKE '{$dbName}'");
            $exists = $stmt->fetch();
            $stmt->closeCursor();

            if ($exists && $reset) {
                $this->pdo->exec("DROP DATABASE `{$dbName}`");
                $this->log("Base de données '{$dbName}' supprimée", 'warning');
                $exists = false;
            }

            if ($exists) {
                $this->log("La base de données '{$dbName}' existe déjà", 'warning');
            } else {
                $this->pdo->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $this->log("Base de données '{$dbName}' créée avec succès", 'success');
            }

            // Se connecter à la base
            $this->pdo->exec("USE `{$dbName}`");
            $this->log("Connexion à la base '{$dbName}' établie", 'success');

            return true;

        } catch (PDOException $e) {
            $this->log("Erreur création base: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Étape 3: Exécuter le schéma
     */
    public function executeSchema(string $schemaFile): bool
    {
        if (!file_exists($schemaFile)) {
            $this->log("Fichier schéma non trouvé: {$schemaFile}", 'error');
            return false;
        }

        try {
            $sql = file_get_contents($schemaFile);

            // Exécuter les commandes SQL une par une
            $statements = $this->splitSQL($sql);
            $executed = 0;

            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (empty($statement)) continue;

                try {
                    $this->pdo->exec($statement);
                    $executed++;
                } catch (PDOException $e) {
                    // Ignorer les erreurs "table already exists"
                    if (strpos($e->getMessage(), '1050') === false) {
                        $this->log("Avertissement SQL: " . substr($e->getMessage(), 0, 100), 'warning');
                    }
                }
            }

            $this->log("Schéma exécuté: {$executed} instructions traitées", 'success');
            return true;

        } catch (Exception $e) {
            $this->log("Erreur schéma: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Étape 4: Exécuter les seeds
     */
    public function executeSeed(string $seedFile, string $name): bool
    {
        if (!file_exists($seedFile)) {
            $this->log("Fichier seed non trouvé: {$seedFile}", 'error');
            return false;
        }

        try {
            $sql = file_get_contents($seedFile);
            $statements = $this->splitSQL($sql);
            $executed = 0;

            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (empty($statement)) continue;

                try {
                    $stmt = $this->pdo->prepare($statement);
                    $stmt->execute();
                    $stmt->closeCursor();
                    $executed++;
                } catch (PDOException $e) {
                    // Ignorer les doublons (UNIQUE constraint)
                    if (strpos($e->getMessage(), '1062') === false) {
                        // Tronquer le message pour la lisibilité
                        $msg = substr($e->getMessage(), 0, 80);
                        $this->log("Seed warning: {$msg}", 'warning');
                    }
                }
            }

            $this->log("Seed '{$name}' exécuté: {$executed} enregistrements", 'success');
            return true;

        } catch (Exception $e) {
            $this->log("Erreur seed '{$name}': " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Étape 5: Créer l'utilisateur admin et le tenant de démo
     */
    public function createDemoData(): bool
    {
        try {
            // Vérifier si des données existent déjà
            $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM subscription_plans");
            $result = $stmt->fetch();
            $stmt->closeCursor();

            if ($result['cnt'] == 0) {
                // Insérer les plans d'abonnement
                $plans = [
                    ['starter', 'Starter', 15000, 150000, 1, 1, '["comptabilite","rapports_base","export_pdf"]'],
                    ['pro', 'Pro', 35000, 350000, 5, 3, '["comptabilite","facturation","tresorerie","rapports_complets","export_excel"]'],
                    ['enterprise', 'Enterprise', 75000, 750000, -1, -1, '["comptabilite","facturation","tresorerie","rh_paie","api_access","multi_devises"]']
                ];

                $stmt = $this->pdo->prepare(
                    "INSERT INTO subscription_plans (code, name, price_monthly, price_yearly, max_users, max_companies, features)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                foreach ($plans as $plan) {
                    $stmt->execute($plan);
                }
                $this->log("Plans d'abonnement créés", 'success');
            }

            // Créer un tenant de démonstration
            $stmt = $this->pdo->query("SELECT id FROM tenants WHERE raison_sociale = 'Entreprise Démo'");
            $tenant = $stmt->fetch();
            $stmt->closeCursor();

            if (!$tenant) {
                $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                    mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                );
                $stmt = $this->pdo->prepare(
                    "INSERT INTO tenants (uuid, raison_sociale, email, telephone, pays, devise, subscription_plan_id, subscription_status, trial_ends_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $uuid,
                    'Entreprise Démo',
                    'demo@comptasaas.com',
                    '+225 00 00 00 00',
                    'Côte d\'Ivoire',
                    'XOF',
                    2, // Plan Pro
                    'active',
                    date('Y-m-d H:i:s', strtotime('+30 days'))
                ]);
                $tenantId = $this->pdo->lastInsertId();
                $this->log("Tenant de démonstration créé (ID: {$tenantId})", 'success');
            } else {
                $tenantId = $tenant['id'];
                $this->log("Tenant de démonstration existe déjà", 'warning');
            }

            // Créer l'utilisateur admin
            $stmt = $this->pdo->query("SELECT id FROM users WHERE email = 'admin@comptasaas.com'");
            $user = $stmt->fetch();
            $stmt->closeCursor();

            if (!$user) {
                $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
                $userUuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                    mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
                    mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
                );
                $stmt = $this->pdo->prepare(
                    "INSERT INTO users (uuid, tenant_id, email, password_hash, first_name, last_name, nom, prenom, role, role_id, is_owner, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $userUuid,
                    $tenantId,
                    'admin@comptasaas.com',
                    $passwordHash,
                    'Admin',         // first_name
                    'ComptaSaaS',    // last_name
                    'ComptaSaaS',    // nom (pour compatibilité avec Auth.php)
                    'Admin',         // prenom
                    'admin',
                    2, // Role Admin
                    1, // is_owner
                    1  // is_active
                ]);
                $this->log("Utilisateur admin créé (admin@comptasaas.com / admin123)", 'success');
            } else {
                $this->log("Utilisateur admin existe déjà", 'warning');
            }

            // Créer un exercice comptable pour le tenant
            $stmt = $this->pdo->query("SELECT id FROM exercices WHERE tenant_id = {$tenantId}");
            $exercice = $stmt->fetch();
            $stmt->closeCursor();

            if (!$exercice) {
                $year = date('Y');
                $stmt = $this->pdo->prepare(
                    "INSERT INTO exercices (tenant_id, code, libelle, date_debut, date_fin, is_cloture, is_actif, statut, is_current)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([
                    $tenantId,
                    $year,
                    "Exercice {$year}",
                    "{$year}-01-01",
                    "{$year}-12-31",
                    0,
                    1,
                    'Ouvert',
                    1
                ]);
                $this->log("Exercice comptable {$year} créé", 'success');
            }

            // Créer les journaux comptables de base
            $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM code_journal WHERE tenant_id = {$tenantId}");
            $result = $stmt->fetch();
            $stmt->closeCursor();

            if ($result['cnt'] == 0) {
                $journaux = [
                    ['AC', 'Journal des Achats', 'achat'],
                    ['VE', 'Journal des Ventes', 'vente'],
                    ['BQ', 'Journal de Banque', 'banque'],
                    ['CA', 'Journal de Caisse', 'caisse'],
                    ['OD', 'Journal des Opérations Diverses', 'od'],
                    ['AN', 'Journal des À-Nouveaux', 'situation'],
                    ['MOM', 'Journal Mobile Money', 'banque']
                ];

                $stmt = $this->pdo->prepare(
                    "INSERT INTO code_journal (tenant_id, code, libelle, type) VALUES (?, ?, ?, ?)"
                );

                foreach ($journaux as $journal) {
                    $stmt->execute([$tenantId, $journal[0], $journal[1], $journal[2]]);
                }
                $this->log("Journaux comptables créés", 'success');
            }

            // Créer les comptes de trésorerie par défaut
            $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM comptes_bancaires WHERE tenant_id = {$tenantId}");
            $result = $stmt->fetch();
            $stmt->closeCursor();

            if ($result['cnt'] == 0) {
                $comptes = [
                    ['Caisse principale', 'Caisse', '571000', 0],
                    ['Banque principale', 'Banque', '521000', 0],
                    ['Orange Money', 'MobileMoney', '582000', 0],
                    ['MTN Mobile Money', 'MobileMoney', '583000', 0],
                    ['Wave', 'MobileMoney', '584000', 0]
                ];

                $stmt = $this->pdo->prepare(
                    "INSERT INTO comptes_bancaires (tenant_id, nom, type, compte_comptable, solde_initial) VALUES (?, ?, ?, ?, ?)"
                );

                foreach ($comptes as $compte) {
                    $stmt->execute([$tenantId, $compte[0], $compte[1], $compte[2], $compte[3]]);
                }
                $this->log("Comptes de trésorerie créés", 'success');
            }

            return true;

        } catch (PDOException $e) {
            $this->log("Erreur données démo: " . $e->getMessage(), 'error');
            return false;
        }
    }

    /**
     * Découper le SQL en instructions individuelles
     */
    private function splitSQL(string $sql): array
    {
        // Supprimer les commentaires
        $sql = preg_replace('/--.*$/m', '', $sql);
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

        // Découper par point-virgule
        $statements = [];
        $current = '';
        $inString = false;
        $stringChar = '';

        for ($i = 0; $i < strlen($sql); $i++) {
            $char = $sql[$i];

            if ($inString) {
                $current .= $char;
                if ($char === $stringChar && ($i == 0 || $sql[$i-1] !== '\\')) {
                    $inString = false;
                }
            } else {
                if ($char === "'" || $char === '"') {
                    $inString = true;
                    $stringChar = $char;
                    $current .= $char;
                } elseif ($char === ';') {
                    $statements[] = $current;
                    $current = '';
                } else {
                    $current .= $char;
                }
            }
        }

        if (trim($current)) {
            $statements[] = $current;
        }

        return $statements;
    }

    /**
     * Vérifier les statistiques de la base
     */
    public function getStats(): array
    {
        $stats = [];

        try {
            $tables = ['subscription_plans', 'tenants', 'users', 'table_correspondance', 'plan_comptable', 'code_journal', 'exercices'];

            foreach ($tables as $table) {
                try {
                    $stmt = $this->pdo->query("SELECT COUNT(*) as cnt FROM {$table}");
                    $result = $stmt->fetch();
                    $stmt->closeCursor();
                    $stats[$table] = $result['cnt'];
                } catch (PDOException $e) {
                    $stats[$table] = 'N/A';
                }
            }
        } catch (Exception $e) {
            // Ignorer
        }

        return $stats;
    }
}

// Exécution
$installer = new Installer($config);
$step = $_GET['step'] ?? 'start';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    // Exécuter l'installation
    $reset = isset($_POST['reset']) && $_POST['reset'] === '1';
    $installer->connectServer();
    $installer->createDatabase($reset);
    $installer->executeSchema($schemaFile);
    $installer->executeSeed($seedCorrespondance, 'Table de correspondance');
    $installer->executeSeed($seedPlanComptable, 'Plan comptable');
    $installer->createDemoData();
    $stats = $installer->getStats();
    $logs = $installer->getLogs();
    $success = !$installer->hasErrors();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - ComptaSaaS OHADA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <!-- Header -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">ComptaSaaS OHADA</h1>
                <p class="text-gray-600 mt-2">Installation et configuration</p>
            </div>

            <?php if (isset($logs)): ?>
            <!-- Résultat de l'installation -->
            <div class="bg-white rounded-lg shadow-lg p-6 mb-6">
                <h2 class="text-xl font-semibold mb-4 <?= $success ? 'text-green-600' : 'text-red-600' ?>">
                    <?= $success ? '✓ Installation réussie !' : '⚠ Installation avec avertissements' ?>
                </h2>

                <!-- Journal d'installation -->
                <div class="bg-gray-900 rounded-lg p-4 mb-4 max-h-96 overflow-y-auto">
                    <div class="font-mono text-sm">
                        <?php foreach ($logs as $log): ?>
                        <div class="flex items-start gap-2 mb-1">
                            <span class="text-gray-500">[<?= $log['time'] ?>]</span>
                            <span class="<?php
                                echo match($log['type']) {
                                    'success' => 'text-green-400',
                                    'error' => 'text-red-400',
                                    'warning' => 'text-yellow-400',
                                    default => 'text-gray-300'
                                };
                            ?>"><?= htmlspecialchars($log['message']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Statistiques -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <?php foreach ($stats as $table => $count): ?>
                    <div class="bg-gray-50 rounded p-3 text-center">
                        <div class="text-2xl font-bold text-blue-600"><?= $count ?></div>
                        <div class="text-xs text-gray-500"><?= str_replace('_', ' ', $table) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Informations de connexion -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <h3 class="font-semibold text-blue-800 mb-2">Informations de connexion</h3>
                    <div class="text-sm text-blue-700">
                        <p><strong>Email:</strong> admin@comptasaas.com</p>
                        <p><strong>Mot de passe:</strong> admin123</p>
                    </div>
                </div>

                <!-- Avertissement sécurité -->
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                    <h3 class="font-semibold text-yellow-800 mb-2">⚠ Important</h3>
                    <ul class="text-sm text-yellow-700 list-disc list-inside">
                        <li>Supprimez ce fichier <code>install.php</code> après l'installation</li>
                        <li>Changez le mot de passe admin immédiatement</li>
                        <li>En production, modifiez la clé JWT dans config.php</li>
                    </ul>
                </div>

                <!-- Boutons -->
                <div class="flex gap-4">
                    <a href="pages/auth/login.php"
                       class="flex-1 bg-blue-600 text-white text-center py-3 rounded-lg hover:bg-blue-700 font-medium">
                        Accéder à l'application
                    </a>
                    <a href="index.php"
                       class="flex-1 bg-gray-600 text-white text-center py-3 rounded-lg hover:bg-gray-700 font-medium">
                        Page d'accueil
                    </a>
                </div>
            </div>

            <?php else: ?>
            <!-- Formulaire de démarrage -->
            <div class="bg-white rounded-lg shadow-lg p-6">
                <h2 class="text-xl font-semibold mb-4">Bienvenue dans l'assistant d'installation</h2>

                <p class="text-gray-600 mb-6">
                    Ce script va configurer la base de données MySQL et créer les tables nécessaires
                    pour ComptaSaaS OHADA.
                </p>

                <!-- Vérifications préalables -->
                <div class="mb-6">
                    <h3 class="font-medium mb-3">Vérifications préalables</h3>
                    <ul class="space-y-2">
                        <?php
                        $checks = [
                            ['Extension PDO MySQL', extension_loaded('pdo_mysql')],
                            ['PHP >= 8.0', version_compare(PHP_VERSION, '8.0.0', '>=')],
                            ['Fichier schema_mysql.sql', file_exists($schemaFile)],
                            ['Fichier table_correspondance_mysql.sql', file_exists($seedCorrespondance)],
                            ['Fichier plan_comptable_mysql.sql', file_exists($seedPlanComptable)]
                        ];

                        $allOk = true;
                        foreach ($checks as [$label, $ok]):
                            if (!$ok) $allOk = false;
                        ?>
                        <li class="flex items-center gap-2">
                            <span class="<?= $ok ? 'text-green-500' : 'text-red-500' ?>">
                                <?= $ok ? '✓' : '✗' ?>
                            </span>
                            <span class="<?= $ok ? 'text-gray-700' : 'text-red-600' ?>">
                                <?= $label ?>
                            </span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Configuration MySQL -->
                <div class="mb-6">
                    <h3 class="font-medium mb-3">Configuration MySQL</h3>
                    <div class="bg-gray-50 rounded p-4 font-mono text-sm">
                        <p>Host: <?= $config['host'] ?></p>
                        <p>Port: <?= $config['port'] ?></p>
                        <p>Database: <?= $config['database'] ?></p>
                        <p>User: <?= $config['username'] ?></p>
                    </div>
                </div>

                <!-- Ce qui sera installé -->
                <div class="mb-6">
                    <h3 class="font-medium mb-3">Ce qui sera installé</h3>
                    <ul class="text-sm text-gray-600 list-disc list-inside space-y-1">
                        <li>Base de données <code>comptasaas_ohada</code></li>
                        <li>Tables du schéma (tenants, users, comptabilité, facturation, etc.)</li>
                        <li>Table de correspondance SYSCOHADA (~100 entrées)</li>
                        <li>Plan comptable OHADA (~200+ comptes)</li>
                        <li>Données de démonstration (tenant + utilisateur admin)</li>
                    </ul>
                </div>

                <form method="POST">
                    <div class="mb-4">
                        <label class="flex items-center">
                            <input type="checkbox" name="reset" value="1" class="w-4 h-4 text-red-600 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-600">
                                Réinitialiser la base de données (supprime toutes les données existantes)
                            </span>
                        </label>
                    </div>
                    <button type="submit"
                            name="install"
                            value="1"
                            <?= !$allOk ? 'disabled' : '' ?>
                            class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 font-medium
                                   disabled:bg-gray-400 disabled:cursor-not-allowed">
                        <?= $allOk ? 'Lancer l\'installation' : 'Vérifications échouées' ?>
                    </button>
                </form>
            </div>
            <?php endif; ?>

            <!-- Footer -->
            <div class="text-center mt-6 text-sm text-gray-500">
                ComptaSaaS OHADA v1.0.0 - Comptabilité conforme au SYSCOHADA Révisé
            </div>
        </div>
    </div>
</body>
</html>
