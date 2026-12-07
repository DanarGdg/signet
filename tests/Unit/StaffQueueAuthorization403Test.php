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
 * Pengujian Tiket 03 (ADR-0018):
 * Penegakan otorisasi HTTP 403 pada detail, apiDetail, pratinjau, unduh antrean,
 * dan seluruh aksi mutasi Staff TU (Teruskan, Tolak/Revisi, Ubah Alur, Unggah Perbaikan),
 * termasuk dokumen Pengalihan ke Staff TU serta pelestarian Buku Besar Arsip & Tiket Dosen (ADR-0013).
 */
class StaffQueueAuthorization403Test {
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
            'testDetailAndApiDetailReturn403ForCrossScopeQueueDocuments',
            'testActionEndpointsReturn403ForCrossScopeQueueDocuments',
            'testPreviewAndDownloadEnforce403OnQueueWhilePreservingCreatorAndAdr0013Archive',
            'testRedirectedDocumentsEnforceExclusiveSingleLevelAuthorizationAcrossAllEndpoints',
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
                :name, :code, :category, :review_scope, :unit_id, 1, 'Uji Tiket 03', 1
            )
            RETURNING id
        ");
        $stmt->execute([
            'name'         => $attrs['name'],
            'code'         => $attrs['code'],
            'category'     => $attrs['category'] ?? 'pejabat',
            'review_scope' => $attrs['review_scope'],
            'unit_id'      => $attrs['academic_unit_id'],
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
                :route_type, :status, 1, :file_path, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $attrs['code'] ?? ('T03-' . strtoupper(bin2hex(random_bytes(4)))),
            'title'             => $attrs['title'] ?? 'Dokumen Uji Tiket 03',
            'subject'           => $attrs['subject'] ?? 'Subjek Uji',
            'doc_type_id'       => $attrs['document_type_id'],
            'created_by'        => $attrs['created_by'],
            'applicant_type'    => $attrs['applicant_type'],
            'applicant_user_id' => $attrs['applicant_user_id'],
            'applicant_unit_id' => $attrs['applicant_academic_unit_id'],
            'route_type'        => $attrs['route_type'] ?? 'pejabat',
            'status'            => $attrs['status'],
            'file_path'         => $attrs['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
        ]);
        return (int) $stmt->fetchColumn();
    }

    private function deleteTempDocTypes(array $typeIds): void {
        if ($typeIds === []) {
            return;
        }
        $in = implode(',', array_map('intval', $typeIds));
        $this->db->exec("DELETE FROM document_types WHERE id IN ({$in})");
    }

    /**
     * @return array{code:int, body:string, json:array<string,mixed>|null}
     */
    private function callStaffEndpoint(
        string $controllerClass,
        string $httpMethod,
        string $method,
        int $staffUserId,
        int $docId,
        bool $ajax = false
    ): array {
        $ajaxHeader = $ajax ? "\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';" : '';
        $phpBody = <<<PHP
\$userModel = new \\App\\Models\\User();
\$u = \$userModel->find({$staffUserId});
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', \$u);
\$_SERVER['REQUEST_METHOD'] = '{$httpMethod}';
{$ajaxHeader}
ob_start();
\$done = false;
register_shutdown_function(function () use (&\$done) {
    if (\$done) {
        return;
    }
    \$out = ob_get_clean();
    echo json_encode([
        'http_code' => http_response_code(),
        'body'      => \$out,
    ]);
});
\$c = new {$controllerClass}();
\$c->{$method}(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
\$done = true;
\$out = ob_get_clean();
echo json_encode([
    'http_code' => http_response_code(),
    'body'      => \$out,
]);
PHP;
        $res = IsolatedPhpRunner::run($phpBody, '.tmp_t03_ep_');
        if ($res['code'] !== 0) {
            throw new RuntimeException("Isolated runner gagal ({$method}): {$res['stderr']} {$res['stdout']}");
        }
        $decoded = json_decode(trim($res['stdout']), true);
        if (!is_array($decoded)) {
            throw new RuntimeException("Output runner tidak valid ({$method}): {$res['stdout']}");
        }
        $json = json_decode((string) ($decoded['body'] ?? ''), true);
        return [
            'code' => (int) ($decoded['http_code'] ?? 0),
            'body' => (string) ($decoded['body'] ?? ''),
            'json' => is_array($json) ? $json : null,
        ];
    }

    /**
     * @return array{code:int, body:string, json:array<string,mixed>|null}
     */
    private function callStaffQueueEndpoint(string $method, int $staffUserId, int $docId): array {
        return $this->callStaffEndpoint('\\App\\Controllers\\Staff\\DocumentQueueController', 'GET', $method, $staffUserId, $docId, false);
    }

    /**
     * @return array{code:int, body:string, json:array<string,mixed>|null}
     */
    private function callStaffActionEndpoint(string $method, int $staffUserId, int $docId, bool $ajax = true): array {
        return $this->callStaffEndpoint('\\App\\Controllers\\Staff\\DocumentActionController', 'POST', $method, $staffUserId, $docId, $ajax);
    }

    /**
     * Checklist #1:
     * Staff TU Jurusan (1001) & Staff TU Keuangan (912) ditolak HTTP 403 saat mengakses detail & apiDetail
     * dokumen berlingkup prodi yang masih berstatus antrean (submitted, checking_staff, revision_needed).
     */
    public function testDetailAndApiDetailReturn403ForCrossScopeQueueDocuments(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $prodiTypeId = $this->insertTempDocType([
                'name'             => "Surat Prodi T03 {$suffix}",
                'code'             => "T03-PRD-{$suffix}",
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2, // TI
            ]);
            $jurusanTypeId = $this->insertTempDocType([
                'name'             => "Surat Jurusan T03 {$suffix}",
                'code'             => "T03-JUR-{$suffix}",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1, // JTIK
            ]);
            $typeIds = [$prodiTypeId, $jurusanTypeId];

            $prodiQueueDocs = [];
            // Catatan skema: status awal di documents_status_check adalah 'draft' (sebelum/setara 'submitted'), 'checking_staff', 'revision_needed'.
            foreach (['draft', 'checking_staff', 'revision_needed'] as $status) {
                $id = $this->insertTempDocument([
                    'document_type_id'           => $prodiTypeId,
                    'created_by'                 => 1,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => 1,
                    'applicant_academic_unit_id' => 2,
                    'status'                     => $status,
                ]);
                $docIds[] = $id;
                $prodiQueueDocs[$status] = $id;
            }

            $jurusanDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanTypeId,
                'created_by'                 => 4,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'checking_staff',
            ]);
            $docIds[] = $jurusanDocId;

            // Staff TU Jurusan (1001) & Staff TU Keuangan (912) harus ditolak 403 pada dokumen prodi antrean
            foreach ([1001, 912] as $jurusanStaffId) {
                foreach ($prodiQueueDocs as $status => $prodiDocId) {
                    $detailRes = $this->callStaffQueueEndpoint('detail', $jurusanStaffId, $prodiDocId);
                    $this->assertTrue(
                        $detailRes['code'] === 403,
                        "detail() harus mengembalikan HTTP 403 bagi Staff Jurusan/Keuangan ({$jurusanStaffId}) pada dokumen prodi status {$status}, dapat {$detailRes['code']}"
                    );

                    $apiRes = $this->callStaffQueueEndpoint('apiDetail', $jurusanStaffId, $prodiDocId);
                    $this->assertTrue(
                        $apiRes['code'] === 403 && (($apiRes['json']['success'] ?? true) === false),
                        "apiDetail() harus mengembalikan HTTP 403 JSON bagi Staff Jurusan/Keuangan ({$jurusanStaffId}) pada dokumen prodi status {$status}, dapat {$apiRes['code']}"
                    );
                }
            }

            // Staff TU Prodi TI (1002) harus ditolak 403 pada dokumen jurusan antrean
            $prodiDetailRes = $this->callStaffQueueEndpoint('detail', 1002, $jurusanDocId);
            $this->assertTrue(
                $prodiDetailRes['code'] === 403,
                "detail() harus mengembalikan HTTP 403 bagi Staff Prodi (1002) pada dokumen jurusan, dapat {$prodiDetailRes['code']}"
            );
            $prodiApiRes = $this->callStaffQueueEndpoint('apiDetail', 1002, $jurusanDocId);
            $this->assertTrue(
                $prodiApiRes['code'] === 403,
                "apiDetail() harus mengembalikan HTTP 403 bagi Staff Prodi (1002) pada dokumen jurusan, dapat {$prodiApiRes['code']}"
            );

            // Verifikasi positif: Staff TU Prodi TI (1002) diizinkan membuka detail & apiDetail dokumen prodi miliknya
            $allowedApiRes = $this->callStaffQueueEndpoint('apiDetail', 1002, $prodiQueueDocs['checking_staff']);
            $this->assertTrue(
                $allowedApiRes['code'] === 200 && (($allowedApiRes['json']['success'] ?? false) === true),
                "apiDetail() harus mengembalikan HTTP 200 bagi Staff Prodi (1002) untuk dokumen prodi miliknya, dapat {$allowedApiRes['code']}"
            );
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Checklist #2:
     * Seluruh endpoint aksi mutasi Staff TU (forward, reject, changeRoute, uploadRevision)
     * menolak permintaan lintas lingkup dengan HTTP 403.
     */
    public function testActionEndpointsReturn403ForCrossScopeQueueDocuments(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $prodiTypeId = $this->insertTempDocType([
                'name'             => "Surat Prodi Act {$suffix}",
                'code'             => "T03-ACT-P-{$suffix}",
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2,
            ]);
            $jurusanTypeId = $this->insertTempDocType([
                'name'             => "Surat Jurusan Act {$suffix}",
                'code'             => "T03-ACT-J-{$suffix}",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1,
            ]);
            $typeIds = [$prodiTypeId, $jurusanTypeId];

            $prodiTiDocId = $this->insertTempDocument([
                'document_type_id'           => $prodiTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $jurusanDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanTypeId,
                'created_by'                 => 4,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'checking_staff',
            ]);
            $prodiTmdDocId = $this->insertTempDocument([
                'document_type_id'           => $prodiTypeId,
                'created_by'                 => 4003,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 4003,
                'applicant_academic_unit_id' => 3, // TMD
                'status'                     => 'checking_staff',
            ]);
            $docIds = [$prodiTiDocId, $jurusanDocId, $prodiTmdDocId];

            $actions = ['forward', 'reject', 'changeRoute', 'uploadRevision'];

            // Staff TU Jurusan (1001) & Keuangan (912) ditolak 403 pada dokumen prodi
            foreach ([1001, 912] as $jurusanStaffId) {
                foreach ($actions as $action) {
                    $res = $this->callStaffActionEndpoint($action, $jurusanStaffId, $prodiTiDocId, true);
                    $this->assertTrue(
                        $res['code'] === 403 && (($res['json']['success'] ?? true) === false),
                        "{$action}() harus mengembalikan HTTP 403 bagi Staff Jurusan/Keuangan ({$jurusanStaffId}) pada dokumen prodi, dapat {$res['code']}"
                    );
                }
            }

            // Staff TU Prodi TI (1002) ditolak 403 pada dokumen jurusan maupun prodi saudara (TMD), baik AJAX maupun non-AJAX
            foreach ([$jurusanDocId, $prodiTmdDocId] as $foreignDocId) {
                foreach ($actions as $action) {
                    $ajaxRes = $this->callStaffActionEndpoint($action, 1002, $foreignDocId, true);
                    $this->assertTrue(
                        $ajaxRes['code'] === 403,
                        "{$action}() AJAX harus mengembalikan HTTP 403 bagi Staff Prodi (1002) pada dokumen {$foreignDocId}, dapat {$ajaxRes['code']}"
                    );
                    $htmlRes = $this->callStaffActionEndpoint($action, 1002, $foreignDocId, false);
                    $this->assertTrue(
                        $htmlRes['code'] === 403,
                        "{$action}() non-AJAX harus mengembalikan HTTP 403 bagi Staff Prodi (1002) pada dokumen {$foreignDocId}, dapat {$htmlRes['code']}"
                    );
                }
            }
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Checklist #3 & #4:
     * preview() & download() menolak akses lintas lingkup dengan 403 selama dokumen berstatus antrean
     * (kecuali pembuat dokumen), sementara dokumen Buku Besar Arsip & Tiket Permintaan Dosen tetap
     * menghormati cakupan ADR-0013.
     */
    public function testPreviewAndDownloadEnforce403OnQueueWhilePreservingCreatorAndAdr0013Archive(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];
        $ticketIds = [];

        try {
            $prodiTypeId = $this->insertTempDocType([
                'name'             => "Surat Prodi Prv {$suffix}",
                'code'             => "T03-PRV-P-{$suffix}",
                'review_scope'     => 'prodi',
                'academic_unit_id' => 2,
            ]);
            $jurusanTypeId = $this->insertTempDocType([
                'name'             => "Surat Jurusan Prv {$suffix}",
                'code'             => "T03-PRV-J-{$suffix}",
                'review_scope'     => 'jurusan',
                'academic_unit_id' => 1,
            ]);
            $typeIds = [$prodiTypeId, $jurusanTypeId];

            // 1. Dokumen antrean prodi (checking_staff) -> Staff Jurusan (1001) & Keuangan (912) harus 403
            $prodiQueueDocId = $this->insertTempDocument([
                'document_type_id'           => $prodiTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $docIds[] = $prodiQueueDocId;

            foreach ([1001, 912] as $jurusanStaffId) {
                $prv = $this->callStaffQueueEndpoint('preview', $jurusanStaffId, $prodiQueueDocId);
                $dl  = $this->callStaffQueueEndpoint('download', $jurusanStaffId, $prodiQueueDocId);
                $this->assertTrue($prv['code'] === 403, "preview() antrean prodi oleh Staff Jurusan ({$jurusanStaffId}) harus 403, dapat {$prv['code']}");
                $this->assertTrue($dl['code'] === 403, "download() antrean prodi oleh Staff Jurusan ({$jurusanStaffId}) harus 403, dapat {$dl['code']}");
            }

            // 2. Dokumen antrean prodi yang dibuat sendiri oleh Staff Jurusan (1001) -> pengecualian pembuat dokumen
            $creatorQueueDocId = $this->insertTempDocument([
                'document_type_id'           => $prodiTypeId,
                'created_by'                 => 1001,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'status'                     => 'checking_staff',
            ]);
            $docIds[] = $creatorQueueDocId;
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($creatorQueueDocId, 1001, false),
                'Pembuat dokumen (created_by) tetap diizinkan mengakses pratinjau/unduh dokumennya.'
            );

            // 3. Dokumen Buku Besar Arsip (waiting_signature, signed, rejected, withdrawn) prodi TI -> Staff Jurusan (1001) tetap diizinkan (ADR-0013)
            foreach (['waiting_signature', 'signed', 'rejected', 'withdrawn'] as $archiveStatus) {
                $archiveDocId = $this->insertTempDocument([
                    'document_type_id'           => $prodiTypeId,
                    'created_by'                 => 1,
                    'applicant_type'             => 'mahasiswa',
                    'applicant_user_id'          => 1,
                    'applicant_academic_unit_id' => 2,
                    'status'                     => $archiveStatus,
                ]);
                $docIds[] = $archiveDocId;

                $this->assertTrue(
                    $this->documentModel->staffCanAccessDocument($archiveDocId, 1001, false),
                    "Staff TU Jurusan (1001) harus tetap bisa mengakses arsip prodi status {$archiveStatus} (ADR-0013)."
                );
            }

            // 4. Dokumen terkait Tiket Permintaan Dosen dalam Jurusan JTIK -> Staff TU Prodi TI (1002) tetap bisa mengakses (ADR-0013)
            $linkedDocId = $this->insertTempDocument([
                'document_type_id'           => $jurusanTypeId,
                'created_by'                 => 1001,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 4,
                'applicant_academic_unit_id' => 1,
                'status'                     => 'signed',
            ]);
            $docIds[] = $linkedDocId;

            $stmtTicket = $this->db->prepare("
                INSERT INTO permintaan_dosen (
                    request_code, title, document_type_id, requester_id, purpose,
                    target_academic_unit_id, status, related_document_id, created_at, updated_at
                )
                VALUES (
                    :req_code, :title, :doc_type_id, 4, 'Uji Tiket 03',
                    1, 'selesai', :doc_id, NOW(), NOW()
                )
                RETURNING id
            ");
            $stmtTicket->execute([
                'req_code'    => 'REQ-T03-' . $suffix,
                'title'       => "Tiket Uji T03 {$suffix}",
                'doc_type_id' => $jurusanTypeId,
                'doc_id'      => $linkedDocId,
            ]);
            $ticketIds[] = (int) $stmtTicket->fetchColumn();

            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($linkedDocId, 1002, false),
                'Staff TU Prodi TI (1002) harus tetap dapat mengakses dokumen terkait Tiket Permintaan Dosen JTIK.'
            );
        } finally {
            if ($ticketIds !== []) {
                $in = implode(',', array_map('intval', $ticketIds));
                $this->db->exec("DELETE FROM permintaan_dosen WHERE id IN ({$in})");
            }
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }

    /**
     * Checklist #5:
     * Dokumen hasil Pengalihan ke Staff TU hanya dapat diakses detail, pratinjau, unduh, dan aksinya
     * oleh satu tingkat Staff TU yang berwenang sesuai Subjek Pemohon, dan mengembalikan 403 bagi tingkat lainnya.
     */
    public function testRedirectedDocumentsEnforceExclusiveSingleLevelAuthorizationAcrossAllEndpoints(): void {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $docIds = [];
        $typeIds = [];

        try {
            $dosenDirectTypeId = $this->insertTempDocType([
                'name'             => "Surat Langsung Dosen T03 {$suffix}",
                'code'             => "T03-DSN-{$suffix}",
                'category'         => 'langsung_dosen',
                'review_scope'     => 'dosen',
                'academic_unit_id' => 1,
            ]);
            $typeIds = [$dosenDirectTypeId];

            // A. Mahasiswa Prodi TI (unit 2) -> dialihkan ke Staff TU -> eksklusif Staff TU Prodi TI (1002), 403 bagi Jurusan (1001, 912)
            $mhsRedirectDocId = $this->insertTempDocument([
                'document_type_id'           => $dosenDirectTypeId,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
            ]);
            // B. Dosen (unit 2 / Prodi TI) -> dialihkan ke Staff TU -> eksklusif Staff TU Jurusan JTIK (1001, 912), 403 bagi Prodi TI (1002)
            $dosenRedirectDocId = $this->insertTempDocument([
                'document_type_id'           => $dosenDirectTypeId,
                'created_by'                 => 3,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 3,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'langsung_dosen',
                'status'                     => 'waiting_signature',
            ]);
            $docIds = [$mhsRedirectDocId, $dosenRedirectDocId];

            $this->assertTrue($this->dosenDashboardModel->forwardToStaffTu($mhsRedirectDocId, 3, 'Alihkan mhs'), 'forwardToStaffTu mhs harus berhasil.');
            $this->assertTrue($this->dosenDashboardModel->forwardToStaffTu($dosenRedirectDocId, 4, 'Alihkan dosen'), 'forwardToStaffTu dosen harus berhasil.');

            // Staff TU Jurusan (1001) harus ditolak 403 pada dokumen pengalihan Mahasiswa
            foreach (['detail', 'apiDetail', 'preview', 'download'] as $ep) {
                $res = $this->callStaffQueueEndpoint($ep, 1001, $mhsRedirectDocId);
                $this->assertTrue($res['code'] === 403, "{$ep}() harus 403 bagi Staff Jurusan (1001) untuk pengalihan Mahasiswa, dapat {$res['code']}");
            }
            foreach (['forward', 'reject', 'changeRoute', 'uploadRevision'] as $act) {
                $res = $this->callStaffActionEndpoint($act, 1001, $mhsRedirectDocId, true);
                $this->assertTrue($res['code'] === 403, "{$act}() harus 403 bagi Staff Jurusan (1001) untuk pengalihan Mahasiswa, dapat {$res['code']}");
            }
            $this->assertTrue(
                $this->callStaffQueueEndpoint('apiDetail', 1002, $mhsRedirectDocId)['code'] === 200,
                'Staff TU Prodi TI (1002) harus dapat membuka apiDetail dokumen pengalihan Mahasiswa.'
            );

            // Staff TU Prodi TI (1002) harus ditolak 403 pada dokumen pengalihan Dosen (meski unit dosen = 2)
            foreach (['detail', 'apiDetail', 'preview', 'download'] as $ep) {
                $res = $this->callStaffQueueEndpoint($ep, 1002, $dosenRedirectDocId);
                $this->assertTrue($res['code'] === 403, "{$ep}() harus 403 bagi Staff Prodi (1002) untuk pengalihan Dosen, dapat {$res['code']}");
            }
            foreach (['forward', 'reject', 'changeRoute', 'uploadRevision'] as $act) {
                $res = $this->callStaffActionEndpoint($act, 1002, $dosenRedirectDocId, true);
                $this->assertTrue($res['code'] === 403, "{$act}() harus 403 bagi Staff Prodi (1002) untuk pengalihan Dosen, dapat {$res['code']}");
            }
            $this->assertTrue(
                $this->callStaffQueueEndpoint('apiDetail', 1001, $dosenRedirectDocId)['code'] === 200,
                'Staff TU Jurusan JTIK (1001) harus dapat membuka apiDetail dokumen pengalihan Dosen.'
            );
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
            $this->deleteTempDocTypes($typeIds);
        }
    }
}
