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
<body class="public-layout" style="background-color: var(--bg-content); min-height: 100vh; display: flex; flex-direction: column;">
    <header class="public-header" style="background: #fff; border-bottom: 1px solid var(--stroke); padding: 16px 36px; display: flex; justify-content: space-between; align-items: center;">
        <h2 style="color: var(--primary); font-size: 24px; font-weight: 700;">SIGNET</h2>
        <div>
            <a href="<?= base_url('/login') ?>" class="btn btn-primary">Masuk</a>
        </div>
    </header>

    <main class="public-main" style="flex: 1; padding: 36px;">
        <?= $content ?? '' ?>
    </main>

    <footer class="public-footer" style="text-align: center; padding: 20px; font-size: 13px; color: var(--text-secondary); border-top: 1px solid var(--stroke); background: #fff;">
        &copy; <?= date('Y') ?> SIGNET — Politeknik Negeri Batam. All rights reserved.
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
