<?php
/**
 * Komponen Reusable: Empty State
 * Sesuai Desain Figma Node #21:544
 * 
 * @var string $title
 * @var string $message
 * @var string|null $actionUrl
 * @var string|null $actionText
 * @var string|null $secondaryUrl   (opsional) link sekunder di bawah/samping tombol utama
 * @var string|null $secondaryText
 * @var string|null $emptyTitle     (opsional) judul; fallback ke $title agar pemakaian lama tidak berubah
 */
?>
<div class="empty-state-card" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 8px; padding: 60px 24px; text-align: center; margin-top: 16px;">
    <div style="margin: 0 auto 16px; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; background: #F0F9FC; border-radius: 50%;">
        <img src="<?= asset('assets/icons/empty_state_doc.svg') ?>" alt="" style="width: 32px; height: 32px;">
    </div>
    <h3 style="font-size: 16px; font-weight: 600; color: var(--text-primary); margin-bottom: 8px;">
        <?= e($emptyTitle ?? $title ?? 'Belum ada dokumen yang diproses.') ?>
    </h3>
    <p style="font-size: 13px; color: var(--text-secondary); max-width: 420px; margin: 0 auto 24px; line-height: 1.5;">
        <?= e($message ?? 'Dokumen yang Anda ajukan akan muncul di sini beserta posisinya.') ?>
    </p>
    <?php if ((!empty($actionUrl) && !empty($actionText)) || (!empty($secondaryUrl) && !empty($secondaryText))): ?>
        <div style="display: flex; align-items: center; justify-content: center; gap: 16px; flex-wrap: wrap;">
            <?php if (!empty($actionUrl) && !empty($actionText)): ?>
                <a href="<?= e($actionUrl) ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; font-size: 13px; padding: 8px 16px;">
                    <img src="<?= asset('assets/icons/icon_plus_doc.svg') ?>" alt="" style="width: 14px; height: 14px;">
                    <span><?= e($actionText) ?></span>
                </a>
            <?php endif; ?>
            <?php if (!empty($secondaryUrl) && !empty($secondaryText)): ?>
                <a href="<?= e($secondaryUrl) ?>" style="font-size: 13px; font-weight: 600; color: var(--primary); text-decoration: none;"><?= e($secondaryText) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
