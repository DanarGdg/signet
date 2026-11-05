<?php
$user = $user ?? auth_user();
$hasSignature = !empty($user['signature_image']);
?>

<div class="settings-signature-page">
    <!-- Header Title & Subtitle (Figma Node 67:95) -->
    <div class="selfsign-header">
        <div class="selfsign-title-group">
            <h1 class="selfsign-title">Tanda Tangan Saya</h1>
            <p class="selfsign-subtitle">Atur tanda tangan yang dipakai saat Anda menandatangani dokumen sendiri.</p>
        </div>
    </div>
    <div class="selfsign-accent-bar"></div>

    <!-- 2-Column Layout (Figma Node 67:101) -->
    <div class="selfsign-layout-grid">
        <!-- LEFT COLUMN: Canvas Drawing & Upload (Figma Node 67:102) -->
        <div class="selfsign-left-col">
            <div class="selfsign-card">
                <h2 class="selfsign-card-title">Ubah tanda tangan</h2>

                <form id="formSettingsSignature" onsubmit="saveSettingsSignature(event)">
                    <?= csrf_field() ?>

                    <?php 
                    $canvasId = 'settingsSigCanvas';
                    $inputName = 'signature_data';
                    $showTabs = true;
                    include BASE_PATH . '/app/Views/components/signature-pad.php'; 
                    ?>

                    <div style="border-top: 1px solid #DDE3EC; margin: 24px 0 16px 0;"></div>

                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #5B6B82;">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                                <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 7V11M8 5V5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span>Perubahan akan disimpan dan langsung berlaku untuk dokumen baru.</span>
                        </div>
                        <div style="display: flex; gap: 12px;">
                            <a href="<?= base_url('/self-sign') ?>" class="btn btn-outline" style="padding: 10px 20px; border-radius: 4px; border: 1px solid #DDE3EC; background: #fff; cursor: pointer; font-weight: 600; text-decoration: none; color: #5B6B82;">
                                Batal
                            </a>
                            <button type="submit" id="btnSaveSigSetting" class="btn btn-primary" style="padding: 10px 24px; border-radius: 4px; background: #0C7D9E; color: #fff; border: none; cursor: pointer; font-weight: 700;">
                                Simpan Tanda Tangan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- RIGHT COLUMN: Current Signature & Document Preview (Figma Node 67:146) -->
        <div class="selfsign-right-col" style="width: 354px;">
            <!-- Card 1: Tanda Tangan Saat Ini -->
            <div class="selfsign-card">
                <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0 0 16px 0;">Tanda tangan saat ini</h3>
                <div class="configured-signature-box" style="height: 140px; margin-bottom: 14px;">
                    <?php if ($hasSignature): ?>
                    <img id="currentSigPreviewImg" src="<?= asset($user['signature_image']) ?>" alt="Tanda Tangan Aktif" class="configured-signature-img">
                    <?php else: ?>
                    <div style="display: flex; flex-direction: column; align-items: center; color: #94A3B8; font-size: 13px;">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M12 20h9M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                        <span>Belum ada tanda tangan</span>
                    </div>
                    <?php endif; ?>
                </div>
                <div style="display: flex; align-items: flex-start; gap: 8px;">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" style="margin-top: 2px;">
                        <circle cx="8" cy="8" r="7" fill="#15803D"/>
                        <path d="M5 8L7 10L11 6" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <div>
                        <div style="font-size: 13px; font-weight: 600; color: #0B1F3A;">Tersimpan dan terenkripsi</div>
                        <div style="font-size: 12px; color: #5B6B82;">Diperbarui <?= date('j F Y') ?></div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Pratinjau Pada Dokumen (Figma Node 67:159) -->
            <div class="selfsign-card">
                <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0 0 16px 0;">Pratinjau pada dokumen</h3>
                <div style="background: #F8FAFC; border: 1px solid #DDE3EC; border-radius: 6px; padding: 18px; box-sizing: border-box;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 12px;">
                        <div style="background: #E2E8F0; width: 64px; height: 8px; border-radius: 4px;"></div>
                        <div style="background: #E2E8F0; width: 32px; height: 8px; border-radius: 4px;"></div>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 24px;">
                        <div style="background: #E2E8F0; width: 100%; height: 6px; border-radius: 3px;"></div>
                        <div style="background: #E2E8F0; width: 85%; height: 6px; border-radius: 3px;"></div>
                        <div style="background: #E2E8F0; width: 65%; height: 6px; border-radius: 3px;"></div>
                    </div>
                    <!-- Signature Placement on Right Bottom -->
                    <div style="display: flex; justify-content: flex-end;">
                        <div style="border: 1px dashed #9DD3E3; border-radius: 4px; padding: 6px 12px; text-align: center; width: 120px; background: rgba(230, 244, 248, 0.4);">
                            <img id="miniDocSigImg" src="<?= $hasSignature ? asset($user['signature_image']) : asset('assets/icons/icon_sign_badge.svg') ?>" style="max-height: 32px; max-width: 100%; display: block; margin: 0 auto 4px auto;" alt="">
                            <div style="font-size: 10px; font-weight: 700; color: #0B1F3A; text-decoration: underline;"><?= e($user['name'] ?? 'Aulia Rahma') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function saveSettingsSignature(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveSigSetting');
    const signatureData = document.getElementById('input-settingsSigCanvas').value;

    if (!signatureData) {
        alert('Silakan buat goresan tanda tangan atau unggah berkas terlebih dahulu.');
        return;
    }

    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        const res = await fetch('<?= base_url('/settings/signature/save') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ signature_data: signatureData })
        });
        const data = await res.json();
        if (data.status === 'success') {
            alert('Tanda tangan berhasil diperbarui!');
            window.location.reload();
        } else {
            alert(data.message || 'Gagal menyimpan.');
        }
    } catch (err) {
        alert('Terjadi kesalahan: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.innerText = 'Simpan Tanda Tangan';
    }
}
</script>

