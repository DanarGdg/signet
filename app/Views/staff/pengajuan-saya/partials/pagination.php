<?php
/**
 * Footer paginasi server-side bersama untuk modul Staff TU
 * (Pengajuan Saya, Buku Besar Arsip, dan Katalog Templat).
 */
$documents      = $documents ?? [];
$itemCount      = isset($itemCount) ? (int) $itemCount : count($documents);
$filteredCount  = $filteredCount ?? ($totalCount ?? $itemCount);
$currentPage    = max(1, (int) ($currentPage ?? 1));
$totalPages     = max(1, (int) ($totalPages ?? 1));
$currentSearch  = (string) ($currentSearch ?? '');
$currentOwner   = (string) ($currentOwner ?? 'all');
$paginationPath = (string) ($paginationPath ?? '/staff/pengajuan-saya/dalam-proses');
$queryParams    = $queryParams ?? null;
$itemLabel      = (string) ($itemLabel ?? 'dokumen');
$wrapperStyle   = (string) ($wrapperStyle ?? 'margin-top: 16px; padding-top: 16px; border-top: 1px solid #F1F5F9; display: flex; justify-content: space-between; align-items: center; font-size: 14px; color: var(--text-secondary, #64748B); flex-wrap: wrap; gap: 12px;');

$buildPageUrl = static function (int $page) use ($paginationPath, $currentSearch, $currentOwner, $queryParams): string {
    if (is_array($queryParams)) {
        $params = array_filter($queryParams, static fn($v): bool => $v !== null && $v !== '');
        $params['page'] = $page;
        return base_url($paginationPath . '?' . http_build_query($params));
    }
    $params = ['page' => $page];
    if ($currentSearch !== '') {
        $params['search'] = $currentSearch;
    }
    if ($currentOwner !== '' && $currentOwner !== 'all') {
        $params['atas_nama'] = $currentOwner;
    }
    return base_url($paginationPath . '?' . http_build_query($params));
};
$btnStyle       = 'padding: 6px 12px; font-size: 14px; background: var(--white, #FFFFFF); border: 1px solid var(--stroke, #DDE3EC); border-radius: 4px; color: #475569;';
$btnLinkStyle   = $btnStyle . ' text-decoration: none;';
$btnActiveStyle = 'padding: 6px 12px; font-size: 14px; background: #0C7D9E; color: #FFFFFF; border-radius: 4px; font-weight: 600; border: 1px solid #0C7D9E;';
?>
<div class="staff-pagination-bar" style="<?= $wrapperStyle ?>">
    <div class="staff-pagination-info">Menampilkan <?= $itemCount ?> dari <?= (int) $filteredCount ?> <?= e($itemLabel) ?></div>
    <div class="staff-pagination-controls" style="display: flex; gap: 4px; align-items: center;">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e($buildPageUrl($currentPage - 1)) ?>" class="btn staff-page-btn" style="<?= $btnLinkStyle ?>" aria-label="Halaman sebelumnya">&larr;</a>
        <?php else: ?>
            <button type="button" class="btn staff-page-btn" style="<?= $btnStyle ?> opacity: 0.6; cursor: default;" disabled aria-label="Halaman sebelumnya">&larr;</button>
        <?php endif; ?>

        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <?php if ($p === $currentPage): ?>
                <span class="btn btn-primary staff-page-btn active" style="<?= $btnActiveStyle ?>" aria-current="page"><?= $p ?></span>
            <?php elseif ($p <= 2 || $p >= $totalPages - 1 || abs($p - $currentPage) <= 1): ?>
                <a href="<?= e($buildPageUrl($p)) ?>" class="btn staff-page-btn" style="<?= $btnLinkStyle ?>"><?= $p ?></a>
            <?php elseif ($p === 3 && $currentPage > 4): ?>
                <span style="padding: 6px 8px; font-size: 14px;">...</span>
            <?php elseif ($p === $totalPages - 2 && $currentPage < $totalPages - 3): ?>
                <span style="padding: 6px 8px; font-size: 14px;">...</span>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e($buildPageUrl($currentPage + 1)) ?>" class="btn staff-page-btn" style="<?= $btnLinkStyle ?>" aria-label="Halaman berikutnya">&rarr;</a>
        <?php else: ?>
            <button type="button" class="btn staff-page-btn" style="<?= $btnStyle ?> opacity: 0.6; cursor: default;" disabled aria-label="Halaman berikutnya">&rarr;</button>
        <?php endif; ?>
    </div>
</div>
