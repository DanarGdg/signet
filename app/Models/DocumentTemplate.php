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
                   u.name AS uploader_name,
                   au.name AS unit_name
            FROM {$this->table} dt
            JOIN document_types dty ON dt.document_type_id = dty.id
            JOIN academic_units au ON dt.academic_unit_id = au.id
            JOIN users u ON dt.uploaded_by = u.id
            WHERE dt.is_active = 1
              AND (dt.academic_unit_id = :unit_id OR au.parent_id IS NULL)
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
     * Mengambil detail lengkap satu template beserta relasi jenis dokumen dan unitnya.
     */
    public function getDetailsById(int $id): ?array {
        $sql = "
            SELECT dt.*, 
                   dty.name AS type_name, 
                   dty.category AS type_category,
                   dty.requires_letter_number,
                   dty.description AS type_description,
                   u.name AS uploader_name,
                   au.name AS unit_name
            FROM {$this->table} dt
            JOIN document_types dty ON dt.document_type_id = dty.id
            JOIN academic_units au ON dt.academic_unit_id = au.id
            JOIN users u ON dt.uploaded_by = u.id
            WHERE dt.id = :id AND dt.is_active = 1
            LIMIT 1
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
}
