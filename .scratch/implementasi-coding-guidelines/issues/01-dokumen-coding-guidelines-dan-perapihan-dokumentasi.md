# 01: Dokumen Coding Guidelines & Perapihan Dokumentasi

**What to build:** Menyusun dokumen panduan resmi *Coding Guidelines* proyek **SIGNET** yang memetakan materi praktik penulisan program (Style & Formatting, Naming Conventions, Struktur Proyek, Prinsip Desain SRP/DRY/KISS/YAGNI, Dokumentasi & Komentar, Error Handling, Keamanan, Pengujian, dan Dependency Management) ke aturan konkret **ADR-0022**, **ASD-STE100**, **Bahasa Indonesia Teknis Sederhana**, dan kamus domain `GLOSSARY.md`, sekaligus merapikan cacat dokumentasi yang ada di repositori.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Dokumen panduan resmi *Coding Guidelines* tersedia di folder dokumentasi proyek dan terhubung dari `README` proyek.
- [x] Panduan memuat aturan eksplisit sesuai **ADR-0022**: kurung kurawal PHP **K&R**, indentasi 4 spasi, `declare(strict_types=1)`, kebijakan penamaan identifier baru berbahasa Inggris (*non-breaking* untuk kode lama), disiplin gaya bahasa **ASD-STE100** / **Bahasa Indonesia Teknis Sederhana**, kepatuhan istilah domain `GLOSSARY.md`, aturan pemisahan layer MVC/Service, serta standar JavaScript ES6 (`const`/`let`, `'use strict'`).
- [x] Panduan menjelaskan cara menjalankan gerbang kualitas otomatis (`lint`, `fix`, `analyse`, `lint:js`, dan uji unit terarah) serta daftar periksa review sebelum menggabungkan perubahan.
- [x] Tautan ADR yang rusak pada `README` diperbaiki agar menunjuk ke berkas **ADR-0001** yang benar.
- [x] Tajuk sementara yang usang pada panduan pengujian di root repositori dibersihkan agar sesuai dengan lokasinya yang permanen.
- [x] Kedua berkas ADR bernomor `0013` tetap mempertahankan nama berkas aslinya dan masing-masing memuat satu baris catatan lintas-referensi ke pasangan `0013`-nya agar tidak membingungkan pembaca.
- [x] Seluruh teks baru dan yang disunting mematuhi gaya **Bahasa Indonesia Teknis Sederhana** (kalimat pendek, aktif, pelaku jelas, tanpa pengulangan kosong) serta konsisten dengan `GLOSSARY.md`.

## Comments

- **2026-12-13**: Selesai pada commit `47a7e06` dan digabungkan ke `feat/implementasi-coding-guidelines` (`1017775`); perapihan frasa ADR-0022 diselesaikan pada `d4f9bed` (`02fd98f`).
