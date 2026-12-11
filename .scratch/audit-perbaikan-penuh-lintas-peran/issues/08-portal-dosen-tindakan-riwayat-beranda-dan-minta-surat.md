# 08: Portal Dosen — Tindakan ACC/TTD, Riwayat, Beranda & Minta Surat

**What to build:** Memperbaiki seluruh alur fungsional yang macet atau menyesatkan pada portal **Dosen**: tombol aksi cepat ACC, verifikasi spesimen sebelum TTD tunggal/massal, *pagination* & label riwayat, halaman detail tindakan, kartu Beranda, serta formulir dan detail **Tiket Permintaan Dosen**. *(Batas kepemilikan paralel: khusus controller, model, view, dan skrip portal Dosen — tidak menyentuh Pengaturan TTD/PIN & akses berkas bersama milik tiket 05 maupun resolusi URL notifikasi milik tiket 06.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Tombol aksi cepat **"Setujui"** pada daftar `/dosen/perlu-tindakan/acc` membuka modal konfirmasi ACC (`#dptd-confirm`) secara langsung tanpa gagal mencari modal pratinjau TTD.
- [ ] Penandatanganan tunggal maupun massal oleh **Dosen** memverifikasi bahwa spesimen gambar tanda tangan aktif tersedia sebelum menandatangani.
- [ ] Halaman `/dosen/riwayat` menampilkan *pagination* dinamis lengkap (mencakup halaman 4 dan seluruh halaman aktif), mendukung pencarian pemohon **Dosen** (nama/NIP), menampilkan nama **Unit Akademik** dinamis (tanpa hardcode `"Teknik Informatika"`/`"TI - "`), dan melabeli dokumen mandiri secara jelas sebagai **"Tanda Tangan Mandiri"**.
- [ ] Halaman detail tindakan **Dosen** menampilkan unit `review_scope` sebenarnya (bukan selalu `"Admin Prodi"`), menyembunyikan bilah aksi pada dokumen terminal atau langkah tidak aktif, menempelkan badge `"Anda"` hanya pada langkah milik dosen login, menampilkan peran reviewer sebenarnya, mengenali **Sekretaris Jurusan** dalam filter jabatan struktural, mengembalikan JSON pada AJAX `forward`, dan menggunakan *base-url* dinamis serta pesan selesai akurat pada aksi massal.
- [ ] Beranda **Dosen** mencakup antrean `ACC` dan `Dari Mahasiswa` (bukan hanya `Tanda Tangan`) pada kartu aksi cepat & tautan dokumen terlama, tanpa nama *fallback* hardcoded.
- [ ] Form dan detail **Tiket Permintaan Dosen** menghapus tautan mati `href="#"` (*"Pengajuan Massal"*, *"Buku Pedoman"*) dan tombol gear duplikat, menjadikan `activity_date` opsional di HTML (selaras controller & DB), menampilkan error validasi `directed_to`/`signer_role`, menghapus nama *fallback* hardcoded, serta menyamakan status stepper antara halaman daftar dan detail.
- [ ] Pengujian unit/integrasi modul portal **Dosen** lulus.
