<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\MintaSuratController;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Pengujian Issue 01:
 * Pembersihan Kode Mati, Pintasan Pengujian UI, dan Penegakan Sesi Autentikasi.
 */
class Issue01DeadCodeAndSessionEnforcementTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDeadCodeFilesAndUnusedRouteImportsRemoved',
            'testUiTestingQueryShortcutsRemovedFromControllers',
            'testDosenMintaSuratRejectsUnauthenticatedAndHasNoStaticFallbacks',
            'testStaffPermintaanDosenRejectsUnauthenticatedAndHasNoStaticFallbacks',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine()];
            }
        }

        return $results;
    }

    public function testDeadCodeFilesAndUnusedRouteImportsRemoved(): void {
        $deadFiles = [
            BASE_PATH . '/app/Models/ArsipSurat.php',
            BASE_PATH . '/app/Controllers/Dosen/HistoryController.php',
            BASE_PATH . '/app/Controllers/Dosen/RequestController.php',
            BASE_PATH . '/app/Views/dosen/perlu-tindakan/tinjau.php',
        ];

        foreach ($deadFiles as $file) {
            if (file_exists($file)) {
                throw new RuntimeException('Berkas mati masih ada: ' . $file);
            }
        }

        $routes = file_get_contents(BASE_PATH . '/config/routes.php');
        if ($routes === false) {
            throw new RuntimeException('Gagal membaca config/routes.php.');
        }
        if (str_contains($routes, 'DosenRequestController') || str_contains($routes, 'DosenHistoryController')) {
            throw new RuntimeException('config/routes.php masih mengimpor controller stub Dosen yang tidak terpakai.');
        }
    }

    public function testUiTestingQueryShortcutsRemovedFromControllers(): void {
        // 1. Pastikan tidak ada pintasan ?state= pada DashboardController, Mahasiswa/SelfSignController, Dosen/SelfSignController
        $stateTargets = [
            BASE_PATH . '/app/Controllers/DashboardController.php',
            BASE_PATH . '/app/Controllers/Mahasiswa/SelfSignController.php',
            BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php',
        ];
        foreach ($stateTargets as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                throw new RuntimeException("Gagal membaca {$file}");
            }
            if (preg_match('/input\([\'"]state[\'"]\)/', $content)) {
                throw new RuntimeException("Pintasan parameter ?state= masih ada di {$file}");
            }
        }

        // 2. Pastikan tidak ada pintasan ?empty= pada MintaSuratController, RiwayatController, DocumentTypeController
        $emptyTargets = [
            BASE_PATH . '/app/Controllers/Dosen/MintaSuratController.php',
            BASE_PATH . '/app/Controllers/Dosen/RiwayatController.php',
            BASE_PATH . '/app/Controllers/Staff/DocumentTypeController.php',
        ];
        foreach ($emptyTargets as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                throw new RuntimeException("Gagal membaca {$file}");
            }
            if (preg_match('/input\([\'"]empty[\'"]\)|\$status\s*===\s*[\'"]empty[\'"]/', $content)) {
                throw new RuntimeException("Pintasan parameter ?empty= masih ada di {$file}");
            }
        }

        // 3. Verifikasi perilaku runtime: Staff DocumentTypeController::index dengan ?empty=1 tetap menampilkan data DB nyata
        $activeTypeCount = (int) $this->db->query("SELECT COUNT(*) FROM document_types WHERE code <> 'SYS-LAINNYA-DOSEN'")->fetchColumn();
        if ($activeTypeCount > 0) {
            $snippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION["user"] = ["id" => 911, "user_id" => 911, "role" => "staff_tu", "academic_unit_id" => 1, "academic_unit_type" => "jurusan", "service_category" => "Admin Jurusan"]; '
                . '$_SESSION["user_id"] = 911; $_SESSION["role"] = "staff_tu"; '
                . '$_GET["empty"] = "1"; $_REQUEST["empty"] = "1"; '
                . 'ob_start(); (new \App\Controllers\Staff\DocumentTypeController())->index(new \Core\Request(), new \Core\Response()); $html = ob_get_clean(); '
                . 'echo str_contains($html, "Belum ada jenis dokumen.") ? "EMPTY_SHORTCUT_ACTIVE" : "REAL_DB_DATA";',
                var_export(BASE_PATH, true)
            );
            $out = $this->runPhpSnippet($snippet);
            if (!str_contains($out, 'REAL_DB_DATA')) {
                throw new RuntimeException('DocumentTypeController::index masih terpengaruh parameter ?empty=1: ' . $out);
            }
        }
    }

    public function testDosenMintaSuratRejectsUnauthenticatedAndHasNoStaticFallbacks(): void {
        // 1. Tanpa sesi login, index/create/store/detail/cancel/download harus redirect ke /login (atau 401 untuk AJAX)
        $methods = [
            ['index', '(new \App\Controllers\Dosen\MintaSuratController())->index(new \Core\Request(), new \Core\Response());'],
            ['create', '(new \App\Controllers\Dosen\MintaSuratController())->create(new \Core\Request(), new \Core\Response());'],
            ['detail', '(new \App\Controllers\Dosen\MintaSuratController())->detail(new \Core\Request(), new \Core\Response(), "1");'],
            ['cancel', '(new \App\Controllers\Dosen\MintaSuratController())->cancel(new \Core\Request(), new \Core\Response(), "1");'],
            ['download', '(new \App\Controllers\Dosen\MintaSuratController())->download(new \Core\Request(), new \Core\Response(), "1");'],
        ];

        foreach ($methods as [$label, $call]) {
            $snippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION = []; echo "BEFORE\n"; %s',
                var_export(BASE_PATH, true),
                $call
            );
            $out = $this->runPhpSnippet($snippet);
            if (!str_contains($out, '/login')) {
                throw new RuntimeException("MintaSuratController::{$label} harus mengarahkan ke /login saat tidak ada sesi. Output: {$out}");
            }
        }

        // Store AJAX tanpa sesi harus mengembalikan JSON 401 / gagal tanpa membuat data
        $ajaxStoreSnippet = sprintf(
            'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
            . '$_SESSION = []; $_SERVER["REQUEST_METHOD"] = "POST"; $_SERVER["HTTP_ACCEPT"] = "application/json"; $_SERVER["HTTP_X_REQUESTED_WITH"] = "XMLHttpRequest"; '
            . '(new \App\Controllers\Dosen\MintaSuratController())->store(new \Core\Request(), new \Core\Response());',
            var_export(BASE_PATH, true)
        );
        $ajaxOut = $this->runPhpSnippet($ajaxStoreSnippet);
        if (!str_contains($ajaxOut, '"success": false') && !str_contains($ajaxOut, '/login')) {
            throw new RuntimeException('MintaSuratController::store (AJAX) harus menolak akses tanpa sesi. Output: ' . $ajaxOut);
        }

        // 2. resolveAvailableDirectedToUnits(null) tidak boleh fallback ke JTIK (ID 1)
        $controller = new MintaSuratController();
        $units = $controller->resolveAvailableDirectedToUnits(null);
        if ($units['jurusan'] !== null || !empty($units['prodis'])) {
            throw new RuntimeException('resolveAvailableDirectedToUnits(null) tidak boleh fallback ke unit statis ID 1.');
        }

        // 3. MintaSuratController::create dengan sesi sah harus berhasil render tanpa error Session::delete()
        $dosenId = (int) $this->db->query("SELECT user_id FROM lecturers LIMIT 1")->fetchColumn();
        if ($dosenId > 0) {
            $createSnippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION["user_id"] = %d; $_SESSION["role"] = "dosen"; '
                . 'ob_start(); (new \App\Controllers\Dosen\MintaSuratController())->create(new \Core\Request(), new \Core\Response()); $html = ob_get_clean(); '
                . 'echo str_contains($html, "Buat Permintaan") ? "CREATE_OK" : "CREATE_FAIL";',
                var_export(BASE_PATH, true),
                $dosenId
            );
            $createOut = $this->runPhpSnippet($createSnippet);
            if (!str_contains($createOut, 'CREATE_OK')) {
                throw new RuntimeException('MintaSuratController::create gagal dirender untuk dosen terautentikasi: ' . $createOut);
            }
        }
    }

    public function testStaffPermintaanDosenRejectsUnauthenticatedAndHasNoStaticFallbacks(): void {
        $methods = [
            ['index', '(new \App\Controllers\Staff\PermintaanDosenController())->index(new \Core\Request(), new \Core\Response());'],
            ['detail', '(new \App\Controllers\Staff\PermintaanDosenController())->detail(new \Core\Request(), new \Core\Response(), "1");'],
            ['send', '(new \App\Controllers\Staff\PermintaanDosenController())->send(new \Core\Request(), new \Core\Response(), "1");'],
            ['reject', '(new \App\Controllers\Staff\PermintaanDosenController())->reject(new \Core\Request(), new \Core\Response(), "1");'],
        ];

        foreach ($methods as [$label, $call]) {
            $snippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION = []; echo "BEFORE\n"; %s',
                var_export(BASE_PATH, true),
                $call
            );
            $out = $this->runPhpSnippet($snippet);
            if (!str_contains($out, '/login')) {
                throw new RuntimeException("Staff\\PermintaanDosenController::{$label} harus mengarahkan ke /login saat tidak ada sesi. Output: {$out}");
            }
        }

        // Pastikan tidak ada fallback ?: 2 atau $userId = 7 di source controller terkait
        $staffCtrl = file_get_contents(BASE_PATH . '/app/Controllers/Staff/PermintaanDosenController.php');
        if ($staffCtrl === false || str_contains($staffCtrl, '?: 2') || str_contains($staffCtrl, ': 1;')) {
            throw new RuntimeException('Staff\\PermintaanDosenController.php masih mengandung fallback ID statis.');
        }

        // 2. Peran yang salah (misal mahasiswa) harus ditolak (HTTP 403 / redirect) saat mengakses MintaSuratController atau Staff\PermintaanDosenController
        $mhsId = (int) $this->db->query("SELECT user_id FROM students LIMIT 1")->fetchColumn();
        if ($mhsId > 0) {
            $wrongRoleSnippet = sprintf(
                'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
                . '$_SESSION["user_id"] = %d; $_SESSION["role"] = "mahasiswa"; '
                . '$_SERVER["HTTP_ACCEPT"] = "application/json"; '
                . '(new \App\Controllers\Staff\PermintaanDosenController())->index(new \Core\Request(), new \Core\Response());',
                var_export(BASE_PATH, true),
                $mhsId
            );
            $wrongRoleOut = $this->runPhpSnippet($wrongRoleSnippet);
            if (!str_contains($wrongRoleOut, 'Akses ditolak')) {
                throw new RuntimeException('Staff\\PermintaanDosenController::index harus menolak peran non-staff_tu: ' . $wrongRoleOut);
            }
        }
    }

    private function runPhpSnippet(string $code): string {
        $tmpFile = tempnam(sys_get_temp_dir(), 'signet_issue01_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk pengujian.');
        }
        $bootstrap = "<?php\n"
            . "spl_autoload_register(function (\$class) {\n"
            . "    foreach (['Core\\\\' => 'core/', 'App\\\\' => 'app/'] as \$prefix => \$dir) {\n"
            . "        if (strncmp(\$prefix, \$class, strlen(\$prefix)) === 0) {\n"
            . "            \$file = " . var_export(BASE_PATH . '/', true) . " . \$dir . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';\n"
            . "            if (file_exists(\$file)) require_once \$file;\n"
            . "        }\n"
            . "    }\n"
            . "});\n"
            . $code;
        file_put_contents($tmpFile, $bootstrap);
        $cmd = 'php ' . escapeshellarg($tmpFile) . ' 2>&1';
        $output = shell_exec($cmd) ?? '';
        @unlink($tmpFile);
        return $output;
    }
}
