<?php
/**
 * Component: Signature Pad
 * Canvas gambar tanda tangan langsung dan tab unggah gambar (Figma Node 67:105 - 67:129)
 * 
 * Props:
 * - $canvasId: string (default 'signatureCanvas')
 * - $inputName: string (default 'signature_data')
 * - $hiddenInputId: string (default 'input-' . $canvasId)
 * - $wrapperClass: string (default '')
 * - $showTabs: bool (default true)
 * - $height: int (default 220)
 */
$canvasId = $canvasId ?? 'signatureCanvas';
$inputName = $inputName ?? ($hiddenInputId ?? 'signature_data');
$hiddenInputId = $hiddenInputId ?? ('input-' . $canvasId);
$showTabs = $showTabs ?? true;
$height = $height ?? 220;
?>
<div class="signature-pad-component <?= e($wrapperClass ?? '') ?>" data-signature-pad>
    <?php if ($showTabs): ?>
    <!-- Tabs: Gambar Langsung & Unggah Gambar (Figma Node 67:105) -->
    <div class="sig-tabs" role="tablist">
        <button type="button" class="sig-tab active" data-tab-target="#tab-draw-<?= e($canvasId) ?>" role="tab" aria-selected="true">
            <svg width="16" height="15" viewBox="0 0 16 15" fill="none" class="sig-tab-icon">
                <path d="M11.6667 1.16667L14 3.5L4.66667 12.8333L0.666672 14L1.83334 10L11.1667 0.666667L11.6667 1.16667Z" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Gambar langsung</span>
        </button>
        <button type="button" class="sig-tab" data-tab-target="#tab-upload-<?= e($canvasId) ?>" role="tab" aria-selected="false">
            <svg width="18" height="14" viewBox="0 0 18 14" fill="none" class="sig-tab-icon">
                <path d="M2.5 12.5H15.5M9 1.5V9.5M9 1.5L5.5 5M9 1.5L12.5 5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Unggah gambar</span>
        </button>
    </div>
    <?php endif; ?>

    <!-- Hidden input to store signature data (base64) -->
    <input type="hidden" name="<?= e($inputName) ?>" id="<?= e($hiddenInputId) ?>" value="">

    <!-- Tab Content 1: Draw Canvas -->
    <div id="tab-draw-<?= e($canvasId) ?>" class="sig-tab-pane active">
        <div class="signature-canvas-wrapper" style="min-height: <?= (int) $height ?>px;">
            <canvas id="<?= e($canvasId) ?>" class="signature-canvas" height="<?= (int) $height ?>" style="height: <?= (int) $height ?>px;"></canvas>
            <div class="signature-baseline-guide pointer-events-none">
                <span class="guide-text">Tanda tangani di sini</span>
            </div>
        </div>

        <div class="signature-pad-footer">
            <p class="signature-note">
                Gunakan mouse, layar sentuh, atau pena digital. Hasil disimpan dengan latar transparan.
            </p>
            <button type="button" class="btn-clear-signature" data-action="clear-canvas" data-target="<?= e($canvasId) ?>" onclick="if (typeof clearSignaturePad === 'function') clearSignaturePad('<?= e($canvasId) ?>', '<?= e($hiddenInputId) ?>');">
                <svg width="16" height="16" viewBox="0 0 20 20" fill="none" style="vertical-align: middle;">
                    <path d="M15.8333 5.83333L14.7917 16.25C14.7358 16.8083 14.2667 17.5 13.7083 17.5H6.29167C5.73333 17.5 5.26417 16.8083 5.20833 16.25L4.16667 5.83333M2.5 5.83333H17.5M12.5 5.83333V3.33333C12.5 2.8731 12.1269 2.5 11.6667 2.5H8.33333C7.8731 2.5 7.5 2.8731 7.5 3.33333V5.83333" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Hapus</span>
            </button>
        </div>
    </div>

    <?php if ($showTabs): ?>
    <!-- Tab Content 2: Upload Image -->
    <div id="tab-upload-<?= e($canvasId) ?>" class="sig-tab-pane" style="display: none;">
        <div class="signature-upload-dropzone" id="dropzone-<?= e($canvasId) ?>">
            <input type="file" id="file-<?= e($canvasId) ?>" accept="image/png, image/jpeg, image/jpg" style="display: none;">
            <div class="upload-icon-box">
                <img src="<?= asset('assets/icons/icon_upload_cloud.svg') ?>" alt="" style="width: 48px; height: 48px;">
            </div>
            <div class="upload-text-box">
                <p class="upload-main-text">Tarik & lepas gambar tanda tangan di sini, atau <button type="button" class="btn-link-upload" onclick="document.getElementById('file-<?= e($canvasId) ?>').click()">Pilih Berkas</button></p>
                <p class="upload-sub-text">Format PNG transparan atau JPG, ukuran maksimal 2 MB.</p>
            </div>
            <div class="upload-preview-container" style="display: none;">
                <img src="" alt="Pratinjau tanda tangan" class="uploaded-signature-preview">
                <button type="button" class="btn-remove-uploaded" title="Hapus gambar">&times;</button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
