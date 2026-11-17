# Matriks Penelusuran Antarmuka ke Skema v2 (Traceability Matrix)

Dokumen ini memetakan setiap halaman antarmuka pengguna (UI), elemen tampilan data, field input, dan aksi sistem dari [00-as-is.md](00-as-is.md) ke tabel dan kolom basis data SIGNET Generasi ke-2 (v2). 

> **Jaminan Kepatuhan**: Dokumen ini membuktikan prinsip **"Tidak Boleh Ada Field UI Tanpa Rumah"**. Seluruh elemen tampilan dan input yang dibutuhkan oleh antarmuka mahasiswa, dosen, dan staf TU memiliki tempat penyimpanan yang jelas, ternormalisasi, dan memenuhi 3NF pada basis data v2.

---

## 1. Antarmuka Role Mahasiswa (`role: mahasiswa`)

### 1.1. Beranda Mahasiswa (`GET /dashboard`)
* **View Path**: `app/Views/mahasiswa/dashboard/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Greeting Nama Mahasiswa | `students.name` | JOIN `users.id = students.user_id` |
| Program Studi & Kelas | `academic_units.name`, `students.class_name` | JOIN `students.academic_unit_id = academic_units.id` |
| Kartu Metrik: Dokumen Dalam Proses | `documents.status` | `COUNT(*) WHERE applicant_user_id = :uid AND status IN ('checking_staff','in_verification','waiting_signature')` |
| Kartu Metrik: Dokumen Selesai | `documents.status` | `COUNT(*) WHERE applicant_user_id = :uid AND status = 'signed'` |
| Kartu Metrik: Perlu Tindakan/Revisi | `documents.status` | `COUNT(*) WHERE applicant_user_id = :uid AND status = 'revision_needed'` |
| Tabel 5 Dokumen Terakhir: Kode Pengajuan | `documents.submission_code` | Menggantikan fallback tracking number |
| Tabel: Nama Jenis Surat | `document_types.name` | JOIN `documents.document_type_id = document_types.id` |
| Tabel: Perihal / Keperluan | `documents.title` | Judul dokumen |
| Tabel: Pemeriksa / Posisi Alur | `document_approval_steps.role_label` | Diambil dari langkah dengan urutan `documents.current_step` |
| Tabel: Penandatangan | `lecturers.name` | Diambil dari nama dosen pada langkah dengan `action_type = 'sign'` |
| Tabel: Status Dokumen | `documents.status` | Menggunakan ENUM status deterministik v2 |
| Tabel: Tanggal Pengajuan | `documents.created_at` | Format tanggal lokal |

* **Field Input & Aksi**:
  - Filter status / Search: Kueri `SELECT ... WHERE documents.title LIKE :q OR documents.submission_code LIKE :q`
  - Klik baris: Redirect ke `/my-documents/{id}`

---

### 1.2. Ajukan Dokumen Baru (`GET /submissions/create`, `POST /submissions/store`)
* **View Path**: `app/Views/mahasiswa/submissions/create.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Identitas Pemohon (Nama, NIM, Prodi, Kelas) | `students.name`, `students.nim`, `academic_units.name`, `students.class_name` | Menampilkan profil mahasiswa yang login |
| Pilihan Jenis Dokumen Aktif | `document_types.id`, `document_types.name`, `document_types.category`, `document_types.description` | `SELECT * FROM document_types WHERE is_active = 1 AND (academic_unit_id IS NULL OR academic_unit_id = :user_unit)` |
| Diagram Preview Alur Persetujuan Default | `approval_routes.step_order`, `approval_routes.role_label`, `approval_routes.action_type` | Membaca blueprint master alur default berdasarkan jenis surat yang dipilih |
| Dropdown Dosen Tujuan (jalur langsung dosen) | `lecturers.name`, `lecturers.nip`, `users.id` | Daftar dosen aktif pada prodi untuk surat jalur `langsung_dosen` |

| Field Input Form | Target Tabel & Kolom v2 | Validasi & Format v2 |
|---|---|---|
| `document_type_id` | `documents.document_type_id` | INT, Foreign Key ke `document_types(id)` |
| `custom_type_name` | `documents.title` | Jika jenis surat 'lainnya', dimasukkan sebagai judul/keperluan surat |
| `target_signer_id` | `document_approval_steps.approver_user_id` | Disimpan pada langkah tanda tangan jika jalur langsung dosen |
| `title` (Perihal) | `documents.title` | VARCHAR(255), wajib diisi |
| `notes` (Catatan untuk Admin TU) | `documents.notes` | TEXT, catatan opsional dari pengaju |
| `document_file` (PDF, max 5MB) | `documents.file_path`, `document_versions.file_path`, `document_versions.file_size` | File PDF disimpan ke storage; path dicatat di `documents` dan versi 1 di `document_versions` |

* **Aksi Basis Data Saat Submit (`POST /submissions/store`)**:
  1. `INSERT INTO documents` (`submission_code`, `title`, `document_type_id`, `created_by = user.id`, `applicant_type = 'mahasiswa'`, `applicant_user_id = user.id`, `applicant_academic_unit_id = student.academic_unit_id`, `route_type`, `status = 'checking_staff'` atau `'waiting_signature'`, `file_path`, `notes`).
  2. `INSERT INTO document_versions` (`document_id`, `version_number = 1`, `file_path`, `file_size`, `uploaded_by = user.id`, `change_notes = 'Pengajuan awal'`, `is_final = 0`).
  3. Menyalin blueprint alur: `INSERT INTO document_approval_steps` (`document_id`, `step_order`, `approver_user_id`, `role_type`, `role_label`, `action_type`, `status = 'pending'`).
  4. `INSERT INTO notifications` untuk Staff TU prodi terkait.
  5. `INSERT INTO audit_logs` (`user_id`, `document_id`, `action = 'SUBMIT_DOCUMENT'`, `description = 'Mahasiswa mengajukan dokumen baru'`).

---

