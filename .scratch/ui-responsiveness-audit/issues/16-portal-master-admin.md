# 16: Portal Master Admin (Beranda, Unit Akademik, Pengguna, dan Log Audit) Responsif

**What to build:** Menyelaraskan seluruh antarmuka **Master Admin** (Beranda, pengelolaan **Unit Akademik** Jurusan dan Program Studi, direktori dan CRUD **Pengguna** untuk **Mahasiswa**, **Dosen**, dan **Staff TU**, serta **Log Audit** institusi) ke sistem breakpoint 4-tingkat agar bebas luapan horizontal hingga layar `360px` (aman di `320px`).

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada Beranda **Master Admin**, grid kartu stat 3-kolom turun mulus (`3 → 2 → 1` di `<= 992px` / `<= 768px`), baris daftar "Perlu Perhatian" menumpuk tautan aksi di bawah deskripsi pada `<= 576px`, dan tabel ringkasan terisolasi aman.
- [ ] Halaman **Unit Akademik** (Jurusan dan Program Studi) merapikan tombol header, form tambah/ubah 2-kolom dalam modal, serta pembungkus gulir tabel format **Nomor Surat Resmi**.
- [ ] Halaman **Pengguna** (**Mahasiswa**, **Dosen**, **Staff TU**) memastikan grid kartu unit, filter pencarian, baris tombol aksi ikon (`>= 40px` target sentuh), dan modal CRUD (`admin-form-grid` dan detail konfirmasi) bertumpuk bersih hingga `320px–576px`.
- [ ] Halaman **Log Audit** **Master Admin** menumpuk grid filter (`170px` label / kontrol) dan menjaga pembungkus tabel tetap rapi di ponsel, dengan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `f4c7e41` menyelaraskan seluruh `public/css/admin-*.css` ke 4 breakpoint standar (`1200px`, `992px`, `768px`, `576px`) dan menambahkan `tests/Unit/MasterAdminResponsiveTest.php`. Secara CSS sudah bersih, namun ada 1 pelanggaran standar runner pengujian:
  - **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/MasterAdminResponsiveTest.php` ditulis secara prosedural tanpa `namespace Tests\Unit;`, class `MasterAdminResponsiveTest`, dan metode `runAll(): array`, sehingga gagal saat dijalankan oleh `bin/run-single-test.php` dan `bin/run-all-unit-tests.php` (`Class "Tests\Unit\MasterAdminResponsiveTest" not found`).
- **How to Fix:**
  1. Bungkus seluruh pemeriksaan di `tests/Unit/MasterAdminResponsiveTest.php` ke dalam `namespace Tests\Unit; class MasterAdminResponsiveTest { public function runAll(): array { ... } }` mengikuti pola `tests/Unit/StaffSidebarAndTopbarTest.php`.
  2. Verifikasi juga bahwa baris filter **Log Audit** **Master Admin** (`170px` label / kontrol) di `admin-global.css` menumpuk bersih pada `<= 768px` (saat ini `admin-global.css` memindahkan breakpoint `900px` ke `768px`—pastikan tidak terlalu sempit antara `769px–900px` ketika sidebar tersembunyi di `<= 992px`).
  3. Jalankan `php bin/run-single-test.php tests/Unit/MasterAdminResponsiveTest.php` dan pastikan lulus `[OK]`.
