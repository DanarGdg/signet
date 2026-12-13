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
        if ($id !== null) {
            return (int) $id;
        }
        $user = auth_user();
        return !empty($user['student_id']) ? (int) $user['student_id'] : null;
    }
}

if (!function_exists('auth_staff_id')) {
    function auth_staff_id(): ?int {
        $id = Session::get('staff_id');
        if ($id !== null) {
            return (int) $id;
        }
        $user = auth_user();
        return !empty($user['staff_id']) ? (int) $user['staff_id'] : null;
    }
}

if (!function_exists('auth_lecturer_id')) {
    function auth_lecturer_id(): ?int {
        $id = Session::get('lecturer_id');
        if ($id !== null) {
            return (int) $id;
        }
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
        if ($id !== null) {
            return (int) $id;
        }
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

if (!function_exists('strip_unit_prefix')) {
    /**
     * Menghapus prefiks unit ('Staff TU', 'Jurusan', 'Program Studi', 'Prodi') di awal nama unit.
     */
    function strip_unit_prefix(string $unitName): string {
        $stripped = preg_replace('/^(staff\s+tu\s+)?(jurusan|program\s+studi|prodi)\s+/i', '', trim($unitName));
        return trim((string) ($stripped !== null ? $stripped : $unitName));
    }
}

if (!function_exists('format_unit_label')) {
    /**
     * Memformat nama unit akademik dengan prefiks opsional (mis. 'Jurusan' atau 'Prodi')
     * tanpa menggandakan prefiks jika nama unit sudah memuat 'Jurusan', 'Program Studi', atau 'Prodi'.
     */
    function format_unit_label(string $unitName, string $prefix = ''): string {
        $unit = trim($unitName);
        if ($unit === '') {
            return '';
        }

        $cleanPrefix = trim($prefix);
        if ($cleanPrefix === '' || strip_unit_prefix($unit) !== $unit) {
            return $unit;
        }

        return $cleanPrefix . ' ' . $unit;
    }
}

if (!function_exists('format_staff_tu_unit_label')) {
    /**
     * Memformat label unit Staff TU ('Staff TU Jurusan ...' atau 'Staff TU Program Studi ...')
     * tanpa menggandakan kata 'Jurusan' atau 'Program Studi'/'Prodi' di depan nama unit.
     */
    function format_staff_tu_unit_label(string $unitName, string $scope = 'prodi'): string {
        $scopePrefix = (strtolower(trim($scope)) === 'jurusan')
            ? 'Staff TU Jurusan'
            : 'Staff TU Program Studi';

        $unit = trim($unitName);
        if ($unit === '' || $unit === '-') {
            return $scopePrefix . ($unit === '-' ? ' -' : '');
        }

        $cleanUnit = strip_unit_prefix($unit);
        return $scopePrefix . ' ' . ($cleanUnit !== '' ? $cleanUnit : $unit);
    }
}

if (!function_exists('format_position_with_unit')) {
    /**
     * Menggabungkan label jabatan dengan nama unit tanpa menggandakan nama unit
     * maupun prefiks tingkat unit ('Jurusan', 'Program Studi', 'Prodi') yang tumpang tindih.
     */
    function format_position_with_unit(string $position, string $unitName): string {
        $pos = trim($position);
        $unit = trim($unitName);
        if ($pos === '') {
            return $unit;
        }
        if ($unit === '') {
            return $pos;
        }

        $unitBase = strip_unit_prefix($unit);
        if (stripos($pos, $unit) !== false || ($unitBase !== '' && stripos($pos, $unitBase) !== false)) {
            return $pos;
        }

        if ($unitBase !== '' && $unitBase !== $unit && preg_match('/\b(jurusan|program\s+studi|prodi)\s*$/i', $pos) === 1) {
            return $pos . ' ' . $unitBase;
        }

        return $pos . ' ' . $unit;
    }
}

if (!function_exists('format_indo_date')) {
    /**
     * Memformat tanggal/waktu ke bahasa Indonesia (zona Asia/Jakarta) secara aman.
     */
    function format_indo_date(?string $dateStr, bool $withTime = false, bool $shortMonth = false): string {
        $trimmed = trim((string) ($dateStr ?? ''));
        if ($trimmed === '') {
            return '-';
        }
        $ts = strtotime($trimmed);
        if ($ts === false) {
            return '-';
        }
        $tz = new DateTimeZone('Asia/Jakarta');
        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
        $months = $shortMonth
            ? [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des']
            : [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $day = $dt->format('j');
        $mon = $months[(int) $dt->format('n')] ?? $dt->format('M');
        $year = $dt->format('Y');
        if ($withTime) {
            return "{$day} {$mon} {$year}, " . $dt->format('H.i');
        }
        return "{$day} {$mon} {$year}";
    }
}

if (!function_exists('format_lecturer_request_signed_by_info')) {
    /**
     * Memformat label ringkas `<Penandatangan aktual> · <tanggal Indonesia>` untuk Tiket Permintaan Dosen
     * berstatus `selesai` pada jalur resmi. Mengembalikan null untuk tiket non-`selesai` atau kirim langsung.
     *
     * @param array<string, mixed> $row
     */
    function format_lecturer_request_signed_by_info(array $row): ?string {
        if (!empty($row['is_sent_without_official']) || strtolower(trim((string) ($row['status'] ?? ''))) !== 'selesai') {
            return null;
        }

        $signerLabel = trim((string) ($row['actual_signer_name'] ?? ''));
        if ($signerLabel === '') {
            $signerLabel = 'Pejabat';
        }

        $signedDateRaw = $row['actual_signed_at']
            ?? ($row['sent_at'] ?? ($row['updated_at'] ?? ($row['created_at'] ?? null)));
        $dateLabel = !empty($signedDateRaw)
            ? format_indo_date((string) $signedDateRaw, false, true)
            : '-';

        return $signerLabel . ' · ' . $dateLabel;
    }
}
