<?php
declare(strict_types=1);

namespace Core;

use App\Helpers\Session;
use App\Helpers\Flash;

class Middleware {
    private static function isAjaxRequest(): bool {
        $xRequestedWith = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        $httpAccept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');
        return $xRequestedWith === 'xmlhttprequest' || str_contains($httpAccept, 'application/json');
    }

    public static function execute(string $middlewareName): void {
        if ($middlewareName === 'auth') {
            if (!Session::has('user')) {
                if (self::isAjaxRequest()) {
                    self::jsonError(401, [
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                        'message' => 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                    ]);
                }
                Flash::set('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
                (new Response())->redirect('/login');
            }

            // Verifikasi akun masih ada dan aktif (is_active = 1) di basis data
            $sessionUser = Session::get('user');
            $userId = (int) (Session::get('user_id') ?? (is_array($sessionUser) ? ($sessionUser['id'] ?? $sessionUser['user_id'] ?? 0) : 0));
            $accountActive = false;
            if ($userId > 0) {
                try {
                    $db = Database::getInstance()->getConnection();
                    if ($db !== null) {
                        $stmt = $db->prepare('SELECT id, role, is_active FROM users WHERE id = :id LIMIT 1');
                        $stmt->execute(['id' => $userId]);
                        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
                        $accountActive = is_array($row) && (int) ($row['is_active'] ?? 0) === 1;
                    }
                } catch (\Throwable $e) {
                    $accountActive = false;
                }
            }

            if (!$accountActive) {
                Session::destroy();
                if (self::isAjaxRequest()) {
                    self::jsonError(401, [
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Akun Anda tidak aktif atau telah dihapus. Silakan masuk kembali.',
                        'message' => 'Akun Anda tidak aktif atau telah dihapus. Silakan masuk kembali.',
                    ]);
                }
                Session::start();
                Flash::set('danger', 'Akun Anda telah dinonaktifkan atau dihapus. Hubungi bagian Tata Usaha.');
                (new Response())->redirect('/login');
            }
        }

        if ($middlewareName === 'guest') {
            if (Session::has('user')) {
                (new Response())->redirect(home_url_for_role((string) Session::get('role')));
            }
        }

        // Pengecekan hak akses berbasis peran tunggal v2: mahasiswa, dosen, staff_tu (ADR 0001)
        if (str_starts_with($middlewareName, 'role:')) {
            $requiredRoles = array_map('trim', explode(',', substr($middlewareName, 5)));
            $userRole = (string) Session::get('role');

            if (!in_array($userRole, $requiredRoles, true)) {
                if (self::isAjaxRequest()) {
                    self::jsonError(403, [
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                        'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                    ]);
                }
                http_response_code(403);
                $viewPath = BASE_PATH . '/app/Views/errors/403.php';
                if (file_exists($viewPath)) {
                    require_once $viewPath;
                } else {
                    echo "<h1>403 Akses Ditolak</h1><p>Anda tidak memiliki hak akses ke halaman ini.</p>";
                }
                exit;
            }
        }

        if ($middlewareName === 'csrf') {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && empty($_POST) && empty($_FILES)) {
                $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
                $postMaxBytes = self::parseIniBytes((string) ini_get('post_max_size'));
                if ($contentLength > 0 && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
                    $sizeMsg = 'Ukuran total unggahan melebihi batas maksimal server (' . ini_get('post_max_size') . '). Kurangi jumlah atau ukuran berkas lalu coba lagi.';
                    if (self::isAjaxRequest()) {
                        self::jsonError(413, [
                            'ok'      => false,
                            'success' => false,
                            'status'  => 'error',
                            'error'   => $sizeMsg,
                            'message' => $sizeMsg,
                        ]);
                    }
                    Flash::set('danger', $sizeMsg);
                    $fallback = Session::has('user') ? home_url_for_role((string) Session::get('role')) : '/login';
                    $target = self::resolveSafeRedirectTarget($_SERVER['HTTP_REFERER'] ?? null, $fallback);
                    (new Response())->redirect($target);
                    exit;
                }
            }

            $token = $_POST['_csrf_token']
                ?? $_SERVER['HTTP_X_CSRF_TOKEN']
                ?? null;

            if (empty($token)) {
                $raw = @file_get_contents('php://input');
                if (!empty($raw)) {
                    $json = json_decode($raw, true);
                    if (is_array($json) && !empty($json['_csrf_token'])) {
                        $token = $json['_csrf_token'];
                    }
                }
            }

            $sessionToken = (string) Session::get('_csrf_token');

            if (empty($sessionToken) || empty($token) || !hash_equals($sessionToken, (string) $token)) {
                if (self::isAjaxRequest()) {
                    self::jsonError(403, [
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Token keamanan (CSRF) kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.',
                        'message' => 'Token CSRF tidak valid atau sesi Anda telah berakhir. Silakan muat ulang halaman.',
                    ]);
                }

                Flash::set('danger', 'Validasi keamanan formulir gagal (CSRF mismatch). Silakan coba kembali.');
                $fallback = Session::has('user') ? home_url_for_role((string) Session::get('role')) : '/login';
                $target = self::resolveSafeRedirectTarget($_SERVER['HTTP_REFERER'] ?? null, $fallback);
                (new Response())->redirect($target);
                exit;
            }
        }
    }

    /**
     * Memastikan target redirect berasal dari origin yang sama (mencegah open redirect via HTTP_REFERER).
     */
    public static function resolveSafeRedirectTarget(?string $referer, string $fallback = '/dashboard'): string {
        $raw = trim((string) ($referer ?? ''));
        if ($raw === '') {
            return $fallback;
        }

        // Izinkan path relatif internal (dimulai '/' tunggal, bukan '//' atau '/\' yang dinormalisasi browser)
        if (
            str_starts_with($raw, '/')
            && !str_starts_with($raw, '//')
            && !str_starts_with($raw, '/\\')
            && !preg_match('/[\r\n]/', $raw)
        ) {
            return $raw;
        }

        $parsed = @parse_url($raw);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return $fallback;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return $fallback;
        }

        $allowedOrigins = [];
        $httpHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($httpHost !== '') {
            $reqScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $parsedReq = @parse_url($reqScheme . '://' . $httpHost);
            if (is_array($parsedReq) && !empty($parsedReq['host'])) {
                $rPort = $parsedReq['port'] ?? ($reqScheme === 'https' ? 443 : 80);
                $allowedOrigins[] = $reqScheme . '://' . strtolower((string) $parsedReq['host']) . ':' . $rPort;
            }
        }

        if (function_exists('base_url')) {
            $baseParsed = @parse_url(base_url('/'));
            if (is_array($baseParsed) && !empty($baseParsed['host'])) {
                $bScheme = strtolower((string) ($baseParsed['scheme'] ?? 'http'));
                $bPort   = $baseParsed['port'] ?? ($bScheme === 'https' ? 443 : 80);
                $allowedOrigins[] = $bScheme . '://' . strtolower((string) $baseParsed['host']) . ':' . $bPort;
            }
        }

        $refPort   = $parsed['port'] ?? ($scheme === 'https' ? 443 : 80);
        $refOrigin = $scheme . '://' . strtolower((string) $parsed['host']) . ':' . $refPort;

        if (!in_array($refOrigin, $allowedOrigins, true)) {
            return $fallback;
        }

        $path = (string) ($parsed['path'] ?? '/');
        if ($path === '' || !str_starts_with($path, '/')) {
            $path = '/' . ltrim($path, '/');
        }
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? ('?' . $parsed['query']) : '';
        return $path . $query;
    }

    /** @param array<string, mixed> $payload */
    private static function jsonError(int $status, array $payload): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    private static function parseIniBytes(string $val): int {
        $val = trim($val);
        if ($val === '' || $val === '0') {
            return 0;
        }
        $unit = strtolower(substr($val, -1));
        $num  = (int) $val;
        return match ($unit) {
            'g' => $num * 1024 * 1024 * 1024,
            'm' => $num * 1024 * 1024,
            'k' => $num * 1024,
            default => $num,
        };
    }
}
