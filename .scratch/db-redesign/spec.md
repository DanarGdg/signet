Status: ready-for-agent

# Spesifikasi: Migrasi Basis Data SIGNET ke Skema v2 & Harmonisasi Kode Aplikasi

## Problem Statement

Aplikasi SIGNET saat ini beroperasi dengan basis data generasi pertama (`signet_db`) yang memiliki kelemahan struktural, desinkronisasi skema, dan pelanggaran normalisasi:
1. **Konflik Skema & Desinkronisasi Aktor**: Skema lama memecah role akun menjadi `verifikator` dan `penandatangan`, padahal dalam operasional kampus dosen yang sama dapat memohon surat dinas, memberi verifikasi (ACC), dan menandatangani surat resmi (ADR 0001). Terdapat pula konflik struktur antara `database/schema.sql` dan `database/permintaan_dosen_setup.sql`.
2. **Kolom Sparse & Fallback Ambigu**: Tabel `documents` menggunakan empat kolom sparse yang saling tumpang-tindih (`student_id`, `staff_id`, `on_behalf_type`, `on_behalf_lecturer_id`), memaksa query dashboard dan arsip melakukan fallback berlapis untuk mengetahui pembuat dokumen versus subjek pemohon (ADR 0002).
3. **Redundansi Kredensial Tanda Tangan**: Gambar spesimen tanda tangan dan hash PIN 6 digit diduplikasi pada tabel `students` dan `lecturers`, melanggar bentuk normal ketiga (3NF) dan menyulitkan pembaruan kredensial (ADR 0005).
4. **Logika Bisnis Dead Code & Fitur Mock Session**: Layanan penomoran surat resmi (`LetterNumberService`) tidak pernah dipanggil oleh alur tanda tangan sehingga kolom `letter_number` bernilai `NULL` dan tampilan antarmuka (views) mengarang nomor palsu (ADR 0004). Pada modul Staff TU, manajemen jenis dokumen, versi template, dan buku besar arsip berjalan di atas array sesi `$_SESSION` atau data statis alih-alih tersimpan permanen di basis data MySQL (ADR 0003, ADR 0008, ADR 0009).
5. **Mutasi Status Terfragmentasi**: Perubahan status dokumen (`documents.status`, `current_step`, `verification_steps.status`, `signatures`) tersebar di berbagai controller dan model tanpa jaminan transaksi atomik, berisiko menimbulkan *inconsistent state* bila terjadi kegagalan jaringan atau server di tengah eksekusi.

Skema basis data baru (`signet_v2`) telah dirancang, dinormalisasi, diisi data seed uji, dan divalidasi kuerinya untuk 9 layar kunci dan 3 skenario penulisan data. Namun, seluruh lapisan kode PHP (`app/Models`, `app/Controllers`, `app/Services`, `app/Helpers`) masih terikat pada skema lama dan belum terintegrasi dengan basis data v2.

---

## Solution

