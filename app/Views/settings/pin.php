<?php
$user = $user ?? auth_user();
$hasPin = !empty($user['pin_hash']);
?>

<div class="settings-pin-page">
    <!-- Header Title & Subtitle (Figma Node 71:5536) -->
    <div class="selfsign-header">
        <div class="selfsign-title-group">
            <h1 class="selfsign-title">Keamanan PIN</h1>
            <p class="selfsign-subtitle">PIN dipakai untuk mengesahkan setiap tanda tangan dan perubahan pengaturan Anda.</p>
        </div>
    </div>
    <div class="selfsign-accent-bar"></div>

    <!-- 2-Column Layout (Figma Node 71:5542) -->
    <div class="selfsign-layout-grid">
        <!-- LEFT COLUMN: PIN Creation Form (Figma Node 71:5543) -->
        <div class="selfsign-left-col" style="max-width: 720px;">
            <div class="selfsign-card">
                <div style="border-bottom: 1px solid #DDE3EC; padding-bottom: 16px; margin-bottom: 24px;">
                    <h2 class="selfsign-card-title" style="margin: 0 0 4px 0;">Buat PIN baru</h2>
                    <p style="font-size: 13px; color: #5B6B82; margin: 0;">
                        Pastikan PIN baru Anda memenuhi standar keamanan institusi
                    </p>
                </div>

                <form id="formSettingsPin" onsubmit="saveSettingsPin(event)" style="display: flex; flex-direction: column; gap: 24px;">
                    <?= csrf_field() ?>

                    <div>
                        <?php 
                        $id = 'settingsNewPin';
                        $name = 'pin';
                        $label = 'PIN BARU';
                        $showRequirements = true;
                        $autoFocus = true;
                        include BASE_PATH . '/app/Views/components/pin-input.php'; 
                        ?>
                    </div>

                    <div>
                        <?php 
                        $id = 'settingsConfirmPin';
                        $name = 'pin_confirmation';
                        $label = 'KONFIRMASI PIN';
                        $showRequirements = false;
                        include BASE_PATH . '/app/Views/components/pin-input.php'; 
                        ?>
                    </div>

                    <div id="pinSettingsAlert" style="display: none; padding: 12px; border-radius: 6px; font-size: 14px;"></div>

                    <div style="border-top: 1px solid #DDE3EC; padding-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                        <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #5B6B82;">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                                <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
                                <path d="M8 7V11M8 5V5.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span>Gunakan kombinasi angka yang tidak mudah ditebak orang lain.</span>
                        </div>
                        <div style="display: flex; gap: 12px;">
                            <a href="<?= base_url('/self-sign') ?>" class="btn btn-outline" style="padding: 10px 20px; border-radius: 4px; border: 1px solid #DDE3EC; background: #fff; cursor: pointer; font-weight: 600; text-decoration: none; color: #5B6B82;">
                                Batal
                            </a>
                            <button type="submit" id="btnSavePinSetting" class="btn btn-primary" style="padding: 10px 24px; border-radius: 4px; background: #0C7D9E; color: #fff; border: none; cursor: pointer; font-weight: 700;">
                                Simpan PIN Baru
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- RIGHT COLUMN: Security Status & Recommendations (Figma Node 71:5609) -->
        <div class="selfsign-right-col" style="width: 354px;">
            <!-- Card 1: Status Keamanan (Figma Node 71:5610) -->
            <div class="selfsign-card">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                    <svg width="16" height="18" viewBox="0 0 18 18" fill="none">
                        <rect x="3" y="8" width="12" height="8" rx="2" stroke="#064559" stroke-width="1.5"/>
                        <path d="M5.5 8V5.5C5.5 3.567 7.067 2 9 2C10.933 2 12.5 3.567 12.5 5.5V8" stroke="#064559" stroke-width="1.5"/>
                    </svg>
                    <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Status Keamanan</h3>
                </div>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #DDE3EC; padding-bottom: 12px;">
                        <span style="font-size: 14px; color: #5B6B82;">PIN</span>
                        <?php if ($hasPin): ?>
                        <span style="background: #DCFCE7; color: #15803D; font-size: 12px; font-weight: 700; padding: 2px 8px; border-radius: 4px;">Aktif</span>
                        <?php else: ?>
                        <span class="status-badge-orange">Belum dibuat</span>
                        <?php endif; ?>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 14px; color: #5B6B82;">Terakhir diubah</span>
                        <span style="font-size: 14px; font-family: 'IBM Plex Mono', monospace; color: #0B1F3A; font-weight: 600;">
                            <?= $hasPin ? date('d M Y') : '—' ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Saran PIN yang aman (Figma Node 71:5625) -->
            <div class="selfsign-card">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                        <path d="M9 1L11.47 6.01L17 6.81L13 10.71L13.94 16.21L9 13.61L4.06 16.21L5 10.71L1 6.81L6.53 6.01L9 1Z" stroke="#064559" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <h3 style="font-size: 16px; font-weight: 700; color: #064559; margin: 0;">Saran PIN yang aman</h3>
                </div>
                <div class="ketentuan-list">
                    <div class="ketentuan-item">
                        <span style="color: #0C7D9E; font-weight: 700;">•</span>
                        <span>Hindari tanggal lahir atau tahun angkatan Anda.</span>
                    </div>
                    <div class="ketentuan-item">
                        <span style="color: #0C7D9E; font-weight: 700;">•</span>
                        <span>Jangan gunakan deretan angka berulang seperti 111111 atau 123456.</span>
                    </div>
                    <div class="ketentuan-item">
                        <span style="color: #0C7D9E; font-weight: 700;">•</span>
                        <span>Jangan membagikan PIN ini kepada rekan atau pihak lain mana pun.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
async function saveSettingsPin(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSavePinSetting');
    const alertBox = document.getElementById('pinSettingsAlert');
    alertBox.style.display = 'none';

    const pin = document.getElementById('settingsNewPin').value;
    const pinConfirm = document.getElementById('settingsConfirmPin').value;

    if (!pin || pin.length !== 6 || !/^\d{6}$/.test(pin)) {
        alertBox.className = 'alert-danger';
        alertBox.style.display = 'block';
        alertBox.innerText = 'PIN harus berupa 6 digit angka.';
        return;
    }

    if (pin !== pinConfirm) {
        alertBox.className = 'alert-danger';
        alertBox.style.display = 'block';
        alertBox.innerText = 'Konfirmasi PIN tidak cocok.';
        return;
    }

    btn.disabled = true;
    btn.innerText = 'Menyimpan...';

    try {
        const res = await fetch('<?= base_url('/settings/pin/save') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ pin: pin, pin_confirmation: pinConfirm })
        });
        const data = await res.json();
        if (data.status === 'success') {
            alert('PIN keamanan berhasil diperbarui!');
            window.location.reload();
        } else {
            alertBox.className = 'alert-danger';
            alertBox.style.display = 'block';
            alertBox.innerText = data.message || 'Gagal menyimpan PIN.';
        }
    } catch (err) {
        alertBox.className = 'alert-danger';
        alertBox.style.display = 'block';
        alertBox.innerText = 'Terjadi kesalahan: ' + err.message;
    } finally {
        btn.disabled = false;
        btn.innerText = 'Simpan PIN Baru';
    }
}
</script>

