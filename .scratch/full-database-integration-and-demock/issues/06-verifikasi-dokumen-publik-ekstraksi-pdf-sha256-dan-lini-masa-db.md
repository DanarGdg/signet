# 06: Verifikasi Dokumen Publik Autentik Berbasis Ekstraksi Kode PDF, Hash SHA-256, dan Lini Masa Basis Data

**What to build:** Mengubah layanan **Verifikasi Dokumen** publik menjadi 100% autentik berbasis basis data dan kriptografi berkas—menghapus pintasan `?state=` dan pengecekan manipulasi berbasis nama berkas, mengekstrak kode dokumen dari isi PDF untuk dibandingkan hash SHA-256-nya terhadap berkas sah di server/basis data, dan merender seluruh lini masa pengesahan dari basis data.

**Blocked by:** 05 (Penomoran Surat Resmi Berbasis Unit Akademik dan Hash SHA-256 Final pada Tanda Tangan Digital)

**Status:** done

- [x] Seluruh cabang simulasi parameter `?state=` pada halaman **Verifikasi Dokumen** dihapus sehingga tampilan selalu bergantung pada masukan pengguna (kode pelacakan/nomor surat atau unggahan PDF) dan hasil kueri basis data.
- [x] Pengecekan pada tab unggah PDF tidak lagi memeriksa kata `berbeda`/`tampered` pada nama berkas; sistem mengekstrak **Kode Pengajuan** atau **Nomor Surat Resmi** dari isi/tautan QR di dalam PDF (jika kode tidak diketik manual), mencari dokumen di basis data, dan membandingkan SHA-256 berkas unggahan terhadap berkas final sah di penyimpanan/basis data.
- [x] Berkas unggahan PDF yang teridentifikasi milik dokumen berstatus `signed` namun hash SHA-256-nya berbeda berstatus sebagai berkas yang telah dimodifikasi (*tampered*), berkas dengan hash cocok berstatus sah sesuai jalurnya (`pejabat`, `langsung_dosen`, atau `tanda_tangan_mandiri`), dan berkas/kode yang tidak terdaftar berstatus tidak ditemukan.
- [x] Antarmuka hasil **Verifikasi Dokumen** menghapus seluruh nama pejabat, unit, inisial, dan tanggal statis/hardcoded serta merender seluruh metadata pemohon, **Penandatangan**, **Verifikator**, dan lini masa **Tahapan Persetujuan Dokumen** langsung dari basis data.
- [x] Pengujian integrasi **Verifikasi Dokumen** memverifikasi PDF sah, PDF yang dimodifikasi 1 byte (dengan nama berkas asli), kode palsu, dan render lini masa DB tanpa regresi.
