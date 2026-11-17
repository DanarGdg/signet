# 07: Dosen: Perlu Tindakan, Telaah Berkas, Persetujuan (ACC) & Tanda Tangan Pejabat

**Status:** completed
**Blocked by:** 02: Modul Alur Dokumen Terpadu (DocumentWorkflow) & Layanan Penomoran Surat Resmi, 05: Staff TU: Antrean Dokumen, Telaah Berkas & Aksi Alur Persetujuan

## Tujuan
Mengimplementasikan antarmuka kerja Dosen untuk pemeriksaan dokumen akademik (`/dosen/beranda`), penelaahan antrean verifikasi/ACC (`/dosen/action/acc`), penandatanganan surat resmi institusi dengan validasi PIN keamanan (`/dosen/action/sign`), serta pemantauan riwayat tindakan dosen (`/dosen/riwayat`), dengan mendelegasikan transaksi ke `DocumentWorkflow::approveStep`, `DocumentWorkflow::requestRevisionByApprover`, `DocumentWorkflow::rejectDocument`, dan `DocumentWorkflow::signStep`.

## What to build
Sebagai Dosen (baik sebagai Pembimbing, Kaprodi, maupun Kajur):
1. Pada Beranda Dosen (`/dosen/beranda`), saya dapat melihat ringkasan tugas persuratan (Perlu Tanda Tangan, Perlu ACC, Dari Mahasiswa Langsung, Selesai Bulan Ini) dan daftar permohonan prioritas.
2. Pada Antrean ACC (`/dosen/action/acc` atau `/dosen/perlu-tindakan/acc`), saya dapat melihat daftar dokumen mahasiswa yang membutuhkan telaah pada giliran saya (`document_approval_steps.approver_user_id = session.user_id AND action_type = 'verify' AND status = 'pending'`).
3. Pada halaman telaah berkas (`/dosen/perlu-tindakan/acc/{id}`), saya dapat meninjau berkas PDF dan memberikan keputusan:
   - **Setujui (ACC)**: Memberi catatan persetujuan dan meneruskan dokumen ke tahapan pejabat berikutnya (`DocumentWorkflow::approveStep`).
   - **Minta Revisi**: Mengembalikan berkas dengan instruksi perbaikan (`DocumentWorkflow::requestRevisionByApprover`).
   - **Tolak**: Menolak permohonan secara mutlak (`DocumentWorkflow::rejectDocument`).
4. Pada Antrean Tanda Tangan (`/dosen/action/sign` atau `/dosen/perlu-tindakan/tanda-tangan`), saya dapat melihat dokumen yang menunggu pengesahan resmi saya.
5. Pada modal tanda tangan (`POST /dosen/perlu-tindakan/tanda-tangan/{id}/tindakan`), saya memasukkan PIN keamanan 6 digit saya; sistem memverifikasi PIN, menyematkan stempel digital, mencatat rekaman di `signatures`, otomatis mengalokasikan nomor surat resmi jika disyaratkan (`LetterNumberService`), dan menandai versi berkas sebagai final (`is_final = 1`).
6. Pada menu Riwayat Tindakan (`/dosen/riwayat`), saya dapat melihat log seluruh persetujuan dan tanda tangan yang pernah saya lakukan.

## Route / Halaman yang Harus Lolos
- `GET /dosen/beranda` & `GET /dosen/dashboard`
- `GET /dosen/action/acc` & `GET /dosen/perlu-tindakan/acc`
- `GET /dosen/action/sign` & `GET /dosen/perlu-tindakan/tanda-tangan`
- `GET /dosen/perlu-tindakan/acc/{id}` (contoh ID: 7)
- `GET /dosen/perlu-tindakan/tanda-tangan/{id}` (contoh ID: 2)
- `GET /dosen/perlu-tindakan/dari-mahasiswa` & `GET /dosen/perlu-tindakan/dari-mahasiswa/{id}`
- `GET /dosen/perlu-tindakan/{mode}/{id}/pdf`
- `POST /dosen/perlu-tindakan/{mode}/{id}/tindakan` (aksi ACC, tolak, minta revisi, atau tanda tangan)
- `GET /dosen/riwayat`

