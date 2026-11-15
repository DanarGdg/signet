# 09: Permintaan Surat Dinas Dosen (Sisi Dosen & Sisi Staff TU)

**Status:** completed
**Blocked by:** 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

## Tujuan
Mengimplementasikan modul alur permohonan penerbitan surat dinas dari Dosen ke Staff Tata Usaha (`/dosen/minta-surat/*` dan `/staff/permintaan-dosen/*`) beserta manajemen berkas lampiran pendukung (`lampiran_permintaan_dosen`), menuntaskan desinkronisasi skema lama antara `schema.sql` dan `permintaan_dosen_setup.sql` dengan merujuk foreign key aktor secara konsisten ke `users.id` (ADR 0007).

## What to build
1. **Sisi Dosen (`/dosen/minta-surat`)**:
   - Saya dapat melihat daftar tiket permohonan surat dinas yang pernah saya buat beserta statusnya (Baru, Diproses, Menunggu Info, Selesai, Dialihkan), nama staf yang ditugaskan, dan tautan unduh berkas surat jadi dari staf.
   - Saya dapat membuat tiket permohonan baru (`/create`, `POST /store`), memilih jenis dokumen dinas, mengisi tujuan penerima, keperluan, tanggal kegiatan, batas waktu kebutuhan, catatan, serta melampirkan berkas pendukung (PDF/DOCX/XLSX).
   - Saya dapat membatalkan tiket (`POST /{id}/cancel`) selama status tiket masih `baru`.
2. **Sisi Staff TU (`/staff/permintaan-dosen`)**:
   - Saya dapat melihat antrean tiket permintaan dinas yang masuk dari para dosen terurut berdasarkan urgensi dan status.
   - Saya dapat membuka detail tiket (`/{id}`), mengunduh dan menelaah berkas lampiran pendukung yang disertakan dosen.
   - Saya dapat memproses draf surat resmi dan mengunggah berkas surat jadi (`POST /{id}/send`) disertai catatan staf, yang otomatis mengubah status tiket menjadi `selesai` dan mengirimkan notifikasi kepada dosen pemohon.

## Route / Halaman yang Harus Lolos
- `GET /dosen/minta-surat` & `GET /dosen/minta-surat/create`
- `GET /dosen/minta-surat/{id}` (contoh ID: 1, 6)
- `POST /dosen/minta-surat` & `POST /dosen/minta-surat/store`
- `POST /dosen/minta-surat/{id}/cancel`
- `GET /staff/permintaan-dosen` & `GET /staff/lecturer-requests`
- `GET /staff/permintaan-dosen/{id}` & `GET /staff/lecturer-requests/{id}`
- `POST /staff/permintaan-dosen/{id}/send` & `POST /staff/lecturer-requests/{id}/send`

