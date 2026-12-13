<?php
$searched = $searched ?? false;
$searchCode = $searchCode ?? '';
$activeTab = $activeTab ?? 'code';
$pdfFilename = $pdfFilename ?? '';
$isFileVerified = $isFileVerified ?? false;
$document = $document ?? null;
$verificationSteps = $verificationSteps ?? [];
$signatures = $signatures ?? [];
$statusType = $statusType ?? null;

// Helper masking nama pemohon untuk privasi
if (!function_exists('maskStudentName')) {
    function maskStudentName(?string $name): string {
        $trimmed = trim((string) $name);
        if ($trimmed === '' || $trimmed === '-') return '-';
        $words = explode(' ', $trimmed);
        $masked = [];
        foreach ($words as $w) {
            $len = mb_strlen($w);
            if ($len > 1) {
                $masked[] = mb_substr($w, 0, 1) . str_repeat('•', min(5, max(3, $len - 1)));
            } else {
                $masked[] = $w;
            }
        }
        return implode(' ', $masked);
    }
}

// Format tanggal Indonesia (Contoh: 12 Oktober 2026 atau 15 Okt 2026, 10.05 WIB)
if (!function_exists('formatIndoDate')) {
    function formatIndoDate($dateStr, bool $withTime = false): string {
        if ($dateStr === null || trim((string) $dateStr) === '') {
            return '—';
        }
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $monthsShort = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agt',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];
        $ts = is_numeric($dateStr) ? (int)$dateStr : strtotime((string)$dateStr);
        if (!$ts) {
            return '—';
        }

        $m = (int)date('n', $ts);
        $d = date('j', $ts);
        $y = date('Y', $ts);

        if ($withTime) {
            $mName = $monthsShort[$m] ?? date('M', $ts);
            $h = date('H.i', $ts);
            return "{$d} {$mName} {$y}, {$h} WIB";
        }

        $mName = $months[$m] ?? date('F', $ts);
        return "{$d} {$mName} {$y}";
    }
}

// Inisial avatar (misal: Dr. Budi Santoso, M.T. -> BS)
if (!function_exists('getPersonInitials')) {
    function getPersonInitials(?string $name): string {
        $trimmed = trim((string) $name);
        if ($trimmed === '' || $trimmed === '-') return '?';
        $clean = preg_replace('/^(Dr\.|Prof\.|Ir\.|Drs\.|Dra\.)\s+/i', '', $trimmed);
        $clean = preg_replace('/,.*$/', '', $clean);
        $parts = array_values(array_filter(explode(' ', trim($clean))));
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }
        return strtoupper(mb_substr($parts[0] ?? '?', 0, 2));
    }
}

$isNotFound = ($searched && ($statusType === 'not_found' || !$document));
$isTampered = ($statusType === 'tampered');
$isUnverifiableIntegrity = ($statusType === 'unverifiable_integrity');
$isInProgress = ($statusType === 'in_progress');
$isRejected = ($statusType === 'rejected');
$isWithdrawn = ($statusType === 'withdrawn');
$isSelfSign = (($document['route_type'] ?? '') === 'tanda_tangan_mandiri' || $statusType === 'valid_self_sign');
$isLecturer = (($document['route_type'] ?? '') === 'langsung_dosen' || $statusType === 'valid_lecturer');
$isOfficial = (!$isNotFound && !$isSelfSign && !$isLecturer);

$unitType = (string) ($document['submitter_unit_type'] ?? '');
$unitName = (string) ($document['submitter_unit'] ?? '-');
$parentUnitName = (string) ($document['submitter_parent_unit'] ?? '');
$jurusanDisplay = $unitType === 'prodi'
    ? ($parentUnitName !== '' ? $parentUnitName : '-')
    : ($unitName !== '' ? $unitName : '-');
$prodiDisplay = $unitType === 'prodi'
    ? ($unitName !== '' ? $unitName : '-')
    : '—';

