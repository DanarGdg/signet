<?php
declare(strict_types=1);

namespace Tests\Support;

use RuntimeException;

/**
 * Helper bersama untuk menjalankan potongan skrip PHP dalam proses terisolasi
 * agar header()/exit() pada controller streaming tidak menghentikan test runner.
 */
final class IsolatedPhpRunner {
    /**
     * @return array{code:int, stdout:string, stderr:string}
     */
    public static function run(string $phpBody, string $prefix = '.tmp_isolated_'): array {
        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);

        $bootstrap = <<<'PHP'
define('BASE_PATH', dirname(__DIR__, 2));
require_once BASE_PATH . '/app/Helpers/functions.php';
spl_autoload_register(function ($class) {
    $prefixes = [
        'Core\\' => BASE_PATH . '/core/',
        'App\\'  => BASE_PATH . '/app/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (strncmp($prefix, $class, strlen($prefix)) === 0) {
            $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }
    }
});
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
PHP;

        $script = "<?php\n" . $bootstrap . "\n" . $phpBody . "\n";
        $tmpFile = $basePath . '/tests/Unit/' . $prefix . uniqid() . '.php';
        file_put_contents($tmpFile, $script);

        try {
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, $basePath);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses PHP terisolasi.');
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]) ?: '';
            $stderr = stream_get_contents($pipes[2]) ?: '';
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            return ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }
}
