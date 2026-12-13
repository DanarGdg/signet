# Spec: Implementasi Coding Guidelines dan Penyelarasan Kualitas Kode SIGNET (Gelombang 1)

Status: resolved

## Problem Statement

Proyek **SIGNET** belum memiliki dokumen *Coding Guidelines* resmi maupun perangkat pemeriksa otomatis (linter, formatter, dan static analyzer). Meskipun fondasi kode sudah cukup disiplin (indentasi 4 spasi, `strict_types`, dan 143 unit test), audit terhadap materi *Coding Guidelines* menemukan sejumlah penyimpangan yang memperlambat pemeliharaan dan menyulitkan kontributor baru:

- Tidak ada standar tertulis yang menjelaskan aturan format, penamaan, komentar, struktur layer, dan penulisan dokumen teknis, sehingga gaya kode mudah menyimpang saat fitur baru ditambahkan.
- Manifes paket PHP dan JavaScript belum mengatur batasan versi PHP, autoload PSR-4, maupun skrip pemeriksaan gaya dan analisis statis otomatis.
- Modul Pengaturan **Kredensial Penandatanganan** (PIN dan spesimen tanda tangan) serta modul **Tanda Tangan Mandiri** untuk **Mahasiswa** dan **Dosen** menduplikasi ratusan baris logika dan tampilan yang hampir identik, melanggar prinsip *Don't Repeat Yourself* (DRY).
- Tiga controller (**Staff TU** pengajuan massal, **Staff TU** pengajuan atas nama, dan **Dosen** pembuat **Tiket Permintaan Dosen**) masih membuka koneksi database dan menjalankan query SQL secara langsung, melanggar pemisahan tanggung jawab (*Single Responsibility* dan *Separation of Concerns*).
- Skrip JavaScript sisi klien terbelah antara sintaks lama ES5 (`var`) dan ES6 (`const`/`let`), sebagian file tidak menyertakan `'use strict'`, dan beberapa tampilan serta skrip antrean tindakan **Dosen** masih menyimpan komentar `TODO` data *dummy* yang sudah usang.
- Terdapat beberapa cacat dokumentasi: tautan ADR yang rusak pada `README`, tajuk sementara usang pada panduan pengujian, dan dua ADR bernomor `0013` tanpa catatan lintas-referensi.

## Solution

Menerapkan *Coding Guidelines* ke proyek **SIGNET** secara bertahap dan aman terhadap seluruh 143 unit test yang sudah berjalan (Gelombang 1):

- Menulis dokumen standar resmi *Coding Guidelines* yang selaras dengan materi perkuliahan, **ADR-0022**, disiplin **ASD-STE100** (untuk teks Inggris), **Bahasa Indonesia Teknis Sederhana** (`asd-ste100-indonesian`), dan kamus domain `GLOSSARY.md`, sekaligus merapikan cacat dokumentasi yang ditemukan.
- Memasang gerbang kualitas otomatis berupa konfigurasi editor lintas-IDE, formatter PHP berprofil **K&R** (mempertahankan kurung kurawal sebaris), analisis statis PHP level awal dengan file baseline, serta linter JavaScript, yang semuanya dapat dijalankan lewat skrip paket standar.
- Menjalankan perapihan otomatis format PHP profil K&R pada seluruh modul aplikasi, inti framework, dan konfigurasi agar pemeriksaan gaya kode langsung lulus 100%.
- Menghilangkan duplikasi kode dan tampilan pada Pengaturan **Kredensial Penandatanganan** dan **Tanda Tangan Mandiri** antara **Mahasiswa** dan **Dosen** dengan komponen bersama yang diparameterisasi per peran tanpa mengubah URL rute maupun tampilan antarmuka.
- Memindahkan seluruh akses database dan query SQL langsung dari layer controller ke layer model atau layanan terkait.
- Memodernisasi skrip JavaScript sisi klien ke ES6 (`const`/`let`, `'use strict'`) dan membersihkan komentar *dummy* yang usang.

## User Stories

