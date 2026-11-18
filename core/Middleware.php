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
}
