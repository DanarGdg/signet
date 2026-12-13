<?php
$user = $user ?? auth_user();
$identityNumber = $user['identity_number'] ?? $user['nim_nip'] ?? $user['identifier'] ?? $user['nip'] ?? '-';
$signatureSubtitle = 'Atur tanda tangan yang dipakai saat Anda menandatangani dokumen resmi maupun dokumen mandiri.';
$saveSignatureUrl = '/dosen/pengaturan/tanda-tangan/save';
$cancelUrl = '/dosen/beranda';
$defaultUploadFilename = 'tanda-tangan.png';
$defaultSignerName = 'Dosen';
$previewCaption = 'Nama dan tanggal dapat ditampilkan di bawah tanda tangan.';

include BASE_PATH . '/app/Views/components/signing-credential-signature.php';
