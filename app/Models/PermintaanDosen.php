<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDO;

class PermintaanDosen extends Model {
    protected string $table = 'permintaan_dosen';
    private const MAX_INT32 = 2147483647;
    public const STATUS_BARU = 'baru';
    public const STATUS_DIPROSES = 'diproses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const ALLOWED_TABS = [
        'semua_aktif',
        self::STATUS_BARU,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
        'semua',
    ];

    public static function normalizeTab(?string $tab): string {
        $normalized = strtolower(trim((string) ($tab ?? '')));
        return in_array($normalized, self::ALLOWED_TABS, true) ? $normalized : 'semua_aktif';
    }

    /**
     * Membangun klausa WHERE dan parameter filter untuk daftar Permintaan Dosen.
     *
     * @param int[]|null $jurusanUnitIds
     * @return array{where: string, params: array<string, mixed>}
     */
    private function buildListWhere(
        string $tab = 'semua_aktif',
        ?string $search = null,
        ?string $docType = null,
        ?array $jurusanUnitIds = null,
        ?int $targetUnitId = null
    ): array {
        $tab = self::normalizeTab($tab);
        $where = ' WHERE 1=1';
        $params = [];

        $scopeSql = $this->buildJurusanScopeSql($jurusanUnitIds, $params, 'l');
        if ($scopeSql !== null) {
            $where .= $scopeSql;
        }

        if ($targetUnitId !== null) {
            if ($targetUnitId > 0) {
                $where .= ' AND COALESCE(pd.target_academic_unit_id, l.academic_unit_id) = :target_unit_id';
                $params['target_unit_id'] = $targetUnitId;
            } else {
                $where .= ' AND 1=0';
            }
        }

        if ($tab === 'semua_aktif') {
            $activeSql = self::activeStatusesSql();
            $where .= " AND pd.status IN ({$activeSql})";
        } elseif ($tab !== 'semua') {
            $where .= ' AND pd.status = :tab';
            $params['tab'] = $tab;
        }

        if ($search !== null && trim($search) !== '') {
            $escaped = '%' . addcslashes(trim($search), '%_\\') . '%';
            $where .= ' AND (pd.title ILIKE :search1 OR pd.request_code ILIKE :search2 OR l.name ILIKE :search3 OR pd.target_recipient ILIKE :search4 OR pd.purpose ILIKE :search5)';
            $params['search1'] = $escaped;
            $params['search2'] = $escaped;
            $params['search3'] = $escaped;
            $params['search4'] = $escaped;
            $params['search5'] = $escaped;
        }

        if ($docType !== null && trim($docType) !== '' && strtolower(trim($docType)) !== 'semua') {
            $docTypeTrimmed = trim($docType);
            if (ctype_digit($docTypeTrimmed) && (int) $docTypeTrimmed > 0 && (int) $docTypeTrimmed <= self::MAX_INT32) {
                $where .= ' AND pd.document_type_id = :doc_type_id';
                $params['doc_type_id'] = (int) $docTypeTrimmed;
            } else {
                $escapedDoc = '%' . addcslashes($docTypeTrimmed, '%_\\') . '%';
                $where .= ' AND (dt.name ILIKE :docType OR pd.title ILIKE :docTypeTitle)';
                $params['docType'] = $escapedDoc;
                $params['docTypeTitle'] = $escapedDoc;
            }
        }

        return ['where' => $where, 'params' => $params];
    }

    /**
     * Mengambil daftar jenis dokumen relevan untuk dropdown filter Permintaan Dosen,
     * terbatasi pada cakupan Unit Akademik Staff TU bila diberikan.
     *
     * @param int[]|null $docTypeUnitIds
     * @param int[]|null $jurusanUnitIds
     * @return array<int, array{id:int, name:string}>
     */
    public function getAvailableDocumentTypes(int|array|null $jurusanIdOrDocTypeUnitIds = null, bool|array|null $includeLainnyaOrJurusanUnitIds = null): array {
        // Mode 1 (cakupan Jurusan induk): getAvailableDocumentTypes(?int $jurusanId, bool $includeLainnya)
        if (!is_array($jurusanIdOrDocTypeUnitIds) && !is_array($includeLainnyaOrJurusanUnitIds)) {
            $jurusanId = $jurusanIdOrDocTypeUnitIds;
            $includeLainnya = (bool) $includeLainnyaOrJurusanUnitIds;
            if ($jurusanId !== null && $jurusanId > 0) {
                $docTypeModel = new DocumentType();
                $rows = $docTypeModel->getActivePejabatTypesForJurusan($jurusanId);
                $result = array_map(static fn (array $r): array => [
                    'id'   => (int) $r['id'],
                    'name' => (string) $r['name'],
                ], $rows);

                if ($includeLainnya) {
                    $lainnya = $docTypeModel->findActiveLainnyaType();
                    if ($lainnya !== null) {
                        $lainnyaId = (int) $lainnya['id'];
                        $exists = false;
                        foreach ($result as $item) {
                            if ($item['id'] === $lainnyaId) {
                                $exists = true;
                                break;
                            }
                        }
                        if (!$exists) {
                            $result[] = [
                                'id'   => $lainnyaId,
                                'name' => 'Lainnya',
                            ];
                        }
                    }
                }

                return $result;
            }
        }

        // Mode 2 (cakupan Unit Akademik): getAvailableDocumentTypes(?array $docTypeUnitIds, ?array $jurusanUnitIds)
        $docTypeUnitIds = is_array($jurusanIdOrDocTypeUnitIds) ? $jurusanIdOrDocTypeUnitIds : null;
        $jurusanUnitIds = is_array($includeLainnyaOrJurusanUnitIds) ? $includeLainnyaOrJurusanUnitIds : null;

        $params = [];
        $activeClause = "dt.is_active = 1 AND COALESCE(dt.category, '') NOT IN ('tanda_tangan_mandiri', 'langsung_dosen')";

        $hiddenCodes = DocumentType::HIDDEN_SYSTEM_CODES;
        $hiddenHolders = [];
        foreach (array_values($hiddenCodes) as $idx => $hiddenCode) {
            $key = "hidden_code_{$idx}";
            $hiddenHolders[] = ':' . $key;
            $params[$key] = $hiddenCode;
        }
        if ($hiddenHolders !== []) {
            $activeClause .= " AND COALESCE(dt.code, '') NOT IN (" . implode(', ', $hiddenHolders) . ')';
        }

        if ($docTypeUnitIds !== null) {
            $cleanDocUnits = array_values(array_unique(array_filter(
                array_map('intval', $docTypeUnitIds),
                static fn (int $id): bool => $id > 0
            )));
            if ($cleanDocUnits !== []) {
                $holders = [];
                foreach ($cleanDocUnits as $idx => $uid) {
                    $key = "dt_unit_{$idx}";
                    $holders[] = ':' . $key;
                    $params[$key] = $uid;
                }
                $activeClause .= ' AND (dt.academic_unit_id IS NULL OR dt.academic_unit_id IN (' . implode(', ', $holders) . '))';
            } else {
                $activeClause .= ' AND dt.academic_unit_id IS NULL';
            }
        }

        $ticketScopeSql = $this->buildJurusanScopeSql($jurusanUnitIds, $params, 'l', 'pd') ?? '';
        $existsClause = "EXISTS (
            SELECT 1
            FROM {$this->table} pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.document_type_id = dt.id
            {$ticketScopeSql}
        )";

        $sql = "
            SELECT DISTINCT dt.id, dt.name
            FROM document_types dt
            WHERE ({$activeClause})
               OR {$existsClause}
            ORDER BY dt.name ASC
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(static fn (array $r): array => [
            'id'   => (int) $r['id'],
            'name' => (string) $r['name'],
        ], $rows);
    }

    /**
     * Menghitung total tiket permintaan dosen untuk paginasi basis data nyata.
     *
     * @param int[]|null $jurusanUnitIds
     */
    public function countList(
        string $tab = 'semua_aktif',
        ?string $search = null,
        ?string $docType = null,
        ?array $jurusanUnitIds = null,
        ?int $targetUnitId = null
    ): int {
        $filter = $this->buildListWhere($tab, $search, $docType, $jurusanUnitIds, $targetUnitId);
        $sql = "
            SELECT COUNT(*)
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
        " . $filter['where'];

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return (int) $stmt->fetchColumn();
    }

    /** Status tiket yang masih aktif dan dapat diproses oleh Staff TU. */
    public const ACTIVE_STATUSES = [
        self::STATUS_BARU,
        self::STATUS_DIPROSES,
    ];

    /** Status tiket final yang tidak boleh ditimpa lagi oleh aksi mutasi. */
    public const FINAL_STATUSES = [
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
    ];

    public static function isFinalStatus(?string $status): bool {
        return in_array(strtolower(trim((string) $status)), self::FINAL_STATUSES, true);
    }

    public static function isActiveStatus(?string $status): bool {
        return in_array(strtolower(trim((string) $status)), self::ACTIVE_STATUSES, true);
    }

    /**
     * Memetakan slug kategori jenis dokumen ke label domain yang mudah dibaca.
     */
    public static function categoryLabel(?string $category): string {
        $raw = trim((string) ($category ?? ''));
        if ($raw === '') {
            return 'Umum';
        }
        $map = [
            'pejabat'              => 'Penandatanganan Pejabat',
            'langsung_dosen'       => 'Langsung ke Dosen',
            'tanda_tangan_mandiri' => 'Tanda Tangan Mandiri',
        ];
        return $map[strtolower($raw)] ?? $raw;
    }

    /**
     * Daftar literal SQL untuk klausa IN status aktif (dibangun dari ACTIVE_STATUSES).
     */
    public static function activeStatusesSql(): string {
        return implode(', ', array_map(
            static fn (string $status): string => "'" . str_replace("'", "''", $status) . "'",
            self::ACTIVE_STATUSES
        ));
    }

    /**
     * Daftar literal SQL untuk klausa IN/NOT IN status final (dibangun dari FINAL_STATUSES).
     */
    public static function finalStatusesSql(): string {
        return implode(', ', array_map(
            static fn (string $status): string => "'" . str_replace("'", "''", $status) . "'",
            self::FINAL_STATUSES
        ));
    }

    /**
     * Memeriksa apakah tiket ditolak oleh Staff TU.
     *
     * @param array<string, mixed>|string $ticketOrStatus
     */
    public static function isRejectedByStaff(array|string $ticketOrStatus): bool {
        $status = is_string($ticketOrStatus)
            ? $ticketOrStatus
            : (string) ($ticketOrStatus['status'] ?? '');
        return strtolower(trim($status)) === self::STATUS_DITOLAK;
    }

    /**
     * Memeriksa apakah tiket dibatalkan oleh Dosen pemohon.
     *
     * @param array<string, mixed>|string $ticketOrStatus
     */
    public static function isCancelledByDosen(array|string $ticketOrStatus): bool {
        $status = is_string($ticketOrStatus)
            ? $ticketOrStatus
            : (string) ($ticketOrStatus['status'] ?? '');
        return strtolower(trim($status)) === self::STATUS_DIBATALKAN;
    }

    /**
     * Memetakan status Tiket Permintaan Dosen ke status 4 tahap stepper
     * (1: Diminta, 2: Diproses TU, 3: Surat Diajukan, 4: Terkirim ke Anda)
     * secara konsisten antara halaman daftar dan detail.
     *
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    public static function resolveStepperStates(?string $status): array {
        $normalized = strtolower(trim((string) ($status ?? 'baru')));
        return match ($normalized) {
            'selesai'                => ['completed', 'completed', 'completed', 'completed'],
            'diproses'               => ['completed', 'completed', 'active', 'pending'],
            'ditolak', 'dibatalkan'  => ['completed', 'rejected', 'pending', 'pending'],
            default                  => ['completed', 'active', 'pending', 'pending'],
        };
    }

    /**
     * Memeriksa apakah tiket sudah tertaut ke dokumen resmi yang masih berjalan atau telah disahkan
     * (bukan withdrawn/rejected), sehingga tidak boleh ditimpa dengan dokumen resmi baru.
     *
     * @param array<string, mixed> $ticket
     */
    public static function hasActiveLinkedDocument(array $ticket): bool {
        if (empty($ticket['related_document_id'])) {
            return false;
        }
        $relStatus = strtolower(trim((string) ($ticket['related_document']['status'] ?? $ticket['related_document_status'] ?? '')));
        if ($relStatus === '') {
            return true;
        }
        return !in_array($relStatus, ['withdrawn', 'rejected'], true);
    }

    /**
     * Mengunci baris Tiket Permintaan Dosen aktif yang terotorisasi dalam transaksi aktif.
     * Mengembalikan null jika tiket tidak ditemukan, di luar cakupan Jurusan, atau sudah final.
     *
     * @param int[]|null $jurusanUnitIds
     * @return array<string, mixed>|null
     */
    private function lockAuthorizedActiveTicket(int $id, ?array $jurusanUnitIds = null): ?array {
        $params = ['id' => $id];
        $scopeSql = $this->buildJurusanScopeSql($jurusanUnitIds, $params, 'l') ?? '';

        $detailStmt = $this->db->prepare("
            SELECT pd.id, pd.request_code, pd.title, pd.requester_id, pd.assigned_staff_id, pd.status,
                   pd.related_document_id, pd.target_academic_unit_id,
                   l.academic_unit_id AS requester_unit_id,
                   rd.status AS related_document_status
            FROM {$this->table} pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN documents rd ON pd.related_document_id = rd.id
            WHERE pd.id = :id
            {$scopeSql}
            FOR UPDATE OF pd
        ");
        $detailStmt->execute($params);
        $ticket = $detailStmt->fetch(PDO::FETCH_ASSOC);

        if (!$ticket || self::isFinalStatus((string) ($ticket['status'] ?? ''))) {
            return null;
        }

        return $ticket;
    }

    /**
     * Memeriksa keberadaan tiket berdasarkan ID tanpa filter cakupan unit (untuk membedakan 403 vs 404).
     */
    public function existsById(int $id): bool {
        if ($id <= 0 || $id > self::MAX_INT32) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT 1 FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Mengambil alamat IP klien secara aman dengan prioritas REMOTE_ADDR.
     */
    private function resolveClientIp(): ?string {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        return $ip !== '' ? substr($ip, 0, 45) : null;
    }

    /**
     * Menyelesaikan daftar user_id Staff TU aktif penerima notifikasi berdasarkan unit tujuan tiket.
     *
     * @return int[]
     */
    private function resolveTargetStaffUserIds(?int $targetAcademicUnitId, int $requesterUserId): array {
        $findActiveStaffByUnit = function (int $unitId): array {
            if ($unitId <= 0) {
                return [];
            }
            $stmt = $this->db->prepare("
                SELECT DISTINCT u.id
                FROM users u
                LEFT JOIN staff s ON s.user_id = u.id
                LEFT JOIN academic_units au ON au.admin_user_id = u.id
                WHERE u.role = 'staff_tu'
                  AND u.is_active = 1
                  AND (s.academic_unit_id = :u1 OR au.id = :u2)
                ORDER BY u.id ASC
            ");
            $stmt->execute(['u1' => $unitId, 'u2' => $unitId]);
            return array_values(array_unique(array_filter(
                array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []),
                static fn (int $id): bool => $id > 0
            )));
        };

        $findParentUnitId = function (int $unitId): int {
            if ($unitId <= 0) {
                return 0;
            }
            $stmt = $this->db->prepare("SELECT parent_id FROM academic_units WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $unitId]);
            return (int) ($stmt->fetchColumn() ?: 0);
        };

        // 1. Prioritas utama: Staff TU aktif pada target_academic_unit_id (atau jurusan induknya bila kosong)
        if ($targetAcademicUnitId !== null && $targetAcademicUnitId > 0) {
            $recipients = $findActiveStaffByUnit($targetAcademicUnitId);
            if ($recipients !== []) {
                return $recipients;
            }
            $parentId = $findParentUnitId($targetAcademicUnitId);
            if ($parentId > 0) {
                $recipients = $findActiveStaffByUnit($parentId);
                if ($recipients !== []) {
                    return $recipients;
                }
            }
        }

        // 2. Fallback: Staff TU aktif pada unit homebase dosen pemohon (atau jurusan induknya)
        if ($requesterUserId > 0) {
            $homeStmt = $this->db->prepare("SELECT academic_unit_id FROM lecturers WHERE user_id = :uid LIMIT 1");
            $homeStmt->execute(['uid' => $requesterUserId]);
            $homeUnitId = (int) ($homeStmt->fetchColumn() ?: 0);
            if ($homeUnitId > 0) {
                $recipients = $findActiveStaffByUnit($homeUnitId);
                if ($recipients !== []) {
                    return $recipients;
                }
                $parentId = $findParentUnitId($homeUnitId);
                if ($parentId > 0) {
                    $recipients = $findActiveStaffByUnit($parentId);
                    if ($recipients !== []) {
                        return $recipients;
                    }
                }
            }
        }

        return [];
    }

    /**
     * Menyelesaikan academic_unit_id yang sah untuk pencatatan audit_logs tiket.
     */
    private function resolveAuditUnitId(?int $targetAcademicUnitId, ?int $requesterUserId = null, ?int $staffUserId = null): ?int {
        if ($targetAcademicUnitId !== null && $targetAcademicUnitId > 0) {
            return $targetAcademicUnitId;
        }
        if ($staffUserId !== null && $staffUserId > 0) {
            $stStmt = $this->db->prepare("SELECT academic_unit_id FROM staff WHERE user_id = :uid LIMIT 1");
            $stStmt->execute(['uid' => $staffUserId]);
            $stUnit = (int) ($stStmt->fetchColumn() ?: 0);
            if ($stUnit > 0) {
                return $stUnit;
            }
        }
        if ($requesterUserId !== null && $requesterUserId > 0) {
            $lStmt = $this->db->prepare("SELECT academic_unit_id FROM lecturers WHERE user_id = :uid LIMIT 1");
            $lStmt->execute(['uid' => $requesterUserId]);
            $lUnit = (int) ($lStmt->fetchColumn() ?: 0);
            if ($lUnit > 0) {
                return $lUnit;
            }
        }
        return null;
    }

    /**
     * Membangun predikat SQL (tanpa awalan AND) untuk memfilter tiket permintaan_dosen
     * berdasarkan target_academic_unit_id (unit tujuan atau parent jurusannya),
     * dengan fallback aman ke homebase dosen untuk baris lama yang target_academic_unit_id-nya NULL.
     *
     * @param int[] $unitIds
     * @param array<int|string, mixed> $params
     */
    public static function buildTargetUnitScopePredicate(
        array $unitIds,
        array &$params,
        string $ticketAlias = 'pd',
        string $lecturerAlias = 'l',
        ?string $namedPrefix = 'jur_scope'
    ): string {
        $units = array_values(array_unique(array_filter(
            array_map('intval', $unitIds),
            static fn (int $id): bool => $id > 0
        )));

        if ($units === []) {
            return '1=0';
        }

        $buildIn = static function (string $slot) use ($units, &$params, $namedPrefix): string {
            if ($namedPrefix === null) {
                foreach ($units as $id) {
                    $params[] = $id;
                }
                return implode(', ', array_fill(0, count($units), '?'));
            }
            $holders = [];
            foreach ($units as $idx => $id) {
                $key = "{$namedPrefix}_{$slot}_{$idx}";
                $holders[] = ':' . $key;
                $params[$key] = $id;
            }
            return implode(', ', $holders);
        };

        $tuIn = $buildIn('tu');
        $tpIn = $buildIn('tp');
        $huIn = $buildIn('hu');
        $hpIn = $buildIn('hp');

        return "(
            (
                {$ticketAlias}.target_academic_unit_id IS NOT NULL
                AND (
                    {$ticketAlias}.target_academic_unit_id IN ({$tuIn})
                    OR EXISTS (
                        SELECT 1 FROM academic_units target_au
                        WHERE target_au.id = {$ticketAlias}.target_academic_unit_id
                          AND target_au.parent_id IN ({$tpIn})
                    )
                )
            )
            OR (
                {$ticketAlias}.target_academic_unit_id IS NULL
                AND (
                    {$lecturerAlias}.academic_unit_id IN ({$huIn})
                    OR EXISTS (
                        SELECT 1 FROM academic_units home_au
                        WHERE home_au.id = {$lecturerAlias}.academic_unit_id
                          AND home_au.parent_id IN ({$hpIn})
                    )
                )
            )
        )";
    }

    /**
     * Membangun klausa filter cakupan Jurusan induk berbasis target_academic_unit_id
     * (unit tujuan atau parent jurusannya), dengan fallback aman ke homebase dosen
     * untuk baris lama yang target_academic_unit_id-nya NULL.
     * Mengembalikan null jika $jurusanUnitIds === null (tidak difilter; kompatibilitas mundur/dosen),
     * dan ' AND 1=0' (fail-closed) jika array cakupan kosong.
     *
     * @param int[]|null $jurusanUnitIds
     * @param array<string, mixed> $params
     */
    private function buildJurusanScopeSql(?array $jurusanUnitIds, array &$params, string $lecturerAlias = 'l', string $ticketAlias = 'pd'): ?string {
        if ($jurusanUnitIds === null) {
            return null;
        }

        return ' AND ' . self::buildTargetUnitScopePredicate($jurusanUnitIds, $params, $ticketAlias, $lecturerAlias, 'jur');
    }

    /**
     * Mengambil daftar tiket antrean permintaan dosen untuk sisi Staff TU
     * Rujukan Query: 04-screen-queries.sql Layar 9.2 (baris 677-705)
     *
     * @param int[]|null $jurusanUnitIds Cakupan unit Jurusan induk Staff TU (null = tanpa filter unit)
     */
    public function getList(
        string $tab = 'semua_aktif',
        ?string $search = null,
        ?string $docType = null,
        array|int|null $jurusanUnitIdsOrLimit = null,
        ?int $limitOrOffset = null,
        int $offset = 0,
        ?int $targetUnitId = null
    ): array {
        if (is_int($jurusanUnitIdsOrLimit)) {
            $jurusanUnitIds = null;
            $limit = $jurusanUnitIdsOrLimit;
            $offset = (int) ($limitOrOffset ?? 0);
        } else {
            $jurusanUnitIds = $jurusanUnitIdsOrLimit;
            $limit = $limitOrOffset;
        }
        $filter = $this->buildListWhere($tab, $search, $docType, $jurusanUnitIds, $targetUnitId);
        $sql = "
            SELECT 
                pd.id,
                pd.request_code,
                pd.title,
                dt.name AS document_type_name,
                pd.document_type_category,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                pd.target_academic_unit_id,
                COALESCE(target_au.name, au.name) AS target_unit_name,
                COALESCE(target_au.type, au.type) AS target_unit_type,
                pd.target_recipient,
                pd.purpose,
                pd.needed_by,
                pd.directed_to,
                pd.status,
                pd.assigned_staff_id,
                st.name AS assigned_staff_name,
                pd.requester_note,
                pd.sent_file_path,
                pd.sent_file_name,
                pd.sent_file_size,
                pd.sent_at,
                pd.sent_note,
                pd.is_sent_without_official,
                pd.created_at,
                pd.updated_at,
                (SELECT COUNT(*) FROM lampiran_permintaan_dosen lpd WHERE lpd.request_id = pd.id) AS attachments_count,
                (SELECT lpd2.file_name FROM lampiran_permintaan_dosen lpd2 WHERE lpd2.request_id = pd.id ORDER BY lpd2.id ASC LIMIT 1) AS first_attachment_name
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN academic_units target_au ON pd.target_academic_unit_id = target_au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            {$filter['where']}
            ORDER BY pd.needed_by ASC NULLS LAST, pd.created_at ASC
        ";

        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($filter['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil counter untuk metric cards dan tabs pada antarmuka Staff TU
     *
     * @param int[]|null $jurusanUnitIds Cakupan unit Jurusan induk Staff TU (null = tanpa filter unit)
     */
    public function getCounts(?array $jurusanUnitIds = null, ?int $targetUnitId = null): array {
        $params = [];
        $scopeSql = $this->buildJurusanScopeSql($jurusanUnitIds, $params, 'l') ?? '';
        if ($targetUnitId !== null) {
            if ($targetUnitId > 0) {
                $scopeSql .= ' AND COALESCE(pd.target_academic_unit_id, l.academic_unit_id) = :target_unit_id';
                $params['target_unit_id'] = $targetUnitId;
            } else {
                $scopeSql .= ' AND 1=0';
            }
        }
        $activeSql = self::activeStatusesSql();

        $sql = "
            SELECT 
                COUNT(CASE WHEN pd.status = 'baru' THEN 1 END) AS baru,
                COUNT(CASE WHEN pd.status = 'diproses' THEN 1 END) AS diproses,
                COUNT(CASE WHEN pd.status = 'selesai' THEN 1 END) AS selesai,
                COUNT(CASE WHEN pd.status = 'ditolak' THEN 1 END) AS ditolak,
                COUNT(CASE WHEN pd.status = 'dibatalkan' THEN 1 END) AS dibatalkan,
                COUNT(CASE WHEN pd.status IN ({$activeSql}) THEN 1 END) AS semua_aktif,
                COUNT(CASE WHEN pd.status = 'selesai' AND (
                    (pd.sent_at IS NOT NULL AND EXTRACT(MONTH FROM pd.sent_at) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM pd.sent_at) = EXTRACT(YEAR FROM CURRENT_DATE))
                    OR (pd.sent_at IS NULL AND EXTRACT(MONTH FROM pd.updated_at) = EXTRACT(MONTH FROM CURRENT_DATE) AND EXTRACT(YEAR FROM pd.updated_at) = EXTRACT(YEAR FROM CURRENT_DATE))
                ) THEN 1 END) AS selesai_bulan_ini
            FROM {$this->table} pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE 1=1
            {$scopeSql}
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'baru'              => (int) ($res['baru'] ?? 0),
            'diproses'          => (int) ($res['diproses'] ?? 0),
            'selesai'           => (int) ($res['selesai'] ?? 0),
            'ditolak'           => (int) ($res['ditolak'] ?? 0),
            'dibatalkan'        => (int) ($res['dibatalkan'] ?? 0),
            'semua_aktif'       => (int) ($res['semua_aktif'] ?? 0),
            'selesai_bulan_ini' => (int) ($res['selesai_bulan_ini'] ?? 0),
        ];
    }

    /**
     * Mengambil rincian detail tiket permintaan berdasarkan ID atau Request Code
     *
     * @param int[]|null $jurusanUnitIds Cakupan unit Jurusan induk Staff TU (null = tanpa filter unit)
     */
    public function getDetail(int|string $id, ?array $jurusanUnitIds = null): ?array {
        $idStr = trim((string) $id);
        if ($idStr === '') {
            return null;
        }
        $isNumeric = is_int($id) || ctype_digit($idStr);
        if ($isNumeric) {
            $numId = (int) $idStr;
            if ($numId <= 0 || $numId > self::MAX_INT32) {
                return null;
            }
            $whereClause = 'pd.id = :id';
            $params = ['id' => $numId];
        } else {
            if (is_numeric($idStr)) {
                return null;
            }
            $whereClause = 'pd.request_code = :code';
            $params = ['code' => $idStr];
        }
        $scopeSql = $this->buildJurusanScopeSql($jurusanUnitIds, $params, 'l') ?? '';

        $sql = "
            SELECT 
                {$this->ticketBaseColumnsSql()},
                dt.name AS document_type_name,
                dt.code AS document_type_code,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                target_au.name AS target_unit_name,
                target_au.type AS target_unit_type,
                st.name AS assigned_staff_name,
                NULLIF(rd.letter_number, '') AS document_number,
                NULLIF(rd.submission_code, '') AS related_submission_code,
                {$this->actualSignerSelectColumnsSql()}
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN academic_units target_au ON pd.target_academic_unit_id = target_au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            LEFT JOIN documents rd ON pd.related_document_id = rd.id
            {$this->actualSignerLateralJoinsSql()}
            WHERE {$whereClause}
            {$scopeSql}
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$item) {
            return null;
        }

        $lampiranModel = new LampiranPermintaanDosen();
        $item['attachments'] = $lampiranModel->getByRequestId((int)$item['id']);
        $item['attachments_count'] = count($item['attachments']);

        // Ambil data pengajuan resmi terkait jika ada (ADR 0007 / Figma Frame #300:18308)
        $item['related_document'] = null;
        if (!empty($item['related_document_id'])) {
            $docStmt = $this->db->prepare("
                SELECT 
                    d.id,
                    d.submission_code,
                    d.title,
                    d.status,
                    d.created_at,
                    d.current_step,
                    dt.name AS document_type_name
                FROM documents d
                LEFT JOIN document_types dt ON d.document_type_id = dt.id
                WHERE d.id = :doc_id
                LIMIT 1
            ");
            $docStmt->execute(['doc_id' => (int)$item['related_document_id']]);
            $doc = $docStmt->fetch(PDO::FETCH_ASSOC);
            if ($doc) {
                $item['related_document'] = $doc;
                // Sinkronisasi status selesai jika dokumen resmi telah ditandatangani (ADR 0007)
                if ($doc['status'] === 'signed' && $item['status'] === 'diproses') {
                    $this->db->prepare("UPDATE {$this->table} SET status = 'selesai', updated_at = NOW() WHERE id = :id")->execute(['id' => $item['id']]);
                    $item['status'] = 'selesai';
                }
            }
        }

        return $this->attachSignedByInfo($item);
    }

    /**
     * Mengambil daftar permintaan khusus untuk dosen yang sedang login
     * Rujukan Query: 04-screen-queries.sql Layar 9.1 (baris 644-666)
     */
    public function getListByRequester(int $requesterId, string $tab = 'aktif', ?string $search = null): array {
        $sql = "
            SELECT 
                {$this->ticketBaseColumnsSql()},
                dt.name AS document_type_name,
                dt.code AS document_type_code,
                l.name AS requester_name,
                l.nip AS requester_nip,
                au.name AS requester_unit,
                st.name AS assigned_staff_name,
                NULLIF(rd.letter_number, '') AS document_number,
                NULLIF(rd.submission_code, '') AS related_submission_code,
                {$this->actualSignerSelectColumnsSql()},
                (SELECT COUNT(*) FROM lampiran_permintaan_dosen lpd WHERE lpd.request_id = pd.id) AS attachments_count,
                (SELECT lpd2.file_name FROM lampiran_permintaan_dosen lpd2 WHERE lpd2.request_id = pd.id ORDER BY lpd2.id ASC LIMIT 1) AS first_attachment_name
            FROM {$this->table} pd
            JOIN document_types dt ON pd.document_type_id = dt.id
            JOIN lecturers l ON pd.requester_id = l.user_id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            LEFT JOIN staff st ON pd.assigned_staff_id = st.user_id
            LEFT JOIN documents rd ON pd.related_document_id = rd.id
            {$this->actualSignerLateralJoinsSql()}
            WHERE pd.requester_id = :requester_id
        ";
        $params = ['requester_id' => $requesterId];

        $normalizedTab = strtolower(trim($tab));
        $activeSql = self::activeStatusesSql();
        if ($normalizedTab === 'aktif') {
            $sql .= " AND pd.status IN ({$activeSql})";
        } elseif ($normalizedTab === 'selesai') {
            $sql .= " AND pd.status = 'selesai'";
        } elseif ($normalizedTab === 'ditolak') {
            $sql .= " AND pd.status = 'ditolak'";
        } elseif ($normalizedTab === 'dibatalkan') {
            $sql .= " AND pd.status = 'dibatalkan'";
        }

        if ($search !== null && trim($search) !== '') {
            $escaped = '%' . addcslashes(trim($search), '%_\\') . '%';
            $sql .= " AND (pd.title ILIKE :search1 OR pd.request_code ILIKE :search2 OR pd.purpose ILIKE :search3 OR pd.target_recipient ILIKE :search4)";
            $params['search1'] = $escaped;
            $params['search2'] = $escaped;
            $params['search3'] = $escaped;
            $params['search4'] = $escaped;
        }

        $sql .= " ORDER BY pd.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn (array $row): array => $this->attachSignedByInfo($row), $rows);
    }

    /**
     * Daftar kolom inti tabel `permintaan_dosen` untuk query detail dan daftar dosen.
     */
    private function ticketBaseColumnsSql(): string {
        return '
                pd.id,
                pd.request_code,
                pd.title,
                pd.document_type_id,
                pd.document_type_category,
                pd.requester_id,
                pd.assigned_staff_id,
                pd.target_recipient,
                pd.purpose,
                pd.needed_by,
                pd.directed_to,
                pd.target_academic_unit_id,
                pd.requester_note,
                pd.status,
                pd.sent_file_path,
                pd.sent_file_name,
                pd.sent_file_size,
                pd.sent_at,
                pd.sent_note,
                pd.is_sent_without_official,
                pd.related_document_id,
                pd.cancel_reason,
                pd.created_at,
                pd.updated_at
        ';
    }

    /**
     * Ekspresi kolom SELECT untuk nama dan waktu Penandatangan aktual dari dokumen resmi tertaut.
     */
    private function actualSignerSelectColumnsSql(): string {
        return '
                CASE
                    WHEN COALESCE(pd.is_sent_without_official, 0) = 0 AND pd.related_document_id IS NOT NULL
                    THEN COALESCE(sig_last.signer_label, das_last.signer_label)
                    ELSE NULL
                END AS actual_signer_name,
                CASE
                    WHEN COALESCE(pd.is_sent_without_official, 0) = 0 AND pd.related_document_id IS NOT NULL
                    THEN COALESCE(sig_last.signed_at, das_last.signed_at)
                    ELSE NULL
                END AS actual_signed_at
        ';
    }

    /**
     * Klausa LEFT JOIN LATERAL untuk menarik identitas & waktu Penandatangan aktual terakhir
     * dari dokumen resmi tertaut (prioritas: signatures digital terbaru -> document_approval_steps sign approved terakhir).
     */
    private function actualSignerLateralJoinsSql(): string {
        return "
            LEFT JOIN LATERAL (
                SELECT
                    COALESCE(NULLIF(TRIM(l_sig.name), ''), NULLIF(TRIM(das_sig.role_label), '')) AS signer_label,
                    sig.signed_at AS signed_at
                FROM signatures sig
                LEFT JOIN lecturers l_sig ON l_sig.user_id = sig.user_id
                LEFT JOIN document_approval_steps das_sig ON das_sig.id = sig.document_approval_step_id
                WHERE sig.document_id = pd.related_document_id
                  AND sig.signature_type = 'digital'
                ORDER BY sig.signed_at DESC NULLS LAST, sig.id DESC
                LIMIT 1
            ) sig_last ON pd.related_document_id IS NOT NULL AND COALESCE(pd.is_sent_without_official, 0) = 0
            LEFT JOIN LATERAL (
                SELECT
                    COALESCE(NULLIF(TRIM(l_das.name), ''), NULLIF(TRIM(das.role_label), '')) AS signer_label,
                    COALESCE(das.action_at, das.updated_at) AS signed_at
                FROM document_approval_steps das
                LEFT JOIN lecturers l_das ON l_das.user_id = das.approver_user_id
                WHERE das.document_id = pd.related_document_id
                  AND das.action_type = 'sign'
                  AND das.status = 'approved'
                ORDER BY das.action_at DESC NULLS LAST, das.step_order DESC, das.id DESC
                LIMIT 1
            ) das_last ON pd.related_document_id IS NOT NULL AND COALESCE(pd.is_sent_without_official, 0) = 0
        ";
    }

    /**
     * Menyusun label ringkas `<identitas penandatangan aktual> · <tanggal Indonesia>` untuk tiket selesai jalur resmi.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function attachSignedByInfo(array $row): array {
        $row['signed_by_info'] = function_exists('format_lecturer_request_signed_by_info')
            ? format_lecturer_request_signed_by_info($row)
            : null;
        return $row;
    }

    /**
     * Hitung total per status khusus dosen yang sedang login
     */
    public function getCountsByRequester(int $requesterId): array {
        $activeSql = self::activeStatusesSql();
        $sql = "
            SELECT 
                COUNT(CASE WHEN status IN ({$activeSql}) THEN 1 END) AS aktif,
                COUNT(CASE WHEN status = 'selesai' THEN 1 END) AS selesai,
                COUNT(CASE WHEN status = 'ditolak' THEN 1 END) AS ditolak,
                COUNT(CASE WHEN status = 'dibatalkan' THEN 1 END) AS dibatalkan
            FROM {$this->table}
            WHERE requester_id = :requester_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['requester_id' => $requesterId]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'aktif'      => (int) ($res['aktif'] ?? 0),
            'selesai'    => (int) ($res['selesai'] ?? 0),
            'ditolak'    => (int) ($res['ditolak'] ?? 0),
            'dibatalkan' => (int) ($res['dibatalkan'] ?? 0),
        ];
    }

    /**
     * Membuat tiket permohonan surat dinas baru dari Dosen
     * Rujukan Skenario C.1 - C.3 (04-screen-queries.sql baris 951-976)
     */
    public function createRequest(array $data): array {
        $year = date('Y');
        $yearInt = (int) $year;
        $userId = (int) ($data['user_id'] ?? 7);

        $docTypeId = (int) ($data['document_type_id'] ?? 1);
        if ($docTypeId <= 0) {
            $docTypeId = 1;
        }

        // Ambil nama jenis dokumen jika kategori tidak disediakan
        $category = $data['document_type_category'] ?? null;
        if (empty($category)) {
            $dtStmt = $this->db->prepare("SELECT category FROM document_types WHERE id = :id LIMIT 1");
            $dtStmt->execute(['id' => $docTypeId]);
            $category = $dtStmt->fetchColumn() ?: 'Kegiatan';
        }

        $targetAcademicUnitId = !empty($data['target_academic_unit_id']) ? (int) $data['target_academic_unit_id'] : null;

        $sql = "
            INSERT INTO {$this->table} (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                needed_by, directed_to, target_academic_unit_id, requester_note,
                status, created_at, updated_at
            ) VALUES (
                :request_code, :title, :document_type_id, :document_type_category,
                :requester_id, NULL, :target_recipient, :purpose,
                :needed_by, :directed_to, :target_academic_unit_id, :requester_note,
                'baru', NOW(), NOW()
            )
            RETURNING id
        ";

        $title = $data['title'] ?? 'Surat Permintaan';
        $targetRecipientRaw = trim((string) ($data['target_recipient'] ?? ''));
        $requesterNoteRaw = trim((string) ($data['requester_note'] ?? ''));

        $startedLocalTx = !$this->db->inTransaction();
        if ($startedLocalTx) {
            $this->db->beginTransaction();
        }

        try {
            // Kunci advisory berbasis transaksi per tahun agar alokasi kode PMT-YYYY-XXXX aman terhadap konkurensi
            $lockStmt = $this->db->prepare("SELECT pg_advisory_xact_lock(:lock_ns, :lock_year)");
            $lockStmt->bindValue(':lock_ns', 194501, PDO::PARAM_INT);
            $lockStmt->bindValue(':lock_year', $yearInt, PDO::PARAM_INT);
            $lockStmt->execute();

            $requestCode = '';
            $newId = 0;
            $maxAttempts = 5;
            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                $seqStmt = $this->db->prepare("SELECT request_code FROM {$this->table} WHERE request_code LIKE :pattern");
                $seqStmt->execute(['pattern' => "PMT-{$year}-%"]);
                $existingCodes = $seqStmt->fetchAll(PDO::FETCH_COLUMN);

                $maxSeq = 0;
                foreach ($existingCodes as $c) {
                    if (preg_match("/PMT-{$year}-(\d+)/", (string) $c, $m)) {
                        $num = (int) $m[1];
                        if ($num > $maxSeq) {
                            $maxSeq = $num;
                        }
                    }
                }
                $requestCode = sprintf("PMT-%s-%04d", $year, $maxSeq + 1);

                $this->db->exec('SAVEPOINT pmt_request_code_insert');
                try {
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([
                        'request_code'            => $requestCode,
                        'title'                   => $title,
                        'document_type_id'        => $docTypeId,
                        'document_type_category'  => $category,
                        'requester_id'            => $userId,
                        'target_recipient'        => $targetRecipientRaw !== '' ? $targetRecipientRaw : null,
                        'purpose'                 => $data['purpose'] ?? '',
                        'needed_by'               => !empty($data['needed_by']) ? $data['needed_by'] : date('Y-m-d', strtotime('+7 days')),
                        'directed_to'             => $data['directed_to'] ?? 'Admin Prodi Teknik Informatika',
                        'target_academic_unit_id' => $targetAcademicUnitId,
                        'requester_note'          => $requesterNoteRaw !== '' ? $requesterNoteRaw : null,
                    ]);
                    $newId = (int) $stmt->fetchColumn();
                    $this->db->exec('RELEASE SAVEPOINT pmt_request_code_insert');
                    break;
                } catch (\PDOException $e) {
                    $this->db->exec('ROLLBACK TO SAVEPOINT pmt_request_code_insert');
                    $this->db->exec('RELEASE SAVEPOINT pmt_request_code_insert');
                    if ((string) $e->getCode() === '23505' && $attempt < $maxAttempts) {
                        continue;
                    }
                    throw $e;
                }
            }

            // Notifikasi ke seluruh Staff TU aktif pada unit tujuan (atau induk Jurusan jika prodi belum punya Staff TU aktif)
            $staffUserIds = $this->resolveNotificationStaffUserIds($targetAcademicUnitId, $userId);
            if ($staffUserIds !== []) {
                $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
                $notifStmt = $this->db->prepare($notifSql);
                foreach ($staffUserIds as $staffUserId) {
                    $notifStmt->execute([
                        'uid'   => $staffUserId,
                        'title' => 'Permintaan Surat Baru dari Dosen',
                        'msg'   => "Dosen mengajukan permohonan surat dinas {$title} ({$requestCode})",
                    ]);
                }
            }

            // Audit Log Dosen (mencatat IP & academic_unit_id)
            $auditUnitId = $this->resolveAuditUnitId($targetAcademicUnitId, $userId, null);
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, academic_unit_id) VALUES (:uid, NULL, 'SUBMIT_LECTURER_REQUEST', :desc, :ip, :unit_id)";
            $auditStmt = $this->db->prepare($auditSql);
            $auditStmt->execute([
                'uid'     => $userId,
                'desc'    => "Dosen mengajukan permohonan surat dinas {$requestCode}",
                'ip'      => $this->resolveClientIp(),
                'unit_id' => $auditUnitId,
            ]);

            if ($startedLocalTx && $this->db->inTransaction()) {
                $this->db->commit();
            }

            return [
                'id'           => $newId,
                'request_code' => $requestCode,
            ];
        } catch (\Throwable $e) {
            if ($startedLocalTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menyelesaikan daftar ID user Staff TU aktif pada unit akademik tujuan
     * (melalui keanggotaan staff.academic_unit_id maupun penugasan academic_units.admin_user_id).
     * Jika target_academic_unit_id null/<=0, fallback ke unit homebase dosen pemohon.
     * Jika unit tujuan bertipe 'prodi' dan tidak memiliki Staff TU aktif, fallback ke Jurusan induknya.
     *
     * @return int[]
     */
    public function resolveNotificationStaffUserIds(?int $targetAcademicUnitId, int $requesterUserId): array {
        $unitId = ($targetAcademicUnitId !== null && $targetAcademicUnitId > 0) ? $targetAcademicUnitId : 0;
        if ($unitId <= 0 && $requesterUserId > 0) {
            $homeStmt = $this->db->prepare("SELECT academic_unit_id FROM lecturers WHERE user_id = :uid LIMIT 1");
            $homeStmt->execute(['uid' => $requesterUserId]);
            $unitId = (int) ($homeStmt->fetchColumn() ?: 0);
        }
        if ($unitId <= 0) {
            return [];
        }

        $fetchActiveStaffForUnit = function (int $academicUnitId): array {
            $stmt = $this->db->prepare("
                SELECT DISTINCT u.id
                FROM users u
                WHERE u.is_active = 1
                  AND u.role = 'staff_tu'
                  AND (
                      EXISTS (
                          SELECT 1 FROM staff s
                          WHERE s.user_id = u.id AND s.academic_unit_id = :unit_id_staff
                      )
                      OR EXISTS (
                          SELECT 1 FROM academic_units au
                          WHERE au.id = :unit_id_admin AND au.admin_user_id = u.id
                      )
                  )
                ORDER BY u.id ASC
            ");
            $stmt->execute([
                'unit_id_staff' => $academicUnitId,
                'unit_id_admin' => $academicUnitId,
            ]);
            return array_values(array_unique(array_filter(
                array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)),
                static fn (int $id): bool => $id > 0
            )));
        };

        $staffUserIds = $fetchActiveStaffForUnit($unitId);
        if ($staffUserIds !== []) {
            return $staffUserIds;
        }

        $unitStmt = $this->db->prepare("SELECT type, parent_id FROM academic_units WHERE id = :id LIMIT 1");
        $unitStmt->execute(['id' => $unitId]);
        $unit = $unitStmt->fetch(PDO::FETCH_ASSOC);
        if (
            is_array($unit)
            && strtolower((string) ($unit['type'] ?? '')) === 'prodi'
            && !empty($unit['parent_id'])
        ) {
            $parentId = (int) $unit['parent_id'];
            if ($parentId > 0) {
                return $fetchActiveStaffForUnit($parentId);
            }
        }

        return [];
    }

    /**
     * Membatalkan permohonan dinas dosen (hanya jika berstatus 'baru')
     */
    public function cancelRequest(int $id, int $userId, string $reason = 'Dibatalkan oleh dosen pemohon'): bool {
        $checkStmt = $this->db->prepare("SELECT id, request_code, status, target_academic_unit_id FROM {$this->table} WHERE id = :id AND requester_id = :uid LIMIT 1");
        $checkStmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || ($row['status'] ?? '') !== self::STATUS_BARU) {
            return false;
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            $cleanReason = 'Dibatalkan oleh dosen pemohon';
        }

        $sql = "
            UPDATE {$this->table}
            SET status = :status,
                cancel_reason = :reason,
                updated_at = NOW()
            WHERE id = :id AND requester_id = :uid AND status = :baru
        ";
        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            'status' => self::STATUS_DIBATALKAN,
            'reason' => $cleanReason,
            'id'     => $id,
            'uid'    => $userId,
            'baru'   => self::STATUS_BARU,
        ]);

        if (!$ok || $stmt->rowCount() <= 0) {
            return false;
        }

        $auditUnitId = $this->resolveAuditUnitId(
            !empty($row['target_academic_unit_id']) ? (int) $row['target_academic_unit_id'] : null,
            $userId,
            null
        );
        $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, academic_unit_id) VALUES (:uid, NULL, 'CANCEL_LECTURER_REQUEST', :desc, :ip, :unit_id)";
        $this->db->prepare($auditSql)->execute([
            'uid'     => $userId,
            'desc'    => "Dosen membatalkan tiket permohonan surat " . ($row['request_code'] ?? (string) $id),
            'ip'      => $this->resolveClientIp(),
            'unit_id' => $auditUnitId,
        ]);

        return true;
    }

    /**
     * Menautkan dokumen resmi baru ke Tiket Permintaan Dosen secara atomik dan terkunci (ADR-0007).
     * Menolak penimpaan bila tiket sudah final atau sudah tertaut ke dokumen resmi aktif.
     *
     * @param int[]|null $jurusanUnitIds
     */
    public function linkOfficialDocument(
        int $ticketId,
        int $documentId,
        string $documentTitle,
        string $submissionCode,
        int $staffUserId,
        ?array $jurusanUnitIds = null,
        string $documentStatus = 'in_verification'
    ): bool {
        $isNested = $this->db->inTransaction();
        if (!$isNested) {
            $this->db->beginTransaction();
        }

        try {
            $ticket = $this->lockAuthorizedActiveTicket($ticketId, $jurusanUnitIds);
            if ($ticket === null || self::hasActiveLinkedDocument($ticket)) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $nextTicketStatus = $documentStatus === 'signed' ? 'selesai' : 'diproses';
            $finalSql = self::finalStatusesSql();

            $updStmt = $this->db->prepare("
                UPDATE {$this->table}
                SET related_document_id = :doc_id,
                    status = :next_status,
                    is_sent_without_official = 0,
                    assigned_staff_id = :staff_id,
                    updated_at = NOW()
                WHERE id = :id
                  AND status NOT IN ({$finalSql})
            ");
            $ok = $updStmt->execute([
                'doc_id'      => $documentId,
                'next_status' => $nextTicketStatus,
                'staff_id'    => $staffUserId,
                'id'          => $ticketId,
            ]);

            if (!$ok || $updStmt->rowCount() <= 0) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $this->db->prepare("
                INSERT INTO notifications (user_id, document_id, title, message)
                VALUES (:uid, :doc_id, 'Dokumen Resmi Dibuat', :msg)
            ")->execute([
                'uid'    => (int) $ticket['requester_id'],
                'doc_id' => $documentId,
                'msg'    => "Staff TU telah membuat draf dokumen resmi '{$documentTitle}' ({$submissionCode}) untuk Tiket Permintaan Dosen {$ticket['request_code']}.",
            ]);

            if (!$isNested) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menyelesaikan tiket permohonan dosen dan mengirimkan berkas jadi langsung
     * Rujukan Skenario C.5 (04-screen-queries.sql baris 986-1002)
     *
     * @param int[]|null $jurusanUnitIds Cakupan unit Jurusan induk Staff TU (null = tanpa filter unit)
     */
    public function sendDirectly(int $id, array $data, ?int $staffUserId = null, ?array $jurusanUnitIds = null): bool {
        $isNested = $this->db->inTransaction();
        if (!$isNested) {
            $this->db->beginTransaction();
        }

        try {
            $ticket = $this->lockAuthorizedActiveTicket($id, $jurusanUnitIds);
            if ($ticket === null || self::hasActiveLinkedDocument($ticket)) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $staffId = $staffUserId ?: (int) ($ticket['assigned_staff_id'] ?? 2) ?: 2;
            $requesterId = (int) $ticket['requester_id'];
            $finalSql = self::finalStatusesSql();

            $sql = "
                UPDATE {$this->table}
                SET status = 'selesai',
                    assigned_staff_id = :staff_id,
                    is_sent_without_official = :is_sent_without_official,
                    sent_file_name = :file_name,
                    sent_file_path = :file_path,
                    sent_file_size = :file_size,
                    sent_note = :sent_note,
                    sent_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
                  AND status NOT IN ({$finalSql})
            ";

            $stmt = $this->db->prepare($sql);
            $ok = $stmt->execute([
                'id'                       => $id,
                'staff_id'                 => $staffId,
                'is_sent_without_official' => (int) ($data['is_sent_without_official'] ?? 1),
                'file_name'                => $data['file_name'] ?? 'Surat_Dinas_Final.pdf',
                'file_path'                => $data['file_path'] ?? 'uploads/permintaan_dosen/selesai/Surat_Dinas_Final.pdf',
                'file_size'                => (int) ($data['file_size'] ?? 198000),
                'sent_note'                => $data['sent_note'] ?? null,
            ]);

            if (!$ok || $stmt->rowCount() <= 0) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            // Notifikasi ke Dosen Pemohon
            $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
            $this->db->prepare($notifSql)->execute([
                'uid'   => $requesterId,
                'title' => 'Surat Permintaan Siap',
                'msg'   => "Permintaan surat '{$ticket['title']}' ({$ticket['request_code']}) telah selesai diproses oleh Staff TU.",
            ]);

            // Audit Log Staff TU (mencatat IP & academic_unit_id)
            $auditUnitId = $this->resolveAuditUnitId(
                !empty($ticket['target_academic_unit_id']) ? (int) $ticket['target_academic_unit_id'] : (!empty($ticket['requester_unit_id']) ? (int) $ticket['requester_unit_id'] : null),
                $requesterId,
                $staffId
            );
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, academic_unit_id) VALUES (:uid, NULL, 'FULFILL_LECTURER_REQUEST', :desc, :ip, :unit_id)";
            $this->db->prepare($auditSql)->execute([
                'uid'     => $staffId,
                'desc'    => "Staff TU menyelesaikan tiket {$ticket['request_code']} dan mengirim berkas jadi ke dosen",
                'ip'      => $this->resolveClientIp(),
                'unit_id' => $auditUnitId,
            ]);

            if (!$isNested) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Menolak/mengalihkan tiket permintaan dosen dengan alasan tertentu
     *
     * @param int[]|null $jurusanUnitIds Cakupan unit Jurusan induk Staff TU (null = tanpa filter unit)
     */
    public function rejectRequest(int $id, string $reason, ?int $staffUserId = null, ?array $jurusanUnitIds = null): bool {
        $isNested = $this->db->inTransaction();
        if (!$isNested) {
            $this->db->beginTransaction();
        }

        try {
            $ticket = $this->lockAuthorizedActiveTicket($id, $jurusanUnitIds);
            if ($ticket === null || self::hasActiveLinkedDocument($ticket)) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            $staffId = $staffUserId ?: (int) ($ticket['assigned_staff_id'] ?? 2) ?: 2;
            $requesterId = (int) $ticket['requester_id'];
            $finalSql = self::finalStatusesSql();

            $sql = "
                UPDATE {$this->table}
                SET status = 'ditolak',
                    assigned_staff_id = :staff_id,
                    cancel_reason = :reason,
                    updated_at = NOW()
                WHERE id = :id
                  AND status NOT IN ({$finalSql})
            ";

            $stmt = $this->db->prepare($sql);
            $ok = $stmt->execute([
                'id'       => $id,
                'staff_id' => $staffId,
                'reason'   => $reason,
            ]);

            if (!$ok || $stmt->rowCount() <= 0) {
                if (!$isNested && $this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                return false;
            }

            // Notifikasi ke dosen pemohon
            $notifSql = "INSERT INTO notifications (user_id, document_id, title, message) VALUES (:uid, NULL, :title, :msg)";
            $this->db->prepare($notifSql)->execute([
                'uid'   => $requesterId,
                'title' => 'Tiket Permintaan Dosen Ditolak',
                'msg'   => "Tiket Permintaan Dosen '{$ticket['title']}' ({$ticket['request_code']}) ditolak oleh Staff TU dengan alasan: {$reason}",
            ]);

            // Audit log Staff TU (mencatat IP & academic_unit_id)
            $auditUnitId = $this->resolveAuditUnitId(
                !empty($ticket['target_academic_unit_id']) ? (int) $ticket['target_academic_unit_id'] : (!empty($ticket['requester_unit_id']) ? (int) $ticket['requester_unit_id'] : null),
                $requesterId,
                $staffId
            );
            $auditSql = "INSERT INTO audit_logs (user_id, document_id, action, description, ip_address, academic_unit_id) VALUES (:uid, NULL, 'REJECT_LECTURER_REQUEST', :desc, :ip, :unit_id)";
            $this->db->prepare($auditSql)->execute([
                'uid'     => $staffId,
                'desc'    => "Staff TU menolak tiket {$ticket['request_code']}: {$reason}",
                'ip'      => $this->resolveClientIp(),
                'unit_id' => $auditUnitId,
            ]);

            if (!$isNested) {
                $this->db->commit();
            }

            return true;
        } catch (\Throwable $e) {
            if (!$isNested && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Tambahkan lampiran berkas untuk permintaan dosen
     */
    public function addAttachment(int $requestId, array $fileData): int {
        $lampiranModel = new LampiranPermintaanDosen();
        return $lampiranModel->addAttachment($requestId, $fileData);
    }

    /**
     * Menghapus permintaan surat beserta lampirannya
     */
    public function deleteRequest(int $id): bool {
        $lampiranModel = new LampiranPermintaanDosen();
        $lampiranModel->deleteByRequestId($id);

        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
