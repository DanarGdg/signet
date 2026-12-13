# 03: Verifikasi Regresi Penuh & Sinkronisasi Data Seed Lokal

**What to build:** Memastikan seluruh implementasi dari tiket 01 dan 02 terintegrasi bersih tanpa regresi di seluruh aplikasi dengan menjalankan suite pengujian unit penuh, menyinkronkan data `uploaded_by` template tingkat jurusan pada basis data PostgreSQL lokal agar tampilan `/staff/templates` langsung mencerminkan data seed terbaru, serta memverifikasi seluruh kriteria spec lintas peran (**Staff TU Program Studi**, **Staff TU Jurusan**, **Staff TU Keuangan**, dan **Mahasiswa**).

**Blocked by:** 01: Otorisasi Kolaboratif Template Jurusan, Visibilitas Nonaktif, & Seed Pengunggah, 02: Perampingan Kolom TEMPLATE, Menu Aksi Kebab (⋮), & Modal Edit Info

**Status:** ready-for-agent

- [ ] Suite pengujian unit penuh (`php bin/run-all-unit-tests.php`) lulus 100% tanpa kegagalan atau regresi pada modul lain.
- [ ] Data `uploaded_by` pada template tingkat jurusan JTIK (id 6–10 beserta versi aktifnya) di basis data PostgreSQL lokal telah tersinkronisasi sesuai pembaruan seed.
- [ ] Seluruh skenario pada spec (otorisasi lintas peran, kolom `TEMPLATE`, kolom `AKSI` dropdown `⋮`, Modal Edit Info, dan visibilitas template `Nonaktif`) terverifikasi terpenuhi secara menyeluruh.

