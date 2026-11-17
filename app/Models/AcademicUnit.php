<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class AcademicUnit extends Model {
    protected string $table = 'academic_units';

    public function getActiveUnits(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY type ASC, name ASC");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Active homebase units with the current Kajur/Kaprodi occupancy state.
     */
    public function getActiveUnitsWithLecturerRoleStatus(): array {
        $stmt = $this->db->query("
            SELECT au.id, au.name, au.type,
                   CASE WHEN au.type = 'jurusan' AND EXISTS (
                       SELECT 1
                       FROM lecturers l
                       WHERE l.academic_unit_id = au.id
                         AND (
                             LOWER(TRIM(l.position)) IN ('kajur', 'ketua jurusan')
                             OR LOWER(TRIM(l.position)) LIKE 'kajur %'
                             OR LOWER(TRIM(l.position)) LIKE 'ketua jurusan %'
                         )
                   ) THEN 1 ELSE 0 END AS has_kajur,
                   CASE WHEN au.type = 'prodi' AND EXISTS (
                       SELECT 1
                       FROM lecturers l
                       WHERE l.academic_unit_id = au.id
                         AND (
                             LOWER(TRIM(l.position)) IN ('kaprodi', 'ketua prodi', 'ketua program studi')
                             OR LOWER(TRIM(l.position)) LIKE 'kaprodi %'
                             OR LOWER(TRIM(l.position)) LIKE 'ketua prodi %'
                             OR LOWER(TRIM(l.position)) LIKE 'ketua program studi %'
                         )
                   ) THEN 1 ELSE 0 END AS has_kaprodi
            FROM {$this->table} au
            WHERE au.is_active = 1
            ORDER BY au.type ASC, au.name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Units that can still be assigned to an Admin Jurusan or Admin Prodi.
     */
    public function getAvailableStaffAssignmentUnits(): array {
        $stmt = $this->db->query("
            SELECT au.id, au.name, au.code, au.type, au.parent_id,
                   parent.name AS parent_name
            FROM {$this->table} au
            LEFT JOIN {$this->table} parent ON parent.id = au.parent_id
            WHERE au.is_active = 1
              AND au.admin_user_id IS NULL
              AND (
                    (au.type = 'jurusan' AND NOT EXISTS (
                        SELECT 1
                        FROM staff st
                        WHERE st.academic_unit_id = au.id
                          AND st.service_category = 'Admin Jurusan'
                    ))
                    OR
                    (au.type = 'prodi' AND NOT EXISTS (
                        SELECT 1
                        FROM staff st
                        WHERE st.academic_unit_id = au.id
                          AND (st.service_category = 'Admin Prodi' OR st.service_category IS NULL OR st.service_category = '')
                    ))
              )
            ORDER BY parent.name ASC, au.name ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh jurusan beserta jumlah program studi terdaftarnya
     */
    public function getAllJurusanWithProdiCount(): array {
        $stmt = $this->db->query("
            SELECT j.*, 
                   COUNT(p.id) AS prodi_count
            FROM {$this->table} j
            LEFT JOIN {$this->table} p ON p.parent_id = j.id AND p.type = 'prodi'
            WHERE j.type = 'jurusan'
            GROUP BY j.id
            ORDER BY j.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh jurusan beserta jumlah prodi dan jumlah mahasiswa terdaftar
     */
    public function getAllJurusanWithStudentCount(): array {
        $stmt = $this->db->query("
            SELECT j.*,
                   COUNT(DISTINCT p.id) AS prodi_count,
                   COUNT(DISTINCT s.id) AS student_count
            FROM {$this->table} j
            LEFT JOIN {$this->table} p ON p.parent_id = j.id AND p.type = 'prodi' AND p.is_active = 1
            LEFT JOIN students s ON (s.academic_unit_id = p.id OR s.academic_unit_id = j.id)
            WHERE j.type = 'jurusan' AND j.is_active = 1
            GROUP BY j.id
            ORDER BY j.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil daftar prodi pada jurusan tertentu beserta jumlah mahasiswa
     */
    public function getProdisWithStudentCount(int $jurusanId): array {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COUNT(DISTINCT s.id) AS student_count
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN students s ON s.academic_unit_id = p.id
            WHERE p.parent_id = :jurusan_id AND p.type = 'prodi' AND p.is_active = 1
            GROUP BY p.id
            ORDER BY p.id ASC
        ");
        $stmt->execute(['jurusan_id' => $jurusanId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil program studi berdasarkan ID jurusan induk
     */
    public function getProdisByJurusan(int $jurusanId): array {
        $stmt = $this->db->prepare("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COALESCE(st.name, adm.name, NULL) AS admin_name,
                   u.email AS admin_email
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN users u ON p.admin_user_id = u.id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE p.parent_id = :jurusan_id AND p.type = 'prodi'
            ORDER BY p.id ASC
        ");
        $stmt->execute(['jurusan_id' => $jurusanId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Mengambil seluruh program studi di seluruh jurusan
     */
    public function getAllProdis(): array {
        $stmt = $this->db->query("
            SELECT p.*,
                   j.name AS parent_name,
                   j.code AS parent_code,
                   COALESCE(st.name, adm.name, NULL) AS admin_name,
                   u.email AS admin_email
            FROM {$this->table} p
            JOIN {$this->table} j ON p.parent_id = j.id
            LEFT JOIN users u ON p.admin_user_id = u.id
            LEFT JOIN staff st ON u.id = st.user_id
            LEFT JOIN admins adm ON u.id = adm.user_id
            WHERE p.type = 'prodi'
            ORDER BY j.id ASC, p.id ASC
        ");
        return $stmt->fetchAll() ?: [];
    }

    /**
     * Tambah Jurusan Baru
     */
    public function createJurusan(array $data): int|string {
        $letterFormat = !empty($data['letter_format']) ? $data['letter_format'] : '{urut}/' . $data['code'] . '/{jenis}/{bulan}/{tahun}';
        return $this->create([
            'name'          => $data['name'],
            'code'          => strtoupper(trim($data['code'])),
            'type'          => 'jurusan',
            'parent_id'     => null,
            'letter_format' => $letterFormat,
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    /**
     * Update Jurusan
     */
    public function updateJurusan(int $id, array $data): bool {
        $updateData = [
            'name' => $data['name'],
            'code' => strtoupper(trim($data['code'])),
        ];
        if (isset($data['letter_format'])) {
            $updateData['letter_format'] = $data['letter_format'];
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = (int) $data['is_active'];
        }
        return $this->update($id, $updateData);
    }

    /**
     * Tambah Program Studi Baru
     */
    public function createProdi(array $data): int|string {
        $parent = $this->find((int)$data['parent_id']);
        $letterFormat = $parent['letter_format'] ?? ('{urut}/' . ($parent['code'] ?? 'UNIT') . '/{jenis}/{bulan}/{tahun}');
        
        return $this->create([
            'name'          => $data['name'],
            'code'          => trim($data['code']),
            'type'          => 'prodi',
            'parent_id'     => (int) $data['parent_id'],
            'degree_level'  => $data['degree_level'] ?? 'D4',
            'admin_user_id' => !empty($data['admin_user_id']) ? (int)$data['admin_user_id'] : null,
            'letter_format' => $letterFormat,
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ]);
    }

    /**
     * Update Program Studi
     */
    public function updateProdi(int $id, array $data): bool {
        $updateData = [
            'name'          => $data['name'],
            'code'          => trim($data['code']),
            'parent_id'     => (int) $data['parent_id'],
            'degree_level'  => $data['degree_level'] ?? 'D4',
            'admin_user_id' => !empty($data['admin_user_id']) ? (int)$data['admin_user_id'] : null,
        ];
        if (isset($data['is_active'])) {
            $updateData['is_active'] = (int) $data['is_active'];
        }
        return $this->update($id, $updateData);
    }
}
