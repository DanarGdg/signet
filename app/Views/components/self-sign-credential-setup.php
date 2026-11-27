<?php
/**
 * Shared credential state setup for Tanda Tangan Mandiri (Mahasiswa & Dosen).
 *
 * Expected variables:
 * - array $user
 * - string $signatureSettingsUrl
 * - string $pinSettingsUrl
 *
 * Produces:
 * - string $sigImgSrc
 * - bool $hasPinConfigured
 * - bool $hasSignatureSpecimen
 * - bool $isMissingPinOnly
 * - string $contextualSettingsUrl
 */

$sigImgSrc = '';
if (!empty($user['signature_image'])) {
    $sigVal = trim((string) $user['signature_image']);
    if (str_starts_with($sigVal, 'http://') || str_starts_with($sigVal, 'https://') || str_starts_with($sigVal, 'data:')) {
        $sigImgSrc = $sigVal;
    } elseif ($sigVal !== '' && $sigVal !== 'storage/uploads/signatures/sample-preview.png') {
        $sigImgSrc = asset($sigVal);
    }
}
$hasPinConfigured = !empty($user['pin_hash']);
$hasSignatureSpecimen = $sigImgSrc !== '';
$isMissingPinOnly = $hasSignatureSpecimen && !$hasPinConfigured;
$contextualSettingsUrl = $isMissingPinOnly ? $pinSettingsUrl : $signatureSettingsUrl;
