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

if (!function_exists('format_file_size')) {
    /**
     * Konversi ukuran berkas dalam bytes menjadi representasi ramah pengguna (KB atau MB).
     * Sesuai spesifikasi:
     * - < 1 MB: diformat dalam integer KB.
     * - >= 1 MB: diformat dalam MB dengan 1 desimal.
     */
    function format_file_size(?int $bytes): string {
        $bytes = (int) ($bytes ?? 0);
        if ($bytes <= 0) {
            return '0 KB';
        }

        if ($bytes < 1048576) {
            $kb = (int) round($bytes / 1024);
            return max(1, $kb) . ' KB';
        }

        $mb = $bytes / 1048576;
        return number_format($mb, 1, '.', '') . ' MB';
    }
}

if (!function_exists('resolve_document_file_size')) {
    /**
     * Resolusi ukuran berkas bertingkat:
     * 1. Membaca kolom file_size dari versi berkas aktif (document_versions)
     * 2. Membaca kolom file_size dari entitas dokumen
     * 3. Fallback membaca filesize() berkas fisik di server storage
     */
    function resolve_document_file_size(array $doc, ?array $activeVersion = null): int {
        if (!empty($activeVersion['file_size']) && (int) $activeVersion['file_size'] > 0) {
            return (int) $activeVersion['file_size'];
        }

        if (!empty($doc['file_size']) && (int) $doc['file_size'] > 0) {
            return (int) $doc['file_size'];
        }

        $path = $activeVersion['file_path'] ?? ($doc['file_path'] ?? '');
        $resolved = resolve_stored_file_path($path);
        if ($resolved !== null) {
            $size = @filesize($resolved);
            if ($size !== false && $size > 0) {
                return (int) $size;
            }
        } elseif (!empty($path) && is_file($path)) {
            $size = @filesize($path);
            if ($size !== false && $size > 0) {
                return (int) $size;
            }
        }

        return 0;
    }
}

if (!function_exists('resolve_stored_file_path')) {
    /**
     * Resolusi jalur berkas fisik yang tersimpan di kolom basis data.
     * Tidak pernah menyubstitusi berkas contoh atau membuat berkas dummy.
     */
    function resolve_stored_file_path(?string $storedPath): ?string {
        $trimmed = trim((string) $storedPath);
        if ($trimmed === '') {
            return null;
        }

        $relPath = ltrim($trimmed, '/\\');
        $candidates = [
            BASE_PATH . '/' . $relPath,
            BASE_PATH . '/public/' . $relPath,
            BASE_PATH . '/storage/' . $relPath,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}

