<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\DosenDashboard;
use App\Models\StaffSubmission;
use App\Models\Submission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;

/**
 * Ticket 05: Dukungan Multi-Jurusan pada Pengajuan Langsung Mahasiswa,
 * Staff Submission, dan Resolusi Pejabat Berbasis `positions`.
 */
class MultiJurusanSubmissionAndPositionResolutionTest {
    private PDO $db;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGetSignersByUnitIncludesSecondaryLecturerAffiliations',
            'testPositionsForReadsStructuralPositionsAndLecturerAffiliations',
            'testDefaultStepsForResolvesKaprodiFromPositionsWhenHomebaseIsJurusan',
            'testSubmissionResolveOfficialForDisplayPrioritizesPositions',
            'testDocumentWorkflowPrioritizesPositionsForKaprodiKajurSekjur',
            'testDosenDashboardResolveStructuralRoleForUserDetectsKaprodiAcrossUnit',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    public function testGetSignersByUnitIncludesSecondaryLecturerAffiliations(): void {
        $this->db->beginTransaction();
        try {
            // Pastikan Dr. Budi Santoso (lecturer_id=3, homebase JTIK=1) memiliki afiliasi sekunder ke JTE (103).
            $this->db->exec("
                INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
                VALUES (3, 103, 0)
                ON CONFLICT DO NOTHING
            ");

            $jteProdiStmt = $this->db->query("SELECT id FROM academic_units WHERE parent_id = 103 AND type = 'prodi' ORDER BY id ASC LIMIT 1");
            $jteProdiId = (int) ($jteProdiStmt->fetchColumn() ?: 0);
            $this->assertTrue($jteProdiId > 0, 'Prodi di bawah JTE (103) harus tersedia.');

            $docTypeModel = new DocumentType();

            $jurusanSigners = $docTypeModel->getSignersByUnit(103);
            $jurusanIds = array_map(static fn (array $r): int => (int) $r['lecturer_id'], $jurusanSigners);
            $this->assertTrue(
                in_array(3, $jurusanIds, true),
                'getSignersByUnit(103) harus menyertakan Dr. Budi Santoso melalui lecturer_affiliations.'
            );

            $prodiSigners = $docTypeModel->getSignersByUnit($jteProdiId);
            $prodiIds = array_map(static fn (array $r): int => (int) $r['lecturer_id'], $prodiSigners);
            $this->assertTrue(
                in_array(3, $prodiIds, true),
                "getSignersByUnit({$jteProdiId}) untuk mahasiswa prodi di bawah JTE harus menyertakan Dr. Budi Santoso."
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testPositionsForReadsStructuralPositionsAndLecturerAffiliations(): void {
        $this->db->beginTransaction();
        try {
            // Simulasikan kondisi pasca-ADR-0017: Kaprodi (lecturer_id=1) ber-homebase di Jurusan (1)
            // dengan teks lecturers.position generik, sedangkan jabatan Kaprodi Prodi TI (2) ada di positions.
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Dosen Pengajar' WHERE id = 1");
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES (3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = EXCLUDED.lecturer_id,
                    status = EXCLUDED.status
            ");
            $this->db->exec("
                INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
                VALUES (3, 103, 0)
                ON CONFLICT DO NOTHING
            ");

            $staffModel = new StaffSubmission();

            $jtikPositions = $staffModel->positionsFor([1, 2, 3, 4, 5, 6]);
            $kaprodiRow = null;
            foreach ($jtikPositions as $pos) {
                if ((int) $pos['id'] === 1) {
                    $kaprodiRow = $pos;
                    break;
                }
            }
            $this->assertTrue($kaprodiRow !== null, 'Kaprodi (lecturer_id=1) harus muncul di positionsFor([1..6]).');
            $this->assertTrue(
                (int) $kaprodiRow['academic_unit_id'] === 2,
                'Kaprodi harus memakai academic_unit_id Prodi (2) dari tabel positions, bukan homebase Jurusan (1).'
            );
            $this->assertTrue(
                DocumentType::classifyStructuralRole((string) $kaprodiRow['short_role']) === 'kaprodi',
                'short_role Kaprodi harus terklasifikasi sebagai kaprodi dari tabel positions.'
            );

            $jtePositions = $staffModel->positionsFor([103]);
            $jteIds = array_map(static fn (array $r): int => (int) $r['id'], $jtePositions);
            $this->assertTrue(
                in_array(3, $jteIds, true),
                'positionsFor([103]) harus menyertakan Dr. Budi Santoso melalui lecturer_affiliations.'
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testDefaultStepsForResolvesKaprodiFromPositionsWhenHomebaseIsJurusan(): void {
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Dosen Pengajar' WHERE id = 1");
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES (3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = EXCLUDED.lecturer_id,
                    status = EXCLUDED.status
            ");

            $staffModel = new StaffSubmission();
            $steps = $staffModel->defaultStepsFor(2, [1, 2, 3, 4, 5, 6], 2, 1);

            $kaprodiStep = null;
            foreach ($steps as $step) {
                if (DocumentType::classifyStructuralRole((string) ($step['role_label'] ?? '')) === 'kaprodi') {
                    $kaprodiStep = $step;
                    break;
                }
            }
            $this->assertTrue($kaprodiStep !== null, 'Langkah Kaprodi harus ada pada defaultStepsFor(2).');
            $this->assertTrue(
                (int) ($kaprodiStep['verifier_id'] ?? 0) === 1 && (int) ($kaprodiStep['academic_unit_id'] ?? 0) === 2,
                'resolveFallbackStepLecturer harus meresolusi Kaprodi Prodi TI (2) dari tabel positions meski homebase di Jurusan (1).'
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testSubmissionResolveOfficialForDisplayPrioritizesPositions(): void {
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Dosen Pengajar' WHERE id IN (1, 2)");
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Ketua Jurusan' WHERE id = 5");
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES
                    (3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL),
                    (1001, 'Kajur', 1, 2, 'definitif', '2024-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = EXCLUDED.lecturer_id,
                    status = EXCLUDED.status
            ");
            $this->db->exec("UPDATE approval_routes SET assigned_user_id = NULL WHERE document_type_id = 2");

            $submissionModel = new Submission();
            $steps = $submissionModel->getDefaultRouteStepsForDisplay(
                2,
                ['category' => 'pejabat', 'review_scope' => 'prodi'],
                2
            );

            $kaprodiSub = '';
            $kajurSub = '';
            foreach ($steps as $s) {
                if (stripos((string) ($s['label'] ?? ''), 'kaprodi') !== false) {
                    $kaprodiSub = (string) ($s['sub'] ?? '');
                }
                if (stripos((string) ($s['label'] ?? ''), 'kajur') !== false) {
                    $kajurSub = (string) ($s['sub'] ?? '');
                }
            }

            $this->assertTrue(
                str_contains($kaprodiSub, 'Bambang Warsuta') && str_contains($kaprodiSub, 'Teknik Informatika'),
                "Submission::resolveOfficialForDisplay harus memprioritaskan positions untuk Kaprodi Prodi TI (didapat: {$kaprodiSub})."
            );
            $this->assertTrue(
                str_contains($kajurSub, 'Hata Maulana'),
                "Submission::resolveOfficialForDisplay harus memprioritaskan positions untuk Kajur daripada lecturers.position (didapat: {$kajurSub})."
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testDocumentWorkflowPrioritizesPositionsForKaprodiKajurSekjur(): void {
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Dosen Pengajar' WHERE id IN (1, 2, 4)");
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Ketua Jurusan' WHERE id = 5");
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES
                    (3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL),
                    (2001, 'Sekretaris Jurusan', 1, 4, 'definitif', '2024-01-01', NULL),
                    (1001, 'Kajur', 1, 2, 'definitif', '2024-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = EXCLUDED.lecturer_id,
                    status = EXCLUDED.status
            ");

            $studentUserId = (int) $this->db->query("SELECT user_id FROM students WHERE academic_unit_id = 2 LIMIT 1")->fetchColumn();
            $this->assertTrue($studentUserId > 0, 'Mahasiswa Prodi TI (unit 2) harus tersedia.');

            $docId = DocumentWorkflow::createSubmission(
                [
                    'title'                      => 'Test Multi-Jurusan Positions',
                    'document_type_id'           => 2,
                    'created_by'                 => $studentUserId,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => $studentUserId,
                    'applicant_academic_unit_id' => 2,
                    'route_type'                 => 'pejabat',
                    'status'                     => 'checking_staff',
                    'current_step'               => 0,
                ],
                [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => null,
                        'role_type'        => 'verifikator',
                        'role_label'       => 'Kaprodi',
                        'action_type'      => 'verify',
                    ],
                    [
                        'step_order'       => 2,
                        'approver_user_id' => null,
                        'role_type'        => 'verifikator',
                        'role_label'       => 'Sekretaris Jurusan',
                        'action_type'      => 'verify',
                    ],
                    [
                        'step_order'       => 3,
                        'approver_user_id' => null,
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Kajur',
                        'action_type'      => 'sign',
                        'signature_marker' => 'ttd_kajur',
                    ],
                ],
                $studentUserId,
                'storage/uploads/test-dummy.pdf',
                1024
            );

            $this->assertTrue($docId > 0, 'createSubmission harus menghasilkan document_id.');

            $stepRows = $this->db->prepare("
                SELECT role_label, approver_user_id
                FROM document_approval_steps
                WHERE document_id = :doc_id AND role_type <> 'staff_tu'
                ORDER BY step_order ASC
            ");
            $stepRows->execute(['doc_id' => $docId]);
            $rows = $stepRows->fetchAll(PDO::FETCH_ASSOC);

            $this->assertTrue(count($rows) === 3, 'Harus ada 3 langkah persetujuan.');
            $this->assertTrue((int) $rows[0]['approver_user_id'] === 3, 'Langkah Kaprodi harus meresolusi user_id 3 (lecturer_id 1) dari positions.');
            $this->assertTrue((int) $rows[1]['approver_user_id'] === 6, 'Langkah Sekretaris Jurusan harus meresolusi user_id 6 (lecturer_id 4) dari positions.');
            $this->assertTrue((int) $rows[2]['approver_user_id'] === 4, 'Langkah Kajur harus meresolusi user_id 4 (lecturer_id 2) dari positions, bukan lecturers.position.');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testDosenDashboardResolveStructuralRoleForUserDetectsKaprodiAcrossUnit(): void {
        $this->db->beginTransaction();
        try {
            $this->db->exec("UPDATE lecturers SET academic_unit_id = 1, position = 'Dosen Pengajar' WHERE id = 1");
            $this->db->exec("
                INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
                VALUES (3002, 'Kaprodi', 2, 1, 'definitif', '2024-01-01', NULL)
                ON CONFLICT (id) DO UPDATE SET
                    name = EXCLUDED.name,
                    academic_unit_id = EXCLUDED.academic_unit_id,
                    lecturer_id = EXCLUDED.lecturer_id,
                    status = EXCLUDED.status
            ");

            $dashboard = new DosenDashboard();
            $role = $dashboard->resolveStructuralRoleForUser(3, [
                'lecturer_position'  => 'Dosen Pengajar',
                'academic_unit_code' => 'JTIK',
                'academic_unit_type' => 'jurusan',
            ]);

            $this->assertTrue(
                ($role['key'] ?? '') === 'kaprodi' && ($role['label'] ?? '') === 'Kaprodi TI',
                'DosenDashboard harus mendeteksi jabatan Kaprodi TI dari tabel positions meski homebase di Jurusan JTIK (got: ' . json_encode($role) . ').'
            );

            $roleWithText = $dashboard->resolveStructuralRoleForUser(3, [
                'lecturer_position'  => 'Kaprodi',
                'academic_unit_code' => 'JTIK',
                'academic_unit_type' => 'jurusan',
            ]);
            $this->assertTrue(
                ($roleWithText['key'] ?? '') === 'kaprodi' && ($roleWithText['label'] ?? '') === 'Kaprodi TI',
                'DosenDashboard harus memprioritaskan positions sehingga label menampilkan kode Prodi TI (got: ' . json_encode($roleWithText) . ').'
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }
}
