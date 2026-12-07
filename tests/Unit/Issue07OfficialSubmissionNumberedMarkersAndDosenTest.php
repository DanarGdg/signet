<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Issue 07:
 * Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Resmi Mahasiswa
 * dan Ajukan Dokumen Staff TU.
 */
class Issue07OfficialSubmissionNumberedMarkersAndDosenTest {
    private PDO $db;
    /** @var int[] */
    private array $cleanupDocIds = [];
    /** @var int[] */
    private array $cleanupTypeIds = [];
    /** @var string[] */
    private array $cleanupFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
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
            'testMahasiswaOfficialSubmissionValidatesNumberedMarkersAndInheritsSignatureMarker',
            'testSingleSignerOfficialSubmissionForMahasiswaAndStaffTuInheritsTtd1',
            'testStaffSubmissionValidatePdfAndStoreEnforceNumberedSlotsAndRejectLegacy',
            'testStaffSubmissionSupportsMultipleDosenStepsWithinParentJurusan',
            'testStaffSubmissionClientScriptUsesNumberedSignatureMarkersWithoutRoleMarkerDependency',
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
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupTypeIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupTypeIds as $typeId) {
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = ?')->execute([$typeId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = ?')->execute([$typeId]);
        }
        $this->cleanupTypeIds = [];
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'
            );
        }
    }

    /**
     * Membuat berkas PDF minimal yang valid dan berisi teks penanda nyata untuk dipindai oleh scan_markers.js.
     */
    private function createMinimalPdfWithText(string $text): string {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT\n/F1 12 Tf\n72 720 Td\n({$escaped}) Tj\nET\n";
        $len = strlen($stream);

        $pdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n"
            . "0000000000 65535 f \n"
            . "0000000009 00000 n \n"
            . "0000000058 00000 n \n"
            . "0000000115 00000 n \n"
            . "0000000241 00000 n \n"
            . "0000000350 00000 n \n"
            . "trailer << /Size 6 /Root 1 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";

        $path = sys_get_temp_dir() . '/issue07_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        $this->cleanupFiles[] = $path;

        return $path;
    }

    /**
     * Menjalankan skrip PHP terisolasi dengan override move_uploaded_file & is_uploaded_file
     * di namespace App\Helpers agar FileUpload dapat menerima berkas uji sementara.
     *
     * @return array{exitCode:int, stdout:string, stderr:string}
     */
    private function runWithUploadMock(string $bodyCode): array {
        $basePath = var_export(BASE_PATH, true);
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
                    return;
                }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    {$bodyCode}
}
PHP;
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i07_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan sub-proses PHP.');
            }
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            return ['exitCode' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }

    private function findActiveStudent(): array {
        $row = $this->db->query("
            SELECT u.id AS user_id, s.name, s.academic_unit_id
            FROM students s
            JOIN users u ON u.id = s.user_id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1 AND au.type = 'prodi'
            ORDER BY u.id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException('Tidak ada mahasiswa aktif untuk pengujian Issue 07.');
        }

        return [
            'user_id'          => (int) $row['user_id'],
            'name'             => (string) $row['name'],
            'academic_unit_id' => (int) $row['academic_unit_id'],
        ];
    }

    public function testMahasiswaOfficialSubmissionValidatesNumberedMarkersAndInheritsSignatureMarker(): void {
        $student = $this->findActiveStudent();
        $code = 'TST-I07-MHS-' . strtoupper(bin2hex(random_bytes(3)));

        // Buat jenis dokumen resmi tanpa template aktif agar resolveRequiredMarkers membaca approval_routes.signature_marker
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', :unit_id, 1, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtType->execute([
            'name'    => 'Uji Issue 07 Surat Resmi 2 TTD ' . $code,
            'code'    => $code,
            'unit_id' => $student['academic_unit_id'],
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        $stmtRoute = $this->db->prepare("
            INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker)
            VALUES (?, ?, ?, ?, ?, NULL, ?)
        ");
        $stmtRoute->execute([$typeId, 1, 'staff_tu', 'Admin Prodi', 'verify', null]);
        $stmtRoute->execute([$typeId, 2, 'verifikator', 'Kaprodi', 'verify', null]);
        $stmtRoute->execute([$typeId, 3, 'penandatangan', 'Dosen', 'sign', '{{ttd_2}}']);
        $stmtRoute->execute([$typeId, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}']);

        $pdfLegacy = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_kaprodi}} {{ttd_kajur}} {{qr_verifikasi}}');
        $pdfMissingSecond = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $pdfValid = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');

        // 1. validateUpload harus menolak PDF dengan penanda jabatan lama ({{ttd_kaprodi}}/{{ttd_kajur}})
        $resLegacy = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'mahasiswa');
            \App\Helpers\Session::set('academic_unit_id', %d);
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'mahasiswa', 'academic_unit_id' => %d]);
            $_POST = ['document_type_id' => '%d'];
            $_FILES = ['document' => [
                'name' => 'legacy.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            ob_start();
            (new \App\Controllers\Mahasiswa\SubmissionController())->validateUpload(new \Core\Request(), new \Core\Response());
            echo ob_get_clean();
PHP,
            $student['user_id'],
            $student['academic_unit_id'],
            $student['user_id'],
            $student['academic_unit_id'],
            $typeId,
            var_export($pdfLegacy, true),
            var_export($pdfLegacy, true)
        ));
        $dataLegacy = json_decode($resLegacy['stdout'], true);
        $this->assertTrue(is_array($dataLegacy), 'Response validateUpload legacy harus JSON valid: ' . $resLegacy['stdout'] . ' ' . $resLegacy['stderr']);
        $this->assertSame(false, $dataLegacy['success'] ?? null, 'PDF dengan penanda jabatan lama harus ditolak.');
        $this->assertTrue(
            in_array('{{ttd_1}}', $dataLegacy['missing'] ?? [], true) && in_array('{{ttd_2}}', $dataLegacy['missing'] ?? [], true),
            'Missing markers harus melaporkan {{ttd_1}} dan {{ttd_2}} yang tidak ada. Got: ' . json_encode($dataLegacy)
        );

        // 2. validateUpload harus menolak PDF yang kekurangan {{ttd_2}}
        $resMissing = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'mahasiswa');
            \App\Helpers\Session::set('academic_unit_id', %d);
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'mahasiswa', 'academic_unit_id' => %d]);
            $_POST = ['document_type_id' => '%d'];
            $_FILES = ['document' => [
                'name' => 'missing_ttd2.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            ob_start();
            (new \App\Controllers\Mahasiswa\SubmissionController())->validateUpload(new \Core\Request(), new \Core\Response());
            echo ob_get_clean();
PHP,
            $student['user_id'],
            $student['academic_unit_id'],
            $student['user_id'],
            $student['academic_unit_id'],
            $typeId,
            var_export($pdfMissingSecond, true),
            var_export($pdfMissingSecond, true)
        ));
        $dataMissing = json_decode($resMissing['stdout'], true);
        $this->assertSame(false, $dataMissing['success'] ?? null, 'PDF tanpa {{ttd_2}} harus ditolak.');
        $this->assertTrue(in_array('{{ttd_2}}', $dataMissing['missing'] ?? [], true), 'Missing harus memuat {{ttd_2}}.');

        // 3. validateUpload harus menerima PDF dengan {{nomor_surat}}, {{ttd_1}}, {{ttd_2}}, {{qr_verifikasi}}
        $resValid = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'mahasiswa');
            \App\Helpers\Session::set('academic_unit_id', %d);
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'mahasiswa', 'academic_unit_id' => %d]);
            $_POST = ['document_type_id' => '%d'];
            $_FILES = ['document' => [
                'name' => 'valid.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            ob_start();
            (new \App\Controllers\Mahasiswa\SubmissionController())->validateUpload(new \Core\Request(), new \Core\Response());
            echo ob_get_clean();
PHP,
            $student['user_id'],
            $student['academic_unit_id'],
            $student['user_id'],
            $student['academic_unit_id'],
            $typeId,
            var_export($pdfValid, true),
            var_export($pdfValid, true)
        ));
        $dataValid = json_decode($resValid['stdout'], true);
        $this->assertSame(true, $dataValid['success'] ?? null, 'PDF lengkap harus lolos validateUpload: ' . $resValid['stdout']);
        $this->assertSame([], $dataValid['missing'] ?? null, 'PDF lengkap tidak boleh memiliki missing markers.');

        // 4. store() dengan PDF valid harus membuat dokumen dan mewariskan signature_marker persis ke document_approval_steps
        $uniqueTitle = 'Pengajuan Resmi Issue 07 ' . bin2hex(random_bytes(4));
        $resStore = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'mahasiswa');
            \App\Helpers\Session::set('academic_unit_id', %d);
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'mahasiswa', 'academic_unit_id' => %d]);
            $token = \App\Helpers\SubmissionIdempotency::issue('mahasiswa');
            $_POST = [
                'submission_token' => $token,
                'document_type_id' => '%d',
                'title'            => %s,
                'notes'            => 'Catatan uji Issue 07',
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'valid_submit.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            (new \App\Controllers\Mahasiswa\SubmissionController())->store(new \Core\Request(), new \Core\Response());
            echo 'ERRORS=' . json_encode(\App\Helpers\Session::get('form_errors', [])) . PHP_EOL;
            echo 'FLASH=' . json_encode(\App\Helpers\Flash::get('submission_success')) . PHP_EOL;
PHP,
            $student['user_id'],
            $student['academic_unit_id'],
            $student['user_id'],
            $student['academic_unit_id'],
            $typeId,
            var_export($uniqueTitle, true),
            var_export($pdfValid, true),
            var_export($pdfValid, true)
        ));

        $stmtDoc = $this->db->prepare('SELECT id, file_path FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
        $stmtDoc->execute([$uniqueTitle]);
        $docRow = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $docRow !== false,
            'Mahasiswa store() harus menyimpan dokumen resmi dengan PDF valid. Output: ' . $resStore['stdout'] . ' ' . $resStore['stderr']
        );
        $docId = (int) $docRow['id'];
        $this->cleanupDocIds[] = $docId;
        if (!empty($docRow['file_path'])) {
            $rel = ltrim((string) $docRow['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps = $this->db->prepare('
            SELECT step_order, role_type, role_label, action_type, signature_marker
            FROM document_approval_steps
            WHERE document_id = ?
            ORDER BY step_order ASC
        ');
        $stmtSteps->execute([$docId]);
        $steps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);

        $this->assertSame(4, count($steps), 'Harus ada 4 baris langkah (1 staff_tu + 3 langkah rute).');
        $this->assertSame(null, $steps[0]['signature_marker'], 'Langkah staff_tu harus memiliki signature_marker NULL.');
        $this->assertSame(null, $steps[1]['signature_marker'], 'Langkah verifikasi Kaprodi harus memiliki signature_marker NULL.');
        $this->assertSame('Dosen', $steps[2]['role_label'], 'Langkah ke-3 harus berlabel Dosen.');
        $this->assertSame('{{ttd_2}}', $steps[2]['signature_marker'], 'Langkah sign Dosen harus mewarisi signature_marker {{ttd_2}}.');
        $this->assertSame('Kajur', $steps[3]['role_label'], 'Langkah ke-4 harus berlabel Kajur.');
        $this->assertSame('{{ttd_1}}', $steps[3]['signature_marker'], 'Langkah sign Kajur harus mewarisi signature_marker {{ttd_1}}.');
    }

    public function testSingleSignerOfficialSubmissionForMahasiswaAndStaffTuInheritsTtd1(): void {
        $student = $this->findActiveStudent();
        $code = 'TST-I07-1TTD-' . strtoupper(bin2hex(random_bytes(3)));

        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', :unit_id, 1, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtType->execute([
            'name'    => 'Uji Issue 07 1 Penandatangan ' . $code,
            'code'    => $code,
            'unit_id' => $student['academic_unit_id'],
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        $stmtRoute = $this->db->prepare("
            INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker)
            VALUES (?, ?, ?, ?, ?, NULL, ?)
        ");
        $stmtRoute->execute([$typeId, 1, 'staff_tu', 'Admin Prodi', 'verify', null]);
        $stmtRoute->execute([$typeId, 2, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}']);

        $pdfValidOne = $this->createMinimalPdfWithText('Surat 1 TTD {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');

        // 1. Pengajuan resmi 1 penandatangan oleh Mahasiswa
        $mhsTitle = 'Mhs 1 Penandatangan ' . bin2hex(random_bytes(4));
        $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'mahasiswa');
            \App\Helpers\Session::set('academic_unit_id', %d);
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'mahasiswa', 'academic_unit_id' => %d]);
            $token = \App\Helpers\SubmissionIdempotency::issue('mahasiswa');
            $_POST = [
                'submission_token' => $token,
                'document_type_id' => '%d',
                'title'            => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'mhs_one.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            (new \App\Controllers\Mahasiswa\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $student['user_id'],
            $student['academic_unit_id'],
            $student['user_id'],
            $student['academic_unit_id'],
            $typeId,
            var_export($mhsTitle, true),
            var_export($pdfValidOne, true),
            var_export($pdfValidOne, true)
        ));

        $stmtDoc = $this->db->prepare('SELECT id, file_path FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
        $stmtDoc->execute([$mhsTitle]);
        $mhsDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($mhsDoc !== false, 'Pengajuan Mahasiswa 1 penandatangan harus tersimpan.');
        $mhsDocId = (int) $mhsDoc['id'];
        $this->cleanupDocIds[] = $mhsDocId;
        if (!empty($mhsDoc['file_path'])) {
            $rel = ltrim((string) $mhsDoc['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps = $this->db->prepare('SELECT role_type, action_type, signature_marker FROM document_approval_steps WHERE document_id = ? ORDER BY step_order ASC');
        $stmtSteps->execute([$mhsDocId]);
        $mhsSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(2, count($mhsSteps), 'Pengajuan 1 penandatangan harus menyimpan 2 langkah (staff_tu + Kajur).');
        $this->assertSame(null, $mhsSteps[0]['signature_marker'], 'Langkah staff_tu harus memiliki signature_marker NULL.');
        $this->assertSame('{{ttd_1}}', $mhsSteps[1]['signature_marker'], 'Langkah penandatangan tunggal Mahasiswa harus mewarisi {{ttd_1}}.');

        // 2. Ajukan Dokumen 1 penandatangan oleh Staff TU (auto-assign {{ttd_1}})
        $staffModel = new \App\Models\StaffSubmission();
        $staffUserId = 1002;
        $ctx = $staffModel->staffContext($staffUserId);
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus tersedia.');
        $positions = $staffModel->positionsFor($ctx['jurusan_unit_ids']);
        $staffTitle = 'Staff 1 Penandatangan ' . bin2hex(random_bytes(4));
        $singleRoute = [['position_id' => (int) $positions[0]['id'], 'action' => 'sign']];

        $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'staff_one.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($staffTitle, true),
            $typeId,
            var_export(json_encode($singleRoute), true),
            var_export($pdfValidOne, true),
            var_export($pdfValidOne, true)
        ));

        $stmtDoc->execute([$staffTitle]);
        $staffDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($staffDoc !== false, 'Ajukan Dokumen Staff TU 1 penandatangan harus tersimpan.');
        $staffDocId = (int) $staffDoc['id'];
        $this->cleanupDocIds[] = $staffDocId;
        if (!empty($staffDoc['file_path'])) {
            $rel = ltrim((string) $staffDoc['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps->execute([$staffDocId]);
        $staffSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(1, count($staffSteps), 'Ajukan Dokumen Staff TU 1 penandatangan harus menyimpan 1 langkah.');
        $this->assertSame('{{ttd_1}}', $staffSteps[0]['signature_marker'], 'Langkah penandatangan tunggal Staff TU harus menyimpan {{ttd_1}}.');
    }

    public function testStaffSubmissionValidatePdfAndStoreEnforceNumberedSlotsAndRejectLegacy(): void {
        $staffModel = new \App\Models\StaffSubmission();
        $staffUserId = 1002; // Staff TU Prodi TI (JTIK)
        $ctx = $staffModel->staffContext($staffUserId);
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus tersedia.');

        $positions = $staffModel->positionsFor($ctx['jurusan_unit_ids']);
        $this->assertTrue(count($positions) >= 2, 'Minimal 2 dosen/pejabat aktif harus tersedia di JTIK.');
        foreach ($positions as $pos) {
            $this->assertTrue(
                !array_key_exists('marker', $pos) || $pos['marker'] === null,
                'positionsFor() tidak boleh lagi bergantung pada atribut penanda berbasis nama jabatan.'
            );
        }

        // Buat jenis dokumen resmi dengan 2 penandatangan (termasuk 1 langkah Dosen) untuk menguji defaultStepsFor
        $code = 'TST-I07-STF-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active, created_at, updated_at)
            VALUES (:name, :code, 'pejabat', 'prodi', :unit_id, 1, 1, NOW(), NOW())
            RETURNING id
        ");
        $stmtType->execute([
            'name'    => 'Uji Issue 07 Staff Submission ' . $code,
            'code'    => $code,
            'unit_id' => $ctx['unit_id'],
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        $stmtRoute = $this->db->prepare("
            INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker)
            VALUES (?, ?, ?, ?, ?, NULL, ?)
        ");
        $stmtRoute->execute([$typeId, 1, 'verifikator', 'Kaprodi', 'verify', null]);
        $stmtRoute->execute([$typeId, 2, 'penandatangan', 'Dosen', 'sign', '{{ttd_1}}']);
        $stmtRoute->execute([$typeId, 3, 'penandatangan', 'Kajur', 'sign', '{{ttd_2}}']);

        $defaultSteps = $staffModel->defaultStepsFor($typeId, $ctx['jurusan_unit_ids'], $ctx['unit_id'], $ctx['jurusan_id']);
        $this->assertSame(3, count($defaultSteps), 'defaultStepsFor() harus mengembalikan 3 langkah termasuk langkah Dosen.');
        $this->assertTrue(
            array_key_exists('signature_marker', $defaultSteps[0]) && $defaultSteps[0]['signature_marker'] === null,
            'Langkah verify harus memiliki signature_marker null.'
        );
        $this->assertSame('Dosen', $defaultSteps[1]['role_label'] ?? null, 'Langkah ke-2 harus berlabel Dosen.');
        $this->assertSame('{{ttd_1}}', $defaultSteps[1]['signature_marker'] ?? null, 'Langkah sign ke-1 harus memiliki signature_marker {{ttd_1}}.');
        $this->assertSame('{{ttd_2}}', $defaultSteps[2]['signature_marker'] ?? null, 'Langkah sign ke-2 harus memiliki signature_marker {{ttd_2}}.');

        $pos1 = $positions[0];
        $pos2 = $positions[1];
        $twoSignerRoute = [
            ['position_id' => (int) $pos1['id'], 'action' => 'sign', 'signature_marker' => '{{ttd_2}}'],
            ['position_id' => (int) $pos2['id'], 'action' => 'sign', 'signature_marker' => '{{ttd_1}}'],
        ];

        $pdfLegacy = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_kaprodi}} {{ttd_kajur}} {{qr_verifikasi}}');
        $pdfMissingSecond = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $pdfValidTwo = $this->createMinimalPdfWithText('Surat {{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');

        // 1. validatePdf dengan route_steps (2 signers) menolak PDF dengan penanda jabatan lama
        $resValLegacy = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $_POST = [
                'document_type_id' => '%d',
                'route_steps'      => %s,
            ];
            $_FILES = ['document' => [
                'name' => 'legacy.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            ob_start();
            (new \App\Controllers\Staff\SubmissionController())->validatePdf(new \Core\Request(), new \Core\Response());
            echo ob_get_clean();
PHP,
            $staffUserId,
            $staffUserId,
            $typeId,
            var_export(json_encode($twoSignerRoute), true),
            var_export($pdfLegacy, true),
            var_export($pdfLegacy, true)
        ));
        $valLegacy = json_decode($resValLegacy['stdout'], true);
        $this->assertTrue(is_array($valLegacy), 'Response validatePdf harus JSON valid: ' . $resValLegacy['stdout'] . ' ' . $resValLegacy['stderr']);
        $this->assertSame(false, $valLegacy['verified'] ?? null, 'PDF dengan penanda lama tidak boleh lolos validatePdf.');
        $this->assertTrue(
            in_array('{{ttd_1}}', $valLegacy['missing'] ?? [], true) && in_array('{{ttd_2}}', $valLegacy['missing'] ?? [], true),
            'validatePdf harus melaporkan {{ttd_1}} dan {{ttd_2}} yang hilang. Got: ' . json_encode($valLegacy)
        );

        // 2. store() menolak PDF yang kekurangan {{ttd_2}}
        $blockedTitle = 'Staff Blocked Missing TTD2 ' . bin2hex(random_bytes(4));
        $resBlocked = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'missing2.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            register_shutdown_function(static function (): void {
                echo 'ERRORS=' . json_encode(\App\Helpers\Session::get('form_errors', [])) . PHP_EOL;
            });
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($blockedTitle, true),
            $typeId,
            var_export(json_encode($twoSignerRoute), true),
            var_export($pdfMissingSecond, true),
            var_export($pdfMissingSecond, true)
        ));
        $this->assertTrue(
            str_contains($resBlocked['stdout'], '{{ttd_2}}'),
            'store() harus menolak PDF yang kekurangan {{ttd_2}} dengan pesan error penanda yang jelas. Got: ' . $resBlocked['stdout']
        );
        $checkBlocked = $this->db->prepare('SELECT id FROM documents WHERE title = ?');
        $checkBlocked->execute([$blockedTitle]);
        $this->assertSame(false, $checkBlocked->fetchColumn(), 'Dokumen tidak boleh tersimpan bila PDF kekurangan penanda.');

        // 3. store() menerima PDF lengkap dengan 2 penandatangan dan menyimpan slot tertukar ({{ttd_2}}, {{ttd_1}})
        $validTitle = 'Staff Valid 2 Signers ' . bin2hex(random_bytes(4));
        $resValid = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'valid2.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            register_shutdown_function(static function (): void {
                echo 'ERRORS=' . json_encode(\App\Helpers\Session::get('form_errors', [])) . PHP_EOL;
            });
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($validTitle, true),
            $typeId,
            var_export(json_encode($twoSignerRoute), true),
            var_export($pdfValidTwo, true),
            var_export($pdfValidTwo, true)
        ));

        $stmtDoc = $this->db->prepare('SELECT id, file_path FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
        $stmtDoc->execute([$validTitle]);
        $docRow = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $docRow !== false,
            'Staff store() harus menyimpan dokumen valid. Output: ' . $resValid['stdout'] . ' ' . $resValid['stderr']
        );
        $docId = (int) $docRow['id'];
        $this->cleanupDocIds[] = $docId;
        if (!empty($docRow['file_path'])) {
            $rel = ltrim((string) $docRow['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps = $this->db->prepare('
            SELECT step_order, approver_user_id, action_type, signature_marker
            FROM document_approval_steps
            WHERE document_id = ?
            ORDER BY step_order ASC
        ');
        $stmtSteps->execute([$docId]);
        $savedSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(2, count($savedSteps), 'Harus tersimpan 2 langkah penandatangan.');
        $this->assertSame('{{ttd_2}}', $savedSteps[0]['signature_marker'], 'Langkah 1 harus menyimpan signature_marker {{ttd_2}}.');
        $this->assertSame('{{ttd_1}}', $savedSteps[1]['signature_marker'], 'Langkah 2 harus menyimpan signature_marker {{ttd_1}}.');
    }

    public function testStaffSubmissionSupportsMultipleDosenStepsWithinParentJurusan(): void {
        $staffModel = new \App\Models\StaffSubmission();
        $staffUserId = 1002; // Staff TU Prodi TI (JTIK, jurusan_id=1)
        $ctx = $staffModel->staffContext($staffUserId);
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus tersedia.');

        $positions = $staffModel->positionsFor($ctx['jurusan_unit_ids']);
        $this->assertTrue(count($positions) >= 2, 'Minimal 2 dosen aktif di JTIK diperlukan.');

        $docTypes = $staffModel->documentTypes($ctx['doc_type_unit_ids']);
        $this->assertTrue($docTypes !== [], 'Harus ada jenis dokumen pejabat aktif.');
        $typeId = (int) $docTypes[0]['id'];
        $requiresLetterNo = (int) ($docTypes[0]['requires_letter_number'] ?? 1) === 1;

        // Ambil 1 dosen aktif dari jurusan LAIN untuk menguji penolakan lintas jurusan
        $otherLecturerId = (int) $this->db->query("
            SELECT l.id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1
              AND l.academic_unit_id NOT IN (" . implode(',', array_map('intval', $ctx['jurusan_unit_ids'])) . ")
              AND NOT EXISTS (
                  SELECT 1 FROM lecturer_affiliations la
                  WHERE la.lecturer_id = l.id
                    AND la.academic_unit_id IN (" . implode(',', array_map('intval', $ctx['jurusan_unit_ids'])) . ")
              )
            ORDER BY l.id ASC
            LIMIT 1
        ")->fetchColumn();
        $this->assertTrue($otherLecturerId > 0, 'Harus ada dosen aktif di jurusan lain untuk uji isolasi.');

        $pdfTwo = $this->createMinimalPdfWithText(
            ($requiresLetterNo ? '{{nomor_surat}} ' : '') . '{{ttd_1}} {{ttd_2}} {{qr_verifikasi}}'
        );

        // 1. Multi-langkah Dosen (2 langkah berlabel 'Dosen') dalam jurusan induk harus berhasil
        $multiDosenRoute = [
            ['position_id' => (int) $positions[0]['id'], 'action' => 'sign', 'role_label' => 'Dosen', 'signature_marker' => '{{ttd_1}}'],
            ['position_id' => (int) $positions[1]['id'], 'action' => 'sign', 'role_label' => 'Dosen', 'signature_marker' => '{{ttd_2}}'],
        ];
        $multiTitle = 'Staff Multi Dosen ' . bin2hex(random_bytes(4));
        $resOk = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'multi_dosen.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            register_shutdown_function(static function (): void {
                echo 'ERRORS=' . json_encode(\App\Helpers\Session::get('form_errors', [])) . PHP_EOL;
            });
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($multiTitle, true),
            $typeId,
            var_export(json_encode($multiDosenRoute), true),
            var_export($pdfTwo, true),
            var_export($pdfTwo, true)
        ));

        $stmtDoc = $this->db->prepare('SELECT id, file_path FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
        $stmtDoc->execute([$multiTitle]);
        $docRow = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $docRow !== false,
            'Ajukan Dokumen Staff TU dengan 2 langkah Dosen harus berhasil. Output: ' . $resOk['stdout'] . ' ' . $resOk['stderr']
        );
        $docId = (int) $docRow['id'];
        $this->cleanupDocIds[] = $docId;
        if (!empty($docRow['file_path'])) {
            $rel = ltrim((string) $docRow['file_path'], '/');
            $this->cleanupFiles[] = BASE_PATH . '/' . $rel;
            $this->cleanupFiles[] = BASE_PATH . '/public/' . $rel;
        }

        $stmtSteps = $this->db->prepare('
            SELECT step_order, approver_user_id, role_label, action_type, signature_marker
            FROM document_approval_steps
            WHERE document_id = ?
            ORDER BY step_order ASC
        ');
        $stmtSteps->execute([$docId]);
        $savedSteps = $stmtSteps->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame(2, count($savedSteps), 'Harus tersimpan 2 langkah Dosen.');
        $this->assertSame('Dosen', $savedSteps[0]['role_label'], 'Langkah 1 harus berlabel Dosen.');
        $this->assertSame('{{ttd_1}}', $savedSteps[0]['signature_marker'], 'Langkah 1 harus menyimpan {{ttd_1}}.');
        $this->assertSame('Dosen', $savedSteps[1]['role_label'], 'Langkah 2 harus berlabel Dosen.');
        $this->assertSame('{{ttd_2}}', $savedSteps[1]['signature_marker'], 'Langkah 2 harus menyimpan {{ttd_2}}.');

        // 2. Langkah Dosen lintas jurusan harus ditolak
        $crossRoute = [
            ['position_id' => $otherLecturerId, 'action' => 'sign', 'role_label' => 'Dosen', 'signature_marker' => '{{ttd_1}}'],
        ];
        $crossTitle = 'Staff Cross Jurusan Dosen ' . bin2hex(random_bytes(4));
        $pdfOne = $this->createMinimalPdfWithText(
            ($requiresLetterNo ? '{{nomor_surat}} ' : '') . '{{ttd_1}} {{qr_verifikasi}}'
        );
        $resCross = $this->runWithUploadMock(sprintf(<<<'PHP'
            \App\Helpers\Session::set('user_id', %d);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => %d, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            $token = \App\Helpers\SubmissionIdempotency::issue('staff');
            $_POST = [
                'submission_token' => $token,
                'title'            => %s,
                'subject_type'     => 'internal',
                'document_type_id' => '%d',
                'route_steps'      => %s,
                'declaration'      => '1',
            ];
            $_FILES = ['document' => [
                'name' => 'cross_dosen.pdf', 'type' => 'application/pdf',
                'tmp_name' => %s, 'error' => UPLOAD_ERR_OK, 'size' => filesize(%s),
            ]];
            $_SERVER['REQUEST_METHOD'] = 'POST';
            register_shutdown_function(static function (): void {
                echo 'ERRORS=' . json_encode(\App\Helpers\Session::get('form_errors', [])) . PHP_EOL;
            });
            (new \App\Controllers\Staff\SubmissionController())->store(new \Core\Request(), new \Core\Response());
PHP,
            $staffUserId,
            $staffUserId,
            var_export($crossTitle, true),
            $typeId,
            var_export(json_encode($crossRoute), true),
            var_export($pdfOne, true),
            var_export($pdfOne, true)
        ));
        $this->assertTrue(
            str_contains($resCross['stdout'], 'route_steps'),
            'Dosen lintas jurusan harus ditolak pada route_steps. Output: ' . $resCross['stdout']
        );
        $checkCross = $this->db->prepare('SELECT id FROM documents WHERE title = ?');
        $checkCross->execute([$crossTitle]);
        $this->assertSame(false, $checkCross->fetchColumn(), 'Dokumen dengan Dosen lintas jurusan tidak boleh tersimpan.');
    }

    public function testStaffSubmissionClientScriptUsesNumberedSignatureMarkersWithoutRoleMarkerDependency(): void {
        $jsPath = BASE_PATH . '/public/js/staff-submission.js';
        $js = (string) file_get_contents($jsPath);
        $this->assertTrue($js !== '', 'public/js/staff-submission.js harus terbaca.');
        $this->assertTrue(
            !str_contains($js, 'pos.marker'),
            'staff-submission.js tidak boleh lagi membaca atribut pos.marker berbasis nama jabatan.'
        );
        $this->assertTrue(
            str_contains($js, 'signature_marker') && str_contains($js, '{{ttd_'),
            'staff-submission.js harus menghitung dan mengirim signature_marker bernomor ({{ttd_N}}).'
        );
        $this->assertTrue(
            str_contains($js, "fd.append('route_steps'"),
            'staff-submission.js harus mengirim route_steps saat memvalidasi PDF ke /staff/submissions/validate-pdf.'
        );

        $viewPath = BASE_PATH . '/app/Views/staff/submissions/create.php';
        $view = (string) file_get_contents($viewPath);
        $this->assertTrue(
            str_contains($view, 'signature_marker'),
            'app/Views/staff/submissions/create.php harus menyertakan signature_marker pada hidden input route_steps.'
        );
    }
}