Menyesuaikan seluruh lapisan backend PHP (Model, Controller, Service, Helper) agar beroperasi penuh di atas basis data `signet_v2` dengan tetap mempertahankan 100% tampilan antarmuka pengguna (`app/Views/`):
1. **Peralihan Basis Data sejak Awal**: Mengalihkan koneksi aplikasi ke `signet_v2` sejak tiket permulaan (Tiket 00). Halaman yang belum disesuaikan diperbolehkan menghasilkan error selama pengerjaan di branch `db-redesign`, dan kemajuan diukur secara objektif melalui pertambahan rute GET yang lolos skrip smoke-test.
2. **Pembentukan Single Authority Alur Dokumen (`App\Services\DocumentWorkflow`)**: Membangun modul alur terpusat sebagai **satu-satunya tempat** yang berwenang mengubah `documents.status`, `current_step`, `document_approval_steps`, `signatures`, dan `letter_numbers` dalam satu transaksi atomik (`PDO::beginTransaction()` / `commit()` / `rollBack()`). Modul ini sekaligus menjadi *testing seam* utama untuk pengujian logika transisi dokumen tanpa ketergantungan pada lapisan HTTP/UI.
3. **Preservasi Tampilan via Model Column Aliasing**: Seluruh view di `app/Views/` tidak dimodifikasi. Setiap Model bertanggung jawab memetakan kolom baru dari skema v2 menjadi nama alias kolom lama yang diekspektasikan oleh template view (contoh: `d.submission_code AS tracking_number`, `das.approver_user_id AS verifier_id`, `COALESCE(ln.letter_number, d.letter_number) AS letter_number`).
4. **Harmonisasi Peran Akun Menjadi Dosen**: Mengeliminasi role akun otentikasi `verifikator` dan `penandatangan`. Seluruh tenaga pendidik menggunakan role tunggal `dosen`, sedangkan peran verifikasi (ACC) dan tanda tangan ditangani secara dinamis melalui penugasan tahapan pada `document_approval_steps` (ADR 0001).
5. **Realisasi Fitur Staff TU ke MySQL**: Menghapus implementasi mock `$_SESSION` pada manajemen jenis dokumen dan versi template, serta mengganti mock array arsip surat dengan kueri proyeksi transaksional `v_buku_besar_arsip` (ADR 0008, ADR 0009).
6. **Alokasi Nomor Surat Resmi Atomik Saat Finalisasi**: Mengintegrasikan `LetterNumberService` ke dalam tahapan tanda tangan akhir di `DocumentWorkflow` sehingga nomor surat resmi tersimpan secara atomik dan bebas dari duplikasi urutan (ADR 0004).

Rujukan detail rancangan query dan pemetaan per layar mengacu pada dokumen:
- [02-traceability.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/db-redesign/02-traceability.md) (Matriks keterlacakan layar ke tabel/kolom v2).
- [04-screen-queries.sql](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/db-redesign/04-screen-queries.sql) (Kueri SQL referensi teruji untuk 9 layar kunci dan 3 skenario penulisan).

---

## User Stories

### Mahasiswa
1. Sebagai Mahasiswa, saya ingin masuk ke sistem menggunakan email atau NIM saya dengan kata sandi terenkripsi, agar saya dapat mengakses dashboard akademik saya dengan aman.
2. Sebagai Mahasiswa, saya ingin melihat statistik dokumen saya (Dalam Proses, Selesai, Perlu Tindakan/Revisi) dan 5 dokumen terakhir pada Beranda Mahasiswa, agar saya mengetahui progres dokumen saya saat ini.
3. Sebagai Mahasiswa, saya ingin melihat daftar jenis dokumen aktif yang disediakan oleh jurusan atau program studi saya, agar saya dapat memilih format permohonan surat yang tepat.
4. Sebagai Mahasiswa, saya ingin mengajukan surat baru (jalur pejabat, langsung dosen, atau tanda tangan mandiri) dengan mengunggah berkas PDF dan mengisi judul serta catatan, agar permohonan saya masuk ke antrean verifikasi.
5. Sebagai Mahasiswa, saya ingin memantau daftar dokumen saya yang sedang dalam proses verifikasi atau menunggu tanda tangan beserta posisi verifikator saat ini, agar saya mengetahui siapa yang sedang menelaah dokumen saya.
6. Sebagai Mahasiswa, saya ingin melihat dokumen yang memerlukan perbaikan berkas beserta alasan penolakan atau instruksi revisi dari pemeriksa, agar saya dapat memperbaiki kesalahan berkas saya.
7. Sebagai Mahasiswa, saya ingin mengunggah draf perbaikan berkas baru pada dokumen berstatus revisi tanpa menghapus riwayat berkas sebelumnya, agar draf baru tercatat sebagai versi berikutnya dan masuk kembali ke antrean pemeriksaan Staff TU.
8. Sebagai Mahasiswa, saya ingin melihat daftar dokumen yang telah selesai disahkan dan mengunduh berkas PDF final yang telah dilengkapi tanda tangan digital dan nomor surat resmi, agar saya dapat menggunakan surat dinas tersebut untuk keperluan akademik.
9. Sebagai Mahasiswa, saya ingin melihat riwayat berkas dokumen yang ditandatangani mandiri dan mengunduh hasil berkasnya, agar saya memiliki arsip dokumen yang telah saya sahkan sendiri.
10. Sebagai Mahasiswa, saya ingin membuka rincian dokumen untuk melihat garis waktu riwayat tahapan persetujuan dan riwayat seluruh versi berkas yang pernah diunggah, agar transparansi proses persuratan terjamin.
11. Sebagai Mahasiswa, saya ingin mengunduh master template berkas resmi (DOCX/PDF) dari katalog template prodi saya, agar saya dapat menyusun draf permohonan sesuai format standar institusi.
12. Sebagai Mahasiswa, saya ingin mengakses studio tanda tangan mandiri untuk menempatkan spesimen tanda tangan saya pada halaman dokumen PDF dan mengonfirmasinya dengan PIN keamanan 6 digit, agar dokumen saya memiliki keabsahan hukum mandiri.
13. Sebagai Mahasiswa, saya ingin mengatur spesimen tanda tangan saya melalui kanvas gambar atau unggahan berkas PNG transparan, agar tanda tangan visual saya tersimpan pada kredensial akun saya.
14. Sebagai Mahasiswa, saya ingin membuat atau mengubah kode PIN keamanan 6 digit saya, agar setiap pembubuhan tanda tangan mandiri terlindungi oleh otentikasi lapis kedua.

