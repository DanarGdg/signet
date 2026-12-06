# 12: Staff TU Operasional — Ajukan Dokumen, Pengajuan Saya, dan Pengajuan Masal Responsif

**What to build:** Membuat alur **Ajukan Dokumen** milik **Staff TU**, keempat tab **Pengajuan Saya** beserta halaman detailnya, serta alur **Pengajuan Masal** (formulir unggah dan halaman hasil pemrosesan) responsif penuh hingga layar `360px` (aman hingga `320px`).

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Halaman **Ajukan Dokumen** **Staff TU** menumpuk kolom formulir dan kolom samping (`400px`) pada `<= 1200px`/`<= 992px`, menjatuhkan grid pilihan radio 3-kolom menjadi 1 kolom pada `<= 768px`, dan menumpuk baris detail ringkasan pada `<= 576px`.
- [ ] Keempat tab **Pengajuan Saya** (`Dalam Proses`, `Perlu Revisi`, `Selesai`, `Ditarik`) beserta banner info antrean, filter pemilik/pencarian, dan tabel ber-`min-width` besar (`1280px–1480px`) terisolasi rapi dalam kontainer gulir aman tanpa luapan halaman; halaman detail **Pengajuan Saya** menumpuk grid 2-kolom dan menampilkan pratinjau PDF adaptif + tombol **Buka / Unduh**.
- [ ] Alur **Pengajuan Masal** (halaman unggah dan halaman hasil) melengkapi breakpoint `<= 768px` dan `<= 576px` (melanjutkan `1024px`/`860px` yang sudah ada) untuk kolom samping, tombol footer, modal konfirmasi, serta pembungkus gulir tabel hasil.
- [ ] Seluruh pengujian unit terkait **Pengajuan Saya**, **Ajukan Dokumen**, dan **Pengajuan Masal** lulus dengan tampilan desktop terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `b887256` menambahkan `Buka` di `staff/pengajuan-saya/detail.php`, responsivitas di `staff-pengajuan-detail.css`, `pengajuan-saya.css`, dan `batch-submission.css`. Namun ditemukan 3 masalah nyata:
  1. **Selector Mismatch pada Pengajuan Masal (`public/css/batch-submission.css` baris 1313–1322):** Aturan `@media (max-width: 768px)` menargetkan `.batch-main-col`, `.batch-side-col`, `.batch-table-wrap`, dan `.batch-result-table-wrap`, padahal view aktual (`app/Views/staff/batch-submission/index.php` dan `result.php`) menggunakan **`.batch-left-column`**, **`.batch-right-column`**, **`.batch-table-container`**, dan **`.batch-table-responsive`** (dan footer/modal menggunakan kelas berbeda—verifikasi nama kelas aktual di `index.php` & `result.php`).
  2. **Tab Pengajuan Saya Tidak Memakai `.table-responsive` Standar:** `app/Views/staff/pengajuan-saya/dalam-proses.php` (baris 73), `ditarik.php` (baris 60), dan `selesai.php` (baris 57) masih memakai `<div style="overflow-x: auto; -webkit-overflow-scrolling: touch;">` alih-alih kelas `.table-responsive`.
  3. **Input Pencarian Pengajuan Saya Memaksakan `min-width: 280px`:** `dalam-proses.php:45`, `ditarik.php:40`, `perlu-revisi.php:35`, dan `selesai.php:37` masih memiliki `style="position: relative; min-width: 280px; flex: 1 1 280px;"` yang berisiko menyentuh tepi layar pada ponsel sangat sempit (`320px`) setelah dikurangi padding kontainer.
- **How to Fix:**
  1. Periksa seluruh nama kelas aktual di `app/Views/staff/batch-submission/index.php` dan `result.php`, lalu perbarui selector `@media (max-width: 768px)` dan `@media (max-width: 576px)` pada `public/css/batch-submission.css` agar menargetkan kelas yang benar (`.batch-left-column`, `.batch-right-column`, `.batch-table-container`, `.batch-table-responsive`, serta kelas tombol footer/modal aktual).
  2. Tambahkan kelas `table-responsive` pada pembungkus tabel di `dalam-proses.php`, `ditarik.php`, dan `selesai.php` (dan hapus `overflow-x: auto` inline yang berlebihan).
  3. Ubah `min-width: 280px` pada wrapper pencarian di `dalam-proses.php`, `ditarik.php`, `perlu-revisi.php`, dan `selesai.php` menjadi kelas CSS atau `min-width: min(280px, 100%)` / `min-width: 0` di `<= 576px` agar aman hingga `320px`.
  4. Jalankan unit test **Pengajuan Saya** dan **Batch Submission** (`BatchSubmissionResultViewTest.php`, `StaffPengajuanSayaIntegrationTest.php`, dll.).
