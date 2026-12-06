# 13: Staff TU Administrasi — Buku Besar Arsip (Drawer) dan Log Audit Responsif

**What to build:** Membuat halaman **Buku Besar Arsip** (grid metrik 4 kartu, filter pencarian & dropdown, tabel arsip, serta laci geser detail surat) dan halaman **Log Audit** **Staff TU** (empat tab audit, bilah filter, tabel, serta modal detail) responsif dari ponsel hingga desktop tanpa luapan atau laci yang terpotong.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada **Buku Besar Arsip**, grid 4 kartu stat (`repeat(4, 1fr)`) bertransisi `4 → 2` kolom pada `<= 992px` dan `2 → 1` kolom pada `<= 576px`, baris filter bertumpuk rapi di ponsel, dan tabel arsip berada dalam pembungkus gulir aman.
- [ ] Laci geser detail **Buku Besar Arsip** menyesuaikan lebar penuh pada ponsel sempit (`100vw` pada `<= 576px`) dan tinggi `100dvh`, mengubah baris kunci-nilai (`130px 1fr`) menjadi bertumpuk pada `<= 576px`, serta membungkus tombol footer (`Unduh` / `Verifikasi`) dengan rapi.
- [ ] Halaman **Log Audit** **Staff TU** menambahkan aturan responsif untuk keempat tab, membungkus bilah pencarian dan filter tanggal/aktivitas (`min-width: 280px` menjadi fleksibel pada ponsel), membungkus tabel di kontainer gulir aman, serta menumpuk baris detail `140px 1fr` pada modal rincian log di layar `<= 576px`.
- [ ] Pengujian unit **Buku Besar Arsip** dan **Log Audit** **Staff TU** tetap lulus dan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `8ebb829` menambahkan aturan responsif di `public/css/activity-logs.css`, memperbarui `app/Views/staff/archive/index.php`, dan menambahkan `tests/Unit/StaffArchiveAndAuditLogResponsiveTest.php`. Namun ditemukan 4 masalah:
  1. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/StaffArchiveAndAuditLogResponsiveTest.php` tidak memiliki `namespace Tests\Unit;`, class `StaffArchiveAndAuditLogResponsiveTest`, maupun `runAll(): array` sehingga gagal dijalankan oleh `bin/run-single-test.php` / `bin/run-all-unit-tests.php`.
  2. **Pelanggaran Kosakata Domain (`GLOSSARY.md`):** Test `StaffArchiveAndAuditLogResponsiveTest.php` menggunakan frasa `'Activity logs table...'` (daftar `_Avoid_` di `GLOSSARY.md`: gunakan **Log Audit**).
  3. **Tabel Buku Besar Arsip Belum Memakai `.table-responsive` Terpisah:** `app/Views/staff/archive/index.php` baris 243 masih menaruh `overflow-x: auto` langsung pada `.staff-table-card` alih-alih membungkus `<table>` dengan `<div class="table-responsive">` di dalam `.staff-table-card` (sehingga footer paginasi di bawah tabel ikut terpengaruh kontainer gulir).
  4. **Inline `<style>` di View:** `app/Views/staff/archive/index.php` baris 18–53 menyisipkan tag `<style>` dengan banyak `!important` daripada menempatkan kelas di `public/css/staff.css`.
- **How to Fix:**
  1. Pada `app/Views/staff/archive/index.php`, bungkus `<table>` dengan `<div class="table-responsive">` di dalam `.staff-table-card` (di atas footer paginasi), pindahkan aturan responsif dari `<style>` ke `public/css/staff.css`, dan hapus atribut `style="..."` yang berkonflik (seperti `style="display: grid; grid-template-columns: ..."` pada `.staff-stats-grid` dan `.archive-kv-row`—sudah memakai kelas, tinggal buang inline layout-nya bila perlu).
  2. Ubah `tests/Unit/StaffArchiveAndAuditLogResponsiveTest.php` menjadi class `Tests\Unit\StaffArchiveAndAuditLogResponsiveTest` dengan `runAll(): array`, ganti istilah `Activity logs` menjadi **Log Audit**, dan periksa pembungkus `.table-responsive` aktual pada arsip.
  3. Jalankan `php bin/run-single-test.php tests/Unit/StaffArchiveAndAuditLogResponsiveTest.php` dan `StaffArchiveViewTest.php`.
