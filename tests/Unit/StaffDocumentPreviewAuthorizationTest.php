<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\DocumentQueueController;
use App\Helpers\Session;
use App\Models\Document;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

class StaffDocumentPreviewAuthorizationTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database tidak tersedia.");
        }
        $this->db = $db;
        $this->documentModel = new Document();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testCreatorStaffCanAccessDocumentPreview',
            'testCreatorStaffCanAccessDocumentEvenIfAcademicUnitUnresolved',
            'testStaffCanAccessLecturerDocumentWithinSameAcademicUnitEvenIfNotCreator',
            'testMultiTenantIsolationPreventsUnrelatedStaffFromAccessingLecturerDocument',
            'testPreviewStreamEndpointReturnsOkForAuthorizedStaffCreator',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function createTemporaryDocument(array $attributes): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :type_id, :created_by,
                :applicant_type, :applicant_user_id, :applicant_unit_id,
                :route_type, :status, 1, :file_path, NOW(), NOW()
            )
            RETURNING id
        ");

        $code = 'TEST-PREV-' . uniqid();
        $stmt->execute([
            'code'              => $code,
            'title'             => $attributes['title'] ?? 'Uji Pratinjau Dokumen Dosen',
            'subject'           => $attributes['subject'] ?? 'Keperluan Uji',
            'type_id'           => $attributes['document_type_id'] ?? 1,
            'created_by'        => $attributes['created_by'],
            'applicant_type'    => $attributes['applicant_type'] ?? 'dosen',
            'applicant_user_id' => $attributes['applicant_user_id'] ?? 3,
            'applicant_unit_id' => $attributes['applicant_academic_unit_id'] ?? 2,
            'route_type'        => $attributes['route_type'] ?? 'pejabat',
            'status'            => $attributes['status'] ?? 'in_verification',
            'file_path'         => $attributes['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
        ]);

        return (int) $stmt->fetchColumn();
    }

    private function deleteDocument(int $docId): void {
        TestDbCleanup::deleteDocuments($this->db, [$docId]);
    }

    /**
     * 1. Staff TU yang membuat dokumen untuk dosen diakui memiliki wewenang akses (d.created_by = :staff_user_id).
     */
    public function testCreatorStaffCanAccessDocumentPreview(): void {
        // Staff TU id 2 (Admin Prodi TI)
        $staffUserId = 2;

        $docId = $this->createTemporaryDocument([
            'created_by'                 => $staffUserId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 3, // Dosen TI
            'applicant_academic_unit_id' => 2, // Prodi TI
        ]);

        try {
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, $staffUserId);
            if (!$canAccess) {
                throw new RuntimeException("Staff TU pembuat dokumen seharusnya diizinkan mengakses dokumen (staffCanAccessDocument returned false)");
            }
        } finally {
            $this->deleteDocument($docId);
        }
    }

    /**
     * 1b. Staff pembuat dokumen langsung lolos otorisasi (early return) meskipun unit belum ter-resolve.
     */
    public function testCreatorStaffCanAccessDocumentEvenIfAcademicUnitUnresolved(): void {
        // Buat akun user staff baru yang belum memiliki baris di tabel staff atau academic_units
        $testEmail = 'staff.unresolved.' . uniqid() . '@politeknik.ac.id';
        $userStmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active, created_at, updated_at)
            VALUES (:email, 'secret', 'staff_tu', 1, NOW(), NOW())
            RETURNING id
        ");
        $userStmt->execute(['email' => $testEmail]);
        $unresolvedStaffUserId = (int) $userStmt->fetchColumn();

        $docId = $this->createTemporaryDocument([
            'created_by'                 => $unresolvedStaffUserId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 3,
            'applicant_academic_unit_id' => 2,
        ]);

        try {
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, $unresolvedStaffUserId);
            if (!$canAccess) {
                throw new RuntimeException("Staff pembuat dokumen harus dapat mengakses dokumen via early return meskipun unit belum ter-resolve");
            }
        } finally {
            $this->deleteDocument($docId);
            $this->db->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $unresolvedStaffUserId]);
        }
    }

    /**
     * 2. Staf TU dalam unit akademik yang sama dapat mengakses dokumen pemohon dosen meski bukan pembuatnya.
     */
    public function testStaffCanAccessLecturerDocumentWithinSameAcademicUnitEvenIfNotCreator(): void {
        $staffUserId = 2; // Staff TI (unit 2)
        $otherUserId = 900; // Bukan staff 2

        $docId = $this->createTemporaryDocument([
            'created_by'                 => $otherUserId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 3, // Dosen TI (unit 2)
            'applicant_academic_unit_id' => 2, // Prodi TI
        ]);

        try {
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, $staffUserId);
            if (!$canAccess) {
                throw new RuntimeException("Staff TU seharusnya diizinkan mengakses dokumen dosen dalam unit akademik yang sama");
            }
        } finally {
            $this->deleteDocument($docId);
        }
    }

    /**
     * 3. Multi-tenant isolation: Staf TU tidak dapat mengakses dokumen departemen lain bila bukan pembuatnya.
     */
    public function testMultiTenantIsolationPreventsUnrelatedStaffFromAccessingLecturerDocument(): void {
        $staffUserId = 2; // Staff TI (unit 2)
        $otherUserId = 900; // Bukan staff 2

        // Dokumen milik departemen lain (unit 101)
        $foreignDocId = $this->createTemporaryDocument([
            'created_by'                 => $otherUserId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 921, // Dosen luar unit
            'applicant_academic_unit_id' => 101, // Unit asing
        ]);

        try {
            $canAccess = $this->documentModel->staffCanAccessDocument($foreignDocId, $staffUserId);
            if ($canAccess) {
                throw new RuntimeException("Multi-tenant isolasi dilanggar: Staff TU dapat mengakses dokumen dosen departemen lain");
            }
        } finally {
            $this->deleteDocument($foreignDocId);
        }
    }

    /**
     * 4. Memastikan method DocumentQueueController::preview tidak menolak dengan HTTP 404 "Dokumen tidak ditemukan."
     * untuk Staff TU yang membuat pengajuan surat dosen.
     */
    public function testPreviewStreamEndpointReturnsOkForAuthorizedStaffCreator(): void {
        $staffUserId = 2;
        $docId = $this->createTemporaryDocument([
            'created_by'                 => $staffUserId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => 3,
            'applicant_academic_unit_id' => 2,
            'file_path'                  => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
        ]);

        try {
            Session::set('user_id', $staffUserId);
            Session::set('role', 'staff_tu');
            Session::set('user', [
                'id'                 => $staffUserId,
                'role'               => 'staff_tu',
                'name'               => 'Staff TU TI',
                'academic_unit_id'   => 2,
                'academic_unit_type' => 'prodi',
            ]);

            // Panggil DocumentQueueController::preview via reflection / controller execution
            $controller = new DocumentQueueController();
            $method = new \ReflectionMethod($controller, 'staffScopeDenied');
            $method->setAccessible(true);
            $user = Session::get('user');

            $denied = $method->invoke($controller, $docId, $user);
            if ($denied) {
                throw new RuntimeException("staffScopeDenied() mengembalikan true (ditolak) untuk staf pembuat dokumen");
            }
        } finally {
            $this->deleteDocument($docId);
            Session::remove('user_id');
            Session::remove('role');
            Session::remove('user');
        }
    }
}
