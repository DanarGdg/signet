<!-- Halaman Riwayat & Log (Figma Wrapper #328:2 - Preserved Design) -->
<div class="activity-logs-container">
    
    <!-- Page Header -->
    <div class="activity-header">
        <div class="activity-header-top">
            <div>
                <h1 class="activity-title">Riwayat dan Log</h1>
                <p class="activity-subtitle">Catatan aktivitas Staff TU di jurusan Anda untuk audit dan penelusuran.</p>
                <div class="activity-accent-line"></div>
            </div>
            <div>
                <span class="activity-role-badge">
                    <img src="<?= asset('assets/icons/figma_badge_info_teal.svg') ?>" style="width: 14px; height: 14px;" alt="">
                    Admin Jurusan JTIK
                </span>
            </div>
        </div>
    </div>

    <!-- Main Tabs Navigation -->
    <div class="activity-tabs-nav">
        <a href="<?= base_url('/staff/logs?tab=aktivitas') ?>" class="activity-tab-btn <?= $tab === 'aktivitas' ? 'active' : '' ?>">
            <span>Log Aktivitas</span>
            <span class="activity-tab-badge"><?= $badgeCounts['aktivitas'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=alur') ?>" class="activity-tab-btn <?= $tab === 'alur' ? 'active' : '' ?>">
            <span>Log Alur</span>
            <span class="activity-tab-badge"><?= $badgeCounts['alur'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=dosen') ?>" class="activity-tab-btn <?= $tab === 'dosen' ? 'active' : '' ?>">
            <span>Dokumen Langsung ke Dosen</span>
            <span class="activity-tab-badge"><?= $badgeCounts['dosen'] ?></span>
        </a>
        <a href="<?= base_url('/staff/logs?tab=pengaturan') ?>" class="activity-tab-btn <?= $tab === 'pengaturan' ? 'active' : '' ?>">
            <span>Pengaturan</span>
            <span class="activity-tab-badge badge-alert"><?= $badgeCounts['pengaturan'] ?></span>
        </a>
    </div>

    <!-- Main Content Card -->
    <div class="activity-card">

        <!-- Sub-filter Group -->
        <div class="activity-subfilter-wrapper">
            <?php if ($tab === 'aktivitas'): ?>
                <div class="activity-subfilter-group">
                    <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=semua' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'semua' ? 'active' : '' ?>">
                        <span>Semua</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAktivitas['semua'] ?></span>
                    </a>
                    <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=pemeriksaan' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'pemeriksaan' ? 'active' : '' ?>">
                        <span>Pemeriksaan</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAktivitas['pemeriksaan'] ?></span>
                    </a>
                    <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=pengajuan' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'pengajuan' ? 'active' : '' ?>">
                        <span>Pengajuan</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAktivitas['pengajuan'] ?></span>
                    </a>
                    <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=nomor' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'nomor' ? 'active' : '' ?>">
                        <span>Nomor</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAktivitas['nomor'] ?></span>
                    </a>
                    <a href="<?= base_url('/staff/logs?tab=aktivitas&subtab=alur' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '') . ($pelaku ? '&pelaku=' . urlencode($pelaku) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'alur' ? 'active' : '' ?>">
                        <span>Alur</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAktivitas['alur'] ?></span>
                    </a>
                </div>
            <?php elseif ($tab === 'alur'): ?>
                <div class="activity-subfilter-group">
                    <a href="<?= base_url('/staff/logs?tab=alur&subtab=per_dokumen' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'per_dokumen' ? 'active' : '' ?>">
                        <span>Per Dokumen</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAlur['per_dokumen'] ?></span>
                    </a>
                    <a href="<?= base_url('/staff/logs?tab=alur&subtab=alur_default' . ($search ? '&q=' . urlencode($search) : '') . ($periode ? '&periode=' . urlencode($periode) : '')) ?>" 
                       class="activity-subfilter-pill <?= $subtab === 'alur_default' ? 'active' : '' ?>">
                        <span>Alur Default</span>
                        <span class="activity-pill-count"><?= $subfilterCountsAlur['alur_default'] ?></span>
                    </a>
                </div>
            <?php else: ?>
                <div></div>
            <?php endif; ?>
        </div>

        <!-- Filter Controls Bar -->
        <form method="GET" action="<?= base_url('/staff/logs') ?>" class="activity-controls-bar">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <input type="hidden" name="subtab" value="<?= e($subtab) ?>">

            <!-- Search Box -->
            <div class="activity-search-box">
                <img src="<?= asset('assets/icons/icon_search.svg') ?>" class="activity-search-icon" alt="">
                <input type="text" name="q" value="<?= e($search) ?>" class="activity-search-input" placeholder="Cari kode, nomor, atau nama dokumen...">
            </div>

            <!-- Dropdown Filters -->
            <div class="activity-dropdown-filters">
                <!-- Filter Periode -->
                <select name="periode" class="activity-select" onchange="this.form.submit()">
                    <option value="30" <?= $periode === '30' ? 'selected' : '' ?>>Periode: 30 Terakhir</option>
                    <option value="7" <?= $periode === '7' ? 'selected' : '' ?>>Periode: 7 Hari Terakhir</option>
                    <option value="90" <?= $periode === '90' ? 'selected' : '' ?>>Periode: 3 Bulan Terakhir</option>
                    <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Periode: Semua Waktu</option>
                </select>

                <!-- Filter Pelaku -->
                <select name="pelaku" class="activity-select" onchange="this.form.submit()">
                    <option value="all" <?= $pelaku === 'all' ? 'selected' : '' ?>>Pelaku: Semua Staff TU</option>
                    <option value="Nadia Putri" <?= $pelaku === 'Nadia Putri' ? 'selected' : '' ?>>Nadia Putri (Admin Prodi)</option>
                    <option value="Dewi Lestari" <?= $pelaku === 'Dewi Lestari' ? 'selected' : '' ?>>Dewi Lestari (Admin Prodi)</option>
                    <option value="Rudi Hartono" <?= $pelaku === 'Rudi Hartono' ? 'selected' : '' ?>>Rudi Hartono (Admin Keuangan)</option>
                    <option value="Maya Sari" <?= $pelaku === 'Maya Sari' ? 'selected' : '' ?>>Maya Sari (Admin Prodi)</option>
                    <option value="Aulia Rahma" <?= $pelaku === 'Aulia Rahma' ? 'selected' : '' ?>>Aulia Rahma (Admin Jurusan)</option>
                </select>

                <!-- Badge Prodi -->
                <div class="activity-badge-prodi">
                    <img src="<?= asset('assets/icons/figma_doc_mini_gray.svg') ?>" style="width: 14px; height: 14px;" alt="">
                    <span>Prodi: Teknik Informatika</span>
                </div>
            </div>
        </form>

        <!-- Table View -->
        <div class="activity-table-wrapper">
            <table class="activity-table">
                <thead>
                    <tr>
                        <?php if ($tab === 'aktivitas'): ?>
                            <th style="width: 150px;">WAKTU</th>
                            <th style="width: 160px;">PELAKU</th>
                            <th style="width: 150px;">AKTIVITAS</th>
                            <th>DOKUMEN</th>
                            <th style="width: 160px;">NO DOKUMEN</th>
                            <th>CATATAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'alur'): ?>
                            <th style="width: 140px;">WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 220px;">DOKUMEN</th>
                            <th style="width: 150px;">NO DOKUMEN</th>
                            <th style="min-width: 330px;">AKTIVITAS</th>
                            <th style="min-width: 200px;">ALASAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'dosen'): ?>
                            <th style="width: 150px;">WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th>DOKUMEN</th>
                            <th style="width: 150px;">NO DOKUMEN</th>
                            <th style="width: 190px;">DOSEN TUJUAN</th>
                            <th style="width: 130px;">STATUS</th>
                            <th>CATATAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php elseif ($tab === 'pengaturan'): ?>
                            <th style="width: 150px;">WAKTU</th>
                            <th style="width: 150px;">PELAKU</th>
                            <th style="width: 200px;">KOMPONEN</th>
                            <th>PERUBAHAN</th>
                            <th>ALASAN</th>
                            <th style="width: 90px; text-align: center;">AKSI</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="activity-empty-state">
                                    <img src="<?= asset('assets/icons/figma_empty_doc.svg') ?>" class="activity-empty-icon" alt="">
                                    <div class="activity-empty-title">Tidak ada aktivitas ditemukan</div>
                                    <p class="activity-empty-text">Tidak ada log rekam jejak aktivitas yang sesuai dengan filter atau pencarian Anda.</p>
                                    <a href="<?= base_url('/staff/logs?tab=' . e($tab)) ?>" class="btn-log-action" style="margin-top: 12px;">Reset Filter</a>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <!-- Cell Waktu -->
                                <td>
                                    <div class="cell-time">
                                        <span class="time-date"><?= e($log['waktu_tanggal'] ?? '-') ?></span>
                                        <span class="time-clock"><?= e($log['waktu_jam'] ?? '-') ?> WIB</span>
                                    </div>
                                </td>

                                <!-- Cell Pelaku -->
                                <td>
                                    <div class="cell-user">
                                        <span class="user-name"><?= e($log['pelaku_name'] ?? 'Staff TU') ?></span>
                                        <span class="user-role"><?= e($log['pelaku_role'] ?? 'Admin Prodi') ?></span>
                                    </div>
                                </td>

                                <?php if ($tab === 'aktivitas'): ?>
                                    <!-- Cell Aktivitas Badge -->
                                    <td>
                                        <span class="action-badge <?= e($log['aktivitas_badge_class'] ?? 'badge-submit') ?>">
                                            <?= e($log['aktivitas_label'] ?? 'Aktivitas') ?>
                                        </span>
                                    </td>

                                    <!-- Cell Dokumen Title -->
                                    <td>
                                        <div class="cell-doc-title"><?= e($log['dokumen_title'] ?? '-') ?></div>
                                    </td>

                                    <!-- Cell No Dokumen -->
                                    <td>
                                        <span class="cell-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- Cell Catatan -->
                                    <td>
                                        <div class="cell-note"><?= e($log['catatan'] ?? '-') ?></div>
                                    </td>

                                <?php elseif ($tab === 'alur'): ?>
                                    <!-- Cell Dokumen Title -->
                                    <td>
                                        <div class="cell-doc-title"><?= e($log['dokumen_title'] ?? '-') ?></div>
                                    </td>

                                    <!-- Cell No Dokumen -->
                                    <td>
                                        <span class="cell-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- Cell Flow Visual Before -> After -->
                                    <td>
                                        <div class="flow-diagram-container">
                                            <!-- Sebelum -->
                                            <div class="flow-row">
                                                <span class="flow-row-label">Sebelum:</span>
                                                <div class="flow-steps-wrap">
                                                    <?php 
                                                    $bSteps = $log['flow_before'] ?? [];
                                                    foreach ($bSteps as $idx => $step): 
                                                    ?>
                                                        <span class="flow-step-pill step-normal"><?= e($step['name'] ?? '') ?></span>
                                                        <?php if ($idx < count($bSteps) - 1): ?>
                                                            <span class="flow-arrow-icon">→</span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Sesudah -->
                                            <div class="flow-row">
                                                <span class="flow-row-label">Sesudah:</span>
                                                <div class="flow-steps-wrap">
                                                    <?php 
                                                    $aSteps = $log['flow_after'] ?? [];
                                                    foreach ($aSteps as $idx => $step): 
                                                        $status = $step['status'] ?? 'normal';
                                                        $stepClass = match($status) {
                                                            'modified' => 'step-modified',
                                                            'added'    => 'step-added',
                                                            'removed'  => 'step-removed',
                                                            default    => 'step-normal',
                                                        };
                                                    ?>
                                                        <span class="flow-step-pill <?= $stepClass ?>">
                                                            <?php if ($status === 'modified'): ?>
                                                                <span class="flow-step-dot"></span>
                                                            <?php endif; ?>
                                                            <?= e($step['name'] ?? '') ?>
                                                        </span>
                                                        <?php if ($idx < count($aSteps) - 1): ?>
                                                            <span class="flow-arrow-icon">→</span>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Cell Alasan -->
                                    <td>
                                        <div class="cell-note" style="color: #1E293B;">
                                            <?= e($log['alasan'] ?? '-') ?>
                                        </div>
                                    </td>

                                <?php elseif ($tab === 'dosen'): ?>
                                    <!-- Cell Dokumen Title -->
                                    <td>
                                        <div class="cell-doc-title"><?= e($log['dokumen_title'] ?? '-') ?></div>
                                    </td>

                                    <!-- Cell No Dokumen -->
                                    <td>
                                        <span class="cell-code"><?= e($log['no_dokumen'] ?? '-') ?></span>
                                    </td>

                                    <!-- Cell Dosen Tujuan -->
                                    <td>
                                        <span style="font-weight: 600; color: #0C7D9E;"><?= e($log['dosen_tujuan'] ?? '-') ?></span>
                                    </td>

                                    <!-- Cell Status -->
                                    <td>
                                        <span class="action-badge <?= e($log['status_class'] ?? 'badge-forward') ?>">
                                            <?= e($log['status'] ?? 'Terkirim') ?>
                                        </span>
                                    </td>

                                    <!-- Cell Catatan -->
                                    <td>
                                        <div class="cell-note"><?= e($log['catatan'] ?? '-') ?></div>
                                    </td>

                                <?php elseif ($tab === 'pengaturan'): ?>
                                    <!-- Cell Komponen -->
                                    <td>
                                        <div style="font-weight: 700; color: #0B1F3A;"><?= e($log['komponen'] ?? '-') ?></div>
                                    </td>

                                    <!-- Cell Perubahan -->
                                    <td>
                                        <div class="cell-note" style="color: #064559; font-weight: 500;"><?= e($log['perubahan'] ?? '-') ?></div>
                                    </td>

                                    <!-- Cell Alasan -->
                                    <td>
                                        <div class="cell-note"><?= e($log['alasan'] ?? '-') ?></div>
                                    </td>
                                <?php endif; ?>

                                <!-- Cell Aksi Button "Lihat" -->
                                <td style="text-align: center;">
                                    <button type="button" class="btn-log-action" onclick='openLogDetailModal(<?= json_encode($log, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <span>Lihat</span>
                                        <img src="<?= asset('assets/icons/figma_arrow_next_white.svg') ?>" style="width: 10px; height: 10px;" alt="">
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Section -->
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
                <img src="<?= asset('assets/icons/icon_verifikasi.svg') ?>" style="width: 18px; height: 18px;" alt="">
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
            <div id="modalFlowSection" style="display: none; background: #F8FAFD; border: 1px solid #DDE3EC; border-radius: 6px; padding: 14px; margin-top: 8px;">
                <div style="font-size: 13px; font-weight: 700; color: #0B1F3A; margin-bottom: 8px;">Perbandingan Alur Persetujuan:</div>
                <div id="modalFlowContent"></div>
            </div>
        </div>

        <div class="log-modal-footer">
            <button type="button" class="btn-staff-secondary" onclick="closeLogDetailModal()">Tutup</button>
            <a href="#" id="modalDocLink" class="btn-staff-primary" style="display: none;">Buka Dokumen</a>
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
    document.getElementById('modalKode').innerHTML = '<span class="cell-code">' + (log.no_dokumen || '-') + '</span>';
    document.getElementById('modalIp').innerText = log.ip_address || '127.0.0.1';
    document.getElementById('modalCatatan').innerText = log.catatan || log.alasan || log.perubahan || '-';

    // Bagian alur verifikasi
    const flowSec = document.getElementById('modalFlowSection');
    const flowContent = document.getElementById('modalFlowContent');
    if (log.flow_before && log.flow_after) {
        flowSec.style.display = 'block';
        
        let beforeHtml = '<div style="display: flex; align-items: center; gap: 6px; margin-bottom: 8px;"><span style="font-size: 12px; font-weight: 600; width: 65px; color: #5B6B82;">Sebelum:</span>';
        log.flow_before.forEach((s, idx) => {
            beforeHtml += '<span class="flow-step-pill step-normal">' + s.name + '</span>';
            if (idx < log.flow_before.length - 1) beforeHtml += '<span class="flow-arrow-icon">→</span>';
        });
        beforeHtml += '</div>';

        let afterHtml = '<div style="display: flex; align-items: center; gap: 6px;"><span style="font-size: 12px; font-weight: 600; width: 65px; color: #5B6B82;">Sesudah:</span>';
        log.flow_after.forEach((s, idx) => {
            let cls = 'step-normal';
            let dot = '';
            if (s.status === 'modified') { cls = 'step-modified'; dot = '<span class="flow-step-dot"></span> '; }
            else if (s.status === 'added') { cls = 'step-added'; }
            else if (s.status === 'removed') { cls = 'step-removed'; }
            afterHtml += '<span class="flow-step-pill ' + cls + '">' + dot + s.name + '</span>';
            if (idx < log.flow_after.length - 1) afterHtml += '<span class="flow-arrow-icon">→</span>';
        });
        afterHtml += '</div>';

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
