<?php
declare(strict_types=1);

namespace Tests\Unit;

use RuntimeException;

class SignatureSeedsIntegrityTest {
    private string $baseDir;

    public function __construct() {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', dirname(__DIR__, 2));
        }
        $this->baseDir = BASE_PATH;
    }

    public function runAll(): array {
        $results = [];
        $methods = [
            'testAllMasterSignatureFilesExistOnDisk',
            'testSignatureImagesAreValidTransparentPng',
            'testSeedsSqlReferencesOnlyExistingSignatureAssets',
        ];

        foreach ($methods as $method) {
            try {
                $this->$method();
                $results[$method] = ['passed' => true, 'error' => null];
            } catch (\Throwable $e) {
                $results[$method] = [
                    'passed' => false,
                    'error'  => $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine(),
                ];
            }
        }

        return $results;
    }

    /**
     * 1. Memastikan seluruh 6 berkas master tanda tangan ada secara fisik di public/assets/signatures/.
     */
    public function testAllMasterSignatureFilesExistOnDisk(): void {
        $expectedFiles = [
            'sample_student_sig.png',
            'sample_kajur_sig.png',
            'sample_kaprodi_sig.png',
            'sample_budi_sig.png',
            'sample_hendra_sig.png',
            'sample_rina_sig.png',
        ];

        $sigDir = $this->baseDir . '/public/assets/signatures';
        if (!is_dir($sigDir)) {
            throw new RuntimeException("Direktori public/assets/signatures/ tidak ditemukan.");
        }

        foreach ($expectedFiles as $file) {
            $path = $sigDir . '/' . $file;
            if (!file_exists($path)) {
                throw new RuntimeException("Berkas spesimen tanda tangan master tidak ditemukan: {$file}");
            }
            if (filesize($path) < 500) {
                throw new RuntimeException("Berkas {$file} terlalu kecil atau kosong (" . filesize($path) . " bytes)");
            }
        }
    }

    /**
     * 2. Memastikan seluruh berkas adalah PNG valid dengan saluran transparansi (alpha channel) dan coretan tinta hitam.
     */
    public function testSignatureImagesAreValidTransparentPng(): void {
        $expectedFiles = [
            'sample_student_sig.png',
            'sample_kajur_sig.png',
            'sample_kaprodi_sig.png',
            'sample_budi_sig.png',
            'sample_hendra_sig.png',
            'sample_rina_sig.png',
        ];

        $sigDir = $this->baseDir . '/public/assets/signatures';

        foreach ($expectedFiles as $file) {
            $path = $sigDir . '/' . $file;
            $info = getimagesize($path);
            if ($info === false || $info['mime'] !== 'image/png') {
                throw new RuntimeException("Berkas {$file} bukan gambar PNG yang valid.");
            }

            if ($info[0] !== 500 || $info[1] !== 250) {
                throw new RuntimeException("Dimensi berkas {$file} harus 500x250, didapat: {$info[0]}x{$info[1]}");
            }

            $im = imagecreatefrompng($path);
            if (!$im) {
                throw new RuntimeException("Gagal me-load gambar PNG {$file} via GD.");
            }

            // Cek ada pixel transparan
            $hasTransparent = false;
            $hasDarkStroke = false;

            for ($y = 0; $y < $info[1]; $y += 5) {
                for ($x = 0; $x < $info[0]; $x += 5) {
                    $rgba = imagecolorat($im, $x, $y);
                    $a = ($rgba >> 24) & 0x7F;
                    $r = ($rgba >> 16) & 0xFF;
                    $g = ($rgba >> 8) & 0xFF;
                    $b = $rgba & 0xFF;

                    if ($a >= 100) {
                        $hasTransparent = true;
                    }
                    if ($a <= 40 && $r < 100 && $g < 100 && $b < 100) {
                        $hasDarkStroke = true;
                    }
                }
            }

            imagedestroy($im);

            if (!$hasTransparent) {
                throw new RuntimeException("Berkas {$file} tidak memiliki transparansi latar belakang.");
            }
            if (!$hasDarkStroke) {
                throw new RuntimeException("Berkas {$file} tidak memiliki coretan tinta hitam yang terdeteksi.");
            }
        }
    }

    /**
     * 3. Memastikan semua path tanda tangan di database/seeds.sql merujuk ke berkas yang benar-benar ada di public/.
     */
    public function testSeedsSqlReferencesOnlyExistingSignatureAssets(): void {
        $seedsPath = $this->baseDir . '/database/seeds.sql';
        $content = file_get_contents($seedsPath);
        if ($content === false) {
            throw new RuntimeException("Gagal membaca database/seeds.sql.");
        }

        // Cari seluruh pola 'assets/signatures/....png'
        preg_match_all("/'assets\/signatures\/([a-zA-Z0-9_\-\.]+)'/", $content, $matches);
        $referencedFiles = array_unique($matches[1] ?? []);

        if (empty($referencedFiles)) {
            throw new RuntimeException("Tidak ditemukan referensi assets/signatures/ pada seeds.sql");
        }

        foreach ($referencedFiles as $refFile) {
            $diskPath = $this->baseDir . '/public/assets/signatures/' . $refFile;
            if (!file_exists($diskPath)) {
                throw new RuntimeException("seeds.sql mereferensikan {$refFile}, tetapi berkas fisik tidak ada di public/assets/signatures/");
            }
        }
    }
}
