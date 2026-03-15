<?php
/**
 * ComptaSaaS OHADA - Classe Model de base
 */

namespace ComptaSaaS\Core;

require_once dirname(__DIR__, 2) . '/config/database.php';

abstract class Model
{
    protected Database $db;
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected array $hidden = ['password_hash'];

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Récupérer tous les enregistrements
     */
    public function all(array $columns = ['*']): array
    {
        $cols = implode(', ', $columns);
        $sql = "SELECT {$cols} FROM {$this->table} ORDER BY {$this->primaryKey} DESC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Trouver par ID
     */
    public function find(int $id): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Trouver par UUID
     */
    public function findByUuid(string $uuid): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE uuid = ?";
        return $this->db->fetchOne($sql, [$uuid]);
    }

    /**
     * Trouver par critères
     */
    public function findWhere(array $criteria): ?array
    {
        $conditions = [];
        $params = [];

        foreach ($criteria as $column => $value) {
            $conditions[] = "{$column} = ?";
            $params[] = $value;
        }

        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $conditions);
        return $this->db->fetchOne($sql, $params);
    }

    /**
     * Récupérer plusieurs par critères
     */
    public function where(array $criteria, ?string $orderBy = null, ?int $limit = null): array
    {
        $conditions = [];
        $params = [];

        foreach ($criteria as $column => $value) {
            if (is_array($value)) {
                $placeholders = implode(', ', array_fill(0, count($value), '?'));
                $conditions[] = "{$column} IN ({$placeholders})";
                $params = array_merge($params, $value);
            } else {
                $conditions[] = "{$column} = ?";
                $params[] = $value;
            }
        }

        $sql = "SELECT * FROM {$this->table}";

        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        if ($orderBy) {
            $sql .= " ORDER BY {$orderBy}";
        }

        if ($limit) {
            $sql .= " LIMIT {$limit}";
        }

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Créer un enregistrement
     */
    public function create(array $data): int
    {
        // Filtrer les champs autorisés
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }

        return $this->db->insert($this->table, $data);
    }

    /**
     * Mettre à jour un enregistrement
     */
    public function update(int $id, array $data): bool
    {
        // Filtrer les champs autorisés
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }

        $affected = $this->db->update($this->table, $data, "{$this->primaryKey} = ?", [$id]);
        return $affected > 0;
    }

    /**
     * Supprimer un enregistrement
     */
    public function delete(int $id): bool
    {
        $affected = $this->db->delete($this->table, "{$this->primaryKey} = ?", [$id]);
        return $affected > 0;
    }

    /**
     * Soft delete (si colonne deleted_at existe)
     */
    public function softDelete(int $id): bool
    {
        return $this->update($id, ['deleted_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Compter les enregistrements
     */
    public function count(array $criteria = []): int
    {
        $sql = "SELECT COUNT(*) FROM {$this->table}";
        $params = [];

        if (!empty($criteria)) {
            $conditions = [];
            foreach ($criteria as $column => $value) {
                $conditions[] = "{$column} = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        $result = $this->db->fetchOne($sql, $params);
        return (int) $result['count'];
    }

    /**
     * Existe ?
     */
    public function exists(array $criteria): bool
    {
        return $this->findWhere($criteria) !== null;
    }

    /**
     * Paginer les résultats
     */
    public function paginate(int $page = 1, int $perPage = 20, array $criteria = [], ?string $orderBy = null): array
    {
        $offset = ($page - 1) * $perPage;

        $conditions = [];
        $params = [];

        foreach ($criteria as $column => $value) {
            $conditions[] = "{$column} = ?";
            $params[] = $value;
        }

        $whereClause = !empty($conditions) ? " WHERE " . implode(' AND ', $conditions) : '';
        $orderClause = $orderBy ? " ORDER BY {$orderBy}" : " ORDER BY {$this->primaryKey} DESC";

        // Total
        $countSql = "SELECT COUNT(*) as total FROM {$this->table}" . $whereClause;
        $countResult = $this->db->fetchOne($countSql, $params);
        $total = (int) $countResult['total'];

        // Données
        $dataSql = "SELECT * FROM {$this->table}" . $whereClause . $orderClause . " LIMIT {$perPage} OFFSET {$offset}";
        $data = $this->db->fetchAll($dataSql, $params);

        return [
            'data' => $data,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total)
            ]
        ];
    }

    /**
     * Masquer les champs sensibles
     */
    protected function hideFields(array $data): array
    {
        foreach ($this->hidden as $field) {
            unset($data[$field]);
        }
        return $data;
    }

    /**
     * Requête personnalisée
     */
    public function raw(string $sql, array $params = []): array
    {
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Requête personnalisée - une seule ligne
     */
    public function rawOne(string $sql, array $params = []): ?array
    {
        return $this->db->fetchOne($sql, $params);
    }
}