## File yang Diubah
1. `app/Controllers/Dosen/MintaSuratController.php` — Menangani form pembuatan permintaan, unggah multi-lampiran, pembatalan tiket, dan tampilan rincian tiket dosen.
2. `app/Controllers/Staff/PermintaanDosenController.php` — Menangani antrean masuk permintaan dosen di TU, penugasan staf, dan penyelesaian tiket pengiriman berkas jadi.
3. `app/Models/PermintaanDosen.php` — Menyesuaikan kueri ke tabel `permintaan_dosen` v2 (`requester_id = users.id`, `assigned_staff_id = users.id`).
4. `app/Models/LampiranPermintaanDosen.php` — Menangani penyimpanan dan pengambilan berkas lampiran pendukung tiket.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql`:
  - Bagian 1, LAYAR 9 (Permintaan Surat Dosen: Sisi Dosen baris 644–675 & Sisi Staff TU baris 677–717).
  - Bagian 2, Skenario C (Dosen Meminta Surat ke TU langkah C.1–C.5, baris 949–1022).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 2.4 (Minta Surat Dosen) dan Bagian 3.10 (Permintaan Dosen Staff TU).
- **Rujukan ADR:** [0007-tiket-permintaan-dosen-dan-relasi-dokumen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0007-tiket-permintaan-dosen-dan-relasi-dokumen.md).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada keempat berkas controller dan model yang dimodifikasi.
- [x] Buka `/dosen/minta-surat` dengan login dosen (misal Dr. Rina / `user_id = 7`): daftar permintaan menampilkan tiket PMT-2026-0834 dan statusnya.
- [x] Buka `/dosen/minta-surat/create`, isi formulir permohonan surat dinas dan unggah 2 berkas lampiran uji coba: tiket baru tercatat di tabel `permintaan_dosen` dengan status `baru`, dan kedua lampiran tercatat di `lampiran_permintaan_dosen`.
- [x] Buka `/staff/permintaan-dosen` dengan login `stafftu@politeknik.ac.id`: tiket baru dari dosen muncul di antrean teratas; buka detailnya dan pastikan tautan unduh lampiran berfungsi.
- [x] Staff TU mengisi form pengiriman berkas jadi dan catatan, lalu mengirim: status tiket berubah menjadi `selesai`, `sent_file_path` dan `sent_at` terisi, dan notifikasi terkirim ke dosen.
- [x] Pada tiket berstatus `baru`, tombol "Batalkan" pada antarmuka dosen berhasil membatalkan permohonan.
- [x] Skrip `php bin/smoke-test.php` mencatat seluruh rute GET minta surat dosen lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/dosen/minta-surat/*.php` dan `app/Views/staff/permintaan-dosen/*.php`.
- Dilarang menghubungkan foreign key `requester_id` ke tabel `lecturers(id)` (wajib merujuk ke `users(id)` per ADR 0007).
- Dilarang membatalkan tiket yang sudah berstatus `diproses` atau `selesai`.

## Ringkasan Implementasi
1. **Berkas yang Diubah**:
   - `app/Models/PermintaanDosen.php`: Menghapus seluruh mock/fallback data, menghubungkan kueri langsung ke basis data `signet_v2`, menyelaraskan relasi `requester_id = users.id` dan `assigned_staff_id = users.id` via `lecturers(user_id)` dan `staff(user_id)`. Mengimplementasikan alur atomik alokasi kode `PMT-YYYY-XXXX`, pembatalan tiket berstatus `baru` menjadi `dialihkan`, penyelesaian tiket `selesai` langsung ke dosen, pencatatan `notifications`, serta `audit_logs` (`SUBMIT_LECTURER_REQUEST`, `CANCEL_LECTURER_REQUEST`, `FULFILL_LECTURER_REQUEST`).
   - `app/Models/LampiranPermintaanDosen.php`: Dibuat baru sebagai Model untuk tabel `lampiran_permintaan_dosen` guna menangani penyimpanan multi-berkas lampiran pendukung dosen dan pengambilan berkas saat ditelaah staf.
   - `app/Controllers/Dosen/MintaSuratController.php`: Menangani validasi form, penyimpanan multi-lampiran ke storage dan basis data, otorisasi akses telaah detail tiket dosen, dan pembatalan tiket berstatus baru.
   - `app/Controllers/Staff/PermintaanDosenController.php`: Menangani antrean masuk permintaan dosen di TU, filter tab & jenis surat, telaah detail beserta unduh lampiran, serta penyelesaian tiket pengiriman berkas jadi (`POST send`).
2. **Hasil Pengujian**:
   - `php -l`: Lolos 100% pada keempat berkas controller dan model tanpa error sintaks.
   - `php bin/smoke-test.php`: Sebelum dan sesudah 78/78 rute lolos (100.0%), dengan seluruh rute GET minta surat dosen (`/dosen/minta-surat`, `/dosen/minta-surat/create`, `/dosen/minta-surat/1`) serta rute staff TU kini mencatat status HTTP 200 OK.
   - Pengujian integrasi skenario: Pembuatan tiket dosen, pencatatan multi-lampiran, antrean staff, pengiriman berkas jadi (`selesai`), notifikasi lonceng dosen, audit log, dan pembatalan tiket `baru` berhasil diverifikasi.
3. **Yang Belum Selesai**:
   - Tidak ada. Seluruh kriteria penerimaan telah terpenuhi secara lengkap.
