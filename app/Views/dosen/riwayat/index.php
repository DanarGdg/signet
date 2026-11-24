<?php
/**
 * View Riwayat Tindakan Dokumen Dosen (Figma #537:5111 & #537:6005)
 *
 * Variables:
 * - $items: array daftar dokumen audit
 * - $total: int total dokumen
 * - $page: int current page
 * - $perPage: int per page limit
 * - $totalPages: int total pages
 * - $search: string keyword
 * - $period: string filter periode ('30_days', '3_months', 'this_year', 'all')
 * - $user: array user data
 */

$periodLabels = [
    '30_days'   => '30 Hari Terakhir',
    '3_months'  => '3 Bulan Terakhir',
    'this_year' => 'Tahun Ini',
    'all'       => 'Semua',
];

$formatIndoDateTime = function (?string $dateStr): array {
    if (empty($dateStr)) return ['-', ''];
    $time = strtotime($dateStr);
    if (!$time) return ['-', ''];

    $hariIndo = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];

    $hari = $hariIndo[(int)date('w', $time)] ?? '';
    $tgl = date('j', $time);
    $bulan = $bulanIndo[(int)date('n', $time)] ?? '';
    $tahun = date('Y', $time);

    return [
        "{$hari}, {$tgl} {$bulan}",
        "{$tahun}"
    ];
};
?>

