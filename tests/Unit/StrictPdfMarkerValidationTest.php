<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use App\Helpers\PdfSigner;
use RuntimeException;
use Throwable;

class StrictPdfMarkerValidationTest {
    private array $cleanupFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testStrictModeAcceptsExactNumberedMarkersWithAndWithoutQrAndReportsNomorSurat',
            'testStrictModeRejectsMissingRequiredMarkers',
            'testStrictModeRejectsOrphanSingleTtdAndExtraNumberedTtdMarkers',
            'testNonStrictModeRemainsBackwardsCompatible',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            } finally {
                $this->tearDown();
            }
        }

        return $results;
    }

    private function tearDown(): void {
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    public function testStrictModeAcceptsExactNumberedMarkersWithAndWithoutQrAndReportsNomorSurat(): void {
        $pdfWithQrAndNomor = $this->tempPdfPath('exact_with_qr_nomor');
        $this->createTestPdfWithMarkers($pdfWithQrAndNomor, [
            ['text' => 'Nomor: {{nomor_surat}}', 'x' => 72, 'y' => 740],
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
            ['text' => '{{qr_verifikasi}}', 'x' => 450, 'y' => 420],
        ]);

        $scanWith = FileUpload::scanPdfMarkers($pdfWithQrAndNomor, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(!empty($scanWith['success']), 'Mode ketat harus menerima {{ttd_1}}, {{ttd_2}} dengan {{qr_verifikasi}} dan {{nomor_surat}}. Error: ' . ($scanWith['error'] ?? ''));
        $this->assertSame([], $scanWith['missing'] ?? null, 'missing harus kosong.');
        $this->assertSame([], $scanWith['orphan_markers'] ?? null, 'orphan_markers harus kosong.');
        $this->assertTrue(($scanWith['has_nomor_surat'] ?? null) === true, 'has_nomor_surat harus true bila {{nomor_surat}} ada.');

        $pdfWithoutQrAndNomor = $this->tempPdfPath('exact_no_qr_no_nomor');
        $this->createTestPdfWithMarkers($pdfWithoutQrAndNomor, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
        ]);

        $scanWithout = FileUpload::scanPdfMarkers($pdfWithoutQrAndNomor, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(!empty($scanWithout['success']), 'Mode ketat harus menerima {{ttd_1}}, {{ttd_2}} tanpa {{qr_verifikasi}} dan tanpa {{nomor_surat}}. Error: ' . ($scanWithout['error'] ?? ''));
        $this->assertSame([], $scanWithout['missing'] ?? null, 'missing harus kosong.');
        $this->assertSame([], $scanWithout['orphan_markers'] ?? null, 'orphan_markers harus kosong.');
        $this->assertTrue(($scanWithout['has_nomor_surat'] ?? null) === false, 'has_nomor_surat harus false bila {{nomor_surat}} tidak ada.');
    }

    public function testStrictModeRejectsMissingRequiredMarkers(): void {
        $pdfMissing = $this->tempPdfPath('missing_ttd2');
        $this->createTestPdfWithMarkers($pdfMissing, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 740],
        ]);

        $scan = FileUpload::scanPdfMarkers($pdfMissing, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(empty($scan['success']), 'Mode ketat harus menolak PDF yang kekurangan {{ttd_2}}.');
        $this->assertSame(['{{ttd_2}}'], $scan['missing'] ?? null, 'missing harus melaporkan {{ttd_2}}.');
        $this->assertSame([], $scan['orphan_markers'] ?? null, 'orphan_markers harus kosong.');
        $this->assertTrue(str_contains((string) ($scan['error'] ?? ''), '{{ttd_2}}'), 'Pesan error harus menyebut {{ttd_2}}.');
        $this->assertTrue(($scan['has_nomor_surat'] ?? null) === true, 'has_nomor_surat harus tetap terdeteksi true.');
    }

    public function testStrictModeRejectsOrphanSingleTtdAndExtraNumberedTtdMarkers(): void {
        // Kasus A: {{ttd}} tunggal yatim
        $pdfOrphanSingle = $this->tempPdfPath('orphan_single');
        $this->createTestPdfWithMarkers($pdfOrphanSingle, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
            ['text' => '{{ttd}}', 'x' => 200, 'y' => 420],
        ]);

        $scanSingle = FileUpload::scanPdfMarkers($pdfOrphanSingle, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(empty($scanSingle['success']), 'Mode ketat harus menolak penanda yatim {{ttd}}.');
        $this->assertSame([], $scanSingle['missing'] ?? null, 'missing harus kosong.');
        $this->assertSame(['{{ttd}}'], $scanSingle['orphan_markers'] ?? null, 'orphan_markers harus memuat {{ttd}}.');
        $this->assertTrue(str_contains((string) ($scanSingle['error'] ?? ''), '{{ttd}}'), 'Pesan error harus menyebut {{ttd}}.');

        // Kasus B: {{ttd_3}} berlebih
        $pdfOrphanExtra = $this->tempPdfPath('orphan_extra');
        $this->createTestPdfWithMarkers($pdfOrphanExtra, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_2}}', 'x' => 320, 'y' => 520],
            ['text' => '{{ttd_3}}', 'x' => 200, 'y' => 420],
        ]);

        $scanExtra = FileUpload::scanPdfMarkers($pdfOrphanExtra, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(empty($scanExtra['success']), 'Mode ketat harus menolak penanda yatim {{ttd_3}}.');
        $this->assertSame([], $scanExtra['missing'] ?? null, 'missing harus kosong.');
        $this->assertSame(['{{ttd_3}}'], $scanExtra['orphan_markers'] ?? null, 'orphan_markers harus memuat {{ttd_3}}.');
        $this->assertTrue(str_contains((string) ($scanExtra['error'] ?? ''), '{{ttd_3}}'), 'Pesan error harus menyebut {{ttd_3}}.');

        // Kasus C: Kurang {{ttd_2}} dan ada yatim {{ttd_3}} sekaligus
        $pdfMixed = $this->tempPdfPath('mixed_missing_and_orphan');
        $this->createTestPdfWithMarkers($pdfMixed, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_3}}', 'x' => 320, 'y' => 520],
        ]);

        $scanMixed = FileUpload::scanPdfMarkers($pdfMixed, ['{{ttd_1}}', '{{ttd_2}}'], ['strict_ttd' => true]);
        $this->assertTrue(empty($scanMixed['success']), 'Mode ketat harus menolak kombinasi kurang & yatim.');
        $this->assertSame(['{{ttd_2}}'], $scanMixed['missing'] ?? null, 'missing harus memuat {{ttd_2}}.');
        $this->assertSame(['{{ttd_3}}'], $scanMixed['orphan_markers'] ?? null, 'orphan_markers harus memuat {{ttd_3}}.');
        $this->assertTrue(
            str_contains((string) ($scanMixed['error'] ?? ''), '{{ttd_2}}')
            && str_contains((string) ($scanMixed['error'] ?? ''), '{{ttd_3}}'),
            'Pesan error harus menyebut penanda hilang maupun penanda yatim.'
        );
    }

    public function testNonStrictModeRemainsBackwardsCompatible(): void {
        $pdf = $this->tempPdfPath('non_strict');
        $this->createTestPdfWithMarkers($pdf, [
            ['text' => '{{ttd_1}}', 'x' => 100, 'y' => 520],
            ['text' => '{{ttd_3}}', 'x' => 320, 'y' => 520],
            ['text' => '{{nomor_surat}}', 'x' => 72, 'y' => 740],
        ]);

        $scanNonStrict = FileUpload::scanPdfMarkers($pdf, ['{{ttd_1}}']);
        $this->assertTrue(!empty($scanNonStrict['success']), 'Mode non-ketat tetap harus menerima bila {{ttd_1}} ada.');
        $this->assertSame([], $scanNonStrict['missing'] ?? null, 'missing harus kosong.');
        $this->assertSame([], $scanNonStrict['orphan_markers'] ?? null, 'Mode non-ketat tidak boleh melaporkan orphan_markers.');
        $this->assertTrue(($scanNonStrict['has_nomor_surat'] ?? null) === true, 'has_nomor_surat tetap terdeteksi true.');

        $rawStrict = PdfSigner::scanMarkers($pdf, ['{{ttd_1}}'], ['strict_ttd' => true]);
        $this->assertSame('success', $rawStrict['status'] ?? null, 'PdfSigner::scanMarkers tetap mengembalikan status success.');
        $this->assertSame(['{{ttd_3}}'], $rawStrict['orphan_markers'] ?? null, 'PdfSigner::scanMarkers mode ketat harus mengembalikan orphan_markers.');
        $this->assertTrue(($rawStrict['has_nomor_surat'] ?? null) === true, 'PdfSigner::scanMarkers harus mengembalikan has_nomor_surat.');
    }

    private function tempPdfPath(string $prefix): string {
        $path = sys_get_temp_dir() . '/signet_strict_' . $prefix . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $this->cleanupFiles[] = $path;
        return $path;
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
        $tmpJs = sys_get_temp_dir() . '/signet_pdfgen_' . bin2hex(random_bytes(4)) . '.js';
        $this->cleanupFiles[] = $tmpJs;
        file_put_contents($tmpJs, $js);
        $cmd = 'node ' . escapeshellarg($tmpJs) . ' 2>&1';
        $output = [];
        $code = 0;
        exec($cmd, $output, $code);
        if ($code !== 0 || !is_file($outputPath)) {
            throw new RuntimeException('Gagal membuat PDF uji: ' . implode("\n", $output));
        }
    }

    private function assertTrue(bool $cond, string $message): void {
        if (!$cond) {
            throw new RuntimeException($message);
        }
    }

    private function assertSame(mixed $expected, mixed $actual, string $message): void {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' Expected: ' . json_encode($expected) . ', Actual: ' . json_encode($actual));
        }
    }
}
