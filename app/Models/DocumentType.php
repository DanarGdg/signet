<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\FileUpload;
use Core\Model;
use PDO;

class DocumentType extends Model {
    protected string $table = 'document_types';

    public const CATEGORY_PEJABAT = 'pejabat';
    public const CATEGORY_LANGSUNG_DOSEN = 'langsung_dosen';
    public const CATEGORY_TANDA_TANGAN_MANDIRI = 'tanda_tangan_mandiri';

    public const REVIEW_SCOPE_PRODI = 'prodi';
    public const REVIEW_SCOPE_JURUSAN = 'jurusan';
    public const REVIEW_SCOPE_NONE = 'none';
    public const REVIEW_SCOPE_DOSEN = 'dosen';

    public const CODE_LAINNYA = 'SYS-LAINNYA';

    /** @var string[] */
    public const HIDDEN_SYSTEM_CODES = [
        self::CODE_LAINNYA,
    ];

    public const FLOW_STEP_DIPERIKSA_TU = 'Diperiksa TU';
    public const FLOW_STEP_DOSEN_TUJUAN = 'Dosen Tujuan';
    public const FLOW_STEP_TANDA_TANGAN_MANDIRI = 'Tanda Tangan Mandiri';
    public const ROLE_DOSEN = 'Dosen';
    public const MARKER_SINGLE_TTD = '{{ttd}}';
    public const NUMBERED_TTD_PATTERN = '/^\{\{ttd_[1-9]\d*\}\}$/';
    public const ANY_TTD_PATTERN = '/^\{\{(ttd|ttd_[a-z0-9_]+)\}\}$/';
    public const STAFF_TU_STEP_LABELS = ['Admin Prodi', 'Admin Jurusan', 'Staff TU'];
    public const NO_TU_REVIEW_LABEL = 'Tanpa Pemeriksaan TU';

    private const REVIEW_SCOPES = [
        self::REVIEW_SCOPE_PRODI,
        self::REVIEW_SCOPE_JURUSAN,
        self::REVIEW_SCOPE_NONE,
        self::REVIEW_SCOPE_DOSEN,
    ];

    /**
     * Definisi terpusat untuk kategori alur non-pejabat agar langkah katalog,
     * stepper tampilan pengajuan/detail, subjudul, dan CTA selalu bersumber dari satu peta.
     *
     * @var array<string, array{
     *     default_step_label: string,
     *     prefer_route_labels: bool,
     *     display_steps: array<int, array<string, mixed>>,
     *     flow_subtitle: string,
     *     primary_action_path: ?string,
     *     primary_action_label: ?string
     * }>
     */
    private const NON_PEJABAT_CATEGORY_META = [
        self::CATEGORY_TANDA_TANGAN_MANDIRI => [
            'default_step_label'   => self::FLOW_STEP_TANDA_TANGAN_MANDIRI,
            'prefer_route_labels'  => false,
            'display_steps'        => [
                ['label' => self::FLOW_STEP_TANDA_TANGAN_MANDIRI, 'sub' => 'Mahasiswa',                   'type' => 'current', 'badge' => 'Tanda Tangan'],
                ['label' => 'Selesai',                            'sub' => 'Dokumen sah bertanda tangan', 'type' => 'end',     'badge' => null],
            ],
            'flow_subtitle'        => 'Tanda tangan mandiri oleh Anda',
            'primary_action_path'  => '/self-sign/create',
            'primary_action_label' => 'Tandatangani Sendiri',
        ],
        self::CATEGORY_LANGSUNG_DOSEN => [
            'default_step_label'   => self::FLOW_STEP_DOSEN_TUJUAN,
            'prefer_route_labels'  => true,
            'display_steps'        => [
                ['label' => self::FLOW_STEP_DOSEN_TUJUAN, 'sub' => 'Menunggu pemilihan dosen', 'type' => 'current', 'badge' => 'Tanda Tangan', 'is_dosen_target' => true],
                ['label' => 'Selesai',                    'sub' => 'Dokumen dapat diunduh',    'type' => 'end',     'badge' => null],
            ],
            'flow_subtitle'        => 'Dosen tujuan dipilih saat pengajuan',
            'primary_action_path'  => null,
            'primary_action_label' => null,
        ],
    ];

    /**
     * Mengembalikan definisi metadata alur untuk kategori non-pejabat,
     * atau null untuk jalur pejabat (default).
     *
     * @return array{
     *     default_step_label: string,
     *     prefer_route_labels: bool,
     *     display_steps: array<int, array<string, mixed>>,
     *     flow_subtitle: string,
     *     primary_action_path: ?string,
     *     primary_action_label: ?string
     * }|null
     */
    public static function getNonPejabatCategoryMeta(string $category): ?array {
        $normalized = strtolower(trim($category));
        return self::NON_PEJABAT_CATEGORY_META[$normalized] ?? null;
    }

    /**
     * Menyelesaikan kategori jalur Jenis Dokumen secara konsisten dari kunci 'category'
     * maupun alias 'type_category' (termasuk fallback aman saat bernilai string kosong '').
     *
     * @param array<string, mixed>|null $docType
     */
    public static function resolveCategory(?array $docType, string $default = ''): string {
        if ($docType === null) {
            return $default;
        }
        foreach (['category', 'type_category'] as $key) {
            $value = strtolower(trim((string) ($docType[$key] ?? '')));
            if ($value !== '') {
                return $value;
            }
        }
        return $default;
    }