### Dosen (Tenaga Pendidik / Verifikator / Penandatangan)
15. Sebagai Dosen, saya ingin login menggunakan satu role terpadu (`dosen`), agar saya tidak perlu berpindah-pindah akun untuk bertindak sebagai pemohon, verifikator, maupun penandatangan.
16. Sebagai Dosen, saya ingin melihat kartu metrik pada dashboard (Perlu Tanda Tangan, Perlu ACC, Dari Mahasiswa Langsung, Selesai Bulan Ini) dan daftar dokumen prioritas, agar saya dapat memprioritaskan tindakan persuratan hari ini.
17. Sebagai Dosen bertindak sebagai Verifikator, saya ingin melihat antrean dokumen yang memerlukan pemeriksaan/ACC pada tahapan saya, agar berkas mahasiswa dapat segera ditelaah.
18. Sebagai Dosen bertindak sebagai Verifikator, saya ingin menelaah dokumen PDF di antrean ACC dan memberikan persetujuan (ACC) dengan catatan opsional, agar dokumen melangkah ke tahapan pejabat berikutnya.
19. Sebagai Dosen bertindak sebagai Verifikator, saya ingin mengembalikan dokumen ke status revisi dengan menyertakan alasan yang jelas, agar mahasiswa pemohon dapat memperbaiki drafnya.
20. Sebagai Dosen bertindak sebagai Verifikator, saya ingin menolak pengajuan dokumen secara mutlak jika permohonan tidak layak, agar proses persuratan dihentikan permanen.
21. Sebagai Dosen bertindak sebagai Penandatangan, saya ingin melihat antrean dokumen yang menunggu tanda tangan digital resmi institusi, agar surat dinas dapat segera disahkan.
22. Sebagai Dosen bertindak sebagai Penandatangan, saya ingin mengesahkan surat resmi dengan memasukkan PIN 6 digit saya dan membubuhkan stempel digital QR Code, agar dokumen resmi berstatus `signed` dan otomatis mendapatkan nomor surat resmi legal.
23. Sebagai Dosen, saya ingin memeriksa permohonan surat jalur langsung dari mahasiswa tanpa perantara Staff TU, agar pelayanan akademik langsung dapat diselesaikan secara cepat.
24. Sebagai Dosen, saya ingin mengajukan tiket permohonan pembuatan surat dinas/kegiatan kepada Staff TU (`permintaan_dosen`) dengan melampirkan berkas bukti pendukung, agar staf dapat membantu administrasi persuratan dinas saya.
25. Sebagai Dosen, saya ingin memantau status tiket permohonan surat dinas saya (Baru, Diproses, Menunggu Info, Selesai, Dialihkan) dan mengunduh berkas surat jadi yang dikirimkan oleh Staff TU, agar saya memperoleh berkas resmi kegiatan saya.
26. Sebagai Dosen, saya ingin membatalkan tiket permohonan surat dinas saya yang masih berstatus baru jika agenda dinas mengalami perubahan, agar Staff TU tidak memproses tiket tersebut.
27. Sebagai Dosen, saya ingin melihat log riwayat tindakan persuratan yang pernah saya lakukan (tanda tangan, verifikasi, penolakan) beserta tanggal dan nomor surat, agar saya memiliki jejak akuntabilitas pribadi.
28. Sebagai Dosen, saya ingin membubuhkan tanda tangan mandiri pada dokumen kerja pribadi menggunakan studio tanda tangan dan validasi PIN, agar dokumen kerja dosen dapat disahkan secara cepat.
29. Sebagai Dosen, saya ingin mengelola spesimen tanda tangan visual dan PIN keamanan 6 digit saya pada menu pengaturan, agar kredensial penandatanganan saya selalu mutakhir dan aman.

