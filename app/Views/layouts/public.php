<?php
$activeMenu = $activeMenu ?? '';
if ($activeMenu === '' && isset($title) && stripos((string) $title, 'Verifikasi') !== false) {
    $activeMenu = 'verifikasi';
}
$isLandingView = !empty($isLandingView);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'SIGNET') ?> — SIGNET</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/landing.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="public-layout">
    <header class="public-navbar">
        <div class="public-container public-navbar-inner">
            <a href="<?= base_url('/') ?>" class="public-brand-link" aria-label="Beranda SIGNET">
                <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET" class="public-brand-logo">
                <span class="public-brand-divider" aria-hidden="true"></span>
                <span class="public-brand-inst">Politeknik Negeri<br>Jakarta</span>
            </a>

            <button type="button" class="public-nav-toggle" aria-label="Buka menu navigasi" aria-expanded="false" id="publicNavToggle">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>

            <nav class="public-nav" id="publicNav" aria-label="Navigasi Utama">
                <a href="<?= base_url('/') ?>" class="public-nav-link <?= $activeMenu === 'beranda' ? 'is-active' : '' ?>">Beranda</a>
                <a href="<?= base_url('/layanan') ?>" class="public-nav-link <?= $activeMenu === 'layanan' ? 'is-active' : '' ?>">Layanan</a>
                <a href="<?= base_url('/verifikasi') ?>" class="public-nav-link <?= $activeMenu === 'verifikasi' ? 'is-active' : '' ?>">Verifikasi</a>
                <a href="<?= base_url('/panduan') ?>" class="public-nav-link <?= $activeMenu === 'panduan' ? 'is-active' : '' ?>">Panduan</a>
                <a href="<?= base_url('/tentang') ?>" class="public-nav-link <?= $activeMenu === 'tentang' ? 'is-active' : '' ?>">Tentang</a>
                <a href="<?= base_url('/bantuan') ?>" class="public-nav-link <?= $activeMenu === 'bantuan' ? 'is-active' : '' ?>">Bantuan</a>
                <a href="<?= base_url('/login') ?>" class="btn-signet btn-signet-navy public-nav-cta">Masuk</a>
            </nav>
        </div>
    </header>

    <main class="<?= $isLandingView ? 'public-main-landing' : 'public-main-inner' ?>">
        <?php if ($isLandingView): ?>
            <?php if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])): ?>
                <div class="public-container" style="padding-top: 16px;">
                    <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>
                </div>
            <?php endif; ?>
            <?= $content ?? '' ?>
        <?php else: ?>
            <div class="public-container public-inner-pad">
                <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>
                <?= $content ?? '' ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="public-footer">
        <div class="public-footer-accent"></div>
        <div class="public-container public-footer-inner">
            <div class="public-footer-grid">
                <div class="public-footer-brand">
                    <div class="public-footer-logo-box">
                        <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET" class="public-footer-logo">
                        <span class="public-footer-divider" aria-hidden="true"></span>
                        <span class="public-footer-inst">Politeknik Negeri<br>Jakarta</span>
                    </div>
                    <p class="public-footer-desc">Sistem tanda tangan digital untuk dokumen akademik PNJ.</p>
                </div>

                <div class="public-footer-col">
                    <div class="public-footer-heading">Jelajahi</div>
                    <a href="<?= base_url('/layanan') ?>" class="public-footer-link">Layanan</a>
                    <a href="<?= base_url('/panduan') ?>" class="public-footer-link">Panduan</a>
                    <a href="<?= base_url('/tentang') ?>" class="public-footer-link">Tentang</a>
                </div>

                <div class="public-footer-col">
                    <div class="public-footer-heading">Akses cepat</div>
                    <a href="<?= base_url('/verifikasi') ?>" class="public-footer-link">Verifikasi dokumen</a>
                    <a href="<?= base_url('/bantuan') ?>" class="public-footer-link">Bantuan</a>
                    <a href="<?= base_url('/login') ?>" class="public-footer-link">Masuk</a>
                </div>
            </div>

            <div class="public-footer-divider"></div>
            <div class="public-footer-copy">© 2026 SIGNET — Sistem Tanda Tangan Digital</div>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
    <script>
        (function () {
            var toggle = document.getElementById('publicNavToggle');
            var nav = document.getElementById('publicNav');
            if (toggle && nav) {
                toggle.addEventListener('click', function () {
                    var isOpen = nav.classList.toggle('is-open');
                    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                        nav.classList.remove('is-open');
                        toggle.setAttribute('aria-expanded', 'false');
                        toggle.focus();
                    }
                });
            }
        })();
    </script>
</body>
</html>
