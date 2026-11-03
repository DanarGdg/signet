<?php
$currentUser = auth_user();
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle-btn" aria-label="Toggle menu">
            ☰
        </button>
        <?php include BASE_PATH . '/app/Views/components/breadcrumb.php'; ?>
    </div>

    <div class="topbar-right">
        <!-- Notification Bell (Figma Node #52:71) -->
        <div class="topbar-notification" title="Notifikasi">
            <div class="topbar-bell-wrapper">
                <img src="<?= asset('assets/icons/icon_bell.svg') ?>" class="topbar-bell-icon" alt="Notifikasi">
                <span class="topbar-bell-badge"></span>
            </div>
        </div>

        <!-- Vertical Divider (Figma Node #52:74) -->
        <div class="topbar-divider"></div>

        <!-- User Brief & Dropdown Toggle (Figma Node #52:75) -->
        <div class="topbar-user-dropdown-container">
            <div class="topbar-user-trigger" onclick="toggleUserDropdown(event)">
                <div class="topbar-avatar">
                    <img src="<?= asset('assets/icons/icon_navbar_user.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
                </div>
                <div class="topbar-user-details">
                    <div class="topbar-user-name"><?= e($currentUser['name'] ?? 'Aulia Rahma') ?></div>
                    <div class="topbar-user-role"><?= e($currentUser['role'] ? ucwords(str_replace('_', ' ', $currentUser['role'])) : 'Mahasiswa') ?></div>
                </div>
                <img src="<?= asset('assets/icons/icon_navbar_chevron.svg') ?>" class="topbar-chevron-icon" alt="">
            </div>

            <!-- Dropdown Menu Keluar -->
            <div id="user-dropdown-menu" class="topbar-dropdown-menu">
                <div class="topbar-dropdown-header">
                    <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);"><?= e($currentUser['name'] ?? 'Aulia Rahma') ?></div>
                    <div style="font-size: 12px; color: var(--text-secondary);"><?= e($currentUser['email'] ?? 'mahasiswa@politeknik.ac.id') ?></div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">NIM: <?= e($currentUser['nim_nip'] ?? '-') ?></div>
                </div>
                <div class="topbar-dropdown-divider"></div>
                <a href="<?= base_url('/settings/signature') ?>" class="topbar-dropdown-item">
                    <img src="<?= asset('assets/icons/icon_pengaturan.svg') ?>" style="width: 16px; height: 16px; opacity: 0.7;" alt="">
                    <span>Pengaturan Akun</span>
                </a>
                <form action="<?= base_url('/logout') ?>" method="POST" style="margin: 0;">
                    <?= csrf_field() ?>
                    <button type="submit" class="topbar-dropdown-item topbar-dropdown-logout">
                        <img src="<?= asset('assets/icons/icon_logout.svg') ?>" style="width: 16px; height: 16px; opacity: 0.7;" alt="">
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
