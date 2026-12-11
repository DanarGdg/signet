<div class="auth-card">
    <!-- Header Logo & Institusi -->
    <div class="auth-logo-header">
        <div class="auth-brand-row">
            <img src="<?= asset('assets/images/logo_signet.png') ?>" alt="SIGNET Logo" class="auth-logo-img">
            <span class="auth-brand-divider" aria-hidden="true"></span>
            <span class="auth-brand-inst">Politeknik Negeri<br>Jakarta</span>
        </div>
    </div>

    <!-- Slate Sub-Header Strip -->
    <div class="auth-instruction-strip">
        <span>Masukkan Email/NIM/NIP dan password anda</span>
    </div>

    <!-- Form Area -->
    <div class="auth-body">
        <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

        <form action="<?= base_url('/login') ?>" method="POST" id="loginForm">
            <?= csrf_field() ?>

            <!-- Input Email / NIM / NIP -->
            <div class="form-group">
                <div class="auth-input-wrapper">
                    <input
                        type="text"
                        id="identifier"
                        name="identifier"
                        class="auth-input-control"
                        placeholder="Email/NIM / NIP"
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

            <!-- CAPTCHA Inline -->
            <button type="button" class="auth-captcha-box" id="captchaTrigger" aria-pressed="false">
                <span class="auth-captcha-check-ui" id="captchaCheckUi" aria-hidden="true"></span>
                <span>
                    <span class="auth-captcha-title" style="display: block;">Saya bukan robot</span>
                    <span class="auth-captcha-subtitle" id="captchaStatusText" style="display: block;">Verifikasi CAPTCHA</span>
                </span>
            </button>

            <!-- Row: Remember Me & Submit Button -->
            <div class="auth-actions-row">
                <label class="auth-remember-label">
                    <input type="checkbox" name="remember" value="1" class="auth-checkbox">
                    <span>Ingat saya</span>
                </label>
                <button type="submit" class="auth-btn-primary">
                    Masuk
                </button>
            </div>

            <!-- Divider: atau -->
            <div class="auth-divider">
                <div class="auth-divider-line"></div>
                <span class="auth-divider-text">atau</span>
                <div class="auth-divider-line"></div>
            </div>

            <!-- SSO Button -->
            <a href="<?= base_url('/login') ?>" onclick="alert('Fitur SSO Institusi segera aktif'); return false;" class="auth-btn-sso">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <path d="M9 12h6"></path>
                    <path d="M12 9v6"></path>
                </svg>
                <span>Login dengan SSO Institusi</span>
            </a>
        </form>
    </div>

    <!-- Card Footer Links -->
    <div class="auth-card-footer">
        <a href="<?= base_url('/forgot-password') ?>">Lupa password?</a>
        <span class="auth-footer-dot" aria-hidden="true">|</span>
        <a href="<?= base_url('/bantuan') ?>">Bantuan</a>
    </div>
</div>

<!-- Bottom Page Copyright -->
<div class="auth-page-copyright">
    © 2026 SIGNET — Sistem Tanda Tangan Digital
</div>

<!-- Pop-up CAPTCHA -->
<div class="auth-captcha-backdrop" id="captchaModal" role="dialog" aria-modal="true" aria-labelledby="captchaModalTitle">
    <div class="auth-captcha-modal">
        <div class="auth-captcha-modal-head">
            <div class="auth-step-eyebrow">KEAMANAN SIGNET</div>
            <h2 class="auth-captcha-modal-title" id="captchaModalTitle">Verifikasi CAPTCHA</h2>
            <p class="auth-step-desc">Pilih kode yang sama dengan contoh di bawah untuk melanjutkan.</p>
        </div>

        <div class="auth-captcha-code-box" id="captchaTargetCode">K7M4</div>

        <div class="auth-captcha-options" id="captchaOptions"></div>

        <div class="auth-captcha-error" id="captchaError" style="display: none;">
            Kode tidak cocok. Silakan pilih kode yang sesuai.
        </div>

        <button type="button" class="auth-captcha-cancel-btn" id="captchaCancelBtn">Batal</button>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('loginForm');
        var trigger = document.getElementById('captchaTrigger');
        var checkUi = document.getElementById('captchaCheckUi');
        var statusText = document.getElementById('captchaStatusText');
        var modal = document.getElementById('captchaModal');
        var targetCodeEl = document.getElementById('captchaTargetCode');
        var optionsEl = document.getElementById('captchaOptions');
        var errorEl = document.getElementById('captchaError');
        var cancelBtn = document.getElementById('captchaCancelBtn');

        var isVerified = false;
        var submitAfterVerify = false;
        var currentCode = '';

        // Karakter mudah dibaca (tanpa 0/O atau 1/I)
        var CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        function randomCode() {
            var code = '';
            while (code.length < 4) {
                var ch = CHARS.charAt(Math.floor(Math.random() * CHARS.length));
                if (code.indexOf(ch) === -1) code += ch;
            }
            return code;
        }

        function swapTwoChars(str, i, j) {
            var arr = str.split('');
            var tmp = arr[i];
            arr[i] = arr[j];
            arr[j] = tmp;
            return arr.join('');
        }

        function buildOptions(code) {
            var list = [code];
            var decoy1 = swapTwoChars(code, 1, 2);
            var decoy2 = swapTwoChars(code, 0, 3);
            if (decoy1 !== code) list.push(decoy1);
            if (decoy2 !== code && decoy2 !== decoy1) list.push(decoy2);
            while (list.length < 3) {
                var extra = randomCode();
                if (list.indexOf(extra) === -1) list.push(extra);
            }
            for (var i = list.length - 1; i > 0; i--) {
                var j = Math.floor(Math.random() * (i + 1));
                var t = list[i];
                list[i] = list[j];
                list[j] = t;
            }
            return list;
        }

        function renderChallenge() {
            currentCode = randomCode();
            targetCodeEl.textContent = currentCode;
            optionsEl.innerHTML = '';

            buildOptions(currentCode).forEach(function (opt) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'auth-captcha-option-btn';
                btn.textContent = opt;
                btn.addEventListener('click', function () {
                    if (opt === currentCode) {
                        markVerified();
                        closeModal();
                        if (submitAfterVerify) {
                            submitAfterVerify = false;
                            form.submit();
                        }
                    } else {
                        errorEl.style.display = 'block';
                        renderChallenge();
                    }
                });
                optionsEl.appendChild(btn);
            });
        }

        function markVerified() {
            isVerified = true;
            trigger.classList.add('is-checked');
            trigger.setAttribute('aria-pressed', 'true');
            checkUi.textContent = '✓';
            statusText.textContent = 'Verifikasi selesai';
        }

        function openModal() {
            errorEl.style.display = 'none';
            renderChallenge();
            modal.classList.add('is-open');
        }

        function closeModal() {
            modal.classList.remove('is-open');
        }

        trigger.addEventListener('click', function () {
            if (isVerified) return;
            submitAfterVerify = false;
            openModal();
        });

        cancelBtn.addEventListener('click', function () {
            submitAfterVerify = false;
            closeModal();
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                submitAfterVerify = false;
                closeModal();
            }
        });

        form.addEventListener('submit', function (e) {
            if (isVerified) return;
            if (!form.checkValidity()) return;
            e.preventDefault();
            submitAfterVerify = true;
            openModal();
        });
    })();
</script>
