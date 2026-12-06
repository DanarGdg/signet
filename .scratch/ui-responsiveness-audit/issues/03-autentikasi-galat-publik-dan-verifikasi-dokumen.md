# 03: Autentikasi, Halaman Galat, Tata Letak Publik, dan Verifikasi Dokumen Responsif

**What to build:** Membuat seluruh alur masuk/pendaftaran (**Masuk** dan **Daftar Mahasiswa**), halaman galat (`403` dan `404`), dan halaman **Verifikasi Dokumen** responsif dari `360px` (aman hingga `320px`) ke desktop, sekaligus memastikan akses tamu (*guest*, seperti pemindaian kode QR lewat kamera ponsel) pada **Verifikasi Dokumen** dirender menggunakan tata letak **Publik** yang responsif—bukan bilah samping **Mahasiswa**—sementara pengguna terotentikasi tetap memakai tata letak perannya masing-masing.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Halaman **Masuk** dan **Daftar Mahasiswa** menyesuaikan lebar kartu dan padding dengan aman pada `<= 576px`, menumpuk grid formulir 2-kolom (NIM/Program Studi dan kata sandi/konfirmasi) menjadi 1 kolom di ponsel, dan membungkus baris tautan footer agar tidak terpotong di `320px–360px`.
- [ ] Halaman galat `403` dan `404` menyesuaikan padding kartu dan ukuran judul angka agar tampil proporsional tanpa luapan pada layar ponsel sempit.
- [ ] Akses tamu tanpa sesi pada layanan **Verifikasi Dokumen** dirender dengan tata letak **Publik** yang responsif (tanpa bilah samping internal **Mahasiswa**), sedangkan **Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin** yang sudah masuk tetap menggunakan tata letak perannya masing-masing.
- [ ] Pada halaman **Verifikasi Dokumen**, tab pilihan (`Kode verifikasi` / `Unggah PDF`), bilah pencarian kode + tombol verifikasi, kolom hasil 2-panel, serta grid metadata 2-kolom bertumpuk rapi pada `<= 992px` dan `<= 576px` dengan nol luapan horizontal (`scrollWidth <= innerWidth`) untuk seluruh status verifikasi (asli, berbeda, belum selesai, revisi, ditolak, tidak ditemukan).
- [ ] Seluruh pengujian unit dan jalur tamu/otentikasi **Verifikasi Dokumen** tetap lulus dengan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `ee773bf` sudah mengarahkan tamu (`guest`) pada `VerificationController::renderVerificationView` ke layout `public` dan menambahkan kelas `.verif-*` dan `.error-*` di `public/css/responsive.css` serta `.auth-form-grid` di `app/Views/auth/register.php`. Namun ada 2 bug CSS di `public/css/auth.css`:
  1. **Container Register Terjepit 420px:** `app/Views/auth/register.php` baris 5 memberi `style="max-width: 520px;"` pada `.auth-card`, tetapi induknya `.auth-container` (`public/css/auth.css` baris 19) tetap dibatasi `max-width: 420px;` sehingga kartu **Daftar Mahasiswa** tidak pernah bisa melebar sampai `520px` di desktop/tablet.
  2. **Selector Mati di `public/css/auth.css` baris 248–262:** Blok `@media (max-width: 576px)` di `auth.css` menargetkan `.auth-page-container`, `.auth-card-header`, dan `.auth-card-body`—ketiga kelas ini **tidak ada** di `layouts/auth.php`, `auth/login.php`, maupun `auth/register.php` (kelas sebenarnya adalah `.auth-wrapper`, `.auth-logo-header`, `.auth-body`, dan `.auth-header`). Selain itu, `.auth-actions-row` dan `.auth-card-footer` di `login.php` belum diberi `flex-wrap: wrap` untuk layar sempit `320px`.
- **How to Fix:**
  1. Pada `public/css/auth.css`, izinkan `.auth-container` melebar hingga `520px` ketika berisi form registrasi (misalnya tambah kelas `.auth-card--register` atau ubah `.auth-container:has(.auth-card[style*="520px"])` / tambah modifier class di `layouts/auth.php` atau `register.php` agar `.auth-container` bisa `max-width: 520px` tanpa mengubah lebar `420px` halaman Login).
  2. Ganti selector mati di `@media (max-width: 576px)` pada `public/css/auth.css` (baris 248–266) agar menargetkan elemen aktual: `.auth-wrapper { padding: 20px 14px; }`, `.auth-logo-header { padding: 24px 20px 18px; }`, `.auth-body { padding: 20px 20px 24px; }`, `.auth-actions-row { flex-wrap: wrap; gap: 10px; }`, dan `.auth-card-footer { flex-wrap: wrap; padding: 14px 16px; }`. Pastikan aturan ini juga selaras dengan perbaikan `.auth-card` di Ticket 01.
  3. Verifikasi `auth/login.php`, `auth/register.php`, `errors/403.php`, `errors/404.php`, dan `/verification` (guest + logged-in) di `320px`, `360px`, `576px`, `992px`, dan `1440px`.
