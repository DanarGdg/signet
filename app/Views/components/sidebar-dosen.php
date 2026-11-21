<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();
$pendingActionCounts = (new \App\Models\DosenDashboard())->pendingActionCountsByType((int) ($currentUser['id'] ?? 0));
$pendingActionCount = array_sum($pendingActionCounts);

$isPerluTindakanActive = str_starts_with($currentPath, '/dosen/perlu-tindakan') || str_starts_with($currentPath, '/dosen/action');
$isPengaturanActive = str_starts_with($currentPath, '/dosen/pengaturan') || str_starts_with($currentPath, '/settings');

// Resolusi profil Dosen untuk footer
$userName = $currentUser['name'] ?? 'Ir. Hendra Wijaya, M.T.';
$unitName = $currentUser['unit_name'] ?? 'Kaprodi TI';
$roleSubtitle = 'Dosen · ' . $unitName;
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/dosen/beranda') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet_sidebar.png') ?>" alt="SIGNET" style="max-height: 46px; width: auto; object-fit: contain;">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda (Figma Node #479:966) -->
        <li class="sidebar-item <?= ($currentPath === '/dosen/beranda' || $currentPath === '/dosen' || $currentPath === '/dosen/dashboard' || $currentPath === '/dashboard') ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/beranda') ?>">
                <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="sidebar-icon" alt="">
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Perlu Tindakan (Accordion - Figma Node #480:1230) -->
        <li class="sidebar-item sidebar-accordion <?= $isPerluTindakanActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-perlu-tindakan')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" class="sidebar-icon" alt="">
                    <span>Perlu Tindakan</span>
                    <?php if ($pendingActionCount > 0): ?>
                        <span class="sidebar-notification-dot" aria-label="Ada dokumen yang perlu tindakan"></span>
                    <?php endif; ?>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-perlu-tindakan" class="sidebar-submenu" style="<?= $isPerluTindakanActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/dosen/perlu-tindakan/tanda-tangan') ?>" class="sidebar-subitem <?= ($currentPath === '/dosen/perlu-tindakan/tanda-tangan' || $currentPath === '/dosen/action/sign') ? 'active' : '' ?>">
                        Tanda Tangan
                        <?php if (($pendingActionCounts['signature'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $pendingActionCounts['signature'] ?> dokumen menunggu tanda tangan"><?= (int) $pendingActionCounts['signature'] > 99 ? '99+' : (int) $pendingActionCounts['signature'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= base_url('/dosen/perlu-tindakan/acc') ?>" class="sidebar-subitem <?= ($currentPath === '/dosen/perlu-tindakan/acc' || $currentPath === '/dosen/action/acc') ? 'active' : '' ?>">
                        ACC
                        <?php if (($pendingActionCounts['approval'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $pendingActionCounts['approval'] ?> dokumen menunggu persetujuan"><?= (int) $pendingActionCounts['approval'] > 99 ? '99+' : (int) $pendingActionCounts['approval'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= base_url('/dosen/perlu-tindakan/dari-mahasiswa') ?>" class="sidebar-subitem <?= $currentPath === '/dosen/perlu-tindakan/dari-mahasiswa' ? 'active' : '' ?>">
                        Dari Mahasiswa
                        <?php if (($pendingActionCounts['from_student'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $pendingActionCounts['from_student'] ?> dokumen dari mahasiswa"><?= (int) $pendingActionCounts['from_student'] > 99 ? '99+' : (int) $pendingActionCounts['from_student'] ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </li>

        <!-- 3. Minta Surat (Figma Node #479:974) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/dosen/minta-surat') ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/minta-surat') ?>">
                <img src="<?= asset('assets/icons/icon_ajukan.svg') ?>" class="sidebar-icon" alt="">
                <span>Minta Surat</span>
            </a>
        </li>

        <!-- 4. Riwayat (Figma Node #479:977) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/dosen/riwayat') ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/riwayat') ?>">
                <svg class="sidebar-svg-icon" width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2.2 6.2C3.1 3.5 5.6 1.5 8.6 1.5C12.4 1.5 15.5 4.6 15.5 8.5C15.5 12.4 12.4 15.5 8.6 15.5C5.4 15.5 2.7 13.3 1.9 10.3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M1.5 2.8V6.4H5.1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8.6 5.2V8.6L11 10.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Riwayat</span>
            </a>
        </li>

        <!-- 5. Tanda Tangan Sendiri (Figma Node #479:980) -->
        <li class="sidebar-item <?= (str_starts_with($currentPath, '/dosen/tanda-tangan-sendiri') || str_starts_with($currentPath, '/self-sign')) ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/tanda-tangan-sendiri') ?>">
                <img src="<?= asset('assets/icons/icon_ttd_sendiri.svg') ?>" class="sidebar-icon" alt="">
                <span>Tanda Tangan Sendiri</span>
            </a>
        </li>

        <!-- 6. Pengaturan (Accordion - Figma Node #479:984) -->
        <li class="sidebar-item sidebar-accordion <?= $isPengaturanActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-pengaturan-dosen')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="<?= asset('assets/icons/icon_pengaturan.svg') ?>" class="sidebar-icon" alt="">
                    <span>Pengaturan</span>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-pengaturan-dosen" class="sidebar-submenu" style="<?= $isPengaturanActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/dosen/pengaturan/tanda-tangan') ?>" class="sidebar-subitem <?= ($currentPath === '/dosen/pengaturan/tanda-tangan' || $currentPath === '/settings/signature') ? 'active' : '' ?>">
                        Tanda Tangan Saya
                    </a>
                    <a href="<?= base_url('/dosen/pengaturan/keamanan-pin') ?>" class="sidebar-subitem <?= ($currentPath === '/dosen/pengaturan/keamanan-pin' || $currentPath === '/settings/pin') ? 'active' : '' ?>">
                        Keamanan PIN
                    </a>
                </div>
            </div>
        </li>

        <!-- 7. Verifikasi Dokumen (Figma Node #479:998) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" class="sidebar-icon" alt="">
                <span>Verifikasi Dokumen</span>
            </a>
        </li>
    </ul>

    <!-- Footer Profil Dosen (Figma Node #479:1001 - #479:1012) -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <img src="<?= asset('assets/icons/icon_sidebar_user.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name" title="<?= e($userName) ?>"><?= e($userName) ?></div>
                <div class="sidebar-user-prodi" style="color: #F6FBFF; font-size: 12px;"><?= e($roleSubtitle) ?></div>
            </div>
        </div>
        <form action="<?= base_url('/logout') ?>" method="POST" class="sidebar-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout-btn">
                <img src="<?= asset('assets/icons/icon_logout.svg') ?>" alt="" style="width: 16px; height: 16px; opacity: 0.7;">
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
