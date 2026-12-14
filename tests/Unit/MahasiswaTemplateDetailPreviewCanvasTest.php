<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentTemplate;
use Core\Database;
use RuntimeException;
use Tests\Support\SeededTemplateFixtures;

require_once dirname(__DIR__) . '/Support/SeededTemplateFixtures.php';

class MahasiswaTemplateDetailPreviewCanvasTest {
    private DocumentTemplate $templateModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->templateModel = new DocumentTemplate();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDetailHeaderRendersBreadcrumbsAndMetadataBadges',
            'testDetailHeaderRendersThreeActionButtonsWithCorrectUrls',
            'testPdfTemplatesRenderPlainNativeIframeAndRealFileInfoForMagangLombaAndSbm',
            'testDetailViewRemovesA4MockupCssZoomControlsLegendAndObsoleteFileBarTexts',
            'testDocxTemplateDoesNotRenderIframeAndShowsPdfOnlyNoticeWithDownloadButton',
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
            'file_path'           => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            'file_name'           => 'template_pengantar_magang_prodi_TI.pdf',
            'file_size_kb'        => 4,
            'updated_at'          => '2026-08-12 10:00:00',
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{ttd_2}}', '{{qr_verifikasi}}'],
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
     * Header detail dokumen menampilkan judul surat dan badge metadata (Kategori, Versi X.X, Diperbarui [Tanggal])
     * tanpa breadcrumb inline di badan halaman (breadcrumb dipusatkan di topbar).
     */
    public function testDetailHeaderRendersBreadcrumbsAndMetadataBadges(): void {
        $html = $this->renderDetailView();

        if (str_contains($html, '<nav ') || str_contains($html, 'Breadcrumb Navigasi')) {
            throw new RuntimeException("Badan halaman detail template tidak boleh lagi merender breadcrumb inline.");
        }
        if (!str_contains($html, 'Surat Pengantar Magang / PKL')) {
            throw new RuntimeException("Judul harus menampilkan nama template.");
        }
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
     * Header kanan memuat 3 tombol aksi lengkap: Kembali, Ajukan dengan Jenis Ini, Unduh Template.
     */
    public function testDetailHeaderRendersThreeActionButtonsWithCorrectUrls(): void {
        $html = $this->renderDetailView();

        if (!str_contains($html, 'Kembali') || !preg_match('/href=["\'][^"\']*\/templates["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Kembali' harus ada dan mengarah ke /templates.");
        }
        if (!str_contains($html, 'Ajukan dengan Jenis Ini') || !preg_match('/href=["\'][^"\']*\/submissions\/create\?type=2["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Ajukan dengan Jenis Ini' harus mengarah ke /submissions/create?type=2.");
        }
        if (!str_contains($html, 'Unduh Template') || !preg_match('/href=["\'][^"\']*\/templates\/1\/download["\']/i', $html)) {
            throw new RuntimeException("Tombol 'Unduh Template' harus mengarah ke /templates/1/download.");
        }
    }

    /**
     * Template dual-file DOCX + PDF pratinjau (Magang TI ID 1, REC-LOMBA ID 7, SBM-01 ID 10)
     * merender native <iframe> menuju URL pratinjau PDF, bilah info berkas DOCX aktual,
     * serta opsi unduh Word (DOCX) dan PDF (ADR-0023).
     */
    public function testPdfTemplatesRenderPlainNativeIframeAndRealFileInfoForMagangLombaAndSbm(): void {
        foreach (SeededTemplateFixtures::SEEDED_DOCX_TEMPLATES as $templateId => $expectedDocxFileName) {
            $detail = $this->templateModel->getDetailsById($templateId, 2);
            if (!$detail) {
                throw new RuntimeException("Template ID {$templateId} harus ditemukan untuk Mahasiswa TI (unit 2).");
            }

            $physicalDocxPath = BASE_PATH . '/storage/templates/' . $expectedDocxFileName;
            $expectedSize = format_file_size((int) filesize($physicalDocxPath));

            if (($detail['file_format_label'] ?? '') !== 'DOCX') {
                throw new RuntimeException("DocumentTemplate::getDetailsById({$templateId}) harus menetapkan file_format_label = 'DOCX' (ADR-0023).");
            }
            if (empty($detail['can_preview_inline']) || empty($detail['has_separate_preview_pdf'])) {
                throw new RuntimeException("DocumentTemplate::getDetailsById({$templateId}) harus menandai can_preview_inline dan has_separate_preview_pdf = true.");
            }

            $html = $this->renderDetailView(['template' => $detail]);

            // Native <iframe> mengarah ke URL pratinjau inline (/templates/{id}/preview)
            $previewPattern = '/<iframe\b[^>]*\bsrc=["\'][^"\']*\/templates\/' . $templateId . '\/preview["\'][^>]*>/i';
            if (!preg_match($previewPattern, $html)) {
                throw new RuntimeException("Template dual-file ID {$templateId} harus merender elemen native <iframe> menuju /templates/{$templateId}/preview.");
            }

            // Bilah info berkas ringkas menampilkan nama asli DOCX, format DOCX, ukuran aktual, serta opsi unduh PDF
            if (!str_contains($html, $expectedDocxFileName)) {
                throw new RuntimeException("Bilah info berkas ID {$templateId} harus menampilkan nama berkas asli {$expectedDocxFileName}.");
            }
            if (!str_contains($html, 'DOCX')) {
                throw new RuntimeException("Bilah info berkas ID {$templateId} harus menampilkan format aktual DOCX.");
            }
            if (!str_contains($html, $expectedSize)) {
                throw new RuntimeException("Bilah info berkas ID {$templateId} harus menampilkan ukuran berkas aktual ({$expectedSize}).");
            }
            if (!str_contains($html, "/templates/{$templateId}/download?format=pdf")) {
                throw new RuntimeException("Halaman detail ID {$templateId} harus menyediakan opsi unduh PDF (/templates/{$templateId}/download?format=pdf).");
            }
            if (str_contains($html, 'Format Microsoft Word (.docx)') || str_contains($html, '38 KB')) {
                throw new RuntimeException("Bilah info berkas ID {$templateId} tidak boleh menampilkan nilai hardcoded Format Microsoft Word (.docx) atau 38 KB.");
            }
        }
    }

    /**
     * Memastikan seluruh kanvas mockup A4 HTML/CSS, kontrol zoom + JS zoom, legenda warna,
     * teks "Dilengkapi penanda otomatis", dan tautan "Unduh Berkas Mentah" dihapus total.
     */
    public function testDetailViewRemovesA4MockupCssZoomControlsLegendAndObsoleteFileBarTexts(): void {
        $detail = $this->templateModel->getDetailsById(7, 2);
        if (!$detail) {
            throw new RuntimeException("Template REC-LOMBA (ID 7) harus ditemukan.");
        }

        $html = $this->renderDetailView(['template' => $detail]);

        $forbiddenTokens = [
            // Kanvas mockup A4 HTML & CSS
            'document-sheet-a4',
            'document-sheet-viewport',
            'document-preview-wrapper',
            'kop-container',
            'kop-divider-double',
            'field-tag-student',
            'field-tag-system',
            'POLITEKNIK NEGERI JAKARTA',
            'JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER',
            '[Nama Mahasiswa]',
            '[Periode Magang]',
            'Permohonan Praktik Kerja Lapangan (PKL) / Magang',
            // Kontrol zoom & skrip JS zoom
            'btnZoomIn',
            'btnZoomOut',
            'zoomLevelText',
            'zoomCanvas',
            'resetCanvasZoom',
            'applyZoom',
            'canvas-zoom-group',
            'Reset Zoom',
            // Legenda warna
            'canvas-legend-group',
            'Bagian yang diisi mahasiswa',
            'Diisi Sistem (Jangan Dihapus / Diubah)',
            // Teks/tautan dihapus pada bilah info berkas
            'Dilengkapi penanda otomatis',
            'Unduh Berkas Mentah',
            'Format Microsoft Word (.docx)',
        ];

        foreach ($forbiddenTokens as $token) {
            if (str_contains($html, $token)) {
                throw new RuntimeException("Halaman detail template masih mengandung elemen/teks yang harus dihapus: '{$token}'.");
            }
        }
    }

    /**
     * Bila berkas aktif template berformat .docx, halaman tidak merender <iframe>,
     * menampilkan format DOCX + ukuran aktual di bilah info, serta menampilkan pesan bahwa
     * pratinjau langsung hanya tersedia untuk PDF beserta tombol unduh berkas .docx.
     */
    public function testDocxTemplateDoesNotRenderIframeAndShowsPdfOnlyNoticeWithDownloadButton(): void {
        $docxTemplate = [
            'id'                  => 99,
            'name'                => 'Template Surat Tugas Khusus',
            'document_type_id'    => 6,
            'type_name'           => 'Surat Tugas Khusus',
            'type_category'       => 'Kegiatan',
            'version'             => 'v1.2',
            'unit_name'           => 'Jurusan Teknik Informatika dan Komputer',
            'file_path'           => 'storage/templates/template-surat-tugas-v1.2.docx',
            'file_name'           => 'template-surat-tugas-v1.2.docx',
            'file_size_kb'        => 42,
            'updated_at'          => '2026-11-24 08:00:00',
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}'],
        ];

        $html = $this->renderDetailView(['template' => $docxTemplate]);

        if (str_contains(strtolower($html), '<iframe')) {
            throw new RuntimeException("Template berformat .docx tidak boleh merender elemen <iframe>.");
        }
        if (!str_contains($html, 'template-surat-tugas-v1.2.docx')) {
            throw new RuntimeException("Bilah info berkas harus menampilkan nama berkas .docx asli.");
        }
        if (!str_contains($html, 'DOCX') || str_contains($html, 'Format Microsoft Word (.docx)')) {
            throw new RuntimeException("Bilah info berkas harus menampilkan format aktual DOCX tanpa label hardcoded Format Microsoft Word (.docx).");
        }
        if (!str_contains($html, '42 KB')) {
            throw new RuntimeException("Bilah info berkas harus menampilkan ukuran berkas dari versi aktif (42 KB).");
        }
        if (!str_contains(strtolower($html), 'hanya tersedia untuk berkas pdf')) {
            throw new RuntimeException("Fallback .docx harus menampilkan pesan bahwa pratinjau langsung hanya tersedia untuk berkas PDF.");
        }

        // Harus ada tombol unduh pada area fallback (total minimal 2 link ke /templates/99/download: header + fallback)
        $matches = [];
        preg_match_all('/href=["\'][^"\']*\/templates\/99\/download["\']/i', $html, $matches);
        if (count($matches[0] ?? []) < 2) {
            throw new RuntimeException("Fallback .docx harus menyediakan tombol unduh yang mengarah ke /templates/99/download.");
        }
    }
}
