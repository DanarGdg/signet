<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class Notification extends Model {
    protected string $table = 'notifications';

    /**
     * Mengambil daftar notifikasi terbaru milik pengguna
     */
    public function getRecentByUser(int $userId, int $limit = 10): array {
        $stmt = $this->db->prepare("
            SELECT n.*, d.created_by AS document_created_by
            FROM {$this->table} n
            LEFT JOIN documents d ON d.id = n.document_id
            WHERE n.user_id = :user_id
            ORDER BY n.created_at DESC, n.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menghitung jumlah notifikasi yang belum dibaca (is_read = 0)
     */
    public function getUnreadCount(int $userId): int {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM {$this->table}
            WHERE user_id = :user_id AND is_read = 0
        ");
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Menandai satu notifikasi telah dibaca
     */
    public function markAsRead(int $id, int $userId): bool {
        if ($id <= 0 || $userId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET is_read = 1
            WHERE id = :id AND user_id = :user_id
        ");
        return $stmt->execute(['id' => $id, 'user_id' => $userId]) && $stmt->rowCount() > 0;
    }

    /**
     * Menandai semua notifikasi pengguna telah dibaca
     */
    public function markAllAsRead(int $userId): bool {
        $stmt = $this->db->prepare("
            UPDATE {$this->table} 
            SET is_read = 1
            WHERE user_id = :user_id AND is_read = 0
        ");
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Membuat notifikasi baru untuk pengguna
     */
    public function createNotification(int $userId, string $title, string $message, ?int $documentId = null): int {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, document_id, title, message, is_read, created_at)
            VALUES (:user_id, :document_id, :title, :message, 0, NOW())
            RETURNING id
        ");
        $stmt->execute([
            'user_id'     => $userId,
            'document_id' => $documentId,
            'title'       => $title,
            'message'     => $message,
        ]);
        return (int) $stmt->fetchColumn();
    }
}
