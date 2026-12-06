<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * SIGNET — Staff Archive & Batch Result Integration Test (Ticket #05)
 *
 * Menguji integrasi menyeluruh (highest testing seam) dari Tiket 01 sampai 04:
 * 1. Model Archive & View v_buku_besar_arsip (Tiket 02 & 04)
 * 2. Endpoint API /staff/archive/{id}/drawer (Tiket 04)
 * 3. Rendering Halaman Arsip Surat & Eliminasi Breadcrumb/Dummy (Tiket 03 & 04)
 * 4. Rendering Halaman Hasil Pengajuan Massal & Kontainer Gulir Horizontal (Tiket 01)
 */
class StaffArchiveAndBatchResultTest {
    private PDO $db;
    private Archive $archiveModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }

        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }

        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia untuk StaffArchiveAndBatchResultTest.");
        }
        $this->db = $db;
        $this->archiveModel = new Archive();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveModelAndDatabaseView',
            'testArchiveDrawerApiEndpoint',
            'testStaffArchiveViewDomAndDownloadLinks',
            'testBatchSubmissionResultViewDomAndScrollContainer',
        ];

        foreach ($methods as $method) {
            $maxAuditId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM audit_logs')->fetchColumn();
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            } finally {
                TestDbCleanup::deleteAuditLogsAfter($this->db, $maxAuditId);
            }
        }

        return $results;
    }

    /**
     * Kriteria 1: Menguji kueri model Archive dan database view v_buku_besar_arsip
     * - Memastikan dokumen waiting_signature hadir dalam view v_buku_besar_arsip
     * - Memastikan tab 'menunggu_ttd' dan tab 'semua' mengembalikan data waiting_signature
     * - Memastikan kartu ringkasan terhitung dinamis dari basis data
     * - Memastikan Archive::getDetail merekonstruksi rantai pengesahan autentik tanpa data dummy
     */
    public function testArchiveModelAndDatabaseView(): void {
        // 1. Periksa ketersediaan dokumen waiting_signature di v_buku_besar_arsip
        $stmt = $this->db->query("SELECT * FROM v_buku_besar_arsip WHERE document_status = 'waiting_signature'");
        $waitingRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($waitingRows)) {
            throw new RuntimeException("Database view v_buku_besar_arsip tidak memuat dokumen berstatus 'waiting_signature'.");
        }

        $submissionCodes = array_column($waitingRows, 'submission_code');
        if (!in_array('PGJ-2026-0153', $submissionCodes, true)) {
            throw new RuntimeException("Dokumen PGJ-2026-0153 berstatus waiting_signature tidak ditemukan di v_buku_besar_arsip.");
        }

        // 2. Kueri tab 'menunggu_ttd' pada model Archive
        $menungguArchives = $this->archiveModel->getArchives('menunggu_ttd');
        if (empty($menungguArchives)) {
            throw new RuntimeException("Archive::getArchives('menunggu_ttd') mengembalikan hasil kosong.");
        }

        foreach ($menungguArchives as $item) {
            if (($item['status'] ?? '') !== 'menunggu_ttd') {
                throw new RuntimeException("Item pada tab 'menunggu_ttd' memiliki status tidak valid: {$item['status']}");
            }
            if (($item['status_label'] ?? '') !== 'Menunggu TTD') {
                throw new RuntimeException("Item pada tab 'menunggu_ttd' memiliki status_label tidak valid: {$item['status_label']}");
            }
        }

        // 3. Kueri tab 'semua' harus turut memuat status 'menunggu_ttd'
        $allArchives = $this->archiveModel->getArchives('semua');
        $hasWaitingInAll = false;
        foreach ($allArchives as $item) {
            if (($item['status'] ?? '') === 'menunggu_ttd') {
                $hasWaitingInAll = true;
                break;
            }
        }
        if (!$hasWaitingInAll) {
            throw new RuntimeException("Tab 'semua' pada Archive::getArchives tidak memuat dokumen berstatus 'menunggu_ttd'.");
        }

        // 4. Verifikasi perhitungan metrik ringkasan secara dinamis
        $counts = $this->archiveModel->getCounts();
        if (!isset($counts['menunggu_ttd']) || $counts['menunggu_ttd'] <= 0) {
            throw new RuntimeException("Metrik 'menunggu_ttd' bernilai " . ($counts['menunggu_ttd'] ?? 'null') . ", diharapkan > 0 dinamis dari database.");
        }
        if (!isset($counts['tab_menunggu_ttd']) || $counts['tab_menunggu_ttd'] <= 0) {
            throw new RuntimeException("Metrik 'tab_menunggu_ttd' bernilai " . ($counts['tab_menunggu_ttd'] ?? 'null') . ", diharapkan > 0 dinamis dari database.");
        }
        if ($counts['menunggu_ttd'] !== $counts['tab_menunggu_ttd']) {
            throw new RuntimeException("Perbedaan nilai metrik ringkasan menunggu_ttd ({$counts['menunggu_ttd']}) dan tab_menunggu_ttd ({$counts['tab_menunggu_ttd']}).");
        }

        // 5. Verifikasi getDetail untuk dokumen baru (#14) dengan rekaman alur verifikasi
        $detail14 = $this->archiveModel->getDetail(14);
        if ($detail14 === null) {
            throw new RuntimeException("Dokumen arsip #14 tidak ditemukan.");
        }
        if (empty($detail14['class_smt']) || $detail14['class_smt'] === 'Mahasiswa') {
            throw new RuntimeException("Atribut class_smt dokumen #14 harus berupa kelas nyata mahasiswa (misal: '5C'), bukan placeholder 'Mahasiswa'.");
        }
        if (empty($detail14['checked_by']) || $detail14['checked_by'] === 'Nadia Putri') {
            throw new RuntimeException("checked_by dokumen #14 tidak boleh dummy 'Nadia Putri'.");
        }
        if (empty($detail14['timeline']) || count($detail14['timeline']) < 3) {
            throw new RuntimeException("Timeline dokumen #14 harus memuat rantai langkah persetujuan autentik.");
        }

        // 6. Verifikasi getDetail untuk dokumen menunggu tanda tangan (#2)
        $detail2 = $this->archiveModel->getDetail(2);
        if ($detail2 === null) {
            throw new RuntimeException("Dokumen arsip #2 tidak ditemukan.");
        }
        if ($detail2['status'] !== 'menunggu_ttd') {
            throw new RuntimeException("Status dokumen #2 harus 'menunggu_ttd', didapat '{$detail2['status']}'.");
        }
        $lastStep2 = end($detail2['timeline']);
        if (($lastStep2['status'] ?? '') !== 'current') {
            throw new RuntimeException("Langkah penandatanganan aktif pada dokumen #2 harus berstatus 'current'.");
        }
    }

    /**
     * Kriteria 2: Menguji endpoint API /staff/archive/{id}/drawer
     * - Mengembalikan status HTTP 200 OK
     * - Format JSON valid dengan properti success dan data
     * - Memuat atribut kelas/semester mahasiswa dan program studi autentik
     * - Tahapan rantai persetujuan terisi autentik tanpa data dummy
     */
    public function testArchiveDrawerApiEndpoint(): void {
        $baseUrl = getenv('SIGNET_BASE_URL') ?: 'http://localhost:8000';
        $host = parse_url($baseUrl, PHP_URL_HOST) ?: 'localhost';
        $port = parse_url($baseUrl, PHP_URL_PORT) ?: 8000;

        $fp = @fsockopen($host, (int)$port, $errno, $errstr, 0.5);
        if (!$fp) {
            $fp = @fsockopen('127.0.0.1', (int)$port, $errno, $errstr, 0.5);
            if ($fp) {
                $baseUrl = "http://127.0.0.1:{$port}";
            }
        }

        if (!$fp) {
            throw new RuntimeException("Server HTTP lokal tidak aktif di {$baseUrl}. Harap jalankan server php -S localhost:8000 -t public.");
        }
        fclose($fp);

        // Login sebagai staff TU untuk mendapatkan sesi valid
        $sessId = $this->httpLoginStaff($baseUrl, 'stafftu@politeknik.ac.id', 'password123');
        if (empty($sessId)) {
            throw new RuntimeException("Gagal login sebagai staff TU pada server {$baseUrl}");
        }

        // Lakukan pengujian pada endpoint API drawer untuk dokumen #14
        $targetUrl = "{$baseUrl}/staff/archive/14/drawer";
        $ch = curl_init($targetUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
        $rawResponse = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new RuntimeException("Endpoint {$targetUrl} mengembalikan HTTP {$httpCode}, diharapkan 200 OK.");
        }

        $headerStr = substr((string)$rawResponse, 0, $headerSize);
        $bodyStr = substr((string)$rawResponse, $headerSize);

        if (!str_contains(strtolower($headerStr), 'application/json')) {
            throw new RuntimeException("Endpoint {$targetUrl} tidak mengembalikan header Content-Type application/json.");
        }

        $payload = json_decode($bodyStr, true);
        if (!is_array($payload) || !isset($payload['success']) || $payload['success'] !== true) {
            throw new RuntimeException("Payload JSON dari {$targetUrl} tidak valid atau nilai 'success' bukan true: " . substr($bodyStr, 0, 150));
        }

        $data = $payload['data'] ?? [];
        if (empty($data['creator_name']) || empty($data['creator_nim'])) {
            throw new RuntimeException("Data drawer tidak memuat nama atau NIM pemohon autentik.");
        }

        if (empty($data['class_smt']) || $data['class_smt'] === 'Mahasiswa') {
            throw new RuntimeException("Data drawer tidak memuat atribut kelas/semester mahasiswa yang valid: " . ($data['class_smt'] ?? 'kosong'));
        }

        if (empty($data['timeline']) || !is_array($data['timeline'])) {
            throw new RuntimeException("Data drawer tidak memuat array 'timeline' persetujuan.");
        }

        // Pastikan tidak ada nama dummy hardcoded dalam payload JSON
        $mockNames = ['Intan Permata', 'Nadia Putri', 'Ir. Hendra Wijaya', 'Maya Sari'];
        foreach ($mockNames as $mockName) {
            if (str_contains($bodyStr, $mockName)) {
                throw new RuntimeException("Payload JSON API drawer masih memuat nama dummy hardcoded: '{$mockName}'");
            }
        }
    }

    /**
     * Kriteria 3: Menguji rendering halaman Arsip Surat
     * - Memastikan breadcrumb dieliminasi dari DOM
     * - Tombol unduh memiliki tautan unduh dokumen resmi
     * - Tidak terdapat kode alert() dummy
     * - Elemen pembatalan dan tombol footer sesuai spesifikasi
     */
    public function testStaffArchiveViewDomAndDownloadLinks(): void {
        $sampleArchive = [
            'id'                => 153,
            'letter_number'     => '001/UN27/TU/2026',
            'year'              => '2026',
            'title'             => 'Surat Keterangan Aktif Kuliah',
            'category'          => 'Surat Keterangan',
            'subject'           => 'Permohonan Surat Keterangan Aktif Kuliah',
            'creator_name'      => 'Budi Santoso',
            'creator_role'      => 'Mahasiswa - TI',
            'creator_nim'       => '2307412001',
            'class_smt'         => '3C',
            'prodi'             => 'Teknik Informatika',
            'checked_by'        => 'Staff TU',
            'signers'           => [],
            'published_at'      => '18 Nov 2026',
            'status'            => 'selesai',
            'status_label'      => 'Selesai',
            'cancel_reason'     => null,
            'cancelled_by'      => null,
            'cancelled_at'      => null,
            'number_taken_info' => '18 Nov 2026 WIB oleh sistem',
            'file_name'         => '2307412001_Budi_Santoso.pdf',
            'file_size'         => '245 KB',
            'file_path'         => 'storage/uploads/documents/2307412001_Budi_Santoso.pdf',
            'download_url'      => base_url('/documents/download/153'),
            'has_action_btn'    => false,
        ];

        $html = $this->renderArchiveView([
            'archives' => [$sampleArchive],
            'counts'   => [
                'total_surat'       => 1,
                'bulan_ini'         => 1,
                'menunggu_ttd'      => 0,
                'dibatalkan'        => 0,
                'tab_semua'         => 1,
                'tab_selesai'       => 1,
                'tab_menunggu_ttd'  => 0,
                'tab_dibatalkan'    => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        // 1. Breadcrumb harus dieliminasi
        if (str_contains($html, 'breadcrumb-nav') || str_contains($html, 'Home / Arsip Surat')) {
            throw new RuntimeException("Breadcrumb masih ditemukan di dalam antarmuka Arsip Surat.");
        }

        // 2. Tombol unduh tabel memiliki tautan langsung
        if (!str_contains($html, '/documents/download/153')) {
            throw new RuntimeException("Tautan unduh langsung /documents/download/153 tidak ditemukan pada baris tabel.");
        }

        // 3. Tidak ada dialog alert dummy
        if (str_contains($html, "alert('Mengunduh berkas")) {
            throw new RuntimeException("Tabel arsip masih memuat dialog alert dummy: alert('Mengunduh berkas...').");
        }

        // 4. Integrasi drawer: pemanggilan fetch dynamic dan ketiadaan array statis
        if (!str_contains($html, "fetch(") || !str_contains($html, "/drawer")) {
            throw new RuntimeException("Antarmuka arsip belum memuat fetch dinamis ke endpoint /drawer.");
        }
        if (str_contains($html, 'const archiveData =')) {
            throw new RuntimeException("Skrip drawer masih mengandalkan array statis hardcoded 'const archiveData ='.");
        }

        // 5. Elemen kotak pembatalan dan footer drawer
        if (!str_contains($html, 'id="dCancelBox"') || !str_contains($html, 'id="dCancelReason"') || !str_contains($html, 'id="dCancelBy"')) {
            throw new RuntimeException("Elemen kotak alasan pembatalan drawer tidak lengkap.");
        }
        if (!str_contains($html, 'id="dDownloadBtn"') || !str_contains($html, 'id="dDownloadLabel"')) {
            throw new RuntimeException("Elemen tombol unduh footer drawer tidak ditemukan.");
        }
        if (!str_contains($html, 'copyDrawerNumber()') || !str_contains($html, 'id="copyToast"')) {
            throw new RuntimeException("Fungsi atau notifikasi toast Salin Nomor drawer tidak ditemukan.");
        }

        // 6. Bebas nama mock/fiktif
        $mockNames = ['Intan Permata', 'Nadia Putri', 'Ir. Hendra Wijaya', 'Maya Sari'];
        foreach ($mockNames as $mockName) {
            if (str_contains($html, $mockName)) {
                throw new RuntimeException("Nama dummy fiktif '{$mockName}' masih ditemukan di dalam halaman arsip.");
            }
        }
    }

    /**
     * Kriteria 4: Menguji rendering halaman Hasil Pengajuan Massal
     * - Kartu "Submission success" tampil dengan teks dinamis ("X dokumen berhasil diajukan")
     * - Tiga kartu metrik lama (TOTAL DITERBITKAN, JENIS DOKUMEN, STATUS ALUR) dieliminasi
     * - Tabel dibungkus dalam kontainer gulir horizontal responsif (overflow-x: auto)
     * - Kolom tabel tertata sesuai urutan Figma
     * - Peringatan berkas yang dilewati tampil secara kondisional
     */
    public function testBatchSubmissionResultViewDomAndScrollContainer(): void {
        $batchResultWithoutExcluded = [
            'batch_id'         => 'BATCH-20261118-0142',
            'doc_type_name'    => 'Surat Keterangan Mahasiswa Aktif',
            'total_submitted'  => 5,
            'submitted_at'     => '18 Nov 2026, 09:00 WIB',
            'documents'        => [
                [
                    'submission_code' => 'PGJ-2026-0241',
                    'fileName'        => '2507411087_Rani_Maharani.pdf',
                    'studentName'     => 'Rani Maharani',
                    'nim'             => '2507411087',
                    'targetSigner'    => 'Kajur JTIK',
                    'status'          => 'waiting_signature',
                    'createdAt'       => '18 Nov 2026, 09:00 WIB'
                ]
            ],
            'excluded_documents' => []
        ];

        $html = $this->renderBatchResultView(['batchResult' => $batchResultWithoutExcluded]);

        // 1. Kartu "Submission success" tampil dinamis
        if (!str_contains($html, 'dokumen berhasil diajukan') || !str_contains($html, '5 dokumen berhasil diajukan')) {
            throw new RuntimeException("Kartu Submission success dengan teks dinamis '5 dokumen berhasil diajukan' tidak ditemukan.");
        }

        // 2. Bilah judul ganda dan kartu metrik lama harus dihilangkan
        $oldMetrics = ['TOTAL DITERBITKAN', 'STATUS ALUR', 'staff-stats-grid', 'staff-page-header'];
        foreach ($oldMetrics as $metric) {
            if (str_contains($html, $metric)) {
                throw new RuntimeException("Elemen lama '{$metric}' masih ditemukan di tampilan hasil pengajuan massal.");
            }
        }

        // 3. Kontainer gulir horizontal
        if (!preg_match('/overflow-x\s*:\s*auto/i', $html)) {
            throw new RuntimeException("Kontainer tabel tidak memiliki aturan CSS horizontal scroll 'overflow-x: auto'.");
        }

        // 4. Tombol aksi
        if (!str_contains($html, 'Lihat Pengajuan Saya') || !str_contains($html, '/staff/pengajuan-saya/dalam-proses') || !str_contains($html, 'Ajukan Massal Lagi')) {
            throw new RuntimeException("Tombol aksi 'Lihat Pengajuan Saya' (/staff/pengajuan-saya/dalam-proses) atau 'Ajukan Massal Lagi' tidak ditemukan.");
        }

        // 5. Header kolom tabel
        $expectedHeaders = ['KODE PENGAJUAN', 'PEMOHON', 'JENIS DOKUMEN', 'POSISI SAAT INI', 'STATUS'];
        foreach ($expectedHeaders as $header) {
            if (!str_contains($html, $header)) {
                throw new RuntimeException("Header kolom '{$header}' tidak ditemukan pada tabel hasil pengajuan massal.");
            }
        }

        // 6. Verifikasi excluded warning kondisional (tidak tampil saat excluded_documents kosong)
        if (str_contains($html, 'batch-excluded-card') || str_contains($html, 'Berkas Dikeluarkan')) {
            throw new RuntimeException("Peringatan berkas dilewati muncul padahal excluded_documents kosong.");
        }

        // 7. Verifikasi excluded warning tampil saat ada berkas yang dikeluarkan
        $batchResultWithExcluded = $batchResultWithoutExcluded;
        $batchResultWithExcluded['excluded_documents'] = [
            [
                'fileName'    => 'corrupted_file.pdf',
                'studentName' => 'Mahasiswa Uji',
                'nim'         => '2507419999',
                'reason'      => 'Format PDF rusak atau tidak dapat diproses'
            ]
        ];

        $htmlWithExcluded = $this->renderBatchResultView(['batchResult' => $batchResultWithExcluded]);
        if (!str_contains($htmlWithExcluded, 'batch-excluded-card') || !str_contains($htmlWithExcluded, 'corrupted_file.pdf') || !str_contains($htmlWithExcluded, 'Berkas Dikeluarkan')) {
            throw new RuntimeException("Peringatan berkas dikeluarkan tidak tampil ketika excluded_documents berisi berkas.");
        }
    }

    private function renderArchiveView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/archive/index.php';
        return ob_get_clean() ?: '';
    }

    private function renderBatchResultView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/batch-submission/result.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Helper login cURL untuk sesi Staff TU
     */
    private function httpLoginStaff(string $baseUrl, string $identifier, string $password): ?string {
        $ch = curl_init("{$baseUrl}/login");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $res1 = curl_exec($ch);
        $httpCode1 = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode1 !== 200 || empty($res1)) {
            return null;
        }

        preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', (string)$res1, $m1);
        $sessId = $m1[1] ?? '';
        preg_match('/name="_csrf_token"\s+value="([^"]+)"/i', (string)$res1, $m2);
        $csrf = $m2[1] ?? '';

        if (empty($csrf)) {
            preg_match('/<meta\s+name="csrf-token"\s+content="([^"]+)"/i', (string)$res1, $m3);
            $csrf = $m3[1] ?? '';
        }

        $ch2 = curl_init("{$baseUrl}/login");
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query([
            'identifier'  => $identifier,
            'password'    => $password,
            '_csrf_token' => $csrf
        ]));
        if (!empty($sessId)) {
            curl_setopt($ch2, CURLOPT_COOKIE, "PHPSESSID={$sessId}");
        }
        curl_setopt($ch2, CURLOPT_HEADER, true);
        curl_setopt($ch2, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 5);
        $res2 = curl_exec($ch2);
        $httpCode2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);

        if (preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/i', (string)$res2, $m4)) {
            $sessId = $m4[1];
        }

        if ($httpCode2 === 302 || $httpCode2 === 200) {
            return $sessId;
        }

        return null;
    }
}
