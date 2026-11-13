<?php
$user = $user ?? auth_user();

$fullName = trim((string) ($user['name'] ?? ''));
$firstName = $fullName !== '' ? explode(' ', $fullName)[0] : 'Aulia';

$unitType = (string) ($user['academic_unit_type'] ?? 'prodi');
$unitLabel = $unitType === 'jurusan' ? 'Jurusan' : 'Prodi';
$defaultUnitName = $unitType === 'jurusan' ? 'Teknik Informatika & Komputer' : 'Teknik Informatika';
$unitName = trim((string) ($user['unit_name'] ?? '')) ?: $defaultUnitName;

// TODO: Ganti data dummy statistik dengan data asli dari controller/model.
$stats = [
    ['label' => 'Perlu Diperiksa', 'value' => 2, 'icon' => 'icon_clipboard_info.svg'],
    ['label' => 'Menunggu Pejabat', 'value' => 3, 'icon' => 'icon_sign_badge.svg'],
    ['label' => 'Pengajuan dalam Proses', 'value' => 1, 'icon' => 'icon_flow_route.svg'],
    ['label' => 'Permintaan Dosen', 'value' => 14, 'icon' => 'icon_user.svg'],
];

// TODO: Ganti data dummy aksi cepat dengan tautan/angka asli dari controller/model.
$quickActions = [
    [
        'href'  => base_url('/staff/queue/needs-review'),
        'icon'  => 'icon_clipboard_info.svg',
        'text'  => 'Saya ingin memeriksa dokumen yang masuk',
        'count' => 8,
    ],
    [
        'href'  => base_url('/staff/lecturer-requests'),
        'icon'  => 'icon_rules_edit.svg',
        'text'  => 'Saya ingin memproses permintaan dosen',
        'count' => 8,
    ],
    [
        'href'  => base_url('/staff/submissions/create'),
        'icon'  => 'icon_cta_ajukan.svg',
        'text'  => 'Saya ingin mengajukan dokumen untuk ditandatangani',
        'count' => null,
        'subtext' => 'atau ajukan banyak sekaligus',
    ],
];

// TODO: Ganti data dummy banner dengan data asli dari controller/model.
$banners = [
    [
        'icon'      => 'figma_banner_warn.svg',
        'text'      => '3 dokumen sudah menunggu lebih dari 2 hari.',
        'link'      => base_url('/staff/queue/needs-review'),
        'link_text' => 'Lihat dokumen terlama',
    ],
    [
        'icon'      => 'figma_warn_circle.svg',
        'text'      => '1 pengajuan Anda perlu diperbaiki.',
        'link'      => base_url('/my-documents/in-progress'),
        'link_text' => 'Buka Pengajuan Saya',
    ],
];

// TODO: Ganti data dummy dokumen terlama dengan data asli dari controller/model.
$oldestDocuments = [
    [
        'code'    => 'PGJ-2026-0117',
        'title'   => 'Surat Pengantar Magang',
        'direct'  => false,
        'name'    => 'Bagas Wicaksono',
        'nim'     => '24649929422',
        'flow'    => ['Periksa', 'Kaprodi', 'Kajur'],
        'waiting' => '3 hari',
    ],
    [
        'code'    => 'PGJ-2026-0117',
        'title'   => 'Surat Keterangan Mahasiswa Aktif',
        'direct'  => false,
        'name'    => 'Bagas Wicaksono',
        'nim'     => '24649929422',
        'flow'    => ['Periksa', 'Kaprodi', 'Kajur'],
        'waiting' => '3 hari',
    ],
    [
        'code'    => 'PGJ-2026-0117',
        'title'   => 'Surat Persetujuan MBKM',
        'direct'  => false,
        'name'    => 'Bagas Wicaksono',
        'nim'     => '24649929422',
        'flow'    => ['Periksa', 'Kaprodi', 'Kajur'],
        'waiting' => '3 hari',
    ],
    [
        'code'    => 'PGJ-2026-0117',
        'title'   => 'Surat Rekomendasi Lomba',
        'direct'  => false,
        'name'    => 'Bagas Wicaksono',
        'nim'     => '24649929422',
        'flow'    => ['Periksa', 'Kaprodi', 'Kajur'],
        'waiting' => '3 hari',
    ],
    [
        'code'    => 'PGJ-2026-0117',
        'title'   => 'Logbook Bimbingan PKL',
        'direct'  => true,
        'name'    => 'Bagas Wicaksono',
        'nim'     => '24649929422',
        'flow'    => ['Periksa', 'Kaprodi', 'Kajur'],
        'waiting' => '3 hari',
    ],
];

