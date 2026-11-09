<?php
$user = $user ?? auth_user();
$hasPin = $hasPin ?? !empty($user['pin_hash']);
$oldPinError = $oldPinError ?? null;
$lastChangedDate = $lastChangedDate ?? '3 September 2026';
?>

<div class="pin-settings-container" style="max-width: 1140px; margin: 0 auto;">
    <!-- Page Header (Sesuai Figma Node & Screenshot) -->
    <div class="page-header" style="margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0;">Keamanan PIN</h1>
        <p style="font-size: 13px; color: #5B6B82; margin: 0;">
            PIN dipakai untuk mengesahkan setiap tanda tangan dan perubahan pengaturan Anda.
        </p>
    </div>

    <!-- Layout Grid: Form (Kiri) & Info Cards (Kanan) -->
    <div style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: flex-start;">
        
        <!-- KOLOM KIRI: KARTU FORMULIR (Ubah PIN / Buat PIN baru) -->
        <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 28px 32px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <h2 style="font-size: 18px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0;">
                <?= $hasPin ? 'Ubah PIN' : 'Buat PIN baru' ?>
            </h2>
            <p style="font-size: 13px; color: #5B6B82; margin: 0 0 20px 0;">
                Pastikan PIN baru Anda memenuhi standar keamanan institusi
            </p>
            <div style="height: 1px; background: #EDF2F7; margin-bottom: 24px;"></div>

            <form action="<?= base_url('/settings/pin/save') ?>" method="POST" id="form-pin" onsubmit="return validatePinForm();">
                <?= csrf_field() ?>

                <?php if ($hasPin): ?>
                <!-- 1. PIN SAAT INI (Hanya Tampil Jika Sudah Pernah Buat PIN) -->
                <div class="form-group" style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #0B1F3A; letter-spacing: 0.5px; margin-bottom: 10px; text-transform: uppercase;">
                        PIN SAAT INI
                    </label>
                    <div class="pin-box-row" style="display: flex; gap: 10px;">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input 
                            type="password" 
                            class="pin-box pin-box-old <?= !empty($oldPinError) ? 'is-error' : '' ?>" 
                            data-index="<?= $i ?>" 
                            maxlength="1" 
                            inputmode="numeric" 
                            pattern="[0-9]" 
                            style="width: 44px; height: 48px; border: 1.5px solid <?= !empty($oldPinError) ? '#EF4444' : '#DDE3EC' ?>; border-radius: 8px; text-align: center; font-size: 26px; font-weight: 700; color: #0B1F3A; background: #FFFFFF; outline: none; transition: all 0.2s;"
                        >
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="old_pin" id="old_pin" value="">

                    <!-- Pesan Error PIN Saat Ini Salah (Sesuai Foto 2) -->
                    <?php if (!empty($oldPinError)): ?>
                    <div id="old-pin-error-box" style="display: flex; align-items: center; gap: 6px; color: #EF4444; font-size: 12px; font-weight: 500; margin-top: 8px;">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="#EF4444" stroke-width="1.8"/><path d="M8 4.5V8.5M8 11.5H8.01" stroke="#EF4444" stroke-width="2" stroke-linecap="round"/></svg>
                        <span><?= e($oldPinError) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- 2. PIN BARU -->
                <div class="form-group" style="margin-bottom: 12px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #0B1F3A; letter-spacing: 0.5px; margin-bottom: 10px; text-transform: uppercase;">
                        PIN BARU
                    </label>
                    <div class="pin-box-row" style="display: flex; gap: 10px;">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input 
                            type="password" 
                            class="pin-box pin-box-new" 
                            data-index="<?= $i ?>" 
                            maxlength="1" 
                            inputmode="numeric" 
                            pattern="[0-9]" 
                            style="width: 44px; height: 48px; border: 1.5px solid #DDE3EC; border-radius: 8px; text-align: center; font-size: 26px; font-weight: 700; color: #0B1F3A; background: #FFFFFF; outline: none; transition: all 0.2s;"
                        >
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="pin" id="pin" value="" required>
                </div>

                <!-- Kriteria / Checklist Standar Keamanan PIN (Sesuai Foto 1, 2, 3) -->
                <div style="display: flex; flex-direction: column; gap: 8px; margin: 12px 0 24px 0;">
                    <div id="check-item-digits" style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #16A34A;">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7.5" fill="#16A34A"/><path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>6 digit angka</span>
                    </div>
                    <div id="check-item-nottrivial" style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #16A34A;">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7.5" fill="#16A34A"/><path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>Bukan urutan sederhana seperti 123456</span>
                    </div>
                    <?php if ($hasPin): ?>
                    <div id="check-item-different" style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #16A34A;">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7.5" fill="#16A34A"/><path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>Berbeda dari PIN lama</span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 3. KONFIRMASI PIN -->
                <div class="form-group" style="margin-bottom: 32px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #0B1F3A; letter-spacing: 0.5px; margin-bottom: 10px; text-transform: uppercase;">
                        KONFIRMASI PIN
                    </label>
                    <div class="pin-box-row" style="display: flex; gap: 10px;">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input 
                            type="password" 
                            class="pin-box pin-box-confirm" 
                            data-index="<?= $i ?>" 
                            maxlength="1" 
                            inputmode="numeric" 
                            pattern="[0-9]" 
                            style="width: 44px; height: 48px; border: 1.5px solid #DDE3EC; border-radius: 8px; text-align: center; font-size: 26px; font-weight: 700; color: #0B1F3A; background: #FFFFFF; outline: none; transition: all 0.2s;"
                        >
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="pin_confirmation" id="pin_confirmation" value="" required>
                </div>

                <!-- Bottom Row: Keterangan & Tombol Aksi -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 18px; border-top: 1px solid #EDF2F7; flex-wrap: wrap; gap: 16px;">
                    <!-- Keterangan Ikon Gembok (Kiri) -->
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: #64748B;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Anda akan diminta memasukkan PIN untuk menyimpan perubahan.</span>
                    </div>

                    <!-- Tombol Aksi (Kanan) -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <a href="<?= base_url('/dashboard') ?>" class="btn" style="padding: 9px 20px; font-size: 13px; font-weight: 600; border: 1.5px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; border-radius: 6px; text-decoration: none; cursor: pointer; transition: all 0.2s;">
                            Batal
                        </a>
                        <button type="submit" id="btn-submit-pin" class="btn" style="padding: 9px 20px; font-size: 13px; font-weight: 600; background: #0C7D9E; border: none; color: #FFFFFF; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Simpan PIN Baru</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- KOLOM KANAN: KARTU INFORMASI (Status Keamanan, Lupa PIN, Saran PIN) -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <!-- 1. KARTU STATUS KEAMANAN -->
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0;">Status Keamanan</h3>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; font-size: 13px;">
                    <span style="color: #64748B;">PIN</span>
                    <?php if ($hasPin): ?>
                    <span style="color: #16A34A; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                            <path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="#16A34A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Aktif
                    </span>
                    <?php else: ?>
                    <span style="color: #B45309; font-weight: 700; display: inline-flex; align-items: center; gap: 4px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        Belum dibuat
                    </span>
                    <?php endif; ?>
                </div>

                <div style="height: 1px; background: #EDF2F7; margin-bottom: 12px;"></div>

                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px;">
                    <span style="color: #64748B;">Terakhir diubah</span>
                    <?php if ($hasPin): ?>
                    <span style="font-weight: 700; color: #0B1F3A;"><?= e($lastChangedDate) ?></span>
                    <?php else: ?>
                    <span style="color: #64748B;">—</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. KARTU LUPA PIN? (Hanya Ditampilkan Jika User Sudah Memiliki PIN) -->
            <?php if ($hasPin): ?>
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0;">Lupa PIN?</h3>
                </div>
                <p style="font-size: 12px; color: #64748B; margin: 0 0 16px 0; line-height: 1.5;">
                    Atur ulang PIN dengan kode yang dikirim ke email kampus Anda.
                </p>
                <button type="button" onclick="alert('Kode verifikasi reset PIN telah dikirim ke email kampus Anda: <?= e($user['email'] ?? 'mahasiswa@politeknik.ac.id') ?>');" style="width: 100%; padding: 9px 14px; font-size: 13px; font-weight: 600; border: 1.5px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <span>Atur Ulang Lewat Email</span>
                </button>
            </div>
            <?php endif; ?>

            <!-- 3. KARTU SARAN PIN YANG AMAN -->
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 16px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0;">Saran PIN yang aman</h3>
                </div>
                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <svg style="flex-shrink: 0; margin-top: 2px;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span style="font-size: 12px; color: #475569; line-height: 1.5;">Jangan gunakan tanggal lahir atau urutan angka.</span>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <svg style="flex-shrink: 0; margin-top: 2px;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span style="font-size: 12px; color: #475569; line-height: 1.5;">Jangan bagikan PIN kepada siapa pun, termasuk admin.</span>
                    </div>
                    <div style="display: flex; align-items: flex-start; gap: 10px;">
                        <svg style="flex-shrink: 0; margin-top: 2px;" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="7.5" cy="15.5" r="5.5"/>
                            <path d="m21 2-9.6 9.6"/>
                            <path d="m15.5 7.5 3 3L22 7l-3-3"/>
                        </svg>
                        <span style="font-size: 12px; color: #475569; line-height: 1.5;">PIN hanya dipakai untuk menandatangani dokumen di sistem ini.</span>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

<style>
/* Styling Interaktif PIN Box Sesuai Figma */
.pin-box:focus {
    border-color: #0C7D9E !important;
    box-shadow: 0 0 0 2px rgba(12, 125, 158, 0.15) !important;
}
.pin-box.is-error {
    border-color: #EF4444 !important;
}
</style>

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
