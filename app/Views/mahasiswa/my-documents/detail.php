<div class="my-documents-container" style="display: flex; flex-direction: column; gap: 24px; width: 100%; box-sizing: border-box;">

    <?php 
        $isSigned = ($doc['status'] === 'signed');
        $isRevision = in_array($doc['status'], ['revision_needed', 'rejected']);
    ?>

    <!-- Header Row (Figma Node #49:797 & #49:1052 & #49:1417) -->
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
        <!-- Left: Title, Code Badge, Date, Status Badge -->
        <div>
            <h1 style="font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em;">
                <?= e($doc['title']) ?>
            </h1>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <!-- Code Badge (Figma #49:803 / #49:1150) -->
                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 13px; font-weight: 500; color: #3F484D; background: #EEF2F6; padding: 2px 10px; border-radius: 4px;">
                    <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? 'PGJ-2026-0142') ?>
                </span>
                <span style="color: #94A3B8; font-size: 12px;">•</span>
                <!-- Submission Date -->
                <span style="color: #5B6B82; font-size: 14px;">
                    Diajukan <?= date('d F Y', strtotime($doc['created_at'])) ?>
                </span>
                <span style="color: #94A3B8; font-size: 12px;">•</span>
                
                <!-- Status Badge (Figma #49:1153) -->
                <?php if ($isRevision): ?>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 10px; border-radius: 4px; font-size: 13px; font-weight: 500; background: #FEE2E2; color: #DC2626;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: #EF4444;"></span>
                        <span>Ditolak</span>
                    </span>
                <?php elseif ($isSigned): ?>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 12px; border-radius: 4px; font-size: 13px; font-weight: 500; background: #DCFCE7; color: #15803D;">
                        <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 4.5L3.5 7L9 1" stroke="#15803D" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Selesai</span>
                    </span>
                <?php else: ?>
                    <?php
                        $badgeStyle = match($doc['status']) {
                            'checking_staff'    => ['label' => 'Diperiksa TU', 'bg' => '#DCEFF5', 'color' => '#064559', 'dot' => '#0C7D9E'],
                            'in_verification'   => ['label' => 'Menunggu Verifikasi', 'bg' => '#FEF3C7', 'color' => '#B45309', 'dot' => '#F59E0B'],
                            'waiting_signature' => ['label' => 'Menunggu TTD', 'bg' => '#FEF3C7', 'color' => '#B45309', 'dot' => '#F59E0B'],
                            default             => ['label' => $doc['status'], 'bg' => '#F1F5F9', 'color' => '#475569', 'dot' => '#64748B'],
                        };
                    ?>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 2px 12px; border-radius: 4px; font-size: 13px; font-weight: 500; background: <?= $badgeStyle['bg'] ?>; color: <?= $badgeStyle['color'] ?>;">
                        <span style="width: 6px; height: 6px; border-radius: 50%; background: <?= $badgeStyle['dot'] ?>;"></span>
                        <span><?= e($badgeStyle['label']) ?></span>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        
<!-- Right: Action Buttons (Figma Node #49:1157 - Kembali & Unduh Berkas Saya) -->
        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
            <?php 
                $backUrl = match($doc['status']) {
                    'signed'          => base_url('/my-documents/completed'),
                    'revision_needed' => base_url('/my-documents/revision'),
                    default           => base_url('/my-documents/in-progress'),
                };
            ?>
            <a href="<?= $backUrl ?>" 
               style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--white); border: 1px solid var(--stroke); color: var(--primary); text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: 600;">
                <span style="font-size: 14px;">&larr;</span>
                <span>Kembali</span>
            </a>

            <?php if ($isSigned): ?>
                <!-- Tombol Verifikasi (Figma #49:1527) -->
                <a href="<?= base_url('/verify/' . ($doc['tracking_number'] ?? $doc['submission_code'])) ?>" 
                   style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--white); border: 1px solid var(--primary); color: var(--primary); text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: 600;">
                    <img src="<?= asset('assets/icons/icon_btn_action2.svg') ?>" alt="" style="width: 16px; height: 16px;">
                    <span>Verifikasi</span>
                </a>
                <!-- Tombol Unduh Dokumen Sah (Figma #49:1531) -->
                <a href="<?= base_url('/documents/download/' . $doc['id']) ?>" 
                   style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; background: var(--primary); color: #fff; text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: 600;">
                    <img src="<?= asset('assets/icons/icon_unduh_btn.svg') ?>" alt="" style="width: 14px; height: 14px; filter: brightness(0) invert(1);">
                    <span>Unduh Dokumen Sah</span>
                </a>
            <?php else: ?>
                <!-- Tombol Unduh Berkas Saya (Figma Node #49:1162) -->
                <a href="<?= base_url('/my-documents/' . $doc['id'] . '/download') ?>" 
                   style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--primary); color: #fff; text-decoration: none; border-radius: 4px; font-size: 14px; font-weight: 600;">
                    <img src="<?= asset('assets/icons/icon_download.svg') ?>" alt="" style="width: 15px; height: 15px; filter: brightness(0) invert(1);">
                    <span>Unduh Berkas Saya</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- PDF Viewer Section (Figma Node #49:1062 - Berkas yang diajukan) -->
    <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="font-size: 16px; font-weight: 600; color: #0B1F3A; margin: 0 0 4px 0;">
                    Berkas yang diajukan
                </h3>
                <div style="font-size: 13px; color: #5B6B82; display: flex; align-items: center; gap: 6px;">
                    <svg width="14" height="16" viewBox="0 0 14 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1.75 16C1.26875 16 0.856771 15.8286 0.514062 15.4859C0.171354 15.1432 0 14.7312 0 14.25V1.75C0 1.26875 0.171354 0.856771 0.514062 0.514062C0.856771 0.171354 1.26875 0 1.75 0H8.75L14 5.25V14.25C14 14.7312 13.8286 15.1432 13.4859 15.4859C13.1432 15.8286 12.7312 16 12.25 16H1.75ZM8 6V1.5H1.75V14.5H12.25V6H8Z" fill="#5B6B82"/>
                    </svg>
                    <?php
                        $curFilePath = $activeVersion['file_path'] ?? ($doc['file_path'] ?? null);
                        $curFileName = $curFilePath ? basename($curFilePath) : (preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $doc['title']) . '.pdf');
                        $curFileSize = !empty($activeVersion['file_size'])
                            ? round($activeVersion['file_size'] / 1024, 1) . ' KB'
                            : (!empty($doc['file_size']) ? round($doc['file_size'] / 1024, 1) . ' KB' : '—');
                    ?>
                    <span><?= e($curFileName) ?> · <?= e($curFileSize) ?></span>
                </div>
            </div>
            
            <!-- Version Switcher Buttons (Figma #49:834 / #49:1072) -->
            <?php if (!empty($hasAdminRevision)): ?>
                <?php 
                    $activeVerNum = (int)($activeVersion['version_number'] ?? 1);
                    $studentVerNum = (int)($studentVersion['version_number'] ?? 1);
                    $adminVerNum = (int)($adminVersion['version_number'] ?? 2);
                    $isStudentActive = ($activeVerNum === $studentVerNum);
                ?>
                <div style="display: flex; gap: 8px;">
                    <a href="<?= base_url('/my-documents/' . $doc['id'] . '?v=' . $studentVerNum) ?>" 
                       style="display: inline-block; text-decoration: none; padding: 6px 14px; background: <?= $isStudentActive ? 'var(--primary)' : 'var(--white)' ?>; color: <?= $isStudentActive ? '#fff' : 'var(--text-secondary)' ?>; border: 1px solid <?= $isStudentActive ? 'var(--primary)' : 'var(--stroke)' ?>; border-radius: 4px; font-size: 13px; font-weight: <?= $isStudentActive ? '600' : '500' ?>; cursor: pointer;">
                        Berkas Anda (v<?= $studentVerNum ?>)
                    </a>
                    <a href="<?= base_url('/my-documents/' . $doc['id'] . '?v=' . $adminVerNum) ?>" 
                       style="display: inline-block; text-decoration: none; padding: 6px 14px; background: <?= !$isStudentActive ? 'var(--primary)' : '#F1F5F9' ?>; color: <?= !$isStudentActive ? '#fff' : 'var(--text-secondary)' ?>; border: 1px solid <?= !$isStudentActive ? 'var(--primary)' : 'var(--stroke)' ?>; border-radius: 4px; font-size: 13px; font-weight: <?= !$isStudentActive ? '600' : '500' ?>; cursor: pointer;">
                        Perbaikan admin (v<?= $adminVerNum ?>)
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- Alert Format Perbaikan Admin (Figma #49:1078) -->
        <?php if (!empty($hasAdminRevision) && !empty($adminVersion)): ?>
            <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 4px; padding: 10px 14px; font-size: 13px; color: #0369A1; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;">
                <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 16px; height: 16px;">
                <span><?= e($adminVersion['uploader_name'] ?? 'Admin prodi') ?> <?= !empty($adminVersion['change_notes']) ? e($adminVersion['change_notes']) : 'memperbaiki format dokumen' ?> pada <?= date('d F Y', strtotime($adminVersion['created_at'])) ?>.</span>
            </div>
        <?php endif; ?>

        <!-- Native Browser PDF Viewer Iframe (Figma #49:1083) -->
        <div style="width: 100%; height: 600px; border: 1px solid var(--stroke); border-radius: 4px; overflow: hidden; background: #525659;">
            <iframe src="<?= e($pdfUrl) ?>#toolbar=1&navpanes=0" style="width: 100%; height: 100%; border: none;" type="application/pdf"></iframe>
        </div>

        <!-- Legend Footer Bar (Figma Node #49:1286) -->
        <div style="display: flex; justify-content: flex-start; align-items: center; padding-top: 14px; margin-top: 12px; border-top: 1px solid var(--stroke); flex-wrap: wrap; gap: 16px; font-size: 12px; color: #5B6B82;">
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="width: 12px; height: 12px; border: 1px solid #0C7D9E; background: rgba(12, 125, 158, 0.15); border-radius: 2px;"></span>
                <span>Bagian yang diisi mahasiswa</span>
            </div>
            <div style="display: flex; align-items: center; gap: 6px;">
                <span style="font-family: 'IBM Plex Mono', monospace; font-size: 11px; font-weight: 700; color: #0C7D9E; background: #E6F4F8; border: 1px solid #BAE6FD; padding: 1px 4px; border-radius: 3px;">{}</span>
                <span>Diisi Sistem</span>
            </div>
        </div>
    </div>

    <!-- 2-Column Section (Figma: Informasi Pengajuan & Alur Pengesahan) -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start;">
        
        <!-- KOLOM KIRI (Left Column) -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <?php if ($isRevision): ?>
                <!-- Notifikasi Pemantauan Urgent Merah (Figma Node #49:1304) -->
                <div style="background: #FEF2F2; border-left: 3px solid #DC2626; border-radius: 4px; padding: 14px 16px; display: flex; gap: 12px; align-items: flex-start; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.05);">
                    <img src="<?= asset('assets/icons/icon_bell_alert_red.svg') ?>" alt="" style="width: 18px; height: 18px; flex-shrink: 0; margin-top: 2px;">
                    <div style="display: flex; flex-direction: column; gap: 8px; width: 100%;">
                        <div>
                            <div style="font-family: var(--font-family); font-size: 14px; font-weight: 700; color: #991B1B; margin-bottom: 4px;">
                                Notifikasi Pemantauan
                            </div>
                            <div style="font-family: var(--font-family); font-size: 13px; font-weight: 400; color: #7F1D1D; line-height: 1.5;">
                                Anda akan mendapat pemberitahuan melalui sistem saat dokumen berpindah langkah atau memerlukan perbaikan lanjutan.
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: rgba(153, 27, 27, 0.85);">
                            <img src="<?= asset('assets/icons/icon_user_red.svg') ?>" alt="" style="width: 11px; height: 11px;">
                            <span><?= e($doc['rejected_by_name'] ?? 'Kaprodi Teknik Informatika') ?> · <?= date('d M Y, H.i', strtotime($doc['rejected_at'] ?? $doc['updated_at'])) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Informasi Pengajuan Card (Figma Node #49:1317) -->
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="font-size: 20px; font-weight: 700; color: #064559; margin: 0; line-height: 24px;">
                        Informasi pengajuan
                    </h3>
                    <img src="<?= asset('assets/icons/icon_clipboard_info.svg') ?>" alt="" style="width: 18px; height: 20px;">
                </div>

                <div style="display: flex; flex-direction: column; gap: 0;">
                    <!-- 1. Jenis Dokumen -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #DDE3EC;">
                        <span style="font-size: 14px; color: #5B6B82;">Jenis dokumen</span>
                        <span style="font-size: 15px; font-weight: 500; color: #0B1F3A; text-align: right;">
                            <?= e($doc['document_type_name'] ?? 'Surat Pengantar Magang') ?>
                        </span>
                    </div>

                    <!-- 2. No Pengajuan (IBM Plex Mono) -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #DDE3EC;">
                        <span style="font-size: 14px; color: #5B6B82;">No pengajuan</span>
                        <span style="font-family: 'IBM Plex Mono', monospace; font-size: 15px; font-weight: 500; color: #3F484D;">
                            <?= e($doc['tracking_number'] ?? $doc['submission_code'] ?? 'PGJ-2026-0117') ?>
                        </span>
                    </div>

                    <!-- 3. Perihal -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #DDE3EC;">
                        <span style="font-size: 14px; color: #5B6B82;">Perihal</span>
                        <span style="font-size: 15px; font-weight: 500; color: #0B1F3A; text-align: right; max-width: 60%; line-height: 1.4;">
                            <?= e($doc['title'] ?? 'Permohonan magang di PT Nusantara Digital') ?>
                        </span>
                    </div>

                    <!-- 4. Program Studi -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #DDE3EC;">
                        <span style="font-size: 14px; color: #5B6B82;">Program studi</span>
                        <span style="font-size: 15px; font-weight: 500; color: #0B1F3A; text-align: right;">
                            <?= e($doc['unit_name'] ?? 'Teknik Informatika') ?>
                        </span>
                    </div>

                    <!-- 5. Posisi Saat Ini (Figma #49:1338 / #49:1341) -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0; border-bottom: 1px solid #DDE3EC;">
                        <span style="font-size: 14px; color: #5B6B82;">Posisi saat ini</span>
                        <?php 
                            $currStepNum = (int)($doc['current_step'] ?? 1);
                        ?>
                        <?php if ($isRevision): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 4px; font-size: 13px; font-weight: 500; background: #FEE2E2; color: #DC2626;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #EF4444;"></span>
                                <span>Ditolak oleh <?= e($doc['rejected_by_name'] ?? ($currStepNum <= 2 ? 'Staf TU' : 'Kaprodi')) ?> (Perlu revisi)</span>
                            </span>
                        <?php elseif ($isSigned): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; font-size: 14px; font-weight: 500; background: #DCFCE7; color: #15803D;">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M2.5 6.5L4.5 8.5L9.5 3.5" stroke="#15803D" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Selesai & Diterbitkan</span>
                            </span>
                        <?php elseif ($doc['status'] === 'checking_staff' || $currStepNum <= 1): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 500; background: #DCEFF5; color: #064559;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #0C7D9E;"></span>
                                <span>Staf TU (Sedang diperiksa)</span>
                            </span>
                        <?php elseif ($doc['status'] === 'in_verification' || $currStepNum === 2): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 500; background: #FEF3C7; color: #B45309;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></span>
                                <span><?= e($doc['unit_name'] ?? 'Kaprodi') ?> (menunggu verifikasi)</span>
                            </span>
                        <?php elseif ($doc['status'] === 'waiting_signature' || $currStepNum === 3): ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 500; background: #FEF3C7; color: #B45309;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #F59E0B;"></span>
                                <span><?= e($doc['target_signer_name'] ?? 'Kajur') ?> (menunggu tanda tangan)</span>
                            </span>
                        <?php else: ?>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 6px; font-size: 13px; font-weight: 500; background: #F1F5F9; color: #475569;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #64748B;"></span>
                                <span><?= e(ucwords(str_replace('_', ' ', $doc['status']))) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- 6. Nomor Dokumen Sah (Figma #151:3999) -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 0;">
                        <span style="font-size: 14px; color: #5B6B82;">Nomor dokumen</span>
                        <?php if (!empty($doc['letter_number'])): ?>
                            <span style="font-family: 'IBM Plex Mono', monospace; font-size: 14px; font-weight: 600; color: #0B1F3A; text-align: right;">
                                <?= e($doc['letter_number']) ?>
                            </span>
                        <?php else: ?>
                            <span style="font-family: 'IBM Plex Mono', monospace; font-style: italic; font-size: 13px; color: #8A95A5; text-align: right; background: #F8FAFC; padding: 4px 8px; border-radius: 4px;">
                                Belum diterbitkan (Dibuat otomatis oleh sistem)
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tombol Unggah Ulang Dokumen (Figma Node #49:1347 / #49:1348) -->
                <?php if ($isRevision): ?>
                    <div style="border-top: 1px solid #DDE3EC; padding-top: 16px; display: flex; justify-content: flex-end;">
                        <button type="button" 
                                onclick="openRevisionModal(<?= $doc['id'] ?>, '<?= e(addslashes($doc['title'])) ?>', '<?= e(addslashes($doc['tracking_number'] ?? $doc['submission_code'] ?? '')) ?>', '<?= e(addslashes($doc['rejection_reason'] ?? '')) ?>', '<?= e(addslashes($doc['rejected_by_name'] ?? 'Kaprodi Teknik Informatika')) ?>')"
                                style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; border-radius: 8px; border: none; background: #0C7D9E; color: #FFFFFF; font-family: var(--font-family); font-size: 16px; font-weight: 700; cursor: pointer; box-shadow: 0px 2px 4px -2px rgba(0, 99, 126, 0.2), 0px 4px 6px -1px rgba(0, 99, 126, 0.2); transition: background 0.15s ease;">
                            <img src="<?= asset('assets/icons/icon_upload_white.svg') ?>" alt="" style="width: 17px; height: 12px;">
                            <span>Unggah Ulang</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- KOLOM KANAN (Right Column: Alur & Progres Pengesahan) -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <div style="background: var(--white); border: 1px solid var(--stroke); border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px rgba(0, 0, 0, 0.25);">
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    
                                        <?php
                        $routeType = $doc['route_type'] ?? 'pejabat';
                        $stepNum = (int)($doc['current_step'] ?? 1);
                        $status = $doc['status'] ?? 'checking_staff';

                        if ($routeType === 'langsung_dosen') {
                            $workflowSteps = [
                                [
                                    'order' => 1,
                                    'name'  => 'Dosen Tujuan',
                                    'sub'   => $doc['target_signer_name'] ?? 'Dosen Pembimbing',
                                    'action_label' => 'Tanda Tangan',
                                    'date'  => in_array($status, ['signed']) ? date('d F Y', strtotime($doc['created_at'])) : null,
                                ],
                                [
                                    'order' => 2,
                                    'name'  => 'Selesai & Terbit',
                                    'sub'   => 'Dokumen resmi siap untuk diunduh',
                                    'date'  => $isSigned ? date('d M, H.i', strtotime($doc['updated_at'] ?? $doc['created_at'])) : null,
                                ],
                            ];
                            $activeOrder = match($status) {
                                'waiting_signature' => 1,
                                'signed'            => 2,
                                default             => 1
                            };
                        } else {
                            $workflowSteps = [
                                [
                                    'order' => 1,
                                    'name'  => 'Diperiksa TU',
                                    'sub'   => $doc['assigned_staff_name'] ?? ('Admin Prodi ' . ($doc['unit_name'] ?? 'Teknik Informatika')),
                                    'action_label' => 'Periksa',
                                    'date'  => in_array($status, ['checking_staff', 'in_verification', 'waiting_signature', 'signed']) ? date('d F Y', strtotime($doc['created_at'])) : null,
                                ],
                                [
                                    'order' => 2,
                                    'name'  => 'Kaprodi',
                                    'sub'   => $doc['unit_name'] ?? 'Teknik Informatika',
                                    'action_label' => 'Verifikasi',
                                    'date'  => in_array($status, ['waiting_signature', 'signed']) ? date('d F Y', strtotime($doc['created_at'] . ' +1 day')) : null,
                                ],
                                [
                                    'order' => 3,
                                    'name'  => 'Kajur',
                                    'sub'   => 'Jurusan Teknik Informatika dan Komputer',
                                    'action_label' => 'Tanda Tangan',
                                    'date'  => ($status === 'signed') ? date('d F Y', strtotime($doc['created_at'] . ' +2 day')) : null,
                                ],
                                [
                                    'order' => 4,
                                    'name'  => 'Selesai & Terbit',
                                    'sub'   => 'Dokumen resmi siap untuk diunduh',
                                    'date'  => $isSigned ? date('d M, H.i', strtotime($doc['updated_at'] ?? $doc['created_at'])) : null,
                                ],
                            ];
                            $activeOrder = match($status) {
                                'checking_staff'    => 1,
                                'in_verification'   => 2,
                                'waiting_signature' => 3,
                                'signed'            => 4,
                                default             => max(1, $stepNum)
                            };
                        }

                        $totalWorkflow = count($workflowSteps);
                    ?>

                    <?php foreach ($workflowSteps as $s): ?>
                        <?php
                            $ord = $s['order'];
                            
                            // Menghitung status langkah secara dinamis
                            if ($isSigned) {
                                if ($ord === $totalWorkflow) {
                                    $stepState = 'completed_final';
                                } else {
                                    $stepState = 'done';
                                }
                            } elseif ($isRevision) {
                                if ($ord < $activeOrder) {
                                    $stepState = 'done';
                                } elseif ($ord === $activeOrder) {
                                    $stepState = 'rejected';
                                } else {
                                    $stepState = 'pending';
                                }
                            } else {
                                // Status Dalam Proses (submitted, checking_staff, in_verification, waiting_signature)
                                if ($ord < $activeOrder) {
                                    $stepState = 'done';
                                } elseif ($ord === $activeOrder) {
                                    $stepState = 'current_active';
                                } else {
                                    $stepState = 'pending';
                                }
                            }
                        ?>

                        <?php if ($stepState === 'completed_final'): ?>
                            <!-- Step Selesai & Terbit Final Box -->
                            <div style="background: rgba(220, 252, 231, 0.4); border: 1px solid #BBF7D0; border-radius: 4px; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 28px; height: 28px; border-radius: 50%; background: #15803D; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700;">✓</div>
                                    <div>
                                        <div style="font-size: 14px; font-weight: 600; color: #15803D;"><?= e($s['name']) ?></div>
                                        <div style="font-size: 12px; color: #5B6B82;"><?= e($s['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="font-size: 12px; color: #15803D; font-weight: 600;">
                                    <?= !empty($s['date']) ? e($s['date']) : 'Selesai' ?>
                                </span>
                            </div>

                        <?php elseif ($stepState === 'rejected'): ?>
                            <!-- Step Ditolak Box -->
                            <div style="background: rgba(255, 237, 213, 0.4); border-left: 4px solid #DC2626; border-radius: 4px; padding: 12px 16px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 4px;">
                                <div style="width: 28px; height: 28px; border-radius: 50%; background: #DC2626; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; margin-top: 2px;">
                                    <img src="<?= asset('assets/icons/icon_step_cross.svg') ?>" alt="Ditolak" style="width: 12px; height: 12px;">
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 4px; flex: 1;">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="font-size: 15px; font-weight: 600; color: #991B1B;"><?= e($s['name']) ?></span>
                                            <span style="padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #FEE2E2; color: #DC2626;">
                                                Ditolak
                                            </span>
                                        </div>
                                        <span style="font-size: 12px; font-weight: 600; color: #991B1B;">
                                            <?= date('d M, H.i', strtotime($doc['rejected_at'] ?? $doc['updated_at'])) ?>
                                        </span>
                                    </div>
                                    <div style="font-size: 13px; color: #5B6B82; font-weight: 500;">
                                        <?= e($s['sub']) ?>
                                    </div>
                                    <div style="font-size: 12px; font-weight: 600; color: #DC2626; margin-top: 2px;">
                                        Ditolak atau perlu perbaikan berkas
                                    </div>
                                </div>
                            </div>

                        <?php elseif ($stepState === 'done'): ?>
                            <!-- Step Done (✓ Selesai) -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #F1F5FA;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 28px; height: 28px; border-radius: 50%; background: var(--primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">✓</div>
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <span style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= e($s['name']) ?></span>
                                            <?php if (!empty($s['action_label']) && $ord > 1): ?>
                                                <span style="padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #E2E8F0; color: #334155;">
                                                    <?= e($s['action_label']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size: 12px; color: #5B6B82;"><?= e($s['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="font-size: 12px; color: #16A34A; font-weight: 600;">
                                    <?= !empty($s['date']) && $isSigned ? e($s['date']) : 'Selesai' ?>
                                </span>
                            </div>

                        <?php elseif ($stepState === 'current_active'): ?>
                            <!-- Step Current Active (Sedang Berjalan) -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #F1F5FA;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 28px; height: 28px; border-radius: 50%; background: #FEF3C7; color: #B45309; border: 2px solid #F59E0B; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">
                                        <?= $ord ?>
                                    </div>
                                    <div>
                                        <div style="font-size: 14px; font-weight: 600; color: #0B1F3A;"><?= e($s['name']) ?></div>
                                        <div style="font-size: 12px; color: #5B6B82;"><?= e($s['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #FEF3C7; color: #B45309;">
                                    <?= ($ord === 2) ? 'Sedang diperiksa' : (($ord === 3) ? 'Menunggu verifikasi' : 'Sedang menunggu TTD') ?>
                                </span>
                            </div>

                        <?php elseif ($stepState === 'current_waiting'): ?>
                            <!-- Step Current Waiting (Antrean Masuk) -->
                            <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #F1F5FA;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 28px; height: 28px; border-radius: 50%; background: #E6F4F8; color: #064559; border: 1px solid #BAE6FD; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700;">
                                        <?= $ord ?>
                                    </div>
                                    <div>
                                        <div style="font-size: 14px; font-weight: 600; color: #064559;"><?= e($s['name']) ?></div>
                                        <div style="font-size: 12px; color: #5B6B82;"><?= e($s['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; background: #E6F4F8; color: #064559;">
                                    Menunggu antrean
                                </span>
                            </div>

                        <?php else: ?>
                            <!-- Step Pending (Menunggu) -->
                            <div style="display: flex; align-items: center; justify-content: space-between; <?= $ord < $totalWorkflow ? 'padding-bottom: 12px; border-bottom: 1px solid #F1F5FA;' : '' ?>">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <div style="width: 28px; height: 28px; border-radius: 50%; background: #F1F5F9; color: #94A3B8; border: 1px solid #CBD5E1; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                                        <?= $ord ?>
                                    </div>
                                    <div>
                                        <div style="font-size: 14px; font-weight: 500; color: #5B6B82;"><?= e($s['name']) ?></div>
                                        <div style="font-size: 12px; color: #8A95A5;"><?= e($s['sub']) ?></div>
                                    </div>
                                </div>
                                <span style="font-size: 12px; color: #94A3B8;">Menunggu</span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>



                </div>
            </div>

            <!-- Card Notifikasi Pemantauan Biru (Figma Node #49:1411) -->
            <div style="background: #E6F4F8; border-radius: 4px; padding: 12px 16px; display: flex; gap: 12px; align-items: flex-start;">
                <img src="<?= asset('assets/icons/icon_info.svg') ?>" alt="" style="width: 16px; height: 16px; margin-top: 2px; filter: invert(34%) sepia(90%) saturate(1000%) hue-rotate(160deg);">
                <div style="display: flex; flex-direction: column; gap: 2px;">
                    <div style="font-family: var(--font-family); font-size: 13px; font-weight: 700; color: #064559;">
                        Notifikasi Pemantauan
                    </div>
                    <div style="font-family: var(--font-family); font-size: 12px; color: #064559; line-height: 1.5;">
                        Anda akan mendapat pemberitahuan melalui sistem saat dokumen berpindah langkah atau memerlukan perbaikan lanjutan.
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Unggah Ulang Berkas Presisi Figma Node #24:2700 -->
<?php include BASE_PATH . '/app/Views/mahasiswa/my-documents/partials/modal-reupload.php'; ?>
