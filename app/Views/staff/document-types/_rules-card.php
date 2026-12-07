<?php
$editableRulesText = $editableRulesText ?? '';
$restrictedRulesText = $restrictedRulesText ?? '';
$formatRulesText = $formatRulesText ?? '';
$templateMarkersText = $templateMarkersText ?? '';
$markersSubtext = $markersSubtext ?? 'Pisahkan penanda dengan koma atau baris baru. Ditampilkan di halaman pengajuan mahasiswa.';
?>
<!-- Card 4: Aturan Template & Penanda -->
<div class="form-section-card" style="margin-bottom: 0;">
    <h2 class="form-section-title">Aturan Template &amp; Penanda</h2>

    <div class="form-field-group">
        <label class="form-field-label" for="input-editable-rules">BOLEH DIUBAH</label>
        <textarea name="editable_rules" id="input-editable-rules" rows="3" placeholder="Satu poin per baris, contoh:&#10;Nama, NIM, dan program studi&#10;Tanggal surat" class="form-control-signet" style="resize: vertical;"><?= e($editableRulesText) ?></textarea>
        <div class="form-field-subtext">Tuliskan satu poin aturan per baris.</div>
    </div>

    <div class="form-field-group">
        <label class="form-field-label" for="input-restricted-rules">JANGAN DIUBAH</label>
        <textarea name="restricted_rules" id="input-restricted-rules" rows="3" placeholder="Satu poin per baris, contoh:&#10;Kop surat resmi dan logo&#10;Blok tanda tangan pejabat" class="form-control-signet" style="resize: vertical;"><?= e($restrictedRulesText) ?></textarea>
        <div class="form-field-subtext">Bagian yang wajib dipertahankan mahasiswa.</div>
    </div>

    <div class="form-field-group">
        <label class="form-field-label" for="input-format-rules">FORMAT</label>
        <textarea name="format_rules" id="input-format-rules" rows="2" placeholder="Satu poin per baris, contoh:&#10;Times New Roman 12 • Kertas A4&#10;Simpan sebagai PDF maksimal 5 MB" class="form-control-signet" style="resize: vertical;"><?= e($formatRulesText) ?></textarea>
    </div>

    <div class="form-field-group" style="margin-bottom: 0;">
        <label class="form-field-label" for="input-template-markers">PENANDA TEMPLATE</label>
        <textarea name="template_markers" id="input-template-markers" rows="2" placeholder="Contoh: {{nomor_surat}}, {{ttd_1}}, {{ttd_2}}, {{qr_verifikasi}} (atau {{ttd}} untuk langsung ke dosen)" class="form-control-signet" style="resize: vertical; font-family: 'IBM Plex Mono', monospace; font-size: 13px;"><?= e($templateMarkersText) ?></textarea>
        <div class="form-field-subtext"><?= e($markersSubtext) ?></div>
    </div>
</div>
