<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__ . '/../..'));
}
require_once __DIR__ . '/../../config/app.php';
spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\'   => __DIR__ . '/../../app/',
        'Core\\'  => __DIR__ . '/../../core/',
        'Tests\\' => __DIR__ . '/../',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        if (str_starts_with($class, $prefix)) {
            $rel = str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            $file = $baseDir . $rel;
            if (is_file($file)) {
                require_once $file;
                return;
            }
        }
    }
});

class StaffRevisionFromApproverTest {
    private PDO $db;
    private array $cleanupDocIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffInternalUploadRevisionStillWorksDuringCheckingStaffBeforeForward',
            'testStaffRejectIsAlwaysPermanentAndBlocksRevisionType',
            'testRejectedDocumentsAreBlockedFromUploadForwardAndControllerMutations',
            'testStaffQueueAndDetailViewContractsForPermanentRejectOnly',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage(),
                ];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function createTestDocument(int $studentUserId, int $staffUserId, int $approverUserId): int {
        $unitStmt = $this->db->prepare("SELECT academic_unit_id FROM lecturers WHERE user_id = :uid LIMIT 1");
        $unitStmt->execute(['uid' => $approverUserId]);
        $unitId = (int) ($unitStmt->fetchColumn() ?: $this->db->query("SELECT id FROM academic_units ORDER BY id ASC LIMIT 1")->fetchColumn());

        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($docTypeId <= 0) {
            throw new RuntimeException('Tidak ada document_types aktif untuk pengujian.');
        }
        $code = 'TEST-STAFF-PERM-' . time() . '-' . random_int(1000, 9999);

        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, document_type_id, title, route_type, applicant_type, applicant_user_id,
                applicant_academic_unit_id, created_by, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :dt_id, 'Dokumen Uji Staff TU ADR-0020', 'pejabat', 'mahasiswa', :app_uid,
                :unit_id, :created_by, 'checking_staff', 0, 'storage/templates/template_surat_aktif_jtik.pdf', NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'dt_id'      => $docTypeId,
            'app_uid'    => $studentUserId,
            'unit_id'    => $unitId,
            'created_by' => $studentUserId,
        ]);
        $docId = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at)
            VALUES (:doc_id, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 1024, :uid, 'Versi awal', 0, NOW())
        ")->execute(['doc_id' => $docId, 'uid' => $studentUserId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at, updated_at)
            VALUES (:doc_id, 0, NULL, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NOW(), NOW())
        ")->execute(['doc_id' => $docId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at, updated_at)
            VALUES (:doc_id, 1, :app_uid, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NOW(), NOW())
        ")->execute(['doc_id' => $docId, 'app_uid' => $approverUserId]);

        return $docId;
    }

    private function resolveActors(): array {
        $studentId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $staffId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'staff_tu' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $dosenId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();

        if ($studentId <= 0 || $staffId <= 0 || $dosenId <= 0) {
            throw new RuntimeException('Aktor uji (mahasiswa, staff_tu, dosen) tidak lengkap di database.');
        }

        return [$studentId, $staffId, $dosenId];
    }

    public function testStaffInternalUploadRevisionStillWorksDuringCheckingStaffBeforeForward(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();
        $docId = $this->createTestDocument($studentId, $staffId, $dosenId);

        // Staff TU tetap dapat mengunggah perbaikan berkas internal saat checking_staff (ADR-0020)
        $v2 = DocumentWorkflow::uploadStaffRevision(
            $docId,
            $staffId,
            'storage/templates/template_surat_aktif_jtik.pdf',
            2048,
            'Perapian format oleh Staff TU sebelum diteruskan'
        );
        $this->assert($v2 === 2, 'Versi perbaikan internal Staff TU harus menjadi v2.');

        DocumentWorkflow::forwardByStaff($docId, $staffId);
        $afterForward = (new Document())->find($docId);
        $this->assert(($afterForward['status'] ?? '') === 'waiting_signature', 'Status dokumen harus berpindah ke waiting_signature setelah diteruskan.');
        $this->assert((int) ($afterForward['current_step'] ?? 0) === 1, 'current_step harus berpindah ke 1.');
    }

    public function testStaffRejectIsAlwaysPermanentAndBlocksRevisionType(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();
        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';

        // 1. reject_type=revision_needed harus ditolak tegas (422 / success=false)
        $docRevAttempt = $this->createTestDocument($studentId, $staffId, $dosenId);
        $resRev = \Tests\Support\IsolatedPhpRunner::run(
            sprintf(
                <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'master_admin';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = ['reject_type' => 'revision_needed', 'rejection_reason' => 'Coba minta revisi'];
$ctrl = new \App\Controllers\Staff\DocumentActionController();
$ctrl->reject(new \Core\Request(), new \Core\Response(), '%d');
PHP,
                $staffId,
                $docRevAttempt
            )
        );
        $jsonRev = json_decode($resRev['stdout'], true);
        $this->assert(is_array($jsonRev) && ($jsonRev['success'] ?? true) === false, 'DocumentActionController::reject harus menolak reject_type=revision_needed.');
        $afterAttempt = (new Document())->find($docRevAttempt);
        $this->assert(($afterAttempt['status'] ?? '') === 'checking_staff', 'Status dokumen tidak boleh berubah saat reject_type=revision_needed ditolak.');

        // 2. Penolakan normal tanpa reject_type langsung permanen (rejected)
        $resPerm = \Tests\Support\IsolatedPhpRunner::run(
            sprintf(
                <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'master_admin';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = ['rejection_reason' => 'Berkas tidak memenuhi ketentuan format'];
$ctrl = new \App\Controllers\Staff\DocumentActionController();
$ctrl->reject(new \Core\Request(), new \Core\Response(), '%d');
PHP,
                $staffId,
                $docRevAttempt
            )
        );
        $jsonPerm = json_decode($resPerm['stdout'], true);
        $this->assert(is_array($jsonPerm) && ($jsonPerm['success'] ?? false) === true, 'DocumentActionController::reject harus berhasil saat menolak permanen.');
        $this->assert(($jsonPerm['new_status'] ?? '') === 'rejected', 'Response new_status harus selalu rejected.');

        $afterPerm = (new Document())->find($docRevAttempt);
        $this->assert(($afterPerm['status'] ?? '') === 'rejected', 'Status dokumen di DB harus rejected permanen.');

        $step0 = $this->db->query("SELECT status, approver_user_id FROM document_approval_steps WHERE document_id = {$docRevAttempt} AND step_order = 0")->fetch(PDO::FETCH_ASSOC);
        $this->assert(($step0['status'] ?? '') === 'rejected', 'Step staff_tu harus bertanda rejected.');
        $this->assert((int) ($step0['approver_user_id'] ?? 0) === $staffId, 'Step staff_tu harus mencatat approver_user_id penolak.');
    }

    public function testRejectedDocumentsAreBlockedFromUploadForwardAndControllerMutations(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();
        $docRejected = $this->createTestDocument($studentId, $staffId, $dosenId);
        DocumentWorkflow::rejectDocument($docRejected, $staffId, 'Ditolak permanen', 0);

        $uploadBlocked = false;
        try {
            DocumentWorkflow::uploadStaffRevision($docRejected, $staffId, 'storage/uploads/documents/x.pdf', 100);
        } catch (RuntimeException $e) {
            $uploadBlocked = true;
        }
        $this->assert($uploadBlocked, 'uploadStaffRevision harus menolak dokumen berstatus rejected.');

        $forwardBlocked = false;
        try {
            DocumentWorkflow::forwardByStaff($docRejected, $staffId);
        } catch (RuntimeException $e) {
            $forwardBlocked = true;
        }
        $this->assert($forwardBlocked, 'forwardByStaff harus menolak dokumen berstatus rejected.');

        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
        foreach (['forward', 'reject', 'changeRoute', 'uploadRevision'] as $method) {
            $res = \Tests\Support\IsolatedPhpRunner::run(
                sprintf(
                    <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'master_admin';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$ctrl = new \App\Controllers\Staff\DocumentActionController();
$ctrl->%s(new \Core\Request(), new \Core\Response(), '%d');
PHP,
                    $staffId,
                    $method,
                    $docRejected
                )
            );
            $json = json_decode($res['stdout'], true);
            $this->assert(
                is_array($json) && ($json['success'] ?? true) === false,
                "DocumentActionController::{$method} harus mengembalikan success=false untuk dokumen rejected ID {$docRejected}."
            );
        }
    }

    public function testStaffQueueAndDetailViewContractsForPermanentRejectOnly(): void {
        $dataTable = file_get_contents(__DIR__ . '/../../app/Views/components/data-table.php');
        $detailView = file_get_contents(__DIR__ . '/../../app/Views/staff/document-queue/detail.php');
        $rejectModal = file_get_contents(__DIR__ . '/../../app/Views/staff/document-queue/modals/reject-modal.php');

        $this->assert(is_string($dataTable) && str_contains($dataTable, 'Ditolak Permanen'), 'data-table.php harus menampilkan label Ditolak Permanen.');
        $this->assert(!str_contains((string) $dataTable, 'Revisi dari Pejabat'), 'data-table.php tidak boleh lagi merender label Revisi dari Pejabat.');
        $this->assert(!str_contains((string) $dataTable, 'Menunggu Revisi Mahasiswa'), 'data-table.php tidak boleh lagi merender label Menunggu Revisi Mahasiswa.');

        $this->assert(is_string($detailView) && !str_contains($detailView, '$isRevisionFromApprover'), 'detail.php tidak boleh lagi menggunakan $isRevisionFromApprover.');
        $this->assert(str_contains((string) $detailView, 'Alasan Penolakan Permanen:'), 'detail.php harus menampilkan banner Alasan Penolakan Permanen.');

        $this->assert(is_string($rejectModal) && str_contains($rejectModal, 'name="reject_type" value="rejected"'), 'reject-modal.php harus langsung mengirim reject_type=rejected.');
        $this->assert(!str_contains((string) $rejectModal, 'value="revision_needed"'), 'reject-modal.php tidak boleh lagi memiliki opsi revision_needed.');
        $this->assert(stripos((string) $rejectModal, 'Minta Revisi') === false, 'reject-modal.php tidak boleh lagi menampilkan opsi Minta Revisi.');
    }

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function cleanup(): void {
        if (empty($this->cleanupDocIds)) {
            return;
        }
        TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
        $this->cleanupDocIds = [];
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $runner = new StaffRevisionFromApproverTest();
    $results = $runner->runAll();
    $failed = 0;
    foreach ($results as $name => $res) {
        if (!$res['passed']) {
            $failed++;
            fwrite(STDERR, "[FAIL] {$name}: {$res['error']}\n");
        } else {
            fwrite(STDOUT, "[PASS] {$name}\n");
        }
    }
    exit($failed > 0 ? 1 : 0);
}
