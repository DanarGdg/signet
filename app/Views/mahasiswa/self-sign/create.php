<?php
$selfSignCreateConfig = [
    'route_prefix'                => '/self-sign',
    'pin_settings_url'            => '/settings/pin',
    'step2_back_label'            => 'Ganti Berkas',
    'success_location_prefix'     => 'Dokumen tersimpan di Dokumen Saya',
    'success_location_link_url'   => '/my-documents/self-signed',
    'success_location_link_label' => 'Ditandatangani Sendiri.',
    'show_signer_status_dot'      => false,
    'default_signer_name'         => 'Mahasiswa',
    'indexed_db_name'             => 'signet_selfsign_db',
    'session_meta_key'            => 'signet_pdf_meta',
];
include __DIR__ . '/../../components/self-sign-create-page.php';
