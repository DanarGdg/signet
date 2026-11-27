# Spec: Revisi UX & Alur Jenis Dokumen, Pengajuan, Tanda Tangan Mandiri, dan Pengaturan

Status: ready-for-agent

## Problem Statement

Pengguna di beberapa alur utama SIGNET saat ini menghadapi kebingungan, redundansi antarmuka, serta ketidaksesuaian perilaku sistem dengan proses bisnis kampus:

1. **Pengelolaan Jenis Dokumen (`Staff TU Jurusan`):**
   - Daftar **Jenis Dokumen** (`/staff/document-types`) menampilkan angka paginasi statis (`Menampilkan 5 dari 5 dokumen`) meskipun jumlah data berubah, serta memunculkan lima baris identik bernama `Surat Pengantar Magang` tanpa pembeda Program Studi karena penggabungan tabel ke template per Prodi—padahal tiap Prodi memiliki template, **Kaprodi** penandatangan, dan **Rute Persetujuan Default** yang berbeda-beda.
   - Daftar tersebut juga menampilkan kotak informasi statis `Lainnya — System Default — TERKUNCI` yang membingungkan karena tidak dapat dikelola oleh **Staff TU Jurusan**.
   - Pada formulir tambah/ubah **Jenis Dokumen**, terdapat dua tombol berbeda (`+ Tambah Penandatangan` dan `+ Tambah Langkah`) dengan jabatan hardcoded dan tidak menyimpan susunan langkah **Rute Persetujuan Default** yang dipilih ke basis data.
   - Peringatan ketidakcocokan penanda (`{{ttd_kajur}}`) sudah tampil sebelum berkas template diunggah, lalu langsung menghilang ketika tombol penambah langkah ditekan tanpa pernah memindai berkas template sesungguhnya.

2. **Pengajuan Dokumen (`Mahasiswa`):**
   - Halaman pengajuan (`/submissions/create`) menampilkan kartu `Aturan template` yang mengulang informasi dari halaman detail template, serta kartu `Pemeriksa pertama` dan `Diteruskan ke` yang mengulang informasi yang seharusnya terpusat di kartu `Alur dokumen`.
   - Kartu `Alur dokumen` hanya menampilkan label jabatan/unit tanpa nama personel pemeriksa, **Verifikator**, maupun **Penandatangan** sehingga kurang informatif.
   - Tautan `Unduh template untuk jenis ini` selalu mengarah ke daftar umum `/templates` alih-alih halaman detail template yang sesuai dengan **Jenis Dokumen** dan **Unit Akademik** **Mahasiswa**, dan tetap tampil untuk jenis `Lainnya`.

3. **Tanda Tangan Mandiri (`Mahasiswa` dan `Dosen`):**
   - Halaman `/self-sign` dan `/dosen/tanda-tangan-sendiri` memuat kartu `Ketentuan Pengguna` yang mengulang informasi kartu `Cara kerja`, serta baris status/tanggal (`Tanda tangan tersimpan`, `PIN aktif`, `Diperbarui ...`, `Tanda tangan belum diatur`, `PIN belum dibuat`) yang menambah beban kognitif. Namun jika baris status dihapus begitu saja saat banner atas statis, pengguna yang sudah mengatur spesimen tanda tangan tetapi belum membuat PIN bisa salah paham mengira tanda tangannya belum tersimpan.

4. **Pengaturan Kredensial Penandatanganan (`Mahasiswa` dan `Dosen`):**
   - Halaman pengaturan tanda tangan (`/settings/signature` dan `/dosen/pengaturan/tanda-tangan`) serta keamanan PIN (`/settings/pin` dan `/dosen/pengaturan/keamanan-pin`) menampilkan catatan *"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."* Padahal penyimpanan spesimen tanda tangan tidak pernah meminta PIN dan ubah PIN sudah menyediakan kolom PIN saat ini secara langsung.

## Solution

Menyelaraskan antarmuka dan perilaku bisnis di keempat modul agar akurat, ringkas (beban kognitif rendah), tetapi tetap menjelaskan alur secara jelas:

