<?php
$pageTitle = $title ?? 'Beranda';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url('/dashboard') ?>" class="breadcrumb-home">Home</a>
    <?php if ($pageTitle !== 'Home' && $pageTitle !== 'Beranda'): ?>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current"><?= e($pageTitle) ?></span>
    <?php else: ?>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current">Beranda</span>
    <?php endif; ?>
</nav>
