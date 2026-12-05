# 03: Isolasi Subjek Pemohon Mahasiswa & Cakupan Jurusan Subjek Pemohon Dosen pada Ajukan Dokumen

**What to build:** Pada bagian **Atas Nama** di menu **Ajukan Dokumen**, **Staff TU Program Studi** hanya dapat mencari dan mengajukan dokumen atas nama **Mahasiswa** dari prodinya sendiri, sementara untuk **Subjek Pemohon: Dosen** baik **Staff TU Program Studi** maupun **Staff TU Jurusan** dapat mencari dan memilih seluruh **Dosen** dalam satu Jurusan induk (termasuk pencarian NIP/NIDN dan afiliasi sekunder), dengan label tampilan unit yang disesuaikan per peran dan penyimpanan dokumen pada cakupan Jurusan induk sesuai ADR-0013.

**Blocked by:** 02: Pemisahan Konteks Cakupan Unit dan Filter Jenis Dokumen pada Ajukan Dokumen

**Status:** ready-for-agent

- [ ] Pada mode **Atas Nama → Mahasiswa**, endpoint pencarian pemohon dan validasi penyimpanan sisi server bagi **Staff TU Program Studi** hanya menampilkan dan menerima **Mahasiswa** aktif pada **Unit Akademik** prodi miliknya sendiri (menolak mahasiswa prodi saudara maupun jurusan lain).
- [ ] Pada mode **Atas Nama → Mahasiswa**, endpoint pencarian pemohon dan validasi penyimpanan sisi server bagi **Staff TU Jurusan** menampilkan dan menerima **Mahasiswa** aktif dari seluruh program studi di bawah jurusannya (menolak mahasiswa jurusan lain).
- [ ] Pada mode **Atas Nama → Dosen**, baik **Staff TU Program Studi** maupun **Staff TU Jurusan** melihat seluruh **Dosen** aktif dalam satu Jurusan induk yang sama — mencakup dosen ber-homebase jurusan, dosen ber-homebase di prodi mana pun di bawah jurusan tersebut, serta dosen yang terafiliasi ke jurusan/prodi tersebut melalui `lecturer_affiliations` (tanpa duplikasi).
- [ ] Pencarian **Subjek Pemohon: Dosen** mencocokkan kata kunci terhadap nama, NIP, maupun NIDN secara tidak peka huruf besar/kecil.
- [ ] Subtitle unit di samping NIP pada dropdown **Dosen** menampilkan nama **Jurusan induk** bagi **Staff TU Program Studi**, dan menampilkan nama **Unit Akademik** asli (prodi atau jurusan homebase) masing-masing dosen bagi **Staff TU Jurusan**.
- [ ] Saat pengajuan atas nama **Dosen** berhasil disimpan, dokumen tercatat dengan `applicant_academic_unit_id` merujuk ke ID Jurusan induk, sementara cakupan pilihan pejabat pada **Alur Dokumen** tetap setara antar **Staff TU Program Studi** dan **Staff TU Jurusan** (seluruh pejabat dalam satu Jurusan induk).
- [ ] Pengujian otomatis melalui eksekusi controller dan endpoint JSON terhadap PostgreSQL nyata memverifikasi seluruh aturan positif dan negatif di atas.
