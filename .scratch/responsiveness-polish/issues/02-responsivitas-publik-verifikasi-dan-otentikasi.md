# 02: Responsivitas Area Publik, Verifikasi Dokumen & Otentikasi

**What to build:** Menyempurnakan responsivitas seluruh halaman non-portal—halaman informasi publik (beranda, layanan, panduan, tentang, bantuan), halaman galat (`403`, `404`), layanan **Verifikasi Dokumen**, serta seluruh halaman **Otentikasi** (masuk, daftar, lupa kata sandi)—sehingga navigasi, tipografi, kartu, formulir, dan pratinjau hasil verifikasi nyaman dari ponsel `320px` hingga desktop `1440px+` tanpa mengubah desain visual desktop.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Layout publik memuat stylesheet responsif paling akhir setelah stylesheet halaman publik agar aturan responsif tidak tertimpa oleh gaya desktop.
- [x] Bilah navigasi publik beralih ke tombol menu hamburger mulai dari lebar tablet (`<= 992px`) selaras dengan drawer sidebar portal internal, sehingga tautan navigasi dan label institusi tidak pernah berdesakan pada rentang `769px–992px` dan tetap tampil utuh di desktop `> 992px`.
- [x] Halaman beranda, layanan, panduan, tentang, bantuan, dan galat (`403`, `404`) memiliki jarak tepi, ukuran judul, padding kartu/CTA, dan susunan tombol yang proporsional pada ponsel kecil (`320px–576px`) dengan nol luapan horizontal.
- [x] Halaman **Verifikasi Dokumen** menumpuk tab mode verifikasi, formulir pencarian kode maupun unggah PDF, lencana status terverifikasi, metadata dokumen, dan pratinjau PDF secara rapi pada tablet dan ponsel (`<= 992px` & `<= 576px`) dengan akses buka/unduh PDF yang jelas dan nol luapan horizontal hingga `320px`.
- [x] Halaman **Otentikasi** menggunakan tinggi viewport dinamis (`dvh` dengan fallback `vh`) dan menjaga bilah atas (tautan kembali & bantuan) serta kartu formulir tidak berdesakan atau terpotong pada lebar `320px–576px`.
- [x] Verifikasi langsung di browser lokal pada seluruh rute publik dan **Otentikasi** di viewport `320px`, `360px`, `768px`, `992px`, `1024px`, `1280px`, dan `1440px` serta pengujian fondasi layout publik lulus tanpa luapan horizontal maupun perubahan visual desktop.
