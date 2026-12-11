<?php
declare(strict_types=1);

namespace Tests\Unit;

require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
require_once __DIR__ . '/../Support/TestDbCleanup.php';

use App\Helpers\PdfSigner;
use App\Models\Document;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;

/**
 * Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata untuk Issue 06:
 * - Pemindaian penanda aktual ({{ttd}}, {{ttd_1}}, {{ttd_2}}, dst.) pada berkas PDF aktif
 * - Validasi ketat 1-ke-1 saat simpan Ubah Alur dan penerusan oleh Staff TU
 *   (slot kurang, slot tidak ditemukan, slot ganda, slot yatim tersisa, langkah Dosen tanpa personil)
 * - Jembatan Pengalihan ke Staff TU dengan {{ttd}} (1 penandatangan sukses hingga signed, >=2 ditolak)
 */
class StaffPdfMarkerValidationAndPengalihanBridgeTest {
    private PDO $db;
    private Document $documentModel;

    /** @var array<int> */
    private array $tempDocIds = [];

    /** @var array<string> */
    private array $tempFiles = [];

    /** @var array<int, array{user_id: int, signature_image: ?string, pin_hash: ?string, exists: bool}> */
    private array $backupCredentials = [];

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        if (!$this->db) {
            throw new RuntimeException('Koneksi database gagal untuk StaffPdfMarkerValidationAndPengalihanBridgeTest.');
        }
        $this->documentModel = new Document();
    }

    public function run(): void {
        echo "Running StaffPdfMarkerValidationAndPengalihanBridgeTest...\n";
        try {
            $this->testDiscoverSignatureMarkersReadsActualMarkersFromRealPdf();
            echo "  [PASS] testDiscoverSignatureMarkersReadsActualMarkersFromRealPdf\n";

            $this->testChangeRouteEnforcesStrictPdfMarkerValidation();
            echo "  [PASS] testChangeRouteEnforcesStrictPdfMarkerValidation\n";

            $this->testForwardByStaffBlocksInvalidMarkersOrphansMissingDosenAndSupportsPengalihanBridge();
            echo "  [PASS] testForwardByStaffBlocksInvalidMarkersOrphansMissingDosenAndSupportsPengalihanBridge\n";

            $this->testDetailControllerAndViewExposeScannedMarkersAndStrictUiContracts();
            echo "  [PASS] testDetailControllerAndViewExposeScannedMarkersAndStrictUiContracts\n";

            $this->testDynamicOrphanTokensFailClosedAndPartiallySignedHiddenMarkers();
            echo "  [PASS] testDynamicOrphanTokensFailClosedAndPartiallySignedHiddenMarkers\n";

            $this->testUiForwardGuardReadsPersistedStepsForEmptyDosenAndUnsavedPengalihan();
            echo "  [PASS] testUiForwardGuardReadsPersistedStepsForEmptyDosenAndUnsavedPengalihan\n";
        } finally {
            $this->cleanupAll();
        }
        echo "All StaffPdfMarkerValidationAndPengalihanBridgeTest tests passed!\n";
    }

    private function testDiscoverSignatureMarkersReadsActualMarkersFromRealPdf(): void {
        $suffix = bin2hex(random_bytes(4));
        $pdfSingle = BASE_PATH . '/public/storage/uploads/documents/test_discover_single_' . $suffix . '.pdf';
        $pdfMulti  = BASE_PATH . '/public/storage/uploads/documents/test_discover_multi_' . $suffix . '.pdf';
        $this->tempFiles[] = $pdfSingle;
        $this->tempFiles[] = $pdfMulti;

        $this->createTestPdfWithMarkers($pdfSingle, [
            ['text' => 'Surat Pengalihan', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd}}', 'x' => 100, 'y' => 620],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 620],
        ]);
        $this->createTestPdfWithMarkers($pdfMulti, [
            ['text' => 'Surat Bertahap', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 620],
            ['text' => '{{ttd_2}}', 'x' => 300, 'y' => 620],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 520],
        ]);

        $resSingle = PdfSigner::discoverSignatureMarkers($pdfSingle);
        if (($resSingle['status'] ?? '') !== 'success' || ($resSingle['markers'] ?? []) !== ['{{ttd}}']) {
            throw new RuntimeException('discoverSignatureMarkers harus mendeteksi tepat ["{{ttd}}"]. Got: ' . json_encode($resSingle));
        }

        $resMulti = PdfSigner::discoverSignatureMarkers($pdfMulti);
        if (($resMulti['status'] ?? '') !== 'success' || ($resMulti['markers'] ?? []) !== ['{{ttd_1}}', '{{ttd_2}}']) {
            throw new RuntimeException('discoverSignatureMarkers harus mendeteksi tepat ["{{ttd_1}}", "{{ttd_2}}"]. Got: ' . json_encode($resMulti));
        }
    }

    private function testChangeRouteEnforcesStrictPdfMarkerValidation(): void {
        $suffix = bin2hex(random_bytes(4));
        $relSingle = 'storage/uploads/documents/test_cr_single_' . $suffix . '.pdf';
        $absSingle = BASE_PATH . '/public/' . $relSingle;
        $this->tempFiles[] = $absSingle;
        $this->createTestPdfWithMarkers($absSingle, [
            ['text' => 'Pengalihan TU', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd}}', 'x' => 100, 'y' => 620],
        ]);

        $docSingleId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2,
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relSingle,
        ]);
        $this->insertStep($docSingleId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');

        // 1. 1 penandatangan pada {{ttd}} -> HARUS DITERIMA (200)
        $resOk = $this->runChangeRoute($docSingleId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd}}',
            ],
        ]), 'Jembatan pengalihan 1 penandatangan pada {{ttd}}');
        if (($resOk['json']['success'] ?? false) !== true || !str_contains($resOk['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('Ubah Alur 1 penandatangan pada {{ttd}} harus berhasil. Out: ' . $resOk['stdout'] . ' Err: ' . $resOk['stderr']);
        }

        // 2. 2 penandatangan pada PDF yang hanya punya {{ttd}} -> HARUS DITOLAK (422)
        $resTooMany = $this->runChangeRoute($docSingleId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd}}',
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
        ]), 'Uji kelebihan penandatangan pada PDF {{ttd}}');
        if (($resTooMany['json']['success'] ?? true) !== false || !str_contains($resTooMany['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Ubah Alur dengan jumlah penandatangan melebihi slot PDF harus ditolak 422. Out: ' . $resTooMany['stdout'] . ' Err: ' . $resTooMany['stderr']);
        }

        // 3. 1 penandatangan mengikat {{ttd_1}} padahal PDF hanya punya {{ttd}} -> HARUS DITOLAK (422)
        $resMissingSlot = $this->runChangeRoute($docSingleId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]), 'Uji slot tidak ada di PDF');
        if (($resMissingSlot['json']['success'] ?? true) !== false || !str_contains($resMissingSlot['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Ubah Alur dengan slot yang tidak ditemukan di PDF harus ditolak 422. Out: ' . $resMissingSlot['stdout'] . ' Err: ' . $resMissingSlot['stderr']);
        }

        // 4. PDF dengan {{ttd_1}} dan {{ttd_2}}: duplikasi slot -> DITOLAK (422); 1 penandatangan -> DITERIMA (200)
        $relMulti = 'storage/uploads/documents/test_cr_multi_' . $suffix . '.pdf';
        $absMulti = BASE_PATH . '/public/' . $relMulti;
        $this->tempFiles[] = $absMulti;
        $this->createTestPdfWithMarkers($absMulti, [
            ['text' => 'Surat Resmi', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 620],
            ['text' => '{{ttd_2}}', 'x' => 300, 'y' => 620],
        ]);
        $docMultiId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2,
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relMulti,
        ]);
        $this->insertStep($docMultiId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');

        $resDup = $this->runChangeRoute($docMultiId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]), 'Uji duplikasi slot');
        if (($resDup['json']['success'] ?? true) !== false || !str_contains($resDup['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Ubah Alur dengan slot ganda harus ditolak 422. Out: ' . $resDup['stdout'] . ' Err: ' . $resDup['stderr']);
        }

        $resSubset = $this->runChangeRoute($docMultiId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]), 'Simpan alur 1 penandatangan sebelum unggah PDF revisi');
        if (($resSubset['json']['success'] ?? false) !== true || !str_contains($resSubset['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('Simpan Ubah Alur 1 penandatangan pada PDF 2 slot harus tetap diizinkan agar Staff TU bisa unggah perbaikan sebelum meneruskan. Out: ' . $resSubset['stdout'] . ' Err: ' . $resSubset['stderr']);
        }
    }

    private function testForwardByStaffBlocksInvalidMarkersOrphansMissingDosenAndSupportsPengalihanBridge(): void {
        $suffix = bin2hex(random_bytes(4));

        $relMulti = 'storage/uploads/documents/test_fwd_multi_' . $suffix . '.pdf';
        $absMulti = BASE_PATH . '/public/' . $relMulti;
        $this->tempFiles[] = $absMulti;
        $this->createTestPdfWithMarkers($absMulti, [
            ['text' => 'Surat 2 Slot', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 620],
            ['text' => '{{ttd_2}}', 'x' => 300, 'y' => 620],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 520],
        ]);

        // 1. Langkah Dosen tanpa approver_user_id (warisan rute default) -> harus DITOLAK saat forward
        $docMissingDosenId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => $relMulti,
        ]);
        $this->insertStep($docMissingDosenId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docMissingDosenId, 1, null, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');
        $this->insertStep($docMissingDosenId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_2}}');

        $threwMissingDosen = false;
        try {
            DocumentWorkflow::forwardByStaff($docMissingDosenId, 1002);
        } catch (\Throwable $e) {
            $threwMissingDosen = true;
        }
        if (!$threwMissingDosen) {
            throw new RuntimeException('forwardByStaff harus memblokir penerusan jika ada langkah Dosen dengan approver_user_id kosong.');
        }

        // 2. Slot yatim tersisa ({{ttd_2}} tidak terikat ke langkah Tanda Tangan mana pun) -> harus DITOLAK saat forward
        $docOrphanId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => $relMulti,
        ]);
        $this->insertStep($docOrphanId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docOrphanId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');

        $threwOrphan = false;
        $orphanMsg = '';
        try {
            DocumentWorkflow::forwardByStaff($docOrphanId, 1002);
        } catch (\Throwable $e) {
            $threwOrphan = true;
            $orphanMsg = $e->getMessage();
        }
        if (!$threwOrphan || !str_contains($orphanMsg, '{{ttd_2}}')) {
            throw new RuntimeException('forwardByStaff harus memblokir slot yatim {{ttd_2}} dengan pesan jelas. Got: ' . $orphanMsg);
        }

        // 3. Pengalihan ke Staff TU (PDF membawa {{ttd}}):
        $relPengalihan = 'storage/uploads/documents/test_fwd_pengalihan_' . $suffix . '.pdf';
        $absPengalihan = BASE_PATH . '/public/' . $relPengalihan;
        $this->tempFiles[] = $absPengalihan;
        $this->createTestPdfWithMarkers($absPengalihan, [
            ['text' => 'Surat Pengalihan ke TU', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd}}', 'x' => 110, 'y' => 610],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 610],
        ]);

        // 3a. 2 penandatangan pada PDF ber-{{ttd}} -> DITOLAK saat forward
        $docTwoOnSingleId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => $relPengalihan,
        ]);
        $this->insertStep($docTwoOnSingleId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docTwoOnSingleId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd}}');
        $this->insertStep($docTwoOnSingleId, 2, 8, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_2}}');

        $threwTwoOnSingle = false;
        try {
            DocumentWorkflow::forwardByStaff($docTwoOnSingleId, 1002);
        } catch (\Throwable $e) {
            $threwTwoOnSingle = true;
        }
        if (!$threwTwoOnSingle) {
            throw new RuntimeException('forwardByStaff harus memblokir 2 penandatangan pada PDF yang hanya memiliki {{ttd}}.');
        }

        // 3b. 1 penandatangan mengikat {{ttd}} -> SUKSES diteruskan, pratinjau, dan ditandatangani hingga signed!
        $docBridgeId = $this->insertTempDocument([
            'document_type_id' => 3,
            'route_type'       => 'pejabat',
            'status'           => 'checking_staff',
            'current_step'     => 0,
            'file_path'        => $relPengalihan,
        ]);
        $this->insertStep($docBridgeId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');

        $resCr = $this->runChangeRoute($docBridgeId, 1002, json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd}}',
            ],
        ]), 'Jembatan pengalihan ke TU');
        if (($resCr['json']['success'] ?? false) !== true) {
            throw new RuntimeException('Ubah Alur jembatan pengalihan harus berhasil. Out: ' . $resCr['stdout']);
        }

        DocumentWorkflow::forwardByStaff($docBridgeId, 1002);
        $afterForward = $this->documentModel->find($docBridgeId);
        if (($afterForward['status'] ?? '') !== 'waiting_signature' || (int) ($afterForward['current_step'] ?? 0) !== 1) {
            throw new RuntimeException('Setelah forwardByStaff, dokumen pengalihan harus berstatus waiting_signature pada step 1.');
        }

        // Pastikan pratinjau dan penandatanganan berjalan di atas {{ttd}}
        $sigRel = 'storage/uploads/signatures/test_sig_iss06_' . $suffix . '.png';
        $sigAbs = BASE_PATH . '/public/' . $sigRel;
        $this->tempFiles[] = $sigAbs;
        $this->createTestSignaturePng($sigAbs);
        $this->ensureLecturerCredential(7, $sigRel);

        $previewBytes = DocumentWorkflow::createSignaturePreviewPdf($docBridgeId, 7);
        if (!str_starts_with($previewBytes, '%PDF-')) {
            throw new RuntimeException('Pratinjau tanda tangan pada {{ttd}} gagal menghasilkan PDF.');
        }
        $previewTmp = BASE_PATH . '/storage/.tmp_preview_iss06_' . $suffix . '.pdf';
        file_put_contents($previewTmp, $previewBytes);
        $this->tempFiles[] = $previewTmp;
        $previewInsp = $this->inspectStampedPdf($previewTmp, 610.0);
        if (!empty($previewInsp['hasCornerBadge']) || empty($previewInsp['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Pratinjau harus menempel tepat pada koordinat {{ttd}} (y=610). Insp: ' . json_encode($previewInsp));
        }

        DocumentWorkflow::signStep($docBridgeId, 1, 7, '123456', hash('sha256', 'bridge-' . $docBridgeId), ['decision_note' => 'Setuju dan tanda tangani']);
        $signedDoc = $this->documentModel->find($docBridgeId);
        if (($signedDoc['status'] ?? '') !== 'signed') {
            throw new RuntimeException('Dokumen pengalihan harus berstatus signed setelah ditandatangani. Got: ' . ($signedDoc['status'] ?? 'null'));
        }
        $finalAbs = resolve_stored_file_path((string) ($signedDoc['file_path'] ?? ''));
        if (!$finalAbs || !is_file($finalAbs)) {
            throw new RuntimeException('Berkas PDF final hasil penandatanganan {{ttd}} tidak ditemukan.');
        }
        $this->tempFiles[] = $finalAbs;

        $finalInsp = $this->inspectStampedPdf($finalAbs, 610.0);
        if (!empty($finalInsp['hasCornerBadge']) || empty($finalInsp['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Tanda tangan final harus menempel tepat pada koordinat {{ttd}} (y=610). Insp: ' . json_encode($finalInsp));
        }
    }

    private function testDetailControllerAndViewExposeScannedMarkersAndStrictUiContracts(): void {
        $suffix = bin2hex(random_bytes(4));
        $relPdf = 'storage/uploads/documents/test_ui_detail_' . $suffix . '.pdf';
        $absPdf = BASE_PATH . '/public/' . $relPdf;
        $this->tempFiles[] = $absPdf;
        $this->createTestPdfWithMarkers($absPdf, [
            ['text' => 'Dokumen Detail UI', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd}}', 'x' => 110, 'y' => 610],
        ]);

        $docId = $this->insertTempDocument([
            'document_type_id'           => 3,
            'route_type'                 => 'pejabat',
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relPdf,
            'applicant_academic_unit_id' => 2,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');

        $res = IsolatedPhpRunner::run(<<<PHP
require_once BASE_PATH . '/app/Controllers/Staff/DocumentQueueController.php';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP);
        $html = $res['stdout'];
        if (!str_contains($html, 'const pdfSignatureMarkersData = ["{{ttd}}"]')
            && !str_contains($html, 'const pdfSignatureMarkersData = ["\\u007b\\u007bttd\\u007d\\u007d"]')
            && !str_contains($html, 'const pdfSignatureMarkersData = [{"token":"{{ttd}}"}]')
        ) {
            if (preg_match('/const pdfSignatureMarkersData\s*=\s*(\[[^\n;]*\])/', $html, $m) !== 1 || !str_contains($m[1], 'ttd')) {
                throw new RuntimeException('detail() harus menyertakan pdfSignatureMarkersData berisi {{ttd}} dari PDF aktif. Got: ' . ($m[0] ?? '(missing)'));
            }
        }
        if (!str_contains($html, 'const hasScannedPdfFileData = true;')) {
            throw new RuntimeException('detail() harus menyertakan hasScannedPdfFileData = true saat berkas PDF aktif berhasil dipindai.');
        }
        foreach (['exceedsPdfSlots', 'missingInPdfMarkers', 'orphanPdfMarkers', 'forwardModalValidationAlert'] as $requiredToken) {
            if (!str_contains($html, $requiredToken)) {
                throw new RuntimeException("View detail antrean Staff TU wajib memiliki kontrak validasi '{$requiredToken}'.");
            }
        }
        foreach (['ttd_kaprodi', 'ttd_kajur', 'ttd_dosen', 'ttd_saya'] as $legacyMarker) {
            if (str_contains($html, $legacyMarker)) {
                throw new RuntimeException("View detail antrean Staff TU tidak boleh lagi menyebut penanda lama '{$legacyMarker}'.");
            }
        }
    }

    private function testDynamicOrphanTokensFailClosedAndPartiallySignedHiddenMarkers(): void {
        $suffix = bin2hex(random_bytes(4));

        // (a) Token dinamis di luar ttd_1..15: {{ttd_sekretaris_jurusan}} & {{ttd_16}}
        $relDyn = 'storage/uploads/documents/test_dyn_orphan_' . $suffix . '.pdf';
        $absDyn = BASE_PATH . '/public/' . $relDyn;
        $this->tempFiles[] = $absDyn;
        $this->createTestPdfWithMarkers($absDyn, [
            ['text' => 'Surat Dinamis', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 620],
            ['text' => '{{ttd_sekretaris_jurusan}}', 'x' => 260, 'y' => 620],
            ['text' => '{{ttd_16}}', 'x' => 420, 'y' => 620],
        ]);

        $dynScan = PdfSigner::discoverSignatureMarkers($absDyn);
        if (($dynScan['status'] ?? '') !== 'success'
            || !in_array('{{ttd_sekretaris_jurusan}}', $dynScan['markers'] ?? [], true)
            || !in_array('{{ttd_16}}', $dynScan['markers'] ?? [], true)
        ) {
            throw new RuntimeException('discoverSignatureMarkers harus mendeteksi {{ttd_sekretaris_jurusan}} dan {{ttd_16}} secara dinamis. Got: ' . json_encode($dynScan));
        }

        $docDynId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => $relDyn,
        ]);
        $this->insertStep($docDynId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docDynId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');

        $threwDynOrphan = false;
        $dynErr = '';
        try {
            DocumentWorkflow::forwardByStaff($docDynId, 1002);
        } catch (\Throwable $e) {
            $threwDynOrphan = true;
            $dynErr = $e->getMessage();
        }
        if (!$threwDynOrphan || !str_contains($dynErr, '{{ttd_sekretaris_jurusan}}') || !str_contains($dynErr, '{{ttd_16}}')) {
            throw new RuntimeException('forwardByStaff harus memblokir slot yatim dinamis {{ttd_sekretaris_jurusan}} dan {{ttd_16}}. Got: ' . $dynErr);
        }

        // (b) Fail-closed saat berkas PDF hilang atau rusak/gagal dipindai
        $docMissingPdfId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => 'storage/uploads/documents/nonexistent_' . $suffix . '.pdf',
        ]);
        $this->insertStep($docMissingPdfId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docMissingPdfId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');

        $threwMissingPdf = false;
        try {
            DocumentWorkflow::forwardByStaff($docMissingPdfId, 1002);
        } catch (\Throwable $e) {
            $threwMissingPdf = true;
        }
        if (!$threwMissingPdf) {
            throw new RuntimeException('forwardByStaff wajib fail-closed saat berkas PDF tidak ditemukan.');
        }

        $relCorrupt = 'storage/uploads/documents/test_corrupt_' . $suffix . '.pdf';
        $absCorrupt = BASE_PATH . '/public/' . $relCorrupt;
        $this->tempFiles[] = $absCorrupt;
        file_put_contents($absCorrupt, 'NOT_A_VALID_PDF_BYTES');
        $docCorruptId = $this->insertTempDocument([
            'status'       => 'checking_staff',
            'current_step' => 0,
            'file_path'    => $relCorrupt,
        ]);
        $this->insertStep($docCorruptId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docCorruptId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');

        $threwCorruptPdf = false;
        try {
            DocumentWorkflow::forwardByStaff($docCorruptId, 1002);
        } catch (\Throwable $e) {
            $threwCorruptPdf = true;
        }
        if (!$threwCorruptPdf) {
            throw new RuntimeException('forwardByStaff wajib fail-closed saat berkas PDF rusak/gagal dipindai.');
        }

        // (c) Dokumen yang sebagian sudah ditandatangani: {{ttd_1}} tertutup (hidden_markers), {{ttd_2}} masih tampak (visible)
        $relPartial = 'storage/uploads/documents/test_partial_src_' . $suffix . '.pdf';
        $absPartial = BASE_PATH . '/public/' . $relPartial;
        $this->tempFiles[] = $absPartial;
        $this->createTestPdfWithMarkers($absPartial, [
            ['text' => 'Surat Multi-TTD', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 600],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 600],
            ['text' => '{{qr_verifikasi}}', 'x' => 420, 'y' => 500],
        ]);
        $sigRel = 'storage/uploads/signatures/test_sig_partial_' . $suffix . '.png';
        $sigAbs = BASE_PATH . '/public/' . $sigRel;
        $this->tempFiles[] = $sigAbs;
        $this->createTestSignaturePng($sigAbs);
        $this->ensureLecturerCredential(7, $sigRel);

        $docPartialId = $this->insertTempDocument([
            'status'       => 'waiting_signature',
            'current_step' => 1,
            'file_path'    => $relPartial,
        ]);
        $this->insertStep($docPartialId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
        $this->insertStep($docPartialId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');
        $this->insertStep($docPartialId, 2, 8, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_2}}');

        DocumentWorkflow::signStep($docPartialId, 1, 7, '123456', hash('sha256', 'partial-' . $docPartialId), ['decision_note' => 'TTD 1']);
        $midDoc = $this->documentModel->find($docPartialId);
        $midAbs = resolve_stored_file_path((string) ($midDoc['file_path'] ?? ''));
        if (!$midAbs || !is_file($midAbs)) {
            throw new RuntimeException('Berkas intermediate hasil TTD 1 tidak ditemukan.');
        }
        $this->tempFiles[] = $midAbs;

        $midScan = PdfSigner::discoverSignatureMarkers($midAbs);
        if (!in_array('{{ttd_2}}', $midScan['markers'] ?? [], true)
            || !in_array('{{ttd_1}}', $midScan['hidden_markers'] ?? [], true)
        ) {
            throw new RuntimeException('discoverSignatureMarkers harus memisahkan {{ttd_2}} (visible) dan {{ttd_1}} (hidden_markers). Got: ' . json_encode($midScan));
        }

        // Ubah Alur pada dokumen berjalan yang sudah sebagian ditandatangani (ganti penandatangan ke-2 pada {{ttd_2}}) harus sukses!
        $resRunningCr = $this->runChangeRoute($docPartialId, 1002, json_encode([
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => 5,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
        ]), 'Ganti penandatangan kedua saat {{ttd_1}} sudah hidden');
        if (($resRunningCr['json']['success'] ?? false) !== true || !str_contains($resRunningCr['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('changeRoute harus mengizinkan Ubah Alur pada dokumen sebagian ditandatangani (hidden {{ttd_1}}, visible {{ttd_2}}). Out: ' . $resRunningCr['stdout']);
        }
    }

    private function testUiForwardGuardReadsPersistedStepsForEmptyDosenAndUnsavedPengalihan(): void {
        $suffix = bin2hex(random_bytes(4));
        $relPdf = 'storage/uploads/documents/test_ui_guard_' . $suffix . '.pdf';
        $absPdf = BASE_PATH . '/public/' . $relPdf;
        $this->tempFiles[] = $absPdf;
        $this->createTestPdfWithMarkers($absPdf, [
            ['text' => 'Dokumen Guard UI', 'x' => 60, 'y' => 760],
            ['text' => '{{ttd}}', 'x' => 110, 'y' => 610],
        ]);

        // 1. Dokumen Pengalihan ke Staff TU yang belum memiliki langkah tersimpan (steps = [staff_tu])
        $docPengalihanId = $this->insertTempDocument([
            'document_type_id'           => 3,
            'route_type'                 => 'pejabat',
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relPdf,
            'applicant_academic_unit_id' => 2,
        ]);
        $this->insertStep($docPengalihanId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');

        $resPengalihan = IsolatedPhpRunner::run(<<<PHP
require_once BASE_PATH . '/app/Controllers/Staff/DocumentQueueController.php';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docPengalihanId}');
PHP);
        $htmlPengalihan = $resPengalihan['stdout'];
        if (!str_contains($htmlPengalihan, 'persistedApproverSteps = filterNonStaffSteps(initialStepsData)')
            || !str_contains($htmlPengalihan, 'validatePersistedStepsForForward(persistedApproverSteps)')
            || !str_contains($htmlPengalihan, 'Belum ada langkah verifikasi ditetapkan.')
        ) {
            throw new RuntimeException('Guard UI modal penerusan wajib membaca persistedApproverSteps dan memblokir Pengalihan ke Staff TU yang belum disimpan.');
        }

        // 2. Dokumen dengan langkah Dosen yang approver_user_id masih NULL di server
        $docNullDosenId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'route_type'                 => 'pejabat',
            'status'                     => 'checking_staff',
            'current_step'               => 0,
            'file_path'                  => $relPdf,
            'applicant_academic_unit_id' => 2,
        ]);
        $this->insertStep($docNullDosenId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docNullDosenId, 1, null, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd}}');

        $resNullDosen = IsolatedPhpRunner::run(<<<PHP
require_once BASE_PATH . '/app/Controllers/Staff/DocumentQueueController.php';
\\App\\Helpers\\Session::set('user_id', 1002);
\\App\\Helpers\\Session::set('role', 'staff_tu');
\\App\\Helpers\\Session::set('user', ['id' => 1002, 'role' => 'staff_tu', 'academic_unit_id' => 2]);
\$c = new \\App\\Controllers\\Staff\\DocumentQueueController();
\$c->detail(new \\Core\\Request(), new \\Core\\Response(), '{$docNullDosenId}');
PHP);
        $htmlNullDosen = $resNullDosen['stdout'];
        if (preg_match('/const initialStepsData\s*=\s*(\[.*?\]);/s', $htmlNullDosen, $m) !== 1 || !str_contains($m[1], '"verifier_id":null')) {
            throw new RuntimeException('initialStepsData harus mempertahankan verifier_id:null untuk langkah Dosen kosong agar validatePersistedStepsForForward memblokir penerusan.');
        }
    }

    /**
     * @return array{hasCornerBadge?: bool, hasWhiteCoverNearY?: bool}
     */
    private function inspectStampedPdf(string $pdfPath, float $expectedY): array {
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $pdfEsc = str_replace('\\', '/', $pdfPath);
        $template = <<<'JS'
const fs = require('fs');
const zlib = require('zlib');
const { PDFDocument, PDFName, PDFRawStream } = require('__PDF_LIB__');
(async () => {
    const bytes = fs.readFileSync('__PDF_PATH__');
    const doc = await PDFDocument.load(bytes, { ignoreEncryption: true });
    const page = doc.getPages()[0];
    const contents = page.node.Contents();
    const refs = contents.asArray ? contents.asArray() : [page.node.get(PDFName.of('Contents'))];
    let text = '';
    for (const ref of refs) {
        const stream = doc.context.lookup(ref);
        if (stream instanceof PDFRawStream) {
            let buf = Buffer.from(stream.contents);
            try { buf = zlib.inflateSync(buf); } catch (_) {}
            text += buf.toString('latin1') + '\n';
        }
    }
    const targetY = __EXPECTED_Y__;
    const hasCornerBadge = text.includes('Ditandatangani secara digital');
    const rectMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+re/g)];
    const cmMatches = [...text.matchAll(/1\s+0\s+0\s+1\s+([\d.-]+)\s+([\d.-]+)\s+cm/g)];
    const moveMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+m\b/g)];
    const nearY = (y) => Math.abs(parseFloat(y) - targetY) < 60;
    const hasWhiteCoverNearY =
        rectMatches.some((m) => nearY(m[2])) ||
        cmMatches.some((m) => nearY(m[2])) ||
        moveMatches.some((m) => nearY(m[2]));
    process.stdout.write(JSON.stringify({ hasCornerBadge, hasWhiteCoverNearY }));
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $js = str_replace(
            ['__PDF_LIB__', '__PDF_PATH__', '__EXPECTED_Y__'],
            [$pdfLibPath, $pdfEsc, (string) $expectedY],
            $template
        );
        $out = $this->runNodeScript($js, 'Gagal memeriksa PDF stempel');
        $decoded = json_decode(trim($out), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function ensureLecturerCredential(int $userId, string $signatureRelPath): void {
        $stmt = $this->db->prepare('SELECT user_id, signature_image, pin_hash FROM user_signature_credentials WHERE user_id = :uid LIMIT 1');
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $pinHash = password_hash('123456', PASSWORD_BCRYPT);

        if ($row) {
            $this->backupCredentials[] = [
                'user_id'         => $userId,
                'signature_image' => $row['signature_image'] !== null ? (string) $row['signature_image'] : null,
                'pin_hash'        => $row['pin_hash'] !== null ? (string) $row['pin_hash'] : null,
                'exists'          => true,
            ];
            $this->db->prepare('UPDATE user_signature_credentials SET signature_image = :img, pin_hash = :pin, updated_at = NOW() WHERE user_id = :uid')
                ->execute(['img' => $signatureRelPath, 'pin' => $pinHash, 'uid' => $userId]);
        } else {
            $this->backupCredentials[] = [
                'user_id'         => $userId,
                'signature_image' => null,
                'pin_hash'        => null,
                'exists'          => false,
            ];
            $this->db->prepare('INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash, created_at, updated_at) VALUES (:uid, :img, :pin, NOW(), NOW())')
                ->execute(['uid' => $userId, 'img' => $signatureRelPath, 'pin' => $pinHash]);
        }
    }

    private function createTestSignaturePng(string $outputPath): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $pngjsPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pngjs');
        $outEsc = str_replace('\\', '/', $outputPath);
        $js = <<<JS
const fs = require('fs');
const { PNG } = require('{$pngjsPath}');
const png = new PNG({ width: 120, height: 50 });
for (let y = 0; y < png.height; y++) {
    for (let x = 0; x < png.width; x++) {
        const idx = (png.width * y + x) << 2;
        const isStroke = (x >= 10 && x <= 110 && Math.abs(y - 25) <= 3);
        png.data[idx] = isStroke ? 20 : 255;
        png.data[idx + 1] = isStroke ? 40 : 255;
        png.data[idx + 2] = isStroke ? 120 : 255;
        png.data[idx + 3] = isStroke ? 255 : 0;
    }
}
fs.writeFileSync('{$outEsc}', PNG.sync.write(png));
JS;
        $this->runNodeScript($js, 'Gagal membuat PNG tanda tangan uji');
    }

    private function runChangeRoute(int $docId, int $staffUserId, string $stepsJson, string $reason): array {
        $stepsEsc = var_export($stepsJson, true);
        $reasonEsc = var_export($reason, true);
        $code = <<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_SERVER['HTTP_ACCEPT'] = 'application/json';
\$_POST = [
    'route_change_reason' => {$reasonEsc},
    'steps'               => {$stepsEsc},
];
\\App\\Helpers\\Session::set('user_id', {$staffUserId});
\\App\\Helpers\\Session::set('role', 'staff_tu');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Staff\\DocumentActionController();
\$c->changeRoute(new \\Core\\Request(), new \\Core\\Response(), '{$docId}');
PHP;
        $res = IsolatedPhpRunner::run($code);
        $decoded = json_decode(trim($res['stdout']), true);
        return [
            'stdout' => $res['stdout'],
            'stderr' => $res['stderr'],
            'json'   => is_array($decoded) ? $decoded : null,
        ];
    }

    private function insertTempDocument(array $data): int {
        $code = 'TST-ISS06-' . strtoupper(bin2hex(random_bytes(3)));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, document_type_id, created_by, applicant_type,
                applicant_user_id, applicant_academic_unit_id, route_type, title,
                status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :doc_type, :created_by, :app_type,
                :app_uid, :app_unit, :route_type, :title,
                :status, :cur_step, :fpath, NOW(), NOW()
            )
            RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'doc_type'   => $data['document_type_id'] ?? 2,
            'created_by' => $data['created_by'] ?? 1,
            'app_type'   => $data['applicant_type'] ?? 'mahasiswa',
            'app_uid'    => $data['applicant_user_id'] ?? 1,
            'app_unit'   => $data['applicant_academic_unit_id'] ?? 2,
            'route_type' => $data['route_type'] ?? 'pejabat',
            'title'      => $data['title'] ?? 'Uji Issue 06',
            'status'     => $data['status'] ?? 'checking_staff',
            'cur_step'   => $data['current_step'] ?? 0,
            'fpath'      => $data['file_path'] ?? 'storage/uploads/documents/dummy.pdf',
        ]);
        $id = (int) $stmt->fetchColumn();
        $this->tempDocIds[] = $id;
        return $id;
    }

    private function insertStep(
        int $docId,
        int $order,
        ?int $approverUid,
        string $roleType,
        string $roleLabel,
        string $actionType,
        string $status,
        ?string $signatureMarker = null
    ): void {
        $stmt = $this->db->prepare("
            INSERT INTO document_approval_steps (
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at
            ) VALUES (
                :doc_id, :step_order, :approver_uid, :role_type, :role_label, :action_type, :signature_marker, :status, NOW()
            )
        ");
        $stmt->execute([
            'doc_id'           => $docId,
            'step_order'       => $order,
            'approver_uid'     => $approverUid,
            'role_type'        => $roleType,
            'role_label'       => $roleLabel,
            'action_type'      => $actionType,
            'signature_marker' => $signatureMarker,
            'status'           => $status,
        ]);
    }

    /**
     * @param array<int, array{text: string, x: int|float, y: int|float}> $items
     */
    private function createTestPdfWithMarkers(string $outputPath, array $items): void {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);
        $outEsc = str_replace('\\', '/', $outputPath);
        $js = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts } = require('{$pdfLibPath}');
