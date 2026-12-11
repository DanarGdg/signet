<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\DocumentTypeController;
use App\Helpers\FileUpload;
use Core\Request;
use Core\Response;
use PharData;
use RuntimeException;
use Throwable;
use ZipArchive;

class Issue04DocxMarkerValidationTest
{
    public function runAll(): array
    {
        try {
            $this->run();
            return ['testDocxMarkerValidationAndUnifiedRoleMap' => ['passed' => true, 'error' => null]];
        } catch (Throwable $e) {
            return ['testDocxMarkerValidationAndUnifiedRoleMap' => ['passed' => false, 'error' => $e->getMessage()]];
        }
    }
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
        $routeBuilder = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/_route-builder.php');
        $this->assertTrue(is_string($routeBuilder), '_route-builder.php harus dapat dibaca.');
        $this->assertTrue(
            str_contains($routeBuilder, 'id="route-mismatch-box" style="display: none;"'),
            'Banner route-mismatch-box di _route-builder.php harus tersembunyi secara default.'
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

            // 3. Helper extractTemplateUploadPayload mengembalikan payload penanda aktual tanpa exit
            $controller = new DocumentTypeController();
            $_FILES['template_file'] = [
                'name' => 'template.docx',
                'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'tmp_name' => $docxPath,
                'error' => UPLOAD_ERR_OK,
                'size' => filesize($docxPath),
            ];
            $result = $controller->extractTemplateUploadPayload();
            $decoded = $result['payload'] ?? [];
            $this->assertTrue(($result['status'] ?? 0) === 200 && ($decoded['success'] ?? false) === true, 'extractTemplateUploadPayload harus mengembalikan status 200 dan success=true.');
            $this->assertTrue(
                in_array('{{ttd_kaprodi}}', $decoded['markers'] ?? [], true)
                && in_array('{{ttd_kajur}}', $decoded['markers'] ?? [], true),
                'extractTemplateUploadPayload harus mengembalikan penanda aktual dari DOCX.'
            );
        } finally {
            unset($_FILES['template_file']);
            @unlink($docxPath);
        }

        // 4. Guard JS di _route-builder.php tidak fallback ke {{ttd_kajur}} dan memakai slot bernomor
        $routeBuilder = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/_route-builder.php');
        $this->assertTrue(is_string($routeBuilder), '_route-builder.php harus dapat dibaca.');
        $this->assertTrue(
            !str_contains($routeBuilder, "markersInput.value.toLowerCase() : '{{ttd_kajur}}'"),
            'checkTemplateMismatch() tidak boleh fallback ke {{ttd_kajur}}.'
        );
        $this->assertTrue(
            str_contains($routeBuilder, 'syncSignatureSlotSelectors') && str_contains($routeBuilder, 'checkTemplateMismatch'),
            '_route-builder.php harus memiliki sinkronisasi slot bernomor dan validasi 1-ke-1.'
        );

        $editView = file_get_contents(BASE_PATH . '/app/Views/staff/document-types/edit.php');
        $this->assertTrue(is_string($editView), 'edit.php harus dapat dibaca.');
        $this->assertTrue(
            !str_contains($editView, '2 langkah Tanda Tangan'),
            'edit.php tidak boleh menampilkan banner statis 2 langkah Tanda Tangan.'
        );
        $this->assertTrue(
            !str_contains($editView, "\$storedMarkers !== [] ? \$storedMarkers :"),
            'edit.php tidak boleh menggunakan fallback marker hardcoded.'
        );

        // 5. Validasi sisi server menegakkan kecocokan ketat 1-ke-1 slot {{ttd_1}} dan menolak token jabatan lama
        $controller = new DocumentTypeController();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'template_markers' => '{{nomor_surat}}, {{ttd_1}}',
            'workflow_steps' => ['Kaprodi'],
            'workflow_actions' => ['verify'], // hanya Verifikasi, bukan Tanda Tangan
        ];
        $err = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($err) && str_contains($err, 'Penanda tidak cocok:') && str_contains($err, '{{ttd_1}}'),
            'Harus menolak {{ttd_1}} jika tidak ada langkah Tanda Tangan.'
        );

        $_POST = [
            'template_markers' => '{{nomor_surat}}, {{ttd_kaprodi}}',
            'workflow_steps' => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions' => ['verify', 'sign'],
        ];
        $errLegacy = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue(
            is_string($errLegacy) && str_contains($errLegacy, 'Penanda tidak cocok:') && str_contains($errLegacy, '{{ttd_kaprodi}}'),
            'Harus menolak penanda berbasis jabatan lama {{ttd_kaprodi}}.'
        );

        $_POST = [
            'template_markers' => '{{nomor_surat}}, {{ttd_1}}',
            'workflow_steps' => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions' => ['verify', 'sign'],
            'workflow_markers' => ['', '{{ttd_1}}'],
        ];
        $ok = $controller->validateWorkflowStepsAndMarkers(new Request());
        $this->assertTrue($ok === null, 'Harus lolos jika slot {{ttd_1}} cocok 1-ke-1 dengan langkah Tanda Tangan.');
        $_POST = [];
    }
}
