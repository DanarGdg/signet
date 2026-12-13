<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Dosen\MintaSuratController;
use App\Models\Document;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Models\User;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

/**
 * Uji Dukungan Multi-Jurusan pada Tiket Permintaan Dosen & Isolasi Antrean Staff TU
 * Issue 04: Tiket Permintaan Dosen Multi-Jurusan dan Isolasi Antrean Staff TU via target_academic_unit_id
 */
class MultiJurusanPermintaanDosenIsolationTest {
    private PDO $db;
    private User $userModel;
    private PermintaanDosen $requestModel;
    private Document $documentModel;
    private StaffSubmission $staffSubmissionModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->userModel = new User();
        $this->requestModel = new PermintaanDosen();
        $this->documentModel = new Document();
        $this->staffSubmissionModel = new StaffSubmission();
    }

    public function runAll(): array {
        $methods = [
            'testResolveAvailableDirectedToUnitsAndValidationIncludesAllAffiliatedJurusans',
            'testPermintaanDosenCreateAndStaffQueueIsolationByTargetUnit',
            'testDocumentMetricsAndStaffSubmissionAuthorizationRespectTargetUnit',
            'testCreateViewRendersMultiJurusanGroupingAndTargetUnitInput',
        ];

        $results = [];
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

    /**
     * Seam 1: MintaSuratController::resolveAvailableDirectedToUnits & validateDirectedToAndSigner
     * Dosen dengan homebase JTIK (1) dan afiliasi tambahan JTM (101) harus memuat kedua jurusan
     * beserta prodi anaknya, dan validasi menerima target dari keduanya serta menolak unit luar (mis. JTE/JAK).
     */
    public function testResolveAvailableDirectedToUnitsAndValidationIncludesAllAffiliatedJurusans(): void {
        $fixture = $this->createMultiJurusanLecturerFixture(1, [101]);
        try {
            $dosenProfile = $this->userModel->findProfile($fixture['user_id']);
            $this->assertTrue($dosenProfile !== null, 'Profil dosen uji harus ditemukan.');

            $controller = new MintaSuratController();
            $units = $controller->resolveAvailableDirectedToUnits($dosenProfile);

            $this->assertTrue(isset($units['jurusans']) && is_array($units['jurusans']), 'resolveAvailableDirectedToUnits() harus mengembalikan key jurusans.');
            $this->assertEquals(2, count($units['jurusans']), 'Dosen multi-jurusan (JTIK + JTM) harus memiliki 2 grup jurusan.');

            $firstGroup = $units['jurusans'][0];
            $this->assertEquals(1, (int) ($firstGroup['jurusan']['id'] ?? 0), 'Grup jurusan pertama harus homebase JTIK (id 1).');
            $this->assertTrue(!empty($firstGroup['is_primary']), 'Grup jurusan pertama harus bertanda is_primary.');

            $secondGroup = $units['jurusans'][1];
            $this->assertEquals(101, (int) ($secondGroup['jurusan']['id'] ?? 0), 'Grup jurusan kedua harus afiliasi JTM (id 101).');
            $this->assertFalse(!empty($secondGroup['is_primary']), 'Grup jurusan kedua tidak boleh bertanda is_primary.');
            $this->assertTrue(!empty($secondGroup['prodis']), 'Grup jurusan kedua harus memuat daftar prodi di bawah JTM.');

            $jtmProdi = $secondGroup['prodis'][0];
            $errorsValidJtm = $controller->validateDirectedToUnit(
                $dosenProfile,
                'Admin Prodi ' . $jtmProdi['name'],
                (int) $jtmProdi['id']
            );
            $this->assertEmpty($errorsValidJtm, 'Target prodi di jurusan afiliasi tambahan (JTM) harus lolos validasi.');

            $errorsValidJtmJurusan = $controller->validateDirectedToUnit(
                $dosenProfile,
                'Admin Jurusan ' . strip_unit_prefix((string) $secondGroup['jurusan']['name']),
                101
            );
            $this->assertEmpty($errorsValidJtmJurusan, 'Target jurusan afiliasi tambahan (JTM) harus lolos validasi.');

            // Unit luar afiliasi (mis. Jurusan Akuntansi / unit lain yang bukan 1 atau 101)
            $otherJurusan = $this->db->query("SELECT id, name FROM academic_units WHERE type = 'jurusan' AND id NOT IN (1, 101) AND is_active = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($otherJurusan) {
                $errorsOutside = $controller->validateDirectedToUnit(
                    $dosenProfile,
                    'Admin Jurusan ' . strip_unit_prefix((string) $otherJurusan['name']),
                    (int) $otherJurusan['id']
                );
                $this->assertTrue(isset($errorsOutside['directed_to']), 'Target jurusan di luar daftar afiliasi dosen harus ditolak.');
            }
        } finally {
            $this->cleanupLecturerFixture($fixture);
        }
    }

    /**
     * Seam 2: PermintaanDosen::createRequest, getList, countList, getCounts, getDetail, rejectRequest
     * Tiket dengan target_academic_unit_id ke prodi di JTM hanya muncul di antrean Staff TU JTM,
     * tidak bocor ke Staff TU JTIK (homebase dosen), sedangkan tiket lama (NULL) fallback ke homebase JTIK.
     */
    public function testPermintaanDosenCreateAndStaffQueueIsolationByTargetUnit(): void {
        $fixture = $this->createMultiJurusanLecturerFixture(1, [101]);
        $createdTicketIds = [];
        try {
            $jtmProdiId = (int) $this->db->query("SELECT id FROM academic_units WHERE parent_id = 101 AND type = 'prodi' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
            $this->assertTrue($jtmProdiId > 0, 'Harus ada prodi aktif di bawah JTM (101).');

            $jtikScope = array_map('intval', $this->db->query("SELECT id FROM academic_units WHERE id = 1 OR parent_id = 1")->fetchAll(PDO::FETCH_COLUMN));
            $jtmScope = array_map('intval', $this->db->query("SELECT id FROM academic_units WHERE id = 101 OR parent_id = 101")->fetchAll(PDO::FETCH_COLUMN));

            $jtikCountsBefore = $this->requestModel->getCounts($jtikScope);
            $jtmCountsBefore = $this->requestModel->getCounts($jtmScope);

            // Ticket A: ditujukan ke prodi di bawah JTM (101)
            $ticketA = $this->requestModel->createRequest([
                'user_id'                 => $fixture['user_id'],
                'title'                   => 'Surat Tugas Uji Isolasi JTM',
                'document_type_id'        => 1,
                'target_recipient'        => 'Mitra Industri',
                'purpose'                 => 'Uji isolasi multi-jurusan',
                'needed_by'               => date('Y-m-d', strtotime('+5 days')),
                'directed_to'             => 'Admin Prodi JTM',
                'target_academic_unit_id' => $jtmProdiId,
            ]);
            $createdTicketIds[] = (int) $ticketA['id'];

            // Ticket B: data lama tanpa target_academic_unit_id (NULL) -> fallback ke homebase JTIK (1)
            $ticketB = $this->requestModel->createRequest([
                'user_id'                 => $fixture['user_id'],
                'title'                   => 'Surat Tugas Legacy Fallback JTIK',
                'document_type_id'        => 1,
                'target_recipient'        => 'Mitra Kampus',
                'purpose'                 => 'Uji fallback NULL',
                'needed_by'               => date('Y-m-d', strtotime('+5 days')),
                'directed_to'             => 'Admin Jurusan JTIK',
                'target_academic_unit_id' => null,
            ]);
            $createdTicketIds[] = (int) $ticketB['id'];

            $detailUnscopedA = $this->requestModel->getDetail((int) $ticketA['id']);
            $this->assertEquals($jtmProdiId, (int) ($detailUnscopedA['target_academic_unit_id'] ?? 0), 'createRequest harus menyimpan target_academic_unit_id.');

            // Staff TU JTM melihat Ticket A, tidak melihat Ticket B
            $this->assertTrue($this->requestModel->getDetail((int) $ticketA['id'], $jtmScope) !== null, 'Staff TU JTM harus dapat melihat detail Ticket A.');
            $this->assertTrue($this->requestModel->getDetail((int) $ticketB['id'], $jtmScope) === null, 'Staff TU JTM tidak boleh melihat Ticket B (NULL fallback ke homebase JTIK).');

            // Staff TU JTIK tidak melihat Ticket A, tetapi melihat Ticket B (fallback homebase)
            $this->assertTrue($this->requestModel->getDetail((int) $ticketA['id'], $jtikScope) === null, 'Staff TU JTIK tidak boleh melihat Ticket A yang ditujukan ke JTM.');
            $this->assertTrue($this->requestModel->getDetail((int) $ticketB['id'], $jtikScope) !== null, 'Staff TU JTIK harus melihat Ticket B (NULL fallback homebase).');

            $jtikListIds = array_map(static fn(array $r): int => (int) $r['id'], $this->requestModel->getList('baru', null, null, $jtikScope));
            $jtmListIds = array_map(static fn(array $r): int => (int) $r['id'], $this->requestModel->getList('baru', null, null, $jtmScope));

            $this->assertTrue(in_array((int) $ticketA['id'], $jtmListIds, true), 'Ticket A harus muncul di antrean Staff TU JTM.');
            $this->assertFalse(in_array((int) $ticketA['id'], $jtikListIds, true), 'Ticket A tidak boleh muncul di antrean Staff TU JTIK.');
            $this->assertTrue(in_array((int) $ticketB['id'], $jtikListIds, true), 'Ticket B harus muncul di antrean Staff TU JTIK.');
            $this->assertFalse(in_array((int) $ticketB['id'], $jtmListIds, true), 'Ticket B tidak boleh muncul di antrean Staff TU JTM.');

            $jtikCountsAfter = $this->requestModel->getCounts($jtikScope);
            $jtmCountsAfter = $this->requestModel->getCounts($jtmScope);
            $this->assertEquals((int) $jtikCountsBefore['baru'] + 1, (int) $jtikCountsAfter['baru'], 'Metrik baru JTIK hanya bertambah 1 (Ticket B).');
            $this->assertEquals((int) $jtmCountsBefore['baru'] + 1, (int) $jtmCountsAfter['baru'], 'Metrik baru JTM hanya bertambah 1 (Ticket A).');

            // Mutasi lintas jurusan harus ditolak
            $this->assertFalse($this->requestModel->rejectRequest((int) $ticketA['id'], 'Coba tolak lintas jurusan', null, $jtikScope), 'Staff TU JTIK tidak boleh menolak Ticket A milik JTM.');
            $this->assertTrue($this->requestModel->rejectRequest((int) $ticketA['id'], 'Ditolak oleh JTM', null, $jtmScope), 'Staff TU JTM harus dapat menolak Ticket A.');
        } finally {
            $this->cleanupPermintaanDosenTickets($createdTicketIds, $fixture['user_id']);
            $this->cleanupLecturerFixture($fixture);
        }
    }

    /**
     * Seam 3: Document::getStaffDashboardMetrics, Document::staffCanAccessDocument,
     * StaffSubmission::isAuthorizedLecturerRequest, StaffSubmission::findSubmissionDetail
     */
    public function testDocumentMetricsAndStaffSubmissionAuthorizationRespectTargetUnit(): void {
        $fixture = $this->createMultiJurusanLecturerFixture(1, [101]);
        $jtikStaff = $this->createStaffFixture(1);
        $jtmStaff = $this->createStaffFixture(101);
        $jtmOtherStaff = $this->createStaffFixture(101);
        $createdTicketIds = [];
        $createdDocIds = [];

        try {
            $jtmProdiId = (int) $this->db->query("SELECT id FROM academic_units WHERE parent_id = 101 AND type = 'prodi' AND is_active = 1 ORDER BY id ASC LIMIT 1")->fetchColumn();
            $jtikScope = array_map('intval', $this->db->query("SELECT id FROM academic_units WHERE id = 1 OR parent_id = 1")->fetchAll(PDO::FETCH_COLUMN));
            $jtmScope = array_map('intval', $this->db->query("SELECT id FROM academic_units WHERE id = 101 OR parent_id = 101")->fetchAll(PDO::FETCH_COLUMN));

            $jtikMetricsBefore = $this->documentModel->getStaffDashboardStats(1, 'jurusan');
            $jtmMetricsBefore = $this->documentModel->getStaffDashboardStats(101, 'jurusan');
            $jtmProdiMetricsBefore = $this->documentModel->getStaffDashboardStats($jtmProdiId, 'prodi', null, 101);

            $ticketA = $this->requestModel->createRequest([
                'user_id'                 => $fixture['user_id'],
                'title'                   => 'Tiket Metrik JTM',
                'document_type_id'        => 1,
                'target_recipient'        => 'Mitra JTM',
                'purpose'                 => 'Uji metrik & akses JTM',
                'needed_by'               => date('Y-m-d', strtotime('+5 days')),
                'directed_to'             => 'Admin Prodi JTM',
                'target_academic_unit_id' => $jtmProdiId,
            ]);
            $createdTicketIds[] = (int) $ticketA['id'];

            $ticketB = $this->requestModel->createRequest([
                'user_id'                 => $fixture['user_id'],
                'title'                   => 'Tiket Metrik Legacy JTIK',
                'document_type_id'        => 1,
                'target_recipient'        => 'Mitra JTIK',
                'purpose'                 => 'Uji metrik legacy NULL',
                'needed_by'               => date('Y-m-d', strtotime('+5 days')),
                'directed_to'             => 'Admin Jurusan JTIK',
                'target_academic_unit_id' => null,
            ]);
            $createdTicketIds[] = (int) $ticketB['id'];

            $jtikMetricsAfter = $this->documentModel->getStaffDashboardStats(1, 'jurusan');
            $jtmMetricsAfter = $this->documentModel->getStaffDashboardStats(101, 'jurusan');
            $jtmProdiMetricsAfter = $this->documentModel->getStaffDashboardStats($jtmProdiId, 'prodi', null, 101);

            $this->assertEquals(
                (int) $jtikMetricsBefore['count_new_lecturer_requests'] + 1,
                (int) $jtikMetricsAfter['count_new_lecturer_requests'],
                'Metrik dashboard Jurusan JTIK (scope=mine) hanya boleh menghitung Ticket B (NULL fallback ke homebase JTIK), bukan Ticket A (Prodi JTM).'
            );
            $this->assertEquals(
                (int) $jtmProdiMetricsBefore['count_new_lecturer_requests'] + 1,
                (int) $jtmProdiMetricsAfter['count_new_lecturer_requests'],
                'Metrik dashboard Prodi JTM (scope=mine) hanya boleh menghitung Ticket A yang ditujukan ke Prodi JTM, bukan Ticket B.'
            );
            $this->assertEquals(
                (int) $jtmMetricsBefore['count_new_lecturer_requests'],
                (int) $jtmMetricsAfter['count_new_lecturer_requests'],
                'Metrik dashboard Jurusan JTM (scope=mine) tidak boleh menghitung Ticket A yang ditujukan ke Prodi JTM maupun Ticket B (JTIK).'
            );

            // isAuthorizedLecturerRequest
            $this->assertTrue($this->staffSubmissionModel->isAuthorizedLecturerRequest((int) $ticketA['id'], $jtmScope), 'Staff TU JTM harus berwenang atas Ticket A.');
            $this->assertFalse($this->staffSubmissionModel->isAuthorizedLecturerRequest((int) $ticketA['id'], $jtikScope), 'Staff TU JTIK tidak boleh berwenang atas Ticket A.');
            $this->assertTrue($this->staffSubmissionModel->isAuthorizedLecturerRequest((int) $ticketB['id'], $jtikScope), 'Staff TU JTIK harus berwenang atas Ticket B (fallback NULL).');
            $this->assertFalse($this->staffSubmissionModel->isAuthorizedLecturerRequest((int) $ticketB['id'], $jtmScope), 'Staff TU JTM tidak boleh berwenang atas Ticket B.');

            // Dokumen tertaut ke Ticket A (dibuat oleh Staff TU JTM untuk dosen multi-jurusan)
            $subCode = 'TEST-MJ-' . bin2hex(random_bytes(3));
            $stmtDoc = $this->db->prepare("
                INSERT INTO documents (
                    submission_code, title, document_type_id, created_by, applicant_type,
                    applicant_user_id, applicant_academic_unit_id, status, current_step
                ) VALUES (
                    :code, 'Dokumen Tertaut Tiket JTM', 1, :created_by, 'dosen',
                    :applicant_uid, :unit_id, 'checking_staff', 1
                ) RETURNING id
            ");
            $stmtDoc->execute([
                'code'          => $subCode,
                'created_by'    => $jtmStaff['user_id'],
                'applicant_uid' => $fixture['user_id'],
                'unit_id'       => $jtmProdiId,
            ]);
            $docId = (int) $stmtDoc->fetchColumn();
            $createdDocIds[] = $docId;

            $this->db->prepare("UPDATE permintaan_dosen SET related_document_id = ? WHERE id = ?")->execute([$docId, (int) $ticketA['id']]);

            // staffCanAccessDocument: Staff JTM lain boleh akses dokumen tertaut, Staff JTIK tidak boleh (karena dokumen & tiket milik JTM)
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($docId, $jtmOtherStaff['user_id'], false),
                'Rekan Staff TU JTM harus dapat mengakses dokumen tertaut Ticket A.'
            );
            $this->assertFalse(
                $this->documentModel->staffCanAccessDocument($docId, $jtikStaff['user_id'], false),
                'Staff TU JTIK tidak boleh mengakses dokumen tertaut Ticket A milik JTM.'
            );
            $this->assertTrue(
                $this->staffSubmissionModel->findSubmissionDetail($docId, $jtmOtherStaff['user_id'], $jtmScope) !== null,
                'findSubmissionDetail untuk rekan Staff TU JTM harus mengembalikan detail dokumen tertaut Ticket A.'
            );
            $this->assertFalse(
                $this->staffSubmissionModel->findSubmissionDetail($docId, $jtikStaff['user_id'], $jtikScope) !== null,
                'findSubmissionDetail untuk Staff TU JTIK tidak boleh mengembalikan dokumen tertaut Ticket A milik JTM.'
            );
        } finally {
            $this->cleanupPermintaanDosenTickets($createdTicketIds, $fixture['user_id']);
            TestDbCleanup::deleteDocuments($this->db, $createdDocIds, true);
            $this->cleanupStaffFixture($jtikStaff);
            $this->cleanupStaffFixture($jtmStaff);
            $this->cleanupStaffFixture($jtmOtherStaff);
            $this->cleanupLecturerFixture($fixture);
        }
    }

    /**
     * @return array{user_id: int, staff_id: int}
     */
    private function createStaffFixture(int $jurusanUnitId): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "test.staff.{$suffix}@politeknik.ac.id";
        $nip = '8888' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);

        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'staff_tu', 1) RETURNING id");
        $stmtUser->execute(['email' => $email]);
        $userId = (int) $stmtUser->fetchColumn();

        $stmtStaff = $this->db->prepare("INSERT INTO staff (user_id, nip, name, academic_unit_id, service_category) VALUES (:uid, :nip, :name, :unit_id, 'Admin Jurusan') RETURNING id");
        $stmtStaff->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => "Staff Uji {$suffix}",
            'unit_id' => $jurusanUnitId,
        ]);
        $staffId = (int) $stmtStaff->fetchColumn();

        return ['user_id' => $userId, 'staff_id' => $staffId];
    }

    private function cleanupStaffFixture(array $fixture): void {
        TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($fixture): void {
            $pdo->prepare('DELETE FROM staff WHERE id = ?')->execute([$fixture['staff_id']]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
        });
    }

    /**
     * Seam 4: app/Views/dosen/minta-surat/create.php
     * Menampilkan pilihan unit TU tujuan untuk seluruh jurusan afiliasi (dikelompokkan per jurusan jika > 1),
     * default ke jurusan homebase, dan mengirimkan input target_academic_unit_id.
     */
    public function testCreateViewRendersMultiJurusanGroupingAndTargetUnitInput(): void {
        if (!function_exists('base_url')) {
            require_once BASE_PATH . '/app/Helpers/functions.php';
        }
        $fixture = $this->createMultiJurusanLecturerFixture(1, [101]);
        try {
            $dosenProfile = $this->userModel->findProfile($fixture['user_id']);
            $controller = new MintaSuratController();
            $multiHandlers = $controller->resolveAvailableDirectedToUnits($dosenProfile);

            $htmlMulti = $this->renderCreateView([
                'title'         => 'Buat Permintaan Surat',
                'user'          => $dosenProfile,
                'documentTypes' => [['id' => 1, 'name' => 'Surat Tugas', 'category' => 'Internal']],
                'unitHandlers'  => $multiHandlers,
                'oldInput'      => [],
                'reapply'       => null,
            ]);

            $this->assertTrue(str_contains($htmlMulti, 'name="target_academic_unit_id"'), 'View harus memiliki input target_academic_unit_id.');
            $this->assertTrue(str_contains($htmlMulti, 'id="input-target-academic-unit-id"'), 'Input target_academic_unit_id harus memiliki id input-target-academic-unit-id.');
            $this->assertTrue(str_contains($htmlMulti, 'id="select-jurusan-affiliation"'), 'View dosen multi-jurusan harus menampilkan pemilih jurusan afiliasi.');
            $this->assertTrue(str_contains($htmlMulti, 'Jurusan Teknik Informatika dan Komputer'), 'View harus memuat jurusan homebase JTIK.');
            $this->assertTrue(str_contains($htmlMulti, 'Jurusan Teknik Mesin'), 'View harus memuat jurusan afiliasi JTM.');

            $defaultProdiId = (int) ($multiHandlers['prodis'][0]['id'] ?? 0);
            $this->assertTrue(
                str_contains($htmlMulti, 'id="input-target-academic-unit-id" value="' . $defaultProdiId . '"'),
                'Default target_academic_unit_id harus mengarah ke prodi pertama di jurusan homebase.'
            );

            // Single-jurusan tidak boleh menampilkan selector multi-jurusan
            $singleHandlers = [
                'jurusan'  => $multiHandlers['jurusan'],
                'prodis'   => $multiHandlers['prodis'],
                'jurusans' => [$multiHandlers['jurusans'][0]],
            ];
            $htmlSingle = $this->renderCreateView([
                'title'         => 'Buat Permintaan Surat',
                'user'          => $dosenProfile,
                'documentTypes' => [['id' => 1, 'name' => 'Surat Tugas', 'category' => 'Internal']],
                'unitHandlers'  => $singleHandlers,
                'oldInput'      => [],
                'reapply'       => null,
            ]);
            $this->assertFalse(str_contains($htmlSingle, 'id="select-jurusan-affiliation"'), 'View dosen 1 jurusan tidak perlu menampilkan selector multi-jurusan.');
            $this->assertTrue(str_contains($htmlSingle, 'name="target_academic_unit_id"'), 'View dosen 1 jurusan tetap harus mengirimkan target_academic_unit_id.');

            // Reapply tiket lama (target_academic_unit_id = null) yang menunjuk Prodi ke-2 harus mengisi ID Prodi ke-2 (bukan Prodi ke-1)
            $secondProdi = $multiHandlers['prodis'][1] ?? null;
            if ($secondProdi !== null) {
                $secondProdiId = (int) $secondProdi['id'];
                $secondProdiDirected = 'Admin Prodi ' . $secondProdi['name'];
                $htmlReapplySecond = $this->renderCreateView([
                    'title'         => 'Buat Permintaan Surat',
                    'user'          => $dosenProfile,
                    'documentTypes' => [['id' => 1, 'name' => 'Surat Tugas', 'category' => 'Internal']],
                    'unitHandlers'  => $multiHandlers,
                    'oldInput'      => [],
                    'reapply'       => [
                        'document_type_id'        => 1,
                        'directed_to'             => $secondProdiDirected,
                        'target_academic_unit_id' => null,
                    ],
                ]);
                $this->assertTrue(
                    str_contains($htmlReapplySecond, 'id="input-target-academic-unit-id" value="' . $secondProdiId . '"'),
                    'Reapply tiket lama tanpa target_academic_unit_id ke Prodi ke-2 harus mengisi input-target-academic-unit-id dengan ID Prodi ke-2.'
                );
            }
        } finally {
            $this->cleanupLecturerFixture($fixture);
        }
    }

    private function renderCreateView(array $data): string {
        extract($data);
        ob_start();
        include BASE_PATH . '/app/Views/dosen/minta-surat/create.php';
        return ob_get_clean() ?: '';
    }

    /**
     * @param int[] $ticketIds
     */
    private function cleanupPermintaanDosenTickets(array $ticketIds, int $userId): void {
        if ($ticketIds === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
        TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($ticketIds, $placeholders, $userId): void {
            $pdo->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$placeholders})")->execute($ticketIds);
            $pdo->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$placeholders})")->execute($ticketIds);
            $pdo->prepare("DELETE FROM notifications WHERE user_id = ? OR message LIKE '%PMT-%'")->execute([$userId]);
            $pdo->prepare("DELETE FROM audit_logs WHERE user_id = ?")->execute([$userId]);
        });
    }

    /**
     * @param int[] $extraJurusanIds
     * @return array{user_id: int, lecturer_id: int}
     */
    private function createMultiJurusanLecturerFixture(int $homebaseJurusanId, array $extraJurusanIds): array {
        $suffix = bin2hex(random_bytes(4));
        $email = "test.multijurusan.{$suffix}@politeknik.ac.id";
        $nip = '9999' . substr((string) time(), -6) . rand(10, 99);

        $stmtUser = $this->db->prepare("INSERT INTO users (email, password, role, is_active) VALUES (:email, 'hash', 'dosen', 1) RETURNING id");
        $stmtUser->execute(['email' => $email]);
        $userId = (int) $stmtUser->fetchColumn();

        $stmtLect = $this->db->prepare("INSERT INTO lecturers (user_id, nip, name, academic_unit_id, position) VALUES (:uid, :nip, :name, :unit_id, 'Dosen Pengajar') RETURNING id");
        $stmtLect->execute([
            'uid'     => $userId,
            'nip'     => $nip,
            'name'    => "Dosen Multi {$suffix}",
            'unit_id' => $homebaseJurusanId,
        ]);
        $lecturerId = (int) $stmtLect->fetchColumn();

        $stmtAff = $this->db->prepare("INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary) VALUES (:lid, :uid, :is_primary)");
        $stmtAff->execute(['lid' => $lecturerId, 'uid' => $homebaseJurusanId, 'is_primary' => 1]);
        foreach ($extraJurusanIds as $extraId) {
            $stmtAff->execute(['lid' => $lecturerId, 'uid' => $extraId, 'is_primary' => 0]);
        }

        return ['user_id' => $userId, 'lecturer_id' => $lecturerId];
    }

    private function cleanupLecturerFixture(array $fixture): void {
        TestDbCleanup::runInMaintenance($this->db, static function (PDO $pdo) use ($fixture): void {
            $pdo->prepare('DELETE FROM lecturer_affiliations WHERE lecturer_id = ?')->execute([$fixture['lecturer_id']]);
            $pdo->prepare('DELETE FROM lecturers WHERE id = ?')->execute([$fixture['lecturer_id']]);
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$fixture['user_id']]);
        });
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertFalse(bool $condition, string $message): void {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException("{$message} (Expected: " . var_export($expected, true) . ", Actual: " . var_export($actual, true) . ")");
        }
    }

    private function assertEmpty(mixed $value, string $message): void {
        if (!empty($value)) {
            throw new RuntimeException("{$message} (Value: " . var_export($value, true) . ")");
        }
    }
}
