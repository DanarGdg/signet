# 03: Integrasi Penuh Tanda Tangan Mandiri dan Kredensial Penandatanganan

**What to build:** Menyelaraskan fitur **Tanda Tangan Mandiri** untuk **Dosen** dan **Mahasiswa** agar 100% bersumber dari basis data nyata—tanpa dokumen mockup ketika riwayat kosong, tanpa gambar spesimen prototipe bawaan, tanpa ID **Jenis Dokumen** statis, dan tanpa nomor pelacakan dummy pratinjau.

**Blocked by:** 01 (Pembersihan Kode Mati, Pintasan Pengujian UI, dan Penegakan Sesi Autentikasi)

**Status:** done

- [x] Halaman **Tanda Tangan Mandiri** milik **Dosen** menampilkan *empty state* asli ketika belum ada riwayat dokumen mandiri di basis data (seluruh daftar dokumen mockup fiktif dihapus).
- [x] Tampilan kartu **Kredensial Penandatanganan** pada halaman **Tanda Tangan Mandiri** **Dosen** dan **Mahasiswa** hanya menampilkan spesimen tanda tangan nyata milik pengguna dari basis data, dan menampilkan kondisi belum diatur bila berkas spesimen belum tersedia (tanpa fallback gambar prototipe).
- [x] Proses pengesahan **Tanda Tangan Mandiri** untuk **Dosen** dan **Mahasiswa** menyelesaikan **Jenis Dokumen** aktif berkategori `tanda_tangan_mandiri` secara dinamis dari basis data, bukan ID angka hardcoded.
- [x] Pratinjau setelah unggah berkas pada wizard **Tanda Tangan Mandiri** tidak lagi menggunakan nomor pelacakan dummy hardcoded (`512` / `413`).
- [x] Pengujian unit **Tanda Tangan Mandiri** untuk **Dosen** dan **Mahasiswa** memverifikasi kondisi riwayat kosong, kredensial kosong/terisi, dan pengesahan dokumen penuh terhadap basis data aktif.