1. Sebagai developer baru, saya ingin membaca dokumen *Coding Guidelines* resmi proyek yang ringkas dan bebas ambigu, agar saya langsung memahami aturan format, penamaan, arsitektur, dan penulisan dokumentasi **SIGNET**.
2. Sebagai developer, saya ingin panduan *Coding Guidelines* memakai istilah domain baku dari `GLOSSARY.md` dan gaya **Bahasa Indonesia Teknis Sederhana** / **ASD-STE100**, agar tidak terjadi salah tafsir istilah antara kode dan dokumen.
3. Sebagai developer, saya ingin tautan ADR di `README`, tajuk panduan pengujian, dan dua ADR bernomor `0013` rapi serta saling merujuk dengan jelas, agar navigasi dokumentasi proyek tidak membingungkan.
4. Sebagai developer, saya ingin proyek memiliki konfigurasi editor seragam (`.editorconfig`), agar setiap IDE otomatis memakai indentasi 4 spasi, UTF-8, dan akhiran baris yang konsisten.
5. Sebagai developer, saya ingin menjalankan satu perintah pemeriksaan format PHP yang mempertahankan gaya kurung kurawal **K&R** (sesuai **ADR-0022**), agar gaya penulisan seluruh modul tetap seragam tanpa migrasi massal ke Allman.
6. Sebagai developer, saya ingin menjalankan satu perintah perbaikan format PHP otomatis, agar masalah spasi, tanda koma, dan urutan impor selesai secara deterministik.
7. Sebagai developer, saya ingin menjalankan pemeriksaan analisis statis PHP level awal berbasis baseline, agar kode baru langsung bebas dari galat tipe, properti hilang, dan variabel tak terdefinisi tanpa langsung memblokir temuan lama.
8. Sebagai developer, saya ingin manifes paket PHP mendeklarasikan versi minimum PHP `>=8.2`, pemetaan autoload PSR-4, serta skrip `lint`, `fix`, `analyse`, dan `test`, agar pengelolaan dependensi dan pemeriksaan kualitas terstandar.
9. Sebagai developer, saya ingin aplikasi tetap menjaga autoloader bawaan sebagai cadangan, agar aplikasi tidak rusak pada lingkungan lokal yang belum memperbarui autoloader paket.
10. Sebagai developer, saya ingin menjalankan satu perintah linter JavaScript, agar konsistensi deklarasi variabel ES6 (`const`/`let`), `'use strict'`, dan indentasi skrip sisi klien terverifikasi otomatis.
11. Sebagai developer, saya ingin seluruh modul PHP inti, aplikasi, dan konfigurasi langsung lulus pemeriksaan format setelah tahap auto-fix, agar setiap perubahan selanjutnya mulai dari kondisi hijau.
12. Sebagai developer, saya ingin logika dan tampilan Pengaturan **Kredensial Penandatanganan** (PIN 6 digit dan spesimen tanda tangan) untuk **Mahasiswa** dan **Dosen** memakai komponen bersama, agar perbaikan validasi atau tata letak cukup dilakukan di satu tempat.
13. Sebagai **Mahasiswa**, saya ingin halaman pengaturan PIN dan spesimen tanda tangan tetap bekerja pada URL dan tampilan yang sama setelah deduplikasi, agar kebiasaan penggunaan saya tidak terganggu.
14. Sebagai **Dosen**, saya ingin halaman pengaturan PIN dan spesimen tanda tangan tetap bekerja pada URL dan tampilan yang sama setelah deduplikasi, agar saya tetap dapat mengatur **Kredensial Penandatanganan** untuk **Tanda Tangan Digital** dan **Tanda Tangan Mandiri**.
15. Sebagai developer, saya ingin logika dan tampilan **Tanda Tangan Mandiri** milik **Mahasiswa** dan **Dosen** memakai layanan dan partial tampilan bersama, agar tidak ada lagi duplikasi ratusan baris kode yang rawan tidak sinkron.
16. Sebagai **Mahasiswa** dan **Dosen**, saya ingin alur unggah, validasi penanda `{{ttd}}`, penandatanganan, privasi berkas, dan riwayat **Tanda Tangan Mandiri** tetap identik setelah deduplikasi, agar fitur tetap andal tanpa regresi.
17. Sebagai developer, saya ingin seluruh akses koneksi database dan query SQL di controller pengajuan massal **Staff TU**, pengajuan atas nama **Staff TU**, dan pembuatan **Tiket Permintaan Dosen** dipindahkan ke model atau layanan, agar controller hanya mengurus permintaan HTTP, validasi input, dan respons.
18. Sebagai **Staff TU**, saya ingin pengajuan massal dan pengajuan atas nama tetap memproses dokumen dan transaksi database secara akurat setelah pemindahan query ke model/layanan, agar layanan persuratan tidak terganggu.
19. Sebagai **Dosen**, saya ingin pembuatan **Tiket Permintaan Dosen** beserta **Lampiran Permintaan Dosen** tetap berfungsi normal setelah pemindahan query ke model/layanan, agar permohonan surat dinas berjalan lancar.
20. Sebagai developer, saya ingin seluruh skrip JavaScript sisi klien bebas dari deklarasi `var` ES5, memiliki `'use strict'`, dan memiliki indentasi yang benar, agar perilaku ruang lingkup variabel lebih aman dan mudah dibaca.
21. Sebagai developer, saya ingin komentar `TODO` data *dummy* yang sudah tidak akurat pada tampilan dan skrip antrean tindakan **Dosen** dihapus atau diperbarui, agar dokumentasi inline mencerminkan kondisi kode yang sebenarnya.
22. Sebagai pemilik proyek, saya ingin seluruh 143 unit test, linter PHP, analisis statis PHP, dan linter JavaScript lulus penuh pada akhir Gelombang 1, agar kualitas kode meningkat tanpa regresi fungsional.

