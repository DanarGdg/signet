<?php
$selfSignIndexConfig = [
    'signature_settings_url'  => '/settings/signature',
    'pin_settings_url'        => '/settings/pin',
    'create_url'              => '/self-sign/create',
    'see_all_url'             => '/my-documents/self-signed',
    'pagination_base_url'     => '/self-sign',
    'download_url_template'   => '/my-documents/{id}/download',
    'download_uses_attribute' => false,
];
include __DIR__ . '/../../components/self-sign-index-page.php';
