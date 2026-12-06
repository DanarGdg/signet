<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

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
            'testFullCycleRevisionFromApproverUploadV2ChangeRouteForwardAndSign',
            'testRejectedAndRevisionFromStaffDocumentsAreBlockedFromUploadAndForward',
            'testDocumentActionControllerBlocksRejectedAndRevisionFromStaffMutations',
            'testStaffQueueAndDetailViewContracts',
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
        $code = 'TEST-REV-' . time() . '-' . random_int(1000, 9999);

        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, document_type_id, title, route_type, applicant_type, applicant_user_id,
                applicant_academic_unit_id, created_by, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :dt_id, 'Dokumen Uji Revisi Pejabat Awal', 'pejabat', 'mahasiswa', :app_uid,
                :unit_id, :created_by, 'checking_staff', 0, 'storage/uploads/documents/test_v1.pdf', NOW(), NOW()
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
            VALUES (:doc_id, 1, 'storage/uploads/documents/test_v1.pdf', 1024, :uid, 'Versi awal', 0, NOW())
        ")->execute(['doc_id' => $docId, 'uid' => $studentUserId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at, updated_at)
            VALUES (:doc_id, 0, :staff_uid, 'staff_tu', 'Staff TU', 'verify', 'pending', NOW(), NOW())
        ")->execute(['doc_id' => $docId, 'staff_uid' => $staffUserId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at, updated_at)
            VALUES (:doc_id, 1, :app_uid, 'penandatangan', 'Kaprodi', 'sign', 'pending', NOW(), NOW())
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

    public function testFullCycleRevisionFromApproverUploadV2ChangeRouteForwardAndSign(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();
        $docId = $this->createTestDocument($studentId, $staffId, $dosenId);

        // 1. Staff TU meneruskan ke Pejabat Awal
        DocumentWorkflow::forwardByStaff($docId, $staffId);

        // 2. Dosen (Pejabat Awal) meminta revisi
        DocumentWorkflow::requestRevisionByApprover($docId, 1, $dosenId, 'Perbaiki format kop surat');

        // 3. Cek antrean tab Ditolak Staff TU menandai has_rejected_step = 1
        $docModel = new Document();
        $docRow = $docModel->find($docId);
        $unitId = (int) ($docRow['applicant_academic_unit_id'] ?? 1);
        $unitTypeStmt = $this->db->prepare("SELECT type FROM academic_units WHERE id = :id LIMIT 1");
        $unitTypeStmt->execute(['id' => $unitId]);
        $unitType = (string) ($unitTypeStmt->fetchColumn() ?: 'prodi');
        $queue = $docModel->getStaffQueue($unitId, $unitType, 'rejected', $docRow['submission_code']);
        if (empty($queue)) {
            $allUnits = $this->db->query("SELECT id, type FROM academic_units")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($allUnits as $u) {
                $queue = $docModel->getStaffQueue((int) $u['id'], (string) $u['type'], 'rejected', $docRow['submission_code']);
                if (!empty($queue)) {
                    break;
                }
            }
        }
        $this->assert(count($queue) === 1, 'Dokumen revision_from_approver harus tampil di tab Ditolak Staff TU.');
        $this->assert(!empty($queue[0]['has_rejected_step']), 'has_rejected_step harus bernilai truthy untuk revision_from_approver.');

        // 4. Staff TU mengunggah perbaikan v2 (append-only)
        $v2 = DocumentWorkflow::uploadStaffRevision($docId, $staffId, 'storage/uploads/documents/test_v2.pdf', 2048, 'Perbaikan kop surat oleh Staff TU');
        $this->assert($v2 === 2, 'Versi perbaikan Staff TU harus menjadi v2.');

        // 5. Staff TU mengubah alur (membersihkan langkah rejected sebelumnya)
        $docModel->customizeApprovalRoute($docId, $staffId, [[
            'step_order'  => 1,
            'verifier_id' => $dosenId,
            'role_type'   => 'penandatangan',
            'role_label'  => 'Kaprodi',
            'action_type' => 'sign',
            'status'      => 'pending',
        ]], 'Penyesuaian alur setelah revisi');

        $stepsAfterRoute = array_values(array_filter(
            $docModel->getVerificationSteps($docId),
            static fn(array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
        ));
        $this->assert(count($stepsAfterRoute) === 1, 'Langkah lama yang rejected harus dibersihkan saat ubah alur.');
        $this->assert(($stepsAfterRoute[0]['status'] ?? '') === 'pending', 'Langkah baru harus berstatus pending.');

        // Pastikan dokumen tetap berada di tab Ditolak sebagai revision_from_approver sebelum diteruskan
        $afterRouteDoc = $docModel->find($docId);
        $this->assert(($afterRouteDoc['status'] ?? '') === 'revision_needed', 'Ubah alur sebelum Teruskan harus tetap mempertahankan status revision_needed.');
        $this->assert($docModel->isRevisionFromApprover($docId, (string) ($afterRouteDoc['status'] ?? '')), 'Dokumen harus tetap terdeteksi sebagai revision_from_approver setelah Ubah Alur sebelum Teruskan.');

        // 6. Staff TU meneruskan kembali ke Dosen
        DocumentWorkflow::forwardByStaff($docId, $staffId);
        $afterForward = $docModel->find($docId);
        $this->assert(($afterForward['status'] ?? '') === 'waiting_signature', 'Status dokumen harus kembali ke waiting_signature.');
        $this->assert((int) ($afterForward['current_step'] ?? 0) === 1, 'current_step harus kembali ke 1.');
        $this->assert(($afterForward['rejection_reason'] ?? null) === null, 'rejection_reason harus dibersihkan saat diteruskan kembali.');
    }

    public function testRejectedAndRevisionFromStaffDocumentsAreBlockedFromUploadAndForward(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();

        // Kasus A: rejected permanen
        $docRejected = $this->createTestDocument($studentId, $staffId, $dosenId);
        $this->db->prepare("UPDATE documents SET status = 'rejected', rejection_reason = 'Ditolak permanen' WHERE id = :id")
            ->execute(['id' => $docRejected]);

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

        // Kasus B: revision_from_staff (dikembalikan ke mahasiswa, tidak ada step rejected)
        $docRevStaff = $this->createTestDocument($studentId, $staffId, $dosenId);
        DocumentWorkflow::returnForRevisionByStaff($docRevStaff, $staffId, 'Mohon lengkapi lampiran');

        $uploadStaffRevBlocked = false;
        try {
            DocumentWorkflow::uploadStaffRevision($docRevStaff, $staffId, 'storage/uploads/documents/y.pdf', 100);
        } catch (RuntimeException $e) {
            $uploadStaffRevBlocked = true;
        }
        $this->assert($uploadStaffRevBlocked, 'uploadStaffRevision harus menolak dokumen revision_from_staff.');

        $forwardStaffRevBlocked = false;
        try {
            DocumentWorkflow::forwardByStaff($docRevStaff, $staffId);
        } catch (RuntimeException $e) {
            $forwardStaffRevBlocked = true;
        }
        $this->assert($forwardStaffRevBlocked, 'forwardByStaff harus menolak dokumen revision_from_staff.');
    }

    public function testDocumentActionControllerBlocksRejectedAndRevisionFromStaffMutations(): void {
        [$studentId, $staffId, $dosenId] = $this->resolveActors();
        $docRejected = $this->createTestDocument($studentId, $staffId, $dosenId);
        $this->db->prepare("UPDATE documents SET status = 'rejected', rejection_reason = 'Permanen' WHERE id = :id")
            ->execute(['id' => $docRejected]);

        $docRevStaff = $this->createTestDocument($studentId, $staffId, $dosenId);
        DocumentWorkflow::returnForRevisionByStaff($docRevStaff, $staffId, 'Revisi oleh mahasiswa');

        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
        foreach ([$docRejected, $docRevStaff] as $targetDocId) {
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
                        $targetDocId
                    )
                );
                $json = json_decode($res['stdout'], true);
                $this->assert(
                    is_array($json) && ($json['success'] ?? true) === false,
                    "DocumentActionController::{$method} harus mengembalikan success=false untuk dokumen ID {$targetDocId}."
                );
            }
        }
    }

    public function testStaffQueueAndDetailViewContracts(): void {
        $dataTable = file_get_contents(__DIR__ . '/../../app/Views/components/data-table.php');
        $detailView = file_get_contents(__DIR__ . '/../../app/Views/staff/document-queue/detail.php');

        $this->assert(is_string($dataTable) && str_contains($dataTable, 'Revisi dari Pejabat'), 'data-table.php harus menampilkan label Revisi dari Pejabat.');
        $this->assert(is_string($dataTable) && str_contains($dataTable, 'Menunggu Revisi Mahasiswa'), 'data-table.php harus menampilkan label Menunggu Revisi Mahasiswa.');
        $this->assert(is_string($dataTable) && str_contains($dataTable, 'Ditolak Permanen'), 'data-table.php harus menampilkan label Ditolak Permanen.');

        $this->assert(is_string($detailView) && str_contains($detailView, '$isRevisionFromApprover'), 'detail.php harus mendefinisikan $isRevisionFromApprover.');
        $this->assert(is_string($detailView) && str_contains($detailView, '$canStaffHandle'), 'detail.php harus menggunakan $canStaffHandle untuk membuka kontrol perbaikan & penerusan.');
        $this->assert(is_string($detailView) && str_contains($detailView, 'Catatan Revisi dari Dosen / Pejabat:'), 'detail.php harus menampilkan banner Catatan Revisi dari Dosen / Pejabat.');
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
        $placeholders = implode(',', array_fill(0, count($this->cleanupDocIds), '?'));
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->prepare("DELETE FROM notifications WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM document_versions WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM documents WHERE id IN ($placeholders)")->execute($this->cleanupDocIds);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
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
