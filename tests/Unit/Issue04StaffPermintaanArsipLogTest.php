<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use App\Models\AuditLog;
use App\Models\PermintaanDosen;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian unit & integrasi Issue 04:
 * Tiket Permintaan Dosen, Buku Besar Arsip & Log Aktivitas Staff TU.
 */
class Issue04StaffPermintaanArsipLogTest {
    private PDO $db;
    private PermintaanDosen $permintaanModel;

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
        $this->permintaanModel = new PermintaanDosen();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testPermintaanDosenNotificationTargetsUnitStaffAndLogsIpAndUnit',
            'testPermintaanDosenBlocksSendDirectlyAndRejectWhenActiveLinkedDocumentExists',
            'testPermintaanDosenDialihkanBadgeStepperAndIndonesianDate',
            'testPermintaanDosenDropdownFilterScopedToUnit',
            'testPermintaanDosenFromRequestValidatesDocumentTypeInScope',
            'testPermintaanDosenDownloadOutOfRangeInt32Returns404',
            'testArchiveMultiSignerWaitingSignaturePublishedAtAndFunctionalCategory',
            'testArchiveDrawerTimelineStaffRejectionSingleCurrentStepTrueWithdrawalActorNoHardcodedUnit',
            'testArchiveInactiveDocumentTypeRemainsFilterableAndOutOfRangeInt32Returns404',
            'testPlpgsqlHasSingleArchiveViewDefinition',
            'testActivityLogsHideSelfSignAndIncludeProdiUnitInternal',
            'testActivityLogsActionLabelsSettingsIlikeActorByUserIdAndWibTimezone',
            'testActivityLogsAdr0018SafeDocUrlAndTabPreservesPeriode',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    /**
     * Pembuatan tiket baru harus mengirim Notifikasi ke Staff TU pada target_academic_unit_id
     * (bukan baris staff pertama sembarang) serta mencatat ip_address & academic_unit_id di audit_logs.
     */
    public function testPermintaanDosenNotificationTargetsUnitStaffAndLogsIpAndUnit(): void {
        // Cari dua staff aktif pada unit berbeda
        $staffRows = $this->db->query("
            SELECT s.user_id, s.academic_unit_id
            FROM staff s
            JOIN users u ON s.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND s.academic_unit_id IS NOT NULL
            ORDER BY s.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $firstStaff = $staffRows[0] ?? null;
        $otherUnitStaff = null;
        foreach ($staffRows as $row) {
            if ($firstStaff !== null && (int) $row['academic_unit_id'] !== (int) $firstStaff['academic_unit_id']) {
                $otherUnitStaff = $row;
                break;
            }
        }
        $this->assertTrue(
            $firstStaff !== null && $otherUnitStaff !== null,
            'Fixture minimal 2 Staff TU aktif pada unit berbeda tidak ditemukan.'
        );

        $targetUnitId = (int) $otherUnitStaff['academic_unit_id'];
        $targetStaffUserId = (int) $otherUnitStaff['user_id'];
        $unrelatedFirstStaffUserId = (int) $firstStaff['user_id'];

        $lecturerUserId = (int) $this->db->query("SELECT user_id FROM lecturers ORDER BY id ASC LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND category = 'pejabat' ORDER BY id ASC LIMIT 1")->fetchColumn();

        $_SERVER['REMOTE_ADDR'] = '192.168.77.88';
        $created = null;
        try {
            $created = $this->permintaanModel->createRequest([
                'user_id'                 => $lecturerUserId,
                'title'                   => 'Uji Notifikasi Unit Tujuan Issue 04',
                'document_type_id'        => $docTypeId,
                'target_recipient'        => 'Unit Penguji',
                'purpose'                 => 'Pengujian notifikasi unit tujuan',
                'target_academic_unit_id' => $targetUnitId,
                'directed_to'             => 'Staff TU Unit Tujuan',
            ]);

            $reqCode = (string) $created['request_code'];

            $notifStmt = $this->db->prepare("SELECT user_id FROM notifications WHERE message LIKE :msg");
            $notifStmt->execute(['msg' => '%' . $reqCode . '%']);
            $notifiedUserIds = array_map('intval', $notifStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);

            $this->assertTrue(
                in_array($targetStaffUserId, $notifiedUserIds, true),
                "Notifikasi tiket {$reqCode} harus dikirim ke Staff TU unit tujuan (user_id={$targetStaffUserId}). Penerima aktual: " . implode(',', $notifiedUserIds)
            );
            $this->assertTrue(
                !in_array($unrelatedFirstStaffUserId, $notifiedUserIds, true),
                "Notifikasi tiket {$reqCode} tidak boleh dikirim ke baris staff pertama sembarang (user_id={$unrelatedFirstStaffUserId})."
            );

            $auditStmt = $this->db->prepare("
                SELECT ip_address, academic_unit_id
                FROM audit_logs
                WHERE action = 'SUBMIT_LECTURER_REQUEST' AND description LIKE :desc
                ORDER BY id DESC LIMIT 1
            ");
            $auditStmt->execute(['desc' => '%' . $reqCode . '%']);
            $auditRow = $auditStmt->fetch(PDO::FETCH_ASSOC);

            $this->assertTrue(
                is_array($auditRow) && (string) ($auditRow['ip_address'] ?? '') === '192.168.77.88',
                'Audit log SUBMIT_LECTURER_REQUEST harus mencatat ip_address.'
            );
            $this->assertTrue(
                is_array($auditRow) && (int) ($auditRow['academic_unit_id'] ?? 0) === $targetUnitId,
                "Audit log SUBMIT_LECTURER_REQUEST harus mencatat academic_unit_id={$targetUnitId}, aktual: " . var_export($auditRow['academic_unit_id'] ?? null, true)
            );
        } finally {
            if (is_array($created) && !empty($created['id'])) {
                $reqCode = (string) $created['request_code'];
                $this->db->prepare("DELETE FROM notifications WHERE message LIKE :msg")->execute(['msg' => '%' . $reqCode . '%']);
                $this->permintaanModel->deleteRequest((int) $created['id']);
            }
        }
    }

    /**
     * Aksi Kirim Langsung dan Tolak Permintaan wajib diblokir di server serta disembunyikan di UI
     * bila tiket sudah memiliki dokumen resmi aktif (status diproses).
     */
    public function testPermintaanDosenBlocksSendDirectlyAndRejectWhenActiveLinkedDocumentExists(): void {
        $lecturerUserId = (int) $this->db->query("SELECT user_id FROM lecturers ORDER BY id ASC LIMIT 1")->fetchColumn();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE is_active = 1 AND category = 'pejabat' ORDER BY id ASC LIMIT 1")->fetchColumn();
        $unitId = (int) $this->db->query("SELECT academic_unit_id FROM lecturers WHERE user_id = {$lecturerUserId} LIMIT 1")->fetchColumn();

        $ticketId = 0;
        $docId = 0;
        try {
            // Buat dokumen resmi aktif (in_verification)
            $code = 'TEST-I04-' . random_int(10000, 99999);
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Dokumen Resmi Aktif Issue 04', 'Uji', 'pejabat', 'in_verification',
                    2, 'dosen', :req_id, :unit_id,
                    1, 'storage/uploads/documents/test.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtDoc->execute([
                'code'    => $code,
                'dt_id'   => $docTypeId,
                'req_id'  => $lecturerUserId,
                'unit_id' => $unitId ?: 1,
            ]);
            $docId = (int) $stmtDoc->fetchColumn();

            $created = $this->permintaanModel->createRequest([
                'user_id'                 => $lecturerUserId,
                'title'                   => 'Tiket Diproses Aktif Issue 04',
                'document_type_id'        => $docTypeId,
                'target_academic_unit_id' => $unitId ?: 1,
            ]);
            $ticketId = (int) $created['id'];
            $reqCode = (string) $created['request_code'];

            $linked = $this->permintaanModel->linkOfficialDocument($ticketId, $docId, 'Dokumen Resmi Aktif Issue 04', $code, 2, null, 'in_verification');
            $this->assertTrue($linked, 'linkOfficialDocument() harus berhasil menautkan dokumen resmi aktif.');

            // 1. Model sendDirectly() dan rejectRequest() wajib menolak (return false)
            $sent = $this->permintaanModel->sendDirectly($ticketId, [
                'file_name' => 'illegal.pdf',
                'file_path' => 'uploads/permintaan_dosen/selesai/illegal.pdf',
                'file_size' => 1024,
            ], 2, null);
            $this->assertTrue(!$sent, 'sendDirectly() harus mengembalikan false ketika tiket sudah memiliki dokumen resmi aktif.');

            $rejected = $this->permintaanModel->rejectRequest($ticketId, 'Alasan ditolak paksa', 2, null);
            $this->assertTrue(!$rejected, 'rejectRequest() harus mengembalikan false ketika tiket sudah memiliki dokumen resmi aktif.');

            // 2. Detail view wajib menyembunyikan tombol Kirim Langsung & Tolak Permintaan
            $detail = $this->permintaanModel->getDetail($ticketId);
            $this->assertTrue($detail !== null, 'Detail tiket harus ditemukan.');

            $renderDetail = static function (array $vars): string {
                extract($vars);
                ob_start();
                include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
                return ob_get_clean() ?: '';
            };
            $html = $renderDetail([
                'item'      => $detail,
                'requestId' => (string) $ticketId,
                'user'      => ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU'],
            ]);

            $this->assertTrue(
                !str_contains($html, 'openSendModal()') && !str_contains($html, 'openRejectModal()'),
                'View detail.php harus menyembunyikan tombol Kirim Langsung dan Tolak Permintaan saat tiket sudah memiliki dokumen resmi aktif.'
            );
        } finally {
            if ($ticketId > 0) {
                $this->db->prepare("DELETE FROM notifications WHERE document_id = :doc_id OR message LIKE '%Tiket Diproses Aktif Issue 04%'")->execute(['doc_id' => $docId]);
                $this->permintaanModel->deleteRequest($ticketId);
            }
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        }
    }

