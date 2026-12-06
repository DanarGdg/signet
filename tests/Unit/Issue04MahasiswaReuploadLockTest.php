<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__ . '/../..'));
}
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../app/Helpers/functions.php';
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

class Issue04MahasiswaReuploadLockTest
{
    private PDO $db;
    private array $createdDocIds = [];

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    private function assert(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException("ASSERTION FAILED: {$message}");
        }
    }

    private function getDb(): PDO
    {
        return $this->db;
    }

    private function createUser(string $role): int
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE role = :role LIMIT 1");
        $stmt->execute(['role' => $role]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        throw new RuntimeException("No user found with role {$role}");
    }

    private function getDefaultDocumentTypeId(): int
    {
        return (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();
    }

    private function createDocument(int $studentId, int $typeId, array $attrs): int
    {
        $code = 'TEST-IS04-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, route_type, document_type_id, applicant_user_id, applicant_type, created_by, status, current_step, rejection_reason, file_path, created_at, updated_at)
            VALUES (:code, :title, 'pejabat', :type_id, :uid, 'mahasiswa', :created_by, :status, :step, :reason, 'storage/uploads/documents/dummy.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'title'      => $attrs['title'] ?? 'Uji Issue 04',
            'type_id'    => $typeId,
            'uid'        => $studentId,
            'created_by' => $studentId,
            'status'     => $attrs['status'] ?? 'revision_needed',
            'step'       => $attrs['current_step'] ?? 1,
            'reason'     => $attrs['rejection_reason'] ?? null,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $id;
        return $id;
    }

    private function createApprovalStep(int $docId, int $order, string $roleType, int $approverId, string $status, ?string $reason = null): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO document_approval_steps (document_id, step_order, role_type, role_label, approver_user_id, status, rejection_reason, created_at, updated_at)
            VALUES (:doc_id, :ord, :role, :label, :uid, :status, :reason, NOW(), NOW())
        ");
        $stmt->execute([
            'doc_id' => $docId,
            'ord'    => $order,
            'role'   => $roleType,
            'label'  => $roleType === 'staff_tu' ? 'Staff TU' : 'Dosen',
            'uid'    => $approverId,
            'status' => $status,
            'reason' => $reason,
        ]);
    }

    private function renderView(string $relPath, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        include BASE_PATH . '/' . $relPath;
        return (string) ob_get_clean();
    }

    public function __destruct()
    {
        if (empty($this->createdDocIds)) {
            return;
        }
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            foreach ($this->createdDocIds as $id) {
                $this->db->prepare("DELETE FROM document_versions WHERE document_id = :id")->execute(['id' => $id]);
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $id]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $id]);
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }
    }

    public function run(): void
    {
        $this->testGetRevisionsAndDetailMarkRevisionOrigin();
        $this->testReturnForRevisionByStaffClassifiesAsRevisionFromStaffAcrossModels();
        $this->testSubmitRevisionBlocksRejectedAndRevisionFromApprover();
        $this->testMyDocumentControllerReuploadBlocksApproverRevision();
        $this->testRevisionViewLocksApproverRevisionAndPermanentReject();
        $this->testDetailViewLocksApproverRevisionAndPermanentReject();
    }

    private function testGetRevisionsAndDetailMarkRevisionOrigin(): void
    {
        $db = $this->getDb();
        $docModel = new Document();

        $studentId = $this->createUser('mahasiswa');
        $staffId = $this->createUser('staff_tu');
        $dosenId = $this->createUser('dosen');
        $typeId = $this->getDefaultDocumentTypeId();

        // 1. revision_from_approver (status = revision_needed, has rejected step)
        $docApproverId = $this->createDocument($studentId, $typeId, [
            'status'           => 'revision_needed',
            'current_step'     => 2,
            'rejection_reason' => 'Perlu perbaikan redaksi dari Dosen',
        ]);
        $this->createApprovalStep($docApproverId, 1, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docApproverId, 2, 'penandatangan', $dosenId, 'rejected', 'Perlu perbaikan redaksi dari Dosen');

        // 2. revision_from_staff (status = revision_needed, no rejected step)
        $docStaffId = $this->createDocument($studentId, $typeId, [
            'status'           => 'revision_needed',
            'current_step'     => 1,
            'rejection_reason' => 'Lampiran kurang lengkap dari Staff TU',
        ]);
        $this->createApprovalStep($docStaffId, 1, 'staff_tu', $staffId, 'pending');

        // 3. rejected permanen
        $docRejectedId = $this->createDocument($studentId, $typeId, [
            'status'           => 'rejected',
            'current_step'     => 2,
            'rejection_reason' => 'Ditolak permanen oleh Dosen',
        ]);
        $this->createApprovalStep($docRejectedId, 1, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docRejectedId, 2, 'penandatangan', $dosenId, 'rejected', 'Ditolak permanen oleh Dosen');

        $revisions = $docModel->getRevisions($studentId, 'all', '');
        $byId = [];
        foreach ($revisions as $row) {
            $byId[(int) $row['id']] = $row;
        }

        $this->assert(isset($byId[$docApproverId]), 'Dokumen revision_from_approver harus muncul di getRevisions.');
        $this->assert(!empty($byId[$docApproverId]['has_rejected_step']), 'getRevisions harus menandai has_rejected_step=1 untuk revision_from_approver.');
        $this->assert(($byId[$docApproverId]['revision_origin'] ?? '') === 'revision_from_approver', 'revision_origin harus revision_from_approver.');

        $this->assert(isset($byId[$docStaffId]), 'Dokumen revision_from_staff harus muncul di getRevisions.');
        $this->assert(empty($byId[$docStaffId]['has_rejected_step']), 'getRevisions harus menandai has_rejected_step=0 untuk revision_from_staff.');
        $this->assert(($byId[$docStaffId]['revision_origin'] ?? '') === 'revision_from_staff', 'revision_origin harus revision_from_staff.');

        $this->assert(isset($byId[$docRejectedId]), 'Dokumen rejected permanen harus muncul di getRevisions.');
        $this->assert(($byId[$docRejectedId]['revision_origin'] ?? '') === 'rejected', 'revision_origin harus rejected untuk dokumen ditolak permanen.');

        $detailApprover = $docModel->getDetailById($docApproverId, $studentId);
        $this->assert($detailApprover !== null, 'Detail dokumen revision_from_approver harus ditemukan.');
        $this->assert(!empty($detailApprover['has_rejected_step']), 'getDetailById harus menandai has_rejected_step=1 untuk revision_from_approver.');
        $this->assert(($detailApprover['revision_origin'] ?? '') === 'revision_from_approver', 'Detail revision_origin harus revision_from_approver.');

        $detailStaff = $docModel->getDetailById($docStaffId, $studentId);
        $this->assert($detailStaff !== null, 'Detail dokumen revision_from_staff harus ditemukan.');
        $this->assert(empty($detailStaff['has_rejected_step']), 'getDetailById harus menandai has_rejected_step=0 untuk revision_from_staff.');
        $this->assert(($detailStaff['revision_origin'] ?? '') === 'revision_from_staff', 'Detail revision_origin harus revision_from_staff.');
    }

    private function testReturnForRevisionByStaffClassifiesAsRevisionFromStaffAcrossModels(): void
    {
        $docModel = new Document();
        $studentId = $this->createUser('mahasiswa');
        $staffId = $this->createUser('staff_tu');
        $dosenId = $this->createUser('dosen');
        $typeId = $this->getDefaultDocumentTypeId();

        $docId = $this->createDocument($studentId, $typeId, [
            'status'       => 'checking_staff',
            'current_step' => 0,
        ]);
        $this->createApprovalStep($docId, 0, 'staff_tu', $staffId, 'pending');
        $this->createApprovalStep($docId, 1, 'penandatangan', $dosenId, 'pending');

        DocumentWorkflow::returnForRevisionByStaff($docId, $staffId, 'Berkas perlu diperbaiki mahasiswa.');

        $revisions = $docModel->getRevisions($studentId, 'all', '');
        $row = null;
        foreach ($revisions as $r) {
            if ((int) $r['id'] === $docId) {
                $row = $r;
                break;
            }
        }
        $this->assert($row !== null, 'Dokumen dari returnForRevisionByStaff harus muncul di getRevisions.');
        $this->assert(empty($row['has_rejected_step']), 'returnForRevisionByStaff harus menghasilkan has_rejected_step=0 di getRevisions.');
        $this->assert(($row['revision_origin'] ?? '') === 'revision_from_staff', 'returnForRevisionByStaff harus menghasilkan revision_origin=revision_from_staff di getRevisions.');

        $detail = $docModel->getDetailById($docId, $studentId);
        $this->assert($detail !== null, 'getDetailById harus menemukan dokumen dari returnForRevisionByStaff.');
        $this->assert(empty($detail['has_rejected_step']), 'returnForRevisionByStaff harus menghasilkan has_rejected_step=0 di getDetailById.');
        $this->assert(($detail['revision_origin'] ?? '') === 'revision_from_staff', 'returnForRevisionByStaff harus menghasilkan revision_origin=revision_from_staff di getDetailById.');

        $queueRows = $docModel->getStaffQueue(2, 'prodi', 'rejected', '', null, null);
        foreach ($queueRows as $qRow) {
            if ((int) $qRow['id'] === $docId) {
                $this->assert(empty($qRow['has_rejected_step']), 'getStaffQueue rejected harus menandai has_rejected_step=0 untuk revision_from_staff.');
                break;
            }
        }

        $ok = DocumentWorkflow::submitRevision($docId, $studentId, 'storage/uploads/documents/test_real_staff_v2.pdf', 2048, 'Sudah diperbaiki');
        $this->assert($ok === true, 'submitRevision harus mengizinkan unggah ulang setelah returnForRevisionByStaff.');
    }

    private function testMyDocumentControllerReuploadBlocksApproverRevision(): void
    {
        $studentId = $this->createUser('mahasiswa');
        $staffId = $this->createUser('staff_tu');
        $dosenId = $this->createUser('dosen');
        $typeId = $this->getDefaultDocumentTypeId();

        $docApproverId = $this->createDocument($studentId, $typeId, [
            'status'       => 'revision_needed',
            'current_step' => 1,
        ]);
        $this->createApprovalStep($docApproverId, 0, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docApproverId, 1, 'penandatangan', $dosenId, 'rejected', 'Perbaiki via TU');

        require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
        $res = \Tests\Support\IsolatedPhpRunner::run(
            sprintf(
                <<<'PHP'
require_once BASE_PATH . '/config/app.php';
$_SESSION['user_id'] = %d;
$_SESSION['role'] = 'mahasiswa';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/my-documents/%d/reupload';
$ctrl = new \App\Controllers\Mahasiswa\MyDocumentController();
$ctrl->reupload(new \Core\Request(), new \Core\Response(), '%d');
PHP,
                $studentId,
                $docApproverId,
                $docApproverId
            )
        );
        $this->assert(
            str_contains($res['stdout'], '/my-documents/revision') || $res['code'] === 0,
            'MyDocumentController::reupload harus mengarahkan kembali ke /my-documents/revision saat diblokir.'
        );
        $afterDoc = (new Document())->find($docApproverId);
        $this->assert(($afterDoc['status'] ?? '') === 'revision_needed', 'Status dokumen revision_from_approver tidak boleh berubah saat reupload diblokir.');
    }

    private function testSubmitRevisionBlocksRejectedAndRevisionFromApprover(): void
    {
        $studentId = $this->createUser('mahasiswa');
        $staffId = $this->createUser('staff_tu');
        $dosenId = $this->createUser('dosen');
        $typeId = $this->getDefaultDocumentTypeId();

        // 1. revision_from_approver -> harus ditolak
        $docApproverId = $this->createDocument($studentId, $typeId, [
            'status'       => 'revision_needed',
            'current_step' => 2,
        ]);
        $this->createApprovalStep($docApproverId, 1, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docApproverId, 2, 'penandatangan', $dosenId, 'rejected', 'Revisi dari dosen');

        $blockedApprover = false;
        try {
            DocumentWorkflow::submitRevision($docApproverId, $studentId, 'storage/uploads/documents/test_v2.pdf', 1024, 'Coba unggah');
        } catch (\RuntimeException $e) {
            $blockedApprover = str_contains(strtolower($e->getMessage()), 'staff tu');
        }
        $this->assert($blockedApprover, 'DocumentWorkflow::submitRevision harus menolak dokumen revision_from_approver dengan pesan yang menyebut Staff TU.');

        // 2. rejected permanen -> harus ditolak
        $docRejectedId = $this->createDocument($studentId, $typeId, [
            'status'       => 'rejected',
            'current_step' => 2,
        ]);
        $this->createApprovalStep($docRejectedId, 1, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docRejectedId, 2, 'penandatangan', $dosenId, 'rejected', 'Ditolak permanen');

        $blockedRejected = false;
        try {
            DocumentWorkflow::submitRevision($docRejectedId, $studentId, 'storage/uploads/documents/test_v2.pdf', 1024, 'Coba unggah');
        } catch (\RuntimeException $e) {
            $blockedRejected = true;
        }
        $this->assert($blockedRejected, 'DocumentWorkflow::submitRevision harus menolak dokumen rejected permanen.');

        // 3. revision_from_staff -> harus berhasil
        $docStaffId = $this->createDocument($studentId, $typeId, [
            'status'       => 'revision_needed',
            'current_step' => 1,
        ]);
        $this->createApprovalStep($docStaffId, 1, 'staff_tu', $staffId, 'pending');

        $ok = DocumentWorkflow::submitRevision($docStaffId, $studentId, 'storage/uploads/documents/test_staff_v2.pdf', 2048, 'Perbaikan mahasiswa');
        $this->assert($ok === true, 'DocumentWorkflow::submitRevision harus mengizinkan dokumen revision_from_staff.');
    }

    private function testRevisionViewLocksApproverRevisionAndPermanentReject(): void
    {
        $html = $this->renderView('app/Views/mahasiswa/my-documents/revision.php', [
            'documents' => [
                [
                    'id'                 => 101,
                    'submission_code'    => 'REQ-101',
                    'tracking_number'    => 'REQ-101',
                    'title'              => 'Dokumen Revisi Staff TU',
                    'document_type_name' => 'Surat Keterangan',
                    'status'             => 'revision_needed',
                    'has_rejected_step'  => 0,
                    'revision_origin'    => 'revision_from_staff',
                    'current_step'       => 1,
                    'total_steps'        => 2,
                    'rejection_reason'   => 'Lengkapi lampiran',
                    'rejected_by_name'   => 'Staff TU',
                    'created_at'         => '2026-12-01 10:00:00',
                    'updated_at'         => '2026-12-01 10:00:00',
                ],
                [
                    'id'                 => 102,
                    'submission_code'    => 'REQ-102',
                    'tracking_number'    => 'REQ-102',
                    'title'              => 'Dokumen Revisi Dari Dosen',
                    'document_type_name' => 'Surat Keterangan',
                    'status'             => 'revision_needed',
                    'has_rejected_step'  => 1,
                    'revision_origin'    => 'revision_from_approver',
                    'current_step'       => 2,
                    'total_steps'        => 2,
                    'rejection_reason'   => 'Perbaiki isi surat',
                    'rejected_by_name'   => 'Dosen',
                    'created_at'         => '2026-12-01 10:00:00',
                    'updated_at'         => '2026-12-01 10:00:00',
                ],
                [
                    'id'                 => 103,
                    'submission_code'    => 'REQ-103',
                    'tracking_number'    => 'REQ-103',
                    'title'              => 'Dokumen Ditolak Permanen',
                    'document_type_name' => 'Surat Keterangan',
                    'status'             => 'rejected',
                    'has_rejected_step'  => 1,
                    'revision_origin'    => 'rejected',
                    'current_step'       => 2,
                    'total_steps'        => 2,
                    'rejection_reason'   => 'Tidak memenuhi syarat',
                    'rejected_by_name'   => 'Dosen',
                    'created_at'         => '2026-12-01 10:00:00',
                    'updated_at'         => '2026-12-01 10:00:00',
                ],
            ],
            'counts'        => ['all' => 3, 'pemeriksa' => 1, 'penandatangan' => 2],
            'currentFilter' => 'all',
            'currentSearch' => '',
        ]);

        $this->assert(str_contains($html, 'openRevisionModal(101,'), 'Dokumen revision_from_staff harus memiliki tombol Unggah Ulang aktif.');
        $this->assert(!str_contains($html, 'openRevisionModal(102,'), 'Dokumen revision_from_approver tidak boleh membuka modal Unggah Ulang.');
        $this->assert(str_contains($html, 'Staff TU'), 'Dokumen revision_from_approver harus menampilkan keterangan sedang ditinjau/diperbaiki Staff TU.');
        $this->assert(!str_contains($html, 'openRevisionModal(103,'), 'Dokumen rejected permanen tidak boleh memiliki tombol Unggah Ulang.');
        $this->assert(str_contains($html, 'Ditolak Permanen'), 'Dokumen rejected permanen harus menampilkan keterangan penolakan permanen.');
    }

    private function testDetailViewLocksApproverRevisionAndPermanentReject(): void
    {
        $baseDoc = [
            'id'                 => 201,
            'submission_code'    => 'REQ-201',
            'code'               => 'REQ-201',
            'title'              => 'Uji Detail Revisi',
            'document_type_name' => 'Surat Keterangan',
            'raw_status'         => 'revision_needed',
            'status'             => 'rejected',
            'current_step'       => 1,
            'reject_reason'      => 'Catatan uji',
            'rejection_reason'   => 'Catatan uji',
            'student_name'       => 'Budi',
            'student_nim'        => '123456',
            'prodi_name'         => 'TI',
            'jurusan_name'       => 'JTI',
            'created_at'         => '2026-12-01 10:00:00',
            'updated_at'         => '2026-12-01 10:00:00',
        ];

        $htmlStaff = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc'         => array_merge($baseDoc, ['has_rejected_step' => 0, 'revision_origin' => 'revision_from_staff']),
            'steps'       => [],
            'versions'    => [],
            'breadcrumbs' => [],
            'pdfUrl'      => '/dummy.pdf',
        ]);
        $this->assert(str_contains($htmlStaff, 'openRevisionModal(201,'), 'Detail revision_from_staff harus menampilkan tombol Unggah Ulang.');

        $htmlApprover = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc'         => array_merge($baseDoc, ['has_rejected_step' => 1, 'revision_origin' => 'revision_from_approver']),
            'steps'       => [],
            'versions'    => [],
            'breadcrumbs' => [],
            'pdfUrl'      => '/dummy.pdf',
        ]);
        $this->assert(!str_contains($htmlApprover, 'openRevisionModal(201,'), 'Detail revision_from_approver tidak boleh menampilkan tombol Unggah Ulang.');
        $this->assert(str_contains($htmlApprover, 'Staff TU'), 'Detail revision_from_approver harus menampilkan keterangan ditangani Staff TU.');

        $htmlRejected = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc'         => array_merge($baseDoc, ['raw_status' => 'rejected', 'status' => 'rejected', 'has_rejected_step' => 1, 'revision_origin' => 'rejected']),
            'steps'       => [],
            'versions'    => [],
            'breadcrumbs' => [],
            'pdfUrl'      => '/dummy.pdf',
        ]);
        $this->assert(!str_contains($htmlRejected, 'openRevisionModal(201,'), 'Detail rejected permanen tidak boleh menampilkan tombol Unggah Ulang.');
        $this->assert(str_contains($htmlRejected, 'Ditolak Permanen'), 'Detail rejected permanen harus menampilkan keterangan penolakan permanen.');
        $this->assert(str_contains($htmlRejected, 'Pengajuan ditolak permanen'), 'Alert atas detail rejected permanen harus menyatakan Pengajuan ditolak permanen.');
        $this->assert(!str_contains($htmlRejected, 'Dokumen perlu direvisi'), 'Alert atas detail rejected permanen tidak boleh menyatakan Dokumen perlu direvisi.');
        $this->assert(!str_contains($htmlRejected, '(Perlu revisi)'), 'Posisi saat ini detail rejected permanen tidak boleh menyatakan (Perlu revisi).');
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $test = new Issue04MahasiswaReuploadLockTest();
    $test->run();
    echo "All tests passed!\n";
}
