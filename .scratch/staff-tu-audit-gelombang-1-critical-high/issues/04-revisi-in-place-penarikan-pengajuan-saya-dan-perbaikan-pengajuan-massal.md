# 04: Revisi In-Place & Penarikan pada Pengajuan Saya serta Perbaikan Pengajuan Massal

**What to build:** **Staff TU** dapat menindaklanjuti dokumen buatannya sendiri yang berstatus `revision_needed` langsung secara *in-place* di **Pengajuan Saya**, aksi **Penarikan Dokumen** berjalan konsisten dengan notifikasi dan penguncian transaksi, serta **Pengajuan Massal** menautkan hasil pengajuan ke tempat yang benar dengan log audit dan validasi penanda yang akurat.

**Blocked by:** 01: Keamanan Unggah Berkas, Path Traversal, Validasi PDF, & HTTP Status JSON, 03: Guard Status Antrean, Ubah Alur Dokumen, & Integritas Core Workflow

**Status:** ready-for-agent

- [ ] Pada detail **Pengajuan Saya** (`/staff/pengajuan/{id}`), dokumen buatan **Staff TU** yang berstatus **Revisi Dokumen** (`revision_needed`) menyediakan aksi **Unggah Perbaikan & Teruskan Ulang** *in-place* (mengunggah PDF versi baru yang valid ke **Versi Berkas** dokumen yang sama, mereset tahapan yang ditolak menjadi `pending`, dan melanjutkan status alur dokumen tanpa mengubah **Kode Pengajuan** maupun memutus relasi `permintaan_dosen`).
- [ ] Tampilan dan logika status di **Pengajuan Saya** memisahkan tegas **Revisi Dokumen** (`revision_needed`) dari **Penolakan Dokumen** (`rejected`, terminal), sehingga dokumen berstatus `rejected` tidak lagi menampilkan tombol unggah ulang maupun label *"Perlu revisi"*.
- [ ] `DocumentWorkflow::withdraw()` dan `PengajuanSayaController::withdraw()` memeriksa keberadaan tanda tangan/persetujuan di dalam kunci transaksi `FOR UPDATE` (menutup celah *race condition*), membatalkan seluruh **Tahapan Persetujuan Dokumen** yang masih `pending` (termasuk langkah dosen), mengirimkan **Notifikasi** in-app ke pejabat aktif yang sedang memproses dokumen, serta menyinkronkan/mengembalikan status **Tiket Permintaan Dosen** terkait bila ada.
- [ ] Pada **Pengajuan Massal**:
  - Tombol CTA utama pada halaman hasil (`result.php`) mengarah ke `/staff/pengajuan-saya/dalam-proses` (dan kode pengajuan per baris mengarah ke `/staff/pengajuan/{id}`), bukan ke `/staff/queue/in-progress` yang menyembunyikan dokumen buatan sendiri.
  - Transaksi luar `BatchSubmissionController::upload()` menyetel flag konfigurasi sesi audit agar trigger PL/pgSQL tidak mencatat baris duplikat `DB_INSERT_DOCUMENT` untuk setiap dokumen batch.
  - Validasi penanda pada pengajuan massal meneruskan `$academicUnitId` target saat memanggil `getActiveTemplateMarkers()` dan menghormati kolom `requires_letter_number` jenis dokumen (tidak men-hardcode wajib `{{nomor_surat}}` untuk jenis yang tidak memerlukannya).
- [ ] Pengujian otomatis memverifikasi siklus penuh revisi *in-place* (termasuk yang tertaut ke tiket dosen), penolakan unggah ulang pada `rejected`, penarikan transaksional + notifikasi, serta hasil/audit/penanda **Pengajuan Massal** terhadap PostgreSQL nyata.