    /**
     * Predikat tunggal untuk menentukan apakah Jenis Dokumen menggunakan jalur Pengajuan Langsung ke Dosen.
     *
     * @param array<string, mixed>|null $docType
     */
    public static function isDirectToDosen(?array $docType): bool {
        if ($docType === null) {
            return false;
        }
        $category = self::resolveCategory($docType);
        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? '')));

        return $category === self::CATEGORY_LANGSUNG_DOSEN
            || $reviewScope === self::REVIEW_SCOPE_DOSEN;
    }

    /**
     * Mengembalikan Lingkup Pemeriksaan Staff TU ('prodi' | 'jurusan') bila Jenis Dokumen
     * melalui pemeriksaan TU, atau null untuk jalur non-pejabat / lingkup selain prodi/jurusan.
     *
     * @param array<string, mixed>|null $docType
     */
    public static function resolveTuReviewScope(?array $docType, string $defaultReviewScope = ''): ?string {
        $docCategory = self::resolveCategory($docType);
        if (in_array($docCategory, [self::CATEGORY_TANDA_TANGAN_MANDIRI, self::CATEGORY_LANGSUNG_DOSEN], true)) {
            return null;
        }

        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? $defaultReviewScope)));
        return in_array($reviewScope, [self::REVIEW_SCOPE_PRODI, self::REVIEW_SCOPE_JURUSAN], true)
            ? $reviewScope
            : null;
    }

    /**
     * Menyaring dan menormalisasi daftar label tahapan rute persetujuan.
     *
     * @param array<int, mixed> $labels
     * @return string[]
     */
    private static function normalizeStepLabels(array $labels): array {
        return array_values(array_filter(array_map(
            static fn ($label): string => trim((string) $label),
            $labels
        ), static fn (string $label): bool => $label !== ''));
    }

    /**
     * Membangun urutan label langkah alur pengesahan default berdasarkan kategori Jenis Dokumen,
     * Lingkup Pemeriksaan, dan label Rute Persetujuan Default dari database (tanpa fallback Kaprodi -> Kajur).
     *
     * @param array<string, mixed> $docType
     * @param string[] $routeLabels
     * @return string[]
     */
    public static function resolveDefaultFlowStepLabels(array $docType, array $routeLabels = []): array {
        $category = self::resolveCategory($docType, self::CATEGORY_PEJABAT);
        $cleanLabels = self::normalizeStepLabels($routeLabels);

        $nonPejabatMeta = self::getNonPejabatCategoryMeta($category);
        if ($nonPejabatMeta !== null) {
            if ($nonPejabatMeta['prefer_route_labels'] && $cleanLabels !== []) {
                return $cleanLabels;
            }
            return [$nonPejabatMeta['default_step_label']];
        }

        $steps = self::resolveTuReviewScope($docType) !== null ? [self::FLOW_STEP_DIPERIKSA_TU] : [];
        return array_merge($steps, $cleanLabels);
    }

    /**
     * Menguraikan nilai aturan/penanda (JSON array atau string berpemisah baris/koma) menjadi array string bersih.
     *
     * @return string[]
     */
    public function decodeTemplateRules(mixed $raw): array {
        return self::parseRuleItems($raw, true);
    }

    /**
     * Menyandikan daftar aturan/penanda menjadi JSON array string, atau NULL jika kosong.
     */
    public function encodeTemplateRules(mixed $raw): ?string {
        return $this->encodeMarkerList($raw);
    }

    /**
     * Menyandikan aturan per baris (tanpa memecah koma) menjadi JSON array atau NULL.
     */
    public function encodeRuleLines(mixed $raw): ?string {
        return $this->encodeNormalized(self::parseRuleItems($raw, false));
    }

    /**
     * Menyandikan daftar penanda (dipisah baris baru atau koma) menjadi JSON array atau NULL.
     */
    public function encodeMarkerList(mixed $raw): ?string {
        return $this->encodeNormalized(self::parseRuleItems($raw, true));
    }

    /**
     * @param string[] $items
     */
    private function encodeNormalized(array $items): ?string {
        return $items === [] ? null : json_encode($items, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $fallback
     * @return array<string, ?string>
     */
    private function encodeRuleColumns(array $data, ?array $fallback = null): array {
        $lineColumns = ['editable_rules', 'restricted_rules', 'format_rules'];
        $encoded = [];
        foreach ($lineColumns as $col) {
            $encoded[$col] = array_key_exists($col, $data)
                ? $this->encodeRuleLines($data[$col])
                : ($fallback[$col] ?? null);
        }
        $encoded['system_placeholders'] = array_key_exists('system_placeholders', $data)
            ? $this->encodeMarkerList($data['system_placeholders'])
            : ($fallback['system_placeholders'] ?? null);

        return $encoded;
    }

    /**
     * Menguraikan nilai aturan/penanda (array, JSON array, atau string berpemisah baris/koma)
     * menjadi daftar string bersih tanpa elemen kosong.
     *
     * @return string[]
     */
    public static function parseRuleItems(mixed $raw, bool $splitByComma = true): array {
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $items = $decoded;
            } else {
                $pattern = $splitByComma ? '/[\r\n,]+/' : '/[\r\n]+/';
                $items = preg_split($pattern, $raw) ?: [];
            }
        } else {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn ($item): string => trim((string) $item),
            $items
        ), static fn (string $item): bool => $item !== ''));
    }

    /**
     * Menguraikan keempat kolom aturan template (editable_rules, restricted_rules,
     * format_rules, system_placeholders) dalam satu pintu.
     *
     * @param array<string, mixed> $row
     * @return array{
     *     editable_rules: string[],
     *     restricted_rules: string[],
     *     format_rules: string[],
     *     system_placeholders: string[]
     * }
     */
    public static function parseRuleColumns(array $row, string $prefix = '', mixed $overridePlaceholders = null): array {
        $overrideList = self::parseRuleItems($overridePlaceholders, true);
        $fallbackList = self::parseRuleItems($row[$prefix . 'system_placeholders'] ?? null, true);

        return [
            'editable_rules'      => self::parseRuleItems($row[$prefix . 'editable_rules'] ?? null, false),
            'restricted_rules'    => self::parseRuleItems($row[$prefix . 'restricted_rules'] ?? null, false),
            'format_rules'        => self::parseRuleItems($row[$prefix . 'format_rules'] ?? null, false),
            'system_placeholders' => $overrideList !== [] ? $overrideList : $fallbackList,
        ];
    }

    /**
     * Menyiapkan data domain kartu Aturan Pengeditan murni dari basis data:
     * daftar aturan terurai, daftar token penanda beserta label jabatan penandatangan
     * (action_type = 'sign') dari approval_routes bila relevan, serta lingkup pemeriksaan TU
     * ('prodi' | 'jurusan' | null) tanpa teks UI hardcoded.
     *
     * @param array<string, mixed> $docType
     * @param array<int, array<string, mixed>> $approvalRoutes
     * @return array{
     *     editable_rules: string[],
     *     restricted_rules: string[],
     *     format_rules: string[],
     *     placeholder_items: array<int, array{token: string, role_label: ?string}>,
     *     tu_review_scope: ?string
     * }
     */
    public static function resolveEditingRules(array $docType, array $approvalRoutes = []): array {
        $rules = self::parseRuleColumns($docType);
        $category = self::resolveCategory($docType);
        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? '')));
        $isDirectDosen = $category === self::CATEGORY_LANGSUNG_DOSEN || $reviewScope === self::REVIEW_SCOPE_DOSEN;

        $roleByToken = [];
        $dosenRoleLabel = null;
        $signIndex = 0;
        foreach ($approvalRoutes as $route) {
            if (($route['role_type'] ?? '') === 'staff_tu' || ($route['action_type'] ?? '') !== 'sign') {
                continue;
            }
            $roleLabel = trim((string) ($route['role_label'] ?? ''));
            if ($roleLabel === '') {
                continue;
            }
            $signIndex++;
            $explicitMarker = strtolower(trim((string) ($route['signature_marker'] ?? '')));
            if ($explicitMarker !== '') {
                if (!isset($roleByToken[$explicitMarker])) {
                    $roleByToken[$explicitMarker] = $roleLabel;
                }
            } else {
                $autoMarker = $isDirectDosen ? '{{ttd}}' : ('{{ttd_' . $signIndex . '}}');
                if (!isset($roleByToken[$autoMarker])) {
                    $roleByToken[$autoMarker] = $roleLabel;
                }
            }

            if ($dosenRoleLabel === null && str_contains(strtolower($roleLabel), 'dosen')) {
                $dosenRoleLabel = $roleLabel;
            }
        }

        if ($isDirectDosen && !isset($roleByToken['{{ttd}}'])) {
            $roleByToken['{{ttd}}'] = $dosenRoleLabel ?? self::ROLE_DOSEN;
        }

        $placeholderItems = [];
        foreach ($rules['system_placeholders'] as $token) {
            $normalizedToken = strtolower($token);
            $roleLabel = $roleByToken[$normalizedToken] ?? null;
            $placeholderItems[] = [
                'token'      => $token,
                'role_label' => $roleLabel,
            ];
        }

        return [
            'editable_rules'    => $rules['editable_rules'],
            'restricted_rules'  => $rules['restricted_rules'],
            'format_rules'      => $rules['format_rules'],
            'placeholder_items' => $placeholderItems,
            'tu_review_scope'   => self::resolveTuReviewScope($docType),
        ];
    }

    /**
     * Mengembalikan ID versi template aktif yang paling sesuai dengan Unit Akademik,
     * atau null jika tidak ada template aktif.
     */
    public function findActiveTemplateId(int $documentTypeId, ?int $academicUnitId = null): ?int {
        if ($documentTypeId <= 0) {
            return null;
        }

        $params = ['document_type_id' => $documentTypeId];
        if ($academicUnitId !== null && $academicUnitId > 0) {
            $parentJurusanId = $this->resolveParentJurusanId($academicUnitId);
            $params['exact_unit_id'] = $academicUnitId;
            if ($parentJurusanId !== null) {
                $params['parent_jurusan_id'] = $parentJurusanId;
                $unitOrderSql = "
                    CASE
                        WHEN tmpl.academic_unit_id = :exact_unit_id THEN 0
                        WHEN tmpl.academic_unit_id = :parent_jurusan_id THEN 1
                        WHEN tmpl.academic_unit_id IS NULL THEN 2
                        ELSE 3
                    END ASC,
                ";
            } else {
                $unitOrderSql = "
                    CASE
                        WHEN tmpl.academic_unit_id = :exact_unit_id THEN 0
                        WHEN tmpl.academic_unit_id IS NULL THEN 1
                        ELSE 2
                    END ASC,
                ";
            }
        } else {
            $unitOrderSql = '';
        }

        $sql = "
            SELECT tmpl.id
            FROM document_templates tmpl
            WHERE tmpl.document_type_id = :document_type_id
              AND tmpl.is_active = 1
            ORDER BY {$unitOrderSql} tmpl.id DESC
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $id = $stmt->fetchColumn();

        return $id !== false ? (int) $id : null;
    }

    /**
     * Membaca daftar penanda sistem dari versi template aktif yang paling sesuai dengan Unit Akademik,
     * lalu fallback ke versi template aktif lain, lalu kolom system_placeholders pada master document_types.
     *
     * @return string[]
     */
    public function getActiveTemplateMarkers(int $documentTypeId, ?int $academicUnitId = null): array {
        if ($documentTypeId <= 0) {
            return [];
        }

        $params = ['document_type_id' => $documentTypeId];
        if ($academicUnitId !== null && $academicUnitId > 0) {
            $parentJurusanId = $this->resolveParentJurusanId($academicUnitId);
            $params['exact_unit_id'] = $academicUnitId;
            if ($parentJurusanId !== null) {
                $params['parent_jurusan_id'] = $parentJurusanId;
                $unitOrderSql = "
                    CASE
                        WHEN tmpl.academic_unit_id = :exact_unit_id THEN 0
                        WHEN tmpl.academic_unit_id = :parent_jurusan_id THEN 1
                        WHEN tmpl.academic_unit_id IS NULL THEN 2
                        ELSE 3
                    END ASC,
                ";
            } else {
                $unitOrderSql = "
                    CASE
                        WHEN tmpl.academic_unit_id = :exact_unit_id THEN 0
                        WHEN tmpl.academic_unit_id IS NULL THEN 1
                        ELSE 2
                    END ASC,
                ";
            }
        } else {
            $unitOrderSql = '';
        }

        $stmt = $this->db->prepare("
            SELECT dtv.system_placeholders
            FROM document_templates tmpl
            JOIN document_template_versions dtv
              ON dtv.template_id = tmpl.id
             AND dtv.is_active = 1
            WHERE tmpl.document_type_id = :document_type_id
              AND tmpl.is_active = 1
            ORDER BY {$unitOrderSql} dtv.created_at DESC, dtv.id DESC
        ");
        $stmt->execute($params);

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $rawPlaceholders) {
            $markers = $this->decodeTemplateRules($rawPlaceholders);
            if ($markers !== []) {
                return $markers;
            }
        }

        $stmtType = $this->db->prepare("SELECT system_placeholders FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmtType->execute(['id' => $documentTypeId]);
        $masterPlaceholders = $stmtType->fetchColumn();

        return $this->decodeTemplateRules($masterPlaceholders !== false ? $masterPlaceholders : null);
    }

    /**
     * Tentukan daftar penanda sistem wajib untuk jenis dokumen & unit akademik mahasiswa.
     * Memprioritaskan penanda dari template aktif, lalu fallback ke aturan jenis dokumen & Rute Persetujuan Default.
     *
     * @param array<string, mixed> $docType
     * @return string[]
     */
    public function resolveRequiredMarkers(array $docType, ?int $academicUnitId = null): array {
        if (($docType['category'] ?? '') === 'tanda_tangan_mandiri') {
            return ['{{ttd}}'];
        }

        $documentTypeId = (int) ($docType['id'] ?? 0);
        $activeMarkers = $this->getActiveTemplateMarkers($documentTypeId, $academicUnitId);
        if ($activeMarkers !== []) {
            return array_values(array_unique($activeMarkers));
        }

        $markers = [];
        if (!empty($docType['requires_letter_number'])) {
            $markers[] = '{{nomor_surat}}';
        }
        $markers[] = '{{qr_verifikasi}}';

        if (($docType['review_scope'] ?? '') === 'dosen') {
            $markers[] = '{{ttd}}';
            return array_values(array_unique($markers));
        }

        if ($documentTypeId > 0) {
            $stmt = $this->db->prepare("
                SELECT signature_marker
                FROM approval_routes
                WHERE document_type_id = :dt_id
                  AND action_type = 'sign'
                  AND role_type != 'staff_tu'
                ORDER BY step_order ASC
            ");
            $stmt->execute(['dt_id' => $documentTypeId]);
            $assignedMarkers = self::assignNumberedSignatureMarkers($stmt->fetchAll(PDO::FETCH_COLUMN));
            foreach ($assignedMarkers as $assignedMarker) {
                $markers[] = $assignedMarker;
            }
        }

        return array_values(array_unique($markers));
    }

    /**
     * Mengembalikan daftar slot penanda tanda tangan yang diharapkan untuk sebuah Jenis Dokumen
     * berdasarkan kategori/review_scope dan approval_routes (ADR-0016).
     *
     * @param array<string, mixed> $docType
     * @return string[]
     */
    public function getExpectedSignatureMarkers(array $docType): array {
        $category = self::resolveCategory($docType);
        $reviewScope = strtolower(trim((string) ($docType['review_scope'] ?? '')));
        if ($category === self::CATEGORY_TANDA_TANGAN_MANDIRI
            || $category === self::CATEGORY_LANGSUNG_DOSEN
            || $reviewScope === self::REVIEW_SCOPE_DOSEN
        ) {
            return [self::MARKER_SINGLE_TTD];
        }

        $documentTypeId = (int) ($docType['id'] ?? 0);
        if ($documentTypeId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT signature_marker
            FROM approval_routes
            WHERE document_type_id = :dt_id
              AND action_type = 'sign'
              AND role_type != 'staff_tu'
            ORDER BY step_order ASC, id ASC
        ");
        $stmt->execute(['dt_id' => $documentTypeId]);
        return self::assignNumberedSignatureMarkers($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /**
     * Memvalidasi daftar penanda dari berkas .docx terhadap slot tanda tangan yang diharapkan
     * (kecocokan 1-ke-1 per ADR-0016) serta kewajiban {{nomor_surat}} untuk jalur pejabat.
     *
     * @param string[] $sourceMarkers
     * @param string[] $expectedSigMarkers
     * @return string|null Pesan galat jika tidak valid, null jika valid.
     */
    public static function validateDocxMarkersAgainstRoute(
        array $sourceMarkers,
        array $expectedSigMarkers,
        bool $requireLetterNumber
    ): ?string {
        $normalizedAll = [];
        $actualSigMarkers = [];
        foreach ($sourceMarkers as $marker) {
            $normalizedMarker = strtolower(trim((string) $marker));
            if ($normalizedMarker === '') {
                continue;
            }
            if (!in_array($normalizedMarker, $normalizedAll, true)) {
                $normalizedAll[] = $normalizedMarker;
            }
            if (preg_match(self::ANY_TTD_PATTERN, $normalizedMarker) === 1) {
                if (!in_array($normalizedMarker, $actualSigMarkers, true)) {
                    $actualSigMarkers[] = $normalizedMarker;
                }
            }
        }

        if ($requireLetterNumber && !in_array('{{nomor_surat}}', $normalizedAll, true)) {
            return 'Penanda tidak cocok: {{nomor_surat}} wajib ada pada berkas template .docx untuk jalur pejabat.';
        }

        $normalizedExpected = array_values(array_unique(array_map(
            static fn (string $m): string => strtolower(trim($m)),
            $expectedSigMarkers
        )));

        $unexpectedMarkers = array_values(array_diff($actualSigMarkers, $normalizedExpected));
        if (!empty($unexpectedMarkers)) {
            return 'Penanda tidak cocok: ' . implode(', ', $unexpectedMarkers)
                . ' ada di template tetapi tidak sesuai dengan slot langkah Tanda Tangan pada alur ('
                . (empty($normalizedExpected) ? 'tidak ada langkah Tanda Tangan' : implode(', ', $normalizedExpected)) . ').';
        }

        $missingMarkers = array_values(array_diff($normalizedExpected, $actualSigMarkers));
        if (!empty($missingMarkers)) {
            return 'Penanda tidak cocok: slot ' . implode(', ', $missingMarkers)
                . ' wajib ada di template sesuai langkah Tanda Tangan pada alur.';
        }

        return null;
    }

    /**
     * Mempertahankan slot `signature_marker` eksplisit yang sudah ada dan mengisi slot kosong
     * secara berurutan (`{{ttd_1}}`, `{{ttd_2}}`, dst.) tanpa tabrakan.
     *
     * @param array<int, mixed> $rawMarkers
     * @return string[]
     */
    public static function assignNumberedSignatureMarkers(array $rawMarkers): array {
        $usedMarkers = [];
        $normalized = [];
        foreach (array_values($rawMarkers) as $idx => $rawMarker) {
            $explicit = strtolower(trim((string) ($rawMarker ?? '')));
            if ($explicit !== '' && !isset($usedMarkers[$explicit])) {
                $normalized[$idx] = $explicit;
                $usedMarkers[$explicit] = true;
            } else {
                $normalized[$idx] = null;
            }
        }

        $nextSlot = 1;
        $result = [];
        foreach ($normalized as $marker) {
            if ($marker !== null) {
                $result[] = $marker;
                continue;
            }
            while (isset($usedMarkers['{{ttd_' . $nextSlot . '}}'])) {
                $nextSlot++;
            }
            $assigned = '{{ttd_' . $nextSlot . '}}';
            $usedMarkers[$assigned] = true;
            $result[] = $assigned;
            $nextSlot++;
        }

        return $result;
    }

    /**
     * Memvalidasi bahwa slot `signature_marker` memenuhi standar cutover ADR-0016
     * (`{{ttd}}` atau `{{ttd_1}}`, `{{ttd_2}}`, dst.), menolak nilai kosong maupun token jabatan lama.
     */
    public static function assertValidSignatureMarker(?string $marker, string $contextMessage = ''): string {
        $normalized = strtolower(trim((string) ($marker ?? '')));
        if ($normalized === '' || ($normalized !== '{{ttd}}' && preg_match(self::NUMBERED_TTD_PATTERN, $normalized) !== 1)) {
            $prefix = $contextMessage !== '' ? rtrim($contextMessage, '. ') . '. ' : '';
            throw new \RuntimeException(
                $prefix . 'Slot penanda tanda tangan (signature_marker) wajib berupa {{ttd}} atau {{ttd_1}}, {{ttd_2}}, dst. '
                . 'Tetapkan slot penanda yang valid melalui Ubah Alur.'
            );
        }
        return $normalized;
    }

    /**
     * Mengklasifikasikan label jabatan struktural ke token kanonis ('kajur' | 'kaprodi' | 'sekjur' | null).
     */
    public static function classifyStructuralRole(string $role): ?string {
        $normalized = strtolower(trim($role));
        if (str_contains($normalized, 'kajur')
            || str_contains($normalized, 'ketua jurusan')
            || str_contains($normalized, 'kepala jurusan')) {
            return 'kajur';
        }
        if (str_contains($normalized, 'kaprodi')
            || str_contains($normalized, 'ketua prodi')
            || str_contains($normalized, 'ketua program studi')
            || str_contains($normalized, 'kepala prodi')
            || str_contains($normalized, 'kepala program studi')) {
            return 'kaprodi';
        }
        if (str_contains($normalized, 'sekjur')
            || str_contains($normalized, 'sekretaris jurusan')) {
            return 'sekjur';
        }
        return null;
    }

    /**
     * Mengambil daftar jenis dokumen aktif yang berada dalam lingkup Unit Akademik Staff TU
     * (milik unit sendiri, prodi anak bagi Staff TU Jurusan, jurusan induk bagi Staff TU Program Studi,
     * serta jenis global NULL sebagai fallback terakhir).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTypesForStaffUnit(int $staffUnitId): array {
        if ($staffUnitId <= 0) {
            return [];
        }

        $unit = $this->findAcademicUnit($staffUnitId);
        if ($unit === null) {
            return [];
        }

        $unitType = strtolower(trim((string) ($unit['type'] ?? '')));
        $params = [
            'own_unit_id' => $staffUnitId,
        ];
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'staff_unit_hidden');

        if ($unitType === 'jurusan') {
            $scopeWhere = "(
                dt.academic_unit_id = :own_unit_id
                OR dt.academic_unit_id IN (SELECT child.id FROM academic_units child WHERE child.parent_id = :jurusan_parent_id)
                OR dt.academic_unit_id IS NULL
            )";
            $params['jurusan_parent_id'] = $staffUnitId;
            $orderExpr = "CASE WHEN dt.academic_unit_id = :order_own_id THEN 0 WHEN dt.academic_unit_id IS NOT NULL THEN 1 ELSE 2 END ASC";
            $params['order_own_id'] = $staffUnitId;
        } else {
            $parentId = isset($unit['parent_id']) && $unit['parent_id'] !== null ? (int) $unit['parent_id'] : null;
            if ($parentId !== null && $parentId > 0) {
                $scopeWhere = "(
                    dt.academic_unit_id = :own_unit_id
                    OR dt.academic_unit_id = :parent_jurusan_id
                    OR dt.academic_unit_id IS NULL
                )";
                $params['parent_jurusan_id'] = $parentId;
                $orderExpr = "CASE WHEN dt.academic_unit_id = :order_own_id THEN 0 WHEN dt.academic_unit_id = :order_parent_id THEN 1 ELSE 2 END ASC";
                $params['order_own_id'] = $staffUnitId;
                $params['order_parent_id'] = $parentId;
            } else {
                $scopeWhere = "(dt.academic_unit_id = :own_unit_id OR dt.academic_unit_id IS NULL)";
                $orderExpr = "CASE WHEN dt.academic_unit_id = :order_own_id THEN 0 ELSE 1 END ASC";
                $params['order_own_id'] = $staffUnitId;
            }
        }

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.is_active = 1
              AND {$hiddenExclusion}
              AND {$scopeWhere}
            ORDER BY {$orderExpr}, dt.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateRuleFields'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif.
     * Bila unit diberikan, gunakan aturan visibilitas mahasiswa (Prodi + Jurusan induk).
     */
    public function getActiveTypes(?int $academicUnitId = null): array {
        if ($academicUnitId !== null && $academicUnitId > 0) {
            return $this->getActiveTypesForStudent($academicUnitId);
        }
        $params = [];
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql($this->table, $params, 'active_hidden');
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE is_active = 1 AND {$hiddenExclusion} ORDER BY name ASC");
        $stmt->execute($params);
        return array_map([$this, 'hydrateRuleFields'], $stmt->fetchAll());
    }

    /**
     * Mengambil daftar Jenis Dokumen aktif untuk dropdown filter Antrean Dokumen Staff TU,
     * diselaraskan dengan Lingkup Pemeriksaan (review_scope) dan Unit Akademik akun Staff TU.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTypesForStaffQueue(int $academicUnitId, string $unitType = 'prodi'): array {
        if ($academicUnitId <= 0) {
            return [];
        }

        $normalizedUnitType = strtolower(trim($unitType));
        $params = [
            'category' => self::CATEGORY_PEJABAT,
            'unit_id'  => $academicUnitId,
        ];
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'queue_hidden');

        if ($normalizedUnitType === 'jurusan') {
            $scopeClause = 'dt.review_scope = :scope_jurusan';
            $params['scope_jurusan'] = self::REVIEW_SCOPE_JURUSAN;
            $unitPredicate = 'dt.academic_unit_id IS NULL OR dt.academic_unit_id = :unit_id';
        } else {
            $parentJurusanId = $this->resolveParentJurusanId($academicUnitId);
            $scopeClause = 'dt.review_scope = :scope_prodi';
            $params['scope_prodi'] = self::REVIEW_SCOPE_PRODI;
            $unitPredicate = 'dt.academic_unit_id IS NULL OR dt.academic_unit_id = :unit_id';
            if ($parentJurusanId !== null) {
                $unitPredicate .= ' OR dt.academic_unit_id = :parent_jurusan_id';
                $params['parent_jurusan_id'] = $parentJurusanId;
            }
        }

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.is_active = 1
              AND dt.category = :category
              AND {$hiddenExclusion}
              AND {$scopeClause}
              AND ({$unitPredicate})
            ORDER BY dt.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateRuleFields'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Jenis dokumen yang boleh diajukan oleh mahasiswa pada Prodi tertentu.
     *
     * Aturan:
     * - tipe milik Prodi  : hanya terlihat oleh Prodi tersebut
     * - tipe milik Jurusan: terlihat oleh seluruh Prodi anak, termasuk jika pemeriksaan awalnya di Prodi
     * - tipe global (NULL): terlihat oleh semua
     */
    public function getActiveTypesForStudent(int $prodiId, bool $includeSelfSign = false): array {
        $visibility = $this->studentVisibilitySql($prodiId, $includeSelfSign);

        $stmt = $this->db->prepare($visibility['sql'] . " ORDER BY dt.name ASC");
        $stmt->execute($visibility['params']);
        return array_map([$this, 'hydrateRuleFields'], $stmt->fetchAll());
    }

    /**
     * Mengambil satu jenis dokumen aktif yang boleh diajukan mahasiswa Prodi tersebut.
     * Mengembalikan null untuk tipe nonaktif, tipe unit lain, atau tipe lintas Jurusan.
     */
    public function findActiveTypeForStudent(int $typeId, int $prodiId): ?array {
        if ($typeId <= 0 || $prodiId <= 0) {
            return null;
        }

        $visibility = $this->studentVisibilitySql($prodiId);
        $sql = $visibility['sql'] . " AND dt.id = :type_id LIMIT 1";
        $params = $visibility['params'];
        $params['type_id'] = $typeId;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateRuleFields($row) : null;
    }

    /**
     * Membangun predikat SQL dan parameter cakupan unit akademik untuk jenis dokumen 'pejabat'
     * (Jurusan induk, seluruh Prodi anak di bawah Jurusan tersebut, atau global NULL;
     * mendukung fallback Prodi yatim tanpa parent_id).
     *
     * @return array{where: string, params: array<string, int>, jurusan_id: ?int}|null
     */
    private function pejabatUnitScopeSql(int $unitId, string $paramPrefix = 'pejabat_scope'): ?array {
        if ($unitId <= 0) {
            return null;
        }

        $unit = $this->findAcademicUnit($unitId);
        if ($unit === null) {
            return null;
        }

        $unitType = strtolower(trim((string) ($unit['type'] ?? '')));
        if ($unitType === 'jurusan') {
            $jurusanId = $unitId;
        } elseif ($unitType === 'prodi') {
            $jurusanId = isset($unit['parent_id']) && $unit['parent_id'] !== null ? (int) $unit['parent_id'] : 0;
        } else {
            return null;
        }

        if ($jurusanId > 0) {
            $jurParam = $paramPrefix . '_jurusan_id';
            $parentParam = $paramPrefix . '_parent_id';
            return [
                'where' => "(
                    dt.academic_unit_id = :{$jurParam}
                    OR dt.academic_unit_id IN (
                        SELECT child.id
                        FROM academic_units child
                        WHERE child.parent_id = :{$parentParam}
                    )
                    OR dt.academic_unit_id IS NULL
                )",
                'params' => [
                    $jurParam    => $jurusanId,
                    $parentParam => $jurusanId,
                ],
                'jurusan_id' => $jurusanId,
            ];
        }

        $unitParam = $paramPrefix . '_unit_id';
        return [
            'where' => "(dt.academic_unit_id = :{$unitParam} OR dt.academic_unit_id IS NULL)",
            'params' => [
                $unitParam => $unitId,
            ],
            'jurusan_id' => null,
        ];
    }

    /**
     * Mengambil daftar Jenis Dokumen aktif berkategori 'pejabat' dalam cakupan satu Jurusan
     * (milik Jurusan itu sendiri, Prodi anak di bawah Jurusan tersebut, atau global NULL;
     * mendukung fallback Prodi tanpa parent_id), tidak termasuk kode sistem tersembunyi (SYS-LAINNYA).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActivePejabatTypesForJurusan(int $jurusanId): array {
        $scope = $this->pejabatUnitScopeSql($jurusanId, 'jur_pejabat');
        if ($scope === null) {
            return [];
        }

        $orderUnitId = $scope['jurusan_id'] ?? $jurusanId;
        $params = array_merge($scope['params'], [
            'category'      => self::CATEGORY_PEJABAT,
            'order_unit_id' => $orderUnitId,
        ]);
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'jur_pejabat_hidden');

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.is_active = 1
              AND dt.category = :category
              AND {$hiddenExclusion}
              AND {$scope['where']}
            ORDER BY
                CASE
                    WHEN dt.academic_unit_id = :order_unit_id THEN 0
                    WHEN dt.academic_unit_id IS NOT NULL THEN 1
                    ELSE 2
                END ASC,
                dt.name ASC,
                dt.id ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrateRuleFields'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Memverifikasi dan mengambil satu Jenis Dokumen aktif berkategori 'pejabat'
     * yang sah untuk unit tujuan (Jurusan atau Prodi di bawah Jurusan induknya),
     * tidak termasuk kode sistem tersembunyi (SYS-LAINNYA).
     */
    public function findActivePejabatTypeForUnit(int $typeId, int $targetUnitId): ?array {
        if ($typeId <= 0 || $targetUnitId <= 0) {
            return null;
        }

        $scope = $this->pejabatUnitScopeSql($targetUnitId, 'find_pejabat');
        if ($scope === null) {
            return null;
        }

        $params = array_merge($scope['params'], [
            'type_id'  => $typeId,
            'category' => self::CATEGORY_PEJABAT,
        ]);
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'find_pejabat_hidden');

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.id = :type_id
              AND dt.is_active = 1
              AND dt.category = :category
              AND {$hiddenExclusion}
              AND {$scope['where']}
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateRuleFields($row) : null;
    }

    /**
     * Mengambil satu jenis dokumen aktif berkategori tanda_tangan_mandiri.
     */
    public function findActiveSelfSignType(): ?array {
        $stmt = $this->db->prepare("
            SELECT dt.*, au.name AS academic_unit_name, au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.category = 'tanda_tangan_mandiri'
              AND dt.is_active = 1
            ORDER BY dt.id ASC
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateRuleFields($row) : null;
    }

    /**
     * Jenis sistem tersembunyi untuk pengajuan "Lainnya" berbasis usulan alur dan pemeriksaan Staff TU.
     * Bila belum tersedia pada database, otomatis dibuatkan secara idempoten.
     */
    public function findActiveLainnyaType(): ?array {
        return $this->findOrProvisionSystemType(
            self::CODE_LAINNYA,
            'Pengajuan Bebas Template (Lainnya)',
            self::CATEGORY_PEJABAT,
            self::REVIEW_SCOPE_PRODI,
            'Jenis sistem untuk pengajuan bebas template (Lainnya) melalui pemeriksaan Staff TU.',
            '["{{ttd_1}}"]'
        );
    }

    private function findOrProvisionSystemType(
        string $code,
        string $name,
        string $category,
        string $reviewScope,
        string $description,
        string $systemPlaceholders
    ): ?array {
        $selectSql = "
            SELECT dt.*, au.name AS academic_unit_name, au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.code = :code
              AND dt.is_active = 1
              AND dt.review_scope = :review_scope
            LIMIT 1
        ";

        $stmt = $this->db->prepare($selectSql);
        $stmt->execute([
            'code'         => $code,
            'review_scope' => $reviewScope,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $this->hydrateRuleFields($row);
        }

        $this->db->exec(
            "SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types))"
        );

        $provision = $this->db->prepare("
            INSERT INTO {$this->table} (
                name, code, category, review_scope, academic_unit_id,
                requires_letter_number, description, system_placeholders, is_active
            ) VALUES (
                :name, :code, :category, :review_scope, NULL,
                0, :description, :system_placeholders, 1
            )
            ON CONFLICT (code) DO UPDATE SET
                name = EXCLUDED.name,
                category = EXCLUDED.category,
                review_scope = EXCLUDED.review_scope,
                academic_unit_id = NULL,
                requires_letter_number = 0,
                description = EXCLUDED.description,
                system_placeholders = EXCLUDED.system_placeholders,
                is_active = 1
        ");
        $provision->execute([
            'name'                => $name,
            'code'                => $code,
            'category'            => $category,
            'review_scope'        => $reviewScope,
            'description'         => $description,
            'system_placeholders' => $systemPlaceholders,
        ]);

        $stmt->execute([
            'code'         => $code,
            'review_scope' => $reviewScope,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrateRuleFields($row) : null;
    }

    /**
     * Predikat SQL visibilitas jenis dokumen untuk mahasiswa.
     *
     * @return array{sql: string, params: array<string, int>}
     */
    private function studentVisibilitySql(int $prodiId, bool $includeSelfSign = false): array {
        $parentId = $this->resolveParentJurusanId($prodiId);
        $params = ['prodi_id' => $prodiId];
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'student_hidden');
        $selfSignClause = $includeSelfSign ? '' : "AND dt.category <> 'tanda_tangan_mandiri'";

        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON au.id = dt.academic_unit_id
            WHERE dt.is_active = 1
              AND {$hiddenExclusion}
              {$selfSignClause}
              AND (
                  dt.academic_unit_id IS NULL
                  OR dt.academic_unit_id = :prodi_id
        ";

        if ($parentId !== null) {
            $sql .= " OR (au.type = 'jurusan' AND dt.academic_unit_id = :parent_jurusan_id)";
            $params['parent_jurusan_id'] = $parentId;
        }

        $sql .= ")";
        return ['sql' => $sql, 'params' => $params];
    }

    public function resolveParentJurusanId(int $prodiId): ?int {
        if ($prodiId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT parent_id
            FROM academic_units
            WHERE id = :id AND type = 'prodi'
            LIMIT 1
        ");
        $stmt->execute(['id' => $prodiId]);
        $parentId = $stmt->fetchColumn();

        return ($parentId !== false && $parentId !== null) ? (int) $parentId : null;
    }

    public function getAcademicUnitName(int $unitId): ?string {
        if ($unitId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare("SELECT name FROM academic_units WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $unitId]);
        $name = $stmt->fetchColumn();
        return ($name !== false && $name !== null && trim((string) $name) !== '') ? (string) $name : null;
    }

    /**
     * Mengambil jenis dokumen berdasarkan ID beserta detail rute approval-nya.
     * Jika $managedUnitIds diberikan, tipe di luar unit tersebut dianggap tidak ada.
     */
    public function getTypeWithRoute(int $id, ?array $managedUnitIds = null): ?array {
        $sql = "
            SELECT dt.*,
                   au.name AS academic_unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            WHERE dt.id = :id
        ";
        $params = ['id' => $id];
        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();
        if (!$res) {
            return null;
        }

        $res['id'] = (int) $res['id'];
        $res['is_active'] = (int) ($res['is_active'] ?? 1);
        $res['academic_unit_id'] = isset($res['academic_unit_id']) ? (int) $res['academic_unit_id'] : null;
        $res['review_scope'] = (string) ($res['review_scope'] ?? 'prodi');
        $res['category_badge'] = $this->resolveFunctionalCategoryBadge($res);
        $res['flow_type'] = $this->isDirectFlow($res) ? 'direct_lecturer' : 'steps';
        $res['examiner'] = ($res['flow_type'] === 'direct_lecturer' || $res['review_scope'] === 'none')
            ? '-'
            : ($res['review_scope'] === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi');

        $routeStmt = $this->db->prepare("
            SELECT id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker
            FROM approval_routes
            WHERE document_type_id = :dt_id
            ORDER BY step_order ASC, id ASC
        ");
        $routeStmt->execute(['dt_id' => $id]);
        $res['approval_routes'] = $routeStmt->fetchAll() ?: [];

        $tmplStmt = $this->db->prepare("
            SELECT dt.id,
                   dt.name,
                   dtv.file_name,
                   dtv.file_path,
                   dtv.file_size_kb,
                   dtv.version_string,
                   dt.updated_at,
                   dt.created_at
            FROM document_templates dt
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id AND dtv.is_active = 1
            WHERE dt.document_type_id = :dt_id
            ORDER BY dt.id DESC
            LIMIT 1
        ");
        $tmplStmt->execute(['dt_id' => $id]);
        $res['active_template'] = $tmplStmt->fetch() ?: null;

        return $this->hydrateRuleFields($res);
    }

    /**
     * Mengambil daftar label tahapan rute persetujuan default dari tabel approval_routes.
     *
     * @return string[]
     */
    public function getApprovalRouteStepLabels(int $documentTypeId): array {
        if ($documentTypeId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare("
            SELECT role_label
            FROM approval_routes
            WHERE document_type_id = :dt_id
            ORDER BY step_order ASC, id ASC
        ");
        $stmt->execute(['dt_id' => $documentTypeId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        return self::normalizeStepLabels($rows);
    }

    /**
     * Mengambil label tahapan Rute Persetujuan Default (non-staff_tu) secara batch
     * untuk sekumpulan Jenis Dokumen.
     *
     * @param int[] $documentTypeIds
     * @return array<int, string[]>
     */
    public function getNonStaffApprovalRouteLabelsByTypeIds(array $documentTypeIds): array {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $documentTypeIds),
            static fn (int $id): bool => $id > 0
        )));
        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $docTypeId) {
            $key = 'dt_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $docTypeId;
        }

        $stmt = $this->db->prepare("
            SELECT document_type_id, role_label
            FROM approval_routes
            WHERE document_type_id IN (" . implode(', ', $placeholders) . ")
              AND role_type != 'staff_tu'
            ORDER BY document_type_id ASC, step_order ASC, id ASC
        ");
        $stmt->execute($params);

        $grouped = [];
        foreach ($stmt->fetchAll() as $route) {
            $label = trim((string) ($route['role_label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $grouped[(int) $route['document_type_id']][] = $label;
        }

        return $grouped;
    }

    /**
     * Mengambil daftar dosen tujuan yang valid untuk mahasiswa pada unit tertentu.
     * Mencakup Prodi mahasiswa, Jurusan induknya, serta afiliasi mengajar (lecturer_affiliations);
     * tidak memakai unit hard-code.
     */
    public function getSignersByUnit(int $academicUnitId): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip,
                   l.academic_unit_id, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
              AND (
                  l.academic_unit_id = :unit_exact
                  OR l.academic_unit_id = (
                      SELECT parent_id FROM academic_units
                      WHERE id = :unit_parent_lookup AND type = 'prodi'
                      LIMIT 1
                  )
                  OR EXISTS (
                      SELECT 1 FROM academic_units child
                      WHERE child.parent_id = :unit_child_lookup
                        AND child.id = l.academic_unit_id
                  )
                  OR EXISTS (
                      SELECT 1
                      FROM lecturer_affiliations la
                      WHERE la.lecturer_id = l.id
                        AND (
                            la.academic_unit_id = :aff_unit_exact
                            OR la.academic_unit_id = (
                                SELECT parent_id FROM academic_units
                                WHERE id = :aff_unit_parent_lookup AND type = 'prodi'
                                LIMIT 1
                            )
                        )
                  )
              )
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'unit_exact'             => $academicUnitId,
            'unit_parent_lookup'     => $academicUnitId,
            'unit_child_lookup'      => $academicUnitId,
            'aff_unit_exact'         => $academicUnitId,
            'aff_unit_parent_lookup' => $academicUnitId,
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil semua dosen/penandatangan lintas unit (fallback untuk "Lainnya").
     */
    public function getAllSigners(): array {
        $sql = "
            SELECT l.user_id AS id, l.id AS lecturer_id, l.user_id, l.name, l.nip AS nim_nip, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.role = 'dosen'
              AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil Staff TU aktif yang bertugas pada unit pemeriksa,
     * memprioritaskan service_category jika diberikan.
     */
    public function getStaffByUnit(int $academicUnitId, ?string $serviceCategory = null): ?array {
        $params = ['unit_exact' => $academicUnitId];
        $orderSql = 'st.id ASC';
        $normalizedCategory = $serviceCategory !== null ? trim($serviceCategory) : '';
        if ($normalizedCategory !== '') {
            $params['service_category'] = $normalizedCategory;
            $orderSql = 'CASE WHEN st.service_category = :service_category THEN 0 ELSE 1 END ASC, st.id ASC';
        }

        $sql = "
            SELECT st.id, st.user_id, st.name, st.nip AS nim_nip, st.academic_unit_id,
                   st.service_category, au.name AS unit_name
            FROM staff st
            JOIN users u ON u.id = st.user_id
            LEFT JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu'
              AND u.is_active = 1
              AND st.academic_unit_id = :unit_exact
            ORDER BY {$orderSql}
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    /**
     * Daftar unit yang boleh dikelola seorang Staff TU.
     * Admin Jurusan mengelola Jurusan-nya dan seluruh Prodi anak.
     */
    public function getManagedUnitIds(int $staffUnitId): array {
        $ids = [$staffUnitId];

        $stmt = $this->db->prepare("
            SELECT id FROM academic_units
            WHERE parent_id = :parent_id AND type = 'prodi'
            ORDER BY id ASC
        ");
        $stmt->execute(['parent_id' => $staffUnitId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $childId) {
            $ids[] = (int) $childId;
        }

        return array_values(array_unique($ids));
    }

    /**
     * Unit yang dapat dipilih saat mengelola jenis dokumen (Jurusan + Prodi anak).
     */
    public function getManagedUnits(int $staffUnitId): array {
        $ids = $this->getManagedUnitIds($staffUnitId);
        if ($ids === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $unitId) {
            $key = 'unit_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $unitId;
        }

        $stmt = $this->db->prepare("
            SELECT id, name, code, type, parent_id
            FROM academic_units
            WHERE id IN (" . implode(', ', $placeholders) . ")
              AND is_active = 1
            ORDER BY CASE type WHEN 'jurusan' THEN 1 WHEN 'prodi' THEN 2 ELSE 3 END, name ASC
        ");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar master jenis dokumen untuk Staff TU dari database permanen MySQL.
     */
    public function getStaffDocumentTypes(
        ?string $search = null,
        ?string $category = null,
        ?string $status = null,
        ?array $managedUnitIds = null
    ): array {
        $sql = "
            SELECT dt.*,
                   au.name AS unit_name,
                   au.type AS unit_type,
                   tmpl.id AS template_id,
                   tmpl.file_path AS template_file_path,
                   tmpl.version AS template_version_num,
                   tmpl.updated_at AS template_updated_at,
                   dtv.version_string AS template_version_string
            FROM {$this->table} dt
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN document_templates tmpl ON tmpl.id = (
                SELECT t2.id FROM document_templates t2
                WHERE t2.document_type_id = dt.id AND t2.is_active = 1
                ORDER BY t2.id ASC
                LIMIT 1
            )
            LEFT JOIN document_template_versions dtv ON dtv.id = (
                SELECT v2.id FROM document_template_versions v2
                WHERE v2.template_id = tmpl.id AND v2.is_active = 1
                ORDER BY v2.id DESC
                LIMIT 1
            )
            WHERE 1=1
        ";

        $params = [];
        $hiddenExclusion = $this->hiddenSystemCodesExclusionSql('dt', $params, 'staff_master_hidden');
        $sql .= " AND {$hiddenExclusion}";
        if (!empty($search)) {
            $sql .= " AND (dt.name ILIKE :search_name OR dt.code ILIKE :search_code OR dt.description ILIKE :search_desc)";
            $params['search_name'] = "%{$search}%";
            $params['search_code'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
        }

        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        // Ambil seluruh approval_routes yang relevan sekaligus
        $routesStmt = $this->db->query("SELECT * FROM approval_routes ORDER BY document_type_id ASC, step_order ASC");
        $allRoutes = $routesStmt->fetchAll();
        $routesByDocType = [];
        foreach ($allRoutes as $r) {
            $routesByDocType[(int) $r['document_type_id']][] = $r;
        }

        $items = [];
        foreach ($rows as $row) {
            $docId = (int) $row['id'];
            $name = (string) $row['name'];
            $catBadge = $this->resolveFunctionalCategoryBadge($row);

            if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
                if (strtolower($catBadge) !== strtolower($category)) {
                    continue;
                }
            }

            $isActive = (int) ($row['is_active'] ?? 1);
            $st = strtolower((string) $status);
            if ($st === 'active' || $st === 'aktif') {
                if ($isActive !== 1) {
                    continue;
                }
            } elseif ($st === 'inactive' || $st === 'nonaktif') {
                if ($isActive !== 0) {
                    continue;
                }
            }

            // Alur persetujuan
            $isDirect = $this->isDirectFlow($row);
            $flowType = $isDirect ? 'direct_lecturer' : 'steps';
            $routes = $routesByDocType[$docId] ?? [];
            $reviewScope = (string) ($row['review_scope'] ?? 'prodi');

            $examiner = '-';
            $flowSteps = [];
            $signaturesCount = 0;
            $accCount = 0;

            if ($isDirect) {
                $examiner = '-';
                $flowSteps = [];
                $flowSubtext = '';
                $signaturesCount = 1;
            } elseif (!empty($routes)) {
                foreach ($routes as $route) {
                    $rType = $route['role_type'] ?? '';
                    $rAction = $route['action_type'] ?? '';
                    $rLabel = $route['role_label'] ?? 'Pejabat';

                    if ($rType === 'staff_tu') {
                        $examiner = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi';
                        $flowSteps[] = ['label' => 'Periksa', 'type' => 'periksa'];
                    } elseif ($rAction === 'sign') {
                        $signaturesCount++;
                        $flowSteps[] = ['label' => $rLabel, 'type' => 'ttd'];
                    } else {
                        $accCount++;
                        $flowSteps[] = ['label' => $rLabel, 'type' => 'acc'];
                    }
                }

                if ($signaturesCount > 0 && $accCount > 0) {
                    $flowSubtext = $signaturesCount . ' tanda tangan • ' . $accCount . ' ACC';
                } elseif ($signaturesCount > 1) {
                    $flowSubtext = $signaturesCount . ' tanda tangan';
                } elseif ($signaturesCount === 1) {
                    $flowSubtext = '1 tanda tangan';
                } else {
                    $flowSubtext = '';
                }
            } else {
                if ($reviewScope === 'none') {
                    $examiner = '-';
                    $flowSteps = [
                        ['label' => 'Kaprodi', 'type' => 'acc'],
                        ['label' => 'Kajur', 'type' => 'ttd'],
                    ];
                } else {
                    $examiner = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi';
                    $flowSteps = [
                        ['label' => 'Periksa', 'type' => 'periksa'],
                        ['label' => 'Kaprodi', 'type' => 'acc'],
                        ['label' => 'Kajur', 'type' => 'ttd'],
                    ];
                }
                $flowSubtext = '1 tanda tangan • 1 ACC';
                $signaturesCount = 1;
            }

            // Template info
            $hasTemplate = !empty($row['template_id']);
            $templateVer = $hasTemplate
                ? ($row['template_version_string'] ?: (!empty($row['template_version_num']) ? 'v' . $row['template_version_num'] . '.0' : '-'))
                : '-';
            $templateDate = $hasTemplate
                ? DocumentTemplateVersion::formatIndonesianDate($row['template_updated_at'] ?? $row['created_at'])
                : 'Belum ada template';

            $items[] = [
                'id'                  => $docId,
                'name'                => $name,
                'code'                => $row['code'],
                'category'            => $row['category'],
                'functional_category' => $row['functional_category'] ?? null,
                'category_badge'      => $catBadge,
                'review_scope'     => $reviewScope,
                'academic_unit_id' => isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : null,
                'unit_name'        => $row['unit_name'] ?? null,
                'unit_type'        => $row['unit_type'] ?? null,
                'description'      => $row['description'] ?? '',
                'examiner'         => $examiner,
                'flow_type'        => $flowType,
                'flow_steps'       => $flowSteps,
                'flow_subtext'     => $flowSubtext,
                'signatures_count' => $signaturesCount,
                'template_version' => $templateVer,
                'template_date'    => $templateDate,
                'is_active'        => $isActive,
            ];
        }

        return $items;
    }

    /**
     * Menghitung total data jenis dokumen untuk pill status tabs.
     */
    public function getStaffCounts(?string $search = null, ?string $category = null, ?array $managedUnitIds = null): array {
        $all = $this->getStaffDocumentTypes($search, $category, 'all', $managedUnitIds);
        $total = count($all);
        $active = 0;
        $inactive = 0;
        foreach ($all as $item) {
            if ((int) $item['is_active'] === 1) {
                $active++;
            } else {
                $inactive++;
            }
        }
        return [
            'total'    => $total,
            'active'   => $active,
            'inactive' => $inactive,
        ];
    }

    /**
     * Membuat jenis dokumen baru secara permanen di basis data.
     */
    public function createType(array $data): int {
        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $academicUnitId = isset($data['academic_unit_id']) ? (int) $data['academic_unit_id'] : 0;
        if ($academicUnitId <= 0) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen wajib dipilih.');
        }

        $unit = $this->findAcademicUnit($academicUnitId);
        if ($unit === null) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen tidak ditemukan.');
        }

        $reviewScope = $this->resolveReviewScope($data, $unit);
        $this->assertScopeMatchesUnit($reviewScope, $unit);

        $categoryEnum = $reviewScope === 'dosen' ? self::CATEGORY_LANGSUNG_DOSEN : self::CATEGORY_PEJABAT;
        $requiresLetterNumber = $categoryEnum === self::CATEGORY_PEJABAT ? 1 : 0;
        $functionalCategory = $this->normalizeFunctionalCategory($data['functional_category'] ?? null);

        // Buat kode alfanumerik unik jika tidak disediakan
        $code = trim((string) ($data['code'] ?? ''));
        if (empty($code)) {
            $code = $this->generateUniqueCode($name);
        }

        $ruleColumns = $this->encodeRuleColumns($data);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                INSERT INTO {$this->table} (
                    name, code, category, functional_category, review_scope, academic_unit_id, requires_letter_number,
                    description, editable_rules, restricted_rules, format_rules, system_placeholders,
                    is_active, created_at, updated_at
                ) VALUES (
                    :name, :code, :category, :functional_category, :review_scope, :academic_unit_id, :requires_letter_number,
                    :description, :editable_rules, :restricted_rules, :format_rules, :system_placeholders,
                    1, NOW(), NOW()
                )
                RETURNING id
            ");
            $stmt->execute(array_merge([
                'name'                   => $name,
                'code'                   => $code,
                'category'               => $categoryEnum,
                'functional_category'    => $functionalCategory,
                'review_scope'           => $reviewScope,
                'academic_unit_id'       => $academicUnitId,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
            ], $ruleColumns));

            $newId = (int) $stmt->fetchColumn();

            // Jika alur pejabat / antrean TU, simpan approval_routes dari payload atau fallback standar
            if ($categoryEnum === 'pejabat') {
                $workflowSteps = is_array($data['workflow_steps'] ?? null) ? $data['workflow_steps'] : [];
                $workflowActions = is_array($data['workflow_actions'] ?? null) ? $data['workflow_actions'] : [];
                $workflowMarkers = is_array($data['workflow_markers'] ?? null) ? $data['workflow_markers'] : [];
                if (!empty($workflowSteps)) {
                    $this->syncApprovalRoutes($newId, $reviewScope, $workflowSteps, $workflowActions, $workflowMarkers);
                } else {
                    $this->insertDefaultRoutes($newId, $reviewScope);
                }
            }

            $this->db->commit();
            return $newId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Memperbarui informasi jenis dokumen di basis data.
     */
    public function updateType(int $id, array $data, ?array $managedUnitIds = null): bool {
        if (!$this->isManagedBy($id, $managedUnitIds)) {
            return false;
        }

        $current = $this->find($id);
        if (!$current) {
            return false;
        }

        $name = trim((string) ($data['name'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $academicUnitId = isset($data['academic_unit_id'])
            ? (int) $data['academic_unit_id']
            : (int) ($current['academic_unit_id'] ?? 0);

        if ($academicUnitId <= 0) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen wajib dipilih.');
        }

        $unit = $this->findAcademicUnit($academicUnitId);
        if ($unit === null) {
            throw new \InvalidArgumentException('Unit pemilik jenis dokumen tidak ditemukan.');
        }

        $currentCategory = strtolower(trim((string) ($current['category'] ?? '')));
        if ($currentCategory === self::CATEGORY_TANDA_TANGAN_MANDIRI) {
            $reviewScope = self::REVIEW_SCOPE_NONE;
            $categoryEnum = self::CATEGORY_TANDA_TANGAN_MANDIRI;
            $requiresLetterNumber = 0;
        } else {
            $reviewScope = $this->resolveReviewScope($data, $unit);
            $this->assertScopeMatchesUnit($reviewScope, $unit);

            $categoryEnum = $reviewScope === 'dosen' ? self::CATEGORY_LANGSUNG_DOSEN : self::CATEGORY_PEJABAT;
            $requiresLetterNumber = $categoryEnum === self::CATEGORY_PEJABAT ? 1 : 0;
        }
        $functionalCategory = array_key_exists('functional_category', $data)
            ? $this->normalizeFunctionalCategory($data['functional_category'])
            : ($current['functional_category'] ?? null);

        $ruleColumns = $this->encodeRuleColumns($data, $current);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE {$this->table}
                SET name = :name,
                    category = :category,
                    functional_category = :functional_category,
                    review_scope = :review_scope,
                    academic_unit_id = :academic_unit_id,
                    requires_letter_number = :requires_letter_number,
                    description = :description,
                    editable_rules = :editable_rules,
                    restricted_rules = :restricted_rules,
                    format_rules = :format_rules,
                    system_placeholders = :system_placeholders,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute(array_merge([
                'name'                   => $name,
                'category'               => $categoryEnum,
                'functional_category'    => $functionalCategory,
                'review_scope'           => $reviewScope,
                'academic_unit_id'       => $academicUnitId,
                'requires_letter_number' => $requiresLetterNumber,
                'description'            => $description,
                'id'                     => $id,
            ], $ruleColumns));

            $oldAcademicUnitId = (int) ($current['academic_unit_id'] ?? 0);
            if ($oldAcademicUnitId !== $academicUnitId && $oldAcademicUnitId > 0) {
                $updTemplates = $this->db->prepare("
                    UPDATE document_templates
                    SET academic_unit_id = :academic_unit_id,
                        updated_at = NOW()
                    WHERE document_type_id = :dt_id
                      AND academic_unit_id = :old_academic_unit_id
                ");
                $updTemplates->execute([
                    'academic_unit_id'     => $academicUnitId,
                    'dt_id'                => $id,
                    'old_academic_unit_id' => $oldAcademicUnitId,
                ]);
            }

            // Sesuaikan approval_routes
            $workflowSteps = is_array($data['workflow_steps'] ?? null) ? array_values(array_filter(array_map('trim', $data['workflow_steps']))) : [];
            if ($categoryEnum === self::CATEGORY_TANDA_TANGAN_MANDIRI) {
                $delRoute = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :dt_id");
                $delRoute->execute(['dt_id' => $id]);
            } elseif ($reviewScope === 'dosen' || !empty($workflowSteps)) {
                $workflowActions = is_array($data['workflow_actions'] ?? null) ? $data['workflow_actions'] : [];
                $workflowMarkers = is_array($data['workflow_markers'] ?? null) ? $data['workflow_markers'] : [];
                $this->syncApprovalRoutes($id, $reviewScope, $workflowSteps, $workflowActions, $workflowMarkers);
            } elseif ($categoryEnum === 'pejabat') {
                $chk = $this->db->prepare("SELECT COUNT(*) FROM approval_routes WHERE document_type_id = :dt_id");
                $chk->execute(['dt_id' => $id]);
                if ((int) $chk->fetchColumn() === 0) {
                    $this->insertDefaultRoutes($id, $reviewScope);
                } elseif ($reviewScope === 'none') {
                    $delTu = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :dt_id AND role_type = 'staff_tu'");
                    $delTu->execute(['dt_id' => $id]);
                    if ($delTu->rowCount() > 0) {
                        $this->resequenceApprovalRoutes($id);
                    }
                } else {
                    $examinerLabel = $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi';
                    $chkTu = $this->db->prepare("SELECT COUNT(*) FROM approval_routes WHERE document_type_id = :dt_id AND role_type = 'staff_tu'");
                    $chkTu->execute(['dt_id' => $id]);
                    if ((int) $chkTu->fetchColumn() > 0) {
                        $updRoute = $this->db->prepare("
                            UPDATE approval_routes
                            SET role_label = :examiner
                            WHERE document_type_id = :dt_id AND role_type = 'staff_tu'
                        ");
                        $updRoute->execute([
                            'examiner' => $examinerLabel,
                            'dt_id' => $id,
                        ]);
                    } else {
                        $shiftNeg = $this->db->prepare("
                            UPDATE approval_routes
                            SET step_order = -(step_order + 1)
                            WHERE document_type_id = :dt_id
                        ");
                        $shiftNeg->execute(['dt_id' => $id]);

                        $shiftPos = $this->db->prepare("
                            UPDATE approval_routes
                            SET step_order = -step_order
                            WHERE document_type_id = :dt_id
                              AND step_order < 0
                        ");
                        $shiftPos->execute(['dt_id' => $id]);

                        $insTu = $this->db->prepare("
                            INSERT INTO approval_routes (
                                document_type_id, step_order, role_type, role_label, action_type, assigned_user_id
                            ) VALUES (:dt_id, 1, 'staff_tu', :examiner, 'verify', NULL)
                        ");
                        $insTu->execute([
                            'dt_id' => $id,
                            'examiner' => $examinerLabel,
                        ]);
                    }
                }
            } else {
                // Hapus route jika beralih ke langsung_dosen
                $delRoute = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :dt_id");
                $delRoute->execute(['dt_id' => $id]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Membalik status aktif/nonaktif jenis dokumen.
     */
    public function toggleStatus(int $id, ?array $managedUnitIds = null): bool {
        $sql = "
            UPDATE {$this->table}
            SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END,
                updated_at = NOW()
            WHERE id = :id
        ";
        $params = ['id' => $id];
        $sql .= $this->managedUnitFilter($managedUnitIds, $params);
        $sql = str_replace('dt.academic_unit_id', 'academic_unit_id', $sql);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    /**
     * Memeriksa apakah jenis dokumen telah digunakan pada transaksi dokumen atau tiket permintaan dosen.
     */
    public function hasTransactions(int $id): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM documents WHERE document_type_id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        if ($stmt->fetchColumn() !== false) {
            return true;
        }

        $stmtReq = $this->db->prepare("SELECT 1 FROM permintaan_dosen WHERE document_type_id = :id LIMIT 1");
        $stmtReq->execute(['id' => $id]);
        return $stmtReq->fetchColumn() !== false;
    }

    /**
     * Menghapus jenis dokumen dengan pencegahan hapus (integrity guard)
     * jika jenis dokumen sedang digunakan di tabel documents.
     */
    public function deleteType(int $id, ?array $managedUnitIds = null): bool {
        if (!$this->isManagedBy($id, $managedUnitIds)) {
            return false;
        }
        if ($this->hasTransactions($id)) {
            return false;
        }

        $pathsToClean = $this->collectLinkedTemplateFilePaths($id);

        $this->db->beginTransaction();
        try {
            $delRoutes = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :id");
            $delRoutes->execute(['id' => $id]);

            $delType = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
            $delType->execute(['id' => $id]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        foreach ($pathsToClean as $relPath) {
            if (!$this->isTemplateFilePathReferenced($relPath)) {
                FileUpload::deleteStoredFile($relPath);
            }
        }

        return true;
    }

    /**
     * Menghasilkan kode Jenis Dokumen alfanumerik yang terjamin unik terhadap tabel document_types.
     */
    private function generateUniqueCode(string $name): string {
        $prefix = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $name));
        $prefix = substr($prefix, 0, 8) ?: 'DOC';

        $stmtCheck = $this->db->prepare("SELECT 1 FROM {$this->table} WHERE code = :code LIMIT 1");
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $prefix . '-' . random_int(100, 999);
            $stmtCheck->execute(['code' => $candidate]);
            if ($stmtCheck->fetchColumn() === false) {
                return $candidate;
            }
        }

        return $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Mengumpulkan seluruh path berkas fisik template & versinya yang tertaut pada sebuah Jenis Dokumen.
     *
     * @return string[]
     */
    private function collectLinkedTemplateFilePaths(int $documentTypeId): array {
        $stmt = $this->db->prepare("
            SELECT dt.file_path AS tpl_path, dtv.file_path AS ver_path
            FROM document_templates dt
            LEFT JOIN document_template_versions dtv ON dtv.template_id = dt.id
            WHERE dt.document_type_id = :dt_id
        ");
        $stmt->execute(['dt_id' => $documentTypeId]);
        $paths = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            foreach (['tpl_path', 'ver_path'] as $col) {
                $p = trim((string) ($row[$col] ?? ''));
                if ($p !== '' && !in_array($p, $paths, true)) {
                    $paths[] = $p;
                }
            }
        }
        return $paths;
    }

    /**
     * Memeriksa apakah path berkas template masih dirujuk oleh template atau versi lain di DB.
     */
    private function isTemplateFilePathReferenced(string $relPath): bool {
        $stmt1 = $this->db->prepare("SELECT 1 FROM document_templates WHERE file_path = :p LIMIT 1");
        $stmt1->execute(['p' => $relPath]);
        if ($stmt1->fetchColumn() !== false) {
            return true;
        }
        $stmt2 = $this->db->prepare("SELECT 1 FROM document_template_versions WHERE file_path = :p LIMIT 1");
        $stmt2->execute(['p' => $relPath]);
        return $stmt2->fetchColumn() !== false;
    }

    private function isDirectFlow(array $row): bool {
        $scope = (string) ($row['review_scope'] ?? 'prodi');
        $category = (string) ($row['category'] ?? 'pejabat');
        return $scope === 'dosen' || $category === 'langsung_dosen' || $category === 'tanda_tangan_mandiri';
    }

    private function findAcademicUnit(int $unitId): ?array {
        $stmt = $this->db->prepare("
            SELECT id, type, parent_id
            FROM academic_units
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $unitId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function resolveReviewScope(array $data, array $unit): string {
        $scope = strtolower(trim((string) ($data['review_scope'] ?? '')));

        if ($scope === '') {
            $flowDestination = strtolower(trim((string) ($data['flow_destination'] ?? '')));
            if ($flowDestination === 'direct_lecturer') {
                $scope = 'dosen';
            } else {
                $scope = ($unit['type'] ?? '') === 'jurusan' ? 'jurusan' : 'prodi';
            }
        }

        if (!in_array($scope, self::REVIEW_SCOPES, true)) {
            throw new \InvalidArgumentException('Tujuan pemeriksaan harus prodi, jurusan, none, atau dosen.');
        }

        return $scope;
    }

    private function hydrateRuleFields(array $row): array {
        return array_merge($row, self::parseRuleColumns($row));
    }

    private function assertScopeMatchesUnit(string $scope, array $unit): void {
        $unitType = (string) ($unit['type'] ?? '');
        if ($scope === 'prodi' && !in_array($unitType, ['prodi', 'jurusan'], true)) {
            throw new \InvalidArgumentException('Jenis dokumen dengan pemeriksaan Prodi harus dimiliki oleh Prodi atau Jurusan.');
        }
        if ($scope === 'jurusan' && $unitType !== 'jurusan') {
            throw new \InvalidArgumentException('Jenis dokumen dengan pemeriksaan Jurusan harus dimiliki oleh Jurusan.');
        }
    }

    /**
     * Mengambil daftar nama jabatan struktural dari master tabel positions.
     *
     * @return string[]
     */
    public function getStructuralRoleOptions(): array {
        try {
            $stmt = $this->db->query("
                SELECT DISTINCT name
                FROM positions
                WHERE name IS NOT NULL AND TRIM(name) != ''
                ORDER BY name ASC
            ");
            $rows = $stmt ? ($stmt->fetchAll(PDO::FETCH_COLUMN) ?: []) : [];
            $roles = array_values(array_filter(array_map('trim', $rows)));
            if (!empty($roles)) {
                return $roles;
            }
        } catch (\Throwable $e) {
            // Fallback ke daftar standar jika tabel positions belum tersedia
        }
        return ['Kaprodi', 'Kajur', 'Sekretaris Jurusan'];
    }

    /**
     * Mengambil daftar opsi peran pada route builder Jenis Dokumen:
     * seluruh jabatan struktural aktif ditambah peran fungsional generik `Dosen`.
     *
     * @return string[]
     */
    public function getRouteRoleOptions(): array {
        $roles = $this->getStructuralRoleOptions();
        foreach ($roles as $role) {
            if (strcasecmp($role, self::ROLE_DOSEN) === 0) {
                return $roles;
            }
        }
        $roles[] = self::ROLE_DOSEN;
        return $roles;
    }

    /**
     * Menormalisasi array langkah rute persetujuan (role, action, signature_marker)
     * dan mengalokasikan slot `{{ttd_1}}`, `{{ttd_2}}`, dst. bagi langkah `sign` yang belum memiliki slot eksplisit.
     *
     * @param array<int, mixed> $workflowSteps
     * @param array<int, mixed> $workflowActions
     * @param array<int, mixed> $workflowMarkers
     * @return array{
     *     steps: array<int, array{label: string, action: string, is_staff_tu: bool, signature_marker: ?string}>,
     *     expected_markers: string[],
     *     error: ?string
     * }
     */
    public static function normalizeWorkflowRouteSteps(
        array $workflowSteps,
        array $workflowActions = [],
        array $workflowMarkers = []
    ): array {
        $steps = [];
        $usedMarkers = [];
        $indexedSteps = array_values($workflowSteps);
        $indexedActions = array_values($workflowActions);
        $indexedMarkers = array_values($workflowMarkers);

        foreach ($indexedSteps as $idx => $rawStep) {
            $label = trim((string) $rawStep);
            if ($label === '' || $label === self::NO_TU_REVIEW_LABEL) {
                continue;
            }

            $isStaffTu = in_array($label, self::STAFF_TU_STEP_LABELS, true);
            $rawAction = strtolower(trim((string) ($indexedActions[$idx] ?? '')));
            if ($isStaffTu) {
                $rawAction = 'verify';
            } elseif ($rawAction === '') {
                $rawAction = $label === 'Kaprodi' ? 'verify' : 'sign';
            } elseif ($rawAction !== 'verify' && $rawAction !== 'sign') {
                $rawAction = 'verify';
            }

            $signatureMarker = null;
            if (!$isStaffTu && $rawAction === 'sign') {
                $rawMarker = strtolower(trim((string) ($indexedMarkers[$idx] ?? '')));
                if ($rawMarker !== '') {
                    if (preg_match(self::NUMBERED_TTD_PATTERN, $rawMarker) !== 1) {
                        return [
                            'steps'            => [],
                            'expected_markers' => [],
                            'error'            => 'Penanda tidak cocok: slot ' . $rawMarker . ' tidak valid. Gunakan format bernomor seperti {{ttd_1}}, {{ttd_2}}, dst.',
                        ];
                    }
                    if (isset($usedMarkers[$rawMarker])) {
                        return [
                            'steps'            => [],
                            'expected_markers' => [],
                            'error'            => 'Penanda tidak cocok: slot ' . $rawMarker . ' dipilih oleh lebih dari satu langkah Tanda Tangan.',
                        ];
                    }
                    $signatureMarker = $rawMarker;
                    $usedMarkers[$rawMarker] = true;
                }
            }

            $steps[] = [
                'label'            => $label,
                'action'           => $rawAction,
                'is_staff_tu'      => $isStaffTu,
                'signature_marker' => $signatureMarker,
            ];
        }

        $nextSlot = 1;
        $expectedMarkers = [];
        foreach ($steps as &$step) {
            if (!$step['is_staff_tu'] && $step['action'] === 'sign') {
                if ($step['signature_marker'] === null) {
                    while (isset($usedMarkers['{{ttd_' . $nextSlot . '}}'])) {
                        $nextSlot++;
                    }
                    $assigned = '{{ttd_' . $nextSlot . '}}';
                    $step['signature_marker'] = $assigned;
                    $usedMarkers[$assigned] = true;
                    $nextSlot++;
                }
                $expectedMarkers[] = $step['signature_marker'];
            }
        }
        unset($step);

        return [
            'steps'            => $steps,
            'expected_markers' => $expectedMarkers,
            'error'            => null,
        ];
    }

    private function syncApprovalRoutes(
        int $typeId,
        string $reviewScope,
        array $workflowSteps,
        array $workflowActions,
        array $workflowMarkers = []
    ): void {
        $delStmt = $this->db->prepare("DELETE FROM approval_routes WHERE document_type_id = :dt_id");
        $delStmt->execute(['dt_id' => $typeId]);

        if ($reviewScope === 'dosen') {
            return;
        }

        $normalized = self::normalizeWorkflowRouteSteps($workflowSteps, $workflowActions, $workflowMarkers);
        $nonStaffSteps = array_values(array_filter(
            $normalized['steps'],
            static fn (array $step): bool => !$step['is_staff_tu']
        ));

        if (empty($nonStaffSteps)) {
            $this->insertDefaultRoutes($typeId, $reviewScope);
            return;
        }

        $cleanSteps = [];
        if (in_array($reviewScope, [self::REVIEW_SCOPE_PRODI, self::REVIEW_SCOPE_JURUSAN], true)) {
            $cleanSteps[] = [
                'label'            => $reviewScope === self::REVIEW_SCOPE_JURUSAN ? 'Admin Jurusan' : 'Admin Prodi',
                'action'           => 'verify',
                'is_staff_tu'      => true,
                'signature_marker' => null,
            ];
        }
        $cleanSteps = array_merge($cleanSteps, $nonStaffSteps);

        $routeStmt = $this->db->prepare("
            INSERT INTO approval_routes (
                document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $order = 1;
        foreach ($cleanSteps as $step) {
            $label = $step['label'];
            $action = $step['action'];
            if ($step['is_staff_tu']) {
                $roleType = 'staff_tu';
            } elseif ($action === 'sign') {
                $roleType = 'penandatangan';
            } else {
                $roleType = 'verifikator';
            }
            $routeStmt->execute([$typeId, $order++, $roleType, $label, $action, null, $step['signature_marker']]);
        }
    }

    private function insertDefaultRoutes(int $typeId, string $reviewScope): void {
        $routeStmt = $this->db->prepare("
            INSERT INTO approval_routes (
                document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $order = 1;
        if ($reviewScope !== 'none') {
            $routeStmt->execute([
                $typeId,
                $order++,
                'staff_tu',
                $reviewScope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi',
                'verify',
                null,
                null,
            ]);
        }
        $routeStmt->execute([$typeId, $order++, 'verifikator', 'Kaprodi', 'verify', null, null]);
        $routeStmt->execute([$typeId, $order, 'penandatangan', 'Kajur', 'sign', null, '{{ttd_1}}']);
    }

    private function resequenceApprovalRoutes(int $typeId): void {
        $stmt = $this->db->prepare("SELECT id FROM approval_routes WHERE document_type_id = :dt_id ORDER BY step_order ASC, id ASC");
        $stmt->execute(['dt_id' => $typeId]);
        $upd = $this->db->prepare("UPDATE approval_routes SET step_order = :step_order WHERE id = :id");
        $order = 1;
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $routeId) {
            $upd->execute(['step_order' => $order++, 'id' => (int) $routeId]);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    private function managedUnitFilter(?array $managedUnitIds, array &$params): string {
        if ($managedUnitIds === null || $managedUnitIds === []) {
            return '';
        }

        $placeholders = [];
        foreach (array_values(array_unique(array_map('intval', $managedUnitIds))) as $index => $unitId) {
            $key = 'managed_unit_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $unitId;
        }

        return ' AND dt.academic_unit_id IN (' . implode(', ', $placeholders) . ')';
    }

    /**
     * Predikat SQL untuk menyembunyikan jenis sistem internal (SYS-LAINNYA).
     *
     * @param array<string, mixed> $params
     */
    private function hiddenSystemCodesExclusionSql(string $alias, array &$params, string $prefix = 'hidden_sys'): string {
        $placeholders = [];
        foreach (self::HIDDEN_SYSTEM_CODES as $index => $code) {
            $key = $prefix . '_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $code;
        }

        return "COALESCE({$alias}.code, '') NOT IN (" . implode(', ', $placeholders) . ')';
    }

    private function isManagedBy(int $typeId, ?array $managedUnitIds): bool {
        if ($managedUnitIds === null || $managedUnitIds === []) {
            return true;
        }

        $params = ['id' => $typeId];
        $filter = $this->managedUnitFilter($managedUnitIds, $params);
        $filter = str_replace('dt.academic_unit_id', 'academic_unit_id', $filter);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE id = :id" . $filter);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function resolveFunctionalCategoryBadge(array $row): string {
        if (!empty($row['functional_category'])) {
            return (string) $row['functional_category'];
        }
        return DocumentTemplate::resolveCategoryBadge(
            (string) ($row['name'] ?? ''),
            (string) ($row['category'] ?? '')
        );
    }

    private function normalizeFunctionalCategory(mixed $value): ?string {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            return null;
        }
        $allowed = array_merge(DocumentTemplate::getStaffCategoryOptions(), [DocumentTemplate::BADGE_UMUM]);
        foreach ($allowed as $option) {
            if (strcasecmp($trimmed, $option) === 0) {
                return $option;
            }
        }
        return null;
    }
}
