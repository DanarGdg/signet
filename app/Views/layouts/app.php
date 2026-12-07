<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(base_url()) ?>">
    <title><?= e($title ?? 'Dashboard') ?> — SIGNET</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sidebar.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/self-sign.css?v=4') ?>">
    <?php foreach (($stylesheets ?? []) as $stylesheet): ?>
        <link rel="stylesheet" href="<?= asset($stylesheet) ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body class="app-layout">
    <?php
    $successDocId = $_SESSION['flash']['submission_success'] ?? null;
    unset($_SESSION['flash']['submission_success']);
    ?>
    <!-- Mobile Sidebar Backdrop Overlay -->
    <div id="sidebarBackdrop" class="sidebar-backdrop" onclick="closeMobileSidebar()"></div>

    <!-- Sidebar -->
    <?php 
    $authRole = \App\Helpers\Session::get('role');
    if ($authRole === 'staff_tu') {
        include BASE_PATH . '/app/Views/components/sidebar-staff.php';
    } elseif ($authRole === 'dosen') {
        include BASE_PATH . '/app/Views/components/sidebar-dosen.php';
    } else {
        include BASE_PATH . '/app/Views/components/sidebar.php';
    }
    ?>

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

    <script src="<?= asset('js/app.js') ?>"></script>
    <script src="<?= asset('js/modal.js') ?>"></script>
    <script src="<?= asset('js/signature-pad.js') ?>"></script>
    <script src="<?= asset('js/pin-input.js') ?>"></script>
    <?php foreach (($scripts ?? []) as $script): ?>
        <script src="<?= asset($script) ?>"></script>
    <?php endforeach; ?>

    <?php if ($successDocId): ?>
    <div id="successModal" class="modal-overlay active">
        <div class="modal-dialog" style="max-width: 480px; text-align: center; padding: 40px 24px;">
            <div style="width: 80px; height: 80px; background: #DCFCE7; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
            </div>

            <h2 style="font-size: 24px; font-weight: 700; color: #0B1F3A; margin-bottom: 12px;">Pengajuan Berhasil!</h2>
            <p style="font-size: 16px; color: #5B6B82; margin-bottom: 32px; line-height: 1.5;">
                Dokumen Anda telah berhasil diajukan dan sedang dalam proses pemeriksaan oleh petugas.
            </p>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <a href="<?= base_url('/my-documents/in-progress') ?>"
                   class="btn btn-primary"
                   style="width: 100%; padding: 12px; font-size: 15px; font-weight: 600; text-align: center; text-decoration: none; box-sizing: border-box;">
                    Lihat Dokumen Saya
                </a>
                <button type="button" class="btn" onclick="closeModal('successModal')"
                        style="width: 100%; padding: 12px; font-size: 15px; font-weight: 600;">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    <script>
        document.body.classList.add('modal-open');
    </script>
    <?php endif; ?>
</body>
</html>