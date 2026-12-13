<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Archive;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\UserSignatureCredential;
use App\Services\SelfSignService;
use Core\Database;
use PDO;
use RuntimeException;
use Tests\Support\TestDbCleanup;

/**
 * Pengujian Ticket 02:
 * Cutover Penanda {{ttd}} pada Jalur Tanda Tangan Mandiri (Mahasiswa & Dosen).
 */
class TandaTanganMandiriTtdCutoverTest {
    private PDO $db;
    private Document $documentModel;
    private DocumentType $documentTypeModel;
    private Archive $archiveModel;
    /** @var string[] */
    private array $tempFiles = [];
    /** @var int[] */
    private array $createdDocIds = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $db = Database::getInstance()->getConnection();
        if ($db === null) {
            throw new RuntimeException('Koneksi database tidak tersedia.');
        }
        $this->db = $db;
        $this->documentModel = new Document();
        $this->documentTypeModel = new DocumentType();
        $this->archiveModel = new Archive();
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testUploadScanRejectsLegacyTtdSayaAndMissingMarkerWith422',
            'testUploadScanAndStampSucceedsWithTtdOnlyAndWithTtdPlusQrForMahasiswaAndDosen',
            'testDocumentTypeResolveRequiredMarkersAndUiContractsUseTtdNotTtdSaya',
            'testPrivacyIsolationExcludedFromArchiveAndNonOwnerAccess',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine()];
            } finally {
                $this->cleanup();
            }
        }

        return $results;
    }

    public function testUploadScanRejectsLegacyTtdSayaAndMissingMarkerWith422(): void {
        $service = new SelfSignService();
        $user = $this->findActiveUserWithCredentials('mahasiswa');

        $legacyPdf = $this->createPdfWithMarkers([
            ['text' => 'Dokumen Mandiri Lama', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd_saya}}', 'x' => 80, 'y' => 480],
            ['text' => '{{qr_verifikasi}}', 'x' => 360, 'y' => 480],
        ]);
        $emptyPdf = $this->createPdfWithMarkers([
            ['text' => 'Dokumen Tanpa Penanda TTD', 'x' => 72, 'y' => 700],
            ['text' => '{{qr_verifikasi}}', 'x' => 360, 'y' => 480],
        ]);

        foreach (['legacy_ttd_saya' => $legacyPdf, 'missing_ttd' => $emptyPdf] as $label => $pdfPath) {
            $res = $service->scanAndPreparePreview(
                $user,
                $pdfPath,
                $label . '.pdf',
                '/storage/uploads/documents/' . basename($pdfPath),
                'signed_',
                'Mahasiswa'
            );

            $this->assertFalse($res['ok'] ?? true, "Unggahan {$label} wajib ditolak.");
            $this->assertEquals(422, (int) ($res['http_status'] ?? 0), "Status HTTP {$label} wajib 422.");
            $this->assertEquals('invalid_markers', $res['error_code'] ?? '', "Error code {$label} wajib invalid_markers.");
            $this->assertEquals(['{{ttd}}'], $res['missing'] ?? [], "Daftar missing {$label} wajib ['{{ttd}}'].");

            $msg = (string) ($res['message'] ?? '');
            $this->assertTrue(str_contains($msg, '{{ttd}}'), "Pesan penolakan {$label} harus menyebut {{ttd}}. Dapat: {$msg}");
            $this->assertFalse(str_contains($msg, '{{ttd_saya}}'), "Pesan penolakan {$label} tidak boleh menyebut {{ttd_saya}}. Dapat: {$msg}");
            $this->assertFalse((bool) ($res['draft']['has_ttd'] ?? true), "has_ttd {$label} wajib false.");
            $this->assertFalse((bool) ($res['draft']['uploaded'] ?? true), "uploaded {$label} wajib false.");
        }
    }

    public function testUploadScanAndStampSucceedsWithTtdOnlyAndWithTtdPlusQrForMahasiswaAndDosen(): void {
        $service = new SelfSignService();
        $credModel = new UserSignatureCredential();

        $sigPng = sys_get_temp_dir() . '/signet_ttd_cutover_sig_' . uniqid() . '.png';
        $this->tempFiles[] = $sigPng;
        $this->createTestSignaturePng($sigPng);
        $sigRel = 'storage/uploads/signatures/test_cutover_' . uniqid() . '.png';
        $sigPublicDir = BASE_PATH . '/public/storage/uploads/signatures';
        if (!is_dir($sigPublicDir)) {
            mkdir($sigPublicDir, 0777, true);
        }
        $sigPublicAbs = BASE_PATH . '/public/' . $sigRel;
        copy($sigPng, $sigPublicAbs);
        $this->tempFiles[] = $sigPublicAbs;

        $actors = [
            ['role' => 'mahasiswa', 'prefix' => 'signed_', 'label' => 'Mahasiswa'],
            ['role' => 'dosen', 'prefix' => 'signed_dosen_', 'label' => 'Dosen'],
        ];

        foreach ($actors as $actor) {
            $user = $this->findActiveUserWithCredentials($actor['role']);
            $user['signature_image'] = $sigRel;
            $uid = (int) $user['id'];
            $pinToPass = $credModel->resolvePinForWorkflow($uid, '123456');

            // Kasus A: Hanya {{ttd}} tanpa {{qr_verifikasi}}
            $pdfTtdOnly = $this->createPdfWithMarkers([
                ['text' => 'Dokumen Mandiri Hanya TTD', 'x' => 72, 'y' => 700],
                ['text' => '{{ttd}}', 'x' => 80, 'y' => 480],
            ]);
            $previewOnly = $service->scanAndPreparePreview(
                $user,
                $pdfTtdOnly,
                'mandiri_ttd_only.pdf',
                '/storage/uploads/documents/' . basename($pdfTtdOnly),
                $actor['prefix'],
                $actor['label']
            );
            $this->registerGeneratedUploadFiles($previewOnly);

            $this->assertTrue($previewOnly['ok'] ?? false, "{$actor['role']} ttd-only harus lolos scan & preview: " . ($previewOnly['message'] ?? ''));
            $this->assertTrue((bool) ($previewOnly['draft']['has_ttd'] ?? false), 'has_ttd harus true.');
            $this->assertFalse((bool) ($previewOnly['draft']['has_qr'] ?? true), 'has_qr harus false saat tanpa {{qr_verifikasi}}.');
            $this->assertEquals([], $previewOnly['draft']['missing_markers'] ?? null, 'missing_markers harus kosong saat {{ttd}} ada.');

            $persistOnly = $service->stampAndPersist([
                'user'             => $user,
                'user_id'          => $uid,
                'applicant_type'   => $actor['role'],
                'pin_for_workflow' => $pinToPass,
                'title'            => 'Mandiri_TTD_Only_' . $actor['role'] . '.pdf',
                'source_file'      => $pdfTtdOnly,
                'page'             => '1',
                'position'         => 'bottom_left',
                'markers'          => $previewOnly['draft']['markers'] ?? null,
                'tracking_code'    => (string) ($previewOnly['tracking_code'] ?? ''),
                'output_prefix'    => $actor['prefix'],
            ]);
            $this->assertTrue($persistOnly['ok'] ?? false, "{$actor['role']} stampAndPersist ttd-only harus berhasil: " . ($persistOnly['message'] ?? ''));
            $docIdOnly = (int) ($persistOnly['document_id'] ?? 0);
            $this->createdDocIds[] = $docIdOnly;
            $savedPathOnly = resolve_stored_file_path((string) ($persistOnly['saved_rel_path'] ?? '')) ?: (BASE_PATH . '/' . ltrim((string) ($persistOnly['saved_rel_path'] ?? ''), '/'));
            $this->tempFiles[] = $savedPathOnly;

            $this->assertTrue(str_starts_with((string) ($persistOnly['tracking_code'] ?? ''), 'MND-'), 'Kode pengajuan harus diawali MND-.');
            $inspectOnly = $this->inspectStampedPdf($savedPathOnly, 480.0);
            $this->assertEquals(1, (int) ($inspectOnly['imageCount'] ?? 0), "{$actor['role']} ttd-only hanya boleh menempel 1 gambar (spesimen TTD, tanpa QR sudut).");
            $this->assertTrue((bool) ($inspectOnly['hasWhiteCoverNearY'] ?? false), 'Kotak putih penutup harus tepat di posisi {{ttd}} (y=480).');
            $this->assertFalse((bool) ($inspectOnly['hasCornerBadge'] ?? true), 'Tidak boleh ada fallback sudut halaman.');
            $this->assertTrue(
                str_contains((string) ($inspectOnly['keywords'] ?? ''), (string) $persistOnly['tracking_code']),
                'Metadata Keywords PDF harus memuat kode MND-... untuk verifikasi publik.'
            );

            // Kasus B: {{ttd}} + {{qr_verifikasi}}
            $pdfTtdQr = $this->createPdfWithMarkers([
                ['text' => 'Dokumen Mandiri TTD dan QR', 'x' => 72, 'y' => 700],
                ['text' => '{{ttd}}', 'x' => 80, 'y' => 480],
                ['text' => '{{qr_verifikasi}}', 'x' => 360, 'y' => 480],
            ]);
            $previewBoth = $service->scanAndPreparePreview(
                $user,
                $pdfTtdQr,
                'mandiri_ttd_qr.pdf',
                '/storage/uploads/documents/' . basename($pdfTtdQr),
                $actor['prefix'],
                $actor['label']
            );
            $this->registerGeneratedUploadFiles($previewBoth);

            $this->assertTrue($previewBoth['ok'] ?? false, "{$actor['role']} ttd+qr harus lolos scan & preview.");
            $this->assertTrue((bool) ($previewBoth['draft']['has_ttd'] ?? false), 'has_ttd harus true.');
            $this->assertTrue((bool) ($previewBoth['draft']['has_qr'] ?? false), 'has_qr harus true.');

            $persistBoth = $service->stampAndPersist([
                'user'             => $user,
                'user_id'          => $uid,
                'applicant_type'   => $actor['role'],
                'pin_for_workflow' => $pinToPass,
                'title'            => 'Mandiri_TTD_QR_' . $actor['role'] . '.pdf',
                'source_file'      => $pdfTtdQr,
                'page'             => '1',
                'position'         => 'bottom_left',
                'markers'          => $previewBoth['draft']['markers'] ?? null,
                'tracking_code'    => (string) ($previewBoth['tracking_code'] ?? ''),
                'output_prefix'    => $actor['prefix'],
            ]);
            $this->assertTrue($persistBoth['ok'] ?? false, "{$actor['role']} stampAndPersist ttd+qr harus berhasil.");
            $this->createdDocIds[] = (int) ($persistBoth['document_id'] ?? 0);
            $savedPathBoth = resolve_stored_file_path((string) ($persistBoth['saved_rel_path'] ?? '')) ?: (BASE_PATH . '/' . ltrim((string) ($persistBoth['saved_rel_path'] ?? ''), '/'));
            $this->tempFiles[] = $savedPathBoth;

            $inspectBoth = $this->inspectStampedPdf($savedPathBoth, 480.0);
            $this->assertEquals(2, (int) ($inspectBoth['imageCount'] ?? 0), "{$actor['role']} ttd+qr harus menempel 2 gambar (spesimen TTD + QR).");
            $this->assertTrue((bool) ($inspectBoth['hasWhiteCoverNearY'] ?? false), 'Kotak putih penutup harus tepat di posisi {{ttd}} (y=480).');
            $this->assertFalse((bool) ($inspectBoth['hasCornerBadge'] ?? true), 'Tidak boleh ada fallback sudut halaman.');
        }
    }

    public function testDocumentTypeResolveRequiredMarkersAndUiContractsUseTtdNotTtdSaya(): void {
        $markers = $this->documentTypeModel->resolveRequiredMarkers([
            'id'                    => 0,
            'code'                  => 'TEST-MND-RESOLVE',
            'category'              => 'tanda_tangan_mandiri',
            'review_scope'          => 'none',
            'requires_letter_number'=> 0,
        ]);

        $this->assertEquals(['{{ttd}}'], $markers, 'resolveRequiredMarkers untuk tanda_tangan_mandiri wajib hanya memuat {{ttd}} (qr_verifikasi opsional).');
        $this->assertFalse(in_array('{{ttd_saya}}', $markers, true), 'resolveRequiredMarkers untuk tanda_tangan_mandiri tidak boleh memuat {{ttd_saya}}.');

        $activeSelfSign = $this->documentTypeModel->findActiveSelfSignType();
        if ($activeSelfSign) {
            $activeResolved = $this->documentTypeModel->resolveRequiredMarkers($activeSelfSign);
            $this->assertEquals(['{{ttd}}'], $activeResolved, 'resolveRequiredMarkers untuk tanda_tangan_mandiri aktif di DB tidak boleh terbajak metadata template lama.');
        }

        $viewFiles = [
            BASE_PATH . '/app/Views/components/self-sign-index-page.php',
            BASE_PATH . '/app/Views/components/self-sign-create-page.php',
            BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php',
            BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php',
        ];
        foreach ($viewFiles as $viewFile) {
            $viewContent = (string) file_get_contents($viewFile);
            $relView = str_replace(BASE_PATH . '/', '', $viewFile);
            $this->assertFalse(str_contains(strtolower($viewContent), 'penanda variabel'), "{$relView} harus memakai istilah Glossary 'penanda sistem', bukan 'penanda variabel'.");
            $this->assertFalse(str_contains(strtolower($viewContent), 'variabel {{ttd}}'), "{$relView} harus memakai istilah Glossary 'penanda sistem {{ttd}}', bukan 'variabel {{ttd}}'.");
        }

        $contractFiles = [
            BASE_PATH . '/app/Views/components/self-sign-index-page.php',
            BASE_PATH . '/app/Views/components/self-sign-create-page.php',
            BASE_PATH . '/app/Controllers/BaseSelfSignController.php',
            BASE_PATH . '/app/Services/SelfSignService.php',
        ];

        foreach ($contractFiles as $file) {
            $content = (string) file_get_contents($file);
            $rel = str_replace(BASE_PATH . '/', '', $file);
            $this->assertTrue(str_contains($content, '{{ttd}}'), "{$rel} wajib menyebut penanda {{ttd}}.");
            $this->assertFalse(str_contains($content, '{{ttd_saya}}'), "{$rel} tidak boleh lagi menyebut {{ttd_saya}}.");
        }

        $wrapperFiles = [
            BASE_PATH . '/app/Views/mahasiswa/self-sign/index.php',
            BASE_PATH . '/app/Views/mahasiswa/self-sign/create.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/index.php',
            BASE_PATH . '/app/Views/dosen/tanda-tangan-sendiri/create.php',
            BASE_PATH . '/app/Controllers/Mahasiswa/SelfSignController.php',
            BASE_PATH . '/app/Controllers/Dosen/SelfSignController.php',
        ];
        foreach ($wrapperFiles as $file) {
            $content = (string) file_get_contents($file);
            $rel = str_replace(BASE_PATH . '/', '', $file);
            $this->assertFalse(str_contains($content, '{{ttd_saya}}'), "{$rel} tidak boleh lagi menyebut {{ttd_saya}}.");
        }
    }

    public function testPrivacyIsolationExcludedFromArchiveAndNonOwnerAccess(): void {
        $mhs = $this->findActiveUserWithCredentials('mahasiswa');
        $dosen = $this->findActiveUserWithCredentials('dosen');
        $docType = $this->documentTypeModel->findActiveSelfSignType();
        $this->assertNotEmpty($docType, 'Jenis dokumen tanda_tangan_mandiri aktif diperlukan.');

        $service = new SelfSignService();
        $credModel = new UserSignatureCredential();
        $pinToPass = $credModel->resolvePinForWorkflow((int) $mhs['id'], '123456');

        $pdf = $this->createPdfWithMarkers([
            ['text' => 'Dokumen Rahasia Mandiri', 'x' => 72, 'y' => 700],
            ['text' => '{{ttd}}', 'x' => 80, 'y' => 480],
        ]);
        $persist = $service->stampAndPersist([
            'user'             => $mhs,
            'user_id'          => (int) $mhs['id'],
            'applicant_type'   => 'mahasiswa',
            'pin_for_workflow' => $pinToPass,
            'title'            => 'Privasi_Mandiri_' . uniqid() . '.pdf',
            'source_file'      => $pdf,
            'page'             => '1',
            'position'         => 'bottom_left',
            'tracking_code'    => 'MND-PRIV-' . random_int(1000, 9999),
            'output_prefix'    => 'signed_',
        ]);
        $this->assertTrue($persist['ok'] ?? false, 'Pengesahan dokumen uji privasi harus berhasil.');
        $docId = (int) ($persist['document_id'] ?? 0);
        $this->createdDocIds[] = $docId;
        $this->tempFiles[] = BASE_PATH . '/public' . (string) ($persist['saved_rel_path'] ?? '');

        $trackingCode = (string) ($persist['tracking_code'] ?? '');
        $archiveRows = $this->archiveModel->getArchives('semua', $trackingCode, null);
        $this->assertEquals([], $archiveRows, 'Dokumen tanda_tangan_mandiri tidak boleh muncul di Buku Besar Arsip.');

        $ownerDocs = array_map(static fn ($r) => (int) $r['id'], $this->documentModel->getSelfSigned((int) $mhs['id']));
        $otherDocs = array_map(static fn ($r) => (int) $r['id'], $this->documentModel->getSelfSigned((int) $dosen['id']));
        $this->assertTrue(in_array($docId, $ownerDocs, true), 'Pemilik harus melihat dokumen mandirinya sendiri.');
        $this->assertFalse(in_array($docId, $otherDocs, true), 'Pengguna lain tidak boleh melihat dokumen mandiri milik orang lain.');
    }

    /**
     * @return array<string, mixed>
     */
    private function findActiveUserWithCredentials(string $role): array {
        $stmt = $this->db->prepare("
            SELECT u.id, usc.signature_image
            FROM users u
            JOIN user_signature_credentials usc ON usc.user_id = u.id
            WHERE u.role = :role AND u.is_active = 1
              AND usc.pin_hash IS NOT NULL AND usc.pin_hash != ''
            LIMIT 1
        ");
        $stmt->execute(['role' => $role]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException("Akun {$role} dengan kredensial aktif tidak ditemukan di database.");
        }
        $user = (new \App\Models\User())->find((int) $row['id']) ?: [];
        $user['id'] = (int) $row['id'];
        $user['signature_image'] = $row['signature_image'] ?? '';
        return $user;
    }

    /**
     * @param array<int, array{text: string, x: int|float, y: int|float}> $items
     */
    private function createPdfWithMarkers(array $items): string {
        $pdfPath = sys_get_temp_dir() . '/signet_mnd_cutover_' . uniqid() . '.pdf';
        $this->tempFiles[] = $pdfPath;

        $pdfLibPath = str_replace('\\', '/', BASE_PATH . '/node_modules/pdf-lib');
        $outEsc = str_replace('\\', '/', $pdfPath);
        $itemsJson = json_encode($items, JSON_UNESCAPED_UNICODE);

        $js = <<<JS
const fs = require('fs');
const { PDFDocument, StandardFonts, rgb } = require('{$pdfLibPath}');
(async () => {
    const doc = await PDFDocument.create();
    const page = doc.addPage([595.28, 841.89]);
    const font = await doc.embedFont(StandardFonts.Helvetica);
    const items = {$itemsJson};
    for (const item of items) {
        page.drawText(item.text, { x: item.x, y: item.y, size: 11, font, color: rgb(0, 0, 0) });
    }
    const bytes = await doc.save();
    fs.writeFileSync('{$outEsc}', bytes);
})();
JS;
        $this->runNodeScript($js, 'Gagal membuat PDF uji');
        return $pdfPath;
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

    const rectMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+([\d.-]+)\s+re/g)];
    const cmMatches = [...text.matchAll(/1\s+0\s+0\s+1\s+([\d.-]+)\s+([\d.-]+)\s+cm/g)];
    const moveMatches = [...text.matchAll(/([\d.-]+)\s+([\d.-]+)\s+m\b/g)];
    const nearY = (y) => Math.abs(parseFloat(y) - __EXPECTED_Y__) < 35;
    const hasWhiteCoverNearY =
        rectMatches.some((m) => nearY(m[2])) ||
        cmMatches.some((m) => nearY(m[2])) ||
        moveMatches.some((m) => nearY(m[2]));

    console.log(JSON.stringify({
        imageCount,
        hasWhiteCoverNearY,
        keywords: doc.getKeywords() || '',
    }));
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

        $script = BASE_PATH . '/bin/extract_pdf_text.js';
        $out = [];
        $code = 0;
        exec('node ' . escapeshellarg($script) . ' ' . escapeshellarg($pdfPath), $out, $code);
        $extractedText = ($code === 0) ? implode("\n", $out) : '';
        $decoded['hasCornerBadge'] =
            str_contains($extractedText, 'Yang menyatakan,')
            || str_contains($extractedText, 'NIM. ');

        return $decoded;
    }

    private function registerGeneratedUploadFiles(array $previewResult): void {
        $signedUrl = (string) ($previewResult['draft']['signed_pdf_url'] ?? '');
        if ($signedUrl !== '') {
            $resolved = resolve_stored_file_path($signedUrl);
            $this->tempFiles[] = $resolved ?: (BASE_PATH . '/' . ltrim($signedUrl, '/'));
        }
    }

    private function runNodeScript(string $js, string $errPrefix): string {
        $scriptPath = sys_get_temp_dir() . '/signet_mnd_node_' . uniqid() . '.js';
        file_put_contents($scriptPath, $js);
        $out = [];
        $code = 0;
        try {
            exec('node ' . escapeshellarg($scriptPath) . ' 2>&1', $out, $code);
        } finally {
            @unlink($scriptPath);
        }
        $joined = implode("\n", $out);
        if ($code !== 0) {
            throw new RuntimeException("{$errPrefix}: {$joined}");
        }
        return trim($joined);
    }

    private function cleanup(): void {
        if (!empty($this->createdDocIds)) {
            TestDbCleanup::deleteDocuments($this->db, $this->createdDocIds);
            $this->createdDocIds = [];
        }

        foreach ($this->tempFiles as $file) {
            if ($file !== '' && is_file($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];
    }

    private function assertTrue(bool $cond, string $msg): void {
        if (!$cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertFalse(bool $cond, string $msg): void {
        if ($cond) {
            throw new RuntimeException($msg);
        }
    }

    private function assertEquals(mixed $expected, mixed $actual, string $msg): void {
        if ($expected !== $actual) {
            throw new RuntimeException($msg . ' Expected: ' . json_encode($expected) . ', Actual: ' . json_encode($actual));
        }
    }

    private function assertNotEmpty(mixed $val, string $msg): void {
        if (empty($val)) {
            throw new RuntimeException($msg);
        }
    }
}
