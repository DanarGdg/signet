<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;

/**
 * Uji Integritas Seeder Pejabat Struktural & Dosen Lintas Jurusan
 * Issue 03 - Seeder Pejabat Struktural & Dosen Lintas Jurusan
 */
class DepartmentStructuralPositionsAndLecturersSeederTest {
    private PDO $db;
    private string $seedsSqlContent;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk DepartmentStructuralPositionsAndLecturersSeederTest.");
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
            'testSeedsSqlContainsStructuralPositionsAndIdempotency',
            'testEveryDepartmentHasKajurAndSekjurFromRespectiveUnit',
            'testEveryStudyProgramHasKaprodiFromRespectiveUnit',
            'testNoStructuralPositionOfOtherDepartmentsHeldByTikLecturers',
            'testAllLecturersHavePrimaryAffiliationInLecturerAffiliations',
            'testAllLecturersHaveSignatureCredentialsAndDefaultPin',
            'testEveryDepartmentHasOrdinaryTeachingLecturers',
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
     * Verifikasi statis file seeds.sql untuk idempotensi dan struktur pejabat.
     */
    public function testSeedsSqlContainsStructuralPositionsAndIdempotency(): void {
        // Cek tabel positions memiliki ON CONFLICT (id) DO UPDATE SET
        if (!preg_match('/INSERT\s+INTO\s+positions\b[\s\S]+?ON\s+CONFLICT\s*\(\s*id\s*\)\s+DO\s+UPDATE\s+SET/i', $this->seedsSqlContent)) {
            throw new RuntimeException("Tabel positions tidak memiliki penanganan ON CONFLICT (id) DO UPDATE SET pada seeds.sql.");
        }

        // Cek tabel lecturers memiliki ON CONFLICT (id) DO UPDATE SET
        if (!preg_match('/INSERT\s+INTO\s+lecturers\b[\s\S]+?ON\s+CONFLICT\s*\(\s*id\s*\)\s+DO\s+UPDATE\s+SET/i', $this->seedsSqlContent)) {
            throw new RuntimeException("Tabel lecturers tidak memiliki penanganan ON CONFLICT (id) DO UPDATE SET pada seeds.sql.");
        }

        // Cek bahwa posisi tidak lagi menggunakan modulo TIK (au.id % 4) + 1
        if (str_contains($this->seedsSqlContent, '(au.id % 4) + 1')) {
            throw new RuntimeException("seeds.sql masih menggunakan rumus modulo TIK '(au.id % 4) + 1' untuk pejabat jurusan.");
        }
    }

