<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;
use PDOException;
use Throwable;

class User extends Model {
    public const STAFF_CATEGORY_PRODI = 'Admin Prodi';
    public const STAFF_CATEGORY_JURUSAN = 'Admin Jurusan';
    public const STAFF_CATEGORY_KEUANGAN = 'Admin Keuangan';

    public const STAFF_SERVICE_CATEGORIES = [
        self::STAFF_CATEGORY_PRODI,
        self::STAFF_CATEGORY_JURUSAN,
        self::STAFF_CATEGORY_KEUANGAN,
    ];

    protected string $table = 'users';

    /**
     * Menyelesaikan kategori layanan kanonik Staff TU dari data profil pengguna.
     *
     * @param array<string, mixed>|null $user
     */
    public static function resolveStaffCategory(?array $user): ?string {
        if (!is_array($user) || (($user['role'] ?? '') !== 'staff_tu')) {
            return null;
        }

        $serviceCat = trim((string) ($user['service_category'] ?? $user['staff_service_category'] ?? ''));
        $unitType = strtolower(trim((string) ($user['academic_unit_type'] ?? '')));

        if ($serviceCat !== '' && stripos($serviceCat, 'Keuangan') !== false) {
            return self::STAFF_CATEGORY_KEUANGAN;
        }
        if (($serviceCat !== '' && stripos($serviceCat, 'Prodi') !== false) || $unitType === 'prodi') {
            return self::STAFF_CATEGORY_PRODI;
        }
        if (($serviceCat !== '' && stripos($serviceCat, 'Jurusan') !== false) || $unitType === 'jurusan') {
            return self::STAFF_CATEGORY_JURUSAN;
        }

        return null;
    }

    /**
     * Predikat apakah pengguna adalah Staff TU Keuangan (Admin Keuangan).
     *
     * @param array<string, mixed>|null $user
     */
    public static function isStaffKeuangan(?array $user): bool {
        return self::resolveStaffCategory($user) === self::STAFF_CATEGORY_KEUANGAN;
    }

    /**
     * Predikat apakah pengguna adalah Staff TU Program Studi (Admin Prodi).
     *
     * @param array<string, mixed>|null $user
     */
    public static function isStaffProdi(?array $user): bool {
        return self::resolveStaffCategory($user) === self::STAFF_CATEGORY_PRODI;
    }

    /**
     * Predikat apakah pengguna adalah Staff TU tingkat jurusan (Admin Jurusan maupun Admin Keuangan).
     *
     * @param array<string, mixed>|null $user
     */
    public static function isStaffJurusanLevel(?array $user): bool {
        return in_array(
            self::resolveStaffCategory($user),
            [self::STAFF_CATEGORY_JURUSAN, self::STAFF_CATEGORY_KEUANGAN],
            true
        );
    }

    /**
     * Predikat tunggal apakah Staff TU berwenang mengelola master Jenis Dokumen (khusus Admin Jurusan non-Keuangan).
     *
     * @param array<string, mixed>|null $user
     */
    public static function canManageDocumentTypes(?array $user): bool {
        return self::resolveStaffCategory($user) === self::STAFF_CATEGORY_JURUSAN;
    }

