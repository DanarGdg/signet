# 06: Verifikasi Regresi Penuh dan Pemeriksaan Visual Browser — Gelombang 2

**What to build:** Seluruh pembenahan **Gelombang 2 (Tiket 01–05)** terverifikasi lulus 100% secara mandiri melalui eksekusi penuh pengujian otomatis terhadap PostgreSQL nyata (tanpa data yatim) serta pemeriksaan visual responsif desktop dan mobile langsung di browser untuk seluruh menu **Staff TU** (tanpa bergantung pada selesainya Gelombang 1).

**Blocked by:** 02: Pembenahan Beranda & Antrean Dokumen (Paginasi, Versi, Modal, & UI), 03: Pembenahan Ajukan Dokumen, Pengajuan Saya, & Pengajuan Massal, 04: Pembenahan Buku Besar Arsip & Permintaan Dosen, 05: Pembenahan Template Surat, Jenis Dokumen, Riwayat & Log, & Verifikasi Dokumen

**Status:** ready-for-agent

- [ ] Seluruh pengujian otomatis baru untuk Gelombang 2 (Tiket 01–05) beserta seluruh suite regresi **Staff TU** eksisting lulus 100% secara mandiri terhadap PostgreSQL nyata tanpa meninggalkan data uji yatim (apabila Gelombang 1 sudah digabung pada branch yang sama, seluruh suite Gelombang 1 juga dipastikan tetap lulus 100%).
- [ ] Pemeriksaan visual di browser pada viewport desktop (`1440x900` dan `1280x800`) dan mobile (`375x812`) mengonfirmasi: tidak ada tabel terpotong pada **Pengajuan Massal**, **Pengajuan Saya** (`.flow-chain`), **Riwayat & Log**, maupun **Verifikasi Dokumen**; tidak ada prefiks ganda *"Jurusan Jurusan"* atau istilah menyimpang dari **GLOSSARY**; dan banner `.alert-error` tampil konsisten.
- [ ] Pengujian interaktif alur ujung-ke-ujung di browser mengonfirmasi: paginasi & pengunduhan versi `?v=` di **Antrean Dokumen**; pemindai penanda PDF di **Ajukan Dokumen**; filter tanggal/tahun/semester/drawer `Escape` di **Buku Besar Arsip**; filter/paginasi/timestamp nyata di **Permintaan Dosen**; kategori & toggle di **Jenis Dokumen**/**Template Surat**; serta tab/badge sinkron di **Riwayat & Log** dan **Verifikasi Dokumen** dengan nol console/JS error.
