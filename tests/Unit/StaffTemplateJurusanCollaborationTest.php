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
 * Pengujian end-to-end Tiket 01 (ADR-0024):
 * Otorisasi kolaboratif Template Dokumen tingkat jurusan, pemisahan izin destruktif,
 * penguncian Jenis Dokumen jurusan, visibilitas template nonaktif, dan seed pengunggah.
 */
class StaffTemplateJurusanCollaborationTest {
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
            'testStaffTuProdiCanEditUploadAndActivateVersionOnParentJurusanTemplateWithAuditAndNotifications',
            'testStaffTuProdiBlocked403OnJurusanDeleteAndToggleActiveButHasFullControlOnOwnProdiTemplate',
            'testEditingJurusanTemplateLocksDocumentTypeToJurusanOrGlobalAndPreservesUnitOwnership',
            'testUploadByProdiBindsToOwnUnitAndIsolatesSiblingProdiAndOtherJurusan',
            'testStaffTuKeuanganAndGlobalTemplatesRemainStrictlyReadOnly',
            'testInactiveTemplatesVisibleAndManageableInStaffTemplatesButHiddenForStudentsAndRowMetadataComplete',
            'testSeededJtikTemplatesAssignStaffTuJurusanAsUploader',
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
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_t01_' . uniqid('', true) . '.docx';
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
        $zipBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_t01_phar_' . uniqid('', true) . '.zip';
        $phar = new \PharData($zipBase);
        $phar->addFromString('[Content_Types].xml', $contentTypes);
        $phar->addFromString('word/document.xml', $xml);
        unset($phar);
        rename($zipBase, $path);
        return $path;
    }

    /**
     * @return array{id: int, v1_id: int}
     */
    private function insertTempTemplate(int $docTypeId, ?int $unitId, string $name, int $isActive = 1, int $uploadedBy = 1001): array {
        $stmt = $this->db->prepare("
            INSERT INTO document_templates (
                document_type_id, academic_unit_id, name, category_label, description, file_path,
                preview_pdf_path, version, uploaded_by, is_active, created_at, updated_at
            ) VALUES (
                :dt_id, :unit_id, :name, 'Akademik', 'Template uji kolaborasi',
                'storage/templates/template_surat_aktif_jtik.docx',
                'storage/templates/template_surat_aktif_jtik.pdf',
                1, :uploaded_by, :is_active, NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute([
            'dt_id'       => $docTypeId,
            'unit_id'     => $unitId,
            'name'        => $name,
            'uploaded_by' => $uploadedBy,
            'is_active'   => $isActive,
        ]);
        $tplId = (int) $stmt->fetchColumn();

        $stmtV = $this->db->prepare("
            INSERT INTO document_template_versions (
                template_id, version_string, version_number, file_path, preview_pdf_path, file_name,
                file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
            ) VALUES (
                :tid, 'v1.0', 1, 'storage/templates/template_surat_aktif_jtik.docx',
                'storage/templates/template_surat_aktif_jtik.pdf', 'template_surat_aktif_jtik.docx',
                12, 'Rilis awal uji', :sp, 1, :uploaded_by, NOW()
            ) RETURNING id
        ");
        $stmtV->execute([
            'tid'         => $tplId,
            'sp'          => json_encode(['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}']),
            'uploaded_by' => $uploadedBy,
        ]);
        $v1Id = (int) $stmtV->fetchColumn();

        return ['id' => $tplId, 'v1_id' => $v1Id];
    }

    /**
     * Slice 1: Staff TU Program Studi (user 1002, Prodi TI unit 2) dapat menyunting metadata,
     * mengunggah versi baru (dengan notifikasi ke Staff TU Jurusan & rekan Prodi se-jurusan),
     * dan mengaktifkan ulang versi pada Template Dokumen milik jurusan induk JTIK (unit 1),
     * serta melihat tombol mutasi pada halaman Riwayat Versi dengan pencatatan Log Audit lengkap.
     */
    public function testStaffTuProdiCanEditUploadAndActivateVersionOnParentJurusanTemplateWithAuditAndNotifications(): void {
        $suffix = substr(md5((string) microtime(true) . 'collab1'), 0, 6);
        $jtikTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Collab {$suffix}",
            'code'                => "JCOL-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $origName = "TplJTIKCollab_{$suffix}";
        $updatedName = "TplJTIKCollabEdited_{$suffix}";
        $tpl = $this->insertTempTemplate($jtikTypeId, 1, $origName);
        $docxV2 = $this->createTempDocx('Nomor {{nomor_surat}} penanda {{ttd_1}} {{qr_verifikasi}}');
        $storedPaths = [];

        try {
            // 1. Halaman Riwayat Versi untuk Staff TU Prodi TI (1002) menampilkan tombol Unggah Versi Baru
            $resVerBefore = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->versions(new \\Core\\Request(), new \\Core\\Response(), '{$tpl['id']}');
PHP, '.tmp_t01_s1_ver1_');
            $this->assertTrue(
                str_contains($resVerBefore['stdout'], 'id="btn-open-upload-version-page"'),
                'Staff TU Program Studi harus melihat tombol Unggah Versi Baru di halaman Riwayat Versi template jurusan induk.'
            );

            // 2. Edit Info oleh Staff TU Prodi TI (1002) pada template jurusan induk berhasil & academic_unit_id tetap 1
            $resUpdate = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => '{$updatedName}',
    'document_type_id' => '{$jtikTypeId}',
    'category'         => 'Keterangan',
    'description'      => 'Deskripsi diperbarui oleh Staff TU Prodi TI',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$tpl['id']}');
PHP, '.tmp_t01_s1_upd_');
            $outUpd = json_decode(trim($resUpdate['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($outUpd['success']),
                'Staff TU Program Studi harus dapat menyunting metadata (Edit Info) template jurusan induk. Output: ' . $resUpdate['stdout']
            );
            $afterUpd = $this->db->query("SELECT name, academic_unit_id, is_active FROM document_templates WHERE id = {$tpl['id']}")->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(
                ($afterUpd['name'] ?? '') === $updatedName
                    && (int) ($afterUpd['academic_unit_id'] ?? 0) === 1
                    && (int) ($afterUpd['is_active'] ?? 0) === 1,
                'Edit Info oleh Staff TU Prodi harus menyimpan nama baru dan mempertahankan academic_unit_id = 1 serta is_active = 1.'
            );

            // 3. Unggah Versi Baru oleh Staff TU Prodi TI (1002) dengan notify_staff = 1
            $docxExport = var_export($docxV2, true);
            $docxSize = (int) filesize($docxV2);
            $resUploadVer = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'change_notes' => 'Pembaruan kolaboratif prodi {$suffix}',
    'notify_staff' => '1',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'jtik-collab-v2.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$docxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$docxSize},
    ],
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tpl['id']}');
PHP, '.tmp_t01_s1_upver_');
            $outUpVer = json_decode(trim($resUploadVer['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($outUpVer['success']),
                'Staff TU Program Studi harus dapat mengunggah versi baru template jurusan induk. Output: ' . $resUploadVer['stdout']
            );

            $versionsAfterUpload = $this->db->query("SELECT id, version_number, file_path, is_active FROM document_template_versions WHERE template_id = {$tpl['id']} ORDER BY version_number ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($versionsAfterUpload as $v) {
                if ((int) $v['id'] !== $tpl['v1_id']) {
                    $storedPaths[] = (string) ($v['file_path'] ?? '');
                }
            }
            $this->assertTrue(
                count($versionsAfterUpload) === 2 && (int) $versionsAfterUpload[1]['is_active'] === 1,
                'Versi v2.0 harus tersimpan dan aktif setelah diunggah oleh Staff TU Prodi.'
            );

            // 4. Halaman Riwayat Versi menampilkan tombol "Jadikan versi aktif" bagi Staff TU Prodi TI (1002)
            $resVerAfter = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->versions(new \\Core\\Request(), new \\Core\\Response(), '{$tpl['id']}');
PHP, '.tmp_t01_s1_ver2_');
            $this->assertTrue(
                str_contains($resVerAfter['stdout'], 'Jadikan versi aktif'),
                'Halaman Riwayat Versi harus menampilkan tombol Jadikan versi aktif bagi Staff TU Program Studi pada template jurusan induk.'
            );

            // 5. Rollback (activateVersion) ke v1.0 oleh Staff TU Prodi TI (1002) berhasil
            $resAct = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->activateVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tpl['id']}', '{$tpl['v1_id']}');
PHP, '.tmp_t01_s1_act_');
            $outAct = json_decode(trim($resAct['stdout']), true) ?: [];
            $v1Active = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$tpl['v1_id']}")->fetchColumn();
            $this->assertTrue(
                !empty($outAct['success']) && $v1Active === 1,
                'Staff TU Program Studi harus dapat mengaktifkan ulang (rollback) versi lama pada template jurusan induk. Output: ' . $resAct['stdout']
            );

            // 6. Log Audit mencatat ketiga aksi (UPDATE_TEMPLATE, UPLOAD_TEMPLATE_VERSION, ACTIVATE_TEMPLATE_VERSION) oleh pelaku 1002
            $stmtAudit = $this->db->prepare("
                SELECT action FROM audit_logs
                WHERE user_id = 1002 AND description ILIKE :desc
            ");
            $stmtAudit->execute(['desc' => "%{$updatedName}%"]);
            $actions = $stmtAudit->fetchAll(PDO::FETCH_COLUMN);
            foreach (['UPDATE_TEMPLATE', 'UPLOAD_TEMPLATE_VERSION', 'ACTIVATE_TEMPLATE_VERSION'] as $expectedAction) {
                $this->assertTrue(
                    in_array($expectedAction, $actions, true),
                    "Log Audit wajib mencatat {$expectedAction} oleh pelaku 1002. Ditemukan: " . json_encode($actions)
                );
            }

            // 7. Notifikasi dikirim ke Staff TU Jurusan JTIK (911, 1001) & rekan Prodi saudara (1003), tidak ke pelaku (1002) atau jurusan lain (1101)
            $stmtNotif = $this->db->prepare("SELECT user_id FROM notifications WHERE message LIKE :msg");
            $stmtNotif->execute(['msg' => "%{$suffix}%"]);
            $notifiedUsers = array_map('intval', $stmtNotif->fetchAll(PDO::FETCH_COLUMN));
            $this->assertTrue(
                in_array(1001, $notifiedUsers, true)
                    && in_array(911, $notifiedUsers, true)
                    && in_array(1003, $notifiedUsers, true)
                    && !in_array(1002, $notifiedUsers, true)
                    && !in_array(1101, $notifiedUsers, true),
                'Notifikasi pembaruan template jurusan harus dikirim ke Staff TU Jurusan & rekan Prodi se-jurusan (1001, 911, 1003), bukan pelaku (1002) atau jurusan lain (1101). Didapat: ' . json_encode($notifiedUsers)
            );
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description ILIKE :d")->execute(['d' => "%{$suffix}%"]);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            $this->db->prepare("DELETE FROM notifications WHERE message LIKE :msg")->execute(['msg' => "%{$suffix}%"]);
            foreach (array_unique($storedPaths) as $rel) {
                if ($rel !== '') {
                    FileUpload::deleteStoredFile($rel);
                }
            }
            $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $tpl['id']]);
            $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $jtikTypeId]);
            if (is_file($docxV2)) {
                @unlink($docxV2);
            }
        }
    }

    /**
     * Slice 2: Staff TU Program Studi ditolak (403) saat menghapus atau mengubah is_active
     * pada template tingkat jurusan, tetapi tetap memiliki hak kelola penuh (ubah is_active & hapus)
     * pada template milik program studinya sendiri; Staff TU Jurusan tetap penuh pada jurusan & prodi anak.
     */
    public function testStaffTuProdiBlocked403OnJurusanDeleteAndToggleActiveButHasFullControlOnOwnProdiTemplate(): void {
        $suffix = substr(md5((string) microtime(true) . 'destr2'), 0, 6);
        $jtikTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Destr {$suffix}",
            'code'                => "JDST-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $prodiTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis TI Destr {$suffix}",
            'code'                => "PDST-{$suffix}",
            'functional_category' => 'Magang',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 2,
            'workflow_steps'      => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);

        $jtikTpl = $this->insertTempTemplate($jtikTypeId, 1, "TplJTIKDestr_{$suffix}", 1);
        $prodiTpl = $this->insertTempTemplate($prodiTypeId, 2, "TplTIDestr_{$suffix}", 1, 1002);
        $childProdiForJurusan = $this->insertTempTemplate($prodiTypeId, 3, "TplTMDDestr_{$suffix}", 1, 1003);

        try {
            // 1. Staff TU Prodi TI (1002) mencoba delete() template jurusan JTIK -> ditolak 403 & record tetap ada
            $resDelJurusan = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');
PHP, '.tmp_t01_s2_delj_');
            $stillExists = (int) $this->db->query("SELECT COUNT(*) FROM document_templates WHERE id = {$jtikTpl['id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resDelJurusan['stderr'], 'STATUS=403') && $stillExists === 1,
                'Staff TU Program Studi harus ditolak (403) saat menghapus template jurusan induk. Stderr: ' . $resDelJurusan['stderr']
            );

            // 2. Staff TU Prodi TI (1002) mencoba menonaktifkan (is_active = 0) template jurusan JTIK -> ditolak 403 & is_active tetap 1
            $resDeactJurusan = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplJTIKDestr_{$suffix}',
    'document_type_id' => '{$jtikTypeId}',
    'category'         => 'Akademik',
    'description'      => 'Coba nonaktifkan',
    'is_active'        => '0',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');
