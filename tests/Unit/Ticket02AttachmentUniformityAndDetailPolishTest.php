<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian integrasi Tiket 02:
 * - Penyeragaman tampilan Lampiran Permintaan Dosen (Detail Dosen, Detail Staff TU, Buat Surat Staff TU)
 * - Perilaku sembunyi/tampil baris opsional lama (Tanggal kegiatan & Usulan Penandatangan/Penandatangan)
 * - Stepper tahap 3 Staff TU (Surat diajukan) untuk dokumen aktif vs nonaktif
 * - Penguncian kontrol pemohon saat Buat Surat dari Tiket Permintaan Dosen
 */
class Ticket02AttachmentUniformityAndDetailPolishTest {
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

    /**
     * @return array<string, array{passed: bool, error: ?string}>
     */
    public function runAll(): array {
        $results = [];
        $methods = [
            'testAttachmentCardsAreUniformAcrossDosenDetailStaffDetailAndStaffCreate',
            'testOptionalLegacyRowsHiddenWhenEmptyAndShownWhenPopulated',
            'testStaffDetailStepperStep3ShowsActiveIndicatorAndCopyOnlyForActiveLinkedDocument',
            'testStaffCreateLocksApplicantControlsWhenOpenedFromTicketAndKeepsHiddenInputsSubmittable',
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

    private function assertFalse(bool $cond, string $message): void {
        if ($cond) {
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

    /**
     * @param array<string, mixed> $overrides
     */
    private function insertTempTicket(array $overrides = []): int {
        $code = $overrides['request_code'] ?? ('PMT-T02-' . strtoupper(bin2hex(random_bytes(3))));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                needed_by, directed_to, target_academic_unit_id, requester_note,
                status, is_sent_without_official, related_document_id,
                created_at, updated_at
            ) VALUES (
                :code, :title, :doc_type_id, :doc_type_category,
                :requester_id, :assigned_staff_id, :target_recipient, :purpose,
                :needed_by, :directed_to, :target_academic_unit_id, :requester_note,
                :status, :is_sent_without_official, :related_document_id,
                :created_at, :updated_at
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'                     => $code,
            'title'                    => $overrides['title'] ?? 'Surat Pengantar Uji Tiket 02',
            'doc_type_id'              => $overrides['document_type_id'] ?? 1,
            'doc_type_category'        => $overrides['document_type_category'] ?? 'pejabat',
            'requester_id'             => $overrides['requester_id'] ?? 7,
            'assigned_staff_id'        => $overrides['assigned_staff_id'] ?? null,
            'target_recipient'         => $overrides['target_recipient'] ?? 'Mitra Uji T02',
            'purpose'                  => $overrides['purpose'] ?? 'Keperluan uji penyeragaman lampiran Tiket 02',
            'needed_by'                => $overrides['needed_by'] ?? date('Y-m-d', strtotime('+5 days')),
            'directed_to'              => $overrides['directed_to'] ?? 'Staff TU Program Studi Teknik Informatika',
            'target_academic_unit_id'  => $overrides['target_academic_unit_id'] ?? 2,
            'requester_note'           => $overrides['requester_note'] ?? null,
            'status'                   => $overrides['status'] ?? 'baru',
            'is_sent_without_official' => $overrides['is_sent_without_official'] ?? 0,
            'related_document_id'      => $overrides['related_document_id'] ?? null,
            'created_at'               => $overrides['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at'               => $overrides['updated_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    private function insertTempAttachment(int $requestId, string $fileName, string $filePath, ?int $fileSize): int {
        $stmt = $this->db->prepare("
            INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size)
            VALUES (:request_id, :file_name, :file_path, :file_size)
            RETURNING id
        ");
        $stmt->execute([
            'request_id' => $requestId,
            'file_name'  => $fileName,
            'file_path'  => $filePath,
            'file_size'  => $fileSize,
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function renderDosenDetail(int $dosenUserId, int $ticketId): string {
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/dosen/minta-surat/{$ticketId}';
\\App\\Helpers\\Session::set('user_id', {$dosenUserId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenUserId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t02_dosen_detail_');
        $this->assertTrue($res['code'] === 0, 'Isolated GET dosen detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    private function renderStaffDetail(int $staffUserId, int $ticketId): string {
        $php = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test'];
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen/{$ticketId}';
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t02_staff_detail_');
        $this->assertTrue($res['code'] === 0, 'Isolated GET staff detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    private function renderStaffCreate(int $staffUserId, ?int $fromRequestId): string {
        $getAssign = $fromRequestId !== null ? "\$_GET = ['from_request' => '{$fromRequestId}'];" : "\$_GET = [];";
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
{$getAssign}
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t02_staff_create_');
        $this->assertTrue($res['code'] === 0, 'Isolated GET staff create gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    private function assertStandardAttachmentMarkup(string $html, string $screenName, string $expectedDownloadPrefix): void {
        // 1. Standardized attachment rows exist for all 4 files
        $this->assertTrue(
            substr_count($html, 'data-attachment-row="1"') >= 4,
            "{$screenName}: harus merender 4 baris lampiran standar (data-attachment-row=\"1\")."
        );

        // 2. Format badges with correct colors & uppercase labels + SVG document icon
        $this->assertTrue(
            (bool) preg_match('/data-attachment-badge="pdf"[^>]*background:\s*#FFF1F0[^>]*color:\s*#BA1A1A[^>]*>.*?<svg\b.*?>PDF<\/span>/is', $html),
            "{$screenName}: badge PDF harus berwarna merah (#FFF1F0/#BA1A1A) dengan ikon dokumen SVG dan label PDF."
        );
        $this->assertTrue(
            (bool) preg_match('/data-attachment-badge="xlsx"[^>]*background:\s*#ECF5EF[^>]*color:\s*#347554[^>]*>.*?<svg\b.*?>XLSX<\/span>/is', $html),
            "{$screenName}: badge XLSX harus berwarna hijau (#ECF5EF/#347554) dengan ikon dokumen SVG dan label XLSX."
        );
        $this->assertTrue(
            (bool) preg_match('/data-attachment-badge="docx"[^>]*background:\s*#EFF6FF[^>]*color:\s*#1D4ED8[^>]*>.*?<svg\b.*?>DOCX<\/span>/is', $html),
            "{$screenName}: badge DOCX harus berwarna biru (#EFF6FF/#1D4ED8) dengan ikon dokumen SVG dan label DOCX."
        );
        $this->assertTrue(
            (bool) preg_match('/data-attachment-badge="txt"[^>]*background:\s*#F1F5F9[^>]*color:\s*#475569[^>]*>.*?<svg\b.*?>TXT<\/span>/is', $html),
            "{$screenName}: badge format lain (TXT) harus memakai fallback netral (#F1F5F9/#475569) dengan ikon dokumen SVG dan label TXT."
        );

        // 3. Monospace filename + accurate sizes (small non-empty 400B -> 1 KB, NOT 0 KB; no fake 100 KB)
        $this->assertTrue(
            str_contains($html, "IBM Plex Mono") && str_contains($html, 'berkas_kecil.pdf'),
            "{$screenName}: nama berkas lampiran harus memakai font monospace IBM Plex Mono."
        );
        $this->assertTrue(
            (bool) preg_match('/berkas_kecil\.pdf\s*<\/span>\s*<span[^>]*>\s*1 KB\s*<\/span>/s', $html),
            "{$screenName}: berkas kecil 400 byte harus tampil 1 KB, bukan 0 KB."
        );
        $this->assertTrue(
            (bool) preg_match('/rekap_data\.xlsx\s*<\/span>\s*<span[^>]*>\s*15 KB\s*<\/span>/s', $html),
            "{$screenName}: berkas 15360 byte harus tampil 15 KB."
        );
        $this->assertTrue(
            (bool) preg_match('/surat_draft\.docx\s*<\/span>\s*<span[^>]*>\s*20 KB\s*<\/span>/s', $html),
            "{$screenName}: berkas 20480 byte harus tampil 20 KB."
        );
        $this->assertFalse(
            (bool) preg_match('/catatan_tambahan\.txt\s*<\/span>\s*<span[^>]*>\s*100 KB\s*<\/span>/s', $html),
            "{$screenName}: berkas tanpa ukuran tidak boleh menggunakan angka fallback palsu 100 KB."
        );

        // 4. Teal Unduh button with SVG download icon & expected download URL
        $this->assertTrue(
            str_contains($html, $expectedDownloadPrefix) && str_contains($html, '#0C7D9E') && str_contains($html, '<span>Unduh</span>'),
            "{$screenName}: tombol Unduh harus berwarna teal (#0C7D9E) dengan teks Unduh dan tautan unduh yang benar."
        );
    }

    public function testAttachmentCardsAreUniformAcrossDosenDetailStaffDetailAndStaffCreate(): void {
        $ticketId = $this->insertTempTicket([
            'requester_id'            => 7,
            'target_academic_unit_id' => 2,
            'status'                  => 'baru',
        ]);

        $this->insertTempAttachment($ticketId, 'berkas_kecil.pdf', 'uploads/permintaan_dosen/berkas_kecil.pdf', 400);
        $this->insertTempAttachment($ticketId, 'rekap_data.xlsx', 'uploads/permintaan_dosen/rekap_data.xlsx', 15360);
        $this->insertTempAttachment($ticketId, 'surat_draft.docx', 'uploads/permintaan_dosen/surat_draft.docx', 20480);
        $this->insertTempAttachment($ticketId, 'catatan_tambahan.txt', 'uploads/permintaan_dosen/catatan_tambahan.txt', 0);

        $dosenHtml = $this->renderDosenDetail(7, $ticketId);
        $this->assertStandardAttachmentMarkup($dosenHtml, 'Detail Dosen', '/dosen/minta-surat/' . $ticketId . '/lampiran/');

        $staffDetailHtml = $this->renderStaffDetail(2, $ticketId);
        $this->assertStandardAttachmentMarkup($staffDetailHtml, 'Detail Staff TU', '/staff/permintaan-dosen/' . $ticketId . '/lampiran/');

        $staffCreateHtml = $this->renderStaffCreate(2, $ticketId);
        $this->assertStandardAttachmentMarkup($staffCreateHtml, 'Buat Surat Staff TU', '/staff/permintaan-dosen/' . $ticketId . '/lampiran/');
    }

    /**
     * @param array<string, mixed> $requestData
     */
    private function renderDosenDetailViewDirectly(array $requestData): string {
        $request = $requestData;
        $user = ['id' => 7, 'role' => 'dosen', 'name' => 'Dosen Uji'];
        $relativeDaysText = '';
        ob_start();
        include BASE_PATH . '/app/Views/dosen/minta-surat/detail.php';
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, mixed> $itemData
     */
    private function renderStaffDetailViewDirectly(array $itemData): string {
        $item = $itemData;
        $requestId = (string) ($itemData['id'] ?? '1');
        $staffUnitId = 2;
        $user = ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU Uji'];
        ob_start();
        include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
        return (string) ob_get_clean();
    }

    public function testOptionalLegacyRowsHiddenWhenEmptyAndShownWhenPopulated(): void {
        $baseTicket = [
            'id'                     => 999,
            'request_code'           => 'PMT-2026-9999',
            'title'                  => 'Surat Tugas Legacy',
            'document_type_name'     => 'Surat Tugas',
            'document_type_category' => 'pejabat',
            'requester_name'         => 'Dr. Dosen Uji',
            'requester_unit'         => 'Program Studi Teknik Informatika',
            'target_recipient'       => 'Mitra Legacy',
            'purpose'                => 'Keperluan uji baris opsional lama',
            'needed_by'              => '2026-12-20',
            'directed_to'            => 'Staff TU Program Studi Teknik Informatika',
            'status'                 => 'baru',
            'created_at'             => '2026-12-01 08:00:00',
            'updated_at'             => '2026-12-01 08:00:00',
            'attachments'            => [],
        ];

        // 1. Kosong / null -> tersembunyi di Detail Dosen & Detail Staff TU
        $emptyTicket = array_merge($baseTicket, [
            'activity_date' => null,
            'signer_role'   => '   ',
        ]);
        $dosenEmptyHtml = $this->renderDosenDetailViewDirectly($emptyTicket);
        $this->assertFalse(str_contains($dosenEmptyHtml, 'Tanggal kegiatan'), 'Detail Dosen harus menyembunyikan Tanggal kegiatan saat kosong/null.');
        $this->assertFalse(str_contains($dosenEmptyHtml, 'Usulan Penandatangan'), 'Detail Dosen harus menyembunyikan Usulan Penandatangan saat kosong/spasi.');

        $staffEmptyHtml = $this->renderStaffDetailViewDirectly($emptyTicket);
        $this->assertFalse(str_contains($staffEmptyHtml, 'Tanggal kegiatan'), 'Detail Staff TU harus menyembunyikan Tanggal kegiatan saat kosong/null.');
        $this->assertFalse(str_contains($staffEmptyHtml, '>Penandatangan<'), 'Detail Staff TU harus menyembunyikan Penandatangan saat kosong/spasi.');

        // 2. Tiket lama dengan data terisi -> tetap tampil di Detail Dosen & Detail Staff TU
        $legacyTicket = array_merge($baseTicket, [
            'activity_date' => '2026-11-15',
            'signer_role'   => 'Ketua Jurusan',
        ]);
        $dosenLegacyHtml = $this->renderDosenDetailViewDirectly($legacyTicket);
        $this->assertTrue(str_contains($dosenLegacyHtml, 'Tanggal kegiatan'), 'Detail Dosen harus menampilkan baris Tanggal kegiatan untuk tiket lama yang memiliki data.');
        $this->assertTrue(str_contains($dosenLegacyHtml, '15 Nov 2026'), 'Detail Dosen harus menampilkan nilai tanggal kegiatan terformat Indonesia.');
        $this->assertTrue(str_contains($dosenLegacyHtml, 'Usulan Penandatangan'), 'Detail Dosen harus menampilkan baris Usulan Penandatangan untuk tiket lama yang memiliki data.');
        $this->assertTrue(str_contains($dosenLegacyHtml, 'Ketua Jurusan'), 'Detail Dosen harus menampilkan nilai Usulan Penandatangan.');

        $staffLegacyHtml = $this->renderStaffDetailViewDirectly($legacyTicket);
        $this->assertTrue(str_contains($staffLegacyHtml, 'Tanggal kegiatan'), 'Detail Staff TU harus menampilkan baris Tanggal kegiatan untuk tiket lama yang memiliki data.');
        $this->assertTrue(str_contains($staffLegacyHtml, '15 Nov 2026'), 'Detail Staff TU harus menampilkan nilai tanggal kegiatan terformat Indonesia.');
        $this->assertTrue(str_contains($staffLegacyHtml, '>Penandatangan<'), 'Detail Staff TU harus menampilkan baris Penandatangan untuk tiket lama yang memiliki data.');
        $this->assertTrue(str_contains($staffLegacyHtml, 'Ketua Jurusan'), 'Detail Staff TU harus menampilkan nilai Penandatangan.');
    }

    private function insertTempDocument(string $status): int {
        $code = 'PGJ-T02-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dokumen Resmi Uji T02', 1, 2,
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

    public function testStaffDetailStepperStep3ShowsActiveIndicatorAndCopyOnlyForActiveLinkedDocument(): void {
        // 1. Dokumen resmi tertaut aktif (in_verification) -> Step 3 aktif + keterangan "Sedang dalam alur persetujuan resmi"
        $activeDocId = $this->insertTempDocument('in_verification');
        $activeTicketId = $this->insertTempTicket([
            'status'                  => 'diproses',
            'assigned_staff_id'       => 2,
            'related_document_id'     => $activeDocId,
            'target_academic_unit_id' => 2,
        ]);

        $activeHtml = $this->renderStaffDetail(2, $activeTicketId);
        $this->assertTrue(
            str_contains($activeHtml, 'data-step-surat-diajukan="active"')
                && str_contains($activeHtml, 'data-step-surat-diajukan-active="1"')
                && str_contains($activeHtml, 'Sedang dalam alur persetujuan resmi'),
            'Stepper tahap 3 Staff TU harus menampilkan indikator aktif dan keterangan "Sedang dalam alur persetujuan resmi" saat dokumen resmi tertaut aktif.'
        );

        // 2. Dokumen resmi tertaut tidak aktif (rejected & withdrawn) -> Step 3 TIDAK boleh menampilkan keterangan aktif / checkmark terbalik
        foreach (['rejected', 'withdrawn'] as $inactiveStatus) {
            $inactiveDocId = $this->insertTempDocument($inactiveStatus);
            $inactiveTicketId = $this->insertTempTicket([
                'status'                  => 'diproses',
                'assigned_staff_id'       => 2,
                'related_document_id'     => $inactiveDocId,
                'target_academic_unit_id' => 2,
            ]);

            $inactiveHtml = $this->renderStaffDetail(2, $inactiveTicketId);
            $this->assertTrue(
                str_contains($inactiveHtml, 'data-step-surat-diajukan="pending"'),
                "Stepper tahap 3 Staff TU harus berstatus pending saat dokumen tertaut berstatus {$inactiveStatus}."
            );
            $this->assertFalse(
                str_contains($inactiveHtml, 'data-step-surat-diajukan-active="1"'),
                "Stepper tahap 3 Staff TU tidak boleh menampilkan indikator aktif saat dokumen tertaut berstatus {$inactiveStatus}."
            );
            $this->assertFalse(
                str_contains($inactiveHtml, 'Sedang dalam alur persetujuan resmi'),
                "Stepper tahap 3 Staff TU tidak boleh menampilkan \"Sedang dalam alur persetujuan resmi\" saat dokumen tertaut berstatus {$inactiveStatus}."
            );
        }
    }

    public function testStaffCreateLocksApplicantControlsWhenOpenedFromTicketAndKeepsHiddenInputsSubmittable(): void {
        $ticketId = $this->insertTempTicket([
            'requester_id'            => 7,
            'target_academic_unit_id' => 2,
            'status'                  => 'baru',
        ]);

        // 1. Dibuka dari Tiket Permintaan Dosen -> kontrol pemohon terkunci visual, hidden input tetap aktif terkirim
        $lockedHtml = $this->renderStaffCreate(2, $ticketId);

        $this->assertTrue(
            (bool) preg_match('/id="ssSubjectCards"[^>]*data-locked="1"/', $lockedHtml),
            'Kartu pilihan tipe pemohon (#ssSubjectCards) harus ditandai data-locked="1" saat dibuka dari tiket.'
        );
        $this->assertTrue(
            preg_match_all('/<input[^>]*type="radio"[^>]*name="subject_type_choice"[^>]*\bdisabled\b/', $lockedHtml) === 3,
            'Ketiga radio input tipe pemohon harus berstatus disabled saat dibuka dari tiket.'
        );
        $this->assertTrue(
            (bool) preg_match('/id="ssApplicantInput"[^>]*\breadonly\b[^>]*\bdisabled\b/', $lockedHtml),
            'Input subjek pemohon (#ssApplicantInput) harus readonly dan disabled saat dibuka dari tiket.'
        );
        $this->assertTrue(
            (bool) preg_match('/id="ssApplicantClear"[^>]*\bhidden\b/', $lockedHtml)
                && (bool) preg_match('/id="ssApplicantToggle"[^>]*\bhidden\b/', $lockedHtml),
            'Tombol hapus dan toggle dropdown pemohon harus disembunyikan saat terkunci.'
        );
        $this->assertTrue(
            str_contains($lockedHtml, '"isSubjectLocked":true'),
            'Konfigurasi JS #ssConfig harus menyertakan isSubjectLocked=true saat dibuka dari tiket.'
        );
        // Hidden inputs tetap aktif (tidak disabled) agar nilai pemohon valid terkirim ke backend
        $this->assertTrue(
            (bool) preg_match('/<input[^>]*type="hidden"[^>]*name="subject_type"[^>]*id="subjectTypeInput"[^>]*value="dosen"/', $lockedHtml)
                && !preg_match('/<input[^>]*id="subjectTypeInput"[^>]*\bdisabled\b/', $lockedHtml),
            'Hidden input subject_type harus bernilai dosen dan tidak disabled.'
        );
        $this->assertTrue(
            (bool) preg_match('/<input[^>]*type="hidden"[^>]*name="applicant_id"[^>]*id="applicantIdInput"[^>]*value="7"/', $lockedHtml)
                && !preg_match('/<input[^>]*id="applicantIdInput"[^>]*\bdisabled\b/', $lockedHtml),
            'Hidden input applicant_id harus bernilai ID dosen pemohon (7) dan tidak disabled.'
        );

        // 2. Dibuka secara reguler (tanpa from_request) -> kontrol pemohon tetap dapat diubah
        $regularHtml = $this->renderStaffCreate(2, null);
        $this->assertFalse(
            (bool) preg_match('/id="ssSubjectCards"[^>]*data-locked="1"/', $regularHtml),
            'Halaman Buat Surat reguler tidak boleh mengunci #ssSubjectCards.'
        );
        $this->assertTrue(
            preg_match_all('/<input[^>]*type="radio"[^>]*name="subject_type_choice"[^>]*\bdisabled\b/', $regularHtml) === 0,
            'Halaman Buat Surat reguler tidak boleh mendisable radio input tipe pemohon.'
        );
        $this->assertFalse(
            (bool) preg_match('/id="ssApplicantInput"[^>]*\bdisabled\b/', $regularHtml),
            'Halaman Buat Surat reguler tidak boleh mendisable #ssApplicantInput.'
        );
        $this->assertTrue(
            str_contains($regularHtml, '"isSubjectLocked":false'),
            'Konfigurasi JS #ssConfig pada Buat Surat reguler harus menyertakan isSubjectLocked=false.'
        );
    }
}
