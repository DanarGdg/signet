# 15: Staff TU Administrasi — Jenis Dokumen (Route Builder) dan Template Surat (Versi) Responsif

**What to build:** Membuat pengelolaan **Jenis Dokumen** (khusus **Staff TU Jurusan**, meliputi daftar, formulir tambah/ubah 2-kolom, pembangun **Rute Persetujuan Default**, kartu aturan pengeditan, serta pratinjau alur mahasiswa) dan pengelolaan **Template Surat** (daftar, modal unggah/riwayat, dan halaman riwayat versi beserta strip berkas) responsif dari ponsel hingga desktop sambil menjaga penuh aturan CSS yang diuji oleh suite Figma.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Halaman daftar **Jenis Dokumen** membungkus filter pencarian, pil tab status, baris terkunci sistem, dan tabel katalog agar tidak meluap pada `320px–992px`.
- [ ] Pada halaman tambah dan ubah **Jenis Dokumen**, tombol aksi header, grid 2-kolom, kartu pilihan radio alur penugasan, serta pembangun langkah **Rute Persetujuan Default** (termasuk *select* jabatan/aksi dan tombol hapus) membungkus atau bertumpuk rapi pada `<= 992px`, `<= 768px`, dan `<= 576px`.
- [ ] Halaman **Template Surat** dan halaman riwayat versinya menyusun header, bilah filter (`264px` dropdown adaptif di ponsel), kartu versi, strip informasi berkas + tombol aksi (`Jadikan versi aktif`, `Unduh`), serta modal unggah versi baru agar nyaman dipakai di layar kecil.
- [ ] Seluruh pengujian unit CSS dan penyelarasan Figma untuk **Jenis Dokumen** dan **Template Surat** tetap lulus 100% dan tampilan desktop (`> 1200px`) tidak berubah.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `c40a3fe` menambahkan aturan responsif di `public/css/staff.css`, `app/Views/staff/document-types/index.php`, dan `tests/Unit/StaffDocumentTypeAndTemplateResponsiveTest.php`. Namun ditemukan 4 masalah:
  1. **Selector Mismatch pada Route Builder (`public/css/staff.css` baris 4064):** CSS menargetkan `.route-step-select`, sedangkan `app/Views/staff/document-types/_route-builder.php` baris 100 & 108 menggunakan **`.route-pill-select`**. Akibatnya dropdown jabatan/aksi pada langkah rute dinamis tidak menjadi `width: 100%` di `<= 768px`.
  2. **Selector Mismatch pada Strip Versi Template (`public/css/staff.css` baris 4081 & 4118):** CSS menargetkan `.version-file-actions`, sedangkan `app/Views/staff/templates/versions.php` baris 101 menggunakan **`.version-actions-row`**. Akibatnya tombol `Jadikan versi aktif` dan `Unduh` tidak membungkus penuh di ponsel.
  3. **Tabel Katalog Tidak Memakai `.table-responsive`:** `app/Views/staff/document-types/index.php` baris 96 dan `app/Views/staff/templates/index.php` baris 50 masih memakai `<div style="border: 1px solid #DDE3EC; border-radius: 4px; overflow-x: auto; ...">` tanpa kelas `.table-responsive`.
  4. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/StaffDocumentTypeAndTemplateResponsiveTest.php` berbentuk skrip prosedural tanpa `namespace Tests\Unit;`, class `StaffDocumentTypeAndTemplateResponsiveTest`, dan `runAll(): array`, sehingga gagal di `bin/run-all-unit-tests.php`.
- **How to Fix:**
  1. Di `public/css/staff.css`, ubah `.route-step-select` menjadi **`.route-pill-select`** dan ubah `.version-file-actions` menjadi **`.version-actions-row`** (dan tambahkan `flex-wrap: wrap;` bila perlu).
  2. Tambahkan kelas `table-responsive` pada pembungkus tabel di `app/Views/staff/document-types/index.php` baris 96 dan `app/Views/staff/templates/index.php` baris 50 (dan pastikan dropdown `width: 264px` di `templates/index.php` baris 39 ikut responsif).
  3. Ubah `tests/Unit/StaffDocumentTypeAndTemplateResponsiveTest.php` menjadi class `Tests\Unit\StaffDocumentTypeAndTemplateResponsiveTest` dengan `runAll(): array` mengikuti pola `StaffDocumentTypeCssAndKeyComponentsTest.php`.
  4. Jalankan `php bin/run-single-test.php` pada `StaffDocumentTypeAndTemplateResponsiveTest.php`, `StaffDocumentTypeCssAndKeyComponentsTest.php`, dan `StaffTemplateVersionsFigmaAlignmentTest.php` sampai semuanya lulus `[OK]`.