### 1.3. Dokumen Saya — Dalam Proses (`GET /my-documents/in-progress`)
* **View Path**: `app/Views/mahasiswa/my-documents/in-progress.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Counter Tab: Semua | `documents.status` | Count status `checking_staff`, `in_verification`, `waiting_signature` |
| Counter Tab: Menunggu Verifikasi | `documents.status` | Count status `checking_staff`, `in_verification` |
| Counter Tab: Menunggu TTD | `documents.status` | Count status `waiting_signature` |
| Tabel: Kode Pengajuan | `documents.submission_code` | Kode alfanumerik unik |
| Tabel: Nama Jenis Surat & Perihal | `document_types.name`, `documents.title` | Judul dan klasifikasi surat |
| Tabel: Tahapan Saat Ini | `document_approval_steps.role_label`, `document_approval_steps.status` | Diambil dari langkah dengan `step_order = documents.current_step` |
| Tabel: Nama Pejabat/Verifikator | `lecturers.name` / `staff.name` | JOIN `document_approval_steps.approver_user_id = users.id` |
| Tabel: Tanggal & Waktu Diajukan | `documents.created_at` | Format tanggal lengkap |

* **Field Input & Aksi**:
  - Search bar & Filter jenis surat: Filter kueri `SELECT ... WHERE documents.applicant_user_id = :uid AND documents.status IN (...)`.

---

### 1.4. Dokumen Saya — Perlu Revisi (`GET /my-documents/revision`)
* **View Path**: `app/Views/mahasiswa/my-documents/revision.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Tab: Semua, Dari Staff TU, Dari Dosen | `documents.status`, `document_approval_steps.role_type` | Filter status `revision_needed` atau `rejected` |
| Catatan / Alasan Penolakan/Revisi | `documents.rejection_reason` / `document_approval_steps.rejection_reason` | Menampilkan pesan catatan koreksi dari staf atau verifikator |
| Versi Berkas yang Perlu Direvisi | `documents.file_path`, `document_versions.version_number` | Tautan unduh draf yang ditolak/diminta revisi |
| Tanggal Pengembalian Berkas | `documents.updated_at` | Timestamp saat status diubah ke `revision_needed` |

* **Field Input & Aksi**:
  - Tombol "Unggah Revisi": Membuka modal re-upload (`modal-reupload.php`).

---

### 1.5. Dokumen Saya — Selesai (`GET /my-documents/completed`)
* **View Path**: `app/Views/mahasiswa/my-documents/completed.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Nomor Surat Resmi | `documents.letter_number` (dan `letter_numbers.letter_number`) | Nomor legal resmi asli tanpa fallback palsu |
| Nama Jenis Surat & Perihal | `document_types.name`, `documents.title` | Data surat |
| Pejabat Penandatangan Akhir | `lecturers.name`, `lecturers.position` | JOIN `signatures` -> `users` -> `lecturers` |
| Tanggal Selesai & Disahkan | `signatures.signed_at` / `letter_numbers.allocated_at` | Timestamp resmi saat surat selesai ditandatangani |
| Berkas Unduhan PDF Final | `documents.file_path` (dengan `document_versions.is_final = 1`) | Berkas PDF sah bertanda tangan digital dan ber-QR code |

---

### 1.6. Dokumen Saya — Ditandatangani Sendiri (`GET /my-documents/self-signed`)
* **View Path**: `app/Views/mahasiswa/my-documents/self-signed.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Kode Dokumen Mandiri | `documents.submission_code` | Kode unik berformat `MND-YYYY-XXXX` |
| Judul Dokumen Mandiri | `documents.title` | Judul dokumen yang ditandatangani sendiri |
| Waktu Pembubuhan Tanda Tangan | `signatures.signed_at` | Diambil dari `signatures WHERE signature_type = 'self_sign'` |
| Tombol Unduh PDF Hasil Mandiri | `documents.file_path` | Berkas PDF hasil stempel tanda tangan mandiri |

---

### 1.7. Detail Dokumen Mahasiswa & Modal Reupload (`GET /my-documents/{id}`, `POST reupload`)
* **View Path**: `app/Views/mahasiswa/my-documents/detail.php`, `partials/modal-reupload.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Info Header: Kode, Judul, Jenis Surat | `documents.submission_code`, `documents.title`, `document_types.name` | Metadata dokumen |
| Nomor Surat Resmi | `documents.letter_number` | Tampil jika sudah `signed`, strip (`-`) jika masih proses |
| Status Dokumen Badge | `documents.status` | Badge warna dinamis berdasarkan ENUM v2 |
| Visual Stepper / Timeline Alur | `document_approval_steps.step_order`, `role_label`, `status`, `rejection_reason`, `action_at` | Menampilkan rantai tahapan verifikasi lengkap |
| Riwayat Versi Berkas Dokumen | `document_versions.version_number`, `file_name`, `file_size`, `change_notes`, `created_at`, `is_final` | Tabel histori seluruh revisi file yang pernah diunggah |
| Pratinjau Berkas PDF | `documents.file_path` | Ditampilkan pada PDF viewer iframe |

| Field Input Modal Reupload | Target Tabel & Kolom v2 | Aksi Basis Data Saat Submit |
|---|---|---|
| `new_file` (File PDF Perbaikan) | `document_versions.file_path`, `document_versions.file_size`, `documents.file_path` | 1. `INSERT INTO document_versions` (`document_id`, `version_number = MAX + 1`, `file_path`, `file_size`, `uploaded_by = user.id`, `change_notes`, `is_final = 0`).<br>2. `UPDATE documents SET file_path = :new_path, status = 'checking_staff', rejection_reason = NULL, updated_at = NOW()`.<br>3. `INSERT INTO audit_logs` (`action = 'REUPLOAD_REVISION'`). |
| `reupload_note` (Catatan Revisi) | `document_versions.change_notes` | Dicatat pada baris versi berkas yang baru |

---

### 1.8. Katalog Template Dokumen (`GET /templates`, `GET /templates/{id}`)
* **View Path**: `app/Views/mahasiswa/templates/index.php`, `detail.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Kartu Template: Nama & Deskripsi | `document_templates.name`, `document_templates.description` | `WHERE is_active = 1` |
| Kategori Jenis Surat | `document_types.name`, `document_types.category` | JOIN `document_templates.document_type_id = document_types.id` |
| Versi Template Aktif | `document_templates.version` | Nomor versi aktif |
| Nama Pengunggah | `staff.name` | JOIN `document_templates.uploaded_by = users.id` -> `staff` |
| Tombol Unduh Berkas Template | `document_templates.file_path` | Unduh berkas DOCX/PDF master template |
| Tombol "Gunakan Template Ini" | `document_templates.document_type_id` | Redirect ke `/submissions/create?type={id}` |

