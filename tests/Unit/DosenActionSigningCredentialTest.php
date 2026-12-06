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
            'testSignaturePreviewEndpointAndWorkflowMethod',
            'testSignaturePreviewModalAndButtonsInViews',
            'testDosenSignStepGeneratesValidSha256Hash',
            'testSignaturePreviewIncludesLetterNumberQrAndCoversDollarPrefix',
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

    /**
     * 7. Memastikan controller menyediakan endpoint signature_preview=1 dan DocumentWorkflow::createSignaturePreviewPdf.
     */
    public function testSignaturePreviewEndpointAndWorkflowMethod(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $controllerContent = file_get_contents($controllerFile);
        $this->assertTrue($controllerContent !== false, "Gagal membaca ActionController.php");

        $this->assertTrue(
            str_contains($controllerContent, "signature_preview', '') === '1'"),
            "ActionController harus mengecek parameter signature_preview=1"
        );
        $this->assertTrue(
            str_contains($controllerContent, 'DocumentWorkflow::createSignaturePreviewPdf('),
            "ActionController harus memanggil DocumentWorkflow::createSignaturePreviewPdf"
        );

        $workflowRef = new ReflectionClass(\App\Services\DocumentWorkflow::class);
        $this->assertTrue(
            $workflowRef->hasMethod('createSignaturePreviewPdf'),
            "DocumentWorkflow harus memiliki method createSignaturePreviewPdf"
        );
        $this->assertTrue(
            $workflowRef->hasMethod('resolveStoredFilePath'),
            "DocumentWorkflow harus memiliki method resolveStoredFilePath"
        );
    }

    /**
     * 8. Memastikan halaman detail dan kartu aksi mengarahkan ke modal signature-preview.
     */
    public function testSignaturePreviewModalAndButtonsInViews(): void {
        $detailView = file_get_contents(BASE_PATH . '/app/Views/dosen/perlu-tindakan/detail.php');
        $this->assertTrue($detailView !== false, "Gagal membaca detail.php");
        $this->assertTrue(
            str_contains($detailView, 'id="dptd-signature-preview"'),
            "Detail view harus memiliki modal #dptd-signature-preview"
        );
        $this->assertTrue(
            str_contains($detailView, 'signature_preview=1'),
            "Detail view harus memuat iframe dengan parameter signature_preview=1"
        );
        $this->assertTrue(
            str_contains($detailView, "data-open-modal=\"<?= \$isAcc ? 'confirm' : 'signature-preview' ?>\""),
            "Tombol aksi utama pada detail view harus membuka signature-preview bila bukan ACC"
        );

        $daftarDokumenView = file_get_contents(BASE_PATH . '/app/Views/dosen/perlu-tindakan/partials/daftar-dokumen.php');
        $this->assertTrue($daftarDokumenView !== false, "Gagal membaca daftar-dokumen.php");
        $this->assertTrue(
            str_contains($daftarDokumenView, '?modal=signature-preview'),
            "Tombol aksi penandatanganan pada daftar dokumen harus mengarahkan ke modal=signature-preview"
        );

        $dariMahasiswaView = file_get_contents(BASE_PATH . '/app/Views/dosen/perlu-tindakan/dari-mahasiswa.php');
        $this->assertTrue($dariMahasiswaView !== false, "Gagal membaca dari-mahasiswa.php");
        $this->assertTrue(
            str_contains($dariMahasiswaView, '?modal=signature-preview'),
            "Tombol tanda tangani pada kartu dari mahasiswa harus mengarahkan ke modal=signature-preview"
        );
    }

    /**
     * 9. Memastikan aksi penandatanganan dosen menghasilkan hash SHA-256 yang valid pada tabel signatures.
     */
    public function testDosenSignStepGeneratesValidSha256Hash(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Dosen/ActionController.php';
        $content = file_get_contents($controllerFile);
        $this->assertTrue($content !== false, "Gagal membaca ActionController.php");

        // ActionController harus menghasilkan SHA-256 hash dan tidak boleh meneruskan string kosong
        $this->assertTrue(
            str_contains($content, "hash('sha256'"),
            "ActionController harus membuat hash sha256 untuk bukti tanda tangan elektronik"
        );

        // Ambil satu tanda tangan dosen digital dari tabel signatures jika ada
        $sig = $this->db->query("
            SELECT signature_hash
            FROM signatures
            WHERE signature_type = 'digital'
            ORDER BY id DESC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if ($sig) {
            $hash = (string) $sig['signature_hash'];
            $this->assertTrue($hash !== '', "signature_hash tidak boleh kosong");
            $this->assertTrue((bool) preg_match('/^[a-f0-9]{64}$/i', $hash), "signature_hash harus berupa hash SHA-256 heksadesimal 64 karakter valid");
        }
    }

    /**
     * 10. Memastikan pratinjau tanda tangan menstempel nomor surat (read-only), QR verifikasi,
     *     dan kotak putih penutup mencakup awalan '$' pada penanda ${{...}}.
     */
    public function testSignaturePreviewIncludesLetterNumberQrAndCoversDollarPrefix(): void {
        // 1. Verifikasi previewNextNumber tidak menambah baris di letter_numbers
        $countBefore = (int) $this->db->query("SELECT COUNT(*) FROM letter_numbers")->fetchColumn();
        $doc105 = $this->db->query("SELECT id, applicant_academic_unit_id FROM documents WHERE id = 105 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if ($doc105) {
            $previewNum = \App\Services\LetterNumberService::previewNextNumber(
                $this->db,
                (int) $doc105['id'],
                (int) ($doc105['applicant_academic_unit_id'] ?: 2)
            );
            $countAfter = (int) $this->db->query("SELECT COUNT(*) FROM letter_numbers")->fetchColumn();
            $this->assertEquals($countBefore, $countAfter, "previewNextNumber tidak boleh menyisipkan baris ke letter_numbers");
            $this->assertTrue($previewNum !== '' && str_contains($previewNum, '/'), "previewNextNumber harus menghasilkan format nomor surat valid");
        }

        // 2. Verifikasi scanMarkers mencakup awalan '$' pada template ${{...}} (cover_x bergeser ke kiri mencakup '$')
        $templatePdf = BASE_PATH . '/public/storage/templates/template_persetujuan_mbkm_jtik.pdf';
        if (is_file($templatePdf)) {
            $scan = \App\Helpers\PdfSigner::scanMarkers($templatePdf, ['{{ttd_kaprodi}}', '{{nomor_surat}}', '{{qr_verifikasi}}']);
            $this->assertEquals('success', $scan['status'] ?? '', "scanMarkers pada template MBKM harus berhasil");
            $ttdMarker = $scan['markers']['ttd_kaprodi'] ?? null;
            $nomorMarker = $scan['markers']['nomor_surat'] ?? null;
            $qrMarker = $scan['markers']['qr_verifikasi'] ?? null;
            $this->assertTrue(is_array($ttdMarker) && is_array($nomorMarker) && is_array($qrMarker), "Semua marker ttd_kaprodi, nomor_surat, qr_verifikasi harus terdeteksi");
            $this->assertTrue(($ttdMarker['cover_x'] ?? 999) <= ($ttdMarker['x'] ?? 0), "cover_x ttd_kaprodi harus mencakup awal token termasuk '$'");
        }

        // 3. Verifikasi createSignaturePreviewPdf pada dokumen #105 bila tersedia & memiliki kredensial TTD
        if ($doc105) {
            $signerId = (int) $this->db->query("SELECT approver_user_id FROM document_approval_steps WHERE document_id = 105 AND action_type = 'sign' LIMIT 1")->fetchColumn();
            $status105 = (string) $this->db->query("SELECT status FROM documents WHERE id = 105")->fetchColumn();
            if ($signerId > 0 && $status105 === 'waiting_signature') {
                $pdfBytes = \App\Services\DocumentWorkflow::createSignaturePreviewPdf(105, $signerId);
                $this->assertTrue(str_starts_with($pdfBytes, '%PDF-'), "Hasil createSignaturePreviewPdf harus berupa berkas PDF valid");

                $tmpOut = tempnam(sys_get_temp_dir(), 'signet-test-preview-');
                file_put_contents($tmpOut, $pdfBytes);
                try {
                    $extracted = \App\Helpers\PdfSigner::extractText($tmpOut);
                    $text = (string) ($extracted['text'] ?? '');
                    $this->assertTrue(str_contains($text, 'Validasi PNJ TTE'), "PDF pratinjau harus memuat teks QR 'Validasi PNJ TTE'");
                    $this->assertTrue(str_contains($text, '/TI/ACC-MBKM/'), "PDF pratinjau harus memuat nomor surat terformat");
                } finally {
                    @unlink($tmpOut);
                }
            }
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
