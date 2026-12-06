<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Position;
use App\Models\Document;
use Core\Database;
use PDO;
use RuntimeException;

class ChangeRouteDatabasePositionsTest {
    private PDO $db;
    private Position $positionModel;
    private Document $documentModel;
    private array $cleanupDocumentIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
        $this->positionModel = new Position();
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGetPositionsForDocumentUnitReturnsStructuralAndDefinitiveLecturers',
            'testDetailViewInjectsPositionsDataAndEliminatesHardcodedAvailableRoles',
            'testChangeRouteSavesCustomRouteWithDynamicVerifierId',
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
        $this->cleanupDocumentIds = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocumentIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocumentIds));
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
        }
    }

    /**
     * 1. Seam Model: Position::getPositionsForDocumentUnit harus mengambil posisi struktural
     *    unit prodi & jurusan induk beserta pejabat definitif, plus opsi fungsional institusi.
     */
    public function testGetPositionsForDocumentUnitReturnsStructuralAndDefinitiveLecturers(): void {
        if (!method_exists($this->positionModel, 'getPositionsForDocumentUnit')) {
            throw new RuntimeException("Metode Position::getPositionsForDocumentUnit belum diimplementasikan.");
        }

        // Unit 2 adalah Teknik Informatika (prodi di bawah Jurusan JTIK unit 1)
        $positions = $this->positionModel->getPositionsForDocumentUnit(2);

        if (empty($positions)) {
            throw new RuntimeException("getPositionsForDocumentUnit(2) mengembalikan array kosong.");
        }

        $names = array_column($positions, 'name');
        
        // Harus ada Kaprodi, Kajur, dan Sekretaris Jurusan
        $hasKaprodi = in_array('Kaprodi', $names, true);
        $hasKajur = in_array('Kajur', $names, true);
        $hasSekjur = in_array('Sekretaris Jurusan', $names, true);

        if (!$hasKaprodi || !$hasKajur || !$hasSekjur) {
            throw new RuntimeException("Posisi struktural lengkap (Kaprodi, Kajur, Sekretaris Jurusan) tidak ditemukan dalam hasil: " . implode(', ', $names));
        }

        // Periksa data definitif Kaprodi
        $kaprodiItem = null;
        foreach ($positions as $pos) {
            if ($pos['name'] === 'Kaprodi') {
                $kaprodiItem = $pos;
                break;
            }
        }

        if (!$kaprodiItem || empty($kaprodiItem['lecturer_user_id']) || empty($kaprodiItem['lecturer_name'])) {
            throw new RuntimeException("Data pejabat definitif untuk Kaprodi tidak terisi dengan benar.");
        }

        if (($kaprodiItem['is_functional'] ?? false) !== false) {
            throw new RuntimeException("Kaprodi harus ditandai sebagai posisi struktural (is_functional = false).");
        }

        // Periksa opsi peran fungsional institusi (seperti Dosen Pembimbing)
        $hasFunctional = false;
        foreach ($positions as $pos) {
            if (!empty($pos['is_functional']) && $pos['name'] === 'Dosen Pembimbing') {
                $hasFunctional = true;
                break;
            }
        }

        if (!$hasFunctional) {
            throw new RuntimeException("Opsi peran fungsional 'Dosen Pembimbing' tidak ditemukan dalam daftar posisi.");
        }
    }

    /**
     * 2. Seam View: detail.php harus mengeliminasi hardcoded availableRoles dan menggunakan positionsData dinamis.
     */
    public function testDetailViewInjectsPositionsDataAndEliminatesHardcodedAvailableRoles(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        $viewContent = file_get_contents($viewPath);

        // Pastikan array hardcoded const availableRoles = [...] telah dihapus
        if (strpos($viewContent, 'const availableRoles = [') !== false) {
            throw new RuntimeException("detail.php masih memiliki hardcoded array 'const availableRoles = ['. Harus dieliminasi.");
        }

        // Pastikan variabel positionsData atau positionsList diinjeksikan
        if (strpos($viewContent, 'positionsData') === false && strpos($viewContent, 'positionsList') === false) {
            throw new RuntimeException("detail.php tidak menginjeksikan data posisi dinamis (positionsData / positionsList).");
        }

        // Pastikan modal builder mendukung pemilihan verifikator untuk peran fungsional dan penguncian untuk struktural
        if (strpos($viewContent, 'onVerifierChange') === false && strpos($viewContent, 'lecturersData') === false) {
            throw new RuntimeException("detail.php belum memiliki hook / data untuk menangani pemilihan verifikator dosen aktif.");
        }
    }

    /**
     * 3. Seam Controller & Model: Kustomisasi alur approval transaksional dengan verifier_id dinamis.
     */
    public function testChangeRouteSavesCustomRouteWithDynamicVerifierId(): void {
        // Buat dokumen pengujian
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized
            ) VALUES (
                'TEST-ROUTE-04', 'Uji Kustomisasi Rute Posisi Dinamis', 'Keperluan Pengujian Unit',
                1, 2, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0
            )
        RETURNING id
        ");
        $stmtDoc->execute();
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        // Siapkan langkah dinamis:
        // Langkah 1: Dosen Pembimbing (Fungsional, user_id = 7) -> ACC (verify)
        // Langkah 2: Kaprodi (Struktural, user_id = 3) -> Tanda Tangan (sign)
        $newSteps = [
            [
                'step_order'  => 1,
                'role_label'  => 'Dosen Pembimbing',
                'verifier_id' => 7,
                'action_type' => 'verify',
            ],
            [
                'step_order'  => 2,
                'role_label'  => 'Kaprodi',
                'verifier_id' => 3,
                'action_type' => 'sign',
            ],
        ];

        $this->documentModel->customizeApprovalRoute($docId, 2, $newSteps, 'Uji penyesuaian alur berbasis database');

        $savedSteps = $this->documentModel->getVerificationSteps($docId);
        if (count($savedSteps) !== 2) {
            throw new RuntimeException("Jumlah langkah tersimpan diharapkan 2, ditemukan " . count($savedSteps));
        }

        if ((int) $savedSteps[0]['verifier_id'] !== 7) {
            throw new RuntimeException("Langkah 1 verifier_id diharapkan 7 (Dosen Pembimbing), ditemukan " . var_export($savedSteps[0]['verifier_id'], true));
        }

        if ((int) $savedSteps[1]['verifier_id'] !== 3) {
            throw new RuntimeException("Langkah 2 verifier_id diharapkan 3 (Kaprodi), ditemukan " . var_export($savedSteps[1]['verifier_id'], true));
        }

        if ($savedSteps[1]['action_type'] !== 'sign') {
            throw new RuntimeException("Langkah 2 action_type diharapkan 'sign', ditemukan " . $savedSteps[1]['action_type']);
        }
    }
}
