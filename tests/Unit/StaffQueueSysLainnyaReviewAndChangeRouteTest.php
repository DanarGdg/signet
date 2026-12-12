<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Services\DocumentWorkflow;
use App\Services\StudentProposedFlowService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;
use Throwable;

class StaffQueueSysLainnyaReviewAndChangeRouteTest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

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
            'testUploadStaffRevisionRescansNomorSuratAndUpdatesFlag',
            'testDetailViewRendersProposedFlowBannerNomorSuratIndicatorAndHidesResetButton',
            'testDirectForwardWithoutOpeningChangeRouteSucceedsWhenMarkersMatch',
            'testChangeRouteSupportsInsertingVerifikatorReorderingAndChangingSignersWithStrict1To1Validation',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' . '' => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_string($file) && $file !== '' && is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    private function assertSame($expected, $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' Expected: ' . var_export($expected, true) . ', Actual: ' . var_export($actual, true)
            );
        }
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function testUploadStaffRevisionRescansNomorSuratAndUpdatesFlag(): void {
        $student = $this->findActiveProdiStudent();
        $staffId = $this->findActiveStaffByUnit($student['academic_unit_id']);
        [$structPos] = $this->pickDistinctStructuralAndLecturer($student['academic_unit_id']);

        $initialPdf = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $docId = $this->createSysLainnyaDocument($student, $initialPdf, [
            [
                'type'        => 'structural',
                'position_id' => (int) $structPos['position_id'],
            ],
        ], 0);

        // 1. Upload revisi PDF yang menambahkan {{nomor_surat}}
        $revWithNomor = $this->createPdfWithMarkers([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $res1 = $this->runStaffUploadRevision($staffId, $docId, $revWithNomor, 'Tambahkan nomor surat');
        $this->assertSame(0, $res1['code'], 'Upload revisi dengan {{nomor_surat}} gagal: ' . $res1['stderr']);
        $payload1 = json_decode($res1['stdout'], true);
        $this->assertTrue(is_array($payload1) && !empty($payload1['success']), 'Upload revisi 1 harus berhasil: ' . $res1['stdout']);

        $docAfterRev1 = $this->fetchDocumentRow($docId);
        $this->assertSame(1, (int) $docAfterRev1['has_letter_number_marker'], 'Status has_letter_number_marker harus berubah menjadi 1 saat {{nomor_surat}} ditambahkan.');
        if (!empty($docAfterRev1['file_path'])) {
            $this->cleanupFiles[] = BASE_PATH . '/' . ltrim((string) $docAfterRev1['file_path'], '/');
        }

        // 2. Upload revisi PDF berikutnya yang menghapus {{nomor_surat}}
        $revWithoutNomor = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $res2 = $this->runStaffUploadRevision($staffId, $docId, $revWithoutNomor, 'Hapus nomor surat');
        $this->assertSame(0, $res2['code'], 'Upload revisi tanpa {{nomor_surat}} gagal: ' . $res2['stderr']);
        $payload2 = json_decode($res2['stdout'], true);
        $this->assertTrue(is_array($payload2) && !empty($payload2['success']), 'Upload revisi 2 harus berhasil: ' . $res2['stdout']);

        $docAfterRev2 = $this->fetchDocumentRow($docId);
        $this->assertSame(0, (int) $docAfterRev2['has_letter_number_marker'], 'Status has_letter_number_marker harus kembali menjadi 0 saat {{nomor_surat}} dihapus.');
        if (!empty($docAfterRev2['file_path'])) {
            $this->cleanupFiles[] = BASE_PATH . '/' . ltrim((string) $docAfterRev2['file_path'], '/');
        }
    }

    public function testDetailViewRendersProposedFlowBannerNomorSuratIndicatorAndHidesResetButton(): void {
        $student = $this->findActiveProdiStudent();
        $staffId = $this->findActiveStaffByUnit($student['academic_unit_id']);
        [$structPos] = $this->pickDistinctStructuralAndLecturer($student['academic_unit_id']);

        // 1. Dokumen SYS-LAINNYA tanpa {{nomor_surat}}
        $pdfNoNum = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $docLainnyaId = $this->createSysLainnyaDocument($student, $pdfNoNum, [
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ], 0);

        $htmlNoNum = $this->runStaffQueueDetailHtml($staffId, $docLainnyaId);
        $this->assertTrue(str_contains($htmlNoNum, 'Usulan Alur'), 'Detail SYS-LAINNYA harus menampilkan banner/penanda Usulan Alur.');
        $this->assertTrue(str_contains($htmlNoNum, 'Nomor Surat Resmi'), 'Detail SYS-LAINNYA harus menampilkan indikator Nomor Surat Resmi.');
        $this->assertTrue(str_contains($htmlNoNum, 'Tidak Bernomor Surat'), 'Detail SYS-LAINNYA tanpa {{nomor_surat}} harus menampilkan status Tidak Bernomor Surat.');
        $this->assertTrue(!str_contains($htmlNoNum, 'Kembalikan ke alur default'), 'Modal Ubah Alur SYS-LAINNYA tidak boleh menampilkan tombol Kembalikan ke alur default.');

        // 2. Unggah perbaikan berkas dengan {{nomor_surat}}, lalu render ulang detail
        $pdfWithNum = $this->createPdfWithMarkers([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $revRes = $this->runStaffUploadRevision($staffId, $docLainnyaId, $pdfWithNum, 'Tambah nomor surat');
        $this->assertSame(0, $revRes['code'], 'Upload revisi harus berhasil.');
        $docAfter = $this->fetchDocumentRow($docLainnyaId);
        if (!empty($docAfter['file_path'])) {
            $this->cleanupFiles[] = BASE_PATH . '/' . ltrim((string) $docAfter['file_path'], '/');
        }

        $htmlWithNum = $this->runStaffQueueDetailHtml($staffId, $docLainnyaId);
        $this->assertTrue(str_contains($htmlWithNum, 'Aktif'), 'Detail SYS-LAINNYA setelah revisi {{nomor_surat}} harus menampilkan status Aktif.');
        $this->assertTrue(str_contains($htmlWithNum, 'Program Studi'), 'Detail SYS-LAINNYA dengan {{nomor_surat}} harus menyebutkan penerbitan atas nama Program Studi.');

        // 3. Dokumen resmi reguler tetap menampilkan tombol Kembalikan ke alur default
        $regularDocId = $this->createRegularOfficialDocument($student, $pdfWithNum, $structPos);
        $htmlRegular = $this->runStaffQueueDetailHtml($staffId, $regularDocId);
        $this->assertTrue(str_contains($htmlRegular, 'Kembalikan ke alur default'), 'Modal Ubah Alur dokumen resmi reguler harus tetap menampilkan tombol Kembalikan ke alur default.');
        $this->assertTrue(!str_contains($htmlRegular, 'id="sysLainnyaProposedFlowBanner"'), 'Dokumen resmi reguler tidak boleh menampilkan banner Usulan Alur SYS-LAINNYA.');
    }

    public function testDirectForwardWithoutOpeningChangeRouteSucceedsWhenMarkersMatch(): void {
        $student = $this->findActiveProdiStudent();
        $staffId = $this->findActiveStaffByUnit($student['academic_unit_id']);
        [$structPos] = $this->pickDistinctStructuralAndLecturer($student['academic_unit_id']);

        $pdfValid = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 180],
        ]);
        $docId = $this->createSysLainnyaDocument($student, $pdfValid, [
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ], 0);

        $forwardRes = $this->runStaffForward($staffId, $docId, 'Usulan alur dan penanda sudah tepat.');
        $this->assertSame(0, $forwardRes['code'], 'Penerusan langsung SYS-LAINNYA gagal: ' . $forwardRes['stderr']);
        $payload = json_decode($forwardRes['stdout'], true);
        $this->assertTrue(is_array($payload) && !empty($payload['success']), 'Teruskan langsung harus berhasil tanpa wajib membuka Ubah Alur: ' . $forwardRes['stdout']);
        $this->assertSame('waiting_signature', (string) ($payload['new_status'] ?? $payload['data']['new_status'] ?? ''), 'Status setelah penerusan langsung ke penandatangan harus waiting_signature.');

        $docAfter = $this->fetchDocumentRow($docId);
        $this->assertSame('waiting_signature', (string) $docAfter['status'], 'Status dokumen di DB harus waiting_signature.');
        $this->assertSame(0, (int) ($docAfter['is_route_customized'] ?? 0), 'is_route_customized tetap 0 bila diteruskan langsung tanpa Ubah Alur.');
    }

    public function testChangeRouteSupportsInsertingVerifikatorReorderingAndChangingSignersWithStrict1To1Validation(): void {
        $student = $this->findActiveProdiStudent();
        $staffId = $this->findActiveStaffByUnit($student['academic_unit_id']);
        [$structPos, $lecturer] = $this->pickDistinctStructuralAndLecturer($student['academic_unit_id']);
        $lecturerUid = (int) ($lecturer['user_id'] ?? $lecturer['id']);

        // PDF memiliki {{ttd_1}} dan {{ttd_2}}
        $pdfTwoSigners = $this->createPdfWithMarkers([
            ['text' => '{{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 220],
        ]);
        $docId = $this->createSysLainnyaDocument($student, $pdfTwoSigners, [
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
            ['type' => 'dosen', 'user_id' => $lecturerUid],
        ], 1);

        // 1. Tolak Ubah Alur bila signature_marker tidak cocok dengan PDF (misal {{ttd_3}} tidak ada di PDF)
        $invalidSteps = [
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => $lecturerUid,
                'action_type'      => 'verify',
                'signature_marker' => null,
            ],
            [
                'step_order'       => 2,
                'role_label'       => (string) ($structPos['role_label'] ?? $structPos['name'] ?? 'Kaprodi'),
                'position_id'      => (int) $structPos['position_id'],
                'academic_unit_id' => (int) $structPos['academic_unit_id'],
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_3}}',
            ],
        ];
        $badChange = $this->runStaffChangeRoute($staffId, $docId, $invalidSteps, 'Uji marker tidak cocok');
        $badPayload = json_decode($badChange['stdout'], true);
        $this->assertTrue(is_array($badPayload) && empty($badPayload['success']), 'Ubah Alur harus menolak slot penanda yang tidak ada pada PDF aktif.');

        // 2. Ubah jumlah Penandatangan menjadi 1 pada PDF 2-penanda -> changeRoute boleh simpan, tetapi Teruskan wajib ditolak karena penanda yatim {{ttd_2}}
        $reducedSignersSteps = [
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => $lecturerUid,
                'action_type'      => 'verify',
                'signature_marker' => null,
            ],
            [
                'step_order'       => 2,
                'role_label'       => (string) ($structPos['role_label'] ?? $structPos['name'] ?? 'Kaprodi'),
                'position_id'      => (int) $structPos['position_id'],
                'academic_unit_id' => (int) $structPos['academic_unit_id'],
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ];
        $reducedChange = $this->runStaffChangeRoute($staffId, $docId, $reducedSignersSteps, 'Ubah jumlah penandatangan');
        $reducedPayload = json_decode($reducedChange['stdout'], true);
        $this->assertTrue(is_array($reducedPayload) && !empty($reducedPayload['success']), 'Ubah Alur pengurangan penandatangan tersimpan sebelum penerusan.');

        $blockedForward = $this->runStaffForward($staffId, $docId, 'Coba teruskan dengan penanda yatim');
        $blockedPayload = json_decode($blockedForward['stdout'], true);
        $this->assertTrue(is_array($blockedPayload) && empty($blockedPayload['success']), 'Teruskan wajib menolak bila masih ada penanda yatim pada PDF (validasi 1-ke-1).');

        // 3. Sisipkan Verifikator (ACC) di langkah 1, dan ubah urutan 2 Penandatangan yang cocok 1-ke-1 ({{ttd_2}} lalu {{ttd_1}})
        $validSteps = [
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => $lecturerUid,
                'action_type'      => 'verify',
                'signature_marker' => null,
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => $lecturerUid,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
            [
                'step_order'       => 3,
                'role_label'       => (string) ($structPos['role_label'] ?? $structPos['name'] ?? 'Kaprodi'),
                'position_id'      => (int) $structPos['position_id'],
                'academic_unit_id' => (int) $structPos['academic_unit_id'],
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ];
        $goodChange = $this->runStaffChangeRoute($staffId, $docId, $validSteps, 'Sisipkan Verifikator ACC dan ubah urutan Penandatangan');
        $this->assertSame(0, $goodChange['code'], 'Ubah Alur valid gagal: ' . $goodChange['stderr']);
        $goodPayload = json_decode($goodChange['stdout'], true);
        $this->assertTrue(is_array($goodPayload) && !empty($goodPayload['success']), 'Ubah Alur dengan penyisipan Verifikator ACC harus berhasil: ' . $goodChange['stdout']);

        // 4. Teruskan setelah Ubah Alur -> langkah 1 adalah Verifikator (verify) sehingga status menjadi in_verification
        $forwardRes = $this->runStaffForward($staffId, $docId, 'Alur telah disesuaikan.');
        $this->assertSame(0, $forwardRes['code'], 'Teruskan setelah Ubah Alur gagal: ' . $forwardRes['stderr']);
        $forwardPayload = json_decode($forwardRes['stdout'], true);
        $this->assertTrue(is_array($forwardPayload) && !empty($forwardPayload['success']), 'Teruskan setelah Ubah Alur harus berhasil: ' . $forwardRes['stdout']);
        $this->assertSame('in_verification', (string) ($forwardPayload['new_status'] ?? $forwardPayload['data']['new_status'] ?? ''), 'Status harus in_verification karena langkah pertama adalah Verifikator (ACC).');
    }

    /**
     * @param array{user_id: int, academic_unit_id: int, parent_id: int, unit_name: string} $student
     * @param array<int, array<string, mixed>> $proposedEntries
     */
    private function createSysLainnyaDocument(array $student, string $sourcePdfPath, array $proposedEntries, int $hasNomorSurat): int {
        $docTypeModel = new DocumentType();
        $lainnyaType = $docTypeModel->findActiveLainnyaType();
        $this->assertTrue($lainnyaType !== null, 'SYS-LAINNYA harus tersedia.');

        $flowResult = (new StudentProposedFlowService())->validateAndBuildRouteSteps($student['academic_unit_id'], $proposedEntries);
        $this->assertTrue($flowResult['success'], 'Usulan alur fixture harus valid: ' . ($flowResult['error'] ?? ''));

        $uploadDir = BASE_PATH . '/storage/uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $relPath = 'storage/uploads/documents/test_sys_lainnya_' . uniqid() . '.pdf';
        $destPath = BASE_PATH . '/' . $relPath;
        copy($sourcePdfPath, $destPath);
        $this->cleanupFiles[] = $destPath;

        $docId = DocumentWorkflow::createSubmission(
            [
                'document_type_id'           => (int) $lainnyaType['id'],
                'title'                      => 'Surat Pengajuan Bebas Template Uji',
                'subject'                    => 'Uji Pemeriksaan Staff TU SYS-LAINNYA',
                'notes'                      => 'Mohon verifikasi usulan alur.',
                'has_letter_number_marker'   => $hasNomorSurat,
                'applicant_type'             => 'mahasiswa',
                'applicant_academic_unit_id' => $student['academic_unit_id'],
                'status'                     => 'checking_staff',
            ],
            $flowResult['steps'],
            $student['user_id'],
            $relPath,
            (int) filesize($destPath)
        );

        $this->cleanupDocIds[] = $docId;
        return $docId;
    }

    /**
     * @param array{user_id: int, academic_unit_id: int, parent_id: int, unit_name: string} $student
     * @param array<string, mixed> $structPos
     */
    private function createRegularOfficialDocument(array $student, string $sourcePdfPath, array $structPos): int {
        $stmt = $this->db->query("
            SELECT id FROM document_types
            WHERE category = 'pejabat'
              AND review_scope = 'prodi'
              AND code NOT IN ('SYS-LAINNYA', 'SYS-LAINNYA-DOSEN')
              AND is_active = 1
            ORDER BY id ASC
            LIMIT 1
        ");
        $typeId = (int) $stmt->fetchColumn();
        $this->assertTrue($typeId > 0, 'Harus tersedia jenis dokumen resmi prodi.');

        $uploadDir = BASE_PATH . '/storage/uploads/documents/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $relPath = 'storage/uploads/documents/test_reg_official_' . uniqid() . '.pdf';
        $destPath = BASE_PATH . '/' . $relPath;
        copy($sourcePdfPath, $destPath);
        $this->cleanupFiles[] = $destPath;

        $docId = DocumentWorkflow::createSubmission(
            [
                'document_type_id'           => $typeId,
                'title'                      => 'Surat Resmi Uji',
                'subject'                    => 'Uji Modal Ubah Alur Dokumen Resmi',
                'notes'                      => 'Dokumen resmi reguler.',
                'has_letter_number_marker'   => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_academic_unit_id' => $student['academic_unit_id'],
                'status'                     => 'checking_staff',
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => (int) $structPos['approver_user_id'],
                    'role_type'        => 'penandatangan',
                    'role_label'       => (string) ($structPos['role_label'] ?? $structPos['name'] ?? 'Kaprodi'),
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            $student['user_id'],
            $relPath,
            (int) filesize($destPath)
        );
        $this->cleanupDocIds[] = $docId;
        return $docId;
    }

    private function runStaffQueueDetailHtml(int $staffUserId, int $docId): string {
        $body = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu'];
\$_SERVER['REQUEST_METHOD'] = 'GET';
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
(new \\App\\Controllers\\Staff\\DocumentQueueController())->detail(\$req, \$res, '{$docId}');
PHP;
        $res = IsolatedPhpRunner::run($body);
        $this->assertSame(0, $res['code'], 'Render halaman detail gagal: ' . $res['stderr']);
        return $res['stdout'];
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runStaffForward(int $staffUserId, int $docId, string $note): array {
        $noteExport = var_export($note, true);
        $body = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu'];
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'forward_note' => {$noteExport},
    'eligibility_criteria' => ['template_format', 'applicant_data', 'system_markers'],
];
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
(new \\App\\Controllers\\Staff\\DocumentActionController())->forward(\$req, \$res, '{$docId}');
PHP;
        return IsolatedPhpRunner::run($body);
    }

    /**
     * @param array<int, array<string, mixed>> $steps
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runStaffChangeRoute(int $staffUserId, int $docId, array $steps, string $reason): array {
        $stepsJson = var_export(json_encode($steps, JSON_UNESCAPED_UNICODE), true);
        $reasonExport = var_export($reason, true);
        $body = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu'];
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'steps' => {$stepsJson},
    'route_change_reason' => {$reasonExport},
];
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
(new \\App\\Controllers\\Staff\\DocumentActionController())->changeRoute(\$req, \$res, '{$docId}');
PHP;
        return IsolatedPhpRunner::run($body);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetchDocumentRow(int $docId): array {
        $stmt = $this->db->prepare("SELECT * FROM documents WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Dokumen ID ' . $docId . ' tidak ditemukan.');
        }
        return $row;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function pickDistinctStructuralAndLecturer(int $academicUnitId): array {
        $options = (new StudentProposedFlowService())->getRecipientOptions($academicUnitId);
        $this->assertTrue(!empty($options['structural_positions']), 'Harus tersedia Jabatan Struktural aktif.');
        $this->assertTrue(!empty($options['lecturers']), 'Harus tersedia Dosen aktif.');

        $structPos = $options['structural_positions'][0];
        $structHolderUid = (int) $structPos['approver_user_id'];
        foreach ($options['lecturers'] as $cand) {
            $candUid = (int) ($cand['user_id'] ?? $cand['id'] ?? 0);
            if ($candUid > 0 && $candUid !== $structHolderUid) {
                return [$structPos, $cand];
            }
        }
        throw new RuntimeException('Harus tersedia Dosen aktif berbeda dari pemegang jabatan struktural.');
    }

    /**
     * @return array{user_id: int, academic_unit_id: int, parent_id: int, unit_name: string}
     */
    private function findActiveProdiStudent(): array {
        $stmt = $this->db->query("
            SELECT u.id AS user_id, s.academic_unit_id, au.parent_id, au.name AS unit_name
            FROM users u
            JOIN students s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'mahasiswa'
              AND u.is_active = 1
              AND au.type = 'prodi'
              AND au.is_active = 1
              AND au.parent_id IS NOT NULL
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Tidak ada mahasiswa aktif pada program studi untuk pengujian.');
        }
        return [
            'user_id'          => (int) $row['user_id'],
            'academic_unit_id' => (int) $row['academic_unit_id'],
            'parent_id'        => (int) $row['parent_id'],
            'unit_name'        => (string) $row['unit_name'],
        ];
    }

    private function findActiveStaffByUnit(int $unitId): int {
        $stmt = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff st ON st.user_id = u.id
            WHERE u.role = 'staff_tu' AND u.is_active = 1 AND st.academic_unit_id = :uid
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmt->execute(['uid' => $unitId]);
        $id = $stmt->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Tidak ditemukan Staff TU aktif untuk unit ' . $unitId);
        }
        return (int) $id;
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runStaffUploadRevision(int $staffUserId, int $docId, string $pdfPath, string $note): array {
        $pdfExport = var_export($pdfPath, true);
        $noteExport = var_export($note, true);
        $size = (int) filesize($pdfPath);

        $body = <<<PHP
\$_SESSION['user_id'] = {$staffUserId};
\$_SESSION['user'] = ['id' => {$staffUserId}, 'role' => 'staff_tu'];
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = ['revision_note' => {$noteExport}];
\$_FILES = [
    'revision_file' => [
        'name' => 'revisi.pdf',
        'type' => 'application/pdf',
        'tmp_name' => {$pdfExport},
        'error' => UPLOAD_ERR_OK,
        'size' => {$size},
    ],
];
\$req = new \\Core\\Request();
\$res = new \\Core\\Response();
(new \\App\\Controllers\\Staff\\DocumentActionController())->uploadRevision(\$req, \$res, '{$docId}');
PHP;

        return $this->runWithStaffUploadMock($body);
    }

    /**
     * @return array{code: int, stdout: string, stderr: string}
     */
    private function runWithStaffUploadMock(string $bodyCode): array {
        $basePath = var_export(BASE_PATH, true);
        $script = <<<PHP
<?php
namespace App\\Controllers\\Staff {
    function move_uploaded_file(string \$from, string \$to): bool {
        return copy(\$from, \$to);
    }
}
namespace App\\Helpers {
    function is_uploaded_file(string \$filename): bool {
        return is_file(\$filename);
    }
    function move_uploaded_file(string \$from, string \$to): bool {
        return copy(\$from, \$to);
    }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(static function (string \$class): void {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$dir) {
            \$len = strlen(\$prefix);
            if (strncmp(\$prefix, \$class, \$len) === 0) {
                \$file = \$dir . str_replace('\\\\', '/', substr(\$class, \$len)) . '.php';
                if (file_exists(\$file)) {
                    require_once \$file;
                    return;
                }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }
    {$bodyCode}
}
PHP;
        $tmpFile = BASE_PATH . '/tests/Unit/.tmp_staff_rev_' . uniqid() . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan proses PHP terisolasi.');
            }
            fclose($pipes[0]);
            $stdout = stream_get_contents($pipes[1]) ?: '';
            $stderr = stream_get_contents($pipes[2]) ?: '';
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            return ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @param array<int, array{text: string, x: int, y: int}> $markers
     */
    private function createPdfWithMarkers(array $markers): string {
        $tmpPdf = sys_get_temp_dir() . '/signet_staff_lainnya_' . bin2hex(random_bytes(6)) . '.pdf';
        $streamLines = ["BT", "/F1 12 Tf"];
        foreach ($markers as $m) {
            $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $m['text']);
            $streamLines[] = sprintf("1 0 0 1 %d %d Tm (%s) Tj", (int) $m['x'], (int) $m['y'], $text);
        }
        $streamLines[] = "ET";
        $stream = implode("\n", $streamLines) . "\n";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        file_put_contents($tmpPdf, $pdf);
        $this->cleanupFiles[] = $tmpPdf;
        return $tmpPdf;
    }
}