PHP, '.tmp_t01_s2_deactj_');
            $activeAfterAttempt = (int) $this->db->query("SELECT is_active FROM document_templates WHERE id = {$jtikTpl['id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resDeactJurusan['stderr'], 'STATUS=403') && $activeAfterAttempt === 1,
                'Staff TU Program Studi harus ditolak (403) saat menonaktifkan template jurusan induk. Stderr: ' . $resDeactJurusan['stderr'] . ', is_active=' . $activeAfterAttempt
            );

            // 3. UI /staff/templates menyembunyikan form Hapus pada baris template jurusan untuk Staff TU Prodi TI (1002)
            $resIdxProdi = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => 'TplJTIKDestr_{$suffix}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t01_s2_idxp_');
            $this->assertTrue(
                str_contains($resIdxProdi['stdout'], "TplJTIKDestr_{$suffix}")
                    && !str_contains($resIdxProdi['stdout'], '/staff/templates/' . $jtikTpl['id'] . '/delete'),
                'Halaman /staff/templates tidak boleh menampilkan tombol Hapus untuk Staff TU Prodi pada template jurusan induk.'
            );

            // 4. Staff TU Prodi TI (1002) DAPAT menonaktifkan, mengaktifkan kembali, dan menghapus template milik prodinya sendiri (unit 2)
            $resProdiDeact = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplTIDestr_{$suffix}',
    'document_type_id' => '{$prodiTypeId}',
    'category'         => 'Magang',
    'description'      => 'Nonaktifkan prodi sendiri',
    'is_active'        => '0',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$prodiTpl['id']}');
