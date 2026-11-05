<?php
$pageTitle = $title ?? 'Beranda';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url('/dashboard') ?>" class="breadcrumb-home">Home</a>
    <?php if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
        <?php foreach ($breadcrumbs as $bLabel => $bUrl): ?>
            <span class="breadcrumb-separator">/</span>
            <?php if (!empty($bUrl)): ?>
                <a href="<?= e($bUrl) ?>" style="color: var(--primary); text-decoration: none;"><?= e($bLabel) ?></a>
            <?php else: ?>
                <span class="breadcrumb-current"><?= e($bLabel) ?></span>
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

