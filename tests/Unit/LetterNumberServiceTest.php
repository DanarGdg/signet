<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\LetterNumberService;
use Core\Database;
use PDO;
use RuntimeException;

class LetterNumberServiceTest {
    private PDO $db;
    private array $cleanupDocIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testFormatStringGeneration',
            'testAllocationFormatAndSequenceIncrement',
            'testMultipleAcademicUnits',
            'testDocumentLetterNumberColumnUpdated',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocIds));
            $this->db->exec("DELETE FROM letter_numbers WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM signatures WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            $this->cleanupDocIds = [];
        }
    }

    private function createDummyDocument(string $code, int $unitId = 2): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dummy Dokumen Test', 'Keperluan Uji Unit', 1, 1,
                'mahasiswa', 1, :unit_id, 'pejabat', 'checking_staff', 1
            )
        ");
        $stmt->execute(['code' => $code, 'unit_id' => $unitId]);
        $id = (int) $this->db->lastInsertId();
        $this->cleanupDocIds[] = $id;
        return $id;
    }

    /**
     * Uji format string nomor surat standar PNJ/{UNIT_CODE}/{YEAR}/{4_DIGIT_SEQUENCE}
     */
    public function testFormatStringGeneration(): void {
        $formatted1 = LetterNumberService::format('TI', 2026, 1);
        $this->assertEquals('PNJ/TI/2026/0001', $formatted1, "Format sequence 1 harus 4 digit padding");

        $formatted42 = LetterNumberService::format('TRPL', 2026, 42);
        $this->assertEquals('PNJ/TRPL/2026/0042', $formatted42, "Format sequence 42 harus 4 digit padding");

        $formatted9999 = LetterNumberService::format('JTIK', 2026, 9999);
        $this->assertEquals('PNJ/JTIK/2026/9999', $formatted9999, "Format sequence 9999 harus sesuai");
    }

    /**
     * Uji alokasi nomor surat: format sesuai regex dan sequence nomor bertambah konsisten
     */
    public function testAllocationFormatAndSequenceIncrement(): void {
        $year = (int) date('Y');
        $code1 = 'TEST-LNS-' . bin2hex(random_bytes(4));
        $docId1 = $this->createDummyDocument($code1, 2);

        $allocated1 = LetterNumberService::allocate($docId1, 2, 4, $year);

        // Validasi format PNJ/{UNIT}/{YEAR}/{0000}
        $pattern = "/^PNJ\/TI\/{$year}\/\d{4}$/";
        $this->assertRegExp($pattern, $allocated1, "Nomor surat pertama harus sesuai format regex");

        // Ambil sequence ke-1
        $parts1 = explode('/', $allocated1);
        $seq1 = (int) end($parts1);

        // Buat dokumen ke-2 di unit yang sama
        $code2 = 'TEST-LNS-' . bin2hex(random_bytes(4));
        $docId2 = $this->createDummyDocument($code2, 2);

        $allocated2 = LetterNumberService::allocate($docId2, 2, 4, $year);
        $parts2 = explode('/', $allocated2);
        $seq2 = (int) end($parts2);

        $this->assertEquals($seq1 + 1, $seq2, "Sequence dokumen kedua harus sequence dokumen pertama + 1");
    }

    /**
     * Uji alokasi nomor surat untuk unit akademik berbeda (TI vs TMD vs TMJ)
     */
    public function testMultipleAcademicUnits(): void {
        $year = (int) date('Y');
        // Unit 3 = Teknik Multimedia Digital (TMD)
        $codeTmd = 'TEST-LNS-TMD-' . bin2hex(random_bytes(4));
        $docIdTmd = $this->createDummyDocument($codeTmd, 3);
        $numTmd = LetterNumberService::allocate($docIdTmd, 3, 4, $year);
        $this->assertStringContains('PNJ/TMD/', $numTmd, "Nomor surat unit TMD harus mengandung kode unit TMD");

        // Unit 4 = Teknik Multimedia dan Jaringan (TMJ)
        $codeTmj = 'TEST-LNS-TMJ-' . bin2hex(random_bytes(4));
        $docIdTmj = $this->createDummyDocument($codeTmj, 4);
        $numTmj = LetterNumberService::allocate($docIdTmj, 4, 4, $year);
        $this->assertStringContains('PNJ/TMJ/', $numTmj, "Nomor surat unit TMJ harus mengandung kode unit TMJ");
    }

    /**
     * Uji kolom letter_number pada tabel documents ikut ter-update setelah alokasi
     */
    public function testDocumentLetterNumberColumnUpdated(): void {
        $code = 'TEST-LNS-UPD-' . bin2hex(random_bytes(4));
        $docId = $this->createDummyDocument($code, 2);

        $num = LetterNumberService::allocate($docId, 2, 4);

        $stmt = $this->db->prepare("SELECT letter_number FROM documents WHERE id = :id");
        $stmt->execute(['id' => $docId]);
        $savedNum = (string) $stmt->fetchColumn();

        $this->assertEquals($num, $savedNum, "Nilai letter_number pada tabel documents harus sama dengan nomor teralokasi");
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . " (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
        }
    }

    private function assertRegExp(string $pattern, string $string, string $message = ''): void {
        if (!preg_match($pattern, $string)) {
            throw new RuntimeException($message . " (String '{$string}' tidak cocok dengan regex '{$pattern}')");
        }
    }

    private function assertStringContains(string $needle, string $haystack, string $message = ''): void {
        if (strpos($haystack, $needle) === false) {
            throw new RuntimeException($message . " ('{$needle}' tidak ditemukan di dalam '{$haystack}')");
        }
    }
}
