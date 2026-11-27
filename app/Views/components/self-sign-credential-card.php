<?php
/**
 * Shared "Tanda Tangan Saya" Credential Card for Tanda Tangan Mandiri (Mahasiswa & Dosen).
 *
 * Expected variables:
 * - bool $hasSignatureSpecimen
 * - bool $hasPinConfigured
 * - string $sigImgSrc
 * - string $signatureSettingsUrl
 * - string $pinSettingsUrl
 */
?>
<div class="selfsign-card" id="cardTandaTanganSaya" style="padding: 24px; display: flex; flex-direction: column; gap: 12px;">
    <h2 class="selfsign-card-title" style="margin: 0;">Tanda Tangan Saya</h2>

    <!-- Unconfigured State -->
    <div id="unconfiguredSignatureSection" style="<?= $hasSignatureSpecimen ? 'display: none;' : 'display: flex; flex-direction: column; gap: 12px;' ?>">
        <div class="empty-signature-placeholder" style="background: #EEF8FC; border: 1px dashed #A3BECF; border-radius: 8px; height: 120px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; margin: 0;">
            <img src="<?= asset('assets/icons/figma_empty_sig.svg?v=2') ?>" alt="" style="width: 48px; height: 48px; display: block;">
            <p class="placeholder-text" style="font-size: 14px; font-weight: 500; color: #5E6D8C; margin: 0;">Belum ada tanda tangan</p>
        </div>

        <a href="<?= $signatureSettingsUrl ?>" class="btn-atur-sekarang" style="background: #0C7D9E; color: #FFFFFF; font-size: 14px; font-weight: 700; padding: 10px 20px; border-radius: 4px; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; width: 100%; box-sizing: border-box;">
            <img src="<?= asset('assets/icons/figma_pen_action.svg?v=2') ?>" alt="" style="width: 15px; height: 14px; display: block;">
            <span>Atur Sekarang</span>
        </a>
    </div>

    <!-- Configured State -->
    <div id="configuredSignatureSection" style="<?= $hasSignatureSpecimen ? 'display: flex; flex-direction: column; gap: 12px;' : 'display: none;' ?>">
        <div class="configured-signature-box" style="background: #F8FAFC; border: 1px dashed #9DD3E3; border-radius: 8px; height: 124px; margin: 0; position: relative; display: flex; align-items: center; justify-content: center;">
            <?php if ($hasSignatureSpecimen): ?>
            <img id="configuredSignatureImg"
                 src="<?= e($sigImgSrc) ?>"
                 alt="Spesimen Tanda Tangan"
                 class="configured-signature-img"
                 style="width: 180px; height: 56px; object-fit: contain; display: block;">
            <?php endif; ?>
        </div>

        <div style="display: flex; flex-direction: column; gap: 8px; width: 100%;">
            <a href="<?= $signatureSettingsUrl ?>" class="btn-atur-sekarang" style="margin: 0;">
                <img src="<?= asset('assets/icons/figma_pen_edit_white.svg?v=2') ?>" alt="" style="width: 13.5px; height: 13.5px; display: block;">
                <span>Ubah Tanda Tangan</span>
            </a>

            <a href="<?= $pinSettingsUrl ?>" class="btn-ubah-pin" style="margin: 0;">
                <img src="<?= asset('assets/icons/figma_key_pin.svg?v=2') ?>" alt="" style="width: 17.25px; height: 9px; display: block;">
                <span><?= $hasPinConfigured ? 'Ubah PIN' : 'Buat PIN' ?></span>
            </a>
        </div>
    </div>
</div>
