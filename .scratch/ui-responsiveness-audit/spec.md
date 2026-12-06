# Spec: Audit & Standarisasi Responsivitas Antarmuka Pengguna (Mobile hingga Desktop)

Status: ready-for-agent

## Problem Statement

Antarmuka pengguna aplikasi SIGNET saat ini belum konsisten secara responsif dari layar ponsel (*mobile*, 360px dengan degradasi aman hingga 320px) melalui tablet (768px–992px) hingga desktop (1200px–1440px+):

1. **Urutan Muat CSS dan Breakpoint Terfragmentasi:**
   - Seluruh tata letak utama memuat stylesheet responsif global *sebelum* stylesheet khusus halaman, sehingga aturan khusus halaman berisiko menimpa penyesuaian layar kecil.
   - Aturan `@media` tersebar pada tiga belas ambang lebar berbeda (`1200px` hingga `520px`), sementara beberapa modul besar (alur **Tanda Tangan Mandiri**, **Log Audit**, **Pengajuan Saya**, **Autentikasi**, dan tata letak dasar **Dosen**) sama sekali tidak memiliki `@media` query.
2. **Kendala Navigasi Seluler, Topbar, dan Akses Publik Verifikasi Dokumen:**
   - Pada layar `<= 992px`, tombol menu membuka laci navigasi samping (*sidebar*) tanpa mengaktifkan lapisan *backdrop* gelap maupun penguncian gulir halaman belakang, karena fungsi toggle seluler belum terhubung penuh.
   - Popover **Notifikasi** pada topbar memiliki lebar tetap `340px` sehingga meluap keluar sisi kiri pada ponsel sempit (`< 390px`), dan *breadcrumb* panjang tidak memiliki pemotongan elipsis yang rapi.
   - Pengunjung publik (tamu) yang memindai QR lewat kamera ponsel pada halaman **Verifikasi Dokumen** diarahkan ke tata letak aplikasi **Mahasiswa** (menampilkan bilah navigasi **Mahasiswa** dan nama *fallback*), meskipun tata letak publik tersendiri tersedia dan belum dibuat responsif.
3. **Tata Letak Halaman Rusak atau Meluap di Tablet dan Ponsel:**
   - Banyak halaman kunci menanamkan lebar piksel dan grid multi-kolom tetap langsung pada atribut gaya sebaris (*inline styles*): hasil **Verifikasi Dokumen** (`1fr 440px` dan `1fr 1fr`), formulir pendaftaran akun (`1fr 1fr` dalam kontainer `420px`), **Tanda Tangan Mandiri** (kolom samping `400px`/`301.53px`, pilihan posisi 3 kolom, `iframe` setinggi `850px`, dan modal PIN `520px`), **Buku Besar Arsip** dan **Tiket Permintaan Dosen** (grid metrik 4 kolom, detail `1fr 340px`, baris label `180px`/`130px`, laci detail `440px`), halaman **Pengaturan** (hanya beradaptasi di `<= 1100px`), bilah keputusan lengket (*sticky action bar*) **Staff TU**, serta halaman pratinjau *fallback* dokumen berukuran A4 tetap (`794px`).
4. **Hambatan Interaksi Sentuh (*Touch*) pada Layar Kecil:**
   - Kanvas tanda tangan pada pengaturan akun menghapus gambar tanda tangan yang sedang digores pengguna setiap kali peristiwa `resize` terjadi (misalnya saat bilah alamat peramban seluler muncul/sembunyi ketika digulir).
   - Kotak input **PIN** 6 digit pada modal konfirmasi berisiko meluap pada layar `320px–360px`, beberapa modal kustom dan laci geser belum membatasi tinggi terhadap `100dvh`, dan peninjau PDF `<iframe>` membutuhkan tinggi yang proporsional serta tautan buka/unduh yang jelas pada peramban seluler.

## Solution

Menstandarkan responsivitas seluruh antarmuka SIGNET dari ponsel (`360px`, aman tanpa luapan horizontal hingga `320px`) ke tablet (`768px` / `992px`) hingga desktop (`1200px–1440px+`) tanpa mengubah tampilan desktop Figma yang sudah mapan di atas `1200px`:

