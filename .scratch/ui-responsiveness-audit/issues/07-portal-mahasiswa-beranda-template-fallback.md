# 07: Portal Mahasiswa — Beranda, Katalog & Detail Template, dan Pratinjau Fallback A4

**What to build:** Memastikan halaman Beranda **Mahasiswa**, katalog **Jenis Dokumen** / template, halaman detail template (beserta stepper **Rute Persetujuan Default**, aturan pengeditan, dan pratinjau berkas), serta tampilan pratinjau *fallback* dokumen berukuran A4 berskala fluida dan dapat digunakan dengan nyaman dari ponsel hingga desktop.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Pada Beranda **Mahasiswa**, grid aksi cepat bertransisi `3 → 2 → 1` kolom secara konsisten di tablet dan ponsel, dan tabel ringkasan dokumen memakai pembungkus gulir aman tanpa luapan halaman.
- [ ] Pada katalog template, bilah pencarian, pil filter kategori, dan grid kartu template beradaptasi `3 → 2 → 1` kolom hingga layar `360px`.
- [ ] Pada detail template **Mahasiswa**, kelompok tombol aksi header, pratinjau berkas + kontrol **Buka / Unduh**, kartu aturan pengeditan, serta kolom kanan stepper **Rute Persetujuan Default** (`374px` pada desktop) bertumpuk bersih pada `<= 992px` dan `<= 576px`.
- [ ] Halaman pratinjau *fallback* dokumen (yang memakai lebar A4 `794px` pada desktop) menskalakan kontainer dan menumpuk grid 2-kolomnya menjadi 1 kolom di layar kecil (`<= 768px`) agar seluruh rincian surat dan data pemohon terbaca tanpa memotong tepi layar.
- [ ] Pengujian unit katalog serta detail template **Mahasiswa** tetap lulus dengan tampilan desktop `> 1200px` utuh.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Commit `6285fad` sudah membuat `app/Views/documents/fallback-preview.php` responsif serta menambahkan kelas `.template-preview-iframe` pada `app/Views/mahasiswa/templates/detail.php`. Namun ada 1 kebutuhan spec yang masih terlewat:
  - **Bilah Aksi PDF Seluler (`Buka PDF / Unduh PDF`) Hilang pada Detail Template:** Spec Decision 5 dan kriteria tiket ini mewajibkan setiap pratinjau PDF `<iframe>` dipasangkan dengan kontrol **Buka / Unduh** yang jelas pada layar kecil. Pada `app/Views/mahasiswa/templates/detail.php` baris 312–318 (`<?php if ($canPreviewInline): ?>`), hanya `<iframe class="template-preview-iframe">` yang dirender tanpa tombol **Buka PDF** di tab baru dan **Unduh PDF** tepat di area pratinjau untuk pengguna ponsel (tombol unduh di header atas sudah berada di luar area gulir pratinjau).
- **How to Fix:**
  1. Pada `app/Views/mahasiswa/templates/detail.php` di dalam blok `<?php if ($canPreviewInline): ?>` (tepat di atas atau di bawah `<iframe class="template-preview-iframe">`), tambahkan bilah aksi pratinjau PDF (`.pdf-preview-actions` atau bilah responsif serupa yang tampil pada `<= 768px` / selalu rapi) berisi tautan **Buka PDF** (`href="<?= e($previewUrl) ?>" target="_blank" rel="noopener noreferrer"`) dan **Unduh PDF** (`href="<?= e($downloadUrl) ?>"`).
  2. Pastikan juga grup tombol header (`.btn-detail-back`, `.btn-detail-submit`, `.btn-detail-download`) pada `mahasiswa/templates/detail.php` membungkus bersih (`flex-wrap: wrap` / lebar penuh) pada `<= 576px`.
  3. Jalankan `php bin/run-single-test.php tests/Unit/StudentTemplateCatalogViewTest.php`, `MahasiswaTemplateDetailPreviewCanvasTest.php`, dan `MahasiswaTemplateDetailRulesAndStepperTest.php` untuk memastikan lulus.
