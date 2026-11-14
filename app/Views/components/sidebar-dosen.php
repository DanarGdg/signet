<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();

// Status active untuk accordion
$isPerluTindakanActive = str_starts_with($currentPath, '/dosen/action');
$isPengaturanActive = str_starts_with($currentPath, '/settings');

// Role & Unit formatting untuk Dosen
$nip = $currentUser['nim_nip'] ?? '198204152008122001';
$unitName = $currentUser['unit_name'] ?? 'Teknik Informatika';
$userRole = $currentUser['role'] ?? 'penandatangan';
$roleTitle = ($userRole === 'penandatangan') ? 'Dosen · Penandatangan' : 'Dosen · Verifikator';
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/dashboard') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet_sidebar.png') ?>" alt="SIGNET" style="max-height: 46px; width: auto; object-fit: contain;">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda (Figma #490:6736) -->
        <li class="sidebar-item <?= ($currentPath === '/dashboard' || $currentPath === '/dosen/dashboard') ? 'active' : '' ?>">
            <a href="<?= base_url('/dashboard') ?>">
                <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="sidebar-icon" alt="">
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Perlu Tindakan (Accordion: Tanda Tangan & ACC) -->
        <li class="sidebar-item sidebar-accordion <?= $isPerluTindakanActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-tindakan')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span>Perlu Tindakan</span>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-tindakan" class="sidebar-submenu" style="<?= $isPerluTindakanActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/dosen/action/sign') ?>" class="sidebar-subitem <?= $currentPath === '/dosen/action/sign' ? 'active' : '' ?>">
                        Tanda Tangan
                    </a>
                    <a href="<?= base_url('/dosen/action/acc') ?>" class="sidebar-subitem <?= $currentPath === '/dosen/action/acc' ? 'active' : '' ?>">
                        ACC
                    </a>
                </div>
            </div>
        </li>

        <!-- 3. Tanda Tangan Sendiri (Figma #7:729) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/self-sign') ? 'active' : '' ?>">
            <a href="<?= base_url('/self-sign') ?>">
                <img src="<?= asset('assets/icons/icon_ttd_sendiri.svg') ?>" class="sidebar-icon" alt="">
                <span>Tanda Tangan Sendiri</span>
            </a>
        </li>

        <!-- 4. Minta Surat (Figma #534:4850) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/dosen/minta-surat') ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/minta-surat') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="12" y1="18" x2="12" y2="12"></line>
                    <line x1="9" y1="15" x2="15" y2="15"></line>
                </svg>
                <span>Minta Surat</span>
            </a>
        </li>

        <!-- 5. Riwayat (Figma #537:6437) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/dosen/riwayat') ? 'active' : '' ?>">
            <a href="<?= base_url('/dosen/riwayat') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 14 14"></polyline>
                    <path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"></path>
                </svg>
                <span>Riwayat</span>
            </a>
        </li>

        <!-- 6. Verifikasi Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" class="sidebar-icon" alt="">
                <span>Verifikasi Dokumen</span>
            </a>
        </li>

        <!-- 7. Pengaturan (Accordion) -->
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
                    <a href="<?= base_url('/settings/signature') ?>" class="sidebar-subitem <?= $currentPath === '/settings/signature' ? 'active' : '' ?>">
                        Tanda Tangan Saya
                    </a>
                    <a href="<?= base_url('/settings/pin') ?>" class="sidebar-subitem <?= $currentPath === '/settings/pin' ? 'active' : '' ?>">
                        Keamanan PIN
                    </a>
                </div>
            </div>
        </li>
    </ul>

    <!-- Footer Sidebar Profil Dosen Sesuai Figma #475:2 -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <img src="<?= asset('assets/icons/icon_sidebar_user.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name" title="<?= e($currentUser['name'] ?? 'Dosen') ?>"><?= e($currentUser['name'] ?? 'Ir. Hendra Wijaya, M.T') ?></div>
                <div class="sidebar-user-nim"><?= e($roleTitle) ?></div>
                <div class="sidebar-user-prodi"><?= e($unitName) ?></div>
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
