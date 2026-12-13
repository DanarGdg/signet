<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use DateTimeImmutable;
use DateTimeZone;
use PDO;

class Archive extends Model {
    protected string $table = 'v_buku_besar_arsip';
    private const MAX_INT32 = 2147483647;

    /** @var list<string> Status dokumen yang sah tampil pada Buku Besar Arsip (ADR-0008). */
    public const ARCHIVE_STATUSES = ['signed', 'rejected', 'withdrawn', 'waiting_signature'];

    /**
     * Join standar untuk menautkan proyeksi Buku Besar Arsip ke dokumen dan Unit Akademik efektif.
     */
    private function archiveScopeJoins(): string {
        return " JOIN documents d ON d.id = a.document_id
                 LEFT JOIN document_types dt_meta ON dt_meta.id = d.document_type_id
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

        return array_map(static fn (array $r): array => [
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
     * Mengambil daftar jenis dokumen untuk dropdown filter Arsip Surat,
     * mencakup jenis aktif berlingkup unit serta jenis nonaktif yang masih memiliki dokumen pada arsip.
     *
     * @param int[] $docTypeUnitIds
     * @param array<string, mixed>|null $unitScope
     * @return array<int, array{id:int, name:string, is_active:int}>
     */
    public function getFilterDocumentTypes(array $docTypeUnitIds, ?array $unitScope = null): array {
        $params = [];
        $cleanUnits = array_values(array_unique(array_filter(
            array_map('intval', $docTypeUnitIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanUnits !== []) {
            $holders = [];
            foreach ($cleanUnits as $idx => $uid) {
                $key = "fdt_unit_{$idx}";
                $holders[] = ':' . $key;
                $params[$key] = $uid;
            }
            $activeUnitClause = '(dt.academic_unit_id IS NULL OR dt.academic_unit_id IN (' . implode(', ', $holders) . '))';
        } else {
            $activeUnitClause = '1 = 0';
        }

        $archiveScopeSql = $this->buildUnitScopeClause($unitScope, $params);
        $sql = "
            SELECT DISTINCT dt.id, dt.name, dt.is_active
            FROM document_types dt
            WHERE (
                dt.is_active = 1
                AND dt.category = 'pejabat'
                AND {$activeUnitClause}
            )
            OR EXISTS (
                SELECT 1
                FROM {$this->table} a
                {$this->archiveScopeJoins()}
                WHERE d.document_type_id = dt.id
                  AND COALESCE(a.route_type, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')
                  {$archiveScopeSql}
            )
            ORDER BY dt.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static fn (array $r): array => [
            'id'        => (int) $r['id'],
            'name'      => (string) $r['name'],
            'is_active' => (int) ($r['is_active'] ?? 1),
        ], $rows);
    }

    /**
     * Batch-loading metadata tambahan (versi berkas, seluruh penandatangan, pemeriksa TU, penolak, dan aktor penarikan)
     * dalam O(1) kueri untuk menghilangkan N+1 pada daftar dan detail arsip.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, array<int, mixed>>
     */
    private function preloadBatchMetadata(array $rows): array {
        $docIds = array_values(array_unique(array_filter(
            array_map(static fn (array $r): int => (int) ($r['document_id'] ?? 0), $rows),
            static fn (int $id): bool => $id > 0
        )));

        $result = [
            'versions'         => [],
            'signers'          => [],
            'checked_by'       => [],
            'rejectors'        => [],
            'withdraw_actors'  => [],
            'template_cats'    => [],
        ];

        if ($docIds === []) {
            return $result;
        }

        $placeholders = [];
        $params = [];
        foreach ($docIds as $i => $id) {
            $k = "d{$i}";
            $placeholders[] = ':' . $k;
            $params[$k] = $id;
        }
        $inSql = implode(', ', $placeholders);

        // 1. Versi berkas terakhir per dokumen
        $stmtVer = $this->db->prepare("
            SELECT DISTINCT ON (document_id) document_id, file_size, file_path
            FROM document_versions
            WHERE document_id IN ({$inSql})
            ORDER BY document_id, version_number DESC, id DESC
        ");
        $stmtVer->execute($params);
        foreach ($stmtVer->fetchAll(PDO::FETCH_ASSOC) ?: [] as $v) {
            $result['versions'][(int) $v['document_id']] = $v;
        }

        // 2. Seluruh tahapan persetujuan (untuk penandatangan, pemeriksa TU, dan penolak)
        $stmtSteps = $this->db->prepare("
            SELECT das.document_id, das.step_order, das.role_type, das.role_label,
                   das.action_type, das.status, das.action_at, das.rejection_reason,
                   COALESCE(l.name, s.name, u.email, das.role_label) AS actor_name
            FROM document_approval_steps das
            LEFT JOIN users u ON das.approver_user_id = u.id
            LEFT JOIN lecturers l ON das.approver_user_id = l.user_id
            LEFT JOIN staff s ON das.approver_user_id = s.user_id
            WHERE das.document_id IN ({$inSql})
            ORDER BY das.document_id ASC, das.step_order ASC, das.id ASC
        ");
        $stmtSteps->execute($params);
        $stepSignersByDoc = [];
        foreach ($stmtSteps->fetchAll(PDO::FETCH_ASSOC) ?: [] as $st) {
            $did = (int) $st['document_id'];
            $actorName = trim((string) ($st['actor_name'] ?? ''));

            if (($st['role_type'] === 'staff_tu' || (int) $st['step_order'] === 0) && !isset($result['checked_by'][$did]) && $actorName !== '') {
                $result['checked_by'][$did] = $actorName;
            }
            if (($st['action_type'] ?? '') === 'sign' && $actorName !== '') {
                $stepSignersByDoc[$did][] = $actorName;
            }
            if (($st['status'] ?? '') === 'rejected') {
                $result['rejectors'][$did] = [
                    'rejector_name'    => $actorName !== '' ? $actorName : null,
                    'action_at'        => $st['action_at'] ?? null,
                    'rejection_reason' => $st['rejection_reason'] ?? null,
                ];
            }
        }

        // 3. Seluruh tanda tangan digital dari tabel signatures
        $stmtSigs = $this->db->prepare("
            SELECT sig.document_id,
                   COALESCE(l.name, s.name, stu.name, u.email) AS signer_name
            FROM signatures sig
            LEFT JOIN users u ON sig.user_id = u.id
            LEFT JOIN lecturers l ON sig.user_id = l.user_id
            LEFT JOIN staff s ON sig.user_id = s.user_id
            LEFT JOIN students stu ON sig.user_id = stu.user_id
            WHERE sig.document_id IN ({$inSql})
              AND COALESCE(sig.signature_type, 'digital') = 'digital'
            ORDER BY sig.document_id ASC, sig.signed_at ASC NULLS LAST, sig.id ASC
        ");
        $stmtSigs->execute($params);
        $actualSignersByDoc = [];
        foreach ($stmtSigs->fetchAll(PDO::FETCH_ASSOC) ?: [] as $sg) {
            $did = (int) $sg['document_id'];
            $sName = trim((string) ($sg['signer_name'] ?? ''));
            if ($sName !== '') {
                $actualSignersByDoc[$did][] = $sName;
            }
        }

        // Gabungkan semua penandatangan (pertahankan urutan step, lengkapi dengan signatures aktual tanpa duplikasi)
        foreach ($docIds as $did) {
            $merged = [];
            foreach ($stepSignersByDoc[$did] ?? [] as $nm) {
                if (!in_array($nm, $merged, true)) {
                    $merged[] = $nm;
                }
            }
            foreach ($actualSignersByDoc[$did] ?? [] as $nm) {
                if (!in_array($nm, $merged, true)) {
                    $merged[] = $nm;
                }
            }
            $result['signers'][$did] = $merged;
        }

        // 4. Aktor penarikan sebenarnya untuk dokumen berstatus withdrawn (audit_logs WITHDRAW_DOCUMENT -> fallback created_by)
        $withdrawnDocIds = [];
        foreach ($rows as $r) {
            if (($r['document_status'] ?? '') === 'withdrawn' && !empty($r['document_id'])) {
                $withdrawnDocIds[] = (int) $r['document_id'];
            }
        }
        $withdrawnDocIds = array_values(array_unique($withdrawnDocIds));
        if ($withdrawnDocIds !== []) {
            $wHolders = [];
            $wParams = [];
            foreach ($withdrawnDocIds as $i => $wid) {
                $k = "w{$i}";
                $wHolders[] = ':' . $k;
                $wParams[$k] = $wid;
            }
            $wInSql = implode(', ', $wHolders);

            $stmtAuditW = $this->db->prepare("
                SELECT DISTINCT ON (al.document_id)
                       al.document_id,
                       COALESCE(s.name, l.name, st.name, adm.name, u.email) AS actor_name
                FROM audit_logs al
                LEFT JOIN users u ON al.user_id = u.id
                LEFT JOIN staff s ON u.id = s.user_id
                LEFT JOIN lecturers l ON u.id = l.user_id
                LEFT JOIN students st ON u.id = st.user_id
                LEFT JOIN admins adm ON u.id = adm.user_id
                WHERE al.document_id IN ({$wInSql})
                  AND LOWER(al.action) = 'withdraw_document'
                ORDER BY al.document_id, al.created_at DESC, al.id DESC
            ");
            $stmtAuditW->execute($wParams);
            foreach ($stmtAuditW->fetchAll(PDO::FETCH_ASSOC) ?: [] as $wa) {
                $nm = trim((string) ($wa['actor_name'] ?? ''));
                if ($nm !== '') {
                    $result['withdraw_actors'][(int) $wa['document_id']] = $nm;
                }
            }

            // Fallback ke pembuat dokumen (Staff TU created_by) bila tidak ada entri audit_logs
            $missingW = array_values(array_diff($withdrawnDocIds, array_keys($result['withdraw_actors'])));
            if ($missingW !== []) {
                $cHolders = [];
                $cParams = [];
                foreach ($missingW as $i => $wid) {
                    $k = "c{$i}";
                    $cHolders[] = ':' . $k;
                    $cParams[$k] = $wid;
                }
                $cInSql = implode(', ', $cHolders);
                $stmtCreator = $this->db->prepare("
                    SELECT d.id AS document_id,
                           COALESCE(s.name, l.name, st.name, adm.name, u.email) AS creator_name
                    FROM documents d
                    LEFT JOIN users u ON d.created_by = u.id
                    LEFT JOIN staff s ON u.id = s.user_id
                    LEFT JOIN lecturers l ON u.id = l.user_id
                    LEFT JOIN students st ON u.id = st.user_id
                    LEFT JOIN admins adm ON u.id = adm.user_id
                    WHERE d.id IN ({$cInSql})
                ");
                $stmtCreator->execute($cParams);
                foreach ($stmtCreator->fetchAll(PDO::FETCH_ASSOC) ?: [] as $cr) {
                    $nm = trim((string) ($cr['creator_name'] ?? ''));
                    if ($nm !== '') {
                        $result['withdraw_actors'][(int) $cr['document_id']] = $nm;
                    }
                }
            }
        }

        // 5. Fallback category_label dari document_templates bila functional_category kosong
        $docTypeIds = array_values(array_unique(array_filter(
            array_map(static fn (array $r): int => (int) ($r['document_type_id'] ?? 0), $rows),
            static fn (int $id): bool => $id > 0
        )));
        if ($docTypeIds !== []) {
            $tHolders = [];
            $tParams = [];
            foreach ($docTypeIds as $i => $tid) {
                $k = "t{$i}";
                $tHolders[] = ':' . $k;
                $tParams[$k] = $tid;
            }
            $tInSql = implode(', ', $tHolders);
            $stmtTpl = $this->db->prepare("
                SELECT DISTINCT ON (document_type_id) document_type_id, category_label
                FROM document_templates
                WHERE document_type_id IN ({$tInSql})
                  AND category_label IS NOT NULL
                  AND TRIM(category_label) <> ''
                ORDER BY document_type_id, is_active DESC, id DESC
            ");
            $stmtTpl->execute($tParams);
            foreach ($stmtTpl->fetchAll(PDO::FETCH_ASSOC) ?: [] as $tp) {
                $result['template_cats'][(int) $tp['document_type_id']] = trim((string) $tp['category_label']);
            }
        }

        return $result;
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
        $sql = "SELECT a.*, d.document_type_id, d.current_step, dt_meta.functional_category, stu.class_name, stu.semester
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

        $preloaded = $this->preloadBatchMetadata($rows);
        return array_map(fn ($row) => $this->formatArchiveRow($row, $preloaded), $rows);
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
        $idStr = trim((string) $id);
        if (!ctype_digit($idStr) || (int) $idStr <= 0 || (int) $idStr > self::MAX_INT32) {
            return null;
        }
        $docId = (int) $idStr;

        // 1. Ambil proyeksi utama dari v_buku_besar_arsip digabung dengan data mahasiswa & cakupan unit
        $primaryParams = ['id' => $docId];
        $primaryScopeClause = $this->buildUnitScopeClause($unitScope, $primaryParams);
        $stmt = $this->db->prepare("
            SELECT a.*, d.document_type_id, d.current_step, dt_meta.functional_category, stu.class_name, stu.semester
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
                    d.document_type_id,
                    d.current_step,
                    d.submission_code,
                    COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number,
                    ln.sequence_number,
                    COALESCE(ln.year, EXTRACT(YEAR FROM d.created_at)::INT) AS letter_year,
                    d.title AS document_title,
                    d.subject AS document_subject,
                    dt.name AS document_type_name,
                    dt.category AS document_type_category,
                    dt.functional_category,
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
                    CASE WHEN d.status = 'signed' THEN COALESCE(sig.signed_at, signer_u.signed_at) ELSE NULL END AS finalized_at,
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

        $preloaded = $this->preloadBatchMetadata([$row]);
        $formatted = $this->formatArchiveRow($row, $preloaded);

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

            $currentStepOrder = (int) ($row['current_step'] ?? 0);
            $currentAssigned = false;

            foreach ($steps as $step) {
                // Tampilkan langkah staff_tu dengan status aktual (termasuk penolakan)
                if (($step['role_type'] === 'staff_tu' || (int) $step['step_order'] === 0) && $hasStaffTuStep) {
                    $timeText = !empty($step['action_at']) ? ' · ' . self::formatIndoDate((string) $step['action_at'], true, true) : '';
                    $noteSource = !empty($step['rejection_reason']) ? $step['rejection_reason'] : ($step['decision_note'] ?? '');
                    $noteText = !empty($noteSource) ? ' · "' . $noteSource . '"' : '';
                    $tuStatus = match ($step['status'] ?? '') {
                        'rejected'    => 'rejected',
                        'in_progress' => $currentAssigned ? 'pending' : 'current',
                        'pending'     => 'pending',
                        default       => 'done',
                    };
                    if ($tuStatus === 'current') {
                        $currentAssigned = true;
                    }
                    $timeline[] = [
                        'title'  => 'Diperiksa TU',
                        'desc'   => ($step['approver_name'] ?? $formatted['checked_by']) . ' · Pemeriksaan berkas' . $timeText . $noteText,
                        'status' => $tuStatus,
                    ];
                    continue;
                }

                $actLabel = ($step['action_type'] === 'sign') ? 'Tanda Tangan' : 'Verifikasi/ACC';
                $timeText = !empty($step['action_at']) ? ' · ' . self::formatIndoDate((string) $step['action_at'], true, true) : '';
                $noteSource = !empty($step['rejection_reason']) ? $step['rejection_reason'] : ($step['decision_note'] ?? '');
                $noteText = !empty($noteSource) ? ' · "' . $noteSource . '"' : '';

                $stepStatus = match ($step['status']) {
                    'approved'    => 'done',
                    'rejected'    => 'rejected',
                    'in_progress' => $currentAssigned ? 'pending' : 'current',
                    default       => 'pending',
                };

                // Hanya satu langkah aktif (current_step) yang ditandai 'current' saat waiting_signature
                if ($row['document_status'] === 'waiting_signature' && $step['status'] === 'pending' && !$currentAssigned) {
                    $stepOrd = (int) ($step['step_order'] ?? 0);
                    if (($currentStepOrder > 0 && $stepOrd === $currentStepOrder) || ($currentStepOrder <= 0 && $step['action_type'] === 'sign')) {
                        $stepStatus = 'current';
                        $currentAssigned = true;
                    }
                } elseif ($stepStatus === 'current') {
                    $currentAssigned = true;
                }

                $timeline[] = [
                    'title'  => $step['role_label'] ?: ucfirst($step['role_type'] ?? 'Pemeriksa'),
                    'desc'   => ($step['approver_name'] ?? 'Pemeriksa') . ' · ' . $actLabel . $timeText . $noteText,
                    'status' => $stepStatus,
                ];
            }

            // Fallback bila waiting_signature tapi current_step tidak cocok dengan step_order mana pun: tandai langkah sign pending pertama saja
            if ($row['document_status'] === 'waiting_signature' && !$currentAssigned) {
                foreach ($timeline as &$tlItem) {
                    if (($tlItem['status'] ?? '') === 'pending') {
                        $tlItem['status'] = 'current';
                        break;
                    }
                }
                unset($tlItem);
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
     * tanpa kueri N+1 ketika $preloaded disediakan.
     *
     * @param array<string, mixed> $row
     * @param array<string, array<int, mixed>> $preloaded
     */
    private function formatArchiveRow(array $row, array $preloaded = []): array {
        $docId = (int) ($row['document_id'] ?? 0);
        $docStatus = (string) ($row['document_status'] ?? '');

        $status = match ($docStatus) {
            'signed'            => 'selesai',
            'waiting_signature' => 'menunggu_ttd',
            'rejected',
            'withdrawn'         => 'dibatalkan',
            default             => 'selesai',
        };

        $statusLabel = match ($docStatus) {
            'signed'            => 'Selesai',
            'waiting_signature' => 'Menunggu TTD',
            'rejected'          => 'Dibatalkan',
            'withdrawn'         => 'Ditarik',
            default             => ucfirst($docStatus),
        };

        // Tanggal Terbit hanya diisi ketika dokumen telah disahkan (status = 'signed')
        $formattedPublishedAt = null;
        if ($docStatus === 'signed') {
            if (!empty($row['finalized_at'])) {
                $formattedPublishedAt = self::formatIndoDate((string) $row['finalized_at'], false, false);
            } elseif (!empty($row['allocated_at'])) {
                $formattedPublishedAt = self::formatIndoDate((string) $row['allocated_at'], false, false);
            }
        }

        // Seluruh Penandatangan pada dokumen multi-penandatangan
        $signers = $preloaded['signers'][$docId] ?? [];
        if ($signers === [] && !empty($row['final_signer_name'])) {
            $signers[] = (string) $row['final_signer_name'];
        }

        $fileName = !empty($row['file_path']) ? basename((string) $row['file_path']) : 'dokumen.pdf';
        $fileSize = '0 KB';
        if (!empty($row['file_path'])) {
            $fullPath = BASE_PATH . '/public/' . ltrim((string) $row['file_path'], '/');
            if (!file_exists($fullPath)) {
                $fullPath = BASE_PATH . '/' . ltrim((string) $row['file_path'], '/');
            }
            if (file_exists($fullPath)) {
                $bytes = filesize($fullPath);
                $fileSize = round($bytes / 1024) . ' KB';
            }
        }
        if ($fileSize === '0 KB' && $docId > 0) {
            $ver = $preloaded['versions'][$docId] ?? null;
            if (is_array($ver)) {
                if (!empty($ver['file_size'])) {
                    $fileSize = round(((int) $ver['file_size']) / 1024) . ' KB';
                }
                if (!empty($ver['file_path']) && $fileName === 'dokumen.pdf') {
                    $fileName = basename((string) $ver['file_path']);
                }
            }
        }

        $numberTakenInfo = '-';
        if (!empty($row['allocated_at'])) {
            $numberTakenInfo = self::formatIndoDate((string) $row['allocated_at'], false, false) . ' oleh sistem';
        } elseif ($docStatus === 'waiting_signature') {
            $numberTakenInfo = 'Menunggu penyelesaian tanda tangan';
        } elseif (in_array($docStatus, ['rejected', 'withdrawn'], true)) {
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

        // Resolusi Nama Staff TU Pemeriksa Awal (tanpa kueri N+1)
        $checkedBy = !empty($row['initial_checked_by']) ? (string) $row['initial_checked_by'] : null;
        if (empty($checkedBy) && $docId > 0 && !empty($preloaded['checked_by'][$docId])) {
            $checkedBy = (string) $preloaded['checked_by'][$docId];
        }
        if (empty($checkedBy)) {
            $checkedBy = '-';
        }

        // Resolusi Data Pembatalan / Penolakan / Penarikan
        $cancelledBy = null;
        $cancelledAt = null;
        $cancelReason = $row['rejection_reason'] ?? null;

        if (in_array($docStatus, ['rejected', 'withdrawn'], true)) {
            if ($docStatus === 'withdrawn') {
                $cancelledBy = !empty($preloaded['withdraw_actors'][$docId])
                    ? (string) $preloaded['withdraw_actors'][$docId]
                    : ($checkedBy !== '-' ? $checkedBy : 'Staff TU');
                $cancelledAt = !empty($row['updated_at']) ? self::formatIndoDate((string) $row['updated_at'], false, true) : self::formatIndoDate('now', false, true);
                if (empty($cancelReason)) {
                    $cancelReason = 'Ditarik kembali oleh ' . $cancelledBy . '.';
                }
            } else {
                $rej = $preloaded['rejectors'][$docId] ?? null;
                if (is_array($rej)) {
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

        // Peran pembuat tanpa fallback unit hardcoded ('JTIK'/'TI')
        $unitCode = trim((string) ($row['academic_unit_code'] ?? ''));
        $creatorRoleBase = match ($row['applicant_type'] ?? '') {
            'dosen'         => 'Dosen',
            'unit_internal' => 'Unit Internal',
            default         => 'Mahasiswa',
        };
        $creatorRole = $unitCode !== '' ? ($creatorRoleBase . ' - ' . $unitCode) : $creatorRoleBase;

        // Kategori fungsional (bukan kategori jalur 'Pejabat')
        $docTypeId = (int) ($row['document_type_id'] ?? 0);
        $funcCat = trim((string) ($row['functional_category'] ?? ''));
        if ($funcCat === '' && $docTypeId > 0 && !empty($preloaded['template_cats'][$docTypeId])) {
            $funcCat = (string) $preloaded['template_cats'][$docTypeId];
        }
        $rawCat = strtolower(trim((string) ($row['document_type_category'] ?? '')));
        if ($funcCat !== '') {
            $categoryLabel = $funcCat;
        } elseif ($rawCat !== '' && !in_array($rawCat, ['pejabat', 'langsung_dosen', 'tanda_tangan_mandiri'], true)) {
            $categoryLabel = ucwords(str_replace('_', ' ', $rawCat));
        } elseif (!empty($row['document_type_name'])) {
            $categoryLabel = (string) $row['document_type_name'];
        } else {
            $categoryLabel = 'Umum';
        }

        $rawLetterNumber = trim((string) ($row['letter_number'] ?? ''));
        $submissionCode = trim((string) ($row['submission_code'] ?? ''));
        $verificationCode = ($rawLetterNumber !== '' && $rawLetterNumber !== '-') ? $rawLetterNumber : $submissionCode;

        return [
            'id'                => $docId,
            'letter_number'     => $row['letter_number'],
            'submission_code'   => $submissionCode,
            'verification_code' => $verificationCode,
            'year'              => (string)($row['letter_year'] ?? ''),
            'title'             => $row['document_title'],
            'category'          => $categoryLabel,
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
            'download_url'      => base_url('/documents/download/' . $docId),
            'preview_url'       => base_url('/documents/preview/' . $docId),
            'has_action_btn'    => false,
        ];
    }
}
