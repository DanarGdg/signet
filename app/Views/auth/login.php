<div class="auth-card">
    <!-- Header Logo & Subtitle (Figma Node #93:6) -->
    <div class="auth-logo-header">
        <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET Logo" class="auth-logo-img">
        <div class="auth-logo-subtitle">DIGITAL SIGNATURE</div>
    </div>

    <!-- Teal Sub-Header Strip (Figma Node #93:12) -->
    <div class="auth-instruction-strip">
        <span>Masukkan Email, NIM, atau NIP dan password anda</span>
    </div>

    <!-- Form Area (Figma Node #93:14) -->
    <div class="auth-body">
        <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

        <form action="<?= base_url('/login') ?>" method="POST">
            <?= csrf_field() ?>

            <!-- Input Email / NIM / NIP -->
            <div class="form-group">
                <div class="auth-input-wrapper">
                    <input 
                        type="text" 
                        id="identifier" 
                        name="identifier" 
                        class="auth-input-control" 
                        placeholder="Email / NIM / NIP" 
                        value="<?= e(old('identifier')) ?>" 
                        required 
                        autofocus
                    >
                    <img src="<?= asset('assets/icons/icon_user_login.svg') ?>" class="auth-input-icon" alt="">
                </div>
            </div>

            <!-- Input Password -->
            <div class="form-group">
                <div class="auth-input-wrapper">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="auth-input-control" 
                        placeholder="Kata sandi" 
                        required
                    >
                    <img src="<?= asset('assets/icons/icon_lock_login.svg') ?>" class="auth-input-icon" alt="">
                </div>
            </div>

            <!-- Row: Remember Me & Submit Button (Figma Node #93:21) -->
            <div class="auth-actions-row">
                <label class="auth-remember-label">
                    <input type="checkbox" name="remember" value="1" class="auth-checkbox">
                    <span>Ingat saya</span>
                </label>
                <button type="submit" class="auth-btn-primary">
                    Masuk
                </button>
            </div>

            <!-- Divider: atau (Figma Node #93:27) -->
            <div class="auth-divider">
                <div class="auth-divider-line"></div>
                <span class="auth-divider-text">atau</span>
                <div class="auth-divider-line"></div>
            </div>

            <!-- Red SSO Button (Figma Node #93:31) -->
            <a href="<?= base_url('/login') ?>" onclick="alert('Fitur SSO Institusi segera aktif'); return false;" class="auth-btn-sso">
                <img src="<?= asset('assets/icons/icon_sso.svg') ?>" alt="" style="width: 16px; height: 16px;">
                <span>Login dengan SSO Institusi</span>
            </a>
        </form>
    </div>

    <!-- Card Footer Links (Figma Node #93:34) -->
    <div class="auth-card-footer">
        <a href="javascript:void(0)" onclick="alert('Silakan hubungi Staff TU untuk reset password.')">Lupa password?</a>
        <span class="auth-footer-dot">•</span>
        <a href="<?= base_url('/register') ?>">Aktivasi akun</a>
        <span class="auth-footer-dot">•</span>
        <a href="javascript:void(0)" onclick="alert('Pusat bantuan: Layanan Tata Usaha Kampus.')">Bantuan</a>
    </div>
</div>

<!-- Bottom Page Copyright (Figma Node #93:41) -->
<div class="auth-page-copyright">
    © 2026 SIGNET — Sistem Tanda Tangan Digital
</div>
