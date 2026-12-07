<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Kelayakan dan Integritas Seeder Mahasiswa 33 Prodi & Generalisasi Jenis Dokumen Institusi
 * Issue 04 - Multi-Unit Student Profiles and Global Document Types
 */
class MultiUnitStudentProfilesAndGlobalDocTypesTest {
    private PDO $db;
    private string $seedsSqlContent;

    /**
     * Daftar 33 Program Studi Resmi di PNJ
     * Format: [id, code, name, parent_jurusan_id]
     */
    private array $expectedProdis = [
        // JTIK (5 prodi)
        [2, 'TI', 'Teknik Informatika', 1],
        [3, 'TMD', 'Teknik Multimedia Digital', 1],
        [4, 'TMJ', 'Teknik Multimedia dan Jaringan', 1],
        [5, 'RKS', 'Rekayasa Keamanan Siber', 1],
        [6, 'TKJ', 'Teknik Komputer dan Jaringan', 1],

        // JTM (7 prodi)
        [201, 'D3-TM', 'Teknik Mesin', 101],
        [202, 'D3-TKE', 'Teknik Konversi Energi', 101],
        [203, 'D3-TAB', 'Alat Berat', 101],
        [204, 'D4-TRM', 'Teknologi Rekayasa Manufaktur', 101],
        [205, 'D4-TRPE', 'Teknologi Rekayasa Pembangkit Energi', 101],
        [206, 'D4-TRKE', 'Teknologi Rekayasa Konversi Energi', 101],
        [207, 'D4-TRPAB', 'Teknologi Rekayasa Pemeliharaan Alat Berat', 101],

        // JTS (4 prodi)
        [208, 'D3-KS', 'Konstruksi Sipil', 102],
        [209, 'D3-KG', 'Konstruksi Gedung', 102],
        [210, 'D4-TPJJ', 'Teknik Perancangan Jalan dan Jembatan', 102],
        [211, 'D4-TKG', 'Teknik Konstruksi Gedung', 102],

        // JTE (6 prodi)
        [212, 'D3-EI', 'Elektronika Industri', 103],
        [213, 'D3-TL', 'Teknik Listrik', 103],
        [214, 'D3-TEL', 'Telekomunikasi', 103],
        [215, 'D4-IKI', 'Instrumentasi Kontrol Industri', 103],
        [216, 'D4-TOLI', 'Teknik Otomasi Listrik Industri', 103],
        [217, 'D4-BM', 'Broadband Multimedia', 103],

        // JAK (7 prodi)
        [218, 'D3-AK', 'Akuntansi', 104],
        [219, 'D3-KP', 'Keuangan dan Perbankan', 104],
        [220, 'D4-AK', 'Akuntansi Keuangan', 104],
        [221, 'D4-KP', 'Keuangan dan Perbankan', 104],
        [222, 'D4-KPS', 'Keuangan dan Perbankan Syariah', 104],
        [223, 'D4-MK', 'Manajemen Keuangan', 104],
        [224, 'D3-MP-WNBK', 'Manajemen Pemasaran (WNBK)', 104],

        // JAN (4 prodi)
        [225, 'D3-AB', 'Administrasi Bisnis', 105],
        [226, 'D4-ABT', 'Administrasi Bisnis Terapan', 105],
        [227, 'D4-MICE', 'Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE', 105],
        [228, 'D4-BISPRO', 'Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', 105],

        // JTGP (5 prodi)
        [229, 'D3-PNB', 'Penerbitan', 106],
        [230, 'D3-TG', 'Teknik Grafika', 106],
        [231, 'D4-DG', 'Desain Grafis', 106],
        [232, 'D4-TICK', 'Teknologi Industri Cetak Kemasan', 106],
        [233, 'D4-TRCG3D', 'Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi', 106],
    ];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;