## Implementation Decisions

- **Panduan Resmi dan Penyelarasan Dokumentasi**:
  - Menyusun dokumen *Coding Guidelines* di folder dokumentasi proyek yang memetakan seluruh pilar materi kuliah (Style & Formatting, Naming Conventions, Struktur Proyek, Prinsip Desain SRP/DRY/KISS/YAGNI, Dokumentasi & Komentar, Error Handling, Keamanan, Pengujian, dan Dependency Management) ke praktik konkret **SIGNET** sesuai **ADR-0022**.
  - Menetapkan aturan gaya bahasa dokumentasi, komentar, PHPDoc, dan pesan error: **Bahasa Indonesia Teknis Sederhana** (`asd-ste100-indonesian`) untuk teks Indonesia dan **ASD-STE100** untuk teks Inggris, selalu merujuk pada kosakata baku di `GLOSSARY.md`.
  - Menetapkan kebijakan bahasa penamaan *non-breaking*: identifier kode baru memakai Bahasa Inggris (`PascalCase`, `camelCase`, `UPPER_SNAKE_CASE`, `snake_case` database), sedangkan nama class, tabel, dan rute lama yang terikat pada pengujian atau URL aktif dipertahankan.
  - Memperbaiki tautan ADR rusak di `README`, menghapus keterangan sementara yang usang pada panduan pengujian, dan menambahkan satu baris catatan lintas-referensi pada kedua ADR bernomor `0013` tanpa mengubah nama file keduanya.

- **Konfigurasi Editor, Dependensi, dan Tooling Otomatis**:
  - Menambahkan konfigurasi `.editorconfig` (UTF-8, indentasi 4 spasi untuk PHP/JS/CSS, potong spasi ekor, baris baru di akhir file).
  - Melengkapi manifes paket PHP dengan syarat versi `"php": ">=8.2"`, pemetaan autoload PSR-4 untuk namespace aplikasi, inti, dan pengujian, dev-dependency formatter PHP (`php-cs-fixer`) dan static analyzer (`phpstan`), serta skrip `lint`, `fix`, `analyse`, dan `test`.
  - Mempertahankan autoloader PSR-4 bawaan pada kelas bootstrap aplikasi sebagai mekanisme cadangan apabila autoloader paket belum diperbarui.
  - Mengonfigurasi `php-cs-fixer` dengan profil aturan PSR-12 yang disesuaikan ke kurung kurawal **K&R** (kurung kurawal pembuka class, method, dan fungsi tetap di baris yang sama), indentasi 4 spasi, spasi setelah koma, pengurutan impor `use`, tanpa tag tutup PHP, dan penegakan `declare(strict_types=1)` pada modul non-view.
  - Mengonfigurasi `phpstan` pada level awal 3 mencakup modul aplikasi, inti, dan konfigurasi disertai file baseline untuk temuan lama agar kode baru wajib bersih.
  - Melengkapi manifes paket JavaScript dengan `eslint` dan konfigurasi aturan ES6 (`no-var`, `prefer-const`, konsistensi indentasi, dan `'use strict'`) serta skrip `lint:js`.

