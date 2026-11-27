<?php

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}
if (!function_exists('base_url')) {
    require_once BASE_PATH . '/app/Helpers/functions.php';
}
spl_autoload_register(static function (string $class): void {
    foreach (['App\\' => 'app/', 'Core\\' => 'core/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $rel = str_replace('\\', '/', substr($class, strlen($prefix)));
            $file = BASE_PATH . '/' . $dir . $rel . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
    }
});

use App\Controllers\Staff\DocumentTypeController;
use App\Helpers\FileUpload;
use Core\Request;
use Core\Response;

final class Issue04DocxMarkerValidationTest
{
    private function assertTrue(bool $cond, string $message): void
    {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function createTestDocx(array $xmlFiles): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'docx_test_') . '.docx';
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat berkas DOCX uji.');
            }
            foreach ($xmlFiles as $path => $content) {
                $zip->addFromString($path, $content);
            }
            $zip->close();
            return $tmpFile;
        }

        $zipBase = tempnam(sys_get_temp_dir(), 'docx_phar_') . '.zip';
        $phar = new PharData($zipBase);
        foreach ($xmlFiles as $path => $content) {
            $phar->addFromString($path, $content);
        }
        unset($phar);
        rename($zipBase, $tmpFile);
        return $tmpFile;
    }

    public function run(): void
    {
        // 1. Halaman tambah tidak mengisi otomatis {{nomor_surat}},{{ttd_kajur}} dan banner mismatch tersembunyi
        $createView = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/create.php');
        $this->assertTrue(is_string($createView), 'create.php harus dapat dibaca.');
        $this->assertTrue(
            !str_contains($createView, "\$templateMarkersText = '{{nomor_surat}},{{ttd_kajur}}';"),
            'create.php tidak boleh mengisi otomatis templateMarkersText dengan {{nomor_surat}},{{ttd_kajur}}.'
        );
        $this->assertTrue(
            str_contains($createView, 'id="route-mismatch-box" style="display: none;"'),
            'Banner route-mismatch-box di create.php harus tersembunyi secara default.'
        );

        // 2. Ekstraktor XML Word membaca penanda aktual dari DOCX (termasuk run XML terpecah)
        $docxPath = $this->createTestDocx([
            'word/header1.xml' => '<w:hdr><w:p><w:r><w:t>{{nomor_surat}}</w:t></w:r></w:p></w:hdr>',
            'word/document.xml' => '<w:document><w:body>'
                . '<w:p><w:r><w:t>{{ttd_</w:t></w:r><w:r><w:t>kaprodi}}</w:t></w:r></w:p>'
                . '<w:p><w:r><w:t>{{ttd_kajur}}</w:t></w:r></w:p>'
                . '<w:p><w:r><w:t>{{qr_verifikasi}}</w:t></w:r></w:p>'
                . '</w:body></w:document>',
        ]);

        try {
            $markers = FileUpload::extractDocxMarkers($docxPath);
            $this->assertTrue(in_array('{{nomor_surat}}', $markers, true), 'Harus menemukan {{nomor_surat}}.');
            $this->assertTrue(in_array('{{ttd_kaprodi}}', $markers, true), 'Harus menemukan {{ttd_kaprodi}}.');
            $this->assertTrue(in_array('{{ttd_kajur}}', $markers, true), 'Harus menemukan {{ttd_kajur}}.');
            $this->assertTrue(in_array('{{qr_verifikasi}}', $markers, true), 'Harus menemukan {{qr_verifikasi}}.');

            // 3. Endpoint validateTemplateUpload mengembalikan JSON penanda aktual
            $controller = new DocumentTypeController();
            $_FILES['template_file'] = [
                'name' => 'template.docx',
                'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'tmp_name' => $docxPath,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($docxPath),
            ];
            ob_start();
            $controller->validateTemplateUpload(new Request(), new Response());
            $jsonOut = ob_get_clean();
            $decoded = json_decode((string) $jsonOut, true);
            $this->assertTrue(is_array($decoded) && ($decoded['success'] ?? false) === true, 'validateTemplateUpload harus mengembalikan success=true.');
            $this->assertTrue(
                in_array('{{ttd_kaprodi}}', $decoded['markers'] ?? [], true)
                && in_array('{{ttd_kajur}}', $decoded['markers'] ?? [], true),
                'validateTemplateUpload harus mengembalikan penanda aktual dari DOCX.'
            );
        } finally {
            unset($_FILES['template_file']);
            @unlink($docxPath);
        }

        // 4. Guard JS di _route-builder.php tidak fallback ke {{ttd_kajur}} dan memeriksa aksi sign
        $routeBuilder = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/_route-builder.php');
        $this->assertTrue(is_string($routeBuilder), '_route-builder.php harus dapat dibaca.');
        $this->assertTrue(
            !str_contains($routeBuilder, "markersInput.value.toLowerCase() : '{{ttd_kajur}}'"),
            'checkTemplateMismatch() tidak boleh fallback ke {{ttd_kajur}}.'
        );
        $this->assertTrue(
            str_contains($routeBuilder, 'scanDocxTemplateMarkers'),
            '_route-builder.php harus memiliki helper scanDocxTemplateMarkers.'
        );

        // 5. Validasi sisi server menolak {{ttd_*}} tanpa langkah Tanda Tangan jabatan terkait
        $controller = new DocumentTypeController();
        $_POST = [
            'template_markers' => '{{nomor_surat}}, {{ttd_kaprodi}}',
            'workflow_steps' => ['Kaprodi'],
            'workflow_actions' => ['review'], // hanya Periksa, bukan Tanda Tangan
        ];
        $err = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($err) && str_contains($err, 'Penanda tidak cocok:') && str_contains($err, '{{ttd_kaprodi}}'),
            'Harus menolak {{ttd_kaprodi}} jika Kaprodi hanya memiliki langkah Periksa.'
        );

        $_POST = [
            'template_markers' => '{{nomor_surat}}, {{ttd_kaprodi}}',
            'workflow_steps' => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions' => ['review', 'sign'],
        ];
        $ok = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue($ok === null, 'Harus lolos jika Kaprodi memiliki langkah Tanda Tangan (sign).');
        $_POST = [];
    }
}

(new Issue04DocxMarkerValidationTest())->run();
