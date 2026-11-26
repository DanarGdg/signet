<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\SelfSignController as DosenTandaTanganMandiriController;
use App\Controllers\Mahasiswa\SelfSignController as MahasiswaTandaTanganMandiriController;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\UserSignatureCredential;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Pengujian Issue 03:
 * Integrasi Penuh Tanda Tangan Mandiri dan Kredensial Penandatanganan (Dosen & Mahasiswa).
 */
class TandaTanganMandiriFullIntegrationTest {
    private PDO $db;
    private Document $documentModel;
    private DocumentType $documentTypeModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDosenDanMahasiswaTandaTanganMandiriTanpaDokumenMockupDanEmptyState',
            'testKartuKredensialPenandatangananTanpaFallbackPrototipe',
            'testResolusiDinamisJenisDokumenTandaTanganMandiri',
            'testPratinjauWizardTanpaKodePengajuanDummy512Atau413',
            'testPengesahanPenuhTandaTanganMandiriDosenDanMahasiswa',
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

    public function testDosenDanMahasiswaTandaTanganMandiriTanpaDokumenMockupDanEmptyState(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php';
        $controllerCode = (string) file_get_contents($controllerFile);

        $this->assertStringNotContains('Surat_Tugas_Pengabdian_Masyarakat.pdf', $controllerCode, 'Mock dokumen dosen harus dihapus.');
        $this->assertStringNotContains('Formulir_Penilaian_Seminar_Proposal.pdf', $controllerCode, 'Mock dokumen dosen harus dihapus.');
        $this->assertStringNotContains('Surat_Pernyataan_Bebas_Plagiarisme_Buku.pdf', $controllerCode, 'Mock dokumen dosen harus dihapus.');
        $this->assertStringNotContains('TS/2026/0512', $controllerCode, 'Mock kode pengajuan TS/2026/0512 harus dihapus.');

        $docs = $this->documentModel->getSelfSigned(999999);
        $this->assertEmpty($docs, 'User tanpa riwayat tanda tangan mandiri harus mengembalikan array kosong.');

        $views = [
            'dosen' => BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
            'mahasiswa' => BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php',
        ];
        foreach ($views as $role => $viewPath) {
            $html = $this->renderView($viewPath, [
                'user' => ['id' => 999999, 'name' => ucfirst($role) . ' Uji'],
                'isConfigured' => true,
                'recentSelfSigned' => [],
                'totalSelfSigned' => 0,
                'currentPage' => 1,
                'totalPages' => 1,
            ]);

            $this->assertStringContains('Belum ada dokumen yang ditandatangani.', $html, "Empty state asli harus tampil saat riwayat {$role} kosong.");
            $this->assertStringNotContains('Surat_Tugas_Pengabdian_Masyarakat.pdf', $html, "Mock dokumen tidak boleh muncul di view {$role}.");
        }
    }

