<?php
$breadcrumbs = $breadcrumbs ?? [];
$pageTitle = $title ?? 'Beranda';

$homeUrl = '/dashboard';
$userRole = (string) (\App\Helpers\Session::get('role') ?? '');
if (in_array($userRole, ['dosen', 'verifikator', 'penandatangan'], true)) {
    $homeUrl = '/dosen/beranda';
} elseif ($userRole === 'staff_tu') {
    $homeUrl = '/staff/dashboard';
}

$items = [];
if (!empty($breadcrumbs) && is_array($breadcrumbs)) {
    foreach ($breadcrumbs as $key => $item) {
        if (is_array($item)) {
            $bLabel = (string) ($item['label'] ?? '');
            $bUrl   = !empty($item['url']) ? base_url($item['url']) : null;
        } else {
            $bLabel = is_string($key) ? $key : (string) $item;
            $bUrl   = (is_string($key) && !empty($item)) ? base_url((string) $item) : null;
        }

        $trimmed = trim($bLabel);
        if ($trimmed === '') {
            continue;
        }

        // Jangan menduplikasi "Home" jika item pertama dalam breadcrumbs adalah Home/Beranda (karena link root Home sudah selalu ditampilkan)
        if (empty($items) && (strcasecmp($trimmed, 'home') === 0 || strcasecmp($trimmed, 'beranda') === 0)) {
            continue;
        }

        $items[] = [
            'label' => $bLabel,
            'url'   => $bUrl,
        ];
    }
}
?>
<nav class="breadcrumb" aria-label="Breadcrumb">
    <a href="<?= base_url($homeUrl) ?>" class="breadcrumb-home">Home</a>
    <?php if (!empty($items)): ?>
        <?php foreach ($items as $item): ?>
            <span class="breadcrumb-separator">/</span>
            <?php if (!empty($item['url'])): ?>
                <a href="<?= e($item['url']) ?>" class="breadcrumb-home" style="text-decoration: none;"><?= e($item['label']) ?></a>
            <?php else: ?>
                <span class="breadcrumb-current"><?= e($item['label']) ?></span>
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
