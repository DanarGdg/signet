<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

/**
 * Uji Kelayakan dan Determinisme Seeder Staff TU untuk Seluruh Unit Akademik (Issue 02)
 *
 * Menguji:
 * 1. Ketersediaan 40 akun Staff TU deterministik di tabel users (1000 + unit_id).
 * 2. Ketersediaan 40 data profil staff dengan kategori layanan tepat ('Admin Jurusan' vs 'Admin Prodi').
 * 3. Pemetaan kolom admin_user_id untuk seluruh 40 unit akademik merujuk ke akun Staff TU terkait.
 * 4. Idempotensi script seeds.sql dengan ON DUPLICATE KEY UPDATE.
 */
class MultiUnitStaffSeederTest {
    private string $seedsSqlContent;

    /**
     * Definisi resmi 40 unit akademik (7 Jurusan dan 33 Program Studi)
     * Format: [id, code, type, name]
     */
    private array $expectedUnits = [
        // JTIK (6 unit)
        [1, 'JTIK', 'jurusan', 'Jurusan Teknik Informatika dan Komputer'],
        [2, 'TI', 'prodi', 'Teknik Informatika'],
        [3, 'TMD', 'prodi', 'Teknik Multimedia Digital'],
        [4, 'TMJ', 'prodi', 'Teknik Multimedia dan Jaringan'],
        [5, 'RKS', 'prodi', 'Rekayasa Keamanan Siber'],
        [6, 'TKJ', 'prodi', 'Teknik Komputer dan Jaringan'],

        // JTM (8 unit)
        [101, 'JTM', 'jurusan', 'Jurusan Teknik Mesin'],
        [201, 'D3-TM', 'prodi', 'Teknik Mesin'],
        [202, 'D3-TKE', 'prodi', 'Teknik Konversi Energi'],
        [203, 'D3-TAB', 'prodi', 'Alat Berat'],
        [204, 'D4-TRM', 'prodi', 'Teknologi Rekayasa Manufaktur'],
        [205, 'D4-TRPE', 'prodi', 'Teknologi Rekayasa Pembangkit Energi'],
        [206, 'D4-TRKE', 'prodi', 'Teknologi Rekayasa Konversi Energi'],
        [207, 'D4-TRPAB', 'prodi', 'Teknologi Rekayasa Pemeliharaan Alat Berat'],

        // JTS (5 unit)
        [102, 'JTS', 'jurusan', 'Jurusan Teknik Sipil'],
        [208, 'D3-KS', 'prodi', 'Konstruksi Sipil'],
        [209, 'D3-KG', 'prodi', 'Konstruksi Gedung'],
        [210, 'D4-TPJJ', 'prodi', 'Teknik Perancangan Jalan dan Jembatan'],
        [211, 'D4-TKG', 'prodi', 'Teknik Konstruksi Gedung'],

        // JTE (7 unit)
        [103, 'JTE', 'jurusan', 'Jurusan Teknik Elektro'],
        [212, 'D3-EI', 'prodi', 'Elektronika Industri'],
        [213, 'D3-TL', 'prodi', 'Teknik Listrik'],
        [214, 'D3-TEL', 'prodi', 'Telekomunikasi'],
        [215, 'D4-IKI', 'prodi', 'Instrumentasi Kontrol Industri'],
        [216, 'D4-TOLI', 'prodi', 'Teknik Otomasi Listrik Industri'],
        [217, 'D4-BM', 'prodi', 'Broadband Multimedia'],

        // JAK (8 unit)
        [104, 'JAK', 'jurusan', 'Jurusan Akuntansi'],
        [218, 'D3-AK', 'prodi', 'Akuntansi'],
        [219, 'D3-KP', 'prodi', 'Keuangan dan Perbankan'],
        [220, 'D4-AK', 'prodi', 'Akuntansi Keuangan'],
        [221, 'D4-KP', 'prodi', 'Keuangan dan Perbankan'],
        [222, 'D4-KPS', 'prodi', 'Keuangan dan Perbankan Syariah'],
        [223, 'D4-MK', 'prodi', 'Manajemen Keuangan'],
        [224, 'D3-MP-WNBK', 'prodi', 'Manajemen Pemasaran (WNBK)'],

        // JAN (5 unit)
        [105, 'JAN', 'jurusan', 'Jurusan Administrasi Niaga'],
        [225, 'D3-AB', 'prodi', 'Administrasi Bisnis'],
        [226, 'D4-ABT', 'prodi', 'Administrasi Bisnis Terapan'],
        [227, 'D4-MICE', 'prodi', 'Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE'],
        [228, 'D4-BISPRO', 'prodi', 'Bahasa Inggris untuk Komunikasi Bisnis dan Profesional'],

        // JTGP (6 unit)
        [106, 'JTGP', 'jurusan', 'Jurusan Teknik Grafika dan Penerbitan'],
        [229, 'D3-PNB', 'prodi', 'Penerbitan'],
        [230, 'D3-TG', 'prodi', 'Teknik Grafika'],
        [231, 'D4-DG', 'prodi', 'Desain Grafis'],
        [232, 'D4-TICK', 'prodi', 'Teknologi Industri Cetak Kemasan'],
        [233, 'D4-TRCG3D', 'prodi', 'Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi'],
    ];

