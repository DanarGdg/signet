<?php
/**
 * View: Master Admin — Beranda
 * Sesuai Desain Figma Node #395:2
 *
 * @var string $title
 * @var int    $jurusanCount
 * @var int    $prodiCount
 * @var int    $userTotalCount
 * @var int    $userActiveCount
 * @var int    $userInactiveCount
 * @var int    $docMonthCount
 * @var int    $kosongCount
 * @var int    $pltExpiringCount
 * @var array  $recentLogs
 */
$bulanIndo = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
$periodeLabel = $bulanIndo[(int) date('n')] . ' ' . date('Y');
?>
<div class="admin-page-container">
    <!-- Judul Halaman -->
    <header class="admin-page-header">
        <h1 class="admin-page-title">Beranda</h1>
        <p class="admin-page-desc">Ringkasan administrasi dan hal yang perlu ditindaklanjuti di seluruh jurusan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <!-- Periode Ringkasan Pill -->
    <div class="admin-period-badge">
        <span><?= e($periodeLabel) ?> · Seluruh jurusan</span>
    </div>

    <!-- 3 Stat Metric Cards -->
    <section class="admin-stats-grid">
        <!-- Card 1: Jumlah Jurusan -->
        <div class="admin-stat-card">
            <span class="admin-stat-label">Jumlah jurusan</span>
            <div class="admin-stat-number"><?= (int) $jurusanCount ?></div>
            <span class="admin-stat-subtext"><?= (int) $prodiCount ?> program studi terdaftar</span>
        </div>

        <!-- Card 2: Pengguna Aktif / Total -->
        <div class="admin-stat-card">
            <span class="admin-stat-label">Total Pengguna</span>
            <div class="admin-stat-number"><?= number_format($userTotalCount, 0, ',', '.') ?></div>
            <span class="admin-stat-subtext">Mahasiswa, dosen, dan staff TU</span>
        </div>

        <!-- Card 3: Dokumen Bulan Ini -->
        <div class="admin-stat-card">
            <span class="admin-stat-label">Total dokumen bulan ini</span>
            <div class="admin-stat-number"><?= number_format($docMonthCount, 0, ',', '.') ?></div>
            <span class="admin-stat-subtext" style="color: transparent;">&nbsp;</span>
        </div>
    </section>

    <!-- Card: Perlu Perhatian -->
    <section class="admin-card admin-attention-card">
        <div class="admin-card-header" style="margin-bottom: 16px;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <h2 class="admin-card-title">Perlu perhatian</h2>
                <span class="admin-category-badge">Tindak lanjut</span>
            </div>
        </div>

        <div class="admin-attention-list">
            <!-- Item 1: Jabatan kosong -->
            <div class="admin-attention-item">
                <div class="admin-attention-text">
                    <h3 class="admin-attention-title text-danger">Jabatan kosong</h3>
                    <p class="admin-attention-desc">Tetapkan pemegang agar persetujuan dokumen tidak tertunda.</p>
                </div>
                <a href="<?= base_url('/admin/jabatan?status=kosong') ?>" class="admin-attention-link">
                    <span><?= (int) $kosongCount ?> jabatan</span>
                    <span class="arrow">&rarr;</span>
                </a>
            </div>

            <!-- Item 2: Plt segera berakhir -->
            <div class="admin-attention-item">
                <div class="admin-attention-text">
                    <h3 class="admin-attention-title text-warning">Plt segera berakhir</h3>
                    <p class="admin-attention-desc"><?= (int) $pltExpiringCount ?> penugasan berakhir dalam 14 hari ke depan.</p>
                </div>
                <a href="<?= base_url('/admin/jabatan?status=plt') ?>" class="admin-attention-link">
                    <span><?= (int) $pltExpiringCount ?> penugasan</span>
                    <span class="arrow">&rarr;</span>
                </a>
            </div>

            <!-- Item 3: Akun nonaktif -->
            <div class="admin-attention-item">
                <div class="admin-attention-text">
                    <h3 class="admin-attention-title text-muted">Akun nonaktif</h3>
                    <p class="admin-attention-desc">Tinjau akun yang tidak lagi memiliki akses sistem.</p>
                </div>
                <a href="<?= base_url('/admin/pengguna?status=nonaktif') ?>" class="admin-attention-link">
                    <span><?= (int) $userInactiveCount ?> akun</span>
                    <span class="arrow">&rarr;</span>
                </a>
            </div>
        </div>
    </section>

    <!-- Card: Aktivitas Terbaru Lintas Jurusan -->
    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Aktivitas terbaru lintas jurusan</h2>
            <a href="<?= base_url('/admin/log-audit') ?>" class="admin-callout-link" style="font-size: 14px;">
                Lihat Log Audit &rarr;
            </a>
        </div>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 220px;">WAKTU</th>
                        <th style="width: 220px;">PELAKU</th>
                        <th>AKTIVITAS</th>
                        <th style="width: 160px;">JURUSAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recentLogs)): ?>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td style="color: #64748B; font-size: 14px;">
                                    <?= date('d M Y · H.i', strtotime($log['created_at'])) ?>
                                </td>
                                <td>
                                    <strong style="color: #0B1F3A;"><?= e($log['user_name'] ?? 'Pengguna') ?></strong>
                                </td>
                                <td>
                                    <span><?= e($log['action']) ?></span>
                                    <?php if (!empty($log['description'])): ?>
                                        <div style="font-size: 13px; color: #64748B; margin-top: 2px;"><?= e($log['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: #0C7D9E;"><?= e($log['unit_code'] ?? ($log['unit_name'] ?? 'Semua')) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: #94A3B8; padding: 32px;">
                                Belum ada catatan aktivitas terbaru.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
