<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\TemplateController as StaffTemplateController;
use App\Helpers\FileUpload;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use PharData;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;
use ZipArchive;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian Tiket 06:
 * Perbaikan Route Builder, CRUD Jenis Dokumen, & Katalog Template Surat.
 */
class StaffDocumentTypeAndTemplateCatalogFixTest {
    private PDO $db;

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
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testDocumentTypeCreateAndEditHaveSingleUnifiedRouteBuilderScriptsWithoutDuplicateOverrides',
            'testDocumentTypeLangsungDosenCrudAndToggleStatusPersistInDatabase',
            'testDocumentTypeUpdatePreservesTandaTanganMandiriCategoryAndNoApprovalRoutes',
            'testDocumentTypeUpdatePersistsUploadedDocxToTemplateAndVersionAndRejectsInvalidFile',
            'testDocumentTypeHasTransactionsAndDestroyBlockWhenReferencedByPermintaanDosenWithout500',
            'testDocumentTypeIndexAndEditViewsRenderToggleStatusAction',
            'testStaffTemplateDownloadSendsAccurateMimeExtensionAndSanitizedDisposition',
            'testTemplateCategoryBadgeFixesTaSubstringBugPersistsCategoryAndScopesDocTypeMatching',
            'testTemplateUploadVersionIsAtomicUpdatesUploaderStoresPlaceholdersAndHonorsNotifyStaff',
            'testProdiLocalTemplateNotifyStaffDoesNotLeakToSiblingProdis',
            'testStaffCssDefinesAllCatalogAndModalClassesLoadedByStaffLayout',
            'testTemplateCatalogAndVersionsModalsRemoveDummyDataWrongLabelVersionMismatchAndMarkerContradiction',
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

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function renderDocumentTypeCreateView(): string {
        $units = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'type' => 'jurusan'],
            ['id' => 2, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $defaultUnitId = 1;
        $defaultUnitType = 'jurusan';
        $structuralRoles = ['Kaprodi', 'Kajur', 'Sekretaris Jurusan'];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/create.php';
        return ob_get_clean() ?: '';
    }

    private function renderDocumentTypeEditView(array $typeOverrides = []): string {
        $type = array_merge([
            'id'                  => 5,
            'name'                => 'Surat Bebas Perpustakaan / Mandiri',
            'category'            => 'tanda_tangan_mandiri',
            'category_badge'      => 'Akademik',
            'description'         => 'Surat pernyataan mandiri.',
            'review_scope'        => 'none',
            'academic_unit_id'    => 1,
            'academic_unit_name'  => 'Jurusan Teknik Informatika dan Komputer',
            'is_active'           => 1,
            'approval_routes'     => [],
            'system_placeholders' => ['{{ttd}}', '{{qr_verifikasi}}'],
        ], $typeOverrides);
        $units = [
            ['id' => 1, 'name' => 'Jurusan Teknik Informatika dan Komputer', 'code' => 'JTIK', 'type' => 'jurusan'],
            ['id' => 2, 'name' => 'D4 Teknik Informatika', 'code' => 'TI', 'type' => 'prodi'],
        ];
        $structuralRoles = ['Kaprodi', 'Kajur', 'Sekretaris Jurusan'];

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/edit.php';
        return ob_get_clean() ?: '';
    }

    private function renderDocumentTypeIndexView(array $types): string {
        $category = 'Semua';
        $search = '';
        $status = 'all';
        $totalCount = count($types);
        $activeCount = count(array_filter($types, static fn(array $t): bool => (int) ($t['is_active'] ?? 1) === 1));
        $inactiveCount = $totalCount - $activeCount;
        $filteredCount = $totalCount;
        $currentPage = 1;
        $totalPages = 1;
        $perPage = 10;

        ob_start();
        include BASE_PATH . '/app/Views/staff/document-types/index.php';
        return ob_get_clean() ?: '';
    }