$timelineSteps = array_values(array_filter($verificationSteps, static function (array $step): bool {
    return (int) ($step['step_order'] ?? 0) > 0 && ($step['role_type'] ?? '') !== 'staff_tu';
}));
$isPublicLanding = !empty($isPublicLanding);
?>

<?php if ($isPublicLanding): ?>
<section class="landing-page-header">
    <div class="public-container landing-page-header-inner">
        <div class="landing-breadcrumb">
            <a href="<?= base_url('/') ?>">Beranda</a>
            <span aria-hidden="true">/</span>
            <span>Verifikasi</span>
        </div>
        <h1 class="landing-page-title">Verifikasi Dokumen</h1>
        <p class="landing-page-subtitle">Periksa status dokumen akademik PNJ menggunakan nomor dokumen, tanpa masuk ke akun.</p>
    </div>
</section>

<section class="verif-page-section">
    <div class="public-container">
<?php endif; ?>

<div class="verification-page-container" style="margin: 0 auto;">

    <?php if (!$isPublicLanding): ?>
    <!-- Page Header -->
    <div class="page-header" style="margin-bottom: 24px;">
        <h1 style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Verifikasi Dokumen</h1>
        <p style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5; max-width: 640px;">
            Periksa keaslian dokumen yang diterbitkan melalui sistem ini.
        </p>
        <!-- Accent Line Horizontal -->
        <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
    </div>
    <?php endif; ?>

    <!-- KARTU PENCARIAN & FORM INPUT (Bagian Atas) -->
    <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 24px 28px; margin-bottom: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">

        <!-- Tab Pilihan: Kode Verifikasi | Unggah PDF -->
        <div class="verif-tabs">
            <button type="button" id="tab-btn-code" onclick="switchVerifyTab('code')" style="padding: 10px 18px; font-family: var(--font-family); font-size: 14px; font-weight: 600; border-radius: 4px; cursor: pointer; transition: all 0.2s; <?= $activeTab === 'code' ? 'background: #0C7D9E; color: #FFFFFF; border: none;' : 'background: #FFFFFF; color: #5B6B82; border: 1px solid #DDE3EC;' ?>">
                Kode verifikasi
            </button>
            <button type="button" id="tab-btn-upload" onclick="switchVerifyTab('upload')" style="padding: 10px 18px; font-family: var(--font-family); font-size: 14px; font-weight: 600; border-radius: 4px; cursor: pointer; transition: all 0.2s; <?= $activeTab === 'upload' ? 'background: #0C7D9E; color: #FFFFFF; border: none;' : 'background: #FFFFFF; color: #5B6B82; border: 1px solid #DDE3EC;' ?>">
                Unggah PDF
            </button>
        </div>

        <!-- 1. FORM KODE VERIFIKASI -->
        <div id="verify-code-section" style="<?= $activeTab === 'code' ? 'display: block;' : 'display: none;' ?>">
            <form action="<?= base_url('/verification/check') ?>" method="POST" id="verify-code-form" style="margin-bottom: 12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="tab" value="code">
                <div class="verif-search-row">
                    <!-- Input dengan Ikon QR di Kiri dan Indikator Error di Kanan jika Tidak Valid -->
                    <div style="position: relative; flex: 1; min-width: 0;">
                        <!-- Ikon QR Code (Merah di State Tidak Valid, Abu-abu di Lainnya) -->
                        <div style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); pointer-events: none; display: flex; align-items: center;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="<?= $isNotFound ? '#EF4444' : '#64748B' ?>" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"/>
                                <rect x="14" y="3" width="7" height="7"/>
                                <rect x="14" y="14" width="7" height="7"/>
                                <rect x="3" y="14" width="7" height="7"/>
                            </svg>
                        </div>

                        <input
                            type="text"
                            name="code"
                            id="verify-code-input"
                            value="<?= e($searchCode) ?>"
                            placeholder="PNJ-TI-2026-0117-4M8Q"
                            required
                            style="width: 100%; padding: 12px 42px 12px 44px; border: 1.5px solid #CBD5E1; border-radius: 6px; font-size: 14px; font-family: inherit; font-weight: 600; letter-spacing: 0.05em; color: #0B1F3A; background: #FFFFFF; outline: none; transition: border-color 0.2s;"
                        >

                        <!-- Ikon Tanda Seru Merah jika Tidak Valid (Sesuai Foto 3 Batch 1) -->
                        <?php if ($isNotFound): ?>
                        <div style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); pointer-events: none; display: flex; align-items: center;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#EF4444" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tombol Verifikasi Dokumen Teal -->
                    <button type="submit" class="btn" style="padding: 12px 24px; font-size: 13px; font-weight: 600; background: #0C7D9E; border: none; color: #FFFFFF; border-radius: 6px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background 0.2s;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span>Verifikasi Dokumen</span>
                    </button>
                </div>
            </form>

            <!-- Teks Panduan di Bawah Input Kode -->
            <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748B;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <span>Kode tercetak di bawah QR pada dokumen. Anda juga dapat memindai QR dengan kamera HP.</span>
            </div>
        </div>

        <!-- 2. FORM UNGGAH PDF (Sesuai Foto 1, 2, 3 Batch 2) -->
        <div id="verify-upload-section" style="<?= $activeTab === 'upload' ? 'display: block;' : 'display: none;' ?>">
            <form action="<?= base_url('/verification/check') ?>" method="POST" enctype="multipart/form-data" id="verify-upload-form" style="margin-bottom: 12px;">
                <?= csrf_field() ?>
                <input type="hidden" name="tab" value="upload">
                <input type="file" name="document_file" id="pdf-file-upload-input" accept="application/pdf" style="display: none;" onchange="handlePdfSelected(this);">

                <div class="verif-search-row verif-search-row--upload">
                    <!-- Kolom Input Tampilan Nama File PDF -->
                    <div style="position: relative; flex: 1; min-width: 0;">
                        <input
                            type="text"
                            id="pdf-filename-display"
                            class="verif-pdf-filename-input"
                            value="<?= e($pdfFilename) ?>"
                            placeholder="Pilih berkas PDF..."
                            readonly
                            style="width: 100%; border: 1.5px solid #CBD5E1; border-radius: 6px; font-size: 14px; font-family: inherit; font-weight: 500; color: #0B1F3A; background: #FFFFFF; outline: none; transition: border-color 0.2s;"
                        >

                        <!-- Badge Hijau: Berkas Selesai Diperiksa (Tampil di Foto 1 & 2 Tab Unggah PDF) -->
                        <?php if ($isFileVerified && !$isTampered && !$isNotFound): ?>
                        <div id="pdf-verified-badge" class="verif-pdf-verified-badge" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); pointer-events: none; display: flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; color: #15803D; background: #DCFCE7; padding: 3px 8px; border-radius: 4px;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            <span>Berkas selesai diperiksa</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tombol Browse Abu-abu (Sesuai Foto 1, 2, 3) -->
                    <button type="button" onclick="document.getElementById('pdf-file-upload-input').click();" class="btn" style="padding: 12px 20px; font-size: 13px; font-weight: 600; background: #F1F5F9; border: 1px solid #CBD5E1; color: #475569; border-radius: 6px; cursor: pointer; white-space: nowrap; transition: all 0.2s;">
                        Browse
                    </button>

                    <!-- Tombol Verifikasi Dokumen Teal -->
                    <button type="submit" class="btn" style="padding: 12px 24px; font-size: 13px; font-weight: 600; background: #0C7D9E; border: none; color: #FFFFFF; border-radius: 6px; cursor: pointer; white-space: nowrap; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: background 0.2s;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                        <span>Verifikasi Dokumen</span>
                    </button>
                </div>
            </form>

            <!-- Teks Panduan Tab Unggah PDF (Sesuai Foto 1, 2, 3) -->
            <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #64748B;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                </svg>
                <span>Format PDF saja, ukuran maksimal 10 MB.</span>
            </div>
        </div>

    </div>

    <!-- HASIL VERIFIKASI DOKUMEN -->
    <?php if ($searched): ?>

        <?php if ($isNotFound): ?>
        <!-- =================================================================== -->
        <!-- FOTO 3 BATCH 1: VERIFIKASI DOKUMEN (STATE TIDAK VALID)              -->
        <!-- =================================================================== -->
        <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 28px 32px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <!-- Banner Merah Tidak Valid -->
            <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 24px;">
                <div style="width: 44px; height: 44px; border-radius: 50%; background: #FEE2E2; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="15" y1="9" x2="9" y2="15"/>
                        <line x1="9" y1="9" x2="15" y2="15"/>
                    </svg>
                </div>
                <div>
                    <h2 style="font-size: 18px; font-weight: 700; color: #DC2626; margin: 0 0 4px 0;">
                        Dokumen tidak valid atau tidak ditemukan
                    </h2>
                    <p style="font-size: 13px; color: #64748B; margin: 0;">
                        Kode verifikasi ini tidak terdaftar di database sistem E-Signature PNJ atau isi berkas telah mengalami perubahan.
                    </p>
                </div>
            </div>

            <div style="height: 1px; background: #EDF2F7; margin-bottom: 36px;"></div>

            <!-- Ilustrasi Tengah: Perisai Silang & Tombol Coba Lagi -->
            <div style="text-align: center; padding: 10px 0 32px 0;">
                <div style="width: 64px; height: 64px; border-radius: 50%; background: #F1F5F9; display: flex; align-items: center; justify-content: center; margin: 0 auto 16px;">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <line x1="3" y1="3" x2="21" y2="21" stroke="#64748B" stroke-width="2"/>
                    </svg>
                </div>
                <h3 style="font-size: 16px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0;">
                    Hasil tidak dapat ditampilkan
                </h3>
                <p style="font-size: 13px; color: #64748B; margin: 0 0 20px 0;">
                    Pastikan kode ditulis sesuai dokumen atau unggah ulang berkas aslinya
                </p>
                <button type="button" onclick="focusSearchInput()" class="btn" style="padding: 9px 24px; font-size: 13px; font-weight: 600; border: 1.5px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                    </svg>
                    <span>Coba Lagi</span>
                </button>
            </div>
        </div>

        <?php else: ?>
        <!-- =================================================================== -->
        <!-- FOTO 1, 2, 3 BATCH 2: HASIL VERIFIKASI DOKUMEN                      -->
        <!-- =================================================================== -->
        <div class="verif-result-grid">

            <!-- KOLOM KIRI: KARTU DETAIL DOKUMEN ASLI / PERINGATAN BERKAS BERBEDA -->
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 28px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">

                <?php if ($isTampered): ?>
                <!-- =============================================================== -->
                <!-- HEADER STATE: ISI BERKAS BERBEDA                                -->
                <!-- =============================================================== -->
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: #FFEDD5; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#EA580C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </div>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 700; color: #C2410C; margin: 0 0 2px 0;">
                            Isi berkas berbeda
                        </h2>
                        <p style="font-size: 13px; color: #5B6B82; margin: 0; line-height: 1.4;">
                            Nomor ini terdaftar, tetapi isi berkas yang Anda unggah tidak sama dengan dokumen yang ditandatangani. Berkas kemungkinan telah diubah.
                        </p>
                    </div>
                </div>

                <?php elseif ($isUnverifiableIntegrity): ?>
                <!-- =============================================================== -->
                <!-- HEADER STATE: INTEGRITAS BELUM DAPAT DIVERIFIKASI               -->
                <!-- =============================================================== -->
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: #FEF3C7; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                    </div>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 700; color: #B45309; margin: 0 0 2px 0;">
                            Integritas berkas belum dapat diverifikasi
                        </h2>
                        <p style="font-size: 13px; color: #5B6B82; margin: 0; line-height: 1.4;">
                            Dokumen ini terdaftar dan berstatus sah di sistem, tetapi berkas fisik referensi atau hash SHA-256 tidak tersedia sehingga keutuhan berkas unggahan tidak dapat diverifikasi secara kriptografis.
                        </p>
                    </div>
                </div>

                <?php elseif ($isInProgress || $isRejected || $isWithdrawn): ?>
                <!-- =============================================================== -->
                <!-- HEADER STATE: BELUM SELESAI / DITOLAK / DITARIK                 -->
                <!-- =============================================================== -->
                <?php
                    $statusMeta = match (true) {
                        $isRejected => [
                            'bg'        => '#FEE2E2',
                            'color'     => '#DC2626',
                            'iconColor' => '#DC2626',
                            'heading'   => 'Dokumen ditolak',
                            'desc'      => 'Pengajuan dokumen ini telah ditolak secara permanen dan tidak disahkan.',
                        ],
                        $isWithdrawn => [
                            'bg'        => '#F1F5F9',
                            'color'     => '#475569',
                            'iconColor' => '#475569',
                            'heading'   => 'Dokumen ditarik',
                            'desc'      => 'Pengajuan dokumen ini telah ditarik oleh pembuat dokumen dan tidak lagi berlaku.',
                        ],
                        default => [
                            'bg'        => '#FEF3C7',
                            'color'     => '#B45309',
                            'iconColor' => '#D97706',
                            'heading'   => 'Dokumen masih dalam proses persetujuan',
                            'desc'      => 'Dokumen terdaftar di sistem, namun proses penandatanganan digital belum selesai.',
                        ],
                    };
                ?>
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: <?= $statusMeta['bg'] ?>; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="<?= $statusMeta['iconColor'] ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                    </div>
                    <div>
                        <h2 style="font-size: 18px; font-weight: 700; color: <?= $statusMeta['color'] ?>; margin: 0 0 2px 0;">
                            <?= $statusMeta['heading'] ?>
                        </h2>
                        <p style="font-size: 13px; color: #5B6B82; margin: 0; line-height: 1.4;">
                            <?= $statusMeta['desc'] ?>
                        </p>
                    </div>
                </div>

                <?php else: ?>
                <!-- =============================================================== -->
                <!-- HEADER STATE: DOKUMEN ASLI                                      -->
                <!-- =============================================================== -->
                <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                    <!-- Ikon Bulat Hijau Centang Putih -->
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: #22C55E; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 2px;">
                            <h2 style="font-size: 18px; font-weight: 700; color: #15803D; margin: 0;">
                                Dokumen asli
                            </h2>

                            <!-- Badge Tanda Tangan Mandiri -->
                            <?php if ($isSelfSign): ?>
                            <span style="font-size: 12px; font-weight: 600; color: #0369A1; background: #E0F2FE; padding: 3px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <span>Tanda Tangan Mandiri</span>
                            </span>
                            <!-- Badge Tanda Tangan Dosen -->
                            <?php elseif ($isLecturer): ?>
                            <span style="font-size: 12px; font-weight: 600; color: #92400E; background: #FEF3C7; padding: 3px 10px; border-radius: 4px; display: inline-flex; align-items: center; gap: 6px;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <span>Tanda tangan dosen</span>
                            </span>
                            <?php endif; ?>
                        </div>

                        <p style="font-size: 13px; color: #5B6B82; margin: 0;">
                            <?php if ($isSelfSign || $isLecturer): ?>
                                Berkas ini terdaftar di sistem dan isinya belum diubah sejak ditandatangani.
                            <?php else: ?>
                                Isi berkas ini sama persis dengan dokumen yang tercatat ditandatangani.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <?php endif; ?>

                <div style="height: 1px; background: #EDF2F7; margin-bottom: 24px;"></div>

                <!-- Grid Informasi 2 Kolom -->
                <div class="verif-meta-grid">
                    <!-- Baris 1 -->
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            JENIS DOKUMEN
                        </div>
                        <div style="font-weight: 700; color: #0B1F3A;">
                            <?= e(!empty($document['document_type_name']) ? $document['document_type_name'] : ($document['title'] ?? '-')) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            NOMOR DOKUMEN SAH
                        </div>
                        <div style="font-weight: 700; color: #0B1F3A;">
                            <?= e((!empty($document['letter_number']) && $document['letter_number'] !== '-') ? $document['letter_number'] : ($document['submission_code'] ?? '-')) ?>
                        </div>
                    </div>

                    <!-- Baris 2 -->
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            JURUSAN
                        </div>
                        <div style="color: #0B1F3A;">
                            <?= e($jurusanDisplay) ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            PROGRAM STUDI
                        </div>
                        <div style="color: #0B1F3A;">
                            <?= e($prodiDisplay) ?>
                        </div>
                    </div>

                    <!-- Baris 3 -->
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            PEMOHON
                        </div>
                        <div style="color: #0B1F3A; display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                            <?php if (($document['applicant_type'] ?? '') === 'unit_internal'): ?>
                                <span style="font-weight: 600;"><?= e((string) ($document['submitter_name'] ?? ($document['submitter_unit'] ?? '-'))) ?></span>
                            <?php else: ?>
                                <span style="font-weight: 600;"><?= e(maskStudentName($document['submitter_name'] ?? '')) ?></span>
                                <span style="font-size: 11px; color: #8A95A5; display: inline-flex; align-items: center; gap: 3px;">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                        <line x1="1" y1="1" x2="23" y2="23"/>
                                    </svg>
                                    <i>Nama disamarkan</i>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            TANGGAL PENGAJUAN
                        </div>
                        <div style="color: #0B1F3A;">
                            <?= $isSelfSign ? '—' : e(formatIndoDate($document['created_at'] ?? null)) ?>
                        </div>
                    </div>

                    <!-- Baris 4 -->
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            SELESAI
                        </div>
                        <div style="color: #0B1F3A;">
                            <?= ($document['status'] ?? '') === 'signed' ? e(formatIndoDate($document['signed_at'] ?? ($document['updated_at'] ?? null))) : '—' ?>
                        </div>
                    </div>
                    <div>
                        <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">
                            DIPERIKSA OLEH
                        </div>
                        <div style="color: #0B1F3A;">
                            <?php
                            $staffChecker = (!empty($document['verifier_staff_name']) && $document['verifier_staff_name'] !== '-')
                                ? $document['verifier_staff_name']
                                : '—';
                            echo $isSelfSign ? '—' : e($staffChecker);
                            ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- KOLOM KANAN: KARTU JENJANG PENGESAHAN -->
            <div style="display: flex; flex-direction: column; gap: 16px;">

                <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                    <h3 style="font-size: 20px; font-weight: 700; color: #0B1F3A; margin: 0 0 18px 0;">
                        Jenjang pengesahan
                    </h3>

                    <div style="font-size: 11px; font-weight: 700; color: #64748B; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px;">
                        MENANDATANGANI
                    </div>

                    <?php if (!empty($timelineSteps)): ?>
                    <div style="position: relative; padding-left: 0;">
                        <?php $totalSteps = count($timelineSteps); ?>
                        <?php foreach ($timelineSteps as $idx => $step): ?>
                        <?php
                            $stepNum = $idx + 1;
                            $stepName = (string) ($step['verifier_name'] ?? '-');
                            $stepRole = !empty($step['role_label']) ? (string) $step['role_label'] : (string) ($step['verifier_position'] ?? '-');
                            $isSignStep = ($step['action_type'] ?? '') === 'sign';
                            $stepRawStatus = (string) ($step['raw_status'] ?? $step['status'] ?? '');
                            $stepMeta = match ($stepRawStatus) {
                                'approved' => [
                                    'time'        => formatIndoDate($step['action_at'] ?? null, true),
                                    'circleColor' => '#0C7D9E',
                                    'textColor'   => '#0C7D9E',
                                    'iconColor'   => '#0C7D9E',
                                    'timeColor'   => '#64748B',
                                    'timeWeight'  => '400',
                                ],
                                'rejected' => [
                                    'time'        => !empty($step['action_at']) ? 'Ditolak · ' . formatIndoDate($step['action_at'], true) : 'Ditolak',
                                    'circleColor' => '#DC2626',
                                    'textColor'   => '#DC2626',
                                    'iconColor'   => '#DC2626',
                                    'timeColor'   => '#DC2626',
                                    'timeWeight'  => '600',
                                ],
                                default => [
                                    'time'        => ($isRejected || $isWithdrawn) ? 'Dihentikan' : 'Menunggu',
                                    'circleColor' => '#CBD5E1',
                                    'textColor'   => '#64748B',
                                    'iconColor'   => '#94A3B8',
                                    'timeColor'   => '#64748B',
                                    'timeWeight'  => '400',
                                ],
                            };
                        ?>
                        <div class="verif-timeline-row" style="display: flex; align-items: flex-start; justify-content: space-between; position: relative;">
                            <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                                <div style="width: 26px; height: 26px; border-radius: 50%; border: 2px solid <?= $stepMeta['circleColor'] ?>; background: #FFFFFF; color: <?= $stepMeta['textColor'] ?>; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; z-index: 2;">
                                    <?= $stepNum ?>
                                </div>
                                <div style="min-width: 0;">
                                    <div style="font-size: 13px; font-weight: 700; color: #0B1F3A; overflow-wrap: anywhere;">
                                        <?= e($stepName) ?>
                                    </div>
                                    <span style="font-size: 11px; font-weight: 600; color: #0369A1; background: #E0F2FE; padding: 2px 8px; border-radius: 4px; display: inline-block; margin-top: 2px;">
                                        <?= e($stepRole) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="verif-timeline-meta">
                                <?php if ($isSignStep): ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?= $stepMeta['iconColor'] ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 2px;">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                </svg>
                                <?php else: ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?= $stepMeta['iconColor'] ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 2px;">
                                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                                    <path d="m9 12 2 2 4-4"/>
                                </svg>
                                <?php endif; ?>
                                <div style="font-size: 11px; color: <?= $stepMeta['timeColor'] ?>; font-weight: <?= $stepMeta['timeWeight'] ?>;"><?= e($stepMeta['time']) ?></div>
                            </div>
                        </div>

                        <?php if ($idx < $totalSteps - 1): ?>
                        <div style="width: 2px; height: 28px; background: <?= $stepMeta['circleColor'] ?>; margin-left: 12px; margin-top: 2px; margin-bottom: 2px;"></div>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <?php elseif (!empty($signatures)): ?>
                    <div>
                        <?php foreach ($signatures as $sigIdx => $sig): ?>
                        <?php
                            $rawSignerName = (string) ($sig['signer_name'] ?? '-');
                            $displaySignerName = $isSelfSign ? maskStudentName($rawSignerName) : $rawSignerName;
                            $displayRole = $isSelfSign
                                ? 'Pemilik Dokumen'
                                : (ucfirst(str_replace('_', ' ', (string) ($sig['signer_role'] ?? 'Dosen'))));
                            $initials = getPersonInitials($rawSignerName);
                            $sigTime = formatIndoDate($sig['signed_at'] ?? null, true);
                        ?>
                        <div class="verif-timeline-row" style="display: flex; align-items: center; justify-content: space-between; <?= $sigIdx > 0 ? 'margin-top: 12px; padding-top: 12px; border-top: 1px solid #EDF2F7;' : '' ?>">
                            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                                <div style="width: 36px; height: 36px; border-radius: 50%; background: #0C7D9E; color: #FFFFFF; font-size: 12px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                    <?= e($initials) ?>
                                </div>
                                <div style="min-width: 0;">
                                    <div style="font-size: 13px; font-weight: 700; color: #0B1F3A; overflow-wrap: anywhere;">
                                        <?= e($displaySignerName) ?>
                                    </div>
                                    <span style="font-size: 11px; font-weight: 600; color: #0369A1; background: #E0F2FE; padding: 2px 8px; border-radius: 4px; display: inline-block; margin-top: 2px;">
                                        <?= e($displayRole) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="verif-timeline-meta">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 2px;">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                </svg>
                                <div style="font-size: 11px; color: #64748B;"><?= e($sigTime) ?></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php else: ?>
                    <div style="font-size: 13px; color: #64748B;">
                        Belum ada data tahapan persetujuan atau tanda tangan yang tercatat.
                    </div>
                    <?php endif; ?>

                    <?php if ($isSelfSign || $isLecturer): ?>
                    <div style="background: #F0F9FF; border: 1px solid #BAE6FD; border-radius: 6px; padding: 12px 14px; margin-top: 16px; display: flex; align-items: flex-start; gap: 10px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0; margin-top: 2px;">
                            <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                        </svg>
                        <div style="font-size: 11px; color: #0369A1; line-height: 1.5;">
                            <?= $isSelfSign
                                ? 'Dokumen ini disahkan melalui Tanda Tangan Mandiri oleh pemilik akun, bukan oleh Penandatangan struktural institusi.'
                                : 'Dokumen ini ditandatangani langsung oleh Dosen yang bersangkutan, bukan oleh Penandatangan struktural institusi.' ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>

                <!-- Tombol Periksa Dokumen Lain (Sesuai Semua Foto) -->
                <button type="button" onclick="resetVerification()" class="btn" style="width: 100%; padding: 10px 16px; font-size: 13px; font-weight: 600; border: 1.5px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21.5 2v6h-6M2.5 22v-6h6M2 11.5a10 10 0 0 1 18.8-4.3M22 12.5a10 10 0 0 1-18.8 4.2"/>
                    </svg>
                    <span>Periksa dokumen lain</span>
                </button>

            </div>

        </div>
        <?php endif; ?>

    <?php endif; ?>

