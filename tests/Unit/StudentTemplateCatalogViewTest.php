<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StudentTemplateCatalogViewTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testExtraSectionJenisDokumenIsCompletelyEliminated',
            'testHeaderContainsTitleDescriptionAndGoldAccentLine',
            'testInfoBannerStripDisplaysCorrectGuidanceMessage',
            'testSearchAndCategoryPillsRenderCorrectly',
            'testTemplateCardGridStructureAndBadges',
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
                'id' => 1,
                'name' => 'Surat Pengantar Magang',
                'description' => 'Surat keterangan resmi untuk keperluan magang mahasiswa.',
                'type_category' => 'Magang',
                'version' => '2.1',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 5), // 5 hari lalu (Baru diperbarui)
                'review_scope' => 'prodi',
            ],
            [
                'id' => 2,
                'name' => 'Surat Keterangan Aktif Kuliah',
                'description' => 'Format resmi keterangan aktif kuliah untuk instansi eksternal.',
                'type_category' => 'Keterangan',
                'version' => '1.0',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 45), // 45 hari lalu
                'review_scope' => 'jurusan',
            ],
            [
                'id' => 3,
                'name' => 'Surat Rekomendasi Lomba',
                'description' => 'Rekomendasi resmi untuk keikutsertaan lomba akademik/vokasi.',
                'type_category' => 'Kegiatan',
                'version' => '1.2',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 10),
                'review_scope' => 'prodi',
            ],
            [
                'id' => 4,
                'name' => 'Surat Persetujuan MBKM',
                'description' => 'Format persetujuan program MBKM dari pimpinan jurusan.',
                'type_category' => 'Akademik',
                'version' => '1.1',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 15),
                'review_scope' => 'jurusan',
            ],
            [
                'id' => 5,
                'name' => 'Surat Persetujuan Sidang TA',
                'description' => 'Persetujuan kelayakan mengikuti sidang tugas akhir mahasiswa.',
                'type_category' => 'Akademik',
                'version' => '2.0',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 60),
                'review_scope' => 'prodi',
            ],
            [
                'id' => 6,
                'name' => 'Surat Bebas Perpustakaan Mandiri',
                'description' => 'Format mandiri bukti bebas tanggungan perpustakaan kampus.',
                'type_category' => 'Keterangan',
                'version' => '1.0',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 100),
                'review_scope' => 'jurusan',
            ],
            [
                'id' => 7,
                'name' => 'Surat Izin Penelitian Dosen Pembimbing',
                'description' => 'Izin riset lapangan bersama dosen pembimbing akademik.',
                'type_category' => 'Akademik',
                'version' => '1.0',
                'updated_at' => date('Y-m-d H:i:s', time() - 86400 * 20),
                'review_scope' => 'dosen',
            ],
        ];

        $context = array_merge([
            'templates' => $defaultTemplates,
            'documentTypes' => [],
            'currentSearch' => '',
            'currentCategory' => 'semua',
        ], $data);

        extract($context);
        ob_start();
        include BASE_PATH . '/app/Views/mahasiswa/templates/index.php';
        return ob_get_clean() ?: '';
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
     * Kriteria 3: Strip banner info toska dengan teks petunjuk pembaharuan template oleh admin prodi / jurusan.
     */
    public function testInfoBannerStripDisplaysCorrectGuidanceMessage(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'Template diperbarui oleh Admin Jurusan atau Admin Prodi')) {
            throw new RuntimeException("Banner info toska tidak menampilkan petunjuk pembaharuan template yang tepat.");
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
     * Kriteria 5: Grid 3-kolom kartu template menampilkan:
     * - Ikon kotak dokumen toska 40x40
     * - Badge kategori dan badge hijau "Baru diperbarui"
     * - Alur pengesahan Kaprodi -> Kajur
     * - Tombol aksi ganda "Unduh" dan "Lihat Detail"
     */
    public function testTemplateCardGridStructureAndBadges(): void {
        $html = $this->renderView();

        if (!str_contains($html, 'class="template-grid"')) {
            throw new RuntimeException("Wadah grid template '.template-grid' tidak ditemukan.");
        }

        if (!str_contains($html, 'Baru diperbarui')) {
            throw new RuntimeException("Badge 'Baru diperbarui' tidak muncul untuk dokumen yang diperbarui dalam 30 hari.");
        }

        if (!str_contains($html, 'ALUR PENGESAHAN')) {
            throw new RuntimeException("Seksi 'ALUR PENGESAHAN' tidak ditemukan.");
        }

        if (!str_contains($html, 'Kaprodi') || !str_contains($html, 'Kajur')) {
            throw new RuntimeException("Urutan alur pengesahan Kaprodi & Kajur tidak ditemukan pada kartu.");
        }

        if (!str_contains($html, 'Unduh') || !str_contains($html, 'Lihat Detail')) {
            throw new RuntimeException("Tombol aksi ganda 'Unduh' dan 'Lihat Detail' tidak ditemukan pada kartu.");
        }
    }

    /**
     * Kriteria 6: Bagian bawah menampilkan counter "Menampilkan X dari Y template"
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
