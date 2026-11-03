<?php
declare(strict_types=1);

namespace Core;

use App\Helpers\Session;
use App\Helpers\Flash;

class Middleware {
    public static function execute(string $middlewareName): void {
        if ($middlewareName === 'auth') {
            if (!Session::has('user')) {
                Flash::set('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
                (new Response())->redirect('/login');
            }
        }

        if ($middlewareName === 'guest') {
            if (Session::has('user')) {
                (new Response())->redirect('/dashboard');
            }
        }

        if (str_starts_with($middlewareName, 'role:')) {
            $requiredRoles = array_map('trim', explode(',', substr($middlewareName, 5)));
            $userRole = (string) Session::get('role');

            if (!in_array($userRole, $requiredRoles, true)) {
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
    }
}
