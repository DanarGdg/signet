<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffQueueVerificationModalTest {

    public function runAll(): array {
        $results = [];
        $methods = [
            'testModalBackdropCssDoesNotUseBlurAndUsesHighContrastDark',
            'testDocIframeContainerIsIsolatedWithPointerEventsNoneDuringModalOpen',
            'testModalDialogAvoidsHeavyScaleTransformAnimation',
            'testDetailViewContainsChangeRouteModalAndTriggerHooks',
            'testDetailViewSeparatesDocumentTypeFromPerihal',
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

    public function testModalBackdropCssDoesNotUseBlurAndUsesHighContrastDark(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("staff.css tidak ditemukan di {$cssPath}");
        }

        $css = file_get_contents($cssPath);
        
        // Cari blok .staff-modal-backdrop { ... }
        if (!preg_match('/\.staff-modal-backdrop\s*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException("Aturan .staff-modal-backdrop tidak ditemukan dalam staff.css");
        }

        $block = $matches[1];

        // Pastikan tidak ada backdrop-filter: blur
        if (stripos($block, 'backdrop-filter') !== false && stripos($block, 'blur') !== false) {
            throw new RuntimeException(".staff-modal-backdrop masih menggunakan backdrop-filter: blur yang memicu GPU lag");
        }

        // Pastikan menggunakan latar background: rgba(15, 23, 42, 0.65)
        if (!preg_match('/background\s*:\s*rgba\(\s*15\s*,\s*23\s*,\s*42\s*,\s*0\.65\s*\)/i', $block)) {
            throw new RuntimeException(".staff-modal-backdrop harus menggunakan background: rgba(15, 23, 42, 0.65)");
        }
    }

    public function testDocIframeContainerIsIsolatedWithPointerEventsNoneDuringModalOpen(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath);

        // Harus ada selektor yang menonaktifkan pointer-events pada iframe saat modal aktif / body.modal-open
        $hasIframePointerEventsRule = preg_match(
            '/(?:body\.modal-open|\.modal-open)\s+[^\{]*(?:\.doc-iframe-container-full|\.doc-preview-iframe-full|iframe)[^\{]*\{[^}]*pointer-events\s*:\s*none/is',
            $css
        );

        if (!$hasIframePointerEventsRule) {
            throw new RuntimeException("Tidak ditemukan aturan CSS untuk mengisolasi pointer-events pada kontainer iframe dokumen saat .modal-open");
        }
    }

    public function testModalDialogAvoidsHeavyScaleTransformAnimation(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath);

        // Cari blok .staff-modal-dialog { ... }
        if (!preg_match('/\.staff-modal-dialog\s*\{([^}]+)\}/s', $css, $matches)) {
            throw new RuntimeException("Aturan .staff-modal-dialog tidak ditemukan dalam staff.css");
        }

        $dialogBlock = $matches[1];

        // Cek jika .staff-modal-dialog memanggil animasi zoom/scale
        if (preg_match('/animation\s*:\s*zoomInModal/i', $dialogBlock)) {
            // Periksa apakah keyframes zoomInModal memanipulasi scale
            if (preg_match('/@keyframes\s+zoomInModal\s*\{([^}]+(?:\{[^}]+\}[^}]+)*)\}/s', $css, $kfMatches)) {
                $kfContent = $kfMatches[1];
                if (stripos($kfContent, 'scale(') !== false) {
                    throw new RuntimeException(".staff-modal-dialog masih menggunakan transformasi scale(...) pada animasi pembukaan modal");
                }
            }
        }
    }

    public function testDetailViewContainsChangeRouteModalAndTriggerHooks(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        $view = file_get_contents($viewPath);

        // Pastikan modal-change-route di-include atau didefinisikan
        if (strpos($view, 'change-route-modal.php') === false && strpos($view, 'id="modal-change-route"') === false) {
            throw new RuntimeException("Modal ubah alur (change-route-modal.php) tidak ditemukan dalam detail.php");
        }

        // Pastikan ada tombol / hook untuk openChangeRouteModal atau startForwardFlow
        if (strpos($view, 'startForwardFlow') === false) {
            throw new RuntimeException("Hook startForwardFlow tidak ditemukan dalam detail.php");
        }

        // Pastikan kotak informasi "Verifikator / Penandatangan Definitif" tidak lagi dirender
        if (strpos($view, '<span>Verifikator / Penandatangan</span>') !== false || strpos($view, '>Definitif<') !== false) {
            throw new RuntimeException("Blok informasi 'Verifikator / Penandatangan Definitif' harus dihapus dari detail.php");
        }

        // Pastikan FlowBuilder menyaring langkah staff_tu / step_order = 0 agar tidak duplikat dengan Langkah 1 terkunci
        if (strpos($view, "role_type || '') !== 'staff_tu'") === false || strpos($view, 'Number(s.step_order) !== 0') === false) {
            throw new RuntimeException("FlowBuilder harus menyaring langkah staff_tu / step_order = 0 dari initialStepsData");
        }

        // Pastikan tombol Simpan Alur memiliki state disabled default, styling :disabled, dan validasi kriteria lengkap
        $modalPath = BASE_PATH . '/app/Views/staff/document-queue/modals/change-route-modal.php';
        $modalHtml = file_get_contents($modalPath);
        if (!is_string($modalHtml) || !preg_match('/<button[^>]*id="btnSubmitChangeRoute"[^>]*disabled/i', $modalHtml)) {
            throw new RuntimeException("Tombol Simpan Alur (#btnSubmitChangeRoute) harus memiliki class .btn-change-route-submit dan atribut disabled bawaan");
        }
        $css = file_get_contents(BASE_PATH . '/public/css/staff.css');
        if (!is_string($css) || strpos($css, '.btn-change-route-submit:disabled') === false) {
            throw new RuntimeException("staff.css harus mendefinisikan gaya .btn-change-route-submit:disabled");
        }
        if (strpos($view, 'hasMissingFunctionalVerifier') === false || strpos($view, 'reasonFilled') === false) {
            throw new RuntimeException("FlowBuilder::updateValidation() harus memeriksa penandatangan, verifikator fungsional, dan alasan perubahan alur");
        }
    }

    public function testDetailViewSeparatesDocumentTypeFromPerihal(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/document-queue/detail.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("detail.php tidak ditemukan di {$viewPath}");
        }

        // Setup mock data di mana title/subject adalah string arbitrary "testestest",
        // sementara jenis dokumen adalah master model "Surat Keterangan Mahasiswa Aktif".
        $document = [
            'id' => 263,
            'title' => 'testestest',
            'subject' => 'testestest',
            'submission_code' => 'PGJ-2026-7163',
            'status' => 'checking_staff',
            'document_type_id' => 1,
            'created_at' => '2026-11-17 14:49:06',
            'notes' => 'Catatan keperluan mendesak',
        ];
        $documentType = [
            'id' => 1,
            'name' => 'Surat Keterangan Mahasiswa Aktif',
            'code' => 'SK-AKTIF',
            'category' => 'pejabat',
        ];
        $submitter = [
            'name' => 'Dimas Prakoso',
            'nim' => '4332301001',
            'academic_unit_name' => 'Teknik Informatika',
            'class' => '5C',
        ];
        $steps = [];
        $defaultSteps = [];
        $signatures = [];
        $lecturersList = [];
        $backTab = 'needs-review';
        $pdfUrl = '/documents/preview/263';

        ob_start();
        try {
            require $viewPath;
            $html = ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw new RuntimeException("Gagal me-render detail.php: " . $e->getMessage(), 0, $e);
        }

        // 1. Ekstrak nilai Jenis Dokumen dari baris info Informasi Pengajuan
        if (!preg_match('/<span\s+class="info-row-label">Jenis dokumen<\/span>\s*<span\s+class="info-row-value">([^<]+)<\/span>/i', $html, $matchesType)) {
            throw new RuntimeException("Baris 'Jenis dokumen' pada kartu Informasi Pengajuan tidak ditemukan atau strukturnya tidak cocok.");
        }
        $renderedDocType = trim($matchesType[1]);

        // 2. Ekstrak nilai Perihal dari baris info Informasi Pengajuan
        if (!preg_match('/<span\s+class="info-row-label">Perihal<\/span>\s*<span\s+class="info-row-value">([^<]+)<\/span>/i', $html, $matchesSubject)) {
            throw new RuntimeException("Baris 'Perihal' pada kartu Informasi Pengajuan tidak ditemukan atau strukturnya tidak cocok.");
        }
        $renderedSubject = trim($matchesSubject[1]);

        // Verifikasi: Jenis dokumen HARUS merender master document_types.name, TIDAK BOLEH tertukar dengan title "testestest"
        if ($renderedDocType === 'testestest') {
            throw new RuntimeException("Baris 'Jenis dokumen' masih merender nilai title/subject 'testestest', bukan master document_types.name.");
        }

        if ($renderedDocType !== 'Surat Keterangan Mahasiswa Aktif') {
            throw new RuntimeException("Baris 'Jenis dokumen' diharapkan 'Surat Keterangan Mahasiswa Aktif', tetapi mendapat '{$renderedDocType}'.");
        }

        // Verifikasi: Perihal HARUS merender permohonan pemohon "testestest"
        if ($renderedSubject !== 'testestest') {
            throw new RuntimeException("Baris 'Perihal' diharapkan 'testestest', tetapi mendapat '{$renderedSubject}'.");
        }
    }
}

