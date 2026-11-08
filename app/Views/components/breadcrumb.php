<?php
$breadcrumbs = $breadcrumbs ?? [];
$pageTitle = $title ?? 'Beranda';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url('/dashboard') ?>" class="breadcrumb-home">Home</a>
    <?php if (!empty($breadcrumbs)): ?>
        <?php foreach ($breadcrumbs as $crumb): ?>
            <span class="breadcrumb-separator">/</span>
            <?php if (!empty($crumb['url'])): ?>
                <a href="<?= base_url($crumb['url']) ?>" class="breadcrumb-home"><?= e($crumb['label']) ?></a>
            <?php else: ?>
                <span class="breadcrumb-current"><?= e($crumb['label']) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php elseif ($pageTitle !== 'Home' && $pageTitle !== 'Beranda'): ?>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current"><?= e($pageTitle) ?></span>
    <?php else: ?>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Beranda</span>
    <?php endif; ?>
</nav>
