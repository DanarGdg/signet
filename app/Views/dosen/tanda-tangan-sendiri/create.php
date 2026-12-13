<?php
$selfSignCreateConfig = [
    'route_prefix'                => '/dosen/tanda-tangan-sendiri',
    'pin_settings_url'            => '/dosen/pengaturan/keamanan-pin',
    'step2_back_label'            => 'Ganti Berkas / Kembali',
    'success_location_prefix'     => 'Dokumen tersimpan di Tanda Tangan Sendiri',
    'success_location_link_url'   => '/dosen/tanda-tangan-sendiri',
    'success_location_link_label' => 'Riwayat Terbaru.',
    'show_signer_status_dot'      => true,
    'default_signer_name'         => 'Dosen',
    'indexed_db_name'             => 'signet_dosen_selfsign_db',
    'session_meta_key'            => 'signet_dosen_pdf_meta',
];
include __DIR__ . '/../../components/self-sign-create-page.php';
