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
];
$heroImageAsset = null;
foreach (['hero-beranda.jpg', 'hero-beranda.png', 'hero-beranda.webp'] as $candidate) {
    if (file_exists(BASE_PATH . '/public/assets/images/' . $candidate)) {
        $heroImageAsset = asset('assets/images/' . $candidate);
        break;
    }
}
?>

<section class="landing-hero <?= $heroImageAsset !== null ? 'has-image' : '' ?>">
    <?php if ($heroImageAsset !== null): ?>
        <img src="<?= e($heroImageAsset) ?>" alt="" class="landing-hero-image" aria-hidden="true">
    <?php endif; ?>
    <div class="landing-hero-bg" aria-hidden="true"></div>
    <div class="public-container">
        <div class="landing-hero-content">
            <span class="landing-hero-kicker">SIGNET / POLITEKNIK NEGERI JAKARTA</span>
            <h1 class="landing-hero-title">Platform Tanda Tangan Digital Resmi Akademik Politeknik Negeri Jakarta</h1>
            <p class="landing-hero-subtitle">Kelola, periksa, dan sahkan dokumen akademik PNJ secara aman, cepat, dan terintegrasi dalam satu sistem.</p>
            <div class="landing-hero-actions">
                <a href="<?= base_url('/login') ?>" class="btn-signet btn-signet-kuning">Masuk</a>
                <a href="<?= base_url('/verifikasi') ?>" class="btn-signet btn-signet-hero">Verifikasi Dokumen</a>
            </div>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">LAYANAN DIGITAL</div>
            <h2 class="landing-section-title">Pilih layanan sesuai kebutuhan</h2>
            <p class="landing-section-desc">Ajukan, tanda tangani, atau verifikasi dokumen akademik PNJ.</p>
        </div>

        <?php include __DIR__ . '/partials/_service-cards.php'; ?>
    </div>
</section>

<?php include __DIR__ . '/partials/_digital-signature-cards.php'; ?>

<section class="landing-section">
    <div class="public-container">
        <div class="landing-section-head">
            <div class="landing-eyebrow">LANGKAH DEMI LANGKAH</div>
            <h2 class="landing-section-title">Cara menggunakan SIGNET</h2>
        </div>

        <?php include __DIR__ . '/partials/_steps-list.php'; ?>

        <a href="<?= base_url('/panduan') ?>" class="btn-signet btn-signet-terang">Lihat Panduan Lengkap</a>
    </div>
</section>

<?php include __DIR__ . '/partials/_verification-tips.php'; ?>
<?php include __DIR__ . '/partials/_help-banner.php'; ?>
