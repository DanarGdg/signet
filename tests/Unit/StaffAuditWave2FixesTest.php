<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\DocumentType;
use App\Models\StaffSubmission;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;

/**
 * Pengujian Ticket 03 (Gelombang 2 Medium/Low):
 * - Ajukan Dokumen: pemindaian penanda PDF nyata, tag jabatan baku, penomoran unit_internal,
 *   tidak ada duplikasi audit log, pembersihan berkas & old_input saat gagal DB.
 * - Pengajuan Saya: pengaman strtotime(null/kosong), status & signed chip, badge massal, verifikasi ?code=.
 * - Pengajuan Massal: validasi >=1 sign, duplikasi file/NIM batch, is_active & role staff_tu,
 *   post_max_size, result F5, dan rmdir saat rollback.
 */
class StaffAuditWave2FixesTest {
    private PDO $db;
    private StaffSubmission $model;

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
        $this->model = new StaffSubmission();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testPositionsForUsesCanonicalSignatureMarkers',
            'testValidatePdfEndpointScansRealPdfMarkers',
            'testUnitInternalSubmissionUsesJurusanIdAndSingleAuditLog',
            'testStoreCleansUpUploadedPdfOnValidationFailure',
            'testPengajuanSayaDateFormattingGuardsNullAndPopulatesSignedChip',
            'testPengajuanSayaMassBadgeAndStatusMapping',
            'testStaffContextVerifiesActiveAndStaffTuRole',
            'testBatchValidationRequiresSignerAndRejectsDuplicateFileOrNim',
            'testPostMaxSizeExceededReturnsSizeErrorNotCsrfError',
            'testBatchResultSurvivesRefreshAndRollbackRemovesEmptyFolders',
        ];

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

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                $message . ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')'
            );
        }
    }

    public function testPositionsForUsesCanonicalSignatureMarkers(): void {
        $positions = $this->model->positionsFor([1, 2]);
        $foundKajur = false;
        $foundKaprodi = false;

        foreach ($positions as $pos) {
            $role = strtolower((string) ($pos['short_role'] ?? ''));
            $this->assertTrue(
                !array_key_exists('marker', $pos),
                'positionsFor() tidak boleh lagi bergantung pada atribut penanda berbasis nama jabatan (Issue 07).'
            );
            if (str_contains($role, 'ketua jurusan')) {
                $foundKajur = true;
            }
            if (str_contains($role, 'kepala program studi')) {
                $foundKaprodi = true;
            }
        }

        $this->assertTrue($foundKajur, 'Posisi Ketua Jurusan harus ada di unit [1, 2].');
        $this->assertTrue($foundKaprodi, 'Posisi Kepala Program Studi harus ada di unit [1, 2].');
    }

    public function testValidatePdfEndpointScansRealPdfMarkers(): void {
        $pdfIncomplete = $this->createMinimalPdfWithText('Dokumen {{nomor_surat}} {{qr_verifikasi}}');
        $pdfComplete   = $this->createMinimalPdfWithText('Dokumen {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');

        try {
            $pdfIncompleteLiteral = var_export($pdfIncomplete, true);
            $res1 = $this->runWithUploadMock(
                <<<PHP
                \$pdfPath = {$pdfIncompleteLiteral};
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);

                \$_POST = [
                    'markers' => json_encode(['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}']),
                ];
                \$_FILES = [
                    'document' => [
                        'name'     => 'test.pdf',
                        'type'     => 'application/pdf',
                        'tmp_name' => \$pdfPath,
                        'error'    => UPLOAD_ERR_OK,
                        'size'     => filesize(\$pdfPath),
                    ],
                ];
                \$_SERVER['REQUEST_METHOD'] = 'POST';
                \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

                \$ctrl = new \\App\\Controllers\\Staff\\SubmissionController();
                ob_start();
                \$ctrl->validatePdf(new \\Core\\Request(), new \\Core\\Response());
                echo ob_get_clean();
                PHP
            );

            $data1 = json_decode($res1['stdout'], true);
            $this->assertTrue(is_array($data1), 'Response validatePdf harus berupa JSON valid: ' . $res1['stdout'] . ' ' . $res1['stderr']);
            $this->assertSame(false, $data1['verified'] ?? null, 'PDF tanpa {{ttd_1}} tidak boleh verified.');
            $this->assertTrue(in_array('{{ttd_1}}', $data1['missing'] ?? [], true), 'Missing markers harus memuat {{ttd_1}}.');

            $pdfCompleteLiteral = var_export($pdfComplete, true);
            $res2 = $this->runWithUploadMock(
                <<<PHP
                \$pdfPath = {$pdfCompleteLiteral};
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);

                \$_POST = [
                    'markers' => json_encode(['{{nomor_surat}}', '{{ttd_1}}', '{{qr_verifikasi}}']),
                ];
                \$_FILES = [
                    'document' => [
                        'name'     => 'test.pdf',
                        'type'     => 'application/pdf',
                        'tmp_name' => \$pdfPath,
                        'error'    => UPLOAD_ERR_OK,
                        'size'     => filesize(\$pdfPath),
                    ],
                ];
                \$_SERVER['REQUEST_METHOD'] = 'POST';
                \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';

                \$ctrl = new \\App\\Controllers\\Staff\\SubmissionController();
                ob_start();
                \$ctrl->validatePdf(new \\Core\\Request(), new \\Core\\Response());
                echo ob_get_clean();
                PHP
            );

            $data2 = json_decode($res2['stdout'], true);
            $this->assertSame(true, $data2['verified'] ?? null, 'PDF lengkap harus verified=true.');
            $this->assertSame([], $data2['missing'] ?? null, 'PDF lengkap tidak boleh memiliki missing markers.');
        } finally {
            @unlink($pdfIncomplete);
            @unlink($pdfComplete);
        }
    }

    public function testUnitInternalSubmissionUsesJurusanIdAndSingleAuditLog(): void {
        $ctx = $this->model->staffContext(1002); // Staff TU Prodi TI (unit_id=2, jurusan_id=1)
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus ada.');
        $this->assertSame(2, (int) $ctx['unit_id'], 'Unit ID staff TI harus 2.');
        $this->assertSame(1, (int) $ctx['jurusan_id'], 'Jurusan ID staff TI harus 1.');

        $docTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        $pejabatType = null;
        foreach ($docTypes as $t) {
            if (($t['category'] ?? '') === 'pejabat') {
                $pejabatType = $t;
                break;
            }
        }
        $this->assertTrue($pejabatType !== null, 'Harus ada document type kategori pejabat.');

        $positions = $this->model->positionsFor($ctx['jurusan_unit_ids']);
        $signerPos = null;
        foreach ($positions as $p) {
            if (!empty($p['holder_name'])) {
                $signerPos = $p;
                break;
            }
        }
        $this->assertTrue($signerPos !== null, 'Harus ada posisi dengan pemegang.');

        $pdfPath = $this->createMinimalPdfWithText('Surat Internal {{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');
        $uniqueTitle = 'Uji Internal Jurusan ' . bin2hex(random_bytes(4));
        $createdDocId = 0;

        try {
            $pdfPathLiteral = var_export($pdfPath, true);
            $titleLiteral = var_export($uniqueTitle, true);
            $typeIdInt = (int) $pejabatType['id'];
            $posIdInt = (int) $signerPos['id'];

            $res = $this->runWithUploadMock(
                <<<PHP
                \$pdfPath = {$pdfPathLiteral};
                \$title   = {$titleLiteral};
                \$typeId  = {$typeIdInt};
                \$posId   = {$posIdInt};
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
                \$token = \\App\\Helpers\\SubmissionIdempotency::issue('staff');

                \$_POST = [
                    'submission_token' => \$token,
                    'title'            => \$title,
                    'notes'            => '',
                    'subject_type'     => 'internal',
                    'document_type_id' => \$typeId,
                    'declaration'      => '1',
                    'route_steps'      => json_encode([['position_id' => \$posId, 'action' => 'sign']]),
                ];
                \$_FILES = [
                    'document' => [
                        'name'     => 'internal.pdf',
                        'type'     => 'application/pdf',
                        'tmp_name' => \$pdfPath,
                        'error'    => UPLOAD_ERR_OK,
                        'size'     => filesize(\$pdfPath),
                    ],
                ];
                \$_SERVER['REQUEST_METHOD'] = 'POST';

                try {
                    (new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
                } catch (\\Throwable \$e) {
                }
                echo json_encode(['flash_error' => \\App\\Helpers\\Flash::get('error')]);
                PHP
            );

            $stmt = $this->db->prepare("SELECT id, applicant_type, applicant_academic_unit_id, file_path FROM documents WHERE title = ? ORDER BY id DESC LIMIT 1");
            $stmt->execute([$uniqueTitle]);
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->assertTrue(is_array($doc), 'Dokumen unit_internal harus tersimpan ke DB. Output: ' . $res['stdout'] . ' Err: ' . $res['stderr']);
            $createdDocId = (int) $doc['id'];

            $this->assertSame('unit_internal', (string) $doc['applicant_type'], 'applicant_type harus unit_internal.');
            $this->assertSame(1, (int) $doc['applicant_academic_unit_id'], 'applicant_academic_unit_id untuk unit_internal harus mengikuti jurusan_id (1).');

            $auditStmt = $this->db->prepare("SELECT COUNT(*) FROM audit_logs WHERE document_id = ?");
            $auditStmt->execute([$createdDocId]);
            $auditCount = (int) $auditStmt->fetchColumn();
            $this->assertSame(1, $auditCount, 'Submit dokumen hanya boleh mencatat 1 log audit (tidak duplikat).');
        } finally {
            @unlink($pdfPath);
            if ($createdDocId > 0) {
                $verStmt = $this->db->prepare("SELECT file_path FROM document_versions WHERE document_id = ?");
                $verStmt->execute([$createdDocId]);
                foreach ($verStmt->fetchAll(PDO::FETCH_COLUMN) as $relPath) {
                    $abs = BASE_PATH . '/public/' . ltrim((string) $relPath, '/');
                    if (is_file($abs)) {
                        @unlink($abs);
                    }
                }
                $this->db->beginTransaction();
                try {
                    $this->db->exec("SET LOCAL signet.allow_maintenance = 'on'");
                    foreach ([
                        'DELETE FROM document_approval_steps WHERE document_id = ?',
                        'DELETE FROM document_versions WHERE document_id = ?',
                        'DELETE FROM notifications WHERE document_id = ?',
                        'DELETE FROM audit_logs WHERE document_id = ?',
                        'DELETE FROM documents WHERE id = ?',
                    ] as $sql) {
                        $this->db->prepare($sql)->execute([$createdDocId]);
                    }
                    $this->db->commit();
                } catch (\Throwable $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $e;
                }
            }
        }
    }

    public function testStoreCleansUpUploadedPdfOnValidationFailure(): void {
        $ctx = $this->model->staffContext(1002);
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus ada.');
        $docTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        $typeId = (int) $docTypes[0]['id'];
        $positions = $this->model->positionsFor($ctx['jurusan_unit_ids']);
        $posId = (int) $positions[0]['id'];

        $pdfPath = $this->createMinimalPdfWithText('Uji Cleanup {{nomor_surat}} {{qr_verifikasi}}');
        $storageRoot = BASE_PATH . '/storage/uploads/documents';
        $beforeDirs = is_dir($storageRoot) ? scandir($storageRoot) : [];

        try {
            $pdfLiteral = var_export($pdfPath, true);
            $res = $this->runWithUploadMock(
                <<<PHP
                \$pdfPath = {$pdfLiteral};
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
                \$token = \\App\\Helpers\\SubmissionIdempotency::issue('staff');

                \$_POST = [
                    'submission_token' => \$token,
                    'title'            => 'Judul Uji Cleanup',
                    'notes'            => '',
                    'subject_type'     => 'internal',
                    'document_type_id' => {$typeId},
                    'declaration'      => '',
                    'route_steps'      => json_encode([['position_id' => {$posId}, 'action' => 'sign']]),
                ];
                \$_FILES = [
                    'document' => [
                        'name'     => 'cleanup_test.pdf',
                        'type'     => 'application/pdf',
                        'tmp_name' => \$pdfPath,
                        'error'    => UPLOAD_ERR_OK,
                        'size'     => filesize(\$pdfPath),
                    ],
                ];
                \$_SERVER['REQUEST_METHOD'] = 'POST';

                register_shutdown_function(function () {
                    echo json_encode([
                        'old_title' => \\App\\Helpers\\Session::get('old_input')['title'] ?? null,
                        'err_decl'  => \\App\\Helpers\\Session::get('form_errors')['declaration'] ?? null,
                    ]);
                });

                (new \\App\\Controllers\\Staff\\SubmissionController())->store(new \\Core\\Request(), new \\Core\\Response());
                PHP
            );

            $data = json_decode($res['stdout'], true);
            $this->assertSame('Judul Uji Cleanup', $data['old_title'] ?? null, 'old_input harus dipertahankan saat validasi gagal.');
            $this->assertTrue(!empty($data['err_decl']), 'Error declaration harus tercatat.');

            $afterDirs = is_dir($storageRoot) ? scandir($storageRoot) : [];
            $newDirs = array_diff($afterDirs ?: [], $beforeDirs ?: []);
            $this->assertSame([], array_values($newDirs), 'Berkas dan folder unggahan tidak boleh tertinggal (orphan) saat validasi store() gagal.');
        } finally {
            @unlink($pdfPath);
        }
    }

    public function testPengajuanSayaDateFormattingGuardsNullAndPopulatesSignedChip(): void {
        $ctrl = new \App\Controllers\Staff\PengajuanSayaController();
        $ref = new \ReflectionClass($ctrl);

        foreach (['formatTanggalIndoHari', 'formatTanggalIndoPendek', 'formatTanggalIndoPanjang'] as $methodName) {
            $method = $ref->getMethod($methodName);
            $method->setAccessible(true);
            $this->assertSame('-', $method->invoke($ctrl, null), "{$methodName}(null) harus mengembalikan '-' tanpa TypeError.");
            $this->assertSame('-', $method->invoke($ctrl, ''), "{$methodName}('') harus mengembalikan '-' tanpa TypeError.");
        }

        // Pastikan findSubmissionDetail memakai bulan Indonesia dan memopulasikan 'signed' pada langkah ttd yang approved
        $row = $this->db->query("
            SELECT d.id, d.created_by
            FROM documents d
            JOIN document_approval_steps das ON das.document_id = d.id
            WHERE d.status = 'signed' AND das.action_type = 'sign' AND das.status = 'approved'
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $detail = $this->model->findSubmissionDetail((int) $row['id'], (int) $row['created_by']);
            $this->assertTrue(is_array($detail), 'Detail dokumen signed harus ditemukan.');
            $hasSignedChip = false;
            foreach ($detail['steps'] as $step) {
                if (!empty($step['signed'])) {
                    $hasSignedChip = true;
                }
            }
            $this->assertTrue($hasSignedChip, "findSubmissionDetail() harus memopulasikan kunci 'signed' => true pada langkah ttd yang sudah disetujui.");

            $englishMonths = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            foreach ($englishMonths as $eng) {
                $this->assertTrue(!str_contains((string) $detail['submitted_label'], $eng), "submitted_label tidak boleh memakai bulan Inggris ({$eng}): {$detail['submitted_label']}");
            }
        }
    }

    public function testPengajuanSayaMassBadgeAndStatusMapping(): void {
        $docTypeId = (int) $this->db->query("SELECT id FROM document_types LIMIT 1")->fetchColumn();
        $this->assertTrue($docTypeId > 0, 'Harus ada document_type.');

        $emDashTitle = 'Surat Edaran — Uji Bukan Massal ' . bin2hex(random_bytes(3));
        $draftTitle  = 'Draf Uji Status ' . bin2hex(random_bytes(3));
        $ids = [];

        try {
            $stmt = $this->db->prepare("
                INSERT INTO documents (submission_code, title, subject, document_type_id, created_by, applicant_type, route_type, status, current_step, notes)
                VALUES (?, ?, ?, ?, 1002, 'unit_internal', 'pejabat', ?, 1, ?)
                RETURNING id
            ");

            $stmt->execute(['PGJ-TEST-' . random_int(10000, 99999), $emDashTitle, null, $docTypeId, 'waiting_signature', 'Catatan biasa']);
            $ids[] = (int) $stmt->fetchColumn();

            $stmt->execute(['PGJ-TEST-' . random_int(10000, 99999), $draftTitle, null, $docTypeId, 'draft', 'Catatan draft']);
            $ids[] = (int) $stmt->fetchColumn();

            $list = $this->model->getSubmissionsByStaff(1002, 'dalam_proses', '', 'all', 50, 0);
            $byTitle = [];
            foreach ($list as $item) {
                $byTitle[$item['title']] = $item;
            }

            $this->assertTrue(isset($byTitle[$emDashTitle]), 'Dokumen em-dash harus muncul di dalam_proses.');
            $this->assertSame(false, $byTitle[$emDashTitle]['mass'], "Judul dengan ' — ' tanpa penanda massal tidak boleh dianggap Pengajuan Massal.");
            $this->assertSame('waiting_signature', $byTitle[$emDashTitle]['status'], "Status DB 'waiting_signature' harus tetap 'waiting_signature'.");

            $this->assertTrue(isset($byTitle[$draftTitle]), 'Dokumen draft harus muncul di dalam_proses.');
            $this->assertSame('draft', $byTitle[$draftTitle]['status'], "Status DB 'draft' harus dipetakan sebagai 'draft'.");
        } finally {
            foreach ($ids as $docId) {
                $this->db->prepare("DELETE FROM documents WHERE id = ?")->execute([$docId]);
            }
        }
    }

    public function testStaffContextVerifiesActiveAndStaffTuRole(): void {
        $this->db->beginTransaction();
        try {
            // Non-active user
            $this->db->prepare("UPDATE users SET is_active = 0 WHERE id = 1002")->execute();
            $this->assertSame(null, $this->model->staffContext(1002), 'staffContext() harus mengembalikan null jika is_active = 0.');

            // Active but wrong role
            $this->db->prepare("UPDATE users SET is_active = 1, role = 'dosen' WHERE id = 1002")->execute();
            $this->assertSame(null, $this->model->staffContext(1002), "staffContext() harus mengembalikan null jika role != 'staff_tu'.");
        } finally {
            $this->db->rollBack();
        }
    }

    public function testBatchValidationRequiresSignerAndRejectsDuplicateFileOrNim(): void {
        $ctx = $this->model->staffContext(1002);
        $this->assertTrue($ctx !== null, 'Staff context 1002 harus ada.');
        $docTypes = $this->model->documentTypes($ctx['doc_type_unit_ids']);
        $typeId = (int) $docTypes[0]['id'];
        $positions = $this->model->positionsFor($ctx['jurusan_unit_ids']);
        $posId = (int) $positions[0]['id'];

        $studentRow = $this->db->query("SELECT s.nim, s.name FROM students s WHERE s.academic_unit_id = 2 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($studentRow), 'Harus ada mahasiswa di unit 2.');
        $nim = (string) $studentRow['nim'];
        $nameSlug = str_replace(' ', '_', (string) $studentRow['name']);

        $pdf = $this->createMinimalPdfWithText('Batch {{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');
        try {
            // 1. Alur tanpa langkah sign (hanya verify) harus ditolak
            $resNoSign = $this->runWithUploadMock(
                "
                \$_POST = [
                    'document_type_id' => {$typeId},
                    'route_steps' => json_encode([['position_id' => {$posId}, 'action_type' => 'verify']]),
                    'documents_data' => json_encode([['nim' => " . var_export($nim, true) . ", 'manual' => true]]),
                ];
                \$_FILES = [
                    'documents' => [
                        'name' => [" . var_export("{$nim}_{$nameSlug}.pdf", true) . "],
                        'type' => ['application/pdf'],
                        'tmp_name' => [" . var_export($pdf, true) . "],
                        'error' => [UPLOAD_ERR_OK],
                        'size' => [" . filesize($pdf) . "],
                    ],
                ];
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
                \$_SERVER['REQUEST_METHOD'] = 'POST';
                \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
                ob_start();
                (new \\App\\Controllers\\Staff\\BatchSubmissionController())->validate(new \\Core\\Request(), new \\Core\\Response());
                echo ob_get_clean();
                "
            );
            $d1 = json_decode($resNoSign['stdout'], true);
            $this->assertSame(false, $d1['success'] ?? null, 'Batch tanpa langkah sign harus ditolak.');
            $this->assertTrue(stripos((string) ($d1['message'] ?? ''), 'tanda tangan') !== false, 'Pesan error harus menyebut Tanda Tangan: ' . ($d1['message'] ?? ''));

            // 2. Duplikasi NIM dalam satu batch harus ditolak
            $resDupNim = $this->runWithUploadMock(
                "
                \$_POST = [
                    'document_type_id' => {$typeId},
                    'route_steps' => json_encode([['position_id' => {$posId}, 'action_type' => 'sign']]),
                    'documents_data' => json_encode([
                        ['nim' => " . var_export($nim, true) . ", 'manual' => true],
                        ['nim' => " . var_export($nim, true) . ", 'manual' => true],
                    ]),
                ];
                \$_FILES = [
                    'documents' => [
                        'name' => ['a.pdf', 'b.pdf'],
                        'type' => ['application/pdf', 'application/pdf'],
                        'tmp_name' => [" . var_export($pdf, true) . ", " . var_export($pdf, true) . "],
                        'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
                        'size' => [" . filesize($pdf) . ", " . filesize($pdf) . "],
                    ],
                ];
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
                \$_SERVER['REQUEST_METHOD'] = 'POST';
                \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
                ob_start();
                (new \\App\\Controllers\\Staff\\BatchSubmissionController())->validate(new \\Core\\Request(), new \\Core\\Response());
                echo ob_get_clean();
                "
            );
            $d2 = json_decode($resDupNim['stdout'], true);
            $this->assertSame(false, $d2['success'] ?? null, 'Batch dengan NIM ganda untuk jenis dokumen sama harus ditolak.');
            $this->assertTrue(stripos((string) ($d2['message'] ?? ''), 'ganda') !== false || stripos((string) ($d2['message'] ?? ''), 'duplikat') !== false, 'Pesan error harus menjelaskan duplikasi NIM: ' . ($d2['message'] ?? ''));

            // 3. Duplikasi nama berkas dalam satu batch harus ditolak
            $resDupFile = $this->runWithUploadMock(
                "
                \$_POST = [
                    'document_type_id' => {$typeId},
                    'route_steps' => json_encode([['position_id' => {$posId}, 'action_type' => 'sign']]),
                    'documents_data' => json_encode([
                        ['nim' => " . var_export($nim, true) . ", 'manual' => true],
                        ['nim' => " . var_export($nim, true) . ", 'manual' => true],
                    ]),
                ];
                \$_FILES = [
                    'documents' => [
                        'name' => ['sama.pdf', 'sama.pdf'],
                        'type' => ['application/pdf', 'application/pdf'],
                        'tmp_name' => [" . var_export($pdf, true) . ", " . var_export($pdf, true) . "],
                        'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
                        'size' => [" . filesize($pdf) . ", " . filesize($pdf) . "],
                    ],
                ];
                \\App\\Helpers\\Session::set('user_id', 1002);
                \\App\\Helpers\\Session::set('role', 'staff_tu');
                \\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
                \$_SERVER['REQUEST_METHOD'] = 'POST';
                \$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
                ob_start();
                (new \\App\\Controllers\\Staff\\BatchSubmissionController())->validate(new \\Core\\Request(), new \\Core\\Response());
                echo ob_get_clean();
                "
            );
            $d3 = json_decode($resDupFile['stdout'], true);
            $this->assertSame(false, $d3['success'] ?? null, 'Batch dengan nama berkas duplikat harus ditolak.');
            $this->assertTrue(stripos((string) ($d3['message'] ?? ''), 'duplikat') !== false, 'Pesan error harus menjelaskan berkas duplikat: ' . ($d3['message'] ?? ''));
        } finally {
            @unlink($pdf);
        }
    }

    public function testPostMaxSizeExceededReturnsSizeErrorNotCsrfError(): void {
        $res = IsolatedPhpRunner::run(
            <<<'PHP'
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $rawLimit = trim((string) ini_get('post_max_size'));
            $unit = strtolower(substr($rawLimit, -1));
            $num = (int) $rawLimit;
            $limitBytes = match ($unit) {
                'g' => $num * 1024 * 1024 * 1024,
                'm' => $num * 1024 * 1024,
                'k' => $num * 1024,
                default => $num,
            };
            $_SERVER['CONTENT_LENGTH'] = (string) max(512 * 1024 * 1024, $limitBytes + 1024);
            $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
            $_POST = [];
            $_FILES = [];
            \App\Helpers\Session::set('_csrf_token', 'valid-token');
            \Core\Middleware::execute('csrf');
            PHP
        );
        $data = json_decode($res['stdout'], true);
        $this->assertTrue(is_array($data), 'Middleware harus mengembalikan JSON pada AJAX post_max_size exceeded: ' . $res['stdout']);
        $msg = (string) ($data['message'] ?? $data['error'] ?? '');
        $this->assertTrue(stripos($msg, 'CSRF') === false, 'Tidak boleh mengembalikan error CSRF palsu: ' . $msg);
        $this->assertTrue(stripos($msg, 'batas') !== false || stripos($msg, 'ukuran') !== false, 'Harus mengembalikan pesan ukuran yang jelas: ' . $msg);
    }

    public function testBatchResultSurvivesRefreshAndRollbackRemovesEmptyFolders(): void {
        // 1. Test result() keeps batch_result across refresh (2nd call)
        $res = IsolatedPhpRunner::run(
            <<<'PHP'
            \App\Helpers\Session::set('user_id', 1002);
            \App\Helpers\Session::set('role', 'staff_tu');
            \App\Helpers\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'name' => 'Staff TI']);
            \App\Helpers\Session::set('batch_result', [
                'batch_id' => 'BATCH-TEST',
                'document_type_id' => 1,
                'doc_type_name' => 'Surat Keterangan',
                'total_submitted' => 1,
                'submitted_at' => '06 Des 2026, 15.00 WIB',
                'documents' => [],
            ]);
            $ctrl = new \App\Controllers\Staff\BatchSubmissionController();
            ob_start();
            $ctrl->result(new \Core\Request(), new \Core\Response());
            ob_end_clean();
            $stillExists = is_array(\App\Helpers\Session::get('batch_result'));
            echo json_encode(['still_exists' => $stillExists]);
            PHP
        );
        $data = json_decode($res['stdout'], true);
        $this->assertSame(true, $data['still_exists'] ?? null, 'Refresh (F5) pada /staff/batch/result tidak boleh langsung menghapus session batch_result.');

        // 2. Test removeStoredFiles removes empty folder (rmdir)
        $subDirRel = 'uploads/documents/test_rollback_' . bin2hex(random_bytes(4));
        $subDirAbs = BASE_PATH . '/public/' . $subDirRel;
        mkdir($subDirAbs, 0775, true);
        $fileAbs = $subDirAbs . '/sample.pdf';
        file_put_contents($fileAbs, '%PDF-1.4');

        $ctrl = new \App\Controllers\Staff\BatchSubmissionController();
        $ref = new \ReflectionMethod($ctrl, 'removeStoredFiles');
        $ref->setAccessible(true);
        $ref->invoke($ctrl, [$subDirRel . '/sample.pdf']);

        $this->assertTrue(!is_file($fileAbs), 'File rollback harus terhapus.');
        $this->assertTrue(!is_dir($subDirAbs), 'Folder kosong hasil rollback harus terhapus (rmdir).');
    }

    /** @return array{code:int, stdout:string, stderr:string} */
    private function runWithUploadMock(string $phpBody): array {
        $basePath = var_export(BASE_PATH, true);
        $script = <<<PHP
<?php
namespace App\Helpers {
    function is_uploaded_file(string \$f): bool { return is_file(\$f); }
    function move_uploaded_file(string \$from, string \$to): bool { return copy(\$from, \$to); }
}
namespace {
    define('BASE_PATH', {$basePath});
    require_once BASE_PATH . '/app/Helpers/functions.php';
    spl_autoload_register(function (\$class) {
        \$prefixes = ['Core\\\\' => BASE_PATH . '/core/', 'App\\\\' => BASE_PATH . '/app/'];
        foreach (\$prefixes as \$prefix => \$baseDir) {
            if (strncmp(\$prefix, \$class, strlen(\$prefix)) === 0) {
                \$file = \$baseDir . str_replace('\\\\', '/', substr(\$class, strlen(\$prefix))) . '.php';
                if (file_exists(\$file)) { require_once \$file; return; }
            }
        }
    });
    if (session_status() === PHP_SESSION_NONE) { @session_start(); }
    {$phpBody}
}
PHP;
        $tmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_iso_' . bin2hex(random_bytes(6)) . '.php';
        file_put_contents($tmpFile, $script);
        try {
            $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = proc_open('php ' . escapeshellarg($tmpFile), $descriptors, $pipes, BASE_PATH);
            if (!is_resource($proc)) {
                throw new RuntimeException('Gagal menjalankan sub-proses PHP.');
            }
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            return ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        } finally {
            @unlink($tmpFile);
        }
    }

    private function createMinimalPdfWithText(string $text): string {
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
        $stream = "BT /F1 12 Tf 72 720 Td ({$escaped}) Tj ET";
        $len = strlen($stream);
        $pdf = "%PDF-1.4\n"
            . "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            . "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            . "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n"
            . "4 0 obj << /Length {$len} >> stream\n{$stream}\nendstream endobj\n"
            . "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n"
            . "xref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n"
            . sprintf("%010d 00000 n \n", 290 + $len)
            . "trailer << /Size 6 /Root 1 0 R >>\nstartxref\n" . (360 + $len) . "\n%%EOF";
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet_test_' . bin2hex(random_bytes(6)) . '.pdf';
        file_put_contents($path, $pdf);
        return $path;
    }
}
