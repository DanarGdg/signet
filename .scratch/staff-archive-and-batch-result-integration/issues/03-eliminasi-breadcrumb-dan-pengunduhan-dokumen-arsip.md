# 03: Eliminasi Breadcrumb & Pengunduhan Dokumen Resmi di Arsip Surat

**What to build:** Menghapus navigasi breadcrumb di atas judul "Arsip Surat" sesuai desain acuan Figma Frame `#285:6897`, serta mengaktifkan pengunduhan berkas fisik dokumen resmi bertanda tangan digital melalui tautan langsung ke layanan pengunduhan pada tabel arsip, menggantikan dialog alert dummy.

**Blocked by:** 02: Perluasan Skema Buku Besar Arsip & Visibilitas Tab 'Menunggu TTD'

**Status:** done

- [x] Menghapus elemen `<nav class="breadcrumb-nav">` di atas judul halaman utama "Arsip Surat" sehingga tata letak bersih dan presisi sesuai Figma Frame `#285:6897`.
- [x] Mengubah tombol ikon unduh dokumen pada setiap baris tabel arsip agar mengarah langsung ke endpoint resmi institusi `/documents/download/{id}`.
- [x] Menghilangkan kode JavaScript `alert('Mengunduh berkas...')` sehingga klik pada tombol unduh memicu pengunduhan berkas fisik PDF nyata ke peramban pengguna.
