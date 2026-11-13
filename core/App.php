<?php
declare(strict_types=1);

namespace Core;

class App {
    public static function run(): void {
        // Atur Error Reporting & Timezone
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
        date_default_timezone_set('Asia/Jakarta');

        // Daftarkan Autoloader PSR-4 Native
        self::registerAutoloader();

        // Muat Composer autoloader jika ada
        if (file_exists(BASE_PATH . '/vendor/autoload.php')) {
            require_once BASE_PATH . '/vendor/autoload.php';
        }

        // Inisialisasi Session jika belum aktif
        if (session_status() === PHP_SESSION_NONE) {
            $sessionPath = BASE_PATH . '/storage/sessions';
            if (!is_dir($sessionPath)) {
                @mkdir($sessionPath, 0777, true);
            }
            // Di Windows, is_writable() pada folder sering menghasilkan false karena NTFS bug di PHP,
            // sehingga save path harus dipasang langsung ke storage/sessions.
            @session_save_path($sessionPath);
            @ini_set('session.save_path', $sessionPath);
            session_start();
        }

        // Muat fungsi helper global
        require_once BASE_PATH . '/app/Helpers/functions.php';

        // Inisialisasi Router & Muat Daftar Route
        $router = new Router();
        require_once BASE_PATH . '/config/routes.php';

        // Proses Request
        $request = new Request();
        $response = new Response();
        $router->resolve($request, $response);
    }

    private static function registerAutoloader(): void {
        spl_autoload_register(function (string $class) {
            $prefixes = [
                'App\\'  => BASE_PATH . '/app/',
                'Core\\' => BASE_PATH . '/core/',
            ];

            foreach ($prefixes as $prefix => $baseDir) {
                $len = strlen($prefix);
                if (strncmp($prefix, $class, $len) !== 0) {
                    continue;
                }

                $relativeClass = substr($class, $len);
                $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

                if (file_exists($file)) {
                    require $file;
                    return;
                }
            }
        });
    }
}
