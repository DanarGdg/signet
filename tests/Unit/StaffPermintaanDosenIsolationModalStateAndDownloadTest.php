<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\PermintaanDosenController;
use App\Controllers\Staff\SubmissionController;
use App\Helpers\FileUpload;
use App\Helpers\Session;
use App\Models\Document;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian Tiket 05:
 * Isolasi Jurusan, Modal Aktif, State Machine, Unduh Aman, Sinkronisasi Proaktif ADR-0007,
 * Akses Rekan Satu Unit pada Pengajuan Resmi Terkait, dan Penyembunyian menunggu_info.
 */
class StaffPermintaanDosenIsolationModalStateAndDownloadTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var string[] */
    private array $createdFiles = [];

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
            'testPermintaanDosenModelAndControllerIsolateByParentJurusan',
            'testSubmissionFromRequestEnforcesJurusanActiveStatusApplicantMatchAndPreservesQuery',
            'testTicketStateMachineBlocksSendAndRejectOnFinalStatuses',
            'testDocumentWorkflowProactivelyMarksLinkedTicketSelesaiOnSign',
            'testDirectSendUploadValidationRejectsSpoofedMimeOversizeAndUnsafePermissions',
            'testAuthenticatedUnitScopedDownloadsForAttachmentsAndSentFiles',
            'testSameUnitColleagueCanOpenLinkedOfficialSubmissionWhileOtherJurusanIsDenied',
            'testDetailViewModalsActivateClassRemoveFakeReadyFileUseAuthDownloadsAndFixOfficialCompletion',
            'testIndexViewHidesMenungguInfoSummaryCardAndTab',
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
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function cleanup(): void {
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            if (!empty($this->createdRequestIds)) {
                $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $stmtCodes = $this->db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
                $stmtCodes->execute($this->createdRequestIds);
                foreach ($stmtCodes->fetchAll(PDO::FETCH_COLUMN) as $code) {
                    if (is_string($code) && $code !== '') {
                        $this->db->prepare("DELETE FROM notifications WHERE message LIKE ?")->execute(["%{$code}%"]);
                        $this->db->prepare("DELETE FROM audit_logs WHERE description LIKE ?")->execute(["%{$code}%"]);
                    }
                }
                $this->db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                $marks = implode(',', array_fill(0, count($this->createdDocIds), '?'));
                $stmtPaths = $this->db->prepare("SELECT file_path FROM document_versions WHERE document_id IN ({$marks})");
                $stmtPaths->execute($this->createdDocIds);
                foreach ($stmtPaths->fetchAll(PDO::FETCH_COLUMN) as $relPath) {
                    if (is_string($relPath) && str_contains($relPath, 'storage/uploads/documents/')) {
                        $this->trackStoredRelativeFile($relPath);
                    }
                }
                $this->db->prepare("DELETE FROM notifications WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM audit_logs WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM signatures WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM letter_numbers WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM document_versions WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id IN ({$marks})")->execute($this->createdDocIds);
                $this->db->prepare("DELETE FROM documents WHERE id IN ({$marks})")->execute($this->createdDocIds);
                $this->createdDocIds = [];
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', '', false)");
        }

        foreach ($this->createdFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
            $dir = dirname($file);
            if (is_dir($dir) && str_contains(str_replace('\\', '/', $dir), 'storage/uploads/documents/')) {
                @rmdir($dir);
            }
        }
        $this->createdFiles = [];
    }

    private function trackStoredRelativeFile(string $relPath): void {
        $clean = ltrim(str_replace('\\', '/', $relPath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return;
        }
        $this->createdFiles[] = BASE_PATH . '/' . $clean;
        $this->createdFiles[] = BASE_PATH . '/public/' . $clean;
    }

    /**
     * Memilih dua jurusan berbeda dengan Staff TU dan Dosen aktif.
     *
     * @return array{
     *   jtik_staff_prodi:int, jtik_staff_jurusan:int, jtik_lecturer_uid:int, jtik_other_lecturer_uid:int,
     *   other_staff_uid:int, other_lecturer_uid:int, doc_type_id:int
     * }
     */
    private function resolveFixtures(): array {
        $subModel = new StaffSubmission();
        // Staff Prodi TI (user 2) & Staff Jurusan JTIK (user 911)
        $prodiCtx = $subModel->staffContext(2);
        $jurusanCtx = $subModel->staffContext(911);
        $this->assertTrue($prodiCtx !== null && $jurusanCtx !== null, 'Fixture Staff TU JTIK (2 & 911) harus tersedia.');

        // Cari Staff TU dari jurusan lain (mis. JTM 1101)
        $otherStaffRow = $this->db->query("
            SELECT st.user_id, au.id AS unit_id, COALESCE(au.parent_id, au.id) AS jurusan_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
              AND COALESCE(au.parent_id, au.id) <> " . (int) $prodiCtx['jurusan_id'] . "
            ORDER BY st.user_id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($otherStaffRow !== false, 'Harus tersedia Staff TU aktif dari jurusan lain.');
        $otherJurusanId = (int) $otherStaffRow['jurusan_id'];

        $otherLectRow = $this->db->query("
            SELECT l.user_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.is_active = 1
              AND (au.id = {$otherJurusanId} OR au.parent_id = {$otherJurusanId})
            ORDER BY l.user_id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($otherLectRow !== false, 'Harus tersedia Dosen aktif dari jurusan lain.');

        $jtikLectRows = $this->db->query("
            SELECT l.user_id
            FROM lecturers l
            JOIN users u ON u.id = l.user_id
            JOIN academic_units au ON au.id = l.academic_unit_id
            WHERE u.is_active = 1
              AND (au.id = " . (int) $prodiCtx['jurusan_id'] . " OR au.parent_id = " . (int) $prodiCtx['jurusan_id'] . ")
            ORDER BY l.user_id ASC
            LIMIT 2
        ")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertTrue(count($jtikLectRows) >= 2, 'Harus tersedia minimal 2 Dosen aktif JTIK.');

        $docTypes = $subModel->documentTypes($prodiCtx['doc_type_unit_ids']);
        $this->assertTrue(!empty($docTypes), 'Harus tersedia jenis dokumen aktif untuk JTIK.');

        return [
            'jtik_staff_prodi'        => 2,
            'jtik_staff_jurusan'      => 911,
            'jtik_lecturer_uid'       => (int) $jtikLectRows[0],
            'jtik_other_lecturer_uid' => (int) $jtikLectRows[1],
            'other_staff_uid'         => (int) $otherStaffRow['user_id'],
            'other_lecturer_uid'      => (int) $otherLectRow['user_id'],
            'doc_type_id'             => (int) $docTypes[0]['id'],
        ];
    }

    private function insertTempTicket(array $attrs): int {
        $code = $attrs['request_code'] ?? ('PMT-T05-' . strtoupper(bin2hex(random_bytes(4))));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                needed_by, directed_to, signer_role, status,
                is_sent_without_official, related_document_id, sent_file_path, sent_file_name, sent_file_size,
                created_at, updated_at
            ) VALUES (
                :code, :title, :dt_id, 'Kegiatan',
                :requester_id, :assigned_staff_id, 'Instansi Uji', 'Keperluan Uji Tiket 05',
                (CURRENT_DATE + INTERVAL '5 days')::DATE, 'Admin Prodi', 'Kajur', :status,
                :is_sent_without_official, :related_document_id, :sent_file_path, :sent_file_name, :sent_file_size,
                NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'                     => $code,
            'title'                    => $attrs['title'] ?? 'Uji Tiket 05 ' . $code,
            'dt_id'                    => $attrs['document_type_id'] ?? 1,
            'requester_id'             => $attrs['requester_id'],
            'assigned_staff_id'        => $attrs['assigned_staff_id'] ?? null,
            'status'                   => $attrs['status'] ?? 'baru',
            'is_sent_without_official' => $attrs['is_sent_without_official'] ?? 0,
            'related_document_id'      => $attrs['related_document_id'] ?? null,
            'sent_file_path'           => $attrs['sent_file_path'] ?? null,
            'sent_file_name'           => $attrs['sent_file_name'] ?? null,
            'sent_file_size'           => $attrs['sent_file_size'] ?? null,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    private function insertTempAttachment(int $ticketId, string $fileName, string $filePath): int {
        $stmt = $this->db->prepare("
            INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size, file_type, uploaded_at)
            VALUES (:req_id, :fname, :fpath, 12000, 'pdf', NOW())
            RETURNING id
        ");
        $stmt->execute([
            'req_id' => $ticketId,
            'fname'  => $fileName,
            'fpath'  => $filePath,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function testPermintaanDosenModelAndControllerIsolateByParentJurusan(): void {
        $fx = $this->resolveFixtures();
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext($fx['jtik_staff_prodi']);
        $otherCtx = $subModel->staffContext($fx['other_staff_uid']);
        $this->assertTrue($jtikCtx !== null && $otherCtx !== null, 'Konteks Staff TU harus tersedia.');

        $jtikTitle = 'TIKET_JTIK_' . bin2hex(random_bytes(3));
        $otherTitle = 'TIKET_LAIN_' . bin2hex(random_bytes(3));

        $jtikTicketId = $this->insertTempTicket([
            'title'            => $jtikTitle,
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'status'           => 'baru',
        ]);
        $otherTicketId = $this->insertTempTicket([
            'title'            => $otherTitle,
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['other_lecturer_uid'],
            'status'           => 'baru',
        ]);

        $model = new PermintaanDosen();

        // 1. Model getList & getDetail & getCounts terisolasi per jurusan induk
        $jtikList = $model->getList('semua_aktif', $jtikTitle, 'semua', $jtikCtx['jurusan_unit_ids']);
        $this->assertTrue(count($jtikList) === 1 && (int) $jtikList[0]['id'] === $jtikTicketId, 'Staff TU JTIK harus melihat tiket dosen JTIK.');

        $jtikLeakList = $model->getList('semua_aktif', $otherTitle, 'semua', $jtikCtx['jurusan_unit_ids']);
        $this->assertTrue($jtikLeakList === [], 'Staff TU JTIK tidak boleh melihat tiket dosen jurusan lain di daftar.');

        $otherDetailByJtik = $model->getDetail($otherTicketId, $jtikCtx['jurusan_unit_ids']);
        $this->assertTrue($otherDetailByJtik === null, 'PermintaanDosen::getDetail() harus mengembalikan null untuk tiket jurusan lain.');

        $emptyScopeList = $model->getList('semua_aktif', null, 'semua', []);
        $this->assertTrue($emptyScopeList === [], 'Cakupan jurusan kosong harus fail-closed dan mengembalikan daftar kosong.');
        $emptyCounts = $model->getCounts([]);
        $this->assertTrue($emptyCounts['baru'] === 0 && $emptyCounts['semua_aktif'] === 0, 'getCounts([]) harus fail-closed bernilai nol.');

        $jtikCounts = $model->getCounts($jtikCtx['jurusan_unit_ids']);
        $otherCounts = $model->getCounts($otherCtx['jurusan_unit_ids']);
        $allCounts = $model->getCounts();
        $this->assertTrue($jtikCounts['baru'] < $allCounts['baru'], 'getCounts() terfilter jurusan JTIK harus lebih kecil daripada total lintas jurusan.');
        $this->assertTrue($otherCounts['baru'] >= 1, 'getCounts() jurusan lain harus menghitung tiket jurusan tersebut.');

        // 2. Model rejectRequest & sendDirectly memblokir modifikasi lintas jurusan
        $rejectedCross = $model->rejectRequest($otherTicketId, 'Coba tolak lintas jurusan', $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']);
        $this->assertTrue($rejectedCross === false, 'rejectRequest() harus menolak modifikasi tiket dosen jurusan lain.');

        $sentCross = $model->sendDirectly($otherTicketId, [
            'file_name' => 'test.pdf',
            'file_path' => 'uploads/permintaan_dosen/selesai/Surat_Dinas_Final.pdf',
            'file_size' => 1000,
        ], $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']);
        $this->assertTrue($sentCross === false, 'sendDirectly() harus menolak pengiriman pada tiket dosen jurusan lain.');

        // 3. Controller index & detail & reject terisolasi per jurusan
        $otherStaffId = $fx['other_staff_uid'];
        $jtikStaffId = $fx['jtik_staff_prodi'];
        $resIndex = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['tab' => 'semua_aktif'];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        $this->assertTrue(str_contains($resIndex['stdout'], $jtikTitle), 'Controller index JTIK harus memuat tiket JTIK.');
        $this->assertTrue(!str_contains($resIndex['stdout'], $otherTitle), 'Controller index JTIK tidak boleh membocorkan tiket jurusan lain.');

        $resDetailForeign = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$otherTicketId}');
echo ob_get_clean();
PHP);
        $this->assertTrue(!str_contains($resDetailForeign['stdout'], $otherTitle), 'Controller detail JTIK tidak boleh menampilkan tiket jurusan lain.');
    }

    public function testSubmissionFromRequestEnforcesJurusanActiveStatusApplicantMatchAndPreservesQuery(): void {
        $fx = $this->resolveFixtures();
        $jtikStaffId = $fx['jtik_staff_prodi'];

        $foreignTicketId = $this->insertTempTicket([
            'title'            => 'FOREIGN_REQ_' . bin2hex(random_bytes(3)),
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['other_lecturer_uid'],
            'status'           => 'baru',
        ]);
        $finalizedTicketId = $this->insertTempTicket([
            'title'            => 'FINAL_REQ_' . bin2hex(random_bytes(3)),
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'status'           => 'selesai',
            'is_sent_without_official' => 1,
        ]);
        $activeTicketId = $this->insertTempTicket([
            'title'            => 'ACTIVE_REQ_' . bin2hex(random_bytes(3)),
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'status'           => 'baru',
        ]);
        $this->insertTempAttachment($activeTicketId, 'tor_kegiatan.pdf', 'uploads/permintaan_dosen/tor_kegiatan.pdf');

        // 1. create(?from_request=<foreign>) tidak boleh prefill data tiket jurusan lain
        $resCreateForeign = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['from_request' => '{$foreignTicketId}'];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        $this->assertTrue(!str_contains($resCreateForeign['stdout'], 'FOREIGN_REQ_'), 'SubmissionController::create tidak boleh prefill tiket dari jurusan lain.');
        $this->assertTrue(!str_contains($resCreateForeign['stdout'], 'name="from_request_id" value="' . $foreignTicketId . '"'), 'from_request_id untuk tiket lintas jurusan tidak boleh dirender.');

        // 2. create(?from_request=<selesai>) tidak boleh prefill tiket final
        $resCreateFinal = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['from_request' => '{$finalizedTicketId}'];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        $this->assertTrue(!str_contains($resCreateFinal['stdout'], 'FINAL_REQ_'), 'SubmissionController::create tidak boleh prefill tiket berstatus final selesai.');
        $this->assertTrue(!str_contains($resCreateFinal['stdout'], 'name="from_request_id" value="' . $finalizedTicketId . '"'), 'from_request_id untuk tiket selesai tidak boleh dirender.');

        // 3. store() saat validasi gagal harus mempertahankan ?from_request=<id> pada redirect
        $resFailRedirect = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'title'           => '',
    'subject_type'    => 'dosen',
    'applicant_id'    => '{$fx['jtik_lecturer_uid']}',
    'document_type_id'=> '{$fx['doc_type_id']}',
    'from_request_id' => '{$activeTicketId}',
];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP);
        $this->assertTrue(
            str_contains($resFailRedirect['stdout'], '/staff/submissions/create?from_request=' . $activeTicketId),
            'backWithErrors() harus mempertahankan ?from_request=' . $activeTicketId . '. Output: ' . $resFailRedirect['stdout']
        );

        // 4. store() menolak jika applicant_id tidak cocok dengan pemohon tiket (atau tiket sudah selesai)
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext($jtikStaffId);
        $positions = $subModel->positionsFor($jtikCtx['jurusan_unit_ids']);
        $signerPosId = (int) $positions[0]['id'];
        $stepsJson = json_encode([['position_id' => $signerPosId, 'action' => 'sign']]);
        $wrongLecturerUid = $fx['jtik_other_lecturer_uid'];
        $docTypeId = $fx['doc_type_id'];

        $resMismatch = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'title'               => 'Dokumen Uji Mismatch Pemohon',
    'subject_type'        => 'dosen',
    'applicant_id'        => '{$wrongLecturerUid}',
    'document_type_id'    => '{$docTypeId}',
    'route_steps'         => '{$stepsJson}',
    'declaration'         => '1',
    'from_request_id'     => '{$activeTicketId}',
    'prefilled_file_path' => 'uploads/permintaan_dosen/tor_kegiatan.pdf',
];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
register_shutdown_function(function () {
    echo 'ERRORS=' . json_encode(\\App\\Helpers\\Session::get('form_errors', [])) . PHP_EOL;
});
(new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP);
        $this->assertTrue(
            str_contains($resMismatch['stdout'], 'applicant_id'),
            'store() harus menolak bila applicant_id tidak cocok dengan pemohon tiket. Output: ' . $resMismatch['stdout']
        );

        // Pastikan tiket aktif tidak berubah status dan tiket final tidak tertimpa
        $ticketAfterMismatch = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = {$activeTicketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($ticketAfterMismatch['status'] === 'baru' && empty($ticketAfterMismatch['related_document_id']), 'Tiket aktif tidak boleh tertaut saat applicant_id tidak cocok.');

        // 5. store() menolak menimpa tiket yang sudah selesai
        $resOverwriteFinal = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'title'               => 'Coba Timpa Tiket Selesai',
    'subject_type'        => 'dosen',
    'applicant_id'        => '{$fx['jtik_lecturer_uid']}',
    'document_type_id'    => '{$docTypeId}',
    'route_steps'         => '{$stepsJson}',
    'declaration'         => '1',
    'from_request_id'     => '{$finalizedTicketId}',
    'prefilled_file_path' => 'uploads/permintaan_dosen/tor_kegiatan.pdf',
];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
register_shutdown_function(function () {
    echo 'ERRORS=' . json_encode(\\App\\Helpers\\Session::get('form_errors', [])) . PHP_EOL;
});
(new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP);
        $finalAfter = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = {$finalizedTicketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $finalAfter['status'] === 'selesai' && empty($finalAfter['related_document_id']),
            'store() tidak boleh menimpa status tiket yang sudah selesai.'
        );

        // 6. Tiket yang sudah tertaut ke dokumen resmi aktif (in_verification) tidak boleh ditimpa
        $existingDocId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Dokumen Resmi Aktif Awal',
                'document_type_id'           => $docTypeId,
                'created_by'                 => $jtikStaffId,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $fx['jtik_lecturer_uid'],
                'applicant_academic_unit_id' => (int) $jtikCtx['jurusan_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $jtikStaffId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            10000
        );
        $this->createdDocIds[] = $existingDocId;

        $linkedActiveTicketId = $this->insertTempTicket([
            'title'               => 'LINKED_ACTIVE_REQ_' . bin2hex(random_bytes(3)),
            'document_type_id'    => $docTypeId,
            'requester_id'        => $fx['jtik_lecturer_uid'],
            'status'              => 'diproses',
            'related_document_id' => $existingDocId,
        ]);
        $this->insertTempAttachment($linkedActiveTicketId, 'tor_kegiatan.pdf', 'uploads/permintaan_dosen/tor_kegiatan.pdf');

        $resOverwriteLinked = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'title'               => 'Coba Timpa Tiket Tertaut Aktif',
    'subject_type'        => 'dosen',
    'applicant_id'        => '{$fx['jtik_lecturer_uid']}',
    'document_type_id'    => '{$docTypeId}',
    'route_steps'         => '{$stepsJson}',
    'declaration'         => '1',
    'from_request_id'     => '{$linkedActiveTicketId}',
    'prefilled_file_path' => 'uploads/permintaan_dosen/tor_kegiatan.pdf',
];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
register_shutdown_function(function () {
    echo 'ERRORS=' . json_encode(\\App\\Helpers\\Session::get('form_errors', [])) . PHP_EOL;
});
(new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP);
        $this->assertTrue(str_contains($resOverwriteLinked['stdout'], 'general'), 'store() harus menolak menimpa tiket yang sudah tertaut ke dokumen resmi aktif.');
        $linkedAfter = $this->db->query("SELECT related_document_id FROM permintaan_dosen WHERE id = {$linkedActiveTicketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue((int) ($linkedAfter['related_document_id'] ?? 0) === $existingDocId, 'related_document_id tiket aktif tidak boleh tertimpa.');
    }

    public function testTicketStateMachineBlocksSendAndRejectOnFinalStatuses(): void {
        $fx = $this->resolveFixtures();
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext($fx['jtik_staff_prodi']);
        $this->assertTrue($jtikCtx !== null, 'Konteks Staff TU JTIK harus tersedia.');

        $selesaiId = $this->insertTempTicket([
            'title'                    => 'Tiket Sudah Selesai',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $fx['jtik_lecturer_uid'],
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Asli_Final.pdf',
            'sent_file_path'           => 'uploads/permintaan_dosen/selesai/Surat_Dinas_Final.pdf',
            'sent_file_size'           => 10240,
        ]);

        $dialihkanId = $this->insertTempTicket([
            'title'            => 'Tiket Sudah Dialihkan',
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'status'           => 'dialihkan',
        ]);
        $this->db->prepare("UPDATE permintaan_dosen SET cancel_reason = 'Alasan awal' WHERE id = :id")->execute(['id' => $dialihkanId]);

        $model = new PermintaanDosen();

        // 1. Model menolak sendDirectly & rejectRequest pada tiket selesai & dialihkan
        $this->assertTrue(
            $model->sendDirectly($selesaiId, ['file_name' => 'Timpa.pdf', 'file_path' => 'uploads/x.pdf', 'file_size' => 100], $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']) === false,
            'sendDirectly() harus menolak tiket yang sudah berstatus selesai.'
        );
        $this->assertTrue(
            $model->rejectRequest($selesaiId, 'Coba tolak tiket selesai', $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']) === false,
            'rejectRequest() harus menolak tiket yang sudah berstatus selesai.'
        );
        $this->assertTrue(
            $model->sendDirectly($dialihkanId, ['file_name' => 'Timpa2.pdf', 'file_path' => 'uploads/y.pdf', 'file_size' => 100], $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']) === false,
            'sendDirectly() harus menolak tiket yang sudah berstatus dialihkan.'
        );
        $this->assertTrue(
            $model->rejectRequest($dialihkanId, 'Alasan baru', $fx['jtik_staff_prodi'], $jtikCtx['jurusan_unit_ids']) === false,
            'rejectRequest() harus menolak tiket yang sudah berstatus dialihkan.'
        );

        // Pastikan kolom DB tetap utuh
        $selesaiRow = $this->db->query("SELECT status, sent_file_name, cancel_reason FROM permintaan_dosen WHERE id = {$selesaiId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($selesaiRow['status'] === 'selesai' && $selesaiRow['sent_file_name'] === 'Asli_Final.pdf' && empty($selesaiRow['cancel_reason']), 'Data tiket selesai tidak boleh tertimpa.');

        $dialihkanRow = $this->db->query("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = {$dialihkanId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($dialihkanRow['status'] === 'dialihkan' && $dialihkanRow['cancel_reason'] === 'Alasan awal', 'Data tiket dialihkan tidak boleh tertimpa.');

        // 2. Controller::reject pada tiket selesai harus gagal dan mempertahankan status selesai
        $jtikStaffId = $fx['jtik_staff_prodi'];
        $resCtrlReject = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['reason' => 'Coba tolak lewat controller'];
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->reject(new \\Core\\Request(), new \\Core\\Response(), '{$selesaiId}');
PHP);
        $selesaiRow2 = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = {$selesaiId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($selesaiRow2['status'] === 'selesai', 'Controller::reject tidak boleh mengubah status tiket selesai.');
    }

    public function testDocumentWorkflowProactivelyMarksLinkedTicketSelesaiOnSign(): void {
        $fx = $this->resolveFixtures();
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext($fx['jtik_staff_prodi']);
        $this->assertTrue($jtikCtx !== null, 'Konteks Staff TU JTIK harus tersedia.');

        // Cari penandatangan (user 4 = Kajur JTIK yang memiliki PIN aktif)
        $signerId = 4;
        $credRow = $this->db->query("SELECT user_id, pin_hash FROM user_signature_credentials WHERE user_id = {$signerId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($credRow !== false, 'Kredensial tanda tangan Kajur (user 4) harus tersedia.');

        // Buat dokumen resmi status waiting_signature (1 langkah tanda tangan)
        $docId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Surat Dinas Proaktif ADR-0007',
                'document_type_id'           => $fx['doc_type_id'],
                'created_by'                 => $fx['jtik_staff_prodi'],
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $fx['jtik_lecturer_uid'],
                'applicant_academic_unit_id' => (int) $jtikCtx['jurusan_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $signerId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $fx['jtik_staff_prodi'],
            'storage/templates/nonexistent_markerless_skip_stamp.pdf',
            10000
        );
        $this->createdDocIds[] = $docId;

        $ticketId = $this->insertTempTicket([
            'title'                    => 'Tiket Tertaut Dokumen Resmi',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $fx['jtik_lecturer_uid'],
            'assigned_staff_id'        => $fx['jtik_staff_prodi'],
            'status'                   => 'diproses',
            'is_sent_without_official' => 0,
            'related_document_id'      => $docId,
        ]);

        $signerPin = password_verify('123456', (string) $credRow['pin_hash']) ? '123456' : 'password123';

        // Tandatangani dokumen resmi lewat DocumentWorkflow::signStep($docId, $stepOrder, $signerUserId, ...)
        DocumentWorkflow::signStep(
            $docId,
            1,
            $signerId,
            $signerPin,
            hash('sha256', 't05-proactive-' . $docId),
            [
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit/T05',
            ]
        );

        // Verifikasi proaktif LANGSUNG di database TANPA memanggil PermintaanDosen::getDetail()
        $row = $this->db->query("SELECT status, is_sent_without_official FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $row !== false && $row['status'] === 'selesai',
            'DocumentWorkflow::signStep() harus secara proaktif mengubah status tiket tertaut menjadi selesai tanpa menunggu getDetail(). Aktual: ' . ($row['status'] ?? 'null')
        );
        $this->assertTrue(
            (int) ($row['is_sent_without_official'] ?? 1) === 0,
            'Tiket yang selesai lewat jalur dokumen resmi harus mempertahankan is_sent_without_official = 0.'
        );
    }

    public function testDirectSendUploadValidationRejectsSpoofedMimeOversizeAndUnsafePermissions(): void {
        // 1. Pastikan PermintaanDosenController tidak menggunakan izin direktori tidak aman 0777
        $ctrlSrc = (string) file_get_contents(BASE_PATH . '/app/Controllers/Staff/PermintaanDosenController.php');
        $this->assertTrue(!str_contains($ctrlSrc, '0777'), 'PermintaanDosenController::send() tidak boleh menggunakan izin direktori 0777.');

        $tmpDir = sys_get_temp_dir();

        // 2. Berkas .pdf palsu berisi skrip PHP harus ditolak (MIME mismatch)
        $fakePdf = $tmpDir . '/t05_fake_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($fakePdf, "<?php echo 'hacked'; ?>");
        $this->createdFiles[] = $fakePdf;

        $resFakePdf = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'surat_palsu.pdf',
            'tmp_name' => $fakePdf,
            'size'     => filesize($fakePdf),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resFakePdf['success'] === false, 'Berkas .pdf palsu berisi skrip PHP harus ditolak.');

        // 3. Berkas berekstensi .php harus ditolak
        $phpFile = $tmpDir . '/t05_shell_' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($phpFile, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $this->createdFiles[] = $phpFile;

        $resPhp = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'evil.php',
            'tmp_name' => $phpFile,
            'size'     => filesize($phpFile),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resPhp['success'] === false, 'Berkas berekstensi .php harus ditolak.');

        // 4. Berkas .docx palsu (plain text) harus ditolak
        $fakeDocx = $tmpDir . '/t05_fakedocx_' . bin2hex(random_bytes(4)) . '.docx';
        file_put_contents($fakeDocx, 'Bukan arsip ZIP/DOCX asli');
        $this->createdFiles[] = $fakeDocx;

        $resFakeDocx = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'palsu.docx',
            'tmp_name' => $fakeDocx,
            'size'     => filesize($fakeDocx),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resFakeDocx['success'] === false, 'Berkas .docx palsu harus ditolak.');

        // 5. Berkas .doc palsu (tanpa header OLE2) harus ditolak
        $fakeDoc = $tmpDir . '/t05_fakedoc_' . bin2hex(random_bytes(4)) . '.doc';
        file_put_contents($fakeDoc, 'Plain text disguised as doc');
        $this->createdFiles[] = $fakeDoc;

        $resFakeDoc = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'palsu.doc',
            'tmp_name' => $fakeDoc,
            'size'     => filesize($fakeDoc),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resFakeDoc['success'] === false, 'Berkas .doc tanpa header OLE2 asli harus ditolak.');

        // 6. Berkas melebihi 10 MB harus ditolak
        $oversizePdf = $tmpDir . '/t05_big_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($oversizePdf, "%PDF-1.4\n" . str_repeat('A', 10 * 1024 * 1024 + 512) . "\n%%EOF");
        $this->createdFiles[] = $oversizePdf;

        $resBig = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'terlalu_besar.pdf',
            'tmp_name' => $oversizePdf,
            'size'     => filesize($oversizePdf),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resBig['success'] === false, 'Berkas lebih dari 10 MB harus ditolak.');

        // 7. Berkas PDF valid harus diterima dan disimpan di storage/ (bukan public/)
        $validPdf = $tmpDir . '/t05_valid_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($validPdf, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        $this->createdFiles[] = $validPdf;

        $resValid = FileUpload::handleLecturerSentFileUpload([
            'name'     => 'Surat_Hasil_Valid.pdf',
            'tmp_name' => $validPdf,
            'size'     => filesize($validPdf),
            'error'    => UPLOAD_ERR_OK,
        ], false);
        $this->assertTrue($resValid['success'] === true, 'PDF valid harus diterima: ' . ($resValid['error'] ?? ''));
        $this->assertTrue(
            str_starts_with((string) $resValid['rel_path'], 'storage/uploads/permintaan_dosen/selesai/'),
            'Berkas terkirim harus disimpan di bawah storage/uploads/permintaan_dosen/selesai/ (di luar public/). Aktual: ' . ($resValid['rel_path'] ?? '')
        );
        $savedAbs = BASE_PATH . '/' . ltrim((string) $resValid['rel_path'], '/');
        $this->createdFiles[] = $savedAbs;
        $this->assertTrue(is_file($savedAbs), 'Berkas hasil valid harus tersimpan di disk.');
    }

    public function testAuthenticatedUnitScopedDownloadsForAttachmentsAndSentFiles(): void {
        $fx = $this->resolveFixtures();
        $jtikStaffId = $fx['jtik_staff_prodi'];
        $otherStaffId = $fx['other_staff_uid'];

        $ticketId = $this->insertTempTicket([
            'title'                    => 'Tiket Uji Unduh Aman',
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $fx['jtik_lecturer_uid'],
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Surat_Dinas_Final.pdf',
            'sent_file_path'           => 'uploads/permintaan_dosen/selesai/Surat_Dinas_Final.pdf',
            'sent_file_size'           => 10240,
        ]);
        $attId = $this->insertTempAttachment($ticketId, 'tor_kegiatan.pdf', 'uploads/permintaan_dosen/tor_kegiatan.pdf');
        $traversalAttId = $this->insertTempAttachment($ticketId, 'evil.pdf', '../../.env');

        // 1. Tanpa login -> ditolak dan diarahkan ke /login
        $resAnonAtt = IsolatedPhpRunner::run(<<<PHP
\$_SESSION = [];
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadAttachment(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}', '{$attId}');
PHP);
        $this->assertTrue(str_contains($resAnonAtt['stdout'], '/login'), 'Unduh lampiran tanpa sesi harus ditolak ke /login.');

        $resAnonSent = IsolatedPhpRunner::run(<<<PHP
\$_SESSION = [];
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadSentFile(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
PHP);
        $this->assertTrue(str_contains($resAnonSent['stdout'], '/login'), 'Unduh surat terkirim tanpa sesi harus ditolak ke /login.');

        // 2. Staff TU jurusan lain -> HTTP 403 dan tidak mengirim isi PDF
        $resCrossAtt = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$otherStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$otherStaffId}, 'role' => 'staff_tu', 'name' => 'Staff Lain']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadAttachment(new \\Core\\Request(), \$resp, '{$ticketId}', '{$attId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'HAS_PDF=' . (str_starts_with(\$body, '%PDF-') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(str_contains($resCrossAtt['stdout'], 'STATUS=403'), 'Unduh lampiran lintas jurusan harus mengembalikan 403. Output: ' . $resCrossAtt['stdout']);
        $this->assertTrue(str_contains($resCrossAtt['stdout'], 'HAS_PDF=0'), 'Unduh lampiran lintas jurusan tidak boleh membocorkan isi PDF.');

        $resCrossSent = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$otherStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$otherStaffId}, 'role' => 'staff_tu', 'name' => 'Staff Lain']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadSentFile(new \\Core\\Request(), \$resp, '{$ticketId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'HAS_PDF=' . (str_starts_with(\$body, '%PDF-') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(str_contains($resCrossSent['stdout'], 'STATUS=403'), 'Unduh surat terkirim lintas jurusan harus mengembalikan 403. Output: ' . $resCrossSent['stdout']);
        $this->assertTrue(str_contains($resCrossSent['stdout'], 'HAS_PDF=0'), 'Unduh surat terkirim lintas jurusan tidak boleh membocorkan isi PDF.');

        // 3. Staff TU satu jurusan -> berhasil streaming PDF asli
        $resOkAtt = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadAttachment(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}', '{$attId}');
PHP);
        $this->assertTrue(str_starts_with($resOkAtt['stdout'], '%PDF-'), 'Staff TU satu jurusan harus dapat mengunduh lampiran PDF.');

        $resOkSent = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadSentFile(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
PHP);
        $this->assertTrue(str_starts_with($resOkSent['stdout'], '%PDF-'), 'Staff TU satu jurusan harus dapat mengunduh surat terkirim PDF.');

        // 4. Path traversal pada path lampiran harus ditolak (404, tidak membocorkan .env)
        $resTraversal = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$jtikStaffId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$jtikStaffId}, 'role' => 'staff_tu', 'name' => 'Staff TI']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->downloadAttachment(new \\Core\\Request(), \$resp, '{$ticketId}', '{$traversalAttId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'LEAKED=' . (str_contains(\$body, 'DB_PASS') || str_contains(\$body, 'DB_HOST') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(str_contains($resTraversal['stdout'], 'STATUS=404'), 'Path traversal lampiran harus mengembalikan 404. Output: ' . $resTraversal['stdout']);
        $this->assertTrue(str_contains($resTraversal['stdout'], 'LEAKED=0'), 'Path traversal lampiran tidak boleh membocorkan berkas .env.');

        // 5. public/.htaccess wajib memblokir akses statis langsung ke uploads/permintaan_dosen dan uploads/lr
        $htaccess = (string) file_get_contents(BASE_PATH . '/public/.htaccess');
        $this->assertTrue(
            str_contains($htaccess, 'RewriteRule ^uploads/(permintaan_dosen|lr)(/|$) - [F,L]'),
            'public/.htaccess harus memblokir akses statis langsung ke uploads/permintaan_dosen dan uploads/lr.'
        );

        // 6. MintaSuratController::store tidak lagi menyimpan lampiran baru ke public/ atau memakai izin 0777
        $dosenCtrlSrc = (string) file_get_contents(BASE_PATH . '/app/Controllers/Dosen/MintaSuratController.php');
        $storeStart = strpos($dosenCtrlSrc, 'public function store(');
        $detailStart = strpos($dosenCtrlSrc, 'public function detail(');
        $storeBody = ($storeStart !== false && $detailStart !== false && $detailStart > $storeStart)
            ? substr($dosenCtrlSrc, $storeStart, $detailStart - $storeStart)
            : $dosenCtrlSrc;
        $this->assertTrue(!str_contains($storeBody, '/public/uploads/permintaan_dosen'), 'MintaSuratController::store tidak boleh menyimpan lampiran baru ke public/uploads/permintaan_dosen.');
        $this->assertTrue(!str_contains($dosenCtrlSrc, '0777'), 'MintaSuratController tidak boleh menggunakan izin direktori 0777.');

        // 7. Endpoint unduh lampiran sisi Dosen: pemohon sah -> PDF; dosen lain -> 403
        $ownerDosenId = $fx['jtik_lecturer_uid'];
        $otherDosenId = $fx['other_lecturer_uid'];
        $resDosenOwner = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$ownerDosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$ownerDosenId}, 'role' => 'dosen', 'name' => 'Dosen Pemohon']);
(new \\App\\Controllers\\Dosen\\MintaSuratController())->downloadAttachment(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}', '{$attId}');
PHP);
        $this->assertTrue(str_starts_with($resDosenOwner['stdout'], '%PDF-'), 'Dosen pemohon sah harus dapat mengunduh lampiran tiket miliknya.');

        $resDosenOther = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', {$otherDosenId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$otherDosenId}, 'role' => 'dosen', 'name' => 'Dosen Lain']);
\$resp = new \\Core\\Response();
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->downloadAttachment(new \\Core\\Request(), \$resp, '{$ticketId}', '{$attId}');
\$body = ob_get_clean();
echo 'STATUS=' . \$resp->getStatusCode() . PHP_EOL;
echo 'HAS_PDF=' . (str_starts_with(\$body, '%PDF-') ? '1' : '0') . PHP_EOL;
PHP);
        $this->assertTrue(str_contains($resDosenOther['stdout'], 'STATUS=403') && str_contains($resDosenOther['stdout'], 'HAS_PDF=0'), 'Dosen lain harus ditolak 403 saat mengunduh lampiran tiket bukan miliknya.');
    }

    public function testSameUnitColleagueCanOpenLinkedOfficialSubmissionWhileOtherJurusanIsDenied(): void {
        $fx = $this->resolveFixtures();
        $subModel = new StaffSubmission();
        $jtikCtx = $subModel->staffContext($fx['jtik_staff_prodi']);
        $this->assertTrue($jtikCtx !== null, 'Konteks Staff TU JTIK harus tersedia.');

        // Cari rekan Staff TU Prodi lain di JTIK (mis. user 910) selain creator (user 2)
        $colleagueProdiId = (int) $this->db->query("
            SELECT st.user_id
            FROM staff st
            JOIN users u ON u.id = st.user_id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
              AND st.user_id <> {$fx['jtik_staff_prodi']}
              AND au.type = 'prodi'
              AND au.parent_id = " . (int) $jtikCtx['jurusan_id'] . "
            ORDER BY st.user_id ASC
            LIMIT 1
        ")->fetchColumn();
        $this->assertTrue($colleagueProdiId > 0, 'Harus tersedia rekan Staff TU Prodi di JTIK.');

        $linkedTitle = 'SURAT_RESMI_TERTAUT_' . bin2hex(random_bytes(3));
        $linkedDocId = DocumentWorkflow::createSubmission(
            [
                'title'                      => $linkedTitle,
                'document_type_id'           => $fx['doc_type_id'],
                'created_by'                 => $fx['jtik_staff_prodi'],
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $fx['jtik_lecturer_uid'],
                'applicant_academic_unit_id' => (int) $jtikCtx['jurusan_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $fx['jtik_staff_prodi'],
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            10000
        );
        $this->createdDocIds[] = $linkedDocId;

        $this->insertTempTicket([
            'title'               => 'Tiket Rekan Satu Jurusan',
            'document_type_id'    => $fx['doc_type_id'],
            'requester_id'        => $fx['jtik_lecturer_uid'],
            'assigned_staff_id'   => $fx['jtik_staff_prodi'],
            'status'              => 'diproses',
            'related_document_id' => $linkedDocId,
        ]);

        // Dokumen pribadi Staff TU A yang TIDAK tertaut ke permintaan_dosen
        $unlinkedTitle = 'SURAT_PRIBADI_TIDAK_TERTAUT_' . bin2hex(random_bytes(3));
        $unlinkedDocId = DocumentWorkflow::createSubmission(
            [
                'title'                      => $unlinkedTitle,
                'document_type_id'           => $fx['doc_type_id'],
                'created_by'                 => $fx['jtik_staff_prodi'],
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => null,
                'applicant_academic_unit_id' => (int) $jtikCtx['unit_id'],
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $fx['jtik_staff_prodi'],
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            10000
        );
        $this->createdDocIds[] = $unlinkedDocId;

        // 1. Rekan Staff TU Jurusan (911) dan rekan Staff TU Prodi (910) di JTIK dapat membuka /staff/pengajuan/{linkedDocId}
        foreach ([$fx['jtik_staff_jurusan'], $colleagueProdiId] as $colleagueUid) {
            $resColleague = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$colleagueUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$colleagueUid}, 'role' => 'staff_tu', 'name' => 'Rekan Staff']);
ob_start();
(new \\App\\Controllers\\Staff\\PengajuanSayaController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$linkedDocId}');
echo ob_get_clean();
PHP);
            $this->assertTrue(
                str_contains($resColleague['stdout'], $linkedTitle),
                "Rekan Staff TU satu jurusan (uid={$colleagueUid}) harus dapat membuka /staff/pengajuan/{$linkedDocId}."
            );
            $this->assertTrue(
                !str_contains($resColleague['stdout'], 'Tarik Pengajuan'),
                "Rekan non-pembuat (uid={$colleagueUid}) tidak boleh melihat tombol mutasi Tarik Pengajuan."
            );

            // Rekan satu jurusan juga dapat pratinjau/unduh berkas resmi tertaut walau masih in_verification
            $docModel = new Document();
            $this->assertTrue(
                $docModel->staffCanAccessDocument($linkedDocId, $colleagueUid, false),
                "Document::staffCanAccessDocument() harus mengizinkan rekan Staff TU satu jurusan (uid={$colleagueUid}) mengakses PDF pengajuan resmi tertaut."
            );
        }

        // 2. Staff TU jurusan lain (other_staff_uid) HARUS DITOLAK
        $otherUid = $fx['other_staff_uid'];
        $resOther = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$otherUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$otherUid}, 'role' => 'staff_tu', 'name' => 'Staff Lain']);
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\PengajuanSayaController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$linkedDocId}');
PHP);
        $this->assertTrue(!str_contains($resOther['stdout'], $linkedTitle), 'Staff TU jurusan lain tidak boleh melihat detail pengajuan resmi tertaut.');
        $this->assertTrue(!(new Document())->staffCanAccessDocument($linkedDocId, $otherUid, false), 'Staff TU jurusan lain tidak boleh mengakses file pengajuan resmi tertaut.');

        // 3. Rekan satu jurusan TIDAK boleh membuka pengajuan pribadi yang tidak tertaut ke tiket permintaan dosen
        $resUnlinked = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$colleagueProdiId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$colleagueProdiId}, 'role' => 'staff_tu', 'name' => 'Rekan Staff']);
