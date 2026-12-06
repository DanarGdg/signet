<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Pengujian Ticket 09:
 * Penegakan Role Guard Staff TU, Penghapusan Fallback ID Statis,
 * Otorisasi Unduhan Lintas Peran, dan Penyelarasan Smoke Test.
 */
class Ticket09AuthorizationAndScopeTest {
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
            'testStaffControllersRejectUnauthenticatedAndNonStaffAjaxWith401And403',
            'testStaffTemplateControllerHasNoStaticUserOrUnitFallbackIds',
            'testStaffTemplateCatalogScopesByLoggedInStaffAcademicUnit',
            'testDocumentQueueDownloadAndPreviewDenyUnrelatedMahasiswaAndDosen',
            'testDocumentQueueDownloadAllowsOwnerMahasiswaAndAssignedDosen',
            'testMintaSuratDownloadHasNoDeadRoleGuardAndEnforcesOwnership',
            'testSmokeTestResolvesFinishedMintaSuratTicketInsteadOfId1',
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
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_t09_' . uniqid() . '.php';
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

    public function testStaffControllersRejectUnauthenticatedAndNonStaffAjaxWith401And403(): void {
        $cases = [
            ['\\App\\Controllers\\Staff\\TemplateController', 'index'],
            ['\\App\\Controllers\\Staff\\ArchiveController', 'index'],
            ['\\App\\Controllers\\Staff\\PengajuanSayaController', 'inProgress'],
        ];

        foreach ($cases as [$cls, $method]) {
            // 1. Unauthenticated AJAX -> 401 JSON
            $res401 = $this->runIsolatedPhp(<<<PHP
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$c = new {$cls}();
\$c->{$method}(new \\Core\\Request(), new \\Core\\Response());
PHP);
            if (!str_contains($res401['stdout'], 'Sesi Anda telah berakhir')) {
                throw new RuntimeException("{$cls}::{$method} tidak menolak permintaan tanpa sesi dengan 401. Output: " . $res401['stdout']);
            }

            // 2. Mahasiswa AJAX -> 403 JSON
            $res403 = $this->runIsolatedPhp(<<<PHP
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\\App\\Helpers\\Session::set('user_id', 4);
\\App\\Helpers\\Session::set('role', 'mahasiswa');
\$c = new {$cls}();
\$c->{$method}(new \\Core\\Request(), new \\Core\\Response());
PHP);
            if (!str_contains($res403['stdout'], 'Akses ditolak untuk peran Anda')) {
                throw new RuntimeException("{$cls}::{$method} tidak menolak peran mahasiswa dengan 403. Output: " . $res403['stdout']);
            }
        }
    }

    public function testStaffTemplateControllerHasNoStaticUserOrUnitFallbackIds(): void {
        $src = file_get_contents(BASE_PATH . '/app/Controllers/Staff/TemplateController.php') ?: '';
        if (str_contains($src, "?? 1") || str_contains($src, ": 2;") || str_contains($src, "auth_user()")) {
            throw new RuntimeException('Staff\\TemplateController masih menggunakan auth_user() atau fallback ID statis (?? 1 / : 2).');
        }
    }

    public function testStaffTemplateCatalogScopesByLoggedInStaffAcademicUnit(): void {
        // Buat 2 template sementara di unit berbeda: unit 2 (Prodi TI) dan unit 101 (unit lain)
        $nameUnit2 = 'Tpl Scope Unit 2 ' . uniqid();
        $nameUnit101 = 'Tpl Scope Unit 101 ' . uniqid();

        $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 2, :n1, 'Desc', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 1, 2, NOW()),
                   (1, 101, :n2, 'Desc', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 1, 2, NOW())
        ")->execute(['n1' => $nameUnit2, 'n2' => $nameUnit101]);

        try {
            $res = $this->runIsolatedPhp(<<<'PHP'
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2]);
$_GET['search'] = 'Tpl Scope Unit';
$c = new \App\Controllers\Staff\TemplateController();
ob_start();
$c->index(new \Core\Request(), new \Core\Response());
echo ob_get_clean();
PHP);
            if (!str_contains($res['stdout'], $nameUnit2)) {
                throw new RuntimeException('TemplateController::index tidak menampilkan template milik unit staff login.');
            }
            if (str_contains($res['stdout'], $nameUnit101)) {
                throw new RuntimeException('TemplateController::index masih membocorkan template unit akademik lain (unitId diabaikan).');
            }
        } finally {
            $this->db->prepare('DELETE FROM document_templates WHERE name IN (:n1, :n2)')
                ->execute(['n1' => $nameUnit2, 'n2' => $nameUnit101]);
        }
    }

    public function testDocumentQueueDownloadAndPreviewDenyUnrelatedMahasiswaAndDosen(): void {
        // Dokumen milik mahasiswa user_id = 4, dengan step approval hanya untuk dosen user_id = 3
        $code = 'TEST-AUTHZ-' . uniqid();
        $docStmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Rahasia Mhs 4', 1, 4, 'mahasiswa', 4, 2, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $docStmt->execute(['code' => $code]);
        $docId = (int) $docStmt->fetchColumn();

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status)
            VALUES (:did, 1, 3, 'verifikator', 'Verifikator', 'verify', 'pending')
        ")->execute(['did' => $docId]);

        try {
            // 1. Mahasiswa lain (user_id = 5) ditolak pada preview & download
            $resMhsPrev = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 5);
