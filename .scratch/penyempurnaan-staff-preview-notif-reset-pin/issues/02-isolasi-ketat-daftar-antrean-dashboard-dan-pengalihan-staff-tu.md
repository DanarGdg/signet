# 02: Isolasi Ketat Daftar Antrean, Metrik Dashboard, Filter Jenis Dokumen, dan Pengalihan ke Staff TU

**What to build:** Menegakkan bagian antrean dari **ADR-0018** sehingga daftar **Antrean Dokumen**, statistik/metrik dashboard antrean, daftar dokumen tertua, dan dropdown filter **Jenis Dokumen** antrean terisolasi ketat per **Lingkup Pemeriksaan**: **Staff TU Jurusan** (dan **Staff TU Keuangan**) hanya melihat dokumen berlingkup `jurusan` di jurusannya, **Staff TU Program Studi** hanya melihat dokumen berlingkup `prodi` milik prodinya sendiri, dan berkas hasil **Pengalihan ke Staff TU** dari **Dosen** masuk eksklusif ke satu tingkat antrean saja tanpa duplikasi.

**Blocked by:** 01: Konsolidasi Kategori & Integritas Seeder Staff TU Keuangan (`Admin Keuangan`)

**Status:** done

- [x] Daftar **Antrean Dokumen** untuk **Staff TU Jurusan** dan **Staff TU Keuangan** hanya menampilkan dokumen berlingkup `jurusan` (`review_scope = 'jurusan'`) dalam **Unit Akademik** jurusannya (termasuk jenis dokumen global berlingkup `jurusan`), dan tidak lagi menampilkan dokumen berlingkup `prodi` dari program studi di bawahnya.
- [x] Daftar **Antrean Dokumen** untuk **Staff TU Program Studi** hanya menampilkan dokumen berlingkup `prodi` (`review_scope = 'prodi'`) yang **Subjek Pemohon**-nya berada pada program studi miliknya sendiri, dan tidak menampilkan dokumen berlingkup `jurusan` maupun milik program studi lain.
- [x] Metrik kartu/tab status antrean, statistik dashboard antrean, daftar dokumen tertua, dan opsi dropdown filter **Jenis Dokumen** pada layar **Antrean Dokumen** seluruhnya selaras dengan predikat isolasi ketat tersebut (dropdown **Staff TU Jurusan**/**Staff TU Keuangan** tidak memuat jenis berlingkup `prodi`).
- [x] Dokumen hasil **Pengalihan ke Staff TU** (`route_type = 'pejabat'` yang berasal dari `review_scope = 'dosen'`) tampil eksklusif di satu tingkat antrean saja: hanya di antrean **Staff TU Program Studi** asal mahasiswa apabila **Subjek Pemohon** adalah **Mahasiswa**, dan hanya di antrean **Staff TU Jurusan** apabila **Subjek Pemohon** adalah **Dosen** atau **Unit Kelembagaan**.
- [x] Cakupan **Buku Besar Arsip**, **Tiket Permintaan Dosen**, serta **Pengajuan Atas Nama** / pengajuan massal tidak mengalami regresi dan tetap mengikuti **ADR-0013**.
- [x] Pengujian unit/integrasi untuk kueri daftar antrean, dashboard, filter jenis dokumen, serta **Pengalihan ke Staff TU** bagi **Staff TU Jurusan**, **Staff TU Keuangan**, dan **Staff TU Program Studi** ditambahkan/diperbarui dan lulus seluruhnya.
