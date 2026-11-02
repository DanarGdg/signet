<?php
$user = $user ?? auth_user();
?>
<div class="dashboard-header" style="margin-bottom: 28px;">
    <h1 style="font-size: 26px; font-weight: 700; color: var(--text-primary);">
        Selamat Datang, <?= e($user['name'] ?? 'Mahasiswa') ?> 👋
    </h1>
    <p style="color: var(--text-secondary); font-size: 14px; margin-top: 4px;">
        Kelola pengajuan tanda tangan dokumen akademik Anda dengan aman dan cepat di SIGNET.
    </p>
</div>

<!-- Quick Stat / Security Check Cards -->
<div class="stat-card-grid">
    <div class="stat-card" style="border-left: 4px solid <?= !empty($user['pin_hash']) ? 'var(--success)' : 'var(--warning)' ?>;">
        <div class="stat-icon" style="background: <?= !empty($user['pin_hash']) ? 'var(--success-light)' : 'var(--warning-light)' ?>; color: <?= !empty($user['pin_hash']) ? 'var(--success)' : 'var(--warning-dark)' ?>;">
            🔒
        </div>
        <div>
            <div class="stat-label">Keamanan PIN</div>
            <div style="font-size: 16px; font-weight: 700; margin: 4px 0;">
                <?= !empty($user['pin_hash']) ? 'Sudah Diatur' : 'Belum Diatur' ?>
            </div>
            <a href="<?= base_url('/settings/signature') ?>" style="font-size: 12px; font-weight: 600;">
                <?= !empty($user['pin_hash']) ? 'Ubah PIN &rarr;' : 'Atur PIN Sekarang &rarr;' ?>
            </a>
        </div>
    </div>

    <div class="stat-card" style="border-left: 4px solid <?= !empty($user['signature_image']) ? 'var(--success)' : 'var(--warning)' ?>;">
        <div class="stat-icon" style="background: <?= !empty($user['signature_image']) ? 'var(--success-light)' : 'var(--warning-light)' ?>; color: <?= !empty($user['signature_image']) ? 'var(--success)' : 'var(--warning-dark)' ?>;">
            ✍️
        </div>
        <div>
            <div class="stat-label">Spesimen Tanda Tangan</div>
            <div style="font-size: 16px; font-weight: 700; margin: 4px 0;">
                <?= !empty($user['signature_image']) ? 'Tersedia' : 'Belum Ada' ?>
            </div>
            <a href="<?= base_url('/settings/signature') ?>" style="font-size: 12px; font-weight: 600;">
                <?= !empty($user['signature_image']) ? 'Lihat TTD &rarr;' : 'Buat TTD Sekarang &rarr;' ?>
            </a>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            📄
        </div>
        <div>
            <div class="stat-label">Dokumen Aktif</div>
            <div class="stat-value">0</div>
            <span style="font-size: 12px; color: var(--text-muted);">Dalam proses verifikasi</span>
        </div>
    </div>
</div>

<!-- Welcome Onboarding Card -->
<div class="card" style="margin-bottom: 28px;">
    <h3 style="font-size: 18px; font-weight: 600; color: var(--text-primary); margin-bottom: 12px;">
        Panduan Memulai Pengajuan Dokumen
    </h3>
    <p style="font-size: 14px; color: var(--text-secondary); line-height: 1.6; margin-bottom: 20px;">
        Untuk melakukan permohonan tanda tangan elektronik, pastikan Anda telah melengkapi spesimen tanda tangan dan PIN keamanan 6 digit di menu pengaturan.
    </p>

    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
        <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary">
            <span>📤</span> Ajukan Dokumen Baru
        </a>
        <a href="<?= base_url('/templates') ?>" class="btn btn-outline">
            <span>📑</span> Unduh Template Dokumen
        </a>
    </div>
</div>