## File yang Diubah
1. `app/Controllers/Dosen/DashboardController.php` — Menghubungkan statistik kartu dashboard dan daftar dokumen prioritas dosen dari basis data v2.
2. `app/Controllers/Dosen/ActionController.php` — Menangani antrean ACC, antrean tanda tangan, detail penelaahan berkas PDF, serta aksi submit tindakan verifikasi / penandatanganan dengan PIN.
3. `app/Controllers/Dosen/RiwayatController.php` — Menangani riwayat tindakan persuratan dosen.
4. `app/Models/DosenDashboard.php` — Menyesuaikan kueri antrean ACC (`action_type = 'verify'`), antrean TTD (`action_type = 'sign'`), dan metrik dokumen per `approver_user_id`.
5. `app/Models/Document.php` — Menyesuaikan metode pembacaan dokumen untuk lingkup dosen dan riwayat tanda tangan.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql`:
  - Bagian 1, LAYAR 5 (Statistik Meja Dosen & Antrean Verifikasi ACC, baris 401–464).
  - Bagian 1, LAYAR 6 (Antrean Dokumen Siap Ditandatangani Pejabat & Validasi Kredensial, baris 466–528).
  - Bagian 2, Skenario A (ACC Verifikator langkah A.6, baris 780–791 & Finalisasi Tanda Tangan Kajur langkah A.7, baris 792–826).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 2.1, 2.2, 2.3, 2.5.
- **Rujukan ADR:** [0001-konsolidasi-peran-dosen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0001-konsolidasi-peran-dosen.md) dan [0004-alokasi-nomor-surat-resmi-saat-finalisasi.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0004-alokasi-nomor-surat-resmi-saat-finalisasi.md).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada kelima berkas yang diubah.
- [x] Login sebagai Kaprodi (`verifikator@politeknik.ac.id` / `123456`):
  - Buka `/dosen/beranda`: metrik menampilkan 1 dokumen menunggu verifikasi (dokumen ID 7).
  - Buka `/dosen/action/acc`: dokumen ID 7 tampil pada tabel.
  - Buka `/dosen/perlu-tindakan/acc/7`: berkas PDF tampil; klik "Setujui (ACC)" berhasil memajukan dokumen ke tahapan berikutnya (`waiting_signature`), dan dokumen hilang dari antrean ACC Kaprodi.
- [x] Login sebagai Kajur (`dosen@politeknik.ac.id` / `123456`):
  - Buka `/dosen/action/sign`: dokumen ID 2 tampil pada antrean siap tanda tangan.
  - Buka `/dosen/perlu-tindakan/tanda-tangan/2`: masukkan PIN `123456` dan klik tanda tangani. Dokumen berhasil ditandatangani, nomor surat resmi terbit otomatis (misal `PNJ/TI/2026/...`), dan status dokumen menjadi `signed`.
- [x] Buka `/dosen/riwayat`: log tindakan persetujuan dan tanda tangan yang baru saja dieksekusi muncul dengan nomor surat dan timestamp akurat.
- [x] Skrip `php bin/smoke-test.php` memastikan seluruh rute GET dosen lolos (HTTP 200).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/dosen/beranda/index.php`, `app/Views/dosen/action/*.php`, `app/Views/dosen/riwayat/*.php`.
- Dilarang menandatangani dokumen tanpa validasi hash PIN keamanan yang cocok pada `user_signature_credentials`.
- Dilarang membocorkan antrean verifikasi pejabat lain (antrean wajib memfilter `das.approver_user_id = session_user_id`).

## Ringkasan Implementasi
### Apa yang Diubah:
1. `app/Models/DosenDashboard.php`:
   - Mengimplementasikan `overviewForUser` dengan kueri v2: menghitung metrik dokumen menunggu tanda tangan (`waiting_signature`), menunggu verifikasi (`in_verification`), dokumen langsung mahasiswa (`langsung_dosen`), dan total tanda tangan bulan berjalan dari tabel `signatures`.
   - Mengimplementasikan `getAccQueueForUser` dan `getSignatureQueueForUser` dengan pengelompokan per jenis dokumen (`document_types`), filter `approver_user_id = :uid`, dan visualisasi dinamis alur langkah tahapan (`steps`).
   - Mengimplementasikan `getFromStudentQueueForUser` untuk antrean pengajuan langsung dari mahasiswa.
   - Mengimplementasikan `findDetailForUser`, `findPendingForUser`, `findForUser`, dan `forwardToStaffTu` dengan pemeriksaan ketat wewenang pejabat per dokumen.
2. `app/Models/Document.php`:
   - Memperbarui metode `getAuditHistoryForLecturer` dari skema v1 (`verification_steps`) ke skema v2 (`document_approval_steps` & `signatures` & `audit_logs`).
   - Menghubungkan metadata pemohon mahasiswa via `applicant_user_id = students.user_id` dan unit akademik.
3. `app/Controllers/Dosen/ActionController.php`:
   - Menghubungkan antrean tanda tangan (`/dosen/action/sign`), antrean ACC (`/dosen/action/acc`), dan antrean mahasiswa (`/dosen/perlu-tindakan/dari-mahasiswa`) langsung ke model `DosenDashboard`.
   - Menghubungkan penelaahan detail dokumen dan penyajian berkas PDF inline.
   - Mendelegasikan aksi mutasi dokumen (`approve`, `sign`, `reject`, `revision`, `forward`) secara aman ke `DocumentWorkflow` (`approveStep`, `signStep`, `rejectDocument`, `requestRevisionByApprover`) serta dukungan verifikasi PIN keamanan.
4. `app/Controllers/Dosen/DashboardController.php` & `app/Controllers/Dosen/RiwayatController.php`:
   - Terintegrasi penuh dengan model `DosenDashboard` dan `Document` yang telah dimigrasi ke v2.

### Hasil Pengujian:
1. `php -l`: Lolos 100% pada seluruh berkas yang diubah tanpa galat sintaks.
2. `php bin/smoke-test.php`:
   - Sebelum implementasi: 70 lolos (89.7%), 8 gagal (10.3%).
   - Sesudah implementasi: 77 lolos (98.7%), 1 gagal (1.3% — pada tiket staff_tu terpisah).
   - Seluruh 21 rute GET dosen (`/dosen/*`) lolos 100% (HTTP 200/302).
3. `php bin/test-workflow.php`:
   - 10 dari 10 kasus uji lolos 100% (LetterNumberService & DocumentWorkflow).
4. Pengujian Otomatis Acceptance Criteria Tiket 07:
   - Skenario Kaprodi (ACC ID 7, memajukan tahapan ke `waiting_signature`, hilang dari antrean ACC) -> PASS.
   - Skenario Kajur (TTD ID 2 dengan PIN, alokasi nomor surat otomatis, `is_final = 1`, status `signed`) -> PASS.
   - Skenario Riwayat Tindakan (`/dosen/riwayat` mencatat tindakan, nomor surat, dan timestamp) -> PASS.

### Yang Belum Selesai:
- Tidak ada. Seluruh kriteria penerimaan tiket 07 terpenuhi secara utuh.
