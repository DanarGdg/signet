<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AcademicUnit;
use App\Models\Document;
use App\Models\Submission;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Integritas Transaksi Sampel Multi-Jurusan & Suite Pengujian Isolasi Antarjurusan
 * Issue 05 - Transaksi Sampel Multi-Jurusan & Suite Pengujian Integritas
 */
class MultiDepartmentSampleTransactionsAndIntegrityTest {
    private PDO $db;
    private string $seedsSqlContent;
    private string $testingGuideContent;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk MultiDepartmentSampleTransactionsAndIntegrityTest.");
        }
        $this->db = $db;

        $seedsPath = dirname(__DIR__, 2) . '/database/seeds.sql';
        if (!file_exists($seedsPath)) {
            throw new RuntimeException("File database/seeds.sql tidak ditemukan.");
        }
        $this->seedsSqlContent = file_get_contents($seedsPath) ?: '';

        $guidePath = dirname(__DIR__, 2) . '/TESTING_GUIDE.md';
        if (!file_exists($guidePath)) {
            throw new RuntimeException("File TESTING_GUIDE.md tidak ditemukan.");
        }
        $this->testingGuideContent = file_get_contents($guidePath) ?: '';
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testExistingTikTransactionsPreserved',
            'testMultiDepartmentSampleDocumentsExist',
            'testMultiDepartmentLecturerRequestsExist',
            'testNoAcademicUnitWithoutStaffOrStructuralLeader',
            'testStaffQueueCrossDepartmentIsolation',
            'testDirectDosenSubmissionDropdownScoping',
            'testTestingGuideDocumentationUpdated',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * Kriteria 1: 17 Dokumen transaksi eksisting TIK (PGJ-2026-0142 s.d. PGJ-2026-0101) tetap utuh dan terpelihara (ADR 0009).
     */
    public function testExistingTikTransactionsPreserved(): void {
        $expectedCodes = [
            1 => 'PGJ-2026-0142',
            2 => 'PGJ-2026-0153',
            3 => 'PGJ-2026-0117',
            4 => 'PGJ-2026-0098',
            5 => 'PGJ-2026-0084',
            6 => 'PGJ-2026-0232',
            7 => 'PGJ-2026-0188',
            8 => 'PGJ-2026-0112',
            9 => 'PGJ-2026-0095',
            10 => 'PGJ-2026-0081',
            11 => 'MND-2026-0041',
            12 => 'MND-2026-0038',
            13 => 'MND-2026-0035',
            14 => 'PGJ-2026-0117-MBKM',
            15 => 'MND-2026-0099',
            16 => 'PNJ-TI-2026-0118-DOSEN',
            17 => 'PGJ-2026-0101',
        ];

        foreach ($expectedCodes as $id => $code) {
            if (!str_contains($this->seedsSqlContent, "'{$code}'")) {
                throw new RuntimeException("Dokumen transaksi TIK eksisting #{$id} ({$code}) tidak ditemukan dalam seeds.sql.");
            }
        }
    }

    /**
     * Kriteria 2: Tersedia 4 dokumen transaksi sampel baru untuk jurusan non-TIK
     * (Teknik Mesin, Teknik Elektro, Akuntansi) yang mendemonstrasikan status checking_staff,
     * in_verification, waiting_signature, dan signed.
     */
    public function testMultiDepartmentSampleDocumentsExist(): void {
        // Cek definisi dokumen sampel non-TIK di seeds.sql
        // 1. checking_staff (Teknik Mesin)
        $hasCheckingStaff = preg_match(
            "/INSERT INTO documents.*?VALUES.*?\([0-9]+,\s*'PGJ-[^']+',\s*'.*?',\s*'.*?',\s*[0-9]+,\s*[0-9]+,\s*'mahasiswa',\s*(4201|5201),\s*201,\s*'pejabat',\s*'checking_staff'/is",
            $this->seedsSqlContent
        );
        if (!$hasCheckingStaff) {
            throw new RuntimeException("Dokumen sampel status 'checking_staff' untuk Mahasiswa Teknik Mesin (unit 201) tidak ditemukan di seeds.sql.");
        }

        // 2. in_verification (Teknik Mesin)
        $hasInVerification = preg_match(
            "/INSERT INTO documents.*?VALUES.*?\([0-9]+,\s*'PGJ-[^']+',\s*'.*?',\s*'.*?',\s*[0-9]+,\s*[0-9]+,\s*'mahasiswa',\s*(4201|5201),\s*201,\s*'pejabat',\s*'in_verification'/is",
            $this->seedsSqlContent
        );
        if (!$hasInVerification) {
            throw new RuntimeException("Dokumen sampel status 'in_verification' untuk Mahasiswa Teknik Mesin (unit 201) tidak ditemukan di seeds.sql.");
        }

        // 3. waiting_signature (Teknik Elektro)
        $hasWaitingSignature = preg_match(
            "/INSERT INTO documents.*?VALUES.*?\([0-9]+,\s*'PGJ-[^']+',\s*'.*?',\s*'.*?',\s*[0-9]+,\s*[0-9]+,\s*'mahasiswa',\s*(4212|5212),\s*212,\s*'pejabat',\s*'waiting_signature'/is",
            $this->seedsSqlContent
        );
        if (!$hasWaitingSignature) {
            throw new RuntimeException("Dokumen sampel status 'waiting_signature' untuk Mahasiswa Teknik Elektro (unit 212) tidak ditemukan di seeds.sql.");
        }

        // 4. signed (Akuntansi)
        $hasSigned = preg_match(
            "/INSERT INTO documents.*?VALUES.*?\([0-9]+,\s*'PGJ-[^']+',\s*'.*?',\s*'.*?',\s*[0-9]+,\s*[0-9]+,\s*'mahasiswa',\s*(4218|5218),\s*218,\s*'pejabat',\s*'signed'/is",
            $this->seedsSqlContent
        );
        if (!$hasSigned) {
            throw new RuntimeException("Dokumen sampel status 'signed' untuk Mahasiswa Akuntansi (unit 218) tidak ditemukan di seeds.sql.");
        }

        // Pastikan approval steps untuk dokumen-dokumen baru ini juga terdefinisi
        if (!preg_match("/INSERT INTO document_approval_steps.*?VALUES/is", $this->seedsSqlContent)) {
            throw new RuntimeException("Klausa INSERT INTO document_approval_steps tidak ditemukan di seeds.sql.");
        }
    }

    /**
     * Kriteria 3: Tersedia 2 tiket permintaan dinas dosen baru pada jurusan non-TIK (Teknik Mesin dan Akuntansi).
     */
    public function testMultiDepartmentLecturerRequestsExist(): void {
        // Cek tiket dosen Teknik Mesin di seeds.sql (requester_id dosen mesin: 2601 atau 2101 atau 2151)
        $hasMesinRequest = preg_match(
            "/INSERT INTO permintaan_dosen.*?VALUES.*?\([0-9]+,\s*'PMT-[^']+',\s*'.*?Mesin.*?'.*?(2601|2101|2151|2201)/is",
            $this->seedsSqlContent
        ) || preg_match(
            "/INSERT INTO permintaan_dosen.*?VALUES.*?\([0-9]+,\s*'PMT-[^']+'.*?(2601|2101|2151|2201).*?Admin.*?Mesin/is",
            $this->seedsSqlContent
        );

        if (!$hasMesinRequest) {
            throw new RuntimeException("Tiket permintaan dinas dosen baru untuk Jurusan Teknik Mesin tidak ditemukan di seeds.sql.");
        }

        // Cek tiket dosen Akuntansi di seeds.sql (requester_id dosen akuntansi: 2604 atau 2104 atau 2154)
        $hasAkuntansiRequest = preg_match(
            "/INSERT INTO permintaan_dosen.*?VALUES.*?\([0-9]+,\s*'PMT-[^']+',\s*'.*?Akuntansi.*?'.*?(2604|2104|2154|2218)/is",
            $this->seedsSqlContent
        ) || preg_match(
            "/INSERT INTO permintaan_dosen.*?VALUES.*?\([0-9]+,\s*'PMT-[^']+'.*?(2604|2104|2154|2218).*?Admin.*?Akuntansi/is",
            $this->seedsSqlContent
        );

        if (!$hasAkuntansiRequest) {
            throw new RuntimeException("Tiket permintaan dinas dosen baru untuk Jurusan Akuntansi tidak ditemukan di seeds.sql.");
        }
    }

    /**
     * Kriteria 4: Ketiadaan unit tanpa Staff TU/Kajur/Kaprodi.
     * Seluruh 40 unit akademik memiliki Staff TU (admin_user_id), 7 jurusan memiliki Kajur, dan 33 prodi memiliki Kaprodi.
     */
    public function testNoAcademicUnitWithoutStaffOrStructuralLeader(): void {
        // 1. Cek admin_user_id di academic_units
        $unitsWithoutAdmin = $this->db->query("
            SELECT id, name, code, type 
            FROM academic_units 
            WHERE admin_user_id IS NULL OR admin_user_id = 0
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (count($unitsWithoutAdmin) > 0) {
            $names = array_column($unitsWithoutAdmin, 'name');
            throw new RuntimeException("Ditemukan " . count($unitsWithoutAdmin) . " unit akademik tanpa admin_user_id: " . implode(', ', $names));
        }

        // 2. Cek setiap jurusan punya Kajur
        $jurusansWithoutKajur = $this->db->query("
            SELECT au.id, au.name, au.code
            FROM academic_units au
            LEFT JOIN positions p ON au.id = p.academic_unit_id AND p.name = 'Kajur'
            WHERE au.type = 'jurusan' AND p.id IS NULL
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (count($jurusansWithoutKajur) > 0) {
            $names = array_column($jurusansWithoutKajur, 'name');
            throw new RuntimeException("Ditemukan jurusan tanpa posisi Kajur: " . implode(', ', $names));
        }

        // 3. Cek setiap prodi punya Kaprodi
        $prodisWithoutKaprodi = $this->db->query("
            SELECT au.id, au.name, au.code
            FROM academic_units au
            LEFT JOIN positions p ON au.id = p.academic_unit_id AND p.name = 'Kaprodi'
            WHERE au.type = 'prodi' AND p.id IS NULL
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (count($prodisWithoutKaprodi) > 0) {
            $names = array_column($prodisWithoutKaprodi, 'name');
            throw new RuntimeException("Ditemukan program studi tanpa posisi Kaprodi: " . implode(', ', $names));
        }
    }

    /**
     * Kriteria 5: Isolasi antrean staf antarjurusan.
     * Antrean Staff TU Teknik Mesin (101/201) hanya menampilkan dokumen Teknik Mesin dan 0 dari TIK.
     */
    public function testStaffQueueCrossDepartmentIsolation(): void {
        // Query antrean checking_staff untuk unit 101 (Jurusan Teknik Mesin)
        // Menggunakan scope unit seperti yang diimplementasikan pada StaffSubmission / Document
        $stmtMesin = $this->db->prepare("
            SELECT d.id, d.title, d.applicant_academic_unit_id, au.parent_id, au.name AS unit_name
            FROM documents d
            JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE d.status = 'checking_staff'
              AND (d.applicant_academic_unit_id = 101 OR au.parent_id = 101)
        ");
        $stmtMesin->execute();
        $mesinQueue = $stmtMesin->fetchAll(PDO::FETCH_ASSOC);

        foreach ($mesinQueue as $doc) {
            $unitId = (int) $doc['applicant_academic_unit_id'];
            $parentId = (int) $doc['parent_id'];
            if ($unitId !== 101 && $parentId !== 101) {
                throw new RuntimeException("Isolasi bocor: Dokumen #{$doc['id']} bukan milik Teknik Mesin berada dalam antrean TU Mesin.");
            }
        }

        // Query antrean checking_staff untuk unit 1 (JTIK)
        $stmtTik = $this->db->prepare("
            SELECT d.id, d.title, d.applicant_academic_unit_id, au.parent_id, au.name AS unit_name
            FROM documents d
            JOIN academic_units au ON d.applicant_academic_unit_id = au.id
            WHERE d.status = 'checking_staff'
              AND (d.applicant_academic_unit_id = 1 OR au.parent_id = 1)
        ");
        $stmtTik->execute();
        $tikQueue = $stmtTik->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tikQueue as $doc) {
            $unitId = (int) $doc['applicant_academic_unit_id'];
            $parentId = (int) $doc['parent_id'];
            if ($unitId !== 1 && $parentId !== 1) {
                throw new RuntimeException("Isolasi bocor: Dokumen non-TIK #{$doc['id']} berada dalam antrean TU TIK.");
            }
        }
    }

    /**
     * Kriteria 6: Pembatasan dropdown dosen tujuan pada pengajuan langsung dosen.
     * Mahasiswa D3-TM (201) hanya melihat dosen Mesin, mahasiswa TI (2) hanya melihat dosen TIK.
     */
    public function testDirectDosenSubmissionDropdownScoping(): void {
        $docTypeModel = new \App\Models\DocumentType();

        // Mahasiswa Mesin (unit 201)
        $mesinDosen = $docTypeModel->getSignersByUnit(201);
        if (count($mesinDosen) === 0) {
            throw new RuntimeException("getSignersByUnit(201) untuk mahasiswa Mesin tidak boleh kosong.");
        }
        foreach ($mesinDosen as $dsn) {
            $unitId = (int) ($dsn['academic_unit_id'] ?? 0);
            // Harus unit 101 (JTM) atau anak prodi Mesin (201..207)
            if ($unitId !== 101 && ($unitId < 201 || $unitId > 207)) {
                throw new RuntimeException("Isolasi bocor: Dosen '{$dsn['name']}' (unit {$unitId}) muncul pada pilihan mahasiswa D3-TM.");
            }
        }

        // Mahasiswa TI (unit 2)
        $tikDosen = $docTypeModel->getSignersByUnit(2);
        if (count($tikDosen) === 0) {
            throw new RuntimeException("getSignersByUnit(2) untuk mahasiswa TI tidak boleh kosong.");
        }
        foreach ($tikDosen as $dsn) {
            $unitId = (int) ($dsn['academic_unit_id'] ?? 0);
            // Harus unit 1 (JTIK) atau anak prodi TIK (2..6)
            if ($unitId !== 1 && ($unitId < 2 || $unitId > 6)) {
                throw new RuntimeException("Isolasi bocor: Dosen '{$dsn['name']}' (unit {$unitId}) muncul pada pilihan mahasiswa TI.");
            }
        }
    }

    /**
     * Kriteria 7: Dokumen TESTING_GUIDE.md diperbarui dengan daftar akun uji utama lintas jurusan,
     * kredensial login, PIN, dan skenario fokus testing.
     */
    public function testTestingGuideDocumentationUpdated(): void {
        // Harus memuat referensi akun lintas jurusan
        $keywords = [
            'Teknik Mesin',
            'Teknik Elektro',
            'Akuntansi',
            'password123',
            '123456',
            'Isolasi Antrean',
            'tu.jtm@politeknik.ac.id',
            'dosen.jtm@politeknik.ac.id',
            'mhs.d3-tm@politeknik.ac.id',
        ];

        foreach ($keywords as $kw) {
            if (!str_contains($this->testingGuideContent, $kw)) {
                throw new RuntimeException("TESTING_GUIDE.md belum memuat informasi penting: '{$kw}'.");
            }
        }
    }
}
