<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use Core\Database;
use DOMDocument;
use DOMElement;
use DOMXPath;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';

/**
 * Pengujian Tiket 02:
 * Perampingan kolom TEMPLATE, kolom AKSI (Unduh, ikon Preview, menu dropdown ⋮),
 * Modal Edit Info (filter Jenis Dokumen tingkat jurusan & penguncian toggle Aktif/Nonaktif),
 * serta CSS floating dropdown dan responsivitas mobile.
 */
class StaffTemplatesUiRedesignTest {
    private PDO $db;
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
        $this->docTypeModel = new DocumentType();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testTemplateColumnIsStreamlinedWithUnitScopeAndInactiveBadgeWithoutFilenameOrPreviewPdfBadge',
            'testActionColumnRendersUnduhIconOnlyPreviewAndRoleScopedKebabMenu',
            'testEditInfoModalCarriesUnitMetadataForDocTypeFilteringAndActiveToggleLock',
            'testFloatingKebabCssResponsiveAndClientSideDropdownAndModalInteractions',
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
     * @return array{id: int, v1_id: int}
     */
    private function insertTempTemplate(
        int $docTypeId,
        ?int $unitId,
        string $name,
        int $isActive = 1,
        bool $withPreviewPdf = true,
        string $fileName = 'berkas_rahasia_v1.docx'
    ): array {
        $previewPath = $withPreviewPdf ? 'storage/templates/template_surat_aktif_jtik.pdf' : null;
        $stmt = $this->db->prepare("
            INSERT INTO document_templates (
                document_type_id, academic_unit_id, name, category_label, description, file_path,
                preview_pdf_path, version, uploaded_by, is_active, created_at, updated_at
            ) VALUES (
                :dt_id, :unit_id, :name, 'Akademik', 'Template uji UI Tiket 02',
                'storage/templates/template_surat_aktif_jtik.docx',
                :preview_path,
                1, 1001, :is_active, NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute([
            'dt_id'        => $docTypeId,
            'unit_id'      => $unitId,
            'name'         => $name,
            'preview_path' => $previewPath,
            'is_active'    => $isActive,
        ]);
        $tplId = (int) $stmt->fetchColumn();

        $stmtV = $this->db->prepare("
            INSERT INTO document_template_versions (
                template_id, version_string, version_number, file_path, preview_pdf_path, file_name,
                file_size_kb, change_notes, system_placeholders, is_active, uploaded_by, created_at
            ) VALUES (
                :tid, 'v1.0', 1, 'storage/templates/template_surat_aktif_jtik.docx',
                :preview_path, :file_name,
                12, 'Rilis awal uji UI', :sp, 1, 1001, NOW()
            ) RETURNING id
        ");
        $stmtV->execute([
            'tid'          => $tplId,
            'preview_path' => $previewPath,
            'file_name'    => $fileName,
            'sp'           => json_encode(['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}']),
        ]);
        $v1Id = (int) $stmtV->fetchColumn();

        return ['id' => $tplId, 'v1_id' => $v1Id];
    }

    private function renderStaffTemplatesIndex(int $userId, string $search): string {
        $searchExport = var_export($search, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => {$searchExport}];
\\App\\Helpers\\Session::set('user_id', {$userId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
(new \\App\\Controllers\\Staff\\TemplateController())->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_t02_idx_');

        $this->assertTrue(
            $res['code'] === 0,
            'TemplateController::index() gagal dijalankan. Stderr: ' . $res['stderr']
        );
        return $res['stdout'];
    }

    private function createXPath(string $html): DOMXPath {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        return new DOMXPath($dom);
    }

    private function findTemplateRow(DOMXPath $xp, string $templateName): ?DOMElement {
        $rows = $xp->query("//table[contains(@class,'staff-templates-table')]/tbody/tr");
        if ($rows === false) {
            return null;
        }
        foreach ($rows as $row) {
            if ($row instanceof DOMElement && str_contains($row->textContent, $templateName)) {
                return $row;
            }
        }
        return null;
    }

    /**
     * Slice 1: Kolom TEMPLATE hanya menampilkan ikon dokumen, judul (tautan ke Riwayat Versi),
     * badge kategori, badge cakupan unit (Prodi / Jurusan / Global), dan badge Nonaktif (bila nonaktif);
     * tidak merender nama file .docx mentah maupun badge Preview PDF;
     * kolom VERSI, PENANDA, dan DIPERBARUI tetap terpisah.
     */
    public function testTemplateColumnIsStreamlinedWithUnitScopeAndInactiveBadgeWithoutFilenameOrPreviewPdfBadge(): void {
        $suffix = substr(md5((string) microtime(true) . 'ui01'), 0, 6);
        $marker = "UIT02S1_{$suffix}";
        $docTypeId = (int) $this->db->query(
            "SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1"
        )->fetchColumn();

        $prodiTpl = $this->insertTempTemplate($docTypeId, 2, "{$marker}_ProdiAktif", 1, true, "raw_prodi_{$suffix}.docx");
        $jurusanTpl = $this->insertTempTemplate($docTypeId, 1, "{$marker}_JurusanNonaktif", 0, true, "raw_jurusan_{$suffix}.docx");
        $globalTpl = $this->insertTempTemplate($docTypeId, null, "{$marker}_GlobalAktif", 1, true, "raw_global_{$suffix}.docx");

        try {
            $html = $this->renderStaffTemplatesIndex(1001, $marker);
            $xp = $this->createXPath($html);

            // Pastikan 5 header kolom tetap terpisah: TEMPLATE, VERSI, PENANDA, DIPERBARUI, AKSI
            $headers = [];
            $thNodes = $xp->query("//table[contains(@class,'staff-templates-table')]/thead//th");
            if ($thNodes !== false) {
                foreach ($thNodes as $th) {
                    $headers[] = trim($th->textContent);
                }
            }
            $this->assertTrue(
                $headers === ['TEMPLATE', 'VERSI', 'PENANDA', 'DIPERBARUI', 'AKSI'],
                'Header tabel /staff/templates harus tetap 5 kolom terpisah: TEMPLATE, VERSI, PENANDA, DIPERBARUI, AKSI. Didapat: ' . json_encode($headers)
            );

            // 1. Baris Prodi aktif
            $rowProdi = $this->findTemplateRow($xp, "{$marker}_ProdiAktif");
            $this->assertTrue($rowProdi !== null, 'Baris template Prodi aktif harus tampil di tabel.');
            $prodiCells = $xp->query('./td', $rowProdi);
            $this->assertTrue($prodiCells !== false && $prodiCells->length === 5, 'Setiap baris harus memiliki 5 kolom terpisah.');
            $prodiCol1 = $prodiCells->item(0);
            $prodiCol1Text = $prodiCol1 ? $prodiCol1->textContent : '';
            $prodiCol1Html = $prodiCol1 ? ($prodiCol1->ownerDocument->saveHTML($prodiCol1) ?: '') : '';

            $this->assertTrue(
                str_contains($prodiCol1Html, '/staff/templates/' . $prodiTpl['id'] . '/versions')
                    && str_contains($prodiCol1Html, 'staff-doc-icon-box'),
                'Kolom TEMPLATE harus merender ikon dokumen dan tautan judul ke /staff/templates/{id}/versions.'
            );
            $this->assertTrue(
                str_contains($prodiCol1Text, 'Akademik') && str_contains($prodiCol1Text, 'Prodi '),
                'Kolom TEMPLATE baris Prodi harus menampilkan badge kategori dan badge cakupan unit Prodi. Teks: ' . trim($prodiCol1Text)
            );
            $this->assertTrue(
                !str_contains($prodiCol1Text, "raw_prodi_{$suffix}.docx") && !str_contains($prodiCol1Html, 'staff-template-filename'),
                'Kolom TEMPLATE tidak boleh merender nama berkas .docx mentah.'
            );
            $this->assertTrue(
                !str_contains($prodiCol1Text, 'Preview PDF'),
                'Kolom TEMPLATE tidak boleh lagi merender badge hijau "Preview PDF".'
            );
            $this->assertTrue(
                !str_contains($prodiCol1Text, 'Nonaktif'),
                'Template aktif tidak boleh menampilkan badge Nonaktif.'
            );

            // 2. Baris Jurusan nonaktif
            $rowJurusan = $this->findTemplateRow($xp, "{$marker}_JurusanNonaktif");
            $this->assertTrue($rowJurusan !== null, 'Baris template Jurusan nonaktif harus tampil di tabel.');
            $jurCol1 = $xp->query('./td', $rowJurusan)->item(0);
            $jurCol1Text = $jurCol1 ? $jurCol1->textContent : '';
            $this->assertTrue(
                str_contains($jurCol1Text, 'Jurusan ') && str_contains($jurCol1Text, 'Nonaktif'),
                'Baris template Jurusan nonaktif harus menampilkan badge Jurusan dan badge Nonaktif. Teks: ' . trim($jurCol1Text)
            );
            $this->assertTrue(
                !str_contains($jurCol1Text, "raw_jurusan_{$suffix}.docx") && !str_contains($jurCol1Text, 'Preview PDF'),
                'Baris template Jurusan tidak boleh menampilkan nama file .docx mentah atau badge Preview PDF.'
            );

            // 3. Baris Global aktif
            $rowGlobal = $this->findTemplateRow($xp, "{$marker}_GlobalAktif");
            $this->assertTrue($rowGlobal !== null, 'Baris template Global aktif harus tampil di tabel.');
            $globCol1 = $xp->query('./td', $rowGlobal)->item(0);
            $globCol1Text = $globCol1 ? $globCol1->textContent : '';
            $this->assertTrue(
                str_contains($globCol1Text, 'Global'),
                'Baris template Global harus menampilkan badge cakupan unit Global. Teks: ' . trim($globCol1Text)
            );
            $this->assertTrue(
                !str_contains($globCol1Text, "raw_global_{$suffix}.docx") && !str_contains($globCol1Text, 'Preview PDF'),
                'Baris template Global tidak boleh menampilkan nama file .docx mentah atau badge Preview PDF.'
            );
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$prodiTpl['id']}, {$jurusanTpl['id']}, {$globalTpl['id']})");
        }
    }

    /**
     * Slice 2: Kolom AKSI hanya merender tombol Unduh (.btn-unduh-teal), tombol ikon Preview
     * (tanpa teks panjang, hanya jika can_preview_inline = true, dengan title & aria-label),
     * dan tombol dropdown ⋮ dengan isi menu dinamis sesuai matriks hak akses peran & cakupan unit.
     */
    public function testActionColumnRendersUnduhIconOnlyPreviewAndRoleScopedKebabMenu(): void {
        $suffix = substr(md5((string) microtime(true) . 'ui02'), 0, 6);
        $marker = "UIT02S2_{$suffix}";
        $docTypeId = (int) $this->db->query(
            "SELECT id FROM document_types WHERE category = 'pejabat' AND is_active = 1 ORDER BY id ASC LIMIT 1"
        )->fetchColumn();

        // Prodi TI (unit 2) dengan preview PDF
        $prodiTpl = $this->insertTempTemplate($docTypeId, 2, "{$marker}_ProdiWithPdf", 1, true);
        // Jurusan JTIK (unit 1) TANPA preview PDF
        $jurusanNoPdfTpl = $this->insertTempTemplate($docTypeId, 1, "{$marker}_JurusanNoPdf", 1, false);
        // Global (NULL) dengan preview PDF
        $globalTpl = $this->insertTempTemplate($docTypeId, null, "{$marker}_Global", 1, true);

        try {
            // A. Staff TU Program Studi TI (user 1002)
            $htmlProdi = $this->renderStaffTemplatesIndex(1002, $marker);
            $xpProdi = $this->createXPath($htmlProdi);

            // A1. Own Prodi template (can_edit=true, can_delete=true, can_preview_inline=true)
            $rowOwn = $this->findTemplateRow($xpProdi, "{$marker}_ProdiWithPdf");
            $this->assertTrue($rowOwn !== null, 'Staff TU Prodi harus melihat template prodinya.');
            $ownAksiTd = $xpProdi->query('./td', $rowOwn)->item(4);
            $this->assertTrue($ownAksiTd instanceof DOMElement, 'Sel AKSI harus ada.');

            // Tidak ada tombol horizontal lama (.btn-unggah-outline) pada kolom AKSI
            $this->assertTrue(
                $xpProdi->query(".//*[contains(@class,'btn-unggah-outline')]", $ownAksiTd)->length === 0,
                'Kolom AKSI tidak boleh lagi merender tombol horizontal .btn-unggah-outline di luar menu kebab.'
            );
            // Unduh button
            $unduhNodes = $xpProdi->query(".//a[contains(@class,'btn-unduh-teal')]", $ownAksiTd);
            $this->assertTrue(
                $unduhNodes->length === 1 && str_contains((string) $unduhNodes->item(0)->getAttribute('href'), '/staff/templates/' . $prodiTpl['id'] . '/download'),
                'Kolom AKSI harus memiliki 1 tombol primer Unduh (.btn-unduh-teal).'
            );
            // Preview icon-only button (no visible text, has title & aria-label)
            $previewNodes = $xpProdi->query(".//a[contains(@href,'/staff/templates/{$prodiTpl['id']}/preview')]", $ownAksiTd);
            $this->assertTrue($previewNodes->length === 1, 'Baris dengan preview PDF harus menampilkan 1 tombol ikon Preview.');
            /** @var DOMElement $previewBtn */
            $previewBtn = $previewNodes->item(0);
            $this->assertTrue(
                trim($previewBtn->textContent) === ''
                    && trim($previewBtn->getAttribute('title')) !== ''
                    && trim($previewBtn->getAttribute('aria-label')) !== '',
                'Tombol Preview harus berupa tombol ikon tanpa teks panjang dengan atribut title dan aria-label. Teks: "' . trim($previewBtn->textContent) . '"'
            );
            // Kebab button & floating menu panel
            $kebabBtns = $xpProdi->query(".//button[contains(@class,'btn-template-kebab')]", $ownAksiTd);
            $this->assertTrue($kebabBtns->length === 1, 'Kolom AKSI harus memiliki 1 tombol dropdown kebab (.btn-template-kebab).');
            /** @var DOMElement $kebabBtn */
            $kebabBtn = $kebabBtns->item(0);
            $menuId = $kebabBtn->getAttribute('aria-controls');
            $this->assertTrue(
                $kebabBtn->getAttribute('aria-haspopup') === 'menu'
                    && $kebabBtn->getAttribute('aria-expanded') === 'false'
                    && $menuId !== '',
                'Tombol kebab harus memiliki aria-haspopup="menu", aria-expanded="false", dan aria-controls.'
            );
            $ownMenu = $xpProdi->query(".//div[@id='{$menuId}' and contains(@class,'template-kebab-menu')]", $ownAksiTd)->item(0);
            $this->assertTrue($ownMenu instanceof DOMElement, 'Panel dropdown kebab harus ter-render dengan id sesuai aria-controls.');
            $ownMenuHtml = $ownMenu->ownerDocument->saveHTML($ownMenu) ?: '';
            $this->assertTrue(
                str_contains($ownMenuHtml, '/staff/templates/' . $prodiTpl['id'] . '/versions')
                    && str_contains($ownMenu->textContent, 'Riwayat Versi')
                    && str_contains($ownMenuHtml, 'btn-open-upload-modal')
                    && str_contains($ownMenu->textContent, 'Unggah Versi Baru')
                    && str_contains($ownMenuHtml, 'btn-open-edit-modal')
                    && str_contains($ownMenu->textContent, 'Edit Info')
                    && str_contains($ownMenuHtml, 'template-kebab-divider')
                    && str_contains($ownMenuHtml, '/staff/templates/' . $prodiTpl['id'] . '/delete')
                    && str_contains($ownMenu->textContent, 'Hapus'),
                'Menu kebab template milik Prodi sendiri harus memuat Riwayat Versi, Unggah Versi Baru, Edit Info, divider, dan Hapus.'
            );

            // A2. Parent Jurusan template TANPA preview PDF (can_edit=true, can_delete=false, can_preview_inline=false)
            $rowJur = $this->findTemplateRow($xpProdi, "{$marker}_JurusanNoPdf");
            $this->assertTrue($rowJur !== null, 'Staff TU Prodi harus melihat template jurusan induknya.');
            $jurAksiTd = $xpProdi->query('./td', $rowJur)->item(4);
            $this->assertTrue(
                $xpProdi->query(".//a[contains(@href,'/preview')]", $jurAksiTd)->length === 0,
                'Baris dengan can_preview_inline = false tidak boleh merender tombol ikon Preview.'
            );
            $jurMenu = $xpProdi->query(".//div[contains(@class,'template-kebab-menu')]", $jurAksiTd)->item(0);
            $this->assertTrue($jurMenu instanceof DOMElement, 'Baris template jurusan harus memiliki panel dropdown kebab.');
            $jurMenuHtml = $jurMenu->ownerDocument->saveHTML($jurMenu) ?: '';
            $this->assertTrue(
                str_contains($jurMenu->textContent, 'Riwayat Versi')
                    && str_contains($jurMenuHtml, 'btn-open-upload-modal')
                    && str_contains($jurMenuHtml, 'btn-open-edit-modal')
                    && !str_contains($jurMenuHtml, 'template-kebab-divider')
                    && !str_contains($jurMenuHtml, '/delete'),
                'Menu kebab template Jurusan untuk Staff TU Prodi harus memuat Riwayat Versi, Unggah Versi Baru, Edit Info, namun TANPA divider dan TANPA Hapus.'
            );

            // A3. Global template (can_edit=false, can_delete=false)
            $rowGlob = $this->findTemplateRow($xpProdi, "{$marker}_Global");
            $this->assertTrue($rowGlob !== null, 'Staff TU Prodi harus melihat template Global.');
            $globAksiTd = $xpProdi->query('./td', $rowGlob)->item(4);
            $globMenu = $xpProdi->query(".//div[contains(@class,'template-kebab-menu')]", $globAksiTd)->item(0);
            $this->assertTrue($globMenu instanceof DOMElement, 'Baris template Global harus memiliki panel dropdown kebab.');
            $globMenuHtml = $globMenu->ownerDocument->saveHTML($globMenu) ?: '';
            $this->assertTrue(
                str_contains($globMenu->textContent, 'Riwayat Versi')
                    && !str_contains($globMenuHtml, 'btn-open-upload-modal')
                    && !str_contains($globMenuHtml, 'btn-open-edit-modal')
                    && !str_contains($globMenuHtml, 'template-kebab-divider')
                    && !str_contains($globMenuHtml, '/delete'),
                'Menu kebab template Global harus hanya memuat Riwayat Versi (tanpa Unggah Versi Baru, Edit Info, divider, maupun Hapus).'
            );

            // B. Staff TU Jurusan JTIK (user 1001) pada template Jurusan -> memiliki Hapus juga
            $htmlJurusan = $this->renderStaffTemplatesIndex(1001, $marker);
            $xpJur = $this->createXPath($htmlJurusan);
            $rowJurAsJur = $this->findTemplateRow($xpJur, "{$marker}_JurusanNoPdf");
            $jurAsJurMenu = $xpJur->query(".//div[contains(@class,'template-kebab-menu')]", $rowJurAsJur)->item(0);
            $jurAsJurHtml = $jurAsJurMenu ? ($jurAsJurMenu->ownerDocument->saveHTML($jurAsJurMenu) ?: '') : '';
            $this->assertTrue(
                str_contains($jurAsJurHtml, 'btn-open-upload-modal')
                    && str_contains($jurAsJurHtml, 'btn-open-edit-modal')
                    && str_contains($jurAsJurHtml, 'template-kebab-divider')
                    && str_contains($jurAsJurHtml, '/staff/templates/' . $jurusanNoPdfTpl['id'] . '/delete'),
                'Menu kebab template Jurusan untuk Staff TU Jurusan harus memuat aksi lengkap termasuk divider dan Hapus.'
            );

            // C. Staff TU Keuangan (user 912) -> read-only: hanya Unduh, Preview ikon, dan menu kebab berisi Riwayat Versi saja
            $htmlKeu = $this->renderStaffTemplatesIndex(912, $marker);
            $xpKeu = $this->createXPath($htmlKeu);
            $rowKeu = $this->findTemplateRow($xpKeu, "{$marker}_ProdiWithPdf");
            $this->assertTrue($rowKeu !== null, 'Staff TU Keuangan harus melihat template dalam cakupan jurusannya.');
            $keuMenu = $xpKeu->query(".//div[contains(@class,'template-kebab-menu')]", $rowKeu)->item(0);
            $keuMenuHtml = $keuMenu ? ($keuMenu->ownerDocument->saveHTML($keuMenu) ?: '') : '';
            $this->assertTrue(
                str_contains($keuMenuHtml, '/staff/templates/' . $prodiTpl['id'] . '/versions')
                    && !str_contains($keuMenuHtml, 'btn-open-upload-modal')
                    && !str_contains($keuMenuHtml, 'btn-open-edit-modal')
                    && !str_contains($keuMenuHtml, '/delete'),
                'Menu kebab untuk Staff TU Keuangan hanya boleh berisi Riwayat Versi.'
            );
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$prodiTpl['id']}, {$jurusanNoPdfTpl['id']}, {$globalTpl['id']})");
        }
    }

    /**
     * Slice 3: Modal Edit Info menyertakan atribut data-unit-id dan data-unit-type pada opsi Jenis Dokumen
     * untuk penyaringan template tingkat jurusan, serta menonaktifkan checkbox Aktif/Nonaktif + hidden fallback
     * dengan catatan singkat saat can_toggle_active = false.
     */
    public function testEditInfoModalCarriesUnitMetadataForDocTypeFilteringAndActiveToggleLock(): void {
        $suffix = substr(md5((string) microtime(true) . 'ui03'), 0, 6);
        $marker = "UIT02S3_{$suffix}";

        $jurusanDocTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis Jurusan UI {$suffix}",
            'code'                => "JUUI-{$suffix}",
            'functional_category' => 'Akademik',
            'review_scope'        => 'jurusan',
            'academic_unit_id'    => 1,
            'workflow_steps'      => ['Admin Jurusan', 'Kajur'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);
        $prodiDocTypeId = $this->docTypeModel->createType([
            'name'                => "Jenis Prodi UI {$suffix}",
            'code'                => "PRUI-{$suffix}",
            'functional_category' => 'Magang',
            'review_scope'        => 'prodi',
            'academic_unit_id'    => 2,
            'workflow_steps'      => ['Admin Prodi', 'Kaprodi'],
            'workflow_actions'    => ['verify', 'sign'],
            'workflow_markers'    => ['', '{{ttd_1}}'],
        ]);

        $jurTpl = $this->insertTempTemplate($jurusanDocTypeId, 1, "{$marker}_Jurusan", 1, true);
        $prodiTpl = $this->insertTempTemplate($prodiDocTypeId, 2, "{$marker}_Prodi", 1, true);

        try {
            // 1. Render halaman /staff/templates sebagai Staff TU Prodi TI (1002)
            $htmlProdi = $this->renderStaffTemplatesIndex(1002, $marker);
            $xp = $this->createXPath($htmlProdi);

            // Opsi Jenis Dokumen di #input-edit-doc-type memiliki data-unit-id & data-unit-type
            $jurOpt = $xp->query("//select[@id='input-edit-doc-type']/option[@value='{$jurusanDocTypeId}']")->item(0);
            $prodiOpt = $xp->query("//select[@id='input-edit-doc-type']/option[@value='{$prodiDocTypeId}']")->item(0);
            $this->assertTrue($jurOpt instanceof DOMElement && $prodiOpt instanceof DOMElement, 'Opsi Jenis Dokumen Jurusan dan Prodi harus ter-render pada #input-edit-doc-type.');
            $this->assertTrue(
                $jurOpt->getAttribute('data-unit-type') === 'jurusan' && $jurOpt->getAttribute('data-unit-id') === '1',
                'Opsi Jenis Dokumen Jurusan harus membawa data-unit-type="jurusan" dan data-unit-id="1". Didapat type=' . $jurOpt->getAttribute('data-unit-type') . ', id=' . $jurOpt->getAttribute('data-unit-id')
            );
            $this->assertTrue(
                $prodiOpt->getAttribute('data-unit-type') === 'prodi' && $prodiOpt->getAttribute('data-unit-id') === '2',
                'Opsi Jenis Dokumen Prodi harus membawa data-unit-type="prodi" dan data-unit-id="2". Didapat type=' . $prodiOpt->getAttribute('data-unit-type') . ', id=' . $prodiOpt->getAttribute('data-unit-id')
            );

            // Tombol Edit Info pada baris template Jurusan vs Prodi membawa atribut izin toggle & cakupan unit
            $rowJur = $this->findTemplateRow($xp, "{$marker}_Jurusan");
            $editJurBtn = $xp->query(".//button[contains(@class,'btn-open-edit-modal')]", $rowJur)->item(0);
            $this->assertTrue($editJurBtn instanceof DOMElement, 'Tombol Edit Info pada baris Jurusan harus ada.');
            $this->assertTrue(
                $editJurBtn->getAttribute('data-unit-scope-type') === 'jurusan'
                    && $editJurBtn->getAttribute('data-unit-id') === '1'
                    && $editJurBtn->getAttribute('data-can-toggle-active') === '0',
                'Tombol Edit Info template Jurusan untuk Staff TU Prodi harus membawa data-unit-scope-type="jurusan", data-unit-id="1", data-can-toggle-active="0".'
            );

            $rowProdi = $this->findTemplateRow($xp, "{$marker}_Prodi");
            $editProdiBtn = $xp->query(".//button[contains(@class,'btn-open-edit-modal')]", $rowProdi)->item(0);
            $this->assertTrue($editProdiBtn instanceof DOMElement, 'Tombol Edit Info pada baris Prodi harus ada.');
            $this->assertTrue(
                $editProdiBtn->getAttribute('data-unit-scope-type') === 'prodi'
                    && $editProdiBtn->getAttribute('data-unit-id') === '2'
                    && $editProdiBtn->getAttribute('data-can-toggle-active') === '1',
                'Tombol Edit Info template Prodi sendiri harus membawa data-unit-scope-type="prodi", data-unit-id="2", data-can-toggle-active="1".'
            );

            // Struktur Modal Edit Info: hidden fallback input + checkbox + lock note + scope hint
            $fallbackInput = $xp->query("//form[@id='form-edit-template']//input[@id='input-edit-is-active-fallback' and @type='hidden' and @name='is_active' and @value='0']")->item(0);
            $checkboxInput = $xp->query("//form[@id='form-edit-template']//input[@id='input-edit-is-active' and @type='checkbox' and @name='is_active' and @value='1']")->item(0);
            $lockNote = $xp->query("//form[@id='form-edit-template']//*[@id='edit-is-active-lock-note']")->item(0);
            $scopeHint = $xp->query("//form[@id='form-edit-template']//*[@id='edit-doc-type-scope-hint']")->item(0);

            $this->assertTrue(
                $fallbackInput instanceof DOMElement && $checkboxInput instanceof DOMElement,
                'Modal Edit Info harus memuat #input-edit-is-active-fallback (hidden value=0) dan #input-edit-is-active (checkbox value=1).'
            );
            $this->assertTrue(
                $lockNote instanceof DOMElement && str_contains(strtolower($lockNote->textContent), 'staff tu jurusan'),
                'Modal Edit Info harus menyediakan catatan penguncian status (#edit-is-active-lock-note) yang menyebut Staff TU Jurusan.'
            );
            $this->assertTrue(
                $scopeHint instanceof DOMElement && str_contains(strtolower($scopeHint->textContent), 'jurusan'),
                'Modal Edit Info harus menyediakan petunjuk penyaringan jenis dokumen jurusan (#edit-doc-type-scope-hint).'
            );

            // 2. Render sebagai Staff TU Jurusan (1001) -> tombol Edit Info pada baris Jurusan punya data-can-toggle-active="1"
            $htmlJur = $this->renderStaffTemplatesIndex(1001, $marker);
            $xpJur = $this->createXPath($htmlJur);
            $rowJurAsJur = $this->findTemplateRow($xpJur, "{$marker}_Jurusan");
            $editJurAsJurBtn = $xpJur->query(".//button[contains(@class,'btn-open-edit-modal')]", $rowJurAsJur)->item(0);
            $this->assertTrue(
                $editJurAsJurBtn instanceof DOMElement && $editJurAsJurBtn->getAttribute('data-can-toggle-active') === '1',
                'Tombol Edit Info template Jurusan untuk Staff TU Jurusan harus membawa data-can-toggle-active="1".'
            );

            // 3. Verifikasi script modal mengandung penyaringan opsi dokumen jurusan & penonaktifan checkbox/fallback
            $this->assertTrue(
                str_contains($htmlProdi, 'filterEditDocTypeOptions')
                    && str_contains($htmlProdi, 'input-edit-is-active-fallback')
                    && str_contains($htmlProdi, 'edit-is-active-lock-note'),
                'Script Modal Edit Info harus menangani penyaringan opsi Jenis Dokumen jurusan dan penguncian kontrol Aktif/Nonaktif.'
            );
        } finally {
            $this->db->exec("DELETE FROM document_templates WHERE id IN ({$jurTpl['id']}, {$prodiTpl['id']})");
            $this->db->exec("DELETE FROM document_types WHERE id IN ({$jurusanDocTypeId}, {$prodiDocTypeId})");
        }
    }

    /**
     * Slice 4: Memverifikasi aturan CSS floating kebab menu (position: fixed agar tidak terpotong overflow),
     * badge cakupan unit, penataan responsif mobile, dan perilaku interaksi JavaScript aktual
     * (eksklusif per baris, klik luar, Escape, scroll/resize, filter Jenis Dokumen jurusan, dan kunci Aktif).
     */
    public function testFloatingKebabCssResponsiveAndClientSideDropdownAndModalInteractions(): void {
        $css = file_get_contents(BASE_PATH . '/public/css/staff.css') ?: '';
        $this->assertTrue(
            preg_match('/\.template-kebab-menu\s*\{[^}]*position:\s*fixed/s', $css) === 1,
            'CSS .template-kebab-menu wajib menggunakan position: fixed agar tidak terpotong .table-responsive overflow-x: auto.'
        );
        foreach (['.badge-unit-scope', '.badge-unit-scope-jurusan', '.badge-unit-scope-prodi', '.badge-unit-scope-global', '.badge-template-inactive', '.template-kebab-item-danger', '.template-kebab-divider'] as $selector) {
            $this->assertTrue(
                str_contains($css, $selector),
                "Selector CSS '{$selector}' harus didefinisikan di public/css/staff.css."
            );
        }

        // Render view langsung untuk mengekstrak <script> dan menguji perilaku JS nyata via Node.js
        $templates = [
            [
                'id'                   => 101,
                'document_type_id'     => 10,
                'academic_unit_id'     => 1,
                'unit_scope_type'      => 'jurusan',
                'unit_scope_label'     => 'Jurusan JTIK',
                'name'                 => 'Surat Jurusan Uji',
                'description'          => 'Desc jurusan',
                'category_badge'       => 'Akademik',
                'file_name'            => 'jurusan.docx',
                'version'              => 'v1.0',
                'version_number'       => 1,
                'next_version'         => 'v2.0',
                'placeholders_count'   => 2,
                'updated_at_formatted' => '12 Okt 2026',
                'uploader_name'        => 'Staff Jurusan',
                'is_active'            => 1,
                'can_preview_inline'   => true,
                'can_edit'             => true,
                'can_delete'           => false,
                'can_toggle_active'    => false,
            ],
            [
                'id'                   => 102,
                'document_type_id'     => 20,
                'academic_unit_id'     => 2,
                'unit_scope_type'      => 'prodi',
                'unit_scope_label'     => 'Prodi TI',
                'name'                 => 'Surat Prodi Uji',
                'description'          => 'Desc prodi',
                'category_badge'       => 'Magang',
                'file_name'            => 'prodi.docx',
                'version'              => 'v1.0',
                'version_number'       => 1,
                'next_version'         => 'v2.0',
                'placeholders_count'   => 2,
                'updated_at_formatted' => '12 Okt 2026',
                'uploader_name'        => 'Staff Prodi',
                'is_active'            => 0,
                'can_preview_inline'   => false,
                'can_edit'             => true,
                'can_delete'           => true,
                'can_toggle_active'    => true,
            ],
        ];
        $eligibleDocTypes = [
            ['id' => 10, 'name' => 'Jenis JTIK', 'academic_unit_id' => 1, 'academic_unit_type' => 'jurusan', 'academic_unit_name' => 'JTIK', 'category_badge' => 'Akademik'],
            ['id' => 20, 'name' => 'Jenis Prodi TI', 'academic_unit_id' => 2, 'academic_unit_type' => 'prodi', 'academic_unit_name' => 'Prodi TI', 'category_badge' => 'Magang'],
            ['id' => 30, 'name' => 'Jenis Global', 'academic_unit_id' => null, 'academic_unit_type' => 'global', 'academic_unit_name' => null, 'category_badge' => 'Umum'],
        ];
        $category = 'Semua';
        $search = '';
        $unitName = 'Prodi TI';
        $canCreateTemplate = true;
        $pagination = ['page' => 1, 'per_page' => 10, 'total' => 2, 'total_pages' => 1];

        ob_start();
        include BASE_PATH . '/app/Views/staff/templates/index.php';
        $html = ob_get_clean() ?: '';

        $this->assertTrue(
            preg_match('/<script>([\s\S]*?)<\/script>/', $html, $scriptMatch) === 1,
            'Script interaktif harus ter-render pada app/Views/staff/templates/index.php.'
        );
        $inlineJs = $scriptMatch[1];

        // Uji perilaku JS pada Node.js jika tersedia
        $nodeCheck = @shell_exec('node -v 2>&1');
        if (!is_string($nodeCheck) || !str_starts_with(trim($nodeCheck), 'v')) {
            // Fallback bila lingkungan tidak memiliki Node.js
            $this->assertTrue(
                str_contains($inlineJs, 'closeAllKebabMenus')
                    && str_contains($inlineJs, 'positionKebabMenu')
                    && str_contains($inlineJs, "window.addEventListener('scroll'")
                    && str_contains($inlineJs, "window.addEventListener('resize'"),
                'Script kebab menu harus mencakup closeAllKebabMenus, positionKebabMenu, scroll, dan resize.'
            );
            return;
        }

        $tmpJs = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_t02_js_' . uniqid('', true) . '.js';
        $harness = <<<'JS'
const assert = require('assert');

class FakeClassList {
    constructor(initial = []) { this.set = new Set(initial); }
    add(c) { this.set.add(c); }
    remove(c) { this.set.delete(c); }
    contains(c) { return this.set.has(c); }
}

class FakeEl {
    constructor(tag, attrs = {}, classes = []) {
        this.tagName = tag.toUpperCase();
        this.attrs = { ...attrs };
        this.id = attrs.id || '';
        this.classList = new FakeClassList(classes);
        this.style = {};
        this.listeners = {};
        this.children = [];
        this.options = [];
        this.value = attrs.value || '';
        this.checked = false;
        this.disabled = false;
        this.hidden = 'hidden' in attrs;
        this.textContent = '';
        this.action = '';
        this.offsetWidth = 196;
        this.offsetHeight = 160;
        this._rect = { left: 700, right: 736, top: 200, bottom: 236 };
    }
    getAttribute(k) { return Object.prototype.hasOwnProperty.call(this.attrs, k) ? String(this.attrs[k]) : null; }
    setAttribute(k, v) { this.attrs[k] = String(v); if (k === 'hidden') this.hidden = true; }
    removeAttribute(k) { delete this.attrs[k]; if (k === 'hidden') this.hidden = false; }
    addEventListener(evt, fn) { (this.listeners[evt] = this.listeners[evt] || []).push(fn); }
    dispatch(evt, eventObj = {}) {
        eventObj.stopPropagation = eventObj.stopPropagation || (() => {});
        eventObj.preventDefault = eventObj.preventDefault || (() => {});
        (this.listeners[evt] || []).forEach(fn => fn.call(this, eventObj));
    }
    contains(target) { return target === this || this.children.some(c => c.contains(target)); }
    getBoundingClientRect() { return this._rect; }
    reset() {}
}

const byId = {};
const register = (el) => { if (el.id) byId[el.id] = el; return el; };

const modalAdd = register(new FakeEl('div', { id: 'modal-add-template' }));
const modalEdit = register(new FakeEl('div', { id: 'modal-edit-template' }));
const modalVersion = register(new FakeEl('div', { id: 'modal-upload-version' }));
const formEdit = register(new FakeEl('form', { id: 'form-edit-template' }));
const formUpload = register(new FakeEl('form', { id: 'form-upload-version' }));
const inputEditName = register(new FakeEl('input', { id: 'input-edit-name' }));
const inputEditDocType = register(new FakeEl('select', { id: 'input-edit-doc-type' }));
const optJur = new FakeEl('option', { value: '10', 'data-unit-id': '1', 'data-unit-type': 'jurusan' });
const optProdi = new FakeEl('option', { value: '20', 'data-unit-id': '2', 'data-unit-type': 'prodi' });
const optGlobal = new FakeEl('option', { value: '30', 'data-unit-id': '0', 'data-unit-type': 'global' });
inputEditDocType.options = [optJur, optProdi, optGlobal];
const inputEditCat = register(new FakeEl('select', { id: 'input-edit-category' }));
const inputEditDesc = register(new FakeEl('textarea', { id: 'input-edit-description' }));
const inputEditActive = register(new FakeEl('input', { id: 'input-edit-is-active' }));
const inputEditFallback = register(new FakeEl('input', { id: 'input-edit-is-active-fallback' }));
const editActiveLabel = register(new FakeEl('label', { id: 'edit-is-active-label' }));
const editLockNote = register(new FakeEl('div', { id: 'edit-is-active-lock-note' }));
const editScopeHint = register(new FakeEl('div', { id: 'edit-doc-type-scope-hint' }));
const editPreviewHint = register(new FakeEl('div', { id: 'edit-preview-status-hint' }));

const kebabBtn1 = new FakeEl('button', { 'aria-expanded': 'false', 'data-kebab-target': 'template-kebab-menu-101' }, ['btn-template-kebab']);
const kebabMenu1 = register(new FakeEl('div', { id: 'template-kebab-menu-101', 'aria-hidden': 'true', hidden: '' }, ['template-kebab-menu']));
const kebabBtn2 = new FakeEl('button', { 'aria-expanded': 'false', 'data-kebab-target': 'template-kebab-menu-102' }, ['btn-template-kebab']);
const kebabMenu2 = register(new FakeEl('div', { id: 'template-kebab-menu-102', 'aria-hidden': 'true', hidden: '' }, ['template-kebab-menu']));

const editBtnJur = new FakeEl('button', {
    'data-id': '101', 'data-name': 'Surat Jurusan Uji', 'data-doc-type-id': '10',
    'data-category': 'Akademik', 'data-description': 'Desc jurusan', 'data-is-active': '1',
    'data-has-preview': '1', 'data-unit-scope-type': 'jurusan', 'data-unit-id': '1', 'data-can-toggle-active': '0'
}, ['btn-open-edit-modal']);
const editBtnProdi = new FakeEl('button', {
    'data-id': '102', 'data-name': 'Surat Prodi Uji', 'data-doc-type-id': '20',
    'data-category': 'Magang', 'data-description': 'Desc prodi', 'data-is-active': '0',
    'data-has-preview': '0', 'data-unit-scope-type': 'prodi', 'data-unit-id': '2', 'data-can-toggle-active': '1'
}, ['btn-open-edit-modal']);
kebabMenu1.children.push(editBtnJur);
kebabMenu2.children.push(editBtnProdi);

const outsideEl = new FakeEl('div');
const docListeners = {};
const winListeners = {};

global.document = {
    documentElement: { clientWidth: 1280, clientHeight: 800 },
    getElementById: (id) => byId[id] || null,
    addEventListener: (evt, fn) => { (docListeners[evt] = docListeners[evt] || []).push(fn); },
    querySelectorAll: (sel) => {
        if (sel === '.btn-template-kebab') return [kebabBtn1, kebabBtn2];
        if (sel === '.template-kebab-menu.is-open') return [kebabMenu1, kebabMenu2].filter(m => m.classList.contains('is-open'));
        if (sel === '.btn-template-kebab[aria-expanded="true"]') return [kebabBtn1, kebabBtn2].filter(b => b.getAttribute('aria-expanded') === 'true');
        if (sel === '.btn-open-edit-modal') return [editBtnJur, editBtnProdi];
        if (sel === '.btn-open-upload-modal') return [];
        if (sel === '[data-close-modal]') return [];
        return [];
    },
};
global.window = {
    innerWidth: 1280,
    innerHeight: 800,
    addEventListener: (evt, fn) => { (winListeners[evt] = winListeners[evt] || []).push(fn); },
};

__INLINE_JS__

(docListeners['DOMContentLoaded'] || []).forEach(fn => fn());

// 1. Klik kebab baris 1 -> terbuka & diposisikan fixed viewport
kebabBtn1.dispatch('click');
assert.strictEqual(kebabMenu1.classList.contains('is-open'), true, 'Menu kebab 1 harus terbuka');
assert.strictEqual(kebabBtn1.getAttribute('aria-expanded'), 'true');
assert.strictEqual(kebabMenu1.hidden, false);
assert.match(kebabMenu1.style.left, /^\d+px$/);
assert.match(kebabMenu1.style.top, /^\d+px$/);

// 2. Klik kebab baris 2 -> menutup baris 1 secara eksklusif & membuka baris 2
kebabBtn2.dispatch('click');
assert.strictEqual(kebabMenu1.classList.contains('is-open'), false, 'Menu kebab 1 harus tertutup saat baris 2 dibuka');
assert.strictEqual(kebabBtn1.getAttribute('aria-expanded'), 'false');
assert.strictEqual(kebabMenu2.classList.contains('is-open'), true, 'Menu kebab 2 harus terbuka');

// 3. Klik di luar menu menutup kebab
(docListeners['click'] || []).forEach(fn => fn({ target: outsideEl }));
assert.strictEqual(kebabMenu2.classList.contains('is-open'), false, 'Klik di luar harus menutup menu kebab');

// 4. Tekan Escape menutup kebab
kebabBtn1.dispatch('click');
assert.strictEqual(kebabMenu1.classList.contains('is-open'), true);
(docListeners['keydown'] || []).forEach(fn => fn({ key: 'Escape' }));
assert.strictEqual(kebabMenu1.classList.contains('is-open'), false, 'Tombol Escape harus menutup menu kebab');

// 5. Scroll menutup kebab
kebabBtn1.dispatch('click');
assert.strictEqual(kebabMenu1.classList.contains('is-open'), true);
(winListeners['scroll'] || []).forEach(fn => fn());
assert.strictEqual(kebabMenu1.classList.contains('is-open'), false, 'Scroll harus menutup menu kebab');

// 6. Klik Edit Info pada template Jurusan (can_toggle_active=0):
//    menutup menu kebab, menyaring opsi prodi (disabled & hidden), mempertahankan jurusan & global,
//    serta menonaktifkan checkbox Aktif + hidden fallback dan menampilkan catatan kunci
kebabBtn1.dispatch('click');
editBtnJur.dispatch('click');
assert.strictEqual(kebabMenu1.classList.contains('is-open'), false, 'Klik Edit Info harus menutup menu kebab');
assert.strictEqual(modalEdit.style.display, 'flex');
assert.strictEqual(optJur.disabled, false, 'Opsi jenis dokumen jurusan harus tetap aktif');
assert.strictEqual(optJur.hidden, false);
assert.strictEqual(optGlobal.disabled, false, 'Opsi jenis dokumen global harus tetap aktif');
assert.strictEqual(optGlobal.hidden, false);
assert.strictEqual(optProdi.disabled, true, 'Opsi jenis dokumen prodi harus dinonaktifkan untuk template jurusan');
assert.strictEqual(optProdi.hidden, true, 'Opsi jenis dokumen prodi harus disembunyikan untuk template jurusan');
assert.strictEqual(editScopeHint.style.display, 'block');
assert.strictEqual(inputEditActive.disabled, true, 'Checkbox Aktif harus dinonaktifkan saat can_toggle_active=0');
assert.strictEqual(inputEditFallback.disabled, true, 'Hidden fallback is_active harus dinonaktifkan saat can_toggle_active=0');
assert.strictEqual(editLockNote.style.display, 'block', 'Catatan kunci status harus ditampilkan');

// 7. Klik Edit Info pada template Prodi sendiri (can_toggle_active=1):
//    semua opsi kembali terbuka, checkbox & fallback kembali aktif, catatan kunci tersembunyi
editBtnProdi.dispatch('click');
assert.strictEqual(optProdi.disabled, false, 'Opsi prodi harus kembali aktif untuk template prodi');
assert.strictEqual(optProdi.hidden, false);
assert.strictEqual(editScopeHint.style.display, 'none');
assert.strictEqual(inputEditActive.disabled, false, 'Checkbox Aktif harus aktif saat can_toggle_active=1');
assert.strictEqual(inputEditFallback.disabled, false, 'Hidden fallback is_active harus aktif saat can_toggle_active=1');
assert.strictEqual(inputEditActive.checked, false, 'Checkbox Aktif harus tidak tercentang untuk template nonaktif');
assert.strictEqual(editLockNote.style.display, 'none', 'Catatan kunci status harus tersembunyi saat can_toggle_active=1');

console.log('JS_OK');
JS;
        file_put_contents($tmpJs, str_replace('__INLINE_JS__', $inlineJs, $harness));
        try {
            $output = [];
            $exitCode = 0;
            exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $output, $exitCode);
            $joined = implode("\n", $output);
            $this->assertTrue(
                $exitCode === 0 && str_contains($joined, 'JS_OK'),
                'Pengujian perilaku JavaScript dropdown kebab & Modal Edit Info gagal: ' . $joined
            );
        } finally {
            @unlink($tmpJs);
        }
    }
}
