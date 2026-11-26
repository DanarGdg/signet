<?php
$currentCategory = $category ?? 'Semua';
$searchQuery = $search ?? '';
$unitLabel = !empty($unitName) ? $unitName : 'Unit Akademik Anda';
?>

<div class="staff-queue-container" style="padding-bottom: 48px;">
    <!-- Page Header (Figma #276:414) -->
    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
            <div>
                <h1 class="staff-page-title">Template Surat</h1>
                <p class="staff-page-subtitle" style="margin-bottom: 0;">Format surat yang dipakai Staff TU saat pengajuan dokumen. Dibagikan ke semua Staff TU <?= e($unitLabel) ?>.</p>
            </div>
            <div class="staff-header-actions">
                <button type="button" class="btn-staff-primary" id="btn-open-add-template">
                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M6 1V11M1 6H11" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tambah Template</span>
                </button>
            </div>
        </div>
        <div class="staff-accent-line"></div>
    </div>

    <!-- Main Outer Card Wrapper (Figma #276:505) -->
    <div class="staff-card-wrapper">
        <!-- Filter & Search Bar inside Card (Figma #276:508) -->
        <form method="GET" action="<?= base_url('/staff/templates') ?>" class="staff-filter-bar" style="margin-bottom: 24px;">
            <div class="staff-search-input-wrapper">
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
                    <option value="Peminjaman" <?= $currentCategory === 'Peminjaman' ? 'selected' : '' ?>>Peminjaman</option>
                    <option value="Undangan" <?= $currentCategory === 'Undangan' ? 'selected' : '' ?>>Undangan</option>
                    <option value="Kegiatan" <?= $currentCategory === 'Kegiatan' ? 'selected' : '' ?>>Kegiatan</option>
                    <option value="Internal" <?= $currentCategory === 'Internal' ? 'selected' : '' ?>>Internal</option>
                    <option value="Akademik" <?= $currentCategory === 'Akademik' ? 'selected' : '' ?>>Akademik</option>
                    <option value="Magang" <?= $currentCategory === 'Magang' ? 'selected' : '' ?>>Magang</option>
                </select>
            </div>
        </form>

        <!-- Table Rounded Container (Figma #276:519) -->
        <div style="border: 1px solid #DDE3EC; border-radius: 4px; overflow-x: auto; background: #FFFFFF;">
            <table class="staff-table" style="min-width: 100%; width: 100%;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid #DDE3EC;">
                        <th style="padding: 12px 16px 12px 24px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase;">TEMPLATE</th>
                        <th style="padding: 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">VERSI</th>
                        <th style="padding: 12px 12px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">PENANDA</th>
                        <th style="padding: 12px 16px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase;">DIPERBARUI</th>
                        <th style="padding: 12px 20px; font-size: 12px; font-weight: 700; color: #737780; letter-spacing: 0.6px; text-transform: uppercase; text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($templates)): ?>
                        <tr>
                            <td colspan="5" style="padding: 48px 24px; text-align: center; color: #6F787E;">
                                Tidak ada template surat yang sesuai dengan filter pencarian.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($templates as $idx => $t): ?>
                            <?php
                            $tplId = (int) ($t['id'] ?? ($idx + 1));
                            $tplName = $t['name'] ?? '-';
                            $fileName = $t['file_name'] ?? '-';
                            $version = $t['version'] ?? '-';
                            $categoryBadge = $t['category_badge'] ?? 'Umum';
                            $placeholdersCount = (int) ($t['placeholders_count'] ?? 0);
                            $updatedAt = $t['updated_at_formatted'] ?? ($t['updated_at'] ?? '-');
                            $updatedBy = $t['uploader_name'] ?? ($t['updated_by'] ?? '-');
                            $isNewBadge = !empty($t['is_new']) || !empty($t['is_new_badge']);
                            $isLast = ($idx === count($templates) - 1);
                            ?>
                            <tr style="<?= $isLast ? 'border-bottom: none;' : 'border-bottom: 1px solid #DDE3EC;' ?>">
                                <!-- Column 1: TEMPLATE -->
                                <td style="padding: 18px 24px; vertical-align: middle;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div class="staff-doc-icon-box">
                                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M8.5 1H2.5C1.96957 1 1.46086 1.21071 1.08579 1.58579C0.710714 1.96086 0.5 2.46957 0.5 3V14.3333C0.5 14.8638 0.710714 15.3725 1.08579 15.7475C1.46086 16.1226 1.96957 16.3333 2.5 16.3333H11.1667C11.6971 16.3333 12.2058 16.1226 12.5809 15.7475C12.956 15.3725 13.1667 14.8638 13.1667 14.3333V5.66667L8.5 1Z" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M8.5 1V5.66667H13.1667" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                                <path d="M3.83334 9.66667H9.83334" stroke="#00637E" stroke-width="1.3" stroke-linecap="round"/>
                                                <path d="M3.83334 12.3333H7.83334" stroke="#00637E" stroke-width="1.3" stroke-linecap="round"/>
                                            </svg>
                                        </div>
                                        <div class="staff-template-meta">
                                            <div class="staff-template-title-row">
                                                <a href="<?= base_url('/staff/templates/' . $tplId . '/versions') ?>" class="staff-template-name" style="text-decoration: none;">
                                                    <?= e($tplName) ?>
                                                </a>
                                                <?php if ($isNewBadge): ?>
                                                    <span class="badge-new-updated">Baru diperbarui</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="staff-template-sub-row">
                                                <span class="badge-cat-pill"><?= e($categoryBadge) ?></span>
                                                <span class="staff-template-filename"><?= e($fileName) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Column 2: VERSI -->
                                <td style="padding: 18px 16px; vertical-align: middle; text-align: center;">
                                    <span class="staff-version-pill"><?= e($version) ?></span>
                                </td>

                                <!-- Column 3: PENANDA -->
                                <td style="padding: 18px 16px; vertical-align: middle; text-align: center;">
                                    <span class="staff-penanda-badge">
                                        <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <rect x="1" y="5" width="8" height="6" rx="1.2" fill="#334155"/>
                                            <path d="M2.8 5V3.4C2.8 2.18497 3.78497 1.2 5 1.2C6.21503 1.2 7.2 2.18497 7.2 3.4V5" stroke="#334155" stroke-width="1.3"/>
                                        </svg>
                                        <span><?= $placeholdersCount ?> penanda</span>
                                    </span>
                                </td>

                                <!-- Column 4: DIPERBARUI -->
                                <td style="padding: 18px 16px; vertical-align: middle;">
                                    <div class="staff-updated-time"><?= e($updatedAt) ?></div>
                                    <div class="staff-updated-uploader">oleh <?= e($updatedBy) ?></div>
                                </td>

                                <!-- Column 5: AKSI -->
                                <td style="padding: 18px 24px; vertical-align: middle; text-align: right;">
                                    <div class="staff-actions-group">
                                        <!-- Unduh -->
                                        <a href="<?= base_url('/staff/templates/' . $tplId . '/download') ?>" class="btn-unduh-teal">
                                            <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M6 1.5V8.25M6 8.25L3.375 5.625M6 8.25L8.625 5.625M1.5 10.5H10.5" stroke="white" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <span>Unduh</span>
                                        </a>

                                        <!-- Unggah Versi Baru -->
                                        <button type="button" class="btn-unggah-outline btn-open-upload-modal"
                                                data-id="<?= $tplId ?>"
                                                data-name="<?= e($tplName) ?>"
                                                data-version="<?= e($version) ?>"
                                                data-filename="<?= e($fileName) ?>">
                                            <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M6 8.25V1.5M6 1.5L3.375 4.125M6 1.5L8.625 4.125M1.5 10.5H10.5" stroke="#0C7D9E" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                            <span>Unggah Versi Baru</span>
                                        </button>

                                        <!-- Riwayat Versi Icon Button -->
                                        <a href="<?= base_url('/staff/templates/' . $tplId . '/versions') ?>" class="btn-icon-square" title="Riwayat Versi Update">
                                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M7 12.25C9.8995 12.25 12.25 9.8995 12.25 7C12.25 4.1005 9.8995 1.75 7 1.75C4.1005 1.75 1.75 4.1005 1.75 7C1.75 9.8995 4.1005 12.25 7 12.25Z" stroke="#5B6B82" stroke-width="1.3"/>
                                                <path d="M7 4.375V7L8.75 8.75" stroke="#5B6B82" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar (Figma #276:814) -->
        <?php
            $pg = $pagination ?? [];
            $currentPage = max(1, (int) ($pg['page'] ?? 1));
            $totalItems = (int) ($pg['total'] ?? count($templates));
            $totalPages = max(1, (int) ($pg['total_pages'] ?? 1));
            $tplQuery = [];
            if (!empty($searchQuery)) $tplQuery['search'] = $searchQuery;
            if (!empty($currentCategory) && $currentCategory !== 'Semua') $tplQuery['category'] = $currentCategory;
            $buildTplPageUrl = static fn(int $p): string => base_url('/staff/templates?' . http_build_query(array_merge($tplQuery, ['page' => $p])));
        ?>
        <div class="staff-pagination-bar">
            <div class="staff-pagination-info">
                Menampilkan <?= count($templates) ?> dari <?= $totalItems ?> dokumen
            </div>
            <div class="staff-pagination-controls">
                <?php if ($currentPage > 1): ?>
                    <a href="<?= $buildTplPageUrl($currentPage - 1) ?>" class="staff-page-btn" style="text-decoration: none;">
                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5 9L1 5L5 1" stroke="#475569" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                <?php else: ?>
                    <button type="button" class="staff-page-btn" disabled style="opacity: 0.6; cursor: default;">
                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5 9L1 5L5 1" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $currentPage): ?>
                        <span class="staff-page-btn active"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= $buildTplPageUrl($p) ?>" class="staff-page-btn" style="text-decoration: none;"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($currentPage < $totalPages): ?>
                    <a href="<?= $buildTplPageUrl($currentPage + 1) ?>" class="staff-page-btn" style="text-decoration: none;">
                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 9L5 5L1 1" stroke="#475569" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                <?php else: ?>
                    <button type="button" class="staff-page-btn" disabled style="opacity: 0.6; cursor: default;">
                        <svg width="6" height="10" viewBox="0 0 6 10" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 9L5 5L1 1" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: Tambah template (Figma #279:3026 State Kosong -> #278:2380 State Terisi) -->
<div id="modal-add-template" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 686px; width: 100%; padding: 24px; border-radius: 4px; border: 1px solid #DDE3EC; box-shadow: 0px 1px 1px rgba(0, 0, 0, 0.25);">
        <div class="modal-signet-header" style="margin-bottom: 24px; align-items: flex-start; justify-content: space-between;">
            <div style="max-width: 553px;">
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0F172A; line-height: 1.3;">Tambah template</h3>
                <p class="modal-signet-subtitle" style="font-size: 14px; font-weight: 400; color: #64748B; margin-top: 4px; line-height: 1.35;">Template ini dibagikan ke semua Staff TU di <?= e($unitLabel) ?>.</p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup" style="width: 20px; height: 20px; padding: 0; display: inline-flex; align-items: center; justify-content: center; color: #64748B; font-size: 22px; line-height: 1;">&times;</button>
        </div>

        <form id="form-add-template" method="POST" action="<?= base_url('/staff/templates/upload') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <!-- NAMA TEMPLATE -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        NAMA TEMPLATE
                    </label>
                    <input type="text" id="input-add-name" name="name" required value="" placeholder="Contoh: Surat Peminjaman Ruang" oninput="updateAddModalSubmitState()" style="width: 100%; padding: 12px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit; outline: none;">
                </div>

                <!-- KATEGORI -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        KATEGORI
                    </label>
                    <select id="input-add-category" name="category" required onchange="this.style.color = this.value ? '#0F172A' : '#94A3B8'; updateAddModalSubmitState();" style="width: 100%; padding: 12px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #94A3B8; background: #FFFFFF; font-family: inherit; outline: none;">
                        <option value="" disabled selected style="color: #94A3B8;">Pilih kategori</option>
                        <option value="Undangan" style="color: #0F172A;">Undangan</option>
                        <option value="Peminjaman" style="color: #0F172A;">Peminjaman</option>
                        <option value="Kegiatan" style="color: #0F172A;">Kegiatan</option>
                        <option value="Internal" style="color: #0F172A;">Internal</option>
                        <option value="Akademik" style="color: #0F172A;">Akademik</option>
                        <option value="Magang" style="color: #0F172A;">Magang</option>
                    </select>
                </div>

                <!-- KETERANGAN PENGGUNAAN (OPSIONAL) -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        KETERANGAN PENGGUNAAN (OPSIONAL)
                    </label>
                    <textarea id="input-add-notes" name="notes" rows="4" placeholder="Kapan template ini dipakai?" style="width: 100%; height: 130px; padding: 13px 17px; border: 1px solid #CBD5E1; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit; outline: none; resize: vertical;"></textarea>
                </div>

                <!-- BERKAS TEMPLATE -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        BERKAS TEMPLATE
                    </label>
                    <input type="file" id="input-file-add-template" name="template_file" accept=".docx" style="display: none;" onchange="handleFileSelectAdd(this)">

                    <!-- Empty Dropzone State (Figma #279:3051) -->
                    <div id="add-file-empty-state" onclick="document.getElementById('input-file-add-template').click()" style="background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 8px; padding: 16px 18px; min-height: 106px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; cursor: pointer; text-align: center;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M12 16.5V9.75M12 9.75L9 12.75M12 9.75L15 12.75M6.75 19.5C4.67893 19.5 3 17.8211 3 15.75C3 13.9355 4.28862 12.4222 6.00051 12.0751C6.00017 11.9669 6 11.8585 6 11.75C6 8.29822 8.79822 5.5 12.25 5.5C15.2225 5.5 17.7107 7.57505 18.3422 10.3547C19.8655 10.9037 20.9531 12.3638 20.9531 14.0781C20.9531 16.5203 18.9734 18.5 16.5312 18.5" stroke="#0C7D9E" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div style="font-size: 14px; font-weight: 600; color: #1E293B; line-height: 1.3;">
                            Tarik berkas Word ke sini atau <span style="font-weight: 400; color: #0C7D9E; text-decoration: underline;">pilih dari komputer</span>
                        </div>
                        <div style="font-size: 12px; font-weight: 400; color: #94A3B8; line-height: 1.3;">
                            Format DOCX, maksimal 5 MB.
                        </div>
                    </div>

                    <!-- Filled File State (Figma #278:2406) -->
                    <div id="add-file-filled-state" style="display: none; flex-direction: column; gap: 6px;">
                        <div style="border: 1px solid #E2E8F0; border-radius: 8px; padding: 15px 17px; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #FFFFFF;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div class="staff-doc-icon-box" style="width: 40px; height: 40px; background: #F0FDFA; border: 1px solid #CCFBF1; border-radius: 8px;">
                                    <svg width="16" height="20" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" fill="#0C7D9E"/>
                                        <path d="M3.5 9.5H10M3.5 12H7.5" stroke="white" stroke-width="1.3" stroke-linecap="round"/>
                                    </svg>
                                </div>
                                <div>
                                    <div id="add-file-selected-name" style="font-size: 14px; font-weight: 600; color: #1E293B;">template-surat-undangan-seminar-v1.0.docx</div>
                                    <div id="add-file-selected-size" style="font-size: 12px; color: #94A3B8; margin-top: 2px;">44 KB · Word (.docx)</div>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 18px;">
                                <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: #059669;">
                                    <svg width="15" height="15" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="7" cy="7" r="6" stroke="#10B981" stroke-width="1.3"/>
                                        <path d="M4.5 7L6.2 8.7L9.5 5.3" stroke="#10B981" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span>Berkas sesuai</span>
                                </span>
                                <button type="button" onclick="document.getElementById('input-file-add-template').click()" style="background: none; border: none; color: #0C7D9E; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">
                                    Ganti berkas
                                </button>
                            </div>
                        </div>
                        <div style="font-size: 12px; color: #94A3B8; line-height: 16px;">Format DOCX, maksimal 5 MB.</div>
                    </div>
                </div>

                <!-- PENANDA SISTEM TERDETEKSI -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <!-- Empty State Penanda (Figma #279:3057) -->
                    <div id="add-penanda-empty-state" style="display: flex; flex-direction: column; gap: 6px;">
                        <div style="font-size: 12px; font-weight: 600; color: #5B6B82; line-height: 20px;">
                            Penanda sistem terdeteksi
                        </div>
                        <div style="font-size: 14px; font-weight: 600; color: #94A3B8; line-height: 1.3;">
                            Akan tampil setelah berkas dipilih.
                        </div>
                    </div>

                    <!-- Filled State Penanda (Figma #278:2423) -->
                    <div id="add-penanda-filled-state" style="display: none; flex-direction: column; gap: 6px;">
                        <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                            PENANDA SISTEM
                        </label>
                        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 4px;">
                            <?php foreach (['{{nomor_surat}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'] as $tag): ?>
                                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 6px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; font-weight: 500; color: #334155;">
                                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <rect x="2" y="5" width="8" height="6" rx="1" stroke="#64748B" stroke-width="1.2"/>
                                        <path d="M4 5V3.5C4 2.4 4.9 1.5 6 1.5C7.1 1.5 8 2.4 8 3.5V5" stroke="#64748B" stroke-width="1.2"/>
                                    </svg>
                                    <span><?= $tag ?></span>
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="6" cy="6" r="5" stroke="#10B981" stroke-width="1.2"/>
                                        <path d="M3.8 6L5.3 7.5L8.2 4.5" stroke="#10B981" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 10px 14px; display: flex; align-items: flex-start; gap: 8px; font-size: 12px; color: #065F46; line-height: 1.45;">
                            <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; margin-top: 1px;">
                                <circle cx="7.5" cy="7.5" r="6.5" stroke="#10B981" stroke-width="1.3"/>
                                <path d="M4.8 7.5L6.6 9.3L10.2 5.7" stroke="#10B981" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <div>
                                <strong>3 penanda sistem dikenali.</strong> Nomor dan tanda tangan akan terisi otomatis saat dokumen diajukan.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NOMOR VERSI AWAL -->
                <div style="display: flex; flex-direction: column; gap: 6px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #5B6B82; text-transform: uppercase; line-height: 20px;">
                        BERKAS TEMPLATE
                    </label>
                    <input type="text" value="v1.0" readonly style="width: 100%; padding: 12px 17px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 8px; font-size: 16px; color: #0F172A; font-family: inherit;">
                    <div style="font-size: 12px; color: #94A3B8; line-height: 16px;">Dibuat otomatis</div>
                </div>

                <!-- Checkbox Beri Tahu & Info Banner -->
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 600; color: #1E293B; cursor: pointer;">
                        <input type="checkbox" name="notify_staff" value="1" checked style="width: 18px; height: 18px; accent-color: #0C7D9E; border-radius: 4px;">
                        <span>Beri tahu semua Staff TU di jurusan ini.</span>
                    </label>

                    <!-- Info Banner (Figma #279:3071) -->
                    <div style="background: #E6F4F8; border-radius: 8px; padding: 10px 12px; display: flex; align-items: flex-start; gap: 10px; font-size: 12px; color: #0C5068; line-height: 19.5px;">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; margin-top: 2px;">
                            <circle cx="8" cy="8" r="6.8" fill="#0C7D9E"/>
                            <path d="M8 7.2V11.2M8 5H8.008" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
                        </svg>
                        <span>Semua Staff TU di jurusan ini, termasuk admin prodi, dapat melihat, mengunduh, dan memperbarui template ini.</span>
                    </div>
                </div>
            </div>

            <div class="modal-signet-footer" style="border-top: 1px solid #DDE3EC; padding-top: 16px; margin-top: 24px; gap: 12px;">
                <button type="button" data-close-modal style="padding: 11px 21px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; font-size: 14px; font-weight: 500; color: #334155; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" id="btn-submit-add-template" disabled style="padding: 10px 20px; background: #C7D2E0; border: none; border-radius: 4px; font-size: 16px; font-weight: 600; color: #8A97AB; cursor: not-allowed; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0px 1px 1px rgba(0, 0, 0, 0.05);">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M3.5 8L6.5 11L12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Simpan Template</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Unggah versi baru (Figma #281:4669 — Screenshot 106) -->
<div id="modal-upload-version" class="modal-signet-overlay" style="display: none;">
    <div class="modal-signet-dialog" style="max-width: 560px; padding: 28px 32px; border-radius: 8px;">
        <div class="modal-signet-header" style="margin-bottom: 18px;">
            <div>
                <h3 class="modal-signet-title" style="font-size: 20px; font-weight: 700; color: #0B1C30;">Unggah versi baru</h3>
                <p class="modal-signet-subtitle" id="modal-version-subtitle" style="font-size: 13px; color: #6F787E; margin-top: 4px;">
                    Surat Pengantar Magang · versi aktif saat ini v2.1
                </p>
            </div>
            <button type="button" class="modal-signet-close" data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form id="form-upload-version" method="POST" action="<?= base_url('/staff/templates/1/upload-version') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <!-- File Box -->
                <div style="border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; background: #FFFFFF;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div class="staff-doc-icon-box" style="width: 36px; height: 36px; background: #E6F4F8; border-radius: 8px;">
                            <svg width="14" height="17" viewBox="0 0 14 17" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M8.5 1H2.5C1.4 1 0.5 1.9 0.5 3V14.3333C0.5 15.4333 1.4 16.3333 2.5 16.3333H11.1667C12.2667 16.3333 13.1667 15.4333 13.1667 14.3333V5.66667L8.5 1Z" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M8.5 1V5.66667H13.1667" stroke="#00637E" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div>
                            <div id="version-file-selected-name" style="font-size: 13px; font-weight: 600; color: #0F172A;">template-surat-pengantar-magang-v2.2.docx</div>
                            <div style="font-size: 11px; color: #94A3B8; margin-top: 2px;">51 KB</div>
                        </div>
                    </div>
                    <div>
                        <button type="button" onclick="document.getElementById('input-file-version').click()" style="background: none; border: none; color: #0C7D9E; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">
                            Ganti berkas
                        </button>
                        <input type="file" id="input-file-version" name="template_file" accept=".docx" style="display: none;" onchange="handleFileVersionSelect(this)">
                    </div>
                </div>

                <!-- Penanda sistem terdeteksi -->
                <div>
                    <div style="font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 8px;">Penanda sistem terdeteksi</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                        <?php foreach (['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}'] as $tag): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; background: #F1F5FA; border-radius: 4px; font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: #334155;">
                                <svg width="10" height="12" viewBox="0 0 10 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="1" y="5" width="8" height="6" rx="1" stroke="#475569" stroke-width="1.2"/>
                                    <path d="M2.8 5V3.4C2.8 2.18 3.78 1.2 5 1.2C6.22 1.2 7.2 2.18 7.2 3.4V5" stroke="#475569" stroke-width="1.2"/>
                                </svg>
                                <span><?= $tag ?></span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <div style="background: #ECFDF5; border: 1px solid #A7F3D0; border-radius: 6px; padding: 9px 12px; display: flex; align-items: center; gap: 8px; font-size: 12px; color: #15803D;">
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="7" cy="7" r="6" stroke="#15803D" stroke-width="1.2"/>
                            <path d="M4.5 7L6.2 8.7L9.5 5.3" stroke="#15803D" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Penanda sama dengan versi sebelumnya (3 dari 3).</span>
                    </div>
                </div>

                <!-- Nomor versi -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">Nomor versi</label>
                    <input type="text" name="version_string" id="target-next-version" value="v2.2" readonly style="width: 100%; padding: 10px 14px; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 14px; color: #0F172A; font-family: inherit;">
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Dibuat otomatis.</div>
                </div>

                <!-- Catatan perubahan * -->
                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; color: #334155; margin-bottom: 6px;">
                        Catatan perubahan <span style="color: #DC2626;">*</span>
                    </label>
                    <textarea name="change_notes" rows="3" required style="width: 100%; padding: 10px 14px; border: 1px solid #DDE3EC; border-radius: 6px; font-size: 13px; color: #0F172A; font-family: inherit; outline: none; resize: vertical;">Format tanggal surat diubah menjadi 'Depok, 5 November 2026'.</textarea>
                    <div style="font-size: 11px; color: #94A3B8; margin-top: 4px;">Catatan ditampilkan di riwayat dan dikirim ke Staff TU lain.</div>
                </div>

                <!-- Checkbox Beri Tahu -->
                <label style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 500; color: #334155; cursor: pointer;">
                    <input type="checkbox" name="notify_staff" value="1" checked style="width: 15px; height: 15px; accent-color: #0C7D9E;">
                    <span>Beri tahu semua Staff TU di jurusan ini.</span>
                </label>
            </div>

            <div class="modal-signet-footer" style="border-top: 1px solid #EEF2F6; padding-top: 16px; margin-top: 18px;">
                <button type="button" data-close-modal style="background: none; border: none; padding: 8px 14px; font-size: 13px; font-weight: 600; color: #334155; cursor: pointer;">
                    Batal
                </button>
                <button type="submit" style="padding: 9px 16px; background: #0C7D9E; border: none; border-radius: 6px; font-size: 13px; font-weight: 600; color: #FFFFFF; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <svg width="12" height="14" viewBox="0 0 12 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 1H2.5C1.67 1 1 1.67 1 2.5V11.5C1 12.33 1.67 13 2.5 13H9.5C10.33 13 11 12.33 11 11.5V5L7 1Z" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M7 1V5H11" stroke="white" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Unggah Versi Baru</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btnOpenAdd = document.getElementById('btn-open-add-template');
    const modalAdd = document.getElementById('modal-add-template');
    const modalVersion = document.getElementById('modal-upload-version');
    const formUploadVersion = document.getElementById('form-upload-version');
    const subtitleEl = document.getElementById('modal-version-subtitle');
    const targetVersionInput = document.getElementById('target-next-version');
    const filenameEl = document.getElementById('version-file-selected-name');

    if (btnOpenAdd && modalAdd) {
        btnOpenAdd.addEventListener('click', function() {
            resetAddTemplateModal();
            modalAdd.style.display = 'flex';
        });
    }

    document.querySelectorAll('.btn-open-upload-modal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id') || '1';
            const name = this.getAttribute('data-name') || 'Surat Pengantar Magang';
            const currentVer = this.getAttribute('data-version') || 'v2.1';
            const baseFile = this.getAttribute('data-filename') || 'template-surat-pengantar-magang-v2.1.docx';

            let nextVer = 'v2.2';
            const verMatch = currentVer.match(/v?(\d+)\.(\d+)/i);
            if (verMatch) {
                nextVer = 'v' + verMatch[1] + '.' + (parseInt(verMatch[2], 10) + 1);
            }

            if (formUploadVersion) {
                formUploadVersion.action = '<?= base_url('/staff/templates/') ?>' + id + '/upload-version';
            }
            if (subtitleEl) {
                subtitleEl.textContent = name + ' · versi aktif saat ini ' + currentVer;
            }
            if (targetVersionInput) {
                targetVersionInput.value = nextVer;
            }
            if (filenameEl) {
                filenameEl.textContent = baseFile.replace(/v\d+\.\d+/i, nextVer);
            }
            if (modalVersion) {
                modalVersion.style.display = 'flex';
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (modalAdd) modalAdd.style.display = 'none';
            if (modalVersion) modalVersion.style.display = 'none';
        });
    });

    window.addEventListener('click', function(e) {
        if (e.target === modalAdd) modalAdd.style.display = 'none';
        if (e.target === modalVersion) modalVersion.style.display = 'none';
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' || e.key === 'Esc') {
            if (modalAdd) modalAdd.style.display = 'none';
            if (modalVersion) modalVersion.style.display = 'none';
        }
    });
});

function resetAddTemplateModal() {
    const form = document.getElementById('form-add-template');
    if (form) form.reset();

    const catSelect = document.getElementById('input-add-category');
    if (catSelect) {
        catSelect.value = '';
        catSelect.style.color = '#94A3B8';
    }

    const emptyFile = document.getElementById('add-file-empty-state');
    const filledFile = document.getElementById('add-file-filled-state');
    const emptyPenanda = document.getElementById('add-penanda-empty-state');
    const filledPenanda = document.getElementById('add-penanda-filled-state');

    if (emptyFile) emptyFile.style.display = 'flex';
    if (filledFile) filledFile.style.display = 'none';
    if (emptyPenanda) emptyPenanda.style.display = 'flex';
    if (filledPenanda) filledPenanda.style.display = 'none';

    updateAddModalSubmitState();
}

function updateAddModalSubmitState() {
    const nameInput = document.getElementById('input-add-name');
    const catSelect = document.getElementById('input-add-category');
    const fileInput = document.getElementById('input-file-add-template');
    const submitBtn = document.getElementById('btn-submit-add-template');

    if (!submitBtn) return;

    const hasName = nameInput && nameInput.value.trim().length > 0;
    const hasCat = catSelect && catSelect.value !== '';
    const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;

    if (hasName && hasCat && hasFile) {
        submitBtn.disabled = false;
        submitBtn.style.background = '#0C7D9E';
        submitBtn.style.color = '#FFFFFF';
        submitBtn.style.cursor = 'pointer';
    } else {
        submitBtn.disabled = true;
        submitBtn.style.background = '#C7D2E0';
        submitBtn.style.color = '#8A97AB';
        submitBtn.style.cursor = 'not-allowed';
    }
}

function handleFileSelectAdd(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const nameEl = document.getElementById('add-file-selected-name');
        const sizeEl = document.getElementById('add-file-selected-size');
        const emptyFile = document.getElementById('add-file-empty-state');
        const filledFile = document.getElementById('add-file-filled-state');
        const emptyPenanda = document.getElementById('add-penanda-empty-state');
        const filledPenanda = document.getElementById('add-penanda-filled-state');

        if (nameEl) nameEl.textContent = file.name;
        if (sizeEl) {
            const kb = Math.max(1, Math.round(file.size / 1024));
            sizeEl.textContent = kb + ' KB · Word (.docx)';
        }
        if (emptyFile) emptyFile.style.display = 'none';
        if (filledFile) filledFile.style.display = 'flex';
        if (emptyPenanda) emptyPenanda.style.display = 'none';
        if (filledPenanda) filledPenanda.style.display = 'flex';
    }
    updateAddModalSubmitState();
}

function handleFileVersionSelect(input) {
    if (input.files && input.files[0]) {
        const nameEl = document.getElementById('version-file-selected-name');
        if (nameEl) nameEl.textContent = input.files[0].name;
    }
}
</script>
