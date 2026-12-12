<?php
/**
 * Partial pagination nyata untuk 4 halaman Dokumen Saya Mahasiswa.
 *
 * @var array{page: int, per_page: int, total: int, total_pages: int, start: int, end: int} $pagination
 * @var string $paginationBasePath
 * @var array<string, mixed> $paginationQuery
 */
$pagination = $pagination ?? [
    'page'        => 1,
    'per_page'    => 10,
    'total'       => count($documents ?? []),
    'total_pages' => 1,
    'start'       => count($documents ?? []) > 0 ? 1 : 0,
    'end'         => count($documents ?? []),
];
$pgPage       = max(1, (int) ($pagination['page'] ?? 1));
$pgTotal      = max(0, (int) ($pagination['total'] ?? 0));
$pgTotalPages = max(1, (int) ($pagination['total_pages'] ?? 1));
$pgStart      = max(0, (int) ($pagination['start'] ?? 0));
$pgEnd        = max(0, (int) ($pagination['end'] ?? 0));
$pgBasePath   = $paginationBasePath ?? '/my-documents/in-progress';
$pgQuery      = array_filter($paginationQuery ?? [], static fn($v): bool => $v !== null && $v !== '');

$buildPageUrl = static function (int $targetPage) use ($pgBasePath, $pgQuery): string {
    $params = $pgQuery;
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    } else {
        unset($params['page']);
    }
    return base_url($pgBasePath . (!empty($params) ? '?' . http_build_query($params) : ''));
};

$windowStart = max(1, $pgPage - 2);
$windowEnd   = min($pgTotalPages, $windowStart + 4);
$windowStart = max(1, $windowEnd - 4);
?>
<div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 16px; color: var(--text-secondary); flex-wrap: wrap; gap: 12px;">
    <div>
        <?php if ($pgTotal === 0): ?>
            Menampilkan 0 dari 0 dokumen
        <?php elseif ($pgTotalPages <= 1): ?>
            Menampilkan <?= $pgTotal ?> dari <?= $pgTotal ?> dokumen
        <?php else: ?>
            Menampilkan <?= $pgStart ?>–<?= $pgEnd ?> dari <?= $pgTotal ?> dokumen
        <?php endif; ?>
    </div>
    <div style="display: flex; gap: 4px; align-items: center;">
        <?php if ($pgPage > 1): ?>
            <a href="<?= e($buildPageUrl($pgPage - 1)) ?>" class="btn" aria-label="Halaman sebelumnya"
               style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke); color: #0B1F3A; text-decoration: none;">&larr;</a>
        <?php else: ?>
            <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
        <?php endif; ?>

        <?php for ($p = $windowStart; $p <= $windowEnd; $p++): ?>
            <?php if ($p === $pgPage): ?>
                <span class="btn btn-primary" aria-current="page" style="padding: 6px 12px; font-size: 14px;"><?= $p ?></span>
            <?php else: ?>
                <a href="<?= e($buildPageUrl($p)) ?>" class="btn"
                   style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke); color: #0B1F3A; text-decoration: none;"><?= $p ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($pgPage < $pgTotalPages): ?>
            <a href="<?= e($buildPageUrl($pgPage + 1)) ?>" class="btn" aria-label="Halaman berikutnya"
               style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke); color: #0B1F3A; text-decoration: none;">&rarr;</a>
        <?php else: ?>
            <button type="button" class="btn" style="padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
        <?php endif; ?>
    </div>
</div>
