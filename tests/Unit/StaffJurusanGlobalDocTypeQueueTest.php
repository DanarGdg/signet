<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Uji Kelayakan Predikat Scoping Antrean Staff TU Jurusan untuk Dokumen Global & Spesifik Unit
 */
class StaffJurusanGlobalDocTypeQueueTest {
    private PDO $db;
    private Document $documentModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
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
            'testStaffCanAccessDocumentWithGlobalDocTypeForSameDepartment',
            'testStaffFromOtherDepartmentCannotAccessDocument',
            'testStaffProdiCannotAccessJurusanScopeDocument',
            'testStaffQueueReturnsDocumentInNeedsReviewForStaffJurusan',
            'testStaffQueueMaintainsCrossDepartmentIsolation',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    private function createTestDocument(int $applicantUserId, int $applicantUnitId, int $docTypeId): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id,
                created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, is_route_customized, file_path, notes, created_at, updated_at
            ) VALUES (
                :code, 'Test Surat Magang Global', 'Permohonan magang uji', :type_id,
                :created_by, 'mahasiswa', :applicant_user_id, :unit_id,
                'pejabat', 'checking_staff', 1, 0, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'Catatan uji', NOW(), NOW()
            )
        RETURNING id
        ");
        $code = 'TEST-GLOBAL-' . uniqid();
        $stmt->execute([
            'code' => $code,
            'type_id' => $docTypeId,
            'created_by' => $applicantUserId,
            'applicant_user_id' => $applicantUserId,
            'unit_id' => $applicantUnitId,
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function createGlobalJurusanDocType(): int {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active
            ) VALUES (
                'Surat Uji Global Jurusan', :code, 'pejabat', 'jurusan', NULL, 1, 'Deskripsi uji global', 1
            )
        RETURNING id
        ");
        $code = 'TEST-GLB-' . uniqid();
        $stmt->execute(['code' => $code]);
        return (int) $stmt->fetchColumn();
    }

    private function cleanup(array $docIds, array $typeIds): void {
        if (!empty($docIds)) {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
        }
        if (!empty($typeIds)) {
            $in = implode(',', array_map('intval', $typeIds));
            $this->db->exec("DELETE FROM document_types WHERE id IN ($in)");
        }
    }

    public function testStaffCanAccessDocumentWithGlobalDocTypeForSameDepartment(): void {
        $typeId = $this->createGlobalJurusanDocType();
        // Danar Mahasiswa (user 1, prodi 2 - TI, child of JTIK 1)
        $docId = $this->createTestDocument(1, 2, $typeId);

        try {
            // Staff TU Jurusan TIK (user 1001, unit 1)
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, 1001);
            if (!$canAccess) {
                throw new RuntimeException("Staff TU Jurusan TIK (user 1001) harus dapat mengakses dokumen berlingkup jurusan dengan academic_unit_id IS NULL.");
            }
        } finally {
            $this->cleanup([$docId], [$typeId]);
        }
    }

    public function testStaffFromOtherDepartmentCannotAccessDocument(): void {
        $typeId = $this->createGlobalJurusanDocType();
        // Danar Mahasiswa (prodi TI / unit 2, under JTIK 1)
        $docId = $this->createTestDocument(1, 2, $typeId);

        try {
            // Staff TU Jurusan Mesin (user 1101, unit 101)
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, 1101);
            if ($canAccess) {
                throw new RuntimeException("Staff TU Jurusan Mesin (user 1101) TIDAK BOLEH dapat mengakses dokumen mahasiswa JTIK.");
            }
        } finally {
            $this->cleanup([$docId], [$typeId]);
        }
    }

    public function testStaffProdiCannotAccessJurusanScopeDocument(): void {
        $typeId = $this->createGlobalJurusanDocType();
        // Danar Mahasiswa (prodi TI / unit 2)
        $docId = $this->createTestDocument(1, 2, $typeId);

        try {
            // Staff TU Prodi TI (user 1002, unit 2)
            $canAccess = $this->documentModel->staffCanAccessDocument($docId, 1002);
            if ($canAccess) {
                throw new RuntimeException("Staff TU Prodi TI (user 1002) TIDAK BOLEH dapat mengakses dokumen berlingkup jurusan.");
            }
        } finally {
            $this->cleanup([$docId], [$typeId]);
        }
    }

    public function testStaffQueueReturnsDocumentInNeedsReviewForStaffJurusan(): void {
        $typeId = $this->createGlobalJurusanDocType();
        $docId = $this->createTestDocument(1, 2, $typeId);

        try {
            // getStaffQueue for JTIK (unit 1, jurusan, needs_review)
            $queue = $this->documentModel->getStaffQueue(1, 'jurusan', 'needs_review');
            $found = false;
            foreach ($queue as $doc) {
                if ((int) $doc['id'] === $docId) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new RuntimeException("Dokumen ID {$docId} harus muncul dalam getStaffQueue untuk Jurusan TIK (unit 1).");
            }
        } finally {
            $this->cleanup([$docId], [$typeId]);
        }
    }

    public function testStaffQueueMaintainsCrossDepartmentIsolation(): void {
        $typeId = $this->createGlobalJurusanDocType();
        $docId = $this->createTestDocument(1, 2, $typeId);

        try {
            // getStaffQueue for JTM (unit 101, jurusan, needs_review)
            $queueMesin = $this->documentModel->getStaffQueue(101, 'jurusan', 'needs_review');
            foreach ($queueMesin as $doc) {
                if ((int) $doc['id'] === $docId) {
                    throw new RuntimeException("Dokumen ID {$docId} TIDAK BOLEH muncul di antrean Jurusan Mesin (unit 101).");
                }
            }

            // getStaffQueue for TI (unit 2, prodi, needs_review)
            $queueProdi = $this->documentModel->getStaffQueue(2, 'prodi', 'needs_review');
            foreach ($queueProdi as $doc) {
                if ((int) $doc['id'] === $docId) {
                    throw new RuntimeException("Dokumen ID {$docId} TIDAK BOLEH muncul di antrean Prodi TI (unit 2).");
                }
            }
        } finally {
            $this->cleanup([$docId], [$typeId]);
        }
    }
}
