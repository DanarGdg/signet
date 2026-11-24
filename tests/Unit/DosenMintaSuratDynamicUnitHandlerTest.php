<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\MintaSuratController;
use App\Models\AcademicUnit;
use App\Models\PermintaanDosen;
use App\Models\User;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Pemilihan Unit Penangan Dinamis Permintaan Dosen (Minta Surat)
 * Issue 03 - Pemilihan Unit Penangan Dinamis Permintaan Dosen
 */
class DosenMintaSuratDynamicUnitHandlerTest {
    private PDO $db;
    private PermintaanDosen $requestModel;
    private AcademicUnit $unitModel;
    private User $userModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->requestModel = new PermintaanDosen();
        $this->unitModel = new AcademicUnit();
        $this->userModel = new User();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDosenHomebaseDynamicUnitHandlerResolution',
            'testCreateViewRendersDynamicUnitCardsAndIndicators',
            'testControllerValidatesAllowedUnitsAndSignerRoles',
            'testFlashMessageAndOldInputStandardization',
            'testEliminationOfAdminKeuanganResidualRoles',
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
     * Kriteria 1:
     * Dosen dapat memilih unit penangan surat dinas antara Staff TU Jurusan induknya
     * atau Staff TU Program Studi di lingkup homebasenya pada form permintaan.
     */
    public function testDosenHomebaseDynamicUnitHandlerResolution(): void {
        // Dosen Dr. Rina Kartika (ID 7) terafiliasi dengan JTIK (unit 1)
        $dosen = $this->userModel->findProfile(7);
        if (!$dosen) {
            throw new RuntimeException("Akun dosen Dr. Rina Kartika (ID 7) tidak ditemukan.");
        }

        $controller = new MintaSuratController();
        $reflection = new \ReflectionClass($controller);
        if (!$reflection->hasMethod('resolveAvailableDirectedToUnits')) {
            throw new RuntimeException("Method MintaSuratController::resolveAvailableDirectedToUnits() harus didefinisikan.");
        }

        $method = $reflection->getMethod('resolveAvailableDirectedToUnits');
        $method->setAccessible(true);
        $units = $method->invoke($controller, $dosen);

        if (empty($units['jurusan'])) {
            throw new RuntimeException("Unit Jurusan induk harus terisi pada unit penangan.");
        }
        if (empty($units['prodis']) || !is_array($units['prodis'])) {
            throw new RuntimeException("Daftar prodi homebase harus terisi pada unit penangan.");
        }

        // Jurusan harus mengandung nama atau kode jurusan JTIK
        $this->assertTrue(
            str_contains($units['jurusan']['name'], 'Teknik Informatika dan Komputer') || $units['jurusan']['code'] === 'JTIK',
            "Unit Jurusan harus merujuk ke JTIK untuk Dr. Rina Kartika"
        );

        // Seluruh prodi harus merupakan anak dari JTIK (parent_id = 1)
        foreach ($units['prodis'] as $prodi) {
            $this->assertEquals(1, (int) $prodi['parent_id'], "Seluruh pilihan prodi harus berada di bawah JTIK");
        }
    }

    /**
     * Kriteria 2:
     * Indikator visual, sticky bar keterangan tujuan surat, dan modal konfirmasi berhasil sinkron
     * dengan unit penangan yang dipilih.
     */
    public function testCreateViewRendersDynamicUnitCardsAndIndicators(): void {
        $viewPath = BASE_PATH . '/app/Views/dosen/minta-surat/create.php';
        $content = file_get_contents($viewPath);
        if ($content === false) {
            throw new RuntimeException("File create.php tidak dapat dibaca.");
        }

        $this->assertTrue(
            str_contains($content, 'selectUnitHandler('),
            "Fungsi javascript selectUnitHandler harus tersedia"
        );
        $this->assertTrue(
            str_contains($content, 'id="input-directed-to"'),
            "Input hidden directed_to harus memiliki id 'input-directed-to'"
        );
        $this->assertTrue(
            str_contains($content, 'id="sticky-info-text"'),
            "Sticky bar harus memiliki elemen id 'sticky-info-text'"
        );
        $this->assertTrue(
            str_contains($content, 'id="modal-desc-unit"'),
            "Modal konfirmasi harus memiliki elemen id 'modal-desc-unit'"
        );
    }

