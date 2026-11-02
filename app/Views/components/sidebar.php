<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/dashboard') ?>">
            <span>SIGNET</span>
            <span class="tag">MHS</span>
        </a>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-item <?= $currentPath === '/dashboard' ? 'active' : '' ?>">
            <a href="<?= base_url('/dashboard') ?>">
                <span class="sidebar-icon">📊</span>
                <span>Beranda</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/templates') ? 'active' : '' ?>">
            <a href="<?= base_url('/templates') ?>">
                <span class="sidebar-icon">📑</span>
                <span>Template Dokumen</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/submissions') ? 'active' : '' ?>">
            <a href="<?= base_url('/submissions/create') ?>">
                <span class="sidebar-icon">📤</span>
                <span>Ajukan Dokumen</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/self-sign') ? 'active' : '' ?>">
            <a href="<?= base_url('/self-sign') ?>">
                <span class="sidebar-icon">✍️</span>
                <span>Tanda Tangan Sendiri</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/my-documents') ? 'active' : '' ?>">
            <a href="<?= base_url('/my-documents/in-progress') ?>">
                <span class="sidebar-icon">📁</span>
                <span>Dokumen Saya</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <span class="sidebar-icon">🔍</span>
                <span>Verifikasi Dokumen</span>
            </a>
        </li>
        <li class="sidebar-item <?= str_starts_with($currentPath, '/settings') ? 'active' : '' ?>">
            <a href="<?= base_url('/settings/signature') ?>">
                <span class="sidebar-icon">⚙️</span>
                <span>Pengaturan</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar">
                <?= strtoupper(substr($currentUser['name'] ?? 'M', 0, 1)) ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= e($currentUser['name'] ?? 'Pengguna') ?></div>
                <div class="sidebar-user-role"><?= e($currentUser['role'] ?? 'Mahasiswa') ?></div>
            </div>
        </div>
        <form action="<?= base_url('/logout') ?>" method="POST" style="margin: 0;">
            <button type="submit" class="sidebar-logout-btn" title="Keluar">
                Keluar
            </button>
        </form>
    </div>
</aside>
