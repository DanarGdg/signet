<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class AcademicUnit extends Model {
    protected string $table = 'academic_units';

    public function getActiveUnits(): array {
        $stmt = $this->db->query("SELECT * FROM {$this->table} ORDER BY type ASC, name ASC");
        return $stmt->fetchAll();
    }
}
