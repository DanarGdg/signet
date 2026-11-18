# Penyelarasan UI dan Integrasi Basis Data Permintaan Dosen, Template Surat, dan Jenis Dokumen Staff TU

Status: completed

## Problem Statement

Pengguna dengan peran Staff TU (baik tingkat Program Studi maupun Koordinator Jurusan) menghadapi inkonsistensi antarmuka pengguna (UI) terhadap desain acuan Figma (*PROJECT PBL - STAFF TU*), desinkronisasi data terhadap basis data nyata, dan hilangnya penataan gaya CSS pada tiga halaman fungsional utama:

1. **Permintaan Dosen (`/staff/permintaan-dosen` & detail)**:
   - Terdapat navigasi remah roti (*breadcrumb*) bertuliskan `Home / Permintaan Dosen` di atas judul utama halaman index yang memakan ruang vertikal dan bertentangan dengan desain Figma.
   - Data antrean tiket permohonan dinas dosen dan rincian telaah lampiran masih mengandalkan nilai fallback statis / dummy di layer tampilan maupun logika controller.
   - Basis data seeder saat ini hanya memuat permohonan dalam status draf terbatas (`baru`, `diproses`, `menunggu_info`) tanpa representasi data transaksi form yang sesungguhnya diisi oleh dosen (seperti opsi surat dinas kustom/lainnya, berbagai pejabat penandatangan yang dituju, permohonan yang selesai via berkas jadi langsung di bulan berjalan, maupun pembatalan inisiatif dosen).
   - Tindakan penyelesaian tiket permohonan belum terhubung ke alur penerbitan Dokumen Resmi ber-TTD pejabat struktural sesuai amanat arsitektur sistem.

2. **Template Surat (`/staff/templates`)**:
   - Kolom Aksi pada tabel katalog template tidak memiliki penataan gaya CSS, menyebabkan tombol *Unduh*, *Unggah Versi Baru*, dan ikon *Riwayat Versi* tampil berantakan secara vertikal/browser default.
   - Form modal pop-up *Tambah Template* tidak memiliki overlay posisi melayang (*fixed floating backdrop*), sehingga saat tombol dibuka, modal terdorong jatuh di bawah tabel (*in-flow DOM layout*), membingungkan pengguna dan merusak estetika antarmuka.

3. **Jenis Dokumen (`/staff/document-types`, `/create`, `/{id}/edit`)**:
   - Pada halaman katalog master, komponen baris terkunci di bawah tabel (*System Locked Row* jenis dokumen bawaan sistem `Lainnya`) serta grup pil filter status (*Semua | Aktif | Nonaktif*) di samping dropdown kategori kehilangan seluruh kelas CSS-nya sehingga tampil tanpa format.
   - Halaman Tambah dan Edit jenis dokumen sama sekali tidak memiliki CSS untuk tata letak grid 2 kolom, kartu pembagi informasi dasar, kartu radio interaktif alur (*Antrean TU* vs *Langsung ke dosen*), maupun kontrol input standar institusi.
   - Keadaan kesalahan validasi kritis (Figma Frame `#257:1637`) berupa peringatan penanda sistem tidak cocok (`{{ttd_kajur}}` ada di berkas Word tapi tidak ada di alur) dan peringatan alur tidak valid karena jabatan penandatangan ganda belum diakomodasi.

## Solution

Mengimplementasikan perbaikan tampilan visual, pemulihan stylesheet CSS terpusat, pengikatan basis data dinamis end-to-end, dan mock data seeder komprehensif pada ketiga modul Staff TU:

1. **Permintaan Dosen**: Menghilangkan breadcrumb di atas judul halaman index, menyelaraskan seluruh query pembacaan data tiket permintaan dosen dan relasi berkas lampirannya secara murni dari basis data, menghadirkan seeder realistis 6 skenario transaksi form dosen, mengintegrasikan alur tindakan tombol "Buat Surat" ke form penerbitan dokumen resmi dengan data pemohon terisi otomatis (*pre-filled*), serta mengaktifkan panel dinamis Surat Terkait dan modal penolakan permohonan.
2. **Template Surat**: Menata ulang kolom aksi tabel sesuai desain Figma `#276:414` (tiga tombol proporsional: Unduh teal, Unggah Versi Baru outline, dan Riwayat Versi kotak 36px), membungkus modal tambah template dalam floating dialog overlay (`fixed`, `z-index: 2000`) dengan backdrop blur terpusat, serta memastikan tombol pemicu di header kanan atas tetap kokoh.
3. **Jenis Dokumen**: Memulihkan rule CSS lengkap untuk blok *System Locked Row* dan *Status Tab Pills* pada index, menerapkan layout 2 kolom dan styling form lengkap pada halaman Tambah dan Edit jenis dokumen sesuai Figma `#255:1050` & `#252:237`, serta menghadirkan umpan balik visual banner peringatan ketidakcocokan penanda dan kartu error jabatan alur ganda sesuai Figma `#257:1637`.

## User Stories

