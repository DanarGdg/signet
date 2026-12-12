# 03: Responsivitas Portal Mahasiswa

**What to build:** Memoles responsivitas seluruh antarmuka **Mahasiswa**—dasbor, formulir ajukan dokumen (termasuk **Pengajuan Bebas Template** dengan penyusun **Usulan Alur**), seluruh tab dokumen saya (*Dalam Proses*, *Ditolak/Perlu Revisi*, *Selesai*, *Ditandatangani Sendiri*) beserta detail dokumen, katalog dan detail template surat, **Tanda Tangan Mandiri**, serta pengaturan **Kredensial Penandatanganan**—agar seluruh alur nyaman dari `320px` hingga `1920px` tanpa mengubah visual desktop.

**Blocked by:** 01 (Fondasi Shell Portal, Topbar, Modal Aman, Kanvas Spesimen/PIN & Batas Ultrawide)

**Status:** done

- [x] Dasbor **Mahasiswa** dan halaman daftar dokumen saya tidak lagi terkunci gaya sebaris pada ukuran judul utama, padding kartu, dan tombol CTA, sehingga skalanya merapat rapi pada `<= 768px` dan `<= 576px` sembari tetap identik di desktop.
- [x] Pada formulir ajukan dokumen mode **Pengajuan Bebas Template**, setiap baris penyusun **Usulan Alur** (nomor urut, lencana **Penanda Sistem** bernomor, dropdown pemilihan **Penandatangan**, dan tombol naik/turun/hapus) membungkus rapi pada layar `<= 576px` sehingga dropdown tetap lebar penuh dan tombol aksi mudah disentuh tanpa overflow hingga `320px`.
- [x] Bilah filter **Jenis Dokumen** dan pencarian pada seluruh tab daftar dokumen saya menyesuaikan lebar penuh pada ponsel `320px–576px` (tanpa lebar tetap yang meluap), dan seluruh tabel dokumen tetap bergulir horizontal secara terisolasi tanpa meluapkan halaman.
- [x] Halaman detail dokumen **Mahasiswa** menumpuk baris label-nilai metadata secara vertikal pada `<= 576px`, menerapkan tinggi pratinjau PDF berbasis `dvh` secara konsisten di seluruh rentang mobile dan tablet kecil (`<= 768px`), serta menjaga tombol buka/unduh PDF mudah dijangkau.
- [x] Katalog dan detail template surat, wizard **Tanda Tangan Mandiri** (termasuk kartu berkas tahap unggah tanpa indentasi miring saat menumpuk dan stepper empat tahap), serta halaman pengaturan spesimen tanda tangan dan PIN 6 digit bekerja mulus tanpa luapan horizontal dari `320px` hingga `1440px+`.
- [x] Verifikasi langsung di browser lokal dengan akun seeder **Mahasiswa** melintasi matriks viewport `320px`, `360px`, `768px`, `1024px`, `1280px`, dan `1440px` serta pengujian unit responsif **Mahasiswa** (`MahasiswaAjukanDanDokumenSayaResponsiveTest`) lulus tanpa regresi.
