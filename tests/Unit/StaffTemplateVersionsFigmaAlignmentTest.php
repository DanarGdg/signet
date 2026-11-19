<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use App\Models\DocumentTemplate;
use App\Models\DocumentTemplateVersion;

class StaffTemplateVersionsFigmaAlignmentTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssContainsFigmaVersionStyles',
            'testVersionsViewStructureAndComponents',
            'testUploadVersionEndpointRouteAndController',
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
        include BASE_PATH . '/app/Views/staff/templates/versions.php';
        return ob_get_clean() ?: '';
    }

    /**
     * Memastikan public/css/staff.css memuat aturan CSS sesuai Figma #268:794
     */
    public function testStaffCssContainsFigmaVersionStyles(): void {
        $cssPath = BASE_PATH . '/public/css/staff.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas public/css/staff.css tidak ditemukan.");
        }

        $css = file_get_contents($cssPath) ?: '';

        // 1. .version-card-active: teal border #0C7D9E, background #FAFCFD, radius 4px, padding 24px
        if (!str_contains($css, '.version-card-active')) {
            throw new RuntimeException("Kelas CSS '.version-card-active' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.version-card-active[^{]*\{[^}]*#0C7D9E/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-active' harus menggunakan border warna teal #0C7D9E.");
        }
        if (!preg_match('/\.version-card-active[^{]*\{[^}]*#FAFCFD/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-active' harus menggunakan background #FAFCFD.");
        }
        if (!preg_match('/\.version-card-active[^{]*\{[^}]*4px/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-active' harus memiliki border-radius 4px.");
        }
        if (!preg_match('/\.version-card-active[^{]*\{[^}]*24px/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-active' harus memiliki padding 24px.");
        }

        // 2. .badge-active-version: text #15803D pada background #ECFDF5 / #DCFCE7
        if (!str_contains($css, '.badge-active-version')) {
            throw new RuntimeException("Kelas CSS '.badge-active-version' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.badge-active-version[^{]*\{[^}]*#15803D/i', $css)) {
            throw new RuntimeException("Kelas '.badge-active-version' harus menggunakan warna teks #15803D.");
        }
        if (!preg_match('/\.badge-active-version[^{]*\{[^}]*(#ECFDF5|#DCFCE7)/i', $css)) {
            throw new RuntimeException("Kelas '.badge-active-version' harus menggunakan background #ECFDF5 atau #DCFCE7.");
        }

        // 3. .version-card-inactive: white background #FFFFFF, subtle border, radius 4px, padding 24px
        if (!str_contains($css, '.version-card-inactive')) {
            throw new RuntimeException("Kelas CSS '.version-card-inactive' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.version-card-inactive[^{]*\{[^}]*#FFFFFF/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-inactive' harus memiliki background #FFFFFF.");
        }
        if (!preg_match('/\.version-card-inactive[^{]*\{[^}]*4px/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-inactive' harus memiliki border-radius 4px.");
        }
        if (!preg_match('/\.version-card-inactive[^{]*\{[^}]*24px/i', $css)) {
            throw new RuntimeException("Kelas '.version-card-inactive' harus memiliki padding 24px.");
        }

        // 4. .version-cards-stack: gap 24px
        if (!str_contains($css, '.version-cards-stack')) {
            throw new RuntimeException("Kelas CSS '.version-cards-stack' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.version-cards-stack[^{]*\{[^}]*gap:\s*24px/i', $css)) {
            throw new RuntimeException("Kelas '.version-cards-stack' harus memiliki gap 24px pemisah antar kartu versi.");
        }

        // 5. .version-file-strip: background #F1F5F9, radius 8px, padding 12px 16px
        if (!str_contains($css, '.version-file-strip')) {
            throw new RuntimeException("Kelas CSS '.version-file-strip' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.version-file-strip[^{]*\{[^}]*#F1F5F9/i', $css)) {
            throw new RuntimeException("Kelas '.version-file-strip' harus memiliki background #F1F5F9.");
        }
        if (!preg_match('/\.version-file-strip[^{]*\{[^}]*8px/i', $css)) {
            throw new RuntimeException("Kelas '.version-file-strip' harus memiliki border-radius 8px.");
        }
        if (!preg_match('/\.version-file-strip[^{]*\{[^}]*12px\s+16px/i', $css)) {
            throw new RuntimeException("Kelas '.version-file-strip' harus memiliki padding 12px 16px.");
        }

        // 6. .btn-back-shadow: drop shadow
        if (!str_contains($css, '.btn-back-shadow')) {
            throw new RuntimeException("Kelas CSS '.btn-back-shadow' belum didefinisikan pada public/css/staff.css.");
        }
        if (!preg_match('/\.btn-back-shadow[^{]*\{[^}]*box-shadow/i', $css)) {
            throw new RuntimeException("Kelas '.btn-back-shadow' harus memiliki box-shadow (drop shadow).");
        }
    }

    /**
     * Memastikan struktur HTML riwayat versi memuat elemen-elemen sesuai spesifikasi Figma
     */
    public function testVersionsViewStructureAndComponents(): void {
        $sampleData = [
            'template'   => [
                'id'   => 5,
                'name' => 'Surat Keterangan Mahasiswa Aktif',
            ],
            'templateId' => 5,
            'versions'   => [
                [
                    'id'                   => 201,
                    'template_id'          => 5,
                    'version_string'       => 'v2.1',
                    'version_number'       => 2,
                    'file_name'            => 'template-surat-keterangan-v2.1.docx',
                    'file_size_kb'         => 48,
                    'change_notes'         => 'Penambahan penanda qr_verifikasi dan update format kepala surat.',
                    'is_active'            => 1,
                    'uploader_name'        => 'Dewi Lestari',
                    'created_at_formatted' => '12 Oktober 2026',
                ],
                [
                    'id'                   => 200,
                    'template_id'          => 5,
                    'version_string'       => 'v2.0',
                    'version_number'       => 1,
                    'file_name'            => 'template-surat-keterangan-v2.0.docx',
                    'file_size_kb'         => 45,
                    'change_notes'         => 'Rilis awal template surat keterangan.',
                    'is_active'            => 0,
                    'uploader_name'        => 'Ahmad Staff',
                    'created_at_formatted' => '10 September 2026',
                ],
            ],
        ];

        $html = $this->renderView($sampleData);

        // 1. Header Back Button dengan drop shadow & tombol Unggah Versi Baru
        if (!str_contains($html, 'btn-back-shadow') && !str_contains($html, 'box-shadow')) {
            throw new RuntimeException("Tombol 'Kembali' harus menggunakan style drop shadow.");
        }
        if (!str_contains($html, 'Kembali')) {
            throw new RuntimeException("Tombol 'Kembali' tidak ditemukan pada header.");
        }
        if (!str_contains($html, 'Unggah Versi Baru')) {
            throw new RuntimeException("Tombol 'Unggah Versi Baru' tidak ditemukan pada header.");
        }

        // 2. Stack container kartu riwayat versi
        if (!str_contains($html, 'version-cards-stack')) {
            throw new RuntimeException("Kontainer tumpukan kartu versi harus menggunakan kelas '.version-cards-stack'.");
        }

        // 3. Kartu versi aktif
        if (!str_contains($html, 'version-card-active')) {
            throw new RuntimeException("Kartu versi aktif harus memiliki kelas '.version-card-active'.");
        }
        if (!str_contains($html, 'badge-active-version')) {
            throw new RuntimeException("Badge versi aktif harus memiliki kelas '.badge-active-version'.");
        }
        if (!str_contains($html, 'Versi aktif')) {
            throw new RuntimeException("Teks 'Versi aktif' tidak ditemukan pada badge aktif.");
        }

        // 4. Kartu versi nonaktif
        if (!str_contains($html, 'version-card-inactive')) {
            throw new RuntimeException("Kartu versi tidak aktif harus memiliki kelas '.version-card-inactive'.");
        }
        if (!str_contains($html, 'Jadikan versi aktif')) {
            throw new RuntimeException("Tombol 'Jadikan versi aktif' harus muncul pada versi tidak aktif.");
        }
        if (!str_contains($html, '/staff/templates/5/versions/200/activate')) {
            throw new RuntimeException("Form aktivasi versi harus mengarah ke rute /staff/templates/{id}/versions/{versionId}/activate.");
        }

        // 5. File Strip & tombol Unduh
        if (!str_contains($html, 'version-file-strip')) {
            throw new RuntimeException("Komponen info berkas harus menggunakan kelas '.version-file-strip'.");
        }
        if (!str_contains($html, 'Unduh')) {
            throw new RuntimeException("Tombol 'Unduh' harus muncul pada riwayat versi berkas.");
        }
        if (!str_contains($html, '/staff/templates/5/versions/201/download')) {
            throw new RuntimeException("Tautan unduh berkas versi 201 tidak sesuai format rute.");
        }

        // 6. Modal Unggah Versi Baru form action canonical endpoint
        if (!str_contains($html, '/staff/templates/5/versions/upload')) {
            throw new RuntimeException("Action form modal unggah versi baru harus mengarah ke rute canonical '/staff/templates/5/versions/upload'.");
        }
        if (!str_contains($html, 'enctype="multipart/form-data"')) {
            throw new RuntimeException("Form modal unggah versi baru harus menggunakan enctype='multipart/form-data'.");
        }
    }

    /**
     * Memastikan rute dan controller penanganan upload versi baru terdefinisi dengan benar
     */
    public function testUploadVersionEndpointRouteAndController(): void {
        $routesPath = BASE_PATH . '/config/routes.php';
        if (!file_exists($routesPath)) {
            throw new RuntimeException("Berkas config/routes.php tidak ditemukan.");
        }

        $routesContent = file_get_contents($routesPath) ?: '';
        if (!str_contains($routesContent, "'/staff/templates/{id}/versions/upload'")) {
            throw new RuntimeException("Rute POST '/staff/templates/{id}/versions/upload' belum terdaftar di config/routes.php.");
        }

        $controllerPath = BASE_PATH . '/app/Controllers/Staff/TemplateController.php';
        if (!file_exists($controllerPath)) {
            throw new RuntimeException("Berkas TemplateController.php tidak ditemukan.");
        }

        $controllerContent = file_get_contents($controllerPath) ?: '';
        if (!str_contains($controllerContent, 'function uploadVersion(')) {
            throw new RuntimeException("Metode uploadVersion() belum didefinisikan pada TemplateController.");
        }
    }
}
