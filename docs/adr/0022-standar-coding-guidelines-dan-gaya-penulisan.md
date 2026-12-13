---
status: accepted
---

# Standar Coding Guidelines, Gaya Kurung Kurawal K&R, dan Disiplin Bahasa Penulisan

Menetapkan standar *Coding Guidelines* resmi proyek **SIGNET** yang memadukan materi praktik penulisan program dengan kondisi codebase yang berjalan: mempertahankan gaya kurung kurawal sebaris (**K&R**) untuk PHP alih-alih berpindah massal ke Allman PSR-12, membakukan identifier kode baru dalam Bahasa Inggris serta dokumentasi/komentar/pesan error dalam **Bahasa Indonesia Teknis Sederhana** (`asd-ste100-indonesian`) dan **ASD-STE100** dengan kosakata baku [GLOSSARY.md](../../GLOSSARY.md), serta menegakkan standar secara otomatis melalui `.editorconfig`, `php-cs-fixer`, `phpstan`, dan `eslint`.

## Context

Audit codebase **SIGNET** terhadap materi *Coding Guidelines* menunjukkan bahwa proyek sudah memiliki fondasi kuat (`declare(strict_types=1)`, type hint hampir penuh, 4 spasi indentasi, dan 143 unit test), tetapi belum memiliki dokumen standar tertulis maupun perangkat pemeriksa otomatis.

Terdapat dua ketegangan utama yang perlu diputuskan secara eksplisit:

1. **Gaya kurung kurawal PHP**: Seluruh 70 class dan 869 method PHP yang ada memakai kurung kurawal sebaris (**K&R**, seperti `class Foo {` dan `public function bar(): void {`), bukan gaya baris baru (**Allman**) milik PSR-12. Mengubah paksa seluruh file ke Allman akan memicu perubahan ratusan file tanpa nilai fungsional, sedangkan memasang formatter default PSR-12 tanpa keputusan eksplisit akan membingungkan kontributor di masa depan.
2. **Campuran bahasa dan kejelasan dokumentasi**: Proyek mencampur penamaan Bahasa Inggris dan Bahasa Indonesia pada layer yang sama serta belum memiliki aturan penulisan komentar dan pesan teknis yang seragam. Mengganti nama seluruh class, tabel, dan rute lama secara massal berisiko memutus kontrak aplikasi dan pengujian.

## Decision

1. **Format PHP Berbasis PSR-12 dengan Kurung Kurawal K&R**:
   - Proyek mempertahankan kurung kurawal sebaris (**K&R**) untuk deklarasi class, method, dan fungsi PHP untuk saat ini.
   - Aturan formatting lain mengikuti prinsip PSR-12 (indentasi 4 spasi, spasi setelah koma, pengurutan impor `use`, tanpa spasi ekor, tanpa tag tutup `?>`, dan `declare(strict_types=1)` di setiap file PHP non-view).
   - Aturan ini dikunci pada konfigurasi `php-cs-fixer` dan `.editorconfig` agar tidak bergantung pada kebiasaan manual.

2. **Kebijakan Bahasa Kode dan Gaya Penulisan Teknis**:
   - Identifier kode baru (nama class, method, variabel, konstanta, rute baru, dan tabel baru) menggunakan **Bahasa Inggris** (`PascalCase` untuk class, `camelCase` untuk method/variabel, `UPPER_SNAKE_CASE` untuk konstanta, `snake_case` untuk tabel/kolom database).
   - File, tabel database, dan rute lama yang sudah terikat pada pengujian atau URL aktif tidak di-rename paksa (*non-breaking gradual convergence*).
   - Dokumen teknis, komentar kode, PHPDoc, dan pesan error menggunakan **Bahasa Indonesia Teknis Sederhana** (adaptasi `asd-ste100-indonesian`) untuk teks berbahasa Indonesia dan **ASD-STE100** untuk teks berbahasa Inggris: kalimat pendek, bentuk aktif, pelaku jelas, satu tindakan per kalimat instruksi, tanpa sinonim bergantian, serta wajib mengikuti istilah domain baku di [GLOSSARY.md](../../GLOSSARY.md).

3. **Penegakan Otomatis Berbasis Tooling**:
   - Menambahkan `.editorconfig`, `php-cs-fixer` (profil K&R), `phpstan` (level awal 3 dengan file baseline), dan `eslint` (ES6 `const`/`let` dan `'use strict'`).
   - Melengkapi `composer.json` dengan batasan versi PHP (`>=8.2`), pemetaan autoload PSR-4 (`App\\`, `Core\\`, `Tests\\`), serta skrip `lint`, `fix`, `analyse`, dan `test`, sambil mempertahankan autoloader bawaan aplikasi sebagai cadangan.

## Considered Options

- **Mengadopsi PSR-12 Allman penuh sekarang**: Ditolak untuk saat ini karena menimbulkan perubahan massal pada hampir seluruh baris deklarasi class dan method tanpa manfaat langsung bagi stabilitas fitur. Keputusan ini dapat ditinjau ulang di fase mendatang bila tim sepakat memigrasikan format secara penuh.
- **Mengganti nama seluruh class, rute, dan tabel berbahasa Indonesia ke Bahasa Inggris sekaligus**: Ditolak karena berisiko tinggi memutus banyak tautan URL, skema database, dan 143 unit test yang sudah berjalan.
- **Menulis panduan hanya sebagai dokumen tanpa linter/formatter**: Ditolak karena aturan gaya kode yang tidak diperiksa secara otomatis cepat menyimpang ketika fitur baru ditambahkan.

## Consequences

- **Positif**:
  - Kontributor dan agen AI mengetahui alasan eksplisit konfigurasi `php-cs-fixer` mempertahankan kurung kurawal K&R, sehingga tidak secara keliru mengubahnya kembali ke Allman.
  - Standar format PHP, analisis statis, dan gaya JavaScript dapat diverifikasi otomatis sebelum perubahan digabung.
  - Dokumentasi, komentar, dan pesan teknis menjadi konsisten, lugas, dan selaras dengan [GLOSSARY.md](../../GLOSSARY.md).
- **Konsekuensi / Mitigasi**:
  - Nama lama berbahasa Indonesia tetap berdampingan sementara dengan nama baru berbahasa Inggris hingga modul terkait direfactor secara terencana.
  - Pengetatan level `phpstan` dan perbaikan keamanan/error handling yang ditunda dicatat terpisah pada backlog Gelombang 2 agar tidak terlupakan.
