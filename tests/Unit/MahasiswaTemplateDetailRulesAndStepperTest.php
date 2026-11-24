<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

/**
 * Test Suite untuk Issue 04: Integrasi Kolom Aturan Pengeditan & Stepper Alur Dokumen Dinamis pada Halaman Detail
 */
class MahasiswaTemplateDetailRulesAndStepperTest {
    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testRulesCardRendersBolehDiubahSectionWithGreenCheckmarks',
            'testRulesCardRendersJanganDiubahSectionWithRedBanIcons',
            'testRulesCardRendersSystemPlaceholdersTableAndFormatNotice',
            'testRulesCardRendersYellowFlexibilityNoticeBox',
            'testFlowCardRendersDynamicStepperFromApprovalRoutes',
            'testFlowCardHandlesDirectToLecturerAndFallbackApprovalFlows',
            'testStepperConnectorLinesAndResponsiveGridStyles',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function renderDetailView(array $data = []): string {
        $template = $data['template'] ?? [
            'id'                  => 1,
            'name'                => 'Surat Pengantar Magang / PKL',
            'document_type_id'    => 2,
            'type_name'           => 'Surat Pengantar Magang / PKL',
            'type_category'       => 'Magang',
            'version'             => '2.1',
            'unit_name'           => 'Teknik Informatika',
            'file_name'           => 'template-surat-pengantar-magang-v2.1.docx',
            'file_size_kb'        => 38,
            'updated_at'          => '2026-08-12 10:00:00',
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'],
        ];

        $approvalRoutes = $data['approvalRoutes'] ?? [
            [
                'step_order'   => 1,
                'role_type'    => 'verifikator',
                'role_label'   => 'Kaprodi',
                'action_type'  => 'sign',
            ],
            [
                'step_order'   => 2,
                'role_type'    => 'penandatangan',
                'role_label'   => 'Kajur',
                'action_type'  => 'sign',
            ],
        ];

        $routeSteps = $data['routeSteps'] ?? [
            ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi TI', 'type' => 'current', 'badge' => 'Periksa'],
            ['label' => 'Kaprodi',      'sub' => 'Teknik Informatika', 'type' => 'pending', 'badge' => 'Tanda Tangan'],
            ['label' => 'Kajur',        'sub' => 'JTIK',              'type' => 'pending', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh', 'type' => 'end',     'badge' => null],
        ];

        ob_start();
        extract([
            'template'       => $template,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
        ]);
        include BASE_PATH . '/app/Views/mahasiswa/templates/detail.php';
        return ob_get_clean();
    }

    /**
     * Uji Seksi "BOLEH DIUBAH" pada Kartu Aturan Pengeditan
     */
    public function testRulesCardRendersBolehDiubahSectionWithGreenCheckmarks(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'Aturan Pengeditan')) {
            throw new RuntimeException("Judul kartu 'Aturan Pengeditan' tidak ditemukan.");
        }
        if (!str_contains($html, 'BOLEH DIUBAH')) {
            throw new RuntimeException("Seksi 'BOLEH DIUBAH' tidak ditemukan.");
        }
        if (!str_contains($html, 'Nama, NIM, dan program studi pemohon')) {
            throw new RuntimeException("Poin nama, NIM, prodi tidak ditemukan.");
        }
        if (!str_contains($html, 'Nama perusahaan/instansi mitra')) {
            throw new RuntimeException("Poin perusahaan mitra tidak ditemukan.");
        }
        if (!str_contains($html, 'Rentang periode tanggal pelaksanaan magang')) {
            throw new RuntimeException("Poin rentang periode magang tidak ditemukan.");
        }
        if (!str_contains($html, 'icon_check_green.svg')) {
            throw new RuntimeException("Ikon check hijau tidak ditemukan di seksi BOLEH DIUBAH.");
        }
    }

    /**
     * Uji Seksi "JANGAN DIUBAH" pada Kartu Aturan Pengeditan
     */
    public function testRulesCardRendersJanganDiubahSectionWithRedBanIcons(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'JANGAN DIUBAH')) {
            throw new RuntimeException("Seksi 'JANGAN DIUBAH' tidak ditemukan.");
        }
        if (!str_contains($html, 'Kop surat kementerian, logo kampus, dan pembatas resmi institusi')) {
            throw new RuntimeException("Poin larangan ubah kop surat tidak ditemukan.");
        }
        if (!str_contains($html, 'Susunan struktur paragraf permohonan dan klausul penutup baku')) {
            throw new RuntimeException("Poin larangan ubah struktur paragraf tidak ditemukan.");
        }
        if (!str_contains($html, 'icon_ban_red.svg')) {
            throw new RuntimeException("Ikon ban merah tidak ditemukan di seksi JANGAN DIUBAH.");
        }
    }

    /**
     * Uji Tabel "PENANDA SISTEM" dan Keterangan Format Standar
     */
    public function testRulesCardRendersSystemPlaceholdersTableAndFormatNotice(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'PENANDA SISTEM (JANGAN DIHAPUS ATAU DIUBAH)')) {
            throw new RuntimeException("Seksi PENANDA SISTEM tidak ditemukan.");
        }
        if (!str_contains($html, '{{nomor_surat}}') || !str_contains($html, 'Diisi otomatis oleh sistem TU setelah disetujui')) {
            throw new RuntimeException("Tag {{nomor_surat}} atau penjelasannya tidak ditemukan.");
        }
        if (!str_contains($html, '{{ttd_kaprodi}}') || !str_contains($html, 'Ketua Prodi menyetujui')) {
            throw new RuntimeException("Tag {{ttd_kaprodi}} atau penjelasannya tidak ditemukan.");
        }
        if (!str_contains($html, '{{ttd_kajur}}') || !str_contains($html, 'Ketua Jurusan menyetujui')) {
            throw new RuntimeException("Tag {{ttd_kajur}} atau penjelasannya tidak ditemukan.");
        }
        if (!str_contains($html, '{{qr_verifikasi}}') || !str_contains($html, 'QR code kriptografis')) {
            throw new RuntimeException("Tag {{qr_verifikasi}} atau penjelasannya tidak ditemukan.");
        }
        if (!str_contains($html, 'Times New Roman 12') || !str_contains($html, 'Kertas A4') || !str_contains($html, 'Simpan sebagai PDF')) {
            throw new RuntimeException("Keterangan format standar 'Times New Roman 12 · Kertas A4 · Simpan sebagai PDF' tidak ditemukan.");
        }
    }

    /**
     * Uji Kotak Peringatan Kuning Fleksibilitas Koreksi Admin Prodi
     */
    public function testRulesCardRendersYellowFlexibilityNoticeBox(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'Jika ada kesalahan format kecil saat pengajuan, admin prodi dapat memperbaikinya')) {
            throw new RuntimeException("Kotak peringatan kuning mengenai fleksibilitas admin prodi tidak ditemukan.");
        }
        if (!str_contains($html, 'icon_warning_note.svg')) {
            throw new RuntimeException("Ikon warning note tidak ditemukan pada kotak peringatan.");
        }
    }

    /**
     * Uji Stepper Alur Dokumen Dinamis Terhubung ke Rute Persetujuan
     */
    public function testFlowCardRendersDynamicStepperFromApprovalRoutes(): void {
        // Simulasi rute kustom 5 tahap: Diajukan -> Diperiksa TU -> Pembimbing Akademik -> Kajur -> Selesai
        $customRouteSteps = [
            ['label' => 'Diperiksa TU', 'sub' => 'Admin Prodi TI', 'badge' => 'Periksa'],
            ['label' => 'Dosen Pembimbing', 'sub' => 'Dosen Pembimbing Akademik', 'badge' => 'Verifikasi'],
            ['label' => 'Ketua Jurusan', 'sub' => 'Jurusan TIK', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai', 'sub' => 'Dokumen dapat diunduh', 'badge' => null],
        ];

        $html = $this->renderDetailView([
            'routeSteps' => $customRouteSteps,
        ]);

        if (!str_contains($html, 'Alur Dokumen')) {
            throw new RuntimeException("Header 'Alur Dokumen' tidak ditemukan.");
        }
        if (!str_contains($html, 'Diajukan') || !str_contains($html, 'Anda')) {
            throw new RuntimeException("Tahap 1 'Diajukan (Anda)' tidak ditemukan.");
        }
        if (!str_contains($html, 'Diperiksa TU') || !str_contains($html, 'Periksa')) {
            throw new RuntimeException("Tahap Diperiksa TU dengan badge Periksa tidak ditemukan.");
        }
        if (!str_contains($html, 'Dosen Pembimbing') || !str_contains($html, 'Verifikasi')) {
            throw new RuntimeException("Tahap dinamis Dosen Pembimbing dengan badge Verifikasi tidak ditemukan.");
        }
        if (!str_contains($html, 'Ketua Jurusan') || !str_contains($html, 'Tanda Tangan')) {
            throw new RuntimeException("Tahap dinamis Ketua Jurusan dengan badge Tanda Tangan tidak ditemukan.");
        }
        if (!str_contains($html, 'Selesai') || !str_contains($html, 'Dokumen dapat diunduh')) {
            throw new RuntimeException("Tahap akhir Selesai tidak ditemukan.");
        }
    }

    /**
     * Uji Stepper untuk Rute Langsung Dosen atau Mandiri
     */
    public function testFlowCardHandlesDirectToLecturerAndFallbackApprovalFlows(): void {
        $directSteps = [
            ['label' => 'Dosen Tujuan', 'sub' => 'Menunggu pemilihan dosen', 'badge' => 'Tanda Tangan'],
            ['label' => 'Selesai',      'sub' => 'Dokumen dapat diunduh',     'badge' => null],
        ];

        $html = $this->renderDetailView([
            'routeSteps' => $directSteps,
        ]);

        // Tahap 1: Diajukan (Anda), Tahap 2: Dosen Tujuan, Tahap 3: Selesai
        if (!str_contains($html, 'Diajukan') || !str_contains($html, 'Dosen Tujuan') || !str_contains($html, 'Selesai')) {
            throw new RuntimeException("Tahap dinamis langsung dosen tidak ter-render dengan benar.");
        }
    }

    /**
     * Uji Garis Penghubung Stepper & Responsivitas Layout
     */
    public function testStepperConnectorLinesAndResponsiveGridStyles(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'figma-stepper-line')) {
            throw new RuntimeException("Elemen figma-stepper-line tidak ditemukan untuk menghubungkan nomor urut stepper.");
        }
        if (!str_contains($html, 'detail-bottom-grid')) {
            throw new RuntimeException("Class container detail-bottom-grid tidak ditemukan.");
        }
    }
}
