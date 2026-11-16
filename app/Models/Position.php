<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Position extends Model {
    protected string $table = 'positions';

    /**
     * Mengambil semua pemegang jabatan beserta detail unit dan dosen
     */
    public function getAllWithDetails(?int $unitId = null, ?string $status = null, ?string $positionName = null): array {
        $sql = "
            SELECT p.*,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   au.type AS unit_type,
                   l.name AS lecturer_name,
                   l.nip AS lecturer_nip,
                   (
                       SELECT COUNT(vs.id) 
                       FROM verification_steps vs 
                       WHERE (p.lecturer_id IS NOT NULL AND vs.verifier_id = p.lecturer_id AND vs.status = 'pending')
                          OR (p.lecturer_id IS NULL AND vs.role_label LIKE CONCAT('%', p.name, '%') AND vs.status = 'pending')
                   ) AS db_pending_count
            FROM {$this->table} p
            JOIN academic_units au ON p.academic_unit_id = au.id
            LEFT JOIN lecturers l ON p.lecturer_id = l.id
            WHERE 1=1
        ";
        $params = [];

        if ($unitId !== null && $unitId > 0) {
            $sql .= " AND (p.academic_unit_id = :unit_id OR au.parent_id = :parent_unit_id)";
            $params['unit_id'] = $unitId;
            $params['parent_unit_id'] = $unitId;
        }

        if (!empty($status)) {
            $sql .= " AND p.status = :status";
            $params['status'] = $status;
        }

        if (!empty($positionName)) {
            $sql .= " AND p.name LIKE :pname";
            $params['pname'] = "%$positionName%";
        }

        $sql .= " ORDER BY au.parent_id ASC, p.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll() ?: [];

        foreach ($rows as &$row) {
            $row['pending_documents'] = (int) ($row['db_pending_count'] ?? 0);
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil detail jabatan berdasarkan ID
     */
    public function findWithDetails(int $id): ?array {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   l.name AS lecturer_name,
                   l.nip AS lecturer_nip
            FROM {$this->table} p
            JOIN academic_units au ON p.academic_unit_id = au.id
            LEFT JOIN lecturers l ON p.lecturer_id = l.id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Hitung dampak dokumen yang sedang menunggu jika jabatan diubah
     */
    public function getImpactedDocuments(int $positionId): array {
        $pos = $this->findWithDetails($positionId);
        if (!$pos) return [];

        $stmt = $this->db->prepare("
            SELECT d.id, d.submission_code, d.title, d.status, d.created_at,
                   s.name AS student_name,
                   vs.role_label, vs.step_order
            FROM verification_steps vs
            JOIN documents d ON vs.document_id = d.id
            LEFT JOIN students s ON d.student_id = s.id
            WHERE (vs.verifier_id = :lid OR vs.role_label LIKE CONCAT('%', :pname, '%'))
              AND vs.status = 'pending'
            LIMIT 15
        ");
        $stmt->execute([
            'lid'   => $pos['lecturer_id'] ?? 0,
            'pname' => $pos['name']
        ]);
        $docs = $stmt->fetchAll() ?: [];

        return $docs;
    }

    /**
     * Update jabatan dan catat riwayat dampak
     */
    public function updateWithHistory(int $positionId, array $data, ?int $changedBy = null): bool {
        $current = $this->find($positionId);
        if (!$current) return false;

        $previousLecturerId = $current['lecturer_id'] ? (int)$current['lecturer_id'] : null;
        $newLecturerId = !empty($data['lecturer_id']) ? (int)$data['lecturer_id'] : null;
        $newStatus = $data['status'] ?? 'definitif';

        // Update data jabatan
        $this->update($positionId, [
            'name'             => $data['name'] ?? $current['name'],
            'academic_unit_id' => $data['academic_unit_id'] ?? $current['academic_unit_id'],
            'lecturer_id'      => $newLecturerId,
            'status'           => $newStatus,
            'start_date'       => !empty($data['start_date']) ? $data['start_date'] : null,
            'end_date'         => !empty($data['end_date']) ? $data['end_date'] : null,
        ]);

        // Catat ke position_history
        $impactedDocs = $this->getImpactedDocuments($positionId);
        $impactCount = count($impactedDocs);

        // Alihkan tahapan verifikasi yang masih menunggu ke pemegang jabatan baru
        if ($newLecturerId !== null && $previousLecturerId !== null && $newLecturerId !== $previousLecturerId) {
            $reassign = $this->db->prepare("
                UPDATE verification_steps
                SET verifier_id = :new_verifier
                WHERE verifier_id = :old_verifier AND status = 'pending'
            ");
            $reassign->execute(['new_verifier' => $newLecturerId, 'old_verifier' => $previousLecturerId]);
        }

        $stmt = $this->db->prepare("
            INSERT INTO position_history (position_id, previous_lecturer_id, new_lecturer_id, status, start_date, end_date, affected_documents_count, notes, changed_by)
            VALUES (:pid, :prev_l, :new_l, :status, :start_d, :end_d, :affected, :notes, :changed_by)
        ");
        $stmt->execute([
            'pid'        => $positionId,
            'prev_l'     => $previousLecturerId,
            'new_l'      => $newLecturerId,
            'status'     => $newStatus,
            'start_d'    => !empty($data['start_date']) ? $data['start_date'] : null,
            'end_d'      => !empty($data['end_date']) ? $data['end_date'] : null,
            'affected'   => $impactCount,
            'notes'      => $data['notes'] ?? 'Perubahan pejabat penugasan oleh Master Admin.',
            'changed_by' => $changedBy,
        ]);

        return true;
    }
}
