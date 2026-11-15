<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentTemplate extends Model {
    protected string $table = 'document_templates';

    /**
     * Mengambil template dokumen yang aktif untuk unit akademik mahasiswa.
     * Mengisolasi data berdasarkan unit akademik (Boxing Jurusan).
     */
    public function getTemplatesForUser(int $academicUnitId, ?string $search = null, ?string $category = null): array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS type_category,
                   dty.requires_letter_number,
                   COALESCE(su.name, lu.name, stu.name, 'Admin') AS uploader_name,
                   COALESCE(au.name, 'Semua Prodi') AS unit_name
            FROM {$this->table} dt
            JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN students su ON su.user_id = u.id
            LEFT JOIN lecturers lu ON lu.user_id = u.id
            LEFT JOIN staff stu ON stu.user_id = u.id
            WHERE dt.is_active = 1
              AND (dt.academic_unit_id IS NULL OR dt.academic_unit_id = :unit_id OR dt.academic_unit_id = 1)
        ";

        $params = ['unit_id' => $academicUnitId];

        if (!empty($search)) {
            $sql .= " AND (dt.name LIKE :search_name OR dt.description LIKE :search_desc)";
            $params['search_name'] = "%{$search}%";
            $params['search_desc'] = "%{$search}%";
        }

        if (!empty($category) && $category !== 'semua') {
            $sql .= " AND (dty.category = :category OR dt.name LIKE :cat_search)";
            $params['category'] = $category;
            $params['cat_search'] = "%{$category}%";
        }

        $sql .= " ORDER BY dt.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Mengambil daftar template surat untuk halaman Staff TU (Figma #276:414).
     */
    public function getStaffTemplates(?string $search = null, ?string $category = null, ?int $unitId = null): array {
        return $this->getBaselineTemplates($search, $category);
    }

    /**
     * Mengambil riwayat versi template dokumen (Figma #268:794).
     */
    public function getVersions(int $templateId): array {
        $versions = $this->getBaselineVersions($templateId);
        if (!empty($_SESSION['staff_template_versions'][$templateId]) && is_array($_SESSION['staff_template_versions'][$templateId])) {
            $versions = $_SESSION['staff_template_versions'][$templateId];
        }
        return $versions;
    }

    /**
     * Pastikan tabel document_template_versions tersedia.
     */
    private function ensureVersionsTable(): void {
        try {
            $this->db->exec("
                CREATE TABLE IF NOT EXISTS document_template_versions (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    template_id INT NOT NULL,
                    version_string VARCHAR(20) NOT NULL,
                    version_number INT NOT NULL DEFAULT 1,
                    file_path VARCHAR(500) NOT NULL,
                    file_name VARCHAR(255) NULL,
                    file_size_kb INT DEFAULT 48,
                    change_notes TEXT NULL,
                    system_placeholders TEXT NULL,
                    is_active TINYINT(1) DEFAULT 0,
                    uploaded_by INT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_template (template_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");
        } catch (\Exception $e) {
            // Ignore if permissions or DB isolated
        }
    }

    /**
     * Baseline dummy templates sesuai persis dengan Figma #276:414
     */
    public function getBaselineTemplates(?string $search = null, ?string $category = null): array {
        $items = [
            [
                'id' => 1,
                'name' => 'Surat Peminjaman Ruang Laboratorium',
                'category_badge' => 'Peminjaman',
                'is_new' => true,
                'file_name' => 'template-surat-peminjaman-ruangan-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Dewi Lestari',
                'file_path' => 'storage/templates/template-surat-peminjaman-ruangan-v2.1.docx',
            ],
            [
                'id' => 2,
                'name' => 'Surat Undangan Rapat Jurusan',
                'category_badge' => 'Undangan',
                'is_new' => false,
                'file_name' => 'template-surat-undangan-rapat-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Nadia Putri',
                'file_path' => 'storage/templates/template-surat-undangan-rapat-v2.1.docx',
            ],
            [
                'id' => 3,
                'name' => 'Surat Pengantar Kegiatan Jurusan',
                'category_badge' => 'Kegiatan',
                'is_new' => false,
                'file_name' => 'template-surat-pengantar-kegiatan-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Nadia Putri',
                'file_path' => 'storage/templates/template-surat-pengantar-kegiatan-v2.1.docx',
            ],
            [
                'id' => 4,
                'name' => 'Nota Dinas Jurusan',
                'category_badge' => 'Internal',
                'is_new' => false,
                'file_name' => 'template-nota-dinas-jurusan-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Dewi Lestari',
                'file_path' => 'storage/templates/template-nota-dinas-jurusan-v2.1.docx',
            ],
            [
                'id' => 5,
                'name' => 'Surat Pemohonan Narasumber',
                'category_badge' => 'Undangan',
                'is_new' => false,
                'file_name' => 'template-surat-pemohonan-narasumber-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Nadia Putri',
                'file_path' => 'storage/templates/template-surat-pemohonan-narasumber-v2.1.docx',
            ],
            [
                'id' => 6,
                'name' => 'Surat Keterangan Kegiatan Mahasiswa',
                'category_badge' => 'Kegiatan',
                'is_new' => false,
                'file_name' => 'template-surat-keterangan-kegiatan-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Nadia Putri',
                'file_path' => 'storage/templates/template-surat-keterangan-kegiatan-v2.1.docx',
            ],
            [
                'id' => 7,
                'name' => 'Surat Permohononan Cuti Akademik',
                'category_badge' => 'Akademik',
                'is_new' => false,
                'file_name' => 'template-surat-pengantar-magang-v2.1.docx',
                'version' => 'v2.1',
                'placeholders_count' => 3,
                'updated_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Nadia Putri',
                'file_path' => 'storage/templates/template-surat-pengantar-magang-v2.1.docx',
            ],
        ];

        if (!empty($_SESSION['staff_custom_templates']) && is_array($_SESSION['staff_custom_templates'])) {
            $items = array_merge($_SESSION['staff_custom_templates'], $items);
        }

        if (!empty($search)) {
            $s = strtolower($search);
            $items = array_filter($items, function($item) use ($s) {
                return str_contains(strtolower($item['name']), $s) || str_contains(strtolower($item['file_name']), $s);
            });
        }

        if (!empty($category) && $category !== 'semua' && $category !== 'Semua') {
            $c = strtolower($category);
            $items = array_filter($items, function($item) use ($c) {
                return strtolower($item['category_badge']) === $c;
            });
        }

        return array_values($items);
    }

    /**
     * Baseline versions matching Figma #268:794
     */
    public function getBaselineVersions(int $templateId): array {
        return [
            [
                'id' => 101,
                'template_id' => $templateId,
                'version_string' => 'v2.1',
                'version_number' => 21,
                'is_active' => 1,
                'created_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Dewi Lestari',
                'change_notes' => 'Nomor surat memakai penanda sistem dan blok tanda tangan Kaprodi ditambahkan.',
                'file_name' => 'template-surat-pengantar-magang-v2.1.docx',
                'file_size_kb' => 48,
                'file_path' => 'storage/templates/template-surat-pengantar-magang-v2.1.docx',
            ],
            [
                'id' => 100,
                'template_id' => $templateId,
                'version_string' => 'v2.0',
                'version_number' => 20,
                'is_active' => 0,
                'created_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Dewi Lestari',
                'change_notes' => 'Nomor surat memakai penanda sistem dan blok tanda tangan Kaprodi ditambahkan.',
                'file_name' => 'template-surat-pengantar-magang-v2.1.docx',
                'file_size_kb' => 48,
                'file_path' => 'storage/templates/template-surat-pengantar-magang-v2.1.docx',
            ],
            [
                'id' => 99,
                'template_id' => $templateId,
                'version_string' => 'v1.4',
                'version_number' => 14,
                'is_active' => 0,
                'created_at_formatted' => '12 Oktober 2026',
                'uploader_name' => 'Dewi Lestari',
                'change_notes' => 'Nomor surat memakai penanda sistem dan blok tanda tangan Kaprodi ditambahkan.',
                'file_name' => 'template-surat-pengantar-magang-v2.1.docx',
                'file_size_kb' => 48,
                'file_path' => 'storage/templates/template-surat-pengantar-magang-v2.1.docx',
            ],
        ];
    }
    public function getDetailsById(int $id): ?array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS type_category,
                   dty.requires_letter_number,
                   dty.description AS type_description,
                   COALESCE(su.name, lu.name, stu.name, 'Admin') AS uploader_name,
                   COALESCE(au.name, 'Semua Prodi') AS unit_name
            FROM {$this->table} dt
            JOIN document_types dty ON dt.document_type_id = dty.id
            LEFT JOIN academic_units au ON dt.academic_unit_id = au.id
            LEFT JOIN users u ON dt.uploaded_by = u.id
            LEFT JOIN students su ON su.user_id = u.id
            LEFT JOIN lecturers lu ON lu.user_id = u.id
            LEFT JOIN staff stu ON stu.user_id = u.id
            WHERE dt.id = :id AND dt.is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
