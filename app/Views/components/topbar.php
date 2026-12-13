<?php
$currentUser = auth_user();
$topUserRole = 'Mahasiswa';
$topRoleKey = (string) ($currentUser['role'] ?? '');
if ($topRoleKey !== '') {
    $topUserRole = match ($topRoleKey) {
        'staff_tu'     => 'Staff TU',
        'dosen'        => 'Dosen',
        'master_admin' => 'Master Admin',
        'mahasiswa'    => 'Mahasiswa',
        default        => ucwords(str_replace('_', ' ', $topRoleKey)),
    };
}

$topProdiName = trim((string) ($currentUser['prodi_name'] ?? ''));
$topJurusanName = trim((string) ($currentUser['jurusan_name'] ?? ''));
if ($topProdiName === '' && $topJurusanName === '' && !empty($currentUser['academic_unit_id'])) {
    try {
        $unitModel = new \App\Models\AcademicUnit();
        $unitRow = $unitModel->find((int) $currentUser['academic_unit_id']);
        if (is_array($unitRow)) {
            $uType = strtolower((string) ($unitRow['type'] ?? ''));
            $uName = trim((string) ($unitRow['name'] ?? ''));
            if ($uType === 'prodi') {
                $topProdiName = $uName;
                if (!empty($unitRow['parent_id'])) {
                    $parentRow = $unitModel->find((int) $unitRow['parent_id']);
                    if (is_array($parentRow)) {
                        $topJurusanName = trim((string) ($parentRow['name'] ?? ''));
                    }
                }
            } elseif ($uType === 'jurusan') {
                $topJurusanName = $uName;
            }
        }
    } catch (\Throwable $e) {
        // Abaikan jika unit akademik tidak tersedia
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
        <!-- Dropdown Notifikasi bersama semua peran -->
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

        <!-- Vertical Divider (Figma Node #52:74) -->
        <div class="topbar-divider"></div>

        <!-- User Brief & Dropdown Toggle (Figma Node #52:75) -->
        <div class="topbar-user-dropdown-container">
            <div class="topbar-user-trigger" onclick="toggleUserDropdown(event)">
                <div class="topbar-avatar">
                    <img src="<?= asset('assets/icons/icon_navbar_user.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
                </div>
                <div class="topbar-user-details">
                    <div class="topbar-user-name"><?= e($currentUser['name'] ?? 'Pengguna') ?></div>
                    <div class="topbar-user-role"><?= e($topUserRole) ?></div>
                </div>
                <img src="<?= asset('assets/icons/icon_navbar_chevron.svg') ?>" class="topbar-chevron-icon" alt="">
            </div>

            <!-- Dropdown Menu Keluar -->
            <div id="user-dropdown-menu" class="topbar-dropdown-menu">
                <div class="topbar-dropdown-header">
                    <div style="font-weight: 600; font-size: 14px; color: var(--text-primary);"><?= e($currentUser['name'] ?? 'Pengguna') ?></div>
                    <div style="font-size: 12px; color: var(--text-secondary);"><?= e($currentUser['email'] ?? '-') ?></div>
                    <?php $topIdLabel = ($currentUser['role'] ?? '') === 'mahasiswa' ? 'NIM' : 'NIP'; ?>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;"><?= $topIdLabel ?>: <?= e($currentUser['nim_nip'] ?? $currentUser['identifier'] ?? '-') ?></div>
                    <?php if ($topProdiName !== ''): ?>
                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Prodi: <?= e($topProdiName) ?></div>
                    <?php endif; ?>
                    <?php if ($topJurusanName !== ''): ?>
                        <div style="font-size: 11px; color: var(--text-muted); margin-top: 2px;">Jurusan: <?= e($topJurusanName) ?></div>
                    <?php endif; ?>
                </div>
                <div class="topbar-dropdown-divider"></div>
                <?php if (!in_array(($currentUser['role'] ?? ''), ['master_admin', 'staff_tu'], true)): ?>
                    <?php $settingsHref = (($currentUser['role'] ?? '') === 'dosen') ? '/dosen/pengaturan/tanda-tangan' : '/settings/signature'; ?>
                    <a href="<?= base_url($settingsHref) ?>" class="topbar-dropdown-item">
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
