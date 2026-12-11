<?php
$steps = [
    [
        'title' => 'Masuk ke SIGNET',
        'desc'  => 'Gunakan NIM atau NIP dan kata sandi pada halaman Masuk.',
    ],
    [
        'title' => 'Ajukan dokumen',
        'desc'  => 'Buka Ajukan Dokumen, pilih jenis dokumen, lalu lengkapi informasi yang diminta.',
    ],
    [
        'title' => 'Pantau status pengajuan',
        'desc'  => 'Buka Pengajuan Saya untuk melihat status dan menindaklanjuti permintaan revisi.',
    ],
    [
        'title' => 'Periksa dokumen akhir',
        'desc'  => 'Buka Verifikasi Dokumen dan cocokkan nomor dokumen melalui halaman publik SIGNET.',
    ],
];
?>

<section class="landing-page-header">
    <div class="public-container landing-page-header-inner">
        <div class="landing-breadcrumb">
            <a href="<?= base_url('/') ?>">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Panduan</span>
        </div>
        <h1 class="landing-page-title">Panduan penggunaan SIGNET</h1>
        <p class="landing-page-subtitle">Ikuti langkah pengajuan, penandatanganan, dan verifikasi dokumen akademik.</p>
    </div>
</section>

<section class="landing-section">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">PANDUAN PENGGUNA</div>
            <h2 class="landing-section-title">Mulai dari akun SIGNET</h2>
        </div>

        <?php include __DIR__ . '/partials/_steps-list.php'; ?>

        <a href="<?= base_url('/login') ?>" class="btn-signet btn-signet-navy">Masuk ke SIGNET</a>
    </div>
</section>

<?php include __DIR__ . '/partials/_verification-tips.php'; ?>
<?php include __DIR__ . '/partials/_help-banner.php'; ?>
