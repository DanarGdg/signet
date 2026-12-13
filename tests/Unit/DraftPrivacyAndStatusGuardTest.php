<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian privasi dokumen berstatus draft (Temuan 1 E2E 2026-12-13):
 * - Dokumen berstatus draft bersifat privat eksklusif bagi Pembuat Dokumen (created_by).
 * - Staff TU non-pembuat (prodi & jurusan), Dosen, dan Master Admin ditolak 403 pada
 *   detail antrean, apiDetail, pratinjau, dan unduh berkas.
 * - Pemetaan status detail Mahasiswa mengembalikan 'draft' (bukan 'submitted') dan
 *   DocumentWorkflow::forwardByStaff() menolak dokumen berstatus draft.
 */
class DraftPrivacyAndStatusGuardTest {
    private PDO $db;
    private Document $documentModel;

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
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStaffCannotAccessMahasiswaDraftWhileCreatorRetainsOwnDraftAccess',
            'testDraftPreviewDownloadAndQueueEndpointsReturn403ForNonCreators',
            'testDraftStatusMappingAndForwardByStaffGuard',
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

    /**
     * Menyisipkan dokumen sementara berstatus draft beserta versi berkasnya.
     *
     * @param array{
     *     created_by:int,
     *     applicant_user_id:int,
     *     title?:string,
     *     subject?:string,
     *     document_type_id?:int,
     *     applicant_type?:string,
     *     applicant_academic_unit_id?:int,
     *     file_path?:string
     * } $attrs
     */
    private function insertTempDraftDocument(array $attrs): int {
        $code = 'DFT-TEST-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id,
                created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path
            ) VALUES (
                :code, :title, :subject, :doc_type_id,
                :created_by, :applicant_type, :applicant_user_id, :unit_id,
                'pejabat', 'draft', 0, :file_path
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $code,
            'title'             => $attrs['title'] ?? 'Uji Privasi Draf',
            'subject'           => $attrs['subject'] ?? 'Draf belum dikirim',
            'doc_type_id'       => $attrs['document_type_id'] ?? 2,
            'created_by'        => $attrs['created_by'],
            'applicant_type'    => $attrs['applicant_type'] ?? 'mahasiswa',
            'applicant_user_id' => $attrs['applicant_user_id'],
            'unit_id'           => $attrs['applicant_academic_unit_id'] ?? 2,
            'file_path'         => $attrs['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
        ]);
        $docId = (int) $stmt->fetchColumn();

        $ver = $this->db->prepare("
            INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final)
            VALUES (:doc_id, 1, :file_path, 3128, :uploaded_by, 'Draf uji privasi', 0)
        ");
        $ver->execute([
            'doc_id'      => $docId,
            'file_path'   => $attrs['file_path'] ?? 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            'uploaded_by' => $attrs['created_by'],
        ]);

