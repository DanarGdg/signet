<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Pengujian Ticket 15:
 * Akses Master Admin pada preview/download, lingkup unit endpoint versi/unduhan templat Staff TU,
 * respons HTTP 403 merender errors.403 (bukan 404), dan penghapusan fallback 'Teknik Informatika' di apiDetail.
 */
class Ticket15MasterAdminTemplateScopeAndApiDetailTest {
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
            'testMasterAdminCanPreviewAndDownloadCrossUnitDocument',
            'testForbiddenDownloadReturns403ViewInsteadOf404View',
            'testStaffTemplateVersionAndDownloadEndpointsDenyCrossUnitTemplate',
            'testApiDetailDoesNotReturnHardcodedTeknikInformatikaWhenUnitMissing',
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
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_t15_' . uniqid() . '.php';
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

    public function testMasterAdminCanPreviewAndDownloadCrossUnitDocument(): void {
        $adminId = (int) ($this->db->query("SELECT id FROM users WHERE role = 'master_admin' AND is_active = 1 LIMIT 1")->fetchColumn() ?: 0);
        if ($adminId <= 0) {
            throw new RuntimeException('Akun master_admin aktif tidak ditemukan di database.');
        }

        $code = 'TEST-ADMIN-' . uniqid();
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Lintas Unit Admin', 1, 4, 'mahasiswa', 4, 101, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute(['code' => $code]);
        $docId = (int) $stmt->fetchColumn();

        try {
            $resPrev = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', {$adminId});
\App\Helpers\Session::set('role', 'master_admin');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->preview(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($resPrev['stdout'], '%PDF-')) {
                throw new RuntimeException('Master Admin ditolak saat preview dokumen lintas unit. Output: ' . substr($resPrev['stdout'], 0, 120));
            }

            $resDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', {$adminId});
\App\Helpers\Session::set('role', 'master_admin');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            if (!str_starts_with($resDl['stdout'], '%PDF-')) {
                throw new RuntimeException('Master Admin ditolak saat download dokumen lintas unit. Output: ' . substr($resDl['stdout'], 0, 120));
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testForbiddenDownloadReturns403ViewInsteadOf404View(): void {
        $code = 'TEST-403-VIEW-' . uniqid();
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Uji 403', 1, 4, 'mahasiswa', 4, 2, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute(['code' => $code]);
        $docId = (int) $stmt->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 5);
\App\Helpers\Session::set('role', 'mahasiswa');
\$c = new \App\Controllers\Staff\DocumentQueueController();
ob_start();
\$c->download(new \Core\Request(), new \Core\Response(), '{$docId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP);
            if (!str_contains($res['stdout'], 'HTTP_CODE=403')) {
                throw new RuntimeException('DocumentQueueController::download tidak mengembalikan HTTP 403.');
            }
            if (str_contains($res['stdout'], 'Halaman Tidak Ditemukan')) {
                throw new RuntimeException('DocumentQueueController::download masih merender view errors.404 pada respons 403.');
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }

    public function testStaffTemplateVersionAndDownloadEndpointsDenyCrossUnitTemplate(): void {
        // Template milik unit 101, diakses oleh Staff TU unit 2
        $stmtTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (1, 101, 'Template Unit Asing 101', 'Deskripsi', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 1, 2, NOW())
            RETURNING id
        ");
        $stmtTpl->execute();
        $tplId = (int) $stmtTpl->fetchColumn();

        $stmtVer = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_number, version_string, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at)
            VALUES (:tid, 1, 'v1.0', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'sample.pdf', 10, 'Initial', 1, 2, NOW())
            RETURNING id
        ");
        $stmtVer->execute(['tid' => $tplId]);
        $verId = (int) $stmtVer->fetchColumn();

        try {
            // 1. download()
            $resDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$c = new \App\Controllers\Staff\TemplateController();
ob_start();
\$c->download(new \Core\Request(), new \Core\Response(), '{$tplId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . substr(\$out, 0, 100);
PHP);
            if (str_contains($resDl['stdout'], '%PDF-') || !str_contains($resDl['stdout'], 'HTTP_CODE=403')) {
                throw new RuntimeException('TemplateController::download tidak menolak akses template lintas unit dengan 403.');
            }

            // 2. downloadVersion()
            $resVerDl = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$c = new \App\Controllers\Staff\TemplateController();
ob_start();
\$c->downloadVersion(new \Core\Request(), new \Core\Response(), '{$tplId}', '{$verId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . substr(\$out, 0, 100);
PHP);
            if (str_contains($resVerDl['stdout'], '%PDF-') || !str_contains($resVerDl['stdout'], 'HTTP_CODE=403')) {
                throw new RuntimeException('TemplateController::downloadVersion tidak menolak akses versi template lintas unit dengan 403.');
            }

            // 3. versions()
            $resVersions = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$c = new \App\Controllers\Staff\TemplateController();
ob_start();
\$c->versions(new \Core\Request(), new \Core\Response(), '{$tplId}');
\$out = ob_get_clean();
echo "HTTP_CODE=" . http_response_code() . "\n" . \$out;
PHP);
            if (str_contains($resVersions['stdout'], 'Template Unit Asing 101')) {
                throw new RuntimeException('TemplateController::versions masih menampilkan detail template lintas unit.');
            }

            // 4. uploadVersion() lintas unit ditolak
            $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Uji lintas unit', 'version_string' => 'v2.0'];
\$c = new \App\Controllers\Staff\TemplateController();
\$c->uploadVersion(new \Core\Request(), new \Core\Response(), '{$tplId}');
PHP);
            $verCount = (int) $this->db->query("SELECT COUNT(*) FROM document_template_versions WHERE template_id = {$tplId}")->fetchColumn();
            if ($verCount !== 1) {
                throw new RuntimeException('TemplateController::uploadVersion mengizinkan mutasi versi template lintas unit.');
            }

            // 5. activateVersion() lintas unit ditolak
            $stmtVer2 = $this->db->prepare("
                INSERT INTO document_template_versions (template_id, version_number, version_string, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at)
                VALUES (:tid, 2, 'v2.0', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'sample2.pdf', 10, 'Inactive', 0, 2, NOW())
                RETURNING id
            ");
            $stmtVer2->execute(['tid' => $tplId]);
            $ver2Id = (int) $stmtVer2->fetchColumn();

            $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$c = new \App\Controllers\Staff\TemplateController();
\$c->activateVersion(new \Core\Request(), new \Core\Response(), '{$tplId}', '{$ver2Id}');
PHP);
            $isActive2 = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$ver2Id}")->fetchColumn();
            if ($isActive2 !== 0) {
                throw new RuntimeException('TemplateController::activateVersion mengizinkan aktivasi versi template lintas unit.');
            }
        } finally {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
        }
    }

