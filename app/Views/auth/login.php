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
            <p class="auth-step-desc">Pilih kode yang sama dengan gambar di bawah untuk melanjutkan.</p>
        </div>

        <div class="auth-captcha-image-row">
            <div class="auth-captcha-code-box auth-captcha-image-box" id="captchaImageBox">
                <img
                    id="captchaChallengeImg"
                    class="auth-captcha-image"
                    alt="Gambar kode verifikasi CAPTCHA"
                    width="280"
                    height="84"
                    draggable="false"
                >
                <span class="auth-captcha-loading" id="captchaLoading" style="display: none;">Memuat gambar...</span>
            </div>
            <button
                type="button"
                class="auth-captcha-refresh-btn"
                id="captchaRefreshBtn"
                title="Muat ulang gambar CAPTCHA"
                aria-label="Muat ulang gambar CAPTCHA"
            >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36"></path>
                    <polyline points="21 3 21 9 15 9"></polyline>
                </svg>
            </button>
        </div>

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
        var challengeImg = document.getElementById('captchaChallengeImg');
        var loadingEl = document.getElementById('captchaLoading');
        var refreshBtn = document.getElementById('captchaRefreshBtn');
        var optionsEl = document.getElementById('captchaOptions');
        var errorEl = document.getElementById('captchaError');
        var cancelBtn = document.getElementById('captchaCancelBtn');

        var CHALLENGE_URL = <?= json_encode(base_url('/captcha/challenge')) ?>;
        var VERIFY_URL = <?= json_encode(base_url('/captcha/verify')) ?>;

        var isVerified = false;
        var isBusy = false;
        var submitAfterVerify = false;

        function getCsrfToken() {
            var input = form.querySelector('input[name="_csrf_token"]');
            return input ? input.value : '';
        }

        function setBusy(busy) {
            isBusy = busy;
            refreshBtn.disabled = busy;
            var btns = optionsEl.querySelectorAll('button');
            for (var i = 0; i < btns.length; i++) {
                btns[i].disabled = busy;
            }
        }

        function showError(message) {
            errorEl.textContent = message || 'Kode tidak cocok. Silakan pilih kode yang sesuai.';
            errorEl.style.display = 'block';
        }

        function hideError() {
            errorEl.style.display = 'none';
        }

        function applyChallenge(imageUrl, options) {
            loadingEl.style.display = 'flex';
            challengeImg.style.opacity = '0.35';
            challengeImg.onload = function () {
                loadingEl.style.display = 'none';
                challengeImg.style.opacity = '1';
            };
            challengeImg.onerror = function () {
                loadingEl.style.display = 'none';
                challengeImg.style.opacity = '1';
                showError('Gagal memuat gambar CAPTCHA. Klik tombol muat ulang.');
            };
            challengeImg.src = imageUrl;

            optionsEl.innerHTML = '';
            (options || []).forEach(function (opt) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'auth-captcha-option-btn';
                btn.textContent = opt;
                btn.addEventListener('click', function () {
                    if (isBusy) return;
                    submitChoice(opt);
                });
                optionsEl.appendChild(btn);
            });
        }

        function loadChallenge() {
            if (isBusy) return;
            setBusy(true);
            loadingEl.style.display = 'flex';

            fetch(CHALLENGE_URL, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (result.ok && result.data && result.data.image_url && Array.isArray(result.data.options)) {
                        applyChallenge(result.data.image_url, result.data.options);
                    } else {
                        loadingEl.style.display = 'none';
                        showError((result.data && result.data.message) || 'Gagal memuat tantangan CAPTCHA.');
                    }
                })
                .catch(function () {
                    loadingEl.style.display = 'none';
                    showError('Koneksi terganggu saat memuat CAPTCHA. Silakan coba lagi.');
                })
                .finally(function () {
                    setBusy(false);
                });
        }

        function submitChoice(choice) {
            setBusy(true);
            var csrfToken = getCsrfToken();

            fetch(VERIFY_URL, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    choice: choice,
                    _csrf_token: csrfToken
                })
            })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, data: data };
                    });
                })
                .then(function (result) {
                    if (result.ok && result.data && result.data.verified) {
                        hideError();
                        markVerified();
                        closeModal();
                        if (submitAfterVerify) {
                            submitAfterVerify = false;
                            form.submit();
                        }
                        return;
                    }

                    showError((result.data && result.data.message) || 'Kode tidak cocok. Silakan pilih kode yang sesuai.');
                    if (result.data && result.data.image_url && Array.isArray(result.data.options) && result.data.options.length > 0) {
                        applyChallenge(result.data.image_url, result.data.options);
                    } else {
                        setBusy(false);
                        loadChallenge();
                        return;
                    }
                })
                .catch(function () {
                    showError('Gagal memverifikasi CAPTCHA. Silakan coba lagi.');
                })
                .finally(function () {
                    setBusy(false);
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
            hideError();
            modal.classList.add('is-open');
            loadChallenge();
        }

        function closeModal() {
            modal.classList.remove('is-open');
        }

        trigger.addEventListener('click', function () {
            if (isVerified) return;
            submitAfterVerify = false;
            openModal();
        });

        refreshBtn.addEventListener('click', function () {
            hideError();
            loadChallenge();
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

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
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
