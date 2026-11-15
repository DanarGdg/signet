<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class User extends Model {
    protected string $table = 'users';

    /**
     * Override: find() mengembalikan profil gabungan users + students/lecturers/staff,
     * sehingga view/controller mendapatkan name, nim_nip, pin_hash, signature_image.
     */
    public function find(int|string $id): ?array {
        return $this->findProfile((int) $id);
    }

    public function findByEmail(string $email): ?array {
        return $this->findBy('email', $email);
    }

    public function findByNim(string $nim): ?array {
        return $this->findByNimOrEmail($nim);
    }

    public function findByNimOrEmail(string $identifier): ?array {
        $stmt = $this->db->prepare("
            SELECT u.id, u.email, u.password, u.role, u.is_active,
                   s.id AS student_id, st.id AS staff_id, l.id AS lecturer_id,
                   COALESCE(s.name, l.name, st.name) AS name,
                   COALESCE(s.nim, l.nip, st.nip) AS nim_nip,
                   COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
                   COALESCE(s.phone, l.phone, st.phone) AS phone,
                   COALESCE(s.signature_image, l.signature_image) AS signature_image,
                   COALESCE(s.pin_hash, l.pin_hash) AS pin_hash,
                   s.semester,
                   s.class_name,
                   l.position AS lecturer_position,
                   st.service_category AS staff_service_category,
                   au.name AS unit_name,
                   au.type AS academic_unit_type
            FROM {$this->table} u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN academic_units au ON COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) = au.id
            WHERE u.email = :id1 OR s.nim = :id2 OR l.nip = :id3 OR st.nip = :id4
            LIMIT 1
        ");
        $stmt->execute([
            'id1' => $identifier,
            'id2' => $identifier,
            'id3' => $identifier,
            'id4' => $identifier
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Profil lengkap pengguna (users + students/lecturers/staff).
     * Dipakai dashboard & pengaturan agar pin_hash/signature_image tersedia.
     */
    public function findProfile(int $userId): ?array {        $stmt = $this->db->prepare("
            SELECT u.id, u.email, u.role, u.is_active, u.created_at,
                   COALESCE(s.name, l.name, st.name) AS name,
                   COALESCE(s.nim, l.nip, st.nip) AS nim_nip,
                   COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id) AS academic_unit_id,
                   COALESCE(s.phone, l.phone, st.phone) AS phone,
                   COALESCE(s.signature_image, l.signature_image) AS signature_image,
                   COALESCE(s.pin_hash, l.pin_hash) AS pin_hash,
                   s.id AS student_id, s.semester, s.class_name,
                   l.id AS lecturer_id, l.position AS lecturer_position,
                   st.id AS staff_id, st.service_category AS staff_service_category,
                   au.name AS unit_name, au.type AS academic_unit_type
            FROM {$this->table} u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN academic_units au
                   ON au.id = COALESCE(s.academic_unit_id, l.academic_unit_id, st.academic_unit_id)
            WHERE u.id = :uid
            LIMIT 1
        ");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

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

    public function updatePin(int $userId, string $pin): bool {
        $hash = password_hash($pin, PASSWORD_BCRYPT);
        // Update in student or lecturer profile
        $stmt = $this->db->prepare("UPDATE students SET pin_hash = :hash WHERE user_id = :uid");
        $stmt->execute(['hash' => $hash, 'uid' => $userId]);

        $stmt2 = $this->db->prepare("UPDATE lecturers SET pin_hash = :hash WHERE user_id = :uid");
        $stmt2->execute(['hash' => $hash, 'uid' => $userId]);

        return true;
    }

    public function verifyPin(int $userId, string $pin): bool {
        $stmt = $this->db->prepare("
            SELECT COALESCE(s.pin_hash, l.pin_hash) AS pin_hash
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN lecturers l ON u.id = l.user_id
            WHERE u.id = :uid
            LIMIT 1
        ");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch();
        if (!$row || empty($row['pin_hash'])) {
            return false;
        }
        return password_verify($pin, $row['pin_hash']);
    }

    public function updateSignature(int $userId, string $signaturePath): bool {
        $stmt = $this->db->prepare("UPDATE students SET signature_image = :sig WHERE user_id = :uid");
        $stmt->execute(['sig' => $signaturePath, 'uid' => $userId]);

        $stmt2 = $this->db->prepare("UPDATE lecturers SET signature_image = :sig WHERE user_id = :uid");
        $stmt2->execute(['sig' => $signaturePath, 'uid' => $userId]);

        return true;
    }

    /**
     * Mengambil daftar seluruh mahasiswa aktif beserta prodi
     */
    public function getStudents(?int $unitId = null): array {
        $sql = "
            SELECT s.id, s.user_id, s.name, s.nim AS nim_nip, u.email, s.semester, s.class_name, au.name AS unit_name, au.code AS unit_code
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
     * Mengambil daftar pejabat / verifikator & penandatangan
     */
    public function getSignersAndVerifiers(): array {
        $sql = "
            SELECT l.id, l.user_id, l.name, u.role, l.nip AS nim_nip, l.position, au.name AS unit_name
            FROM lecturers l
            JOIN users u ON l.user_id = u.id
            LEFT JOIN academic_units au ON l.academic_unit_id = au.id
            WHERE u.role IN ('penandatangan', 'verifikator') AND u.is_active = 1
            ORDER BY u.role DESC, l.name ASC
        ";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
