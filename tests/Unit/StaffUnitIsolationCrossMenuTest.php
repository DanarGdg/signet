<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Tiket 02:
 * Isolasi Unit Akademik Lintas Menu (Arsip & Unduh Dokumen, Template Surat & Ajukan Dokumen,
 * Riwayat & Log + Anti-XSS Modal, serta Beranda Staff TU).
 */
class StaffUnitIsolationCrossMenuTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCanAccessDocumentAlignsWithAdr0013ArchiveWhileKeepingQueueIsolated',
            'testDocumentPreviewAndDownloadEndpointsHonorAdr0013ForProdiJurusanAndOtherJurusan',
            'testDocumentTemplateCatalogRemovesHardcodedUnit1AndScopesJurusanAndProdiProperly',
            'testTemplateControllerAllowsProdiReadParentJurusanAndBlocksProdiMutatingGlobalOrParent',
            'testSubmissionCreateTemplateDropdownUsesDocTypeUnitIdsWithoutSiblingProdiLeak',
            'testActivityLogEnforcesUnitRolePrivacyAndMasterAdminExclusionAcrossRoles',
            'testActivityLogDetailModalEscapesDynamicValuesAgainstStoredXss',
            'testBerandaSyncsWithQueueByExcludingOwnCreatedDocumentsAndScopesLecturerRequestsByJurusan',
            'testBerandaFailsClosedWithoutHardcodedUnitFallbackWhenStaffUnassigned',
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

    private function insertTempDocument(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :doc_type_id, :created_by,
                :applicant_type, :applicant_user_id, :applicant_unit_id,
                :route_type, :status, 1, :file_path, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $attrs['code'] ?? ('T02-' . strtoupper(bin2hex(random_bytes(4)))),
            'title'             => $attrs['title'] ?? 'Dokumen Uji Tiket 02',
            'subject'           => $attrs['subject'] ?? 'Subjek Uji',
            'doc_type_id'       => $attrs['document_type_id'],
            'created_by'        => $attrs['created_by'],
            'applicant_type'    => $attrs['applicant_type'],
            'applicant_user_id' => $attrs['applicant_user_id'],
            'applicant_unit_id' => $attrs['applicant_academic_unit_id'],
            'route_type'        => $attrs['route_type'] ?? 'pejabat',
            'status'            => $attrs['status'],
            'file_path'         => $attrs['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function insertTempDocType(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active
            ) VALUES (
                :name, :code, :category, :review_scope, :unit_id, 1, 'Uji Tiket 02', :is_active
            )
            RETURNING id
        ");
        $stmt->execute([
            'name'         => $attrs['name'],
            'code'         => $attrs['code'],
            'category'     => $attrs['category'] ?? 'pejabat',
            'review_scope' => $attrs['review_scope'] ?? 'jurusan',
            'unit_id'      => $attrs['academic_unit_id'],
            'is_active'    => $attrs['is_active'] ?? 1,
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function deleteTempDocuments(array $docIds): void {
        TestDbCleanup::deleteDocuments($this->db, $docIds);
    }

    /**
     * Slice 1a: Document::staffCanAccessDocument() selaras ADR-0013 & Archive::buildUnitScopeClause()
     * untuk Staff TU Prodi, Staff TU Jurusan, dan Staff TU Jurusan Lain, sembari mempertahankan
     * isolasi ketat pada Antrean Dokumen (checking_staff lintas prodi / review_scope jurusan).
     */
    public function testStaffCanAccessDocumentAlignsWithAdr0013ArchiveWhileKeepingQueueIsolated(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $jurusanScopeTypeId = $this->insertTempDocType([
                'name'             => "Surat Jurusan Uji {$suffix}",
                'code'             => "T02-JUR-{$suffix}",
                'category'         => 'pejabat',
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1, // JTIK
            ]);
            $typeIds[] = $jurusanScopeTypeId;

            // 1. Arsip surat Dosen di Jurusan induk JTIK (applicant_academic_unit_id = 1), dibuat oleh Staff Jurusan 1001
            $dosenJtikDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1001,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'signed',
            ]);
            $docIds[] = $dosenJtikDocId;

            // 2. Arsip surat unit_internal di Jurusan induk JTIK (applicant_academic_unit_id = 1)
            $internalJtikDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1001,
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => null,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'signed',
            ]);
            $docIds[] = $internalJtikDocId;

            // 3. Arsip surat Mahasiswa Prodi TI (unit 2) ber-review_scope = 'jurusan' yang sudah disahkan (signed)
            $mhsTiArchivedJurusanScopeId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'signed',
            ]);
            $docIds[] = $mhsTiArchivedJurusanScopeId;

            // 4. Antrean surat Mahasiswa Prodi TI (unit 2) ber-review_scope = 'jurusan' berstatus checking_staff
            $mhsTiQueueJurusanScopeId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $docIds[] = $mhsTiQueueJurusanScopeId;

            // 5. Arsip surat Mahasiswa Prodi saudara TMD (unit 3) yang sudah disahkan (signed)
            $mhsTmdArchivedId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 4003,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 4003,
                'applicant_academic_unit_id' => 3,
                'status'                     => 'signed',
            ]);
            $docIds[] = $mhsTmdArchivedId;

            // 6. Arsip surat Dosen Jurusan Mesin JTM (unit 101)
            $dosenJtmDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1101,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 921,
                'applicant_academic_unit_id' => 101,
                'status'                     => 'signed',
            ]);
            $docIds[] = $dosenJtmDocId;

            // Staff TU Program Studi TI (user 1002, unit 2, parent JTIK 1):
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($dosenJtikDocId, 1002),
                'Staff TU Prodi TI harus dapat mengakses arsip surat Dosen Jurusan induknya (JTIK).'
            );
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($internalJtikDocId, 1002),
                'Staff TU Prodi TI harus dapat mengakses arsip surat unit_internal Jurusan induknya (JTIK).'
            );
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($mhsTiArchivedJurusanScopeId, 1002),
                'Staff TU Prodi TI harus dapat mengakses arsip surat Mahasiswa prodi-nya meski review_scope = jurusan.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsTiQueueJurusanScopeId, 1002),
                'Staff TU Prodi TI TIDAK BOLEH mengakses dokumen antrean checking_staff ber-review_scope = jurusan.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsTmdArchivedId, 1002),
                'Staff TU Prodi TI TIDAK BOLEH mengakses arsip surat Mahasiswa prodi saudara (TMD).'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($dosenJtmDocId, 1002),
                'Staff TU Prodi TI TIDAK BOLEH mengakses arsip surat Dosen jurusan lain (JTM).'
            );

            // Staff TU Jurusan JTIK (user 1001, unit 1):
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($mhsTiArchivedJurusanScopeId, 1001),
                'Staff TU Jurusan JTIK harus dapat mengakses arsip Mahasiswa TI.'
            );
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($mhsTmdArchivedId, 1001),
                'Staff TU Jurusan JTIK harus dapat mengakses arsip Mahasiswa TMD.'
            );
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($mhsTiQueueJurusanScopeId, 1001),
                'Staff TU Jurusan JTIK harus dapat mengakses antrean Mahasiswa TI ber-review_scope = jurusan.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($dosenJtmDocId, 1001),
                'Staff TU Jurusan JTIK TIDAK BOLEH mengakses dokumen Dosen JTM.'
            );

            // Staff TU Jurusan JTM (user 1101, unit 101):
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($dosenJtikDocId, 1101),
                'Staff TU Jurusan JTM TIDAK BOLEH mengakses dokumen Dosen JTIK.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($internalJtikDocId, 1101),
                'Staff TU Jurusan JTM TIDAK BOLEH mengakses dokumen unit_internal JTIK.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsTiArchivedJurusanScopeId, 1101),
                'Staff TU Jurusan JTM TIDAK BOLEH mengakses arsip Mahasiswa TI.'
            );
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($dosenJtmDocId, 1101),
                'Staff TU Jurusan JTM harus dapat mengakses dokumen Dosen JTM.'
            );
        } finally {
            $this->deleteTempDocuments($docIds);
            if ($typeIds !== []) {
                $in = implode(',', array_map('intval', $typeIds));
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
        }
    }

    /**
     * Slice 1b: Endpoint DocumentQueueController::preview() mengizinkan Staff TU Prodi mempratinjau
     * arsip Dosen JTIK dan Mahasiswa TI tanpa 403, serta menolak akses lintas prodi/jurusan dengan 403.
     */
    public function testDocumentPreviewAndDownloadEndpointsHonorAdr0013ForProdiJurusanAndOtherJurusan(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $jurusanScopeTypeId = $this->insertTempDocType([
                'name'             => "Surat Preview Uji {$suffix}",
                'code'             => "T02-PRV-{$suffix}",
                'category'         => 'pejabat',
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1,
            ]);
            $typeIds[] = $jurusanScopeTypeId;

            $dosenJtikDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1001,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'signed',
            ]);
            $docIds[] = $dosenJtikDocId;

            $mhsTiWaitingJurusanId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'waiting_signature',
            ]);
            $docIds[] = $mhsTiWaitingJurusanId;

            // Staff TU Prodi TI (1002) preview arsip Dosen JTIK -> stream PDF (bukan 403)
            $resProdiDosen = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->preview(new \\Core\\Request(), new \\Core\\Response(), '{$dosenJtikDocId}');
