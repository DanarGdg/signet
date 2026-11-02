<?php
declare(strict_types=1);

namespace App\Helpers;

class Flash {
    public static function set(string $type, string $message): void {
        $_SESSION['flash'][$type] = $message;
    }

    public static function get(string $type): ?string {
        if (isset($_SESSION['flash'][$type])) {
            $message = $_SESSION['flash'][$type];
            unset($_SESSION['flash'][$type]);
            return $message;
        }
        return null;
    }

    public static function has(string $type): bool {
        return isset($_SESSION['flash'][$type]);
    }

    public static function all(): array {
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $flashes;
    }
}