### Staff Tata Usaha (Staff TU)
30. Sebagai Staff TU, saya ingin melihat statistik operasional persuratan jurusan (Perlu Diperiksa, Sedang Diproses, Selesai Hari Ini, Arsip) dan daftar pengajuan mahasiswa terbaru, agar operasional harian terdistribusi dengan baik.
31. Sebagai Staff TU, saya ingin melihat antrean dokumen masuk yang menunggu verifikasi awal berkas (`checking_staff`), agar kelayakan administrasi mahasiswa dapat segera divalidasi.
32. Sebagai Staff TU, saya ingin meneruskan dokumen yang memenuhi syarat ke Verifikator atau Penandatangan yang ditugaskan, agar dokumen masuk ke tahapan alur persetujuan resmi.
33. Sebagai Staff TU, saya ingin mengembalikan dokumen yang berkasnya kurang lengkap kepada mahasiswa dengan instruksi revisi, agar mahasiswa mengunggah draf perbaikan.
34. Sebagai Staff TU, saya ingin mengkustomisasi urutan tahapan dan personil pejabat penandatangan pada dokumen berjalan tertentu tanpa merusak master template jenis dokumen, agar alur persuratan fleksibel terhadap kondisi dinas riil.
35. Sebagai Staff TU, saya ingin membuatkan pengajuan surat atas nama Mahasiswa, Dosen, atau Unit Internal Jurusan dengan pencatatan akun pembuat dokumen (`created_by`) dan subjek pemohon yang terpisah bersih, agar tanggung jawab penginputan tercatat akurat.
36. Sebagai Staff TU, saya ingin menerbitkan surat resmi massal (batch) melalui unggahan berkas spreadsheet data mahasiswa, agar pembuatan surat dinas rombongan belajar dapat selesai efisien.
37. Sebagai Staff TU, saya ingin memantau daftar pengajuan surat yang saya buat atas nama pihak lain dan memiliki hak untuk menarik kembali pengajuan sebelum ditandatangani, agar draf yang salah tidak terlanjur diproses oleh pejabat.
38. Sebagai Staff TU, saya ingin mengelola master jenis dokumen (tambah, edit, ubah status aktif/nonaktif) secara permanen di database MySQL `document_types`, agar jenis surat tersimpan persisten dan tidak hilang saat sesi berakhir.
39. Sebagai Staff TU, saya ingin mengunggah berkas template surat resmi dan mencatat setiap riwayat perubahannya ke tabel `document_templates` dan `document_template_versions`, agar versi template terpelihara riwayat auditnya di database.
40. Sebagai Staff TU, saya ingin menelusuri buku besar arsip persuratan resmi berbasis kueri view `v_buku_besar_arsip` dengan filter tahun, jenis surat, nomor surat, dan unit akademik, agar data arsip selalu terintegrasi dengan status dokumen mutakhir.
41. Sebagai Staff TU, saya ingin melihat daftar tiket permintaan surat dari para dosen, menelaah berkas lampirannya, memproses draf dokumen resmi, dan mengunggah berkas surat jadi berstatus `selesai` ke dosen pemohon, agar permohonan dinas dosen terlayani optimal.
42. Sebagai Staff TU, saya ingin memantau log aktivitas sistem (`audit_logs`) secara terpusat untuk keperluan audit keamanan, kepatuhan legal, dan pelacakan riwayat sistem.

