<?php
$user = $user ?? auth_user();
$fullName = trim((string) ($user['name'] ?? ''));
$nameWithoutDegrees = trim((string) preg_replace('/,.*$/', '', $fullName));
$nameParts = $nameWithoutDegrees !== '' ? (preg_split('/\s+/', $nameWithoutDegrees) ?: []) : [];
$leadingTitles = ['prof', 'dr', 'drs', 'dra', 'ir', 'h', 'hj', 'kh', 'ns', 'apt', 'tgk', 'r', 'ra'];
while (!empty($nameParts)) {
    $normalizedToken = strtolower(str_replace('.', '', $nameParts[0]));
    if (!in_array($normalizedToken, $leadingTitles, true)) {
        break;
    }
    array_shift($nameParts);
}
$firstName = $nameParts[0] ?? ($fullName !== '' ? explode(' ', $fullName)[0] : 'Dosen');
$stats = $stats ?? ['signature' => 0, 'approval' => 0, 'students' => 0, 'completed' => 0];
$documents = $documents ?? [];
$olderCount = (int) ($olderCount ?? 0);
$signatureCount = (int) ($stats['signature'] ?? 0);
$approvalCount = (int) ($stats['approval'] ?? 0);
$studentCount = (int) ($stats['students'] ?? 0);
$primaryActionCount = $signatureCount + $approvalCount;
$primaryActionUrl = ($signatureCount === 0 && $approvalCount > 0)
    ? '/dosen/perlu-tindakan/acc'
    : '/dosen/perlu-tindakan/tanda-tangan';
$defaultQueueUrl = $signatureCount > 0
    ? '/dosen/perlu-tindakan/tanda-tangan'
    : ($approvalCount > 0
        ? '/dosen/perlu-tindakan/acc'
        : ($studentCount > 0 ? '/dosen/perlu-tindakan/dari-mahasiswa' : '/dosen/perlu-tindakan/tanda-tangan'));
$oldestDocumentUrl = (!empty($documents) && !empty($documents[0]['action_url']))
    ? (string) $documents[0]['action_url']
    : $defaultQueueUrl;
$quickActions = [
    ['url' => $primaryActionUrl, 'label' => 'Saya ingin menandatangani atau menyetujui dokumen', 'count' => $primaryActionCount, 'icon' => 'pen'],
    ['url' => '/dosen/perlu-tindakan/dari-mahasiswa', 'label' => 'Saya ingin meninjau dokumen dari mahasiswa', 'count' => $studentCount, 'icon' => 'cap'],
    ['url' => '/dosen/minta-surat', 'label' => 'Saya ingin meminta dibuatkan surat', 'count' => null, 'icon' => 'file'],
];
$statCards = [
    ['label' => 'Perlu tanda tangan', 'value' => (int) $stats['signature'], 'tone' => 'blue', 'icon' => 'pen'],
    ['label' => 'Perlu ACC', 'value' => (int) $stats['approval'], 'tone' => 'blue', 'icon' => 'shield'],
    ['label' => 'Dari mahasiswa', 'value' => (int) $stats['students'], 'tone' => 'blue', 'icon' => 'cap'],
    ['label' => 'Selesai bulan ini', 'value' => (int) $stats['completed'], 'tone' => 'green', 'icon' => 'check'],
];
?>

