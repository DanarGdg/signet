<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

class StaffPermintaanDosenDetailProtectionAndPolishTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];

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
            'testControllerRejectStoresDitolakAndDetailViewHasCleanCopy',
            'testDiprosesWithActiveLinkedDocumentHidesActionsAndBlocksSendAndReject',
            'testCrossUnitBannerAppearsOnlyWhenTargetUnitDiffersFromStaffUnit',
            'testDetailPolishHidesSlugsJurusanJurusanCountdownRepetitionAndFixesBaruStepperAndIndoDate',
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
        TestDbCleanup::runInMaintenance($this->db, function (PDO $db): void {
            if (!empty($this->createdRequestIds)) {
                $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $stmtCodes = $db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
                $stmtCodes->execute($this->createdRequestIds);
                foreach ($stmtCodes->fetchAll(PDO::FETCH_COLUMN) as $code) {
                    if (is_string($code) && $code !== '') {
                        $db->prepare("DELETE FROM notifications WHERE message LIKE ?")->execute(["%{$code}%"]);
                        $db->prepare("DELETE FROM audit_logs WHERE description LIKE ?")->execute(["%{$code}%"]);
                    }
                }
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                TestDbCleanup::deleteDocuments($db, $this->createdDocIds);
                $this->createdDocIds = [];
            }
        });
    }

    private function insertTempTicket(array $overrides = []): int {
        $code = $overrides['request_code'] ?? ('PMT-TEST-06-' . bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                activity_date, needed_by, directed_to, target_academic_unit_id,
                signer_role, requester_note, status, is_sent_without_official,
                related_document_id, sent_file_path, sent_file_name, sent_file_size,
                sent_at, sent_note, cancel_reason, created_at, updated_at
            ) VALUES (
                :code, :title, :doc_type_id, :doc_type_category,
                :requester_id, :assigned_staff_id, :target_recipient, :purpose,
                :activity_date, :needed_by, :directed_to, :target_academic_unit_id,
                :signer_role, :requester_note, :status, :is_sent_without_official,
                :related_document_id, :sent_file_path, :sent_file_name, :sent_file_size,
                :sent_at, :sent_note, :cancel_reason, :created_at, :updated_at
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'                     => $code,
            'title'                    => $overrides['title'] ?? 'Surat Pengantar Uji Issue 06',
            'doc_type_id'              => $overrides['document_type_id'] ?? 1,
            'doc_type_category'        => $overrides['document_type_category'] ?? 'pejabat',
            'requester_id'             => $overrides['requester_id'] ?? 7,
            'assigned_staff_id'        => $overrides['assigned_staff_id'] ?? null,
            'target_recipient'         => $overrides['target_recipient'] ?? 'Mitra Uji',
            'purpose'                  => $overrides['purpose'] ?? 'Keperluan uji integrasi',
            'activity_date'            => $overrides['activity_date'] ?? null,
            'needed_by'                => $overrides['needed_by'] ?? date('Y-m-d', strtotime('+5 days')),
            'directed_to'              => $overrides['directed_to'] ?? 'Staff TU Program Studi Teknik Informatika',
            'target_academic_unit_id'  => $overrides['target_academic_unit_id'] ?? 2,
            'signer_role'              => $overrides['signer_role'] ?? 'Kajur',
            'requester_note'           => $overrides['requester_note'] ?? null,
            'status'                   => $overrides['status'] ?? 'baru',
            'is_sent_without_official' => $overrides['is_sent_without_official'] ?? 0,
            'related_document_id'      => $overrides['related_document_id'] ?? null,
            'sent_file_path'           => $overrides['sent_file_path'] ?? null,
            'sent_file_name'           => $overrides['sent_file_name'] ?? null,
            'sent_file_size'           => $overrides['sent_file_size'] ?? null,
            'sent_at'                  => $overrides['sent_at'] ?? null,
            'sent_note'                => $overrides['sent_note'] ?? null,
            'cancel_reason'            => $overrides['cancel_reason'] ?? null,
            'created_at'               => $overrides['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at'               => $overrides['updated_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    private function runControllerGetDetail(int $staffUserId, int $ticketId): string {
        $php = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test'];
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen/{$ticketId}';
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
\$ctrl = new \\App\\Controllers\\Staff\\PermintaanDosenController();
ob_start();
\$ctrl->detail(\$req, \$res, '{$ticketId}');
\$html = ob_get_clean();
echo \$html;
PHP;
        $res = IsolatedPhpRunner::run($php);
        $this->assertTrue($res['code'] === 0, 'Isolated GET detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    private function runControllerReject(int $staffUserId, int $ticketId, string $reason): array {
        $reasonVar = var_export($reason, true);
        $php = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test'];
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen/{$ticketId}/reject';
\$_POST = ['reason' => {$reasonVar}];
register_shutdown_function(static function (): void {
    echo 'FLASH:' . json_encode(\$_SESSION['flash'] ?? null);
});
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
\$ctrl = new \\App\\Controllers\\Staff\\PermintaanDosenController();
try {
    \$ctrl->reject(\$req, \$res, '{$ticketId}');
} catch (\\Throwable \$e) {
    echo 'ERR:' . \$e->getMessage();
}
echo 'FLASH:' . json_encode(\$_SESSION['flash'] ?? null);
PHP;
        return IsolatedPhpRunner::run($php);
    }

    private function insertTempDocument(string $status = 'in_verification'): int {
        $code = 'PGJ-TEST-06-' . bin2hex(random_bytes(3));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dokumen Resmi Uji 06', 1, 2,
                'dosen', 7, 1,
                'pejabat', :status, 1
            )
            RETURNING id
        ");
        $stmt->execute(['code' => $code, 'status' => $status]);
        $docId = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $docId;
        return $docId;
    }

    private function runControllerSendWithValidPdf(int $staffUserId, int $ticketId): array {
        $tmpPdf = sys_get_temp_dir() . '/test_send_06_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($tmpPdf, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        $tmpPdfVar = var_export($tmpPdf, true);
        $php = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test'];
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen/{$ticketId}/send';
\$_POST = ['note' => 'Uji kirim langsung'];
\$_FILES = [
    'sent_file' => [
        'name'     => 'hasil.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$tmpPdfVar},
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize({$tmpPdfVar}),
    ],
];
register_shutdown_function(static function (): void {
    echo 'FLASH:' . json_encode(\$_SESSION['flash'] ?? null);
});
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
\$ctrl = new \\App\\Controllers\\Staff\\PermintaanDosenController();
try {
    \$ctrl->send(\$req, \$res, '{$ticketId}');
} catch (\\Throwable \$e) {
    echo 'ERR:' . \$e->getMessage();
}
echo 'FLASH:' . json_encode(\$_SESSION['flash'] ?? null);
PHP;
        try {
            return IsolatedPhpRunner::run($php);
        } finally {
            @unlink($tmpPdf);
        }
    }

    public function testControllerRejectStoresDitolakAndDetailViewHasCleanCopy(): void {
        $ticketId = $this->insertTempTicket([
            'status'                  => 'baru',
            'target_academic_unit_id' => 2,
        ]);

        // 1. Cek halaman detail sebelum ditolak tidak memuat istilah lama
        $htmlBefore = $this->runControllerGetDetail(2, $ticketId);
        $this->assertTrue(!str_contains($htmlBefore, 'Tolak & Alihkan'), 'Modal tidak boleh menampilkan tombol "Tolak & Alihkan".');
        $this->assertTrue(!str_contains($htmlBefore, 'Tolak &amp; Alihkan'), 'Modal tidak boleh menampilkan tombol "Tolak & Alihkan".');
        $this->assertTrue(!str_contains($htmlBefore, 'dialihkan statusnya menjadi ditolak'), 'Modal tidak boleh memuat frasa "dialihkan statusnya menjadi ditolak".');
        $this->assertTrue(!str_contains($htmlBefore, 'in-app'), 'Modal tidak boleh memuat jargon "in-app".');
        $this->assertTrue(!str_contains($htmlBefore, 'Permintaan tiket'), 'Modal tidak boleh memuat istilah non-glossary "Permintaan tiket".');
        $this->assertTrue(str_contains($htmlBefore, 'Tiket Permintaan Dosen <strong>'), 'Modal harus menggunakan istilah baku "Tiket Permintaan Dosen".');
        $this->assertTrue(str_contains($htmlBefore, 'Tolak Permintaan'), 'Modal harus menampilkan tombol "Tolak Permintaan".');
        $this->assertTrue(str_contains($htmlBefore, 'notifikasi di sistem'), 'Modal harus menggunakan frasa "notifikasi di sistem".');

        // 2. Jalankan aksi reject lewat controller boundary
        $reason = 'Lampiran undangan resmi belum dilampirkan.';
        $this->runControllerReject(2, $ticketId, $reason);

        $row = $this->db->query("SELECT status, assigned_staff_id, cancel_reason FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($row['status'] === 'ditolak', 'Status setelah ditolak harus "ditolak", ditemukan: ' . ($row['status'] ?? 'null'));
        $this->assertTrue((int) ($row['assigned_staff_id'] ?? 0) === 2, 'assigned_staff_id harus tersimpan sebagai 2.');
        $this->assertTrue(str_contains((string) ($row['cancel_reason'] ?? ''), $reason), 'Alasan penolakan harus tersimpan.');

        // 3. Cek halaman detail setelah ditolak menampilkan status Ditolak dan bebas istilah Dialihkan
        $htmlAfter = $this->runControllerGetDetail(2, $ticketId);
        $this->assertTrue(str_contains($htmlAfter, 'Ditolak'), 'Halaman detail setelah ditolak harus menampilkan badge/status Ditolak.');
        $this->assertTrue(!str_contains($htmlAfter, 'Dialihkan'), 'Halaman detail setelah ditolak tidak boleh menampilkan kata "Dialihkan".');
    }

    public function testDiprosesWithActiveLinkedDocumentHidesActionsAndBlocksSendAndReject(): void {
        $docId = $this->insertTempDocument('in_verification');
        $ticketId = $this->insertTempTicket([
            'status'                  => 'diproses',
            'assigned_staff_id'       => 2,
            'related_document_id'     => $docId,
            'target_academic_unit_id' => 2,
        ]);

        // 1. UI: panel Tindakan (Buat Surat, Kirim Langsung, Tolak Permintaan) harus disembunyikan dan diganti ringkasan + tautan ke dokumen resmi
        $html = $this->runControllerGetDetail(2, $ticketId);
        $this->assertTrue(!str_contains($html, 'Buat Surat'), 'Panel Tindakan (Buat Surat) harus disembunyikan saat diproses dengan dokumen resmi aktif.');
        $this->assertTrue(!str_contains($html, 'Kirim Langsung ke Dosen'), 'Tombol Kirim Langsung ke Dosen harus disembunyikan saat diproses dengan dokumen resmi aktif.');
        $this->assertTrue(!str_contains($html, 'openRejectModal()'), 'Tombol Tolak Permintaan harus disembunyikan saat diproses dengan dokumen resmi aktif.');
        $this->assertTrue(str_contains($html, '/staff/pengajuan/' . $docId), 'Halaman detail harus menampilkan tautan langsung ke detail dokumen resmi terkait.');

        // 2. Backend reject() harus menolak mutasi
        $rejectRes = $this->runControllerReject(2, $ticketId, 'Mencoba menolak saat dokumen resmi aktif');
        $this->assertTrue(str_contains($rejectRes['stdout'], 'danger'), 'Controller reject() harus mengembalikan flash danger saat dokumen resmi aktif.');
        $rowAfterReject = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($rowAfterReject['status'] === 'diproses', 'Status tiket tidak boleh berubah setelah reject() ditolak guard.');

        // 3. Backend send() harus menolak mutasi
        $sendRes = $this->runControllerSendWithValidPdf(2, $ticketId);
        $this->assertTrue(str_contains($sendRes['stdout'], 'danger'), 'Controller send() harus mengembalikan flash danger saat dokumen resmi aktif.');
        $rowAfterSend = $this->db->query("SELECT status FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue($rowAfterSend['status'] === 'diproses', 'Status tiket tidak boleh berubah setelah send() ditolak guard.');

        // 4. Model-level guard juga harus menolak sendDirectly & rejectRequest secara langsung
        $model = new PermintaanDosen();
        $this->assertTrue(
            $model->sendDirectly($ticketId, ['file_name' => 'x.pdf', 'file_path' => 'uploads/x.pdf', 'file_size' => 100], 2) === false,
            'PermintaanDosen::sendDirectly() harus mengembalikan false jika tiket memiliki dokumen resmi aktif.'
        );
        $this->assertTrue(
            $model->rejectRequest($ticketId, 'Alasan paksa', 2) === false,
            'PermintaanDosen::rejectRequest() harus mengembalikan false jika tiket memiliki dokumen resmi aktif.'
        );
    }

    public function testCrossUnitBannerAppearsOnlyWhenTargetUnitDiffersFromStaffUnit(): void {
        // 1. Tiket untuk Unit 1 (JTIK) dibuka oleh Staff TU Prodi TI (user 2, unit 2)
        $crossTicketId = $this->insertTempTicket([
            'status'                  => 'baru',
            'target_academic_unit_id' => 1,
            'directed_to'             => 'Staff TU Jurusan Teknik Informatika dan Komputer',
        ]);

        $crossHtml = $this->runControllerGetDetail(2, $crossTicketId);
        $this->assertTrue(str_contains($crossHtml, 'data-cross-unit-banner="1"'), 'Banner penanda lintas-unit harus muncul saat target_academic_unit_id berbeda dari unit Staff TU.');
        $this->assertTrue(str_contains($crossHtml, 'Jurusan Teknik Informatika dan Komputer'), 'Banner lintas-unit harus menyebutkan unit tujuan tiket.');
        $this->assertTrue(str_contains($crossHtml, 'Buat Surat'), 'Penanganan tiket lintas-unit dalam satu jurusan induk harus tetap diizinkan.');

        // 2. Tiket untuk Unit 2 (TI) dibuka oleh Staff TU Prodi TI (user 2, unit 2) -> banner tidak boleh muncul
        $sameTicketId = $this->insertTempTicket([
            'status'                  => 'baru',
            'target_academic_unit_id' => 2,
            'directed_to'             => 'Staff TU Program Studi Teknik Informatika',
        ]);

        $sameHtml = $this->runControllerGetDetail(2, $sameTicketId);
        $this->assertTrue(!str_contains($sameHtml, 'data-cross-unit-banner="1"'), 'Banner lintas-unit tidak boleh muncul untuk tiket milik unit Staff TU sendiri.');
    }

    public function testDetailPolishHidesSlugsJurusanJurusanCountdownRepetitionAndFixesBaruStepperAndIndoDate(): void {
        // 1. Tiket baru dengan slug enum mentah dan typo "Jurusan Jurusan"
        $baruId = $this->insertTempTicket([
            'status'                 => 'baru',
            'document_type_category' => 'tanda_tangan_mandiri',
            'directed_to'            => 'Staff TU Jurusan Jurusan Teknik Informatika dan Komputer',
            'needed_by'              => date('Y-m-d', strtotime('+4 days')),
        ]);

        $baruHtml = $this->runControllerGetDetail(2, $baruId);
        $this->assertTrue(!str_contains($baruHtml, 'tanda_tangan_mandiri'), 'Detail HTML tidak boleh menampilkan slug enum mentah tanda_tangan_mandiri.');
        $this->assertTrue(!str_contains($baruHtml, 'langsung_dosen'), 'Detail HTML tidak boleh menampilkan slug enum mentah langsung_dosen.');
        $this->assertTrue(!str_contains($baruHtml, 'Jurusan Jurusan'), 'Detail HTML tidak boleh mengulang kata "Jurusan Jurusan".');
        $this->assertTrue(str_contains($baruHtml, '4 hari lagi'), 'Tiket aktif (baru) tetap menampilkan hitung mundur tenggat.');
        // Pada status baru, indikator aktif (#F59E0B dot) tidak boleh menyala pada tahap Diproses TU
        $this->assertTrue(
            !str_contains($baruHtml, 'data-step-diproses-active="1"') && !str_contains($baruHtml, 'background: #F59E0B;'),
            'Stepper status pada tiket baru tidak boleh menyalakan indikator aktif pada tahap Diproses TU.'
        );

        // 1b. Data historis dengan prefiks "Admin Jurusan Jurusan ..." juga tidak boleh menggandakan kata Jurusan
        $adminDupId = $this->insertTempTicket([
            'status'      => 'baru',
            'directed_to' => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
        ]);
        $adminDupHtml = $this->runControllerGetDetail(2, $adminDupId);
        $this->assertTrue(!str_contains($adminDupHtml, 'Jurusan Jurusan'), 'Detail HTML tidak boleh mengulang kata "Jurusan Jurusan" pada prefiks Admin.');
        $this->assertTrue(str_contains($adminDupHtml, 'Admin Jurusan Teknik Informatika dan Komputer'), 'Detail HTML harus menormalisasi "Admin Jurusan Jurusan ..." menjadi "Admin Jurusan ...".');

        // 2. Tiket selesai kirim langsung: hitung mundur disembunyikan, dan tidak ada pengulangan 3 kartu (Surat terkait disembunyikan)
        $selesaiDirectId = $this->insertTempTicket([
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'assigned_staff_id'        => 2,
            'sent_file_name'           => 'Surat_Hasil_Uji.pdf',
            'sent_file_path'           => 'uploads/permintaan_dosen/selesai/Surat_Hasil_Uji.pdf',
            'sent_at'                  => '2026-12-05 10:00:00',
            'needed_by'                => date('Y-m-d', strtotime('+5 days')),
        ]);

        $selesaiDirectHtml = $this->runControllerGetDetail(2, $selesaiDirectId);
        $this->assertTrue(!str_contains($selesaiDirectHtml, 'hari lagi'), 'Hitung mundur harus disembunyikan pada tiket berstatus final (selesai).');
        $this->assertTrue(str_contains($selesaiDirectHtml, 'Surat terkirim'), 'Kartu Surat terkirim harus tampil pada tiket selesai kirim langsung.');
        $this->assertTrue(!str_contains($selesaiDirectHtml, 'Tidak ada pengajuan resmi terkait.'), 'Sidebar kanan tidak boleh mengulang penjelasan kirim langsung di kartu Surat terkait.');

        // 3. Tiket selesai via dokumen resmi: tanggal selesai harus berbahasa Indonesia (Desember, bukan December)
        $docId = $this->insertTempDocument('signed');
        $selesaiOfficialId = $this->insertTempTicket([
            'status'              => 'selesai',
            'assigned_staff_id'   => 2,
            'related_document_id' => $docId,
            'needed_by'           => date('Y-m-d', strtotime('+5 days')),
            'updated_at'          => '2026-12-05 14:30:00',
        ]);

        $selesaiOfficialHtml = $this->runControllerGetDetail(2, $selesaiOfficialId);
        $this->assertTrue(!str_contains($selesaiOfficialHtml, 'December'), 'Format bulan pada timeline selesai harus berbahasa Indonesia, bukan December.');
        $this->assertTrue(str_contains($selesaiOfficialHtml, '5 Desember 2026'), 'Format tanggal selesai harus menggunakan Bahasa Indonesia (5 Desember 2026).');
        $this->assertTrue(!str_contains($selesaiOfficialHtml, 'hari lagi'), 'Hitung mundur harus disembunyikan pada tiket selesai.');
    }
}
