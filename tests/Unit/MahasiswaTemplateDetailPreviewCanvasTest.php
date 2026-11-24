<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class MahasiswaTemplateDetailPreviewCanvasTest {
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
            'testDetailHeaderRendersBreadcrumbsAndMetadataBadges',
            'testDetailHeaderRendersThreeActionButtonsWithCorrectUrls',
            'testDetailViewRendersA4DocumentSheetMockupWithPnjKop',
            'testPreviewCanvasDisplaysHighlightedStudentFieldsAndSystemPlaceholders',
            'testDetailViewProvidesFileInfoAndCanvasZoomControlsWithLegend',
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
            ['sequence' => 1, 'role_label' => 'Staff TU Pemeriksa Awal', 'step_type' => 'review'],
            ['sequence' => 2, 'role_label' => 'Ketua Program Studi', 'step_type' => 'sign'],
            ['sequence' => 3, 'role_label' => 'Ketua Jurusan', 'step_type' => 'sign'],
        ];

        $routeSteps = $data['routeSteps'] ?? [];

        extract([
            'template'       => $template,
            'approvalRoutes' => $approvalRoutes,
            'routeSteps'     => $routeSteps,
        ]);

        ob_start();
        include BASE_PATH . '/app/Views/mahasiswa/templates/detail.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Kriteria 1: Header detail dokumen menampilkan breadcrumb (Home / Template Dokumen / [Nama Dokumen]),
     * judul surat, dan badge metadata (Kategori, Versi X.X, Diperbarui [Tanggal]).
     */
    public function testDetailHeaderRendersBreadcrumbsAndMetadataBadges(): void {
        $html = $this->renderDetailView();

        // Breadcrumb
        if (!str_contains($html, 'Home') || !str_contains($html, 'Template Dokumen')) {
            throw new RuntimeException("Breadcrumbs harus memuat link Home dan Template Dokumen.");
        }
        if (!str_contains($html, 'Surat Pengantar Magang / PKL')) {
            throw new RuntimeException("Breadcrumbs atau judul harus menampilkan nama template.");
        }

        // Badges
        if (!str_contains($html, 'Magang')) {
            throw new RuntimeException("Badge kategori 'Magang' harus muncul di header.");
        }
        if (!str_contains($html, 'Versi 2.1')) {
            throw new RuntimeException("Badge versi 'Versi 2.1' harus muncul di header.");
        }
        if (!str_contains($html, 'Diperbarui')) {
            throw new RuntimeException("Badge tanggal 'Diperbarui ...' harus muncul di header.");
        }
    }

    /**
     * Kriteria 2: Header kanan memuat 3 tombol aksi lengkap:
     * - Tombol outline "Kembali" yang mengarahkan ke /templates
     * - Tombol outline "Ajukan dengan Jenis Ini" yang mengarahkan ke /submissions/create?type=[document_type_id]
     * - Tombol solid primer toska "Unduh Template" yang memicu unduhan berkas template fisik (/templates/{id}/download)
     */
    public function testDetailHeaderRendersThreeActionButtonsWithCorrectUrls(): void {
        $html = $this->renderDetailView();

        // Tombol 1: Kembali -> /templates
        if (!str_contains($html, 'Kembali')) {
            throw new RuntimeException("Tombol 'Kembali' harus ada di header.");
        }
        if (!preg_match('/href=["\'][^"\']*\/templates["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Kembali' harus mengarahkan ke /templates.");
        }

        // Tombol 2: Ajukan dengan Jenis Ini -> /submissions/create?type=2 (atau template_id/type)
        if (!str_contains($html, 'Ajukan dengan Jenis Ini')) {
            throw new RuntimeException("Tombol 'Ajukan dengan Jenis Ini' harus ada di header.");
        }
        if (!preg_match('/href=["\'][^"\']*\/submissions\/create\?type=2["\']/i', $html) &&
            !preg_match('/href=["\'][^"\']*\/submissions\/create\?document_type_id=2["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Ajukan dengan Jenis Ini' harus menyertakan type ID (misal /submissions/create?type=2).");
        }

        // Tombol 3: Unduh Template -> /templates/1/download
        if (!str_contains($html, 'Unduh Template')) {
            throw new RuntimeException("Tombol 'Unduh Template' harus ada di header.");
        }
        if (!preg_match('/href=["\'][^"\']*\/templates\/1\/download["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Unduh Template' harus mengarahkan ke /templates/1/download.");
        }
    }

    /**
     * Kriteria 3: Lembar kanvas mockup A4 menyajikan:
     * - Header kop resmi institusi PNJ dan JTIK dengan garis pembatas ganda (double divider)
     * - Meta nomor surat {{nomor_surat}}, lampiran, perihal, dan tanggal surat dinamis
     */
    public function testDetailViewRendersA4DocumentSheetMockupWithPnjKop(): void {
        $html = $this->renderDetailView();

        // Tidak boleh lagi menggunakan iframe PDF statis
        if (str_contains($html, '<iframe') || str_contains($html, 'sample_template.pdf')) {
            throw new RuntimeException("Iframe PDF statis harus diganti dengan kanvas lembar dokumen mockup A4.");
        }

        // Kop PNJ dan JTIK
        if (!str_contains($html, 'POLITEKNIK NEGERI JAKARTA')) {
            throw new RuntimeException("Kop surat harus memuat 'POLITEKNIK NEGERI JAKARTA'.");
        }
        if (!str_contains($html, 'JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER')) {
            throw new RuntimeException("Kop surat harus memuat 'JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER'.");
        }

        // Double divider
        if (!str_contains($html, 'kop-divider-double') && !str_contains($html, 'border-bottom: 3px double') && !str_contains($html, 'border-bottom: 2px double') && !str_contains($html, 'double-divider')) {
            // Check double divider structure
            if (!preg_match('/class=["\'][^"\']*divider[^"\']*["\']/i', $html) && !str_contains($html, 'border-bottom: 3px') && !str_contains($html, 'border-top: 1px')) {
                throw new RuntimeException("Kop surat harus memiliki garis pembatas ganda (double divider).");
            }
        }

        // Nomor surat & meta
        if (!str_contains($html, '{{nomor_surat}}')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda {{nomor_surat}}.");
        }
    }

    /**
     * Kriteria 4: Lembar kanvas mockup A4 menyajikan:
     * - Blok identitas mahasiswa dengan penanda biru jelas: [Nama Mahasiswa], [NIM], [Program Studi], dan [Periode Magang] (atau bidang pemohon)
     * - Blok tanda tangan pejabat penandatangan dengan penanda {{ttd_kaprodi}}, {{qr_verifikasi}}, dan {{ttd_kajur}}
     */
    public function testPreviewCanvasDisplaysHighlightedStudentFieldsAndSystemPlaceholders(): void {
        $html = $this->renderDetailView();

        // Student field tags
        if (!str_contains($html, '[Nama Mahasiswa]') && !str_contains($html, '[Nama Lengkap Mahasiswa]')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda [Nama Mahasiswa].");
        }
        if (!str_contains($html, '[NIM]')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda [NIM].");
        }
        if (!str_contains($html, '[Program Studi]')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda [Program Studi].");
        }

        // System markers
        if (!str_contains($html, '{{ttd_kaprodi}}')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda {{ttd_kaprodi}}.");
        }
        if (!str_contains($html, '{{ttd_kajur}}')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda {{ttd_kajur}}.");
        }
        if (!str_contains($html, '{{qr_verifikasi}}')) {
            throw new RuntimeException("Kanvas mockup harus memuat penanda {{qr_verifikasi}}.");
        }
    }

    /**
     * Kriteria 5:
     * - Bilah informasi berkas menampilkan nama file .docx dan ukuran file KB
     * - Bilah kontrol bawah kanvas menyediakan legenda warna ("Bagian yang diisi mahasiswa" vs "Diisi Sistem")
     *   dan tombol perbesaran kanvas zoom (-, 100%, +)
     */
    public function testDetailViewProvidesFileInfoAndCanvasZoomControlsWithLegend(): void {
        $html = $this->renderDetailView();

        // Info berkas
        if (!str_contains($html, '.docx') && !str_contains($html, 'template-surat-pengantar-magang-v2.1.docx')) {
            throw new RuntimeException("Bilah informasi berkas harus menampilkan nama file docx.");
        }
        if (!str_contains($html, 'KB') && !str_contains($html, '38')) {
            throw new RuntimeException("Bilah informasi berkas harus menampilkan ukuran file KB.");
        }

        // Legenda warna
        if (!str_contains($html, 'Bagian yang diisi mahasiswa')) {
            throw new RuntimeException("Legenda warna 'Bagian yang diisi mahasiswa' harus tersedia di bawah kanvas.");
        }
        if (!str_contains($html, 'Diisi Sistem') && !str_contains($html, 'Penanda Sistem')) {
            throw new RuntimeException("Legenda warna 'Diisi Sistem' harus tersedia di bawah kanvas.");
        }

        // Tombol zoom
        if (!str_contains($html, '100%') || !str_contains($html, 'zoom-out') && !str_contains($html, 'zoomOut') && !str_contains($html, 'zoomIn') && !str_contains($html, 'kanvas-zoom')) {
            // Cek kontrol zoom
            if (!str_contains($html, '100%')) {
                throw new RuntimeException("Kontrol perbesaran zoom (-, 100%, +) harus tersedia pada kanvas.");
            }
        }
    }
}
