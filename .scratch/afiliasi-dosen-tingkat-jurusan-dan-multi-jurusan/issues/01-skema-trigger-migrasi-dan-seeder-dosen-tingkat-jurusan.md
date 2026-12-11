# 01: Skema, Trigger PostgreSQL, Migrasi, Seeder, Glossary, dan ADR-0017

**What to build:** Memperbarui dokumentasi domain (**GLOSSARY** & **ADR-0017**), menambahkan `target_academic_unit_id` pada `permintaan_dosen`, memasang trigger penjagaan level basis data agar `lecturers` dan `lecturer_affiliations` hanya menerima **Unit Akademik** bertipe `jurusan`, menyediakan skrip migrasi idempoten, serta memigrasikan seluruh data *seed* dosen level Prodi ke Jurusan induknya beserta contoh dosen multi-jurusan.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] `GLOSSARY.md` diperbarui untuk mempertajam definisi **Dosen** serta menambahkan istilah **Jabatan Struktural** dan **Afiliasi Mengajar** tanpa detail implementasi.
- [x] `docs/adr/0017-afiliasi-dosen-tingkat-jurusan-dan-multi-jurusan.md` dibuat untuk membakukan keputusan arsitektural dan keterkaitannya dengan **ADR-0010** dan **ADR-0013**.
- [x] `database/schema.sql` menambahkan kolom `target_academic_unit_id` (FK + index) pada `permintaan_dosen` serta memperbarui komentar kolom `lecturers.academic_unit_id` dan `lecturer_affiliations.academic_unit_id`.
- [x] `database/plpgsql.sql` menambahkan trigger `fn_enforce_lecturer_jurusan_only()` pada `lecturers` dan `lecturer_affiliations` yang menolak unit non-`jurusan` (`ERRCODE = '23514'`).
- [x] `database/migration_lecturer_jurusan_only.sql` dibuat sebagai migrasi idempoten untuk memigrasikan data eksisting dan memasang trigger.
- [x] `database/seeds.sql`, `database/seeds_master.sql`, dan `database/seeds_master_admin.sql` diperbarui agar seluruh dosen (termasuk Bambang Warsuta dan 37 Kaprodi lain, Dr. Rina Wijaya, serta fixture `970`) ber-homebase `jurusan`, menghapus afiliasi sekunder level Prodi, dan menyertakan contoh multi-jurusan (`Dr. Budi Santoso`: JTIK + JTE).
