<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <!-- Header Section (Figma Node #35:3489 / #35:3575) -->
    <div style="display: flex; flex-direction: column; gap: 8px;">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
            <div>
                <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0; letter-spacing: -0.01em;">
                    Ditandatangani Sendiri
                </h1>
                <p style="font-size: 14px; color: #5B6B82; margin: 0;">
                    Dokumen yang Anda tandatangani sendiri tanpa melalui pemeriksaan admin.
                </p>
            </div>
            <div>
                <a href="<?= base_url('/self-sign') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 10px; padding: 10px 20px; font-weight: 600; font-size: 14px; border-radius: 4px; height: 40px; box-sizing: border-box;">
                    <img src="<?= asset('assets/icons/icon_ttd_dokumen.svg') ?>" alt="" style="width: 15px; height: 15px;">
                    <span>Tandatangani Dokumen</span>
                </a>
            </div>
        </div>
        <!-- Accent Line Horizontal (Figma #35:3585: width 60px, height 2px, #FFCC00) -->
        <div style="width: 60px; height: 2px; background: #FFCC00; border-radius: 1px; margin-top: 4px;"></div>
    </div>

    <!-- Filter & Search Section (Figma #35:3489) -->
    <div style="display: flex; flex-direction: column; gap: 16px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <!-- Search & Dropdowns -->
            <form action="<?= base_url('/my-documents/self-signed') ?>" method="GET" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap; flex: 1;">
                <?php if (!empty($currentPeriod) && $currentPeriod !== 'all'): ?>
                    <input type="hidden" name="period" value="<?= e($currentPeriod) ?>">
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

                <!-- Dropdown Periode (Figma #35:3597) -->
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

        <!-- Period Tabs (Figma #35:3489) -->
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <?php
                $periodTabs = [
                    'all'     => 'Semua',
                    '30_days' => '30 hari terakhir',
                    'older'   => 'Lebih lama',
                ];
            ?>
            <?php foreach ($periodTabs as $pKey => $pLabel): ?>
                <?php 
                    $isPActive = ($currentPeriod === $pKey); 
                    $pUrl = base_url('/my-documents/self-signed?period=' . $pKey . (!empty($currentSearch) ? '&search=' . urlencode($currentSearch) : ''));
                ?>
                <a href="<?= $pUrl ?>" 
                   style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 4px; font-size: 13px; font-weight: 500; text-decoration: none; transition: all 0.2s;
                   <?= $isPActive ? 'background: var(--primary); color: #fff;' : 'background: var(--white); border: 1px solid var(--stroke); color: #5B6B82;' ?>">
                    <span><?= e($pLabel) ?></span>
                    <?php if ($pKey === 'all'): ?>
                        <span style="font-size: 11px; font-weight: 600; width: 18px; height: 18px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px;
                            <?= $isPActive ? 'background: #fff; color: var(--primary);' : 'background: #F1F5F9; color: #5B6B82;' ?>">
                            <?= count($documents) ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Table or Empty State (Figma #35:3489) -->
    <?php if (empty($documents)): ?>
        <?php 
            $title = 'Belum ada dokumen yang ditandatangani sendiri.';
            $message = 'Anda dapat menandatangani surat pernyataan atau berkas mandiri secara cepat menggunakan fitur TTD Mandiri.';
            $actionUrl = base_url('/self-sign');
            $actionText = 'Mulai Tanda Tangan Mandiri';
            include BASE_PATH . '/app/Views/components/empty-state.php'; 
        ?>
    <?php else: ?>
        <div class="table-responsive" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
            <table class="table" style="width: 100%; min-width: 850px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid var(--stroke); color: #5B6B82; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                        <th style="padding: 14px 16px;">PERIHAL</th>
                        <th style="padding: 14px 16px; text-align: center;">NO. DOKUMEN</th>
                        <th style="padding: 14px 16px; text-align: center;">TANGGAL DITANDATANGANI</th>
                        <th style="padding: 14px 16px; text-align: center;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <?php 
                            $rawName = $doc['title'];
                            if (!str_ends_with(strtolower($rawName), '.pdf')) {
                                $displayFile = str_replace(' ', '_', $rawName) . '.pdf';
                            } else {
                                $displayFile = $rawName;
                            }
                        ?>
                        <tr style="border-bottom: 1px solid var(--stroke); vertical-align: middle;">
                            <!-- Perihal (File Icon + Filename + Badge Size) -->
                            <td style="padding: 16px; font-weight: 600; color: #0B1F3A; font-size: 14px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 4px; background: #FEE2E2; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M14 2H6C5.46957 2 4.96086 2.21071 4.58579 2.58579C4.21071 2.96086 4 3.46957 4 4V20C4 20.5304 4.21071 21.0391 4.58579 21.4142C4.96086 21.7893 5.46957 22 6 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V8L14 2Z" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                            <path d="M14 2V8H20" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-weight: 600; color: #0B1F3A;"><?= e($displayFile) ?></span>
                                        <span style="font-size: 11px; font-weight: 600; padding: 2px 6px; border-radius: 4px; background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;">
                                            340 KB
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <!-- No. Dokumen (IBM Plex Mono SemiBold) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 600; color: #0B1F3A; background: #F8FAFC; padding: 4px 10px; border-radius: 4px; border: 1px solid #E2E8F0;">
                                    <?= e($doc['letter_number'] ?? $doc['submission_code'] ?? 'MND-' . date('Y') . '-' . str_pad($doc['id'], 4, '0', STR_PAD_LEFT)) ?>
                                </span>
                            </td>

                            <!-- Tanggal Ditandatangani -->
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px; white-space: nowrap;">
                                <?= date('l, d F Y', strtotime($doc['updated_at'] ?? $doc['created_at'])) ?>
                            </td>

                            <!-- Aksi (Unduh + Detail) -->
                            <td style="padding: 16px; text-align: center; white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 8px;">
                                    <a href="<?= base_url('/my-documents/' . $doc['id'] . '/download') ?>" 
                                       class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 13px; font-weight: 600; border-radius: 4px;">
                                        <img src="<?= asset('assets/icons/icon_download_white.svg') ?>" alt="" style="width: 14px; height: 14px;" onerror="this.src='<?= asset('assets/icons/icon_download.svg') ?>'">
                                        <span>Unduh</span>
                                    </a>
                                    <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" 
                                       style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; background: var(--white); border: 1px solid var(--stroke); color: var(--primary); text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 600;">
                                        <span>Detail</span>
                                        <span style="font-size: 12px;">&rarr;</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination Bar (Figma #35:3489) -->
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
