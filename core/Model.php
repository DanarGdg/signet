<?php
declare(strict_types=1);

namespace Core;

use PDO;

abstract class Model {
    protected ?PDO $db = null;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getDb(): ?PDO {
        return $this->db;
    }

    public function all(): array {
        if (!$this->db) {
            return [];
        }
        $stmt = $this->db->query("SELECT * FROM {$this->table} ORDER BY {$this->primaryKey} DESC");
        return $stmt->fetchAll();
    }

    public function find(int|string $id): ?array {
        if (!$this->db) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function where(string $column, mixed $value): array {
        if (!$this->db) {
            return [];
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$column} = :val");
        $stmt->execute(['val' => $value]);
        return $stmt->fetchAll();
    }

    public function findBy(string $column, mixed $value): ?array {
        if (!$this->db) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$column} = :val LIMIT 1");
        $stmt->execute(['val' => $value]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int|string {
        if (!$this->db) {
            return 0;
        }
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $sql = "INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders}) RETURNING {$this->primaryKey}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);
        $id = $stmt->fetchColumn();
        return $id !== false ? $id : 0;
    }

    public function update(int|string $id, array $data): bool {
        if (!$this->db) {
            return false;
        }
        $fields = '';
        foreach ($data as $key => $val) {
            $fields .= "{$key} = :{$key}, ";
        }
        $fields = rtrim($fields, ', ');
        $sql = "UPDATE {$this->table} SET {$fields} WHERE {$this->primaryKey} = :pk_id";

        $data['pk_id'] = $id;
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete(int|string $id): bool {
        if (!$this->db) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id");
        return $stmt->execute(['id' => $id]);
    }
}