<div class="riwayat-container" style="display: flex; flex-direction: column; gap: 24px;">

    <!-- 1. Header Page (Figma #537:5111 & #537:6005) -->
    <div style="display: flex; flex-direction: column; gap: 4px;">
        <h1 style="font-family: 'DM Sans', sans-serif; font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; letter-spacing: -0.01em; line-height: 1.2;">
            Riwayat
        </h1>
        <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; margin: 4px 0 0 0;">
            Dokumen yang pernah Anda tandatangani, setujui, tolak, atau alihkan.
        </p>
        <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 8px;"></div>
    </div>

    <!-- 2. Filter Bar (Pencarian & Periode - Figma Frame #537:5253) -->
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
        <!-- Input Pencarian -->
        <form method="GET" action="<?= base_url('/dosen/riwayat') ?>" style="flex: 1; min-width: 280px; display: flex; align-items: center; position: relative;">
            <input type="hidden" name="periode" value="<?= e($period) ?>">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; left: 16px; pointer-events: none;">
                <path d="M13.8333 15L8.58333 9.75C8.16667 10.0833 7.6875 10.3472 7.14583 10.5417C6.60417 10.7361 6.02778 10.8333 5.41667 10.8333C3.90278 10.8333 2.62153 10.309 1.57292 9.26042C0.524305 8.21181 0 6.93056 0 5.41667C0 3.90278 0.524305 2.62153 1.57292 1.57292C2.62153 0.524305 3.90278 0 5.41667 0C6.93056 0 8.21181 0.524305 9.26042 1.57292C10.309 2.62153 10.8333 3.90278 10.8333 5.41667C10.8333 6.02778 10.7361 6.60417 10.5417 7.14583C10.3472 7.6875 10.0833 8.16667 9.75 8.58333L15 13.8333L13.8333 15V15M5.41667 9.16667C6.45833 9.16667 7.34375 8.80208 8.07292 8.07292C8.80208 7.34375 9.16667 6.45833 9.16667 5.41667C9.16667 4.375 8.80208 3.48958 8.07292 2.76042C7.34375 2.03125 6.45833 1.66667 5.41667 1.66667C4.375 1.66667 3.48958 2.03125 2.76042 2.76042C2.03125 3.48958 1.66667 4.375 1.66667 5.41667C1.66667 6.45833 2.03125 7.34375 2.76042 8.07292C3.48958 8.80208 4.375 9.16667 5.41667 9.16667V9.16667" fill="#5B6B82"/>
            </svg>
            <input type="text" 
                   name="q" 
                   value="<?= e($search) ?>" 
                   placeholder="Cari nama dokumen atau kode pengajuan" 
                   style="width: 100%; height: 44px; padding: 10px 16px 10px 42px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 14px; color: #0B1F3A; outline: none; transition: border-color 0.2s ease;">
        </form>

        <!-- Dropdown Periode (lebar 264px - Figma #537:5258) -->
        <form method="GET" action="<?= base_url('/dosen/riwayat') ?>" id="periodForm" style="width: 264px; position: relative;">
            <?php if (!empty($search)): ?>
                <input type="hidden" name="q" value="<?= e($search) ?>">
            <?php endif; ?>
            <div style="width: 100%; height: 44px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; display: flex; align-items: center; justify-content: space-between; padding: 0 16px; position: relative; box-sizing: border-box;">
                <div style="display: flex; align-items: center; gap: 8px; font-family: 'DM Sans', sans-serif; font-size: 14px;">
                    <span style="color: #5B6B82;">Periode:</span>
                    <span style="color: #0B1F3A; font-weight: 500;"><?= e($periodLabels[$period] ?? '30 Hari Terakhir') ?></span>
                </div>
                <svg width="10" height="6" viewBox="0 0 10 6" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0.71436 0.714099L5 4.99974L9.28564 0.714099" stroke-width="1.42855" stroke-linecap="round" stroke-linejoin="round" stroke="#8EB8C9"/>
                </svg>
                <select name="periode" onchange="this.form.submit()" style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer;">
                    <option value="30_days" <?= $period === '30_days' ? 'selected' : '' ?>>30 Hari Terakhir</option>
                    <option value="3_months" <?= $period === '3_months' ? 'selected' : '' ?>>3 Bulan Terakhir</option>
                    <option value="this_year" <?= $period === 'this_year' ? 'selected' : '' ?>>Tahun Ini</option>
                    <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Semua</option>
                </select>
            </div>
        </form>
    </div>

    <!-- 3. Tabel Riwayat / Empty State -->
    <?php if (empty($items)): ?>
        <!-- Empty State Display (Figma Frame #537:6428 & #537:6005) -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; padding: 80px 24px; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; min-height: 420px; box-sizing: border-box;">
            <!-- Circle Container 80x80 #E6F4F8 -->
            <div style="width: 80px; height: 80px; border-radius: 50%; background: #E6F4F8; display: flex; align-items: center; justify-content: center; margin-bottom: 24px;">
                <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M20 40C14.8889 40 10.4352 38.3056 6.63889 34.9167C2.84259 31.5278 0.666667 27.2963 0.111111 22.2222H4.66667C5.18518 26.0741 6.89815 29.2593 9.80556 31.7778C12.713 34.2963 16.1111 35.5556 20 35.5556C24.3333 35.5556 28.0093 34.0463 31.0278 31.0278C34.0463 28.0093 35.5556 24.3333 35.5556 20C35.5556 15.6667 34.0463 11.9907 31.0278 8.97222C28.0093 5.9537 24.3333 4.44444 20 4.44444C17.4444 4.44444 15.0556 5.03704 12.8333 6.22222C10.6111 7.40741 8.74074 9.03704 7.22222 11.1111H13.3333V15.5556H0V2.22222H4.44444V7.44444C6.33333 5.07407 8.63889 3.24074 11.3611 1.94444C14.0833 0.648148 16.963 0 20 0C22.7778 0 25.3796 0.527778 27.8056 1.58333C30.2315 2.63889 32.3426 4.06481 34.1389 5.86111C35.9352 7.65741 37.3611 9.76852 38.4167 12.1944C39.4722 14.6204 40 17.2222 40 20C40 22.7778 39.4722 25.3796 38.4167 27.8056C37.3611 30.2315 35.9352 32.3426 34.1389 34.1389C32.3426 35.9352 30.2315 37.3611 27.8056 38.4167C25.3796 39.4722 22.7778 40 20 40ZM26.2222 29.3333L17.7778 20.8889V8.88889H22.2222V19.1111L29.3333 26.2222L26.2222 29.3333Z" fill="#0C7D9E"/>
                </svg>
            </div>
            <!-- Title Belum ada riwayat. #064559 SemiBold 24px -->
            <h3 style="font-family: 'DM Sans', sans-serif; font-size: 24px; font-weight: 600; color: #064559; margin: 0 0 8px 0; line-height: 1.2;">
                Belum ada riwayat.
            </h3>
            <!-- Subtitle #5B6B82 14px -->
            <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; margin: 0; max-width: 480px; line-height: 1.5;">
                Dokumen yang Anda tandatangani, setujui, tolak, atau alihkan akan tercatat di sini.
            </p>
        </div>
    <?php else: ?>
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="background-color: #F8FAFC; border-bottom: 1px solid #E2E8F0; height: 48px;">
                            <th style="padding: 12px 6px 12px 14px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 110px;">
                                NO. PENGAJUAN
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap;">
                                NAMA DOKUMEN
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 115px;">
                                PEMOHON
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 110px;">
                                PRODI
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 115px;">
                                SEMESTER & KELAS
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 125px;">
                                TINDAKAN SAYA
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 80px;">
                                PERAN
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 120px;">
                                NO. DOKUMEN SAH
                            </th>
                            <th style="padding: 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; width: 110px;">
                                WAKTU
                            </th>
                            <th style="padding: 12px 14px 12px 6px; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; color: #5B6B82; text-transform: uppercase; letter-spacing: 0.04em; text-align: center; white-space: nowrap; width: 105px;">
                                AKSI
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): 
                            $dateLines = $formatIndoDateTime($item['action_time'] ?? null);
                        ?>
                            <tr style="border-bottom: 1px solid #EDF2F7; transition: background-color 0.15s ease;">
                                <!-- 1. NO. PENGAJUAN (IBM Plex Mono SemiBold #0B1F3A) -->
                                <td style="padding: 14px 10px 14px 16px; font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 600; color: #0B1F3A; white-space: nowrap;">
                                    <?= e($item['submission_code']) ?>
                                </td>

                                <!-- 2. NAMA DOKUMEN (DM Sans SemiBold 14px #0B1F3A) -->
                                <td style="padding: 14px 10px; font-family: 'DM Sans', sans-serif; font-size: 13px; font-weight: 600; color: #0B1F3A;">
                                    <?= e($item['document_title']) ?>
                                </td>

                                <!-- 3. PEMOHON ([Nama] - [NIM]) -->
                                <td style="padding: 14px 10px; font-family: 'DM Sans', sans-serif; font-size: 13px; color: #0B1F3A; white-space: nowrap;">
                                    <div style="font-weight: 500; color: #0B1F3A;"><?= e($item['requester_name'] ?? '[Nama]') ?></div>
                                    <div style="font-family: 'IBM Plex Mono', monospace; font-size: 11px; color: #5B6B82; margin-top: 1px;">
                                        <?= e($item['requester_nim'] ?? '[NIM]') ?>
                                    </div>
                                </td>

                                <!-- 4. PRODI -->
                                <td style="padding: 14px 10px; font-family: 'DM Sans', sans-serif; font-size: 13px; color: #0B1F3A; white-space: nowrap;">
                                    <?= e($item['prodi_name']) ?>
                                </td>

                                <!-- 5. SEMESTER & KELAS -->
                                <td style="padding: 14px 10px; font-family: 'DM Sans', sans-serif; font-size: 13px; color: #0B1F3A; white-space: nowrap;">
                                    <?= e($item['semester_class']) ?>
                                </td>

                                <!-- 6. TINDAKAN SAYA (Badge Berwarna dengan Ikon Asli Figma) -->
                                <td style="padding: 14px 10px; white-space: nowrap;">
                                    <?php if ($item['action_type'] === 'signed'): ?>
                                        <!-- Ditandatangani (Hijau) -->
                                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; background-color: #E6F9F0; color: #15803D; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 600; line-height: 16px;">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M6.00008 12.0002V10.1551L9.31513 6.8551C9.40513 6.76509 9.50513 6.70009 9.61513 6.66009C9.72514 6.62009 9.83514 6.60009 9.94514 6.60009C10.0651 6.60009 10.1801 6.62259 10.2901 6.66759C10.4001 6.71259 10.5001 6.78009 10.5901 6.8701L11.1452 7.4251C11.2252 7.5151 11.2877 7.61511 11.3327 7.72511C11.3777 7.83511 11.4002 7.94511 11.4002 8.05511C11.4002 8.16511 11.3802 8.27762 11.3402 8.39262C11.3002 8.50762 11.2352 8.61012 11.1452 8.70012L7.84511 12.0002H6.00008V12.0002M10.5001 8.05511V8.05511L9.94514 7.5001V7.5001L10.5001 8.05511V8.05511M6.9001 11.1002H7.4701L9.28513 9.27013L9.01513 8.98513L8.73012 8.71512L6.9001 10.5301V11.1002V11.1002M1.20002 12.0002C0.870012 12.0002 0.587508 11.8827 0.352505 11.6477C0.117502 11.4127 0 11.1302 0 10.8002V1.20002C0 0.870012 0.117502 0.587508 0.352505 0.352505C0.587508 0.117502 0.870012 0 1.20002 0H6.00008L9.60013 3.60005V5.40008H8.40012V4.20006H5.40008V1.20002H1.20002V1.20002V1.20002V10.8002V10.8002V10.8002H4.80007V12.0002H1.20002V12.0002M5.40008 6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008V6.00008M9.01513 8.98513L8.73012 8.71512V8.71512L9.28513 9.27013V9.27013L9.01513 8.98513V8.98513" fill="#15803D"/>
                                            </svg>
                                            <span>Ditandatangani</span>
                                        </span>
                                    <?php elseif ($item['action_type'] === 'acc'): ?>
                                        <!-- Disetujui (ACC) (Biru) -->
                                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; background-color: #E0F2FE; color: #0369A1; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 600; line-height: 16px;">
                                            <svg width="13" height="13" viewBox="0 0 13 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M4.49089 12.4091L3.36817 10.5181L1.24091 10.0454L1.44772 7.85907L0 6.20453L1.44772 4.54999L1.24091 2.36363L3.36817 1.8909L4.49089 0L6.49998 0.856815L8.50906 0L9.63179 1.8909L11.7591 2.36363L11.5522 4.54999L13 6.20453L11.5522 7.85907L11.7591 10.0454L9.63179 10.5181L8.50906 12.4091L6.49998 11.5522L4.49089 12.4091V12.4091M4.99317 10.9022L6.49998 10.2522L8.03634 10.9022L8.86361 9.48406L10.4886 9.09997L10.3409 7.44543L11.4341 6.20453L10.3409 4.93408L10.4886 3.27954L8.86361 2.92499L8.00679 1.50681L6.49998 2.15681L4.96362 1.50681L4.13635 2.92499L2.51136 3.27954L2.65908 4.93408L1.5659 6.20453L2.65908 7.44543L2.51136 9.12952L4.13635 9.48406L4.99317 10.9022V10.9022M6.49998 6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453V6.20453M5.87953 8.30225L9.21815 4.96362L8.39088 4.10681L5.87953 6.61816L4.60908 5.37726L3.78181 6.20453L5.87953 8.30225V8.30225" fill="#0369A1"/>
                                            </svg>
                                            <span>Disetujui (ACC)</span>
                                        </span>
                                    <?php elseif ($item['action_type'] === 'redirected'): ?>
                                        <!-- Dialihkan ke TU (Teal) -->
                                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; background-color: #E6F4F8; color: #0C7D9E; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 600; line-height: 16px;">
                                            <svg width="12" height="9" viewBox="0 0 12 9" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M8.40003 7.20003L7.54503 6.36002L10.305 3.60001L7.54503 0.840003L8.40003 0L12 3.60001L8.40003 7.20003V7.20003M0 8.40003V6.00002C0 5.17002 0.292501 4.46252 0.877503 3.87751C1.46251 3.29251 2.17001 3.00001 3.00001 3.00001H6.70502L4.54502 0.840003L5.40002 0L9.00003 3.60001L5.40002 7.20003L4.54502 6.36002L6.70502 4.20001H3.00001C2.50001 4.20001 2.07501 4.37502 1.72501 4.72502C1.375 5.07502 1.2 5.50002 1.2 6.00002V8.40003H0V8.40003" fill="#0C7D9E"/>
                                            </svg>
                                            <span>Dialihkan ke TU</span>
                                        </span>
                                    <?php else: ?>
                                        <!-- Ditolak (Merah) -->
                                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 3px 8px; background-color: #FEE2E2; color: #991B1B; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 600; line-height: 16px;">
                                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M3.84001 9.00003L6.00002 6.84002L8.16003 9.00003L9.00003 8.16003L6.84002 6.00002L9.00003 3.84001L8.16003 3.00001L6.00002 5.16002L3.84001 3.00001L3.00001 3.84001L5.16002 6.00002L3.00001 8.16003L3.84001 9.00003V9.00003M6.00002 12C5.17002 12 4.39002 11.8425 3.66001 11.5275C2.93001 11.2125 2.29501 10.785 1.75501 10.245C1.215 9.70503 0.787503 9.07003 0.472502 8.34003C0.157501 7.61003 0 6.83002 0 6.00002C0 5.17002 0.157501 4.39002 0.472502 3.66001C0.787503 2.93001 1.215 2.29501 1.75501 1.75501C2.29501 1.215 2.93001 0.787503 3.66001 0.472502C4.39002 0.157501 5.17002 0 6.00002 0C6.83002 0 7.61003 0.157501 8.34003 0.472502C9.07003 0.787503 9.70503 1.215 10.245 1.75501C10.785 2.29501 11.2125 2.93001 11.5275 3.66001C11.8425 4.39002 12 5.17002 12 6.00002C12 6.83002 11.8425 7.61003 11.5275 8.34003C11.2125 9.07003 10.785 9.70503 10.245 10.245C9.70503 10.785 9.07003 11.2125 8.34003 11.5275C7.61003 11.8425 6.83002 12 6.00002 12V12M6.00002 10.8C7.34003 10.8 8.47503 10.335 9.40503 9.40503C10.335 8.47503 10.8 7.34003 10.8 6.00002C10.8 4.66002 10.335 3.52501 9.40503 2.59501C8.47503 1.66501 7.34003 1.2 6.00002 1.2C4.66002 1.2 3.52501 1.66501 2.59501 2.59501C1.66501 3.52501 1.2 4.66002 1.2 6.00002C1.2 7.34003 1.66501 8.47503 2.59501 9.40503C3.52501 10.335 4.66002 10.8 6.00002 10.8V10.8M6.00002 6.00002V6.00002V6.00002V6.00002V6.00002V6.00002V6.00002V6.00002V6.00002V6.00002" fill="#991B1B"/>
                                            </svg>
                                            <span>Ditolak</span>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- 7. PERAN (Badge Biru Muda) -->
                                <td style="padding: 14px 10px; white-space: nowrap;">
                                    <span style="display: inline-block; padding: 3px 8px; background-color: #E0F2FE; color: #0284C7; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 600; line-height: 16px;">
                                        <?= e($item['role_name']) ?>
                                    </span>
                                </td>

                                <!-- 8. NO. DOKUMEN SAH (IBM Plex Mono SemiBold #0B1F3A) -->
                                <td style="padding: 14px 10px; font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 600; color: #0B1F3A; white-space: nowrap;">
                                    <?= !empty($item['letter_number']) ? e($item['letter_number']) : '-' ?>
                                </td>

                                <!-- 9. WAKTU (2 Baris: Hari, Tanggal Bulan / Tahun) -->
                                <td style="padding: 14px 10px; font-family: 'DM Sans', sans-serif; font-size: 12px; color: #0B1F3A; white-space: nowrap; line-height: 1.35;">
                                    <div><?= e($dateLines[0]) ?></div>
                                    <div style="color: #5B6B82;"><?= e($dateLines[1]) ?></div>
                                </td>

                                <!-- 10. AKSI (3 Tombol Ikon) -->
                                <td style="padding: 14px 16px 14px 10px; text-align: center; white-space: nowrap;">
                                    <div style="display: inline-flex; align-items: center; justify-content: center; gap: 6px;">
                                        <!-- Unduh Dokumen Sah (Solid Teal #0C7D9E bila sudah sah/signed, Abu-abu bila disabled) -->
                                        <?php if (!empty($item['letter_number']) || ($item['document_status'] ?? '') === 'signed'): ?>
                                            <a href="<?= base_url('/documents/download/' . $item['document_id']) ?>" 
                                               download
                                               title="Unduh Dokumen Sah"
                                               style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; background-color: #0C7D9E; border-radius: 4px; text-decoration: none; transition: background-color 0.2s ease;">
                                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M7.99996 11.9999L2.99998 6.99996L4.39998 5.54997L6.99996 8.14996V0H8.99995V8.14996L11.5999 5.54997L12.9999 6.99996L7.99996 11.9999ZM1.99999 15.9999C1.44999 15.9999 0.979162 15.8041 0.587497 15.4124C0.195832 15.0208 0 14.5499 0 13.9999V10.9999H1.99999V13.9999H13.9999V10.9999H15.9999V13.9999C15.9999 14.5499 15.8041 15.0208 15.4124 15.4124C15.0208 15.8041 14.5499 15.9999 13.9999 15.9999H1.99999Z" fill="white"/>
                                                </svg>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" 
                                                    disabled
                                                    title="Dokumen sah belum diterbitkan"
                                                    style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; background-color: #E2E8F0; border: 1px solid #CBD5E1; border-radius: 4px; cursor: not-allowed;">
                                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                    <path d="M7.99996 11.9999L2.99998 6.99996L4.39998 5.54997L6.99996 8.14996V0H8.99995V8.14996L11.5999 5.54997L12.9999 6.99996L7.99996 11.9999ZM1.99999 15.9999C1.44999 15.9999 0.979162 15.8041 0.587497 15.4124C0.195832 15.0208 0 14.5499 0 13.9999V10.9999H1.99999V13.9999H13.9999V10.9999H15.9999V13.9999C15.9999 14.5499 15.8041 15.0208 15.4124 15.4124C15.0208 15.8041 14.5499 15.9999 13.9999 15.9999H1.99999Z" fill="#94A3B8"/>
                                                </svg>
                                            </button>
                                        <?php endif; ?>

                                        <!-- Verifikasi Dokumen (Border #0C7D9E / #CBD5E1) -->
                                        <a href="<?= base_url('/verification?code=' . urlencode(!empty($item['letter_number']) ? $item['letter_number'] : $item['submission_code'])) ?>" 
                                           title="Verifikasi Dokumen"
                                           target="_blank"
                                           style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; background-color: #FFFFFF; border: 1px solid #0C7D9E; border-radius: 4px; text-decoration: none; transition: all 0.2s ease;">
                                            <svg width="15" height="14" viewBox="0 0 17 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M5.79048 16L4.34286 13.5619L1.6 12.9524L1.86667 10.1333L0 8L1.86667 5.86667L1.6 3.04762L4.34286 2.4381L5.79048 0L8.38095 1.10476L10.9714 0L12.419 2.4381L15.1619 3.04762L14.8952 5.86667L16.7619 8L14.8952 10.1333L15.1619 12.9524L12.419 13.5619L10.9714 16L8.38095 14.8952L5.79048 16V16M6.4381 14.0571L8.38095 13.219L10.3619 14.0571L11.4286 12.2286L13.5238 11.7333L13.3333 9.6L14.7429 8L13.3333 6.3619L13.5238 4.22857L11.4286 3.77143L10.3238 1.94286L8.38095 2.78095L6.4 1.94286L5.33333 3.77143L3.2381 4.22857L3.42857 6.3619L2.01905 8L3.42857 9.6L3.2381 11.7714L5.33333 12.2286L6.4381 14.0571V14.0571M8.38095 8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8V8M7.58095 10.7048L11.8857 6.4L10.819 5.29524L7.58095 8.53333L5.94286 6.93333L4.87619 8L7.58095 10.7048V10.7048" fill="#0C7D9E"/>
                                            </svg>
                                        </a>

                                        <!-- Pratinjau Dokumen (Border #CBD5E1) -->
                                        <a href="<?= base_url('/documents/preview/' . $item['document_id']) ?>" 
                                           title="Pratinjau Dokumen"
                                           target="_blank"
                                           style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 30px; background-color: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; text-decoration: none; transition: all 0.2s ease;">
                                            <svg width="15" height="11" viewBox="0 0 17 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M8.5 9.27273C9.46591 9.27273 10.2869 8.93466 10.9631 8.25852C11.6392 7.58239 11.9773 6.76136 11.9773 5.79545C11.9773 4.82955 11.6392 4.00852 10.9631 3.33239C10.2869 2.65625 9.46591 2.31818 8.5 2.31818C7.53409 2.31818 6.71307 2.65625 6.03693 3.33239C5.3608 4.00852 5.02273 4.82955 5.02273 5.79545C5.02273 6.76136 5.3608 7.58239 6.03693 8.25852C6.71307 8.93466 7.53409 9.27273 8.5 9.27273V9.27273M8.5 7.88182C7.92045 7.88182 7.42784 7.67898 7.02216 7.2733C6.61648 6.86761 6.41364 6.375 6.41364 5.79545C6.41364 5.21591 6.61648 4.7233 7.02216 4.31761C7.42784 3.91193 7.92045 3.70909 8.5 3.70909C9.07955 3.70909 9.57216 3.91193 9.97784 4.31761C10.3835 4.7233 10.5864 5.21591 10.5864 5.79545C10.5864 6.375 10.3835 6.86761 9.97784 7.2733C9.57216 7.67898 9.07955 7.88182 8.5 7.88182V7.88182M8.5 11.5909C6.6197 11.5909 4.90682 11.0661 3.36136 10.0165C1.81591 8.96686 0.695455 7.55985 0 5.79545C0.695455 4.03106 1.81591 2.62405 3.36136 1.57443C4.90682 0.524811 6.6197 0 8.5 0C10.3803 0 12.0932 0.524811 13.6386 1.57443C15.1841 2.62405 16.3045 4.03106 17 5.79545C16.3045 7.55985 15.1841 8.96686 13.6386 10.0165C12.0932 11.0661 10.3803 11.5909 8.5 11.5909V11.5909M8.5 5.79545V5.79545V5.79545V5.79545V5.79545V5.79545V5.79545V5.79545V5.79545V5.79545M8.5 10.0455C9.9553 10.0455 11.2915 9.66231 12.5085 8.89602C13.7256 8.12973 14.6561 7.09621 15.3 5.79545C14.6561 4.4947 13.7256 3.46117 12.5085 2.69489C11.2915 1.9286 9.9553 1.54545 8.5 1.54545C7.0447 1.54545 5.70852 1.9286 4.49148 2.69489C3.27443 3.46117 2.34394 4.4947 1.7 5.79545C2.34394 7.09621 3.27443 8.12973 4.49148 8.89602C5.70852 9.66231 7.0447 10.0455 8.5 10.0455V10.0455" fill="#5B6B82"/>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Paginasi & Info Counter (Figma #537:5111) -->
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; padding: 4px 0;">
            <!-- Info Counter Kiri -->
            <div style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #5B6B82;">
                Menampilkan <?= count($items) ?> dari <?= $total ?> dokumen
            </div>

            <!-- Tombol Halaman Kanan -->
            <div style="display: flex; align-items: center; gap: 6px;">
                <?php
                $buildPageUrl = function (int $p) use ($search, $period): string {
                    $query = ['page' => $p, 'periode' => $period];
                    if (!empty($search)) {
                        $query['q'] = $search;
                    }
                    return base_url('/dosen/riwayat?' . http_build_query($query));
                };
                ?>

                <!-- Prev Button -->
                <?php if ($page > 1): ?>
                    <a href="<?= $buildPageUrl($page - 1) ?>" 
                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid #E2E8F0; border-radius: 4px; background: #FFFFFF; color: #5B6B82; text-decoration: none; font-size: 14px; transition: all 0.2s ease;">
                        &lt;
                    </a>
                <?php else: ?>
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid #E2E8F0; border-radius: 4px; background: #F8FAFC; color: #CBD5E1; font-size: 14px; cursor: not-allowed;">
                        &lt;
                    </span>
                <?php endif; ?>

                <!-- Page Number 1 -->
                <a href="<?= $buildPageUrl(1) ?>" 
                   style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 4px; text-decoration: none; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; <?= $page === 1 ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0; color: #5B6B82;' ?>">
                    1
                </a>

                <?php if ($totalPages >= 2): ?>
                    <a href="<?= $buildPageUrl(2) ?>" 
                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 4px; text-decoration: none; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; <?= $page === 2 ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0; color: #5B6B82;' ?>">
                        2
                    </a>
                <?php endif; ?>

                <?php if ($totalPages >= 3): ?>
                    <a href="<?= $buildPageUrl(3) ?>" 
                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 4px; text-decoration: none; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; <?= $page === 3 ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0; color: #5B6B82;' ?>">
                        3
                    </a>
                <?php endif; ?>

                <?php if ($totalPages > 4): ?>
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 32px; color: #5B6B82; font-size: 14px;">
                        ...
                    </span>
                    <a href="<?= $buildPageUrl($totalPages) ?>" 
                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 4px; text-decoration: none; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; <?= $page === $totalPages ? 'background-color: #0C7D9E; color: #FFFFFF;' : 'background-color: #FFFFFF; border: 1px solid #E2E8F0; color: #5B6B82;' ?>">
                        <?= $totalPages ?>
                    </a>
                <?php endif; ?>

                <!-- Next Button -->
                <?php if ($page < $totalPages): ?>
                    <a href="<?= $buildPageUrl($page + 1) ?>" 
                       style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid #E2E8F0; border-radius: 4px; background: #FFFFFF; color: #5B6B82; text-decoration: none; font-size: 14px; transition: all 0.2s ease;">
                        &gt;
                    </a>
                <?php else: ?>
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border: 1px solid #E2E8F0; border-radius: 4px; background: #F8FAFC; color: #CBD5E1; font-size: 14px; cursor: not-allowed;">
                        &gt;
                    </span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

</div>
