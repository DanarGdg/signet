<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;
use App\Models\Archive;
use App\Models\Document;
use App\Models\DocumentType;
use App\Services\DocumentWorkflow;
use App\Services\StudentProposedFlowService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;
use Throwable;

class SysLainnyaConditionalLetterNumberAndFinalizationE2ETest {
    private PDO $db;
    private array $cleanupDocIds = [];
    private array $cleanupFiles = [];
    private array $cleanupUsers = [];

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
            'testFinalizingSysLainnyaWithNomorSuratAllocatesNumberForApplicantProdiAndStampsPdf',
            'testFinalizingSysLainnyaWithoutNomorSuratOrQrCompletesSignedWithoutAllocatingNumber',
            'testStaffRevisionAddingOrRemovingNomorSuratAndInsertingVerifikatorDrivesFinalAllocation',
            'testArchiveLedgerAndVerificationHandleSignedWaitingAndRejectedSysLainnya',
        ];

        foreach ($methods as $method) {
            $this->setUp();
            try {
                $this->$method();
                $this->tearDown();
                $results[$method] = ['passed' => true];
            } catch (Throwable $e) {
                $this->tearDown();
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')',
                ];
            }
        }

        return $results;
    }

    private function setUp(): void {
        $this->cleanupDocIds = [];
        $this->cleanupFiles = [];
        $this->cleanupUsers = [];
    }

    private function tearDown(): void {
        if ($this->cleanupDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupUsers as $uid => $orig) {
            if ($orig['existed']) {
                $this->db->prepare('UPDATE user_signature_credentials SET pin_hash = :pin, signature_image = :img WHERE user_id = :id')
                    ->execute(['pin' => $orig['pin_hash'], 'img' => $orig['signature_image'], 'id' => $uid]);
            } else {
                $this->db->prepare('DELETE FROM user_signature_credentials WHERE user_id = :id')
                    ->execute(['id' => $uid]);
            }
        }
        $this->cleanupUsers = [];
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

    public function testFinalizingSysLainnyaWithNomorSuratAllocatesNumberForApplicantProdiAndStampsPdf(): void {
        [$student, $prodiId, $staffId, $structPos, $lecturerUserId, $structUserId] = $this->prepareProdiWorkflowActors();

        $pdfPath = $this->createPdfWithMarkers([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 220],
            ['text' => '{{qr_verifikasi}}', 'x' => 100, 'y' => 100],
        ]);

        $proposedFlow = [
            ['type' => 'dosen', 'user_id' => $lecturerUserId],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ];
        $docId = $this->createSysLainnyaDocument($student, $pdfPath, $proposedFlow, 1);

        $this->assertTrue(
            DocumentWorkflow::forwardByStaff($docId, $staffId, null, 'Teruskan ke penandatangan'),
            'Staff TU harus dapat meneruskan pengajuan SYS-LAINNYA.'
        );

        // Penandatangan 1 (Dosen) -> intermediate step
        $alloc1 = DocumentWorkflow::signStep($docId, 1, $lecturerUserId, '123456', hash('sha256', 'sig1-' . $docId));
        $this->assertSame('', $alloc1, 'Langkah penandatangan pertama tidak boleh mengalokasikan nomor surat.');

        $afterStep1 = $this->fetchDocumentRow($docId);
        $this->assertSame('waiting_signature', (string) $afterStep1['status'], 'Status setelah penandatangan 1 harus waiting_signature.');
        $this->assertSame(2, (int) $afterStep1['current_step'], 'current_step harus berpindah ke 2.');
        if (!empty($afterStep1['file_path'])) {
            $this->trackStoredFile((string) $afterStep1['file_path']);
        }

        // Penandatangan 2 (Jabatan Struktural) -> final step
        $alloc2 = DocumentWorkflow::signStep($docId, 2, $structUserId, '123456', hash('sha256', 'sig2-' . $docId));
        $this->assertTrue(trim($alloc2) !== '', 'Penandatangan terakhir pada SYS-LAINNYA dengan {{nomor_surat}} wajib mengalokasikan Nomor Surat Resmi.');

        $finalDoc = $this->fetchDocumentRow($docId);
        $this->assertSame('signed', (string) $finalDoc['status'], 'Status dokumen final harus signed.');
        $this->assertSame($alloc2, (string) ($finalDoc['letter_number'] ?? ''), 'Kolom documents.letter_number harus menyimpan nomor surat teralokasi.');
        $this->trackStoredFile((string) $finalDoc['file_path']);

        // Pastikan letter_numbers tercatat atas nama Unit Akademik Prodi pemohon
        $stmtLn = $this->db->prepare('SELECT academic_unit_id, letter_number FROM letter_numbers WHERE document_id = :id');
        $stmtLn->execute(['id' => $docId]);
        $lnRow = $stmtLn->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(is_array($lnRow), 'Baris letter_numbers harus tercipta untuk dokumen SYS-LAINNYA dengan {{nomor_surat}}.');
        $this->assertSame($prodiId, (int) $lnRow['academic_unit_id'], 'Nomor surat harus diterbitkan atas nama Unit Akademik Prodi pemohon.');
        $this->assertSame($alloc2, (string) $lnRow['letter_number'], 'Nomor surat di letter_numbers harus sama dengan hasil alokasi.');

        // Verifikasi isi PDF final: nomor surat tertempel, marker {{ttd_1}}, {{ttd_2}}, {{nomor_surat}}, {{qr_verifikasi}} sudah tidak tampak
        $finalAbsPath = DocumentWorkflow::resolveStoredFilePath((string) $finalDoc['file_path']);
        $this->assertTrue($finalAbsPath !== null && is_file($finalAbsPath), 'Berkas PDF final harus ada di disk.');
        $finalText = $this->extractPdfText($finalAbsPath);
        $this->assertTrue(str_contains($finalText, $alloc2), 'Berkas PDF final harus memuat teks nomor surat teralokasi.');
        $scanFinal = PdfSigner::scanMarkers($finalAbsPath, ['{{ttd_1}}', '{{ttd_2}}', '{{nomor_surat}}', '{{qr_verifikasi}}']);
        $remainingMarkers = array_filter($scanFinal['markers'] ?? [], static fn($coord): bool => $coord !== null);
        $this->assertSame([], $remainingMarkers, 'Semua marker termasuk {{nomor_surat}} dan {{qr_verifikasi}} harus sudah tertutup stempel di PDF final.');

        // Verifikasi Dokumen (dengan QR / kode nomor surat & submission_code)
        $docModel = new Document();
        $verifiedByNomor = $docModel->verifyPublicDocument($alloc2);
        $this->assertTrue($verifiedByNomor !== null && (int) $verifiedByNomor['id'] === $docId, 'Dokumen SYS-LAINNYA harus dapat diverifikasi menggunakan nomor surat teralokasi.');
        $verifiedByCode = $docModel->verifyPublicDocument((string) $finalDoc['submission_code']);
        $this->assertTrue($verifiedByCode !== null && (int) $verifiedByCode['id'] === $docId, 'Dokumen SYS-LAINNYA harus dapat diverifikasi menggunakan submission_code.');
    }

    public function testFinalizingSysLainnyaWithoutNomorSuratOrQrCompletesSignedWithoutAllocatingNumber(): void {
        [$student, $prodiId, $staffId, $structPos, $lecturerUserId, $structUserId] = $this->prepareProdiWorkflowActors();

        $seqBefore = $this->fetchMaxSequenceForUnit($prodiId);
        $countBefore = $this->countLetterNumbersForUnit($prodiId);

        $pdfPath = $this->createPdfWithMarkers([
            ['text' => 'Dokumen tanpa nomor surat dan tanpa QR', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 220],
        ]);

        $docId = $this->createSysLainnyaDocument($student, $pdfPath, [
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
            ['type' => 'dosen', 'user_id' => $lecturerUserId],
        ], 0);

        $this->assertTrue(DocumentWorkflow::forwardByStaff($docId, $staffId, null, 'Teruskan tanpa nomor'), 'Staff TU harus dapat meneruskan.');

        $alloc1 = DocumentWorkflow::signStep($docId, 1, $structUserId, '123456', hash('sha256', 'no-num-1-' . $docId));
        $this->assertSame('', $alloc1, 'Penandatangan 1 tidak boleh mengalokasikan nomor surat.');
        $afterStep1 = $this->fetchDocumentRow($docId);
        if (!empty($afterStep1['file_path'])) {
            $this->trackStoredFile((string) $afterStep1['file_path']);
        }

        $alloc2 = DocumentWorkflow::signStep($docId, 2, $lecturerUserId, '123456', hash('sha256', 'no-num-2-' . $docId));
        $this->assertSame('', $alloc2, 'Finalisasi SYS-LAINNYA tanpa {{nomor_surat}} tidak boleh mengalokasikan nomor surat.');

        $finalDoc = $this->fetchDocumentRow($docId);
        $this->assertSame('signed', (string) $finalDoc['status'], 'Status akhir harus signed.');
        $this->assertSame(null, $finalDoc['letter_number'], 'documents.letter_number harus tetap NULL.');
        $this->trackStoredFile((string) $finalDoc['file_path']);

        $this->assertSame($seqBefore, $this->fetchMaxSequenceForUnit($prodiId), 'Urutan nomor surat tidak boleh bertambah saat {{nomor_surat}} tidak ada.');
        $this->assertSame($countBefore, $this->countLetterNumbersForUnit($prodiId), 'Jumlah baris letter_numbers tidak boleh bertambah.');

        $finalAbsPath = DocumentWorkflow::resolveStoredFilePath((string) $finalDoc['file_path']);
        $this->assertTrue($finalAbsPath !== null && is_file($finalAbsPath), 'PDF final harus ada di disk.');
        $scanFinal = PdfSigner::scanMarkers($finalAbsPath, ['{{ttd_1}}', '{{ttd_2}}']);
        $remaining = array_filter($scanFinal['markers'] ?? [], static fn($coord): bool => $coord !== null);
        $this->assertSame([], $remaining, 'Marker {{ttd_1}} dan {{ttd_2}} harus tertutup stempel.');

        $qrCodes = PdfSigner::extractVerificationCodes($finalAbsPath);
        $this->assertSame([], $qrCodes, 'PDF tanpa {{qr_verifikasi}} tidak boleh ditempeli QR verifikasi.');

        // Verifikasi Dokumen tetap berfungsi tanpa QR (melalui submission_code & SHA-256)
        $docModel = new Document();
        $verifiedByCode = $docModel->verifyPublicDocument((string) $finalDoc['submission_code']);
        $this->assertTrue($verifiedByCode !== null && (int) $verifiedByCode['id'] === $docId, 'Dokumen tanpa QR harus dapat diverifikasi via submission_code.');
        $finalHash = hash_file('sha256', $finalAbsPath);
        $verifiedByHash = $docModel->verifyPublicDocument((string) $finalHash);
        $this->assertTrue($verifiedByHash !== null && (int) $verifiedByHash['id'] === $docId, 'Dokumen tanpa QR harus dapat diverifikasi via hash SHA-256.');
    }

    public function testStaffRevisionAddingOrRemovingNomorSuratAndInsertingVerifikatorDrivesFinalAllocation(): void {
        [$student, $prodiId, $staffId, $structPos, $lecturerUserId, $structUserId] = $this->prepareProdiWorkflowActors();

        // Skenario A: Awalnya TANPA {{nomor_surat}}, lalu Staff TU mengunggah revisi yang MENAMBAHKAN {{nomor_surat}},
        // dan menyisipkan Verifikator sebelum 2 Penandatangan.
        $pdfInitialA = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 220],
        ]);
        $docIdA = $this->createSysLainnyaDocument($student, $pdfInitialA, [
            ['type' => 'dosen', 'user_id' => $lecturerUserId],
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ], 0);

        $pdfWithNomorRev = $this->createPdfWithMarkers([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
            ['text' => '{{ttd_2}}', 'x' => 350, 'y' => 220],
        ]);
        $revRelA = $this->copyToPublicUploads($pdfWithNomorRev, 'rev_add_nomor');
        DocumentWorkflow::uploadStaffRevision($docIdA, $staffId, $revRelA, (int) filesize(BASE_PATH . '/public/' . $revRelA), 'Tambah {{nomor_surat}}');

        $customizedSteps = [
            [
                'step_order'       => 1,
                'role_type'        => 'verifikator',
                'action_type'      => 'verify',
                'role_label'       => 'Verifikator Akademik',
                'approver_user_id' => $lecturerUserId,
                'signature_marker' => null,
            ],
            [
                'step_order'       => 2,
                'role_type'        => 'penandatangan',
                'action_type'      => 'sign',
                'role_label'       => DocumentType::ROLE_DOSEN,
                'approver_user_id' => $lecturerUserId,
                'signature_marker' => '{{ttd_1}}',
            ],
            [
                'step_order'       => 3,
                'role_type'        => 'penandatangan',
                'action_type'      => 'sign',
                'role_label'       => (string) $structPos['name'],
                'approver_user_id' => $structUserId,
                'signature_marker' => '{{ttd_2}}',
            ],
        ];
        $this->assertTrue(DocumentWorkflow::forwardByStaff($docIdA, $staffId, $customizedSteps, 'Sisipkan Verifikator'), 'Staff TU harus dapat meneruskan dengan Verifikator sisipan.');

        $afterForwardA = $this->fetchDocumentRow($docIdA);
        $this->assertSame('in_verification', (string) $afterForwardA['status'], 'Status setelah diteruskan dengan Verifikator harus in_verification.');

        DocumentWorkflow::approveStep($docIdA, 1, $lecturerUserId, 'ACC Verifikator');
        $afterVerifyA = $this->fetchDocumentRow($docIdA);
        $this->assertSame('waiting_signature', (string) $afterVerifyA['status'], 'Status setelah Verifikator ACC harus waiting_signature.');

        DocumentWorkflow::signStep($docIdA, 2, $lecturerUserId, '123456', hash('sha256', 'revA-1-' . $docIdA));
        $afterSign1A = $this->fetchDocumentRow($docIdA);
        if (!empty($afterSign1A['file_path'])) {
            $this->trackStoredFile((string) $afterSign1A['file_path']);
        }

        $allocA = DocumentWorkflow::signStep($docIdA, 3, $structUserId, '123456', hash('sha256', 'revA-2-' . $docIdA));
        $this->assertTrue(trim($allocA) !== '', 'Revisi Staff TU yang menambahkan {{nomor_surat}} wajib memicu alokasi nomor surat saat finalisasi.');
        $finalDocA = $this->fetchDocumentRow($docIdA);
        $this->trackStoredFile((string) $finalDocA['file_path']);
        $this->assertSame($allocA, (string) $finalDocA['letter_number'], 'letter_number dokumen A harus terisi hasil alokasi.');

        // Skenario B: Awalnya MEMUAT {{nomor_surat}}, lalu Staff TU mengunggah revisi yang MENGHAPUS {{nomor_surat}}.
        $pdfInitialB = $this->createPdfWithMarkers([
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
        ]);
        $docIdB = $this->createSysLainnyaDocument($student, $pdfInitialB, [
            ['type' => 'structural', 'position_id' => (int) $structPos['position_id']],
        ], 1);

        $pdfWithoutNomorRev = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
        ]);
        $revRelB = $this->copyToPublicUploads($pdfWithoutNomorRev, 'rev_del_nomor');
        DocumentWorkflow::uploadStaffRevision($docIdB, $staffId, $revRelB, (int) filesize(BASE_PATH . '/public/' . $revRelB), 'Hapus {{nomor_surat}}');

        DocumentWorkflow::forwardByStaff($docIdB, $staffId, null, 'Teruskan tanpa nomor');
        $allocB = DocumentWorkflow::signStep($docIdB, 1, $structUserId, '123456', hash('sha256', 'revB-1-' . $docIdB));
        $this->assertSame('', $allocB, 'Revisi Staff TU yang menghapus {{nomor_surat}} tidak boleh mengalokasikan nomor surat saat finalisasi.');
        $finalDocB = $this->fetchDocumentRow($docIdB);
        $this->trackStoredFile((string) $finalDocB['file_path']);
        $this->assertSame('signed', (string) $finalDocB['status'], 'Dokumen B harus selesai signed.');
        $this->assertSame(null, $finalDocB['letter_number'], 'Dokumen B tidak boleh memiliki letter_number.');
    }

    public function testArchiveLedgerAndVerificationHandleSignedWaitingAndRejectedSysLainnya(): void {
        [$student, $prodiId, $staffId, , $lecturerUserId] = $this->prepareProdiWorkflowActors();

        // 1. Dokumen waiting_signature di Buku Besar Arsip
        $pdfWait = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
        ]);
        $docWaitId = $this->createSysLainnyaDocument($student, $pdfWait, [
            ['type' => 'dosen', 'user_id' => $lecturerUserId],
        ], 0);
        DocumentWorkflow::forwardByStaff($docWaitId, $staffId, null, 'Menunggu TTD');
        $docWaitRow = $this->fetchDocumentRow($docWaitId);

        $stmtParent = $this->db->prepare('SELECT parent_id FROM academic_units WHERE id = :id');
        $stmtParent->execute(['id' => $prodiId]);
        $jurusanId = (int) $stmtParent->fetchColumn();
        $unitScope = ['unit_type' => 'prodi', 'unit_id' => $prodiId, 'jurusan_id' => $jurusanId];

        $archive = new Archive();
        $waitingRows = $archive->getArchives('menunggu_ttd', (string) $docWaitRow['submission_code'], 'semua', 'semua', 'semua', 20, 0, $unitScope);
        $waitingIds = array_map(static fn(array $r): int => (int) ($r['document_id'] ?? $r['id'] ?? 0), $waitingRows);
        $this->assertTrue(in_array($docWaitId, $waitingIds, true), 'Dokumen SYS-LAINNYA berstatus waiting_signature harus muncul di Buku Besar Arsip.');

        // 2. Penolakan Dokumen permanen pada tahap penandatangan
        $this->assertTrue(
            DocumentWorkflow::rejectDocument($docWaitId, $lecturerUserId, 'Isi surat bebas template tidak sesuai ketentuan', 1),
            'Penolakan Dokumen permanen harus berhasil.'
        );
        $rejectedRow = $this->fetchDocumentRow($docWaitId);
        $this->assertSame('rejected', (string) $rejectedRow['status'], 'Status setelah Penolakan Dokumen permanen harus rejected.');

        $rejectedRows = $archive->getArchives('dibatalkan', (string) $rejectedRow['submission_code'], 'semua', 'semua', 'semua', 20, 0, $unitScope);
        $rejectedIds = array_map(static fn(array $r): int => (int) ($r['document_id'] ?? $r['id'] ?? 0), $rejectedRows);
        $this->assertTrue(in_array($docWaitId, $rejectedIds, true), 'Dokumen SYS-LAINNYA yang ditolak permanen harus tercatat di Buku Besar Arsip (dibatalkan).');

        $detailRejected = $archive->getDetail($docWaitId, $unitScope);
        $this->assertTrue($detailRejected !== null && ($detailRejected['status'] ?? '') === 'dibatalkan', 'Detail arsip harus merefleksikan status dibatalkan untuk dokumen yang ditolak permanen.');

        // 3. Dokumen selesai (signed) SYS-LAINNYA juga tercatat konsisten di Buku Besar Arsip
        $pdfSigned = $this->createPdfWithMarkers([
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 220],
        ]);
        $docSignedId = $this->createSysLainnyaDocument($student, $pdfSigned, [
            ['type' => 'dosen', 'user_id' => $lecturerUserId],
        ], 0);
        DocumentWorkflow::forwardByStaff($docSignedId, $staffId, null, 'Teruskan untuk arsip');
        DocumentWorkflow::signStep($docSignedId, 1, $lecturerUserId, '123456', hash('sha256', 'arch-signed-' . $docSignedId));
        $signedRow = $this->fetchDocumentRow($docSignedId);
        $this->trackStoredFile((string) $signedRow['file_path']);

        $signedRows = $archive->getArchives('selesai', (string) $signedRow['submission_code'], 'semua', 'semua', 'semua', 20, 0, $unitScope);
        $signedIds = array_map(static fn(array $r): int => (int) ($r['document_id'] ?? $r['id'] ?? 0), $signedRows);
        $this->assertTrue(in_array($docSignedId, $signedIds, true), 'Dokumen SYS-LAINNYA berstatus signed harus tercatat di Buku Besar Arsip (selesai).');

        $docModel = new Document();
        $verifiedRejected = $docModel->verifyPublicDocument((string) $rejectedRow['submission_code']);
        $this->assertTrue($verifiedRejected !== null && (string) ($verifiedRejected['status'] ?? '') === 'rejected', 'Verifikasi Dokumen harus mengembalikan status rejected untuk dokumen yang ditolak permanen.');
    }

    private function findActiveProdiStudent(): array {
        $stmt = $this->db->query("
            SELECT u.id AS user_id, s.academic_unit_id
            FROM users u
            JOIN students s ON s.user_id = u.id
            JOIN academic_units au ON au.id = s.academic_unit_id
            WHERE u.role = 'mahasiswa'
              AND u.is_active = 1
              AND au.type = 'prodi'
              AND EXISTS (
                  SELECT 1 FROM staff st
                  JOIN users su ON su.id = st.user_id
                  WHERE st.academic_unit_id = s.academic_unit_id AND su.is_active = 1
              )
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('Tidak ada mahasiswa Prodi aktif yang memiliki Staff TU aktif.');
        }
        return $row;
    }

    private function findActiveStaffByUnit(int $unitId): int {
        $stmt = $this->db->prepare("
            SELECT u.id
            FROM users u
            JOIN staff s ON s.user_id = u.id
            WHERE s.academic_unit_id = :uid AND u.is_active = 1
            ORDER BY u.id ASC
            LIMIT 1
        ");
        $stmt->execute(['uid' => $unitId]);
        $id = (int) $stmt->fetchColumn();
        if ($id <= 0) {
            throw new RuntimeException("Staff TU aktif tidak ditemukan untuk unit {$unitId}.");
        }
        return $id;
    }

    private function pickDistinctStructuralAndLecturer(int $prodiId): array {
        $service = new StudentProposedFlowService();
        $options = $service->getRecipientOptions($prodiId);
        $structurals = $options['structural_positions'] ?? [];
        $lecturers = $options['lecturers'] ?? [];
        if ($structurals === [] || $lecturers === []) {
            throw new RuntimeException("Opsi struktural atau dosen kosong untuk unit {$prodiId}.");
        }

        foreach ($structurals as $s) {
            $structHolderUid = (int) ($s['approver_user_id'] ?? 0);
            foreach ($lecturers as $l) {
                $candUid = (int) ($l['user_id'] ?? $l['id'] ?? 0);
                if ($structHolderUid > 0 && $candUid > 0 && $structHolderUid !== $candUid) {
                    return [$s, $l];
                }
            }
        }
        throw new RuntimeException('Tidak ditemukan kombinasi pejabat struktural dan dosen dengan user berbeda.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: int, 2: int, 3: array<string, mixed>, 4: int, 5: int}
     */
    private function prepareProdiWorkflowActors(): array {
        $student = $this->findActiveProdiStudent();
        $prodiId = (int) $student['academic_unit_id'];
        $staffId = $this->findActiveStaffByUnit($prodiId);
        [$structPos, $lecturer] = $this->pickDistinctStructuralAndLecturer($prodiId);

        $lecturerUserId = (int) ($lecturer['user_id'] ?? $lecturer['id']);
        $structUserId = (int) $structPos['approver_user_id'];
        $this->ensureSignerReady($lecturerUserId, '123456');
        $this->ensureSignerReady($structUserId, '123456');

        return [$student, $prodiId, $staffId, $structPos, $lecturerUserId, $structUserId];
    }

    private function ensureSignerReady(int $userId, string $plainPin): void {
        $stmtCred = $this->db->prepare('SELECT pin_hash, signature_image FROM user_signature_credentials WHERE user_id = :id LIMIT 1');
        $stmtCred->execute(['id' => $userId]);
        $cred = $stmtCred->fetch(PDO::FETCH_ASSOC);

        if (!array_key_exists($userId, $this->cleanupUsers)) {
            $this->cleanupUsers[$userId] = [
                'existed'         => is_array($cred),
                'pin_hash'        => is_array($cred) ? ($cred['pin_hash'] ?? null) : null,
                'signature_image' => is_array($cred) ? ($cred['signature_image'] ?? null) : null,
            ];
        }

        $sigPath = is_array($cred) ? (string) ($cred['signature_image'] ?? '') : '';
        if ($sigPath === '' || DocumentWorkflow::resolveStoredFilePath($sigPath) === null) {
            $dummySigRel = 'storage/uploads/signatures/test_sig_' . $userId . '_' . bin2hex(random_bytes(3)) . '.png';
            $dummySigAbs = BASE_PATH . '/public/' . $dummySigRel;
            if (!is_dir(dirname($dummySigAbs))) {
                mkdir(dirname($dummySigAbs), 0775, true);
            }
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
            file_put_contents($dummySigAbs, $png);
            $this->cleanupFiles[] = $dummySigAbs;
            $sigPath = $dummySigRel;
        }

        $pinHash = password_hash($plainPin, PASSWORD_BCRYPT);
        $this->db->prepare("
            INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, updated_at)
            VALUES (:uid, :img, :pin, NOW())
            ON CONFLICT (user_id) DO UPDATE SET signature_image = EXCLUDED.signature_image, pin_hash = EXCLUDED.pin_hash, updated_at = NOW()
        ")->execute(['uid' => $userId, 'img' => $sigPath, 'pin' => $pinHash]);
    }

    private function createSysLainnyaDocument(array $student, string $pdfAbsPath, array $proposedFlow, int $hasNomorSurat): int {
        $typeModel = new DocumentType();
        $lainnyaType = $typeModel->findActiveLainnyaType();
        if (!$lainnyaType) {
            throw new RuntimeException('SYS-LAINNYA tidak ditemukan.');
        }

        $relPath = $this->copyToPublicUploads($pdfAbsPath, 'sys_lainnya_e2e');
        $destAbs = BASE_PATH . '/public/' . $relPath;

        $prodiId = (int) $student['academic_unit_id'];
        $service = new StudentProposedFlowService();
        $resolved = $service->validateAndBuildRouteSteps($prodiId, $proposedFlow);
        if (empty($resolved['success'])) {
            throw new RuntimeException('Gagal membangun Usulan Alur: ' . ($resolved['error'] ?? 'unknown'));
        }

        $docId = DocumentWorkflow::createSubmission(
            [
                'title'                      => 'Uji E2E SYS-LAINNYA ' . bin2hex(random_bytes(3)),
                'subject'                    => 'Uji Finalisasi & Nomor Surat Kondisional',
                'document_type_id'           => (int) $lainnyaType['id'],
                'created_by'                 => (int) $student['user_id'],
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => (int) $student['user_id'],
                'applicant_academic_unit_id' => $prodiId,
                'route_type'                 => 'pejabat',
                'status'                     => 'checking_staff',
                'current_step'               => 1,
                'has_letter_number_marker'   => $hasNomorSurat,
                'notes'                      => null,
            ],
            $resolved['steps'],
            (int) $student['user_id'],
            $relPath,
            (int) filesize($destAbs)
        );
        $this->cleanupDocIds[] = $docId;
        return $docId;
    }

    private function copyToPublicUploads(string $srcAbsPath, string $prefix): string {
        $relPath = 'storage/uploads/documents/test_' . $prefix . '_' . bin2hex(random_bytes(5)) . '.pdf';
        $destAbs = BASE_PATH . '/public/' . $relPath;
        if (!is_dir(dirname($destAbs))) {
            mkdir(dirname($destAbs), 0775, true);
        }
        copy($srcAbsPath, $destAbs);
        $this->cleanupFiles[] = $destAbs;
        return $relPath;
    }

    private function fetchMaxSequenceForUnit(int $unitId): int {
        $stmt = $this->db->prepare('SELECT COALESCE(MAX(sequence_number), 0) FROM letter_numbers WHERE academic_unit_id = :uid');
        $stmt->execute(['uid' => $unitId]);
        return (int) $stmt->fetchColumn();
    }

    private function countLetterNumbersForUnit(int $unitId): int {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM letter_numbers WHERE academic_unit_id = :uid');
        $stmt->execute(['uid' => $unitId]);
        return (int) $stmt->fetchColumn();
    }

    private function fetchDocumentRow(int $docId): array {
        $stmt = $this->db->prepare('SELECT * FROM documents WHERE id = :id');
        $stmt->execute(['id' => $docId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("Dokumen {$docId} tidak ditemukan.");
        }
        return $row;
    }

    private function trackStoredFile(string $relPath): void {
        $abs = DocumentWorkflow::resolveStoredFilePath($relPath);
        if ($abs !== null) {
            $this->cleanupFiles[] = $abs;
        }
    }

    private function extractPdfText(string $pdfPath): string {
        $script = BASE_PATH . '/bin/extract_pdf_text.js';
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($pdfPath), $out, $code);
        if ($code !== 0) {
            throw new RuntimeException('Gagal mengekstrak teks PDF: ' . implode("\n", $out));
        }
        foreach (array_reverse($out) as $line) {
            $decoded = json_decode(trim($line), true);
            if (is_array($decoded) && isset($decoded['text'])) {
                return (string) $decoded['text'];
            }
        }
        return '';
    }

    /**
     * @param array<int, array{text: string, x: int, y: int}> $markers
     */
    private function createPdfWithMarkers(array $markers): string {
        $tmpPdf = sys_get_temp_dir() . '/signet_e2e_lainnya_' . bin2hex(random_bytes(6)) . '.pdf';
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
