<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Penyelarasan Pejabat Struktural Riil PNJ di JTIK (Issue 01)
 */
class RealPnjStructuralOfficialsSeederTest {
    private PDO $db;
    private string $seedsSqlContent;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk RealPnjStructuralOfficialsSeederTest.");
        }
        $this->db = $db;

        $seedsPath = dirname(__DIR__, 2) . '/database/seeds.sql';
        if (!file_exists($seedsPath)) {
            throw new RuntimeException("File database/seeds.sql tidak ditemukan.");
        }
        $content = file_get_contents($seedsPath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca database/seeds.sql");
        }
        $this->seedsSqlContent = $content;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testSeedsSqlHasIdempotentLecturersUpdateWithNip',
            'testLecturersTableHasRealPnjOfficialsProfiles',
            'testPositionsAndHistoryConnectRealPnjOfficials',
            'testOfficialsHaveActiveSignatureCredentialsAndPin',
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
     * Memastikan seeds.sql memiliki klausa ON DUPLICATE KEY UPDATE yang mengikutsertakan nip.
     */
    public function testSeedsSqlHasIdempotentLecturersUpdateWithNip(): void {
        if (!preg_match('/INSERT\s+INTO\s+lecturers\b([^;]+);/i', $this->seedsSqlContent, $matches)) {
            throw new RuntimeException("Statement INSERT INTO lecturers tidak ditemukan di seeds.sql.");
        }
        $lecturersBlock = $matches[1];
        if (!preg_match('/ON\s+CONFLICT\s*\([^)]+\)\s*DO\s+UPDATE\s+SET/i', $lecturersBlock)) {
            throw new RuntimeException("Tabel lecturers tidak memiliki ON CONFLICT (...) DO UPDATE SET.");
        }
        if (!preg_match('/nip\s*=\s*EXCLUDED\.nip/i', $lecturersBlock)) {
            throw new RuntimeException("Klausa ON CONFLICT (...) DO UPDATE SET pada tabel lecturers di seeds.sql belum mengupdate kolom nip.");
        }
    }

    /**
     * Memastikan data profil dosen di tabel lecturers dan akun users untuk Unit ID 1 s.d. 6
     * diperbarui dengan data pejabat riil PNJ.
     */
    public function testLecturersTableHasRealPnjOfficialsProfiles(): void {
        $expectedOfficials = [
            1 => [ // Kaprodi TI (homebase Jurusan JTIK)
                'user_id' => 3,
                'name' => 'Bambang Warsuta, S.Kom., M.T.I.',
                'nip' => '197300781002045008',
                'academic_unit_id' => 1,
                'position_substr' => 'Teknik Informatika',
            ],
            2 => [ // Kajur JTIK
                'user_id' => 4,
                'name' => 'Dr. Hata Maulana, S.Si., M.T.',
                'nip' => '197905042006041002',
                'academic_unit_id' => 1,
                'position_substr' => 'Ketua Jurusan',
            ],
            2003 => [ // Kaprodi TMD (homebase Jurusan JTIK)
                'user_id' => 2003,
                'name' => 'Mira Rosalina, S.Pd., M.T.',
                'nip' => '198001012005012003',
                'academic_unit_id' => 1,
                'position_substr' => 'Teknik Multimedia Digital',
            ],
            2004 => [ // Kaprodi TMJ (homebase Jurusan JTIK)
                'user_id' => 2004,
                'name' => 'Susana Dwi Yulianti, M.Kom.',
                'nip' => '198102022006021004',
                'academic_unit_id' => 1,
                'position_substr' => 'Teknik Multimedia dan Jaringan',
            ],
            2005 => [ // Kaprodi RKS (homebase Jurusan JTIK)
                'user_id' => 2005,
                'name' => 'Iik Muhamad Malik Matin, S.Kom., M.T.',
                'nip' => '199408202022031009',
                'academic_unit_id' => 1,
                'position_substr' => 'Rekayasa Keamanan Siber',
            ],
            2006 => [ // Kaprodi TKJ (homebase Jurusan JTIK)
                'user_id' => 2006,
                'name' => 'Eko Prasetyo, S.T., M.Kom.',
                'nip' => '198304042008041006',
                'academic_unit_id' => 1,
                'position_substr' => 'Teknik Komputer dan Jaringan',
            ],
        ];

        foreach ($expectedOfficials as $lecturerId => $exp) {
            $stmt = $this->db->prepare("SELECT id, user_id, nip, name, academic_unit_id, position, phone FROM lecturers WHERE id = ?");
            $stmt->execute([$lecturerId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException("Dosen ID {$lecturerId} tidak ditemukan di database.");
            }

            if ($row['name'] !== $exp['name']) {
                throw new RuntimeException("Nama dosen ID {$lecturerId} tidak sesuai. Diharapkan: '{$exp['name']}', Ditemukan: '{$row['name']}'.");
            }

            if ($row['nip'] !== $exp['nip']) {
                throw new RuntimeException("NIP dosen ID {$lecturerId} tidak sesuai. Diharapkan: '{$exp['nip']}', Ditemukan: '{$row['nip']}'.");
            }

            if ((int)$row['user_id'] !== $exp['user_id']) {
                throw new RuntimeException("User ID dosen ID {$lecturerId} tidak sesuai. Diharapkan: {$exp['user_id']}, Ditemukan: {$row['user_id']}.");
            }

            if ((int)$row['academic_unit_id'] !== $exp['academic_unit_id']) {
                throw new RuntimeException("Unit akademik dosen ID {$lecturerId} tidak sesuai. Diharapkan: {$exp['academic_unit_id']}, Ditemukan: {$row['academic_unit_id']}.");
            }

            if (!str_contains($row['position'], $exp['position_substr'])) {
                throw new RuntimeException("Jabatan dosen ID {$lecturerId} ('{$row['position']}') tidak memuat '{$exp['position_substr']}'.");
            }

            if (empty($row['phone'])) {
                throw new RuntimeException("Nomor kontak dosen ID {$lecturerId} tidak boleh kosong.");
            }
        }
    }

    /**
     * Memastikan jabatan struktural di tabel positions menghubungkan Kajur JTIK dan
     * para Kaprodi definitif ke ID dosen PNJ yang sesuai.
     */
    public function testPositionsAndHistoryConnectRealPnjOfficials(): void {
        $expectedPositions = [
            1001 => ['name' => 'Kajur', 'unit' => 1, 'lecturer_id' => 2],
            3002 => ['name' => 'Kaprodi', 'unit' => 2, 'lecturer_id' => 1],
            3003 => ['name' => 'Kaprodi', 'unit' => 3, 'lecturer_id' => 2003],
            3004 => ['name' => 'Kaprodi', 'unit' => 4, 'lecturer_id' => 2004],
            3005 => ['name' => 'Kaprodi', 'unit' => 5, 'lecturer_id' => 2005],
            3006 => ['name' => 'Kaprodi', 'unit' => 6, 'lecturer_id' => 2006],
        ];

        foreach ($expectedPositions as $posId => $exp) {
            $stmt = $this->db->prepare("SELECT id, name, academic_unit_id, lecturer_id, status FROM positions WHERE id = ?");
            $stmt->execute([$posId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException("Posisi ID {$posId} tidak ditemukan di database.");
            }

            if ((int)$row['lecturer_id'] !== $exp['lecturer_id']) {
                throw new RuntimeException("Posisi ID {$posId} ({$exp['name']}) terhubung ke lecturer_id {$row['lecturer_id']}, diharapkan {$exp['lecturer_id']}.");
            }

            if ((int)$row['academic_unit_id'] !== $exp['unit']) {
                throw new RuntimeException("Posisi ID {$posId} memiliki academic_unit_id {$row['academic_unit_id']}, diharapkan {$exp['unit']}.");
            }

            if ($row['status'] !== 'definitif') {
                throw new RuntimeException("Status posisi ID {$posId} harus 'definitif', ditemukan '{$row['status']}'.");
            }
        }
    }

    /**
     * Memastikan seluruh pejabat PNJ memiliki kredensial penandatanganan aktif di tabel
     * user_signature_credentials dengan spesimen tanda tangan dan PIN default yang valid.
     */
    public function testOfficialsHaveActiveSignatureCredentialsAndPin(): void {
        $userIds = [3, 4, 2003, 2004, 2005, 2006];

        foreach ($userIds as $uid) {
            $stmt = $this->db->prepare("SELECT signature_image, pin_hash FROM user_signature_credentials WHERE user_id = ?");
            $stmt->execute([$uid]);
            $cred = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cred) {
                throw new RuntimeException("User ID {$uid} tidak memiliki kredensial penandatanganan di user_signature_credentials.");
            }

            if (empty($cred['signature_image'])) {
                throw new RuntimeException("Spesimen tanda tangan untuk User ID {$uid} tidak boleh kosong.");
            }

            if (empty($cred['pin_hash']) || (!password_verify('123456', $cred['pin_hash']) && !password_verify('password123', $cred['pin_hash']))) {
                throw new RuntimeException("PIN hash untuk User ID {$uid} tidak valid untuk PIN '123456'.");
            }
        }
    }
}
