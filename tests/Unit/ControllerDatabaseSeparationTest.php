<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\Staff\BatchSubmissionController;
use App\Models\DocumentType;
use App\Models\LampiranPermintaanDosen;
use App\Models\PermintaanDosen;
use App\Models\StaffSubmission;
use App\Services\BatchSubmissionService;
use App\Services\PermintaanDosenService;
use App\Services\StaffSubmissionService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian pemisahan akses database dan orkestrasi transaksi dari layer Controller/Model ke Service:
 * - BatchSubmissionService (persistensi batch atomik + rollback kegagalan tengah batch)
 * - StaffSubmissionService::createDocumentLinkedToRequest (pembuatan dokumen + tautan Tiket Permintaan Dosen atomik)
 * - PermintaanDosenService::createRequestWithAttachments (pembuatan Tiket Permintaan Dosen + Lampiran atomik)
 * - Penjaga statis nol akses database langsung di seluruh app/Controllers/
 */
class ControllerDatabaseSeparationTest {
    private PDO $db;
    /** @var int[] */
    private array $createdDocIds = [];
    /** @var int[] */
    private array $createdRequestIds = [];
    /** @var string[] */
    private array $cleanupFiles = [];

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
            'testBatchSubmissionServicePersistsAtomicallyAndRollsBackOnMidBatchFailure',
            'testStaffSubmissionServiceCreateDocumentLinkedToRequestCommitsAndRollsBackOnLockedTicket',
            'testPermintaanDosenServiceCreateRequestWithAttachmentsCommitsAndRollsBackWithFileCleanup',
            'testControllersDirectoryHasZeroDirectDatabaseAccess',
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

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected=' . var_export($expected, true) . ', actual=' . var_export($actual, true) . ')'
            );
        }
    }

    private function cleanup(): void {
        if ($this->createdDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->createdDocIds, true);
            $this->createdDocIds = [];
        }
        if ($this->createdRequestIds !== []) {
            $placeholders = implode(',', array_fill(0, count($this->createdRequestIds), '?'));
            $this->db->prepare("DELETE FROM lampiran_permintaan_dosen WHERE request_id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id IN ({$placeholders})")->execute($this->createdRequestIds);
            $this->createdRequestIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    /**
     * @return array{
     *   staff_uid:int,
     *   student:array<string, mixed>,
     *   positions:array<int, array<string, mixed>>,
     *   signer_pos_id:int,
     *   doc_type:array<string, mixed>
     * }
     */
    private function resolveBatchFixtures(): array {
        $staffModel = new StaffSubmission();
        $staffRow = $this->db->query(
            "SELECT st.user_id
               FROM staff st
               JOIN users u ON u.id = st.user_id
               JOIN academic_units au ON au.id = st.academic_unit_id
              WHERE u.is_active = 1
                AND u.role = 'staff_tu'
                AND (au.id = 2 OR au.parent_id = 1 OR au.id = 1)
              ORDER BY st.user_id ASC
              LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($staffRow), 'Fixture Staff TU aktif tidak ditemukan.');
        $staffUid = (int) $staffRow['user_id'];

        $ctx = $staffModel->staffContext($staffUid);
        $this->assertTrue($ctx !== null, 'Konteks Staff TU harus tersedia.');

        $studentUnitIds = $ctx['student_unit_ids'];
        $marks = implode(',', array_fill(0, count($studentUnitIds), '?'));
        $stuStmt = $this->db->prepare(
            "SELECT s.nim
               FROM students s
               JOIN users u ON u.id = s.user_id
              WHERE u.is_active = 1
                AND s.academic_unit_id IN ({$marks})
              ORDER BY s.id ASC
              LIMIT 1"
        );
        $stuStmt->execute($studentUnitIds);
        $nim = (string) $stuStmt->fetchColumn();
        $this->assertTrue($nim !== '', 'Fixture Mahasiswa dalam cakupan unit Staff TU tidak ditemukan.');
        $student = $staffModel->findStudentByNim($nim, $studentUnitIds);
        $this->assertTrue($student !== null, 'Data Mahasiswa by NIM harus ditemukan.');

        $positions = [];
        $signerPosId = 0;
        foreach ($staffModel->positionsFor($ctx['jurusan_unit_ids']) as $pos) {
            $posId = (int) $pos['id'];
            $positions[$posId] = $pos;
            if ($signerPosId === 0 && !empty($pos['holder_user_id'])) {
                $signerPosId = $posId;
            }
        }
        $this->assertTrue($signerPosId > 0, 'Fixture Jabatan Struktural dengan pejabat aktif harus tersedia.');

        $docTypeRow = $this->db->query(
            "SELECT id, name, code, category, requires_letter_number
               FROM document_types
              WHERE is_active = 1 AND category = 'pejabat'
              ORDER BY id ASC
              LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($docTypeRow), 'Fixture Jenis Dokumen pejabat aktif harus tersedia.');

        return [
            'staff_uid'     => $staffUid,
            'student'       => $student,
            'positions'     => $positions,
            'signer_pos_id' => $signerPosId,
            'doc_type'      => $docTypeRow,
        ];
    }

    public function testBatchSubmissionServicePersistsAtomicallyAndRollsBackOnMidBatchFailure(): void {
        $fx = $this->resolveBatchFixtures();
        $service = new BatchSubmissionService();
        $this->assertTrue($service->isDatabaseAvailable(), 'BatchSubmissionService::isDatabaseAvailable() harus mengembalikan true.');

        $posId = $fx['signer_pos_id'];
        $pos = $fx['positions'][$posId];
        $routeStep = [
            'step_order'       => 1,
            'position_id'      => $posId,
            'approver_user_id' => (int) $pos['holder_user_id'],
            'role_type'        => 'penandatangan',
            'role_label'       => (string) ($pos['short_role'] ?? $pos['label'] ?? 'Penandatangan'),
            'action_type'      => 'sign',
        ];

        // 1. Happy path: simpan 1 dokumen batch atomik via BatchSubmissionService
        $created = $service->persistBatchDocuments(
            $fx['staff_uid'],
            $fx['doc_type'],
            $fx['positions'],
            [[
                'file'        => ['name' => $fx['student']['nim'] . '_Batch_Ok.pdf', 'size' => 2048],
                'student'     => $fx['student'],
                'nim'         => (string) $fx['student']['nim'],
                'route_steps' => [$routeStep],
            ]],
            static fn (array $file): array => [
                'success' => true,
                'path'    => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                'size'    => 2048,
            ]
        );

        $this->assertSame(1, count($created), 'BatchSubmissionService harus mengembalikan 1 dokumen tersimpan.');
        $docId = (int) $created[0]['id'];
        $this->createdDocIds[] = $docId;
        $this->assertTrue($docId > 0, 'ID dokumen batch harus positif.');
        $this->assertTrue(trim((string) $created[0]['submission_code']) !== '', 'Kode Pengajuan harus terisi.');

        $fallbackAuditCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM audit_logs WHERE document_id = {$docId} AND action = 'DB_INSERT_DOCUMENT'"
        )->fetchColumn();
        $this->assertSame(0, $fallbackAuditCount, 'Transaksi BatchSubmissionService tidak boleh memicu duplikat DB_INSERT_DOCUMENT.');

        // 2. Rollback atomik: jika dokumen ke-2 gagal disimpan, dokumen ke-1 juga harus di-rollback
        $uniqueDocType = $fx['doc_type'];
        $rollbackMarker = 'ROLLBACK-BATCH-' . strtoupper(bin2hex(random_bytes(4)));
        $uniqueDocType['name'] = $rollbackMarker;

        $callCount = 0;
        $threw = false;
        try {
            $service->persistBatchDocuments(
                $fx['staff_uid'],
                $uniqueDocType,
                $fx['positions'],
                [
                    [
                        'file'        => ['name' => $fx['student']['nim'] . '_First.pdf', 'size' => 2048],
                        'student'     => $fx['student'],
                        'nim'         => (string) $fx['student']['nim'],
                        'route_steps' => [$routeStep],
                    ],
                    [
                        'file'        => ['name' => $fx['student']['nim'] . '_Second_Fail.pdf', 'size' => 2048],
                        'student'     => $fx['student'],
                        'nim'         => (string) $fx['student']['nim'],
                        'route_steps' => [$routeStep],
                    ],
                ],
                static function (array $file) use (&$callCount): array {
                    $callCount++;
                    if ($callCount === 2) {
                        return ['success' => false, 'error' => 'Simulasi gagal simpan berkas ke-2.'];
                    }
                    return [
                        'success' => true,
                        'path'    => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                        'size'    => 2048,
                    ];
                }
            );
        } catch (RuntimeException $e) {
            $threw = str_contains($e->getMessage(), 'Simulasi gagal simpan berkas ke-2');
        }

        $this->assertTrue($threw, 'Kegagalan pada dokumen ke-2 harus melempar RuntimeException.');
        $orphanStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE title LIKE ?');
        $orphanStmt->execute([$rollbackMarker . '%']);
        $this->assertSame(
            0,
            (int) $orphanStmt->fetchColumn(),
            'Dokumen pertama harus ikut dibatalkan (rollback atomik) saat dokumen kedua gagal.'
        );

        // 3. Kompatibilitas delegasi BatchSubmissionController::persistBatchDocuments()
        $controller = new BatchSubmissionController();
        $delegated = $controller->persistBatchDocuments(
            $this->db,
            $fx['staff_uid'],
            $fx['doc_type'],
            $fx['positions'],
            [[
                'file'        => ['name' => $fx['student']['nim'] . '_Delegated.pdf', 'size' => 2048],
                'student'     => $fx['student'],
                'nim'         => (string) $fx['student']['nim'],
                'route_steps' => [$routeStep],
            ]],
            static fn (array $file): array => [
                'success' => true,
                'path'    => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
                'size'    => 2048,
            ]
        );
        $this->assertSame(1, count($delegated), 'Delegasi BatchSubmissionController::persistBatchDocuments() harus tetap berfungsi.');
        $this->createdDocIds[] = (int) $delegated[0]['id'];
    }

    public function testStaffSubmissionServiceCreateDocumentLinkedToRequestCommitsAndRollsBackOnLockedTicket(): void {
        $this->assertTrue(
            !method_exists(StaffSubmission::class, 'createDocumentLinkedToRequest'),
            'Orkestrasi lintas entitas createDocumentLinkedToRequest tidak boleh lagi berada di model StaffSubmission.'
        );

        $fx = $this->resolveBatchFixtures();
        $staffModel = new StaffSubmission();
        $submissionService = new StaffSubmissionService($staffModel);
        $ctx = $staffModel->staffContext($fx['staff_uid']);
        $this->assertTrue($ctx !== null, 'Konteks Staff TU harus tersedia.');

        $lecturerRow = $this->db->query(
            "SELECT l.user_id
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
               JOIN academic_units au ON au.id = l.academic_unit_id
              WHERE u.is_active = 1
                AND (au.id = " . (int) $ctx['jurusan_id'] . ' OR au.parent_id = ' . (int) $ctx['jurusan_id'] . ')
              ORDER BY l.user_id ASC
              LIMIT 1'
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($lecturerRow), 'Fixture Dosen dalam cakupan jurusan harus tersedia.');
        $lecturerUid = (int) $lecturerRow['user_id'];

        $docTypeModel = new DocumentType();
        $sysLainnya = $docTypeModel->findActiveLainnyaType();
        $docTypeId = is_array($sysLainnya) ? (int) $sysLainnya['id'] : (int) $fx['doc_type']['id'];

        $pos = $fx['positions'][$fx['signer_pos_id']];
        $steps = [[
            'approver_user_id' => (int) $pos['holder_user_id'],
            'role_label'       => (string) ($pos['short_role'] ?? $pos['label'] ?? 'Penandatangan'),
            'role_type'        => 'penandatangan',
            'action_type'      => 'sign',
            'signature_marker' => '{{ttd_1}}',
        ]];
        $versionPayload = [
            'file_path' => 'storage/templates/template_pengantar_magang_prodi_TI.pdf',
            'file_size' => 2048,
            'note'      => 'Pengajuan Staff TU atas nama Dosen',
        ];

        // 1. Happy path: buat dokumen resmi dan tautkan ke Tiket Permintaan Dosen aktif secara atomik
        $activeCode = 'PMT-T06-OK-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtInsert = $this->db->prepare("
            INSERT INTO permintaan_dosen
                (request_code, title, document_type_id, document_type_category, requester_id, purpose, needed_by, directed_to, target_academic_unit_id, status)
            VALUES
                (:code, :title, :doc_type_id, 'Lainnya', :requester_id, 'Uji atomik Tiket 06', CURRENT_DATE + 5, 'Admin Jurusan', :unit_id, 'baru')
            RETURNING id
        ");
        $stmtInsert->execute([
            'code'         => $activeCode,
            'title'        => 'Surat Kustom Uji Tiket 06',
            'doc_type_id'  => $docTypeId,
            'requester_id' => $lecturerUid,
            'unit_id'      => (int) $ctx['jurusan_id'],
        ]);
        $activeTicketId = (int) $stmtInsert->fetchColumn();
        $this->createdRequestIds[] = $activeTicketId;

        $docPayload = [
            'title'                      => 'Dokumen Resmi Uji Tiket 06 ' . $activeCode,
            'subject'                    => null,
            'document_type_id'           => $docTypeId,
            'applicant_type'             => 'dosen',
            'applicant_user_id'          => $lecturerUid,
            'applicant_academic_unit_id' => (int) $ctx['jurusan_id'],
            'route_type'                 => 'pejabat',
            'status'                     => 'waiting_signature',
            'current_step'               => 1,
            'has_letter_number_marker'   => false,
            'notes'                      => null,
            'submitter_user_id'          => $fx['staff_uid'],
        ];

        $okResult = $submissionService->createDocumentLinkedToRequest(
            $docPayload,
            $steps,
            $versionPayload,
            $activeTicketId,
            $fx['staff_uid'],
            (array) ($ctx['jurusan_unit_ids'] ?? [])
        );

        $this->assertSame('ok', $okResult['status'], 'createDocumentLinkedToRequest harus mengembalikan status ok untuk tiket aktif.');
        $this->assertTrue(is_array($okResult['document']), 'createDocumentLinkedToRequest harus mengembalikan metadata dokumen.');
        $createdDocId = (int) $okResult['document']['id'];
        $this->createdDocIds[] = $createdDocId;

        $ticketStmt = $this->db->prepare('SELECT status, related_document_id FROM permintaan_dosen WHERE id = ?');
        $ticketStmt->execute([$activeTicketId]);
        $ticketAfter = $ticketStmt->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('diproses', (string) ($ticketAfter['status'] ?? ''), 'Status tiket harus berubah menjadi diproses.');
        $this->assertSame($createdDocId, (int) ($ticketAfter['related_document_id'] ?? 0), 'related_document_id tiket harus tertaut ke dokumen baru.');

        $dupAuditCount = (int) $this->db->query(
            "SELECT COUNT(*) FROM audit_logs WHERE document_id = {$createdDocId} AND action = 'DB_INSERT_DOCUMENT'"
        )->fetchColumn();
        $this->assertSame(0, $dupAuditCount, 'Transaksi createDocumentLinkedToRequest tidak boleh memicu duplikat DB_INSERT_DOCUMENT.');

        // 2. Rollback atomik saat tiket sudah berstatus final (ticket_locked): nol dokumen yatim
        $lockedCode = 'PMT-T06-LOCK-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtLocked = $this->db->prepare("
            INSERT INTO permintaan_dosen
                (request_code, title, document_type_id, document_type_category, requester_id, purpose, needed_by, directed_to, target_academic_unit_id, status)
            VALUES
                (:code, :title, :doc_type_id, 'Lainnya', :requester_id, 'Uji TOCTOU Tiket 06', CURRENT_DATE + 5, 'Admin Jurusan', :unit_id, 'selesai')
            RETURNING id
        ");
        $stmtLocked->execute([
            'code'         => $lockedCode,
            'title'        => 'Surat Final Uji Tiket 06',
            'doc_type_id'  => $docTypeId,
            'requester_id' => $lecturerUid,
            'unit_id'      => (int) $ctx['jurusan_id'],
        ]);
        $lockedTicketId = (int) $stmtLocked->fetchColumn();
        $this->createdRequestIds[] = $lockedTicketId;

        $orphanTitle = 'Dokumen Yatim Harus Rollback ' . $lockedCode;
        $lockedDocPayload = $docPayload;
        $lockedDocPayload['title'] = $orphanTitle;

        $lockedResult = $submissionService->createDocumentLinkedToRequest(
            $lockedDocPayload,
            $steps,
            $versionPayload,
            $lockedTicketId,
            $fx['staff_uid'],
            (array) ($ctx['jurusan_unit_ids'] ?? [])
        );

        $this->assertSame('ticket_locked', $lockedResult['status'], 'Tiket final harus mengembalikan status ticket_locked.');
        $this->assertSame(null, $lockedResult['document'], 'document harus null ketika tiket terkunci.');

        $orphanStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE title = ?');
        $orphanStmt->execute([$orphanTitle]);
        $this->assertSame(0, (int) $orphanStmt->fetchColumn(), 'Tidak boleh ada dokumen yatim tersisa setelah rollback ticket_locked.');

        // 3. Rollback atomik saat terjadi exception di tengah penautan tiket
        $errorTitle = 'Dokumen Error Harus Rollback ' . strtoupper(bin2hex(random_bytes(3)));
        $errorDocPayload = $docPayload;
        $errorDocPayload['title'] = $errorTitle;
        $failingRequestModel = new class extends PermintaanDosen {
            public function linkOfficialDocument(
                int $ticketId,
                int $documentId,
                string $documentTitle,
                string $submissionCode,
                int $staffUserId,
                ?array $jurusanUnitIds = null,
                string $documentStatus = 'in_verification'
            ): bool {
                throw new RuntimeException('Simulasi galat penautan tiket.');
            }
        };

        $errorResult = $submissionService->createDocumentLinkedToRequest(
            $errorDocPayload,
            $steps,
            $versionPayload,
            $activeTicketId,
            $fx['staff_uid'],
            (array) ($ctx['jurusan_unit_ids'] ?? []),
            $failingRequestModel
        );

        $this->assertSame('error', $errorResult['status'], 'Exception saat penautan harus mengembalikan status error.');
        $this->assertSame(null, $errorResult['document'], 'document harus null saat terjadi error.');

        $errorOrphanStmt = $this->db->prepare('SELECT COUNT(*) FROM documents WHERE title = ?');
        $errorOrphanStmt->execute([$errorTitle]);
        $this->assertSame(0, (int) $errorOrphanStmt->fetchColumn(), 'Tidak boleh ada dokumen yatim tersisa setelah rollback error.');
    }

    public function testPermintaanDosenServiceCreateRequestWithAttachmentsCommitsAndRollsBackWithFileCleanup(): void {
        $this->assertTrue(
            !method_exists(PermintaanDosen::class, 'createRequestWithAttachments'),
            'Orkestrasi lintas entitas dan berkas createRequestWithAttachments tidak boleh lagi berada di model PermintaanDosen.'
        );

        $lecturerRow = $this->db->query(
            "SELECT l.user_id, l.academic_unit_id
               FROM lecturers l
               JOIN users u ON u.id = l.user_id
              WHERE u.is_active = 1
              ORDER BY l.user_id ASC
              LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($lecturerRow), 'Fixture Dosen aktif harus tersedia.');
        $lecturerUid = (int) $lecturerRow['user_id'];
        $unitId = (int) $lecturerRow['academic_unit_id'];

        $docTypeId = (int) $this->db->query(
            "SELECT id FROM document_types WHERE is_active = 1 AND category = 'pejabat' ORDER BY id ASC LIMIT 1"
        )->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Fixture Jenis Dokumen pejabat aktif harus tersedia.');

        $requestModel = new PermintaanDosen();
        $lampiranModel = new LampiranPermintaanDosen();
        $requestService = new PermintaanDosenService($requestModel, $lampiranModel);

        $basePayload = [
            'user_id'                 => $lecturerUid,
            'title'                   => 'Tiket Uji Atomik ' . strtoupper(bin2hex(random_bytes(3))),
            'document_type_id'        => $docTypeId,
            'document_type_category'  => 'pejabat',
            'target_recipient'        => 'Pimpinan Unit',
            'purpose'                 => 'Pengujian transaksi atomik Tiket Permintaan Dosen dan Lampiran',
            'activity_date'           => null,
            'needed_by'               => date('Y-m-d', strtotime('+5 days')),
            'directed_to'             => 'Admin Jurusan',
            'target_academic_unit_id' => $unitId,
            'signer_role'             => null,
            'requester_note'          => null,
        ];

        // 1. Happy path: simpan tiket + 1 lampiran atomik
        $created = $requestService->createRequestWithAttachments(
            $basePayload,
            [['orig_name' => 'tor_kegiatan.pdf', 'extension' => 'pdf', 'tmp_name' => 'ignored', 'size' => 1024]],
            static fn (array $files): array => [
                'success' => true,
                'stored'  => [[
                    'file_name' => 'tor_kegiatan.pdf',
                    'file_path' => 'storage/uploads/permintaan_dosen/dummy_test_tor.pdf',
                    'file_size' => 1024,
                    'file_type' => 'pdf',
                ]],
                'error'   => null,
            ],
            $lampiranModel
        );

        $requestId = (int) ($created['id'] ?? 0);
        $this->assertTrue($requestId > 0, 'createRequestWithAttachments harus mengembalikan ID tiket positif.');
        $this->createdRequestIds[] = $requestId;
        $this->assertTrue(trim((string) ($created['request_code'] ?? '')) !== '', 'request_code tiket harus terisi.');

        $savedAttachments = $lampiranModel->getByRequestId($requestId);
        $this->assertSame(1, count($savedAttachments), 'Lampiran Permintaan Dosen harus tersimpan tepat 1 baris.');
        $this->assertSame('tor_kegiatan.pdf', (string) ($savedAttachments[0]['file_name'] ?? ''), 'Nama berkas lampiran harus cocok.');

        // 2. Rollback atomik saat penyimpanan berkas lampiran gagal: tiket ikut batal
        $failStorageTitle = 'Tiket Rollback Storage ' . strtoupper(bin2hex(random_bytes(4)));
        $failStoragePayload = $basePayload;
        $failStoragePayload['title'] = $failStorageTitle;

        $storageThrew = false;
        try {
            $requestService->createRequestWithAttachments(
                $failStoragePayload,
                [['orig_name' => 'gagal.pdf', 'extension' => 'pdf', 'tmp_name' => 'ignored', 'size' => 1024]],
                static fn (array $files): array => [
                    'success' => false,
                    'stored'  => [],
                    'error'   => 'Simulasi gagal simpan lampiran ke disk.',
                ],
                $lampiranModel
            );
        } catch (RuntimeException $e) {
            $storageThrew = str_contains($e->getMessage(), 'Simulasi gagal simpan lampiran ke disk');
        }

        $this->assertTrue($storageThrew, 'Kegagalan penyimpanan lampiran harus melempar RuntimeException.');
        $orphanTicketStmt = $this->db->prepare('SELECT COUNT(*) FROM permintaan_dosen WHERE title = ?');
        $orphanTicketStmt->execute([$failStorageTitle]);
        $this->assertSame(0, (int) $orphanTicketStmt->fetchColumn(), 'Tiket tidak boleh tersimpan di DB bila simpan lampiran gagal.');

        // 3. Rollback atomik + pembersihan berkas fisik saat insert DB lampiran melempar exception
        $tempDir = BASE_PATH . '/storage/uploads/permintaan_dosen';
        if (!is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $tempRelPath = 'storage/uploads/permintaan_dosen/test_rollback_' . bin2hex(random_bytes(5)) . '.pdf';
        $tempAbsPath = BASE_PATH . '/' . $tempRelPath;
        file_put_contents($tempAbsPath, '%PDF-1.4 test rollback');
        $this->cleanupFiles[] = $tempAbsPath;
        $this->assertTrue(is_file($tempAbsPath), 'Berkas uji sementara harus dibuat sebelum rollback.');

        $failDbTitle = 'Tiket Rollback DB Lampiran ' . strtoupper(bin2hex(random_bytes(4)));
        $failDbPayload = $basePayload;
        $failDbPayload['title'] = $failDbTitle;

        $failingLampiranModel = new class extends LampiranPermintaanDosen {
            public function addAttachment(int $requestId, array $fileData): int {
                throw new RuntimeException('Simulasi gagal insert lampiran ke database.');
            }
        };

        $dbThrew = false;
        try {
            $requestService->createRequestWithAttachments(
                $failDbPayload,
                [['orig_name' => 'lampiran_db_fail.pdf', 'extension' => 'pdf', 'tmp_name' => 'ignored', 'size' => 22]],
                static fn (array $files): array => [
                    'success' => true,
                    'stored'  => [[
                        'file_name' => 'lampiran_db_fail.pdf',
                        'file_path' => $tempRelPath,
                        'file_size' => 22,
                        'file_type' => 'pdf',
                    ]],
                    'error'   => null,
                ],
                $failingLampiranModel
            );
        } catch (RuntimeException $e) {
            $dbThrew = str_contains($e->getMessage(), 'Simulasi gagal insert lampiran ke database');
        }

        $this->assertTrue($dbThrew, 'Exception insert lampiran harus diteruskan keluar.');
        $orphanDbStmt = $this->db->prepare('SELECT COUNT(*) FROM permintaan_dosen WHERE title = ?');
        $orphanDbStmt->execute([$failDbTitle]);
        $this->assertSame(0, (int) $orphanDbStmt->fetchColumn(), 'Tiket harus di-rollback bila insert DB lampiran gagal.');
        $this->assertTrue(!is_file($tempAbsPath), 'Berkas fisik lampiran yang terlanjur disimpan harus dihapus saat rollback.');
    }

    public function testControllersDirectoryHasZeroDirectDatabaseAccess(): void {
        $controllerRoot = BASE_PATH . '/app/Controllers';
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($controllerRoot, \FilesystemIterator::SKIP_DOTS)
        );

        $forbiddenPatterns = [
            'Database::getInstance' => '/Database::getInstance\s*\(/',
            'use Core\\Database'    => '/^\s*use\s+Core\\\\Database\b/m',
            '->prepare('            => '/->prepare\s*\(/',
            '->beginTransaction('   => '/->beginTransaction\s*\(/',
            '->commit('             => '/->commit\s*\(/',
            '->rollBack('           => '/->rollBack\s*\(/',
            '->exec('               => '/->exec\s*\(/',
            'PDO::'                 => '/PDO::/',
        ];

        $violations = [];
        $checkedFiles = 0;
        foreach ($iterator as $fileInfo) {
            if (!$fileInfo instanceof \SplFileInfo || strtolower($fileInfo->getExtension()) !== 'php') {
                continue;
            }
            $checkedFiles++;
            $content = (string) file_get_contents($fileInfo->getPathname());
            $relPath = str_replace('\\', '/', substr($fileInfo->getPathname(), strlen(BASE_PATH) + 1));

            foreach ($forbiddenPatterns as $label => $regex) {
                if (preg_match($regex, $content) === 1) {
                    $violations[] = "{$relPath} masih mengandung {$label}";
                }
            }
            // Pastikan tidak ada pemanggilan ->query() selain $request->query()
            if (preg_match('/(?<!\$request)->query\s*\(/', $content) === 1) {
                $violations[] = "{$relPath} masih mengandung pemanggilan ->query() langsung di luar Request::query()";
            }
        }

        $this->assertTrue($checkedFiles >= 20, 'Harus memindai seluruh berkas controller di app/Controllers/.');
        $this->assertSame(
            [],
            $violations,
            'Tidak boleh ada akses database atau query SQL langsung di layer Controller: ' . implode('; ', $violations)
        );
    }
}
