<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Position;
use Core\Database;
use PDO;
use RuntimeException;

class PositionModelTest {
    private PDO $db;
    private Position $positionModel;
    private array $cleanupPositionIds = [];
    private array $cleanupDocumentIds = [];
    private array $cleanupHistoryIds = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
        $this->positionModel = new Position();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testGetAllWithDetailsPendingCount',
            'testGetImpactedDocumentsV2',
            'testUpdateWithHistoryAndReassignPendingApprovalSteps',
            'testUpdateWithHistoryDoesNotMutateUnrelatedPositionSteps',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupPositionIds = [];
        $this->cleanupDocumentIds = [];
        $this->cleanupHistoryIds = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocumentIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocumentIds));
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            $this->cleanupDocumentIds = [];
        }

        if (!empty($this->cleanupPositionIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupPositionIds));
            $this->db->exec("DELETE FROM position_history WHERE position_id IN ({$inClause})");
            $this->db->exec("DELETE FROM positions WHERE id IN ({$inClause})");
            $this->cleanupPositionIds = [];
        }
    }

    /**
     * 1. Uji getAllWithDetails menghitung pending_documents via document_approval_steps tanpa error
     */
    public function testGetAllWithDetailsPendingCount(): void {
        $positions = $this->positionModel->getAllWithDetails();
        $this->assertTrue(is_array($positions), "getAllWithDetails harus mengembalikan array");
        $this->assertTrue(count($positions) > 0, "Harus ada minimal satu jabatan dari seed");

        $first = $positions[0];
        $this->assertTrue(isset($first['id']), "Jabatan harus memiliki id");
        $this->assertTrue(isset($first['name']), "Jabatan harus memiliki name");
        $this->assertTrue(isset($first['unit_name']), "Jabatan harus memiliki unit_name");
        $this->assertTrue(array_key_exists('pending_documents', $first), "Jabatan harus memiliki pending_documents");
        $this->assertTrue(is_int($first['pending_documents']), "pending_documents harus bertipe integer");
    }

    /**
     * 2. Uji getImpactedDocuments membaca dokumen tertunda dari document_approval_steps & applicant_user_id
     */
    public function testGetImpactedDocumentsV2(): void {
        // Ambil salah satu posisi yang ada
        $positions = $this->positionModel->getAllWithDetails();
        $pos = $positions[0];
        $posId = (int) $pos['id'];

        $impacted = $this->positionModel->getImpactedDocuments($posId);
        $this->assertTrue(is_array($impacted), "getImpactedDocuments harus mengembalikan array");

        // Jika ada dokumen tertunda, validasi field yang diekspos
        if (!empty($impacted)) {
            $doc = $impacted[0];
            $this->assertTrue(array_key_exists('submission_code', $doc), "Dokumen harus memiliki submission_code");
            $this->assertTrue(array_key_exists('title', $doc), "Dokumen harus memiliki title");
            $this->assertTrue(array_key_exists('student_name', $doc), "Dokumen harus memiliki student_name");
            $this->assertTrue(array_key_exists('role_label', $doc), "Dokumen harus memiliki role_label");
            $this->assertTrue(array_key_exists('step_order', $doc), "Dokumen harus memiliki step_order");
        }
    }

    /**
     * 3. Uji suksesi jabatan: updateWithHistory mencatat position_history dan mereassign approver_user_id
     */
    public function testUpdateWithHistoryAndReassignPendingApprovalSteps(): void {
        // Ambil dua dosen berbeda dari seed
        $stmtLect = $this->db->query("SELECT id, user_id, name FROM lecturers ORDER BY id ASC LIMIT 2");
        $lecturers = $stmtLect->fetchAll();
        if (count($lecturers) < 2) {
            throw new RuntimeException("Dibutuhkan minimal 2 dosen pada database untuk pengujian suksesi");
        }
        $lectOld = $lecturers[0];
        $lectNew = $lecturers[1];

        // Buat dummy position dengan dosen lama
        $posStmt = $this->db->prepare("
            INSERT INTO positions (name, academic_unit_id, lecturer_id, status, start_date)
            VALUES ('Ketua Uji Suksesi TDD', 2, :lid, 'definitif', '2026-01-01')
        RETURNING id
        ");
        $posStmt->execute(['lid' => (int) $lectOld['id']]);
        $posId = (int) $posStmt->fetchColumn();
        $this->cleanupPositionIds[] = $posId;

        // Buat dummy document dengan pending step untuk user_id dosen lama
        $docStmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                'TEST-SUKSESI-" . bin2hex(random_bytes(3)) . "', 'Dokumen Suksesi Test', 'Uji Reassign Approval', 1, 1,
                'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1
            )
        RETURNING id
        ");
        $docStmt->execute();
        $docId = (int) $docStmt->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        // Buat approval step berstatus pending untuk dosen lama (user_id)
        $stepStmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, role_label, approver_user_id, action_type, status
            ) VALUES (
                :doc_id, 1, 'Ketua Uji Suksesi TDD', :uid, 'verify', 'pending'
            )
        RETURNING id
        ");
        $stepStmt->execute([
            'doc_id' => $docId,
            'uid'    => (int) $lectOld['user_id'],
        ]);
        $stepId = (int) $stepStmt->fetchColumn();

        // Lakukan suksesi ke dosen baru via updateWithHistory
        $adminUserId = 1; // atau admin id
        $success = $this->positionModel->updateWithHistory($posId, [
            'name'             => 'Ketua Uji Suksesi TDD',
            'academic_unit_id' => 2,
            'lecturer_id'      => (int) $lectNew['id'],
            'status'           => 'definitif',
            'start_date'       => '2026-02-01',
            'notes'            => 'Pergantian pejabat suksesi otomatis.',
        ], $adminUserId);

        $this->assertTrue($success, "updateWithHistory harus berhasil dieksekusi");

        // 1. Verifikasi data positions ter-update ke dosen baru
        $updatedPos = $this->positionModel->find($posId);
        $this->assertEquals((int) $lectNew['id'], (int) $updatedPos['lecturer_id'], "lecturer_id pada positions harus menjadi dosen baru");

        // 2. Verifikasi riwayat tercatat di position_history
        $histStmt = $this->db->prepare("SELECT * FROM position_history WHERE position_id = :pid ORDER BY id DESC LIMIT 1");
        $histStmt->execute(['pid' => $posId]);
        $history = $histStmt->fetch();
        $this->assertTrue($history !== false, "Rekaman position_history harus berhasil dibuat");
        $this->assertEquals((int) $lectOld['id'], (int) $history['previous_lecturer_id'], "previous_lecturer_id harus sesuai");
        $this->assertEquals((int) $lectNew['id'], (int) $history['new_lecturer_id'], "new_lecturer_id harus sesuai");

        // 3. Verifikasi approval step pending dialihkan ke user_id dosen baru
        $stepCheck = $this->db->prepare("SELECT approver_user_id, status FROM document_approval_steps WHERE id = :sid");
        $stepCheck->execute(['sid' => $stepId]);
        $stepRow = $stepCheck->fetch();
        $this->assertEquals((int) $lectNew['user_id'], (int) $stepRow['approver_user_id'], "approver_user_id pada pending step harus beralih ke user_id dosen baru");
        $this->assertEquals('pending', $stepRow['status'], "status approval step harus tetap pending");
    }

    /**
     * 4. Pastikan mutasi jabatan hanya menyentuh step pada jabatan & unit terkait,
     *    tidak mengubah pending step jabatan lain milik dosen yang sama.
     */
    public function testUpdateWithHistoryDoesNotMutateUnrelatedPositionSteps(): void {
        $stmtLect = $this->db->query("SELECT id, user_id FROM lecturers ORDER BY id ASC LIMIT 2");
        $lecturers = $stmtLect->fetchAll();
        if (count($lecturers) < 2) {
            throw new RuntimeException("Dibutuhkan minimal 2 dosen pada database");
        }
        $lectOld = $lecturers[0];
        $lectNew = $lecturers[1];

        $posName = 'Jabatan Terisolasi TDD ' . bin2hex(random_bytes(3));
        $posStmt = $this->db->prepare("
            INSERT INTO positions (name, academic_unit_id, lecturer_id, status, start_date)
            VALUES (:name, 2, :lid, 'definitif', '2026-01-01')
        RETURNING id
        ");
        $posStmt->execute(['name' => $posName, 'lid' => (int) $lectOld['id']]);
        $posId = (int) $posStmt->fetchColumn();
        $this->cleanupPositionIds[] = $posId;

        $docStmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dokumen Kaprodi Terpisah', 'Uji Isolasi Jabatan', 3, 1,
                'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 1
            )
        RETURNING id
        ");
        $docStmt->execute(['code' => 'TEST-ISO-' . bin2hex(random_bytes(3))]);
        $docId = (int) $docStmt->fetchColumn();
        $this->cleanupDocumentIds[] = $docId;

        $stepStmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, role_label, role_type, approver_user_id, action_type, status
            ) VALUES (
                :doc_id, 1, 'Kaprodi', 'penandatangan', :uid, 'sign', 'pending'
            )
        RETURNING id
        ");
        $stepStmt->execute(['doc_id' => $docId, 'uid' => (int) $lectOld['user_id']]);
        $kaprodiStepId = (int) $stepStmt->fetchColumn();

        $this->positionModel->updateWithHistory($posId, [
            'name'             => $posName,
            'academic_unit_id' => 2,
            'lecturer_id'      => (int) $lectNew['id'],
            'status'           => 'definitif',
            'start_date'       => '2026-02-01',
            'notes'            => 'Uji isolasi suksesi.',
        ], 1);

        $check = $this->db->prepare("SELECT approver_user_id FROM document_approval_steps WHERE id = :sid");
        $check->execute(['sid' => $kaprodiStepId]);
        $actualUid = (int) $check->fetchColumn();
        $this->assertEquals(
            (int) $lectOld['user_id'],
            $actualUid,
            "Pending step untuk jabatan 'Kaprodi' tidak boleh berubah saat jabatan lain milik dosen yang sama dimutasi"
        );
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . " (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
        }
    }

    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new RuntimeException($message . " (Condition is not true)");
        }
    }
}