    private function createMinimalDocx(string $path, string $bodyText = 'Nomor {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}'): void {
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>',
            '_rels/.rels'         => '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>',
            'word/document.xml'   => '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>' . htmlspecialchars($bodyText, ENT_XML1) . '</w:t></w:r></w:p></w:body></w:document>',
        ];

        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Gagal membuat berkas DOCX uji di {$path}");
            }
            foreach ($files as $entry => $content) {
                $zip->addFromString($entry, $content);
            }
            $zip->close();
            return;
        }

        $zipBase = $path . '.zip';
        @unlink($zipBase);
        @unlink($path);
        $phar = new PharData($zipBase);
        foreach ($files as $entry => $content) {
            $phar->addFromString($entry, $content);
        }
        unset($phar);
        rename($zipBase, $path);
    }

    /**
     * Slice 1: create.php dan edit.php tidak boleh menimpa fungsi _route-builder.php,
     * tidak memaksa kehadiran Kajur, memperbarui step-1-role-input saat review_scope berubah,
     * menggunakan #route-valid-banner (bukan #edit-route-valid-banner), dan hanya memasang satu listener submit.
     */
    public function testDocumentTypeCreateAndEditHaveSingleUnifiedRouteBuilderScriptsWithoutDuplicateOverrides(): void {
        $views = [
            'create' => $this->renderDocumentTypeCreateView(),
            'edit'   => $this->renderDocumentTypeEditView(),
        ];

        foreach ($views as $label => $html) {
            foreach (['syncReviewScope', 'checkDuplicateRoles', 'checkTemplateMismatch', 'validateWorkflow', 'handleFlowChoiceChange'] as $fn) {
                $count = preg_match_all('/\bfunction\s+' . preg_quote($fn, '/') . '\s*\(/', $html);
                $this->assertTrue(
                    $count === 1,
                    "View document-types/{$label}.php harus mendefinisikan function {$fn}() tepat 1 kali, ditemukan {$count}."
                );
            }

            $submitListeners = preg_match_all("/addEventListener\s*\(\s*['\"]submit['\"]/", $html);
            $this->assertTrue(
                $submitListeners === 1,
                "View document-types/{$label}.php harus memasang tepat 1 submit listener agar tidak memicu alert() ganda, ditemukan {$submitListeners}."
            );

            $this->assertTrue(
                !str_contains($html, 'const hasMismatch = !hasKajur'),
                "View document-types/{$label}.php tidak boleh memaksa keberadaan Kajur pada checkTemplateMismatch()."
            );
            $this->assertTrue(
                !str_contains($html, 'edit-route-valid-banner'),
                "View document-types/{$label}.php tidak boleh merujuk #edit-route-valid-banner yang tidak ada; gunakan #route-valid-banner."
            );
            $this->assertTrue(
                str_contains($html, "getElementById('step-1-role-input')")
                    && str_contains($html, "getElementById('step-1-examiner-label')")
                    && str_contains($html, "getElementById('route-valid-banner')")
                    && str_contains($html, "getElementById('input-academic-unit')"),
                "View document-types/{$label}.php harus menyinkronkan step-1-role-input, step-1-examiner-label, route-valid-banner, dan input-academic-unit."
            );
            $this->assertTrue(
                !str_contains($html, 'function addDefaultSignerStep(')
                    && !str_contains($html, 'function addNewStepPrompt(')
                    && !str_contains($html, 'function addNewStepInEdit('),
                "View document-types/{$label}.php tidak boleh menyimpan fungsi legacy duplikat penambah langkah."
            );
        }
    }

    /**
     * Slice 1b / 2e: Verifikasi CRUD PostgreSQL untuk Jenis Dokumen beralur langsung_dosen
     * serta DocumentTypeController::toggleStatus() (Aktif <-> Nonaktif).
     */
    public function testDocumentTypeLangsungDosenCrudAndToggleStatusPersistInDatabase(): void {
        $docName = 'Surat Langsung Dosen Uji ' . uniqid();
        $docNameExport = var_export($docName, true);
        $staffSession = <<<'PHP'
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id'                 => 911,
    'user_id'            => 911,
    'role'               => 'staff_tu',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
PHP;

        $createdId = 0;
        try {
            // 1. Store jenis dokumen beralur langsung_dosen (tanpa workflow_steps pejabat & tanpa Kajur)
            $resStore = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$docNameExport},
    'description'      => 'Pengajuan langsung ke dosen pembimbing',
    'review_scope'     => 'dosen',
    'academic_unit_id' => '1',
    'workflow_steps'   => [],
    'workflow_actions' => [],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t06_dt_ld_store_');

            $outStore = json_decode(trim($resStore['stdout']), true) ?: [];
            $this->assertTrue(!empty($outStore['success']), 'DocumentTypeController::store() untuk langsung_dosen harus berhasil. Output: ' . $resStore['stdout']);

            $stmtFind = $this->db->prepare('SELECT id FROM document_types WHERE name = :name ORDER BY id DESC LIMIT 1');
            $stmtFind->execute(['name' => $docName]);
            $createdId = (int) ($stmtFind->fetchColumn() ?: 0);
            $this->assertTrue($createdId > 0, 'Jenis dokumen langsung_dosen harus tersimpan di PostgreSQL.');

            $model = new DocumentType();
            $loaded = $model->getTypeWithRoute($createdId);
            $this->assertTrue(
                ($loaded['category'] ?? '') === DocumentType::CATEGORY_LANGSUNG_DOSEN
                    && ($loaded['review_scope'] ?? '') === DocumentType::REVIEW_SCOPE_DOSEN
                    && (int) ($loaded['requires_letter_number'] ?? 1) === 0
                    && ($loaded['approval_routes'] ?? []) === []
                    && (int) ($loaded['is_active'] ?? 0) === 1,
                'Record langsung_dosen harus memiliki category=langsung_dosen, review_scope=dosen, requires_letter_number=0, tanpa approval_routes, dan is_active=1.'
            );

            // 2. Toggle status 1 -> 0 lalu 0 -> 1 via DocumentTypeController::toggleStatus()
            $resToggleOff = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->toggleStatus(new \\Core\\Request(), new \\Core\\Response(), '{$createdId}');
PHP, '.tmp_t06_dt_toggle_off_');
            $this->assertTrue(!empty(json_decode(trim($resToggleOff['stdout']), true)['success']), 'toggleStatus() 1->0 harus berhasil.');
            $afterOff = (int) $this->db->query("SELECT is_active FROM document_types WHERE id = {$createdId}")->fetchColumn();
            $this->assertTrue($afterOff === 0, 'is_active harus menjadi 0 setelah toggleStatus pertama.');

            $resToggleOn = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->toggleStatus(new \\Core\\Request(), new \\Core\\Response(), '{$createdId}');