echo "BEFORE\n";
(new \\App\\Controllers\\Staff\\PengajuanSayaController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$unlinkedDocId}');
PHP);
        $this->assertTrue(!str_contains($resUnlinked['stdout'], $unlinkedTitle), 'Pengajuan pribadi yang tidak tertaut tiket permintaan dosen tetap dibatasi ke pembuat.');
    }

    private function renderViewFile(string $relativePath, array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/' . ltrim($relativePath, '/');
        return (string) ob_get_clean();
    }

    public function testDetailViewModalsActivateClassRemoveFakeReadyFileUseAuthDownloadsAndFixOfficialCompletion(): void {
        // 1. Tiket aktif dengan lampiran -> cek modal .active, tanpa fake ready file, dan link unduh lampiran terautentikasi
        $activeItem = [
            'id'                       => 201,
            'request_code'             => 'PMT-2026-0201',
            'title'                    => 'Surat Tugas Seminar Nasional',
            'status'                   => 'baru',
            'is_sent_without_official' => 0,
            'requester_name'           => 'Dr. Rina Kartika',
            'requester_unit'           => 'JTIK',
            'created_at'               => '2026-11-18 09:00:00',
            'attachments'              => [
                [
                    'id'        => 88,
                    'file_name' => 'undangan_seminar.pdf',
                    'file_path' => 'uploads/permintaan_dosen/undangan_seminar.pdf',
                    'file_size' => 51200,
                ],
            ],
        ];
        $htmlActive = $this->renderViewFile('app/Views/staff/permintaan-dosen/detail.php', [
            'item'      => $activeItem,
            'requestId' => '201',
            'user'      => ['name' => 'Staff TU'],
        ]);

        // Modal open/close wajib mengaktifkan/menghapus class .active (atau SignetModal)
        $this->assertTrue(
            str_contains($htmlActive, "classList.add('active')") || str_contains($htmlActive, 'SignetModal.open'),
            'openSendModal/openRejectModal wajib mengaktifkan class .active atau memanggil SignetModal.open agar modal muncul.'
        );
        $this->assertTrue(
            str_contains($htmlActive, "classList.remove('active')") || str_contains($htmlActive, 'SignetModal.close'),
            'closeSendModal/closeRejectModal wajib menghapus class .active atau memanggil SignetModal.close.'
        );

        // Modal kirim tidak boleh menampilkan berkas palsu "Berkas siap dikirim" saat input file masih kosong
        $this->assertTrue(
            !str_contains($htmlActive, 'Berkas siap dikirim'),
            'Modal kirim langsung tidak boleh lagi menampilkan teks palsu "Berkas siap dikirim" saat input file masih kosong.'
        );
        $this->assertTrue(
            !str_contains($htmlActive, 'Surat_Tugas_Seminar_Nasional_Final.pdf'),
            'Modal kirim langsung tidak boleh menampilkan nama berkas praisi fiktif saat belum ada file yang dipilih.'
        );

        // Unduh lampiran wajib mengarah ke endpoint terautentikasi, bukan URL file statis publik
        $expectedAttUrl = base_url('/staff/permintaan-dosen/201/lampiran/88/download');
        $this->assertTrue(
            str_contains($htmlActive, $expectedAttUrl),
            "Tautan unduh lampiran harus mengarah ke endpoint terautentikasi: {$expectedAttUrl}"
        );
        $this->assertTrue(
            !str_contains($htmlActive, 'uploads/permintaan_dosen/undangan_seminar.pdf'),
            'Tautan unduh lampiran tidak boleh lagi merujuk langsung ke file statis publik uploads/permintaan_dosen/.'
        );

        // 2. Tiket selesai lewat jalur Dokumen Resmi (is_sent_without_official = 0) TIDAK boleh dianggap dikirim langsung
        $officialDoneItem = [
            'id'                       => 202,
            'request_code'             => 'PMT-2026-0202',
            'title'                    => 'Surat Keputusan Panitia',
            'status'                   => 'selesai',
            'is_sent_without_official' => 0,
            'document_number'          => '042/JTIK/SK/XI/2026',
            'requester_name'           => 'Dr. Rina Kartika',
            'requester_unit'           => 'JTIK',
            'created_at'               => '2026-11-18 09:00:00',
            'updated_at'               => '2026-11-19 10:00:00',
            'related_document'         => [
                'id'              => 77,
                'submission_code' => 'PGJ-2026-0077',
                'title'           => 'Surat Keputusan Panitia',
                'status'          => 'signed',
                'created_at'      => '2026-11-18 11:00:00',
            ],
        ];
        $htmlOfficialDone = $this->renderViewFile('app/Views/staff/permintaan-dosen/detail.php', [
            'item'      => $officialDoneItem,
            'requestId' => '2026-0202',
            'user'      => ['name' => 'Staff TU'],
        ]);
        $this->assertTrue(
            !str_contains($htmlOfficialDone, 'Dikirim langsung, tanpa tanda tangan pejabat'),
            'Tiket selesai lewat Dokumen Resmi (is_sent_without_official=0) tidak boleh menampilkan teks "Dikirim langsung, tanpa tanda tangan pejabat".'
        );
        $this->assertTrue(
            !str_contains($htmlOfficialDone, 'Tanpa nomor dokumen dan QR verifikasi'),
            'Tiket selesai lewat Dokumen Resmi tidak boleh menampilkan teks "Tanpa nomor dokumen dan QR verifikasi".'
        );
        $this->assertTrue(
            str_contains($htmlOfficialDone, base_url('/documents/download/77')),
            'Tiket selesai lewat Dokumen Resmi harus menyediakan tautan unduh dokumen resmi /documents/download/77.'
        );
        $this->assertTrue(
            !str_contains($htmlOfficialDone, 'openSendModal()'),
            'Tiket yang sudah berstatus selesai tidak boleh menampilkan tombol aksi Kirim Langsung.'
        );

        // 3. Tiket selesai via kirim langsung (is_sent_without_official = 1) wajib memakai endpoint terautentikasi untuk sent file
        $directDoneItem = [
            'id'                       => 203,
            'request_code'             => 'PMT-2026-0203',
            'title'                    => 'Surat Pengantar Langsung',
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'sent_file_name'           => 'Surat_Langsung.pdf',
            'sent_file_path'           => 'storage/uploads/permintaan_dosen/selesai/Surat_Langsung.pdf',
            'sent_file_size'           => 20480,
            'sent_at'                  => '2026-11-19 10:00:00',
            'created_at'               => '2026-11-18 09:00:00',
        ];
        $htmlDirectDone = $this->renderViewFile('app/Views/staff/permintaan-dosen/detail.php', [
            'item'      => $directDoneItem,
            'requestId' => '203',
            'user'      => ['name' => 'Staff TU'],
        ]);
        $expectedSentUrl = base_url('/staff/permintaan-dosen/203/sent-file/download');
        $this->assertTrue(
            str_contains($htmlDirectDone, $expectedSentUrl),
            "Tautan unduh surat terkirim langsung harus mengarah ke endpoint terautentikasi: {$expectedSentUrl}"
        );
        $this->assertTrue(
            !str_contains($htmlDirectDone, 'storage/uploads/permintaan_dosen/selesai/Surat_Langsung.pdf'),
            'Tautan unduh surat terkirim tidak boleh membocorkan path berkas mentah.'
        );
    }

    public function testIndexViewHidesMenungguInfoSummaryCardAndTab(): void {
        $html = $this->renderViewFile('app/Views/staff/permintaan-dosen/index.php', [
            'requests' => [],
            'counts'   => [
                'baru'              => 2,
                'diproses'          => 1,
                'menunggu_info'     => 1,
                'selesai'           => 3,
                'dialihkan'         => 1,
                'semua_aktif'       => 4,
                'selesai_bulan_ini' => 2,
            ],
            'tab'      => 'semua_aktif',
            'search'   => '',
            'docType'  => 'semua',
            'user'     => ['name' => 'Staff TU'],
        ]);

        $this->assertTrue(
            !str_contains($html, 'MENUNGGU INFO DOSEN'),
            'Kartu ringkasan MENUNGGU INFO DOSEN harus disembunyikan dari daftar Permintaan Dosen.'
        );
        $this->assertTrue(
            !str_contains($html, 'tab=menunggu_info'),
            'Tab filter tab=menunggu_info harus disembunyikan dari daftar Permintaan Dosen.'
        );
        $this->assertTrue(
            str_contains($html, 'tab=semua_aktif')
            && str_contains($html, 'tab=baru')
            && str_contains($html, 'tab=diproses')
            && str_contains($html, 'tab=selesai')
            && str_contains($html, 'tab=dialihkan'),
            'Tab aktif lainnya (semua_aktif, baru, diproses, selesai, dialihkan) harus tetap tersedia.'
        );
    }
}
