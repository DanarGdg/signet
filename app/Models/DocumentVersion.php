<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentVersion extends Model {
    protected string $table = 'document_versions';

    public function getByDocumentId(int $documentId): array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id
            ORDER BY dv.version_number DESC
        ");
        $stmt->execute(['doc_id' => $documentId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil versi berkas paling mutakhir berdasarkan ID dokumen.
     */
    public function getLatestByDocumentId(int $documentId): ?array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id
            ORDER BY dv.version_number DESC
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil versi berkas spesifik berdasarkan ID dokumen dan nomor versi.
     */
    public function getByDocumentIdAndVersion(int $documentId, int $versionNumber): ?array {
        $stmt = $this->db->prepare("
            SELECT dv.*, 
                   dv.version_number AS version_no,
                   dv.change_notes AS note,
                   COALESCE(st.name, sf.name, lc.name, 'Pengguna') AS uploader_name, 
                   u.role AS uploader_role
            FROM {$this->table} dv
            LEFT JOIN users u ON dv.uploaded_by = u.id
            LEFT JOIN students st ON u.id = st.user_id
            LEFT JOIN staff sf ON u.id = sf.user_id
            LEFT JOIN lecturers lc ON u.id = lc.user_id
            WHERE dv.document_id = :doc_id AND dv.version_number = :ver_num
            LIMIT 1
        ");
        $stmt->execute(['doc_id' => $documentId, 'ver_num' => $versionNumber]);
        $res = $stmt->fetch();
        return $res ?: null;
    }
}
