<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Throwable;

class DocumentWorkflowTest {
    private PDO $db;
    private array $cleanupDocIds = [];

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
            'testPejabatSubmissionCycleAndFinalization',
            'testRevisionCycle',
            'testRejectionAndWithdrawal',
            'testAtomicRollbackOnSignatureFailure',
            'testInvalidPinRejection',
            'testSelfSignCycle',
        ];

        foreach ($methods as $method) {
            try {
                $this->setUp();
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
            $inClause = implode(',', array_map('intval', $this->cleanupDocIds));
            $this->db->exec("DELETE FROM letter_numbers WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM document_versions WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM document_approval_steps WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM signatures WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM notifications WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM audit_logs WHERE document_id IN ({$inClause})");
            $this->db->exec("DELETE FROM documents WHERE id IN ({$inClause})");
            $this->cleanupDocIds = [];
        }
    }

    /**
     * Skenario A & Kriteria Selesai:
     * Siklus Pengajuan Pejabat: draft -> checking_staff -> in_verification -> waiting_signature -> signed.
     * Finalisasi: nomor surat resmi terisi otomatis, rekaman di signatures, dan is_final = 1.
     */
    public function testPejabatSubmissionCycleAndFinalization(): void {
        $subCode = 'TEST-WF-A-' . bin2hex(random_bytes(4));

        $routeSteps = [
            [
                'step_order'        => 1,
                'approver_user_id'  => 3, // Kaprodi
                'role_type'         => 'verifikator',
                'role_label'        => 'Kaprodi',
                'action_type'       => 'verify',
            ],
            [
                'step_order'        => 2,
                'approver_user_id'  => 4, // Kajur
                'role_type'         => 'penandatangan',
                'role_label'        => 'Kajur',
                'action_type'       => 'sign',
            ]
        ];

        // 1. Mulai dari draft
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Siklus Pengajuan Pejabat',
                'subject'                    => 'Permohonan Magang Industri',
                'document_type_id'           => 1, // Memerlukan nomor surat (requires_letter_number = 1)
                'created_by'                 => 1, // Danar Mahasiswa
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2, // Prodi TI
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            $routeSteps,
            1,
            'uploads/test_draft.pdf',
            120000
        );
        $this->cleanupDocIds[] = $docId;

        $doc = $this->getDocument($docId);
        $this->assertEquals('draft', $doc['status'], "Status awal dokumen harus 'draft'");

        // 2. Mahasiswa submit draf ke Staff TU (draft -> checking_staff)
        $subRes = DocumentWorkflow::submitDraft($docId, 1);
        $this->assertTrue($subRes, "submitDraft harus mengembalikan true");

        $doc = $this->getDocument($docId);
        $this->assertEquals('checking_staff', $doc['status'], "Status harus berpindah ke 'checking_staff'");
        $this->assertEquals(1, (int)$doc['current_step'], "current_step harus 1");

        // 3. Staff TU meneruskan ke Verifikator (checking_staff -> in_verification)
        $fwdRes = DocumentWorkflow::forwardByStaff($docId, 2, null, 'Diteruskan ke Kaprodi');
        $this->assertTrue($fwdRes, "forwardByStaff harus mengembalikan true");

        $doc = $this->getDocument($docId);
        $this->assertEquals('in_verification', $doc['status'], "Status harus berpindah ke 'in_verification'");
        $this->assertEquals(1, (int)$doc['current_step'], "current_step harus tetap 1");

        // 4. Verifikator (Kaprodi, user_id = 3) ACC langkah 1 (in_verification -> waiting_signature)
        $apprRes = DocumentWorkflow::approveStep($docId, 1, 3, 'Dokumen lengkap dan disetujui');
        $this->assertTrue($apprRes, "approveStep harus mengembalikan true");

        $doc = $this->getDocument($docId);
        $this->assertEquals('waiting_signature', $doc['status'], "Status harus berpindah ke 'waiting_signature'");
        $this->assertEquals(2, (int)$doc['current_step'], "current_step harus berpindah ke 2 (Kajur)");

        $step1 = $this->getStep($docId, 1);
        $this->assertEquals('approved', $step1['status'], "Langkah 1 harus berstatus 'approved'");

        // 5. Penandatangan (Kajur, user_id = 4) tanda tangan digital (waiting_signature -> signed)
        $sigHash = hash('sha256', $subCode . '-FINAL-SIGN-TEST');
        $letterNumber = DocumentWorkflow::signStep(
            $docId,
            2,
            4,
            'password123', // PIN default sesuai hash pada seeds v2
            $sigHash,
            [
                'decision_note' => 'Disahkan oleh Kajur JTIK',
                'ip_address'    => '127.0.0.1',
                'user_agent'    => 'WorkflowTestRunner',
            ]
        );

        $this->assertNotEmpty($letterNumber, "Nomor surat resmi harus dialokasikan");
        $this->assertRegExp('/^PNJ\/TI\/\d{4}\/\d{4}$/', $letterNumber, "Format nomor surat resmi harus sesuai");

        // Verifikasi dokumen final
        $doc = $this->getDocument($docId);
        $this->assertEquals('signed', $doc['status'], "Status akhir dokumen harus 'signed'");
        $this->assertEquals($letterNumber, $doc['letter_number'], "Kolom letter_number harus sama dengan nomor teralokasi");

        // Verifikasi versi berkas ditandai is_final = 1
        $ver = $this->getLatestVersion($docId);
        $this->assertEquals(1, (int)$ver['is_final'], "Versi berkas dokumen final wajib memiliki is_final = 1");

        // Verifikasi rekaman tabel signatures
        $sig = $this->getSignature($docId);
        $this->assertNotNull($sig, "Rekaman pada tabel signatures wajib ada");
        $this->assertEquals('digital', $sig['signature_type'], "signature_type harus 'digital'");
        $this->assertEquals(4, (int)$sig['user_id'], "user_id penandatangan harus 4");
        $this->assertEquals($sigHash, $sig['signature_hash'], "signature_hash harus sesuai");
    }

    /**
     * Skenario B & Kriteria Selesai:
     * Siklus Revisi: checking_staff -> revision_needed (dengan alasan)
     * -> submitRevision (append-only v2) -> checking_staff (rejection_reason = NULL).
     */
    public function testRevisionCycle(): void {
        $subCode = 'TEST-WF-B-' . bin2hex(random_bytes(4));

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Siklus Revisi Dokumen',
                'subject'                    => 'Surat Keterangan Aktif',
                'document_type_id'           => 2,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [
                [
                    'step_order'        => 1,
                    'approver_user_id'  => 3,
                    'role_type'         => 'verifikator',
                    'role_label'        => 'Kaprodi',
                    'action_type'       => 'verify',
                ]
            ],
            1,
            'uploads/v1_draft.pdf',
            100000
        );
        $this->cleanupDocIds[] = $docId;

        // Staff TU mengembalikan berkas untuk perbaikan
        $alasan = 'Lampiran slip pembayaran SPP belum ada. Mohon sertakan dan unggah ulang.';
        $revRes = DocumentWorkflow::returnForRevisionByStaff($docId, 2, $alasan);
        $this->assertTrue($revRes, "returnForRevisionByStaff harus mengembalikan true");

        $doc = $this->getDocument($docId);
        $this->assertEquals('revision_needed', $doc['status'], "Status dokumen harus 'revision_needed'");
        $this->assertEquals($alasan, $doc['rejection_reason'], "Alasan revisi harus tercatat");

        // Mahasiswa mengunggah versi berkas 2
        $subRevRes = DocumentWorkflow::submitRevision(
            $docId,
            1,
            'uploads/v2_revised.pdf',
            150000,
            'Telah melampirkan slip pembayaran SPP semester berjalan.'
        );
        $this->assertTrue($subRevRes, "submitRevision harus mengembalikan true");

        // Verifikasi histori versi bersifat append-only (ada 2 baris)
        $versions = $this->getAllVersions($docId);
        $this->assertEquals(2, count($versions), "Harus ada 2 versi berkas (v1 dan v2)");
        $this->assertEquals(1, (int)$versions[0]['version_number'], "Versi 1 harus tetap ada");
        $this->assertEquals(2, (int)$versions[1]['version_number'], "Versi 2 harus tersimpan sebagai rekaman baru");

        // Verifikasi dokumen kembali ke checking_staff dan rejection_reason di-reset ke NULL
        $doc = $this->getDocument($docId);
        $this->assertEquals('checking_staff', $doc['status'], "Status harus kembali ke 'checking_staff'");
        $this->assertNull($doc['rejection_reason'], "rejection_reason harus di-reset menjadi NULL");
        $this->assertEquals('uploads/v2_revised.pdf', $doc['file_path'], "file_path harus mengacu ke versi berkas terbaru");

        // Verifikasi approval steps di-reset ke pending
        $step = $this->getStep($docId, 1);
        $this->assertEquals('pending', $step['status'], "Tahapan persetujuan harus di-reset menjadi 'pending'");
        $this->assertNull($step['rejection_reason'], "Alasan penolakan pada langkah harus di-reset menjadi NULL");
    }

    /**
     * Uji Penolakan Mutlak (Terminal) dan Penarikan Pengajuan
     */
    public function testRejectionAndWithdrawal(): void {
        // 1. Penolakan Mutlak
        $subCode1 = 'TEST-WF-REJ-' . bin2hex(random_bytes(4));
        $docId1 = DocumentWorkflow::createSubmission(
            [
                'submission_code'  => $subCode1,
                'title'            => 'Uji Penolakan Mutlak',
                'document_type_id' => 1,
                'created_by'       => 1,
                'route_type'       => 'pejabat',
            ],
            [],
            1,
            'uploads/dummy.pdf',
            50000
        );
        $this->cleanupDocIds[] = $docId1;

        $alasanTolak = 'Persyaratan akademik tidak memenuhi standar permohonan dinas.';
        DocumentWorkflow::rejectDocument($docId1, 2, $alasanTolak);

        $doc1 = $this->getDocument($docId1);
        $this->assertEquals('rejected', $doc1['status'], "Status harus 'rejected'");
        $this->assertEquals($alasanTolak, $doc1['rejection_reason'], "Alasan penolakan mutlak harus tersimpan");

        // 2. Penarikan oleh Pembuat (Withdraw)
        $subCode2 = 'TEST-WF-WDR-' . bin2hex(random_bytes(4));
        $docId2 = DocumentWorkflow::createSubmission(
            [
                'submission_code'  => $subCode2,
                'title'            => 'Uji Penarikan Pengajuan',
                'document_type_id' => 1,
                'created_by'       => 1,
                'route_type'       => 'pejabat',
            ],
            [],
            1,
            'uploads/dummy.pdf',
            50000
        );
        $this->cleanupDocIds[] = $docId2;

        DocumentWorkflow::withdraw($docId2, 1, 'Dibatalkan oleh mahasiswa sendiri.');
        $doc2 = $this->getDocument($docId2);
        $this->assertEquals('withdrawn', $doc2['status'], "Status harus 'withdrawn'");
    }

    /**
     * Kriteria Selesai: Tes Atomic Rollback
     * Simulasi kegagalan pada langkah tanda tangan membatalkan seluruh perubahan
     * status dokumen dan step (database kembali ke kondisi sebelum transaksi).
     */
    public function testAtomicRollbackOnSignatureFailure(): void {
        $subCode = 'TEST-WF-ROLLBACK-' . bin2hex(random_bytes(4));

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'  => $subCode,
                'title'            => 'Uji Atomic Rollback',
                'document_type_id' => 1,
                'created_by'       => 1,
                'route_type'       => 'pejabat',
                'status'           => 'waiting_signature',
                'current_step'     => 1,
            ],
            [
                [
                    'step_order'        => 1,
                    'approver_user_id'  => 4,
                    'role_type'         => 'penandatangan',
                    'role_label'        => 'Kajur',
                    'action_type'       => 'sign',
                ]
            ],
            1,
            'uploads/doc.pdf',
            80000
        );
        $this->cleanupDocIds[] = $docId;

        // Kondisi awal sebelum tanda tangan
        $docBefore = $this->getDocument($docId);
        $stepBefore = $this->getStep($docId, 1);
        $sigCountBefore = $this->countSignatures($docId);
        $letterCountBefore = $this->countLetterNumbers($docId);

        $this->assertEquals('waiting_signature', $docBefore['status']);
        $this->assertEquals('pending', $stepBefore['status']);
        $this->assertEquals(0, $sigCountBefore);
        $this->assertEquals(0, $letterCountBefore);

        // Simulasi kegagalan sistem saat signStep dengan flag simulate_failure
        $exceptionThrown = false;
        try {
            DocumentWorkflow::signStep(
                $docId,
                1,
                4,
                'password123',
                hash('sha256', 'FAIL-TEST'),
                ['simulate_failure' => true]
            );
        } catch (\Throwable $e) {
            $exceptionThrown = true;
        }

        $this->assertTrue($exceptionThrown, "Simulasi kegagalan harus melemparkan Exception");

        // Verifikasi keandalan Rollback: Database harus kembali utuh ke kondisi sebelum transaksi!
        $docAfter = $this->getDocument($docId);
        $stepAfter = $this->getStep($docId, 1);
        $sigCountAfter = $this->countSignatures($docId);
        $letterCountAfter = $this->countLetterNumbers($docId);

        $this->assertEquals('waiting_signature', $docAfter['status'], "Status dokumen harus tetap 'waiting_signature' setelah rollback");
        $this->assertNull($docAfter['letter_number'], "Nomor surat tidak boleh tersimpan saat transaksi gagal");
        $this->assertEquals('pending', $stepAfter['status'], "Status step harus tetap 'pending' setelah rollback");
        $this->assertEquals(0, $sigCountAfter, "Tabel signatures tidak boleh menyimpan rekaman saat rollback");
        $this->assertEquals(0, $letterCountAfter, "Tabel letter_numbers tidak boleh menyimpan nomor saat rollback");
    }

    /**
     * Uji proteksi PIN salah saat tanda tangan digital (harus ditolak & rollback)
     */
    public function testInvalidPinRejection(): void {
        $subCode = 'TEST-WF-PIN-' . bin2hex(random_bytes(4));

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'  => $subCode,
                'title'            => 'Uji Proteksi PIN Salah',
                'document_type_id' => 1,
                'created_by'       => 1,
                'route_type'       => 'pejabat',
                'status'           => 'waiting_signature',
                'current_step'     => 1,
            ],
            [
                [
                    'step_order'        => 1,
                    'approver_user_id'  => 4,
                    'role_type'         => 'penandatangan',
                    'role_label'        => 'Kajur',
                    'action_type'       => 'sign',
                ]
            ],
            1,
            'uploads/doc.pdf',
            80000
        );
        $this->cleanupDocIds[] = $docId;

        $caught = false;
        try {
            DocumentWorkflow::signStep(
                $docId,
                1,
                4,
                '999999', // PIN salah (PIN asli 123456)
                hash('sha256', 'TEST-HASH')
            );
        } catch (\InvalidArgumentException $e) {
            $caught = true;
        }

        $this->assertTrue($caught, "PIN yang salah harus menghasilkan InvalidArgumentException");

        $doc = $this->getDocument($docId);
        $this->assertEquals('waiting_signature', $doc['status'], "Status dokumen tidak boleh berubah jika PIN salah");
    }

    /**
     * Uji Tanda Tangan Mandiri (Self-Sign): langsung final tanpa approval steps
     */
    public function testSelfSignCycle(): void {
        $subCode = 'TEST-WF-SELF-' . bin2hex(random_bytes(4));

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'  => $subCode,
                'title'            => 'Uji Tanda Tangan Mandiri',
                'document_type_id' => 3, // Mandiri
                'created_by'       => 1, // Mahasiswa
                'route_type'       => 'tanda_tangan_mandiri',
                'status'           => 'draft',
            ],
            [],
            1,
            'uploads/self_draft.pdf',
            75000
        );
        $this->cleanupDocIds[] = $docId;

        $sigHash = hash('sha256', $subCode . '-SELF-SIGN');
        $res = DocumentWorkflow::executeSelfSign(
            $docId,
            1,
            'password123',
            $sigHash,
            [
                'file_path'  => 'uploads/self_signed.pdf',
                'ip_address' => '127.0.0.1',
                'user_agent' => 'SelfSignRunner',
            ]
        );

        $this->assertTrue($res, "executeSelfSign harus mengembalikan true");

        $doc = $this->getDocument($docId);
        $this->assertEquals('signed', $doc['status'], "Status dokumen mandiri harus langsung 'signed'");
        $this->assertEquals('uploads/self_signed.pdf', $doc['file_path'], "file_path harus diperbarui");

        $ver = $this->getLatestVersion($docId);
        $this->assertEquals(1, (int)$ver['is_final'], "Versi berkas harus berstatus final (is_final = 1)");

        $sig = $this->getSignature($docId);
        $this->assertNotNull($sig, "Bukti tanda tangan mandiri wajib tercatat");
        $this->assertEquals('self_sign', $sig['signature_type'], "signature_type harus 'self_sign'");
        $this->assertEquals($sigHash, $sig['signature_hash']);
    }

    // ------------------------------------------------------------------------
    // Helper queries & assertions
    // ------------------------------------------------------------------------

    private function getDocument(int $id): array {
        $st = $this->db->prepare("SELECT * FROM documents WHERE id = :id");
        $st->execute(['id' => $id]);
        return (array) $st->fetch(PDO::FETCH_ASSOC);
    }

    private function getStep(int $docId, int $order): array {
        $st = $this->db->prepare("SELECT * FROM document_approval_steps WHERE document_id = :id AND step_order = :order");
        $st->execute(['id' => $docId, 'order' => $order]);
        return (array) $st->fetch(PDO::FETCH_ASSOC);
    }

    private function getLatestVersion(int $docId): array {
        $st = $this->db->prepare("
            SELECT * FROM document_versions
            WHERE document_id = :id
            ORDER BY version_number DESC
            LIMIT 1
        ");
        $st->execute(['id' => $docId]);
        return (array) $st->fetch(PDO::FETCH_ASSOC);
    }

    private function getAllVersions(int $docId): array {
        $st = $this->db->prepare("
            SELECT * FROM document_versions
            WHERE document_id = :id
            ORDER BY version_number ASC
        ");
        $st->execute(['id' => $docId]);
        return (array) $st->fetchAll(PDO::FETCH_ASSOC);
    }

    private function getSignature(int $docId): ?array {
        $st = $this->db->prepare("SELECT * FROM signatures WHERE document_id = :id LIMIT 1");
        $st->execute(['id' => $docId]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ? (array)$row : null;
    }

    private function countSignatures(int $docId): int {
        $st = $this->db->prepare("SELECT COUNT(*) FROM signatures WHERE document_id = :id");
        $st->execute(['id' => $docId]);
        return (int) $st->fetchColumn();
    }

    private function countLetterNumbers(int $docId): int {
        $st = $this->db->prepare("SELECT COUNT(*) FROM letter_numbers WHERE document_id = :id");
        $st->execute(['id' => $docId]);
        return (int) $st->fetchColumn();
    }

    private function assertTrue(bool $condition, string $message = ''): void {
        if (!$condition) {
            throw new RuntimeException($message . " (Expected: true, Got: false)");
        }
    }

    private function assertEquals($expected, $actual, string $message = ''): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . " (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
        }
    }

    private function assertNotEmpty($value, string $message = ''): void {
        if (empty($value)) {
            throw new RuntimeException($message . " (Nilai tidak boleh kosong)");
        }
    }

    private function assertNull($value, string $message = ''): void {
        if ($value !== null) {
            throw new RuntimeException($message . " (Nilai harus null, didapatkan: " . var_export($value, true) . ")");
        }
    }

    private function assertNotNull($value, string $message = ''): void {
        if ($value === null) {
            throw new RuntimeException($message . " (Nilai tidak boleh null)");
        }
    }

    private function assertRegExp(string $pattern, string $string, string $message = ''): void {
        if (!preg_match($pattern, $string)) {
            throw new RuntimeException($message . " (String '{$string}' tidak cocok dengan regex '{$pattern}')");
        }
    }
}
