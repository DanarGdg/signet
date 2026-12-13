<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Position extends Model {
    protected string $table = 'positions';

    /**
     * Daftar sinonim kanonik jabatan struktural tingkat Jurusan dan Prodi.
     *
     * @var array<string, string[]>
     */
    public const ROLE_SYNONYMS = [
        'kajur'   => ['kajur', 'ketua jurusan', 'kepala jurusan'],
        'sekjur'  => ['sekjur', 'sekretaris jurusan'],
        'kaprodi' => ['kaprodi', 'ketua prodi', 'ketua program studi', 'kepala prodi', 'kepala program studi'],
    ];

    /**
     * Memetakan label jabatan bebas/kanonik ke peran struktural kanonik ('kajur'|'sekjur'|'kaprodi'|null).
     */
    public static function parseCanonicalStructuralRole(?string $label): ?string {
        $normalized = strtolower(trim((string) $label));
        if ($normalized === '') {
            return null;
        }

        foreach (self::ROLE_SYNONYMS as $role => $synonyms) {
            foreach ($synonyms as $synonym) {
                if ($normalized === $synonym || str_starts_with($normalized, $synonym . ' ')) {
                    return $role;
                }
            }
        }

        return null;
    }

    /**
     * Membangun kondisi SQL pencocokan jabatan struktural berdasarkan ROLE_SYNONYMS.
     */
    public static function buildStructuralRoleSqlCondition(
        string $role,
        string $columnExpression,
        bool $containsMatch = false
    ): string {
        $synonyms = self::ROLE_SYNONYMS[$role] ?? null;
        if ($synonyms === null) {
            return '1=0';
        }

        if ($containsMatch) {
            $likes = array_map(
                static fn (string $s): string => "LOWER({$columnExpression}) LIKE '%{$s}%'",
                $synonyms
            );
            return '(' . implode(' OR ', $likes) . ')';
        }

        $inList = implode(', ', array_map(static fn (string $s): string => "'{$s}'", $synonyms));
        $prefixLikes = array_map(
            static fn (string $s): string => "LOWER(TRIM({$columnExpression})) LIKE '{$s} %'",
            $synonyms
        );

        return "(LOWER(TRIM({$columnExpression})) IN ({$inList}) OR " . implode(' OR ', $prefixLikes) . ')';
    }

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
                          OR (p.lecturer_id IS NULL AND das.role_label ILIKE ('%' || p.name || '%') AND das.status = 'pending')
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
            $sql .= " AND p.name ILIKE :pname";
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

        if (str_contains($lower, 'kaprodi') || str_contains($lower, 'ketua prodi') || str_contains($lower, 'ketua program studi')
            || str_contains($lower, 'kepala prodi') || str_contains($lower, 'kepala program studi')) {
            $patterns = array_merge($patterns, ['%Kaprodi%', '%Ketua Prodi%', '%Ketua Program Studi%', '%Kepala Prodi%', '%Kepala Program Studi%']);
        } elseif (str_contains($lower, 'kajur') || str_contains($lower, 'ketua jurusan') || str_contains($lower, 'kepala jurusan')) {
            $patterns = array_merge($patterns, ['%Kajur%', '%Ketua Jurusan%', '%Kepala Jurusan%']);
        } elseif (str_contains($lower, 'sekjur') || str_contains($lower, 'sekretaris jurusan')) {
            $patterns = array_merge($patterns, ['%Sekjur%', '%Sekretaris Jurusan%']);
        }

        $patterns = array_values(array_unique($patterns));
        if (empty($patterns)) {
            return ['sql' => '1=1', 'params' => []];
        }

        $likes = array_fill(0, count($patterns), "{$column} ILIKE ?");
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
        if (!$pos) {
            return [];
        }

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
              AND d.status NOT IN ('signed', 'rejected', 'withdrawn')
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
     * Update jabatan dan catat riwayat dampak melalui stored procedure PostgreSQL
     */
    public function updateWithHistory(int $positionId, array $data, ?int $changedBy = null): bool {
        $current = $this->find($positionId);
        if (!$current) {
            return false;
        }

        $newLecturerId = !empty($data['lecturer_id']) ? (int) $data['lecturer_id'] : null;
        $newStatus = $data['status'] ?? 'definitif';
        $targetUnitId = (int) ($data['academic_unit_id'] ?? $current['academic_unit_id'] ?? 0);
        $targetPosName = (string) ($data['name'] ?? $current['name'] ?? '');
        $startDate = !empty($data['start_date']) ? $data['start_date'] : null;
        $endDate = !empty($data['end_date']) ? $data['end_date'] : null;
        $notes = $data['notes'] ?? 'Perubahan pejabat penugasan oleh Master Admin.';

        $stmt = $this->db->prepare("
            CALL sp_update_position_with_history(
                :position_id,
                :name,
                :academic_unit_id,
                :lecturer_id,
                :status,
                :start_date,
                :end_date,
                :notes,
                :changed_by,
                NULL
            )
        ");
        $stmt->execute([
            'position_id'      => $positionId,
            'name'             => $targetPosName,
            'academic_unit_id' => $targetUnitId,
            'lecturer_id'      => $newLecturerId,
            'status'           => $newStatus,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'notes'            => $notes,
            'changed_by'       => $changedBy,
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
                   CASE WHEN u.id IS NOT NULL THEN l.id ELSE NULL END AS lecturer_id,
                   CASE WHEN u.id IS NOT NULL THEN l.user_id ELSE NULL END AS lecturer_user_id,
                   CASE WHEN u.id IS NOT NULL THEN l.name ELSE '' END AS lecturer_name,
                   CASE WHEN u.id IS NOT NULL THEN l.nip ELSE '' END AS lecturer_nip
            FROM {$this->table} p
            JOIN academic_units au ON p.academic_unit_id = au.id
            LEFT JOIN lecturers l ON p.lecturer_id = l.id
            LEFT JOIN users u ON u.id = l.user_id AND u.role = 'dosen' AND u.is_active = 1
        ";

        $rows = [];
        if (!empty($targetUnitIds)) {
            $inPlaceholders = implode(',', array_fill(0, count($targetUnitIds), '?'));
            $sql .= " WHERE p.academic_unit_id IN ({$inPlaceholders})";
            $sql .= " ORDER BY (CASE WHEN au.type = 'prodi' THEN 1 ELSE 2 END) ASC, p.id ASC";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($targetUnitIds);
            $rows = $stmt->fetchAll() ?: [];
        } elseif ($unitId === null) {
            $sql .= " ORDER BY (CASE WHEN au.type = 'prodi' THEN 1 ELSE 2 END) ASC, p.id ASC";
            $stmt = $this->db->query($sql);
            $rows = $stmt ? ($stmt->fetchAll() ?: []) : [];
        }

        $positions = [];
        foreach ($rows as $row) {
            $positions[] = $this->formatPositionRow($row);
        }

        // Tambahkan opsi peran fungsional institusi (Dosen generik sesuai ADR-0016)
        $positions[] = [
            'position_id'      => null,
            'name'             => 'Dosen',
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
     * Mencocokkan langkah Ubah Alur ke daftar posisi struktural berdasarkan
     * position_id, academic_unit_id, kode unit pada label, atau nama posisi.
     * Bila position_id atau academic_unit_id diberikan secara eksplisit tetapi tidak cocok,
     * kembalikan null (fail-closed, tidak jatuh ke pencocokan nama unit lain).
     *
     * @param array<int, array<string, mixed>> $positions
     * @return array<string, mixed>|null
     */
    public function matchStructuralPosition(
        array $positions,
        int $positionId,
        int $stepUnitId,
        string $roleLabel,
        int $preferredUnitId
    ): ?array {
        $structural = array_values(array_filter(
            $positions,
            static fn (array $p): bool => empty($p['is_functional'])
        ));

        if ($positionId > 0) {
            foreach ($structural as $pos) {
                if ((int) ($pos['position_id'] ?? 0) === $positionId) {
                    return $pos;
                }
            }
            return null;
        }

        $baseLabel = $roleLabel;
        $labelUnitCode = '';
        if (preg_match('/^(.+?)\s*\(([^)]+)\)\s*$/', $roleLabel, $m)) {
            $baseLabel = trim($m[1]);
            $labelUnitCode = strtolower(trim($m[2]));
        }
        $lowerBase = strtolower($baseLabel);
        $lowerFull = strtolower($roleLabel);

        if ($stepUnitId > 0) {
            foreach ($structural as $pos) {
                $posName = strtolower((string) ($pos['name'] ?? ''));
                if ((int) ($pos['academic_unit_id'] ?? 0) === $stepUnitId
                    && ($posName === $lowerBase || $posName === $lowerFull || str_contains($posName, $lowerBase) || str_contains($lowerBase, $posName))) {
                    return $pos;
                }
            }
            return null;
        }

        if ($labelUnitCode !== '') {
            foreach ($structural as $pos) {
                $posName = strtolower((string) ($pos['name'] ?? ''));
                $posCode = strtolower((string) ($pos['unit_code'] ?? ''));
                if ($posCode === $labelUnitCode && ($posName === $lowerBase || str_contains($posName, $lowerBase) || str_contains($lowerBase, $posName))) {
                    return $pos;
                }
            }
        }

        $exactMatches = [];
        foreach ($structural as $pos) {
            $posName = strtolower((string) ($pos['name'] ?? ''));
            if ($posName === $lowerBase || $posName === $lowerFull) {
                $exactMatches[] = $pos;
            }
        }
        if (!empty($exactMatches)) {
            if ($preferredUnitId > 0) {
                foreach ($exactMatches as $pos) {
                    if ((int) ($pos['academic_unit_id'] ?? 0) === $preferredUnitId) {
                        return $pos;
                    }
                }
            }
            return $exactMatches[0];
        }

        return null;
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