<div class="dosen-dashboard">
    <div class="dosen-page-header dosen-dashboard-header">
        <div class="dosen-page-header-text">
            <h1 class="dosen-page-title">Selamat datang, <?= e($firstName) ?></h1>
            <p class="dosen-page-subtitle">Ringkasan dokumen yang menunggu tindakan Anda.</p>
            <div class="dosen-accent-line"></div>
        </div>
    </div>

    <section class="dosen-quick-actions" aria-label="Aksi cepat">
        <?php foreach ($quickActions as $index => $action): ?>
            <a class="dosen-quick-card<?= $index === 0 && $action['count'] > 0 ? ' is-highlighted' : '' ?>" href="<?= e(base_url($action['url'])) ?>">
                <span class="dosen-quick-card-top">
                    <span class="dosen-quick-icon" aria-hidden="true">
                        <?php if ($action['icon'] === 'pen'): ?>
                            <svg viewBox="0 0 48 48"><path d="m8 33 23-23 7 7-23 23H8v-7Z"/><path d="m27 14 7 7M8 40h31"/></svg>
                        <?php elseif ($action['icon'] === 'cap'): ?>
                            <svg viewBox="0 0 48 48"><path d="m4 17 20-11 20 11-20 11L4 17Z"/><path d="M12 22v11l12 7 12-7V22M44 18v14"/></svg>
                        <?php else: ?>
                            <svg viewBox="0 0 48 48"><path d="M11 4h18l10 10v30H11zM29 4v11h10M24 22v14M17 29h14"/></svg>
                        <?php endif; ?>
                    </span>
                    <?php if ($action['count'] !== null): ?><span class="dosen-quick-count"><?= (int) $action['count'] ?></span><?php endif; ?>
                </span>
                <span class="dosen-quick-label"><?= e($action['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </section>

    <?php if ($olderCount > 0): ?>
        <div class="dosen-dashboard-warning" role="status">
            <span aria-hidden="true">!</span>
            <span><?= $olderCount ?> dokumen sudah menunggu lebih dari 2 hari.</span>
            <a href="<?= e(base_url($oldestDocumentUrl)) ?>">Lihat dokumen terlama <span aria-hidden="true">→</span></a>
        </div>
    <?php endif; ?>

    <section class="dosen-stat-grid" aria-label="Ringkasan permintaan">
        <?php foreach ($statCards as $stat): ?>
            <article class="dosen-stat-card">
                <span class="dosen-stat-icon <?= e($stat['tone']) ?>" aria-hidden="true">
                    <?php if ($stat['icon'] === 'pen'): ?>
                        <svg viewBox="0 0 24 24"><path d="m4 16 11-11 4 4L8 20H4v-4Z"/><path d="m13 7 4 4"/></svg>
                    <?php elseif ($stat['icon'] === 'shield'): ?>
                        <svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8-8 10-4.6-2-8-5-8-10V6l8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-5"/></svg>
                    <?php elseif ($stat['icon'] === 'cap'): ?>
                        <svg viewBox="0 0 24 24"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11v5l6 3 6-3v-5M22 9v7"/></svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg>
                    <?php endif; ?>
                </span>
                <span class="dosen-stat-copy">
                    <span class="dosen-stat-label"><?= e($stat['label']) ?></span>
                    <strong class="dosen-stat-value"><?= (int) $stat['value'] ?></strong>
                </span>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="dosen-waiting-card">
        <div class="dosen-waiting-header">
            <h2>Menunggu Anda <span class="dosen-waiting-dot" aria-hidden="true"></span></h2>
            <a href="<?= e(base_url($defaultQueueUrl)) ?>">Lihat semua</a>
        </div>

        <?php if ($documents === []): ?>
            <div class="dosen-waiting-empty">
                <span class="dosen-empty-check" aria-hidden="true">
                    <svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="16"/><path d="m16 24 5 5 11-12"/></svg>
                </span>
                <h3>Tidak ada dokumen yang menunggu.</h3>
                <p>Dokumen yang memerlukan tanda tangan atau tinjauan Anda akan muncul di sini.</p>
            </div>
        <?php else: ?>
            <div class="dosen-waiting-table-wrap">
                <table class="dosen-waiting-table">
                    <thead><tr>
                        <th>No. Pengajuan</th><th>Nama dokumen</th><th>Pemohon/asal</th><th>Peran</th><th>Jenis tindakan</th><th>Menunggu</th><th>Aksi</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($documents as $document): ?>
                            <tr>
                                <td class="dosen-doc-code"><?= e($document['submission_code']) ?></td>
                                <td class="dosen-doc-title"><?= e($document['title']) ?></td>
                                <td><?= e($document['applicant']) ?></td>
                                <td><span class="dosen-doc-role"><?= e($document['role_label']) ?></span></td>
                                <td><span class="dosen-action-type <?= $document['action_label'] === 'ACC' ? 'is-approval' : 'is-signature' ?>"><?= e($document['action_label']) ?></span></td>
                                <td class="dosen-waiting-time<?= $document['waiting_days'] >= 2 ? ' is-late' : '' ?>"><span aria-hidden="true">◷</span> <?= (int) $document['waiting_days'] ?> hari</td>
                                <td><a class="dosen-open-document" href="<?= e(base_url($document['action_url'])) ?>">Buka</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
