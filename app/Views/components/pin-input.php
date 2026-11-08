<?php
/**
 * Reusable 6-Digit Masked PIN Input Component
 *
 * Parameter:
 * - $name: string (default 'pin')
 * - $id: string (default 'pin')
 * - $label: string|null
 * - $required: bool (default true)
 */
$name = $name ?? 'pin';
$id = $id ?? 'pin';
$label = $label ?? 'PIN Keamanan (6 Digit)';
$required = $required ?? true;
?>
<div class="pin-input-component" data-hidden-id="<?= e($id) ?>">
    <?php if ($label): ?>
    <label style="display: block; font-size: 13px; font-weight: 600; color: #0B1F3A; margin-bottom: 8px;">
        <?= e($label) ?> <?= $required ? '<span style="color: #EF4444;">*</span>' : '' ?>
    </label>
    <?php endif; ?>
    <div class="pin-boxes-wrapper" style="display: flex; gap: 10px; margin-bottom: 8px;">
        <?php for ($i = 0; $i < 6; $i++): ?>
        <input 
            type="password" 
            class="pin-digit-cell pin-cell-<?= e($id) ?>" 
            data-index="<?= $i ?>" 
            maxlength="1" 
            inputmode="numeric" 
            pattern="[0-9]" 
            style="width: 46px; height: 50px; text-align: center; font-size: 20px; font-weight: 700; border: 1.5px solid #CBD5E1; border-radius: 8px; font-family: monospace; transition: all 0.2s;"
        >
        <?php endfor; ?>
    </div>
    <input type="hidden" name="<?= e($name) ?>" id="<?= e($id) ?>" value="" <?= $required ? 'required' : '' ?>>
</div>
