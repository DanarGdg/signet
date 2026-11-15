# 00: Fondasi Koneksi signet_v2, Perbaikan Seed Legacy & Skrip Smoke-Test

**Status:** ready-for-agent
**Blocked by:** None (can start immediately)

## Tujuan
Mengalihkan koneksi basis data aplikasi SIGNET ke skema `signet_v2`, melengkapi integritas data benih (seed) untuk dokumen legacy (ID 8, 9, 10), serta membangun skrip pengujian otomatis mandiri (`bin/smoke-test.php`) sebagai gerbang ukur kuantitatif rute yang lolos vs gagal selama migrasi berlangsung.

## What to build
Sebagai pengembang, saya ingin aplikasi terhubung ke database `signet_v2` dan memiliki alat ukur CLI `bin/smoke-test.php` yang dapat menguji login ke-3 role (`mahasiswa`, `dosen`, `staff_tu`) dan melakukan permintaan GET ke seluruh rute di `config/routes.php`, menampilkan ringkasan rute yang lolos (HTTP 200/302) dan rute yang gagal (500/exception), sehingga kemajuan migrasi per tiket dapat dipantau secara objektif.

## Route / Halaman yang Harus Lolos
Skrip pengujian baseline mencakup seluruh rute GET yang terdaftar pada `config/routes.php`. Pada tahap ini, rute yang wajib lolos 100%:
- `GET /` (Halaman login publik)
- `GET /login` (Form login)
- `GET /register` (Form registrasi)

Rute-rute terproteksi lainnya akan dicatat status awalnya (sebagian besar diekspektasikan gagal/error pada baseline dan akan bertahap menjadi hijau pada tiket 01–12).

## File yang Diubah
1. `config/database.php` — Mengubah konfigurasi koneksi `database` dari `signet_db` ke `signet_v2`.
2. `database/seeds_v2.sql` — Menambahkan baris bukti tanda tangan digital pada tabel `signatures` untuk dokumen ID 8, 9, dan 10 agar buku besar arsip memiliki integritas 100% lengkap.
3. `bin/smoke-test.php` (file baru) — Skrip CLI runner untuk mensimulasikan sesi login 3 akun seed dan menguji seluruh route GET di `config/routes.php` dengan laporan ringkasan status HTTP (lolos vs error).

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 3 Catatan Temuan Poin 2 (Seed Data Integritas Dokumen 8, 9, 10).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 3.9 (Integritas Buku Besar Arsip).
- **Rujukan Spek:** `.scratch/db-redesign/spec.md` Bagian "Testing Decisions" -> Skrip Smoke-Test HTTP Route (`bin/smoke-test.php`).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l config/database.php` dan `php -l bin/smoke-test.php` lolos tanpa kesalahan sintaks.
- [ ] Koneksi PDO pada aplikasi mengarah ke basis data `signet_v2` tanpa peringatan *access denied* atau *unknown database*.
- [ ] Dokumen 8, 9, dan 10 pada basis data `signet_v2` memiliki data penandatangan valid di tabel `signatures`. Kueri `SELECT * FROM v_buku_besar_arsip WHERE document_id IN (8,9,10)` menghasilkan nilai `final_signer_name` tidak NULL.
- [ ] Menjalankan `php bin/smoke-test.php` di terminal berhasil mengeksekusi pengujian untuk semua rute GET dan mengeluarkan tabel ringkasan: Total Rute, Lolos (200/302), Gagal (500/PDOException).
- [ ] Pengujian manual login: Buka peramban ke `http://localhost:8000/login`, halaman form login tampil normal tanpa error PHP database.

## Hal yang Tidak Boleh Disentuh
- Dilarang membuat lapisan *dual-database fallback* di `config/database.php`.
- Dilarang mengubah skema tabel `signet_v2` di `database/schema_v2.sql`.
- Dilarang mengubah tampilan antarmuka (`app/Views/`).
