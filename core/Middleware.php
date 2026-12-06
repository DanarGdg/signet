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
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                        'message' => 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                    ]);
                    exit;
                }
                Flash::set('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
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
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                        'message' => 'Anda tidak memiliki hak akses untuk tindakan ini.',
                    ]);
                    exit;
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
                        http_response_code(413);
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode([
                            'ok'      => false,
                            'success' => false,
                            'status'  => 'error',
                            'error'   => $sizeMsg,
                            'message' => $sizeMsg,
                        ]);
                        exit;
                    }
                    Flash::set('danger', $sizeMsg);
                    $referer = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
                    (new Response())->redirect($referer);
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
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'ok'      => false,
                        'status'  => 'error',
                        'error'   => 'Token keamanan (CSRF) kedaluwarsa. Silakan muat ulang halaman lalu coba lagi.',
                        'message' => 'Token CSRF tidak valid atau sesi Anda telah berakhir. Silakan muat ulang halaman.',
                    ]);
                    exit;
                }

                Flash::set('danger', 'Validasi keamanan formulir gagal (CSRF mismatch). Silakan coba kembali.');
                $referer = $_SERVER['HTTP_REFERER'] ?? '/dashboard';
                (new Response())->redirect($referer);
                exit;
            }
        }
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
