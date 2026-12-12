<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Controllers\VerificationController;
use App\Helpers\PdfSigner;
use Core\Database;
use Core\Request;
use Core\Response;
use PDO;
use RuntimeException;

class PublicVerificationIntegrationTest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException("Koneksi database signet_v2 tidak tersedia.");
        }
        $this->db = $db;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStateParameterSimulationIsRemoved',
            'testValidSignedPdfUploadExtractsCodeAndVerifiesSha256',
            'testOneByteModifiedPdfWithOriginalFilenameIsFlaggedTampered',
            'testSignedDocumentWithoutReferenceFileOrHashIsNotFlaggedTampered',
            'testFakeCodeReturnNotFound',
            'testSelfSignAndDirectLecturerRoutesRenderFromDatabase',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $results[$method] = ['passed' => true, 'message' => 'OK'];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed'  => false,
                    'error'   => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                    'message' => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            } finally {
                $this->tearDown();
            }
        }

        return $results;
    }

    private function setUp(): void {
        $_GET = [];
        $_POST = [];
        $_FILES = [];
        $_SESSION = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/verification';
    }

    private function tearDown(): void {
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            foreach ($this->cleanupDocIds as $docId) {
                $this->db->prepare("DELETE FROM signatures WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM letter_numbers WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM document_approval_steps WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM document_versions WHERE document_id = :id")->execute(['id' => $docId]);
                $this->db->prepare("DELETE FROM documents WHERE id = :id")->execute(['id' => $docId]);
            }
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");
        }
        $this->cleanupDocIds = [];

        foreach ($this->cleanupFiles as $file) {
            if (is_string($file) && file_exists($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
        $_GET = [];
        $_POST = [];
        $_FILES = [];
    }

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertStringContains(string $needle, string $haystack, string $message): void {
        if (!str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (tidak menemukan: '{$needle}')");
        }
    }

    private function assertStringNotContains(string $needle, string $haystack, string $message): void {
        if (str_contains($haystack, $needle)) {
            throw new RuntimeException($message . " (ditemukan teks terlarang: '{$needle}')");
        }
    }

    private function captureIndex(array $get = []): string {
        $_GET = $get;
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $controller = new VerificationController();
        ob_start();
        $controller->index(new Request(), new Response());
        return (string) ob_get_clean();
    }

    private function captureCheck(array $post = [], array $files = []): string {
        $_GET = [];
        $_POST = $post;
        $_FILES = $files;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $controller = new VerificationController();
        ob_start();
        $controller->check(new Request(), new Response());
        return (string) ob_get_clean();
    }

    private function createSampleSignedDocument(string $routeType = 'pejabat'): array {
        $student = $this->db->query("
            SELECT s.user_id, s.name, s.nim, s.academic_unit_id, au.name AS unit_name
            FROM students s
            JOIN academic_units au ON au.id = s.academic_unit_id
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            throw new RuntimeException("Fixture student tidak ditemukan.");
        }

        $lecturers = $this->db->query("
            SELECT l.user_id, l.name, l.nip, l.position, l.academic_unit_id
            FROM lecturers l
            LIMIT 2
        ")->fetchAll(PDO::FETCH_ASSOC);
        if (count($lecturers) < 2) {
            throw new RuntimeException("Fixture 2 lecturers tidak ditemukan.");
        }

        $staff = $this->db->query("
            SELECT st.user_id, st.name
            FROM staff st
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        if (!$staff) {
            throw new RuntimeException("Fixture staff tidak ditemukan.");
        }

        $docType = $this->db->query("
            SELECT id, name
            FROM document_types
            WHERE is_active = 1
            ORDER BY id ASC
            LIMIT 1
        ")->fetch(PDO::FETCH_ASSOC);
        if (!$docType) {
            throw new RuntimeException("Fixture document_type tidak ditemukan.");
        }

        $sourcePdf = $this->findAnyExistingPdf();
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $submissionCode = ($routeType === 'tanda_tangan_mandiri' ? 'MND-' : 'PGJ-') . '2026-' . $suffix;
        $letterNumber = $routeType === 'tanda_tangan_mandiri' ? null : ('TEST-' . $suffix . '/PL3.1/KM/2026');

        $signedRelPath = 'storage/uploads/documents/test_verify_' . $submissionCode . '.pdf';
        $signedAbsPath = BASE_PATH . '/public/' . $signedRelPath;
        $this->cleanupFiles[] = $signedAbsPath;

        $stampMarkers = [
            'ttd'           => ['page' => 1, 'x' => 100, 'y' => 160],
            'qr_verifikasi' => ['page' => 1, 'x' => 420, 'y' => 160],
        ];
        if (!empty($letterNumber)) {
            $stampMarkers['nomor_surat'] = ['page' => 1, 'x' => 100, 'y' => 700];
        }

        $stampError = null;
        $stamped = PdfSigner::stamp(
            $sourcePdf,
            $signedAbsPath,
            [
                'signature_image' => '',
                'signer_name'     => (string) $lecturers[1]['name'],
                'signer_nim'      => (string) ($lecturers[1]['nip'] ?? '198001012005011001'),
                'tracking_code'   => $submissionCode,
                'position'        => 'bottom_left',
                'target_page'     => 'last',
                'markers'         => $stampMarkers,
                'letter_number'   => (string) ($letterNumber ?? ''),
            ],
            $stampError
        );
        $this->assertTrue($stamped && is_file($signedAbsPath), 'Gagal menstempel PDF uji: ' . ($stampError ?? 'unknown'));

        $sha256 = hash_file('sha256', $signedAbsPath);
        $fileSize = (int) filesize($signedAbsPath);

        $stmtDoc = $this->db->prepare("
            INSERT INTO documents (
                submission_code, letter_number, title, subject, document_type_id,
                created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
                route_type, status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :lnum, :title, :subject, :dt_id,
                :created_by, 'mahasiswa', :app_uid, :unit_id,
                :route_type, 'signed', 2, :fpath, '2026-04-02 09:15:00', '2026-04-05 14:30:00'
            )
            RETURNING id
        ");
        $stmtDoc->execute([
            'code'       => $submissionCode,
            'lnum'       => $letterNumber,
            'title'      => 'Judul Uji Autentik ' . $suffix,
            'subject'    => 'Subjek Uji Autentik ' . $suffix,
            'dt_id'      => (int) $docType['id'],
            'created_by' => (int) $student['user_id'],
            'app_uid'    => (int) $student['user_id'],
            'unit_id'    => (int) $student['academic_unit_id'],
            'route_type' => $routeType,
            'fpath'      => $signedRelPath,
        ]);
        $docId = (int) $stmtDoc->fetchColumn();
        $this->cleanupDocIds[] = $docId;

        $this->db->prepare("
            INSERT INTO document_versions (document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final)
            VALUES (:doc_id, 1, :fpath, :fsize, :uid, 'Final signed PDF', 1)
        ")->execute([
            'doc_id' => $docId,
            'fpath'  => $signedRelPath,
            'fsize'  => $fileSize,
            'uid'    => (int) $lecturers[1]['user_id'],
        ]);

        if ($routeType === 'pejabat') {
            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, status, action_at, created_at
                ) VALUES
                    (:doc_id1, 0, :staff_uid, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', '2026-04-03 08:00:00', '2026-04-02 09:15:00'),
                    (:doc_id2, 1, :ver_uid, 'verifikator', 'Koordinator Program Studi Uji', 'verify', 'approved', '2026-04-04 10:20:00', '2026-04-02 09:15:00'),
                    (:doc_id3, 2, :sig_uid, 'penandatangan', 'Ketua Jurusan Uji', 'sign', 'approved', '2026-04-05 14:30:00', '2026-04-02 09:15:00')
            ")->execute([
                'doc_id1'   => $docId,
                'staff_uid' => (int) $staff['user_id'],
                'doc_id2'   => $docId,
                'ver_uid'   => (int) $lecturers[0]['user_id'],
                'doc_id3'   => $docId,
                'sig_uid'   => (int) $lecturers[1]['user_id'],
            ]);
        } elseif ($routeType === 'langsung_dosen') {
            $this->db->prepare("
                INSERT INTO document_approval_steps (
                    document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, action_at, created_at
                ) VALUES
                    (:doc_id1, 1, :sig_uid, 'penandatangan', 'Dosen', 'sign', '{{ttd}}', 'approved', '2026-04-05 14:30:00', '2026-04-02 09:15:00')
            ")->execute([
                'doc_id1' => $docId,
                'sig_uid' => (int) $lecturers[1]['user_id'],
            ]);
        }

        $signerUid = $routeType === 'tanda_tangan_mandiri' ? (int) $student['user_id'] : (int) $lecturers[1]['user_id'];
        $sigType = $routeType === 'tanda_tangan_mandiri' ? 'self_sign' : 'digital';
        $this->db->prepare("
            INSERT INTO signatures (document_id, user_id, signature_type, signature_hash, signed_at)
            VALUES (:doc_id, :uid, :stype, :shash, '2026-04-05 14:30:00')
        ")->execute([
            'doc_id' => $docId,
            'uid'    => $signerUid,
            'stype'  => $sigType,
            'shash'  => $sha256,
        ]);

        return [
            'doc_id'          => $docId,
            'submission_code' => $submissionCode,
            'letter_number'   => $letterNumber,
            'signed_abs_path' => $signedAbsPath,
            'sha256'          => $sha256,
            'doc_type_name'   => (string) $docType['name'],
            'staff_name'      => (string) $staff['name'],
            'ver_name'        => (string) $lecturers[0]['name'],
            'sig_name'        => (string) $lecturers[1]['name'],
            'student_name'    => (string) $student['name'],
        ];
    }

    private function findAnyExistingPdf(): string {
        $patterns = [
            BASE_PATH . '/public/storage/templates/*.pdf',
            BASE_PATH . '/public/storage/templates/*/*.pdf',
            BASE_PATH . '/public/storage/uploads/documents/*.pdf',
        ];
        foreach ($patterns as $pattern) {
            $candidates = glob($pattern) ?: [];
            foreach ($candidates as $path) {
                if (is_file($path) && filesize($path) > 100) {
                    return $path;
                }
            }
        }
        $sample = BASE_PATH . '/storage/templates/template_pengantar_magang_prodi_TI.pdf';
        if (is_file($sample)) {
            return $sample;
        }
        throw new RuntimeException("Tidak ada PDF sumber untuk pengujian stempel.");
    }

    public function testStateParameterSimulationIsRemoved(): void {
        foreach (['invalid', 'berbeda', 'tampered', 'mandiri', 'pdf_match', 'dosen'] as $state) {
            $html = $this->captureIndex(['state' => $state]);
            $this->assertStringNotContains('Dokumen asli', $html, "Parameter ?state={$state} tidak boleh mensimulasikan hasil Dokumen asli.");
            $this->assertStringNotContains('Isi berkas berbeda', $html, "Parameter ?state={$state} tidak boleh mensimulasikan hasil Isi berkas berbeda.");
            $this->assertStringNotContains('Dokumen tidak valid', $html, "Parameter ?state={$state} tidak boleh mensimulasikan hasil Dokumen tidak valid.");
        }
    }

    public function testValidSignedPdfUploadExtractsCodeAndVerifiesSha256(): void {
        $fx = $this->createSampleSignedDocument('pejabat');

        $uploadTmp = sys_get_temp_dir() . '/verify_orig_' . uniqid() . '.pdf';
        copy($fx['signed_abs_path'], $uploadTmp);
        $this->cleanupFiles[] = $uploadTmp;

        // Sengaja memakai nama file berisi kata 'berbeda_tampered' untuk membuktikan deteksi berbasis nama file sudah dihapus
        $html = $this->captureCheck(['tab' => 'upload'], [
            'document_file' => [
                'name'     => 'berkas_berbeda_tampered_fake_name.pdf',
                'type'     => 'application/pdf',
                'tmp_name' => $uploadTmp,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($uploadTmp),
            ],
        ]);

        $this->assertStringContains('Dokumen asli', $html, 'PDF sah harus berstatus Dokumen asli meskipun nama file mengandung kata berbeda/tampered.');
        $this->assertStringContains('Berkas selesai diperiksa', $html, 'Badge Berkas selesai diperiksa harus tampil untuk PDF sah.');
        $this->assertStringContains($fx['letter_number'], $html, 'Nomor surat resmi harus tampil dari DB.');
        $this->assertStringContains($fx['doc_type_name'], $html, 'Jenis dokumen harus tampil dari DB.');
        $this->assertStringContains($fx['staff_name'], $html, 'Nama Staff TU pemeriksa awal harus tampil dari DB.');
        $this->assertStringContains($fx['ver_name'], $html, 'Nama Verifikator harus tampil dari DB.');
        $this->assertStringContains($fx['sig_name'], $html, 'Nama Penandatangan harus tampil dari DB.');
        $this->assertStringContains('Koordinator Program Studi Uji', $html, 'Label peran Verifikator harus tampil dari DB.');
        $this->assertStringContains('Ketua Jurusan Uji', $html, 'Label peran Penandatangan harus tampil dari DB.');

        // Pastikan tidak ada sisa hardcode prototipe
        $this->assertStringNotContains('Ir. Hendra Wijaya, M.T.', $html, 'Nama pejabat hardcoded tidak boleh muncul.');
        $this->assertStringNotContains('Dr. Budi Santoso, M.T.', $html, 'Nama pejabat hardcoded tidak boleh muncul.');
        $this->assertStringNotContains('15 Okt 2026', $html, 'Tanggal hardcoded tidak boleh muncul.');
    }

    public function testOneByteModifiedPdfWithOriginalFilenameIsFlaggedTampered(): void {
        $fx = $this->createSampleSignedDocument('pejabat');

        $tamperedTmp = sys_get_temp_dir() . '/verify_tampered_' . uniqid() . '.pdf';
        file_put_contents($tamperedTmp, file_get_contents($fx['signed_abs_path']) . "\n");
        $this->cleanupFiles[] = $tamperedTmp;

        // Nama file asli yang bersih, tanpa kata berbeda/tampered, dan tanpa mengetik kode manual
        $html = $this->captureCheck(['tab' => 'upload'], [
            'document_file' => [
                'name'     => $fx['submission_code'] . '.pdf',
                'type'     => 'application/pdf',
                'tmp_name' => $tamperedTmp,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($tamperedTmp),
            ],
        ]);

        $this->assertStringContains('Isi berkas berbeda', $html, 'PDF yang dimodifikasi 1 byte harus terdeteksi sebagai Isi berkas berbeda.');
        $this->assertStringNotContains('Dokumen asli', $html, 'PDF yang dimodifikasi tidak boleh berstatus Dokumen asli.');
        $this->assertStringContains($fx['sig_name'], $html, 'Lini masa DB tetap harus merender penandatangan asli dokumen.');
    }

    public function testSignedDocumentWithoutReferenceFileOrHashIsNotFlaggedTampered(): void {
        $fx = $this->createSampleSignedDocument('pejabat');

        // Hapus berkas fisik referensi dan kosongkan hash SHA-256 64-hex untuk mensimulasikan data legacy tanpa referensi
        @unlink($fx['signed_abs_path']);
        $this->db->exec("SELECT set_config('signet.allow_maintenance', 'on', false)");
        try {
            $this->db->prepare("UPDATE documents SET file_path = 'storage/uploads/documents/missing_nonexistent.pdf' WHERE id = :id")
                ->execute(['id' => $fx['doc_id']]);
            $this->db->prepare("UPDATE document_versions SET file_path = 'storage/uploads/documents/missing_nonexistent.pdf' WHERE document_id = :id")
                ->execute(['id' => $fx['doc_id']]);
            $this->db->prepare("UPDATE signatures SET signature_hash = 'legacy-non-sha256' WHERE document_id = :id")
                ->execute(['id' => $fx['doc_id']]);
        } finally {
            $this->db->exec("SELECT set_config('signet.allow_maintenance', 'off', false)");
        }

        $dummyPdf = $this->findAnyExistingPdf();
        $uploadTmp = sys_get_temp_dir() . '/verify_noref_' . uniqid() . '.pdf';
        copy($dummyPdf, $uploadTmp);
        $this->cleanupFiles[] = $uploadTmp;

        $html = $this->captureCheck([
            'tab'  => 'upload',
            'code' => $fx['submission_code'],
        ], [
            'document_file' => [
                'name'     => $fx['submission_code'] . '.pdf',
                'type'     => 'application/pdf',
                'tmp_name' => $uploadTmp,
                'error'    => UPLOAD_ERR_OK,
                'size'     => filesize($uploadTmp),
            ],
        ]);

        $this->assertStringContains('Integritas berkas belum dapat diverifikasi', $html, 'Dokumen signed tanpa berkas/hash referensi harus melaporkan integritas belum dapat diverifikasi.');
        $this->assertStringNotContains('Isi berkas berbeda', $html, 'Dokumen signed tanpa referensi tidak boleh keliru dilabeli Isi berkas berbeda (tampered).');
        $this->assertStringNotContains('Dokumen asli', $html, 'Dokumen signed tanpa referensi tidak boleh dilabeli Dokumen asli untuk unggahan PDF.');
    }

    public function testFakeCodeReturnNotFound(): void {
        $html = $this->captureCheck(['tab' => 'code', 'code' => 'DOC-PALSU-999999']);
        $this->assertStringContains('Dokumen tidak valid atau tidak ditemukan', $html, 'Kode palsu harus berstatus tidak ditemukan.');
    }

    public function testSelfSignAndDirectLecturerRoutesRenderFromDatabase(): void {
        $selfFx = $this->createSampleSignedDocument('tanda_tangan_mandiri');
        $htmlSelf = $this->captureIndex(['code' => $selfFx['submission_code']]);
        $this->assertStringContains('Dokumen asli', $htmlSelf, 'Dokumen tanda tangan mandiri sah harus berstatus Dokumen asli.');
        $this->assertStringContains('Tanda Tangan Mandiri', $htmlSelf, 'Badge Tanda Tangan Mandiri harus tampil.');
        $this->assertStringContains($selfFx['doc_type_name'], $htmlSelf, 'Jenis dokumen mandiri harus dari DB.');
        $this->assertStringNotContains('15 Okt 2026', $htmlSelf, 'Tanggal hardcoded tidak boleh muncul pada jalur mandiri.');
        $this->assertStringNotContains('Ditandatangani sendiri', $htmlSelf, 'Istilah terlarang Ditandatangani sendiri tidak boleh muncul pada jalur mandiri.');
        $this->assertStringNotContains('pejabat institusi', $htmlSelf, 'Istilah terlarang pejabat institusi tidak boleh muncul pada jalur mandiri.');

        $lecFx = $this->createSampleSignedDocument('langsung_dosen');
        $htmlLec = $this->captureIndex(['code' => $lecFx['submission_code']]);
        $this->assertStringContains('Dokumen asli', $htmlLec, 'Dokumen langsung dosen sah harus berstatus Dokumen asli.');
        $this->assertStringContains('Tanda tangan dosen', $htmlLec, 'Badge Tanda tangan dosen harus tampil.');
        $this->assertStringContains($lecFx['sig_name'], $htmlLec, 'Nama dosen penandatangan harus tampil dari DB.');
        $this->assertStringNotContains('15 Okt 2026', $htmlLec, 'Tanggal hardcoded tidak boleh muncul pada jalur dosen.');
        $this->assertStringNotContains('Ditandatangani sendiri', $htmlLec, 'Istilah terlarang Ditandatangani sendiri tidak boleh muncul pada jalur dosen.');
        $this->assertStringNotContains('pejabat institusi', $htmlLec, 'Istilah terlarang pejabat institusi tidak boleh muncul pada jalur dosen.');
    }
}
