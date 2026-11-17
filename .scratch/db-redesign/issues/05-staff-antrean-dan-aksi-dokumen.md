# 05: Staff TU: Antrean Dokumen, Telaah Berkas & Aksi Alur Persetujuan

**Status:** completed
**Blocked by:** 02: Modul Alur Dokumen Terpadu (DocumentWorkflow) & Layanan Penomoran Surat Resmi, 04: Mahasiswa: Pengajuan Dokumen Baru & Unggah Berkas Revisi

## Tujuan
Mengimplementasikan halaman kerja operasional Staff TU untuk pemeriksaan berkas permohonan mahasiswa (`/staff/dashboard`, `/staff/queue/*`), telaah rincian berkas (`/staff/queue/detail/{id}`), serta eksekusi aksi pemrosesan dokumen (meneruskan ke pejabat, mengembalikan untuk revisi, menolak, atau menyesuaikan rute pejabat) dengan mendelegasikan mutasi status ke `App\Services\DocumentWorkflow` dan membatasi data (*scoping*) sesuai unit kerja prodi/jurusan staf.

## What to build
Sebagai Staff Tata Usaha (Staff TU):
1. Pada Beranda Staff (`/staff/dashboard`), saya dapat melihat ringkasan antrean kerja unit saya (Perlu Diperiksa, Sedang Diproses, Selesai Hari Ini, Permintaan Dosen Baru) dan daftar dokumen masuk terbaru.
2. Pada Antrean Dokumen (`/staff/queue`), saya dapat memfilter dokumen berdasarkan tab (Perlu Diperiksa `checking_staff`, Dalam Proses `in_verification`/`waiting_signature`, Selesai `signed`, Ditolak `rejected`).
3. Pada halaman telaah berkas (`/staff/queue/detail/{id}`), saya dapat melihat draf PDF, riwayat pengajuan, dan metadata pemohon.
4. Saya dapat melakukan tindakan:
   - **Teruskan Dokumen** (`POST /staff/documents/{id}/forward`): Mengalihkan status dokumen dari `checking_staff` ke `in_verification` (atau langsung `waiting_signature` jika alur tanpa verifikator) dan menetapkan langkah ke tahap pejabat pertama.
   - **Kembalikan untuk Revisi** (`POST /staff/documents/{id}/reject` dengan mode revisi): Mengubah status ke `revision_needed` disertai catatan alasan perbaikan.
   - **Tolak Dokumen**: Menolak dokumen secara mutlak (`status = 'rejected'`).
   - **Sesuaikan Rute** (`POST /staff/documents/{id}/change-route`): Mengubah urutan atau pejabat penandatangan khusus untuk dokumen tersebut (`documents.is_route_customized = 1`) tanpa merusak master template jenis dokumen.

## Route / Halaman yang Harus Lolos
- `GET /staff/dashboard` (beranda operasional staf TU)
- `GET /staff/queue` & `GET /staff/queue/needs-review`
- `GET /staff/queue/in-progress`
- `GET /staff/queue/completed`
- `GET /staff/queue/rejected`
- `GET /staff/queue/detail/{id}` (contoh ID: 1, 6)
- `GET /staff/queue/verify/{id}`
- `GET /documents/download/{id}` & `GET /documents/preview/{id}`
- `GET /api/staff/queue` & `GET /api/staff/documents/{id}`
- `POST /staff/documents/{id}/forward`
- `POST /staff/documents/{id}/reject`
- `POST /staff/documents/{id}/change-route`
- `POST /api/staff/documents/batch`