1. **Sistem Breakpoint 4-Tingkat dan Tata Urut CSS yang Konsisten:**
   - Menyatukan seluruh adaptasi tata letak ke empat breakpoint standar (`1200px`, `992px`, `768px`, `576px`) dan memuat stylesheet responsif global *setelah* stylesheet khusus modul di semua tata letak peran.
   - Mengekstrak gaya sebaris (*inline styles*) yang bersifat struktural (grid, lebar tetap kolom, padding kontainer) ke kelas CSS yang bersih agar aturan responsif bekerja tanpa ketergantungan berlebihan pada `!important`, sambil mempertahankan gaya kosmetik non-tata letak dan tampilan desktop Figma (`> 1200px`).
2. **Navigasi Seluler, Topbar, dan Tata Letak Publik:**
   - Menyeragamkan perilaku *off-canvas sidebar* pada `<= 992px` untuk **Mahasiswa**, **Dosen**, **Staff TU**, dan **Master Admin** (mengaktifkan *backdrop*, mengunci gulir tubuh halaman saat terbuka, serta menutup otomatis saat klik luar, tombol Escape, atau pemilihan tautan).
   - Membuat lebar popover **Notifikasi** proporsional terhadap layar ponsel, merapikan pemotongan *breadcrumb*, membuat tata letak halaman galat (`403`/`404`) dan tata letak publik responsif, serta mengarahkan akses tamu tanpa sesi pada **Verifikasi Dokumen** ke tata letak publik yang responsif.
3. **Adaptasi Seluruh Halaman, Tabel, Pratinjau PDF, dan Interaksi Sentuh:**
   - Membungkus dan menyeragamkan seluruh ~20 tabel data di setiap peran ke kontainer gulir horizontal yang aman (`.table-responsive`) dengan padding sel ringkas pada layar kecil, petunjuk gulir visual, dan perbaikan *tooltip* agar tidak terpotong batas kontainer.
   - Menyesuaikan tinggi pratinjau PDF `<iframe>` di layar ponsel (`420px–500px`), menyediakan bilah aksi **Buka PDF / Unduh** yang mudah dijangkau jari, dan membuat pratinjau *fallback* dokumen berskala fluida.
   - Memastikan kanvas tanda tangan menjaga goresan saat *resize*, kotak input 6-digit **PIN** muat hingga `320px`, seluruh modal dan laci (*drawer*) terbatas tinggi aman `100dvh` dengan gulir internal, serta bilah keputusan lengket di bawah layar bertumpuk rapi pada `<= 768px`.

## User Stories

