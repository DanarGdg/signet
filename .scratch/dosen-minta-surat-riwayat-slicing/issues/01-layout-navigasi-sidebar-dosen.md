# 01: Layout, Navigasi Sidebar Dosen, dan Modular Routing

**What to build:**
Membangun fondasi antarmuka dan struktur perutean modular khusus pengguna dengan peran Dosen (`penandatangan` dan `verifikator`). Ketika pengguna dosen masuk ke sistem, mereka mendapatkan pengalaman navigasi khusus yang sesuai persis dengan desain kanvas Figma "DOSEN" (skema warna primer `#0C7D9E`, aksen `#FFCC00`, dan tipografi `DM Sans`), terisolasi dari sidebar mahasiswa maupun staff TU.

**Blocked by:**
None (can start immediately)

**Status:** ready-for-agent

## Context & User Value
Saat ini antarmuka Signet hanya membedakan sidebar untuk Mahasiswa (`sidebar.php`) dan Staff TU (`sidebar-staff.php`). Dosen yang login belum diarahkan ke antarmuka yang mencerminkan tanggung jawab fungsional mereka. Tiket ini menyediakan tata letak utama (`layouts/dosen.php`), komponen sidebar navigasi (`sidebar-dosen.php`), serta pembaruan logika redirect di controller dasbor.

## Detailed Scope & UI Specifications
1. **Sidebar Navigasi Dosen (`components/sidebar-dosen.php`)**:
   - Header Brand: Logo Signet dengan link ke `/dosen/dashboard` atau `/dashboard`.
   - Menu Item 1: **Beranda** (ikon home, link `/dosen/dashboard`).
   - Menu Item 2: **Perlu Tindakan** (dropdown/accordion dengan chevron interaktif):
     - Submenu 1: *Tanda Tangan* (`/dosen/action/sign`).
     - Submenu 2: *ACC* (`/dosen/action/acc`).
   - Menu Item 3: **Tanda Tangan Sendiri** (`/self-sign`).
   - Menu Item 4: **Minta Surat** (`/dosen/minta-surat`).
   - Menu Item 5: **Riwayat** (`/dosen/riwayat`).
   - Menu Item 6: **Verifikasi Dokumen** (`/verification`).
   - Menu Item 7: **Pengaturan** (dropdown/accordion):
     - Submenu: *Tanda Tangan Saya* (`/settings/signature`).
     - Submenu: *Keamanan PIN* (`/settings/pin`).
   - User Profile Footer: Profil dosen aktif (Nama dosen, NIP/NIDN, Jabatan/Role misalnya "Dosen · Kaprodi TI"), dan tombol Logout/Keluar berproteksi CSRF.
2. **Main Layout Dosen (`layouts/dosen.php`)**:
   - Container halaman dengan background `#F5F6FA`.
   - Topbar Dosen memuat breadcrumb, lonceng notifikasi, dan ringkasan sesi.
   - Area konten utama responsif dengan padding yang rapi (`32px`).
3. **Modular Role Routing**:
   - Update `DashboardController::index()` untuk mengarahkan role `penandatangan` dan `verifikator` ke dashboard dosen.
   - Pendaftaran grup rute dasar dosen di `config/routes.php`.

## Acceptance Criteria
- [x] Tersedia layout `app/Views/layouts/dosen.php` yang memuat struktur HTML lengkap, pemanggilan CSS/JS inti, dan penempatan slot konten `$content`.
- [x] Tersedia komponen navigasi `app/Views/components/sidebar-dosen.php` dengan seluruh menu dan indikator aktif (`active` class) berbasis URL aktif.
- [x] Submenu "Perlu Tindakan" dan "Pengaturan" dapat dibuka dan ditutup (accordion toggle) dengan mulus tanpa memicu reload halaman yang tidak perlu.
- [x] Warna dan gaya visual konsisten dengan token Figma: sidebar background `#00637E` / `#064559`, teks aktif `#FFFFFF`, aksen `#FFCC00`.
- [x] Pengguna dengan role `penandatangan` atau `verifikator` yang mengakses `/dashboard` diarahkan secara otomatis ke rute yang sesuai tanpa error redirect loop.
- [x] Profil pengguna di bagian bawah sidebar menampilkan data dosen yang sedang login secara dinamis dari sesi autentikasi.
