<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'SIGNET') ?> — Sistem Tanda Tangan Elektronik</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="public-layout">
    <header class="public-header">
        <h2 class="public-brand">SIGNET</h2>
        <div>
            <a href="<?= base_url('/login') ?>" class="btn btn-primary">Masuk</a>
        </div>
    </header>

    <main class="public-main">
        <?= $content ?? '' ?>
    </main>

    <footer class="public-footer">
        &copy; <?= date('Y') ?> SIGNET — Politeknik Negeri Batam. All rights reserved.
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