1. As a **Mahasiswa** on a 360px phone, I want the navigation sidebar to slide out cleanly with a dimmed backdrop and body scroll lock when I tap the menu icon, so that I can navigate between menus without the background page scrolling accidentally.
2. As a **Dosen** or **Staff TU** on a tablet (`768px–992px`), I want the off-canvas sidebar to close automatically when I tap the backdrop, press Escape, or choose a menu item, so that I can immediately view the selected page.
3. As a **Master Admin** on a mobile screen, I want the **Notifikasi** popover and user account dropdown in the topbar to stay within the viewport bounds without overflowing left, so that every notification and action button remains readable and tappable.
4. As any authenticated user on a narrow phone (`320px–576px`), I want long breadcrumbs in the topbar to truncate gracefully without wrapping or pushing action buttons off-screen, so that the topbar always remains a single clean bar.
5. As an unauthenticated public user scanning a QR code from a phone camera to access **Verifikasi Dokumen**, I want the page to render inside a clean, responsive public layout instead of a **Mahasiswa** sidebar shell, so that I am not confused by internal navigation menus I cannot use.
6. As a public visitor checking **Verifikasi Dokumen** on mobile, I want the verification tabs, code input, PDF upload bar, two-column result panels, and metadata grid to stack into a single vertical column, so that I can verify authenticity and inspect **Tahapan Persetujuan Dokumen** without horizontal scrolling.
7. As a prospective **Mahasiswa** registering an account on a phone, I want the two-column NIM/Program Studi and password fields to stack into single-column fields with comfortable padding, so that form inputs are never cramped or clipped inside the auth card.
8. As any user logging in on a `320px–576px` device, I want the login card, "Ingat saya" row, SSO button, and card footer links to wrap and pad cleanly, so that no controls touch or overflow the viewport edge.
9. As a **Mahasiswa** viewing my dashboard on mobile and tablet, I want the quick action cards to transition cleanly from 3 columns on desktop to 2 columns on tablet and 1 column on mobile, so that every card remains legible and easy to tap.
10. As a **Mahasiswa** browsing **Jenis Dokumen** templates on mobile or tablet, I want the template catalog grid, category filter pills, and search bar to adapt from 3 columns to 2 columns and 1 column, so that I can filter and select templates comfortably on any screen width.
11. As a **Mahasiswa** viewing template details on mobile, I want the header action buttons, inline PDF/document preview, editing rules, and **Rute Persetujuan Default** stepper card to stack vertically with proportional heights, so that I can review requirements before submitting.
12. As a **Mahasiswa** or **Staff TU** submitting a new document request on mobile, I want the submission form and the right-hand guidance/flow sidebar to stack cleanly without fixed `400px` overflow, so that all form inputs, upload dropzones, and submit buttons work smoothly.
13. As a **Mahasiswa** or **Dosen** starting **Tanda Tangan Mandiri** on a phone, I want the main workflow cards and the **Kredensial Penandatanganan** card to stack vertically and the 3-step explanation cards to fit without overflowing, so that I can see my credential status and start signing immediately.
14. As a **Mahasiswa** or **Dosen** completing the 3-step **Tanda Tangan Mandiri** wizard on mobile, I want the stepper header, dropzone, uploaded file summary card, right-hand tips column, PDF `<iframe>` preview (`420px–500px` height with Open/Download bar), and 6-digit PIN modal to fit my screen without clipping, so that I can self-sign a document end-to-end on mobile.
15. As a **Mahasiswa** or **Dosen** configuring **Kredensial Penandatanganan** in settings on a phone, I want the form card and preview card to stack cleanly, the signature tabs and upload dropzone to adapt to narrow widths, and my drawn signature strokes to remain intact if the mobile browser URL bar resizes the viewport during scrolling, so that I do not lose my signature mid-stroke.
16. As a **Mahasiswa** or **Dosen** entering a 6-digit **PIN** on a `320px–360px` phone, I want the six PIN input boxes to scale proportionally within the container width, so that the last digits never clip or force horizontal scrolling.
17. As a **Mahasiswa** checking **Dokumen Saya** (`Dalam Proses`, `Perlu Revisi`, `Selesai`, `Ditandatangani Sendiri`) or its detail page on mobile, I want status tabs, filter bars, revision reason cards, re-upload modals, detail metadata grids, and PDF previews to adapt cleanly without breaking the page layout, so that I can track and revise submissions on my phone.
18. As a **Dosen** reviewing my dashboard, **Perlu Tindakan** (`Tanda Tangan`, `ACC`, `Dari Mahasiswa`), and **Riwayat** on tablet or mobile, I want filter toolbars, action buttons, mass-signing modals, and the **Riwayat** table (wrapped in a horizontal scroll container) to fit within the viewport, so that I can act on pending documents anywhere.
19. As a **Dosen** inspecting document details in **Perlu Tindakan** on mobile, I want the PDF preview, signature preview, metadata rows, and sticky bottom approval/signing bar to stack and remain reachable above browser toolbars, so that I can verify and sign documents reliably.
20. As a **Dosen** creating or viewing a **Tiket Permintaan Dosen** on mobile or tablet, I want the multi-column request form, help sidebar, detail key-value rows (switching from right-aligned narrow labels to readable stacked or balanced rows), attachment cards, and sticky footer to adapt cleanly, so that I can submit and track requests on any device.
21. As a **Staff TU** managing **Antrean Dokumen** and inspecting a submission detail on tablet or mobile, I want status tabs, search/filter bars, **Kriteria Kelayakan Berkas Awal** checklist, **Tahapan Persetujuan Dokumen** builder/modals (`Ubah Alur`, `Teruskan`, `Tolak`, `Unggah Perbaikan`), and the sticky bottom decision bar to stack and fit cleanly at `<= 768px`, so that no action button is pushed off-screen.
22. As a **Staff TU** reviewing **Buku Besar Arsip** on mobile or tablet, I want the 4-card summary grid to collapse (`4 → 2 → 1` columns), filter dropdowns to wrap full-width, and the slide-over detail drawer (along with its key-value rows and footer action buttons) to fit within `100vw` and `100dvh`, so that I can inspect archived letters without clipping.
23. As a **Staff TU** handling **Tiket Permintaan Dosen**, **Pengajuan Saya**, **Pengajuan Masal**, and **Log Audit** on smaller viewports, I want 4-column stat grids, split 2-column detail panels, `180px`/`140px` label-value pairs, batch upload controls, and audit filter bars to stack cleanly below desktop breakpoints, so that every administrative screen remains operable.
24. As a **Staff TU Jurusan** configuring **Jenis Dokumen** and **Template Surat** (including version history cards and modals) on tablet or mobile, I want the 2-column form and route builder, radio selection cards, version file strips, and dialogs to stack without horizontal page overflow, so that I can maintain document types and templates on any screen size.
25. As a **Master Admin** managing **Unit Akademik** (Jurusan & Prodi), user directories (`Mahasiswa`, `Dosen`, `Staff TU`), and **Log Audit** on tablet or mobile, I want summary metric grids, unit selection cards, filter bars, modal forms, and tables to adapt across breakpoints down to `360px`, so that institutional administration never breaks on smaller screens.
26. As any user viewing a system fallback document preview or a `403`/`404` error page on mobile, I want the A4 fallback sheet (`794px`) and error cards to scale fluidly within the viewport with readable typography and padding, so that fallback previews and error states are never cut off horizontally.
27. As any user scrolling any wide data table (`Antrean Dokumen`, `Buku Besar Arsip`, `Dokumen Saya`, `Pengajuan Saya`, `Riwayat`, `Log Audit`, `Master Admin`) on mobile, I want horizontal scrolling isolated inside `.table-responsive` with compact cell spacing, visible scroll cues, and non-clipped action tooltips, so that the outer page shell never scrolls sideways.
28. As a desktop user (`> 1200px` up to `1440px+`), I want all existing Figma-aligned layouts, typography, proportions, and card spacing to remain visually preserved, so that mobile and tablet responsiveness does not regress the established desktop experience.

