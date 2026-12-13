<?php
$selfSignIndexConfig = [
    'signature_settings_url'  => '/dosen/pengaturan/tanda-tangan',
    'pin_settings_url'        => '/dosen/pengaturan/keamanan-pin',
    'create_url'              => '/dosen/tanda-tangan-sendiri/create',
    'see_all_url'             => '/dosen/riwayat',
    'pagination_base_url'     => '/dosen/tanda-tangan-sendiri',
    'download_url_template'   => '/documents/download/{id}',
    'download_uses_attribute' => true,
];
include __DIR__ . '/../../components/self-sign-index-page.php';