    /**
     * Kriteria 3:
     * Controller permintaan dosen memvalidasi unit penangan dan format peran penandatangan tanpa memicu error.
     */
    public function testControllerValidatesAllowedUnitsAndSignerRoles(): void {
        $controller = new MintaSuratController();
        $reflection = new \ReflectionClass($controller);
        $validateMethod = $reflection->getMethod('validateDirectedToAndSigner');
        $validateMethod->setAccessible(true);

        // Valid unit dan valid signer
        $dosen = $this->userModel->findProfile(7);
        $validUnit = 'Admin Jurusan Teknik Informatika dan Komputer';
        $validSigner = 'Kajur';

        $errors = $validateMethod->invoke($controller, $dosen, $validUnit, $validSigner);
        $this->assertEmpty($errors, "Kombinasi unit jurusan dan Kajur yang sah tidak boleh menghasilkan error.");

        // Invalid unit di luar homebase
        $invalidUnit = 'Admin Jurusan Teknik Mesin';
        $errorsUnit = $validateMethod->invoke($controller, $dosen, $invalidUnit, $validSigner);
        $this->assertTrue(isset($errorsUnit['directed_to']), "Unit di luar jurusan/prodi homebase dosen harus ditolak.");

        // Invalid signer role fiktif
        $invalidSigner = 'Direktur Utama';
        $errorsSigner = $validateMethod->invoke($controller, $dosen, $validUnit, $invalidSigner);
        $this->assertTrue(isset($errorsSigner['signer_role']), "Peran penandatangan di luar domain harus ditolak.");
    }

    /**
     * Kriteria 4:
     * Notifikasi error dan old input formulir diselaraskan menggunakan helper \App\Helpers\Flash.
     */
    public function testFlashMessageAndOldInputStandardization(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Dosen/MintaSuratController.php';
        $content = file_get_contents($controllerFile);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file MintaSuratController.php");
        }

        $this->assertTrue(
            str_contains($content, '\App\Helpers\Flash::set(') || str_contains($content, 'Flash::set('),
            "MintaSuratController harus memanggil Flash::set untuk notifikasi feedback."
        );
        $this->assertTrue(
            str_contains($content, "'old_input'") || str_contains($content, "'old'"),
            "MintaSuratController harus menyimpan old input saat validasi gagal."
        );

        $createViewFile = BASE_PATH . '/app/Views/dosen/minta-surat/create.php';
        $createContent = file_get_contents($createViewFile);
        $this->assertTrue(
            str_contains($createContent, "old(") || str_contains($createContent, "oldInput"),
            "View create.php harus memanfaatkan helper old() atau variabel oldInput."
        );
    }

    /**
     * Kriteria 5:
     * Seluruh dependensi, percabangan, atau kategori peran fiktif 'Admin Keuangan' dibersihkan tuntas.
     */
    public function testEliminationOfAdminKeuanganResidualRoles(): void {
        // 1. Cek mahasiswa/submissions/create.php
        $mhsSubCreate = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/submissions/create.php');
        $this->assertFalse(
            stripos($mhsSubCreate, "Admin Keuangan") !== false,
            "mahasiswa/submissions/create.php tidak boleh memuat 'Admin Keuangan'."
        );

        // 2. Cek dosen/perlu-tindakan/detail.php
        $dosenDetailView = file_get_contents(BASE_PATH . '/app/Views/dosen/perlu-tindakan/detail.php');
        $this->assertFalse(
            stripos($dosenDetailView, "Admin Keuangan") !== false,
            "dosen/perlu-tindakan/detail.php tidak boleh memuat 'Admin Keuangan'."
        );

        // 3. Cek mahasiswa/my-documents/detail.php
        $mhsDocDetail = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/my-documents/detail.php');
        $this->assertFalse(
            stripos($mhsDocDetail, "'admin_keuangan'") !== false,
            "mahasiswa/my-documents/detail.php tidak boleh memuat fallback peran fiktif admin_keuangan."
        );

        // 4. Cek ArsipSurat.php
        $arsipSuratContent = file_get_contents(BASE_PATH . '/app/Models/ArsipSurat.php');
        $this->assertFalse(
            stripos($arsipSuratContent, "(Admin Keuangan)") !== false,
            "ArsipSurat.php tidak boleh mencantumkan teks '(Admin Keuangan)'."
        );
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException("{$message} (Diharapkan: " . var_export($expected, true) . ", Aktual: " . var_export($actual, true) . ")");
        }
    }

    private function assertEmpty(mixed $value, string $message): void {
        if (!empty($value)) {
            throw new RuntimeException("{$message} (Nilai tidak kosong: " . var_export($value, true) . ")");
        }
    }
}
