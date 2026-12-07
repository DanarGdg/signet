<?php
/**
 * Komponen Reusable: Status Tabs Staff TU
 * Berdasarkan Desain Figma Node #151:133 - #151:147
 * 
 * @var string $currentTab
 * @var array $counts
 * @var string $search
 * @var int|null $typeId
 */

$tabDefs = [
    'needs_review' => [
        'label' => 'Perlu Diperiksa',
        'url'   => base_url('/staff/queue/needs-review'),
        'count' => $counts['needs_review'] ?? 0,
    ],
    'in_progress' => [
        'label' => 'Sedang Berjalan',
        'url'   => base_url('/staff/queue/in-progress'),
        'count' => $counts['in_progress'] ?? 0,
    ],
    'completed' => [
        'label' => 'Selesai',
        'url'   => base_url('/staff/queue/completed'),
        'count' => $counts['completed'] ?? 0,
    ],
    'rejected' => [
        'label' => 'Ditolak',
        'url'   => base_url('/staff/queue/rejected'),
        'count' => $counts['rejected'] ?? 0,
    ],
];
?>
<div class="staff-tabs-container">
    <?php foreach ($tabDefs as $key => $tabItem): ?>
        <?php
            $isActive = ($currentTab === $key);
            $query = [];
            if (!empty($search)) $query['search'] = $search;
            if (!empty($typeId)) $query['type'] = $typeId;
            $linkUrl = $tabItem['url'] . (!empty($query) ? '?' . http_build_query($query) : '');
        ?>
        <a href="<?= $linkUrl ?>" class="staff-tab-item <?= $isActive ? 'active' : '' ?>" data-tab="<?= e($key) ?>">
            <span><?= e($tabItem['label']) ?></span>
            <span class="staff-tab-badge">
                <?= (int) $tabItem['count'] ?>
            </span>
        </a>
    <?php endforeach; ?>
</div>
