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
        if ($lecturerId <= 0) {
            throw new \InvalidArgumentException('Dosen tidak valid.');
        }

        $normalizedUnitIds = [];
        foreach ($unitIds as $unitId) {
            $validatedId = filter_var($unitId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId <= 0) {
                throw new \InvalidArgumentException('Pilihan unit afiliasi tidak valid.');
            }
            $normalizedUnitIds[] = (int) $validatedId;
        }
        $normalizedUnitIds = array_values(array_unique($normalizedUnitIds));
        if ($normalizedUnitIds === []) {
            $del = $this->db->prepare("DELETE FROM {$this->table} WHERE lecturer_id = :lecturer_id");
            $del->execute(['lecturer_id' => $lecturerId]);
            return;
        }
        if ($primaryUnitId !== null && !in_array($primaryUnitId, $normalizedUnitIds, true)) {
            throw new \InvalidArgumentException('Unit homebase harus disertakan dalam afiliasi.');
        }

        $placeholders = implode(', ', array_fill(0, count($normalizedUnitIds), '?'));
        $unitStmt = $this->db->prepare("
            SELECT id, type
            FROM academic_units
            WHERE is_active = 1 AND id IN ({$placeholders})
        ");
        $unitStmt->execute($normalizedUnitIds);
        $activeUnits = $unitStmt->fetchAll(\PDO::FETCH_KEY_PAIR);
        if (count($activeUnits) !== count($normalizedUnitIds)) {
            throw new \InvalidArgumentException('Pilih hanya unit afiliasi yang masih aktif.');
        }
        foreach ($normalizedUnitIds as $unitId) {
            if ($primaryUnitId !== $unitId && ($activeUnits[$unitId] ?? null) !== 'jurusan') {
                throw new \InvalidArgumentException('Afiliasi mengajar tambahan hanya dapat berupa Jurusan aktif.');
            }
        }

        $ownsTransaction = !$this->db->inTransaction();
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $del = $this->db->prepare("DELETE FROM {$this->table} WHERE lecturer_id = :lecturer_id");
            $del->execute(['lecturer_id' => $lecturerId]);

            $ins = $this->db->prepare("
                INSERT INTO {$this->table} (lecturer_id, academic_unit_id, is_primary)
                VALUES (:lecturer_id, :unit_id, :is_primary)
            ");
            foreach ($normalizedUnitIds as $unitId) {
                $ins->execute([
                    'lecturer_id' => $lecturerId,
                    'unit_id' => $unitId,
                    'is_primary' => ($primaryUnitId !== null && $primaryUnitId === $unitId) ? 1 : 0,
                ]);
            }

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
