<?php
$user = $user ?? auth_user();
$isConfigured = $isConfigured ?? false;
$recentSelfSigned = $recentSelfSigned ?? [];
$totalSelfSigned = $totalSelfSigned ?? count($recentSelfSigned);
$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? max(1, (int) ceil($totalSelfSigned / 4));

$indoMonths = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];
$formatIndoDate = static function (?string $rawDate, string $fallback = '-') use ($indoMonths): string {
    if (empty($rawDate)) {
        return $fallback;
    }
    $ts = strtotime($rawDate);
    if ($ts === false) {
        return $rawDate;
    }
    return date('j', $ts) . ' ' . ($indoMonths[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
};

$sigImgSrc = asset('assets/icons/figma_sig_aulia.svg?v=2');
if (!empty($user['signature_image'])) {
    $sigVal = (string) $user['signature_image'];
    if (str_starts_with($sigVal, 'http://') || str_starts_with($sigVal, 'https://') || str_starts_with($sigVal, 'data:')) {
        $sigImgSrc = $sigVal;
    } elseif ($sigVal !== 'storage/uploads/signatures/sample-preview.png') {
        $sigImgSrc = asset($sigVal);
    }
}
?>

<div class="selfsign-page" data-page="self-sign" data-is-configured="<?= $isConfigured ? '1' : '0' ?>">
    <!-- Top Header: Title, Accent Line & Action -->
    <div class="selfsign-header" style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
        <div class="selfsign-title-group" style="min-width: 0; flex: 1 1 420px;">
            <h1 class="selfsign-title" style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Tanda Tangan Sendiri</h1>
            <p class="selfsign-subtitle" style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">Tandatangani dokumen Anda sendiri tanpa melalui pemeriksaan admin.</p>
            <!-- Accent Line Horizontal -->
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>
        <div>
            <?php if ($isConfigured): ?>
            <!-- Configured State: CTA Enabled -->
            <a href="<?= base_url('/self-sign/create') ?>" class="btn-top-ajukan active" id="btnOpenWizard" style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px; font-size: 16px; font-weight: 600; border-radius: 8px; white-space: nowrap; text-decoration: none; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2);">
                <img src="<?= asset('assets/icons/figma_cta_doc_white.svg?v=2') ?>" alt="" style="width: 21px; height: 15px; display: block;">
                <span>Ajukan Dokumen</span>
            </a>
            <?php else: ?>
            <!-- Unconfigured State: CTA Disabled -->
            <a href="<?= base_url('/settings/signature') ?>" class="btn-top-ajukan disabled" id="btnOpenWizardDisabled" title="Atur tanda tangan dan PIN terlebih dahulu" style="display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; box-sizing: border-box; padding: 0 28px; font-size: 16px; font-weight: 600; border-radius: 8px; white-space: nowrap; text-decoration: none;">
                <img src="<?= asset('assets/icons/figma_cta_doc.svg?v=2') ?>" alt="" style="width: 21px; height: 15px; display: block;">
                <span>Ajukan Dokumen</span>
            </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alert Warning Banner (Unconfigured State Only - 1:1 Figma Node 7:1754) -->
    <div class="selfsign-warning-banner" id="unconfiguredWarningBanner" style="<?= $isConfigured ? 'display: none;' : '' ?>">
        <div class="banner-left">
            <img src="<?= asset('assets/icons/figma_banner_warn.svg?v=2') ?>" alt="" style="width: 18.33px; height: 15.83px; flex-shrink: 0; display: block;">
            <p class="banner-text">
                Atur tanda tangan dan PIN Anda terlebih dahulu sebelum menandatangani dokumen.
            </p>
        </div>
        <a href="<?= base_url('/settings/signature') ?>" class="btn-banner-action">
            <img src="<?= asset('assets/icons/figma_banner_pen.svg?v=2') ?>" alt="" style="width: 13.5px; height: 13.5px; display: block;">
            <span>Atur Tanda Tangan</span>
        </a>
    </div>

    <!-- 2-Column Dashboard Layout (1:1 Figma Node 7:1763 & 7:1497) -->
    <div class="selfsign-layout-grid">
        <!-- LEFT COLUMN: Cara Kerja & Riwayat Terbaru (Figma Node 7:1764 & 7:1498) -->
        <div class="selfsign-left-col">
            <!-- Card 1: Cara Kerja (1:1 Figma Node 7:1765 & 7:1499) -->
            <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 20px;">
                <h2 class="selfsign-card-title" style="margin: 0;">Cara kerja</h2>
                <div class="cara-kerja-steps">
                    <!-- Step 1: Unggah PDF (Figma Node 7:1768) -->
                    <div class="cara-kerja-step">
                        <div class="step-top-row">
                            <img src="<?= asset('assets/icons/figma_step1_doc.svg?v=2') ?>" class="step-icon-img" alt="" style="width: 48px; height: 60px; display: block;">
                            <div class="step-badge-number">1</div>
                        </div>
                        <div class="step-text-content">
                            <h3 class="step-heading">Unggah PDF</h3>
                            <p class="step-desc">Pilih dokumen yang akan Anda tandatangani.</p>
                        </div>
                    </div>

                    <!-- Step 2: Pilih Posisi (Figma Node 7:1776) -->
                    <div class="cara-kerja-step">
                        <div class="step-top-row">
                            <img src="<?= asset('assets/icons/figma_step2_pos.svg?v=2') ?>" class="step-icon-img" alt="" style="width: 42px; height: 60px; display: block;">
                            <div class="step-badge-number">2</div>
                        </div>
                        <div class="step-text-content">
                            <h3 class="step-heading">Pilih Posisi</h3>
                            <p class="step-desc">
                                Pilih halaman dan posisi tanda tangan, atau tandai dengan penanda
                                <span class="code-marker-tag">{{ttd_saya}}</span> di dokumen
                            </p>
                        </div>
                    </div>

                    <!-- Step 3: Konfirmasi PIN (Figma Node 7:1784) -->
                    <div class="cara-kerja-step">
                        <div class="step-top-row">
                            <img src="<?= asset('assets/icons/figma_step3_pin.svg?v=2') ?>" class="step-icon-img" alt="" style="width: 55px; height: 60px; display: block;">
                            <div class="step-badge-number">3</div>
                        </div>
                        <div class="step-text-content">
                            <h3 class="step-heading">Konfirmasi Pin</h3>
                            <p class="step-desc">
                                Masukkan PIN, lalu unduh dokumen bertanda tangan dan QR verifikasi.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Riwayat Terbaru (1:1 Figma Node 7:1792 & 7:1526) -->
            <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 12px;">
                <div class="recent-history-header <?= $isConfigured ? 'configured' : '' ?>">
                    <h2 class="selfsign-card-title" style="margin: 0; font-size: <?= $isConfigured ? '20px' : '24px' ?>;">Riwayat Terbaru</h2>
                    <a href="<?= base_url('/my-documents/self-signed') ?>" class="link-see-all">
                        <span>Lihat semua</span>
                        <img src="<?= asset('assets/icons/figma_chevron_right.svg?v=2') ?>" alt="" style="width: 12px; height: 12px; display: block;">
                    </a>
                </div>

                <!-- Empty State Container (1:1 Figma Node 7:1799) -->
                <div id="unconfiguredRecentState" class="recent-empty-state" style="<?= empty($recentSelfSigned) ? 'display: flex;' : 'display: none;' ?> padding: 64px 32px; flex-direction: column; align-items: center; justify-content: center; text-align: center; gap: 24px;">
                    <img src="<?= asset('assets/icons/figma_empty_doc.svg?v=2') ?>" alt="" style="width: 75px; height: 96px; display: block;">
                    <div style="display: flex; flex-direction: column; gap: 8px; align-items: center;">
                        <h3 class="empty-state-title" style="font-size: 20px; font-weight: 600; color: #0B1F3A; margin: 0;">Belum ada dokumen yang ditandatangani.</h3>
                        <p class="empty-state-desc" style="font-size: 14px; color: #6F787E; margin: 0;">Dokumen yang Anda tandatangani sendiri akan muncul di sini.</p>
                    </div>
                </div>

                <!-- Configured State: Table + Pagination (1:1 Figma Node 7:1533 & 7:1601) -->
                <div id="configuredRecentState" style="<?= !empty($recentSelfSigned) ? 'display: flex; flex-direction: column; gap: 12px;' : 'display: none;' ?>">
                    <div class="table-responsive" style="border: 1px solid #DDE3EC; border-radius: 4px; overflow-x: auto; width: 100%; background: #FFFFFF;">
                        <table class="selfsign-table">
                            <thead>
                                <tr>
                                    <th>DOKUMEN</th>
                                    <th>DITANDATANGANI</th>
                                    <th>NOMOR DOKUMEN</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody id="recentDocsTableBody">
                                <?php foreach ($recentSelfSigned as $idx => $item):
                                    $rawDate = $item['signed_at'] ?? ($item['updated_at'] ?? ($item['created_at'] ?? null));
                                    $dateLabel = $item['signed_at_label'] ?? $formatIndoDate($rawDate);
                                    $docId = (int) ($item['id'] ?? 1);
                                    $docTitle = (string) ($item['title'] ?? 'Dokumen.pdf');
                                    $docCode = (string) ($item['tracking_number'] ?? ($item['submission_code'] ?? 'TS/2026/0412'));
                                    $downloadHref = !empty($item['id']) ? base_url('/my-documents/' . $docId . '/download') : asset('assets/docs/sample_template.pdf');
                                ?>
                                <tr>
                                    <td>
                                        <div class="doc-name-cell">
                                            <img src="<?= asset('assets/icons/figma_table_doc.svg?v=2') ?>" alt="" style="width: 12px; height: 15px; flex-shrink: 0; display: block;">
                                            <span class="doc-name-text" title="<?= e($docTitle) ?>"><?= e($docTitle) ?></span>
                                        </div>
                                    </td>
                                    <td style="color: #5B6B82; font-size: 14px;">
                                        <?= e($dateLabel) ?>
                                    </td>
                                    <td>
                                        <span class="badge-doc-number"><?= e($docCode) ?></span>
                                    </td>
                                    <td>
                                        <div style="display: inline-flex; gap: 12px; align-items: center; justify-content: center;">
                                            <a href="<?= $downloadHref ?>" class="action-icon-btn" title="Unduh Dokumen" style="width: 24px; height: 24px; padding: 6px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px;">
                                                <img src="<?= asset('assets/icons/figma_table_download.svg?v=2') ?>" alt="Unduh" style="width: 12px; height: 12px; display: block;">
                                            </a>
                                            <a href="<?= base_url('/verification?code=' . urlencode($docCode)) ?>" class="action-icon-btn" title="Verifikasi Dokumen" style="width: 24px; height: 24px; padding: 6px; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px;">
                                                <img src="<?= asset('assets/icons/figma_table_verify.svg?v=2') ?>" alt="Verifikasi" style="width: 12px; height: 15px; display: block;">
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Footer (1:1 Figma Node 7:1601) -->
                    <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                        <p style="font-size: 13px; font-weight: 400; color: #5B6B82; margin: 0; line-height: 20px;">
                            Menampilkan <strong style="font-weight: 600; color: #0B1F3A;"><?= count($recentSelfSigned) ?></strong> dari <strong style="font-weight: 600; color: #0B1F3A;"><?= $totalSelfSigned ?></strong> dokumen
                        </p>
                        <div style="display: flex; align-items: center; gap: 4px;">
                            <?php if ($currentPage > 1): ?>
                                <a href="<?= base_url('/self-sign?page=' . ($currentPage - 1)) ?>" style="padding: 8px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;" title="Halaman sebelumnya">
                                    <img src="<?= asset('assets/icons/figma_page_prev.svg?v=2') ?>" alt="Prev" style="width: 5px; height: 8px; display: block;">
                                </a>
                            <?php else: ?>
                                <span style="padding: 8px; border-radius: 4px; opacity: 0.4; display: inline-flex; align-items: center; justify-content: center; cursor: default;">
                                    <img src="<?= asset('assets/icons/figma_page_prev.svg?v=2') ?>" alt="Prev" style="width: 5px; height: 8px; display: block;">
                                </span>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === $currentPage): ?>
                                    <span style="padding: 2px 8px; font-size: 13px; font-weight: 600; color: #0B1F3A; line-height: 20px; display: inline-flex; align-items: center; justify-content: center;">
                                        <?= $p ?>
                                    </span>
                                <?php else: ?>
                                    <a href="<?= base_url('/self-sign?page=' . $p) ?>" style="padding: 2px 8px; font-size: 13px; font-weight: 400; color: #5B6B82; line-height: 20px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; border-radius: 4px;">
                                        <?= $p ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <?php if ($currentPage < $totalPages): ?>
                                <a href="<?= base_url('/self-sign?page=' . ($currentPage + 1)) ?>" style="padding: 8px; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; text-decoration: none;" title="Halaman berikutnya">
                                    <img src="<?= asset('assets/icons/figma_page_next.svg?v=2') ?>" alt="Next" style="width: 5px; height: 8px; display: block;">
                                </a>
                            <?php else: ?>
                                <span style="padding: 8px; border-radius: 4px; opacity: 0.4; display: inline-flex; align-items: center; justify-content: center; cursor: default;">
                                    <img src="<?= asset('assets/icons/figma_page_next.svg?v=2') ?>" alt="Next" style="width: 5px; height: 8px; display: block;">
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Card Tanda Tangan Saya & Ketentuan Pengguna (1:1 Figma Node 7:1804 & 7:1612) -->
        <div class="selfsign-right-col" style="width: 400px; flex-shrink: 0; display: flex; flex-direction: column; gap: 24px;">
            <!-- Card 1: Tanda Tangan Saya (1:1 Figma Node 7:1805 & 7:1613) -->
            <div class="selfsign-card" id="cardTandaTanganSaya" style="padding: 24px; display: flex; flex-direction: column; gap: 12px;">
                <h2 class="selfsign-card-title" style="margin: 0;">Tanda Tangan Saya</h2>

                <!-- Unconfigured State (1:1 Figma Node 7:1808) -->
                <div id="unconfiguredSignatureSection" style="<?= $isConfigured ? 'display: none;' : 'display: flex; flex-direction: column; gap: 12px;' ?>">
                    <!-- Empty Signature Box (Figma Node 7:1808: bg #EEF8FC, border 1px dashed #A3BECF, rounded 8px, h 120px) -->
                    <div class="empty-signature-placeholder" style="background: #EEF8FC; border: 1px dashed #A3BECF; border-radius: 8px; height: 120px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 12px; margin: 0;">
                        <img src="<?= asset('assets/icons/figma_empty_sig.svg?v=2') ?>" alt="" style="width: 48px; height: 48px; display: block;">
                        <p class="placeholder-text" style="font-size: 14px; font-weight: 500; color: #5E6D8C; margin: 0;">Belum ada tanda tangan</p>
                    </div>

                    <!-- Status Rows (Figma Node 7:1812) -->
                    <div class="status-items-group" style="display: flex; flex-direction: column; gap: 8px; margin: 0;">
                        <div class="status-row" style="display: flex; align-items: center; justify-content: space-between;">
                            <div class="status-label-group" style="display: flex; align-items: center; gap: 8px;">
                                <img src="<?= asset('assets/icons/figma_warn_circle.svg?v=2') ?>" alt="" style="width: 16px; height: 16px; display: block;">
                                <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;">Tanda tangan belum diatur</span>
                            </div>
                            <span class="status-badge-orange" style="background: #FFEDD5; color: #C2410C; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px;">Belum diatur</span>
                        </div>
                        <div class="status-row" style="display: flex; align-items: center; justify-content: space-between;">
                            <div class="status-label-group" style="display: flex; align-items: center; gap: 8px;">
                                <img src="<?= asset('assets/icons/figma_warn_circle.svg?v=2') ?>" alt="" style="width: 16px; height: 16px; display: block;">
                                <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;">PIN belum dibuat</span>
                            </div>
                            <span class="status-badge-orange" style="background: #FFEDD5; color: #C2410C; font-size: 12px; font-weight: 600; padding: 2px 8px; border-radius: 4px;">Belum diatur</span>
                        </div>
                    </div>

                    <!-- Action Button Atur Sekarang (Figma Node 7:1826: bg #0C7D9E, rounded 4px, py 10px px 20px) -->
                    <a href="<?= base_url('/settings/signature') ?>" class="btn-atur-sekarang" style="background: #0C7D9E; color: #FFFFFF; font-size: 14px; font-weight: 700; padding: 10px 20px; border-radius: 4px; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; width: 100%; box-sizing: border-box;">
                        <img src="<?= asset('assets/icons/figma_pen_action.svg?v=2') ?>" alt="" style="width: 15px; height: 14px; display: block;">
                        <span>Atur Sekarang</span>
                    </a>
                </div>

                <!-- Configured State (1:1 Figma Node 7:1613) -->
                <div id="configuredSignatureSection" style="<?= $isConfigured ? 'display: flex; flex-direction: column; gap: 12px;' : 'display: none;' ?>">
                    <div class="configured-signature-box" style="background: #F8FAFC; border: 1px dashed #9DD3E3; border-radius: 8px; height: 124px; margin: 0; position: relative; display: flex; align-items: center; justify-content: center;">
                        <img id="configuredSignatureImg"
                             src="<?= $sigImgSrc ?>"
                             alt="Spesimen Tanda Tangan"
                             class="configured-signature-img"
                             style="width: 180px; height: 56px; object-fit: contain; display: block;">
                        <div class="signature-validated-badge" style="position: absolute; top: 9px; right: 9px; background: rgba(255, 255, 255, 0.9); border: 1px solid rgba(221, 227, 236, 0.6); border-radius: 4px; padding: 3px 7px; display: inline-flex; align-items: center; gap: 4px;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: #15803D; display: inline-block;"></span>
                            <span style="font-size: 11px; font-weight: 500; color: #5B6B82;">Tervalidasi</span>
                        </div>
                    </div>

                    <div class="status-items-group" style="display: flex; flex-direction: column; gap: 8px; margin: 0;">
                        <div class="status-row" style="display: flex; align-items: center; gap: 8px; justify-content: flex-start;">
                            <div style="width: 14px; height: 14px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_check_green.svg?v=2') ?>" alt="" style="width: 9px; height: 7px; display: block;">
                            </div>
                            <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;">Tanda tangan tersimpan</span>
                        </div>
                        <div class="status-row" style="display: flex; align-items: center; gap: 8px; justify-content: flex-start;">
                            <div style="width: 14px; height: 14px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <img src="<?= asset('assets/icons/figma_check_green.svg?v=2') ?>" alt="" style="width: 9px; height: 7px; display: block;">
                            </div>
                            <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;">PIN aktif</span>
                        </div>
                    </div>

                    <?php
                        $sigUpdatedAt = $user['signature_updated_at'] ?? ($user['updated_at'] ?? null);
                        $sigUpdatedLabel = !empty($sigUpdatedAt) ? 'Diperbarui ' . $formatIndoDate($sigUpdatedAt) : 'Telah dikonfigurasi';
                    ?>
                    <p class="status-updated-text" id="signatureUpdatedText" style="font-size: 12px; font-weight: 500; color: #5B6B82; margin: 0;">
                        <?= e($sigUpdatedLabel) ?>
                    </p>

                    <div style="display: flex; flex-direction: column; gap: 8px; width: 100%;">
                        <a href="<?= base_url('/settings/signature') ?>" class="btn-atur-sekarang" style="margin: 0;">
                            <img src="<?= asset('assets/icons/figma_pen_edit_white.svg?v=2') ?>" alt="" style="width: 13.5px; height: 13.5px; display: block;">
                            <span>Ubah Tanda Tangan</span>
                        </a>

                        <a href="<?= base_url('/settings/pin') ?>" class="btn-ubah-pin" style="margin: 0;">
                            <img src="<?= asset('assets/icons/figma_key_pin.svg?v=2') ?>" alt="" style="width: 17.25px; height: 9px; display: block;">
                            <span>Ubah PIN</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Card 2: Ketentuan Pengguna (1:1 Figma Node 7:1829 & 7:1645) -->
            <div class="selfsign-card" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <h2 class="selfsign-card-title" style="margin: 0;">Ketentuan Pengguna</h2>
                <div class="ketentuan-list" style="display: flex; flex-direction: column; gap: 16px;">
                    <div class="ketentuan-item" style="display: flex; gap: 10px; align-items: flex-start;">
                        <img src="<?= asset('assets/icons/figma_bullet_check.svg?v=2') ?>" alt="" style="width: 15px; height: 17px; flex-shrink: 0; margin-top: 2px; display: block;">
                        <span style="font-size: 14px; color: #0B1F3A; line-height: 20px;">Tanda tangan hanya dapat dipakai setelah PIN benar.</span>
                    </div>
                    <div class="ketentuan-item" style="display: flex; gap: 10px; align-items: flex-start;">
                        <img src="<?= asset('assets/icons/figma_bullet_check.svg?v=2') ?>" alt="" style="width: 15px; height: 17px; flex-shrink: 0; margin-top: 2px; display: block;">
                        <span style="font-size: 14px; color: #0B1F3A; line-height: 20px;">Setiap penandatanganan tercatat dan dapat diverifikasi dengan nomor dokumen.</span>
                    </div>
                    <div class="ketentuan-item" style="display: flex; gap: 10px; align-items: flex-start;">
                        <img src="<?= asset('assets/icons/figma_bullet_check.svg?v=2') ?>" alt="" style="width: 15px; height: 17px; flex-shrink: 0; margin-top: 2px; display: block;">
                        <span style="font-size: 14px; color: #0B1F3A; line-height: 20px;">Dokumen memuat QR dengan label Ditandatangani sendiri.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
