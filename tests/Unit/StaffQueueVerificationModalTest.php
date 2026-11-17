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
    }
}
