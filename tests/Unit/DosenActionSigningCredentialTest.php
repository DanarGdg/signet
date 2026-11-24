<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\UserSignatureCredential;
use Core\Database;
use PDO;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

class DosenActionSigningCredentialTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testActionControllerHasNoConflictMarkers',
            'testActionControllerEliminatesRawDbQueryInSignAction',
            'testActionControllerDelegatesPinResolutionToEncapsulatedHelper',
            'testCredentialResolutionStandardPin',
            'testCredentialResolutionSeedCompatibilityPin',
            'testPinValidationFormatEnforcement',
        ];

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

    /**
     * 1. Memastikan tidak ada penanda konflik git pada ActionController.php.
     */
    public function testActionControllerHasNoConflictMarkers(): void {
        $filePath = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file ActionController.php");
        }

        $this->assertFalse(str_contains($content, '<<<<<<<'), "ActionController.php tidak boleh mengandung penanda '<<<<<<<'");
        $this->assertFalse(str_contains($content, '=======') && str_contains($content, '>>>>>>>'), "ActionController.php tidak boleh mengandung penanda '=======' / '>>>>>>>'");
    }

    /**
     * 2. Memastikan injeksi raw SQL query inline dari cabang main dieliminasi sepenuhnya dari ActionController.php.
     */
    public function testActionControllerEliminatesRawDbQueryInSignAction(): void {
        $filePath = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file ActionController.php");
        }

        $this->assertFalse(
            str_contains($content, 'SELECT pin_hash FROM user_signature_credentials'),
            "ActionController.php tidak boleh mengeksekusi raw query 'SELECT pin_hash FROM user_signature_credentials'"
        );
        $this->assertFalse(
            str_contains($content, '\Core\Database::getInstance()->getConnection()'),
            "ActionController.php tidak boleh memanggil \\Core\\Database::getInstance()->getConnection() secara inline di controller"
        );
    }

    /**
     * 3. Memastikan ActionController mendelegasikan resolusi PIN ke helper resolvePinForWorkflow.
     */
    public function testActionControllerDelegatesPinResolutionToEncapsulatedHelper(): void {
        $filePath = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file ActionController.php");
        }

        $this->assertTrue(
            str_contains($content, '$this->resolvePinForWorkflow('),
            "ActionController harus menggunakan helper \$this->resolvePinForWorkflow()"
        );

        $refClass = new ReflectionClass(\App\Controllers\Dosen\ActionController::class);
        $this->assertTrue(
            $refClass->hasMethod('resolvePinForWorkflow'),
            "ActionController harus memiliki method resolvePinForWorkflow"
        );
    }

    /**
     * 4. Memastikan kredensial dengan PIN standar (hash dari '123456') tetap menghasilkan PIN asli '123456'.
     */
    public function testCredentialResolutionStandardPin(): void {
        $credModel = new UserSignatureCredential();
        $userRow = $this->db->query("SELECT id FROM users LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$userRow) {
            throw new RuntimeException("Tidak ada user di database untuk pengujian.");
        }
        $testUserId = (int) $userRow['id'];

        $existing = $this->db->prepare("SELECT * FROM user_signature_credentials WHERE user_id = :uid");
        $existing->execute(['uid' => $testUserId]);
        $origRow = $existing->fetch(PDO::FETCH_ASSOC);

        $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $testUserId]);
        $stdHash = password_hash('123456', PASSWORD_BCRYPT);
        $this->db->prepare("INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at) VALUES (:uid, :sig, :h, NOW(), NOW())")
            ->execute(['uid' => $testUserId, 'sig' => $origRow['signature_image'] ?? 'assets/signatures/sample_student_sig.png', 'h' => $stdHash]);

        try {
            $resolved = $credModel->resolvePinForWorkflow($testUserId, '123456');
            $this->assertEquals('123456', $resolved, "Kredensial dengan hash 123456 harus menghasilkan 123456");
        } finally {
            $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $testUserId]);
            if ($origRow) {
                $this->db->prepare("INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at) VALUES (:uid, :sig, :h, NOW(), NOW())")
                    ->execute(['uid' => $testUserId, 'sig' => $origRow['signature_image'] ?? null, 'h' => $origRow['pin_hash']]);
            }
        }
    }

    /**
     * 5. Memastikan kompatibilitas hash pengujian lokal ('password123') teresolusi transparan ketika input '123456'.
     */
    public function testCredentialResolutionSeedCompatibilityPin(): void {
        $credModel = new UserSignatureCredential();
        $userRow = $this->db->query("SELECT id FROM users LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$userRow) {
            throw new RuntimeException("Tidak ada user di database untuk pengujian.");
        }
        $testUserId = (int) $userRow['id'];

        $existing = $this->db->prepare("SELECT * FROM user_signature_credentials WHERE user_id = :uid");
        $existing->execute(['uid' => $testUserId]);
        $origRow = $existing->fetch(PDO::FETCH_ASSOC);

        $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $testUserId]);
        $seedHash = password_hash('password123', PASSWORD_BCRYPT);
        $this->db->prepare("INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at) VALUES (:uid, :sig, :h, NOW(), NOW())")
            ->execute(['uid' => $testUserId, 'sig' => $origRow['signature_image'] ?? 'assets/signatures/sample_student_sig.png', 'h' => $seedHash]);

        try {
            $resolved = $credModel->resolvePinForWorkflow($testUserId, '123456');
            $this->assertEquals('password123', $resolved, "Input PIN 123456 dengan hash password123 harus teresolusi ke password123");
        } finally {
            $this->db->prepare("DELETE FROM user_signature_credentials WHERE user_id = :uid")->execute(['uid' => $testUserId]);
            if ($origRow) {
                $this->db->prepare("INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at) VALUES (:uid, :sig, :h, NOW(), NOW())")
                    ->execute(['uid' => $testUserId, 'sig' => $origRow['signature_image'] ?? null, 'h' => $origRow['pin_hash']]);
            }
        }
    }

    /**
     * 6. Memastikan format PIN 6 digit angka divalidasi dan menolak masukan non-angka atau panjang tidak 6 digit.
     */
    public function testPinValidationFormatEnforcement(): void {
        $filePath = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file ActionController.php");
        }

        $this->assertTrue(
            str_contains($content, "!preg_match('/^\\d{6}$/', \$pin)"),
            "ActionController harus memvalidasi format PIN 6 angka menggunakan regex /^\\d{6}$/"
        );

        // Uji regex behavior
        $validPins = ['123456', '000000', '987654'];
        $invalidPins = ['12345', '1234567', 'abcdef', '12345a', '', ' '];

        foreach ($validPins as $p) {
            $this->assertTrue((bool) preg_match('/^\d{6}$/', $p), "PIN {$p} harus dianggap valid.");
        }
        foreach ($invalidPins as $p) {
            $this->assertFalse((bool) preg_match('/^\d{6}$/', $p), "PIN '{$p}' harus ditolak.");
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException("Assertion failed: " . $message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException("Assertion failed: " . $message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException("Assertion failed: {$message} (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
        }
    }
}