    public function testKartuKredensialPenandatangananTanpaFallbackPrototipe(): void {
        $views = [
            'dosen' => BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
            'mahasiswa' => BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php',
        ];

        $dosenCtrl = new DosenTandaTanganMandiriController();
        $mhsCtrl = new MahasiswaTandaTanganMandiriController();
        $this->assertFalse($dosenCtrl->isUserConfigured(['pin_hash' => 'hash', 'signature_image' => 'uploads/signatures/tidak_ada_file_ini.png']), 'Dosen isUserConfigured harus false bila berkas spesimen tidak ada di disk.');
        $this->assertFalse($mhsCtrl->isUserConfigured(['pin_hash' => 'hash', 'signature_image' => 'uploads/signatures/tidak_ada_file_ini.png']), 'Mahasiswa isUserConfigured harus false bila berkas spesimen tidak ada di disk.');

        foreach ($views as $role => $viewPath) {
            $source = (string) file_get_contents($viewPath);
            $this->assertStringNotContains('figma_sig_aulia.svg', $source, "View {$role} tidak boleh memiliki fallback gambar prototipe figma_sig_aulia.svg.");

            // Kondisi spesimen kosong meskipun PIN sudah aktif
            $emptySpecHtml = $this->renderView($viewPath, [
                'user' => ['id' => 1, 'name' => 'Pengguna Uji', 'signature_image' => null, 'pin_hash' => 'hashed'],
                'isConfigured' => false,
                'recentSelfSigned' => [],
                'totalSelfSigned' => 0,
                'currentPage' => 1,
                'totalPages' => 1,
            ]);
            $this->assertStringContains('Belum ada tanda tangan', $emptySpecHtml, "Kartu kredensial {$role} harus menampilkan kondisi belum diatur bila spesimen kosong.");
            $this->assertStringContains('PIN aktif', $emptySpecHtml, "Status PIN pada {$role} harus tetap akurat bila PIN sudah dibuat.");
            $this->assertStringNotContains('figma_sig_aulia.svg', $emptySpecHtml, "Render {$role} tidak boleh memuat gambar prototipe.");

            // Kondisi spesimen terisi nyata
            $populatedSpecHtml = $this->renderView($viewPath, [
                'user' => [
                    'id' => 1,
                    'name' => 'Pengguna Uji',
                    'signature_image' => 'uploads/signatures/real_specimen.png',
                    'signature_updated_at' => '2026-11-20 08:00:00',
                    'pin_hash' => 'hashed',
                ],
                'isConfigured' => true,
                'recentSelfSigned' => [],
                'totalSelfSigned' => 0,
                'currentPage' => 1,
                'totalPages' => 1,
            ]);
            $this->assertStringContains('uploads/signatures/real_specimen.png', $populatedSpecHtml, "Kartu kredensial {$role} harus menampilkan spesimen nyata pengguna.");
            $this->assertStringContains('Diperbarui 20 Nov 2026', $populatedSpecHtml, "Tanggal pembaruan spesimen {$role} harus dinamis.");
        }
    }

    public function testResolusiDinamisJenisDokumenTandaTanganMandiri(): void {
        $this->assertTrue(
            method_exists($this->documentTypeModel, 'findActiveSelfSignType'),
            'DocumentType harus memiliki method findActiveSelfSignType().'
        );

        $docType = $this->documentTypeModel->findActiveSelfSignType();
        $this->assertNotEmpty($docType, 'Basis data harus memiliki jenis dokumen aktif berkategori tanda_tangan_mandiri.');
        $this->assertEquals('tanda_tangan_mandiri', $docType['category'] ?? null, 'Kategori jenis dokumen harus tanda_tangan_mandiri.');
        $this->assertEquals(1, (int) ($docType['is_active'] ?? 0), 'Jenis dokumen harus aktif.');

        $dosenCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php');
        $mhsCtrl = (string) file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SelfSignController.php');

        $this->assertStringNotContains("'document_type_id'           => 5", $dosenCtrl, 'Dosen SelfSignController tidak boleh hardcode document_type_id => 5.');
        $this->assertStringNotContains("'document_type_id'           => 5", $mhsCtrl, 'Mahasiswa SelfSignController tidak boleh hardcode document_type_id => 5.');
    }

    public function testPratinjauWizardTanpaKodePengajuanDummy512Atau413(): void {
        $files = [
            BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php',
            BASE_PATH . '/app/Controllers/Mahasiswa/SelfSignController.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php',
            BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php',
        ];

        foreach ($files as $file) {
            $content = (string) file_get_contents($file);
            $name = basename(dirname($file)) . '/' . basename($file);
            $this->assertStringNotContains('generateTrackingCode(512)', $content, "{$name} tidak boleh hardcode generateTrackingCode(512).");
            $this->assertStringNotContains('generateTrackingCode(413)', $content, "{$name} tidak boleh hardcode generateTrackingCode(413).");
            $this->assertStringNotContains('0413', $content, "{$name} tidak boleh hardcode nomor pelacakan dummy 0413.");
        }
    }

