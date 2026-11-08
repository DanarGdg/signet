<?php
/**
 * Reusable Signature Pad Component
 *
 * Parameter opsional:
 * - $canvasId: string (default 'signature-canvas')
 * - $hiddenInputId: string (default 'signature_data')
 * - $height: int (default 220)
 */
$canvasId = $canvasId ?? 'signature-canvas';
$hiddenInputId = $hiddenInputId ?? 'signature_data';
$height = $height ?? 220;
?>
<div class="signature-pad-component" style="width: 100%;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <span style="font-size: 13px; font-weight: 600; color: #0B1F3A;">Bubuhkan tanda tangan pada kotak kanvas di bawah:</span>
        <button type="button" onclick="clearSignaturePad('<?= e($canvasId) ?>', '<?= e($hiddenInputId) ?>')" class="btn" style="padding: 5px 12px; font-size: 12px; font-weight: 600; border: 1px solid #DDE3EC; background: #F8FAFC; color: #5B6B82; border-radius: 4px; cursor: pointer;">
            Bersihkan Kanvas
        </button>
    </div>
    <div style="position: relative; border: 2px dashed #0C7D9E; background: #FFFFFF; border-radius: 8px; overflow: hidden; touch-action: none;">
        <canvas id="<?= e($canvasId) ?>" height="<?= (int) $height ?>" style="width: 100%; height: <?= (int) $height ?>px; display: block; cursor: crosshair;"></canvas>
        <div style="position: absolute; bottom: 35px; left: 40px; right: 40px; height: 1px; border-bottom: 1px dashed #CBD5E1; pointer-events: none; display: flex; justify-content: flex-end;">
            <span style="font-size: 11px; color: #94A3B8; background: #FFF; padding: 0 6px; margin-top: -8px;">Garis Dasar Tanda Tangan</span>
        </div>
    </div>
    <input type="hidden" name="<?= e($hiddenInputId) ?>" id="<?= e($hiddenInputId) ?>" value="">
</div>
