<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
use App\Helpers\PdfSigner;
use RuntimeException;

/**
 * Unit Test untuk FileUpload helper (Ticket / Plan Refaktor Code Review)
 * Menguji copyExistingFileToDocumentStorage dan extractMarkers
 */
class FileUploadTest {
    private array $cleanupFiles = [];

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testCopyExistingFileToDocumentStorageSuccess',
            'testCopyExistingFileToDocumentStorageFileNotFound',
            'testExtractMarkers',
            'testExtractDocxMarkersAcrossWordRuns',
            'testExtractDocxMarkersRejectsArchiveWithoutDocument',
            'testScanPdfMarkersUsesConfiguredWorkflowMarkers',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = ['passed' => false, 'error' => $e->getMessage()];
            } finally {
                $this->tearDown();
            }
        }

        return $results;
    }

    private function tearDown(): void {
        foreach ($this->cleanupFiles as $file) {
            if (file_exists($file) && is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];
    }

    public function testCopyExistingFileToDocumentStorageSuccess(): void {
        // Buat mock berkas sumber di public/storage/uploads/mock_source.pdf
        $mockDir = BASE_PATH . '/public/storage/uploads';
        if (!is_dir($mockDir)) {
            @mkdir($mockDir, 0755, true);
        }
        $sourcePhysical = $mockDir . '/test_source_unit.pdf';
        file_put_contents($sourcePhysical, '%PDF-1.4 Mock PDF Content For Test');
        $this->cleanupFiles[] = $sourcePhysical;

        // Jalankan copyExistingFileToDocumentStorage
        $relPath = 'storage/uploads/test_source_unit.pdf';
        $result = FileUpload::copyExistingFileToDocumentStorage($relPath);

        if (empty($result['success']) || !$result['success']) {
            throw new RuntimeException("copyExistingFileToDocumentStorage gagal: " . ($result['error'] ?? 'unknown error'));
        }

        if (empty($result['path'])) {
            throw new RuntimeException("copyExistingFileToDocumentStorage tidak mengembalikan path tujuan.");
        }
        if (basename(str_replace('\\', '/', $result['path'])) !== 'test_source_unit.pdf') {
            throw new RuntimeException('Nama berkas sumber harus tetap dipertahankan setelah disalin.');
        }

        $destFile = BASE_PATH . '/' . $result['path'];
        $publicDestFile = BASE_PATH . '/public/' . $result['path'];
        $this->cleanupFiles[] = $destFile;
        $this->cleanupFiles[] = $publicDestFile;

        if (!file_exists($destFile)) {
            throw new RuntimeException("Berkas hasil salinan tidak ditemukan di disk: {$destFile}");
        }

        if (!file_exists($publicDestFile)) {
            throw new RuntimeException("Berkas mirror public hasil salinan tidak ditemukan di disk: {$publicDestFile}");
        }

        if ($result['size'] <= 0) {
            throw new RuntimeException("Ukuran berkas hasil salinan tidak valid.");
        }
    }

    public function testCopyExistingFileToDocumentStorageFileNotFound(): void {
        $result = FileUpload::copyExistingFileToDocumentStorage('non_existent_folder/missing_file.pdf');

        if ($result['success'] !== false) {
            throw new RuntimeException("Harusnya gagal untuk berkas yang tidak ditemukan.");
        }

        if (empty($result['error'])) {
            throw new RuntimeException("Pesan error harus diisi ketika berkas sumber tidak ditemukan.");
        }
    }

    public function testExtractMarkers(): void {
        // 1. Konten dengan beberapa penanda unik dan duplikat
        $content = "Dokumen No: {{nomor_surat}} disahkan oleh {{ttd_kajur}} dan {{ttd_kaprodi}}. Pengulangan: {{nomor_surat}}.";
        $markers = FileUpload::extractMarkers($content);

        if (!is_array($markers)) {
            throw new RuntimeException("extractMarkers harus mengembalikan array.");
        }

        $expected = ['{{nomor_surat}}', '{{ttd_kajur}}', '{{ttd_kaprodi}}'];
        sort($expected);
        $actual = $markers;
        sort($actual);

        if ($expected !== $actual) {
            throw new RuntimeException("Ekstraksi marker tidak cocok. Diharapkan: " . json_encode($expected) . ", didapat: " . json_encode($actual));
        }

        // 2. Konten kosong atau tanpa marker
        $emptyMarkers = FileUpload::extractMarkers("");
        if (!empty($emptyMarkers)) {
            throw new RuntimeException("extractMarkers untuk string kosong harus mengembalikan array kosong.");
        }

        $noMarkerText = "Teks biasa tanpa kurung kurawal.";
        if (!empty(FileUpload::extractMarkers($noMarkerText))) {
            throw new RuntimeException("extractMarkers untuk teks tanpa marker harus mengembalikan array kosong.");
        }
    }

    public function testExtractDocxMarkersAcrossWordRuns(): void {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet-template-' . bin2hex(random_bytes(6)) . '.docx';
        $this->cleanupFiles[] = $file;
        $archive = new \PharData($file, 0, null, \Phar::ZIP);
        $archive['word/document.xml'] = '<?xml version="1.0"?><w:document xmlns:w="urn:test"><w:body><w:p><w:r><w:t>{{nomor_</w:t></w:r><w:r><w:t>surat}}</w:t></w:r><w:r><w:t>{{qr_verifikasi}}</w:t></w:r></w:p></w:body></w:document>';
        unset($archive);

        $markers = FileUpload::extractDocxMarkers($file);
        sort($markers);
        $expected = ['{{nomor_surat}}', '{{qr_verifikasi}}'];
        sort($expected);
        if ($markers !== $expected) {
            throw new RuntimeException('Marker DOCX yang terpecah ke beberapa Word run harus tetap terdeteksi.');
        }
    }

    public function testExtractDocxMarkersRejectsArchiveWithoutDocument(): void {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet-template-' . bin2hex(random_bytes(6)) . '.docx';
        $this->cleanupFiles[] = $file;
        $archive = new \PharData($file, 0, null, \Phar::ZIP);
        $archive['word/header1.xml'] = '<w:hdr xmlns:w="urn:test"><w:p><w:r><w:t>{{nomor_surat}}</w:t></w:r></w:p></w:hdr>';
        unset($archive);

        try {
            FileUpload::extractDocxMarkers($file);
        } catch (\InvalidArgumentException $e) {
            return;
        }

        throw new RuntimeException('Arsip tanpa word/document.xml harus ditolak sebagai DOCX tidak valid.');
    }

    public function testScanPdfMarkersUsesConfiguredWorkflowMarkers(): void {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet-markers-' . bin2hex(random_bytes(6)) . '.pdf';
        $this->cleanupFiles[] = $file;
        $outputPath = json_encode($file, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $script = 'const fs=require("fs");const {PDFDocument,StandardFonts}=require("pdf-lib");'
            . '(async()=>{const doc=await PDFDocument.create();const page=doc.addPage();'
            . 'const font=await doc.embedFont(StandardFonts.Helvetica);'
            . 'page.drawText("{{nomor_surat}} {{ttd_kajur}} {{qr_verifikasi}}",{x:40,y:700,font,size:12});'
            . 'fs.writeFileSync(' . $outputPath . ',await doc.save());})().catch(err=>{console.error(err);process.exit(1);});';
        $process = proc_open(
            ['node', '-e', $script],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            BASE_PATH
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Proses Node.js untuk membuat PDF uji tidak dapat dimulai.');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !is_file($file)) {
            throw new RuntimeException('PDF uji dengan penanda workflow tidak dapat dibuat: ' . trim((string) $errors . ' ' . (string) $output));
        }

        $required = ['{{nomor_surat}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'];
        $scan = FileUpload::scanPdfMarkers($file, $required);
        if (!$scan['success'] || $scan['markers'] !== $required) {
            throw new RuntimeException('Scanner harus menemukan seluruh penanda workflow yang dikonfigurasi.');
        }

        $completeRequired = $required;
        $required[] = '{{ttd_kaprodi}}';
        $incomplete = FileUpload::scanPdfMarkers($file, $required);
        if ($incomplete['success'] || $incomplete['missing'] !== ['{{ttd_kaprodi}}']) {
            throw new RuntimeException('Scanner harus melaporkan penanda TTD wajib yang tidak ada pada PDF.');
        }

        $visibleScan = PdfSigner::scanMarkers($file, $completeRequired);
        if (($visibleScan['status'] ?? '') !== 'success') {
            throw new RuntimeException('Scanner tidak mengembalikan posisi penanda untuk menguji penanda tertutup.');
        }

        $coveredFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'signet-markers-covered-' . bin2hex(random_bytes(6)) . '.pdf';
        $this->cleanupFiles[] = $coveredFile;
        $boxes = [];
        foreach ($completeRequired as $marker) {
            $key = substr($marker, 2, -2);
            $record = $visibleScan['markers'][$key] ?? null;
            if (!is_array($record)) {
                throw new RuntimeException("Posisi penanda {$marker} tidak tersedia.");
            }
            $boxes[] = [
                'pageIndex' => $record['pageIndex'],
                'x' => $record['cover_x'],
                'y' => $record['cover_y'],
                'w' => $record['cover_w'],
                'h' => $record['cover_h'],
            ];
        }

        $inputJson = json_encode($file, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $outputJson = json_encode($coveredFile, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $boxesJson = json_encode($boxes, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $coverScript = 'const fs=require("fs");const {PDFDocument,rgb}=require("pdf-lib");'
            . '(async()=>{const doc=await PDFDocument.load(fs.readFileSync(' . $inputJson . '));'
            . 'const pages=doc.getPages();for(const box of ' . $boxesJson . '){'
            . 'pages[box.pageIndex].drawRectangle({x:box.x,y:box.y,width:box.w,height:box.h,color:rgb(1,1,1)});}'
            . 'fs.writeFileSync(' . $outputJson . ',await doc.save());})()'
            . '.catch(err=>{console.error(err);process.exit(1);});';
        $process = proc_open(
            ['node', '-e', $coverScript],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            BASE_PATH
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Proses Node.js untuk menutup penanda uji tidak dapat dimulai.');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        if ($exitCode !== 0 || !is_file($coveredFile)) {
            throw new RuntimeException('PDF uji dengan penanda tertutup tidak dapat dibuat: ' . trim((string) $errors . ' ' . (string) $output));
        }

        $coveredScan = FileUpload::scanPdfMarkers($coveredFile, $completeRequired);
        if (
            $coveredScan['success']
            || $coveredScan['missing'] !== $completeRequired
            || $coveredScan['hidden'] !== $completeRequired
        ) {
            throw new RuntimeException('Scanner harus menolak penanda yang masih ada sebagai teks tetapi tertutup oleh stempel putih.');
        }
    }
}
