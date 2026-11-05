<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class DocumentType extends Model {
    protected string $table = 'document_types';

    /**
     * Mengambil daftar seluruh jenis dokumen yang aktif
     */
    public function getActiveTypes(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} WHERE is_active = 1 ORDER BY name ASC");
        return $stmt->fetchAll();
    }
}
