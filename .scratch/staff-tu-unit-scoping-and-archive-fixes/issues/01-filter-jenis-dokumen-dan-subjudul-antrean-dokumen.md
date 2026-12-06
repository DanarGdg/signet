# 01: Filter Jenis Dokumen & Subjudul Dinamis pada Antrean Dokumen

**What to build:** Saat **Staff TU Program Studi** maupun **Staff TU Jurusan** membuka menu **Antrean Dokumen**, dropdown filter **Jenis Dokumen** hanya menampilkan jenis aktif yang benar-benar relevan dengan **Lingkup Pemeriksaan** antrean unitnya (tanpa jenis dokumen prodi saudara maupun jalur non-TU), dan subjudul halaman menampilkan nama **Unit Akademik** akun yang sedang masuk secara dinamis.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Saat login sebagai **Staff TU Program Studi** (mis. Teknik Informatika), dropdown **Jenis Dokumen** pada **Antrean Dokumen** hanya memuat jenis aktif berkategori `pejabat` dengan `review_scope = 'prodi'` milik prodi sendiri, jurusan induk, atau global (`NULL`) — misalnya *Surat Pengantar Magang — TI* dan *Surat Persetujuan MBKM* hadir, sedangkan *Surat Pengantar Magang — RKS/TKJ/TMD/TMJ*, *Surat Keterangan Mahasiswa Aktif*, *Surat Rekomendasi Lomba*, *Persetujuan Pembimbing Tugas Akhir*, *Surat Bebas Perpustakaan / Mandiri*, dan *Pengajuan Lainnya ke Dosen* tidak muncul.
- [x] Saat login sebagai **Staff TU Jurusan** (mis. JTIK), dropdown **Jenis Dokumen** pada **Antrean Dokumen** memuat jenis aktif berkategori `pejabat` dengan `review_scope IN ('jurusan', 'prodi')` milik jurusannya, seluruh prodi anak di bawah jurusannya, dan global (`NULL`), serta mengecualikan jenis dokumen dari jurusan lain (mis. JTM) dan jalur non-TU (`langsung_dosen`, `tanda_tangan_mandiri`, `SYS-LAINNYA-DOSEN`).
- [x] Subjudul halaman **Antrean Dokumen** menampilkan nama **Unit Akademik** Staff TU yang sedang login secara dinamis (tidak hardcoded *"Teknik Informatika"*).
- [x] Pemilihan filter **Jenis Dokumen** tetap bekerja sinkron pada muat halaman penuh maupun pembaruan AJAX antrean tanpa regresi.
- [x] Pengujian otomatis melalui eksekusi controller terhadap basis data PostgreSQL nyata memverifikasi perilaku untuk **Staff TU Program Studi**, **Staff TU Jurusan**, dan **Staff TU** jurusan berbeda.
