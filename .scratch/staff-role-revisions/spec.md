# Staff TU Role Revisions & Fixes Specification

Status: ready-for-agent

## Problem Statement

Staff TU users currently encounter critical functional blockers and UX friction across several core features:

1. **Broken Document Preview for Created Letters**: When a Staff TU processes an incoming *Tiket Permintaan Dosen* and drafts an official document via the pre-filled submission form (`/staff/submissions/create?from_request=1`), submitting the form succeeds, but navigating to the resulting document detail screen (`/staff/pengajuan/{id}`) fails to render the document preview iframe. The preview service responds with HTTP 404 and the message "Dokumen tidak ditemukan." because the access authorization logic only accounts for student applicants in the queue and rejects staff-created documents on behalf of lecturers.
2. **Redundant Sidebar Profile and Logout Widgets**: The Staff TU sidebar layout contains a bottom footer section duplicating user profile info and a logout button. This duplicates the primary, comprehensive account profile dropdown already located in the topbar (top-right), causing unnecessary visual clutter and deviating from clean design specifications.
3. **Silent Submission Failure on Omitted Declaration**: On the submission creation screen (`/staff/submissions/create`), clicking the "Ajukan Dokumen" button without checking the required declaration checkbox ("Saya menyatakan isi dokumen sudah benar dan alur penandatangan sudah sesuai.") produces no visible error message or visual cue. The user is left confused as to why the button appears completely unresponsive.
4. **Unstyled Template Version History**: The template version history screen (`/staff/templates/{id}/versions`) renders unformatted, bare elements that do not match the Figma design (Frame `TEMPLATE SURAT > RIWAYAT VERSI (STAFF TU JURUSAN & PRODI`, Node `#268:794`). Key CSS classes referenced in the view are missing from the stylesheets, and the version upload modal action targets an inconsistent route.
5. **Dashboard Crash After Fresh Schema Initialization**: Executing fresh database setup scripts (`database/schema.sql` and `database/seeds.sql`) causes a fatal PDOException on the Staff TU dashboard (`http://localhost:8000/staff/dashboard`) due to an unknown column `dt.review_scope` in the queries, rendering the staff portal inaccessible out of the box.

## Solution

From the Staff TU user's perspective, the application will provide a smooth, dependable, and aesthetically polished experience:

1. Staff TU can create official documents from lecturer request tickets and immediately preview, review, and download the resulting document files on the submission detail screen without authorization failures.
2. The navigation sidebar is streamlined and clean, with account controls, user status, and logout centralized within the topbar profile menu.
3. Attempting to submit a document without checking the mandatory declaration triggers immediate, helpful visual feedback: clear red error text, a red highlight border around the declaration box, and an automatic smooth scroll to the input.
4. The template version history page faithfully matches Figma Frame `#268:794`, displaying a distinctive active version card (styled in teal with an active status badge), clean historical version cards, direct file download links, a one-click "Jadikan versi aktif" action, and a functioning version upload modal.
5. The baseline database schema and seeds include the `review_scope` column natively, ensuring error-free dashboard loading and smooth database resets.

## User Stories

1. As a Staff TU, I want the master database schema to natively include the `review_scope` column for document types, so that the staff dashboard loads immediately without SQL column errors upon database installation.
2. As a Staff TU, I want baseline seed data to assign appropriate review scopes (`prodi`, `jurusan`, `dosen`) to standard document types, so that document routing matches departmental guidelines.
3. As a Staff TU, I want to view my dashboard metrics and oldest pending documents without runtime database exceptions, so that I can organize my daily tasks effectively.
4. As a Staff TU, I want to convert a new Tiket Permintaan Dosen into an official letter submission, so that relevant requester metadata and attachments transfer automatically.
5. As a Staff TU, I want to view and preview documents that I personally submitted into the workflow, so that I can inspect the generated PDF draft on the detail page.
6. As a Staff TU, I want the document preview service to authorize access for letters submitted on behalf of lecturers belonging to my academic unit, so that legitimate departmental paperwork can be viewed.
7. As a Staff TU, I want a clean sidebar menu that ends after the navigation links, so that screen space is maximized and redundant footer widgets are removed.
8. As a Staff TU, I want to access my user profile details and the "Keluar" (logout) button from the top-right topbar dropdown, so that authentication controls remain consistent across all screens.
9. As a Staff TU, I want an obvious error message to appear when I attempt to submit a document without checking the declaration checkbox, so that I understand what action is required.
10. As a Staff TU, I want the declaration checkbox to be highlighted with a red outline and automatically scrolled into view when validation fails, so that I can quickly locate and correct the error.
11. As a Staff TU, I want the declaration error message and red highlight to clear immediately once I check the declaration box, so that I receive instant positive confirmation.
12. As a Staff TU, I want the template version history screen to display the active version in an eye-catching card with a teal border and green "Versi aktif" badge, so that I can immediately identify the current production template.
13. As a Staff TU, I want inactive template versions to be listed as clean cards below the active version, so that historical revisions remain readable and organized.
14. As a Staff TU, I want each version card to show the uploader name, upload date, file name, file size, and change notes, so that template changes can be audited at a glance.
15. As a Staff TU, I want to download any template version file directly from its card, so that I can inspect or revise existing document templates.
16. As a Staff TU, I want to activate any historical template version using a "Jadikan versi aktif" button, so that I can easily revert template updates if issues arise.
17. As a Staff TU, I want to open an "Unggah Versi Baru" modal from the version history header, so that I can upload an updated DOCX file, provide change notes, and publish an incremented version.
18. As a Staff TU, I want the version upload modal to submit to the correct server endpoint, so that newly uploaded versions persist reliably to storage and database records.

