<!-- Halaman Riwayat & Log (Diselaraskan dengan Referensi Antrean Dokumen) -->
<div class="staff-queue-container">
    
    <!-- Header Row (Identik dengan Antrean Dokumen) -->
    <div class="staff-page-header">
        <div>
            <h1 class="staff-page-title">Riwayat dan Log</h1>
            <p class="staff-page-subtitle">Catatan aktivitas Staff TU di jurusan Anda untuk audit dan penelusuran.</p>
            <div class="staff-accent-line"></div>
        </div>
        <div class="staff-header-actions">
            <span class="activity-role-badge">
                <img src="<?= asset('assets/icons/figma_badge_info_teal.svg') ?>" style="width: 14px; height: 14px;" alt="">
                <span>Admin Jurusan JTIK</span>
            </span>
        </div>
    </div>

    <!-- Main Navigation Tabs (Log Aktivitas, Log Alur, Dokumen Langsung ke Dosen, Pengaturan) -->
    <div class="activity-main-tabs">
        <a href="<?= base_url('/staff/logs?tab=aktivitas') ?>" class="activity-main-tab-item <?= $tab === 'aktivitas' ? 'active' : '' ?>">
            <span>Log Aktivitas</span>
            <span class="activity-main-tab-badge"><?= $badgeCounts['aktivitas'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=alur') ?>" class="activity-main-tab-item <?= $tab === 'alur' ? 'active' : '' ?>">
            <span>Log Alur</span>
            <span class="activity-main-tab-badge"><?= $badgeCounts['alur'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=dosen') ?>" class="activity-main-tab-item <?= $tab === 'dosen' ? 'active' : '' ?>">
            <span>Dokumen Langsung ke Dosen</span>
            <span class="activity-main-tab-badge"><?= $badgeCounts['dosen'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=pengaturan') ?>" class="activity-main-tab-item <?= $tab === 'pengaturan' ? 'active' : '' ?>">
            <span>Pengaturan</span>
            <span class="activity-main-tab-badge badge-alert"><?= $badgeCounts['pengaturan'] ?></span>
        </a>
    </div>

    <!-- Sub-filter Category Pills (Sesuai Tab yang Aktif) -->
    <?php if ($tab === 'aktivitas'): ?>
        <div class="activity-subfilter-bar">
            <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=semua' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'semua' ? 'active' : '' ?>">
                <span>Semua</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAktivitas['semua'] ?></span>
            </a>
            <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=pemeriksaan' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'pemeriksaan' ? 'active' : '' ?>">
                <span>Pemeriksaan</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAktivitas['pemeriksaan'] ?></span>
            </a>
            <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=pengajuan' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'pengajuan' ? 'active' : '' ?>">
                <span>Pengajuan</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAktivitas['pengajuan'] ?></span>
            </a>
            <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=nomor' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'nomor' ? 'active' : '' ?>">
                <span>Nomor</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAktivitas['nomor'] ?></span>
            </a>
            <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=alur' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'alur' ? 'active' : '' ?>">
                <span>Alur</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAktivitas['alur'] ?></span>
            </a>
        </div>
    <?php elseif ($tab === 'alur'): ?>
        <div class="activity-subfilter-bar">
            <a href="<?= base_url('/staff/logs?tab=alur&subtab=per_dokumen' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'per_dokumen' ? 'active' : '' ?>">
                <span>Per Dokumen</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAlur['per_dokumen'] ?></span>
            </a>
            <a href="<?= base_url('/staff/logs?tab=alur&subtab=alur_default' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '')) ?>" 
               class="activity-subfilter-pill <?= $subtab === 'alur_default' ? 'active' : '' ?>">
                <span>Alur Default</span>
                <span class="activity-subfilter-count"><?= $subfilterCountsAlur['alur_default'] ?></span>
            </a>
        </div>
    <?php endif; ?>

    <!-- Filter Bar (Search + Dropdown Periode & Pelaku) -->
    <form method="GET" action="<?= base_url('/staff/logs') ?>" class="activity-filter-bar">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input type="hidden" name="subtab" value="<?= e($subtab) ?>">

        <!-- Search Input -->
        <div class="activity-search-wrapper">
            <input type="text" name="q" value="<?= e($search) ?>" class="activity-search-input" placeholder="Cari nama dokumen atau kode pengajuan">
            <img src="<?= asset('assets/icons/icon_search.svg') ?>" class="activity-search-icon" alt="">
        </div>

        <!-- Dropdown Periode -->
        <div class="activity-dropdown-wrapper">
            <span class="activity-dropdown-label">Periode:</span>
            <select name="periode" onchange="this.form.submit()" class="activity-dropdown-select">
                <option value="30" <?= $periode === '30' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                <option value="7" <?= $periode === '7' ? 'selected' : '' ?>>7 Hari Terakhir</option>
                <option value="90" <?= $periode === '90' ? 'selected' : '' ?>>3 Bulan Terakhir</option>
                <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Semua Waktu</option>
            </select>
        </div>

        <!-- Dropdown Pelaku -->
        <div class="activity-dropdown-wrapper">
            <span class="activity-dropdown-label">Pelaku:</span>
            <select name="pelaku" onchange="this.form.submit()" class="activity-dropdown-select">
                <option value="all" <?= $pelaku === 'all' ? 'selected' : '' ?>>Semua Staff TU</option>
                <option value="Nadia Putri" <?= $pelaku === 'Nadia Putri' ? 'selected' : '' ?>>Nadia Putri (Admin Prodi)</option>
                <option value="Dewi Lestari" <?= $pelaku === 'Dewi Lestari' ? 'selected' : '' ?>>Dewi Lestari (Admin Prodi)</option>
                <option value="Rudi Hartono" <?= $pelaku === 'Rudi Hartono' ? 'selected' : '' ?>>Rudi Hartono (Admin Keuangan)</option>
                <option value="Maya Sari" <?= $pelaku === 'Maya Sari' ? 'selected' : '' ?>>Maya Sari (Admin Prodi)</option>
                <option value="Aulia Rahma" <?= $pelaku === 'Aulia Rahma' ? 'selected' : '' ?>>Aulia Rahma (Admin Jurusan)</option>
            </select>
        </div>

        <!-- Badge Prodi -->
        <div class="activity-prodi-badge">
            <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg') ?>" style="width: 14px; height: 14px;" alt="">
            <span>Prodi: Teknik Informatika</span>
        </div>
    </form>

    <!-- Table Card Container dengan Batas Rapi (Teks Memanjang & Wrap ke Bawah Jika Melebihi Batas) -->
    <div class="staff-table-card">
        <div class="table-responsive">
            <table class="staff-table" style="min-width: <?= $tab === 'alur' ? '1220px' : '1100px' ?>;">
            <table class="staff-table" style="min-width: <?= $tab === 'alur' ? '1320px' : '1240px' ?>;">
                <thead>
                    <tr>
                        <?php if ($tab === 'aktivitas'): ?>
                            <th style="width: 240px;">DOKUMEN</th>
                            <th style="width: 320px;">DOKUMEN</th>
                            <th style="width: 140px; text-align: center;">NO. PENGAJUAN</th>
                            <th style="width: 140px;">TANGGAL & WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 150px;">TANGGAL & WAKTU</th>
                            <th style="width: 160px;">PELAKU</th>
                            <th style="width: 140px;">AKTIVITAS</th>
                            <th style="min-width: 280px; max-width: 380px;">CATATAN</th>
                            <th style="min-width: 300px; max-width: 450px;">CATATAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'alur'): ?>
                            <th style="width: 240px;">DOKUMEN</th>
                            <th style="width: 320px;">DOKUMEN</th>
                            <th style="width: 140px; text-align: center;">NO. PENGAJUAN</th>
                            <th style="width: 140px;">TANGGAL & WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 150px;">TANGGAL & WAKTU</th>
                            <th style="width: 160px;">PELAKU</th>
                            <th style="width: 320px;">PERUBAHAN ALUR</th>
                            <th style="min-width: 280px; max-width: 380px;">ALASAN</th>
                            <th style="min-width: 300px; max-width: 450px;">ALASAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'dosen'): ?>
                            <th style="width: 240px;">DOKUMEN</th>
                            <th style="width: 320px;">DOKUMEN</th>
                            <th style="width: 140px; text-align: center;">NO. PENGAJUAN</th>
                            <th style="width: 140px;">TANGGAL & WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 180px;">DOSEN TUJUAN</th>
                            <th style="width: 150px;">TANGGAL & WAKTU</th>
                            <th style="width: 160px;">PELAKU</th>
                            <th style="width: 190px;">DOSEN TUJUAN</th>
                            <th style="width: 130px;">STATUS</th>
                            <th style="min-width: 280px; max-width: 380px;">CATATAN</th>
                            <th style="min-width: 300px; max-width: 450px;">CATATAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'pengaturan'): ?>
                            <th style="width: 220px;">KOMPONEN</th>
                            <th style="width: 140px;">TANGGAL & WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 260px;">KOMPONEN</th>
                            <th style="width: 150px;">TANGGAL & WAKTU</th>
                            <th style="width: 160px;">PELAKU</th>
                            <th style="min-width: 300px;">PERUBAHAN</th>
                            <th style="min-width: 280px; max-width: 380px;">ALASAN</th>
                            <th style="min-width: 300px; max-width: 450px;">ALASAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" style="padding: 40px; text-align: center; color: var(--text-secondary);">
                                <img src="<?= asset('assets/icons/figma_empty_doc.svg') ?>" style="width: 48px; height: 48px; opacity: 0.5; margin-bottom: 12px;" alt=""><br>
                                <strong style="font-size: 14px; color: var(--text-primary);">Tidak ada catatan log ditemukan</strong><br>
                                <span style="font-size: 13px;">Silakan sesuaikan kata kunci pencarian atau ubah filter di atas.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <?php if ($tab === 'aktivitas'): ?>
                                    <!-- 1. Dokumen -->
                                    <td>
                                        <div class="staff-doc-title"><?= e($log['dokumen_title'] ?? 'Dokumen Pengajuan') ?></div>
                                        <div class="staff-doc-subtext">Pengajuan Dokumen</div>
                                    </td>

                                    <!-- 2. No. Pengajuan -->
                                    <td style="text-align: center;">
                                        <span class="staff-doc-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- 3. Tanggal & Waktu -->
                                    <td>
                                        <div class="staff-date-primary"><?= e($log['waktu_tanggal'] ?? '-') ?></div>
                                        <div class="staff-date-secondary"><?= e($log['waktu_jam'] ?? '-') ?> WIB</div>
                                    </td>

                                    <!-- 4. Pelaku -->
                                    <td>
                                        <div class="staff-user-name"><?= e($log['pelaku_name'] ?? 'Staff TU') ?></div>
                                        <div class="staff-user-nim"><?= e($log['pelaku_role'] ?? 'Admin Prodi') ?></div>
                                    </td>

                                    <!-- 5. Aktivitas Badge -->
                                    <td>
                                        <span class="action-badge <?= e($log['aktivitas_badge_class'] ?? 'badge-submit') ?>">
                                            <?= e($log['aktivitas_label'] ?? 'Aktivitas') ?>
                                        </span>
                                    </td>

                                    <!-- 6. Catatan (Dibatasi 2 baris rapi seperti contoh) -->
                                    <td>
                                        <div class="staff-table-note" title="<?= e($log['catatan'] ?? '-') ?>"><?= e($log['catatan'] ?? '-') ?></div>
                                    </td>

                                <?php elseif ($tab === 'alur'): ?>
                                    <!-- 1. Dokumen -->
                                    <td>
                                        <div class="staff-doc-title"><?= e($log['dokumen_title'] ?? '-') ?></div>
                                        <div class="staff-doc-subtext">Perubahan Alur Verifikasi</div>
                                    </td>

                                    <!-- 2. No. Pengajuan -->
                                    <td style="text-align: center;">
                                        <span class="staff-doc-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- 3. Tanggal & Waktu -->
                                    <td>
                                        <div class="staff-date-primary"><?= e($log['waktu_tanggal'] ?? '-') ?></div>
                                        <div class="staff-date-secondary"><?= e($log['waktu_jam'] ?? '-') ?> WIB</div>
                                    </td>

                                    <!-- 4. Pelaku -->
                                    <td>
                                        <div class="staff-user-name"><?= e($log['pelaku_name'] ?? 'Staff TU') ?></div>
                                        <div class="staff-user-nim"><?= e($log['pelaku_role'] ?? 'Admin Prodi') ?></div>
                                    </td>

                                    <!-- 5. Perubahan Alur (Sebelum & Sesudah Berjejer Rapi) -->
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 6px;">
                                            <!-- Sebelum -->
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="font-size: 11px; font-weight: 600; color: #5B6B82; width: 56px;">Sebelum:</span>
                                                <div class="staff-flow-chain">
                                                    <?php 
                                                    $bSteps = $log['flow_before'] ?? [];
                                                    foreach ($bSteps as $idx => $step): 
                                                    ?>
                                                        <span class="staff-flow-step pending"><?= e($step['name'] ?? '') ?></span>
                                                        <?php if ($idx < count($bSteps) - 1): ?>
                                                            <span style="color: var(--stroke); font-size: 10px;">→</span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Sesudah -->
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="font-size: 11px; font-weight: 600; color: #5B6B82; width: 56px;">Sesudah:</span>
                                                <div class="staff-flow-chain">
                                                    <?php 
                                                    $aSteps = $log['flow_after'] ?? [];
                                                    foreach ($aSteps as $idx => $step): 
                                                        $status = $step['status'] ?? 'normal';
                                                        $stepClass = match($status) {
                                                            'modified' => 'modified',
                                                            'added'    => 'added',
                                                            'removed'  => 'removed',
                                                            default    => 'normal',
                                                        };
                                                    ?>
                                                        <span class="staff-flow-step <?= $stepClass ?>">
                                                            <?php if ($status === 'modified'): ?>
                                                                <span class="flow-step-dot"></span>
                                                            <?php endif; ?>
                                                            <?= e($step['name'] ?? '') ?>
                                                        </span>
                                                        <?php if ($idx < count($aSteps) - 1): ?>
                                                            <span style="color: var(--stroke); font-size: 10px;">→</span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- 6. Alasan (Dibatasi 2 baris rapi seperti contoh) -->
                                    <td>
                                        <div class="staff-table-note" title="<?= e($log['alasan'] ?? '-') ?>" style="color: var(--text-primary); font-weight: 500;">
                                            <?= e($log['alasan'] ?? '-') ?>
                                        </div>
                                    </td>

                                <?php elseif ($tab === 'dosen'): ?>
                                    <!-- 1. Dokumen -->
                                    <td>
                                        <div class="staff-doc-title"><?= e($log['dokumen_title'] ?? '-') ?></div>
                                        <div class="staff-doc-subtext">Penerusan Langsung</div>
                                    </td>

                                    <!-- 2. No. Pengajuan -->
                                    <td style="text-align: center;">
                                        <span class="staff-doc-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- 3. Tanggal & Waktu -->
                                    <td>
                                        <div class="staff-date-primary"><?= e($log['waktu_tanggal'] ?? '-') ?></div>
                                        <div class="staff-date-secondary"><?= e($log['waktu_jam'] ?? '-') ?> WIB</div>
                                    </td>

                                    <!-- 4. Pelaku -->
                                    <td>
                                        <div class="staff-user-name"><?= e($log['pelaku_name'] ?? 'Staff TU') ?></div>
                                        <div class="staff-user-nim"><?= e($log['pelaku_role'] ?? 'Admin Prodi') ?></div>
                                    </td>

                                    <!-- 5. Dosen Tujuan -->
                                    <td>
                                        <div style="font-weight: 600; color: var(--primary); font-size: 13px;"><?= e($log['dosen_tujuan'] ?? '-') ?></div>
                                    </td>

                                    <!-- 6. Status -->
                                    <td>
                                        <span class="action-badge <?= e($log['status_class'] ?? 'badge-forward') ?>">
                                            <?= e($log['status'] ?? 'Terkirim') ?>
                                        </span>
                                    </td>

                                    <!-- 7. Catatan (Dibatasi 2 baris rapi seperti contoh) -->
                                    <td>
                                        <div class="staff-table-note" title="<?= e($log['catatan'] ?? '-') ?>"><?= e($log['catatan'] ?? '-') ?></div>
                                    </td>

                                <?php elseif ($tab === 'pengaturan'): ?>
                                    <!-- 1. Komponen -->
                                    <td>
                                        <div class="staff-doc-title"><?= e($log['komponen'] ?? '-') ?></div>
                                        <div class="staff-doc-subtext">Konfigurasi Sistem</div>
                                    </td>

                                    <!-- 2. Tanggal & Waktu -->
                                    <td>
                                        <div class="staff-date-primary"><?= e($log['waktu_tanggal'] ?? '-') ?></div>
                                        <div class="staff-date-secondary"><?= e($log['waktu_jam'] ?? '-') ?> WIB</div>
                                    </td>

                                    <!-- 3. Pelaku -->
                                    <td>
                                        <div class="staff-user-name"><?= e($log['pelaku_name'] ?? 'Staff TU') ?></div>
                                        <div class="staff-user-nim"><?= e($log['pelaku_role'] ?? 'Admin Jurusan') ?></div>
                                    </td>

                                    <!-- 4. Perubahan -->
                                    <td>
                                        <div class="staff-table-note" title="<?= e($log['perubahan'] ?? '-') ?>" style="color: #064559; font-weight: 500;"><?= e($log['perubahan'] ?? '-') ?></div>
                                    </td>

                                    <!-- 5. Alasan -->
                                    <td>
                                        <div class="staff-table-note" title="<?= e($log['alasan'] ?? '-') ?>"><?= e($log['alasan'] ?? '-') ?></div>
                                    </td>
                                <?php endif; ?>

                                <!-- Kolom Aksi (Tombol Lihat Sesuai Contoh) -->
                                <td style="text-align: center;">
                                    <button type="button" 
                                            class="btn-action-periksa" 
                                            onclick='openLogDetailModal(<?= json_encode($log, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            title="Lihat Detail Log">
                                        <span>Lihat</span>
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <line x1="5" y1="12" x2="19" y2="12"></line>
                                            <polyline points="12 5 19 12 12 19"></polyline>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Section (Terpadu di Bagian Bawah Table Card) -->
        <?php if ($totalFiltered > 0): ?>
            <div class="activity-pagination">
                <div class="activity-page-info">
                    Menampilkan <strong><?= $startRow ?> - <?= $endRow ?></strong> dari <strong><?= $totalFiltered ?></strong> <?= $tab === 'alur' ? 'perubahan' : 'aktivitas' ?>
                </div>

                <div class="activity-page-nav">
                    <!-- Tombol Prev -->
                    <?php if ($currentPage > 1): ?>
                        <a href="<?= base_url('/staff/logs?tab=' . e($tab) . ($subtab ? '&subtab=' . e($subtab) : '') . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '') . '&page=' . ($currentPage - 1)) ?>" class="page-btn">
                            &lt;
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">&lt;</span>
                    <?php endif; ?>

                    <!-- Nomor Halaman -->
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $currentPage): ?>
                            <span class="page-btn active"><?= $p ?></span>
                        <?php elseif ($p <= 3 || $p === $totalPages || abs($p - $currentPage) <= 1): ?>
                            <a href="<?= base_url('/staff/logs?tab=' . e($tab) . ($subtab ? '&subtab=' . e($subtab) : '') . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '') . '&page=' . $p) ?>" class="page-btn">
                                <?= $p ?>
                            </a>
                        <?php elseif ($p === 4 && $totalPages > 5): ?>
                            <span class="page-btn" style="border: none; background: transparent;">...</span>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <!-- Tombol Next -->
                    <?php if ($currentPage < $totalPages): ?>
                        <a href="<?= base_url('/staff/logs?tab=' . e($tab) . ($subtab ? '&subtab=' . e($subtab) : '') . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '') . '&page=' . ($currentPage + 1)) ?>" class="page-btn">
                            &gt;
                        </a>
                    <?php else: ?>
                        <span class="page-btn disabled">&gt;</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Detail Log Modal -->
