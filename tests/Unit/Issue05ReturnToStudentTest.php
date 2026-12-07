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
            'testReturnForRevisionByStaffEscalatesRevisionFromApproverToStudent',
            'testEndToEndEscalationDosenToStaffToMahasiswaV2ToStaffToDosenApprove',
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

    private function createRevisionFromApproverFixture(): array {
        $studentId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' LIMIT 1")->fetchColumn();
        $staffId   = (int) $this->db->query("SELECT id FROM users WHERE role IN ('staff_tu', 'staff', 'admin') LIMIT 1")->fetchColumn();
        $dosenId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();
        $unitId    = (int) $this->db->query("SELECT id FROM academic_units LIMIT 1")->fetchColumn();

        if (!$studentId || !$staffId || !$dosenId || !$docTypeId || !$unitId) {
            throw new RuntimeException('Data fixture dasar tidak lengkap.');
        }

        $code = 'TEST-ISS05-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, route_type, document_type_id,
                applicant_user_id, created_by, status, current_step,
                rejection_reason, created_at, updated_at
            ) VALUES (
                :code, 'Test Eskalasi Kembalikan ke Mahasiswa', 'pejabat', :dt,
                :stu, :stu2, 'revision_needed', 1,
                'Lampiran belum sesuai format prodi.', NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code' => $code,
            'dt'   => $docTypeId,
            'stu'  => $studentId,
            'stu2' => $studentId,
        ]);
        $docId = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, created_at)
            VALUES (:doc_id, 1, 'uploads/documents/test_v1.pdf', 1024, :stu, NOW())
        ")->execute(['doc_id' => $docId, 'stu' => $studentId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, status, action_at)
            VALUES (:doc_id, 0, 'staff_tu', 'Staff TU', :staff_id, 'approved', NOW())
        ")->execute(['doc_id' => $docId, 'staff_id' => $staffId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, status, rejection_reason, action_at)
            VALUES (:doc_id, 1, 'verifikator', 'Kaprodi', :dosen_id, 'rejected', 'Lampiran belum sesuai format prodi.', NOW())
        ")->execute(['doc_id' => $docId, 'dosen_id' => $dosenId]);

        return [
            'doc_id'     => $docId,
            'student_id' => $studentId,
            'staff_id'   => $staffId,
            'dosen_id'   => $dosenId,
        ];
    }

    public function testReturnForRevisionByStaffEscalatesRevisionFromApproverToStudent(): void {
        $fx = $this->createRevisionFromApproverFixture();
        $docId = $fx['doc_id'];
        $staffId = $fx['staff_id'];
        $studentId = $fx['student_id'];

        $docModel = new Document();
        $before = $docModel->find($docId);
        $this->assertSame('revision_needed', $before['status'] ?? null, 'Awalnya dokumen harus berstatus revision_needed.');

        $reason = 'Mohon unggah ulang lampiran KRS terbaru yang sudah ditandatangani.';
        $ok = DocumentWorkflow::returnForRevisionByStaff($docId, $staffId, $reason);
        $this->assertTrue($ok, 'returnForRevisionByStaff harus mengembalikan true.');

        $after = $docModel->find($docId);
        $this->assertSame('revision_needed', $after['status'] ?? null, 'Status dokumen tetap revision_needed.');
        $this->assertSame($reason, $after['rejection_reason'] ?? null, 'Alasan revisi dokumen harus diperbarui.');

        $steps = $docModel->getVerificationSteps($docId);
        $staffStep = null;
        $dosenStep = null;
        foreach ($steps as $s) {
            if (($s['role_type'] ?? '') === 'staff_tu') {
                $staffStep = $s;
            } else {
                $dosenStep = $s;
            }
        }
        $this->assertSame('rejected', $staffStep['status'] ?? null, 'Langkah staff_tu harus ditandai rejected.');
        $this->assertSame($reason, $staffStep['rejection_reason'] ?? null, 'Alasan pada langkah staff_tu harus sesuai.');
        $this->assertSame('pending', $dosenStep['status'] ?? null, 'Langkah non-staff_tu yang sebelumnya rejected harus kembali menjadi pending.');

        $notifStmt = $this->db->prepare("SELECT title, message FROM notifications WHERE document_id = :id AND user_id = :uid ORDER BY id DESC LIMIT 1");
        $notifStmt->execute(['id' => $docId, 'uid' => $studentId]);
        $notif = $notifStmt->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($notif) && ($notif['title'] ?? '') === 'Permintaan Revisi Dokumen', 'Notifikasi Permintaan Revisi Dokumen harus terkirim ke Mahasiswa.');

        $auditStmt = $this->db->prepare("SELECT action, description FROM audit_logs WHERE document_id = :id AND user_id = :uid ORDER BY id DESC LIMIT 1");
        $auditStmt->execute(['id' => $docId, 'uid' => $staffId]);
        $audit = $auditStmt->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($audit) && ($audit['action'] ?? '') === 'REQUEST_REVISION', 'Log audit REQUEST_REVISION harus tercatat.');
    }

    public function testEndToEndEscalationDosenToStaffToMahasiswaV2ToStaffToDosenApprove(): void {
        $studentId = (int) $this->db->query("SELECT id FROM users WHERE role = 'mahasiswa' LIMIT 1")->fetchColumn();
        $staffId   = (int) $this->db->query("SELECT id FROM users WHERE role IN ('staff_tu', 'staff', 'admin') LIMIT 1")->fetchColumn();
        $dosenId   = (int) $this->db->query("SELECT id FROM users WHERE role = 'dosen' LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();

        $code = 'TEST-E2E-05-' . bin2hex(random_bytes(4));
        $stmtDoc2 = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, route_type, document_type_id,
                applicant_user_id, created_by, status, current_step,
                created_at, updated_at
            ) VALUES (
                :code, 'Test E2E Eskalasi Kembalikan ke Mahasiswa', 'pejabat', :dt,
                :stu, :stu2, 'in_verification', 1,
                NOW(), NOW()
            )
            RETURNING id
        ");
        $stmtDoc2->execute([
            'code' => $code,
            'dt'   => $docTypeId,
            'stu'  => $studentId,
            'stu2' => $studentId,
        ]);
        $docId = (int) $stmtDoc2->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, created_at)
            VALUES (:doc_id, 1, 'uploads/documents/test_e2e_v1.pdf', 1024, :stu, NOW())
        ")->execute(['doc_id' => $docId, 'stu' => $studentId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, status, action_at)
            VALUES (:doc_id, 0, 'staff_tu', 'Staff TU', :staff_id, 'approved', NOW())
        ")->execute(['doc_id' => $docId, 'staff_id' => $staffId]);

        $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, status)
            VALUES (:doc_id, 1, 'verifikator', 'Kaprodi', :dosen_id, 'pending')
        ")->execute(['doc_id' => $docId, 'dosen_id' => $dosenId]);

        $docModel = new Document();

        // 1. Dosen Minta Revisi
        $this->assertTrue(
            DocumentWorkflow::requestRevisionByApprover($docId, 1, $dosenId, 'Format surat belum sesuai.'),
            'Dosen harus dapat meminta revisi.'
        );
        $this->assertSame('revision_needed', $docModel->find($docId)['status'] ?? null, 'Status harus revision_needed setelah Dosen minta revisi.');

        // 2. Staff TU Kembalikan ke Mahasiswa
        $this->assertTrue(
            DocumentWorkflow::returnForRevisionByStaff($docId, $staffId, 'Mohon unggah ulang PDF sesuai template.'),
            'Staff TU harus dapat mengembalikan ke Mahasiswa.'
        );
        $this->assertSame('revision_needed', $docModel->find($docId)['status'] ?? null, 'Status tetap revision_needed setelah dikembalikan ke Mahasiswa.');

        $tempPdfRel = 'storage/uploads/documents/test_e2e_v2_' . bin2hex(random_bytes(4)) . '.pdf';
        $tempPdfAbs = BASE_PATH . '/public/' . $tempPdfRel;
        if (!is_dir(dirname($tempPdfAbs))) {
            mkdir(dirname($tempPdfAbs), 0755, true);
        }
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $outEsc = str_replace('\\', '/', $tempPdfAbs);
        exec('node -e ' . escapeshellarg("const fs=require('fs'),{PDFDocument,StandardFonts}=require('{$pdfLibPath}');(async()=>{const d=await PDFDocument.create(),p=d.addPage([595,842]),f=await d.embedFont(StandardFonts.Helvetica);p.drawText('Uji E2E v2 {{ttd_1}}',{x:60,y:700,size:11,font:f});fs.writeFileSync('{$outEsc}',await d.save());})();") . ' 2>&1', $nOut, $nCode);
        if ($nCode !== 0) {
            throw new \RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $nOut));
        }

        // 3. Mahasiswa Unggah Ulang v2
        $this->assertTrue(
            DocumentWorkflow::submitRevision($docId, $studentId, $tempPdfRel, 2048, 'Sudah diperbaiki v2'),
            'Mahasiswa harus dapat mengunggah ulang v2.'
        );
        $this->assertSame('checking_staff', $docModel->find($docId)['status'] ?? null, 'Status harus kembali ke checking_staff setelah Mahasiswa unggah ulang v2.');

        // 4. Staff TU Teruskan kembali ke Dosen (dengan 1 penandatangan sesuai kontrak PDF {{ttd_1}})
        try {
            $this->assertTrue(
                DocumentWorkflow::forwardByStaff($docId, $staffId, [[
                    'step_order'       => 1,
                    'approver_user_id' => $dosenId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ]], 'Berkas v2 sudah lengkap.'),
                'Staff TU harus dapat meneruskan kembali v2 ke Dosen.'
            );
        } finally {
            if (is_file($tempPdfAbs)) {
                @unlink($tempPdfAbs);
            }
        }

        // 5. Dosen Sahkan / Setujui
        $this->assertTrue(
            DocumentWorkflow::approveStep($docId, 1, $dosenId, 'Disetujui.'),
            'Dosen harus dapat menyetujui dokumen v2.'
        );
        $finalDoc = $docModel->find($docId);
        $this->assertTrue(
            in_array($finalDoc['status'] ?? '', ['signed', 'completed'], true),
            'Status akhir dokumen harus signed/completed.'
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
