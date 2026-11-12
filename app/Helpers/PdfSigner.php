<?php
declare(strict_types=1);

namespace App\Helpers;

class PdfSigner {
    /**
     * Pindai file PDF untuk mencari penanda variabel {{ttd_saya}} dan {{qr_verifikasi}}.
     * Mengembalikan struktur array informasi penanda, koordinat, dan status kelengkapan.
     */
    public static function scanMarkers(string $pdfPath): array {
        if (!file_exists($pdfPath)) {
            return [
                'status'      => 'error',
                'has_markers' => false,
                'has_ttd'     => false,
                'has_qr'      => false,
                'markers'     => [],
                'missing'     => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                'message'     => 'File dokumen PDF tidak ditemukan.',
            ];
        }

        $scriptPath = BASE_PATH . '/bin/scan_markers.js';
        if (!file_exists($scriptPath)) {
            return [
                'status'      => 'error',
                'has_markers' => false,
                'has_ttd'     => false,
                'has_qr'      => false,
                'markers'     => [],
                'missing'     => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                'message'     => 'Script scanner tidak ditemukan.',
            ];
        }

        $cmd = sprintf('node %s %s', escapeshellarg($scriptPath), escapeshellarg($pdfPath));
        @exec($cmd, $output, $returnCode);

        $rawOutput = implode("\n", $output);
        // Find JSON block in output
        if (preg_match('/\{[\s\S]*\}/', $rawOutput, $matches)) {
            $data = json_decode($matches[0], true);
            if (is_array($data) && isset($data['has_markers'])) {
                return $data;
            }
        }

        return [
            'status'      => 'warning',
            'has_markers' => false,
            'has_ttd'     => false,
            'has_qr'      => false,
            'markers'     => [],
            'missing'     => ['{{ttd_saya}}', '{{qr_verifikasi}}'],
            'message'     => 'Tidak dapat mengekstrak teks penanda dari file PDF.',
        ];
    }

    /**
     * Stempel tanda tangan dan QR code langsung ke file PDF.
     * Mendukung penempatan pada koordinat penanda variabel jika tersedia.
     */
    public static function stamp(
        string $sourcePdfPath,
        string $outputPdfPath,
        string $signatureImagePath,
        string $signerName,
        string $signerNim,
        string $trackingCode,
        string $position = 'bottom_left',
        string|int $targetPage = 'last',
        ?array $markers = null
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
        $markerArg = (!empty($markers)) ? 'base64:' . base64_encode(json_encode($markers)) : '';

        $cmd = sprintf(
            'node %s %s %s %s %s %s %s %s %s %s',
            escapeshellarg($scriptPath),
            escapeshellarg($sourcePdfPath),
            escapeshellarg($outputPdfPath),
            escapeshellarg($sigArg),
            escapeshellarg($signerName),
            escapeshellarg($signerNim),
            escapeshellarg($trackingCode),
            escapeshellarg($position),
            escapeshellarg((string)$targetPage),
            escapeshellarg($markerArg)
        );

        @exec($cmd, $output, $returnCode);

        return ($returnCode === 0 && file_exists($outputPdfPath) && filesize($outputPdfPath) > 0);
    }
}