## File yang Diubah
1. `app/Controllers/Staff/BerandaController.php` — Menghubungkan ringkasan statistik antrean dan daftar dokumen masuk staff TU dari basis data v2.
2. `app/Controllers/Staff/DocumentQueueController.php` — Menangani penyaringan antrean tab, detail berkas, unduh/pratinjau, dan endpoint API antrean.
3. `app/Controllers/Staff/DocumentActionController.php` — Memanggil `DocumentWorkflow::forwardByStaff`, `DocumentWorkflow::returnForRevisionByStaff`, `DocumentWorkflow::rejectDocument`, serta pembaruan rute dinamis.
4. `app/Models/Document.php` — Menambahkan kueri seleksi antrean staf TU dengan filter unit kerja (`applicant_academic_unit_id`) dan status dokumen v2.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql`:
  - Bagian 1, LAYAR 7 (Ringkasan Dashboard & Antrean Masuk Staff TU, baris 530–592).
  - Bagian 2, Skenario A (Staff Meneruskan Dokumen ke Verifikator langkah A.5, baris 772–779).
  - Bagian 2, Skenario B (Staff Meminta Revisi Berkas langkah B.2, baris 881–897).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 3.1, 3.2, 3.3.

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada keempat berkas yang diubah.
- [x] Buka `/staff/dashboard` dan `/staff/queue` dengan login `stafftu@politeknik.ac.id`: kartu metrik menampilkan data yang sesuai dengan unit kerja TI (dokumen ID 1 dan 6 tampil di antrean perlu diperiksa).
- [x] Buka `/staff/queue/detail/1`: pratinjau informasi dokumen, pemohon, dan file PDF tampil tanpa kendala.
- [x] Eksekusi aksi Teruskan Dokumen pada dokumen ID 1: status dokumen berpindah menjadi `in_verification` pada langkah 1, tercatat di audit log, dan dokumen berpindah ke tab "Sedang Diproses".
- [x] Eksekusi aksi Minta Revisi pada sebuah dokumen: status berubah menjadi `revision_needed`, alasan tersimpan, dan notifikasi terkirim ke mahasiswa.
- [x] Skrip `php bin/smoke-test.php` memastikan seluruh rute GET staff queue lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/beranda/index.php`, `app/Views/staff/queue/*.php`.
- Dilarang mengeksekusi mutasi status langsung tanpa melalui `DocumentWorkflow`.
- Staf hanya berhak mengelola dokumen yang berada dalam lingkup unit kerja akademiknya (`applicant_academic_unit_id`).

---

## Ringkasan Eksekusi Tiket 05

### 1. Apa yang Diubah
1. **`app/Models/Document.php`**:
   - Menyelaraskan kueri `getStaffQueue()` dan `getStaffQueueCounts()` ke skema `signet_v2`: memfilter berdasarkan `applicant_academic_unit_id` (dengan fallback join `students`/`lecturers`), menyertakan relasi dokumen jenis dan nomor surat dari `letter_numbers`.
   - Mengimplementasikan `getStaffDashboardStats()` untuk Layar 7 (Query 7.1) yang menghitung metrik antrean unit kerja staf (perlu diperiksa, dalam proses, menunggu ttd, selesai hari ini, lebih dari 2 hari, dan tiket dosen baru).
   - Mengimplementasikan `getOldestStaffQueueDocuments()` untuk Layar 7 (Query 7.2) mengambil daftar antrean tertua yang menunggu telaah staf TU.
   - Menambahkan helper `resolveSubmitter()` untuk mengekstrak identitas pemohon (`mahasiswa`, `dosen`, atau `unit_internal`) secara seragam ke format array yang kompatibel dengan tampilan view.
   - Menambahkan `getDefaultApprovalSteps()` menggunakan relasi skema v2 `approval_routes.assigned_user_id` (menggantikan nama kolom usang `assigned_lecturer_id`).
   - Menambahkan `getAvailableLecturers()` dan `customizeApprovalRoute()` untuk mendukung pengubahan rute dinamis dokumen oleh staf TU (`documents.is_route_customized = 1`).
   - Memperbarui `getVerificationSteps()` agar status langkah persetujuan terisi dinamis (`active`, `done`, `pending`, `rejected`) berdasarkan `documents.status` dan `current_step`.

2. **`app/Controllers/Staff/BerandaController.php`**:
   - Menghubungkan dashboard staf TU ke `Document::getStaffDashboardStats()` dan `Document::getOldestStaffQueueDocuments()`.
   - Menghapus ketergantungan raw SQL di controller, murni memanggil model `Document`.

