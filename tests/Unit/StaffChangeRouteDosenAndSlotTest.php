<?php
declare(strict_types=1);

namespace Tests\Unit;

require_once __DIR__ . '/../Support/IsolatedPhpRunner.php';
require_once __DIR__ . '/../Support/TestDbCleanup.php';

use App\Helpers\PdfSigner;
use App\Models\Document;
use App\Models\Position;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Tests\Support\TestDbCleanup;

/**
 * Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata untuk:
 * - Penggantian opsi `Dosen Pembimbing` -> `Dosen` generik pada Ubah Alur
 * - Multi-Dosen (Verifikator & Penandatangan) dalam cakupan jurusan induk
 * - Penolakan Dosen lintas jurusan & duplikasi jabatan struktural
 * - Pemilih & penukaran slot signature_marker ({{ttd_1}} <-> {{ttd_2}})
 * - Pratinjau, single sign, dan bulk sign (Tanda Tangan Massal) presisi pada koordinat slot
 */
class StaffChangeRouteDosenAndSlotTest {
    private PDO $db;
    private Document $documentModel;
    private Position $positionModel;

    /** @var array<int> */
    private array $tempDocIds = [];

    /** @var array<string> */
    private array $tempFiles = [];

    /** @var array<int, array{user_id: int, signature_image: ?string, pin_hash: ?string, exists: bool}> */
    private array $backupCredentials = [];

    public function __construct() {
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database gagal untuk StaffChangeRouteDosenAndSlotTest.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
        $this->positionModel = new Position();
    }

    public function run(): void {
        echo "Running StaffChangeRouteDosenAndSlotTest...\n";
        try {
            $this->testPositionsListReplacesDosenPembimbingWithGenericDosen();
            echo "  [PASS] testPositionsListReplacesDosenPembimbingWithGenericDosen\n";

            $this->testChangeRouteMultiDosenAndCrossJurusanAndDuplicateStructuralValidation();
            echo "  [PASS] testChangeRouteMultiDosenAndCrossJurusanAndDuplicateStructuralValidation\n";

            $this->testChangeRouteSwapSlotsAndPreviewSingleSignAndBulkSignOnRealPdf();
            echo "  [PASS] testChangeRouteSwapSlotsAndPreviewSingleSignAndBulkSignOnRealPdf\n";

            $this->testChangeRouteOnPartiallySignedDocumentPreservesApprovedSlotAndSignsFinal();
            echo "  [PASS] testChangeRouteOnPartiallySignedDocumentPreservesApprovedSlotAndSignsFinal\n";
        } finally {
            $this->cleanupAll();
        }
        echo "All StaffChangeRouteDosenAndSlotTest tests passed!\n";
    }

    private function testPositionsListReplacesDosenPembimbingWithGenericDosen(): void {
        $positions = $this->positionModel->getPositionsForDocumentUnit(2); // Prodi TI (JTIK)
        $names = array_map(static fn(array $p): string => (string) ($p['name'] ?? ''), $positions);

        if (in_array('Dosen Pembimbing', $names, true)) {
            throw new RuntimeException('getPositionsForDocumentUnit tidak boleh lagi mencantumkan Dosen Pembimbing.');
        }
        if (!in_array('Dosen', $names, true)) {
            throw new RuntimeException('getPositionsForDocumentUnit harus menyediakan opsi fungsional Dosen.');
        }

        $dosenOption = null;
        $hasStructural = false;
        foreach ($positions as $p) {
            if (($p['name'] ?? '') === 'Dosen') {
                $dosenOption = $p;
            } elseif (empty($p['is_functional'])) {
                $hasStructural = true;
            }
        }
        if (!$dosenOption || empty($dosenOption['is_functional'])) {
            throw new RuntimeException('Opsi Dosen harus bertanda is_functional = true.');
        }
        if (!$hasStructural) {
            throw new RuntimeException('Opsi jabatan struktural aktif dalam jurusan induk harus tetap tersedia.');
        }

        $detailView = file_get_contents(BASE_PATH . '/app/Views/staff/document-queue/detail.php');
        if (!is_string($detailView) || str_contains($detailView, "name: 'Dosen Pembimbing'")) {
            throw new RuntimeException('detail.php tidak boleh lagi memakai fallback Dosen Pembimbing.');
        }
        foreach (['onSignatureMarkerChange', 'syncSignatureMarkers', 'flow-signature-marker-select', 'pdfSignatureMarkersData'] as $contract) {
            if (!str_contains($detailView, $contract)) {
                throw new RuntimeException("detail.php harus memuat kontrak UI slot signature_marker: {$contract}");
            }
        }
    }