</div>

<?php if ($isPublicLanding): ?>
    </div>
</section>
<?php endif; ?>

<script>
// Switch Tabs: Kode Verifikasi | Unggah PDF
function switchVerifyTab(tab) {
    const btnCode = document.getElementById('tab-btn-code');
    const btnUpload = document.getElementById('tab-btn-upload');
    const secCode = document.getElementById('verify-code-section');
    const secUpload = document.getElementById('verify-upload-section');

    if (tab === 'code') {
        btnCode.style.background = '#0C7D9E';
        btnCode.style.color = '#FFFFFF';
        btnCode.style.border = 'none';

        btnUpload.style.background = '#FFFFFF';
        btnUpload.style.color = '#5B6B82';
        btnUpload.style.border = '1px solid #DDE3EC';

        secCode.style.display = 'block';
        secUpload.style.display = 'none';
    } else {
        btnUpload.style.background = '#0C7D9E';
        btnUpload.style.color = '#FFFFFF';
        btnUpload.style.border = 'none';

        btnCode.style.background = '#FFFFFF';
        btnCode.style.color = '#5B6B82';
        btnCode.style.border = '1px solid #DDE3EC';

        secCode.style.display = 'none';
        secUpload.style.display = 'block';
    }
}

// Menangani pemilihan file PDF dari tombol Browse
function handlePdfSelected(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const display = document.getElementById('pdf-filename-display');
        if (display) {
            display.value = file.name;
        }
        // Kirimkan form secara otomatis untuk memeriksa berkas
        document.getElementById('verify-upload-form').submit();
    }
}

function focusSearchInput() {
    const uploadSection = document.getElementById('verify-upload-section');
    const isUploadActive = uploadSection && uploadSection.style.display !== 'none';
    if (isUploadActive) {
        const display = document.getElementById('pdf-filename-display');
        if (display) {
            display.focus();
        }
        const fileInput = document.getElementById('pdf-file-upload-input');
        if (fileInput) {
            fileInput.click();
        }
        return;
    }

    const input = document.getElementById('verify-code-input');
    if (input) {
        input.focus();
        input.select();
    }
}

function resetVerification() {
    window.location.href = '<?= base_url('/verification') ?>';
}
</script>
