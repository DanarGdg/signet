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

class PermintaanDosenDetailCleanupAndActualSignerTest {
    private PDO $db;
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var int[] */
    private array $createdUserIds = [];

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
            'testModelAndControllerDecoupledFromDeadColumnsOnCreateReadAndList',
            'testDosenDetailHidesDeadFieldsAndConditionallyRendersDitujukanKepada',
            'testStaffDetailHidesDeadFieldsAndConditionallyRendersDitujukanKepada',
            'testDosenListAndDetailDisplayActualSignerFromLinkedDocumentAndFallbackToPejabat',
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

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' | expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true)
            );
        }
    }

    private function cleanup(): void {
        TestDbCleanup::runInMaintenance($this->db, function (PDO $db): void {
            if (!empty($this->createdRequestIds)) {
                $marks = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
                $stmtCodes = $db->prepare("SELECT request_code FROM permintaan_dosen WHERE id IN ({$marks})");
                $stmtCodes->execute($this->createdRequestIds);
                foreach ($stmtCodes->fetchAll(PDO::FETCH_COLUMN) as $code) {
                    if (is_string($code) && $code !== '') {
                        $db->prepare("DELETE FROM notifications WHERE message LIKE ?")->execute(["%{$code}%"]);
                        $db->prepare("DELETE FROM audit_logs WHERE description LIKE ?")->execute(["%{$code}%"]);
                    }
                }
                $db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$marks})")->execute($this->createdRequestIds);
                $db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$marks})")->execute($this->createdRequestIds);
                $this->createdRequestIds = [];
            }

            if (!empty($this->createdDocIds)) {
                TestDbCleanup::deleteDocuments($db, $this->createdDocIds);
                $this->createdDocIds = [];
            }

            if (!empty($this->createdUserIds)) {
                $userMarks = implode(',', array_fill(0, count($this->createdUserIds), '?'));
                $db->prepare("DELETE FROM notifications WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM audit_logs WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM lecturers WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM users WHERE id IN ({$userMarks})")->execute($this->createdUserIds);
                $this->createdUserIds = [];
            }
        });
    }

    private function invokeDosenStore(int $dosenUserId, array $postData): array {
        $postExport = var_export($postData, true);
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['REQUEST_URI'] = '/dosen/minta-surat';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = {$postExport};
\$_FILES = [];
\\App\\Helpers\\Session::set('user_id', {$dosenUserId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenUserId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->store(new \\Core\\Request(), new \\Core\\Response());
\$out = ob_get_clean();
echo 'STATUS:' . http_response_code() . "\\n";
echo 'BODY:' . \$out;
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t01_store_');
        $this->assertSame(0, $res['code'], 'Isolated store gagal: ' . $res['stderr']);

        $status = 200;
        $rawBody = '';
        if (preg_match('/^STATUS:(\d+)\RBODY:(.*)$/s', $res['stdout'], $m)) {
            $status = (int) $m[1];
            $rawBody = $m[2];
        } else {
            $rawBody = $res['stdout'];
        }
        $decoded = json_decode($rawBody, true);
        return [
            'status' => $status,
            'body'   => is_array($decoded) ? $decoded : null,
            'raw'    => $rawBody,
        ];
    }

    public function testModelAndControllerDecoupledFromDeadColumnsOnCreateReadAndList(): void {
        $storeRes = $this->invokeDosenStore(7, [
            'document_type_id'        => '1',
            'target_recipient'        => 'Dekan Fakultas Teknik',
            'purpose'                 => 'Uji pengajuan tiket bebas kolom mati',
            'needed_by'               => date('Y-m-d', strtotime('+4 days')),
            'directed_to'             => 'Admin Jurusan Jurusan Teknik Informatika dan Komputer',
            'target_academic_unit_id' => '1',
            'requester_note'          => 'Catatan uji decouple',
        ]);

        $this->assertSame(200, $storeRes['status'], 'Pengajuan tiket baru harus berhasil (HTTP 200). Raw: ' . $storeRes['raw']);
        $this->assertSame(true, $storeRes['body']['success'] ?? null, 'Response JSON harus success=true.');
        $requestId = (int) ($storeRes['body']['request_id'] ?? 0);
        $this->assertTrue($requestId > 0, 'request_id harus terisi.');
        $this->createdRequestIds[] = $requestId;

        $model = new PermintaanDosen();

        $detail = $model->getDetail($requestId);
        $this->assertTrue(is_array($detail), 'getDetail() harus mengembalikan data tiket.');
        $this->assertFalse(array_key_exists('activity_date', $detail), 'getDetail() tidak boleh lagi memuat key activity_date.');
        $this->assertFalse(array_key_exists('signer_role', $detail), 'getDetail() tidak boleh lagi memuat key signer_role.');

        $requesterList = $model->getListByRequester(7, 'aktif');
        $foundInRequesterList = null;
        foreach ($requesterList as $row) {
            if ((int) ($row['id'] ?? 0) === $requestId) {
                $foundInRequesterList = $row;
                break;
            }
        }
        $this->assertTrue(is_array($foundInRequesterList), 'getListByRequester() harus memuat tiket yang baru dibuat.');
        $this->assertFalse(array_key_exists('activity_date', $foundInRequesterList), 'getListByRequester() tidak boleh lagi memuat key activity_date.');
        $this->assertFalse(array_key_exists('signer_role', $foundInRequesterList), 'getListByRequester() tidak boleh lagi memuat key signer_role.');

        $staffList = $model->getList('semua_aktif', (string) ($detail['request_code'] ?? ''));
        $foundInStaffList = null;
        foreach ($staffList as $row) {
            if ((int) ($row['id'] ?? 0) === $requestId) {
                $foundInStaffList = $row;
                break;
            }
        }
        $this->assertTrue(is_array($foundInStaffList), 'getList() harus memuat tiket yang baru dibuat.');
        $this->assertFalse(array_key_exists('activity_date', $foundInStaffList), 'getList() tidak boleh lagi memuat key activity_date.');
        $this->assertFalse(array_key_exists('signer_role', $foundInStaffList), 'getList() tidak boleh lagi memuat key signer_role.');
    }

    private function insertTempTicket(array $overrides = []): int {
        $code = $overrides['request_code'] ?? ('PMT-T01-' . strtoupper(bin2hex(random_bytes(3))));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, assigned_staff_id, target_recipient, purpose,
                needed_by, directed_to, target_academic_unit_id, requester_note,
                status, is_sent_without_official, related_document_id,
                sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note,
                cancel_reason, created_at, updated_at
            ) VALUES (
                :code, :title, :doc_type_id, :doc_type_category,
                :requester_id, :assigned_staff_id, :target_recipient, :purpose,
                :needed_by, :directed_to, :target_academic_unit_id, :requester_note,
                :status, :is_sent_without_official, :related_document_id,
                :sent_file_path, :sent_file_name, :sent_file_size, :sent_at, :sent_note,
                :cancel_reason, :created_at, :updated_at
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'                     => $code,
            'title'                    => $overrides['title'] ?? 'Surat Pengantar Uji T01',
            'doc_type_id'              => $overrides['document_type_id'] ?? 1,
            'doc_type_category'        => $overrides['document_type_category'] ?? 'pejabat',
            'requester_id'             => $overrides['requester_id'] ?? 7,
            'assigned_staff_id'        => $overrides['assigned_staff_id'] ?? null,
            'target_recipient'         => array_key_exists('target_recipient', $overrides) ? $overrides['target_recipient'] : 'Mitra Uji T01',
            'purpose'                  => $overrides['purpose'] ?? 'Keperluan uji rincian tiket',
            'needed_by'                => $overrides['needed_by'] ?? date('Y-m-d', strtotime('+5 days')),
            'directed_to'              => $overrides['directed_to'] ?? 'Staff TU Program Studi Teknik Informatika',
            'target_academic_unit_id'  => $overrides['target_academic_unit_id'] ?? 2,
            'requester_note'           => $overrides['requester_note'] ?? null,
            'status'                   => $overrides['status'] ?? 'baru',
            'is_sent_without_official' => $overrides['is_sent_without_official'] ?? 0,
            'related_document_id'      => $overrides['related_document_id'] ?? null,
            'sent_file_path'           => $overrides['sent_file_path'] ?? null,
            'sent_file_name'           => $overrides['sent_file_name'] ?? null,
            'sent_file_size'           => $overrides['sent_file_size'] ?? null,
            'sent_at'                  => $overrides['sent_at'] ?? null,
            'sent_note'                => $overrides['sent_note'] ?? null,
            'cancel_reason'            => $overrides['cancel_reason'] ?? null,
            'created_at'               => $overrides['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at'               => $overrides['updated_at'] ?? date('Y-m-d H:i:s'),
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return $id;
    }

    private function renderDosenDetail(int $dosenUserId, int $ticketId): string {
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/dosen/minta-surat/{$ticketId}';
\\App\\Helpers\\Session::set('user_id', {$dosenUserId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenUserId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t01_dosen_detail_');
        $this->assertSame(0, $res['code'], 'Isolated GET dosen detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testDosenDetailHidesDeadFieldsAndConditionallyRendersDitujukanKepada(): void {
        $withRecipientId = $this->insertTempTicket([
            'requester_id'     => 7,
            'target_recipient' => 'Dekan Fakultas Teknik',
        ]);
        $withoutRecipientId = $this->insertTempTicket([
            'requester_id'     => 7,
            'target_recipient' => null,
        ]);

        // Pastikan baris lama yang masih menyimpan nilai pada kolom mati tetap bersih saat dirender
        $this->db->prepare("UPDATE permintaan_dosen SET activity_date = '2026-08-17', signer_role = 'Kajur' WHERE id = :id")
            ->execute(['id' => $withRecipientId]);

        $htmlWith = $this->renderDosenDetail(7, $withRecipientId);
        $this->assertFalse(str_contains($htmlWith, 'Tanggal kegiatan'), 'Detail Dosen tidak boleh merender baris Tanggal kegiatan.');
        $this->assertFalse(str_contains($htmlWith, 'Usulan Penandatangan'), 'Detail Dosen tidak boleh merender baris Usulan Penandatangan.');
        $this->assertFalse(str_contains($htmlWith, 'Biar Staff TU yang menentukan'), 'Detail Dosen tidak boleh merender fallback Biar Staff TU yang menentukan.');
        $this->assertFalse(str_contains($htmlWith, 'Tujuan surat'), 'Detail Dosen tidak boleh lagi menggunakan label Tujuan surat.');
        $this->assertTrue(str_contains($htmlWith, 'Ditujukan Kepada'), 'Detail Dosen harus menampilkan label Ditujukan Kepada saat penerima terisi.');
        $this->assertTrue(str_contains($htmlWith, 'Dekan Fakultas Teknik'), 'Detail Dosen harus menampilkan nilai penerima surat saat terisi.');
        $this->assertTrue(
            (bool) preg_match('/class="minta-surat-kv-row minta-surat-kv-row--last"[^>]*>.*?Ditujukan ke/s', $htmlWith),
            'Baris Ditujukan ke pada detail Dosen harus memiliki class minta-surat-kv-row--last.'
        );

        $htmlWithout = $this->renderDosenDetail(7, $withoutRecipientId);
        $this->assertFalse(str_contains($htmlWithout, 'Tanggal kegiatan'), 'Detail Dosen tanpa penerima tidak boleh merender Tanggal kegiatan.');
        $this->assertFalse(str_contains($htmlWithout, 'Usulan Penandatangan'), 'Detail Dosen tanpa penerima tidak boleh merender Usulan Penandatangan.');
        $this->assertFalse(str_contains($htmlWithout, 'Biar Staff TU yang menentukan'), 'Detail Dosen tanpa penerima tidak boleh merender fallback penandatangan.');
        $this->assertFalse(str_contains($htmlWithout, 'Tujuan surat'), 'Detail Dosen tanpa penerima tidak boleh merender Tujuan surat.');
        $this->assertFalse(str_contains($htmlWithout, 'Ditujukan Kepada'), 'Detail Dosen harus menyembunyikan baris Ditujukan Kepada saat target_recipient kosong/NULL.');
    }

    private function renderStaffDetail(int $staffUserId, int $ticketId): string {
        $php = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff TU Test'];
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen/{$ticketId}';
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->detail(new \\Core\\Request(), new \\Core\\Response(), '{$ticketId}');
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t01_staff_detail_');
        $this->assertSame(0, $res['code'], 'Isolated GET staff detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testStaffDetailHidesDeadFieldsAndConditionallyRendersDitujukanKepada(): void {
        $withRecipientId = $this->insertTempTicket([
            'requester_id'            => 7,
            'target_academic_unit_id' => 2,
            'target_recipient'        => 'Kepala Lab Jaringan',
        ]);
        $withoutRecipientId = $this->insertTempTicket([
            'requester_id'            => 7,
            'target_academic_unit_id' => 2,
            'target_recipient'        => '   ',
        ]);

        // Baris lama yang masih menyimpan kolom mati tetap tidak merender field mati
        $this->db->prepare("UPDATE permintaan_dosen SET activity_date = '2026-08-17', signer_role = 'Kajur' WHERE id = :id")
            ->execute(['id' => $withRecipientId]);

        $htmlWith = $this->renderStaffDetail(2, $withRecipientId);
        $this->assertFalse(str_contains($htmlWith, 'Tanggal kegiatan'), 'Detail Staff TU tidak boleh merender baris Tanggal kegiatan.');
        $this->assertFalse(str_contains($htmlWith, '>Penandatangan<'), 'Detail Staff TU tidak boleh merender baris Penandatangan.');
        $this->assertFalse(str_contains($htmlWith, 'Tujuan surat'), 'Detail Staff TU tidak boleh lagi menggunakan label Tujuan surat.');
        $this->assertTrue(str_contains($htmlWith, 'Ditujukan Kepada'), 'Detail Staff TU harus menampilkan label Ditujukan Kepada saat penerima terisi.');
        $this->assertTrue(str_contains($htmlWith, 'Kepala Lab Jaringan'), 'Detail Staff TU harus menampilkan nilai penerima surat saat terisi.');

        $htmlWithout = $this->renderStaffDetail(2, $withoutRecipientId);
        $this->assertFalse(str_contains($htmlWithout, 'Tanggal kegiatan'), 'Detail Staff TU tanpa penerima tidak boleh merender Tanggal kegiatan.');
        $this->assertFalse(str_contains($htmlWithout, '>Penandatangan<'), 'Detail Staff TU tanpa penerima tidak boleh merender baris Penandatangan.');
        $this->assertFalse(str_contains($htmlWithout, 'Tujuan surat'), 'Detail Staff TU tanpa penerima tidak boleh merender Tujuan surat.');
        $this->assertFalse(str_contains($htmlWithout, 'Ditujukan Kepada'), 'Detail Staff TU harus menyembunyikan baris Ditujukan Kepada saat target_recipient kosong/spasi.');
    }

    private function createTempLecturer(string $name): int {
        $tag = bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active)
            VALUES (:email, :password, 'dosen', 1)
            RETURNING id
        ");
        $stmt->execute([
            'email'    => "t01_signer_{$tag}@example.test",
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
        ]);
        $userId = (int) $stmt->fetchColumn();
        $this->createdUserIds[] = $userId;

        $nip = '1999' . str_pad((string) ($userId % 100000000), 8, '0', STR_PAD_LEFT) . substr($tag, 0, 6);
        $this->db->prepare("
            INSERT INTO lecturers (user_id, nip, name, academic_unit_id)
            VALUES (:uid, :nip, :name, 1)
        ")->execute([
            'uid'  => $userId,
            'nip'  => $nip,
            'name' => $name,
        ]);

        return $userId;
    }

    private function insertTempDocument(string $status = 'signed'): int {
        $code = 'PGJ-T01-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dokumen Resmi Uji T01', 1, 2,
                'dosen', 7, 1,
                'pejabat', :status, 1
            )
            RETURNING id
        ");
        $stmt->execute(['code' => $code, 'status' => $status]);
        $docId = (int) $stmt->fetchColumn();
        $this->createdDocIds[] = $docId;
        return $docId;
    }

    private function renderDosenIndex(int $dosenUserId, string $tab = 'selesai', string $search = ''): string {
        $tabEsc = addslashes($tab);
        $searchEsc = addslashes($search);
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/dosen/minta-surat';
\$_GET['tab'] = '{$tabEsc}';
\$_GET['search'] = '{$searchEsc}';
\\App\\Helpers\\Session::set('user_id', {$dosenUserId});
\\App\\Helpers\\Session::set('role', 'dosen');
\\App\\Helpers\\Session::set('user', ['id' => {$dosenUserId}, 'role' => 'dosen', 'name' => 'Dosen Uji']);
ob_start();
(new \\App\\Controllers\\Dosen\\MintaSuratController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t01_dosen_index_');
        $this->assertSame(0, $res['code'], 'Isolated GET dosen index gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testDosenListAndDetailDisplayActualSignerFromLinkedDocumentAndFallbackToPejabat(): void {
        // Skenario A: Penandatangan aktual dari signatures (digital) terbaru
        $signerFirstId = $this->createTempLecturer('Dr. Penandatangan Pertama');
        $signerFinalId = $this->createTempLecturer('Dr. Penandatangan Akhir');
        $docA = $this->insertTempDocument('signed');

        $stepStmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label,
                action_type, status, action_at
            ) VALUES (
                :doc_id, :step_order, :approver_id, 'penandatangan', :role_label,
                'sign', 'approved', :action_at
            )
            RETURNING id
        ");
        $stepStmt->execute([
            'doc_id'      => $docA,
            'step_order'  => 1,
            'approver_id' => $signerFirstId,
            'role_label'  => 'Kaprodi',
            'action_at'   => '2026-04-14 09:00:00',
        ]);
        $stepA1 = (int) $stepStmt->fetchColumn();
        $stepStmt->execute([
            'doc_id'      => $docA,
            'step_order'  => 2,
            'approver_id' => $signerFinalId,
            'role_label'  => 'Ketua Jurusan',
            'action_at'   => '2026-04-15 10:30:00',
        ]);
        $stepA2 = (int) $stepStmt->fetchColumn();

        $sigStmt = $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at)
            VALUES (:doc_id, :uid, :step_id, 'digital', :hash, :signed_at)
        ");
        $sigStmt->execute([
            'doc_id'    => $docA,
            'uid'       => $signerFirstId,
            'step_id'   => $stepA1,
            'hash'      => hash('sha256', 'sig-a1-' . $docA),
            'signed_at' => '2026-04-14 09:00:00',
        ]);
        $sigStmt->execute([
            'doc_id'    => $docA,
            'uid'       => $signerFinalId,
            'step_id'   => $stepA2,
            'hash'      => hash('sha256', 'sig-a2-' . $docA),
            'signed_at' => '2026-04-15 10:30:00',
        ]);

        $codeA = 'PMT-T01-SIGA-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketA = $this->insertTempTicket([
            'request_code'             => $codeA,
            'requester_id'             => 7,
            'status'                   => 'selesai',
            'is_sent_without_official' => 0,
            'related_document_id'      => $docA,
            'sent_at'                  => '2026-04-18 12:00:00',
        ]);
        $this->db->prepare("UPDATE permintaan_dosen SET signer_role = 'Kaprodi Lama' WHERE id = :id")
            ->execute(['id' => $ticketA]);

        $detailA = $this->renderDosenDetail(7, $ticketA);
        $this->assertTrue(
            str_contains($detailA, 'Dr. Penandatangan Akhir · 15 Apr 2026'),
            'Detail Dosen untuk tiket selesai jalur resmi harus menampilkan Penandatangan aktual terakhir beserta tanggal tanda tangan.'
        );
        $this->assertFalse(str_contains($detailA, 'Kaprodi Lama'), 'Detail Dosen tidak boleh menggunakan nilai kolom mati signer_role.');

        $indexA = $this->renderDosenIndex(7, 'selesai', $codeA);
        $this->assertTrue(
            str_contains($indexA, 'Dr. Penandatangan Akhir · 15 Apr 2026'),
            'Daftar Dosen untuk tiket selesai jalur resmi harus menampilkan Penandatangan aktual terakhir beserta tanggal tanda tangan.'
        );
        $this->assertFalse(str_contains($indexA, 'Kaprodi Lama'), 'Daftar Dosen tidak boleh menggunakan nilai kolom mati signer_role.');

        // Skenario B: Cadangan dari document_approval_steps (sign + approved) bila belum ada baris signatures
        $stepApproverId = $this->createTempLecturer('Dr. Approver Step');
        $docB = $this->insertTempDocument('signed');
        $stepStmt->execute([
            'doc_id'      => $docB,
            'step_order'  => 1,
            'approver_id' => $stepApproverId,
            'role_label'  => 'Ketua Jurusan',
            'action_at'   => '2026-04-16 11:00:00',
        ]);

        $codeB = 'PMT-T01-SIGB-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketB = $this->insertTempTicket([
            'request_code'             => $codeB,
            'requester_id'             => 7,
            'status'                   => 'selesai',
            'is_sent_without_official' => 0,
            'related_document_id'      => $docB,
            'sent_at'                  => '2026-04-19 12:00:00',
        ]);

        $detailB = $this->renderDosenDetail(7, $ticketB);
        $this->assertTrue(
            str_contains($detailB, 'Dr. Approver Step · 16 Apr 2026'),
            'Detail Dosen harus memakai cadangan tahapan sign approved bila tabel signatures kosong.'
        );

        $indexB = $this->renderDosenIndex(7, 'selesai', $codeB);
        $this->assertTrue(
            str_contains($indexB, 'Dr. Approver Step · 16 Apr 2026'),
            'Daftar Dosen harus memakai cadangan tahapan sign approved bila tabel signatures kosong.'
        );

        // Skenario C: Fallback aman ke 'Pejabat' bila tidak ada penandatangan tertaut
        $codeC = 'PMT-T01-SIGC-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketC = $this->insertTempTicket([
            'request_code'             => $codeC,
            'requester_id'             => 7,
            'status'                   => 'selesai',
            'is_sent_without_official' => 0,
            'related_document_id'      => null,
            'sent_at'                  => '2026-04-17 09:00:00',
        ]);
        $this->db->prepare("UPDATE permintaan_dosen SET signer_role = 'Kajur Lama' WHERE id = :id")
            ->execute(['id' => $ticketC]);

        $detailC = $this->renderDosenDetail(7, $ticketC);
        $this->assertTrue(
            str_contains($detailC, 'Pejabat · 17 Apr 2026'),
            'Detail Dosen harus jatuh aman ke Pejabat saat tidak ada penandatangan tertaut.'
        );
        $this->assertFalse(str_contains($detailC, 'Kajur Lama'), 'Detail Dosen fallback tidak boleh memakai signer_role lama.');

        $indexC = $this->renderDosenIndex(7, 'selesai', $codeC);
        $this->assertTrue(
            str_contains($indexC, 'Pejabat · 17 Apr 2026'),
            'Daftar Dosen harus jatuh aman ke Pejabat saat tidak ada penandatangan tertaut.'
        );
        $this->assertFalse(str_contains($indexC, 'Kajur Lama'), 'Daftar Dosen fallback tidak boleh memakai signer_role lama.');

        // Skenario D: Jalur kirim langsung (is_sent_without_official = 1) tetap mempertahankan tampilan kirim langsung
        $codeD = 'PMT-T01-DIRD-' . strtoupper(bin2hex(random_bytes(2)));
        $ticketD = $this->insertTempTicket([
            'request_code'             => $codeD,
            'requester_id'             => 7,
            'status'                   => 'selesai',
            'is_sent_without_official' => 1,
            'related_document_id'      => null,
            'sent_at'                  => '2026-04-17 10:00:00',
        ]);

        $detailD = $this->renderDosenDetail(7, $ticketD);
        $this->assertTrue(str_contains($detailD, 'Berkas dikirim langsung oleh Staff TU'), 'Detail jalur kirim langsung harus tetap menampilkan keterangan kirim langsung.');
        $this->assertFalse(str_contains($detailD, 'Ditandatangani '), 'Detail jalur kirim langsung tidak boleh menampilkan label Ditandatangani.');

        $indexD = $this->renderDosenIndex(7, 'selesai', $codeD);
        $this->assertTrue(str_contains($indexD, 'Dikirim langsung'), 'Daftar jalur kirim langsung harus tetap menampilkan badge Dikirim langsung.');
        $this->assertFalse(str_contains($indexD, 'Ditandatangani:'), 'Daftar jalur kirim langsung tidak boleh menampilkan label Ditandatangani.');
    }
}
