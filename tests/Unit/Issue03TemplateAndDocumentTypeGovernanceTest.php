<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;
use ZipArchive;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian unit & integrasi Issue 03:
 * Tata Kelola Template & Master Jenis Dokumen Staff TU.
 */
class Issue03TemplateAndDocumentTypeGovernanceTest {
    private PDO $db;
    private DocumentTemplate $templateModel;
    private DocumentType $docTypeModel;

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
        $this->templateModel = new DocumentTemplate();
        $this->docTypeModel = new DocumentType();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGlobalTemplateIsReadOnlyForAllStaffTuIncludingJurusan',
            'testStaffTuKeuanganIsReadOnlyOnTemplatesUiAndServerReturns403',
            'testAddTemplateModalRequiresPejabatDocumentTypeAndClientFileValidation',
            'testTemplateUploadAndVersionValidateDocumentTypeDocxMarkersLockAndAuditLog',
            'testDocumentTypePejabatRequiresAtLeastOneSignerAndNomorSuratAndValidatesAgainstActiveDbTemplateOnEdit',
            'testDocumentTypeSyncsStaffTuStepWithReviewScopeAndSyncsAcademicUnitIdToLinkedTemplates',
            'testDocumentTypeCategoriesFreshDbAuthSystemPlaceholdersUniqueCodeAuditAndFileCleanup',
            'testStudentVisibilityExcludesTandaTanganMandiriSbm01',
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

    private function createTempDocx(string $bodyText): string {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i03_' . uniqid('', true) . '.docx';
        $escaped = htmlspecialchars($bodyText, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $contentTypes = '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/></Types>';
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body><w:p><w:r><w:t>' . $escaped . '</w:t></w:r></w:p></w:body></w:document>';
        if (class_exists(ZipArchive::class)) {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat berkas DOCX sementara.');
            }
            $zip->addFromString('[Content_Types].xml', $contentTypes);
            $zip->addFromString('word/document.xml', $xml);
            $zip->close();
            return $path;
        }
        $zipBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_i03_phar_' . uniqid('', true) . '.zip';
        $phar = new \PharData($zipBase);
        $phar->addFromString('[Content_Types].xml', $contentTypes);
        $phar->addFromString('word/document.xml', $xml);
        unset($phar);
        rename($zipBase, $path);
        return $path;
    }

