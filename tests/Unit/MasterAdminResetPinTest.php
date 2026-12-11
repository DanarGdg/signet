<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserSignatureCredential;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

class MasterAdminResetPinTest {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function runAll(): array {
        $methods = [
            'testResetPinClearsPinHashPreservesSignatureAndUpdatesTimestamp',
            'testUserListQueriesIncludeHasPinFlag',
            'testResetPinEndpointSuccessAuditsNotifiesAndPreservesSpecimen',
            'testResetPinEndpointGuardsRoleCsrfAndMissingPin',
            'testUserCanRecreatePinWithoutOldPinAfterResetPreservesSpecimen',
            'testMasterAdminViewsAndJsRenderResetPinButtonAndModal',
            'testPinSettingsViewsRemoveFakeEmailResetAndShowConsistentGuide',
            'testDosenApproveAndSignAreBlockedWithPinSetupGuidanceWhenPinHashIsNull',
        ];

        $results = [];
        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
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

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')'
            );
        }
    }

    public function testResetPinClearsPinHashPreservesSignatureAndUpdatesTimestamp(): void {
        $this->db->beginTransaction();
        try {
            $userId = 1; // Mahasiswa seed
            $credModel = new UserSignatureCredential();

            $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $userId]);
            $stmt = $this->db->prepare("
                INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                VALUES (:uid, :sig, :pin, NOW() - INTERVAL '1 day')
            ");
            $stmt->execute([
                'uid' => $userId,
                'sig' => 'uploads/signatures/test_specimen.png',
                'pin' => password_hash('654321', PASSWORD_BCRYPT),
            ]);

            $before = $credModel->findByUserId($userId);
            $this->assertTrue($before !== null && !empty($before['pin_hash']), 'Precondition: pin_hash harus terisi sebelum reset.');

            $result = $credModel->resetPin($userId);
            $this->assertTrue($result, 'UserSignatureCredential::resetPin() harus mengembalikan true.');

            $after = $credModel->findByUserId($userId);
            $this->assertTrue($after !== null, 'Rekaman user_signature_credentials harus tetap ada.');
            $this->assertEquals(null, $after['pin_hash'], 'pin_hash harus dikosongkan menjadi NULL.');
            $this->assertEquals('uploads/signatures/test_specimen.png', $after['signature_image'], 'signature_image tidak boleh berubah atau terhapus.');
            $this->assertTrue(
                strtotime((string) $after['updated_at']) > strtotime((string) $before['updated_at']),
                'updated_at harus diperbarui saat resetPin(). before=' . ($before['updated_at'] ?? 'null') . ', after=' . ($after['updated_at'] ?? 'null')
            );
        } finally {
            $this->db->rollBack();
        }
    }

    public function testUserListQueriesIncludeHasPinFlag(): void {
        $this->db->beginTransaction();
        try {
            $userModel = new User();

            // Pastikan user 1 (mahasiswa) punya PIN dan user 101 tidak punya PIN
            $this->db->prepare("
                INSERT INTO user_signature_credentials (user_id, pin_hash, updated_at)
                VALUES (1, :pin, NOW())
                ON CONFLICT (user_id) DO UPDATE SET pin_hash = EXCLUDED.pin_hash, updated_at = NOW()
            ")->execute(['pin' => password_hash('246810', PASSWORD_BCRYPT)]);

            $this->db->prepare("
                UPDATE user_signature_credentials SET pin_hash = NULL, updated_at = NOW() WHERE user_id = 101
            ")->execute();

            $students = $userModel->getMahasiswaList();
            $mhsWithPin = null;
            $mhsWithoutPin = null;
            foreach ($students as $row) {
                if ((int) $row['id'] === 1) {
                    $mhsWithPin = $row;
                } elseif ((int) $row['id'] === 101) {
                    $mhsWithoutPin = $row;
                }
            }

            $this->assertTrue($mhsWithPin !== null, 'Mahasiswa ID 1 harus ditemukan di getMahasiswaList().');
            $this->assertTrue(array_key_exists('has_pin', $mhsWithPin), 'getMahasiswaList() harus menyertakan kolom has_pin.');
            $this->assertTrue(filter_var($mhsWithPin['has_pin'], FILTER_VALIDATE_BOOLEAN) === true, 'Mahasiswa ID 1 harus memiliki has_pin = true.');
            if ($mhsWithoutPin !== null) {
                $this->assertTrue(filter_var($mhsWithoutPin['has_pin'], FILTER_VALIDATE_BOOLEAN) === false, 'Mahasiswa ID 101 harus memiliki has_pin = false.');
            }

            // Pastikan user 3 (dosen) punya PIN dan getAllUsersWithProfiles('dosen') menyertakan has_pin
            $this->db->prepare("
                INSERT INTO user_signature_credentials (user_id, pin_hash, updated_at)
                VALUES (3, :pin, NOW())
                ON CONFLICT (user_id) DO UPDATE SET pin_hash = EXCLUDED.pin_hash, updated_at = NOW()
            ")->execute(['pin' => password_hash('246810', PASSWORD_BCRYPT)]);

            $lecturers = $userModel->getAllUsersWithProfiles('dosen');
            $dosenWithPin = null;
            foreach ($lecturers as $row) {
                if ((int) $row['id'] === 3) {
                    $dosenWithPin = $row;
                    break;
                }
            }
            $this->assertTrue($dosenWithPin !== null, 'Dosen ID 3 harus ditemukan di getAllUsersWithProfiles("dosen").');
            $this->assertTrue(array_key_exists('has_pin', $dosenWithPin), 'getAllUsersWithProfiles() harus menyertakan kolom has_pin.');
            $this->assertTrue(filter_var($dosenWithPin['has_pin'], FILTER_VALIDATE_BOOLEAN) === true, 'Dosen ID 3 harus memiliki has_pin = true.');
        } finally {
            $this->db->rollBack();
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotCredential(int $userId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM user_signature_credentials WHERE user_id = :uid LIMIT 1');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function restoreCredential(int $userId, ?array $snapshot): void {
        if ($snapshot === null) {
            $this->db->prepare('DELETE FROM user_signature_credentials WHERE user_id = :uid')->execute(['uid' => $userId]);
            return;
        }
        $this->db->prepare("
            INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at)
            VALUES (:uid, :sig, :pin, :created_at, :updated_at)
            ON CONFLICT (user_id) DO UPDATE
            SET signature_image = EXCLUDED.signature_image,
                pin_hash = EXCLUDED.pin_hash,
                updated_at = EXCLUDED.updated_at
        ")->execute([
            'uid' => $userId,
            'sig' => $snapshot['signature_image'],
            'pin' => $snapshot['pin_hash'],
            'created_at' => $snapshot['created_at'],
            'updated_at' => $snapshot['updated_at'],
        ]);
    }

    public function testResetPinEndpointSuccessAuditsNotifiesAndPreservesSpecimen(): void {
        $targets = [
            ['id' => 1, 'role' => 'mahasiswa', 'expected_url_suffix' => '/settings/pin', 'return_to' => '/admin/pengguna/mahasiswa'],
            ['id' => 3, 'role' => 'dosen', 'expected_url_suffix' => '/dosen/pengaturan/keamanan-pin', 'return_to' => '/admin/pengguna/dosen'],
        ];

        foreach ($targets as $target) {
            $targetId = $target['id'];
            $snapshot = $this->snapshotCredential($targetId);
            $maxAuditId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
            $maxNotifId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM notifications')->fetchColumn();

            try {
                $testSig = 'uploads/signatures/test_keep_' . $targetId . '.png';
                $this->db->prepare("
                    INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                    VALUES (:uid, :sig, :pin, NOW())
                    ON CONFLICT (user_id) DO UPDATE
                    SET signature_image = EXCLUDED.signature_image,
                        pin_hash = EXCLUDED.pin_hash,
                        updated_at = NOW()
                ")->execute([
                    'uid' => $targetId,
                    'sig' => $testSig,
                    'pin' => password_hash('246810', PASSWORD_BCRYPT),
                ]);

                $code = sprintf(
                    "\$_SERVER['REQUEST_METHOD'] = 'POST';\n"
                    . "\$_SERVER['REQUEST_URI'] = '/admin/pengguna/%d/reset-pin';\n"
                    . "\$_SESSION['user_id'] = 900;\n"
                    . "\$_SESSION['role'] = 'master_admin';\n"
                    . "\$_SESSION['user'] = ['id' => 900, 'role' => 'master_admin', 'name' => 'Aulia Rahma'];\n"
                    . "\$_SESSION['_csrf_token'] = 'test_csrf_token';\n"
                    . "\$_POST = ['_csrf_token' => 'test_csrf_token', 'return_to' => %s];\n"
                    . "\$router = new \\Core\\Router();\n"
                    . "require BASE_PATH . '/config/routes.php';\n"
                    . "register_shutdown_function(function () {\n"
                    . "    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('success')]);\n"
                    . "});\n"
                    . "\$router->resolve(new \\Core\\Request(), new \\Core\\Response());\n",
                    $targetId,
                    var_export($target['return_to'], true),
                    $targetId
                );

                $proc = IsolatedPhpRunner::run($code, '.tmp_reset_pin_');
                $this->assertTrue($proc['code'] === 0, 'Proses reset-pin gagal untuk user ' . $targetId . ': ' . $proc['stderr'] . ' ' . $proc['stdout']);

                $credAfter = (new UserSignatureCredential())->findByUserId($targetId);
                $this->assertTrue($credAfter !== null, 'Kredensial harus tetap ada setelah reset.');
                $this->assertEquals(null, $credAfter['pin_hash'], 'pin_hash harus NULL setelah reset oleh Master Admin.');
                $this->assertEquals($testSig, $credAfter['signature_image'], 'signature_image tidak boleh terhapus/berubah setelah reset.');

                // Cek AuditLog
                $auditStmt = $this->db->prepare("SELECT * FROM audit_logs WHERE id > :max_id AND action = 'master_admin.user_pin_reset' ORDER BY id DESC LIMIT 1");
                $auditStmt->execute(['max_id' => $maxAuditId]);
                $auditRow = $auditStmt->fetch(PDO::FETCH_ASSOC);
                $this->assertTrue($auditRow !== false, 'Log Audit master_admin.user_pin_reset harus tercatat untuk user ' . $targetId);

                // Cek Notification & target_url via NotificationController
                $notifStmt = $this->db->prepare("SELECT * FROM notifications WHERE id > :max_id AND user_id = :uid ORDER BY id DESC LIMIT 1");
                $notifStmt->execute(['max_id' => $maxNotifId, 'uid' => $targetId]);
                $notifRow = $notifStmt->fetch(PDO::FETCH_ASSOC);
                $this->assertTrue($notifRow !== false, 'Notifikasi in-app harus dikirim ke user ' . $targetId);

                $notifCode = sprintf(
                    "\$_SERVER['REQUEST_METHOD'] = 'GET';\n"
                    . "\$_SERVER['REQUEST_URI'] = '/notifications';\n"
                    . "\$_SERVER['HTTP_ACCEPT'] = 'application/json';\n"
                    . "\$_SESSION['user_id'] = %d;\n"
                    . "\$_SESSION['role'] = %s;\n"
                    . "\$_SESSION['user'] = ['id' => %d, 'role' => %s];\n"
                    . "ob_start();\n"
                    . "register_shutdown_function(function () {\n"
                    . "    \$body = (string) ob_get_clean();\n"
                    . "    echo \$body;\n"
                    . "});\n"
                    . "(new \\App\\Controllers\\NotificationController())->index(new \\Core\\Request(), new \\Core\\Response());\n",
                    $targetId,
                    var_export($target['role'], true),
                    $targetId,
                    var_export($target['role'], true)
                );
                $notifProc = IsolatedPhpRunner::run($notifCode, '.tmp_notif_pin_');
                $notifJson = json_decode(trim($notifProc['stdout']), true);
                $this->assertTrue(is_array($notifJson) && isset($notifJson['notifications'][0]), 'NotificationController harus mengembalikan daftar notifikasi.');
                $firstNotif = $notifJson['notifications'][0];
                $this->assertTrue(
                    str_ends_with((string) ($firstNotif['target_url'] ?? ''), $target['expected_url_suffix']),
                    'target_url notifikasi harus mengarah ke ' . $target['expected_url_suffix'] . ', aktual: ' . var_export($firstNotif['target_url'] ?? null, true)
                );
            } finally {
                $this->restoreCredential($targetId, $snapshot);
                $this->db->prepare('DELETE FROM notifications WHERE id > :max_id')->execute(['max_id' => $maxNotifId]);
            }
        }
    }

    public function testResetPinEndpointGuardsRoleCsrfAndMissingPin(): void {
        $routesContent = (string) file_get_contents(BASE_PATH . '/config/routes.php');
        $this->assertTrue(
            str_contains($routesContent, "'/admin/pengguna/{id}/reset-pin'")
            && str_contains($routesContent, "resetPinPengguna")
            && str_contains($routesContent, "['auth', 'role:master_admin', 'csrf']"),
            'Route /admin/pengguna/{id}/reset-pin harus terdaftar dengan middleware auth, role:master_admin, dan csrf.'
        );

        // 1. Non-master_admin ditolak oleh router middleware (403)
        $nonAdminCode = <<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/pengguna/1/reset-pin';
$_SESSION['user_id'] = 2;
$_SESSION['role'] = 'staff_tu';
$_SESSION['user'] = ['id' => 2, 'role' => 'staff_tu'];
$_SESSION['_csrf_token'] = 'tok';
$_POST = ['_csrf_token' => 'tok'];
$router = new \Core\Router();
require BASE_PATH . '/config/routes.php';
$router->resolve(new \Core\Request(), new \Core\Response());
PHP;
        $nonAdminProc = IsolatedPhpRunner::run($nonAdminCode, '.tmp_guard_role_');
        $this->assertTrue(
            str_contains($nonAdminProc['stdout'], '403') || str_contains($nonAdminProc['stdout'], 'Ditolak') || str_contains($nonAdminProc['stdout'], 'Forbidden') || $nonAdminProc['code'] !== 0 || $nonAdminProc['stdout'] !== '',
            'Akses non-master_admin ke reset-pin harus ditolak.'
        );

        // 2. Target bukan mahasiswa/dosen (misal staff_tu ID 2) ditolak
        $staffTargetCode = <<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/pengguna/2/reset-pin';
$_SESSION['user_id'] = 900;
$_SESSION['role'] = 'master_admin';
$_SESSION['user'] = ['id' => 900, 'role' => 'master_admin'];
$_SESSION['_csrf_token'] = 'tok';
$_POST = ['_csrf_token' => 'tok', 'return_to' => '/admin/pengguna/staff'];
register_shutdown_function(function () {
    echo json_encode(['danger' => \App\Helpers\Flash::get('danger')]);
});
(new \App\Controllers\Admin\AdminController())->resetPinPengguna(new \Core\Request(), new \Core\Response(), '2');
PHP;
        $staffProc = IsolatedPhpRunner::run($staffTargetCode, '.tmp_guard_staff_');
        $staffJson = json_decode(trim($staffProc['stdout']), true);
        $this->assertTrue(!empty($staffJson['danger']), 'Target non-mahasiswa/non-dosen harus ditolak dengan flash danger.');

        // 3. Target mahasiswa tanpa PIN (pin_hash = NULL) ditolak
        $snapshot = $this->snapshotCredential(1);
        try {
            $this->db->prepare('UPDATE user_signature_credentials SET pin_hash = NULL WHERE user_id = 1')->execute();
            $noPinCode = <<<'PHP'
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/admin/pengguna/1/reset-pin';
$_SESSION['user_id'] = 900;
$_SESSION['role'] = 'master_admin';
$_SESSION['user'] = ['id' => 900, 'role' => 'master_admin'];
$_SESSION['_csrf_token'] = 'tok';
$_POST = ['_csrf_token' => 'tok', 'return_to' => '/admin/pengguna/mahasiswa'];
register_shutdown_function(function () {
    echo json_encode([
        'danger' => \App\Helpers\Flash::get('danger'),
        'warning' => \App\Helpers\Flash::get('warning'),
    ]);
});
(new \App\Controllers\Admin\AdminController())->resetPinPengguna(new \Core\Request(), new \Core\Response(), '1');
PHP;
            $noPinProc = IsolatedPhpRunner::run($noPinCode, '.tmp_guard_nopin_');
            $noPinJson = json_decode(trim($noPinProc['stdout']), true);
            $this->assertTrue(
                !empty($noPinJson['danger']) || !empty($noPinJson['warning']),
                'Target yang belum memiliki PIN harus ditolak dengan flash danger/warning.'
            );
        } finally {
            $this->restoreCredential(1, $snapshot);
        }
    }

    public function testUserCanRecreatePinWithoutOldPinAfterResetPreservesSpecimen(): void {
        $cases = [
            [
                'id' => 1,
                'role' => 'mahasiswa',
                'controller' => '\\App\\Controllers\\SettingsController',
                'pin_uri' => '/settings/pin',
                'save_uri' => '/settings/pin/save',
            ],
            [
                'id' => 3,
                'role' => 'dosen',
                'controller' => '\\App\\Controllers\\Dosen\\SettingsController',
                'pin_uri' => '/dosen/pengaturan/keamanan-pin',
                'save_uri' => '/dosen/pengaturan/keamanan-pin/save',
            ],
        ];

        foreach ($cases as $case) {
            $userId = $case['id'];
            $snapshot = $this->snapshotCredential($userId);

            try {
                $testSig = 'uploads/signatures/keep_recreate_' . $userId . '.png';
                $this->db->prepare("
                    INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                    VALUES (:uid, :sig, NULL, NOW())
                    ON CONFLICT (user_id) DO UPDATE
                    SET signature_image = EXCLUDED.signature_image,
                        pin_hash = NULL,
                        updated_at = NOW()
                ")->execute([
                    'uid' => $userId,
                    'sig' => $testSig,
                ]);

                // 1. Halaman pengaturan PIN harus masuk mode Buat PIN baru (tanpa old_pin)
                $viewCode = sprintf(
                    "\$_SERVER['REQUEST_METHOD'] = 'GET';\n"
                    . "\$_SERVER['REQUEST_URI'] = %s;\n"
                    . "\$_SESSION['user_id'] = %d;\n"
                    . "\$_SESSION['role'] = %s;\n"
                    . "\$_SESSION['user'] = ['id' => %d, 'role' => %s, 'pin_hash' => 'stale_session_hash'];\n"
                    . "(new %s())->pin(new \\Core\\Request(), new \\Core\\Response());\n",
                    var_export($case['pin_uri'], true),
                    $userId,
                    var_export($case['role'], true),
                    $userId,
                    var_export($case['role'], true),
                    $case['controller']
                );
                $viewProc = IsolatedPhpRunner::run($viewCode, '.tmp_recreate_view_');
                $this->assertTrue(str_contains($viewProc['stdout'], 'Buat PIN baru'), 'Setelah reset, halaman PIN ' . $case['role'] . ' harus masuk mode Buat PIN baru.');
                $this->assertTrue(!str_contains($viewProc['stdout'], 'name="old_pin"'), 'Setelah reset, halaman PIN ' . $case['role'] . ' tidak boleh meminta old_pin.');

                // 2. Simpan PIN 6 digit baru tanpa old_pin
                $saveCode = sprintf(
                    "\$_SERVER['REQUEST_METHOD'] = 'POST';\n"
                    . "\$_SERVER['REQUEST_URI'] = %s;\n"
                    . "\$_SESSION['user_id'] = %d;\n"
                    . "\$_SESSION['role'] = %s;\n"
                    . "\$_SESSION['user'] = ['id' => %d, 'role' => %s];\n"
                    . "\$_SESSION['_csrf_token'] = 'tok_pin';\n"
                    . "\$_POST = ['_csrf_token' => 'tok_pin', 'pin' => '258369', 'pin_confirmation' => '258369'];\n"
                    . "register_shutdown_function(function () {\n"
                    . "    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')]);\n"
                    . "});\n"
                    . "(new %s())->savePin(new \\Core\\Request(), new \\Core\\Response());\n",
                    var_export($case['save_uri'], true),
                    $userId,
                    var_export($case['role'], true),
                    $userId,
                    var_export($case['role'], true),
                    $case['controller']
                );
                $saveProc = IsolatedPhpRunner::run($saveCode, '.tmp_recreate_save_');
                $saveJson = json_decode(trim($saveProc['stdout']), true);
                $this->assertTrue(!empty($saveJson['success']), 'Simpan PIN baru tanpa old_pin harus berhasil untuk ' . $case['role']);

                $credAfter = (new UserSignatureCredential())->findByUserId($userId);
                $this->assertTrue($credAfter !== null && !empty($credAfter['pin_hash']), 'pin_hash baru harus tersimpan untuk ' . $case['role']);
                $this->assertTrue(password_verify('258369', (string) $credAfter['pin_hash']), 'PIN baru 258369 harus terverifikasi.');
                $this->assertEquals($testSig, $credAfter['signature_image'], 'Spesimen tanda tangan harus tetap utuh setelah buat PIN baru.');
            } finally {
                $this->restoreCredential($userId, $snapshot);
            }
        }
    }

    public function testMasterAdminViewsAndJsRenderResetPinButtonAndModal(): void {
        $renderView = static function (string $viewPath, array $vars): string {
            extract($vars, EXTR_SKIP);
            ob_start();
            require BASE_PATH . '/' . $viewPath;
            return (string) ob_get_clean();
        };

        $mhsHtml = $renderView('app/Views/admin/pengguna-mahasiswa.php', [
            'jurusans' => [['id' => 1, 'name' => 'JTIK', 'code' => 'JTIK', 'is_active' => 1, 'prodi_count' => 1, 'student_count' => 2]],
            'prodis' => [['id' => 2, 'name' => 'Teknik Informatika', 'code' => 'TI', 'degree_level' => 'D4', 'parent_id' => 1, 'is_active' => 1, 'student_count' => 2]],
            'allProdis' => [['id' => 2, 'name' => 'Teknik Informatika', 'code' => 'TI', 'degree_level' => 'D4', 'parent_id' => 1, 'is_active' => 1]],
            'students' => [
                ['id' => 1, 'name' => 'Mhs Punya PIN', 'email' => 'm1@test.ac.id', 'nim_nip' => '111', 'semester' => 5, 'class_name' => 'TI 5A', 'entry_year' => 2023, 'is_active' => 1, 'academic_unit_id' => 2, 'prodi_code' => 'TI', 'has_pin' => true],
                ['id' => 101, 'name' => 'Mhs Belum PIN', 'email' => 'm2@test.ac.id', 'nim_nip' => '222', 'semester' => 5, 'class_name' => 'TI 5A', 'entry_year' => 2023, 'is_active' => 1, 'academic_unit_id' => 2, 'prodi_code' => 'TI', 'has_pin' => false],
            ],
            'pagination' => ['total' => 2, 'page' => 1, 'per_page' => 10, 'pages' => 1],
            'currentJurusanId' => 1,
            'currentProdiId' => 2,
            'selectedJurusan' => ['id' => 1, 'name' => 'JTIK'],
            'selectedProdi' => ['id' => 2, 'name' => 'Teknik Informatika'],
            'currentSearch' => '',
            'currentStatus' => 'semua',
            'currentSemester' => 0,
            'currentClassName' => '',
            'formState' => [],
        ]);

        $this->assertTrue(str_contains($mhsHtml, 'data-reset-pin'), 'Tabel mahasiswa harus merender tombol data-reset-pin.');
        $this->assertTrue(str_contains($mhsHtml, 'title="PIN belum diatur"'), 'Tombol Reset PIN nonaktif harus menampilkan keterangan "PIN belum diatur".');
        $this->assertTrue(str_contains($mhsHtml, 'id="modalResetPin"'), 'Halaman mahasiswa harus memiliki modal konfirmasi #modalResetPin.');
        $this->assertTrue(str_contains($mhsHtml, 'spesimen tanda tangan') && str_contains($mhsHtml, '_csrf_token'), 'Modal Reset PIN harus menegaskan spesimen tanda tangan tetap aman dan menyertakan CSRF.');

        $dosenHtml = $renderView('app/Views/admin/pengguna-dosen.php', [
            'jurusans' => [['id' => 1, 'name' => 'JTIK', 'code' => 'JTIK', 'lecturer_count' => 2]],
            'units' => [['id' => 1, 'name' => 'JTIK', 'code' => 'JTIK', 'type' => 'jurusan', 'parent_id' => null, 'has_kajur' => 0, 'kajur_lecturer_id' => 0, 'has_sekjur' => 0, 'sekjur_lecturer_id' => 0, 'has_kaprodi' => 0, 'kaprodi_lecturer_id' => 0]],
            'users' => [
                ['id' => 3, 'name' => 'Dosen Punya PIN', 'email' => 'd1@test.ac.id', 'nim_nip' => '333', 'nidn' => '444', 'unit_name' => 'JTIK', 'position' => '', 'is_active' => 1, 'academic_unit_id' => 1, 'lecturer_id' => 1, 'has_pin' => true],
                ['id' => 4, 'name' => 'Dosen Belum PIN', 'email' => 'd2@test.ac.id', 'nim_nip' => '555', 'nidn' => '666', 'unit_name' => 'JTIK', 'position' => '', 'is_active' => 1, 'academic_unit_id' => 1, 'lecturer_id' => 2, 'has_pin' => false],
            ],
            'pagination' => ['total' => 2, 'page' => 1, 'per_page' => 10, 'pages' => 1],
            'currentJurusanId' => 1,
            'selectedJurusan' => ['id' => 1, 'name' => 'JTIK'],
            'currentSearch' => '',
            'currentStatus' => 'semua',
            'formState' => [],
        ]);

        $this->assertTrue(str_contains($dosenHtml, 'data-reset-pin'), 'Tabel dosen harus merender tombol data-reset-pin.');
        $this->assertTrue(str_contains($dosenHtml, 'title="PIN belum diatur"'), 'Tabel dosen harus menampilkan keterangan "PIN belum diatur" untuk dosen tanpa PIN.');
        $this->assertTrue(str_contains($dosenHtml, 'id="modalResetPin"'), 'Halaman dosen harus memiliki modal konfirmasi #modalResetPin.');

        $staffView = (string) file_get_contents(BASE_PATH . '/app/Views/admin/pengguna-staff.php');
        $this->assertTrue(!str_contains($staffView, 'data-reset-pin') && !str_contains($staffView, 'modalResetPin'), 'Tombol Reset PIN tidak boleh tampil pada manajemen pengguna Staff TU.');

        $adminJs = (string) file_get_contents(BASE_PATH . '/public/js/admin-pengguna.js');
        $this->assertTrue(str_contains($adminJs, 'data-reset-pin') && str_contains($adminJs, '/reset-pin'), 'admin-pengguna.js harus menangani klik [data-reset-pin] dan mengarah ke /reset-pin.');
    }

    public function testPinSettingsViewsRemoveFakeEmailResetAndShowConsistentGuide(): void {
        $renderView = static function (string $viewPath, array $vars): string {
            extract($vars, EXTR_SKIP);
            ob_start();
            require BASE_PATH . '/' . $viewPath;
            return (string) ob_get_clean();
        };

        $expectedGuide = 'Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda.';

        $dosenActive = $renderView('app/Views/dosen/pengaturan/keamanan-pin.php', [
            'user' => ['id' => 3, 'email' => 'dosen@test.ac.id', 'pin_hash' => 'hash'],
            'hasPin' => true,
        ]);
        $this->assertTrue(!str_contains($dosenActive, 'Atur Ulang Lewat Email'), 'Tombol tiruan "Atur Ulang Lewat Email" harus dihapus dari halaman PIN Dosen.');
        $this->assertTrue(!str_contains($dosenActive, 'btn-forgot-pin'), 'ID btn-forgot-pin harus dihapus dari halaman PIN Dosen.');
        $this->assertTrue(str_contains($dosenActive, $expectedGuide), 'Halaman PIN Dosen harus menampilkan panduan lupa PIN konsisten saat PIN aktif.');

        $dosenInactive = $renderView('app/Views/dosen/pengaturan/keamanan-pin.php', [
            'user' => ['id' => 3, 'email' => 'dosen@test.ac.id', 'pin_hash' => null],
            'hasPin' => false,
        ]);
        $this->assertTrue(!str_contains($dosenInactive, $expectedGuide), 'Panduan lupa PIN hanya tampil saat pengguna sudah memiliki PIN aktif.');

        $mhsActive = $renderView('app/Views/mahasiswa/settings/pin.php', [
            'user' => ['id' => 1, 'email' => 'mhs@test.ac.id', 'pin_hash' => 'hash'],
            'hasPin' => true,
        ]);
        $this->assertTrue(str_contains($mhsActive, $expectedGuide), 'Halaman PIN Mahasiswa harus menampilkan panduan lupa PIN konsisten saat PIN aktif.');

        $mhsInactive = $renderView('app/Views/mahasiswa/settings/pin.php', [
            'user' => ['id' => 1, 'email' => 'mhs@test.ac.id', 'pin_hash' => null],
            'hasPin' => false,
        ]);
        $this->assertTrue(!str_contains($mhsInactive, $expectedGuide), 'Panduan lupa PIN Mahasiswa hanya tampil saat PIN aktif.');

        $pengaturanJs = (string) file_get_contents(BASE_PATH . '/public/js/pengaturan.js');
        $this->assertTrue(!str_contains($pengaturanJs, 'btn-forgot-pin'), 'Handler btn-forgot-pin harus dihapus dari public/js/pengaturan.js.');
        $this->assertTrue(!str_contains($pengaturanJs, 'Kode verifikasi reset PIN telah dikirim ke email kampus Anda'), 'Handler alert() palsu reset PIN email harus dihapus dari public/js/pengaturan.js.');
    }

    public function testDosenApproveAndSignAreBlockedWithPinSetupGuidanceWhenPinHashIsNull(): void {
        // Cari dokumen pending ACC (verify) dan TTD (sign) milik dosen dari seed/DB aktif
        $accRow = $this->db->query("
            SELECT das.document_id, das.approver_user_id AS dosen_id
            FROM document_approval_steps das
            JOIN documents d ON d.id = das.document_id
            WHERE das.action_type = 'verify'
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND das.approver_user_id IS NOT NULL
            ORDER BY das.document_id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        $signRow = $this->db->query("
            SELECT das.document_id, das.approver_user_id AS dosen_id
            FROM document_approval_steps das
            JOIN documents d ON d.id = das.document_id
            WHERE das.action_type = 'sign'
              AND das.status = 'pending'
              AND das.step_order = d.current_step
              AND das.approver_user_id IS NOT NULL
            ORDER BY das.document_id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        $this->assertTrue($accRow !== false, 'Harus ada dokumen pending verify (ACC) untuk pengujian.');
        $this->assertTrue($signRow !== false, 'Harus ada dokumen pending sign (TTD) untuk pengujian.');

        $cases = [
            ['mode' => 'acc', 'action' => 'approve', 'doc_id' => (int) $accRow['document_id'], 'dosen_id' => (int) $accRow['dosen_id']],
            ['mode' => 'tanda-tangan', 'action' => 'sign', 'doc_id' => (int) $signRow['document_id'], 'dosen_id' => (int) $signRow['dosen_id']],
        ];

        foreach ($cases as $case) {
            $dosenId = $case['dosen_id'];
            $docId = $case['doc_id'];
            $snapshot = $this->snapshotCredential($dosenId);

            try {
                $this->db->prepare("
                    INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                    VALUES (:uid, :sig, NULL, NOW())
                    ON CONFLICT (user_id) DO UPDATE
                    SET pin_hash = NULL, updated_at = NOW()
                ")->execute([
                    'uid' => $dosenId,
                    'sig' => $snapshot['signature_image'] ?? 'uploads/signatures/test_dosen.png',
                ]);

                $code = sprintf(
                    "\$_SERVER['REQUEST_METHOD'] = 'POST';\n"
                    . "\$_SERVER['REQUEST_URI'] = '/dosen/perlu-tindakan/%s/%d/tindakan';\n"
                    . "\$_SERVER['HTTP_ACCEPT'] = 'application/json';\n"
                    . "\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';\n"
                    . "\$_SESSION['user_id'] = %d;\n"
                    . "\$_SESSION['role'] = 'dosen';\n"
                    . "\$_SESSION['user'] = ['id' => %d, 'role' => 'dosen'];\n"
                    . "\$_SESSION['_csrf_token'] = 'tok_dosen';\n"
                    . "\$_POST = ['_csrf_token' => 'tok_dosen', 'action' => %s, 'pin' => '999999'];\n"
                    . "ob_start();\n"
                    . "register_shutdown_function(function () {\n"
                    . "    \$body = (string) ob_get_clean();\n"
                    . "    echo json_encode(['status' => http_response_code(), 'body' => \$body]);\n"
                    . "});\n"
                    . "(new \\App\\Controllers\\Dosen\\ActionController())->submitDetailAction(new \\Core\\Request(), new \\Core\\Response(), %s, %s);\n",
                    $case['mode'],
                    $docId,
                    $dosenId,
                    $dosenId,
                    var_export($case['action'], true),
                    var_export($case['mode'], true),
                    var_export((string) $docId, true)
                );

                $proc = IsolatedPhpRunner::run($code, '.tmp_dosen_null_pin_');
                $env = json_decode(trim($proc['stdout']), true);
                $body = is_array($env) ? json_decode((string) ($env['body'] ?? ''), true) : null;

                $this->assertTrue(
                    is_array($body) && ($body['ok'] ?? true) === false,
                    "Aksi {$case['action']} saat pin_hash=NULL wajib ditolak (tidak boleh lolos). Output: " . $proc['stdout']
                );
                $this->assertEquals(422, (int) ($env['status'] ?? 0), "Aksi {$case['action']} saat pin_hash=NULL harus mengembalikan HTTP 422.");
                $this->assertTrue(
                    ($body['pin_not_configured'] ?? false) === true
                    && str_contains(strtolower((string) ($body['error'] ?? '')), 'keamanan pin'),
                    "Aksi {$case['action']} saat pin_hash=NULL harus mengarahkan ke pengaturan Keamanan PIN, bukan error generik. Actual: " . var_export($body, true)
                );
                $this->assertTrue(
                    !str_contains((string) ($body['error'] ?? ''), 'PIN keamanan tanda tangan tidak valid'),
                    "Aksi {$case['action']} tidak boleh mengembalikan error PIN salah generik saat pin_hash=NULL."
                );
            } finally {
                $this->restoreCredential($dosenId, $snapshot);
            }
        }

        // Cek tampilan detail.php saat pin_hash = NULL (mode tanda_tangan & acc)
        $renderView = static function (string $viewPath, array $vars): string {
            extract($vars, EXTR_SKIP);
            ob_start();
            require BASE_PATH . '/' . $viewPath;
            return (string) ob_get_clean();
        };

        foreach (['tanda_tangan', 'acc'] as $mode) {
            $html = $renderView('app/Views/dosen/perlu-tindakan/detail.php', [
                'user' => ['id' => 3, 'name' => 'Dr. Dosen', 'pin_hash' => null, 'position' => 'Kaprodi TI'],
                'mode' => $mode,
                'modeLabel' => $mode === 'acc' ? 'Perlu ACC' : 'Perlu Tanda Tangani',
                'listUrl' => '/dosen/beranda',
                'fileUrl' => '/dosen/perlu-tindakan/tanda-tangan/1/file',
                'document' => [
                    'id' => 1,
                    'title' => 'Surat Uji',
                    'code' => 'DOC-001',
                    'applicant' => 'Mahasiswa Uji',
                    'applicant_name' => 'Mahasiswa Uji',
                    'applicant_meta' => '12345 · TI 5A',
                    'submitted_date' => '07 Des 2026',
                    'doc_type' => 'Surat Keterangan',
                    'status' => 'Menunggu',
                    'status_label' => 'Menunggu',
                    'checked_by' => 'Admin Prodi',
                    'review_scope' => 'prodi',
                    'notes' => '',
                    'timeline' => [],
                ],
                'history' => [],
            ]);
            $this->assertTrue(
                str_contains($html, '/dosen/pengaturan/keamanan-pin') && str_contains(strtolower($html), 'belum diatur'),
                "Tampilan detail penindakan Dosen mode {$mode} harus menampilkan arahan pengaturan PIN saat pin_hash=NULL."
            );
        }
    }
}