---

### 1.9. Tanda Tangan Mandiri (Landing & Studio) (`/self-sign`, `/self-sign/create`)
* **View Path**: `app/Views/mahasiswa/self-sign/index.php`, `create.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Status Kelengkapan Spesimen Tanda Tangan | `user_signature_credentials.signature_image` | Cek apakah bernilai `IS NOT NULL` untuk `users.id` yang login |
| Status Konfigurasi PIN Keamanan | `user_signature_credentials.pin_hash` | Cek apakah bernilai `IS NOT NULL` |
| Canvas Interactive PDF Viewer | Berkas sementara di memori/storage | Tampilan interaktif PDF untuk menempatkan spesimen |

| Field Input Form | Target Tabel & Kolom v2 | Aksi Basis Data Saat Eksekusi (`POST /self-sign/sign`) |
|---|---|---|
| `pdf_file` (Upload berkas mandiri) | `documents.file_path`, `document_versions.file_path` | Disimpan ke storage |
| Koordinat Tanda Tangan (x, y, page, w, h) | Dicap langsung ke PDF via library PDF parser | Disimpan fisik pada file PDF hasil |
| `pin` (PIN Keamanan 6 Digit) | Divalidasi terhadap `user_signature_credentials.pin_hash` | Menggunakan `password_verify($pin, $pin_hash)` |

* **Aksi Basis Data Saat Selesai Tanda Tangan Mandiri**:
  1. `INSERT INTO documents` (`submission_code = 'MND-YYYY-XXXX'`, `title = 'Tanda Tangan Mandiri - ...'`, `document_type_id = 5`, `created_by = user.id`, `applicant_type = 'mahasiswa'`, `applicant_user_id = user.id`, `route_type = 'tanda_tangan_mandiri'`, `status = 'signed'`, `file_path`, `letter_number = submission_code`).
  2. `INSERT INTO document_versions` (`document_id`, `version_number = 1`, `file_path`, `is_final = 1`).
  3. `INSERT INTO signatures` (`document_id`, `user_id = user.id`, `signature_type = 'self_sign'`, `signature_hash`, `ip_address`, `user_agent`).
  4. `INSERT INTO audit_logs` (`action = 'SELF_SIGN'`).

---

### 1.10. Verifikasi Dokumen Publik (`GET /verification`, `POST /verification/check`)
* **View Path**: `app/Views/mahasiswa/verification/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Status Validitas Surat (Sah / Tidak Ditemukan) | `documents.status`, `signatures.id` | Status `signed` dan tanda tangan valid |
| Judul & Jenis Dokumen | `documents.title`, `document_types.name` | Data dokumen |
| Nomor Surat Resmi | `documents.letter_number` | Nomor resmi institusi |
| Nama Pemohon / Subjek | `students.name` / `lecturers.name` | Berdasarkan `applicant_type` dan `applicant_user_id` |
| Tanggal Pengesahan | `signatures.signed_at` | Timestamp saat penandatangan akhir mengeksekusi tanda tangan |
| Jejak Penandatangan (Nama, NIP, Jabatan) | `lecturers.name`, `lecturers.nip`, `lecturers.position` | Data penandatangan resmi |
| Hash Verifikasi Integritas | `signatures.signature_hash` | SHA-256 berkas |

| Field Input Form | Target Kueri Pencocokan v2 |
|---|---|
| `code` (Input Nomor Surat / Kode Pengajuan / Hash) | `SELECT ... FROM documents d LEFT JOIN letter_numbers ln ON d.id = ln.document_id LEFT JOIN signatures s ON d.id = s.document_id WHERE d.submission_code = :code OR d.letter_number = :code OR ln.letter_number = :code OR s.signature_hash = :code` |

---

### 1.11. Pengaturan Tanda Tangan & PIN Mahasiswa (`/settings/signature`, `/settings/pin`)
* **View Path**: `app/Views/mahasiswa/settings/signature.php`, `pin.php`

| Field Input Form | Target Tabel & Kolom v2 | Aksi Basis Data Saat Simpan |
|---|---|---|
| `signature_type`, `signature_data` (Base64), `signature_file` (PNG) | `user_signature_credentials.signature_image` | `INSERT INTO user_signature_credentials (user_id, signature_image) VALUES (:uid, :img) ON DUPLICATE KEY UPDATE signature_image = VALUES(signature_image), updated_at = NOW()` |
| `current_pin`, `new_pin`, `confirm_pin` | `user_signature_credentials.pin_hash` | Validasi PIN lama jika ada, lalu hash `password_hash($new_pin, PASSWORD_BCRYPT)` -> simpan ke `user_signature_credentials.pin_hash` |
| Aksi Hapus Tanda Tangan | `user_signature_credentials.signature_image` | `UPDATE user_signature_credentials SET signature_image = NULL WHERE user_id = :uid` |

---

## 2. Antarmuka Role Dosen / Verifikator / Penandatangan (`role: dosen`)

