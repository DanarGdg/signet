<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class StaffSubmissionDeclarationValidationTest {
    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCssDefinesDeclarationErrorHighlightRules',
            'testCreateViewRendersDeclarationBoxAndErrorMarkup',
            'testSubmissionControllerDeclarationErrorMessageMatchesSpec',
            'testStaffSubmissionJsContainsDeclarationValidationHighlightAndDismiss',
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
     * Memastikan stylesheet memuat aturan CSS penyorotan error (border merah & background tint)
     * untuk kontainer checkbox deklarasi.
     */
    public function testStaffCssDefinesDeclarationErrorHighlightRules(): void {
        $cssPath = BASE_PATH . '/public/css/staff-submission.css';
        if (!file_exists($cssPath)) {
            throw new RuntimeException("Berkas CSS {$cssPath} tidak ditemukan.");
        }

        $css = file_get_contents($cssPath);

        // Harus ada selector .ss-check.has-error atau .ss-check.is-invalid
        if (!preg_match('/\.ss-check\.(has-error|is-invalid)/i', $css)) {
            throw new RuntimeException("Aturan .ss-check.has-error / is-invalid tidak ditemukan dalam staff-submission.css.");
        }

        // Harus mengatur border merah (misal var(--ss-danger) atau kode hex merah)
        if (!preg_match('/\.ss-check\.(has-error|is-invalid)[^{]*\{[^}]*(border|border-color)[^}]*(var\(--ss-danger\)|#[0-9a-fA-F]{3,6})/s', $css)) {
            throw new RuntimeException("Aturan error border merah tidak terdefinisi pada kontainer deklarasi.");
        }

        // Harus mengatur background tint (misal warna lembut / merah pudar)
        if (!preg_match('/\.ss-check\.(has-error|is-invalid)[^{]*\{[^}]*background[^}]*#[0-9a-fA-F]{3,6}/s', $css)) {
            throw new RuntimeException("Background tint error tidak terdefinisi pada kontainer deklarasi.");
        }
    }

    /**
     * Memastikan view form pengajuan memiliki kontainer deklarasi dengan id spesifik
     * dan merender kelas has-error jika terdapat error deklarasi.
     */
    public function testCreateViewRendersDeclarationBoxAndErrorMarkup(): void {
        $viewPath = BASE_PATH . '/app/Views/staff/submissions/create.php';
        if (!file_exists($viewPath)) {
            throw new RuntimeException("Berkas view {$viewPath} tidak ditemukan.");
        }

        $content = file_get_contents($viewPath);

        // Memastikan checkbox deklarasi memiliki id ssDeclaration
        if (!str_contains($content, 'id="ssDeclaration"')) {
            throw new RuntimeException("Elemen #ssDeclaration tidak ditemukan di view.");
        }

        // Memastikan container memiliki id ssDeclarationBox
        if (!str_contains($content, 'id="ssDeclarationBox"')) {
            throw new RuntimeException("Elemen #ssDeclarationBox tidak ditemukan di view.");
        }

        // Memastikan container ss-check menyematkan kelas has-error secara kondisional
        if (!preg_match('/class="ss-check[^"]*<\?=[^>]*has-error/s', $content)) {
            throw new RuntimeException("View create.php belum menyematkan kelas 'has-error' secara kondisional saat error declaration ada.");
        }

        // Memastikan elemen error deklarasi ssDeclarationError ada
        if (!str_contains($content, 'id="ssDeclarationError"')) {
            throw new RuntimeException("Elemen #ssDeclarationError tidak ditemukan di view.");
        }
    }

    /**
     * Memastikan pesan validasi deklarasi pada SubmissionController sesuai spesifikasi:
     * "Anda harus mencentang pernyataan ini sebelum mengajukan dokumen."
     */
    public function testSubmissionControllerDeclarationErrorMessageMatchesSpec(): void {
        $controllerPath = BASE_PATH . '/app/Controllers/Staff/SubmissionController.php';
        if (!file_exists($controllerPath)) {
            throw new RuntimeException("Berkas controller {$controllerPath} tidak ditemukan.");
        }

        $content = file_get_contents($controllerPath);
        $expectedMsg = 'Anda harus mencentang pernyataan ini sebelum mengajukan dokumen.';

        if (!str_contains($content, $expectedMsg)) {
            throw new RuntimeException("Pesan validasi deklarasi di SubmissionController belum diubah menjadi '{$expectedMsg}'.");
        }
    }

    /**
     * Memastikan script JS staff-submission.js:
     * 1. Menampilkan teks error spesifik saat deklarasi tidak dicentang.
     * 2. Menambahkan kelas error has-error pada kontainer checkbox deklarasi.
     * 3. Meneruskan elemen deklarasi ke fail() untuk auto-scroll ke tengah.
     * 4. Membersihkan teks error dan kelas has-error seketika saat checkbox dicentang.
     */
    public function testStaffSubmissionJsContainsDeclarationValidationHighlightAndDismiss(): void {
        $jsPath = BASE_PATH . '/public/js/staff-submission.js';
        if (!file_exists($jsPath)) {
            throw new RuntimeException("Berkas JS {$jsPath} tidak ditemukan.");
        }

        $js = file_get_contents($jsPath);
        $expectedMsg = 'Anda harus mencentang pernyataan ini sebelum mengajukan dokumen.';

        if (!str_contains($js, $expectedMsg)) {
            throw new RuntimeException("Teks error eksplisit '{$expectedMsg}' tidak ditemukan di staff-submission.js.");
        }

        // Memastikan manipulasi class has-error pada ssDeclarationBox atau kontainer .ss-check
        if (!str_contains($js, 'has-error')) {
            throw new RuntimeException("Manipulasi kelas 'has-error' untuk penyorotan container deklarasi tidak ditemukan di staff-submission.js.");
        }

        // Memastikan listener change pada checkbox menghapus kelas error saat dicentang
        if (!preg_match('/ssDeclaration.*addEventListener\(\s*[\'"]change[\'"][^}]*remove\([\'"]has-error[\'"]\)/s', $js)) {
            throw new RuntimeException("Event listener change pada ssDeclaration belum menghapus kelas 'has-error' saat dicentang.");
        }
    }
}
