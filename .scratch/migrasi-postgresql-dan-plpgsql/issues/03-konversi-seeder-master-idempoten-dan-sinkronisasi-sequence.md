# 03: Konversi Seeder Master menjadi Idempoten (ON CONFLICT), Sinkronisasi Sequence, dan Pengujian Seeder

**What to build:** Memungkinkan data awal institusi pada berkas seeder utama (**Unit Akademik**, pengguna lintas peran, **Kredensial Penandatanganan**, profil **Mahasiswa**/**Dosen**/**Staff TU**/**Master Admin**, jabatan struktural, **Jenis Dokumen**, template, dan **Rute Persetujuan Default**) dimuat secara berulang dan idempoten ke PostgreSQL `signet_db` tanpa memicu benturan urutan ID pada penyisipan baru sesudahnya.

**Blocked by:** 02 (Konversi Skema Tabel Utama dan View Dasar ke PostgreSQL)

**Status:** done

- [ ] Seluruh pernyataan penyisipan data pada seeder utama (termasuk `positions`, `SYS-LAINNYA-DOSEN`, `document_template_versions`, sampel dokumen lintas jurusan, dan 6 skenario `permintaan_dosen` sesuai ADR-0009) menggunakan target kolom `ON CONFLICT (...)` yang benar sesuai skema tabel.
- [ ] Sequence `document_types` disinkronkan sebelum penyisipan baris tanpa ID eksplisit (`SYS-LAINNYA-DOSEN`), dan bagian akhir seeder utama menyinkronkan seluruh sequence identitas tabel (`setval`).
- [ ] Utilitas penjalan seeder (`php bin/run-seeder.php --fresh` diikuti `php bin/run-seeder.php`) berhasil mengeksekusi `database/seeds.sql` tanpa error SQL.
- [x] Pengujian otomatis pemeriksa sifat idempoten seeder telah disesuaikan dengan klausa `ON CONFLICT` PostgreSQL.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian (Penyebab Utama Blocker Tiket 12)
Terdapat **2 bug regresi** pada `database/seeds.sql` (dari commit `701f7c7`) yang menyebabkan `php bin/run-seeder.php --fresh` gagal:

1. **Salah Target `ON CONFLICT (code)` pada Tabel `positions` (`database/seeds.sql` baris 788, 805, dan 866)**:
   - **Masalah**: Tiga blok `INSERT INTO positions (id, name, academic_unit_id, ...)` secara keliru diubah dari `ON CONFLICT (id)` menjadi `ON CONFLICT (code)`. Tabel `positions` tidak memiliki kolom `code`, sehingga PostgreSQL gagal dengan:
     `SQLSTATE[42703]: Undefined column: ERROR: column "code" does not exist (LINE 788: ON CONFLICT (code) DO UPDATE SET)`.
   - **Cara Penyelesaian**: Ubah ketiga baris tersebut (**baris 788, baris 805, dan baris 866** di `database/seeds.sql`) kembali menjadi `ON CONFLICT (id) DO UPDATE SET` (biarkan `ON CONFLICT (code)` hanya pada baris 938 milik `document_types` `'SYS-LAINNYA-DOSEN'`).

2. **Benturan Kunci Primer `document_types_pkey (id=1)` pada `SYS-LAINNYA-DOSEN` Saat `--fresh` (`database/seeds.sql` baris 924–938)**:
   - **Masalah**: Tepat setelah `INSERT INTO document_types (id, ...) VALUES (1, ...), ..., (10, ...)` (baris 903–922), baris 925 menjalankan `INSERT INTO document_types (name, code, ...)` tanpa kolom `id`. Pada database baru (`--fresh`), sequence `document_types_id_seq` masih bernilai `1` karena sinkronisasi `setval` baru ada di akhir file! Akibatnya PostgreSQL menghasilkan `id = 1` dan gagal dengan `SQLSTATE[23505]: duplicate key value violates unique constraint "document_types_pkey" DETAIL: Key (id)=(1) already exists`.
   - **Cara Penyelesaian**: Tambahkan sinkronisasi sequence `document_types` tepat di **baris 923** (sebelum `INSERT INTO document_types` untuk `'SYS-LAINNYA-DOSEN'`):
     ```sql
     SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types));
     ```

3. **Verifikasi Wajib**:
   - Jalankan `php bin/run-seeder.php --fresh` lalu jalankan `php bin/run-seeder.php` sekali lagi untuk memastikan keduanya keluar dengan kode `0` tanpa error, kemudian set `**Status:** done`.
