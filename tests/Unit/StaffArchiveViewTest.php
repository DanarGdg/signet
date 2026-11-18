<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffArchiveViewTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testArchiveViewBreadcrumbEliminated',
            'testArchiveViewTableDownloadDirectUrlAndNoDummyAlert',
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
}
