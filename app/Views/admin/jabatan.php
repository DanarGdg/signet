<?php
/**
 * View: Master Admin — Jabatan
 * Sesuai Desain Figma Node #395:329
 *
 * @var string $title
 * @var array  $positions
 * @var array  $jurusans
 * @var array  $allUnits
 * @var array  $lecturers
 * @var array  $pagination
 * @var int    $currentUnitId
 * @var string $currentJabatan
 * @var string $currentStatus
 * @var int    $kosongCount
 * @var int    $pltCount
 * @var int    $totalPositions
 */
$bulanIndo = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

$formatDate = static function (?string $date) use ($bulanIndo): string {
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '-';
    }
    return date('d', $ts) . ' ' . $bulanIndo[(int) date('n', $ts)] . ' ' . date('Y', $ts);
};

$statusLabels = ['definitif' => 'Definitif', 'plt' => 'Plt', 'kosong' => 'Kosong'];
$pageNow = (int) ($pagination['page'] ?? 1);
$pageTotal = (int) ($pagination['pages'] ?? 1);
$queryBase = ['jurusan_id' => $currentUnitId, 'jabatan' => $currentJabatan, 'status' => $currentStatus];
?>

<div class="admin-page-container">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Jabatan</h1>
        <p class="admin-page-desc">Tetapkan pemegang jabatan, masa berlaku, dan tinjau dampaknya terhadap dokumen berjalan.</p>
        <div class="admin-page-accent"></div>
    </header>

    <?php if ((int) $kosongCount > 0 || (int) $pltCount > 0): ?>
        <div class="admin-alert-banner">
            <div class="admin-alert-banner__icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
            <div>
                <p class="admin-alert-banner__title">Perlu tindak lanjut penugasan</p>
                <p class="admin-alert-banner__desc">
                    <?= (int) $kosongCount ?> jabatan kosong dan <?= (int) $pltCount ?> penugasan Plt berakhir dalam 14 hari.
                    Dokumen yang menunggu pada jabatan kosong tidak dapat diteruskan.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <div>
                <h2 class="admin-card-title">Daftar jabatan</h2>
                <p class="admin-muted" style="margin: 4px 0 0 0;"><?= (int) $totalPositions ?> jabatan pada <?= count($jurusans) ?> jurusan</p>
            </div>
            <button type="button" class="admin-btn-primary" onclick="openAdminModal('modalTambahJabatan')">
                + Tetapkan Jabatan
            </button>
        </div>

        <form method="GET" action="<?= base_url('/admin/jabatan') ?>" class="admin-filter-bar" id="filterJabatanForm">
            <div class="admin-search-input-wrap">
                <svg class="admin-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="jabatan" value="<?= e($currentJabatan) ?>" placeholder="Cari nama jabatan..." class="admin-search-input" oninput="debounceFilterJabatan()">
            </div>

            <select name="jurusan_id" class="admin-filter-select" onchange="this.form.submit()">
                <option value="0">Semua unit</option>
                <?php foreach ($allUnits as $unit): ?>
                    <option value="<?= (int) $unit['id'] ?>" <?= (int) $unit['id'] === (int) $currentUnitId ? 'selected' : '' ?>>
                        <?= e($unit['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="admin-filter-select" onchange="this.form.submit()">
                <option value="">Status: Semua</option>
                <option value="definitif" <?= $currentStatus === 'definitif' ? 'selected' : '' ?>>Definitif</option>
                <option value="plt" <?= $currentStatus === 'plt' ? 'selected' : '' ?>>Plt</option>
                <option value="kosong" <?= $currentStatus === 'kosong' ? 'selected' : '' ?>>Kosong</option>
            </select>
        </form>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="min-width: 200px;">JABATAN</th>
                        <th style="min-width: 200px;">UNIT</th>
                        <th style="min-width: 220px;">PEMEGANG</th>
                        <th style="width: 190px;">MASA BERLAKU</th>
                        <th style="width: 110px;">STATUS</th>
                        <th style="width: 150px; text-align: center;">DOKUMEN MENUNGGU</th>
                        <th style="width: 90px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($positions)): ?>
                        <?php foreach ($positions as $pos): ?>
                            <tr>
                                <td>
                                    <strong style="color: #0B1F3A;"><?= e($pos['name']) ?></strong>
                                    <span class="admin-table-sub"><?= e($pos['unit_type'] === 'jurusan' ? 'Tingkat jurusan' : 'Tingkat prodi') ?></span>
                                </td>
                                <td>
                                    <span style="font-weight: 600; color: #0B1F3A;"><?= e($pos['unit_name']) ?></span>
                                    <span class="admin-table-sub"><?= e($pos['unit_code']) ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($pos['lecturer_name'])): ?>
                                        <strong style="color: #0B1F3A;"><?= e($pos['lecturer_name']) ?></strong>
                                        <span class="admin-table-sub"><?= e($pos['lecturer_nip'] ?? '-') ?></span>
                                    <?php else: ?>
                                        <span class="admin-muted">Belum ada pemegang</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size: 14px; color: #475569;">
                                    <?= e($formatDate($pos['start_date'] ?? null)) ?>
                                    &ndash;
                                    <?= e($formatDate($pos['end_date'] ?? null)) ?>
                                </td>
                                <td>
                                    <?php
                                    $statusKey = (string) ($pos['status'] ?? 'definitif');
                                    $badgeClass = $statusKey === 'kosong' ? 'admin-badge--kosong' : ($statusKey === 'plt' ? 'admin-badge--plt' : 'admin-badge--definitif');
                                    ?>
                                    <span class="admin-badge <?= $badgeClass ?>"><?= e($statusLabels[$statusKey] ?? $statusKey) ?></span>
                                </td>
                                <td style="text-align: center; font-weight: 700; color: <?= (int) ($pos['pending_documents'] ?? 0) > 0 ? '#B45309' : '#0C7D9E' ?>;">
                                    <?= (int) ($pos['pending_documents'] ?? 0) ?>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="staff-icon-action" data-tooltip="Ubah jabatan" aria-label="Ubah jabatan"
                                            onclick="openUbahJabatan(<?= htmlspecialchars(json_encode($pos), ENT_QUOTES, 'UTF-8') ?>)">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="admin-empty-state">
                                    <strong>Tidak ada jabatan</strong>
                                    Sesuaikan filter atau tetapkan jabatan baru.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="admin-pagination-bar">
            <span>Menampilkan <?= count($positions) ?> dari <?= (int) ($pagination['total'] ?? count($positions)) ?> jabatan</span>
            <div class="admin-pagination-controls">
                <?php if ($pageNow > 1): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/jabatan?' . http_build_query(array_merge($queryBase, ['page' => $pageNow - 1]))) ?>">&lsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&lsaquo;</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pageTotal; $p++): ?>
                    <a class="admin-page-number <?= $p === $pageNow ? 'active' : '' ?>" href="<?= base_url('/admin/jabatan?' . http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pageNow < $pageTotal): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/jabatan?' . http_build_query(array_merge($queryBase, ['page' => $pageNow + 1]))) ?>">&rsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&rsaquo;</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="admin-callout">
        <div>
            <h3 class="admin-callout-title">Dampak perubahan jabatan</h3>
            <p class="admin-callout-desc">Saat pemegang jabatan diubah, tahapan verifikasi yang masih menunggu dialihkan ke pemegang baru dan jumlah dokumen terdampak dicatat pada riwayat.</p>
        </div>
    </div>
</div>

<!-- Modal: Tetapkan Jabatan -->
<div id="modalTambahJabatan" class="admin-modal-backdrop">
    <div class="admin-modal-content">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Tetapkan Jabatan</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalTambahJabatan')">&times;</button>
        </div>
        <form action="<?= base_url('/admin/jabatan/store') ?>" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-form-group">
                    <label class="admin-form-label">Nama jabatan *</label>
                    <input type="text" name="name" class="admin-form-input" placeholder="mis. Kaprodi" required>
                </div>
                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Unit akademik *</label>
                        <select name="academic_unit_id" class="admin-form-select" required>
                            <?php foreach ($allUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?> (<?= e($unit['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Pemegang jabatan</label>
                        <select name="lecturer_id" class="admin-form-select">
                            <option value="">-- Kosong --</option>
                            <?php foreach ($lecturers as $dosen): ?>
                                <?php if (!empty($dosen['lecturer_id'])): ?>
                                    <option value="<?= (int) $dosen['lecturer_id'] ?>"><?= e($dosen['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Status</label>
                        <select name="status" class="admin-form-select">
                            <option value="definitif">Definitif</option>
                            <option value="plt">Plt</option>
                            <option value="kosong">Kosong</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Mulai berlaku</label>
                        <input type="date" name="start_date" class="admin-form-input">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Berakhir</label>
                        <input type="date" name="end_date" class="admin-form-input">
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalTambahJabatan')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Jabatan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Ubah Jabatan + Dampak Dokumen -->
<div id="modalUbahJabatan" class="admin-modal-backdrop">
    <div class="admin-modal-content admin-modal-content--wide">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Ubah jabatan dan dampak dokumen</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalUbahJabatan')">&times;</button>
        </div>
        <form id="formUbahJabatan" action="" method="POST">
            <?= csrf_field() ?>
            <div class="admin-modal-body">
                <div class="admin-detail-list">
                    <div class="admin-detail-row">
                        <span class="admin-detail-label">Jabatan saat ini</span>
                        <span class="admin-detail-value" id="ubahJabatanCurrent">-</span>
                    </div>
                    <div class="admin-detail-row">
                        <span class="admin-detail-label">Pemegang saat ini</span>
                        <span class="admin-detail-value" id="ubahJabatanCurrentHolder">-</span>
                    </div>
                </div>

                <div class="admin-form-grid">
                    <div class="admin-form-group">
                        <label class="admin-form-label">Nama jabatan *</label>
                        <input type="text" id="ubahJabatanName" name="name" class="admin-form-input" required>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Unit akademik *</label>
                        <select id="ubahJabatanUnit" name="academic_unit_id" class="admin-form-select" required>
                            <?php foreach ($allUnits as $unit): ?>
                                <option value="<?= (int) $unit['id'] ?>"><?= e($unit['name']) ?> (<?= e($unit['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Pemegang baru</label>
                        <select id="ubahJabatanLecturer" name="lecturer_id" class="admin-form-select">
                            <option value="">-- Kosong --</option>
                            <?php foreach ($lecturers as $dosen): ?>
                                <?php if (!empty($dosen['lecturer_id'])): ?>
                                    <option value="<?= (int) $dosen['lecturer_id'] ?>"><?= e($dosen['name']) ?></option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Status</label>
                        <select id="ubahJabatanStatus" name="status" class="admin-form-select">
                            <option value="definitif">Definitif</option>
                            <option value="plt">Plt</option>
                            <option value="kosong">Kosong</option>
                        </select>
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Mulai berlaku</label>
                        <input type="date" id="ubahJabatanStart" name="start_date" class="admin-form-input">
                    </div>
                    <div class="admin-form-group">
                        <label class="admin-form-label">Berakhir</label>
                        <input type="date" id="ubahJabatanEnd" name="end_date" class="admin-form-input">
                    </div>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label">Catatan perubahan</label>
                    <textarea id="ubahJabatanNotes" name="notes" class="admin-form-textarea" rows="2">Perubahan pemegang jabatan oleh Master Admin.</textarea>
                </div>

                <h4 class="admin-modal-section-title">Dampak dokumen</h4>
                <div id="jabatanImpactBox" class="admin-form-note">
                    Pilih pemegang baru untuk melihat ringkasan dokumen yang akan dialihkan.
                </div>

                <h4 class="admin-modal-section-title">Riwayat perubahan</h4>
                <div id="jabatanHistoryBox" class="admin-history-list">
                    <span class="admin-muted">Belum ada riwayat perubahan.</span>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalUbahJabatan')">Batal</button>
                <button type="submit" class="admin-btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
