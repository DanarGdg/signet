# 03: Tata Kelola Template & Master Jenis Dokumen Staff TU

**What to build:** Memperbaiki tata kelola `/staff/templates` dan `/staff/document-types` agar batas kewenangan **Staff TU Keuangan** dan kepemilikan template global terjaga, pembuatan template baru selalu tertaut eksplisit ke **Jenis Dokumen** yang tepat dengan validasi penanda `{{ttd_*}}` 1-ke-1 serta wajib `{{nomor_surat}}`, dan seluruh operasi CRUD **Jenis Dokumen** konsisten serta teraudit. *(Batas kepemilikan paralel: khusus modul Master Jenis Dokumen dan Manajemen Template Staff TU.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Pada `/staff/templates`, **Staff TU Keuangan** hanya memiliki akses lihat & unduh (*read-only*): tombol tambah template, unggah versi baru, dan aktivasi versi disembunyikan di UI dan ditolak dengan HTTP `403` di server (**ADR-0018**).
- [ ] Template global (`academic_unit_id IS NULL`) bersifat *read-only* (lihat & unduh saja) bagi seluruh **Staff TU** (baik Prodi maupun Jurusan) agar satu jurusan tidak dapat menimpa template institusi.
- [ ] Modal *"Tambah Template"* mewajibkan pemilihan **Jenis Dokumen** (`pejabat` dalam cakupan unit) sementara dropdown **Kategori** otomatis mengikuti Jenis Dokumen terpilih namun tetap dapat disesuaikan; unggahan template baru maupun unggahan versi baru memvalidasi kecocokan penanda `{{ttd_*}}` 1-ke-1 (**ADR-0016**) serta keberadaan wajib `{{nomor_surat}}` pada berkas `.docx`, menggunakan kunci `FOR UPDATE` saat aktivasi versi, memvalidasi file wajib di klien, dan mencatat seluruh mutasi template ke **Log Audit**.
- [ ] Pada `/staff/document-types`, rute `pejabat` wajib memiliki minimal 1 langkah tanda tangan (klien & server) dan berkas `.docx` template wajib memuat `{{nomor_surat}}`; saat edit, perubahan rute divalidasi terhadap penanda template aktif di basis data; langkah `staff_tu` selaras dengan `review_scope`; pembaruan `academic_unit_id` ikut menyinkronkan `document_templates` terkait.
- [ ] Opsi kategori fungsional pada **Jenis Dokumen** mencakup seluruh kategori (`Peminjaman`, `Internal`, `Umum`); otorisasi **Staff TU Jurusan** membaca status segar dari basis data (bukan sesi usang); kegagalan pembuatan template saat tambah jenis dokumen menampilkan galat nyata (bukan *flash* sukses); `system_placeholders` disinkronkan dari hasil pindai server; generasi kode otomatis memiliki guard keunikan; dan aksi toggle/hapus tercatat di **Log Audit** serta membersihkan berkas fisik template saat dihapus.
- [ ] Kueri visibilitas **Jenis Dokumen** untuk pengajuan resmi **Mahasiswa** mengecualikan kategori `tanda_tangan_mandiri` sehingga `SBM-01` tidak lagi muncul pada pengajuan resmi.
- [ ] Pengujian unit/integrasi tata kelola template dan master **Jenis Dokumen** lulus.
