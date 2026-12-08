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

/**
 * Verifikasi E2E Penolakan Permanen (ADR-0020) di seluruh tahapan:
 * Diperiksa TU, ACC, Tanda Tangan, dan Pengajuan Langsung ke Dosen,
 * serta penguncian terminal oleh trigger trg_documents_terminal_status_immutable.
 */
class Issue05ReturnToStudentTest {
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
            'testPermanentRejectAcrossAllFourStagesIsTerminalAndImmutable',
            'testLegacyRevisionMethodsAreRemovedFromWorkflow',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        $this->cleanup();
        return $results;
    }

    private function cleanup(): void {
        if (empty($this->cleanupDocIds)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($this->cleanupDocIds), '?'));
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM notifications WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM document_versions WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id IN ($placeholders)")->execute($this->cleanupDocIds);
            $this->db->prepare("DELETE FROM documents WHERE id IN ($placeholders)")->execute($this->cleanupDocIds);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $msg): void {
        if ($expected !== $actual) {
            throw new RuntimeException($msg . ' (expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true) . ')');
        }
    }

    public function testPermanentRejectAcrossAllFourStagesIsTerminalAndImmutable(): void {
        $studentId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' LIMIT 1")->fetchColumn();
        $staffId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'staff_tu' LIMIT 1")->fetchColumn();
        $dosenId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();

        $scenarios = [
            ['label' => 'Diperiksa TU',   'route' => 'pejabat',        'status' => 'checking_staff',    'actor' => $staffId, 'step' => 0, 'role' => 'staff_tu',      'action' => 'verify'],
            ['label' => 'ACC',            'route' => 'pejabat',        'status' => 'in_verification',   'actor' => $dosenId, 'step' => 1, 'role' => 'verifikator',   'action' => 'verify'],
            ['label' => 'Tanda Tangan',   'route' => 'pejabat',        'status' => 'waiting_signature', 'actor' => $dosenId, 'step' => 1, 'role' => 'penandatangan', 'action' => 'sign'],
            ['label' => 'Langsung Dosen', 'route' => 'langsung_dosen', 'status' => 'waiting_signature', 'actor' => $dosenId, 'step' => 1, 'role' => 'penandatangan', 'action' => 'sign'],
        ];

        $docModel = new Document();
        foreach ($scenarios as $sc) {
            $code = 'TEST-PERM-' . bin2hex(random_bytes(4));
            $stmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, route_type, document_type_id,
                    applicant_user_id, created_by, status, current_step, created_at, updated_at
                ) VALUES (
                    :code, :title, :route, :dt, :stu, :stu2, :st, :cur, NOW(), NOW()
                )
                RETURNING id
            ");
            $stmt->execute([
                'code'  => $code,
                'title' => 'Uji Permanen ' . $sc['label'],
                'route' => $sc['route'],
                'dt'    => $docTypeId,
                'stu'   => $studentId,
                'stu2'  => $studentId,
                'st'    => $sc['status'],
                'cur'   => max(1, $sc['step']),
            ]);
            $docId = (int) $stmt->fetchColumn();
            $this->cleanupDocIds[] = $docId;

            $this->db->prepare("
                INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, action_type, status)
                VALUES (:doc_id, :ord, :role, :label, :uid, :act, 'pending')
            ")->execute([
                'doc_id' => $docId,
                'ord'    => $sc['step'],
                'role'   => $sc['role'],
                'label'  => $sc['label'],
                'uid'    => $sc['actor'],
                'act'    => $sc['action'],
            ]);

            $ok = DocumentWorkflow::rejectDocument($docId, $sc['actor'], 'Ditolak pada ' . $sc['label'], $sc['step']);
            $this->assertTrue($ok, "Penolakan pada {$sc['label']} harus berhasil.");
            $this->assertSame('rejected', $docModel->find($docId)['status'] ?? null, "Status setelah penolakan {$sc['label']} harus rejected.");

            // Trigger DB harus menolak pembukaan kembali status terminal rejected
            $reopenBlocked = false;
            try {
                $this->db->prepare("UPDATE documents SET status = 'checking_staff' WHERE id = :id")->execute(['id' => $docId]);
            } catch (\PDOException $e) {
                $reopenBlocked = true;
            }
            $this->assertTrue($reopenBlocked, "Trigger DB harus mengunci dokumen rejected dari {$sc['label']} agar tidak bisa dibuka kembali.");
        }
    }

    public function testLegacyRevisionMethodsAreRemovedFromWorkflow(): void {
        foreach (['returnForRevisionByStaff', 'requestRevisionByApprover', 'submitRevision', 'resubmitByStaffCreator', 'isRevisionFromApprover'] as $removedMethod) {
            $this->assertTrue(
                !method_exists(DocumentWorkflow::class, $removedMethod),
                "Metode usang DocumentWorkflow::{$removedMethod}() harus dihapus sesuai ADR-0020."
            );
        }
        $this->assertTrue(
            method_exists(DocumentWorkflow::class, 'uploadStaffRevision'),
            'DocumentWorkflow::uploadStaffRevision() harus tetap tersedia untuk perbaikan internal saat checking_staff.'
        );
    }
}

$runner = new Issue05ReturnToStudentTest();
$results = $runner->runAll();
$failed = 0;
foreach ($results as $name => $res) {
    if ($res['passed']) {
        echo "[PASS] {$name}\n";
    } else {
        echo "[FAIL] {$name}: {$res['error']}\n";
        $failed++;
    }
}
exit($failed > 0 ? 1 : 0);