    public function testApiDetailDoesNotReturnHardcodedTeknikInformatikaWhenUnitMissing(): void {
        // Dokumen mahasiswa tanpa applicant_user_id dan tanpa applicant_academic_unit_id -> submitter unit tidak ada
        $code = 'TEST-APIDETAIL-' . uniqid();
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
            VALUES (:code, 'Dokumen Tanpa Unit', 1, 2, 'mahasiswa', NULL, NULL, 'pejabat', 'in_verification', 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute(['code' => $code]);
        $docId = (int) $stmt->fetchColumn();

        try {
            $res = $this->runIsolatedPhp(<<<PHP
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\$c = new \App\Controllers\Staff\DocumentQueueController();
\$c->apiDetail(new \Core\Request(), new \Core\Response(), '{$docId}');
PHP);
            $json = json_decode($res['stdout'], true);
            if (!is_array($json) || !($json['success'] ?? false)) {
                throw new RuntimeException('apiDetail gagal mengembalikan JSON valid. Output: ' . $res['stdout']);
            }
            $unitName = $json['data']['academic_unit']['name'] ?? null;
            if ($unitName === 'Teknik Informatika') {
                throw new RuntimeException("apiDetail masih mengembalikan fallback hardcoded 'Teknik Informatika' saat unit kosong.");
            }
        } finally {
            $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
        }
    }
}
