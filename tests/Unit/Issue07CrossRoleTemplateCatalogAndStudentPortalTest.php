<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\MyDocumentController;
use App\Controllers\Mahasiswa\SubmissionController;
use App\Controllers\Mahasiswa\TemplateController;
use App\Helpers\Session;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Submission;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;

/**
 * Test Suite untuk Issue 07:
 * Katalog Template Lintas Peran (/templates/*) & Penyempurnaan Portal Mahasiswa.
 */
class Issue07CrossRoleTemplateCatalogAndStudentPortalTest {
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
            'testTemplateCatalogUsesRoleAdaptiveLayoutAndScopesWithoutHardcodedUnit2',
            'testTemplateDetailHidesSubmitCtaForNonMahasiswaRoles',
            'testTemplateCatalogCategoryFilterMatchesDbCategoryBadgesAndSyncsSearch',
            'testStudentSubmissionValidatesUnitPositiveIncludingLainnyaAndRejectsTandaTanganMandiri',
            'testStudentSubmissionDirectToDosenPredicateMatchesBetweenViewAndStore',
            'testDefaultRouteStepsResolvesGenericDosenAssignedUserAndKetuaJurusanAccurately',
            'testSelfSignedFiltersOnlySignedAppliesTypeFilterAndShowsActualFileSize',
            'testCompletedCategoryPillsVerifierColumnAndOfficialLetterNumberSearch',
            'testMyDocumentsDropdownScopedToStudentUnitNoDuplicateInProgressTabsAndRealPagination',
            'testStudentDetailDownloadUrlNoInlineNoPreviewAuditLogAndNoDeadWithdrawCode',
            'testStudentDetailStoppedStepsJurusanLabelWithdrawalInfoDeterministicCompletedAtAndSelfSignBreadcrumb',
            'testDashboardCompletedMetricExcludesSelfSignedDocuments',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function createCapturingTemplateController(?array &$captured): TemplateController {
        $captured = null;
        return new class($captured) extends TemplateController {
            private $cap;
            public function __construct(&$cap) {
                $this->cap = &$cap;
            }
            public function render(string $view, array $data = [], string $layout = 'app'): void {
                $this->cap = ['view' => $view, 'data' => $data, 'layout' => $layout];
            }
            public function redirect(string $url): void {
                $this->cap = ['redirect' => $url];
            }
        };
    }

