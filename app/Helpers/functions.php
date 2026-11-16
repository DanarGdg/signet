<?php
declare(strict_types=1);

use App\Helpers\Session;

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string {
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

if (!function_exists('home_url_for_role')) {
    /**
     * Halaman beranda default per peran, dipakai login, middleware, dan breadcrumb.
     */
    function home_url_for_role(?string $role): string {
        if ($role === 'master_admin') {
            return '/admin/beranda';
        }
        if ($role === 'staff_tu') {
            return '/staff/dashboard';
        }
        if (in_array($role, ['dosen', 'verifikator', 'penandatangan'], true)) {
            return '/dosen/beranda';
        }
        return '/dashboard';
    }
}
