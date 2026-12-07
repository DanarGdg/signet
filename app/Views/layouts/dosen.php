<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e($title ?? 'Dosen') ?> — SIGNET</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dosen.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dosen-dashboard.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/dosen-notification-drawer.css') ?>">
    <?php foreach (($stylesheets ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= asset($stylesheet) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="app-layout">
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebarBackdrop" class="sidebar-backdrop" onclick="closeMobileSidebar()"></div>

    <!-- Dosen Sidebar -->
    <?php include BASE_PATH . '/app/Views/components/sidebar-dosen.php'; ?>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <?php $layoutDosenNotifications = true; ?>
        <?php include BASE_PATH . '/app/Views/components/topbar.php'; ?>

        <!-- Content Area -->
        <main class="content-area">
            <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>
            <?= $content ?? '' ?>
        </main>
    </div>

    <?php include BASE_PATH . '/app/Views/components/dosen-notification-drawer.php'; ?>

    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/modal.js') ?>"></script>
    <script src="<?= asset('js/dosen-notification-drawer.js') ?>"></script>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= asset($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
