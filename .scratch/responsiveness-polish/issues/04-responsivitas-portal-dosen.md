# 04: Responsivitas Portal Dosen

**What to build:** Memoles responsivitas seluruh antarmuka **Dosen**—beranda, daftar dan detail **Perlu Tindakan** (tanda tangan, ACC **Verifikator**, dan **Pengajuan Langsung ke Dosen**), alur **Tiket Permintaan Dosen** (daftar, buat, detail), **Riwayat**, **Tanda Tangan Mandiri**, serta pengaturan **Kredensial Penandatanganan**—sehingga tidak ada tabrakan bilah lengket, konflik gaya sebaris, maupun overflow dari `320px` hingga `1920px` tanpa mengubah visual desktop.

**Blocked by:** 01 (Fondasi Shell Portal, Topbar, Modal Aman, Kanvas Spesimen/PIN & Batas Ultrawide)

**Status:** done

- [x] Bilah aksi lengket di bagian bawah formulir buat **Tiket Permintaan Dosen** tetap sejajar dengan area konten (menghormati lebar sidebar) pada rentang `993px–1024px`, dan baru merentang penuh dari tepi kiri (`left: 0`) pada `<= 992px` saat sidebar beralih ke drawer.
- [x] Gaya sebaris yang mengalahkan aturan responsif pada tab status daftar **Tiket Permintaan Dosen**, nilai rata kanan pada baris detail **Tiket Permintaan Dosen**, serta keadaan kosong pada halaman **Riwayat** dipindahkan ke kelas semantik sehingga tata letak mobile bekerja tepat tanpa mengubah tampilan desktop.
- [x] Beranda **Dosen**, toolbar aksi massal, tabel daftar **Perlu Tindakan** (scroll horizontal terisolasi), halaman detail tindakan split-view pratinjau PDF (menumpuk vertikal dengan tinggi berbasis `dvh` dan tombol unduh jelas), serta modal tanda tangan/ACC dan PIN 6 digit bebas overflow dari `320px` hingga `1440px+`.
- [x] Alur **Tanda Tangan Mandiri** (termasuk kartu berkas tanpa indentasi miring saat menumpuk) serta halaman pengaturan spesimen tanda tangan dan keamanan PIN sisi **Dosen** bebas overflow dan nyaman digunakan pada perangkat sentuh hingga lebar `320px`.
- [ ] Verifikasi langsung di browser lokal dengan akun seeder **Dosen** melintasi matriks viewport `320px`, `360px`, `768px`, `992px`, `1024px`, `1280px`, dan `1440px` serta pengujian unit responsif **Dosen** (`DosenBerandaTindakanRiwayatResponsiveTest` & `DosenMintaSuratResponsiveTest`) lulus tanpa regresi.

## Comments

- **Implementasi & Unit Test (`c60b22f`, `0d25e99`):** Seluruh pemolesan kode, CSS responsif, dan perbaikan hasil ulasan kode (termasuk batas `100vw` / `90dvh` pada modal konfirmasi berhasil **Tiket Permintaan Dosen**) telah selesai dan lulus pengujian unit (`DosenBerandaTindakanRiwayatResponsiveTest` 28/28, `DosenMintaSuratResponsiveTest` 4/4).
- **Catatan Verifikasi Browser:** Butir verifikasi langsung di browser pada matriks `320px–1440px` belum dicentang karena sesi otomatisasi terblokir oleh gerbang CAPTCHA `/login` dan Chrome *remote debugging* yang belum aktif. Dapat diverifikasi manual atau pada tahap regresi final.
