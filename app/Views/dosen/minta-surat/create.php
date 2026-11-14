<?php
/**
 * View Form Pembuatan Permintaan Surat Dosen (Figma #524:1272 & #525:1705)
 *
 * Variables:
 * - $title: string
 * - $user: array user data
 * - $documentTypes: array list jenis dokumen aktif dari master database
 */
?>
<div class="buat-permintaan-container" style="display: flex; flex-direction: column; gap: 24px; margin-bottom: 90px;">

    <!-- 1. Header Page (Figma #524:1466 & #525:2026) -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; flex-direction: column; gap: 4px;">
            <h1 style="font-family: 'DM Sans', sans-serif; font-size: 28px; font-weight: 600; color: #0B1F3A; margin: 0; letter-spacing: -0.01em; line-height: 1.2;">
                Buat permintaan surat
            </h1>
            <p style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82; margin: 4px 0 0 0;">
                Isi data yang dibutuhkan Staff TU agar surat dapat dibuat tanpa bertanya ulang.
            </p>
            <div style="width: 60px; height: 2px; background-color: #FFCC00; margin-top: 8px;"></div>
        </div>

        <!-- Tombol Pengajuan Massal (Figma #525:2026) -->
        <a href="#" style="display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border: 1px solid #0C7D9E; border-radius: 6px; color: #0C7D9E; background: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 600; text-decoration: none; transition: all 0.2s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
            </svg>
            <span>Pengajuan Massal</span>
        </a>
    </div>

    <!-- 2. Form Grid: Kolom Kiri (Form) + Kolom Kanan (Informasi Bantuan) (Figma #524:1477) -->
    <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap;">
        
        <!-- KOLOM KIRI: FORM UTAMA (Figma #524:1478, width: 690px) -->
        <div style="flex: 1 1 640px; max-width: 690px; background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 24px;">
            <form action="<?= base_url('/dosen/minta-surat') ?>" method="POST" enctype="multipart/form-data" id="form-buat-permintaan" style="display: flex; flex-direction: column; gap: 24px; margin: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="directed_to" id="input-directed-to" value="Admin Prodi TI">

                <!-- BAGIAN 1: Surat yang Diminta (Figma #524:1480) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            1
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Surat yang Diminta
                        </h2>
                    </div>

                    <!-- Dropdown Jenis Surat (Figma #524:1485) -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="select-jenis-surat" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Jenis Surat <span style="color: #F43F5E;">*</span>
                        </label>
                        <div style="position: relative;">
                            <select name="document_type_id" id="select-jenis-surat" required 
                                    style="width: 100%; padding: 12px 36px 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; appearance: none; -webkit-appearance: none; cursor: pointer; transition: border-color 0.2s ease;">
                                <option value="" disabled selected>Pilih jenis surat...</option>
                                <?php if (!empty($documentTypes)): ?>
                                    <?php foreach ($documentTypes as $dt): ?>
                                        <option value="<?= e($dt['id']) ?>" data-name="<?= e($dt['name']) ?>" data-category="<?= e($dt['category'] ?? 'Internal') ?>">
                                            <?= e($dt['name']) ?> (<?= ucfirst(e($dt['category'] ?? 'Internal')) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="1">Surat Pengantar Penelitian (Internal)</option>
                                    <option value="2">Surat Tugas Kegiatan (Internal)</option>
                                    <option value="3">Surat Izin Observasi / Kunjungan (Eksternal)</option>
                                    <option value="4">Surat Rekomendasi Mahasiswa (Internal)</option>
                                <?php endif; ?>
                                <option value="lainnya">Lainnya (Tulis Sendiri)</option>
                            </select>
                            <svg width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                <path d="M1 1.5L6 6.5L11 1.5" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #6F787E;">
                            Pilih dari daftar atau Lainnya untuk menulis sendiri.
                        </span>
                    </div>

                    <!-- Input Dinamis Nama Surat Kustom (Muncul Saat Opsi 'Lainnya' Dipilih, Figma #525:2057) -->
                    <div id="container-nama-surat-kustom" style="display: none; flex-direction: column; gap: 8px; margin-top: 4px;">
                        <label for="input-nama-surat-kustom" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Nama Surat <span style="color: #F43F5E;">*</span>
                        </label>
                        <input type="text" name="nama_surat_kustom" id="input-nama-surat-kustom" placeholder="Contoh: Surat Pengantar Magang" 
                               style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none;">
                        
                        <!-- Info Alert Box (Figma #525:2064) -->
                        <div style="background: #E6F4F8; border: 1px solid #BAE6FD; border-radius: 8px; padding: 12px 16px; display: flex; align-items: center; gap: 10px; margin-top: 4px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #064559; line-height: 1.4;">
                                Staff TU akan menentukan format dan alur penandatanganan.
                            </span>
                        </div>
                    </div>

                    <!-- Input Tujuan Surat (Figma #524:1497) -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="input-target-recipient" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Tujuan Surat <span style="color: #F43F5E;">*</span>
                        </label>
                        <input type="text" name="target_recipient" id="input-target-recipient" required placeholder="Contoh: PT Telekomunikasi Indonesia / Panitia ICETAS 2026" 
                               style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; transition: border-color 0.2s ease;">
                    </div>

                    <!-- Input Perihal / Keperluan (Figma #524:1503) -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="textarea-purpose" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Perihal / Keperluan <span style="color: #F43F5E;">*</span>
                        </label>
                        <textarea name="purpose" id="textarea-purpose" required rows="3" placeholder="Contoh: Pengantar observasi penelitian dosen untuk 20 SMK mitra." 
                                  style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; resize: vertical; line-height: 1.4; transition: border-color 0.2s ease;"></textarea>
                    </div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 2: Waktu (Figma #524:1510) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            2
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Waktu
                        </h2>
                    </div>

                    <!-- 2 Kolom Tanggal (Figma #524:1516) -->
                    <div style="display: flex; gap: 18px; align-items: flex-start; flex-wrap: wrap;">
                        <!-- Tanggal Kegiatan -->
                        <div style="flex: 1 1 240px; display: flex; flex-direction: column; gap: 8px;">
                            <label for="input-activity-date" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                                Tanggal Kegiatan <span style="color: #F43F5E;">*</span>
                            </label>
                            <input type="date" name="activity_date" id="input-activity-date" required 
                                   style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none;">
                        </div>

                        <!-- Dibutuhkan Paling Lambat -->
                        <div style="flex: 1 1 240px; display: flex; flex-direction: column; gap: 8px;">
                            <label for="input-needed-by" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                                Dibutuhkan Paling Lambat <span style="color: #F43F5E;">*</span>
                            </label>
                            <input type="date" name="needed_by" id="input-needed-by" required 
                                   style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none;">
                        </div>
                    </div>
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #6F787E;">
                        Surat memerlukan waktu pemeriksaan dan tanda tangan.
                    </span>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 3: Penanganan (Figma #524:1535) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            3
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Penanganan
                        </h2>
                    </div>

                    <!-- 2 Radio Box Cards: Admin Prodi TI vs Admin Jurusan (Figma #524:1541) -->
                    <div style="display: flex; gap: 12px; align-items: stretch; flex-wrap: wrap;">
                        <!-- Card 1: Admin Prodi TI (Default Selected) -->
                        <div id="card-admin-prodi" onclick="selectUnitHandler('Admin Prodi TI')" 
                             style="flex: 1 1 240px; padding: 16px; border: 2px solid #0C7D9E; background: #F0F9FB; border-radius: 4px; cursor: pointer; display: flex; flex-direction: column; gap: 16px; transition: all 0.2s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #CCFBF1; display: flex; align-items: center; justify-content: center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0D9488" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                </div>
                                <div id="radio-indicator-prodi" style="width: 16px; height: 16px; border-radius: 9999px; background: #FFFFFF; border: 4px solid #0C7D9E; box-sizing: border-box;"></div>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0F172A;">
                                    Admin Prodi TI
                                </span>
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B;">
                                    Surat dosen Prodi Anda.
                                </span>
                            </div>
                        </div>

                        <!-- Card 2: Admin Jurusan (Unselected) -->
                        <div id="card-admin-jurusan" onclick="selectUnitHandler('Admin Jurusan')" 
                             style="flex: 1 1 240px; padding: 16px; border: 1px solid #E2E8F0; background: #FFFFFF; border-radius: 4px; cursor: pointer; display: flex; flex-direction: column; gap: 16px; transition: all 0.2s ease;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <div style="width: 36px; height: 36px; border-radius: 8px; background: #F1F5F9; display: flex; align-items: center; justify-content: center;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                                        <path d="M9 22v-4h6v4"></path>
                                        <path d="M8 6h.01"></path>
                                        <path d="M16 6h.01"></path>
                                        <path d="M12 6h.01"></path>
                                        <path d="M12 10h.01"></path>
                                        <path d="M12 14h.01"></path>
                                        <path d="M16 10h.01"></path>
                                        <path d="M16 14h.01"></path>
                                        <path d="M8 10h.01"></path>
                                        <path d="M8 14h.01"></path>
                                    </svg>
                                </div>
                                <div id="radio-indicator-jurusan" style="width: 16px; height: 16px; border-radius: 9999px; background: #FFFFFF; border: 1px solid #CBD5E1; box-sizing: border-box;"></div>
                            </div>
                            <div style="display: flex; flex-direction: column; gap: 4px;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0F172A;">
                                    Admin Jurusan
                                </span>
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #64748B;">
                                    Surat tingkat jurusan.
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Usulan Penandatangan (Figma #524:1565) -->
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <label for="select-signer-role" style="font-family: 'Plus Jakarta Sans', sans-serif; font-size: 14px; font-weight: 600; color: #334155; line-height: 20px;">
                            Usulan Penandatangan <span style="color: #F43F5E;">*</span>
                        </label>
                        <div style="position: relative;">
                            <select name="signer_role" id="select-signer-role" 
                                    style="width: 100%; padding: 12px 36px 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; appearance: none; -webkit-appearance: none; cursor: pointer;">
                                <option value="Biar Staff TU yang menentukan" selected>Biar Staff TU yang menentukan</option>
                                <option value="Kajur">Ketua Jurusan (Kajur)</option>
                                <option value="Sekjur">Sekretaris Jurusan (Sekjur)</option>
                                <option value="Kaprodi">Ketua Program Studi (Kaprodi)</option>
                            </select>
                            <svg width="12" height="8" viewBox="0 0 12 8" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); pointer-events: none;">
                                <path d="M1 1.5L6 6.5L11 1.5" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #6F787E;">
                            Staff TU menentukan alur sesuai jenis surat.
                        </span>
                    </div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 4: Lampiran (Figma #524:1576) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            4
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Lampiran
                        </h2>
                    </div>

                    <!-- Dropzone (Figma #524:1582) -->
                    <div id="dropzone-box" onclick="document.getElementById('file-input-attachments').click()" 
                         style="background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 12px; padding: 32px 20px; min-height: 189px; box-sizing: border-box; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 20px; cursor: pointer; transition: all 0.2s ease;">
                        
                        <!-- Authentic Cloud Upload Icon (Figma #524:1585) -->
                        <div style="display: flex; align-items: center; justify-content: center;">
                            <svg width="77" height="56" viewBox="0 0 77 56" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M19.25 56C13.9417 56 9.40625 54.1625 5.64375 50.4875C1.88125 46.8125 0 42.3208 0 37.0125C0 32.4625 1.37083 28.4083 4.1125 24.85C6.85417 21.2917 10.4417 19.0167 14.875 18.025C16.3333 12.6583 19.25 8.3125 23.625 4.9875C28 1.6625 32.9583 0 38.5 0C45.325 0 51.1146 2.37708 55.8687 7.13125C60.6229 11.8854 63 17.675 63 24.5C67.025 24.9667 70.3646 26.7021 73.0188 29.7062C75.6729 32.7104 77 36.225 77 40.25C77 44.625 75.4688 48.3438 72.4062 51.4062C69.3438 54.4688 65.625 56 61.25 56H42C40.075 56 38.4271 55.3146 37.0563 53.9437C35.6854 52.5729 35 50.925 35 49V30.975L29.4 36.4L24.5 31.5L38.5 17.5L52.5 31.5L47.6 36.4L42 30.975V49H61.25C63.7 49 65.7708 48.1542 67.4625 46.4625C69.1542 44.7708 70 42.7 70 40.25C70 37.8 69.1542 35.7292 67.4625 34.0375C65.7708 32.3458 63.7 31.5 61.25 31.5H56V24.5C56 19.6583 54.2938 15.5312 50.8812 12.1188C47.4688 8.70625 43.3417 7 38.5 7C33.6583 7 29.5312 8.70625 26.1187 12.1188C22.7062 15.5312 21 19.6583 21 24.5H19.25C15.8667 24.5 12.9792 25.6958 10.5875 28.0875C8.19583 30.4792 7 33.3667 7 36.75C7 40.1333 8.19583 43.0208 10.5875 45.4125C12.9792 47.8042 15.8667 49 19.25 49H28V56H19.25Z" fill="#0C7D9E"/>
                            </svg>
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;">
                            <div style="display: flex; align-items: center; justify-content: center; gap: 4px; flex-wrap: wrap;">
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; color: #0B1F3A; line-height: 21px;">
                                    Tarik & lepas berkas PDF di sini, atau
                                </span>
                                <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0C7D9E; line-height: 21px; text-decoration: underline;">
                                    Pilih Berkas
                                </span>
                            </div>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 400; color: #5B6B82; line-height: 18px;">
                                PDF, Word, atau Excel, maksimal 10 MB per berkas, hingga 5 berkas.
                            </span>
                        </div>
                        <input type="file" name="attachments[]" id="file-input-attachments" multiple accept=".pdf,.doc,.docx,.xls,.xlsx" style="display: none;" onchange="handleFileSelect(this)">
                    </div>

                    <!-- Notifikasi Peringatan Validasi Klien (Maks 10MB, Format, Maks 5 Berkas) -->
                    <div id="dropzone-error-container" style="display: none; padding: 12px 16px; background: #FEF2F2; border: 1px solid #FECACA; border-radius: 6px; color: #DC2626; font-family: 'DM Sans', sans-serif; font-size: 13px; align-items: center; gap: 10px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                        <span id="dropzone-error-message" style="flex: 1;"></span>
                        <button type="button" onclick="this.parentElement.style.display='none'" style="background: none; border: none; font-size: 18px; color: #DC2626; cursor: pointer; padding: 0 4px;">&times;</button>
                    </div>

                    <!-- Daftar Berkas Terpilih (Figma #524:1591 & #524:1603) -->
                    <div id="file-preview-list" style="display: flex; flex-direction: column; gap: 8px;"></div>
                </div>

                <div style="height: 1px; background: #F1F5F9;"></div>

                <!-- BAGIAN 5: Catatan (Opsional) (Figma #524:1615) -->
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <!-- Section Header -->
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 32px; height: 32px; background-color: #0C7D9E; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; flex-shrink: 0;">
                            5
                        </div>
                        <h2 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                            Catatan <span style="font-weight: 400; color: #64748B;">(Opsional)</span>
                        </h2>
                    </div>

                    <textarea name="requester_note" id="textarea-requester-note" rows="3" placeholder="Contoh: surat atas nama jurusan, daftar peserta menyusul." 
                              style="width: 100%; box-sizing: border-box; padding: 12px 16px; border: 1px solid #DDE3EC; border-radius: 4px; font-family: 'DM Sans', sans-serif; font-size: 15px; color: #0B1F3A; background: #FFFFFF; outline: none; resize: vertical; line-height: 1.4;"></textarea>
                </div>

            </form>
        </div>

        <!-- KOLOM KANAN: INFORMASI BANTUAN (Figma #524:1623, width: 340px) -->
        <div style="flex: 1 1 320px; max-width: 360px; display: flex; flex-direction: column; gap: 16px;">
            
            <!-- CARD A: Alur Permintaan (Figma #530:3720) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 20px;">
                <h3 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 700; color: #064559; margin: 0;">
                    Alur Permintaan
                </h3>

                <!-- Vertical Steps -->
                <div style="display: flex; flex-direction: column; width: 100%;">
                    
                    <!-- Step 1: Diajukan -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #0C7D9E; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #0C7D9E; flex-shrink: 0;">
                                1
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Diajukan
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                <?= e($user['name'] ?? 'Ir. Hendra Wijaya, M.T.') ?> - (Anda)
                            </span>
                        </div>
                    </div>

                    <!-- Step 2: Diperiksa TU -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #DDE3EC; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                2
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Diperiksa TU
                            </span>
                            <span id="label-alur-admin" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                Admin Prodi Teknik Informatika
                            </span>
                        </div>
                    </div>

                    <!-- Step 3: Surat Diajukan -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #DDE3EC; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                3
                            </div>
                            <div style="width: 2px; height: 50px; background: #DDE3EC;"></div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Surat Diajukan
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                Ditandatangani pejabat bila diperlukan
                            </span>
                        </div>
                    </div>

                    <!-- Step 4: Terkirim ke Anda -->
                    <div style="display: flex; gap: 15px;">
                        <div style="display: flex; flex-direction: column; align-items: center;">
                            <div style="width: 40px; height: 40px; border-radius: 9999px; background: #FFFFFF; border: 2px solid #CBD5E1; display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #94A3B8; flex-shrink: 0;">
                                4
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px; padding-top: 4px;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 700; color: #0B1F3A;">
                                Terkirim ke Anda
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #5B6B82;">
                                Dokumen dapat diunduh.
                            </span>
                        </div>
                    </div>

                </div>
            </div>

            <!-- CARD B: Tips Administrasi (Figma #524:1660) -->
            <div style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 24px; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); display: flex; flex-direction: column; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 8px;">
                    <svg width="18" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="9" y1="18" x2="15" y2="18"></line>
                        <line x1="10" y1="22" x2="14" y2="22"></line>
                        <path d="M15.09 14c.18-.98.65-1.74 1.41-2.5A4.65 4.65 0 0 0 18 8 6 6 0 0 0 6 8c0 1 .23 2.23 1.5 3.5A4.61 4.61 0 0 1 8.91 14"></path>
                    </svg>
                    <h3 style="font-family: 'DM Sans', sans-serif; font-size: 20px; font-weight: 600; color: #064559; margin: 0;">
                        Tips
                    </h3>
                </div>

                <div style="display: flex; flex-direction: column; gap: 14px;">
                    <!-- Point 1 -->
                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                        <div style="width: 18px; height: 18px; border-radius: 9999px; background: #16A34A; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                            <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 4L3.8 6.8L9 1.2" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #334155; line-height: 1.4;">
                            Lampirkan undangan atau surat dari pihak tujuan untuk mempercepat verifikasi.
                        </span>
                    </div>

                    <!-- Point 2 -->
                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                        <div style="width: 18px; height: 18px; border-radius: 9999px; background: #16A34A; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                            <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 4L3.8 6.8L9 1.2" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #334155; line-height: 1.4;">
                            Cantumkan tanggal kegiatan dan tujuan surat dengan jelas agar draft penomoran akurat.
                        </span>
                    </div>

                    <!-- Point 3 -->
                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                        <div style="width: 18px; height: 18px; border-radius: 9999px; background: #16A34A; display: flex; align-items: center; justify-content: center; flex-shrink: 0; margin-top: 1px;">
                            <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M1 4L3.8 6.8L9 1.2" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #334155; line-height: 1.4;">
                            Surat yang membutuhkan tanda tangan Direktur atau Wadir diproses melalui aplikasi Srikandi.
                        </span>
                    </div>
                </div>

                <div style="border-top: 1px solid #DDE3EC; padding-top: 16px; display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; color: #6F787E;">
                        Butuh panduan teknis?
                    </span>
                    <a href="#" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #00637E; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
                        <span>Buku Pedoman</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="7" y1="17" x2="17" y2="7"></line>
                            <polyline points="7 7 17 7 17 17"></polyline>
                        </svg>
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- 3. STICKY BOTTOM ACTION FOOTER BAR (Figma #524:1689 & #525:2010) -->
<div id="sticky-footer-bar" 
     style="position: fixed; bottom: 0; left: 266px; right: 0; background: #FFFFFF; border-top: 1px solid #DDE3EC; box-shadow: 0px -4px 16px 0px rgba(4, 48, 62, 0.06); padding: 18px 36px; display: flex; justify-content: space-between; align-items: center; z-index: 100;">
    
    <!-- Sisi Kiri: Pesan Info Pengiriman (Figma #524:1690) -->
    <div style="display: flex; align-items: center; gap: 10px;">
        <div style="width: 28px; height: 28px; border-radius: 9999px; background: #E6F4F8; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
        </div>
        <span id="sticky-info-text" style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 400; color: #064559;">
            Permintaan dikirim ke Admin Prodi Teknik Informatika.
        </span>
    </div>

    <!-- Sisi Kanan: Tombol Batal & Kirim Permintaan (Figma #524:1696) -->
    <div style="display: flex; align-items: center; gap: 12px;">
        <!-- Tombol Batal -->
        <a href="<?= base_url('/dosen/minta-surat') ?>" 
           style="display: inline-flex; align-items: center; justify-content: center; height: 44px; padding: 0 24px; border: 1px solid #0C7D9E; border-radius: 8px; color: #0C7D9E; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 500; text-decoration: none; background: transparent; transition: all 0.2s ease;">
            Batal
        </a>

        <!-- Tombol Kirim Permintaan -->
        <button type="submit" form="form-buat-permintaan" id="btn-kirim-permintaan" 
                style="display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 28px; background-color: #0C7D9E; border: none; border-radius: 8px; color: #FFFFFF; font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600; cursor: pointer; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.05); transition: background-color 0.2s ease;">
            <span>Kirim Permintaan</span>
            <svg width="15" height="13" viewBox="0 0 15 13" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M1.5 11.5L13.5 6.5L1.5 1.5V5.38889L10.0714 6.5L1.5 7.61111V11.5Z" fill="white" stroke="white" stroke-width="0.5" stroke-linejoin="round"/>
            </svg>
        </button>
    </div>
</div>

<style>
@media (max-width: 1024px) {
    #sticky-footer-bar {
        left: 0 !important;
        padding: 14px 20px !important;
    }
}
.drag-over {
    border-color: #0C7D9E !important;
    border-style: solid !important;
    background: #EBF5F8 !important;
}
.btn-remove-attachment:hover {
    background-color: #FEE2E2 !important;
}
.btn-remove-attachment:hover path {
    fill: #DC2626 !important;
}
</style>

<!-- 4. Interactive JavaScript Logic for Form & Multi-Attachment Dropzone -->
<script>
// State penyimpan berkas lampiran
let stagedFiles = [];

document.addEventListener('DOMContentLoaded', function() {
    const selectJenisSurat = document.getElementById('select-jenis-surat');
    const containerNamaKustom = document.getElementById('container-nama-surat-kustom');
    const inputNamaKustom = document.getElementById('input-nama-surat-kustom');
    const dropzone = document.getElementById('dropzone-box');
    const fileInput = document.getElementById('file-input-attachments');

    // Handler Opsi "Lainnya (Tulis Sendiri)"
    selectJenisSurat.addEventListener('change', function() {
        if (this.value === 'lainnya') {
            containerNamaKustom.style.display = 'flex';
            inputNamaKustom.setAttribute('required', 'required');
            inputNamaKustom.focus();
        } else {
            containerNamaKustom.style.display = 'none';
            inputNamaKustom.removeAttribute('required');
        }
    });

    // Drag and drop event listeners
    if (dropzone && fileInput) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('drag-over');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, function(e) {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('drag-over');
            }, false);
        });

        dropzone.addEventListener('drop', function(e) {
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length) {
                handleIncomingFiles(dt.files);
            }
        });
    }

    // Responsif Sticky Footer terhadap Sidebar collapse (jika ada)
    window.addEventListener('resize', updateStickyFooterLeft);
    function updateStickyFooterLeft() {
        const sidebar = document.querySelector('.sidebar-dosen-container');
        const footer = document.getElementById('sticky-footer-bar');
        if (sidebar && footer) {
            const width = sidebar.offsetWidth;
            footer.style.left = width + 'px';
        }
    }
    updateStickyFooterLeft();
});

// Handler Interaktif Pemilihan Unit Penanganan
function selectUnitHandler(unit) {
    const inputDirectedTo = document.getElementById('input-directed-to');
    const cardProdi = document.getElementById('card-admin-prodi');
    const cardJurusan = document.getElementById('card-admin-jurusan');
    const radioProdi = document.getElementById('radio-indicator-prodi');
    const radioJurusan = document.getElementById('radio-indicator-jurusan');
    const stickyInfoText = document.getElementById('sticky-info-text');
    const labelAlurAdmin = document.getElementById('label-alur-admin');

    inputDirectedTo.value = unit;

    if (unit === 'Admin Prodi TI') {
        // Card Prodi Active
        cardProdi.style.border = '2px solid #0C7D9E';
        cardProdi.style.background = '#F0F9FB';
        radioProdi.style.border = '4px solid #0C7D9E';

        // Card Jurusan Inactive
        cardJurusan.style.border = '1px solid #E2E8F0';
        cardJurusan.style.background = '#FFFFFF';
        radioJurusan.style.border = '1px solid #CBD5E1';

        stickyInfoText.textContent = 'Permintaan dikirim ke Admin Prodi Teknik Informatika.';
        if (labelAlurAdmin) labelAlurAdmin.textContent = 'Admin Prodi Teknik Informatika';
    } else {
        // Card Jurusan Active
        cardJurusan.style.border = '2px solid #0C7D9E';
        cardJurusan.style.background = '#F0F9FB';
        radioJurusan.style.border = '4px solid #0C7D9E';

        // Card Prodi Inactive
        cardProdi.style.border = '1px solid #E2E8F0';
        cardProdi.style.background = '#FFFFFF';
        radioProdi.style.border = '1px solid #CBD5E1';

        stickyInfoText.textContent = 'Permintaan dikirim ke Admin Jurusan TIK.';
        if (labelAlurAdmin) labelAlurAdmin.textContent = 'Admin Jurusan TIK';
    }
}

// Handler Dropzone File Input
function handleFileSelect(input) {
    if (input.files && input.files.length > 0) {
        handleIncomingFiles(input.files);
        // Reset file input agar event change bisa dipicu lagi dengan file yang sama jika dihapus lalu dipilih ulang
        input.value = '';
    }
}

// Validasi & Sinkronisasi File Masuk (Ticket 04)
function handleIncomingFiles(fileList) {
    const errorContainer = document.getElementById('dropzone-error-container');
    const errorMessage = document.getElementById('dropzone-error-message');
    const maxFiles = 5;
    const maxFileSize = 10 * 1024 * 1024; // 10 MB
    const allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
    let errorText = null;

    Array.from(fileList).forEach(file => {
        if (stagedFiles.length >= maxFiles) {
            errorText = `Maksimal ${maxFiles} berkas lampiran yang diperbolehkan.`;
            return;
        }

        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            errorText = `Format berkas "${file.name}" tidak didukung. Hanya PDF, Word, atau Excel yang diperbolehkan.`;
            return;
        }

        if (file.size > maxFileSize) {
            const formatted = formatFileSize(file.size);
            errorText = `Ukuran berkas "${file.name}" (${formatted}) melebihi batas 10 MB.`;
            return;
        }

        // Cek duplikasi
        const isDuplicate = stagedFiles.some(f => f.name === file.name && f.size === file.size);
        if (!isDuplicate) {
            stagedFiles.push(file);
        }
    });

    if (errorText) {
        errorMessage.textContent = errorText;
        errorContainer.style.display = 'flex';
    } else {
        errorContainer.style.display = 'none';
    }

    syncInputAndRender();
}

// Hapus berkas dari daftar terpilih
function removeAttachment(index) {
    stagedFiles.splice(index, 1);
    const errorContainer = document.getElementById('dropzone-error-container');
    if (stagedFiles.length < 5 && errorContainer) {
        errorContainer.style.display = 'none';
    }
    syncInputAndRender();
}

// Sinkronisasi ke input[type=file] via DataTransfer dan render HTML card (Figma #524:1591 & #524:1603)
function syncInputAndRender() {
    const fileInput = document.getElementById('file-input-attachments');
    const previewList = document.getElementById('file-preview-list');

    // Update input files menggunakan DataTransfer
    try {
        const dt = new DataTransfer();
        stagedFiles.forEach(file => dt.items.add(file));
        fileInput.files = dt.files;
    } catch (err) {
        // Fallback for older browsers
    }

    previewList.innerHTML = '';

    stagedFiles.forEach((file, index) => {
        const ext = file.name.split('.').pop().toLowerCase();
        const isPdf = ext === 'pdf';
        const isExcel = ext === 'xlsx' || ext === 'xls';
        const isWord = ext === 'docx' || ext === 'doc';

        let badgeBg = '#FEE2E2';
        let badgeRadius = '8px';
        let iconSvg = '';

        if (isPdf) {
            badgeBg = '#FEE2E2';
            badgeRadius = '8px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 10.5H8V8.5H9C9.28333 8.5 9.52083 8.40417 9.7125 8.2125C9.90417 8.02083 10 7.78333 10 7.5V6.5C10 6.21667 9.90417 5.97917 9.7125 5.7875C9.52083 5.59583 9.28333 5.5 9 5.5H7V10.5M8 7.5V6.5H9V7.5H8M11 10.5H13C13.2833 10.5 13.5208 10.4042 13.7125 10.2125C13.9042 10.0208 14 9.78333 14 9.5V6.5C14 6.21667 13.9042 5.97917 13.7125 5.7875C13.5208 5.59583 13.2833 5.5 13 5.5H11V10.5M12 9.5V6.5H13V9.5H12M15 10.5H16V8.5H17V7.5H16V6.5H17V5.5H15V10.5M6 16C5.45 16 4.97917 15.8042 4.5875 15.4125C4.19583 15.0208 4 14.55 4 14V2C4 1.45 4.19583 0.979167 4.5875 0.5875C4.97917 0.195833 5.45 0 6 0H18C18.55 0 19.0208 0.195833 19.4125 0.5875C19.8042 0.979167 20 1.45 20 2V14C20 14.55 19.8042 15.0208 19.4125 15.4125C19.0208 15.8042 18.55 16 18 16H6M6 14H18V2H6V14M2 20C1.45 20 0.979167 19.8042 0.5875 19.4125C0.195833 19.0208 0 18.55 0 18V4H2V18H16V20H2" fill="#DC2626"/>
                </svg>
            `;
        } else if (isExcel) {
            badgeBg = '#ECFDF5';
            badgeRadius = '4px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M0 5.55556V2.22222C0 1.61111 0.217593 1.08796 0.652778 0.652778C1.08796 0.217593 1.61111 0 2.22222 0H17.7778C18.3889 0 18.912 0.217593 19.3472 0.652778C19.7824 1.08796 20 1.61111 20 2.22222V5.55556H0ZM2.22222 20C1.61111 20 1.08796 19.7824 0.652778 19.3472C0.217593 18.912 0 18.3889 0 17.7778V7.77778H5V20H2.22222ZM15 20V7.77778H20V17.7778C20 18.3889 19.7824 18.912 19.3472 19.3472C18.912 19.7824 18.3889 20 17.7778 20H15ZM7.22222 20V7.77778H12.7778V20H7.22222Z" fill="#00692E"/>
                </svg>
            `;
        } else {
            badgeBg = '#EFF6FF';
            badgeRadius = '4px';
            iconSvg = `
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
            `;
        }

        const itemEl = document.createElement('div');
        itemEl.className = 'file-preview-item';
        itemEl.style.cssText = 'background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0px 1px 2px 0px rgba(0, 0, 0, 0.02); transition: all 0.2s ease;';
        
        itemEl.innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 40px; height: 40px; border-radius: ${badgeRadius}; background: ${badgeBg}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                    ${iconSvg}
                </div>
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 700; color: #0B1F3A; word-break: break-all;">
                        ${escapeHtml(file.name)}
                    </span>
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; font-weight: 400; color: #5B6B82;">
                        ${formatFileSize(file.size)}
                    </span>
                </div>
            </div>
            <button type="button" class="btn-remove-attachment" onclick="removeAttachment(${index})" title="Hapus berkas" 
                    style="background: transparent; border: none; padding: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; border-radius: 4px; transition: all 0.2s ease;">
                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.1 11L0 9.9L4.4 5.5L0 1.1L1.1 0L5.5 4.4L9.9 0L11 1.1L6.6 5.5L11 9.9L9.9 11L5.5 6.6L1.1 11V11" fill="#5B6B82"/>
                </svg>
            </button>
        `;
        previewList.appendChild(itemEl);
    });
}

// Format ukuran berkas (KB / MB)
function formatFileSize(bytes) {
    if (!bytes || bytes === 0) return '0 KB';
    if (bytes < 1024 * 1024) {
        return (bytes / 1024).toFixed(0) + ' KB';
    }
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}
</script>