        return $docId;
    }

    /**
     * @return array{code:int, body:string, json:array<string,mixed>|null}
     */
    private function callQueueEndpointAsUser(string $method, int $userId, string $role, int $docId): array {
        $phpBody = <<<PHP
\$userModel = new \\App\\Models\\User();
\$u = \$userModel->find({$userId});
\\App\\Helpers\\Session::set('user_id', {$userId});
\\App\\Helpers\\Session::set('role', '{$role}');
\\App\\Helpers\\Session::set('user', \$u);
\$_SERVER['REQUEST_METHOD'] = 'GET';
register_shutdown_function(function () {
    \$code = http_response_code();
    fwrite(STDERR, "\\n__SIGNET_HTTP_CODE__=" . (is_int(\$code) ? \$code : 200) . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->{$method}(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP;
        $res = IsolatedPhpRunner::run($phpBody, '.tmp_draft_priv_');
        if ($res['code'] !== 0) {
            throw new RuntimeException("Isolated runner gagal ({$method}, user {$userId}): {$res['stderr']} {$res['stdout']}");
        }
        $httpCode = 0;
        if (preg_match('/__SIGNET_HTTP_CODE__=(\d+)/', (string) $res['stderr'], $m)) {
            $httpCode = (int) $m[1];
        }
        $body = (string) $res['stdout'];
        $json = json_decode(trim($body), true);
        return [
            'code' => $httpCode,
            'body' => $body,
            'json' => is_array($json) ? $json : null,
        ];
    }

    public function testStaffCannotAccessMahasiswaDraftWhileCreatorRetainsOwnDraftAccess(): void {
        $docIds = [];
        try {
            $mhsDraftId = $this->insertTempDraftDocument([
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
            ]);
            $docIds[] = $mhsDraftId;

            $staffDraftId = $this->insertTempDraftDocument([
                'created_by'                 => 2,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
            ]);
            $docIds[] = $staffDraftId;

            // Staff TU Prodi (2) dan Staff TU Jurusan (1001) tidak boleh mengakses draf milik Mahasiswa (1)
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsDraftId, 2, true),
                'Staff TU Prodi (2) harus ditolak pada draf milik Mahasiswa (enforceQueueScope=true).'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsDraftId, 2, false),
                'Staff TU Prodi (2) harus ditolak pada draf milik Mahasiswa (enforceQueueScope=false).'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($mhsDraftId, 1001, false),
                'Staff TU Jurusan (1001) harus ditolak pada draf milik Mahasiswa.'
            );

            // Staff TU pembuat (2) tetap boleh mengakses draf buatannya sendiri, sementara rekan Staff TU (1001) ditolak
            $this->assertTrue(
                $this->documentModel->staffCanAccessDocument($staffDraftId, 2, false),
                'Staff TU pembuat (2) harus tetap dapat mengakses draf buatannya sendiri.'
            );
            $this->assertTrue(
                !$this->documentModel->staffCanAccessDocument($staffDraftId, 1001, false),
                'Staff TU non-pembuat (1001) tidak boleh mengakses draf buatan Staff TU lain.'
            );
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
        }
    }

    public function testDraftPreviewDownloadAndQueueEndpointsReturn403ForNonCreators(): void {
        $docIds = [];
        try {
            $mhsDraftId = $this->insertTempDraftDocument([
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
            ]);
            $docIds[] = $mhsDraftId;

            // Staff TU Prodi TI (2), Dosen (3), dan Master Admin (900) harus mendapat 403 di detail, apiDetail, preview, dan download
            foreach ([[2, 'staff_tu'], [3, 'dosen'], [900, 'master_admin']] as [$uid, $role]) {
                foreach (['detail', 'apiDetail', 'preview', 'download'] as $ep) {
                    $res = $this->callQueueEndpointAsUser($ep, $uid, $role, $mhsDraftId);
                    $this->assertTrue(
                        $res['code'] === 403,
                        "Role {$role} ({$uid}) pada {$ep}() draf Mahasiswa harus HTTP 403, dapat {$res['code']}"
                    );
                }
            }

            // Pembuat dokumen (Mahasiswa 1) tetap dapat membuka pratinjau PDF draf miliknya sendiri
            $ownerPrev = $this->callQueueEndpointAsUser('preview', 1, 'mahasiswa', $mhsDraftId);
            $this->assertTrue(
                $ownerPrev['code'] === 200 && str_starts_with($ownerPrev['body'], '%PDF-'),
                "Pemilik draf (Mahasiswa 1) harus tetap menerima HTTP 200 PDF pada preview(), dapat {$ownerPrev['code']}"
            );
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
        }
    }

    public function testDraftStatusMappingAndForwardByStaffGuard(): void {
        $docIds = [];
        try {
            $mhsDraftId = $this->insertTempDraftDocument([
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
            ]);
            $docIds[] = $mhsDraftId;

            $detail = $this->documentModel->getDetailById($mhsDraftId, 1);
            $this->assertTrue(is_array($detail), 'getDetailById() harus mengembalikan data draf milik pembuatnya.');
            $this->assertTrue(
                ($detail['status'] ?? '') === 'draft',
                "getDetailById() harus memetakan status draft menjadi 'draft' (bukan 'submitted'), dapat: " . ($detail['status'] ?? 'null')
            );

            // Draf yang dibuat Staff TU atas nama Mahasiswa (1) tidak boleh terbaca oleh Mahasiswa sebelum dikirim
            $staffDraftId = $this->insertTempDraftDocument([
                'created_by'                 => 2,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
            ]);
            $docIds[] = $staffDraftId;
            $this->assertTrue(
                $this->documentModel->getDetailById($staffDraftId, 1) === null,
                'getDetailById() harus menolak draf milik Pembuat Dokumen lain walau applicant_user_id cocok.'
            );

            $threw = false;
            try {
                DocumentWorkflow::forwardByStaff($mhsDraftId, 2);
            } catch (RuntimeException $e) {
                $threw = str_contains($e->getMessage(), 'checking_staff');
            }
            $this->assertTrue($threw, 'DocumentWorkflow::forwardByStaff() harus menolak dokumen berstatus draft.');
        } finally {
            TestDbCleanup::deleteDocuments($this->db, $docIds);
        }
    }
}
