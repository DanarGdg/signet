# 01: Integrasi Data Dinamis & Eliminasi Mock Beranda Staff TU (/staff/dashboard)

**What to build:** Menghapus seluruh array tiruan statis di `app/Views/staff/beranda/index.php` ($stats, $quickActions, $banners, $oldestDocuments), menyelaraskan model `Document::getStaffDashboardStats()` dan `getOldestStaffQueueDocuments()` agar menghasilkan metrik akurat berdasarkan unit kerja staf di `signet_v2`, meresolusi alur rantai persetujuan nyata (`document_approval_steps`), menghubungkan tombol "Periksa" ke berkas pengajuan spesifik, dan menampilkan sapaan serta nama unit akademik staf secara dinamis.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

## Acceptance Criteria
- [ ] View `app/Views/staff/beranda/index.php` tidak lagi menimpa variabel controller dengan array dummy hardcoded.
- [ ] Kartu statistik beranda (Perlu Diperiksa, Menunggu Pejabat, Pengajuan dalam Proses, Permintaan Dosen) menampilkan angka agregasi nyata dari basis data `signet_v2` sesuai unit akademik staf login (jurusan/prodi).
- [ ] Banner peringatan dokumen tertunda > 2 hari hanya muncul jika ada dokumen `checking_staff` berumur > 48 jam pada unit bersangkutan.
- [ ] Tabel dokumen terlama menampilkan dokumen riil dari basis data (kode pengajuan, judul, nama pemohon, NIM, dan lama menunggu) tanpa string fiktif seperti *"Bagas Wicaksono"*.
- [ ] Rantai alur persetujuan pada tabel dokumen terlama diresolusi secara dinamis dari tabel `document_approval_steps` dan menandai langkah yang sedang aktif.
- [ ] Tombol aksi "Periksa" pada setiap baris dokumen terlama mengarahkan staf ke halaman verifikasi dokumen spesifik (`/staff/queue/verify/{id}` atau `/staff/queue/detail/{id}`).
- [ ] Jika antrean dokumen kosong, tabel beranda menampilkan kondisi *empty state* yang rapi.
- [ ] Nama staf dan label unit kerja pada header beranda tampil dinamis sesuai akun sesi aktif.
- [ ] Menjalankan `php -l` pada controller dan view yang diubah bebas dari kesalahan sintaks.