### Tamu / Publik
43. Sebagai Pihak Luar atau Pemeriksa Dokumen, saya ingin memverifikasi keabsahan dokumen akademik resmi melalui pemindaian kode QR atau memasukkan kode pelacakan/nomor surat resmi pada halaman publik `/verification`, agar saya dapat memastikan surat tersebut asli dan diterbitkan resmi oleh institusi.

### Pengembang / Tim Teknis
44. Sebagai Pengembang, saya ingin kemajuan migrasi diukur secara kuantitatif melalui jumlah rute GET yang lolos smoke-test otomatis, agar status progres proyek transparan dan terukur tanpa asumsi.
45. Sebagai Pengembang, saya ingin seluruh perubahan status dokumen, tahapan, penandatanganan, dan penomoran surat terkapsul dalam modul `DocumentWorkflow`, agar logika transaksi persuratan bebas dari race condition dan mudah diuji secara independen.

---

## Implementation Decisions

### 1. Modul Alur Dokumen Terpadu: `App\Services\DocumentWorkflow`

Ditetapkan modul `App\Services\DocumentWorkflow` sebagai **SATU-SATUNYA TEMPAT** di seluruh kode aplikasi yang berhak mengeksekusi mutasi pada:
- `documents.status` dan `documents.current_step`
- `documents.letter_number`, `documents.file_path`, `documents.rejection_reason`
- `document_approval_steps` (status, action_at, rejection_reason, decision_note)
- `signatures` (insert rekaman tanda tangan digital atau mandiri)
- `letter_numbers` (alokasi nomor surat resmi via `LetterNumberService`)
- `document_versions` (penandaan `is_final = 1` saat status `signed`)
- `notifications` dan `audit_logs` (pemicuan notifikasi dan jejak audit otomatis dalam alur persuratan)

Seluruh operasi di dalam `DocumentWorkflow` wajib dibungkus dalam blok transaksi database:
```php
$db->beginTransaction();
try {
    // 1. Validasi prasyarat status saat ini (optimistic guard)
    // 2. Mutasi status tahapan approval step
    // 3. Mutasi status dokumen utama
    // 4. Pembubuhan signature & hashing (jika aksi sign/self_sign)
    // 5. Alokasi nomor surat resmi (jika langkah final & requires_letter_number = 1)
    // 6. Penandaan dokumen versi final (is_final = 1 jika status signed)
    // 7. Insert notification & audit_log
    $db->commit();
} catch (\Throwable $e) {
    $db->rollBack();
    throw $e;
}
```

#### Prototype Snippet: Antarmuka State Machine `DocumentWorkflow`
*(Berdasarkan sintesis transisi Bagian C dokumen analisis dan keputusan konfirmasi)*
```php
namespace App\Services;

class DocumentWorkflow {
    // Pendaftaran draf pengajuan baru (Mahasiswa atau Staff TU)
    public static function createSubmission(array $documentData, array $routeSteps, int $uploaderUserId, string $filePath, int $fileSize): int;

    // Staff TU memeriksa dan meneruskan draf ke verifikator/penandatangan
    public static function forwardByStaff(int $documentId, int $staffUserId, ?array $customizedSteps = null, ?string $note = null): bool;

    // Staff TU mengembalikan draf ke mahasiswa untuk perbaikan berkas
    public static function returnForRevisionByStaff(int $documentId, int $staffUserId, string $reason): bool;

    // Mahasiswa mengunggah versi perbaikan draf (append-only ke document_versions)
    public static function submitRevision(int $documentId, int $studentUserId, string $filePath, int $fileSize, ?string $notes = null): bool;

    // Verifikator (Dosen) menyetujui langkah tahapan (ACC)
    public static function approveStep(int $documentId, int $stepOrder, int $approverUserId, ?string $decisionNote = null): bool;

    // Verifikator / Penandatangan mengembalikan dokumen untuk revisi
    public static function requestRevisionByApprover(int $documentId, int $stepOrder, int $approverUserId, string $reason): bool;

    // Penolakan mutlak dokumen oleh Verifikator / Penandatangan / Staff TU
    public static function rejectDocument(int $documentId, int $actorUserId, string $reason, ?int $stepOrder = null): bool;

    // Penandatangan akhir membubuhkan tanda tangan digital & alokasi nomor surat
    public static function signStep(int $documentId, int $stepOrder, int $signerUserId, string $pin, string $signatureHash, array $requestMeta): string;

    // Eksekusi tanda tangan mandiri (self-sign) langsung final tanpa alur verifikasi
    public static function executeSelfSign(int $documentId, int $userId, string $pin, string $signatureHash, array $requestMeta): bool;

    // Pembuat dokumen menarik kembali pengajuan sebelum diproses
    public static function withdraw(int $documentId, int $creatorUserId, string $reason): bool;
}
```

