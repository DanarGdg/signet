<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e($title ?? 'Master Admin') ?> — SIGNET</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/staff.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin-global.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
    <?php foreach (($stylesheets ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= asset($stylesheet) ?>">
    <?php endforeach; ?>
</head>
<body class="app-layout admin-layout">
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebarBackdrop" class="sidebar-backdrop" onclick="closeMobileSidebar()"></div>

    <!-- Master Admin Sidebar -->
    <?php include BASE_PATH . '/app/Views/components/sidebar-admin.php'; ?>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <?php include BASE_PATH . '/app/Views/components/topbar.php'; ?>

        <!-- Content Area -->
        <main class="content-area">
            <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>
            <?= $content ?? '' ?>
        </main>
    </div>

    <!-- Reusable Modal Container (if any) -->
    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/modal.js') ?>"></script>
    <script src="<?= asset('js/admin-global.js') ?>"></script>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= asset($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
