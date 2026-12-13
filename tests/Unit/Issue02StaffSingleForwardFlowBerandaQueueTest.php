<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Document;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/IsolatedPhpRunner.php';
require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Tiket 02:
 * Pengajuan Tunggal, Teruskan, FlowBuilder, Beranda & Antrean Staff TU.
 */
class Issue02StaffSingleForwardFlowBerandaQueueTest {
    private PDO $db;
    private Document $documentModel;
    /** @var string[] */
    private array $cleanupFiles = [];
    /** @var int[] */
    private array $cleanupDocIds = [];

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
            'testForwardRejectsClientInjectedStepsWithoutBypassingValidation',
            'testChangeRouteOnRunningDocumentRejectsOrphanSignatureMarkers',
            'testSingleSubmissionValidatePdfAndStoreRejectOrphanSignatureMarkers',
            'testStaffCreatorCanChangeRouteOwnSubmissionAndConfirmationCopyIsAccurate',
            'testPengalihanKeStaffTuWithFunctionalLecturerAndSingleTtdLoadsAndSavesCleanly',
            'testWithdrawnDocumentShowsDitarikBadgeWithoutChangeRouteButton',
            'testFlowBuilderJsResetDeduplicationKaprodiPriorityDuplicateStructuralAndSingleTtd',
            'testSingleSubmissionResubmitPreservesRoleLabelMarkerAndValidatesActiveDocType',
            'testSingleSubmissionIdempotencyCleanupOldInputPrefillAndClientValidationContracts',
            'testBerandaStaffCountsMyInProcessLinksToPengajuanSayaAndRemovesDirectBadge',
            'testQueueAjaxSyncCoalesceJoinAndSemesterClassDisplay',
            'testPengajuanSayaDetailShowsApproverNameProdiAndDynamicPageCount',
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

    private function cleanup(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $msg): void {
        if ($expected !== $actual) {
            throw new RuntimeException($msg . ' Expected: ' . json_encode($expected) . ', Actual: ' . json_encode($actual));
        }
    }

