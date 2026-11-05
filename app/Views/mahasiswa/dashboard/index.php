<?php
$user = $user ?? auth_user();
$isConfigured = $isConfigured ?? false;
$recentDocuments = $recentDocuments ?? [];
?>

<div class="dashboard-header" style="margin-bottom: 24px;">
    <h1 style="font-size: 26px; font-weight: 700; color: #191C1F; margin-bottom: 6px;">
        Selamat datang, <?= e(explode(' ', $user['name'] ?? 'Mahasiswa')[0]) ?>
    </h1>
    <p style="color: #6C7278; font-size: 14px; margin: 0;">
        Pantau status dokumen dan ajukan tanda tangan dari satu tempat.
    </p>
</div>

<?php if (!$isConfigured): ?>
<!-- State Belum Atur PIN & TTD (Figma #52:484) -->
<div class="warning-banner-golden" style="background: #FFFBEB; border: 1px solid #FDE68A; border-radius: 10px; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div style="display: flex; align-items: center; gap: 12px;">
        <img src="<?= asset('assets/icons/icon_info.svg') ?>" style="width: 20px; height: 20px;" alt="Peringatan">
        <span style="font-size: 14px; color: #92400E; font-weight: 500;">
            Atur tanda tangan dan PIN Anda agar dapat menandatangani dokumen sendiri.
        </span>
    </div>
    <a href="<?= base_url('/settings/signature') ?>" class="btn-warning-gold" style="background: #FFCC00; color: #001E40; font-size: 13px; font-weight: 700; padding: 8px 16px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; white-space: nowrap;">
        Atur Sekarang
    </a>
</div>
<?php endif; ?>

<!-- 3 Quick Action Cards (Figma #52:92 - #52:106) -->
<div class="quick-action-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 32px;">
    <!-- Card 1: Ajukan Dokumen (Node #52:93) -->
    <a href="<?= base_url('/submissions/create') ?>" class="quick-action-card active-card">
        <div class="action-icon-box">
            <img src="<?= asset('assets/icons/icon_cta_ajukan.svg') ?>" style="width: 64px; height: 46px;" alt="Ajukan">
        </div>
        <div class="action-card-text">
            Saya ingin mengajukan<br>dokumen untuk ditandatangani
        </div>
    </a>

    <!-- Card 2: Unduh Template (Node #52:97) -->
    <a href="<?= base_url('/templates') ?>" class="quick-action-card">
        <div class="action-icon-box">
            <img src="<?= asset('assets/icons/icon_cta_template.svg') ?>" style="width: 64px; height: 64px;" alt="Template">
        </div>
        <div class="action-card-text">
            Saya ingin mengunduh<br>template dokumen
        </div>
    </a>

    <!-- Card 3: TTD Sendiri (Node #52:102) -->
    <a href="<?= base_url('/self-sign') ?>" class="quick-action-card">
        <div class="action-icon-box">
            <img src="<?= asset('assets/icons/icon_cta_ttd_sendiri.svg') ?>" style="width: 64px; height: 67px;" alt="TTD Mandiri">
        </div>
        <div class="action-card-text">
            Saya ingin menandatangani<br>dokumen sendiri
        </div>
    </a>
</div>

<!-- Dokumen Terbaru Table Section (Figma #52:2) -->
<div class="card recent-docs-card" style="padding: 24px; border-radius: 12px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="font-size: 18px; font-weight: 700; color: #191C1F; margin: 0;">Dokumen Terbaru</h2>
        <a href="<?= base_url('/my-documents/in-progress') ?>" style="font-size: 13px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
            Lihat semua &rarr;
        </a>
    </div>

    <div class="table-responsive" style="overflow-x: auto;">
        <table class="table-signet" style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Nama dokumen</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">NO. PENGAJUAN</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Tanggal diajukan</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Posisi saat ini</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Penandatangan</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Progres</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Status</th>
                    <th style="padding: 12px 14px; font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentDocuments)): ?>
                    <tr>
                        <td colspan="8" style="padding: 36px; text-align: center; color: #94A3B8; font-size: 14px;">
                            Belum ada dokumen yang diajukan. Mulai dengan membuat pengajuan baru.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentDocuments as $doc): ?>
                    <tr style="border-bottom: 1px solid #F1F5F9; font-size: 13px;">
                        <td style="padding: 14px; font-weight: 600; color: #1E293B;"><?= e($doc['title'] ?? 'Dokumen') ?></td>
                        <td style="padding: 14px; color: #64748B; font-family: monospace;"><?= e($doc['tracking_number'] ?? '-') ?></td>
                        <td style="padding: 14px; color: #475569;"><?= date('d M Y', strtotime($doc['created_at'])) ?></td>
                        <td style="padding: 14px; color: #475569;"><?= e($doc['assigned_staff_name'] ?? 'Admin Prodi') ?></td>
                        <td style="padding: 14px; color: #475569;"><?= e($doc['target_signer_name'] ?? 'Kaprodi') ?></td>
                        <td style="padding: 14px; color: #475569;">Langkah <?= (int)($doc['current_step'] ?? 1) ?> dari 4</td>
                        <td style="padding: 14px;">
                            <?php 
                                $status = $doc['status'] ?? 'submitted';
                                $badgeStyle = match($status) {
                                    'checking_staff'   => 'background: #E0F2FE; color: #0369A1;',
                                    'waiting_signature'=> 'background: #FEF3C7; color: #B45309;',
                                    'revision_needed'  => 'background: #FEE2E2; color: #B91C1C;',
                                    'signed'           => 'background: #DCFCE7; color: #15803D;',
                                    default            => 'background: #F1F5F9; color: #475569;',
                                };
                                $statusLabel = match($status) {
                                    'checking_staff'   => 'Diperiksa TU',
                                    'waiting_signature'=> 'Menunggu TTD',
                                    'revision_needed'  => 'Perlu Revisi',
                                    'signed'           => 'Selesai',
                                    default            => 'Diajukan',
                                };
                            ?>
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 50px; font-size: 11px; font-weight: 600; <?= $badgeStyle ?>">
                                <?= $statusLabel ?>
                            </span>
                        </td>
                        <td style="padding: 14px;">
                            <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" style="font-size: 12px; font-weight: 600; color: #0C7D9E; text-decoration: none;">
                                Lihat Detail
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