PHP, '.tmp_t01_s2_pdeact_');
            $prodiActive0 = (int) $this->db->query("SELECT is_active FROM document_templates WHERE id = {$prodiTpl['id']}")->fetchColumn();
            $this->assertTrue(
                !empty(json_decode(trim($resProdiDeact['stdout']), true)['success']) && $prodiActive0 === 0,
                'Staff TU Program Studi harus dapat menonaktifkan template milik prodinya sendiri.'
            );

            $resProdiDel = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), new \\Core\\Response(), '{$prodiTpl['id']}');
PHP, '.tmp_t01_s2_pdel_');
            $prodiCountAfterDel = (int) $this->db->query("SELECT COUNT(*) FROM document_templates WHERE id = {$prodiTpl['id']}")->fetchColumn();
            $this->assertTrue(
                !empty(json_decode(trim($resProdiDel['stdout']), true)['success']) && $prodiCountAfterDel === 0,
                'Staff TU Program Studi harus dapat menghapus template milik prodinya sendiri (termasuk yang nonaktif).'
            );

            // 5. Staff TU Jurusan JTIK (1001) DAPAT menghapus template jurusan sendiri maupun prodi anak (TMD)
            $resJurDelChild = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), new \\Core\\Response(), '{$childProdiForJurusan['id']}');
