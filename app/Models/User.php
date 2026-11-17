<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class User extends Model {
    protected string $table = 'users';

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
                (usc.signature_image IS NOT NULL AND usc.signature_image != '') AS has_signature,
                (usc.pin_hash IS NOT NULL AND usc.pin_hash != '') AS has_pin
            FROM {$this->table} u
            LEFT JOIN students s ON u.id = s.user_id AND u.role = 'mahasiswa'
            LEFT JOIN lecturers l ON u.id = l.user_id AND u.role = 'dosen'
            LEFT JOIN staff st ON u.id = st.user_id AND u.role = 'staff_tu'
            LEFT JOIN admins adm ON u.id = adm.user_id AND u.role = 'master_admin'
            LEFT JOIN academic_units au ON au.id = COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id)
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
     * Cari profil pengguna berdasarkan alamat email
     */
    public function findByEmail(string $email): ?array {
        $stmt = $this->db->prepare($this->getProfileBaseSql() . " WHERE u.email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Cari profil pengguna berdasarkan NIM, NIP, atau Email
     */
    public function findByNimOrNip(string $identifier): ?array {
        $stmt = $this->db->prepare(
            $this->getProfileBaseSql() . " WHERE u.email = :id1 OR s.nim = :id2 OR l.nip = :id3 OR st.nip = :id4 OR adm.nip = :id5 LIMIT 1"
        );
        $stmt->execute([
            'id1' => $identifier,
            'id2' => $identifier,
            'id3' => $identifier,
            'id4' => $identifier,
            'id5' => $identifier,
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
     * Registrasi mahasiswa baru pada skema v2
     */
    public function registerStudent(array $data): int|string {
        $userId = $this->create([
            'email'     => $data['email'],
            'password'  => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'      => 'mahasiswa',
            'is_active' => 1,
        ]);

        $stmt = $this->db->prepare("
            INSERT INTO students (user_id, nim, name, academic_unit_id, semester, class_name, phone)
            VALUES (:user_id, :nim, :name, :unit_id, :semester, :class_name, :phone)
        ");
        $stmt->execute([
            'user_id'    => (int) $userId,
            'nim'        => $data['nim'],
            'name'       => $data['name'],
            'unit_id'    => (int) $data['academic_unit_id'],
            'semester'   => (int) ($data['semester'] ?? 1),
            'class_name' => $data['class_name'] ?? '1A',
            'phone'      => !empty($data['phone']) ? $data['phone'] : null,
        ]);

        return $userId;
    }

    /**
     * Update PIN keamanan pada user_signature_credentials (ADR 0005)
     */
    public function updatePin(int $userId, string $pin): bool {
        return (new UserSignatureCredential())->updatePin($userId, $pin);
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
            $sql .= " AND (s.academic_unit_id = :unit_id OR au.parent_id = :unit_id)";
            $stmt = $this->db->prepare($sql . " ORDER BY s.name ASC");
            $stmt->execute(['unit_id' => $unitId]);
        } else {
            $stmt = $this->db->query($sql . " ORDER BY s.name ASC");
        }
        return $stmt->fetchAll();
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
    public function getAllUsersWithProfiles(?string $category = null, ?int $unitId = null, ?string $status = null, ?string $search = null): array {
        $sql = "
            SELECT u.id, u.email, u.role, u.is_active, u.created_at,
                   COALESCE(s.name, l.name, st.name, adm.name, 'Tanpa Nama') AS name,
                   COALESCE(s.nim, l.nip, st.nip, adm.nip, '-') AS nim_nip,
                   COALESCE(s.phone, l.phone, st.phone, adm.phone) AS phone,
                   COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
                   au.name AS unit_name,
                   au.code AS unit_code,
                   st.service_category,
                   l.position,
                   l.id AS lecturer_id,
                   st.id AS staff_id,
                   (
                       SELECT GROUP_CONCAT(DISTINCT au2.name ORDER BY la.is_primary DESC SEPARATOR '\n')
                       FROM lecturer_affiliations la
                       JOIN academic_units au2 ON la.academic_unit_id = au2.id
                       WHERE la.lecturer_id = l.id
                   ) AS lecturer_affiliations_text
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            LEFT JOIN academic_units au ON COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = au.id
            WHERE 1=1
        ";
        $params = [];

        if (!empty($category) && $category !== 'semua') {
            if ($category === 'mahasiswa') {
                $sql .= " AND u.role = 'mahasiswa'";
            } elseif ($category === 'dosen') {
                $sql .= " AND (u.role = 'dosen' OR u.role IN ('verifikator', 'penandatangan'))";
            } elseif ($category === 'admin_prodi') {
                $sql .= " AND u.role = 'staff_tu' AND (st.service_category LIKE '%Prodi%' OR au.type = 'prodi')";
            } elseif ($category === 'admin_jurusan') {
                $sql .= " AND u.role = 'staff_tu' AND (st.service_category LIKE '%Jurusan%' OR au.type = 'jurusan')";
            } elseif ($category === 'admin_keuangan') {
                $sql .= " AND u.role = 'staff_tu' AND st.service_category LIKE '%Keuangan%'";
            } elseif ($category === 'master_admin') {
                $sql .= " AND u.role = 'master_admin'";
            }
        }

        if ($unitId !== null && $unitId > 0) {
            $sql .= " AND (COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = :unit_id OR au.parent_id = :parent_id)";
            $params['unit_id'] = $unitId;
            $params['parent_id'] = $unitId;
        }

        if ($status !== null && $status !== '' && $status !== 'semua') {
            $sql .= " AND u.is_active = :status";
            $params['status'] = ($status === 'aktif' || $status === '1') ? 1 : 0;
        }

        if (!empty($search)) {
            $sql .= " AND (s.name LIKE :s1 OR l.name LIKE :s2 OR st.name LIKE :s3 OR adm.name LIKE :s4 OR u.email LIKE :s5 OR s.nim LIKE :s6 OR l.nip LIKE :s7 OR st.nip LIKE :s8 OR adm.nip LIKE :s9)";
            for ($i = 1; $i <= 9; $i++) {
                $params["s$i"] = "%$search%";
            }
        }

        $sql .= " ORDER BY u.id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Tambah akun pengguna baru beserta profil terkait sesuai peran
     */
    public function createUserWithProfile(array $data): int {
        $role = $data['role'] ?? 'mahasiswa';
        $email = trim((string)$data['email']);
        $password = !empty($data['password']) ? password_hash($data['password'], PASSWORD_BCRYPT) : password_hash('password123', PASSWORD_BCRYPT);
        $isActive = isset($data['is_active']) ? (int)$data['is_active'] : 1;

        $userId = (int) $this->create([
            'email'     => $email,
            'password'  => $password,
            'role'      => $role,
            'is_active' => $isActive,
        ]);

        $name = trim((string)($data['name'] ?? 'Pengguna'));
        $nimNip = trim((string)($data['nim_nip'] ?? ''));
        $unitId = !empty($data['academic_unit_id']) ? (int)$data['academic_unit_id'] : 1;
        $phone = !empty($data['phone']) ? $data['phone'] : null;

        if ($role === 'mahasiswa') {
            $stmt = $this->db->prepare("
                INSERT INTO students (user_id, nim, name, academic_unit_id, semester, class_name, phone)
                VALUES (:uid, :nim, :name, :unit, 1, '1A', :phone)
            ");
            $stmt->execute(['uid' => $userId, 'nim' => $nimNip, 'name' => $name, 'unit' => $unitId, 'phone' => $phone]);
        } elseif (in_array($role, ['dosen', 'verifikator', 'penandatangan'], true)) {
            $stmt = $this->db->prepare("
                INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position, phone)
                VALUES (:uid, :nip, :name, :unit, :pos, :phone)
            ");
            $stmt->execute(['uid' => $userId, 'nip' => $nimNip, 'name' => $name, 'unit' => $unitId, 'pos' => $data['position'] ?? 'Dosen Pengajar', 'phone' => $phone]);
            $lecturerId = (int)$this->db->lastInsertId();

            // Afiliasi utama
            $stmtAff = $this->db->prepare("INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (:lid, :uid, 1)");
            $stmtAff->execute(['lid' => $lecturerId, 'uid' => $unitId]);
        } elseif ($role === 'staff_tu') {
            $stmt = $this->db->prepare("
                INSERT INTO staff (user_id, nip, name, academic_unit_id, service_category, phone)
                VALUES (:uid, :nip, :name, :unit, :cat, :phone)
            ");
            $stmt->execute(['uid' => $userId, 'nip' => $nimNip, 'name' => $name, 'unit' => $unitId, 'cat' => $data['service_category'] ?? 'Admin Prodi', 'phone' => $phone]);
        } elseif ($role === 'master_admin') {
            $stmt = $this->db->prepare("
                INSERT INTO admins (user_id, nip, name, phone)
                VALUES (:uid, :nip, :name, :phone)
            ");
            $stmt->execute(['uid' => $userId, 'nip' => $nimNip, 'name' => $name, 'phone' => $phone]);
        }

        return $userId;
    }

    /**
     * Perbarui email akun dan profil (nama/telepon) pada tabel peran terkait.
     */
    public function updateUserWithProfile(int $userId, array $data): bool {
        $update = [];
        if (isset($data['email']) && $data['email'] !== '') {
            $update['email'] = $data['email'];
        }
        if (!empty($update)) {
            $this->update($userId, $update);
        }

        $profile = [
            'name'  => $data['name'] ?? null,
            'phone' => $data['phone'] ?? null,
        ];

        foreach (['students', 'lecturers', 'staff', 'admins'] as $table) {
            $sets = [];
            $params = ['uid' => $userId];
            if ($profile['name'] !== null) {
                $sets[] = 'name = :name';
                $params['name'] = $profile['name'];
            }
            if (array_key_exists('phone', $data)) {
                $sets[] = 'phone = :phone';
                $params['phone'] = $profile['phone'];
            }
            if ($sets === []) {
                break;
            }
            $stmt = $this->db->prepare("UPDATE {$table} SET " . implode(', ', $sets) . " WHERE user_id = :uid");
            $stmt->execute($params);
        }

        return true;
    }

    /**
     * Cek apakah akun memiliki riwayat dokumen/tanda tangan yang harus dilindungi.
     */
    public function hasActivity(int $userId): bool {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM (
                SELECT id FROM documents WHERE applicant_user_id = :u1 OR created_by = :u2
                UNION ALL
                SELECT id FROM document_approval_steps WHERE approver_user_id = :u3
                UNION ALL
                SELECT id FROM signatures WHERE user_id = :u4
                UNION ALL
                SELECT id FROM positions WHERE lecturer_id = (SELECT id FROM lecturers WHERE user_id = :u5)
            ) AS activity
        ");
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
        ]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
