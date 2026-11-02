<div class="auth-card">
    <div class="auth-header">
        <h1 class="auth-brand">SIGNET</h1>
        <p class="auth-subtitle">Sistem Tanda Tangan Elektronik & Watermark Kampus</p>
    </div>

    <?php include BASE_PATH . '/app/Views/components/alert.php'; ?>

    <form action="<?= base_url('/login') ?>" method="POST">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="identifier">Email atau NIM</label>
            <input 
                type="text" 
                id="identifier" 
                name="identifier" 
                class="form-control" 
                placeholder="4332301001 atau nama@politeknik.ac.id" 
                value="<?= e(old('identifier')) ?>" 
                required 
                autofocus
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                class="form-control" 
                placeholder="••••••••" 
                required
            >
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 8px; font-size: 15px;">
            Masuk ke Akun
        </button>
    </form>

    <div class="auth-footer">
        Belum memiliki akun? <a href="<?= base_url('/register') ?>">Daftar Mahasiswa</a>
    </div>

    <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--stroke); font-size: 12px; color: var(--text-muted); text-align: center;">
        <p><strong>Akun Demo:</strong></p>
        <p>Mahasiswa: <code>mahasiswa@politeknik.ac.id</code> / <code>password123</code></p>
    </div>
</div>
