# 01: Pemisahan Surat Pengantar Magang per Program Studi dan Perluasan Kewenangan Staff TU Jurusan

**What to build:** Memisahkan **Jenis Dokumen** `Surat Pengantar Magang` menjadi lima entitas mandiri per Program Studi (`Surat Pengantar Magang — TI`, `— TMD`, `— TMJ`, `— RKS`, dan `— TKJ`) masing-masing dengan kepemilikan **Unit Akademik** Prodi terkait, **Lingkup Pemeriksaan** `prodi` (**Staff TU Program Studi**), template Prodi 1:1, dan **Rute Persetujuan Default** spesifik per Prodi (**Staff TU** -> **Kaprodi** Prodi terkait -> **Kajur** JTIK). Memastikan daftar **Jenis Dokumen** menampilkan satu baris per **Jenis Dokumen** tanpa duplikasi lintas template, sekaligus memperluas kewenangan antrean dan aksi **Staff TU Jurusan** agar dapat melihat dan memproses (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`) pengajuan `review_scope = 'prodi'` dari seluruh Prodi di bawah jurusannya.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Tersedia 5 **Jenis Dokumen** `Surat Pengantar Magang — <Prodi>` (`TI`, `TMD`, `TMJ`, `RKS`, `TKJ`) pada data awal dengan kode unik, unit pemilik Prodi masing-masing, `review_scope = 'prodi'`, dan referensi transaksi lama yang tetap valid.
- [x] Masing-masing **Jenis Dokumen** `Surat Pengantar Magang — <Prodi>` terhubung 1:1 ke template Prodi terkait dan memiliki **Rute Persetujuan Default** dengan **Kaprodi** Prodi bersangkutan serta **Kajur** JTIK.
- [x] Daftar **Jenis Dokumen** pada halaman manajemen Staff TU tidak menggandakan baris akibat `JOIN` template dan tab hitungan (`Semua`, `Aktif`, `Nonaktif`) akurat.
- [x] Pada halaman pengajuan **Mahasiswa**, **Mahasiswa** hanya melihat `Surat Pengantar Magang — <Prodi>` milik Prodinya sendiri.
- [x] **Staff TU Jurusan** dapat melihat pengajuan `review_scope = 'prodi'` milik Prodi di bawah jurusannya pada antrean & dasbor serta dapat menjalankan aksi `Teruskan`, `Tolak/Revisi`, dan `Ubah Alur` secara penuh, sementara notifikasi awal pengajuan tetap ditujukan ke **Staff TU Program Studi**.
- [x] Pengujian model, seeder, dan kewenangan antrean **Staff TU Jurusan** lulus tanpa regresi.
