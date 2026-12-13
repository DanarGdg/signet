# 05: Deduplikasi Modul Tanda Tangan Mandiri Mahasiswa & Dosen

**What to build:** Menghilangkan duplikasi controller dan tampilan pada fitur **Tanda Tangan Mandiri** antara peran **Mahasiswa** dan **Dosen** dengan mengekstrak alur penanganan permintaan bersama serta partial formulir dan interaksi bersama yang diparameterisasi per peran, tanpa mengubah URL rute, privasi berkas mandiri, validasi penanda `{{ttd}}`, maupun tampilan antarmuka.

**Blocked by:** 03 (Auto-Fix Formatting PHP Profil K&R Seluruh Codebase)

**Status:** resolved

- [x] Logika controller bersama untuk pratinjau, validasi penanda `{{ttd}}`, eksekusi pembubuhan tanda tangan, riwayat, dan unduh berkas **Tanda Tangan Mandiri** antara **Mahasiswa** dan **Dosen** disatukan ke satu abstraksi controller dasar atau layanan bersama.
- [x] Tampilan formulir pembuatan **Tanda Tangan Mandiri** milik **Mahasiswa** dan **Dosen** menggunakan partial tampilan bersama yang menerima konfigurasi per peran (rute endpoint, layout, dan label konteks).
- [x] Seluruh URL rute **Tanda Tangan Mandiri** untuk **Mahasiswa** dan **Dosen** tetap identik, termasuk batasan privasi berkas mandiri, kewajiban penanda `{{ttd}}`, sifat opsional `{{qr_verifikasi}}`, dan pengecualian dari **Buku Besar Arsip** sesuai **ADR-0015** dan **ADR-0016**.
- [x] Label antarmuka tetap menghormati catatan kompatibilitas pada `GLOSSARY.md` (`Tanda Tangan Sendiri` / `Ditandatangani Sendiri` di UI, **Tanda Tangan Mandiri** di dokumentasi dan pengujian).
- [x] Pengujian unit terarah terkait **Tanda Tangan Mandiri** dan keamanannya lulus melalui `php bin/run-single-test.php`.
- [x] `composer lint` dan `composer analyse` lulus bersih tanpa pelanggaran baru.

## Comments

- **2026-12-13**: Selesai pada commit `fe0f89e` dan digabungkan ke `feat/implementasi-coding-guidelines` (`f5be242`); logging `catch`, pemakaian `format_indo_date`, dan penyelarasan kunci `camelCase` diselesaikan pada `d4f9bed` (`02fd98f`).