## Implementation Decisions

1. **Unified Breakpoint System & CSS Cascade Architecture:**
   - Standardize responsive rules across the entire application onto four unified viewport tiers: small desktop/laptop (`<= 1200px`), tablet (`<= 992px`), mobile (`<= 768px`), and compact mobile (`<= 576px`), targeting `360px`–`1440px+` with zero horizontal page-level overflow down to `320px`.
   - Reorder stylesheet links in all shared layouts (**Mahasiswa**, **Staff TU**, **Dosen**, **Master Admin**, **Auth**, and **Public**) so the global responsive stylesheet always loads *after* page-specific stylesheets, preventing cascade overrides of shared responsive primitives.
   - Preserve all desktop (`> 1200px`) Figma layouts, color tokens, shadows, and card proportions; restrict structural changes to `<= 1200px` media tiers and genuine overflow fixes.

2. **Extraction of Layout-Critical Inline Styles:**
   - Extract structural inline styles (fixed column widths, multi-column inline grids, fixed-height `<iframe>` overrides, hardcoded horizontal paddings, and table `min-width` declarations that bypass responsive rules) into semantic CSS classes within the appropriate module stylesheets and global responsive layer.
   - Leave non-layout cosmetic inline styles (such as icon dimensions, badge colors, or text tints) intact unless they cause width or wrapping breakage on small screens.

3. **Global Shell, Topbar, Notification Popover & Guest Verification Layout:**
   - Wire the topbar menu trigger across all authenticated roles to a single mobile drawer controller that toggles both the sidebar open state and the backdrop overlay, locks background body scroll while open, and closes on backdrop tap, `Escape` key, or navigation link click.
   - Constrain the shared **Notifikasi** dropdown width dynamically (`min(340px, calc(100vw - 24px))` or viewport-anchored alignment) and enforce truncation/ellipsis on long topbar breadcrumbs at `<= 576px` so the header stays single-row and overflow-free.
   - Adapt the standalone public layout (header padding, main container padding, footer wrapping) to mobile breakpoints, and route unauthenticated guest requests on **Verifikasi Dokumen** to this responsive public layout instead of the authenticated **Mahasiswa** shell. Keep authenticated **Verifikasi Dokumen** visits inside the active role's layout (**Mahasiswa**, **Dosen**, **Staff TU**, or **Master Admin**).

