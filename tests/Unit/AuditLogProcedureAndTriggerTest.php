<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\AuditLog as AuditLogHelper;
use App\Models\AuditLog as AuditLogModel;
use Core\Database;
use PDO;
use RuntimeException;

class AuditLogProcedureAndTriggerTest {
    private PDO $db;
    private AuditLogModel $auditLogModel;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->auditLogModel = new AuditLogModel();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testSpLogAuditInsertsRowAndSetsSessionFlag',
            'testNoDuplicateAuditLogWhenAppLogsInSameTransaction',
            'testFallbackTriggerLogsDirectSqlStatusUpdate',
            'testUpdatedAtTriggerUpdatesTimestampAutomatically',
            'testAuditLogModelSearchIlikeAndIntervalFilter',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function createTestDocument(): int {
        $id = $this->db->query('SELECT id FROM documents ORDER BY id ASC LIMIT 1')->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $userId = (int) $this->db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
        $unitId = (int) $this->db->query('SELECT id FROM academic_units ORDER BY id ASC LIMIT 1')->fetchColumn();
        $typeId = (int) $this->db->query('SELECT id FROM document_types ORDER BY id ASC LIMIT 1')->fetchColumn();
        if (!$userId || !$unitId || !$typeId) {
            throw new RuntimeException('Data master (users/academic_units/document_types) kosong.');
        }
        $stmt = $this->db->prepare("
            INSERT INTO documents (submission_code, title, applicant_user_id, applicant_academic_unit_id, document_type_id, status, created_by, route_type)
            VALUES (:code, 'Dokumen Uji Audit', :uid, :unit, :tid, 'draft', :cby, 'langsung_dosen')
            RETURNING id
        ");
        $stmt->execute([
            'code' => 'TEST-AUDIT-' . uniqid(),
            'uid'  => $userId,
            'unit' => $unitId,
            'tid'  => $typeId,
            'cby'  => $userId,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function testSpLogAuditInsertsRowAndSetsSessionFlag(): void {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                CALL sp_log_audit(
                    p_action => :action,
                    p_audit_id => NULL,
                    p_description => :desc
                )
            ");
            $stmt->execute([
                'action' => 'TEST_SP_LOG_AUDIT',
                'desc'   => 'Uji prosedur sp_log_audit',
            ]);
            $auditId = (int) $stmt->fetchColumn();
            $this->assert($auditId > 0, 'sp_log_audit harus mengembalikan OUT p_audit_id > 0.');

            $flag = $this->db->query("SELECT current_setting('signet.audit_logged', true)")->fetchColumn();
            $this->assert($flag === '1', "signet.audit_logged harus bernilai '1', dapat: " . var_export($flag, true));

            $row = $this->db->query("SELECT action, description FROM audit_logs WHERE id = {$auditId}")->fetch(PDO::FETCH_ASSOC);
            $this->assert($row && $row['action'] === 'TEST_SP_LOG_AUDIT', 'Baris audit_logs tidak ditemukan setelah CALL sp_log_audit.');
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testNoDuplicateAuditLogWhenAppLogsInSameTransaction(): void {
        $this->db->beginTransaction();
        try {
            $docId = $this->createTestDocument();
            $stmtDoc = $this->db->prepare('SELECT status FROM documents WHERE id = :id');
            $stmtDoc->execute(['id' => $docId]);
            $oldStatus = (string) $stmtDoc->fetchColumn();
            $newStatus = $oldStatus === 'draft' ? 'checking_staff' : 'draft';

            $beforeCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId}")->fetchColumn();

            AuditLogHelper::log('APP_TEST_STATUS_CHANGE', 'Perubahan dari aplikasi', $docId);
            $upd = $this->db->prepare('UPDATE documents SET status = :status WHERE id = :id');
            $upd->execute(['status' => $newStatus, 'id' => $docId]);

            $afterCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId}")->fetchColumn();
            $this->assert(
                $afterCount === $beforeCount + 1,
                "Harus tercatat tepat 1 baris audit (tanpa duplikasi fallback), sebelum={$beforeCount}, sesudah={$afterCount}"
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testFallbackTriggerLogsDirectSqlStatusUpdate(): void {
        $this->db->beginTransaction();
        try {
            $docId = $this->createTestDocument();
            // Reset flag in case createTestDocument triggered INSERT fallback
            $this->db->exec("SELECT set_config('signet.audit_logged', '', true)");
            $stmtDoc = $this->db->prepare('SELECT status FROM documents WHERE id = :id');
            $stmtDoc->execute(['id' => $docId]);
            $oldStatus = (string) $stmtDoc->fetchColumn();
            $newStatus = $oldStatus === 'draft' ? 'checking_staff' : 'draft';

            $beforeCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId} AND action = 'DB_UPDATE_DOCUMENT_STATUS'")->fetchColumn();

            $upd = $this->db->prepare('UPDATE documents SET status = :status WHERE id = :id');
            $upd->execute(['status' => $newStatus, 'id' => $docId]);

            $afterCount = (int) $this->db->query("SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId} AND action = 'DB_UPDATE_DOCUMENT_STATUS'")->fetchColumn();
            $this->assert(
                $afterCount === $beforeCount + 1,
                "Trigger fallback harus mencatat DB_UPDATE_DOCUMENT_STATUS untuk mutasi SQL langsung, sebelum={$beforeCount}, sesudah={$afterCount}"
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testUpdatedAtTriggerUpdatesTimestampAutomatically(): void {
        $this->db->beginTransaction();
        try {
            $userId = (int) $this->db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
            $unitId = (int) $this->db->query('SELECT id FROM academic_units ORDER BY id ASC LIMIT 1')->fetchColumn();
            $typeId = (int) $this->db->query('SELECT id FROM document_types ORDER BY id ASC LIMIT 1')->fetchColumn();
            $stmt = $this->db->prepare("
                INSERT INTO documents (submission_code, title, applicant_user_id, applicant_academic_unit_id, document_type_id, status, created_by, route_type, updated_at)
                VALUES (:code, 'Dokumen Uji Trigger', :uid, :unit, :tid, 'draft', :cby, 'langsung_dosen', TIMESTAMP '2000-01-01 00:00:00')
                RETURNING id
            ");
            $stmt->execute([
                'code' => 'TEST-UPD-' . uniqid(),
                'uid'  => $userId,
                'unit' => $unitId,
                'tid'  => $typeId,
                'cby'  => $userId,
            ]);
            $docId = (int) $stmt->fetchColumn();

            $upd = $this->db->prepare("UPDATE documents SET notes = 'uji trigger' WHERE id = :id");
            $upd->execute(['id' => $docId]);

            $after = (string) $this->db->query("SELECT updated_at FROM documents WHERE id = {$docId}")->fetchColumn();
            $this->assert(
                substr($after, 0, 4) !== '2000',
                "Trigger BEFORE UPDATE harus memperbarui updated_at secara otomatis, dapat: {$after}"
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    public function testAuditLogModelSearchIlikeAndIntervalFilter(): void {
        $this->db->beginTransaction();
        try {
            AuditLogHelper::log('TEST_ILIKE_ACTION', 'Deskripsi Khusus CaseInsensitive');
            $res = $this->auditLogModel->getFilteredLogs([
                'search'  => 'caseinsensitive',
                'periode' => '7',
            ]);
            $rows = $res['items'] ?? $res['logs'] ?? $res['data'] ?? [];
            $this->assert(
                count($rows) >= 1,
                'Filter pencarian ILIKE dan periode INTERVAL 7 hari harus menemukan rekaman audit.'
            );
        } finally {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }
}