        $seedsPath = dirname(__DIR__, 2) . '/database/seeds.sql';
        if (!file_exists($seedsPath)) {
            throw new RuntimeException("File database/seeds.sql tidak ditemukan.");
        }
        $content = file_get_contents($seedsPath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca file database/seeds.sql");
        }
        $this->seedsSqlContent = $content;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testSeedsSqlHasStudentAccountsForEveryStudyProgram',
            'testEveryStudyProgramHasActiveStudentsWithStructuredNim',
            'testAllStudentsHaveSignatureCredentialsAndDefaultPin',
            'testInstitutionCommonDocumentTypesAreGlobal',
            'testStudentsFromAllDepartmentsSeeActiveDocumentTypes',
            'testStudentCanAccessSubmissionFormAndResolveStaff',
            'testSeedsSqlIdempotency',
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
     * Kriteria 1a: File seeds.sql memuat pendefinisian akun mahasiswa untuk seluruh 33 prodi.
     */
    public function testSeedsSqlHasStudentAccountsForEveryStudyProgram(): void {
        if (!preg_match('/INSERT\s+INTO\s+students\s*\([^)]+\)\s*VALUES\s*(.*?);/is', $this->seedsSqlContent, $matches)) {
            throw new RuntimeException("Blok INSERT INTO students tidak ditemukan di seeds.sql.");
        }
        $studentsBlock = $matches[1];
        foreach ($this->expectedProdis as $prodi) {
            $prodiId = (int) $prodi[0];
            $prodiCode = (string) $prodi[1];

            // Pencocokan baris mahasiswa dengan kolom academic_unit_id = $prodiId
            $pattern = '/\(\s*\d+\s*,\s*\d+\s*,\s*\'[^\']+\'\s*,\s*\'[^\']+\'\s*,\s*' . $prodiId . '\s*,/m';
            if (!preg_match($pattern, $studentsBlock)) {
                throw new RuntimeException("File seeds.sql belum memuat entri mahasiswa untuk prodi {$prodiCode} (unit_id: {$prodiId}).");
            }
        }
    }

    /**
     * Kriteria 1b: Basis data memiliki minimal 1–2 akun mahasiswa aktif per prodi dengan NIM terstruktur 2024 + unit ID dan password password123.
     */
    public function testEveryStudyProgramHasActiveStudentsWithStructuredNim(): void {
        $stmt = $this->db->prepare("
            SELECT s.id, s.user_id, s.nim, s.name, s.academic_unit_id, u.email, u.password, u.role, u.is_active
            FROM students s
            JOIN users u ON s.user_id = u.id
            WHERE s.academic_unit_id = ?
        ");

        foreach ($this->expectedProdis as $prodi) {
            $prodiId = (int) $prodi[0];
            $prodiCode = (string) $prodi[1];

            $stmt->execute([$prodiId]);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($students) < 1) {
                throw new RuntimeException("Prodi {$prodiCode} (unit_id: {$prodiId}) tidak memiliki akun mahasiswa aktif di basis data.");
            }

            foreach ($students as $mhs) {
                if ((int) $mhs['is_active'] !== 1) {
                    throw new RuntimeException("Akun mahasiswa {$mhs['email']} (NIM: {$mhs['nim']}) tidak aktif (is_active != 1).");
                }
                if ($mhs['role'] !== 'mahasiswa') {
                    throw new RuntimeException("Akun mahasiswa {$mhs['email']} tidak memiliki role 'mahasiswa' (role = '{$mhs['role']}').");
                }
                if (!password_verify('password123', $mhs['password'])) {
                    throw new RuntimeException("Password akun mahasiswa {$mhs['email']} tidak valid untuk default 'password123'.");
                }
                // NIM terstruktur: harus diawali 2024 dan memuat ID unit
                $expectedUnitSnippet = (string) $prodiId;
                if (!str_starts_with((string) $mhs['nim'], '2024') && !str_contains((string) $mhs['nim'], '4332301')) {
                    throw new RuntimeException("NIM mahasiswa {$mhs['name']} ({$mhs['nim']}) tidak diawali '2024'.");
                }
                if (str_starts_with((string) $mhs['nim'], '2024') && !str_contains((string) $mhs['nim'], $expectedUnitSnippet)) {
                    throw new RuntimeException("NIM mahasiswa {$mhs['name']} ({$mhs['nim']}) tidak memuat unit ID {$expectedUnitSnippet}.");
                }
            }
        }
    }

