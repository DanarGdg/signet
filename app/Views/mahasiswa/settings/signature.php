<?php
$user = $user ?? auth_user();
$identityNumber = $user['identity_number'] ?? $user['nim_nip'] ?? $user['identifier'] ?? '-';
$signatureSubtitle = 'Atur tanda tangan yang dipakai saat Anda menandatangani dokumen sendiri.';
$saveSignatureUrl = '/settings/signature/save';
$cancelUrl = '/dashboard';
$defaultUploadFilename = 'tanda-tangan-aulia.png';
$defaultSignerName = 'Mahasiswa';
$previewCaption = null;

include BASE_PATH . '/app/Views/components/signing-credential-signature.php';
