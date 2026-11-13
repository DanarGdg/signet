<?php
$user = $user ?? auth_user();
$hasPin = $hasPin ?? !empty($user['pin_hash']);
$oldPinError = $oldPinError ?? null;
$lastChangedDate = $lastChangedDate ?? '3 September 2026';

// Ikon centang kecil dipakai berulang pada checklist
$checkIcon = '<svg width="18" height="18" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7.5" fill="#16A34A"/><path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

<style>
    .pin-settings-container { max-width: 1280px; margin: 0 auto; }
    .pin-layout { display: grid; grid-template-columns: minmax(0, 1fr) 440px; gap: 28px; align-items: flex-start; }
    @media (max-width: 1100px) { .pin-layout { grid-template-columns: 1fr; } }

    .pin-card { background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; box-shadow: 0 1px 3px rgba(11, 31, 58, 0.06); }
    .pin-label { display: block; font-size: 13px; font-weight: 700; color: #0B1F3A; letter-spacing: 0.6px; margin-bottom: 12px; text-transform: uppercase; }

    .pin-box-row { display: flex; gap: 12px; flex-wrap: wrap; }
    .pin-box {
        width: 54px; height: 62px; border: 1.5px solid #DDE3EC; border-radius: 10px; text-align: center;
        font-size: 28px; font-weight: 700; color: #0B1F3A; background: #F8FAFC; outline: none;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .pin-box:hover { border-color: #94A3B8; }
    .pin-box:focus { border-color: #0C7D9E !important; background: #FFFFFF; box-shadow: 0 0 0 3px rgba(12, 125, 158, 0.18) !important; }
    .pin-box.is-error { border-color: #EF4444 !important; background: #FEF2F2; }

    .pin-check { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500; color: #16A34A; transition: color .15s ease; }

    .pin-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; padding: 0 28px;
        font-family: inherit; font-size: 16px; font-weight: 600; border-radius: 8px; text-decoration: none; cursor: pointer;
        box-sizing: border-box; transition: background .15s ease, box-shadow .15s ease, transform .05s ease;
    }
    .pin-btn:active { transform: translateY(1px); }
    .pin-btn-primary { background: #0C7D9E; border: 1.5px solid #0C7D9E; color: #FFFFFF; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); }
    .pin-btn-primary:hover { background: #096A86; border-color: #096A86; }
    .pin-btn-outline { background: #FFFFFF; border: 1.5px solid #0C7D9E; color: #0C7D9E; }
    .pin-btn-outline:hover { background: #E6F4F8; }
</style>

<div class="pin-settings-container">

    <!-- Page Header -->
    <div class="page-header" style="margin-bottom: 28px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Keamanan PIN</h1>
        <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5;">
            PIN dipakai untuk mengesahkan setiap tanda tangan dan perubahan pengaturan Anda.
        </p>
        <!-- Accent Line Horizontal -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <!-- Layout Grid: Form (Kiri) & Info Cards (Kanan) -->
    <div class="pin-layout">

        <!-- KOLOM KIRI: FORMULIR -->
        <div class="pin-card" style="padding: 36px 40px;">
            <h2 style="font-size: 26px; font-weight: 700; color: #064559; margin: 0 0 8px 0; line-height: 1.25;">
                <?= $hasPin ? 'Ubah PIN' : 'Buat PIN baru' ?>
            </h2>
            <p style="font-size: 16px; color: #5B6B82; margin: 0 0 24px 0; line-height: 1.5;">
                Pastikan PIN baru Anda memenuhi standar keamanan institusi
            </p>
            <div style="height: 1px; background: #E5EAF1; margin-bottom: 30px;"></div>

            <form action="<?= base_url('/settings/pin/save') ?>" method="POST" id="form-pin" onsubmit="return validatePinForm();">
                <?= csrf_field() ?>

                <?php if ($hasPin): ?>
                <!-- 1. PIN SAAT INI -->
                <div class="form-group" style="margin-bottom: 30px;">
                    <label class="pin-label">PIN saat ini</label>
                    <div class="pin-box-row">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="password" class="pin-box pin-box-old <?= !empty($oldPinError) ? 'is-error' : '' ?>"
                               data-index="<?= $i ?>" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="off">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="old_pin" id="old_pin" value="">

                    <?php if (!empty($oldPinError)): ?>
                    <div id="old-pin-error-box" style="display: flex; align-items: center; gap: 8px; color: #DC2626; font-size: 14px; font-weight: 500; margin-top: 12px;">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="#EF4444" stroke-width="1.8"/><path d="M8 4.5V8.5M8 11.5H8.01" stroke="#EF4444" stroke-width="2" stroke-linecap="round"/></svg>
                        <span><?= e($oldPinError) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- 2. PIN BARU -->
                <div class="form-group" style="margin-bottom: 18px;">
                    <label class="pin-label">PIN baru</label>
                    <div class="pin-box-row">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="password" class="pin-box pin-box-new"
                               data-index="<?= $i ?>" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="new-password">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="pin" id="pin" value="" required>
                </div>

                <!-- Checklist standar keamanan -->
                <div style="display: flex; flex-direction: column; gap: 10px; margin: 0 0 30px 0; padding: 16px 18px; background: #F8FAFC; border: 1px solid #E5EAF1; border-radius: 8px;">
                    <div id="check-item-digits" class="pin-check"><?= $checkIcon ?><span>6 digit angka</span></div>
                    <div id="check-item-nottrivial" class="pin-check"><?= $checkIcon ?><span>Bukan urutan sederhana seperti 123456</span></div>
                    <?php if ($hasPin): ?>
                    <div id="check-item-different" class="pin-check"><?= $checkIcon ?><span>Berbeda dari PIN lama</span></div>
                    <?php endif; ?>
                </div>

                <!-- 3. KONFIRMASI PIN -->
                <div class="form-group" style="margin-bottom: 36px;">
                    <label class="pin-label">Konfirmasi PIN</label>
                    <div class="pin-box-row">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="password" class="pin-box pin-box-confirm"
                               data-index="<?= $i ?>" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="new-password">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="pin_confirmation" id="pin_confirmation" value="" required>
                </div>

                <!-- Keterangan & Tombol Aksi -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 24px; border-top: 1px solid #E5EAF1; flex-wrap: wrap; gap: 18px;">
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #64748B; max-width: 320px; line-height: 1.45;">
                        <svg style="flex-shrink: 0;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Anda akan diminta memasukkan PIN untuk menyimpan perubahan.</span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <a href="<?= base_url('/dashboard') ?>" class="pin-btn pin-btn-outline">Batal</a>
                        <button type="submit" id="btn-submit-pin" class="pin-btn pin-btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Simpan PIN Baru</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- KOLOM KANAN: KARTU INFORMASI -->
        <div style="display: flex; flex-direction: column; gap: 20px;">

            <!-- 1. STATUS KEAMANAN -->
            <div class="pin-card" style="padding: 26px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 style="font-size: 21px; font-weight: 700; color: #064559; margin: 0;">Status Keamanan</h3>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; font-size: 16px;">
                    <span style="color: #64748B;">PIN</span>
                    <?php if ($hasPin): ?>
                    <span style="color: #15803D; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; font-size: 15px; background: #DCFCE7; padding: 4px 12px; border-radius: 6px;">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="#16A34A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Aktif
                    </span>
                    <?php else: ?>
                    <span style="color: #B45309; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; font-size: 15px; background: #FEF3C7; padding: 4px 12px; border-radius: 6px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        Belum dibuat
                    </span>
                    <?php endif; ?>
                </div>

                <div style="height: 1px; background: #E5EAF1; margin-bottom: 16px;"></div>

                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 16px;">
                    <span style="color: #64748B;">Terakhir diubah</span>
                    <?php if ($hasPin): ?>
                    <span style="font-weight: 700; color: #0B1F3A;"><?= e($lastChangedDate) ?></span>
                    <?php else: ?>
                    <span style="color: #64748B;">—</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. LUPA PIN (hanya jika sudah punya PIN) -->
            <?php if ($hasPin): ?>
            <div class="pin-card" style="padding: 26px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <h3 style="font-size: 21px; font-weight: 700; color: #064559; margin: 0;">Lupa PIN?</h3>
                </div>
                <p style="font-size: 15px; color: #64748B; margin: 0 0 20px 0; line-height: 1.55;">
                    Atur ulang PIN dengan kode yang dikirim ke email kampus Anda.
                </p>
                <button type="button" class="pin-btn pin-btn-outline" style="width: 100%;"
                        onclick="alert('Kode verifikasi reset PIN telah dikirim ke email kampus Anda: <?= e($user['email'] ?? 'mahasiswa@politeknik.ac.id') ?>');">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <span>Atur Ulang Lewat Email</span>
                </button>
            </div>
            <?php endif; ?>

            <!-- 3. SARAN PIN YANG AMAN -->
            <div class="pin-card" style="padding: 26px; background: #F8FBFC;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 style="font-size: 21px; font-weight: 700; color: #064559; margin: 0;">Saran PIN yang aman</h3>
                </div>
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <svg style="flex-shrink: 0; margin-top: 3px;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span style="font-size: 15px; color: #475569; line-height: 1.55;">Jangan gunakan tanggal lahir atau urutan angka.</span>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <svg style="flex-shrink: 0; margin-top: 3px;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span style="font-size: 15px; color: #475569; line-height: 1.55;">Jangan bagikan PIN kepada siapa pun, termasuk admin.</span>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 12px;">
                        <svg style="flex-shrink: 0; margin-top: 3px;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="7.5" cy="15.5" r="5.5"/>
                            <path d="m21 2-9.6 9.6"/>
                            <path d="m15.5 7.5 3 3L22 7l-3-3"/>
                        </svg>
                        <span style="font-size: 15px; color: #475569; line-height: 1.55;">PIN hanya dipakai untuk menandatangani dokumen di sistem ini.</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
// Logic 6-Digit PIN Box Input Handling
function setupPinRow(className, hiddenInputId) {
    const boxes = document.querySelectorAll('.' + className);
    const hidden = document.getElementById(hiddenInputId);
    if (!boxes.length || !hidden) return;

    function syncValue() {
        let str = '';
        boxes.forEach(b => str += b.value);
        hidden.value = str;
        updateChecklistRules();
    }

    boxes.forEach((box, idx) => {
        box.addEventListener('input', function(e) {
            // Hanya angka
            this.value = this.value.replace(/[^0-9]/g, '');

            // Jika error, hapus tanda error saat user mengetik kembali
            this.classList.remove('is-error');
            const errBox = document.getElementById('old-pin-error-box');
            if (errBox && className === 'pin-box-old') {
                errBox.style.display = 'none';
            }

            if (this.value.length === 1) {
                if (idx < boxes.length - 1) {
                    boxes[idx + 1].focus();
                }
            }
            syncValue();
        });

        box.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace') {
                if (this.value === '' && idx > 0) {
                    boxes[idx - 1].focus();
                    boxes[idx - 1].value = '';
                    e.preventDefault();
                } else {
                    this.value = '';
                }
                syncValue();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('paste', function(e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
            if (text.length > 0) {
                for (let i = 0; i < boxes.length; i++) {
                    if (text[i]) {
                        boxes[i].value = text[i];
                        boxes[i].classList.remove('is-error');
                    }
                }
                const focusIdx = Math.min(text.length, boxes.length - 1);
                boxes[focusIdx].focus();
                syncValue();
            }
        });
    });
}

setupPinRow('pin-box-old', 'old_pin');
setupPinRow('pin-box-new', 'pin');
setupPinRow('pin-box-confirm', 'pin_confirmation');

// Update Checklist Rules Realtime
function updateChecklistRules() {
    const pinVal = document.getElementById('pin').value;
    const oldPinVal = document.getElementById('old_pin') ? document.getElementById('old_pin').value : '';

    const is6Digits = pinVal.length === 6 && /^[0-9]{6}$/.test(pinVal);
    const trivialList = ['123456', '654321', '000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999'];
    const isNotTrivial = pinVal.length === 6 && !trivialList.includes(pinVal);
    const isDifferent = oldPinVal !== '' && pinVal.length === 6 ? pinVal !== oldPinVal : true;

    // Item 1: 6 digit angka
    toggleCheckItem('check-item-digits', is6Digits);
    // Item 2: Bukan urutan sederhana
    toggleCheckItem('check-item-nottrivial', isNotTrivial);
    // Item 3: Berbeda dari PIN lama (jika ada)
    const diffEl = document.getElementById('check-item-different');
    if (diffEl) {
        toggleCheckItem('check-item-different', isDifferent);
    }
}

function toggleCheckItem(id, isValid) {
    const el = document.getElementById(id);
    if (!el) return;
    const text = el.querySelector('span');

    if (isValid) {
        el.style.color = '#16A34A';
        el.querySelector('svg circle').setAttribute('fill', '#16A34A');
    } else {
        el.style.color = '#94A3B8';
        el.querySelector('svg circle').setAttribute('fill', '#CBD5E1');
    }
}

function validatePinForm() {
    const pin = document.getElementById('pin').value;
    const confirm = document.getElementById('pin_confirmation').value;

    <?php if ($hasPin): ?>
    const oldPin = document.getElementById('old_pin').value;
    if (oldPin.length !== 6) {
        alert('PIN saat ini harus terdiri dari 6 digit angka!');
        return false;
    }
    <?php endif; ?>

    if (pin.length !== 6 || !/^[0-9]{6}$/.test(pin)) {
        alert('PIN baru harus terdiri dari tepat 6 digit angka!');
        return false;
    }

    if (pin !== confirm) {
        alert('Konfirmasi PIN tidak cocok dengan PIN baru!');
        return false;
    }

    return true;
}
</script>
