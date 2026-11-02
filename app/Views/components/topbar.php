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
        <!-- Notification Bell -->
        <div style="position: relative; cursor: pointer; padding: 6px;">
            <span style="font-size: 20px;">🔔</span>
            <span style="position: absolute; top: 2px; right: 2px; width: 8px; height: 8px; background: var(--danger); border-radius: 50%;"></span>
        </div>

        <!-- User Brief -->
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="text-align: right; display: none; @media(min-width: 768px){display: block;}">
                <div style="font-size: 13px; font-weight: 600; color: var(--text-primary);"><?= e($currentUser['name'] ?? 'Mahasiswa') ?></div>
                <div style="font-size: 11px; color: var(--text-muted);"><?= e($currentUser['nim_nip'] ?? '-') ?></div>
            </div>
            <div style="width: 36px; height: 36px; border-radius: 50%; background: var(--primary-light); color: var(--primary); font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: 14px;">
                <?= strtoupper(substr($currentUser['name'] ?? 'M', 0, 1)) ?>
            </div>
        </div>
    </div>
</header>
