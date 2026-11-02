<div id="<?= e($modalId ?? 'defaultModal') ?>" class="modal-overlay">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title"><?= e($modalTitle ?? 'Konfirmasi') ?></h3>
            <button type="button" class="modal-close" onclick="closeModal('<?= e($modalId ?? 'defaultModal') ?>')">&times;</button>
        </div>
        <div class="modal-body">
            <?= $modalBody ?? '' ?>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('<?= e($modalId ?? 'defaultModal') ?>')">Batal</button>
            <?= $modalActions ?? '' ?>
        </div>
    </div>
</div>