    /**
     * @param array<int, array{text:string, x:int, y:int}> $items
     */
    private function createStoredPdf(array $items, string $prefix = 'issue02_'): string {
        $streamLines = [];
        foreach ($items as $item) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $item['text']);
            $x = (int) $item['x'];
            $y = (int) $item['y'];
            $streamLines[] = "BT\n/F1 12 Tf\n{$x} {$y} Td\n({$escaped}) Tj\nET";
        }
        $stream = implode("\n", $streamLines) . "\n";
        $len = strlen($stream);
        $pdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}endstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 6\n"
            . "0000000000 65535 f \n"
            . "0000000009 00000 n \n"
            . "0000000058 00000 n \n"
            . "0000000115 00000 n \n"
            . "0000000241 00000 n \n"
            . "0000000350 00000 n \n"
            . "trailer << /Size 6 /Root 1 0 R >>\n"
            . "startxref\n{$xrefPos}\n%%EOF\n";

        $relDir = 'storage/uploads/documents';
        $absDir = BASE_PATH . '/' . $relDir;
        if (!is_dir($absDir)) {
            mkdir($absDir, 0755, true);
        }
        $fileName = $prefix . bin2hex(random_bytes(6)) . '.pdf';
        $absPath = $absDir . '/' . $fileName;
        file_put_contents($absPath, $pdf);
        $this->cleanupFiles[] = $absPath;

        return $relDir . '/' . $fileName;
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
                :route_type, :status, :current_step, :file_path, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'              => $attrs['code'] ?? ('I02-' . strtoupper(bin2hex(random_bytes(4)))),
            'title'             => $attrs['title'] ?? 'Dokumen Uji Issue 02',
            'subject'           => $attrs['subject'] ?? 'Subjek Uji Issue 02',
            'doc_type_id'       => $attrs['document_type_id'] ?? 2,
            'created_by'        => $attrs['created_by'] ?? 1,
            'applicant_type'    => $attrs['applicant_type'] ?? 'mahasiswa',
            'applicant_user_id' => $attrs['applicant_user_id'] ?? 1,
            'applicant_unit_id' => array_key_exists('applicant_academic_unit_id', $attrs) ? $attrs['applicant_academic_unit_id'] : 2,
            'route_type'        => $attrs['route_type'] ?? 'pejabat',
            'status'            => $attrs['status'] ?? 'checking_staff',
            'current_step'      => $attrs['current_step'] ?? 0,
            'file_path'         => $attrs['file_path'] ?? 'storage/uploads/documents/dummy.pdf',
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->cleanupDocIds[] = $id;
        return $id;
    }

    private function insertStep(
        int $docId,
        int $order,
        ?int $approverUserId,
        string $roleType,
        string $roleLabel,
        string $actionType,
        string $status = 'pending',
        ?string $signatureMarker = null
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at
            ) VALUES (
                :doc_id, :order, :approver_uid, :role_type, :role_label, :action_type, :marker, :status, NOW()
            )
        ");
        $stmt->execute([
            'doc_id'       => $docId,
            'order'        => $order,
            'approver_uid' => $approverUserId,
            'role_type'    => $roleType,
            'role_label'   => $roleLabel,
            'action_type'  => $actionType,
            'marker'       => $signatureMarker,
            'status'       => $status,
        ]);
    }

    public function testForwardRejectsClientInjectedStepsWithoutBypassingValidation(): void {
        $relPdf = $this->createStoredPdf([
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 100],
        ]);
        $docId = $this->insertTempDocument([
            'status'    => 'checking_staff',
            'file_path' => $relPdf,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', null);
        $this->insertStep($docId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');

        // Suntikkan langkah dengan dosen lintas jurusan (user 921 = JTM) via payload steps pada /forward
        $maliciousSteps = json_encode([[
            'step_order'       => 1,
            'approver_user_id' => 921,
            'role_type'        => 'penandatangan',
            'role_label'       => 'Kajur',
            'action_type'      => 'sign',
            'signature_marker' => '{{ttd_1}}',
        ]]);
        $stepsExport = var_export($maliciousSteps, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'eligibility_criteria' => ['template_format', 'applicant_data', 'system_markers'],
    'steps' => {$stepsExport},
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->forward(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_i02_fwd_inject_');

        $json = json_decode(trim($res['stdout']), true);
        $this->assertTrue(is_array($json), 'Respons forward harus JSON valid. Out: ' . $res['stdout']);
        $this->assertSame(false, $json['success'] ?? null, 'forward() harus menolak payload steps yang disuntikkan klien.');

        // Pastikan approver di DB tetap user 3 (tidak diganti menjadi 921) dan status masih checking_staff
        $stmt = $this->db->prepare("SELECT approver_user_id FROM document_approval_steps WHERE document_id = :id AND step_order = 1");
        $stmt->execute(['id' => $docId]);
        $this->assertSame(3, (int) $stmt->fetchColumn(), 'Approver langkah 1 tidak boleh berubah akibat injeksi steps.');
    }

    public function testChangeRouteOnRunningDocumentRejectsOrphanSignatureMarkers(): void {
        // PDF memiliki 2 slot tanda tangan {{ttd_1}} dan {{ttd_2}}
        $relPdf = $this->createStoredPdf([
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 100],
        ]);
        $docId = $this->insertTempDocument([
            'status'       => 'waiting_signature',
            'current_step' => 1,
            'file_path'    => $relPdf,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', null);
        $this->insertStep($docId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');
        $this->insertStep($docId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_2}}');

        // Ubah alur menjadi hanya 1 penandatangan -> menyisakan {{ttd_2}} yatim pada dokumen waiting_signature
        $oneSignerSteps = json_encode([[
            'step_order'       => 1,
            'role_label'       => 'Kajur',
            'verifier_id'      => 4,
            'action_type'      => 'sign',
            'signature_marker' => '{{ttd_1}}',
        ]]);
        $stepsExport = var_export($oneSignerSteps, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'route_change_reason' => 'Kurangi menjadi 1 penandatangan',
    'steps' => {$stepsExport},
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_i02_cr_orphan_');

        $json = json_decode(trim($res['stdout']), true);
        $this->assertTrue(is_array($json), 'Respons changeRoute harus JSON valid. Out: ' . $res['stdout']);
        $this->assertSame(false, $json['success'] ?? null, 'changeRoute pada dokumen waiting_signature harus menolak penanda {{ttd_2}} yatim (ADR-0016).');
        $this->assertTrue(
            str_contains(strtolower((string) ($json['message'] ?? '')), 'yatim')
            || str_contains((string) ($json['message'] ?? ''), '{{ttd_2}}'),
            'Pesan galat harus menyebut penanda yatim {{ttd_2}}. Actual: ' . ($json['message'] ?? '')
        );
    }

    public function testSingleSubmissionValidatePdfAndStoreRejectOrphanSignatureMarkers(): void {
        $relPdf = $this->createStoredPdf([
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 100],
        ]);
        $absPdf = BASE_PATH . '/' . $relPdf;
        $pdfExport = var_export($absPdf, true);
        $routeSteps = json_encode([[
            'position_id'      => 2,
            'action'           => 'sign',
            'signature_marker' => '{{ttd_1}}',
        ]]);
        $routeExport = var_export($routeSteps, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'document_type_id' => 2,
    'route_steps' => {$routeExport},
];
\$_FILES = [
    'document' => [
        'name' => 'orphan_single.pdf',
        'type' => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error' => UPLOAD_ERR_OK,
        'size' => filesize({$pdfExport}),
    ],
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\SubmissionController();
\$c->validatePdf(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i02_valpdf_orphan_');

        $json = json_decode(trim($res['stdout']), true);
        $this->assertTrue(is_array($json), 'Respons validatePdf harus JSON valid. Out: ' . $res['stdout']);
        $this->assertSame(false, $json['verified'] ?? null, 'validatePdf() harus menolak PDF dengan {{ttd_2}} yatim (ADR-0016). Out: ' . $res['stdout']);
        $this->assertTrue(
            str_contains((string) ($json['error'] ?? ''), '{{ttd_2}}')
            || str_contains(strtolower((string) ($json['error'] ?? '')), 'yatim'),
            'Error validatePdf harus menyebut penanda yatim {{ttd_2}}. Actual: ' . ($json['error'] ?? '')
        );
    }

    public function testStaffCreatorCanChangeRouteOwnSubmissionAndConfirmationCopyIsAccurate(): void {
        // 1. Staff TU pembuat (user 1002) tetap bisa Ubah Alur dokumen Pengajuan Saya miliknya sendiri yang berstatus in_verification
        $relPdf = $this->createStoredPdf([
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 100],
        ]);
        // Dokumen milik Staff TU Prodi TI (1002) dengan jenis dokumen jurusan (document_type_id = 1, review_scope = jurusan)
        $ownDocId = $this->insertTempDocument([
            'document_type_id' => 1,
            'created_by'       => 1002,
            'status'           => 'in_verification',
            'current_step'     => 1,
            'file_path'        => $relPdf,
        ]);
        $this->insertStep($ownDocId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', null);
        $this->insertStep($ownDocId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_1}}');

        $validSteps = json_encode([[
            'step_order'       => 1,
            'role_label'       => 'Kajur',
            'verifier_id'      => 4,
            'action_type'      => 'sign',
            'signature_marker' => '{{ttd_1}}',
        ]]);
        $stepsExport = var_export($validSteps, true);

        $resOwn = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'route_change_reason' => 'Sesuaikan alur pengajuan saya',
    'steps' => {$stepsExport},
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$ownDocId}');
PHP, '.tmp_i02_own_cr_');

        $jsonOwn = json_decode(trim($resOwn['stdout']), true);
        $this->assertTrue(is_array($jsonOwn) && ($jsonOwn['success'] ?? false) === true, 'Staff TU harus tetap diizinkan Ubah Alur dokumen Pengajuan Saya miliknya sendiri. Out: ' . $resOwn['stdout']);

        // 2. Staff TU lain (user 1001 = Staff TU Jurusan) mencoba Ubah Alur dokumen prodi milik pembuat lain (created_by = 1) -> ditolak 403 (ADR-0018)
        $prodiDocId = $this->insertTempDocument([
            'document_type_id' => 2, // review_scope = prodi
            'created_by'       => 1,
            'status'           => 'checking_staff',
            'current_step'     => 0,
            'file_path'        => $relPdf,
        ]);
        $this->insertStep($prodiDocId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', null);
        $this->insertStep($prodiDocId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');

        $resOther = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'route_change_reason' => 'Coba lintas lingkup',
    'steps' => {$stepsExport},
];
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$prodiDocId}');
PHP, '.tmp_i02_other_cr_');

        $jsonOther = json_decode(trim($resOther['stdout']), true);
        $this->assertTrue(is_array($jsonOther) && ($jsonOther['success'] ?? true) === false, 'Akses antrean dokumen milik pembuat lain di luar lingkup harus ditolak 403 (ADR-0018). Out: ' . $resOther['stdout']);

        // 3. Teks modal konfirmasi pengajuan tunggal tidak lagi menyatakan alur tidak dapat diubah
        $createView = (string) file_get_contents(BASE_PATH . '/app/Views/staff/submissions/create.php');
        $this->assertTrue(
            !str_contains($createView, 'tidak dapat diubah'),
            'Teks modal konfirmasi pengajuan tunggal tidak boleh menyatakan alur/dokumen tidak dapat diubah.'
        );
    }

    public function testPengalihanKeStaffTuWithFunctionalLecturerAndSingleTtdLoadsAndSavesCleanly(): void {
        // Dokumen Pengajuan Langsung ke Dosen (ACC-TA) yang dialihkan ke Staff TU (ADR-0014 & ADR-0021) dengan {{ttd}} tunggal
        $relPdf = $this->createStoredPdf([
            ['text' => '{{ttd}}', 'x' => 100, 'y' => 520],
        ]);
        $accTaId = (int) $this->db->query("SELECT id FROM document_types WHERE code = 'ACC-TA' LIMIT 1")->fetchColumn();
        $this->assertTrue($accTaId > 0, 'Jenis dokumen ACC-TA harus tersedia di database.');
        $docId = $this->insertTempDocument([
            'document_type_id'           => $accTaId,
            'applicant_academic_unit_id' => 2,
            'route_type'                 => 'pejabat',
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relPdf,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', null);

        // Simpan Ubah Alur dengan langkah dosen fungsional ("Dosen Pembimbing") dan slot {{ttd}} tunggal
        $stepsPayload = json_encode([[
            'step_order'       => 1,
            'role_label'       => 'Dosen Pembimbing',
            'verifier_id'      => 5, // Dr. Budi Santoso (Dosen aktif JTIK)
            'action_type'      => 'sign',
            'signature_marker' => '{{ttd}}',
        ]]);
        $stepsExport = var_export($stepsPayload, true);

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'route_change_reason' => 'Tetapkan dosen fungsional pada dokumen pengalihan',
    'steps' => {$stepsExport},
];
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_i02_pengalihan_cr_');

        $json = json_decode(trim($res['stdout']), true);
        $this->assertTrue(
            is_array($json) && ($json['success'] ?? false) === true,
            'Ubah Alur pada dokumen Pengalihan ke Staff TU (Dosen Pembimbing + {{ttd}}) harus berhasil disimpan. Out: ' . $res['stdout']
        );

        // Pastikan langkah tersimpan dengan verifier_id = 5, role_label dinormalisasi menjadi 'Dosen' (ADR-0016 §4), dan signature_marker = {{ttd}}
        $stmt = $this->db->prepare("SELECT approver_user_id, role_label, signature_marker FROM document_approval_steps WHERE document_id = :id AND step_order = 1");
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(5, (int) ($row['approver_user_id'] ?? 0), 'Approver harus dosen fungsional user 5.');
        $this->assertSame('Dosen', (string) ($row['role_label'] ?? ''), 'Peran fungsional dosen harus dinormalisasi menjadi "Dosen" sesuai ADR-0016 §4.');
        $this->assertSame('{{ttd}}', (string) ($row['signature_marker'] ?? ''), 'Slot penanda harus {{ttd}}.');
    }

    public function testWithdrawnDocumentShowsDitarikBadgeWithoutChangeRouteButton(): void {
        $relPdf = $this->createStoredPdf([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
        ]);
        $docId = $this->insertTempDocument([
            'created_by' => 1002,
            'status'     => 'withdrawn',
            'file_path'  => $relPdf,
        ]);
        $this->insertStep($docId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'name' => 'Staff TI', 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_i02_withdrawn_detail_');

        $html = $res['stdout'];
        $this->assertTrue(str_contains($html, 'badge-status-detail withdrawn'), 'Status badge withdrawn harus dirender.');
        $this->assertTrue(str_contains($html, '>Ditarik<'), 'Dokumen withdrawn harus tampil dengan label "Ditarik".');
        $this->assertTrue(!str_contains($html, 'btn-ubah-alur-figma'), 'Dokumen withdrawn tidak boleh menampilkan tombol Ubah Alur.');
    }

    public function testFlowBuilderJsResetDeduplicationKaprodiPriorityDuplicateStructuralAndSingleTtd(): void {
        $detailSrc = (string) file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php');
        $this->assertTrue(
            str_contains($detailSrc, 'hasDuplicateStructuralPosition'),
            'FlowBuilder harus memiliki validasi klien anti-duplikasi jabatan struktural (hasDuplicateStructuralPosition).'
        );
        $this->assertTrue(
            str_contains($detailSrc, "'withdrawn'") && str_contains($detailSrc, "'Ditarik'"),
            'detail.php harus memetakan status withdrawn ke label Ditarik.'
        );

        // Ekstrak class FlowBuilder dan uji perilaku resetToDefault, Kaprodi priority, duplicate structural, dan {{ttd}} tunggal di Node
        $startPos = strpos($detailSrc, 'class FlowBuilder {');
        $endPos = strpos($detailSrc, '// Instansiasi FlowBuilder');
        $this->assertTrue($startPos !== false && $endPos !== false, 'Class FlowBuilder harus ditemukan di detail.php.');
        $classCode = substr($detailSrc, $startPos, $endPos - $startPos);

        $nodeScript = <<<JS
const escapeHtml = s => String(s ?? '');
const documentAcademicUnitId = 2;
const canStaffHandleDocument = true;
const initialStepsData = [
    { id: 10, step_order: 1, role_label: 'Kaprodi', position_id: 101, academic_unit_id: 2, verifier_id: 3, verifier_name: 'Kaprodi TI', action_type: 'verify', raw_status: 'approved', status: 'approved' },
    { id: 11, step_order: 2, role_label: 'Kajur', position_id: 100, academic_unit_id: 1, verifier_id: 4, verifier_name: 'Kajur JTIK', action_type: 'sign', signature_marker: '{{ttd_1}}', raw_status: 'pending', status: 'pending' }
];
const defaultStepsData = [
    { step_order: 1, role_label: 'Kaprodi', verifier_id: 99, verifier_name: 'Kaprodi Lain', action_type: 'verify' },
    { step_order: 2, role_label: 'Kajur', verifier_id: 4, verifier_name: 'Kajur JTIK', action_type: 'sign', signature_marker: '{{ttd_1}}' }
];
const positionsData = [
    { position_id: 102, name: 'Kaprodi', academic_unit_id: 3, unit_type: 'prodi', unit_code: 'TMD', verifier_id: 99, verifier_name: 'Kaprodi TMD', is_functional: false },
    { position_id: 101, name: 'Kaprodi', academic_unit_id: 2, unit_type: 'prodi', unit_code: 'TI', verifier_id: 3, verifier_name: 'Kaprodi TI', is_functional: false },
    { position_id: 100, name: 'Kajur', academic_unit_id: 1, unit_type: 'jurusan', unit_code: 'JTIK', verifier_id: 4, verifier_name: 'Kajur JTIK', is_functional: false },
    { position_id: null, name: 'Dosen', academic_unit_id: null, unit_type: null, unit_code: '', verifier_id: null, verifier_name: '', is_functional: true }
];
const lecturersData = [{ user_id: 5, name: 'Dr. Budi' }];
const pdfSignatureMarkersData = ['{{ttd_1}}'];
const hiddenPdfSignatureMarkersData = [];
const hasScannedPdfFileData = true;
const isSysLainnyaData = false;
const document = { getElementById: () => null };

{$classCode}

// 1. resetToDefault tidak menduplikasi langkah yang sudah approved (Kaprodi)
const fb1 = new FlowBuilder();
fb1.resetToDefault();
if (fb1.steps.length !== 2) {
    throw new Error('resetToDefault menduplikasi langkah approved: length=' + fb1.steps.length);
}
if (fb1.steps.filter(s => s.position_id === 101).length !== 1) {
    throw new Error('Kaprodi TI muncul lebih dari sekali setelah resetToDefault');
}

// 2. Prioritas unit dokumen saat mencocokkan Kaprodi (bukan Kaprodi unit 3 walau verifier_id default=99)
const fb2 = new FlowBuilder();
fb2.steps = [];
fb2.loadFromServerSteps([]);
fb2.resetToDefault();
const kapStep = fb2.steps.find(s => (s.role_label || '').toLowerCase().includes('kaprodi'));
if (!kapStep || Number(kapStep.academic_unit_id) !== 2) {
    throw new Error('resetToDefault harus memprioritaskan Kaprodi unit dokumen (2), dapat: ' + JSON.stringify(kapStep));
}

// 3. Validasi klien menolak jabatan struktural ganda
fb2.steps.push({ ...fb2.steps[0], id: null, is_locked: false, status: 'pending' });
const vDup = fb2.getValidationState();
if (vDup.isRouteValid !== false || !vDup.hasDuplicateStructuralPosition) {
    throw new Error('Validasi klien harus menolak jabatan struktural ganda: ' + JSON.stringify(vDup));
}

// 4. Dokumen pengalihan dengan {{ttd}} tunggal tidak gagal dengan {{ttd_1}}
const fb3 = new FlowBuilder();
fb3.pdfSignatureMarkers = ['{{ttd}}'];
fb3.hasScannedPdfFile = true;
fb3.defaultSteps = [];
fb3.loadFromServerSteps([]);
const signStep = fb3.steps.find(s => s.action_type === 'sign');
if (!signStep || signStep.signature_marker !== '{{ttd}}') {
    throw new Error('Dokumen {{ttd}} tunggal harus mendapat slot {{ttd}}, dapat: ' + JSON.stringify(signStep));
}
const vSingle = fb3.getValidationState();
if (!vSingle.isRouteValid) {
    throw new Error('Dokumen {{ttd}} tunggal harus valid di FlowBuilder: ' + JSON.stringify(vSingle));
}

console.log('NODE_FLOWBUILDER_OK');
JS;
        $tmpJs = sys_get_temp_dir() . '/issue02_fb_' . bin2hex(random_bytes(4)) . '.js';
        file_put_contents($tmpJs, $nodeScript);
        $this->cleanupFiles[] = $tmpJs;
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $code);
        $this->assertTrue(
            $code === 0 && str_contains(implode("\n", $out), 'NODE_FLOWBUILDER_OK'),
            'Pengujian JS FlowBuilder gagal: ' . implode("\n", $out)
        );
    }

    public function testSingleSubmissionResubmitPreservesRoleLabelMarkerAndValidatesActiveDocType(): void {
        $relPdf = $this->createStoredPdf([
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 100],
        ]);
        $docId = $this->insertTempDocument([
            'document_type_id' => 2,
            'created_by'       => 1002,
            'status'           => 'withdrawn',
            'file_path'        => $relPdf,
        ]);
        $this->insertStep($docId, 1, 5, 'verifikator', 'Dosen', 'verify', 'pending', null);
        $this->insertStep($docId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_1}}');

        $model = new \App\Models\StaffSubmission();
        $source = $model->findResubmissionSource($docId, 1002);
        $this->assertTrue($source !== null, 'findResubmissionSource harus menemukan dokumen withdrawn milik Staff TU.');
        $steps = $source['route_steps'] ?? [];
        $this->assertSame(2, count($steps), 'Harus ada 2 langkah pada resubmission source.');
        $this->assertSame('Dosen', $steps[0]['role_label'] ?? null, 'Pengajuan ulang harus mempertahankan role_label langkah 1.');
        $this->assertSame('Kajur', $steps[1]['role_label'] ?? null, 'Pengajuan ulang harus mempertahankan role_label langkah 2.');
        $this->assertSame('{{ttd_1}}', $steps[1]['signature_marker'] ?? null, 'Pengajuan ulang harus mempertahankan signature_marker langkah sign.');

        // Render create() untuk Staff TU Jurusan (user 1001) -> unit_type jurusan harus tampil "Jurusan ..." di Pratinjau Alur
        $resJur = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1001);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1001, 'name' => 'Staff JTIK', 'role' => 'staff_tu', 'academic_unit_id' => 1]);