3. **`app/Controllers/Staff/DocumentQueueController.php`**:
   - Menghapus seluruh raw SQL dan impor `Core\Database`.
   - Mengalihkan resolusi pemohon ke `$this->documentModel->resolveSubmitter($doc)`.
   - Mengalihkan pemuatan rute default ke `$this->documentModel->getDefaultApprovalSteps()`.
   - Mengalihkan pemuatan pejabat penandatangan ke `$this->documentModel->getAvailableLecturers()`.
   - Memastikan seluruh antrean per tab (`needs-review`, `in-progress`, `completed`, `rejected`), detail dokumen (`detail/{id}`, `verify/{id}`), serta API antrean membaca data yang ter-scope ke unit akademik staf.

4. **`app/Controllers/Staff/DocumentActionController.php`**:
   - Menghapus seluruh manipulasi SQL langsung pada `documents` dan `document_approval_steps` (serta tabel usang `verification_steps`).
   - Meneruskan dokumen menggunakan `DocumentWorkflow::forwardByStaff($docId, $userId, $customizedSteps, $note)`.
   - Mengembalikan dokumen untuk revisi menggunakan `DocumentWorkflow::returnForRevisionByStaff($docId, $userId, $reason)`.
   - Menolak dokumen menggunakan `DocumentWorkflow::rejectDocument($docId, $userId, $reason)`.
   - Menyesuaikan rute persetujuan menggunakan `Document::customizeApprovalRoute()` dan mendelegasikan pembaruan status ke `DocumentWorkflow`.
   - Menyesuaikan `batchAction()` agar memproses aksi massal melalui `DocumentWorkflow`.

### 2. Hasil Pengujian
1. **PHP Syntax Lint (`php -l`)**:
   - `app/Controllers/Staff/BerandaController.php` -> No syntax errors
   - `app/Controllers/Staff/DocumentQueueController.php` -> No syntax errors
   - `app/Controllers/Staff/DocumentActionController.php` -> No syntax errors
   - `app/Models/Document.php` -> No syntax errors
2. **Smoke Test HTTP (`php bin/smoke-test.php`)**:
   - **Sebelum implementasi**: 55 lolos (70.5%), 23 gagal (29.5%). Seluruh rute antrean staff gagal karena query kolom usang `d.staff_id` dan `ar.assigned_lecturer_id`.
   - **Sesudah implementasi**: **70 lolos (89.7%)**, 8 gagal (10.3%).
   - Seluruh rute Staff TU untuk antrean dan telaah dokumen berstatus **PASS (HTTP 200)**:
     - `/staff/queue` (PASS 200)
     - `/staff/queue/needs-review` (PASS 200)
     - `/staff/queue/in-progress` (PASS 200)
     - `/staff/queue/completed` (PASS 200)
     - `/staff/queue/rejected` (PASS 200)
     - `/staff/dashboard` (PASS 200)
     - `/staff/queue/detail/1` (PASS 200)
     - `/staff/queue/verify/1` (PASS 200)
     - `/api/staff/queue` (PASS 200)
     - `/api/staff/documents/1` (PASS 200)
   - 8 rute yang masih gagal di luar lingkup tiket 05: 1 rute `/staff/submissions/create` (Tiket 07 - Pengajuan oleh Staf) dan 7 rute portal dosen (Tiket 06 - Verifikasi & Tanda Tangan Dosen).
3. **Uji Transisi Workflow & Scoping**:
   - Staff TU (ID 2, unit TI ID 2) mendeteksi 2 dokumen berstatus `checking_staff` (ID 1 `PGJ-2026-0142` dan ID 6 `PGJ-2026-0232`).
   - Aksi forward pada Dokumen 1 melalui `DocumentWorkflow::forwardByStaff`: status dokumen berpindah menjadi `in_verification`, langkah 1 Kaprodi menjadi aktif, riwayat tercatat di audit log.
   - Aksi revisi pada Dokumen 6 melalui `DocumentWorkflow::returnForRevisionByStaff`: status dokumen berpindah menjadi `revision_needed`, catatan revisi tersimpan, notifikasi terkirim.

### 3. Yang Belum Selesai
- Tidak ada. Seluruh kriteria penerimaan tiket 05 telah terpenuhi secara penuh.

