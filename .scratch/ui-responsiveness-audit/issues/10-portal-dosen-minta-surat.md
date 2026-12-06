# 10: Portal Dosen — Alur Minta Surat (Daftar, Formulir, dan Detail) Responsif

**What to build:** Membuat seluruh alur **Tiket Permintaan Dosen** di portal **Dosen** (daftar permintaan, formulir buat permintaan beserta kolom panduan dan bilah aksi bawah lengket, serta halaman detail permintaan beserta rincian kunci-nilai dan **Lampiran Permintaan Dosen**) responsif dari ponsel hingga desktop tanpa luapan atau label terpotong.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Halaman daftar **Minta Surat** menyesuaikan header, kotak kosong, kartu permintaan, dan kolom kanan indikator status (`min-width: 120px` + perataan kanan) agar bertumpuk rapi pada `<= 768px` dan `<= 576px`.
- [ ] Halaman buat **Minta Surat** menumpuk formulir utama dan kolom bantuan samping pada `<= 992px`, menyelaraskan bilah aksi bawah lengket ke `<= 992px` dan `<= 768px` (tombol bertumpuk rapi dengan padding bawah kontainer memadai), serta membungkus unggahan **Lampiran Permintaan Dosen** di ponsel.
- [ ] Halaman detail **Minta Surat** menumpuk kolom kanan pelacak alur (`width: 412px` pada desktop) di bawah rincian permintaan pada `<= 992px`, dan mengubah baris label-nilai (`min-width: 160px` + nilai rata kanan) menjadi pasangan bertumpuk rata kiri pada `<= 576px`.
- [ ] Tampilan desktop (`> 1200px`) dan pengujian unit **Tiket Permintaan Dosen** tetap hijau.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `c9fa517` menambahkan aturan responsif di `app/Views/dosen/minta-surat/{index,create,detail}.php` serta `tests/Unit/DosenMintaSuratResponsiveTest.php`. Namun ditemukan 3 masalah:
  1. **Stepper 4-Tahap Terjepit pada Daftar Minta Surat (`app/Views/dosen/minta-surat/index.php`):** Di dalam baris stepper horizontal (`baris 289`, `display: flex; align-items: flex-start; justify-content: space-between;` tanpa `flex-wrap`), langkah ke-4 memakai `.minta-surat-status-col` yang di `@media (max-width: 768px)` diatur `width: 100%;` — hal ini menjepit langkah 1–3 (`Diminta`, `Diproses TU`, `Surat Diajukan`) menjadi terlalu sempit alih-alih membungkus atau memberi lebar aman yang bisa digulir/ditumpuk.
  2. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/DosenMintaSuratResponsiveTest.php` berbentuk skrip prosedural tanpa `namespace Tests\Unit;`, class `DosenMintaSuratResponsiveTest`, dan `runAll(): array`, sehingga gagal di `bin/run-all-unit-tests.php`.
  3. **Inline `<style>` dengan `!important` di Tiga View:** `dosen/minta-surat/{index,create,detail}.php` menyisipkan blok `<style>` per view alih-alih memusatkan kelas layout pada `public/css/dosen.css`.
- **How to Fix:**
  1. Pada `app/Views/dosen/minta-surat/index.php` (atau pindahkan ke `public/css/dosen.css`), tambahkan kelas pada kontainer stepper 4-tahap (baris 289) dan pada `@media (max-width: 768px)` gunakan `overflow-x: auto; -webkit-overflow-scrolling: touch; gap: 8px;` dengan `min-width` yang rapi per langkah (atau `flex-wrap: wrap` yang konsisten untuk semua 4 langkah), dan hentikan pemberian `width: 100%` hanya pada `.minta-surat-status-col` di dalam baris non-wrap.
  2. Pindahkan blok `<style>` dari `index.php`, `create.php`, dan `detail.php` ke `public/css/dosen.css` dan hapus gaya sebaris yang bertentangan agar tidak bergantung pada `!important`.
  3. Ubah `tests/Unit/DosenMintaSuratResponsiveTest.php` menjadi class `Tests\Unit\DosenMintaSuratResponsiveTest` dengan `runAll(): array` mengikuti `StaffSidebarAndTopbarTest.php`, lalu jalankan `php bin/run-single-test.php tests/Unit/DosenMintaSuratResponsiveTest.php`.
