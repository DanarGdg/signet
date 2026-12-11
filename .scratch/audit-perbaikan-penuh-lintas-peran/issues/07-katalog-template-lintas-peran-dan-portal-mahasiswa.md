# 07: Katalog Template Lintas Peran (`/templates/*`) & Penyempurnaan Portal Mahasiswa

**What to build:** Memperbaiki katalog `/templates/*` agar dapat diakses seluruh peran terautentikasi dengan layout adaptif dan cakupan unit akurat (tanpa *fallback* hardcoded unit `2`), serta membereskan seluruh bug pengajuan, filter, tab, *pagination*, unduhan, dan tampilan pada portal **Mahasiswa**. *(Batas kepemilikan paralel: khusus katalog `/templates/*`, formulir pengajuan Mahasiswa, dan seluruh halaman Dokumen Saya / Dashboard Mahasiswa.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Katalog `/templates/*` dapat dibuka oleh **Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin** dengan layout sesuai peran pengguna; *fallback* hardcoded unit ID `2` dihapus (**Master Admin** melihat seluruh unit, peran lain sesuai cakupan unit/jurusannya); tombol *"Ajukan Dokumen"* hanya tampil bagi **Mahasiswa**; dan pencarian sinkron dengan filter kategori.
- [ ] Formulir pengajuan resmi **Mahasiswa** (`/submissions/create`) memvalidasi unit mahasiswa > 0 (termasuk **Pengajuan Bebas Template** `Lainnya`), menolak jenis `tanda_tangan_mandiri`, menyelaraskan predikat jalur langsung ke dosen antara tampilan dan simpan, serta menampilkan **Rute Persetujuan Default** secara akurat untuk peran generik **Dosen** dan `'Ketua Jurusan'`.
- [ ] Pada *Dokumen Saya*: daftar *Ditandatangani Sendiri* hanya memuat dokumen berstatus `signed`, mengaktifkan filter `Jenis dokumen`, dan menampilkan ukuran fisik berkas aktual (bukan `340 KB`); seluruh dropdown jenis dokumen terbatasi unit mahasiswa; pill kategori, kolom *Di ACC Oleh*, dan pencarian **Nomor Surat Resmi** pada *Selesai* akurat; tab duplikat *Diajukan*/*Diperiksa TU* digabung bersih; dan seluruh 4 halaman memakai *pagination* nyata dengan penghitung akurat.
- [ ] Pada halaman detail dokumen **Mahasiswa**: tombol *"Unduh PDF"* mengunduh file asli (tanpa `?inline=1`) dan pratinjau inline tidak mencatat log unduhan; blok kode mati penarikan Mahasiswa dihapus (selaras `GLOSSARY.md`); langkah belum tercapai pada dokumen ditolak/ditarik menampilkan `"Dihentikan"` (**ADR-0020**); label unit jurusan, info penarikan, `completed_at` deterministik, dan breadcrumb dokumen mandiri tampil akurat; serta metrik *Selesai* dashboard tidak mencampurkan dokumen mandiri.
- [ ] Pengujian portal **Mahasiswa** dan katalog `/templates/*` lintas peran lulus.
