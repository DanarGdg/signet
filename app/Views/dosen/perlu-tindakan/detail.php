<?php
$doc = $document;
$isStudent = $mode === 'dari_mahasiswa';
$isAcc = $mode === 'acc';
$mainAction = $isStudent ? 'sign' : ($isAcc ? 'approve' : 'sign');
$mainLabel = $isStudent || !$isAcc ? 'Tanda Tangani' : 'Setujui (ACC)';
$mainIntro = $isAcc
    ? 'Persetujuan Anda tercatat pada halaman verifikasi.'
    : ($isStudent
        ? 'Tanda tangani dokumen yang diajukan langsung oleh mahasiswa.'
        : 'Berkas sudah diperiksa Admin Prodi Teknik Informatika.');

$meta = (string) ($doc['applicant_meta'] ?? '');
$pieces = preg_split('/\s*[·|]\s*/u', $meta);
$nim = $isStudent ? ($doc['nim'] ?? '') : ($pieces[0] ?? '');
$class = $isStudent ? ($doc['class'] ?? '') : ($pieces[1] ?? '');
$flashSuccess = \App\Helpers\Flash::get('success');
$flashError = \App\Helpers\Flash::get('error');

$statusTone = $isAcc ? 'acc' : ($isStudent ? 'mhs' : 'ttd');
$roleLabel = $doc['role'] ?? ($isStudent ? 'Dosen' : 'Kaprodi TI');
?>
<div class="dptd-page" data-dptd-mode="<?= e($mode) ?>">

    <?php if ($flashSuccess): ?>
        <div class="dptd-flash is-success" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span><?= e($flashSuccess) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="dptd-flash is-error" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span><?= e($flashError) ?></span>
        </div>
    <?php endif; ?>

    <!-- Header Halaman Sesuai Frame Figma (Frame 242) -->
    <header class="dptd-heading">
        <div class="dptd-heading-main">
            <h1 class="dptd-title"><?= e($doc['title']) ?></h1>
            <div class="dptd-meta">
                <span class="dptd-code"><?= e($doc['code']) ?></span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-meta-date">Diajukan <?= e($doc['submitted_date']) ?></span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-status dptd-status--<?= e($statusTone) ?>">
                    <span class="dptd-status-dot" aria-hidden="true"></span>
                    <span><?= e($doc['status']) ?></span>
                </span>
                <span class="dptd-meta-dot">•</span>
                <span class="dptd-role">Sebagai <?= e($roleLabel) ?></span>
            </div>
        </div>
        <div class="dptd-heading-actions">
            <a href="<?= e(base_url($listUrl)) ?>" class="dptd-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                <span>Kembali</span>
            </a>
        </div>
    </header>

    <!-- Kartu Berkas & Preview (Frame 168 / Frame 443 di Figma) -->
    <section class="dptd-file-card" aria-label="Pratinjau dokumen">
        <div class="dptd-file-header">
            <div class="dptd-file-info">
                <h2 class="dptd-file-heading">Berkas yang diajukan</h2>
                <div class="dptd-file-name">
                    <svg class="dptd-file-icon" width="14" height="16" viewBox="0 0 14 16" fill="none" aria-hidden="true"><path d="M1.5 1H8.5L12.5 5V14.5C12.5 14.7652 12.3946 15.0196 12.2071 15.2071C12.0196 15.3946 11.7652 15.5 11.5 15.5H1.5C1.23478 15.5 0.98043 15.3946 0.792893 15.2071C0.605357 15.0196 0.5 14.7652 0.5 14.5V2C0.5 1.73478 0.605357 1.48043 0.792893 1.29289C0.98043 1.10536 1.23478 1 1.5 1Z" stroke="currentColor" stroke-width="1.2"/><path d="M8 1V5.5H12.5" stroke="currentColor" stroke-width="1.2"/></svg>
                    <span><?= e($doc['title']) ?>.pdf</span>
                    <small>· 48 KB</small>
                </div>
            </div>

            <!-- Banner Kondisional Berada di Dalam Kartu Berkas Sesuai Desain Figma -->
            <div class="dptd-banner dptd-banner--<?= e($statusTone) ?>">
                <svg class="dptd-info-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span><?= e($mainIntro) ?></span>
            </div>
        </div>

        <div class="dptd-preview">
            <iframe class="dptd-pdf-frame" src="<?= e(base_url($fileUrl)) ?>#toolbar=1&amp;navpanes=0" type="application/pdf" title="Pratinjau PDF <?= e($doc['title']) ?>"></iframe>
        </div>

        <div class="dptd-preview-footer">
            <div class="dptd-preview-legend">
                <span class="dptd-legend-item">
                    <span class="dptd-legend-swatch" aria-hidden="true"></span>
                    <span>Bagian yang diisi mahasiswa</span>
                </span>
                <span class="dptd-legend-item">
                    <span class="dptd-legend-code">{ }</span>
                    <span>Diisi Sistem</span>
                </span>
            </div>
            <div class="dptd-preview-controls">
                <span class="dptd-preview-page">Halaman 1 dari 1</span>
                <div class="dptd-preview-zoom">
                    <button type="button" class="dptd-zoom-btn" disabled aria-label="Perkecil">−</button>
                    <span class="dptd-zoom-val">100%</span>
                    <button type="button" class="dptd-zoom-btn" disabled aria-label="Perbesar">+</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Grid 2 Kolom (Frame 443 / 2 Cards di Figma) -->
    <div class="dptd-columns">
        <!-- Kolom Kiri: Informasi Pengajuan (w=600px di Figma) -->
        <section class="dptd-card dptd-info-card">
            <header class="dptd-card-header">
                <h2>Informasi pengajuan</h2>
                <svg class="dptd-card-header-icon" width="18" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
            </header>
            <dl class="dptd-info-list">
                <div>
                    <dt>Pemohon</dt>
                    <dd><strong><?= e($doc['applicant']) ?></strong></dd>
                </div>
                <div>
                    <dt>NIM</dt>
                    <dd><?= e($nim ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Program / Kelas</dt>
                    <dd><?= e($class ?: '—') ?></dd>
                </div>
                <div>
                    <dt>Jenis dokumen</dt>
                    <dd><?= e($doc['document_type']) ?></dd>
                </div>
                <div>
                    <dt>Diajukan</dt>
                    <dd><?= e($doc['submitted_date']) ?></dd>
                </div>
                <?php if (!$isStudent): ?>
                    <div>
                        <dt>Diperiksa oleh</dt>
                        <dd><?= e($doc['checked_by']) ?> · <?= e($doc['checked_date']) ?></dd>
                    </div>
                    <div>
                        <dt>Catatan pemeriksaan</dt>
                        <dd><?= e($doc['check_note']) ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Nomor dokumen sah</dt>
                    <dd class="dptd-muted">Belum diterbitkan (dibuat otomatis oleh sistem)</dd>
                </div>
            </dl>
        </section>

        <!-- Kolom Kanan: Alur Dokumen (w=486px di Figma) -->
        <section class="dptd-card dptd-flow-card">
            <header class="dptd-card-header dptd-card-header--flow">
                <div>
                    <h2>Alur dokumen</h2>
                    <p>Sesuai pengaturan Prodi Teknik Informatika</p>
                </div>
                <button class="dptd-text-button" type="button" data-open-modal="flow">Periksa alur</button>
            </header>
            <ol class="dptd-timeline">
                <?php foreach ($doc['timeline'] as $i => $step): ?>
                    <li class="is-<?= e($step['state']) ?>">
                        <div class="dptd-timeline-rail">
                            <span class="dptd-step-dot">
                                <?php if ($step['state'] === 'done'): ?>
                                    <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <?php elseif ($step['state'] === 'active'): ?>
                                    <span class="dptd-step-inner-dot"></span>
                                <?php else: ?>
                                    <?= (int) ($i + 1) ?>
                                <?php endif; ?>
                            </span>
                            <?php if ($i < count($doc['timeline']) - 1): ?>
                                <span class="dptd-timeline-line"></span>
                            <?php endif; ?>
                        </div>
                        <div class="dptd-timeline-body">
                            <div class="dptd-timeline-header">
                                <strong><?= e($step['label']) ?></strong>
                                <?php if ($step['state'] === 'active'): ?>
                                    <span class="dptd-badge-you">Anda</span>
                                <?php endif; ?>
                            </div>
                            <small><?= e($step['name']) ?></small>
                        </div>
                        <?php if ($step['state'] === 'active'): ?>
                            <span class="dptd-step-chip">
                                <?php if ($isAcc): ?>
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                    <span>ACC</span>
                                <?php else: ?>
                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    <span>Tanda Tangan</span>
                                <?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    </div>

    <!-- Fixed Sticky Bottom Action Bar (Frame Aside di Figma) -->
    <footer class="dptd-actionbar">
        <div class="dptd-actionbar-left">
            <?php if ($isStudent): ?>
                <button type="button" class="dptd-btn dptd-btn--outline-forward dptd-secondary" data-open-modal="forward">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 10 20 15 15 20"/><path d="M4 4v7a4 4 0 0 0 4 4h12"/></svg>
                    <span>Alihkan ke TU</span>
                </button>
            <?php endif; ?>
            <span class="dptd-ready">
                <svg class="dptd-ready-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="9 12 11 14 15 10"/></svg>
                <span><?= $isAcc ? 'Persetujuan memerlukan PIN Anda' : 'Tanda tangan dan PIN siap' ?></span>
            </span>
        </div>
        <div class="dptd-actionbar-right">
            <button type="button" class="dptd-btn dptd-btn--danger dptd-danger" data-open-modal="reject">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                <span>Tolak</span>
            </button>
            <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" data-open-modal="pin" data-action="<?= e($mainAction) ?>">
                <?php if ($isAcc): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <?php else: ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <?php endif; ?>
                <span><?= e($mainLabel) ?></span>
            </button>
        </div>
    </footer>
</div>

<!-- Modal 1: PIN Tanda Tangan / Persetujuan (MODAL PIN & MODAL ACC di Figma) -->
<div class="dptd-modal" id="dptd-pin" aria-hidden="true">
    <section class="dptd-dialog dptd-pin-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-pin-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-pin-title">Konfirmasi <?= $isAcc ? 'Persetujuan' : 'PIN Tanda Tangan' ?></h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <div class="dptd-modal-doc-summary">
            <div class="dptd-modal-doc-icon" aria-hidden="true">
                <svg width="16" height="20" viewBox="0 0 16 20" fill="none" aria-hidden="true"><path d="M2 1H10L14 5V17C14 17.5523 13.5523 18 13 18H2C1.44772 18 1 17.5523 1 17V2C1 1.44772 1.44772 1 2 1Z" stroke="currentColor" stroke-width="1.5"/><path d="M10 1V5H14" stroke="currentColor" stroke-width="1.5"/></svg>
            </div>
            <div class="dptd-modal-doc-text">
                <strong><?= e($doc['title']) ?></strong>
                <span><?= e($doc['code']) ?></span>
            </div>
            <span class="dptd-role">Sebagai <?= e($roleLabel) ?></span>
        </div>

        <form class="dptd-pin-form" method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= e($mainAction) ?>">

            <label class="dptd-pin-label">Masukkan 6-Digit PIN Anda</label>
            <div class="dptd-pin-row" role="group" aria-label="PIN enam angka">
                <?php for ($i = 0; $i < 6; $i++): ?>
                    <input class="dptd-pin" type="password" inputmode="numeric" maxlength="1" aria-label="Angka PIN <?= $i + 1 ?>" autocomplete="one-time-code">
                <?php endfor; ?>
            </div>
            <input type="hidden" name="pin" id="dptd-pin-value">
            <div class="dptd-form-error" hidden>PIN salah. Coba lagi.</div>

            <button type="button" class="dptd-text-button dptd-forgot">Lupa PIN?</button>

            <div class="dptd-modal-actions">
                <button type="button" class="dptd-btn dptd-btn--outline dptd-secondary" data-close-modal>Batal</button>
                <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" id="dptd-pin-submit"><?= e($mainLabel) ?></button>
            </div>
        </form>
    </section>
</div>

<!-- Modal 2: Sukses (MODAL PIN State Sukses di Figma) -->
<div class="dptd-modal" id="dptd-success" aria-hidden="true">
    <section class="dptd-dialog dptd-success-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-success-title">
        <div class="dptd-success-mark" aria-hidden="true">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
        <h2 id="dptd-success-title">Dokumen berhasil <?= $isAcc ? 'disetujui' : 'ditandatangani' ?></h2>
        <p><?= e($doc['title']) ?> diteruskan ke langkah berikutnya.</p>
        <div class="dptd-success-meta">
            <span><?= e($doc['code']) ?> · <?= e($doc['submitted_date']) ?></span>
        </div>
        <div class="dptd-modal-actions">
            <button type="button" class="dptd-btn dptd-btn--outline dptd-secondary" data-close-modal>Lihat detail</button>
            <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" id="dptd-finish">Kembali ke Daftar</button>
        </div>
    </section>
</div>

<!-- Modal 3: Tolak Dokumen (MODAL TOLAK di Figma) -->
<div class="dptd-modal" id="dptd-reject" aria-hidden="true">
    <section class="dptd-dialog dptd-reject-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-reject-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-reject-title">Tolak dokumen</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p class="dptd-modal-subtitle"><?= e($doc['title']) ?> · <?= e($doc['code']) ?></p>

        <form method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">

            <div class="dptd-quick-header">PILIH CEPAT</div>
            <div class="dptd-quick-options">
                <?php foreach (['Data tidak sesuai', 'Perlu perbaikan format', 'Salah penandatangan', 'Lainnya'] as $reason): ?>
                    <button type="button" class="dptd-quick-option"><?= e($reason) ?></button>
                <?php endforeach; ?>
            </div>

            <label for="dptd-reason" class="dptd-form-label">Alasan <b>*</b></label>
            <textarea id="dptd-reason" name="reason" rows="3" required placeholder="Tuliskan alasan penolakan..."></textarea>
            <small class="dptd-form-hint">Alasan ditampilkan kepada pemohon dan dicatat di riwayat.</small>

            <div class="dptd-modal-info dptd-modal-info--danger">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Dokumen berhenti di langkah Anda dan tidak diteruskan ke langkah berikutnya.</span>
            </div>

            <div class="dptd-modal-actions">
                <button type="button" class="dptd-btn dptd-btn--outline dptd-secondary" data-close-modal>Batal</button>
                <button type="submit" class="dptd-btn dptd-btn--danger-solid dptd-danger">Tolak Dokumen</button>
            </div>
        </form>
    </section>
</div>

<!-- Modal 4: Alihkan ke TU (MODAL ALIHKAN KE TU di Figma) -->
<div class="dptd-modal" id="dptd-forward" aria-hidden="true">
    <section class="dptd-dialog dptd-forward-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-forward-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-forward-title">Alihkan ke TU</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p class="dptd-modal-subtitle"><?= e($doc['title']) ?> · <?= e($doc['code']) ?></p>

        <form method="post" action="<?= e(base_url('/dosen/perlu-tindakan/' . str_replace('_', '-', $mode) . '/' . (int) $doc['id'] . '/tindakan')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="forward">

            <div class="dptd-quick-header">PILIH CEPAT</div>
            <div class="dptd-quick-options">
                <?php foreach (['Memerlukan tanda tangan pejabat', 'Memerlukan cap institusi', 'Bukan wewenang dosen', 'Lainnya'] as $reason): ?>
                    <button type="button" class="dptd-quick-option"><?= e($reason) ?></button>
                <?php endforeach; ?>
            </div>

            <label for="dptd-note" class="dptd-form-label">Catatan <b>*</b></label>
            <textarea id="dptd-note" name="note" rows="3" required placeholder="Contoh: Logbook ini perlu disahkan Kaprodi."></textarea>
            <small class="dptd-form-hint">Catatan ditampilkan kepada pemohon dan dicatat di riwayat.</small>

            <div class="dptd-modal-info dptd-modal-info--info">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                <span>Dokumen dikirim ke Admin Prodi Teknik Informatika dan diproses sesuai alur surat resmi. Mahasiswa diberi tahu.</span>
            </div>

            <div class="dptd-modal-actions">
                <button type="button" class="dptd-btn dptd-btn--outline dptd-secondary" data-close-modal>Batal</button>
                <button type="submit" class="dptd-btn dptd-btn--primary dptd-primary">Alihkan</button>
            </div>
        </form>
    </section>
</div>

<!-- Modal 5: Periksa Alur Dokumen -->
<div class="dptd-modal" id="dptd-flow" aria-hidden="true">
    <section class="dptd-dialog dptd-flow-dialog" role="dialog" aria-modal="true" aria-labelledby="dptd-flow-title">
        <div class="dptd-dialog-header">
            <h2 id="dptd-flow-title">Periksa alur dokumen</h2>
            <button type="button" class="dptd-x" data-close-modal aria-label="Tutup">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <p class="dptd-modal-subtitle"><?= e($doc['title']) ?> · <?= e($doc['code']) ?></p>

        <ol class="dptd-timeline dptd-modal-timeline">
            <?php foreach ($doc['timeline'] as $i => $step): ?>
                <li class="is-<?= e($step['state']) ?>">
                    <div class="dptd-timeline-rail">
                        <span class="dptd-step-dot">
                            <?php if ($step['state'] === 'done'): ?>
                                <svg width="12" height="10" viewBox="0 0 10 8" fill="none" aria-hidden="true"><path d="M1 4.5L3.5 7L9 1" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <?php elseif ($step['state'] === 'active'): ?>
                                <span class="dptd-step-inner-dot"></span>
                            <?php else: ?>
                                <?= (int) ($i + 1) ?>
                            <?php endif; ?>
                        </span>
                        <?php if ($i < count($doc['timeline']) - 1): ?>
                            <span class="dptd-timeline-line"></span>
                        <?php endif; ?>
                    </div>
                    <div class="dptd-timeline-body">
                        <div class="dptd-timeline-header">
                            <strong><?= e($step['label']) ?></strong>
                            <?php if ($step['state'] === 'active'): ?>
                                <span class="dptd-badge-you">Anda</span>
                            <?php endif; ?>
                        </div>
                        <small><?= e($step['name']) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <div class="dptd-modal-actions">
            <button type="button" class="dptd-btn dptd-btn--primary dptd-primary" data-close-modal>Tutup</button>
        </div>
    </section>
</div>

<script src="<?= asset('js/dosen-perlu-tindakan-detail.js') ?>"></script>
