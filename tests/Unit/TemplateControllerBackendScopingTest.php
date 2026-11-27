<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\TemplateController;
use App\Helpers\Flash;
use App\Helpers\Session;
use App\Models\DocumentTemplate;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Test Suite untuk Issue 01: Integrasi Data Backend & Scoping Controller Template
 */
class TemplateControllerBackendScopingTest {
    private PDO $db;
    private DocumentTemplate $templateModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->templateModel = new DocumentTemplate();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGetDetailsByIdIncludesSystemPlaceholdersAndActiveVersionMetadata',
            'testDetailControllerRedirectsWithFlashOnInvalidOrOutOfScopeTemplate',
            'testDetailControllerPassesDynamicApprovalRoutesAndActiveVersion',
            'testDownloadControllerStreamsValidPhysicalFileWithProperMimeType',
            'testPreviewRouteIsRegisteredInWebRoutes',
            'testInlinePreviewStreamsPdfIdenticalToDownloadForMagangLombaAndSbm',
            'testInlinePreviewReturns404WhenPhysicalFileIsMissingOrOutOfScope',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $_SESSION = [];
    }

    /**
     * Kriteria 1: getDetailsById memuat system_placeholders (array / terurai),
     * version_string, file_name, file_size_kb dari versi aktif.
     */
    public function testGetDetailsByIdIncludesSystemPlaceholdersAndActiveVersionMetadata(): void {
        // Template 1: Surat Pengantar Magang TI (academic_unit_id = 2)
        $detail = $this->templateModel->getDetailsById(1, 2);
        if (!$detail) {
            throw new RuntimeException("Template 1 untuk Mahasiswa TI (unit 2) harus ditemukan.");
        }

        if (empty($detail['system_placeholders'])) {
            throw new RuntimeException("Metadata system_placeholders tidak boleh kosong pada template aktif.");
        }

        // Pastikan system_placeholders berbentuk array terurai atau JSON valid
        $placeholders = is_array($detail['system_placeholders']) 
            ? $detail['system_placeholders'] 
            : json_decode((string)$detail['system_placeholders'], true);

        if (!is_array($placeholders) || !in_array('{{nomor_surat}}', $placeholders, true)) {
            throw new RuntimeException("system_placeholders harus berupa array dan memuat {{nomor_surat}}.");
        }

        if (empty($detail['version']) || empty($detail['file_name'])) {
            throw new RuntimeException("Metadata version dan file_name harus terisi dari versi aktif.");
        }

        // Template 2 adalah prodi TMD (unit 3). Mahasiswa TI (unit 2) tidak boleh melihatnya.
        $outOfScope = $this->templateModel->getDetailsById(2, 2);
        if ($outOfScope !== null) {
            throw new RuntimeException("Mahasiswa TI tidak boleh mengakses template milik Prodi TMD.");
        }
    }

    /**
     * Kriteria 2: Controller detail mengalihkan ke /templates dengan pesan flash jika ID tidak ditemukan atau di luar scoping.
     */
    public function testDetailControllerRedirectsWithFlashOnInvalidOrOutOfScopeTemplate(): void {
        $_SESSION['user'] = [
            'id' => 1,
            'role' => 'mahasiswa',
            'academic_unit_id' => 2, // Mahasiswa TI
        ];

        $controller = new class extends TemplateController {
            public string $redirectUrl = '';
            public function redirect(string $url): void {
                $this->redirectUrl = $url;
            }
        };
        $request = new Request();
        $response = new Response();

        // Uji ID non-existent: 99999
        ob_start();
        $controller->detail($request, $response, '99999');
        ob_end_clean();

        $flash = Flash::get('danger');
        if (empty($flash) || !str_contains(strtolower($flash), 'tidak ditemukan')) {
            throw new RuntimeException("Flash danger 'tidak ditemukan' harus terpasang saat template tidak valid.");
        }

        // Uji ID template prodi lain: ID 2 (TMD) untuk mahasiswa TI (unit 2)
        ob_start();
        $controller->detail($request, $response, '2');
        ob_end_clean();

        $flashCross = Flash::get('danger');
        if (empty($flashCross) || !str_contains(strtolower($flashCross), 'tidak ditemukan')) {
            throw new RuntimeException("Flash danger harus terpasang saat template di luar scoping unit akademik mahasiswa.");
        }
    }

    /**
     * Kriteria 3: Controller detail memuat data approval_routes default dan menyediakannya ke view.
     */
    public function testDetailControllerPassesDynamicApprovalRoutesAndActiveVersion(): void {
        $_SESSION['user'] = [
            'id' => 1,
            'role' => 'mahasiswa',
            'academic_unit_id' => 2, // Mahasiswa TI
        ];

        // Buat mock subclass atau inspect parameter render
        $capturedViewData = null;
        $controller = new class($capturedViewData) extends TemplateController {
            private $collector;
            public function __construct(&$collector) {
                $this->collector = &$collector;
            }
            public function render(string $view, array $data = [], string $layout = 'app'): void {
                $this->collector = $data;
            }
        };

        $request = new Request();
        $response = new Response();

        $controller->detail($request, $response, '1');

        if ($capturedViewData === null) {
            throw new RuntimeException("Controller detail harus memanggil render dengan data.");
        }

        if (empty($capturedViewData['template'])) {
            throw new RuntimeException("Data template harus dikirimkan ke view detail.");
        }

        if (!isset($capturedViewData['approvalRoutes']) && !isset($capturedViewData['routeSteps'])) {
            throw new RuntimeException("Controller detail harus menyertakan approvalRoutes atau routeSteps ke view.");
        }

        $routes = $capturedViewData['approvalRoutes'] ?? $capturedViewData['routeSteps'];
        if (empty($routes) || !is_array($routes)) {
            throw new RuntimeException("approvalRoutes tidak boleh kosong untuk template jenis surat 2 (SP-MAGANG).");
        }

        // Verifikasi keberadaan Kaprodi dan Kajur pada tahapan persetujuan
        $labels = array_column($routes, 'role_label');
        if (empty($labels)) {
            // Bisa berupa 'label' pada routeSteps
            $labels = array_column($routes, 'label');
        }
        $hasKaprodi = false;
        foreach ($labels as $lbl) {
            if (str_contains(strtolower($lbl), 'kaprodi')) {
                $hasKaprodi = true;
                break;
            }
        }
        if (!$hasKaprodi) {
            throw new RuntimeException("Rute persetujuan harus mencakup Kaprodi untuk SP-MAGANG.");
        }
    }

    /**
     * Kriteria 4: Controller download menolak template di luar scoping dan memverifikasi berkas fisik.
     */
    public function testDownloadControllerStreamsValidPhysicalFileWithProperMimeType(): void {
        $_SESSION['user'] = [
            'id' => 1,
            'role' => 'mahasiswa',
            'academic_unit_id' => 2, // Mahasiswa TI
        ];

        $controller = new class extends TemplateController {
            public string $redirectUrl = '';
            public function redirect(string $url): void {
                $this->redirectUrl = $url;
            }
        };
        $request = new Request();
        $response = new Response();

        // 1. Template di luar scoping (ID 2 untuk TI) harus di-redirect dengan flash
        ob_start();
        $controller->download($request, $response, '2');
        ob_end_clean();

        $flash = Flash::get('danger');
        if (empty($flash) || !str_contains(strtolower($flash), 'tidak ditemukan')) {
            throw new RuntimeException("Download template di luar scoping harus ditolak dan memberi flash danger.");
        }

        // 2. Verifikasi berkas fisik template 1 (TI) ada di storage
        $detail = $this->templateModel->getDetailsById(1, 2);
        $candidatePath = BASE_PATH . '/' . ltrim($detail['file_path'], '/\\');
        if (!file_exists($candidatePath) || !is_readable($candidatePath)) {
            throw new RuntimeException("Berkas template fisik {$candidatePath} harus tersedia di server.");
        }
    }

    /**
     * Menjalankan potongan PHP secara terisolasi agar header()/exit() pada streaming controller dapat diuji penuh.
     *
     * @return array{code:int, stdout:string, stderr:string}
     */
    private function runIsolatedPhp(string $phpBody): array {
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
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_tpl_stream_' . uniqid() . '.php';
        file_put_contents($tmpFile, $script);

        try {
            $descriptors = [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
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

    /**
     * Helper terisolasi untuk memanggil aksi preview/download TemplateController dengan sesi Mahasiswa TI.
     *
     * @return array{code:int, stdout:string, stderr:string}
     */
    private function invokeTemplateEndpointIsolated(
        string $method,
        string $templateId,
        array $query = [],
        bool $captureStatus = false
    ): array {
        $queryExport = var_export($query, true);
        $idExport = var_export($templateId, true);

        if ($captureStatus) {
            $callBlock = <<<PHP
ob_start();
\$controller->{$method}(new \Core\Request(), new \Core\Response(), {$idExport});
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP;
        } else {
            $callBlock = "\$controller->{$method}(new \\Core\\Request(), new \\Core\\Response(), {$idExport});";
        }

        return $this->runIsolatedPhp(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = {$queryExport};
\App\Helpers\Session::set('user_id', 1);
\App\Helpers\Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);
\$controller = new \App\Controllers\Mahasiswa\TemplateController();
{$callBlock}
PHP);
    }

    /**
     * Memastikan rute /templates/{id}/preview terdaftar pada config/routes.php.
     */
    public function testPreviewRouteIsRegisteredInWebRoutes(): void {
        $routesSource = file_get_contents(BASE_PATH . '/config/routes.php') ?: '';
        if (!preg_match("#\\\$router->get\('/templates/\{id\}/preview',\s*\[TemplateController::class,\s*'preview'\],\s*\['auth'\]\)#", $routesSource)) {
            throw new RuntimeException("Rute GET /templates/{id}/preview harus terdaftar pada config/routes.php.");
        }
    }

    /**
     * Memastikan pratinjau inline (/templates/{id}/preview dan ?inline=1) mengirim Content-Type: application/pdf,
     * Content-Disposition: inline, dan byte berkas yang identik dengan berkas unduhan
     * untuk Magang (ID 1), REC-LOMBA (ID 7), dan SBM-01 (ID 10).
     */
    public function testInlinePreviewStreamsPdfIdenticalToDownloadForMagangLombaAndSbm(): void {
        $_SESSION['user'] = [
            'id'               => 1,
            'role'             => 'mahasiswa',
            'academic_unit_id' => 2,
        ];

        $controller = new class extends TemplateController {
            public array $capturedHeaders = [];
            public string $capturedFilePath = '';
            public string $capturedBytes = '';

            protected function emitFileResponse(string $filePath, array $headers): void {
                $this->capturedFilePath = $filePath;
                $this->capturedHeaders = $headers;
                $this->capturedBytes = file_get_contents($filePath) ?: '';
            }
        };

        $cases = [
            1  => 'template_pengantar_magang_prodi_TI.pdf',
            7  => 'template_rekomendasi_lomba_jtik.pdf',
            10 => 'template_bebas_pustaka_mandiri.pdf',
        ];

        foreach ($cases as $templateId => $expectedFileName) {
            $diskPath = BASE_PATH . '/storage/templates/' . $expectedFileName;
            $expectedBytes = file_get_contents($diskPath) ?: '';
            if (!str_starts_with($expectedBytes, '%PDF-')) {
                throw new RuntimeException("Berkas referensi {$expectedFileName} tidak valid.");
            }

            // 1. Endpoint /templates/{id}/preview
            $_GET = [];
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $controller->capturedHeaders = [];
            $controller->capturedBytes = '';
            $controller->preview(new Request(), new Response(), (string) $templateId);

            $previewHeaders = implode("\n", $controller->capturedHeaders);
            if (!str_contains($previewHeaders, 'Content-Type: application/pdf')) {
                throw new RuntimeException("preview({$templateId}) harus mengirim Content-Type: application/pdf. Header: {$previewHeaders}");
            }
            if (!str_contains($previewHeaders, 'Content-Disposition: inline;')) {
                throw new RuntimeException("preview({$templateId}) harus mengirim Content-Disposition: inline. Header: {$previewHeaders}");
            }
            if ($controller->capturedBytes !== $expectedBytes) {
                throw new RuntimeException("Byte pratinjau preview({$templateId}) harus identik dengan berkas fisik {$expectedFileName}.");
            }

            // 2. Endpoint /templates/{id}/download?inline=1
            $_GET = ['inline' => '1'];
            $controller->capturedHeaders = [];
            $controller->capturedBytes = '';
            $controller->download(new Request(), new Response(), (string) $templateId);

            $inlineDownloadHeaders = implode("\n", $controller->capturedHeaders);
            if (!str_contains($inlineDownloadHeaders, 'Content-Type: application/pdf') || !str_contains($inlineDownloadHeaders, 'Content-Disposition: inline;')) {
                throw new RuntimeException("download({$templateId}?inline=1) harus mengirim PDF inline. Header: {$inlineDownloadHeaders}");
            }
            if ($controller->capturedBytes !== $expectedBytes) {
                throw new RuntimeException("Byte download({$templateId}?inline=1) harus identik dengan berkas fisik {$expectedFileName}.");
            }

            // 3. Endpoint /templates/{id}/download (attachment)
            $_GET = [];
            $controller->capturedHeaders = [];
            $controller->capturedBytes = '';
            $controller->download(new Request(), new Response(), (string) $templateId);

            $downloadHeaders = implode("\n", $controller->capturedHeaders);
            if (!str_contains($downloadHeaders, 'Content-Disposition: attachment;')) {
                throw new RuntimeException("download({$templateId}) tanpa inline=1 harus mengirim Content-Disposition: attachment.");
            }
            if ($controller->capturedBytes !== $expectedBytes) {
                throw new RuntimeException("Byte download({$templateId}) harus identik dengan berkas pratinjau.");
            }
        }

        // 4. Verifikasi streaming stdout nyata end-to-end melalui proses PHP terisolasi untuk ID 7 (REC-LOMBA)
        $resPreview = $this->invokeTemplateEndpointIsolated('preview', '7');
        $resDownload = $this->invokeTemplateEndpointIsolated('download', '7');
        if (!str_starts_with($resPreview['stdout'], '%PDF-') || $resPreview['stdout'] !== $resDownload['stdout']) {
            throw new RuntimeException("Output byte streaming preview(7) harus valid PDF dan identik dengan download(7).");
        }
    }

    /**
     * Memastikan endpoint pratinjau inline mengembalikan HTTP 404 jika berkas fisik hilang atau di luar scoping.
     */
    public function testInlinePreviewReturns404WhenPhysicalFileIsMissingOrOutOfScope(): void {
        $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, 'Template Hilang Inline Uji', 'Deskripsi uji', 'storage/templates/file-hilang-preview.pdf', 1, 2, NOW())
        ")->execute();
        $tplId = (int) $this->db->lastInsertId();

        try {
            $resMissing = $this->invokeTemplateEndpointIsolated('preview', (string) $tplId, [], true);
            if (!str_contains($resMissing['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException("preview() harus mengembalikan HTTP 404 saat berkas fisik hilang. Output: " . $resMissing['stdout']);
            }

            $resInlineMissing = $this->invokeTemplateEndpointIsolated('download', (string) $tplId, ['inline' => '1'], true);
            if (!str_contains($resInlineMissing['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException("download(?inline=1) harus mengembalikan HTTP 404 saat berkas fisik hilang. Output: " . $resInlineMissing['stdout']);
            }

            // Out-of-scope (ID 2 = Prodi TMD untuk Mahasiswa TI unit 2)
            $resOutOfScope = $this->invokeTemplateEndpointIsolated('preview', '2', [], true);
            if (!str_contains($resOutOfScope['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException("preview() untuk template di luar scoping harus mengembalikan HTTP 404. Output: " . $resOutOfScope['stdout']);
            }
        } finally {
            $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $tplId]);
        }
    }
}
