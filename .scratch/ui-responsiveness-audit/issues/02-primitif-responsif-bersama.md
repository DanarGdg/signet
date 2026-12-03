# 02: Primitif Responsif Bersama (Tabel, Pratinjau PDF, Modal/Drawer, PIN 6-Digit, dan Grid Metrik)

**What to build:** Menyediakan komponen dan kelas utilitas responsif bersama agar seluruh tiket peran berikutnya tinggal memakai pola yang seragam: pembungkus gulir tabel yang konsisten dengan petunjuk gulir dan *tooltip* aman di perangkat sentuh, kontainer pratinjau PDF `<iframe>` dengan tinggi adaptif plus bilah aksi **Buka PDF / Unduh**, pembatasan lebar/tinggi aman `100dvh` untuk modal serta laci geser, penyesuaian ukuran 6 kotak **PIN** untuk layar `320px–360px`, dan kelas helper grid metrik serta baris pasangan kunci-nilai yang menumpuk otomatis di layar kecil.

**Blocked by:** 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler

**Status:** ready-for-agent

- [ ] Pembungkus gulir tabel bersama menjaga gulir horizontal terisolasi di dalam wadah tabel dengan padding sel lebih ringkas pada `<= 768px`, petunjuk visual gulir horizontal, serta *tooltip* tombol aksi yang tidak terpotong batas gulir atau mengganggu perangkat sentuh.
- [ ] Kelas pembungkus pratinjau PDF menyediakan tinggi `<iframe>` responsif untuk tablet dan ponsel (`420px–500px`) serta bilah aksi **Buka PDF / Unduh** yang selalu terlihat dan mudah ditekan pada layar kecil.
- [ ] Seluruh varian modal bersama dan laci geser (*drawer*) dibatasi agar tidak melebihi lebar layar (`<= 100vw`) dan tinggi `100dvh` dengan isi yang dapat digulir secara internal serta tombol header/footer tetap terjangkau.
- [ ] Komponen input **PIN** 6 digit menskalakan lebar kotak dan jarak antar-kotak secara proporsional pada `<= 576px` sehingga seluruh 6 digit muat di layar `320px–360px` tanpa luapan horizontal.
- [ ] Kelas utilitas bersama untuk grid kartu metrik (`4 → 2 → 1` kolom), tata letak 2-kolom utama + bilah samping (`<= 1200px` / `<= 992px`), dan baris detail kunci-nilai (`<= 576px` bertumpuk) tersedia dan terdokumentasi di stylesheet global tanpa mengubah tampilan desktop `> 1200px`.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `4bc5858` sudah menambahkan primitif responsif di `public/css/responsive.css` dan menambahkan `tests/Unit/ResponsivePrimitivesTest.php` (masih berstatus *untracked* di working tree). Namun ditemukan 2 hal:
  1. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/ResponsivePrimitivesTest.php` masih berupa skrip prosedural tanpa `namespace Tests\Unit;`, class `ResponsivePrimitivesTest`, dan metode `runAll(): array`, serta mendefinisikan fungsi global `assert_true()` yang sama dengan `ResponsiveFoundationAndMobileShellTest.php`. Akibatnya `php bin/run-single-test.php tests/Unit/ResponsivePrimitivesTest.php` gagal dengan `Class "Tests\Unit\ResponsivePrimitivesTest" not found`.
  2. **Primitif Tidak Terpakai (Speculative Generality):** Kelas `.detail-kv-row`, `.pdf-preview-wrapper`, `.pdf-preview-frame`, `.pdf-preview-actions`, dan `.notification-drawer` di `public/css/responsive.css` (baris 24–65, 98–103) tidak dipakai oleh view mana pun karena tiket hilir membuat kelas terpisah.
- **How to Fix:**
  1. Ubah `tests/Unit/ResponsivePrimitivesTest.php` menjadi class `Tests\Unit\ResponsivePrimitivesTest` dengan metode `runAll(): array` mengikuti pola `tests/Unit/StaffSidebarAndTopbarTest.php` (gunakan method private `$this->assertTrue(...)`, bukan fungsi global), lalu *stage/commit* berkas test tersebut.
  2. Bersihkan atau dokumentasikan pemakaian kelas primitif yang memang digunakan lintas tiket (`.metric-grid`, `.layout-two-col`, `.table-responsive`, `.modal-dialog`, `.pin-boxes-*`, `.pin-digit-*`), dan hapus primitif yatim (`.notification-drawer` jika tidak ada, atau pastikan tiket `07`/`08`/`09`/`13`/`14` benar-benar memanfaatkan primitif bersama daripada menduplikasi CSS).
  3. Jalankan `php bin/run-single-test.php tests/Unit/ResponsivePrimitivesTest.php` dan pastikan lulus `[OK]`.
