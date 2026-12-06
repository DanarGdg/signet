<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Pengujian Ticket 04:
 * Penegakan Integritas Berkas Fisik dan Penghapusan Fallback Berkas Dummy.
 */
class PhysicalFileIntegrityAndDeMockTest {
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
            'testTemplateStoreRejectsEmptyUploadWithoutCreatingDummyFile',
            'testTemplateUploadVersionRejectsEmptyUploadWithoutCreatingDummyFile',
            'testPermintaanDosenSendRejectsEmptyUploadWithoutCreatingDummyFile',
            'testDocumentQueuePreviewReturns404WithoutMockHtmlWhenFileMissing',
            'testDocumentQueueDownloadReturns404WithoutSampleFallbackWhenFileMissing',
            'testTemplateDownloadsReturn404WithoutDummyTextWhenFileMissing',
            'testMintaSuratAndMyDocumentAndDosenPreviewReturn404WhenFileMissing',
            'testTandaTanganMandiriRejectsMissingSourcePdfWithoutSampleFallback',
            'testArchiveModelDoesNotFallbackToSampleTemplateFileSize',
            'testValidExplicitSeederPathResolvesAndStreamsFile',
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

    /**
     * Menjalankan skrip PHP terisolasi agar exit() / header() pada controller tidak menghentikan test runner.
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
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_isolated_' . uniqid() . '.php';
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

    public function testTemplateStoreRejectsEmptyUploadWithoutCreatingDummyFile(): void {
        $uniqueName = 'Uji Tolak Kosong ' . uniqid();
        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $uniqueName));
        $slug = trim($slug, '-');
        $expectedDummyPath = BASE_PATH . '/public/storage/templates/template-' . $slug . '-v1.0.docx';
        @unlink($expectedDummyPath);

        $res = $this->runIsolatedPhp(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => '{$uniqueName}', 'notes' => 'Catatan uji'];
\$_FILES = [];
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2]);

\$controller = new \App\Controllers\Staff\TemplateController();
\$controller->upload(new \Core\Request(), new \Core\Response());
PHP);

        $stmt = $this->db->prepare('SELECT id FROM document_templates WHERE name = :name');
        $stmt->execute(['name' => $uniqueName]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => (int) $row['id']]);
            @unlink($expectedDummyPath);
            throw new RuntimeException('TemplateController::store tetap membuat record DB saat template_file kosong.');
        }

        if (file_exists($expectedDummyPath)) {
            @unlink($expectedDummyPath);
            throw new RuntimeException('TemplateController::store masih menulis berkas dummy ke disk saat template_file kosong.');
        }

        // Pastikan tidak ada error fatal
        if (str_contains($res['stderr'], 'Fatal error')) {
            throw new RuntimeException('Terjadi fatal error: ' . $res['stderr']);
        }
    }

    public function testTemplateUploadVersionRejectsEmptyUploadWithoutCreatingDummyFile(): void {
        $stmtTpl1 = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, 'Template Versi Uji Kosong', 'Deskripsi uji', 'storage/templates/uji-kosong.docx', 1, 2, NOW())
            RETURNING id
        ");
        $stmtTpl1->execute();
        $tplId = (int) $stmtTpl1->fetchColumn();
        $uniqueNotes = 'Catatan versi uji ' . uniqid();

        try {
            $beforeCount = (int) $this->db->query("SELECT COUNT(*) FROM document_template_versions WHERE template_id = {$tplId}")->fetchColumn();

            $this->runIsolatedPhp(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => '{$uniqueNotes}', 'version_string' => 'v99.9'];
\$_FILES = [];
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2]);

\$controller = new \App\Controllers\Staff\TemplateController();
\$controller->uploadVersion(new \Core\Request(), new \Core\Response(), '{$tplId}');
PHP);

            $afterCount = (int) $this->db->query("SELECT COUNT(*) FROM document_template_versions WHERE template_id = {$tplId}")->fetchColumn();
            if ($afterCount > $beforeCount) {
                throw new RuntimeException('TemplateController::uploadVersion tetap menyimpan versi baru saat template_file kosong.');
            }
        } finally {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
        }
    }

    public function testPermintaanDosenSendRejectsEmptyUploadWithoutCreatingDummyFile(): void {
        $code = 'PMT-TEST-EMPTY-' . uniqid();
        $stmtTicket1 = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, created_at)
            VALUES (:code, 'Uji Kirim Tanpa Berkas', 1, 7, 'Keperluan Pengujian', 'baru', NOW())
            RETURNING id
        ");
        $stmtTicket1->execute(['code' => $code]);
        $ticketId = (int) $stmtTicket1->fetchColumn();
        $expectedDummy = BASE_PATH . '/public/uploads/permintaan_dosen/selesai/Uji_Kirim_Tanpa_Berkas_Final.pdf';
        @unlink($expectedDummy);

        try {
            $this->runIsolatedPhp(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['note' => 'Catatan uji'];
\$_FILES = [];
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2]);

\$controller = new \App\Controllers\Staff\PermintaanDosenController();
\$controller->send(new \Core\Request(), new \Core\Response(), '{$ticketId}');
PHP);

            $stmt = $this->db->prepare('SELECT status, sent_file_path FROM permintaan_dosen WHERE id = :id');
            $stmt->execute(['id' => $ticketId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (($row['status'] ?? '') === 'selesai') {
                throw new RuntimeException('PermintaanDosenController::send mengubah status menjadi selesai tanpa berkas fisik.');
            }
            if (file_exists($expectedDummy)) {
                @unlink($expectedDummy);
                throw new RuntimeException('PermintaanDosenController::send masih menulis berkas PDF dummy ke disk.');
            }
        } finally {
            $this->db->prepare('DELETE FROM notifications WHERE message LIKE :p')->execute(['p' => "%{$code}%"]);
            $this->db->prepare('DELETE FROM audit_logs WHERE description LIKE :p')->execute(['p' => "%{$code}%"]);
            $this->db->prepare('DELETE FROM permintaan_dosen WHERE id = :id')->execute(['id' => $ticketId]);
        }
    }

    public function testDocumentQueuePreviewReturns404WithoutMockHtmlWhenFileMissing(): void {
        $code = 'TEST-MISSING-PREV-' . uniqid();
        $stmtDoc1 = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Hilang Preview', 1, 2, 'dosen', 3, 2, 'pejabat', 'in_verification', 1, 'storage/uploads/tidak-ada-sama-sekali.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmtDoc1->execute(['code' => $code]);
        $docId = (int) $stmtDoc1->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2, 'academic_unit_type' => 'prodi']);

\$controller = new \App\Controllers\Staff\DocumentQueueController();
ob_start();
\$controller->preview(new \Core\Request(), new \Core\Response(), '{$docId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n";
echo \$out;
PHP);
            if (str_contains($res['stdout'], 'a4-sheet') || str_contains($res['stdout'], 'POLITEKNIK NEGERI JAKARTA')) {
                throw new RuntimeException('DocumentQueueController::preview masih merender pratinjau HTML mock fallback-preview.php.');
            }
            if (!str_contains($res['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('DocumentQueueController::preview tidak mengembalikan HTTP 404 saat berkas hilang. Output: ' . $res['stdout']);
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testDocumentQueueDownloadReturns404WithoutSampleFallbackWhenFileMissing(): void {
        $code = 'TEST-MISSING-DL-' . uniqid();
        $stmtDoc2 = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Hilang Download', 1, 2, 'dosen', 3, 2, 'pejabat', 'in_verification', 1, 'storage/uploads/tidak-ada-sama-sekali.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmtDoc2->execute(['code' => $code]);
        $docId = (int) $stmtDoc2->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2, 'academic_unit_type' => 'prodi']);

\$controller = new \App\Controllers\Staff\DocumentQueueController();
ob_start();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$docId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n";
echo substr(\$out, 0, 200);
PHP);
            if (str_contains($res['stdout'], '%PDF-')) {
                throw new RuntimeException('DocumentQueueController::download masih menyubstitusi sample_template.pdf saat berkas hilang.');
            }
            if (!str_contains($res['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('DocumentQueueController::download tidak mengembalikan HTTP 404 saat berkas hilang. Output: ' . $res['stdout']);
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testTemplateDownloadsReturn404WithoutDummyTextWhenFileMissing(): void {
        $stmtTpl2 = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, 'Template Hilang Uji', 'Deskripsi uji', 'storage/templates/tidak-ada-sama-sekali.docx', 1, 2, NOW())
            RETURNING id
        ");
        $stmtTpl2->execute();
        $tplId = (int) $stmtTpl2->fetchColumn();

        $stmtVer2 = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_number, version_string, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at)
            VALUES (:tid, 1, 'v1.0', 'storage/templates/tidak-ada-sama-sekali.docx', 'tidak-ada.docx', 10, 'Catatan uji', 1, 2, NOW())
            RETURNING id
        ");
        $stmtVer2->execute(['tid' => $tplId]);
        $verId = (int) $stmtVer2->fetchColumn();

        try {
            // Staff TemplateController::download
            $res1 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$controller = new \App\Controllers\Staff\TemplateController();
ob_start();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$tplId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP);
            if (str_contains($res1['stdout'], 'SIGNET TEMPLATE FILE CONTENT')) {
                throw new RuntimeException('Staff\\TemplateController::download masih mengeluarkan teks dummy.');
            }
            if (!str_contains($res1['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Staff\\TemplateController::download tidak mengembalikan HTTP 404 saat berkas hilang.');
            }

            // Staff TemplateController::downloadVersion
            $res2 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$controller = new \App\Controllers\Staff\TemplateController();
ob_start();
\$controller->downloadVersion(new \Core\Request(), new \Core\Response(), '{$tplId}', '{$verId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP);
            if (str_contains($res2['stdout'], 'SIGNET TEMPLATE VERSION DOWNLOAD')) {
                throw new RuntimeException('Staff\\TemplateController::downloadVersion masih mengeluarkan teks dummy.');
            }
            if (!str_contains($res2['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Staff\\TemplateController::downloadVersion tidak mengembalikan HTTP 404 saat berkas hilang.');
            }

            // Mahasiswa TemplateController::download
            $res3 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 1);
\App\Helpers\Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);
\$controller = new \App\Controllers\Mahasiswa\TemplateController();
ob_start();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$tplId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP);
            if (str_contains($res3['stdout'], '%PDF-') || str_contains($res3['stdout'], 'TEMPLATE RESMI ELEKTRONIK')) {
                throw new RuntimeException('Mahasiswa\\TemplateController::download masih memakai fallback sample_template.pdf atau teks .txt.');
            }
            if (!str_contains($res3['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Mahasiswa\\TemplateController::download tidak mengembalikan HTTP 404 saat berkas hilang.');
            }
        } finally {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
        }
    }

    public function testMintaSuratAndMyDocumentAndDosenPreviewReturn404WhenFileMissing(): void {
        // 1. MintaSuratController::download
        $code = 'PMT-MISS-' . uniqid();
        $stmtTicket2 = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, sent_file_path, sent_file_name, created_at)
            VALUES (:code, 'Tiket Hilang File', 1, 7, 'Uji', 'selesai', 'uploads/permintaan_dosen/selesai/tidak-ada.pdf', 'tidak-ada.pdf', NOW())
            RETURNING id
        ");
        $stmtTicket2->execute(['code' => $code]);
        $ticketId = (int) $stmtTicket2->fetchColumn();

        // 2. MyDocumentController::download (mahasiswa user_id=4) & Dosen ActionController::preview (dosen user_id=3)
        $docCode = 'DOC-MISS-' . uniqid();
        $stmtDoc3 = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Hilang Mhs', 1, 4, 'mahasiswa', 4, 2, 'pejabat', 'in_verification', 1, 'storage/uploads/tidak-ada-mhs.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmtDoc3->execute(['code' => $docCode]);
        $docId = (int) $stmtDoc3->fetchColumn();

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status)
            VALUES (:did, 1, 3, 'verifikator', 'Verifikator', 'verify', 'pending')
        ")->execute(['did' => $docId]);

        try {
            $res1 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 7);
\App\Helpers\Session::set('role', 'dosen');
\$controller = new \App\Controllers\Dosen\MintaSuratController();
ob_start();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$ticketId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . substr(\$out, 0, 150);
PHP);
            if (str_contains($res1['stdout'], '%PDF-')) {
                throw new RuntimeException('Dosen\\MintaSuratController::download masih memakai fallback sample_template.pdf.');
            }
            if (!str_contains($res1['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Dosen\\MintaSuratController::download tidak mengembalikan HTTP 404 saat berkas hilang.');
            }

            $res2 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 4);
\App\Helpers\Session::set('role', 'mahasiswa');
\$controller = new \App\Controllers\Mahasiswa\MyDocumentController();
ob_start();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$docId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . substr(\$out, 0, 150);
PHP);
            if (str_contains($res2['stdout'], '%PDF-')) {
                throw new RuntimeException('Mahasiswa\\MyDocumentController::download masih memakai fallback sample_template.pdf.');
            }
            if (!str_contains($res2['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Mahasiswa\\MyDocumentController::download tidak mengembalikan HTTP 404 saat berkas hilang.');
            }

            $res3 = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 3);
\App\Helpers\Session::set('role', 'dosen');
\$controller = new \App\Controllers\Dosen\ActionController();
ob_start();
\$controller->detailPdf(new \Core\Request(), new \Core\Response(), 'acc', '{$docId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . substr(\$out, 0, 150);
PHP);
            if (str_contains($res3['stdout'], '%PDF-')) {
                throw new RuntimeException('Dosen\\ActionController::preview masih memakai fallback sample_template.pdf.');
            }
            if (!str_contains($res3['stdout'], 'HTTP_CODE=404')) {
                throw new RuntimeException('Dosen\\ActionController::preview tidak mengembalikan HTTP 404 saat berkas hilang. Output: ' . $res3['stdout'] . ' Err: ' . $res3['stderr']);
            }
        } finally {
            $this->db->prepare('DELETE FROM document_approval_steps WHERE document_id = :did')->execute(['did' => $docId]);
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
            $this->db->prepare('DELETE FROM permintaan_dosen WHERE id = :id')->execute(['id' => $ticketId]);
        }
    }

    public function testTandaTanganMandiriRejectsMissingSourcePdfWithoutSampleFallback(): void {
        // Pastikan proses tanda tangan mandiri (Dosen & Mahasiswa) menolak dengan 404 JSON jika draft tidak punya berkas fisik
        $resMhs = $this->runIsolatedPhp(<<<'PHP'
\App\Helpers\Session::set('user_id', 4);
\App\Helpers\Session::set('role', 'mahasiswa');
\App\Helpers\Session::set('self_sign_draft', ['file_url' => '/storage/uploads/tidak-ada-self-sign.pdf']);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['pin' => '123456'];
$controller = new \App\Controllers\Mahasiswa\SelfSignController();
$controller->signDocument(new \Core\Request(), new \Core\Response());
PHP);
        if (!str_contains($resMhs['stdout'], 'Berkas PDF sumber tidak ditemukan') && !str_contains($resMhs['stdout'], 'PIN')) {
            throw new RuntimeException('Mahasiswa\\SelfSignController::signDocument tidak mengembalikan pesan penolakan yang diharapkan. Output: ' . $resMhs['stdout']);
        }

        $mhsSource = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SelfSignController.php') ?: '';
        $dsnSource = file_get_contents(BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php') ?: '';
        if (str_contains($mhsSource, 'sample_template.pdf') || str_contains($dsnSource, 'sample_template.pdf')) {
            throw new RuntimeException('SelfSignController masih memiliki fallback ke sample_template.pdf.');
        }
    }

    public function testArchiveModelDoesNotFallbackToSampleTemplateFileSize(): void {
        $archiveSource = file_get_contents(BASE_PATH . '/app/Models/Archive.php') ?: '';
        if (str_contains($archiveSource, 'sample_template.pdf')) {
            throw new RuntimeException('Archive model masih memiliki fallback ke sample_template.pdf.');
        }
    }

    public function testValidExplicitSeederPathResolvesAndStreamsFile(): void {
        $code = 'TEST-VALID-SEED-' . uniqid();
        $stmtDoc4 = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Seeder Sah', 1, 2, 'dosen', 3, 2, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmtDoc4->execute(['code' => $code]);
        $docId = (int) $stmtDoc4->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2, 'academic_unit_type' => 'prodi']);

\$controller = new \App\Controllers\Staff\DocumentQueueController();
\$controller->preview(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($res['stdout'], '%PDF-')) {
                throw new RuntimeException('DocumentQueueController::preview gagal melayani path seeder sah storage/templates/template_pengantar_magang_prodi_TI.pdf.');
            }

            $resDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2, 'academic_unit_type' => 'prodi']);

\$controller = new \App\Controllers\Staff\DocumentQueueController();
\$controller->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($resDl['stdout'], '%PDF-')) {
                throw new RuntimeException('DocumentQueueController::download gagal melayani path seeder sah storage/templates/template_pengantar_magang_prodi_TI.pdf.');
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }
}