4. **Uniform Responsive Data Table Standard:**
   - Maintain `.table-responsive` horizontal scroll containers across all ~20 data tables rather than converting table markup into duplicate mobile card DOMs, preserving existing HTML structure and view contracts.
   - Ensure every table (including **Riwayat** **Dosen** and all **Staff TU**/**Mahasiswa**/**Master Admin** tables) sits inside a standardized `.table-responsive` wrapper with `max-width: 100%`, `-webkit-overflow-scrolling: touch`, compact cell padding on `<= 768px`, and subtle horizontal scroll cues.
   - Reposition or disable hover-only tooltips that clip against `overflow-x: auto` table edges on touch devices while preserving accessible `aria-label` / `title` attributes.

5. **Responsive PDF Previews & Document Fallback Sheet:**
   - Replace hardcoded desktop `<iframe>` heights (`750px–850px`) with responsive heights per breakpoint (full height on desktop, `500px–560px` on tablet, `400px–460px` on mobile) across **Tanda Tangan Mandiri**, **Staff TU** detail views, **Dosen** detail views, and **Mahasiswa** document/template detail views.
   - Pair every embedded PDF viewer with a clearly visible mobile action strip (**Buka PDF** in new tab / **Unduh PDF**) so users on mobile browsers with limited inline PDF support can always view multi-page documents reliably.
   - Update the fallback document preview sheet so its A4 container (`794px` max-width on desktop) scales fluidly below `840px` and collapses its internal 2-column metadata grid into a single column on `<= 640px`.

6. **Per-Module Responsive Layout Adaptations:**
   - **Auth & Error Pages:** Collapse 2-column registration grids to 1 column at `<= 576px`, allow the registration card container to expand up to `520px` while keeping `16px` mobile viewport gutters, allow auth action/footer rows to wrap cleanly, and tighten padding on `403`/`404` error cards on small screens.
   - **Verifikasi Dokumen:** Stack the code/upload search bar and submit button vertically on `<= 576px`, collapse the verification result split (`1fr 440px`) at `<= 992px`, and collapse the 2-column result metadata grid (`1fr 1fr`) to 1 column at `<= 576px`.
   - **Tanda Tangan Mandiri (Mahasiswa & Dosen):** Stack the 2-column dashboard layout and wizard step panels at `<= 1200px`/`<= 992px`, make the right credential/tips column fluid (`width: 100%`), collapse the 3-column position selector grid (`3 → 1` at `<= 768px`), enable horizontal scroll or compact wrapping for the 3-step wizard stepper header, and adapt uploaded-file summary cards so action buttons wrap cleanly below filename metadata on narrow phones.
   - **Pengaturan (Tanda Tangan Saya & Keamanan PIN):** Add `<= 768px` and `<= 576px` rules to stack signature action toolbars, dropzone previews, and form footers cleanly. Update the signature settings canvas controller so viewport resize events preserve existing canvas image data (matching the reusable signature pad component behavior) instead of clearing strokes during mobile scroll.
   - **Mahasiswa (Dashboard, Template, Ajukan Dokumen, Dokumen Saya):** Ensure quick-action and template grids collapse `3 → 2 → 1`, detail split panes stack at `<= 992px`, search/filter toolbars wrap full-width at `<= 576px`, and modal dialogs (`Unggah Revisi`) respect mobile gutters and vertical scrolling.
   - **Dosen (Beranda, Perlu Tindakan, Minta Surat, Riwayat):** Align existing `600px`/`900px`/`1100px` breakpoints with the shared tiers, make **Minta Surat** key-value rows stack or align cleanly on `<= 576px` instead of forcing `160px` labels beside right-aligned values, and ensure the sticky submit bar adapts at `<= 992px` and `<= 768px`.
   - **Staff TU (Antrean Dokumen, Arsip Surat, Permintaan Dosen, Pengajuan Saya, Pengajuan Masal, Jenis Dokumen, Template Surat, Log Audit):** Collapse all 4-column stat grids (`4 → 2` at `<= 992px`, `2 → 1` at `<= 576px`); stack 2-column detail layouts (`Permintaan Dosen`, `Antrean Detail`, `Pengajuan Saya Detail`, `Pengajuan Masal`, `Jenis Dokumen`) below `<= 992px`/`<= 1024px`; collapse narrow key-value grids (`180px 1fr`, `130px 1fr`, `140px 1fr`, `100px 1fr`) to single-column stacked pairs at `<= 576px`; stack version file strips and route builder pill rows cleanly; and stack sticky bottom decision bars below `<= 768px`.
   - **Master Admin (Beranda, Jurusan/Prodi, Pengguna, Log Audit):** Align `900px`/`720px`/`700px` breakpoints with the shared tiers, ensure filter bars, unit cards, form modals, and action buttons maintain `>= 40px` touch targets and zero overflow down to `360px`.

