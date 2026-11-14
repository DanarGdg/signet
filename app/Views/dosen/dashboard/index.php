<div style="display: flex; flex-direction: column; gap: 24px;">
    <!-- Welcome Header Figma #475:2 -->
    <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; padding: 28px 32px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
        <h1 style="font-size: 28px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0; letter-spacing: -0.01em;">
            Selamat datang, <?= e($user['name'] ?? 'Bapak/Ibu Dosen') ?>
        </h1>
        <p style="font-size: 14px; color: #5B6B82; margin: 0;">
            Kelola pengesahan dokumen akademik, ajukan surat kedinasan, dan pantau rekam jejak tanda tangan Anda.
        </p>
        <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 14px;"></div>
    </div>

    <!-- Quick Action Cards (Figma Dosen #475:2) -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
        <!-- Card 1: Perlu Tindakan -->
        <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; gap: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; color: #0C7D9E;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <span style="background: #FEF3C7; color: #92400E; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 9999px;">
                        Tindakan
                    </span>
                </div>
                <h3 style="font-size: 18px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0;">Perlu Tindakan</h3>
                <p style="font-size: 14px; color: #5B6B82; margin: 0; line-height: 1.5;">
                    Periksa dan tandatangani dokumen mahasiswa atau rekan dosen yang membutuhkan persetujuan Anda.
                </p>
            </div>
            <a href="<?= base_url('/dosen/action/sign') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #0C7D9E; font-weight: 600; font-size: 14px; text-decoration: none;">
                <span>Buka Dokumen Menunggu</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

        <!-- Card 2: Minta Surat -->
        <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; gap: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: #ECFDF5; display: flex; align-items: center; justify-content: center; color: #059669;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="12" y1="18" x2="12" y2="12"></line>
                            <line x1="9" y1="15" x2="15" y2="15"></line>
                        </svg>
                    </div>
                    <span style="background: #E0F2FE; color: #0369A1; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 9999px;">
                        Tata Usaha
                    </span>
                </div>
                <h3 style="font-size: 18px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0;">Minta Surat</h3>
                <p style="font-size: 14px; color: #5B6B82; margin: 0; line-height: 1.5;">
                    Ajukan permohonan pembuatan surat dinas, pengantar penelitian, atau tugas kepada Staff TU.
                </p>
            </div>
            <a href="<?= base_url('/dosen/minta-surat') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #0C7D9E; font-weight: 600; font-size: 14px; text-decoration: none;">
                <span>Kelola Permintaan Surat</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

        <!-- Card 3: Riwayat -->
        <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; padding: 24px; display: flex; flex-direction: column; justify-content: space-between; gap: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div>
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <div style="width: 44px; height: 44px; border-radius: 8px; background: #F1F5F9; display: flex; align-items: center; justify-content: center; color: #334155;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 14 14"></polyline>
                            <path d="M3.05 11a9 9 0 1 1 .5 4m-.5 5v-5h5"></path>
                        </svg>
                    </div>
                    <span style="background: #F1F5F9; color: #475569; font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 9999px;">
                        Arsip
                    </span>
                </div>
                <h3 style="font-size: 18px; font-weight: 600; color: #0B1F3A; margin: 0 0 6px 0;">Riwayat Dokumen</h3>
                <p style="font-size: 14px; color: #5B6B82; margin: 0; line-height: 1.5;">
                    Lihat catatan audit lengkap seluruh dokumen yang pernah Anda tandatangani atau setujui.
                </p>
            </div>
            <a href="<?= base_url('/dosen/riwayat') ?>" style="display: inline-flex; align-items: center; gap: 8px; color: #0C7D9E; font-weight: 600; font-size: 14px; text-decoration: none;">
                <span>Lihat Arsip Riwayat</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</div>
