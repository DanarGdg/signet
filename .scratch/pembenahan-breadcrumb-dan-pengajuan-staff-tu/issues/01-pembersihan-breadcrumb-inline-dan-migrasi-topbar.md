# 01: Pembersihan Breadcrumb Inline dan Migrasi Trail ke Topbar Lintas Portal

**What to build:** Menghapus seluruh breadcrumb inline di dalam badan halaman pada enam halaman terautentikasi lintas portal (**Dosen** detail **Tiket Permintaan Dosen**, **Mahasiswa** detail **Template Dokumen**, serta empat halaman pengelolaan pengguna **Master Admin**: daftar utama, **Mahasiswa**, **Dosen**, dan **Staff TU**), memindahkan jejak navigasi multi-levelnya ke breadcrumb topbar agar tautan induk dan drill-down unit tetap dapat diklik dari topbar, serta memastikan breadcrumb halaman publik tetap tampil normal pada layout publik yang tidak memiliki topbar breadcrumb.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Halaman detail **Tiket Permintaan Dosen** di portal **Dosen** tidak lagi menampilkan breadcrumb inline di dalam konten halaman, dan topbar menampilkan trail lengkap (`Home / Minta Surat / <judul permintaan>`) dengan tautan aktif menuju daftar **Tiket Permintaan Dosen**.
- [x] Halaman detail **Template Dokumen** di portal **Mahasiswa** tidak lagi menampilkan breadcrumb inline di dalam konten halaman, dan topbar menampilkan trail lengkap (`Home / Template Dokumen / <nama template>`) dengan tautan aktif menuju katalog **Template Dokumen**.
- [x] Keempat halaman pengelolaan pengguna di portal **Master Admin** (daftar utama, **Mahasiswa**, **Dosen**, dan **Staff TU**) tidak lagi menampilkan breadcrumb inline di dalam konten halaman, dan topbar menampilkan trail drill-down lengkap (termasuk tautan kategori pengguna, **Unit Akademik** jurusan, dan program studi saat sedang menelusuri sub-unit).
- [x] Seluruh halaman terautentikasi lainnya tetap bebas dari breadcrumb inline ganda, dan gaya CSS breadcrumb inline yang tidak terpakai lagi dibersihkan.
- [x] Halaman publik yang menggunakan layout publik (landing dan verifikasi publik tanpa login) tetap merender breadcrumb publiknya tanpa regresi.
- [x] Pengujian terarah lintas peran (termasuk pembaruan pengujian detail **Template Dokumen** yang sebelumnya memeriksa breadcrumb inline) memverifikasi trail topbar lengkap serta ketiadaan breadcrumb inline ganda dan lulus seluruhnya.

## Comments

- Resolved on integration branch `feat/pembenahan-breadcrumb-dan-pengajuan-staff-tu` (commits `64a0b7e`, merge `76cd42f`, review cleanup `6e7205a`). All targeted tests pass.
