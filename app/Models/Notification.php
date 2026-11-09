<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Notification extends Model {
    protected string $table = 'notifications';

    public function getRecentByUser(int $userId, int $limit = 5): array {
        $stmt = $this->db->prepare("
            SELECT * FROM {$this->table}
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getUnreadCount(int $userId): int {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM {$this->table}
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markAsRead(int $id, int $userId): bool {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET is_read = 1
            WHERE id = :id AND user_id = :user_id
        ");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    public function markAllAsRead(int $userId): bool {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} SET is_read = 1
            WHERE user_id = :user_id
        ");
        return $stmt->execute(['user_id' => $userId]);
    }
}
