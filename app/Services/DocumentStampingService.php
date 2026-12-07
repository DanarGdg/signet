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
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($doc['submission_code'] ?? ('DOC-' . ($doc['id'] ?? '0'))));
        $signedRelPath = 'storage/uploads/documents/signed_' . $safeCode . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $outputAbsPath = BASE_PATH . '/public/' . $signedRelPath;

        self::stampToOutputPath(
            $db,
            $doc,
            (string) ($step['role_label'] ?? 'Penandatangan'),
            $signerUserId,
            $sourcePdfPath,
            $outputAbsPath,
            $allocatedLetterNumber,
            'final',
            isset($step['signature_marker']) ? (string) $step['signature_marker'] : null
        );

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
     * Menstempel tanda tangan tahap antara (sebelum tahap final) ke berkas PDF kerja
     * tanpa membubuhkan nomor surat maupun QR verifikasi.
     *
     * @return array{file_path: string, file_size: int, sha256: string}
     */
    public static function stampIntermediateDocument(
        PDO $db,
        array $doc,
        array $step,
        int $signerUserId,
        string $sourcePdfPath
    ): array {
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) ($doc['submission_code'] ?? ('DOC-' . ($doc['id'] ?? '0'))));
        $stepOrder = (int) ($step['step_order'] ?? 1);
        $signedRelPath = 'storage/uploads/documents/signed_step_' . $safeCode . '_s' . $stepOrder . '_' . bin2hex(random_bytes(4)) . '.pdf';
        $outputAbsPath = BASE_PATH . '/public/' . $signedRelPath;

        self::stampToOutputPath(
            $db,
            $doc,
            (string) ($step['role_label'] ?? 'Penandatangan'),
            $signerUserId,
            $sourcePdfPath,
            $outputAbsPath,
            '',
            'intermediate',
            isset($step['signature_marker']) ? (string) $step['signature_marker'] : null
        );

        $sha256 = hash_file('sha256', $outputAbsPath);
        if ($sha256 === false || $sha256 === '') {
            throw new \RuntimeException('Gagal menghitung hash SHA-256 berkas PDF tahap antara.');
        }

        return [
            'file_path' => $signedRelPath,
            'file_size' => (int) (filesize($outputAbsPath) ?: 0),
            'sha256'    => $sha256,
        ];
    }

    /**
     * Menstempel PDF pratinjau tanda tangan (hanya penanda TTD penandatangan,
     * tanpa QR verifikasi maupun nomor surat) ke berkas sementara.
     */
    public static function stampPreviewDocument(
        PDO $db,
        array $doc,
        string $roleLabel,
        int $signerUserId,
        string $sourcePdfPath,
        string $outputAbsPath,
        string $previewLetterNumber = '',
        ?string $explicitSignatureMarker = null
    ): void {
        $resolvedExplicit = $explicitSignatureMarker ?? (isset($doc['signature_marker']) ? (string) $doc['signature_marker'] : null);
        self::stampToOutputPath(
            $db,
            $doc,
            $roleLabel,
            $signerUserId,
            $sourcePdfPath,
            $outputAbsPath,
            '',
            'preview',
            $resolvedExplicit
        );
    }

    /**
     * Helper bersama untuk pemindaian marker ({{ttd}}, {{ttd_*}}, {{qr_verifikasi}}, {{nomor_surat}})
     * dan penempelan stempel PDF melalui PdfSigner::stamp().
     *
     * @param 'preview'|'intermediate'|'final' $mode
     */
    private static function stampToOutputPath(
        PDO $db,
        array $doc,
        string $roleLabel,
        int $signerUserId,
        string $sourcePdfPath,
        string $outputAbsPath,
        string $letterNumber,
        string $mode,
        ?string $explicitSignatureMarker = null
    ): void {
        $isPreview = ($mode === 'preview');
        $trimmedExplicit = trim((string) ($explicitSignatureMarker ?? ''));
        $signatureMarker = $trimmedExplicit !== ''
            ? $trimmedExplicit
            : DocumentType::signatureMarkerForRole($roleLabel);
        $expectedMarkers = [$signatureMarker];
        if ($mode === 'final') {
            $expectedMarkers[] = '{{qr_verifikasi}}';
            if ($letterNumber !== '') {
                $expectedMarkers[] = '{{nomor_surat}}';
            }
        }

        $scan = PdfSigner::scanMarkers($sourcePdfPath, $expectedMarkers);
        $markers = is_array($scan['markers'] ?? null) ? $scan['markers'] : [];

        if ($isPreview) {
            $missing = is_array($scan['missing'] ?? null) ? $scan['missing'] : [];
            if (($scan['status'] ?? '') !== 'success' && empty($markers)) {
                throw new \RuntimeException('Penanda PDF untuk pratinjau tidak ditemukan: ' . $signatureMarker . '.');
            }
            if (in_array($signatureMarker, $missing, true)) {
                throw new \RuntimeException('Penanda PDF untuk pratinjau tidak ditemukan: ' . $signatureMarker . '.');
            }
        }

        $credential = self::fetchSignerCredential($db, $signerUserId);
        if ($isPreview && empty($credential['signature_image'])) {
            throw new \RuntimeException('Spesimen tanda tangan belum diatur oleh penandatangan.');
        }

        $signatureImagePath = !empty($credential['signature_image'])
            ? (DocumentWorkflow::resolveStoredFilePath((string) $credential['signature_image']) ?? '')
            : '';
        if ($isPreview && $signatureImagePath === '') {
            throw new \RuntimeException('Berkas spesimen tanda tangan penandatangan tidak ditemukan.');
        }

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
                'letter_number'   => $letterNumber,
            ],
            $stampError
        );

        if (!$stamped || !is_file($outputAbsPath)) {
            $prefix = $isPreview ? 'Gagal membuat pratinjau tanda tangan: ' : 'Gagal menstempel dokumen PDF final: ';
            throw new \RuntimeException($prefix . ($stampError ?: 'kesalahan tidak diketahui.'));
        }
    }

    /**
     * Mengambil kredensial tanda tangan dan identitas penandatangan dari basis data.
     *
     * @return array<string, mixed>
     */
    public static function fetchSignerCredential(PDO $db, int $signerUserId): array {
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