    /**
     * @return array{id: int, v1_id: int, v2_id: int}
     */
    private function insertTempTemplateWithVersions(int $docTypeId, ?int $unitId, string $name): array {
        $stmt = $this->db->prepare("
            INSERT INTO document_templates (
                document_type_id, academic_unit_id, name, category_label, description, file_path,
                version, uploaded_by, is_active, created_at, updated_at
            ) VALUES (
                :dt_id, :unit_id, :name, 'Akademik', 'Test template', 'storage/templates/surat-keterangan-aktif.docx',
                1, 911, 1, NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute(['dt_id' => $docTypeId, 'unit_id' => $unitId, 'name' => $name]);
        $tplId = (int) $stmt->fetchColumn();

        $stmtV = $this->db->prepare("
            INSERT INTO document_template_versions (
                template_id, version_string, version_number, file_path, file_name,
                file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
            ) VALUES (
                :tid, :vs, :vn, 'storage/templates/surat-keterangan-aktif.docx', :fn,
                12, 'Seed test', :sp, :act, 911, NOW()
            ) RETURNING id
        ");
        $stmtV->execute([
            'tid' => $tplId, 'vs' => 'v1.0', 'vn' => 1, 'fn' => 'test-v1.docx',
            'sp'  => json_encode(['{{nomor_surat}}', '{{ttd_1}}']), 'act' => 1,
        ]);
        $v1Id = (int) $stmtV->fetchColumn();

        $stmtV->execute([
            'tid' => $tplId, 'vs' => 'v2.0', 'vn' => 2, 'fn' => 'test-v2.docx',
            'sp'  => json_encode(['{{nomor_surat}}', '{{ttd_1}}']), 'act' => 0,
        ]);
        $v2Id = (int) $stmtV->fetchColumn();

        return ['id' => $tplId, 'v1_id' => $v1Id, 'v2_id' => $v2Id];
    }

    /**
     * Template global (academic_unit_id IS NULL) bersifat read-only bagi seluruh Staff TU
     * (baik Prodi maupun Jurusan), sementara template milik jurusan/prodi anak tetap dapat dikelola Staff TU Jurusan.
     */
    public function testGlobalTemplateIsReadOnlyForAllStaffTuIncludingJurusan(): void {
        $suffix = substr(md5((string) microtime(true)), 0, 6);
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $globalTpl = $this->insertTempTemplateWithVersions($docTypeId, null, "GlobalRO_{$suffix}");
        $jtikTpl = $this->insertTempTemplateWithVersions($docTypeId, 1, "JtikOwn_{$suffix}");
        $prodiTpl = $this->insertTempTemplateWithVersions($docTypeId, 2, "ProdiTI_{$suffix}");

        try {
            // Staff TU Jurusan JTIK (unit 1) & Staff TU Prodi TI (unit 2) dapat mengakses (lihat/unduh) template global
            $this->assertTrue(
                $this->templateModel->staffCanAccessTemplate($globalTpl['id'], 1),
                'Staff TU Jurusan harus tetap dapat mengakses/mengunduh template global.'
            );
            $this->assertTrue(
                $this->templateModel->staffCanAccessTemplate($globalTpl['id'], 2),
                'Staff TU Prodi harus tetap dapat mengakses/mengunduh template global.'
            );

            // Namun keduanya TIDAK boleh memodifikasi template global
            $this->assertTrue(
                !$this->templateModel->staffCanManageTemplate($globalTpl['id'], 1),
                'Template global (academic_unit_id IS NULL) harus read-only bagi Staff TU Jurusan.'
            );
            $this->assertTrue(
                !$this->templateModel->staffCanManageTemplate($globalTpl['id'], 2),
                'Template global (academic_unit_id IS NULL) harus read-only bagi Staff TU Prodi.'
            );

            // Staff TU Jurusan tetap dapat mengelola template jurusan sendiri & prodi anaknya
            $this->assertTrue(
                $this->templateModel->staffCanManageTemplate($jtikTpl['id'], 1),
                'Staff TU Jurusan harus tetap dapat mengelola template jurusannya sendiri.'
            );
            $this->assertTrue(
                $this->templateModel->staffCanManageTemplate($prodiTpl['id'], 1),
                'Staff TU Jurusan harus tetap dapat mengelola template prodi anak di bawah jurusannya.'
            );

            // Daftar getStaffTemplates untuk Staff TU Jurusan menandai globalTpl can_manage = false
            $listed = $this->templateModel->getStaffTemplates("GlobalRO_{$suffix}", null, 1);
            $this->assertTrue(
                count($listed) === 1 && ($listed[0]['can_manage'] ?? true) === false,
                'getStaffTemplates harus menandai can_manage = false untuk template global.'
            );
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$globalTpl['id']}, {$jtikTpl['id']}, {$prodiTpl['id']})");
        }
    }

    /**
     * Staff TU Keuangan (user 912, Admin Keuangan JTIK) hanya memiliki akses lihat & unduh (read-only):
     * UI menyembunyikan tombol tambah template, unggah versi baru, dan aktivasi versi;
     * Server menolak upload, uploadVersion, dan activateVersion dengan HTTP 403.
     */
    public function testStaffTuKeuanganIsReadOnlyOnTemplatesUiAndServerReturns403(): void {
        $suffix = substr(md5((string) microtime(true) . 'keu'), 0, 6);
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
        $jtikTpl = $this->insertTempTemplateWithVersions($docTypeId, 1, "KeuRO_{$suffix}");

        try {
            // 1. UI /staff/templates menyembunyikan tombol Tambah Template & Unggah Versi Baru untuk Staff TU Keuangan (912)
            $resIndex = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => 'KeuRO_{$suffix}'];
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_keu_idx_');
            $this->assertTrue(
                !str_contains($resIndex['stdout'], 'id="btn-open-add-template"'),
                'Tombol Tambah Template harus disembunyikan di UI untuk Staff TU Keuangan.'
            );
            $this->assertTrue(
                preg_match('/<button\b[^>]*btn-open-upload-modal/i', $resIndex['stdout']) !== 1
                && preg_match('/<button\b[^>]*btn-unggah-outline/i', $resIndex['stdout']) !== 1
                && !str_contains($resIndex['stdout'], 'id="modal-upload-version"'),
                'Tombol dan modal Unggah Versi Baru harus disembunyikan untuk Staff TU Keuangan.'
            );
            $this->assertTrue(
                str_contains($resIndex['stdout'], '/staff/templates/' . $jtikTpl['id'] . '/download'),
                'Tombol Unduh harus tetap tampil untuk Staff TU Keuangan.'
            );

            // 2. UI /staff/templates/{id}/versions menyembunyikan tombol Unggah Versi Baru & Jadikan versi aktif
            $resVer = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->versions(new \\Core\\Request(), new \\Core\\Response(), '{$jtikTpl['id']}');
PHP, '.tmp_i03_keu_ver_');
            $this->assertTrue(
                !str_contains($resVer['stdout'], 'id="btn-open-upload-version-page"') && !str_contains($resVer['stdout'], 'Jadikan versi aktif'),
                'Halaman Riwayat Versi harus menyembunyikan tombol Unggah Versi Baru dan Jadikan versi aktif untuk Staff TU Keuangan.'
            );

            // 3. Server menolak upload() oleh Staff TU Keuangan dengan HTTP 403
            $resUpload = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'Coba Keu', 'document_type_id' => '{$docTypeId}', 'category' => 'Akademik'];
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->upload(new \\Core\\Request(), \$resp);
PHP, '.tmp_i03_keu_up_');
            $this->assertTrue(
                str_contains($resUpload['stderr'], 'STATUS=403'),
                'Server harus menolak POST /staff/templates/upload oleh Staff TU Keuangan dengan HTTP 403. Stderr: ' . $resUpload['stderr']
            );

            // 4. Server menolak uploadVersion() oleh Staff TU Keuangan dengan HTTP 403
            $resUpVer = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Coba ubah oleh keuangan'];
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->uploadVersion(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');
PHP, '.tmp_i03_keu_upver_');
            $this->assertTrue(
                str_contains($resUpVer['stderr'], 'STATUS=403'),
                'Server harus menolak uploadVersion oleh Staff TU Keuangan dengan HTTP 403. Stderr: ' . $resUpVer['stderr']
            );

            // 5. Server menolak activateVersion() oleh Staff TU Keuangan dengan HTTP 403
            $resAct = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->activateVersion(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}', '{$jtikTpl['v2_id']}');
