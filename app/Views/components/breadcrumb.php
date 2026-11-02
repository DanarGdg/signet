<?php
$pageTitle = $title ?? 'Beranda';
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url('/dashboard') ?>">Beranda</a>
    <?php if ($pageTitle !== 'Beranda'): ?>
        <span class="breadcrumb-separator">/</span>
        <span class="breadcrumb-current"><?= e($pageTitle) ?></span>
    <?php endif; ?>
</nav>
