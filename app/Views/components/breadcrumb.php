<?php
$breadcrumbs = $breadcrumbs ?? [];
$pageTitle = $title ?? 'Beranda';
$homeUrl = '/dashboard';
$userRole = (string) (\App\Helpers\Session::get('role') ?? '');
if ($userRole === 'dosen') {
    $homeUrl = '/dosen/beranda';
} elseif ($userRole === 'staff_tu') {
    $homeUrl = '/staff/dashboard';
}
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url($homeUrl) ?>" class="breadcrumb-home">Home</a>
    <?php if (!empty($breadcrumbs) && is_array($breadcrumbs)): ?>
        <?php foreach ($breadcrumbs as $key => $item): 
            if (is_array($item)) {
                $bLabel = $item['label'] ?? '';
                $bUrl   = !empty($item['url']) ? base_url($item['url']) : null;
            } else {
                $bLabel = is_string($key) ? $key : (string) $item;
                $bUrl   = (is_string($key) && !empty($item)) ? $item : null;
            }
        ?>
            <span class="breadcrumb-separator">/</span>
            <?php if (!empty($bUrl)): ?>
                <a href="<?= e($bUrl) ?>" class="breadcrumb-home" style="text-decoration: none;"><?= e($bLabel) ?></a>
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