    /**
     * Status dialihkan tampil dengan badge non-hijau di index, stepper akurat di detail,
     * dan tanggal selesai resmi memakai format bulan Indonesia.
     */
    public function testPermintaanDosenDialihkanBadgeStepperAndIndonesianDate(): void {
        $renderIndex = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/permintaan-dosen/index.php';
            return ob_get_clean() ?: '';
        };

        $indexHtml = $renderIndex([
            'requests' => [[
                'id' => 999,
                'request_code' => 'PMT-2026-9999',
                'title' => 'Surat Tugas Ditolak',
                'requester_name' => 'Dr. Penguji',
                'requester_unit' => 'Jurusan TIK',
                'attachments_count' => 0,
                'first_attachment_name' => '',
                'needed_by' => '2026-08-20',
                'created_at' => '2026-08-10 09:00:00',
                'status' => 'ditolak',
                'assigned_staff_id' => 2,
            ]],
            'counts' => ['baru' => 0, 'diproses' => 0, 'selesai' => 0, 'semua_aktif' => 0, 'ditolak' => 1, 'dibatalkan' => 0],
            'documentTypes' => [],
            'targetUnitLabel' => 'Staff TU Jurusan TIK',
            'tab' => 'ditolak',
            'search' => '',
            'docType' => 'semua',
            'pagination' => ['page' => 1, 'per_page' => 10, 'total' => 1, 'total_pages' => 1],
        ]);

        // Status ditolak tidak boleh memakai warna hijau (#DCFCE7 / #16A34A)
        $this->assertTrue(
            !str_contains($indexHtml, 'background: #DCFCE7') && str_contains($indexHtml, '#DC2626'),
            'Badge status ditolak di index.php harus menggunakan warna non-hijau (merah #DC2626) yang tepat.'
        );

