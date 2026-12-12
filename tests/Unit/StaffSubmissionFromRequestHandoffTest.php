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
 * Pengujian Tiket 07 (Perbaikan alur tiket permintaan dosen):
 * Handoff & Panel Ringkasan Tiket pada Formulir Buat Surat Staff TU.
 */
class StaffSubmissionFromRequestHandoffTest {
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
            'testCreateWithValidFromRequestRendersTicketSummaryAndReferenceAttachmentsWithoutPdfAutoAttach',
            'testCreateWithEmptyPurposeFallsBackToTicketTitleAndRegularCreateKeepsDefaultCancelUrl',
            'testCreateRejectsPrefillForForeignJurusanFinalOrAlreadyLinkedTickets',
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
        TestDbCleanup::deleteDocuments($this->db, $this->createdDocIds, true);
        $this->createdDocIds = [];
        if ($this->createdRequestIds !== []) {
            $placeholders = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
            $this->db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->createdRequestIds = [];
        }
    }

    /**
     * @return array{jtik_staff_uid:int, jtik_lecturer_uid:int, jtik_lecturer_name:string, other_lecturer_uid:int, doc_type_id:int}
     */
    private function resolveFixtures(): array {
        $jtikStaffUid = (int) $this->db->query(
            "SELECT s.user_id FROM staff s JOIN academic_units au ON s.academic_unit_id = au.id WHERE au.id = 2 OR au.parent_id = 1 LIMIT 1"
        )->fetchColumn();
        $jtikLectRow = $this->db->query(
            "SELECT l.user_id, l.name FROM lecturers l JOIN academic_units au ON l.academic_unit_id = au.id WHERE (au.id = 1 OR au.parent_id = 1) LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $otherLectUid = (int) $this->db->query(
            "SELECT l.user_id FROM lecturers l JOIN academic_units au ON l.academic_unit_id = au.id WHERE au.id <> 1 AND (au.parent_id IS NULL OR au.parent_id <> 1) LIMIT 1"
        )->fetchColumn();
        $docTypeId = (int) $this->db->query(
            "SELECT id FROM document_types WHERE is_active = 1 ORDER BY id ASC LIMIT 1"
        )->fetchColumn();

        if ($jtikStaffUid <= 0 || !$jtikLectRow || $otherLectUid <= 0 || $docTypeId <= 0) {
            throw new RuntimeException('Fixture dasar JTIK / non-JTIK / document_types tidak lengkap.');
        }

        return [
            'jtik_staff_uid'     => $jtikStaffUid,
            'jtik_lecturer_uid'  => (int) $jtikLectRow['user_id'],
            'jtik_lecturer_name' => (string) $jtikLectRow['name'],
            'other_lecturer_uid' => $otherLectUid,
            'doc_type_id'        => $docTypeId,
        ];
    }

    private function insertTempTicket(array $data): array {
        $code = 'PMT-TEST-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen
                (request_code, title, document_type_id, requester_id, target_recipient, purpose, activity_date, needed_by, directed_to, requester_note, status, is_sent_without_official, related_document_id)
            VALUES
                (:request_code, :title, :document_type_id, :requester_id, :target_recipient, :purpose, :activity_date, :needed_by, :directed_to, :requester_note, :status, :is_sent_without_official, :related_document_id)
            RETURNING id
        ");
        $stmt->execute([
            'request_code'             => $code,
            'title'                    => $data['title'] ?? 'Surat Tugas',
            'document_type_id'         => $data['document_type_id'],
            'requester_id'             => $data['requester_id'],
            'target_recipient'         => $data['target_recipient'] ?? null,
            'purpose'                  => $data['purpose'] ?? '',
            'activity_date'            => $data['activity_date'] ?? null,
            'needed_by'                => $data['needed_by'] ?? '2026-12-20',
            'directed_to'              => $data['directed_to'] ?? 'Admin Prodi Teknik Informatika',
            'requester_note'           => $data['requester_note'] ?? null,
            'status'                   => $data['status'] ?? 'baru',
            'is_sent_without_official' => $data['is_sent_without_official'] ?? 0,
            'related_document_id'      => $data['related_document_id'] ?? null,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return ['id' => $id, 'request_code' => $code];
    }

    private function insertTempAttachment(int $requestId, string $fileName, string $filePath, int $fileSize = 20480): int {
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

    private function insertTempDocument(int $docTypeId, int $applicantId, int $createdBy, string $status = 'in_verification'): int {
        $code = 'PGJ-TEST-' . strtoupper(bin2hex(random_bytes(4)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, document_type_id, applicant_type, applicant_user_id, route_type, status, current_step, created_by)
            VALUES (:code, :title, :doc_type_id, 'dosen', :applicant_id, 'pejabat', :status, 1, :created_by)
            RETURNING id
        ");
        $stmt->execute([
            'code'         => $code,
            'title'        => 'Dokumen Resmi Test',
            'doc_type_id'  => $docTypeId,
            'applicant_id' => $applicantId,
            'status'       => $status,
            'created_by'   => $createdBy,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $id;
        return $id;
    }

    private function renderCreate(int $staffUid, ?int $fromRequestId = null): string {
        $getAssign = $fromRequestId !== null ? "\$_GET = ['from_request' => '{$fromRequestId}'];" : "\$_GET = [];";
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
{$getAssign}
\\App\\Helpers\\Session::set('user_id', {$staffUid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUid}, 'role' => 'staff_tu', 'name' => 'Staff TU']);
ob_start();
(new \\App\\Controllers\\Staff\\SubmissionController())->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP);
        if ($res['code'] !== 0) {
            throw new RuntimeException('Isolated create() gagal: ' . $res['stderr']);
        }
        return $res['stdout'];
    }

    public function testCreateWithValidFromRequestRendersTicketSummaryAndReferenceAttachmentsWithoutPdfAutoAttach(): void {
        $fx = $this->resolveFixtures();
        $purpose = 'Permohonan Surat Tugas Narasumber Seminar Nasional';
        $targetRecipient = 'Panitia Seminar Nasional TI';
        $requesterNote = 'Mohon diproses sebelum rapat jurusan hari Jumat.';
        $ticket = $this->insertTempTicket([
            'title'            => 'Surat Tugas',
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'target_recipient' => $targetRecipient,
            'purpose'          => $purpose,
            'activity_date'    => '2026-12-22',
            'needed_by'        => '2026-12-20',
            'requester_note'   => $requesterNote,
            'status'           => 'baru',
        ]);
        $ticketId = $ticket['id'];
        $att1Id = $this->insertTempAttachment($ticketId, 'tor_seminar.pdf', 'uploads/permintaan_dosen/tor_seminar.pdf', 51200);
        $att2Id = $this->insertTempAttachment($ticketId, 'jadwal_acara.docx', 'uploads/permintaan_dosen/jadwal_acara.docx', 15360);

        $html = $this->renderCreate($fx['jtik_staff_uid'], $ticketId);

        // 1. Kartu Ringkasan Tiket Permintaan Dosen
        $this->assertTrue(str_contains($html, 'Ringkasan Tiket Permintaan Dosen'), 'Judul kartu Ringkasan Tiket Permintaan Dosen harus tampil.');
        $this->assertTrue(str_contains($html, $ticket['request_code']), 'Kode tiket harus tampil pada ringkasan.');
        $this->assertTrue(str_contains($html, htmlspecialchars($fx['jtik_lecturer_name'], ENT_QUOTES, 'UTF-8')), 'Nama dosen pemohon harus tampil pada ringkasan.');
        $this->assertTrue(str_contains($html, $targetRecipient), 'Ditujukan Kepada harus tampil pada ringkasan.');
        $this->assertTrue(str_contains($html, $purpose), 'Perihal / Keperluan harus tampil pada ringkasan.');
        $this->assertTrue(str_contains($html, '20 Desember 2026'), 'Tenggat Dibutuhkan Paling Lambat harus tampil dalam format tanggal Indonesia.');
        $this->assertTrue(str_contains($html, $requesterNote), 'Catatan pemohon harus tampil pada ringkasan.');

        // 2. Lampiran Referensi dari Dosen (tautan unduh terautentikasi, target _blank, TIDAK auto-attach ke slot PDF)
        $this->assertTrue(str_contains($html, 'Lampiran Referensi dari Dosen'), 'Heading Lampiran Referensi dari Dosen harus tampil.');
        $expectedAtt1Url = base_url('/staff/permintaan-dosen/' . $ticketId . '/lampiran/' . $att1Id . '/download');
        $expectedAtt2Url = base_url('/staff/permintaan-dosen/' . $ticketId . '/lampiran/' . $att2Id . '/download');
        $this->assertTrue(str_contains($html, $expectedAtt1Url) && str_contains($html, 'tor_seminar.pdf'), 'Tautan unduh lampiran PDF referensi harus tampil.');
        $this->assertTrue(str_contains($html, $expectedAtt2Url) && str_contains($html, 'jadwal_acara.docx'), 'Tautan unduh lampiran DOCX referensi harus tampil.');
        $this->assertTrue(str_contains($html, 'target="_blank"'), 'Tautan unduh lampiran referensi harus membuka tab/unduhan baru tanpa menghilangkan isian form.');

        // Slot Berkas PDF resmi harus kosong tanpa prefilled_file_path
        $this->assertTrue(!str_contains($html, 'name="prefilled_file_path"'), 'Slot Berkas PDF resmi tidak boleh memiliki input prefilled_file_path.');
        $this->assertTrue(!str_contains($html, 'id="ssPrefilledFilePath"'), 'Elemen ssPrefilledFilePath tidak boleh dirender.');
        $this->assertTrue(
            preg_match('/id="ssDropzone"[^>]*\bhidden\b/', $html) !== 1,
            'Dropzone unggah PDF resmi harus tetap terlihat (tidak hidden).'
        );
        $this->assertTrue(
            preg_match('/id="ssFileCard"[^>]*\bhidden\b/', $html) === 1,
            'Kartu file terpilih ssFileCard harus dalam keadaan hidden saat awal buka.'
        );

        // 3. Prefill Perihal dari purpose
        $this->assertTrue(
            preg_match('/id="ssTitle"[^>]*value="' . preg_quote($purpose, '/') . '"/', $html) === 1,
            'Kolom Perihal (ssTitle) harus terisi otomatis dari purpose tiket.'
        );

        // 4. Catatan untuk penandatanganan bersih (tidak ada dump metadata mentah)
        $this->assertTrue(
            preg_match('/<textarea[^>]*id="ssNotes"[^>]*><\/textarea>/', $html) === 1,
            'Kolom Catatan untuk penandatanganan (ssNotes) harus kosong tanpa dump metadata tiket.'
        );

        // 5. Tombol Batal mengarah kembali ke detail tiket asal
        $expectedCancelUrl = base_url('/staff/permintaan-dosen/' . $ticketId);
        $this->assertTrue(
            str_contains($html, 'class="ss-btn-cancel" href="' . $expectedCancelUrl . '"'),
            'Tombol Batal harus mengarah kembali ke detail tiket asal: ' . $expectedCancelUrl
        );

        // 6. Subjek pemohon dosen + applicant_id tetap terisi
        $this->assertTrue(str_contains($html, 'id="subjectTypeInput" value="dosen"'), 'Subjek pemohon harus terisi dosen.');
        $this->assertTrue(str_contains($html, 'id="applicantIdInput" value="' . $fx['jtik_lecturer_uid'] . '"'), 'applicant_id harus terisi ID dosen pemohon.');
    }

    public function testCreateWithEmptyPurposeFallsBackToTicketTitleAndRegularCreateKeepsDefaultCancelUrl(): void {
        $fx = $this->resolveFixtures();
        $ticket = $this->insertTempTicket([
            'title'            => 'Surat Keterangan Mengajar',
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['jtik_lecturer_uid'],
            'purpose'          => '',
            'needed_by'        => '2026-12-25',
            'status'           => 'baru',
        ]);

        $htmlFromReq = $this->renderCreate($fx['jtik_staff_uid'], $ticket['id']);
        $this->assertTrue(
            preg_match('/id="ssTitle"[^>]*value="Surat Keterangan Mengajar"/', $htmlFromReq) === 1,
            'Jika purpose kosong, kolom Perihal harus fallback ke title tiket.'
        );

        $htmlRegular = $this->renderCreate($fx['jtik_staff_uid'], null);
        $this->assertTrue(!str_contains($htmlRegular, 'Ringkasan Tiket Permintaan Dosen'), 'Halaman Buat Surat reguler tidak boleh menampilkan kartu Ringkasan Tiket Permintaan Dosen.');
        $expectedDefaultCancel = base_url('/staff/pengajuan-saya/dalam-proses');
        $this->assertTrue(
            str_contains($htmlRegular, 'class="ss-btn-cancel" href="' . $expectedDefaultCancel . '"'),
            'Tombol Batal pada Buat Surat reguler harus tetap mengarah ke daftar pengajuan Staff TU.'
        );
    }

    public function testCreateRejectsPrefillForForeignJurusanFinalOrAlreadyLinkedTickets(): void {
        $fx = $this->resolveFixtures();

        $foreignTicket = $this->insertTempTicket([
            'title'            => 'FOREIGN_HANDOFF_' . bin2hex(random_bytes(3)),
            'document_type_id' => $fx['doc_type_id'],
            'requester_id'     => $fx['other_lecturer_uid'],
            'purpose'          => 'Keperluan Luar Jurusan',
            'status'           => 'baru',
        ]);
        $finalTicket = $this->insertTempTicket([
            'title'                    => 'FINAL_HANDOFF_' . bin2hex(random_bytes(3)),
            'document_type_id'         => $fx['doc_type_id'],
            'requester_id'             => $fx['jtik_lecturer_uid'],
            'purpose'                  => 'Keperluan Final',
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
        ]);
        $activeDocId = $this->insertTempDocument($fx['doc_type_id'], $fx['jtik_lecturer_uid'], $fx['jtik_staff_uid'], 'in_verification');
        $linkedTicket = $this->insertTempTicket([
            'title'               => 'LINKED_HANDOFF_' . bin2hex(random_bytes(3)),
            'document_type_id'    => $fx['doc_type_id'],
            'requester_id'        => $fx['jtik_lecturer_uid'],
            'purpose'             => 'Keperluan Sudah Tertaut',
            'status'              => 'diproses',
            'related_document_id' => $activeDocId,
        ]);

        foreach ([$foreignTicket['id'], $finalTicket['id'], $linkedTicket['id']] as $invalidId) {
            $html = $this->renderCreate($fx['jtik_staff_uid'], $invalidId);
            $this->assertTrue(
                !str_contains($html, 'Ringkasan Tiket Permintaan Dosen'),
                "Tiket tidak sah (#{$invalidId}) tidak boleh merender kartu Ringkasan Tiket Permintaan Dosen."
            );
            $this->assertTrue(
                !str_contains($html, 'name="from_request_id" value="' . $invalidId . '"'),
                "Tiket tidak sah (#{$invalidId}) tidak boleh merender from_request_id."
            );
        }
    }
}