### 2. Modul Penomoran Surat Resmi: `App\Services\LetterNumberService`

Menyesuaikan modul `App\Services\LetterNumberService` agar bekerja di atas skema `signet_v2`:
- Mengubah referensi kolom `number_format` menjadi `letter_number` sesuai tabel `letter_numbers` v2.
- Mengubah foreign key `allocated_by` merujuk ke `users.id` (bukan `staff.id`) per ADR 0004 sehingga dosen penandatangan akhir tercatat sah sebagai pihak pengalokasi nomor surat.
- Mekanisme penguncian baris `SELECT FOR UPDATE` pada `(academic_unit_id, year)` dipertahankan untuk mencegah race condition urutan penomoran (`sequence_number`).
- Method `allocate()` **hanya dipanggil secara internal** oleh `DocumentWorkflow::signStep()` saat dokumen mencapai status `signed` dan master `document_types.requires_letter_number = 1`.

### 3. Strategi Peralihan Basis Data dan Pengukuran Kemajuan

- **Tiket 00**: File konfigurasi `config/database.php` langsung dialihkan ke basis data `signet_v2`.
- Selama pengembangan di branch `db-redesign`, rute atau halaman yang belum disesuaikan diperbolehkan menghasilkan error database. Tidak ada mekanisme *dual-database abstraction* atau fallback runtime ke database lama.
- Kemajuan implementasi diukur secara transparan berdasarkan metrik jumlah rute yang lolos skrip smoke-test mandiri (`bin/smoke-test.php`).

### 4. Aturan Penulisan Kode (Coding Rules)

- **UI / Views dipertahankan 100%**: Tidak ada perubahan berkas di dalam `app/Views/`. Seluruh variabel, alias kolom, dan struktur array yang dikonsumsi oleh view wajib dipenuhi oleh Model.
- **Model Column Aliasing**: Model bertanggung jawab mengubah skema v2 menjadi bentuk yang kompatibel dengan view, antara lain:
  - `d.submission_code AS tracking_number`
  - `das.approver_user_id AS verifier_id`
  - `das.action_at AS verified_at`
  - `COALESCE(ln.letter_number, d.letter_number, '-') AS letter_number`
  - Penggabungan nama pemohon via CASE WHEN `d.applicant_type` ('mahasiswa' -> `students.name`, 'dosen' -> `lecturers.name`, 'unit_internal' -> `academic_units.name`).
- **SQL Baru Hanya di Model & Service**: Dilarang menulis raw SQL query langsung di dalam method Controller. Controller hanya bertugas memvalidasi input HTTP, memeriksa hak akses sesi, memanggil method Model/Service, dan mengembalikan respons view atau JSON.
- **Harmonisasi Role Akun**: Seluruh pengecekan middleware dan routing yang sebelumnya mencakup `verifikator` atau `penandatangan` diselaraskan menjadi `dosen`. Role akun otentikasi eksklusif hanya tiga: `mahasiswa`, `dosen`, dan `staff_tu`.
- **Migrasi Mock Session Staff TU**:
  - `DocumentTypeController`: Mengganti penyimpanan `$_SESSION['staff_custom_doc_types']` menjadi operasi CRUD pada tabel `document_types`.
  - `TemplateController`: Mengganti penyimpanan `$_SESSION['staff_template_versions']` dan DDL runtime menjadi operasi pada tabel `document_templates` dan `document_template_versions`.
  - `ArsipSurat`: Mengganti fallback data statis menjadi pembacaan database view `v_buku_besar_arsip`.

