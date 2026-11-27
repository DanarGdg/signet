<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentTemplate extends Model {
    protected string $table = 'document_templates';

    public const BADGE_MAGANG = 'Magang';
    public const BADGE_UNDANGAN = 'Undangan';
    public const BADGE_PEMINJAMAN = 'Peminjaman';
    public const BADGE_KEGIATAN = 'Kegiatan';
    public const BADGE_INTERNAL = 'Internal';
    public const BADGE_KETERANGAN = 'Keterangan';
    public const BADGE_AKADEMIK = 'Akademik';
    public const BADGE_UMUM = 'Umum';

    /**
     * Pilihan pill filter kategori fungsional pada katalog /templates Mahasiswa.
     *
     * @return array<string, string>
     */
    public static function getStudentCatalogFilterOptions(): array {
        return [
            'semua'      => 'Semua',
            'magang'     => self::BADGE_MAGANG,
            'keterangan' => self::BADGE_KETERANGAN,
            'kegiatan'   => self::BADGE_KEGIATAN,
            'akademik'   => self::BADGE_AKADEMIK,
        ];
    }

    /**
     * Pilihan dropdown filter kategori fungsional pada daftar /staff/templates Staff TU.
     *
     * @return string[]
     */
    public static function getStaffCatalogFilterOptions(): array {
        return [
            'Semua',
            self::BADGE_PEMINJAMAN,
            self::BADGE_UNDANGAN,
            self::BADGE_KEGIATAN,
            self::BADGE_INTERNAL,
            self::BADGE_AKADEMIK,
            self::BADGE_KETERANGAN,
            self::BADGE_MAGANG,
        ];
    }

    /**
     * Mengambil template dokumen yang aktif untuk unit akademik mahasiswa.
     * Mengisolasi data berdasarkan unit akademik (Boxing Jurusan).
     */
    public function getTemplatesForUser(int $academicUnitId, ?string $search = null, ?string $categoryBadge = null): array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS category,
                   dty.category AS type_category,
                   dty.review_scope,
                   dty.requires_letter_number,
                   dty.editable_rules,
                   dty.restricted_rules,
                   dty.format_rules,
                   dty.system_placeholders,
                   COALESCE(su.name, lu.name, stu.name, 'Admin') AS uploader_name,
                   COALESCE(au.name, 'Semua Prodi') AS unit_name,
                   au.type AS academic_unit_type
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

        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $normalizedBadgeFilter = strtolower(trim((string) ($categoryBadge ?? '')));
        $filterByBadge = $normalizedBadgeFilter !== '' && $normalizedBadgeFilter !== 'semua';

        $filtered = [];
        $docTypeIds = [];
        foreach ($rows as $row) {
            $badge = self::resolveCategoryBadge(
                (string) ($row['name'] ?? ''),
                DocumentType::resolveCategory($row)
            );
            if ($filterByBadge && strtolower($badge) !== $normalizedBadgeFilter) {
                continue;
            }
            $row['category_badge'] = $badge;
            $docTypeId = (int) ($row['document_type_id'] ?? 0);
            if ($docTypeId > 0) {
                $docTypeIds[$docTypeId] = $docTypeId;
            }
            $filtered[] = $row;
        }

        if ($filtered === []) {
            return [];
        }

        $routeLabelsByType = (new DocumentType())->getNonStaffApprovalRouteLabelsByTypeIds(array_values($docTypeIds));
        foreach ($filtered as &$row) {
            $docTypeId = (int) ($row['document_type_id'] ?? 0);
            $row = self::enrichCatalogRow($row, $routeLabelsByType[$docTypeId] ?? []);
        }
        unset($row);

        return $filtered;
    }

    /**
     * Melengkapi satu baris template katalog dengan badge kategori fungsional dan
     * daftar langkah ALUR PENGESAHAN berbasis database.
     *
     * @param array<string, mixed> $row
     * @param string[] $routeLabels
     * @return array<string, mixed>
     */
    public static function enrichCatalogRow(array $row, array $routeLabels = []): array {
        if (empty($row['category_badge'])) {
            $row['category_badge'] = self::resolveCategoryBadge(
                (string) ($row['name'] ?? ''),
                DocumentType::resolveCategory($row)
            );
        }
        if (!isset($row['approval_flow_steps']) || !is_array($row['approval_flow_steps'])) {
            $row['approval_flow_steps'] = DocumentType::resolveDefaultFlowStepLabels($row, $routeLabels);
        }
        return $row;
    }

    /**
     * Memetakan nama/kategori template menjadi kategori badge fungsional untuk antarmuka.
     */
    public static function resolveCategoryBadge(string $name, ?string $typeCategory = null): string {
        $n = strtolower($name);
        if (str_contains($n, 'magang')) {
            return self::BADGE_MAGANG;
        }
        if (str_contains($n, 'undangan') || str_contains($n, 'narasumber')) {
            return self::BADGE_UNDANGAN;
        }
        if (str_contains($n, 'peminjaman') || str_contains($n, 'laboratorium') || str_contains($n, 'ruang')) {
            return self::BADGE_PEMINJAMAN;
        }
        if (str_contains($n, 'kegiatan') || str_contains($n, 'lomba') || str_contains($n, 'mbkm')) {
            return self::BADGE_KEGIATAN;
        }
        if (str_contains($n, 'nota') || str_contains($n, 'internal')) {
            return self::BADGE_INTERNAL;
        }
        if (str_contains($n, 'keterangan')) {
            return self::BADGE_KETERANGAN;
        }
        if (str_contains($n, 'cuti') || str_contains($n, 'aktif') || str_contains($n, 'akademik') || str_contains($n, 'pkl') || str_contains($n, 'ta')) {
            return self::BADGE_AKADEMIK;
        }
        if (!empty($typeCategory)) {
            $tc = strtolower($typeCategory);
            if (in_array($tc, [
                DocumentType::CATEGORY_PEJABAT,
                DocumentType::CATEGORY_LANGSUNG_DOSEN,
                DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI,
            ], true)) {
                return self::BADGE_AKADEMIK;
            }
        }
        return self::BADGE_UMUM;
    }

    /**
     * Menyusun subjudul dinamis untuk kartu Alur Dokumen berdasarkan kategori,
     * lingkup pemeriksaan, dan Unit Akademik pemilik tanpa mengulang prefiks unit.
     */
    public static function resolveFlowSubtitle(array $template): string {
        $category = DocumentType::resolveCategory($template);
        if ($category === DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI) {
            return 'Tanda tangan mandiri oleh Anda';
        }
        if ($category === DocumentType::CATEGORY_LANGSUNG_DOSEN) {
            return 'Dosen tujuan dipilih saat pengajuan';
        }

        $reviewScope = strtolower(trim((string) ($template['review_scope'] ?? '')));
        $unitType = strtolower(trim((string) ($template['academic_unit_type'] ?? '')));
        $unitName = trim((string) ($template['academic_unit_name'] ?? $template['unit_name'] ?? ''));

        $isGenericUnit = $unitName === ''
            || in_array(strtolower($unitName), ['semua prodi', 'semua unit'], true);

        if ($isGenericUnit) {
            return match ($reviewScope) {
                DocumentType::REVIEW_SCOPE_JURUSAN => 'Sesuai pengaturan Jurusan',
                DocumentType::REVIEW_SCOPE_PRODI   => 'Sesuai pengaturan Prodi',
                default                            => 'Sesuai pengaturan alur dokumen',
            };
        }

        if (preg_match('/^(jurusan|prodi|program\s+studi)\b/i', $unitName)) {
            return 'Sesuai pengaturan ' . $unitName;
        }

        $prefixSource = in_array($unitType, [DocumentType::REVIEW_SCOPE_JURUSAN, DocumentType::REVIEW_SCOPE_PRODI], true)
            ? $unitType
            : $reviewScope;
        $prefix = match ($prefixSource) {
            DocumentType::REVIEW_SCOPE_JURUSAN => 'Jurusan ',
            DocumentType::REVIEW_SCOPE_PRODI   => 'Prodi ',
            default                            => '',
        };

        return 'Sesuai pengaturan ' . $prefix . $unitName;
    }

    /**
     * Menyiapkan data tampilan alur dokumen dan tombol aksi utama untuk halaman detail template
     * (subjudul dinamis, stepper mulai 1. tanpa Diajukan & tanpa fallback Kaprodi -> Kajur,
     * ditutup node Selesai tanpa nomor urut, serta path & label CTA utama).
     *
     * @param array<string, mixed> $template
     * @param array<int, array<string, mixed>> $routeSteps
     * @return array{
     *     subtitle: string,
     *     steps: array<int, array{label: string, sub: string, badge: ?string, is_final: bool, number: ?int}>,
     *     primary_action_path: string,
     *     primary_action_label: string
     * }
     */
    public static function resolveDetailFlowPresentation(array $template, array $routeSteps = []): array {
        $category = DocumentType::resolveCategory($template);
        $docTypeId = (int) ($template['document_type_id'] ?? 1);
        $isTandaTanganMandiri = ($category === DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI);

        $steps = [];
        $stepNumber = 0;
        foreach ($routeSteps as $rs) {
            $label = trim((string) ($rs['label'] ?? ''));
            if ($label === '' || strcasecmp($label, 'Diajukan') === 0) {
                continue;
            }
            $isFinal = ($rs['type'] ?? '') === 'end' || strcasecmp($label, 'Selesai') === 0;
            $steps[] = [
                'label'    => $label,
                'sub'      => (string) ($rs['sub'] ?? ''),
                'badge'    => !empty($rs['badge']) ? (string) $rs['badge'] : null,
                'is_final' => $isFinal,
                'number'   => $isFinal ? null : ++$stepNumber,
            ];
        }

        $lastStep = end($steps);
        if (!$lastStep || !$lastStep['is_final']) {
            $steps[] = [
                'label'    => 'Selesai',
                'sub'      => 'Dokumen dapat diunduh',
                'badge'    => null,
                'is_final' => true,
                'number'   => null,
            ];
        }

        return [
            'subtitle'             => self::resolveFlowSubtitle($template),
            'steps'                => $steps,
            'primary_action_path'  => $isTandaTanganMandiri
                ? '/self-sign/create'
                : '/submissions/create?type=' . $docTypeId,
            'primary_action_label' => $isTandaTanganMandiri
                ? 'Tandatangani Sendiri'
                : 'Ajukan dengan Jenis Ini',
        ];
    }

    /**
     * Peta tunggal ekstensi berkas template ke label format, MIME type, dan izin pratinjau inline.
     *
     * @return array{format_label: string, mime_type: string, inline_preview: bool}
     */
    public static function describeFileExtension(string $extension): array {
        $ext = strtolower(trim($extension));
        return match ($ext) {
            'pdf' => [
                'format_label'   => 'PDF',
                'mime_type'      => 'application/pdf',
                'inline_preview' => true,
            ],
            'docx' => [
                'format_label'   => 'DOCX',
                'mime_type'      => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'inline_preview' => false,
            ],
            default => [
                'format_label'   => $ext !== '' ? strtoupper($ext) : 'Tidak diketahui',
                'mime_type'      => 'application/octet-stream',
                'inline_preview' => false,
            ],
        };
    }

    /**
     * Menyelesaikan metadata berkas fisik/versi aktif template secara terpusat
     * (nama berkas, label format aktual, flag PDF, dan ukuran aktual).
     *
     * @return array{
     *     file_name: string,
     *     file_format_label: string,
     *     is_pdf: bool,
     *     file_size_kb: int,
     *     file_size_formatted: string
     * }
     */
    public static function resolveFileMetadata(array $template): array {
        $filePath = (string) ($template['file_path'] ?? '');
        $resolvedFilePath = $filePath !== '' ? resolve_stored_file_path($filePath) : null;

        $fileName = (string) ($template['version_file_name'] ?? $template['file_name'] ?? '');
        if ($fileName === '') {
            $fileName = $resolvedFilePath !== null
                ? basename($resolvedFilePath)
                : basename($filePath);
        }

        $extSource = $resolvedFilePath ?: ($filePath !== '' ? $filePath : $fileName);
        $fileExt = strtolower(pathinfo((string) $extSource, PATHINFO_EXTENSION));
        $descriptor = self::describeFileExtension($fileExt);

        $diskBytes = ($resolvedFilePath !== null) ? @filesize($resolvedFilePath) : false;
        $fallbackKb = (int) ($template['file_size_kb'] ?? 0);
        $sizeBytes = ($diskBytes !== false && $diskBytes > 0)
            ? (int) $diskBytes
            : ($fallbackKb > 0 ? $fallbackKb * 1024 : 0);

        return [
            'file_name'           => $fileName,
            'file_format_label'   => $descriptor['format_label'],
            'is_pdf'              => $descriptor['inline_preview'],
            'file_size_kb'        => $sizeBytes > 0 ? max(1, (int) round($sizeBytes / 1024)) : 0,
            'file_size_formatted' => $sizeBytes > 0 ? format_file_size($sizeBytes) : '',
        ];
    }

    /**
     * Memformat satu baris hasil query template Staff TU menjadi array terstruktur.
     */
    private function formatStaffTemplateRow(array $row): array {
        $catBadge = self::resolveCategoryBadge((string) $row['name'], (string) ($row['document_type_category'] ?? ''));
        $fileName = $row['version_file_name'] ?: basename((string) $row['file_path']);
        $verString = $row['version_string'] ?: ('v' . ($row['version'] ?? 1) . '.0');
        $updatedDate = DocumentTemplateVersion::formatIndonesianDate($row['version_created_at'] ?? $row['updated_at'] ?? $row['created_at']);

        $rawPlaceholders = !empty($row['version_system_placeholders'])
            ? (string) $row['version_system_placeholders']
            : (string) ($row['type_system_placeholders'] ?? '');
        $decodedPlaceholders = $rawPlaceholders !== '' ? json_decode($rawPlaceholders, true) : null;
        $placeholdersCount = is_array($decodedPlaceholders) ? count($decodedPlaceholders) : 0;

        return [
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
            'placeholders_count'   => $placeholdersCount,
            'updated_at_formatted' => $updatedDate,
            'uploader_name'        => $row['uploader_name'],
            'is_active'            => (int) ($row['is_active'] ?? 1),
        ];
    }

    /**
     * Membangun klausa WHERE dan parameter filter untuk template Staff TU.
     *
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildStaffTemplateWhere(?string $search = null, ?int $unitId = null): array {
        $where = " WHERE dt.is_active = 1";
        $params = [];
        if ($unitId !== null && $unitId > 0) {
            $where .= " AND (dt.academic_unit_id IS NULL OR dt.academic_unit_id = :unit_id OR dt.academic_unit_id = 1)";
            $params['unit_id'] = $unitId;
        }
        if (!empty($search)) {
            $where .= " AND (dt.name LIKE :search_name OR dt.description LIKE :search_desc OR dt.file_path LIKE :search_file)";
            $params['search_name'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
            $params['search_file'] = "%{$search}%";
        }
        return ['where' => $where, 'params' => $params];
    }

    /**
     * Query dasar daftar master template surat untuk Staff TU.
     */
    private function queryStaffTemplateRows(string $where, array $params, ?int $limit = null, int $offset = 0): array {
        $sql = "
            SELECT dt.*,
                   dty.name AS document_type_name,
                   dty.category AS document_type_category,
                   dty.system_placeholders AS type_system_placeholders,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Staff TU') AS uploader_name,
                   COALESCE(au.name, 'Semua Unit') AS unit_name,
                   dtv.id AS current_version_id,
                   dtv.version_string,
                   dtv.file_name AS version_file_name,
                   dtv.file_size_kb,
                   dtv.system_placeholders AS version_system_placeholders,
                   dtv.created_at AS version_created_at
            FROM {$this->table} dt
            LEFT JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            LEFT JOIN lecturers lt ON lt.user_id = u.id
            LEFT JOIN students stu ON stu.user_id = u.id
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id AND dtv.is_active = 1
        " . $where . " ORDER BY dt.id ASC";

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar master template surat untuk Staff TU dari database permanen.
     */
    public function getStaffTemplates(?string $search = null, ?string $category = null, ?int $unitId = null): array {
        $filter = $this->buildStaffTemplateWhere($search, $unitId);
        $rows = $this->queryStaffTemplateRows($filter['where'], $filter['params']);

        $items = [];
        foreach ($rows as $row) {
            $item = $this->formatStaffTemplateRow($row);
            if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
                if (strtolower($item['category_badge']) !== strtolower($category)) {
                    continue;
                }
            }
            $items[] = $item;
        }

        return $items;
    }

    /**
     * Mengambil nama Unit Akademik berdasarkan ID.
     */
    public function getAcademicUnitNameById(int $unitId): ?string {
        $stmt = $this->db->prepare("SELECT name FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $name = $stmt->fetchColumn();
        return $name !== false ? (string) $name : null;
    }

    /**
     * Mengambil daftar master template surat untuk Staff TU dengan paginasi berbasis basis data.
     *
     * @return array{items: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function getStaffTemplatesPaginated(
        ?string $search = null,
        ?string $category = null,
        ?int $unitId = null,
        int $page = 1,
        int $perPage = 10
    ): array {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $hasCategoryFilter = !empty($category) && $category !== 'semua' && $category !== 'Semua';

        if ($hasCategoryFilter) {
            $all = $this->getStaffTemplates($search, $category, $unitId);
            $total = count($all);
            $totalPages = max(1, (int) ceil($total / $perPage));
            $page = min($page, $totalPages);
            $offset = ($page - 1) * $perPage;
            return [
                'items'       => array_slice($all, $offset, $perPage),
                'total'       => $total,
                'page'        => $page,
                'per_page'    => $perPage,
                'total_pages' => $totalPages,
            ];
        }

        $filter = $this->buildStaffTemplateWhere($search, $unitId);
        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} dt" . $filter['where']);
        $countStmt->execute($filter['params']);
        $total = (int) $countStmt->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $rows = $this->queryStaffTemplateRows($filter['where'], $filter['params'], $perPage, $offset);
        $items = array_map(fn($row) => $this->formatStaffTemplateRow($row), $rows);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Mengambil riwayat versi template dokumen.
     */
    public function getVersions(int $templateId): array {
        $verModel = new DocumentTemplateVersion();
        return $verModel->getVersionsByTemplateId($templateId);
    }

    /**
     * Mengambil detail template berdasarkan ID.
     */
    public function getDetailsById(int $id, ?int $academicUnitId = null): ?array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS category,
                   dty.category AS type_category,
                   dty.review_scope,
                   dty.requires_letter_number,
                   dty.description AS type_description,
                   dty.editable_rules AS type_editable_rules,
                   dty.restricted_rules AS type_restricted_rules,
                   dty.format_rules AS type_format_rules,
                   dty.system_placeholders AS type_system_placeholders,
                   COALESCE(st.name, lt.name, stu.name, u.email, 'Admin') AS uploader_name,
                   COALESCE(au.name, 'Semua Prodi') AS unit_name,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type,
                   dtv.id AS current_version_id,
                   dtv.version_string,
                   dtv.file_name AS version_file_name,
                   dtv.file_size_kb,
                   dtv.system_placeholders AS version_system_placeholders
            FROM {$this->table} dt
            LEFT JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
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

        $result = array_merge($result, self::resolveFileMetadata($result));

        $result['version'] = $result['version_string'] ?: ('v' . $result['version_number'] . '.0');
        $result['category_badge'] = self::resolveCategoryBadge((string)$result['name'], (string)($result['type_category'] ?? ''));

        $result = array_merge(
            $result,
            DocumentType::parseRuleColumns($result, 'type_', $result['version_system_placeholders'] ?? null)
        );

        unset(
            $result['type_editable_rules'],
            $result['type_restricted_rules'],
            $result['type_format_rules'],
            $result['type_system_placeholders'],
            $result['version_system_placeholders']
        );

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
                    file_size_kb, change_notes, is_active, uploaded_by, created_at
                ) VALUES (
                    :template_id, 'v1.0', 1, :file_path, :file_name,
                    :file_size_kb, :notes, 1, :uploaded_by, NOW()
                )
            ");
            $stmtVer->execute([
                'template_id'  => $templateId,
                'file_path'    => $filePath,
                'file_name'    => $fileName,
                'file_size_kb' => $fileSizeKb,
                'notes'        => $data['change_notes'] ?? 'Versi rilis perdana',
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
     * Memeriksa apakah template berada dalam lingkup unit akademik Staff TU (ADR-0010).
     */
    public function staffCanAccessTemplate(int $templateId, int $staffUnitId): bool {
        if ($templateId <= 0 || $staffUnitId <= 0) {
            return false;
        }

        $stmt = $this->db->prepare("
            SELECT dt.academic_unit_id, au.type AS tpl_unit_type, au.parent_id AS tpl_parent_id,
                   sau.type AS staff_unit_type, sau.parent_id AS staff_parent_id
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            JOIN academic_units sau ON sau.id = :staff_unit_id
            WHERE dt.id = :tid
            LIMIT 1
        ");
        $stmt->execute(['tid' => $templateId, 'staff_unit_id' => $staffUnitId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return false;
        }

        $tplUnitId = isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : 0;
        if ($tplUnitId === 0 || $tplUnitId === $staffUnitId) {
            return true;
        }

        // Staff TU Jurusan dapat mengakses template prodi di bawah jurusannya
        if (strtolower((string) ($row['staff_unit_type'] ?? '')) === 'jurusan' && (int) ($row['tpl_parent_id'] ?? 0) === $staffUnitId) {
            return true;
        }

        return false;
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
