<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\FileUpload;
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
}
