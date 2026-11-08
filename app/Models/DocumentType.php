<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentType extends Model {
    protected string $table = 'document_types';

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif
     */
    public function getActiveTypes(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }

    /**
     * Mengambil jenis dokumen berdasarkan ID beserta detail rute approval-nya
     */
    public function getTypeWithRoute(int $id): ?array {
        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name
            FROM {$this->table} dt
            JOIN academic_units au ON dt.academic_unit_id = au.id
            WHERE dt.id = :id AND dt.is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Mengambil daftar dosen/penandatangan yang tersedia per unit akademik
     * untuk tampilan dropdown "Dosen Tujuan" (jalur langsung_dosen / lainnya)
     */
    public function getSignersByUnit(int $academicUnitId): array {
        $sql = "
            SELECT id, name, nim_nip
            FROM users
            WHERE role = 'penandatangan'
              AND academic_unit_id = :unit_id
              AND is_active = 1
            ORDER BY name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua dosen/penandatangan lintas unit (fallback untuk "Lainnya")
     */
    public function getAllSigners(): array {
        $sql = "
            SELECT u.id, u.name, u.nim_nip, au.name AS unit_name
            FROM users u
            JOIN academic_units au ON u.academic_unit_id = au.id
            WHERE u.role = 'penandatangan'
              AND u.is_active = 1
            ORDER BY u.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil staff TU yang bertugas di unit akademik tertentu
     */
    public function getStaffByUnit(int $academicUnitId): ?array {
        $sql = "
            SELECT u.id, u.name, u.nim_nip
            FROM users u
            JOIN staff_assignments sa ON u.id = sa.user_id
            WHERE u.role = 'staff_tu'
              AND sa.academic_unit_id = :unit_id
              AND sa.is_active = 1
              AND u.is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['unit_id' => $academicUnitId]);
        $res = $stmt->fetch();
        return $res ?: null;
    }
}
