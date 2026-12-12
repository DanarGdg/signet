<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\PengajuanSayaController;
use App\Helpers\Session;
use App\Services\DocumentWorkflow;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Tiket 04:
 * Revisi In-Place & Penarikan pada Pengajuan Saya serta Perbaikan Pengajuan Massal.
 */
class StaffPengajuanSayaRevisionWithdrawAndBatchTest {
    private PDO $db;
    private ?int $maxAuditLogIdBeforeMethod = null;
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocTypeIds = [];
    /** @var int[] */
    private array $createdTemplateIds = [];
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
            'testInPlaceRevisionCyclePreservesSubmissionCodeAndLecturerRequestLink',
            'testPengajuanSayaSeparatesRevisionNeededFromTerminalRejectedStatus',
            'testWithdrawLocksSignaturesCancelsAllPendingStepsNotifiesApproverAndRevertsLecturerTicket',
            'testBatchResultLinksAuditFlagAndUnitScopedMarkerValidation',
        ];

        foreach ($methods as $method) {
            $this->maxAuditLogIdBeforeMethod = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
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
                $reqMarks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$reqMarks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$reqMarks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                $docMarks = implode(',', array_fill(0, count($this->createdDocIds), '?'));
                $stmtPaths = $db->prepare("SELECT file_path FROM document_versions WHERE document_id IN ({$docMarks})");
                $stmtPaths->execute($this->createdDocIds);
                foreach ($stmtPaths->fetchAll(PDO::FETCH_COLUMN) as $relPath) {
                    if (is_string($relPath) && str_contains($relPath, 'storage/uploads/documents/')) {
                        $this->trackStoredRelativeFile($relPath);
                    }
                }
                TestDbCleanup::deleteDocuments($db, $this->createdDocIds);
                $this->createdDocIds = [];
            }

            if (!empty($this->createdTemplateIds)) {
                $tplMarks = implode(',', array_fill(0, count($this->createdTemplateIds), '?'));
                $db->prepare("DELETE FROM document_template_versions WHERE template_id IN ({$tplMarks})")->execute($this->createdTemplateIds);
                $db->prepare("DELETE FROM document_templates WHERE id IN ({$tplMarks})")->execute($this->createdTemplateIds);
                $this->createdTemplateIds = [];
            }

            if (!empty($this->createdDocTypeIds)) {
                $dtMarks = implode(',', array_fill(0, count($this->createdDocTypeIds), '?'));
                $db->prepare("DELETE FROM approval_routes WHERE document_type_id IN ({$dtMarks})")->execute($this->createdDocTypeIds);
                $db->prepare("DELETE FROM document_types WHERE id IN ({$dtMarks})")->execute($this->createdDocTypeIds);
                $this->createdDocTypeIds = [];
            }

            if ($this->maxAuditLogIdBeforeMethod !== null) {
                $db->prepare('DELETE FROM audit_logs WHERE id > ?')->execute([$this->maxAuditLogIdBeforeMethod]);
                $this->maxAuditLogIdBeforeMethod = null;
            }
        });

        foreach (array_unique($this->createdFiles) as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdFiles = [];
    }

    private function trackStoredRelativeFile(string $relativePath): void {
        $clean = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            return;
        }
        $this->createdFiles[] = BASE_PATH . '/' . $clean;
        $this->createdFiles[] = BASE_PATH . '/public/' . $clean;
    }

    private function createLinkedLecturerRequest(int $docId, int $requesterId, int $staffUserId, int $docTypeId): int {
        $code = 'PMT-T04-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                status, related_document_id, created_at, updated_at
            ) VALUES (
                :code, 'Tiket Uji Tiket 04', :dt_id, 'pejabat',
                :req_id, :staff_id, 'Tujuan Uji', 'Keperluan pengujian integrasi',
                'diproses', :doc_id, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'     => $code,
            'dt_id'    => $docTypeId,
            'req_id'   => $requesterId,
            'staff_id' => $staffUserId,
            'doc_id'   => $docId,
        ]);
        $reqId = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $reqId;
        return $reqId;
    }

    private function renderDetailHtml(int $docId, int $staffUserId): string {
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = [];
\$_POST = [];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\PengajuanSayaController();
ob_start();
\$controller->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
echo ob_get_clean();
PHP, '.tmp_pengajuan_detail_');

        if ($res['code'] !== 0) {
            throw new RuntimeException("PengajuanSayaController::detail gagal (exit {$res['code']}): {$res['stderr']}");
        }
        return $res['stdout'];
    }

    private function renderPerluRevisiTabHtml(int $staffUserId, string $search = ''): string {
        $searchExport = var_export($search, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => {$searchExport}];
\$_POST = [];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\PengajuanSayaController();
ob_start();
\$controller->revision(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_pengajuan_revisi_tab_');

        if ($res['code'] !== 0) {
            throw new RuntimeException("PengajuanSayaController::revision gagal (exit {$res['code']}): {$res['stderr']}");
        }
        return $res['stdout'];
    }

    /**
     * Menjalankan server PHP built-in sementara untuk menguji unggahan multipart HTTP nyata.
     *
     * @return array{proc: resource, base_url: string}
     */
    private function startEphemeralServer(): array {
        $sock = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if (!is_resource($sock)) {
            throw new RuntimeException("Gagal mengalokasikan port loopback: {$errstr}");
        }
        $name = (string) stream_socket_get_name($sock, false);
        fclose($sock);
        $parts = explode(':', $name);
        $port = (int) end($parts);

        $nullDevice = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $cmd = sprintf('php -S 127.0.0.1:%d -t %s', $port, escapeshellarg(BASE_PATH . '/public'));
        $descriptors = [
            0 => ['file', $nullDevice, 'r'],
            1 => ['file', $nullDevice, 'w'],
            2 => ['file', $nullDevice, 'w'],
        ];
        $proc = proc_open($cmd, $descriptors, $pipes, BASE_PATH, null, ['bypass_shell' => true]);
        if (!is_resource($proc)) {
            throw new RuntimeException('Gagal menjalankan server PHP sementara.');
        }

        $deadline = microtime(true) + 5.0;
        $ready = false;
        while (microtime(true) < $deadline) {
            $fp = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.2);
            if ($fp) {
                fclose($fp);
                $ready = true;
                break;
            }
            usleep(100000);
        }

        if (!$ready) {
            $this->stopEphemeralServer(['proc' => $proc]);
            throw new RuntimeException("Server PHP sementara gagal siap pada port {$port}.");
        }

        return [
            'proc'     => $proc,
            'base_url' => "http://127.0.0.1:{$port}",
        ];
    }

    private function stopEphemeralServer(array $server): void {
        if (!isset($server['proc']) || !is_resource($server['proc'])) {
            return;
        }
        $status = proc_get_status($server['proc']);
        $pid = (int) ($status['pid'] ?? 0);
        if (DIRECTORY_SEPARATOR === '\\' && $pid > 0) {
            @exec("taskkill /F /T /PID {$pid} >NUL 2>&1");
        }
        @proc_terminate($server['proc']);
        @proc_close($server['proc']);
    }

    /**
     * Login ke server sementara dan kembalikan session ID + CSRF token.
     *
     * @return array{session_id: string, csrf_token: string}
     */
    private function httpLogin(string $baseUrl, string $email, string $password): array {
        $ch = curl_init($baseUrl . '/login');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $loginPage = (string) curl_exec($ch);
        curl_close($ch);

        preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $loginPage, $sm);
        $sessId = (string) ($sm[1] ?? '');
        preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $loginPage, $m);
        $csrf = (string) ($m[1] ?? '');
        $this->assertTrue($csrf !== '' && $sessId !== '', 'Gagal membaca sesi/CSRF token dari halaman /login.');

        $ch2 = curl_init($baseUrl . '/login');
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'identifier'  => $email,
                'password'    => $password,
                '_csrf_token' => $csrf,
            ]),
            CURLOPT_COOKIE         => "PHPSESSID={$sessId}",
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER         => true,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $loginResp = (string) curl_exec($ch2);
        $httpCode = (int) curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);

        if (preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', $loginResp, $sm2)) {
            $sessId = (string) $sm2[1];
        }

        $this->assertTrue(
            $httpCode === 302 && !preg_match('/^Location:\s*.*\/login\r?$/im', $loginResp),
            "Login Staff TU ({$email}) harus berhasil (bukan redirect ke /login), didapat HTTP {$httpCode}: " . substr($loginResp, 0, 400)
        );

        // Ambil halaman pengajuan untuk mendapatkan CSRF token sesi aktif
        $ch3 = curl_init($baseUrl . '/staff/pengajuan-saya/perlu-revisi');
        curl_setopt_array($ch3, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIE         => "PHPSESSID={$sessId}",
            CURLOPT_TIMEOUT        => 8,
        ]);
        $dashHtml = (string) curl_exec($ch3);
        curl_close($ch3);
        if (preg_match('/name="csrf-token"\s+content="([^"]+)"/i', $dashHtml, $m2)
            || preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', $dashHtml, $m2)) {
            $csrf = (string) $m2[1];
        }

        return ['session_id' => $sessId, 'csrf_token' => $csrf];
    }

    /**
     * Slice 1 (ADR-0020): Penolakan permanen pada dokumen buatan Staff TU yang tertaut
     * ke Tiket Permintaan Dosen mengunci dokumen sebagai `rejected`, mengembalikan tiket ke `baru`
     * (`related_document_id = NULL`), dan mengirim notifikasi ke pemohon & Staff TU pembuat.
     */
    public function testInPlaceRevisionCyclePreservesSubmissionCodeAndLecturerRequestLink(): void {
        $staffUserId = 1002; // Staff TU Prodi TI
        $kaprodiUserId = 3;
        $kajurUserId = 4;

        $subCode = 'PGJ-T04-REJ-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Surat Tugas Dosen Uji Penolakan Permanen',
                'document_type_id'           => 2,
                'created_by'                 => $staffUserId,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $kaprodiUserId,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $kaprodiUserId,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => $kajurUserId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $staffUserId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            3146
        );
        $this->createdDocIds[] = $docId;

        // Tautkan dokumen resmi ke tiket permintaan dosen (diproses)
        $ticketId = $this->createLinkedLecturerRequest($docId, $kaprodiUserId, $staffUserId, 2);

        // Pejabat (Kaprodi) menolak dokumen secara permanen
        DocumentWorkflow::rejectDocument($docId, $kaprodiUserId, 'Kop surat tidak sesuai format.', 1);

        $docRow = $this->db->query("SELECT status, rejection_reason FROM documents WHERE id = {$docId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(($docRow['status'] ?? '') === 'rejected', 'Status dokumen harus menjadi rejected permanen.');

        // Langkah tersisa (step 2) tetap pending di DB
        $step2Status = (string) $this->db->query("SELECT status FROM document_approval_steps WHERE document_id = {$docId} AND step_order = 2")->fetchColumn();
        $this->assertTrue($step2Status === 'pending', 'Langkah tersisa step 2 harus tetap pending di DB.');

        // Tiket Permintaan Dosen kembali ke baru & related_document_id = NULL
        $ticketRow = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            ($ticketRow['status'] ?? '') === 'baru' && $ticketRow['related_document_id'] === null,
            'Penolakan permanen harus mengembalikan Tiket Permintaan Dosen tertaut ke status baru dan melepas related_document_id.'
        );

        // Notifikasi terkirim ke Staff TU pembuat (created_by)
        $staffNotif = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$staffUserId}")->fetchColumn();
        $this->assertTrue($staffNotif >= 1, 'Staff TU pembuat dokumen harus menerima notifikasi saat dokumen ditolak permanen oleh pejabat.');

        // Detail Pengajuan Saya menampilkan Ditolak Permanen + Ajukan Baru tanpa modal revisi in-place
        $detailHtml = $this->renderDetailHtml($docId, $staffUserId);
        $this->assertTrue(str_contains($detailHtml, 'Ditolak Permanen'), 'Detail Pengajuan Saya harus menampilkan badge Ditolak Permanen.');
        $this->assertTrue(str_contains($detailHtml, 'Ajukan Baru'), 'Detail Pengajuan Saya harus menyediakan tombol Ajukan Baru.');
        $this->assertTrue(!str_contains($detailHtml, 'modal-revisi-pengajuan'), 'Detail Pengajuan Saya tidak boleh lagi merender modal revisi in-place.');
    }

    /**
     * Slice 2 (ADR-0020): Tab Ditolak pada Pengajuan Saya hanya merender dokumen rejected permanen
     * tanpa tombol/endpoint unggah ulang in-place.
     */
    public function testPengajuanSayaSeparatesRevisionNeededFromTerminalRejectedStatus(): void {
        $staffUserId = 1002;
        $kajurUserId = 4;
        $prefix = 'T04SEP_' . strtoupper(bin2hex(random_bytes(3))) . '_';

        $rejDocId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => 'PGJ-T04-B-' . strtoupper(bin2hex(random_bytes(3))),
                'title'                      => $prefix . 'Dokumen_Ditolak_Permanen',
                'document_type_id'           => 2,
                'created_by'                 => $staffUserId,
                'applicant_type'             => 'unit_internal',
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => $kajurUserId,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Kajur',
                'action_type'      => 'sign',
            ]],
            $staffUserId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            3146
        );
        $this->createdDocIds[] = $rejDocId;
        DocumentWorkflow::rejectDocument($rejDocId, $kajurUserId, 'Kegiatan tidak memenuhi syarat pengesahan.', 1);

        $model = new \App\Models\StaffSubmission();
        $rejDetail = $model->findSubmissionDetail($rejDocId, $staffUserId);
        $this->assertTrue($rejDetail !== null && $rejDetail['status'] === 'ditolak' && $rejDetail['raw_status'] === 'rejected', 'Dokumen rejected harus dipetakan ke view status ditolak.');
        $this->assertTrue($model->findResubmissionSource($rejDocId, $staffUserId) !== null, 'findResubmissionSource harus mendukung prefill Ajukan Baru (?from=) dari dokumen rejected.');

        // Fallback alasan saat NULL
        $this->db->prepare("UPDATE documents SET rejection_reason = NULL WHERE id = ?")->execute([$rejDocId]);
        $this->db->prepare("UPDATE document_approval_steps SET rejection_reason = NULL WHERE document_id = ? AND step_order = 1")->execute([$rejDocId]);
        $rejEmptyDetail = $model->findSubmissionDetail($rejDocId, $staffUserId);
        $this->assertTrue(
            $rejEmptyDetail !== null && ($rejEmptyDetail['rejected']['reason'] ?? '') === 'Pengajuan ditolak secara permanen.',
            'Fallback alasan dokumen rejected terminal dengan step alasan kosong harus "Pengajuan ditolak secara permanen.", didapat: ' . (string) ($rejEmptyDetail['rejected']['reason'] ?? '')
        );
        $this->db->prepare("UPDATE documents SET rejection_reason = 'Kegiatan tidak memenuhi syarat pengesahan.' WHERE id = ?")->execute([$rejDocId]);
        $this->db->prepare("UPDATE document_approval_steps SET rejection_reason = 'Kegiatan tidak memenuhi syarat pengesahan.' WHERE document_id = ? AND step_order = 1")->execute([$rejDocId]);

        // Detail view dokumen rejected
        $rejHtml = $this->renderDetailHtml($rejDocId, $staffUserId);
        $rejPagePos = strpos($rejHtml, '<div class="spd-page">');
        $this->assertTrue($rejPagePos !== false, 'Kontainer utama .spd-page harus terender pada detail Pengajuan Saya.');
        $rejPageHtml = substr($rejHtml, (int) $rejPagePos);
        $this->assertTrue(str_contains($rejPageHtml, 'Ditolak Permanen'), 'Detail dokumen rejected harus menampilkan status Ditolak Permanen.');
        $this->assertTrue(stripos($rejPageHtml, 'perlu revisi') === false, 'Detail dokumen rejected tidak boleh mengandung label "Perlu revisi".');
        $this->assertTrue(!str_contains($rejPageHtml, 'Unggah Ulang'), 'Detail dokumen rejected tidak boleh menampilkan tombol Unggah Ulang.');
        $this->assertTrue(!str_contains($rejPageHtml, 'Unggah Perbaikan'), 'Detail dokumen rejected tidak boleh menampilkan tombol Unggah Perbaikan.');
        $this->assertTrue(!str_contains($rejPageHtml, 'modal-revisi-pengajuan'), 'Detail dokumen rejected tidak boleh merender modal revisi.');

        // Halaman daftar tab ditolak
        $listHtmlRej = $this->renderPerluRevisiTabHtml($staffUserId, $prefix . 'Dokumen_Ditolak_Permanen');
        $this->assertTrue(str_contains($listHtmlRej, 'Pengajuan Saya Ditolak'), 'Judul halaman harus "Pengajuan Saya Ditolak".');
        $this->assertTrue(str_contains($listHtmlRej, 'Ditolak Permanen'), 'Kartu daftar untuk dokumen rejected harus berbadge Ditolak Permanen.');
        $this->assertTrue(str_contains($listHtmlRej, 'Ajukan Baru'), 'Kartu daftar untuk dokumen rejected harus menyediakan tautan Ajukan Baru.');
        $this->assertTrue(!str_contains($listHtmlRej, 'Unggah Perbaikan'), 'Kartu daftar tidak boleh lagi menampilkan tombol Unggah Perbaikan.');

        // Endpoint/metode revisi in-place telah dihapus
        $this->assertTrue(!method_exists(DocumentWorkflow::class, 'resubmitByStaffCreator'), 'DocumentWorkflow::resubmitByStaffCreator harus dihapus sesuai ADR-0020.');
        $this->assertTrue(!method_exists(PengajuanSayaController::class, 'submitRevision'), 'PengajuanSayaController::submitRevision harus dihapus sesuai ADR-0020.');
    }

    /**
     * Slice 3: Penarikan dokumen transaksional (FOR UPDATE lock check terhadap tanda tangan/persetujuan,
     * pembatalan seluruh tahapan pending termasuk dosen, notifikasi pejabat aktif, & sinkronisasi tiket permintaan dosen).
     */
    public function testWithdrawLocksSignaturesCancelsAllPendingStepsNotifiesApproverAndRevertsLecturerTicket(): void {
        $staffUserId = 1002;
        $otherStaffUserId = 1001;
        $kaprodiUserId = 3;
        $kajurUserId = 4;

        // Skenario A: Penarikan sukses dengan 2 langkah dosen pending & tertaut ke permintaan_dosen
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => 'PGJ-T04-WDR-' . strtoupper(bin2hex(random_bytes(4))),
                'title'                      => 'Surat Uji Penarikan Transaksional',
                'document_type_id'           => 2,
                'created_by'                 => $staffUserId,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => $kaprodiUserId,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $kaprodiUserId,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => $kajurUserId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $staffUserId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            3146
        );
        $this->createdDocIds[] = $docId;
        $ticketId = $this->createLinkedLecturerRequest($docId, $kaprodiUserId, $staffUserId, 2);

        // Non-pembuat ditolak
        $nonOwnerBlocked = false;
        try {
            DocumentWorkflow::withdraw($docId, $otherStaffUserId, 'Coba tarik milik orang lain');
        } catch (RuntimeException $e) {
            $nonOwnerBlocked = true;
        }
        $this->assertTrue($nonOwnerBlocked, 'DocumentWorkflow::withdraw harus menolak pengguna selain pembuat dokumen.');

        $notifBefore = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$kaprodiUserId}")->fetchColumn();
        $reason = 'Nomor kegiatan salah, perlu dibuat ulang.';
        DocumentWorkflow::withdraw($docId, $staffUserId, $reason);

        $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
        $this->assertTrue($docStatus === 'withdrawn', "Status dokumen setelah penarikan harus 'withdrawn', didapat '{$docStatus}'.");

        // Tahapan yang belum tercapai tetap berstatus 'pending' (tidak diubah ke 'rejected') agar tidak mengotori riwayat Dosen
        $rejectedSteps = (int) $this->db->query("SELECT COUNT(*) FROM document_approval_steps WHERE document_id = {$docId} AND status = 'rejected'")->fetchColumn();
        $this->assertTrue($rejectedSteps === 0, "Penarikan dokumen tidak boleh mengubah langkah persetujuan menjadi 'rejected' (ditemukan: {$rejectedSteps}).");
        $pendingSteps = (int) $this->db->query("SELECT COUNT(*) FROM document_approval_steps WHERE document_id = {$docId} AND status = 'pending'")->fetchColumn();
        $this->assertTrue($pendingSteps > 0, "Langkah persetujuan yang belum tercapai harus tetap 'pending' setelah penarikan.");

        // Pejabat aktif (Kaprodi) menerima notifikasi in-app penarikan
        $notifAfter = (int) $this->db->query("SELECT COUNT(*) FROM notifications WHERE document_id = {$docId} AND user_id = {$kaprodiUserId}")->fetchColumn();
        $this->assertTrue($notifAfter > $notifBefore, 'Pejabat aktif yang sedang memproses dokumen wajib menerima notifikasi in-app saat dokumen ditarik.');

        // Tiket permintaan dosen terkait kembali ke status 'baru' dan related_document_id dilepas
        $ticketRow = $this->db->query("SELECT status, related_document_id FROM permintaan_dosen WHERE id = {$ticketId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            $ticketRow['status'] === 'baru' && $ticketRow['related_document_id'] === null,
            'Tiket permintaan_dosen terkait harus dikembalikan ke status baru dengan related_document_id = NULL saat dokumen ditarik. Dapat: ' . json_encode($ticketRow)
        );

        // Skenario B: Race condition / keberadaan tanda tangan di dalam transaksi FOR UPDATE harus memblokir penarikan
        $signedStepDocId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => 'PGJ-T04-SIG-' . strtoupper(bin2hex(random_bytes(4))),
                'title'                      => 'Surat Uji Blokir Penarikan Sudah TTD',
                'document_type_id'           => 2,
                'created_by'                 => $staffUserId,
                'applicant_type'             => 'unit_internal',
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 2,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => $kaprodiUserId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'sign',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => $kajurUserId,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                ],
            ],
            $staffUserId,
            'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            3146
        );
        $this->createdDocIds[] = $signedStepDocId;

        // Simulasikan tanda tangan sudah masuk pada tabel signatures (mis. race condition sebelum step di-read ulang)
        $step1Id = (int) $this->db->query("SELECT id FROM document_approval_steps WHERE document_id = {$signedStepDocId} AND step_order = 1")->fetchColumn();
        $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at)
            VALUES (:doc_id, :uid, :step_id, 'digital', :hash, NOW())
        ")->execute([
            'doc_id'  => $signedStepDocId,
            'uid'     => $kaprodiUserId,
            'step_id' => $step1Id,
            'hash'    => hash('sha256', 't04-race-sig'),
        ]);

        // DocumentWorkflow::withdraw() wajib menolak di dalam kunci FOR UPDATE
        $sigBlocked = false;
        try {
            DocumentWorkflow::withdraw($signedStepDocId, $staffUserId, 'Coba tarik saat sudah ada tanda tangan');
        } catch (RuntimeException $e) {
            $sigBlocked = true;
        }
        $this->assertTrue($sigBlocked, 'DocumentWorkflow::withdraw harus menolak penarikan ketika sudah ada rekaman tanda tangan pada dokumen.');
        $statusStillWaiting = (string) $this->db->query("SELECT status FROM documents WHERE id = {$signedStepDocId}")->fetchColumn();
        $this->assertTrue($statusStillWaiting === 'waiting_signature', 'Status dokumen bertanda tangan tidak boleh berubah menjadi withdrawn.');

        // PengajuanSayaController::withdraw() juga harus menolak dengan flash danger & tidak mengubah status
        $resCtrlWdr = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['reason' => 'Coba tarik via controller saat sudah ada TTD'];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$controller = new \\App\\Controllers\\Staff\\PengajuanSayaController();
