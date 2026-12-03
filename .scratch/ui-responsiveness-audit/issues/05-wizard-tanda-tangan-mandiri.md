# 05: Wizard 3-Tahap Tanda Tangan Mandiri Responsif (Mahasiswa & Dosen)

**What to build:** Membuat alur wizard 3-tahap **Tanda Tangan Mandiri** (Tahap 1 unggah berkas PDF + kolom tips, Tahap 2 pratinjau dokumen PDF + konfirmasi **PIN** 6 digit, dan Tahap 3 hasil akhir + unduh/verifikasi) responsif dari `360px` (aman di `320px`) hingga desktop di kedua portal (**Mahasiswa** dan **Dosen**).

**Blocked by:** 04: Beranda Tanda Tangan Mandiri Responsif (Mahasiswa & Dosen)

**Status:** ready-for-agent

- [ ] Header stepper 3-tahap dapat digulir/disesuaikan rapi pada `<= 768px` dan `<= 576px` tanpa memotong label atau ikon tahap.
- [ ] Pada Tahap 1, kolom formulir unggah dan kolom samping tips/ketentuan (`301.53px` pada desktop) bertumpuk pada `<= 992px`, kartu berkas terunggah membungkus nama berkas panjang (`word-break`) di atas tombol aksi pada layar sempit, dan grid pilihan posisi 3-kolom turun menjadi 1 kolom pada `<= 768px`.
- [ ] Pada Tahap 2 dan Tahap 3, header pratinjau beserta tombol aksi bertumpuk rapi pada `<= 768px`, pratinjau `<iframe>` menggunakan tinggi responsif (`420px–500px` di ponsel) disertai bilah aksi **Buka PDF / Unduh**, dan pratinjau simulasi kertas tidak meluap di layar kecil.
- [ ] Modal konfirmasi **PIN** 6-digit dan kotak atestasi hukum menyesuaikan padding dan lebar agar keenam kotak **PIN** muat bersih pada layar `320px–360px` tanpa luapan horizontal, baik di portal **Mahasiswa** maupun **Dosen**.
- [ ] Pengujian unit **Tanda Tangan Mandiri** tetap lulus dan tampilan desktop (`> 1200px`) terjaga.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `064189a` sudah menambahkan `.wizard-step1-layout`, `.wizard-step3-layout`, `.wizard-pdf-mobile-bar`, `.wizard-pin-modal-dialog`, dan media query `<= 992px`, `<= 768px`, `<= 576px` secara simetris pada `app/Views/mahasiswa/self-sign/create.php` dan `app/Views/dosen/tanda-tangan-sendiri/create.php`. Namun ditemukan 2 hal:
  1. **Grid Pilihan Posisi 3-Kolom Belum Runtuh (Spec Gap):** `.position-options-grid` pada `public/css/self-sign.css` baris 820 masih `grid-template-columns: repeat(3, 1fr);` tanpa aturan `@media (max-width: 768px)` untuk menjadikannya 1 kolom (`grid-template-columns: 1fr;`).
  2. **Duplikasi Markup Tombol/Wrapper antar Role (Standards — Duplicated Code):** Blok aksi Tahap 1/2/3 (`wizard-pdf-mobile-bar`, modal PIN) diduplikasi identik antara view **Mahasiswa** dan **Dosen**; minimal pastikan aturan CSS `.position-options-grid` ikut ditambahkan agar perilaku kedua portal konsisten (atau ekstrak partial bersama bila memungkinkan tanpa mengganggu view test).
- **How to Fix:**
  1. Pada `public/css/self-sign.css` di dalam `@media (max-width: 768px)`, tambahkan `.position-options-grid { grid-template-columns: 1fr; }` sehingga pilihan posisi 3-kolom turun menjadi 1 kolom di ponsel.
  2. Periksa juga baris `#step1FileCard` dan tombol aksi footer Tahap 1 di kedua file (`mahasiswa/self-sign/create.php` dan `dosen/tanda-tangan-sendiri/create.php`) agar tombol `Batal` + `Lanjut ke Konfirmasi PIN` terbungkus rapi (`flex-wrap: wrap`) pada `<= 576px`.
  3. Jalankan `php bin/run-single-test.php tests/Unit/MahasiswaSelfSignTest.php` dan `php bin/run-single-test.php tests/Unit/TandaTanganMandiriFullIntegrationTest.php` (saat PostgreSQL aktif) serta verifikasi kedua portal di `320px–1440px`.
