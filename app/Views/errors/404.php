<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
</head>
<body style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: var(--bg-content); padding: 16px;">
    <div class="card error-card" style="max-width: 480px; width: 100%; text-align: center;">
        <div class="error-code" style="font-weight: 800; color: var(--primary); line-height: 1;">404</div>
        <h2 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin-top: 16px;">Halaman Tidak Ditemukan</h2>
        <p style="color: var(--text-secondary); font-size: 14px; margin-top: 8px; line-height: 1.5;">
            Tautan yang Anda tuju mungkin salah, telah dipindahkan, atau belum tersedia.
        </p>
        <div style="margin-top: 24px;">
            <a href="<?= base_url('/dashboard') ?>" class="btn btn-primary">Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
