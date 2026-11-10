<?php
declare(strict_types=1);

namespace App\Models;

use Core\Model;

class User extends Model {
    protected string $table = 'users';

    public function findByEmail(string $email): ?array {
        return $this->findBy('email', $email);
    }

    public function findByNim(string $nim): ?array {
        return $this->findBy('nim_nip', $nim);
    }

    public function findByNimOrEmail(string $identifier): ?array {
        $stmt = $this->db->prepare("
            SELECT u.*, a.name AS unit_name, a.type AS academic_unit_type 
            FROM {$this->table} u
            LEFT JOIN academic_units a ON u.academic_unit_id = a.id
            WHERE u.email = :id1 OR u.nim_nip = :id2 
            LIMIT 1
        ");
        $stmt->execute(['id1' => $identifier, 'id2' => $identifier]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function registerStudent(array $data): int|string {
        return $this->create([
            'name'             => $data['name'],
            'email'            => $data['email'],
            'password'         => password_hash($data['password'], PASSWORD_BCRYPT),
            'role'             => 'mahasiswa',
            'nim_nip'          => $data['nim'],
            'academic_unit_id' => (int) $data['academic_unit_id'],
            'phone'            => !empty($data['phone']) ? $data['phone'] : null,
            'is_active'        => 1,
        ]);
    }

    public function updatePin(int $userId, string $pin): bool {
        $hash = password_hash($pin, PASSWORD_BCRYPT);
        return $this->update($userId, ['pin_hash' => $hash]);
    }

    public function verifyPin(int $userId, string $pin): bool {
        $user = $this->find($userId);
        if (!$user || empty($user['pin_hash'])) {
            return false;
        }
        return password_verify($pin, $user['pin_hash']);
    }

    public function updateSignature(int $userId, string $signaturePath): bool {
        return $this->update($userId, ['signature_image' => $signaturePath]);
    }
}
