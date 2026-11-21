<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentTemplate extends Model {
    protected string $table = 'document_templates';

    /**
     * Mengambil template dokumen yang aktif untuk unit akademik mahasiswa.
     * Mengisolasi data berdasarkan unit akademik (Boxing Jurusan).
     */
    public function getTemplatesForUser(int $academicUnitId, ?string $search = null, ?string $category = null): array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS type_category,
                   dty.review_scope,
                   dty.requires_letter_number,
                   dty.description AS type_description,
                   COALESCE(su.name, lu.name, stu.name, 'Admin') AS uploader_name,
                   COALESCE(au.name, 'Semua Prodi') AS unit_name
            FROM {$this->table} dt
            JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN students su ON su.user_id = u.id
            LEFT JOIN lecturers lu ON lu.user_id = u.id
            LEFT JOIN staff stu ON stu.user_id = u.id
            LEFT JOIN academic_units student_unit ON student_unit.id = :student_unit_id
            WHERE dt.is_active = 1
              AND dty.is_active = 1
              AND (
                  dt.academic_unit_id IS NULL
                  OR dt.academic_unit_id = 1
                  OR dt.academic_unit_id = student_unit.id
                  OR (student_unit.type = 'prodi' AND dt.academic_unit_id = student_unit.parent_id)
              )
              AND (
                  dty.academic_unit_id IS NULL
                  OR dty.academic_unit_id = 1
                  OR dty.academic_unit_id = student_unit.id
                  OR (student_unit.type = 'prodi' AND dty.academic_unit_id = student_unit.parent_id)
              )
        ";

        $params = ['student_unit_id' => $academicUnitId];

        if (!empty($search)) {
            $sql .= " AND (dt.name LIKE :search_name OR dt.description LIKE :search_desc)";
            $params['search_name'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
        }

        if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
            $sql .= " AND (dty.category = :category OR dt.name LIKE :cat_search)";
            $params['category'] = $category;
            $params['cat_search'] = "%{$category}%";
        }

        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $typeIds = array_values(array_unique(array_filter(array_map(
            static fn (array $row): int => (int) ($row['document_type_id'] ?? 0),
            $rows
        ))));
        $routesByType = [];
        if ($typeIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($typeIds), '?'));
            $routeStmt = $this->db->prepare("
                SELECT document_type_id, role_type, role_label, action_type
                FROM approval_routes
                WHERE document_type_id IN ({$placeholders})
                ORDER BY document_type_id ASC, step_order ASC
            ");
            $routeStmt->execute($typeIds);
            foreach ($routeStmt->fetchAll() as $route) {
                if ($route['role_type'] !== 'staff_tu') {
                    $routesByType[(int) $route['document_type_id']][] = [
                        'label' => $route['role_label'],
                        'badge' => $route['action_type'] === 'sign' ? 'Tanda Tangan' : 'ACC',
                    ];
                }
            }
        }

        foreach ($rows as &$row) {
            $row['approval_flow_steps'] = $routesByType[(int) ($row['document_type_id'] ?? 0)] ?? [];
            if ($row['approval_flow_steps'] === [] && ($row['review_scope'] ?? 'prodi') !== 'dosen') {
                $row['approval_flow_steps'] = [
                    ['label' => 'Kajur', 'badge' => 'Tanda Tangan'],
                    ['label' => 'Kaprodi', 'badge' => 'ACC'],
                ];
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Memetakan nama/kategori template menjadi kategori badge untuk antarmuka.
     */
    public static function resolveCategoryBadge(string $name, ?string $typeCategory = null): string {
        $n = strtolower($name);
        if (str_contains($n, 'magang')) {
            return 'Magang';
        }
        if (str_contains($n, 'undangan') || str_contains($n, 'narasumber')) {
            return 'Undangan';
        }
        if (str_contains($n, 'peminjaman') || str_contains($n, 'laboratorium') || str_contains($n, 'ruang')) {
            return 'Peminjaman';
        }
        if (str_contains($n, 'kegiatan') || str_contains($n, 'lomba') || str_contains($n, 'mbkm')) {
            return 'Kegiatan';
        }
        if (str_contains($n, 'nota') || str_contains($n, 'internal')) {
            return 'Internal';
        }
        if (str_contains($n, 'cuti') || str_contains($n, 'aktif') || str_contains($n, 'akademik') || str_contains($n, 'pkl') || str_contains($n, 'ta')) {
            return 'Akademik';
        }
        if (!empty($typeCategory)) {
            $tc = strtolower($typeCategory);
            if ($tc === 'pejabat') return 'Akademik';
            if ($tc === 'langsung_dosen') return 'Akademik';
            if ($tc === 'tanda_tangan_mandiri') return 'Akademik';
        }
        return 'Umum';
    }

    /**
     * Mengambil daftar master template surat untuk Staff TU dari database permanen.
     */
    public function getStaffTemplates(?string $search = null, ?string $category = null, ?int $unitId = null): array {
        $sql = "
            SELECT dt.*,
                   dty.name AS document_type_name,
                   dty.category AS document_type_category,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Staf TU') AS uploader_name,
                   COALESCE(au.name, 'Semua Unit') AS unit_name,
                   dtv.id AS current_version_id,
                   dtv.version_string,
                   dtv.file_name AS version_file_name,
                   dtv.file_size_kb,
                   dtv.created_at AS version_created_at
            FROM {$this->table} dt
            LEFT JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            LEFT JOIN lecturers lt ON lt.user_id = u.id
            LEFT JOIN students stu ON stu.user_id = u.id
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id AND dtv.is_active = 1
            WHERE dt.is_active = 1
        ";

        $params = [];
        if ($unitId !== null && $unitId > 0) {
            $sql .= " AND (dt.academic_unit_id IS NULL OR dt.academic_unit_id = :unit_id OR dt.academic_unit_id = 1)";
            $params['unit_id'] = $unitId;
        }

        if (!empty($search)) {
            $sql .= " AND (dt.name LIKE :search_name OR dt.description LIKE :search_desc OR dt.file_path LIKE :search_file)";
            $params['search_name'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
            $params['search_file'] = "%{$search}%";
        }

        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $items = [];
        foreach ($rows as $row) {
            $catBadge = self::resolveCategoryBadge((string)$row['name'], (string)($row['document_type_category'] ?? ''));

            if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
                if (strtolower($catBadge) !== strtolower($category)) {
                    continue;
                }
            }

            $fileName = $row['version_file_name'] ?: basename((string)$row['file_path']);
            $verString = $row['version_string'] ?: ('v' . ($row['version'] ?? 1) . '.0');
            $updatedDate = DocumentTemplateVersion::formatIndonesianDate($row['version_created_at'] ?? $row['updated_at'] ?? $row['created_at']);

            $items[] = [
                'id'                   => (int) $row['id'],
                'document_type_id'     => (int) $row['document_type_id'],
                'name'                 => $row['name'],
                'category_badge'       => $catBadge,
                'is_new'               => false,
                'file_name'            => $fileName,
                'file_path'            => $row['file_path'],
                'version'              => $verString,
                'version_number'       => (int) ($row['version'] ?? 1),
                'current_version_id'   => !empty($row['current_version_id']) ? (int) $row['current_version_id'] : null,
                'placeholders_count'   => 3,
                'updated_at_formatted' => $updatedDate,
                'uploader_name'        => $row['uploader_name'],
                'is_active'            => (int) ($row['is_active'] ?? 1),
            ];
        }

        return $items;
    }

    /**
     * Mengambil riwayat versi template dokumen.
     */
    public function getVersions(int $templateId): array {
        $verModel = new DocumentTemplateVersion();
        return $verModel->getVersionsByTemplateId($templateId);
    }

    public function getActiveTemplateIdByDocumentType(int $documentTypeId): ?int {
        $stmt = $this->db->prepare("
            SELECT id
            FROM {$this->table}
            WHERE document_type_id = :document_type_id
              AND is_active = 1
            ORDER BY updated_at DESC, id DESC
            LIMIT 1
        ");
        $stmt->execute(['document_type_id' => $documentTypeId]);
        $templateId = $stmt->fetchColumn();

        return $templateId !== false ? (int) $templateId : null;
    }

    /**
     * Mengambil detail template berdasarkan ID.
     */
    public function getDetailsById(int $id, ?int $academicUnitId = null): ?array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS type_category,
                   dty.review_scope,
                   dty.requires_letter_number,
                   dty.description AS type_description,
                   dty.editable_rules AS type_editable_rules,
                   dty.restricted_rules AS type_restricted_rules,
                   dty.format_rules AS type_format_rules,
                   dty.system_placeholders AS type_system_placeholders,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Admin') AS uploader_name,
                   COALESCE(type_unit.name, au.name, 'Semua Prodi') AS unit_name,
                   dtv.id AS current_version_id,
                   dtv.version_string,
                   dtv.file_name AS version_file_name,
                   dtv.file_size_kb,
                   dtv.system_placeholders AS version_system_placeholders
            FROM {$this->table} dt
            LEFT JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN academic_units type_unit ON dty.academic_unit_id = type_unit.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            LEFT JOIN lecturers lt ON lt.user_id = u.id
            LEFT JOIN students stu ON stu.user_id = u.id
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id AND dtv.is_active = 1
        ";
        $params = ['id' => $id];
        if ($academicUnitId !== null && $academicUnitId > 0) {
            $sql .= "
                LEFT JOIN academic_units student_unit ON student_unit.id = :student_unit_id
                WHERE dt.id = :id
                  AND dt.is_active = 1
                  AND dty.is_active = 1
                  AND (
                      dt.academic_unit_id IS NULL
                      OR dt.academic_unit_id = 1
                      OR dt.academic_unit_id = student_unit.id
                      OR (student_unit.type = 'prodi' AND dt.academic_unit_id = student_unit.parent_id)
                  )
                  AND (
                      dty.academic_unit_id IS NULL
                      OR dty.academic_unit_id = 1
                      OR dty.academic_unit_id = student_unit.id
                      OR (student_unit.type = 'prodi' AND dty.academic_unit_id = student_unit.parent_id)
                  )
            ";
            $params['student_unit_id'] = $academicUnitId;
        } else {
            $sql .= " WHERE dt.id = :id";
        }
        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        if (!$result) {
            return null;
        }

        $result['id'] = (int) $result['id'];
        $result['version_number'] = (int) ($result['version'] ?? 1);
        $result['current_version_id'] = !empty($result['current_version_id']) ? (int) $result['current_version_id'] : null;
        $result['file_name'] = $result['version_file_name'] ?: basename((string)$result['file_path']);
        $result['version'] = $result['version_string'] ?: ('v' . $result['version_number'] . '.0');
        $result['category_badge'] = self::resolveCategoryBadge((string)$result['name'], (string)($result['type_category'] ?? ''));
        foreach ([
            'editable_rules' => 'type_editable_rules',
            'restricted_rules' => 'type_restricted_rules',
            'format_rules' => 'type_format_rules',
        ] as $key => $source) {
            $decoded = json_decode((string) ($result[$source] ?? ''), true);
            $result[$key] = is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
        }
        $markers = null;
        foreach (['version_system_placeholders', 'system_placeholders', 'type_system_placeholders'] as $source) {
            $decoded = json_decode((string) ($result[$source] ?? ''), true);
            if (is_array($decoded)) {
                $markers = $decoded;
                break;
            }
        }
        $result['system_placeholders'] = is_array($markers)
            ? array_values(array_filter(array_map('strval', $markers)))
            : [];
        $routeStmt = $this->db->prepare("
            SELECT ar.role_type, ar.role_label, ar.action_type, COALESCE(l.name, st.name) AS approver_name
            FROM approval_routes ar
            LEFT JOIN lecturers l ON l.user_id = ar.assigned_user_id
            LEFT JOIN staff st ON st.user_id = ar.assigned_user_id
            WHERE ar.document_type_id = :document_type_id
            ORDER BY ar.step_order ASC
        ");
        $routeStmt->execute(['document_type_id' => (int) ($result['document_type_id'] ?? 0)]);
        $result['approval_steps'] = [];
        foreach ($routeStmt->fetchAll() as $route) {
            if ($route['role_type'] === 'staff_tu'
                && !in_array((string) ($result['review_scope'] ?? 'prodi'), ['prodi', 'jurusan', 'keuangan'], true)) {
                continue;
            }
            $result['approval_steps'][] = [
                'label' => $route['role_type'] === 'staff_tu'
                    ? match ((string) ($result['review_scope'] ?? 'prodi')) {
                        'jurusan' => 'Admin Jurusan',
                        'keuangan' => 'Admin Keuangan',
                        default => 'Admin Prodi',
                    }
                    : $route['role_label'],
                'sub' => trim((string) ($route['approver_name'] ?? '')) !== ''
                    ? $route['approver_name']
                    : 'Nama belum ditentukan',
                'badge' => $route['role_type'] === 'staff_tu'
                    ? 'Periksa'
                    : ($route['action_type'] === 'sign' ? 'Tanda Tangan' : 'ACC'),
            ];
        }
        if ($result['approval_steps'] === [] && ($result['review_scope'] ?? 'prodi') !== 'dosen') {
            $reviewScope = (string) ($result['review_scope'] ?? 'prodi');
            $result['approval_steps'] = in_array($reviewScope, ['prodi', 'jurusan', 'keuangan'], true)
                ? [[
                    'label' => match ($reviewScope) {
                        'jurusan' => 'Admin Jurusan',
                        'keuangan' => 'Admin Keuangan',
                        default => 'Admin Prodi',
                    },
                    'badge' => 'Periksa',
                    'sub' => 'Nama belum ditentukan',
                ]]
                : [];
            $result['approval_steps'][] = ['label' => 'Kajur', 'sub' => 'Nama belum ditentukan', 'badge' => 'Tanda Tangan'];
            $result['approval_steps'][] = ['label' => 'Kaprodi', 'sub' => 'Nama belum ditentukan', 'badge' => 'ACC'];
        }

        return $result;
    }

    /**
     * Membuat template master baru beserta versi perdananya (v1.0).
     */
    public function createTemplate(array $data): int {
        $this->db->beginTransaction();
        try {
            $name = (string) $data['name'];
            $docTypeId = (int) ($data['document_type_id'] ?? 1);
            $academicUnitId = isset($data['academic_unit_id']) ? (int) $data['academic_unit_id'] : null;
            $description = (string) ($data['description'] ?? '');
            $filePath = (string) ($data['file_path'] ?? 'storage/templates/' . basename($name) . '.docx');
            $uploadedBy = (int) ($data['uploaded_by'] ?? (auth_user()['id'] ?? 1));
            $fileName = (string) ($data['file_name'] ?? basename($filePath));
            $fileSizeKb = (int) ($data['file_size_kb'] ?? 45);
            $systemPlaceholders = isset($data['system_placeholders']) ? (string) $data['system_placeholders'] : null;

            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} (
                    document_type_id, academic_unit_id, name, description, file_path,
                    version, uploaded_by, is_active, created_at, updated_at
                ) VALUES (
                    :doc_type_id, :unit_id, :name, :description, :file_path,
                    1, :uploaded_by, 1, NOW(), NOW()
                )
            ");
            $stmt->execute([
                'doc_type_id' => $docTypeId,
                'unit_id'     => $academicUnitId,
                'name'        => $name,
                'description' => $description,
                'file_path'   => $filePath,
                'uploaded_by' => $uploadedBy,
            ]);

            $templateId = (int) $this->db->lastInsertId();

            // Masukkan versi v1.0 aktif perdana
            $stmtVer = $this->db->prepare("
                INSERT INTO document_template_versions (
                    template_id, version_string, version_number, file_path, file_name,
                    file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
                ) VALUES (
                    :template_id, 'v1.0', 1, :file_path, :file_name,
                    :file_size_kb, :notes, :system_placeholders, 1, :uploaded_by, NOW()
                )
            ");
            $stmtVer->execute([
                'template_id'  => $templateId,
                'file_path'    => $filePath,
                'file_name'    => $fileName,
                'file_size_kb' => $fileSizeKb,
                'notes'        => $data['change_notes'] ?? 'Versi rilis perdana',
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'  => $uploadedBy,
            ]);

            $this->db->commit();
            return $templateId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Mengaktifkan versi tertentu sebagai template aktif berjalan.
     */
    public function activateVersion(int $templateId, int $versionId): bool {
        $this->db->beginTransaction();
        try {
            // 1. Ambil detail versi target
            $stmtFind = $this->db->prepare("
                SELECT * FROM document_template_versions
                WHERE id = :vid AND template_id = :tid
                LIMIT 1
            ");
            $stmtFind->execute(['vid' => $versionId, 'tid' => $templateId]);
            $ver = $stmtFind->fetch();
            if (!$ver) {
                $this->db->rollBack();
                return false;
            }

            // 2. Nonaktifkan seluruh versi untuk template ini
            $stmtDeactivate = $this->db->prepare("
                UPDATE document_template_versions
                SET is_active = 0
                WHERE template_id = :tid
            ");
            $stmtDeactivate->execute(['tid' => $templateId]);

            // 3. Aktifkan versi yang dipilih
            $stmtActivate = $this->db->prepare("
                UPDATE document_template_versions
                SET is_active = 1
                WHERE id = :vid AND template_id = :tid
            ");
            $stmtActivate->execute(['vid' => $versionId, 'tid' => $templateId]);

            // 4. Perbarui pointer versi aktif pada master document_templates
            $stmtUpdateMaster = $this->db->prepare("
                UPDATE {$this->table}
                SET file_path = :file_path,
                    version = :version_number,
                    updated_at = NOW()
                WHERE id = :tid
            ");
            $stmtUpdateMaster->execute([
                'file_path'      => $ver['file_path'],
                'version_number' => $ver['version_number'],
                'tid'            => $templateId,
            ]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
