<?php
/**
 * View Index Minta Surat Dosen (Figma #521:1009 & #518:2)
 *
 * Variables:
 * - $requests: array list permintaan dosen
 * - $counts: array total per status ('aktif', 'selesai', 'ditolak')
 * - $tab: string active tab ('aktif', 'selesai', 'ditolak')
 * - $search: string search keyword
 * - $user: array user data
 */
?>
<div class="minta-surat-container" style="display: flex; flex-direction: column; gap: 24px;">

    <!-- 1. Header Page (Figma #521:1097) -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; letter-spacing: -0.01em;">
                Minta Surat
            </h1>
            <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                Minta Staff TU membuatkan surat. Pantau statusnya di sini.
            </p>
            <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 10px;"></div>
        </div>

        <div style="display: flex; align-items: center; gap: 12px;">
            <a href="<?= base_url('/dosen/minta-surat/create') ?>" style="display: inline-flex; align-items: center; gap: 10px; background-color: #0C7D9E; color: #FFFFFF; font-size: 16px; font-weight: 600; line-height: 22px; padding: 12px 24px; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 1V13M1 7H13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Buat Permintaan</span>
            </a>
        </div>
    </div>

    <!-- 2. Navigasi Tab Status (Figma #521:1109) -->
    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #DDE3EC; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 4px; padding: 0 4px;">
            <!-- Tab Aktif -->
            <a href="<?= base_url('/dosen/minta-surat?tab=aktif' . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>" 
               style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'aktif') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'color: #3F484D; background-color: transparent;' ?>">
                <span>Aktif</span>
                <span style="font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'aktif') ? 'background: rgba(255, 255, 255, 0.2); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                    <?= (int) ($counts['aktif'] ?? 0) ?>
                </span>
            </a>

            <!-- Tab Selesai -->
            <a href="<?= base_url('/dosen/minta-surat?tab=selesai' . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>" 
               style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'selesai') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'color: #3F484D; background-color: transparent;' ?>">
                <span>Selesai</span>
                <span style="font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'selesai') ? 'background: rgba(255, 255, 255, 0.2); color: #FFFFFF;' : 'background: #E2E8F0; color: #475569;' ?>">
                    <?= (int) ($counts['selesai'] ?? 0) ?>
                </span>
            </a>

            <!-- Tab Ditolak -->
            <a href="<?= base_url('/dosen/minta-surat?tab=ditolak' . (!empty($search) ? '&search=' . urlencode($search) : '')) ?>" 
               style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; font-size: 16px; font-weight: 700; text-decoration: none; border-radius: 4px 4px 0 0; transition: all 0.2s ease; <?= ($tab === 'ditolak') ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'color: #3F484D; background-color: transparent;' ?>">
                <span>Ditolak</span>
                <span style="font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px; <?= ($tab === 'ditolak') ? 'background: #FFDAD6; color: #93000A;' : 'background: #FEE2E2; color: #991B1B;' ?>">
                    <?= (int) ($counts['ditolak'] ?? 0) ?>
                </span>
            </a>
        </div>

        <!-- Filter Pencarian Cepat -->
        <form action="<?= base_url('/dosen/minta-surat') ?>" method="GET" style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div style="position: relative; display: flex; align-items: center;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; left: 12px;">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama surat atau kode..." 
                       style="padding: 8px 12px 8px 36px; border: 1px solid #DDE3EC; border-radius: 4px; font-size: 14px; color: #0B1F3A; width: 260px; outline: none; background: #FFFFFF;">
            </div>
            <?php if (!empty($search)): ?>
                <a href="<?= base_url('/dosen/minta-surat?tab=' . e($tab)) ?>" style="font-size: 13px; color: #64748B; text-decoration: none;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- 3. Daftar Kartu / Empty State -->
    <?php if (empty($requests)): ?>
        <!-- Empty State (Figma #522:1254) -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 12px; padding: 64px 24px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05); margin-top: 8px;">
            <div style="width: 70px; height: 70px; border-radius: 9999px; background: #ECFEFF; display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                <svg width="28" height="34" viewBox="0 0 24 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M14 2H6C4.89543 2 4 2.89543 4 4V24C4 25.1046 4.89543 26 6 26H18C19.1046 26 20 25.1046 20 24V8L14 2Z" stroke="#0A7088" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M14 2V8H20" stroke="#0A7088" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <line x1="8" y1="13" x2="16" y2="13" stroke="#0A7088" stroke-width="2" stroke-linecap="round"/>
                    <line x1="8" y1="18" x2="14" y2="18" stroke="#0A7088" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </div>
            <h2 style="font-size: 24px; font-weight: 600; color: #1E293B; margin: 0 0 8px 0;">
                Belum ada permintaan surat.
            </h2>
            <p style="font-size: 14px; color: #64748B; margin: 0 0 24px 0; max-width: 480px; line-height: 1.5;">
                Minta Staff TU membuatkan surat dinas atau tugas, tanpa perlu menghubungi lewat pesan pribadi.
            </p>
            <a href="<?= base_url('/dosen/minta-surat/create') ?>" style="display: inline-flex; align-items: center; gap: 10px; background-color: #0C7D9E; color: #FFFFFF; font-size: 15px; font-weight: 600; padding: 10px 24px; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 1V13M1 7H13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Buat Permintaan Sekarang</span>
            </a>
        </div>
    <?php else: ?>
        <!-- List of Request Cards (Figma #518:89) -->
        <div style="display: flex; flex-direction: column; gap: 16px;">
            <?php foreach ($requests as $item): ?>
                <?php
                // Status styling mapping sesuai token Figma
                $statusKey = $item['status'] ?? 'baru';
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
                } elseif ($statusKey === 'dialihkan' || $statusKey === 'ditolak') {
                    $statusBadgeBg = '#FEF2F2';
                    $statusBadgeColor = '#991B1B';
                    $statusBadgeBorder = '#FECACA';
                    $statusLabel = ($statusKey === 'dialihkan') ? 'Dialihkan' : 'Ditolak';
                }

                $category = $item['document_type_category'] ?? 'Kegiatan';
                $createdAtFormatted = !empty($item['created_at']) ? date('d F Y', strtotime($item['created_at'])) : '-';
                $neededByFormatted = !empty($item['needed_by']) ? date('d F Y', strtotime($item['needed_by'])) : '-';
                ?>
                <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; padding: 20px 24px; display: flex; flex-direction: column; gap: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); transition: border-color 0.2s ease;">
                    <!-- Top Row: Judul, Kode, Badge Kategori & Status -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
                        <div style="display: flex; flex-direction: column; gap: 6px;">
                            <h3 style="font-size: 18px; font-weight: 600; color: #064559; margin: 0; line-height: 1.3;">
                                <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" style="color: inherit; text-decoration: none;">
                                    <?= e($item['title'] ?? 'Surat Dinas') ?>
                                </a>
                            </h3>
                            <div style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #5B6B82; flex-wrap: wrap;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-weight: 600; color: #0B1F3A;"><?= e($item['request_code'] ?? 'PMT-2026-XXXX') ?></span>
                                <span>•</span>
                                <span>Diajukan <?= e($createdAtFormatted) ?></span>
                                <?php if (!empty($item['target_recipient'])): ?>
                                    <span>•</span>
                                    <span>Tujuan: <?= e($item['target_recipient']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Badges -->
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="background: #ECFEFF; color: #155E75; border: 1px solid #CFFAFE; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px;">
                                <?= e($category) ?>
                            </span>
                            <span style="background: <?= $statusBadgeBg ?>; color: <?= $statusBadgeColor ?>; border: 1px solid <?= $statusBadgeBorder ?>; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 6px;">
                                <?= e($statusLabel) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div style="height: 1px; background: #F1F5F9;"></div>

                    <!-- Bottom Row: Meta Info & Tombol Aksi -->
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 24px; font-size: 13px; color: #475569; flex-wrap: wrap;">
                            <!-- Unit Penerima -->
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="9" cy="7" r="4"></circle>
                                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                </svg>
                                <span>Ditujukan ke: <strong style="color: #0B1F3A;"><?= e($item['directed_to'] ?? 'Admin Prodi Teknik Informatika') ?></strong></span>
                            </div>

                            <!-- Deadline Dibutuhkan -->
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#EA580C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                                <span>Dibutuhkan: <strong style="color: #EA580C;"><?= e($neededByFormatted) ?></strong></span>
                            </div>

                            <!-- Lampiran -->
                            <?php if (!empty($item['attachments_count'])): ?>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                    </svg>
                                    <span><?= (int)$item['attachments_count'] ?> berkas lampiran</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Aksi Detail -->
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <a href="<?= base_url('/dosen/minta-surat/' . e($item['id'])) ?>" style="display: inline-flex; align-items: center; gap: 6px; color: #0C7D9E; font-size: 14px; font-weight: 600; text-decoration: none; padding: 6px 14px; border: 1px solid #DDE3EC; border-radius: 4px; background: #FFFFFF; transition: all 0.2s ease;">
                                <span>Lihat Rincian</span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
