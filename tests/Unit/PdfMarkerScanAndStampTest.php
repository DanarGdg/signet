<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Helpers\PdfSigner;

class PdfMarkerScanAndStampTest {
    public function runAll(): array {
        $results = [];

        $results['testScanRealPdfWithBothMarkers'] = $this->testScanRealPdfWithBothMarkers();
        $results['testScanAndStampBridge'] = $this->testScanAndStampBridge();
        $results['testNodePreflightErrors'] = $this->testNodePreflightErrors();

        return $results;
    }

    private function testScanRealPdfWithBothMarkers(): array {
        $pdfPath = BASE_PATH . '/public/storage/uploads/documents/20261120_195552_bfae7a6a174c.pdf';
        if (!file_exists($pdfPath)) {
            return [
                'status'  => 'skipped',
                'message' => 'File PDF uji tidak ditemukan di uploads.',
            ];
        }

        $scan = PdfSigner::scanMarkers($pdfPath);

        if (($scan['status'] ?? '') !== 'success') {
            return [
                'status'  => 'failed',
                'message' => 'Scan gagal: ' . ($scan['message'] ?? 'Unknown error'),
            ];
        }

        if (empty($scan['has_markers']) || empty($scan['has_ttd']) || empty($scan['has_qr'])) {
            return [
                'status'  => 'failed',
                'message' => 'Kedua penanda harus terdeteksi dengan sukses.',
            ];
        }

        $ttd = $scan['markers']['ttd_saya'] ?? [];
        $qr = $scan['markers']['qr_verifikasi'] ?? [];

        if (!isset($ttd['x'], $ttd['y'], $ttd['cover_x'], $ttd['cover_w']) || !isset($qr['x'], $qr['y'])) {
            return [
                'status'  => 'failed',
                'message' => 'Struktur koordinat marker tidak lengkap.',
            ];
        }

        return [
            'status'  => 'passed',
            'message' => sprintf(
                'Berhasil mendeteksi ttd_saya di (%.2f, %.2f) dan qr_verifikasi di (%.2f, %.2f) [coord_version: %d]',
                $ttd['x'],
                $ttd['y'],
                $qr['x'],
                $qr['y'],
                $scan['coord_version'] ?? 0
            ),
        ];
    }

    private function testScanAndStampBridge(): array {
        $pdfPath = BASE_PATH . '/public/storage/uploads/documents/20261120_195552_bfae7a6a174c.pdf';
        if (!file_exists($pdfPath)) {
            return [
                'status'  => 'skipped',
                'message' => 'File PDF uji tidak ditemukan.',
            ];
        }

        $scan = PdfSigner::scanMarkers($pdfPath);
        if (empty($scan['has_markers'])) {
            return [
                'status'  => 'skipped',
                'message' => 'Scan tidak menemukan penanda, test stempel dilewati.',
            ];
        }

        $outPath = BASE_PATH . '/storage/documents/test_stamped_workflow_' . time() . '.pdf';
        $sigPath = BASE_PATH . '/public/assets/images/contoh-tanda-tangan-resmi.png';

        $error = null;
        $stamped = PdfSigner::stamp(
            $pdfPath,
            $outPath,
            file_exists($sigPath) ? $sigPath : 'none',
            'Unit Test User',
            '12345678',
            'TS/TEST/2026/0001',
            'bottom_left',
            1,
            $scan['markers'],
            $error
        );

        if (!$stamped || !file_exists($outPath)) {
            return [
                'status'  => 'failed',
                'message' => 'PdfSigner::stamp gagal: ' . ($error ?? 'unknown'),
            ];
        }

        $size = filesize($outPath);
        @unlink($outPath);

        if ($size <= 0) {
            return [
                'status'  => 'failed',
                'message' => 'File hasil stempel kosong.',
            ];
        }

        return [
            'status'  => 'passed',
            'message' => 'PdfSigner::stamp berhasil menempelkan tanda tangan dan QR code (' . $size . ' bytes).',
        ];
    }

    private function testNodePreflightErrors(): array {
        $script = BASE_PATH . '/bin/scan_markers.js';
        if (!file_exists($script)) {
            return [
                'status'  => 'failed',
                'message' => 'bin/scan_markers.js tidak ada.',
            ];
        }

        // Uji pemanggilan file tidak ada
        $res = PdfSigner::scanMarkers('/path/to/nonexistent/file.pdf');
        if (($res['status'] ?? '') !== 'error' || ($res['code'] ?? '') !== 'file_not_found') {
            return [
                'status'  => 'failed',
                'message' => 'Harus mengembalikan error file_not_found.',
            ];
        }

        return [
            'status'  => 'passed',
            'message' => 'Pemeriksaan error prarilis / preflight berfungsi dengan benar.',
        ];
    }
}