7. **Touch, Modal, Drawer & PIN Input Safeguards:**
   - Scale 6-digit **PIN** digit boxes fluidly on narrow screens (reducing box width/gap via CSS clamp or `<= 576px` breakpoint) so 6 boxes always fit cleanly inside `320px`–`360px` modal containers.
   - Constrain all modals and slide-over drawers (**Buku Besar Arsip** drawer, **Notifikasi Dosen** drawer, **Ubah Alur**, **Teruskan**, **Tolak**, **Unggah Perbaikan**, **Tanda Tangan Massal**, **Konfirmasi PIN**) to `max-width: calc(100vw - 24px)` (or `100vw` full-sheet drawer on `<= 576px`) and `max-height: calc(100dvh - 24px)` with scrollable bodies and sticky headers/footers.
   - Ensure sticky bottom bars on detail/form pages add matching bottom padding to their page container on mobile so bottom content is never hidden behind the stacked bar.

## Testing Decisions

1. **Test Philosophy (External Behavior & Layout Contracts):**
   - Tests must verify observable layout contracts and rendered DOM/CSS behavior—not brittle implementation details like exact line numbers or pixel-by-pixel styling outside documented Figma tokens.
   - Existing unit test suites must remain green so desktop Figma alignment and structural DOM expectations are never broken.

2. **Existing Seams & Proposed Verification Seams:**
   - **Seam 1 (Existing PHPUnit View & CSS Contract Seam):** Extend the existing unit-test runner (`run-all-unit-tests.php` and role-specific view/CSS contract tests) to assert:
     - Layout stylesheets load the global responsive stylesheet *after* page-specific `$stylesheets`.
     - Unauthenticated guest rendering of **Verifikasi Dokumen** uses the public layout rather than the **Mahasiswa** sidebar layout.
     - Required responsive wrappers (`.table-responsive`, modal/drawer containers, extracted layout classes) and viewport meta tags are present across audited views.
   - **Seam 2 (Existing HTTP Route Smoke Seam):** Run the full HTTP route smoke runner (`smoke-test.php` and dynamic views runner) across all role seeds (**Mahasiswa**, **Dosen**, **Staff TU**, **Master Admin**, and guest) to verify zero server/render regressions (`200`/`302` intact) after structural class extraction.
   - **Seam 3 (New Browser Viewport & Interactive Responsive Audit Seam):** Perform automated or scripted headless-browser viewport checks across representative routes for every role at target widths (`320px`, `360px`, `576px`, `768px`, `992px`, `1200px`, `1440px`) asserting:
     - `document.documentElement.scrollWidth <= window.innerWidth` (zero horizontal page overflow on all pages, including open modals/drawers and tables).
     - Sidebar drawer + backdrop toggle, body scroll lock, and topbar popover containment on `<= 992px`.
     - Signature canvas stroke preservation across simulated viewport height/width resize events.
     - Desktop visual regression check at `1440px` confirming preserved Figma layout proportions.

3. **Prior Art in Codebase:**
   - Sidebar/topbar view rendering assertions (`StaffSidebarAndTopbarTest`).
   - CSS class & view component contract assertions (`StaffDocumentTypeCssAndKeyComponentsTest`, `StaffTemplateVersionsFigmaAlignmentTest`, `StudentTemplateCatalogViewTest`).
   - Multi-role HTTP route verification (`smoke-test.php`, `test-dynamic-views.php`).