<div id="logDetailModal" class="log-modal-overlay" onclick="closeLogModalOverlay(event)">
    <div class="log-modal-box">
        <div class="log-modal-header">
            <h3 class="log-modal-title">
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" style="width: 16px; height: 16px;" alt="">
                <span>Detail Rekam Jejak Audit (Log)</span>
            </h3>
            <button type="button" class="log-modal-close" onclick="closeLogDetailModal()">&times;</button>
        </div>

        <div class="log-modal-body">
            <div class="log-detail-grid">
                <div class="log-detail-label">Waktu Kejadian</div>
                <div class="log-detail-value" id="modalWaktu">-</div>

                <div class="log-detail-label">Pelaku Tindakan</div>
                <div class="log-detail-value" id="modalPelaku">-</div>

                <div class="log-detail-label">Aktivitas / Aksi</div>
                <div class="log-detail-value" id="modalAktivitas">-</div>

                <div class="log-detail-label">Dokumen Terkait</div>
                <div class="log-detail-value" id="modalDokumen">-</div>

                <div class="log-detail-label">Nomor / Kode</div>
                <div class="log-detail-value" id="modalKode">-</div>

                <div class="log-detail-label">Alamat IP</div>
                <div class="log-detail-value" id="modalIp">-</div>

                <div class="log-detail-label">Catatan / Alasan</div>
                <div class="log-detail-value" id="modalCatatan">-</div>
            </div>

            <!-- Bagian Khusus Perubahan Alur (Jika Log Alur) -->
            <div id="modalFlowSection" style="display: none; background: #F8FAFD; border: 1px solid var(--stroke); border-radius: 4px; padding: 14px; margin-top: 8px;">
                <div style="font-size: 13px; font-weight: 600; color: var(--text-primary); margin-bottom: 8px;">Perbandingan Alur Persetujuan:</div>
                <div id="modalFlowContent"></div>
            </div>
        </div>

        <div class="log-modal-footer">
            <button type="button" class="btn-staff-secondary" style="padding: 7px 16px; font-size: 13px;" onclick="closeLogDetailModal()">Tutup</button>
            <a href="#" id="modalDocLink" class="btn-staff-primary" style="display: none; padding: 7px 16px; font-size: 13px;">Buka Dokumen</a>
        </div>
    </div>
