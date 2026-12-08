<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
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
            VALUES (:code, :title, :route_type, :type_id, :uid, 'mahasiswa', :created_by, :status, :step, :reason, 'storage/uploads/documents/dummy.pdf', NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'title'      => $attrs['title'] ?? 'Uji Issue 04 ADR-0020',
            'route_type' => $attrs['route_type'] ?? 'pejabat',
            'type_id'    => $typeId,
            'uid'        => $studentId,
            'created_by' => $studentId,
            'status'     => $attrs['status'] ?? 'rejected',
            'step'       => $attrs['current_step'] ?? 1,
            'reason'     => $attrs['rejection_reason'] ?? 'Ditolak permanen',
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
        $this->testRejectedFilterSeparatesStaffTuPemeriksaVsStep1DosenPejabat();
        $this->testMahasiswaDashboardRendersRejectedAndWithdrawnBadgesAccurately();
        $this->testMahasiswaRejectedListAndDetailViewsOmitReuploadAndShowAjukanBaru();
        $this->testDatabaseCheckConstraintRejectsRevisionNeeded();
    }

    private function testRejectedFilterSeparatesStaffTuPemeriksaVsStep1DosenPejabat(): void
    {
        $docModel = new Document();
        $studentId = $this->createUser('mahasiswa');
        $staffId = $this->createUser('staff_tu');
        $dosenId = $this->createUser('dosen');
        $typeId = $this->getDefaultDocumentTypeId();

        $beforeCounts = $docModel->getRevisionCounts($studentId);

        // 1. Ditolak oleh Staff TU (Pemeriksa)
        $docStaffRej = $this->createDocument($studentId, $typeId, [
            'title'            => 'Ditolak Pemeriksa TU',
            'status'           => 'rejected',
            'current_step'     => 1,
            'rejection_reason' => 'Format tidak sesuai',
        ]);
        $this->createApprovalStep($docStaffRej, 0, 'staff_tu', $staffId, 'rejected', 'Format tidak sesuai');
        $this->createApprovalStep($docStaffRej, 1, 'penandatangan', $dosenId, 'pending');

        // 2. Ditolak oleh Dosen Tahap 1 (current_step = 1, tetapi role_type != staff_tu -> harus masuk Oleh Pejabat!)
        $docStep1DosenRej = $this->createDocument($studentId, $typeId, [
            'title'            => 'Ditolak Dosen Tahap 1',
            'status'           => 'rejected',
            'current_step'     => 1,
            'rejection_reason' => 'Substansi ditolak Kaprodi',
        ]);
        $this->createApprovalStep($docStep1DosenRej, 0, 'staff_tu', $staffId, 'approved');
        $this->createApprovalStep($docStep1DosenRej, 1, 'verifikator', $dosenId, 'rejected', 'Substansi ditolak Kaprodi');

        // 3. Ditolak pada jalur langsung_dosen (harus masuk Oleh Pejabat)
        $docDirectRej = $this->createDocument($studentId, $typeId, [
            'title'            => 'Ditolak Langsung Dosen',
            'route_type'       => 'langsung_dosen',
            'status'           => 'rejected',
            'current_step'     => 1,
            'rejection_reason' => 'Ditolak langsung oleh dosen tujuan',
        ]);
        $this->createApprovalStep($docDirectRej, 1, 'penandatangan', $dosenId, 'rejected', 'Ditolak langsung oleh dosen tujuan');

        $afterCounts = $docModel->getRevisionCounts($studentId);
        $this->assert(
            ($afterCounts['pemeriksa'] - $beforeCounts['pemeriksa']) === 1,
            'Penolakan oleh Staff TU harus menambah hitungan Oleh Pemeriksa sebanyak 1.'
        );
        $this->assert(
            ($afterCounts['pejabat'] - $beforeCounts['pejabat']) === 2,
            'Penolakan oleh Dosen Tahap 1 dan Pengajuan Langsung ke Dosen harus masuk hitungan Oleh Pejabat (+2).'
        );

        $pemeriksaIds = array_map('intval', array_column($docModel->getRevisions($studentId, 'pemeriksa', ''), 'id'));
        $pejabatIds = array_map('intval', array_column($docModel->getRevisions($studentId, 'pejabat', ''), 'id'));

        $this->assert(in_array($docStaffRej, $pemeriksaIds, true), 'Dokumen ditolak Staff TU harus muncul di filter pemeriksa.');
        $this->assert(!in_array($docStep1DosenRej, $pemeriksaIds, true), 'Dokumen ditolak Dosen Tahap 1 tidak boleh masuk filter pemeriksa.');
        $this->assert(in_array($docStep1DosenRej, $pejabatIds, true), 'Dokumen ditolak Dosen Tahap 1 harus masuk filter pejabat.');
        $this->assert(in_array($docDirectRej, $pejabatIds, true), 'Dokumen ditolak langsung_dosen harus masuk filter pejabat.');
    }

    private function testMahasiswaDashboardRendersRejectedAndWithdrawnBadgesAccurately(): void
    {
        $html = $this->renderView('app/Views/mahasiswa/dashboard/index.php', [
            'user'            => ['name' => 'Mahasiswa Uji'],
            'recentDocuments' => [
                [
                    'id'                   => 901,
                    'title'                => 'Surat Ditolak Permanen',
                    'submission_code'      => 'PGJ-TEST-901',
                    'created_at'           => '2026-12-01 10:00:00',
                    'target_signer_name'   => 'Kajur',
                    'status'               => 'rejected',
                    'current_step_display' => 2,
                    'total_steps'          => 3,
                ],
                [
                    'id'                   => 902,
                    'title'                => 'Surat Ditarik',
                    'submission_code'      => 'PGJ-TEST-902',
                    'created_at'           => '2026-12-01 11:00:00',
                    'target_signer_name'   => 'Kaprodi',
                    'status'               => 'withdrawn',
                    'current_step_display' => 1,
                    'total_steps'          => 2,
                ],
            ],
        ]);

        $this->assert(str_contains($html, '>Ditolak<') || preg_match('/>\s*Ditolak\s*</', $html) === 1, 'Beranda Mahasiswa harus menampilkan badge Ditolak untuk status rejected.');
        $this->assert(str_contains($html, '>Ditarik<') || preg_match('/>\s*Ditarik\s*</', $html) === 1, 'Beranda Mahasiswa harus menampilkan badge Ditarik untuk status withdrawn.');
        $this->assert(!str_contains($html, 'Diperiksa TU'), 'Dokumen rejected/withdrawn di Beranda Mahasiswa tidak boleh jatuh ke label Diperiksa TU.');
    }

    private function testMahasiswaRejectedListAndDetailViewsOmitReuploadAndShowAjukanBaru(): void
    {
        $listHtml = $this->renderView('app/Views/mahasiswa/my-documents/revision.php', [
            'documents' => [
                [
                    'id'                 => 103,
                    'submission_code'    => 'REQ-103',
                    'tracking_number'    => 'REQ-103',
                    'title'              => 'Dokumen Ditolak Permanen',
                    'document_type_name' => 'Surat Keterangan',
                    'status'             => 'rejected',
                    'current_step'       => 2,
                    'total_steps'        => 2,
                    'rejection_reason'   => 'Tidak memenuhi syarat',
                    'rejected_by_name'   => 'Dosen',
                    'created_at'         => '2026-12-01 10:00:00',
                    'updated_at'         => '2026-12-01 10:00:00',
                ],
            ],
            'counts'        => ['all' => 1, 'pemeriksa' => 0, 'pejabat' => 1],
            'currentFilter' => 'all',
            'currentSearch' => '',
        ]);

        $this->assert(str_contains($listHtml, 'Ditolak Permanen'), 'Daftar Ditolak Mahasiswa harus menampilkan badge Ditolak Permanen.');
        $this->assert(!str_contains($listHtml, 'openRevisionModal'), 'Daftar Ditolak Mahasiswa tidak boleh lagi memiliki fungsi openRevisionModal.');
        $this->assert(!str_contains($listHtml, 'Unggah Ulang'), 'Daftar Ditolak Mahasiswa tidak boleh lagi memiliki tombol Unggah Ulang.');

        $detailHtml = $this->renderView('app/Views/mahasiswa/my-documents/detail.php', [
            'doc' => [
                'id'                 => 103,
                'code'               => 'REQ-103',
                'title'              => 'Dokumen Ditolak Permanen',
                'status'             => 'rejected',
                'raw_status'         => 'rejected',
                'document_type_name' => 'Surat Keterangan',
                'prodi_name'         => 'Teknik Informatika',
                'reject_reason'      => 'Tidak memenuhi syarat',
                'created_at'         => '2026-12-01 10:00:00',
                'updated_at'         => '2026-12-01 10:00:00',
            ],
            'steps'             => [],
            'versions'          => [],
            'activeVersion'     => null,
            'isPartiallySigned' => false,
            'adminVersion'      => null,
            'studentVersion'    => null,
            'hasAdminRevision'  => false,
            'pdfUrl'            => '/my-documents/103/download?inline=1',
        ]);

        $this->assert(str_contains($detailHtml, 'Ditolak Permanen'), 'Halaman detail Mahasiswa harus menampilkan banner Ditolak Permanen.');
        $this->assert(str_contains($detailHtml, 'Ajukan Baru'), 'Halaman detail Mahasiswa harus menyediakan tombol Ajukan Baru.');
        $this->assert(!str_contains($detailHtml, 'openRevisionModal'), 'Halaman detail Mahasiswa tidak boleh lagi memiliki openRevisionModal.');
        $this->assert(!str_contains($detailHtml, 'Unggah Ulang'), 'Halaman detail Mahasiswa tidak boleh lagi memiliki tombol Unggah Ulang.');
    }

    private function testDatabaseCheckConstraintRejectsRevisionNeeded(): void
    {
        $studentId = $this->createUser('mahasiswa');
        $typeId = $this->getDefaultDocumentTypeId();

        $blockedByCheck = false;
        try {
            $stmt = $this->db->prepare("
                INSERT INTO documents (submission_code, title, route_type, document_type_id, applicant_user_id, applicant_type, created_by, status, current_step, created_at, updated_at)
                VALUES (:code, 'Harus Gagal Check', 'pejabat', :type_id, :uid, 'mahasiswa', :uid2, 'revision_needed', 1, NOW(), NOW())
            ");
            $stmt->execute([
                'code'    => 'TEST-CHK-' . bin2hex(random_bytes(4)),
                'type_id' => $typeId,
                'uid'     => $studentId,
                'uid2'    => $studentId,
            ]);
        } catch (\PDOException $e) {
            $blockedByCheck = ($e->getCode() === '23514');
        }

        $this->assert($blockedByCheck, 'PostgreSQL CHECK constraint documents_status_check wajib menolak status revision_needed (SQLSTATE 23514).');
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $test = new Issue04MahasiswaReuploadLockTest();
    $test->run();
    echo "OK: Issue04MahasiswaReuploadLockTest passed.\n";
}
