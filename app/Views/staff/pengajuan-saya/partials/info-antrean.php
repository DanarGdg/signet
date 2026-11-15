<?php
/**
 * Banner info antrean (Pengajuan Saya).
 * Berkas: app/Views/staff/pengajuan-saya/partials/info-antrean.php
 * Gaya  : public/css/pengajuan-saya.css (.queue-banner)
 * Opsional: $queueUrl (default /staff/queue/needs-review; samakan dengan tautan lama bila berbeda)
 */
$queueUrl = $queueUrl ?? base_url('/staff/queue/needs-review');
?>
<div class="queue-banner" role="note">
    <div class="queue-banner__body">
        <svg class="queue-banner__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
        </svg>
        <p class="queue-banner__text">
            Di sini Anda memantau dokumen yang Anda ajukan sendiri. Dokumen mahasiswa yang perlu Anda periksa ada di <strong>Antrean Dokumen</strong>.
        </p>
    </div>
    <a href="<?= e($queueUrl) ?>" class="queue-banner__link">
        <span>Buka Antrean</span>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
    </a>
</div>
