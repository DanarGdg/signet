<?php
$user = $user ?? auth_user();
$hasPin = $hasPin ?? !empty($user['pin_hash']);
$oldPinError = $oldPinError ?? null;
$lastChangedDate = $lastChangedDate ?? '3 September 2026';

// Ikon centang kecil dipakai berulang pada checklist
$checkIcon = '<svg width="18" height="18" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7.5" fill="#16A34A"/><path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>

<div class="pin-settings-container">

    <!-- Page Header -->
    <div class="page-header pengaturan-header">
        <h1 class="pengaturan-title">Keamanan PIN</h1>
        <p class="pengaturan-subtitle">
            PIN dipakai untuk mengesahkan setiap tanda tangan dan perubahan pengaturan Anda.
        </p>
        <!-- Accent Line Horizontal -->
        <div class="pengaturan-accent-line"></div>
    </div>

    <!-- Layout Grid: Form (Kiri) & Info Cards (Kanan) -->
    <div class="pin-layout">

        <!-- KOLOM KIRI: FORMULIR -->
        <div class="pin-card pin-form-card">
            <h2 class="pin-form-title">
                <?= $hasPin ? 'Ubah PIN' : 'Buat PIN baru' ?>
            </h2>
            <p class="pin-form-subtitle">
                Pastikan PIN baru Anda memenuhi standar keamanan institusi
            </p>
            <div class="pin-divider"></div>

            <form action="<?= base_url('/dosen/pengaturan/keamanan-pin/save') ?>" method="POST" id="form-pin">
                <?= csrf_field() ?>

                <?php if ($hasPin): ?>
                <!-- 1. PIN SAAT INI -->
                <div class="form-group pin-group-old">
                    <label class="pin-label">PIN saat ini</label>
                    <div class="pin-box-row">
                        <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="password" class="pin-box pin-box-old <?= !empty($oldPinError) ? 'is-error' : '' ?>"
                               data-index="<?= $i ?>" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="off">
                        <?php endfor; ?>
                    </div>
                    <input type="hidden" name="old_pin" id="old_pin" value="">

                    <?php if (!empty($oldPinError)): ?>
                    <div id="old-pin-error-box" class="pin-error-box">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="#EF4444" stroke-width="1.8"/><path d="M8 4.5V8.5M8 11.5H8.01" stroke="#EF4444" stroke-width="2" stroke-linecap="round"/></svg>
                        <span><?= e($oldPinError) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- 2. PIN BARU -->
                <div class="form-group pin-group-new">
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
                <div class="pin-checklist">
                    <div id="check-item-digits" class="pin-check"><?= $checkIcon ?><span>6 digit angka</span></div>
                    <div id="check-item-nottrivial" class="pin-check"><?= $checkIcon ?><span>Bukan urutan sederhana seperti 123456</span></div>
                    <?php if ($hasPin): ?>
                    <div id="check-item-different" class="pin-check"><?= $checkIcon ?><span>Berbeda dari PIN lama</span></div>
                    <?php endif; ?>
                </div>

                <!-- 3. KONFIRMASI PIN -->
                <div class="form-group pin-group-confirm">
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
                <div class="pengaturan-form-footer">
                    <div class="pengaturan-lock-note">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Anda akan diminta memasukkan PIN untuk menyimpan perubahan.</span>
                    </div>

                    <div class="pengaturan-form-actions">
                        <a href="<?= base_url('/dosen/beranda') ?>" class="pin-btn pin-btn-outline">Batal</a>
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
        <div class="pengaturan-side-col">

            <!-- 1. STATUS KEAMANAN -->
            <div class="pin-card pin-side-card">
                <div class="pin-side-header">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 class="pin-side-title">Status Keamanan</h3>
                </div>

                <div class="pin-status-row pin-status-row--top">
                    <span class="pin-status-label">PIN</span>
                    <?php if ($hasPin): ?>
                    <span class="pin-status-badge pin-status-badge--active">
                        <svg width="15" height="15" viewBox="0 0 16 16" fill="none"><path d="M3.5 8.5L6.5 11.5L12.5 4.5" stroke="#16A34A" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Aktif
                    </span>
                    <?php else: ?>
                    <span class="pin-status-badge pin-status-badge--pending">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        Belum dibuat
                    </span>
                    <?php endif; ?>
                </div>

                <div class="pin-status-divider"></div>

                <div class="pin-status-row">
                    <span class="pin-status-label">Terakhir diubah</span>
                    <?php if ($hasPin): ?>
                    <span class="pin-last-changed"><?= e($lastChangedDate) ?></span>
                    <?php else: ?>
                    <span class="pin-last-changed--empty">—</span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. LUPA PIN (hanya jika sudah punya PIN) -->
            <?php if ($hasPin): ?>
            <div class="pin-card pin-side-card">
                <div class="pin-side-header pin-side-header--forgot">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                        <line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                    <h3 class="pin-side-title">Lupa PIN?</h3>
                </div>
                <p class="pin-forgot-desc">
                    Atur ulang PIN dengan kode yang dikirim ke email kampus Anda.
                </p>
                <button type="button" id="btn-forgot-pin" class="pin-btn pin-btn-outline pin-btn-full"
                        data-email="<?= e($user['email'] ?? 'dosen@politeknik.ac.id') ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
                        <polyline points="22,6 12,13 2,6"/>
                    </svg>
                    <span>Atur Ulang Lewat Email</span>
                </button>
            </div>
            <?php endif; ?>

            <!-- 3. SARAN PIN YANG AMAN -->
            <div class="pin-card pin-side-card pin-side-card--tips">
                <div class="pin-side-header">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <h3 class="pin-side-title">Saran PIN yang aman</h3>
                </div>
                <div class="pin-tips-list">
                    <div class="pin-tip-item">
                        <svg class="pin-tip-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                        <span class="pin-tip-text">Jangan gunakan tanggal lahir atau urutan angka.</span>
                    </div>
                    <div class="pin-tip-item">
                        <svg class="pin-tip-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span class="pin-tip-text">Jangan bagikan PIN kepada siapa pun, termasuk admin.</span>
                    </div>
                    <div class="pin-tip-item">
                        <svg class="pin-tip-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="7.5" cy="15.5" r="5.5"/>
                            <path d="m21 2-9.6 9.6"/>
                            <path d="m15.5 7.5 3 3L22 7l-3-3"/>
                        </svg>
                        <span class="pin-tip-text">PIN hanya dipakai untuk menandatangani dokumen di sistem ini.</span>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