        $renderDetail = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
            return ob_get_clean() ?: '';
        };

        // 1. Detail selesai resmi di bulan Agustus harus pakai bahasa Indonesia ("Agustus", bukan "August")
        $completedHtml = $renderDetail([
            'item' => [
                'id' => 998,
                'request_code' => 'PMT-2026-9998',
                'title' => 'Surat Tugas Selesai Resmi',
                'status' => 'selesai',
                'is_sent_without_official' => 0,
                'requester_name' => 'Dr. Penguji',
                'requester_unit' => 'Jurusan TIK',
                'assigned_staff_name' => 'Staff TU',
                'created_at' => '2026-08-01 08:00:00',
                'updated_at' => '2026-08-17 10:00:00',
                'attachments' => [],
                'related_document' => ['id' => 1, 'submission_code' => 'PGJ-1', 'title' => 'Surat', 'status' => 'signed', 'created_at' => '2026-08-02 08:00:00'],
            ],
            'requestId' => '998',
            'user' => ['id' => 2, 'role' => 'staff_tu'],
        ]);
        $this->assertTrue(
            str_contains($completedHtml, '17 Agustus 2026') && !str_contains($completedHtml, 'August'),
            'Tanggal selesai dokumen resmi pada detail.php harus berformat Indonesia (Agustus, bukan August).'
        );

        // 2. Detail ditolak harus menampilkan ikon penolakan/merah di stepper, bukan lingkaran biru-oranye menunggu
        $ditolakHtml = $renderDetail([
            'item' => [
                'id' => 997,
                'request_code' => 'PMT-2026-9997',
                'title' => 'Surat Tugas Ditolak',
                'status' => 'ditolak',
                'assigned_staff_id' => 2,
                'assigned_staff_name' => 'Staff TU',
                'cancel_reason' => 'Berkas tidak lengkap',
                'requester_name' => 'Dr. Penguji',
                'requester_unit' => 'Jurusan TIK',
                'created_at' => '2026-08-01 08:00:00',
                'updated_at' => '2026-08-02 09:00:00',
                'attachments' => [],
                'related_document' => null,
            ],
            'requestId' => '997',
            'user' => ['id' => 2, 'role' => 'staff_tu'],
        ]);
        $this->assertTrue(
            str_contains($ditolakHtml, 'background: #FEE2E2') && str_contains($ditolakHtml, '#DC2626') && !str_contains($ditolakHtml, 'border: 4px solid #0C7D9E'),
            'Stepper status ditolak pada detail.php harus menampilkan status penolakan merah, bukan status aktif menunggu.'
        );
    }

    /**
     * Dropdown filter jenis dokumen pada Permintaan Dosen harus terbatasi unit Staff TU.
     */
    public function testPermintaanDosenDropdownFilterScopedToUnit(): void {
        $otherUnitId = (int) $this->db->query("SELECT id FROM academic_units WHERE id > 100 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($otherUnitId > 0, 'Fixture unit lain (>100) tidak ditemukan.');

        $createdTypeId = 0;
        try {
            $code = 'TST-OOS-' . random_int(1000, 9999);
            $stmt = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, is_active)
                VALUES ('Surat Khusus Unit Luar Issue 04', :code, 'pejabat', 'jurusan', :unit_id, 1)
                RETURNING id
            ");
            $stmt->execute(['code' => $code, 'unit_id' => $otherUnitId]);
            $createdTypeId = (int) $stmt->fetchColumn();

            // Panggil dengan cakupan unit JTIK (unit 1, 2)
            $types = $this->permintaanModel->getAvailableDocumentTypes([1, 2], [1]);
            $typeIds = array_column($types, 'id');

            $this->assertTrue(
                !in_array($createdTypeId, $typeIds, true),
                'getAvailableDocumentTypes() harus menyaring jenis dokumen milik unit di luar cakupan Staff TU.'
            );
        } finally {
            if ($createdTypeId > 0) {
                $this->db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $createdTypeId]);
            }
        }
    }

    /**
     * Parameter ?from_request= harus memvalidasi keberadaan jenis dokumen tiket dalam cakupan unit Staff TU.
     */
    public function testPermintaanDosenFromRequestValidatesDocumentTypeInScope(): void {
        $otherUnitId = (int) $this->db->query("SELECT id FROM academic_units WHERE id > 100 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $lecturerUserId = (int) $this->db->query("SELECT user_id FROM lecturers WHERE academic_unit_id = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($otherUnitId > 0 && $lecturerUserId > 0, 'Fixture unit lain atau dosen JTIK tidak ditemukan.');

        $createdTypeId = 0;
        $ticketId = 0;
        try {
            $code = 'TST-FR-' . random_int(1000, 9999);
            $stmt = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, is_active)
                VALUES ('Jenis Nonaktif Luar Cakupan Issue 04', :code, 'pejabat', 'jurusan', :unit_id, 0)
                RETURNING id
            ");
            $stmt->execute(['code' => $code, 'unit_id' => $otherUnitId]);
            $createdTypeId = (int) $stmt->fetchColumn();

            $created = $this->permintaanModel->createRequest([
                'user_id'                 => $lecturerUserId,
                'title'                   => 'Tiket Jenis Dokumen Luar Cakupan',
                'document_type_id'        => $createdTypeId,
                'target_academic_unit_id' => 1,
            ]);
            $ticketId = (int) $created['id'];
            $reqCode = (string) $created['request_code'];

            $isolated = IsolatedPhpRunner::run(<<<PHP
\$_GET['from_request'] = '{$ticketId}';
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);
\$controller = new \App\Controllers\Staff\SubmissionController();
ob_start();
\$controller->create(new \Core\Request(), new \Core\Response());
\$out = ob_get_clean();
\$warn = \App\Helpers\Flash::get('warning') ?? \App\Helpers\Flash::get('danger') ?? '';
echo 'HAS_WARN:' . (str_contains((string) \$out, 'tidak aktif atau berada di luar cakupan unit') || \$warn !== '' ? 'YES' : 'NO');
PHP);
            $this->assertTrue(
                $isolated['code'] === 0 && str_contains($isolated['stdout'], 'HAS_WARN:YES'),
                "SubmissionController::create(?from_request={$ticketId}) harus memberi peringatan saat jenis dokumen tiket tidak tersedia/aktif dalam cakupan unit. Output: {$isolated['stdout']} | Err: {$isolated['stderr']}"
            );
        } finally {
            if ($ticketId > 0) {
                $this->db->prepare("DELETE FROM notifications WHERE message LIKE '%Tiket Jenis Dokumen Luar Cakupan%'")->execute();
                $this->permintaanModel->deleteRequest($ticketId);
            }
            if ($createdTypeId > 0) {
                $this->db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $createdTypeId]);
            }
        }
    }

    /**
     * Endpoint unduh lampiran & surat terkirim dengan ID numerik > INT32 wajib mengembalikan 404 (bukan error 500).
     */
    public function testPermintaanDosenDownloadOutOfRangeInt32Returns404(): void {
        $isolated = IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);
