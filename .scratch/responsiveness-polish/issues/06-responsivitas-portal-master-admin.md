# 06: Responsivitas Portal Master Admin

**What to build:** Memoles responsivitas seluruh 8 halaman **Master Admin**—Beranda, Jurusan & Program Studi, Program Studi, Manajemen Pengguna (ringkasan, **Mahasiswa**, **Dosen**, **Staff TU**), serta **Log Audit** global—agar kolom pencarian, kartu, kontrol paginasi, tabel scroll horizontal terisolasi, dan seluruh modal pengelolaan aman dari `320px` hingga `1920px` tanpa mengubah visual desktop.

**Blocked by:** 01 (Fondasi Shell Portal, Topbar, Modal Aman, Kanvas Spesimen/PIN & Batas Ultrawide)

**Status:** done

- [x] Kolom pencarian di dalam kartu **Master Admin** tidak lagi memaksa lebar minimal yang meluap keluar kartu pada layar `320px–576px` (`min-width: 0` dan lebar penuh yang aman di layar sempit).
- [x] Padding kartu utama menyesuaikan ruang layar ponsel (`<= 576px`), dan kontrol paginasi membungkus rapi (*flex-wrap*) tanpa memicu luapan horizontal saat nomor halaman banyak.
- [x] Seluruh modal manajemen **Master Admin** (tambah/ubah **Unit Akademik**, tambah/ubah pengguna, multi-jurusan **Afiliasi Mengajar**, reset PIN **Kredensial Penandatanganan**) menggunakan batas tinggi viewport dinamis (`90dvh`) dengan tubuh modal dapat digulir, padding mobile proporsional, dan tombol footer tersusun rapi.
- [x] Seluruh tabel ringkasan, tabel unit, tabel pengguna, dan tabel **Log Audit** bergulir horizontal secara terisolasi dengan target sentuh tombol aksi yang nyaman di perangkat mobile.
- [x] Verifikasi langsung di browser lokal dengan akun seeder **Master Admin** melintasi matriks viewport `320px`, `360px`, `768px`, `1024px`, `1280px`, dan `1440px` serta pengujian unit responsif **Master Admin** (`MasterAdminResponsiveTest`) lulus tanpa regresi.

## Comments

- **Implementasi & Unit Test (`82e1a0c`):** Seluruh pemolesan responsif portal **Master Admin** dan perbaikan hasil `/code-review` telah selesai dan lulus pengujian unit (`MasterAdminResponsiveTest` 8/8).
- **Verifikasi Browser Langsung (`320px–1440px`):** Lulus penuh di seluruh 8 rute **Master Admin** (`/admin/beranda`, `/admin/jurusan-prodi`, `/admin/program-studi`, `/admin/pengguna?status=semua`, `/admin/pengguna/mahasiswa` + detail jurusan, `/admin/pengguna/dosen` + detail jurusan, `/admin/pengguna/staff` + detail jurusan, dan `/admin/log-audit`) beserta 5 modal representatif (`#modalTambahJurusan`, `#modalTambahProdi`, `#modalAddUser` termasuk **Afiliasi Mengajar**, `#modalResetPin`, dan `#modalDetailAudit`) di `320x640` dan `1280x800`: nol luapan horizontal, kolom pencarian/filter dan 22 tombol paginasi membungkus rapi di dalam `.admin-card`, tabel bergulir horizontal terisolasi, tombol aksi nyaman disentuh, dan tampilan desktop `1280px–1440px` tetap utuh.
