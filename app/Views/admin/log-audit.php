<?php
/**
 * View: Master Admin — Log Audit
 * Sesuai Desain Figma Node #395:438
 *
 * @var string $title
 * @var array  $logs
 * @var array  $pagination
 * @var array  $jurusans
 * @var array  $actionOptions
 * @var string $search
 * @var int    $unitId
 * @var string $role
 * @var string $action
 * @var string $periode
 * @var int    $totalLogs
 */
$bulanIndo = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
    7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

$formatDateTime = static function (?string $date) use ($bulanIndo): string {
    if (empty($date)) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '-';
    }
    return date('d', $ts) . ' ' . $bulanIndo[(int) date('n', $ts)] . ' ' . date('Y', $ts)
        . ' · ' . date('H:i', $ts);
};

$roleLabels = [
    'mahasiswa'     => 'Mahasiswa',
    'staff_tu'      => 'Staff TU',
    'dosen'         => 'Dosen',
    'verifikator'   => 'Verifikator',
    'penandatangan' => 'Penandatangan',
    'master_admin'  => 'Master Admin',
    'sistem'        => 'Sistem',
];

$roleBadgeClass = static function (string $roleKey): string {
    if ($roleKey === 'master_admin') {
        return 'admin-role-badge admin-role-badge--gold';
    }
    if ($roleKey === 'staff_tu') {
        return 'admin-role-badge admin-role-badge--primary';
    }
    if (in_array($roleKey, ['dosen', 'verifikator', 'penandatangan'], true)) {
        return 'admin-role-badge admin-role-badge--green';
    }
    return 'admin-role-badge';
};

$pageNow = (int) ($pagination['page'] ?? 1);
$pageTotal = (int) ($pagination['pages'] ?? 1);
$queryBase = [
    'search'    => $search,
    'jurusan_id'=> $unitId,
    'peran'     => $role,
    'aktivitas' => $action,
    'periode'   => $periode,
];
$hasFilter = ($search !== null && $search !== '')
    || (int) $unitId > 0
    || (!empty($role) && $role !== 'semua')
    || (!empty($action) && $action !== 'semua')
    || (!empty($periode) && $periode !== 'semua');
?>