## Implementation Decisions

### 1. Database Schema and Seeder Synchronization
- Update the baseline table definition for `document_types` to include `review_scope ENUM('prodi', 'jurusan', 'dosen') NOT NULL DEFAULT 'prodi'` placed after the category field, accompanied by an index for fast scoped lookups.
- Update baseline database seed files to explicitly supply `review_scope` for all inserted document type records.
- For active environments where the database was already created, apply an idempotent column addition to restore immediate dashboard availability without requiring manual user re-import.

### 2. Document Access Authorization Logic
- Enhance the staff document access verification logic within the document model so that access is granted if the authenticated Staff TU user matches the creator (`d.created_by = :staff_user_id`).
- Expand the staff scope evaluation to handle documents where `applicant_type` is `dosen` or `unit_internal`, resolving the effective academic unit from the document record (`d.applicant_academic_unit_id`) rather than solely relying on the student join table.
- Maintain strict multi-tenant boundary checks: Staff TU from one Prodi/Jurusan cannot view documents belonging to an unrelated academic unit unless they were the explicit creator.

### 3. Sidebar Layout Simplification
- Remove the `.sidebar-footer` element (avatar, name, role, unit, and logout form) from the staff sidebar component.
- Ensure that the topbar dropdown continues to serve as the unified, single source of truth for user profile details and logout action (`POST /logout` with CSRF protection).

### 4. Submission Form Declaration Interactivity
- In the staff submission creation view and JavaScript handler, inject clear, descriptive validation text into the declaration error element upon submission validation failure.
- Add error styling classes to the declaration checkbox container (e.g. red border accent and subtle visual cue) when validation fails.
- Ensure `scrollIntoView({ behavior: 'smooth', block: 'center' })` targets the declaration section when it is the first failing field.
- Attach an event listener to the declaration checkbox that automatically clears error text and error styling classes as soon as the user checks the box.

### 5. Template Version History Figma Precision
- Implement the complete CSS rules for the version history view in the staff stylesheet, following Figma Frame `#268:794` design tokens:
  - Active Version Card: background `#FAFCFD`, 1px solid `#0C7D9E` border, 4px border radius, 24px padding.
  - Active Status Badge: green pill badge with checkmark icon and text "Versi aktif" (`#15803D` text on `#DCFCE7`/`#ECFDF5` background).
  - Inactive Version Cards: `#FFFFFF` background, subtle border, 24px vertical margin gap between cards.
  - File Strip (Overlay): `#F1F5F9` background, 8px border radius, 12px 16px padding, containing document icon, filename, file size, and right-aligned action buttons.
  - Action Buttons: "Unduh" button styled with teal accents on active cards and slate accents on inactive cards; "Jadikan versi aktif" button styled with subtle border and icon.
  - Header & Back Button: Header back button with white background, subtle drop shadow, and clean SVG arrow; primary upload button with teal background and upload icon.
- Harmonize the upload version modal form action in the view to post to the canonical RESTful route (`/staff/templates/{id}/versions/upload`).

## Testing Decisions

### Testing Seam Strategy
- **Highest Seam Testing (HTTP & Controller Level)**: Tests will invoke controller actions and render responses within an authenticated Staff TU context to assert HTTP status codes (200 OK vs 404/redirect), session state, and output HTML structure.
- **Database Schema & Query Validation**: Test schema structure for `document_types.review_scope`, verify that dashboard statistical counters execute without PDOExceptions, and verify that document creations persist valid scopes.
- **Access Authorization Boundary Tests**: Verify that `staffCanAccessDocument` returns `true` for a Staff TU who created a document for a lecturer, and returns `false` for an unauthorized Staff TU from a different department.
- **CSS & UI Component Verification**: Assert that the staff stylesheet defines all required version history classes (`.version-card-active`, `.badge-active-version`, `.version-file-strip`, `.btn-activate-version`, etc.) and that the sidebar markup is devoid of the removed footer block.

### Prior Art
- Unit and integration tests in `tests/Unit/StaffTemplateSuratActionModalTest.php`, `tests/Unit/StaffPermintaanTemplateJenisDokumenIntegrationTest.php`, and `tests/Unit/StaffDashboardTest.php`.

## Out of Scope

- Modifications to student or lecturer portal navigation or controllers.
- Introduction of external CSS frameworks (Tailwind, Bootstrap) or JavaScript frontend libraries (Vue, React).
- Alterations to core authentication algorithms or session token lifecycles beyond standard route handling.

## Further Notes

- All technical vocabulary strictly adheres to the definitions in `GLOSSARY.md` (e.g. *Staff TU*, *Tiket Permintaan Dosen*, *Jenis Dokumen*, *Versi Berkas*).
- In accordance with user instructions, no implementation tickets will be generated until explicit approval ("boleh") is received.
