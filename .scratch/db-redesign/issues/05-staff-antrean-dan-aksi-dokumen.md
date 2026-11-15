# 05: Staff TU: Antrean Dokumen, Telaah Berkas & Aksi Alur Persetujuan

**Status:** ready-for-agent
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
- [ ] `php -l` lolos pada keempat berkas yang diubah.
- [ ] Buka `/staff/dashboard` dan `/staff/queue` dengan login `stafftu@politeknik.ac.id`: kartu metrik menampilkan data yang sesuai dengan unit kerja TI (dokumen ID 1 dan 6 tampil di antrean perlu diperiksa).
- [ ] Buka `/staff/queue/detail/1`: pratinjau informasi dokumen, pemohon, dan file PDF tampil tanpa kendala.
- [ ] Eksekusi aksi Teruskan Dokumen pada dokumen ID 1: status dokumen berpindah menjadi `in_verification` pada langkah 1, tercatat di audit log, dan dokumen berpindah ke tab "Sedang Diproses".
- [ ] Eksekusi aksi Minta Revisi pada sebuah dokumen: status berubah menjadi `revision_needed`, alasan tersimpan, dan notifikasi terkirim ke mahasiswa.
- [ ] Skrip `php bin/smoke-test.php` memastikan seluruh rute GET staff queue lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/beranda/index.php`, `app/Views/staff/queue/*.php`.
- Dilarang mengeksekusi mutasi status langsung tanpa melalui `DocumentWorkflow`.
- Staf hanya berhak mengelola dokumen yang berada dalam lingkup unit kerja akademiknya (`applicant_academic_unit_id`).
