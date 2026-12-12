# 01: Fondasi Shell Portal, Topbar, Modal Aman, Kanvas Spesimen/PIN & Batas Ultrawide

**What to build:** Menyempurnakan fondasi responsif bersama yang digunakan oleh seluruh portal terautentikasi (**Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin**) agar bilah atas (*topbar*), *breadcrumb*, modal *centered dialog*, batas lebar konten di layar ultrawide, target sentuh perangkat *coarse pointer*, serta kanvas spesimen **Kredensial Penandatanganan** dan input PIN 6 digit bekerja mulus dari ponsel `320px` hingga monitor desktop `1920px+` tanpa mengubah tampilan desktop standar (`1280px–1440px`).

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Pada viewport `<= 576px` hingga `320px`, jarak elemen bilah atas (*topbar*) merapat secara proporsional sehingga tombol drawer sidebar, *breadcrumb* ber-elipsis, tombol **Notifikasi** beserta dropdown-nya, dan avatar pengguna tidak berdesakan maupun menyebabkan luapan horizontal halaman.
- [x] Pada layar desktop standar (`1280px–1440px`), tata letak dan proporsi konten di seluruh portal tetap identik 100% dengan desain saat ini, sedangkan pada monitor lebar (`>= 1600px` / `1920px`) halaman yang sebelumnya melebar penuh tertahan rapi pada batas lebar maksimal terpusat (hingga `1440px` untuk konten umum dan hingga `1600px` untuk halaman tabel padat) tanpa menyusutkan modul yang sudah memiliki batas lebar lebih kecil.
- [x] Seluruh modal *centered dialog* bersama dibatasi aman dalam lebar layar (`100vw`) dan tinggi viewport dinamis (`90dvh`) dengan bagian isi dapat digulir (*scrollable*) serta tombol aksi footer tertata rapi di layar ponsel `<= 576px`.
- [x] Pada perangkat sentuh (`pointer: coarse`), tombol kontrol utama shell (seperti tombol toggle drawer sidebar dan tombol tutup modal) memiliki area sentuh nyaman minimal `44x44px` tanpa mengganggu tampilan desktop *fine pointer*.
- [x] Kanvas gambar spesimen tanda tangan (**Kredensial Penandatanganan** & **Tanda Tangan Mandiri**) mempertahankan `touch-action: none` serta hanya menginisialisasi ulang dimensi bitmap ketika lebar kontainer benar-benar berubah (mengabaikan peristiwa resize vertikal dari bilah alamat browser mobile agar goresan tidak hilang atau terdistorsi), dan input PIN 6 digit muat rapi tanpa overflow hingga lebar `320px`.
- [x] Pengujian unit fondasi responsif (`ResponsiveFoundationAndMobileShellTest` & `ResponsivePrimitivesTest`) dan pengecekan visual browser lokal pada shell portal melintasi viewport `320px`, `360px`, `768px`, `1024px`, `1280px`, `1440px`, dan `1920px` lulus tanpa luapan horizontal.
