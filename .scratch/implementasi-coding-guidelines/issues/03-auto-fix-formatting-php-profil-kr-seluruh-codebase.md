# 03: Auto-Fix Formatting PHP Profil K&R Seluruh Codebase

**What to build:** Menjalankan formatter PHP profil **K&R** pada seluruh modul PHP di aplikasi, inti framework, dan konfigurasi (termasuk menambahkan `declare(strict_types=1)` pada berkas konfigurasi yang belum memilikinya) sehingga seluruh codebase PHP lulus pemeriksaan gaya kode otomatis tanpa mengubah perilaku fungsional maupun posisi kurung kurawal K&R.

**Blocked by:** 02 (Setup EditorConfig, Composer PSR-4 & Tooling Linting)

**Status:** resolved

- [x] Seluruh berkas PHP pada modul aplikasi, inti framework, dan konfigurasi (non-view) telah diformat memakai `composer fix` sesuai profil **K&R** pada **ADR-0022**.
- [x] Seluruh berkas konfigurasi PHP telah memuat `declare(strict_types=1)` tanpa memicu galat tipe saat bootstrap aplikasi.
- [x] Kurung kurawal pembuka class, method, dan fungsi PHP tetap berada di baris yang sama (**K&R**) tanpa konversi ke Allman.
- [x] Perintah `composer lint` lulus 100% (nol pelanggaran gaya) pada seluruh cakupan PHP yang dikonfigurasi.
- [x] Perintah `composer analyse` tetap lulus bersih (perbarui baseline bila nomor baris bergeser akibat perapihan format, tanpa menambah temuan baru).
- [x] Pengujian unit terarah pada modul inti autentikasi dan alur dokumen lulus melalui `php bin/run-single-test.php`, serta tidak ada perubahan pada keamanan seed/error handling (Q5) maupun penambahan konstanta/Enum (Q10).

## Comments

- **2026-12-13**: Selesai pada commit `a318c0c` dan digabungkan ke `feat/implementasi-coding-guidelines` (`d00802d`). 53/74 berkas PHP non-view diformat dengan profil K&R; `composer lint` dan `composer analyse` lulus 100%.
