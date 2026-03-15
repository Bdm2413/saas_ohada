<?php
/**
 * ComptaSaaS OHADA - Configuration Base de Données MySQL
 *
 * Singleton pour la connexion à MySQL
 * Note: Migration vers PostgreSQL possible en production
 */

namespace ComptaSaaS\Core;

class Database
{
    private static ?Database $instance = null;
    private ?\PDO $connection = null;
    private ?int $tenantId = null;

    // Configuration MySQL
    private const DB_HOST = 'localhost';
    private const DB_PORT = 3306;
    private const DB_NAME = 'comptasaas_ohada';
    private const DB_USER = 'root';
    private const DB_PASS = ''; // WAMP par défaut (vide)
    private const DB_CHARSET = 'utf8mb4';

    /**
     * Constructeur privé (Singleton)
     */
    private function __construct()
    {
        $this->connect();
    }

    /**
     * Obtenir l'instance unique
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Établir la connexion MySQL
     */
    private function connect(): void
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                self::DB_HOST,
                self::DB_PORT,
                self::DB_NAME,
                self::DB_CHARSET
            );

            $options = [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
                \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
                \PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
            ];

            $this->connection = new \PDO($dsn, self::DB_USER, self::DB_PASS, $options);

        } catch (\PDOException $e) {
            if (defined('DEBUG_MODE') && DEBUG_MODE) {
                throw new \Exception("Erreur de connexion MySQL: " . $e->getMessage());
            } else {
                throw new \Exception("Erreur de connexion à la base de données");
            }
        }
    }

    /**
     * Obtenir la connexion PDO
     */
    public function getConnection(): \PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }
        return $this->connection;
    }

    /**
     * Définir le tenant actuel (multi-tenant via préfixe de table)
     */
    public function setTenant(int $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    /**
     * Obtenir le tenant actuel
     */
    public function getTenantId(): ?int
    {
        return $this->tenantId;
    }

    /**
     * Obtenir le préfixe de table pour le tenant
     */
    public function getTablePrefix(): string
    {
        return $this->tenantId ? "t{$this->tenantId}_" : '';
    }

    /**
     * Exécuter une requête préparée
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Exécuter une requête SQL directe
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Obtenir une seule ligne
     */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetch();
        $stmt->closeCursor();
        return $result ?: null;
    }

    /**
     * Obtenir toutes les lignes
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        $result = $stmt->fetchAll();
        $stmt->closeCursor();
        return $result;
    }

    /**
     * Insérer et retourner l'ID
     */
    public function insert(string $table, array $data): int
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
        $this->query($sql, array_values($data));

        return (int) $this->connection->lastInsertId();
    }

    /**
     * Mettre à jour des données
     */
    public function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "{$column} = ?";
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $sets) . " WHERE {$where}";
        $stmt = $this->query($sql, array_merge(array_values($data), $whereParams));

        return $stmt->rowCount();
    }

    /**
     * Supprimer des données
     */
    public function delete(string $table, string $where, array $params = []): int
    {
        $sql = "DELETE FROM {$table} WHERE {$where}";
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Démarrer une transaction
     */
    public function beginTransaction(): bool
    {
        return $this->connection->beginTransaction();
    }

    /**
     * Valider une transaction
     */
    public function commit(): bool
    {
        return $this->connection->commit();
    }

    /**
     * Annuler une transaction
     */
    public function rollback(): bool
    {
        return $this->connection->rollBack();
    }

    /**
     * Empêcher le clonage
     */
    private function __clone() {}

    /**
     * Empêcher la désérialisation
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
