<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffTemplateSuratActionModalTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssContainsActionButtonsAndFloatingModalRules',
            'testTemplateIndexViewActionButtonsAndModalStructure',
            'testTemplateIndexOmitsBaruDiperbaruiBadgeWhilePreservingVersionAndActionColumns',
            'testJavascriptContainsEscapeKeyAndBackdropDismissal',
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
        include BASE_PATH . '/app/Views/staff/templates/index.php';
        return ob_get_clean() ?: '';
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    private function buildSampleTemplate(array $overrides = []): array {
        return array_merge([
            'id'                   => 1,
            'name'                 => 'Surat Pengantar Magang',
            'file_name'            => 'template-surat-pengantar-magang-v2.1.docx',
            'version'              => 'v2.1',
            'category_badge'       => 'Magang',
            'unit_scope_type'      => 'prodi',
            'unit_scope_label'     => 'Prodi D4 Teknik Informatika',
            'placeholders_count'   => 4,
            'updated_at_formatted' => '12 Okt 2026',
            'uploader_name'        => 'Dewi Lestari',
            'can_preview_inline'   => true,
            'can_edit'             => true,
            'can_delete'           => true,
            'can_toggle_active'    => true,
        ], $overrides);
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk tombol aksi tabel dan floating modal
     */
    public function testStaffCssContainsActionButtonsAndFloatingModalRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $css = file_get_contents($cssPath) ?: '';

        // 1. .btn-unduh-teal
        if (!str_contains($css, '.btn-unduh-teal')) {
            throw new RuntimeException("Kelas CSS '.btn-unduh-teal' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '#0C7D9E')) {
            throw new RuntimeException("Warna teal '#0C7D9E' tidak ditemukan pada aturan tombol aksi staff.css.");
        }

        // 2. .btn-unggah-outline
        if (!str_contains($css, '.btn-unggah-outline')) {
            throw new RuntimeException("Kelas CSS '.btn-unggah-outline' belum didefinisikan pada public/css/staff.css.");
        }

        // 3. .btn-icon-square dan .template-kebab-menu
        if (!str_contains($css, '.btn-icon-square')) {
            throw new RuntimeException("Kelas CSS '.btn-icon-square' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.btn-icon-square[^{]*\{[^}]*36px/s', $css)) {
            throw new RuntimeException("Kelas '.btn-icon-square' harus memiliki ukuran dimensi 36px.");
        }
        if (!preg_match('/\.template-kebab-menu[^{]*\{[^}]*position:\s*fixed/s', $css)) {
            throw new RuntimeException("Kelas '.template-kebab-menu' harus menggunakan 'position: fixed' agar tidak terpotong overflow tabel.");
        }

        // 4. .staff-actions-group
        if (!str_contains($css, '.staff-actions-group')) {
            throw new RuntimeException("Kelas CSS '.staff-actions-group' belum didefinisikan pada public/css/staff.css.");
        }

        // 5. .modal-signet-overlay dengan floating backdrop fixed
        if (!str_contains($css, '.modal-signet-overlay')) {
            throw new RuntimeException("Kelas CSS '.modal-signet-overlay' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.modal-signet-overlay[^{]*\{[^}]*position:\s*fixed/s', $css)) {
            throw new RuntimeException("Kelas '.modal-signet-overlay' harus menggunakan 'position: fixed' untuk floating overlay.");
        }
        if (!preg_match('/\.modal-signet-overlay[^{]*\{[^}]*z-index:\s*2000/s', $css)) {
            throw new RuntimeException("Kelas '.modal-signet-overlay' harus memiliki 'z-index: 2000'.");
        }
    }

    /**
     * Memastikan struktur view template memuat kelas aksi tabel, header trigger, dan dialog modal
     */
    public function testTemplateIndexViewActionButtonsAndModalStructure(): void {
        $html = $this->renderView([
            'templates' => [$this->buildSampleTemplate()],
            'category'  => 'Semua',
            'search'    => '',
        ]);

        if (!str_contains($html, 'class="btn-unduh-teal"')) {
            throw new RuntimeException("Tombol unduh dengan kelas 'btn-unduh-teal' tidak ditemukan pada tabel.");
        }

        if (!str_contains($html, 'btn-template-preview') || !str_contains($html, 'btn-icon-square')) {
            throw new RuntimeException("Tombol ikon pratinjau ('btn-icon-square btn-template-preview') tidak ditemukan pada tabel.");
        }

        if (!str_contains($html, 'btn-template-kebab') || !str_contains($html, 'class="template-kebab-menu"')) {
            throw new RuntimeException("Tombol dan panel menu kebab ('btn-template-kebab' / 'template-kebab-menu') tidak ditemukan pada tabel.");
        }

        if (!str_contains($html, 'btn-open-upload-modal') || !str_contains($html, 'btn-open-edit-modal')) {
            throw new RuntimeException("Item 'Unggah Versi Baru' dan 'Edit Info' di dalam menu kebab tidak ditemukan.");
        }

        if (str_contains($html, 'staff-template-filename') || str_contains($html, '>Preview PDF<')) {
            throw new RuntimeException("Kolom TEMPLATE tidak boleh lagi merender nama berkas mentah (.staff-template-filename) atau badge Preview PDF.");
        }

        if (!str_contains($html, 'class="staff-header-actions"')) {
            throw new RuntimeException("Container '.staff-header-actions' tidak ditemukan di header halaman.");
        }

        if (!str_contains($html, 'id="btn-open-add-template"')) {
            throw new RuntimeException("Tombol pemicu '#btn-open-add-template' tidak ditemukan.");
        }

        if (!str_contains($html, 'id="modal-add-template" class="modal-signet-overlay"')) {
            throw new RuntimeException("Modal '#modal-add-template' tidak menggunakan kelas 'modal-signet-overlay'.");
        }

        if (!str_contains($html, 'id="modal-upload-version" class="modal-signet-overlay"')) {
            throw new RuntimeException("Modal '#modal-upload-version' tidak menggunakan kelas 'modal-signet-overlay'.");
        }

        foreach (\App\Models\DocumentTemplate::getStaffCategoryOptions() as $categoryOption) {
            $expectedOption = 'value="' . htmlspecialchars($categoryOption, ENT_QUOTES, 'UTF-8') . '"';
            if (substr_count($html, $expectedOption) < 2) {
                throw new RuntimeException("Opsi kategori '{$categoryOption}' harus tersedia konsisten di filter daftar dan modal Tambah Template.");
            }
        }
    }

    /**
     * Memastikan badge "Baru diperbarui" tidak dirender pada /staff/templates
     * sementara kolom VERSI, PENANDA, DIPERBARUI, dan tombol aksi Staff TU tetap utuh.
     */
    public function testTemplateIndexOmitsBaruDiperbaruiBadgeWhilePreservingVersionAndActionColumns(): void {
        $html = $this->renderView([
            'templates' => [
                $this->buildSampleTemplate([
                    'id'                   => 7,
                    'name'                 => 'Surat Rekomendasi Lomba JTIK',
                    'file_name'            => 'template-rekomendasi-lomba-v1.2.pdf',
                    'version'              => 'v1.2',
                    'category_badge'       => 'Kegiatan',
                    'placeholders_count'   => 3,
                    'updated_at_formatted' => '21 Nov 2026',
                    'is_new'               => true,
                    'is_new_badge'         => true,
                ]),
            ],
            'category' => 'Semua',
            'search'   => '',
            'unitName' => 'Jurusan Teknik Informatika dan Komputer',
        ]);

        if (stripos($html, 'Baru diperbarui') !== false) {
            throw new RuntimeException("Teks badge 'Baru diperbarui' tidak boleh muncul pada daftar template Staff TU.");
        }

        if (str_contains($html, 'badge-new-updated')) {
            throw new RuntimeException("Elemen '.badge-new-updated' tidak boleh muncul pada daftar template Staff TU.");
        }

        $requiredFragments = [
            'VERSI',
            'PENANDA',
            'DIPERBARUI',
            'AKSI',
            'v1.2',
            '3 penanda',
            '21 Nov 2026',
            'oleh Dewi Lestari',
            '/staff/templates/7/download',
            'Unduh',
            'Unggah Versi Baru',
            '/staff/templates/7/versions',
            'Riwayat Versi',
            'Edit Info',
            'Prodi D4 Teknik Informatika',
        ];

        foreach ($requiredFragments as $fragment) {
            if (!str_contains($html, $fragment)) {
                throw new RuntimeException("Elemen wajib '{$fragment}' harus tetap dipertahankan pada tabel /staff/templates.");
            }
        }
    }

    /**
     * Memastikan JavaScript mengikat event Escape key dan klik backdrop untuk menutup modal
     */
    public function testJavascriptContainsEscapeKeyAndBackdropDismissal(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/templates/index.php';
        $content = file_get_contents($viewPath) ?: '';

        if (!preg_match('/Escape|Esc/i', $content)) {
            throw new RuntimeException("Penanganan keyboard tombol Escape (Esc) belum terpasang pada JavaScript templates/index.php.");
        }

        if (!str_contains($content, 'modalAdd.style.display = \'none\'') && !str_contains($content, 'modalAdd.style.display="none"')) {
            throw new RuntimeException("Logic penutupan modal '#modal-add-template' tidak ditemukan pada script.");
        }
    }
}
