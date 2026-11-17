<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class LecturerAffiliation extends Model {
    protected string $table = 'lecturer_affiliations';

    /**
     * Mengambil daftar unit afiliasi untuk seorang dosen
     */
    public function getByLecturer(int $lecturerId): array {
        $stmt = $this->db->prepare("
            SELECT la.*, au.name AS unit_name, au.code AS unit_code, au.type AS unit_type
            FROM {$this->table} la
            JOIN academic_units au ON la.academic_unit_id = au.id
            WHERE la.lecturer_id = :lid
            ORDER BY la.is_primary DESC, au.name ASC
        ");
        $stmt->execute(['lid' => $lecturerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Set / update afiliasi dosen (mendukung multi afiliasi)
     */
    public function syncAffiliations(int $lecturerId, array $unitIds, ?int $primaryUnitId = null): void {
        // Hapus afiliasi lama
        $del = $this->db->prepare("DELETE FROM {$this->table} WHERE lecturer_id = :lid");
        $del->execute(['lid' => $lecturerId]);

        if (empty($unitIds)) return;

        $ins = $this->db->prepare("
            INSERT INTO {$this->table} (lecturer_id, academic_unit_id, is_primary)
            VALUES (:lid, :uid, :is_primary)
        ");

        foreach ($unitIds as $uid) {
            $uid = (int) $uid;
            $isPrimary = ($primaryUnitId !== null && $primaryUnitId === $uid) ? 1 : 0;
            $ins->execute([
                'lid'        => $lecturerId,
                'uid'        => $uid,
                'is_primary' => $isPrimary
            ]);
        }
    }
}
