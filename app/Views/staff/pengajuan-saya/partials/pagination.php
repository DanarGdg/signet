<?php
/**
 * Footer paginasi server-side untuk modul Pengajuan Saya Staff TU.
 * Mempertahankan parameter filter `search` dan `atas_nama`.
 */
$documents      = $documents ?? [];
$filteredCount  = $filteredCount ?? ($totalCount ?? count($documents));
$currentPage    = max(1, (int) ($currentPage ?? 1));
$totalPages     = max(1, (int) ($totalPages ?? 1));
$currentSearch  = (string) ($currentSearch ?? '');
$currentOwner   = (string) ($currentOwner ?? 'all');
$paginationPath = (string) ($paginationPath ?? '/staff/pengajuan-saya/dalam-proses');

$buildPageUrl = static function (int $page) use ($paginationPath, $currentSearch, $currentOwner): string {
    $params = ['page' => $page];
    if ($currentSearch !== '') {
        $params['search'] = $currentSearch;
    }
    if ($currentOwner !== '' && $currentOwner !== 'all') {
        $params['atas_nama'] = $currentOwner;
    }
    return base_url($paginationPath . '?' . http_build_query($params));
};
$btnStyle       = 'padding: 6px 12px; font-size: 14px; background: var(--white); border: 1px solid var(--stroke);';
$btnLinkStyle   = $btnStyle . ' text-decoration: none;';
$btnActiveStyle = 'padding: 6px 12px; font-size: 14px;';
?>
<div style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 16px; color: var(--text-secondary); flex-wrap: wrap; gap: 12px;">
    <div>Menampilkan <?= count($documents) ?> dari <?= (int) $filteredCount ?> dokumen</div>
    <div style="display: flex; gap: 4px; align-items: center;">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e($buildPageUrl($currentPage - 1)) ?>" class="btn" style="<?= $btnLinkStyle ?>" aria-label="Halaman sebelumnya">&larr;</a>
        <?php else: ?>
            <button type="button" class="btn" style="<?= $btnStyle ?>" disabled aria-label="Halaman sebelumnya">&larr;</button>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $currentPage): ?>
                <span class="btn btn-primary" style="<?= $btnActiveStyle ?>" aria-current="page"><?= $p ?></span>
            <?php elseif ($p <= 2 || $p >= $totalPages - 1 || abs($p - $currentPage) <= 1): ?>
                <a href="<?= e($buildPageUrl($p)) ?>" class="btn" style="<?= $btnLinkStyle ?>"><?= $p ?></a>
            <?php elseif ($p === 3 && $currentPage > 4): ?>
                <span style="padding: 6px 8px; font-size: 14px;">...</span>
            <?php elseif ($p === $totalPages - 2 && $currentPage < $totalPages - 3): ?>
                <span style="padding: 6px 8px; font-size: 14px;">...</span>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e($buildPageUrl($currentPage + 1)) ?>" class="btn" style="<?= $btnLinkStyle ?>" aria-label="Halaman berikutnya">&rarr;</a>
        <?php else: ?>
            <button type="button" class="btn" style="<?= $btnStyle ?>" disabled aria-label="Halaman berikutnya">&rarr;</button>
        <?php endif; ?>
    </div>
</div>
