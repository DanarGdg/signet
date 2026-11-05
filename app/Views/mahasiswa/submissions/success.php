<?php
/**
 * VIEW: Ajukan Dokumen Sukses
 * Halaman konfirmasi setelah formulir pengajuan dokumen berhasil dikirim.
 *
 * Variables:
 *   $document array — Data lengkap dokumen yang baru diajukan
 */
$code = $document['submission_code'] ?? '-';
$title = $document['title'] ?? '-';
$typeName = $document['document_type_name'] ?? '-';
$routeType = $document['route_type'] ?? 'pejabat';
$createdAt = !empty($document['created_at']) ? date('d M Y, H:i', strtotime($document['created_at'])) . ' WIB' : date('d M Y, H:i') . ' WIB';

$routeLabel = match($routeType) {
    'langsung_dosen' => 'Langsung ke Dosen',
    'tanda_tangan_mandiri' => 'Tanda Tangan Mandiri',
    default => 'Jalur Pejabat / Staf TU',
};

$targetAssignee = $document['assigned_staff_name'] ?? $document['target_signer_name'] ?? 'Admin Prodi';
?>

<div class="submission-success-page" style="padding: 40px 32px; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 80vh;">
    
    <div style="width: 100%; max-width: 640px; background: var(--white); border: 1px solid var(--stroke); border-radius: 8px; box-shadow: var(--shadow-card); padding: 40px 36px; text-align: center;">
        
        <!-- Success Icon -->
        <div style="width: 72px; height: 72px; background: #DCFCE7; border-radius: 9999px; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none">
                <path d="M5 13L9 17L19 7" stroke="#16A34A" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>

        <h1 style="font-size: 24px; font-weight: 700; color: var(--text-primary); margin: 0 0 8px;">
            Pengajuan Dokumen Berhasil!
        </h1>
        <p style="font-size: 14px; color: var(--text-secondary); margin: 0 0 28px; line-height: 1.5;">
            Dokumen Anda telah masuk ke sistem dan siap diproses oleh pemeriksa sesuai alur yang ditentukan.
        </p>

        <!-- Tracking Number Card -->
        <div style="background: #F8FAFC; border: 1px dashed #93C5FD; border-radius: 6px; padding: 16px 20px; margin-bottom: 28px; display: flex; align-items: center; justify-content: space-between;">
            <div style="text-align: left;">
                <span style="font-size: 12px; color: var(--text-secondary); display: block; margin-bottom: 2px;">Kode Pelacakan Pengajuan:</span>
                <span id="trackingCodeText" style="font-family: 'IBM Plex Mono', monospace; font-size: 18px; font-weight: 700; color: var(--primary);">
                    <?= e($code) ?>
                </span>
            </div>
            <button type="button" onclick="copyTrackingCode()" id="copyBtn"
                    style="padding: 6px 14px; background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; font-size: 12px; font-weight: 600; color: var(--primary); cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                </svg>
                <span id="copyBtnText">Salin Kode</span>
            </button>
        </div>

        <!-- Detail Ringkasan Dokumen -->
        <div style="border: 1px solid var(--stroke); border-radius: 6px; padding: 20px; text-align: left; margin-bottom: 32px; background: var(--white);">
            <h3 style="font-size: 14px; font-weight: 700; color: var(--text-primary); margin: 0 0 14px; padding-bottom: 8px; border-bottom: 1px solid var(--stroke);">
                Ringkasan Berkas
            </h3>
            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 13px;">
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Perihal Dokumen:</span>
                    <span style="font-weight: 600; color: var(--text-primary); max-width: 60%; text-align: right;"><?= e($title) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Jenis Dokumen:</span>
                    <span style="font-weight: 500; color: var(--text-primary);"><?= e($typeName) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Jalur Alur:</span>
                    <span style="font-weight: 600; color: var(--primary);"><?= e($routeLabel) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Tujuan Pemeriksa:</span>
                    <span style="font-weight: 500; color: var(--text-primary);"><?= e($targetAssignee) ?></span>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span style="color: var(--text-secondary);">Waktu Pengajuan:</span>
                    <span style="font-weight: 400; color: var(--text-secondary);"><?= e($createdAt) ?></span>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <a href="<?= base_url('/my-documents/in-progress') ?>" class="btn btn-primary"
               style="padding: 12px 24px; font-size: 14px; font-weight: 600; border-radius: 4px; display: inline-flex; align-items: center; gap: 8px;">
                <span>Pantau Dokumen Saya</span>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
            <a href="<?= base_url('/submissions/create') ?>"
               style="padding: 12px 20px; background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; font-size: 14px; font-weight: 600; color: var(--text-primary); text-decoration: none; display: inline-flex; align-items: center;">
                Ajukan Dokumen Lain
            </a>
            <a href="<?= base_url('/dashboard') ?>"
               style="padding: 12px 20px; background: transparent; border: none; font-size: 14px; font-weight: 500; color: var(--text-secondary); text-decoration: none; display: inline-flex; align-items: center;">
                Kembali ke Beranda
            </a>
        </div>

    </div>

</div>

<script>
function copyTrackingCode() {
    const code = document.getElementById('trackingCodeText').innerText.trim();
    navigator.clipboard.writeText(code).then(() => {
        const btnText = document.getElementById('copyBtnText');
        const orig = btnText.innerText;
        btnText.innerText = 'Tersalin!';
        setTimeout(() => {
            btnText.innerText = orig;
        }, 2000);
    });
}
</script>

