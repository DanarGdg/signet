<?php
/**
 * Component: 6-Digit PIN Input Component
 * Sesuai spesifikasi Figma Node 71:5443 dan kompatibel dengan controller modular.
 * 
 * Props:
 * - $id: string (default 'pinInput')
 * - $name: string (default 'pin')
 * - $label: string|null (default 'PIN Keamanan (6 Digit)')
 * - $required: bool (default true)
 * - $autoFocus: bool (default false)
 * - $showRequirements: bool (default false)
 */
$id = $id ?? 'pinInput';
$name = $name ?? 'pin';
$label = $label ?? 'PIN Keamanan (6 Digit)';
$required = $required ?? true;
$autoFocus = $autoFocus ?? false;
$showRequirements = $showRequirements ?? false;
?>
<div class="pin-input-group pin-input-component" data-pin-input-group data-hidden-id="<?= e($id) ?>" id="group-<?= e($id) ?>">
    <?php if ($label): ?>
    <label class="pin-input-label" for="pin-box-<?= e($id) ?>-0" style="display: block; font-size: 13px; font-weight: 600; color: #0B1F3A; margin-bottom: 8px;">
        <?= e($label) ?> <?= $required ? '<span style="color: #EF4444;">*</span>' : '' ?>
    </label>
    <?php endif; ?>

    <!-- Hidden field with final 6 digits -->
    <input type="hidden" name="<?= e($name) ?>" id="<?= e($id) ?>" value="" class="pin-hidden-value" <?= $required ? 'required' : '' ?>>

    <!-- 6 Input Boxes -->
    <div class="pin-boxes-container pin-boxes-wrapper" style="display: flex; gap: 10px; margin-bottom: 8px;">
        <?php for ($i = 0; $i < 6; $i++): ?>
        <input 
            type="password" 
            inputmode="numeric" 
            pattern="[0-9]*" 
            maxlength="1" 
            class="pin-digit-box pin-digit-cell pin-cell-<?= e($id) ?>" 
            id="pin-box-<?= e($id) ?>-<?= $i ?>"
            data-index="<?= $i ?>"
            autocomplete="off"
            <?= ($i === 0 && $autoFocus) ? 'autofocus' : '' ?>
        >
        <?php endfor; ?>
    </div>

    <?php if ($showRequirements): ?>
    <!-- Security Requirements Checklist (Figma Node 71:5565) -->
    <div class="pin-requirements-list">
        <div class="pin-req-item valid" data-req="length">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" class="req-icon">
                <circle cx="8" cy="8" r="7" fill="#15803D"/>
                <path d="M5 8L7 10L11 6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>6 digit angka</span>
        </div>
        <div class="pin-req-item valid" data-req="complexity">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" class="req-icon">
                <circle cx="8" cy="8" r="7" fill="#15803D"/>
                <path d="M5 8L7 10L11 6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Bukan urutan sederhana seperti 123456</span>
        </div>
        <div class="pin-req-item valid" data-req="unique">
            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" class="req-icon">
                <circle cx="8" cy="8" r="7" fill="#15803D"/>
                <path d="M5 8L7 10L11 6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>Berbeda dari PIN lama</span>
        </div>
    </div>
    <?php endif; ?>
</div>