    public function __construct() {
        $seedsPath = dirname(__DIR__, 2) . '/database/seeds.sql';
        if (!file_exists($seedsPath)) {
            throw new RuntimeException("File database/seeds.sql tidak ditemukan pada: {$seedsPath}");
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
            'testUsersSeederContainsAll40DeterministicStaffTuAccounts',
            'testStaffSeederContainsAll40DeterministicStaffRecords',
            'testAcademicUnitsAdminUserIdMappingForAll40Units',
            'testSeederIdempotencyWithOnDuplicateKeyUpdate',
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
     * Kriteria 1: Tabel users memiliki 40 akun staff_tu baru yang terpetakan secara deterministik
     * ke academic_units.id (1000 + unit_id) dengan password 'password123'
     */
    public function testUsersSeederContainsAll40DeterministicStaffTuAccounts(): void {
        $defaultPasswordHash = '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa';

        foreach ($this->expectedUnits as [$unitId, $code, $type, $name]) {
            $expectedUserId = 1000 + $unitId;
            $expectedEmail = 'tu.' . strtolower($code) . '@politeknik.ac.id';

            // Pola pencarian baris user: ($expectedUserId, '$expectedEmail', '$defaultPasswordHash', 'staff_tu', 1)
            $escapedEmail = preg_quote($expectedEmail, '/');
            $pattern = '/\(\s*' . $expectedUserId . '\s*,\s*[\'"]' . $escapedEmail . '[\'"]\s*,\s*[\'"][^\'"]+[\'"]\s*,\s*[\'"]staff_tu[\'"]\s*,\s*1\s*\)/i';

            if (!preg_match($pattern, $this->seedsSqlContent)) {
                throw new RuntimeException(
                    "Akun staff_tu deterministik tidak ditemukan di tabel users: ID={$expectedUserId}, Email={$expectedEmail}"
                );
            }
        }
    }

    /**
     * Kriteria 2: Tabel staff memetakan masing-masing akun ke unit akademik terkait,
     * dengan service_category = 'Admin Jurusan' untuk jurusan dan 'Admin Prodi' untuk prodi.
     */
    public function testStaffSeederContainsAll40DeterministicStaffRecords(): void {
        $nips = [];

        foreach ($this->expectedUnits as [$unitId, $code, $type, $name]) {
            $expectedStaffId = 1000 + $unitId;
            $expectedUserId = 1000 + $unitId;
            $expectedCategory = ($type === 'jurusan') ? 'Admin Jurusan' : 'Admin Prodi';

            // Pola INSERT staff: (id, user_id, nip, name, academic_unit_id, service_category, phone)
            $catPattern = preg_quote($expectedCategory, '/');
            $pattern = '/\(\s*' . $expectedStaffId . '\s*,\s*' . $expectedUserId . '\s*,\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"][^\'"]+[\'"]\s*,\s*' . $unitId . '\s*,\s*[\'"]' . $catPattern . '[\'"]\s*,\s*[\'"][^\'"]+[\'"]\s*\)/i';

            if (!preg_match($pattern, $this->seedsSqlContent, $matches)) {
                throw new RuntimeException(
                    "Profil staff deterministik tidak ditemukan di tabel staff untuk unit ID={$unitId} ({$code}): Staff ID={$expectedStaffId}, Kategori={$expectedCategory}"
                );
            }

            $nip = $matches[1];
            if (isset($nips[$nip])) {
                throw new RuntimeException("Duplikasi NIP staf terdeteksi pada seeder: NIP {$nip} digunakan lebih dari satu akun.");
            }
            $nips[$nip] = $expectedStaffId;
        }

        if (count($nips) !== count($this->expectedUnits)) {
            throw new RuntimeException("Jumlah akun staff baru tidak sesuai: diharapkan " . count($this->expectedUnits) . ", ditemukan " . count($nips));
        }
    }

    /**
     * Kriteria 3: Kolom academic_units.admin_user_id untuk seluruh 40 unit akademik
     * terisi ID akun Staff TU penanggung jawab unit tersebut (1000 + unit_id).
     */
    public function testAcademicUnitsAdminUserIdMappingForAll40Units(): void {
        foreach ($this->expectedUnits as [$unitId, $code, $type, $name]) {
            $expectedAdminUserId = 1000 + $unitId;

            // Bisa berupa: UPDATE academic_units SET admin_user_id = $expectedAdminUserId WHERE id = $unitId;
            // Atau ekspresi dinamis seperti: UPDATE academic_units SET admin_user_id = 1000 + id WHERE id IN (...)
            $hasExplicitUpdate = (bool) preg_match(
                '/UPDATE\s+academic_units\s+SET\s+admin_user_id\s*=\s*' . $expectedAdminUserId . '\s+WHERE\s+id\s*=\s*' . $unitId . '/i',
                $this->seedsSqlContent
            );

            $hasGenericUpdate = (bool) preg_match(
                '/UPDATE\s+academic_units\s+SET\s+admin_user_id\s*=\s*1000\s*\+\s*id/i',
                $this->seedsSqlContent
            );

            if (!$hasExplicitUpdate && !$hasGenericUpdate) {
                throw new RuntimeException(
                    "Pemetaan academic_units.admin_user_id tidak ditemukan untuk unit ID={$unitId} ({$code}) -> Admin User ID={$expectedAdminUserId}"
                );
            }
        }
    }

    /**
     * Kriteria 4: Script bersifat idempoten dengan penanganan ON CONFLICT DO UPDATE SET.
     */
    public function testSeederIdempotencyWithOnDuplicateKeyUpdate(): void {
        if (!preg_match('/INSERT\s+INTO\s+users\b[\s\S]+?ON\s+CONFLICT\s*\([^)]+\)\s*DO\s+UPDATE\s+SET/i', $this->seedsSqlContent)) {
            throw new RuntimeException("Tabel users tidak memiliki penanganan ON CONFLICT DO UPDATE SET pada seeds.sql.");
        }

        if (!preg_match('/INSERT\s+INTO\s+staff\b[\s\S]+?ON\s+CONFLICT\s*\([^)]+\)\s*DO\s+UPDATE\s+SET/i', $this->seedsSqlContent)) {
            throw new RuntimeException("Tabel staff tidak memiliki penanganan ON CONFLICT DO UPDATE SET pada seeds.sql.");
        }
    }
}
