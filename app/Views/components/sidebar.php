<?php
$currentPath = (new \Core\Request())->getPath();
$currentUser = auth_user();
$studentUserId = (int) ($currentUser['id'] ?? 0);
$studentDocumentCounts = (new \App\Models\Document())->getSidebarCounts($studentUserId);
$studentUnreadCount = (new \App\Models\Notification())->getUnreadCount($studentUserId);
$studentActivityCount = (int) ($studentDocumentCounts['in_progress'] ?? 0)
    + (int) ($studentDocumentCounts['revision'] ?? 0)
    + $studentUnreadCount;

// Status active untuk accordion
$isDokumenSayaActive = str_starts_with($currentPath, '/my-documents');
$isPengaturanActive = str_starts_with($currentPath, '/settings');
?>
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= base_url('/dashboard') ?>" style="display: flex; align-items: center; justify-content: center; width: 100%;">
            <img src="<?= asset('assets/images/logo_signet_sidebar.png') ?>" alt="SIGNET" style="max-height: 46px; width: auto; object-fit: contain;">
        </a>
    </div>

    <ul class="sidebar-menu">
        <!-- 1. Beranda -->
        <li class="sidebar-item <?= $currentPath === '/dashboard' ? 'active' : '' ?>">
            <a href="<?= base_url('/dashboard') ?>">
                <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="sidebar-icon" alt="">
                <span>Beranda</span>
            </a>
        </li>

        <!-- 2. Template Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/templates') ? 'active' : '' ?>">
            <a href="<?= base_url('/templates') ?>">
                <img src="<?= asset('assets/icons/icon_template.svg') ?>" class="sidebar-icon" alt="">
                <span>Template Dokumen</span>
            </a>
        </li>

        <!-- 3. Ajukan Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/submissions') ? 'active' : '' ?>">
            <a href="<?= base_url('/submissions/create') ?>">
                <img src="<?= asset('assets/icons/icon_ajukan.svg') ?>" class="sidebar-icon" alt="">
                <span>Ajukan Dokumen</span>
            </a>
        </li>

        <!-- 4. Tanda Tangan Sendiri -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/self-sign') ? 'active' : '' ?>">
            <a href="<?= base_url('/self-sign') ?>">
                <img src="<?= asset('assets/icons/icon_ttd_sendiri.svg') ?>" class="sidebar-icon" alt="">
                <span>Tanda Tangan Sendiri</span>
            </a>
        </li>

        <!-- 5. Dokumen Saya (Accordion) -->
        <li class="sidebar-item sidebar-accordion <?= $isDokumenSayaActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-dokumen')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="<?= asset('assets/icons/icon_dokumen_saya.svg') ?>" class="sidebar-icon" alt="">
                    <span>Dokumen Saya</span>
                    <?php if ($studentActivityCount > 0): ?>
                        <span class="sidebar-notification-dot" aria-label="Ada aktivitas dokumen"></span>
                    <?php endif; ?>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-dokumen" class="sidebar-submenu" style="<?= $isDokumenSayaActive ? 'display: block;' : 'display: none;' ?>">
                <div class="sidebar-submenu-line">
                    <a href="<?= base_url('/my-documents/in-progress') ?>" class="sidebar-subitem <?= $currentPath === '/my-documents/in-progress' ? 'active' : '' ?>">
                        Dalam Proses
                        <?php if (($studentDocumentCounts['in_progress'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $studentDocumentCounts['in_progress'] ?> dokumen dalam proses"><?= (int) $studentDocumentCounts['in_progress'] > 99 ? '99+' : (int) $studentDocumentCounts['in_progress'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= base_url('/my-documents/revision') ?>" class="sidebar-subitem <?= $currentPath === '/my-documents/revision' ? 'active' : '' ?>">
                        Perlu Revisi
                        <?php if (($studentDocumentCounts['revision'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $studentDocumentCounts['revision'] ?> dokumen perlu revisi"><?= (int) $studentDocumentCounts['revision'] > 99 ? '99+' : (int) $studentDocumentCounts['revision'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= base_url('/my-documents/completed') ?>" class="sidebar-subitem <?= $currentPath === '/my-documents/completed' ? 'active' : '' ?>">
                        Selesai
                        <?php if (($studentDocumentCounts['completed'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $studentDocumentCounts['completed'] ?> dokumen selesai"><?= (int) $studentDocumentCounts['completed'] > 99 ? '99+' : (int) $studentDocumentCounts['completed'] ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?= base_url('/my-documents/self-signed') ?>" class="sidebar-subitem <?= $currentPath === '/my-documents/self-signed' ? 'active' : '' ?>">
                        Ditandatangani Sendiri
                        <?php if (($studentDocumentCounts['self_signed'] ?? 0) > 0): ?>
                            <span class="sidebar-subitem-badge" aria-label="<?= (int) $studentDocumentCounts['self_signed'] ?> dokumen ditandatangani sendiri"><?= (int) $studentDocumentCounts['self_signed'] > 99 ? '99+' : (int) $studentDocumentCounts['self_signed'] ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </li>

        <!-- 6. Pengaturan (Accordion) -->
        <li class="sidebar-item sidebar-accordion <?= $isPengaturanActive ? 'open' : '' ?>">
            <a href="javascript:void(0)" onclick="toggleSidebarSubmenu('submenu-pengaturan')" class="sidebar-accordion-trigger">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="<?= asset('assets/icons/icon_pengaturan.svg') ?>" class="sidebar-icon" alt="">
                    <span>Pengaturan</span>
                </div>
                <img src="<?= asset('assets/icons/icon_chevron_down.svg') ?>" class="sidebar-chevron" alt="">
            </a>
            <div id="submenu-pengaturan" class="sidebar-submenu" style="<?= $isPengaturanActive ? 'display: block;' : 'display: none;' ?>">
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

        <!-- 7. Verifikasi Dokumen -->
        <li class="sidebar-item <?= str_starts_with($currentPath, '/verification') ? 'active' : '' ?>">
            <a href="<?= base_url('/verification') ?>">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" class="sidebar-icon" alt="">
                <span>Verifikasi Dokumen</span>
            </a>
        </li>
    </ul>

</aside>
