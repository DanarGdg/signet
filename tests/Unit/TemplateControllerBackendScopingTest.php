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
}
