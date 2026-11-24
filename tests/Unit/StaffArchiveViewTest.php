<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use Core\Database;
use PDO;
use RuntimeException;

class StaffArchiveViewTest {
    private Archive $archiveModel;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $this->archiveModel = new Archive();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveViewBreadcrumbEliminated',
            'testArchiveViewTableDownloadDirectUrlAndNoDummyAlert',
            'testArchiveDrawerFetchIntegration',
            'testArchiveDrawerEliminatesAllMockNames',
            'testArchiveDrawerCancellationBoxMatchesFigma',
            'testArchiveDrawerFooterDownloadAndCopy',
            'testArchiveModelGetDetailReconstructsAuthenticTimeline',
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

    private function renderView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/staff/archive/index.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan elemen breadcrumb-nav telah dihilangkan dari antarmuka Arsip Surat.
     */
    public function testArchiveViewBreadcrumbEliminated(): void {
        $html = $this->renderView([
            'archives' => [],
            'counts'   => [
                'total_surat'       => 0,
                'bulan_ini'         => 0,
                'menunggu_ttd'      => 0,
                'dibatalkan'        => 0,
                'tab_semua'         => 0,
                'tab_selesai'       => 0,
                'tab_menunggu_ttd'  => 0,
                'tab_dibatalkan'    => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        if (str_contains($html, 'breadcrumb-nav')) {
            throw new RuntimeException("Elemen 'breadcrumb-nav' masih ditemukan di dalam tampilan Arsip Surat.");
        }

        if (str_contains($html, 'Home / Arsip Surat')) {
            throw new RuntimeException("Teks navigasi 'Home / Arsip Surat' masih ditemukan.");
        }
    }

    /**
     * Memastikan tombol aksi unduh pada tabel arsip mengarah langsung ke /documents/download/{id}
     * dan tidak lagi memunculkan dialog alert dummy.
     */
    public function testArchiveViewTableDownloadDirectUrlAndNoDummyAlert(): void {
        $sampleRow = [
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

        $html = $this->renderView([
            'archives' => [$sampleRow],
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

        if (str_contains($html, "alert('Mengunduh berkas")) {
            throw new RuntimeException("Tabel arsip masih memuat dialog alert dummy: alert('Mengunduh berkas...').");
        }

        if (!str_contains($html, '/documents/download/153')) {
            throw new RuntimeException("Tautan unduh langsung /documents/download/153 tidak ditemukan pada baris tabel.");
        }
    }

    /**
     * Memastikan drawer menarik data secara dinamis via fetch('/staff/archive/{id}/drawer')
     * dan tidak lagi mengandalkan array statis hardcoded.
     */
    public function testArchiveDrawerFetchIntegration(): void {
        $html = $this->renderView([
            'archives' => [],
            'counts'   => [
                'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
                'tab_semua' => 0, 'tab_selesai' => 0, 'tab_menunggu_ttd' => 0, 'tab_dibatalkan' => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        if (!str_contains($html, "fetch(") || !str_contains($html, "/drawer")) {
            throw new RuntimeException("Script drawer tidak memuat pemanggilan fetch asinkron ke endpoint drawer.");
        }

        if (str_contains($html, 'const archiveData =')) {
            throw new RuntimeException("Skrip drawer masih mengandalkan array statis hardcoded: 'const archiveData ='.");
        }
    }

    /**
     * Memastikan antarmuka arsip dan drawer nihil nama fiktif/dummy hardcoded.
     */
    public function testArchiveDrawerEliminatesAllMockNames(): void {
        $html = $this->renderView([
            'archives' => [],
            'counts'   => [
                'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
                'tab_semua' => 0, 'tab_selesai' => 0, 'tab_menunggu_ttd' => 0, 'tab_dibatalkan' => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        $mockNames = [
            'Intan Permata',
            'Nadia Putri',
            'Ir. Hendra Wijaya',
            'Dr. Budi Santoso, M.T. · Tanda Tangan',
            'Maya Sari',
        ];

        foreach ($mockNames as $mockName) {
            if (str_contains($html, $mockName)) {
                throw new RuntimeException("Nama dummy/fiktif '{$mockName}' masih ditemukan di dalam antarmuka arsip atau drawer.");
            }
        }
    }

    /**
     * Memastikan kartu alasan pembatalan sesuai Figma Frame #286:9496 hadir secara kondisional.
     */
    public function testArchiveDrawerCancellationBoxMatchesFigma(): void {
        $html = $this->renderView([
            'archives' => [],
            'counts'   => [
                'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
                'tab_semua' => 0, 'tab_selesai' => 0, 'tab_menunggu_ttd' => 0, 'tab_dibatalkan' => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        if (!str_contains($html, 'id="dCancelBox"')) {
            throw new RuntimeException("Elemen kontainer pembatalan 'dCancelBox' tidak ditemukan.");
        }
        if (!str_contains($html, 'id="dCancelReason"')) {
            throw new RuntimeException("Elemen 'dCancelReason' tidak ditemukan.");
        }
        if (!str_contains($html, 'id="dCancelBy"')) {
            throw new RuntimeException("Elemen 'dCancelBy' tidak ditemukan.");
        }
        if (!str_contains($html, 'Alasan pembatalan')) {
            throw new RuntimeException("Label 'Alasan pembatalan' tidak ditemukan.");
        }
    }

    /**
     * Memastikan tombol footer drawer terhubung ke /documents/download/{id},
     * memiliki label adaptif ('Unduh Dokumen Sah' vs 'Pratinjau Draf'), dan memfungsikan Salin Nomor.
     */
    public function testArchiveDrawerFooterDownloadAndCopy(): void {
        $html = $this->renderView([
            'archives' => [],
            'counts'   => [
                'total_surat' => 0, 'bulan_ini' => 0, 'menunggu_ttd' => 0, 'dibatalkan' => 0,
                'tab_semua' => 0, 'tab_selesai' => 0, 'tab_menunggu_ttd' => 0, 'tab_dibatalkan' => 0,
            ],
            'tab'      => 'semua',
            'search'   => '',
            'year'     => '2026',
            'docType'  => 'semua',
            'prodi'    => 'semua',
        ]);

        if (!str_contains($html, 'id="dDownloadBtn"')) {
            throw new RuntimeException("Elemen tombol unduh drawer 'dDownloadBtn' tidak ditemukan.");
        }
        if (!str_contains($html, 'id="dDownloadLabel"')) {
            throw new RuntimeException("Elemen label unduh drawer 'dDownloadLabel' tidak ditemukan.");
        }
        if (!str_contains($html, 'copyDrawerNumber()')) {
            throw new RuntimeException("Fungsi 'copyDrawerNumber()' tidak ditemukan pada drawer.");
        }
        if (!str_contains($html, 'id="copyToast"')) {
            throw new RuntimeException("Elemen notifikasi toast 'copyToast' tidak ditemukan.");
        }
    }

    /**
     * Memastikan method Archive::getDetail merekonstruksi rantai pengesahan nyata
     * untuk dokumen baru (dengan approval steps), dokumen legacy (dari signatures),
     * dokumen waiting_signature, dan dokumen dibatalkan.
     */
    public function testArchiveModelGetDetailReconstructsAuthenticTimeline(): void {
        // 1. Dokumen 14 (Dokumen Baru dengan rekaman document_approval_steps)
        $detail14 = $this->archiveModel->getDetail(14);
        if ($detail14 === null) {
            throw new RuntimeException("Dokumen 14 tidak ditemukan.");
        }

        if (empty($detail14['class_smt']) || $detail14['class_smt'] === 'Mahasiswa') {
            throw new RuntimeException("class_smt untuk dokumen 14 harus berupa kelas nyata mahasiswa (misal: '5C'), bukan placeholder 'Mahasiswa'.");
        }

        if (empty($detail14['checked_by']) || $detail14['checked_by'] === 'Nadia Putri') {
            throw new RuntimeException("checked_by untuk dokumen 14 tidak boleh dummy 'Nadia Putri'.");
        }

        if (empty($detail14['timeline']) || count($detail14['timeline']) < 3) {
            throw new RuntimeException("Timeline dokumen 14 harus memuat minimal tahap Diajukan, Diperiksa TU, Persetujuan, dan Selesai.");
        }

        $titles14 = array_column($detail14['timeline'], 'title');
        if (!in_array('Diajukan', $titles14, true) || !in_array('Selesai', $titles14, true)) {
            throw new RuntimeException("Timeline dokumen 14 tidak memuat tahap 'Diajukan' atau 'Selesai'.");
        }

        // 2. Dokumen 8 (Dokumen Legacy tanpa document_approval_steps, menggunakan rekonstruksi signatures)
        $detail8 = $this->archiveModel->getDetail(8);
        if ($detail8 === null) {
            throw new RuntimeException("Dokumen 8 tidak ditemukan.");
        }

        $titles8 = array_column($detail8['timeline'], 'title');
        if (!in_array('Diperiksa TU', $titles8, true)) {
            throw new RuntimeException("Timeline dokumen legacy 8 tidak memuat langkah 'Diperiksa TU'.");
        }

        // Cek adanya penandatangan dari tabel signatures
        $hasSignerStep = false;
        foreach ($detail8['timeline'] as $step) {
            if (str_contains($step['desc'], 'Dr. Hata Maulana') || str_contains($step['desc'], 'Prof. Ahmad') || str_contains($step['desc'], 'Tanda Tangan')) {
                $hasSignerStep = true;
                break;
            }
        }
        if (!$hasSignerStep) {
            throw new RuntimeException("Timeline dokumen 8 gagal merekonstruksi penandatangan dari tabel signatures.");
        }

        // 3. Dokumen 2 (Menunggu TTD Pejabat)
        $detail2 = $this->archiveModel->getDetail(2);
        if ($detail2 === null) {
            throw new RuntimeException("Dokumen 2 tidak ditemukan.");
        }

        if ($detail2['status'] !== 'menunggu_ttd') {
            throw new RuntimeException("Status dokumen 2 seharusnya 'menunggu_ttd', didapat '{$detail2['status']}'.");
        }

        // Pastikan langkah tanda tangan terakhir berstatus 'current'
        $lastStep2 = $detail2['timeline'][count($detail2['timeline']) - 1];
        if ($lastStep2['status'] !== 'current') {
            throw new RuntimeException("Langkah aktif tanda tangan pada dokumen 2 berstatus 'waiting_signature' seharusnya berstatus 'current'.");
        }

        // 4. Dokumen 4 (Dokumen Dibatalkan)
        $detail4 = $this->archiveModel->getDetail(4);
        if ($detail4 === null) {
            throw new RuntimeException("Dokumen 4 tidak ditemukan.");
        }

        if ($detail4['status'] !== 'dibatalkan') {
            throw new RuntimeException("Status dokumen 4 seharusnya 'dibatalkan', didapat '{$detail4['status']}'.");
        }

        if (empty($detail4['cancel_reason'])) {
            throw new RuntimeException("cancel_reason pada dokumen 4 tidak boleh kosong.");
        }

        if (empty($detail4['cancelled_by'])) {
            throw new RuntimeException("cancelled_by pada dokumen 4 tidak boleh kosong.");
        }
    }
}