$thStyle = 'padding: 12px 24px; font-size: 12px; font-weight: 700; color: #64748B; text-transform: uppercase; white-space: nowrap;';
?>

<style>
    /* Ikon satu warna: warna diatur lewat "color", jadi kontras mudah dikontrol */
    .staff-queue-container .mask-icon {
        display: inline-block;
        flex-shrink: 0;
        background-color: currentColor;
        -webkit-mask-repeat: no-repeat;
        mask-repeat: no-repeat;
        -webkit-mask-position: center;
        mask-position: center;
        -webkit-mask-size: contain;
        mask-size: contain;
    }

    /* Tabel: sorot baris saat kursor di atasnya */
    .staff-queue-container .table-docs tbody tr { transition: background 0.15s; }
    .staff-queue-container .table-docs tbody tr:hover { background: #F8FAFC; }
    .staff-queue-container .table-docs td { vertical-align: middle; }

    /* Kolom Alur: ukuran chip dibesarkan agar terbaca */
    .staff-queue-container .staff-flow-chain { display: flex; align-items: center; gap: 8px; }
    .staff-queue-container .staff-flow-step {
        font-size: 14px;
        font-weight: 600;
        line-height: 1;
        padding: 6px 12px;
        border-radius: 4px;
        white-space: nowrap;
    }
    .staff-queue-container .staff-flow-step.pending {
        background: #F1F5F9;
        color: #475569;
        border: 1px solid #E2E8F0;
    }
</style>

<div class="staff-queue-container">
    <div class="dashboard-header" style="margin-bottom: 24px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">
            Selamat datang, <?= e($firstName) ?>
        </h1>
        <p style="color: #5B6B82; font-size: 17px; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
            Ringkasan pekerjaan Anda di <?= e($unitLabel . ' ' . $unitName) ?>.
        </p>
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>

    <!-- Aksi cepat -->
    <div class="quick-action-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px;">
        <?php foreach ($quickActions as $action): ?>
            <a href="<?= e($action['href']) ?>" class="quick-action-card" style="position: relative; gap: 16px; min-height: 160px;">
                <?php if ($action['count'] !== null): ?>
                    <span style="position: absolute; top: 12px; right: 12px; background: #FFCC00; color: #064559; font-size: 15px; font-weight: 700; line-height: 20px; padding: 2px 10px; border-radius: 4px; box-shadow: 0 1px 1px rgba(0, 0, 0, 0.05);">
                        <?= (int) $action['count'] ?>
                    </span>
                <?php endif; ?>
                <div class="action-icon-box" style="width: 64px; height: 64px;">
                    <span class="mask-icon" aria-hidden="true"
                          style="width: 44px; height: 44px; color: #00637E; -webkit-mask-image: url('<?= e(asset('assets/icons/' . $action['icon'])) ?>'); mask-image: url('<?= e(asset('assets/icons/' . $action['icon'])) ?>');"></span>
                </div>
                <div class="action-card-text" style="font-size: 17px; font-weight: 600; line-height: 1.4; color: #0B1F3A;">
                    <?= e($action['text']) ?>
                    <?php if (!empty($action['subtext'])): ?>
                        <div style="display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 8px; font-size: 14px; font-weight: 600; color: #0C7D9E;">
                            <span><?= e($action['subtext']) ?></span>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </div>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Banner peringatan -->
    <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 24px;">
        <?php foreach ($banners as $banner): ?>
            <div style="background: #FFF7ED; border-radius: 4px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                    <img src="<?= asset('assets/icons/' . $banner['icon']) ?>" alt="" style="width: 20px; height: 20px; object-fit: contain; flex-shrink: 0;">
                    <span style="font-size: 16px; font-weight: 500; color: #C2410C; line-height: 22px;"><?= e($banner['text']) ?></span>
                </div>
                <a href="<?= e($banner['link']) ?>" style="display: inline-flex; align-items: center; gap: 6px; font-size: 16px; font-weight: 700; color: #0C7D9E; text-decoration: none; white-space: nowrap;">
                    <span><?= e($banner['link_text']) ?></span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Statistik -->
    <div class="stat-card-grid" style="gap: 16px; margin-bottom: 24px;">
        <?php foreach ($stats as $stat): ?>
            <div class="stat-card" style="gap: 14px; padding: 20px;">
                <div class="stat-icon" style="width: 48px; height: 48px; border-radius: 4px; background: #D3EBF3; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <span class="mask-icon" aria-hidden="true"
                          style="width: 26px; height: 26px; color: #00637E; -webkit-mask-image: url('<?= e(asset('assets/icons/' . $stat['icon'])) ?>'); mask-image: url('<?= e(asset('assets/icons/' . $stat['icon'])) ?>');"></span>
                </div>
                <div style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                    <span style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; color: #34445C; line-height: 1.3;"><?= e($stat['label']) ?></span>
                    <span style="font-size: 32px; font-weight: 700; line-height: 38px; color: #00637E;"><?= (int) $stat['value'] ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabel dokumen terlama -->
    <div class="card" style="padding: 24px; border-radius: 4px; background: #FFFFFF; border: 1px solid #E2E8F0; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; flex-wrap: wrap;">
            <h2 style="font-size: 20px; font-weight: 700; color: #191C1F; margin: 0;">Terlama menunggu pemeriksaan</h2>
            <a href="<?= base_url('/staff/queue/needs-review') ?>" style="font-size: 16px; font-weight: 600; color: #0C7D9E; text-decoration: none; white-space: nowrap;">
                Lihat semua
            </a>
        </div>

        <!-- Scroll horizontal, sama seperti beranda mahasiswa -->
        <div class="table-responsive" style="overflow-x: auto; -webkit-overflow-scrolling: touch;">
            <table class="table-signet table-docs" style="width: max-content; min-width: 100%; border-collapse: collapse; text-align: left;">
                <thead>
                    <tr style="border-bottom: 2px solid #EDF2F7; background: #FAFAFA;">
                        <th style="<?= $thStyle ?> min-width: 190px;">No. Pengajuan</th>
                        <th style="<?= $thStyle ?> min-width: 300px;">Nama Dokumen</th>
                        <th style="<?= $thStyle ?> min-width: 200px;">Pemohon</th>
                        <th style="<?= $thStyle ?> min-width: 170px;">NIM</th>
                        <th style="<?= $thStyle ?> min-width: 290px;">Alur</th>
                        <th style="<?= $thStyle ?> min-width: 150px;">Menunggu</th>
                        <th style="<?= $thStyle ?> min-width: 150px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($oldestDocuments as $doc): ?>
                        <tr style="border-bottom: 1px solid #F1F5F9;">
                            <!-- No. Pengajuan -->
                            <td style="padding: 18px 24px; min-width: 190px; color: #64748B; font-family: 'IBM Plex Mono', monospace; font-size: 16px; white-space: nowrap;">
                                <?= e($doc['code']) ?>
                            </td>

                            <!-- Nama Dokumen -->
                            <td style="padding: 18px 24px; min-width: 300px; font-weight: 600; color: #1E293B; font-size: 16px;">
                                <?php if ($doc['direct']): ?>
                                    <span style="display: inline-block; margin-bottom: 6px; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: #0C7D9E; color: #FFFFFF; white-space: nowrap;">Langsung ke dosen</span><br>
                                <?php endif; ?>
                                <div style="max-width: 300px; line-height: 1.4;"><?= e($doc['title']) ?></div>
                            </td>

                            <!-- Pemohon -->
                            <td style="padding: 18px 24px; min-width: 200px; color: #475569; font-size: 16px;">
                                <?= e($doc['name']) ?>
                            </td>

                            <!-- NIM -->
                            <td style="padding: 18px 24px; min-width: 170px; color: #475569; font-size: 16px; white-space: nowrap;">
                                <?= e($doc['nim']) ?>
                            </td>

                            <!-- Alur -->
                            <td style="padding: 18px 24px; min-width: 290px;">
                                <div class="staff-flow-chain">
                                    <?php foreach ($doc['flow'] as $index => $step): ?>
                                        <?php if ($index > 0): ?>
                                            <span style="color: #94A3B8; font-size: 14px;">&rarr;</span>
                                        <?php endif; ?>
                                        <span class="staff-flow-step <?= $index === 0 ? 'current' : 'pending' ?>" style="<?= $index === 0 ? 'background: #0C7D9E; color: #FFFFFF;' : '' ?>">
                                            <?= e($step) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>

                            <!-- Menunggu -->
                            <td style="padding: 18px 24px; min-width: 150px; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; gap: 6px; font-size: 16px; font-weight: 700; color: #C2410C;">
                                    <img src="<?= asset('assets/icons/figma_warn_circle.svg') ?>" alt="" style="width: 16px; height: 16px; object-fit: contain;">
                                    <span><?= e($doc['waiting']) ?></span>
                                </span>
                            </td>

                            <!-- Aksi -->
                            <td style="padding: 18px 24px; min-width: 150px; white-space: nowrap; text-align: center;">
                                <a href="<?= base_url('/staff/queue/needs-review') ?>" class="btn-action-periksa" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 40px; box-sizing: border-box; padding: 0 16px; font-size: 15px; font-weight: 600; border-radius: 4px;">
                                    <span>Periksa</span>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="9 18 15 12 9 6"></polyline>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
