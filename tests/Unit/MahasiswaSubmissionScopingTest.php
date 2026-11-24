<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\SubmissionController;
use App\Models\DocumentType;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class MahasiswaSubmissionScopingTest {
    private PDO $db;
    private DocumentType $docTypeModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->docTypeModel = new DocumentType();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testModelSignersScopedToStudentAcademicUnit',
            'testModelSignersExcludesOtherDepartments',
            'testControllerDoesNotCallGetAllSignersForStudentForm',
            'testControllerCreatePassesScopedSignersToView',
            'testControllerStoreRejectsDosenFromAnotherDepartment',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    /**
     * Seam 1: Model Isolation - getSignersByUnit memfilter dosen sesuai unit akademik mahasiswa
     */
    public function testModelSignersScopedToStudentAcademicUnit(): void {
        // Unit 2 adalah Prodi TI di bawah JTIK (Unit 1)
        $signers = $this->docTypeModel->getSignersByUnit(2);
        if (empty($signers)) {
            throw new RuntimeException("Daftar dosen untuk unit 2 (Prodi TI) tidak boleh kosong.");
        }

        // Pastikan semua dosen yang dikembalikan berasal dari unit 2 atau unit 1
        foreach ($signers as $signer) {
            $unitId = (int) ($signer['academic_unit_id'] ?? 0);
            if ($unitId !== 1 && $unitId !== 2) {
                throw new RuntimeException("Dosen '{$signer['name']}' dengan unit ID {$unitId} tidak valid untuk mahasiswa TI (harus unit 1 atau 2).");
            }
        }
    }

    /**
     * Seam 1: Model Isolation - getSignersByUnit mengecualikan dosen jurusan lain
     */
    public function testModelSignersExcludesOtherDepartments(): void {
        $signers = $this->docTypeModel->getSignersByUnit(2);
        $signerNames = array_map(static fn (array $s): string => (string) ($s['name'] ?? ''), $signers);

        // Dosen dari unit lain: Yusuf Hakim (Mesin - 101), Sari Dewanti (Akuntansi - 104)
        if (in_array('Yusuf Hakim, S.T., M.Eng.', $signerNames, true)) {
            throw new RuntimeException("Dosen Teknik Mesin (Yusuf Hakim) tidak boleh muncul pada daftar dosen TI.");
        }
        if (in_array('Sari Dewanti, S.Ak., M.Ak.', $signerNames, true)) {
            throw new RuntimeException("Dosen Akuntansi (Sari Dewanti) tidak boleh muncul pada daftar dosen TI.");
        }
    }

    /**
     * Seam 2: Controller Flow - Memastikan SubmissionController tidak lagi memanggil getAllSigners()
     */
    public function testControllerDoesNotCallGetAllSignersForStudentForm(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php';
        if (!file_exists($controllerFile)) {
            throw new RuntimeException("Berkas controller {$controllerFile} tidak ditemukan.");
        }

        $code = file_get_contents($controllerFile);
        if (str_contains($code, 'getAllSigners()')) {
            throw new RuntimeException("SubmissionController masih memanggil getAllSigners(). Harap ganti dengan getSignersByUnit(\$academicUnitId).");
        }
    }

    /**
     * Seam 2: Controller Flow - Verifikasi kode pemanggilan getSignersByUnit pada method create()
     */
    public function testControllerCreatePassesScopedSignersToView(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php';
        $code = file_get_contents($controllerFile);

        // Pastikan getSignersByUnit dipanggil dengan $academicUnitId pada create()
        if (!preg_match('/create\s*\([^)]*\)\s*:[^{]*\{.*getSignersByUnit\(\s*\$academicUnitId\s*\)/s', $code)) {
            throw new RuntimeException("Method create() pada SubmissionController harus memanggil getSignersByUnit(\$academicUnitId).");
        }
    }

    /**
     * Seam 2: Controller Flow - Verifikasi kode validasi getSignersByUnit pada method store()
     */
    public function testControllerStoreRejectsDosenFromAnotherDepartment(): void {
        $controllerFile = BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php';
        $code = file_get_contents($controllerFile);

        // Pastikan store() mengambil allowedSigners menggunakan getSignersByUnit($academicUnitId)
        if (!preg_match('/store\s*\([^)]*\)\s*:[^{]*\{.*getSignersByUnit\(\s*\$academicUnitId\s*\)/s', $code)) {
            throw new RuntimeException("Method store() pada SubmissionController harus memvalidasi target dosen menggunakan getSignersByUnit(\$academicUnitId).");
        }
    }
}
