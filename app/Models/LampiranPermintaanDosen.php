<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class LampiranPermintaanDosen extends Model {
    protected string $table = 'lampiran_permintaan_dosen';

    /**
     * Menyimpan berkas lampiran baru untuk tiket permohonan dinas dosen
     */
    public function addAttachment(int $requestId, array $fileData): int {
        $sql = "
            INSERT INTO {$this->table} (
                request_id, file_name, file_path, file_size, file_type, uploaded_at
            ) VALUES (
                :request_id, :file_name, :file_path, :file_size, :file_type, NOW()
            )
            RETURNING id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'request_id' => $requestId,
            'file_name'  => $fileData['file_name'] ?? 'lampiran.pdf',
            'file_path'  => $fileData['file_path'] ?? '',
            'file_size'  => (int) ($fileData['file_size'] ?? 0),
            'file_type'  => $fileData['file_type'] ?? 'pdf',
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil seluruh lampiran berkas pendukung berdasarkan ID tiket permintaan
     */
    public function getByRequestId(int $requestId): array {
        $sql = "SELECT * FROM {$this->table} WHERE request_id = :request_id ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['request_id' => $requestId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil lampiran tunggal berdasarkan ID lampiran
     */
    public function getById(int $id): ?array {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        return $res ?: null;
    }

    /**
     * Menghapus semua lampiran dari tiket permintaan tertentu
     */
    public function deleteByRequestId(int $requestId): bool {
        $sql = "DELETE FROM {$this->table} WHERE request_id = :request_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['request_id' => $requestId]);
    }
}
