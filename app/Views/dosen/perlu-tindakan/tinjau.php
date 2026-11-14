<?php
/**
 * Placeholder: detail dokumen untuk ditinjau (Perlu Tindakan).
 * Berkas: app/Views/dosen/perlu-tindakan/tinjau.php
 * TODO: Halaman detail tinjau dikerjakan pada frame lain.
 */
$documentId = (int) ($documentId ?? 0);
?>
<div class="dosen-page-header">
    <div class="dosen-page-header-text">
        <h1 class="dosen-page-title">Tinjau Dokumen</h1>
        <p class="dosen-page-subtitle">Nomor dokumen internal: <?= $documentId ?></p>
        <div class="dosen-accent-line"></div>
    </div>
</div>

<div class="dosen-empty-container">
    <div class="dosen-empty-icon-wrapper">
        <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" class="dosen-empty-icon" alt="">
    </div>
    <div class="dosen-empty-title">Detail dokumen akan ditampilkan di sini.</div>
    <div class="dosen-badge-todo">
        <span>TODO: Halaman tinjau dokumen</span>
    </div>
</div>
