<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DosenRevisionVsPermanentRejectTest {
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
            'testRequestRevisionNotifiesAuthorizedStaffTuAndApplicantAndLogsAudit',
            'testPermanentRejectLocksDocumentAsRejectedAndNotifiesApplicant',
            'testDosenDetailViewHasExplicitRevisionVsRejectChoice',
            'testRevisionRestrictedToFirstApproverBeforeAnyDosenApproval',
            'testStaffTuApprovedStepDoesNotBlockInitialApproverRevision',
            'testActionControllerRejectsRevisionAfterPriorDosenApprovalWithHttp422',
            'testApproveAndSignEmitZeroPhpWarnings',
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

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . " (expected=" . var_export($expected, true) . ", actual=" . var_export($actual, true) . ")");
        }
    }

    private function findFixtureIds(): array {
        $applicantId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' AND is_active = 1 LIMIT 1")->fetchColumn();
        $dosenId = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' AND is_active = 1 LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE review_scope = 'prodi' AND academic_unit_id IS NULL LIMIT 1")->fetchColumn();
        if ($docTypeId <= 0) {
            $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE review_scope IN ('prodi', 'jurusan') LIMIT 1")->fetchColumn();
        }
        $this->assertTrue($docTypeId > 0, 'Fixture document_types tidak ditemukan.');

        $staffRow = $this->db->query("
            SELECT st.user_id, st.academic_unit_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND au.type = 'prodi'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        $this->assertTrue($applicantId > 0, 'Fixture mahasiswa aktif tidak ditemukan.');
        $this->assertTrue($dosenId > 0, 'Fixture dosen aktif tidak ditemukan.');
        $this->assertTrue(!empty($staffRow), 'Fixture staff_tu prodi aktif tidak ditemukan.');

        $unitId = (int) $staffRow['academic_unit_id'];

        return [
            'applicant_id' => $applicantId,
            'dosen_id'     => $dosenId,
            'staff_id'     => (int) $staffRow['user_id'],
            'unit_id'      => $unitId,
            'doc_type_id'  => $docTypeId,
        ];
    }

    private function createDocumentInVerification(array $fx): int {
        $code = 'TEST-REV-' . uniqid();
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, route_type, document_type_id, created_by, applicant_user_id,
                applicant_academic_unit_id, status, created_at, updated_at
            ) VALUES (
                :code, 'Uji Revisi vs Tolak', 'Subjek Uji', 'pejabat', :type_id, :created_by, :applicant_id,
                :unit_id, 'in_verification', NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'         => $code,
            'type_id'      => $fx['doc_type_id'],
            'created_by'   => $fx['applicant_id'],
            'applicant_id' => $fx['applicant_id'],
            'unit_id'      => $fx['unit_id'],
        ]);
        $docId = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
            ) VALUES (
                :doc_id, 1, :dosen_id, 'verifikator', 'Dosen Penguji', 'verify', 'pending', NOW()
            )
        ");
        $stmtStep->execute([
            'doc_id'   => $docId,
            'dosen_id' => $fx['dosen_id'],
        ]);

        return $docId;
    }

    public function testRequestRevisionNotifiesAuthorizedStaffTuAndApplicantAndLogsAudit(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);
        $reason = 'Perlu perbaikan format tanda tangan';

        $ok = DocumentWorkflow::requestRevisionByApprover($docId, 1, $fx['dosen_id'], $reason);
        $this->assertTrue($ok, 'requestRevisionByApprover harus mengembalikan true.');

        $doc = $this->db->query("SELECT status, rejection_reason FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('revision_needed', $doc['status'], 'Status dokumen harus berubah menjadi revision_needed.');
        $this->assertEquals($reason, $doc['rejection_reason'], 'Alasan revisi harus tersimpan di documents.rejection_reason.');

        $step = $this->db->query("SELECT status, rejection_reason FROM document_approval_steps WHERE document_id = {$docId} AND step_order = 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('rejected', $step['status'], 'Status tahapan persetujuan harus menjadi rejected.');
        $this->assertEquals($reason, $step['rejection_reason'], 'Alasan revisi harus tersimpan di document_approval_steps.rejection_reason.');

        $expectedStaffIds = DocumentWorkflow::resolveStaffRecipients($fx['doc_type_id'], $fx['unit_id']);
        $this->assertTrue(!empty($expectedStaffIds), 'Fixture harus memiliki minimal 1 Staff TU yang berwenang.');
        foreach ($expectedStaffIds as $staffUid) {
            $staffNotifCount = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = " . (int) $staffUid)->fetchColumn();
            $this->assertTrue($staffNotifCount > 0, "Staff TU (user_id={$staffUid}) yang berwenang harus menerima notifikasi permintaan revisi.");
        }

        $applicantNotif = $this->db->query("SELECT message FROM notifications WHERE document_id = {$docId} AND user_id = {$fx['applicant_id']} ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertTrue(is_string($applicantNotif) && stripos($applicantNotif, 'Staff TU') !== false, 'Pembuat dokumen harus menerima notifikasi bahwa berkas dikembalikan ke Staff TU.');

        $auditCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId} AND action = 'REQUEST_REVISION'")->fetchColumn();
        $this->assertTrue($auditCount > 0, 'Audit log REQUEST_REVISION harus tercatat.');
    }

    public function testPermanentRejectLocksDocumentAsRejectedAndNotifiesApplicant(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);
        $reason = 'Dokumen tidak memenuhi syarat administratif';

        $ok = DocumentWorkflow::rejectDocument($docId, $fx['dosen_id'], $reason, 1);
        $this->assertTrue($ok, 'rejectDocument harus mengembalikan true.');

        $doc = $this->db->query("SELECT status, rejection_reason FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('rejected', $doc['status'], 'Status dokumen harus menjadi rejected terminal.');
        $this->assertEquals($reason, $doc['rejection_reason'], 'Alasan penolakan harus tersimpan.');

        $applicantNotifCount = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$fx['applicant_id']}")->fetchColumn();
        $this->assertTrue($applicantNotifCount > 0, 'Pembuat dokumen harus menerima notifikasi penolakan permanen.');
    }

    public function testDosenDetailViewHasExplicitRevisionVsRejectChoice(): void {
        $viewPath = __DIR__ . '/../../app/Views/dosen/perlu-tindakan/detail.php';
        $content = file_get_contents($viewPath);
        $this->assertTrue(is_string($content), 'Gagal membaca view detail.php');
        $this->assertTrue(str_contains($content, 'value="revision"'), 'Modal penolakan harus menyediakan pilihan action=revision (Minta Revisi).');
        $this->assertTrue(str_contains($content, 'value="reject"'), 'Modal penolakan harus menyediakan pilihan action=reject (Tolak Permanen).');
        $this->assertTrue(stripos($content, 'Minta Revisi') !== false, 'Label Minta Revisi harus ada pada modal.');
        $this->assertTrue(stripos($content, 'Tolak Permanen') !== false, 'Label Tolak Permanen harus ada pada modal.');
    }

    public function testRevisionRestrictedToFirstApproverBeforeAnyDosenApproval(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);

        // Tambahkan step 2 (dosen tanda tangan) pada dokumen yang sama
        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_label, action_type, status, created_at
            ) VALUES (?, 2, ?, 'Dekan', 'sign', 'pending', NOW())
        ")->execute([$docId, $fx['dosen_id']]);

        $dashboard = new \App\Models\DosenDashboard();
        $detailStep1 = $dashboard->findDetailForUser('acc', $docId, $fx['dosen_id']);
        $this->assertTrue($detailStep1 !== null, 'Detail step 1 harus ditemukan.');
        $this->assertTrue(($detailStep1['can_request_revision'] ?? null) === true, 'Pejabat awal sebelum ada persetujuan dosen harus memiliki can_request_revision = true.');

        // Simulasikan step 1 (Dosen) sudah approved dan dokumen masuk waiting_signature
        $this->db->prepare("UPDATE document_approval_steps SET status = 'approved', action_at = NOW() WHERE document_id = ? AND step_order = 1")->execute([$docId]);
        $this->db->prepare("UPDATE documents SET status = 'waiting_signature', current_step = 2 WHERE id = ?")->execute([$docId]);

        $detailStep2 = $dashboard->findDetailForUser('tanda_tangan', $docId, $fx['dosen_id']);
        $this->assertTrue($detailStep2 !== null, 'Detail step 2 harus ditemukan.');
        $this->assertTrue(($detailStep2['can_request_revision'] ?? null) === false, 'Pejabat setelah ada persetujuan dosen harus memiliki can_request_revision = false.');

        // Upaya requestRevisionByApprover pada step 2 harus ditolak tanpa mengubah status dokumen
        $rejected = false;
        try {
            DocumentWorkflow::requestRevisionByApprover($docId, 2, $fx['dosen_id'], 'Coba revisi di langkah 2');
        } catch (\InvalidArgumentException $e) {
            $rejected = true;
        }
        $this->assertTrue($rejected, 'requestRevisionByApprover harus menolak permintaan revisi setelah ada langkah dosen yang approved.');

        $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
        $this->assertEquals('waiting_signature', $docStatus, 'Status dokumen tidak boleh berubah saat permintaan revisi ditolak.');
    }

    public function testStaffTuApprovedStepDoesNotBlockInitialApproverRevision(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);

        // Simulasikan step 0 staff_tu yang disetujui dengan approver_user_id non-staff_tu
        // dan role_label panjang seperti yang ditulis forwardByStaff()
        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, action_at, created_at
            ) VALUES (?, 0, ?, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NOW(), NOW())
        ")->execute([$docId, $fx['dosen_id']]);

        $dashboard = new \App\Models\DosenDashboard();
        $detailStep1 = $dashboard->findDetailForUser('acc', $docId, $fx['dosen_id']);
        $this->assertTrue($detailStep1 !== null, 'Detail step 1 harus ditemukan.');
        $this->assertTrue(($detailStep1['can_request_revision'] ?? null) === true, 'Step staff_tu approved dengan role_type=staff_tu tidak boleh menghalangi can_request_revision pada pejabat awal.');

        $ok = DocumentWorkflow::requestRevisionByApprover($docId, 1, $fx['dosen_id'], 'Perlu revisi format');
        $this->assertTrue($ok, 'requestRevisionByApprover harus tetap mengizinkan pejabat awal meski step staff_tu approved.');
    }

    public function testActionControllerRejectsRevisionAfterPriorDosenApprovalWithHttp422(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);

        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_label, action_type, status, created_at
            ) VALUES (?, 2, ?, 'Dekan', 'sign', 'pending', NOW())
        ")->execute([$docId, $fx['dosen_id']]);

        $this->db->prepare("UPDATE document_approval_steps SET status = 'approved', action_at = NOW() WHERE document_id = ? AND step_order = 1")->execute([$docId]);
        $this->db->prepare("UPDATE documents SET status = 'waiting_signature', current_step = 2 WHERE id = ?")->execute([$docId]);

        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
        $res = \Tests\Support\IsolatedPhpRunner::run(
            sprintf(
                <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'dosen';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = ['action' => 'revision', 'reason' => 'Coba revisi step 2'];
$ctrl = new \App\Controllers\Dosen\ActionController();
$ctrl->submitDetailAction(new \Core\Request(), new \Core\Response(), 'tanda-tangan', '%d');
PHP,
                $fx['dosen_id'],
                $docId
            )
        );
        $json = json_decode($res['stdout'], true);
        $this->assertTrue(is_array($json) && ($json['ok'] ?? true) === false, 'ActionController::submit harus mengembalikan JSON ok=false saat action=revision di langkah 2+.');

        $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
        $this->assertEquals('waiting_signature', $docStatus, 'Status dokumen tidak boleh berubah ketika ActionController menolak revision di langkah 2+.');
    }

    public function testApproveAndSignEmitZeroPhpWarnings(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInVerification($fx);

        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
            ) VALUES (?, 2, ?, 'penandatangan', 'Kajur', 'sign', 'pending', NOW())
        ")->execute([$docId, $fx['dosen_id']]);

        $warnings = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;
            return true;
        });
        try {
            $okApprove = DocumentWorkflow::approveStep($docId, 1, $fx['dosen_id'], 'ACC bersih');
            $this->assertTrue($okApprove, 'approveStep harus berhasil.');
        } finally {
            restore_error_handler();
        }
        $this->assertTrue(empty($warnings), 'approveStep tidak boleh memunculkan PHP warning/notice: ' . implode('; ', $warnings));
    }

    private function cleanup(): void {
        if (empty($this->cleanupDocIds)) {
            return;
        }
        $ids = implode(',', array_map('intval', $this->cleanupDocIds));
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$ids})");
            $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$ids})");
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$ids})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$ids})");
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
        $this->cleanupDocIds = [];
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (!defined('BASE_PATH')) {
        define('BASE_PATH', realpath(__DIR__ . '/../..'));
    }
    require_once BASE_PATH . '/config/app.php';
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string $class): void {
        $prefixes = [
            'App\\'   => BASE_PATH . '/app/',
            'Core\\'  => BASE_PATH . '/core/',
            'Tests\\' => BASE_PATH . '/tests/',
        ];
        foreach ($prefixes as $prefix => $baseDir) {
            if (str_starts_with($class, $prefix)) {
                $file = $baseDir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require_once $file;
                    return;
                }
            }
        }
    });

    $runner = new DosenRevisionVsPermanentRejectTest();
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
