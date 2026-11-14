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
                         style="background: #F5FAFC; border: 2px dashed #9DD3E3; border-radius: 12px; padding: 32px 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 16px; cursor: pointer; transition: all 0.2s ease;">
                        
                        <!-- Cloud Upload Icon (Figma #524:1585) -->
                        <div style="display: flex; align-items: center; justify-content: center;">
                            <svg width="68" height="50" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"></path>
                                <path d="M12 12v9"></path>
                                <path d="m16 16-4-4-4 4"></path>
                            </svg>
                        </div>

                        <div style="display: flex; flex-direction: column; align-items: center; gap: 6px; text-align: center;">
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 15px; color: #334155;">
                                Tarik & lepas berkas PDF di sini, atau <strong style="color: #0C7D9E; text-decoration: underline;">Pilih Berkas</strong>
                            </span>
                            <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; line-height: 18px; color: #5B6B82;">
                                PDF, Word, atau Excel, maksimal 10 MB per berkas, hingga 5 berkas.
                            </span>
                        </div>
                        <input type="file" name="attachments[]" id="file-input-attachments" multiple accept=".pdf,.doc,.docx,.xls,.xlsx" style="display: none;" onchange="handleFileSelect(this)">
                    </div>

                    <!-- Daftar Berkas Terpilih -->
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
    background: #E6F4F8 !important;
}
</style>

<!-- 4. Interactive JavaScript Logic for Form -->
<script>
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
                fileInput.files = dt.files;
                handleFileSelect(fileInput);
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

// Handler Dropzone File Selection
function handleFileSelect(input) {
    const previewList = document.getElementById('file-preview-list');
    previewList.innerHTML = '';
    
    if (!input.files || input.files.length === 0) return;

    Array.from(input.files).forEach((file, index) => {
        const isPdf = file.name.endsWith('.pdf');
        const iconBg = isPdf ? '#FEE2E2' : '#DCFCE7';
        const iconColor = isPdf ? '#DC2626' : '#16A34A';
        const badgeLabel = isPdf ? 'PDF' : (file.name.endsWith('.xlsx') || file.name.endsWith('.xls') ? 'XLS' : 'DOC');
        const fileSizeFormatted = (file.size / 1024).toFixed(0) + ' KB';

        const itemEl = document.createElement('div');
        itemEl.style.cssText = 'background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 4px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center;';
        itemEl.innerHTML = `
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 32px; height: 32px; border-radius: 4px; background: ${iconBg}; color: ${iconColor}; font-family: 'DM Sans', sans-serif; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center;">
                    ${badgeLabel}
                </div>
                <div style="display: flex; flex-direction: column; gap: 2px;">
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 14px; font-weight: 500; color: #0B1F3A;">${file.name}</span>
                    <span style="font-family: 'DM Sans', sans-serif; font-size: 12px; color: #64748B;">${fileSizeFormatted}</span>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()" style="background: transparent; border: none; font-size: 18px; color: #94A3B8; cursor: pointer; padding: 4px 8px;">×</button>
        `;
        previewList.appendChild(itemEl);
    });
}
</script>
