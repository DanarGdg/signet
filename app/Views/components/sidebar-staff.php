<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();

// Tentukan apakah user adalah Admin Jurusan, Admin Prodi, atau Admin Keuangan
$serviceCat = (string) ($currentUser['service_category'] ?? $currentUser['staff_service_category'] ?? '');
$unitType = $currentUser['academic_unit_type'] ?? 'prodi';
$unitName = $currentUser['unit_name'] ?? (($unitType === 'jurusan') ? 'Teknik Informatika & Komputer' : 'Teknik Informatika');

if (stripos($serviceCat, 'Keuangan') !== false) {
    $roleTitle = 'Admin Keuangan';
    $isJurusanAdmin = false;
} elseif (stripos($serviceCat, 'Jurusan') !== false || ($unitType === 'jurusan' && stripos($serviceCat, 'Prodi') === false)) {
    $roleTitle = 'Admin Jurusan';
    $isJurusanAdmin = true;
} else {
    $roleTitle = 'Admin Prodi';
    $isJurusanAdmin = false;
}
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/staff/dashboard') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet_sidebar.png') ?>" alt="SIGNET" style="max-height: 46px; width: auto; object-fit: contain;">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda (Figma #301:19240) -->
        <li class="sidebar-item <?= ($currentPath === '/staff/dashboard' || $currentPath === '/dashboard') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/dashboard') ?>">
                <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="sidebar-icon" alt="">
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Antrean Dokumen (Figma #301:19244 — Clipboard List Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/queue') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/queue/needs-review') ?>">
                <svg class="sidebar-svg-icon" width="17" height="19" viewBox="0 0 17 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5 9.5H12M5 13H10M5.5 2.5H3.5C2.39543 2.5 1.5 3.39543 1.5 4.5V15.5C1.5 16.6046 2.39543 17.5 3.5 17.5H13.5C14.6046 17.5 15.5 16.6046 15.5 15.5V4.5C15.5 3.39543 14.6046 2.5 13.5 2.5H11.5M5.5 2.5C5.5 1.94772 5.94772 1.5 6.5 1.5H10.5C11.0523 1.5 11.5 1.94772 11.5 2.5M5.5 2.5C5.5 3.05228 5.94772 3.5 6.5 3.5H10.5C11.0523 3.5 11.5 3.05228 11.5 2.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Antrean Dokumen</span>
            </a>
        </li>

        <!-- 3. Ajukan Dokumen (Figma #301:19250 — Cloud Upload Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/submissions') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/submissions/create') ?>">
                <svg class="sidebar-svg-icon" width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5.5 14.5H4.5C2.567 14.5 1 12.933 1 11C1 9.216 2.334 7.744 4.06 7.528C4.47 4.966 6.685 3 9.35 3C12.305 3 14.7 5.395 14.7 8.35C16.025 8.698 17 9.903 17 11.35C17 13.09 15.59 14.5 13.85 14.5H12.5M9 15.5V9.5M9 9.5L6.5 12M9 9.5L11.5 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Ajukan Dokumen</span>
            </a>
        </li>

        <!-- 4. Pengajuan Saya (Figma #301:19254 — Document Clock Icon, accordion) -->
        <?php
            // Detail pengajuan (/staff/pengajuan/{id}) memakai $sidebarActive dari controller; halaman daftar memakai path-nya
            $sidebarSub = $sidebarActive ?? trim(str_replace('/staff/pengajuan-saya/', '', $currentPath), '/');
            $isPengajuanSayaActive = str_starts_with($currentPath, '/staff/pengajuan');
        ?>
        <li class="sidebar-item sidebar-accordion <?= $isPengajuanSayaActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-pengajuan-saya')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <svg class="sidebar-svg-icon" width="17" height="18" viewBox="0 0 17 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9.5 1.5H3.5C2.39543 1.5 1.5 2.39543 1.5 3.5V14.5C1.5 15.6046 2.39543 16.5 3.5 16.5H8M9.5 1.5L13.5 5.5M9.5 1.5V5.5H13.5M13.5 5.5V8.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="12.5" cy="13.5" r="3.2" stroke="currentColor" stroke-width="1.5"/>
                        <path d="M12.5 12V13.5L13.5 14.2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                    </svg>
                    <span>Pengajuan Saya</span>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-pengajuan-saya" class="sidebar-submenu" style="<?= $isPengajuanSayaActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/staff/pengajuan-saya/dalam-proses') ?>" class="sidebar-subitem <?= $sidebarSub === 'dalam-proses' ? 'active' : '' ?>">
                        Dalam Proses
                    </a>
                    <a href="<?= base_url('/staff/pengajuan-saya/perlu-revisi') ?>" class="sidebar-subitem <?= $sidebarSub === 'perlu-revisi' ? 'active' : '' ?>">
                        Perlu Revisi
                    </a>
                    <a href="<?= base_url('/staff/pengajuan-saya/selesai') ?>" class="sidebar-subitem <?= $sidebarSub === 'selesai' ? 'active' : '' ?>">
                        Selesai
                    </a>
                    <a href="<?= base_url('/staff/pengajuan-saya/ditarik') ?>" class="sidebar-subitem <?= $sidebarSub === 'ditarik' ? 'active' : '' ?>">
                        Ditarik
                    </a>
                </div>
            </div>
        </li>

        <!-- 5. Pengajuan Masal (Figma #301:19258 — Stacked Layers Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/batch') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/batch') ?>">
                <svg class="sidebar-svg-icon" width="17" height="18" viewBox="0 0 17 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M8.5 2L1.5 5.8L8.5 9.6L15.5 5.8L8.5 2Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M1.5 9.5L8.5 13.3L15.5 9.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M1.5 13.2L8.5 17L15.5 13.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Pengajuan Masal</span>
            </a>
        </li>

        <!-- 6. Arsip Surat (Figma #301:19261 — Archive Box Icon) -->
        <li class="sidebar-item <?= (str_starts_with($currentPath, '/staff/archive') || str_starts_with($currentPath, '/staff/arsip-surat')) ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/archive') ?>">
                <svg class="sidebar-svg-icon" width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="1.2" y="2" width="14.6" height="3.5" rx="1" stroke="currentColor" stroke-width="1.6"/>
                    <path d="M2.5 5.5V13.5C2.5 14.3284 3.17157 15 4 15H13C13.8284 15 14.5 14.3284 14.5 13.5V5.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6.8 9H10.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
                <span>Arsip Surat</span>
            </a>
        </li>

        <!-- 7. Permintaan Dosen (Figma #301:19265 — Lecturer Raise Hand Icon) -->
        <li class="sidebar-item <?= (str_starts_with($currentPath, '/staff/permintaan-dosen') || str_starts_with($currentPath, '/staff/lecturer-requests')) ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/permintaan-dosen') ?>">
                <svg class="sidebar-svg-icon" width="17" height="19" viewBox="0 0 17 19" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="8.5" cy="4.2" r="2.2" stroke="currentColor" stroke-width="1.6"/>
                    <path d="M4.5 17.5V12.5L2.5 9.5M12.5 17.5V11.5L15 8M5.5 8.5H11.5V13H5.5V8.5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Permintaan Dosen</span>
            </a>
        </li>

        <!-- 8. Template Surat (Figma #301:19269 — Document Lines Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/templates') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/templates') ?>">
                <img src="<?= asset('assets/icons/icon_template.svg') ?>" class="sidebar-icon" alt="">
                <span>Template Surat</span>
            </a>
        </li>

        <!-- 9. Jenis Dokumen (Khusus Admin Jurusan) -->
        <?php if ($isJurusanAdmin): ?>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/document-types') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/document-types') ?>">
                <svg class="sidebar-svg-icon" width="17" height="15" viewBox="0 0 17 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="2" cy="2.5" r="1.3" fill="currentColor"/>
                    <circle cx="2" cy="7.5" r="1.3" fill="currentColor"/>
                    <circle cx="2" cy="12.5" r="1.3" fill="currentColor"/>
                    <path d="M6 2.5H15.5M6 7.5H15.5M6 12.5H15.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                <span>Jenis Dokumen</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- 10. Riwayat & Log (Figma #301:19277 — History Clock Counter-Clockwise Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/logs') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/logs') ?>">
                <svg class="sidebar-svg-icon" width="17" height="17" viewBox="0 0 17 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M2.2 6.2C3.1 3.5 5.6 1.5 8.6 1.5C12.4 1.5 15.5 4.6 15.5 8.5C15.5 12.4 12.4 15.5 8.6 15.5C5.4 15.5 2.7 13.3 1.9 10.3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    <path d="M1.5 2.8V6.4H5.1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M8.6 5.2V8.6L11 10.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Riwayat &amp; Log</span>
            </a>
        </li>

        <!-- 11. Verifikasi Dokumen (Figma #301:19280 — Shield Checkmark Icon) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <svg class="sidebar-svg-icon" width="15" height="17" viewBox="0 0 15 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7.5 1.5L1.5 3.8V8.2C1.5 11.9 4.05 14.95 7.5 15.8C10.95 14.95 13.5 11.9 13.5 8.2V3.8L7.5 1.5Z" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M5.2 8.5L6.8 10.1L10 6.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Verifikasi Dokumen</span>
            </a>
        </li>
    </ul>

    <!-- Footer Sidebar Profil Sesuai Figma #276:459 -->
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <img src="<?= asset('assets/icons/icon_sidebar_user.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name" title="<?= e($currentUser['name'] ?? 'Aulia Rahma') ?>"><?= e($currentUser['name'] ?? 'Aulia Rahma') ?></div>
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