\$controller->withdraw(new \\Core\\Request(), new \\Core\\Response(), '{$signedStepDocId}');
PHP, '.tmp_pengajuan_wdr_sig_');

        $wdrFlash = (string) (json_decode(trim($resCtrlWdr['stdout']), true)['danger'] ?? '');
        $this->assertTrue(
            str_contains(strtolower($wdrFlash), 'ditandatangani'),
            'PengajuanSayaController::withdraw harus menolak dengan pesan flash tanda tangan. Dapat: ' . $resCtrlWdr['stdout']
        );
        $statusAfterCtrl = (string) $this->db->query("SELECT status FROM documents WHERE id = {$signedStepDocId}")->fetchColumn();
        $this->assertTrue($statusAfterCtrl === 'waiting_signature', 'Controller withdraw tidak boleh mengubah status dokumen yang sudah ditandatangani.');
    }

    /**
     * Slice 4: Pengajuan Massal — CTA halaman hasil mengarah ke Pengajuan Saya + detail per baris,
     * transaksi luar menyetel flag audit (0 duplikat DB_INSERT_DOCUMENT), dan validasi penanda
     * meneruskan academicUnitId target serta menghormati requires_letter_number.
     */
    public function testBatchResultLinksAuditFlagAndUnitScopedMarkerValidation(): void {
        // 1. Halaman hasil (result.php) menautkan CTA ke /staff/pengajuan-saya/dalam-proses dan kode baris ke /staff/pengajuan/{id}
        $batchResult = [
            'batch_id'           => 'BATCH-20261206-1200',
            'doc_type_name'      => 'Surat Keterangan Mahasiswa Aktif',
            'total_submitted'    => 1,
            'submitted_at'       => '06 Des 2026, 12:00 WIB',
            'documents'          => [[
                'id'              => 9876,
                'submission_code' => 'PGJ-2026-9876',
                'title'           => 'Surat Keterangan Mahasiswa Aktif',
                'fileName'        => '4332301001_Ahmad_Rizki.pdf',
                'studentName'     => 'Ahmad Rizki',
                'nim'             => '4332301001',
                'targetSigner'    => 'Kajur JTIK',
                'status'          => 'waiting_signature',
                'createdAt'       => '06 Des 2026, 12:00 WIB',
            ]],
            'excluded_documents' => [],
        ];
        ob_start();
        include BASE_PATH . '/app/Views/staff/batch-submission/result.php';
        $resultHtml = (string) ob_get_clean();

        $this->assertTrue(
            str_contains($resultHtml, '/staff/pengajuan-saya/dalam-proses'),
            'Tombol CTA halaman hasil Pengajuan Massal harus mengarah ke /staff/pengajuan-saya/dalam-proses.'
        );
        $this->assertTrue(
            !str_contains($resultHtml, '/staff/queue/in-progress'),
            'Halaman hasil Pengajuan Massal tidak boleh lagi menautkan ke /staff/queue/in-progress.'
        );
        $this->assertTrue(
            str_contains($resultHtml, '/staff/pengajuan/9876'),
            'Kode pengajuan per baris pada hasil Pengajuan Massal harus menautkan ke /staff/pengajuan/{id}.'
        );

        // 2. Transaksi luar BatchSubmissionController::upload() menyetel signet.audit_logged = 1 (0 duplikat DB_INSERT_DOCUMENT)
        $batchController = new \App\Controllers\Staff\BatchSubmissionController();
        $staffModel = new \App\Models\StaffSubmission();
        $tiCtx = $staffModel->staffContext(1002);
        $this->assertTrue($tiCtx !== null, 'Konteks Staff TU Prodi TI (1002) harus tersedia.');
        $student = $staffModel->findStudentByNim('4332301001', $tiCtx['student_unit_ids']);
        $this->assertTrue($student !== null, 'Mahasiswa TI (4332301001) harus tersedia.');
        $positions = [];
        foreach ($staffModel->positionsFor($tiCtx['jurusan_unit_ids']) as $pos) {
            $positions[(int) $pos['id']] = $pos;
        }
        $this->assertTrue(isset($positions[2]), 'Posisi Kajur JTIK (id 2) harus tersedia.');
        $docTypeRow = $this->db->query("SELECT id, name, code, category, requires_letter_number FROM document_types WHERE id = 2 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($docTypeRow), 'Jenis dokumen id 2 harus tersedia.');

        $createdBatchDocs = $batchController->persistBatchDocuments(
            $this->db,
            1002,
            $docTypeRow,
            $positions,
            [[
                'file'        => ['name' => '4332301001_Ahmad_Rizki.pdf', 'size' => 3146],
                'student'     => $student,
                'nim'         => (string) $student['nim'],
                'route_steps' => [[
                    'step_order'       => 1,
                    'position_id'      => 2,
                    'approver_user_id' => (int) $positions[2]['holder_user_id'],
                    'role_type'        => 'penandatangan',
                    'role_label'       => (string) $positions[2]['short_role'],
                    'action_type'      => 'sign',
                ]],
            ]],
            static fn(array $file): array => [
                'success' => true,
                'path'    => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                'size'    => 3146,
            ]
        );
        $this->assertTrue(count($createdBatchDocs) === 1, 'persistBatchDocuments harus membuat 1 dokumen batch.');
        $batchDocId = (int) $createdBatchDocs[0]['id'];
        $this->createdDocIds[] = $batchDocId;

        $fallbackAuditCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$batchDocId} AND action = 'DB_INSERT_DOCUMENT'")->fetchColumn();
        $submitAuditCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$batchDocId} AND action = 'SUBMIT_DOCUMENT'")->fetchColumn();
        $this->assertTrue(
            $fallbackAuditCount === 0,
            "Transaksi luar pengajuan massal tidak boleh memicu baris duplikat DB_INSERT_DOCUMENT (ditemukan: {$fallbackAuditCount})."
        );
        $this->assertTrue(
            $submitAuditCount === 1,
            "Pengajuan massal harus mencatat tepat 1 baris SUBMIT_DOCUMENT per dokumen (ditemukan: {$submitAuditCount})."
        );

        // 3. Validasi penanda meneruskan academicUnitId target & menghormati requires_letter_number = 0
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $stmtDt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES (:name, :code, 'pejabat', 'jurusan', 1, :req_num, 'Uji Tiket 04 Batch Markers', 1)
            RETURNING id
        ");
        $stmtDt->execute([
            'name'    => "Surat Tanpa Nomor Uji {$suffix}",
            'code'    => "T04-NONUM-{$suffix}",
            'req_num' => 0,
        ]);
        $noNumTypeId = (int) $stmtDt->fetchColumn();
        $this->createdDocTypeIds[] = $noNumTypeId;

        // Buat 2 template aktif pada unit berbeda (Prodi TI unit 2 vs Prodi RKS unit 5) untuk jenis dokumen yang sama
        $insertTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
            VALUES (:dt_id, :unit_id, :name, 'Uji unit marker', 'storage/templates/template_surat_aktif.pdf', 1, 1001, NOW())
            RETURNING id
        ");
        $insertTplVer = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, file_size_kb, system_placeholders, is_active, uploaded_by, created_at)
            VALUES (:tpl_id, 'v1.0', 1, 'storage/templates/template_surat_aktif.pdf', 3, :placeholders, 1, 1001, NOW())
        ");

        // Template Prodi TI (unit 2)
        $insertTpl->execute(['dt_id' => $noNumTypeId, 'unit_id' => 2, 'name' => "Template TI {$suffix}"]);
        $tplTiId = (int) $insertTpl->fetchColumn();
        $this->createdTemplateIds[] = $tplTiId;
        $insertTplVer->execute(['tpl_id' => $tplTiId, 'placeholders' => json_encode(['{{qr_verifikasi}}', '{{marker_khusus_ti}}'])]);

        // Template Prodi RKS (unit 5) — dibuat lebih baru agar ORDER BY created_at DESC tanpa unit filter akan salah memilih RKS!
        $insertTpl->execute(['dt_id' => $noNumTypeId, 'unit_id' => 5, 'name' => "Template RKS {$suffix}"]);
        $tplRksId = (int) $insertTpl->fetchColumn();
        $this->createdTemplateIds[] = $tplRksId;
        $insertTplVer->execute(['tpl_id' => $tplRksId, 'placeholders' => json_encode(['{{qr_verifikasi}}', '{{marker_khusus_rks}}'])]);

        // Pastikan StaffSubmission::documentTypes() mengekspos requires_letter_number
        $tiDocTypes = $staffModel->documentTypes($tiCtx['doc_type_unit_ids']);
        $foundNoNumType = null;
        foreach ($tiDocTypes as $t) {
            if ((int) $t['id'] === $noNumTypeId) {
                $foundNoNumType = $t;
                break;
            }
        }
        $this->assertTrue(
            $foundNoNumType !== null && array_key_exists('requires_letter_number', $foundNoNumType) && (int) $foundNoNumType['requires_letter_number'] === 0,
            'StaffSubmission::documentTypes() harus menyertakan kolom requires_letter_number (0 untuk jenis tanpa nomor surat).'
        );

        // Uji langsung melalui endpoint HTTP nyata POST /staff/batch/validate dengan berkas PDF nyata
        $jtikEmail = (string) $this->db->query("SELECT email FROM users WHERE id = 1001")->fetchColumn();
        $server = $this->startEphemeralServer();
        try {
            $session = $this->httpLogin($server['base_url'], $jtikEmail, 'password123');
            $validPdf = BASE_PATH . '/storage/templates/template_surat_aktif.pdf';

            $chVal = curl_init($server['base_url'] . '/staff/batch/validate');
            curl_setopt_array($chVal, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['X-Requested-With: XMLHttpRequest'],
                CURLOPT_POSTFIELDS     => [
                    '_csrf_token'      => $session['csrf_token'],
                    'document_type_id' => (string) $noNumTypeId,
                    'route_steps'      => json_encode([['position_id' => 2, 'action_type' => 'sign']]),
                    'documents_data'   => json_encode([
                        ['nim' => '4332301001', 'manual' => true], // Mahasiswa Prodi TI (unit 2)
                        ['nim' => '202400501',  'manual' => true], // Mahasiswa Prodi RKS (unit 5)
                    ]),
                    'documents[0]'     => new \CURLFile($validPdf, 'application/pdf', '4332301001_Mahasiswa_TI.pdf'),
                    'documents[1]'     => new \CURLFile($validPdf, 'application/pdf', '202400501_Mahasiswa_RKS.pdf'),
                ],
                CURLOPT_COOKIE         => 'PHPSESSID=' . $session['session_id'],
                CURLOPT_TIMEOUT        => 8,
            ]);
            $valBody = (string) curl_exec($chVal);
            curl_close($chVal);

            $valJson = json_decode($valBody, true);
            $this->assertTrue(
                is_array($valJson) && isset($valJson['files'][0]['expected_markers'], $valJson['files'][1]['expected_markers']),
                'POST /staff/batch/validate harus mengembalikan expected_markers untuk setiap berkas. Dapat: ' . substr($valBody, 0, 500)
            );

            $tiMarkers = (array) $valJson['files'][0]['expected_markers'];
            $rksMarkers = (array) $valJson['files'][1]['expected_markers'];

            $this->assertTrue(
                in_array('{{marker_khusus_ti}}', $tiMarkers, true) && !in_array('{{marker_khusus_rks}}', $tiMarkers, true),
                'Validasi batch untuk mahasiswa Prodi TI (unit 2) harus memakai penanda template unit TI, bukan RKS. Dapat: ' . json_encode($tiMarkers)
            );
            $this->assertTrue(
                in_array('{{marker_khusus_rks}}', $rksMarkers, true) && !in_array('{{marker_khusus_ti}}', $rksMarkers, true),
                'Validasi batch untuk mahasiswa Prodi RKS (unit 5) harus memakai penanda template unit RKS, bukan TI. Dapat: ' . json_encode($rksMarkers)
            );
            $this->assertTrue(
                !in_array('{{nomor_surat}}', $tiMarkers, true) && !in_array('{{nomor_surat}}', $rksMarkers, true),
                'Validasi batch tidak boleh men-hardcode wajib {{nomor_surat}} saat requires_letter_number = 0. Dapat TI: ' . json_encode($tiMarkers)
            );
            $this->assertTrue(
                in_array('{{qr_verifikasi}}', $tiMarkers, true) && in_array('{{ttd_1}}', $tiMarkers, true),
                'Validasi batch tetap mewajibkan {{qr_verifikasi}} dan penanda tanda tangan bernomor rute ({{ttd_1}}). Dapat: ' . json_encode($tiMarkers)
            );
        } finally {
            $this->stopEphemeralServer($server);
        }
    }
}
