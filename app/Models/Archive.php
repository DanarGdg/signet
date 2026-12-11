<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

class Archive extends Model {
    protected string $table = 'v_buku_besar_arsip';

    /** @var list<string> Status dokumen yang sah tampil pada Buku Besar Arsip (ADR-0008). */
    public const ARCHIVE_STATUSES = ['signed', 'rejected', 'withdrawn', 'waiting_signature'];

    /**
     * Join standar untuk menautkan proyeksi Buku Besar Arsip ke dokumen dan Unit Akademik efektif.
     */
    private function archiveScopeJoins(): string {
        return " JOIN documents d ON d.id = a.document_id
                 LEFT JOIN students stu ON a.applicant_user_id = stu.user_id AND a.applicant_type = 'mahasiswa'
                 LEFT JOIN lecturers lect_scope ON d.applicant_user_id = lect_scope.user_id AND d.applicant_type = 'dosen'
                 LEFT JOIN academic_units au_scope ON au_scope.id = COALESCE(d.applicant_academic_unit_id, stu.academic_unit_id, lect_scope.academic_unit_id)";
    }

    /**
     * Predikat isolasi Unit Akademik Staff TU sesuai ADR-0013:
     * - null: tidak membatasi unit (kompatibilitas mundur untuk pemanggilan model tanpa cakupan)
     * - jurusan: seluruh pemohon dalam jurusan & seluruh prodi anaknya
     * - prodi: mahasiswa ketat pada prodi sendiri; dosen & unit_internal dalam cakupan jurusan induk
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed> $params
     */
    private function buildUnitScopeClause(?array $unitScope, array &$params): string {
        if ($unitScope === null) {
            return '';
        }

        $unitType = strtolower(trim((string) ($unitScope['unit_type'] ?? 'prodi')));
        $unitId = (int) ($unitScope['unit_id'] ?? 0);
        $jurusanId = (int) ($unitScope['jurusan_id'] ?? ($unitType === 'jurusan' ? $unitId : 0));

        if ($unitType === 'jurusan') {
            if ($jurusanId <= 0) {
                return ' AND 1 = 0';
            }
            $params['scope_jurusan_id_1'] = $jurusanId;
            $params['scope_jurusan_id_2'] = $jurusanId;
            return ' AND (au_scope.id = :scope_jurusan_id_1 OR au_scope.parent_id = :scope_jurusan_id_2)';
        }

        if ($unitId <= 0 || $jurusanId <= 0) {
            return ' AND 1 = 0';
        }

        $params['scope_unit_id'] = $unitId;
        $params['scope_jurusan_id_1'] = $jurusanId;
        $params['scope_jurusan_id_2'] = $jurusanId;

        return " AND (
            (d.applicant_type = 'mahasiswa' AND au_scope.id = :scope_unit_id)
            OR (
                d.applicant_type IN ('dosen', 'unit_internal')
                AND (au_scope.id = :scope_jurusan_id_1 OR au_scope.parent_id = :scope_jurusan_id_2)
            )
        )";
    }

    /**
     * Menormalisasi parameter filter tanggal (preset cepat atau rentang kustom YYYY-MM-DD)
     * menjadi struktur kanonik siap pakai oleh kueri model dan tampilan.
     *
     * @return array{preset:string, from:?string, to:?string, input_from:string, input_to:string}
     */
    public static function resolveDateFilter(
        ?string $preset = 'semua',
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?DateTimeImmutable $referenceDate = null
    ): array {
        $tz = new DateTimeZone('Asia/Jakarta');
        $today = ($referenceDate ?? new DateTimeImmutable('today', $tz))->setTimezone($tz);

        $parseYmd = static function (?string $value) use ($tz): ?string {
            $trimmed = trim((string) ($value ?? ''));
            if ($trimmed === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
                return null;
            }
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed, $tz);
            if ($dt === false || $dt->format('Y-m-d') !== $trimmed) {
                return null;
            }
            return $trimmed;
        };

        $validFrom = $parseYmd($dateFrom);
        $validTo = $parseYmd($dateTo);
        $rawPreset = strtolower(trim((string) ($preset ?? '')));

        $allowedPresets = ['semua', 'today', '7d', '30d', 'this_month', 'custom'];
        if ($rawPreset === '') {
            $effectivePreset = ($validFrom !== null || $validTo !== null) ? 'custom' : 'semua';
        } elseif (in_array($rawPreset, $allowedPresets, true)) {
            $effectivePreset = $rawPreset;
        } else {
            $effectivePreset = 'semua';
        }

        if ($effectivePreset === 'today') {
            $d = $today->format('Y-m-d');
            return [
                'preset'     => 'today',
                'from'       => $d,
                'to'         => $d,
                'input_from' => '',
                'input_to'   => '',
            ];
        }

        if ($effectivePreset === '7d') {
            return [
                'preset'     => '7d',
                'from'       => $today->modify('-6 days')->format('Y-m-d'),
                'to'         => $today->format('Y-m-d'),
                'input_from' => '',
                'input_to'   => '',
            ];
        }

        if ($effectivePreset === '30d') {
            return [
                'preset'     => '30d',
                'from'       => $today->modify('-29 days')->format('Y-m-d'),
                'to'         => $today->format('Y-m-d'),
                'input_from' => '',
                'input_to'   => '',
            ];
        }

        if ($effectivePreset === 'this_month') {
            return [
                'preset'     => 'this_month',
                'from'       => $today->format('Y-m-01'),
                'to'         => $today->format('Y-m-t'),
                'input_from' => '',
                'input_to'   => '',
            ];
        }

        if ($effectivePreset === 'custom') {
            if ($validFrom === null && $validTo === null) {
                return [
                    'preset'     => 'semua',
                    'from'       => null,
                    'to'         => null,
                    'input_from' => '',
                    'input_to'   => '',
                ];
            }
            if ($validFrom !== null && $validTo !== null && $validFrom > $validTo) {
                [$validFrom, $validTo] = [$validTo, $validFrom];
            }
            return [
                'preset'     => 'custom',
                'from'       => $validFrom,
                'to'         => $validTo,
                'input_from' => $validFrom ?? '',
                'input_to'   => $validTo ?? '',
            ];
        }

        return [
            'preset'     => 'semua',
            'from'       => null,
            'to'         => null,
            'input_from' => '',
            'input_to'   => '',
        ];
    }

    /**
     * Menyesuaikan filter Tahun ke 'semua' bila rentang tanggal aktif melintasi >1 tahun,
     * bersifat batas terbuka (hanya Dari atau hanya Sampai), atau berada di luar Tahun aktif.
     *
     * @param array{preset?:string, from?:?string, to?:?string} $dateFilter
     */
    public static function adjustYearForDateFilter(string $year, array $dateFilter): string {
        if ($year === 'semua' || !ctype_digit($year)) {
            return $year;
        }

        $from = is_string($dateFilter['from'] ?? null) && $dateFilter['from'] !== '' ? $dateFilter['from'] : null;
        $to = is_string($dateFilter['to'] ?? null) && $dateFilter['to'] !== '' ? $dateFilter['to'] : null;

        if ($from === null && $to === null) {
            return $year;
        }

        // Rentang terbuka (hanya Dari atau hanya Sampai) secara inheren dapat melintasi batas tahun
        if ($from === null || $to === null) {
            return 'semua';
        }

        $activeYear = (int) $year;
        $fromYear = (int) substr($from, 0, 4);
        $toYear = (int) substr($to, 0, 4);

        if ($fromYear !== $toYear || $fromYear !== $activeYear || $toYear !== $activeYear) {
            return 'semua';
        }

        return $year;
    }

    /**
     * Membangun predikat tanggal efektif arsip:
     * DATE(COALESCE(a.finalized_at, a.allocated_at, a.updated_at, a.submitted_at)).
     *
     * @param array{preset?:string, from?:?string, to?:?string}|null $dateFilter
     * @param array<string, mixed> $params
     */
    private function buildDateFilterClause(?array $dateFilter, array &$params): string {
        if ($dateFilter === null || $dateFilter === []) {
            return '';
        }

        $from = is_string($dateFilter['from'] ?? null) && $dateFilter['from'] !== '' ? $dateFilter['from'] : null;
        $to = is_string($dateFilter['to'] ?? null) && $dateFilter['to'] !== '' ? $dateFilter['to'] : null;

        if ($from === null && $to === null) {
            return '';
        }

        $effectiveDateExpr = 'DATE(COALESCE(a.finalized_at, a.allocated_at, a.updated_at, a.submitted_at))';
        $clause = '';
        if ($from !== null) {
            $clause .= " AND {$effectiveDateExpr} >= CAST(:date_from AS DATE)";
            $params['date_from'] = $from;
        }
        if ($to !== null) {
            $clause .= " AND {$effectiveDateExpr} <= CAST(:date_to AS DATE)";
            $params['date_to'] = $to;
        }

        return $clause;
    }

    public const ALLOWED_TABS = ['semua', 'menunggu_ttd', 'selesai', 'dibatalkan'];

    /**
     * Menormalisasi parameter tab ke whitelist yang valid.
     */
    public static function normalizeTab(?string $tab): string {
        $normalized = strtolower(trim((string) ($tab ?? '')));
        return in_array($normalized, self::ALLOWED_TABS, true) ? $normalized : 'semua';
    }

    /**
     * Memformat tanggal/waktu ke bahasa Indonesia (zona Asia/Jakarta) secara aman.
     */
    public static function formatIndoDate(?string $dateStr, bool $withTime = false, bool $shortMonth = false): string {
        return format_indo_date($dateStr, $withTime, $shortMonth);
    }

    /**
     * Mengambil daftar tahun arsip yang tersedia di basis data (selalu menyertakan tahun berjalan).
     *
     * @param array<string, mixed>|null $unitScope
     * @return array<int, string>
     */
    public function getAvailableYears(?array $unitScope = null): array {
        $params = [];
        $scopeClause = $this->buildUnitScopeClause($unitScope, $params);
        $sql = "
            SELECT DISTINCT a.letter_year
            FROM {$this->table} a
            {$this->archiveScopeJoins()}
            WHERE COALESCE(a.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')
              AND a.letter_year IS NOT NULL
              {$scopeClause}
            ORDER BY a.letter_year DESC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $dbYears = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

        $currentYear = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y');
        $years = array_values(array_unique(array_merge([$currentYear], $dbYears)));
        rsort($years, SORT_NUMERIC);

        return array_map('strval', $years);
    }

    /**
     * Membangun klausa WHERE dan parameter filter untuk query arsip.
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed>|null $dateFilter
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildFilterWhere(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = null,
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?array $unitScope = null,
        ?array $dateFilter = null
    ): array {
        $tab = self::normalizeTab($tab);
        $where = " WHERE COALESCE(a.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')";
        $params = [];

        // 0. Isolasi Unit Akademik Staff TU (ADR-0013)
        $where .= $this->buildUnitScopeClause($unitScope, $params);

        // 1. Tab filter
        if ($tab === 'selesai') {
            $where .= " AND a.document_status = 'signed'";
        } elseif ($tab === 'dibatalkan') {
            $where .= " AND a.document_status IN ('rejected', 'withdrawn')";
        } elseif ($tab === 'menunggu_ttd') {
            $where .= " AND a.document_status = 'waiting_signature'";
        }

        // 2. Year filter (hanya 4-digit numerik yang valid)
        $yearStr = trim((string) ($year ?? ''));
        if ($yearStr !== '' && strtolower($yearStr) !== 'semua' && preg_match('/^\d{4}$/', $yearStr)) {
            $where .= " AND a.letter_year = :year";
            $params['year'] = (int) $yearStr;
        }

        // 3. Document Type filter (presisi berdasarkan document_type_id + fallback string lama)
        if ($docType !== null && $docType !== '' && $docType !== 'semua') {
            if (ctype_digit($docType)) {
                $where .= " AND d.document_type_id = :doc_type_id";
                $params['doc_type_id'] = (int) $docType;
            } else {
                $docLower = strtolower($docType);
                if ($docLower === 'keterangan') {
                    $where .= " AND (a.document_title ILIKE '%keterangan%' OR a.document_type_name ILIKE '%keterangan%')";
                } elseif ($docLower === 'pengantar') {
                    $where .= " AND (a.document_title ILIKE '%pengantar%' OR a.document_type_name ILIKE '%pengantar%')";
                } elseif ($docLower === 'rekomendasi') {
                    $where .= " AND (a.document_title ILIKE '%rekomendasi%' OR a.document_type_name ILIKE '%rekomendasi%')";
                } elseif ($docLower === 'mbkm') {
                    $where .= " AND (a.document_title ILIKE '%mbkm%' OR a.document_type_name ILIKE '%mbkm%')";
                } elseif ($docLower === 'internal') {
                    $where .= " AND (a.document_title ILIKE '%laboratorium%' OR a.document_title ILIKE '%peminjaman%' OR a.document_type_category = 'internal')";
                } elseif ($docLower === 'akademik') {
                    $where .= " AND (a.document_title ILIKE '%lulus%' OR a.document_type_category = 'akademik')";
                } else {
                    $where .= " AND CONCAT_WS(' ', a.document_title, a.document_type_name) ILIKE :docType";
                    $params['docType'] = '%' . addcslashes($docLower, '%_\\') . '%';
                }
            }
        }

        // 4. Academic Unit / Prodi filter (presisi berdasarkan ID unit atau kode unit eksak)
        if ($prodi !== null && $prodi !== '' && $prodi !== 'semua') {
            if (ctype_digit($prodi)) {
                $where .= " AND au_scope.id = :prodi_unit_id";
                $params['prodi_unit_id'] = (int) $prodi;
            } else {
                $where .= " AND LOWER(COALESCE(au_scope.code, a.academic_unit_code, '')) = :prodi_code";
                $params['prodi_code'] = strtolower($prodi);
            }
        }

        // 5. Search keyword filter
        if (!empty($search)) {
            $where .= " AND CONCAT_WS(' ', a.document_title, a.letter_number, a.submission_code, a.applicant_name, a.applicant_identifier, a.document_subject) ILIKE :search";
            $params['search'] = '%' . addcslashes(strtolower($search), '%_\\') . '%';
        }

        // 6. Effective date filter (preset atau rentang kustom)
        $where .= $this->buildDateFilterClause($dateFilter, $params);

        return ['where' => $where, 'params' => $params];
    }

    /**
     * Mengambil daftar seluruh program studi aktif di bawah jurusan untuk dropdown filter Prodi.
     *
     * @return array<int, array{id:int, code:string, name:string}>
     */
    public function getActiveProdiByJurusan(int $jurusanId): array {
        if ($jurusanId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT id, code, name
            FROM academic_units
            WHERE type = 'prodi'
              AND parent_id = :jurusan_id
              AND is_active = 1
            ORDER BY name ASC
        ");
        $stmt->execute(['jurusan_id' => $jurusanId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(static fn(array $r): array => [
            'id'   => (int) $r['id'],
            'code' => (string) $r['code'],
            'name' => (string) $r['name'],
        ], $rows);
    }

    /**
     * Menghitung total arsip surat berdasarkan filter aktif untuk paginasi server.
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed>|null $dateFilter
     */
    public function countArchives(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?array $unitScope = null,
        ?array $dateFilter = null
    ): int {
        $filter = $this->buildFilterWhere($tab, $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $sql = "SELECT COUNT(*) FROM {$this->table} a" . $this->archiveScopeJoins() . $filter['where'];
        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Mengambil daftar arsip surat berdasarkan filter yang aktif dari database view v_buku_besar_arsip
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed>|null $dateFilter
     */
    public function getArchives(
        string $tab = 'semua',
        ?string $search = null,
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?int $limit = null,
        int $offset = 0,
        ?array $unitScope = null,
        ?array $dateFilter = null
    ): array {
        $filter = $this->buildFilterWhere($tab, $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $sql = "SELECT a.*, stu.class_name, stu.semester
                FROM {$this->table} a"
            . $this->archiveScopeJoins()
            . $filter['where']
            . " ORDER BY a.letter_year DESC NULLS LAST, a.sequence_number DESC NULLS LAST, a.finalized_at DESC NULLS LAST, a.document_id DESC";

        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => $this->formatArchiveRow($row), $rows);
    }

    /**
     * Menghitung metrik ringkasan kartu dan tab arsip dari database v2
     *
     * @param array<string, mixed>|null $unitScope
     * @param array<string, mixed>|null $dateFilter
     */
    public function getCounts(
        ?string $year = '2026',
        ?string $docType = 'semua',
        ?string $prodi = 'semua',
        ?string $search = null,
        ?array $unitScope = null,
        ?array $dateFilter = null
    ): array {
        // Tab counts dihitung berdasarkan filter dropdown/search/tanggal aktif + cakupan unit
        $tabSemua = $this->countArchives('semua', $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $tabMenunggu = $this->countArchives('menunggu_ttd', $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $tabSelesai = $this->countArchives('selesai', $search, $year, $docType, $prodi, $unitScope, $dateFilter);
        $tabDibatalkan = $this->countArchives('dibatalkan', $search, $year, $docType, $prodi, $unitScope, $dateFilter);

        // Card statistics (berdasarkan filter tahun aktif + cakupan unit)
        $yearStr = trim((string) ($year ?? ''));
        $yearFilter = ($yearStr !== '' && strtolower($yearStr) !== 'semua' && preg_match('/^\d{4}$/', $yearStr))
            ? (int) $yearStr
            : null;
        $thisMonth = self::resolveDateFilter('this_month');
        $params = [
            'month_from' => $thisMonth['from'],
            'month_to'   => $thisMonth['to'],
        ];
        $cardWhere = " WHERE COALESCE(a.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')"
            . $this->buildUnitScopeClause($unitScope, $params);
        if ($yearFilter !== null) {
            $cardWhere .= ' AND a.letter_year = :year';
            $params['year'] = $yearFilter;
        }

        $effectiveDateExpr = 'DATE(COALESCE(a.finalized_at, a.allocated_at, a.updated_at, a.submitted_at))';
        $cardSql = "SELECT
                        COUNT(*) AS total_surat,
                        COUNT(*) FILTER (
                            WHERE {$effectiveDateExpr} >= CAST(:month_from AS DATE)
                              AND {$effectiveDateExpr} <= CAST(:month_to AS DATE)
                        ) AS bulan_ini,
                        COUNT(*) FILTER (WHERE a.document_status = 'waiting_signature') AS menunggu_ttd,
                        COUNT(*) FILTER (WHERE a.document_status IN ('rejected', 'withdrawn')) AS dibatalkan
                    FROM {$this->table} a"
            . $this->archiveScopeJoins()
            . $cardWhere;

        $stmtCards = $this->db->prepare($cardSql);
        $stmtCards->execute($params);
        $cardRow = $stmtCards->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_surat'      => (int) ($cardRow['total_surat'] ?? 0),
            'bulan_ini'        => (int) ($cardRow['bulan_ini'] ?? 0),
            'menunggu_ttd'     => (int) ($cardRow['menunggu_ttd'] ?? 0),
            'dibatalkan'       => (int) ($cardRow['dibatalkan'] ?? 0),
            'tab_semua'        => $tabSemua,
            'tab_menunggu_ttd' => $tabMenunggu,
            'tab_selesai'      => $tabSelesai,
            'tab_dibatalkan'   => $tabDibatalkan,
        ];
    }

    /**
     * Mengambil rincian arsip surat untuk panel drawer.
     *
     * @param array<string, mixed>|null $unitScope
     */
    public function getDetail(int|string $id, ?array $unitScope = null): ?array {
        $docId = (int) $id;

        // 1. Ambil proyeksi utama dari v_buku_besar_arsip digabung dengan data mahasiswa & cakupan unit
        $primaryParams = ['id' => $docId];
        $primaryScopeClause = $this->buildUnitScopeClause($unitScope, $primaryParams);
        $stmt = $this->db->prepare("
            SELECT a.*, stu.class_name, stu.semester
            FROM {$this->table} a
            {$this->archiveScopeJoins()}
            WHERE a.document_id = :id{$primaryScopeClause}
            LIMIT 1
        ");
        $stmt->execute($primaryParams);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // Jika proyeksi view tidak menemukan baris namun dokumen berstatus arsip, fallback ke tabel documents dengan guard status ketat
        if (!$row) {
            $fallbackParams = ['id' => $docId];
            $fallbackScopeClause = $this->buildUnitScopeClause($unitScope, $fallbackParams);
            $archiveStatusSql = "'" . implode("', '", self::ARCHIVE_STATUSES) . "'";
            $stmtFallback = $this->db->prepare("
                SELECT 
                    d.id AS document_id,
                    d.submission_code,
                    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                    ln.sequence_number,
                    COALESCE(ln.year, EXTRACT(YEAR FROM d.created_at)::INT) AS letter_year,
                    d.title AS document_title,
                    d.subject AS document_subject,
                    dt.name AS document_type_name,
                    dt.category AS document_type_category,
                    d.applicant_type,
                    d.applicant_user_id,
                    stu.class_name,
                    stu.semester,
                    CASE 
                        WHEN d.applicant_type = 'mahasiswa' THEN stu.name
                        WHEN d.applicant_type = 'dosen' THEN lect.name
                        WHEN d.applicant_type = 'unit_internal' THEN au_doc.name
                        ELSE COALESCE(stu.name, lect.name, creator.email)
                    END AS applicant_name,
                    CASE 
                        WHEN d.applicant_type = 'mahasiswa' THEN stu.nim
                        WHEN d.applicant_type = 'dosen' THEN lect.nip
                        ELSE '-'
                    END AS applicant_identifier,
                    au_doc.name AS academic_unit_name,
                    au_doc.code AS academic_unit_code,
                    d.route_type,
                    d.status AS document_status,
                    d.file_path,
                    signer_u.name AS final_signer_name,
                    signer_u.nip AS final_signer_nip,
                    COALESCE(sig.signed_at, signer_u.signed_at) AS finalized_at,
                    ln.allocated_at,
                    d.rejection_reason,
                    d.created_at AS submitted_at,
                    d.updated_at
                FROM documents d
                LEFT JOIN document_types dt ON d.document_type_id = dt.id
                LEFT JOIN academic_units au_doc ON d.applicant_academic_unit_id = au_doc.id
                LEFT JOIN users creator ON d.created_by = creator.id
                LEFT JOIN students stu ON d.applicant_user_id = stu.user_id AND d.applicant_type = 'mahasiswa'
                LEFT JOIN lecturers lect ON d.applicant_user_id = lect.user_id AND d.applicant_type = 'dosen'
                LEFT JOIN academic_units au_scope ON au_scope.id = COALESCE(d.applicant_academic_unit_id, stu.academic_unit_id, lect.academic_unit_id)
                LEFT JOIN letter_numbers ln ON ln.document_id = d.id
                LEFT JOIN (
                    SELECT DISTINCT ON (s1.document_id)
                        s1.document_id,
                        s1.user_id,
                        s1.signed_at,
                        COALESCE(l.name, stu_s.name, stf_s.name) AS name,
                        COALESCE(l.nip, stu_s.nim, stf_s.nip) AS nip
                    FROM signatures s1
                    LEFT JOIN lecturers l ON s1.user_id = l.user_id
                    LEFT JOIN students stu_s ON s1.user_id = stu_s.user_id
                    LEFT JOIN staff stf_s ON s1.user_id = stf_s.user_id
                    ORDER BY s1.document_id, s1.signed_at DESC NULLS LAST, s1.id DESC
                ) signer_u ON signer_u.document_id = d.id
                LEFT JOIN (
                    SELECT DISTINCT ON (s2.document_id)
                        s2.document_id,
                        s2.signed_at
                    FROM signatures s2
                    WHERE s2.signature_type = 'digital'
                    ORDER BY s2.document_id, s2.signed_at DESC NULLS LAST, s2.id DESC
                ) sig ON sig.document_id = d.id
                WHERE d.id = :id
                  AND d.status IN ({$archiveStatusSql})
                  AND COALESCE(d.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen'){$fallbackScopeClause}
                LIMIT 1
            ");
            $stmtFallback->execute($fallbackParams);
            $row = $stmtFallback->fetch(PDO::FETCH_ASSOC);
        }

        if (!$row || !in_array((string) ($row['document_status'] ?? ''), self::ARCHIVE_STATUSES, true)) {
            return null;
        }

        $formatted = $this->formatArchiveRow($row);

        // 2. Ambil riwayat kronologis tahapan verifikasi / tanda tangan
        $stmtSteps = $this->db->prepare("
            SELECT das.*, 
                   COALESCE(l.name, s.name, u.email, das.role_label) AS approver_name
            FROM document_approval_steps das
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff s ON das.approver_user_id = s.user_id
            WHERE das.document_id = :doc_id
            ORDER BY das.step_order ASC
        ");
        $stmtSteps->execute(['doc_id' => $docId]);
        $steps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);

        $timeline = [];

        // Tahap Diajukan
        $subDate = !empty($row['submitted_at']) ? self::formatIndoDate((string) $row['submitted_at'], true, true) : '-';
        $timeline[] = [
            'title'  => 'Diajukan',
            'desc'   => ($row['applicant_name'] ?? 'Pemohon') . ' · ' . $subDate,
            'status' => 'done',
        ];

        // Tahapan Pemeriksaan & Approval
        if (!empty($steps)) {
            $hasStaffTuStep = false;
            foreach ($steps as $s) {
                if ($s['role_type'] === 'staff_tu' || (int)$s['step_order'] === 0) {
                    $hasStaffTuStep = true;
                    break;
                }
            }

            // Jika belum ada record eksplisit staff_tu tapi dokumen sudah masuk proses verifikasi/selesai
            if (!$hasStaffTuStep && $row['document_status'] !== 'checking_staff' && $row['document_status'] !== 'draft' && $formatted['checked_by'] !== '-') {
                $timeline[] = [
                    'title'  => 'Diperiksa TU',
                    'desc'   => $formatted['checked_by'] . ' · Pemeriksaan berkas',
                    'status' => 'done',
                ];
            }

            foreach ($steps as $step) {
                // Tampilkan langkah staff_tu
                if (($step['role_type'] === 'staff_tu' || (int)$step['step_order'] === 0) && $hasStaffTuStep) {
                    $timeText = !empty($step['action_at']) ? ' · ' . self::formatIndoDate((string) $step['action_at'], true, true) : '';
                    $noteText = !empty($step['decision_note']) ? ' · "' . $step['decision_note'] . '"' : '';
                    $timeline[] = [
                        'title'  => 'Diperiksa TU',
                        'desc'   => ($step['approver_name'] ?? $formatted['checked_by']) . ' · Pemeriksaan berkas' . $timeText . $noteText,
                        'status' => 'done',
                    ];
                    continue;
                }

                $actLabel = ($step['action_type'] === 'sign') ? 'Tanda Tangan' : 'Verifikasi/ACC';
                $timeText = !empty($step['action_at']) ? ' · ' . self::formatIndoDate((string) $step['action_at'], true, true) : '';
                $noteText = !empty($step['decision_note']) ? ' · "' . $step['decision_note'] . '"' : '';

                $stepStatus = match ($step['status']) {
                    'approved'    => 'done',
                    'rejected'    => 'rejected',
                    'in_progress' => 'current',
                    default       => 'pending',
                };

                // Jika dokumen menunggu ttd dan langkah ini sign pending, set sebagai status aktif 'current'
                if ($row['document_status'] === 'waiting_signature' && $step['action_type'] === 'sign' && $step['status'] === 'pending') {
                    $stepStatus = 'current';
                }

                $timeline[] = [
                    'title'  => $step['role_label'] ?: ucfirst($step['role_type'] ?? 'Pemeriksa'),
                    'desc'   => ($step['approver_name'] ?? 'Pemeriksa') . ' · ' . $actLabel . $timeText . $noteText,
                    'status' => $stepStatus,
                ];
            }
        } else {
            // Dokumen riwayat lama tanpa document_approval_steps: Reconstruct from signatures table & staff TU!
            if ($formatted['checked_by'] !== '-') {
                $timeline[] = [
                    'title'  => 'Diperiksa TU',
                    'desc'   => $formatted['checked_by'] . ' · Pemeriksaan berkas',
                    'status' => 'done',
                ];
            }

            $stmtSigs = $this->db->prepare("
                SELECT sig.*, 
                       COALESCE(l.name, s.name, u.email, 'Penandatangan') AS signer_name,
                       (
                           SELECT p.name 
                           FROM positions p 
                           WHERE p.lecturer_id = l.id 
                           LIMIT 1
                       ) AS position_name
                FROM signatures sig
                LEFT JOIN users u ON sig.user_id = u.id
                LEFT JOIN lecturers l ON sig.user_id = l.user_id
                LEFT JOIN staff s ON sig.user_id = s.user_id
                WHERE sig.document_id = :doc_id
                ORDER BY sig.signed_at ASC
            ");
            $stmtSigs->execute(['doc_id' => $docId]);
            $signatures = $stmtSigs->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($signatures)) {
                foreach ($signatures as $sig) {
                    $sigTitle = $sig['position_name'] ?: ($sig['signature_type'] === 'self_sign' ? 'Tanda Tangan Mandiri' : 'Penandatangan');
                    $sigDate = !empty($sig['signed_at']) ? ' · ' . self::formatIndoDate((string) $sig['signed_at'], true, true) : '';
                    $timeline[] = [
                        'title'  => $sigTitle,
                        'desc'   => $sig['signer_name'] . ' · Tanda Tangan' . $sigDate,
                        'status' => 'done',
                    ];
                }
            } elseif ($row['document_status'] === 'signed' && !empty($row['final_signer_name'])) {
                $signerName = $row['final_signer_name'];
                $finDate = !empty($row['finalized_at']) ? ' · ' . self::formatIndoDate((string) $row['finalized_at'], true, true) : '';
                $timeline[] = [
                    'title'  => 'Penandatangan',
                    'desc'   => $signerName . ' · Tanda Tangan' . $finDate,
                    'status' => 'done',
                ];
            }
        }

        // Tahap Akhir
        if ($row['document_status'] === 'signed') {
            $finDate = !empty($row['finalized_at'])
                ? self::formatIndoDate((string) $row['finalized_at'], true, true)
                : (!empty($row['updated_at']) ? self::formatIndoDate((string) $row['updated_at'], true, true) : '-');
            $timeline[] = [
                'title'  => 'Selesai',
                'desc'   => $finDate,
                'status' => 'done',
            ];
        } elseif (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            $timeline[] = [
                'title'  => $row['document_status'] === 'withdrawn' ? 'Ditarik' : 'Dibatalkan',
                'desc'   => ($formatted['cancel_reason'] ?: 'Pengajuan ditolak/dibatalkan') . (!empty($formatted['cancelled_at']) ? ' · ' . $formatted['cancelled_at'] : ''),
                'status' => 'rejected',
            ];
        }

        $formatted['timeline'] = $timeline;
        $formatted['final_signer_name'] = $row['final_signer_name'] ?? null;
        $formatted['final_signer_nip'] = $row['final_signer_nip'] ?? null;
        $formatted['finalized_at'] = $row['finalized_at'] ?? null;
        $formatted['allocated_at'] = $row['allocated_at'] ?? null;
        $formatted['sequence_number'] = $row['sequence_number'] ?? null;

        return $formatted;
    }

    /**
     * Memetakan baris v_buku_besar_arsip ke bentuk data yang presisi untuk tampilan index & drawer
     */
    private function formatArchiveRow(array $row): array {
        $status = match ($row['document_status']) {
            'signed'            => 'selesai',
            'waiting_signature' => 'menunggu_ttd',
            'rejected',
            'withdrawn'         => 'dibatalkan',
            default             => 'selesai',
        };

        $statusLabel = match ($row['document_status']) {
            'signed'            => 'Selesai',
            'waiting_signature' => 'Menunggu TTD',
            'rejected'          => 'Dibatalkan',
            'withdrawn'         => 'Ditarik',
            default             => ucfirst($row['document_status'] ?? ''),
        };

        $formattedPublishedAt = null;
        if (!empty($row['finalized_at'])) {
            $formattedPublishedAt = self::formatIndoDate((string) $row['finalized_at'], false, false);
        } elseif (!empty($row['allocated_at'])) {
            $formattedPublishedAt = self::formatIndoDate((string) $row['allocated_at'], false, false);
        }

        $signers = [];
        if (!empty($row['final_signer_name'])) {
            $signers[] = $row['final_signer_name'];
        }

        $fileName = !empty($row['file_path']) ? basename($row['file_path']) : 'dokumen.pdf';
        $fileSize = '0 KB';
        if (!empty($row['file_path'])) {
            $fullPath = BASE_PATH . '/public/' . ltrim($row['file_path'], '/');
            if (!file_exists($fullPath)) {
                $fullPath = BASE_PATH . '/' . ltrim($row['file_path'], '/');
            }
            if (file_exists($fullPath)) {
                $bytes = filesize($fullPath);
                $fileSize = round($bytes / 1024) . ' KB';
            }
        }
        if ($fileSize === '0 KB' && !empty($row['document_id'])) {
            $stmtVer = $this->db->prepare("SELECT file_size, file_path FROM document_versions WHERE document_id = :doc_id ORDER BY version_number DESC LIMIT 1");
            $stmtVer->execute(['doc_id' => (int)$row['document_id']]);
            $ver = $stmtVer->fetch(PDO::FETCH_ASSOC);
            if ($ver) {
                if (!empty($ver['file_size'])) {
                    $fileSize = round($ver['file_size'] / 1024) . ' KB';
                }
                if (!empty($ver['file_path']) && $fileName === 'dokumen.pdf') {
                    $fileName = basename($ver['file_path']);
                }
            }
        }

        $numberTakenInfo = '-';
        if (!empty($row['allocated_at'])) {
            $numberTakenInfo = self::formatIndoDate((string) $row['allocated_at'], false, false) . ' oleh sistem';
        } elseif ($row['document_status'] === 'waiting_signature') {
            $numberTakenInfo = 'Menunggu penyelesaian tanda tangan';
        } elseif (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            $numberTakenInfo = 'Tidak dialokasikan (Dokumen dibatalkan)';
        } elseif (!empty($row['letter_number']) && $row['letter_number'] !== '-') {
            $numberTakenInfo = 'Tercatat di sistem';
        }

        // Resolusi Kelas & Semester riil (Eager loaded dari view v_buku_besar_arsip)
        $classSmt = '-';
        if (($row['applicant_type'] ?? '') === 'mahasiswa') {
            $className = trim((string) ($row['class_name'] ?? ''));
            $semester = trim((string) ($row['semester'] ?? ''));
            if ($className !== '' && $semester !== '') {
                $classSmt = $className . ' · Semester ' . $semester;
            } elseif ($className !== '') {
                $classSmt = $className;
            } elseif ($semester !== '') {
                $classSmt = 'Semester ' . $semester;
            } else {
                $classSmt = 'Mahasiswa';
            }
        } elseif (($row['applicant_type'] ?? '') === 'dosen') {
            $classSmt = 'Dosen';
        } elseif (($row['applicant_type'] ?? '') === 'unit_internal') {
            $classSmt = 'Unit Internal';
        }

        // Resolusi Nama Staff TU Pemeriksa Awal (hanya dari jejak pemeriksaan TU autentik)
        $checkedBy = !empty($row['initial_checked_by']) ? (string) $row['initial_checked_by'] : null;
        if (empty($checkedBy) && !empty($row['document_id'])) {
            $stmtCheckTu = $this->db->prepare("
                SELECT COALESCE(s.name, u.email, das.role_label) AS staff_name
                FROM document_approval_steps das
                LEFT JOIN users u ON das.approver_user_id = u.id
                LEFT JOIN staff s ON das.approver_user_id = s.user_id
                WHERE das.document_id = :doc_id 
                  AND (das.role_type = 'staff_tu' OR das.step_order = 0)
                LIMIT 1
            ");
            $stmtCheckTu->execute(['doc_id' => (int)$row['document_id']]);
            $tuStep = $stmtCheckTu->fetch(PDO::FETCH_ASSOC);
            if (!empty($tuStep['staff_name'])) {
                $checkedBy = (string) $tuStep['staff_name'];
            }
        }
        if (empty($checkedBy)) {
            $checkedBy = '-';
        }

        // Resolusi Data Pembatalan / Penolakan
        $cancelledBy = null;
        $cancelledAt = null;
        $cancelReason = $row['rejection_reason'] ?? null;

        if (in_array($row['document_status'], ['rejected', 'withdrawn'], true)) {
            if ($row['document_status'] === 'withdrawn') {
                $cancelledBy = $row['applicant_name'] ?? 'Pemohon';
                $cancelledAt = !empty($row['updated_at']) ? self::formatIndoDate((string) $row['updated_at'], false, true) : self::formatIndoDate('now', false, true);
                if (empty($cancelReason)) {
                    $cancelReason = 'Ditarik kembali oleh pemohon.';
                }
            } else {
                if (!empty($row['document_id'])) {
                    $stmtRejector = $this->db->prepare("
                        SELECT COALESCE(l.name, s.name, u.email, das.role_label) AS rejector_name, 
                               das.action_at, das.rejection_reason
                        FROM document_approval_steps das
                        LEFT JOIN users u ON das.approver_user_id = u.id
                        LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
                        LEFT JOIN staff s ON das.approver_user_id = s.user_id
                        WHERE das.document_id = :doc_id AND das.status = 'rejected'
                        ORDER BY das.step_order DESC
                        LIMIT 1
                    ");
                    $stmtRejector->execute(['doc_id' => (int)$row['document_id']]);
                    $rej = $stmtRejector->fetch(PDO::FETCH_ASSOC);
                    
                    $cancelledBy = $rej['rejector_name'] ?? ($checkedBy !== '-' ? $checkedBy : null);
                    $cancelledAt = !empty($rej['action_at']) 
                        ? self::formatIndoDate((string) $rej['action_at'], false, true)
                        : (!empty($row['updated_at']) ? self::formatIndoDate((string) $row['updated_at'], false, true) : self::formatIndoDate('now', false, true));
                    if (!empty($rej['rejection_reason'])) {
                        $cancelReason = $rej['rejection_reason'];
                    }
                }
                if (empty($cancelledBy) && $checkedBy !== '-') {
                    $cancelledBy = $checkedBy;
                }
                if (empty($cancelledAt)) {
                    $cancelledAt = !empty($row['updated_at']) ? self::formatIndoDate((string) $row['updated_at'], false, true) : self::formatIndoDate('now', false, true);
                }
            }
        }

        $creatorRole = match ($row['applicant_type'] ?? '') {
            'dosen'         => 'Dosen - ' . ($row['academic_unit_code'] ?? 'JTIK'),
            'unit_internal' => 'Unit Internal - ' . ($row['academic_unit_code'] ?? 'JTIK'),
            default         => 'Mahasiswa - ' . ($row['academic_unit_code'] ?? 'TI'),
        };

        $rawLetterNumber = trim((string) ($row['letter_number'] ?? ''));
        $submissionCode = trim((string) ($row['submission_code'] ?? ''));
        $verificationCode = ($rawLetterNumber !== '' && $rawLetterNumber !== '-') ? $rawLetterNumber : $submissionCode;

        return [
            'id'                => (int)$row['document_id'],
            'letter_number'     => $row['letter_number'],
            'submission_code'   => $submissionCode,
            'verification_code' => $verificationCode,
            'year'              => (string)($row['letter_year'] ?? ''),
            'title'             => $row['document_title'],
            'category'          => ucwords(str_replace('_', ' ', $row['document_type_category'] ?? $row['document_type_name'] ?? 'Surat')),
            'subject'           => $row['document_subject'] ?? $row['document_title'],
            'creator_name'      => $row['applicant_name'] ?? 'Pemohon',
            'creator_role'      => $creatorRole,
            'creator_nim'       => $row['applicant_identifier'] ?? '-',
            'class_smt'         => $classSmt,
            'prodi'             => $row['academic_unit_name'] ?? '-',
            'checked_by'        => $checkedBy,
            'signers'           => $signers,
            'published_at'      => $formattedPublishedAt,
            'status'            => $status,
            'status_label'      => $statusLabel,
            'cancel_reason'     => $cancelReason,
            'cancelled_by'      => $cancelledBy,
            'cancelled_at'      => $cancelledAt,
            'number_taken_info' => $numberTakenInfo,
            'file_name'         => $fileName,
            'file_size'         => $fileSize,
            'file_path'         => $row['file_path'],
            'download_url'      => base_url('/documents/download/' . $row['document_id']),
            'preview_url'       => base_url('/documents/preview/' . $row['document_id']),
            'has_action_btn'    => false,
        ];
    }
}
