<?php
declare(strict_types=1);

namespace App\Helpers;

/**
 * Helper untuk pembuatan URL verifikasi QR code dan penanganan payload verifikasi publik.
 */
class QrCodeHelper {

    /**
     * Menghasilkan URL verifikasi publik untuk kode pengajuan, nomor surat, atau hash tanda tangan.
     *
     * @param string $identifier Kode pengajuan (submission_code), nomor surat (letter_number), atau hash signature
     * @return string URL absolut ke rute publik /verification
     */
    public static function getVerificationUrl(string $identifier): string {
        $clean = trim($identifier);
        return base_url('/verification?code=' . urlencode($clean));
    }

    /**
     * Memformat teks QR payload standar persuratan institusi pada skema v2.
     *
     * @param string $trackingCode Kode pengajuan unik dokumen
     * @param string|null $letterNumber Nomor surat resmi jika telah terbit
     * @param string|null $signatureHash Hash digital signature jika tersedia
     * @return string URL verifikasi dokumen
     */
    public static function formatQrPayload(string $trackingCode, ?string $letterNumber = null, ?string $signatureHash = null): string {
        // Prioritaskan nomor surat resmi atau kode pengajuan
        $code = !empty($letterNumber) && $letterNumber !== '-' ? $letterNumber : $trackingCode;
        return self::getVerificationUrl($code);
    }
}
