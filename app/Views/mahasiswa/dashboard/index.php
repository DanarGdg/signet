<?php
$user = $user ?? auth_user();
$isConfigured = $isConfigured ?? false;
$recentDocuments = $recentDocuments ?? [];

function formatTanggalIndo($date) {
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $timestamp = strtotime($date);
    return date('d', $timestamp) . ' ' . $bulan[(int)date('n', $timestamp)] . ' ' . date('Y', $timestamp);
}
?>

<div class="dashboard-header" style="margin-bottom: 24px;">
    <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0 0 0px 0; letter-spacing: -0.01em; line-height: 1.2;">
        Selamat datang, <?= e(explode(' ', $user['name'] ?? 'Mahasiswa')[0]) ?>
    </h1>
    <p style="color: #5B6B82; font-size: 14px; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
        Pantau status dokumen dan ajukan tanda tangan dari satu tempat.
    </p>
    <!-- Accent Line Horizontal -->
    <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
</div>

<?php if (!$isConfigured): ?>
<!-- State Belum Atur PIN & TTD (Figma Node #52:484 & #52:574) -->
<div class="unconfigured-alert-banner" style="background: #F0F9FC; border: 1px solid #0C7D9E; border-left: 4px solid #0C7D9E; border-radius: 4px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05); gap: 16px; flex-wrap: wrap;">
    <div style="display: flex; align-items: center; gap: 11px;">
        <div style="width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="8" stroke="#0C7D9E" stroke-width="1.5"/>
                <path d="M9 5V9.5M9 12.5V13" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </div>
        <span style="font-size: 16px; line-height: 22px; color: #064559; font-weight: 400; font-family: var(--font-family);">
            Atur tanda tangan dan PIN Anda agar dapat menandatangani dokumen sendiri.
        </span>
    </div>
    <a href="<?= base_url('/settings/signature') ?>" style="background: #0C7D9E; color: #FFFFFF; font-size: 16px; font-weight: 600; line-height: 22px; padding: 10px 20px; border-radius: 4px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05); transition: background 0.2s;" onmouseover="this.style.background='#096580'" onmouseout="this.style.background='#0C7D9E'">
        Atur Sekarang
        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" style="margin-left: 2px;">
            <path d="M2.5 7H11.5M11.5 7L7.5 3M11.5 7L7.5 11" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </a>
</div>
<?php endif; ?>

<!-- 3 Quick Action Cards (Figma #52:92 - #52:106) -->
<div class="quick-action-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 32px;">
    <!-- Card 1: Ajukan Dokumen (Node #52:93) -->
    <a href="<?= base_url('/submissions/create') ?>" class="quick-action-card active-card">
        <div class="action-icon-box">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M16 55C11.5879 55 7.81818 53.4906 4.69091 50.4719C1.56364 47.4531 0 43.7635 0 39.4031C0 35.6656 1.13939 32.3354 3.41818 29.4125C5.69697 26.4896 8.67879 24.6208 12.3636 23.8063C13.5758 19.3979 16 15.8281 19.6364 13.0969C23.2727 10.3656 27.3939 9 32 9C37.6727 9 42.4848 10.9526 46.4364 14.8578C50.3879 18.763 52.3636 23.5188 52.3636 29.125C55.7091 29.5083 58.4848 30.9339 60.6909 33.4016C62.897 35.8693 64 38.7563 64 42.0625C64 45.6562 62.7273 48.7109 60.1818 51.2266C57.6364 53.7422 54.5455 55 50.9091 55H34.9091C33.3091 55 31.9394 54.437 30.8 53.3109C29.6606 52.1849 29.0909 50.8312 29.0909 49.25V34.4438L24.4364 38.9L20.3636 34.875L32 23.375L43.6364 34.875L39.5636 38.9L34.9091 34.4438V49.25H50.9091C52.9455 49.25 54.6667 48.5552 56.0727 47.1656C57.4788 45.776 58.1818 44.075 58.1818 42.0625C58.1818 40.05 57.4788 38.349 56.0727 36.9594C54.6667 35.5698 52.9455 34.875 50.9091 34.875H46.5455V29.125C46.5455 25.1479 45.1273 21.7578 42.2909 18.9547C39.4545 16.1516 36.0242 14.75 32 14.75C27.9758 14.75 24.5455 16.1516 21.7091 18.9547C18.8727 21.7578 17.4545 25.1479 17.4545 29.125H16C13.1879 29.125 10.7879 30.1073 8.8 32.0719C6.81212 34.0365 5.81818 36.4083 5.81818 39.1875C5.81818 41.9667 6.81212 44.3385 8.8 46.3031C10.7879 48.2677 13.1879 49.25 16 49.25H23.2727V55H16Z" fill="currentColor"/>
            </svg>
        </div>
        <div class="action-card-text">
            Saya ingin mengajukan<br>dokumen untuk ditandatangani
        </div>
    </a>

    <!-- Card 2: Unduh Template (Node #52:97) -->
    <a href="<?= base_url('/templates') ?>" class="quick-action-card">
        <div class="action-icon-box">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M32 48L12 28L17.6 22.2L28 32.6V0H36V32.6L46.4 22.2L52 28L32 48ZM8 64C5.8 64 3.91667 63.2167 2.35 61.65C0.783333 60.0833 0 58.2 0 56V44H8V56H56V44H64V56C64 58.2 63.2167 60.0833 61.65 61.65C60.0833 63.2167 58.2 64 56 64H8Z" fill="currentColor"/>
            </svg>
        </div>
        <div class="action-card-text">
            Saya ingin mengunduh<br>template dokumen
        </div>
    </a>

    <!-- Card 3: TTD Sendiri (Node #52:102) -->
    <a href="<?= base_url('/self-sign') ?>" class="quick-action-card">
        <div class="action-icon-box">
            <svg width="64" height="67" viewBox="0 0 64 67" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M33.6842 67V56.6987L52.2947 38.2737C52.8 37.7712 53.3614 37.4083 53.979 37.185C54.5965 36.9617 55.214 36.85 55.8316 36.85C56.5053 36.85 57.1509 36.9756 57.7684 37.2269C58.386 37.4781 58.9474 37.855 59.4526 38.3575L62.5684 41.4562C63.0176 41.9587 63.3684 42.5171 63.6211 43.1312C63.8737 43.7454 64 44.3596 64 44.9737C64 45.5879 63.8877 46.216 63.6632 46.8581C63.4386 47.5002 63.0737 48.0725 62.5684 48.575L44.0421 67H33.6842ZM38.7368 61.975H41.9368L52.1263 51.7575L50.6105 50.1662L49.0105 48.6587L38.7368 58.7925V61.975ZM6.73684 67C4.88421 67 3.29825 66.344 1.97895 65.0319C0.659649 63.7198 0 62.1425 0 60.3V6.7C0 4.8575 0.659649 3.28021 1.97895 1.96812C3.29825 0.656041 4.88421 0 6.73684 0H33.6842L53.8947 20.1V30.15H47.1579V23.45H30.3158V6.7H6.73684V60.3H26.9474V67H6.73684ZM50.6105 50.1662L49.0105 48.6587L52.1263 51.7575L50.6105 50.1662Z" fill="currentColor"/>
            </svg>
        </div>
        <div class="action-card-text">
            Saya ingin menandatangani<br>dokumen sendiri
        </div>
    </a>
</div>

<!-- Dokumen Terbaru Table Section (Figma #52:2) -->
<div class="card recent-docs-card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2 style="font-size: 20px; font-weight: 700; color: #191C1F; margin: 0;">Dokumen Terbaru</h2>
        <a href="<?= base_url('/my-documents/in-progress') ?>" style="font-size: 16px; font-weight: 600; color: #0C7D9E; text-decoration: none; transition: color 0.2s;" onmouseover="this.style.color='#096580'" onmouseout="this.style.color='#0C7D9E'">
            Lihat semua
        </a>

    </div>

    <div class="table-responsive" style="overflow-x: auto;">
        <table class="table-signet" style="width: max-content; min-width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 200px;">Nama dokumen</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 150px;">NO. PENGAJUAN</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 180px;">NO. DOKUMEN SAH</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 150px;">Tanggal diajukan</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 150px;">Posisi saat ini</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 150px;">Penandatangan</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 120px;">Progres</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 120px;">Status</th>
                    <th style="padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap; min-width: 120px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentDocuments)): ?>
                    <tr>
                        <td colspan="9" style="padding: 36px; text-align: center; color: #94A3B8; font-size: 14px;">
                            Belum ada dokumen yang diajukan. Mulai dengan membuat pengajuan baru.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentDocuments as $doc): ?>
                    <tr style="border-bottom: 1px solid #F1F5F9;">
                        <td style="padding: 18px 24px; font-weight: 600; color: #1E293B; font-size: 16px; min-width: 200px;"><?= e($doc['title'] ?? 'Dokumen') ?></td>
                        <td style="padding: 18px 24px; color: #64748B; font-family: monospace; font-size: 16px; white-space: nowrap; min-width: 150px;"><?= e($doc['tracking_number'] ?? '-') ?></td>
                        <td style="padding: 18px 24px; color: #0B1F3A; font-family: monospace; font-size: 16px; font-weight: 600; white-space: nowrap; min-width: 180px;"><?= !empty($doc['letter_number']) ? e($doc['letter_number']) : '-' ?></td>
                        <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap; min-width: 150px;"><?= formatTanggalIndo($doc['created_at']) ?></td>
                        <td style="padding: 18px 24px; min-width: 150px;">
                            <?php
                                $positionLabel = trim((string) ($doc['current_step_label'] ?? ''));
                                if ($positionLabel === '') {
                                    $positionLabel = match ($doc['status'] ?? '') {
                                        'signed' => 'Selesai',
                                        'revision_needed', 'rejected' => 'Perlu Revisi',
                                        default => 'Belum ditentukan',
                                    };
                                }
                            ?>
                            <span style="display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; background: #E0F2FE; color: #0369A1; font-size: 13px; font-weight: 600;">
                                <?= e($positionLabel) ?>
                            </span>
                        </td>
                        <td style="padding: 18px 24px; min-width: 150px;">
                            <?php $signerRoles = array_values(array_filter(array_map('trim', explode('|', (string) ($doc['target_signer_roles'] ?? ''))))); ?>
                            <?php if ($signerRoles !== []): ?>
                                <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                    <?php foreach ($signerRoles as $role): ?>
                                        <span style="display: inline-flex; align-items: center; padding: 5px 10px; border-radius: 999px; background: #F1F5F9; color: #475569; font-size: 13px; font-weight: 600;">
                                            <?= e($role) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span style="color: #94A3B8;">-</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 18px 24px; color: #475569; font-size: 16px; white-space: nowrap; min-width: 120px;">Langkah <?= (int)($doc['current_step'] ?? 1) ?> dari 4</td>
                        <td style="padding: 18px 24px; min-width: 120px;">
                            <?php
                                $status = $doc['status'] ?? 'checking_staff';
                                $badgeStyle = match($status) {
                                    'checking_staff'   => 'background: #E0F2FE; color: #0369A1;',
                                    'in_verification'  => 'background: #FEF3C7; color: #B45309;',
                                    'waiting_signature'=> 'background: #FEF3C7; color: #B45309;',
                                    'revision_needed'  => 'background: #FEE2E2; color: #B91C1C;',
                                    'signed'           => 'background: #DCFCE7; color: #15803D;',
                                    default            => 'background: #F1F5F9; color: #475569;',
                                };
                                $statusLabel = match($status) {
                                    'checking_staff'   => 'Diperiksa TU',
                                    'in_verification'  => 'Menunggu Verifikasi',
                                    'waiting_signature'=> 'Menunggu TTD',
                                    'revision_needed'  => 'Perlu Revisi',
                                    'signed'           => 'Selesai',
                                    default            => 'Diperiksa TU',
                                };
                            ?>
                            <span style="display: inline-block; padding: 6px 12px; border-radius: 4px; font-size: 14px; font-weight: 600; <?= $badgeStyle ?>">
                                <?= $statusLabel ?>
                            </span>
                        </td>
                        <td style="padding: 18px 24px; white-space: nowrap; min-width: 120px; text-align: center;">
                            <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" title="Lihat Detail" aria-label="Lihat Detail" style="display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; background: #0C7D9E; border: 1px solid #0C7D9E; color: #FFFFFF; text-decoration: none; border-radius: 4px; transition: all 0.2s;" onmouseover="this.style.background='#096580'; this.style.borderColor='#096580'" onmouseout="this.style.background='#0C7D9E'; this.style.borderColor='#0C7D9E'">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
