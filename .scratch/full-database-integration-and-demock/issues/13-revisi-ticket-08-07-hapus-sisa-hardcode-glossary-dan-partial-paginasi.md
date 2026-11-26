# 13: Revisi Code Review — Hapus Sisa Hardcode Detail Antrean/Templat, Glossary Pejabat, dan Partial Paginasi Staff TU (Ticket #08, #07)

**What to build:** Membersihkan sisa nilai hardcoded yang tertinggal pada model templat, detail antrean, dan modal revisi **Staff TU**, menyelaraskan istilah `GLOSSARY.md`, serta mengekstrak komponen partial paginasi bersama. **Delegasi revisi untuk agent pengerja Ticket #08 (koordinasi partial paginasi dengan Ticket #07).**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Model templat **Staff TU** menghitung jumlah placeholder (`placeholders_count`) secara dinamis dari kolom penanda versi aktif / master **Jenis Dokumen** di basis data (bukan nilai statis `3`).
- [x] Halaman detail antrean **Staff TU** dan modal unggah revisi menghapus seluruh nilai default sampel hardcoded (nama mahasiswa sampel, NIM sampel, kode `PGJ-2026-0142`/`PGJ-2026-0000`, dan unit `Teknik Informatika` statis) dan menggantinya dengan data asli atau penanda kosong netral `-`.
- [x] Tampilan detail antrean **Staff TU** menyelaraskan istilah status dan peran sesuai `GLOSSARY.md` (menghindari sebutan `pejabat` dan memakai **Dosen** / **Verifikator** / **Penandatangan**).
- [x] Markup HTML paginasi pada **Buku Besar Arsip** dan katalog templat **Staff TU** menggunakan satu komponen partial paginasi bersama dengan modul **Pengajuan Saya** agar tidak ada duplikasi markup paginasi.
