<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffDocumentTypeFormStylingAndInteractivityTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssContainsDocTypeGridAndSectionCardRules',
            'testStaffCssContainsFormControlsAndRadioCardsRules',
            'testCreateAndEditViewsRenderDocTypeGridAndRadioCards',
            'testViewsContainSmoothToggleInteractivityLogic',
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

    private function renderCreateView(array $data = []): string {
        $units = $data['units'] ?? [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $defaultUnitId = $data['defaultUnitId'] ?? 501;
        $defaultUnitType = $data['defaultUnitType'] ?? 'jurusan';

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        return ob_get_clean() ?: '';
    }

    private function renderEditView(array $data = []): string {
        $type = $data['type'] ?? [
            'id'                  => 2,
            'name'                => 'Surat Pengantar Magang / PKL',
            'category'            => 'Magang',
            'category_badge'      => 'Magang',
            'description'         => 'Surat pengantar kegiatan magang.',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 501,
            'academic_unit_name'  => 'Jurusan Teknik Komputer',
        ];
        $units = $data['units'] ?? [
            ['id' => 501, 'name' => 'Jurusan Teknik Komputer', 'code' => 'JTK', 'type' => 'jurusan'],
            ['id' => 5011, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk .doc-type-grid dan .form-section-card
     * Sesuai Figma #255:1050 & #252:237
     */
    public function testStaffCssContainsDocTypeGridAndSectionCardRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $css = file_get_contents($cssPath) ?: '';

        // 1. .doc-type-grid layout 2 kolom
        if (!str_contains($css, '.doc-type-grid')) {
            throw new RuntimeException("Kelas CSS '.doc-type-grid' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.doc-type-grid[^{]*\{[^}]*grid-template-columns/si', $css)) {
            throw new RuntimeException("Aturan '.doc-type-grid' harus menggunakan 'grid-template-columns' untuk 2 kolom.");
        }

        // 2. .form-section-card
        if (!str_contains($css, '.form-section-card')) {
            throw new RuntimeException("Kelas CSS '.form-section-card' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.form-section-card[^{]*\{[^}]*#FFFFFF/si', $css)) {
            throw new RuntimeException("Aturan '.form-section-card' harus berlatar '#FFFFFF'.");
        }
        if (!preg_match('/\.form-section-card[^{]*\{[^}]*#DDE3EC/si', $css)) {
            throw new RuntimeException("Aturan '.form-section-card' harus memiliki border '#DDE3EC'.");
        }
        if (!preg_match('/\.form-section-card[^{]*\{[^}]*border-radius:\s*6px/si', $css)) {
            throw new RuntimeException("Aturan '.form-section-card' harus memiliki border-radius '6px'.");
        }
        if (!preg_match('/\.form-section-card[^{]*\{[^}]*padding:\s*24px/si', $css)) {
            throw new RuntimeException("Aturan '.form-section-card' harus memiliki padding '24px'.");
        }
        if (!preg_match('/\.form-section-card[^{]*\{[^}]*box-shadow:[^}]*rgba\(0,\s*0,\s*0,\s*0\.05\)/si', $css)) {
            throw new RuntimeException("Aturan '.form-section-card' harus memiliki shadow tipis 0 1px 2px rgba(0,0,0,0.05).");
        }
    }

    /**
     * Memastikan public/css/staff.css memuat aturan form control kustom dan radio cards pilihan alur
     */
    public function testStaffCssContainsFormControlsAndRadioCardsRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath) ?: '';

        // Form control kustom
        if (!str_contains($css, '.form-control-signet')) {
            throw new RuntimeException("Kelas CSS '.form-control-signet' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.form-field-label')) {
            throw new RuntimeException("Kelas CSS '.form-field-label' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.form-field-label[^{]*\{[^}]*text-transform:\s*uppercase/si', $css)) {
            throw new RuntimeException("Aturan '.form-field-label' harus memiliki 'text-transform: uppercase'.");
        }
        if (!str_contains($css, '.form-field-subtext')) {
            throw new RuntimeException("Kelas CSS '.form-field-subtext' belum didefinisikan pada public/css/staff.css.");
        }

        // Radio cards pilihan alur
        if (!str_contains($css, '.radio-cards-row')) {
            throw new RuntimeException("Kelas CSS '.radio-cards-row' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.radio-card-option')) {
            throw new RuntimeException("Kelas CSS '.radio-card-option' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.radio-card-option[^{]*\{[^}]*transition/si', $css)) {
            throw new RuntimeException("Aturan '.radio-card-option' harus memiliki transisi border.");
        }
    }

    /**
     * Memastikan view create dan edit me-render .doc-type-grid, .form-section-card, dan radio cards pilihan alur
     */
    public function testCreateAndEditViewsRenderDocTypeGridAndRadioCards(): void {
        $createHtml = $this->renderCreateView();
        $editHtml = $this->renderEditView();

        foreach (['create' => $createHtml, 'edit' => $editHtml] as $viewName => $html) {
            if (!str_contains($html, 'class="doc-type-grid"')) {
                throw new RuntimeException("View {$viewName} tidak me-render container '.doc-type-grid'.");
            }
            if (!str_contains($html, 'class="form-section-card"')) {
                throw new RuntimeException("View {$viewName} tidak me-render kartu '.form-section-card'.");
            }
            if (!str_contains($html, 'class="form-control-signet"')) {
                throw new RuntimeException("View {$viewName} tidak me-render input '.form-control-signet'.");
            }
            if (!str_contains($html, 'class="radio-cards-row"')) {
                throw new RuntimeException("View {$viewName} tidak me-render container radio cards '.radio-cards-row'.");
            }
            if (!str_contains($html, 'class="radio-card-option')) {
                throw new RuntimeException("View {$viewName} tidak me-render pilihan kartu '.radio-card-option'.");
            }
            if (!str_contains($html, 'Antrean TU')) {
                throw new RuntimeException("View {$viewName} tidak me-render opsi 'Antrean TU'.");
            }
            if (!str_contains($html, 'Langsung ke dosen')) {
                throw new RuntimeException("View {$viewName} tidak me-render opsi 'Langsung ke dosen'.");
            }
        }
    }

    /**
     * Memastikan interaksi toggle JavaScript bekerja untuk menyembunyikan/menampilkan field pemeriksa TU
     */
    public function testViewsContainSmoothToggleInteractivityLogic(): void {
        $createHtml = $this->renderCreateView();
        $editHtml = $this->renderEditView();

        foreach (['create' => $createHtml, 'edit' => $editHtml] as $viewName => $html) {
            if (!str_contains($html, 'examiner-field-wrapper')) {
                throw new RuntimeException("View {$viewName} tidak memiliki elemen dengan id 'examiner-field-wrapper'.");
            }
            // Memastikan script JS memiliki fungsi sinkronisasi / toggle untuk review scope / flow choice
            if (!preg_match('/function\s+syncReviewScope|function\s+handleFlowChoiceChange/i', $html)) {
                throw new RuntimeException("View {$viewName} tidak memiliki fungsi JS untuk toggle flow choice.");
            }
        }
    }
}
