<?php
declare(strict_types=1);

namespace App\Helpers;

class PdfSigner {
    /**
     * Stempel tanda tangan dan QR code langsung ke file PDF.
     * Mengembalikan true jika file fisik berhasil dibuat dan memiliki ukuran valid.
     */
    public static function stamp(
        string $sourcePdfPath,
        string $outputPdfPath,
        string $signatureImagePath,
        string $signerName,
        string $signerNim,
        string $trackingCode,
        string $position = 'bottom_left',
        string|int $targetPage = 'last'
    ): bool {
        if (!file_exists($sourcePdfPath)) {
            return false;
        }

        $outputDir = dirname($outputPdfPath);
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0777, true);
        }

        $scriptPath = BASE_PATH . '/bin/stamp_pdf.js';
        if (!file_exists($scriptPath)) {
            return false;
        }

        $sigArg = (!empty($signatureImagePath) && file_exists($signatureImagePath)) ? $signatureImagePath : 'none';
        $cmd = sprintf(
            'node %s %s %s %s %s %s %s %s %s',
            escapeshellarg($scriptPath),
            escapeshellarg($sourcePdfPath),
            escapeshellarg($outputPdfPath),
            escapeshellarg($sigArg),
            escapeshellarg($signerName),
            escapeshellarg($signerNim),
            escapeshellarg($trackingCode),
            escapeshellarg($position),
            escapeshellarg((string)$targetPage)
        );

        @exec($cmd, $output, $returnCode);

        return ($returnCode === 0 && file_exists($outputPdfPath) && filesize($outputPdfPath) > 0);
    }
}
