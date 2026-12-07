<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Models\Position;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Tiket 03:
 * Guard Status Antrean, Ubah Alur Dokumen, & Integritas Core Workflow.
 */
class StaffQueueGuardsChangeRouteAndWorkflowIntegrityTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testWorkflowRejectsReturnForRevisionAndRejectDocumentOnProtectedStatuses',
            'testDocumentActionControllerBlocksRejectChangeRouteAndBatchOnProtectedStatuses',
            'testCustomizeApprovalRoutePreservesApprovedStepsWithoutUniqueCollisionAndSyncsDocumentStatus',
            'testChangeRouteScopesActiveLecturersToParentJurusanAndMatchesKaprodiByPositionOrUnit',
            'testDetailViewChangeRouteScriptContractsForRunningDocsErrorsStaffNodeAndButtonLabel',
            'testCreateSubmissionOmitsPhantomStaffTuStepWhenBypassingStaffCheck',
            'testCreateSubmissionAndForwardPreserveExplicitApproverUserIds3And4',
            'testCreateSubmissionRetriesSafelyOnSubmissionCodeCollisionEvenInNestedTransaction',
            'testResolveSubmitterMatchesUsersIdWithoutProfileIdCollisionAndIncludesAcademicUnitId',
            'testDocumentActionControllerSetsErrorFlashOnNonAjaxFailuresAndLeavesNoStaleFlashOnAjax',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function insertTempDocument(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :doc_type_id, :created_by,
                :applicant_type, :applicant_user_id, :applicant_unit_id,
                :route_type, :status, :current_step, :file_path, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $attrs['code'] ?? ('T03-' . strtoupper(bin2hex(random_bytes(4)))),
            'title'             => $attrs['title'] ?? 'Dokumen Uji Tiket 03',
            'subject'           => $attrs['subject'] ?? 'Subjek Uji Tiket 03',
            'doc_type_id'       => $attrs['document_type_id'] ?? 2, // SP-MAGANG-TI (prodi, unit 2)
            'created_by'        => $attrs['created_by'] ?? 1,
            'applicant_type'    => $attrs['applicant_type'] ?? 'mahasiswa',
            'applicant_user_id' => $attrs['applicant_user_id'] ?? 1,
            'applicant_unit_id' => $attrs['applicant_academic_unit_id'] ?? 2,
            'route_type'        => $attrs['route_type'] ?? 'pejabat',
            'status'            => $attrs['status'] ?? 'checking_staff',
            'current_step'      => $attrs['current_step'] ?? 1,
            'file_path'         => $attrs['file_path'] ?? 'storage/uploads/documents/dummy.pdf',
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function cleanupDocuments(array $docIds): void {
        TestDbCleanup::deleteDocuments($this->db, $docIds);
    }

    private function insertStep(int $docId, int $order, ?int $approverUid, string $roleType, string $roleLabel, string $actionType, string $status): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at, updated_at
            ) VALUES (
                :doc_id, :step_order, :approver_uid, :role_type, :role_label, :action_type, :status, NOW(), NOW()
            )
        ");
        $stmt->execute([
            'doc_id'       => $docId,
            'step_order'   => $order,
            'approver_uid' => $approverUid,
            'role_type'    => $roleType,
            'role_label'   => $roleLabel,
            'action_type'  => $actionType,
            'status'       => $status,
        ]);
    }

    /**
     * Slice 1a: DocumentWorkflow::returnForRevisionByStaff() dan rejectDocument()
     * harus menolak mutasi atas dokumen signed, withdrawn, rejected, serta
     * dokumen yang sudah berada di tahap persetujuan pejabat (in_verification / waiting_signature)
     * oleh Staff TU.
     */
    public function testWorkflowRejectsReturnForRevisionAndRejectDocumentOnProtectedStatuses(): void {
        $docIds = [];

        try {
            $protectedStatuses = ['signed', 'withdrawn', 'rejected', 'in_verification', 'waiting_signature'];
            foreach ($protectedStatuses as $st) {
                $docId = $this->insertTempDocument(['status' => $st]);
                $docIds[] = $docId;
                $this->insertStep($docId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
                $this->insertStep($docId, 1, 3, 'verifikator', 'Kaprodi', 'verify', $st === 'signed' ? 'approved' : 'pending');

                // 1. returnForRevisionByStaff harus melempar exception & tidak mengubah status
                $revBlocked = false;
                try {
                    DocumentWorkflow::returnForRevisionByStaff($docId, 1002, 'Coba timpa revisi');
                } catch (RuntimeException $e) {
                    $revBlocked = true;
                }
                $this->assertTrue($revBlocked, "returnForRevisionByStaff harus menolak dokumen berstatus '{$st}'.");
                $actualStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
                $this->assertTrue($actualStatus === $st, "Status dokumen '{$st}' tidak boleh berubah setelah returnForRevisionByStaff ditolak (got '{$actualStatus}').");

                // 2. rejectDocument oleh Staff TU harus ditolak pada semua status terlindungi
                $rejBlocked = false;
                try {
                    DocumentWorkflow::rejectDocument($docId, 1002, 'Coba tolak oleh Staff TU', $st === 'in_verification' || $st === 'waiting_signature' ? 1 : 0);
                } catch (RuntimeException $e) {
                    $rejBlocked = true;
                }
                $this->assertTrue($rejBlocked, "rejectDocument oleh Staff TU harus menolak dokumen berstatus '{$st}'.");
                $actualStatus2 = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
                $this->assertTrue($actualStatus2 === $st, "Status dokumen '{$st}' tidak boleh berubah setelah rejectDocument ditolak (got '{$actualStatus2}').");

                // 3. rejectDocument oleh Dosen juga harus ditolak pada status terminal (signed, withdrawn, rejected)
                if (in_array($st, ['signed', 'withdrawn', 'rejected'], true)) {
                    $dosenRejBlocked = false;
                    try {
                        DocumentWorkflow::rejectDocument($docId, 3, 'Coba tolak terminal oleh Dosen', 1);
                    } catch (RuntimeException $e) {
                        $dosenRejBlocked = true;
                    }
                    $this->assertTrue($dosenRejBlocked, "rejectDocument oleh Dosen harus menolak dokumen terminal '{$st}'.");
                }
            }
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 1b: DocumentActionController (reject, changeRoute, batchAction) menolak
     * mutasi pada dokumen signed, withdrawn, dan (kecuali changeRoute yang sah)
     * dokumen in_verification / waiting_signature.
     */
    public function testDocumentActionControllerBlocksRejectChangeRouteAndBatchOnProtectedStatuses(): void {
        $docIds = [];

        try {
            $signedId = $this->insertTempDocument(['status' => 'signed']);
            $withdrawnId = $this->insertTempDocument(['status' => 'withdrawn']);
            $inVerifId = $this->insertTempDocument(['status' => 'in_verification']);
            $waitingSignId = $this->insertTempDocument(['status' => 'waiting_signature']);
            $checkingId = $this->insertTempDocument(['status' => 'checking_staff']);
            $docIds = [$signedId, $withdrawnId, $inVerifId, $waitingSignId, $checkingId];

            foreach ($docIds as $dId) {
                $this->insertStep($dId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', $dId === $checkingId ? 'pending' : 'approved');
                $this->insertStep($dId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', $dId === $signedId ? 'approved' : 'pending');
            }

            // 1. reject() pada signed, withdrawn, in_verification, waiting_signature -> 422 & status tidak berubah
            foreach ([$signedId => 'signed', $withdrawnId => 'withdrawn', $inVerifId => 'in_verification', $waitingSignId => 'waiting_signature'] as $dId => $expectedStatus) {
                $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['rejection_reason' => 'Alasan uji', 'reject_type' => 'revision_needed'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->reject(new \\Core\\Request(), new \\Core\\Response(), '{$dId}');
PHP, '.tmp_t03_rej_');

                $json = json_decode(trim($res['stdout']), true);
                $this->assertTrue(
                    is_array($json) && ($json['success'] ?? true) === false && str_contains($res['stderr'], 'HTTP_CODE=422'),
                    "DocumentActionController::reject harus menolak status '{$expectedStatus}' dengan 422. Out: {$res['stdout']} Err: {$res['stderr']}"
                );
                $actual = (string) $this->db->query("SELECT status FROM documents WHERE id = {$dId}")->fetchColumn();
                $this->assertTrue($actual === $expectedStatus, "Status '{$expectedStatus}' tidak boleh berubah oleh reject().");
            }

            // 2. changeRoute() pada signed & withdrawn -> 422
            foreach ([$signedId => 'signed', $withdrawnId => 'withdrawn'] as $dId => $expectedStatus) {
                $stepsJson = json_encode([['step_order' => 1, 'role_label' => 'Kajur', 'verifier_id' => 4, 'action_type' => 'sign']]);
                $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['route_change_reason' => 'Ubah paksa', 'steps' => '{$stepsJson}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$dId}');
PHP, '.tmp_t03_cr_');

                $json = json_decode(trim($res['stdout']), true);
                $this->assertTrue(
                    is_array($json) && ($json['success'] ?? true) === false && str_contains($res['stderr'], 'HTTP_CODE=422'),
                    "DocumentActionController::changeRoute harus menolak status '{$expectedStatus}' dengan 422. Out: {$res['stdout']} Err: {$res['stderr']}"
                );
            }

            // 3. Endpoint & method mati batchAction telah dihapus (Wave 2 Issue 02) sehingga tidak ada permukaan mutasi massal tanpa guard
            $this->assertTrue(
                !method_exists(\App\Controllers\Staff\DocumentActionController::class, 'batchAction'),
                'Method mati DocumentActionController::batchAction() harus dihapus agar tidak menyisakan permukaan mutasi massal.'
            );
            $routesSrc = file_get_contents(BASE_PATH . '/config/routes.php') ?: '';
            $this->assertTrue(
                !str_contains($routesSrc, '/api/staff/documents/batch'),
                'Rute mati /api/staff/documents/batch harus dihapus dari config/routes.php.'
            );
            $this->assertTrue((string) $this->db->query("SELECT status FROM documents WHERE id = {$signedId}")->fetchColumn() === 'signed', 'Dokumen signed tidak boleh berubah.');
            $this->assertTrue((string) $this->db->query("SELECT status FROM documents WHERE id = {$withdrawnId}")->fetchColumn() === 'withdrawn', 'Dokumen withdrawn tidak boleh berubah.');
            $this->assertTrue((string) $this->db->query("SELECT status FROM documents WHERE id = {$inVerifId}")->fetchColumn() === 'in_verification', 'Dokumen in_verification tidak boleh berubah.');
            $this->assertTrue((string) $this->db->query("SELECT status FROM documents WHERE id = {$waitingSignId}")->fetchColumn() === 'waiting_signature', 'Dokumen waiting_signature tidak boleh berubah.');
            $this->assertTrue((string) $this->db->query("SELECT status FROM documents WHERE id = {$checkingId}")->fetchColumn() === 'checking_staff', 'Dokumen checking_staff harus tetap utuh.');
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 2: Document::customizeApprovalRoute() menjaga langkah approved tanpa error SQLSTATE 23505,
     * menomori ulang langkah pending setelah langkah approved, menyinkronkan documents.status
     * (in_verification <-> waiting_signature) dan current_step saat aksi langkah aktif berubah,
     * serta tidak mengubah status checking_staff dan menolak status terminal.
     */
    public function testCustomizeApprovalRoutePreservesApprovedStepsWithoutUniqueCollisionAndSyncsDocumentStatus(): void {
        $docIds = [];

        try {
            // Skenario A & B: Dokumen berjalan (waiting_signature), step 1 Kaprodi sudah approved, step 2 Kajur pending
            $runningDocId = $this->insertTempDocument([
                'status'       => 'waiting_signature',
                'current_step' => 2,
            ]);
            $docIds[] = $runningDocId;
            $this->insertStep($runningDocId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
            $this->insertStep($runningDocId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved');
            $this->insertStep($runningDocId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending');

            // A: Sisipkan Sekjur (verify) sebelum Kajur (sign) — meski caller mengirim step_order mulai dari 1
            $this->documentModel->customizeApprovalRoute($runningDocId, 1002, [
                [
                    'step_order'  => 1,
                    'verifier_id' => 6,
                    'role_type'   => 'verifikator',
                    'role_label'  => 'Sekretaris Jurusan',
                    'action_type' => 'verify',
                ],
                [
                    'step_order'  => 2,
                    'verifier_id' => 4,
                    'role_type'   => 'penandatangan',
                    'role_label'  => 'Kajur',
                    'action_type' => 'sign',
                ],
            ], 'Tambah verifikasi Sekjur sebelum Kajur');

            $stepsA = $this->documentModel->getVerificationSteps($runningDocId);
            $this->assertTrue(count($stepsA) === 4, 'Harus ada 4 langkah (staff_tu, Kaprodi approved, Sekjur pending, Kajur pending), got ' . count($stepsA));
            $this->assertTrue((int) $stepsA[1]['step_order'] === 1 && $stepsA[1]['raw_status'] === 'approved' && (int) $stepsA[1]['verifier_id'] === 3, 'Langkah 1 Kaprodi approved harus dipertahankan utuh.');
            $this->assertTrue((int) $stepsA[2]['step_order'] === 2 && $stepsA[2]['role_label'] === 'Sekretaris Jurusan' && $stepsA[2]['action_type'] === 'verify' && $stepsA[2]['raw_status'] === 'pending', 'Langkah 2 harus Sekjur verify pending.');
            $this->assertTrue((int) $stepsA[3]['step_order'] === 3 && $stepsA[3]['role_label'] === 'Kajur' && $stepsA[3]['action_type'] === 'sign' && $stepsA[3]['raw_status'] === 'pending', 'Langkah 3 harus Kajur sign pending.');

            $docA = $this->documentModel->find($runningDocId);
            $this->assertTrue(($docA['status'] ?? '') === 'in_verification', 'Status dokumen harus tersinkronisasi dari waiting_signature ke in_verification saat langkah aktif pertama menjadi verify, got ' . ($docA['status'] ?? ''));
            $this->assertTrue((int) ($docA['current_step'] ?? 0) === 2, 'current_step harus tetap 2 (langkah pending pertama).');

            // B: Ubah kembali langsung ke Kajur (sign), juga sertakan langkah approved dengan status=approved untuk memastikan tidak diduplikasi
            $this->documentModel->customizeApprovalRoute($runningDocId, 1002, [
                [
                    'step_order'  => 1,
                    'verifier_id' => 3,
                    'role_type'   => 'verifikator',
                    'role_label'  => 'Kaprodi',
                    'action_type' => 'verify',
                    'status'      => 'approved',
                ],
                [
                    'step_order'  => 2,
                    'verifier_id' => 4,
                    'role_type'   => 'penandatangan',
                    'role_label'  => 'Kajur',
                    'action_type' => 'sign',
                    'status'      => 'pending',
                ],
            ], 'Langsung ke penandatangan Kajur');

            $stepsB = $this->documentModel->getVerificationSteps($runningDocId);
            $this->assertTrue(count($stepsB) === 3, 'Harus ada 3 langkah (staff_tu, Kaprodi approved, Kajur sign pending), got ' . count($stepsB));
            $this->assertTrue((int) $stepsB[1]['step_order'] === 1 && $stepsB[1]['raw_status'] === 'approved', 'Langkah 1 approved tidak boleh tertimpa.');
            $this->assertTrue((int) $stepsB[2]['step_order'] === 2 && $stepsB[2]['action_type'] === 'sign' && $stepsB[2]['raw_status'] === 'pending', 'Langkah 2 harus Kajur sign pending.');

            $docB = $this->documentModel->find($runningDocId);
            $this->assertTrue(($docB['status'] ?? '') === 'waiting_signature', 'Status dokumen harus tersinkronisasi kembali ke waiting_signature saat langkah aktif pertama menjadi sign, got ' . ($docB['status'] ?? ''));
            $this->assertTrue((int) ($docB['current_step'] ?? 0) === 2, 'current_step harus 2.');

            // C: Dokumen checking_staff -> status tetap checking_staff meski langkah 1 diubah ke sign
            $checkingDocId = $this->insertTempDocument(['status' => 'checking_staff', 'current_step' => 1]);
            $docIds[] = $checkingDocId;
            $this->insertStep($checkingDocId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
            $this->insertStep($checkingDocId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending');
            $this->documentModel->customizeApprovalRoute($checkingDocId, 1002, [
                ['step_order' => 1, 'verifier_id' => 4, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
            ], 'Langsung Kajur saat checking_staff');
            $docC = $this->documentModel->find($checkingDocId);
            $this->assertTrue(($docC['status'] ?? '') === 'checking_staff', 'Ubah alur saat checking_staff tidak boleh mengubah status dokumen.');

            // D: Dokumen terminal (signed) ditolak oleh model customizeApprovalRoute()
            $signedDocId = $this->insertTempDocument(['status' => 'signed', 'current_step' => 1]);
            $docIds[] = $signedDocId;
            $blocked = false;
            try {
                $this->documentModel->customizeApprovalRoute($signedDocId, 1002, [
                    ['step_order' => 1, 'verifier_id' => 4, 'role_type' => 'penandatangan', 'role_label' => 'Kajur', 'action_type' => 'sign'],
                ], 'Coba ubah alur dokumen sah');
            } catch (RuntimeException $e) {
                $blocked = true;
            }
            $this->assertTrue($blocked, 'customizeApprovalRoute harus melempar RuntimeException untuk dokumen signed.');
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 3a: Daftar pejabat getAvailableLecturers() dibatasi pada Dosen aktif dalam Jurusan induk yang sama,
     * DocumentActionController::changeRoute() menolak dosen lintas jurusan/nonaktif tanpa fallback unit 2 / user 3,
     * dan Staff TU Jurusan dapat memilih Kaprodi prodi mana pun (misal TMD user 2003) via position_id / academic_unit_id.
     */
    public function testChangeRouteScopesActiveLecturersToParentJurusanAndMatchesKaprodiByPositionOrUnit(): void {
        $docIds = [];
        $tempUserIds = [];

        try {
            // Buat dosen nonaktif di JTIK untuk memastikan tidak muncul di daftar aktif
            $suffix = strtoupper(bin2hex(random_bytes(3)));
            $stmtU = $this->db->prepare("
                INSERT INTO users (email, password, role, is_active, created_at, updated_at)
                VALUES (:email, :hash, 'dosen', 0, NOW(), NOW())
                RETURNING id
            ");
            $stmtU->execute([
                'email' => "inactive_dosen_{$suffix}@test.pnj.ac.id",
                'hash'  => password_hash('secret123', PASSWORD_BCRYPT),
            ]);
            $inactiveDosenUid = (int) $stmtU->fetchColumn();
            $tempUserIds[] = $inactiveDosenUid;

            $stmtL = $this->db->prepare("
                INSERT INTO lecturers (user_id, nip, name, position, academic_unit_id, created_at, updated_at)
                VALUES (:uid, :nip, :name, 'Dosen Nonaktif Uji', 1, NOW(), NOW())
            ");
            $stmtL->execute([
                'uid'  => $inactiveDosenUid,
                'nip'  => '9999000' . random_int(100, 999),
                'name' => "Dosen Nonaktif {$suffix}",
            ]);

            // 1. getAvailableLecturers(2) (Prodi TI, induk JTIK 1): hanya dosen aktif JTIK (bukan JTM 2101, bukan nonaktif)
            $jtikLecturers = $this->documentModel->getAvailableLecturers(2);
            $jtikUids = array_map(static fn(array $r): int => (int) $r['user_id'], $jtikLecturers);
            $this->assertTrue(in_array(3, $jtikUids, true) && in_array(4, $jtikUids, true) && in_array(2003, $jtikUids, true), 'Daftar dosen JTIK harus mencakup dosen aktif JTIK (3, 4, 2003).');
            $this->assertTrue(!in_array(2101, $jtikUids, true), 'Daftar dosen JTIK TIDAK BOLEH mencakup dosen Jurusan lain (JTM 2101).');
            $this->assertTrue(!in_array($inactiveDosenUid, $jtikUids, true), 'Daftar dosen JTIK TIDAK BOLEH mencakup dosen nonaktif.');

            // 2. getAvailableLecturers(101) (JTM): tidak mencakup dosen JTIK (3/4)
            $jtmLecturers = $this->documentModel->getAvailableLecturers(101);
            $jtmUids = array_map(static fn(array $r): int => (int) $r['user_id'], $jtmLecturers);
            $this->assertTrue(in_array(2101, $jtmUids, true), 'Daftar dosen JTM harus mencakup Kajur JTM (2101).');
            $this->assertTrue(!in_array(3, $jtmUids, true) && !in_array(4, $jtmUids, true), 'Daftar dosen JTM TIDAK BOLEH mencakup dosen JTIK (3/4).');

            // 2b. Fail-closed pada unitId = 0 dan unitId tidak dikenal (tidak boleh membocorkan dosen/posisi lintas jurusan)
            $this->assertTrue($this->documentModel->getAvailableLecturers(0) === [], 'getAvailableLecturers(0) harus fail-closed ([]).');
            $this->assertTrue($this->documentModel->getAvailableLecturers(999999) === [], 'getAvailableLecturers(999999) harus fail-closed ([]).');
            $posModel = new Position();
            foreach ([0, 999999] as $invalidUnitId) {
                $invalidPositions = $posModel->getPositionsForDocumentUnit($invalidUnitId);
                $structuralLeak = array_filter($invalidPositions, static fn(array $p): bool => empty($p['is_functional']));
                $this->assertTrue(
                    count($structuralLeak) === 0,
                    "Position::getPositionsForDocumentUnit({$invalidUnitId}) harus fail-closed tanpa posisi struktural lintas jurusan."
                );
            }

            // 3. Dokumen di tingkat Jurusan JTIK (unit 1, review_scope='jurusan', SK-AKTIF type 1)
            $jurDocId = $this->insertTempDocument([
                'document_type_id'           => 1, // SK-AKTIF (jurusan, unit 1)
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 1, // JTIK
                'status'                     => 'checking_staff',
                'current_step'               => 1,
            ]);
            $docIds[] = $jurDocId;
            $this->insertStep($jurDocId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
            $this->insertStep($jurDocId, 1, 4, 'penandatangan', 'Kajur', 'sign', 'pending');

            // Staff TU Jurusan JTIK (1001) memilih Kaprodi TMD (position_id=3003, academic_unit_id=3) TANPA mengirim verifier_id eksplisit
            $stepsTmd = json_encode([
                [
                    'step_order'       => 1,
                    'role_label'       => 'Kaprodi',
                    'position_id'      => 3003,
                    'academic_unit_id' => 3,
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'role_label'       => 'Kajur',
                    'position_id'      => 1001,
                    'academic_unit_id' => 1,
                    'action_type'      => 'sign',
                ],
            ]);

            $resTmd = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Pilih Kaprodi TMD untuk dokumen jurusan',
    'steps' => '{$stepsTmd}',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$jurDocId}');
PHP, '.tmp_t03_kaprodi_tmd_');

            $tmdJson = json_decode(trim($resTmd['stdout']), true);
            $this->assertTrue(
                is_array($tmdJson) && ($tmdJson['success'] ?? false) === true && str_contains($resTmd['stderr'], 'HTTP_CODE=200'),
                'Staff TU Jurusan JTIK harus berhasil memilih Kaprodi TMD. Out: ' . $resTmd['stdout'] . ' Err: ' . $resTmd['stderr']
            );

            $savedTmdSteps = array_values(array_filter(
                $this->documentModel->getVerificationSteps($jurDocId),
                static fn(array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
            ));
            $this->assertTrue(
                count($savedTmdSteps) === 2 && (int) $savedTmdSteps[0]['verifier_id'] === 2003 && (int) $savedTmdSteps[1]['verifier_id'] === 4,
                'Langkah 1 harus memetakan ke Kaprodi TMD (user_id=2003), bukan Kaprodi TI (user_id=3)! Got: ' . json_encode($savedTmdSteps)
            );

            // 3b. Staff TU Prodi TI (1002) pada dokumen tingkat Prodi TI (unit 2) dapat memilih Kaprodi prodi lain
            //     di bawah JTIK (TMD, position_id=3003) sesuai ADR-0013 §3, sedangkan Staff TU Jurusan (1001) ditolak (ADR-0018)
            $prodiDocId = $this->insertTempDocument([
                'document_type_id'           => 2, // SP-MAGANG-TI (prodi, unit 2)
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2, // Prodi TI
                'status'                     => 'checking_staff',
                'current_step'               => 1,
            ]);
            $docIds[] = $prodiDocId;
            $this->insertStep($prodiDocId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
            $this->insertStep($prodiDocId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending');

            $resProdiTmd = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Pilih Kaprodi TMD pada dokumen prodi TI (ADR-0013)',
    'steps' => '{$stepsTmd}',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$prodiDocId}');
PHP, '.tmp_t03_prodi_tmd_');
            $prodiTmdJson = json_decode(trim($resProdiTmd['stdout']), true);
            $this->assertTrue(
                is_array($prodiTmdJson) && ($prodiTmdJson['success'] ?? false) === true && str_contains($resProdiTmd['stderr'], 'HTTP_CODE=200'),
                "Staff TU Prodi TI (1002) harus dapat memilih Kaprodi TMD pada dokumen prodi TI. Out: {$resProdiTmd['stdout']} Err: {$resProdiTmd['stderr']}"
            );

            $resJurOnProdi = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Coba ubah alur dokumen prodi oleh Staff TU Jurusan',
    'steps' => '{$stepsTmd}',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$prodiDocId}');
PHP, '.tmp_t03_jur_on_prodi_');
            $jurOnProdiJson = json_decode(trim($resJurOnProdi['stdout']), true);
            $this->assertTrue(
                is_array($jurOnProdiJson) && ($jurOnProdiJson['success'] ?? true) === false,
                "Staff TU Jurusan (1001) harus ditolak saat mencoba changeRoute pada dokumen prodi TI (ADR-0018). Out: {$resJurOnProdi['stdout']} Err: {$resJurOnProdi['stderr']}"
            );

            // 3c. Explicit out-of-scope position_id (Kaprodi TM JTM position_id=3201) harus ditolak 422, bukan jatuh ke nama 'Kaprodi' TI
            $stepsOutOfScopePos = json_encode([
                [
                    'step_order'       => 1,
                    'role_label'       => 'Kaprodi',
                    'position_id'      => 3201, // Kaprodi D3-TM (JTM)
                    'academic_unit_id' => 201,
                    'action_type'      => 'sign',
                ],
            ]);
            $resOutPos = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Coba position_id luar jurusan',
    'steps' => '{$stepsOutOfScopePos}',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$jurDocId}');
PHP, '.tmp_t03_outpos_');
            $outPosJson = json_decode(trim($resOutPos['stdout']), true);
            $this->assertTrue(
                is_array($outPosJson) && ($outPosJson['success'] ?? true) === false && str_contains($resOutPos['stderr'], 'HTTP_CODE=422'),
                'Explicit out-of-scope position_id (3201 JTM) harus ditolak 422 tanpa fallback nama. Out: ' . $resOutPos['stdout'] . ' Err: ' . $resOutPos['stderr']
            );

            // 3d. Fallback legacy step_action pada dokumen berjalan dengan langkah approved tidak boleh menduplikasi langkah approved
            $runningFallbackId = $this->insertTempDocument([
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'waiting_signature',
                'current_step'               => 2,
            ]);
            $docIds[] = $runningFallbackId;
            $this->insertStep($runningFallbackId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
            $this->insertStep($runningFallbackId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved');
            $this->insertStep($runningFallbackId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending');
            $fbSteps = $this->documentModel->getVerificationSteps($runningFallbackId);
            $kajurStepId = (int) $fbSteps[2]['id'];

            $resLegacyFb = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Uji fallback step_action dengan langkah approved',
    'step_action' => ['{$kajurStepId}' => 'sign'],
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$runningFallbackId}');
PHP, '.tmp_t03_legacyfb_');
            $legacyFbJson = json_decode(trim($resLegacyFb['stdout']), true);
            $this->assertTrue(
                is_array($legacyFbJson) && ($legacyFbJson['success'] ?? false) === true && str_contains($resLegacyFb['stderr'], 'HTTP_CODE=200'),
                'Fallback step_action pada dokumen berjalan dengan langkah approved harus berhasil. Out: ' . $resLegacyFb['stdout'] . ' Err: ' . $resLegacyFb['stderr']
            );
            $fbStepsAfter = $this->documentModel->getVerificationSteps($runningFallbackId);
            $this->assertTrue(
                count($fbStepsAfter) === 3 && $fbStepsAfter[1]['raw_status'] === 'approved' && $fbStepsAfter[2]['raw_status'] === 'pending',
                'Fallback step_action tidak boleh menduplikasi langkah approved. Got: ' . json_encode($fbStepsAfter)
            );

            // 4. Staff TU Jurusan JTIK mencoba menunjuk dosen lintas jurusan (JTM 2101) -> harus ditolak 422!
            $stepsCross = json_encode([
                [
                    'step_order'  => 1,
                    'role_label'  => 'Dosen Pembimbing',
                    'verifier_id' => 2101, // JTM
                    'action_type' => 'sign',
                ],
            ]);
            $resCross = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Coba pilih dosen JTM',
    'steps' => '{$stepsCross}',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$jurDocId}');
PHP, '.tmp_t03_cross_lec_');

            $crossJson = json_decode(trim($resCross['stdout']), true);
            $this->assertTrue(
                is_array($crossJson) && ($crossJson['success'] ?? true) === false && str_contains($resCross['stderr'], 'HTTP_CODE=422'),
                'changeRoute harus menolak verifier_id dari Jurusan lain (2101) dengan 422. Out: ' . $resCross['stdout'] . ' Err: ' . $resCross['stderr']
            );

            // 5. Staff TU Jurusan JTIK mencoba mengirim langkah fungsional tanpa verifier_id -> harus ditolak 422 (bukan fallback hardcoded user 3)
            $stepsNoVerifier = json_encode([
                [
                    'step_order'  => 1,
                    'role_label'  => 'Dosen Pembimbing',
                    'action_type' => 'sign',
                ],
            ]);
            $resNoVer = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'route_change_reason' => 'Coba tanpa verifier fungsional',
    'steps' => '{$stepsNoVerifier}',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$jurDocId}');
PHP, '.tmp_t03_nover_');

            $noVerJson = json_decode(trim($resNoVer['stdout']), true);
            $this->assertTrue(
                is_array($noVerJson) && ($noVerJson['success'] ?? true) === false && str_contains($resNoVer['stderr'], 'HTTP_CODE=422'),
                'changeRoute harus menolak peran fungsional tanpa verifier_id dengan 422 (tanpa fallback user 3). Out: ' . $resNoVer['stdout'] . ' Err: ' . $resNoVer['stderr']
            );
        } finally {
            $this->cleanupDocuments($docIds);
            if ($tempUserIds !== []) {
                $in = implode(',', array_map('intval', $tempUserIds));
                $this->db->exec("DELETE FROM lecturers WHERE user_id IN ({$in})");
                $this->db->exec("DELETE FROM users WHERE id IN ({$in})");
            }
        }
    }

    /**
     * Slice 3b: Kontrak skrip Ubah Alur di detail.php:
     * - Tidak memaksa membuka modal Teruskan saat dokumen in_verification / waiting_signature
     * - Membaca resJson.steps dengan benar
     * - Menghentikan alur (return) pada blok catch saat permintaan gagal
     * - Mempertahankan node Staff TU di updateDetailTimeline()
     * - Memperbarui label tombol Teruskan (#btnDecisionForward) sesuai target pejabat baru
     * - Menggunakan ID posisi (position_id) unik pada dropdown posisi agar Kaprodi lintas prodi dapat dipilih
     */
    public function testDetailViewChangeRouteScriptContractsForRunningDocsErrorsStaffNodeAndButtonLabel(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $html = file_get_contents($viewPath);
        $this->assertTrue(is_string($html) && $html !== '', 'detail.php harus terbaca.');

        // 1. Membaca resJson.steps (bukan hanya resJson.data?.steps)
        $this->assertTrue(
            str_contains($html, 'resJson.steps'),
            'proceedFromChangeRouteToForward() harus membaca resJson.steps dari respons JSON.'
        );

        // 2. Blok catch pada proceedFromChangeRouteToForward harus menghentikan alur (return)
        $this->assertTrue(
            preg_match('/catch\s*\(\s*err\s*\)\s*\{[^}]*\breturn\s*;/s', $html) === 1,
            'Blok catch pada proceedFromChangeRouteToForward() harus menghentikan alur dengan return agar modal Teruskan tidak terbuka saat gagal.'
        );

        // 3. Setelah Simpan Alur, modal Ubah Alur ditutup kembali ke halaman detail tanpa otomatis membuka modal Teruskan
        $fnStart = strpos($html, 'async function proceedFromChangeRouteToForward()');
        $fnEnd = $fnStart !== false ? strpos($html, 'function switchFromForwardToChangeRoute()', $fnStart) : false;
        $proceedFnBody = ($fnStart !== false && $fnEnd !== false) ? substr($html, $fnStart, $fnEnd - $fnStart) : '';
        $this->assertTrue(
            $proceedFnBody !== ''
                && str_contains($proceedFnBody, "closeModal('modal-change-route')")
                && !str_contains($proceedFnBody, 'openForwardModal('),
            'proceedFromChangeRouteToForward() harus menutup modal-change-route tanpa otomatis memaksa membuka modal Teruskan.'
        );

        // 4. updateDetailTimeline mempertahankan node Staff TU
        $this->assertTrue(
            preg_match('/function\s+updateDetailTimeline\s*\([^)]*\)\s*\{.*?staff_tu/s', $html) === 1,
            'updateDetailTimeline() harus mempertahankan & merender node staff_tu di timeline.'
        );

        // 5. Memperbarui label tombol Teruskan (#btnDecisionForward) sesuai target pejabat baru
        $this->assertTrue(
            preg_match('/btnDecisionForward[\s\S]{0,400}Teruskan ke /s', $html) === 1
                && preg_match('/function\s+(?:updateForwardButtonLabel|proceedFromChangeRouteToForward|renderForwardModalPreview)[\s\S]{0,1800}btnDecisionForward/s', $html) === 1,
            'Skrip detail.php harus memperbarui teks label tombol #btnDecisionForward sesuai target pejabat pertama baru.'
        );

        // 6. Dropdown posisi memakai position_id unik (bukan value=pos.name saja) agar Kaprodi antar-prodi dapat dibedakan
        $this->assertTrue(
            str_contains($html, 'position_id') && str_contains($html, 'academic_unit_id'),
            'FlowBuilder di detail.php harus memakai position_id dan academic_unit_id untuk membedakan Kaprodi lintas prodi.'
        );
    }

    /**
     * Slice 4a: DocumentWorkflow::createSubmission() tidak boleh menyisipkan langkah hantu
     * step_order = 0 (role_type = 'staff_tu', status = 'pending') apabila status awal dokumen
     * langsung in_verification atau waiting_signature (pengajuan Staff TU melewati pemeriksaan TU).
     */
    public function testCreateSubmissionOmitsPhantomStaffTuStepWhenBypassingStaffCheck(): void {
        $docIds = [];

        try {
            // 1. Pengajuan Staff TU dengan routeSteps eksplisit (status in_verification, jenis SP-MAGANG-TI review_scope='prodi')
            $docExplicit = DocumentWorkflow::createSubmission(
                [
                    'title'                      => 'Surat Dinas Staff TU Uji',
                    'subject'                    => 'Uji tanpa langkah hantu TU',
                    'document_type_id'           => 2, // review_scope = 'prodi'
                    'created_by'                 => 1002,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => 1,
                    'applicant_academic_unit_id' => 2,
                    'route_type'                 => 'pejabat',
                    'status'                     => 'in_verification',
                    'current_step'               => 1,
                ],
                [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => 3,
                        'role_type'        => 'verifikator',
                        'role_label'       => 'Kaprodi',
                        'action_type'      => 'verify',
                    ],
                    [
                        'step_order'       => 2,
                        'approver_user_id' => 4,
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Kajur',
                        'action_type'      => 'sign',
                    ],
                ],
                1002,
                'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                12000
            );
            $docIds[] = $docExplicit;

            $stepsExplicit = $this->documentModel->getVerificationSteps($docExplicit);
            $staffTuRowsExplicit = array_filter($stepsExplicit, static fn(array $s): bool => ($s['role_type'] ?? '') === 'staff_tu' || (int) $s['step_order'] === 0);
            $this->assertTrue(
                count($staffTuRowsExplicit) === 0 && count($stepsExplicit) === 2,
                'createSubmission dengan status in_verification tidak boleh menyisipkan baris step_order=0 staff_tu. Got: ' . json_encode($stepsExplicit)
            );

            // 2. Pengajuan Staff TU tanpa routeSteps (mengadopsi blueprint approval_routes yang punya staff_tu) dengan status waiting_signature
            $docBlueprint = DocumentWorkflow::createSubmission(
                [
                    'title'                      => 'Surat Blueprint Staff TU Uji',
                    'subject'                    => 'Uji blueprint tanpa staff_tu hantu',
                    'document_type_id'           => 1, // SK-AKTIF (review_scope = 'jurusan', approval_routes punya staff_tu + Kajur)
                    'created_by'                 => 1001,
                    'applicant_type'             => 'dosen',
                    'applicant_user_id'          => 4,
                    'applicant_academic_unit_id' => 1,
                    'route_type'                 => 'pejabat',
                    'status'                     => 'waiting_signature',
                    'current_step'               => 1,
                ],
                [],
                1001,
                'storage/uploads/documents/dummy.pdf',
                12000
            );
            $docIds[] = $docBlueprint;

            $stepsBlueprint = $this->documentModel->getVerificationSteps($docBlueprint);
            $staffTuRowsBlueprint = array_filter($stepsBlueprint, static fn(array $s): bool => ($s['role_type'] ?? '') === 'staff_tu' || (int) $s['step_order'] === 0);
            $this->assertTrue(
                count($staffTuRowsBlueprint) === 0 && count($stepsBlueprint) === 1 && (int) $stepsBlueprint[0]['step_order'] === 1,
                'createSubmission dengan status waiting_signature + blueprint tidak boleh menyisipkan baris staff_tu. Got: ' . json_encode($stepsBlueprint)
            );
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 4b: DocumentWorkflow::resolveApprovalStepUserId() menghapus reset hardcoded user_id [3, 4]
     * sehingga pejabat user_id 3 (Kaprodi TI) dan user_id 4 (Kajur JTIK) tetap dipertahankan
     * saat ditetapkan secara eksplisit (misal pada dokumen unit_internal / dosen tingkat jurusan).
     */
    public function testCreateSubmissionAndForwardPreserveExplicitApproverUserIds3And4(): void {
        $docIds = [];
        $tempPdfRel = 'storage/uploads/documents/test_pres_uid_' . bin2hex(random_bytes(4)) . '.pdf';
        $tempPdfAbs = BASE_PATH . '/public/' . $tempPdfRel;
        if (!is_dir(dirname($tempPdfAbs))) {
            mkdir(dirname($tempPdfAbs), 0755, true);
        }
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $outEsc = str_replace('\\', '/', $tempPdfAbs);
        exec('node -e ' . escapeshellarg("const fs=require('fs'),{PDFDocument,StandardFonts}=require('{$pdfLibPath}');(async()=>{const d=await PDFDocument.create(),p=d.addPage([595,842]),f=await d.embedFont(StandardFonts.Helvetica);p.drawText('Uji Preservasi {{ttd_1}}',{x:60,y:700,size:11,font:f});fs.writeFileSync('{$outEsc}',await d.save());})();") . ' 2>&1', $nOut, $nCode);
        if ($nCode !== 0) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $nOut));
        }

        try {
            // Dokumen unit_internal pada Jurusan JTIK (applicant_academic_unit_id = 1 -> prodi_id = 0)
            // dengan Kaprodi TI (user_id = 3) dan Kajur JTIK (user_id = 4) ditetapkan eksplisit
            $docId = DocumentWorkflow::createSubmission(
                [
                    'title'                      => 'Surat Internal JTIK Uji User 3 dan 4',
                    'subject'                    => 'Uji preservasi user_id 3 dan 4',
                    'document_type_id'           => 1, // SK-AKTIF (jurusan, unit 1)
                    'created_by'                 => 1001,
                    'applicant_type'             => 'unit_internal',
                    'applicant_user_id'          => null,
                    'applicant_academic_unit_id' => 1, // Jurusan JTIK (prodi_id = 0)
                    'route_type'                 => 'pejabat',
                    'status'                     => 'checking_staff',
                    'current_step'               => 1,
                ],
                [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => 3, // Kaprodi TI (sebelumnya di-reset ke 0 -> NULL!)
                        'role_type'        => 'verifikator',
                        'role_label'       => 'Kaprodi',
                        'action_type'      => 'verify',
                    ],
                    [
                        'step_order'       => 2,
                        'approver_user_id' => 4, // Kajur JTIK (sebelumnya di-reset ke 0!)
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Kajur',
                        'action_type'      => 'sign',
                        'signature_marker' => '{{ttd_1}}',
                    ],
                ],
                1001,
                $tempPdfRel,
                12000
            );
            $docIds[] = $docId;

            $stepsCreated = array_values(array_filter(
                $this->documentModel->getVerificationSteps($docId),
                static fn(array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
            ));
            $this->assertTrue(
                count($stepsCreated) === 2 && (int) $stepsCreated[0]['verifier_id'] === 3 && (int) $stepsCreated[1]['verifier_id'] === 4,
                'createSubmission harus mempertahankan approver_user_id=3 dan 4 tanpa mereset ke 0/NULL. Got: ' . json_encode($stepsCreated)
            );

            // Teruskan dokumen -> resolvePendingApprovalUsers() juga tidak boleh mereset user_id 3 atau melempar error Prodi kosong
            DocumentWorkflow::forwardByStaff($docId, 1001, null, 'Teruskan uji preservasi user 3/4');

            $stepsAfterForward = array_values(array_filter(
                $this->documentModel->getVerificationSteps($docId),
                static fn(array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
            ));
            $this->assertTrue(
                count($stepsAfterForward) === 2 && (int) $stepsAfterForward[0]['verifier_id'] === 3 && (int) $stepsAfterForward[1]['verifier_id'] === 4,
                'forwardByStaff harus mempertahankan approver_user_id=3 dan 4. Got: ' . json_encode($stepsAfterForward)
            );
        } finally {
            if (is_file($tempPdfAbs)) {
                @unlink($tempPdfAbs);
            }
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 4c: DocumentWorkflow::createSubmission() menghasilkan Kode Pengajuan unik aman di dalam
     * transaksi luar (nested transaction) dengan mekanisme SAVEPOINT untuk tabrakan otomatis,
     * serta menolak kode eksplisit duplikat tanpa membisukan kesalahan.
     */
    public function testCreateSubmissionRetriesSafelyOnSubmissionCodeCollisionEvenInNestedTransaction(): void {
        $docIds = [];

        try {
            // 1. Beberapa pengajuan beruntun tanpa submission_code di dalam transaksi luar (simulasi Pengajuan Massal)
            $this->db->beginTransaction();
            $this->db->exec("SELECT set_config('signet.audit_logged', '1', true)");
            try {
                $generatedCodes = [];
                for ($i = 0; $i < 3; $i++) {
                    $newDocId = DocumentWorkflow::createSubmission(
                        [
                            'title'                      => "Dokumen Uji Kode Unik #{$i}",
                            'subject'                    => 'Uji keunikan kode',
                            'document_type_id'           => 2,
                            'created_by'                 => 1002,
                            'applicant_type'             => 'mahasiswa',
                            'applicant_user_id'          => 1,
                            'applicant_academic_unit_id' => 2,
                            'route_type'                 => 'pejabat',
                            'status'                     => 'in_verification',
                        ],
                        [
                            [
                                'step_order'       => 1,
                                'approver_user_id' => 3,
                                'role_type'        => 'penandatangan',
                                'role_label'       => 'Kaprodi',
                                'action_type'      => 'sign',
                            ],
                        ],
                        1002,
                        'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                        10000
                    );
                    $docIds[] = $newDocId;
                    $generatedCodes[] = (string) $this->db->query("SELECT submission_code FROM documents WHERE id = {$newDocId}")->fetchColumn();
                }
                $this->db->commit();
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                throw $e;
            }

            $this->assertTrue(
                count(array_unique($generatedCodes)) === 3,
                'Semua Kode Pengajuan yang dihasilkan dalam transaksi massal harus unik. Got: ' . json_encode($generatedCodes)
            );

            // 2. Kode Pengajuan eksplisit yang duplikat harus tetap melempar PDOException 23505 (tidak diam-diam diganti)
            $duplicateCode = $generatedCodes[0];
            $dupRejected = false;
            try {
                DocumentWorkflow::createSubmission(
                    [
                        'submission_code'            => $duplicateCode,
                        'title'                      => 'Dokumen Duplikat Eksplisit',
                        'subject'                    => 'Uji duplikat eksplisit',
                        'document_type_id'           => 2,
                        'created_by'                 => 1002,
                        'applicant_type'             => 'mahasiswa',
                        'applicant_user_id'          => 1,
                        'applicant_academic_unit_id' => 2,
                        'route_type'                 => 'pejabat',
                        'status'                     => 'in_verification',
                    ],
                    [
                        [
                            'step_order'       => 1,
                            'approver_user_id' => 3,
                            'role_type'        => 'penandatangan',
                            'role_label'       => 'Kaprodi',
                            'action_type'      => 'sign',
                        ],
                    ],
                    1002,
                    'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                    10000
                );
            } catch (\PDOException $e) {
                $dupRejected = ($e->getCode() === '23505');
            }
            $this->assertTrue($dupRejected, 'Kode Pengajuan eksplisit yang duplikat harus tetap ditolak dengan SQLSTATE 23505.');
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }

    /**
     * Slice 5a: Document::resolveSubmitter() mencocokkan tepat users.id tanpa tabrakan OR s.id / OR l.id
     * dan selalu menyertakan academic_unit_id pada mahasiswa, dosen, maupun unit_internal.
     */
    public function testResolveSubmitterMatchesUsersIdWithoutProfileIdCollisionAndIncludesAcademicUnitId(): void {
        // 1. Mahasiswa valid (user_id = 1) -> menyertakan academic_unit_id
        $mhs = $this->documentModel->resolveSubmitter([
            'applicant_type'    => 'mahasiswa',
            'applicant_user_id' => 1,
        ]);
        $this->assertTrue((int) ($mhs['user_id'] ?? 0) === 1, 'resolveSubmitter mahasiswa harus mengembalikan user_id=1.');
        $this->assertTrue(array_key_exists('academic_unit_id', $mhs) && (int) $mhs['academic_unit_id'] > 0, 'resolveSubmitter mahasiswa harus menyertakan academic_unit_id.');

        // 2. Dosen valid (user_id = 3, Bambang Warsuta, unit 2) -> menyertakan academic_unit_id dan tidak tertukar dengan l.id = 3 (user_id = 5)
        $dsn = $this->documentModel->resolveSubmitter([
            'applicant_type'    => 'dosen',
            'applicant_user_id' => 3,
        ]);
        $this->assertTrue((int) ($dsn['user_id'] ?? 0) === 3, 'resolveSubmitter dosen user_id=3 harus mengembalikan user_id=3 (bukan l.id=3). Got: ' . json_encode($dsn));
        $this->assertTrue(array_key_exists('academic_unit_id', $dsn) && (int) $dsn['academic_unit_id'] === 1, 'resolveSubmitter dosen harus menyertakan academic_unit_id=1.');

        // 3. Tabrakan l.id = 1 (user_id = 3): ketika applicant_user_id = 1 (bukan dosen) dicari sebagai dosen,
        //    tidak boleh mengembalikan baris lecturers dengan l.id = 1 (user_id = 3)
        $collideDosen = $this->documentModel->resolveSubmitter([
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 1,
        ]);
        $this->assertTrue(
            ($collideDosen['owner_type'] ?? '') !== 'lecturer' && (int) ($collideDosen['user_id'] ?? 0) !== 3,
            'resolveSubmitter dosen tidak boleh mencocokkan l.id saat users.id tidak cocok. Got: ' . json_encode($collideDosen)
        );
        $this->assertTrue(
            array_key_exists('academic_unit_id', $collideDosen) && (int) $collideDosen['academic_unit_id'] === 1,
            'Fallback internal pada resolveSubmitter harus menyertakan academic_unit_id.'
        );

        // 4. Tabrakan s.id: ambil baris students di mana s.id != s.user_id jika ada, atau buat skenario dengan s.id = 2 (atau buat temp student)
        $stmtDiff = $this->db->query("SELECT id, user_id FROM students WHERE id != user_id LIMIT 1");
        $diffStudent = $stmtDiff ? $stmtDiff->fetch(PDO::FETCH_ASSOC) : false;
        if ($diffStudent) {
            $profilePk = (int) $diffStudent['id'];
            $ownerUid = (int) $diffStudent['user_id'];
            // Pastikan tidak ada student dengan user_id = $profilePk
            $existsUid = (int) $this->db->query("SELECT COUNT(*) FROM students WHERE user_id = {$profilePk}")->fetchColumn();
            if ($existsUid === 0) {
                $collideMhs = $this->documentModel->resolveSubmitter([
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => $profilePk,
                    'applicant_academic_unit_id' => 2,
                ]);
                $this->assertTrue(
                    ($collideMhs['owner_type'] ?? '') !== 'student' && (int) ($collideMhs['user_id'] ?? 0) !== $ownerUid,
                    "resolveSubmitter mahasiswa tidak boleh mencocokkan s.id={$profilePk} milik user_id={$ownerUid}."
                );
            }
        }
    }

    /**
     * Slice 5b: DocumentActionController menetapkan pesan flash danger yang jelas pada kegagalan POST non-AJAX,
     * dan tidak meninggalkan flash basi di sesi saat request AJAX (baik sukses maupun gagal).
     */
    public function testDocumentActionControllerSetsErrorFlashOnNonAjaxFailuresAndLeavesNoStaleFlashOnAjax(): void {
        $docIds = [];

        try {
            $signedId = $this->insertTempDocument(['status' => 'signed']);
            $checkingId = $this->insertTempDocument(['status' => 'checking_staff']);
            $checkingRejectId = $this->insertTempDocument(['status' => 'checking_staff']);
            $docIds = [$signedId, $checkingId, $checkingRejectId];

            foreach ($docIds as $dId) {
                $this->insertStep($dId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', $dId === $signedId ? 'approved' : 'pending');
                $this->insertStep($dId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', $dId === $signedId ? 'approved' : 'pending');
            }

            // 1. Kegagalan POST non-AJAX pada forward() (dokumen signed) -> harus menetapkan flash danger
            $resNonAjaxForward = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
unset(\$_SERVER['HTTP_X_REQUESTED_WITH'], \$_SERVER['HTTP_ACCEPT']);
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->forward(new \\Core\\Request(), new \\Core\\Response(), '{$signedId}');
PHP, '.tmp_t03_flash_fwd_');
            $fwdFlash = json_decode(trim($resNonAjaxForward['stdout']), true);
            $this->assertTrue(
                is_array($fwdFlash) && !empty($fwdFlash['danger']),
                'Kegagalan POST non-AJAX forward() harus menetapkan Flash danger. Out: ' . $resNonAjaxForward['stdout']
            );

            // 2. Kegagalan POST non-AJAX pada reject() (alasan kosong) -> harus menetapkan flash danger
            $resNonAjaxReject = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
unset(\$_SERVER['HTTP_X_REQUESTED_WITH'], \$_SERVER['HTTP_ACCEPT']);
\$_POST = ['rejection_reason' => '', 'reject_type' => 'revision_needed'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->reject(new \\Core\\Request(), new \\Core\\Response(), '{$checkingId}');
PHP, '.tmp_t03_flash_rej_');
            $rejFlash = json_decode(trim($resNonAjaxReject['stdout']), true);
            $this->assertTrue(
                is_array($rejFlash) && !empty($rejFlash['danger']),
                'Kegagalan POST non-AJAX reject() harus menetapkan Flash danger. Out: ' . $resNonAjaxReject['stdout']
            );

            // 3. Kegagalan POST non-AJAX pada changeRoute() (tanpa penandatangan) -> harus menetapkan flash danger
            $noSignSteps = json_encode([['step_order' => 1, 'role_label' => 'Kaprodi', 'verifier_id' => 3, 'action_type' => 'verify']]);
            $resNonAjaxCr = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
unset(\$_SERVER['HTTP_X_REQUESTED_WITH'], \$_SERVER['HTTP_ACCEPT']);
\$_POST = ['route_change_reason' => 'Tanpa penandatangan', 'steps' => '{$noSignSteps}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$checkingId}');
PHP, '.tmp_t03_flash_cr_');
            $crFlash = json_decode(trim($resNonAjaxCr['stdout']), true);
            $this->assertTrue(
                is_array($crFlash) && !empty($crFlash['danger']),
                'Kegagalan POST non-AJAX changeRoute() harus menetapkan Flash danger. Out: ' . $resNonAjaxCr['stdout']
            );

            // 4. Sukses POST AJAX pada changeRoute() -> TIDAK BOLEH meninggalkan flash basi di $_SESSION
            $validSteps = json_encode([['step_order' => 1, 'role_label' => 'Kajur', 'verifier_id' => 4, 'action_type' => 'sign']]);
            $resAjaxCr = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['route_change_reason' => 'Ubah via AJAX', 'steps' => '{$validSteps}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'FLASH=' . json_encode(\\App\\Helpers\\Flash::all()) . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$checkingId}');
PHP, '.tmp_t03_ajax_cr_');
            $this->assertTrue(
                str_contains($resAjaxCr['stderr'], 'FLASH=[]'),
                'Request AJAX changeRoute() tidak boleh meninggalkan pesan flash basi di sesi. Err: ' . $resAjaxCr['stderr']
            );

            // 5. Sukses POST AJAX pada reject() -> TIDAK BOLEH meninggalkan flash basi di $_SESSION
            $resAjaxRej = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['rejection_reason' => 'Revisi via AJAX', 'reject_type' => 'revision_needed'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'FLASH=' . json_encode(\\App\\Helpers\\Flash::all()) . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->reject(new \\Core\\Request(), new \\Core\\Response(), '{$checkingRejectId}');
PHP, '.tmp_t03_ajax_rej_');
            $this->assertTrue(
                str_contains($resAjaxRej['stderr'], 'FLASH=[]'),
                'Request AJAX reject() tidak boleh meninggalkan pesan flash basi di sesi. Err: ' . $resAjaxRej['stderr']
            );
        } finally {
            $this->cleanupDocuments($docIds);
        }
    }
}
