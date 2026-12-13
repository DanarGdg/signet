<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian keamanan & privasi Issue 05:
 * - Spesimen TTD (PNG/JPG only, ekstensi dari MIME, validasi kanvas, audit hapus, sesi tanpa hash sandi)
 * - Guard /settings/* (role:mahasiswa) & tautan topbar Dosen
 * - Pencabutan sesi instan akun nonaktif, same-origin redirect CSRF/ukuran, IP REMOTE_ADDR, registrasi atomik
 * - Privasi Tanda Tangan Mandiri (ADR-0015) di luar webroot, streaming pemilik, anti-IDOR, validasi PDF 10 MB/MIME
 * - Guard otorisasi endpoint pratinjau/unduh dokumen bersama (/documents/preview/{id}, /documents/download/{id})
 */
class Issue05SecurityAndAdr0015Test {
    private PDO $db;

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
            'testSignatureUploadRejectsWebpAndDerivesExtensionFromMime',
            'testSignatureCanvasValidatesImageDataAndSizeLimit',
            'testSignatureDeleteLogsAuditAndSavePinNeverStoresPasswordHashInSession',
            'testSettingsRoutesRequireMahasiswaRoleAndDosenTopbarLinksCorrectly',
            'testAuthMiddlewareRevokesSessionForInactiveUser',
            'testCsrfMiddlewareBlocksCrossOriginRefererRedirect',
            'testIpRecordingPrioritizesRemoteAddrOverForwardedFor',
            'testStudentRegistrationIsAtomicCaseInsensitiveFlashOnceAndStripsPasswords',
            'testTandaTanganMandiriStoresFilesOutsidePublicWebrootAndValidatesPdf10MbMimeHeader',
            'testTandaTanganMandiriRejectsCornerFallbackAndPreventsIdorAndDirectStepAccess',
            'testTandaTanganMandiriSetsAuditFlagWhenNestedAndUpdatesMobileAndVerifyLinks',
            'testSharedPreviewDownloadDeniesStaffAndAdminForTandaTanganMandiriAndStaffForPengajuanLangsungKeDosen',
            'testSharedPreviewDownloadAllowsDosenWhoForwardedDocumentToStaffTu',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testSignatureUploadRejectsWebpAndDerivesExtensionFromMime(): void {
        // 1. Cek UI & JS tidak lagi menerima .webp
        $mhsView = (string) file_get_contents(BASE_PATH . '/app/Views/mahasiswa/settings/signature.php');
        $dsnView = (string) file_get_contents(BASE_PATH . '/app/Views/dosen/pengaturan/tanda-tangan.php');
        $sharedSigView = (string) file_get_contents(BASE_PATH . '/app/Views/components/signing-credential-signature.php');
        $jsFile  = (string) file_get_contents(BASE_PATH . '/public/js/pengaturan.js');

        $this->assertTrue(stripos($mhsView, 'webp') === false, 'View pengaturan TTD Mahasiswa tidak boleh mencantumkan WEBP.');
        $this->assertTrue(stripos($dsnView, 'webp') === false, 'View pengaturan TTD Dosen tidak boleh mencantumkan WEBP.');
        $this->assertTrue(stripos($sharedSigView, 'webp') === false, 'Partial pengaturan TTD bersama tidak boleh mencantumkan WEBP.');
        $this->assertTrue(stripos($jsFile, 'webp') === false, 'public/js/pengaturan.js tidak boleh menerima WEBP.');

        // 2. Cek kode server SettingsController, Dosen\SettingsController & controller dasar bersama tidak menggunakan pathinfo($file[name], PATHINFO_EXTENSION)
        $baseCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/BaseSigningCredentialSettingsController.php');
        $mhsCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/SettingsController.php');
        $dsnCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/Dosen/SettingsController.php');
        $this->assertTrue(stripos($baseCtrl, 'image/webp') === false, 'BaseSigningCredentialSettingsController tidak boleh mengizinkan image/webp.');
        $this->assertTrue(stripos($mhsCtrl, 'image/webp') === false, 'SettingsController Mahasiswa tidak boleh mengizinkan image/webp.');
        $this->assertTrue(stripos($dsnCtrl, 'image/webp') === false, 'SettingsController Dosen tidak boleh mengizinkan image/webp.');
        $this->assertTrue(!str_contains($baseCtrl, "pathinfo(\$file['name']"), 'BaseSigningCredentialSettingsController tidak boleh mengambil ekstensi dari nama file unggahan.');
        $this->assertTrue(!str_contains($mhsCtrl, "pathinfo(\$file['name']"), 'SettingsController Mahasiswa tidak boleh mengambil ekstensi dari nama file unggahan.');
        $this->assertTrue(!str_contains($dsnCtrl, "pathinfo(\$file['name']"), 'SettingsController Dosen tidak boleh mengambil ekstensi dari nama file unggahan.');
    }

