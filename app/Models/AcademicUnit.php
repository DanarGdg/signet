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
