<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DocumentStampingService;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

require_once dirname(__DIR__) . '/Support/TestDbCleanup.php';

/**
 * Pengujian Issue 06:
 * - Anti-replay approveStep() & signStep() dalam kunci FOR UPDATE + larangan finalisasi tanpa sign
 * - Larangan fallback stempel sudut & penolakan kehilangan Penanda Sistem / spesimen pada pembubuhan aktual
 * - Resolusi unit penerbit Nomor Surat Resmi (Mahasiswa, Dosen, Staff TU)
 * - Penarikan Dokumen membiarkan langkah pending tetap pending
 * - Distribusi Notifikasi lintas peran & resolusi target_url bebas 404
 * - Verifikasi Dokumen publik & penyeragaman branding PNJ / Master Admin
 */
class Issue06CoreWorkflowNotificationVerificationTest {
    private PDO $db;
    private array $cleanupDocIds = [];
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
            'testApproveStepAntiReplayAndRefusesFinalizingWithoutSignStep',
            'testSignStepAntiReplayAndValidatesDocumentStepOwnerAndActionType',
            'testDocumentStampingServiceRejectsMissingMandatoryMarkersAndMissingSpecimenInActualModes',
            'testResolveIssuingAcademicUnitFallbackCoversMahasiswaDosenAndStaffTu',
            'testWithdrawLeavesUnreachedApprovalStepsPendingAndDoesNotPolluteDosenRiwayat',
            'testNotificationRecipientsCoverStaffKeuanganLegacyAdminProdiAndDosenUnitInternal',
            'testWorkflowNotificationsForForwardIntermediateSignAndFinalSignDeduplicated',
            'testNotificationTargetUrlResolvesValidNon404PagesForDosenAndStaffTickets',
            'testPublicVerificationExtractsNumericLetterNumberAndVerifikasiUrl',
            'testPublicVerificationUnitInternalNameCheckerNoCreatorFallbackAndDihentikan',
            'testBrandingAndLoginContactCopyStandardizedToPnjAndMasterAdmin',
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
        $this->cleanupFiles = [];
    }

    private function tearDown(): void {
        if (!empty($this->cleanupDocIds)) {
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

    private function assertTrue(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException(sprintf(
                '%s (expected: %s, actual: %s)',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            ));
        }
    }

    private function assertThrows(callable $fn, string $message): Throwable {
        try {
            $fn();
        } catch (Throwable $e) {
            return $e;
        }
        throw new RuntimeException($message);
    }

    private function createMinimalPdfWithText(string $absPath, string $text): void {
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $nodeScript = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts } = require('{$pdfLibPath}');
(async () => {
    const outPath = process.argv[2];
    const bodyText = process.argv[3] || '';
    const pdfDoc = await PDFDocument.create();
    const font = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const page = pdfDoc.addPage([595, 842]);
    if (bodyText !== '') {
        page.drawText(bodyText, { x: 80, y: 700, size: 12, font });
    }
    const bytes = await pdfDoc.save();
    fs.writeFileSync(outPath, bytes);
})().catch((e) => { console.error(e); process.exit(1); });
JS;
        $tmpJs = sys_get_temp_dir() . '/issue06_pdf_' . bin2hex(random_bytes(4)) . '.js';
        file_put_contents($tmpJs, $nodeScript);
        $this->cleanupFiles[] = $tmpJs;
        $cmd = 'node ' . escapeshellarg($tmpJs) . ' ' . escapeshellarg($absPath) . ' ' . escapeshellarg($text) . ' 2>&1';
        exec($cmd, $out, $code);
        if ($code !== 0 || !is_file($absPath)) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $out));
        }
    }

    /**
     * Seam 1a: approveStep() memvalidasi status dokumen aktif, langkah pending, step_order = current_step,
     * approver_user_id cocok dengan aktor, action_type = 'verify', serta menolak finalisasi ke 'signed'
     * bila tidak ada tahapan tanda tangan berikutnya.
     */
    public function testApproveStepAntiReplayAndRefusesFinalizingWithoutSignStep(): void {
        $subCode = 'TEST-I06-APP-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Anti-Replay approveStep',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3, // Kaprodi
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => 4, // Kajur
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            1,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        // 1. Aktor bukan approver step 1 harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::approveStep($docId, 1, 4, 'Bukan pejabat step 1'),
            'approveStep() harus menolak aktor yang bukan approver_user_id pada langkah tersebut.'
        );

        // 2. Memanggil approveStep() pada step_order != current_step harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::approveStep($docId, 2, 4, 'Loncat step'),
            'approveStep() harus menolak langkah yang bukan current_step.'
        );

        // 3. Approve valid pada step 1 berhasil -> dokumen maju ke step 2 (waiting_signature)
        DocumentWorkflow::approveStep($docId, 1, 3, 'ACC valid');

        // 4. Replay approveStep() pada step 1 yang sudah approved harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::approveStep($docId, 1, 3, 'Replay ACC'),
            'approveStep() harus menolak replay pada langkah yang sudah berstatus approved.'
        );

        // 5. Memanggil approveStep() pada step 2 yang action_type = 'sign' harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::approveStep($docId, 2, 4, 'Coba approve langkah sign'),
            'approveStep() harus menolak langkah bertipe action_type = sign.'
        );

        // 6. Dokumen hanya memiliki 1 langkah verify tanpa langkah sign -> approveStep() tidak boleh memfinalisasi ke 'signed'
        $subCodeNoSign = 'TEST-I06-NOSIGN-' . strtoupper(bin2hex(random_bytes(4)));
        $docNoSignId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCodeNoSign,
                'title'                      => 'Uji Larangan Finalisasi Tanpa Sign',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
            ],
            1,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docNoSignId;

        $this->assertThrows(
            static fn() => DocumentWorkflow::approveStep($docNoSignId, 1, 3, 'Coba finalisasi tanpa sign'),
            'approveStep() tidak boleh memfinalisasi dokumen ke status signed tanpa tahap tanda tangan.'
        );

        $noSignStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docNoSignId}")->fetchColumn();
        $this->assertEquals('in_verification', $noSignStatus, 'Status dokumen tanpa tahap sign harus tetap in_verification setelah rollback.');
    }

    /**
     * Seam 1b: signStep() memvalidasi status dokumen aktif/non-terminal, langkah pending,
     * step_order = current_step, approver_user_id = aktor, dan action_type = 'sign'.
     */
    public function testSignStepAntiReplayAndValidatesDocumentStepOwnerAndActionType(): void {
        $subCode = 'TEST-I06-SIGN-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Anti-Replay signStep',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            1,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        // 1. Memanggil signStep() pada step 1 (action_type = 'verify') harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::signStep($docId, 1, 3, 'password123', hash('sha256', 'WRONG-ACTION')),
            'signStep() harus menolak langkah bertipe action_type = verify.'
        );

        // 2. Memanggil signStep() pada step 2 saat current_step masih 1 harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::signStep($docId, 2, 4, 'password123', hash('sha256', 'OUT-OF-ORDER')),
            'signStep() harus menolak langkah ketika step_order != current_step.'
        );

        // Majukan ke step 2
        DocumentWorkflow::approveStep($docId, 1, 3, 'ACC lanjut sign');

        // 3. Aktor bukan approver_user_id step 2 harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::signStep($docId, 2, 3, 'password123', hash('sha256', 'WRONG-SIGNER')),
            'signStep() harus menolak penandatangan yang bukan approver_user_id pada langkah tersebut.'
        );

        // 4. Penandatanganan valid berhasil
        DocumentWorkflow::signStep($docId, 2, 4, 'password123', hash('sha256', 'VALID-SIGN'));

        // 5. Replay signStep() pada dokumen yang sudah 'signed' (terminal) harus ditolak
        $this->assertThrows(
            static fn() => DocumentWorkflow::signStep($docId, 2, 4, 'password123', hash('sha256', 'REPLAY-SIGN')),
            'signStep() harus menolak replay pada dokumen yang sudah berstatus signed / langkah sudah approved.'
        );
    }

    /**
     * Seam 1c: Pembubuhan tanda tangan aktual (intermediate & final) pada DocumentStampingService
     * menolak PDF yang kehilangan Penanda Sistem wajib atau penandatangan tanpa spesimen,
     * tanpa pernah jatuh ke stempel sudut fallback (Mode B).
     */
    public function testDocumentStampingServiceRejectsMissingMandatoryMarkersAndMissingSpecimenInActualModes(): void {
        $pdfNoMarkers = sys_get_temp_dir() . '/issue06_nomarkers_' . bin2hex(random_bytes(4)) . '.pdf';
        $pdfWithMarkers = sys_get_temp_dir() . '/issue06_withmarkers_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfNoMarkers;
        $this->cleanupFiles[] = $pdfWithMarkers;

        $this->createMinimalPdfWithText($pdfNoMarkers, 'Dokumen tanpa penanda sistem sama sekali');
        $this->createMinimalPdfWithText($pdfWithMarkers, '{{nomor_surat}} {{ttd_1}} {{qr_verifikasi}}');

        $docStub = [
            'id'              => 999991,
            'submission_code' => 'TEST-I06-STAMP',
            'route_type'      => 'pejabat',
        ];
        $stepStub = [
            'step_order'       => 1,
            'signature_marker' => '{{ttd_1}}',
        ];

        // 1. Intermediate stamping menolak PDF yang kehilangan {{ttd_1}}
        $this->assertThrows(
            fn() => DocumentStampingService::stampIntermediateDocument($this->db, $docStub, $stepStub, 4, $pdfNoMarkers),
            'stampIntermediateDocument() harus menolak PDF yang kehilangan Penanda Sistem {{ttd_1}}.'
        );

        // 2. Final stamping menolak PDF yang kehilangan {{ttd_1}} / {{qr_verifikasi}} / {{nomor_surat}}
        $this->assertThrows(
            fn() => DocumentStampingService::stampFinalDocument($this->db, $docStub, $stepStub, 4, $pdfNoMarkers, '0001/TI/SK-AKTIF/X/2026'),
            'stampFinalDocument() harus menolak PDF yang kehilangan Penanda Sistem wajib.'
        );

        // 3. Final stamping menolak penandatangan tanpa spesimen (gunakan user sementara atau simpan/pulihkan spesimen user 5)
        $origSig = $this->db->query("SELECT signature_image FROM user_signature_credentials WHERE user_id = 5")->fetchColumn();
        $this->db->exec("UPDATE user_signature_credentials SET signature_image = NULL WHERE user_id = 5");
        try {
            $this->assertThrows(
                fn() => DocumentStampingService::stampFinalDocument($this->db, $docStub, $stepStub, 5, $pdfWithMarkers, '0001/TI/SK-AKTIF/X/2026'),
                'stampFinalDocument() harus menolak pembubuhan aktual bila penandatangan belum memiliki spesimen tanda tangan.'
            );
        } finally {
            $restore = $this->db->prepare("UPDATE user_signature_credentials SET signature_image = :img WHERE user_id = 5");
            $restore->execute(['img' => $origSig === false ? null : $origSig]);
        }
    }

    /**
     * Seam 2a: Resolusi unit penerbit Nomor Surat Resmi saat applicant_academic_unit_id NULL
     * melakukan fallback akurat ke profil Mahasiswa, Dosen, dan Staff TU.
     */
    public function testResolveIssuingAcademicUnitFallbackCoversMahasiswaDosenAndStaffTu(): void {
        $cases = [
            [
                'label'            => 'Mahasiswa (TI)',
                'applicant_type'   => 'mahasiswa',
                'applicant_uid'    => 1, // Mahasiswa TI (unit 2)
                'created_by'       => 1,
                'expected_pattern' => '/^\d{4}\/TI\//',
            ],
            [
                'label'            => 'Dosen (JTIK)',
                'applicant_type'   => 'dosen',
                'applicant_uid'    => 7, // Dosen JTIK (unit 1)
                'created_by'       => 911,
                'expected_pattern' => '/^\d{4}\/JTIK\//',
            ],
            [
                'label'            => 'Staff TU unit_internal (TI)',
                'applicant_type'   => 'unit_internal',
                'applicant_uid'    => null,
                'created_by'       => 2, // Staff TU TI (unit 2)
                'expected_pattern' => '/^\d{4}\/TI\//',
            ],
        ];

        foreach ($cases as $case) {
            $subCode = 'TEST-I06-UNIT-' . strtoupper(bin2hex(random_bytes(4)));
            $docId = DocumentWorkflow::createSubmission(
                [
                    'submission_code'            => $subCode,
                    'title'                      => 'Uji Resolusi Unit ' . $case['label'],
                    'document_type_id'           => 1, // requires_letter_number = 1
                    'created_by'                 => $case['created_by'],
                    'applicant_type'             => $case['applicant_type'],
                    'applicant_user_id'          => $case['applicant_uid'],
                    'applicant_academic_unit_id' => 2,
                    'route_type'                 => 'pejabat',
                    'status'                     => 'waiting_signature',
                    'current_step'               => 1,
                ],
                [
                    [
                        'step_order'       => 1,
                        'approver_user_id' => 4,
                        'role_type'        => 'penandatangan',
                        'role_label'       => 'Kajur',
                        'action_type'      => 'sign',
                        'signature_marker' => '{{ttd_1}}',
                    ],
                ],
                $case['created_by'],
                'uploads/nonexistent_dummy.pdf',
                1024
            );
            $this->cleanupDocIds[] = $docId;

            // Kosongkan applicant_academic_unit_id secara eksplisit sebelum finalisasi
            $this->db->prepare("UPDATE documents SET applicant_academic_unit_id = NULL WHERE id = :id")
                ->execute(['id' => $docId]);

            $letterNumber = DocumentWorkflow::signStep($docId, 1, 4, 'password123', hash('sha256', $subCode));
            $this->assertTrue(
                preg_match($case['expected_pattern'], $letterNumber) === 1,
                "Resolusi unit {$case['label']} harus menghasilkan nomor surat sesuai pola {$case['expected_pattern']}, didapat '{$letterNumber}'."
            );
        }
    }

    /**
     * Seam 2b: Penarikan Dokumen oleh Staff TU membiarkan langkah persetujuan yang belum tercapai
     * tetap berstatus 'pending' (tidak diubah menjadi 'rejected'), sehingga tidak menimbulkan entri
     * "Ditolak" palsu pada /dosen/riwayat.
     */
    public function testWithdrawLeavesUnreachedApprovalStepsPendingAndDoesNotPolluteDosenRiwayat(): void {
        $subCode = 'TEST-I06-WDR-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Penarikan Tanpa Mutasi Rejected',
                'document_type_id'           => 2,
                'created_by'                 => 2, // Staff TU TI
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3, // Kaprodi
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => 4, // Kajur
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            2,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        DocumentWorkflow::withdraw($docId, 2, 'Salah lampiran, ditarik oleh Staff TU.');

        $docStatus = (string) $this->db->query("SELECT status FROM documents WHERE id = {$docId}")->fetchColumn();
        $this->assertEquals('withdrawn', $docStatus, 'Status dokumen harus menjadi withdrawn.');

        $steps = $this->db->query("SELECT step_order, status FROM document_approval_steps WHERE document_id = {$docId} ORDER BY step_order ASC")->fetchAll(PDO::FETCH_ASSOC);
        $this->assertEquals(2, count($steps), 'Harus tetap ada 2 langkah persetujuan.');
        foreach ($steps as $st) {
            $this->assertEquals('pending', $st['status'], "Langkah urutan {$st['step_order']} yang belum tercapai harus tetap 'pending' (bukan 'rejected').");
        }
    }

    /**
     * Seam 3a & 3b:
     * - Staff TU Keuangan (912) dan Admin Prodi legacy (2) masuk penerima notifikasi antrean sesuai lingkup.
     * - Pengajuan Dosen / unit_internal yang masuk checking_staff mengirim notifikasi ke Staff TU Jurusan.
     */
    public function testNotificationRecipientsCoverStaffKeuanganLegacyAdminProdiAndDosenUnitInternal(): void {
        // 1. Scope jurusan (docType 1, unit 1 JTIK / unit 2 TI) mencakup Staff TU Jurusan (911) DAN Staff TU Keuangan (912)
        $jurusanRecipients = DocumentWorkflow::resolveStaffRecipients(1, 2);
        $this->assertTrue(in_array(911, $jurusanRecipients, true), 'Penerima antrean scope jurusan harus mencakup Staff TU Jurusan (911).');
        $this->assertTrue(in_array(912, $jurusanRecipients, true), 'Penerima antrean scope jurusan harus mencakup Staff TU Keuangan (912).');

        // 2. Scope prodi (docType 2, unit 2 TI) mencakup Admin Prodi (910) DAN Admin Prodi legacy (2)
        $prodiRecipients = DocumentWorkflow::resolveStaffRecipients(2, 2);
        $this->assertTrue(in_array(910, $prodiRecipients, true), 'Penerima antrean scope prodi harus mencakup Admin Prodi (910).');
        $this->assertTrue(in_array(2, $prodiRecipients, true), 'Penerima antrean scope prodi harus mencakup Admin Prodi legacy (2).');

        // 3. Pengajuan Dosen (prodi_id = 0, jurusan_id = 1) masuk checking_staff -> notifikasi ke Staff TU Jurusan (911) & Keuangan (912)
        $subCode = 'TEST-I06-DOSEN-SUB-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Notifikasi Pengajuan Dosen',
                'document_type_id'           => 1, // review_scope = jurusan
                'created_by'                 => 7, // Dosen JTIK (unit 1)
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 7,
                'applicant_academic_unit_id' => 1,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [],
            7,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $notifiedUids = array_map(
            'intval',
            $this->db->query("SELECT user_id FROM notifications WHERE document_id = {$docId}")->fetchAll(PDO::FETCH_COLUMN)
        );
        $this->assertTrue(in_array(911, $notifiedUids, true), 'Pengajuan Dosen pada checking_staff harus mengirim notifikasi ke Staff TU Jurusan (911).');
        $this->assertTrue(in_array(912, $notifiedUids, true), 'Pengajuan Dosen pada checking_staff harus mengirim notifikasi ke Staff TU Keuangan (912).');
    }

    /**
     * Seam 3c, 3d, 3e:
     * - forwardByStaff() mengirim notifikasi ke pemohon (applicant_user_id).
     * - Intermediate signStep() mengirim notifikasi ke approver/penandatangan langkah berikutnya.
     * - Final signStep() mengirim notifikasi ke Subjek Pemohon DAN Staff TU pembuat (terdeduplikasi).
     */
    public function testWorkflowNotificationsForForwardIntermediateSignAndFinalSignDeduplicated(): void {
        $subCode = 'TEST-I06-NOTIF-' . strtoupper(bin2hex(random_bytes(4)));
        $pdfPath = sys_get_temp_dir() . '/issue06_multi_sign_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfPath;
        $this->createMinimalPdfWithText($pdfPath, '{{nomor_surat}} {{ttd_1}} {{ttd_2}} {{qr_verifikasi}}');

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Notifikasi Alur Lengkap',
                'document_type_id'           => 2, // Prodi TI
                'created_by'                 => 2, // Staff TU pembuat (atas nama Mahasiswa 1)
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3, // Kaprodi (sign 1)
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => 4, // Kajur (sign 2 / final)
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_2}}',
                ],
            ],
            2,
            $pdfPath,
            (int) filesize($pdfPath)
        );
        $this->cleanupDocIds[] = $docId;

        // Bersihkan notifikasi dari createSubmission agar mudah diverifikasi per tahap
        $this->db->exec("DELETE FROM notifications WHERE document_id = {$docId}");

        // (c) forwardByStaff() harus memberi notifikasi ke pemohon (user 1) & langkah 1 (user 3)
        DocumentWorkflow::forwardByStaff($docId, 2, null, 'Berkas lengkap, diteruskan.');
        $afterForward = array_map(
            'intval',
            $this->db->query("SELECT user_id FROM notifications WHERE document_id = {$docId}")->fetchAll(PDO::FETCH_COLUMN)
        );
        $this->assertTrue(in_array(3, $afterForward, true), 'forwardByStaff() harus mengirim notifikasi ke pejabat langkah 1 (user 3).');
        $this->assertTrue(in_array(1, $afterForward, true), 'forwardByStaff() harus mengirim notifikasi ke pemohon (user 1).');

        // Bersihkan lalu jalankan intermediate signStep (step 1 oleh user 3)
        $this->db->exec("DELETE FROM notifications WHERE document_id = {$docId}");
        DocumentWorkflow::signStep($docId, 1, 3, 'password123', hash('sha256', 'STEP1-SIG'));

        // Catat file intermediate agar dibersihkan saat tearDown
        $midPath = (string) $this->db->query("SELECT file_path FROM documents WHERE id = {$docId}")->fetchColumn();
        $midAbs = DocumentWorkflow::resolveStoredFilePath($midPath);
        if ($midAbs !== null) {
            $this->cleanupFiles[] = $midAbs;
        }

        // (d) Intermediate signStep() harus memberi notifikasi ke penandatangan berikutnya (user 4)
        $afterMidSign = array_map(
            'intval',
            $this->db->query("SELECT user_id FROM notifications WHERE document_id = {$docId}")->fetchAll(PDO::FETCH_COLUMN)
        );
        $this->assertTrue(in_array(4, $afterMidSign, true), 'Intermediate signStep() harus mengirim notifikasi ke approver/penandatangan langkah berikutnya (user 4).');

        // Bersihkan lalu jalankan final signStep (step 2 oleh user 4)
        $this->db->exec("DELETE FROM notifications WHERE document_id = {$docId}");
        DocumentWorkflow::signStep($docId, 2, 4, 'password123', hash('sha256', 'STEP2-SIG'));

        $finalPath = (string) $this->db->query("SELECT file_path FROM documents WHERE id = {$docId}")->fetchColumn();
        $finalAbs = DocumentWorkflow::resolveStoredFilePath($finalPath);
        if ($finalAbs !== null) {
            $this->cleanupFiles[] = $finalAbs;
        }

        // (e) Final signStep() harus memberi notifikasi ke Subjek Pemohon (1) DAN Staff TU pembuat (2), terdeduplikasi
        $afterFinalSign = array_map(
            'intval',
            $this->db->query("SELECT user_id FROM notifications WHERE document_id = {$docId}")->fetchAll(PDO::FETCH_COLUMN)
        );
        $this->assertTrue(in_array(1, $afterFinalSign, true), 'Final signStep() harus mengirim notifikasi ke Subjek Pemohon (user 1).');
        $this->assertTrue(in_array(2, $afterFinalSign, true), 'Final signStep() harus mengirim notifikasi ke Staff TU pembuat dokumen (user 2).');
        $this->assertEquals(count(array_unique($afterFinalSign)), count($afterFinalSign), 'Notifikasi final signStep() tidak boleh menduplikasi penerima.');
    }

    /**
     * Seam 3f: Resolusi target_url Notifikasi Dosen dan tiket Staff TU selalu menuju halaman valid (bebas 404).
     */
    public function testNotificationTargetUrlResolvesValidNon404PagesForDosenAndStaffTickets(): void {
        $controller = new \App\Controllers\NotificationController();
        $ref = new \ReflectionMethod($controller, 'resolveTargetUrl');
        $ref->setAccessible(true);

        // 1. Dokumen selesai/ditolak/ditarik untuk Dosen tidak boleh mengarah ke /dosen/perlu-tindakan/dokumen/{id} (404), harus ke /dosen/riwayat
        $signedUrl = (string) $ref->invoke($controller, [
            'document_id'        => 5034,
            'document_status'    => 'signed',
            'has_pending_step'   => 0,
            'linked_ticket_id'   => null,
            'title'              => 'Dokumen Telah Ditandatangani',
            'message'            => 'Surat Anda telah selesai disahkan.',
        ], 'dosen', 3);
        $this->assertTrue(str_contains($signedUrl, '/dosen/riwayat'), "Notifikasi dokumen selesai untuk Dosen harus menuju /dosen/riwayat, didapat: {$signedUrl}");

        // 2. Dokumen aktif di antrean Dosen -> /dosen/perlu-tindakan/dokumen/{id}
        $pendingUrl = (string) $ref->invoke($controller, [
            'document_id'        => 5012,
            'document_status'    => 'in_verification',
            'has_pending_step'   => 1,
            'linked_ticket_id'   => null,
            'title'              => 'Dokumen Perlu Tindakan',
            'message'            => 'Dokumen melangkah ke antrean Anda',
        ], 'dosen', 3);
        $this->assertTrue(str_contains($pendingUrl, '/dosen/perlu-tindakan/dokumen/5012'), "Notifikasi antrean aktif Dosen harus menuju detail tindakan, didapat: {$pendingUrl}");

        // 3. Notifikasi Tiket Permintaan Dosen (dengan linked_ticket_id atau tanpa document_id) -> /dosen/minta-surat/{id} atau /dosen/minta-surat
        $ticketDosenUrl = (string) $ref->invoke($controller, [
            'document_id'        => null,
            'document_status'    => null,
            'has_pending_step'   => 0,
            'linked_ticket_id'   => 5001,
            'title'              => 'Surat Permintaan Siap',
            'message'            => 'Permintaan surat (REQ-2026-5001) telah selesai diproses oleh Staff TU.',
        ], 'dosen', 7);
        $this->assertTrue(str_contains($ticketDosenUrl, '/dosen/minta-surat/5001'), "Notifikasi tiket Dosen harus menuju /dosen/minta-surat/5001, didapat: {$ticketDosenUrl}");

        // 4. Notifikasi Tiket Permintaan Dosen baru untuk Staff TU (document_id = NULL) -> /staff/permintaan-dosen/{id} atau /staff/permintaan-dosen
        $ticketStaffUrl = (string) $ref->invoke($controller, [
            'document_id'        => null,
            'document_status'    => null,
            'has_pending_step'   => 0,
            'linked_ticket_id'   => 5001,
            'title'              => 'Permintaan Surat Baru dari Dosen',
            'message'            => 'Dosen mengajukan permohonan surat dinas (REQ-2026-5001)',
        ], 'staff_tu', 2);
        $this->assertTrue(str_contains($ticketStaffUrl, '/staff/permintaan-dosen/5001'), "Notifikasi tiket baru untuk Staff TU harus menuju /staff/permintaan-dosen/5001, didapat: {$ticketStaffUrl}");

        // 5. Regresi: Approver Dosen B (user 3) pada dokumen yang tertaut tiket milik Dosen A (user 7)
        //    TIDAK boleh diarahkan ke /dosen/minta-surat/{ticketId} milik Dosen A, harus ke /dosen/riwayat.
        $subCode = 'TEST-I06-TICKET-OWN-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Kepemilikan Tiket Notifikasi Dosen',
                'document_type_id'           => 1,
                'created_by'                 => 911,
                'applicant_type'             => 'dosen',
                'applicant_user_id'          => 7, // Dosen A (pemohon tiket)
                'applicant_academic_unit_id' => 1,
                'route_type'                 => 'pejabat',
                'status'                     => 'signed',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3, // Dosen B (approver)
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            911,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $reqCode = 'REQ-I06-' . strtoupper(bin2hex(random_bytes(3)));
        $stmtTicket = $this->db->prepare("
            INSERT INTO permintaan_dosen (
                request_code, requester_id, document_type_id, title, purpose, directed_to, target_academic_unit_id,
                status, related_document_id, created_at, updated_at
            ) VALUES (
                :code, 7, 1, 'Surat Tugas Uji', 'Uji kepemilikan notifikasi', 'Staff TU Jurusan', 1,
                'selesai', :doc_id, NOW(), NOW()
            ) RETURNING id
        ");
        $stmtTicket->execute(['code' => $reqCode, 'doc_id' => $docId]);
        $ticketId = (int) $stmtTicket->fetchColumn();

        $notifModel = new \App\Models\Notification();
        $notifApproverId = $notifModel->createNotification(3, 'Dokumen Masuk', 'Dokumen telah Anda tanda tangani.', $docId);
        $notifRequesterId = $notifModel->createNotification(7, 'Tiket Permintaan Dosen Selesai', "Tiket {$reqCode} selesai.", $docId);

        try {
            $approverNotifs = $notifModel->getRecentByUser(3, 5);
            $approverRow = null;
            foreach ($approverNotifs as $row) {
                if ((int) ($row['id'] ?? 0) === $notifApproverId) {
                    $approverRow = $row;
                    break;
                }
            }
            $this->assertTrue($approverRow !== null, 'Notifikasi approver Dosen B harus ditemukan.');
            $approverUrl = (string) $ref->invoke($controller, $approverRow, 'dosen', 3);
            $this->assertTrue(
                str_contains($approverUrl, '/dosen/riwayat'),
                "Approver Dosen B pada dokumen bertiket milik Dosen A harus diarahkan ke /dosen/riwayat (bukan tiket Dosen A), didapat: {$approverUrl}"
            );

            $requesterNotifs = $notifModel->getRecentByUser(7, 5);
            $requesterRow = null;
            foreach ($requesterNotifs as $row) {
                if ((int) ($row['id'] ?? 0) === $notifRequesterId) {
                    $requesterRow = $row;
                    break;
                }
            }
            $this->assertTrue($requesterRow !== null, 'Notifikasi pemohon Dosen A harus ditemukan.');
            $requesterUrl = (string) $ref->invoke($controller, $requesterRow, 'dosen', 7);
            $this->assertTrue(
                str_contains($requesterUrl, '/dosen/minta-surat/' . $ticketId),
                "Pemohon Dosen A harus diarahkan ke /dosen/minta-surat/{$ticketId}, didapat: {$requesterUrl}"
            );
        } finally {
            $this->db->prepare("DELETE FROM notifications WHERE id IN (:id1, :id2)")
                ->execute(['id1' => $notifApproverId, 'id2' => $notifRequesterId]);
            $this->db->prepare("DELETE FROM permintaan_dosen WHERE id = :tid")
                ->execute(['tid' => $ticketId]);
        }
    }

    /**
     * Seam 4a: Ekstraksi nomor surat dari PDF mengenali format berawalan angka (0001/...)
     * dan URL /verifikasi?code=... dikenali baik oleh PdfSigner maupun Document::verifyPublicDocument().
     */
    public function testPublicVerificationExtractsNumericLetterNumberAndVerifikasiUrl(): void {
        $pdfPath = sys_get_temp_dir() . '/issue06_verif_extract_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $pdfPath;
        $this->createMinimalPdfWithText($pdfPath, 'Nomor: 0001/TI/SK-AKTIF/X/2026 https://signet.pnj.ac.id/verifikasi?code=PGJ-2026-8899');

        $codes = \App\Helpers\PdfSigner::extractVerificationCodes($pdfPath);
        $this->assertTrue(
            in_array('0001/TI/SK-AKTIF/X/2026', $codes, true),
            'PdfSigner::extractVerificationCodes() harus mengenali Nomor Surat Resmi berawalan angka (0001/TI/SK-AKTIF/X/2026). Didapat: ' . json_encode($codes)
        );
        $this->assertTrue(
            in_array('PGJ-2026-8899', $codes, true),
            'PdfSigner::extractVerificationCodes() harus mengenali URL /verifikasi?code=PGJ-2026-8899. Didapat: ' . json_encode($codes)
        );

        // Uji Document::verifyPublicDocument() mengenali input URL /verifikasi?code=...
        $subCode = 'TEST-I06-VERIF-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji URL Verifikasi Publik',
                'document_type_id'           => 2,
                'created_by'                 => 2,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'waiting_signature',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            2,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        $docModel = new \App\Models\Document();
        $found = $docModel->verifyPublicDocument('https://signet.pnj.ac.id/verifikasi?code=' . $subCode);
        $this->assertTrue($found !== null && (int) ($found['id'] ?? 0) === $docId, 'Document::verifyPublicDocument() harus mengenali URL /verifikasi?code=...');
    }

    /**
     * Seam 4b:
     * - Layout publik merender pesan galat flash (alert.php).
     * - unit_internal menampilkan nama unit (bukan nama pribadi pembuat/Staff TU).
     * - Pemeriksa awal tidak keliru jatuh ke pembuat dokumen (d.created_by).
     * - Langkah belum tercapai pada dokumen ditolak/ditarik menampilkan "Dihentikan" (ADR-0020).
     */
    public function testPublicVerificationUnitInternalNameCheckerNoCreatorFallbackAndDihentikan(): void {
        // 1. Layout publik harus merender pesan galat flash (alert.php) secara nyata saat dirender
        $_SESSION['flash'] = ['danger' => 'Uji pesan galat flash layout publik'];
        $isLandingView = true;
        $title = 'Verifikasi Dokumen';
        $content = '<div>Konten Uji</div>';
        ob_start();
        include BASE_PATH . '/app/Views/layouts/public.php';
        $publicHtml = (string) ob_get_clean();
        $this->assertTrue(
            str_contains($publicHtml, 'Uji pesan galat flash layout publik'),
            'app/Views/layouts/public.php harus merender pesan galat flash secara nyata.'
        );

        // 2. Buat dokumen unit_internal tanpa langkah staff_tu, lalu tolak di step 1 (step 2 tetap pending)
        $subCode = 'TEST-I06-UI-' . strtoupper(bin2hex(random_bytes(4)));
        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Verifikasi Unit Internal & Dihentikan',
                'document_type_id'           => 2,
                'created_by'                 => 2, // Admin Prodi Teknik Informatika
                'applicant_type'             => 'unit_internal',
                'applicant_user_id'          => 2,
                'applicant_academic_unit_id' => 2, // Teknik Informatika
                'route_type'                 => 'pejabat',
                'status'                     => 'in_verification',
                'current_step'               => 1,
            ],
            [
                [
                    'step_order'       => 1,
                    'approver_user_id' => 3,
                    'role_type'        => 'verifikator',
                    'role_label'       => 'Kaprodi',
                    'action_type'      => 'verify',
                ],
                [
                    'step_order'       => 2,
                    'approver_user_id' => 4,
                    'role_type'        => 'penandatangan',
                    'role_label'       => 'Kajur',
                    'action_type'      => 'sign',
                    'signature_marker' => '{{ttd_1}}',
                ],
            ],
            2,
            'uploads/nonexistent_dummy.pdf',
            1024
        );
        $this->cleanupDocIds[] = $docId;

        DocumentWorkflow::rejectDocument($docId, 3, 'Data tidak lengkap', 1);

        $docModel = new \App\Models\Document();
        $document = $docModel->verifyPublicDocument($subCode);
        $this->assertTrue($document !== null, 'Dokumen uji harus ditemukan oleh verifyPublicDocument().');

        // unit_internal menampilkan nama unit (Teknik Informatika), bukan nama staf pembuat
        $this->assertTrue(
            str_contains((string) ($document['submitter_name'] ?? ''), 'Teknik Informatika')
                && !str_contains((string) ($document['submitter_name'] ?? ''), 'Admin Prodi'),
            "submitter_name untuk unit_internal harus nama unit, didapat: " . ($document['submitter_name'] ?? '')
        );

        // Pemeriksa awal tidak boleh keliru jatuh ke pembuat dokumen (st.name)
        $this->assertEquals(
            '-',
            (string) ($document['verifier_staff_name'] ?? ''),
            'verifier_staff_name tidak boleh jatuh ke nama pembuat dokumen saat tidak ada langkah pemeriksaan Staff TU.'
        );

        // Render view verifikasi untuk memeriksa label "Dihentikan" (ADR-0020), nama unit, & DIPERIKSA OLEH
        $searched = true;
        $searchCode = $subCode;
        $activeTab = 'code';
        $pdfFilename = '';
        $isFileVerified = false;
        $verificationSteps = $docModel->getVerificationSteps($docId);
        $signatures = $docModel->getSignatures($docId);
        $statusType = 'rejected';

        ob_start();
        include BASE_PATH . '/app/Views/mahasiswa/verification/index.php';
        $html = (string) ob_get_clean();

        $this->assertTrue(str_contains($html, 'Dihentikan'), 'Langkah belum tercapai pada dokumen ditolak harus menampilkan label "Dihentikan" (ADR-0020).');
        $this->assertTrue(!str_contains($html, '>Menunggu<'), 'Langkah belum tercapai pada dokumen ditolak tidak boleh menampilkan "Menunggu".');
        $this->assertTrue(!str_contains($html, 'Admin Prodi Teknik Informatika'), 'DIPERIKSA OLEH tidak boleh jatuh ke nama pembuat dokumen.');

        // Verifikasi juga status 'withdrawn' menampilkan "Dihentikan" pada langkah belum tercapai
        $statusType = 'withdrawn';
        ob_start();
        include BASE_PATH . '/app/Views/mahasiswa/verification/index.php';
        $withdrawnHtml = (string) ob_get_clean();
        $this->assertTrue(str_contains($withdrawnHtml, 'Dihentikan'), 'Langkah belum tercapai pada dokumen ditarik (withdrawn) harus menampilkan label "Dihentikan" (ADR-0020).');
        $this->assertTrue(!str_contains($withdrawnHtml, '>Menunggu<'), 'Langkah belum tercapai pada dokumen ditarik tidak boleh menampilkan "Menunggu".');
    }

    /**
     * Seam 4c: Penyeragaman branding PNJ (bebas "Politeknik Negeri Batam" / "Batam")
     * dan salinan kontak akun nonaktif saat login mengarah ke Master Admin.
     */
    public function testBrandingAndLoginContactCopyStandardizedToPnjAndMasterAdmin(): void {
        $authControllerSrc = (string) file_get_contents(BASE_PATH . '/app/Controllers/AuthController.php');
        $this->assertTrue(
            str_contains($authControllerSrc, 'Hubungi Master Admin')
                && !str_contains($authControllerSrc, 'Hubungi bagian Tata Usaha'),
            'Pesan akun nonaktif pada AuthController::login() harus mengarahkan pengguna ke Master Admin.'
        );

        $stampJs = (string) file_get_contents(BASE_PATH . '/bin/stamp_pdf.js');
        $this->assertTrue(
            stripos($stampJs, 'batam') === false,
            'bin/stamp_pdf.js tidak boleh mengandung teks Batam.'
        );
    }
}
