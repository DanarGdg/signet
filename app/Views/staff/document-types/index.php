<?php
$currentCategory = $category ?? 'Semua';
$searchQuery = $search ?? '';
$currentStatus = $status ?? 'all';
?>

<div class="staff-queue-container" style="padding-bottom: 48px;">
    <!-- Page Header (Figma #277:1250) -->
    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <div>
                <h1 class="staff-page-title">Jenis Dokumen</h1>
                <p class="staff-page-subtitle" style="margin-bottom: 0;">Kelola jenis dokumen yang tersedia di sistem</p>
            </div>
            <div class="staff-header-actions">
                <a href="<?= base_url('/staff/document-types/create') ?>" class="btn-staff-primary">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tambah Jenis Dokumen</span>
                </a>
            </div>
        </div>
        <div class="staff-accent-line"></div>
    </div>

    <!-- Main Outer Card Wrapper (Figma #277:1341) -->
    <div class="staff-card-wrapper">
        <!-- Single Horizontal Filter & Status Tabs Row inside Card (Figma #277:1342) -->
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; margin-bottom: 24px;">
            <form method="GET" action="<?= base_url('/staff/document-types') ?>" style="display: flex; align-items: center; gap: 16px; flex: 1; min-width: 320px; flex-wrap: wrap;">
                <input type="hidden" name="status" value="<?= e($currentStatus) ?>">

                <div class="staff-search-input-wrapper" style="flex: 1; min-width: 240px;">
                    <svg class="staff-search-icon" width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6.875 11.875C9.63642 11.875 11.875 9.63642 11.875 6.875C11.875 4.11358 9.63642 1.875 6.875 1.875C4.11358 1.875 1.875 4.11358 1.875 6.875C1.875 9.63642 4.11358 11.875 6.875 11.875Z" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M13.125 13.125L10.4062 10.4062" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <input type="text" name="search" value="<?= e($searchQuery) ?>" placeholder="Cari nama dokumen atau kode pengajuan" class="staff-search-input">
                </div>

                <div class="staff-filter-dropdown-wrapper" style="width: 264px;">
                    <span class="staff-filter-label" style="font-size: 14px; color: #5B6B82;">Kategori</span>
                    <select name="category" onchange="this.form.submit()" class="staff-filter-select" style="font-size: 14px; font-weight: 400; color: #0B1F3A;">
                        <option value="Semua" <?= $currentCategory === 'Semua' ? 'selected' : '' ?>>Semua</option>
                        <option value="Magang" <?= $currentCategory === 'Magang' ? 'selected' : '' ?>>Magang</option>
                        <option value="Keterangan" <?= $currentCategory === 'Keterangan' ? 'selected' : '' ?>>Keterangan</option>
                        <option value="Kegiatan" <?= $currentCategory === 'Kegiatan' ? 'selected' : '' ?>>Kegiatan</option>
                        <option value="Akademik" <?= $currentCategory === 'Akademik' ? 'selected' : '' ?>>Akademik</option>
                    </select>
                </div>
            </form>

            <!-- Status Pill Tabs (Semua 8 | Aktif 8 | Nonaktif 1) -->
            <div class="tab-status-group">
                <?php
                $qParams = (!empty($searchQuery) ? '&search=' . urlencode($searchQuery) : '')
                         . (!empty($currentCategory) && $currentCategory !== 'Semua' ? '&category=' . urlencode($currentCategory) : '');
                ?>
                <a href="<?= base_url('/staff/document-types?status=all' . $qParams) ?>" class="tab-status-btn <?= ($currentStatus === 'all' || empty($currentStatus)) ? 'active' : '' ?>">
                    <span>Semua</span>
                    <span class="tab-status-count"><?= $totalCount ?? 8 ?></span>
                </a>
                <a href="<?= base_url('/staff/document-types?status=active' . $qParams) ?>" class="tab-status-btn <?= $currentStatus === 'active' ? 'active' : '' ?>">
                    <span>Aktif</span>
                    <span class="tab-status-count"><?= $activeCount ?? 8 ?></span>
                </a>
                <a href="<?= base_url('/staff/document-types?status=inactive' . $qParams) ?>" class="tab-status-btn <?= $currentStatus === 'inactive' ? 'active' : '' ?>">
                    <span>Nonaktif</span>
                    <span class="tab-status-count"><?= $inactiveCount ?? 1 ?></span>
                </a>
            </div>
        </div>

        <?php if (empty($types)): ?>
            <!-- Empty State Card (Figma #244:123) -->
            <div class="staff-empty-state-box">
                <div class="staff-empty-icon-circle">
                    <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M16 12C13.7909 12 12 13.7909 12 16C12 18.2091 13.7909 20 16 20C18.2091 20 20 18.2091 20 16C20 13.7909 18.2091 12 16 12Z" stroke="#0C7D9E" stroke-width="2.2"/>
                        <path d="M16 7V9.5M16 22.5V25M7 16H9.5M22.5 16H25M9.64 9.64L11.4 11.4M20.6 20.6L22.36 22.36M22.36 9.64L20.6 11.4M11.4 20.6L9.64 22.36" stroke="#0C7D9E" stroke-width="2.2" stroke-linecap="round"/>
                        <path d="M26 7L27 10L30 11L27 12L26 15L25 12L22 11L25 10L26 7Z" fill="#0C7D9E"/>
                    </svg>
                </div>
                <h3 class="staff-empty-title">Belum ada jenis dokumen.</h3>
                <p class="staff-empty-desc">Tambahkan jenis dokumen pertama agar mahasiswa dapat mengajukan dokumen.</p>
                <a href="<?= base_url('/staff/document-types/create') ?>" class="btn-staff-primary" style="padding: 10px 18px; border-radius: 6px;">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tambah Jenis Dokumen</span>
                </a>
            </div>
        <?php else: ?>
            <!-- Table Container (Figma #277:1371) -->
            <div style="border: 1px solid #DDE3EC; border-radius: 4px; overflow-x: auto; background: #FFFFFF;">
                <table class="staff-table" style="min-width: 100%; width: 100%;">
                    <thead>
                        <tr style="background: #F1F5FA; border-bottom: 1px solid #DDE3EC;">
                            <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; width: 235px;">JENIS DOKUMEN</th>
                            <th style="padding: 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">PEMERIKSA</th>
                            <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">ALUR</th>
                            <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">TEMPLATE</th>
                            <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">STATUS</th>
                            <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($types as $idx => $doc): ?>
                            <?php
                            $id = (int) ($doc['id'] ?? ($idx + 1));
                            $name = $doc['name'] ?? 'Jenis Dokumen';
                            $categoryBadge = $doc['category_badge'] ?? 'Magang';
                            $examiner = $doc['examiner'] ?? 'Admin Prodi';
                            $flowType = $doc['flow_type'] ?? 'steps';
                            $flowSteps = is_array($doc['flow_steps'] ?? null) ? $doc['flow_steps'] : [];
                            $flowSubtext = $doc['flow_subtext'] ?? ((int)($doc['signatures_count'] ?? 1) . ' tanda tangan');
                            $templateVer = $doc['template_version'] ?? 'v2.1';
                            $templateDate = $doc['template_date'] ?? '12 Oktober 2026';
                            $isActive = (int) ($doc['is_active'] ?? 1) === 1;
                            $isLast = ($idx === count($types) - 1);
                            ?>
                            <tr style="<?= $isLast ? 'border-bottom: none;' : 'border-bottom: 1px solid #DDE3EC;' ?>">
                                <!-- Column 1: JENIS DOKUMEN -->
                                <td style="padding: 18px 16px; vertical-align: middle;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
                                        <a href="<?= base_url('/staff/document-types/' . $id . '/edit') ?>" style="font-size: 14px; font-weight: 500; color: #0B1F3A; text-decoration: none; line-height: 1.35; flex: 1; min-width: 0;">
                                            <?= e($name) ?>
                                        </a>
                                        <span class="badge-cat-pill" style="color: #064559; font-weight: 600; line-height: 18px;">
                                            <?= e($categoryBadge) ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Column 2: PEMERIKSA -->
                                <td style="padding: 18px 12px; vertical-align: middle; text-align: center;">
                                    <span style="font-size: 14px; font-weight: 500; color: #0B1C30;">
                                        <?= e($examiner) ?>
                                    </span>
                                </td>

                                <!-- Column 3: ALUR -->
                                <td style="padding: 18px 12px; vertical-align: middle; text-align: center;">
                                    <?php if ($flowType === 'direct_lecturer' || empty($flowSteps)): ?>
                                        <span class="flow-direct-dosen-pill">
                                            <svg width="13" height="12" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <rect x="1" y="1" width="11" height="7.5" rx="1" stroke="#475569" stroke-width="1.2"/>
                                                <path d="M4 11H9M6.5 8.5V11" stroke="#475569" stroke-width="1.2" stroke-linecap="round"/>
                                            </svg>
                                            <span>Langsung ke dosen</span>
                                        </span>
                                    <?php else: ?>
                                        <div class="flow-steps-wrapper">
                                            <div class="flow-steps-chain">
                                                <?php foreach ($flowSteps as $step): ?>
                                                    <?php
                                                    $stepLabel = is_array($step) ? ($step['label'] ?? 'Periksa') : (string)$step;
                                                    $stepType = is_array($step) ? ($step['type'] ?? 'ttd') : ($stepLabel === 'Periksa' ? 'periksa' : 'ttd');
                                                    ?>
                                                    <span class="flow-step-pill">
                                                        <?php if ($stepType === 'periksa'): ?>
                                                            <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <rect x="1" y="2" width="8" height="9" rx="1" stroke="#0C7D9E" stroke-width="1.2"/>
                                                                <path d="M3.2 1.2H6.8V2.6H3.2V1.2Z" stroke="#0C7D9E" stroke-width="1.1"/>
                                                            </svg>
                                                        <?php elseif ($stepType === 'acc'): ?>
                                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <circle cx="6" cy="6" r="5.5" fill="#0C7D9E"/>
                                                                <path d="M3.8 6L5.2 7.4L8.2 4.4" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                            </svg>
                                                        <?php else: ?>
                                                            <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                                <path d="M7.8 1.5L9.5 3.2L3.5 9.2H1.8V7.5L7.8 1.5Z" stroke="#0C7D9E" stroke-width="1.2" stroke-linejoin="round"/>
                                                            </svg>
                                                        <?php endif; ?>
                                                        <span><?= e($stepLabel) ?></span>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php if (!empty($flowSubtext)): ?>
                                                <div class="flow-signature-subtext"><?= e($flowSubtext) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Column 4: TEMPLATE -->
                                <td style="padding: 18px 12px; vertical-align: middle; text-align: center;">
                                    <div class="template-mono-ver"><?= e($templateVer) ?></div>
                                    <div class="template-date-sub"><?= e($templateDate) ?></div>
                                </td>

                                <!-- Column 5: STATUS -->
                                <td style="padding: 18px 12px; vertical-align: middle; text-align: center;">
                                    <?php if ($isActive): ?>
                                        <span class="status-dot-badge active">
                                            <span class="status-dot"></span>
                                            <span>Aktif</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-dot-badge inactive">
                                            <span class="status-dot"></span>
                                            <span>Nonaktif</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Column 6: AKSI -->
                                <td style="padding: 18px 16px; vertical-align: middle; text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px; justify-content: center;">
                                        <a href="<?= base_url('/staff/document-types/' . $id . '/edit') ?>" class="btn-edit-outline">Edit</a>
                                        <form method="POST" action="<?= base_url('/staff/document-types/' . $id . '/delete') ?>" style="display: inline; margin: 0;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus jenis dokumen ini?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" title="Hapus" aria-label="Hapus" style="width: 32px; height: 32px; background: transparent; border: none; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; color: #EF4444;">
                                                <svg width="14" height="15" viewBox="0 0 14 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M1.5 3.5H12.5M4.5 3.5V2.3C4.5 1.85817 4.85817 1.5 5.3 1.5H8.7C9.14183 1.5 9.5 1.85817 9.5 2.3V3.5M11.3 3.5V12.2C11.3 12.918 10.718 13.5 10 13.5H4C3.28203 13.5 2.7 12.918 2.7 12.2V3.5H11.3ZM5.7 6.5V10.5M8.3 6.5V10.5" stroke="#EF4444" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- System Locked Row Box below Table (Figma #277:1647) -->
        <div class="system-locked-row" style="margin-top: 16px;">
            <div class="system-locked-left">
                <div class="system-locked-icon">
                    <svg width="12" height="15" viewBox="0 0 12 15" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="1.5" y="6.5" width="9" height="7" rx="1.2" stroke="#6F787E" stroke-width="1.3"/>
                        <path d="M3.5 6.5V4.5C3.5 3.11929 4.61929 2 6 2C7.38071 2 8.5 3.11929 8.5 4.5V6.5" stroke="#6F787E" stroke-width="1.3"/>
                        <circle cx="6" cy="10" r="1" fill="#6F787E"/>
                    </svg>
                </div>
                <span class="system-locked-name">Lainnya</span>
                <span class="badge-system-default">System Default</span>
                <span style="color: #6F787E; font-size: 13px;">—</span>
                <span class="system-locked-desc">Jenis bawaan sistem. Selalu langsung ke dosen dan tidak dapat diubah.</span>
            </div>
            <div class="system-locked-tag">TERKUNCI</div>
        </div>

        <!-- Pagination Bar (Figma #277:1663) -->
        <div class="staff-pagination-bar">
            <div class="staff-pagination-info">
                Menampilkan 5 dari 5 dokumen
            </div>
            <div class="staff-pagination-controls">
                <button type="button" class="staff-page-btn" disabled style="opacity: 0.6; cursor: default;">
                    <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5 9L1 5L5 1" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <button type="button" class="staff-page-btn active">1</button>
                <button type="button" class="staff-page-btn" disabled style="opacity: 0.6; cursor: default;">
                    <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1 9L5 5L1 1" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>