## Out of Scope

- Visual redesign of desktop (`> 1200px`) components, color palettes, typography scale, or Figma-matched desktop card proportions where no overflow bug exists.
- Replacing `.table-responsive` horizontal tables with duplicated stacked mobile card DOM across ~20 views.
- Integrating PDF.js or building a custom client-side PDF canvas renderer across preview screens.
- Modifying backend domain logic, database schemas, PL/pgSQL objects, approval routing rules, or authentication/authorization flows (other than selecting the `public` layout for guest **Verifikasi Dokumen** rendering).
- Creating implementation issue tickets after this spec (per explicit user instruction).

## Further Notes

1. **Glossary & ADR Alignment:**
   - All terminology in this spec aligns with [GLOSSARY.md](../../GLOSSARY.md) (**Mahasiswa**, **Dosen**, **Staff TU**, **Staff TU Jurusan**, **Staff TU Program Studi**, **Master Admin**, **Verifikasi Dokumen**, **Tanda Tangan Mandiri**, **Tiket Permintaan Dosen**, **Buku Besar Arsip**, **Log Audit**, **Jenis Dokumen**, **Rute Persetujuan Default**, **Tahapan Persetujuan Dokumen**, **Kredensial Penandatanganan**, **Unit Akademik**, **Notifikasi**).
   - No existing ADRs ([ADR-0001](../../docs/adr/0001-pemisahan-peran-pengguna-dan-penugasan-alur.md) through [ADR-0012](../../docs/adr/0012-migrasi-basis-data-postgresql-dan-plpgsql.md)) are contradicted.
   - Routing unauthenticated guest **Verifikasi Dokumen** access to the public layout aligns directly with the **GLOSSARY.md** definition of **Verifikasi Dokumen** as a *public* verification service. Because this layout-selection change and the standardized 4-tier responsive architecture are easily reversible in view/CSS code, a dedicated new ADR is not required unless desired later.
2. **Inventory of Audited UI Areas:**
   - **Layouts & Shell:** Authenticated layouts (`app`, `staff`, `dosen`, `admin`), `auth`, `public`, `topbar`, `breadcrumb`, `sidebar` variants, `errors` (`403`, `404`), `documents/fallback-preview`.
   - **Shared Components:** `data-table`, `modal`, `modal-tanda-tangan-massal`, `signature-pad`, `pin-input`, `stepper`, `status-tabs`, `file-upload`, `alert`, `empty-state`, `stat-metric-card`, `status-badge`, `dosen-notification-drawer`, `self-sign-*`.
   - **Auth & Public:** Login, Register, **Verifikasi Dokumen**.
   - **Mahasiswa:** Dashboard, Template Catalog & Detail, Submission Create, **Tanda Tangan Mandiri** Index & 3-Step Wizard, **Dokumen Saya** (In Progress, Revision + Reupload Modal, Completed, Self-Signed, Detail), Settings (Signature & PIN).
   - **Dosen:** Dashboard, **Perlu Tindakan** (Tanda Tangan, ACC, Dari Mahasiswa, Detail + Signature Preview), **Minta Surat** (Index, Create, Detail), Riwayat, **Tanda Tangan Mandiri** (Index & Wizard), Pengaturan (Tanda Tangan & PIN).
   - **Staff TU:** Beranda, Antrean Dokumen (Index & Detail + Checklist & Route Modals), Pengajuan Saya (Dalam Proses, Perlu Revisi, Selesai, Ditarik, Detail), Ajukan Dokumen, Pengajuan Masal (Index & Result), **Buku Besar Arsip** (Index & Slide-over Drawer), **Tiket Permintaan Dosen** (Index & Detail), Template Surat (Index, History Modal, Versions), **Jenis Dokumen** (Index, Create, Edit, Route Builder, Rules Card), **Log Audit** (4 Tabs).
   - **Master Admin:** Beranda, Jurusan & Prodi, Program Studi, Pengguna (Unit Picker, Mahasiswa, Dosen, Staff TU), **Log Audit**.
