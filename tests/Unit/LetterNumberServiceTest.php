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
    private array $cleanupUnitIds = [];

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
            'testAllocationReadsUnitLetterFormatFromDatabase',
            'testAllocationFallbackWhenUnitLetterFormatIsEmpty',
            'testAllocationFormatAndSequenceIncrement',
            'testMultipleAcademicUnitsAndYearsSequenceIsolation',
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
        $this->cleanupUnitIds = [];
    }

    private function tearDown(): void {
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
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
            if (!empty($this->cleanupUnitIds)) {
                $inUnits = implode(',', array_map('intval', $this->cleanupUnitIds));
                $this->db->exec("DELETE FROM academic_units WHERE id IN ({$inUnits})");
                $this->cleanupUnitIds = [];
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
    }

    private function createTestUnit(string $code, ?string $letterFormat): int {
        $stmt = $this->db->prepare("
            INSERT INTO academic_units (name, code, type, parent_id, letter_format, degree_level, is_active)
            VALUES (:name, :code, 'prodi', 1, :format, 'D4', 1)
            RETURNING id
        ");
        $stmt->execute([
            'name'   => 'Unit Uji ' . $code,
            'code'   => $code,
            'format' => $letterFormat,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->cleanupUnitIds[] = $id;
        return $id;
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
            RETURNING id
        ");
        $stmt->execute(['code' => $code, 'unit_id' => $unitId]);
        $id = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $id;
        return $id;
    }

    /**
     * Uji format string nomor surat dinamis berdasarkan pola token {urut}, {code}, {jenis}, {bulan}, {tahun}
     */
    public function testFormatStringGeneration(): void {
        $formatted1 = LetterNumberService::format('TI', 2026, 1, '{urut}/{code}/{jenis}/{bulan}/{tahun}', 'SK-AKTIF', 11);
        $this->assertEquals('0001/TI/SK-AKTIF/XI/2026', $formatted1, "Format sequence 1 harus mengevaluasi seluruh token");

        $formattedCustom = LetterNumberService::format('TRPL', 2026, 42, 'B-{urut}/PNJ-{code}/{jenis}/{bulan}/{tahun}', 'SP-MAGANG', 3);
        $this->assertEquals('B-0042/PNJ-TRPL/SP-MAGANG/III/2026', $formattedCustom, "Format kustom harus mengevaluasi seluruh token");

        $formattedDefault = LetterNumberService::format('JTIK', 2026, 9999, '', 'REC-LOMBA', 1);
        $this->assertEquals('9999/JTIK/REC-LOMBA/I/2026', $formattedDefault, "Format kosong harus fallback ke pola default institusi");
    }

    /**
     * Uji alokasi membaca pola letter_format dari tabel academic_units di basis data
     */
    public function testAllocationReadsUnitLetterFormatFromDatabase(): void {
        $unitCode = 'U' . strtoupper(bin2hex(random_bytes(3)));
        $unitId = $this->createTestUnit($unitCode, 'B-{urut}/PL27.{code}/{jenis}/{bulan}/{tahun}');

        $docCode = 'TEST-LNS-FMT-' . bin2hex(random_bytes(4));
        $docId = $this->createDummyDocument($docCode, $unitId);

        $allocated = LetterNumberService::allocate($docId, $unitId, 4, 2026, 11);
        $this->assertEquals("B-0001/PL27.{$unitCode}/SK-AKTIF/XI/2026", $allocated, "Nomor surat harus mengikuti letter_format milik Unit Akademik");
    }

    /**
     * Uji alokasi fallback ke pola default institusi hanya ketika letter_format di basis data kosong
     */
    public function testAllocationFallbackWhenUnitLetterFormatIsEmpty(): void {
        $unitCode = 'E' . strtoupper(bin2hex(random_bytes(3)));
        $unitId = $this->createTestUnit($unitCode, null);

        $docCode = 'TEST-LNS-EMP-' . bin2hex(random_bytes(4));
        $docId = $this->createDummyDocument($docCode, $unitId);

        $allocated = LetterNumberService::allocate($docId, $unitId, 4, 2026, 5);
        $this->assertEquals("0001/{$unitCode}/SK-AKTIF/V/2026", $allocated, "Nomor surat dengan letter_format NULL harus fallback ke pola default institusi");
    }

    /**
     * Uji alokasi nomor surat: format sesuai pola unit dan sequence nomor bertambah konsisten
     */
    public function testAllocationFormatAndSequenceIncrement(): void {
        $year = (int) date('Y');
        $unitCode = 'S' . strtoupper(bin2hex(random_bytes(3)));
        $unitId = $this->createTestUnit($unitCode, '{urut}/{code}/{jenis}/{bulan}/{tahun}');

        $code1 = 'TEST-LNS-' . bin2hex(random_bytes(4));
        $docId1 = $this->createDummyDocument($code1, $unitId);
        $allocated1 = LetterNumberService::allocate($docId1, $unitId, 4, $year, 11);
        $this->assertEquals("0001/{$unitCode}/SK-AKTIF/XI/{$year}", $allocated1, "Nomor surat pertama harus berurutan 0001");

        $code2 = 'TEST-LNS-' . bin2hex(random_bytes(4));
        $docId2 = $this->createDummyDocument($code2, $unitId);
        $allocated2 = LetterNumberService::allocate($docId2, $unitId, 4, $year, 11);
        $this->assertEquals("0002/{$unitCode}/SK-AKTIF/XI/{$year}", $allocated2, "Sequence dokumen kedua harus bertambah menjadi 0002");
    }

    /**
     * Uji keunikan urutan atomik antar Unit Akademik dan antar tahun kalender
     */
    public function testMultipleAcademicUnitsAndYearsSequenceIsolation(): void {
        $unitCodeA = 'A' . strtoupper(bin2hex(random_bytes(3)));
        $unitCodeB = 'B' . strtoupper(bin2hex(random_bytes(3)));
        $unitA = $this->createTestUnit($unitCodeA, '{urut}/{code}/{jenis}/{bulan}/{tahun}');
        $unitB = $this->createTestUnit($unitCodeB, '{urut}/PNJ-{code}/{jenis}/{bulan}/{tahun}');

        $docA2026 = $this->createDummyDocument('TEST-LNS-A26-' . bin2hex(random_bytes(4)), $unitA);
        $docB2026 = $this->createDummyDocument('TEST-LNS-B26-' . bin2hex(random_bytes(4)), $unitB);
        $docA2027 = $this->createDummyDocument('TEST-LNS-A27-' . bin2hex(random_bytes(4)), $unitA);

        $numA2026 = LetterNumberService::allocate($docA2026, $unitA, 4, 2026, 12);
        $numB2026 = LetterNumberService::allocate($docB2026, $unitB, 4, 2026, 12);
        $numA2027 = LetterNumberService::allocate($docA2027, $unitA, 4, 2027, 1);

        $this->assertEquals("0001/{$unitCodeA}/SK-AKTIF/XII/2026", $numA2026, "Unit A tahun 2026 harus mulai dari 0001");
        $this->assertEquals("0001/PNJ-{$unitCodeB}/SK-AKTIF/XII/2026", $numB2026, "Unit B tahun 2026 harus mulai dari 0001 terpisah dari Unit A");
        $this->assertEquals("0001/{$unitCodeA}/SK-AKTIF/I/2027", $numA2027, "Unit A tahun 2027 harus reset ke 0001 terpisah dari tahun 2026");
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
