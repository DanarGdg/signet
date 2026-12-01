<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffQueueDynamicFileSizeAndV2Test {

    public function runAll(): array {
        $results = [];
        $methods = [
            'testFormatFileSizeHelper',
            'testResolveDocumentFileSizeWithDatabaseAndPhysicalFallback',
            'testDetailViewEliminatesHardcodedDocNameAndRendersDynamicFileInfo',
            'testDetailViewDisablesV2TabWhenVersionsLessThanTwo',
            'testCssDisabledVersionPillStyle',
            'testDetailViewRenderWithOneVersionAndTwoVersions',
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

    /**
     * Seam 1: Helper format_file_size
     * Memastikan konversi bita ke KB (<1MB) dan MB (>=1MB) dengan 1 desimal.
     */
    public function testFormatFileSizeHelper(): void {
        if (!function_exists('format_file_size')) {
            throw new RuntimeException("Helper function format_file_size() belum didefinisikan");
        }

        // Test bytes < 1MB (harus format KB integer bulat)
        if (format_file_size(500) !== '1 KB') {
            throw new RuntimeException("500 bytes harus diformat '1 KB', hasil: " . format_file_size(500));
        }

        if (format_file_size(71213) !== '70 KB') {
            throw new RuntimeException("71213 bytes harus diformat '70 KB', hasil: " . format_file_size(71213));
        }

        if (format_file_size(1024 * 500) !== '500 KB') {
            throw new RuntimeException("500 KB harus diformat '500 KB', hasil: " . format_file_size(1024 * 500));
        }

        // Test bytes >= 1MB (harus format MB dengan 1 desimal jika bukan integer bulat)
        if (format_file_size(1048576) !== '1 MB' && format_file_size(1048576) !== '1.0 MB') {
            throw new RuntimeException("1048576 bytes harus diformat '1 MB' atau '1.0 MB', hasil: " . format_file_size(1048576));
        }

        // 1.5 MB = 1572864 bytes
        if (format_file_size(1572864) !== '1.5 MB') {
            throw new RuntimeException("1572864 bytes harus diformat '1.5 MB', hasil: " . format_file_size(1572864));
        }

        // 2.36 MB = 2474639 bytes
        if (format_file_size(2474639) !== '2.4 MB') {
            throw new RuntimeException("2474639 bytes harus diformat '2.4 MB', hasil: " . format_file_size(2474639));
        }

        // 0 atau null
        if (format_file_size(0) !== '0 KB') {
            throw new RuntimeException("0 bytes harus diformat '0 KB', hasil: " . format_file_size(0));
        }
    }

    /**
     * Seam 1: Resolusi ukuran berkas bertingkat
     * 1. Membaca document_versions.file_size
     * 2. Fallback ke physical filesize() di storage server
     */
    public function testResolveDocumentFileSizeWithDatabaseAndPhysicalFallback(): void {
        if (!function_exists('resolve_document_file_size')) {
            throw new RuntimeException("Helper function resolve_document_file_size() belum didefinisikan");
        }

        // Kasus 1: Versi memiliki file_size positif
        $version = ['file_size' => 71213, 'file_path' => 'dummy.pdf'];
        $doc = ['file_size' => 0, 'file_path' => 'dummy.pdf'];
        $resolved = resolve_document_file_size($doc, $version);
        if ($resolved !== 71213) {
            throw new RuntimeException("Harus mengambil file_size dari version (71213), didapat: {$resolved}");
        }

        // Kasus 2: Version kosong, doc memiliki file_size
        $docWithFileSize = ['file_size' => 52400, 'file_path' => 'dummy.pdf'];
        $resolvedDoc = resolve_document_file_size($docWithFileSize, null);
        if ($resolvedDoc !== 52400) {
            throw new RuntimeException("Harus mengambil file_size dari document (52400), didapat: {$resolvedDoc}");
        }

        // Kasus 3: Keduanya tidak memiliki file_size (0/null), tapi berkas fisik ada di disk
        $tempFile = BASE_PATH . '/storage/uploads/documents/test_dummy_fallback.pdf';
        @mkdir(dirname($tempFile), 0777, true);
        file_put_contents($tempFile, str_repeat('A', 2048)); // 2048 bytes (2 KB)
        try {
            $docPhysical = ['file_size' => 0, 'file_path' => 'storage/uploads/documents/test_dummy_fallback.pdf'];
            $resolvedPhysical = resolve_document_file_size($docPhysical, null);
            if ($resolvedPhysical !== 2048) {
                throw new RuntimeException("Fallback filesize fisik harus 2048, didapat: {$resolvedPhysical}");
            }
        } finally {
            if (file_exists($tempFile)) {
                unlink($tempFile);
            }
        }
    }

    /**
     * Seam 2: View detail.php mengeliminasi hardcoded string template dan 48 KB
     */
    public function testDetailViewEliminatesHardcodedDocNameAndRendersDynamicFileInfo(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        $view = file_get_contents($viewPath);

        // Pastikan tidak ada hardcoded template-...-v2.1.docx · 48 KB
        if (strpos($view, "docx · 48 KB") !== false || strpos($view, "48 KB") !== false) {
            throw new RuntimeException("detail.php masih memuat teks hardcoded '48 KB' atau 'docx · 48 KB'");
        }

        // Pastikan memanggil format_file_size atau resolve_document_file_size
        if (strpos($view, 'format_file_size') === false && strpos($view, 'resolve_document_file_size') === false) {
            throw new RuntimeException("detail.php belum menggunakan helper format_file_size atau resolve_document_file_size");
        }
    }

    /**
     * Seam 2: Dropdown pemilih versi hanya tampil jika versi > 1 dan menyertakan label peran
     */
    public function testDetailViewDisablesV2TabWhenVersionsLessThanTwo(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        $view = file_get_contents($viewPath);

        if (!str_contains($view, 'count($versionOptions) > 1') || !str_contains($view, 'id="docVersionSelect"')) {
            throw new RuntimeException("detail.php harus merender select#docVersionSelect secara kondisional ketika jumlah versi > 1");
        }

        if (!str_contains($view, 'function switchDocVersion(ver)')) {
            throw new RuntimeException("Fungsi switchDocVersion(ver) harus tersedia pada detail.php");
        }
    }

    /**
     * Seam 2: CSS styling .staff-version-select (dan mempertahankan kompatibilitas .btn-version-pill:disabled)
     */
    public function testCssDisabledVersionPillStyle(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("staff.css tidak ditemukan di {$cssPath}");
        }

        $css = file_get_contents($cssPath);

        if (!str_contains($css, '.staff-version-select')) {
            throw new RuntimeException(".staff-version-select tidak ditemukan dalam staff.css");
        }

        if (!preg_match('/\.btn-version-pill(?::disabled|\.disabled)\s*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException(".btn-version-pill:disabled tidak ditemukan dalam staff.css");
        }

        $block = $matches[1];

        if (stripos($block, 'cursor') === false || stripos($block, 'not-allowed') === false) {
            throw new RuntimeException(".btn-version-pill:disabled harus memiliki properti 'cursor: not-allowed'");
        }

        if (stripos($block, 'opacity') === false) {
            throw new RuntimeException(".btn-version-pill:disabled harus memiliki pengaturan opacity redup");
        }
    }

    /**
     * Seam 2 & 3: Render view detail.php dengan 1 versi vs 2 versi
     */
    public function testDetailViewRenderWithOneVersionAndTwoVersions(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        
        // Data dasar mock
        $document = [
            'id' => 999,
            'title' => 'Surat Rekomendasi Magang',
            'submission_code' => 'PGJ-2026-TEST',
            'created_at' => '2026-11-17 10:00:00',
            'status' => 'checking_staff',
            'file_path' => 'storage/uploads/documents/surat_permohonan_v1.pdf',
            'file_size' => 71213,
        ];
        $documentType = ['name' => 'Surat Rekomendasi Magang'];
        $submitter = ['name' => 'Budi Mahasiswa', 'nim' => '4332301002'];
        $steps = [];
        $defaultSteps = [];
        $signatures = [];
        $lecturersList = [];
        $backTab = 'needs-review';
        $pdfUrl = '/documents/preview/999';

        // 1. Render dengan 1 versi (v2 belum ada)
        $versions = [
            [
                'id' => 1,
                'document_id' => 999,
                'version_number' => 1,
                'file_path' => 'storage/uploads/documents/surat_permohonan_v1.pdf',
                'file_size' => 71213,
            ]
        ];
        $hasVersion2 = false;

        ob_start();
        include $viewPath;
        $htmlV1 = ob_get_clean();

        if (str_contains($htmlV1, 'template-') && str_contains($htmlV1, '48 KB')) {
            throw new RuntimeException("HTML hasil render masih memuat template hardcode '48 KB'");
        }
        if (!str_contains($htmlV1, 'surat_permohonan_v1.pdf') || !str_contains($htmlV1, '70 KB')) {
            throw new RuntimeException("HTML hasil render tidak memuat nama berkas riil dan ukuran riil (surat_permohonan_v1.pdf · 70 KB)");
        }
        // Tanpa versi > 1, dropdown versi tidak dirender
        if (str_contains($htmlV1, 'id="docVersionSelect"')) {
            throw new RuntimeException("Dropdown versi tidak boleh dirender pada dokumen 1 versi");
        }

        // 2. Render dengan revisi TU (v2 non-final oleh staff_tu)
        $versions = [
            [
                'id' => 2,
                'document_id' => 999,
                'version_number' => 2,
                'file_path' => 'storage/uploads/documents/surat_permohonan_v2.pdf',
                'file_size' => 1572864, // 1.5 MB
                'uploader_role' => 'staff_tu',
                'is_final' => 0,
            ],
            $versions[0],
        ];
        $hasTuRevision = true;

        ob_start();
        include $viewPath;
        $htmlV2 = ob_get_clean();

        if (!str_contains($htmlV2, 'id="docVersionSelect"') || !str_contains($htmlV2, 'Perbaikan Staff TU')) {
            throw new RuntimeException("Dropdown docVersionSelect dengan label peran harus dirender ketika versi > 1");
        }
    }
}