### 2.1. Beranda / Dashboard Dosen (`/dosen/beranda`, `/dosen/dashboard`)
* **View Path**: `app/Views/dosen/dashboard/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Statistik: Perlu Tanda Tangan | `documents.status`, `document_approval_steps` | `COUNT(*) WHERE das.approver_user_id = :uid AND das.action_type = 'sign' AND das.status = 'pending' AND d.status = 'waiting_signature'` |
| Statistik: Perlu ACC / Verifikasi | `documents.status`, `document_approval_steps` | `COUNT(*) WHERE das.approver_user_id = :uid AND das.action_type = 'verify' AND das.status = 'pending' AND d.status = 'in_verification'` |
| Statistik: Dokumen Mahasiswa Langsung | `documents.route_type`, `documents.status` | `COUNT(*) WHERE d.route_type = 'langsung_dosen' AND das.approver_user_id = :uid AND das.status = 'pending'` |
| Statistik: Selesai Bulan Ini | `signatures.signed_at` | `COUNT(*) FROM signatures WHERE user_id = :uid AND MONTH(signed_at) = MONTH(CURRENT_DATE) AND YEAR(signed_at) = YEAR(CURRENT_DATE)` |
| Tabel Dokumen Prioritas: Kode & Judul | `documents.submission_code`, `documents.title` | Daftar dokumen menunggu giliran tindakan dosen |
| Tabel: Nama Pemohon & Prodi | `students.name` / `academic_units.name` | JOIN profil pemohon |
| Tabel: Urgensi & Waktu Tunggu | `documents.created_at` | Dihitung dari selisih `TIMESTAMPDIFF(HOUR, created_at, NOW())` |

---

### 2.2. Perlu Tindakan — Tanda Tangan & ACC (`/dosen/perlu-tindakan/*`)
* **View Path**: `app/Views/dosen/perlu-tindakan/tanda-tangan.php`, `acc.php`, `dari-mahasiswa.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Tabel Antrean: Kode Pengajuan | `documents.submission_code` | Pengenal unik pelacakan |
| Nama Mahasiswa / Pengaju | `students.name` (atau `lecturers.name` jika atas nama dosen) | Berdasarkan `applicant_user_id` |
| Program Studi Pengaju | `academic_units.name` | Unit asal pemohon |
| Tanggal Diajukan & Waktu Masuk Meja | `documents.created_at`, `document_approval_steps.created_at` | Timestamp antrean |
| Tipe Langkah (ACC / Tanda Tangan) | `document_approval_steps.action_type`, `document_approval_steps.role_label` | Menunjukkan jenis otorisasi yang dituntut |

---

### 2.3. Detail Telaah & Eksekusi Tindakan (`/dosen/perlu-tindakan/.../detail`)
* **View Path**: `app/Views/dosen/perlu-tindakan/detail.php`, `tinjau.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Pratinjau Dokumen PDF Utuh | `documents.file_path` | Dokumen PDF yang sedang ditelaah |
| Metadata Dokumen Lengkap | `documents.submission_code`, `documents.title`, `document_types.name`, `documents.notes` | Rincian pengajuan |
| Riwayat Persetujuan Sebelumnya | `document_approval_steps.step_order`, `role_label`, `status`, `action_at`, `decision_note` | Jejak verifikator sebelum giliran dosen ini |

| Field Input Modal Tindakan | Target Tabel & Kolom v2 | Aksi Basis Data Saat Eksekusi |
|---|---|---|
| Aksi Setujui / ACC (`action = 'approve'`) | `document_approval_steps.status = 'approved'`, `document_approval_steps.action_at = NOW()`, `document_approval_steps.decision_note = :notes` | 1. `UPDATE document_approval_steps SET status = 'approved', action_at = NOW(), decision_note = :notes WHERE id = :step_id`.<br>2. Cek apakah ada langkah berikutnya: jika ya, `UPDATE documents SET current_step = current_step + 1, status = (IF next.action_type = 'sign' THEN 'waiting_signature' ELSE 'in_verification')`.<br>3. `INSERT INTO notifications` ke pejabat langkah berikutnya.<br>4. `INSERT INTO audit_logs` (`action = 'APPROVE_VERIFICATION'`). |
| Aksi Tanda Tangan Digital (`action = 'approve'`, `pin`) | Validasi PIN ke `user_signature_credentials.pin_hash`, catat ke `signatures`, `letter_numbers`, `documents` | 1. Verifikasi PIN via `password_verify($pin, $pin_hash)`.<br>2. `UPDATE document_approval_steps SET status = 'approved', action_at = NOW()`.<br>3. `INSERT INTO signatures` (`document_id`, `user_id = :uid`, `document_approval_step_id = :step_id`, `signature_type = 'digital'`, `signature_hash`, `ip_address`).<br>4. Alokasikan nomor surat resmi jika `document_types.requires_letter_number = 1`: `INSERT INTO letter_numbers` (`document_id`, `academic_unit_id`, `letter_number`, `sequence_number`, `year`, `allocated_by = :uid`).<br>5. `UPDATE documents SET status = 'signed', letter_number = :allocated_number, file_path = :signed_pdf_path, updated_at = NOW()`.<br>6. Tandai versi berkas: `UPDATE document_versions SET is_final = 1 WHERE document_id = :doc_id AND version_number = MAX`.<br>7. `INSERT INTO notifications` ke pembuat dokumen bahwa surat selesai.<br>8. `INSERT INTO audit_logs` (`action = 'SIGN_DIGITAL'`). |
| Aksi Minta Revisi (`action = 'revision'`, `rejection_reason`) | `documents.status = 'revision_needed'`, `documents.rejection_reason`, `document_approval_steps.status = 'rejected'` | 1. `UPDATE document_approval_steps SET status = 'rejected', rejection_reason = :reason, action_at = NOW()`.<br>2. `UPDATE documents SET status = 'revision_needed', rejection_reason = :reason, updated_at = NOW()`.<br>3. `INSERT INTO notifications` ke mahasiswa untuk mengunggah revisi berkas.<br>4. `INSERT INTO audit_logs` (`action = 'REQUEST_REVISION'`). |
| Aksi Tolak Dokumen (`action = 'reject'`, `rejection_reason`) | `documents.status = 'rejected'`, `documents.rejection_reason`, `document_approval_steps.status = 'rejected'` | 1. `UPDATE document_approval_steps SET status = 'rejected', rejection_reason = :reason, action_at = NOW()`.<br>2. `UPDATE documents SET status = 'rejected', rejection_reason = :reason, updated_at = NOW()`.<br>3. `INSERT INTO notifications` ke mahasiswa bahwa pengajuan ditolak permanen.<br>4. `INSERT INTO audit_logs` (`action = 'REJECT_DOCUMENT'`). |

---

### 2.4. Minta Surat Dosen (`GET /dosen/minta-surat`, `POST store`, `detail`, `cancel`)
* **View Path**: `app/Views/dosen/minta-surat/index.php`, `create.php`, `detail.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Tab Status: Semua, Baru, Diproses, Menunggu Info, Selesai, Dialihkan | `permintaan_dosen.status` | Filter status tiket permintaan |
| Tabel: Kode Permintaan (PMT-YYYY-XXXX) | `permintaan_dosen.request_code` | Pengenal unik tiket |
| Tabel: Perihal Surat | `permintaan_dosen.title` | Judul permohonan surat |
| Tabel: Jenis Surat | `document_types.name` | JOIN `permintaan_dosen.document_type_id = document_types.id` |
| Tabel: Tujuan Surat | `permintaan_dosen.target_recipient` | Instansi/pihak yang dituju |
| Tabel: Tanggal Dibutuhkan | `permintaan_dosen.needed_by` | Tenggat waktu kebutuhan |
| Tabel: Staf Penangan | `staff.name` | JOIN `permintaan_dosen.assigned_staff_id = users.id` -> `staff` |
| Tabel: Berkas Hasil Surat Selesai | `permintaan_dosen.sent_file_path` | Tautan unduh berkas surat yang telah selesai dikerjakan staf TU |
| Detail: Lampiran Berkas Dosen | `lampiran_permintaan_dosen.file_name`, `file_path`, `file_size` | Daftar file pendukung (TOR, daftar nama, undangan) |

| Field Input Form Pengajuan Minta Surat | Target Tabel & Kolom v2 | Aksi Basis Data Saat Submit (`POST store`) |
|---|---|---|
| `document_type_id` | `permintaan_dosen.document_type_id` | Master jenis surat yang diminta |
| `title` (Perihal Surat) | `permintaan_dosen.title` | VARCHAR(255) |
| `target_recipient` | `permintaan_dosen.target_recipient` | Instansi/pihak tujuan |
| `purpose` | `permintaan_dosen.purpose` | Rincian keperluan surat |
| `activity_date` | `permintaan_dosen.activity_date` | Tanggal kegiatan |
| `needed_by` | `permintaan_dosen.needed_by` | Tanggal batas butuh |
| `directed_to` | `permintaan_dosen.directed_to` | Unit tata usaha tujuan |
| `signer_role` | `permintaan_dosen.signer_role` | Pejabat penandatangan yang diharapkan (Kajur/Kaprodi) |
| `requester_note` | `permintaan_dosen.requester_note` | Catatan tambahan |
| `attachments[]` (Multi-upload file) | `lampiran_permintaan_dosen.*` | Disimpan ke storage; baris di-insert ke `lampiran_permintaan_dosen` |

* **Aksi Pembatalan Permintaan (`POST /dosen/minta-surat/{id}/cancel`)**:
  `UPDATE permintaan_dosen SET status = 'dialihkan', cancel_reason = :cancel_reason, updated_at = NOW() WHERE id = :id AND requester_id = :uid AND status = 'baru'`.

---

### 2.5. Riwayat Tindakan Dokumen Dosen (`GET /dosen/riwayat`)
* **View Path**: `app/Views/dosen/riwayat/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Tab: Semua, Tanda Tangan, ACC, Ditolak | `signatures`, `document_approval_steps` | Riwayat keterlibatan dosen |
| Kolom: Nomor Surat Resmi | `documents.letter_number` | Nomor resmi jika dokumen sudah sah |
| Kolom: Judul & Jenis Surat | `documents.title`, `document_types.name` | Data surat |
| Kolom: Aksi yang Dilakukan | `document_approval_steps.action_type`, `signatures.signature_type` | Keterangan tindakan yang dieksekusi |
| Kolom: Tanggal & Waktu Tindakan | `document_approval_steps.action_at` / `signatures.signed_at` | Timestamp audit log |
| Kolom: Status Dokumen Terkini | `documents.status` | Status terakhir dokumen di sistem |

---

### 2.6. Pengaturan Tanda Tangan & PIN Dosen (`/dosen/pengaturan/*`)
* **View Path**: `app/Views/dosen/pengaturan/tanda-tangan.php`, `keamanan-pin.php`
* **Target Tabel & Kolom v2**: Dipetakan persis ke `user_signature_credentials.signature_image` dan `user_signature_credentials.pin_hash` (berdasarkan `users.id` dosen yang login), identik dengan mekanisme mahasiswa namun terisolasi per akun pengguna sesuai ADR 0005.

---

## 3. Antarmuka Role Staff TU (`role: staff_tu`)

### 3.1. Beranda Staff TU (`GET /staff/dashboard`)
* **View Path**: `app/Views/staff/beranda/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Ringkasan: Perlu Diperiksa | `documents.status` | `COUNT(*) WHERE status = 'checking_staff'` (dibatasi prodi staf) |
| Ringkasan: Sedang Diproses | `documents.status` | `COUNT(*) WHERE status IN ('in_verification','waiting_signature')` |
| Ringkasan: Selesai Hari Ini | `documents.status`, `documents.updated_at` | `COUNT(*) WHERE status = 'signed' AND DATE(updated_at) = CURRENT_DATE` |
| Ringkasan: Permintaan Dosen Baru | `permintaan_dosen.status` | `COUNT(*) WHERE status = 'baru'` |
| Tabel Antrean Pengajuan Mahasiswa Masuk | `documents.submission_code`, `documents.title`, `students.name`, `students.nim`, `academic_units.name`, `documents.created_at` | Daftar pengajuan masuk menunggu pemeriksaan berkas staf TU |

---

### 3.2. Antrean Dokumen Masuk (`GET /staff/queue/*`)
* **View Path**: `app/Views/staff/document-queue/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Tab: Perlu Diperiksa (`checking_staff`) | `documents.status` | Antrean pemeriksaan awal staf |
| Tab: Sedang Diproses (`in_verification`, `waiting_signature`) | `documents.status` | Dokumen sedang di meja Kaprodi/Kajur |
| Tab: Selesai (`signed`) | `documents.status` | Dokumen yang telah selesai disahkan |
| Tab: Ditolak (`rejected`) | `documents.status` | Dokumen ditolak |
| Kolom Tabel: Kode Pengajuan | `documents.submission_code` | Pengenal unik pelacakan |
| Kolom Tabel: Nama Mahasiswa & NIM | `students.name`, `students.nim` | Identitas pemohon |
| Kolom Tabel: Program Studi & Kelas | `academic_units.name`, `students.class_name` | Unit asal mahasiswa |
| Kolom Tabel: Jenis Dokumen | `document_types.name` | Nama jenis surat |
| Kolom Tabel: Posisi Pejabat Saat Ini | `document_approval_steps.role_label`, `lecturers.name` | Diambil dari langkah dengan `step_order = documents.current_step` |
| Filter & Search | Filter `document_types.id`, `academic_units.id`, search keyword | Kueri multi-kolom |

---

### 3.3. Detail & Telaah Antrean Dokumen (`GET /staff/queue/detail/{id}`) & Modals
* **View Path**: `app/Views/staff/document-queue/detail.php`, `modals/*`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| PDF Viewer Berkas Draf | `documents.file_path` | Berkas draf yang diajukan |
| Data Lengkap Mahasiswa Pemohon | `students.name`, `nim`, `class_name`, `phone`, `academic_units.name` | Panel identitas pengaju |
| Catatan Mahasiswa | `documents.notes` | Pesan keperluan mahasiswa |
| Alur Verifikasi Interaktif | `document_approval_steps.step_order`, `role_label`, `approver_user_id`, `action_type`, `status` | Visual alur langkah persetujuan |
| Riwayat Versi Berkas | `document_versions.*` | Histori draf dan revisi |

| Aksi Staf TU & Field Input Modal | Target Tabel & Kolom v2 | Aksi Basis Data Saat Eksekusi |
|---|---|---|
| **Teruskan Dokumen ke Verifikator** (`POST forward`)<br>Field: `forward_note`, `step_adjustments` | `documents.status`, `documents.current_step`, `document_approval_steps.*` | 1. Tentukan langkah berikutnya (biasanya step 1 verifikator Kaprodi).<br>2. `UPDATE documents SET status = (IF step1.action_type = 'sign' THEN 'waiting_signature' ELSE 'in_verification'), current_step = 1, updated_at = NOW()`.<br>3. `INSERT INTO notifications` ke pejabat pemeriksa pertama.<br>4. `INSERT INTO audit_logs` (`action = 'FORWARD_DOCUMENT'`). |
| **Kembalikan untuk Revisi / Tolak** (`POST reject`)<br>Field: `rejection_reason` | `documents.status`, `documents.rejection_reason` | 1. `UPDATE documents SET status = 'revision_needed', rejection_reason = :rejection_reason, updated_at = NOW()`.<br>2. `INSERT INTO notifications` ke mahasiswa pemohon.<br>3. `INSERT INTO audit_logs` (`action = 'RETURN_FOR_REVISION'`). |
| **Kustomisasi Alur Approval** (`POST change-route`)<br>Field: `route_steps[]` (`step_order`, `approver_user_id`, `role_label`, `action_type`) | `document_approval_steps.*`, `documents.is_route_customized` | 1. `DELETE FROM document_approval_steps WHERE document_id = :id AND status = 'pending'`.<br>2. `INSERT INTO document_approval_steps` rangkaian urutan langkah baru.<br>3. `UPDATE documents SET is_route_customized = 1, updated_at = NOW()`.<br>4. `INSERT INTO audit_logs` (`action = 'CUSTOMIZE_APPROVAL_ROUTE'`). |

---

### 3.4. Buat Pengajuan Atas Nama (`GET /staff/submissions/create`, `POST store`)
* **View Path**: `app/Views/staff/submissions/create.php`

| Field Input Form | Target Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| `on_behalf_type` (`student`, `lecturer`, `internal`) | `documents.applicant_type` | Disimpan sebagai ENUM v2: `'mahasiswa'`, `'dosen'`, atau `'unit_internal'` |
| `applicant_id` (ID Mahasiswa atau Dosen) | `documents.applicant_user_id` | Merujuk langsung ke `users.id` mahasiswa atau dosen terpilih (NULL jika internal) |
| Unit Internal Terpilih | `documents.applicant_academic_unit_id` | Merujuk ke `academic_units.id` jurusan/prodi |
| `document_type_id` | `documents.document_type_id` | Jenis surat resmi |
| `title` (Perihal Surat) | `documents.title` | Judul dokumen |
| `notes` | `documents.notes` | Keterangan staf |
| `document_file` (PDF) | `documents.file_path`, `document_versions.file_path` | File PDF draf yang diunggah staf |
| `route_steps[]` (Konfigurasi rantai ttd) | `document_approval_steps.*` | Rangkaian langkah pejabat yang harus menandatangani |

* **Aksi Basis Data Saat Submit**:
  1. `INSERT INTO documents` (`submission_code = 'PGJ-YYYY-XXXX'`, `title`, `document_type_id`, `created_by = current_staff_user.id`, `applicant_type`, `applicant_user_id`, `applicant_academic_unit_id`, `route_type = 'pejabat'`, `status = 'in_verification'` atau `'waiting_signature'`, `current_step = 1`, `file_path`, `notes`).
  2. `INSERT INTO document_versions` (`document_id`, `version_number = 1`, `file_path`, `file_size`, `uploaded_by = current_staff_user.id`, `change_notes = 'Dibuat oleh Staff TU'`).
  3. `INSERT INTO document_approval_steps` (langkah-langkah approval).
  4. `INSERT INTO audit_logs` (`action = 'CREATE_SUBMISSION_ON_BEHALF'`).

---

### 3.5. Pengajuan Massal / Batch (`GET /staff/batch`, `POST upload`, `result`)
* **View Path**: `app/Views/staff/batch-submission/index.php`, `result.php`

| Field Input Form | Target Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| `document_type_id` | `documents.document_type_id` | Jenis surat yang diterbitkan massal |
| `title_pattern` | `documents.title` | Pola penamaan judul (cth: "Surat Keterangan Aktif - {nama}") |
| `spreadsheet_file` (XLSX/CSV) | Parsing data baris mahasiswa | Mencocokkan NIM ke `students.nim` untuk memperoleh `students.user_id` |
| `template_file` (PDF template) | `documents.file_path`, `document_versions.file_path` | Dokumen dasar yang di-generate per mahasiswa |

* **Aksi Basis Data Saat Eksekusi**:
  Looping untuk setiap baris mahasiswa valid:
  - `INSERT INTO documents` (`created_by = current_staff_user.id`, `applicant_type = 'mahasiswa'`, `applicant_user_id = student.user_id`, `status = 'in_verification'`, ...).
  - `INSERT INTO document_versions` (...).
  - `INSERT INTO document_approval_steps` (...).
  - `INSERT INTO audit_logs` (`action = 'BATCH_SUBMISSION'`).

---

### 3.6. Pengajuan Saya Sisi Staff TU (`GET /staff/pengajuan-saya/*`, `tarik`)
* **View Path**: `app/Views/staff/pengajuan-saya/*.php`, `detail.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Monitoring Pengajuan Staf | `documents.created_by = current_staff_user.id` | Menampilkan seluruh surat yang diinput oleh staf login |
| Tab: Dalam Proses, Perlu Revisi, Selesai, Ditarik | `documents.status` | Status: `in_verification`/`waiting_signature`, `revision_needed`, `signed`, `withdrawn` |
| Kolom Tabel: Pemohon, Jenis Dokumen, Tanggal, Posisi Pejabat | `applicant_type`, `applicant_user_id`, `document_types.name`, `document_approval_steps.role_label` | Metadata dokumen |

| Field Input Modal Tarik Dokumen | Target Tabel & Kolom v2 | Aksi Basis Data Saat Eksekusi |
|---|---|---|
| `withdraw_reason` | `documents.status = 'withdrawn'`, `documents.rejection_reason = :withdraw_reason` | `UPDATE documents SET status = 'withdrawn', rejection_reason = :withdraw_reason, updated_at = NOW() WHERE id = :id AND created_by = :uid AND status = 'checking_staff'`.<br>`INSERT INTO audit_logs` (`action = 'WITHDRAW_DOCUMENT'`). |

---

### 3.7. Manajemen Jenis Dokumen (`GET /staff/document-types/*`)
* **View Path**: `app/Views/staff/document-types/*.php`

> **Resolusi Desinkronisasi**: Fitur ini sebelumnya hanya menyimpan perubahan pada `$_SESSION['staff_custom_doc_types']`. Pada skema v2, seluruh operasi terhubung langsung ke tabel MySQL `document_types` secara permanen.

| Field Input Form Tambah / Edit | Target Tabel & Kolom v2 | Aksi Basis Data |
|---|---|---|
| `name` (Nama Jenis Surat) | `document_types.name` | VARCHAR(150), wajib diisi |
| `code` (Kode Jenis Surat) | `document_types.code` | VARCHAR(30), UNIQUE |
| `category` (Kategori) | `document_types.category` | ENUM: `'pejabat'`, `'langsung_dosen'`, `'tanda_tangan_mandiri'` |
| `description` | `document_types.description` | TEXT, deskripsi |
| `academic_unit_id` | `document_types.academic_unit_id` | Unit kepemilikan (Jurusan atau Prodi) |
| `requires_letter_number` | `document_types.requires_letter_number` | TINYINT(1), checkbox penomoran surat |
| `is_active` (Toggle Aktif/Nonaktif) | `document_types.is_active` | `UPDATE document_types SET is_active = NOT is_active WHERE id = :id` |
| Hapus Jenis Dokumen | `document_types` (Hapus/Soft-delete) | `DELETE FROM document_types WHERE id = :id` (hanya jika belum ada dokumen transaksi terkait) |

---

### 3.8. Manajemen Template Surat (`GET /staff/templates/*`)
* **View Path**: `app/Views/staff/templates/index.php`, `versions.php`

> **Resolusi Desinkronisasi**: Menggantikan mock session `$_SESSION['staff_template_versions']` dan DDL runtime dengan tabel permanen `document_templates` dan `document_template_versions`.

| Elemen UI / Field Input | Target Tabel & Kolom v2 | Aksi Basis Data |
|---|---|---|
| **Daftar Master Template** | `document_templates.*`, `document_types.name` | `SELECT * FROM document_templates dt JOIN document_types dty ON dt.document_type_id = dty.id` |
| Form Upload Master Baru: `name`, `category`, `template_file` | `document_templates.*`, `document_template_versions.*` | 1. `INSERT INTO document_templates` (`document_type_id`, `academic_unit_id`, `name`, `description`, `file_path`, `version = 1`, `uploaded_by`, `is_active = 1`).<br>2. `INSERT INTO document_template_versions` (`template_id`, `version_string = 'v1.0'`, `version_number = 1`, `file_path`, `is_active = 1`, `uploaded_by`). |
| Modal Upload Versi Baru: `version_string`, `change_notes`, `template_file` | `document_template_versions.*` | 1. `INSERT INTO document_template_versions` (`template_id`, `version_string`, `version_number = MAX + 1`, `file_path`, `change_notes`, `is_active = 0`, `uploaded_by`). |
| Aksi Jadikan Versi Aktif (`activate`) | `document_template_versions.is_active`, `document_templates.file_path`, `document_templates.version` | 1. `UPDATE document_template_versions SET is_active = 0 WHERE template_id = :tid`.<br>2. `UPDATE document_template_versions SET is_active = 1 WHERE id = :vid`.<br>3. `UPDATE document_templates SET file_path = :new_path, version = :ver_num WHERE id = :tid`. |

---

### 3.9. Arsip Surat / Buku Besar Arsip (`GET /staff/archive`, `GET /staff/arsip-surat`, Drawer)
* **View Path**: `app/Views/staff/archive/index.php`, `drawer.php`

> **Resolusi Desinkronisasi**: Menggantikan `getFallbackData()` statis pada `ArsipSurat.php`. Kini membaca langsung dari view proyeksi transaksional `v_buku_besar_arsip` yang menyatukan `documents`, `letter_numbers`, dan `signatures`.

| Elemen UI / Field Tampilan | Sumber Kolom pada View `v_buku_besar_arsip` | Catatan Logika / Transformasi v2 |
|---|---|---|
| Kolom Tabel: Nomor Surat Resmi | `v_buku_besar_arsip.letter_number` | Diambil dari `letter_numbers.letter_number` |
| Kolom Tabel: Tahun Kalender | `v_buku_besar_arsip.letter_year` | Tahun penerbitan |
| Kolom Tabel: Perihal & Kategori | `document_title`, `document_type_category` | Judul dan kategori surat |
| Kolom Tabel: Pemohon | `applicant_name`, `applicant_identifier` | Nama dan NIM/NIP pemohon |
| Kolom Tabel: Penandatangan | `final_signer_name`, `final_signer_nip` | Pejabat penandatangan digital |
| Kolom Tabel: Tanggal Terbit | `finalized_at` | Timestamp saat tanda tangan digital dibubuhkan |
| Kolom Tabel: Status Arsip | `document_status` | Status `signed`, `rejected`, atau `withdrawn` |
| Drawer: Timeline Lengkap Dokumen | `document_approval_steps.*` via `document_id` | Riwayat kronologis alur dari awal hingga terbit |
| Drawer: Waktu Alokasi Nomor Surat | `allocated_at` | Timestamp atomik dari `letter_numbers.allocated_at` |
| Drawer: Tombol Unduh PDF Dokumen Sah | `file_path` | Unduh berkas PDF legal final |

---

### 3.10. Permintaan Surat Dosen Sisi Staff TU (`GET /staff/permintaan-dosen/*`)
* **View Path**: `app/Views/staff/permintaan-dosen/index.php`, `detail.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Daftar Tiket: Kode (PMT-YYYY-XXXX) | `permintaan_dosen.request_code` | Pengenal unik tiket |
| Dosen Peminta & Unit | `lecturers.name`, `academic_units.name` | JOIN `permintaan_dosen.requester_id = users.id` -> `lecturers` |
| Perihal & Tanggal Butuh | `permintaan_dosen.title`, `permintaan_dosen.needed_by` | Rincian kebutuhan |
| Status Tiket Permintaan | `permintaan_dosen.status` | ENUM: `'baru'`, `'diproses'`, `'menunggu_info'`, `'selesai'`, `'dialihkan'` |
| Detail: Berkas Lampiran Dosen | `lampiran_permintaan_dosen.*` | Unduh TOR, undangan, atau data pendukung |

| Field Input Modal Kirim Surat Jadi | Target Tabel & Kolom v2 | Aksi Basis Data Saat Eksekusi (`POST send`) |
|---|---|---|
| `sent_file` (File Surat Jadi) | `permintaan_dosen.sent_file_path`, `sent_file_name`, `sent_file_size` | File PDF/DOCX disimpan ke storage |
| `sent_note` (Catatan untuk Dosen) | `permintaan_dosen.sent_note` | Pesan penjelasan staf |
| `is_sent_without_official` (Checkbox) | `permintaan_dosen.is_sent_without_official` | TINYINT(1) flag kirim langsung tanpa tanda tangan pejabat |
| Aksi Selesaikan Tiket | `permintaan_dosen.status = 'selesai'`, `permintaan_dosen.sent_at = NOW()` | `UPDATE permintaan_dosen SET sent_file_path = :path, sent_file_name = :name, sent_file_size = :size, sent_note = :note, is_sent_without_official = :flag, status = 'selesai', sent_at = NOW(), updated_at = NOW() WHERE id = :id`.<br>`INSERT INTO notifications` ke dosen bahwa surat siap diunduh.<br>`INSERT INTO audit_logs` (`action = 'FULFILL_LECTURER_REQUEST'`). |

---

### 3.11. Log Aktivitas Sistem (`GET /staff/logs`)
* **View Path**: `app/Views/staff/activity-logs/index.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Kolom: Waktu & Tanggal | `audit_logs.created_at` | Format timestamp lokal |
| Kolom: Pengguna Pelaku (Nama & Role) | `COALESCE(students.name, lecturers.name, staff.name, 'Sistem')`, `users.role` | JOIN `audit_logs.user_id = users.id` lalu ke profil |
| Kolom: Kategori Aksi | `audit_logs.action` | Label aksi (LOGIN, SUBMIT, SIGN, dll.) |
| Kolom: Deskripsi Rinci Aktivitas | `audit_logs.description` | Kronologi teks aktivitas |
| Kolom: Nomor / Dokumen Terkait | `documents.submission_code`, `documents.letter_number` | Dokumen objek jika relevan |
| Kolom: Alamat IP & Klien | `audit_logs.ip_address`, `audit_logs.user_agent` | Data forensik jaringan |
| Filter Kategori & Rentang Tanggal | Filter `audit_logs.action`, `audit_logs.created_at` | Kueri filter log |

---

## 4. Komponen Global Antarmuka Pengguna

### 4.1. Lonceng Topbar & Drawer Notifikasi (`/notifications`, API JSON)
* **View Path**: `app/Views/layouts/topbar.php`, `app/Controllers/NotificationController.php`

| Elemen UI / Field Tampilan | Sumber Tabel & Kolom v2 | Catatan Logika / Transformasi v2 |
|---|---|---|
| Badge Counter Unread Notifikasi | `notifications.is_read` | `SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0` |
| Daftar Notifikasi Terbaru (Judul, Pesan, Waktu) | `notifications.title`, `notifications.message`, `notifications.created_at` | `SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 10` |
| Tautan Menuju Dokumen Terkait | `notifications.document_id` | Menghubungkan klik notifikasi ke `/my-documents/{id}` atau `/dosen/perlu-tindakan/.../{id}` |
| Aksi "Tandai Semua Terbaca" | `notifications.is_read` | `UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0` |

---

## 5. Ringkasan Kepatuhan & Validasi Traceability

Semua 35 layar/halaman, 120+ field tampilan data, 45+ field input kontrol form, dan seluruh modal aksi operasional pada sistem SIGNET telah ditelusuri ke tabel dan kolom skema basis data v2.

* **Tidak ada field input form yang kehilangan tempat penyimpanan (zero unhoused inputs)**.
* **Tidak ada tampilan data yang terpaksa mengarang string palsu di UI (zero mock string fallbacks)**.
* **Seluruh operasi mock session lama pada modul Staff TU (jenis dokumen, template versioning, dan arsip) kini berlabuh secara permanen dan aman pada tabel basis data MySQL 3NF**.