1. **Master Jenis Dokumen & Kewenangan Antrean Staff TU:**
   - Memisahkan `Surat Pengantar Magang` menjadi lima **Jenis Dokumen** mandiri per Program Studi (`Surat Pengantar Magang — TI`, `— TMD`, `— TMJ`, `— RKS`, `— TKJ`) masing-masing dengan **Lingkup Pemeriksaan** `prodi` (**Staff TU Program Studi**), template Prodi terkait, dan **Rute Persetujuan Default** masing-masing (**Staff TU** -> **Kaprodi** Prodi terkait -> **Kajur** JTIK).
   - Memperluas cakupan antrean dan aksi **Staff TU Jurusan** agar dapat melihat sekaligus memproses pengajuan ber-lingkup `prodi` dari seluruh Program Studi di bawah jurusannya.
   - Menghapus kotak `Lainnya — System Default — TERKUNCI`, membuat ringkasan jumlah & paginasi daftar **Jenis Dokumen** dinamis, menyatukan tombol penambah tahapan menjadi satu tombol `+ Tambah Langkah` (dengan pemilih jabatan struktural dan aksi `Verifikasi (ACC)` / `Tanda Tangan` yang tersimpan permanen ke **Rute Persetujuan Default** dan terkunci ke `Dosen Tujuan` bila alur `Langsung ke dosen`), serta menjalankan validasi ketidakcocokan penanda hanya setelah berkas template `.docx` diunggah/dipindai atau dibandingkan dengan penanda aktif yang tersimpan.

2. **Pengajuan Dokumen Mahasiswa:**
   - Menghapus kartu `Aturan template`, `Pemeriksa pertama`, dan `Diteruskan ke` dari panel samping.
   - Memperkaya kartu `Alur dokumen` dengan nama personel nyata pada tata letak dua baris (baris judul peran + badge di atas, baris nama & unit lebar penuh di bawah) serta pembaruan langsung saat memilih `Dosen Tujuan`.
   - Mengarahkan tautan `Unduh template untuk jenis ini` langsung ke halaman detail template sesuai **Jenis Dokumen** dan Prodi **Mahasiswa** (serta menyembunyikannya untuk `Lainnya` atau jenis tanpa template aktif).

3. **Tanda Tangan Mandiri & Pengaturan Kredensial Penandatanganan:**
   - Menghapus kartu `Ketentuan Pengguna` dan baris-baris status/tanggal pada kartu `Tanda Tangan Saya` di halaman **Tanda Tangan Mandiri** **Mahasiswa** dan **Dosen**, sekaligus membuat banner peringatan atas dan tombol aksinya kontekstual terhadap komponen **Kredensial Penandatanganan** yang belum lengkap (spesimen tanda tangan vs PIN 6 digit).
   - Menghapus catatan *"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."* di seluruh halaman pengaturan tanda tangan dan keamanan PIN untuk **Mahasiswa** dan **Dosen**.

## User Stories

