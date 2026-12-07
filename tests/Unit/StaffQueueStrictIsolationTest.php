<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Models\DosenDashboard;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian ADR-0018 (Tiket 02):
 * Isolasi ketat Daftar Antrean Dokumen, Metrik Dashboard, Daftar Dokumen Tertua,
 * dan Pengalihan ke Staff TU untuk Staff TU Jurusan, Staff TU Keuangan, serta Staff TU Program Studi.
 */
class StaffQueueStrictIsolationTest {
    private PDO $db;
    private Document $documentModel;
    private DosenDashboard $dosenDashboardModel;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
        $this->dosenDashboardModel = new DosenDashboard();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffJurusanAndKeuanganQueueAndDashboardExcludeProdiScopeDocuments',
            'testStaffProdiQueueAndDashboardExcludeJurusanAndSiblingProdiDocuments',
            'testForwardToStaffTuRoutesMahasiswaExclusivelyToProdiQueueAndNotifications',
            'testForwardToStaffTuRoutesDosenAndUnitInternalExclusivelyToJurusanQueueAndNotifications',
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
            }
        }

        return $results;
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function insertTempDocType(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO document_types (
                name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active
            ) VALUES (
                :name, :code, :category, :review_scope, :unit_id, 1, 'Uji ADR-0018', :is_active
            )
            RETURNING id
        ");
        $stmt->execute([
            'name'         => $attrs['name'],
            'code'         => $attrs['code'],
            'category'     => $attrs['category'] ?? 'pejabat',
            'review_scope' => $attrs['review_scope'] ?? 'jurusan',
            'unit_id'      => $attrs['academic_unit_id'],
            'is_active'    => $attrs['is_active'] ?? 1,
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function insertTempDocument(array $attrs): int {
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :doc_type_id, :created_by,
                :applicant_type, :applicant_user_id, :applicant_unit_id,
                :route_type, :status, :current_step, :file_path, :created_at, NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $attrs['code'],
            'title'             => $attrs['title'],
            'subject'           => $attrs['subject'] ?? 'Subjek Uji ADR-0018',
            'doc_type_id'       => $attrs['document_type_id'],
            'created_by'        => $attrs['created_by'],
            'applicant_type'    => $attrs['applicant_type'],
            'applicant_user_id' => $attrs['applicant_user_id'],
            'applicant_unit_id' => $attrs['applicant_academic_unit_id'],
            'route_type'        => $attrs['route_type'] ?? 'pejabat',
            'status'            => $attrs['status'] ?? 'checking_staff',
            'current_step'      => $attrs['current_step'] ?? 0,
            'file_path'         => $attrs['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            'created_at'        => $attrs['created_at'] ?? date('Y-m-d H:i:s'),
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function deleteTempDocTypes(array $typeIds): void {
        if ($typeIds === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($typeIds), '?'));
        $stmt = $this->db->prepare("DELETE FROM document_types WHERE id IN ({$placeholders})");
        $stmt->execute(array_values($typeIds));
    }

    /**
     * @return array<string, mixed>
     */
    private function callApiQueue(int $staffUserId, string $tab = 'needs_review', ?string $search = null): array {
        $tabExport = var_export($tab, true);
        $searchExport = var_export($search ?? '', true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_GET = ['tab' => {$tabExport}, 'search' => {$searchExport}, 'per_page' => 50];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$controller = new \\App\\Controllers\\Staff\\DocumentQueueController();
ob_start();
\$controller->apiQueue(new \\Core\\Request(), new \\Core\\Response());
echo ob_get_clean();
PHP, '.tmp_adr0018_api_');

        $this->assertTrue($res['code'] === 0, "apiQueue gagal untuk user {$staffUserId}: {$res['stderr']}");
        $decoded = json_decode($res['stdout'], true);
        $this->assertTrue(is_array($decoded), "Respons apiQueue bukan JSON valid: {$res['stdout']}");
        return $decoded;
    }

    /**
     * Staff TU Jurusan (1001) dan Staff TU Keuangan (912) hanya melihat dokumen berlingkup 'jurusan'
     * (milik jurusan + global berlingkup jurusan), dan TIDAK melihat dokumen berlingkup 'prodi'.
     */
    public function testStaffJurusanAndKeuanganQueueAndDashboardExcludeProdiScopeDocuments(): void {
        $tag = 'A18J-' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $jurusanTypeId = $this->insertTempDocType([
                'name'             => "Uji Jurusan {$tag}",
                'code'             => "{$tag}-TJ",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1,
            ]);
            $globalJurusanTypeId = $this->insertTempDocType([
                'name'             => "Uji Global Jurusan {$tag}",
                'code'             => "{$tag}-TGJ",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => null,
            ]);
            $prodiTypeId = $this->insertTempDocType([
                'name'             => "Uji Prodi TI {$tag}",
                'code'             => "{$tag}-TP",
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2,
            ]);
            $typeIds = [$jurusanTypeId, $globalJurusanTypeId, $prodiTypeId];

            $baselineJurCounts   = $this->documentModel->getStaffQueueCounts(1, 'jurusan', 1001);
            $baselineJurStats    = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 1001);
            $baselineKeuCounts   = $this->documentModel->getStaffQueueCounts(1, 'jurusan', 912);
            $baselineKeuStats    = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 912);

            // 1. Dokumen berlingkup jurusan (mahasiswa TI di bawah JTIK) -> HARUS muncul
            $docJurId = $this->insertTempDocument([
                'code'                       => "{$tag}-JUR",
                'title'                      => "Dokumen Jurusan {$tag}",
                'document_type_id'           => $jurusanTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'created_at'                 => '2019-01-01 08:00:00',
            ]);
            // 2. Dokumen global berlingkup jurusan -> HARUS muncul
            $docGlobalJurId = $this->insertTempDocument([
                'code'                       => "{$tag}-GLBJUR",
                'title'                      => "Dokumen Global Jurusan {$tag}",
                'document_type_id'           => $globalJurusanTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'created_at'                 => '2019-01-01 09:00:00',
            ]);
            // 3. Dokumen berlingkup prodi (mahasiswa TI di bawah JTIK) -> TIDAK BOLEH muncul di antrean jurusan/keuangan
            $docProdiId = $this->insertTempDocument([
                'code'                       => "{$tag}-PRODI",
                'title'                      => "Dokumen Prodi TI {$tag}",
                'document_type_id'           => $prodiTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'created_at'                 => '2018-01-01 08:00:00', // sangat lama agar pasti masuk oldest jika bocor
            ]);
            $docIds = [$docJurId, $docGlobalJurId, $docProdiId];

            foreach ([1001 => 'Staff TU Jurusan', 912 => 'Staff TU Keuangan'] as $staffUid => $roleLabel) {
                $queue = $this->documentModel->getStaffQueue(1, 'jurusan', 'needs_review', $tag, null, $staffUid, 50, 0);
                $queueIds = array_map('intval', array_column($queue, 'id'));
                $this->assertTrue(in_array($docJurId, $queueIds, true), "{$roleLabel} harus melihat dokumen berlingkup jurusan.");
                $this->assertTrue(in_array($docGlobalJurId, $queueIds, true), "{$roleLabel} harus melihat dokumen global berlingkup jurusan.");
                $this->assertTrue(!in_array($docProdiId, $queueIds, true), "{$roleLabel} TIDAK BOLEH melihat dokumen berlingkup prodi di antrean.");

                $count = $this->documentModel->countStaffQueue(1, 'jurusan', 'needs_review', $tag, null, $staffUid);
                $this->assertTrue($count === 2, "{$roleLabel} countStaffQueue harus 2 (bukan 3), didapat: {$count}");

                $oldest = $this->documentModel->getOldestStaffQueueDocuments(1, 'jurusan', 10, $staffUid);
                $oldestIds = array_map('intval', array_column($oldest, 'id'));
                $this->assertTrue(in_array($docJurId, $oldestIds, true), "{$roleLabel} oldest harus memuat dokumen jurusan.");
                $this->assertTrue(!in_array($docProdiId, $oldestIds, true), "{$roleLabel} oldest TIDAK BOLEH memuat dokumen prodi.");

                $apiRes = $this->callApiQueue($staffUid, 'needs_review', $tag);
                $apiDocIds = array_map('intval', array_column($apiRes['data'] ?? [], 'id'));
                $this->assertTrue(in_array($docJurId, $apiDocIds, true), "{$roleLabel} apiQueue harus memuat dokumen jurusan.");
                $this->assertTrue(!in_array($docProdiId, $apiDocIds, true), "{$roleLabel} apiQueue TIDAK BOLEH memuat dokumen prodi.");
            }

            $afterJurCounts = $this->documentModel->getStaffQueueCounts(1, 'jurusan', 1001);
            $afterJurStats  = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 1001);
            $this->assertTrue(
                $afterJurCounts['needs_review'] === $baselineJurCounts['needs_review'] + 2,
                "getStaffQueueCounts needs_review Jurusan harus +2 (bukan +3)."
            );
            $this->assertTrue(
                $afterJurStats['count_checking_staff'] === $baselineJurStats['count_checking_staff'] + 2,
                "getStaffDashboardStats count_checking_staff Jurusan harus +2 (bukan +3)."
            );

            $afterKeuCounts = $this->documentModel->getStaffQueueCounts(1, 'jurusan', 912);
            $afterKeuStats  = $this->documentModel->getStaffDashboardStats(1, 'jurusan', 912);
            $this->assertTrue(
                $afterKeuCounts['needs_review'] === $baselineKeuCounts['needs_review'] + 2,
                "getStaffQueueCounts needs_review Keuangan harus +2 (bukan +3)."
            );
            $this->assertTrue(
                $afterKeuStats['count_checking_staff'] === $baselineKeuStats['count_checking_staff'] + 2,
                "getStaffDashboardStats count_checking_staff Keuangan harus +2 (bukan +3)."
            );
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Staff TU Program Studi (1002 = TI) hanya melihat dokumen berlingkup 'prodi' milik prodinya sendiri,
     * dan TIDAK melihat dokumen berlingkup 'jurusan' maupun milik prodi lain (unit 3 = TMD).
     */
    public function testStaffProdiQueueAndDashboardExcludeJurusanAndSiblingProdiDocuments(): void {
        $tag = 'A18P-' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $prodiTiTypeId = $this->insertTempDocType([
                'name'             => "Uji Prodi TI {$tag}",
                'code'             => "{$tag}-TI",
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2,
            ]);
            $globalProdiTypeId = $this->insertTempDocType([
                'name'             => "Uji Global Prodi {$tag}",
                'code'             => "{$tag}-GLBP",
                'review_scope'     => 'prodi',
                'academic_unit_id' => null,
            ]);
            $jurusanTypeId = $this->insertTempDocType([
                'name'             => "Uji Jurusan {$tag}",
                'code'             => "{$tag}-JUR",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1,
            ]);
            $typeIds = [$prodiTiTypeId, $globalProdiTypeId, $jurusanTypeId];

            $baselineCounts = $this->documentModel->getStaffQueueCounts(2, 'prodi', 1002);
            $baselineStats  = $this->documentModel->getStaffDashboardStats(2, 'prodi', 1002);

            // 1. Prodi TI sendiri -> HARUS muncul
            $docOwnProdiId = $this->insertTempDocument([
                'code'                       => "{$tag}-OWN",
                'title'                      => "Dokumen TI {$tag}",
                'document_type_id'           => $prodiTiTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'created_at'                 => '2019-01-01 08:00:00',
            ]);
            // 2. Prodi saudara TMD (unit 3) memakai jenis global berlingkup prodi -> TIDAK BOLEH muncul di TI
            $docSiblingProdiId = $this->insertTempDocument([
                'code'                       => "{$tag}-SIB",
                'title'                      => "Dokumen TMD {$tag}",
                'document_type_id'           => $globalProdiTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 3,
                'created_at'                 => '2018-01-01 08:00:00',
            ]);
            // 3. Berlingkup jurusan untuk mahasiswa TI -> TIDAK BOLEH muncul di antrean prodi TI
            $docJurusanId = $this->insertTempDocument([
                'code'                       => "{$tag}-JUR",
                'title'                      => "Dokumen Jurusan {$tag}",
                'document_type_id'           => $jurusanTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'created_at'                 => '2018-01-01 09:00:00',
            ]);
            $docIds = [$docOwnProdiId, $docSiblingProdiId, $docJurusanId];

            $queue = $this->documentModel->getStaffQueue(2, 'prodi', 'needs_review', $tag, null, 1002, 50, 0);
            $queueIds = array_map('intval', array_column($queue, 'id'));
            $this->assertTrue(in_array($docOwnProdiId, $queueIds, true), 'Staff TU Prodi TI harus melihat dokumen prodi TI.');
            $this->assertTrue(!in_array($docSiblingProdiId, $queueIds, true), 'Staff TU Prodi TI TIDAK BOLEH melihat dokumen prodi saudara.');
            $this->assertTrue(!in_array($docJurusanId, $queueIds, true), 'Staff TU Prodi TI TIDAK BOLEH melihat dokumen berlingkup jurusan.');

            $oldest = $this->documentModel->getOldestStaffQueueDocuments(2, 'prodi', 10, 1002);
            $oldestIds = array_map('intval', array_column($oldest, 'id'));
            $this->assertTrue(in_array($docOwnProdiId, $oldestIds, true), 'Oldest Prodi TI harus memuat dokumen prodi TI.');
            $this->assertTrue(!in_array($docSiblingProdiId, $oldestIds, true), 'Oldest Prodi TI TIDAK BOLEH memuat dokumen prodi saudara.');
            $this->assertTrue(!in_array($docJurusanId, $oldestIds, true), 'Oldest Prodi TI TIDAK BOLEH memuat dokumen jurusan.');

            $afterCounts = $this->documentModel->getStaffQueueCounts(2, 'prodi', 1002);
            $afterStats  = $this->documentModel->getStaffDashboardStats(2, 'prodi', 1002);
            $this->assertTrue($afterCounts['needs_review'] === $baselineCounts['needs_review'] + 1, 'needs_review Prodi TI harus +1.');
            $this->assertTrue($afterStats['count_checking_staff'] === $baselineStats['count_checking_staff'] + 1, 'Dashboard checking_staff Prodi TI harus +1.');
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Pengalihan ke Staff TU untuk Subjek Pemohon Mahasiswa hanya masuk ke antrean & notifikasi
     * Staff TU Program Studi asal mahasiswa, dan TIDAK muncul di antrean maupun notifikasi Staff TU Jurusan.
     */
    public function testForwardToStaffTuRoutesMahasiswaExclusivelyToProdiQueueAndNotifications(): void {
        $tag = 'A18RM-' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $dosenTypeId = $this->insertTempDocType([
                'name'             => "Langsung Dosen {$tag}",
                'code'             => "{$tag}-LD",
                'category'         => 'langsung_dosen',
                'review_scope'     => 'dosen',
                'academic_unit_id' => null,
            ]);
            $typeIds[] = $dosenTypeId;

            $docId = $this->insertTempDocument([
                'code'                       => "{$tag}-MHS",
                'title'                      => "Pengalihan Mahasiswa {$tag}",
                'document_type_id'           => $dosenTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1, // Mahasiswa TI (unit 2)
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ]);
            $docIds[] = $docId;

            $ok = $this->dosenDashboardModel->forwardToStaffTu($docId, 4, 'Perlu stempel resmi TU');
            $this->assertTrue($ok, 'forwardToStaffTu harus mengembalikan true.');

            // Eksklusif di Staff TU Prodi TI (unit 2)
            $prodiTiIds = array_map('intval', array_column(
                $this->documentModel->getStaffQueue(2, 'prodi', 'needs_review', $tag, null, 1002, 20, 0),
                'id'
            ));
            $this->assertTrue(in_array($docId, $prodiTiIds, true), 'Dokumen pengalihan Mahasiswa harus masuk ke antrean Staff TU Prodi TI.');

            // Tidak di Staff TU Jurusan JTIK (unit 1) maupun Keuangan (912)
            $jurusanIds = array_map('intval', array_column(
                $this->documentModel->getStaffQueue(1, 'jurusan', 'needs_review', $tag, null, 1001, 20, 0),
                'id'
            ));
            $this->assertTrue(!in_array($docId, $jurusanIds, true), 'Dokumen pengalihan Mahasiswa TIDAK BOLEH masuk ke antrean Staff TU Jurusan.');

            // Tidak di Prodi saudara TMD (unit 3)
            $prodiTmdIds = array_map('intval', array_column(
                $this->documentModel->getStaffQueue(3, 'prodi', 'needs_review', $tag, null, 1003, 20, 0),
                'id'
            ));
            $this->assertTrue(!in_array($docId, $prodiTmdIds, true), 'Dokumen pengalihan Mahasiswa TIDAK BOLEH masuk ke antrean Prodi saudara.');

            // Verifikasi penerima notifikasi hanya Staff TU Prodi TI (1002), bukan Staff TU Jurusan (1001) atau Keuangan (912)
            $notifStmt = $this->db->prepare("SELECT user_id FROM notifications WHERE document_id = :doc_id");
            $notifStmt->execute(['doc_id' => $docId]);
            $notifiedUserIds = array_map('intval', $notifStmt->fetchAll(PDO::FETCH_COLUMN));
            $this->assertTrue(in_array(1002, $notifiedUserIds, true), 'Staff TU Prodi TI (1002) harus menerima notifikasi pengalihan Mahasiswa.');
            $this->assertTrue(!in_array(1001, $notifiedUserIds, true), 'Staff TU Jurusan (1001) TIDAK BOLEH menerima notifikasi pengalihan Mahasiswa.');
            $this->assertTrue(!in_array(912, $notifiedUserIds, true), 'Staff TU Keuangan (912) TIDAK BOLEH menerima notifikasi pengalihan Mahasiswa.');
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Pengalihan ke Staff TU untuk Subjek Pemohon Dosen atau Unit Kelembagaan hanya masuk ke antrean
     * dan notifikasi Staff TU Jurusan induk, dan TIDAK muncul di antrean Staff TU Program Studi.
     */
    public function testForwardToStaffTuRoutesDosenAndUnitInternalExclusivelyToJurusanQueueAndNotifications(): void {
        $tag = 'A18RD-' . strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $dosenTypeId = $this->insertTempDocType([
                'name'             => "Langsung Dosen {$tag}",
                'code'             => "{$tag}-LD",
                'category'         => 'langsung_dosen',
                'review_scope'     => 'dosen',
                'academic_unit_id' => null,
            ]);
            $typeIds[] = $dosenTypeId;

            $dosenDocId = $this->insertTempDocument([
                'code'                       => "{$tag}-DSN",
                'title'                      => "Pengalihan Dosen {$tag}",
                'document_type_id'           => $dosenTypeId,
                'created_by'                 => 4,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 2, // meskipun berasal dari prodi anak JTIK, tetap ke Jurusan JTIK
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ]);
            $unitDocId = $this->insertTempDocument([
                'code'                       => "{$tag}-UNIT",
                'title'                      => "Pengalihan Unit {$tag}",
                'document_type_id'           => $dosenTypeId,
                'created_by'                 => 4,
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => null,
                'applicant_academic_unit_id' => 1, // JTIK
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ]);
            $docIds = [$dosenDocId, $unitDocId];

            $this->assertTrue($this->dosenDashboardModel->forwardToStaffTu($dosenDocId, 4, 'Alihkan pengajuan dosen'), 'forwardToStaffTu dosen harus berhasil.');
            $this->assertTrue($this->dosenDashboardModel->forwardToStaffTu($unitDocId, 4, 'Alihkan pengajuan unit'), 'forwardToStaffTu unit_internal harus berhasil.');

            // Eksklusif di Staff TU Jurusan JTIK (1001) dan Staff TU Keuangan (912)
            $jurusanIds = array_map('intval', array_column(
                $this->documentModel->getStaffQueue(1, 'jurusan', 'needs_review', $tag, null, 1001, 20, 0),
                'id'
            ));
            $this->assertTrue(in_array($dosenDocId, $jurusanIds, true), 'Pengalihan pemohon Dosen harus masuk ke antrean Staff TU Jurusan.');
            $this->assertTrue(in_array($unitDocId, $jurusanIds, true), 'Pengalihan pemohon Unit Kelembagaan harus masuk ke antrean Staff TU Jurusan.');

            // Tidak di Staff TU Prodi TI (unit 2)
            $prodiTiIds = array_map('intval', array_column(
                $this->documentModel->getStaffQueue(2, 'prodi', 'needs_review', $tag, null, 1002, 20, 0),
                'id'
            ));
            $this->assertTrue(!in_array($dosenDocId, $prodiTiIds, true), 'Pengalihan pemohon Dosen TIDAK BOLEH masuk ke antrean Staff TU Prodi.');
            $this->assertTrue(!in_array($unitDocId, $prodiTiIds, true), 'Pengalihan pemohon Unit Kelembagaan TIDAK BOLEH masuk ke antrean Staff TU Prodi.');

            // Verifikasi notifikasi hanya ke Staff TU tingkat Jurusan JTIK (1001, 912), bukan Prodi TI (1002)
            $notifStmt = $this->db->prepare("SELECT user_id FROM notifications WHERE document_id = :doc_id");
            $notifStmt->execute(['doc_id' => $dosenDocId]);
            $notifiedDosenDoc = array_map('intval', $notifStmt->fetchAll(PDO::FETCH_COLUMN));
            $this->assertTrue(in_array(1001, $notifiedDosenDoc, true), 'Staff TU Jurusan (1001) harus menerima notifikasi pengalihan Dosen.');
            $this->assertTrue(!in_array(1002, $notifiedDosenDoc, true), 'Staff TU Prodi TI (1002) TIDAK BOLEH menerima notifikasi pengalihan Dosen.');
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }
}