    public function testSignatureCanvasValidatesImageDataAndSizeLimit(): void {
        // Ambil 1 mahasiswa aktif untuk uji terisolasi
        $mhsId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' AND is_active = 1 LIMIT 1")->fetchColumn();
        $this->assertTrue($mhsId > 0, 'Harus ada mahasiswa aktif di database.');

        // Payload base64 bukan gambar valid (teks biasa dibungkus data:image/png;base64,)
        $fakeDataUrl = 'data:image/png;base64,' . base64_encode('NOT_A_REAL_PNG_FILE_CONTENT');
        $php = <<<PHP
register_shutdown_function(function () {
    echo json_encode(['flash' => \$_SESSION['flash'] ?? []]);
});
\$_SESSION['user_id'] = {$mhsId};
\$_SESSION['role'] = 'mahasiswa';
\$_SESSION['_csrf_token'] = 'tok123';
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    '_csrf_token' => 'tok123',
    'signature_method' => 'canvas',
    'signature_data' => '{$fakeDataUrl}',
];
(new \\App\\Controllers\\SettingsController())->saveSignature(new \\Core\\Request(), new \\Core\\Response());
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_sig_canvas_');
        $this->assertTrue(
            str_contains($res['stdout'], 'danger') && (str_contains($res['stdout'], 'tidak valid') || str_contains($res['stdout'], 'rusak')),
            'Kanvas dengan payload non-gambar harus ditolak dengan flash danger. Output: ' . $res['stdout'] . ' ' . $res['stderr']
        );
    }

    public function testSignatureDeleteLogsAuditAndSavePinNeverStoresPasswordHashInSession(): void {
        $mhsId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' AND is_active = 1 LIMIT 1")->fetchColumn();
        $this->assertTrue($mhsId > 0, 'Harus ada mahasiswa aktif di database.');

        // Pastikan User::findProfile menyertakan credential_updated_at
        $userModel = new User();
        $profile = $userModel->find($mhsId);
        $this->assertTrue(
            is_array($profile) && array_key_exists('credential_updated_at', $profile),
            'User::find() harus menyertakan kolom credential_updated_at dari user_signature_credentials.'
        );

        // Pastikan SettingsController::deleteSignature & Dosen\SettingsController::deleteSignature mencatat AuditLog
        $baseCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/BaseSigningCredentialSettingsController.php');
        $mhsCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/SettingsController.php');
        $dsnCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/Dosen/SettingsController.php');
        $this->assertTrue(
            str_contains($mhsCtrl, 'settings.signature_deleted'),
            'SettingsController::deleteSignature harus mencatat log audit settings.signature_deleted.'
        );
        $this->assertTrue(
            str_contains($dsnCtrl, 'dosen.settings.signature_deleted'),
            'Dosen\\SettingsController::deleteSignature harus mencatat log audit dosen.settings.signature_deleted.'
        );

        // Pastikan savePin menghapus password hash sebelum menyimpan ke Session::set('user', ...)
        $this->assertTrue(
            is_subclass_of('\\App\\Controllers\\SettingsController', '\\App\\Controllers\\BaseSigningCredentialSettingsController')
            && is_subclass_of('\\App\\Controllers\\Dosen\\SettingsController', '\\App\\Controllers\\BaseSigningCredentialSettingsController')
            && str_contains($baseCtrl, "unset(\$freshUser['password'])"),
            'savePin pada controller dasar bersama harus menghapus password hash sebelum menyimpannya ke sesi.'
        );
    }

    public function testSettingsRoutesRequireMahasiswaRoleAndDosenTopbarLinksCorrectly(): void {
        $routesSrc = (string) file_get_contents(BASE_PATH . '/config/routes.php');
        $requiredSettingsRoutes = [
            "->get('/settings/signature'",
            "->post('/settings/signature/save'",
            "->post('/settings/signature/delete'",
            "->get('/settings/pin'",
            "->post('/settings/pin/save'",
        ];
        foreach ($requiredSettingsRoutes as $routePrefix) {
            $pos = strpos($routesSrc, $routePrefix);
            $this->assertTrue($pos !== false, "Rute {$routePrefix} harus ada di config/routes.php.");
            $lineEnd = strpos($routesSrc, "\n", (int) $pos);
            $line = substr($routesSrc, (int) $pos, $lineEnd !== false ? ($lineEnd - (int) $pos) : 200);
            $this->assertTrue(
                str_contains($line, 'role:mahasiswa'),
                "Rute {$routePrefix} wajib dijaga middleware role:mahasiswa. Baris: {$line}"
            );
        }

        // Render topbar untuk role dosen
        $php = <<<'PHP'
$_SESSION['user'] = [
    'id' => 10,
    'role' => 'dosen',
    'name' => 'Dr. Budi Santoso',
    'email' => 'budi@pnj.ac.id',
    'nim_nip' => '198001012005011001',
    'unit_name' => 'Teknik Informatika',
];
$_SESSION['role'] = 'dosen';
ob_start();
include BASE_PATH . '/app/Views/components/topbar.php';
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_topbar_dosen_');
        $this->assertTrue(
            str_contains($res['stdout'], '/dosen/pengaturan/tanda-tangan'),
            'Topbar Dosen harus mengarahkan Pengaturan Akun ke /dosen/pengaturan/tanda-tangan.'
        );
        $this->assertTrue(
            !str_contains($res['stdout'], '/settings/signature'),
            'Topbar Dosen tidak boleh mengarahkan Pengaturan Akun ke /settings/signature.'
        );
    }

    public function testAuthMiddlewareRevokesSessionForInactiveUser(): void {
        // Buat pengguna sementara lalu nonaktifkan (is_active = 0)
        $email = 'inactive_test_' . uniqid() . '@pnj.ac.id';
        $stmt = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, :pwd, 'mahasiswa', 0) RETURNING id");
        $stmt->execute(['email' => $email, 'pwd' => password_hash('password123', PASSWORD_BCRYPT)]);
        $inactiveId = (int) $stmt->fetchColumn();

        try {
            $php = <<<PHP
\$_SESSION['user'] = ['id' => {$inactiveId}, 'role' => 'mahasiswa', 'name' => 'Nonaktif'];
\$_SESSION['user_id'] = {$inactiveId};
\$_SESSION['role'] = 'mahasiswa';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
register_shutdown_function(function () {
    echo "\nMETA:" . json_encode(['code' => http_response_code(), 'has_user' => isset(\$_SESSION['user'])]);
});
\\Core\\Middleware::execute('auth');
echo "\nPASSED_AUTH";
PHP;
            $res = IsolatedPhpRunner::run($php, '.tmp_auth_inactive_');
            $this->assertTrue(
                !str_contains($res['stdout'], 'PASSED_AUTH'),
                'Middleware auth wajib menolak pengguna dengan is_active = 0. Output: ' . $res['stdout']
            );
            $this->assertTrue(
                str_contains($res['stdout'], '"code":401') && str_contains($res['stdout'], '"has_user":false'),
                'Middleware auth wajib mencabut sesi dan mengembalikan 401 untuk AJAX. Output: ' . $res['stdout']
            );
        } finally {
            $this->db->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $inactiveId]);
        }
    }

    public function testCsrfMiddlewareBlocksCrossOriginRefererRedirect(): void {
        $_SERVER['HTTP_HOST'] = 'localhost:8000';
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('https://evil.example/phishing', '/dashboard') === '/dashboard',
            'Referer eksternal harus ditolak dan jatuh ke fallback /dashboard.'
        );
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('//evil.example/phishing', '/dashboard') === '/dashboard',
            'Referer protocol-relative eksternal harus ditolak.'
        );
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('/\\evil.example/phishing', '/dashboard') === '/dashboard',
            'Referer backslash open-redirect (/\\evil.example) harus ditolak.'
        );
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('http://localhost:9999/phishing', '/dashboard') === '/dashboard',
            'Referer beda port (cross-origin) harus ditolak dan jatuh ke fallback /dashboard.'
        );
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('http://localhost:8000/submissions/create?tab=1', '/dashboard') === '/submissions/create?tab=1',
            'Referer same-origin harus dipertahankan sebagai path relatif.'
        );
        $this->assertTrue(
            \Core\Middleware::resolveSafeRedirectTarget('/settings/signature', '/dashboard') === '/settings/signature',
            'Referer path relatif internal harus dipertahankan.'
        );
    }

    public function testIpRecordingPrioritizesRemoteAddrOverForwardedFor(): void {
        $php = <<<'PHP'
$_SERVER['REMOTE_ADDR'] = '10.20.30.40';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.99';
$_SERVER['HTTP_CLIENT_IP'] = '198.51.100.77';
$req = new \Core\Request();
echo json_encode(['req_ip' => $req->getIp()]);
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_ip_priority_');
        $this->assertTrue(
            str_contains($res['stdout'], '"req_ip":"10.20.30.40"'),
            'Request::getIp() harus memprioritaskan REMOTE_ADDR dibanding header forwarded yang bisa dipalsukan. Output: ' . $res['stdout']
        );

        $auditSrc = (string) file_get_contents(BASE_PATH . '/app/Helpers/AuditLog.php');
        $this->assertTrue(
            !str_contains($auditSrc, "\$_SERVER['HTTP_X_FORWARDED_FOR'] ?? \$_SERVER['REMOTE_ADDR']"),
            'AuditLog::log() harus memprioritaskan REMOTE_ADDR bukan HTTP_X_FORWARDED_FOR.'
        );
    }

    public function testStudentRegistrationIsAtomicCaseInsensitiveFlashOnceAndStripsPasswords(): void {
        $existingEmail = (string) $this->db->query("SELECT email FROM users WHERE role = 'mahasiswa' LIMIT 1")->fetchColumn();
        $this->assertTrue($existingEmail !== '', 'Harus ada minimal 1 mahasiswa di database.');

        // 1. Cek validasi unique email case-insensitive
        $validator = new \App\Helpers\Validator();
        $ok = $validator->validate(['email' => strtoupper($existingEmail)], ['email' => 'required|email|unique:users,email']);
        $this->assertTrue(!$ok, 'Validasi unique:users,email harus bersifat case-insensitive terhadap email terdaftar.');

        // 2. Cek AuthController::register tidak menyimpan password mentah di old_input
        $php = <<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'name' => 'Ab',
    'nim' => '12',
    'email' => 'invalid-email',
    'academic_unit_id' => '',
    'password' => 'SuperSecret123!',
    'password_confirm' => 'SuperSecret123!',
];
register_shutdown_function(function () {
    echo json_encode(['old_input' => $_SESSION['old_input'] ?? []]);
});
(new \App\Controllers\AuthController())->register(new \Core\Request(), new \Core\Response());
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_reg_oldinput_');
        $this->assertTrue(
            !str_contains($res['stdout'], 'SuperSecret123!'),
            'AuthController::register tidak boleh menyimpan kata sandi mentah ke $_SESSION[old_input]. Output: ' . $res['stdout']
        );

        // 3. Cek registerForm() mengonsumsi form_errors sekali baca (flash-once)
        $php2 = <<<'PHP'