- **Auto-Fix Format PHP Menyeluruh**:
  - Menjalankan formatter profil K&R pada seluruh berkas PHP di modul aplikasi, inti framework, dan konfigurasi (termasuk melengkapi `declare(strict_types=1)` di modul konfigurasi yang belum memilikinya) sehingga pemeriksaan gaya lulus 100% tanpa mengubah logika bisnis maupun posisi kurung kurawal K&R.

- **Deduplikasi Pengaturan Kredensial Penandatanganan (Mahasiswa dan Dosen)**:
  - Mengekstrak logika aksi pengaturan PIN keamanan 6 digit dan spesimen tanda tangan yang identik antara controller pengaturan **Mahasiswa** dan **Dosen** ke kelas layanan atau controller dasar bersama yang menerima konfigurasi per peran (rute redirect, pesan kontekstual, label navigasi, dan layout).
  - Mengekstrak tampilan formulir pengaturan PIN dan tampilan pengaturan spesimen tanda tangan yang hampir identik ke partial tampilan bersama, sementara file view masing-masing peran hanya memasok parameter peran dan menyertakan partial bersama tersebut.
  - Mempertahankan seluruh URL rute, kontrak respons JSON/redirect, dan tampilan antarmuka agar tidak ada perubahan perilaku bagi pengguna.

- **Deduplikasi Modul Tanda Tangan Mandiri (Mahasiswa dan Dosen)**:
  - Mengekstrak logika controller **Tanda Tangan Mandiri** yang kembar antara **Mahasiswa** dan **Dosen** ke abstraksi controller atau layanan bersama dengan konfigurasi peran (prefix rute, layout, dan tampilan).
  - Mengekstrak tampilan pembuatan dan interaksi **Tanda Tangan Mandiri** yang hampir identik ke partial tampilan bersama tanpa mengubah perilaku privasi berkas, validasi penanda `{{ttd}}`, maupun tampilan Figma.

- **Pemisahan Akses Database dari Layer Controller**:
  - Mengidentifikasi dan memindahkan seluruh pemanggilan koneksi database langsung serta eksekusi query SQL mentah dari tiga controller (pengajuan massal **Staff TU**, pengajuan atas nama **Staff TU**, dan pembuatan **Tiket Permintaan Dosen** oleh **Dosen**) ke metode terenkapsulasi di layer Model atau Service terkait.
  - Menjaga batas transaksi database, penanganan error, dan kontrak respons HTTP/JSON tetap persis sama seperti sebelum pemindahan.

- **Modernisasi JavaScript dan Pembersihan Komentar Usang**:
  - Mengonversi seluruh deklarasi `var` ES5 pada skrip klien menjadi `const` atau `let` secara aman (memperhatikan cakupan blok dan *hoisting*), memastikan `'use strict'` konsisten di seluruh skrip klien, serta memperbaiki indentasi yang meleset.
  - Menghapus atau memperbarui komentar `TODO` yang masih menyebut data *dummy* pada tampilan dan skrip antrean tindakan **Dosen** agar akurat terhadap implementasi aktual.

## Testing Decisions

- **Prinsip Pengujian**: Pengujian memverifikasi perilaku eksternal dan gerbang kualitas otomatis (keluaran CLI linter/formatter/static analyzer, kontrak HTTP/JSON, tampilan HTML yang dirender, dan mutasi data PostgreSQL), bukan struktur internal implementasi.
- **Seam Pengujian (Highest Existing Seams)**:
  1. **Seam Gerbang Kualitas CLI**: perintah `composer lint`, `composer analyse`, dan `npm run lint:js` sebagai verifikasi otomatis kepatuhan *Coding Guidelines*.
  2. **Seam Pengujian Unit Terarah**: runner pengujian tunggal proyek (`php bin/run-single-test.php`) untuk memverifikasi tiap tiket terhadap modul yang terdampak langsung (pengaturan **Kredensial Penandatanganan**, **Tanda Tangan Mandiri**, pengajuan massal **Staff TU**, pengajuan atas nama **Staff TU**, **Tiket Permintaan Dosen**, serta antrean tindakan **Dosen**).
  3. **Seam Regresi Penuh (Tiket Akhir)**: runner seluruh rangkaian 143 unit test proyek (`php bin/run-all-unit-tests.php`) dan skrip pemeriksaan tampilan dinamis pada tiket penutup untuk memastikan nol regresi lintas seluruh peran.
