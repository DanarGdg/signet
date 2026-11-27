<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffDocumentTypeCssAndKeyComponentsTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssContainsSystemLockedRowRules',
            'testStaffCssContainsStatusTabPillRules',
            'testStaffCssContainsTableFlowAndStatusBadgesRules',
            'testDocumentTypeIndexViewRendersKeyComponents',
            'testDocumentTypeIndexViewRendersDynamicPagination',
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
        include BASE_PATH . '/app/Views/staff/document-types/index.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk .system-locked-row sesuai Figma #277:1647
     */
    public function testStaffCssContainsSystemLockedRowRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $css = file_get_contents($cssPath) ?: '';

        // 1. .system-locked-row container
        if (!str_contains($css, '.system-locked-row')) {
            throw new RuntimeException("Kelas CSS '.system-locked-row' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.system-locked-row[^{]*\{[^}]*#F8FAFC/si', $css)) {
            throw new RuntimeException("Aturan '.system-locked-row' harus berlatar '#F8FAFC'.");
        }
        if (!preg_match('/\.system-locked-row[^{]*\{[^}]*#E2E8F0/si', $css)) {
            throw new RuntimeException("Aturan '.system-locked-row' harus memiliki border '#E2E8F0'.");
        }

        // 2. Child elements
        if (!str_contains($css, '.system-locked-icon')) {
            throw new RuntimeException("Kelas CSS '.system-locked-icon' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.system-locked-name')) {
            throw new RuntimeException("Kelas CSS '.system-locked-name' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.badge-system-default')) {
            throw new RuntimeException("Kelas CSS '.badge-system-default' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.system-locked-desc')) {
            throw new RuntimeException("Kelas CSS '.system-locked-desc' belum didefinisikan pada public/css/staff.css.");
        }
        if (!str_contains($css, '.system-locked-tag')) {
            throw new RuntimeException("Kelas CSS '.system-locked-tag' belum didefinisikan pada public/css/staff.css.");
        }
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS untuk .tab-status-group dan .tab-status-btn sesuai Figma #277:1250
     */
    public function testStaffCssContainsStatusTabPillRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath) ?: '';

        // 1. .tab-status-group
        if (!str_contains($css, '.tab-status-group')) {
            throw new RuntimeException("Kelas CSS '.tab-status-group' belum didefinisikan pada public/css/staff.css.");
        }

        // 2. .tab-status-btn
        if (!str_contains($css, '.tab-status-btn')) {
            throw new RuntimeException("Kelas CSS '.tab-status-btn' belum didefinisikan pada public/css/staff.css.");
        }

        // 3. .tab-status-btn.active latar #E6F4F8 dan teks #0C7D9E
        if (!preg_match('/\.tab-status-btn\.active[^{]*\{[^}]*#E6F4F8/si', $css)) {
            throw new RuntimeException("Aturan '.tab-status-btn.active' harus berlatar '#E6F4F8'.");
        }
        if (!preg_match('/\.tab-status-btn\.active[^{]*\{[^}]*#0C7D9E/si', $css)) {
            throw new RuntimeException("Aturan '.tab-status-btn.active' harus memiliki warna teks '#0C7D9E'.");
        }

        // 4. .tab-status-count
        if (!str_contains($css, '.tab-status-count')) {
            throw new RuntimeException("Kelas CSS '.tab-status-count' belum didefinisikan pada public/css/staff.css.");
        }
    }

    /**
     * Memastikan badge alur dan status dot memiliki gaya CSS yang rapi sesuai Figma #277:1371
     */
    public function testStaffCssContainsTableFlowAndStatusBadgesRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        $css = file_get_contents($cssPath) ?: '';

        if (!str_contains($css, '.flow-direct-dosen-pill')) {
            throw new RuntimeException("Kelas CSS '.flow-direct-dosen-pill' belum didefinisikan pada public/css/staff.css.");
        }

        if (!str_contains($css, '.flow-step-pill')) {
            throw new RuntimeException("Kelas CSS '.flow-step-pill' belum didefinisikan pada public/css/staff.css.");
        }

        if (!str_contains($css, '.template-mono-ver')) {
            throw new RuntimeException("Kelas CSS '.template-mono-ver' belum didefinisikan pada public/css/staff.css.");
        }

        if (!str_contains($css, '.status-dot-badge')) {
            throw new RuntimeException("Kelas CSS '.status-dot-badge' belum didefinisikan pada public/css/staff.css.");
        }

        if (!str_contains($css, '.badge-cat-pill')) {
            throw new RuntimeException("Kelas CSS '.badge-cat-pill' belum didefinisikan pada public/css/staff.css.");
        }
    }

    /**
     * Memastikan dokumen index render view memuat seluruh elemen kunci
     */
    public function testDocumentTypeIndexViewRendersKeyComponents(): void {
        $sampleTypes = [
            [
                'id'               => 1,
                'name'             => 'Surat Keterangan Aktif Kuliah',
                'category_badge'   => 'Keterangan',
                'examiner'         => 'Admin Prodi',
                'flow_type'        => 'direct_lecturer',
                'flow_steps'       => [],
                'flow_subtext'     => 'Langsung ke dosen',
                'template_version' => 'v1.2',
                'template_date'    => '14 Okt 2026',
                'is_active'        => 1,
            ],
            [
                'id'               => 2,
                'name'             => 'Surat Pengantar Magang / PKL',
                'category_badge'   => 'Magang',
                'examiner'         => 'Admin Jurusan',
                'flow_type'        => 'steps',
                'flow_steps'       => [
                    ['label' => 'Periksa', 'type' => 'periksa'],
                    ['label' => 'Kaprodi', 'type' => 'ttd'],
                ],
                'flow_subtext'     => '1 tanda tangan',
                'template_version' => 'v2.1',
                'template_date'    => '12 Okt 2026',
                'is_active'        => 1,
            ],
        ];

        $html = $this->renderView([
            'types'         => $sampleTypes,
            'category'      => 'Semua',
            'search'        => '',
            'status'        => 'all',
            'totalCount'    => 8,
            'activeCount'   => 8,
            'inactiveCount' => 1,
        ]);

        if (!str_contains($html, 'class="tab-status-group"')) {
            throw new RuntimeException("Elemen '.tab-status-group' tidak ditemukan di view.");
        }

        if (!str_contains($html, 'class="flow-direct-dosen-pill"')) {
            throw new RuntimeException("Pill '.flow-direct-dosen-pill' tidak ter-render di tabel.");
        }

        if (!str_contains($html, 'class="flow-step-pill"')) {
            throw new RuntimeException("Pill '.flow-step-pill' tidak ter-render di tabel.");
        }

        if (!str_contains($html, 'class="template-mono-ver"')) {
            throw new RuntimeException("Pill '.template-mono-ver' tidak ter-render di tabel.");
        }

        if (!str_contains($html, 'class="status-dot-badge active"')) {
            throw new RuntimeException("Badge '.status-dot-badge active' tidak ter-render di tabel.");
        }

        if (str_contains($html, 'class="system-locked-row"')) {
            throw new RuntimeException("Elemen '.system-locked-row' seharusnya tidak lagi tampil di bawah tabel.");
        }

        if (str_contains($html, 'TERKUNCI')) {
            throw new RuntimeException("Tag 'TERKUNCI' seharusnya tidak lagi tampil di view.");
        }

        if (!str_contains($html, 'Menampilkan 2 dari 2 dokumen')) {
            throw new RuntimeException("Ringkasan paginasi dinamis 'Menampilkan 2 dari 2 dokumen' tidak ditemukan.");
        }
    }

    /**
     * Memastikan paginasi dinamis menampilkan ringkasan dan tautan halaman dengan parameter filter.
     */
    public function testDocumentTypeIndexViewRendersDynamicPagination(): void {
        $sampleTypes = [
            [
                'id'               => 11,
                'name'             => 'Surat Keterangan Lulus',
                'category_badge'   => 'Akademik',
                'examiner'         => 'Admin Prodi',
                'flow_type'        => 'direct_lecturer',
                'flow_steps'       => [],
                'flow_subtext'     => 'Langsung ke dosen',
                'template_version' => 'v1.0',
                'template_date'    => '15 Okt 2026',
                'is_active'        => 1,
            ],
        ];

        $html = $this->renderView([
            'types'         => $sampleTypes,
            'category'      => 'Akademik',
            'search'        => 'Lulus',
            'status'        => 'active',
            'totalCount'    => 11,
            'activeCount'   => 11,
            'inactiveCount' => 0,
            'filteredCount' => 11,
            'currentPage'   => 2,
            'totalPages'    => 2,
        ]);

        if (!str_contains($html, 'Menampilkan 1 dari 11 dokumen')) {
            throw new RuntimeException("Ringkasan paginasi 'Menampilkan 1 dari 11 dokumen' tidak ditemukan.");
        }

        if (!str_contains($html, 'page=1') || !str_contains($html, 'search=Lulus') || !str_contains($html, 'category=Akademik') || !str_contains($html, 'status=active')) {
            throw new RuntimeException("Tautan paginasi harus mempertahankan parameter filter (page, search, category, status).");
        }
    }
}
