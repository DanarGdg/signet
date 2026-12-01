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
                       SELECT COUNT(das.id) 
                       FROM document_approval_steps das 
                       WHERE (p.lecturer_id IS NOT NULL AND das.approver_user_id = l.user_id AND das.status = 'pending')
                          OR (p.lecturer_id IS NULL AND das.role_label LIKE CONCAT('%', p.name, '%') AND das.status = 'pending')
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
                   l.nip AS lecturer_nip,
                   l.user_id AS lecturer_user_id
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
     * Resolusi daftar ID unit akademik yang tercakup oleh suatu jabatan
     * (unit sendiri + prodi anak jika jabatan berada di tingkat jurusan).
     *
     * @return int[]
     */
    private function resolveUnitScopeIds(int $unitId): array {
        if ($unitId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("SELECT id, type FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $unit = $stmt->fetch();
        if (!$unit) {
            return [$unitId];
        }

        $unitIds = [(int) $unit['id']];
        if (($unit['type'] ?? '') === 'jurusan') {
            $childrenStmt = $this->db->prepare("SELECT id FROM academic_units WHERE parent_id = :pid");
            $childrenStmt->execute(['pid' => (int) $unit['id']]);
            foreach ($childrenStmt->fetchAll(\PDO::FETCH_COLUMN) as $childId) {
                $unitIds[] = (int) $childId;
            }
        }

        return array_values(array_unique($unitIds));
    }

    /**
     * Bangun kondisi SQL + parameter LIKE untuk mencocokkan role_label langkah persetujuan
     * dengan nama jabatan (termasuk padanan singkatan/lengkapnya).
     *
     * @return array{sql: string, params: string[]}
     */
    private function buildRoleLabelMatchClause(string $positionName, string $column = 'das.role_label'): array {
        $trimmed = trim($positionName);
        $lower = mb_strtolower($trimmed);
        $patterns = [];

        if ($trimmed !== '') {
            $patterns[] = '%' . $trimmed . '%';
        }

        if (str_contains($lower, 'kaprodi') || str_contains($lower, 'ketua prodi') || str_contains($lower, 'ketua program studi')) {
            $patterns = array_merge($patterns, ['%Kaprodi%', '%Ketua Prodi%', '%Ketua Program Studi%']);
        } elseif (str_contains($lower, 'kajur') || str_contains($lower, 'ketua jurusan')) {
            $patterns = array_merge($patterns, ['%Kajur%', '%Ketua Jurusan%']);
        } elseif (str_contains($lower, 'sekjur') || str_contains($lower, 'sekretaris jurusan')) {
            $patterns = array_merge($patterns, ['%Sekjur%', '%Sekretaris Jurusan%']);
        }

        $patterns = array_values(array_unique($patterns));
        if (empty($patterns)) {
            return ['sql' => '1=1', 'params' => []];
        }

        $likes = array_fill(0, count($patterns), "{$column} LIKE ?");
        return [
            'sql'    => '(' . implode(' OR ', $likes) . ')',
            'params' => $patterns,
        ];
    }

    /**
     * Hitung dampak dokumen yang sedang menunggu jika jabatan diubah
     */
    public function getImpactedDocuments(int $positionId): array {
        $pos = $this->findWithDetails($positionId);
        if (!$pos) return [];

        $lecturerUserId = !empty($pos['lecturer_user_id']) ? (int) $pos['lecturer_user_id'] : null;
        $unitIds = $this->resolveUnitScopeIds((int) ($pos['academic_unit_id'] ?? 0));
        $roleMatch = $this->buildRoleLabelMatchClause((string) ($pos['name'] ?? ''), 'das.role_label');

        $sql = "
            SELECT d.id, d.submission_code, d.title, d.status, d.created_at,
                   s.name AS student_name,
                   das.role_label, das.step_order
            FROM document_approval_steps das
            JOIN documents d ON das.document_id = d.id
            LEFT JOIN students s ON d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'
            WHERE das.status = 'pending'
        ";
        $params = [];

        if (!empty($unitIds)) {
            $inClause = implode(',', array_fill(0, count($unitIds), '?'));
            $sql .= " AND d.applicant_academic_unit_id IN ({$inClause})";
            $params = array_merge($params, $unitIds);
        }

        if ($lecturerUserId !== null) {
            $sql .= " AND (das.approver_user_id = ? AND {$roleMatch['sql']})";
            $params[] = $lecturerUserId;
            $params = array_merge($params, $roleMatch['params']);
        } else {
            $sql .= " AND das.approver_user_id IS NULL AND {$roleMatch['sql']}";
            $params = array_merge($params, $roleMatch['params']);
        }

        $sql .= " ORDER BY das.id DESC LIMIT 15";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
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

        // Ambil user_id dosen lama dan baru untuk mutasi document_approval_steps
        $oldUserId = null;
        if ($previousLecturerId !== null) {
            $stmtOld = $this->db->prepare("SELECT user_id FROM lecturers WHERE id = :lid");
            $stmtOld->execute(['lid' => $previousLecturerId]);
            $val = $stmtOld->fetchColumn();
            $oldUserId = ($val !== false) ? (int) $val : null;
        }

        $newUserId = null;
        if ($newLecturerId !== null) {
            $stmtNew = $this->db->prepare("SELECT user_id FROM lecturers WHERE id = :lid");
            $stmtNew->execute(['lid' => $newLecturerId]);
            $val = $stmtNew->fetchColumn();
            $newUserId = ($val !== false) ? (int) $val : null;
        }

        // Catat ke position_history
        $impactedDocs = $this->getImpactedDocuments($positionId);
        $impactCount = count($impactedDocs);

        $targetUnitId = (int) ($data['academic_unit_id'] ?? $current['academic_unit_id'] ?? 0);
        $targetPosName = (string) ($data['name'] ?? $current['name'] ?? '');
        $unitIds = $this->resolveUnitScopeIds($targetUnitId);
        $roleMatch = $this->buildRoleLabelMatchClause($targetPosName, 'das.role_label');

        // Update data jabatan
        $this->update($positionId, [
            'name'             => $targetPosName,
            'academic_unit_id' => $data['academic_unit_id'] ?? $current['academic_unit_id'],
            'lecturer_id'      => $newLecturerId,
            'status'           => $newStatus,
            'start_date'       => !empty($data['start_date']) ? $data['start_date'] : null,
            'end_date'         => !empty($data['end_date']) ? $data['end_date'] : null,
        ]);

        // Alihkan tahapan approval pending yang benar-benar cocok unit & jabatan ke akun pejabat baru
        if ($newUserId !== null && $oldUserId !== null && $newUserId !== $oldUserId) {
            $sqlReassign = "
                UPDATE document_approval_steps das
                JOIN documents d ON d.id = das.document_id
                SET das.approver_user_id = ?
                WHERE das.approver_user_id = ? AND das.status = 'pending'
                  AND {$roleMatch['sql']}
            ";
            $reassignParams = array_merge([$newUserId, $oldUserId], $roleMatch['params']);
            if (!empty($unitIds)) {
                $inClause = implode(',', array_fill(0, count($unitIds), '?'));
                $sqlReassign .= " AND d.applicant_academic_unit_id IN ({$inClause})";
                $reassignParams = array_merge($reassignParams, $unitIds);
            }
            $reassign = $this->db->prepare($sqlReassign);
            $reassign->execute($reassignParams);
        } elseif ($newUserId !== null && $oldUserId === null) {
            // Jika sebelumnya posisi kosong, alihkan dokumen pending pada unit & role_label terkait
            $sqlReassign = "
                UPDATE document_approval_steps das
                JOIN documents d ON d.id = das.document_id
                SET das.approver_user_id = ?
                WHERE das.approver_user_id IS NULL AND das.status = 'pending'
                  AND {$roleMatch['sql']}
            ";
            $reassignParams = array_merge([$newUserId], $roleMatch['params']);
            if (!empty($unitIds)) {
                $inClause = implode(',', array_fill(0, count($unitIds), '?'));
                $sqlReassign .= " AND d.applicant_academic_unit_id IN ({$inClause})";
                $reassignParams = array_merge($reassignParams, $unitIds);
            }
            $reassign = $this->db->prepare($sqlReassign);
            $reassign->execute($reassignParams);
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

    /**
     * Mengambil daftar master posisi struktural untuk unit akademik dokumen (prodi & jurusan induk)
     * beserta pejabat definitif, digabungkan dengan opsi peran fungsional institusi.
     *
     * @param int|null $unitId ID unit akademik dokumen / pemohon
     * @return array<int, array<string, mixed>>
     */
    public function getPositionsForDocumentUnit(?int $unitId = null): array {
        $targetUnitIds = [];

        if ($unitId !== null && $unitId > 0) {
            $stmtAu = $this->db->prepare("SELECT id, name, code, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
            $stmtAu->execute(['id' => $unitId]);
            $unit = $stmtAu->fetch();

            if ($unit) {
                if ($unit['type'] === 'prodi' && !empty($unit['parent_id'])) {
                    $targetUnitIds = [(int) $unit['id'], (int) $unit['parent_id']];
                } elseif ($unit['type'] === 'jurusan') {
                    $targetUnitIds = [(int) $unit['id']];
                    $stmtProdis = $this->db->prepare("SELECT id FROM academic_units WHERE parent_id = :pid");
                    $stmtProdis->execute(['pid' => $unit['id']]);
                    while ($pRow = $stmtProdis->fetch()) {
                        $targetUnitIds[] = (int) $pRow['id'];
                    }
                } else {
                    $targetUnitIds = [(int) $unit['id']];
                }
            }
        }

        // Kueri posisi struktural dari basis data terpadu (bebas N+1)
        $sql = "
            SELECT p.id AS position_id,
                   p.name,
                   p.academic_unit_id,
                   p.status,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   au.type AS unit_type,
                   l.id AS lecturer_id,
                   l.user_id AS lecturer_user_id,
                   l.name AS lecturer_name,
                   l.nip AS lecturer_nip
            FROM {$this->table} p
            JOIN academic_units au ON p.academic_unit_id = au.id
            LEFT JOIN lecturers l ON p.lecturer_id = l.id
        ";

        if (!empty($targetUnitIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($targetUnitIds), '?'));
            $sql .= " WHERE p.academic_unit_id IN ({$inPlaceholders})";
            $sql .= " ORDER BY (CASE WHEN au.type = 'prodi' THEN 1 ELSE 2 END) ASC, p.id ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($targetUnitIds);
        } else {
            $sql .= " ORDER BY (CASE WHEN au.type = 'prodi' THEN 1 ELSE 2 END) ASC, p.id ASC";
            $stmt = $this->db->query($sql);
        }

        $rows = $stmt->fetchAll() ?: [];
        $positions = [];
        foreach ($rows as $row) {
            $positions[] = $this->formatPositionRow($row);
        }

        // Tambahkan opsi peran fungsional institusi (Dosen Pembimbing sesuai spec)
        $positions[] = [
            'position_id'      => null,
            'name'             => 'Dosen Pembimbing',
            'academic_unit_id' => $unitId,
            'status'           => 'fungsional',
            'unit_name'        => 'Fungsional Akademik',
            'unit_code'        => '',
            'unit_type'        => 'fungsional',
            'lecturer_id'      => null,
            'lecturer_user_id' => null,
            'lecturer_name'    => '',
            'lecturer_nip'     => '',
            'is_functional'    => true,
            'is_definitive'    => false,
            'verifier_id'      => null,
            'verifier_name'    => '',
        ];

        return $positions;
    }

    /**
     * Helper pemetaan baris kueri posisi ke format seragam
     */
    private function formatPositionRow(array $row): array {
        $hasDefinitive = in_array($row['status'], ['definitif', 'plt'], true) && !empty($row['lecturer_user_id']);
        return [
            'position_id'      => (int) $row['position_id'],
            'name'             => (string) $row['name'],
            'academic_unit_id' => (int) $row['academic_unit_id'],
            'status'           => (string) $row['status'],
            'unit_name'        => (string) ($row['unit_name'] ?? ''),
            'unit_code'        => (string) ($row['unit_code'] ?? ''),
            'unit_type'        => (string) ($row['unit_type'] ?? ''),
            'lecturer_id'      => !empty($row['lecturer_id']) ? (int) $row['lecturer_id'] : null,
            'lecturer_user_id' => !empty($row['lecturer_user_id']) ? (int) $row['lecturer_user_id'] : null,
            'lecturer_name'    => (string) ($row['lecturer_name'] ?? ''),
            'lecturer_nip'     => (string) ($row['lecturer_nip'] ?? ''),
            'is_functional'    => false,
            'is_definitive'    => $hasDefinitive,
            'verifier_id'      => !empty($row['lecturer_user_id']) ? (int) $row['lecturer_user_id'] : null,
            'verifier_name'    => (string) ($row['lecturer_name'] ?? ''),
        ];
    }
}

