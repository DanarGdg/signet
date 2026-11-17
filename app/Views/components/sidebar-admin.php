<?php
/** @var array $currentUser */
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();
$adminName = $currentUser['name'] ?? 'Aulia Rahma';
$adminNip = $currentUser['nim_nip'] ?? '-';
$isPenggunaActive = str_starts_with($currentPath, '/admin/pengguna');
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/admin/beranda') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet_sidebar.png') ?>" alt="SIGNET" style="max-height: 46px; width: auto; object-fit: contain;">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda (Figma #395:64) -->
        <li class="sidebar-item <?= ($currentPath === '/admin/beranda' || $currentPath === '/admin' || $currentPath === '/admin/dashboard') ? 'active' : '' ?>">
            <a href="<?= base_url('/admin/beranda') ?>">
                <svg class="sidebar-svg-icon" width="18" height="19" viewBox="0 0 18 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2.5 7.5L9 2.5L15.5 7.5V16.5C15.5 17.0523 15.0523 17.5 14.5 17.5H3.5C2.94772 17.5 2.5 17.0523 2.5 16.5V7.5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M7 17.5V10.5H11V17.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Jurusan dan Prodi (Figma #395:68) -->
        <li class="sidebar-item <?= (str_starts_with($currentPath, '/admin/jurusan-prodi') || str_starts_with($currentPath, '/admin/program-studi')) ? 'active' : '' ?>">
            <a href="<?= base_url('/admin/jurusan-prodi') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="2" y="2.5" width="5.5" height="5.5" rx="1" stroke="currentColor" stroke-width="1.6"/>
                    <rect x="10.5" y="2.5" width="5.5" height="5.5" rx="1" stroke="currentColor" stroke-width="1.6"/>
                    <rect x="2" y="10.5" width="5.5" height="5.5" rx="1" stroke="currentColor" stroke-width="1.6"/>
                    <rect x="10.5" y="10.5" width="5.5" height="5.5" rx="1" stroke="currentColor" stroke-width="1.6"/>
                </svg>
                <span>Jurusan dan Prodi</span>
            </a>
        </li>

        <!-- 3. Pengguna (Sub-navigasi: Mahasiswa, Dosen, Staff) -->
        <li class="sidebar-item sidebar-accordion <?= $isPenggunaActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-admin-pengguna')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12.5 15.5V14C12.5 12.6193 11.3807 11.5 10 11.5H5C3.61929 11.5 2.5 12.6193 2.5 14V15.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="7.5" cy="5.5" r="3" stroke="currentColor" stroke-width="1.6"/>
                        <path d="M15.5 15.5V14.25C15.4962 13.2562 14.8517 12.383 13.9 12.1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M11.5 2.6C12.4533 2.8845 13.1469 3.7604 13.1469 4.75C13.1469 5.7396 12.4533 6.6155 11.5 6.9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Pengguna</span>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="" style="width: 12px; height: 12px;">
            </a>
            <div id="submenu-admin-pengguna" class="sidebar-submenu" style="<?= $isPenggunaActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/admin/pengguna/mahasiswa') ?>" class="sidebar-subitem <?= str_starts_with($currentPath, '/admin/pengguna/mahasiswa') ? 'active' : '' ?>">
                        Mahasiswa
                    </a>
                    <a href="<?= base_url('/admin/pengguna/dosen') ?>" class="sidebar-subitem <?= str_starts_with($currentPath, '/admin/pengguna/dosen') ? 'active' : '' ?>">
                        Dosen
                    </a>
                    <a href="<?= base_url('/admin/pengguna/staff') ?>" class="sidebar-subitem <?= str_starts_with($currentPath, '/admin/pengguna/staff') ? 'active' : '' ?>">
                        Staff TU
                    </a>
                </div>
            </div>
        </li>

        <!-- 4. Jabatan (Figma #395:76) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/admin/jabatan') ? 'active' : '' ?>">
            <a href="<?= base_url('/admin/jabatan') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M9 1.5L2.5 4.5V8.5C2.5 12.5 5.5 15.8 9 16.5C12.5 15.8 15.5 12.5 15.5 8.5V4.5L9 1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6.5 9L8 10.5L11.5 7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Jabatan</span>
            </a>
        </li>

        <!-- 5. Log Audit (Figma #395:80) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/admin/log-audit') ? 'active' : '' ?>">
            <a href="<?= base_url('/admin/log-audit') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="9" cy="9" r="7" stroke="currentColor" stroke-width="1.6"/>
                    <polyline points="9 5 9 9 12 11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Log Audit</span>
            </a>
        </li>
    </ul>

    <!-- Footer Sidebar: Akun Master Admin & Keluar (Figma #395:51) -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <div class="sidebar-user-info">
                <span class="sidebar-user-name"><?= e($adminName) ?></span>
                <span class="sidebar-user-nim"><?= e($adminNip) ?></span>
                <span class="sidebar-user-prodi">Master Admin · Seluruh jurusan</span>
            </div>
        </div>

        <form action="<?= base_url('/logout') ?>" method="POST" class="sidebar-logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="sidebar-logout-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>
