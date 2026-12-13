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
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\SeededTemplateFixtures;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/SeededTemplateFixtures.php';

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
            'testPreviewDoesNotMislabelNonPdfExtensionsAsInlinePdf',
            'testInlinePreviewReturns404WhenPhysicalFileIsMissingOrOutOfScope',
            'testGetDetailsByIdParsesDatabaseRulesForLombaAndSbmWithoutHardcodedFallback',
            'testGetDetailsByIdPrioritizesVersionPlaceholdersFallsBackToDocumentTypeAndReturnsEmptyWhenUnset',
            'testSbmSeederAndDetailControllerRouteStepsAvoidPejabatAndKaprodiKajurFallback',
            'testDefaultRouteStepsReturnsNoHardcodedKaprodiKajurWhenApprovalRoutesEmpty',
            'testGetTemplatesForUserIncludesFunctionalBadgesCategoryFilteringAndDbApprovalFlows',
            'testGetTemplatesForUserHandlesEmptyApprovalRoutesWithoutKaprodiKajurFallback',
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
     * Helper terisolasi untuk memanggil aksi preview/download TemplateController dengan sesi Mahasiswa TI.
     *
     * @return array{code:int, stdout:string, stderr:string}
     */
    private function invokeTemplateEndpointIsolated(
        string $method,
        string $templateId,
        bool $captureStatus = false,
        array $query = []
    ): array {
        $idExport = var_export($templateId, true);
        $queryExport = var_export($query, true);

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

        return IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = {$queryExport};
\App\Helpers\Session::set('user_id', 1);
\App\Helpers\Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);
\$controller = new \App\Controllers\Mahasiswa\TemplateController();
{$callBlock}
PHP, '.tmp_tpl_stream_');
    }

    /**
     * Membuat instance TemplateController yang menangkap header dan byte respons tanpa memanggil exit().
     */
    private function createCapturingController(): TemplateController {
        return new class extends TemplateController {
            public array $capturedHeaders = [];
            public string $capturedBytes = '';

            protected function emitFileResponse(string $filePath, array $headers): void {
                $this->capturedHeaders = $headers;
                $this->capturedBytes = file_get_contents($filePath) ?: '';
            }
        };
    }

    /**
     * Memanggil aksi streaming controller dan memverifikasi Content-Type, Content-Disposition, serta kesamaan byte.
     */
    private function assertStreamResponse(
        TemplateController $controller,
        string $method,
        string $templateId,
        string $expectedMime,
        string $expectedDisposition,
        string $expectedBytes,
        array $query = []
    ): void {
        $_GET = $query;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $controller->capturedHeaders = [];
        $controller->capturedBytes = '';
        $controller->$method(new Request(), new Response(), $templateId);
        $_GET = [];

        $headers = implode("\n", $controller->capturedHeaders);
        if (!str_contains($headers, 'Content-Type: ' . $expectedMime)) {
            throw new RuntimeException("{$method}({$templateId}) harus mengirim Content-Type: {$expectedMime}. Header: {$headers}");
        }
        if (!str_contains($headers, 'Content-Disposition: ' . $expectedDisposition . ';')) {
            throw new RuntimeException("{$method}({$templateId}) harus mengirim Content-Disposition: {$expectedDisposition}. Header: {$headers}");
        }
        if ($controller->capturedBytes !== $expectedBytes) {
            throw new RuntimeException("Byte respons {$method}({$templateId}) harus identik dengan berkas fisik.");
        }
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
     * Memastikan pratinjau inline (/templates/{id}/preview) mengirim Content-Type: application/pdf
     * yang identik dengan /download?format=pdf, sedangkan /download default mengirim berkas DOCX
     * untuk Magang (ID 1), REC-LOMBA (ID 7), dan SBM-01 (ID 10) (ADR-0023).
     */
    public function testInlinePreviewStreamsPdfIdenticalToDownloadForMagangLombaAndSbm(): void {
        $_SESSION['user'] = [
            'id'               => 1,
            'role'             => 'mahasiswa',
            'academic_unit_id' => 2,
        ];

        $controller = $this->createCapturingController();
        $docxMime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

        foreach (SeededTemplateFixtures::SEEDED_PDF_TEMPLATES as $templateId => $expectedPdfName) {
            $pdfDiskPath = BASE_PATH . '/storage/templates/' . $expectedPdfName;
            $expectedPdfBytes = file_get_contents($pdfDiskPath) ?: '';
            if (!str_starts_with($expectedPdfBytes, '%PDF-')) {
                throw new RuntimeException("Berkas referensi PDF {$expectedPdfName} tidak valid.");
            }

            $expectedDocxName = SeededTemplateFixtures::SEEDED_DOCX_TEMPLATES[$templateId];
            $docxDiskPath = BASE_PATH . '/storage/templates/' . $expectedDocxName;
            $expectedDocxBytes = file_get_contents($docxDiskPath) ?: '';
            if (!str_starts_with($expectedDocxBytes, 'PK')) {
                throw new RuntimeException("Berkas referensi DOCX {$expectedDocxName} tidak valid.");
            }

            $this->assertStreamResponse($controller, 'preview', (string) $templateId, 'application/pdf', 'inline', $expectedPdfBytes);
            $this->assertStreamResponse($controller, 'download', (string) $templateId, 'application/pdf', 'attachment', $expectedPdfBytes, ['format' => 'pdf']);
            $this->assertStreamResponse($controller, 'download', (string) $templateId, $docxMime, 'attachment', $expectedDocxBytes);
        }

        // Verifikasi streaming stdout nyata end-to-end melalui proses PHP terisolasi untuk ID 7 (REC-LOMBA)
        $resPreview = $this->invokeTemplateEndpointIsolated('preview', '7');
        $resDownloadPdf = $this->invokeTemplateEndpointIsolated('download', '7', false, ['format' => 'pdf']);
        $resDownloadDocx = $this->invokeTemplateEndpointIsolated('download', '7');
        $docx7Disk = file_get_contents(BASE_PATH . '/storage/templates/' . SeededTemplateFixtures::SEEDED_DOCX_TEMPLATES[7]) ?: '';

        if (!str_starts_with($resPreview['stdout'], '%PDF-') || $resPreview['stdout'] !== $resDownloadPdf['stdout']) {
            throw new RuntimeException("Output byte streaming preview(7) harus valid PDF dan identik dengan download(7)?format=pdf.");
        }
        if (!str_starts_with($resDownloadDocx['stdout'], 'PK') || $resDownloadDocx['stdout'] !== $docx7Disk) {
            throw new RuntimeException("Output byte streaming download(7) default harus valid DOCX dan identik dengan berkas fisik.");
        }
    }

    /**
     * Memastikan berkas non-PDF/non-DOCX pada endpoint preview tidak dilabeli sebagai application/pdf inline.
     */
    public function testPreviewDoesNotMislabelNonPdfExtensionsAsInlinePdf(): void {
        $_SESSION['user'] = [
            'id'               => 1,
            'role'             => 'mahasiswa',
            'academic_unit_id' => 2,
        ];

        $relPath = 'storage/templates/.tmp_non_pdf_' . uniqid() . '.txt';
        $absPath = BASE_PATH . '/' . $relPath;
        $payload = 'Contoh isi berkas bukan PDF';
        file_put_contents($absPath, $payload);

        $stmt = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, 'Template Uji Non PDF', 'Deskripsi uji', :file_path, 1, 2, NOW())
            RETURNING id
        ");
        $stmt->execute(['file_path' => $relPath]);
        $tplId = (int) $stmt->fetchColumn();

        try {
            $controller = $this->createCapturingController();
            $this->assertStreamResponse($controller, 'preview', (string) $tplId, 'application/octet-stream', 'attachment', $payload);
        } finally {
            $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $tplId]);
            @unlink($absPath);
        }
    }

    /**
     * Memastikan endpoint pratinjau inline mengembalikan HTTP 404 jika berkas fisik hilang atau di luar scoping.
     */
    public function testInlinePreviewReturns404WhenPhysicalFileIsMissingOrOutOfScope(): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, 'Template Hilang Inline Uji', 'Deskripsi uji', 'storage/templates/file-hilang-preview.pdf', 1, 2, NOW())
            RETURNING id
        ");
        $stmt->execute();
        $tplId = (int) $stmt->fetchColumn();

        try {
            $resMissing = $this->invokeTemplateEndpointIsolated('preview', (string) $tplId, true);
            if (!str_contains($resMissing['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException("preview() harus mengembalikan HTTP 404 saat berkas fisik hilang. Output: " . $resMissing['stdout']);
            }

            // Out-of-scope (ID 2 = Prodi TMD untuk Mahasiswa TI unit 2)
            $resOutOfScope = $this->invokeTemplateEndpointIsolated('preview', '2', true);
            if (!str_contains($resOutOfScope['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException("preview() untuk template di luar scoping harus mengembalikan HTTP 404. Output: " . $resOutOfScope['stdout']);
            }
        } finally {
            $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $tplId]);
        }
    }

    /**
     * Memastikan getDetailsById() menyertakan dan menguraikan editable_rules, restricted_rules,
     * format_rules, serta system_placeholders murni dari database untuk REC-LOMBA (ID 7) dan SBM-01 (ID 10).
     */
    public function testGetDetailsByIdParsesDatabaseRulesForLombaAndSbmWithoutHardcodedFallback(): void {
        $cases = [
            'REC-LOMBA (ID 7)' => [7, SeededTemplateFixtures::REC_LOMBA],
            'SBM-01 (ID 10)'   => [10, SeededTemplateFixtures::SBM_01],
        ];

        foreach ($cases as $label => [$templateId, $expected]) {
            $detail = $this->templateModel->getDetailsById($templateId, 2);
            if (!$detail) {
                throw new RuntimeException("Template {$label} harus ditemukan untuk Mahasiswa TI.");
            }
            foreach ($expected as $field => $expectedValues) {
                if (($detail[$field] ?? null) !== $expectedValues) {
                    throw new RuntimeException("{$field} {$label} tidak sesuai database: " . json_encode($detail[$field] ?? null));
                }
            }
        }
    }

    /**
     * Memastikan getDetailsById() memprioritaskan system_placeholders versi aktif,
     * fallback ke document_types.system_placeholders, dan mengembalikan [] bila keduanya kosong
     * tanpa fallback penanda magang hardcoded.
     */
    public function testGetDetailsByIdPrioritizesVersionPlaceholdersFallsBackToDocumentTypeAndReturnsEmptyWhenUnset(): void {
        $uniqueCode = 'TST-RULES-' . substr(uniqid('', true), -6);
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, editable_rules, restricted_rules, format_rules, system_placeholders, is_active)
            VALUES ('Jenis Uji Aturan Kosong', :code, 'pejabat', 'none', 2, 0, 'Uji', NULL, NULL, NULL, :type_ph, 1)
            RETURNING id
        ");
        $stmtType->execute([
            'code'    => $uniqueCode,
            'type_ph' => json_encode(['{{ttd_fallback}}', '{{qr_verifikasi}}']),
        ]);
        $typeId = (int) $stmtType->fetchColumn();

        $stmtTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active)
            VALUES (:type_id, 2, 'Template Uji Aturan', 'Uji', 'storage/templates/template_bebas_pustaka_mandiri.pdf', 1, 2, 1)
            RETURNING id
        ");
        $stmtTpl->execute(['type_id' => $typeId]);
        $tplId = (int) $stmtTpl->fetchColumn();

        $stmtVer = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, file_name, file_size_kb, system_placeholders, is_active, uploaded_by)
            VALUES (:tpl_id, 'v1.0', 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'template_bebas_pustaka_mandiri.pdf', 3, :ver_ph, 1, 2)
            RETURNING id
        ");
        $stmtVer->execute([
            'tpl_id' => $tplId,
            'ver_ph' => json_encode(['{{ttd_khusus_versi}}']),
        ]);
        $verId = (int) $stmtVer->fetchColumn();

        try {
            // 1. Prioritas versi aktif
            $detailWithVersion = $this->templateModel->getDetailsById($tplId, 2);
            if (($detailWithVersion['system_placeholders'] ?? null) !== ['{{ttd_khusus_versi}}']) {
                throw new RuntimeException('getDetailsById() harus memprioritaskan system_placeholders dari versi aktif.');
            }
            if (($detailWithVersion['editable_rules'] ?? null) !== []
                || ($detailWithVersion['restricted_rules'] ?? null) !== []
                || ($detailWithVersion['format_rules'] ?? null) !== []
            ) {
                throw new RuntimeException('Kolom aturan NULL harus terurai menjadi array kosong [].');
            }

            // 2. Fallback ke document_types.system_placeholders saat versi aktif NULL
            $this->db->prepare('UPDATE document_template_versions SET system_placeholders = NULL WHERE id = :id')
                ->execute(['id' => $verId]);
            $detailFallbackType = $this->templateModel->getDetailsById($tplId, 2);
            if (($detailFallbackType['system_placeholders'] ?? null) !== ['{{ttd_fallback}}', '{{qr_verifikasi}}']) {
                throw new RuntimeException('getDetailsById() harus fallback ke document_types.system_placeholders saat versi aktif kosong.');
            }

            // 3. Keduanya kosong -> harus [] tanpa fallback magang hardcoded
            $this->db->prepare('UPDATE document_types SET system_placeholders = NULL WHERE id = :id')
                ->execute(['id' => $typeId]);
            $detailBothEmpty = $this->templateModel->getDetailsById($tplId, 2);
            if (($detailBothEmpty['system_placeholders'] ?? null) !== []) {
                throw new RuntimeException('getDetailsById() harus mengembalikan [] saat system_placeholders kosong di versi maupun jenis dokumen, bukan fallback magang: ' . json_encode($detailBothEmpty['system_placeholders'] ?? null));
            }
        } finally {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $typeId]);
        }
    }

    /**
     * Memastikan SBM-01 memiliki review_scope = 'none' di database & seeds.sql,
     * DocumentTemplate::getDetailsById() menyertakan category & academic_unit_type,
     * serta TemplateController::detail() meneruskan category secara akurat ke
     * Submission::getDefaultRouteStepsForDisplay() untuk SBM-01 (ID 10), ACC-TA (ID 9), dan REC-LOMBA (ID 7).
     */
    public function testSbmSeederAndDetailControllerRouteStepsAvoidPejabatAndKaprodiKajurFallback(): void {
        $seedsSql = file_get_contents(BASE_PATH . '/database/seeds.sql') ?: '';
        if (!preg_match("/\(5,\s*'Surat Bebas Perpustakaan \/ Mandiri',\s*'SBM-01',\s*'tanda_tangan_mandiri',\s*'none'/i", $seedsSql)) {
            throw new RuntimeException("database/seeds.sql harus menyetel review_scope = 'none' untuk SBM-01.");
        }

        $sbmDetail = $this->templateModel->getDetailsById(10, 2);
        if (!$sbmDetail) {
            throw new RuntimeException('Template SBM-01 (ID 10) harus ditemukan untuk Mahasiswa TI.');
        }
        if (($sbmDetail['review_scope'] ?? null) !== 'none') {
            throw new RuntimeException("SBM-01 di database harus memiliki review_scope = 'none', didapat: " . var_export($sbmDetail['review_scope'] ?? null, true));
        }
        if (($sbmDetail['category'] ?? null) !== 'tanda_tangan_mandiri') {
            throw new RuntimeException("DocumentTemplate::getDetailsById(10) harus menyertakan category = 'tanda_tangan_mandiri', didapat: " . var_export($sbmDetail['category'] ?? null, true));
        }
        if (($sbmDetail['academic_unit_type'] ?? null) !== 'jurusan') {
            throw new RuntimeException("DocumentTemplate::getDetailsById(10) harus menyertakan academic_unit_type = 'jurusan'.");
        }

        $taDetail = $this->templateModel->getDetailsById(9, 2);
        if (!$taDetail || ($taDetail['category'] ?? null) !== 'langsung_dosen') {
            throw new RuntimeException("DocumentTemplate::getDetailsById(9) harus menyertakan category = 'langsung_dosen'.");
        }

        $_SESSION['user'] = [
            'id'               => 1,
            'role'             => 'mahasiswa',
            'academic_unit_id' => 2,
        ];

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

        // 1. Template 10 (SBM-01): Tanda Tangan Mandiri -> Selesai + flowView siap pakai
        $controller->detail(new Request(), new Response(), '10');
        $sbmLabels = array_column($capturedViewData['routeSteps'] ?? [], 'label');
        if ($sbmLabels !== ['Tanda Tangan Mandiri', 'Selesai']) {
            throw new RuntimeException('routeSteps SBM-01 (ID 10) harus [Tanda Tangan Mandiri, Selesai], didapat: ' . json_encode($sbmLabels));
        }
        $sbmFlowView = $capturedViewData['flowView'] ?? null;
        if (!is_array($sbmFlowView)
            || ($sbmFlowView['primary_action_path'] ?? '') !== '/self-sign/create'
            || ($sbmFlowView['primary_action_label'] ?? '') !== 'Tandatangani Sendiri'
            || ($sbmFlowView['subtitle'] ?? '') !== 'Tanda tangan mandiri oleh Anda'
        ) {
            throw new RuntimeException('TemplateController::detail(10) harus menyediakan flowView Tanda Tangan Mandiri yang lengkap.');
        }

        // Fallback aman saat category bernilai string kosong '' tetap jatuh ke type_category
        if (\App\Models\DocumentType::resolveCategory(['category' => '', 'type_category' => 'tanda_tangan_mandiri']) !== 'tanda_tangan_mandiri') {
            throw new RuntimeException("DocumentType::resolveCategory() harus fallback ke type_category saat category bernilai string kosong ''.");
        }

        // 2. Template 9 (ACC-TA): Dosen Tujuan -> Selesai
        $capturedViewData = null;
        $controller->detail(new Request(), new Response(), '9');
        $taLabels = array_column($capturedViewData['routeSteps'] ?? [], 'label');
        if ($taLabels !== ['Dosen Tujuan', 'Selesai']) {
            throw new RuntimeException('routeSteps ACC-TA (ID 9) harus [Dosen Tujuan, Selesai], didapat: ' . json_encode($taLabels));
        }

        // 3. Template 7 (REC-LOMBA): Diperiksa TU -> Kajur -> Selesai
        $capturedViewData = null;
        $controller->detail(new Request(), new Response(), '7');
        $lombaLabels = array_column($capturedViewData['routeSteps'] ?? [], 'label');
        if ($lombaLabels !== ['Diperiksa TU', 'Kajur', 'Selesai']) {
            throw new RuntimeException('routeSteps REC-LOMBA (ID 7) harus [Diperiksa TU, Kajur, Selesai], didapat: ' . json_encode($lombaLabels));
        }
    }

    /**
     * Memastikan Submission::getDefaultRouteStepsForDisplay() tidak menyuntikkan fallback
     * hardcoded Kaprodi -> Kajur ketika approval_routes kosong untuk jenis dokumen pejabat.
     */
    public function testDefaultRouteStepsReturnsNoHardcodedKaprodiKajurWhenApprovalRoutesEmpty(): void {
        $uniqueCode = 'TST-EMPTY-RT-' . substr(uniqid('', true), -5);
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES ('Jenis Uji Tanpa Rute', :code, 'pejabat', 'prodi', 2, 0, 'Uji tanpa approval_routes', 1)
            RETURNING id
        ");
        $stmt->execute(['code' => $uniqueCode]);
        $typeId = (int) $stmt->fetchColumn();

        try {
            $submissionModel = new \App\Models\Submission();
            $steps = $submissionModel->getDefaultRouteStepsForDisplay(
                $typeId,
                ['category' => 'pejabat', 'review_scope' => 'prodi'],
                2
            );
            $labels = array_column($steps, 'label');
            if ($labels !== ['Diperiksa TU', 'Selesai']) {
                throw new RuntimeException('Saat approval_routes kosong, getDefaultRouteStepsForDisplay() tidak boleh fallback ke Kaprodi/Kajur; diharapkan [Diperiksa TU, Selesai], didapat: ' . json_encode($labels));
            }
        } finally {
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $typeId]);
        }
    }

    /**
     * Memastikan DocumentTemplate::getTemplatesForUser() menyertakan category_badge fungsional,
     * selaras dengan filter pill kategori (magang, keterangan, kegiatan, akademik),
     * serta membangun approval_flow_steps langsung dari database (document_types + approval_routes).
     */
    public function testGetTemplatesForUserIncludesFunctionalBadgesCategoryFilteringAndDbApprovalFlows(): void {
        $templates = $this->templateModel->getTemplatesForUser(2);
        $byId = [];
        foreach ($templates as $row) {
            $byId[(int) $row['id']] = $row;
        }

        foreach (SeededTemplateFixtures::TI_CATALOG_EXPECTATIONS as $tplId => $expected) {
            if (!isset($byId[$tplId])) {
                throw new RuntimeException("Template ID {$tplId} harus tersedia untuk Mahasiswa TI.");
            }
            $row = $byId[$tplId];
            if (($row['category_badge'] ?? null) !== $expected['badge']) {
                throw new RuntimeException("category_badge template ID {$tplId} diharapkan '{$expected['badge']}', didapat: " . var_export($row['category_badge'] ?? null, true));
            }
            if (($row['approval_flow_steps'] ?? null) !== $expected['steps']) {
                throw new RuntimeException("approval_flow_steps template ID {$tplId} diharapkan " . json_encode($expected['steps']) . ', didapat: ' . json_encode($row['approval_flow_steps'] ?? null));
            }
            foreach (['category', 'editable_rules', 'restricted_rules', 'format_rules', 'system_placeholders', 'academic_unit_type', 'unit_name'] as $requiredKey) {
                if (!array_key_exists($requiredKey, $row)) {
                    throw new RuntimeException("getTemplatesForUser() harus menyertakan kolom '{$requiredKey}' untuk template ID {$tplId}.");
                }
            }
        }

        // Verifikasi filter pill kategori selaras dengan category_badge fungsional
        $expectedFilterIds = [
            'magang'     => [1],
            'keterangan' => [6],
            'kegiatan'   => [7, 8],
            'akademik'   => [9, 10],
        ];
        foreach ($expectedFilterIds as $filterKey => $expectedIds) {
            $filtered = $this->templateModel->getTemplatesForUser(2, null, $filterKey);
            $actualIds = array_map(static fn (array $r): int => (int) $r['id'], $filtered);
            if ($actualIds !== $expectedIds) {
                throw new RuntimeException("Filter kategori '{$filterKey}' diharapkan mengembalikan ID " . json_encode($expectedIds) . ', didapat: ' . json_encode($actualIds));
            }
        }
    }

    /**
     * Memastikan getTemplatesForUser() tidak menyuntikkan fallback hardcoded Kaprodi -> Kajur
     * saat approval_routes kosong untuk jalur pejabat (prodi/none), dan menggunakan 'Dosen Tujuan'
     * untuk jalur langsung_dosen tanpa approval_routes.
     */
    public function testGetTemplatesForUserHandlesEmptyApprovalRoutesWithoutKaprodiKajurFallback(): void {
        $suffix = substr(uniqid('', true), -5);
        $createdTypeIds = [];
        $createdTplIds = [];

        $cases = [
            'pejabat_prodi'  => ['code' => 'TST-CP-' . $suffix, 'category' => 'pejabat', 'scope' => 'prodi', 'expected' => ['Diperiksa TU']],
            'pejabat_none'   => ['code' => 'TST-CN-' . $suffix, 'category' => 'pejabat', 'scope' => 'none', 'expected' => []],
            'langsung_dosen' => ['code' => 'TST-CD-' . $suffix, 'category' => 'langsung_dosen', 'scope' => 'dosen', 'expected' => ['Dosen Tujuan']],
        ];

        try {
            $tplIdsByCase = [];
            foreach ($cases as $key => $cfg) {
                $stmtType = $this->db->prepare("
                    INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
                    VALUES (:name, :code, :category, :scope, 2, 0, 'Uji katalog kosong', 1)
                    RETURNING id
                ");
                $stmtType->execute([
                    'name'     => 'Surat Uji Katalog ' . $key,
                    'code'     => $cfg['code'],
                    'category' => $cfg['category'],
                    'scope'    => $cfg['scope'],
                ]);
                $typeId = (int) $stmtType->fetchColumn();
                $createdTypeIds[] = $typeId;

                $stmtTpl = $this->db->prepare("
                    INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active)
                    VALUES (:type_id, 2, :name, 'Uji katalog', 'storage/templates/template_bebas_pustaka_mandiri.pdf', 1, 2, 1)
                    RETURNING id
                ");
                $stmtTpl->execute([
                    'type_id' => $typeId,
                    'name'    => 'Template Uji Katalog ' . $key,
                ]);
                $tplId = (int) $stmtTpl->fetchColumn();
                $createdTplIds[] = $tplId;
                $tplIdsByCase[$key] = $tplId;
            }

            $rows = $this->templateModel->getTemplatesForUser(2);
            $byId = [];
            foreach ($rows as $r) {
                $byId[(int) $r['id']] = $r;
            }

            foreach ($cases as $key => $cfg) {
                $tplId = $tplIdsByCase[$key];
                $actual = $byId[$tplId]['approval_flow_steps'] ?? null;
                if ($actual !== $cfg['expected']) {
                    throw new RuntimeException("Kasus {$key} diharapkan approval_flow_steps " . json_encode($cfg['expected']) . ', didapat: ' . json_encode($actual));
                }
            }
        } finally {
            foreach ($createdTplIds as $tid) {
                $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $tid]);
            }
            foreach ($createdTypeIds as $id) {
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $id]);
            }
        }
    }
}
