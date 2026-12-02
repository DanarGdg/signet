<?php
/**
 * View Index Minta Surat Dosen (Figma #521:1009, #518:2, #520:248)
 *
 * Variables:
 * - $requests: array list permintaan dosen
 * - $counts: array total per status ('aktif', 'selesai', 'ditolak')
 * - $tab: string active tab ('aktif', 'selesai', 'ditolak')
 * - $user: array user data
 */

$formatIndoDate = function (?string $dateStr): string {
    if (empty($dateStr)) return '-';
    $time = strtotime($dateStr);
    if (!$time) return '-';
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $day = date('j', $time);
    $month = $bulanIndo[(int)date('n', $time)] ?? date('F', $time);
    $year = date('Y', $time);
    return "{$day} {$month} {$year}";
};
?>
<style>
@media (max-width: 768px) {
    .minta-surat-tabs {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 0 4px !important;
    }
    .minta-surat-tabs a {
        white-space: nowrap;
        padding: 10px 14px !important;
        font-size: 14px !important;
    }
    .minta-surat-status-col {
        align-items: flex-start !important;
        min-width: 0 !important;
        width: 100%;
    }
}
@media (max-width: 576px) {
    .minta-surat-header > div:last-child,
    .minta-surat-header > div:last-child a {
        width: 100%;
        justify-content: center;
    }
    .minta-surat-empty {
        padding: 28px 16px !important;
    }
    .minta-surat-card {
        padding: 16px !important;
    }
}
</style>
<div class="minta-surat-container" style="display: flex; flex-direction: column; gap: 24px;">

    <!-- 1. Header Page (Figma #521:1097 & #518:90) -->
    <div class="minta-surat-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <h1 style="font-family: 'DM Sans', sans-serif; font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; letter-spacing: -0.01em; line-height: 1.2;">
                Minta Surat
            </h1>
            <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; margin: 4px 0 0 0;">
                Minta Staff TU membuatkan surat. Pantau statusnya di sini.
            </p>
            <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 8px;"></div>
        </div>

        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="<?= base_url('/dosen/minta-surat/create') ?>" style="display: inline-flex; align-items: center; gap: 10px; background-color: #0C7D9E; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; line-height: 22px; padding: 12px 24px; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 1V13M1 7H13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Buat Permintaan</span>
            </a>
        </div>
    </div>

    <!-- 2. Navigasi Tab Status (Figma #521:1109 & #518:102 & #520:348) -->
    <div class="minta-surat-tabs" style="display: flex; align-items: center; gap: 4px; padding: 0 12px; border-bottom: 1px solid #DDE3EC;">
        <!-- Tab Aktif -->
        <a href="<?= base_url('/dosen/minta-surat?tab=aktif') ?>" 
           style="display: inline-flex; align-items: center; gap: 6px; padding: 12px 20px; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'aktif') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: transparent; color: #3F484D;' ?>">
            <span>Aktif</span>
            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; line-height: 12px; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'aktif') ? 'background: rgba(255, 255, 255, 0.2); color: #FFFFFF; font-weight: 600;' : 'background: #0C7D9E; color: #FFFFFF; font-weight: 400;' ?>">
                <?= (int) ($counts['aktif'] ?? 0) ?>
            </span>
        </a>

        <!-- Tab Selesai -->
        <a href="<?= base_url('/dosen/minta-surat?tab=selesai') ?>" 
           style="display: inline-flex; align-items: center; gap: 6px; padding: 12px 20px; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'selesai') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: transparent; color: #3F484D;' ?>">
            <span>Selesai</span>
            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; line-height: 12px; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'selesai') ? 'background: rgba(255, 255, 255, 0.2); color: #FFFFFF; font-weight: 600;' : 'background: #0C7D9E; color: #FFFFFF; font-weight: 400;' ?>">
                <?= (int) ($counts['selesai'] ?? 0) ?>
            </span>
        </a>

        <!-- Tab Ditolak -->
        <a href="<?= base_url('/dosen/minta-surat?tab=ditolak') ?>" 
           style="display: inline-flex; align-items: center; gap: 6px; padding: 12px 20px; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'ditolak') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: transparent; color: #3F484D;' ?>">
            <span>Ditolak</span>
            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; line-height: 12px; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'ditolak') ? 'background: rgba(255, 255, 255, 0.2); color: #FFFFFF; font-weight: 600;' : 'background: #FFDAD6; color: #93000A; font-weight: 400;' ?>">
                <?= (int) ($counts['ditolak'] ?? 0) ?>
            </span>
        </a>
    </div>

    <!-- 3. Daftar Kartu / Empty State -->
    <?php if (empty($requests)): ?>
        <!-- Empty State (Figma #522:1254) -->
        <div class="minta-surat-empty" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 48px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); margin-top: 8px;">
            <div style="max-width: 531px; display: flex; flex-direction: column; align-items: center; gap: 16px;">
                <!-- Icon Lingkaran Teal 70px -->
                <div style="width: 70px; height: 70px; border-radius: 9999px; background: #ECFEFF; display: flex; align-items: center; justify-content: center;">
                    <svg width="25" height="32" viewBox="0 0 25 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M15.5 2H5C3.34315 2 2 3.34315 2 5V27C2 28.6569 3.34315 30 5 30H20C21.6569 30 23 28.6569 23 27V9.5L15.5 2Z" stroke="#0A7088" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M15 2V10H23" stroke="#0A7088" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12.5 16V22M9.5 19H15.5" stroke="#0A7088" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>

                <div style="display: flex; flex-direction: column; align-items: center; gap: 12px;">
                    <h2 style="font-family: 'DM Sans', sans-serif; font-size: 24px; font-weight: 600; color: #1E293B; margin: 0; line-height: 1.3;">
                        Belum ada permintaan surat.
                    </h2>
                    <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B; margin: 0; line-height: 1.5;">
                        Minta Staff TU membuatkan surat, tanpa perlu menghubungi lewat WhatsApp.
                    </p>
                </div>

                <div style="display: flex; justify-content: center; align-items: center; margin-top: 4px;">
                    <a href="<?= base_url('/dosen/minta-surat/create') ?>" style="display: inline-flex; align-items: center; gap: 11px; background-color: #0C7D9E; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; line-height: 22px; padding: 8px 24px; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
                        <svg width="12" height="12" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M7 1V13M1 7H13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Buat Permintaan</span>
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <!-- List of Request Cards (Figma #518:115 & #520:493) -->
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <?php foreach ($requests as $item): ?>
                <?php
                $statusKey = $item['status'] ?? 'baru';
                $isSelesai = ($statusKey === 'selesai');
                $isDitolak = ($statusKey === 'dialihkan' || $statusKey === 'ditolak');

                // Mapping Badge Status sesuai token Figma
                $statusBadgeBg = '#F1F5F9';
                $statusBadgeColor = '#475569';
                $statusBadgeBorder = '#E2E8F0';
                $statusLabel = 'Baru';

                if ($statusKey === 'baru') {
                    $statusBadgeBg = '#F1F5F9';
                    $statusBadgeColor = '#475569';
                    $statusBadgeBorder = '#E2E8F0';
                    $statusLabel = 'Baru';
                } elseif ($statusKey === 'diproses') {
                    $statusBadgeBg = '#FEF3C7';
                    $statusBadgeColor = '#92400E';
                    $statusBadgeBorder = '#FDE68A';
                    $statusLabel = 'Diproses TU';
                } elseif ($statusKey === 'menunggu_info') {
                    $statusBadgeBg = '#FFF7ED';
                    $statusBadgeColor = '#C2410C';
                    $statusBadgeBorder = '#FFEDD5';
                    $statusLabel = 'Menunggu Info';
                } elseif ($statusKey === 'selesai') {
                    $statusBadgeBg = '#ECFDF5';
                    $statusBadgeColor = '#065F46';
                    $statusBadgeBorder = '#A7F3D0';
                    $statusLabel = 'Selesai';
                } elseif ($isDitolak) {
                    $statusBadgeBg = '#FFDAD6';
                    $statusBadgeColor = '#93000A';
                    $statusBadgeBorder = '#FFCDD2';
                    $statusLabel = ($statusKey === 'dialihkan') ? 'Dialihkan' : 'Ditolak';
                }

                $category = $item['document_type_category'] ?? 'Kegiatan';
                $createdAtFormatted = $formatIndoDate($item['created_at'] ?? null);
                $neededByFormatted = $formatIndoDate($item['needed_by'] ?? null);

                // Konfigurasi 4 Tahap Stepper
                $step1 = 'completed'; // Tahap 1: Diminta
                $step2 = 'pending';   // Tahap 2: Diproses TU
                $step3 = 'pending';   // Tahap 3: Surat Diajukan
                $step4 = 'pending';   // Tahap 4: Terkirim ke Anda

                $line1_2 = '#DDE3EC';
                $line2_3 = '#DDE3EC';
                $line3_4 = '#DDE3EC';

                if ($isSelesai) {
                    $step1 = 'completed';
                    $step2 = 'completed';
                    $step3 = 'completed';
                    $step4 = 'completed';
                    $line1_2 = '#0C7D9E';
                    $line2_3 = '#0C7D9E';
                    $line3_4 = '#0C7D9E';
                } elseif ($statusKey === 'baru') {
                    $step1 = 'completed';
                    $step2 = 'active'; // Ring kuning aksen menandakan sedang di proses TU
                    $step3 = 'pending';
                    $step4 = 'pending';
                    $line1_2 = '#DDE3EC';
                    $line2_3 = '#DDE3EC';
                    $line3_4 = '#DDE3EC';
                } elseif ($statusKey === 'diproses' || $statusKey === 'menunggu_info') {
                    $step1 = 'completed';
                    $step2 = 'completed';
                    $step3 = 'active'; // Surat sedang diajukan ke pejabat
                    $step4 = 'pending';
                    $line1_2 = '#0C7D9E';
                    $line2_3 = '#DDE3EC';
                    $line3_4 = '#DDE3EC';
                } elseif ($isDitolak) {
                    $step1 = 'completed';
                    $step2 = 'rejected';
                    $step3 = 'pending';
                    $step4 = 'pending';
                    $line1_2 = '#FFDAD6';
                }
                ?>
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 20px 24px; display: flex; flex-direction: column; gap: 20px; transition: border-color 0.2s ease;">
                    
                    <!-- Top Row: Judul, Kode Permintaan, Kategori, Status (Figma #518:117) -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <h3 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0; line-height: 1.3;">
                                <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" style="color: inherit; text-decoration: none;">
                                    <?= e($item['title'] ?? 'Surat Undangan Workshop') ?>
                                </a>
                            </h3>
                            <div style="display: flex; align-items: center; gap: 8px; font-family: 'DM Sans', sans-serif; font-size: 16px; color: #5B6B82; flex-wrap: wrap;">
                                <span style="font-weight: 500; color: #5B6B82;"><?= e($item['request_code'] ?? 'PMT-2026-0026') ?></span>
                                <span>•</span>
                                <span style="font-weight: 400; color: #5B6B82;">Diminta <?= e($createdAtFormatted) ?></span>
                            </div>
                        </div>

                        <!-- Badges: Kategori & Status (Figma #518:125) -->
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: #ECFEFF; color: #155E75; border: 1px solid #CFFAFE; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; padding: 4px 10px; border-radius: 6px;">
                                <?= e($category) ?>
                            </span>
                            <span style="background: <?= $statusBadgeBg ?>; color: <?= $statusBadgeColor ?>; border: 1px solid <?= $statusBadgeBorder ?>; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; padding: 4px 10px; border-radius: 6px;">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Middle Row: Ditujukan Ke & Dibutuhkan (Figma #518:130) -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <!-- Ditujukan Ke -->
                        <div style="display: flex; align-items: center; gap: 8px; font-family: 'DM Sans', sans-serif; font-size: 14px; color: #475569;">
                            <svg width="17" height="12" viewBox="0 0 17 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M12 11V9.5C12 8.39543 11.1046 7.5 10 7.5H4C2.89543 7.5 2 8.39543 2 9.5V11" stroke="#64748B" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="7" cy="3.5" r="2.5" stroke="#64748B" stroke-width="1.5"/>
                                <path d="M15 11V9.8C14.9984 8.97407 14.4754 8.23945 13.7 7.95" stroke="#64748B" stroke-width="1.5" stroke-linecap="round"/>
                                <path d="M10.5 1.2C11.2359 1.48834 11.7589 2.22292 11.7605 3.04886C11.7621 3.8748 11.242 4.61114 10.5 4.90325" stroke="#64748B" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                            <span>Ditujukan ke <strong style="font-weight: 600; color: #1E293B;"><?= e($item['directed_to'] ?? 'Admin Prodi Teknik Informatika') ?></strong></span>
                        </div>

                        <!-- Dibutuhkan Deadline -->
                        <div style="display: flex; align-items: center; gap: 6px; font-family: 'DM Sans', sans-serif; font-size: 14px; color: #475569;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>Dibutuhkan</span>
                            <span style="font-weight: 500; color: #EA580C;"><?= e($neededByFormatted) ?></span>
                        </div>
                    </div>

                    <!-- Horizontal Progress Stepper 4 Tahap (Figma #518:141 & #520:508) -->
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; position: relative; width: 100%; margin-top: 4px;">
                        
                        <!-- Step 1: Diminta -->
                        <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 7px; flex: 1;">
                            <div style="display: flex; align-items: center; width: 100%;">
                                <!-- Circle 1 -->
                                <div style="width: 32px; height: 32px; border-radius: 9999px; background: #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #0C7D9E; display: flex; align-items: center; justify-content: center;">
                                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                </div>
                                <!-- Connector 1 -> 2 -->
                                <div style="flex: 1; height: 2px; background: <?= $line1_2 ?>; margin: 0 4px;"></div>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0A7088; padding-left: 2px;">
                                Diminta
                            </span>
                        </div>

                        <!-- Step 2: Diproses TU -->
                        <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 7px; flex: 1;">
                            <div style="display: flex; align-items: center; width: 100%;">
                                <!-- Circle 2 -->
                                <?php if ($step2 === 'completed'): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #0C7D9E; display: flex; align-items: center; justify-content: center;">
                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                <?php elseif ($step2 === 'active'): ?>
                                    <!-- Ring Kuning PBL #FFCC00 (Figma #518:154) -->
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #FFCC00; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #FFFFFF; display: flex; align-items: center; justify-content: center;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 14px; line-height: 22px; color: #FFFFFF;">2</span>
                                        </div>
                                    </div>
                                <?php elseif ($step2 === 'rejected'): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #FFDAD6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #BA1A1A; display: flex; align-items: center; justify-content: center;">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M9 3L3 9M3 3L9 9" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #DDE3EC; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #F1F5FA; display: flex; align-items: center; justify-content: center;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 16px; line-height: 22px; color: #8A97AB;">2</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <!-- Connector 2 -> 3 -->
                                <div style="flex: 1; height: 2px; background: <?= $line2_3 ?>; margin: 0 4px;"></div>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0A7088;">
                                Diproses TU
                            </span>
                        </div>

                        <!-- Step 3: Surat Diajukan -->
                        <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 7px; flex: 1;">
                            <div style="display: flex; align-items: center; width: 100%;">
                                <!-- Circle 3 -->
                                <?php if ($step3 === 'completed'): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #0C7D9E; display: flex; align-items: center; justify-content: center;">
                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                <?php elseif ($step3 === 'active'): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #FFCC00; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #FFFFFF; display: flex; align-items: center; justify-content: center;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 14px; line-height: 22px; color: #FFFFFF;">3</span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #DDE3EC; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #F1F5FA; display: flex; align-items: center; justify-content: center;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 16px; line-height: 22px; color: #8A97AB;">3</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <!-- Connector 3 -> 4 -->
                                <div style="flex: 1; height: 2px; background: <?= $line3_4 ?>; margin: 0 4px;"></div>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0A7088;">
                                Surat Diajukan
                            </span>
                        </div>

                        <!-- Step 4: Terkirim ke Anda -->
                        <div class="minta-surat-status-col" style="display: flex; flex-direction: column; align-items: flex-end; gap: 7px; flex-shrink: 0; min-width: 120px;">
                            <div style="display: flex; align-items: center; justify-content: flex-end; width: 100%;">
                                <!-- Circle 4 -->
                                <?php if ($step4 === 'completed'): ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #0C7D9E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #0C7D9E; border: 1px solid #0C7D9E; display: flex; align-items: center; justify-content: center;">
                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div style="width: 32px; height: 32px; border-radius: 9999px; background: #DDE3EC; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #F1F5FA; display: flex; align-items: center; justify-content: center;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 16px; line-height: 22px; color: #8A97AB;">4</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0A7088; text-align: right;">
                                Terkirim ke Anda
                            </span>
                        </div>

                    </div>

                    <!-- Card Footer: Divider + Aksi (Figma #518:177 & #520:548) -->
                    <div style="border-top: 1px solid #DDE3EC; padding-top: 16px; margin-top: 2px;">
                        <?php if ($isSelesai): ?>
                            <!-- Footer Khusus Tab Selesai (Figma #520:548 & #520:625) -->
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                                <!-- Sisi Kiri Info Pengesahan / Pengiriman -->
                                <?php if (!empty($item['is_sent_without_official'])): ?>
                                    <!-- Varian Dikirim Langsung (Figma #520:647) -->
                                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px; background: rgba(226, 232, 240, 0.8); border-radius: 4px; padding: 4px 8px;">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#334155" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"></polyline>
                                            </svg>
                                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; color: #334155;">Dikirim langsung</span>
                                        </div>
                                        <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 400; color: #64748B;">
                                            Tanpa tanda tangan pejabat dan tanpa nomor dokumen.
                                        </span>
                                    </div>
                                <?php else: ?>
                                    <!-- Varian Dengan Nomor Dokumen & Tanda Tangan (Figma #520:549) -->
                                    <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                                        <!-- Nomor Dokumen -->
                                        <div style="display: flex; flex-direction: column; gap: 4px; padding-right: 20px; border-right: 1px solid #DDE3EC;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #94A3B8; line-height: 16px;">Nomor dokumen:</span>
                                            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 4px; padding: 4px 8px; font-family: 'IBM Plex Mono', monospace; font-size: 16px; color: #1E293B; line-height: 16px;">
                                                <?= e($item['document_number'] ?? $item['related_submission_code'] ?? ($item['request_code'] ?? '-')) ?>
                                            </div>
                                        </div>
                                        <!-- Ditandatangani -->
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #94A3B8; line-height: 16px;">Ditandatangani:</span>
                                            <?php
                                                $sentDateFormatted = $formatIndoDate($item['sent_at'] ?? ($item['updated_at'] ?? ($item['created_at'] ?? null)));
                                                $signedByText = $item['signed_by_info'] ?? ((!empty($item['signer_role']) ? $item['signer_role'] : 'Pejabat') . ' · ' . $sentDateFormatted);
                                            ?>
                                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; color: #334155;">
                                                <?= e($signedByText) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Sisi Kanan Tombol Aksi: Unduh Surat, Gear, Detail (Figma #520:557) -->
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <a href="<?= base_url('/dosen/minta-surat/' . e($item['id']) . '/download') ?>" style="display: inline-flex; align-items: center; gap: 6px; background-color: #0C7D9E; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; padding: 10px 16px; border-radius: 4px; text-decoration: none; transition: opacity 0.2s ease;">
                                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M7 1.5V9.5M7 9.5L4 6.5M7 9.5L10 6.5M2 11.5H12" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        <span>Unduh Surat</span>
                                    </a>
                                    <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" title="Pengaturan Dokumen" style="display: inline-flex; align-items: center; justify-content: center; width: 37px; height: 42px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; text-decoration: none; color: #0C7D9E;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="3"></circle>
                                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                        </svg>
                                    </a>
                                    <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; color: #0C7D9E; text-decoration: none; padding: 10px 16px;">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Footer Tab Aktif & Ditolak: Link "Lihat Detail →" di Kanan (Figma #518:177) -->
                            <div style="display: flex; justify-content: flex-end; align-items: center;">
                                <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" style="display: inline-flex; align-items: center; gap: 4px; color: #0C7D9E; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; text-decoration: none; transition: gap 0.2s ease;">
                                    <span>Lihat Detail</span>
                                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M2.5 6H9.5M9.5 6L6.5 3M9.5 6L6.5 9" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
