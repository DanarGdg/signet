<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PermintaanDosen;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Kontrak kontraksi skema Ticket 02:
 * - Kolom entitas mati `activity_date` dan `signer_role` tidak lagi ada di `public.permintaan_dosen`
 * - Skrip migrasi skema tersedia dan idempoten saat dijalankan berulang
 * - Pembuatan tiket permintaan dosen melalui seam controller berjalan bersih tanpa kedua kolom mati
 */
class PermintaanDosenSchemaContractionTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];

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

    /**
     * @return array<string, array{passed: bool, error: ?string}>
     */
    public function runAll(): array {
        $results = [];
        $methods = [
            'testDeadColumnsAbsentFromPermintaanDosenSchemaCatalog',
            'testMigrationScriptExistsAndIsIdempotent',
            'testCreateTicketViaDosenControllerSucceedsWithoutDeadColumns',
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
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $cond, string $message): void {
        if ($cond) {
            throw new RuntimeException($message);
        }
    }

    private function cleanup(): void {
        if (empty($this->createdRequestIds)) {
            return;
        }
        TestDbCleanup::runInMaintenance($this->db, function (PDO $db): void {
            $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
            $stmtCodes = $db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
            $stmtCodes->execute($this->createdRequestIds);
            $codes = $stmtCodes->fetchAll(PDO::FETCH_COLUMN) ?: [];

            foreach ($codes as $code) {
                $stmtNotif = $db->prepare("DELETE FROM notifications WHERE message LIKE ?");
                $stmtNotif->execute(['%' . $code . '%']);
            }

            $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")
                ->execute($this->createdRequestIds);
            $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")
                ->execute($this->createdRequestIds);
        });
        $this->createdRequestIds = [];
    }

    /**
     * @return string[]
     */
    private function getPermintaanDosenColumns(): array {
        $stmt = $this->db->query("
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = 'public'
              AND table_name = 'permintaan_dosen'
        ");
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    public function testDeadColumnsAbsentFromPermintaanDosenSchemaCatalog(): void {
        $columns = $this->getPermintaanDosenColumns();

        $this->assertTrue(!empty($columns), 'Tabel public.permintaan_dosen harus terdeteksi di information_schema.columns.');
        $this->assertFalse(
            in_array('activity_date', $columns, true),
            'Kolom entitas mati activity_date tidak boleh lagi ada di public.permintaan_dosen.'
        );
        $this->assertFalse(
            in_array('signer_role', $columns, true),
            'Kolom entitas mati signer_role tidak boleh lagi ada di public.permintaan_dosen.'
        );
    }

    public function testMigrationScriptExistsAndIsIdempotent(): void {
        $migrationPath = BASE_PATH . '/database/migration_permintaan_dosen_drop_dead_columns.sql';
        $this->assertTrue(
            is_file($migrationPath),
            'Skrip migrasi database/migration_permintaan_dosen_drop_dead_columns.sql harus tersedia.'
        );

        $sql = file_get_contents($migrationPath);
        $this->assertTrue($sql !== false && trim($sql) !== '', 'Skrip migrasi tidak boleh kosong.');
        $this->assertTrue(
            stripos($sql, 'DROP COLUMN IF EXISTS') !== false,
            'Skrip migrasi harus menggunakan DROP COLUMN IF EXISTS agar idempoten.'
        );

        // Jalankan dua kali berturut-turut untuk memverifikasi idempotensi
        $this->db->exec($sql);
        $this->db->exec($sql);

        $columns = $this->getPermintaanDosenColumns();
        $this->assertFalse(in_array('activity_date', $columns, true), 'activity_date harus tetap tidak ada setelah migrasi idempoten.');
        $this->assertFalse(in_array('signer_role', $columns, true), 'signer_role harus tetap tidak ada setelah migrasi idempoten.');
    }

    public function testCreateTicketViaDosenControllerSucceedsWithoutDeadColumns(): void {
        $requesterId = 7; // Dr. Rina Kartika (Dosen JTIK, unit 1)
        $uniqueTitle = 'Kontrak Skema Tiket Tanpa Kolom Mati ' . bin2hex(random_bytes(4));

        $payload = [
            'user_id' => $requesterId,
            'title' => $uniqueTitle,
        ];

        $script = <<<'PHP'
$payload = __PAYLOAD__;
$_SESSION['user_id'] = (int) $payload['user_id'];
$_SESSION['role'] = 'dosen';
$_SESSION['user_role'] = 'dosen';
$_SESSION['csrf_token'] = 'test_csrf_contraction_token';

$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
$_POST = [
    'csrf_token' => 'test_csrf_contraction_token',
    'document_type_id' => 'lainnya',
    'nama_surat_kustom' => $payload['title'],
    'target_recipient' => 'Kepala Pusat Penelitian',
    'purpose' => 'Pengujian pembuatan tiket setelah kontraksi kolom mati.',
    'needed_by' => date('Y-m-d', strtotime('+5 days')),
    'directed_to' => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
    'target_academic_unit_id' => '1',
    'requester_note' => 'Catatan pengujian kontraksi.',
];
$_FILES = [];

(new \App\Controllers\Dosen\MintaSuratController())->store(new \Core\Request(), new \Core\Response());
PHP;

        $code = str_replace('__PAYLOAD__', var_export($payload, true), $script);

        $run = IsolatedPhpRunner::run($code);
        $this->assertTrue(
            $run['code'] === 0,
            'Eksekusi MintaSuratController::store() harus exit 0. stderr=' . $run['stderr'] . ' stdout=' . $run['stdout']
        );

        $decoded = json_decode(trim($run['stdout']), true);
        $this->assertTrue(
            is_array($decoded) && ($decoded['success'] ?? false) === true && !empty($decoded['request_id']),
            'store() harus mengembalikan JSON success=true dengan request_id. stdout=' . $run['stdout']
        );

        $createdId = (int) $decoded['request_id'];
        $this->createdRequestIds[] = $createdId;

        $model = new PermintaanDosen();
        $detail = $model->getDetail($createdId);
        $this->assertTrue(is_array($detail), 'getDetail() harus mengembalikan data tiket yang baru dibuat.');
        $this->assertFalse(array_key_exists('activity_date', $detail), 'getDetail() tidak boleh mengandung key activity_date.');
        $this->assertFalse(array_key_exists('signer_role', $detail), 'getDetail() tidak boleh mengandung key signer_role.');
    }
}
