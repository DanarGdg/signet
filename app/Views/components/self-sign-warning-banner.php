<?php
/**
 * Shared Contextual Warning Banner for Tanda Tangan Mandiri (Mahasiswa & Dosen).
 *
 * Expected variables:
 * - bool $isConfigured
 * - bool $isMissingPinOnly
 * - string $contextualSettingsUrl
 */
?>
<div class="selfsign-warning-banner" id="unconfiguredWarningBanner" style="<?= $isConfigured ? 'display: none;' : '' ?>">
    <div class="banner-left">
        <img src="<?= asset('assets/icons/figma_banner_warn.svg?v=2') ?>" alt="" style="width: 18.33px; height: 15.83px; flex-shrink: 0; display: block;">
        <p class="banner-text">
            <?= $isMissingPinOnly
                ? 'Buat PIN keamanan 6 digit terlebih dahulu sebelum menandatangani dokumen.'
                : 'Atur tanda tangan dan PIN Anda terlebih dahulu sebelum menandatangani dokumen.' ?>
        </p>
    </div>
    <a href="<?= $contextualSettingsUrl ?>" class="btn-banner-action">
        <img src="<?= asset('assets/icons/figma_banner_pen.svg?v=2') ?>" alt="" style="width: 13.5px; height: 13.5px; display: block;">
        <span><?= $isMissingPinOnly ? 'Buat PIN' : 'Atur Tanda Tangan' ?></span>
    </a>
</div>