    public function testPengesahanPenuhTandaTanganMandiriDosenDanMahasiswa(): void {
        $docType = $this->documentTypeModel->findActiveSelfSignType();
        $this->assertNotEmpty($docType, 'Jenis dokumen tanda_tangan_mandiri aktif diperlukan untuk uji pengesahan.');
        $docTypeId = (int) $docType['id'];

        $credModel = new UserSignatureCredential();

        $dosenUser = $this->db->query("
            SELECT u.id
            FROM users u
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = 'dosen' AND u.is_active = 1
              AND usc.signature_image IS NOT NULL AND usc.signature_image != ''
              AND usc.pin_hash IS NOT NULL AND usc.pin_hash != ''
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        $mhsUser = $this->db->query("
            SELECT u.id
            FROM users u
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = 'mahasiswa' AND u.is_active = 1
              AND usc.signature_image IS NOT NULL AND usc.signature_image != ''
              AND usc.pin_hash IS NOT NULL AND usc.pin_hash != ''
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($dosenUser, 'Harus ada akun dosen dengan kredensial aktif di DB.');
        $this->assertNotEmpty($mhsUser, 'Harus ada akun mahasiswa dengan kredensial aktif di DB.');

        $cases = [
            ['role' => 'dosen', 'user_id' => (int) $dosenUser['id']],
            ['role' => 'mahasiswa', 'user_id' => (int) $mhsUser['id']],
        ];

        $createdDocIds = [];
        try {
            foreach ($cases as $case) {
                $uid = $case['user_id'];
                $role = $case['role'];
                $pinToPass = $credModel->resolvePinForWorkflow($uid, '123456');
                $code = 'MND-TEST-' . strtoupper($role) . '-' . random_int(1000, 9999);
                $filePath = '/storage/uploads/documents/test_self_sign_' . $role . '.pdf';

                $docId = DocumentWorkflow::createSubmission([
                    'submission_code'   => $code,
                    'title'             => 'Uji_Mandiri_' . ucfirst($role) . '.pdf',
                    'document_type_id'  => $docTypeId,
                    'created_by'        => $uid,
                    'applicant_type'    => $role,
                    'applicant_user_id' => $uid,
                    'route_type'        => 'tanda_tangan_mandiri',
                    'status'            => 'draft',
                ], [], $uid, $filePath, 2048);

                $createdDocIds[] = $docId;

                $sigHash = hash('sha256', $code . $uid);
                DocumentWorkflow::executeSelfSign($docId, $uid, $pinToPass, $sigHash, [
                    'file_path'  => $filePath,
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'PHPUnit-Native',
                ]);

                $savedDoc = $this->documentModel->find($docId);
                $this->assertNotEmpty($savedDoc, "Dokumen mandiri {$role} harus tersimpan di DB.");
                $this->assertEquals('signed', $savedDoc['status'], "Status dokumen mandiri {$role} harus signed.");
                $this->assertEquals($docTypeId, (int) $savedDoc['document_type_id'], "document_type_id harus sesuai hasil resolusi dinamis.");

                $selfSignedList = $this->documentModel->getSelfSigned($uid);
                $foundIds = array_map(static fn ($row) => (int) $row['id'], $selfSignedList);
                $this->assertTrue(in_array($docId, $foundIds, true), "Dokumen mandiri {$role} harus muncul di getSelfSigned().");

                $sigStmt = $this->db->prepare("SELECT signature_type, signature_hash FROM signatures WHERE document_id = :doc_id LIMIT 1");
                $sigStmt->execute(['doc_id' => $docId]);
                $sigRow = $sigStmt->fetch(PDO::FETCH_ASSOC);
                $this->assertNotEmpty($sigRow, "Rekaman signatures untuk {$role} harus tersimpan.");
                $this->assertEquals('self_sign', $sigRow['signature_type'], "Tipe tanda tangan harus self_sign.");
            }
        } finally {
            foreach ($createdDocIds as $docId) {
                $this->db->prepare("DELETE FROM signatures WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM audit_logs WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM document_versions WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        }
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function renderView(string $viewPath, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        include $viewPath;
        return (string) ob_get_clean();
    }

    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new \AssertionError($message ?: 'Failed asserting that condition is true.');
        }
    }

    private function assertFalse(bool $condition, string $message = ''): void {
        if ($condition) {
            throw new \AssertionError($message ?: 'Failed asserting that condition is false.');
        }
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            throw new \AssertionError($message ?: 'Failed asserting equality.');
        }
    }

    private function assertEmpty($actual, string $message = ''): void {
        if (!empty($actual)) {
            throw new \AssertionError($message ?: 'Failed asserting that value is empty.');
        }
    }

    private function assertNotEmpty($actual, string $message = ''): void {
        if (empty($actual)) {
            throw new \AssertionError($message ?: 'Failed asserting that value is not empty.');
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
