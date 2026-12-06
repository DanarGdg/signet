# 06: Verifikasi Regresi Penuh dan Pemeriksaan Visual Browser — Gelombang 2

**What to build:** Seluruh pembenahan **Gelombang 2 (Tiket 01–05)** terverifikasi lulus 100% secara mandiri melalui eksekusi penuh pengujian otomatis terhadap PostgreSQL nyata (tanpa data yatim) serta pemeriksaan visual responsif desktop dan mobile langsung di browser untuk seluruh menu **Staff TU** (tanpa bergantung pada selesainya Gelombang 1).

**Blocked by:** 02: Pembenahan Beranda & Antrean Dokumen (Paginasi, Versi, Modal, & UI), 03: Pembenahan Ajukan Dokumen, Pengajuan Saya, & Pengajuan Massal, 04: Pembenahan Buku Besar Arsip & Permintaan Dosen, 05: Pembenahan Template Surat, Jenis Dokumen, Riwayat & Log, & Verifikasi Dokumen

**Status:** done

- [x] Seluruh pengujian otomatis baru untuk Gelombang 2 (Tiket 01–05) beserta seluruh suite regresi **Staff TU** eksisting lulus 100% secara mandiri terhadap PostgreSQL nyata tanpa meninggalkan data uji yatim (apabila Gelombang 1 sudah digabung pada branch yang sama, seluruh suite Gelombang 1 juga dipastikan tetap lulus 100%).
- [x] Pemeriksaan visual di browser pada viewport desktop (`1440x900` dan `1280x800`) dan mobile (`375x812`) mengonfirmasi: tidak ada tabel terpotong pada **Pengajuan Massal**, **Pengajuan Saya** (`.flow-chain`), **Riwayat & Log**, maupun **Verifikasi Dokumen**; tidak ada prefiks ganda *"Jurusan Jurusan"* atau istilah menyimpang dari **GLOSSARY**; dan banner `.alert-error` tampil konsisten.
- [x] Pengujian interaktif alur ujung-ke-ujung di browser mengonfirmasi: paginasi & pengunduhan versi `?v=` di **Antrean Dokumen**; pemindai penanda PDF di **Ajukan Dokumen**; filter tanggal/tahun/semester/drawer `Escape` di **Buku Besar Arsip**; filter/paginasi/timestamp nyata di **Permintaan Dosen**; kategori & toggle di **Jenis Dokumen**/**Template Surat**; serta tab/badge sinkron di **Riwayat & Log** dan **Verifikasi Dokumen** dengan nol console/JS error.
- [x] **Revisi Code Review:**
  - [x] Perbaiki teardown pengujian pada `tests/Unit/Issue02BerandaAndQueueTest.php` (L550–559) dan `tests/Unit/StaffAuditWave2FixesTest.php` (L283–286) agar mematuhi `docs/adr/0012-migrasi-basis-data-postgresql-dan-plpgsql.md` (Decision #4): hapus baris `audit_logs` dan `documents` uji di dalam transaksi cleanup dengan `SET LOCAL signet.allow_maintenance = 'on'` alih-alih menangkap exception trigger dan meninggalkan dokumen `'withdrawn'` atau baris `audit_logs` yatim.
  - [x] Tambahkan cakupan uji otomatis untuk revisi Tiket 02 (pemulihan paginasi AJAX setelah filter kosong, `reject_type='rejected'` saat `revision_needed` menandai step `0`, escape wildcard `ILIKE`), Tiket 03 (banner klien menolak alur tanpa langkah `sign`), dan Tiket 05 (escape wildcard `ILIKE` log + keberadaan badge `Nama disamarkan`), lalu jalankan ulang regresi penuh dan verifikasi browser setelah Tiket 02, 03, dan 05 selesai direvisi.

## Comments

- **Code Review (`9edd5a4...HEAD`):** Ditemukan pelanggaran standar keras terhadap `ADR-0012` pada mekanisme cleanup `Issue02BerandaAndQueueTest.php` dan `StaffAuditWave2FixesTest.php` yang masih menyisakan data uji (`documents` berstatus `'withdrawn'` / baris `audit_logs` yatim). Tiket dibuka kembali untuk perbaikan teardown DB serta re-verifikasi pasca-revisi Tiket 02, 03, dan 05.