$_SESSION['form_errors'] = ['email' => 'Email sudah terdaftar'];
$_SESSION['old_input'] = ['name' => 'Budi'];
ob_start();
(new \App\Controllers\AuthController())->registerForm(new \Core\Request(), new \Core\Response());
$html = ob_get_clean();
echo json_encode([
    'rendered_error' => str_contains($html, 'Email sudah terdaftar'),
    'errors_cleared' => !isset($_SESSION['form_errors']),
    'old_cleared'    => !isset($_SESSION['old_input']),
]);
PHP;
        $res2 = IsolatedPhpRunner::run($php2, '.tmp_reg_flashonce_');
        $this->assertTrue(
            str_contains($res2['stdout'], '"rendered_error":true') && str_contains($res2['stdout'], '"errors_cleared":true'),
            'form_errors pada halaman pendaftaran harus bersifat flash-once (hilang setelah dirender). Output: ' . $res2['stdout']
        );
    }

    public function testTandaTanganMandiriStoresFilesOutsidePublicWebrootAndValidatesPdf10MbMimeHeader(): void {
        $serviceSrc = (string) file_get_contents(BASE_PATH . '/app/Services/SelfSignService.php');
        $this->assertTrue(
            !str_contains($serviceSrc, "/public/storage/uploads/documents"),
            'SelfSignService tidak boleh menyimpan berkas Tanda Tangan Mandiri di dalam /public/storage/uploads/documents (ADR-0015).'
        );

        $service = new \App\Services\SelfSignService();

        // 1. Tolak berkas .pdf palsu (isi teks biasa bukan %PDF-)
        $fakePdf = tempnam(sys_get_temp_dir(), 'fake_pdf_');
        file_put_contents($fakePdf, 'THIS IS NOT A PDF FILE');
        try {
            $err = $service->validateUploadedPdf([
                'name'     => 'fake.pdf',
                'tmp_name' => $fakePdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => 22,
            ]);
            $this->assertTrue($err !== null, 'validateUploadedPdf wajib menolak berkas .pdf palsu tanpa header %PDF- dan MIME PDF.');
        } finally {
            @unlink($fakePdf);
        }

        // 2. Tolak berkas > 10 MB
        $tinyPdf = tempnam(sys_get_temp_dir(), 'big_pdf_');
        file_put_contents($tinyPdf, "%PDF-1.4\n%%EOF");
        try {
            $errBig = $service->validateUploadedPdf([
                'name'     => 'oversize.pdf',
                'tmp_name' => $tinyPdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => (10 * 1024 * 1024) + 1,
            ]);
            $this->assertTrue(
                $errBig !== null && ($errBig['error_code'] ?? '') === 'file_too_large',
                'validateUploadedPdf wajib menolak berkas PDF melebihi 10 MB.'
            );
        } finally {
            @unlink($tinyPdf);
        }

        // 3. Cek tabel riwayat Dosen Tanda Tangan Sendiri memakai endpoint streaming bukan base_url($item[file_path])
        $dosenIdx = (string) file_get_contents(BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php');
        $sharedIdx = (string) file_get_contents(BASE_PATH . '/app/Views/components/self-sign-index-page.php');
        $this->assertTrue(
            !str_contains($dosenIdx, "base_url(\$item['file_path'])") && !str_contains($sharedIdx, "base_url(\$item['file_path'])"),
            'Tabel Tanda Tangan Sendiri Dosen tidak boleh menautkan file_path statis secara langsung.'
        );
    }

    public function testTandaTanganMandiriRejectsCornerFallbackAndPreventsIdorAndDirectStepAccess(): void {
        // 1. bin/stamp_pdf.js tidak boleh memiliki Mode B fallback sudut (dan tidak ada teks Batam)
        $stampJs = (string) file_get_contents(BASE_PATH . '/bin/stamp_pdf.js');
        $this->assertTrue(
            !str_contains($stampJs, 'MODE B: FALLBACK') && !str_contains($stampJs, 'Batam,'),
            'bin/stamp_pdf.js tidak boleh memiliki Mode B fallback sudut halaman.'
        );

        // 2. Anti-IDOR Step 3: user lain (yang sudah terkonfigurasi) mencoba membuka ?step=3&code= milik dokumen user lain -> 403
        $mhsRows = $this->db->query("
            SELECT u.id, usc.signature_image
            FROM users u
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1
              AND usc.pin_hash IS NOT NULL AND usc.signature_image IS NOT NULL AND usc.signature_image <> ''
        ")->fetchAll(PDO::FETCH_ASSOC);

        $configuredIds = [];
        foreach ($mhsRows as $row) {
            $sig = ltrim((string) ($row['signature_image'] ?? ''), '/');
            if ($sig !== '' && is_file(BASE_PATH . '/public/' . $sig)) {
                $configuredIds[] = (int) $row['id'];
            }
        }

        if (count($configuredIds) >= 2) {
            $ownerId = $configuredIds[0];
            $attackerId = $configuredIds[1];
            $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'tanda_tangan_mandiri' LIMIT 1")->fetchColumn();
            $code = 'MND-2026-' . random_int(8000, 8999);
            $ins = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, route_type, status, file_path)
                VALUES (:code, 'Rahasia.pdf', :dt, :owner, 'mahasiswa', :owner2, 'tanda_tangan_mandiri', 'signed', 'storage/uploads/documents/rahasia.pdf')
                RETURNING id
            ");
            $ins->execute(['code' => $code, 'dt' => $docTypeId, 'owner' => $ownerId, 'owner2' => $ownerId]);
            $secretDocId = (int) $ins->fetchColumn();

            try {
                $php = <<<PHP
\$_SESSION['user_id'] = {$attackerId};
\$_SESSION['role'] = 'mahasiswa';
\$_GET['step'] = '3';
\$_GET['code'] = '{$code}';
register_shutdown_function(function () {
    echo "\nSTATUS:" . http_response_code();
});
ob_start();
(new \\App\\Controllers\\Mahasiswa\\SelfSignController())->create(new \\Core\\Request(), new \\Core\\Response());
\$out = ob_get_clean();
echo str_contains(\$out, 'Rahasia.pdf') ? 'LEAKED' : 'SAFE';
PHP;
                $res = IsolatedPhpRunner::run($php, '.tmp_selfsign_idor_');
                $this->assertTrue(
                    !str_contains($res['stdout'], 'LEAKED') && str_contains($res['stdout'], 'STATUS:403'),
                    'Akses ?step=3&code= milik pengguna lain wajib ditolak dengan 403 tanpa membocorkan data. Output: ' . $res['stdout']
                );
            } finally {
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $secretDocId]);
            }

            // 3. Akses langsung ?step=2 dan ?step=3 tanpa draf dialihkan bersih (302) dan previewDraft fail-closed (404)
            foreach (['2', '3'] as $stepParam) {
                $phpStep = <<<PHP
\$_SESSION['user_id'] = {$ownerId};
\$_SESSION['role'] = 'mahasiswa';
\$_GET['step'] = '{$stepParam}';
register_shutdown_function(function () {
    echo 'STATUS:' . http_response_code();
});
(new \\App\\Controllers\\Mahasiswa\\SelfSignController())->create(new \\Core\\Request(), new \\Core\\Response());
PHP;
                $resStep = IsolatedPhpRunner::run($phpStep, '.tmp_selfsign_step_');
                $this->assertTrue(
                    str_contains($resStep['stdout'], 'STATUS:302'),
                    "Akses langsung ?step={$stepParam} tanpa draf harus dialihkan bersih (302). Output: " . $resStep['stdout']
                );
            }

            $phpDraft = <<<PHP
\$_SESSION['user_id'] = {$ownerId};
\$_SESSION['role'] = 'mahasiswa';
ob_start();
(new \\App\\Controllers\\Mahasiswa\\SelfSignController())->previewDraft(new \\Core\\Request(), new \\Core\\Response());
ob_end_clean();
echo 'STATUS:' . http_response_code();
PHP;
            $resDraft = IsolatedPhpRunner::run($phpDraft, '.tmp_selfsign_draft_');
            $this->assertTrue(
                str_contains($resDraft['stdout'], 'STATUS:404'),
                'previewDraft tanpa draf di sesi harus mengembalikan 404 (fail-closed). Output: ' . $resDraft['stdout']
            );
        }
    }

    public function testTandaTanganMandiriSetsAuditFlagWhenNestedAndUpdatesMobileAndVerifyLinks(): void {
        // 1. executeSelfSign harus menyetel signet.audit_logged bahkan saat nested transaction
        $wfSrc = (string) file_get_contents(BASE_PATH . '/app/Services/DocumentWorkflow.php');
        $pos = strpos($wfSrc, 'public static function executeSelfSign');
        $this->assertTrue($pos !== false, 'executeSelfSign harus ditemukan di DocumentWorkflow.php.');
        $snippet = substr($wfSrc, (int) $pos, 800);
        // Pastikan set_config tidak hanya di dalam if (!$isNested)
        $this->assertTrue(
            preg_match('/if\s*\(\s*!\$isNested\s*\)\s*\{\s*\$db->beginTransaction\(\);\s*\}\s*\$db->exec\("SELECT set_config\(\'signet\.audit_logged\'/s', $snippet) === 1,
            'DocumentWorkflow::executeSelfSign harus menyetel signet.audit_logged di luar blok if (!$isNested) agar transaksi nested tidak menulis log fallback ganda.'
        );

        // 2. View create Mahasiswa & Dosen harus menautkan Verifikasi Dokumen dengan ?code= dinamis & ID mobile bar
        $sharedCreateHtml = (string) file_get_contents(BASE_PATH . '/app/Views/components/self-sign-create-page.php');
        foreach ([
            BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php',
        ] as $viewPath) {
            $wrapperHtml = (string) file_get_contents($viewPath);
            $effectiveHtml = str_contains($wrapperHtml, 'self-sign-create-page.php')
                ? ($wrapperHtml . "\n" . $sharedCreateHtml)
                : $wrapperHtml;
            $this->assertTrue(
                str_contains($effectiveHtml, 'btnStep4Verify') && str_contains($effectiveHtml, 'step3MobileOpenPdf') && str_contains($effectiveHtml, 'step2MobileOpenPdf'),
                "View {$viewPath} harus memiliki ID dinamis btnStep4Verify, step2MobileOpenPdf, dan step3MobileOpenPdf."
            );
        }
    }

    public function testSharedPreviewDownloadDeniesStaffAndAdminForTandaTanganMandiriAndStaffForPengajuanLangsungKeDosen(): void {
        $mhs = $this->db->query("
            SELECT u.id, s.academic_unit_id
            FROM users u JOIN students s ON s.user_id = u.id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($mhs), 'Harus ada mahasiswa aktif.');

        $staffId = (int) $this->db->query("
            SELECT u.id FROM users u JOIN staff st ON st.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
            LIMIT 1
        ")->fetchColumn();
        $adminId = (int) $this->db->query("
            SELECT id FROM users WHERE role = 'master_admin' AND is_active = 1 LIMIT 1
        ")->fetchColumn();
        $selfSignTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'tanda_tangan_mandiri' LIMIT 1")->fetchColumn();
        $pejabatTypeId  = (int) $this->db->query("SELECT id FROM document_types WHERE category != 'tanda_tangan_mandiri' LIMIT 1")->fetchColumn();

        $this->assertTrue($staffId > 0 && $adminId > 0 && $selfSignTypeId > 0 && $pejabatTypeId > 0, 'Fixture user & document_types harus tersedia.');

        // Buat 2 dokumen uji: 1) tanda_tangan_mandiri, 2) langsung_dosen
        $code1 = 'MND-TEST-' . random_int(10000, 99999);
        $code2 = 'PGJ-TEST-' . random_int(10000, 99999);
        $ins = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, file_path)
            VALUES (:code, :title, :dt, :uid, 'mahasiswa', :uid2, :unit_id, :route, :status, 'storage/uploads/documents/nonexistent.pdf')
            RETURNING id
        ");
        $ins->execute([
            'code' => $code1, 'title' => 'Privat.pdf', 'dt' => $selfSignTypeId,
            'uid' => (int) $mhs['id'], 'uid2' => (int) $mhs['id'], 'unit_id' => (int) $mhs['academic_unit_id'],
            'route' => 'tanda_tangan_mandiri', 'status' => 'signed',
        ]);
        $selfSignDocId = (int) $ins->fetchColumn();

        $ins->execute([
            'code' => $code2, 'title' => 'LangsungDosen.pdf', 'dt' => $pejabatTypeId,
            'uid' => (int) $mhs['id'], 'uid2' => (int) $mhs['id'], 'unit_id' => (int) $mhs['academic_unit_id'],
            'route' => 'langsung_dosen', 'status' => 'waiting_signature',
        ]);
        $directDocId = (int) $ins->fetchColumn();

        try {
            $checkPreview = static function (int $userId, string $role, int $docId): string {
                $php = <<<PHP
\$_SESSION['user_id'] = {$userId};
\$_SESSION['role'] = '{$role}';
ob_start();
(new \\App\\Controllers\\Staff\\DocumentQueueController())->preview(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
\$body = ob_get_clean();
echo 'HTTP:' . http_response_code();
PHP;
                return IsolatedPhpRunner::run($php, '.tmp_doc_guard_')['stdout'];
            };

            // Staff TU & Master Admin harus 403 pada tanda_tangan_mandiri
            $this->assertTrue(
                str_contains($checkPreview($staffId, 'staff_tu', $selfSignDocId), 'HTTP:403'),
                'Staff TU wajib mendapat 403 pada /documents/preview untuk dokumen Tanda Tangan Mandiri.'
            );
            $this->assertTrue(
                str_contains($checkPreview($adminId, 'master_admin', $selfSignDocId), 'HTTP:403'),
                'Master Admin wajib mendapat 403 pada /documents/preview untuk dokumen Tanda Tangan Mandiri.'
            );

            // Pemilik sendiri tidak boleh 403 (karena file nonexistent, harus 404, bukan 403)
            $this->assertTrue(
                str_contains($checkPreview((int) $mhs['id'], 'mahasiswa', $selfSignDocId), 'HTTP:404'),
                'Pemilik Tanda Tangan Mandiri tidak boleh ditolak 403 pada /documents/preview.'
            );

            // Staff TU harus 403 pada langsung_dosen yang belum dialihkan (preview & download)
            $this->assertTrue(
                str_contains($checkPreview($staffId, 'staff_tu', $directDocId), 'HTTP:403'),
                'Staff TU wajib mendapat 403 pada /documents/preview untuk dokumen langsung_dosen yang belum dialihkan.'
            );

            $checkDownload = static function (int $userId, string $role, int $docId): string {
                $php = <<<PHP
\$_SESSION['user_id'] = {$userId};
\$_SESSION['role'] = '{$role}';
ob_start();
(new \\App\\Controllers\\Staff\\DocumentQueueController())->download(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
ob_end_clean();
echo 'HTTP:' . http_response_code();
PHP;
                return IsolatedPhpRunner::run($php, '.tmp_doc_dl_guard_')['stdout'];
            };
            $this->assertTrue(
                str_contains($checkDownload($staffId, 'staff_tu', $selfSignDocId), 'HTTP:403'),
                'Staff TU wajib mendapat 403 pada /documents/download untuk dokumen Tanda Tangan Mandiri.'
            );
            $this->assertTrue(
                str_contains($checkDownload($adminId, 'master_admin', $selfSignDocId), 'HTTP:403'),
                'Master Admin wajib mendapat 403 pada /documents/download untuk dokumen Tanda Tangan Mandiri.'
            );
            $this->assertTrue(
                str_contains($checkDownload($staffId, 'staff_tu', $directDocId), 'HTTP:403'),
                'Staff TU wajib mendapat 403 pada /documents/download untuk dokumen Pengajuan Langsung ke Dosen yang belum dialihkan.'
            );
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->prepare("DELETE FROM documents WHERE id IN (:id1, :id2)")->execute(['id1' => $selfSignDocId, 'id2' => $directDocId]);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }

    public function testSharedPreviewDownloadAllowsDosenWhoForwardedDocumentToStaffTu(): void {
        $mhsId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' AND is_active = 1 LIMIT 1")->fetchColumn();
        $dosenId = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' AND is_active = 1 LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category != 'tanda_tangan_mandiri' LIMIT 1")->fetchColumn();

        $code = 'PGJ-FWD-' . random_int(10000, 99999);
        $ins = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, route_type, status, file_path)
            VALUES (:code, 'DialihkanKeTU.pdf', :dt, :mhs, 'mahasiswa', :mhs2, 'pejabat', 'checking_staff', 'storage/uploads/documents/nonexistent.pdf')
            RETURNING id
        ");
        $ins->execute(['code' => $code, 'dt' => $docTypeId, 'mhs' => $mhsId, 'mhs2' => $mhsId]);
        $docId = (int) $ins->fetchColumn();

        // Catat jejak Pengalihan ke Staff TU oleh Dosen di audit_logs (tanpa baris document_approval_steps untuk dosen tersebut)
        $this->db->prepare("
            INSERT INTO audit_logs (user_id, document_id, action, description, created_at)
            VALUES (:uid, :doc_id, 'FORWARD_DOCUMENT', 'Dosen mengalihkan dokumen ke Staff TU: uji', NOW())
        ")->execute(['uid' => $dosenId, 'doc_id' => $docId]);

        try {
            $php = <<<PHP
\$_SESSION['user_id'] = {$dosenId};
\$_SESSION['role'] = 'dosen';
ob_start();
(new \\App\\Controllers\\Staff\\DocumentQueueController())->preview(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
ob_end_clean();
echo 'HTTP:' . http_response_code();
PHP;
            $out = IsolatedPhpRunner::run($php, '.tmp_dosen_fwd_')['stdout'];
            $this->assertTrue(
                str_contains($out, 'HTTP:404'),
                'Dosen yang pernah mengalihkan dokumen ke Staff TU wajib diizinkan mengakses /documents/preview (tidak 403; ekspektasi 404 karena berkas fisik dummy). Output: ' . $out
            );
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $this->db->prepare("DELETE FROM audit_logs WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            } finally {
                $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
            }
        }
    }
}
