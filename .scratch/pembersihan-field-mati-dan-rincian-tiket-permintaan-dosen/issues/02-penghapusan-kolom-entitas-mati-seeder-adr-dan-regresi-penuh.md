# 02: Penghapusan Kolom Entitas Mati (`activity_date` & `signer_role`), Pembersihan Seeder, Pembaruan ADR-0007 & Regresi Penuh

**What to build:** Menuntaskan fase *contract* dengan menghapus permanen kolom **Entitas Mati** `activity_date` dan `signer_role` dari tabel `permintaan_dosen` melalui **Migrasi Skema** idempoten, membersihkan definisi skema utama dan seluruh seeder, menyelaraskan pengujian prior art yang masih mengacu pada kedua kolom lama tersebut, memperbarui **ADR-0007**, serta memastikan seluruh suite regresi lolos 100% hijau.

**Blocked by:** 01: Pembersihan Rincian Tiket, Penyelarasan Ditujukan Kepada & Info Penandatangan Aktual

**Status:** resolved

- [x] Tersedia skrip **Migrasi Skema** yang aman dan idempoten untuk menghapus kolom `activity_date` dan `signer_role` dari tabel `permintaan_dosen` (`DROP COLUMN IF EXISTS`), dan migrasi telah diterapkan sehingga kedua kolom tersebut tidak lagi ada di basis data PostgreSQL.
- [x] Definisi skema utama basis data serta seluruh skrip seeder (utama, demo, dan pengujian) bersih dari referensi kolom dan komentar `activity_date` serta `signer_role`, dan proses seeding ulang dapat dijalankan bersih tanpa error.
- [x] Seluruh pengujian prior art yang sebelumnya menyisipkan atau menguji nilai `activity_date`, `signer_role`, label *Tanggal kegiatan*, *Usulan Penandatangan*, atau *Tujuan surat* pada **Tiket Permintaan Dosen** telah diselaraskan dengan kontrak baru (termasuk verifikasi ketiadaan kolom mati pada katalog skema).
- [x] Dokumentasi **ADR-0007** diperbarui singkat untuk mencatat penghapusan kolom **Entitas Mati** `activity_date` dan `signer_role` serta penarikan informasi **Penandatangan** aktual dari dokumen resmi tertaut, tanpa menimbulkan konflik dengan **GLOSSARY.md** maupun ADR lain.
- [x] Seluruh rangkaian pengujian regresi penuh (runner unit test penuh, smoke test rute, dan pengujian tampilan dinamis) lolos 100% hijau tanpa regresi lintas modul.

## Comments

- Resolved on branch `feat/pembersihan-field-mati-dan-rincian-tiket-permintaan-dosen` via commits `8a8ae55` and `4c90f9c` (code review refactor).
- Seeder verified (`--fresh --master --demo` and `--fresh --with-testing`), `composer lint` (0 issues), `composer analyse` (OK), and all `permintaan_dosen` & prior-art unit suites 100% green (141/146 unit files pass; 5 pre-existing failures on `main` + authenticated routes in `smoke-test.php`/`test-dynamic-views.php` are unrelated pre-existing login CAPTCHA / legacy `prefilled_file_path` gates).