1. As a **Staff TU Jurusan**, I want the pagination summary and controls on the **Jenis Dokumen** page to reflect the actual number of filtered document types, so that I am never misled by hardcoded counts like "Menampilkan 5 dari 5 dokumen".
2. As a **Staff TU Jurusan**, I want `Surat Pengantar Magang` to appear as separate per-Prodi **Jenis Dokumen** rows labeled clearly (such as `Surat Pengantar Magang — TI`, `— TMD`, `— TMJ`, `— RKS`, `— TKJ`), so that each Prodi can own its distinct **Rute Persetujuan Default**, **Kaprodi** signer, and template independently.
3. As a **Staff TU Jurusan**, I want editing or deleting one Prodi's `Surat Pengantar Magang` row to affect only that Prodi's **Jenis Dokumen**, so that changes for one Prodi do not accidentally overwrite other Prodi.
4. As a **Staff TU Program Studi**, I want incoming `Surat Pengantar Magang` submissions for my Prodi to route first to **Staff TU Program Studi** (`review_scope = 'prodi'`), so that initial file eligibility checks happen at the Prodi level.
5. As a **Staff TU Jurusan**, I want to view and process (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`) incoming submissions with `review_scope = 'prodi'` from child Prodi under my Jurusan, so that Jurusan administration retains full visibility and backup processing capability.
6. As a **Staff TU Jurusan**, I want the locked `Lainnya — System Default — TERKUNCI` box removed from the **Jenis Dokumen** management list, so that the table focuses strictly on document types I can manage.
7. As a **Staff TU Jurusan**, I want a single unified `+ Tambah Langkah` button when creating or editing a **Jenis Dokumen**, so that I am not confused between two overlapping step-creation buttons.
8. As a **Staff TU Jurusan**, I want `+ Tambah Langkah` to let me choose the official position (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) and action type (`Verifikasi (ACC)` or `Tanda Tangan`) without allowing duplicate positions, so that I can build an accurate **Rute Persetujuan Default**.
9. As a **Staff TU Jurusan**, I want the approval steps I configure in the create and edit **Jenis Dokumen** forms to be saved to and loaded from the persistent **Rute Persetujuan Default** table, so that my workflow configuration actually takes effect on new submissions.
10. As a **Staff TU Jurusan**, I want the student timeline preview on the **Jenis Dokumen** form to update dynamically as I add, edit, or remove steps, so that I can verify what students will see.
11. As a **Staff TU Jurusan**, I want the default route builder to automatically lock to `Dosen Tujuan` and hide `+ Tambah Langkah` when I select the `Langsung ke dosen` assignment flow, so that I cannot configure invalid multi-step routes for direct-to-lecturer types.
12. As a **Staff TU Jurusan**, I want template marker mismatch warnings (`Penanda tidak cocok`) to appear only after a `.docx` template has actually been uploaded and scanned (or against an existing active template on edit), so that false warnings do not appear before any template exists or vanish without checking the file.
13. As a **Mahasiswa**, I want the redundant `Aturan template`, `Pemeriksa pertama`, and `Diteruskan ke` side cards removed from the document submission page, so that the page has lower cognitive load and no duplicated information.
14. As a **Mahasiswa**, I want the `Alur dokumen` card on the submission page to show the full name and unit of each assigned **Staff TU**, **Verifikator**, and **Penandatangan** cleanly without text truncation, so that I know exactly who will review and sign my document.
15. As a **Mahasiswa**, I want the `Dosen Tujuan` step in `Alur dokumen` to update live with the selected **Dosen** name as soon as I pick a lecturer on direct-to-lecturer submissions, so that the workflow preview stays accurate before submitting.
16. As a **Mahasiswa**, I want clicking `Unduh template untuk jenis ini` to take me directly to the template detail page matching my selected **Jenis Dokumen** and **Unit Akademik**, so that I do not have to search for it again on the template catalog page.
17. As a **Mahasiswa**, I want `Unduh template untuk jenis ini` to be hidden when I select `Lainnya` or a **Jenis Dokumen** without an active template, so that I am not sent to a dead or irrelevant template link.
18. As a **Mahasiswa** or **Dosen**, I want the `Ketentuan Pengguna` card and redundant status/date rows removed from my **Tanda Tangan Mandiri** page, so that the interface stays clean and uncluttered.
19. As a **Mahasiswa** or **Dosen** who has configured a signature specimen but not yet created a 6-digit PIN, I want the **Tanda Tangan Mandiri** top warning banner and action button to explain specifically that my PIN is missing and link directly to the PIN setup page, so that I am never confused about what remains to be configured.
20. As a **Mahasiswa** or **Dosen**, I want the inaccurate note `"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."` removed from both the signature specimen and PIN security settings pages, so that the UI never promises a PIN prompt that does not exist.

## Implementation Decisions

- **Per-Prodi `Surat Pengantar Magang` & Data Model (`DocumentType`, Seeder):**
  - Split `Surat Pengantar Magang` into 5 distinct **Jenis Dokumen** entries, one owned by each JTIK Prodi (`TI`, `TMD`, `TMJ`, `RKS`, `TKJ`), with `review_scope = 'prodi'`, `category = 'pejabat'`, `requires_letter_number = 1`, 1:1 association to each Prodi's active template, and per-Prodi **Rute Persetujuan Default** (`staff_tu` -> Prodi's `Kaprodi` -> JTIK's `Kajur`). Keep existing primary key `2` mapped to `Surat Pengantar Magang — TI` so existing seeded transactional references remain valid.
  - Ensure the **Jenis Dokumen** list query returns 1 row per **Jenis Dokumen** without duplicating rows across templates, and fix status tab counts and pagination footer (`Menampilkan X dari Y dokumen` plus real page controls) to compute dynamically from query results.
  - Remove the locked `Lainnya — System Default — TERKUNCI` informational row from the **Jenis Dokumen** index view.

- **Kewenangan Antrean Staff TU Jurusan (`Document`, `DocumentActionController`):**
  - Update the **Staff TU** scope predicate and document access check so that when a logged-in **Staff TU** belongs to a `jurusan` **Unit Akademik**, they can view, inspect, and process (`forward`, `reject`, `change-route`, batch actions) submissions from their own Jurusan and all child Prodi with `review_scope` in `('jurusan', 'prodi')`.
  - Keep initial notification routing in the workflow service targeting **Staff TU Program Studi** for `review_scope = 'prodi'` submissions while allowing **Staff TU Jurusan** full queue visibility and backup action execution.

- **Builder Alur & Validasi Penanda Template (`DocumentTypeController`, `DocumentType`, Create/Edit Views):**
  - Replace the dual `+ Tambah Penandatangan` / `+ Tambah Langkah` controls with a single `+ Tambah Langkah` control offering structural position options sourced from `positions` (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) and action type (`verify` / `ACC` vs `sign` / `Tanda Tangan`), enforcing one step per position and live-updating the student timeline preview.
  - When assignment flow is switched to `Langsung ke dosen` (`review_scope = 'dosen'`), lock the route builder to a single `Dosen Tujuan` step and hide `+ Tambah Langkah`.
  - Persist submitted route steps (`workflow_steps` with role label and action type) to `approval_routes` in `DocumentType` creation and update flows instead of always inserting hardcoded default steps; load real persisted steps and active template metadata on the edit view rather than hardcoded placeholders.
  - Remove pre-filled template markers and hide the mismatch warning by default on creation. Add the `validateTemplateUpload` handler on `DocumentTypeController` (matching the existing `POST /staff/document-types/validate-template` route) using the `.docx` XML marker extractor helper (`extractDocxMarkers`), and trigger client-side mismatch validation only against scanned `.docx` markers (or saved active template markers / explicit non-empty marker input) against `sign` steps in the route.

- **Halaman Pengajuan Dokumen Mahasiswa (`Submission`, `SubmissionController`, Submission Create View):**
  - Remove the `Aturan template`, `Pemeriksa pertama`, and `Diteruskan ke` side cards from the submission create view for all selected document types.
  - Extend `Submission` / `SubmissionController` route-step preparation to resolve real person names for each step: **Staff TU** examiner name from `staff` matching `review_scope` and student's Prodi/Jurusan, and **Verifikator**/**Penandatangan** names from active `lecturers`/`positions` for the student's Prodi or parent Jurusan (falling back to `approval_routes` assigned user). Render each step in `Alur dokumen` with a split top row (`role_label` + badge) and a full-width second row (`Name · Unit`) so full titles fit within the 400px sidebar; update the `Dosen Tujuan` subtitle live on the client when the lecturer combobox changes.
  - Resolve the active `document_templates` ID matching `(selectedTypeId, studentAcademicUnitId)` in `SubmissionController` and link `Unduh template untuk jenis ini` directly to `/templates/{templateId}`, hiding the link when `Lainnya` is selected or no active template exists.

- **Tanda Tangan Mandiri & Pengaturan Kredensial (`SelfSign`, `Settings` Views for `Mahasiswa` & `Dosen`):**
  - On both **Mahasiswa** and **Dosen** **Tanda Tangan Mandiri** index views, remove the `Ketentuan Pengguna` card, remove the configured status/updated-at rows (`Tanda tangan tersimpan`, `PIN aktif`, `Diperbarui ...`), and remove the unconfigured status rows (`Tanda tangan belum diatur`, `PIN belum dibuat`).
  - Make the unconfigured warning banner and card action buttons contextual: if signature specimen is missing, direct to signature settings (`Atur Tanda Tangan`); if signature specimen exists (`hasSignatureSpecimen`) and only PIN is missing (`!hasPinConfigured`), render the specimen preview in the card with `Ubah Tanda Tangan` + `Buat PIN` buttons and display a PIN-specific top banner linking directly to PIN settings.
  - Remove the `.pengaturan-lock-note` (`"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."`) block from all four credential settings views (signature and PIN settings for both **Mahasiswa** and **Dosen**).

## Testing Decisions

Good tests for these changes verify **observable external behavior** (rendered HTML, HTTP responses, database state transitions, and authorization outcomes) without coupling to internal helper structures or CSS class refactoring where avoidable.

- **Proposed Test Seams (Highest Practical Seams):**
  1. **Controller / HTTP & View Render Seam:** Exercise HTTP GET/POST handlers and rendered view output via the existing HTTP smoke runner and view-including unit test pattern:
     - `DocumentTypeController` (`index`, `create`, `edit`, `validateTemplateUpload`, `store`, `update`) verifying deduplicated/per-Prodi rows, dynamic counts, absence of `Lainnya System Default`, unified `+ Tambah Langkah` UI, persisted `approval_routes`, and `.docx` upload-gated marker mismatch validation.
     - `DocumentQueueController` & `DocumentActionController` verifying **Staff TU Jurusan** can list, inspect, forward, reject, and change-route for `review_scope = 'prodi'` submissions under child Prodi.
     - `SubmissionController` (`create`) verifying removal of the three side cards, presence of resolved approver names in `Alur dokumen`, and exact `/templates/{templateId}` link (or omission for `Lainnya`).
     - `SelfSignController` & `SettingsController` (both **Mahasiswa** and **Dosen**) verifying removal of `Ketentuan Pengguna`, status/date rows, contextual banner routing when only PIN is missing, and absence of the misleading PIN-prompt lock note across all four settings views.
  2. **Model / Workflow & Seeder Integration Seam:** Verify against `signet_v2` via PDO in the test runner that the 5 `Surat Pengantar Magang — <Prodi>` types each have valid Prodi ownership, 1:1 templates, distinct Prodi **Kaprodi** `approval_routes`, and `DocumentWorkflow` + `Document` scope predicates execute cleanly end-to-end.

- **Prior Art in Codebase:**
  - `bin/test-workflow.php` and `tests/Unit/*` (specifically `StaffDocumentTypeValidationAndMismatchTest`, `StaffQueueTest`, `MahasiswaSelfSignTest`, `MahasiswaSubmissionScopingTest`, `TemplateControllerBackendScopingTest`). Note that `StaffDocumentTypeValidationAndMismatchTest` should be updated where it currently expects the pre-upload mismatch banner to be visible by default or expects two separate add-step buttons.
  - `bin/smoke-test.php` for full-app HTTP 200/302 route verification across `guest`, `mahasiswa`, `staff_tu`, `dosen`, and `master_admin`.

## Out of Scope

- Splitting **Jenis Dokumen** other than `Surat Pengantar Magang` (such as `SK-AKTIF`, `ACC-MBKM`, `REC-LOMBA`) into per-Prodi rows.
- Adding a PIN confirmation modal to the signature specimen upload/canvas save flow (the note is removed because PIN is not required there).
- Modifying the 3-step **Tanda Tangan Mandiri** signing wizard (`/self-sign/create` or `/dosen/tanda-tangan-sendiri/create`).
- Modifying **Master Admin** user, unit, or structural position management pages.

## Further Notes

- **ADR Consideration:** Expanding **Staff TU Jurusan** authorization to process (not only view) incoming `review_scope = 'prodi'` submissions modifies the unit-scoping boundary in the codebase. Consider documenting this decision in `docs/adr/` if the team tracks authorization boundary changes as ADRs.
- **Test Alignment:** Existing unit tests covering **Jenis Dokumen** form rendering and **Tanda Tangan Mandiri** view rendering will need assertions updated to match the intentionally removed UI components and upload-gated mismatch check.
