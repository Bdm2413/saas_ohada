<?php
/**
 * ComptaSaaS OHADA - Modèle User (Utilisateur)
 */

namespace ComptaSaaS\Modules\Auth;

use ComptaSaaS\Core\Model;

class User extends Model
{
    protected string $table = 'users';

    protected array $fillable = [
        'tenant_id',
        'email',
        'password_hash',
        'nom',
        'prenom',
        'telephone',
        'avatar_url',
        'role_id',
        'is_owner',
        'is_active',
        'preferences'
    ];

    protected array $hidden = ['password_hash', 'remember_token', 'password_reset_token'];

    /**
     * Trouver par email
     */
    public function findByEmail(string $email, ?int $tenantId = null): ?array
    {
        $sql = "SELECT * FROM users WHERE email = ? AND deleted_at IS NULL";
        $params = [strtolower(trim($email))];

        if ($tenantId !== null) {
            $sql .= " AND tenant_id = ?";
            $params[] = $tenantId;
        }

        return $this->db->fetchOne($sql, $params);
    }

    /**
     * Trouver avec le rôle
     */
    public function findWithRole(int $id): ?array
    {
        return $this->db->fetchOne(
            "SELECT u.*, r.code as role_code, r.name as role_name, r.permissions as role_permissions
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             WHERE u.id = ? AND u.deleted_at IS NULL",
            [$id]
        );
    }

    /**
     * Obtenir les utilisateurs d'un tenant
     */
    public function getByTenant(int $tenantId): array
    {
        return $this->db->fetchAll(
            "SELECT u.*, r.code as role_code, r.name as role_name
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             WHERE u.tenant_id = ? AND u.deleted_at IS NULL
             ORDER BY u.is_owner DESC, u.nom ASC",
            [$tenantId]
        );
    }

    /**
     * Créer un utilisateur
     */
    public function createUser(array $data): ?int
    {
        // Hasher le mot de passe
        if (isset($data['password'])) {
            $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
            unset($data['password']);
        }

        // Email en minuscule
        if (isset($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        return $this->create($data);
    }

    /**
     * Mettre à jour le mot de passe
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        return $this->update($userId, [
            'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT)
        ]);
    }

    /**
     * Vérifier le mot de passe
     */
    public function verifyPassword(int $userId, string $password): bool
    {
        $user = $this->find($userId);
        if (!$user) return false;

        return password_verify($password, $user['password_hash']);
    }

    /**
     * Désactiver un utilisateur
     */
    public function deactivate(int $userId): bool
    {
        return $this->update($userId, ['is_active' => false]);
    }

    /**
     * Activer un utilisateur
     */
    public function activate(int $userId): bool
    {
        return $this->update($userId, ['is_active' => true]);
    }

    /**
     * Changer le rôle
     */
    public function changeRole(int $userId, int $roleId): bool
    {
        return $this->update($userId, ['role_id' => $roleId]);
    }

    /**
     * Mettre à jour les préférences
     */
    public function updatePreferences(int $userId, array $preferences): bool
    {
        return $this->update($userId, ['preferences' => json_encode($preferences)]);
    }

    /**
     * Obtenir les préférences
     */
    public function getPreferences(int $userId): array
    {
        $user = $this->find($userId);
        if (!$user || empty($user['preferences'])) {
            return [];
        }
        return json_decode($user['preferences'], true) ?? [];
    }

    /**
     * Rechercher des utilisateurs
     */
    public function search(int $tenantId, string $query): array
    {
        $searchTerm = '%' . strtolower($query) . '%';

        return $this->db->fetchAll(
            "SELECT u.*, r.name as role_name
             FROM users u
             LEFT JOIN roles r ON u.role_id = r.id
             WHERE u.tenant_id = ?
             AND u.deleted_at IS NULL
             AND (LOWER(u.nom) LIKE ? OR LOWER(u.prenom) LIKE ? OR LOWER(u.email) LIKE ?)
             ORDER BY u.nom ASC",
            [$tenantId, $searchTerm, $searchTerm, $searchTerm]
        );
    }
}
