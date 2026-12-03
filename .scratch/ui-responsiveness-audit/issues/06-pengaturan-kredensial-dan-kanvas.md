# 06: Pengaturan Kredensial Penandatanganan dan Perlindungan Kanvas Tanda Tangan

**What to build:** Menyempurnakan responsivitas halaman pengaturan **Tanda Tangan Saya** dan **Keamanan PIN** untuk **Mahasiswa** dan **Dosen** di bawah `1100px` (`<= 768px` dan `<= 576px`), sekaligus memperbaiki pengendali kanvas tanda tangan agar goresan yang sedang digambar pengguna tidak terhapus saat ukuran viewport berubah di peramban seluler (seperti bilah alamat yang muncul/sembunyi ketika halaman digulir).

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** ready-for-agent

- [ ] Tata letak pengaturan **Tanda Tangan Saya** dan **Keamanan PIN** pada `<= 768px` dan `<= 576px` menumpuk tab gambar/unggah, area *dropzone*, baris pratinjau gambar, petunjuk kanvas, serta footer tombol simpan tanpa luapan pada layar `320px–576px`.
- [ ] Pengendali kanvas tanda tangan menyimpan dan menggambar ulang citra kanvas ketika peristiwa `resize` memicu penyesuaian dimensi kanvas, sehingga goresan pengguna tidak hilang saat orientasi berubah atau *browser chrome* seluler bergeser.
- [ ] Kotak input **PIN** 6 digit dan daftar persyaratan keamanan PIN tampil rapi pada layar `320px–360px` di halaman pengaturan **Mahasiswa** maupun **Dosen**.
- [ ] Tampilan desktop (`> 1200px`) dan pengujian unit pengaturan kredensial tetap hijau.

## Comments

### Hasil Code Review & Catatan Tindak Lanjut
- **Status Review:** **NEEDS COMMIT & VERIFICATION** (perubahan teknis di `public/css/pengaturan.css` dan `public/js/pengaturan.js` sudah sesuai spesifikasi, tetapi masih berupa *uncommitted working tree changes*).
- **Context:** `public/css/pengaturan.css` telah menambahkan aturan `@media (max-width: 768px)`, `@media (max-width: 576px)`, dan `@media (max-width: 360px)` untuk tab, dropzone, preview, footer, dan kotak PIN; `public/js/pengaturan.js` baris 52–85 telah menjaga goresan kanvas melalui `snapshot` dan pengecekan ukuran target sebelum mereset `canvas.width`.
- **How to Fix:**
  1. Pastikan kelas layout `.sig-layout` di `pengaturan.css` juga selaras dengan sistem 4-tier (saat ini `pengaturan.css` memakai `@media (max-width: 1100px)` di baris 86 & 594—ubah ke `@media (max-width: 1200px)` atau `<= 992px` agar konsisten dengan Ticket 01).
  2. Commit perubahan `public/css/pengaturan.css` dan `public/js/pengaturan.js`, lalu verifikasi langsung di halaman pengaturan **Mahasiswa** dan **Dosen** bahwa goresan kanvas tidak hilang saat viewport di-resize.