(async () => {
    const doc = await PDFDocument.create();
    const page = doc.addPage([595, 842]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    for (const item of {$itemsJson}) {
        page.drawText(item.text, { x: item.x, y: item.y, size: 11, font });
    }
    fs.writeFileSync('{$outEsc}', await doc.save());
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $this->runNodeScript($js, 'Gagal membuat PDF uji');
    }

    private function runNodeScript(string $js, string $errorPrefix): string {
        $tmpJs = BASE_PATH . '/storage/.tmp_node_' . bin2hex(random_bytes(4)) . '.cjs';
        file_put_contents($tmpJs, $js);
        try {
            $cmd = 'node ' . escapeshellarg($tmpJs) . ' 2>&1';
            exec($cmd, $lines, $exitCode);
            $out = implode("\n", $lines);
            if ($exitCode !== 0) {
                throw new RuntimeException("{$errorPrefix}: {$out}");
            }
            return $out;
        } finally {
            @unlink($tmpJs);
        }
    }

    private function cleanupAll(): void {
        if ($this->tempDocIds !== []) {
            TestDbCleanup::deleteDocuments($this->db, $this->tempDocIds);
            $this->tempDocIds = [];
        }
        foreach ($this->backupCredentials as $bk) {
            if ($bk['exists']) {
                $this->db->prepare('UPDATE user_signature_credentials SET signature_image = :img, pin_hash = :pin, updated_at = NOW() WHERE user_id = :uid')
                    ->execute([
                        'img' => $bk['signature_image'],
                        'pin' => $bk['pin_hash'],
                        'uid' => $bk['user_id'],
                    ]);
            } else {
                $this->db->prepare('DELETE FROM user_signature_credentials WHERE user_id = :uid')
                    ->execute(['uid' => $bk['user_id']]);
            }
        }
        $this->backupCredentials = [];
        foreach ($this->tempFiles as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        $this->tempFiles = [];
    }
}
