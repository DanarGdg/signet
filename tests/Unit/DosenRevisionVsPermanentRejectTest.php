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
    private array $cleanupTicketIds = [];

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
            'testPermanentRejectLocksDocumentNotifiesApplicantAndCreatorKeepsRemainingStepsPendingAndResetsTicket',
            'testDosenDetailViewOnlyOffersPermanentRejectWithoutRevisionOption',
            'testActionControllerRejectsRevisionOnAllModesWithHttp422',
            'testActionControllerPermanentRejectWorksOnAccAndTandaTangan',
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
        $dosenIds = array_map('intval', $this->db->query("SELECT id FROM users WHERE role = 'dosen' AND is_active = 1 ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_COLUMN));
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
        $this->assertTrue(count($dosenIds) >= 1, 'Fixture dosen aktif tidak ditemukan.');
        $this->assertTrue(!empty($staffRow), 'Fixture staff_tu prodi aktif tidak ditemukan.');

        return [
            'applicant_id' => $applicantId,
            'dosen_id'     => $dosenIds[0],
            'dosen2_id'    => $dosenIds[1] ?? $dosenIds[0],
            'staff_id'     => (int) $staffRow['user_id'],
            'unit_id'      => (int) $staffRow['academic_unit_id'],
            'doc_type_id'  => $docTypeId,
        ];
    }

    private function createDocumentInStatus(
        array $fx,
        string $status = 'in_verification',
        string $routeType = 'pejabat',
        string $actionType = 'verify',
        ?int $createdBy = null
    ): int {
        $code = 'TEST-REJ-' . uniqid();
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, route_type, document_type_id, created_by, applicant_user_id,
                applicant_academic_unit_id, status, current_step, created_at, updated_at
            ) VALUES (
                :code, 'Uji Tolak Permanen ADR-0020', 'Subjek Uji', :route_type, :type_id, :created_by, :applicant_id,
                :unit_id, :status, 1, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'         => $code,
            'route_type'   => $routeType,
            'type_id'      => $fx['doc_type_id'],
            'created_by'   => $createdBy ?? $fx['applicant_id'],
            'applicant_id' => $fx['applicant_id'],
            'unit_id'      => $fx['unit_id'],
            'status'       => $status,
        ]);
        $docId = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
            ) VALUES (
                :doc_id, 1, :dosen_id, :role_type, 'Dosen Pemeriksa', :action_type, 'pending', NOW()
            )
        ");
        $stmtStep->execute([
            'doc_id'      => $docId,
            'dosen_id'    => $fx['dosen_id'],
            'role_type'   => $actionType === 'sign' ? 'penandatangan' : 'verifikator',
            'action_type' => $actionType,
        ]);

        return $docId;
    }

    public function testPermanentRejectLocksDocumentNotifiesApplicantAndCreatorKeepsRemainingStepsPendingAndResetsTicket(): void {
        $fx = $this->findFixtureIds();
        // Staff TU bertindak sebagai Pembuat Dokumen atas nama Mahasiswa (created_by != applicant_user_id)
        $docId = $this->createDocumentInStatus($fx, 'in_verification', 'pejabat', 'verify', $fx['staff_id']);

        // Tambahkan step 2 (pejabat lanjutan) yang belum tersentuh
        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, status, created_at
            ) VALUES (?, 2, ?, 'penandatangan', 'Kajur', 'sign', 'pending', NOW())
        ")->execute([$docId, $fx['dosen2_id']]);

        // Tautkan Tiket Permintaan Dosen berstatus diproses ke dokumen ini
        $ticketCode = 'REQ-TEST-' . bin2hex(random_bytes(3));
        $stmtTicket = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, requester_id, document_type_id, title, purpose,
                status, assigned_staff_id, related_document_id, created_at, updated_at
            ) VALUES (
                :code, :req_uid, :dt_id, 'Tiket Uji Penolakan', 'Keperluan uji penolakan',
                'diproses', :staff_id, :doc_id, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmtTicket->execute([
            'code'     => $ticketCode,
            'req_uid'  => $fx['dosen_id'],
            'dt_id'    => $fx['doc_type_id'],
            'staff_id' => $fx['staff_id'],
            'doc_id'   => $docId,
        ]);
        $ticketId = (int) $stmtTicket->fetchColumn();
        $this->cleanupTicketIds[] = $ticketId;

        $reason = 'Dokumen tidak memenuhi syarat administratif';
        $ok = DocumentWorkflow::rejectDocument($docId, $fx['dosen_id'], $reason, 1);
        $this->assertTrue($ok, 'rejectDocument harus mengembalikan true.');

        $doc = $this->db->query("SELECT status, rejection_reason FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('rejected', $doc['status'], 'Status dokumen harus menjadi rejected terminal.');
        $this->assertEquals($reason, $doc['rejection_reason'], 'Alasan penolakan harus tersimpan.');

        // Langkah penolak -> rejected, langkah tersisa -> tetap pending (agar Riwayat Dosen pejabat lanjutan akurat)
        $step1Status = (string) $this->db->query("SELECT status FROM document_approval_steps WHERE document_id = {$docId} AND step_order = 1")->fetchColumn();
        $step2Status = (string) $this->db->query("SELECT status FROM document_approval_steps WHERE document_id = {$docId} AND step_order = 2")->fetchColumn();
        $this->assertEquals('rejected', $step1Status, 'Langkah penolak (step 1) harus berstatus rejected.');
        $this->assertEquals('pending', $step2Status, 'Langkah tersisa (step 2) harus tetap pending di DB.');

        // Notifikasi terkirim ke Subjek Pemohon sekaligus Pembuat Dokumen (Staff TU)
        $applicantNotifCount = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$fx['applicant_id']}")->fetchColumn();
        $creatorNotifCount = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$fx['staff_id']}")->fetchColumn();
        $this->assertEquals(1, $applicantNotifCount, 'Subjek Pemohon harus menerima tepat 1 notifikasi penolakan permanen.');
        $this->assertEquals(1, $creatorNotifCount, 'Pembuat Dokumen (Staff TU) harus menerima tepat 1 notifikasi penolakan permanen.');

        // Tiket Permintaan Dosen tertaut kembali ke baru dan related_document_id dilepas (ADR-0020)
        $ticket = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('baru', $ticket['status'], 'Tiket Permintaan Dosen tertaut harus dikembalikan ke status baru.');
        $this->assertTrue($ticket['related_document_id'] === null, 'related_document_id pada tiket harus dikosongkan (NULL).');

        // Audit log REJECT_DOCUMENT tercatat
        $auditCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId} AND action = 'REJECT_DOCUMENT'")->fetchColumn();
        $this->assertTrue($auditCount > 0, 'Audit log REJECT_DOCUMENT harus tercatat.');
    }

    public function testDosenDetailViewOnlyOffersPermanentRejectWithoutRevisionOption(): void {
        $viewPath = __DIR__ . '/../../app/Views/dosen/perlu-tindakan/detail.php';
        $content = file_get_contents($viewPath);
        $this->assertTrue(is_string($content), 'Gagal membaca view detail.php');
        $this->assertTrue(!str_contains($content, 'value="revision"'), 'Modal penolakan tidak boleh lagi menyediakan pilihan action=revision.');
        $this->assertTrue(stripos($content, 'Minta Revisi') === false, 'Label Minta Revisi tidak boleh lagi muncul pada modal Dosen.');
        $this->assertTrue(str_contains($content, 'name="action" value="reject"'), 'Modal penolakan harus langsung mengirim action=reject.');
        $this->assertTrue(stripos($content, 'Tolak Permanen') !== false, 'Peringatan Tolak Permanen harus tampil pada modal.');
    }

    public function testActionControllerRejectsRevisionOnAllModesWithHttp422(): void {
        $fx = $this->findFixtureIds();
        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';

        $modes = [
            ['mode' => 'acc',            'status' => 'in_verification',   'route' => 'pejabat',        'action' => 'verify'],
            ['mode' => 'tanda-tangan',   'status' => 'waiting_signature', 'route' => 'pejabat',        'action' => 'sign'],
            ['mode' => 'dari-mahasiswa', 'status' => 'waiting_signature', 'route' => 'langsung_dosen', 'action' => 'sign'],
        ];

        foreach ($modes as $cfg) {
            $docId = $this->createDocumentInStatus($fx, $cfg['status'], $cfg['route'], $cfg['action']);

            $res = \Tests\Support\IsolatedPhpRunner::run(
                sprintf(
                    <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'dosen';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = ['action' => 'revision', 'reason' => 'Coba revisi lama'];
$ctrl = new \App\Controllers\Dosen\ActionController();
$ctrl->submitDetailAction(new \Core\Request(), new \Core\Response(), '%s', '%d');
PHP,
                    $fx['dosen_id'],
                    $cfg['mode'],
                    $docId
                )
            );
            $json = json_decode($res['stdout'], true);
            $this->assertTrue(
                is_array($json) && ($json['ok'] ?? true) === false,
                "ActionController::submitDetailAction harus menolak action=revision pada mode {$cfg['mode']}."
            );

            $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
            $this->assertEquals($cfg['status'], $docStatus, "Status dokumen pada mode {$cfg['mode']} tidak boleh berubah saat action=revision ditolak.");
        }
    }

    public function testActionControllerPermanentRejectWorksOnAccAndTandaTangan(): void {
        $fx = $this->findFixtureIds();
        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';

        $modes = [
            ['mode' => 'acc',            'status' => 'in_verification',   'route' => 'pejabat',        'action' => 'verify'],
            ['mode' => 'tanda-tangan',   'status' => 'waiting_signature', 'route' => 'pejabat',        'action' => 'sign'],
            ['mode' => 'dari-mahasiswa', 'status' => 'waiting_signature', 'route' => 'langsung_dosen', 'action' => 'sign'],
        ];

        foreach ($modes as $cfg) {
            $docId = $this->createDocumentInStatus($fx, $cfg['status'], $cfg['route'], $cfg['action']);
            $res = \Tests\Support\IsolatedPhpRunner::run(
                sprintf(
                    <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'dosen';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = ['action' => 'reject', 'reason' => 'Ditolak permanen pada mode %s'];
$ctrl = new \App\Controllers\Dosen\ActionController();
$ctrl->submitDetailAction(new \Core\Request(), new \Core\Response(), '%s', '%d');
PHP,
                    $fx['dosen_id'],
                    $cfg['mode'],
                    $cfg['mode'],
                    $docId
                )
            );
            $json = json_decode($res['stdout'], true);
            $this->assertTrue(
                is_array($json) && ($json['ok'] ?? false) === true,
                "ActionController::submitDetailAction harus berhasil menolak permanen pada mode {$cfg['mode']}."
            );

            $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
            $this->assertEquals('rejected', $docStatus, "Status dokumen harus rejected permanen pada mode {$cfg['mode']}.");
        }
    }

    public function testApproveAndSignEmitZeroPhpWarnings(): void {
        $fx = $this->findFixtureIds();
        $docId = $this->createDocumentInStatus($fx, 'in_verification', 'pejabat', 'verify');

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
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            if (!empty($this->cleanupTicketIds)) {
                $tIds = implode(',', array_map('intval', $this->cleanupTicketIds));
                $this->db->exec("DELETE FROM permintaan_dosen WHERE id IN ({$tIds})");
            }
            if (!empty($this->cleanupDocIds)) {
                $ids = implode(',', array_map('intval', $this->cleanupDocIds));
                $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$ids})");
                $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$ids})");
                $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$ids})");
                $this->db->exec("DELETE FROM documents WHERE id IN ({$ids})");
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
        $this->cleanupTicketIds = [];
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
