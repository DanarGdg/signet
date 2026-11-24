# 01: Preservasi Master Seeder PNJ, Runner Pengujian, dan Sinkronisasi Dokumentasi

**What to build:** Memastikan basis data pengujian dan seeder mempertahankan data resmi Politeknik Negeri Jakarta (7 Jurusan, 33 Prodi, pejabat struktural riil JTIK, berkas fisik template resmi) pada `seeds.sql`, runner `bin/test-workflow.php` mempertahankan seluruh test suite, menyelaraskan asersi `DosenActionSigningCredentialTest.php` dan `LetterNumberServiceTest.php`, serta menyatukan `TESTING_GUIDE.md` tanpa konflik.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Master seeder `database/seeds.sql` mempertahankan struktur 7 Jurusan, 33 Program Studi, pejabat struktural riil JTIK, dan berkas fisik template resmi PNJ dari `document-template`.
- [x] Runner `bin/test-workflow.php` mempertahankan seluruh test suite integritas multi-unit serta mendukung filter argumen `$argv[1]`.
- [x] `TESTING_GUIDE.md` menyatukan panduan pengujian fitur baru dari `fix-bug` dengan dokumentasi seeder institusi PNJ tanpa konflik git.
- [x] Unit test `tests/Unit/DosenActionSigningCredentialTest.php` dan `tests/Unit/LetterNumberServiceTest.php` diselaraskan dan lulus pengujian.
