# 09: Portal Dosen — Beranda, Perlu Tindakan, dan Riwayat Responsif

**What to build:** Menyelaraskan breakpoint halaman Beranda **Dosen**, seluruh tab **Perlu Tindakan** (`Tanda Tangan`, `ACC`, `Dari Mahasiswa`, modal **Tanda Tangan Digital** massal, dan halaman detail pemeriksaan beserta pratinjau tanda tangan), serta halaman **Riwayat** **Dosen** ke sistem 4-tingkat agar seluruh antarmuka berfungsi mulus dari ponsel `360px` hingga desktop.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Breakpoint pada modul Beranda **Dosen** dan **Perlu Tindakan** diselaraskan dengan sistem `1200px / 992px / 768px / 576px` sehingga transisi kartu metrik (`4 → 2 → 1`), aksi cepat (`3 → 2 → 1`), toolbar filter, dan modal tanda tangan massal berjalan mulus di semua ukuran layar.
- [ ] Halaman detail **Perlu Tindakan** **Dosen** menumpuk kolom metadata, menyesuaikan pratinjau PDF dan pratinjau hasil tanda tangan untuk layar sempit disertai kontrol **Buka / Unduh**, serta menjaga bilah aksi bawah dan modal **PIN**/tolak tetap nyaman pada `320px–768px`.
- [ ] Halaman **Riwayat** **Dosen** membungkus tabelnya ke dalam kelas `.table-responsive` standar, menyederhanakan lebar tetap form pencarian dan selektor periode pada `<= 576px`, serta memastikan kondisi kosong dan paginasi tampil proporsional di ponsel.
- [ ] Laci **Notifikasi** **Dosen** tampil penuh/aman di viewport sempit (`<= 520px`) dengan tombol tutup dan filter tab tetap terjangkau, serta pengujian unit **Dosen** lulus dengan tampilan desktop terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Perubahan di working tree (*belum di-commit*) pada `app/Views/dosen/riwayat/index.php`, `public/css/dosen-dashboard.css`, `public/css/dosen-perlu-tindakan.css`, `public/css/dosen-perlu-tindakan-detail.css`, dan `tests/Unit/DosenBerandaTindakanRiwayatResponsiveTest.php` sudah membenahi banyak breakpoint dan responsivitas tabel **Riwayat**. Namun ditemukan 4 masalah:
  1. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/DosenBerandaTindakanRiwayatResponsiveTest.php` tidak memakai `namespace Tests\Unit;`, class `DosenBerandaTindakanRiwayatResponsiveTest`, dan `runAll(): array` sehingga gagal dijalankan oleh `bin/run-single-test.php` / `bin/run-all-unit-tests.php`.
  2. **Bilah Aksi PDF Seluler Hilang pada Detail Perlu Tindakan Dosen:** `app/Views/dosen/perlu-tindakan/detail.php` baris 130–132 hanya merender `.dptd-preview` + `#dosenDocPreviewIframe` tanpa bilah tombol **Buka PDF / Unduh PDF** untuk peramban ponsel (dan tetap pastikan fungsi JS `switchDosenDocVersion(ver)` memperbarui URL tombol Buka jika ada).
  3. **Breakpoint Non-Standar pada Laci Notifikasi Dosen:** `public/css/dosen-notification-drawer.css` baris 34 masih menggunakan `@media (max-width: 520px)` alih-alih ambang standar `@media (max-width: 576px)`.
  4. **Inline `<style>` & Perubahan Belum Di-Commit:** `app/Views/dosen/riwayat/index.php` baris 82–95 menyisipkan `<style>` dengan `!important` di dalam view alih-alih di `public/css/dosen.css`, dan seluruh perubahan tiket 09 belum di-commit.
- **How to Fix:**
  1. Tambahkan bilah **Buka PDF** / **Unduh PDF** yang tampil rapi di seluler pada blok pratinjau `app/Views/dosen/perlu-tindakan/detail.php` (sekitar `.dptd-preview`), dan perbarui URL-nya di `switchDosenDocVersion(ver)` bila berpindah versi.
  2. Ubah `@media (max-width: 520px)` pada `public/css/dosen-notification-drawer.css` baris 34 menjadi `@media (max-width: 576px)`.
  3. Pindahkan aturan `.dosen-riwayat-search-form`, `.dosen-riwayat-period-form`, `.dosen-riwayat-empty` dari inline `<style>` `app/Views/dosen/riwayat/index.php` ke `public/css/dosen.css` (hindari inline `width: 264px` agar tidak perlu `!important`), serta perbarui `tests/Unit/DosenBerandaTindakanRiwayatResponsiveTest.php` ke format class `Tests\Unit\...` dengan `runAll(): array`.
  4. Jalankan `php bin/run-single-test.php tests/Unit/DosenBerandaTindakanRiwayatResponsiveTest.php` dan commit seluruh berkas tiket 09 setelah lulus.