1. As a Staff TU, I want the breadcrumb above the "Permintaan Dosen" title to be removed, so that the page layout matches the Figma design and gives maximum vertical space for the request queue table.
2. As a Staff TU, I want the requests list and detail view to read directly from the database without any static array fallbacks, so that every lecturer ticket and attachment displayed is authentic and consistent.
3. As a Staff TU, I want realistic mock seeder data representing actual lecturer submission forms across 6 real-world scenarios, so that I can rigorously test and verify all status tabs and metric counters.
4. As a Staff TU, I want lecturer requests submitted with custom document titles under the "Lainnya" option to be accurately identified in the table and detail view, so that I understand unusual or ad-hoc academic requests.
5. As a Staff TU, I want the "Selesai Bulan Ini" metric card to calculate tickets completed within the current calendar month, so that monthly administrative output is tracked transparently.
6. As a Staff TU, I want to click "Kirim Langsung ke Dosen" in the detail view to upload a final non-official PDF directly to the requester, so that informal or non-decree requests are fulfilled promptly.
7. As a Staff TU, I want to click "Buat Surat" in the request detail view and be redirected to the document submission form with the lecturer's details, purpose, target organization, and dates pre-filled, so that I can seamlessly publish an official document for structural authority signature without retyping.
8. As a Staff TU, I want the "Surat Terkait" panel in the request detail view to show a clear empty-state when no official document has been initiated, and to display the linked document title, tracking code, and approval progress once created, so that I can track the lifecycle of the request.
9. As a Staff TU, I want to reject an unfeasible lecturer request with a mandatory cancellation reason, so that the status transitions to rejected and the lecturer receives an in-app explanatory notification.
10. As a Staff TU, I want the "Aksi" column in the Template Surat table to display three distinct, styled buttons (Unduh, Unggah Versi Baru, Riwayat Versi) matching Figma dimensions and colors, so that template management actions are intuitive and visually appealing.
11. As a Staff TU, I want the "Tambah Template" modal to open as a centered floating overlay over the page rather than rendering beneath the table, so that I can upload new templates without page disarray.
12. As a Staff TU, I want the "Tambah Template" header button to stay anchored in the top-right header area, so that it remains easily accessible across all supported viewport sizes.
13. As a Staff TU, I want the system locked row for "Lainnya" (System Default) beneath the Document Types table to be properly styled with its padlock icon, muted card background, and "TERKUNCI" badge, so that immutable default configurations are clearly understood.
14. As a Staff TU, I want the status filter pills (Semua, Aktif, Nonaktif) next to the category dropdown to be styled with rounded containers and counter badges, so that filtering active document types is effortless.
15. As a Staff TU, I want the Add and Edit Document Type pages to use a responsive two-column grid layout with distinct cards for basic info, routing destination, and approval workflow, so that configuring document types adheres to the institutional design system.
16. As a Staff TU, I want to select between "Antrean TU" and "Langsung ke dosen" using interactive radio cards that conditionally toggle the examiner field, so that workflow rules are configured accurately.
17. As a Staff TU, I want to see an amber warning banner if placeholders in the uploaded template document do not match the configured workflow steps (e.g., `{{ttd_kajur}}` present in DOCX but no Kajur step configured), so that mismatched templates are flagged before publication.
18. As a Staff TU, I want to see a red error card on workflow steps when duplicate roles are selected in the approval sequence, so that invalid governance flows cannot be saved.
19. As a Dosen, I want my submitted requests to be updated to completed once Staff TU sends the completed file or once structural authorities digitally sign the linked official document, so that I can download my approved letter.
20. As a System Auditor, I want all state mutations on lecturer requests, templates, and document types to produce immutable audit logs and in-app notifications, so that compliance and traceability are preserved.

## Implementation Decisions

### Domain & Architectural Alignments
- Strictly adhere to glossary terms established in `GLOSSARY.md`: *Staff TU*, *Dosen*, *Tiket Permintaan Dosen*, *Lampiran Permintaan Dosen*, *Jenis Dokumen*, *Rute Persetujuan Default*, *Tahapan Persetujuan Dokumen*, *Buku Besar Arsip*, and *Nomor Surat Resmi*.
- Fulfill the domain model contract specified in [ADR 0007](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0007-tiket-permintaan-dosen-dan-relasi-dokumen.md) regarding independent lecturer request tickets and their downstream linkage to official documents via foreign key references.
- Preserve zero-destruction data principles from [ADR 0009](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md), updating existing mock data files safely using idempotent operations.

