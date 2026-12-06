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

    /**
     * Memformat daftar versi berkas menjadi opsi dropdown berlabel peran yang seragam
     * untuk portal Staff, Mahasiswa, dan Dosen.
     *
     * @param array<int, array<string, mixed>> $versions
     * @return array<int, array<string, mixed>>
     */
    public static function formatVersionOptions(array $versions): array {
        if (empty($versions)) {
            return [];
        }

        $latestVer = 0;
        foreach ($versions as $v) {
            $num = (int) ($v['version_number'] ?? $v['version_no'] ?? 1);
            if ($num > $latestVer) {
                $latestVer = $num;
            }
        }

        $options = [];
        foreach ($versions as $v) {
            $verNum = (int) ($v['version_number'] ?? $v['version_no'] ?? 1);
            $role = strtolower(trim((string) ($v['uploader_role'] ?? '')));
            $isFinal = !empty($v['is_final']);

            if ($isFinal) {
                $roleLabel = 'Dokumen Sah (Final)';
            } elseif (in_array($role, ['staff_tu', 'admin', 'master_admin'], true)) {
                $roleLabel = 'Perbaikan Staff TU';
            } elseif ($verNum === 1) {
                $roleLabel = 'Pengajuan Awal';
            } elseif ($role === 'dosen') {
                $roleLabel = 'Revisi Dosen';
            } else {
                $roleLabel = 'Revisi Pemohon';
            }

            $isLatest = ($verNum === $latestVer);
            $options[] = [
                'version_number' => $verNum,
                'label'          => "v{$verNum} — {$roleLabel}" . ($isLatest ? ' (Terbaru)' : ''),
                'role_label'     => $roleLabel,
                'is_latest'      => $isLatest,
                'is_final'       => $isFinal,
                'file_path'      => (string) ($v['file_path'] ?? ''),
                'file_size'      => (int) ($v['file_size'] ?? 0),
                'uploader_role'  => $role,
                'uploader_name'  => (string) ($v['uploader_name'] ?? ''),
                'note'           => (string) ($v['note'] ?? $v['change_notes'] ?? ''),
                'created_at'     => (string) ($v['created_at'] ?? ''),
            ];
        }

        return $options;
    }
}