### 5. Aturan Perubahan Skema (Schema Change Governance)

Jika selama pengerjaan sebuah tiket ditemukan kebutuhan penambahan kolom atau perbaikan struktur basis data:
1. Perubahan wajib dicatat secara langsung pada tiga berkas sinkron di tiket yang sama:
   - `database/schema_v2.sql` (definisi DDL)
   - `docs/db-redesign/01-erd-v2.md` (kamus data dan diagram)
   - `docs/db-redesign/03-migration-map.md` (pemetaan migrasi)
2. Setiap perubahan dicatat di bagian catatan amandemen pada deskripsi tiket.
3. Jika perubahan bersifat struktural mendasar atau sulit dibalik (*one-way door*), dibuatkan berkas Keputusan Arsitektur baru (`docs/adr/0010-...md`) sebelum kode digabungkan.

---

## Testing Decisions

### 1. Prinsip Pengujian
- Pengujian berfokus murni pada perilaku eksternal (*observable behavior*) dan integritas transaksional, bukan pada detail implementasi privat.
- Pengujian otomatis tidak menguji rendering HTML/CSS, melainkan memastikan respons status HTTP, ketiadaan uncaught exception / SQL error, serta kebenaran logika transisi status dan keutuhan data di database.

### 2. Lapisan Pengujian Otomatis

#### A. Skrip Smoke-Test HTTP Route (`bin/smoke-test.php`)
- Skrip CLI mandiri yang mensimulasikan sesi login untuk masing-masing dari 3 peran pengguna (`mahasiswa`, `dosen`, `staff_tu`) dan melakukan request internal ke seluruh rute `GET` yang terdaftar pada `config/routes.php`.
- Memvalidasi bahwa setiap rute GET mengembalikan status kode HTTP 200 OK (atau 302 redirect yang sah) tanpa error `PDOException`, `QueryException`, atau PHP `Fatal error`.
- Berfungsi sebagai gerbang utama (*quality gate*) pengukur kemajuan tiket per modul.

#### B. Tes Otomatis Logika Murni (Unit / Integration Test di `DocumentWorkflow` & `LetterNumberService`)
- **Pengujian Alokasi Nomor Surat (`LetterNumberServiceTest`)**:
  - Memvalidasi format string nomor surat sesuai unit akademik dan tahun kalender berjalan.
  - Memvalidasi penambahan nilai urutan (`sequence_number`) secara atomik.
  - Menguji pencegahan duplikasi nomor urut pada kondisi panggilan berulang.
- **Pengujian Transisi Siklus Dokumen (`DocumentWorkflowTest`)**:
  - Memvalidasi siklus penuh pengajuan jalur pejabat: `draft` -> `checking_staff` -> `in_verification` -> `waiting_signature` -> `signed`.
  - Memvalidasi alokasi nomor surat dan penandaan `document_versions.is_final = 1` hanya terjadi saat status berpindah ke `signed`.
  - Memvalidasi siklus revisi berkas: `checking_staff` / `in_verification` -> `revision_needed` -> `submitRevision` -> `checking_staff` dengan penambahan nomor versi baru pada `document_versions`.
  - Memvalidasi siklus penolakan permanen (`rejected`) dan penarikan berkas (`withdrawn`).
  - Memvalidasi *atomic rollback*: memastikan jika terjadi kegagalan pada langkah penomoran surat atau tanda tangan, seluruh perubahan status dokumen dan approval steps otomatis dibatalkan (*clean rollback*).

### 3. Pengujian Manual Berbasis Akun Seed
Pengujian end-to-end dilakukan menggunakan akun seed standar dari `database/seeds_v2.sql`:
- Mahasiswa: `mahasiswa@politeknik.ac.id` (NIM: 2207421001, PIN default: `123456`)
- Dosen Verifikator / Kaprodi: `verifikator@politeknik.ac.id` (NIP: 198503152010121002, PIN: `123456`)
- Dosen Penandatangan / Kajur: `dosen@politeknik.ac.id` / `penandatangan@politeknik.ac.id` (PIN: `123456`)
- Staff TU: `stafftu@politeknik.ac.id` (NIP: 199001012015011001)

