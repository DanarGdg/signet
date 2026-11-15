# 13: Pembersihan Skema Legacy, Eliminasi Kode Mati & Pembaruan Dokumentasi

**Status:** ready-for-agent
**Blocked by:** 06: Staff TU: Pengajuan Dokumen Atas Nama, Monitoring Pengajuan & Penerbitan Massal (Batch), 08: Studio Tanda Tangan Mandiri (Self-Sign) & Pengelolaan Kredensial Pengguna, 09: Permintaan Surat Dinas Dosen (Sisi Dosen & Sisi Staff TU), 10: Staff TU: Master Jenis Dokumen & Manajemen Versi Template Berkas, 11: Buku Besar Arsip Surat Resmi, Log Aktivitas Audit & Notifikasi Pengguna, 12: Verifikasi Publik Dokumen & Validasi Keabsahan Kode QR

## Tujuan
Membersihkan berkas-berkas skema basis data lama yang telah usang atau menimbulkan konflik desinkronisasi (`database/schema.sql`, `database/permintaan_dosen_setup.sql`, `database/migrations/2026-11-14_documents_on_behalf.sql`), mengeliminasi kode mati (*dead code*) atau method usang yang tidak lagi dipanggil di lapisan model/helper, memperbarui dokumentasi panduan repositori `README.md` dengan instruksi instalasi `signet_v2`, serta memastikan 100% rute GET pada `bin/smoke-test.php` berstatus hijau.

## What to build
Sebagai Pengembang dan Pengelola Repositori SIGNET:
1. Menghapus berkas skema lama yang menduplikasi struktur database, memastikan hanya `database/schema_v2.sql` dan `database/seeds_v2.sql` yang menjadi sumber kebenaran tunggal (*single source of truth*) skema basis data institusi.
2. Memeriksa dan membersihkan kode mati (dead code) pada model dan helper yang merujuk pada kolom usang skema lama (seperti kolom sparse `student_id`, `on_behalf_lecturer_id`, atau array sesi mock).
3. Memperbarui `README.md` dengan informasi arsitektur baru SIGNET v2:
   - Persyaratan lingkungan (PHP 8.2+, MySQL 8.0+).
   - Panduan impor basis data `signet_v2`.
   - Daftar akun seed standar dan peran kredensialnya.
   - Cara menjalankan pengujian otomatis alur (`php bin/test-workflow.php`) dan pengujian rute HTTP (`php bin/smoke-test.php`).
4. Menjalankan verifikasi akhir: seluruh tes unit, tes integrasi, dan smoke-test rute GET lulus 100% tanpa ada satu pun halaman yang mengalami error.

## Route / Halaman yang Harus Lolos
Seluruh rute pada `config/routes.php` (100% lulus pada skrip smoke-test mandiri).

## File yang Diubah
1. `database/schema.sql` — Dihapus atau digantikan sepenuhnya oleh salinan resmi `database/schema_v2.sql`.
2. `database/permintaan_dosen_setup.sql` — Dihapus permanen (karena telah terintegrasi di skema v2).
3. `database/migrations/2026-11-14_documents_on_behalf.sql` — Dihapus permanen.
4. `README.md` — Pembaruan komprehensif dokumentasi arsitektur, instalasi basis data, dan tata cara pengujian.
5. `docs/db-redesign/` — Pembaruan catatan penyelesaian migrasi basis data.

## Query Rujukan & Traceability
- **Rujukan ADR:** [0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md).
- **Rujukan Spek:** `.scratch/db-redesign/spec.md` Bagian "Problem Statement" Poin 1 & 4.

## Kriteria Selesai (Acceptance Criteria)
- [ ] Berkas skema lama (`permintaan_dosen_setup.sql`, `migrations/2026-11-14_documents_on_behalf.sql`) berhasil dibersihkan dari direktori `database/`.
- [ ] Seluruh codebase bebas dari referensi kolom sparse lama (`student_id`, `on_behalf_type`, `on_behalf_lecturer_id`) dan role akun lama (`verifikator`, `penandatangan`).
- [ ] Menjalankan `php bin/test-workflow.php` menghasilkan 100% skenario alur lolos tanpa kesalahan.
- [ ] Menjalankan `php bin/smoke-test.php` mencatat **0 rute gagal** (seluruh rute GET berstatus HTTP 200 atau 302 yang valid).
- [ ] `README.md` memuat panduan yang jelas, rapi, dan mencerminkan arsitektur SIGNET v2 yang mutakhir.

## Hal yang Tidak Boleh Disentuh
- Dilarang menghapus berkas `database/schema_v2.sql` dan `database/seeds_v2.sql`.
- Dilarang mengubah struktur views `app/Views/`.
