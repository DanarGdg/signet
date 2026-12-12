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
$flushSteps = true;
?>

<section class="landing-page-header">
    <div class="public-container landing-page-header-inner">
        <div class="landing-breadcrumb">
            <a href="<?= base_url('/') ?>">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Layanan</span>
        </div>
        <h1 class="landing-page-title">Layanan SIGNET</h1>
        <p class="landing-page-subtitle">Kelola pengajuan, tanda tangani, dan periksa dokumen akademik PNJ dari satu platform.</p>
    </div>
</section>

<section class="landing-section">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">PILIH LAYANAN</div>
            <h2 class="landing-section-title">Apa yang ingin Anda lakukan?</h2>
        </div>

        <?php include __DIR__ . '/partials/_service-cards.php'; ?>
    </div>
</section>

<section class="landing-section landing-section-muted">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">DARI PENGAJUAN KE VERIFIKASI</div>
            <h2 class="landing-section-title">Alur dokumen akademik</h2>
            <p class="landing-section-desc">Pengajuan dan penandatanganan mengikuti peran akun. Verifikasi tersedia untuk umum.</p>
        </div>

        <?php include __DIR__ . '/partials/_steps-list.php'; ?>
    </div>
</section>

<?php include __DIR__ . '/partials/_help-banner.php'; ?>
