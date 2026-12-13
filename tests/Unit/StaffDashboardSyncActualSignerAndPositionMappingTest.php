<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

class StaffDashboardSyncActualSignerAndPositionMappingTest {
    private PDO $db;
    private Document $documentModel;
    private PermintaanDosen $requestModel;
    private StaffSubmission $staffSubmissionModel;

    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var int[] */
    private array $createdUserIds = [];
    /** @var int[] */
    private array $createdPositionIds = [];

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
        $this->documentModel = new Document();
        $this->requestModel = new PermintaanDosen();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    /**
     * @return array<string, array{passed: bool, error: ?string}>
     */
    public function runAll(): array {
        $results = [];
        $methods = [
            'testBerandaCountMatchesDefaultScopeMineAndPreservesSemuaDiJurusan',
            'testOfficialDocumentSignedPopulatesSentAtAndDisplaysActualSignerInDosenViews',
            'testStaffSubmissionDetailMapsActiveDefinitifAndPltStructuralPositions',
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

            if (!empty($this->createdPositionIds)) {
                $posMarks = implode(',', array_fill(0, count($this->createdPositionIds), '?'));
                $db->prepare("DELETE FROM positions WHERE id IN ({$posMarks})")->execute($this->createdPositionIds);
                $this->createdPositionIds = [];
            }

            if (!empty($this->createdUserIds)) {
                $userMarks = implode(',', array_fill(0, count($this->createdUserIds), '?'));
                $db->prepare("DELETE FROM user_signature_credentials WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM notifications WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM audit_logs WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM staff WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM lecturers WHERE user_id IN ({$userMarks})")->execute($this->createdUserIds);
                $db->prepare("DELETE FROM users WHERE id IN ({$userMarks})")->execute($this->createdUserIds);
                $this->createdUserIds = [];
            }
        });
    }

    /**
     * @return array{user_id: int, lecturer_id: int}
     */
    private function createTempLecturer(string $name, int $academicUnitId): array {
        $tag = bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active)
            VALUES (:email, :password, 'dosen', 1)
            RETURNING id
        ");
        $stmt->execute([
            'email'    => "t05_dosen_{$tag}@example.test",
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
        ]);
        $userId = (int) $stmt->fetchColumn();
        $this->createdUserIds[] = $userId;

        $nip = '1995' . str_pad((string) ($userId % 100000000), 8, '0', STR_PAD_LEFT) . substr($tag, 0, 6);
        $stmtLec = $this->db->prepare("
            INSERT INTO lecturers (user_id, nip, name, academic_unit_id)
            VALUES (:uid, :nip, :name, :unit_id)
            RETURNING id
        ");
        $stmtLec->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => $name,
            'unit_id' => $academicUnitId,
        ]);
        $lecturerId = (int) $stmtLec->fetchColumn();

        return ['user_id' => $userId, 'lecturer_id' => $lecturerId];
    }

    private function createTempStaff(string $name, int $academicUnitId): int {
        $tag = bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO users (email, password, role, is_active)
            VALUES (:email, :password, 'staff_tu', 1)
            RETURNING id
        ");
        $stmt->execute([
            'email'    => "t05_staff_{$tag}@example.test",
            'password' => password_hash('Secret123!', PASSWORD_BCRYPT),
        ]);
        $userId = (int) $stmt->fetchColumn();
        $this->createdUserIds[] = $userId;

        $nip = '1988' . str_pad((string) ($userId % 100000000), 8, '0', STR_PAD_LEFT) . substr($tag, 0, 6);
        $this->db->prepare("
            INSERT INTO staff (user_id, nip, name, academic_unit_id)
            VALUES (:uid, :nip, :name, :unit_id)
        ")->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => $name,
            'unit_id' => $academicUnitId,
        ]);

        return $userId;
    }

    private function insertTempTicket(int $requesterId, ?int $targetUnitId, string $tag, string $status = 'baru'): array {
        $code = 'PMT-T05-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, title, document_type_id, document_type_category,
                requester_id, target_recipient, purpose, needed_by,
                directed_to, target_academic_unit_id, status, created_at, updated_at
            ) VALUES (
                :code, :title, 1, 'pejabat',
                :requester_id, 'Penerima Uji', 'Keperluan Uji T05', :needed_by,
                'Admin Unit', :target_unit_id, :status, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'           => $code,
            'title'          => "Tiket Uji {$tag}",
            'requester_id'   => $requesterId,
            'needed_by'      => date('Y-m-d', strtotime('+5 days')),
            'target_unit_id' => $targetUnitId,
            'status'         => $status,
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->createdRequestIds[] = $id;
        return ['id' => $id, 'request_code' => $code];
    }

    private function renderStaffPermintaanIndex(int $staffUserId, string $scope, string $search = ''): string {
        $scopeEsc = addslashes($scope);
        $searchEsc = addslashes($search);
        $php = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$_SERVER['REQUEST_URI'] = '/staff/permintaan-dosen';
\$_GET['tab'] = 'baru';
\$_GET['scope'] = '{$scopeEsc}';
\$_GET['search'] = '{$searchEsc}';
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => {$staffUserId}, 'role' => 'staff_tu', 'name' => 'Staff Uji']);
ob_start();
(new \\App\\Controllers\\Staff\\PermintaanDosenController())->index(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP;
        $res = IsolatedPhpRunner::run($php, '.tmp_t05_staff_pd_');
        $this->assertSame(0, $res['code'], 'Isolated GET staff permintaan-dosen gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testBerandaCountMatchesDefaultScopeMineAndPreservesSemuaDiJurusan(): void {
        // Ambil 2 prodi aktif berbeda di bawah Jurusan JTIK (unit 1)
        $prodiRows = $this->db->query("
            SELECT id FROM academic_units
            WHERE parent_id = 1 AND type = 'prodi' AND is_active = 1
            ORDER BY id ASC
            LIMIT 2
        ")->fetchAll(PDO::FETCH_COLUMN);
        $this->assertTrue(count($prodiRows) >= 2, 'Harus tersedia minimal 2 prodi aktif di bawah JTIK.');
        $prodiAId = (int) $prodiRows[0];
        $prodiBId = (int) $prodiRows[1];
        $jtikUnitIds = array_map('intval', $this->db->query("SELECT id FROM academic_units WHERE id = 1 OR parent_id = 1")->fetchAll(PDO::FETCH_COLUMN));

        $dosenJtik = $this->createTempLecturer('Dosen Homebase JTIK', 1);
        $staffProdiA = $this->createTempStaff('Staff TU Prodi A', $prodiAId);
        $staffJurusan = $this->createTempStaff('Staff TU Jurusan JTIK', 1);

        $beforeProdiA = $this->documentModel->getStaffDashboardStats($prodiAId, 'prodi', $staffProdiA, 1);
        $beforeProdiB = $this->documentModel->getStaffDashboardStats($prodiBId, 'prodi', null, 1);
        $beforeJurusan = $this->documentModel->getStaffDashboardStats(1, 'jurusan', $staffJurusan, 1);

        $marker = 'T05SYNC' . strtoupper(bin2hex(random_bytes(3)));
        $ticketProdiA = $this->insertTempTicket($dosenJtik['user_id'], $prodiAId, "{$marker}-PA");
        $ticketProdiB = $this->insertTempTicket($dosenJtik['user_id'], $prodiBId, "{$marker}-PB");
        $ticketJurusan = $this->insertTempTicket($dosenJtik['user_id'], 1, "{$marker}-JUR");
        // Tiket legacy dengan target_academic_unit_id = NULL -> fallback ke homebase dosen (Jurusan JTIK = 1)
        $ticketLegacyNull = $this->insertTempTicket($dosenJtik['user_id'], null, "{$marker}-NULL");

        $afterProdiA = $this->documentModel->getStaffDashboardStats($prodiAId, 'prodi', $staffProdiA, 1);
        $afterProdiB = $this->documentModel->getStaffDashboardStats($prodiBId, 'prodi', null, 1);
        $afterJurusan = $this->documentModel->getStaffDashboardStats(1, 'jurusan', $staffJurusan, 1);

        // Beranda Staff TU Prodi A hanya menghitung tiket ke Prodi A => +1
        $this->assertSame(
            $beforeProdiA['count_new_lecturer_requests'] + 1,
            $afterProdiA['count_new_lecturer_requests'],
            'Beranda Staff TU Prodi A harus menghitung tiket untuk unitnya sendiri saja (+1).'
        );
        // Beranda Staff TU Prodi B hanya menghitung tiket ke Prodi B => +1
        $this->assertSame(
            $beforeProdiB['count_new_lecturer_requests'] + 1,
            $afterProdiB['count_new_lecturer_requests'],
            'Beranda Staff TU Prodi B harus menghitung tiket untuk unitnya sendiri saja (+1).'
        );
        // Beranda Staff TU Jurusan menghitung tiket ke Jurusan (unit 1) + fallback NULL (homebase JTIK = 1) => +2
        $this->assertSame(
            $beforeJurusan['count_new_lecturer_requests'] + 2,
            $afterJurusan['count_new_lecturer_requests'],
            'Beranda Staff TU Jurusan harus menghitung tiket untuk unit Jurusan sendiri + fallback NULL (+2).'
        );

        // Cocok 1:1 dengan PermintaanDosen::getCounts(..., $staffUnitId)['baru'] (scope=mine)
        $countsProdiAMine = $this->requestModel->getCounts($jtikUnitIds, $prodiAId);
        $countsJurusanMine = $this->requestModel->getCounts($jtikUnitIds, 1);
        $this->assertSame(
            $countsProdiAMine['baru'],
            $afterProdiA['count_new_lecturer_requests'],
            'Angka Beranda Staff TU Prodi A harus cocok 1:1 dengan Permintaan Dosen default (scope=mine).'
        );
        $this->assertSame(
            $countsJurusanMine['baru'],
            $afterJurusan['count_new_lecturer_requests'],
            'Angka Beranda Staff TU Jurusan harus cocok 1:1 dengan Permintaan Dosen default (scope=mine).'
        );

        // Verifikasi halaman Permintaan Dosen: scope=mine hanya memuat tiket unit sendiri,
        // sedangkan scope=jurusan ("Semua di Jurusan") tetap memuat seluruh 4 tiket dalam satu jurusan induk.
        $htmlProdiAMine = $this->renderStaffPermintaanIndex($staffProdiA, 'mine', $marker);
        $this->assertTrue(str_contains($htmlProdiAMine, $ticketProdiA['request_code']), 'scope=mine Staff Prodi A harus menampilkan tiket Prodi A.');
        $this->assertFalse(str_contains($htmlProdiAMine, $ticketProdiB['request_code']), 'scope=mine Staff Prodi A tidak boleh menampilkan tiket Prodi B.');
        $this->assertFalse(str_contains($htmlProdiAMine, $ticketJurusan['request_code']), 'scope=mine Staff Prodi A tidak boleh menampilkan tiket Jurusan.');
        $this->assertFalse(str_contains($htmlProdiAMine, $ticketLegacyNull['request_code']), 'scope=mine Staff Prodi A tidak boleh menampilkan tiket fallback NULL (homebase Jurusan).');

        $htmlJurusanMine = $this->renderStaffPermintaanIndex($staffJurusan, 'mine', $marker);
        $this->assertTrue(str_contains($htmlJurusanMine, $ticketJurusan['request_code']), 'scope=mine Staff Jurusan harus menampilkan tiket Jurusan.');
        $this->assertTrue(str_contains($htmlJurusanMine, $ticketLegacyNull['request_code']), 'scope=mine Staff Jurusan harus menampilkan tiket fallback NULL (homebase Jurusan).');
        $this->assertFalse(str_contains($htmlJurusanMine, $ticketProdiA['request_code']), 'scope=mine Staff Jurusan tidak boleh menampilkan tiket Prodi A.');

        $htmlJurusan = $this->renderStaffPermintaanIndex($staffProdiA, 'jurusan', $marker);
        $this->assertTrue(str_contains($htmlJurusan, $ticketProdiA['request_code']), 'scope=jurusan harus menampilkan tiket Prodi A.');
        $this->assertTrue(str_contains($htmlJurusan, $ticketLegacyNull['request_code']), 'scope=jurusan harus menampilkan tiket fallback NULL.');
        $this->assertTrue(str_contains($htmlJurusan, $ticketProdiB['request_code']), 'scope=jurusan harus menampilkan tiket Prodi B (lintas prodi satu jurusan).');
        $this->assertTrue(str_contains($htmlJurusan, $ticketJurusan['request_code']), 'scope=jurusan harus menampilkan tiket Jurusan.');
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
        $res = IsolatedPhpRunner::run($php, '.tmp_t05_dosen_detail_');
        $this->assertSame(0, $res['code'], 'Isolated GET dosen detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    private function renderDosenIndex(int $dosenUserId, string $tab, string $search): string {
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
        $res = IsolatedPhpRunner::run($php, '.tmp_t05_dosen_index_');
        $this->assertSame(0, $res['code'], 'Isolated GET dosen index gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    public function testOfficialDocumentSignedPopulatesSentAtAndDisplaysActualSignerInDosenViews(): void {
        $requester = $this->createTempLecturer('Dosen Pemohon T05', 1);
        $signer = $this->createTempLecturer('Dr. Budi Penandatangan Aktual', 1);
        $staffUserId = $this->createTempStaff('Staff TU Pembuat T05', 2);

        // Siapkan kredensial PIN penandatangan
        $pin = '123456';
        $this->db->prepare("
            INSERT INTO user_signature_credentials (user_id, pin_hash)
            VALUES (:uid, :pin_hash)
        ")->execute([
            'uid'      => $signer['user_id'],
            'pin_hash' => password_hash($pin, PASSWORD_BCRYPT),
        ]);

        // 1. Skenario utama: DocumentWorkflow::signDocument() menyelesaikan dokumen resmi tertaut
        $docCode = 'PGJ-T05-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Surat Resmi Uji T05', 1, :created_by,
                'dosen', :applicant_uid, 1,
                'pejabat', 'waiting_signature', 1
            )
            RETURNING id
        ");
        $stmtDoc->execute([
            'code'          => $docCode,
            'created_by'    => $staffUserId,
            'applicant_uid' => $requester['user_id'],
        ]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->createdDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label,
                action_type, signature_marker, status
            ) VALUES (
                :doc_id, 1, :approver_uid, 'penandatangan', 'Ketua Jurusan',
                'sign', '{{ttd}}', 'pending'
            )
        ")->execute([
            'doc_id'       => $docId,
            'approver_uid' => $signer['user_id'],
        ]);

        $ticket = $this->insertTempTicket($requester['user_id'], 2, 'SIGNED-FLOW', 'diproses');
        $this->db->prepare("
            UPDATE permintaan_dosen
            SET related_document_id = :doc_id, assigned_staff_id = :staff_id, sent_at = NULL
            WHERE id = :id
        ")->execute([
            'doc_id'   => $docId,
            'staff_id' => $staffUserId,
            'id'       => $ticket['id'],
        ]);

        DocumentWorkflow::signStep(
            $docId,
            1,
            $signer['user_id'],
            $pin,
            hash('sha256', 't05-sig-' . $docId),
            ['ip_address' => '127.0.0.1', 'user_agent' => 'PHPUnit-T05']
        );

        $rowAfter = $this->db->query("SELECT status, sent_at FROM permintaan_dosen WHERE id = " . (int) $ticket['id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('selesai', $rowAfter['status'] ?? null, 'Tiket tertaut harus otomatis berpindah ke status selesai saat dokumen resmi signed.');
        $this->assertTrue(!empty($rowAfter['sent_at']), 'Kolom sent_at harus otomatis terisi saat dokumen resmi tertaut selesai (signed).');

        // Verifikasi tampilan daftar dan detail Minta Surat Dosen menampilkan Penandatangan aktual & tanggal aktual
        $sigSignedAt = (string) $this->db->query("SELECT signed_at FROM signatures WHERE document_id = " . (int) $docId . " ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertTrue($sigSignedAt !== '', 'Baris tanda tangan digital harus tercatat di tabel signatures.');
        $signedDateIndo = format_indo_date($sigSignedAt, false, true);
        $expectedSignerText = 'Dr. Budi Penandatangan Aktual · ' . $signedDateIndo;

        $htmlDetail = $this->renderDosenDetail($requester['user_id'], $ticket['id']);
        $this->assertTrue(
            str_contains($htmlDetail, $expectedSignerText),
            'Halaman detail Minta Surat Dosen harus menampilkan nama Penandatangan aktual beserta tanggal penandatanganan: ' . $expectedSignerText
        );
        $this->assertFalse(
            str_contains($htmlDetail, 'Pejabat · '),
            'Halaman detail Minta Surat Dosen tidak boleh menampilkan teks generik Pejabat saat penandatangan aktual tersedia.'
        );

        $htmlIndex = $this->renderDosenIndex($requester['user_id'], 'selesai', $ticket['request_code']);
        $this->assertTrue(
            str_contains($htmlIndex, $expectedSignerText),
            'Halaman daftar Minta Surat Dosen harus menampilkan nama Penandatangan aktual beserta tanggal penandatanganan: ' . $expectedSignerText
        );
        $this->assertFalse(
            str_contains($htmlIndex, 'Pejabat · '),
            'Halaman daftar Minta Surat Dosen tidak boleh menampilkan teks generik Pejabat saat penandatangan aktual tersedia.'
        );

        // 2. Skenario lazy-sync di PermintaanDosen::getDetail() bila tiket masih diproses saat dokumen sudah signed
        $ticketLazy = $this->insertTempTicket($requester['user_id'], 2, 'LAZY-SYNC', 'diproses');
        $this->db->prepare("
            UPDATE permintaan_dosen
            SET related_document_id = :doc_id, assigned_staff_id = :staff_id, sent_at = NULL
            WHERE id = :id
        ")->execute([
            'doc_id'   => $docId,
            'staff_id' => $staffUserId,
            'id'       => $ticketLazy['id'],
        ]);

        $lazyDetail = $this->requestModel->getDetail($ticketLazy['id']);
        $this->assertSame('selesai', $lazyDetail['status'] ?? null, 'Lazy-sync getDetail() harus menyinkronkan status ke selesai.');
        $lazyRow = $this->db->query("SELECT status, sent_at FROM permintaan_dosen WHERE id = " . (int) $ticketLazy['id'])->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(!empty($lazyRow['sent_at']), 'Lazy-sync getDetail() juga harus mengisi sent_at bila sebelumnya NULL.');
    }

    public function testStaffSubmissionDetailMapsActiveDefinitifAndPltStructuralPositions(): void {
        $prodiRows = $this->db->query("
            SELECT id, name FROM academic_units
            WHERE parent_id = 1 AND type = 'prodi' AND is_active = 1
            ORDER BY id ASC
            LIMIT 2
        ")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertTrue(count($prodiRows) >= 2, 'Harus tersedia minimal 2 prodi aktif di bawah JTIK.');
        $prodiAId = (int) $prodiRows[0]['id'];
        $prodiAName = (string) $prodiRows[0]['name'];
        $prodiBId = (int) $prodiRows[1]['id'];
        $prodiBName = (string) $prodiRows[1]['name'];

        $staffUserId = $this->createTempStaff('Staff Pengajuan T05', $prodiAId);
        // Kedua dosen ber-homebase Jurusan JTIK (unit 1), tetapi menjabat Kaprodi di Prodi A (definitif) dan Prodi B (plt)
        $kaprodiDef = $this->createTempLecturer('Dr. Kaprodi Definitif T05', 1);
        $kaprodiPlt = $this->createTempLecturer('Dr. Kaprodi Plt T05', 1);

        $stmtPos = $this->db->prepare("
            INSERT INTO positions (name, academic_unit_id, lecturer_id, status, start_date, end_date)
            VALUES (:name, :unit_id, :lec_id, :status, '2025-01-01', NULL)
            RETURNING id
        ");
        $stmtPos->execute([
            'name'    => 'Kaprodi',
            'unit_id' => $prodiAId,
            'lec_id'  => $kaprodiDef['lecturer_id'],
            'status'  => 'definitif',
        ]);
        $this->createdPositionIds[] = (int) $stmtPos->fetchColumn();

        $stmtPos->execute([
            'name'    => 'Kaprodi',
            'unit_id' => $prodiBId,
            'lec_id'  => $kaprodiPlt['lecturer_id'],
            'status'  => 'plt',
        ]);
        $this->createdPositionIds[] = (int) $stmtPos->fetchColumn();

        $docCode = 'PGJ-T05-POS-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step
            ) VALUES (
                :code, 'Dokumen Uji Pemetaan Jabatan T05', 1, :created_by,
                'dosen', :applicant_uid, 1,
                'pejabat', 'in_verification', 1
            )
            RETURNING id
        ");
        $stmtDoc->execute([
            'code'          => $docCode,
            'created_by'    => $staffUserId,
            'applicant_uid' => $kaprodiDef['user_id'],
        ]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->createdDocIds[] = $docId;

        $stmtStep = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label,
                action_type, status
            ) VALUES (
                :doc_id, :step_order, :approver_uid, 'verifikator', :role_label,
                'verify', 'pending'
            )
        ");
        $stmtStep->execute([
            'doc_id'       => $docId,
            'step_order'   => 1,
            'approver_uid' => $kaprodiDef['user_id'],
            'role_label'   => 'Kaprodi',
        ]);
        $stmtStep->execute([
            'doc_id'       => $docId,
            'step_order'   => 2,
            'approver_uid' => $kaprodiPlt['user_id'],
            'role_label'   => 'Plt. Kaprodi',
        ]);

        $detail = $this->staffSubmissionModel->findSubmissionDetail($docId, $staffUserId);
        $this->assertTrue(is_array($detail), 'findSubmissionDetail() harus mengembalikan detail pengajuan.');
        $steps = $detail['steps'] ?? [];
        $stepByLabel = [];
        foreach ($steps as $st) {
            $stepByLabel[(string) ($st['label'] ?? '')] = (string) ($st['sub'] ?? '');
        }
        $this->assertTrue(isset($stepByLabel['Kaprodi']), 'Detail pengajuan harus memuat langkah Kaprodi.');
        $this->assertTrue(isset($stepByLabel['Plt. Kaprodi']), 'Detail pengajuan harus memuat langkah Plt. Kaprodi.');

        $step1Sub = $stepByLabel['Kaprodi'];
        $step2Sub = $stepByLabel['Plt. Kaprodi'];

        $this->assertTrue(
            str_contains($step1Sub, 'Prodi ' . $prodiAName),
            "Langkah 1 (Kaprodi definitif) harus memetakan unit jabatan Prodi A (Prodi {$prodiAName}), didapat: {$step1Sub}"
        );
        $this->assertTrue(
            str_contains($step2Sub, 'Prodi ' . $prodiBName),
            "Langkah 2 (Kaprodi plt) harus memetakan unit jabatan Prodi B (Prodi {$prodiBName}), didapat: {$step2Sub}"
        );
    }
}
