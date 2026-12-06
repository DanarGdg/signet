<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Ticket 01: Keamanan Unggah Berkas, Path Traversal, Validasi PDF, & HTTP Status JSON
 */
class StaffUploadSecurityAndJsonStatusTest {
    public function runAll(): array {
        $results = [];
        $methods = [
            'testResponseJsonPreservesHttpStatusSetViaStatusAndSetStatusCode',
            'testVerificationCheckRejectsNonPdfFileDisguisedWithPdfExtension',
            'testValidateTemplateEndpointEnforcesStaffTuJurusanAuthorization',
            'testTemplateUploadValidationRejectsPhpFakeDocxOversizeAndUploadErrors',
            'testTemplateUploadStoresUniqueNonPublicFilenamesWithoutOverwriting',
            'testCopyExistingFileRejectsPathTraversalSensitiveFilesAndNonPdf',
            'testApiDetailAndQueueActionReturnAccurateHttpErrorJsonStatus',
            'testControllersRejectMaliciousAndOversizedTemplateUploadsWithoutOrphanRecordsOrFiles',
            'testSubmissionStoreValidatesPrefilledAttachmentOwnershipAndBlocksIniSizeFallback',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    /**
     * Menjalankan aksi JSON/Response dalam proses PHP terisolasi dan menangkap kode status HTTP + body JSON.
     *
     * @return array{http_code: int, body: string, json: mixed}
     */
    private function captureJsonEndpointResponse(string $phpBody, string $prefix = '.tmp_json_'): array {
        $wrapped = <<<PHP
ob_start();
register_shutdown_function(static function (): void {
    \$body = (string) ob_get_clean();
    echo "HTTP_CODE=" . http_response_code() . "\n" . \$body;
});
{$phpBody}
PHP;
        $res = IsolatedPhpRunner::run($wrapped, $prefix);
        $stdout = trim($res['stdout']);
        $httpCode = 0;
        $body = $stdout;
        if (preg_match('/^HTTP_CODE=(\d+)\r?\n?(.*)$/s', $stdout, $m)) {
            $httpCode = (int) $m[1];
            $body = trim($m[2]);
        }
        return [
            'http_code' => $httpCode,
            'body'      => $body,
            'json'      => json_decode($body, true),
        ];
    }

    private function staffJurusanSessionPhp(bool $ajax = false): string {
        $ajaxHeaders = $ajax
            ? "\$_SERVER['HTTP_ACCEPT'] = 'application/json';\n\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';\n"
            : '';
        return $ajaxHeaders . <<<'PHP'
\App\Helpers\Session::set('user_id', 1001);
\App\Helpers\Session::set('role', 'staff_tu');
\App\Helpers\Session::set('user', [
    'id'                 => 1001,
    'role'               => 'staff_tu',
    'service_category'   => 'Admin Jurusan',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
]);
PHP;
    }

    /**
     * @param array<string, string> $entries
     */
    private function createZipArchive(string $path, array $entries): void {
        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat arsip ZIP uji.');
            }
            foreach ($entries as $entryPath => $content) {
                $zip->addFromString($entryPath, $content);
            }
            $zip->close();
            return;
        }
        $zipBase = $path . '.zip';
        $phar = new \PharData($zipBase);
        foreach ($entries as $entryPath => $content) {
            $phar->addFromString($entryPath, $content);
        }
        unset($phar);
        rename($zipBase, $path);
    }

    public function testResponseJsonPreservesHttpStatusSetViaStatusAndSetStatusCode(): void {
        $res404 = $this->captureJsonEndpointResponse(
            "(new \\Core\\Response())->status(404)->json(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);",
            '.tmp_resp_404_'
        );
        $this->assertTrue($res404['http_code'] === 404, 'Response::status(404)->json() harus mempertahankan HTTP 404. Dapat: ' . $res404['http_code']);

        $res403 = $this->captureJsonEndpointResponse(
            "\$r = new \\Core\\Response(); \$r->setStatusCode(403); \$r->json(['success' => false, 'message' => 'Akses ditolak.']);",
            '.tmp_resp_403_'
        );
        $this->assertTrue($res403['http_code'] === 403, 'Response::setStatusCode(403) diikuti json() harus mempertahankan HTTP 403. Dapat: ' . $res403['http_code']);

        $res422 = $this->captureJsonEndpointResponse(
            "(new \\Core\\Response())->status(400)->json(['success' => false, 'message' => 'Tidak valid.'], 422);",
            '.tmp_resp_422_'
        );
        $this->assertTrue($res422['http_code'] === 422, 'Response::json($data, 422) harus menerapkan kode status eksplisit 422. Dapat: ' . $res422['http_code']);

        $res200 = $this->captureJsonEndpointResponse(
            "(new \\Core\\Response())->json(['success' => true]);",
            '.tmp_resp_200_'
        );
        $this->assertTrue($res200['http_code'] === 200, 'Response::json($data) tanpa status sebelumnya harus mengembalikan HTTP 200. Dapat: ' . $res200['http_code']);
    }

