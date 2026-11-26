<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\PdfSigner;
use App\Models\DocumentType;
use PDO;

/**
 * Layanan terdedikasi untuk pemindaian penanda dan stamping PDF final maupun pratinjau.
 */
class DocumentStampingService {
    /**
     * Memindai penanda pada berkas PDF sumber lalu menstempel tanda tangan visual,
     * nomor surat resmi, dan QR verifikasi ke berkas PDF final.
     *
     * @return array{file_path: string, file_size: int, sha256: string}
     */
    public static function stampFinalDocument(
        PDO $db,
        array $doc,
        array $step,
        int $signerUserId,
        string $sourcePdfPath,
        string $allocatedLetterNumber = ''
    ): array {
        $signatureMarker = DocumentType::signatureMarkerForRole((string) ($step['role_label'] ?? 'Penandatangan'));
        $expectedMarkers = [$signatureMarker, '{{qr_verifikasi}}'];
        if ($allocatedLetterNumber !== '') {
            $expectedMarkers[] = '{{nomor_surat}}';
        }

        $scan = PdfSigner::scanMarkers($sourcePdfPath, $expectedMarkers);
        $markers = is_array($scan['markers'] ?? null) ? $scan['markers'] : [];

        $credential = self::fetchSignerCredential($db, $signerUserId);
        $signatureImagePath = !empty($credential['signature_image'])
            ? (DocumentWorkflow::resolveStoredFilePath((string) $credential['signature_image']) ?? '')
            : '';

        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($doc['submission_code'] ?? ('DOC-' . ($doc['id'] ?? '0'))));
        $signedRelPath = 'storage/uploads/documents/signed_' . $safeCode . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $outputAbsPath = BASE_PATH . '/public/' . $signedRelPath;

        $stampError = null;
        $stamped = PdfSigner::stamp(
            $sourcePdfPath,
            $outputAbsPath,
            [
                'signature_image' => $signatureImagePath,
                'signer_name'     => (string) ($credential['signer_name'] ?? 'Penandatangan'),
                'signer_nim'      => (string) ($credential['signer_nip'] ?? ''),
                'tracking_code'   => (string) ($doc['submission_code'] ?? ''),
                'position'        => 'bottom_left',
                'target_page'     => 'last',
                'markers'         => $markers,
                'letter_number'   => $allocatedLetterNumber,
            ],
            $stampError
        );

        if (!$stamped || !is_file($outputAbsPath)) {
            throw new \RuntimeException('Gagal menstempel dokumen PDF final: ' . ($stampError ?: 'kesalahan tidak diketahui.'));
        }

        $finalSha256 = hash_file('sha256', $outputAbsPath);
        if ($finalSha256 === false || $finalSha256 === '') {
            throw new \RuntimeException('Gagal menghitung hash SHA-256 berkas PDF final.');
        }

        return [
            'file_path' => $signedRelPath,
            'file_size' => (int) (filesize($outputAbsPath) ?: 0),
            'sha256'    => $finalSha256,
        ];
    }

    /**
     * Mengambil kredensial tanda tangan dan identitas penandatangan dari basis data.
     *
     * @return array<string, mixed>
     */
    private static function fetchSignerCredential(PDO $db, int $signerUserId): array {
        $stmt = $db->prepare("
            SELECT usc.signature_image,
                   COALESCE(l.name, st.name, u.email, 'Penandatangan') AS signer_name,
                   COALESCE(l.nip, st.nip, '') AS signer_nip
            FROM users u
            LEFT JOIN user_signature_credentials usc ON usc.user_id = u.id
            LEFT JOIN lecturers l ON l.user_id = u.id
            LEFT JOIN staff st ON st.user_id = u.id
            WHERE u.id = :user_id
            LIMIT 1
        ");
        $stmt->execute(['user_id' => $signerUserId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
}
