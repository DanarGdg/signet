# 08: Integrasi Penuh Data Basis Data pada Buku Besar Arsip, Katalog Templat, Permintaan Dosen, dan Detail Antrean Staff TU

**What to build:** Membersihkan seluruh sisa teks hardcoded, fallback angka tab, paginasi statis, indikator mendesak berbasis ID statis, dan fallback pejabat fiktif pada tampilan operasional **Staff TU** agar 100% merefleksikan data basis data nyata.

**Blocked by:** 01 (Pembersihan Kode Mati, Pintasan Pengujian UI, dan Penegakan Sesi Autentikasi), 04 (Penegakan Integritas Berkas Fisik dan Penghapusan Fallback Berkas Dummy)

**Status:** done

- [x] Halaman **Buku Besar Arsip** menampilkan nilai `cancel_reason` aktual dari basis data (tanpa teks statis `'Pemohon mengajukan ulang'`), menghilangkan angka fallback tab statis, dan menerapkan paginasi server berbasis kueri basis data.
- [x] Halaman katalog templat **Staff TU** menampilkan jumlah templat dinamis dari basis data, menerapkan paginasi basis data yang fungsional, dan menampilkan nama **Unit Akademik** sesuai akun **Staff TU** yang sedang login.
- [x] Halaman daftar **Tiket Permintaan Dosen** menghitung badge mendesak secara dinamis berdasarkan tanggal tenggat `needed_by` di basis data (bukan pengecekan `id == 3` hardcoded) serta menghapus seluruh nilai default contoh inline pada baris tabel.
- [x] Halaman detail antrean **Staff TU** menghapus fallback nama pejabat fiktif saat menampilkan **Tahapan Persetujuan Dokumen**, sambil mempertahankan peran fungsional `'Dosen Pembimbing'` pada layanan pemilihan posisi kustomisasi rute sesuai kontrak pengujian.
- [x] Pengujian unit tampilan dan model untuk **Buku Besar Arsip**, templat, **Tiket Permintaan Dosen**, dan kustomisasi rute lulus penuh tanpa regresi.