### 4. Rujukan Query Teruji (Prior Art)
Seluruh kueri pengujian mengacu pada prototipe kueri yang telah divalidasi pada:
- `scratch/test_screens.php` (pengujian query baca untuk 9 layar kunci).
- `scratch/test_scenarios.php` (pengujian 3 skenario tulis: pengajuan mahasiswa, telaah & teruskan TU, serta finalisasi tanda tangan dosen dengan penomoran surat).

---

## Out of Scope

Hal-hal berikut secara tegas berada di luar cakupan spesifikasi ini (*Out of Scope*):
1. **Perubahan Tampilan / UI / CSS**: Tidak ada perombakan desain antarmuka, penggantian framework styling, modifikasi layout template Blade/PHP views, atau perubahan asset CSS/JS frontend.
2. **Penambahan Fitur Bisnis Baru di Luar Persuratan**: Tidak mencakup integrasi pengiriman email SMTP aktual, notifikasi WhatsApp Gateway, integrasi webhook eksternal, atau integrasi sertifikat elektronik e-Sign Kominfo / BSrE.
3. **Modifikasi Struktur Master Kelembagaan Dinamis**: Tabel `academic_units` tetap diperlakukan sebagai master data hierarki statis institusi (tidak ditambahkan antarmuka CRUD unit akademik untuk pengguna).
4. **Perubahan Konfigurasi Web Server**: Tidak mengubah arsitektur Apache/Nginx, SSL/TLS reverse proxy, atau pengaturan PHP-FPM di luar kebutuhan runtime aplikasi SIGNET standar.

---

## Further Notes

### Analisis Risiko & Mitigasi

| Potensi Risiko | Tingkat Dampak | Strategi Mitigasi Teknis |
|---|---|---|
| **Regresi Tampilan (View Key Error)**: Terjadi error *undefined index* di view akibat perbedaan nama kolom skema v2 dengan skema lama. | Tinggi | Seluruh Model wajib menerapkan aliasing eksplisit pada SELECT query untuk mereplikasi nama kunci array skema lama persis seperti yang diharapkan view. |
| **Race Condition Penomoran Surat**: Dua penandatangan akhir menyelesaikan surat pada detik yang sama di unit yang sama. | Kritis | Query alokasi di `LetterNumberService` menggunakan transaksi `SELECT FOR UPDATE` dengan batas isolasi kuat pada baris unit & tahun kalender, didukung constraint `UNIQUE (academic_unit_id, sequence_number, year)`. |
| **Inkonsistensi Status Dokumen vs Steps**: Dokumen berstatus `signed` tetapi tahapan langkah masih berstatus `pending`. | Kritis | Seluruh transisi status didelegasikan hanya melalui `DocumentWorkflow` dalam satu transaksi atomik. Tidak ada controller atau model lain yang diizinkan mengupdate status secara independen. |
| **Kebocoran Hak Akses Dosen**: Dosen tanpa wewenang mengakses antrean telaah dokumen pejabat struktural. | Sedang | Kueri antrean telaah dosen wajib memfilter kecocokan `document_approval_steps.approver_user_id = :current_user_id` dan `document_approval_steps.status = 'pending'`. |
| **Data Orphan pada Permintaan Dosen**: Tiket permintaan dosen terhapus sementara dokumen resmi telah terbit. | Rendah | Diterapkan foreign key constraint `ON DELETE SET NULL` pada kolom `permintaan_dosen.related_document_id`. |

### Pertanyaan Terbuka (Open Questions)

1. **Retensi Berkas PDF Fisik saat Revisi**: Apakah berkas PDF draf lama yang telah digantikan oleh draf revisi perlu dibersihkan secara berkala melalui cron job, ataukah tetap disimpan permanen di direktori storage institusi untuk kebutuhan kepatuhan hukum penuh?
2. **Kustomisasi Format Nomor Surat**: Saat ini format penomoran menggunakan format standar institusi `PNJ/{UNIT_CODE}/{YEAR}/{SEQUENCE}`. Apakah ke depan perlu disediakan antarmuka bagi Staff TU untuk mengatur pola format penomoran per jenis dokumen?