PHP, '.tmp_t06_dt_toggle_on_');
            $this->assertTrue(!empty(json_decode(trim($resToggleOn['stdout']), true)['success']), 'toggleStatus() 0->1 harus berhasil.');
            $afterOn = (int) $this->db->query("SELECT is_active FROM document_types WHERE id = {$createdId}")->fetchColumn();
            $this->assertTrue($afterOn === 1, 'is_active harus kembali menjadi 1 setelah toggleStatus kedua.');
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare('DELETE FROM audit_logs WHERE description LIKE :d')->execute(['d' => '%' . $docName . '%']);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            if ($createdId > 0) {
                $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = :id')->execute(['id' => $createdId]);
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $createdId]);
            }
        }
    }

    /**
     * Slice 2a: DocumentType::updateType() wajib mempertahankan kategori tanda_tangan_mandiri
     * (tidak menimpanya menjadi pejabat, tidak menaikkan requires_letter_number, dan tidak menyisipkan approval_routes).
     */
    public function testDocumentTypeUpdatePreservesTandaTanganMandiriCategoryAndNoApprovalRoutes(): void {
        $code = 'TST-TTM-' . substr(uniqid('', true), -6);
        $stmt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES ('Surat Mandiri Uji', :code, 'tanda_tangan_mandiri', 'none', 1, 0, 'Deskripsi awal', 1)
            RETURNING id
        ");
        $stmt->execute(['code' => $code]);
        $typeId = (int) $stmt->fetchColumn();

        try {
            $model = new DocumentType();
            $updated = $model->updateType($typeId, [
                'name'             => 'Surat Mandiri Uji Diperbarui',
                'description'      => 'Deskripsi baru',
                'review_scope'     => 'none',
                'academic_unit_id' => 1,
                'workflow_steps'   => ['Tanpa Pemeriksaan TU'],
                'workflow_actions' => ['verify'],
            ], $model->getManagedUnitIds(1));

            $this->assertTrue($updated, 'updateType() pada jenis tanda_tangan_mandiri harus mengembalikan true.');

            $loaded = $model->getTypeWithRoute($typeId);
            $this->assertTrue($loaded !== null, 'Jenis dokumen mandiri harus tetap ditemukan setelah update.');
            $this->assertTrue(
                ($loaded['category'] ?? '') === DocumentType::CATEGORY_TANDA_TANGAN_MANDIRI,
                'updateType() tidak boleh menimpa kategori tanda_tangan_mandiri menjadi ' . var_export($loaded['category'] ?? null, true)
            );
            $this->assertTrue(
                (int) ($loaded['requires_letter_number'] ?? 1) === 0,
                'Jenis dokumen tanda_tangan_mandiri harus mempertahankan requires_letter_number = 0.'
            );
            $this->assertTrue(
                ($loaded['approval_routes'] ?? []) === [],
                'Jenis dokumen tanda_tangan_mandiri tidak boleh disisipi approval_routes pejabat saat diupdate.'
            );
        } finally {
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = :id')->execute(['id' => $typeId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $typeId]);
        }
    }

    /**
     * Slice 2b: DocumentTypeController::update() memproses berkas .docx baru ke document_templates &
     * document_template_versions dengan validasi aman dan menolak berkas berbahaya (.php).
     */
    public function testDocumentTypeUpdatePersistsUploadedDocxToTemplateAndVersionAndRejectsInvalidFile(): void {
        $model = new DocumentType();
        $typeId = $model->createType([
            'name'             => 'Surat Uji Edit Template ' . uniqid(),
            'description'      => 'Deskripsi awal',
            'review_scope'     => 'jurusan',
            'academic_unit_id' => 1,
            'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
            'workflow_actions' => ['verify', 'sign'],
        ]);

        $tmpDir = sys_get_temp_dir() . '/signet_t06_dt_' . uniqid();
        mkdir($tmpDir, 0755, true);
        $docxV1 = $tmpDir . '/template_v1.docx';
        $docxV2 = $tmpDir . '/template_v2.docx';
        $phpFile = $tmpDir . '/evil.php';
        $this->createMinimalDocx($docxV1, 'Nomor {{nomor_surat}} {{ttd_1}}');
        $this->createMinimalDocx($docxV2, 'Nomor {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        file_put_contents($phpFile, '<?php echo "pwn"; ?>');

        $storedPaths = [];

        $staffSession = <<<'PHP'
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id'                 => 911,
    'user_id'            => 911,
    'role'               => 'staff_tu',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
PHP;

        try {
            // 1. Unggah .php pada update() harus ditolak
            $phpExport = var_export($phpFile, true);
            $phpSize = (int) filesize($phpFile);
            $resPhp = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'Surat Uji Edit Ditolak',
    'description'      => 'Deskripsi',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
    'workflow_actions' => ['verify', 'sign'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'evil.php',
        'type'     => 'application/x-php',
        'tmp_name' => {$phpExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$phpSize},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->update(new \\Core\\Request(), new \\Core\\Response(), '{$typeId}');
PHP, '.tmp_t06_dt_upd_php_');

            $dangerMsg = (string) (json_decode(trim($resPhp['stdout']), true)['danger'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($dangerMsg), 'tidak diizinkan') || str_contains(strtolower($dangerMsg), 'docx'),
                'DocumentTypeController::update() harus menolak unggahan .php. Flash: ' . $dangerMsg
            );

            // 2. Unggah .docx pertama pada update() -> membuat document_templates & v1.0 aktif
            $v1Export = var_export($docxV1, true);
            $v1Size = (int) filesize($docxV1);
            $resV1 = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'Surat Uji Edit V1',
    'description'      => 'Deskripsi V1',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
    'workflow_actions' => ['verify', 'sign'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'template_v1.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$v1Export},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$v1Size},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->update(new \\Core\\Request(), new \\Core\\Response(), '{$typeId}');
PHP, '.tmp_t06_dt_upd_v1_');

            $outV1 = json_decode(trim($resV1['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($outV1['success']),
                'DocumentTypeController::update() dengan .docx valid pertama harus berhasil. Output: ' . $resV1['stdout']
            );

            $stmtTpl = $this->db->prepare('SELECT * FROM document_templates WHERE document_type_id = :dt_id ORDER BY id DESC LIMIT 1');
            $stmtTpl->execute(['dt_id' => $typeId]);
            $tplAfterV1 = $stmtTpl->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(is_array($tplAfterV1) && !empty($tplAfterV1['id']), 'update() harus membuat record document_templates saat belum ada.');
            $tplId = (int) $tplAfterV1['id'];
            $storedPaths[] = (string) $tplAfterV1['file_path'];

            // 3. Unggah .docx kedua pada update() -> menambah versi v2.0 aktif pada template yang sama (hanya 1 is_active = 1)
            $v2Export = var_export($docxV2, true);
            $v2Size = (int) filesize($docxV2);
            $resV2 = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'Surat Uji Edit V2',
    'description'      => 'Deskripsi V2',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
    'workflow_actions' => ['verify', 'sign'],
];
\$_FILES = [
    'template_file' => [
        'name'     => 'template_v2.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$v2Export},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$v2Size},
    ],
];
{$staffSession}
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->update(new \\Core\\Request(), new \\Core\\Response(), '{$typeId}');
PHP, '.tmp_t06_dt_upd_v2_');

            $outV2 = json_decode(trim($resV2['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($outV2['success']),
                'DocumentTypeController::update() dengan .docx valid kedua harus berhasil. Output: ' . $resV2['stdout']
            );

            $stmtVers = $this->db->prepare('SELECT * FROM document_template_versions WHERE template_id = :tid ORDER BY version_number ASC');
            $stmtVers->execute(['tid' => $tplId]);
            $versions = $stmtVers->fetchAll(PDO::FETCH_ASSOC);
            foreach ($versions as $v) {
                $storedPaths[] = (string) ($v['file_path'] ?? '');
            }
            $this->assertTrue(count($versions) === 2, 'Harus tercatat 2 versi template setelah 2x unggah pada edit, ditemukan ' . count($versions));
            $activeVers = array_values(array_filter($versions, static fn(array $v): bool => (int) $v['is_active'] === 1));
            $this->assertTrue(count($activeVers) === 1, 'Harus ada tepat 1 versi aktif setelah edit template.');
            $this->assertTrue(
                (int) $activeVers[0]['version_number'] === 2 && ($activeVers[0]['file_name'] ?? '') === 'template_v2.docx',
                'Versi aktif harus versi 2 (template_v2.docx).'
            );
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description LIKE 'Memperbarui jenis dokumen%' AND (description LIKE '%Surat Uji Edit V1%' OR description LIKE '%Surat Uji Edit V2%')")->execute();
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            foreach (array_unique($storedPaths) as $rel) {
                FileUpload::deleteStoredFile($rel);
            }
            $this->db->prepare('DELETE FROM document_templates WHERE document_type_id = :id')->execute(['id' => $typeId]);
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = :id')->execute(['id' => $typeId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $typeId]);
            @unlink($docxV1);
            @unlink($docxV2);
            @unlink($phpFile);
            @rmdir($tmpDir);
        }
    }

    /**
     * Slice 2c: DocumentType::hasTransactions() dan DocumentTypeController::destroy() memeriksa
     * keterkaitan permintaan_dosen dan menangani error DB secara ramah tanpa HTTP 500.
     */
    public function testDocumentTypeHasTransactionsAndDestroyBlockWhenReferencedByPermintaanDosenWithout500(): void {
        $model = new DocumentType();
        $typeId = $model->createType([
            'name'             => 'Jenis Uji FK Permintaan Dosen ' . uniqid(),
            'description'      => 'Uji blokir hapus',
            'review_scope'     => 'jurusan',
            'academic_unit_id' => 1,
            'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
            'workflow_actions' => ['verify', 'sign'],
        ]);

        $reqCode = 'PMT-TST-' . substr(uniqid('', true), -6);
        $stmtReq = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, requester_id, purpose, status, created_at, updated_at
            ) VALUES (:code, 'Permintaan Uji FK', :dt_id, 7, 'Keperluan uji', 'baru', NOW(), NOW())
            RETURNING id
        ");
        $stmtReq->execute(['code' => $reqCode, 'dt_id' => $typeId]);
        $reqId = (int) $stmtReq->fetchColumn();

        try {
            $this->assertTrue(
                $model->hasTransactions($typeId) === true,
                'DocumentType::hasTransactions() harus mengembalikan true jika jenis dokumen dipakai di permintaan_dosen.'
            );

            $resDestroy = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\App\Helpers\Session::set('user_id', 911);
\App\Helpers\Session::set('user', [
    'id'                 => 911,
    'user_id'            => 911,
    'role'               => 'staff_tu',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger'), 'success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\DocumentTypeController();
\$c->destroy(new \\Core\\Request(), new \\Core\\Response(), '{$typeId}');
PHP, '.tmp_t06_dt_destroy_');

            $this->assertTrue(
                $resDestroy['code'] === 0,
                'DocumentTypeController::destroy() tidak boleh crash / HTTP 500 saat jenis dipakai permintaan_dosen. Stderr: ' . $resDestroy['stderr']
            );
            $out = json_decode(trim($resDestroy['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($out['danger']) && empty($out['success']),
                'destroy() harus memasang flash danger saat jenis dokumen masih dipakai permintaan_dosen. Output: ' . $resDestroy['stdout']
            );
            $this->assertTrue(
                $model->getTypeWithRoute($typeId) !== null,
                'Record document_types yang terpakai permintaan_dosen harus tetap utuh.'
            );
        } finally {
            $this->db->prepare('DELETE FROM permintaan_dosen WHERE id = :id')->execute(['id' => $reqId]);
            $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = :id')->execute(['id' => $typeId]);
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $typeId]);
        }
    }

    /**
     * Slice 2d: Daftar (index.php) dan edit (edit.php) Jenis Dokumen menyediakan tombol Toggle Status
     * yang mengarah ke POST /staff/document-types/{id}/toggle-status dengan CSRF token.
     */
    public function testDocumentTypeIndexAndEditViewsRenderToggleStatusAction(): void {
        $indexHtml = $this->renderDocumentTypeIndexView([
            [
                'id'               => 12,
                'name'             => 'Surat Aktif Uji',
                'category_badge'   => 'Akademik',
                'examiner'         => 'Admin Jurusan',
                'flow_type'        => 'steps',
                'flow_steps'       => [['label' => 'Periksa', 'type' => 'periksa'], ['label' => 'Kajur', 'type' => 'ttd']],
                'flow_subtext'     => '1 tanda tangan',
                'template_version' => 'v1.0',
                'template_date'    => '12 Okt 2026',
                'is_active'        => 1,
            ],
            [
                'id'               => 13,
                'name'             => 'Surat Nonaktif Uji',
                'category_badge'   => 'Kegiatan',
                'examiner'         => 'Admin Prodi',
                'flow_type'        => 'direct_lecturer',
                'flow_steps'       => [],
                'flow_subtext'     => '',
                'template_version' => 'v1.0',
                'template_date'    => '12 Okt 2026',
                'is_active'        => 0,
            ],
        ]);

        $this->assertTrue(
            str_contains($indexHtml, '/staff/document-types/12/toggle-status')
                && str_contains($indexHtml, 'Nonaktifkan'),
            'document-types/index.php harus menyediakan form tombol Nonaktifkan menuju /staff/document-types/12/toggle-status.'
        );
        $this->assertTrue(
            str_contains($indexHtml, '/staff/document-types/13/toggle-status')
                && str_contains($indexHtml, 'Aktifkan'),
            'document-types/index.php harus menyediakan form tombol Aktifkan menuju /staff/document-types/13/toggle-status.'
        );

        $editHtml = $this->renderDocumentTypeEditView(['id' => 12, 'is_active' => 1]);
        $this->assertTrue(
            str_contains($editHtml, '/staff/document-types/12/toggle-status')
                && str_contains($editHtml, 'Nonaktifkan'),
            'document-types/edit.php harus menyediakan aksi Toggle Status menuju /staff/document-types/12/toggle-status.'
        );
    }

    /**
     * Slice 3a: Unduhan template Staff TU (download & downloadVersion) wajib mengirim Content-Type
     * dan ekstensi sesuai berkas aktual (.pdf vs .docx) serta membersihkan Content-Disposition.
     */
    public function testStaffTemplateDownloadSendsAccurateMimeExtensionAndSanitizedDisposition(): void {
        $_SESSION['user'] = [
            'id'                 => 911,
            'user_id'            => 911,
            'role'               => 'staff_tu',
            'academic_unit_id'   => 1,
            'academic_unit_type' => 'jurusan',
            'service_category'   => 'Admin Jurusan',
        ];
        $_SESSION['user_id'] = 911;

        $controller = new class extends StaffTemplateController {
            public array $capturedHeaders = [];
            public string $capturedFilePath = '';

            protected function emitFileResponse(string $filePath, array $headers): void {
                $this->capturedFilePath = $filePath;
                $this->capturedHeaders = $headers;
            }
        };

        // 1a. Seeded template (ID 1) unduhan default (DOCX utama, ADR-0023)
        $_GET = [];
        $controller->capturedHeaders = [];
        $controller->download(new Request(), new Response(), '1');
        $headersDocx = implode("\n", $controller->capturedHeaders);
        $this->assertTrue(
            str_contains($headersDocx, 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            'download(1) default harus mengirim Content-Type DOCX. Header: ' . $headersDocx
        );
        $this->assertTrue(
            preg_match('/Content-Disposition:\s*attachment;\s*filename="[^"]+\.docx"/i', $headersDocx) === 1,
            'download(1) default harus mengirim ekstensi .docx pada Content-Disposition. Header: ' . $headersDocx
        );

        // 1b. Seeded template (ID 1) dengan ?format=pdf harus dikirim sebagai application/pdf dengan ekstensi .pdf
        $_GET = ['format' => 'pdf'];
        $controller->capturedHeaders = [];
        $controller->download(new Request(), new Response(), '1');
        $_GET = [];
        $headersPdf = implode("\n", $controller->capturedHeaders);
        $this->assertTrue(
            str_contains($headersPdf, 'Content-Type: application/pdf'),
            'download(1)?format=pdf harus mengirim Content-Type: application/pdf. Header: ' . $headersPdf
        );
        $this->assertTrue(
            preg_match('/Content-Disposition:\s*attachment;\s*filename="[^"]+\.pdf"/i', $headersPdf) === 1,
            'download(1)?format=pdf harus mengirim ekstensi .pdf pada Content-Disposition. Header: ' . $headersPdf
        );

        // 2. Versi PDF dengan file_name kosong & versi DOCX dengan karakter berbahaya pada file_name
        $tmpDocxRel = 'storage/templates/.tmp_t06_dl_' . uniqid() . '.docx';
        $tmpDocxAbs = BASE_PATH . '/' . $tmpDocxRel;
        $this->createMinimalDocx($tmpDocxAbs, '{{nomor_surat}}');

        $stmtTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active)
            VALUES (1, 1, 'Template Uji Unduh MIME', 'Uji', :fp, 1, 911, 1)
            RETURNING id
        ");
        $stmtTpl->execute(['fp' => $tmpDocxRel]);
        $tplId = (int) $stmtTpl->fetchColumn();

        $stmtVerPdf = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by)
            VALUES (:tid, 'v1.0', 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', NULL, 4, 'PDF tanpa file_name', 0, 911)
            RETURNING id
        ");
        $stmtVerPdf->execute(['tid' => $tplId]);
        $verPdfId = (int) $stmtVerPdf->fetchColumn();

        $stmtVerDocx = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by)
            VALUES (:tid, 'v2.0', 2, :fp, :fname, 4, 'DOCX header injection test', 1, 911)
            RETURNING id
        ");
        $stmtVerDocx->execute([
            'tid'   => $tplId,
            'fp'    => $tmpDocxRel,
            'fname' => "surat\"jahat\r\n;inject.docx",
        ]);
        $verDocxId = (int) $stmtVerDocx->fetchColumn();

        try {
            // Fallback nama berkas PDF tidak boleh menjadi .docx
            $controller->capturedHeaders = [];
            $controller->downloadVersion(new Request(), new Response(), (string) $tplId, (string) $verPdfId);
            $headersVerPdf = implode("\n", $controller->capturedHeaders);
            $this->assertTrue(
                str_contains($headersVerPdf, 'Content-Type: application/pdf'),
                'downloadVersion() untuk berkas PDF harus mengirim Content-Type: application/pdf. Header: ' . $headersVerPdf
            );
            $this->assertTrue(
                preg_match('/Content-Disposition:\s*attachment;\s*filename="[^"]+\.pdf"/i', $headersVerPdf) === 1,
                'Fallback filename downloadVersion() untuk PDF harus berekstensi .pdf. Header: ' . $headersVerPdf
            );

            // DOCX MIME + sanitasi Content-Disposition
            $controller->capturedHeaders = [];
            $controller->downloadVersion(new Request(), new Response(), (string) $tplId, (string) $verDocxId);
            $headersVerDocx = implode("\n", $controller->capturedHeaders);
            $this->assertTrue(
                str_contains($headersVerDocx, 'Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
                'downloadVersion() untuk berkas DOCX harus mengirim Content-Type DOCX. Header: ' . $headersVerDocx
            );
            $this->assertTrue(
                preg_match('/^Content-Disposition:\s*attachment;\s*filename="[^"\r\n;]+\.docx"$/mi', $headersVerDocx) === 1,
                'Content-Disposition harus disanitasi dari karakter kutip, CR/LF, dan titik koma. Header: ' . $headersVerDocx
            );
        } finally {
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
            @unlink($tmpDocxAbs);
            $_SESSION = [];
        }
    }

    /**
     * Slice 3b: Perbaikan bug substring 'ta' pada resolveCategoryBadge(), persistensi input kategori saat unggah,
     * serta isolasi pencocokan document_type_id terhadap unit/jurusan Staff TU yang login.
     */
    public function testTemplateCategoryBadgeFixesTaSubstringBugPersistsCategoryAndScopesDocTypeMatching(): void {
        // 1. Bug substring 'ta' tidak boleh mengklasifikasikan pengantar / permintaan menjadi Akademik (baik tanpa maupun dengan typeCategory pejabat)
        $this->assertTrue(
            DocumentTemplate::resolveCategoryBadge('Surat Pengantar Umum', DocumentType::CATEGORY_PEJABAT) !== DocumentTemplate::BADGE_AKADEMIK,
            'resolveCategoryBadge("Surat Pengantar Umum", "pejabat") tidak boleh salah menjadi Akademik akibat substring "ta" atau fallback pejabat.'
        );
        $this->assertTrue(
            DocumentTemplate::resolveCategoryBadge('Surat Permintaan Peralatan', DocumentType::CATEGORY_PEJABAT) !== DocumentTemplate::BADGE_AKADEMIK,
            'resolveCategoryBadge("Surat Permintaan Peralatan", "pejabat") tidak boleh salah menjadi Akademik akibat substring "ta" atau fallback pejabat.'
        );
        $this->assertTrue(
            DocumentTemplate::resolveCategoryBadge('Persetujuan TA') === DocumentTemplate::BADGE_AKADEMIK,
            'resolveCategoryBadge("Persetujuan TA") sebagai kata utuh tetap harus menjadi Akademik.'
        );
        $this->assertTrue(
            DocumentTemplate::resolveCategoryBadge('Surat Pengantar Tamu', 'pejabat', 'Undangan') === DocumentTemplate::BADGE_UNDANGAN,
            'Kategori eksplisit yang disimpan harus diprioritaskan pada resolveCategoryBadge().'
        );

        // 2. Unggah template oleh Staff TU jurusan non-JTIK (JTM unit 101) dengan nama mengandung 'Pengantar' / 'Permintaan'
        //    harus menyimpan kategori terpilih dan hanya mencocokkan document_type_id di lingkup JTM (bukan JTIK ID 1/2).
        $jtmUnit = $this->db->query("SELECT id FROM academic_units WHERE type = 'jurusan' AND id <> 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertTrue($jtmUnit !== false, 'Harus ada unit jurusan selain JTIK di database.');
        $jtmUnitId = (int) $jtmUnit;

        $jtmStaffUserId = (int) ($this->db->query("SELECT user_id FROM staff WHERE academic_unit_id = {$jtmUnitId} LIMIT 1")->fetchColumn() ?: 0);
        $this->assertTrue($jtmStaffUserId > 0, "Harus ada akun Staff TU untuk unit jurusan {$jtmUnitId}.");

        $jtmTypeCode = 'TST-JTM-TPL-' . substr(uniqid('', true), -5);
        $stmtDt = $this->db->prepare("
            INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active)
            VALUES ('Surat Pengantar Kunjungan JTM', :code, 'pejabat', 'jurusan', :uid, 1, 'Uji scoping upload template', 1)
            RETURNING id
        ");
        $stmtDt->execute(['code' => $jtmTypeCode, 'uid' => $jtmUnitId]);
        $jtmTypeId = (int) $stmtDt->fetchColumn();

        $tmpDir = sys_get_temp_dir() . '/signet_t06_cat_' . uniqid();
        mkdir($tmpDir, 0755, true);
        $docxPath = $tmpDir . '/pengantar_kunjungan.docx';
        $this->createMinimalDocx($docxPath, '{{nomor_surat}} {{qr_verifikasi}}');

        $tplName = 'Surat Permintaan Kunjungan Tamu ' . uniqid();
        $createdTplId = 0;
        $storedPath = '';

        try {
            $docxExport = var_export($docxPath, true);
            $docxSize = (int) filesize($docxPath);
            $tplNameExport = var_export($tplName, true);

            $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => {$tplNameExport},
    'document_type_id' => '{$jtmTypeId}',
    'category'         => 'Undangan',
    'notes'            => 'Template kunjungan tamu untuk JTM',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'pengantar_kunjungan.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$docxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$docxSize},
    ],
];
\App\Helpers\Session::set('user_id', {$jtmStaffUserId});
\App\Helpers\Session::set('user', [
    'id'                 => {$jtmStaffUserId},
    'user_id'            => {$jtmStaffUserId},
    'role'               => 'staff_tu',
    'academic_unit_id'   => {$jtmUnitId},
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t06_tpl_cat_');

            $out = json_decode(trim($res['stdout']), true) ?: [];
            $this->assertTrue(!empty($out['success']), 'TemplateController::upload() harus berhasil. Output: ' . $res['stdout']);

            $stmtFind = $this->db->prepare('SELECT * FROM document_templates WHERE name = :name ORDER BY id DESC LIMIT 1');
            $stmtFind->execute(['name' => $tplName]);
            $tplRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(is_array($tplRow) && !empty($tplRow['id']), 'Template baru harus tersimpan di document_templates.');
            $createdTplId = (int) $tplRow['id'];
            $storedPath = (string) ($tplRow['file_path'] ?? '');

            // Pastikan document_type_id yang ditautkan milik unit/jurusan JTM (atau global NULL), bukan JTIK (unit 1..6)
            $linkedTypeUnit = $this->db->query('SELECT academic_unit_id FROM document_types WHERE id = ' . (int) $tplRow['document_type_id'])->fetchColumn();
            $this->assertTrue(
                $linkedTypeUnit === null || (int) $linkedTypeUnit === $jtmUnitId
                    || (int) $this->db->query('SELECT COALESCE(parent_id, 0) FROM academic_units WHERE id = ' . (int) $linkedTypeUnit)->fetchColumn() === $jtmUnitId,
                'document_type_id yang ditautkan pada upload() tidak boleh berasal dari jurusan lain (JTIK). Linked dt_id=' . $tplRow['document_type_id'] . ', unit=' . var_export($linkedTypeUnit, true)
            );

            // Pastikan kategori yang ditampilkan & difilter adalah 'Undangan' (bukan Akademik)
            $tplModel = new DocumentTemplate();
            $listed = $tplModel->getStaffTemplates($tplName, 'Undangan', $jtmUnitId);
            $this->assertTrue(
                count($listed) === 1 && ($listed[0]['category_badge'] ?? '') === 'Undangan',
                'Template yang diunggah dengan kategori Undangan harus tampil dan dapat difilter pada kategori Undangan. Hasil: ' . json_encode($listed)
            );
        } finally {
            if ($createdTplId > 0) {
                $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $createdTplId]);
                $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $createdTplId]);
            }
            if ($storedPath !== '') {
                FileUpload::deleteStoredFile($storedPath);
            }
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $jtmTypeId]);
            @unlink($docxPath);
            @rmdir($tmpDir);
        }
    }

    /**
     * Slice 4: uploadVersion() atomik dalam satu transaksi (tepat 1 is_active=1),
     * menyimpan system_placeholders dari DOCX, menindaklanjuti notify_staff secara konsisten,
     * serta activateVersion() memperbarui document_templates.uploaded_by sesuai pengunggah versi aktif.
     */
    public function testTemplateUploadVersionIsAtomicUpdatesUploaderStoresPlaceholdersAndHonorsNotifyStaff(): void {
        $stmtTpl = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active)
            VALUES (1, 1, 'Template Uji Atomik Versi', 'Uji', 'storage/templates/template_bebas_pustaka_mandiri.pdf', 1, 911, 1)
            RETURNING id
        ");
        $stmtTpl->execute();
        $tplId = (int) $stmtTpl->fetchColumn();

        $stmtV1 = $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by)
            VALUES (:tid, 'v1.0', 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'v1.pdf', 4, 'Versi awal', 1, 911)
            RETURNING id
        ");
        $stmtV1->execute(['tid' => $tplId]);
        $v1Id = (int) $stmtV1->fetchColumn();

        $tmpDir = sys_get_temp_dir() . '/signet_t06_ver_' . uniqid();
        mkdir($tmpDir, 0755, true);
        $docxV2 = $tmpDir . '/versi2.docx';
        $this->createMinimalDocx($docxV2, 'Halo {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $storedPaths = [];
        $notifMarker = 'Template Uji Atomik Versi';

        // Gunakan staff JTIK lain (user_id 1001) sebagai pengunggah v2.0 agar beda dengan v1.0 (911)
        $uploaderV2 = (int) ($this->db->query("
            SELECT st.user_id FROM staff st
            JOIN users u ON u.id = st.user_id
            WHERE st.academic_unit_id = 1
              AND st.user_id <> 911
              AND u.is_active = 1
              AND COALESCE(st.service_category, '') NOT ILIKE '%Keuangan%'
            ORDER BY st.user_id ASC LIMIT 1
        ")->fetchColumn() ?: 1001);

        try {
            // Pastikan kode uploadVersion() menggunakan addAndActivateVersion() (satu transaksi atomik)
            $ctrlCode = file_get_contents(BASE_PATH . '/app/Controllers/Staff/TemplateController.php') ?: '';
            $this->assertTrue(
                str_contains($ctrlCode, 'addAndActivateVersion('),
                'TemplateController::uploadVersion() harus menggunakan DocumentTemplate::addAndActivateVersion() agar atomik dalam satu transaksi.'
            );

            $v2Export = var_export($docxV2, true);
            $v2Size = (int) filesize($docxV2);
            $resUp = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'change_notes' => 'Perbarui format kop dan penanda',
    'notify_staff' => '1',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'versi2.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$v2Export},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$v2Size},
    ],
];
\App\Helpers\Session::set('user_id', {$uploaderV2});
\App\Helpers\Session::set('user', [
    'id'                 => {$uploaderV2},
    'user_id'            => {$uploaderV2},
    'role'               => 'staff_tu',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
    'service_category'   => 'Admin Jurusan',
]);
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tplId}');
PHP, '.tmp_t06_tpl_ver_up_');

            $outUp = json_decode(trim($resUp['stdout']), true) ?: [];
            $this->assertTrue(!empty($outUp['success']), 'uploadVersion() harus berhasil. Output: ' . $resUp['stdout']);

            // 1. Tepat satu versi aktif (v2.0) dan system_placeholders tersimpan dari DOCX
            $vers = $this->db->query("SELECT * FROM document_template_versions WHERE template_id = {$tplId} ORDER BY version_number ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($vers as $v) {
                if ((int) $v['id'] !== $v1Id && !empty($v['file_path'])) {
                    $storedPaths[] = (string) $v['file_path'];
                }
            }
            $activeVers = array_values(array_filter($vers, static fn(array $v): bool => (int) $v['is_active'] === 1));
            $this->assertTrue(count($activeVers) === 1, 'Harus ada tepat 1 versi is_active = 1 setelah uploadVersion().');
            $this->assertTrue((int) $activeVers[0]['version_number'] === 2 && ($activeVers[0]['version_string'] ?? '') === 'v2.0', 'Versi aktif harus v2.0.');

            $savedPh = json_decode((string) ($activeVers[0]['system_placeholders'] ?? ''), true);
            $this->assertTrue(
                is_array($savedPh) && in_array('{{nomor_surat}}', $savedPh, true) && in_array('{{ttd_1}}', $savedPh, true),
                'uploadVersion() harus menyimpan system_placeholders aktual dari berkas DOCX. Didapat: ' . var_export($activeVers[0]['system_placeholders'] ?? null, true)
            );

            // 2. document_templates.uploaded_by diperbarui ke pengunggah v2.0
            $masterUploaderAfterV2 = (int) $this->db->query("SELECT uploaded_by FROM document_templates WHERE id = {$tplId}")->fetchColumn();
            $this->assertTrue(
                $masterUploaderAfterV2 === $uploaderV2,
                "document_templates.uploaded_by harus diperbarui ke {$uploaderV2} setelah uploadVersion(), didapat {$masterUploaderAfterV2}."
            );

            // 3. notify_staff = 1 mengirim notifikasi ke rekan Staff TU se-jurusan (mis. user 911), bukan ke pengunggah sendiri
            $stmtNotif = $this->db->prepare("SELECT user_id FROM notifications WHERE message LIKE :msg");
            $stmtNotif->execute(['msg' => '%' . $notifMarker . '%']);
            $notifiedUsers = array_map('intval', $stmtNotif->fetchAll(PDO::FETCH_COLUMN));
            $this->assertTrue(
                in_array(911, $notifiedUsers, true) && !in_array($uploaderV2, $notifiedUsers, true),
                'notify_staff=1 harus mengirim notifikasi ke rekan Staff TU se-jurusan (911) dan tidak ke pengunggah sendiri. Penerima: ' . json_encode($notifiedUsers)
            );

            // 4. activateVersion() kembali ke v1.0 harus memperbarui document_templates.uploaded_by kembali ke 911
            $tplModel = new DocumentTemplate();
            $this->assertTrue($tplModel->activateVersion($tplId, $v1Id), 'activateVersion() kembali ke v1.0 harus berhasil.');
            $masterUploaderAfterRollback = (int) $this->db->query("SELECT uploaded_by FROM document_templates WHERE id = {$tplId}")->fetchColumn();
            $this->assertTrue(
                $masterUploaderAfterRollback === 911,
                "activateVersion() ke v1.0 harus memperbarui document_templates.uploaded_by ke 911, didapat {$masterUploaderAfterRollback}."
            );
        } finally {
            $this->db->prepare('DELETE FROM notifications WHERE message LIKE :msg')->execute(['msg' => '%' . $notifMarker . '%']);
            $this->db->prepare('DELETE FROM document_template_versions WHERE template_id = :tid')->execute(['tid' => $tplId]);
            $this->db->prepare('DELETE FROM document_templates WHERE id = :tid')->execute(['tid' => $tplId]);
            foreach (array_unique($storedPaths) as $rel) {
                FileUpload::deleteStoredFile($rel);
            }
            @unlink($docxV2);
            @rmdir($tmpDir);
        }
    }

    /**
     * Review fix: notify_staff=1 pada template lokal Prodi (unit 2 TI) hanya mengirim notifikasi
     * ke rekan se-prodi TI dan Jurusan induk JTIK (unit 1), tidak bocor ke Prodi saudara (TMD/TMJ/dll).
     */
    public function testProdiLocalTemplateNotifyStaffDoesNotLeakToSiblingProdis(): void {
        $tplModel = new DocumentTemplate();
        $recipients = $tplModel->getStaffUserIdsInTemplateNotificationScope(2, 2);

        // Staff TU Jurusan induk JTIK (unit 1, mis. user 911) harus termasuk penerima
        $this->assertTrue(
            in_array(911, $recipients, true),
            'Notifikasi template lokal Prodi TI harus tetap dikirim ke Staff TU Jurusan induk JTIK (911). Penerima: ' . json_encode($recipients)
        );
        // Pelaku (user 2) tidak boleh menerima notifikasi sendiri
        $this->assertTrue(
            !in_array(2, $recipients, true),
            'Pengunggah sendiri (user 2) tidak boleh masuk daftar penerima notifikasi.'
        );

        // Pastikan tidak ada satu pun penerima yang berasal dari prodi saudara di bawah JTIK (unit <> 1 dan unit <> 2)
        if ($recipients !== []) {
            $in = implode(',', array_map('intval', $recipients));
            $leakedUnits = $this->db->query("
                SELECT DISTINCT academic_unit_id
                FROM staff
                WHERE user_id IN ({$in})
                  AND academic_unit_id NOT IN (1, 2)
            ")->fetchAll(PDO::FETCH_COLUMN);
            $this->assertTrue(
                $leakedUnits === [],
                'Notifikasi template lokal Prodi TI tidak boleh bocor ke Staff TU Prodi saudara. Unit bocor: ' . json_encode($leakedUnits)
            );
        }
    }

    /**
     * Slice 5a: Seluruh class CSS katalog & modal Template Surat didefinisikan di public/css/staff.css
     * yang dimuat oleh app/Views/layouts/staff.php.
     */
    public function testStaffCssDefinesAllCatalogAndModalClassesLoadedByStaffLayout(): void {
        $layout = file_get_contents(BASE_PATH . '/app/Views/layouts/staff.php') ?: '';
        $this->assertTrue(
            str_contains($layout, 'css/staff.css'),
            'Layout Staff TU (layouts/staff.php) harus memuat css/staff.css.'
        );

        $css = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        $requiredClasses = [
            '.staff-card-wrapper',
            '.staff-doc-icon-box',
            '.staff-template-meta',
            '.staff-template-title-row',
            '.staff-template-name',
            '.staff-template-sub-row',
            '.staff-template-filename',
            '.staff-version-pill',
            '.staff-penanda-badge',
            '.staff-updated-time',
            '.staff-updated-uploader',
            '.modal-signet-overlay',
            '.modal-signet-dialog',
            '.modal-signet-header',
            '.modal-signet-title',
            '.modal-signet-subtitle',
            '.modal-signet-close',
            '.modal-signet-footer',
        ];

        $missing = [];
        foreach ($requiredClasses as $cls) {
            if (!preg_match('/' . preg_quote($cls, '/') . '\s*[\{,:]/', $css)) {
                $missing[] = $cls;
            }
        }
        $this->assertTrue(
            $missing === [],
            'Class CSS katalog/modal berikut belum didefinisikan pada public/css/staff.css: ' . implode(', ', $missing)
        );
    }

    /**
     * Slice 5b: Modal Template Surat (index.php & versions.php) bersih dari data dummy
     * (v2.2.docx / 51 KB palsu, catatan pre-filled, label salah BERKAS TEMPLATE di input v1.0,
     * inkonsistensi v1.1 vs v2.0, dan kontradiksi penanda 4 tag vs '3 dari 3').
     */
    public function testTemplateCatalogAndVersionsModalsRemoveDummyDataWrongLabelVersionMismatchAndMarkerContradiction(): void {
        $templates = [[
            'id'                   => 7,
            'name'                 => 'Surat Rekomendasi Lomba JTIK',
            'file_name'            => 'template-rekomendasi-lomba-v1.0.docx',
            'version'              => 'v1.0',
            'version_number'       => 1,
            'next_version'         => 'v2.0',
            'category_badge'       => 'Kegiatan',
            'placeholders_count'   => 3,
            'updated_at_formatted' => '21 Nov 2026',
            'uploader_name'        => 'Agus Setiawan',
            'can_manage'           => true,
        ]];
        $category = 'Semua';
        $search = '';
        $unitName = 'Jurusan Teknik Informatika dan Komputer';
        $pagination = ['page' => 1, 'per_page' => 10, 'total' => 1, 'total_pages' => 1];

        ob_start();
        include BASE_PATH . '/app/Views/staff/templates/index.php';
        $indexHtml = ob_get_clean() ?: '';

        $template = [
            'id'                  => 7,
            'name'                => 'Surat Rekomendasi Lomba JTIK',
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}'],
        ];
        $templateId = 7;
        $canManageTemplate = true;
        $versions = [[
            'id'                   => 701,
            'template_id'          => 7,
            'version_string'       => 'v1.0',
            'version_number'       => 1,
            'file_name'            => 'template-rekomendasi-lomba-v1.0.docx',
            'file_size_kb'         => 32,
            'change_notes'         => 'Rilis awal',
            'is_active'            => 1,
            'uploader_name'        => 'Agus Setiawan',
            'created_at_formatted' => '21 Nov 2026',
        ]];

        ob_start();
        include BASE_PATH . '/app/Views/staff/templates/versions.php';
        $versionsHtml = ob_get_clean() ?: '';

        // 1. Tidak ada data dummy pada modal index.php maupun versions.php
        $forbiddenDummyFragments = [
            'template-surat-pengantar-magang-v2.2.docx',
            'template-surat-undangan-seminar-v1.0.docx',
            '44 KB · Word (.docx)',
            '>51 KB<',
            "Format tanggal surat diubah menjadi 'Depok, 5 November 2026'.",
            'Penanda sama dengan versi sebelumnya (3 dari 3).',
            '3 penanda sistem dikenali.',
            'template-surat-v2.docx',
        ];
        foreach ($forbiddenDummyFragments as $dummy) {
            $this->assertTrue(
                !str_contains($indexHtml, $dummy),
                "templates/index.php tidak boleh mengandung data dummy '{$dummy}'."
            );
            $this->assertTrue(
                !str_contains($versionsHtml, $dummy),
                "templates/versions.php tidak boleh mengandung data dummy '{$dummy}'."
            );
        }

        // 2. Label input versi awal pada modal tambah template bukan 'BERKAS TEMPLATE' lagi
        $this->assertTrue(
            preg_match('/<label[^>]*>\s*NOMOR VERSI AWAL\s*<\/label>/i', $indexHtml) === 1,
            'Modal Tambah Template harus menggunakan label NOMOR VERSI AWAL (bukan label duplikat BERKAS TEMPLATE) di atas input v1.0.'
        );
        $this->assertTrue(
            preg_match_all('/<label[^>]*>\s*BERKAS TEMPLATE\s*<\/label>/i', $indexHtml) === 1,
            'Label BERKAS TEMPLATE pada modal Tambah Template hanya boleh muncul 1 kali (untuk dropzone file, bukan input v1.0).'
        );

        // 3. Penomoran versi berikutnya konsisten v2.0 (bukan v1.1) antara index.php dan versions.php
        $this->assertTrue(
            str_contains($indexHtml, 'data-next-version="v2.0"'),
            'Tombol Unggah Versi Baru di index.php harus membawa data-next-version="v2.0" selaras dengan backend & versions.php.'
        );
        $this->assertTrue(
            !str_contains($indexHtml, "parseInt(verMatch[2], 10) + 1"),
            'JS modal index.php tidak boleh menginkremen minor version (v1.1) yang tidak konsisten dengan backend (v2.0).'
        );
        $this->assertTrue(
            str_contains($versionsHtml, 'value="v2.0"'),
            'Modal Unggah Versi Baru di versions.php harus menampilkan versi berikutnya v2.0.'
        );

        // 4. Input file tersembunyi (display: none) tidak boleh memiliki atribut required yang memicu error browser 'not focusable'
        $this->assertTrue(
            preg_match('/<input[^>]*type="file"[^>]*required[^>]*style="[^"]*display:\s*none/i', $indexHtml) !== 1
                && preg_match('/<input[^>]*type="file"[^>]*required[^>]*style="[^"]*display:\s*none/i', $versionsHtml) !== 1,
            'Input file tersembunyi (display: none) pada modal tidak boleh membawa atribut required.'
        );
    }
}