</div>

<script>
function openLogDetailModal(log) {
    if (!log) return;

    document.getElementById('modalWaktu').innerText = (log.waktu_tanggal || '') + ', ' + (log.waktu_jam || '') + ' WIB';
    document.getElementById('modalPelaku').innerText = (log.pelaku_name || 'Staff TU') + ' (' + (log.pelaku_role || 'Admin Prodi') + ')';
    document.getElementById('modalAktivitas').innerHTML = '<span class="action-badge ' + (log.aktivitas_badge_class || 'badge-submit') + '">' + (log.aktivitas_label || log.komponen || 'Aktivitas') + '</span>';
    document.getElementById('modalDokumen').innerText = log.dokumen_title || log.komponen || '-';
    document.getElementById('modalKode').innerHTML = '<span class="staff-doc-code">' + (log.no_dokumen || '-') + '</span>';
    document.getElementById('modalIp').innerText = log.ip_address || '127.0.0.1';
    document.getElementById('modalCatatan').innerText = log.catatan || log.alasan || log.perubahan || '-';

    // Bagian alur verifikasi
    const flowSec = document.getElementById('modalFlowSection');
    const flowContent = document.getElementById('modalFlowContent');
    if (log.flow_before && log.flow_after) {
        flowSec.style.display = 'block';
        
        let beforeHtml = '<div style="display: flex; align-items: center; gap: 6px; margin-bottom: 8px;"><span style="font-size: 12px; font-weight: 600; width: 65px; color: #5B6B82;">Sebelum:</span><div class="staff-flow-chain">';
        log.flow_before.forEach((s, idx) => {
            beforeHtml += '<span class="staff-flow-step pending">' + s.name + '</span>';
            if (idx < log.flow_before.length - 1) beforeHtml += '<span style="color: var(--stroke); font-size: 10px;">→</span>';
        });
        beforeHtml += '</div></div>';

        let afterHtml = '<div style="display: flex; align-items: center; gap: 6px;"><span style="font-size: 12px; font-weight: 600; width: 65px; color: #5B6B82;">Sesudah:</span><div class="staff-flow-chain">';
        log.flow_after.forEach((s, idx) => {
            let cls = 'normal';
            let dot = '';
            if (s.status === 'modified') { cls = 'modified'; dot = '<span class="flow-step-dot"></span> '; }
            else if (s.status === 'added') { cls = 'added'; }
            else if (s.status === 'removed') { cls = 'removed'; }
            afterHtml += '<span class="staff-flow-step ' + cls + '">' + dot + s.name + '</span>';
            if (idx < log.flow_after.length - 1) afterHtml += '<span style="color: var(--stroke); font-size: 10px;">→</span>';
        });
        afterHtml += '</div></div>';

        flowContent.innerHTML = beforeHtml + afterHtml;
    } else {
        flowSec.style.display = 'none';
        flowContent.innerHTML = '';
    }

    // Link dokumen jika ada
    const docLink = document.getElementById('modalDocLink');
    if (log.doc_id) {
        docLink.href = '<?= base_url('/staff/queue/detail/') ?>' + log.doc_id;
        docLink.style.display = 'inline-flex';
    } else {
        docLink.style.display = 'none';
    }

    const modal = document.getElementById('logDetailModal');
    modal.classList.add('show');
}

function closeLogDetailModal() {
    const modal = document.getElementById('logDetailModal');
    modal.classList.remove('show');
}

function closeLogModalOverlay(e) {
    if (e.target.id === 'logDetailModal') {
        closeLogDetailModal();
    }
}

// Tutup dengan tombol Escape
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLogDetailModal();
    }
});
</script>
