<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak</title>
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body style="min-height: 100vh; display: flex; align-items: center; justify-content: center; background-color: var(--bg-content); padding: 20px;">
    <div class="card" style="max-width: 480px; text-align: center; padding: 48px 32px;">
        <div style="font-size: 64px; font-weight: 800; color: var(--danger); line-height: 1;">403</div>
        <h2 style="font-size: 20px; font-weight: 700; color: var(--text-primary); margin-top: 16px;">Akses Ditolak</h2>
        <p style="color: var(--text-secondary); font-size: 14px; margin-top: 8px; line-height: 1.5;">
            Maaf, Anda tidak memiliki izin untuk mengakses halaman ini dengan hak akses akun saat ini.
        </p>
        <div style="margin-top: 24px;">
            <a href="<?= base_url('/dashboard') ?>" class="btn btn-primary">Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
