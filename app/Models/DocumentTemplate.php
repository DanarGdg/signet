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
     * Daftar kategori fungsional template untuk form tambah & filter Staff TU.
     *
     * @return string[]
     */
    public static function getStaffCategoryOptions(): array {
        return [
            self::BADGE_PEMINJAMAN,
            self::BADGE_UNDANGAN,
            self::BADGE_KEGIATAN,
            self::BADGE_INTERNAL,
            self::BADGE_AKADEMIK,
            self::BADGE_KETERANGAN,
            self::BADGE_MAGANG,
            self::BADGE_UMUM,
        ];
    }

    /**
     * Pilihan dropdown filter kategori fungsional pada daftar /staff/templates Staff TU.
     *
     * @return string[]
     */
    public static function getStaffCatalogFilterOptions(): array {
        return array_merge(['Semua'], self::getStaffCategoryOptions());
    }

    /**
     * Membangun JOIN dan klausa WHERE cakupan Unit Akademik untuk katalog/detail template pengguna.
     *
     * @param array<string, mixed> $params
     * @return array{join: string, where: string}
     */
    private function buildUserUnitScopeClause(?int $academicUnitId, array &$params): array {
        if ($academicUnitId === null) {
            return ['join' => '', 'where' => ''];
        }
        if ($academicUnitId <= 0) {
            return [
                'join'  => '',
                'where' => "
              AND dt.academic_unit_id IS NULL
              AND dty.academic_unit_id IS NULL",
            ];
        }

        $params['student_unit_id'] = $academicUnitId;
        return [
            'join'  => 'LEFT JOIN academic_units student_unit ON student_unit.id = :student_unit_id',
            'where' => "
              AND (
                  dt.academic_unit_id IS NULL
                  OR dt.academic_unit_id = student_unit.id
                  OR (LOWER(student_unit.type) = 'prodi' AND dt.academic_unit_id = student_unit.parent_id)
                  OR (LOWER(student_unit.type) = 'jurusan' AND dt.academic_unit_id IN (
                      SELECT child_au.id FROM academic_units child_au WHERE child_au.parent_id = student_unit.id
                  ))
              )
              AND (
                  dty.academic_unit_id IS NULL
                  OR dty.academic_unit_id = student_unit.id
                  OR (LOWER(student_unit.type) = 'prodi' AND dty.academic_unit_id = student_unit.parent_id)
                  OR (LOWER(student_unit.type) = 'jurusan' AND dty.academic_unit_id IN (
                      SELECT child_au2.id FROM academic_units child_au2 WHERE child_au2.parent_id = student_unit.id
                  ))
              )",
        ];
    }

    /**
     * Mengambil template dokumen yang aktif sesuai cakupan unit pengguna.
     * - $academicUnitId === null: Master Admin (seluruh unit).
     * - $academicUnitId === 0: pengguna tanpa unit (hanya template global NULL).
     * - $academicUnitId > 0: unit sendiri + jurusan induk (bila prodi) / prodi anak (bila jurusan) + global.
     */
    public function getTemplatesForUser(?int $academicUnitId, ?string $search = null, ?string $categoryBadge = null): array {
        $params = [];
        $unitScope = $this->buildUserUnitScopeClause($academicUnitId, $params);
        $unitJoin = $unitScope['join'];
        $unitWhere = $unitScope['where'];

        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS category,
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
            {$unitJoin}
            WHERE dt.is_active = 1
              AND dty.is_active = 1
              {$unitWhere}
        ";

        if (!empty($search)) {
            $sql .= " AND (dt.name ILIKE :search_name OR dt.description ILIKE :search_desc OR COALESCE(dt.category_label, '') ILIKE :search_cat)";
            $params['search_name'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
            $params['search_cat']  = "%{$search}%";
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
                DocumentType::resolveCategory($row),
                isset($row['category_label']) ? (string) $row['category_label'] : null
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
                DocumentType::resolveCategory($row),
                isset($row['category_label']) ? (string) $row['category_label'] : null
            );
        }
        if (!isset($row['approval_flow_steps']) || !is_array($row['approval_flow_steps'])) {
            $row['approval_flow_steps'] = DocumentType::resolveDefaultFlowStepLabels($row, $routeLabels);
        }
        return $row;
    }

    /**
     * Menormalisasi label kategori eksplisit template terhadap daftar badge fungsional yang sah.
     */
    public static function resolveExplicitCategoryBadge(?string $raw): ?string {
        $normalized = strtolower(trim((string) $raw));
        if ($normalized === '') {
            return null;
        }
        $map = [
            'magang'     => self::BADGE_MAGANG,
            'undangan'   => self::BADGE_UNDANGAN,
            'peminjaman' => self::BADGE_PEMINJAMAN,
            'kegiatan'   => self::BADGE_KEGIATAN,
            'internal'   => self::BADGE_INTERNAL,
            'keterangan' => self::BADGE_KETERANGAN,
            'akademik'   => self::BADGE_AKADEMIK,
            'umum'       => self::BADGE_UMUM,
        ];
        return $map[$normalized] ?? null;
    }

    /**
     * Memetakan nama/kategori template menjadi kategori badge fungsional untuk antarmuka.
     */
    public static function resolveCategoryBadge(
        string $name,
        ?string $typeCategory = null,
        ?string $explicitCategory = null
    ): string {
        $explicit = self::resolveExplicitCategoryBadge($explicitCategory);
        if ($explicit !== null) {
            return $explicit;
        }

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
        if (str_contains($n, 'cuti')
            || str_contains($n, 'aktif')
            || str_contains($n, 'akademik')
            || str_contains($n, 'pkl')
            || str_contains($n, 'tugas akhir')
            || str_contains($n, 'skripsi')
            || preg_match('/\bta\b/', $n) === 1
        ) {
            return self::BADGE_AKADEMIK;
        }
        if (!empty($typeCategory)) {
            $tc = strtolower($typeCategory);
            if (in_array($tc, [
                DocumentType::CATEGORY_LANGSUNG_DOSEN,
                DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI,
            ], true)) {
                return self::BADGE_AKADEMIK;
            }
        }
        return self::BADGE_UMUM;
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
     * (nama berkas, label format aktual, izin pratinjau inline, dan ukuran aktual).
     *
     * @return array{
     *     file_name: string,
     *     file_format_label: string,
     *     can_preview_inline: bool,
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

        $previewPdfPath = trim((string) ($template['preview_pdf_path'] ?? ($template['version_preview_pdf_path'] ?? '')));
        $resolvedPreviewPdf = $previewPdfPath !== '' ? resolve_stored_file_path($previewPdfPath) : null;
        $hasSeparatePreviewPdf = $resolvedPreviewPdf !== null
            && strtolower(pathinfo($resolvedPreviewPdf, PATHINFO_EXTENSION)) === 'pdf';

        $diskBytes = ($resolvedFilePath !== null) ? @filesize($resolvedFilePath) : false;
        $fallbackKb = (int) ($template['file_size_kb'] ?? 0);
        $sizeBytes = ($diskBytes !== false && $diskBytes > 0)
            ? (int) $diskBytes
            : ($fallbackKb > 0 ? $fallbackKb * 1024 : 0);

        $previewDiskBytes = $hasSeparatePreviewPdf ? @filesize($resolvedPreviewPdf) : false;

        return [
            'file_name'                  => $fileName,
            'file_ext'                   => $fileExt,
            'file_format_label'          => $descriptor['format_label'],
            'can_preview_inline'         => $descriptor['inline_preview'] || $hasSeparatePreviewPdf,
            'has_preview_pdf'            => $hasSeparatePreviewPdf || ($fileExt === 'pdf' && $resolvedFilePath !== null),
            'has_separate_preview_pdf'   => $hasSeparatePreviewPdf,
            'preview_pdf_name'           => $hasSeparatePreviewPdf ? basename($resolvedPreviewPdf) : ($fileExt === 'pdf' ? $fileName : ''),
            'preview_pdf_size_formatted' => ($previewDiskBytes !== false && $previewDiskBytes > 0) ? format_file_size((int) $previewDiskBytes) : '',
            'file_size_kb'               => $sizeBytes > 0 ? max(1, (int) round($sizeBytes / 1024)) : 0,
            'file_size_formatted'        => $sizeBytes > 0 ? format_file_size($sizeBytes) : '',
        ];
    }

    /**
     * Memformat satu baris hasil query template Staff TU menjadi array terstruktur.
     */
    private function formatStaffTemplateRow(
        array $row,
        ?int $staffUnitId = null,
        ?string $staffUnitType = null,
        bool $isStaffKeuangan = false,
        ?int $staffParentId = null
    ): array {
        $catBadge = self::resolveCategoryBadge(
            (string) $row['name'],
            (string) ($row['document_type_category'] ?? ''),
            isset($row['category_label']) ? (string) $row['category_label'] : null
        );
        $fileName = $row['version_file_name'] ?: basename((string) $row['file_path']);
        $verNum = (int) ($row['version'] ?? 1);
        $maxVerNum = max($verNum, (int) ($row['max_version_number'] ?? $verNum));
        $verString = $row['version_string'] ?: ('v' . $verNum . '.0');
        $nextVerString = 'v' . ($maxVerNum + 1) . '.0';
        $updatedDate = DocumentTemplateVersion::formatIndonesianDate($row['version_created_at'] ?? $row['updated_at'] ?? $row['created_at']);

        $rawPlaceholders = !empty($row['version_system_placeholders'])
            ? (string) $row['version_system_placeholders']
            : (string) ($row['type_system_placeholders'] ?? '');
        $decodedPlaceholders = $rawPlaceholders !== '' ? json_decode($rawPlaceholders, true) : null;
        $placeholdersCount = is_array($decodedPlaceholders) ? count($decodedPlaceholders) : 0;

        $templateUnitId = isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : null;
        $templateParentId = isset($row['academic_unit_parent_id']) ? (int) $row['academic_unit_parent_id'] : null;
        $templateUnitName = $templateUnitId !== null && isset($row['academic_unit_name']) ? (string) $row['academic_unit_name'] : null;
        $templateUnitType = $templateUnitId !== null && isset($row['academic_unit_type']) ? strtolower(trim((string) $row['academic_unit_type'])) : null;
        $templateUnitCode = $templateUnitId !== null && isset($row['academic_unit_code']) ? (string) $row['academic_unit_code'] : null;
        $fileMeta = self::resolveFileMetadata($row);

        $formatted = [
            'id'                     => (int) $row['id'],
            'document_type_id'       => (int) $row['document_type_id'],
            'academic_unit_id'       => $templateUnitId,
            'academic_unit_name'     => $templateUnitName,
            'academic_unit_type'     => $templateUnitType,
            'academic_unit_code'     => $templateUnitCode,
            'unit_scope_type'        => $templateUnitId === null ? 'global' : ($templateUnitType ?: 'unit'),
            'unit_scope_label'       => self::resolveUnitScopeLabel($templateUnitId, $templateUnitName, $templateUnitType),
            'name'                   => $row['name'],
            'description'            => (string) ($row['description'] ?? ''),
            'category_badge'         => $catBadge,
            'file_name'              => $fileName,
            'file_path'              => $row['file_path'],
            'file_ext'               => $fileMeta['file_ext'],
            'file_format_label'      => $fileMeta['file_format_label'],
            'preview_pdf_path'       => $row['preview_pdf_path'] ?? ($row['version_preview_pdf_path'] ?? null),
            'has_preview_pdf'        => $fileMeta['has_preview_pdf'],
            'can_preview_inline'     => $fileMeta['can_preview_inline'],
            'version'                => $verString,
            'version_number'         => $verNum,
            'next_version'           => $nextVerString,
            'current_version_id'     => !empty($row['current_version_id']) ? (int) $row['current_version_id'] : null,
            'placeholders_count'     => $placeholdersCount,
            'updated_at_formatted'   => $updatedDate,
            'uploader_name'          => $row['uploader_name'],
            'is_active'              => (int) ($row['is_active'] ?? 1),
        ];

        if ($staffUnitId !== null) {
            $canEdit = self::evaluateCanEdit(
                $templateUnitId,
                $templateParentId,
                $staffUnitId,
                $staffUnitType ?? '',
                $staffParentId,
                $isStaffKeuangan
            );
            $canDelete = self::evaluateCanDelete(
                $templateUnitId,
                $templateParentId,
                $staffUnitId,
                $staffUnitType ?? '',
                $isStaffKeuangan
            );
            $formatted['can_manage'] = $canEdit;
            $formatted['can_edit'] = $canEdit;
            $formatted['can_delete'] = $canDelete;
            $formatted['can_toggle_active'] = $canDelete;
        }

        return $formatted;
    }

    /**
     * Mengevaluasi hak pembaruan template (Edit Info, Unggah Versi Baru, Aktivasi Versi) tanpa query tambahan (ADR-0024).
     * - Staff TU Keuangan selalu read-only (ADR-0018).
     * - Template global (academic_unit_id IS NULL) selalu read-only bagi seluruh Staff TU.
     * - Staff TU Jurusan: unit jurusannya dan seluruh prodi anak di bawahnya.
     * - Staff TU Program Studi: unit prodinya sendiri dan unit jurusan induknya.
     */
    private static function evaluateCanEdit(
        ?int $templateUnitId,
        ?int $templateParentId,
        int $staffUnitId,
        string $staffUnitType,
        ?int $staffParentId = null,
        bool $isStaffKeuangan = false
    ): bool {
        if ($isStaffKeuangan || $staffUnitId <= 0) {
            return false;
        }
        $tplUnitId = $templateUnitId ?? 0;
        if ($tplUnitId <= 0) {
            return false;
        }
        $normalizedType = strtolower(trim($staffUnitType));

        if ($normalizedType === 'jurusan') {
            return $tplUnitId === $staffUnitId
                || ($templateParentId ?? 0) === $staffUnitId;
        }

        if ($normalizedType === 'prodi') {
            return $tplUnitId === $staffUnitId
                || (($staffParentId ?? 0) > 0 && $tplUnitId === $staffParentId);
        }

        return false;
    }

    /**
     * Mengevaluasi hak siklus hidup destruktif template (Hapus & ubah status Aktif/Nonaktif) tanpa query tambahan (ADR-0024).
     * - Staff TU Keuangan & template global (NULL): selalu false.
     * - Staff TU Jurusan: unit jurusannya dan seluruh prodi anak di bawahnya.
     * - Staff TU Program Studi: hanya template milik unit prodinya sendiri (tidak mencakup jurusan induk).
     */
    private static function evaluateCanDelete(
        ?int $templateUnitId,
        ?int $templateParentId,
        int $staffUnitId,
        string $staffUnitType,
        bool $isStaffKeuangan = false
    ): bool {
        if ($isStaffKeuangan || $staffUnitId <= 0) {
            return false;
        }
        $tplUnitId = $templateUnitId ?? 0;
        if ($tplUnitId <= 0) {
            return false;
        }
        $normalizedType = strtolower(trim($staffUnitType));

        if ($normalizedType === 'jurusan') {
            return $tplUnitId === $staffUnitId
                || ($templateParentId ?? 0) === $staffUnitId;
        }

        if ($normalizedType === 'prodi') {
            return $tplUnitId === $staffUnitId;
        }

        return false;
    }

    /**
     * Mengambil tipe dan parent_id Unit Akademik sekali saja untuk evaluasi izin tanpa N+1.
     *
     * @return array{type: ?string, parent_id: ?int}
     */
    private function resolveUnitContextById(?int $unitId): array {
        if ($unitId === null || $unitId <= 0) {
            return ['type' => null, 'parent_id' => null];
        }
        $stmt = $this->db->prepare("SELECT type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            return ['type' => null, 'parent_id' => null];
        }
        return [
            'type'      => isset($row['type']) ? strtolower(trim((string) $row['type'])) : null,
            'parent_id' => !empty($row['parent_id']) ? (int) $row['parent_id'] : null,
        ];
    }

    /**
     * Menghasilkan label cakupan unit pemilik template untuk antarmuka Staff TU (Prodi ..., Jurusan ..., atau Global).
     */
    public static function resolveUnitScopeLabel(?int $templateUnitId, ?string $unitName, ?string $unitType): string {
        if ($templateUnitId === null || $templateUnitId <= 0) {
            return 'Global';
        }
        $cleanName = trim((string) $unitName);
        $normalizedType = strtolower(trim((string) $unitType));

        if ($normalizedType === 'prodi') {
            if ($cleanName === '') {
                return 'Prodi';
            }
            if (stripos($cleanName, 'prodi ') === 0 || stripos($cleanName, 'program studi ') === 0) {
                return $cleanName;
            }
            return 'Prodi ' . $cleanName;
        }

        if ($normalizedType === 'jurusan') {
            if ($cleanName === '') {
                return 'Jurusan';
            }
            if (stripos($cleanName, 'jurusan ') === 0) {
                return $cleanName;
            }
            return 'Jurusan ' . $cleanName;
        }

        return $cleanName !== '' ? $cleanName : 'Global';
    }

    /**
     * Membangun klausa WHERE dan parameter filter untuk template Staff TU (mencakup aktif dan nonaktif per ADR-0024).
     *
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildStaffTemplateWhere(?string $search = null, ?int $unitId = null): array {
        $where = " WHERE 1 = 1";
        $params = [];
        if ($unitId !== null) {
            if ($unitId <= 0) {
                $where .= " AND 1 = 0";
            } else {
                $where .= " AND EXISTS (
                    SELECT 1 FROM academic_units sau
                    WHERE sau.id = :scope_staff_unit_id
                      AND (
                          dt.academic_unit_id IS NULL
                          OR dt.academic_unit_id = sau.id
                          OR (LOWER(sau.type) = 'prodi' AND dt.academic_unit_id = sau.parent_id)
                          OR (LOWER(sau.type) = 'jurusan' AND dt.academic_unit_id IN (
                              SELECT child_au.id FROM academic_units child_au
                              WHERE child_au.parent_id = sau.id
                          ))
                      )
                )";
                $params['scope_staff_unit_id'] = $unitId;
            }
        }
        if (!empty($search)) {
            $where .= " AND (dt.name ILIKE :search_name OR dt.description ILIKE :search_desc OR dt.file_path ILIKE :search_file)";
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
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type,
                   au.code AS academic_unit_code,
                   au.parent_id AS academic_unit_parent_id,
                   dtv.id AS current_version_id,
                   dtv.version_string,
                   dtv.file_name AS version_file_name,
                   dtv.preview_pdf_path AS version_preview_pdf_path,
                   dtv.file_size_kb,
                   dtv.system_placeholders AS version_system_placeholders,
                   dtv.created_at AS version_created_at,
                   COALESCE((SELECT MAX(v_max.version_number) FROM document_template_versions v_max WHERE v_max.template_id = dt.id), dt.version, 1) AS max_version_number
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
    public function getStaffTemplates(
        ?string $search = null,
        ?string $category = null,
        ?int $unitId = null,
        bool $isStaffKeuangan = false
    ): array {
        $filter = $this->buildStaffTemplateWhere($search, $unitId);
        $rows = $this->queryStaffTemplateRows($filter['where'], $filter['params']);
        $staffUnitCtx = $this->resolveUnitContextById($unitId);

        $items = [];
        foreach ($rows as $row) {
            $item = $this->formatStaffTemplateRow(
                $row,
                $unitId,
                $staffUnitCtx['type'],
                $isStaffKeuangan,
                $staffUnitCtx['parent_id']
            );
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
     * Mengambil daftar user_id rekan Staff TU aktif yang berhak melihat template pada unit target:
     * - Template milik Prodi: rekan se-Prodi tersebut dan Staff TU Jurusan induknya (tidak bocor ke Prodi saudara).
     * - Template milik Jurusan: Staff TU Jurusan tersebut dan seluruh Prodi anak di bawahnya.
     *
     * @return int[]
     */
    public function getStaffUserIdsInTemplateNotificationScope(int $academicUnitId, int $excludeUserId = 0): array {
        if ($academicUnitId <= 0) {
            return [];
        }

        $stmtUnit = $this->db->prepare("SELECT id, type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $stmtUnit->execute(['id' => $academicUnitId]);
        $unit = $stmtUnit->fetch(\PDO::FETCH_ASSOC);
        if (!$unit) {
            return [];
        }

        $unitType = strtolower(trim((string) ($unit['type'] ?? '')));
        $params = ['exclude_user_id' => $excludeUserId];

        if ($unitType === 'prodi') {
            $params['prodi_id'] = (int) $unit['id'];
            $parentId = !empty($unit['parent_id']) ? (int) $unit['parent_id'] : 0;
            if ($parentId > 0) {
                $unitCondition = '(au.id = :prodi_id OR au.id = :parent_jurusan_id)';
                $params['parent_jurusan_id'] = $parentId;
            } else {
                $unitCondition = 'au.id = :prodi_id';
            }
        } else {
            $jurusanId = (int) $unit['id'];
            $unitCondition = '(au.id = :jurusan_id OR au.parent_id = :jurusan_parent_id)';
            $params['jurusan_id'] = $jurusanId;
            $params['jurusan_parent_id'] = $jurusanId;
        }

        $stmt = $this->db->prepare("
            SELECT DISTINCT st.user_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu'
              AND u.is_active = 1
              AND st.user_id <> :exclude_user_id
              AND {$unitCondition}
            ORDER BY st.user_id ASC
        ");
        $stmt->execute($params);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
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
        int $perPage = 10,
        bool $isStaffKeuangan = false
    ): array {
        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $hasCategoryFilter = !empty($category) && $category !== 'semua' && $category !== 'Semua';

        if ($hasCategoryFilter) {
            $all = $this->getStaffTemplates($search, $category, $unitId, $isStaffKeuangan);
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
        $staffUnitCtx = $this->resolveUnitContextById($unitId);
        $items = array_map(
            fn ($row) => $this->formatStaffTemplateRow(
                $row,
                $unitId,
                $staffUnitCtx['type'],
                $isStaffKeuangan,
                $staffUnitCtx['parent_id']
            ),
            $rows
        );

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
    public function getDetailsById(int $id, ?int $academicUnitId = null, bool $onlyActive = false): ?array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS category,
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
                   dtv.preview_pdf_path AS version_preview_pdf_path,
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
        if ($academicUnitId !== null) {
            $unitScope = $this->buildUserUnitScopeClause($academicUnitId, $params);
            $sql .= "
                {$unitScope['join']}
                WHERE dt.id = :id
                  AND dt.is_active = 1
                  AND dty.is_active = 1
                  {$unitScope['where']}
            ";
        } else {
            $sql .= " WHERE dt.id = :id";
            if ($onlyActive) {
                $sql .= " AND dt.is_active = 1 AND dty.is_active = 1";
            }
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
        $result['category_badge'] = self::resolveCategoryBadge(
            (string) $result['name'],
            DocumentType::resolveCategory($result),
            isset($result['category_label']) ? (string) $result['category_label'] : null
        );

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
            $categoryLabel = self::resolveExplicitCategoryBadge(
                isset($data['category_label'])
                    ? (string) $data['category_label']
                    : (isset($data['category']) ? (string) $data['category'] : null)
            );
            $description = (string) ($data['description'] ?? '');
            $filePath = (string) ($data['file_path'] ?? 'storage/templates/' . basename($name) . '.docx');
            $previewPdfPath = isset($data['preview_pdf_path']) && trim((string) $data['preview_pdf_path']) !== ''
                ? trim((string) $data['preview_pdf_path'])
                : null;
            $uploadedBy = (int) ($data['uploaded_by'] ?? (auth_user()['id'] ?? 1));
            $fileName = (string) ($data['file_name'] ?? basename($filePath));
            $fileSizeKb = (int) ($data['file_size_kb'] ?? 45);

            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} (
                    document_type_id, academic_unit_id, name, category_label, description, file_path, preview_pdf_path,
                    version, uploaded_by, is_active, created_at, updated_at
                ) VALUES (
                    :doc_type_id, :unit_id, :name, :category_label, :description, :file_path, :preview_pdf_path,
                    1, :uploaded_by, 1, NOW(), NOW()
                )
                RETURNING id
            ");
            $stmt->execute([
                'doc_type_id'      => $docTypeId,
                'unit_id'          => $academicUnitId,
                'name'             => $name,
                'category_label'   => $categoryLabel,
                'description'      => $description,
                'file_path'        => $filePath,
                'preview_pdf_path' => $previewPdfPath,
                'uploaded_by'      => $uploadedBy,
            ]);

            $templateId = (int) $stmt->fetchColumn();

            $systemPlaceholders = isset($data['system_placeholders']) && trim((string) $data['system_placeholders']) !== ''
                ? (string) $data['system_placeholders']
                : null;

            // Masukkan versi v1.0 aktif perdana
            $stmtVer = $this->db->prepare("
                INSERT INTO document_template_versions (
                    template_id, version_string, version_number, file_path, preview_pdf_path, file_name,
                    file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
                ) VALUES (
                    :template_id, 'v1.0', 1, :file_path, :preview_pdf_path, :file_name,
                    :file_size_kb, :notes, :system_placeholders, 1, :uploaded_by, NOW()
                )
            ");
            $stmtVer->execute([
                'template_id'         => $templateId,
                'file_path'           => $filePath,
                'preview_pdf_path'    => $previewPdfPath,
                'file_name'           => $fileName,
                'file_size_kb'        => $fileSizeKb,
                'notes'               => $data['change_notes'] ?? 'Versi rilis perdana',
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $uploadedBy,
            ]);

            $this->db->commit();
            return $templateId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Memeriksa apakah Staff TU berhak membaca/mengunduh template dalam lingkup unit akademiknya (ADR-0010 & ADR-0013).
     * - Staff TU Jurusan: global (NULL), unit jurusannya, dan seluruh prodi anak di bawah jurusannya.
     * - Staff TU Program Studi: global (NULL), unit prodi-nya sendiri, dan Jurusan induknya.
     */
    public function staffCanAccessTemplate(int $templateId, int $staffUnitId): bool {
        $row = $this->fetchTemplateUnitRelation($templateId, $staffUnitId);
        if ($row === null) {
            return false;
        }

        $tplUnitId = isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : 0;
        if ($tplUnitId === 0 || $tplUnitId === $staffUnitId) {
            return true;
        }

        $staffUnitType = strtolower((string) ($row['staff_unit_type'] ?? ''));

        // Staff TU Jurusan dapat mengakses template prodi di bawah jurusannya
        if ($staffUnitType === 'jurusan' && (int) ($row['tpl_parent_id'] ?? 0) === $staffUnitId) {
            return true;
        }

        // Staff TU Program Studi dapat membaca/mengunduh template Jurusan induknya
        if ($staffUnitType === 'prodi' && $tplUnitId > 0 && $tplUnitId === (int) ($row['staff_parent_id'] ?? 0)) {
            return true;
        }

        return false;
    }

    /**
     * Memeriksa apakah Staff TU berhak menyunting metadata, mengunggah versi baru, atau mengaktifkan versi template (ADR-0024).
     * - Staff TU Keuangan: selalu false (read-only per ADR-0018).
     * - Template global (NULL): selalu false (read-only bagi seluruh Staff TU).
     * - Staff TU Jurusan: unit jurusannya dan seluruh prodi anak di bawah jurusannya.
     * - Staff TU Program Studi: unit prodi miliknya sendiri dan unit jurusan induknya.
     */
    public function staffCanManageTemplate(int $templateId, int $staffUnitId, bool $isStaffKeuangan = false): bool {
        return $this->staffCanEditTemplate($templateId, $staffUnitId, $isStaffKeuangan);
    }

    /**
     * Memeriksa hak pembaruan template (Edit Info, Unggah Versi Baru, Aktivasi Versi) sesuai ADR-0024.
     */
    public function staffCanEditTemplate(int $templateId, int $staffUnitId, bool $isStaffKeuangan = false): bool {
        if ($isStaffKeuangan) {
            return false;
        }
        $row = $this->fetchTemplateUnitRelation($templateId, $staffUnitId);
        if ($row === null) {
            return false;
        }

        return self::evaluateCanEdit(
            isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : null,
            isset($row['tpl_parent_id']) ? (int) $row['tpl_parent_id'] : null,
            $staffUnitId,
            (string) ($row['staff_unit_type'] ?? ''),
            !empty($row['staff_parent_id']) ? (int) $row['staff_parent_id'] : null,
            false
        );
    }

    /**
     * Memeriksa hak destruktif (Hapus template) sesuai ADR-0024.
     * Staff TU Program Studi hanya berwenang pada template milik unit prodinya sendiri.
     */
    public function staffCanDeleteTemplate(int $templateId, int $staffUnitId, bool $isStaffKeuangan = false): bool {
        if ($isStaffKeuangan) {
            return false;
        }
        $row = $this->fetchTemplateUnitRelation($templateId, $staffUnitId);
        if ($row === null) {
            return false;
        }

        return self::evaluateCanDelete(
            isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : null,
            isset($row['tpl_parent_id']) ? (int) $row['tpl_parent_id'] : null,
            $staffUnitId,
            (string) ($row['staff_unit_type'] ?? ''),
            false
        );
    }

    /**
     * Memeriksa hak mengubah status Aktif/Nonaktif template sesuai ADR-0024.
     */
    public function staffCanToggleTemplateActive(int $templateId, int $staffUnitId, bool $isStaffKeuangan = false): bool {
        return $this->staffCanDeleteTemplate($templateId, $staffUnitId, $isStaffKeuangan);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchTemplateUnitRelation(int $templateId, int $staffUnitId): ?array {
        if ($templateId <= 0 || $staffUnitId <= 0) {
            return null;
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
        return $row ?: null;
    }

    /**
     * Menambahkan versi baru dan mengaktifkannya secara atomik dalam satu transaksi DB,
     * menjamin tepat satu versi berstatus is_active = 1 serta menyinkronkan metadata master template.
     *
     * @param array<string, mixed> $data
     * @return array{version_id: int, version_number: int, version_string: string}
     */
    public function addAndActivateVersion(int $templateId, array $data): array {
        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :tid FOR UPDATE");
            $stmtLock->execute(['tid' => $templateId]);
            if ($stmtLock->fetchColumn() === false) {
                throw new \RuntimeException('Template master tidak ditemukan.');
            }

            $stmtNext = $this->db->prepare("
                SELECT COALESCE(MAX(version_number), 0) + 1
                FROM document_template_versions
                WHERE template_id = :tid
            ");
            $stmtNext->execute(['tid' => $templateId]);
            $nextNum = (int) $stmtNext->fetchColumn();
            if ($nextNum <= 0) {
                $nextNum = 1;
            }

            $versionString = 'v' . $nextNum . '.0';

            $filePath = (string) ($data['file_path'] ?? '');
            $previewPdfPath = isset($data['preview_pdf_path']) && trim((string) $data['preview_pdf_path']) !== ''
                ? trim((string) $data['preview_pdf_path'])
                : null;
            $fileName = (string) ($data['file_name'] ?? basename($filePath));
            $fileSizeKb = (int) ($data['file_size_kb'] ?? 0);
            $changeNotes = (string) ($data['change_notes'] ?? '');
            $systemPlaceholders = isset($data['system_placeholders']) && trim((string) $data['system_placeholders']) !== ''
                ? (string) $data['system_placeholders']
                : null;
            $uploadedBy = (int) ($data['uploaded_by'] ?? (auth_user()['id'] ?? 1));

            $this->deactivateTemplateVersions($templateId);

            $stmtInsert = $this->db->prepare("
                INSERT INTO document_template_versions (
                    template_id, version_string, version_number, file_path, preview_pdf_path, file_name,
                    file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
                ) VALUES (
                    :template_id, :version_string, :version_number, :file_path, :preview_pdf_path, :file_name,
                    :file_size_kb, :change_notes, :system_placeholders, 1, :uploaded_by, NOW()
                )
                RETURNING id
            ");
            $stmtInsert->execute([
                'template_id'         => $templateId,
                'version_string'      => $versionString,
                'version_number'      => $nextNum,
                'file_path'           => $filePath,
                'preview_pdf_path'    => $previewPdfPath,
                'file_name'           => $fileName,
                'file_size_kb'        => $fileSizeKb,
                'change_notes'        => $changeNotes,
                'system_placeholders' => $systemPlaceholders,
                'uploaded_by'         => $uploadedBy,
            ]);
            $versionId = (int) $stmtInsert->fetchColumn();

            $this->syncMasterTemplatePointer($templateId, $filePath, $nextNum, $uploadedBy, $previewPdfPath);

            $this->db->commit();
            return [
                'version_id'     => $versionId,
                'version_number' => $nextNum,
                'version_string' => $versionString,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Mengaktifkan versi tertentu sebagai template aktif berjalan.
     */
    public function activateVersion(int $templateId, int $versionId): bool {
        $this->db->beginTransaction();
        try {
            // 0. Kunci baris master template untuk mencegah race condition aktivasi versi bersamaan
            $stmtLock = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :tid FOR UPDATE");
            $stmtLock->execute(['tid' => $templateId]);
            if ($stmtLock->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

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
            $this->deactivateTemplateVersions($templateId);

            // 3. Aktifkan versi yang dipilih
            $stmtActivate = $this->db->prepare("
                UPDATE document_template_versions
                SET is_active = 1
                WHERE id = :vid AND template_id = :tid
            ");
            $stmtActivate->execute(['vid' => $versionId, 'tid' => $templateId]);

            // 4. Perbarui pointer versi aktif dan pengunggah terbaru pada master document_templates
            $this->syncMasterTemplatePointer(
                $templateId,
                (string) $ver['file_path'],
                (int) $ver['version_number'],
                (int) $ver['uploaded_by'],
                isset($ver['preview_pdf_path']) ? (string) $ver['preview_pdf_path'] : null
            );

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function deactivateTemplateVersions(int $templateId): void {
        $stmt = $this->db->prepare("
            UPDATE document_template_versions
            SET is_active = 0
            WHERE template_id = :tid
        ");
        $stmt->execute(['tid' => $templateId]);
    }

    private function syncMasterTemplatePointer(
        int $templateId,
        string $filePath,
        int $versionNumber,
        int $uploadedBy,
        ?string $previewPdfPath = null
    ): void {
        $stmt = $this->db->prepare("
            UPDATE {$this->table}
            SET file_path = :file_path,
                preview_pdf_path = :preview_pdf_path,
                version = :version_number,
                uploaded_by = :uploaded_by,
                updated_at = NOW()
            WHERE id = :tid
        ");
        $stmt->execute([
            'file_path'        => $filePath,
            'preview_pdf_path' => ($previewPdfPath !== null && trim($previewPdfPath) !== '') ? trim($previewPdfPath) : null,
            'version_number'   => $versionNumber,
            'uploaded_by'      => $uploadedBy,
            'tid'              => $templateId,
        ]);
    }

    /**
     * Memperbarui metadata template master (dan opsional berkas pratinjau PDF pada versi aktif).
     *
     * @param array<string, mixed> $data
     */
    public function updateTemplateMetadata(int $templateId, array $data): bool {
        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->prepare("SELECT id FROM {$this->table} WHERE id = :tid FOR UPDATE");
            $stmtLock->execute(['tid' => $templateId]);
            if ($stmtLock->fetchColumn() === false) {
                $this->db->rollBack();
                return false;
            }

            $fields = [
                'name = :name',
                'document_type_id = :doc_type_id',
                'category_label = :category_label',
                'description = :description',
                'is_active = :is_active',
                'updated_at = NOW()',
            ];
            $params = [
                'name'           => (string) $data['name'],
                'doc_type_id'    => (int) $data['document_type_id'],
                'category_label' => isset($data['category_label']) ? self::resolveExplicitCategoryBadge((string) $data['category_label']) : null,
                'description'    => (string) ($data['description'] ?? ''),
                'is_active'      => !empty($data['is_active']) ? 1 : 0,
                'tid'            => $templateId,
            ];

            if (!empty($data['uploaded_by'])) {
                $fields[] = 'uploaded_by = :uploaded_by';
                $params['uploaded_by'] = (int) $data['uploaded_by'];
            }

            $hasPreviewUpdate = array_key_exists('preview_pdf_path', $data);
            if ($hasPreviewUpdate) {
                $fields[] = 'preview_pdf_path = :preview_pdf_path';
                $previewVal = $data['preview_pdf_path'] !== null && trim((string) $data['preview_pdf_path']) !== ''
                    ? trim((string) $data['preview_pdf_path'])
                    : null;
                $params['preview_pdf_path'] = $previewVal;
            }

            $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :tid";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if ($hasPreviewUpdate) {
                $stmtVer = $this->db->prepare("
                    UPDATE document_template_versions
                    SET preview_pdf_path = :preview_pdf_path
                    WHERE template_id = :tid AND is_active = 1
                ");
                $stmtVer->execute([
                    'preview_pdf_path' => $params['preview_pdf_path'],
                    'tid'              => $templateId,
                ]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menghapus template master beserta seluruh riwayat versinya (ON DELETE CASCADE),
     * dan mengembalikan daftar path berkas fisik yang sebelumnya terhubung untuk pembersihan disk.
     *
     * @return array{name: string, paths: string[]}|null
     */
    public function deleteTemplate(int $templateId): ?array {
        $this->db->beginTransaction();
        try {
            $stmtMaster = $this->db->prepare("
                SELECT name, file_path, preview_pdf_path
                FROM {$this->table}
                WHERE id = :tid
                FOR UPDATE
            ");
            $stmtMaster->execute(['tid' => $templateId]);
            $master = $stmtMaster->fetch(\PDO::FETCH_ASSOC);
            if (!$master) {
                $this->db->rollBack();
                return null;
            }

            $stmtVers = $this->db->prepare("
                SELECT file_path, preview_pdf_path
                FROM document_template_versions
                WHERE template_id = :tid
            ");
            $stmtVers->execute(['tid' => $templateId]);
            $versions = $stmtVers->fetchAll(\PDO::FETCH_ASSOC);

            $candidatePaths = [];
            foreach ([$master['file_path'] ?? '', $master['preview_pdf_path'] ?? ''] as $p) {
                $p = trim((string) $p);
                if ($p !== '') {
                    $candidatePaths[$p] = $p;
                }
            }
            foreach ($versions as $v) {
                foreach ([$v['file_path'] ?? '', $v['preview_pdf_path'] ?? ''] as $p) {
                    $p = trim((string) $p);
                    if ($p !== '') {
                        $candidatePaths[$p] = $p;
                    }
                }
            }

            $stmtDel = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :tid");
            $stmtDel->execute(['tid' => $templateId]);

            // Filter path agar tidak menghapus file yang masih dirujuk template lain (mis. file seed bersama)
            $deletablePaths = [];
            if ($candidatePaths !== []) {
                $stmtCheck = $this->db->prepare("
                    SELECT 1 FROM {$this->table} WHERE file_path = :p OR preview_pdf_path = :p2
                    UNION ALL
                    SELECT 1 FROM document_template_versions WHERE file_path = :p3 OR preview_pdf_path = :p4
                    LIMIT 1
                ");
                foreach ($candidatePaths as $path) {
                    $stmtCheck->execute(['p' => $path, 'p2' => $path, 'p3' => $path, 'p4' => $path]);
                    if ($stmtCheck->fetchColumn() === false) {
                        $deletablePaths[] = $path;
                    }
                }
            }

            $this->db->commit();
            return [
                'name'  => (string) ($master['name'] ?? ''),
                'paths' => $deletablePaths,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
