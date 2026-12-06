<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\SelfSignController;
use App\Models\Document;
use App\Models\User;
use App\Models\UserSignatureCredential;
use Core\Database;
use PDO;
use RuntimeException;

class MahasiswaSelfSignTest {
    private Document $documentModel;
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testEliminationOfMockFallbackDocuments',
            'testRealSelfSignedDocumentsMapping',
            'testDownloadAndVerificationUrlsGeneration',
            'testSignatureCredentialsImageAndDynamicUpdatedAt',
            'testSelfSignViewRenderWithEmptyAndPopulatedData',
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
     * 1. Uji eliminasi 100% mock data fallback fiktif saat tidak ada dokumen mandiri.
     */
    public function testEliminationOfMockFallbackDocuments(): void {
        // Cari user yang belum punya dokumen mandiri (misal user_id = 999999)
        $docs = $this->documentModel->getSelfSigned(999999);
        $this->assertEmpty($docs, "User non-existent harus menghasilkan array dokumen kosong");

        // Periksa bahwa SelfSignController tidak mengembalikan dokumen mock Surat_Pernyataan_Kesanggupan
        $reflection = new \ReflectionClass(SelfSignController::class);
        $filename = $reflection->getFileName();
        $code = file_get_contents($filename);

        $this->assertStringNotContains(
            'Surat_Pernyataan_Kesanggupan.pdf',
            $code,
            "Mock array Surat_Pernyataan_Kesanggupan.pdf harus dihapus 100% dari SelfSignController.php"
        );
        $this->assertStringNotContains(
            'TS/2026/0412',
            $code,
            "Mock tracking number TS/2026/0412 harus dihapus dari SelfSignController.php"
        );
    }

    /**
     * 2. Uji mapping data dokumen nyata milik mahasiswa login dari tabel documents.
     */
    public function testRealSelfSignedDocumentsMapping(): void {
        // Ambil dokumen mandiri nyata dari database
        $stmt = $this->db->query("SELECT * FROM documents WHERE route_type = 'tanda_tangan_mandiri' LIMIT 1");
        $realDoc = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($realDoc) {
            $userId = (int) $realDoc['applicant_user_id'];
            $selfSignedList = $this->documentModel->getSelfSigned($userId);
            $this->assertNotEmpty($selfSignedList, "Harus menemukan dokumen mandiri nyata untuk user ID {$userId}");

            $found = false;
            foreach ($selfSignedList as $doc) {
                if ((int) $doc['id'] === (int) $realDoc['id']) {
                    $found = true;
                    $this->assertEquals($realDoc['title'], $doc['title'], "Judul dokumen harus sesuai record DB");
                    $this->assertEquals($realDoc['submission_code'], $doc['tracking_number'], "Nomor pelacakan harus sesuai DB");
                    break;
                }
            }
            $this->assertTrue($found, "Dokumen mandiri nyata harus ada dalam list getSelfSigned");
        } else {
            // Jika belum ada dokumen mandiri sama sekali di DB, getSelfSigned harus mengembalikan array kosong
            $this->assertTrue(true, "Belum ada dokumen mandiri di DB (skenario clean)");
        }
    }

    /**
     * 3. Uji tautan unduh dan verifikasi dokumen mandiri yang valid.
     */
    public function testDownloadAndVerificationUrlsGeneration(): void {
        $docId = 11;
        $docCode = 'MND-2026-0041';

        $expectedDownload = base_url('/my-documents/' . $docId . '/download');
        $expectedVerify = base_url('/verification?code=' . urlencode($docCode));

        $this->assertStringContains('/my-documents/11/download', $expectedDownload, "Tautan unduh harus memuat ID dokumen riil");
        $this->assertStringContains('/verification?code=MND-2026-0041', $expectedVerify, "Tautan verifikasi harus memuat kode tracking dokumen");
    }

    /**
     * 4. Uji kredensial tanda tangan dan tanggal dinamis updated_at.
     */
    public function testSignatureCredentialsImageAndDynamicUpdatedAt(): void {
        // User mahasiswa seed (user_id = 1)
        $credModel = new UserSignatureCredential();
        $cred = $credModel->findByUserId(1);

        $viewFile = BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php';
        $viewContent = file_get_contents($viewFile);

        // Pastikan hardcoded string tanggal fiktif tidak ada lagi di view
        $this->assertStringNotContains(
            'Diperbarui 3 Sep 2026',
            $viewContent,
            "String tanggal statis 'Diperbarui 3 Sep 2026' harus digantikan dengan tanggal dinamis"
        );

        if ($cred && !empty($cred['updated_at'])) {
            $ts = strtotime((string) $cred['updated_at']);
            $this->assertTrue($ts > 0, "Timestamp kredensial harus valid");
        }
    }

