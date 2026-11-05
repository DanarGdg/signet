<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header Section (Figma Node #30:2064 / #30:2151) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0; letter-spacing: -0.01em;">
                Selesai
            </h1>
            <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                Unduh dokumen sah yang sudah ditandatangani, lengkap dengan QR verifikasi.
            </p>
        </div>
        <div>
            <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; font-weight: 600; font-size: 14px; border-radius: 4px;">
                <img src="<?= asset('assets/icons/icon_plus_white.svg') ?>" alt="" style="width: 16px; height: 16px;">
                <span>Ajukan Dokumen</span>
            </a>
        </div>
    </div>

    <!-- Filter & Search Section (Figma #30:2064 / #30:2160) -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <!-- Search & Dropdowns -->
            <form action="<?= base_url('/my-documents/completed') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; flex: 1;">
                <?php if (!empty($currentCategory) && $currentCategory !== 'semua'): ?>
                    <input type="hidden" name="category" value="<?= e($currentCategory) ?>">
                <?php endif; ?>

                <!-- Search Input -->
                <div style="position: relative; min-width: 280px; flex: 1; max-width: 380px;">
                    <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; opacity: 0.5;">
                    <input type="text" name="search" value="<?= e($currentSearch ?? '') ?>" placeholder="Cari nama dokumen atau kode pengajuan" 
                           style="width: 100%; height: 38px; padding: 8px 12px 8px 36px; border: 1px solid var(--stroke); border-radius: 4px; font-size: 13px; background: var(--white); outline: none;">
                </div>

                <!-- Dropdown Jenis Dokumen -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 13px; color: #5B6B82; white-space: nowrap;">Jenis dokumen:</span>
                    <select name="type" onchange="this.form.submit()" style="height: 38px; padding: 6px 12px; border: 1px solid var(--stroke); border-radius: 4px; font-size: 13px; background: var(--white); color: #0B1F3A; cursor: pointer;">
                        <option value="">Semua</option>
                        <?php if (!empty($documentTypes)): ?>
                            <?php foreach ($documentTypes as $dt): ?>
                                <option value="<?= $dt['id'] ?>" <?= (isset($currentType) && $currentType == $dt['id']) ? 'selected' : '' ?>>
                                    <?= e($dt['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <!-- Dropdown Periode (Figma #30:2173) -->
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 13px; color: #5B6B82; white-space: nowrap;">Periode</span>
                    <select name="period" onchange="this.form.submit()" style="height: 38px; padding: 6px 12px; border: 1px solid var(--stroke); border-radius: 4px; font-size: 13px; background: var(--white); color: #0B1F3A; cursor: pointer;">
                        <option value="all" <?= (!isset($currentPeriod) || $currentPeriod === 'all') ? 'selected' : '' ?>>Semua waktu</option>
                        <option value="30_days" <?= (isset($currentPeriod) && $currentPeriod === '30_days') ? 'selected' : '' ?>>30 hari terakhir</option>
                        <option value="older" <?= (isset($currentPeriod) && $currentPeriod === 'older') ? 'selected' : '' ?>>Lebih lama</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Category Pills (Figma #30:2176) -->
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $catPills = [
                    'semua'      => 'Semua',
                    'magang'     => 'Magang',
                    'keterangan' => 'Keterangan',
                    'kegiatan'   => 'Kegiatan',
                    'akademik'   => 'Akademik',
                ];
            ?>
            <?php foreach ($catPills as $cKey => $cLabel): ?>
                <?php 
                    $isCatActive = ($currentCategory === $cKey); 
                    $queryParams = [];
                    if ($cKey !== 'semua') $queryParams['category'] = $cKey;
                    if (!empty($currentSearch)) $queryParams['search'] = $currentSearch;
                    if (!empty($currentPeriod) && $currentPeriod !== 'all') $queryParams['period'] = $currentPeriod;
                    if (!empty($currentType)) $queryParams['type'] = $currentType;
                    $catUrl = base_url('/my-documents/completed' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : ''));
                ?>
                <a href="<?= $catUrl ?>" 
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 4px; font-size: 13px; font-weight: 500; text-decoration: none; transition: all 0.2s;
                   <?= $isCatActive ? 'background: var(--primary); color: #fff;' : 'background: var(--white); border: 1px solid var(--stroke); color: #5B6B82;' ?>">
                    <span><?= e($cLabel) ?></span>
                    <?php if ($cKey === 'semua'): ?>
                        <span style="font-size: 11px; font-weight: 600; width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px;
                            <?= $isCatActive ? 'background: #fff; color: var(--primary);' : 'background: #F1F5F9; color: #5B6B82;' ?>">
                            <?= count($documents) ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Table or Empty State (Figma #30:2064) -->
    <?php if (empty($documents)): ?>
        <?php 
            $title = 'Belum ada dokumen yang selesai.';
            $message = 'Dokumen yang telah lengkap disetujui dan ditandatangani akan muncul di sini untuk dapat Anda unduh.';
            $actionUrl = base_url('/my-documents/in-progress');
            $actionText = 'Cek Progres Dokumen';
            include BASE_PATH . '/app/Views/components/empty-state.php'; 
        ?>
    <?php else: ?>
        <div class="table-responsive" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
            <table class="table" style="width: 100%; min-width: 950px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid var(--stroke); color: #5B6B82; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                        <th style="padding: 14px 16px;">PERIHAL</th>
                        <th style="padding: 14px 16px; text-align: center;">NO. PENGAJUAN</th>
                        <th style="padding: 14px 16px; text-align: center;">NO. DOKUMEN SAH</th>
                        <th style="padding: 14px 16px; text-align: center;">TANGGAL PENGAJUAN</th>
                        <th style="padding: 14px 16px; text-align: center;">DI ACC OLEH</th>
                        <th style="padding: 14px 16px; text-align: center;">DITANDATANGANI OLEH</th>
                        <th style="padding: 14px 16px; text-align: center;">TANGGAL SELESAI</th>
                        <th style="padding: 14px 16px; text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr style="border-bottom: 1px solid var(--stroke); vertical-align: middle;">
                            <!-- Perihal: Single Line Only (No duplicate text) -->
                            <td style="padding: 16px; font-weight: 600; color: #0B1F3A; font-size: 14px; min-width: 180px;">
                                <?= e($doc['title']) ?>
                            </td>

                            <!-- No. Pengajuan: Clean IBM Plex Mono (No background box/border) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; color: #3F484D;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </span>
                            </td>

                            <!-- No. Dokumen Sah: Clean IBM Plex Mono SemiBold (No background box/border) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-weight: 600; font-size: 13px; color: #0B1F3A;">
                                    <?= e($doc['letter_number'] ?? 'PNJ/TI/' . date('Y') . '/' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)) ?>
                                </span>
                            </td>

                            <!-- Tanggal Pengajuan -->
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px; white-space: nowrap;">
                                <?= date('l, d F Y', strtotime($doc['created_at'])) ?>
                            </td>

                            <!-- Di ACC Oleh -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 500; background: #F1F5F9; color: #334155; border: 1px solid #E2E8F0;">
                                    <?= e($doc['assigned_staff_name'] ?? 'Admin Jurusan') ?>
                                </span>
                            </td>

                            <!-- Ditandatangani Oleh -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0;">
                                    <?= e($doc['target_signer_name'] ?? 'Ketua Jurusan') ?>
                                </span>
                            </td>

                            <!-- Tanggal Selesai -->
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px; white-space: nowrap;">
                                <?= date('l, d F Y', strtotime($doc['updated_at'] ?? $doc['created_at'])) ?>
                            </td>

                            <!-- Aksi (Unduh with Figma icon + Verification button + Detail text link) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    <a href="<?= base_url('/documents/download/' . $doc['id']) ?>" 
                                       class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; height: 32px; font-size: 12px; font-weight: 500; border-radius: 4px;">
                                        <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" alt="" style="width: 11px; height: 11px;">
                                        <span>Unduh</span>
                                    </a>
                                    <a href="<?= base_url('/verify/' . ($doc['tracking_number'] ?? $doc['submission_code'])) ?>" 
                                       title="Verifikasi Dokumen"
                                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: var(--white); border: 1px solid var(--stroke); border-radius: 4px;">
                                        <img src="<?= asset('assets/icons/icon_btn_action2.svg') ?>" alt="" style="width: 16px; height: 16px;">
                                    </a>
                                    <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" 
                                       style="color: var(--primary); font-size: 12px; font-weight: 500; text-decoration: none; padding: 0 4px;">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar (Figma #30:2064) -->
        <div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-secondary);">
            <div>Menampilkan <?= count($documents) ?> dari <?= count($documents) ?> dokumen</div>
            <div style="display: flex; gap: 4px;">
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                <button type="button" class="btn btn-primary" style="padding: 4px 10px; font-size: 12px;">1</button>
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
            </div>
        </div>
    <?php endif; ?>
</div>
