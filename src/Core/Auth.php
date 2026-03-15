<?php
/**
 * ComptaSaaS OHADA - Système d'Authentification
 */

namespace ComptaSaaS\Core;

class Auth
{
    private static ?Auth $instance = null;
    private ?array $user = null;
    private ?array $tenant = null;
    private Database $db;

    private function __construct()
    {
        $this->db = Database::getInstance();
        $this->loadUserFromSession();
    }

    public static function getInstance(): Auth
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Charger l'utilisateur depuis la session
     */
    private function loadUserFromSession(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->user = $this->db->fetchOne(
                "SELECT u.*, r.code as role_code, r.permissions as role_permissions
                 FROM users u
                 LEFT JOIN roles r ON u.role_id = r.id
                 WHERE u.id = ? AND u.is_active = TRUE AND u.deleted_at IS NULL",
                [$_SESSION['user_id']]
            );

            if ($this->user && $this->user['tenant_id']) {
                $this->tenant = $this->db->fetchOne(
                    "SELECT t.*, sp.code as plan_code, sp.features as plan_features,
                            sp.max_users, sp.max_companies, sp.price_monthly, sp.price_yearly
                     FROM tenants t
                     LEFT JOIN subscription_plans sp ON t.subscription_plan_id = sp.id
                     WHERE t.id = ? AND t.is_active = TRUE",
                    [$this->user['tenant_id']]
                );

                // Configurer le schéma du tenant
                if ($this->tenant) {
                    $this->db->setTenant($this->tenant['id']);
                }
            }
        }
    }

    /**
     * Tentative de connexion
     */
    public function attempt(string $email, string $password, bool $remember = false): array
    {
        // Chercher l'utilisateur
        $user = $this->db->fetchOne(
            "SELECT u.*, t.subscription_status, t.is_active as tenant_active
             FROM users u
             LEFT JOIN tenants t ON u.tenant_id = t.id
             WHERE u.email = ? AND u.deleted_at IS NULL",
            [strtolower(trim($email))]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
        }

        // Vérifier si le compte est verrouillé
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $minutes = ceil((strtotime($user['locked_until']) - time()) / 60);
            return ['success' => false, 'message' => "Compte verrouillé. Réessayez dans {$minutes} minutes."];
        }

        // Vérifier le mot de passe
        if (!password_verify($password, $user['password_hash'])) {
            $this->incrementFailedAttempts($user['id']);
            return ['success' => false, 'message' => 'Email ou mot de passe incorrect'];
        }

        // Vérifier si le compte est actif
        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Ce compte a été désactivé'];
        }

        // Vérifier si le tenant est actif
        if ($user['tenant_id'] && !$user['tenant_active']) {
            return ['success' => false, 'message' => 'L\'entreprise associée a été désactivée'];
        }

        // Vérifier l'abonnement
        if ($user['tenant_id'] && $user['subscription_status'] === 'suspended') {
            return ['success' => false, 'message' => 'L\'abonnement de votre entreprise est suspendu'];
        }

        // Connexion réussie
        $this->loginUser($user, $remember);

        return ['success' => true, 'message' => 'Connexion réussie', 'user' => $this->getSafeUser()];
    }

    /**
     * Connecter l'utilisateur
     */
    private function loginUser(array $user, bool $remember = false): void
    {
        // Mettre à jour les infos de connexion
        $this->db->update('users', [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'failed_login_attempts' => 0,
            'locked_until' => null
        ], 'id = ?', [$user['id']]);

        // Régénérer l'ID de session
        session_regenerate_id(true);

        // Stocker en session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['login_time'] = time();

        // Token remember me
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $this->db->update('users', ['remember_token' => $token], 'id = ?', [$user['id']]);
            setcookie('remember_token', $token, time() + (30 * 24 * 3600), '/', '', true, true);
        }

        // Recharger l'utilisateur avec les relations
        $this->loadUserFromSession();

        // Logger l'activité
        $this->logActivity('login', 'users', $user['id'], 'Connexion réussie');
    }

    /**
     * Incrémenter les tentatives échouées
     */
    private function incrementFailedAttempts(int $userId): void
    {
        $user = $this->db->fetchOne("SELECT failed_login_attempts FROM users WHERE id = ?", [$userId]);
        $attempts = ($user['failed_login_attempts'] ?? 0) + 1;

        $data = ['failed_login_attempts' => $attempts];

        // Verrouiller après 5 tentatives
        if ($attempts >= 5) {
            $data['locked_until'] = date('Y-m-d H:i:s', strtotime('+15 minutes'));
        }

        $this->db->update('users', $data, 'id = ?', [$userId]);
    }

    /**
     * Déconnexion
     */
    public function logout(): void
    {
        if ($this->user) {
            $this->logActivity('logout', 'users', $this->user['id'], 'Déconnexion');

            // Supprimer le token remember
            $this->db->update('users', ['remember_token' => null], 'id = ?', [$this->user['id']]);
        }

        // Détruire la session
        $_SESSION = [];
        if (isset($_COOKIE[session_name()])) {
            setcookie(session_name(), '', time() - 3600, '/');
        }
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        session_destroy();

        $this->user = null;
        $this->tenant = null;
    }

    /**
     * Vérifier si connecté
     */
    public function check(): bool
    {
        return $this->user !== null;
    }

    /**
     * Obtenir l'utilisateur courant
     */
    public function user(): ?array
    {
        return $this->user;
    }

    /**
     * Obtenir l'utilisateur sans données sensibles
     */
    public function getSafeUser(): ?array
    {
        if (!$this->user) return null;

        $safe = $this->user;
        unset($safe['password_hash'], $safe['remember_token'], $safe['password_reset_token']);
        return $safe;
    }

    /**
     * Obtenir le tenant courant
     */
    public function tenant(): ?array
    {
        return $this->tenant;
    }

    /**
     * Obtenir l'ID du tenant
     */
    public function tenantId(): ?int
    {
        return $this->tenant['id'] ?? null;
    }

    /**
     * Vérifier une permission
     */
    public function can(string $permission): bool
    {
        if (!$this->user) return false;

        $permissions = json_decode($this->user['role_permissions'] ?? '[]', true);

        // Super admin a tous les droits
        if (in_array('*', $permissions)) return true;

        return in_array($permission, $permissions);
    }

    /**
     * Vérifier si c'est le propriétaire du tenant
     */
    public function isOwner(): bool
    {
        return $this->user && $this->user['is_owner'];
    }

    /**
     * Vérifier si admin
     */
    public function isAdmin(): bool
    {
        return $this->user && in_array($this->user['role_code'], ['super_admin', 'admin']);
    }

    /**
     * Vérifier si le tenant a une fonctionnalité
     */
    public function hasFeature(string $feature): bool
    {
        if (!$this->tenant) return false;

        $features = json_decode($this->tenant['plan_features'] ?? '[]', true);
        return in_array($feature, $features);
    }

    /**
     * Créer un nouveau compte utilisateur
     */
    public function register(array $data): array
    {
        // Validation
        if (empty($data['email']) || empty($data['password']) || empty($data['nom'])) {
            return ['success' => false, 'message' => 'Tous les champs obligatoires doivent être remplis'];
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Email invalide'];
        }

        if (strlen($data['password']) < 8) {
            return ['success' => false, 'message' => 'Le mot de passe doit faire au moins 8 caractères'];
        }

        // Vérifier si l'email existe
        $exists = $this->db->fetchOne("SELECT id FROM users WHERE email = ?", [strtolower($data['email'])]);
        if ($exists) {
            return ['success' => false, 'message' => 'Cet email est déjà utilisé'];
        }

        try {
            $this->db->beginTransaction();

            // Créer le tenant (entreprise)
            $tenantId = $this->db->insert('tenants', [
                'raison_sociale' => $data['entreprise'] ?? $data['nom'],
                'email' => strtolower($data['email']),
                'pays' => $data['pays'] ?? 'Cameroun',
                'subscription_status' => 'trial',
                'trial_ends_at' => date('Y-m-d H:i:s', strtotime('+14 days')),
                'subscription_plan_id' => 1, // Plan Starter par défaut
                'schema_name' => 'tenant_' . time()
            ]);

            // Créer le schéma dédié
            $this->db->createTenantSchema($tenantId);

            // Créer l'utilisateur
            $userId = $this->db->insert('users', [
                'tenant_id' => $tenantId,
                'email' => strtolower($data['email']),
                'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
                'nom' => $data['nom'],
                'prenom' => $data['prenom'] ?? null,
                'telephone' => $data['telephone'] ?? null,
                'role_id' => 2, // Admin
                'is_owner' => true
            ]);

            $this->db->commit();

            // Logger
            $this->db->insert('activity_logs', [
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'action' => 'register',
                'entity_type' => 'users',
                'entity_id' => $userId,
                'description' => 'Création de compte',
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null
            ]);

            return [
                'success' => true,
                'message' => 'Compte créé avec succès. Vous pouvez maintenant vous connecter.',
                'user_id' => $userId,
                'tenant_id' => $tenantId
            ];

        } catch (\Exception $e) {
            $this->db->rollback();
            error_log("Erreur inscription: " . $e->getMessage());
            return ['success' => false, 'message' => 'Une erreur est survenue lors de la création du compte'];
        }
    }

    /**
     * Demande de réinitialisation de mot de passe
     */
    public function requestPasswordReset(string $email): array
    {
        $user = $this->db->fetchOne("SELECT id, nom FROM users WHERE email = ? AND deleted_at IS NULL", [strtolower($email)]);

        if (!$user) {
            // Ne pas révéler si l'email existe
            return ['success' => true, 'message' => 'Si cet email existe, vous recevrez un lien de réinitialisation.'];
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

        $this->db->update('users', [
            'password_reset_token' => $token,
            'password_reset_expires' => $expires
        ], 'id = ?', [$user['id']]);

        // TODO: Envoyer l'email avec le lien
        // $resetLink = BASE_URL . '/pages/auth/reset-password.php?token=' . $token;

        return ['success' => true, 'message' => 'Si cet email existe, vous recevrez un lien de réinitialisation.'];
    }

    /**
     * Réinitialiser le mot de passe
     */
    public function resetPassword(string $token, string $newPassword): array
    {
        if (strlen($newPassword) < 8) {
            return ['success' => false, 'message' => 'Le mot de passe doit faire au moins 8 caractères'];
        }

        $user = $this->db->fetchOne(
            "SELECT id FROM users WHERE password_reset_token = ? AND password_reset_expires > NOW()",
            [$token]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Lien invalide ou expiré'];
        }

        $this->db->update('users', [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'password_reset_token' => null,
            'password_reset_expires' => null
        ], 'id = ?', [$user['id']]);

        return ['success' => true, 'message' => 'Mot de passe modifié avec succès'];
    }

    /**
     * Logger une activité
     */
    private function logActivity(string $action, string $entityType, ?int $entityId, string $description): void
    {
        try {
            $this->db->insert('activity_logs', [
                'tenant_id' => $this->tenant['id'] ?? null,
                'user_id' => $this->user['id'] ?? null,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'description' => $description,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
            ]);
        } catch (\Exception $e) {
            error_log("Erreur log activité: " . $e->getMessage());
        }
    }

    /**
     * Générer un token CSRF
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Vérifier un token CSRF
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        return $token && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}