$controller = new \App\Controllers\Staff\PermintaanDosenController();
$res = new \Core\Response();
ob_start();
$controller->downloadSentFile(new \Core\Request(), $res, '9999999999999');
ob_end_clean();
echo 'STATUS:' . http_response_code();
PHP);
        $this->assertTrue(
            $isolated['code'] === 0 && str_contains($isolated['stdout'], 'STATUS:404'),
            "downloadSentFile() dengan ID > INT32 harus mengembalikan HTTP 404. Actual: code={$isolated['code']}, out={$isolated['stdout']}, err={$isolated['stderr']}"
        );
    }

    /**
     * Buku Besar Arsip:
     * - Menampilkan seluruh Penandatangan pada dokumen multi-penandatangan (tidak terpotong 1 orang).
     * - Tanggal Terbit kosong selama status waiting_signature (meski sebagian penandatangan sudah tanda tangan).
     * - Badge kategori menampilkan kategori fungsional (bukan "Pejabat").
     */
    public function testArchiveMultiSignerWaitingSignaturePublishedAtAndFunctionalCategory(): void {
        $archiveModel = new Archive();
        $lecturers = $this->db->query("SELECT user_id, name FROM lecturers ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($lecturers) >= 2, 'Fixture minimal 2 dosen diperlukan.');

        $signer1Id = (int) $lecturers[0]['user_id'];
        $signer1Name = (string) $lecturers[0]['name'];
        $signer2Id = (int) $lecturers[1]['user_id'];
        $signer2Name = (string) $lecturers[1]['name'];

        $docTypeRow = $this->db->query("
            SELECT id, name, functional_category
            FROM document_types
            WHERE category = 'pejabat' AND is_active = 1
            ORDER BY id ASC LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($docTypeRow), 'Fixture jenis dokumen pejabat tidak ditemukan.');
        $docTypeId = (int) $docTypeRow['id'];

        $docId = 0;
        try {
            $code = 'TEST-ARC-MS-' . random_int(10000, 99999);
            $stmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Surat Multi Penandatangan Issue 04', 'Uji Multi Signer', 'pejabat', 'waiting_signature',
                    2, 'dosen', :req_id, 1,
                    2, 'storage/uploads/documents/test_ms.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmt->execute([
                'code'   => $code,
                'dt_id'  => $docTypeId,
                'req_id' => $signer1Id,
            ]);
            $docId = (int) $stmt->fetchColumn();

            // Langkah 1 (sudah TTD) dan Langkah 2 (menunggu TTD)
            $insStep = $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, role_type, role_label, approver_user_id, action_type, status, action_at
                ) VALUES (
                    :doc_id, :ord, 'penandatangan', :label, :uid, 'sign', :st, :act_at
                )
            ");
            $insStep->execute(['doc_id' => $docId, 'ord' => 1, 'label' => 'Kaprodi', 'uid' => $signer1Id, 'st' => 'approved', 'act_at' => date('Y-m-d H:i:s')]);
            $insStep->execute(['doc_id' => $docId, 'ord' => 2, 'label' => 'Ketua Jurusan', 'uid' => $signer2Id, 'st' => 'pending', 'act_at' => null]);

            // Signer 1 sudah punya baris signatures (partial signing saat status masih waiting_signature)
            $this->db->prepare("
                INSERT INTO signatures (document_id, user_id, signature_type, signed_at)
                VALUES (:doc_id, :uid, 'digital', NOW())
            ")->execute(['doc_id' => $docId, 'uid' => $signer1Id]);

            $rows = $archiveModel->getArchives('menunggu_ttd', $code, 'semua');
            $this->assertTrue(count($rows) === 1, "Harus menemukan 1 baris arsip untuk {$code}.");
            $row = $rows[0];

            $this->assertTrue(
                count($row['signers']) >= 2 && in_array($signer1Name, $row['signers'], true) && in_array($signer2Name, $row['signers'], true),
                'Kolom signers harus menampilkan seluruh Penandatangan pada dokumen multi-penandatangan. Aktual: ' . json_encode($row['signers'])
            );
            $this->assertTrue(
                $row['published_at'] === null,
                'Kolom published_at harus kosong (null) selama status waiting_signature. Aktual: ' . var_export($row['published_at'], true)
            );
            $this->assertTrue(
                strtolower((string) $row['category']) !== 'pejabat',
                'Badge category harus menampilkan kategori fungsional (bukan "Pejabat"). Aktual: ' . (string) $row['category']
            );
        } finally {
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM signatures WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        }
    }

    /**
     * Linimasa laci Arsip:
     * - Menampilkan status penolakan Staff TU (rejected, bukan done).
     * - Hanya satu langkah aktif (current_step) pada multi-signer waiting_signature.
     * - Aktor penarikan adalah Staff TU penarik sebenarnya (bukan pemohon).
     * - Tanpa fallback unit hardcoded ("JTIK"/"TI") ketika academic_unit_code kosong.
     */
    public function testArchiveDrawerTimelineStaffRejectionSingleCurrentStepTrueWithdrawalActorNoHardcodedUnit(): void {
        $archiveModel = new Archive();
        $lecturers = $this->db->query("SELECT user_id, name FROM lecturers ORDER BY id ASC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
        $staffRow = $this->db->query("SELECT s.user_id, s.name FROM staff s JOIN users u ON s.user_id = u.id WHERE u.is_active = 1 ORDER BY s.user_id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();

        $this->assertTrue(count($lecturers) >= 2 && is_array($staffRow), 'Fixture dosen/staff tidak memadai.');
        $signer1Id = (int) $lecturers[0]['user_id'];
        $signer2Id = (int) $lecturers[1]['user_id'];
        $staffId = (int) $staffRow['user_id'];
        $staffName = (string) $staffRow['name'];

        $createdDocIds = [];
        try {
            // Case A: Ditolak oleh Staff TU
            $codeRej = 'TEST-ARC-REJ-' . random_int(10000, 99999);
            $stmt = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, rejection_reason, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Surat Ditolak TU Issue 04', 'Uji', 'pejabat', 'rejected',
                    :req_id, 'dosen', :req_id2, NULL,
                    0, 'Berkas buram', 'storage/uploads/documents/test_rej.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmt->execute(['code' => $codeRej, 'dt_id' => $docTypeId, 'req_id' => $signer1Id, 'req_id2' => $signer1Id]);
            $docRejId = (int) $stmt->fetchColumn();
            $createdDocIds[] = $docRejId;

            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, role_type, role_label, approver_user_id, action_type, status, rejection_reason, action_at
                ) VALUES (:doc_id, 0, 'staff_tu', 'Admin Prodi', :uid, 'verify', 'rejected', 'Berkas buram', NOW())
            ")->execute(['doc_id' => $docRejId, 'uid' => $staffId]);

            $detailRej = $archiveModel->getDetail($docRejId);
            $this->assertTrue($detailRej !== null, 'Detail dokumen ditolak TU harus ditemukan.');
            $tuStep = null;
            foreach ($detailRej['timeline'] as $t) {
                if (($t['title'] ?? '') === 'Diperiksa TU') {
                    $tuStep = $t;
                    break;
                }
            }
            $this->assertTrue(
                $tuStep !== null && ($tuStep['status'] ?? '') === 'rejected',
                'Langkah Diperiksa TU yang ditolak harus berstatus rejected di linimasa laci. Aktual: ' . json_encode($tuStep)
            );
            $this->assertTrue(
                !str_contains((string) ($detailRej['creator_role'] ?? ''), 'JTIK') && !str_contains((string) ($detailRej['creator_role'] ?? ''), 'TI'),
                'creator_role tidak boleh memakai fallback unit hardcoded (JTIK/TI) saat academic_unit_code NULL. Aktual: ' . (string) ($detailRej['creator_role'] ?? '')
            );

            // Case B: Multi-signer waiting_signature dengan 2 langkah sign pending -> hanya 1 langkah 'current'
            $codeWait = 'TEST-ARC-WAIT-' . random_int(10000, 99999);
            $stmtWait = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Surat 2 Signer Pending Issue 04', 'Uji', 'pejabat', 'waiting_signature',
                    :staff_id, 'dosen', :req_id, 1,
                    1, 'storage/uploads/documents/test_wait.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtWait->execute(['code' => $codeWait, 'dt_id' => $docTypeId, 'staff_id' => $staffId, 'req_id' => $signer1Id]);
            $docWaitId = (int) $stmtWait->fetchColumn();
            $createdDocIds[] = $docWaitId;

            $insStep = $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, role_type, role_label, approver_user_id, action_type, status
                ) VALUES (:doc_id, :ord, 'penandatangan', :label, :uid, 'sign', 'pending')
            ");
            $insStep->execute(['doc_id' => $docWaitId, 'ord' => 1, 'label' => 'Kaprodi', 'uid' => $signer1Id]);
            $insStep->execute(['doc_id' => $docWaitId, 'ord' => 2, 'label' => 'Ketua Jurusan', 'uid' => $signer2Id]);

            $detailWait = $archiveModel->getDetail($docWaitId);
            $this->assertTrue($detailWait !== null, 'Detail dokumen waiting_signature harus ditemukan.');
            $currentSteps = array_filter($detailWait['timeline'], static fn(array $t): bool => ($t['status'] ?? '') === 'current');
            $this->assertTrue(
                count($currentSteps) === 1,
                'Linimasa laci hanya boleh menandai tepat 1 langkah aktif (current_step), aktual: ' . count($currentSteps)
            );

            // Case C: Dokumen ditarik oleh Staff TU -> cancelled_by harus Staff TU (bukan pemohon)
            $codeWdr = 'TEST-ARC-WDR-' . random_int(10000, 99999);
            $stmtWdr = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, rejection_reason, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Surat Ditarik TU Issue 04', 'Uji', 'pejabat', 'withdrawn',
                    :staff_id, 'dosen', :req_id, 1,
                    1, 'Ditarik karena kesalahan draft', 'storage/uploads/documents/test_wdr.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtWdr->execute(['code' => $codeWdr, 'dt_id' => $docTypeId, 'staff_id' => $staffId, 'req_id' => $signer1Id]);
            $docWdrId = (int) $stmtWdr->fetchColumn();
            $createdDocIds[] = $docWdrId;

            $detailWdr = $archiveModel->getDetail($docWdrId);
            $this->assertTrue($detailWdr !== null, 'Detail dokumen ditarik harus ditemukan.');
            $this->assertTrue(
                (string) ($detailWdr['cancelled_by'] ?? '') === $staffName,
                "cancelled_by pada dokumen withdrawn harus menampilkan aktor penarikan Staff TU ({$staffName}), bukan pemohon. Aktual: " . var_export($detailWdr['cancelled_by'] ?? null, true)
            );
        } finally {
            foreach ($createdDocIds as $did) {
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $did]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $did]);
            }
        }
    }

    /**
     * Jenis dokumen nonaktif yang masih memiliki dokumen di arsip tetap dapat difilter,
     * dan endpoint drawer Arsip dengan ID > INT32 wajib mengembalikan 404.
     */
    public function testArchiveInactiveDocumentTypeRemainsFilterableAndOutOfRangeInt32Returns404(): void {
        $archiveModel = new Archive();
        $lecturerId = (int) $this->db->query("SELECT user_id FROM lecturers ORDER BY id ASC LIMIT 1")->fetchColumn();
        $inactiveTypeId = 0;
        $docId = 0;
        try {
            $code = 'TST-INACT-' . random_int(1000, 9999);
            $stmt = $this->db->prepare("
                INSERT INTO document_types (name, code, category, functional_category, review_scope, academic_unit_id, is_active)
                VALUES ('Surat Nonaktif Arsip Issue 04', :code, 'pejabat', 'Umum', 'jurusan', 1, 0)
                RETURNING id
            ");
            $stmt->execute(['code' => $code]);
            $inactiveTypeId = (int) $stmt->fetchColumn();

            $docCode = 'TEST-ARC-INA-' . random_int(10000, 99999);
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Arsip Jenis Nonaktif Issue 04', 'Uji', 'pejabat', 'signed',
                    2, 'dosen', :req_id, 1,
                    1, 'storage/uploads/documents/test_ina.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtDoc->execute(['code' => $docCode, 'dt_id' => $inactiveTypeId, 'req_id' => $lecturerId]);
            $docId = (int) $stmtDoc->fetchColumn();

            $unitScope = ['unit_type' => 'jurusan', 'unit_id' => 1, 'jurusan_id' => 1];
            $filterTypes = $archiveModel->getFilterDocumentTypes([1, 2], $unitScope);
            $filterIds = array_column($filterTypes, 'id');
            $this->assertTrue(
                in_array($inactiveTypeId, $filterIds, true),
                'getFilterDocumentTypes() harus menyertakan jenis dokumen nonaktif yang memiliki dokumen pada Buku Besar Arsip.'
            );

            // ID di luar INT32 harus mengembalikan null dari getDetail() dan HTTP 404 dari drawer()
            $this->assertTrue(
                $archiveModel->getDetail('9999999999999') === null,
                'Archive::getDetail() dengan ID > INT32 harus mengembalikan null.'
            );

            $isolated = IsolatedPhpRunner::run(<<<'PHP'
\App\Helpers\Session::set('user_id', 2);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);
register_shutdown_function(function () {
    echo "\nSTATUS:" . http_response_code();
});
$controller = new \App\Controllers\Staff\ArchiveController();
$res = new \Core\Response();
$controller->drawer(new \Core\Request(), $res, '9999999999999');
PHP);
            $this->assertTrue(
                $isolated['code'] === 0 && str_contains($isolated['stdout'], 'STATUS:404'),
                "ArchiveController::drawer() dengan ID > INT32 harus mengembalikan HTTP 404. Actual: {$isolated['stdout']} | {$isolated['stderr']}"
            );
        } finally {
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
            if ($inactiveTypeId > 0) {
                $this->db->prepare("DELETE FROM document_types WHERE id = :id")->execute(['id' => $inactiveTypeId]);
            }
        }
    }

    /**
     * Berkas database/plpgsql.sql hanya boleh memiliki tepat satu definisi view v_buku_besar_arsip.
     */
    public function testPlpgsqlHasSingleArchiveViewDefinition(): void {
        $sql = file_get_contents(BASE_PATH . '/database/plpgsql.sql');
        $this->assertTrue(is_string($sql) && $sql !== '', 'database/plpgsql.sql tidak dapat dibaca.');
        $matches = preg_match_all('/CREATE\s+(?:OR\s+REPLACE\s+)?VIEW\s+v_buku_besar_arsip\b/i', $sql);
        $this->assertTrue(
            $matches === 1,
            "database/plpgsql.sql harus memiliki tepat 1 definisi CREATE VIEW v_buku_besar_arsip, ditemukan: {$matches}."
        );
    }

    /**
     * Log Aktivitas Staff TU:
     * - Peristiwa self_sign disembunyikan sepenuhnya (ADR-0015).
     * - Dokumen unit_internal milik Staff TU Prodi tampil pada /staff/logs.
     */
    public function testActivityLogsHideSelfSignAndIncludeProdiUnitInternal(): void {
        $auditModel = new AuditLog();
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $prodiStaff = $this->db->query("
            SELECT s.user_id, s.academic_unit_id, au.parent_id AS jurusan_id
            FROM staff s
            JOIN users u ON s.user_id = u.id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND au.type = 'prodi'
            ORDER BY s.user_id ASC LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($prodiStaff), 'Fixture Staff TU Prodi tidak ditemukan.');

        $prodiStaffId = (int) $prodiStaff['user_id'];
        $prodiUnitId = (int) $prodiStaff['academic_unit_id'];
        $jurusanId = (int) $prodiStaff['jurusan_id'];
        $unitScope = [
            'unit_id'        => $prodiUnitId,
            'unit_type'      => 'prodi',
            'jurusan_id'     => $jurusanId,
            'viewer_user_id' => $prodiStaffId,
        ];

        $selfSignMarker = 'TEST-SELF-SIGN-I04-' . random_int(10000, 99999);
        $internalCode = 'TEST-INT-I04-' . random_int(10000, 99999);
        $docId = 0;

        try {
            // 1. Insert log self_sign (harus disembunyikan sepenuhnya di /staff/logs)
            $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, academic_unit_id, created_at)
                VALUES (:uid, NULL, 'self_sign', :desc, :unit_id, NOW())
            ")->execute([
                'uid'     => $prodiStaffId,
                'desc'    => "Tanda tangan mandiri privat {$selfSignMarker}",
                'unit_id' => $prodiUnitId,
            ]);

            $resSelf = $auditModel->getFilteredLogs([
                'tab'       => 'aktivitas',
                'subtab'    => 'semua',
                'search'    => $selfSignMarker,
                'periode'   => '30',
                'pelaku'    => 'all',
                'page'      => 1,
                'perPage'   => 10,
                'unitScope' => $unitScope,
            ]);
            $this->assertTrue(
                (int) $resSelf['totalFiltered'] === 0,
                'Log aktivitas self_sign wajib disembunyikan sepenuhnya dari /staff/logs (ADR-0015).'
            );

            // 2. Dokumen unit_internal milik Staff TU Prodi (applicant_academic_unit_id = jurusan_id per ADR-0013)
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Surat Internal Prodi Issue 04', 'Internal', 'pejabat', 'in_verification',
                    :uid, 'unit_internal', NULL, :jur_id,
                    1, 'storage/uploads/documents/test_int.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtDoc->execute([
                'code'   => $internalCode,
                'dt_id'  => $docTypeId,
                'uid'    => $prodiStaffId,
                'jur_id' => $jurusanId,
            ]);
            $docId = (int) $stmtDoc->fetchColumn();

            $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, academic_unit_id, created_at)
                VALUES (:uid, :doc_id, 'CREATE_SUBMISSION_ON_BEHALF', :desc, :unit_id, NOW())
            ")->execute([
                'uid'     => $prodiStaffId,
                'doc_id'  => $docId,
                'desc'    => "Pengajuan unit_internal {$internalCode}",
                'unit_id' => $prodiUnitId,
            ]);

            $resInt = $auditModel->getFilteredLogs([
                'tab'       => 'aktivitas',
                'subtab'    => 'semua',
                'search'    => $internalCode,
                'periode'   => '30',
                'pelaku'    => 'all',
                'page'      => 1,
                'perPage'   => 10,
                'unitScope' => $unitScope,
            ]);
            $this->assertTrue(
                (int) $resInt['totalFiltered'] >= 1,
                'Dokumen unit_internal milik Staff TU Prodi wajib tampil pada /staff/logs.'
            );
        } finally {
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        }
    }

    /**
     * Log Aktivitas:
     * - UPDATE_FLOW -> "Mengubah Alur" (bukan "Meneruskan"), REJECT_LECTURER_REQUEST -> "Menolak Permintaan".
     * - Tab Pengaturan memakai ILIKE sehingga action uppercase (mis. UPLOAD_TEMPLATE) ikut terhitung & tampil.
     * - Filter pelaku memakai user_id.
     * - Format waktu akurat dalam WIB (Asia/Jakarta).
     */
    public function testActivityLogsActionLabelsSettingsIlikeActorByUserIdAndWibTimezone(): void {
        // 1. Pemetaan label aksi
        $flowMap = AuditLog::mapAction('UPDATE_FLOW');
        $this->assertTrue(
            strtolower((string) $flowMap['label']) === 'mengubah alur',
            'UPDATE_FLOW harus terpetakan ke label "Mengubah Alur", aktual: ' . (string) $flowMap['label']
        );

        $rejMap = AuditLog::mapAction('REJECT_LECTURER_REQUEST');
        $this->assertTrue(
            strtolower((string) $rejMap['label']) === 'menolak permintaan' && (string) $rejMap['class'] === 'badge-reject',
            'REJECT_LECTURER_REQUEST harus terpetakan dengan label "Menolak Permintaan" & badge-reject. Aktual: ' . json_encode($rejMap)
        );

        // 2. WIB timezone (Asia/Jakarta): 2026-08-17 00:30:00+00:00 (UTC) harus menjadi 07.30 WIB pada 17 Agustus 2026
        $wib = AuditLog::formatIndonesianDate('2026-08-17T00:30:00+00:00');
        $this->assertTrue(
            $wib['date'] === '17 Agustus 2026' && $wib['time'] === '07.30',
            'formatIndonesianDate() harus mengonversi waktu secara akurat ke WIB (Asia/Jakarta). Aktual: ' . json_encode($wib)
        );

        // 3. Pengaturan ILIKE & filter pelaku pakai user_id
        $auditModel = new AuditLog();
        $staffRow = $this->db->query("
            SELECT s.user_id, s.academic_unit_id, au.type AS unit_type, COALESCE(au.parent_id, au.id) AS jurusan_id
            FROM staff s
            JOIN users u ON s.user_id = u.id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1
            ORDER BY s.user_id ASC LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($staffRow), 'Fixture staff tidak ditemukan.');

        $staffUid = (int) $staffRow['user_id'];
        $unitScope = [
            'unit_id'        => (int) $staffRow['academic_unit_id'],
            'unit_type'      => (string) $staffRow['unit_type'],
            'jurusan_id'     => (int) $staffRow['jurusan_id'],
            'viewer_user_id' => $staffUid,
        ];

        $marker = 'TEST-TPL-ILIKE-' . random_int(10000, 99999);
        $this->db->prepare("
            INSERT INTO audit_logs (user_id, document_id, action, description, academic_unit_id, created_at)
            VALUES (:uid, NULL, 'UPLOAD_TEMPLATE', :desc, :unit_id, NOW())
        ")->execute([
            'uid'     => $staffUid,
            'desc'    => "Unggah template baru {$marker}",
            'unit_id' => (int) $staffRow['academic_unit_id'],
        ]);

        $resPengaturan = $auditModel->getFilteredLogs([
            'tab'       => 'pengaturan',
            'subtab'    => '',
            'search'    => $marker,
            'periode'   => '30',
            'pelaku'    => (string) $staffUid,
            'page'      => 1,
            'perPage'   => 10,
            'unitScope' => $unitScope,
        ]);
        $this->assertTrue(
            (int) $resPengaturan['totalFiltered'] >= 1,
            'Tab Pengaturan harus memakai ILIKE (menangkap UPLOAD_TEMPLATE) dan mendukung filter pelaku berbasis user_id.'
        );

        $actors = $auditModel->getDistinctActors($unitScope);
        $hasUserIdField = false;
        foreach ($actors as $act) {
            if (isset($act['user_id']) && (int) $act['user_id'] === $staffUid) {
                $hasUserIdField = true;
                break;
            }
        }
        $this->assertTrue(
            $hasUserIdField,
            'getDistinctActors() harus menyertakan user_id untuk setiap pelaku.'
        );

        // 4. Filter pelaku numerik > INT32 tidak boleh memicu SQLSTATE[22003] (harus aman mengembalikan 0 baris)
        $resOverflow = $auditModel->getFilteredLogs([
            'tab'       => 'aktivitas',
            'subtab'    => 'semua',
            'search'    => '',
            'periode'   => '30',
            'pelaku'    => '9999999999999',
            'page'      => 1,
            'perPage'   => 10,
            'unitScope' => $unitScope,
        ]);
        $this->assertTrue(
            (int) $resOverflow['totalFiltered'] === 0,
            'Filter pelaku numerik > INT32 harus aman mengembalikan 0 baris tanpa galat integer out-of-range.'
        );
    }

    /**
     * Log Aktivitas:
     * - Tautan "Buka Dokumen" (doc_url) hanya diarahkan ke URL sah sesuai lingkup ADR-0018 (bukan 403).
     * - Perpindahan tab utama pada view mempertahankan parameter periode.
     */
    public function testActivityLogsAdr0018SafeDocUrlAndTabPreservesPeriode(): void {
        $auditModel = new AuditLog();

        // Cari Staff TU Jurusan
        $jurStaff = $this->db->query("
            SELECT s.user_id, s.academic_unit_id
            FROM staff s
            JOIN users u ON s.user_id = u.id
            JOIN academic_units au ON s.academic_unit_id = au.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND au.type = 'jurusan'
            ORDER BY s.user_id ASC LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $prodiUnit = $this->db->prepare("
            SELECT id FROM academic_units WHERE type = 'prodi' AND parent_id = :jid ORDER BY id ASC LIMIT 1
        ");
        $this->assertTrue(is_array($jurStaff), 'Fixture Staff TU Jurusan tidak ditemukan.');
        $jurUid = (int) $jurStaff['user_id'];
        $jurUnitId = (int) $jurStaff['academic_unit_id'];

        $prodiUnit->execute(['jid' => $jurUnitId]);
        $prodiUnitId = (int) $prodiUnit->fetchColumn();
        $prodiDocTypeId = (int) $this->db->query("
            SELECT id FROM document_types WHERE category = 'pejabat' AND review_scope = 'prodi' AND is_active = 1 ORDER BY id ASC LIMIT 1
        ")->fetchColumn();
        $studentUid = (int) $this->db->query("SELECT user_id FROM students WHERE academic_unit_id = {$prodiUnitId} ORDER BY id ASC LIMIT 1")->fetchColumn();

        $this->assertTrue($prodiUnitId > 0 && $prodiDocTypeId > 0 && $studentUid > 0, 'Fixture prodi/student tidak lengkap.');

        $unitScope = [
            'unit_id'        => $jurUnitId,
            'unit_type'      => 'jurusan',
            'jurusan_id'     => $jurUnitId,
            'viewer_user_id' => $jurUid,
        ];

        $queueCode = 'TEST-Q403-' . random_int(10000, 99999);
        $docId = 0;
        try {
            // Dokumen antrean berlingkup prodi (status checking_staff): Staff TU Jurusan dilarang membuka /staff/queue/detail/{id} (ADR-0018 -> 403)
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, document_type_id, title, subject, route_type, status,
                    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                    current_step, file_path, created_at, updated_at
                ) VALUES (
                    :code, :dt_id, 'Antrean Prodi ADR0018 Issue 04', 'Uji', 'pejabat', 'checking_staff',
                    :stu_uid, 'mahasiswa', :stu_uid2, :prodi_id,
                    0, 'storage/uploads/documents/test_q403.pdf', NOW(), NOW()
                ) RETURNING id
            ");
            $stmtDoc->execute([
                'code'     => $queueCode,
                'dt_id'    => $prodiDocTypeId,
                'stu_uid'  => $studentUid,
                'stu_uid2' => $studentUid,
                'prodi_id' => $prodiUnitId,
            ]);
            $docId = (int) $stmtDoc->fetchColumn();

            $this->db->prepare("
                INSERT INTO audit_logs (user_id, document_id, action, description, academic_unit_id, created_at)
                VALUES (:uid, :doc_id, 'SUBMIT_DOCUMENT', :desc, :unit_id, NOW())
            ")->execute([
                'uid'     => $studentUid,
                'doc_id'  => $docId,
                'desc'    => "Pengajuan prodi {$queueCode}",
                'unit_id' => $prodiUnitId,
            ]);

            $res = $auditModel->getFilteredLogs([
                'tab'       => 'aktivitas',
                'subtab'    => 'semua',
                'search'    => $queueCode,
                'periode'   => '30',
                'pelaku'    => 'all',
                'page'      => 1,
                'perPage'   => 10,
                'unitScope' => $unitScope,
            ]);
            $this->assertTrue(count($res['logs']) >= 1, 'Log dokumen antrean prodi harus ditemukan pada cakupan jurusan.');
            $logRow = $res['logs'][0];

            $this->assertTrue(
                array_key_exists('doc_url', $logRow) && $logRow['doc_url'] === null,
                'doc_url untuk dokumen antrean prodi (checking_staff) saat dilihat Staff TU Jurusan harus null agar tidak mengarah ke 403 (ADR-0018). Aktual: ' . var_export($logRow['doc_url'] ?? 'MISSING', true)
            );
        } finally {
            if ($docId > 0) {
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        }

        // Cek view activity-logs/index.php: tab utama mempertahankan periode & dropdown pelaku memakai user_id & JS memakai log.doc_url
        $renderLogs = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/activity-logs/index.php';
            return ob_get_clean() ?: '';
        };
        $html = $renderLogs([
            'tab'                      => 'aktivitas',
            'subtab'                   => 'semua',
            'search'                   => '',
            'periode'                  => '90',
            'pelaku'                   => '2',
            'badgeCounts'              => ['aktivitas' => 1, 'alur' => 0, 'dosen' => 0, 'pengaturan' => 0],
            'subfilterCountsAktivitas' => ['semua' => 1, 'pemeriksaan' => 1, 'pengajuan' => 0, 'nomor' => 0, 'alur' => 0],
            'subfilterCountsAlur'      => ['per_dokumen' => 0, 'alur_default' => 0],
            'logs'                     => [],
            'totalFiltered'            => 0,
            'currentPage'              => 1,
            'totalPages'               => 1,
            'perPage'                  => 7,
            'startRow'                 => 0,
            'endRow'                   => 0,
            'staffRoleBadge'           => 'Staff TU Jurusan TIK',
            'unitName'                 => 'Jurusan TIK',
            'pelakuList'               => [['user_id' => 2, 'name' => 'Staff TU', 'role_label' => 'Staff TU Jurusan']],
        ]);

        $this->assertTrue(
            str_contains($html, '/staff/logs?tab=alur&periode=90') && str_contains($html, '/staff/logs?tab=pengaturan&periode=90'),
            'Tautan perpindahan tab utama pada /staff/logs harus mempertahankan parameter periode.'
        );
        $this->assertTrue(
            str_contains($html, 'value="2" selected'),
            'Dropdown filter pelaku harus menggunakan user_id sebagai value option.'
        );
        $this->assertTrue(
            str_contains($html, 'log.doc_url'),
            'Modal detail log harus menggunakan log.doc_url tervalidasi (bukan hardcoded /staff/queue/detail/ + doc_id).'
        );
    }
}
