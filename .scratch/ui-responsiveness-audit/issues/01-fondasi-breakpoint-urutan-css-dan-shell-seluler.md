# 01: Fondasi Sistem Breakpoint 4-Tingkat, Urutan Muat CSS, dan Shell Navigasi Seluler

**What to build:** Menyatukan seluruh tata letak peran (**Mahasiswa**, **Dosen**, **Staff TU**, **Master Admin**, **Autentikasi**, dan tata letak **Publik**) pada sistem empat breakpoint standar (`1200px`, `992px`, `768px`, `576px`), memastikan stylesheet responsif global selalu dimuat setelah stylesheet khusus halaman, memperbaiki navigasi laci seluler (*off-canvas sidebar* beserta *backdrop*, pengunci gulir tubuh halaman, serta penutupan via tombol Escape atau klik tautan), dan membuat topbar (*breadcrumb* dan popover **Notifikasi**) aman tanpa luapan di layar ponsel hingga `320px`.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Seluruh tata letak peran memuat stylesheet responsif global setelah stylesheet khusus modul sehingga aturan layar kecil tidak tertimpa urutan kaskade CSS.
- [ ] Pada viewport `<= 992px`, tombol menu topbar mengaktifkan *off-canvas sidebar* sekaligus mengaktifkan lapisan *backdrop* gelap dan mengunci gulir tubuh halaman di belakangnya; mengetuk *backdrop*, menekan `Escape`, atau memilih menu menutup laci kembali.
- [ ] Popover **Notifikasi** di topbar memiliki lebar responsif yang tidak meluap keluar sisi kiri layar pada ponsel `320px–390px`, dan *breadcrumb* panjang terpotong rapi dengan elipsis pada `<= 576px` tanpa mendorong elemen topbar lain keluar layar.
- [ ] Tata letak **Publik** (header, kontainer utama, dan footer) beradaptasi rapi pada layar tablet dan ponsel (`<= 992px`, `<= 768px`, `<= 576px`) tanpa padding horizontal berlebihan.
- [ ] Tampilan desktop (`> 1200px`) tetap identik dengan rancangan Figma yang ada dan seluruh rangkaian pengujian unit terkait sidebar serta topbar lulus.

## Comments

### Hasil Code Review & Revisi Diperlukan
- **Status Review:** **NEEDS REVISION**
- **Context:** Implementasi pada commit `bfed132` sudah memperbaiki urutan muat `responsive.css` di seluruh layout, fungsi `openMobileSidebar`/`closeMobileSidebar`/`toggleMobileSidebar` di `public/js/app.js`, serta responsivitas `.public-*`, `.notif-dropdown-menu`, dan `.breadcrumb-current`. Namun ditemukan 3 masalah saat code review:
  1. **Unit Test Runner Failure (Standards Hard Violation):** `tests/Unit/ResponsiveFoundationAndMobileShellTest.php` ditulis sebagai skrip prosedural tanpa `namespace Tests\Unit;`, class `ResponsiveFoundationAndMobileShellTest`, dan metode `runAll(): array`. Saat dijalankan via `php bin/run-single-test.php` atau `php bin/run-all-unit-tests.php`, runner gagal dengan `Fatal error: Class "Tests\Unit\ResponsiveFoundationAndMobileShellTest" not found`.
  2. **Duplikasi & Konflik `!important` pada `.public-*` di `public/css/responsive.css`:** Aturan `.public-header`, `.public-main`, dan `.public-footer` muncul di dua tempat (baris 223–411 menggunakan `!important`, lalu didefinisikan ulang di baris 454–556 tanpa `!important`). Akibatnya, rule `.public-header { padding: 12px !important; }` di baris 397 menimpa `.public-header { padding: 12px 16px; }` di baris 542.
  3. **Regresi `.auth-card` di `public/css/responsive.css` (baris 392–394):** Aturan `@media (max-width: 576px) { .auth-card { padding: 28px 20px; } }` memberi padding luar ke kartu login (`auth/login.php`), sehingga strip teal `.auth-instruction-strip` dan `.auth-card-footer` tidak lagi full-bleed di dalam kartu pada layar ponsel.
- **How to Fix:**
  1. Bungkus `tests/Unit/ResponsiveFoundationAndMobileShellTest.php` ke dalam `namespace Tests\Unit; class ResponsiveFoundationAndMobileShellTest { public function runAll(): array { ... } }` mengikuti pola `tests/Unit/StaffSidebarAndTopbarTest.php` (dan hapus duplikasi `assert_true` global agar aman jika dimuat bersama test lain).
  2. Hapus blok duplikat `.public-header`, `.public-main`, `.public-footer` di bagian atas media query `public/css/responsive.css` (baris 223–229, 328–338, 396–411) dan konsolidasikan seluruh aturan tata letak publik pada satu blok bersih di bagian publik (atau gunakan satu set media query tanpa `!important` yang saling menimpa).
  3. Hapus `.auth-card { padding: 28px 20px; }` dari `public/css/responsive.css` baris 392–394 (biarkan padding internal kartu autentikasi diatur oleh `public/css/auth.css`).
  4. Jalankan `php bin/run-single-test.php tests/Unit/ResponsiveFoundationAndMobileShellTest.php` dan `php bin/run-single-test.php tests/Unit/StaffSidebarAndTopbarTest.php` hingga keduanya `[OK]`.
