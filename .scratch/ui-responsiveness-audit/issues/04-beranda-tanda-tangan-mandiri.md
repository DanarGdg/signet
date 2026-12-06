# 04: Beranda Tanda Tangan Mandiri Responsif (Mahasiswa & Dosen)

**What to build:** Membuat halaman utama **Tanda Tangan Mandiri** (beserta kartu status **Kredensial Penandatanganan**, banner peringatan belum terkonfigurasi, langkah cara kerja 3 tahap, dan tabel riwayat terbaru beserta paginasinya) responsif dari ponsel ke desktop secara identik di portal **Mahasiswa** dan portal **Dosen**.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler, 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**Status:** done

- [x] Gaya sebaris pembungkus lebar tetap pada kolom kanan kartu **Kredensial Penandatanganan** diekstrak ke kelas CSS agar menumpuk penuh (`100%`) di bawah kolom kiri pada `<= 992px` baik di halaman **Mahasiswa** maupun **Dosen**.
- [x] Header halaman **Tanda Tangan Mandiri** beserta tombol CTA utama dan banner peringatan kredensial belum terkonfigurasi bertumpuk rapi di layar `<= 768px` dan `<= 576px` dengan tombol lebar penuh yang mudah ditekan.
- [x] Kartu 3 langkah cara kerja beradaptasi bersih dari desktop ke tablet dan ponsel (`<= 768px` / `<= 576px`), dan tabel riwayat terbaru beserta footer paginasi berada di dalam kontainer gulir aman tanpa memicu luapan halaman.
- [x] Baik portal **Mahasiswa** maupun **Dosen** terverifikasi memiliki perilaku responsif yang setara dengan tampilan desktop `> 1200px` tetap utuh.

## Comments

### Hasil Code Review
- **Status Review:** **PASS** (commit `e11a2a9`). Ekstraksi `.selfsign-right-col`, `.selfsign-header-action`, `.selfsign-pagination-footer`, serta media query `<= 992px` dan `<= 576px` pada `public/css/self-sign.css` diterapkan secara konsisten untuk view **Mahasiswa** dan **Dosen** tanpa merusak tampilan desktop.
