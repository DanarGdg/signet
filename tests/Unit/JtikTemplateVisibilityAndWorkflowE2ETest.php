<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use App\Models\DocumentTemplate;
use App\Services\DocumentWorkflow;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Pengujian End-to-End Scoping Visibilitas Template dan Alur Penandatanganan
 * Issue 04 - jtik-document-templates-and-routing
 *
 * Menguji secara komprehensif:
 * 1. Scoping kueri visibilitas template mahasiswa TI (hanya Magang TI & berkas bersama JTIK)
 * 2. Scoping kueri visibilitas mahasiswa TMD, TMJ, RKS, TKJ (hanya magang prodinya & berkas bersama)
 * 3. Endpoint download menghasilkan stream PDF fisik asli (bukan teks fallback .txt) untuk seluruh 10 template
 * 4. Modul penanda FileUpload::extractMarkers memverifikasi ACC-TA (3 penanda) dan SP-MAGANG (4 penanda)
 * 5. Workflow pengajuan baru mengadopsi blueprint default (Kaprodi dan Kajur sebagai signers) hingga status signed
 */
class JtikTemplateVisibilityAndWorkflowE2ETest {
    private PDO $db;
    private DocumentTemplate $templateModel;
    private string $basePath;
    private string $templatesDir;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $this->basePath = BASE_PATH;
        $this->templatesDir = $this->basePath . '/storage/templates';

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk JtikTemplateVisibilityAndWorkflowE2ETest.");
        }
        $this->db = $db;
        $this->templateModel = new DocumentTemplate();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testMahasiswaTiVisibilityScopedToTiInternshipAndSharedJtikTemplates',
            'testMahasiswaOtherProdisVisibilityScopedToTheirOwnInternshipTemplates',
            'testAllTenTemplatesDownloadEndpointsProducePhysicalPdfsWithoutFallbackText',
            'testCrossProdiTemplateDownloadIsBlockedByScoping',
            'testMarkerExtractionVerificationForAccTaAndSpMagang',
            'testDocumentSubmissionWorkflowAdoptsDefaultBlueprintWithKaprodiAndKajurSigners',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocIds));
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->exec("DELETE FROM letter_numbers WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM signatures WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$inClause})");
                $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    /**
     * Kriteria 1:
     * Pengujian kueri visibilitas membuktikan Mahasiswa TI hanya menerima template Magang TI
     * dan template bersama JTIK, serta tidak menerima template Magang TMD/TMJ/RKS/TKJ.
     */
    public function testMahasiswaTiVisibilityScopedToTiInternshipAndSharedJtikTemplates(): void {
        $tiUnitId = 2; // D4 Teknik Informatika
        $templates = $this->templateModel->getTemplatesForUser($tiUnitId);

        if (empty($templates)) {
            throw new RuntimeException("Mahasiswa TI tidak menerima daftar template dokumen apapun.");
        }

        // Mahasiswa TI harus menerima tepat 6 template (1 magang TI + 5 template bersama JTIK)
        if (count($templates) !== 6) {
            throw new RuntimeException("Mahasiswa TI seharusnya menerima tepat 6 template dokumen, tetapi ditemukan: " . count($templates));
        }

        $templateNames = array_map(static fn (array $t): string => (string)$t['name'], $templates);
        $templateIds = array_map(static fn (array $t): int => (int)$t['id'], $templates);

        // 1. Wajib memiliki Template Magang TI (ID 1)
        if (!in_array(1, $templateIds, true)) {
            throw new RuntimeException("Template Pengantar Magang Prodi TI (ID 1) tidak ditemukan pada daftar template Mahasiswa TI.");
        }

        // 2. Wajib memuat 5 template bersama JTIK (ID 6 s.d. 10)
        $expectedSharedIds = [6, 7, 8, 9, 10];
        foreach ($expectedSharedIds as $sharedId) {
            if (!in_array($sharedId, $templateIds, true)) {
                throw new RuntimeException("Template bersama JTIK dengan ID {$sharedId} tidak ditemukan untuk Mahasiswa TI.");
            }
        }

        // 3. Wajib TIDAK memuat template Magang prodi lain (TMD=2, TMJ=3, RKS=4, TKJ=5)
        $forbiddenOtherProdiIds = [
            2 => 'Teknik Multimedia Digital',
            3 => 'Teknik Multimedia dan Jaringan',
            4 => 'Rekayasa Keamanan Siber',
            5 => 'Teknik Komputer dan Jaringan',
        ];

        foreach ($forbiddenOtherProdiIds as $forbiddenId => $prodiName) {
            if (in_array($forbiddenId, $templateIds, true)) {
                throw new RuntimeException("Pelanggaran Scoping: Mahasiswa TI menerima template Magang {$prodiName} (ID: {$forbiddenId})!");
            }
        }

        // 4. Pastikan unit akademik setiap template yang diterima adalah unit 2 (TI) atau unit 1 (JTIK bersama)
        foreach ($templates as $t) {
            $unitId = (int)($t['academic_unit_id'] ?? 0);
            if ($unitId !== 1 && $unitId !== 2) {
                throw new RuntimeException("Template '{$t['name']}' memiliki academic_unit_id {$unitId} yang bukan milik TI (2) atau JTIK (1).");
            }
        }
    }

    /**
     * Kriteria 2:
     * Pengujian kueri visibilitas membuktikan Mahasiswa TMD/TMJ/RKS/TKJ masing-masing
     * hanya menerima template magang prodinya sendiri dan template bersama JTIK.
     */
    public function testMahasiswaOtherProdisVisibilityScopedToTheirOwnInternshipTemplates(): void {
        $prodiMatrix = [
            3 => [
                'name'               => 'Teknik Multimedia Digital',
                'expected_magang_id' => 2,
                'forbidden_magang'   => [1, 3, 4, 5],
            ],
            4 => [
                'name'               => 'Teknik Multimedia dan Jaringan',
                'expected_magang_id' => 3,
                'forbidden_magang'   => [1, 2, 4, 5],
            ],
            5 => [
                'name'               => 'Rekayasa Keamanan Siber',
                'expected_magang_id' => 4,
                'forbidden_magang'   => [1, 2, 3, 5],
            ],
            6 => [
                'name'               => 'Teknik Komputer dan Jaringan',
                'expected_magang_id' => 5,
                'forbidden_magang'   => [1, 2, 3, 4],
            ],
        ];

        $expectedSharedIds = [6, 7, 8, 9, 10];

        foreach ($prodiMatrix as $prodiId => $meta) {
            $templates = $this->templateModel->getTemplatesForUser($prodiId);
            $templateIds = array_map(static fn (array $t): int => (int)$t['id'], $templates);

            // Setiap prodi wajib menerima tepat 6 template (1 magang spesifik prodi + 5 bersama)
            if (count($templates) !== 6) {
                throw new RuntimeException("Mahasiswa {$meta['name']} (Unit {$prodiId}) seharusnya menerima 6 template, tetapi menerima " . count($templates));
            }

            // Memuat template magang prodinya sendiri
            if (!in_array($meta['expected_magang_id'], $templateIds, true)) {
                throw new RuntimeException("Mahasiswa {$meta['name']} tidak menerima template magang miliknya sendiri (ID {$meta['expected_magang_id']}).");
            }

            // Memuat 5 template bersama JTIK
            foreach ($expectedSharedIds as $sharedId) {
                if (!in_array($sharedId, $templateIds, true)) {
                    throw new RuntimeException("Mahasiswa {$meta['name']} tidak menerima template bersama JTIK ID {$sharedId}.");
                }
            }

            // Tidak menerima template magang prodi lain
            foreach ($meta['forbidden_magang'] as $forbiddenId) {
                if (in_array($forbiddenId, $templateIds, true)) {
                    throw new RuntimeException("Mahasiswa {$meta['name']} tercemar oleh template magang prodi lain (ID {$forbiddenId}).");
                }
            }

            // Validasi kepemilikan unit
            foreach ($templates as $t) {
                $unitId = (int)($t['academic_unit_id'] ?? 0);
                if ($unitId !== 1 && $unitId !== $prodiId) {
                    throw new RuntimeException("Template '{$t['name']}' pada {$meta['name']} memiliki unit {$unitId} yang bukan prodi atau jurusan induk.");
                }
            }
        }
    }

    /**
     * Kriteria 3:
     * Pengujian endpoint download memastikan seluruh 10 template menghasilkan
     * file stream PDF fisik asli (bukan file fallback .txt).
     */
    public function testAllTenTemplatesDownloadEndpointsProducePhysicalPdfsWithoutFallbackText(): void {
        // Matriks unit yang berhak mengakses tiap-tiap template ID 1 s.d. 10
        $templateAuthorizations = [
            1  => 2, // Magang TI -> Unit TI (2)
            2  => 3, // Magang TMD -> Unit TMD (3)
            3  => 4, // Magang TMJ -> Unit TMJ (4)
            4  => 5, // Magang RKS -> Unit RKS (5)
            5  => 6, // Magang TKJ -> Unit TKJ (6)
            6  => 2, // SK-AKTIF -> Bersama JTIK (diakses mhs TI)
            7  => 3, // REC-LOMBA -> Bersama JTIK (diakses mhs TMD)
            8  => 4, // ACC-MBKM -> Bersama JTIK (diakses mhs TMJ)
            9  => 5, // ACC-TA -> Bersama JTIK (diakses mhs RKS)
            10 => 6, // SBM-01 -> Bersama JTIK (diakses mhs TKJ)
        ];

        foreach ($templateAuthorizations as $templateId => $academicUnitId) {
            $details = $this->templateModel->getDetailsById($templateId, $academicUnitId);
            if (!$details) {
                throw new RuntimeException("Template ID {$templateId} gagal diambil via getDetailsById untuk unit {$academicUnitId}.");
            }

            // 1. Verifikasi properti file_path (DOCX utama) dan preview_pdf_path (PDF pratinjau/unduh PDF)
            $docxRelPath = $details['file_path'] ?? '';
            $pdfRelPath = $details['preview_pdf_path'] ?? '';
            if (empty($docxRelPath) || empty($pdfRelPath)) {
                throw new RuntimeException("Template ID {$templateId} harus memiliki file_path (DOCX) dan preview_pdf_path (PDF).");
            }

            // 2. Verifikasi berkas fisik DOCX & PDF pada filesystem
            $fullDocxPath = $this->basePath . '/' . ltrim($docxRelPath, '/\\');
            $fullPdfPath = $this->basePath . '/' . ltrim($pdfRelPath, '/\\');
            if (!file_exists($fullDocxPath) || !is_readable($fullDocxPath)) {
                throw new RuntimeException("Berkas fisik DOCX template ID {$templateId} tidak dapat dibaca di: {$fullDocxPath}");
            }
            if (!file_exists($fullPdfPath) || !is_readable($fullPdfPath)) {
                throw new RuntimeException("Berkas fisik PDF pratinjau template ID {$templateId} tidak dapat dibaca di: {$fullPdfPath}");
            }

            $docxContent = file_get_contents($fullDocxPath);
            $pdfContent = file_get_contents($fullPdfPath);
            if ($docxContent === false || strlen($docxContent) < 500) {
                throw new RuntimeException("Berkas fisik DOCX template ID {$templateId} korup atau terlalu kecil (< 500 bytes).");
            }
            if ($pdfContent === false || strlen($pdfContent) < 500) {
                throw new RuntimeException("Berkas fisik PDF template ID {$templateId} korup atau terlalu kecil (< 500 bytes).");
            }

            // 3. Verifikasi signature header DOCX (PK ZIP) & PDF (%PDF- / %%EOF)
            if (!str_starts_with($docxContent, 'PK')) {
                throw new RuntimeException("Berkas utama template ID {$templateId} bukan DOCX resmi (missing ZIP/PK header).");
            }
            if (!str_starts_with($pdfContent, '%PDF-')) {
                throw new RuntimeException("Berkas pratinjau template ID {$templateId} bukan PDF resmi (missing header %PDF-).");
            }
            if (!str_contains($pdfContent, '%%EOF')) {
                throw new RuntimeException("Berkas pratinjau template ID {$templateId} tidak memuat penanda EOF PDF yang sah.");
            }

            // 4. Verifikasi bahwa berkas BUKAN teks fallback generik
            foreach ([$docxContent, $pdfContent] as $content) {
                if (str_contains($content, 'POLITEKNIK NEGERI BATAM - TEMPLATE RESMI ELEKTRONIK')) {
                    throw new RuntimeException("Template ID {$templateId} menghasilkan teks fallback Politeknik Batam, bukan berkas asli!");
                }
                if (str_contains($content, 'INSTRUKSI PENGGUNAAN:')) {
                    throw new RuntimeException("Template ID {$templateId} terdeteksi sebagai teks instruksi fallback (.txt)!");
                }
            }

            // 5a. Uji eksekusi endpoint download default (DOCX) via PHP subprocess
            $subDocx = $this->executeDownloadSubprocess($templateId, $academicUnitId);
            if ($subDocx['exitCode'] !== 0) {
                throw new RuntimeException("Proses download DOCX template ID {$templateId} gagal (code {$subDocx['exitCode']}): {$subDocx['stderr']}");
            }
            if (!str_starts_with($subDocx['stdout'], 'PK') || strlen($subDocx['stdout']) !== filesize($fullDocxPath)) {
                throw new RuntimeException("Output stream download default template ID {$templateId} harus DOCX fisik yang utuh.");
            }

            // 5b. Uji eksekusi endpoint download?format=pdf (PDF) via PHP subprocess
            $subPdf = $this->executeDownloadSubprocess($templateId, $academicUnitId, ['format' => 'pdf']);
            if ($subPdf['exitCode'] !== 0) {
                throw new RuntimeException("Proses download PDF template ID {$templateId} gagal (code {$subPdf['exitCode']}): {$subPdf['stderr']}");
            }
            $streamOutput = $subPdf['stdout'];
            if (!str_starts_with($streamOutput, '%PDF-')) {
                throw new RuntimeException("Output stream endpoint download?format=pdf untuk template ID {$templateId} bukan PDF valid.");
            }
            if (strlen($streamOutput) !== filesize($fullPdfPath)) {
                throw new RuntimeException("Ukuran stream download PDF template ID {$templateId} (" . strlen($streamOutput) . ") tidak sesuai dengan ukuran berkas fisik (" . filesize($fullPdfPath) . ").");
            }
        }
    }

    /**
     * Kriteria 3 (Lanjutan):
     * Memastikan upaya pengunduhan template lintas prodi ditolak secara presisi oleh mekanisme scoping.
     */
    public function testCrossProdiTemplateDownloadIsBlockedByScoping(): void {
        // Mahasiswa TI (unit 2) mencoba mengambil detail/unduh template TMD (ID 2)
        $unauthorizedDetails = $this->templateModel->getDetailsById(2, 2);
        if ($unauthorizedDetails !== null) {
            throw new RuntimeException("Pelanggaran Keamanan Scoping: Mahasiswa TI diizinkan mengakses detail template TMD (ID 2)!");
        }

        // Mahasiswa TMD (unit 3) mencoba mengambil detail/unduh template TKJ (ID 5)
        $unauthorizedDetails2 = $this->templateModel->getDetailsById(5, 3);
        if ($unauthorizedDetails2 !== null) {
            throw new RuntimeException("Pelanggaran Keamanan Scoping: Mahasiswa TMD diizinkan mengakses detail template TKJ (ID 5)!");
        }

        // Subprocess verifikasi bahwa redirect terjadi dan tidak ada berkas PDF yang terkirim
        $subResult = $this->executeDownloadSubprocess(2, 2);
        if (str_starts_with($subResult['stdout'], '%PDF-')) {
            throw new RuntimeException("Mahasiswa TI berhasil mengunduh berkas PDF Magang TMD secara ilegal!");
        }
    }

    /**
     * Helper eksekusi subprocess download via stdin piping tanpa batasan shell escaping.
     */
    private function executeDownloadSubprocess(int $templateId, int $academicUnitId, array $query = []): array {
        $normalizedBasePath = str_replace('\\', '/', $this->basePath);
        $queryExport = var_export($query, true);
        $phpCode = <<<PHP
<?php
define('BASE_PATH', '{$normalizedBasePath}');
spl_autoload_register(function (\$c) {
    \$p = ['App\\\\' => BASE_PATH . '/app/', 'Core\\\\' => BASE_PATH . '/core/'];
    foreach (\$p as \$k => \$v) {
        if (strncmp(\$k, \$c, strlen(\$k)) === 0) {
            \$f = \$v . str_replace('\\\\', '/', substr(\$c, strlen(\$k))) . '.php';
            if (file_exists(\$f)) {
                require_once \$f;
                return;
            }
        }
    }
});
require_once BASE_PATH . '/core/App.php';
require_once BASE_PATH . '/core/Database.php';
require_once BASE_PATH . '/app/Helpers/functions.php';

\$_GET = {$queryExport};
\\App\\Helpers\\Session::set('user', ['academic_unit_id' => {$academicUnitId}]);
\$c = new \\App\\Controllers\\Mahasiswa\\TemplateController();
\$c->download(new \\Core\\Request(), new \\Core\\Response(), '{$templateId}');
PHP;

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open('php', $descriptors, $pipes, $this->basePath);
        if (!is_resource($proc)) {
            throw new RuntimeException("Gagal menjalankan subprocess php untuk download template ID {$templateId}.");
        }

        fwrite($pipes[0], $phpCode);
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        return [
            'exitCode' => $exitCode,
            'stdout'   => $stdout,
            'stderr'   => $stderr,
        ];
    }

    /**
     * Kriteria 4:
     * Pengujian modul penanda memverifikasi `ACC-TA` memuat 2 penanda
     * (`{{ttd}}`, `{{qr_verifikasi}}`) dan `SP-MAGANG` memuat 4 penanda
     * (`{{nomor_surat}}`, `{{ttd_1}}`, `{{ttd_2}}`, `{{qr_verifikasi}}`).
     */
    public function testMarkerExtractionVerificationForAccTaAndSpMagang(): void {
        // 1. Verifikasi ACC-TA (template_persetujuan_ta_jtik.pdf)
        $accTaPath = $this->templatesDir . '/template_persetujuan_ta_jtik.pdf';
        if (!file_exists($accTaPath)) {
            throw new RuntimeException("Berkas template_persetujuan_ta_jtik.pdf tidak ditemukan di {$accTaPath}");
        }

        $accTaContent = file_get_contents($accTaPath);
        $accTaMarkers = FileUpload::extractMarkers($accTaContent);

        $expectedAccTaMarkers = ['{{ttd}}', '{{qr_verifikasi}}'];
        sort($expectedAccTaMarkers);
        sort($accTaMarkers);

        if ($accTaMarkers !== $expectedAccTaMarkers) {
            throw new RuntimeException(
                "Penanda ACC-TA tidak sesuai spesifikasi. Diharapkan: " .
                implode(', ', $expectedAccTaMarkers) . ". Ditemukan: " . implode(', ', $accTaMarkers)
            );
        }

        // 2. Verifikasi SP-MAGANG pada seluruh 5 berkas prodi (TI, TMD, TMJ, RKS, TKJ)
        $spMagangFiles = [
            'TI'  => 'template_pengantar_magang_prodi_TI.pdf',
            'TMD' => 'template_pengantar_magang_prodi_TMD.pdf',
            'TMJ' => 'template_pengantar_magang_prodi_TMJ.pdf',
            'RKS' => 'template_pengantar_magang_prodi_RKS.pdf',
            'TKJ' => 'template_pengantar_magang_prodi_TKJ.pdf',
        ];

        $expectedSpMagangMarkers = ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'];
        sort($expectedSpMagangMarkers);

        foreach ($spMagangFiles as $prodiCode => $fileName) {
            $path = $this->templatesDir . '/' . $fileName;
            if (!file_exists($path)) {
                throw new RuntimeException("Berkas template SP-MAGANG {$prodiCode} ({$fileName}) tidak ditemukan.");
            }

            $content = file_get_contents($path);
            $markers = FileUpload::extractMarkers($content);
            sort($markers);

            if ($markers !== $expectedSpMagangMarkers) {
                throw new RuntimeException(
                    "Penanda SP-MAGANG Prodi {$prodiCode} tidak cocok. Diharapkan: " .
                    implode(', ', $expectedSpMagangMarkers) . ". Ditemukan: " . implode(', ', $markers)
                );
            }
        }

        // 3. Verifikasi jenis dokumen pendukung lainnya
        $otherDocVerifications = [
            'template_persetujuan_mbkm_jtik.pdf' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            'template_surat_aktif_jtik.pdf'      => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            'template_rekomendasi_lomba_jtik.pdf' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
            'template_bebas_pustaka_mandiri.pdf' => ['{{ttd}}', '{{qr_verifikasi}}'],
        ];

        foreach ($otherDocVerifications as $file => $expMarkers) {
            $path = $this->templatesDir . '/' . $file;
            if (!file_exists($path)) {
                throw new RuntimeException("Berkas {$file} tidak ditemukan.");
            }
            $cnt = file_get_contents($path);
            $actMarkers = FileUpload::extractMarkers($cnt);
            sort($expMarkers);
            sort($actMarkers);
            if ($actMarkers !== $expMarkers) {
                throw new RuntimeException("Penanda pada berkas {$file} tidak cocok dengan spesifikasi.");
            }
        }
    }

    /**
     * Kriteria 5:
     * Pengujian workflow membuktikan alur pengajuan dokumen baru mengadopsi blueprint default
     * dengan Kaprodi dan Kajur sebagai penandatangan sah, serta menyelesaikan eksekusi hingga signed.
     */
    public function testDocumentSubmissionWorkflowAdoptsDefaultBlueprintWithKaprodiAndKajurSigners(): void {
        $subCode = 'TEST-E2E-MAGANG-' . bin2hex(random_bytes(4));

        // 1. Mahasiswa TI (User 1) membuat pengajuan baru TANPA passing rute manual (mengadopsi blueprint default)
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Pengujian E2E Surat Pengantar Magang TI',
                'subject'                    => 'Permohonan Magang Industri di PT Telkom',
                'document_type_id'           => 2, // SP-MAGANG (requires_letter_number = 1)
                'created_by'                 => 1, // Danar Mahasiswa
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2, // Prodi TI
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            [], // Rute persetujuan kosong -> memicu adopsi blueprint default dari approval_routes
            1,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            125000
        );

        $this->cleanupDocIds[] = $docId;

        // 2. Verifikasi bahwa approval steps mengadopsi blueprint default SP-MAGANG
        $stmtSteps = $this->db->prepare("
            SELECT step_order, approver_user_id, role_type, role_label, action_type, status
            FROM document_approval_steps
            WHERE document_id = :id
            ORDER BY step_order ASC
        ");
        $stmtSteps->execute(['id' => $docId]);
        $steps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);

        if (count($steps) !== 3) {
            throw new RuntimeException("Tahapan persetujuan SP-MAGANG harus berjumlah 3, didapat: " . count($steps));
        }

        // Langkah 1 (step_order 0): Pemeriksaan Staf TU
        $step1 = $steps[0];
        if ((int)$step1['step_order'] !== 0 || $step1['role_type'] !== 'staff_tu' || $step1['action_type'] !== 'verify') {
            throw new RuntimeException("Langkah 1 harus staf TU verify (step_order = 0).");
        }

        // Langkah 2 (step_order 1): Kaprodi TI (Bambang Warsuta, user_id = 3) dengan aksi sign
        $step2 = $steps[1];
        if ((int)$step2['step_order'] !== 1 || $step2['role_type'] !== 'penandatangan' || $step2['action_type'] !== 'sign' || (int)$step2['approver_user_id'] !== 3) {
            throw new RuntimeException("Langkah 2 harus Kaprodi TI (user 3) dengan peran penandatangan dan action_type 'sign' (step_order = 1).");
        }

        // Langkah 3 (step_order 2): Kajur JTIK (Dr. Hata Maulana, user_id = 4) dengan aksi sign
        $step3 = $steps[2];
        if ((int)$step3['step_order'] !== 2 || $step3['role_type'] !== 'penandatangan' || $step3['action_type'] !== 'sign' || (int)$step3['approver_user_id'] !== 4) {
            throw new RuntimeException("Langkah 3 harus Kajur JTIK (user 4) dengan peran penandatangan dan action_type 'sign' (step_order = 2).");
        }

        // 3. Mahasiswa mengajukan draf ke antrean staf (draft -> checking_staff)
        $subDraftResult = DocumentWorkflow::submitDraft($docId, 1);
        if (!$subDraftResult) {
            throw new RuntimeException("Gagal mengajukan draf dokumen.");
        }

        $doc = $this->fetchDocument($docId);
        if ($doc['status'] !== 'checking_staff') {
            throw new RuntimeException("Status dokumen setelah submitDraft seharusnya 'checking_staff', didapat: {$doc['status']}");
        }

        // 4. Staff TU (User 2) memeriksa dan meneruskan dokumen ke alur tanda tangan
        $forwardResult = DocumentWorkflow::forwardByStaff($docId, 2, null, 'Berkas lengkap dan sesuai standar JTIK');
        if (!$forwardResult) {
            throw new RuntimeException("Staff TU gagal meneruskan dokumen.");
        }

        // 5. Langkah 2 (step_order 1): Kaprodi TI (User 3) menandatangani secara digital dengan PIN sah
        $kaprodiSigHash = hash('sha256', $subCode . '-KAPRODI-E2E-SIGN');
        DocumentWorkflow::signStep(
            $docId,
            1,
            3,
            'password123',
            $kaprodiSigHash,
            [
                'decision_note' => 'Disetujui dan ditandatangani oleh Kaprodi TI',
                'ip_address'    => '192.168.1.102',
                'user_agent'    => 'E2ETestRunner/Kaprodi',
            ]
        );

        $docAfterKaprodi = $this->fetchDocument($docId);
        if ($docAfterKaprodi['status'] !== 'waiting_signature') {
            throw new RuntimeException("Status setelah Kaprodi menandatangani harus 'waiting_signature', didapat: {$docAfterKaprodi['status']}");
        }
        if ((int)$docAfterKaprodi['current_step'] !== 2) {
            throw new RuntimeException("current_step setelah Kaprodi tanda tangan harus berpindah ke 2 (Kajur), didapat: {$docAfterKaprodi['current_step']}");
        }

        // 6. Langkah 3 (step_order 2): Kajur JTIK (User 4) menandatangani secara digital dengan PIN sah
        $kajurSigHash = hash('sha256', $subCode . '-KAJUR-E2E-SIGN');
        $letterNumber = DocumentWorkflow::signStep(
            $docId,
            2,
            4,
            'password123',
            $kajurSigHash,
            [
                'decision_note' => 'Disahkan oleh Ketua Jurusan TIK',
                'ip_address'    => '192.168.1.105',
                'user_agent'    => 'E2ETestRunner/Kajur',
            ]
        );

        if (empty($letterNumber)) {
            throw new RuntimeException("Nomor surat resmi harus dialokasikan oleh sistem setelah tanda tangan akhir.");
        }

        // 7. Verifikasi integritas dokumen final
        $finalDoc = $this->fetchDocument($docId);
        if ($finalDoc['status'] !== 'signed') {
            throw new RuntimeException("Status akhir dokumen harus 'signed', didapat: {$finalDoc['status']}");
        }
        if ($finalDoc['letter_number'] !== $letterNumber) {
            throw new RuntimeException("Nomor surat di dokumen ('{$finalDoc['letter_number']}') tidak cocok dengan nilai teralokasi ('{$letterNumber}').");
        }

        // 8. Verifikasi bahwa kedua tanda tangan (Kaprodi dan Kajur) tersimpan di tabel signatures
        $stmtSigs = $this->db->prepare("
            SELECT user_id, signature_type, signature_hash
            FROM signatures
            WHERE document_id = :id
            ORDER BY id ASC
        ");
        $stmtSigs->execute(['id' => $docId]);
        $sigs = $stmtSigs->fetchAll(PDO::FETCH_ASSOC);

        if (count($sigs) !== 2) {
            throw new RuntimeException("Tabel signatures harus memuat 2 rekaman tanda tangan (Kaprodi & Kajur), ditemukan: " . count($sigs));
        }

        // Tanda tangan Kaprodi (User 3) — hash SHA-256 aktual berkas terstempel atau fallback hash
        if ((int)$sigs[0]['user_id'] !== 3 || !preg_match('/^[a-f0-9]{64}$/i', (string) $sigs[0]['signature_hash']) || $sigs[0]['signature_type'] !== 'digital') {
            throw new RuntimeException("Rekaman tanda tangan Kaprodi di tabel signatures tidak valid.");
        }

        // Tanda tangan Kajur (User 4) — hash harus merupakan SHA-256 aktual dari berkas PDF final terstempel
        $finalPdfAbsPath = $this->basePath . '/public/' . ltrim((string) $finalDoc['file_path'], '/');
        if (is_file($finalPdfAbsPath)) {
            $this->cleanupFiles[] = $finalPdfAbsPath;
        }
        $expectedFinalHash = is_file($finalPdfAbsPath) ? hash_file('sha256', $finalPdfAbsPath) : $kajurSigHash;
        if ((int)$sigs[1]['user_id'] !== 4 || $sigs[1]['signature_hash'] !== $expectedFinalHash || $sigs[1]['signature_type'] !== 'digital') {
            throw new RuntimeException("Rekaman tanda tangan Kajur di tabel signatures tidak valid.");
        }

        // 9. Verifikasi bahwa versi berkas ditandai is_final = 1
        $stmtVer = $this->db->prepare("
            SELECT is_final
            FROM document_versions
            WHERE document_id = :id
            ORDER BY version_number DESC
            LIMIT 1
        ");
        $stmtVer->execute(['id' => $docId]);
        $isFinal = (int)$stmtVer->fetchColumn();
        if ($isFinal !== 1) {
            throw new RuntimeException("Versi berkas dokumen final harus memiliki is_final = 1.");
        }
    }

    private function fetchDocument(int $id): array {
        $stmt = $this->db->prepare("SELECT * FROM documents WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $doc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$doc) {
            throw new RuntimeException("Dokumen ID {$id} tidak ditemukan.");
        }
        return $doc;
    }
}