PHP, '.tmp_i03_keu_act_');
            $isActiveV2 = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$jtikTpl['v2_id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resAct['stderr'], 'STATUS=403') && $isActiveV2 === 0,
                'Server harus menolak activateVersion oleh Staff TU Keuangan dengan HTTP 403 tanpa mengaktifkan versi. Stderr: ' . $resAct['stderr']
            );
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id = {$jtikTpl['id']}");
        }
    }

    /**
     * Modal Tambah Template mewajibkan pemilihan Jenis Dokumen (pejabat dalam cakupan unit),
     * kategori otomatis mengikuti pilihan namun tetap dapat disesuaikan,
     * dan modal unggah versi baru memiliki validasi file wajib di klien.
     */
    public function testAddTemplateModalRequiresPejabatDocumentTypeAndClientFileValidation(): void {
        $resIndex = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_modal_idx_');
        $html = $resIndex['stdout'];
        $this->assertTrue(
            str_contains($html, 'name="document_type_id"') && str_contains($html, 'id="input-add-doc-type"'),
            'Modal Tambah Template harus memiliki dropdown wajib Jenis Dokumen (name="document_type_id").'
        );
        $this->assertTrue(
            str_contains($html, 'data-category='),
            'Opsi Jenis Dokumen pada Modal Tambah Template harus menyertakan atribut data-category untuk auto-isi kategori.'
        );
        $this->assertTrue(
            str_contains($html, 'validateUploadVersionForm'),
            'Modal Unggah Versi Baru di index harus memvalidasi file wajib di sisi klien.'
        );

        $versionsView = (string) file_get_contents(BASE_PATH . '/app/Views/staff/templates/versions.php');
        $this->assertTrue(
            str_contains($versionsView, 'validateUploadVersionPageForm'),
            'Modal Unggah Versi Baru di halaman versions.php harus memvalidasi file wajib di sisi klien.'
        );

        // Pastikan DocumentTemplate::activateVersion menggunakan kunci FOR UPDATE
        $modelSource = (string) file_get_contents(BASE_PATH . '/app/Models/DocumentTemplate.php');
        $posAct = strpos($modelSource, 'function activateVersion(');
        $actSlice = $posAct !== false ? substr($modelSource, $posAct, 900) : '';
        $this->assertTrue(
            str_contains($actSlice, 'FOR UPDATE'),
            'DocumentTemplate::activateVersion() wajib menggunakan kunci FOR UPDATE pada transaksi aktivasi.'
        );
    }

    /**
     * Unggahan template baru mewajibkan document_type_id valid, memvalidasi penanda {{ttd_*}} 1-ke-1
     * dan wajib {{nomor_surat}} pada berkas .docx (baik upload baru maupun upload versi baru),
     * serta mencatat seluruh mutasi template (upload, uploadVersion, activateVersion) ke Log Audit.
     */
    public function testTemplateUploadAndVersionValidateDocumentTypeDocxMarkersLockAndAuditLog(): void {
        $suffix = substr(md5((string) microtime(true) . 'tplval'), 0, 6);
        $newTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis Uji Tpl {$suffix}",
            'code'                => "TPLUJI-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);

        $missingNoSuratDocx = $this->createTempDocx('Surat tanpa nomor surat {{ttd_1}} {{qr_verifikasi}}');
        $mismatchTtdDocx = $this->createTempDocx('Nomor {{nomor_surat}} penanda {{ttd_1}} dan {{ttd_2}}');
        $validDocxV1 = $this->createTempDocx('Nomor {{nomor_surat}} penanda {{ttd_1}} {{qr_verifikasi}}');
        $validDocxV2 = $this->createTempDocx('Versi 2 {{nomor_surat}} penanda {{ttd_1}} {{qr_verifikasi}}');
        $createdTemplateId = 0;

        try {
            // 1. Upload tanpa document_type_id ditolak
            $resNoType = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'Tanpa Jenis {$suffix}', 'category' => 'Akademik', 'notes' => 'Uji'];
\$_FILES = ['template_file' => ['name' => 'v1.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$validDocxV1}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$validDocxV1}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_notype_');
            $flashNoType = (string) (json_decode(trim($resNoType['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($flashNoType), 'jenis dokumen'),
                'Upload template tanpa document_type_id harus ditolak. Flash: ' . $flashNoType
            );

            // 2. Upload DOCX tanpa {{nomor_surat}} ditolak
            $resNoNum = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'Tanpa Nomor {$suffix}', 'document_type_id' => '{$newTypeId}', 'category' => 'Akademik', 'notes' => 'Uji'];
\$_FILES = ['template_file' => ['name' => 'no-num.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$missingNoSuratDocx}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$missingNoSuratDocx}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_nonum_');
            $flashNoNum = (string) (json_decode(trim($resNoNum['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($flashNoNum), '{{nomor_surat}}'),
                'Upload DOCX template pejabat tanpa {{nomor_surat}} harus ditolak. Flash: ' . $flashNoNum
            );

            // 3. Upload DOCX dengan penanda {{ttd_2}} yatim (tidak 1-ke-1) ditolak
            $resMismatch = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'Mismatch {$suffix}', 'document_type_id' => '{$newTypeId}', 'category' => 'Akademik', 'notes' => 'Uji'];
\$_FILES = ['template_file' => ['name' => 'mismatch.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$mismatchTtdDocx}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$mismatchTtdDocx}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_mismatch_');
            $flashMismatch = (string) (json_decode(trim($resMismatch['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($flashMismatch), '{{ttd_2}}'),
                'Upload DOCX dengan penanda {{ttd_2}} yatim harus ditolak. Flash: ' . $flashMismatch
            );

            // 4. Upload DOCX valid berhasil & tercatat di Log Audit
            $resValid = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'Template Valid {$suffix}', 'document_type_id' => '{$newTypeId}', 'category' => 'Akademik', 'notes' => 'Rilis perdana'];
\$_FILES = ['template_file' => ['name' => 'valid-v1.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$validDocxV1}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$validDocxV1}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_valid_');
            $resValidJson = json_decode(trim($resValid['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($resValidJson['success']),
                'Upload DOCX valid harus berhasil. Output: ' . $resValid['stdout']
            );

            $stmtTpl = $this->db->prepare("SELECT id, file_path FROM document_templates WHERE document_type_id = :dt_id ORDER BY id DESC LIMIT 1");
            $stmtTpl->execute(['dt_id' => $newTypeId]);
            $tplRow = $stmtTpl->fetch(PDO::FETCH_ASSOC);
            $createdTemplateId = (int) ($tplRow['id'] ?? 0);
            $this->assertTrue($createdTemplateId > 0, 'Template baru harus tersimpan di document_templates.');

            $stmtV1 = $this->db->prepare("SELECT id FROM document_template_versions WHERE template_id = :tid ORDER BY id ASC LIMIT 1");
            $stmtV1->execute(['tid' => $createdTemplateId]);
            $v1Id = (int) $stmtV1->fetchColumn();

            // 5. Upload versi baru dengan DOCX tidak valid ditolak
            $resBadVer = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Versi salah'];
\$_FILES = ['template_file' => ['name' => 'bad-v2.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$missingNoSuratDocx}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$missingNoSuratDocx}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$createdTemplateId}');
PHP, '.tmp_i03_badver_');
            $flashBadVer = (string) (json_decode(trim($resBadVer['stdout']), true)['danger'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($flashBadVer), '{{nomor_surat}}'),
                'Upload versi baru DOCX tanpa {{nomor_surat}} harus ditolak. Flash: ' . $flashBadVer
            );

            // 6. Upload versi baru valid & aktivasi kembali v1.0, keduanya tercatat di Log Audit
            IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Perbaikan kop'];
\$_FILES = ['template_file' => ['name' => 'valid-v2.docx', 'type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'tmp_name' => '{$validDocxV2}', 'error' => UPLOAD_ERR_OK, 'size' => filesize('{$validDocxV2}')]];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$createdTemplateId}');
PHP, '.tmp_i03_goodver_');

            IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->activateVersion(new \\Core\\Request(), new \\Core\\Response(), '{$createdTemplateId}', '{$v1Id}');
PHP, '.tmp_i03_actv1_');

            $stmtAudit = $this->db->prepare("
                SELECT action, description FROM audit_logs
                WHERE user_id = 911 AND description ILIKE :desc
                ORDER BY id DESC LIMIT 10
            ");
            $stmtAudit->execute(['desc' => "%Template Valid {$suffix}%"]);
            $auditRows = $stmtAudit->fetchAll(PDO::FETCH_ASSOC);
            $this->assertTrue(
                count($auditRows) >= 3,
                'Seluruh mutasi template (upload, uploadVersion, activateVersion) wajib tercatat di Log Audit. Ditemukan: ' . count($auditRows)
            );
        } finally {
            foreach ([$missingNoSuratDocx, $mismatchTtdDocx, $validDocxV1, $validDocxV2] as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
            if ($createdTemplateId > 0) {
                $paths = $this->db->query("SELECT file_path FROM document_template_versions WHERE template_id = {$createdTemplateId}")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($paths as $p) {
                    FileUpload::deleteStoredFile((string) $p);
                }
            }
            $this->db->exec("DELETE FROM document_types WHERE id = {$newTypeId}");
        }
    }

    /**
     * Pada /staff/document-types:
     * - Rute pejabat wajib minimal 1 langkah tanda tangan (klien & server)
     * - Berkas .docx template wajib memuat {{nomor_surat}}
     * - Saat edit tanpa unggah berkas baru, perubahan rute divalidasi terhadap penanda template aktif di basis data.
     */
    public function testDocumentTypePejabatRequiresAtLeastOneSignerAndNomorSuratAndValidatesAgainstActiveDbTemplateOnEdit(): void {
        $controller = new \App\Controllers\Staff\DocumentTypeController();

        // 1. Server: rute pejabat tanpa langkah sign ditolak
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'review_scope'     => 'prodi',
            'workflow_steps'   => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions' => ['verify', 'verify'],
            'workflow_markers' => ['', ''],
        ];
        $_FILES = [];
        $errZeroSigner = $controller->validateWorkflowStepsAndMarkers(new \Core\Request());
        $this->assertTrue(
            $errZeroSigner !== null && str_contains(strtolower($errZeroSigner), 'tanda tangan'),
            'Server wajib menolak rute pejabat yang tidak memiliki langkah tanda tangan. Didapat: ' . var_export($errZeroSigner, true)
        );

        // 2. Server: berkas .docx pejabat tanpa {{nomor_surat}} ditolak
        $docxNoNomor = $this->createTempDocx('Template pejabat {{ttd_1}} {{qr_verifikasi}}');
        try {
            $_POST = [
                'review_scope'     => 'jurusan',
                'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
                'workflow_actions' => ['verify', 'sign'],
                'workflow_markers' => ['', '{{ttd_1}}'],
            ];
            $_FILES = [
                'template_file' => [
                    'name'     => 'no-nomor.docx',
                    'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'tmp_name' => $docxNoNomor,
                    'error'    => UPLOAD_ERR_OK,
                    'size'     => filesize($docxNoNomor),
                ],
            ];
            $errNoNomor = $controller->validateWorkflowStepsAndMarkers(new \Core\Request());
            $this->assertTrue(
                $errNoNomor !== null && str_contains(strtolower($errNoNomor), '{{nomor_surat}}'),
                'Server wajib menolak berkas .docx pejabat yang tidak memuat {{nomor_surat}}. Didapat: ' . var_export($errNoNomor, true)
            );
        } finally {
            $_FILES = [];
            if (is_file($docxNoNomor)) {
                @unlink($docxNoNomor);
            }
        }

        // 3. Klien (_route-builder.php): validateWorkflow harus mengembalikan false jika signerCount === 0
        $routeBuilderSrc = (string) file_get_contents(BASE_PATH . '/app/Views/staff/document-types/_route-builder.php');
        $this->assertTrue(
            str_contains($routeBuilderSrc, 'return !hasDuplicate && !hasMismatch && signerCount > 0;'),
            'Client-side validateWorkflow() harus mengembalikan false ketika signerCount === 0 pada rute pejabat.'
        );

        // 4. Edit: perubahan rute (menambah penandatangan kedua) tanpa unggah file baru divalidasi terhadap template aktif di DB (yang hanya punya {{ttd_1}})
        $suffix = substr(md5((string) microtime(true) . 'editdb'), 0, 6);
        $typeId = $this->docTypeModel->createType([
            'name'                => "Uji Edit DB {$suffix}",
            'code'                => "EDDB-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
            'system_placeholders' => ['{{nomor_surat}}', '{{ttd_1}}'],
        ]);
        $tpl = $this->insertTempTemplateWithVersions($typeId, 1, "TplEditDB_{$suffix}");

        try {
            $resEdit = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'Uji Edit DB {$suffix}',
    'category'         => 'Akademik',
    'description'      => 'Uji',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Kaprodi', 'Kajur'],
    'workflow_actions' => ['verify', 'sign', 'sign'],
    'workflow_markers' => ['', '{{ttd_1}}', '{{ttd_2}}'],
    'template_markers' => '',
];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\DocumentTypeController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$typeId}');
PHP, '.tmp_i03_editdb_');
            $dangerFlash = (string) (json_decode(trim($resEdit['stdout']), true)['danger'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($dangerFlash), '{{ttd_2}}'),
                'Saat edit jenis dokumen, penambahan penandatangan yang tidak ada di template aktif DB harus ditolak. Flash: ' . $dangerFlash
            );
        } finally {
            $this->db->exec("DELETE FROM document_types WHERE id = {$typeId}");
        }
    }

    /**
     * Langkah staff_tu selalu selaras dengan review_scope (none menghapus staff_tu, jurusan -> Admin Jurusan, prodi -> Admin Prodi),
     * dan pembaruan academic_unit_id ikut menyinkronkan document_templates terkait.
     */
    public function testDocumentTypeSyncsStaffTuStepWithReviewScopeAndSyncsAcademicUnitIdToLinkedTemplates(): void {
        $suffix = substr(md5((string) microtime(true) . 'sync'), 0, 6);
        $typeId = $this->docTypeModel->createType([
            'name'                => "Uji Sync {$suffix}",
            'code'                => "SYNC-{$suffix}",
            'functional_category' => 'Internal',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'], // sengaja tidak selaras dengan review_scope = prodi
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $tpl = $this->insertTempTemplateWithVersions($typeId, 1, "TplSync_{$suffix}");
        $otherProdiTpl = $this->insertTempTemplateWithVersions($typeId, 3, "TplSyncOtherProdi_{$suffix}");

        try {
            // 1. Cek langkah staff_tu saat create dengan review_scope = prodi -> harus Admin Prodi
            $routesAfterCreate = $this->docTypeModel->getTypeWithRoute($typeId)['approval_routes'] ?? [];
            $this->assertTrue(
                ($routesAfterCreate[0]['role_type'] ?? '') === 'staff_tu' && ($routesAfterCreate[0]['role_label'] ?? '') === 'Admin Prodi',
                'Langkah staff_tu harus selaras dengan review_scope=prodi (Admin Prodi). Didapat: ' . json_encode($routesAfterCreate)
            );

            // 2. Update ke review_scope = none & academic_unit_id = 2 (TI) -> staff_tu harus dihapus & template ikut pindah ke unit 2
            $this->docTypeModel->updateType($typeId, [
                'name'                => "Uji Sync {$suffix}",
                'functional_category' => 'Internal',
                'review_scope'        => 'none',
                'academic_unit_id'    => 2,
                'workflow_steps'      => ['Admin Prodi', 'Kajur'], // sengaja mengirim Admin Prodi saat scope=none
                'workflow_actions'    => ['verify', 'sign'],
                'workflow_markers'    => ['', '{{ttd_1}}'],
            ], [1, 2, 3, 4, 5, 6]);

            $routesAfterNone = $this->docTypeModel->getTypeWithRoute($typeId)['approval_routes'] ?? [];
            $hasStaffStep = false;
            foreach ($routesAfterNone as $r) {
                if (($r['role_type'] ?? '') === 'staff_tu') {
                    $hasStaffStep = true;
                }
            }
            $this->assertTrue(
                !$hasStaffStep && count($routesAfterNone) === 1 && ($routesAfterNone[0]['step_order'] ?? 0) == 1,
                'Saat review_scope=none, langkah staff_tu tidak boleh tersimpan dan urutan langkah dimulai dari 1. Didapat: ' . json_encode($routesAfterNone)
            );

            $syncedUnitId = (int) $this->db->query("SELECT academic_unit_id FROM document_templates WHERE id = {$tpl['id']}")->fetchColumn();
            $this->assertTrue(
                $syncedUnitId === 2,
                'Pembaruan academic_unit_id pada Jenis Dokumen harus ikut menyinkronkan document_templates terkait. Didapat: ' . $syncedUnitId
            );
            $otherProdiUnitId = (int) $this->db->query("SELECT academic_unit_id FROM document_templates WHERE id = {$otherProdiTpl['id']}")->fetchColumn();
            $this->assertTrue(
                $otherProdiUnitId === 3,
                'Template milik Prodi lain (unit 3) tidak boleh ikut dipindahkan saat Jenis Dokumen berubah unit dari 1 ke 2. Didapat: ' . $otherProdiUnitId
            );
        } finally {
            $this->db->exec("DELETE FROM document_types WHERE id = {$typeId}");
        }
    }

    /**
     * Opsi kategori mencakup Peminjaman, Internal, Umum; otorisasi Staff TU Jurusan membaca DB segar (bukan sesi usang);
     * system_placeholders disinkronkan dari hasil pindai server; kode otomatis unik;
     * toggle/hapus tercatat di Log Audit dan hapus membersihkan berkas fisik template.
     */
    public function testDocumentTypeCategoriesFreshDbAuthSystemPlaceholdersUniqueCodeAuditAndFileCleanup(): void {
        // 1. Opsi kategori fungsional mencakup Peminjaman, Internal, Umum pada index, create, edit (render view aktual)
        $catOptions = DocumentTemplate::getStaffCategoryOptions();
        foreach (['Peminjaman', 'Internal', 'Umum'] as $cat) {
            $this->assertTrue(
                in_array($cat, $catOptions, true),
                "DocumentTemplate::getStaffCategoryOptions() harus mencakup '{$cat}'."
            );
        }
        $renderView = static function (string $file, array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/staff/document-types/' . $file;
            return (string) ob_get_clean();
        };
        $renderedViews = [
            'index.php'  => $renderView('index.php', ['types' => [], 'category' => 'Semua', 'search' => '', 'status' => 'all']),
            'create.php' => $renderView('create.php', ['units' => [], 'defaultUnitId' => 1, 'defaultUnitType' => 'jurusan']),
            'edit.php'   => $renderView('edit.php', ['type' => ['id' => 1, 'name' => 'Uji', 'review_scope' => 'jurusan', 'academic_unit_id' => 1], 'units' => []]),
        ];
        foreach ($renderedViews as $viewFile => $renderedHtml) {
            foreach (['Peminjaman', 'Internal', 'Umum'] as $cat) {
                $this->assertTrue(
                    str_contains($renderedHtml, 'value="' . $cat . '"'),
                    "Rendered view staff/document-types/{$viewFile} harus memuat opsi kategori '{$cat}'."
                );
            }
        }

        // 2. Otorisasi Staff TU Jurusan membaca status segar dari DB (menolak sesi usang yang mengaku Admin Jurusan padahal di DB adalah Admin Keuangan user 912)
        $resStaleSession = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('user', [
    'id'                 => 912,
    'role'               => 'staff_tu',
    'service_category'   => 'Admin Jurusan',
    'academic_unit_id'   => 1,
    'academic_unit_type' => 'jurusan',
]);
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'HTTP=' . http_response_code() . "\\n");
});
(new \\App\\Controllers\\Staff\\DocumentTypeController())->index(new \\Core\\Request(), \$resp);
PHP, '.tmp_i03_stale_');
        $this->assertTrue(
            str_contains($resStaleSession['stderr'], 'HTTP=403'),
            'DocumentTypeController harus membaca status segar dari DB dan menolak sesi usang Staff TU Keuangan (912) dengan 403. Stderr: ' . $resStaleSession['stderr']
        );

        // 3. Store dengan DOCX valid menyinkronkan system_placeholders dari pindai server (mengabaikan input palsu klien)
        $suffix = substr(md5((string) microtime(true) . 'store'), 0, 6);
        $validDocx = $this->createTempDocx('Nomor {{nomor_surat}} TTD {{ttd_1}} QR {{qr_verifikasi}}');
        $createdTypeId = 0;
        $storedRelPath = '';

        try {
            $resStore = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'Jenis Audit Cleanup {$suffix}',
    'category'         => 'Peminjaman',
    'description'      => 'Uji sinkronisasi penanda sistem server',
    'review_scope'     => 'jurusan',
    'academic_unit_id' => '1',
    'workflow_steps'   => ['Admin Jurusan', 'Kajur'],
    'workflow_actions' => ['verify', 'sign'],
    'workflow_markers' => ['', '{{ttd_1}}'],
    'template_markers' => '{{palsu_klien}}',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'uji-cleanup.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => '{$validDocx}',
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize('{$validDocx}'),
    ],
];
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\DocumentTypeController())->store(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i03_store_');
            $storeJson = json_decode(trim($resStore['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($storeJson['success']),
                'Store jenis dokumen dengan DOCX valid harus berhasil. Output: ' . $resStore['stdout']
            );

            $stmtFind = $this->db->prepare("SELECT id, system_placeholders FROM document_types WHERE name = :name ORDER BY id DESC LIMIT 1");
            $stmtFind->execute(['name' => "Jenis Audit Cleanup {$suffix}"]);
            $dtRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
            $createdTypeId = (int) ($dtRow['id'] ?? 0);
            $this->assertTrue($createdTypeId > 0, 'Jenis dokumen baru harus tersimpan di DB.');

            $savedPlaceholders = json_decode((string) ($dtRow['system_placeholders'] ?? '[]'), true) ?: [];
            $this->assertTrue(
                in_array('{{nomor_surat}}', $savedPlaceholders, true)
                    && in_array('{{ttd_1}}', $savedPlaceholders, true)
                    && !in_array('{{palsu_klien}}', $savedPlaceholders, true),
                'system_placeholders pada document_types harus disinkronkan dari hasil pindai server. Didapat: ' . json_encode($savedPlaceholders)
            );

            $stmtTplPath = $this->db->prepare("SELECT file_path FROM document_templates WHERE document_type_id = :dt_id LIMIT 1");
            $stmtTplPath->execute(['dt_id' => $createdTypeId]);
            $storedRelPath = (string) $stmtTplPath->fetchColumn();
            $storedAbsPath = rtrim(BASE_PATH, '/\\') . '/' . ltrim($storedRelPath, '/');
            $this->assertTrue(
                $storedRelPath !== '' && is_file($storedAbsPath),
                'Berkas fisik template harus ada di disk sebelum penghapusan: ' . $storedAbsPath
            );

            // 4. Toggle status tercatat di Log Audit
            IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\DocumentTypeController())->toggleStatus(new \\Core\\Request(), new \\Core\\Response(), '{$createdTypeId}');
PHP, '.tmp_i03_toggle_');

            $stmtToggleAudit = $this->db->prepare("
                SELECT COUNT(*) FROM audit_logs
                WHERE user_id = 911 AND action = 'TOGGLE_DOCUMENT_TYPE_STATUS' AND description ILIKE :desc
            ");
            $stmtToggleAudit->execute(['desc' => "%Jenis Audit Cleanup {$suffix}%"]);
            $this->assertTrue(
                (int) $stmtToggleAudit->fetchColumn() >= 1,
                'Aksi toggleStatus pada Jenis Dokumen harus tercatat di Log Audit.'
            );

            // 5. Destroy tercatat di Log Audit & menghapus berkas fisik template
            IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 911);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\DocumentTypeController())->destroy(new \\Core\\Request(), new \\Core\\Response(), '{$createdTypeId}');
PHP, '.tmp_i03_destroy_');

            $stmtDelAudit = $this->db->prepare("
                SELECT COUNT(*) FROM audit_logs
                WHERE user_id = 911 AND action = 'DELETE_DOCUMENT_TYPE' AND description ILIKE :desc
            ");
            $stmtDelAudit->execute(['desc' => "%Jenis Audit Cleanup {$suffix}%"]);
            $this->assertTrue(
                (int) $stmtDelAudit->fetchColumn() >= 1,
                'Aksi destroy pada Jenis Dokumen harus tercatat di Log Audit.'
            );
            $this->assertTrue(
                !is_file($storedAbsPath),
                'Penghapusan Jenis Dokumen harus membersihkan berkas fisik template di disk: ' . $storedAbsPath
            );
            $createdTypeId = 0;

            // 6. Generasi kode otomatis memiliki guard keunikan (createType tanpa code berulang untuk nama sama menghasilkan kode berbeda)
            $codeId1 = $this->docTypeModel->createType([
                'name' => "Unik {$suffix}", 'review_scope' => 'jurusan', 'academic_unit_id' => 1,
                'workflow_steps' => ['Admin Jurusan', 'Kajur'], 'workflow_actions' => ['verify', 'sign'], 'workflow_markers' => ['', '{{ttd_1}}'],
            ]);
            $codeId2 = $this->docTypeModel->createType([
                'name' => "Unik {$suffix}", 'review_scope' => 'jurusan', 'academic_unit_id' => 1,
                'workflow_steps' => ['Admin Jurusan', 'Kajur'], 'workflow_actions' => ['verify', 'sign'], 'workflow_markers' => ['', '{{ttd_1}}'],
            ]);
            try {
                $c1 = (string) $this->db->query("SELECT code FROM document_types WHERE id = {$codeId1}")->fetchColumn();
                $c2 = (string) $this->db->query("SELECT code FROM document_types WHERE id = {$codeId2}")->fetchColumn();
                $this->assertTrue($c1 !== '' && $c2 !== '' && $c1 !== $c2, 'Kode otomatis harus unik.');
            } finally {
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$codeId1}, {$codeId2})");
            }
        } finally {
            if (is_file($validDocx)) {
                @unlink($validDocx);
            }
            if ($storedRelPath !== '') {
                FileUpload::deleteStoredFile($storedRelPath);
            }
            if ($createdTypeId > 0) {
                $this->db->exec("DELETE FROM document_types WHERE id = {$createdTypeId}");
            }
        }
    }

    /**
     * Kueri visibilitas Jenis Dokumen untuk pengajuan resmi Mahasiswa mengecualikan kategori tanda_tangan_mandiri
     * sehingga SBM-01 tidak muncul di getActiveTypesForStudent maupun findActiveTypeForStudent.
     */
    public function testStudentVisibilityExcludesTandaTanganMandiriSbm01(): void {
        $studentTypes = $this->docTypeModel->getActiveTypesForStudent(2);
        $codes = array_column($studentTypes, 'code');
        $categories = array_column($studentTypes, 'category');

        $this->assertTrue(
            !in_array('SBM-01', $codes, true) && !in_array('tanda_tangan_mandiri', $categories, true),
            'getActiveTypesForStudent() harus mengecualikan kategori tanda_tangan_mandiri (SBM-01). Ditemukan kode: ' . implode(', ', $codes)
        );

        $sbmId = (int) $this->db->query("SELECT id FROM document_types WHERE code = 'SBM-01' LIMIT 1")->fetchColumn();
        if ($sbmId > 0) {
            $found = $this->docTypeModel->findActiveTypeForStudent($sbmId, 2);
            $this->assertTrue(
                $found === null,
                'findActiveTypeForStudent() harus mengembalikan null untuk jenis dokumen tanda_tangan_mandiri (SBM-01).'
            );
        }
    }
}
