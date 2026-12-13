<?php
declare(strict_types=1);

namespace Tests\Unit;

use Core\Database;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Pengujian Kontrak Skema Status Tiket Permintaan Dosen (Issue 09).
 *
 * Memverifikasi penolakan DB (CHECK constraint) terhadap penyisipan status lama
 * 'dialihkan' dan 'menunggu_info' pada tabel utama public.permintaan_dosen.
 */
class PermintaanDosenStatusContractMigrationTest {
    private PDO $db;

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testPublicSchemaRejectsLegacyStatuses',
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

    public function testPublicSchemaRejectsLegacyStatuses(): void {
        $docTypeId = (int) $this->db->query('SELECT id FROM document_types ORDER BY id ASC LIMIT 1')->fetchColumn();
        $requesterId = (int) $this->db->query('SELECT user_id FROM lecturers ORDER BY user_id ASC LIMIT 1')->fetchColumn();

        if ($docTypeId <= 0 || $requesterId <= 0) {
            throw new RuntimeException('Data master document_types / lecturers tidak ditemukan untuk uji schema public.');
        }

        foreach (['dialihkan', 'menunggu_info'] as $legacyStatus) {
            $this->db->beginTransaction();
            $rejected = false;
            try {
                $stmt = $this->db->prepare("
                    INSERT INTO permintaan_dosen (request_code, title, document_type_id, requester_id, purpose, status)
                    VALUES (:code, 'Uji Kontrak Schema Public', :dt_id, :req_id, 'Uji constraint', :status)
                ");
                $stmt->execute([
                    'code'   => 'PMT-CHK-' . strtoupper($legacyStatus) . '-' . getmypid(),
                    'dt_id'  => $docTypeId,
                    'req_id' => $requesterId,
                    'status' => $legacyStatus,
                ]);
            } catch (PDOException $e) {
                $rejected = true;
            } finally {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
            }

            if (!$rejected) {
                throw new RuntimeException("Tabel public.permintaan_dosen seharusnya menolak status '{$legacyStatus}'.");
            }
        }
    }
}
