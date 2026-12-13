# 07: Modernisasi JavaScript ES6 & Pembersihan Komentar Usang

**What to build:** Memodernisasi skrip JavaScript sisi klien dari sintaks ES5 (`var`) ke ES6 (`const`/`let`) dengan `'use strict'` yang konsisten, memperbaiki indentasi yang meleset, serta menghapus atau memperbarui komentar `TODO` data *dummy* yang sudah usang pada tampilan dan skrip antrean tindakan **Dosen** sehingga seluruh berkas JavaScript lulus linter otomatis.

**Blocked by:** 02 (Setup EditorConfig, Composer PSR-4 & Tooling Linting)

**Status:** resolved

- [x] Seluruh deklarasi `var` ES5 pada skrip JavaScript sisi klien (termasuk antrean tindakan **Dosen**, detail tindakan **Dosen**, pengajuan **Staff TU**, dan pengelolaan pengguna **Master Admin**) telah dikonversi secara aman menjadi `const` atau `let` tanpa merusak perilaku *scoping* maupun interaksi halaman.
- [x] Seluruh berkas skrip JavaScript sisi klien menyertakan `'use strict'` secara konsisten dan memiliki indentasi 4 spasi yang rapi (termasuk perbaikan blok indentasi yang meleset pada skrip antrean tindakan **Dosen**).
- [x] Komentar `TODO` dan keterangan data *dummy* yang sudah tidak akurat pada tampilan dan skrip antrean tindakan **Dosen** dihapus atau diganti dengan komentar akurat bergaya **Bahasa Indonesia Teknis Sederhana** yang selaras dengan `GLOSSARY.md`.
- [x] Perintah `npm run lint:js` lulus bersih (nol error) untuk seluruh berkas JavaScript sisi klien.
- [x] Pengujian unit terarah pada modul tampilan antrean tindakan **Dosen**, pengajuan **Staff TU**, dan pengelolaan pengguna **Master Admin** lulus melalui `php bin/run-single-test.php`.

## Comments

- **2026-12-13**: Selesai pada commit `dba8eac` dan digabungkan ke `feat/implementasi-coding-guidelines` (`5bf5376`). `npm run lint:js` lulus dengan 0 error dan 0 warning pada seluruh 17 berkas di `public/js/`.