PHP, '.tmp_t01_s2_jdelc_');
            $childCount = (int) $this->db->query("SELECT COUNT(*) FROM document_templates WHERE id = {$childProdiForJurusan['id']}")->fetchColumn();
            $this->assertTrue(
                !empty(json_decode(trim($resJurDelChild['stdout']), true)['success']) && $childCount === 0,
                'Staff TU Jurusan harus dapat menghapus template prodi anak di bawah jurusannya.'
            );
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description ILIKE :d")->execute(['d' => "%{$suffix}%"]);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$jtikTpl['id']}, {$prodiTpl['id']}, {$childProdiForJurusan['id']})");
            $this->db->exec("DELETE FROM document_types WHERE id IN ({$jtikTypeId}, {$prodiTypeId})");
        }
    }

    /**
     * Slice 3: Penyuntingan template tingkat jurusan mempertahankan academic_unit_id jurusan
     * dan menolak perpindahan document_type_id ke jenis khusus satu program studi (403),
     * sementara menerima jenis berlingkup jurusan terkait atau global.
     */
    public function testEditingJurusanTemplateLocksDocumentTypeToJurusanOrGlobalAndPreservesUnitOwnership(): void {
        $suffix = substr(md5((string) microtime(true) . 'dtlock3'), 0, 6);
        $jtikTypeA = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Lock A {$suffix}",
            'code'                => "JLKA-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $jtikTypeB = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Lock B {$suffix}",
            'code'                => "JLKB-{$suffix}",
            'functional_category' => 'Kegiatan',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $stmtGlobalDt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'jurusan', NULL, 1, 'Jenis global uji', 1
            ) RETURNING id
        ");
        $stmtGlobalDt->execute(['name' => "Jenis Global Lock {$suffix}", 'code' => "GLBK-{$suffix}"]);
        $globalType = (int) $stmtGlobalDt->fetchColumn();
        $prodiTypeTI = $this->docTypeModel->createType([
            'name'                => "Jenis Prodi TI Lock {$suffix}",
            'code'                => "PLKT-{$suffix}",
            'functional_category' => 'Magang',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 2,
            'workflow_steps'      => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);

        $jtikTpl = $this->insertTempTemplate($jtikTypeA, 1, "TplLockJTIK_{$suffix}");

        try {
            // 1. Staff TU Prodi TI (1002) mencoba memindahkan template jurusan ke jenis khusus Prodi TI -> DITOLAK 403
            $resProdiMove = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplLockJTIK_{$suffix}',
    'document_type_id' => '{$prodiTypeTI}',
    'category'         => 'Magang',
    'description'      => 'Coba pindah ke prodi',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');
PHP, '.tmp_t01_s3_pmove_');
            $dtAfterProdiMove = (int) $this->db->query("SELECT document_type_id FROM document_templates WHERE id = {$jtikTpl['id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resProdiMove['stderr'], 'STATUS=403') && $dtAfterProdiMove === $jtikTypeA,
                'Perpindahan Jenis Dokumen template jurusan ke jenis khusus Prodi oleh Staff TU Prodi wajib ditolak (403). Stderr: ' . $resProdiMove['stderr'] . ', dt=' . $dtAfterProdiMove
            );

            // 2. Staff TU Jurusan JTIK (1001) juga ditolak saat memindahkan template jurusan ke jenis khusus Prodi TI
            $resJurMove = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplLockJTIK_{$suffix}',
    'document_type_id' => '{$prodiTypeTI}',
    'category'         => 'Magang',
    'description'      => 'Coba pindah ke prodi oleh jurusan',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
    echo json_encode(['danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');
PHP, '.tmp_t01_s3_jmove_');
            $dtAfterJurMove = (int) $this->db->query("SELECT document_type_id FROM document_templates WHERE id = {$jtikTpl['id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resJurMove['stderr'], 'STATUS=403') && $dtAfterJurMove === $jtikTypeA,
                'Perpindahan Jenis Dokumen template jurusan ke jenis khusus Prodi oleh Staff TU Jurusan juga wajib ditolak (403). Stderr: ' . $resJurMove['stderr']
            );

            // 3. Perpindahan ke Jenis Dokumen jurusan lain dalam jurusan yang sama (jtikTypeB) -> BERHASIL & unit tetap 1
            $resMoveJurB = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplLockJTIK_{$suffix}',
    'document_type_id' => '{$jtikTypeB}',
    'category'         => 'Kegiatan',
    'description'      => 'Pindah ke jenis jurusan JTIK lain',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$jtikTpl['id']}');