    /**
     * Kueri dasar profil pengguna v2 (ADR 0001 & ADR 0005)
     * Menggabungkan users, students, lecturers, staff, academic_units, dan user_signature_credentials.
     */
    private function getProfileBaseSql(): string {
        return "
            SELECT 
                u.id,
                u.id AS user_id,
                u.email,
                u.password,
                u.role,
                u.is_active,
                u.created_at,
                u.updated_at,
                s.id AS student_id,
                l.id AS lecturer_id,
                st.id AS staff_id,
                adm.id AS admin_id,
                COALESCE(s.name, l.name, st.name, adm.name) AS name,
                COALESCE(s.name, l.name, st.name, adm.name) AS full_name,
                COALESCE(s.nim, l.nip, st.nip, adm.nip) AS nim_nip,
                COALESCE(s.nim, l.nip, st.nip, adm.nip) AS identifier,
                COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
                au.name AS academic_unit_name,
                au.name AS unit_name,
                au.code AS academic_unit_code,
                au.code AS unit_code,
                au.type AS academic_unit_type,
                au.parent_id AS academic_unit_parent_id,
                parent_au.name AS parent_unit_name,
                CASE WHEN LOWER(COALESCE(au.type, '')) = 'prodi' THEN au.name ELSE NULL END AS prodi_name,
                CASE
                    WHEN LOWER(COALESCE(au.type, '')) = 'jurusan' THEN au.name
                    WHEN LOWER(COALESCE(au.type, '')) = 'prodi' THEN parent_au.name
                    ELSE NULL
                END AS jurusan_name,
                COALESCE(s.phone, l.phone, st.phone, adm.phone) AS phone,
                s.class_name,
                s.semester,
                s.entry_year,
                l.nidn,
                l.position,
                l.position AS lecturer_position,
                st.service_category,
                st.service_category AS staff_service_category,
                usc.signature_image,
                usc.pin_hash,
                usc.updated_at AS credential_updated_at,
                (usc.signature_image IS NOT NULL AND usc.signature_image != '') AS has_signature,
                (usc.pin_hash IS NOT NULL AND usc.pin_hash != '') AS has_pin
            FROM {$this->table} u
            LEFT JOIN students s ON u.id = s.user_id AND u.role = 'mahasiswa'
            LEFT JOIN lecturers l ON u.id = l.user_id AND u.role = 'dosen'
            LEFT JOIN staff st ON u.id = st.user_id AND u.role = 'staff_tu'
            LEFT JOIN admins adm ON u.id = adm.user_id AND u.role = 'master_admin'
            LEFT JOIN academic_units au ON au.id = COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id)
            LEFT JOIN academic_units parent_au ON parent_au.id = au.parent_id
            LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
        ";
    }

    /**
     * Override: find() mengembalikan profil gabungan users + entitas terkait v2
     */
    public function find(int|string $id): ?array {
        return $this->findProfile((int) $id);
    }

    /**
     * Profil lengkap pengguna berdasarkan ID akun (users.id)
     */
    public function findProfile(int $userId): ?array {
        $stmt = $this->db->prepare($this->getProfileBaseSql() . " WHERE u.id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cari profil pengguna berdasarkan alamat email (case-insensitive)
     */
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare($this->getProfileBaseSql() . " WHERE LOWER(u.email) = LOWER(:email) LIMIT 1");
        $stmt->execute(['email' => trim($email)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cari profil pengguna berdasarkan NIM, NIP, atau Email
     */
    public function findByNimOrNip(string $identifier): ?array {
        $clean = trim($identifier);
        $stmt = $this->db->prepare(
            $this->getProfileBaseSql() . " WHERE LOWER(u.email) = LOWER(:id1) OR s.nim = :id2 OR l.nip = :id3 OR st.nip = :id4 OR adm.nip = :id5 LIMIT 1"
        );
        $stmt->execute([
            'id1' => $clean,
            'id2' => $clean,
            'id3' => $clean,
            'id4' => $clean,
            'id5' => $clean,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Alias backward-compatibility untuk findByNimOrNip
     */
    public function findByNimOrEmail(string $identifier): ?array {
        return $this->findByNimOrNip($identifier);
    }

    /**
     * Alias backward-compatibility untuk findByNim
     */
    public function findByNim(string $nim): ?array {
        return $this->findByNimOrNip($nim);
    }

    /**
     * Registrasi mahasiswa baru pada skema v2 dalam transaksi atomik.
     */
    public function registerStudent(array $data): int|string {
        $startedTx = !$this->db->inTransaction();
        if ($startedTx) {
            $this->db->beginTransaction();
        }

        try {
            $normalizedEmail = strtolower(trim((string) ($data['email'] ?? '')));
            $userId = $this->create([
                'email'     => $normalizedEmail,
                'password'  => password_hash((string) $data['password'], PASSWORD_BCRYPT),
                'role'      => 'mahasiswa',
                'is_active' => 1,
            ]);

            $stmt = $this->db->prepare("
                INSERT INTO students (user_id, nim, name, academic_unit_id, semester, class_name, phone)
                VALUES (:user_id, :nim, :name, :unit_id, :semester, :class_name, :phone)
            ");
            $stmt->execute([
                'user_id'    => (int) $userId,
                'nim'        => trim((string) $data['nim']),
                'name'       => trim((string) $data['name']),
                'unit_id'    => (int) $data['academic_unit_id'],
                'semester'   => (int) ($data['semester'] ?? 1),
                'class_name' => $data['class_name'] ?? '1A',
                'phone'      => !empty($data['phone']) ? trim((string) $data['phone']) : null,
            ]);

            if ($startedTx && $this->db->inTransaction()) {
                $this->db->commit();
            }

            return $userId;
        } catch (Throwable $e) {
            if ($startedTx && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Update PIN keamanan pada user_signature_credentials (ADR 0005)
     */
    public function updatePin(int $userId, string $pin): bool {
        return (new UserSignatureCredential())->updatePin($userId, $pin);
    }

    /**
     * Mengosongkan PIN keamanan pengguna (pin_hash = NULL) tanpa menghapus spesimen tanda tangan.
     */
    public function resetSignaturePin(int $userId): bool {
        return (new UserSignatureCredential())->resetPin($userId);
    }

    /**
     * Verifikasi PIN keamanan terhadap hash pada user_signature_credentials
     */
    public function verifyPin(int $userId, string $pin): bool {
        return (new UserSignatureCredential())->verifyPin($userId, $pin);
    }

    /**
     * Update spesimen tanda tangan visual pada user_signature_credentials (ADR 0005)
     */
    public function updateSignature(int $userId, string $signaturePath): bool {
        return (new UserSignatureCredential())->updateSignature($userId, $signaturePath);
    }

    /**
     * Hapus spesimen tanda tangan visual pada user_signature_credentials
     */
    public function deleteSignature(int $userId): bool {
        return (new UserSignatureCredential())->deleteSignature($userId);
    }

    /**
     * Mengambil daftar seluruh mahasiswa aktif beserta prodi
     */
    public function getStudents(?int $unitId = null): array {
        $sql = "
            SELECT s.id, s.user_id, s.name, s.nim AS nim_nip, s.nim AS identifier, u.email, s.semester, s.class_name, au.name AS unit_name, au.code AS unit_code
            FROM students s
            JOIN users u ON s.user_id = u.id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.is_active = 1
        ";
        if ($unitId !== null) {
            $sql .= " AND (s.academic_unit_id = :unit_id OR au.parent_id = :parent_unit_id)";
            $stmt = $this->db->prepare($sql . " ORDER BY s.name ASC");
            $stmt->execute([
                'unit_id'        => $unitId,
                'parent_unit_id' => $unitId,
            ]);
        } else {
            $stmt = $this->db->query($sql . " ORDER BY s.name ASC");
        }
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar mahasiswa dengan filter jurusan, prodi, status, semester, dan pencarian
     */
    public function getMahasiswaList(?int $jurusanId = null, ?int $prodiId = null, ?string $status = null, ?string $search = null, ?int $semester = null, ?string $className = null): array {
        $sql = "
            SELECT u.id, u.email, u.role, u.is_active, u.created_at,
                   s.id AS student_id,
                   s.name,
                   s.nim AS nim_nip,
                   s.phone,
                   s.semester,
                   s.class_name,
                   s.entry_year,
                   s.academic_unit_id,
                   au.name AS prodi_name,
                   au.code AS prodi_code,
                   au.degree_level,
                   j.id AS jurusan_id,
                   j.name AS jurusan_name,
                   j.code AS jurusan_code,
                   (usc.pin_hash IS NOT NULL AND usc.pin_hash != '') AS has_pin
            FROM users u
            JOIN students s ON u.id = s.user_id
            LEFT JOIN academic_units au ON s.academic_unit_id = au.id
            LEFT JOIN academic_units j ON au.parent_id = j.id
            LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
            WHERE u.role = 'mahasiswa'
        ";
        $params = [];

        if ($prodiId !== null && $prodiId > 0) {
            $sql .= " AND s.academic_unit_id = :prodi_id";
            $params['prodi_id'] = $prodiId;
        } elseif ($jurusanId !== null && $jurusanId > 0) {
            $sql .= " AND (au.parent_id = :jurusan_id OR s.academic_unit_id = :jurusan_id_direct)";
            $params['jurusan_id'] = $jurusanId;
            $params['jurusan_id_direct'] = $jurusanId;
        }

        if ($status !== null && $status !== '' && $status !== 'semua') {
            $sql .= " AND u.is_active = :status";
            $params['status'] = ($status === 'aktif' || $status === '1') ? 1 : 0;
        }

        if ($semester !== null && $semester > 0) {
            $sql .= " AND s.semester = :semester";
            $params['semester'] = $semester;
        }

        if ($className !== null && $className !== '') {
            $sql .= " AND s.class_name = :class_name";
            $params['class_name'] = $className;
        }

        if (!empty($search)) {
            $sql .= " AND (s.name ILIKE :s1 OR s.nim ILIKE :s2 OR u.email ILIKE :s3 OR s.class_name ILIKE :s4)";
            $params['s1'] = "%{$search}%";
            $params['s2'] = "%{$search}%";
            $params['s3'] = "%{$search}%";
            $params['s4'] = "%{$search}%";
        }

        $sql .= " ORDER BY s.name ASC, u.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil daftar pejabat / verifikator & penandatangan (seluruhnya role: dosen per ADR 0001)
     */
    public function getSignersAndVerifiers(): array {
        $sql = "
            SELECT l.id, l.user_id, l.name, u.role, l.nip AS nim_nip, l.nip AS identifier, l.position, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            WHERE u.role = 'dosen' AND u.is_active = 1
            ORDER BY l.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil seluruh daftar pengguna lengkap dengan afiliasi & status untuk Master Admin
     */
    public function getAllUsersWithProfiles(?string $category = null, ?int $unitId = null, ?string $status = null, ?string $search = null, ?string $serviceCategory = null): array {
        $sql = "
            SELECT u.id, u.email, u.role, u.is_active, u.created_at,
                   COALESCE(s.name, l.name, st.name, adm.name, 'Tanpa Nama') AS name,
                   COALESCE(s.nim, l.nip, st.nip, adm.nip, '-') AS nim_nip,
                   COALESCE(s.phone, l.phone, st.phone, adm.phone) AS phone,
                   COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   l.nidn,
                   st.service_category,
                   l.position,
                   l.id AS lecturer_id,
                   st.id AS staff_id,
                   pos_cur.name AS structural_position_name,
                   pos_cur.academic_unit_id AS structural_position_unit_id,
                   pos_unit.name AS structural_position_unit_name,
                   (
                       SELECT STRING_AGG(au2.name, E'\n' ORDER BY la.is_primary DESC, au2.name ASC)
                       FROM lecturer_affiliations la
                       JOIN academic_units au2 ON la.academic_unit_id = au2.id
                       WHERE la.lecturer_id = l.id
                         AND au2.is_active = 1
                         AND au2.type = 'jurusan'
                   ) AS lecturer_affiliations_text,
                   (
                       SELECT STRING_AGG(au2.id::text, ',' ORDER BY la.is_primary DESC, au2.id ASC)
                       FROM lecturer_affiliations la
                       JOIN academic_units au2 ON la.academic_unit_id = au2.id
                       WHERE la.lecturer_id = l.id
                         AND au2.is_active = 1
                         AND au2.type = 'jurusan'
                   ) AS lecturer_affiliation_ids,
                   au.type AS academic_unit_type,
                   au.parent_id AS parent_unit_id,
                   parent_unit.name AS parent_unit_name,
                   (usc.pin_hash IS NOT NULL AND usc.pin_hash != '') AS has_pin
            FROM users u
            LEFT JOIN user_signature_credentials usc ON u.id = usc.user_id
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN LATERAL (
                SELECT p.name, p.academic_unit_id
                FROM positions p
                WHERE p.lecturer_id = l.id
                  AND p.status IN ('definitif', 'plt')
                ORDER BY p.id ASC
                LIMIT 1
            ) pos_cur ON TRUE
            LEFT JOIN academic_units pos_unit ON pos_unit.id = pos_cur.academic_unit_id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN academic_units au ON COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = au.id
            LEFT JOIN academic_units parent_unit ON parent_unit.id = au.parent_id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($category) && $category !== 'semua') {
            if ($category === 'mahasiswa') {
                $sql .= " AND u.role = 'mahasiswa'";
            } elseif ($category === 'dosen') {
                $sql .= " AND u.role = 'dosen'";
            } elseif ($category === 'staff_tu') {
                $sql .= " AND u.role = 'staff_tu'";
            } elseif ($category === 'admin_prodi') {
                $sql .= " AND u.role = 'staff_tu' AND (st.service_category ILIKE '%Prodi%' OR au.type = 'prodi')";
            } elseif ($category === 'admin_jurusan') {
                $sql .= " AND u.role = 'staff_tu' AND (st.service_category ILIKE '%Jurusan%' OR (au.type = 'jurusan' AND (st.service_category IS NULL OR st.service_category = '' OR st.service_category NOT ILIKE '%Keuangan%')))";
            } elseif ($category === 'admin_keuangan') {
                $sql .= " AND u.role = 'staff_tu' AND st.service_category ILIKE '%Keuangan%'";
            } elseif ($category === 'master_admin') {
                $sql .= " AND u.role = 'master_admin'";
            }
        }

        if ($serviceCategory !== null && $serviceCategory !== '' && $serviceCategory !== 'semua') {
            $sql .= " AND st.service_category = :service_category";
            $params['service_category'] = $serviceCategory;
        }

        if ($unitId !== null && $unitId > 0) {
            if ($category === 'dosen') {
                $sql .= " AND (
                    l.academic_unit_id = :unit_id
                    OR au.parent_id = :parent_id
                    OR EXISTS (
                        SELECT 1
                        FROM lecturer_affiliations la
                        JOIN academic_units affiliated_unit ON affiliated_unit.id = la.academic_unit_id
                        WHERE la.lecturer_id = l.id
                          AND affiliated_unit.is_active = 1
                          AND (la.academic_unit_id = :affiliation_unit_id OR affiliated_unit.parent_id = :affiliation_parent_id)
                    )
                )";
                $params['unit_id'] = $unitId;
                $params['parent_id'] = $unitId;
                $params['affiliation_unit_id'] = $unitId;
                $params['affiliation_parent_id'] = $unitId;
            } else {
                $sql .= " AND (COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = :unit_id OR au.parent_id = :parent_id)";
                $params['unit_id'] = $unitId;
                $params['parent_id'] = $unitId;
            }
        }

        if ($status !== null && $status !== '' && $status !== 'semua') {
            $sql .= " AND u.is_active = :status";
            $params['status'] = ($status === 'aktif' || $status === '1') ? 1 : 0;
        }

        if (!empty($search)) {
            $sql .= " AND (s.name ILIKE :s1 OR l.name ILIKE :s2 OR st.name ILIKE :s3 OR adm.name ILIKE :s4 OR u.email ILIKE :s5 OR s.nim ILIKE :s6 OR l.nip ILIKE :s7 OR st.nip ILIKE :s8 OR adm.nip ILIKE :s9 OR l.nidn ILIKE :s10)";
            for ($i = 1; $i <= 10; $i++) {
                $params["s$i"] = "%$search%";
            }
        }

        if ($category === 'dosen') {
            $posExpr = "COALESCE(NULLIF(TRIM(pos_cur.name), ''), l.position)";
            $kajurCond = Position::buildStructuralRoleSqlCondition('kajur', $posExpr);
            $sekjurCond = Position::buildStructuralRoleSqlCondition('sekjur', $posExpr);
            $kaprodiCond = Position::buildStructuralRoleSqlCondition('kaprodi', $posExpr);
            $sql .= " ORDER BY
                CASE
                    WHEN {$kajurCond} THEN 0
                    WHEN {$sekjurCond} THEN 1
                    WHEN {$kaprodiCond} THEN 2
                    ELSE 3
                END,
                parent_unit.name ASC, au.name ASC, l.name ASC";
        } else {
            $sql .= " ORDER BY u.id DESC";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil daftar staf yang dapat ditugaskan sebagai Admin Prodi
     */
    public function getAdminProdiOptions(): array {
        $sql = "
            SELECT u.id, u.email,
                   COALESCE(st.name, adm.name, u.email) AS name,
                   COALESCE(st.nip, adm.nip, '-') AS nim_nip,
                   st.service_category,
                   au.name AS unit_name
            FROM users u
            JOIN staff st ON u.id = st.user_id
            LEFT JOIN academic_units au ON st.academic_unit_id = au.id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE u.is_active = 1
              AND u.role = 'staff_tu'
              AND (
                  st.service_category LIKE '%Prodi%'
                  OR st.service_category IS NULL
                  OR st.service_category = ''
                  OR au.type = 'prodi'
                  OR st.service_category = 'Admin Prodi'
              )
            ORDER BY name ASC
        ";
        $stmt = $this->db->query($sql);
        $results = $stmt->fetchAll() ?: [];
        if (empty($results)) {
            $stmt = $this->db->query("
                SELECT u.id, u.email,
                       COALESCE(st.name, u.email) AS name,
                       COALESCE(st.nip, '-') AS nim_nip,
                       st.service_category,
                       au.name AS unit_name
                FROM users u
                JOIN staff st ON u.id = st.user_id
                LEFT JOIN academic_units au ON st.academic_unit_id = au.id
                WHERE u.is_active = 1 AND u.role = 'staff_tu'
                ORDER BY name ASC
            ");
            $results = $stmt->fetchAll() ?: [];
        }
        return $results;
    }

    /**
     * Tambah akun pengguna baru beserta profil terkait sesuai peran
     */
    public function createUserWithProfile(array $data): int {
        $role = (string) ($data['role'] ?? '');
        $data = $this->normalizeProfileInput($data);
        if ($role === 'dosen' && !array_key_exists('position', $data)) {
            $data['position'] = 'Dosen Pengajar';
        } elseif ($role === 'dosen' && ($data['position'] ?? '') === 'Kajur') {
            $data['position'] = 'Ketua Jurusan';
        }
        if ($role === 'staff_tu' && !array_key_exists('service_category', $data)) {
            $data['service_category'] = 'Admin Prodi';
        }
        if ($role === 'mahasiswa') {
            $data['semester'] = $data['semester'] ?? 1;
            $data['class_name'] = $data['class_name'] ?? $this->defaultStudentClassName(
                (int) ($data['academic_unit_id'] ?? 0),
                (int) $data['semester']
            );
        }
        $this->validateProfileInput($data, $role, true);

        return $this->inTransaction(function () use ($data, $role): int {
            $resolvedPositionMeta = null;
            if ($role === 'staff_tu') {
                $this->assertStaffAssignmentAvailable($data);
            } elseif ($role === 'dosen') {
                $affiliationUnitIds = $this->normalizeLecturerAffiliationUnitIds(
                    $data['affiliation_unit_ids'] ?? [],
                    (int) $data['academic_unit_id']
                );
                $this->assertActiveLecturerAffiliationUnits($affiliationUnitIds, (int) $data['academic_unit_id']);
                $resolvedPositionMeta = $this->assertLecturerPositionAvailable($data);
            }
            $this->assertUniqueProfileValues($data, $role);

            $plainPassword = (string) ($data['password'] ?? '');
            if ($plainPassword === '') {
                $plainPassword = 'password123';
            }
            $stmt = $this->db->prepare("
                INSERT INTO users (email, password, role, is_active)
                VALUES (:email, :password, :role, :is_active)
                RETURNING id
            ");
            $stmt->execute([
                'email' => $data['email'],
                'password' => password_hash($plainPassword, PASSWORD_BCRYPT),
                'role' => $role,
                'is_active' => isset($data['is_active']) ? (int) $data['is_active'] : 1,
            ]);
            $userId = (int) $stmt->fetchColumn();

            $name = $data['name'];
            $identifier = $data['nim_nip'];
            $unitId = isset($data['academic_unit_id']) ? (int) $data['academic_unit_id'] : null;
            $phone = $data['phone'] ?? null;

            if ($role === 'mahasiswa') {
                $stmt = $this->db->prepare("
                    INSERT INTO students (user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone)
                    VALUES (:uid, :identifier, :name, :unit, :semester, :class_name, :entry_year, :phone)
                ");
                $stmt->execute([
                    'uid' => $userId,
                    'identifier' => $identifier,
                    'name' => $name,
                    'unit' => $unitId,
                    'semester' => (int) ($data['semester'] ?? 1),
                    'class_name' => $data['class_name'] ?? '1A',
                    'entry_year' => $data['entry_year'] ?? null,
                    'phone' => $phone,
                ]);
            } elseif ($role === 'dosen') {
                $stmt = $this->db->prepare("
                    INSERT INTO lecturers (user_id, nip, nidn, name, academic_unit_id, position, phone)
                    VALUES (:uid, :identifier, :nidn, :name, :unit, :position, :phone)
                    RETURNING id
                ");
                $stmt->execute([
                    'uid' => $userId,
                    'identifier' => $identifier,
                    'nidn' => $data['nidn'] ?? null,
                    'name' => $name,
                    'unit' => $unitId,
                    'position' => $data['position'] ?? 'Dosen Pengajar',
                    'phone' => $phone,
                ]);
                $lecturerId = (int) $stmt->fetchColumn();
                $this->syncLecturerAffiliations(
                    $lecturerId,
                    $affiliationUnitIds,
                    (int) $unitId
                );
                $this->syncLecturerStructuralPosition($lecturerId, $resolvedPositionMeta);
            } elseif ($role === 'staff_tu') {
                $effectiveCategory = (string) ($data['service_category'] ?? self::STAFF_CATEGORY_PRODI);
                $stmt = $this->db->prepare("
                    INSERT INTO staff (user_id, nip, name, academic_unit_id, service_category, phone)
                    VALUES (:uid, :identifier, :name, :unit, :category, :phone)
                ");
                $stmt->execute([
                    'uid' => $userId,
                    'identifier' => $identifier,
                    'name' => $name,
                    'unit' => $unitId,
                    'category' => $effectiveCategory,
                    'phone' => $phone,
                ]);
                $this->syncStaffUnitAdmin($userId, $effectiveCategory, $unitId);
            } else {
                $stmt = $this->db->prepare("
                    INSERT INTO admins (user_id, nip, name, phone)
                    VALUES (:uid, :identifier, :name, :phone)
                ");
                $stmt->execute([
                    'uid' => $userId,
                    'identifier' => $identifier,
                    'name' => $name,
                    'phone' => $phone,
                ]);
            }

            return $userId;
        });
    }

    private function assertStaffAssignmentAvailable(array $data, ?int $exceptUserId = null): void {
        $category = (string) ($data['service_category'] ?? '');
        if (!in_array($category, self::STAFF_SERVICE_CATEGORIES, true)) {
            return;
        }

        $unitId = (int) ($data['academic_unit_id'] ?? 0);
        $expectedType = $category === self::STAFF_CATEGORY_PRODI ? 'prodi' : 'jurusan';
        $stmt = $this->db->prepare("
            SELECT type, admin_user_id
            FROM academic_units
            WHERE id = :unit_id AND is_active = 1
            FOR UPDATE
        ");
        $stmt->execute(['unit_id' => $unitId]);
        $unit = $stmt->fetch();
        if (!$unit || $unit['type'] !== $expectedType) {
            throw new UserProfileValidationException([
                'academic_unit_id' => $category === self::STAFF_CATEGORY_PRODI
                    ? 'Pilih Program Studi aktif yang tersedia.'
                    : 'Pilih Jurusan aktif yang tersedia.',
            ]);
        }

        if ($category !== self::STAFF_CATEGORY_KEUANGAN
            && $unit['admin_user_id'] !== null
            && (int) $unit['admin_user_id'] !== $exceptUserId) {
            throw new UserProfileValidationException([
                'academic_unit_id' => 'Unit kerja tersebut sudah memiliki admin.',
            ]);
        }

        $categoryCondition = $category === self::STAFF_CATEGORY_PRODI
            ? "(service_category = :category OR service_category IS NULL OR service_category = '')"
            : 'service_category = :category';
        $exceptUserSql = '';
        $params = ['unit_id' => $unitId, 'category' => $category];
        if ($exceptUserId !== null) {
            $exceptUserSql = ' AND user_id <> :except_user_id';
            $params['except_user_id'] = $exceptUserId;
        }
        $stmt = $this->db->prepare("
            SELECT id
            FROM staff
            WHERE academic_unit_id = :unit_id AND {$categoryCondition}{$exceptUserSql}
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute($params);
        if ($stmt->fetchColumn() !== false) {
            throw new UserProfileValidationException([
                'academic_unit_id' => 'Unit kerja tersebut sudah memiliki admin untuk kategori ini.',
            ]);
        }
    }

    /**
     * Menjaga sinkronisasi kolom academic_units.admin_user_id saat Staff TU dibuat,
     * diubah unitnya, atau diganti kategori layanannya (Admin Keuangan tidak mengisi admin_user_id).
     */
    private function syncStaffUnitAdmin(int $userId, string $serviceCategory, ?int $unitId): void {
        if ($userId <= 0) {
            return;
        }

        $clearStmt = $this->db->prepare('UPDATE academic_units SET admin_user_id = NULL WHERE admin_user_id = :uid');
        $clearStmt->execute(['uid' => $userId]);

        if ($unitId !== null && $unitId > 0
            && in_array($serviceCategory, [self::STAFF_CATEGORY_PRODI, self::STAFF_CATEGORY_JURUSAN], true)) {
            $assignStmt = $this->db->prepare('UPDATE academic_units SET admin_user_id = :uid WHERE id = :unit_id');
            $assignStmt->execute([
                'uid'     => $userId,
                'unit_id' => $unitId,
            ]);
        }
    }

    /**
     * Parsing peran jabatan struktural dosen dari teks jabatan.
     * Mengembalikan 'kajur' | 'sekjur' | 'kaprodi' | null.
     */
    private function parseCanonicalLecturerRole(string $position): ?string {
        return Position::parseCanonicalStructuralRole($position);
    }

    /**
     * Validasi ketersediaan slot jabatan struktural pada tabel positions (ADR 0017).
     * Homebase dosen wajib Jurusan; Kaprodi menautkan position_prodi_id (Prodi anak Jurusan homebase).
     *
     * @return array{role: string|null, position_name: string|null, unit_id: int|null}
     */
    private function assertLecturerPositionAvailable(array $data, ?int $exceptLecturerId = null): array {
        $position = (string) ($data['position'] ?? '');
        $canonicalRole = $this->parseCanonicalLecturerRole($position);
        if ($canonicalRole === null) {
            return ['role' => null, 'position_name' => null, 'unit_id' => null];
        }

        $homebaseJurusanId = (int) ($data['academic_unit_id'] ?? 0);
        if ($canonicalRole === 'kaprodi') {
            $prodiId = filter_var($data['position_prodi_id'] ?? null, FILTER_VALIDATE_INT);
            $prodiId = ($prodiId !== false && $prodiId !== null) ? (int) $prodiId : 0;

            if ($prodiId <= 0 && $exceptLecturerId !== null && !array_key_exists('position_prodi_id', $data)) {
                $kaprodiMatchSql = Position::buildStructuralRoleSqlCondition('kaprodi', 'p.name');
                $existingPosStmt = $this->db->prepare("
                    SELECT p.academic_unit_id
                    FROM positions p
                    JOIN academic_units au ON au.id = p.academic_unit_id
                    WHERE p.lecturer_id = :lid
                      AND p.status IN ('definitif', 'plt')
                      AND au.type = 'prodi'
                      AND {$kaprodiMatchSql}
                    LIMIT 1
                ");
                $existingPosStmt->execute(['lid' => $exceptLecturerId]);
                $existingProdi = $existingPosStmt->fetchColumn();
                if ($existingProdi !== false) {
                    $prodiId = (int) $existingProdi;
                }
            }

            if ($prodiId <= 0) {
                throw new UserProfileValidationException([
                    'position_prodi_id' => 'Program Studi yang dipimpin wajib dipilih untuk jabatan Kaprodi.',
                ]);
            }

            $prodiStmt = $this->db->prepare("
                SELECT id, type, parent_id
                FROM academic_units
                WHERE id = :prodi_id AND is_active = 1
                FOR UPDATE
            ");
            $prodiStmt->execute(['prodi_id' => $prodiId]);
            $prodi = $prodiStmt->fetch();
            if (!$prodi || ($prodi['type'] ?? '') !== 'prodi' || (int) ($prodi['parent_id'] ?? 0) !== $homebaseJurusanId) {
                throw new UserProfileValidationException([
                    'position_prodi_id' => 'Program Studi untuk Kaprodi harus berupa Prodi aktif di bawah Jurusan homebase dosen.',
                ]);
            }

            $targetUnitId = $prodiId;
            $positionName = 'Kaprodi';
            $matchSql = Position::buildStructuralRoleSqlCondition('kaprodi', 'name');
            $errorField = 'position_prodi_id';
            $errorMsg = 'Program Studi tersebut sudah memiliki Kaprodi.';
        } elseif ($canonicalRole === 'kajur') {
            $targetUnitId = $homebaseJurusanId;
            $positionName = 'Kajur';
            $matchSql = Position::buildStructuralRoleSqlCondition('kajur', 'name');
            $errorField = 'position';
            $errorMsg = 'Jurusan tersebut sudah memiliki Ketua Jurusan.';
        } else {
            $targetUnitId = $homebaseJurusanId;
            $positionName = 'Sekretaris Jurusan';
            $matchSql = Position::buildStructuralRoleSqlCondition('sekjur', 'name');
            $errorField = 'position';
            $errorMsg = 'Jurusan tersebut sudah memiliki Sekretaris Jurusan.';
        }

        $params = ['unit_id' => $targetUnitId];
        $exceptSql = '';
        if ($exceptLecturerId !== null) {
            $exceptSql = ' AND lecturer_id <> :except_lecturer_id';
            $params['except_lecturer_id'] = $exceptLecturerId;
        }

        $occStmt = $this->db->prepare("
            SELECT id
            FROM positions
            WHERE academic_unit_id = :unit_id
              AND lecturer_id IS NOT NULL
              AND status IN ('definitif', 'plt')
              AND {$matchSql}{$exceptSql}
            LIMIT 1
            FOR UPDATE
        ");
        $occStmt->execute($params);
        if ($occStmt->fetchColumn() !== false) {
            throw new UserProfileValidationException([$errorField => $errorMsg]);
        }

        return [
            'role'          => $canonicalRole,
            'position_name' => $positionName,
            'unit_id'       => $targetUnitId,
        ];
    }

    /**
     * Sinkronisasi penugasan jabatan struktural dosen pada tabel positions melalui
     * prosedur PL/pgSQL sp_update_position_with_history agar position_history tercatat
     * dan langkah persetujuan aktif ikut berpindah/dikosongkan secara atomik (ADR 0017).
     *
     * @param array{role: string|null, position_name: string|null, unit_id: int|null}|null $positionMeta
     */
    private function syncLecturerStructuralPosition(int $lecturerId, ?array $positionMeta, ?int $changedBy = null): void {
        if ($lecturerId <= 0) {
            return;
        }

        if ($changedBy === null && class_exists(\App\Helpers\Session::class)) {
            $sessionUid = (int) \App\Helpers\Session::get('user_id');
            $changedBy = $sessionUid > 0 ? $sessionUid : null;
        }

        $callSuccession = function (
            int $positionId,
            string $name,
            int $unitId,
            ?int $newLecturerId,
            string $status,
            ?string $startDate,
            ?string $endDate,
            string $notes
        ) use ($changedBy): void {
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
                'name'             => $name,
                'academic_unit_id' => $unitId,
                'lecturer_id'      => $newLecturerId,
                'status'           => $status,
                'start_date'       => $startDate,
                'end_date'         => $endDate,
                'notes'            => $notes,
                'changed_by'       => $changedBy,
            ]);
        };

        $role = $positionMeta['role'] ?? null;
        $positionName = $positionMeta['position_name'] ?? null;
        $targetUnitId = $positionMeta['unit_id'] ?? null;

        // Kosongkan posisi struktural lama milik dosen ini yang tidak lagi sesuai melalui sp_update_position_with_history
        if ($role === null || $targetUnitId === null || $positionName === null) {
            $heldStmt = $this->db->prepare("
                SELECT id, name, academic_unit_id, start_date
                FROM positions
                WHERE lecturer_id = :lid
                ORDER BY id ASC
                FOR UPDATE
            ");
            $heldStmt->execute(['lid' => $lecturerId]);
            foreach ($heldStmt->fetchAll() ?: [] as $heldPos) {
                $callSuccession(
                    (int) $heldPos['id'],
                    (string) $heldPos['name'],
                    (int) $heldPos['academic_unit_id'],
                    null,
                    'kosong',
                    $heldPos['start_date'] ?: null,
                    date('Y-m-d'),
                    'Pengosongan jabatan struktural melalui Edit Dosen oleh Master Admin.'
                );
            }
            return;
        }

        $matchSql = Position::buildStructuralRoleSqlCondition($role, 'name');

        $otherHeldStmt = $this->db->prepare("
            SELECT id, name, academic_unit_id, start_date
            FROM positions
            WHERE lecturer_id = :lid
              AND NOT (academic_unit_id = :unit_id AND {$matchSql})
            ORDER BY id ASC
            FOR UPDATE
        ");
        $otherHeldStmt->execute([
            'lid'     => $lecturerId,
            'unit_id' => $targetUnitId,
        ]);
        foreach ($otherHeldStmt->fetchAll() ?: [] as $otherPos) {
            $callSuccession(
                (int) $otherPos['id'],
                (string) $otherPos['name'],
                (int) $otherPos['academic_unit_id'],
                null,
                'kosong',
                $otherPos['start_date'] ?: null,
                date('Y-m-d'),
                'Peralihan jabatan struktural melalui Edit Dosen oleh Master Admin.'
            );
        }

        // Cek apakah baris posisi target sudah ada
        $findStmt = $this->db->prepare("
            SELECT id, name, academic_unit_id, lecturer_id, status, start_date, end_date
            FROM positions
            WHERE academic_unit_id = :unit_id
              AND {$matchSql}
            ORDER BY id ASC
            LIMIT 1
            FOR UPDATE
        ");
        $findStmt->execute(['unit_id' => $targetUnitId]);
        $existingPos = $findStmt->fetch();

        if ($existingPos) {
            $sameLecturer = (int) ($existingPos['lecturer_id'] ?? 0) === $lecturerId;
            $alreadyAssigned = $sameLecturer && (string) ($existingPos['status'] ?? '') === 'definitif';
            if (!$alreadyAssigned) {
                $callSuccession(
                    (int) $existingPos['id'],
                    (string) $existingPos['name'],
                    (int) $existingPos['academic_unit_id'],
                    $lecturerId,
                    'definitif',
                    $sameLecturer ? ($existingPos['start_date'] ?: date('Y-m-d')) : date('Y-m-d'),
                    null,
                    'Penugasan/suksesi jabatan struktural melalui Edit Dosen oleh Master Admin.'
                );
            }
        } else {
            $insStmt = $this->db->prepare("
                INSERT INTO positions (name, academic_unit_id, lecturer_id, status, start_date)
                VALUES (:name, :unit_id, NULL, 'kosong', CURRENT_DATE)
                RETURNING id
            ");
            $insStmt->execute([
                'name'    => $positionName,
                'unit_id' => $targetUnitId,
            ]);
            $newPosId = (int) $insStmt->fetchColumn();
            $callSuccession(
                $newPosId,
                $positionName,
                (int) $targetUnitId,
                $lecturerId,
                'definitif',
                date('Y-m-d'),
                null,
                'Pengangkatan jabatan struktural baru melalui Master Admin.'
            );
        }
    }

    /**
     * Perbarui akun dan seluruh atribut yang dapat diedit pada profil perannya.
     */
    public function updateUserWithProfile(int $userId, array $data): bool {
        $data = $this->normalizeProfileInput($data);

        return $this->inTransaction(function () use ($userId, $data): bool {
            $stmt = $this->db->prepare('SELECT role FROM users WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $userId]);
            $role = $stmt->fetchColumn();
            if (!is_string($role) || !in_array($role, ['mahasiswa', 'dosen', 'staff_tu', 'master_admin'], true)) {
                return false;
            }

            $table = $this->profileTableForRole($role);
            $profileColumns = match ($role) {
                'mahasiswa' => 'id, academic_unit_id, semester, class_name',
                'dosen' => 'id, academic_unit_id, position',
                'staff_tu' => 'id, academic_unit_id, service_category',
                default => 'id',
            };
            $profileStmt = $this->db->prepare("SELECT {$profileColumns} FROM {$table} WHERE user_id = :uid LIMIT 1 FOR UPDATE");
            $profileStmt->execute(['uid' => $userId]);
            $profile = $profileStmt->fetch();
            if (!$profile) {
                return false;
            }
            $profileId = (int) $profile['id'];
            $validationData = $data;
            if ($role === 'mahasiswa'
                && (array_key_exists('academic_unit_id', $data)
                    || array_key_exists('semester', $data)
                    || array_key_exists('class_name', $data))) {
                $validationData = array_merge([
                    'academic_unit_id' => $profile['academic_unit_id'],
                    'semester' => $profile['semester'],
                    'class_name' => $profile['class_name'],
                ], $data);
            }
            $this->validateProfileInput($validationData, $role, false);

            $this->assertUniqueProfileValues($data, $role, $userId);
            $syncLecturerAffiliations = false;
            $lecturerAffiliationUnitIds = [];
            $primaryLecturerUnitId = (int) ($profile['academic_unit_id'] ?? 0);
            $syncLecturerPosition = false;
            $resolvedPositionMeta = null;
            if ($role === 'dosen') {
                $syncLecturerAffiliations = array_key_exists('academic_unit_id', $data)
                    || array_key_exists('affiliation_unit_ids', $data)
                    || !empty($data['affiliation_unit_ids_present']);
                $primaryLecturerUnitId = (int) ($data['academic_unit_id'] ?? $profile['academic_unit_id']);
                if ($syncLecturerAffiliations) {
                    $affiliationInput = array_key_exists('affiliation_unit_ids', $data)
                        ? $data['affiliation_unit_ids']
                        : (!empty($data['affiliation_unit_ids_present']) ? [] : $this->getLecturerAffiliationUnitIds($profileId));
                    $lecturerAffiliationUnitIds = $this->normalizeLecturerAffiliationUnitIds(
                        $affiliationInput,
                        $primaryLecturerUnitId
                    );
                    $this->assertActiveLecturerAffiliationUnits($lecturerAffiliationUnitIds, $primaryLecturerUnitId);
                }
                $syncLecturerPosition = array_key_exists('position', $data)
                    || array_key_exists('position_prodi_id', $data)
                    || array_key_exists('academic_unit_id', $data);
                if ($syncLecturerPosition) {
                    $positionData = array_merge([
                        'academic_unit_id' => $profile['academic_unit_id'],
                        'position' => $profile['position'],
                    ], $data);
                    $resolvedPositionMeta = $this->assertLecturerPositionAvailable($positionData, $profileId);
                }
            } elseif ($role === 'staff_tu') {
                $assignmentData = array_merge([
                    'academic_unit_id' => $profile['academic_unit_id'],
                    'service_category' => $profile['service_category'],
                ], $data);
                $this->assertStaffAssignmentAvailable($assignmentData, $userId);
            }

            if (array_key_exists('email', $data)) {
                $stmt = $this->db->prepare('UPDATE users SET email = :email WHERE id = :id');
                $stmt->execute(['email' => $data['email'], 'id' => $userId]);
            }

            $columns = [
                'name' => 'name',
                'phone' => 'phone',
            ];
            if ($role === 'mahasiswa') {
                $columns += [
                    'nim_nip' => 'nim',
                    'academic_unit_id' => 'academic_unit_id',
                    'semester' => 'semester',
                    'class_name' => 'class_name',
                    'entry_year' => 'entry_year',
                ];
            } elseif ($role === 'dosen') {
                $columns += [
                    'nim_nip' => 'nip',
                    'nidn' => 'nidn',
                    'academic_unit_id' => 'academic_unit_id',
                    'position' => 'position',
                ];
            } elseif ($role === 'staff_tu') {
                $columns += [
                    'nim_nip' => 'nip',
                    'academic_unit_id' => 'academic_unit_id',
                    'service_category' => 'service_category',
                ];
            } else {
                $columns['nim_nip'] = 'nip';
            }

            $setClauses = [];
            $params = ['uid' => $userId];
            foreach ($columns as $input => $column) {
                if (!array_key_exists($input, $data)) {
                    continue;
                }
                $setClauses[] = "{$column} = :{$input}";
                $params[$input] = $data[$input];
            }
            if ($setClauses !== []) {
                $stmt = $this->db->prepare("UPDATE {$table} SET " . implode(', ', $setClauses) . ' WHERE user_id = :uid');
                $stmt->execute($params);
            }

            if ($role === 'dosen' && $syncLecturerAffiliations) {
                $this->syncLecturerAffiliations(
                    $profileId,
                    $lecturerAffiliationUnitIds,
                    $primaryLecturerUnitId
                );
            }
            if ($role === 'dosen' && $syncLecturerPosition) {
                $this->syncLecturerStructuralPosition($profileId, $resolvedPositionMeta);
            }
            if ($role === 'staff_tu') {
                $effectiveUnitId = array_key_exists('academic_unit_id', $data)
                    ? (int) $data['academic_unit_id']
                    : (int) ($profile['academic_unit_id'] ?? 0);
                $effectiveCategory = array_key_exists('service_category', $data)
                    ? (string) $data['service_category']
                    : (string) ($profile['service_category'] ?? self::STAFF_CATEGORY_PRODI);
                $this->syncStaffUnitAdmin($userId, $effectiveCategory, $effectiveUnitId > 0 ? $effectiveUnitId : null);
            }

            return true;
        });
    }

    /**
     * Ganti kata sandi dengan hash BCrypt tanpa mengekspos password ke query log.
     */
    public function resetPassword(int $userId, string $plainPassword): bool {
        if (strlen($plainPassword) < 8) {
            throw new UserProfileValidationException(['password' => 'Kata sandi minimal 8 karakter.']);
        }

        return $this->inTransaction(function () use ($userId, $plainPassword): bool {
            $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
            $stmt->execute([
                'password' => password_hash($plainPassword, PASSWORD_BCRYPT),
                'id' => $userId,
            ]);
            return $stmt->rowCount() > 0;
        });
    }

    private function normalizeProfileInput(array $data): array {
        foreach (['email', 'name', 'nim_nip', 'nidn', 'position', 'service_category', 'class_name', 'collaboration_path'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = trim($data[$field]);
            }
        }
        if (array_key_exists('phone', $data)) {
            $phone = trim((string) $data['phone']);
            $data['phone'] = $phone === '' ? null : $phone;
        }
        foreach (['nidn', 'entry_year'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }
        return $data;
    }

    private function validateProfileInput(array $data, string $role, bool $creating): void {
        $errors = [];
        if (!in_array($role, ['mahasiswa', 'dosen', 'staff_tu', 'master_admin'], true)) {
            $errors['role'] = 'Peran akun tidak didukung.';
        }

        foreach (['email', 'name', 'nim_nip'] as $field) {
            if (($creating || array_key_exists($field, $data)) && trim((string) ($data[$field] ?? '')) === '') {
                $errors[$field] = match ($field) {
                    'email' => 'Email wajib diisi.',
                    'name' => 'Nama wajib diisi.',
                    default => in_array($role, ['mahasiswa'], true) ? 'NIM wajib diisi.' : 'NIP wajib diisi.',
                };
            }
        }
        if (isset($data['email']) && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Format email tidak valid.';
        }
        if (isset($data['name']) && strlen($data['name']) > 150) {
            $errors['name'] = 'Nama maksimal 150 karakter.';
        }
        if (isset($data['email']) && strlen($data['email']) > 100) {
            $errors['email'] = 'Email maksimal 100 karakter.';
        }
        if (isset($data['nim_nip']) && strlen($data['nim_nip']) > 30) {
            $errors['nim_nip'] = 'NIM/NIP maksimal 30 karakter.';
        }
        if ($role !== 'master_admin' && ($creating || array_key_exists('academic_unit_id', $data))) {
            $unitId = filter_var($data['academic_unit_id'] ?? null, FILTER_VALIDATE_INT);
            if ($unitId === false || $unitId === null || $unitId <= 0) {
                $errors['academic_unit_id'] = 'Unit akademik wajib dipilih.';
            }
        }
        if ($role === 'mahasiswa' && ($creating || array_key_exists('semester', $data))) {
            $semester = filter_var($data['semester'], FILTER_VALIDATE_INT);
            if ($semester === false || $semester < 1 || $semester > 8) {
                $errors['semester'] = 'Semester harus berupa angka dari 1 sampai 8.';
            }
        }
        if ($role === 'mahasiswa' && ($creating || array_key_exists('class_name', $data))) {
            $className = (string) ($data['class_name'] ?? '');
            $unitId = (int) ($data['academic_unit_id'] ?? 0);
            $unitCode = $this->getStudentUnitCode($unitId);
            if ($unitCode === null) {
                $errors['academic_unit_id'] = 'Program studi tidak ditemukan.';
            }
            $pattern = $unitCode !== null
                ? '/^' . preg_quote($unitCode, '/') . '(?: (CCIT|MSU|JGU))? ([1-8])([ABC])$/'
                : null;
            if ($pattern === null || strlen($className) > 50 || !preg_match($pattern, $className, $matches)) {
                $errors['class_name'] = 'Format kelas harus berupa kode prodi, jalur kerja sama opsional, semester, dan kelas A/B/C.';
            } elseif (isset($data['semester']) && (int) $matches[2] !== (int) $data['semester']) {
                $errors['class_name'] = 'Semester pada format kelas harus sesuai dengan semester yang dipilih.';
            } elseif (array_key_exists('collaboration_path', $data)
                && (!is_string($data['collaboration_path'])
                    || $data['collaboration_path'] !== (string) ($matches[1] ?? ''))) {
                $errors['class_name'] = 'Jalur kerja sama pada format kelas tidak sesuai dengan pilihan.';
            }
        }
        if ($role === 'mahasiswa' && array_key_exists('collaboration_path', $data)
            && (!is_string($data['collaboration_path'])
                || !in_array($data['collaboration_path'], ['', 'CCIT', 'MSU', 'JGU'], true))) {
            $errors['collaboration_path'] = 'Pilih jalur kerja sama yang tersedia.';
        }
        if ($role === 'mahasiswa' && isset($data['entry_year']) && $data['entry_year'] !== null) {
            if (filter_var($data['entry_year'], FILTER_VALIDATE_INT) === false) {
                $errors['entry_year'] = 'Tahun angkatan harus berupa angka.';
            }
        }
        if ($role === 'staff_tu' && isset($data['service_category'])
            && !in_array($data['service_category'], self::STAFF_SERVICE_CATEGORIES, true)) {
            $errors['service_category'] = 'Kategori layanan Staff TU tidak valid.';
        }
        if ($role === 'dosen' && ($creating || array_key_exists('position', $data))
            && !in_array($data['position'] ?? null, ['Ketua Jurusan', 'Sekretaris Jurusan', 'Kaprodi', 'Dosen Pengajar'], true)) {
            $errors['position'] = 'Pilih jabatan dosen yang tersedia.';
        }
        if ($role === 'dosen' && isset($data['nidn']) && strlen((string) $data['nidn']) > 30) {
            $errors['nidn'] = 'NIDN maksimal 30 karakter.';
        }
        if ($creating && isset($data['password']) && (string) $data['password'] !== '' && strlen((string) $data['password']) < 8) {
            $errors['password'] = 'Kata sandi minimal 8 karakter.';
        }
        if (array_key_exists('is_active', $data) && !in_array((string) $data['is_active'], ['0', '1'], true)) {
            $errors['is_active'] = 'Status akun tidak valid.';
        }

        if ($errors !== []) {
            throw new UserProfileValidationException($errors);
        }
    }

    private function defaultStudentClassName(int $unitId, int $semester): string {
        $unitCode = $this->getStudentUnitCode($unitId);
        return $unitCode !== null ? $unitCode . ' ' . $semester . 'A' : $semester . 'A';
    }

    private function getStudentUnitCode(int $unitId): ?string {
        if ($unitId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare("
            SELECT code
            FROM academic_units
            WHERE id = :id AND type = 'prodi'
            LIMIT 1
        ");
        $stmt->execute(['id' => $unitId]);
        $code = $stmt->fetchColumn();
        return is_string($code) ? $code : null;
    }

    private function assertUniqueProfileValues(array $data, string $role, ?int $exceptUserId = null): void {
        if (isset($data['email']) && $this->hasUniqueValue('users', 'email', $data['email'], $exceptUserId, 'id')) {
            throw new UserProfileValidationException(['email' => 'Email sudah digunakan oleh akun lain.']);
        }

        if (!isset($data['nim_nip'])) {
            return;
        }

        $table = $this->profileTableForRole($role);
        $column = $role === 'mahasiswa' ? 'nim' : 'nip';
        if ($this->hasUniqueValue($table, $column, $data['nim_nip'], $exceptUserId)) {
            $label = $role === 'mahasiswa' ? 'NIM' : 'NIP';
            throw new UserProfileValidationException(['nim_nip' => "{$label} sudah digunakan oleh akun lain."]);
        }

        if ($role === 'dosen' && !empty($data['nidn'])
            && $this->hasUniqueValue('lecturers', 'nidn', $data['nidn'], $exceptUserId)) {
            throw new UserProfileValidationException(['nidn' => 'NIDN sudah digunakan oleh dosen lain.']);
        }
    }

    private function hasUniqueValue(string $table, string $column, string $value, ?int $exceptUserId, string $ownerColumn = 'user_id'): bool {
        $sql = "SELECT 1 FROM {$table} WHERE {$column} = :value";
        $params = ['value' => $value];
        if ($exceptUserId !== null) {
            $sql .= " AND {$ownerColumn} <> :except_user_id";
            $params['except_user_id'] = $exceptUserId;
        }
        $stmt = $this->db->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    private function profileTableForRole(string $role): string {
        return match ($role) {
            'mahasiswa' => 'students',
            'dosen' => 'lecturers',
            'staff_tu' => 'staff',
            'master_admin' => 'admins',
            default => throw new UserProfileValidationException(['role' => 'Peran akun tidak didukung.']),
        };
    }

    private function getLecturerAffiliationUnitIds(int $lecturerId): array {
        $stmt = $this->db->prepare("
            SELECT DISTINCT CASE
                WHEN la.is_primary = 1 OR au.type = 'jurusan' THEN au.id
                ELSE parent_affiliation.id
            END AS academic_unit_id
            FROM lecturer_affiliations la
            JOIN academic_units au ON au.id = la.academic_unit_id
            LEFT JOIN academic_units parent_affiliation
                ON parent_affiliation.id = au.parent_id
               AND parent_affiliation.type = 'jurusan'
            WHERE la.lecturer_id = :lecturer_id
              AND au.is_active = 1
              AND (la.is_primary = 1 OR au.type = 'jurusan' OR parent_affiliation.is_active = 1)
        ");
        $stmt->execute(['lecturer_id' => $lecturerId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN) ?: []);
    }

    private function normalizeLecturerAffiliationUnitIds(mixed $unitIds, int $primaryUnitId): array {
        if (!is_array($unitIds)) {
            throw new UserProfileValidationException([
                'affiliation_unit_ids' => 'Pilihan unit mengajar tidak valid.',
            ]);
        }

        if ($primaryUnitId <= 0) {
            throw new UserProfileValidationException([
                'academic_unit_id' => 'Unit homebase wajib dipilih.',
            ]);
        }

        $normalized = [$primaryUnitId];
        foreach ($unitIds as $unitId) {
            if ($unitId === '' || $unitId === null) {
                continue;
            }
            $validatedId = filter_var($unitId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId <= 0) {
                throw new UserProfileValidationException([
                    'affiliation_unit_ids' => 'Pilihan unit mengajar tidak valid.',
                ]);
            }
            $normalized[] = (int) $validatedId;
        }

        return array_values(array_unique($normalized));
    }

    private function assertActiveLecturerAffiliationUnits(array $unitIds, int $primaryUnitId): void {
        $placeholders = implode(', ', array_fill(0, count($unitIds), '?'));
        $stmt = $this->db->prepare("
            SELECT id, type
            FROM academic_units
            WHERE is_active = 1 AND id IN ({$placeholders})
        ");
        $stmt->execute($unitIds);
        $activeUnits = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
        $activeUnitIds = array_map('intval', array_keys($activeUnits));
        if (count($activeUnitIds) !== count($unitIds) || !array_key_exists($primaryUnitId, $activeUnits)) {
            throw new UserProfileValidationException([
                'affiliation_unit_ids' => 'Unit homebase dan afiliasi harus aktif.',
            ]);
        }

        if (($activeUnits[$primaryUnitId] ?? null) !== 'jurusan') {
            throw new UserProfileValidationException([
                'academic_unit_id' => 'Unit homebase dosen wajib berupa Jurusan aktif.',
            ]);
        }

        foreach ($unitIds as $unitId) {
            if ($unitId !== $primaryUnitId && ($activeUnits[$unitId] ?? null) !== 'jurusan') {
                throw new UserProfileValidationException([
                    'affiliation_unit_ids' => 'Afiliasi mengajar tambahan hanya dapat berupa Jurusan aktif.',
                ]);
            }
        }
    }

    private function syncLecturerAffiliations(int $lecturerId, array $unitIds, int $primaryUnitId): void {
        $stmt = $this->db->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = :lecturer_id');
        $stmt->execute(['lecturer_id' => $lecturerId]);

        $stmt = $this->db->prepare("
            INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
            VALUES (:lecturer_id, :unit_id, :is_primary)
        ");
        foreach ($unitIds as $unitId) {
            $stmt->execute([
                'lecturer_id' => $lecturerId,
                'unit_id' => (int) $unitId,
                'is_primary' => (int) $unitId === $primaryUnitId ? 1 : 0,
            ]);
        }
    }

    private function inTransaction(callable $operation): mixed {
        if ($this->db === null) {
            throw new \RuntimeException('Koneksi database tidak tersedia.');
        }

        $ownsTransaction = !$this->db->inTransaction();
        $savepoint = 'user_profile_crud';
        if ($ownsTransaction) {
            $this->db->beginTransaction();
        } else {
            $this->db->exec("SAVEPOINT {$savepoint}");
        }

        try {
            $result = $operation();
            if ($ownsTransaction) {
                $this->db->commit();
            } else {
                $this->db->exec("RELEASE SAVEPOINT {$savepoint}");
            }
            return $result;
        } catch (PDOException $e) {
            $this->rollbackTransaction($ownsTransaction, $savepoint);
            throw $this->validationExceptionForConstraint($e) ?? $e;
        } catch (Throwable $e) {
            $this->rollbackTransaction($ownsTransaction, $savepoint);
            throw $e;
        }
    }

    private function rollbackTransaction(bool $ownsTransaction, string $savepoint): void {
        if ($ownsTransaction && $this->db->inTransaction()) {
            $this->db->rollBack();
        } elseif (!$ownsTransaction && $this->db->inTransaction()) {
            $this->db->exec("ROLLBACK TO SAVEPOINT {$savepoint}");
            $this->db->exec("RELEASE SAVEPOINT {$savepoint}");
        }
    }

    private function validationExceptionForConstraint(PDOException $exception): ?UserProfileValidationException {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        if ($sqlState === '23505') {
            $message = strtolower((string) ($exception->errorInfo[2] ?? $exception->getMessage()));
            $constraintName = '';
            if (preg_match('/unique constraint ["\']([^"\']+)["\']/', $message, $matches) === 1) {
                $constraintName = $matches[1];
            }

            $duplicateFields = [
                'users_email_key'    => ['email', 'Email sudah digunakan oleh akun lain.'],
                'email'              => ['email', 'Email sudah digunakan oleh akun lain.'],
                'students_nim_key'   => ['nim_nip', 'NIM sudah digunakan oleh akun lain.'],
                'nim'                => ['nim_nip', 'NIM sudah digunakan oleh akun lain.'],
                'lecturers_nip_key'  => ['nim_nip', 'NIP sudah digunakan oleh akun lain.'],
                'staff_nip_key'      => ['nim_nip', 'NIP sudah digunakan oleh akun lain.'],
                'admins_nip_key'     => ['nim_nip', 'NIP sudah digunakan oleh akun lain.'],
                'nip'                => ['nim_nip', 'NIP sudah digunakan oleh akun lain.'],
                'lecturers_nidn_key' => ['nidn', 'NIDN sudah digunakan oleh dosen lain.'],
                'uq_lecturers_nidn'  => ['nidn', 'NIDN sudah digunakan oleh dosen lain.'],
                'nidn'               => ['nidn', 'NIDN sudah digunakan oleh dosen lain.'],
            ];

            if ($constraintName !== '' && isset($duplicateFields[$constraintName])) {
                [$field, $fieldMessage] = $duplicateFields[$constraintName];
                return new UserProfileValidationException([$field => $fieldMessage], $exception);
            }

            foreach (['email', 'nidn', 'nim', 'nip'] as $token) {
                if (str_contains($constraintName, $token) || str_contains($message, "({$token})")) {
                    [$field, $fieldMessage] = $duplicateFields[$token];
                    return new UserProfileValidationException([$field => $fieldMessage], $exception);
                }
            }
        }
        if ($sqlState === '23503') {
            return new UserProfileValidationException([
                'academic_unit_id' => 'Unit akademik tidak ditemukan.',
            ], $exception);
        }
        return null;
    }

    /**
     * Cek apakah akun memiliki riwayat yang harus dipertahankan.
     */
    public function hasActivity(int $userId): bool {
        $stmt = $this->db->prepare("
            SELECT EXISTS (
                SELECT 1 FROM documents WHERE applicant_user_id = :u1 OR created_by = :u2
                UNION ALL SELECT 1 FROM document_approval_steps WHERE approver_user_id = :u3
                UNION ALL SELECT 1 FROM signatures WHERE user_id = :u4
                UNION ALL SELECT 1 FROM approval_routes WHERE assigned_user_id = :u5
                UNION ALL SELECT 1 FROM positions WHERE lecturer_id = (SELECT id FROM lecturers WHERE user_id = :u6)
                UNION ALL SELECT 1 FROM position_history
                    WHERE previous_lecturer_id = (SELECT id FROM lecturers WHERE user_id = :u7)
                       OR new_lecturer_id = (SELECT id FROM lecturers WHERE user_id = :u8)
                UNION ALL SELECT 1 FROM permintaan_dosen WHERE requester_id = :u9 OR assigned_staff_id = :u10
                UNION ALL SELECT 1 FROM letter_numbers WHERE allocated_by = :u11
                UNION ALL SELECT 1 FROM document_versions WHERE uploaded_by = :u12
                UNION ALL SELECT 1 FROM document_templates WHERE uploaded_by = :u13
                UNION ALL SELECT 1 FROM document_template_versions WHERE uploaded_by = :u14
                UNION ALL SELECT 1 FROM admin_import_batches WHERE created_by = :u15
                UNION ALL SELECT 1 FROM audit_logs WHERE user_id = :u16
                UNION ALL SELECT 1 FROM notifications WHERE user_id = :u17
                UNION ALL SELECT 1 FROM academic_units WHERE admin_user_id = :u18
            )
        ");
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
            'u6' => $userId,
            'u7' => $userId,
            'u8' => $userId,
            'u9' => $userId,
            'u10' => $userId,
            'u11' => $userId,
            'u12' => $userId,
            'u13' => $userId,
            'u14' => $userId,
            'u15' => $userId,
            'u16' => $userId,
            'u17' => $userId,
            'u18' => $userId,
        ]);
        return (bool) $stmt->fetchColumn();
    }
}
