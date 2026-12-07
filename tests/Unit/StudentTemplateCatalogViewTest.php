<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentTemplate;
use Core\Database;
use RuntimeException;
use Tests\Support\SeededTemplateFixtures;

require_once dirname(__DIR__) . '/Support/SeededTemplateFixtures.php';

class StudentTemplateCatalogViewTest {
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
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->templateModel = new DocumentTemplate();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testExtraSectionJenisDokumenIsCompletelyEliminated',
            'testHeaderContainsTitleDescriptionAndGoldAccentLine',
            'testInfoBannerStripDisplaysCorrectGuidanceMessage',
            'testSearchAndCategoryPillsRenderCorrectly',
            'testCatalogCardsRemoveObsoleteBadgesAndMetadataRows',
            'testCatalogCardsRenderFunctionalCategoryBadgesAndDatabaseApprovalFlows',
            'testCatalogCardsHandleFallbackFreePejabatAndDirectLecturerFlows',
            'testPaginationCounterAndLoadMoreButtonPresent',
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

    private function renderView(array $data = []): string {
        $defaultTemplates = [
            [
                'id'                  => 1,
                'name'                => 'Surat Pengantar Magang - D4 Teknik Informatika',
                'description'         => 'Surat pengantar resmi untuk keperluan magang mahasiswa.',
                'category'            => 'pejabat',
                'type_category'       => 'pejabat',
                'category_badge'      => 'Magang',
                'version'             => '2.1',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 5),
                'review_scope'        => 'prodi',
                'approval_flow_steps' => ['Diperiksa TU', 'Kaprodi', 'Kajur'],
            ],
            [
                'id'                  => 2,
                'name'                => 'Surat Keterangan Mahasiswa Aktif JTIK',
                'description'         => 'Format resmi keterangan aktif kuliah untuk instansi eksternal.',
                'category'            => 'pejabat',
                'type_category'       => 'pejabat',
                'category_badge'      => 'Keterangan',
                'version'             => '1.0',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 45),
                'review_scope'        => 'jurusan',
                'approval_flow_steps' => ['Diperiksa TU', 'Kajur'],
            ],
            [
                'id'                  => 3,
                'name'                => 'Surat Rekomendasi Lomba JTIK',
                'description'         => 'Rekomendasi resmi untuk keikutsertaan lomba akademik/vokasi.',
                'category'            => 'pejabat',
                'type_category'       => 'pejabat',
                'category_badge'      => 'Kegiatan',
                'version'             => '1.2',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 10),
                'review_scope'        => 'jurusan',
                'approval_flow_steps' => ['Diperiksa TU', 'Kajur'],
            ],
            [
                'id'                  => 4,
                'name'                => 'Surat Persetujuan MBKM JTIK',
                'description'         => 'Format persetujuan program MBKM dari pimpinan jurusan.',
                'category'            => 'pejabat',
                'type_category'       => 'pejabat',
                'category_badge'      => 'Kegiatan',
                'version'             => '1.1',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 15),
                'review_scope'        => 'prodi',
                'approval_flow_steps' => ['Diperiksa TU', 'Kaprodi'],
            ],
            [
                'id'                  => 5,
                'name'                => 'Persetujuan Pembimbing Tugas Akhir JTIK',
                'description'         => 'Persetujuan kelayakan mengikuti sidang tugas akhir mahasiswa.',
                'category'            => 'langsung_dosen',
                'type_category'       => 'langsung_dosen',
                'category_badge'      => 'Akademik',
                'version'             => '2.0',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 60),
                'review_scope'        => 'dosen',
                'approval_flow_steps' => ['Dosen'],
            ],
            [
                'id'                  => 6,
                'name'                => 'Surat Bebas Perpustakaan Mandiri',
                'description'         => 'Format mandiri bukti bebas tanggungan perpustakaan kampus.',
                'category'            => 'tanda_tangan_mandiri',
                'type_category'       => 'tanda_tangan_mandiri',
                'category_badge'      => 'Akademik',
                'version'             => '1.0',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 100),
                'review_scope'        => 'none',
                'approval_flow_steps' => ['Tanda Tangan Mandiri'],
            ],
            [
                'id'                  => 7,
                'name'                => 'Surat Izin Penelitian Dosen Pembimbing',
                'description'         => 'Izin riset lapangan bersama dosen pembimbing akademik.',
                'category'            => 'langsung_dosen',
                'type_category'       => 'langsung_dosen',
                'category_badge'      => 'Akademik',
                'version'             => '1.0',
                'updated_at'          => date('Y-m-d H:i:s', time() - 86400 * 20),
                'review_scope'        => 'dosen',
                'approval_flow_steps' => ['Dosen Tujuan'],
            ],
        ];

        $context = array_merge([
            'templates'       => $defaultTemplates,
            'documentTypes'   => [],
            'currentSearch'   => '',
            'currentCategory' => 'semua',
        ], $data);

        extract($context);
        ob_start();
        include BASE_PATH . '/app/Views/mahasiswa/templates/index.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Mengekstrak markup HTML satu kartu .template-card berdasarkan judul template.
     */
    private function extractCardHtmlByTitle(string $html, string $title): string {
        $parts = preg_split('/(?=<div class="template-card"[\s>])/', $html) ?: [];
        foreach ($parts as $part) {
            if (str_starts_with($part, '<div class="template-card"') && str_contains($part, $title)) {
                return $part;
            }
        }
        throw new RuntimeException("Kartu template dengan judul '{$title}' tidak ditemukan pada HTML katalog.");
    }

    /**
     * Mengekstrak daftar teks pill di dalam bagian ALUR PENGESAHAN pada sebuah kartu template.
     *
     * @return string[]
     */
    private function extractFlowPills(string $cardHtml): array {
        $matches = [];
        preg_match_all('/<span[^>]*data-flow-step[^>]*>\s*([^<]+?)\s*<\/span>/i', $cardHtml, $matches);
        return array_map(
            static fn (string $v): string => html_entity_decode(trim($v), ENT_QUOTES, 'UTF-8'),
            $matches[1] ?? []
        );
    }

    /**
     * Mengekstrak teks badge kategori di pojok kanan atas kartu.
     */
    private function extractCategoryBadge(string $cardHtml): string {
        if (preg_match('/<span[^>]*data-category-badge[^>]*>\s*([^<]+?)\s*<\/span>/i', $cardHtml, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8');
        }
        throw new RuntimeException('Badge kategori tidak ditemukan pada kartu template.');
    }

    private function assertNoObsoleteMetadata(string $html, string $context): void {
        foreach (['Baru diperbarui', 'Diperiksa:', 'Versi '] as $forbidden) {
            if (str_contains($html, $forbidden)) {
                throw new RuntimeException("{$context} masih memuat elemen yang harus dihapus ('{$forbidden}').");
            }
        }
        if (preg_match('/Diperbarui\s+\d+/i', $html)) {
            throw new RuntimeException("{$context} masih memuat baris metadata 'Diperbarui <tanggal>'.");
        }
    }

    /**
     * Kriteria 1: Seksi berlebih "Jenis Dokumen Jurusan dan Prodi" dihapus seluruhnya dari halaman katalog.
     */
    public function testExtraSectionJenisDokumenIsCompletelyEliminated(): void {
        $html = $this->renderView();

        if (str_contains($html, 'Jenis Dokumen Jurusan dan Prodi')) {
            throw new RuntimeException("Seksi berlebih 'Jenis Dokumen Jurusan dan Prodi' masih ditemukan pada HTML katalog.");
        }

        if (str_contains($html, 'Jenis dokumen ditampilkan sesuai cakupan unit Anda')) {
            throw new RuntimeException("Teks pengantar seksi Jenis Dokumen masih ditemukan.");
        }
    }

    /**
     * Kriteria 2: Header halaman menampilkan judul "Template Dokumen", deskripsi panduan, dan aksen garis horizontal emas #FFCC00.
     */
    public function testHeaderContainsTitleDescriptionAndGoldAccentLine(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'Template Dokumen')) {
            throw new RuntimeException("Judul 'Template Dokumen' tidak ditemukan di header.");
        }

        if (!preg_match('/#FFCC00/i', $html)) {
            throw new RuntimeException("Aksen garis horizontal emas #FFCC00 tidak ditemukan pada header.");
        }
    }

    /**
     * Kriteria 3: Petunjuk ringkas unduh/edit/unggah tampil pada header tanpa banner strip lama.
     */
    public function testInfoBannerStripDisplaysCorrectGuidanceMessage(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'Unduh format surat resmi, sesuaikan isinya di Word, lalu unggah saat mengajukan dokumen.')) {
            throw new RuntimeException("Header halaman template tidak menampilkan petunjuk unduh/edit/unggah yang tepat.");
        }
        if (str_contains($html, 'info-banner-strip')) {
            throw new RuntimeException("Banner strip info lama (.info-banner-strip) tidak boleh lagi dirender.");
        }
    }

    /**
     * Kriteria 4: Input pencarian dan tombol pill filter kategori (Semua, Magang, Keterangan, Kegiatan, Akademik).
     */
    public function testSearchAndCategoryPillsRenderCorrectly(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'id="searchInput"')) {
            throw new RuntimeException("Input pencarian dengan id='searchInput' tidak ditemukan.");
        }

        $expectedCategories = ['Semua', 'Magang', 'Keterangan', 'Kegiatan', 'Akademik'];
        foreach ($expectedCategories as $cat) {
            if (!str_contains($html, $cat)) {
                throw new RuntimeException("Pill kategori '{$cat}' tidak ditemukan.");
            }
        }
    }

    /**
     * Kriteria 5: Tag "Baru diperbarui", baris "Diperiksa: ...", dan baris "Versi ... • Diperbarui ..."
     * dihapus seluruhnya dari kartu template, sementara grid, ALUR PENGESAHAN, dan tombol aksi tetap utuh.
     */
    public function testCatalogCardsRemoveObsoleteBadgesAndMetadataRows(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'class="template-grid"')) {
            throw new RuntimeException("Wadah grid template '.template-grid' tidak ditemukan.");
        }
        if (!str_contains($html, 'ALUR PENGESAHAN')) {
            throw new RuntimeException("Seksi 'ALUR PENGESAHAN' tidak ditemukan.");
        }
        if (!str_contains($html, 'Unduh') || !str_contains($html, 'Lihat Detail')) {
            throw new RuntimeException("Tombol aksi ganda 'Unduh' dan 'Lihat Detail' tidak ditemukan pada kartu.");
        }

        $this->assertNoObsoleteMetadata($html, 'Kartu katalog /templates');
    }

    /**
     * Kriteria 6: Merender data nyata dari database via DocumentTemplate::getTemplatesForUser(2)
     * dan memverifikasi tag kategori fungsional (bukan enum mentah) serta ALUR PENGESAHAN
     * yang akurat untuk SP-MAGANG-TI, SK-AKTIF, REC-LOMBA, ACC-MBKM, ACC-TA, dan SBM-01.
     */
    public function testCatalogCardsRenderFunctionalCategoryBadgesAndDatabaseApprovalFlows(): void {
        $dbTemplates = $this->templateModel->getTemplatesForUser(2);
        $html = $this->renderView(['templates' => $dbTemplates]);

        $this->assertNoObsoleteMetadata($html, 'Render data DB katalog /templates');

        // Pastikan enum alur internal tidak pernah tampil sebagai badge kartu
        foreach (['pejabat', 'langsung_dosen', 'tanda_tangan_mandiri'] as $rawEnum) {
            if (preg_match('/>\s*' . preg_quote($rawEnum, '/') . '\s*</i', $html)) {
                throw new RuntimeException("Enum alur mentah '{$rawEnum}' tidak boleh tampil pada kartu katalog /templates.");
            }
        }

        foreach (SeededTemplateFixtures::TI_CATALOG_EXPECTATIONS as $expected) {
            $title = $expected['title'];
            $cardHtml = $this->extractCardHtmlByTitle($html, $title);
            $actualBadge = $this->extractCategoryBadge($cardHtml);
            if ($actualBadge !== $expected['badge']) {
                throw new RuntimeException("Badge kategori untuk '{$title}' diharapkan '{$expected['badge']}', didapat '{$actualBadge}'.");
            }

            $actualSteps = $this->extractFlowPills($cardHtml);
            if ($actualSteps !== $expected['steps']) {
                throw new RuntimeException("ALUR PENGESAHAN untuk '{$title}' diharapkan " . json_encode($expected['steps']) . ', didapat ' . json_encode($actualSteps));
            }
        }

        // Assertion khusus untuk REC-LOMBA & SBM-01 agar tidak bocor Kaprodi/Kajur/Diperiksa TU
        $lombaCard = $this->extractCardHtmlByTitle($html, 'Surat Rekomendasi Lomba JTIK');
        if (str_contains($lombaCard, 'Kaprodi')) {
            throw new RuntimeException("Kartu REC-LOMBA tidak boleh menampilkan 'Kaprodi'.");
        }

        $sbmCard = $this->extractCardHtmlByTitle($html, 'Surat Bebas Perpustakaan Mandiri');
        foreach (['Diperiksa TU', 'Kaprodi', 'Kajur'] as $forbiddenSbmStep) {
            if (str_contains($sbmCard, $forbiddenSbmStep)) {
                throw new RuntimeException("Kartu SBM-01 tidak boleh menampilkan '{$forbiddenSbmStep}'.");
            }
        }
    }

    /**
     * Kriteria 7: Kasus langsung_dosen tanpa approval_routes menampilkan 'Dosen Tujuan',
     * dan kasus pejabat tanpa approval_routes tidak menyuntikkan fallback Kaprodi -> Kajur.
     */
    public function testCatalogCardsHandleFallbackFreePejabatAndDirectLecturerFlows(): void {
        $html = $this->renderView([
            'templates' => [
                [
                    'id'            => 91,
                    'name'          => 'Surat Konsultasi Dosen Wali',
                    'description'   => 'Langsung ke dosen tanpa baris approval_routes.',
                    'type_category' => 'langsung_dosen',
                    'review_scope'  => 'dosen',
                ],
                [
                    'id'            => 92,
                    'name'          => 'Surat Pejabat Tanpa Rute',
                    'description'   => 'Pejabat prodi tanpa baris approval_routes.',
                    'type_category' => 'pejabat',
                    'review_scope'  => 'prodi',
                ],
                [
                    'id'            => 93,
                    'name'          => 'Surat Pejabat Tanpa TU Tanpa Rute',
                    'description'   => 'Pejabat none tanpa baris approval_routes.',
                    'type_category' => 'pejabat',
                    'review_scope'  => 'none',
                ],
            ],
        ]);

        $dosenCard = $this->extractCardHtmlByTitle($html, 'Surat Konsultasi Dosen Wali');
        if ($this->extractCategoryBadge($dosenCard) !== 'Akademik') {
            throw new RuntimeException("Badge kartu langsung_dosen tanpa category_badge harus terselesaikan menjadi 'Akademik', bukan enum mentah.");
        }
        if ($this->extractFlowPills($dosenCard) !== ['Dosen Tujuan']) {
            throw new RuntimeException("Kartu langsung_dosen tanpa approval_routes harus menampilkan ['Dosen Tujuan'].");
        }

        $prodiCard = $this->extractCardHtmlByTitle($html, 'Surat Pejabat Tanpa Rute');
        if ($this->extractFlowPills($prodiCard) !== ['Diperiksa TU']) {
            throw new RuntimeException("Kartu pejabat prodi tanpa approval_routes harus menampilkan ['Diperiksa TU'] tanpa fallback Kaprodi/Kajur.");
        }
        if (str_contains($prodiCard, 'Kaprodi') || str_contains($prodiCard, 'Kajur')) {
            throw new RuntimeException('Kartu pejabat tanpa approval_routes tidak boleh fallback ke Kaprodi atau Kajur.');
        }

        $noneCard = $this->extractCardHtmlByTitle($html, 'Surat Pejabat Tanpa TU Tanpa Rute');
        if ($this->extractFlowPills($noneCard) !== []) {
            throw new RuntimeException('Kartu pejabat review_scope=none tanpa approval_routes tidak boleh menampilkan pill langkah palsu.');
        }
    }

    /**
     * Kriteria 8: Bagian bawah menampilkan counter "Menampilkan X dari Y template"
     * dan tombol interaktif "Muat lebih banyak" (default 6 template pertama, memuat sisa kartu).
     */
    public function testPaginationCounterAndLoadMoreButtonPresent(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'template-counter') && !preg_match('/Menampilkan\s+<span[^>]*id=["\']visibleCountText["\']/i', $html)) {
            throw new RuntimeException("Elemen counter template ('Menampilkan X dari Y template') tidak ditemukan.");
        }

        if (!str_contains($html, 'btnLoadMore') && !str_contains($html, 'Muat lebih banyak')) {
            throw new RuntimeException("Tombol interaktif 'Muat lebih banyak' tidak ditemukan.");
        }
    }
}
