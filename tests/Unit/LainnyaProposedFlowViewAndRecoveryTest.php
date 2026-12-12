<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\SubmissionController;
use App\Helpers\Session;
use App\Models\DocumentType;
use App\Services\StudentProposedFlowService;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Throwable;

class LainnyaProposedFlowViewAndRecoveryTest {
    private PDO $db;
    private array $cleanup = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $methods = [
            'testCreateViewRendersLainnyaProposedFlowBuilderAndStaffTuStep',
            'testCreateViewRestoresOldInputProposedFlowAndError',
            'testDirectToDosenAccTaViewAndStoreHaveNoRegression',
            'testRegularOfficialDocTypeSkAktifViewAndStoreHaveNoRegression',
            'testFileUploadJsSupportsProposedFlowAndNomorSuratNotice',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            } finally {
                $this->cleanup();
                Session::remove('user');
                Session::remove('user_id');
                Session::remove('academic_unit_id');
                Session::remove('form_errors');
                Session::remove('old_input');
            }
        }

        return $results;
    }

    private function cleanup(): void {
        foreach (array_reverse($this->cleanup) as [$table, $id]) {
            $stmt = $this->db->prepare("DELETE FROM {$table} WHERE id = :id");
            $stmt->execute(['id' => $id]);
        }
        $this->cleanup = [];
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertContains(string $needle, string $haystack, string $message): void {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (missing: {$needle})");
        }
    }

    private function assertNotContains(string $needle, string $haystack, string $message): void {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (unexpected: {$needle})");
        }
    }

    private function seedUnitWithStudentAndRecipients(): array {
        $student = $this->db->query("
            SELECT u.id, s.name, s.academic_unit_id
            FROM users u
            JOIN students s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id AND au.is_active = 1 AND au.type = 'prodi'
            WHERE u.role = 'mahasiswa' AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetch();

        if (!$student) {
            throw new RuntimeException('Tidak ada mahasiswa aktif pada unit prodi untuk pengujian.');
        }

        $prodiId = (int) $student['academic_unit_id'];
        $options = (new StudentProposedFlowService())->getRecipientOptions($prodiId);
        if (empty($options['structural_positions']) || empty($options['lecturers'])) {
            throw new RuntimeException('Opsi jabatan struktural atau dosen pada unit prodi tidak ditemukan.');
        }

        $pos = $options['structural_positions'][0];
        $lect = null;
        foreach ($options['lecturers'] as $cand) {
            $uid = (int) ($cand['user_id'] ?? $cand['id'] ?? 0);
            if ($uid > 0 && $uid !== (int) $pos['approver_user_id']) {
                $lect = $cand;
                break;
            }
        }
        if ($lect === null) {
            $lect = $options['lecturers'][0];
        }

        $staffRow = (new DocumentType())->getStaffByUnit($prodiId, 'Admin Prodi');

        return [
            'suffix'       => 'seed',
            'prodi_id'     => $prodiId,
            'student_id'   => (int) $student['id'],
            'student_name' => (string) $student['name'],
            'staff_name'   => (string) ($staffRow['name'] ?? 'Admin Prodi'),
            'position_id'  => (int) $pos['position_id'],
            'pos_name'     => (string) $pos['name'],
            'dosen1_name'  => (string) $pos['holder_name'],
            'dosen2_uid'   => (int) ($lect['user_id'] ?? $lect['id']),
            'dosen2_name'  => (string) $lect['name'],
        ];
    }

    private function renderCreateViewFor(array $seed, string $typeParam): string {
        Session::set('user_id', $seed['student_id']);
        Session::set('academic_unit_id', $seed['prodi_id']);
        Session::set('user', [
            'id'               => $seed['student_id'],
            'name'             => $seed['student_name'],
            'role'             => 'mahasiswa',
            'academic_unit_id' => $seed['prodi_id'],
        ]);

        $_GET['type'] = $typeParam;
        $controller = new SubmissionController();
        $request = new Request();
        $response = new Response();

        ob_start();
        try {
            $controller->create($request, $response);
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        } finally {
            unset($_GET['type']);
        }
    }

    public function testCreateViewRendersLainnyaProposedFlowBuilderAndStaffTuStep(): void {
        $seed = $this->seedUnitWithStudentAndRecipients();
        $html = $this->renderCreateViewFor($seed, 'lainnya');

        $this->assertContains('id="proposedFlowSection"', $html, 'Expected Usulan Alur builder section');
        $this->assertNotContains('id="dosenTujuanSection"', $html, 'Lainnya must not render single dosen picker');
        $this->assertContains('id="addProposedSignerBtn"', $html, 'Expected add signer button');
        $this->assertContains('<optgroup label="Jabatan Struktural">', $html, 'Expected structural positions optgroup');
        $this->assertContains('<optgroup label="Dosen">', $html, 'Expected lecturers optgroup');
        $this->assertContains($seed['pos_name'], $html, 'Expected structural position name');
        $this->assertContains($seed['dosen1_name'], $html, 'Expected structural position holder name');
        $this->assertContains($seed['dosen2_name'], $html, 'Expected lecturer option');
        $this->assertContains('{{ttd_1}}', $html, 'Expected numbered {{ttd_1}} marker');
        $this->assertContains('{{nomor_surat}}', $html, 'Expected optional {{nomor_surat}} mention');
        $this->assertContains('{{qr_verifikasi}}', $html, 'Expected optional {{qr_verifikasi}} mention');
        $this->assertNotContains('<code>{{ttd}}</code>', $html, 'Lainnya guide must not mention single {{ttd}}');
        $this->assertContains('id="lainnyaFlowSteps"', $html, 'Expected Lainnya flow preview container');
        $this->assertContains('Diperiksa TU', $html, 'Expected initial TU review step');
        $this->assertContains($seed['staff_name'], $html, 'Expected Staff TU name in flow preview');
        $this->assertContains('Selesai', $html, 'Expected final Selesai step');
    }

    public function testCreateViewRestoresOldInputProposedFlowAndError(): void {
        $seed = $this->seedUnitWithStudentAndRecipients();

        $oldFlow = [
            ['type' => 'structural', 'position_id' => $seed['position_id']],
            ['type' => 'dosen', 'user_id' => $seed['dosen2_uid']],
        ];
        Session::set('old_input', [
            'document_type_id' => 'lainnya',
            'title'            => 'Pengajuan Surat Izin',
            'proposed_flow'    => json_encode($oldFlow),
        ]);
        Session::set('form_errors', [
            'proposed_flow' => 'Contoh error validasi usulan alur.',
        ]);

        $html = $this->renderCreateViewFor($seed, 'lainnya');

        $this->assertContains('2 / 5 penandatangan', $html, 'Expected restored 2 rows count');
        $this->assertContains('{{ttd_2}}', $html, 'Expected restored {{ttd_2}} marker');
        $this->assertContains('value="structural:' . $seed['position_id'] . '"', $html, 'Expected structural option value');
        $this->assertContains('value="dosen:' . $seed['dosen2_uid'] . '"', $html, 'Expected dosen option value');
        $this->assertContains('id="proposedFlowError"', $html, 'Expected proposed_flow error element');
        $this->assertContains('Contoh error validasi usulan alur.', $html, 'Expected restored error text');
        $this->assertContains('value="Pengajuan Surat Izin"', $html, 'Expected restored title');
    }

    public function testDirectToDosenAccTaViewAndStoreHaveNoRegression(): void {
        $seed = $this->seedUnitWithStudentAndRecipients();

        // Seed a langsung_dosen document type (like ACC-TA)
        $code = 'ACC-TA-' . substr(bin2hex(random_bytes(4)), 0, 6);
        $stmt = $this->db->prepare("
            INSERT INTO document_types (code, name, category, review_scope, academic_unit_id, is_active)
            VALUES (:code, :name, 'langsung_dosen', 'dosen', :unit, 1)
            RETURNING id
        ");
        $stmt->execute([
            'code' => $code,
            'name' => 'Lembar Persetujuan TA',
            'unit' => $seed['prodi_id'],
        ]);
        $accTaId = (int) $stmt->fetchColumn();
        $this->cleanup[] = ['document_types', $accTaId];

        $html = $this->renderCreateViewFor($seed, (string) $accTaId);

        $this->assertContains('id="dosenTujuanSection"', $html, 'ACC-TA must keep single dosen tujuan picker');
        $this->assertNotContains('id="proposedFlowSection"', $html, 'ACC-TA must not show Usulan Alur builder');
        $this->assertContains('Panduan Pengajuan Langsung ke Dosen:', $html, 'ACC-TA must keep direct-to-dosen guide');
        $this->assertContains('<code>{{ttd}}</code>', $html, 'ACC-TA guide must still require {{ttd}}');

        // Verify store() for ACC-TA still creates waiting_signature + langsung_dosen + {{ttd}}
        $pdfPath = $this->createMinimalPdfWithMarkers(['{{ttd}}', '{{qr_verifikasi}}']);
        $title = 'ACC TA Regression ' . uniqid('', true);
        $createdDocId = 0;
        try {
            $this->runStoreSubmission($seed, (string) $accTaId, $pdfPath, $title, ['target_signer_id' => (string) $seed['dosen2_uid']]);

            $docStmt = $this->db->prepare("SELECT id, status, route_type, document_type_id FROM documents WHERE title = :title ORDER BY id DESC LIMIT 1");
            $docStmt->execute(['title' => $title]);
            $doc = $docStmt->fetch();
            $this->assertTrue(is_array($doc), 'Created ACC-TA document must exist');
            $docId = (int) $doc['id'];
            $createdDocId = $docId;
            $this->assertTrue(($doc['status'] ?? '') === 'waiting_signature', 'ACC-TA status must be waiting_signature');
            $this->assertTrue(($doc['route_type'] ?? '') === 'langsung_dosen', 'ACC-TA route_type must be langsung_dosen');

            $appStmt = $this->db->prepare("SELECT approver_user_id, role_label, signature_marker FROM document_approval_steps WHERE document_id = :id");
            $appStmt->execute(['id' => $docId]);
            $approvals = $appStmt->fetchAll() ?: [];
            $this->assertTrue(count($approvals) === 1, 'ACC-TA must have exactly 1 approval step');
            $this->assertTrue((int) ($approvals[0]['approver_user_id'] ?? 0) === $seed['dosen2_uid'], 'ACC-TA approver must match target_signer_id');
            $this->assertTrue(($approvals[0]['signature_marker'] ?? '') === '{{ttd}}', 'ACC-TA marker must be {{ttd}}');
        } finally {
            if ($createdDocId > 0) {
                \Tests\Support\TestDbCleanup::deleteDocuments($this->db, [$createdDocId]);
            }
            if (is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    private function createMinimalPdfWithMarkers(array $markers): string {
        $tmpPdf = tempnam(sys_get_temp_dir(), 'reg_') . '.pdf';
        $y = 700;
        $textOps = [];
        foreach ($markers as $m) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $m);
            $textOps[] = "1 0 0 1 100 {$y} Tm ({$escaped}) Tj";
            $y -= 60;
        }
        $stream = "BT /F1 12 Tf " . implode(' ', $textOps) . " ET";
        $objs = [
            "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
            "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
            "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj\n",
            "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
            "5 0 obj << /Length " . strlen($stream) . " >> stream\n{$stream}\nendstream endobj\n",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objs); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";
        file_put_contents($tmpPdf, $pdf);
        return $tmpPdf;
    }

    private function runStoreSubmission(array $seed, string $docTypeId, string $pdfPath, string $title, array $extraPost = []): void {
        $basePath = var_export(BASE_PATH, true);
        $uid = (int) $seed['student_id'];
        $unitId = (int) $seed['prodi_id'];
        $pdfExport = var_export($pdfPath, true);
        $size = (int) filesize($pdfPath);
        $postExport = var_export(array_merge([
            'document_type_id' => $docTypeId,
            'title'            => $title,
            'declaration'      => '1',
        ], $extraPost), true);

        $script = <<<PHP
<?php
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool {
        return is_file(\$filename);
    }
    function move_uploaded_file(string \$from, string \$to): bool {
        return copy(\$from, \$to);
    }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string \$class): void {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$dir) {
            \$len = strlen(\$prefix);
            if (strncmp(\$prefix, \$class, \$len) === 0) {
                \$file = \$dir . str_replace('\\\\', '/', substr(\$class, \$len)) . '.php';
                if (file_exists(\$file)) {
                    require_once \$file;
                }
            }
        }
    });
    require_once BASE_PATH . '/core/App.php';
    require_once BASE_PATH . '/core/Database.php';
    \\App\\Helpers\\Session::set('user_id', {$uid});
    \\App\\Helpers\\Session::set('academic_unit_id', {$unitId});
    \\App\\Helpers\\Session::set('role', 'mahasiswa');
    \\App\\Helpers\\Session::set('user', ['id' => {$uid}, 'academic_unit_id' => {$unitId}, 'role' => 'mahasiswa']);
    \$token = \\App\\Helpers\\SubmissionIdempotency::issue('mahasiswa');
    \$_SERVER['REQUEST_METHOD'] = 'POST';
    \$_POST = array_merge(['submission_token' => \$token], {$postExport});
    \$_FILES = [
        'document' => [
            'name'     => 'acc-ta.pdf',
            'type'     => 'application/pdf',
            'tmp_name' => {$pdfExport},
            'error'    => UPLOAD_ERR_OK,
            'size'     => {$size},
        ],
    ];
    register_shutdown_function(static function (): void {
        \$errs = \\App\\Helpers\\Session::get('form_errors', []);
        \$danger = \\App\\Helpers\\Flash::get('danger');
        if (!empty(\$errs) || !empty(\$danger)) {
            fwrite(STDERR, 'ERRORS: ' . json_encode(['form' => \$errs, 'danger' => \$danger]) . "\n");
        }
    });
    (new \\App\\Controllers\\Mahasiswa\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
}
PHP;

        $tmpScript = tempnam(sys_get_temp_dir(), 'accta_run_') . '.php';
        file_put_contents($tmpScript, $script);
        try {
            $cmd = 'php ' . escapeshellarg($tmpScript) . ' 2>&1';
            $out = [];
            $code = 0;
            exec($cmd, $out, $code);
            $raw = implode("\n", $out);
            if ($code !== 0 || str_contains($raw, 'ERRORS:')) {
                throw new RuntimeException('ACC-TA store subprocess failed: ' . $raw);
            }
        } finally {
            @unlink($tmpScript);
        }
    }

    public function testRegularOfficialDocTypeSkAktifViewAndStoreHaveNoRegression(): void {
        $seed = $this->seedUnitWithStudentAndRecipients();

        // Gunakan SK-AKTIF yang aktif di unit prodi mahasiswa, atau buat jenis pejabat prodi sementara
        $skAktif = $this->db->query("
            SELECT id, code, name
            FROM document_types
            WHERE code = 'SK-AKTIF' AND is_active = 1
            LIMIT 1
        ")->fetch();
        $this->assertTrue(is_array($skAktif), 'SK-AKTIF aktif harus tersedia di database.');
        $skAktifId = (int) $skAktif['id'];

        $html = $this->renderCreateViewFor($seed, (string) $skAktifId);
        $this->assertNotContains('id="proposedFlowSection"', $html, 'SK-AKTIF must not show Usulan Alur builder');
        $this->assertNotContains('id="lainnyaMarkerGuide"', $html, 'SK-AKTIF must not show Lainnya marker guide');
        $this->assertContains('Penanda sistem template:', $html, 'SK-AKTIF must show template system markers');

        $requiredMarkers = (new DocumentType())->resolveRequiredMarkers(
            (new DocumentType())->findActiveTypeForStudent($skAktifId, $seed['prodi_id']) ?? [],
            $seed['prodi_id']
        );
        $pdfPath = $this->createMinimalPdfWithMarkers($requiredMarkers);
        $title = 'SK Aktif Regression ' . uniqid('', true);
        $createdDocId = 0;
        try {
            $this->runStoreSubmission($seed, (string) $skAktifId, $pdfPath, $title);

            $docStmt = $this->db->prepare("SELECT id, status, route_type, has_letter_number_marker FROM documents WHERE title = :title ORDER BY id DESC LIMIT 1");
            $docStmt->execute(['title' => $title]);
            $doc = $docStmt->fetch();
            $this->assertTrue(is_array($doc), 'Created SK-AKTIF document must exist');
            $createdDocId = (int) $doc['id'];
            $this->assertTrue(($doc['status'] ?? '') === 'checking_staff', 'SK-AKTIF status must be checking_staff');
            $this->assertTrue(($doc['route_type'] ?? '') === 'pejabat', 'SK-AKTIF route_type must be pejabat');
            $this->assertTrue((int) ($doc['has_letter_number_marker'] ?? 0) === 0, 'SK-AKTIF must not set Lainnya conditional has_letter_number_marker flag');
        } finally {
            if ($createdDocId > 0) {
                \Tests\Support\TestDbCleanup::deleteDocuments($this->db, [$createdDocId]);
            }
            if (is_file($pdfPath)) {
                @unlink($pdfPath);
            }
        }
    }

    public function testFileUploadJsSupportsProposedFlowAndNomorSuratNotice(): void {
        $jsPath = __DIR__ . '/../../public/js/file-upload.js';
        $js = file_get_contents($jsPath);
        $this->assertTrue($js !== false, 'Could not read public/js/file-upload.js');

        $this->assertContains("data.append('proposed_flow'", $js, 'file-upload.js must send proposed_flow for Lainnya');
        $this->assertContains('revalidateSelectedPdfIfAny', $js, 'file-upload.js must expose revalidateSelectedPdfIfAny');
        $this->assertContains('orphan_markers', $js, 'file-upload.js must render orphan_markers on error');
        $this->assertContains("isLainnya && state === 'success' && payload.has_nomor_surat", $js, 'file-upload.js must scope {{nomor_surat}} notice to Lainnya + success');
        $this->assertContains('otomatis menerima Nomor Surat Resmi Program Studi setelah disahkan', $js, 'file-upload.js must use accurate ADR-0021 wording');
        $this->assertNotContains('Staff TU dapat mengisikan nomor surat resmi', $js, 'file-upload.js must not claim Staff TU fills letter number manually');
    }
}
