<div class="my-documents-container">
    <!-- Header Row (Figma Node #21:273) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-size: 28px; font-weight: 600; color: var(--text-primary); margin: 0 0 6px 0; letter-spacing: -0.01em;">
                Dokumen Dalam Proses
            </h1>
            <p style="font-size: 14px; color: var(--text-secondary); margin: 0 0 10px 0;">
                Pantau posisi setiap dokumen yang sedang diperiksa dan ditandatangani.
            </p>
            <div style="width: 60px; height: 2px; background: #FFCC00;"></div>
        </div>
        <a href="<?= base_url('/submissions/create') ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; font-size: 14px; font-weight: 600; border-radius: 4px;">
            <img src="<?= asset('assets/icons/icon_plus_doc.svg') ?>" alt="" style="width: 14px; height: 14px;">
            <span>Ajukan Dokumen</span>
        </a>
    </div>

    <!-- Filter Bar (Search + Dropdown Jenis Dokumen) -->
    <div style="display: flex; gap: 16px; align-items: center; margin-bottom: 16px;">
        <form id="filterForm" action="<?= base_url('/my-documents/in-progress') ?>" method="GET" style="display: flex; gap: 16px; width: 100%; margin: 0;">
            <?php if (!empty($currentStatus) && $currentStatus !== 'all'): ?>
                <input type="hidden" name="status" value="<?= e($currentStatus) ?>">
            <?php endif; ?>

            <!-- Search input -->
            <div style="flex: 1; position: relative;">
                <input type="text" name="search" value="<?= e($currentSearch) ?>" placeholder="Cari nama dokumen atau kode pengajuan" 
                       style="width: 100%; padding: 10px 16px 10px 40px; border: 1px solid var(--stroke); border-radius: 4px; font-size: 14px; background: var(--white); font-family: var(--font-family); color: var(--text-primary);">
                <img src="<?= asset('assets/icons/icon_search.svg') ?>" alt="" style="position: absolute; left: 14px; top: 13px; width: 15px; height: 15px; opacity: 0.6;">
            </div>

            <!-- Dropdown Jenis Dokumen (Figma #21:375) -->
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 0 14px; display: flex; align-items: center; gap: 8px; min-width: 260px;">
                <span style="font-size: 13px; color: var(--text-secondary); white-space: nowrap;">Jenis dokumen:</span>
                <select name="type" onchange="this.form.submit()" style="border: none; outline: none; background: transparent; font-size: 13px; font-weight: 500; color: var(--text-primary); cursor: pointer; width: 100%; font-family: var(--font-family); padding: 10px 0;">
                    <option value="">Semua</option>
                    <?php if (!empty($documentTypes)): ?>
                        <?php foreach ($documentTypes as $type): ?>
                            <option value="<?= $type['id'] ?>" <?= ($currentType == $type['id']) ? 'selected' : '' ?>>
                                <?= e($type['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        </form>
    </div>

    <!-- Filter Tabs (Figma Node #21:380) -->
    <div class="status-tabs" style="display: flex; gap: 8px; margin-bottom: 20px; overflow-x: auto;">
        <?php
            $tabs = [
                'all'               => ['label' => 'Semua', 'count' => $counts['all'] ?? 0],
                'submitted'         => ['label' => 'Diajukan', 'count' => $counts['submitted'] ?? 0],
                'checking_staff'    => ['label' => 'Diperiksa TU', 'count' => $counts['checking_staff'] ?? 0],
                'in_verification'   => ['label' => 'Menunggu Verifikasi', 'count' => $counts['in_verification'] ?? 0],
                'waiting_signature' => ['label' => 'Menunggu TTD', 'count' => $counts['waiting_signature'] ?? 0],
            ];
        ?>
        <?php foreach ($tabs as $key => $tab): ?>
            <?php 
                $isActive = ($currentStatus === $key); 
                $queryArr = [];
                if ($key !== 'all') $queryArr['status'] = $key;
                if (!empty($currentSearch)) $queryArr['search'] = $currentSearch;
                if (!empty($currentType)) $queryArr['type'] = $currentType;
                $tabUrl = base_url('/my-documents/in-progress' . (!empty($queryArr) ? '?' . http_build_query($queryArr) : ''));
            ?>
            <a href="<?= $tabUrl ?>" 
               style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 4px; font-size: 14px; font-weight: 500; text-decoration: none; transition: all 0.2s;
               <?= $isActive ? 'background: var(--primary); color: #fff;' : 'background: var(--white); border: 1px solid var(--stroke); color: var(--text-secondary);' ?>">
                <span><?= e($tab['label']) ?></span>
                <span style="font-size: 12px; font-weight: 600; width: 20px; height: 20px; display: inline-flex; align-items: center; justify-content: center; border-radius: 9999px;
                    <?= $isActive ? 'background: #fff; color: var(--primary);' : 'background: #F1F5F9; color: var(--text-secondary);' ?>">
                    <?= $tab['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Table or Empty State (Figma Node #21:404) -->
    <?php if (empty($documents)): ?>
        <?php 
            $title = 'Belum ada dokumen yang diproses.';
            $message = 'Dokumen yang Anda ajukan akan muncul di sini beserta posisinya.';
            $actionUrl = base_url('/submissions/create');
            $actionText = 'Ajukan Dokumen';
            include BASE_PATH . '/app/Views/components/empty-state.php'; 
        ?>
    <?php else: ?>
        <div class="table-responsive" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
            <table class="table" style="width: 100%; min-width: 950px; border-collapse: collapse; text-align: left; font-size: 13px;">
                <thead>
                    <tr style="background: #F1F5FA; border-bottom: 1px solid var(--stroke); color: #5B6B82; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">
                        <th style="padding: 14px 16px; width: 250px;">PERIHAL</th>
                        <th style="padding: 14px 16px; text-align: center; width: 150px;">NO. PENGAJUAN</th>
                        <th style="padding: 14px 16px; width: 150px;">TANGGAL AJUAN</th>
                        <th style="padding: 14px 16px; text-align: center; width: 150px;">POSISI SAAT INI</th>
                        <th style="padding: 14px 16px; text-align: center; width: 150px;">PENANDATANGAN</th>
                        <th style="padding: 14px 16px; text-align: center; width: 150px;">PROGRES</th>
                        <th style="padding: 14px 16px; text-align: center; width: 150px;">STATUS</th>
                        <th style="padding: 14px 16px; text-align: center; width: 200px;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <?php 
                            $curr = (int) ($doc['current_step'] ?? 1);
                            $tot = (int) ($doc['total_steps'] ?? 5);
                        ?>
                        <tr style="border-bottom: 1px solid var(--stroke);">
                            <td style="padding: 16px; font-weight: 600; color: #0B1F3A; font-size: 14px;">
                                <?= e($doc['title']) ?>
                            </td>
                            <td style="padding: 16px; text-align: center;">
                                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; color: #3F484D; background: #F8FAFC; padding: 4px 8px; border-radius: 4px; border: 1px solid #E2E8F0;">
                                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? '-') ?>
                                </span>
                            </td>
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px;">
                                <?= date('l, d F Y', strtotime($doc['created_at'])) ?>
                            </td>
                            <td style="padding: 16px; text-align: center; color: #0B1F3A; font-size: 13px;">
                                <?= e($doc['assigned_staff_name'] ?? 'Admin Prodi TI') ?>
                            </td>
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px;">
                                <?= e($doc['target_signer_name'] ?? '-') ?>
                            </td>
                            <td style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px; font-weight: 500;">
                                Langkah <?= $curr ?> dari <?= $tot ?>
                            </td>
                            <td style="padding: 16px; text-align: center;">
                                <?php
                                    $statusBadge = match($doc['status']) {
                                        'submitted'         => ['label' => 'Diajukan', 'bg' => '#F1F5F9', 'color' => '#475569'],
                                        'checking_staff'    => ['label' => 'Diperiksa TU', 'bg' => '#DCEFF5', 'color' => '#064559'],
                                        'in_verification'   => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'color' => '#B45309'],
                                        'waiting_signature' => ['label' => 'Menunggu TTD', 'bg' => '#FEF3C7', 'color' => '#B45309'],
                                        default             => ['label' => $doc['status'], 'bg' => '#F1F5F9', 'color' => '#475569'],
                                    };
                                ?>
                                <span style="display: inline-block; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: 700; background: <?= $statusBadge['bg'] ?>; color: <?= $statusBadge['color'] ?>;">
                                    <?= e($statusBadge['label']) ?>
                                </span>
                            </td>
                            <td style="padding: 16px; text-align: center;">
                                <a href="<?= base_url('/my-documents/' . $doc['id']) ?>" 
                                   style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; background: var(--primary); color: #fff; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: 600;">
                                    <span>Lihat Detail</span>
                                    <span style="font-size: 12px;">&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-secondary);">
            <div>Menampilkan <?= count($documents) ?> dari <?= $counts['all'] ?? count($documents) ?> dokumen</div>
            <div style="display: flex; gap: 4px;">
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&larr;</button>
                <button type="button" class="btn btn-primary" style="padding: 4px 10px; font-size: 12px;">1</button>
                <button type="button" class="btn" style="padding: 4px 8px; font-size: 12px; background: var(--white); border: 1px solid var(--stroke);" disabled>&rarr;</button>
            </div>
        </div>
    <?php endif; ?>
</div>
