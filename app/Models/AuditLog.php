<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class AuditLog extends Model {
    protected string $table = 'audit_logs';

    /**
     * Membaca rekam jejak aktivitas audit sistem dari tabel audit_logs dengan relasi lengkap
     */
    public function getDbAuditLogs(int $limit = 100): array {
        $stmt = $this->db->prepare("
            SELECT 
                a.id,
                a.user_id,
                a.document_id,
                a.action,
                a.description,
                a.ip_address,
                a.created_at,
                COALESCE(st.name, l.name, s.name, u.email, 'Sistem') AS user_name,
                u.role AS user_role,
                d.title AS doc_title,
                d.submission_code,
                d.letter_number
            FROM {$this->table} a
            LEFT JOIN users u ON a.user_id = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff s ON u.id = s.user_id
            LEFT JOIN documents d ON a.document_id = d.id
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Menambahkan catatan peristiwa audit baru (append-only)
     */
    public function logActivity(
        ?int $userId,
        ?int $documentId,
        string $action,
        ?string $description = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): bool {
        $stmt = $this->db->prepare("
            INSERT INTO {$this->table} (user_id, document_id, action, description, ip_address, user_agent, created_at)
            VALUES (:user_id, :document_id, :action, :description, :ip_address, :user_agent, NOW())
        ");
        return $stmt->execute([
            'user_id'     => $userId,
            'document_id' => $documentId,
            'action'      => $action,
            'description' => $description,
            'ip_address'  => $ipAddress,
            'user_agent'  => $userAgent,
        ]);
    }
}
