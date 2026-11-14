# 06: Halaman Detail Permintaan Surat & Pelacak Alur Vertikal

**What to build:**
Membangun halaman rincian status permohonan surat dosen pada rute `/dosen/minta-surat/{id}` sesuai variasi desain Figma (`#528:3209`, `#533:3941`, `#534:4342`, dan `#535:4851`). Halaman ini menyajikan informasi menyeluruh mengenai permohonan yang diajukan dosen, pelacak kemajuan vertikal (*Vertical Stepper*), daftar berkas lampiran awal, serta kotak pratinjau dan pengunduhan berkas surat resmi bertanda tangan yang dikirimkan oleh Staff TU.

**Blocked by:**
05: Logika Pengiriman Permintaan, Modal Konfirmasi, & Sinkronisasi Antrean Staff TU

**Status:** ready-for-agent

## Context & User Value
Setelah mengajukan surat, dosen ingin mengetahui apakah suratnya sedang diproses oleh staf tertentu, apakah membutuhkan revisi informasi, atau sudah selesai ditandatangani oleh pimpinan. Jika sudah selesai, dosen harus dapat langsung mengunduh berkas surat resmi tanpa perlu datang secara fisik ke kantor tata usaha.

## Detailed Scope & UI Specifications
1. **Header & Status Banner**:
   - Breadcrumb navigasi: `Permintaan Surat > [PMT-2026-XXXX]`.
   - Banner status di bagian atas:
     - Status `baru`: Banner biru muda *"Menunggu Penugasan Staff TU"*.
     - Status `diproses`: Banner kuning *"Sedang Ditindaklanjuti oleh [Nama Staff TU]"*.
     - Status `menunggu_info`: Banner oranye peringatan *"Memerlukan Konfirmasi / Tambahan Informasi"*.
     - Status `selesai`: Banner hijau tua *"Surat Telah Selesai & Siap Diunduh"*.
     - Status `dialihkan` / `ditolak`: Banner merah *"Permintaan Dialihkan / Ditolak"*.
2. **Komponen Pelacak Kemajuan Vertikal (*Vertical Stepper*, Figma `#530:3720`)**:
   - Step 1: **Diajukan**: Menampilkan tanggal & jam diajukan oleh dosen.
   - Step 2: **Diperiksa TU**: Menampilkan nama staf TU yang ditugaskan (misal: "Nadia Putri - Admin Prodi TI").
   - Step 3: **Surat Diajukan**: Keterangan proses penandatanganan pejabat (apakah memerlukan TTE pimpinan atau dikirim langsung).
   - Step 4: **Terkirim ke Anda**: Keterangan tanggal dan waktu surat siap diunduh.
3. **Kartu Rincian Permintaan**:
   - Jenis Surat, Kategori, Perihal, Tanggal Kegiatan, Tanggal Dibutuhkan.
   - Ditujukan Ke, Usulan Penandatangan, Catatan Tambahan.
   - Daftar Berkas Lampiran Awal dosen dengan tombol pratinjau / unduh.
4. **Area Hasil Surat Selesai (Figma Frame `#533:3941` & `#534:4342`)**:
   - Muncul saat `status = 'selesai'`:
     - Kartu khusus latar hijau/biru sangat lembut.
     - Nama Berkas Surat Resmi (misal: `Surat_Pengantar_Magang_Resmi_BertandaTangan.pdf`).
     - Teks keterangan dari staf TU (`sent_note`).
     - Tombol Aksi Utama: **Unduh Berkas Resmi** (ikon download, tombol primer `#0C7D9E`).
     - Tombol Aksi Tambahan: **Pratinjau Dokumen** (membuka fallback preview / viewer PDF).

## Acceptance Criteria
- [ ] Route `GET /dosen/minta-surat/{id}` ditangani oleh `App\Controllers\Dosen\MintaSuratController::detail()`.
- [ ] Dosen hanya dapat mengakses detail permohonan miliknya sendiri (`requester_id = auth_id()`), jika mencoba mengakses ID milik dosen lain akan menghasilkan HTTP 403 / redirect error.
- [ ] Komponen vertical stepper mencerminkan status aktual dari tabel `permintaan_dosen` secara akurat.
- [ ] Berkas lampiran awal yang diunggah saat pembuatan form dapat diunduh kembali dari halaman detail.
- [ ] Jika status permohonan sudah `selesai`, kartu berkas surat terkirim muncul dengan tombol download yang langsung mengunduh file hasil dari Staff TU.