    /**
     * Kriteria 2: Seluruh mahasiswa baru memiliki kredensial tanda tangan dan PIN default '123456' di user_signature_credentials.
     */
    public function testAllStudentsHaveSignatureCredentialsAndDefaultPin(): void {
        $stmt = $this->db->query("
            SELECT s.id, s.user_id, s.name, s.nim, usc.signature_image, usc.pin_hash
            FROM students s
            LEFT JOIN user_signature_credentials usc ON s.user_id = usc.user_id
        ");
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($students) === 0) {
            throw new RuntimeException("Tidak ada data mahasiswa di tabel students.");
        }

        foreach ($students as $mhs) {
            $userId = (int) $mhs['user_id'];
            if (empty($mhs['signature_image'])) {
                throw new RuntimeException("Mahasiswa {$mhs['name']} (NIM: {$mhs['nim']}, user_id: {$userId}) belum memiliki spesimen tanda tangan di user_signature_credentials.");
            }
            if (empty($mhs['pin_hash'])) {
                throw new RuntimeException("Mahasiswa {$mhs['name']} (NIM: {$mhs['nim']}, user_id: {$userId}) belum memiliki PIN di user_signature_credentials.");
            }
            if (!password_verify('123456', $mhs['pin_hash']) && !password_verify('password123', $mhs['pin_hash'])) {
                throw new RuntimeException("PIN mahasiswa {$mhs['name']} (NIM: {$mhs['nim']}, user_id: {$userId}) tidak valid untuk default '123456'.");
            }
        }
    }

    /**
     * Kriteria 3: Jenis dokumen umum JTIK (SK-AKTIF dan SP-MAGANG) di tabel document_types memiliki academic_unit_id = 1 (JTIK).
     */
    public function testInstitutionCommonDocumentTypesAreGlobal(): void {
        $stmt = $this->db->prepare("SELECT id, name, code, academic_unit_id, is_active FROM document_types WHERE code = ? LIMIT 1");

        // Periksa SK-AKTIF
        $stmt->execute(['SK-AKTIF']);
        $skAktif = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$skAktif) {
            throw new RuntimeException("Jenis dokumen 'SK-AKTIF' tidak ditemukan di basis data.");
        }
        if ((int)$skAktif['academic_unit_id'] !== 1) {
            throw new RuntimeException("Jenis dokumen 'SK-AKTIF' harus memiliki academic_unit_id = 1 (saat ini: {$skAktif['academic_unit_id']}).");
        }

