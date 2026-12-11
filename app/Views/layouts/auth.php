<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title ?? 'Autentikasi') ?> — SIGNET</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/auth.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="auth-wrapper">
    <?php if (!empty($authTopbarBackUrl)): ?>
        <div class="auth-topbar">
            <a href="<?= e($authTopbarBackUrl) ?>" class="auth-topbar-back">
                <span aria-hidden="true">←</span>
                <span><?= e($authTopbarBackLabel ?? 'Kembali ke Beranda') ?></span>
            </a>
            <a href="<?= base_url('/bantuan') ?>" class="auth-topbar-help">Bantuan</a>
        </div>
    <?php endif; ?>
    <div class="auth-container <?= !empty($authWideCard) ? 'is-wide' : '' ?>">
        <?= $content ?? '' ?>
    </div>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
