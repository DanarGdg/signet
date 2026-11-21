<?php
$currentUser = auth_user();
$topUserRole = 'Mahasiswa';
if (!empty($currentUser['role'])) {
    if ($currentUser['role'] === 'staff_tu') {
        $topUnitType = (string) ($currentUser['academic_unit_type'] ?? '');
        $serviceCategory = trim((string) ($currentUser['service_category'] ?? $currentUser['staff_service_category'] ?? ''));
        $unitName = trim((string) ($currentUser['academic_unit_name'] ?? $currentUser['unit_name'] ?? ''));
        $adminLabel = $serviceCategory !== ''
            ? $serviceCategory
            : ($topUnitType === 'jurusan' ? 'Admin Jurusan' : ($topUnitType === 'prodi' ? 'Admin Prodi' : 'Staff TU'));
        $topUserRole = trim($adminLabel . ($unitName !== '' ? ' ' . $unitName : ''));
    } elseif ($currentUser['role'] === 'dosen') {
        $unitName = trim((string) ($currentUser['academic_unit_name'] ?? $currentUser['unit_name'] ?? ''));
        $topUserRole = 'Dosen' . ($unitName !== '' ? ' · ' . $unitName : '');
    } elseif ($currentUser['role'] === 'master_admin') {
        $topUserRole = 'Master Admin';
    } else {
        $topUserRole = ucwords(str_replace('_', ' ', $currentUser['role']));
    }
}
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="sidebar-toggle-btn" aria-label="Toggle menu">
            ☰
        </button>
        <?php include BASE_PATH . '/app/Views/components/breadcrumb.php'; ?>
    </div>

    <div class="topbar-right">
        <?php if (!empty($layoutDosenNotifications)): ?>
            <div class="topbar-notification" title="Notifikasi">
                <button id="dosenNotifTrigger" type="button" class="topbar-bell-wrapper" aria-label="Buka notifikasi" aria-controls="dosenNotifDrawer" aria-expanded="false" onclick="openDosenNotificationDrawer(event)">
                    <img src="<?= asset('assets/icons/icon_bell.svg') ?>" class="topbar-bell-icon" alt="">
                    <span id="notifBadge" class="topbar-bell-badge"></span>
                </button>
            </div>
        <?php else: ?>
            <!-- Dropdown Notifikasi bersama role lain -->
            <div class="topbar-notification" style="position: relative;" title="Notifikasi">
                <div class="topbar-bell-wrapper" onclick="toggleNotificationDropdown(event)" style="cursor: pointer;">
                    <img src="<?= asset('assets/icons/icon_bell.svg') ?>" class="topbar-bell-icon" alt="Notifikasi">
                    <span id="notifBadge" class="topbar-bell-badge"></span>
                </div>
                <div id="notifDropdown" class="notif-dropdown-menu" style="display: none; position: absolute; right: 0; top: 48px; width: 340px; background: #FFFFFF; border: 1px solid var(--stroke); border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); z-index: 1000; overflow: hidden;">
                    <div style="padding: 14px 16px; border-bottom: 1px solid var(--stroke); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 14px; font-weight: 700; color: var(--text-primary);">Notifikasi</span>
                        <button type="button" onclick="markAllNotificationsRead()" style="background: none; border: none; font-size: 12px; color: var(--primary); font-weight: 600; cursor: pointer; padding: 0;">Tandai semua dibaca</button>
                    </div>
                    <div id="notifListContainer" style="max-height: 320px; overflow-y: auto;">
                        <div style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 13px;">Memuat notifikasi...</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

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
                    <div class="topbar-user-role"><?= e($topUserRole) ?></div>
                </div>
                <img src="<?= asset('assets/icons/icon_navbar_chevron.svg') ?>" class="topbar-chevron-icon" alt="">
            </div>

            <!-- Dropdown Menu Keluar -->
            <div id="user-dropdown-menu" class="topbar-dropdown-menu">
                <div class="topbar-dropdown-header">
                    <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);"><?= e($currentUser['name'] ?? 'Aulia Rahma') ?></div>
                    <div style="font-size: 12px; color: var(--text-secondary);"><?= e($currentUser['email'] ?? 'mahasiswa@politeknik.ac.id') ?></div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;"><?= ($currentUser['role'] ?? '') === 'master_admin' ? 'NIP' : 'NIM' ?>: <?= e($currentUser['nim_nip'] ?? '-') ?></div>
                </div>
                <div class="topbar-dropdown-divider"></div>
                <?php if (($currentUser['role'] ?? '') !== 'master_admin'): ?>
                    <a href="<?= base_url('/settings/signature') ?>" class="topbar-dropdown-item">
                        <img src="<?= asset('assets/icons/icon_pengaturan.svg') ?>" style="width: 16px; height: 16px; opacity: 0.7;" alt="">
                        <span>Pengaturan Akun</span>
                    </a>
                <?php endif; ?>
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
