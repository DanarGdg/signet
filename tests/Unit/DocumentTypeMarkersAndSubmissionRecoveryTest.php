<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Mahasiswa\SubmissionController;
use App\Helpers\Session;
use App\Models\DocumentType;
use App\Services\DocumentWorkflow;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Throwable;

class DocumentTypeMarkersAndSubmissionRecoveryTest {
    private PDO $db;
    private DocumentType $docTypeModel;
    private array $cleanupTypeIds = [];
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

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
            'testGetActiveTemplateMarkersPrecedenceAndFallbacks',
            'testStudentAndStaffReadsDecodeRulesAndPlaceholders',
            'testDocumentWorkflowSignaturePreviewSucceedsWhenSystemPlaceholdersNull',
            'testGetStaffByUnitPrefersServiceCategoryWithFallback',
            'testReviewScopeNoneOmitsStaffTuStepAndExaminer',
            'testSubmissionCreateRendersAllCategoriesWithoutFatalError',
            'testSubmissionCreateLainnyaUsesStudentActualAcademicUnitName',
            'testSubmissionCreateGlobalJurusanResolvesParentJurusanStaffTu',
            'testUpdateTypeRestoresStaffTuStepFromNoneToProdi',
            'testDocumentWorkflowSignaturePreviewReadsSystemPlaceholdersWithoutSqlError',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupTypeIds = [];
        $this->cleanupDocIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        if ($this->cleanupDocIds !== []) {
            $inDocs = implode(',', array_map('intval', $this->cleanupDocIds));
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inDocs})");
            $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inDocs})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$inDocs})");
        }
        if ($this->cleanupTypeIds !== []) {
            $in = implode(',', array_map('intval', $this->cleanupTypeIds));
            $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' | Expected: ' . json_encode($expected) . ' | Actual: ' . json_encode($actual)
            );
        }
    }

    public function testGetActiveTemplateMarkersPrecedenceAndFallbacks(): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number,
                description, system_placeholders, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'prodi', 1, 1,
                'Test doc type', :placeholders, 1
            )
        RETURNING id
        ");
        $stmt->execute([
            'name' => 'Test Marker Precedence',
            'code' => 'TMP-MRK-' . uniqid(),
            'placeholders' => json_encode(['{{fallback_master}}', '{{qr_verifikasi}}']),
        ]);
        $docTypeId = (int) $stmt->fetchColumn();
        $this->cleanupTypeIds[] = $docTypeId;

        // 1. No templates exist -> fallback to document_types.system_placeholders
        $markers = $this->docTypeModel->getActiveTemplateMarkers($docTypeId, 2);
        $this->assertEquals(['{{fallback_master}}', '{{qr_verifikasi}}'], $markers, 'Harus fallback ke system_placeholders master.');

        // 2. Add global/jurusan template (unit 1) with delimited string placeholders
        $stmtJur = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, file_path, version, uploaded_by, is_active)
            VALUES (?, 1, 'Template Jurusan', 'storage/templates/test_j.pdf', 1, 2, 1)
            RETURNING id
        ");
        $stmtJur->execute([$docTypeId]);
        $jurusanTmplId = (int) $stmtJur->fetchColumn();
        $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, system_placeholders, is_active, uploaded_by)
            VALUES (?, 'v1.0', 1, 'storage/templates/test_j.pdf', '{{jurusan_marker}}, {{qr_verifikasi}}', 1, 2)
        ")->execute([$jurusanTmplId]);

        $markersJurusan = $this->docTypeModel->getActiveTemplateMarkers($docTypeId, 2);
        $this->assertEquals(['{{jurusan_marker}}', '{{qr_verifikasi}}'], $markersJurusan, 'Prodi anak harus memakai template Jurusan induk jika belum punya template unit tepat.');

        // 3. Add exact unit template (unit 2) with JSON placeholders -> must take precedence over unit 1
        $stmtTi = $this->db->prepare("
            INSERT INTO document_templates (document_type_id, academic_unit_id, name, file_path, version, uploaded_by, is_active)
            VALUES (?, 2, 'Template Prodi TI', 'storage/templates/test_ti.pdf', 1, 2, 1)
            RETURNING id
        ");
        $stmtTi->execute([$docTypeId]);
        $tiTmplId = (int) $stmtTi->fetchColumn();
        $this->db->prepare("
            INSERT INTO document_template_versions (template_id, version_string, version_number, file_path, system_placeholders, is_active, uploaded_by)
            VALUES (?, 'v1.0', 1, 'storage/templates/test_ti.pdf', ?, 1, 2)
        ")->execute([$tiTmplId, json_encode(['{{ti_exact_marker}}', '{{ttd_kaprodi}}'])]);

        $markersTi = $this->docTypeModel->getActiveTemplateMarkers($docTypeId, 2);
        $this->assertEquals(['{{ti_exact_marker}}', '{{ttd_kaprodi}}'], $markersTi, 'Template unit tepat (TI) harus diprioritaskan.');
    }

    public function testStudentAndStaffReadsDecodeRulesAndPlaceholders(): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number,
                description, editable_rules, restricted_rules, format_rules, system_placeholders, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'prodi', 2, 1,
                'Test rules', :editable, :restricted, :format, :placeholders, 1
            )
        RETURNING id
        ");
        $stmt->execute([
            'name' => 'Test Decoded Rules',
            'code' => 'TMP-RULE-' . uniqid(),
            'editable' => json_encode(['Isi biodata', 'Alamat instansi']),
            'restricted' => json_encode(['Kop surat', 'Blok tanda tangan']),
            'format' => json_encode(['PDF maksimal 5 MB']),
            'placeholders' => json_encode(['{{nomor_surat}}', '{{qr_verifikasi}}']),
        ]);
        $docTypeId = (int) $stmt->fetchColumn();
        $this->cleanupTypeIds[] = $docTypeId;

        $foundStudent = $this->docTypeModel->findActiveTypeForStudent($docTypeId, 2);
        $this->assertTrue($foundStudent !== null, 'findActiveTypeForStudent harus menemukan jenis dokumen.');
        $this->assertEquals(['Isi biodata', 'Alamat instansi'], $foundStudent['editable_rules'], 'editable_rules harus terurai menjadi array.');
        $this->assertEquals(['Kop surat', 'Blok tanda tangan'], $foundStudent['restricted_rules'], 'restricted_rules harus terurai menjadi array.');
        $this->assertEquals(['PDF maksimal 5 MB'], $foundStudent['format_rules'], 'format_rules harus terurai menjadi array.');
        $this->assertEquals(['{{nomor_surat}}', '{{qr_verifikasi}}'], $foundStudent['system_placeholders'], 'system_placeholders harus terurai menjadi array.');

        $allStudent = $this->docTypeModel->getActiveTypesForStudent(2);
        $matched = null;
        foreach ($allStudent as $row) {
            if ((int) $row['id'] === $docTypeId) {
                $matched = $row;
                break;
            }
        }
        $this->assertTrue($matched !== null, 'getActiveTypesForStudent harus memuat jenis dokumen baru.');
        $this->assertEquals(['Isi biodata', 'Alamat instansi'], $matched['editable_rules'], 'getActiveTypesForStudent harus menguraikan editable_rules.');

        $staffRow = $this->docTypeModel->getTypeWithRoute($docTypeId);
        $this->assertTrue($staffRow !== null, 'getTypeWithRoute harus menemukan jenis dokumen.');
        $this->assertEquals(['Isi biodata', 'Alamat instansi'], $staffRow['editable_rules'], 'getTypeWithRoute harus menguraikan editable_rules.');
    }

    public function testGetStaffByUnitPrefersServiceCategoryWithFallback(): void {
        // Unit 1 memiliki Agus Setiawan (Admin Jurusan) dan Maya Kartika (Admin Keuangan)
        $jurusanStaff = $this->docTypeModel->getStaffByUnit(1, 'Admin Jurusan');
        $this->assertTrue($jurusanStaff !== null, 'Staff Admin Jurusan untuk unit 1 harus ditemukan.');
        $this->assertEquals('Admin Jurusan', $jurusanStaff['service_category'] ?? null, 'Harus memprioritaskan service_category Admin Jurusan.');

        // Fallback jika kategori tidak cocok pada unit yang memiliki staff aktif (unit 2)
        $fallbackStaff = $this->docTypeModel->getStaffByUnit(2, 'Kategori Tidak Ada');
        $this->assertTrue($fallbackStaff !== null, 'Harus fallback ke staff aktif pertama di unit jika kategori tidak cocok.');
    }

    public function testReviewScopeNoneOmitsStaffTuStepAndExaminer(): void {
        $typeId = $this->docTypeModel->createType([
            'name' => 'Surat Tanpa TU ' . uniqid(),
            'academic_unit_id' => 2,
            'review_scope' => 'none',
            'description' => 'Langsung ke pejabat tanpa TU',
        ]);
        $this->cleanupTypeIds[] = $typeId;

        $typeRow = $this->docTypeModel->getTypeWithRoute($typeId);
        $this->assertTrue($typeRow !== null, 'Jenis dokumen review_scope=none harus tersimpan.');
        $this->assertEquals('none', $typeRow['review_scope'], 'review_scope harus none.');
        $this->assertEquals('-', $typeRow['examiner'], 'Examiner untuk review_scope=none harus "-".');

        $routes = $this->db->prepare("SELECT role_type FROM approval_routes WHERE document_type_id = ? ORDER BY step_order ASC");
        $routes->execute([$typeId]);
        $roles = $routes->fetchAll(PDO::FETCH_COLUMN);
        $this->assertTrue(!in_array('staff_tu', $roles, true), 'approval_routes untuk review_scope=none tidak boleh memiliki langkah staff_tu.');
        $this->assertEquals(['verifikator', 'penandatangan'], $roles, 'approval_routes untuk review_scope=none harus langsung verifikator dan penandatangan.');

        $submissionModel = new \App\Models\Submission();
        $displaySteps = $submissionModel->getDefaultRouteStepsForDisplay($typeId, $typeRow);
        $labels = array_column($displaySteps, 'label');
        $this->assertTrue(!in_array('Diperiksa TU', $labels, true), 'Stepper display untuk review_scope=none tidak boleh menampilkan Diperiksa TU.');
        $this->assertEquals('current', $displaySteps[0]['type'] ?? null, 'Langkah pertama non-TU harus bertipe current.');
    }

    private function renderSubmissionCreate(int $academicUnitId, string $typeParam): string {
        if (!function_exists('e')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        Session::set('user_id', 1);
        Session::set('academic_unit_id', $academicUnitId);
        Session::set('user', [
            'id' => 1,
            'name' => 'Mahasiswa Uji',
            'role' => 'mahasiswa',
            'academic_unit_id' => $academicUnitId,
        ]);

        $_GET['type'] = $typeParam;
        $_SERVER['REQUEST_METHOD'] = 'GET';

        $controller = new SubmissionController();
        ob_start();
        try {
            $controller->create(new Request(), new Response());
        } finally {
            $html = (string) ob_get_clean();
            unset($_GET['type']);
        }
        return $html;
    }

    public function testSubmissionCreateRendersAllCategoriesWithoutFatalError(): void {
        // 1: SK-AKTIF (pejabat), 4: ACC-TA (langsung_dosen), 5: SBM-01 (tanda_tangan_mandiri)
        foreach (['1', '2', '4', '5'] as $typeId) {
            $html = $this->renderSubmissionCreate(2, $typeId);
            $this->assertTrue(str_contains($html, 'Ajukan Dokumen'), "Halaman pengajuan untuk type={$typeId} harus ter-render penuh.");
        }
    }

    public function testSubmissionCreateLainnyaUsesStudentActualAcademicUnitName(): void {
        // Unit 201 = Teknik Mesin (di bawah Jurusan Teknik Mesin, di luar JTIK)
        $this->assertEquals('Teknik Mesin', $this->docTypeModel->getAcademicUnitName(201), 'getAcademicUnitName(201) harus mengembalikan Teknik Mesin.');
        $controllerCode = (string) file_get_contents(BASE_PATH . '/app/Controllers/Mahasiswa/SubmissionController.php');
        $this->assertTrue(
            !str_contains($controllerCode, 'Teknik Informatika'),
            'SubmissionController tidak boleh meng-hardcode "Teknik Informatika" pada opsi Lainnya.'
        );
        $html = $this->renderSubmissionCreate(201, 'lainnya');
        $this->assertTrue(
            str_contains($html, 'Ajukan Dokumen') && str_contains($html, 'Teknik Mesin'),
            'Pilihan Lainnya untuk mahasiswa Teknik Mesin (unit 201) harus ter-render dengan konteks Unit Akademik Teknik Mesin.'
        );
    }

    public function testSubmissionCreateGlobalJurusanResolvesParentJurusanStaffTu(): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number,
                description, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'jurusan', NULL, 1,
                'Jenis global lingkup jurusan', 1
            )
        RETURNING id
        ");
        $stmt->execute([
            'name' => 'Surat Global Jurusan ' . uniqid(),
            'code' => 'TMP-GLB-' . uniqid(),
        ]);
        $globalTypeId = (int) $stmt->fetchColumn();
        $this->cleanupTypeIds[] = $globalTypeId;

        $html = $this->renderSubmissionCreate(2, (string) $globalTypeId);
        // Unit 2 (TI) parentnya Unit 1 (JTIK); Staff TU Admin Jurusan di unit 1 adalah Agus Setiawan (id 911)
        $this->assertTrue(
            str_contains($html, 'Agus Setiawan') || str_contains($html, 'Staff TU Jurusan Teknik Informatika dan Komputer'),
            'Jenis global review_scope=jurusan untuk mahasiswa Prodi TI (unit 2) harus meresolusi Staff TU Jurusan induk (unit 1).'
        );
    }

    public function testUpdateTypeRestoresStaffTuStepFromNoneToProdi(): void {
        $typeId = $this->docTypeModel->createType([
            'name' => 'Surat Transisi Scope ' . uniqid(),
            'academic_unit_id' => 2,
            'review_scope' => 'prodi',
            'description' => 'Uji prodi -> none -> prodi',
        ]);
        $this->cleanupTypeIds[] = $typeId;

        $this->docTypeModel->updateType($typeId, [
            'name' => 'Surat Transisi Scope',
            'academic_unit_id' => 2,
            'review_scope' => 'none',
            'description' => 'Tanpa TU',
        ]);

        $stmt = $this->db->prepare("SELECT step_order, role_type, role_label FROM approval_routes WHERE document_type_id = ? ORDER BY step_order ASC");
        $stmt->execute([$typeId]);
        $noneRoutes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertEquals(['verifikator', 'penandatangan'], array_column($noneRoutes, 'role_type'), 'Saat none, staff_tu harus dihapus.');

        $this->docTypeModel->updateType($typeId, [
            'name' => 'Surat Transisi Scope',
            'academic_unit_id' => 2,
            'review_scope' => 'prodi',
            'description' => 'Kembali ke Prodi',
        ]);

        $stmt->execute([$typeId]);
        $restoredRoutes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $this->assertEquals(['staff_tu', 'verifikator', 'penandatangan'], array_column($restoredRoutes, 'role_type'), 'Saat dikembalikan ke prodi, staff_tu harus disisipkan kembali di urutan pertama.');
        $this->assertEquals([1, 2, 3], array_map('intval', array_column($restoredRoutes, 'step_order')), 'Urutan step_order harus 1, 2, 3 setelah pemulihan.');
        $this->assertEquals('Admin Prodi', $restoredRoutes[0]['role_label'] ?? null, 'role_label staff_tu harus Admin Prodi.');
    }

    public function testDocumentWorkflowSignaturePreviewReadsSystemPlaceholdersWithoutSqlError(): void {
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number,
                description, system_placeholders, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'jurusan', 1, 1,
                'Test preview placeholders', :placeholders, 1
            )
        RETURNING id
        ");
        $stmtType->execute([
            'name' => 'Test Preview Placeholder ' . uniqid(),
            'code' => 'TMP-PRV-' . uniqid(),
            'placeholders' => json_encode(['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}']),
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        $pdfRelPath = 'storage/templates/template_surat_aktif_jtik.pdf';
        $this->assertTrue(is_file(BASE_PATH . '/' . $pdfRelPath), 'Berkas template PDF uji harus tersedia.');

        $code = 'PRV-TEST-' . uniqid();
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path
            ) VALUES (
                ?, 'Uji Pratinjau TTD', 'Uji Pratinjau TTD', ?, 1,
                'mahasiswa', 1, 2,
                'pejabat', 'waiting_signature', 1, ?
            )
            RETURNING id
        ");
        $stmtDoc->execute([$code, $typeId, $pdfRelPath]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        // User ID 4 = Dr. Hata Maulana (Kajur JTIK, memiliki spesimen TTD)
        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
            ) VALUES (?, 1, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending')
        ")->execute([$docId]);

        $pdfBytes = DocumentWorkflow::createSignaturePreviewPdf($docId, 4);
        $this->assertTrue(str_starts_with($pdfBytes, '%PDF-'), 'createSignaturePreviewPdf harus mengembalikan konten PDF biner yang valid.');
    }

    public function testDocumentWorkflowSignaturePreviewSucceedsWhenSystemPlaceholdersNull(): void {
        $stmtType = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number,
                description, system_placeholders, is_active
            ) VALUES (
                :name, :code, 'pejabat', 'jurusan', 1, 1,
                'Test preview null placeholders', NULL, 1
            )
        RETURNING id
        ");
        $stmtType->execute([
            'name' => 'Test Preview Null Placeholder ' . uniqid(),
            'code' => 'TMP-NUL-' . uniqid(),
        ]);
        $typeId = (int) $stmtType->fetchColumn();
        $this->cleanupTypeIds[] = $typeId;

        $pdfRelPath = 'storage/templates/template_surat_aktif_jtik.pdf';
        $this->assertTrue(is_file(BASE_PATH . '/' . $pdfRelPath), 'Berkas template PDF uji harus tersedia.');

        $code = 'PRV-NULL-' . uniqid();
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path
            ) VALUES (
                ?, 'Uji Pratinjau Tanpa Metadata', 'Uji Pratinjau Tanpa Metadata', ?, 1,
                'mahasiswa', 1, 2,
                'pejabat', 'waiting_signature', 1, ?
            )
            RETURNING id
        ");
        $stmtDoc->execute([$code, $typeId, $pdfRelPath]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status
            ) VALUES (?, 1, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending')
        ")->execute([$docId]);

        $pdfBytes = DocumentWorkflow::createSignaturePreviewPdf($docId, 4);
        $this->assertTrue(str_starts_with($pdfBytes, '%PDF-'), 'createSignaturePreviewPdf harus berhasil meskipun system_placeholders NULL.');
    }
}