- **Prior Art**: Menggunakan pola pengujian yang sudah berjalan pada suite pengaturan & autentikasi (`AuthenticationAndUserTest`, `DosenActionSigningCredentialTest`), suite **Tanda Tangan Mandiri** (`Issue05SecurityAndAdr0015Test`), suite pengajuan massal & **Staff TU** (`Issue01BatchSubmissionPureLogicTest`, `StaffSubmissionSysLainnyaFromRequestTest`), serta suite **Tiket Permintaan Dosen** (`Issue04StaffPermintaanArsipLogTest`).

## Out of Scope

Item berikut sengaja **tidak** dikerjakan pada Gelombang 1 dan dicatat untuk evaluasi atau pengerjaan terpisah pada Gelombang 2:

- **Migrasi kurung kurawal PHP ke Allman (PSR-12 penuh)**: Ditunda sesuai **ADR-0022**; proyek tetap mempertahankan gaya K&R.
- **Perubahan keamanan kredensial seed, mode error `.env`, dan izin folder `0777` (Q5)**: Dilewati untuk saat ini atas keputusan pemilik proyek (termasuk gating kompatibilitas seed `123456` ↔ `password123`, pengendalian `display_errors` via `.env`, penggantian `die()`, dan pengubahan mode `mkdir`).
- **Sentralisasi konstanta atau Enum untuk role, status dokumen, dan batas angka (Q10)**: Dilewati untuk saat ini atas keputusan pemilik proyek.
- **Rename massal file, class, tabel database, dan rute berbahasa Indonesia lama**: Tidak dilakukan demi menghindari *breaking change* pada URL dan pengujian yang sudah ada.
- **Pemecahan *God classes* dan method raksasa**: Pemecahan model dokumen utama, layanan alur kerja dokumen, dan aksi ubah alur yang panjang masuk backlog Gelombang 2.
- **Pembersihan atribut `style="..."` inline dan ekstraksi blok `<script>` inline di seluruh view**: Masuk backlog Gelombang 2.

## Further Notes

- Keputusan arsitektur yang mendasari spesifikasi ini telah dicatat pada **ADR-0022** (*Standar Coding Guidelines, Gaya Kurung Kurawal K&R, dan Disiplin Bahasa Penulisan*).
- Seluruh dokumen, komentar, dan pembaruan pesan pada implementasi ini wajib mematuhi **GLOSSARY.md**, **ASD-STE100**, dan **Bahasa Indonesia Teknis Sederhana** (`asd-ste100-indonesian`).
- Sumber acuan prinsip *Coding Guidelines* adalah materi perkuliahan 32 slide (`Materi Coding Guidelines.pptx`), disesuaikan dengan realitas arsitektur PHP 8.3 + PostgreSQL + JavaScript pada **SIGNET**.
- Setelah seluruh tiket Gelombang 1 selesai dan hijau, item *Out of Scope* yang masih relevan (seperti perbaikan keamanan Q5, pemecahan *God classes*, dan pembersihan inline CSS/JS) dapat dibuka kembali sebagai spesifikasi Gelombang 2 terpisah.

## Comments

- **2026-12-13**: Seluruh 8 tiket Gelombang 1 beserta perbaikan *code review* telah diimplementasikan dan digabungkan pada branch integrasi `feat/implementasi-coding-guidelines` (`02fd98f`). Gerbang kualitas `composer lint` (0/79), `composer analyse` (level 3, 0 error), dan `npm run lint:js` (0 error, 0 warning) lulus penuh. Daftar tindak lanjut tersimpan di `backlog-gelombang-2.md`.
