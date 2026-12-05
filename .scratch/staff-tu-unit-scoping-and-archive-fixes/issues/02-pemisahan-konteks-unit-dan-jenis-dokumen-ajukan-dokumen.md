# 02: Pemisahan Konteks Cakupan Unit dan Filter Jenis Dokumen pada Ajukan Dokumen

**What to build:** Konteks **Unit Akademik** bagi **Staff TU** memisahkan secara tegas cakupan jenis dokumen, cakupan pemohon **Mahasiswa**, serta cakupan penuh Jurusan induk (beserta nama jurusannya) sesuai ADR-0013, sehingga menu **Ajukan Dokumen** hanya menampilkan dan menerima **Jenis Dokumen** kategori `pejabat` yang sah untuk unit pengguna pada sisi tampilan maupun validasi server.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Konteks **Staff TU** menyediakan secara terpisah cakupan unit untuk **Jenis Dokumen** (prodi sendiri + jurusan induk bagi **Staff TU Program Studi**; jurusan + seluruh prodi anak bagi **Staff TU Jurusan**), cakupan pemohon **Mahasiswa** (prodi sendiri saja bagi **Staff TU Program Studi**; seluruh prodi anak bagi **Staff TU Jurusan**), dan cakupan penuh Jurusan induk beserta nama jurusan induknya.
- [ ] Saat login sebagai **Staff TU Program Studi** (mis. Teknik Informatika), dropdown **Jenis Dokumen** di **Ajukan Dokumen** menampilkan jenis aktif berkategori `pejabat` milik prodi sendiri, jurusan induk, dan global (mis. *Surat Pengantar Magang — TI*, *Surat Persetujuan MBKM*, *Surat Keterangan Mahasiswa Aktif*, *Surat Rekomendasi Lomba*), serta tidak menampilkan jenis prodi saudara (*Magang — RKS/TKJ/TMD/TMJ*), *Pengajuan Lainnya ke Dosen* (`SYS-LAINNYA-DOSEN`), `langsung_dosen`, maupun `tanda_tangan_mandiri`.
- [ ] Saat login sebagai **Staff TU Jurusan** (mis. JTIK), dropdown **Jenis Dokumen** di **Ajukan Dokumen** menampilkan jenis aktif berkategori `pejabat` milik jurusan, seluruh prodi di bawahnya, dan global, serta mengecualikan jurusan lain dan jalur non-pejabat/sistem tersembunyi.
- [ ] Validasi sisi server saat menyimpan pengajuan pada **Ajukan Dokumen** menolak permintaan yang mengirimkan ID **Jenis Dokumen** milik prodi saudara, jurusan lain, `SYS-LAINNYA-DOSEN`, `langsung_dosen`, atau `tanda_tangan_mandiri` dengan pesan kesalahan validasi yang jelas.
- [ ] Pengujian otomatis melalui eksekusi controller terhadap basis data PostgreSQL nyata memverifikasi daftar dropdown maupun penolakan sisi server untuk **Staff TU Program Studi**, **Staff TU Jurusan**, dan **Staff TU** jurusan berbeda.