PHP, '.tmp_t02_prev_dosen_');

            $this->assertTrue(
                str_starts_with($resProdiDosen['stdout'], '%PDF-'),
                'Preview arsip Dosen JTIK oleh Staff TU Prodi TI harus mengalirkan PDF, bukan ditolak. Stderr: ' . $resProdiDosen['stderr']
            );

            // Staff TU Jurusan JTM (1101) preview arsip Dosen JTIK -> 403
            $resJtmDosen = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1101);
\\App\\Helpers\\Session::set('role', 'staff_tu');
ob_start();
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->preview(new \\Core\\Request(), new \\Core\\Response(), '{$dosenJtikDocId}');
\$out = ob_get_clean();
echo 'HTTP_CODE=' . http_response_code() . '|' . \$out;
PHP, '.tmp_t02_prev_jtm_');

            $this->assertTrue(
                str_contains($resJtmDosen['stdout'], 'HTTP_CODE=403'),
                'Preview arsip Dosen JTIK oleh Staff TU JTM harus mengembalikan 403. Output: ' . $resJtmDosen['stdout']
            );

            // Staff TU Prodi TI (1002) preview arsip Mahasiswa TI waiting_signature (review_scope=jurusan) -> PDF
            $resProdiMhsArchive = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->preview(new \\Core\\Request(), new \\Core\\Response(), '{$mhsTiWaitingJurusanId}');
PHP, '.tmp_t02_prev_mhs_');

            $this->assertTrue(
                str_starts_with($resProdiMhsArchive['stdout'], '%PDF-'),
                'Preview arsip Mahasiswa TI (waiting_signature, review_scope=jurusan) oleh Staff TU Prodi TI harus mengalirkan PDF.'
            );

            // Staff TU Prodi TI (1002) download arsip Dosen JTIK -> stream PDF (bukan 403)
            $resProdiDownloadDosen = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->download(new \\Core\\Request(), new \\Core\\Response(), '{$dosenJtikDocId}');