### Permintaan Dosen Subsystem
- **Index View Layout**: Remove the `<nav class="breadcrumb-nav">` container above the header title. Maintain search filter, document category dropdown, 4 stat metric cards (BARU, DIPROSES, MENUNGGU INFO, SELESAI BULAN INI), and status tabs (`semua_aktif`, `baru`, `diproses`, `menunggu_info`, `selesai`, `dialihkan`).
- **Data Integrity**: Eliminate hardcoded dummy values in `PermintaanDosenController` and `detail.php`. Ensure `getDetail` returns relational data from `lecturers`, `academic_units`, `staff`, and `lampiran_permintaan_dosen`.
- **Pre-filled Official Document Handoff**: The "Buat Surat" button initiates a redirect to the staff submission draft endpoint carrying the request ID. The submission form controller detects this parameter and pre-populates the requester name, recipient organization, event dates, purpose description, and attaches copies of uploaded proof files.
- **Direct Dispatch & Rejection Modals**: Maintain the direct delivery modal with file upload validation (DOCX/PDF, max 10MB) and acknowledgment checkbox. Provide a formal rejection action with required explanatory text.
- **Mock Seeder Synthesis**: Construct 6 diverse transactions:
  1. `PMT-2026-0834`: Kunjungan Industri (Dr. Rina Kartika) with 2 attachments in status `baru`.
  2. `PMT-2026-0835`: Rekomendasi Hibah Lomba Inovasi Mahasiswa (Ir. Hendra Wijaya) using custom document name in status `baru`.
  3. `PMT-2026-0830`: Narasumber Kuliah Tamu (Agus Santoso) assigned to Staff TU in status `diproses`.
  4. `PMT-2026-0828`: Observasi Riset Lapangan (Maya Indah) with clarification note in status `menunggu_info`.
  5. `PMT-2026-0820`: Surat Tugas Pengabdian Masyarakat (Ratna Juwita) completed with direct delivery PDF file and completion timestamp within the current month in status `selesai`.
  6. `PMT-2026-0815`: Izin Studi Banding (Dr. Rina Kartika) canceled by requester in status `dialihkan`.

### Template Surat Subsystem
- **Action Column Styling**: Introduce dedicated CSS rules matching Figma Frame `#276:414`:
  - Download Button: Filled teal `#0C7D9E`, white typography, 8px radius, hover tone adjustment.
  - Upload New Version Button: Outline button with teal stroke `#0C7D9E`, white background, 8px radius.
  - Version History Button: Square 36x36px icon button with border `#DDE3EC`, centered history clock glyph.
- **Floating Modal Architecture**: Re-engineer the Add Template modal container to utilize fixed overlay styling (`position: fixed; inset: 0; z-index: 2000; background: rgba(11, 31, 58, 0.5); backdrop-filter: blur(2px);`). Ensure clicking the backdrop or pressing the Escape key dismisses the dialog cleanly.
- **Placeholder Detection & Notifications**: Preserve the live DOCX placeholder feedback UI (`{{nomor_surat}}`, `{{ttd_kajur}}`, `{{qr_verifikasi}}`) and optional staff announcement notification triggers.

### Jenis Dokumen Subsystem
- **Index View Components**: Implement CSS rules in `staff.css` for `.system-locked-row` (System Default "Lainnya" locked card with muted border, lock glyph, and locked pill badge) and `.tab-status-group` (pill navigation bar with active styling and counter pills).
- **Form Layout Styling**: Introduce CSS definitions for `.doc-type-grid` (2-column CSS grid), `.form-section-card` (elevated white container with 1px border), `.form-control-signet` (standard input styling with focus states), and `.radio-card-option` (interactive choice card with checked indicator dots).
- **Figma Validation States (Frame `#257:1637`)**:
  - Placeholder Mismatch Warning Banner: Styled alert with `#FFE08B` tint, `#F59E0B` border, and specific warning copy indicating detected template tags missing from workflow steps.
  - Invalid Workflow Step Card: Border highlight in red `#FECACA`, background `#FEF2F2`, and error badge indicating duplicate roles in the approval sequence.
  - Submission Guard: Prevent form submission if duplicate structural roles exist in the sequential workflow.

## Testing Decisions

- **Black-Box HTTP & UI Verification**: Evaluate behavior strictly through HTTP GET/POST endpoints, rendered DOM structures, and CSS computation, never probing private class internals.
- **Test Modules**:
  1. `PermintaanDosenTest`: Verifies absence of breadcrumb in HTML, verifies counter accuracy across the 6 seeded statuses, verifies detail view rendering, verifies direct fulfillment dispatch, and verifies pre-filled submission query generation.
  2. `TemplateSuratTest`: Verifies action column markup, verifies modal overlay styles (non-empty CSS rules for fixed positioning), verifies upload submission and version history endpoints.
  3. `DocumentTypeTest`: Verifies display of system locked row, status pill tabs, create/edit form layout rules, and validation triggers for duplicate roles or mismatched placeholders.
- **Prior Art**: Follow the assertions and testing conventions established in existing test suites under `tests/Feature/` and `docs/manual-verification-guide.md`.

## Out of Scope

- Modifying the student submission portal or changing mobile responsive sidebar navigation.
- Overhauling the core cryptographic PDF digital signing engine or PKI keystore implementation.
- Redesigning unrelated admin or lecturer profile settings pages.

## Further Notes

- All changes must be fully verified in the local environment (`php -S localhost:8000`) before final handover.
- Physical sample files for the 6 lecturer request seeds will be created in `public/uploads/permintaan_dosen/` to ensure file previews and download actions work out of the box without broken links.
