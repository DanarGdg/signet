<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\SubmissionController;
use App\Helpers\Session;
use App\Models\DocumentType;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Throwable;

class DocumentTypeRulesManagementTest {
    private PDO $db;
    private DocumentType $docTypeModel;
    private array $cleanupTypeIds = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->docTypeModel = new DocumentType();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testBuiltInDocumentTypesHaveInitialEditingRules',
            'testDocumentTypeEncodesAndPersistsRulesAndPlaceholdersOnCreateAndUpdate',
            'testStaffFormsRenderEditableInputsAndPrepopulateSavedRules',
            'testStaffFormsSupportReviewScopeNoneOptionAndExaminerDisplay',
            'testStaffControllerStoreAndUpdatePersistRulesAndPlaceholders',
            'testMahasiswaSubmissionPageDisplaysRulesSavedByStaffTu',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                try {
                    $this->tearDown();
                } catch (Throwable) {
                }
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupTypeIds = [];
    }

    private function tearDown(): void {
        foreach ($this->cleanupTypeIds as $id) {
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = ?')->execute([$id]);
            $this->db->prepare('DELETE FROM document_types WHERE id = ?')->execute([$id]);
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testBuiltInDocumentTypesHaveInitialEditingRules(): void {
        $expectedCodes = ['SK-AKTIF', 'SP-MAGANG-TI', 'ACC-MBKM', 'ACC-TA', 'REC-LOMBA'];
        $types = $this->docTypeModel->getActiveTypesForStudent(2);
        $byCode = [];
        foreach ($types as $type) {
            $byCode[(string) ($type['code'] ?? '')] = $type;
        }
        $sbm = $this->docTypeModel->findActiveSelfSignType();
        if ($sbm !== null && !empty($sbm['code'])) {
            $byCode[(string) $sbm['code']] = $sbm;
            $expectedCodes[] = (string) $sbm['code'];
        }

        foreach ($expectedCodes as $code) {
            $this->assertTrue(isset($byCode[$code]), "Jenis dokumen bawaan {$code} tidak ditemukan untuk mahasiswa.");
            $row = $byCode[$code];
            $this->assertTrue(!empty($row['editable_rules']), "Jenis dokumen {$code} harus memiliki editable_rules awal.");
            $this->assertTrue(!empty($row['restricted_rules']), "Jenis dokumen {$code} harus memiliki restricted_rules awal.");
            $this->assertTrue(!empty($row['format_rules']), "Jenis dokumen {$code} harus memiliki format_rules awal.");
        }
    }

    public function testDocumentTypeEncodesAndPersistsRulesAndPlaceholdersOnCreateAndUpdate(): void {
        if ($this->docTypeModel->encodeTemplateRules("   \n  ") !== null) {
            throw new RuntimeException('encodeTemplateRules harus mengembalikan null untuk input kosong.');
        }

        $encoded = $this->docTypeModel->encodeTemplateRules("Nama mahasiswa\nNIM, Program Studi\n");
        if ($encoded !== '["Nama mahasiswa","NIM","Program Studi"]') {
            throw new RuntimeException('encodeTemplateRules tidak menyandikan JSON dengan benar: ' . var_export($encoded, true));
        }

        $typeId = $this->docTypeModel->createType([
            'name' => 'Uji Aturan Jenis Dokumen',
            'description' => 'Deskripsi uji aturan',
            'review_scope' => 'prodi',
            'academic_unit_id' => 2,
            'editable_rules' => "Nama dan NIM\nTanggal surat",
            'restricted_rules' => ['Kop surat', 'Blok tanda tangan'],
            'format_rules' => "Times New Roman 12\nPDF maksimal 5 MB",
            'system_placeholders' => '{{nomor_surat}},{{ttd_1}},{{qr_verifikasi}}',
        ]);
        $this->cleanupTypeIds[] = $typeId;

        $created = $this->docTypeModel->getTypeWithRoute($typeId);
        $this->assertTrue($created !== null, 'Jenis dokumen baru harus ditemukan.');
        $this->assertTrue($created['editable_rules'] === ['Nama dan NIM', 'Tanggal surat'], 'editable_rules hasil createType tidak sesuai.');
        $this->assertTrue($created['restricted_rules'] === ['Kop surat', 'Blok tanda tangan'], 'restricted_rules hasil createType tidak sesuai.');
        $this->assertTrue($created['format_rules'] === ['Times New Roman 12', 'PDF maksimal 5 MB'], 'format_rules hasil createType tidak sesuai.');
        $this->assertTrue($created['system_placeholders'] === ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'system_placeholders hasil createType tidak sesuai.');

        $updated = $this->docTypeModel->updateType($typeId, [
            'name' => 'Uji Aturan Jenis Dokumen Diperbarui',
            'description' => 'Deskripsi diperbarui',
            'review_scope' => 'prodi',
            'academic_unit_id' => 2,
            'editable_rules' => "Nama dan NIM saja",
            'restricted_rules' => '',
            'format_rules' => ['Kertas A4'],
            'system_placeholders' => "{{nomor_surat}}\n{{ttd_2}}",
        ]);
        $this->assertTrue($updated === true, 'updateType harus mengembalikan true.');

        $afterUpdate = $this->docTypeModel->findActiveTypeForStudent($typeId, 2);
        $this->assertTrue($afterUpdate !== null, 'Jenis dokumen hasil update harus ditemukan oleh mahasiswa.');
        $this->assertTrue($afterUpdate['editable_rules'] === ['Nama dan NIM saja'], 'editable_rules hasil update tidak sesuai.');
        $this->assertTrue($afterUpdate['restricted_rules'] === [], 'restricted_rules kosong harus terurai menjadi [].');
        $this->assertTrue($afterUpdate['format_rules'] === ['Kertas A4'], 'format_rules hasil update tidak sesuai.');
        $this->assertTrue($afterUpdate['system_placeholders'] === ['{{nomor_surat}}', '{{ttd_2}}'], 'system_placeholders hasil update tidak sesuai.');

        $rawStmt = $this->db->prepare('SELECT restricted_rules FROM document_types WHERE id = ?');
        $rawStmt->execute([$typeId]);
        $this->assertTrue($rawStmt->fetchColumn() === null, 'Kolom restricted_rules yang dikosongkan harus tersimpan sebagai NULL.');
    }

    public function testStaffFormsRenderEditableInputsAndPrepopulateSavedRules(): void {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }

        $units = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'type' => 'jurusan'],
            ['id' => 2, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $defaultUnitId = 1;
        $defaultUnitType = 'jurusan';

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        $createHtml = ob_get_clean() ?: '';

        foreach (['name="editable_rules"', 'name="restricted_rules"', 'name="format_rules"', 'name="template_markers"'] as $attr) {
            $this->assertTrue(str_contains($createHtml, $attr), "View create.php harus memiliki input {$attr}.");
        }
        $this->assertTrue(
            preg_match('/<textarea[^>]*name="template_markers"/i', $createHtml) === 1,
            'View create.php harus menyediakan input template_markers yang dapat diedit.'
        );

        $type = [
            'id' => 99,
            'name' => 'Surat Uji Edit',
            'category' => 'Akademik',
            'category_badge' => 'Akademik',
            'description' => 'Deskripsi uji',
            'review_scope' => 'jurusan',
            'academic_unit_id' => 1,
            'academic_unit_name' => 'Jurusan Teknik Informatika dan Komputer',
            'editable_rules' => ['Aturan boleh diubah khusus A', 'Aturan boleh diubah khusus B'],
            'restricted_rules' => ['Aturan jangan diubah khusus X'],
            'format_rules' => ['Format khusus PDF A4'],
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        $editHtml = ob_get_clean() ?: '';

        $this->assertTrue(str_contains($editHtml, 'Aturan boleh diubah khusus A'), 'View edit.php harus menampilkan ulang editable_rules tersimpan.');
        $this->assertTrue(str_contains($editHtml, 'Aturan jangan diubah khusus X'), 'View edit.php harus menampilkan ulang restricted_rules tersimpan.');
        $this->assertTrue(str_contains($editHtml, 'Format khusus PDF A4'), 'View edit.php harus menampilkan ulang format_rules tersimpan.');
        $this->assertTrue(str_contains($editHtml, '{{ttd_1}}'), 'View edit.php harus menampilkan ulang system_placeholders tersimpan.');
        $this->assertTrue(
            preg_match('/<textarea[^>]*name="template_markers"/i', $editHtml) === 1,
            'View edit.php harus menyediakan input template_markers yang dapat diedit.'
        );
    }

    public function testStaffFormsSupportReviewScopeNoneOptionAndExaminerDisplay(): void {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }

        $units = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'type' => 'jurusan'],
        ];
        $defaultUnitId = 1;
        $defaultUnitType = 'jurusan';

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        $createHtml = ob_get_clean() ?: '';

        $this->assertTrue(
            preg_match('/<option\s+value="none"/i', $createHtml) === 1,
            'View create.php harus menyediakan opsi review_scope = none.'
        );

        $type = [
            'id' => 100,
            'name' => 'Dokumen Tanpa Pemeriksaan TU',
            'category' => 'Akademik',
            'category_badge' => 'Akademik',
            'description' => 'Deskripsi',
            'review_scope' => 'none',
            'academic_unit_id' => 1,
            'academic_unit_name' => 'Jurusan Teknik Informatika dan Komputer',
            'editable_rules' => [],
            'restricted_rules' => [],
            'format_rules' => [],
            'system_placeholders' => [],
        ];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        $editHtml = ob_get_clean() ?: '';

        $this->assertTrue(
            preg_match('/<option\s+value="none"[^>]*selected/i', $editHtml) === 1,
            'View edit.php harus memilih opsi review_scope = none saat data bertipe none.'
        );
        $this->assertTrue(
            preg_match('/id="examiner-display"[^>]*value="-"/i', $editHtml) === 1,
            'View edit.php harus menampilkan "-" pada examiner-display saat review_scope = none.'
        );
    }

    public function testStaffControllerStoreAndUpdatePersistRulesAndPlaceholders(): void {
        $uniqueName = 'Uji Controller Aturan ' . uniqid();
        $createdId = $this->storeTypeViaController($uniqueName, [
            'description' => 'Desc',
            'editable_rules' => "Isi data diri\nTujuan surat",
            'restricted_rules' => 'Kop surat resmi',
            'format_rules' => 'PDF A4',
            'template_markers' => '{{nomor_surat}},{{ttd_1}}',
        ]);
        $this->assertTrue($createdId > 0, 'DocumentTypeController::store harus menyimpan jenis dokumen baru ke database.');

        $saved = $this->docTypeModel->getTypeWithRoute($createdId);
        $this->assertTrue($saved !== null, 'Jenis dokumen hasil store harus dapat dibaca.');
        $this->assertTrue($saved['editable_rules'] === ['Isi data diri', 'Tujuan surat'], 'store() harus menyimpan editable_rules.');
        $this->assertTrue($saved['restricted_rules'] === ['Kop surat resmi'], 'store() harus menyimpan restricted_rules.');
        $this->assertTrue($saved['format_rules'] === ['PDF A4'], 'store() harus menyimpan format_rules.');
        $this->assertTrue($saved['system_placeholders'] === ['{{nomor_surat}}', '{{ttd_1}}'], 'store() harus menyimpan system_placeholders.');

        $runnerUpdate = sprintf(
            'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
            . '\App\Helpers\Session::set("user_id", 911); \App\Helpers\Session::set("user", ["id" => 911, "user_id" => 911, "role" => "staff_tu", "academic_unit_id" => 1, "academic_unit_type" => "jurusan", "service_category" => "Admin Jurusan"]); '
            . '$_SERVER["REQUEST_METHOD"] = "POST"; '
            . '$_POST = ["name" => %s, "description" => "Desc Updated", "review_scope" => "jurusan", "academic_unit_id" => 1, '
            . '"editable_rules" => "Data diri baru", "restricted_rules" => "Kop surat\nLogo PNJ", '
            . '"format_rules" => "PDF max 2 MB", "template_markers" => "{{nomor_surat}},{{ttd_1}},{{qr_verifikasi}}", "workflow_steps" => ["Admin Jurusan", "Kajur"]]; '
            . '(new \App\Controllers\Staff\DocumentTypeController())->update(new \Core\Request(), new \Core\Response(), %s);',
            var_export(BASE_PATH, true),
            var_export($uniqueName . ' Updated', true),
            var_export((string) $createdId, true)
        );

        $this->runPhpSnippet($runnerUpdate);

        $updated = $this->docTypeModel->getTypeWithRoute($createdId);
        $this->assertTrue($updated !== null, 'Jenis dokumen hasil update harus dapat dibaca.');
        $this->assertTrue($updated['editable_rules'] === ['Data diri baru'], 'update() harus memperbarui editable_rules.');
        $this->assertTrue($updated['restricted_rules'] === ['Kop surat', 'Logo PNJ'], 'update() harus memperbarui restricted_rules.');
        $this->assertTrue($updated['format_rules'] === ['PDF max 2 MB'], 'update() harus memperbarui format_rules.');
        $this->assertTrue($updated['system_placeholders'] === ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'], 'update() harus memperbarui system_placeholders.');
    }

    public function testMahasiswaSubmissionPageDisplaysRulesSavedByStaffTu(): void {
        $uniqueName = 'Uji Tampil Mahasiswa ' . uniqid();
        $createdId = $this->storeTypeViaController($uniqueName, [
            'description' => 'Untuk mahasiswa',
            'editable_rules' => "Isi biodata lengkap mahasiswa\nTanggal pengajuan",
            'restricted_rules' => 'Kop surat PNJ tidak boleh diubah',
            'format_rules' => 'PDF ukuran maksimal 3 MB',
            'template_markers' => '{{nomor_surat}},{{ttd_1}}',
        ]);
        $this->assertTrue($createdId > 0, 'Jenis dokumen untuk uji tampilan mahasiswa harus tersimpan.');

        $prevGet = $_GET;
        $prevUser = Session::get('user');
        try {
            Session::set('user', [
                'id' => 11,
                'user_id' => 11,
                'name' => 'Mahasiswa Uji',
                'role' => 'mahasiswa',
                'academic_unit_id' => 2,
                'nim_nip' => '2307411001',
            ]);
            $_GET = ['type' => (string) $createdId];

            ob_start();
            (new SubmissionController())->create(new Request(), new Response());
            $html = ob_get_clean() ?: '';

            $this->assertTrue(str_contains($html, $uniqueName), 'Halaman pengajuan mahasiswa harus memuat jenis dokumen yang dibuat Staff TU.');
            $this->assertTrue(str_contains($html, '{{ttd_1}}'), 'Halaman pengajuan mahasiswa harus memuat penanda sistem {{ttd_1}} dari Staff TU.');

            // Kartu aturan pengeditan kini ditampilkan pada detail template mahasiswa (resolveEditingRules)
            $savedType = $this->docTypeModel->getTypeWithRoute($createdId);
            $this->assertTrue($savedType !== null, 'Jenis dokumen yang baru dibuat harus dapat dibaca kembali.');
            $resolvedRules = \App\Models\DocumentType::resolveEditingRules($savedType, $savedType['approval_routes'] ?? []);
            $this->assertTrue(in_array('Isi biodata lengkap mahasiswa', $resolvedRules['editable_rules'] ?? [], true), 'resolveEditingRules harus memuat editable_rules dari Staff TU.');
            $this->assertTrue(in_array('Kop surat PNJ tidak boleh diubah', $resolvedRules['restricted_rules'] ?? [], true), 'resolveEditingRules harus memuat restricted_rules dari Staff TU.');
            $this->assertTrue(in_array('PDF ukuran maksimal 3 MB', $resolvedRules['format_rules'] ?? [], true), 'resolveEditingRules harus memuat format_rules dari Staff TU.');
            $placeholderTokens = array_column($resolvedRules['placeholder_items'] ?? [], 'token');
            $this->assertTrue(in_array('{{ttd_1}}', $placeholderTokens, true), 'resolveEditingRules harus memuat penanda sistem {{ttd_1}} dari Staff TU.');
        } finally {
            $_GET = $prevGet;
            if ($prevUser === null) {
                Session::remove('user');
            } else {
                Session::set('user', $prevUser);
            }
        }
    }

    private function storeTypeViaController(string $name, array $overrides = []): int {
        $post = array_merge([
            'name' => $name,
            'description' => 'Desc',
            'review_scope' => 'jurusan',
            'academic_unit_id' => 1,
            'workflow_steps' => ['Admin Jurusan', 'Kajur'],
        ], $overrides);

        $runnerStore = sprintf(
            'define("BASE_PATH", %s); require BASE_PATH . "/app/Helpers/functions.php"; '
            . '\App\Helpers\Session::set("user_id", 911); \App\Helpers\Session::set("user", ["id" => 911, "user_id" => 911, "role" => "staff_tu", "academic_unit_id" => 1, "academic_unit_type" => "jurusan", "service_category" => "Admin Jurusan"]); '
            . '$_SERVER["REQUEST_METHOD"] = "POST"; $_POST = %s; '
            . '(new \App\Controllers\Staff\DocumentTypeController())->store(new \Core\Request(), new \Core\Response());',
            var_export(BASE_PATH, true),
            var_export($post, true)
        );
        $this->runPhpSnippet($runnerStore);

        $stmt = $this->db->prepare('SELECT id FROM document_types WHERE name = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$name]);
        $createdId = (int) $stmt->fetchColumn();
        if ($createdId > 0) {
            $this->cleanupTypeIds[] = $createdId;
        }
        return $createdId;
    }

    private function runPhpSnippet(string $code): void {
        $tmpFile = tempnam(sys_get_temp_dir(), 'signet_test_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk pengujian controller.');
        }
        $autoload = <<<'PHP'
spl_autoload_register(function (string $class) {
    $prefixes = [
        'App\\'  => BASE_PATH . '/app/',
        'Core\\' => BASE_PATH . '/core/',
    ];
    foreach ($prefixes as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $file = $baseDir . str_replace('\\', '/', substr($class, $len)) . '.php';
        if (file_exists($file)) { require_once $file; return; }
    }
});
PHP;
        file_put_contents($tmpFile, "<?php\n" . $autoload . "\n" . $code);
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($tmpFile);
        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);
        @unlink($tmpFile);
    }
}
