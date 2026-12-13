<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\UserSignatureCredential;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian regresi deduplikasi Pengaturan Kredensial Penandatanganan
 * untuk peran Mahasiswa dan Dosen (spesimen tanda tangan dan PIN keamanan 6 digit).
 */
class SigningCredentialSettingsDeduplicationTest {
    private const TINY_VALID_PNG_DATA_URL = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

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
        $methods = [
            'testControllersAndViewsShareDeduplicatedComponents',
            'testSignatureAndPinViewsRenderRoleSpecificContext',
            'testSignatureSaveAndDeletePreserveRoleContractsForMahasiswaAndDosen',
            'testPinValidationUpdateAndSeedCompatibilityForMahasiswaAndDosen',
        ];

        $results = [];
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

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected: ' . var_export($expected, true) . ', actual: ' . var_export($actual, true) . ')'
            );
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotCredential(int $userId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM user_signature_credentials WHERE user_id = :uid LIMIT 1');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed>|null $snapshot
     */
    private function restoreCredential(int $userId, ?array $snapshot): void {
        if ($snapshot === null) {
            $this->db->prepare('DELETE FROM user_signature_credentials WHERE user_id = :uid')->execute(['uid' => $userId]);
            return;
        }

        $this->db->prepare('
            INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at)
            VALUES (:uid, :sig, :pin, :created_at, :updated_at)
            ON CONFLICT (user_id) DO UPDATE
            SET signature_image = EXCLUDED.signature_image,
                pin_hash = EXCLUDED.pin_hash,
                updated_at = EXCLUDED.updated_at
        ')->execute([
            'uid'        => $userId,
            'sig'        => $snapshot['signature_image'] ?? null,
            'pin'        => $snapshot['pin_hash'] ?? null,
            'created_at' => $snapshot['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at' => $snapshot['updated_at'] ?? date('Y-m-d H:i:s'),
        ]);
    }

    private function deleteAuditLogsAfter(int $maxIdBefore, int $userId): void {
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $stmt = $this->db->prepare('DELETE FROM audit_logs WHERE id > :max_id AND user_id = :uid');
            $stmt->execute([
                'max_id' => $maxIdBefore,
                'uid'    => $userId,
            ]);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
    }

    private function findActiveUserIdByRole(string $role): int {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE role = :role AND is_active = 1 ORDER BY id ASC LIMIT 1');
        $stmt->execute(['role' => $role]);
        $userId = (int) $stmt->fetchColumn();
        $this->assertTrue($userId > 0, "Harus ada pengguna aktif dengan peran {$role}.");

        return $userId;
    }

    public function testControllersAndViewsShareDeduplicatedComponents(): void {
        $baseClass = '\\App\\Controllers\\BaseSigningCredentialSettingsController';
        $this->assertTrue(class_exists($baseClass), 'BaseSigningCredentialSettingsController harus tersedia sebagai controller dasar bersama.');

        $this->assertTrue(
            is_subclass_of('\\App\\Controllers\\SettingsController', $baseClass),
            'SettingsController Mahasiswa harus mewarisi BaseSigningCredentialSettingsController.'
        );
        $this->assertTrue(
            is_subclass_of('\\App\\Controllers\\Dosen\\SettingsController', $baseClass),
            'Dosen\\SettingsController harus mewarisi BaseSigningCredentialSettingsController.'
        );

        foreach (['signature', 'saveSignature', 'deleteSignature', 'pin', 'savePin'] as $methodName) {
            $mhsMethod = new \ReflectionMethod('\\App\\Controllers\\SettingsController', $methodName);
            $dsnMethod = new \ReflectionMethod('\\App\\Controllers\\Dosen\\SettingsController', $methodName);
            $this->assertEquals(
                'App\\Controllers\\BaseSigningCredentialSettingsController',
                $mhsMethod->getDeclaringClass()->getName(),
                "Method {$methodName} pada SettingsController Mahasiswa harus dideklarasikan di base controller bersama."
            );
            $this->assertEquals(
                'App\\Controllers\\BaseSigningCredentialSettingsController',
                $dsnMethod->getDeclaringClass()->getName(),
                "Method {$methodName} pada Dosen\\SettingsController harus dideklarasikan di base controller bersama."
            );
        }

        $sharedSignaturePartial = BASE_PATH . '/app/Views/components/signing-credential-signature.php';
        $sharedPinPartial = BASE_PATH . '/app/Views/components/signing-credential-pin.php';
        $this->assertTrue(is_file($sharedSignaturePartial), 'Partial tampilan spesimen tanda tangan bersama harus ada.');
        $this->assertTrue(is_file($sharedPinPartial), 'Partial tampilan keamanan PIN bersama harus ada.');

        $mhsSigView = (string) file_get_contents(BASE_PATH . '/app/Views/mahasiswa/settings/signature.php');
        $dsnSigView = (string) file_get_contents(BASE_PATH . '/app/Views/dosen/pengaturan/tanda-tangan.php');
        $mhsPinView = (string) file_get_contents(BASE_PATH . '/app/Views/mahasiswa/settings/pin.php');
        $dsnPinView = (string) file_get_contents(BASE_PATH . '/app/Views/dosen/pengaturan/keamanan-pin.php');

        $this->assertTrue(
            str_contains($mhsSigView, 'signing-credential-signature.php') && str_contains($dsnSigView, 'signing-credential-signature.php'),
            'View spesimen tanda tangan Mahasiswa dan Dosen harus menyertakan partial bersama.'
        );
        $this->assertTrue(
            str_contains($mhsPinView, 'signing-credential-pin.php') && str_contains($dsnPinView, 'signing-credential-pin.php'),
            'View keamanan PIN Mahasiswa dan Dosen harus menyertakan partial bersama.'
        );
    }

    public function testSignatureAndPinViewsRenderRoleSpecificContext(): void {
        $renderView = static function (string $relativePath, array $vars): string {
            extract($vars, EXTR_SKIP);
            ob_start();
            include BASE_PATH . '/' . $relativePath;
            return (string) ob_get_clean();
        };

        $mhsUser = [
            'id' => 1,
            'name' => 'Aulia Rahma',
            'nim_nip' => '2307411001',
            'signature_image' => 'uploads/signatures/sample_mhs.png',
            'pin_hash' => 'hash_mhs',
        ];
        $dsnUser = [
            'id' => 3,
            'name' => 'Dr. Budi Santoso',
            'nip' => '198001012005011001',
            'signature_image' => 'uploads/signatures/sample_dsn.png',
            'pin_hash' => 'hash_dsn',
        ];

        $mhsSigHtml = $renderView('app/Views/mahasiswa/settings/signature.php', [
            'user' => $mhsUser,
            'hasSignature' => true,
            'hasPin' => true,
            'lastChangedDate' => '12 Des 2026',
        ]);
        $this->assertTrue(str_contains($mhsSigHtml, 'Atur tanda tangan yang dipakai saat Anda menandatangani dokumen sendiri.'), 'Subtitle tanda tangan Mahasiswa harus sesuai.');
        $this->assertTrue(str_contains($mhsSigHtml, '/settings/signature/save'), 'Action form tanda tangan Mahasiswa harus mengarah ke /settings/signature/save.');
        $this->assertTrue(str_contains($mhsSigHtml, '/dashboard'), 'Tombol batal tanda tangan Mahasiswa harus mengarah ke /dashboard.');
        $this->assertTrue(str_contains($mhsSigHtml, 'tanda-tangan-aulia.png'), 'Placeholder nama berkas Mahasiswa harus dipertahankan.');
        $this->assertTrue(!str_contains($mhsSigHtml, 'sig-doc-caption'), 'Pratinjau dokumen Mahasiswa tidak boleh menambahkan caption khusus Dosen.');

        $dsnSigHtml = $renderView('app/Views/dosen/pengaturan/tanda-tangan.php', [
            'user' => $dsnUser,
            'hasSignature' => true,
            'hasPin' => true,
            'lastChangedDate' => '12 Des 2026',
        ]);
        $this->assertTrue(str_contains($dsnSigHtml, 'Atur tanda tangan yang dipakai saat Anda menandatangani dokumen resmi maupun dokumen mandiri.'), 'Subtitle tanda tangan Dosen harus sesuai.');
        $this->assertTrue(str_contains($dsnSigHtml, '/dosen/pengaturan/tanda-tangan/save'), 'Action form tanda tangan Dosen harus mengarah ke /dosen/pengaturan/tanda-tangan/save.');
        $this->assertTrue(str_contains($dsnSigHtml, '/dosen/beranda'), 'Tombol batal tanda tangan Dosen harus mengarah ke /dosen/beranda.');
        $this->assertTrue(str_contains($dsnSigHtml, '198001012005011001'), 'Fallback NIP Dosen harus tampil pada pratinjau dokumen.');
        $this->assertTrue(str_contains($dsnSigHtml, 'Nama dan tanggal dapat ditampilkan di bawah tanda tangan.'), 'Caption pratinjau dokumen Dosen harus dipertahankan.');

        $mhsPinHtml = $renderView('app/Views/mahasiswa/settings/pin.php', [
            'user' => $mhsUser,
            'hasPin' => true,
            'lastChangedDate' => '12 Des 2026',
            'oldPinError' => 'PIN tidak sesuai.',
        ]);
        $this->assertTrue(str_contains($mhsPinHtml, '/settings/pin/save'), 'Action form PIN Mahasiswa harus mengarah ke /settings/pin/save.');
        $this->assertTrue(str_contains($mhsPinHtml, '/dashboard'), 'Tombol batal PIN Mahasiswa harus mengarah ke /dashboard.');
        $this->assertTrue(str_contains($mhsPinHtml, 'PIN tidak sesuai.'), 'Pesan galat old_pin_error Mahasiswa harus tampil.');

        $dsnPinHtml = $renderView('app/Views/dosen/pengaturan/keamanan-pin.php', [
            'user' => $dsnUser,
            'hasPin' => false,
            'lastChangedDate' => '-',
            'oldPinError' => null,
        ]);
        $this->assertTrue(str_contains($dsnPinHtml, '/dosen/pengaturan/keamanan-pin/save'), 'Action form PIN Dosen harus mengarah ke /dosen/pengaturan/keamanan-pin/save.');
        $this->assertTrue(str_contains($dsnPinHtml, '/dosen/beranda'), 'Tombol batal PIN Dosen harus mengarah ke /dosen/beranda.');
        $this->assertTrue(str_contains($dsnPinHtml, 'Buat PIN baru'), 'Halaman PIN Dosen tanpa PIN harus menampilkan mode Buat PIN baru.');
    }

    public function testSignatureSaveAndDeletePreserveRoleContractsForMahasiswaAndDosen(): void {
        $cases = [
            [
                'role'                  => 'mahasiswa',
                'user_id'               => $this->findActiveUserIdByRole('mahasiswa'),
                'controller'            => '\\App\\Controllers\\SettingsController',
                'expected_route'        => '/settings/signature',
                'expected_file_prefix'  => 'uploads/signatures/sig_',
                'excluded_file_prefix'  => 'uploads/signatures/sig_dosen_',
                'expected_save_flash'   => 'Spesimen tanda tangan digital berhasil disimpan!',
                'expected_save_audit'   => 'settings.signature_updated',
                'expected_delete_audit' => 'settings.signature_deleted',
            ],
            [
                'role'                  => 'dosen',
                'user_id'               => $this->findActiveUserIdByRole('dosen'),
                'controller'            => '\\App\\Controllers\\Dosen\\SettingsController',
                'expected_route'        => '/dosen/pengaturan/tanda-tangan',
                'expected_file_prefix'  => 'uploads/signatures/sig_dosen_',
                'excluded_file_prefix'  => '',
                'expected_save_flash'   => 'Spesimen tanda tangan digital dosen berhasil disimpan!',
                'expected_save_audit'   => 'dosen.settings.signature_updated',
                'expected_delete_audit' => 'dosen.settings.signature_deleted',
            ],
        ];

        $credModel = new UserSignatureCredential();

        foreach ($cases as $case) {
            $userId = $case['user_id'];
            $snapshot = $this->snapshotCredential($userId);
            $maxAuditId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
            $createdSignatureRelative = null;

            try {
                // Pastikan tidak menghapus berkas spesimen asli saat uji tulis sementara
                $this->db->prepare('
                    INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                    VALUES (:uid, NULL, :pin, NOW())
                    ON CONFLICT (user_id) DO UPDATE SET signature_image = NULL, updated_at = NOW()
                ')->execute([
                    'uid' => $userId,
                    'pin' => $snapshot['pin_hash'] ?? password_hash('258369', PASSWORD_BCRYPT),
                ]);

                // 1. CSRF gagal harus ditolak
                $csrfFail = $this->runControllerAction($case['controller'], 'saveSignature', $userId, $case['role'], [
                    '_csrf_token'      => 'invalid_token',
                    'signature_method' => 'canvas',
                    'signature_data'   => self::TINY_VALID_PNG_DATA_URL,
                ]);
                $this->assertEquals('Validasi keamanan gagal. Silakan coba kembali.', $csrfFail['flash']['danger'] ?? null, 'CSRF tidak valid harus ditolak untuk ' . $case['role']);

                // 2. Simpan spesimen valid via kanvas
                $saveOut = $this->runControllerAction($case['controller'], 'saveSignature', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'signature_method' => 'canvas',
                    'signature_data'   => self::TINY_VALID_PNG_DATA_URL,
                ]);
                $this->assertEquals($case['expected_save_flash'], $saveOut['flash']['success'] ?? null, 'Pesan flash sukses simpan spesimen harus sesuai peran ' . $case['role']);
                $this->assertTrue(empty($saveOut['session_has_password']), 'Sesi pengguna setelah simpan spesimen tidak boleh menyimpan password hash.');
                $this->assertTrue(($saveOut['session_has_signature'] ?? false) === true, 'Session has_signature harus true setelah simpan spesimen.');

                $credAfterSave = $credModel->findByUserId($userId);
                $createdSignatureRelative = is_array($credAfterSave) ? (string) ($credAfterSave['signature_image'] ?? '') : '';
                $this->assertTrue(
                    str_starts_with($createdSignatureRelative, $case['expected_file_prefix']),
                    "Path spesimen {$case['role']} harus diawali {$case['expected_file_prefix']}, didapat: {$createdSignatureRelative}"
                );
                if ($case['excluded_file_prefix'] !== '') {
                    $this->assertTrue(
                        !str_starts_with($createdSignatureRelative, $case['excluded_file_prefix']),
                        "Path spesimen Mahasiswa tidak boleh memakai prefix Dosen: {$createdSignatureRelative}"
                    );
                }
                $this->assertTrue(
                    is_file(BASE_PATH . '/public/' . ltrim($createdSignatureRelative, '/')),
                    'Berkas gambar spesimen hasil kanvas harus tersimpan di disk.'
                );

                $saveAuditStmt = $this->db->prepare('SELECT action FROM audit_logs WHERE id > :max_id AND user_id = :uid AND action = :action LIMIT 1');
                $saveAuditStmt->execute([
                    'max_id' => $maxAuditId,
                    'uid'    => $userId,
                    'action' => $case['expected_save_audit'],
                ]);
                $this->assertEquals($case['expected_save_audit'], $saveAuditStmt->fetchColumn(), 'Log audit simpan spesimen harus tercatat untuk ' . $case['role']);

                // 3. Hapus spesimen
                $delOut = $this->runControllerAction($case['controller'], 'deleteSignature', $userId, $case['role'], [
                    '_csrf_token' => 'valid_tok',
                ]);
                $this->assertEquals('Spesimen tanda tangan berhasil dihapus.', $delOut['flash']['success'] ?? null, 'Pesan flash hapus spesimen harus konsisten untuk ' . $case['role']);
                $this->assertTrue(empty($delOut['session_has_password']), 'Sesi pengguna setelah hapus spesimen tidak boleh menyimpan password hash.');
                $this->assertTrue(($delOut['session_has_signature'] ?? true) === false, 'Session has_signature harus false setelah hapus spesimen.');
                $this->assertTrue(
                    !is_file(BASE_PATH . '/public/' . ltrim($createdSignatureRelative, '/')),
                    'Berkas fisik spesimen harus terhapus dari disk saat deleteSignature().'
                );

                $credAfterDel = $credModel->findByUserId($userId);
                $this->assertTrue(
                    $credAfterDel !== null && empty($credAfterDel['signature_image']),
                    'Kolom signature_image harus kosong setelah deleteSignature().'
                );

                $delAuditStmt = $this->db->prepare('SELECT action FROM audit_logs WHERE id > :max_id AND user_id = :uid AND action = :action LIMIT 1');
                $delAuditStmt->execute([
                    'max_id' => $maxAuditId,
                    'uid'    => $userId,
                    'action' => $case['expected_delete_audit'],
                ]);
                $this->assertEquals($case['expected_delete_audit'], $delAuditStmt->fetchColumn(), 'Log audit hapus spesimen harus tercatat untuk ' . $case['role']);
            } finally {
                if ($createdSignatureRelative !== null && $createdSignatureRelative !== '') {
                    $absPath = BASE_PATH . '/public/' . ltrim($createdSignatureRelative, '/');
                    if (is_file($absPath)) {
                        @unlink($absPath);
                    }
                }
                $this->restoreCredential($userId, $snapshot);
                $this->deleteAuditLogsAfter($maxAuditId, $userId);
            }
        }
    }

    public function testPinValidationUpdateAndSeedCompatibilityForMahasiswaAndDosen(): void {
        $cases = [
            [
                'role'               => 'mahasiswa',
                'user_id'            => $this->findActiveUserIdByRole('mahasiswa'),
                'controller'         => '\\App\\Controllers\\SettingsController',
                'expected_pin_audit' => 'settings.pin_updated',
            ],
            [
                'role'               => 'dosen',
                'user_id'            => $this->findActiveUserIdByRole('dosen'),
                'controller'         => '\\App\\Controllers\\Dosen\\SettingsController',
                'expected_pin_audit' => 'dosen.settings.pin_updated',
            ],
        ];

        $credModel = new UserSignatureCredential();

        foreach ($cases as $case) {
            $userId = $case['user_id'];
            $snapshot = $this->snapshotCredential($userId);
            $maxAuditId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();

            try {
                // Set hash kompatibilitas seed (bcrypt dari 'password123' yang menerima old_pin '123456')
                $this->db->prepare('
                    INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
                    VALUES (:uid, :sig, :pin, NOW())
                    ON CONFLICT (user_id) DO UPDATE SET pin_hash = EXCLUDED.pin_hash, updated_at = NOW()
                ')->execute([
                    'uid' => $userId,
                    'sig' => $snapshot['signature_image'] ?? null,
                    'pin' => password_hash('password123', PASSWORD_BCRYPT),
                ]);

                // 1. PIN lama salah -> old_pin_error
                $wrongOld = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '999888',
                    'pin'              => '246810',
                    'pin_confirmation' => '246810',
                ]);
                $this->assertEquals('PIN tidak sesuai.', $wrongOld['flash']['old_pin_error'] ?? null, 'PIN lama salah harus mengisi flash old_pin_error untuk ' . $case['role']);

                // 2. Format bukan 6 digit -> danger
                $badFormat = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '123456',
                    'pin'              => '12ab56',
                    'pin_confirmation' => '12ab56',
                ]);
                $this->assertEquals('PIN baru harus terdiri dari tepat 6 digit angka numerik (0–9).', $badFormat['flash']['danger'] ?? null, 'Format PIN bukan 6 digit harus ditolak untuk ' . $case['role']);

                // 3. Konfirmasi tidak cocok -> danger
                $mismatch = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '123456',
                    'pin'              => '246810',
                    'pin_confirmation' => '246811',
                ]);
                $this->assertEquals('Konfirmasi PIN tidak cocok dengan PIN baru.', $mismatch['flash']['danger'] ?? null, 'Konfirmasi PIN tidak cocok harus ditolak untuk ' . $case['role']);

                // 4. PIN berulang trivial -> warning
                $trivial = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '123456',
                    'pin'              => '111111',
                    'pin_confirmation' => '111111',
                ]);
                $this->assertEquals('PIN terlalu mudah ditebak. Silakan gunakan kombinasi angka yang lebih aman.', $trivial['flash']['warning'] ?? null, 'PIN trivial 111111 harus ditolak untuk ' . $case['role']);

                // 5. PIN baru sama dengan PIN lama (123456 vs seed hash) -> warning
                $samePin = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '123456',
                    'pin'              => '123456',
                    'pin_confirmation' => '123456',
                ]);
                $this->assertEquals('PIN baru tidak boleh sama dengan PIN saat ini.', $samePin['flash']['warning'] ?? null, 'PIN baru sama dengan PIN saat ini harus ditolak untuk ' . $case['role']);

                // 6. Pembaruan PIN valid memakai kompatibilitas seed old_pin='123456'
                $updated = $this->runControllerAction($case['controller'], 'savePin', $userId, $case['role'], [
                    '_csrf_token'      => 'valid_tok',
                    'old_pin'          => '123456',
                    'pin'              => '246810',
                    'pin_confirmation' => '246810',
                ]);
                $this->assertEquals('PIN keamanan 6-digit Anda berhasil diperbarui!', $updated['flash']['success'] ?? null, 'Pembaruan PIN valid harus sukses untuk ' . $case['role']);
                $this->assertTrue(empty($updated['session_has_password']), 'savePin() tidak boleh menyimpan password hash ke $_SESSION[user] untuk ' . $case['role']);
                $this->assertTrue(($updated['session_has_pin'] ?? false) === true, 'Session has_pin harus true setelah savePin().');

                $credAfter = $credModel->findByUserId($userId);
                $this->assertTrue(
                    $credAfter !== null && password_verify('246810', (string) ($credAfter['pin_hash'] ?? '')),
                    'Hash PIN baru 246810 harus tersimpan di user_signature_credentials.'
                );

                $pinAuditStmt = $this->db->prepare('SELECT action FROM audit_logs WHERE id > :max_id AND user_id = :uid AND action = :action LIMIT 1');
                $pinAuditStmt->execute([
                    'max_id' => $maxAuditId,
                    'uid'    => $userId,
                    'action' => $case['expected_pin_audit'],
                ]);
                $this->assertEquals($case['expected_pin_audit'], $pinAuditStmt->fetchColumn(), 'Log audit pembaruan PIN harus tercatat untuk ' . $case['role']);
            } finally {
                $this->restoreCredential($userId, $snapshot);
                $this->deleteAuditLogsAfter($maxAuditId, $userId);
            }
        }
    }

    /**
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private function runControllerAction(string $controllerClass, string $method, int $userId, string $role, array $post): array {
        $php = sprintf(
            "\$_SERVER['REQUEST_METHOD'] = 'POST';\n"
            . "\$_SESSION['user_id'] = %d;\n"
            . "\$_SESSION['role'] = %s;\n"
            . "\$_SESSION['user'] = ['id' => %d, 'role' => %s, 'password' => 'should_be_stripped'];\n"
            . "\$_SESSION['_csrf_token'] = 'valid_tok';\n"
            . "\$_POST = %s;\n"
            . "register_shutdown_function(function () {\n"
            . "    \$sessionUser = \$_SESSION['user'] ?? [];\n"
            . "    echo json_encode([\n"
            . "        'flash' => \$_SESSION['flash'] ?? [],\n"
            . "        'session_has_password' => is_array(\$sessionUser) && array_key_exists('password', \$sessionUser),\n"
            . "        'session_has_signature' => \$_SESSION['has_signature'] ?? null,\n"
            . "        'session_has_pin' => \$_SESSION['has_pin'] ?? null,\n"
            . "    ]);\n"
            . "});\n"
            . "(new %s())->%s(new \\Core\\Request(), new \\Core\\Response());\n",
            $userId,
            var_export($role, true),
            $userId,
            var_export($role, true),
            var_export($post, true),
            $controllerClass,
            $method
        );

        $res = IsolatedPhpRunner::run($php, '.tmp_cred_settings_');
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Gagal membaca respons JSON proses uji: ' . $res['stdout'] . ' ' . $res['stderr']);
        }

        return $decoded;
    }
}
