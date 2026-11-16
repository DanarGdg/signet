<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class Admin extends Model {
    protected string $table = 'admins';

    public function findByUserId(int $userId): ?array {
        return $this->findBy('user_id', $userId);
    }

    public function findByNip(string $nip): ?array {
        return $this->findBy('nip', $nip);
    }
}
