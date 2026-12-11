<?php
$submitted = !empty($submitted);
?>
<div class="auth-card auth-card-elevated">
    <div class="auth-logo-header auth-logo-header-compact">
        <div class="auth-brand-row">
            <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET Logo" class="auth-logo-img">
            <span class="auth-brand-divider" aria-hidden="true"></span>
            <span class="auth-brand-inst">Politeknik Negeri<br>Jakarta</span>
        </div>
    </div>

    <div class="auth-step-body">
        <?php if (!$submitted): ?>
            <div class="auth-step-head">
                <div class="auth-step-eyebrow">PEMULIHAN AKUN</div>
                <h1 class="auth-step-title">Lupa kata sandi</h1>
                <p class="auth-step-desc">Masukkan NIM atau NIP untuk memulai pemulihan akun.</p>
            </div>

            <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

            <form action="<?= base_url('/forgot-password') ?>" method="POST">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="reset_identifier" class="auth-field-label">Email / NIM / NIP</label>
                    <input
                        type="text"
                        id="reset_identifier"
                        name="identifier"
                        class="auth-input-control"
                        placeholder="Masukkan Email, NIM atau NIP"
                        value="<?= e(old('identifier')) ?>"
                        required
                        autofocus
                    >
                    <div class="auth-field-hint">Gunakan nomor identitas yang terdaftar di PNJ.</div>
                </div>

                <button type="submit" class="auth-btn-primary auth-btn-block">
                    Ajukan reset kata sandi
                </button>
            </form>
        <?php else: ?>
            <div class="auth-step-head">
                <div class="auth-step-eyebrow">PEMULIHAN AKUN</div>
                <h1 class="auth-step-title">Permintaan reset dibuat</h1>
                <p class="auth-step-desc">Contoh konfirmasi setelah permintaan pemulihan diajukan.</p>
            </div>

            <div class="auth-info-box">
                <div class="auth-info-box-title">Langkah berikutnya</div>
                <div class="auth-info-box-text">Periksa pembaruan email secara berkala untuk memakai password terbaru</div>
            </div>

            <a href="<?= base_url('/login') ?>" class="auth-btn-primary auth-btn-block" style="text-decoration: none;">
                Kembali ke Masuk
            </a>
        <?php endif; ?>
    </div>

    <div class="auth-sim-footer">
        <?= $submitted
            ? 'SIMULASI · Tidak ada permintaan yang dikirim.'
            : 'SIMULASI · Coba tombol tanpa memasukkan data asli.' ?>
    </div>
</div>

<div class="auth-page-copyright">
    © 2026 SIGNET — Sistem Tanda Tangan Digital
</div>