    private function testChangeRouteMultiDosenAndCrossJurusanAndDuplicateStructuralValidation(): void {
        $docId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2, // TI (JTIK)
            'status'                     => 'checking_staff',
            'current_step'               => 1,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');

        // 1. Multi-Dosen (1 Dosen Verifikator + 2 Dosen Penandatangan) dalam JTIK (user 5, 7, 8)
        $multiSteps = json_encode([
            [
                'step_order'  => 1,
                'role_label'  => 'Dosen',
                'verifier_id' => 5,
                'action_type' => 'verify',
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
            [
                'step_order'       => 3,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
        ]);

        $resMulti = $this->runChangeRoute($docId, 1002, $multiSteps, 'Uji multi-Dosen pada Ubah Alur');
        if (($resMulti['json']['success'] ?? false) !== true || !str_contains($resMulti['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('Multi-Dosen dalam jurusan induk harus berhasil disimpan. Out: ' . $resMulti['stdout'] . ' Err: ' . $resMulti['stderr']);
        }

        $saved = array_values(array_filter(
            $this->documentModel->getVerificationSteps($docId),
            static fn(array $s): bool => ($s['role_type'] ?? '') !== 'staff_tu'
        ));
        if (count($saved) !== 3) {
            throw new RuntimeException('Harus tersimpan 3 langkah aktif setelah Ubah Alur multi-Dosen.');
        }
        if (($saved[0]['signature_marker'] ?? null) !== null
            || ($saved[1]['signature_marker'] ?? null) !== '{{ttd_1}}'
            || ($saved[2]['signature_marker'] ?? null) !== '{{ttd_2}}'
        ) {
            throw new RuntimeException('Slot signature_marker multi-Dosen tidak sesuai: ' . json_encode($saved));
        }

        // 2. Tolak Dosen lintas jurusan (user 2101 JTM)
        $crossSteps = json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 2101,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]);
        $resCross = $this->runChangeRoute($docId, 1002, $crossSteps, 'Uji dosen lintas jurusan');
        if (($resCross['json']['success'] ?? true) !== false || !str_contains($resCross['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Dosen lintas jurusan (2101) harus ditolak 422. Out: ' . $resCross['stdout'] . ' Err: ' . $resCross['stderr']);
        }

        // 3. Tolak duplikasi jabatan struktural (2x Kaprodi TI position_id=3002)
        $dupStructuralSteps = json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Kaprodi',
                'position_id'      => 3002,
                'academic_unit_id' => 2,
                'action_type'      => 'verify',
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Kaprodi',
                'position_id'      => 3002,
                'academic_unit_id' => 2,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]);
        $resDupStruct = $this->runChangeRoute($docId, 1002, $dupStructuralSteps, 'Uji duplikasi jabatan struktural');
        if (($resDupStruct['json']['success'] ?? true) !== false || !str_contains($resDupStruct['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Duplikasi jabatan struktural harus ditolak 422. Out: ' . $resDupStruct['stdout'] . ' Err: ' . $resDupStruct['stderr']);
        }

        // 4. Tolak duplikasi slot signature_marker
        $dupSlotSteps = json_encode([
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
        ]);
        $resDupSlot = $this->runChangeRoute($docId, 1002, $dupSlotSteps, 'Uji duplikasi slot TTD');
        if (($resDupSlot['json']['success'] ?? true) !== false || !str_contains($resDupSlot['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Duplikasi slot signature_marker harus ditolak 422. Out: ' . $resDupSlot['stdout'] . ' Err: ' . $resDupSlot['stderr']);
        }

        // 5. Pertahankan langkah approved dan slotnya tanpa bentrok
        $runningDocId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2,
            'status'                     => 'waiting_signature',
            'current_step'               => 2,
        ]);
        $this->insertStep($runningDocId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
        $this->insertStep($runningDocId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'approved', '{{ttd_1}}');
        $this->insertStep($runningDocId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_2}}');

        $runningUpdateSteps = json_encode([
            [
                'step_order'  => 1,
                'role_label'  => 'Dosen',
                'verifier_id' => 8,
                'action_type' => 'sign',
            ],
        ]);
        $resRunning = $this->runChangeRoute($runningDocId, 1002, $runningUpdateSteps, 'Ganti penandatangan kedua tanpa bentrok slot approved');
        if (($resRunning['json']['success'] ?? false) !== true || !str_contains($resRunning['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('Ubah Alur pada dokumen dengan langkah approved harus berhasil. Out: ' . $resRunning['stdout']);
        }
        $runningSaved = $this->documentModel->getVerificationSteps($runningDocId);
        if (($runningSaved[1]['signature_marker'] ?? null) !== '{{ttd_1}}'
            || ($runningSaved[2]['signature_marker'] ?? null) !== '{{ttd_2}}'
        ) {
            throw new RuntimeException('Slot approved {{ttd_1}} harus tetap utuh dan langkah pending mendapat {{ttd_2}}: ' . json_encode($runningSaved));
        }
    }

    private function testChangeRouteSwapSlotsAndPreviewSingleSignAndBulkSignOnRealPdf(): void {
        $specPathRel = 'storage/uploads/signatures/test_sig_ubah_alur_' . bin2hex(random_bytes(3)) . '.png';
        $specPathAbs = BASE_PATH . '/public/' . $specPathRel;
        $this->tempFiles[] = $specPathAbs;
        $this->createTestSignaturePng($specPathAbs);

        foreach ([7, 8] as $uid) {
            $this->ensureLecturerCredential($uid, $specPathRel);
        }

        // Buat PDF nyata dengan {{ttd_1}} di y=500 dan {{ttd_2}} di y=220
        $relPdf = 'storage/uploads/documents/test_multi_dosen_' . bin2hex(random_bytes(4)) . '.pdf';
        $absPdf = BASE_PATH . '/public/' . $relPdf;
        $this->tempFiles[] = $absPdf;
        $this->createTestPdfWithMarkers($absPdf, [
            ['text' => 'SURAT TUGAS MULTI DOSEN', 'x' => 80, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 500],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 220],
            ['text' => '{{qr_verifikasi}}', 'x' => 80, 'y' => 90],
        ]);

        // Dokumen awal: 1 pejabat struktural Kaprodi (slot {{ttd_1}})
        $docId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2,
            'status'                     => 'checking_staff',
            'current_step'               => 1,
            'file_path'                  => $relPdf,
        ]);
        $this->insertStep($docId, 0, null, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending');
        $this->insertStep($docId, 1, 3, 'penandatangan', 'Kaprodi', 'sign', 'pending', '{{ttd_1}}');

        // Checklist item 5 & 6c: ganti pejabat struktural menjadi 2 Dosen dengan slot TERTUKAR:
        // Step 1 (Dosen user 7) -> {{ttd_2}} (y=220), Step 2 (Dosen user 8) -> {{ttd_1}} (y=500)
        $swappedSteps = json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 7,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
            [
                'step_order'       => 2,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]);

        $resSwap = $this->runChangeRoute($docId, 1002, $swappedSteps, 'Ganti ke 2 Dosen dengan slot tertukar');
        if (($resSwap['json']['success'] ?? false) !== true) {
            throw new RuntimeException('Ubah Alur swap slot gagal: ' . $resSwap['stdout']);
        }

        // Teruskan dokumen ke antrean Penandatangan 1 (user 7, slot {{ttd_2}})
        DocumentWorkflow::forwardByStaff($docId, 1002);

        // Pratinjau tanda tangan user 7 harus berhasil dan menempel di {{ttd_2}} (y=220), bukan y=500
        $previewBytes = DocumentWorkflow::createSignaturePreviewPdf($docId, 7);
        $previewPath = BASE_PATH . '/storage/.tmp_preview_' . bin2hex(random_bytes(4)) . '.pdf';
        file_put_contents($previewPath, $previewBytes);
        $this->tempFiles[] = $previewPath;
        $previewInsp = $this->inspectStampedPdf($previewPath, 220.0);
        if (!empty($previewInsp['hasCornerBadge']) || empty($previewInsp['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Pratinjau user 7 harus menempel tepat di slot {{ttd_2}} (y=220). Insp: ' . json_encode($previewInsp));
        }

        // Single sign oleh user 7 (langkah antara -> {{ttd_2}} di y=220)
        DocumentWorkflow::signStep($docId, 1, 7, '123456', hash('sha256', 'step1-' . $docId), ['decision_note' => 'TTD Dosen 1']);
        $midDoc = $this->documentModel->find($docId);
        if (($midDoc['status'] ?? '') !== 'waiting_signature' || (int) ($midDoc['current_step'] ?? 0) !== 2) {
            throw new RuntimeException('Setelah single sign langkah 1, dokumen harus lanjut ke langkah 2 waiting_signature.');
        }
        $midPdfAbs = BASE_PATH . '/public/' . ltrim((string) $midDoc['file_path'], '/');
        $this->tempFiles[] = $midPdfAbs;
        $midScan = PdfSigner::scanMarkers($midPdfAbs, ['{{ttd_1}}']);
        if (!empty($midScan['missing'])) {
            throw new RuntimeException('Setelah user 7 menandatangani {{ttd_2}}, penanda {{ttd_1}} harus tetap ada untuk user 8.');
        }

        // Tanda Tangan Massal (bulk sign) oleh user 8 untuk langkah 2 ({{ttd_1}} di y=500)
        $bulkRes = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
\$_POST = [
    'action'       => 'sign',
    'document_ids' => [{$docId}],
    'pin'          => '123456',
];
\\App\\Helpers\\Session::set('user_id', 8);
\\App\\Helpers\\Session::set('role', 'dosen');
register_shutdown_function(static function (): void {
    fwrite(STDERR, 'HTTP_CODE=' . http_response_code() . "\\n");
});
\$c = new \\App\\Controllers\\Dosen\\ActionController();
\$c->submitMassAction(new \\Core\\Request(), new \\Core\\Response());
PHP, '.tmp_bulk_multi_dosen_');

        $bulkJson = json_decode(trim($bulkRes['stdout']), true);
        if (!is_array($bulkJson) || ($bulkJson['ok'] ?? false) !== true || !in_array($docId, $bulkJson['success_ids'] ?? [], true)) {
            throw new RuntimeException('Bulk sign langkah 2 oleh user 8 gagal. Out: ' . $bulkRes['stdout'] . ' Err: ' . $bulkRes['stderr']);
        }

        $finalDoc = $this->documentModel->find($docId);
        if (($finalDoc['status'] ?? '') !== 'signed') {
            throw new RuntimeException('Dokumen harus berstatus signed setelah bulk sign penandatangan terakhir.');
        }
        $finalPdfAbs = BASE_PATH . '/public/' . ltrim((string) $finalDoc['file_path'], '/');
        $this->tempFiles[] = $finalPdfAbs;

        $inspSlot2 = $this->inspectStampedPdf($finalPdfAbs, 220.0);
        $inspSlot1 = $this->inspectStampedPdf($finalPdfAbs, 500.0);
        if (!empty($inspSlot2['hasCornerBadge']) || empty($inspSlot2['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Spesimen user 7 tidak menempel pada koordinat {{ttd_2}} (y=220). Insp: ' . json_encode($inspSlot2));
        }
        if (!empty($inspSlot1['hasCornerBadge']) || empty($inspSlot1['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Spesimen user 8 (bulk sign) tidak menempel pada koordinat {{ttd_1}} (y=500). Insp: ' . json_encode($inspSlot1));
        }
    }

    private function testChangeRouteOnPartiallySignedDocumentPreservesApprovedSlotAndSignsFinal(): void {
        $specPathRel = 'storage/uploads/signatures/test_sig_partial_' . bin2hex(random_bytes(3)) . '.png';
        $specPathAbs = BASE_PATH . '/public/' . $specPathRel;
        $this->tempFiles[] = $specPathAbs;
        $this->createTestSignaturePng($specPathAbs);

        foreach ([7, 8] as $uid) {
            $this->ensureLecturerCredential($uid, $specPathRel);
        }

        $relPdf = 'storage/uploads/documents/test_partial_ubah_alur_' . bin2hex(random_bytes(4)) . '.pdf';
        $absPdf = BASE_PATH . '/public/' . $relPdf;
        $this->tempFiles[] = $absPdf;
        $this->createTestPdfWithMarkers($absPdf, [
            ['text' => 'SURAT KEPUTUSAN 2 PENANDATANGAN', 'x' => 80, 'y' => 760],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 500],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 220],
            ['text' => '{{qr_verifikasi}}', 'x' => 80, 'y' => 90],
        ]);

        // Dokumen 2 penandatangan: langkah 1 (Dosen user 7, {{ttd_1}}), langkah 2 (Kajur user 4, {{ttd_2}})
        $docId = $this->insertTempDocument([
            'document_type_id'           => 2,
            'created_by'                 => 1,
            'applicant_type'             => 'mahasiswa',
            'applicant_user_id'          => 1,
            'applicant_academic_unit_id' => 2,
            'status'                     => 'waiting_signature',
            'current_step'               => 1,
            'file_path'                  => $relPdf,
        ]);
        $this->insertStep($docId, 0, 1002, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved');
        $this->insertStep($docId, 1, 7, 'penandatangan', 'Dosen', 'sign', 'pending', '{{ttd_1}}');
        $this->insertStep($docId, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', '{{ttd_2}}');

        // Langkah 1 menandatangani {{ttd_1}} (menutup {{ttd_1}} dengan kotak putih -> masuk hidden_markers)
        DocumentWorkflow::signStep($docId, 1, 7, '123456', hash('sha256', 'partial-step1-' . $docId), ['decision_note' => 'TTD 1']);
        $midDoc = $this->documentModel->find($docId);
        $midPdfAbs = BASE_PATH . '/public/' . ltrim((string) ($midDoc['file_path'] ?? ''), '/');
        $this->tempFiles[] = $midPdfAbs;

        $discoverMid = PdfSigner::discoverSignatureMarkers($midPdfAbs);
        if (($discoverMid['status'] ?? '') !== 'success'
            || !in_array('{{ttd_2}}', $discoverMid['markers'] ?? [], true)
            || !in_array('{{ttd_1}}', $discoverMid['hidden_markers'] ?? [], true)
        ) {
            throw new RuntimeException('Setelah TTD 1, {{ttd_2}} harus visible dan {{ttd_1}} harus masuk hidden_markers. Got: ' . json_encode($discoverMid));
        }

        // Coba pakai ulang slot {{ttd_1}} (milik langkah approved) pada langkah pending -> harus ditolak 422
        $reuseApprovedSlotSteps = json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_1}}',
            ],
        ]);
        $resReuse = $this->runChangeRoute($docId, 1002, $reuseApprovedSlotSteps, 'Coba pakai ulang slot approved');
        if (($resReuse['json']['success'] ?? true) !== false || !str_contains($resReuse['stderr'], 'HTTP_CODE=422')) {
            throw new RuntimeException('Ubah Alur harus menolak pemakaian ulang slot {{ttd_1}} milik langkah approved. Out: ' . $resReuse['stdout']);
        }

        // Staff TU mengubah langkah 2 (pending pada {{ttd_2}}) menjadi Dosen user 8 -> harus sukses 200
        $validPartialUpdateSteps = json_encode([
            [
                'step_order'       => 1,
                'role_label'       => 'Dosen',
                'verifier_id'      => 8,
                'action_type'      => 'sign',
                'signature_marker' => '{{ttd_2}}',
            ],
        ]);
        $resUpdate = $this->runChangeRoute($docId, 1002, $validPartialUpdateSteps, 'Ganti penandatangan ke-2 setelah langkah 1 approved');
        if (($resUpdate['json']['success'] ?? false) !== true || !str_contains($resUpdate['stderr'], 'HTTP_CODE=200')) {
            throw new RuntimeException('Ubah Alur pada dokumen sebagian approved harus berhasil. Out: ' . $resUpdate['stdout'] . ' Err: ' . $resUpdate['stderr']);
        }

        $savedSteps = $this->documentModel->getVerificationSteps($docId);
        if (($savedSteps[1]['raw_status'] ?? '') !== 'approved'
            || ($savedSteps[1]['signature_marker'] ?? null) !== '{{ttd_1}}'
            || ($savedSteps[2]['raw_status'] ?? '') !== 'pending'
            || (int) ($savedSteps[2]['verifier_id'] ?? 0) !== 8
            || ($savedSteps[2]['signature_marker'] ?? null) !== '{{ttd_2}}'
        ) {
            throw new RuntimeException('Langkah approved {{ttd_1}} harus terkunci dan langkah pending ke-2 berpindah ke user 8 pada {{ttd_2}}. Got: ' . json_encode($savedSteps));
        }

        // Penandatangan ke-2 (user 8) menandatangani final pada {{ttd_2}}
        DocumentWorkflow::signStep($docId, 2, 8, '123456', hash('sha256', 'partial-step2-' . $docId), ['decision_note' => 'TTD 2 Final']);
        $finalDoc = $this->documentModel->find($docId);
        if (($finalDoc['status'] ?? '') !== 'signed') {
            throw new RuntimeException('Dokumen harus berstatus signed setelah penandatangan ke-2 menandatangani final.');
        }

        $finalPdfAbs = BASE_PATH . '/public/' . ltrim((string) ($finalDoc['file_path'] ?? ''), '/');
        $this->tempFiles[] = $finalPdfAbs;
        $insp1 = $this->inspectStampedPdf($finalPdfAbs, 500.0);
        $insp2 = $this->inspectStampedPdf($finalPdfAbs, 220.0);
        if (!empty($insp1['hasCornerBadge']) || empty($insp1['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Spesimen penandatangan 1 harus tetap menempel di {{ttd_1}} (y=500). Insp: ' . json_encode($insp1));
        }
        if (!empty($insp2['hasCornerBadge']) || empty($insp2['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Spesimen penandatangan 2 harus menempel di {{ttd_2}} (y=220). Insp: ' . json_encode($insp2));
        }
    }

    /**
     * @return array{stdout: string, stderr: string, json: ?array<string, mixed>}
     */
    private function runChangeRoute(int $docId, int $staffUserId, string $stepsJson, string $reason): array {
        $stepsEsc = var_export($stepsJson, true);
        $reasonEsc = var_export($reason, true);
        $res = IsolatedPhpRunner::run(<<<PHP
\$_SERVER['REQUEST_METHOD'] = 'POST';
\$_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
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
PHP, '.tmp_change_route_');

        $decoded = json_decode(trim($res['stdout']), true);
        return [
            'stdout' => $res['stdout'],
            'stderr' => $res['stderr'],
            'json'   => is_array($decoded) ? $decoded : null,
        ];
    }

    private function insertTempDocument(array $data): int {
        $code = 'TEST-UA-' . bin2hex(random_bytes(4));
        $stmt = $this->db->prepare("
            INSERT INTO documents (
                submission_code, title, subject, document_type_id, created_by,
                applicant_type, applicant_user_id, applicant_academic_unit_id,
                status, current_step, file_path, created_at, updated_at
            ) VALUES (
                :code, :title, :subject, :dt_id, :created_by,
                :app_type, :app_uid, :app_unit,
                :status, :step, :fpath, NOW(), NOW()
            ) RETURNING id
        ");
        $stmt->execute([
            'code'       => $code,
            'title'      => $data['title'] ?? 'Dokumen Uji Ubah Alur',
            'subject'    => $data['subject'] ?? 'Pengujian Ubah Alur Multi-Dosen',
            'dt_id'      => $data['document_type_id'] ?? 2,
            'created_by' => $data['created_by'] ?? 1,
            'app_type'   => $data['applicant_type'] ?? 'mahasiswa',
            'app_uid'    => $data['applicant_user_id'] ?? 1,
            'app_unit'   => $data['applicant_academic_unit_id'] ?? 2,
            'status'     => $data['status'] ?? 'checking_staff',
            'step'       => $data['current_step'] ?? 1,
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
                document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at, updated_at
            ) VALUES (
                :doc_id, :step_order, :approver_uid, :role_type, :role_label, :action_type, :signature_marker, :status, NOW(), NOW()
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

    /**
     * @param array<int, array{text: string, x: int|float, y: int|float}> $items
     */
    private function createTestPdfWithMarkers(string $outputPath, array $items): void {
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

    private function createTestSignaturePng(string $outputPath): void {
        $pngjsPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pngjs');
        $outEsc = str_replace('\\', '/', $outputPath);
        $js = <<<JS
const fs = require('fs');
const { PNG } = require('{$pngjsPath}');
const png = new PNG({ width: 120, height: 50 });
for (let y = 0; y < png.height; y++) {
    for (let x = 0; x < png.width; x++) {
        const idx = (png.width * y + x) << 2;
        const isStroke = Math.abs(y - 25) < 3 && x > 10 && x < 110;
        png.data[idx] = 10;
        png.data[idx + 1] = 30;
        png.data[idx + 2] = 90;
        png.data[idx + 3] = isStroke ? 255 : 0;
    }
}
fs.writeFileSync('{$outEsc}', PNG.sync.write(png));
JS;
        $this->runNodeScript($js, 'Gagal membuat PNG uji');
    }

    /**
     * @return array<string, mixed>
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
