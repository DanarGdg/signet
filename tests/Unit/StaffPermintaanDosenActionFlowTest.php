<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use App\Models\PermintaanDosen;
use Core\Database;
use PDO;

class StaffPermintaanDosenActionFlowTest {
    private PDO $db;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDetailViewBuatSuratButtonLinksToSubmissionsCreateWithFromRequest',
            'testSubmissionCreatePrefillsFromRequestTicket',
            'testModalKirimLangsungHasEnctypeFileInputAndCheckbox',
            'testRejectPermintaanDosenUpdatesStatusAndCreatesNotification',
            'testDetailViewContainsRejectModalForm',
            'testSuratTerkaitPanelEmptyStateAndPopulatedState',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function renderDetailView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/permintaan-dosen/detail.php';
        return ob_get_clean() ?: '';
    }

    /**
     * 1. Memastikan tombol "Buat Surat" mengarah ke endpoint staff/submissions/create?from_request={id}
     */
    public function testDetailViewBuatSuratButtonLinksToSubmissionsCreateWithFromRequest(): void {
        $item = [
            'id'           => 105,
            'request_code' => 'PMT-2026-0105',
            'title'        => 'Surat Tugas Pengabdian',
            'status'       => 'baru',
            'created_at'   => '2026-11-18 09:00:00',
        ];

        $html = $this->renderDetailView([
            'item'      => $item,
            'requestId' => '105',
            'user'      => ['name' => 'Staff TU'],
        ]);

        $expectedHref = base_url('/staff/submissions/create?from_request=105');
        if (!str_contains($html, $expectedHref)) {
            throw new RuntimeException("Tombol 'Buat Surat' tidak mengarah ke URL yang diharapkan: {$expectedHref}");
        }
        if (str_contains($html, 'href="' . base_url('/submissions/create') . '"')) {
            throw new RuntimeException("Tombol 'Buat Surat' masih mengarah ke URL lama tanpa awalan /staff dan parameter from_request.");
        }
    }

    /**
     * 2. Memastikan SubmissionController pada aksi create mendeteksi from_request dan mem-prefill data
     */
    public function testSubmissionCreatePrefillsFromRequestTicket(): void {
        // Ambil tiket sampel dari DB
        $stmt = $this->db->query("SELECT id, request_code, title, requester_id, document_type_id FROM permintaan_dosen WHERE status IN ('baru', 'diproses') LIMIT 1");
        $sample = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$sample) {
            // Lewati jika belum ada seeder
            return;
        }

        $reqModel = new PermintaanDosen();
        $detail = $reqModel->getDetail((int)$sample['id']);
        if (!$detail) {
            throw new RuntimeException("Gagal mengambil detail tiket permintaan ID: " . $sample['id']);
        }

        // Simulasikan Request dengan query parameter from_request
        $_GET['from_request'] = (string)$sample['id'];
        $request = new \Core\Request();
        $response = new \Core\Response();

        // Pastikan session staff terisi
        \App\Helpers\Session::set('user_id', 2);
        \App\Helpers\Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'name' => 'Staff TU']);

        // Tangkap output render create
        ob_start();
        $subController = new \App\Controllers\Staff\SubmissionController();
        $subController->create($request, $response);
        $output = ob_get_clean() ?: '';

        unset($_GET['from_request']);

        if (!str_contains($output, htmlspecialchars((string)$detail['title'], ENT_QUOTES, 'UTF-8'))) {
            throw new RuntimeException("Tampilan form create tidak mem-prefill perihal surat dari tiket: " . $detail['title']);
        }

        if (!str_contains($output, 'name="from_request_id" value="' . $sample['id'] . '"')) {
            throw new RuntimeException("Tampilan form create tidak menyertakan hidden input from_request_id bernilai: " . $sample['id']);
        }
    }

    /**
     * 3. Memastikan modal 'Kirim langsung ke dosen' memiliki form enctype multipart, file input, dan checkbox
     */
    public function testModalKirimLangsungHasEnctypeFileInputAndCheckbox(): void {
        $item = [
            'id'           => 101,
            'request_code' => 'PMT-2026-0101',
            'title'        => 'Surat Rekomendasi Lomba',
            'status'       => 'baru',
            'created_at'   => '2026-11-18 09:00:00',
        ];

        $html = $this->renderDetailView([
            'item'      => $item,
            'requestId' => '101',
            'user'      => ['name' => 'Staff TU'],
        ]);

        if (!str_contains($html, 'enctype="multipart/form-data"')) {
            throw new RuntimeException("Form pengiriman langsung tidak memiliki atribut enctype='multipart/form-data'.");
        }

        if (!str_contains($html, 'name="sent_file"')) {
            throw new RuntimeException("Form pengiriman langsung tidak memiliki input berkas name='sent_file'.");
        }

        if (!str_contains($html, 'id="agreeCheckbox"')) {
            throw new RuntimeException("Form pengiriman langsung tidak memiliki checkbox persetujuan id='agreeCheckbox'.");
        }
    }

    /**
     * 4. Memastikan aksi penolakan tiket memutasi status menjadi dialihkan dan menerbitkan notifikasi
     */
    public function testRejectPermintaanDosenUpdatesStatusAndCreatesNotification(): void {
        // Buat tiket uji sementara
        $testCode = 'PMT-TEST-REJECT-' . time();
        $stmtTicket = $this->db->prepare("
            INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, created_at)
            VALUES (:code, 'Uji Penolakan Tiket', 1, 7, 'Keperluan Pengujian', 'baru', NOW())
            RETURNING id
        ");
        $stmtTicket->execute(['code' => $testCode]);

        $ticketId = (int) $stmtTicket->fetchColumn();

        $reqModel = new PermintaanDosen();
        $reason = "Dokumen pendukung proposal belum lengkap dan tidak sesuai format.";
        $ok = $reqModel->rejectRequest($ticketId, $reason, 2);

        if (!$ok) {
            throw new RuntimeException("PermintaanDosen::rejectRequest mengembalikan false.");
        }

        // Cek pembaruan status di DB
        $stmt = $this->db->prepare("SELECT status, cancel_reason FROM permintaan_dosen WHERE id = :id");
        $stmt->execute(['id' => $ticketId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row['status'] !== 'dialihkan') {
            throw new RuntimeException("Status tiket tidak berubah menjadi 'dialihkan'. Ditemukan: " . ($row['status'] ?? 'null'));
        }

        if (!str_contains((string)$row['cancel_reason'], $reason)) {
            throw new RuntimeException("Alasan penolakan tidak tersimpan di cancel_reason.");
        }

        // Cek notifikasi ke dosen (requester_id = 7)
        $notifStmt = $this->db->prepare("SELECT title, message FROM notifications WHERE user_id = 7 AND message LIKE :pattern ORDER BY id DESC LIMIT 1");
        $notifStmt->execute(['pattern' => "%{$testCode}%"]);
        $notif = $notifStmt->fetch(PDO::FETCH_ASSOC);

        if (!$notif) {
            throw new RuntimeException("Notifikasi in-app untuk penolakan tiket tidak ditemukan di tabel notifications.");
        }

        // Hapus tiket uji
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->prepare("DELETE FROM notifications WHERE message LIKE :pattern")->execute(['pattern' => "%{$testCode}%"]);
            $this->db->prepare("DELETE FROM audit_logs WHERE description LIKE :pattern")->execute(['pattern' => "%{$testCode}%"]);
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id = :id")->execute(['id' => $ticketId]);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");
        }
    }

    /**
     * Memastikan detail view memiliki form dialog modal untuk penolakan
     */
    public function testDetailViewContainsRejectModalForm(): void {
        $item = [
            'id'           => 102,
            'request_code' => 'PMT-2026-0102',
            'title'        => 'Surat Pengantar Riset',
            'status'       => 'baru',
            'created_at'   => '2026-11-18 09:00:00',
        ];

        $html = $this->renderDetailView([
            'item'      => $item,
            'requestId' => '102',
            'user'      => ['name' => 'Staff TU'],
        ]);

        $expectedAction = base_url('/staff/permintaan-dosen/102/reject');
        if (!str_contains($html, $expectedAction)) {
            throw new RuntimeException("View detail tidak memiliki form penolakan dengan action: {$expectedAction}");
        }

        if (!str_contains($html, 'name="reason"')) {
            throw new RuntimeException("Form penolakan tidak memiliki input textarea name='reason'.");
        }
    }

    /**
     * 5. Memastikan panel Surat Terkait menampilkan empty state dan populated state sesuai ADR 0007
     */
    public function testSuratTerkaitPanelEmptyStateAndPopulatedState(): void {
        // Kasus A: Tanpa Dokumen Resmi Terkait (Empty State)
        $itemWithoutDoc = [
            'id'               => 103,
            'request_code'     => 'PMT-2026-0103',
            'title'            => 'Surat Kunjungan',
            'status'           => 'baru',
            'related_document' => null,
            'created_at'       => '2026-11-18 09:00:00',
        ];

        $htmlEmpty = $this->renderDetailView([
            'item'      => $itemWithoutDoc,
            'requestId' => '103',
            'user'      => ['name' => 'Staff TU'],
        ]);

        if (!str_contains($htmlEmpty, 'Belum ada surat') && !str_contains($htmlEmpty, 'Belum ada dokumen resmi')) {
            throw new RuntimeException("Panel Surat Terkait tidak menampilkan pesan empty state informatif saat belum ada dokumen terkait.");
        }

        // Kasus B: Sudah ada Dokumen Resmi Terkait (Populated State)
        $itemWithDoc = [
            'id'               => 104,
            'request_code'     => 'PMT-2026-0104',
            'title'            => 'Surat Narasumber Kuliah Tamu',
            'status'           => 'diproses',
            'related_document' => [
                'id'              => 55,
                'submission_code' => 'PGJ-2026-0055',
                'title'           => 'Surat Tugas Narasumber Kuliah Tamu',
                'status'          => 'in_verification',
                'created_at'      => '2026-11-18 10:00:00',
            ],
            'created_at'       => '2026-11-18 09:00:00',
        ];

        $htmlPopulated = $this->renderDetailView([
            'item'      => $itemWithDoc,
            'requestId' => '104',
            'user'      => ['name' => 'Staff TU'],
        ]);

        if (!str_contains($htmlPopulated, 'PGJ-2026-0055')) {
            throw new RuntimeException("Panel Surat Terkait tidak menampilkan kode pengajuan dokumen resmi (PGJ-2026-0055).");
        }

        if (!str_contains($htmlPopulated, 'Surat Tugas Narasumber Kuliah Tamu')) {
            throw new RuntimeException("Panel Surat Terkait tidak menampilkan judul surat pengajuan resmi terkait.");
        }
    }
}
