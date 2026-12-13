<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use PDOException;
use RuntimeException;

class PlpgsqlContractIntegrationTest {
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $sqlPath = __DIR__ . '/../../database/plpgsql.sql';
        if (file_exists($sqlPath)) {
            $this->db->exec((string) file_get_contents($sqlPath));
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testFunctionsAndExceptionHandling',
            'testProceduresPositionalNamedAndCombinedNotations',
            'testDocumentVersionsFinalImmutabilityAndPromotion',
            'testAuditLogsAppendOnlyAndOnDeleteSetNull',
            'testDocumentsTerminalStatusImmutability',
            'testDisableAndEnableTriggerBehavior',
            'testPlpgsqlCatalogRegistration',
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

    private function assertThrowsPdoException(callable $fn, string $message): void {
        $inTx = $this->db->inTransaction();
        if ($inTx) {
            $this->db->exec('SAVEPOINT sp_assert_throws');
        }
        try {
            $fn();
        } catch (PDOException $e) {
            if ($inTx) {
                $this->db->exec('ROLLBACK TO SAVEPOINT sp_assert_throws');
            }
            return;
        }
        if ($inTx) {
            $this->db->exec('RELEASE SAVEPOINT sp_assert_throws');
        }
        throw new RuntimeException($message);
    }

    private function getAnyUserId(): int {
        return (int) $this->db->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
    }

    private function getAnyUnitId(): int {
        return (int) $this->db->query('SELECT id FROM academic_units ORDER BY id ASC LIMIT 1')->fetchColumn();
    }

    private function getAnyDocTypeId(): int {
        return (int) $this->db->query('SELECT id FROM document_types ORDER BY id ASC LIMIT 1')->fetchColumn();
    }

    private function createTempDocument(string $status = 'draft'): int {
        $userId = $this->getAnyUserId();
        $unitId = $this->getAnyUnitId();
        $typeId = $this->getAnyDocTypeId();
        $stmt = $this->db->prepare(
            "INSERT INTO documents (submission_code, document_type_id, applicant_user_id, applicant_academic_unit_id, created_by, route_type, title, status)
             VALUES (:code, :type_id, :user_id, :unit_id, :created_by, 'pejabat', 'Uji Kontrak PL/pgSQL', :status)
             RETURNING id"
        );
        $stmt->execute([
            'code'       => 'TST-' . uniqid(),
            'type_id'    => $typeId,
            'user_id'    => $userId,
            'unit_id'    => $unitId,
            'created_by' => $userId,
            'status'     => $status,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function testFunctionsAndExceptionHandling(): void {
        $roman = $this->db->query("SELECT fn_roman_month(12)")->fetchColumn();
        $this->assert($roman === 'XII', 'fn_roman_month(12) harus mengembalikan XII.');

        $this->assertThrowsPdoException(
            fn() => $this->db->query("SELECT fn_roman_month(13)"),
            'fn_roman_month(13) harus membangkitkan EXCEPTION.'
        );

        $formatted = $this->db->query("SELECT fn_format_letter_number('TIK', 2026, 7, '{urut}/{code}/{bulan}/{tahun}', 'SRT', 12)")->fetchColumn();
        $this->assert(is_string($formatted) && str_contains($formatted, '007/TIK/XII/2026'), 'fn_format_letter_number harus memformat nomor surat dengan token {urut}/{code}/{bulan}/{tahun}.');

        $display = $this->db->query("SELECT fn_applicant_display('mahasiswa', 'Budi', NULL, NULL, NULL)")->fetchColumn();
        $this->assert(str_contains((string) $display, 'Budi'), 'fn_applicant_display harus memuat nama pemohon.');

        $identifier = $this->db->query("SELECT fn_applicant_identifier('mahasiswa', '2301', NULL)")->fetchColumn();
        $this->assert($identifier === '2301', 'fn_applicant_identifier harus mengembalikan NIM jika tersedia.');
    }

    public function testProceduresPositionalNamedAndCombinedNotations(): void {
        $this->db->beginTransaction();
        try {
            // 1. INOUT positional
            $stmt = $this->db->prepare("CALL sp_normalize_letter_pattern(?)");
            $pattern = '  {urut}/{code}/{tahun}  ';
            $stmt->bindParam(1, $pattern, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 255);
            $stmt->execute();
            $this->assert(is_string($pattern) && str_contains($pattern, '{urut}'), 'sp_normalize_letter_pattern INOUT harus mengembalikan pola valid.');

            $this->assertThrowsPdoException(function () {
                $bad = '{code}/{tahun}';
                $stmtBad = $this->db->prepare("CALL sp_normalize_letter_pattern(?)");
                $stmtBad->bindParam(1, $bad, PDO::PARAM_STR | PDO::PARAM_INPUT_OUTPUT, 255);
                $stmtBad->execute();
            }, 'sp_normalize_letter_pattern tanpa token {urut} harus membangkitkan EXCEPTION.');

            // 2. Named notation (=>) dengan DEFAULT
            $userId = $this->getAnyUserId();
            $stmt2 = $this->db->prepare(
                "CALL sp_log_audit(
                    p_action => 'TEST_CONTRACT_NAMED',
                    p_description => 'Uji named notation',
                    p_user_id => :uid,
                    p_audit_id => NULL
                )"
            );
            $stmt2->execute(['uid' => $userId]);
            $row = $stmt2->fetch(PDO::FETCH_ASSOC);
            $this->assert(!empty($row['p_audit_id']), 'sp_log_audit named notation harus mengembalikan p_audit_id.');

            // 3. Combination notation (positional + named =>)
            $docId = $this->createTempDocument('draft');
            $unitId = $this->getAnyUnitId();
            $stmt3 = $this->db->prepare(
                "CALL sp_allocate_letter_number(:doc_id, :unit_id, :alloc_by, p_letter_number => NULL, p_sequence_number => NULL)"
            );
            $stmt3->execute([
                'doc_id'   => $docId,
                'unit_id'  => $unitId,
                'alloc_by' => $userId,
            ]);
            $row3 = $stmt3->fetch(PDO::FETCH_ASSOC);
            $this->assert(!empty($row3['p_letter_number']) && !empty($row3['p_sequence_number']), 'sp_allocate_letter_number notasi kombinasi harus mengembalikan nomor & urutan surat.');
        } finally {
            $this->db->rollBack();
        }
    }

    public function testDocumentVersionsFinalImmutabilityAndPromotion(): void {
        $this->db->beginTransaction();
        try {
            $docId = $this->createTempDocument('draft');
            $userId = $this->getAnyUserId();

            $stmt = $this->db->prepare(
                "INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, is_final)
                 VALUES (:doc_id, 1, 'uploads/test.pdf', 1024, :uid, 0)
                 RETURNING id"
            );
            $stmt->execute(['doc_id' => $docId, 'uid' => $userId]);
            $verId = (int) $stmt->fetchColumn();

            // Promosi is_final 0 -> 1 harus diizinkan
            $this->db->exec("UPDATE document_versions SET is_final = 1 WHERE id = {$verId}");

            // Mutasi atribut isi berkas final harus ditolak
            $this->assertThrowsPdoException(
                fn() => $this->db->exec("UPDATE document_versions SET file_path = 'uploads/hacked.pdf' WHERE id = {$verId}"),
                'UPDATE pada document_versions dengan is_final=1 harus ditolak.'
            );

            // DELETE pada berkas final harus ditolak pada mode normal
            $this->assertThrowsPdoException(
                fn() => $this->db->exec("DELETE FROM document_versions WHERE id = {$verId}"),
                'DELETE pada document_versions dengan is_final=1 harus ditolak.'
            );

            // Pembersihan dengan signet.allow_maintenance = 'on' harus diizinkan
            $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
            $this->db->exec("DELETE FROM document_versions WHERE id = {$verId}");
        } finally {
            $this->db->rollBack();
        }
    }

    public function testAuditLogsAppendOnlyAndOnDeleteSetNull(): void {
        $this->db->beginTransaction();
        try {
            $docId = $this->createTempDocument('draft');
            $userId = $this->getAnyUserId();

            $stmt = $this->db->prepare(
                "INSERT INTO audit_logs (user_id, document_id, action, description)
                 VALUES (:uid, :doc_id, 'TEST_APPEND_ONLY', 'Awal')
                 RETURNING id"
            );
            $stmt->execute(['uid' => $userId, 'doc_id' => $docId]);
            $auditId = (int) $stmt->fetchColumn();

            // UPDATE atribut isi audit harus ditolak
            $this->assertThrowsPdoException(
                fn() => $this->db->exec("UPDATE audit_logs SET description = 'Diubah' WHERE id = {$auditId}"),
                'UPDATE isi audit_logs harus ditolak.'
            );

            // DELETE pada mode normal harus ditolak
            $this->assertThrowsPdoException(
                fn() => $this->db->exec("DELETE FROM audit_logs WHERE id = {$auditId}"),
                'DELETE audit_logs pada mode normal harus ditolak.'
            );

            // ON DELETE SET NULL saat dokumen dihapus harus diizinkan
            $this->db->exec("DELETE FROM documents WHERE id = {$docId}");
            $docIdAfter = $this->db->query("SELECT document_id FROM audit_logs WHERE id = {$auditId}")->fetchColumn();
            $this->assert($docIdAfter === null || $docIdAfter === false, 'ON DELETE SET NULL pada audit_logs.document_id harus diizinkan.');

            // Pembersihan dengan signet.allow_maintenance = 'on' harus diizinkan
            $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
            $this->db->exec("DELETE FROM audit_logs WHERE id = {$auditId}");
        } finally {
            $this->db->rollBack();
        }
    }

    public function testDocumentsTerminalStatusImmutability(): void {
        $this->db->beginTransaction();
        try {
            foreach (['signed', 'rejected', 'withdrawn'] as $terminalStatus) {
                $docId = $this->createTempDocument($terminalStatus);

                $this->assertThrowsPdoException(
                    fn() => $this->db->exec("UPDATE documents SET status = 'pending_verification' WHERE id = {$docId}"),
                    "Pembukaan ulang dokumen dari status terminal '{$terminalStatus}' harus ditolak."
                );
            }

            // Dengan signet.allow_maintenance = 'on' harus diizinkan
            $docId = $this->createTempDocument('signed');
            $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
            $this->db->exec("UPDATE documents SET status = 'draft' WHERE id = {$docId}");
            $newStatus = $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
            $this->assert($newStatus === 'draft', 'Perubahan status terminal dengan allow_maintenance=on harus diizinkan.');
        } finally {
            $this->db->rollBack();
        }
    }

    public function testDisableAndEnableTriggerBehavior(): void {
        $this->db->beginTransaction();
        try {
            $docId = $this->createTempDocument('signed');

            $this->db->exec("ALTER TABLE documents DISABLE TRIGGER trg_documents_terminal_status_immutable");
            $this->db->exec("UPDATE documents SET status = 'draft' WHERE id = {$docId}");
            $this->db->exec("ALTER TABLE documents ENABLE TRIGGER trg_documents_terminal_status_immutable");

            $status = $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
            $this->assert($status === 'draft', 'DISABLE TRIGGER harus mengizinkan update sementara.');
        } finally {
            $this->db->rollBack();
        }
    }

    public function testPlpgsqlCatalogRegistration(): void {
        $routines = $this->db->query("
            SELECT DISTINCT p.proname
            FROM pg_proc p
            JOIN pg_namespace n ON n.oid = p.pronamespace
            WHERE n.nspname = 'public'
              AND (p.proname LIKE 'fn_%' OR p.proname LIKE 'sp_%')
        ")->fetchAll(PDO::FETCH_COLUMN);
        $this->assert(in_array('fn_roman_month', $routines, true), 'Katalog pg_proc harus memuat fn_roman_month.');
        $this->assert(in_array('sp_log_audit', $routines, true), 'Katalog pg_proc harus memuat sp_log_audit.');

        $triggers = $this->db->query("
            SELECT DISTINCT t.tgname
            FROM pg_trigger t
            JOIN pg_class c ON c.oid = t.tgrelid
            JOIN pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public'
              AND NOT t.tgisinternal
        ")->fetchAll(PDO::FETCH_COLUMN);
        $this->assert(in_array('trg_document_versions_immutable_final', $triggers, true), 'Katalog pg_trigger harus memuat trg_document_versions_immutable_final.');
        $this->assert(in_array('trg_audit_logs_append_only', $triggers, true), 'Katalog pg_trigger harus memuat trg_audit_logs_append_only.');
        $this->assert(in_array('trg_documents_terminal_status_immutable', $triggers, true), 'Katalog pg_trigger harus memuat trg_documents_terminal_status_immutable.');
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (!defined('BASE_PATH')) {
        define('BASE_PATH', dirname(__DIR__, 2));
    }
    spl_autoload_register(function ($class) {
        $baseDir = __DIR__ . '/../../';
        $map = [
            'App\\'  => $baseDir . 'app/',
            'Core\\' => $baseDir . 'core/',
        ];
        foreach ($map as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (file_exists($file)) {
                    require_once $file;
                }
            }
        }
    });
    $test = new PlpgsqlContractIntegrationTest();
    $results = $test->runAll();
    echo json_encode($results, JSON_PRETTY_PRINT) . PHP_EOL;
    foreach ($results as $result) {
        if (empty($result['passed'])) {
            exit(1);
        }
    }
}
