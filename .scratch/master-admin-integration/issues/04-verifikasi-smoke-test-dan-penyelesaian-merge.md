# 04: Verifikasi Menyeluruh Smoke-Test 4 Peran & Penyelesaian Git Merge

**What to build:** Memperbarui skrip `bin/smoke-test.php` agar menguji otentikasi dan seluruh rute GET Master Admin (`/admin/*`), memvalidasi bahwa 100% rute untuk 4 peran pengguna lulus tanpa error, men-stage seluruh perubahan yang telah diselesaikan, dan menuntaskan git merge commit penggabungan branch `main` ke `db-redesign`.

**Blocked by:** 01: Fondasi Skema signet_v2, Integrasi Tabel Master Admin & Pemulihan Data Seed, 02: Resolusi Konflik Otentikasi, Perutean Global & Profil Pengguna 4 Peran, 03: Harmonisasi Model Jabatan (Position) & Pengalihan Wewenang Approval ke Skema v2

**Status:** closed

## Acceptance Criteria
- [x] Skrip `bin/smoke-test.php` diperbarui untuk mencakup sesi login Master Admin (`admin@politeknik.ac.id`) dan menguji rute:
  - `GET /admin`
  - `GET /admin/dashboard`
  - `GET /admin/beranda`
  - `GET /admin/jurusan-prodi`
  - `GET /admin/program-studi`
  - `GET /admin/pengguna`
  - `GET /admin/jabatan`
  - `GET /admin/log-audit`
- [x] Menjalankan `php bin/smoke-test.php` menghasilkan **0 rute gagal** (100% rute GET untuk Tamu, Mahasiswa, Dosen, Staff TU, dan Master Admin berstatus HTTP 200/302).
- [x] Menjalankan `php bin/test-workflow.php` menghasilkan **10/10 kasus uji lolos 100%** (18/18 kasus uji lolos 100%).
- [x] Berkas `core/Request.php` dan aset lainnya ter-stage dengan rapi.
- [x] Seluruh status konflik git merge pada `git status` telah bersih (*all conflicts resolved*).
- [x] Commit penggabungan merge berhasil dibuat: `Merge branch 'main' into db-redesign`.