    public function testTemplateCatalogUsesRoleAdaptiveLayoutAndScopesWithoutHardcodedUnit2(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Buat 2 template sementara di unit berbeda: Unit 2 (TI) dan Unit 101 (JTM)
        $createdTypeIds = [];
        $createdTplIds = [];
        try {
            $stmtType = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES (:name, :code, 'pejabat', 'jurusan', :unit_id, 1, 1)
                RETURNING id
            ");
            $stmtTpl = $this->db->prepare("
                INSERT INTO document_templates (document_type_id, academic_unit_id, name, category_label, description, file_path, version, uploaded_by, is_active)
                VALUES (:type_id, :unit_id, :name, 'Kegiatan', 'Template uji lintas peran', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
                RETURNING id
            ");

            $codeJtm = 'TEST-I07-JTM-' . uniqid();
            $stmtType->execute(['name' => 'Surat Uji JTM Issue07', 'code' => $codeJtm, 'unit_id' => 101]);
            $typeJtmId = (int) $stmtType->fetchColumn();
            $createdTypeIds[] = $typeJtmId;

            $stmtTpl->execute(['type_id' => $typeJtmId, 'unit_id' => 101, 'name' => 'Template Uji JTM Issue07']);
            $tplJtmId = (int) $stmtTpl->fetchColumn();
            $createdTplIds[] = $tplJtmId;

            // 1. Master Admin harus mendapat layout 'admin' dan melihat template JTM (unit 101) meski academic_unit_id kosong
            Session::set('user_id', 900);
            Session::set('role', 'master_admin');
            Session::set('academic_unit_id', null);
            Session::set('user', ['id' => 900, 'role' => 'master_admin', 'academic_unit_id' => null]);

            $captured = null;
            $ctrl = $this->createCapturingTemplateController($captured);
            $_GET = [];
            $ctrl->index(new Request(), new Response());

            if (($captured['layout'] ?? '') !== 'admin') {
                throw new RuntimeException("Master Admin harus memakai layout 'admin', didapat: " . var_export($captured['layout'] ?? null, true));
            }
            $adminTplIds = array_map(static fn($r) => (int) ($r['id'] ?? 0), $captured['data']['templates'] ?? []);
            if (!in_array($tplJtmId, $adminTplIds, true)) {
                throw new RuntimeException('Master Admin harus melihat template seluruh unit termasuk unit 101 (JTM).');
            }

            // 2. Dosen unit 101 (JTM) harus mendapat layout 'dosen' dan melihat template JTM, bukan fallback unit 2 (TI)
            Session::set('user_id', 921);
            Session::set('role', 'dosen');
            Session::set('academic_unit_id', 101);
            Session::set('user', ['id' => 921, 'role' => 'dosen', 'academic_unit_id' => 101]);

            $captured = null;
            $ctrl = $this->createCapturingTemplateController($captured);
            $_GET = [];
            $ctrl->index(new Request(), new Response());

            if (($captured['layout'] ?? '') !== 'dosen') {
                throw new RuntimeException("Dosen harus memakai layout 'dosen', didapat: " . var_export($captured['layout'] ?? null, true));
            }
            $dosenTplIds = array_map(static fn($r) => (int) ($r['id'] ?? 0), $captured['data']['templates'] ?? []);
            if (!in_array($tplJtmId, $dosenTplIds, true)) {
                throw new RuntimeException('Dosen unit 101 harus melihat template unit 101.');
            }

            // 3. Staff TU harus mendapat layout 'staff'
            Session::set('user_id', 2);
            Session::set('role', 'staff_tu');
            Session::set('academic_unit_id', 2);
            Session::set('user', ['id' => 2, 'role' => 'staff_tu', 'academic_unit_id' => 2]);

            $captured = null;
            $ctrl = $this->createCapturingTemplateController($captured);
            $_GET = [];
            $ctrl->index(new Request(), new Response());

            if (($captured['layout'] ?? '') !== 'staff') {
                throw new RuntimeException("Staff TU harus memakai layout 'staff', didapat: " . var_export($captured['layout'] ?? null, true));
            }

            // 4. Non-Master-Admin tanpa academic_unit_id (0/null) TIDAK boleh fallback ke unit 2 (TI)
            Session::set('user_id', 1);
            Session::set('role', 'mahasiswa');
            Session::set('academic_unit_id', 0);
            Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => null]);

            $captured = null;
            $ctrl = $this->createCapturingTemplateController($captured);
            $_GET = [];
            $ctrl->index(new Request(), new Response());

            if (($captured['layout'] ?? '') !== 'app') {
                throw new RuntimeException("Mahasiswa harus memakai layout 'app', didapat: " . var_export($captured['layout'] ?? null, true));
            }
            foreach (($captured['data']['templates'] ?? []) as $row) {
                $rowUnitId = isset($row['academic_unit_id']) ? (int) $row['academic_unit_id'] : 0;
                if ($rowUnitId === 2) {
                    throw new RuntimeException('Pengguna tanpa academic_unit_id tidak boleh jatuh ke fallback hardcoded unit ID 2 (TI).');
                }
            }
        } finally {
            foreach ($createdTplIds as $id) {
                $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $id]);
            }
            foreach ($createdTypeIds as $id) {
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $id]);
            }
        }
    }

    public function testTemplateDetailHidesSubmitCtaForNonMahasiswaRoles(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $tpl = [
            'id'                 => 1,
            'document_type_id'   => 1,
            'name'               => 'Surat Pengantar Magang',
            'category'           => 'pejabat',
            'category_badge'     => 'Magang',
            'version'            => 'v2.1',
            'updated_at'         => '2026-10-12 09:00:00',
            'file_path'          => 'storage/templates/template_pengantar_magang.pdf',
            'file_name'          => 'template_pengantar_magang.pdf',
            'file_format_label'  => 'PDF',
            'can_preview_inline' => true,
            'file_size_formatted'=> '12 KB',
        ];

        $renderDetail = static function (array $vars): string {
            extract($vars);
            ob_start();
            include BASE_PATH . '/app/Views/mahasiswa/templates/detail.php';
            return (string) ob_get_clean();
        };

        // Mahasiswa melihat tombol Ajukan
        Session::set('role', 'mahasiswa');
        Session::set('user', ['id' => 1, 'role' => 'mahasiswa']);
        $htmlMhs = $renderDetail(['template' => $tpl, 'canSubmitDocument' => true]);
        if (!str_contains($htmlMhs, 'class="btn-detail-submit"')) {
            throw new RuntimeException('Mahasiswa harus melihat tombol Ajukan Dokumen pada detail template.');
        }

        // Dosen / Staff TU / Master Admin TIDAK boleh melihat tombol Ajukan
        foreach (['dosen', 'staff_tu', 'master_admin'] as $role) {
            Session::set('role', $role);
            Session::set('user', ['id' => 900, 'role' => $role]);
            $htmlOther = $renderDetail(['template' => $tpl, 'canSubmitDocument' => false]);
            if (str_contains($htmlOther, 'class="btn-detail-submit"')) {
                throw new RuntimeException("Peran {$role} tidak boleh melihat tombol Ajukan Dokumen pada detail template.");
            }
        }
    }

    public function testTemplateCatalogCategoryFilterMatchesDbCategoryBadgesAndSyncsSearch(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $createdTypeId = 0;
        $createdTplId = 0;
        try {
            $stmtType = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES ('Surat Uji Filter Kegiatan', :code, 'pejabat', 'prodi', 2, 1, 1)
                RETURNING id
            ");
            $stmtType->execute(['code' => 'TEST-I07-CAT-' . uniqid()]);
            $createdTypeId = (int) $stmtType->fetchColumn();

            $stmtTpl = $this->db->prepare("
                INSERT INTO document_templates (document_type_id, academic_unit_id, name, category_label, description, file_path, version, uploaded_by, is_active)
                VALUES (:type_id, 2, 'Template Khusus Lomba Nasional', 'Kegiatan', 'Deskripsi unik XYZ987', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
                RETURNING id
            ");
            $stmtTpl->execute(['type_id' => $createdTypeId]);
            $createdTplId = (int) $stmtTpl->fetchColumn();

            Session::set('user_id', 1);
            Session::set('role', 'mahasiswa');
            Session::set('academic_unit_id', 2);
            Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);

            $captured = null;
            $ctrl = $this->createCapturingTemplateController($captured);
            $_GET = ['category' => 'kegiatan', 'search' => 'XYZ987'];
            $ctrl->index(new Request(), new Response());

            $ids = array_map(static fn($r) => (int) ($r['id'] ?? 0), $captured['data']['templates'] ?? []);
            if (!in_array($createdTplId, $ids, true)) {
                throw new RuntimeException('Filter category=kegiatan + search=XYZ987 harus mencocokkan template DB dengan category_badge Kegiatan.');
            }

            // Pastikan view index menyinkronkan input pencarian ke href pill kategori saat diketik
            $viewSrc = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/templates/index.php') ?: '';
            if (!str_contains($viewSrc, 'pill-item') || !str_contains($viewSrc, 'searchParams')) {
                throw new RuntimeException('View katalog /templates harus menyinkronkan kata kunci pencarian ke tautan pill kategori.');
            }
        } finally {
            $_GET = [];
            if ($createdTplId > 0) {
                $this->db->prepare('DELETE FROM document_templates WHERE id = :id')->execute(['id' => $createdTplId]);
            }
            if ($createdTypeId > 0) {
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $createdTypeId]);
            }
        }
    }

    public function testStudentSubmissionValidatesUnitPositiveIncludingLainnyaAndRejectsTandaTanganMandiri(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // 1. validateUpload harus menolak 'lainnya' bila academic_unit_id <= 0
        Session::set('user_id', 1);
        Session::set('role', 'mahasiswa');
        Session::set('academic_unit_id', 0);
        Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 0]);

        $capturedJson = null;
        $ctrl = new class($capturedJson) extends SubmissionController {
            private $cap;
            public function __construct(&$cap) {
                parent::__construct();
                $this->cap = &$cap;
            }
            public function json(array $data, int $statusCode = 200): void {
                $this->cap = ['data' => $data, 'status' => $statusCode];
            }
        };

        $_POST = ['document_type_id' => 'lainnya'];
        $_GET = [];
        $_FILES = [];
        $ctrl->validateUpload(new Request(), new Response());

        if (($capturedJson['status'] ?? 200) !== 422 || !str_contains(strtolower((string) ($capturedJson['data']['error'] ?? '')), 'program studi')) {
            throw new RuntimeException('validateUpload("lainnya") dengan academic_unit_id=0 harus menolak dengan pesan program studi/unit belum terhubung. Didapat: ' . json_encode($capturedJson));
        }

        // 2. store() tidak boleh memiliki cabang dead-code draft untuk tanda_tangan_mandiri dan harus menolak jenis tersebut
        $selfSignType = (new DocumentType())->findActiveSelfSignType();
        if ($selfSignType !== null) {
            Session::set('academic_unit_id', 2);
            Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);

            $capturedRedirect = null;
            $ctrlStore = new class($capturedRedirect) extends SubmissionController {
                private $cap;
                public function __construct(&$cap) {
                    parent::__construct();
                    $this->cap = &$cap;
                }
                public function redirect(string $url): void {
                    $this->cap = $url;
                }
            };

            $_POST = [
                'document_type_id' => (string) $selfSignType['id'],
                'title'            => 'Coba Ajukan SBM Resmi',
                'declaration'      => '1',
                'submission_token' => '',
            ];
            $_FILES = [];
            $ctrlStore->store(new Request(), new Response());

            $errors = Session::get('form_errors', []);
            Session::remove('form_errors');
            Session::remove('old_input');
            if (empty($errors['document_type_id'])) {
                throw new RuntimeException('store() harus menolak jenis tanda_tangan_mandiri dengan error validasi document_type_id.');
            }
        }

        $storeSrc = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php') ?: '';
        if (str_contains($storeSrc, "\$status     = 'draft';")) {
            throw new RuntimeException('SubmissionController::store() tidak boleh lagi membuat dokumen draft untuk kategori tanda_tangan_mandiri.');
        }

        $_POST = [];
    }

    public function testStudentSubmissionDirectToDosenPredicateMatchesBetweenViewAndStore(): void {
        if (!method_exists(DocumentType::class, 'isDirectToDosen')) {
            throw new RuntimeException('DocumentType::isDirectToDosen() harus tersedia sebagai predikat tunggal jalur langsung ke dosen.');
        }

        if (!DocumentType::isDirectToDosen(['category' => 'pejabat', 'review_scope' => 'dosen'])) {
            throw new RuntimeException('isDirectToDosen() harus bernilai true untuk review_scope=dosen.');
        }
        if (!DocumentType::isDirectToDosen(['category' => 'langsung_dosen', 'review_scope' => 'prodi'])) {
            throw new RuntimeException('isDirectToDosen() harus bernilai true untuk category=langsung_dosen.');
        }
        if (DocumentType::isDirectToDosen(['category' => 'pejabat', 'review_scope' => 'prodi'])) {
            throw new RuntimeException('isDirectToDosen() harus bernilai false untuk jalur pejabat/prodi.');
        }

        $viewSrc = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/submissions/create.php') ?: '';
        $ctrlSrc = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php') ?: '';
        if (!str_contains($viewSrc, 'isDirectToDosen') || !str_contains($ctrlSrc, 'isDirectToDosen')) {
            throw new RuntimeException('View create.php dan SubmissionController harus menggunakan predikat tunggal DocumentType::isDirectToDosen().');
        }
    }

    public function testDefaultRouteStepsResolvesGenericDosenAssignedUserAndKetuaJurusanAccurately(): void {
        $createdTypeId = 0;
        try {
            $stmtType = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES ('Surat Uji Rute Dosen & Kajur', :code, 'pejabat', 'prodi', 2, 1, 1)
                RETURNING id
            ");
            $stmtType->execute(['code' => 'TEST-I07-RTE-' . uniqid()]);
            $createdTypeId = (int) $stmtType->fetchColumn();

            $stmtRoute = $this->db->prepare("
                INSERT INTO approval_routes (document_type_id, step_order, role_type, role_label, action_type, assigned_user_id, signature_marker)
                VALUES
                    (:dt1, 1, 'verifikator', 'Dosen', 'verify', 5, NULL),
                    (:dt2, 2, 'penandatangan', 'Ketua Jurusan', 'sign', NULL, '{{ttd_1}}')
            ");
            $stmtRoute->execute(['dt1' => $createdTypeId, 'dt2' => $createdTypeId]);

            $docType = [
                'id'               => $createdTypeId,
                'category'         => 'pejabat',
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2,
            ];

            $steps = (new Submission())->getDefaultRouteStepsForDisplay($createdTypeId, $docType, 2);

            $dosenStep = null;
            $kajurStep = null;
            foreach ($steps as $st) {
                if (($st['label'] ?? '') === 'Dosen') {
                    $dosenStep = $st;
                }
                if (($st['label'] ?? '') === 'Ketua Jurusan') {
                    $kajurStep = $st;
                }
            }

            if ($dosenStep === null || !str_contains((string) ($dosenStep['sub'] ?? ''), 'Budi Santoso')) {
                throw new RuntimeException('Langkah generik Dosen harus menampilkan dosen assigned_user_id (Dr. Budi Santoso), bukan Kajur/Kaprodi. Didapat: ' . json_encode($dosenStep));
            }
            if ($kajurStep === null || !str_contains((string) ($kajurStep['sub'] ?? ''), 'Hata Maulana')) {
                throw new RuntimeException("Langkah 'Ketua Jurusan' harus menyelesaikan pejabat Kajur JTIK (Dr. Hata Maulana). Didapat: " . json_encode($kajurStep));
            }
        } finally {
            if ($createdTypeId > 0) {
                $this->db->prepare('DELETE FROM approval_routes WHERE document_type_id = :id')->execute(['id' => $createdTypeId]);
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $createdTypeId]);
            }
        }
    }

    public function testSelfSignedFiltersOnlySignedAppliesTypeFilterAndShowsActualFileSize(): void {
        $docModel = new Document();
        $selfSignType = (new DocumentType())->findActiveSelfSignType();
        if ($selfSignType === null) {
            throw new RuntimeException('Jenis dokumen tanda_tangan_mandiri tidak ditemukan di database.');
        }
        $sbmTypeId = (int) $selfSignType['id'];

        $createdDocIds = [];
        try {
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
                VALUES (:code, :title, :dt_id, 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', :status, 1, :path, NOW(), NOW())
                RETURNING id
            ");
            $codeDraft = 'MND-I07-DRF-' . uniqid();
            $stmtDoc->execute([
                'code'   => $codeDraft,
                'title'  => 'Draf Mandiri Belum TTD',
                'dt_id'  => $sbmTypeId,
                'status' => 'draft',
                'path'   => 'storage/templates/template_bebas_pustaka_mandiri.pdf',
            ]);
            $draftId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $draftId;

            $codeSigned = 'MND-I07-SGN-' . uniqid();
            $stmtDoc->execute([
                'code'   => $codeSigned,
                'title'  => 'Mandiri Sah Issue07',
                'dt_id'  => $sbmTypeId,
                'status' => 'signed',
                'path'   => 'storage/templates/template_bebas_pustaka_mandiri.pdf',
            ]);
            $signedId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $signedId;

            $rows = $docModel->getSelfSigned(1, 'all', 'Issue07', $sbmTypeId);
            $ids = array_map(static fn($r) => (int) $r['id'], $rows);
            if (in_array($draftId, $ids, true)) {
                throw new RuntimeException('getSelfSigned() tidak boleh memuat dokumen berstatus draft.');
            }
            if (!in_array($signedId, $ids, true)) {
                throw new RuntimeException('getSelfSigned() harus memuat dokumen mandiri berstatus signed.');
            }

            // Pastikan filter typeId bekerja
            $rowsWrongType = $docModel->getSelfSigned(1, 'all', 'Issue07', 999999);
            if ($rowsWrongType !== []) {
                throw new RuntimeException('getSelfSigned() harus menyaring berdasarkan parameter typeId.');
            }

            // Pastikan view self-signed.php tidak hardcode '340 KB'
            $viewSrc = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/my-documents/self-signed.php') ?: '';
            if (str_contains($viewSrc, '340 KB')) {
                throw new RuntimeException('View self-signed.php tidak boleh menampilkan ukuran berkas hardcoded 340 KB.');
            }
        } finally {
            foreach ($createdDocIds as $id) {
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $id]);
            }
        }
    }

    public function testCompletedCategoryPillsVerifierColumnAndOfficialLetterNumberSearch(): void {
        $docModel = new Document();
        $createdDocIds = [];
        $createdTypeId = 0;
        try {
            $stmtType = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES ('Surat Rekomendasi Lomba Issue07', :code, 'pejabat', 'jurusan', 1, 1, 1)
                RETURNING id
            ");
            $stmtType->execute(['code' => 'TEST-I07-LMB-' . uniqid()]);
            $createdTypeId = (int) $stmtType->fetchColumn();

            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, letter_number, created_at, updated_at)
                VALUES (:code, :title, :dt_id, 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, NULL, NOW(), NOW())
                RETURNING id
            ");
            $codeA = 'PGJ-I07-CMP1-' . uniqid();
            $stmtDoc->execute(['code' => $codeA, 'title' => 'Lomba Nasional Issue07', 'dt_id' => $createdTypeId]);
            $docA = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $docA;

            $letterNum = '0099/I07-TEST/' . date('Y');
            $this->db->prepare("
                INSERT INTO letter_numbers (document_id, academic_unit_id, year, sequence_number, letter_number, allocated_by, allocated_at)
                VALUES (:doc_id, 1, :yr, 99991, :ln, 4, NOW())
            ")->execute(['doc_id' => $docA, 'yr' => (int) date('Y'), 'ln' => $letterNum]);

            // Verifikator di step_order = 2 (bukan 1)
            $this->db->prepare("
                INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, action_at)
                VALUES (:doc_id, 2, 5, 'verifikator', 'Dosen', 'verify', 'approved', NOW())
            ")->execute(['doc_id' => $docA]);

            // Dokumen kedua tanpa langkah verify
            $codeB = 'PGJ-I07-CMP2-' . uniqid();
            $stmtDoc->execute(['code' => $codeB, 'title' => 'Lomba Tanpa Verifikator Issue07', 'dt_id' => $createdTypeId]);
            $docB = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $docB;

            // 1. Pill kategori 'kegiatan' harus cocok dengan 'Surat Rekomendasi Lomba Issue07'
            $byCat = $docModel->getCompleted(1, 'kegiatan', 'Issue07', 'all', null);
            $byCatIds = array_map(static fn($r) => (int) $r['id'], $byCat);
            if (!in_array($docA, $byCatIds, true)) {
                throw new RuntimeException("Filter kategori 'kegiatan' pada Selesai harus mencocokkan dokumen Lomba.");
            }

            // 2. Pencarian Nomor Surat Resmi (ln.letter_number) harus menemukan docA
            $byLetter = $docModel->getCompleted(1, 'semua', $letterNum, 'all', null);
            $byLetterIds = array_map(static fn($r) => (int) $r['id'], $byLetter);
            if (!in_array($docA, $byLetterIds, true)) {
                throw new RuntimeException('Pencarian Nomor Surat Resmi pada Selesai harus mencocokkan kolom letter_numbers.letter_number.');
            }

            // 3. Kolom Di ACC Oleh: docA harus menampilkan Budi Santoso (step_order=2), docB harus '-' (bukan 'Admin Jurusan')
            $rowA = $byLetter[0] ?? [];
            if (!str_contains((string) ($rowA['assigned_staff_name'] ?? ''), 'Budi Santoso')) {
                throw new RuntimeException('Kolom Di ACC Oleh harus menampilkan verifikator aktual (Budi Santoso), didapat: ' . var_export($rowA['assigned_staff_name'] ?? null, true));
            }
            $rowsB = $docModel->getCompleted(1, 'semua', $codeB, 'all', null);
            $rowB = $rowsB[0] ?? [];
            if (($rowB['assigned_staff_name'] ?? '') !== '-') {
                throw new RuntimeException("Kolom Di ACC Oleh tanpa langkah verify harus '-', bukan fallback Admin Jurusan. Didapat: " . var_export($rowB['assigned_staff_name'] ?? null, true));
            }
        } finally {
            foreach ($createdDocIds as $id) {
                $this->db->prepare('DELETE FROM letter_numbers WHERE document_id = :id')->execute(['id' => $id]);
                $this->db->prepare('DELETE FROM document_approval_steps WHERE document_id = :id')->execute(['id' => $id]);
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $id]);
            }
            if ($createdTypeId > 0) {
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $createdTypeId]);
            }
        }
    }

    public function testMyDocumentsDropdownScopedToStudentUnitNoDuplicateInProgressTabsAndRealPagination(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $createdTypeId = 0;
        try {
            $stmtType = $this->db->prepare("
                INSERT INTO document_types (name, code, category, review_scope, academic_unit_id, requires_letter_number, is_active)
                VALUES ('Surat Khusus JTM Issue07', :code, 'pejabat', 'jurusan', 101, 1, 1)
                RETURNING id
            ");
            $stmtType->execute(['code' => 'TEST-I07-JTM-DD-' . uniqid()]);
            $createdTypeId = (int) $stmtType->fetchColumn();

            Session::set('user_id', 1);
            Session::set('role', 'mahasiswa');
            Session::set('academic_unit_id', 2);
            Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);

            $captured = null;
            $ctrl = new class($captured) extends MyDocumentController {
                private $cap;
                public function __construct(&$cap) {
                    parent::__construct();
                    $this->cap = &$cap;
                }
                public function render(string $view, array $data = [], string $layout = 'app'): void {
                    $this->cap = ['view' => $view, 'data' => $data, 'layout' => $layout];
                }
            };

            foreach (['inProgress', 'completed', 'selfSigned'] as $method) {
                $captured = null;
                $_GET = ['page' => '1'];
                $ctrl->$method(new Request(), new Response());

                $typeIds = array_map(static fn($r) => (int) ($r['id'] ?? 0), $captured['data']['documentTypes'] ?? []);
                if (in_array($createdTypeId, $typeIds, true)) {
                    throw new RuntimeException("Dropdown jenis dokumen pada {$method}() membocorkan jenis dokumen jurusan lain (unit 101).");
                }
                if (!isset($captured['data']['pagination']['total_pages'], $captured['data']['pagination']['page'])) {
                    throw new RuntimeException("MyDocumentController::{$method}() harus mengirimkan metadata pagination nyata.");
                }
            }

            // Periksa juga rejected() memiliki metadata pagination
            $captured = null;
            $_GET = ['page' => '1'];
            $ctrl->rejected(new Request(), new Response());
            if (!isset($captured['data']['pagination']['total_pages'], $captured['data']['pagination']['page'])) {
                throw new RuntimeException('MyDocumentController::rejected() harus mengirimkan metadata pagination nyata.');
            }

            // Tab duplikat 'Diajukan' / 'Diperiksa TU' di in-progress.php harus digabung
            $inProgView = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/my-documents/in-progress.php') ?: '';
            if (preg_match('/\$tabs\s*=\s*\[(.*?)\];/s', $inProgView, $tabMatch) === 1 && str_contains($tabMatch[1], "'submitted'")) {
                throw new RuntimeException('Tab duplikat Diajukan harus digabung dengan Diperiksa TU pada in-progress.php.');
            }

            // Pastikan partial pagination nyata merender tautan halaman & penghitung akurat
            ob_start();
            $pagination = ['page' => 2, 'per_page' => 10, 'total' => 12, 'total_pages' => 2, 'start' => 11, 'end' => 12];
            $paginationBasePath = '/my-documents/completed';
            $paginationQuery = ['category' => 'magang'];
            include BASE_PATH . '/app/Views/mahasiswa/my-documents/_pagination.php';
            $pgHtml = (string) ob_get_clean();
            if (!str_contains($pgHtml, 'Menampilkan 11–12 dari 12 dokumen') || !str_contains($pgHtml, 'category=magang')) {
                throw new RuntimeException('Partial pagination harus menampilkan penghitung rentang akurat dan mempertahankan query filter.');
            }
        } finally {
            $_GET = [];
            if ($createdTypeId > 0) {
                $this->db->prepare('DELETE FROM document_types WHERE id = :id')->execute(['id' => $createdTypeId]);
            }
        }
    }

    public function testStudentDetailDownloadUrlNoInlineNoPreviewAuditLogAndNoDeadWithdrawCode(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $docId = 0;
        try {
            $stmt = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, file_path, created_at, updated_at)
                VALUES (:code, 'Uji Detail Unduh Issue07', 1, 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 'storage/templates/template_pengantar_magang.pdf', NOW(), NOW())
                RETURNING id
            ");
            $stmt->execute(['code' => 'PGJ-I07-DL-' . uniqid()]);
            $docId = (int) $stmt->fetchColumn();

            Session::set('user_id', 1);
            Session::set('role', 'mahasiswa');
            Session::set('academic_unit_id', 2);
            Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);

            $captured = null;
            $ctrl = new class($captured) extends MyDocumentController {
                private $cap;
                public function __construct(&$cap) {
                    parent::__construct();
                    $this->cap = &$cap;
                }
                public function render(string $view, array $data = [], string $layout = 'app'): void {
                    $this->cap = ['view' => $view, 'data' => $data, 'layout' => $layout];
                }
            };

            $_GET = [];
            $ctrl->detail(new Request(), new Response(), (string) $docId);

            $downloadUrl = (string) ($captured['data']['downloadUrl'] ?? '');
            $pdfUrl = (string) ($captured['data']['pdfUrl'] ?? '');
            if ($downloadUrl === '' || str_contains($downloadUrl, 'inline=1')) {
                throw new RuntimeException('detail() harus meneruskan downloadUrl tanpa ?inline=1. Didapat: ' . var_export($downloadUrl, true));
            }
            if (!str_contains($pdfUrl, 'inline=1')) {
                throw new RuntimeException('detail() harus tetap menggunakan ?inline=1 untuk pdfUrl pratinjau.');
            }

            // Pastikan blok kode mati penarikan Mahasiswa sudah dihapus
            $detailSrc = file_get_contents(BASE_PATH . '/app/Views/mahasiswa/my-documents/detail.php') ?: '';
            if (str_contains($detailSrc, '$canWithdraw')) {
                throw new RuntimeException('Blok kode mati $canWithdraw untuk penarikan Mahasiswa harus dihapus dari detail.php.');
            }

            // Pastikan MyDocumentController::download tidak mencatat log document.downloaded ketika $isInline === true
            $ctrlSrc = file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/MyDocumentController.php') ?: '';
            if (!preg_match('/if\s*\(\s*!\$isInline\s*\)\s*\{[^}]*document\.downloaded/s', $ctrlSrc)) {
                throw new RuntimeException('MyDocumentController::download() hanya boleh mencatat log document.downloaded ketika !$isInline.');
            }
        } finally {
            if ($docId > 0) {
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
            }
        }
    }

    public function testStudentDetailStoppedStepsJurusanLabelWithdrawalInfoDeterministicCompletedAtAndSelfSignBreadcrumb(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $docModel = new Document();
        $createdDocIds = [];
        try {
            // 1. Dokumen ditolak dengan step 1 rejected & step 2 pending -> step 2 harus 'stopped' / "Dihentikan"
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, rejection_reason, created_at, updated_at)
                VALUES (:code, :title, :dt_id, :creator, 'mahasiswa', 1, 2, :route_type, :status, 1, :reason, NOW(), NOW())
                RETURNING id
            ");
            $stmtDoc->execute([
                'code'       => 'PGJ-I07-REJ-' . uniqid(),
                'title'      => 'Dokumen Ditolak Issue07',
                'dt_id'      => 1,
                'creator'    => 1,
                'route_type' => 'pejabat',
                'status'     => 'rejected',
                'reason'     => 'Berkas tidak sesuai',
            ]);
            $rejId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $rejId;

            $this->db->prepare("
                INSERT INTO document_approval_steps (document_id, step_order, approver_user_id, role_type, role_label, action_type, status, action_at)
                VALUES
                    (:d1, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'rejected', NOW()),
                    (:d2, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL)
            ")->execute(['d1' => $rejId, 'd2' => $rejId]);

            $steps = $docModel->getApprovalSteps($rejId, 1, 'rejected');
            if (($steps[1]['status'] ?? '') !== 'stopped') {
                throw new RuntimeException("Langkah belum tercapai pada dokumen ditolak harus berstatus 'stopped' (ADR-0020), didapat: " . var_export($steps[1]['status'] ?? null, true));
            }

            $rejDetail = $docModel->getDetailById($rejId, 1);
            ob_start();
            $doc = $rejDetail;
            $pdfUrl = '/my-documents/' . $rejId . '/download?inline=1';
            $downloadUrl = '/my-documents/' . $rejId . '/download';
            $versions = [];
            include BASE_PATH . '/app/Views/mahasiswa/my-documents/detail.php';
            $detailHtml = (string) ob_get_clean();

            if (!str_contains($detailHtml, 'Dihentikan')) {
                throw new RuntimeException('detail.php harus menampilkan label "Dihentikan" pada langkah belum tercapai dokumen ditolak (ADR-0020).');
            }
            if (str_contains($detailHtml, 'Sesuai pengaturan Jurusan Teknik Informatika<') || !str_contains($detailHtml, 'Teknik Informatika dan Komputer')) {
                throw new RuntimeException('Label jurusan pada detail.php harus memakai jurusan induk (Teknik Informatika dan Komputer), bukan nama prodi.');
            }

            // 2. Dokumen ditarik -> withdrawn_at & withdrawn_reason harus terisi
            $stmtDoc->execute([
                'code'       => 'PGJ-I07-WDR-' . uniqid(),
                'title'      => 'Dokumen Ditarik Issue07',
                'dt_id'      => 1,
                'creator'    => 2,
                'route_type' => 'pejabat',
                'status'     => 'withdrawn',
                'reason'     => 'Salah lampiran oleh TU',
            ]);
            $wdrId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $wdrId;

            $wdrDetail = $docModel->getDetailById($wdrId, 1);
            if (empty($wdrDetail['withdrawn_at']) || ($wdrDetail['withdrawn_reason'] ?? '') !== 'Salah lampiran oleh TU') {
                throw new RuntimeException('getDetailById() harus mengisi withdrawn_at dan withdrawn_reason pada dokumen ditarik. Didapat: ' . json_encode([
                    'withdrawn_at' => $wdrDetail['withdrawn_at'] ?? null,
                    'withdrawn_reason' => $wdrDetail['withdrawn_reason'] ?? null,
                ]));
            }

            // 3. Multi-signer completed_at deterministik (MAX signed_at)
            $stmtDoc->execute([
                'code'       => 'PGJ-I07-MS-' . uniqid(),
                'title'      => 'Dokumen Multi TTD Issue07',
                'dt_id'      => 1,
                'creator'    => 1,
                'route_type' => 'pejabat',
                'status'     => 'signed',
                'reason'     => null,
            ]);
            $msId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $msId;

            $this->db->prepare("
                INSERT INTO signatures (document_id, user_id, signature_hash, signature_type, signed_at)
                VALUES
                    (:d1, 3, :h1, 'digital', '2026-01-10 08:00:00'),
                    (:d2, 4, :h2, 'digital', '2026-01-12 15:30:00')
            ")->execute([
                'd1' => $msId, 'h1' => 'hash-a-' . uniqid(),
                'd2' => $msId, 'h2' => 'hash-b-' . uniqid(),
            ]);

            $msDetail = $docModel->getDetailById($msId, 1);
            if (!str_starts_with((string) ($msDetail['completed_at'] ?? ''), '2026-01-12 15:30:00')) {
                throw new RuntimeException('completed_at pada dokumen multi-penandatangan harus deterministik mengambil MAX(signed_at). Didapat: ' . var_export($msDetail['completed_at'] ?? null, true));
            }

            // 4. Breadcrumb dokumen tanda_tangan_mandiri harus mengarah ke Ditandatangani Sendiri (/my-documents/self-signed)
            $selfSignType = (new DocumentType())->findActiveSelfSignType();
            if ($selfSignType !== null) {
                $stmtDoc->execute([
                    'code'       => 'MND-I07-BC-' . uniqid(),
                    'title'      => 'Dokumen Mandiri Breadcrumb Issue07',
                    'dt_id'      => (int) $selfSignType['id'],
                    'creator'    => 1,
                    'route_type' => 'tanda_tangan_mandiri',
                    'status'     => 'signed',
                    'reason'     => null,
                ]);
                $mndId = (int) $stmtDoc->fetchColumn();
                $createdDocIds[] = $mndId;

                Session::set('user_id', 1);
                Session::set('role', 'mahasiswa');
                Session::set('academic_unit_id', 2);
                Session::set('user', ['id' => 1, 'role' => 'mahasiswa', 'academic_unit_id' => 2]);

                $captured = null;
                $ctrl = new class($captured) extends MyDocumentController {
                    private $cap;
                    public function __construct(&$cap) {
                        parent::__construct();
                        $this->cap = &$cap;
                    }
                    public function render(string $view, array $data = [], string $layout = 'app'): void {
                        $this->cap = ['view' => $view, 'data' => $data, 'layout' => $layout];
                    }
                };
                $_GET = [];
                $ctrl->detail(new Request(), new Response(), (string) $mndId);
                $crumbs = $captured['data']['breadcrumbs'] ?? [];
                if (($crumbs['Ditandatangani Sendiri'] ?? null) !== '/my-documents/self-signed') {
                    throw new RuntimeException('Breadcrumb dokumen mandiri harus mengarah ke Ditandatangani Sendiri (/my-documents/self-signed). Didapat: ' . json_encode($crumbs));
                }
            }
        } finally {
            foreach ($createdDocIds as $id) {
                $this->db->prepare('DELETE FROM signatures WHERE document_id = :id')->execute(['id' => $id]);
                $this->db->prepare('DELETE FROM document_approval_steps WHERE document_id = :id')->execute(['id' => $id]);
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $id]);
            }
        }
    }

    public function testDashboardCompletedMetricExcludesSelfSignedDocuments(): void {
        $docModel = new Document();
        $selfSignType = (new DocumentType())->findActiveSelfSignType();
        if ($selfSignType === null) {
            throw new RuntimeException('Jenis dokumen tanda_tangan_mandiri tidak ditemukan.');
        }

        $before = $docModel->getDashboardMetrics(1)['count_completed'];
        $docId = 0;
        try {
            $stmt = $this->db->prepare("
                INSERT INTO documents (submission_code, title, document_type_id, created_by, applicant_type, applicant_user_id, applicant_academic_unit_id, route_type, status, current_step, created_at, updated_at)
                VALUES (:code, 'Mandiri Dashboard Metric Issue07', :dt_id, 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, NOW(), NOW())
                RETURNING id
            ");
            $stmt->execute(['code' => 'MND-I07-MET-' . uniqid(), 'dt_id' => (int) $selfSignType['id']]);
            $docId = (int) $stmt->fetchColumn();

            $after = $docModel->getDashboardMetrics(1)['count_completed'];
            if ($after !== $before) {
                throw new RuntimeException("Metrik Selesai dashboard tidak boleh mencampurkan dokumen tanda_tangan_mandiri (sebelum={$before}, sesudah={$after}).");
            }
        } finally {
            if ($docId > 0) {
                $this->db->prepare('DELETE FROM documents WHERE id = :id')->execute(['id' => $docId]);
            }
        }
    }
}
