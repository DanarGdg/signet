# 08: Adaptasi Model Dokumen, Alur Persetujuan & Revisi, Antrean & Batch Staff TU, serta Tanda Tangan Mandiri

**What to build:** Memastikan seluruh siklus operasional dokumen persuratan — mulai dari pengajuan draf oleh **Mahasiswa** atau **Staff TU** (tunggal maupun batch), pemeriksaan antrean **Staff TU**, kustomisasi **Tahapan Persetujuan Dokumen**, siklus **Revisi Dokumen** dan **Penolakan Dokumen**, pengesahan **Tanda Tangan Digital** oleh **Dosen**, hingga **Tanda Tangan Mandiri** — berjalan utuh tanpa error dialek SQL di PostgreSQL.

**Blocked by:** 06 (Stored Functions & Procedures PL/pgSQL Penomoran Surat Resmi serta Proyeksi Buku Besar Arsip), 07 (Stored Procedure PL/pgSQL Suksesi Jabatan Struktural serta Pengelolaan Jenis Dokumen & Template)

**Status:** done

- [x] Kueri rantai tahapan persetujuan pada model dokumen menggunakan `STRING_AGG` dengan pengurutan langkah yang eksplisit serta mematuhi aturan `GROUP BY` PostgreSQL.
- [x] Seluruh filter rentang waktu dan umur tunggu dokumen pada antrean **Staff TU**, riwayat pengajuan, dan laporan menggunakan aritmetika `INTERVAL` serta `EXTRACT(YEAR/MONTH ...)` standar PostgreSQL.
- [x] Operasi *upsert* langkah persetujuan pada layanan alur dokumen menggunakan `ON CONFLICT DO UPDATE`, seluruh penyisipan dokumen dan **Versi Berkas** di model/layanan mengambil ID baru via `RETURNING`, serta pencarian teks pada antrean dan daftar dokumen menggunakan `ILIKE`.
- [x] Pengujian otomatis untuk siklus hidup alur dokumen, antrean & kustomisasi alur **Staff TU**, pengajuan batch, siklus revisi lintas peran, dan **Tanda Tangan Mandiri** lulus 100% di atas PostgreSQL `signet_db`.

## Comments

### Hasil Code Review & Cara Penyelesaian
Konversi pada `app/Models/Document.php` dan `app/Services/DocumentWorkflow.php` (commit `c5ab3c9`) sudah berjalan baik, **tetapi mayoritas file pengujian alur dokumen & antrean masih gagal karena pemanggilan `$this->db->lastInsertId()` tanpa `RETURNING id`** (yang tertimpa oleh `audit_logs.id` dari trigger `AFTER INSERT ON documents`):

1. **Ganti `$this->db->lastInsertId()` menjadi `RETURNING id` + `(int) $stmt->fetchColumn()` pada Test Alur & Antrean**:
   - `tests/Unit/Issue04MahasiswaProgressAndFlowConsistencyTest.php` (3 lokasi)
   - `tests/Unit/Issue04MahasiswaReuploadLockTest.php` (1 lokasi; sertakan juga `route_type` `'pejabat'` pada `INSERT INTO documents` baris 77)
   - `tests/Unit/MahasiswaSubmissionCreateViewTest.php` (4 lokasi)
   - `tests/Unit/PhysicalFileIntegrityAndDeMockTest.php` (9 lokasi)
   - `tests/Unit/StaffDocumentPreviewAuthorizationTest.php` (2 lokasi)
   - `tests/Unit/StaffPengajuanSayaIntegrationTest.php` (1 lokasi)
   - `tests/Unit/StaffQueueVerificationChecklistTest.php` (1 lokasi)
   - `tests/Unit/StudentPdfValidationAndBatchUploadTest.php` (3 lokasi)

2. **Aktifkan `signet.allow_maintenance` pada Blok Cleanup / `tearDown()` Test Alur Dokumen**:
   - **Penting di PostgreSQL**: `SET LOCAL` di luar blok transaksi (`BEGIN ... COMMIT`) langsung hangus setelah 1 statement! Gunakan `SELECT set_config('signet.allow_maintenance', 'on', false)` sebelum query `DELETE FROM audit_logs` / `DELETE FROM document_versions` / `DELETE FROM documents`, lalu wajib reset `SELECT set_config('signet.allow_maintenance', '', false)` pada blok `finally` di dalam `tearDown()` untuk file-file berikut:
     - `tests/Unit/DocumentWorkflowTest.php`
     - `tests/Unit/DosenRevisionVsPermanentRejectTest.php`
     - `tests/Unit/Issue04MahasiswaReuploadLockTest.php`
     - `tests/Unit/Issue05ReturnToStudentTest.php`
     - `tests/Unit/JtikTemplateVisibilityAndWorkflowE2ETest.php`
     - `tests/Unit/MahasiswaRevisionAndReuploadTest.php`
     - `tests/Unit/PhysicalFileIntegrityAndDeMockTest.php`
     - `tests/Unit/StaffPengajuanSayaIntegrationTest.php`
     - `tests/Unit/StaffQueueVerificationChecklistTest.php`
     - `tests/Unit/StaffRevisionFromApproverTest.php`
     - `tests/Unit/TandaTanganMandiriFullIntegrationTest.php`

3. **Verifikasi Wajib**:
   - Jalankan seluruh unit test di atas serta `php bin/test-workflow.php` dan pastikan keluar dengan kode `0` (`[SUKSES]`), lalu set `**Status:** done`.
