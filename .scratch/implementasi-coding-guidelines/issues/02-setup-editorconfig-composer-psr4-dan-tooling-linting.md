# 02: Setup EditorConfig, Composer PSR-4 & Tooling Linting

**What to build:** Menyiapkan fondasi penegakan *Coding Guidelines* secara otomatis melalui konfigurasi editor lintas-IDE, pembaruan manifes paket PHP (versi PHP, autoload PSR-4, formatter PHP profil **K&R**, static analyzer PHP level 3 dengan baseline, dan skrip kualitas), serta pembaruan manifes paket JavaScript (linter ES6 dan skrip pemeriksaan) tanpa memutus mekanisme autoloader bawaan aplikasi maupun pengujian yang ada.

**Blocked by:** 01 (Dokumen Coding Guidelines & Perapihan Dokumentasi)

**Status:** resolved

- [x] Konfigurasi `.editorconfig` tersedia di root repositori dengan pengaturan UTF-8, indentasi 4 spasi untuk berkas PHP/JS/CSS, pemotongan spasi ekor, dan baris baru di akhir berkas.
- [x] Manifes paket PHP (`composer.json`) mendeklarasikan syarat versi PHP `>=8.2`, pemetaan autoload PSR-4 untuk namespace aplikasi dan inti, pemetaan `autoload-dev` untuk namespace pengujian, serta skrip `lint`, `fix`, `analyse`, dan `test`.
- [x] Mekanisme autoloader bawaan aplikasi tetap dipertahankan sebagai cadangan sehingga aplikasi dan skrip pengujian tetap berjalan normal meskipun autoloader Composer tidak dipicu lebih dulu.
- [x] Formatter PHP (`php-cs-fixer`) terpasang pada `require-dev` dengan berkas konfigurasi profil PSR-12 yang dimodifikasi ke kurung kurawal **K&R** (kurung kurawal pembuka class, method, dan fungsi tetap sebaris sesuai **ADR-0022**), indentasi 4 spasi, spasi setelah koma, pengurutan `use`, tanpa tag tutup `?>`, dan `declare(strict_types=1)` pada modul non-view.
- [x] Static analyzer PHP (`phpstan`) terpasang pada `require-dev` dengan konfigurasi level 3 mencakup modul aplikasi, inti, dan konfigurasi disertai berkas baseline sehingga `composer analyse` langsung lulus dengan status keluar `0`.
- [x] Linter JavaScript (`eslint`) terpasang pada `devDependencies` manifes paket Node.js dengan aturan ES6 (`no-var`, `prefer-const`, `'use strict'`, dan konsistensi indentasi) beserta skrip `lint:js`.
- [x] Menjalankan `composer analyse` dan satu uji unit terarah via `php bin/run-single-test.php` lulus tanpa regresi autoloading.

## Comments

- **2026-12-13**: Selesai pada commit `23980de` dan digabungkan ke `feat/implementasi-coding-guidelines` (`ace7117`, `fa83fe9`); catatan keselarasan akhiran baris `.editorconfig` dan `.php-cs-fixer.dist.php` diperjelas pada `d4f9bed` (`02fd98f`).
