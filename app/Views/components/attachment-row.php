<?php
/**
 * Komponen Reusable: Baris Kartu Lampiran Permintaan Dosen
 *
 * Standar visual referensi:
 * - Kontainer putih berbingkai halus (#E2E8F0) sudut membulat (6px)
 * - Badge vertikal 38x44px berwarna per ekstensi + ikon dokumen SVG + label ekstensi kapital:
 *   - PDF       : bg #FFF1F0, color #BA1A1A
 *   - XLSX/XLS  : bg #ECF5EF, color #347554
 *   - DOC/DOCX  : bg #EFF6FF, color #1D4ED8
 *   - Lainnya   : bg #F1F5F9, color #475569
 * - Nama berkas font monospace ('IBM Plex Mono', monospace) + ukuran akurat via format_file_size()
 * - Tombol Unduh berwarna teal (#0C7D9E) dengan ikon unduh SVG
 *
 * @var string      $attachmentName
 * @var int|null    $attachmentSize
 * @var string      $attachmentUrl
 * @var string|null $attachmentExt
 * @var bool        $attachmentOpenInNewTab
 * @var bool        $attachmentDownloadAttr
 * @var string      $attachmentTag
 */

$rowName = (string) ($attachmentName ?? 'Lampiran');
$rawExt = strtolower(trim((string) ($attachmentExt ?? '')));
if ($rawExt === '') {
    $rawExt = strtolower((string) pathinfo($rowName, PATHINFO_EXTENSION));
}

$badgeExt = $rawExt !== '' ? $rawExt : 'file';
$badgeLabel = strtoupper($badgeExt);

if ($badgeExt === 'pdf') {
    $badgeBg = '#FFF1F0';
    $badgeColor = '#BA1A1A';
} elseif ($badgeExt === 'xlsx' || $badgeExt === 'xls') {
    $badgeBg = '#ECF5EF';
    $badgeColor = '#347554';
} elseif ($badgeExt === 'doc' || $badgeExt === 'docx') {
    $badgeBg = '#EFF6FF';
    $badgeColor = '#1D4ED8';
} else {
    $badgeBg = '#F1F5F9';
    $badgeColor = '#475569';
}

$rowSizeBytes = isset($attachmentSize) ? (int) $attachmentSize : 0;
$rowSizeFormatted = format_file_size($rowSizeBytes);
$rowUrl = (string) ($attachmentUrl ?? '#');
$openInNewTab = !empty($attachmentOpenInNewTab);
$useDownloadAttr = !empty($attachmentDownloadAttr);
$wrapperTag = (($attachmentTag ?? 'div') === 'li') ? 'li' : 'div';
?>
<<?= $wrapperTag ?> data-attachment-row="1" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 16px; border: 1px solid #E2E8F0; border-radius: 6px; background: #FFFFFF;">
    <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
        <div data-attachment-badge="<?= e($badgeExt) ?>" style="width: 38px; height: 44px; border-radius: 4px; background: <?= $badgeBg ?>; display: flex; flex-direction: column; align-items: center; justify-content: center; color: <?= $badgeColor ?>; flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                <polyline points="14 2 14 8 20 8"></polyline>
            </svg>
            <span style="font-size: 8px; font-weight: 700; margin-top: 2px; letter-spacing: 0.5px; text-transform: uppercase;"><?= e($badgeLabel) ?></span>
        </div>

        <div style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
            <span style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 500; color: #0B1F3A; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                <?= e($rowName) ?>
            </span>
            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; color: #5B6B82;">
                <?= e($rowSizeFormatted) ?>
            </span>
        </div>
    </div>

    <a href="<?= e($rowUrl) ?>"<?= $useDownloadAttr ? ' download' : '' ?><?= $openInNewTab ? ' target="_blank" rel="noopener"' : '' ?> style="display: inline-flex; align-items: center; gap: 6px; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; color: #0C7D9E; text-decoration: none; padding: 4px 8px; flex-shrink: 0; white-space: nowrap;">
        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M6 9L2.25 5.25L3.3 4.1625L5.25 6.1125V0H6.75V6.1125L8.7 4.1625L9.75 5.25L6 9M1.5 12C1.0875 12 0.734375 11.8531 0.440625 11.5594C0.146875 11.2656 0 10.9125 0 10.5V8.25H1.5V10.5H10.5V8.25H12V10.5C12 10.9125 11.8531 11.2656 11.5594 11.5594C11.2656 11.8531 10.9125 12 10.5 12H1.5V12" fill="#0C7D9E"/>
        </svg>
        <span>Unduh</span>
    </a>
</<?= $wrapperTag ?>>
