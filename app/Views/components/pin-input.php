<?php
/**
 * Component: 6-Digit PIN Input
 * Sesuai spesifikasi Figma Node 71:5443 (Buat PIN Pertama Kali & Konfirmasi PIN)
 * 
 * Props:
 * - $id: string (default 'pinInput')
 * - $name: string (default 'pin')
 * - $label: string|null (default 'PIN BARU')
 * - $autoFocus: bool (default false)
 * - $showRequirements: bool (default false)
 */
$id = $id ?? 'pinInput';
$name = $name ?? 'pin';
$label = $label ?? 'PIN BARU';
$autoFocus = $autoFocus ?? false;
$showRequirements = $showRequirements ?? false;
?>
<div class="pin-input-group" data-pin-input-group id="group-<?= e($id) ?>">
    <?php if ($label): ?>
    <label class="pin-input-label" for="pin-box-<?= e($id) ?>-0">
        <?= e($label) ?>
    </label>
    <?php endif; ?>

    <!-- Hidden field with final 6 digits -->
    <input type="hidden" name="<?= e($name) ?>" id="<?= e($id) ?>" value="" class="pin-hidden-value">

    <!-- 6 Input Boxes (56x56px, rounded 8px) -->
    <div class="pin-boxes-container">
        <?php for ($i = 0; $i < 6; $i++): ?>
        <input 
            type="password" 
            inputmode="numeric" 
            pattern="[0-9]*" 
            maxlength="1" 
            class="pin-digit-box" 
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