PHP, '.tmp_t01_s3_okb_');
            $rowB = $this->db->query("SELECT document_type_id, academic_unit_id FROM document_templates WHERE id = {$jtikTpl['id']}")->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(
                (int) ($rowB['document_type_id'] ?? 0) === $jtikTypeB && (int) ($rowB['academic_unit_id'] ?? 0) === 1,
                'Template jurusan harus boleh memakai jenis dokumen lain milik jurusan terkait dengan academic_unit_id tetap 1. Output: ' . $resMoveJurB['stdout']
            );

            // 4. Perpindahan ke Jenis Dokumen global (NULL) -> BERHASIL & unit tetap 1
            $resMoveGlobal = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplLockJTIK_{$suffix}',
    'document_type_id' => '{$globalType}',
    'category'         => 'Umum',
    'description'      => 'Pindah ke jenis global',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$jtikTpl['id']}');
PHP, '.tmp_t01_s3_okg_');
            $rowG = $this->db->query("SELECT document_type_id, academic_unit_id FROM document_templates WHERE id = {$jtikTpl['id']}")->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(
                (int) ($rowG['document_type_id'] ?? 0) === $globalType && (int) ($rowG['academic_unit_id'] ?? 0) === 1,
                'Template jurusan harus boleh memakai jenis dokumen global (NULL) dengan academic_unit_id tetap 1. Output: ' . $resMoveGlobal['stdout']
            );
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description ILIKE :d")->execute(['d' => "%{$suffix}%"]);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            $this->db->exec("DELETE FROM document_templates WHERE id = {$jtikTpl['id']}");
            $this->db->exec("DELETE FROM document_types WHERE id IN ({$jtikTypeA}, {$jtikTypeB}, {$globalType}, {$prodiTypeTI})");
        }
    }

    /**
     * Slice 6: Template berstatus Nonaktif (is_active = 0) tetap tampil pada /staff/templates
     * dengan badge Nonaktif dan dapat dikelola/diaktifkan kembali lewat endpoint manajemen
     * (versions, update, uploadVersion, activateVersion, delete), sementara katalog Mahasiswa
     * tetap menyembunyikannya. Baris data Staff TU juga menyediakan unit_scope_label dan flag izin terpisah.
     */
    public function testInactiveTemplatesVisibleAndManageableInStaffTemplatesButHiddenForStudentsAndRowMetadataComplete(): void {
        $suffix = substr(md5((string) microtime(true) . 'inact6'), 0, 6);
        $jtikTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Inact {$suffix}",
            'code'                => "JINA-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);

        $inactiveJtik = $this->insertTempTemplate($jtikTypeId, 1, "TplInactJTIK_{$suffix}", 0, 1001);
        $activeProdi = $this->insertTempTemplate($jtikTypeId, 2, "TplActTI_{$suffix}", 1, 1002);
        $globalTpl = $this->insertTempTemplate($jtikTypeId, null, "TplGlobalMeta_{$suffix}", 1, 900);

        try {
            // 1. /staff/templates menampilkan template nonaktif beserta badge Nonaktif bagi Staff TU Jurusan (1001) & Prodi (1002)
            $resIdxJur = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => 'TplInactJTIK_{$suffix}'];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t01_s6_idxj_');
            $this->assertTrue(
                str_contains($resIdxJur['stdout'], "TplInactJTIK_{$suffix}")
                    && str_contains($resIdxJur['stdout'], 'Nonaktif'),
                'Daftar /staff/templates harus menampilkan template berstatus Nonaktif (is_active = 0) beserta badge Nonaktif.'
            );

            // 2. Katalog Mahasiswa (getTemplatesForUser) & detail Mahasiswa (getDetailsById) TETAP menyembunyikan template nonaktif
            $studentList = $this->templateModel->getTemplatesForUser(2, "TplInactJTIK_{$suffix}");
            $this->assertTrue(
                $studentList === [],
                'Katalog Mahasiswa (getTemplatesForUser) tidak boleh menampilkan template berstatus Nonaktif.'
            );
            $this->assertTrue(
                $this->templateModel->getDetailsById($inactiveJtik['id'], 2) === null,
                'Detail template Mahasiswa tidak boleh memuat template berstatus Nonaktif.'
            );

            // 3. Endpoint versions() & update() mendukung template nonaktif:
            //    - Staff TU Prodi TI (1002) dapat membuka Riwayat Versi template nonaktif jurusan, tapi ditolak 403 saat mencoba mengaktifkannya (is_active = 1)
            $resVerInact = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->versions(new \\Core\\Request(), new \\Core\\Response(), '{$inactiveJtik['id']}');
PHP, '.tmp_t01_s6_ver_');
            $this->assertTrue(
                str_contains($resVerInact['stdout'], "TplInactJTIK_{$suffix}"),
                'Endpoint versions() harus dapat membuka halaman Riwayat Versi untuk template berstatus Nonaktif.'
            );

            $resProdiReactivate = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplInactJTIK_{$suffix}',
    'document_type_id' => '{$jtikTypeId}',
    'category'         => 'Akademik',
    'description'      => 'Coba aktifkan kembali oleh prodi',
    'is_active'        => '1',
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$inactiveJtik['id']}');
PHP, '.tmp_t01_s6_preact_');
            $stillInactive = (int) $this->db->query("SELECT is_active FROM document_templates WHERE id = {$inactiveJtik['id']}")->fetchColumn();
            $this->assertTrue(
                str_contains($resProdiReactivate['stderr'], 'STATUS=403') && $stillInactive === 0,
                'Staff TU Program Studi harus ditolak (403) saat mencoba mengaktifkan kembali template jurusan nonaktif.'
            );

            //    - Staff TU Jurusan JTIK (1001) DAPAT mengaktifkan kembali template nonaktif via update()
            $resJurReactivate = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => 'TplInactJTIK_{$suffix}',
    'document_type_id' => '{$jtikTypeId}',
    'category'         => 'Akademik',
    'description'      => 'Diaktifkan kembali oleh jurusan',
    'is_active'        => '1',
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), new \\Core\\Response(), '{$inactiveJtik['id']}');
PHP, '.tmp_t01_s6_jreact_');
            $reactivated = (int) $this->db->query("SELECT is_active FROM document_templates WHERE id = {$inactiveJtik['id']}")->fetchColumn();
            $this->assertTrue(
                !empty(json_decode(trim($resJurReactivate['stdout']), true)['success']) && $reactivated === 1,
                'Staff TU Jurusan harus dapat mengaktifkan kembali template nonaktif via update().'
            );

            // 4. Metadata unit_scope_label & pemisahan flag izin (can_edit/can_manage vs can_delete/can_toggle_active)
            $prodiRows = $this->templateModel->getStaffTemplates($suffix, null, 2, false);
            $byIdProdi = [];
            foreach ($prodiRows as $row) {
                $byIdProdi[(int) $row['id']] = $row;
            }
            $this->assertTrue(
                isset($byIdProdi[$inactiveJtik['id']], $byIdProdi[$activeProdi['id']], $byIdProdi[$globalTpl['id']]),
                'getStaffTemplates() untuk Prodi TI harus memuat template jurusan induk, prodi sendiri, dan global.'
            );
            $rowJ = $byIdProdi[$inactiveJtik['id']];
            $rowP = $byIdProdi[$activeProdi['id']];
            $rowG = $byIdProdi[$globalTpl['id']];

            $this->assertTrue(
                str_contains((string) ($rowJ['unit_scope_label'] ?? ''), 'Jurusan')
                    && ($rowJ['can_edit'] ?? false) === true
                    && ($rowJ['can_manage'] ?? false) === true
                    && ($rowJ['can_delete'] ?? true) === false
                    && ($rowJ['can_toggle_active'] ?? true) === false,
                'Baris template jurusan bagi Staff TU Prodi harus berlabel Jurusan dengan can_edit=true, can_delete=false, can_toggle_active=false. Didapat: ' . json_encode($rowJ)
            );
            $this->assertTrue(
                str_contains((string) ($rowP['unit_scope_label'] ?? ''), 'Teknik Informatika')
                    && ($rowP['can_edit'] ?? false) === true
                    && ($rowP['can_delete'] ?? false) === true
                    && ($rowP['can_toggle_active'] ?? false) === true,
                'Baris template prodi sendiri bagi Staff TU Prodi harus berlabel Prodi Teknik Informatika dengan seluruh flag izin true. Didapat: ' . json_encode($rowP)
            );
            $this->assertTrue(
                ($rowG['unit_scope_label'] ?? '') === 'Global'
                    && ($rowG['can_edit'] ?? true) === false
                    && ($rowG['can_delete'] ?? true) === false
                    && ($rowG['can_toggle_active'] ?? true) === false,
                'Baris template global harus berlabel Global dengan seluruh flag izin false. Didapat: ' . json_encode($rowG)
            );

            // Verifikasi Staff TU Keuangan: seluruh flag izin false
            $keuRows = $this->templateModel->getStaffTemplates($suffix, null, 1, true);
            foreach ($keuRows as $kr) {
                $this->assertTrue(
                    ($kr['can_edit'] ?? true) === false
                        && ($kr['can_manage'] ?? true) === false
                        && ($kr['can_delete'] ?? true) === false
                        && ($kr['can_toggle_active'] ?? true) === false,
                    'Seluruh flag mutasi untuk Staff TU Keuangan wajib false.'
                );
            }
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description ILIKE :d")->execute(['d' => "%{$suffix}%"]);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$inactiveJtik['id']}, {$activeProdi['id']}, {$globalTpl['id']})");
            $this->db->exec("DELETE FROM document_types WHERE id = {$jtikTypeId}");
        }
    }

    /**
     * Slice 4: Pembuatan template baru (+ Tambah Template) oleh Staff TU Program Studi otomatis
     * tercatat pada Unit Akademik program studinya sendiri (unit 2), serta isolasi terhadap prodi
     * saudara (TMD unit 3) dan jurusan lain (JTM unit 101) ditolak 403.
     */
    public function testUploadByProdiBindsToOwnUnitAndIsolatesSiblingProdiAndOtherJurusan(): void {
        $suffix = substr(md5((string) microtime(true) . 'iso4'), 0, 6);
        $jtikTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK Iso {$suffix}",
            'code'                => "JISO-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $tmdTpl = $this->insertTempTemplate($jtikTypeId, 3, "TplIsoTMD_{$suffix}", 1, 1003);
        $jtmTpl = $this->insertTempTemplate($jtikTypeId, 101, "TplIsoJTM_{$suffix}", 1, 1101);
        $docxPath = $this->createTempDocx('Nomor {{nomor_surat}} penanda {{ttd_1}} {{qr_verifikasi}}');
        $createdTplId = 0;
        $storedPath = '';

        try {
            // 1. Upload template baru oleh Staff TU Prodi TI (1002) meski memilih Jenis Dokumen tingkat jurusan JTIK -> tetap tercatat pada unit 2 (TI)
            $docxExport = var_export($docxPath, true);
            $docxSize = (int) filesize($docxPath);
            $newTplName = "TplBaruProdiTI_{$suffix}";
            $resUpload = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = [
    'name'             => '{$newTplName}',
    'document_type_id' => '{$jtikTypeId}',
    'category'         => 'Akademik',
    'notes'            => 'Template lokal prodi TI',
];
\$_FILES = [
    'template_file' => [
        'name'     => 'prodi-baru.docx',
        'type'     => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'tmp_name' => {$docxExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => {$docxSize},
    ],
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
(new \\App\\Controllers\\Staff\\TemplateController())->upload(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t01_s4_up_');
            $outUp = json_decode(trim($resUpload['stdout']), true) ?: [];
            $this->assertTrue(
                !empty($outUp['success']),
                'Staff TU Program Studi harus dapat mengunggah template baru. Output: ' . $resUpload['stdout']
            );

            $stmtFind = $this->db->prepare('SELECT id, academic_unit_id, file_path FROM document_templates WHERE name = :name ORDER BY id DESC LIMIT 1');
            $stmtFind->execute(['name' => $newTplName]);
            $createdRow = $stmtFind->fetch(PDO::FETCH_ASSOC);
            $createdTplId = (int) ($createdRow['id'] ?? 0);
            $storedPath = (string) ($createdRow['file_path'] ?? '');
            $this->assertTrue(
                $createdTplId > 0 && (int) ($createdRow['academic_unit_id'] ?? 0) === 2,
                'Template baru yang dibuat Staff TU Prodi TI wajib otomatis ber-academic_unit_id = 2 (Prodi TI), bukan 1 (Jurusan). Didapat: ' . json_encode($createdRow)
            );

            // 2. Isolasi: Staff TU Prodi TI (1002) ditolak 403 saat update/delete template prodi saudara (TMD) & jurusan lain (JTM)
            foreach (['TMD' => $tmdTpl['id'], 'JTM' => $jtmTpl['id']] as $label => $targetId) {
                $resIsoUpd = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['name' => 'CobaUbah{$label}', 'document_type_id' => '{$jtikTypeId}', 'category' => 'Akademik'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
(new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$targetId}');
PHP, '.tmp_t01_s4_iso_u_');
                $this->assertTrue(
                    str_contains($resIsoUpd['stderr'], 'STATUS=403'),
                    "Staff TU Prodi TI harus ditolak (403) saat update template {$label}. Stderr: " . $resIsoUpd['stderr']
                );

                $resIsoDel = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), \$resp, '{$targetId}');
PHP, '.tmp_t01_s4_iso_d_');
                $this->assertTrue(
                    str_contains($resIsoDel['stderr'], 'STATUS=403'),
                    "Staff TU Prodi TI harus ditolak (403) saat delete template {$label}. Stderr: " . $resIsoDel['stderr']
                );
            }
        } finally {
            $this->db->beginTransaction();
            try {
                $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                $this->db->prepare("DELETE FROM audit_logs WHERE description ILIKE :d")->execute(['d' => "%{$suffix}%"]);
                $this->db->commit();
            } catch (Throwable $cleanupErr) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }
            if ($createdTplId > 0) {
                $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $createdTplId]);
            }
            if ($storedPath !== '') {
                FileUpload::deleteStoredFile($storedPath);
            }
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$tmdTpl['id']}, {$jtmTpl['id']})");
            $this->db->exec("DELETE FROM document_types WHERE id = {$jtikTypeId}");
            if (is_file($docxPath)) {
                @unlink($docxPath);
            }
        }
    }

    /**
     * Slice 5: Staff TU Keuangan (ADR-0018, user 912) dan Template Dokumen global (academic_unit_id IS NULL)
     * tetap read-only penuh (UI tanpa aksi mutasi & seluruh endpoint mutasi menolak 403).
     */
    public function testStaffTuKeuanganAndGlobalTemplatesRemainStrictlyReadOnly(): void {
        $suffix = substr(md5((string) microtime(true) . 'ro5'), 0, 6);
        $jtikTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis JTIK RO {$suffix}",
            'code'                => "JRO-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $jtikTpl = $this->insertTempTemplate($jtikTypeId, 1, "TplKeuTarget_{$suffix}", 1, 1001);
        $globalTpl = $this->insertTempTemplate($jtikTypeId, null, "TplGlobalRO_{$suffix}", 1, 900);

        try {
            // 1. Staff TU Keuangan (912) ditolak 403 pada update & delete (melengkapi upload/uploadVersion/activateVersion di Issue03)
            foreach (['update', 'delete'] as $action) {
                $call = $action === 'update'
                    ? "\$_POST = ['name' => 'Ubah Keu', 'document_type_id' => '{$jtikTypeId}', 'category' => 'Akademik']; (new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');"
                    : "(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), \$resp, '{$jtikTpl['id']}');";
                $resKeu = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 912);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
{$call}
PHP, '.tmp_t01_s5_keu_');
                $this->assertTrue(
                    str_contains($resKeu['stderr'], 'STATUS=403'),
                    "Staff TU Keuangan wajib ditolak 403 pada {$action}(). Stderr: " . $resKeu['stderr']
                );
            }

            // 2. Template Global (academic_unit_id IS NULL) ditolak 403 pada update, uploadVersion, activateVersion, delete
            //    untuk Staff TU Jurusan (1001) maupun Staff TU Prodi (1002), dan versions() menyembunyikan tombol mutasi
            foreach ([1001 => 'Jurusan', 1002 => 'Prodi'] as $uid => $roleLabel) {
                $resVerG = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->versions(new \\Core\\Request(), new \\Core\\Response(), '{$globalTpl['id']}');
PHP, '.tmp_t01_s5_verg_');
                $this->assertTrue(
                    !str_contains($resVerG['stdout'], 'id="btn-open-upload-version-page"'),
                    "Halaman Riwayat Versi template global tidak boleh menampilkan tombol Unggah Versi Baru bagi Staff TU {$roleLabel}."
                );

                foreach (['update', 'uploadVersion', 'activateVersion', 'delete'] as $action) {
                    $call = match ($action) {
                        'update' => "\$_POST = ['name' => 'Hack Global', 'document_type_id' => '{$jtikTypeId}', 'category' => 'Akademik']; (new \\App\\Controllers\\Staff\\TemplateController())->update(new \\Core\\Request(), \$resp, '{$globalTpl['id']}');",
                        'uploadVersion' => "\$_POST = ['change_notes' => 'Hack']; (new \\App\\Controllers\\Staff\\TemplateController())->uploadVersion(new \\Core\\Request(), \$resp, '{$globalTpl['id']}');",
                        'activateVersion' => "(new \\App\\Controllers\\Staff\\TemplateController())->activateVersion(new \\Core\\Request(), \$resp, '{$globalTpl['id']}', '{$globalTpl['v1_id']}');",
                        'delete' => "(new \\App\\Controllers\\Staff\\TemplateController())->delete(new \\Core\\Request(), \$resp, '{$globalTpl['id']}');",
                    };
                    $resG = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', {$uid});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'STATUS=' . \$resp->getStatusCode() . "\\n");
});
{$call}
PHP, '.tmp_t01_s5_g_');
                    $this->assertTrue(
                        str_contains($resG['stderr'], 'STATUS=403'),
                        "Template global wajib menolak {$action}() dengan 403 bagi Staff TU {$roleLabel}. Stderr: " . $resG['stderr']
                    );
                }
            }
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$jtikTpl['id']}, {$globalTpl['id']})");
            $this->db->exec("DELETE FROM document_types WHERE id = {$jtikTypeId}");
        }
    }

    /**
     * Slice 7: Data seed template bersama tingkat jurusan JTIK (id 6-10 beserta versi perdananya)
     * pada database/seeds.sql dan database/seeds_master.sql mencatat uploaded_by = 1001
     * (Staff TU Jurusan JTIK, bukan user 2 Admin Prodi TI).
     */
    public function testSeededJtikTemplatesAssignStaffTuJurusanAsUploader(): void {
        // 1. Verifikasi akun user_id 1001 adalah Staff TU Jurusan JTIK aktif (academic_unit_id = 1, type = jurusan)
        $staffRow = $this->db->query("
            SELECT u.role, u.is_active, st.academic_unit_id, st.service_category, au.type AS unit_type
            FROM users u
            JOIN staff st ON st.user_id = u.id
            JOIN academic_units au ON au.id = st.academic_unit_id
            WHERE u.id = 1001
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(
            is_array($staffRow)
                && ($staffRow['role'] ?? '') === 'staff_tu'
                && (int) ($staffRow['is_active'] ?? 0) === 1
                && (int) ($staffRow['academic_unit_id'] ?? 0) === 1
                && strtolower((string) ($staffRow['unit_type'] ?? '')) === 'jurusan',
            'Akun user_id 1001 harus merupakan Staff TU Jurusan JTIK aktif.'
        );

        // 2. Verifikasi seeds.sql dan seeds_master.sql memakai uploaded_by = 1001 untuk template & versi id 6-10
        foreach (['database/seeds.sql', 'database/seeds_master.sql'] as $seedRel) {
            $sql = file_get_contents(BASE_PATH . '/' . $seedRel) ?: '';
            $this->assertTrue($sql !== '', "File {$seedRel} harus dapat dibaca.");

            $this->assertTrue(
                preg_match('/INSERT\s+INTO\s+document_templates\b([^;]+);/i', $sql, $mTpl) === 1,
                "Statement INSERT INTO document_templates harus ada di {$seedRel}."
            );
            $this->assertTrue(
                preg_match('/INSERT\s+INTO\s+document_template_versions\b([^;]+);/i', $sql, $mVer) === 1,
                "Statement INSERT INTO document_template_versions harus ada di {$seedRel}."
            );

            for ($id = 6; $id <= 10; $id++) {
                $this->assertTrue(
                    preg_match('/\(\s*' . $id . '\s*,\s*\d+\s*,\s*1\s*,[^\n]+,\s*1\s*,\s*1001\s*,\s*1\s*\)/', $mTpl[1]) === 1,
                    "{$seedRel}: document_templates id {$id} (tingkat jurusan JTIK) harus memiliki uploaded_by = 1001."
                );
                $this->assertTrue(
                    preg_match('/\(\s*' . $id . '\s*,\s*' . $id . '\s*,[^\n]+,\s*1\s*,\s*1001\s*,\s*\'2026-/', $mVer[1]) === 1,
                    "{$seedRel}: document_template_versions id {$id} (tingkat jurusan JTIK) harus memiliki uploaded_by = 1001."
                );
            }

            $this->assertTrue(
                str_contains($mVer[1], 'uploaded_by = EXCLUDED.uploaded_by'),
                "{$seedRel}: ON CONFLICT document_template_versions harus memperbarui uploaded_by = EXCLUDED.uploaded_by."
            );
        }
    }
}
