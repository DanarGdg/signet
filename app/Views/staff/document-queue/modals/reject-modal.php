<div id="modal-reject-doc" class="modal-backdrop" style="display: none;">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3>Tolak Dokumen</h3>
            <button type="button" class="btn-close" onclick="closeModal('modal-reject-doc')">&times;</button>
        </div>
        <div class="modal-body">
            <p>Masukkan catatan revisi atau alasan penolakan dokumen yang akan disampaikan kepada mahasiswa.</p>
            <div class="form-group" style="margin-top: 12px;">
                <label for="rejection_reason">Alasan Penolakan / Catatan Revisi <span style="color: red;">*</span></label>
                <textarea id="rejection_reason" name="rejection_reason" rows="4" class="form-control" placeholder="Tuliskan alasan penolakan..." required></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('modal-reject-doc')">Batal</button>
            <button type="button" class="btn btn-danger" style="background: #DC2626; color: white;">Tolak Dokumen</button>
        </div>
    </div>
</div>
