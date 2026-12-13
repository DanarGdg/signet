<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use App\Models\PermintaanDosen;
use PDO;
use RuntimeException;

/**
 * Uji Realistis 6 Skenario Seeder Permintaan Dosen & Verifikasi File Fisik
 * Issue 02 - Seeder Mock Realistis Enam Skenario Transaksi Permintaan Dosen
 */
class PermintaanDosenSeederTest {
    private PDO $db;
    private PermintaanDosen $model;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk PermintaanDosenSeederTest.");
        }
        $this->db = $db;
        $this->model = new PermintaanDosen();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testScenario1BaruKunjunganIndustriWithTwoAttachments',
            'testScenario2BaruCustomLainnyaWithoutDeadColumns',
            'testScenario3DiprosesKuliahTamuWithAssignedStaff',
            'testScenario4DitolakObservasiRisetWithCancelReason',
            'testScenario5SelesaiKirimLangsungWithCurrentMonthMetric',
            'testScenario6DibatalkanStudiBandingWithCancelReason',
            'testPhysicalMockFilesExistOnDiskWithout404',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * Skenario 1 (Status 'baru'): Surat Permohonan Kunjungan Industri oleh Dr. Rina Kartika
     * dengan 2 berkas lampiran (undangan PDF & rencana kunjungan XLSX)
     */
    public function testScenario1BaruKunjunganIndustriWithTwoAttachments(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Kunjungan Industri%' AND pd.status = 'baru'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 1 (Kunjungan Industri status 'baru') tidak ditemukan di database.");
        }

        if ((int)$row['requester_id'] !== 7) {
            throw new RuntimeException("Skenario 1 harus diajukan oleh Dr. Rina Kartika (requester_id 7), ditemukan: " . $row['requester_id']);
        }

        // Cek lampiran: minimal 2 berkas (PDF & XLSX)
        $attStmt = $this->db->prepare("SELECT file_name, file_type, file_path FROM lampiran_permintaan_dosen WHERE request_id = :id");
        $attStmt->execute(['id' => $row['id']]);
        $attachments = $attStmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($attachments) < 2) {
            throw new RuntimeException("Skenario 1 harus memiliki minimal 2 lampiran, ditemukan: " . count($attachments));
        }

        $hasPdf = false;
        $hasXlsx = false;
        foreach ($attachments as $att) {
            $ext = strtolower(pathinfo($att['file_name'], PATHINFO_EXTENSION));
            if ($ext === 'pdf') $hasPdf = true;
            if ($ext === 'xlsx') $hasXlsx = true;
        }

        if (!$hasPdf || !$hasXlsx) {
            throw new RuntimeException("Skenario 1 harus memiliki lampiran undangan PDF dan rencana kunjungan XLSX.");
        }
    }

    /**
     * Skenario 2 (Status 'baru' - Jenis Kustom/Lainnya): Surat Rekomendasi Hibah Lomba Inovasi oleh Ir. Hendra Wijaya
     * dengan nama surat kustom tanpa kolom entitas mati (activity_date, signer_role)
     */
    public function testScenario2BaruCustomLainnyaWithoutDeadColumns(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Rekomendasi Hibah Lomba Inovasi%' AND pd.status = 'baru'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 2 (Surat Rekomendasi Hibah Lomba Inovasi) tidak ditemukan di database.");
        }

        if ((int)$row['requester_id'] !== 6) {
            throw new RuntimeException("Skenario 2 harus diajukan oleh Ir. Hendra Wijaya (requester_id 6), ditemukan: " . $row['requester_id']);
        }

        if (($row['document_type_category'] ?? '') !== 'Lainnya') {
            throw new RuntimeException("Skenario 2 harus berkategori 'Lainnya', ditemukan: " . ($row['document_type_category'] ?? 'null'));
        }

        if (array_key_exists('activity_date', $row) || array_key_exists('signer_role', $row)) {
            throw new RuntimeException("Skenario 2 tidak boleh lagi memuat kolom entitas mati activity_date atau signer_role.");
        }
    }

    /**
     * Skenario 3 (Status 'diproses'): Surat Permohonan Narasumber Kuliah Tamu oleh Agus Santoso/Prasetyo,
     * dengan penugasan ke Staff TU dan lampiran profil narasumber
     */
    public function testScenario3DiprosesKuliahTamuWithAssignedStaff(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Narasumber%' AND pd.status = 'diproses'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 3 (Surat Permohonan Narasumber status 'diproses') tidak ditemukan.");
        }

        if ((int)$row['requester_id'] !== 9) {
            throw new RuntimeException("Skenario 3 harus diajukan oleh Agus (requester_id 9), ditemukan: " . $row['requester_id']);
        }

        if (empty($row['assigned_staff_id'])) {
            throw new RuntimeException("Skenario 3 harus memiliki penugasan ke Staff TU (assigned_staff_id tidak boleh null).");
        }

        // Cek lampiran profil narasumber
        $attStmt = $this->db->prepare("SELECT file_name FROM lampiran_permintaan_dosen WHERE request_id = :id AND file_name LIKE '%narasumber%'");
        $attStmt->execute(['id' => $row['id']]);
        if (!$attStmt->fetch()) {
            throw new RuntimeException("Skenario 3 harus memiliki lampiran profil narasumber.");
        }
    }

    /**
     * Skenario 4 (Status 'ditolak'): Surat Pengantar Observasi Riset oleh Maya Indah/Anggraini,
     * yang ditolak Staff TU dengan alasan kelengkapan proposal revisi
     */
    public function testScenario4DitolakObservasiRisetWithCancelReason(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Observasi%' AND pd.status = 'ditolak'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 4 (Surat Pengantar Observasi Riset status 'ditolak') tidak ditemukan.");
        }

        if ((int)$row['requester_id'] !== 10) {
            throw new RuntimeException("Skenario 4 harus diajukan oleh Maya (requester_id 10), ditemukan: " . $row['requester_id']);
        }

        $reason = $row['cancel_reason'] ?? '';
        if (empty($reason) || (stripos($reason, 'proposal') === false && stripos($reason, 'revisi') === false)) {
            throw new RuntimeException("Skenario 4 harus memiliki alasan penolakan terkait kelengkapan proposal revisi.");
        }
    }

    /**
     * Skenario 5 (Status 'selesai' - Kirim Langsung): Surat Tugas Pengabdian Masyarakat oleh Ratna Juwita/Wulandari,
     * lengkap dengan metadata berkas jadi PDF, catatan penyerahan staf, dan tanggal penyelesaian dalam bulan kalender berjalan.
     */
    public function testScenario5SelesaiKirimLangsungWithCurrentMonthMetric(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Pengabdian Masyarakat%' AND pd.status = 'selesai'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 5 (Surat Tugas Pengabdian Masyarakat status 'selesai') tidak ditemukan.");
        }

        if ((int)$row['requester_id'] !== 8) {
            throw new RuntimeException("Skenario 5 harus diajukan oleh Ratna (requester_id 8), ditemukan: " . $row['requester_id']);
        }

        if (empty($row['is_sent_without_official'])) {
            throw new RuntimeException("Skenario 5 harus bernilai is_sent_without_official = 1 (Kirim Langsung).");
        }

        if (empty($row['sent_file_name']) || empty($row['sent_file_path']) || empty($row['sent_file_size'])) {
            throw new RuntimeException("Skenario 5 harus memiliki metadata berkas jadi PDF (sent_file_name, sent_file_path, sent_file_size).");
        }

        if (empty($row['sent_note'])) {
            throw new RuntimeException("Skenario 5 harus memiliki catatan penyerahan staf (sent_note).");
        }

        // Cek bahwa metrik getCounts()['selesai_bulan_ini'] terisi (minimal 1)
        $counts = $this->model->getCounts();
        if (($counts['selesai_bulan_ini'] ?? 0) < 1) {
            throw new RuntimeException("Metrik counter 'selesai_bulan_ini' harus >= 1 karena tanggal penyelesaian skenario 5 di bulan kalender berjalan.");
        }
    }

    /**
     * Skenario 6 (Status 'dibatalkan'): Surat Izin Studi Banding oleh Dr. Rina Kartika yang dibatalkan
     * oleh dosen pemohon saat masih berstatus 'baru', lengkap dengan alasan pembatalan.
     */
    public function testScenario6DibatalkanStudiBandingWithCancelReason(): void {
        $stmt = $this->db->prepare("
            SELECT pd.*, l.name as requester_name 
            FROM permintaan_dosen pd
            JOIN lecturers l ON pd.requester_id = l.user_id
            WHERE pd.title LIKE '%Studi Banding%' AND pd.status = 'dibatalkan'
            LIMIT 1
        ");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new RuntimeException("Skenario 6 (Surat Izin Studi Banding status 'dibatalkan') tidak ditemukan.");
        }

        if ((int)$row['requester_id'] !== 7) {
            throw new RuntimeException("Skenario 6 harus diajukan oleh Dr. Rina Kartika (requester_id 7), ditemukan: " . $row['requester_id']);
        }

        if (empty($row['cancel_reason'])) {
            throw new RuntimeException("Skenario 6 harus memiliki alasan pembatalan (cancel_reason tidak boleh kosong).");
        }
    }

    /**
     * Seluruh berkas fisik tiruan (PDF & XLSX) di direktori publik `public/uploads/permintaan_dosen/` dan `public/uploads/lr/`
     * harus nyata secara fisik sehingga tautan unduhan dan pratinjau tidak 404.
     */
    public function testPhysicalMockFilesExistOnDiskWithout404(): void {
        $basePublic = BASE_PATH . '/public/';

        // Cek lampiran
        $attStmt = $this->db->query("SELECT file_name, file_path FROM lampiran_permintaan_dosen");
        $attachments = $attStmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($attachments)) {
            throw new RuntimeException("Tabel lampiran_permintaan_dosen kosong.");
        }

        foreach ($attachments as $att) {
            $relPath = ltrim($att['file_path'], '/\\');
            $fullPath = $basePublic . $relPath;

            if (!file_exists($fullPath)) {
                throw new RuntimeException("Berkas fisik lampiran tidak ditemukan: " . $fullPath);
            }

            if (filesize($fullPath) < 10) {
                throw new RuntimeException("Berkas fisik lampiran kosong / korup: " . $fullPath);
            }

            // Jika PDF, periksa header %PDF-
            $ext = strtolower(pathinfo($att['file_name'], PATHINFO_EXTENSION));
            if ($ext === 'pdf') {
                $header = file_get_contents($fullPath, false, null, 0, 5);
                if ($header !== '%PDF-') {
                    throw new RuntimeException("Header berkas PDF tidak valid pada: " . $fullPath);
                }
            }
        }

        // Cek berkas hasil kirim selesai
        $sentStmt = $this->db->query("SELECT sent_file_name, sent_file_path FROM permintaan_dosen WHERE sent_file_path IS NOT NULL");
        $sentRows = $sentStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($sentRows as $s) {
            $relPath = ltrim($s['sent_file_path'], '/\\');
            $fullPath = $basePublic . $relPath;

            if (!file_exists($fullPath)) {
                throw new RuntimeException("Berkas fisik surat selesai tidak ditemukan: " . $fullPath);
            }

            if (filesize($fullPath) < 10) {
                throw new RuntimeException("Berkas fisik surat selesai kosong / korup: " . $fullPath);
            }
        }
    }
}