<div class="admin-page-container">
    <header class="admin-page-header">
        <h1 class="admin-page-title">Log audit</h1>
        <p class="admin-page-desc">Telusuri rekam jejak aktivitas pengguna dan perubahan data untuk kepatuhan hukum.</p>
        <div class="admin-page-accent"></div>
    </header>

    <div class="admin-summary-strip">
        <div class="admin-summary-item">
            <span class="admin-summary-label">Total log tercatat</span>
            <span class="admin-summary-value"><?= number_format((int) $totalLogs, 0, ',', '.') ?></span>
        </div>
        <div class="admin-summary-item">
            <span class="admin-summary-label">Periode</span>
            <span class="admin-summary-value" style="font-size: 16px;">
                <?php
                $periodeLabels = [
                    'semua'    => 'Semua waktu',
                    'hari_ini' => 'Hari ini',
                    '7_hari'   => '7 hari terakhir',
                    '30_hari'  => '30 hari terakhir',
                    'bulan_ini'=> 'Bulan ini',
                ];
                echo e($periodeLabels[$periode] ?? 'Semua waktu');
                ?>
            </span>
        </div>
        <div class="admin-summary-item">
            <span class="admin-summary-label">Filter aktif</span>
            <span class="admin-summary-value" style="font-size: 16px;"><?= $hasFilter ? 'Ya' : 'Tidak' ?></span>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2 class="admin-card-title">Rekam jejak aktivitas</h2>
        </div>

        <form method="GET" action="<?= base_url('/admin/log-audit') ?>" class="admin-filter-bar" id="filterAuditForm">
            <div class="admin-search-input-wrap">
                <svg class="admin-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="text" name="search" value="<?= e((string) $search) ?>" placeholder="Cari pengguna, aksi, atau deskripsi..." class="admin-search-input" oninput="debounceFilterAudit()">
            </div>

            <select name="jurusan_id" class="admin-filter-select" onchange="this.form.submit()">
                <option value="0">Semua unit</option>
                <?php foreach ($jurusans as $unit): ?>
                    <option value="<?= (int) $unit['id'] ?>" <?= (int) $unit['id'] === (int) $unitId ? 'selected' : '' ?>>
                        <?= e($unit['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="peran" class="admin-filter-select" onchange="this.form.submit()">
                <option value="semua">Semua peran</option>
                <?php foreach ($roleLabels as $roleKey => $roleLabel): ?>
                    <?php if ($roleKey === 'sistem') { continue; } ?>
                    <option value="<?= e($roleKey) ?>" <?= $role === $roleKey ? 'selected' : '' ?>><?= e($roleLabel) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="aktivitas" class="admin-filter-select" onchange="this.form.submit()">
                <option value="semua">Semua aktivitas</option>
                <?php foreach ($actionOptions as $actionOption): ?>
                    <option value="<?= e($actionOption) ?>" <?= $action === $actionOption ? 'selected' : '' ?>>
                        <?= e($actionOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="periode" class="admin-filter-select" onchange="this.form.submit()">
                <option value="semua" <?= $periode === 'semua' ? 'selected' : '' ?>>Semua waktu</option>
                <option value="hari_ini" <?= $periode === 'hari_ini' ? 'selected' : '' ?>>Hari ini</option>
                <option value="7_hari" <?= $periode === '7_hari' ? 'selected' : '' ?>>7 hari terakhir</option>
                <option value="30_hari" <?= $periode === '30_hari' ? 'selected' : '' ?>>30 hari terakhir</option>
                <option value="bulan_ini" <?= $periode === 'bulan_ini' ? 'selected' : '' ?>>Bulan ini</option>
            </select>

            <?php if ($hasFilter): ?>
                <a href="<?= base_url('/admin/log-audit') ?>" class="admin-btn-outline">Reset</a>
            <?php endif; ?>
        </form>

        <div class="admin-table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 160px;">WAKTU</th>
                        <th style="min-width: 200px;">PENGGUNA</th>
                        <th style="width: 150px;">PERAN</th>
                        <th style="min-width: 170px;">UNIT</th>
                        <th style="min-width: 200px;">AKTIVITAS</th>
                        <th style="min-width: 280px;">DESKRIPSI</th>
                        <th style="width: 90px; text-align: right;">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $roleKey = (string) ($log['role'] ?? '');
                            $userName = (string) ($log['user_name'] ?? 'Sistem');
                            $unitName = (string) ($log['unit_name'] ?? '');
                            $unitCode = (string) ($log['unit_code'] ?? '');
                            ?>
                            <tr>
                                <td style="white-space: nowrap; color: #475569; font-size: 14px;">
                                    <?= e($formatDateTime($log['created_at'] ?? null)) ?>
                                </td>
                                <td>
                                    <strong style="color: #0B1F3A;"><?= e($userName) ?></strong>
                                    <span class="admin-table-sub"><?= e($log['email'] ?? '-') ?></span>
                                </td>
                                <td>
                                    <span class="<?= e($roleBadgeClass($roleKey)) ?>">
                                        <?= e($roleLabels[$roleKey] ?? ucwords(str_replace('_', ' ', $roleKey !== '' ? $roleKey : 'sistem'))) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($unitName !== ''): ?>
                                        <span style="font-weight: 600; color: #0B1F3A;"><?= e($unitName) ?></span>
                                        <?php if ($unitCode !== ''): ?>
                                            <span class="admin-table-sub"><?= e($unitCode) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="admin-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="admin-code"><?= e($log['action'] ?? '-') ?></span>
                                </td>
                                <td style="color: #475569;">
                                    <?= e($log['description'] ?? '-') ?>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="staff-icon-action staff-icon-action--outline" data-tooltip="Lihat detail" aria-label="Lihat detail"
                                            onclick="openAuditDetail(<?= htmlspecialchars(json_encode($log), ENT_QUOTES, 'UTF-8') ?>)">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7">
                                <div class="admin-empty-state">
                                    <strong>Tidak ada log audit</strong>
                                    Sesuaikan filter atau rentang waktu yang dipilih.
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="admin-pagination-bar">
            <span>Menampilkan <?= count($logs) ?> dari <?= (int) ($pagination['total'] ?? count($logs)) ?> log</span>
            <div class="admin-pagination-controls">
                <?php if ($pageNow > 1): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/log-audit?' . http_build_query(array_merge($queryBase, ['page' => $pageNow - 1]))) ?>">&lsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&lsaquo;</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $pageTotal; $p++): ?>
                    <a class="admin-page-number <?= $p === $pageNow ? 'active' : '' ?>" href="<?= base_url('/admin/log-audit?' . http_build_query(array_merge($queryBase, ['page' => $p]))) ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($pageNow < $pageTotal): ?>
                    <a class="admin-page-number" href="<?= base_url('/admin/log-audit?' . http_build_query(array_merge($queryBase, ['page' => $pageNow + 1]))) ?>">&rsaquo;</a>
                <?php else: ?>
                    <span class="admin-page-number">&rsaquo;</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="admin-callout">
        <div>
            <h3 class="admin-callout-title">Retensi dan kepatuhan</h3>
            <p class="admin-callout-desc">Log audit bersifat baca saja. Setiap perubahan data penting pada modul Master Admin otomatis dicatat beserta waktu, pengguna, unit, dan alamat IP.</p>
        </div>
    </div>
</div>

<!-- Modal: Detail Log Audit -->
<div id="modalDetailAudit" class="admin-modal-backdrop">
    <div class="admin-modal-content admin-modal-content--wide">
        <div class="admin-modal-header">
            <h3 class="admin-modal-title">Detail log audit</h3>
            <button type="button" class="admin-modal-close" onclick="closeAdminModal('modalDetailAudit')">&times;</button>
        </div>
        <div class="admin-modal-body">
            <div class="admin-detail-list">
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Waktu</span>
                    <span class="admin-detail-value" id="auditDetailTime">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Pengguna</span>
                    <span class="admin-detail-value" id="auditDetailUser">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Peran</span>
                    <span class="admin-detail-value" id="auditDetailRole">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Unit</span>
                    <span class="admin-detail-value" id="auditDetailUnit">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Aktivitas</span>
                    <span class="admin-detail-value" id="auditDetailAction">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Deskripsi</span>
                    <span class="admin-detail-value" id="auditDetailDesc">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">Alamat IP</span>
                    <span class="admin-detail-value" id="auditDetailIp">-</span>
                </div>
                <div class="admin-detail-row">
                    <span class="admin-detail-label">ID log</span>
                    <span class="admin-detail-value" id="auditDetailId">-</span>
                </div>
            </div>
        </div>
        <div class="admin-modal-footer">
            <button type="button" class="admin-btn-outline" onclick="closeAdminModal('modalDetailAudit')">Tutup</button>
        </div>
    </div>
</div>

<script>
window.SIGNET_AUDIT_MONTHS = <?= json_encode($bulanIndo, JSON_UNESCAPED_UNICODE) ?>;
window.SIGNET_AUDIT_ROLES = <?= json_encode($roleLabels, JSON_UNESCAPED_UNICODE) ?>;
</script>