\App\Helpers\Session::set('role', 'mahasiswa');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->preview(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (str_starts_with($resMhsPrev['stdout'], '%PDF-')) {
                throw new RuntimeException('Mahasiswa lain (bukan pemilik) dapat mempratinjau dokumen mahasiswa lain.');
            }

            $resMhsDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 5);
\App\Helpers\Session::set('role', 'mahasiswa');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (str_starts_with($resMhsDl['stdout'], '%PDF-')) {
                throw new RuntimeException('Mahasiswa lain (bukan pemilik) dapat mengunduh dokumen mahasiswa lain.');
            }

            // 2. Dosen lain yang tidak ditugaskan di approval steps (user_id = 7) ditolak
            $resDsnDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 7);
\App\Helpers\Session::set('role', 'dosen');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (str_starts_with($resDsnDl['stdout'], '%PDF-')) {
                throw new RuntimeException('Dosen yang tidak terlibat pada dokumen dapat mengunduh dokumen.');
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->prepare('DELETE FROM document_approval_steps WHERE document_id = :did')->execute(['did' => $docId]);
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }

    public function testDocumentQueueDownloadAllowsOwnerMahasiswaAndAssignedDosen(): void {
        $code = 'TEST-AUTHZ-OK-' . uniqid();
        $docStmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Sah Mhs 4', 1, 4, 'mahasiswa', 4, 2, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $docStmt->execute(['code' => $code]);
        $docId = (int) $docStmt->fetchColumn();

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status)
            VALUES (:did, 1, 3, 'verifikator', 'Verifikator', 'verify', 'pending')
        ")->execute(['did' => $docId]);

        try {
            $resOwner = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 4);
\App\Helpers\Session::set('role', 'mahasiswa');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($resOwner['stdout'], '%PDF-')) {
                throw new RuntimeException('Mahasiswa pemilik dokumen gagal mengunduh dokumennya sendiri.');
            }

            $resApprover = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 3);
\App\Helpers\Session::set('role', 'dosen');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($resApprover['stdout'], '%PDF-')) {
                throw new RuntimeException('Dosen penanggung jawab approval step gagal mengunduh dokumen.');
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->prepare('DELETE FROM document_approval_steps WHERE document_id = :did')->execute(['did' => $docId]);
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }

    public function testMintaSuratDownloadHasNoDeadRoleGuardAndEnforcesOwnership(): void {
        $src = file_get_contents(BASE_PATH . '/app/Controllers/Dosen/MintaSuratController.php') ?: '';
        if (str_contains($src, "\$userRole !== 'dosen'")) {
            throw new RuntimeException('Penjaga peran mati ($userRole !== \'dosen\') masih ada di MintaSuratController::download.');
        }

        // Tiket milik user_id = 7, diakses oleh dosen lain user_id = 3 -> ditolak (tidak stream %PDF-)
        $code = 'PMT-OWN-' . uniqid();
        $ticketStmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, sent_file_path, sent_file_name, created_at)
            VALUES (:code, 'Tiket Dosen 7', 1, 7, 'Uji', 'selesai', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'sample.pdf', NOW())
            RETURNING id
        ");
        $ticketStmt->execute(['code' => $code]);
        $ticketId = (int) $ticketStmt->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 3);
\App\Helpers\Session::set('role', 'dosen');
\$c = new \App\Controllers\Dosen\MintaSuratController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$ticketId}');
PHP);
            if (str_starts_with($res['stdout'], '%PDF-')) {
                throw new RuntimeException('Dosen lain dapat mengunduh tiket permintaan milik dosen lain.');
            }
        } finally {
            $this->db->prepare('DELETE FROM permintaan_dosen WHERE id = :id')->execute(['id' => $ticketId]);
        }
    }

    public function testSmokeTestResolvesFinishedMintaSuratTicketInsteadOfId1(): void {
        $src = file_get_contents(BASE_PATH . '/bin/smoke-test.php') ?: '';
        if (!str_contains($src, '/dosen/minta-surat/{id}/download')) {
            throw new RuntimeException('bin/smoke-test.php belum memiliki resolusi dinamis untuk rute /dosen/minta-surat/{id}/download.');
        }
    }
}