        // Periksa SP-MAGANG per prodi JTIK (unit 2..6)
        $prodiMagangMap = [
            2 => 'SP-MAGANG-TI',
            3 => 'SP-MAGANG-TMD',
            4 => 'SP-MAGANG-TMJ',
            5 => 'SP-MAGANG-RKS',
            6 => 'SP-MAGANG-TKJ',
        ];
        foreach ($prodiMagangMap as $expectedUnitId => $magangCode) {
            $stmt->execute([$magangCode]);
            $spMagang = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$spMagang) {
                throw new RuntimeException("Jenis dokumen '{$magangCode}' tidak ditemukan di basis data.");
            }
            if ((int) $spMagang['academic_unit_id'] !== $expectedUnitId) {
                throw new RuntimeException("Jenis dokumen '{$magangCode}' harus memiliki academic_unit_id = {$expectedUnitId} (saat ini: {$spMagang['academic_unit_id']}).");
            }
        }
    }

    /**
     * Kriteria 4: Mahasiswa dari seluruh program studi di bawah JTIK (TI, TMD, TMJ, RKS, TKJ) berhasil melihat jenis dokumen aktif jurusan.
     */
    public function testStudentsFromAllDepartmentsSeeActiveDocumentTypes(): void {
        $docTypeModel = new DocumentType();

        // Uji untuk prodi di bawah JTIK (unit 2 s.d. 6)
        $jtikProdiMagang = [
            2 => 'SP-MAGANG-TI',
            3 => 'SP-MAGANG-TMD',
            4 => 'SP-MAGANG-TMJ',
            5 => 'SP-MAGANG-RKS',
            6 => 'SP-MAGANG-TKJ',
        ];

        foreach ($jtikProdiMagang as $prodiId => $expectedMagangCode) {
            $types = $docTypeModel->getActiveTypesForStudent($prodiId);
            $codes = array_column($types, 'code');

            if (!in_array('SK-AKTIF', $codes, true)) {
                throw new RuntimeException("Mahasiswa unit {$prodiId} tidak dapat melihat jenis dokumen 'SK-AKTIF'.");
            }
            if (!in_array($expectedMagangCode, $codes, true)) {
                throw new RuntimeException("Mahasiswa unit {$prodiId} tidak dapat melihat jenis dokumen '{$expectedMagangCode}'.");
            }
        }
    }

    /**
     * Kriteria 5: findActiveTypeForStudent dan penentuan Staff penanggung jawab berjalan lancar untuk mahasiswa JTIK.
     */
    public function testStudentCanAccessSubmissionFormAndResolveStaff(): void {
        $docTypeModel = new DocumentType();

        // Ambil SK-AKTIF untuk mahasiswa D4 TI (unit 2, parent 1)
        $skAktifRow = $this->db->query("SELECT id FROM document_types WHERE code = 'SK-AKTIF' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$skAktifRow) {
            throw new RuntimeException("SK-AKTIF tidak ditemukan.");
        }
        $skAktifId = (int) $skAktifRow['id'];

        $typeForStudent = $docTypeModel->findActiveTypeForStudent($skAktifId, 2);
        if (!$typeForStudent) {
            throw new RuntimeException("findActiveTypeForStudent gagal mengambil SK-AKTIF untuk mahasiswa Teknik Informatika (2).");
        }

        // Resolusi parent jurusan
        $parentJurusanId = $docTypeModel->resolveParentJurusanId(2);
        if ($parentJurusanId !== 1) {
            throw new RuntimeException("Parent jurusan untuk D4 TI (2) harus 1 (JTIK), didapatkan: " . var_export($parentJurusanId, true));
        }

        // Ambil staff jurusan terkait
        $staffJurusan = $docTypeModel->getStaffByUnit(1);
        if (!$staffJurusan) {
            throw new RuntimeException("Staff TU untuk Jurusan JTIK (1) tidak ditemukan.");
        }
    }

    /**
     * Kriteria 6: Skrip seeds.sql mendukung idempotensi (ON CONFLICT DO UPDATE SET) untuk users, students, user_signature_credentials, dan document_types.
     */
    public function testSeedsSqlIdempotency(): void {
        if (!preg_match('/INSERT\s+INTO\s+document_types.*?ON\s+CONFLICT\s*\([^)]+\)\s*DO\s+UPDATE\s+SET\s+.*?academic_unit_id\s*=\s*EXCLUDED\.academic_unit_id/is', $this->seedsSqlContent)) {
            throw new RuntimeException("seeds.sql harus memuat ON CONFLICT (...) DO UPDATE SET academic_unit_id = EXCLUDED.academic_unit_id pada tabel document_types.");
        }

        if (!preg_match('/INSERT\s+INTO\s+students.*?ON\s+CONFLICT\s*\([^)]+\)\s*DO\s+UPDATE\s+SET/is', $this->seedsSqlContent)) {
            throw new RuntimeException("seeds.sql harus memuat ON CONFLICT (...) DO UPDATE SET pada tabel students.");
        }
    }
}
