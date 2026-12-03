# 08: Portal Mahasiswa — Ajukan Dokumen dan Dokumen Saya (Semua Tab, Modal Revisi, dan Detail)

**What to build:** Memastikan formulir pengajuan dokumen oleh **Mahasiswa** beserta seluruh halaman **Dokumen Saya** (`Dalam Proses`, `Perlu Revisi` termasuk modal unggah ulang **Revisi Dokumen**, `Selesai`, `Ditandatangani Sendiri`, dan halaman detail pengajuan dengan pratinjau PDF) beradaptasi rapi di tablet dan ponsel tanpa luapan kolom, tombol, atau tabel.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada halaman **Ajukan Dokumen** **Mahasiswa**, kolom formulir dan bilah samping panduan/alur (`400px` pada desktop) bertumpuk pada `<= 992px`, kontrol *combobox*, dropzone unggah berkas, serta tombol aksi bawah beradaptasi penuh pada `<= 576px`.
- [ ] Pada keempat tab **Dokumen Saya** (`Dalam Proses`, `Perlu Revisi`, `Selesai`, `Ditandatangani Sendiri`), tab status, bilah pencarian/filter (`min-width: 280px` agar mengecil aman di ponsel), kartu alasan revisi, dan tabel data (`min-width: 1580px` terisolasi di pembungkus tabel responsif) bebas luapan halaman pada `320px–992px`.
- [ ] Modal unggah ulang berkas revisi pada tab `Perlu Revisi` mengikuti batas tinggi/lebar aman `100dvh` dengan formulir yang dapat digulir di ponsel.
- [ ] Halaman detail **Dokumen Saya** menumpuk grid 2-kolom (`1.2fr 1fr`), menskalakan selektor **Versi Berkas** (`min-width: 240px`) menjadi `100%` lebar pada ponsel, dan menampilkan pratinjau PDF `<iframe>` bertinggi responsif dengan bilah aksi **Buka PDF / Unduh**.
- [ ] Pengujian unit pengajuan dan dokumen **Mahasiswa** tetap lulus dan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Commit `5d29ddc` sudah memperbarui `mahasiswa/submissions/create.php`, keempat tab `mahasiswa/my-documents/*.php`, `modal-reupload.php`, dan `my-documents/detail.php`, serta menambahkan `tests/Unit/MahasiswaAjukanDanDokumenSayaResponsiveTest.php`. Namun ditemukan 4 masalah:
  1. **Bilah Aksi PDF Seluler (`Buka PDF / Unduh PDF`) Hilang pada Detail Dokumen:** `app/Views/mahasiswa/my-documents/detail.php` baris 253–255 hanya merender `.student-doc-preview-box` + `#studentDocPreviewIframe` tanpa bilah tombol **Buka PDF** / **Unduh PDF** untuk layar seluler (`<= 768px`).
  2. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/MahasiswaAjukanDanDokumenSayaResponsiveTest.php` ditulis secara prosedural tanpa `namespace Tests\Unit;`, class `MahasiswaAjukanDanDokumenSayaResponsiveTest`, dan `runAll(): array`, sehingga gagal di `bin/run-all-unit-tests.php`.
  3. **Pelanggaran Kosakata Domain (`GLOSSARY.md`):** Komentar pada `tests/Unit/MahasiswaAjukanDanDokumenSayaResponsiveTest.php` menulis `// 3. Modal Reupload` (daftar `_Avoid_` di `GLOSSARY.md`: gunakan **Revisi Dokumen**).
  4. **Inline `<style>` di View:** `app/Views/mahasiswa/my-documents/detail.php` menambah `@media` di dalam tag `<style>` view alih-alih stylesheet eksternal (pertimbangkan memindahkan aturan tersebut ke CSS eksternal agar konsisten).
- **How to Fix:**
  1. Tambahkan bilah aksi **Buka PDF** (`target="_blank" rel="noopener"`) dan **Unduh PDF** pada blok pratinjau `app/Views/mahasiswa/my-documents/detail.php` di sekitar `.student-doc-preview-box` (dan sinkronkan `href` tombol Buka PDF di fungsi JS `switchStudentDocVersion(ver)` saat versi diubah).
  2. Ubah `tests/Unit/MahasiswaAjukanDanDokumenSayaResponsiveTest.php` menjadi class `Tests\Unit\MahasiswaAjukanDanDokumenSayaResponsiveTest` dengan `runAll(): array` mengikuti `StaffSidebarAndTopbarTest.php`, dan ganti istilah `Reupload` pada komentar/pesan menjadi **Revisi Dokumen**.
  3. Jalankan `php bin/run-single-test.php tests/Unit/MahasiswaAjukanDanDokumenSayaResponsiveTest.php` dan verifikasi kelulusannya.
