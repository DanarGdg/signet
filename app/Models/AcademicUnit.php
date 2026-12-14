<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class AcademicUnit extends Model {
    public const ALLOWED_DEGREE_LEVELS = ['D3', 'D4', 'S1', 'S2'];

    protected string $table = 'academic_units';

    /**
     * Memeriksa apakah kode unit akademik sudah digunakan (case-insensitive).
     */
    public function codeExists(string $code, ?int $exceptId = null): bool {
        $normalized = strtoupper(trim($code));
        if ($normalized === '') {
            return false;
        }
        $sql = "SELECT 1 FROM {$this->table} WHERE LOWER(code) = LOWER(:code)";
        $params = ['code' => $normalized];
        if ($exceptId !== null && $exceptId > 0) {
            $sql .= ' AND id <> :except_id';
            $params['except_id'] = $exceptId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Memformat nama Unit Akademik dengan prefiks 'Jurusan '/'Prodi ' tanpa duplikasi
     * bila nama unit sudah diawali 'Jurusan', 'Prodi', atau 'Program Studi'.
     */
    public static function formatDisplayLabel(string $unitName, string $unitType = '', string $fallbackScope = ''): string {
        $cleanName = trim($unitName);
        if ($cleanName === '') {
            return '';
        }

        if (preg_match('/^(jurusan|prodi|program\s+studi)\b/i', $cleanName)) {
            return $cleanName;
        }

        $normalizedType = strtolower(trim($unitType));
        $normalizedScope = strtolower(trim($fallbackScope));
        $prefixSource = in_array($normalizedType, [DocumentType::REVIEW_SCOPE_JURUSAN, DocumentType::REVIEW_SCOPE_PRODI], true)
            ? $normalizedType
            : $normalizedScope;

        $prefix = match ($prefixSource) {
            DocumentType::REVIEW_SCOPE_JURUSAN => 'Jurusan ',
            DocumentType::REVIEW_SCOPE_PRODI   => 'Prodi ',
            default                            => '',
        };

        return $prefix . $cleanName;
    }

    public function getActiveUnits(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY type ASC, name ASC");
        return $stmt->fetchAll() ?: [];
    }

    public function getActiveProdis(): array {
        $stmt = $this->db->query("
            SELECT *
            FROM {$this->table}
            WHERE type = 'prodi' AND is_active = 1
            ORDER BY name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Active academic units with current Kajur/Sekjur/Kaprodi occupancy from positions table (ADR 0017).
     */
    public function getActiveUnitsWithLecturerRoleStatus(): array {
        $kajurMatch = Position::buildStructuralRoleSqlCondition('kajur', 'p.name');
        $sekjurMatch = Position::buildStructuralRoleSqlCondition('sekjur', 'p.name');
        $kaprodiMatch = Position::buildStructuralRoleSqlCondition('kaprodi', 'p.name');

        $stmt = $this->db->query("
            SELECT au.id, au.name, au.code, au.type, au.parent_id,
                   COALESCE((
                       SELECT p.lecturer_id
                       FROM positions p
                       WHERE p.academic_unit_id = au.id
                         AND p.lecturer_id IS NOT NULL
                         AND p.status IN ('definitif', 'plt')
                         AND {$kajurMatch}
                       LIMIT 1
                   ), 0) AS kajur_lecturer_id,
                   COALESCE((
                       SELECT p.lecturer_id
                       FROM positions p
                       WHERE p.academic_unit_id = au.id
                         AND p.lecturer_id IS NOT NULL
                         AND p.status IN ('definitif', 'plt')
                         AND {$sekjurMatch}
                       LIMIT 1
                   ), 0) AS sekjur_lecturer_id,
                   COALESCE((
                       SELECT p.lecturer_id
                       FROM positions p
                       WHERE p.academic_unit_id = au.id
                         AND p.lecturer_id IS NOT NULL
                         AND p.status IN ('definitif', 'plt')
                         AND {$kaprodiMatch}
                       LIMIT 1
                   ), 0) AS kaprodi_lecturer_id
            FROM {$this->table} au
            WHERE au.is_active = 1
            ORDER BY au.type ASC, au.name ASC
        ");
        $rows = $stmt->fetchAll() ?: [];
        foreach ($rows as &$row) {
            $row['has_kajur'] = ((int) ($row['kajur_lecturer_id'] ?? 0)) > 0 ? 1 : 0;
            $row['has_sekjur'] = ((int) ($row['sekjur_lecturer_id'] ?? 0)) > 0 ? 1 : 0;
            $row['has_kaprodi'] = ((int) ($row['kaprodi_lecturer_id'] ?? 0)) > 0 ? 1 : 0;
        }
        unset($row);
        return $rows;
    }

    /**
     * Active Jurusan cards with lecturer counts across homebase and multi-jurusan affiliations.
     */
    public function getActiveJurusanWithLecturerCount(): array {
        $stmt = $this->db->query("
            SELECT j.id, j.name, j.code,
                   COUNT(DISTINCT l.id) AS lecturer_count
            FROM {$this->table} j
            LEFT JOIN lecturers l ON
                l.academic_unit_id = j.id
                OR EXISTS (
                    SELECT 1
                    FROM lecturer_affiliations la
                    WHERE la.lecturer_id = l.id
                      AND la.academic_unit_id = j.id
                )
            WHERE j.type = 'jurusan' AND j.is_active = 1
            GROUP BY j.id, j.name, j.code
            ORDER BY j.name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Active units with an available slot for at least one Staff TU service category.
     */
    public function getAvailableStaffAssignmentUnits(): array {
        $stmt = $this->db->query("
            SELECT au.id, au.name, au.code, au.type, au.parent_id,
                   parent.name AS parent_name,
                   CASE WHEN au.type = 'jurusan'
                         AND au.admin_user_id IS NULL
                         AND NOT EXISTS (
                             SELECT 1 FROM staff st
                             WHERE st.academic_unit_id = au.id
                               AND st.service_category = 'Admin Jurusan'
                         ) THEN 1 ELSE 0 END AS available_admin_jurusan,
                   CASE WHEN au.type = 'prodi'
                         AND au.admin_user_id IS NULL
                         AND NOT EXISTS (
                             SELECT 1 FROM staff st
                             WHERE st.academic_unit_id = au.id
                               AND (st.service_category = 'Admin Prodi' OR st.service_category IS NULL OR st.service_category = '')
                         ) THEN 1 ELSE 0 END AS available_admin_prodi,
                   CASE WHEN au.type = 'jurusan'
                         AND NOT EXISTS (
                             SELECT 1 FROM staff st
                             WHERE st.academic_unit_id = au.id
                               AND st.service_category = 'Admin Keuangan'
                         ) THEN 1 ELSE 0 END AS available_admin_keuangan
            FROM {$this->table} au
            LEFT JOIN {$this->table} parent ON parent.id = au.parent_id
            WHERE au.is_active = 1
              AND (
                    (au.type = 'jurusan' AND (
                        (au.admin_user_id IS NULL AND NOT EXISTS (
                            SELECT 1 FROM staff st
                            WHERE st.academic_unit_id = au.id AND st.service_category = 'Admin Jurusan'
                        ))
                        OR NOT EXISTS (
                            SELECT 1 FROM staff st
                            WHERE st.academic_unit_id = au.id AND st.service_category = 'Admin Keuangan'
                        )
                    ))
                    OR (au.type = 'prodi' AND au.admin_user_id IS NULL AND NOT EXISTS (
                        SELECT 1 FROM staff st
                        WHERE st.academic_unit_id = au.id
                          AND (st.service_category = 'Admin Prodi' OR st.service_category IS NULL OR st.service_category = '')
                    ))
              )
            ORDER BY parent.name ASC, au.name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh jurusan beserta jumlah program studi terdaftarnya
     */
    public function getAllJurusanWithProdiCount(): array {
        $stmt = $this->db->query("
            SELECT j.*, 
                   COUNT(p.id) AS prodi_count
            FROM {$this->table} j
            LEFT JOIN {$this->table} p ON p.parent_id = j.id AND p.type = 'prodi'
            WHERE j.type = 'jurusan'
            GROUP BY j.id
            ORDER BY j.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    public function getActiveJurusanWithProdiCount(): array {
        $stmt = $this->db->query("
            SELECT j.id, j.name, j.code,
                   COUNT(DISTINCT p.id) AS prodi_count
            FROM {$this->table} j
            LEFT JOIN {$this->table} p ON p.parent_id = j.id AND p.type = 'prodi' AND p.is_active = 1
            WHERE j.type = 'jurusan' AND j.is_active = 1
            GROUP BY j.id, j.name, j.code
            ORDER BY j.name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh jurusan beserta jumlah prodi dan jumlah mahasiswa terdaftar
     */
    public function getAllJurusanWithStudentCount(): array {
        $stmt = $this->db->query("
            SELECT j.*,
                   COUNT(DISTINCT p.id) AS prodi_count,
                   COUNT(DISTINCT s.id) AS student_count
            FROM {$this->table} j
            LEFT JOIN {$this->table} p ON p.parent_id = j.id AND p.type = 'prodi' AND p.is_active = 1
            LEFT JOIN students s ON (s.academic_unit_id = p.id OR s.academic_unit_id = j.id)
            WHERE j.type = 'jurusan' AND j.is_active = 1
            GROUP BY j.id
            ORDER BY j.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil daftar prodi pada jurusan tertentu beserta jumlah mahasiswa
     */
    public function getProdisWithStudentCount(int $jurusanId): array {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COUNT(DISTINCT s.id) AS student_count
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN students s ON s.academic_unit_id = p.id
            WHERE p.parent_id = :jurusan_id AND p.type = 'prodi' AND p.is_active = 1
            GROUP BY p.id, j.name, j.code
            ORDER BY p.id ASC
        ");
        $stmt->execute(['jurusan_id' => $jurusanId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil program studi berdasarkan ID jurusan induk
     */
    public function getProdisByJurusan(int $jurusanId, bool $onlyActive = true): array {
        $activeFilter = $onlyActive ? ' AND p.is_active = 1' : '';
        $stmt = $this->db->prepare("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COALESCE(st.name, adm.name, NULL) AS admin_name,
                   u.email AS admin_email
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN users u ON p.admin_user_id = u.id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE p.parent_id = :jurusan_id AND p.type = 'prodi'{$activeFilter}
            ORDER BY p.id ASC
        ");
        $stmt->execute(['jurusan_id' => $jurusanId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh unit Jurusan afiliasi dosen (homebase utama + afiliasi tambahan)
     * yang berstatus aktif, diurutkan homebase utama terlebih dahulu.
     */
    public function getAffiliatedJurusansByLecturer(int $lecturerId): array {
        if ($lecturerId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT DISTINCT
                j.*,
                MAX(la.is_primary) AS is_primary
            FROM lecturer_affiliations la
            JOIN {$this->table} au ON au.id = la.academic_unit_id
            JOIN {$this->table} j ON j.id = CASE
                WHEN au.type = 'jurusan' THEN au.id
                ELSE au.parent_id
            END
            WHERE la.lecturer_id = :lecturer_id
              AND au.is_active = 1
              AND j.type = 'jurusan'
              AND j.is_active = 1
            GROUP BY j.id
            ORDER BY MAX(la.is_primary) DESC, j.name ASC, j.id ASC
        ");
        $stmt->execute(['lecturer_id' => $lecturerId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh program studi di seluruh jurusan
     */
    public function getAllProdis(): array {
        $stmt = $this->db->query("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COALESCE(st.name, adm.name, NULL) AS admin_name,
                   u.email AS admin_email
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN users u ON p.admin_user_id = u.id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE p.type = 'prodi'
            ORDER BY j.id ASC, p.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Tambah Jurusan Baru
     */
    public function createJurusan(array $data): int|string {
        $letterFormat = !empty($data['letter_format']) ? $data['letter_format'] : '{urut}/' . $data['code'] . '/{jenis}/{bulan}/{tahun}';
        return $this->create([
            'name'          => $data['name'],
            'code'          => strtoupper(trim($data['code'])),
            'type'          => 'jurusan',
            'parent_id'     => null,
            'letter_format' => $letterFormat,
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    /**
     * Update Jurusan
     */
    public function updateJurusan(int $id, array $data): bool {
        $updateData = [
            'name' => $data['name'],
            'code' => strtoupper(trim($data['code'])),
        ];
        if (isset($data['letter_format'])) {
            $updateData['letter_format'] = $data['letter_format'];
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = (int) $data['is_active'];
        }
        return $this->update($id, $updateData);
    }

    /**
     * Permanently remove a Jurusan and all data belonging to it and its Prodi.
     *
     * @return array{units: int, students: int, users: int, documents: int, templates: int, files_deleted: int, files_failed: int}|null
     */
    public function deleteJurusanPermanently(int $id): ?array {
        return $this->deleteUnitsPermanently($id, 'jurusan');
    }

    /**
     * Permanently remove one Prodi and its associated data without deleting its Jurusan.
     *
     * @return array{units: int, students: int, users: int, documents: int, templates: int, files_deleted: int, files_failed: int}|null
     */
    public function deleteProdiPermanently(int $id): ?array {
        return $this->deleteUnitsPermanently($id, 'prodi');
    }

    private function deleteUnitsPermanently(int $rootId, string $expectedType): ?array {
        if ($this->db === null) {
            throw new \RuntimeException('Koneksi database tidak tersedia.');
        }

        if ($this->db->inTransaction()) {
            throw new \RuntimeException('Penghapusan unit harus dijalankan di luar transaksi lain.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                SELECT id, type, name, parent_id
                FROM {$this->table}
                WHERE id = :id AND type = :type
                FOR UPDATE
            ");
            $stmt->execute(['id' => $rootId, 'type' => $expectedType]);
            $root = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$root) {
                $this->db->commit();
                return null;
            }

            $unitIds = [$rootId];
            if ($expectedType === 'jurusan') {
                $stmt = $this->db->prepare("
                    SELECT id
                    FROM {$this->table}
                    WHERE parent_id = :id AND type = 'prodi'
                    FOR UPDATE
                ");
                $stmt->execute(['id' => $rootId]);
                $unitIds = array_merge($unitIds, array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN)));
            }

            $unitMarks = implode(', ', array_fill(0, count($unitIds), '?'));
            $unitParams = $unitIds;
            $userSql = "
                SELECT user_id FROM students WHERE academic_unit_id IN ({$unitMarks})
                UNION
                SELECT user_id FROM lecturers WHERE academic_unit_id IN ({$unitMarks})
                UNION
                SELECT l.user_id
                FROM lecturers l
                JOIN lecturer_affiliations la ON la.lecturer_id = l.id
                WHERE la.academic_unit_id IN ({$unitMarks})
                  AND la.is_primary = 1
                UNION
                SELECT user_id FROM staff WHERE academic_unit_id IN ({$unitMarks})
                UNION
                SELECT u.id
                FROM academic_units au
                JOIN users u ON u.id = au.admin_user_id AND u.role = 'staff_tu'
                WHERE au.id IN ({$unitMarks})
            ";
            $stmt = $this->db->prepare("SELECT DISTINCT user_id FROM ({$userSql}) linked_users WHERE user_id IS NOT NULL");
            $stmt->execute(array_merge($unitParams, $unitParams, $unitParams, $unitParams, $unitParams));
            $userIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));

            $userMarks = $this->idPlaceholders($userIds);
            $userParams = $userIds;
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM students WHERE academic_unit_id IN ({$unitMarks})");
            $stmt->execute($unitParams);
            $studentCount = (int) $stmt->fetchColumn();

            $stmt = $this->db->prepare("
                SELECT id
                FROM document_types
                WHERE academic_unit_id IN ({$unitMarks})
            ");
            $stmt->execute($unitParams);
            $typeIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
            $typeMarks = $this->idPlaceholders($typeIds);

            $stmt = $this->db->prepare("
                SELECT d.id
                FROM documents d
                WHERE d.applicant_academic_unit_id IN ({$unitMarks})
                   OR d.document_type_id IN ({$typeMarks})
                   OR d.created_by IN ({$userMarks})
                   OR d.applicant_user_id IN ({$userMarks})
                   OR EXISTS (
                       SELECT 1 FROM document_approval_steps das
                       WHERE das.document_id = d.id AND das.approver_user_id IN ({$userMarks})
                   )
                   OR EXISTS (
                       SELECT 1 FROM signatures sig
                       WHERE sig.document_id = d.id AND sig.user_id IN ({$userMarks})
                   )
                   OR EXISTS (
                       SELECT 1 FROM document_versions dv
                       WHERE dv.document_id = d.id AND dv.uploaded_by IN ({$userMarks})
                   )
                   OR EXISTS (
                       SELECT 1 FROM letter_numbers ln
                       WHERE ln.document_id = d.id
                         AND (ln.academic_unit_id IN ({$unitMarks}) OR ln.allocated_by IN ({$userMarks}))
                   )
                FOR UPDATE
            ");
            $stmt->execute(array_merge(
                $unitParams,
                $typeIds,
                $userParams,
                $userParams,
                $userParams,
                $userParams,
                $userParams,
                $unitParams,
                $userParams
            ));
            $documentIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
            $documentMarks = $this->idPlaceholders($documentIds);

            $stmt = $this->db->prepare("
                SELECT dt.id
                FROM document_templates dt
                WHERE dt.academic_unit_id IN ({$unitMarks})
                   OR dt.document_type_id IN ({$typeMarks})
                   OR dt.uploaded_by IN ({$userMarks})
                   OR EXISTS (
                       SELECT 1 FROM document_template_versions dtv
                       WHERE dtv.template_id = dt.id AND dtv.uploaded_by IN ({$userMarks})
                   )
                FOR UPDATE
            ");
            $stmt->execute(array_merge($unitParams, $typeIds, $userParams, $userParams));
            $templateIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
            $templateMarks = $this->idPlaceholders($templateIds);

            $stmt = $this->db->prepare("
                SELECT id
                FROM permintaan_dosen
                WHERE document_type_id IN ({$typeMarks})
                   OR requester_id IN ({$userMarks})
                   OR assigned_staff_id IN ({$userMarks})
                   OR related_document_id IN ({$documentMarks})
                FOR UPDATE
            ");
            $stmt->execute(array_merge($typeIds, $userParams, $userParams, $documentIds));
            $requestIds = array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
            $requestMarks = $this->idPlaceholders($requestIds);

            $filePaths = $this->collectStoredFilePaths(
                $unitIds,
                $typeIds,
                $userIds,
                $documentIds,
                $templateIds,
                $requestIds
            );

            $this->deleteRows('letter_numbers', 'document_id', $documentIds);
            $this->deleteRows('letter_numbers', 'academic_unit_id', $unitIds);
            $this->deleteRows('letter_numbers', 'allocated_by', $userIds);
            $this->deleteRows('permintaan_dosen', 'id', $requestIds);
            $this->deleteRows('document_templates', 'id', $templateIds);
            $this->deleteRows('documents', 'id', $documentIds);
            $this->deleteRows('document_types', 'id', $typeIds);
            $this->deleteRows('positions', 'academic_unit_id', $unitIds);
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', true)");
            try {
                $this->deleteRows('audit_logs', 'academic_unit_id', $unitIds);
                $this->deleteRows('audit_logs', 'document_id', $documentIds);
                $this->deleteRows('audit_logs', 'user_id', $userIds);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', true)");
            }
            $this->deleteRows('admin_import_batches', 'created_by', $userIds);
            $this->deleteRows('user_signature_credentials', 'user_id', $userIds);
            $this->deleteRows('students', 'user_id', $userIds);
            $this->deleteRows('lecturer_affiliations', 'academic_unit_id', $unitIds);
            $this->deleteRows('lecturers', 'user_id', $userIds);
            $this->deleteRows('staff', 'user_id', $userIds);
            $this->deleteRows('users', 'id', $userIds);
            $this->deleteRows('academic_units', 'id', array_reverse($unitIds));

            $this->db->commit();

            try {
                [$filesDeleted, $filesFailed] = $this->removeUnreferencedStoredFiles($filePaths);
            } catch (\Throwable $e) {
                error_log('[AcademicUnit::deleteUnitsPermanently] Storage cleanup failed: ' . $e->getMessage());
                $filesDeleted = 0;
                $filesFailed = count($filePaths);
            }

            return [
                'units' => count($unitIds),
                'students' => $studentCount,
                'users' => count($userIds),
                'documents' => count($documentIds),
                'templates' => count($templateIds),
                'files_deleted' => $filesDeleted,
                'files_failed' => $filesFailed,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function idPlaceholders(array $ids): string {
        return $ids === [] ? 'NULL' : implode(', ', array_fill(0, count($ids), '?'));
    }

    private function deleteRows(string $table, string $column, array $ids): void {
        if ($ids === []) {
            return;
        }
        $marks = $this->idPlaceholders($ids);
        $stmt = $this->db->prepare("DELETE FROM {$table} WHERE {$column} IN ({$marks})");
        $stmt->execute($ids);
    }

    private function collectStoredFilePaths(
        array $unitIds,
        array $typeIds,
        array $userIds,
        array $documentIds,
        array $templateIds,
        array $requestIds
    ): array {
        $unitMarks = $this->idPlaceholders($unitIds);
        $typeMarks = $this->idPlaceholders($typeIds);
        $userMarks = $this->idPlaceholders($userIds);
        $documentMarks = $this->idPlaceholders($documentIds);
        $templateMarks = $this->idPlaceholders($templateIds);
        $requestMarks = $this->idPlaceholders($requestIds);
        $sql = "
            SELECT file_path FROM documents WHERE id IN ({$documentMarks}) AND file_path IS NOT NULL
            UNION SELECT file_path FROM document_versions WHERE document_id IN ({$documentMarks})
            UNION SELECT file_path FROM document_templates WHERE id IN ({$templateMarks})
            UNION SELECT file_path FROM document_template_versions WHERE template_id IN ({$templateMarks})
            UNION SELECT sent_file_path FROM permintaan_dosen WHERE id IN ({$requestMarks}) AND sent_file_path IS NOT NULL
            UNION SELECT file_path FROM lampiran_permintaan_dosen WHERE request_id IN ({$requestMarks})
        ";
        $params = array_merge($documentIds, $documentIds, $templateIds, $templateIds, $requestIds, $requestIds);
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_values(array_unique(array_filter(array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN)))));
    }

    private function removeUnreferencedStoredFiles(array $filePaths): array {
        $deleted = 0;
        $failed = 0;
        $referenceSql = "
            SELECT COUNT(*) FROM (
                SELECT file_path AS path FROM documents WHERE file_path = :path1
                UNION ALL SELECT file_path FROM document_versions WHERE file_path = :path2
                UNION ALL SELECT file_path FROM document_templates WHERE file_path = :path3
                UNION ALL SELECT file_path FROM document_template_versions WHERE file_path = :path4
                UNION ALL SELECT sent_file_path FROM permintaan_dosen WHERE sent_file_path = :path5
                UNION ALL SELECT file_path FROM lampiran_permintaan_dosen WHERE file_path = :path6
            ) remaining_files
        ";
        $referenceStmt = $this->db->prepare($referenceSql);
        $allowedRoots = [
            BASE_PATH . '/public/storage',
            BASE_PATH . '/storage',
            BASE_PATH . '/public/uploads/permintaan_dosen',
        ];
        $resolvedRoots = array_values(array_filter(array_map('realpath', $allowedRoots)));

        foreach ($filePaths as $filePath) {
            $referenceStmt->execute([
                'path1' => $filePath,
                'path2' => $filePath,
                'path3' => $filePath,
                'path4' => $filePath,
                'path5' => $filePath,
                'path6' => $filePath,
            ]);
            if ((int) $referenceStmt->fetchColumn() > 0) {
                continue;
            }

            $relativePath = ltrim(str_replace('\\', '/', $filePath), '/');
            $candidates = [
                BASE_PATH . '/' . $relativePath,
                BASE_PATH . '/public/' . $relativePath,
                BASE_PATH . '/storage/' . $relativePath,
            ];
            foreach (array_unique($candidates) as $candidate) {
                $resolvedFile = realpath($candidate);
                if ($resolvedFile === false || !is_file($resolvedFile)) {
                    continue;
                }

                $isAllowed = false;
                foreach ($resolvedRoots as $root) {
                    $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                    if (str_starts_with(strtolower($resolvedFile), strtolower($prefix))) {
                        $isAllowed = true;
                        break;
                    }
                }
                if (!$isAllowed) {
                    continue;
                }

                if (@unlink($resolvedFile)) {
                    $deleted++;
                } else {
                    $failed++;
                }
            }
        }

        return [$deleted, $failed];
    }

    /**
     * Tambah Program Studi Baru
     */
    public function createProdi(array $data): int|string {
        $parent = $this->find((int)$data['parent_id']);
        $letterFormat = $parent['letter_format'] ?? ('{urut}/' . ($parent['code'] ?? 'UNIT') . '/{jenis}/{bulan}/{tahun}');

        return $this->create([
            'name'          => $data['name'],
            'code'          => strtoupper(trim($data['code'])),
            'type'          => 'prodi',
            'parent_id'     => (int) $data['parent_id'],
            'degree_level'  => $data['degree_level'] ?? 'D4',
            'admin_user_id' => null,
            'letter_format' => $letterFormat,
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    /**
     * Update Program Studi
     */
    public function updateProdi(int $id, array $data): bool {
        $updateData = [
            'name'          => $data['name'],
            'code'          => strtoupper(trim($data['code'])),
            'parent_id'     => (int) $data['parent_id'],
            'degree_level'  => $data['degree_level'] ?? 'D4',
        ];
        if (isset($data['is_active'])) {
            $updateData['is_active'] = (int) $data['is_active'];
        }
        return $this->update($id, $updateData);
    }
}