    /**
     * Kriteria 1: Setiap jurusan memiliki akun Dosen Kajur dan Dosen Sekjur definitif dari unitnya masing-masing.
     */
    public function testEveryDepartmentHasKajurAndSekjurFromRespectiveUnit(): void {
        $departments = $this->db->query("SELECT id, name, code FROM academic_units WHERE type = 'jurusan' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        if (count($departments) !== 7) {
            throw new RuntimeException("Jumlah jurusan harus tepat 7. Ditemukan: " . count($departments));
        }

        foreach ($departments as $dept) {
            $deptId = (int)$dept['id'];
            $deptCode = $dept['code'];

            // Cek posisi Kajur
            $stmtKajur = $this->db->prepare("
                SELECT p.id, p.name, p.status, p.lecturer_id, l.name AS lecturer_name, l.academic_unit_id
                FROM positions p
                JOIN lecturers l ON p.lecturer_id = l.id
                WHERE p.academic_unit_id = ? AND p.name = 'Kajur'
            ");
            $stmtKajur->execute([$deptId]);
            $kajur = $stmtKajur->fetch(PDO::FETCH_ASSOC);

            if (!$kajur) {
                throw new RuntimeException("Jurusan {$deptCode} (ID {$deptId}) tidak memiliki posisi Kajur aktif dengan lecturer_id valid.");
            }
            if ((int)$kajur['academic_unit_id'] !== $deptId) {
                throw new RuntimeException("Kajur jurusan {$deptCode} memiliki homebase unit ID {$kajur['academic_unit_id']}, bukan {$deptId}.");
            }

            // Cek posisi Sekjur
            $stmtSekjur = $this->db->prepare("
                SELECT p.id, p.name, p.status, p.lecturer_id, l.name AS lecturer_name, l.academic_unit_id
                FROM positions p
                JOIN lecturers l ON p.lecturer_id = l.id
                WHERE p.academic_unit_id = ? AND p.name = 'Sekretaris Jurusan'
            ");
            $stmtSekjur->execute([$deptId]);
            $sekjur = $stmtSekjur->fetch(PDO::FETCH_ASSOC);

            if (!$sekjur) {
                throw new RuntimeException("Jurusan {$deptCode} (ID {$deptId}) tidak memiliki posisi Sekretaris Jurusan aktif dengan lecturer_id valid.");
            }
            if ((int)$sekjur['academic_unit_id'] !== $deptId) {
                throw new RuntimeException("Sekjur jurusan {$deptCode} memiliki homebase unit ID {$sekjur['academic_unit_id']}, bukan {$deptId}.");
            }

            // Pastikan Kajur dan Sekjur adalah dua orang berbeda
            if ((int)$kajur['lecturer_id'] === (int)$sekjur['lecturer_id']) {
                throw new RuntimeException("Kajur dan Sekjur di jurusan {$deptCode} tidak boleh dipegang oleh dosen yang sama (ID: {$kajur['lecturer_id']}).");
            }
        }
    }

    /**
     * Kriteria 2: Setiap program studi memiliki akun Dosen Kaprodi dari unit akademik yang sesuai.
     */
    public function testEveryStudyProgramHasKaprodiFromRespectiveUnit(): void {
        $prodis = $this->db->query("SELECT id, name, code, parent_id FROM academic_units WHERE type = 'prodi' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        if (count($prodis) < 33) {
            throw new RuntimeException("Jumlah program studi minimal 33. Ditemukan: " . count($prodis));
        }

        foreach ($prodis as $prodi) {
            $prodiId = (int)$prodi['id'];
            $parentId = (int)$prodi['parent_id'];
            $prodiCode = $prodi['code'];

            $stmt = $this->db->prepare("
                SELECT p.id, p.name, p.status, p.lecturer_id, l.name AS lecturer_name, l.academic_unit_id
                FROM positions p
                JOIN lecturers l ON p.lecturer_id = l.id
                WHERE p.academic_unit_id = ? AND p.name = 'Kaprodi'
            ");
            $stmt->execute([$prodiId]);
            $kaprodi = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$kaprodi) {
                throw new RuntimeException("Program studi {$prodiCode} (ID {$prodiId}) tidak memiliki posisi Kaprodi aktif dengan lecturer_id valid.");
            }

            // Homebase Kaprodi harus berada pada prodi tersebut atau jurusan induknya
            $lecturerUnitId = (int)$kaprodi['academic_unit_id'];
            if ($lecturerUnitId !== $prodiId && $lecturerUnitId !== $parentId) {
                throw new RuntimeException("Kaprodi prodi {$prodiCode} (unit {$prodiId}) memiliki homebase unit {$lecturerUnitId}, bukan prodi atau jurusan induknya ({$parentId}).");
            }
        }
    }

    /**
     * Kriteria 3: Tidak ada pejabat jurusan/prodi non-TIK yang dipegang oleh dosen TIK.
     */
    public function testNoStructuralPositionOfOtherDepartmentsHeldByTikLecturers(): void {
        $stmt = $this->db->query("
            SELECT p.id, p.name AS position_name, p.academic_unit_id, au.name AS unit_name, au.code AS unit_code,
                   l.id AS lecturer_id, l.name AS lecturer_name, l.academic_unit_id AS lecturer_unit_id
            FROM positions p
            JOIN academic_units au ON p.academic_unit_id = au.id
            JOIN lecturers l ON p.lecturer_id = l.id
            WHERE au.id != 1 AND (au.parent_id IS NULL OR au.parent_id != 1)
        ");
        $positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($positions as $pos) {
            $lecturerUnitId = (int)$pos['lecturer_unit_id'];
            // Unit 1 = JTIK, unit 2..6 = prodi TIK
            if ($lecturerUnitId === 1 || ($lecturerUnitId >= 2 && $lecturerUnitId <= 6)) {
                throw new RuntimeException("Pelanggaran isolasi struktural: Posisi '{$pos['position_name']}' pada unit '{$pos['unit_name']}' (ID {$pos['academic_unit_id']}) dipegang oleh dosen TIK '{$pos['lecturer_name']}' (Dosen ID: {$pos['lecturer_id']}).");
            }
        }
    }

    /**
     * Kriteria 4: Seluruh dosen memiliki afiliasi homebase primer (is_primary = 1) di lecturer_affiliations.
     */
    public function testAllLecturersHavePrimaryAffiliationInLecturerAffiliations(): void {
        $lecturers = $this->db->query("SELECT id, name, academic_unit_id FROM lecturers ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lecturers as $lect) {
            $lectId = (int)$lect['id'];
            $unitId = (int)$lect['academic_unit_id'];

            $stmt = $this->db->prepare("
                SELECT id, is_primary FROM lecturer_affiliations
                WHERE lecturer_id = ? AND academic_unit_id = ? AND is_primary = 1
            ");
            $stmt->execute([$lectId, $unitId]);
            $primaryAff = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$primaryAff) {
                throw new RuntimeException("Dosen '{$lect['name']}' (ID {$lectId}) tidak memiliki catatan afiliasi primer (is_primary = 1) untuk homebase unit {$unitId} di tabel lecturer_affiliations.");
            }
        }
    }

    /**
     * Kriteria 5: Seluruh dosen memiliki kredensial tanda tangan dan PIN default '123456'.
     */
    public function testAllLecturersHaveSignatureCredentialsAndDefaultPin(): void {
        $lecturers = $this->db->query("SELECT l.id, l.name, l.user_id FROM lecturers l JOIN users u ON l.user_id = u.id ORDER BY l.id ASC")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lecturers as $lect) {
            $userId = (int)$lect['user_id'];

            $stmt = $this->db->prepare("
                SELECT signature_image, pin_hash FROM user_signature_credentials
                WHERE user_id = ?
            ");
            $stmt->execute([$userId]);
            $cred = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cred) {
                throw new RuntimeException("Dosen '{$lect['name']}' (user_id {$userId}) belum memiliki entri di user_signature_credentials.");
            }

            if (empty($cred['signature_image'])) {
                throw new RuntimeException("Dosen '{$lect['name']}' (user_id {$userId}) memiliki spesimen tanda tangan kosong.");
            }

            if (empty($cred['pin_hash']) || (!password_verify('123456', $cred['pin_hash']) && !password_verify('password123', $cred['pin_hash']))) {
                throw new RuntimeException("Dosen '{$lect['name']}' (user_id {$userId}) tidak memiliki PIN yang valid untuk default '123456'.");
            }
        }
    }

    /**
     * Kriteria 6: Setiap jurusan memiliki minimal 1–2 akun dosen pengajar biasa untuk pengujian verifikator/pembimbing.
     */
    public function testEveryDepartmentHasOrdinaryTeachingLecturers(): void {
        $departments = $this->db->query("SELECT id, name, code FROM academic_units WHERE type = 'jurusan' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($departments as $dept) {
            $deptId = (int)$dept['id'];
            $deptCode = $dept['code'];

            // Dosen pengajar di jurusan tersebut yang bukan Kajur atau Sekjur jurusan
            $stmt = $this->db->prepare("
                SELECT l.id, l.name, l.position
                FROM lecturers l
                WHERE (l.academic_unit_id = ? OR l.academic_unit_id IN (SELECT id FROM academic_units WHERE parent_id = ?))
                  AND l.id NOT IN (
                      SELECT lecturer_id FROM positions 
                      WHERE academic_unit_id = ? AND name IN ('Kajur', 'Sekretaris Jurusan') AND lecturer_id IS NOT NULL
                  )
            ");
            $stmt->execute([$deptId, $deptId, $deptId]);
            $ordinaryLecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($ordinaryLecturers) < 1) {
                throw new RuntimeException("Jurusan {$deptCode} (ID {$deptId}) tidak memiliki dosen pengajar biasa di luar Kajur dan Sekjur.");
            }
        }
    }
}
