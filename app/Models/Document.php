<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Document extends Model {
    protected string $table = 'documents';

    /**
     * Mengambil daftar dokumen terbaru yang diajukan oleh pengguna tertentu.
     */
    public function getRecentByUser(int $userId, int $limit = 5): array {
        $sql = "
            SELECT d.*, 
                   d.submission_code AS tracking_number,
                   dt.name AS document_type_name,
                   staff.name AS assigned_staff_name,
                   signer.name AS target_signer_name
            FROM {$this->table} d
            JOIN document_types dt ON d.document_type_id = dt.id
            LEFT JOIN users staff ON d.assigned_staff_id = staff.id
            LEFT JOIN users signer ON d.target_signer_id = signer.id
            WHERE d.submitted_by = :user_id
            ORDER BY d.created_at DESC
            LIMIT :limit
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