    public function testVerificationCheckRejectsNonPdfFileDisguisedWithPdfExtension(): void {
        $tmpDir = BASE_PATH . '/storage/tmp_test_sec_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);
        $fakePdf = $tmpDir . '/evil_payload.pdf';
        file_put_contents($fakePdf, "<?php echo 'PGJ-2026-0001'; ?>\n");

        try {
            $fakePdfExport = var_export($fakePdf, true);
            $size = (int) filesize($fakePdf);

            $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['tab' => 'upload'];
\$_FILES = [
    'document_file' => [
        'name'     => 'evil_payload.pdf',
        'type'     => 'application/pdf',
        'tmp_name' => {$fakePdfExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\$controller = new class extends \\App\\Controllers\\VerificationController {
    public string \$redirectedTo = '';
    public function redirect(string \$url): void {
        \$this->redirectedTo = \$url;
    }
    public function render(string \$view, array \$data = [], string \$layout = 'app'): void {
        echo 'RENDERED_VIEW=' . \$view;
    }
};
ob_start();
\$controller->check(new \\Core\\Request(), new \\Core\\Response());
\$out = ob_get_clean();
echo json_encode([
    'redirected_to' => \$controller->redirectedTo,
    'flash_danger'  => \\App\\Helpers\\Flash::get('danger'),
    'output'        => \$out,
], JSON_UNESCAPED_UNICODE);
PHP, '.tmp_verif_fake_pdf_');

            $this->assertTrue($res['code'] === 0, 'Eksekusi VerificationController::check gagal: ' . $res['stderr']);
            $decoded = json_decode(trim($res['stdout']), true);
            $this->assertTrue(is_array($decoded), 'Output JSON VerificationController::check tidak valid: ' . $res['stdout']);
            $this->assertTrue(
                ($decoded['redirected_to'] ?? '') === '/verification',
                'Berkas non-PDF berekstensi .pdf harus ditolak dan diarahkan ke /verification sebelum ekstraksi kode. Output: ' . $res['stdout']
            );
            $this->assertTrue(
                !empty($decoded['flash_danger']) && str_contains(strtolower((string) $decoded['flash_danger']), 'pdf'),
                'Pesan flash danger PDF harus terpasang saat berkas non-PDF berekstensi .pdf diunggah. Output: ' . $res['stdout']
            );
            $this->assertTrue(
                !str_contains((string) ($decoded['output'] ?? ''), 'RENDERED_VIEW='),
                'Berkas non-PDF berekstensi .pdf tidak boleh lolos ke tahap render/ekstraksi verifikasi.'
            );
        } finally {
            @unlink($fakePdf);
            @rmdir($tmpDir);
        }
    }

    private function createMinimalDocx(string $path, string $bodyXml = '<w:p><w:r><w:t>{{nomor_surat}}</w:t></w:r></w:p>'): void {
        $docXml = '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            . $bodyXml
            . '</w:body></w:document>';
        $this->createZipArchive($path, [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"></Types>',
            'word/document.xml'   => $docXml,
        ]);
    }

    public function testValidateTemplateEndpointEnforcesStaffTuJurusanAuthorization(): void {
        $tmpDir = BASE_PATH . '/storage/tmp_test_sec_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);
        $docxPath = $tmpDir . '/valid_template.docx';
        $this->createMinimalDocx($docxPath);

        try {
            $docxExport = var_export($docxPath, true);
            $size = (int) filesize($docxPath);

            $deniedCases = [
                'staff_prodi' => [
                    'id'                 => 1002,
                    'role'               => 'staff_tu',
                    'service_category'   => 'Admin Prodi',
                    'academic_unit_id'   => 2,
                    'academic_unit_type' => 'prodi',
                ],
                'staff_keuangan' => [
                    'id'                 => 1009,
                    'role'               => 'staff_tu',
                    'service_category'   => 'Keuangan',
                    'academic_unit_id'   => 1,
                    'academic_unit_type' => 'jurusan',
                ],
                'staff_keuangan_jurusan' => [
                    'id'                 => 1010,
                    'role'               => 'staff_tu',
                    'service_category'   => 'Keuangan Jurusan',
                    'academic_unit_id'   => 1,
                    'academic_unit_type' => 'jurusan',
                ],
                'dosen_role' => [
                    'id'                 => 3,
                    'role'               => 'dosen',
                    'academic_unit_id'   => 1,
                    'academic_unit_type' => 'jurusan',
                ],
            ];

            foreach ($deniedCases as $label => $userSession) {
                $userExport = var_export($userSession, true);
                $res = $this->captureJsonEndpointResponse(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\\App\\Helpers\\Session::set('user_id', {$userSession['id']});
\\App\\Helpers\\Session::set('role', '{$userSession['role']}');
\\App\\Helpers\\Session::set('user', {$userExport});
\$_FILES = [
    'template_file' => [
        'name'     => 'valid_template.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$docxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\$controller = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$controller->validateTemplateUpload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_val_tpl_deny_');

                $this->assertTrue(
                    $res['http_code'] === 403,
                    "validate-template untuk {$label} harus mengembalikan HTTP 403. Dapat: {$res['http_code']} ({$res['body']})"
                );
                $this->assertTrue(
                    is_array($res['json']) && ($res['json']['success'] ?? true) === false,
                    "validate-template untuk {$label} harus mengembalikan JSON success=false. Output: {$res['body']}"
                );
            }

            // Staff TU Jurusan yang sah harus diizinkan (HTTP 200)
            $jurusanUser = [
                'id'                 => 1001,
                'role'               => 'staff_tu',
                'service_category'   => 'Admin Jurusan',
                'academic_unit_id'   => 1,
                'academic_unit_type' => 'jurusan',
            ];
            $jurusanExport = var_export($jurusanUser, true);
            $resAllow = $this->captureJsonEndpointResponse(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', {$jurusanExport});
\$_FILES = [
    'template_file' => [
        'name'     => 'valid_template.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$docxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
\$controller = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$controller->validateTemplateUpload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_val_tpl_allow_');

            $this->assertTrue(
                $resAllow['http_code'] === 200,
                "validate-template untuk Staff TU Jurusan sah harus mengembalikan HTTP 200. Dapat: {$resAllow['http_code']} ({$resAllow['body']})"
            );
            $this->assertTrue(
                is_array($resAllow['json']) && ($resAllow['json']['success'] ?? false) === true && in_array('{{nomor_surat}}', $resAllow['json']['markers'] ?? [], true),
                'validate-template untuk Staff TU Jurusan sah harus mengembalikan markers valid. Output: ' . $resAllow['body']
            );
        } finally {
            @unlink($docxPath);
            @rmdir($tmpDir);
        }
    }

    public function testTemplateUploadValidationRejectsPhpFakeDocxOversizeAndUploadErrors(): void {
        $tmpDir = BASE_PATH . '/storage/tmp_test_sec_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);

        $phpFile = $tmpDir . '/shell.php';
        file_put_contents($phpFile, "<?php echo 'pwned'; ?>");

        $fakeDocx = $tmpDir . '/fake.docx';
        file_put_contents($fakeDocx, "<?php echo 'not a docx'; ?>");

        $fakePdf = $tmpDir . '/fake.pdf';
        file_put_contents($fakePdf, "plain text pretending to be pdf");

        $validPdf = $tmpDir . '/valid.pdf';
        file_put_contents($validPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $validDocxTmp = $tmpDir . '/phpUpload123.tmp';
        $this->createMinimalDocx($validDocxTmp);

        $plainZipDocx = $tmpDir . '/plain_zip.docx';
        $this->createZipArchive($plainZipDocx, ['hello.txt' => 'no word/document.xml here']);

        try {
            // 1. .php ditolak
            $resPhp = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'shell.php',
                'tmp_name' => $phpFile,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($phpFile),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resPhp['success'] === false, 'Unggahan .php harus ditolak oleh validateTemplateUpload.');

            // 2. Fake .docx (berisi skrip PHP) ditolak
            $resFakeDocx = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'shell.docx',
                'tmp_name' => $fakeDocx,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($fakeDocx),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resFakeDocx['success'] === false, 'Berkas non-DOCX berekstensi .docx harus ditolak.');

            // 3. Arsip ZIP tanpa word/document.xml ditolak
            $resPlainZip = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'plain_zip.docx',
                'tmp_name' => $plainZipDocx,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($plainZipDocx),
            ], ['docx'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resPlainZip['success'] === false, 'Arsip ZIP tanpa word/document.xml harus ditolak sebagai DOCX.');

            // 4. Fake .pdf ditolak
            $resFakePdf = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'fake.pdf',
                'tmp_name' => $fakePdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($fakePdf),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resFakePdf['success'] === false, 'Berkas non-PDF berekstensi .pdf harus ditolak.');

            // 5. UPLOAD_ERR_INI_SIZE ditolak dengan pesan ukuran
            $resIniSize = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'big.docx',
                'tmp_name' => '',
                'error'    => UPLOAD_ERR_INI_SIZE,
                'size'     => 0,
            ], ['docx'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue(
                $resIniSize['success'] === false && str_contains(strtolower((string) $resIniSize['error']), 'ukuran'),
                'UPLOAD_ERR_INI_SIZE harus ditolak dengan pesan batas ukuran. Error: ' . ($resIniSize['error'] ?? '')
            );

            // 6. Batas ukuran khusus terlampaui ditolak
            $resOversize = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'valid.pdf',
                'tmp_name' => $validPdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($validPdf),
            ], ['pdf'], 10, false);
            $this->assertTrue(
                $resOversize['success'] === false && str_contains(strtolower((string) $resOversize['error']), 'ukuran'),
                'Berkas melebihi maxSizeBytes harus ditolak.'
            );

            // 7. PDF valid ditolak saat hanya docx yang diizinkan (Jenis Dokumen)
            $resPdfNotAllowed = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'valid.pdf',
                'tmp_name' => $validPdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($validPdf),
            ], ['docx'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resPdfNotAllowed['success'] === false, 'Berkas .pdf harus ditolak saat hanya .docx yang diizinkan.');

            // 8. PDF valid diterima saat ['docx', 'pdf'] diizinkan (Template Surat)
            $resPdfOk = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'valid.pdf',
                'tmp_name' => $validPdf,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($validPdf),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resPdfOk['success'] === true, 'PDF valid harus diterima untuk Template Surat. Error: ' . ($resPdfOk['error'] ?? ''));

            // 9. DOCX valid dengan tmp_name berakhiran .tmp (seperti upload PHP nyata) diterima
            $resDocxOk = \App\Helpers\FileUpload::validateTemplateUpload([
                'name'     => 'template_resmi.docx',
                'tmp_name' => $validDocxTmp,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($validDocxTmp),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($resDocxOk['success'] === true, 'DOCX valid dengan tmp_name .tmp harus diterima. Error: ' . ($resDocxOk['error'] ?? ''));
        } finally {
            foreach ([$phpFile, $fakeDocx, $fakePdf, $validPdf, $validDocxTmp, $plainZipDocx] as $f) {
                @unlink($f);
            }
            @rmdir($tmpDir);
        }
    }

    public function testTemplateUploadStoresUniqueNonPublicFilenamesWithoutOverwriting(): void {
        $tmpDir = BASE_PATH . '/storage/tmp_test_sec_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);
        $docx1 = $tmpDir . '/upload1.tmp';
        $docx2 = $tmpDir . '/upload2.tmp';
        $this->createMinimalDocx($docx1, '<w:p><w:r><w:t>VERSI_SATU {{nomor_surat}}</w:t></w:r></w:p>');
        $this->createMinimalDocx($docx2, '<w:p><w:r><w:t>VERSI_DUA {{nomor_surat}}</w:t></w:r></w:p>');

        $storedPaths = [];
        try {
            $u1 = \App\Helpers\FileUpload::handleTemplateUpload([
                'name'     => 'template-kembar.docx',
                'tmp_name' => $docx1,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($docx1),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($u1['success'] === true, 'Upload template 1 harus berhasil. Error: ' . ($u1['error'] ?? ''));
            $storedPaths[] = BASE_PATH . '/' . $u1['rel_path'];

            $u2 = \App\Helpers\FileUpload::handleTemplateUpload([
                'name'     => 'template-kembar.docx',
                'tmp_name' => $docx2,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($docx2),
            ], ['docx', 'pdf'], \App\Helpers\FileUpload::MAX_TEMPLATE_SIZE_BYTES, false);
            $this->assertTrue($u2['success'] === true, 'Upload template 2 harus berhasil. Error: ' . ($u2['error'] ?? ''));
            $storedPaths[] = BASE_PATH . '/' . $u2['rel_path'];

            $this->assertTrue($u1['rel_path'] !== $u2['rel_path'], 'Dua unggahan dengan nama berkas kembar tidak boleh menghasilkan rel_path yang sama.');
            $this->assertTrue(str_starts_with((string) $u1['rel_path'], 'storage/templates/'), 'Template harus disimpan di storage/templates/ (di luar public/).');
            $this->assertTrue(is_file(BASE_PATH . '/' . $u1['rel_path']) && is_file(BASE_PATH . '/' . $u2['rel_path']), 'Kedua berkas template unik harus tersimpan di disk tanpa saling menimpa.');
            $this->assertTrue(!file_exists(BASE_PATH . '/public/' . $u1['rel_path']), 'Berkas template unggahan tidak boleh ditulis ke direktori public/.');
            $this->assertTrue(
                file_get_contents(BASE_PATH . '/' . $u1['rel_path']) !== file_get_contents(BASE_PATH . '/' . $u2['rel_path']),
                'Isi berkas template pertama tidak boleh tertimpa oleh unggahan kedua.'
            );
        } finally {
            foreach ($storedPaths as $sp) {
                @unlink($sp);
            }
            @unlink($docx1);
            @unlink($docx2);
            @rmdir($tmpDir);
        }
    }

    public function testCopyExistingFileRejectsPathTraversalSensitiveFilesAndNonPdf(): void {
        $tmpUploadDir = BASE_PATH . '/storage/uploads/tmp_sec_copy_' . bin2hex(random_bytes(4));
        mkdir($tmpUploadDir, 0755, true);

        $fakePdf = $tmpUploadDir . '/not_a_pdf.pdf';
        file_put_contents($fakePdf, "<?php echo 'evil'; ?>");

        $xlsxFile = $tmpUploadDir . '/sheet.xlsx';
        file_put_contents($xlsxFile, 'not a pdf spreadsheet');

        $validPdf = $tmpUploadDir . '/lampiran_sah.pdf';
        file_put_contents($validPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $officialDocDir = BASE_PATH . '/storage/uploads/documents';
        if (!is_dir($officialDocDir)) {
            mkdir($officialDocDir, 0755, true);
        }
        $officialDocPdf = $officialDocDir . '/tmp_official_blocked_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($officialDocPdf, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $copiedPaths = [];
        try {
            $blockedPaths = [
                '../.env',
                '.env',
                'config/database.php',
                'storage/uploads/../../config/database.php',
                'storage/uploads/../../.env',
                'uploads/permintaan_dosen/../../../config/app.php',
                'storage/uploads/documents/' . basename($officialDocPdf),
                'storage/uploads/' . basename($tmpUploadDir) . '/not_a_pdf.pdf',
                'storage/uploads/' . basename($tmpUploadDir) . '/sheet.xlsx',
            ];

            foreach ($blockedPaths as $badPath) {
                $res = \App\Helpers\FileUpload::copyExistingFileToDocumentStorage($badPath);
                if (!empty($res['path'])) {
                    $copiedPaths[] = BASE_PATH . '/' . $res['path'];
                    $copiedPaths[] = BASE_PATH . '/public/' . $res['path'];
                }
                $this->assertTrue(
                    ($res['success'] ?? true) === false,
                    "copyExistingFileToDocumentStorage harus menolak path berbahaya/non-PDF '{$badPath}'."
                );
            }

            // PDF valid di dalam direktori penyimpanan yang diizinkan harus berhasil disalin
            $validRel = 'storage/uploads/' . basename($tmpUploadDir) . '/lampiran_sah.pdf';
            $ok = \App\Helpers\FileUpload::copyExistingFileToDocumentStorage($validRel);
            if (!empty($ok['path'])) {
                $copiedPaths[] = BASE_PATH . '/' . $ok['path'];
                $copiedPaths[] = BASE_PATH . '/public/' . $ok['path'];
            }
            $this->assertTrue(
                ($ok['success'] ?? false) === true && !empty($ok['path']),
                'copyExistingFileToDocumentStorage harus menerima PDF valid di direktori yang diizinkan. Error: ' . ($ok['error'] ?? '')
            );
        } finally {
            foreach ($copiedPaths as $cp) {
                @unlink($cp);
                @rmdir(dirname($cp));
            }
            @unlink($officialDocPdf);
            @unlink($fakePdf);
            @unlink($xlsxFile);
            @unlink($validPdf);
            @rmdir($tmpUploadDir);
        }
    }

    private function connectDb(): \PDO {
        $db = \Core\Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database PostgreSQL tidak tersedia.');
        }
        return $db;
    }

    public function testApiDetailAndQueueActionReturnAccurateHttpErrorJsonStatus(): void {
        $db = $this->connectDb();
        $staffSession = $this->staffJurusanSessionPhp(true);

        // 1. /api/staff/documents/{id} mengembalikan HTTP 404 saat dokumen tidak ditemukan
        $resDetail404 = $this->captureJsonEndpointResponse(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
{$staffSession}
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$controller->apiDetail(new \\Core\\Request(), new \\Core\\Response(), '99999999');
PHP, '.tmp_api_detail_404_');

        $this->assertTrue(
            $resDetail404['http_code'] === 404 && is_array($resDetail404['json']) && ($resDetail404['json']['success'] ?? true) === false,
            "/api/staff/documents/{id} untuk dokumen tidak ditemukan harus mengembalikan HTTP 404 JSON. Dapat: {$resDetail404['http_code']} ({$resDetail404['body']})"
        );

        // 2. Aksi antrean DocumentActionController::reject() via AJAX mengembalikan HTTP 404 saat dokumen tidak ditemukan
        $resAction404 = $this->captureJsonEndpointResponse(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['rejection_reason' => 'Uji status 404'];
{$staffSession}
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
\$controller->reject(new \\Core\\Request(), new \\Core\\Response(), '99999999');
PHP, '.tmp_action_reject_404_');

        $this->assertTrue(
            $resAction404['http_code'] === 404 && is_array($resAction404['json']) && ($resAction404['json']['success'] ?? true) === false,
            "DocumentActionController::reject() AJAX untuk dokumen tidak ditemukan harus mengembalikan HTTP 404 JSON. Dapat: {$resAction404['http_code']} ({$resAction404['body']})"
        );

        // 3. DocumentActionController::uploadRevision() AJAX menolak berkas .php dengan HTTP 422 JSON
        $subCode = 'TEST-SEC-REV-' . strtoupper(bin2hex(random_bytes(3)));
        $docId = \App\Services\DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Keamanan Upload Revision',
                'subject'                    => 'Uji Upload Revision',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            1,
            'storage/uploads/test_rev_sec_v1.pdf',
            1024
        );

        try {
            $resRev422 = $this->captureJsonEndpointResponse(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_FILES = [
    'revision_file' => [
        'name'     => 'evil.php',
        'type'     => 'application/x-php',
        'tmp_name' => '',
        'error'    => UPLOAD_ERR_OK,
        'size'     => 24,
    ],
];
{$staffSession}
\$controller = new \\App\\Controllers\\Staff\\DocumentActionController();
\$controller->uploadRevision(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_action_rev_422_');

            $this->assertTrue(
                $resRev422['http_code'] === 422
                    && is_array($resRev422['json'])
                    && ($resRev422['json']['success'] ?? true) === false
                    && str_contains(strtolower((string) ($resRev422['json']['message'] ?? '')), '.pdf'),
                "DocumentActionController::uploadRevision() AJAX untuk .php harus mengembalikan HTTP 422 dengan pesan ekstensi .pdf. Dapat: {$resRev422['http_code']} ({$resRev422['body']})"
            );
        } finally {
            $db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                $db->prepare('DELETE FROM audit_logs WHERE document_id = ?')->execute([$docId]);
                $db->prepare('DELETE FROM document_approval_steps WHERE document_id = ?')->execute([$docId]);
                $db->prepare('DELETE FROM document_versions WHERE document_id = ?')->execute([$docId]);
                $db->prepare('DELETE FROM documents WHERE id = ?')->execute([$docId]);
            } finally {
                $db->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");
            }
        }
    }

    public function testControllersRejectMaliciousAndOversizedTemplateUploadsWithoutOrphanRecordsOrFiles(): void {
        $db = $this->connectDb();
        $tmpDir = BASE_PATH . '/storage/tmp_test_sec_' . bin2hex(random_bytes(4));
        mkdir($tmpDir, 0755, true);
        $phpPayload = $tmpDir . '/shell_test.php';
        file_put_contents($phpPayload, "<?php echo 'hack'; ?>");

        $tplName = 'Uji Tolak PHP Template ' . bin2hex(random_bytes(3));
        $docTypeName = 'Uji Tolak PHP JenisDok ' . bin2hex(random_bytes(3));
        $versionTplId = 0;
        $staffSession = $this->staffJurusanSessionPhp(false);

        try {
            $phpExport = var_export($phpPayload, true);
            $size = (int) filesize($phpPayload);
            $tplNameExport = var_export($tplName, true);
            $dtNameExport = var_export($docTypeName, true);

            // 1a. TemplateController::upload() menolak payload .php dengan pesan format tidak diizinkan
            $resTplPhp = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => {$tplNameExport}, 'category' => 'Undangan', 'notes' => 'Uji keamanan PHP'];
\$_FILES = [
    'template_file' => [
        'name'     => 'shell_test.php',
        'type'     => 'application/x-php',
        'tmp_name' => {$phpExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_tpl_php_');

            $tplPhpFlash = (string) (json_decode(trim($resTplPhp['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($tplPhpFlash), 'tidak diizinkan'),
                'TemplateController::upload() harus menolak .php dengan pesan format tidak diizinkan. Flash: ' . $tplPhpFlash
            );

            // 1b. TemplateController::upload() menolak UPLOAD_ERR_INI_SIZE dengan pesan batas ukuran
            $resTplOversize = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => {$tplNameExport}, 'category' => 'Undangan', 'notes' => 'Uji keamanan'];
\$_FILES = [
    'template_file' => [
        'name'     => 'oversize.docx',
        'type'     => '',
        'tmp_name' => '',
        'error'    => UPLOAD_ERR_INI_SIZE,
        'size'     => 0,
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_tpl_oversize_');

            $tplFlash = (string) (json_decode(trim($resTplOversize['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($tplFlash), 'ukuran'),
                'TemplateController::upload() harus menolak UPLOAD_ERR_INI_SIZE dengan pesan batas ukuran. Flash: ' . $tplFlash
            );

            $stmtTpl = $db->prepare('SELECT id FROM document_templates WHERE name = ?');
            $stmtTpl->execute([$tplName]);
            $this->assertTrue(
                $stmtTpl->fetchColumn() === false,
                'TemplateController::upload tidak boleh menyimpan record DB saat template_file ditolak.'
            );
            $this->assertTrue(
                !file_exists(BASE_PATH . '/public/storage/templates/shell_test.php'),
                'TemplateController::upload tidak boleh menulis shell_test.php ke public/storage/templates/.'
            );

            // 2. TemplateController::uploadVersion() menolak .php dan UPLOAD_ERR_INI_SIZE tanpa menambah versi baru
            $stmtCreateTpl = $db->prepare("
                INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, is_active, uploaded_by, created_at)
                VALUES (1, 1, :name, 'Uji uploadVersion', 'storage/templates/template_surat_aktif.pdf', 1, 1001, NOW())
                RETURNING id
            ");
            $stmtCreateTpl->execute(['name' => $tplName . ' Ver']);
            $versionTplId = (int) $stmtCreateTpl->fetchColumn();

            $resVerPhp = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Uji tolak PHP versi', 'version_string' => 'v2.0'];
\$_FILES = [
    'template_file' => [
        'name'     => 'shell_test.php',
        'type'     => 'application/x-php',
        'tmp_name' => {$phpExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$versionTplId}');
PHP, '.tmp_tpl_ver_php_');

            $verPhpFlash = (string) (json_decode(trim($resVerPhp['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($verPhpFlash), 'tidak diizinkan'),
                'TemplateController::uploadVersion() harus menolak .php dengan pesan format tidak diizinkan. Flash: ' . $verPhpFlash
            );

            $resVerOversize = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Perbarui versi uji', 'version_string' => 'v2.0'];
\$_FILES = [
    'template_file' => [
        'name'     => 'oversize_v2.docx',
        'type'     => '',
        'tmp_name' => '',
        'error'    => UPLOAD_ERR_INI_SIZE,
        'size'     => 0,
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$versionTplId}');
PHP, '.tmp_tpl_ver_oversize_');

            $verFlash = (string) (json_decode(trim($resVerOversize['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($verFlash), 'ukuran'),
                'TemplateController::uploadVersion() harus menolak UPLOAD_ERR_INI_SIZE dengan pesan batas ukuran. Flash: ' . $verFlash
            );
            $verCount = (int) $db->query("SELECT COUNT(*) FROM document_template_versions WHERE template_id = {$versionTplId}")->fetchColumn();
            $this->assertTrue($verCount === 0, 'TemplateController::uploadVersion() tidak boleh membuat baris versi baru saat unggahan gagal.');

            // 3. DocumentTypeController::store() menolak UPLOAD_ERR_INI_SIZE dan .php tanpa meninggalkan record document_types yatim
            $resDtOversize = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$dtNameExport},
    'description'      => 'Uji keamanan unggah template',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Ketua Jurusan'],
    'workflow_actions' => ['sign'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'oversize.docx',
        'type'     => '',
        'tmp_name' => '',
        'error'    => UPLOAD_ERR_INI_SIZE,
        'size'     => 0,
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_dt_oversize_');

            $dtFlash = (string) (json_decode(trim($resDtOversize['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($dtFlash), 'ukuran'),
                'DocumentTypeController::store() harus menolak UPLOAD_ERR_INI_SIZE dengan pesan batas ukuran. Flash: ' . $dtFlash
            );

            $resDtPhp = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$dtNameExport},
    'description'      => 'Uji keamanan unggah PHP',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Ketua Jurusan'],
    'workflow_actions' => ['sign'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'shell_test.php',
        'type'     => 'application/x-php',
        'tmp_name' => {$phpExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$size},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_dt_php_');

            $dtPhpFlash = (string) (json_decode(trim($resDtPhp['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($dtPhpFlash), 'tidak diizinkan'),
                'DocumentTypeController::store() harus menolak .php dengan pesan format tidak diizinkan. Flash: ' . $dtPhpFlash
            );

            $stmtDt = $db->prepare('SELECT id FROM document_types WHERE name = ?');
            $stmtDt->execute([$docTypeName]);
            $this->assertTrue(
                $stmtDt->fetchColumn() === false,
                'DocumentTypeController::store tidak boleh membuat record document_types yatim saat unggahan template ditolak.'
            );
            $this->assertTrue(
                !file_exists(BASE_PATH . '/public/storage/templates/shell_test.php'),
                'DocumentTypeController::store tidak boleh menulis shell_test.php ke public/storage/templates/.'
            );
        } finally {
            if ($versionTplId > 0) {
                $db->prepare('DELETE FROM document_template_versions WHERE template_id = ?')->execute([$versionTplId]);
                $db->prepare('DELETE FROM document_templates WHERE id = ?')->execute([$versionTplId]);
            }
            $db->prepare('DELETE FROM document_templates WHERE name = ?')->execute([$tplName]);
            $db->prepare('DELETE FROM document_types WHERE name = ?')->execute([$docTypeName]);
            @unlink(BASE_PATH . '/public/storage/templates/shell_test.php');
            @unlink($phpPayload);
            @rmdir($tmpDir);
        }
    }

    public function testSubmissionStoreValidatesPrefilledAttachmentOwnershipAndBlocksIniSizeFallback(): void {
        $db = $this->connectDb();

        // Cari jenis dokumen pejabat aktif JTIK dan dosen JTIK + dosen non-JTIK
        $docTypeId = (int) $db->query("
            SELECT id FROM document_types
             WHERE is_active = 1 AND category = 'pejabat' AND COALESCE(code, '') <> 'LAINNYA-DOSEN'
               AND (academic_unit_id IS NULL OR academic_unit_id IN (1, 2))
             ORDER BY id ASC LIMIT 1
        ")->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Jenis dokumen pejabat JTIK tidak ditemukan.');

        $jtikLecturer = $db->query("
            SELECT l.id, l.user_id FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1 AND l.academic_unit_id IN (1, 2)
            ORDER BY l.id ASC LIMIT 1
        ")->fetch(\PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($jtikLecturer), 'Dosen JTIK tidak ditemukan.');

        $otherLecturer = $db->query("
            SELECT l.id, l.user_id FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1 AND l.academic_unit_id NOT IN (
                SELECT id FROM academic_units WHERE id = 1 OR parent_id = 1
            )
            ORDER BY l.id ASC LIMIT 1
        ")->fetch(\PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($otherLecturer), 'Dosen jurusan lain tidak ditemukan.');

        $signerPositionId = (int) $db->query("
            SELECT l.id FROM lecturers l
            JOIN users u ON u.id = l.user_id
            WHERE u.is_active = 1 AND l.academic_unit_id IN (1, 2)
            ORDER BY l.id ASC LIMIT 1
        ")->fetchColumn();

        $tmpUploadDir = BASE_PATH . '/storage/uploads/tmp_sec_sub_' . bin2hex(random_bytes(4));
        mkdir($tmpUploadDir, 0755, true);
        $validPdfRel = 'storage/uploads/' . basename($tmpUploadDir) . '/lampiran_tiket.pdf';
        $validPdfAbs = BASE_PATH . '/' . $validPdfRel;
        file_put_contents($validPdfAbs, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $nonPdfRel = 'storage/uploads/' . basename($tmpUploadDir) . '/lampiran_excel.xlsx';
        $nonPdfAbs = BASE_PATH . '/' . $nonPdfRel;
        file_put_contents($nonPdfAbs, 'not a pdf');

        $otherPdfRel = 'storage/uploads/' . basename($tmpUploadDir) . '/lampiran_jurusan_lain.pdf';
        $otherPdfAbs = BASE_PATH . '/' . $otherPdfRel;
        file_put_contents($otherPdfAbs, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");

        $createdTicketIds = [];
        $createdDocIds = [];

        try {
            // Tiket sah milik dosen JTIK
            $codeJtik = 'PMT-SEC-JTIK-' . strtoupper(bin2hex(random_bytes(3)));
            $stmtT1 = $db->prepare("
                INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, created_at, updated_at)
                VALUES (:code, 'Tiket Uji Keamanan JTIK', :dt, :req, 'Uji keamanan', 'baru', NOW(), NOW())
                RETURNING id
            ");
            $stmtT1->execute(['code' => $codeJtik, 'dt' => $docTypeId, 'req' => (int) $jtikLecturer['user_id']]);
            $jtikTicketId = (int) $stmtT1->fetchColumn();
            $createdTicketIds[] = $jtikTicketId;

            $db->prepare("
                INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size, file_type, uploaded_at)
                VALUES (:rid, 'lampiran_tiket.pdf', :fpath, :fsize, 'pdf', NOW())
            ")->execute(['rid' => $jtikTicketId, 'fpath' => $validPdfRel, 'fsize' => (int) filesize($validPdfAbs)]);

            $db->prepare("
                INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size, file_type, uploaded_at)
                VALUES (:rid, 'lampiran_excel.xlsx', :fpath, :fsize, 'xlsx', NOW())
            ")->execute(['rid' => $jtikTicketId, 'fpath' => $nonPdfRel, 'fsize' => (int) filesize($nonPdfAbs)]);

            // Tiket milik dosen jurusan lain
            $codeOther = 'PMT-SEC-OTH-' . strtoupper(bin2hex(random_bytes(3)));
            $stmtT2 = $db->prepare("
                INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status, created_at, updated_at)
                VALUES (:code, 'Tiket Uji Jurusan Lain', :dt, :req, 'Uji lintas jurusan', 'baru', NOW(), NOW())
                RETURNING id
            ");
            $stmtT2->execute(['code' => $codeOther, 'dt' => $docTypeId, 'req' => (int) $otherLecturer['user_id']]);
            $otherTicketId = (int) $stmtT2->fetchColumn();
            $createdTicketIds[] = $otherTicketId;

            $db->prepare("
                INSERT INTO lampiran_permintaan_dosen (request_id, file_name, file_path, file_size, file_type, uploaded_at)
                VALUES (:rid, 'lampiran_jurusan_lain.pdf', :fpath, :fsize, 'pdf', NOW())
            ")->execute(['rid' => $otherTicketId, 'fpath' => $otherPdfRel, 'fsize' => (int) filesize($otherPdfAbs)]);

            $basePost = [
                'title'            => 'Uji Keamanan Ajukan ' . bin2hex(random_bytes(3)),
                'subject_type'     => 'dosen',
                'applicant_id'     => (string) $jtikLecturer['user_id'],
                'document_type_id' => (string) $docTypeId,
                'declaration'      => '1',
                'route_steps'      => json_encode([['position_id' => $signerPositionId, 'action' => 'sign']]),
            ];

            $runStore = static function (array $post, array $files = []): array {
                $postExport = var_export($post, true);
                $filesExport = var_export($files, true);
                $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = {$postExport};
\$_FILES = {$filesExport};
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['form_errors' => \$_SESSION['form_errors'] ?? []], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\SubmissionController();
\$c->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_sub_sec_');
                if ($res['code'] !== 0) {
                    throw new RuntimeException('SubmissionController::store gagal: ' . $res['stderr']);
                }
                $decoded = json_decode(trim($res['stdout']), true);
                return is_array($decoded) ? ($decoded['form_errors'] ?? []) : [];
            };

            // (a) prefilled_file_path tanpa from_request_id harus ditolak
            $errNoTicket = $runStore(array_merge($basePost, [
                'prefilled_file_path' => $validPdfRel,
            ]));
            $this->assertTrue(
                !empty($errNoTicket['document']),
                'prefilled_file_path tanpa from_request_id harus ditolak.'
            );

            // (b) prefilled_file_path .env / traversal pada tiket sah harus ditolak
            $errEnv = $runStore(array_merge($basePost, [
                'from_request_id'     => (string) $jtikTicketId,
                'prefilled_file_path' => '../.env',
            ]));
            $this->assertTrue(
                !empty($errEnv['document']),
                'prefilled_file_path ../.env harus ditolak.'
            );

            // (c) prefilled_file_path milik tiket jurusan lain harus ditolak
            $errCrossUnit = $runStore(array_merge($basePost, [
                'from_request_id'     => (string) $otherTicketId,
                'prefilled_file_path' => $otherPdfRel,
            ]));
            $this->assertTrue(
                !empty($errCrossUnit['document']),
                'prefilled_file_path dari tiket jurusan lain harus ditolak.'
            );

            // (d) prefilled_file_path berformat non-PDF (.xlsx) milik tiket sah harus ditolak
            $errNonPdf = $runStore(array_merge($basePost, [
                'from_request_id'     => (string) $jtikTicketId,
                'prefilled_file_path' => $nonPdfRel,
            ]));
            $this->assertTrue(
                !empty($errNonPdf['document']),
                'prefilled_file_path non-PDF (.xlsx) pada tiket sah harus ditolak.'
            );

            // (e) UPLOAD_ERR_INI_SIZE harus gagal dengan pesan ukuran dan TIDAK mundur ke lampiran lama
            $errIniSize = $runStore(array_merge($basePost, [
                'from_request_id'     => (string) $jtikTicketId,
                'prefilled_file_path' => $validPdfRel,
            ]), [
                'document' => [
                    'name'     => 'terlalu_besar.pdf',
                    'type'     => '',
                    'tmp_name' => '',
                    'error'    => UPLOAD_ERR_INI_SIZE,
                    'size'     => 0,
                ],
            ]);
            $this->assertTrue(
                !empty($errIniSize['document']) && str_contains(strtolower((string) $errIniSize['document']), 'ukuran'),
                'UPLOAD_ERR_INI_SIZE harus gagal dengan pesan ukuran berkas dan tidak mundur ke lampiran lama. Errors: ' . json_encode($errIniSize)
            );

            // (f) Lampiran PDF sah milik tiket JTIK terotorisasi tanpa error unggah harus berhasil
            $okTitle = 'Uji Keamanan Ajukan Sah ' . bin2hex(random_bytes(3));
            $errOk = $runStore(array_merge($basePost, [
                'title'               => $okTitle,
                'from_request_id'     => (string) $jtikTicketId,
                'prefilled_file_path' => $validPdfRel,
            ]));
            $this->assertTrue(
                $errOk === [],
                'Pengajuan dengan lampiran PDF sah dari tiket JTIK harus berhasil. Errors: ' . json_encode($errOk)
            );

            $stmtDoc = $db->prepare('SELECT id FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1');
            $stmtDoc->execute([$okTitle]);
            $okDocId = (int) $stmtDoc->fetchColumn();
            $this->assertTrue($okDocId > 0, 'Dokumen dari lampiran PDF tiket sah harus tersimpan di tabel documents.');
            $createdDocIds[] = $okDocId;
        } finally {
            $strayStmt = $db->query("SELECT id FROM documents WHERE title LIKE 'Uji Keamanan Ajukan %'");
            foreach ($strayStmt ? $strayStmt->fetchAll(\PDO::FETCH_COLUMN) : [] as $strayId) {
                $createdDocIds[] = (int) $strayId;
            }
            $createdDocIds = array_values(array_unique($createdDocIds));
            $db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
            try {
                foreach ($createdDocIds as $docId) {
                    $verStmt = $db->prepare('SELECT file_path FROM document_versions WHERE document_id = ?');
                    $verStmt->execute([$docId]);
                    foreach ($verStmt->fetchAll(\PDO::FETCH_COLUMN) as $vp) {
                        $rel = ltrim((string) $vp, '/\\');
                        if ($rel !== '') {
                            @unlink(BASE_PATH . '/' . $rel);
                            @rmdir(dirname(BASE_PATH . '/' . $rel));
                            @unlink(BASE_PATH . '/public/' . $rel);
                            @rmdir(dirname(BASE_PATH . '/public/' . $rel));
                        }
                    }
                    $db->prepare('UPDATE permintaan_dosen SET related_document_id = NULL WHERE related_document_id = ?')->execute([$docId]);
                    $db->prepare('DELETE FROM notifications WHERE document_id = ?')->execute([$docId]);
                    $db->prepare('DELETE FROM audit_logs WHERE document_id = ?')->execute([$docId]);
                    $db->prepare('DELETE FROM document_approval_steps WHERE document_id = ?')->execute([$docId]);
                    $db->prepare('DELETE FROM document_versions WHERE document_id = ?')->execute([$docId]);
                    $db->prepare('DELETE FROM documents WHERE id = ?')->execute([$docId]);
                }
                foreach ($createdTicketIds as $tid) {
                    $db->prepare('DELETE FROM lampiran_permintaan_dosen WHERE request_id = ?')->execute([$tid]);
                    $db->prepare('DELETE FROM permintaan_dosen WHERE id = ?')->execute([$tid]);
                }
            } finally {
                $db->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");
            }
            @unlink($validPdfAbs);
            @unlink($nonPdfAbs);
            @unlink($otherPdfAbs);
            @rmdir($tmpUploadDir);
        }
    }
}
