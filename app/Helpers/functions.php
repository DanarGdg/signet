<?php
declare(strict_types=1);

use App\Helpers\Session;

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        $config = require BASE_PATH . '/config/app.php';
        $baseUrl = rtrim($config['base_url'], '/');
        $path = ltrim($path, '/');
        return $path === '' ? $baseUrl : $baseUrl . '/' . $path;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        $cleanPath = ltrim($path, '/');

        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $publicDir = realpath(BASE_PATH . '/public');
        
        if ($docRoot && $publicDir && $docRoot === $publicDir) {
            return base_url($cleanPath);
        }
        
        return base_url('public/' . $cleanPath);
    }
}

if (!function_exists('e')) {
    function e(?string $value): string {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed {
        $oldInputs = Session::get('old_input', []);
        return $oldInputs[$key] ?? $default;
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array {
        return Session::get('user');
    }
}

if (!function_exists('auth_student_id')) {
    function auth_student_id(): ?int {
        $id = Session::get('student_id');
        if ($id !== null) return (int) $id;
        $user = auth_user();
        return !empty($user['student_id']) ? (int) $user['student_id'] : null;
    }
}

if (!function_exists('auth_staff_id')) {
    function auth_staff_id(): ?int {
        $id = Session::get('staff_id');
        if ($id !== null) return (int) $id;
        $user = auth_user();
        return !empty($user['staff_id']) ? (int) $user['staff_id'] : null;
    }
}

if (!function_exists('auth_lecturer_id')) {
    function auth_lecturer_id(): ?int {
        $id = Session::get('lecturer_id');
        if ($id !== null) return (int) $id;
        $user = auth_user();
        return !empty($user['lecturer_id']) ? (int) $user['lecturer_id'] : null;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool {
        return Session::has('user');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf_token');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('auth_admin_id')) {
    function auth_admin_id(): ?int {
        $id = Session::get('admin_id');
        if ($id !== null) return (int) $id;
        $user = auth_user();
        return !empty($user['admin_id']) ? (int) $user['admin_id'] : null;
    }
}


if (!function_exists('home_url_for_role')) {
    /**
     * Halaman beranda default per peran, dipakai login, middleware, dan breadcrumb.
     * Mendukung 4 peran resmi: master_admin, staff_tu, dosen, mahasiswa.
     */
    function home_url_for_role(?string $role): string {
        return match ($role) {
            'master_admin' => '/admin/beranda',
            'staff_tu'     => '/staff/dashboard',
            'dosen', 'verifikator', 'penandatangan' => '/dosen/beranda',
            'mahasiswa'    => '/dashboard',
            default        => '/dashboard',
        };
    }
}

