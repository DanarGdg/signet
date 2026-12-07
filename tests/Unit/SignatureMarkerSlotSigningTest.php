<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;
use App\Services\DocumentWorkflow;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\IsolatedPhpRunner;
use Throwable;

class SignatureMarkerSlotSigningTest {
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
            'testSignatureMarkerColumnsExistAndMigrationIsIdempotent',
            'testPdfScannerAndStamperSupportExactTtdMarkerWithoutCornerFallback',
            'testMultiPenandatanganSameRoleLabelAndSwappedSlotsPreviewIntermediateAndFinalWithLetterNumberAndQr',
            'testBulkSignAndNullSignatureMarkerFallback',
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
            \Tests\Support\TestDbCleanup::deleteDocuments($this->db, $this->cleanupDocIds);
            $this->cleanupDocIds = [];
        }
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    public function testSignatureMarkerColumnsExistAndMigrationIsIdempotent(): void {
        $migrationPath = BASE_PATH . '/database/migration_signature_marker.sql';
        if (!is_file($migrationPath)) {
            throw new RuntimeException('File migrasi database/migration_signature_marker.sql tidak ditemukan.');
        }

        $sql = file_get_contents($migrationPath);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('File migrasi database/migration_signature_marker.sql kosong.');
        }

        // Jalankan dua kali untuk memastikan sifat idempoten terhadap database nyata
        $this->db->exec($sql);
        $this->db->exec($sql);

        foreach (['approval_routes', 'document_approval_steps'] as $table) {
            $stmt = $this->db->prepare("
                SELECT data_type, character_maximum_length, is_nullable
                FROM information_schema.columns
                WHERE table_schema = 'public'
                  AND table_name = :table_name
                  AND column_name = 'signature_marker'
            ");
            $stmt->execute(['table_name' => $table]);
            $col = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$col) {
                throw new RuntimeException("Kolom signature_marker tidak ditemukan pada tabel {$table}.");
            }
            if (($col['data_type'] ?? '') !== 'character varying' || (int) ($col['character_maximum_length'] ?? 0) !== 50) {
                throw new RuntimeException("Tipe kolom signature_marker pada {$table} bukan VARCHAR(50).");
            }
            if (($col['is_nullable'] ?? '') !== 'YES') {
                throw new RuntimeException("Kolom signature_marker pada {$table} harus NULLable.");
            }
        }
    }

    public function testPdfScannerAndStamperSupportExactTtdMarkerWithoutCornerFallback(): void {
        $srcPdf = sys_get_temp_dir() . '/signet_ttd_exact_' . bin2hex(random_bytes(4)) . '.pdf';
        $outPdf = sys_get_temp_dir() . '/signet_ttd_exact_out_' . bin2hex(random_bytes(4)) . '.pdf';
        $sigPng = sys_get_temp_dir() . '/signet_sig_' . bin2hex(random_bytes(4)) . '.png';
        $this->cleanupFiles[] = $srcPdf;
        $this->cleanupFiles[] = $outPdf;
        $this->cleanupFiles[] = $sigPng;

        $this->createTestPdfWithMarkers($srcPdf, [
            ['text' => '{{ttd}}', 'x' => 180, 'y' => 480],
        ]);
        $this->createTestSignaturePng($sigPng);

        $scan = PdfSigner::scanMarkers($srcPdf, ['{{ttd}}']);
        if (($scan['status'] ?? '') !== 'success') {
            throw new RuntimeException('scanMarkers gagal: ' . ($scan['message'] ?? 'unknown'));
        }
        if (empty($scan['has_ttd'])) {
            throw new RuntimeException('scanMarkers harus mengembalikan has_ttd = true untuk token persis {{ttd}}.');
        }
        if (empty($scan['has_markers'])) {
            throw new RuntimeException('scanMarkers harus mengembalikan has_markers = true untuk {{ttd}}.');
        }
        $ttdMarker = $scan['markers']['ttd'] ?? null;
        if (!is_array($ttdMarker) || !isset($ttdMarker['x'], $ttdMarker['y'])) {
            throw new RuntimeException('Koordinat markers[ttd] tidak ditemukan.');
        }

        $stampError = null;
        $ok = PdfSigner::stamp($srcPdf, $outPdf, [
            'signature_image' => $sigPng,
            'signer_name'     => 'Dr. Budi Santoso, M.T.',
            'signer_nim'      => '198001012005011001',
            'tracking_code'   => 'TEST-TTD-EXACT',
            'position'        => 'bottom_left',
            'target_page'     => 'last',
            'markers'         => $scan['markers'],
            'letter_number'   => '',
        ], $stampError);

        if (!$ok || !is_file($outPdf)) {
            throw new RuntimeException('PdfSigner::stamp gagal: ' . ($stampError ?? 'unknown'));
        }

        $inspection = $this->inspectStampedPdf($outPdf);
        if (!empty($inspection['hasCornerBadge'])) {
            throw new RuntimeException('Stamper jatuh ke fallback sudut halaman padahal koordinat {{ttd}} tersedia.');
        }
        if (empty($inspection['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Kotak penutup putih untuk {{ttd}} tidak ditemukan pada koordinat target.');
        }
        if (($inspection['imageCount'] ?? 0) < 1) {
            throw new RuntimeException('Gambar spesimen tanda tangan tidak tertempel pada PDF.');
        }
    }

    public function testMultiPenandatanganSameRoleLabelAndSwappedSlotsPreviewIntermediateAndFinalWithLetterNumberAndQr(): void {
        $subCode = 'TEST-SLOT-MULTI-' . bin2hex(random_bytes(4));
        $relDraftPath = 'storage/uploads/documents/test_slot_' . $subCode . '.pdf';
        $absDraftPath = BASE_PATH . '/public/' . $relDraftPath;
        if (!is_dir(dirname($absDraftPath))) {
            mkdir(dirname($absDraftPath), 0777, true);
        }
        $this->cleanupFiles[] = $absDraftPath;

        $this->createTestPdfWithMarkers($absDraftPath, [
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 720],
            ['text' => '{{ttd_1}}', 'x' => 120, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 360, 'y' => 320],
            ['text' => '{{qr_verifikasi}}', 'x' => 80, 'y' => 140],
        ]);

        $routeSteps = [
            [
                'step_order'       => 1,
                'approver_user_id' => 3,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
            [
                'step_order'       => 2,
                'approver_user_id' => 4,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ],
        ];

        $docId = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCode,
                'title'                      => 'Uji Multi-Penandatangan Dosen Slot Ditukar',
                'subject'                    => 'Uji Slot Eksplisit',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            $routeSteps,
            1,
            $relDraftPath,
            (int) filesize($absDraftPath)
        );
        $this->cleanupDocIds[] = $docId;

        // Tetapkan slot eksplisit secara ditukar: langkah 1 -> {{ttd_2}}, langkah 2 -> {{ttd_1}}
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_2}}' WHERE document_id = :id AND step_order = 1")
            ->execute(['id' => $docId]);
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd_1}}' WHERE document_id = :id AND step_order = 2")
            ->execute(['id' => $docId]);

        DocumentWorkflow::submitDraft($docId, 1);
        DocumentWorkflow::forwardByStaff($docId, 2, null, 'Diteruskan ke Dosen 1');

        // 1. Pratinjau langkah 1 harus menempel di {{ttd_2}} (y=320), bukan {{ttd_1}} (y=520)
        $preview1Bytes = DocumentWorkflow::createSignaturePreviewPdf($docId, 3);
        $preview1Path = sys_get_temp_dir() . '/signet_prev1_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $preview1Path;
        file_put_contents($preview1Path, $preview1Bytes);

        $prev1Inspect = $this->inspectStampedPdf($preview1Path, 320.0);
        if (!empty($prev1Inspect['hasCornerBadge']) || empty($prev1Inspect['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Pratinjau langkah 1 gagal menempel presisi pada slot {{ttd_2}} (y=320).');
        }
        $prev1WrongSlot = $this->inspectStampedPdf($preview1Path, 520.0);
        if (!empty($prev1WrongSlot['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Pratinjau langkah 1 tidak boleh menempel pada slot {{ttd_1}} (y=520).');
        }

        // 2. Penandatanganan tahap antara (langkah 1) harus menempel di {{ttd_2}} (y=320)
        DocumentWorkflow::signStep($docId, 1, 3, 'password123', hash('sha256', $subCode . '-S1'), [
            'decision_note' => 'TTD Tahap 1',
        ]);

        $stmtDoc = $this->db->prepare('SELECT status, current_step, file_path, letter_number FROM documents WHERE id = :id');
        $stmtDoc->execute(['id' => $docId]);
        $midDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        if (($midDoc['status'] ?? '') !== 'waiting_signature' || (int) ($midDoc['current_step'] ?? 0) !== 2) {
            throw new RuntimeException('Status dokumen setelah tahap antara harus waiting_signature pada step 2.');
        }
        $midAbsPath = BASE_PATH . '/public/' . ltrim((string) $midDoc['file_path'], '/');
        $this->cleanupFiles[] = $midAbsPath;
        $midInspect = $this->inspectStampedPdf($midAbsPath, 320.0);
        if (!empty($midInspect['hasCornerBadge']) || empty($midInspect['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Stempel tahap antara gagal menempel presisi pada {{ttd_2}} (y=320).');
        }

        // 3. Pratinjau langkah 2 harus menempel di {{ttd_1}} (y=520)
        $preview2Bytes = DocumentWorkflow::createSignaturePreviewPdf($docId, 4);
        $preview2Path = sys_get_temp_dir() . '/signet_prev2_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $preview2Path;
        file_put_contents($preview2Path, $preview2Bytes);

        $prev2Inspect = $this->inspectStampedPdf($preview2Path, 520.0);
        if (!empty($prev2Inspect['hasCornerBadge']) || empty($prev2Inspect['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Pratinjau langkah 2 gagal menempel presisi pada slot {{ttd_1}} (y=520).');
        }

        // 4. Penandatanganan tahap final (langkah 2) harus menempel di {{ttd_1}} (y=520) + alokasi nomor surat + QR
        $letterNumber = DocumentWorkflow::signStep($docId, 2, 4, 'password123', hash('sha256', $subCode . '-S2'), [
            'decision_note' => 'TTD Final',
        ]);
        if (trim($letterNumber) === '') {
            throw new RuntimeException('Nomor surat resmi gagal dialokasikan pada tahap final (ADR-0004).');
        }

        $stmtDoc->execute(['id' => $docId]);
        $finalDoc = $stmtDoc->fetch(PDO::FETCH_ASSOC);
        if (($finalDoc['status'] ?? '') !== 'signed' || trim((string) ($finalDoc['letter_number'] ?? '')) === '') {
            throw new RuntimeException('Dokumen final harus berstatus signed dan memiliki letter_number.');
        }

        $finalAbsPath = BASE_PATH . '/public/' . ltrim((string) $finalDoc['file_path'], '/');
        $this->cleanupFiles[] = $finalAbsPath;
        $finalInspectTtd1 = $this->inspectStampedPdf($finalAbsPath, 520.0);
        $finalInspectQr = $this->inspectStampedPdf($finalAbsPath, 140.0);
        $finalInspectNomor = $this->inspectStampedPdf($finalAbsPath, 720.0);
        if (empty($finalInspectTtd1['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Stempel tahap final gagal menempel presisi pada {{ttd_1}} (y=520).');
        }
        if (empty($finalInspectQr['hasWhiteCoverNearY'])) {
            throw new RuntimeException('QR verifikasi gagal menempel presisi pada {{qr_verifikasi}} (y=140).');
        }
        if (empty($finalInspectNomor['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Nomor surat resmi gagal menempel presisi pada {{nomor_surat}} (y=720).');
        }
        $finalExtractedText = $this->extractPdfText($finalAbsPath);
        $compactText = preg_replace('/\s+/', '', $finalExtractedText) ?? $finalExtractedText;
        $compactLetterNumber = preg_replace('/\s+/', '', $letterNumber) ?? $letterNumber;
        if (!str_contains($compactText, $compactLetterNumber)) {
            throw new RuntimeException('Teks nomor surat resmi (' . $letterNumber . ') tidak ditemukan pada PDF final. Extracted: ' . substr($finalExtractedText, 0, 300));
        }
    }

    public function testBulkSignAndNullSignatureMarkerFallback(): void {
        // Dokumen dengan slot eksplisit {{ttd}}
        $subCodeExplicitTtd = 'TEST-BULK-TTD-' . bin2hex(random_bytes(4));
        $relExplicitTtd = 'storage/uploads/documents/test_bulk_ttd_' . $subCodeExplicitTtd . '.pdf';
        $absExplicitTtd = BASE_PATH . '/public/' . $relExplicitTtd;
        if (!is_dir(dirname($absExplicitTtd))) {
            mkdir(dirname($absExplicitTtd), 0777, true);
        }
        $this->cleanupFiles[] = $absExplicitTtd;
        $this->createTestPdfWithMarkers($absExplicitTtd, [
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd}}', 'x' => 300, 'y' => 460],
            ['text' => '{{qr_verifikasi}}', 'x' => 80, 'y' => 120],
        ]);

        // Dokumen dengan signature_marker NULL -> fallback sementara ke role_label ('Kaprodi' -> {{ttd_kaprodi}})
        $subCodeNullFallback = 'TEST-BULK-NULL-' . bin2hex(random_bytes(4));
        $relNullFallback = 'storage/uploads/documents/test_bulk_null_' . $subCodeNullFallback . '.pdf';
        $absNullFallback = BASE_PATH . '/public/' . $relNullFallback;
        $this->cleanupFiles[] = $absNullFallback;
        $this->createTestPdfWithMarkers($absNullFallback, [
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 100, 'y' => 700],
            ['text' => '{{ttd_kaprodi}}', 'x' => 300, 'y' => 400],
            ['text' => '{{qr_verifikasi}}', 'x' => 80, 'y' => 120],
        ]);

        $docIdExplicitTtd = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCodeExplicitTtd,
                'title'                      => 'Uji Bulk Sign Slot Eksplisit',
                'subject'                    => 'Bulk Explicit TTD',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => 3,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Dosen',
                'action_type'      => 'sign',
            ]],
            1,
            $relExplicitTtd,
            (int) filesize($absExplicitTtd)
        );
        $this->cleanupDocIds[] = $docIdExplicitTtd;
        $this->db->prepare("UPDATE document_approval_steps SET signature_marker = '{{ttd}}' WHERE document_id = :id AND step_order = 1")
            ->execute(['id' => $docIdExplicitTtd]);

        $docIdNullFallback = DocumentWorkflow::createSubmission(
            [
                'submission_code'            => $subCodeNullFallback,
                'title'                      => 'Uji Bulk Sign Fallback NULL',
                'subject'                    => 'Bulk Null Fallback',
                'document_type_id'           => 1,
                'created_by'                 => 1,
                'applicant_type'             => 'mahasiswa',
                'applicant_user_id'          => 1,
                'applicant_academic_unit_id' => 2,
                'route_type'                 => 'pejabat',
                'status'                     => 'draft',
            ],
            [[
                'step_order'       => 1,
                'approver_user_id' => 3,
                'role_type'        => 'penandatangan',
                'role_label'       => 'Kaprodi',
                'action_type'      => 'sign',
            ]],
            1,
            $relNullFallback,
            (int) filesize($absNullFallback)
        );
        $this->cleanupDocIds[] = $docIdNullFallback;

        DocumentWorkflow::submitDraft($docIdExplicitTtd, 1);
        DocumentWorkflow::forwardByStaff($docIdExplicitTtd, 2, null, 'Forward Explicit TTD');
        DocumentWorkflow::submitDraft($docIdNullFallback, 1);
        DocumentWorkflow::forwardByStaff($docIdNullFallback, 2, null, 'Forward Null Fallback');

        $phpBody = sprintf(
            <<<'PHP'
\App\Helpers\Session::set('user_id', 3);
\App\Helpers\Session::set('role', 'dosen');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'action' => 'sign',
    'pin' => '123456',
    'document_ids' => [%d, %d],
];
$controller = new \App\Controllers\Dosen\ActionController();
$controller->submitMassAction(new \Core\Request(), new \Core\Response());
PHP,
            $docIdExplicitTtd,
            $docIdNullFallback
        );

        $res = IsolatedPhpRunner::run($phpBody, '.tmp_bulk_slot_');
        $json = json_decode(trim($res['stdout']), true);
        if (!is_array($json) || empty($json['ok']) || count($json['success_ids'] ?? []) !== 2) {
            throw new RuntimeException('Bulk sign gagal: ' . $res['stdout'] . ' ' . $res['stderr']);
        }

        $stmt = $this->db->prepare('SELECT status, file_path FROM documents WHERE id = :id');

        $stmt->execute(['id' => $docIdExplicitTtd]);
        $rowExplicitTtd = $stmt->fetch(PDO::FETCH_ASSOC);
        $finalAbsExplicitTtd = BASE_PATH . '/public/' . ltrim((string) ($rowExplicitTtd['file_path'] ?? ''), '/');
        $this->cleanupFiles[] = $finalAbsExplicitTtd;
        if (($rowExplicitTtd['status'] ?? '') !== 'signed') {
            throw new RuntimeException('Dokumen slot eksplisit {{ttd}} harus berstatus signed setelah bulk sign.');
        }
        $inspExplicitTtd = $this->inspectStampedPdf($finalAbsExplicitTtd, 460.0);
        if (!empty($inspExplicitTtd['hasCornerBadge']) || empty($inspExplicitTtd['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Bulk sign dokumen slot eksplisit gagal menempel presisi pada {{ttd}} (y=460).');
        }

        $stmt->execute(['id' => $docIdNullFallback]);
        $rowNullFallback = $stmt->fetch(PDO::FETCH_ASSOC);
        $finalAbsNullFallback = BASE_PATH . '/public/' . ltrim((string) ($rowNullFallback['file_path'] ?? ''), '/');
        $this->cleanupFiles[] = $finalAbsNullFallback;
        if (($rowNullFallback['status'] ?? '') !== 'signed') {
            throw new RuntimeException('Dokumen fallback NULL harus berstatus signed setelah bulk sign.');
        }
        $inspNullFallback = $this->inspectStampedPdf($finalAbsNullFallback, 400.0);
        if (!empty($inspNullFallback['hasCornerBadge']) || empty($inspNullFallback['hasWhiteCoverNearY'])) {
            throw new RuntimeException('Bulk sign dokumen fallback NULL gagal fallback ke {{ttd_kaprodi}} (y=400).');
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
    const items = {$itemsJson};
    for (const item of items) {
        page.drawText(item.text, { x: item.x, y: item.y, size: 11, font });
    }
    fs.writeFileSync('{$outEsc}', await doc.save());
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $this->runNodeScript($js, 'Gagal membuat PDF uji');
        if (!is_file($outputPath)) {
            throw new RuntimeException('Gagal membuat PDF uji: berkas keluaran tidak terbentuk.');
        }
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
        if (!is_file($outputPath)) {
            throw new RuntimeException('Gagal membuat PNG uji: berkas keluaran tidak terbentuk.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function inspectStampedPdf(string $pdfPath, float $expectedY = 480.0): array {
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
    const resources = page.node.Resources();
    const xObj = resources ? resources.lookup(PDFName.of('XObject')) : null;
    const imageCount = xObj && xObj.dict ? xObj.dict.size : 0;

    // pdf-lib draws rectangles using cm translation + 0 0 w h re OR m/l/h
    const rectMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+re/g)];
    const cmMatches = [...text.matchAll(/1\s+0\s+0\s+1\s+([\d.-]+)\s+([\d.-]+)\s+cm/g)];
    const moveMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+m\b/g)];
    const nearY = (y) => Math.abs(parseFloat(y) - __EXPECTED_Y__) < 35;
    const hasWhiteCoverNearY =
        rectMatches.some((m) => nearY(m[2])) ||
        cmMatches.some((m) => nearY(m[2])) ||
        moveMatches.some((m) => nearY(m[2]));

    console.log(JSON.stringify({ imageCount, hasWhiteCoverNearY }));
})().catch((err) => { console.error(err); process.exit(1); });
JS;
        $js = str_replace(
            ['__PDF_LIB__', '__PDF_PATH__', '__EXPECTED_Y__'],
            [$pdfLibPath, $pdfEsc, (string) $expectedY],
            $template
        );
        $stdout = $this->runNodeScript($js, 'Gagal menginspeksi PDF hasil stempel');
        $decoded = json_decode($stdout, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Output inspeksi PDF tidak valid: ' . $stdout);
        }

        $extractedText = $this->extractPdfText($pdfPath);
        $decoded['hasCornerBadge'] =
            str_contains($extractedText, 'Yang menyatakan,')
            || str_contains($extractedText, 'NIM. ');

        return $decoded;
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

    private function runNodeScript(string $js, string $errorPrefix): string {
        $tmpJs = sys_get_temp_dir() . '/signet_node_' . bin2hex(random_bytes(4)) . '.js';
        $this->cleanupFiles[] = $tmpJs;
        file_put_contents($tmpJs, $js);
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($tmpJs) . ' 2>&1', $out, $code);
        if ($code !== 0) {
            throw new RuntimeException($errorPrefix . ': ' . implode("\n", $out));
        }
        return implode("\n", $out);
    }
}