\$c = new \\App\\Controllers\\Staff\\SubmissionController();
\$c->create(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i02_sub_jur_');

        $this->assertTrue(
            str_contains($resJur['stdout'], 'Sesuai pengaturan Jurusan'),
            'Pratinjau Alur Staff TU Jurusan harus menampilkan label "Jurusan", bukan "Prodi".'
        );
    }

    public function testSingleSubmissionIdempotencyCleanupOldInputPrefillAndClientValidationContracts(): void {
        $controllerSrc = (string) file_get_contents(BASE_PATH . '/app/Controllers/Staff/SubmissionController.php');
        $createSrc = (string) file_get_contents(BASE_PATH . '/app/Views/staff/submissions/create.php');
        $jsSrc = (string) file_get_contents(BASE_PATH . '/public/js/staff-submission.js');

        // 1. Duplikasi idempotensi di consume() menghapus berkas unggahan yatim
        $consumePos = strpos($controllerSrc, "SubmissionIdempotency::consume('staff'");
        $this->assertTrue($consumePos !== false, 'SubmissionIdempotency::consume harus ada di SubmissionController::store.');
        $consumeSnippet = substr($controllerSrc, $consumePos, 280);
        $this->assertTrue(
            str_contains($consumeSnippet, 'FileUpload::deleteStoredFile'),
            'Duplikasi idempotensi pada store() harus menghapus berkas unggahan yatim sebelum redirect.'
        );

        // 2. Kegagalan simpan DB tetap menyimpan old_input
        $failPos = strrpos($controllerSrc, 'if ($result === null)');
        $this->assertTrue($failPos !== false, 'Cabang kegagalan simpan DB harus ada di SubmissionController::store.');
        $failSnippet = substr($controllerSrc, $failPos, 420);
        $this->assertTrue(
            str_contains($failSnippet, "Session::set('old_input'"),
            'Kegagalan simpan DB pada store() harus menjaga old_input agar isian pengguna tidak hilang.'
        );

        // 3. Uji runtime pemulihan formulir saat validasi berkas gagal (mengabaikan legacy prefilled_file_path & menjaga old_input)
        $tmpTxt = sys_get_temp_dir() . '/issue02_invalid_upload_' . bin2hex(random_bytes(4)) . '.txt';
        file_put_contents($tmpTxt, 'bukan berkas pdf');
        $this->cleanupFiles[] = $tmpTxt;
        $tmpTxtExport = var_export($tmpTxt, true);

        $recoveryRes = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'name' => 'Staff TI', 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$token = \\App\\Helpers\\SubmissionIdempotency::issue('staff');
\$_POST = [
    'submission_token'    => \$token,
    'title'               => 'Judul Pemulihan Form Uji',
    'notes'               => 'Catatan tetap tersimpan',
    'subject_type'        => 'internal',
    'document_type_id'    => 2,
    'declaration'         => '1',
    'prefilled_file_path' => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
    'route_steps'         => json_encode([['position_id' => 2, 'action' => 'sign']]),
];
\$_FILES = [
    'document' => [
        'name'     => 'bukan_pdf.txt',
        'type'     => 'text/plain',
        'tmp_name' => {$tmpTxtExport},
        'error'    => UPLOAD_ERR_OK,
        'size'     => filesize({$tmpTxtExport}),
    ],
];
\$controller = new class extends \\App\\Controllers\\Staff\\SubmissionController {
    public string \$redirectedTo = '';
    public function redirect(string \$url): void {
        \$this->redirectedTo = \$url;
    }
};
\$controller->store(new \\Core\\Request(), new \\Core\\Response());
\$errors = \\App\\Helpers\\Session::get('form_errors') ?? [];
\$oldInput = \\App\\Helpers\\Session::get('old_input') ?? [];
ob_start();
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$controller->create(new \\Core\\Request(), new \\Core\\Response());
\$createHtml = (string) ob_get_clean();
echo json_encode([
    'redirect'          => \$controller->redirectedTo,
    'doc_error'         => \$errors['document'] ?? null,
    'old_title'         => \$oldInput['title'] ?? null,
    'has_prefilled_old' => array_key_exists('prefilled_file_path', \$oldInput),
    'html_has_title'    => str_contains(\$createHtml, 'Judul Pemulihan Form Uji'),
    'html_has_prefill'  => str_contains(\$createHtml, 'name="prefilled_file_path"'),
]);
PHP, '.tmp_i02_form_recovery_');

        $recoveryJson = json_decode(trim($recoveryRes['stdout']), true);
        $this->assertTrue(is_array($recoveryJson), 'Uji runtime pemulihan formulir harus menghasilkan JSON valid. Out: ' . $recoveryRes['stdout'] . ' Err: ' . $recoveryRes['stderr']);
        $this->assertTrue(
            str_contains((string) ($recoveryJson['redirect'] ?? ''), '/staff/submissions/create'),
            'store() harus mengarahkan kembali ke /staff/submissions/create saat validasi berkas gagal.'
        );
        $this->assertTrue(
            !empty($recoveryJson['doc_error']),
            'store() harus menetapkan errors[document] dan tidak mundur ke legacy prefilled_file_path.'
        );
        $this->assertSame('Judul Pemulihan Form Uji', $recoveryJson['old_title'] ?? null, 'old_input harus mempertahankan isian pengguna saat gagal validasi.');
        $this->assertSame(false, $recoveryJson['has_prefilled_old'] ?? null, 'old_input tidak boleh menyimpan prefilled_file_path.');
        $this->assertSame(true, $recoveryJson['html_has_title'] ?? null, 'Render ulang create() harus memulihkan nilai judul dari old_input.');
        $this->assertSame(false, $recoveryJson['html_has_prefill'] ?? null, 'create() tidak boleh merender input hidden prefilled_file_path.');

        // 4. Validasi klien memblokir submit saat pemindaian penanda belum lolos atau masih berjalan
        $validatePos = strpos($jsSrc, 'function validate()');
        $this->assertTrue($validatePos !== false, 'function validate() harus ada di staff-submission.js.');
        $validateSnippet = substr($jsSrc, $validatePos, 2600);
        $this->assertTrue(
            str_contains($validateSnippet, 'markerScanState.status'),
            'validate() di staff-submission.js harus memeriksa markerScanState.status untuk memblokir submit saat pemindaian belum lolos/masih berjalan.'
        );

        // 5. Timeline pratinjau menggunakan step.role_label jika tersedia
        $tlPos = strpos($jsSrc, 'function renderTimeline()');
        $this->assertTrue($tlPos !== false, 'function renderTimeline() harus ada di staff-submission.js.');
        $tlSnippet = substr($jsSrc, $tlPos, 1600);
        $this->assertTrue(
            str_contains($tlSnippet, 'step.role_label'),
            'renderTimeline() di staff-submission.js harus memprioritaskan step.role_label agar peran di linimasa pratinjau akurat.'
        );
    }

    public function testBerandaStaffCountsMyInProcessLinksToPengajuanSayaAndRemovesDirectBadge(): void {
        // Buat 1 dokumen Pengajuan Saya aktif milik user 1002 (Staff TI)
        $docId = $this->insertTempDocument([
            'created_by'       => 1002,
            'document_type_id' => 2,
            'status'           => 'in_verification',
            'current_step'     => 1,
        ]);
        $this->insertStep($docId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', null);

        $expectedMyInProcess = (new \App\Models\StaffSubmission())->countSubmissionsByStaff(1002, 'dalam_proses');

        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'name' => 'Staff TI', 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\BerandaController();
\$c->index(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_i02_beranda_');

        $html = $res['stdout'];
        $this->assertTrue(
            str_contains($html, '/staff/pengajuan-saya/dalam-proses'),
            'Kartu Pengajuan dalam Proses pada Beranda Staff TU harus mengarah ke /staff/pengajuan-saya/dalam-proses.'
        );
        $this->assertTrue(
            preg_match('/<a[^>]*href="[^"]*\/staff\/pengajuan-saya\/dalam-proses"[^>]*class="stat-card"[^>]*>.*?Pengajuan dalam Proses.*?>\s*' . $expectedMyInProcess . '\s*<\/span>/s', $html) === 1,
            "Kartu Pengajuan dalam Proses harus berupa tautan stat-card menuju /staff/pengajuan-saya/dalam-proses dengan hitungan Pengajuan Saya aktif ({$expectedMyInProcess})."
        );

        $berandaView = (string) file_get_contents(BASE_PATH . '/app/Views/staff/beranda/index.php');
        $this->assertTrue(
            !str_contains($berandaView, 'Langsung ke dosen'),
            'Badge mati langsung_dosen ("Langsung ke dosen") pada daftar pemeriksaan Beranda Staff TU harus dihapus.'
        );
    }

    public function testQueueAjaxSyncCoalesceJoinAndSemesterClassDisplay(): void {
        // 1. Join unit antrean memakai COALESCE sehingga dokumen dengan applicant_academic_unit_id NULL tetap ter-resolve prodi-nya
        $docId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => null,
            'status'                     => 'checking_staff',
            'current_step'               => 0,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', null);

        $queueRows = $this->documentModel->getStaffQueue(2, 'prodi', 'needs_review', null, null, 1002, 50, 0, 'newest');
        $matched = null;
        foreach ($queueRows as $r) {
            if ((int) ($r['id'] ?? 0) === $docId) {
                $matched = $r;
                break;
            }
        }
        $this->assertTrue($matched !== null, 'Dokumen dengan applicant_academic_unit_id NULL harus tetap muncul di getStaffQueue.');
        $this->assertTrue(
            !empty($matched['student_prodi']) && $matched['student_prodi'] !== '-',
            'Join unit antrean harus memakai COALESCE sehingga student_prodi terisi meski applicant_academic_unit_id NULL. Actual: ' . ($matched['student_prodi'] ?? 'null')
        );

        // 2. Kolom Semester & Kelas pada data-table.php dan staff-queue.js menampilkan semester dan kelas
        $dataTableSrc = (string) file_get_contents(BASE_PATH . '/app/Views/components/data-table.php');
        $queueJsSrc = (string) file_get_contents(BASE_PATH . '/public/js/staff-queue.js');

        $this->assertTrue(
            str_contains($dataTableSrc, 'student_semester'),
            'data-table.php harus menampilkan student_semester bersama kelas pada kolom Semester & Kelas.'
        );
        $this->assertTrue(
            str_contains($queueJsSrc, 'student_semester'),
            'staff-queue.js harus menampilkan student_semester bersama kelas pada kolom Semester & Kelas.'
        );

        // 3. AJAX antrean menyinkronkan URL browser (history.replaceState) dan tautan tab status (.staff-tab-item)
        $this->assertTrue(
            str_contains($queueJsSrc, 'history.replaceState'),
            'staff-queue.js harus menyinkronkan URL browser via history.replaceState saat filter/pencarian/pagination AJAX.'
        );
        $this->assertTrue(
            str_contains($queueJsSrc, 'syncQueueUrlAndTabLinks'),
            'staff-queue.js harus menyinkronkan tautan tab status (.staff-tab-item) saat filter/pencarian AJAX.'
        );
    }

    public function testPengajuanSayaDetailShowsApproverNameProdiAndDynamicPageCount(): void {
        // Buat PDF 2 halaman minimal untuk verifikasi penghitung halaman dinamis
        $pdf2Pages = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >> endobj\n"
            . "4 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] >> endobj\n"
            . "trailer << /Root 1 0 R >>\n%%EOF\n";
        $relPath = 'storage/uploads/documents/issue02_2pages_' . bin2hex(random_bytes(5)) . '.pdf';
        $absPath = BASE_PATH . '/' . $relPath;
        file_put_contents($absPath, $pdf2Pages);
        $this->cleanupFiles[] = $absPath;

        $docId = $this->insertTempDocument([
            'document_type_id' => 2,
            'created_by'       => 1002,
            'status'           => 'in_verification',
            'current_step'     => 1,
            'file_path'        => $relPath,
        ]);
        $this->insertStep($docId, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', null);
        $this->insertStep($docId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_1}}');

        $model = new \App\Models\StaffSubmission();
        $detail = $model->findSubmissionDetail($docId, 1002);
        $this->assertTrue($detail !== null, 'findSubmissionDetail harus mengembalikan data dokumen.');
        $this->assertSame(2, (int) ($detail['file']['page_count'] ?? 0), 'page_count pada detail Pengajuan Saya harus mendeteksi 2 halaman PDF secara dinamis.');

        // Langkah Kaprodi (index 1 setelah 'Diajukan') harus menampilkan nama pejabat (Bambang Warsuta)
        $kapStep = $detail['steps'][1] ?? [];
        $this->assertTrue(
            str_contains((string) ($kapStep['sub'] ?? ''), 'Bambang Warsuta'),
            'Detail Pengajuan Saya harus menampilkan nama pejabat approver pada linimasa. Actual sub: ' . ($kapStep['sub'] ?? '')
        );

        // Render view detail dan pastikan "Halaman 1 dari 2" tampil (bukan hardcoded "Halaman 1 dari 1")
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'GET';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'name' => 'Staff TI', 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\PengajuanSayaController();
\$c->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP, '.tmp_i02_ps_detail_');

        $this->assertTrue(
            str_contains($res['stdout'], 'Halaman 1 dari 2'),
            'View detail Pengajuan Saya harus menampilkan penghitung halaman dinamis "Halaman 1 dari 2".'
        );
    }
}