PHP, '.tmp_t02_dl_dosen_');

            $this->assertTrue(
                str_starts_with($resProdiDownloadDosen['stdout'], '%PDF-'),
                'Download arsip Dosen JTIK oleh Staff TU Prodi TI harus mengalirkan PDF, bukan ditolak. Stderr: ' . $resProdiDownloadDosen['stderr']
            );

            // Namun Staff TU Prodi TI (1002) tetap ditolak pada endpoint mutasi antrean (DocumentActionController::reject) untuk dokumen review_scope=jurusan
            $resProdiMutate = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = ['rejection_reason' => 'Uji isolasi mutasi', 'reject_type' => 'rejected'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->reject(new \\Core\\Request(), new \\Core\\Response(), '{$mhsTiWaitingJurusanId}');
PHP, '.tmp_t02_mut_prodi_');

            $this->assertTrue(
                str_contains($resProdiMutate['stderr'], 'HTTP_CODE=403'),
                'Mutasi antrean oleh Staff TU Prodi TI atas dokumen Mahasiswa ber-review_scope=jurusan harus ditolak (403). Stdout: ' . $resProdiMutate['stdout'] . ' Stderr: ' . $resProdiMutate['stderr']
            );

            // Staff TU Prodi TI (1002) juga ditolak pada mutasi antrean atas dokumen unit_internal prodi saudara (TMD) & dosen tingkat Jurusan (JTIK)
            $tmdInternalDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanScopeTypeId,
                'created_by'                 => 1003,
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => null,
                'applicant_academic_unit_id' => 3, // TMD
                'status'                     => 'in_verification',
            ]);
            $docIds[] = $tmdInternalDocId;

            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($tmdInternalDocId, 1002, true),
                'Staff TU Prodi TI tidak boleh lolos cek antrean/mutasi atas dokumen unit_internal prodi saudara TMD.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($dosenJtikDocId, 1002, true),
                'Staff TU Prodi TI tidak boleh lolos cek antrean/mutasi atas dokumen Dosen milik Jurusan yang bukan buatannya.'
            );
        } finally {
            $this->deleteTempDocuments($docIds);
            if ($typeIds !== []) {
                $in = implode(',', array_map('intval', $typeIds));
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
        }
    }

    private function insertTempTemplateWithVersions(int $docTypeId, ?int $unitId, string $name, int $uploadedBy = 1001): array {
        $stmt = $this->db->prepare("
            INSERT INTO document_templates (
                document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active, created_at, updated_at
            ) VALUES (
                :dt_id, :unit_id, :name, 'Uji Tiket 02', 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 1, :uploader, 1, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'dt_id'    => $docTypeId,
            'unit_id'  => $unitId,
            'name'     => $name,
            'uploader' => $uploadedBy,
        ]);
        $tplId = (int) $stmt->fetchColumn();

        $stmtVer = $this->db->prepare("
            INSERT INTO document_template_versions (
                template_id, version_number, version_string, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at
            ) VALUES (
                :tid, :vnum, :vstr, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', :fname, 12, :notes, :active, :uploader, NOW()
            )
            RETURNING id
        ");
        $stmtVer->execute([
            'tid'      => $tplId,
            'vnum'     => 1,
            'vstr'     => 'v1.0',
            'fname'    => 'v1.pdf',
            'notes'    => 'Versi 1',
            'active'   => 1,
            'uploader' => $uploadedBy,
        ]);
        $v1Id = (int) $stmtVer->fetchColumn();

        $stmtVer->execute([
            'tid'      => $tplId,
            'vnum'     => 2,
            'vstr'     => 'v2.0',
            'fname'    => 'v2.pdf',
            'notes'    => 'Versi 2 nonaktif',
            'active'   => 0,
            'uploader' => $uploadedBy,
        ]);
        $v2Id = (int) $stmtVer->fetchColumn();

        return ['id' => $tplId, 'v1_id' => $v1Id, 'v2_id' => $v2Id];
    }

    /**
     * Slice 2a: Katalog DocumentTemplate menghapus hardcode unit = 1, mengizinkan Staff TU Jurusan
     * melihat template seluruh prodi anaknya, mengizinkan Staff TU Prodi melihat template jurusan induknya,
     * serta mengisolasi antar-prodi dan antar-jurusan.
     */
    public function testDocumentTemplateCatalogRemovesHardcodedUnit1AndScopesJurusanAndProdiProperly(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $tplModel = new DocumentTemplate();
        $tplIds = [];
        $typeIds = [];

        try {
            $globalTypeId = $this->insertTempDocType([
                'name'             => "Jenis Global Tpl {$suffix}",
                'code'             => "T02-TPL-{$suffix}",
                'category'         => 'pejabat',
                'review_scope'     => 'jurusan',
                'academic_unit_id' => null,
            ]);
            $typeIds[] = $globalTypeId;

            $tGlobal = $this->insertTempTemplateWithVersions($globalTypeId, null, "TplGlobal_{$suffix}");
            $tJtik   = $this->insertTempTemplateWithVersions($globalTypeId, 1, "TplJTIK_{$suffix}");
            $tTi     = $this->insertTempTemplateWithVersions($globalTypeId, 2, "TplTI_{$suffix}");
            $tTmd    = $this->insertTempTemplateWithVersions($globalTypeId, 3, "TplTMD_{$suffix}");
            $tJtm    = $this->insertTempTemplateWithVersions($globalTypeId, 101, "TplJTM_{$suffix}");
            $tTm     = $this->insertTempTemplateWithVersions($globalTypeId, 201, "TplTM_{$suffix}");
            $tplIds  = [$tGlobal['id'], $tJtik['id'], $tTi['id'], $tTmd['id'], $tJtm['id'], $tTm['id']];

            $idsOf = static fn(array $rows): array => array_map(static fn(array $r): int => (int) $r['id'], $rows);

            // 1. Staff TU Jurusan JTIK (unit 1): melihat Global, JTIK, TI, TMD; tidak melihat JTM & TM
            $jtikVisible = $idsOf($tplModel->getStaffTemplates($suffix, null, 1));
            $this->assertTrue(in_array($tGlobal['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK harus melihat template global.');
            $this->assertTrue(in_array($tJtik['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK harus melihat template JTIK.');
            $this->assertTrue(in_array($tTi['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK harus melihat template prodi anak TI.');
            $this->assertTrue(in_array($tTmd['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK harus melihat template prodi anak TMD.');
            $this->assertTrue(!in_array($tJtm['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK tidak boleh melihat template JTM.');
            $this->assertTrue(!in_array($tTm['id'], $jtikVisible, true), 'Staff TU Jurusan JTIK tidak boleh melihat template prodi TM.');

            // 2. Staff TU Prodi TI (unit 2): melihat Global, JTIK (induk), TI; tidak melihat TMD (saudara), JTM, TM
            $tiRows = $tplModel->getStaffTemplates($suffix, null, 2);
            $tiVisible = $idsOf($tiRows);
            $this->assertTrue(in_array($tGlobal['id'], $tiVisible, true), 'Staff TU Prodi TI harus melihat template global.');
            $this->assertTrue(in_array($tJtik['id'], $tiVisible, true), 'Staff TU Prodi TI harus melihat template Jurusan induk JTIK.');
            $this->assertTrue(in_array($tTi['id'], $tiVisible, true), 'Staff TU Prodi TI harus melihat template prodi TI.');
            $this->assertTrue(!in_array($tTmd['id'], $tiVisible, true), 'Staff TU Prodi TI tidak boleh melihat template prodi saudara TMD.');
            $this->assertTrue(!in_array($tJtm['id'], $tiVisible, true), 'Staff TU Prodi TI tidak boleh melihat template JTM.');
            foreach ($tiRows as $r) {
                if ((int) $r['id'] === $tGlobal['id']) {
                    $this->assertTrue(
                        ($r['can_manage'] ?? true) === false
                            && ($r['can_edit'] ?? true) === false
                            && ($r['can_delete'] ?? true) === false
                            && ($r['can_toggle_active'] ?? true) === false,
                        'Seluruh flag mutasi harus false pada template global untuk Staff TU Prodi TI.'
                    );
                } elseif ((int) $r['id'] === $tJtik['id']) {
                    $this->assertTrue(
                        ($r['can_manage'] ?? false) === true
                            && ($r['can_edit'] ?? false) === true
                            && ($r['can_delete'] ?? true) === false
                            && ($r['can_toggle_active'] ?? true) === false,
                        'Sesuai ADR-0024, pada template jurusan induk untuk Staff TU Prodi TI: can_manage/can_edit=true, sedangkan can_delete/can_toggle_active=false.'
                    );
                } elseif ((int) $r['id'] === $tTi['id']) {
                    $this->assertTrue(
                        ($r['can_manage'] ?? false) === true
                            && ($r['can_edit'] ?? false) === true
                            && ($r['can_delete'] ?? false) === true
                            && ($r['can_toggle_active'] ?? false) === true,
                        'Seluruh flag mutasi harus true pada template prodi sendiri untuk Staff TU Prodi TI.'
                    );
                }
            }

            // 3. Staff TU Jurusan JTM (unit 101): melihat Global, JTM, TM; TIDAK bocor template JTIK (unit 1)!
            $jtmVisible = $idsOf($tplModel->getStaffTemplates($suffix, null, 101));
            $this->assertTrue(in_array($tGlobal['id'], $jtmVisible, true), 'Staff TU Jurusan JTM harus melihat template global.');
            $this->assertTrue(in_array($tJtm['id'], $jtmVisible, true), 'Staff TU Jurusan JTM harus melihat template JTM.');
            $this->assertTrue(in_array($tTm['id'], $jtmVisible, true), 'Staff TU Jurusan JTM harus melihat template prodi anak TM.');
            $this->assertTrue(!in_array($tJtik['id'], $jtmVisible, true), 'Hardcode academic_unit_id = 1 harus hilang: Staff TU JTM tidak boleh melihat template JTIK.');
            $this->assertTrue(!in_array($tTi['id'], $jtmVisible, true), 'Staff TU JTM tidak boleh melihat template prodi TI.');

            // 4. Staff TU Prodi TM (unit 201): melihat Global, JTM, TM; TIDAK bocor template JTIK (unit 1)!
            $tmVisible = $idsOf($tplModel->getStaffTemplates($suffix, null, 201));
            $this->assertTrue(in_array($tGlobal['id'], $tmVisible, true), 'Staff TU Prodi TM harus melihat template global.');
            $this->assertTrue(in_array($tJtm['id'], $tmVisible, true), 'Staff TU Prodi TM harus melihat template Jurusan induk JTM.');
            $this->assertTrue(in_array($tTm['id'], $tmVisible, true), 'Staff TU Prodi TM harus melihat template prodi TM.');
            $this->assertTrue(!in_array($tJtik['id'], $tmVisible, true), 'Hardcode academic_unit_id = 1 harus hilang: Staff TU Prodi TM tidak boleh melihat template JTIK.');

            // 5. Fail-closed untuk unitId = 0
            $unassignedVisible = $tplModel->getStaffTemplates($suffix, null, 0);
            $this->assertTrue($unassignedVisible === [], 'Unit ID 0 harus gagal-tertutup (0 template).');

            // 6. Mahasiswa Prodi TM (unit 201) via getTemplatesForUser & getDetailsById tidak bocor template JTIK (unit 1)
            $mhsTmCatalog = $idsOf($tplModel->getTemplatesForUser(201, $suffix));
            $this->assertTrue(!in_array($tJtik['id'], $mhsTmCatalog, true), 'getTemplatesForUser(201) tidak boleh membocorkan template unit 1 (JTIK).');
            $this->assertTrue($tplModel->getDetailsById($tJtik['id'], 201) === null, 'getDetailsById untuk Mahasiswa TM tidak boleh mengakses template unit 1 (JTIK).');
        } finally {
            if ($tplIds !== []) {
                $in = implode(',', array_map('intval', $tplIds));
                $this->db->exec("DELETE FROM document_template_versions WHERE template_id IN ({$in})");
                $this->db->exec("DELETE FROM document_templates WHERE id IN ({$in})");
            }
            if ($typeIds !== []) {
                $in = implode(',', array_map('intval', $typeIds));
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
        }
    }

    /**
     * Slice 2b: Staff TU Prodi dapat membaca/mengunduh template Jurusan induknya tanpa 403,
     * tetapi diblokir (403) saat mencoba memodifikasi/mengaktifkan versi template global (NULL)
     * atau template Jurusan induknya; Staff TU Jurusan tetap dapat mengelola template prodi anak & global.
     */
    public function testTemplateControllerAllowsProdiReadParentJurusanAndBlocksProdiMutatingGlobalOrParent(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $tplIds = [];
        $typeIds = [];

        try {
            $globalTypeId = $this->insertTempDocType([
                'name'             => "Jenis Auth Tpl {$suffix}",
                'code'             => "T02-AUTH-{$suffix}",
                'category'         => 'pejabat',
                'review_scope'     => 'jurusan',
                'academic_unit_id' => null,
            ]);
            $typeIds[] = $globalTypeId;

            $tGlobal = $this->insertTempTemplateWithVersions($globalTypeId, null, "TplAuthGlobal_{$suffix}");
            $tJtik   = $this->insertTempTemplateWithVersions($globalTypeId, 1, "TplAuthJTIK_{$suffix}");
            $tTmd    = $this->insertTempTemplateWithVersions($globalTypeId, 3, "TplAuthTMD_{$suffix}");
            $tplIds  = [$tGlobal['id'], $tJtik['id'], $tTmd['id']];

            $tplModel = new DocumentTemplate();
            $this->assertTrue(
                $tplModel->staffCanAccessTemplate($tJtik['id'], 2),
                'staffCanAccessTemplate harus mengizinkan Staff TU Prodi TI membaca template Jurusan induk JTIK.'
            );
            $this->assertTrue(
                !$tplModel->staffCanManageTemplate($tGlobal['id'], 2),
                'staffCanManageTemplate harus menolak Staff TU Prodi TI memodifikasi template global (NULL).'
            );
            $this->assertTrue(
                $tplModel->staffCanManageTemplate($tJtik['id'], 2)
                    && $tplModel->staffCanEditTemplate($tJtik['id'], 2)
                    && !$tplModel->staffCanDeleteTemplate($tJtik['id'], 2)
                    && !$tplModel->staffCanToggleTemplateActive($tJtik['id'], 2),
                'Sesuai ADR-0024, Staff TU Prodi TI berwenang memperbarui (edit/manage) template Jurusan induk, tetapi ditolak pada hapus/ubah status.'
            );
            $this->assertTrue(
                !$tplModel->staffCanManageTemplate($tGlobal['id'], 1) && $tplModel->staffCanManageTemplate($tTmd['id'], 1),
                'staffCanManageTemplate harus menolak Staff TU Jurusan JTIK memodifikasi template global (NULL) dan tetap mengizinkan pengelolaan template prodi anak.'
            );

            // 1. Staff TU Prodi TI (1002) mengunduh template JTIK (Jurusan induk) -> PDF (tanpa 403)
            $resDownloadParent = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->download(new \\Core\\Request(), new \\Core\\Response(), '{$tJtik['id']}');
PHP, '.tmp_t02_tpl_dl_parent_');
            $this->assertTrue(
                str_starts_with($resDownloadParent['stdout'], '%PDF-'),
                'Staff TU Prodi TI harus dapat mengunduh template Jurusan induk JTIK tanpa 403. Stderr: ' . $resDownloadParent['stderr']
            );

            // 2. Staff TU Prodi TI (1002) diblokir saat activateVersion() pada template global (NULL)
            $resActGlobal = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->activateVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tGlobal['id']}', '{$tGlobal['v2_id']}');
PHP, '.tmp_t02_tpl_act_glb_');
            $isActiveGlobalV2 = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$tGlobal['v2_id']}")->fetchColumn();
            $actGlobalFlash = (string) (json_decode(trim($resActGlobal['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                $isActiveGlobalV2 === 0 && str_contains(strtolower($actGlobalFlash), 'akses ditolak'),
                'Staff TU Prodi TI harus diblokir saat mengaktifkan versi template global (NULL). Flash: ' . $actGlobalFlash
            );

            // 3. Staff TU Prodi TI (1002) juga diblokir saat uploadVersion() pada template global (NULL)
            $resUpGlobal = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_POST = ['change_notes' => 'Coba ubah global', 'version_string' => 'v3.0'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->uploadVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tGlobal['id']}');
PHP, '.tmp_t02_tpl_up_glb_');
            $upGlobalFlash = (string) (json_decode(trim($resUpGlobal['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                str_contains(strtolower($upGlobalFlash), 'akses ditolak'),
                'Staff TU Prodi TI harus diblokir saat uploadVersion pada template global (NULL). Flash: ' . $upGlobalFlash
            );

            // 4. Sesuai ADR-0024, Staff TU Prodi TI (1002) DAPAT mengaktifkan versi template Jurusan induk JTIK,
            //    tetapi DIBLOKIR (403) saat mencoba menghapus template Jurusan induk JTIK
            $resActParent = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    echo json_encode(['success' => \\App\\Helpers\\Flash::get('success'), 'danger' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->activateVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tJtik['id']}', '{$tJtik['v2_id']}');
PHP, '.tmp_t02_tpl_act_par_');
            $isActiveParentV2 = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$tJtik['v2_id']}")->fetchColumn();
            $this->assertTrue(
                $isActiveParentV2 === 1,
                'Sesuai ADR-0024, Staff TU Prodi TI harus dapat mengaktifkan versi pada template Jurusan induk. Output: ' . $resActParent['stdout']
            );

            $resDelParent = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$resp = new \\Core\\Response();
register_shutdown_function(static function () use (\$resp): void {
    fwrite(STDERR, 'HTTP_CODE=' . \$resp->getStatusCode() . "\\n");
    echo json_encode(['flash' => \\App\\Helpers\\Flash::get('danger')], JSON_UNESCAPED_UNICODE);
});
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->delete(new \\Core\\Request(), \$resp, '{$tJtik['id']}');
PHP, '.tmp_t02_tpl_del_par_');
            $parentStillExists = (int) $this->db->query("SELECT COUNT(*) FROM document_templates WHERE id = {$tJtik['id']}")->fetchColumn();
            $delParentFlash = (string) (json_decode(trim($resDelParent['stdout']), true)['flash'] ?? '');
            $this->assertTrue(
                $parentStillExists === 1 && str_contains($resDelParent['stderr'], 'HTTP_CODE=403') && str_contains(strtolower($delParentFlash), 'akses ditolak'),
                'Staff TU Prodi TI harus diblokir (403) saat menghapus template Jurusan induk. Stderr: ' . $resDelParent['stderr'] . ', Flash: ' . $delParentFlash
            );

            // 5. Staff TU Jurusan JTIK (1001) DAPAT mengaktifkan versi template prodi anak TMD
            IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->activateVersion(new \\Core\\Request(), new \\Core\\Response(), '{$tTmd['id']}', '{$tTmd['v2_id']}');
PHP, '.tmp_t02_tpl_act_jur_');
            $isActiveTmdV2 = (int) $this->db->query("SELECT is_active FROM document_template_versions WHERE id = {$tTmd['v2_id']}")->fetchColumn();
            $this->assertTrue(
                $isActiveTmdV2 === 1,
                'Staff TU Jurusan JTIK harus dapat mengaktifkan versi template prodi anak TMD.'
            );

            // 6. Staff TU Jurusan JTM (1101) ditolak (403) mengunduh template JTIK
            $resJtmDl = IsolatedPhpRunner::run(<<<PHP
\\App\\Helpers\\Session::set('user_id', 1101);
\\App\\Helpers\\Session::set('role', 'staff_tu');
ob_start();
\$c = new \\App\\Controllers\\Staff\\TemplateController();
\$c->download(new \\Core\\Request(), new \\Core\\Response(), '{$tJtik['id']}');
\$out = ob_get_clean();
echo 'HTTP_CODE=' . http_response_code();
PHP, '.tmp_t02_tpl_dl_jtm_');
            $this->assertTrue(
                str_contains($resJtmDl['stdout'], 'HTTP_CODE=403'),
                'Staff TU Jurusan JTM harus ditolak (403) saat mengunduh template JTIK. Output: ' . $resJtmDl['stdout']
            );

            // 7. Katalog TemplateController::index() menyembunyikan tombol Unggah Versi Baru untuk template global & induk bagi Staff TU Prodi TI
            $resCatalogProdi = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['search' => 'TplAuthGlobal_{$suffix}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\TemplateController();
ob_start();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_tpl_idx_prodi_');
            $this->assertTrue(
                str_contains($resCatalogProdi['stdout'], "TplAuthGlobal_{$suffix}")
                    && !str_contains($resCatalogProdi['stdout'], 'data-id="' . $tGlobal['id'] . '"'),
                'Katalog Template Surat harus menyembunyikan tombol Unggah Versi Baru pada template global untuk Staff TU Prodi TI.'
            );
        } finally {
            if ($tplIds !== []) {
                $in = implode(',', array_map('intval', $tplIds));
                $this->db->exec("DELETE FROM document_template_versions WHERE template_id IN ({$in})");
                $this->db->exec("DELETE FROM document_templates WHERE id IN ({$in})");
            }
            if ($typeIds !== []) {
                $in = implode(',', array_map('intval', $typeIds));
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
        }
    }

    /**
     * Slice 2c: Dropdown template pada Ajukan Dokumen (SubmissionController::create) memakai doc_type_unit_ids
     * sehingga Staff TU Prodi tidak menerima kebocoran template prodi saudara.
     */
    public function testSubmissionCreateTemplateDropdownUsesDocTypeUnitIdsWithoutSiblingProdiLeak(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $tplIds = [];
        $typeIds = [];

        try {
            $sharedTypeId = $this->insertTempDocType([
                'name'             => "Jenis Shared Sub {$suffix}",
                'code'             => "T02-SUB-{$suffix}",
                'category'         => 'pejabat',
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1, // JTIK
            ]);
            $typeIds[] = $sharedTypeId;

            $tiTplName   = "SubTplTI_{$suffix}";
            $jtikTplName = "SubTplJTIK_{$suffix}";
            $tmdTplName  = "SubTplTMD_{$suffix}";
            $jtmTplName  = "SubTplJTM_{$suffix}";

            $tTi   = $this->insertTempTemplateWithVersions($sharedTypeId, 2, $tiTplName);
            $tJtik = $this->insertTempTemplateWithVersions($sharedTypeId, 1, $jtikTplName);
            $tTmd  = $this->insertTempTemplateWithVersions($sharedTypeId, 3, $tmdTplName);
            $tJtm  = $this->insertTempTemplateWithVersions($sharedTypeId, 101, $jtmTplName);
            $tplIds = [$tTi['id'], $tJtik['id'], $tTmd['id'], $tJtm['id']];

            // Staff TU Prodi TI (1002): hanya melihat template TI & JTIK (tidak bocor TMD maupun JTM)
            $resProdi = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['type' => '{$sharedTypeId}'];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\SubmissionController();
ob_start();
\$c->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_sub_prodi_');

            $htmlProdi = $resProdi['stdout'];
            $this->assertTrue(str_contains($htmlProdi, $tiTplName), 'Dropdown Ajukan Dokumen Prodi TI harus memuat template Prodi TI.');
            $this->assertTrue(str_contains($htmlProdi, $jtikTplName), 'Dropdown Ajukan Dokumen Prodi TI harus memuat template Jurusan induk JTIK.');
            $this->assertTrue(!str_contains($htmlProdi, $tmdTplName), 'Dropdown Ajukan Dokumen Prodi TI TIDAK BOLEH membocorkan template prodi saudara TMD.');
            $this->assertTrue(!str_contains($htmlProdi, $jtmTplName), 'Dropdown Ajukan Dokumen Prodi TI TIDAK BOLEH membocorkan template JTM.');

            // Staff TU Jurusan JTIK (1001): melihat TI, JTIK, dan TMD; tidak melihat JTM
            $resJurusan = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = ['type' => '{$sharedTypeId}'];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\SubmissionController();
ob_start();
\$c->create(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_sub_jur_');

            $htmlJurusan = $resJurusan['stdout'];
            $this->assertTrue(str_contains($htmlJurusan, $tiTplName), 'Dropdown Ajukan Dokumen Jurusan JTIK harus memuat template TI.');
            $this->assertTrue(str_contains($htmlJurusan, $jtikTplName), 'Dropdown Ajukan Dokumen Jurusan JTIK harus memuat template JTIK.');
            $this->assertTrue(str_contains($htmlJurusan, $tmdTplName), 'Dropdown Ajukan Dokumen Jurusan JTIK harus memuat template prodi anak TMD.');
            $this->assertTrue(!str_contains($htmlJurusan, $jtmTplName), 'Dropdown Ajukan Dokumen Jurusan JTIK TIDAK BOLEH membocorkan template JTM.');
        } finally {
            if ($tplIds !== []) {
                $in = implode(',', array_map('intval', $tplIds));
                $this->db->exec("DELETE FROM document_template_versions WHERE template_id IN ({$in})");
                $this->db->exec("DELETE FROM document_templates WHERE id IN ({$in})");
            }
            if ($typeIds !== []) {
                $in = implode(',', array_map('intval', $typeIds));
                $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
            }
        }
    }

    private function insertTempAuditLog(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (
                user_id, document_id, action, description, ip_address, academic_unit_id, changes_json, created_at
            ) VALUES (
                :user_id, :doc_id, :action, :description, :ip, :unit_id, :changes_json, NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'user_id'      => $attrs['user_id'],
            'doc_id'       => $attrs['document_id'] ?? null,
            'action'       => $attrs['action'],
            'description'  => $attrs['description'],
            'ip'           => $attrs['ip_address'] ?? '127.0.0.1',
            'unit_id'      => $attrs['academic_unit_id'] ?? null,
            'changes_json' => $attrs['changes_json'] ?? null,
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Slice 3a: Halaman Riwayat & Log (ActivityLogController & AuditLog) menerapkan isolasi unit dan peran:
     * - Staff TU Prodi TI hanya melihat log unit prodi-nya + alur dokumen Dosen dalam Jurusan induknya
     * - Staff TU Jurusan JTIK melihat seluruh unit dalam Jurusan induknya
     * - Staff TU Jurusan JTM hanya melihat log JTM
     * - Semuanya mengecualikan log Master Admin, jurusan lain, dan PIN/spesimen TTD pengguna lain.
     */
    public function testActivityLogEnforcesUnitRolePrivacyAndMasterAdminExclusionAcrossRoles(): void {
        $tag = 'T02LOG' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $auditIds = [];

        try {
            $docMhsTi = $this->insertTempDocument([
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
                'title'                      => "LogDocMhsTI {$tag}",
            ]);
            $docMhsTmd = $this->insertTempDocument([
                'document_type_id'           => 7,
                'created_by'                 => 4003,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 4003,
                'applicant_academic_unit_id' => 3,
                'status'                     => 'checking_staff',
                'title'                      => "LogDocMhsTMD {$tag}",
            ]);
            $docDosenJtik = $this->insertTempDocument([
                'document_type_id'           => 6,
                'created_by'                 => 1001,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'in_verification',
                'title'                      => "LogDocDosenJTIK {$tag}",
            ]);
            $docDosenJtm = $this->insertTempDocument([
                'document_type_id'           => 6,
                'created_by'                 => 1101,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 921,
                'applicant_academic_unit_id' => 101,
                'status'                     => 'in_verification',
                'title'                      => "LogDocDosenJTM {$tag}",
            ]);
            $docInternalTmd = $this->insertTempDocument([
                'document_type_id'           => 6,
                'created_by'                 => 1003,
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => null,
                'applicant_academic_unit_id' => 3, // Prodi saudara TMD
                'status'                     => 'in_verification',
                'title'                      => "LogDocInternalTMD {$tag}",
            ]);
            $docIds = [$docMhsTi, $docMhsTmd, $docDosenJtik, $docDosenJtm, $docInternalTmd];

            $idMhsTi = $this->insertTempAuditLog([
                'user_id'          => 1,
                'document_id'      => $docMhsTi,
                'action'           => 'SUBMIT_DOCUMENT',
                'description'      => "{$tag}_MHS_TI",
                'academic_unit_id' => 2,
            ]);
            $idMhsTmd = $this->insertTempAuditLog([
                'user_id'          => 4003,
                'document_id'      => $docMhsTmd,
                'action'           => 'SUBMIT_DOCUMENT',
                'description'      => "{$tag}_MHS_TMD",
                'academic_unit_id' => 3,
            ]);
            $idDosenJtikDoc = $this->insertTempAuditLog([
                'user_id'          => 1001,
                'document_id'      => $docDosenJtik,
                'action'           => 'FORWARD_DOCUMENT',
                'description'      => "{$tag}_DOSEN_JTIK_DOC",
                'academic_unit_id' => 1,
            ]);
            $idDosenJtikReq = $this->insertTempAuditLog([
                'user_id'          => 4,
                'document_id'      => null,
                'action'           => 'SUBMIT_LECTURER_REQUEST',
                'description'      => "{$tag}_DOSEN_JTIK_REQ",
                'academic_unit_id' => 1,
            ]);
            $idDosenJtikRejectReq = $this->insertTempAuditLog([
                'user_id'          => 1001,
                'document_id'      => null,
                'action'           => 'REJECT_LECTURER_REQUEST',
                'description'      => "{$tag}_DOSEN_JTIK_REJECT_REQ",
                'academic_unit_id' => 1,
            ]);
            $idDosenJtmDoc = $this->insertTempAuditLog([
                'user_id'          => 1101,
                'document_id'      => $docDosenJtm,
                'action'           => 'FORWARD_DOCUMENT',
                'description'      => "{$tag}_DOSEN_JTM_DOC",
                'academic_unit_id' => 101,
            ]);
            $idMasterAdmin = $this->insertTempAuditLog([
                'user_id'          => 900,
                'document_id'      => null,
                'action'           => 'master_admin.user_update',
                'description'      => "{$tag}_MASTER_ADMIN",
                'academic_unit_id' => 2,
            ]);
            $idOtherPin = $this->insertTempAuditLog([
                'user_id'          => 1,
                'document_id'      => null,
                'action'           => 'settings.pin_updated',
                'description'      => "{$tag}_OTHER_PIN",
                'academic_unit_id' => 2,
            ]);
            $idOtherSig = $this->insertTempAuditLog([
                'user_id'          => 4,
                'document_id'      => null,
                'action'           => 'dosen.settings.signature_updated',
                'description'      => "{$tag}_OTHER_SIG",
                'academic_unit_id' => 1,
            ]);
            $idJtmUnit = $this->insertTempAuditLog([
                'user_id'          => 1101,
                'document_id'      => null,
                'action'           => 'auth.login',
                'description'      => "{$tag}_JTM_LOGIN",
                'academic_unit_id' => 101,
            ]);
            $idInternalTmd = $this->insertTempAuditLog([
                'user_id'          => 1003,
                'document_id'      => $docInternalTmd,
                'action'           => 'SUBMIT_DOCUMENT',
                'description'      => "{$tag}_INTERNAL_TMD",
                'academic_unit_id' => 3,
            ]);
            $auditIds = [
                $idMhsTi, $idMhsTmd, $idDosenJtikDoc, $idDosenJtikReq, $idDosenJtikRejectReq,
                $idDosenJtmDoc, $idMasterAdmin, $idOtherPin, $idOtherSig, $idJtmUnit, $idInternalTmd,
            ];

            $renderLogsHtml = static function (int $staffUserId, string $tab, string $search): string {
                $getExport = var_export(['tab' => $tab, 'q' => $search, 'periode' => 'semua'], true);
                $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_GET = {$getExport};
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\ActivityLogController();
ob_start();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_logs_');
                if ($res['code'] !== 0) {
                    throw new RuntimeException('ActivityLogController::index gagal: ' . $res['stderr']);
                }
                return $res['stdout'];
            };

            // 1. Staff TU Prodi TI (1002): tab aktivitas & pengaturan
            $htmlProdiAkt = $renderLogsHtml(1002, 'aktivitas', $tag);
            $htmlProdiSet = $renderLogsHtml(1002, 'pengaturan', $tag);
            $this->assertTrue(str_contains($htmlProdiAkt, "{$tag}_MHS_TI"), 'Staff TU Prodi TI harus melihat log dokumen Mahasiswa TI.');
            $this->assertTrue(str_contains($htmlProdiAkt, "{$tag}_DOSEN_JTIK_DOC"), 'Staff TU Prodi TI harus melihat log dokumen Dosen Jurusan induk JTIK.');
            $this->assertTrue(str_contains($htmlProdiAkt, "{$tag}_DOSEN_JTIK_REQ"), 'Staff TU Prodi TI harus melihat log permintaan Dosen Jurusan induk JTIK.');
            $this->assertTrue(str_contains($htmlProdiAkt, "{$tag}_DOSEN_JTIK_REJECT_REQ"), 'Staff TU Prodi TI harus melihat log REJECT_LECTURER_REQUEST Jurusan induk JTIK.');
            $this->assertTrue(!str_contains($htmlProdiAkt, "{$tag}_MHS_TMD"), 'Staff TU Prodi TI TIDAK BOLEH melihat log dokumen Mahasiswa prodi saudara TMD.');
            $this->assertTrue(!str_contains($htmlProdiAkt, "{$tag}_INTERNAL_TMD"), 'Staff TU Prodi TI TIDAK BOLEH melihat log dokumen unit_internal prodi saudara TMD.');
            $this->assertTrue(!str_contains($htmlProdiAkt, "{$tag}_DOSEN_JTM_DOC"), 'Staff TU Prodi TI TIDAK BOLEH melihat log dokumen Dosen jurusan lain JTM.');
            $this->assertTrue(!str_contains($htmlProdiAkt, "{$tag}_JTM_LOGIN"), 'Staff TU Prodi TI TIDAK BOLEH melihat log aktivitas JTM.');
            $this->assertTrue(!str_contains($htmlProdiAkt, "{$tag}_MASTER_ADMIN"), 'Staff TU Prodi TI TIDAK BOLEH melihat log Master Admin.');
            $this->assertTrue(!str_contains($htmlProdiSet, "{$tag}_OTHER_PIN"), 'Staff TU Prodi TI TIDAK BOLEH melihat log PIN privat pengguna lain.');
            $this->assertTrue(!str_contains($htmlProdiSet, "{$tag}_OTHER_SIG"), 'Staff TU Prodi TI TIDAK BOLEH melihat log spesimen TTD privat pengguna lain.');

            // 2. Staff TU Jurusan JTIK (1001): melihat TI, TMD, Dosen JTIK; tidak melihat JTM, Master Admin, PIN/TTD lain
            $htmlJurAkt = $renderLogsHtml(1001, 'aktivitas', $tag);
            $htmlJurSet = $renderLogsHtml(1001, 'pengaturan', $tag);
            $this->assertTrue(str_contains($htmlJurAkt, "{$tag}_MHS_TI"), 'Staff TU Jurusan JTIK harus melihat log Mahasiswa TI.');
            $this->assertTrue(str_contains($htmlJurAkt, "{$tag}_MHS_TMD"), 'Staff TU Jurusan JTIK harus melihat log Mahasiswa TMD.');
            $this->assertTrue(str_contains($htmlJurAkt, "{$tag}_DOSEN_JTIK_DOC"), 'Staff TU Jurusan JTIK harus melihat log Dosen JTIK.');
            $this->assertTrue(!str_contains($htmlJurAkt, "{$tag}_DOSEN_JTM_DOC"), 'Staff TU Jurusan JTIK TIDAK BOLEH melihat log Dosen JTM.');
            $this->assertTrue(!str_contains($htmlJurAkt, "{$tag}_JTM_LOGIN"), 'Staff TU Jurusan JTIK TIDAK BOLEH melihat log JTM.');
            $this->assertTrue(!str_contains($htmlJurAkt, "{$tag}_MASTER_ADMIN"), 'Staff TU Jurusan JTIK TIDAK BOLEH melihat log Master Admin.');
            $this->assertTrue(!str_contains($htmlJurSet, "{$tag}_OTHER_PIN"), 'Staff TU Jurusan JTIK TIDAK BOLEH melihat log PIN privat pengguna lain.');
            $this->assertTrue(!str_contains($htmlJurSet, "{$tag}_OTHER_SIG"), 'Staff TU Jurusan JTIK TIDAK BOLEH melihat log spesimen TTD privat pengguna lain.');

            // 3. Staff TU Jurusan JTM (1101): hanya melihat log JTM; tidak melihat JTIK, TI, TMD, Master Admin
            $htmlJtmAkt = $renderLogsHtml(1101, 'aktivitas', $tag);
            $this->assertTrue(str_contains($htmlJtmAkt, "{$tag}_DOSEN_JTM_DOC"), 'Staff TU Jurusan JTM harus melihat log Dosen JTM.');
            $this->assertTrue(str_contains($htmlJtmAkt, "{$tag}_JTM_LOGIN"), 'Staff TU Jurusan JTM harus melihat log aktivitas JTM.');
            $this->assertTrue(!str_contains($htmlJtmAkt, "{$tag}_MHS_TI"), 'Staff TU Jurusan JTM TIDAK BOLEH melihat log Mahasiswa TI.');
            $this->assertTrue(!str_contains($htmlJtmAkt, "{$tag}_DOSEN_JTIK_DOC"), 'Staff TU Jurusan JTM TIDAK BOLEH melihat log Dosen JTIK.');
            $this->assertTrue(!str_contains($htmlJtmAkt, "{$tag}_DOSEN_JTIK_REJECT_REQ"), 'Staff TU Jurusan JTM TIDAK BOLEH melihat log REJECT_LECTURER_REQUEST JTIK.');
            $this->assertTrue(!str_contains($htmlJtmAkt, "{$tag}_MASTER_ADMIN"), 'Staff TU Jurusan JTM TIDAK BOLEH melihat log Master Admin.');

            // 4. Dropdown Pelaku (getDistinctActors) tidak membocorkan Master Admin
            $auditModel = new AuditLog();
            $staffSubModel = new StaffSubmission();
            $prodiCtx = $staffSubModel->staffContext(1002);
            $prodiCtx['viewer_user_id'] = 1002;
            $actors = $auditModel->getDistinctActors($prodiCtx);
            foreach ($actors as $actor) {
                $this->assertTrue(
                    ($actor['role_label'] ?? '') !== 'Master Admin',
                    'getDistinctActors(unitScope) tidak boleh memuat Master Admin.'
                );
            }
        } finally {
            if ($auditIds !== []) {
                $in = implode(',', array_map('intval', $auditIds));
                TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($in): void {
                    $pdo->exec("DELETE FROM audit_logs WHERE id IN ({$in})");
                }, false);
            }
            $this->deleteTempDocuments($docIds);
        }
    }

    /**
     * Slice 3b: Modal detail log di view staff/activity-logs/index.php men-escape seluruh nilai dinamis
     * (komponen, no_dokumen, nama tahap alur) dengan aman tanpa menyuntikkan HTML mentah ke innerHTML.
     */
    public function testActivityLogDetailModalEscapesDynamicValuesAgainstStoredXss(): void {
        $viewSource = (string) file_get_contents(BASE_PATH . '/app/Views/staff/activity-logs/index.php');
        $this->assertTrue($viewSource !== '', 'View staff/activity-logs/index.php harus terbaca.');

        // Pastikan tidak ada penyisipan string dinamis mentah via innerHTML di openLogDetailModal
        $this->assertTrue(
            !preg_match('/modalAktivitas[^;]*\.innerHTML\s*=/i', $viewSource),
            'modalAktivitas tidak boleh merender log.komponen/aktivitas_label lewat innerHTML mentah (rawan Stored XSS).'
        );
        $this->assertTrue(
            !preg_match('/modalKode[^;]*\.innerHTML\s*=/i', $viewSource),
            'modalKode tidak boleh merender log.no_dokumen lewat innerHTML mentah (rawan Stored XSS).'
        );
        $this->assertTrue(
            !preg_match('/flowContent[^;]*\.innerHTML\s*=\s*beforeHtml/i', $viewSource),
            'modalFlowContent tidak boleh merender s.name lewat konkatenasi innerHTML mentah (rawan Stored XSS).'
        );

        // Uji render HTML view dengan payload XSS di komponen, no_dokumen, dan nama tahap alur
        $xssKomponen = '<img src=x onerror=alert("komponen")>';
        $xssKode     = '<svg/onload=alert("kode")>';
        $xssStep     = '<script>alert("step")</script>';

        ob_start();
        $tab = 'alur';
        $subtab = 'per_dokumen';
        $search = '';
        $periode = '30';
        $pelaku = 'all';
        $prodi = 'all';
        $badgeCounts = ['aktivitas' => 0, 'alur' => 1, 'dosen' => 0, 'pengaturan' => 0];
        $subfilterCountsAktivitas = ['semua' => 0, 'pemeriksaan' => 0, 'pengajuan' => 0, 'nomor' => 0, 'alur' => 0];
        $subfilterCountsAlur = ['per_dokumen' => 1, 'alur_default' => 0];
        $logs = [[
            'id'                    => 7777,
            'waktu_tanggal'         => '17 November 2026',
            'waktu_jam'             => '11.00',
            'pelaku_name'           => 'Staff Uji',
            'pelaku_role'           => 'Admin Prodi',
            'aktivitas_label'       => 'Ubah Alur',
            'aktivitas_badge_class' => 'badge-flow-change',
            'komponen'              => $xssKomponen,
            'dokumen_title'         => 'Dokumen Uji XSS',
            'no_dokumen'            => $xssKode,
            'catatan'               => '-',
            'alasan'                => 'Alasan uji',
            'ip_address'            => '127.0.0.1',
            'doc_id'                => 1,
            'flow_before'           => [['name' => $xssStep, 'status' => 'normal']],
            'flow_after'            => [['name' => $xssStep, 'status' => 'modified']],
        ]];
        $totalFiltered = 1;
        $currentPage = 1;
        $totalPages = 1;
        $perPage = 7;
        $startRow = 1;
        $endRow = 1;
        $staffRoleBadge = 'Admin Prodi Teknik Informatika';
        $unitName = 'Teknik Informatika';
        $pelakuList = [];

        require BASE_PATH . '/app/Views/staff/activity-logs/index.php';
        $renderedHtml = (string) ob_get_clean();

        $this->assertTrue(!str_contains($renderedHtml, $xssKomponen), 'Payload XSS komponen tidak boleh tampil mentah di HTML.');
        $this->assertTrue(!str_contains($renderedHtml, $xssKode), 'Payload XSS no_dokumen tidak boleh tampil mentah di HTML.');
        $this->assertTrue(!str_contains($renderedHtml, $xssStep), 'Payload XSS nama tahap alur tidak boleh tampil mentah di HTML.');
    }

    /**
     * Slice 4a: Beranda mengecualikan dokumen buatan sendiri (created_by) agar angka & daftar antrean
     * sinkron dengan Antrean Dokumen, serta menghitung Tiket Permintaan Dosen baru hanya untuk Jurusan induk.
     */
    public function testBerandaSyncsWithQueueByExcludingOwnCreatedDocumentsAndScopesLecturerRequestsByJurusan(): void {
        $tag = 'T02BRD' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $ticketIds = [];

        try {
            $baselineProdiStats = $this->documentModel->getStaffDashboardStats(2, 'prodi', 1002);
            $baselineJurStats   = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 1001);
            $baselineJtmStats   = $this->documentModel->getStaffDashboardStats(101, 'jurusan', 1101);

            // Sisipkan dokumen sangat lama (2020-01-01) dibuat oleh Staff TU Prodi TI (1002) sendiri -> HARUS dikecualikan
            $ownDocCode = "{$tag}-OWN";
            $ownDocId = $this->insertTempDocument([
                'code'                       => $ownDocCode,
                'title'                      => "Dokumen Sendiri {$tag}",
                'document_type_id'           => 2, // SP-MAGANG-TI (review_scope = prodi)
                'created_by'                 => 1002,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $this->db->exec("UPDATE documents SET created_at = '2020-01-01 08:00:00' WHERE id = {$ownDocId}");
            $docIds[] = $ownDocId;

            // Sisipkan dokumen sangat lama (2020-01-02) dibuat oleh Mahasiswa TI (1) -> HARUS tampil
            $studentDocCode = "{$tag}-MHS";
            $studentDocId = $this->insertTempDocument([
                'code'                       => $studentDocCode,
                'title'                      => "Dokumen Mahasiswa {$tag}",
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $this->db->exec("UPDATE documents SET created_at = '2020-01-02 08:00:00' WHERE id = {$studentDocId}");
            $docIds[] = $studentDocId;

            // Sisipkan dokumen waiting_signature buatan sendiri (1002) -> HARUS dikecualikan dari counter Beranda 1002
            $ownWaitingId = $this->insertTempDocument([
                'code'                       => "{$tag}-OWNW",
                'title'                      => "Dokumen Sendiri Menunggu {$tag}",
                'document_type_id'           => 2,
                'created_by'                 => 1002,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'waiting_signature',
            ]);
            $docIds[] = $ownWaitingId;

            // Sisipkan 1 tiket permintaan dosen 'baru' dari Dosen JTIK (user 4) dan 1 dari Dosen JTM (user 921)
            $stmtTicket = $this->db->prepare("
                INSERT INTO permintaan_dosen (
                    request_code, title, document_type_id, requester_id, purpose, status, created_at, updated_at
                ) VALUES (
                    :code, :title, 6, :requester_id, 'Uji Tiket 02', 'baru', NOW(), NOW()
                )
                RETURNING id
            ");
            $stmtTicket->execute([
                'code'         => "PMT-{$tag}-JTIK",
                'title'        => "Tiket Dosen JTIK {$tag}",
                'requester_id' => 4,
            ]);
            $ticketIds[] = (int) $stmtTicket->fetchColumn();

            $stmtTicket->execute([
                'code'         => "PMT-{$tag}-JTM",
                'title'        => "Tiket Dosen JTM {$tag}",
                'requester_id' => 921,
            ]);
            $ticketIds[] = (int) $stmtTicket->fetchColumn();

            // 1. Verifikasi sinkronisasi angka Beranda vs Antrean Dokumen untuk Staff TU Prodi TI (1002)
            $prodiStats = $this->documentModel->getStaffDashboardStats(2, 'prodi', 1002);
            $queueCounts = $this->documentModel->getStaffQueueCounts(2, 'prodi', 1002);
            $this->assertTrue(
                $prodiStats['count_checking_staff'] === $queueCounts['needs_review'],
                "Beranda count_checking_staff ({$prodiStats['count_checking_staff']}) harus sama persis dengan Antrean needs_review ({$queueCounts['needs_review']})."
            );
            $this->assertTrue(
                $prodiStats['count_in_process'] === $queueCounts['in_progress'],
                "Beranda count_in_process ({$prodiStats['count_in_process']}) harus sama persis dengan Antrean in_progress ({$queueCounts['in_progress']})."
            );
            $this->assertTrue(
                $prodiStats['count_waiting_signature'] === $queueCounts['waiting_signature'],
                "Beranda count_waiting_signature ({$prodiStats['count_waiting_signature']}) harus sama persis dengan Antrean waiting_signature ({$queueCounts['waiting_signature']})."
            );

            // 2. Verifikasi getOldestStaffQueueDocuments mengecualikan dokumen buatan sendiri
            $oldest = $this->documentModel->getOldestStaffQueueDocuments(2, 'prodi', 5, 1002);
            $oldestCodes = array_column($oldest, 'code');
            $this->assertTrue(in_array($studentDocCode, $oldestCodes, true), 'Daftar dokumen terlama Beranda harus menampilkan dokumen Mahasiswa TI.');
            $this->assertTrue(!in_array($ownDocCode, $oldestCodes, true), 'Daftar dokumen terlama Beranda TIDAK BOLEH menampilkan dokumen buatan Staff TU sendiri.');

            // 3. Verifikasi isolasi hitungan Tiket Permintaan Dosen baru per Jurusan induk
            $jurStats = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 1001);
            $jtmStats = $this->documentModel->getStaffDashboardStats(101, 'jurusan', 1101);
            $this->assertTrue(
                $prodiStats['count_new_lecturer_requests'] === $baselineProdiStats['count_new_lecturer_requests'] + 1,
                'Staff TU Prodi TI hanya boleh menghitung tiket permintaan dosen baru Jurusan JTIK (+1, bukan +2).'
            );
            $this->assertTrue(
                $jurStats['count_new_lecturer_requests'] === $baselineJurStats['count_new_lecturer_requests'] + 1,
                'Staff TU Jurusan JTIK hanya boleh menghitung tiket permintaan dosen baru Jurusan JTIK (+1, bukan +2).'
            );
            $this->assertTrue(
                $jtmStats['count_new_lecturer_requests'] === $baselineJtmStats['count_new_lecturer_requests'] + 1,
                'Staff TU Jurusan JTM hanya boleh menghitung tiket permintaan dosen baru Jurusan JTM (+1, bukan +2).'
            );

            // 4. Verifikasi render HTML BerandaController::index() untuk Staff TU Prodi TI (1002)
            $resBeranda = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\BerandaController();
ob_start();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_beranda_');
            $this->assertTrue($resBeranda['code'] === 0, 'BerandaController::index gagal: ' . $resBeranda['stderr']);
            $this->assertTrue(str_contains($resBeranda['stdout'], $studentDocCode), 'HTML Beranda harus menampilkan dokumen antrean Mahasiswa TI.');
            $this->assertTrue(!str_contains($resBeranda['stdout'], $ownDocCode), 'HTML Beranda TIDAK BOLEH menampilkan dokumen buatan sendiri.');
        } finally {
            if ($ticketIds !== []) {
                $in = implode(',', array_map('intval', $ticketIds));
                $this->db->exec("DELETE FROM permintaan_dosen WHERE id IN ({$in})");
            }
            $this->deleteTempDocuments($docIds);
        }
    }

    /**
     * Slice 4b: BerandaController dan Document gagal-tertutup (fail-closed) tanpa fallback unit 2 atau 1
     * bila akun Staff TU belum terhubung ke Unit Akademik mana pun.
     */
    public function testBerandaFailsClosedWithoutHardcodedUnitFallbackWhenStaffUnassigned(): void {
        $email = 'staff.unassigned.' . bin2hex(random_bytes(4)) . '@politeknik.ac.id';
        $stmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active, created_at, updated_at)
            VALUES (:email, 'secret', 'staff_tu', 1, NOW(), NOW())
            RETURNING id
        ");
        $stmt->execute(['email' => $email]);
        $unassignedUserId = (int) $stmt->fetchColumn();

        try {
            // 1. Model seam fail-closed
            $zeroStats = $this->documentModel->getStaffDashboardStats(0, 'prodi', $unassignedUserId);
            foreach ($zeroStats as $k => $v) {
                $this->assertTrue($v === 0, "getStaffDashboardStats(0) harus mengembalikan 0 untuk {$k}, didapat: {$v}");
            }
            $emptyDocs = $this->documentModel->getOldestStaffQueueDocuments(0, 'prodi', 5, $unassignedUserId);
            $this->assertTrue($emptyDocs === [], 'getOldestStaffQueueDocuments(0) harus mengembalikan array kosong.');

            // 2. Controller seam BerandaController::index() fail-closed tanpa fallback unit 2 atau 1
            $resUnassigned = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', {$unassignedUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\BerandaController();
ob_start();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_t02_beranda_unassigned_');
            $this->assertTrue($resUnassigned['code'] === 0, 'BerandaController::index untuk akun tanpa unit gagal: ' . $resUnassigned['stderr']);
            $html = $resUnassigned['stdout'];
            $this->assertTrue(
                str_contains($html, 'Tidak ada antrean dokumen'),
                'Beranda akun Staff TU tanpa unit harus fail-closed dan menampilkan empty state (bukan antrean unit 2/1).'
            );
            $this->assertTrue(
                !preg_match('/Permintaan Dosen<\/span>\s*<span[^>]*>\s*[1-9]\d*\s*<\/span>/si', $html),
                'Beranda akun Staff TU tanpa unit tidak boleh menampilkan hitungan Permintaan Dosen non-nol.'
            );
            $this->assertTrue(
                !str_contains($html, 'Teknik Informatika'),
                'Beranda akun Staff TU tanpa unit tidak boleh menampilkan fallback unit hardcoded Teknik Informatika.'
            );
        } finally {
            $this->db->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $unassignedUserId]);
        }
    }
}
