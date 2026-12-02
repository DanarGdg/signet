# 12: Dokumentasi Peralihan Laragon ke PostgreSQL dan Verifikasi Regresi Penuh Seluruh Suite

**What to build:** Menyediakan panduan lengkap dan akurat bagi pengembang untuk berpindah dari MySQL ke PostgreSQL menggunakan Laragon pada dokumentasi proyek, serta membuktikan seluruh rangkaian pengujian otomatis proyek berjalan hijau 100% di atas PostgreSQL `signet_db`.

**Blocked by:** 03 (Konversi Seeder Master menjadi Idempoten (ON CONFLICT), Sinkronisasi Sequence, dan Pengujian Seeder), 04 (Konversi Seeder Pengujian, Seeder Master Admin, dan Skrip Migrasi Inkremental ke PostgreSQL), 07 (Stored Procedure PL/pgSQL Suksesi Jabatan Struktural serta Pengelolaan Jenis Dokumen & Template), 08 (Adaptasi Model Dokumen, Alur Persetujuan & Revisi, Antrean & Batch Staff TU, serta Tanda Tangan Mandiri), 09 (Adaptasi Dasbor Dosen, Tiket Permintaan Dosen, Notifikasi, dan Verifikasi Dokumen Publik), 10 (Stored Procedure sp_log_audit serta Trigger Otomatis updated_at dan Audit Fallback Dokumen), 11 (Trigger Immutability (Versi Berkas Final, Log Audit, Status Terminal), Katalog PL/pgSQL, dan Suite Kontrak DB)

**Status:** done

- [x] Dokumentasi utama proyek (`README.md`) dan panduan pengujian (`TESTING_GUIDE.md`) diperbarui ke PostgreSQL `signet_db` beserta panduan Laragon dan urutan eksekusi skema → PL/pgSQL → seeder.
- [x] Skrip `bin/seed-mock-files.php` aman dijalankan tanpa error ketika berkas PNG eksternal lawas tidak tersedia, dan pohon kerja bersih dari penghapusan tidak sengaja berkas `.scratch/` fitur lain.
- [x] Basis data `signet_db` di-reset bersih (`php bin/run-seeder.php --fresh --with-testing`) dan seluruh runner verifikasi migrasi PostgreSQL (`bin/test-workflow.php`, `bin/test-master-admin-routing.php`, `bin/smoke-test.php`, `bin/test-dynamic-views.php`, serta suite unit test migrasi) diverifikasi lulus tanpa error PostgreSQL.

## Comments

### Hasil Code Review Putaran 2 & Cara Penyelesaian Blocker Tiket 12
Pembaruan dokumentasi pada `README.md` dan `TESTING_GUIDE.md` sudah tepat! Berikut penjelasan atas kedua *blocker* yang sebelumnya Anda temui beserta langkah penyelesaiannya:

1. **Penyebab Blocker `ON CONFLICT (code)` di `seeds.sql` (Sudah Dialamatkan ke Tiket 03 & 04)**:
   - Error `LINE 788: ON CONFLICT (code)` berasal dari tabel `positions` di Tiket 03, dan setelah itu terdapat fungsi `SHA2()` di `seeds_testing.sql` pada Tiket 04. Karena Tiket 12 kini memiliki *Blocked by* ke Tiket `03, 04, 07, 08, 09, 10, 11`, pastikan tiket-tiket tersebut sudah berstatus `done` terlebih dahulu, lalu jalankan:
     ```powershell
     php bin/run-seeder.php --fresh --with-testing
     ```

2. **Perbaikan Blocker `php bin/seed-mock-files.php` (`media_1795493865413.png` tidak ditemukan)**:
   - **Akar Masalah**: Baris 105 pada `bin/seed-mock-files.php` memanggil `require_once __DIR__ . '/generate-signature-seeds.php';` yang mencari berkas gambar sementara di direktori luar proyek (`C:/Users/danar/.gemini/...`), padahal spesimen tanda tangan Base64 di `database/seeds.sql` dan berkas tanda tangan sudah tersedia di repositori.
   - **Cara Penyelesaian**: Di `bin/generate-signature-seeds.php` (atau di `bin/seed-mock-files.php` baris 105), cek keberadaan berkas sumber gambar terlebih dahulu — apabila berkas eksternal tersebut tidak ditemukan, cetak pesan info bahwa spesimen bawaan `seeds.sql` dipertahankan lalu keluar dengan sukses (`return;` tanpa `exit(1)`), sehingga `php bin/seed-mock-files.php` tetap men-generate seluruh berkas PDF/XLSX/PNG uji di `public/uploads/` dengan kode keluar `0`.

3. **Pembersihan Pohon Kerja & Server Lokal Port `8000` Saat Pengujian HTTP**:
   - Pulihkan berkas spesifikasi fitur lain yang tidak sengaja terhapus di pohon kerja bila masih berstatus `D` di `git status`:
     `git checkout -- .scratch/konsistensi-template-preview-dan-alur-mahasiswa`
   - Hapus berkas uji sementara `storage/templates/.tmp_non_pdf_*.txt` bila masih ada.
   - Sebelum menjalankan test berbasis HTTP (`bin/smoke-test.php`, `bin/test-dynamic-views.php`, dll.), pastikan server `php -S localhost:8000 -t public` dijalankan ulang dari direktori workspace ini agar membaca konfigurasi `.env` PostgreSQL terbaru.
   - Jalankan verifikasi akhir:
     1. `php bin/run-seeder.php --fresh --with-testing`
     2. `php bin/seed-mock-files.php`
     3. `php bin/test-workflow.php`
     4. `php bin/test-master-admin-routing.php`
     5. `php bin/smoke-test.php`
     6. `php bin/test-dynamic-views.php`
     7. `php bin/run-all-unit-tests.php` *(catatan: apabila tersisa test pra-migrasi dari commit lama `13fdf45` yang masih mencari kode lama `'SP-MAGANG'` alih-alih `'SP-MAGANG-TI'`, pastikan **0** kegagalan berasal dari error SQL/PDO PostgreSQL maupun PL/pgSQL; laporkan rinciannya dengan jelas pada komentar penyelesaian tiket)*.
   - Setelah terverifikasi, set `**Status:** done`.