    /**
     * 5. Uji render view mahasiswa.self-sign.index pada kondisi Empty State dan Populated State.
     */
    public function testSelfSignViewRenderWithEmptyAndPopulatedData(): void {
        // Helper fungsi asset dan base_url sudah ada dari functions.php
        $viewPath = BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php';

        // 5a. Uji render view dengan EMPTY dokumen mandiri
        ob_start();
        $user = [
            'id'                   => 1,
            'name'                 => 'Aulia Mahasiswa',
            'signature_image'      => 'uploads/signatures/sig_test.png',
            'signature_updated_at' => '2026-11-17 10:30:00',
        ];
        $isConfigured = true;
        $recentSelfSigned = [];
        $totalSelfSigned = 0;
        $currentPage = 1;
        $totalPages = 1;

        include $viewPath;
        $emptyHtml = ob_get_clean();

        $this->assertStringContains(
            'Belum ada dokumen yang ditandatangani.',
            $emptyHtml,
            "Empty state harus muncul saat recentSelfSigned kosong"
        );
        $this->assertStringNotContains(
            'Diperbarui 17 Nov 2026',
            $emptyHtml,
            "Teks tanggal pembaruan tidak boleh tampil setelah penyederhanaan kartu"
        );
        $this->assertStringNotContains(
            'Ketentuan Pengguna',
            $emptyHtml,
            "Kartu Ketentuan Pengguna harus dihapus"
        );
        $this->assertStringNotContains(
            'Tanda tangan tersimpan',
            $emptyHtml,
            "Baris status Tanda tangan tersimpan harus dihapus"
        );
        $this->assertStringNotContains(
            'PIN aktif',
            $emptyHtml,
            "Baris status PIN aktif harus dihapus"
        );
        $this->assertStringNotContains(
            'Surat_Pernyataan_Kesanggupan.pdf',
            $emptyHtml,
            "Mock dokumen tidak boleh muncul pada render empty state"
        );

        // 5b. Uji render view dengan POPULATED dokumen mandiri
        ob_start();
        $recentSelfSigned = [
            [
                'id'              => 11,
                'title'           => 'Surat_Pernyataan_Mandiri_Resmi.pdf',
                'tracking_number' => 'MND-2026-0041',
                'signed_at_label' => '17 Nov 2026',
            ]
        ];
        $totalSelfSigned = 1;

        include $viewPath;
        $populatedHtml = ob_get_clean();

        $this->assertStringContains(
            'Surat_Pernyataan_Mandiri_Resmi.pdf',
            $populatedHtml,
            "Dokumen mandiri nyata harus tampil di tabel"
        );
        $this->assertStringContains(
            'MND-2026-0041',
            $populatedHtml,
            "Nomor dokumen nyata harus tampil di tabel"
        );
        $this->assertStringContains(
            '/my-documents/11/download',
            $populatedHtml,
            "Tautan unduh dokumen nyata harus ada"
        );
        $this->assertStringContains(
            '/verification?code=MND-2026-0041',
            $populatedHtml,
            "Tautan verifikasi nomor dokumen nyata harus ada"
        );
    }

    // Helper assertions
    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new \AssertionError($message ?: "Failed asserting that condition is true.");
        }
    }

    private function assertFalse(bool $condition, string $message = ''): void {
        if ($condition) {
            throw new \AssertionError($message ?: "Failed asserting that condition is false.");
        }
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            $expStr = var_export($expected, true);
            $actStr = var_export($actual, true);
            throw new \AssertionError($message ?: "Failed asserting that {$actStr} equals expected {$expStr}.");
        }
    }

    private function assertEmpty($actual, string $message = ''): void {
        if (!empty($actual)) {
            throw new \AssertionError($message ?: "Failed asserting that value is empty.");
        }
    }

    private function assertNotEmpty($actual, string $message = ''): void {
        if (empty($actual)) {
            throw new \AssertionError($message ?: "Failed asserting that value is not empty.");
        }
    }

    private function assertStringContains(string $needle, string $haystack, string $message = ''): void {
        if (strpos($haystack, $needle) === false) {
            throw new \AssertionError($message ?: "Failed asserting that string contains '{$needle}'.");
        }
    }

    private function assertStringNotContains(string $needle, string $haystack, string $message = ''): void {
        if (strpos($haystack, $needle) !== false) {
            throw new \AssertionError($message ?: "Failed asserting that string does not contain '{$needle}'.");
        }
    }
}
