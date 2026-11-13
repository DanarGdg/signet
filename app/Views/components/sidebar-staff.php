<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();

// Tentukan apakah user adalah Staff TU Prodi atau Staff TU Jurusan
$unitType = $currentUser['academic_unit_type'] ?? 'prodi';
$unitName = $currentUser['unit_name'] ?? 'Teknik Informatika';
$roleTitle = ($unitType === 'jurusan') ? 'Admin Jurusan' : 'Admin Prodi';
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/staff/dashboard') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET" style="max-height: 48px; width: auto; object-fit: contain; filter: brightness(0) invert(1);">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda -->
        <li class="sidebar-item <?= ($currentPath === '/staff/dashboard' || $currentPath === '/dashboard') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/dashboard') ?>">
                <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="sidebar-icon" alt="">
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Antrean Dokumen (Core Dev 1) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/queue') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/queue/needs-review') ?>">
                <img src="<?= asset('assets/icons/icon_dokumen_saya.svg') ?>" class="sidebar-icon" alt="">
                <span>Antrean Dokumen</span>
            </a>
        </li>

        <!-- 3. Ajukan Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/submissions') ? 'active' : '' ?>">
            <a href="<?= base_url('/submissions/create') ?>">
                <img src="<?= asset('assets/icons/icon_ajukan.svg') ?>" class="sidebar-icon" alt="">
                <span>Ajukan Dokumen</span>
            </a>
        </li>

        <!-- 4. Pengajuan Saya -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/my-documents') ? 'active' : '' ?>">
            <a href="<?= base_url('/my-documents/in-progress') ?>">
                <img src="<?= asset('assets/icons/icon_ttd_sendiri.svg') ?>" class="sidebar-icon" alt="">
                <span>Pengajuan Saya</span>
            </a>
        </li>

        <!-- 5. Pengajuan Masal (Dev 2) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/batch') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/batch') ?>">
                <img src="<?= asset('assets/icons/icon_template.svg') ?>" class="sidebar-icon" alt="">
                <span>Pengajuan Masal</span>
            </a>
        </li>

        <!-- 6. Master Jenis Dokumen (Dev 3 - Khusus Staff TU Jurusan / Koordinator) -->
        <?php if ($unitType === 'jurusan'): ?>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/document-types') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/document-types') ?>">
                <img src="<?= asset('assets/icons/icon_pengaturan.svg') ?>" class="sidebar-icon" alt="">
                <span>Jenis Dokumen</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- 7. Template Surat (Dev 3) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/templates') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/templates') ?>">
                <img src="<?= asset('assets/icons/icon_template.svg') ?>" class="sidebar-icon" alt="">
                <span>Template Surat</span>
            </a>
        </li>

        <!-- 8. Arsip Surat (Dev 4) -->
        <li class="sidebar-item <?= (str_starts_with($currentPath, '/staff/archive') || str_starts_with($currentPath, '/staff/arsip-surat')) ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/archive') ?>">
                <img src="<?= asset('assets/icons/icon_dokumen_saya.svg') ?>" class="sidebar-icon" alt="">
                <span>Arsip Surat</span>
            </a>
        </li>

        <!-- 9. Permintaan Dosen (Dev 4) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/permintaan-dosen') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/permintaan-dosen') ?>">
                <img src="<?= asset('assets/icons/icon_ajukan.svg') ?>" class="sidebar-icon" alt="">
                <span>Permintaan Dosen</span>
            </a>
        </li>

        <!-- 10. Riwayat & Log (Dev 4) -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/staff/logs') ? 'active' : '' ?>">
            <a href="<?= base_url('/staff/logs') ?>">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" class="sidebar-icon" alt="">
                <span>Riwayat & Log</span>
            </a>
        </li>

        <!-- 11. Verifikasi Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" class="sidebar-icon" alt="">
                <span>Verifikasi Dokumen</span>
            </a>
        </li>
    </ul>

    <!-- Footer Sidebar Profil Sesuai Figma #151:54-56 -->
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
