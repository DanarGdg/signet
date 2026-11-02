# 📋 Project Plan — SIGNET (Sistem Tanda Tangan Elektronik &amp; Watermark)

## PHP Native MVC Starter Project

---

## 1. Ringkasan Analisis

### 1.1 Dari SRS (termasuk Appendix C — Revisi 1.1)
Sistem tanda tangan elektronik untuk dokumen akademik internal kampus dengan **4 role utama**:
- **Mahasiswa** — Pengajuan dokumen, pelacakan status, tanda tangan mandiri
- **Staff TU** — Pengelola inti proses, pemeriksaan berkas, routing, template, arsip
- **Verifikator** (KPS, Sekjur, Kajur) — Verifikasi berjenjang 1–4 jenjang
- **Penandatangan** (Dosen, Kajur) — Tanda tangan digital satuan &amp; bulk signing

### 1.2 Dari Figma (Role Mahasiswa — Selesai)
Desain menggunakan layout **sidebar + topbar + content area** dengan design tokens:

| Token | Nilai |
|-------|-------|
| **PRIMARY** | `#0C7D9E` (teal) |
| **BG-CONTENT** | `#F5F6FA` (light gray) |
| **WHITE** | `#FFFFFF` |
| **STROKE** | `#DDE3EC` |
| **Font** | DM Sans (400, 500, 600) |
| **Border Radius** | 4px (card), 8px (button) |
| **Shadow Card** | `0px 1px 2px rgba(0,0,0,0.25)` |
| **Sidebar Width** | 266px |

**Halaman Mahasiswa yang teridentifikasi di Figma:**
1. Landing Page (publik)
2. Login / Register
3. Beranda (Dashboard) — 2 state: sudah/belum atur PIN &amp; TTD
4. Template Dokumen — Grid 3 kolom, kartu template, search/filter
5. Detail Template Dokumen
6. Ajukan Dokumen — 4 variasi: routing, langsung ke dosen, dokumen lomba, penanda tidak lengkap
7. Tanda Tangan Sendiri — 4 tahap wizard + modal konfirmasi PIN
8. Verifikasi Dokumen — 6 variasi: QR scan, unggah PDF, valid/tidak valid, tipe dosen, tipe TTD sendiri
9. Dokumen Saya &gt; Dalam Proses — 3 state: kosong, list, detail
10. Dokumen Saya &gt; Perlu Revisi
11. Dokumen Saya &gt; Selesai
12. Dokumen Saya &gt; Ditandatangani Sendiri
13. Pengaturan &gt; Tanda Tangan Saya — 3 tab: gambar langsung, unggah, belum membuat
14. Pengaturan &gt; Keamanan PIN

---

## 2. Arsitektur Project

### 2.1 Stack Teknologi

| Komponen | Teknologi |
|----------|-----------|
| Backend | PHP 8.x Native (MVC Pattern) |
| Database | MySQL (phpMyAdmin / Laragon) |
| Frontend | HTML5, CSS3 (Vanilla), JavaScript (Vanilla) |
| Font | Google Fonts — DM Sans |
| Server | Apache (Laragon built-in) |

### 2.2 Struktur Direktori

```
signet/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── DocumentController.php
│   │   ├── TemplateController.php
│   │   ├── SubmissionController.php
│   │   ├── SelfSignController.php
│   │   ├── VerificationController.php
│   │   ├── SettingsController.php
│   │   └── MyDocumentController.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── AcademicUnit.php
│   │   ├── DocumentType.php
│   │   ├── DocumentTemplate.php
│   │   ├── Document.php
│   │   ├── DocumentVersion.php
│   │   ├── Submission.php
│   │   ├── VerificationStep.php
│   │   ├── Signature.php
│   │   ├── ApprovalRoute.php
│   │   ├── AuditLog.php
│   │   └── LetterNumber.php
│   ├── Views/
│   │   ├── layouts/
│   │   │   ├── app.php              (layout utama: sidebar + topbar + content)
│   │   │   ├── auth.php             (layout login/register)
│   │   │   └── public.php           (layout halaman publik)
│   │   ├── components/
│   │   │   ├── sidebar.php
│   │   │   ├── topbar.php
│   │   │   ├── breadcrumb.php
│   │   │   ├── card.php
│   │   │   ├── table.php
│   │   │   ├── modal.php
│   │   │   ├── alert.php
│   │   │   ├── status-badge.php
│   │   │   ├── pagination.php
│   │   │   ├── file-upload.php
│   │   │   ├── stepper.php
│   │   │   ├── signature-pad.php
│   │   │   ├── pin-input.php
│   │   │   ├── search-filter.php
│   │   │   └── empty-state.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── register.php
│   │   ├── dashboard/
│   │   │   └── index.php
│   │   ├── templates/
│   │   │   ├── index.php
│   │   │   └── detail.php
│   │   ├── submissions/
│   │   │   ├── create.php           (formulir ajukan dokumen)
│   │   │   └── success.php
│   │   ├── self-sign/
│   │   │   └── index.php            (wizard 4 tahap)
│   │   ├── verification/
│   │   │   └── index.php
│   │   ├── my-documents/
│   │   │   ├── in-progress.php
│   │   │   ├── revision.php
│   │   │   ├── completed.php
│   │   │   ├── self-signed.php
│   │   │   └── detail.php
│   │   ├── settings/
│   │   │   ├── signature.php
│   │   │   └── pin.php
│   │   ├── public/
│   │   │   ├── landing.php
│   │   │   └── verify.php           (QR Code verification page)
│   │   └── errors/
│   │       ├── 404.php
│   │       └── 500.php
│   └── Helpers/
│       ├── Session.php
│       ├── Validator.php
│       ├── Flash.php
│       └── FileUpload.php
├── config/
│   ├── database.php
│   ├── app.php
│   └── routes.php
├── core/
│   ├── App.php                      (front controller / router)
│   ├── Controller.php               (base controller)
│   ├── Model.php                    (base model dengan PDO)
│   ├── Database.php                 (koneksi DB singleton)
│   ├── Router.php                   (URL routing)
│   ├── Request.php
│   ├── Response.php
│   └── Middleware.php               (auth, role guard)
├── public/
│   ├── index.php                    (entry point)
│   ├── .htaccess                    (URL rewriting)
│   ├── css/
│   │   ├── style.css                (design system global)
│   │   ├── components.css           (komponen reusable)
│   │   ├── auth.css
│   │   ├── dashboard.css
│   │   ├── sidebar.css
│   │   └── responsive.css
│   ├── js/
│   │   ├── app.js                   (utility global)
│   │   ├── sidebar.js
│   │   ├── file-upload.js
│   │   ├── signature-pad.js
│   │   ├── pin-input.js
│   │   └── modal.js
│   └── assets/
│       ├── images/
│       │   └── logo.png
│       └── fonts/
├── database/
│   ├── schema.sql                   (DDL lengkap)
│   └── seeds.sql                    (data dummy)
├── storage/
│   ├── uploads/                     (dokumen unggahan)
│   ├── signed/                      (PDF final yang ditandatangani)
│   └── templates/                   (file template dokumen)
└── .htaccess                        (redirect ke public/)
```

---

## 3. Skema Database MySQL

### 3.1 Tabel Inti (13 Tabel)

```sql
-- 1. Unit Akademik (Jurusan/Prodi)
CREATE TABLE academic_units (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL UNIQUE,
    type ENUM('jurusan', 'prodi') NOT NULL,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES academic_units(id)
);

-- 2. Users (semua role)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('mahasiswa','staff_tu','verifikator','penandatangan') NOT NULL,
    nim_nip VARCHAR(30) UNIQUE,
    academic_unit_id INT NOT NULL,
    phone VARCHAR(20) NULL,
    signature_image TEXT NULL,
    pin_hash VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
);

-- 3. Jenis Dokumen
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    code VARCHAR(30) NOT NULL UNIQUE,
    category ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri') NOT NULL,
    academic_unit_id INT NOT NULL,
    requires_letter_number TINYINT(1) DEFAULT 0,
    description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
);

-- 4. Template Dokumen
CREATE TABLE document_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL,
    academic_unit_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    file_path VARCHAR(500) NOT NULL,
    version INT DEFAULT 1,
    uploaded_by INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- 5. Approval Routes (routing per jenis dokumen)
CREATE TABLE approval_routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_type_id INT NOT NULL,
    step_order INT NOT NULL,
    role_type ENUM('staff_tu','verifikator','penandatangan') NOT NULL,
    assigned_user_id INT NULL,
    step_label VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    FOREIGN KEY (assigned_user_id) REFERENCES users(id)
);

-- 6. Staff TU Assignment (pemetaan Staff TU ke unit dan layanan)
CREATE TABLE staff_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    academic_unit_id INT NOT NULL,
    service_category VARCHAR(100) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id)
);

-- 7. Documents (pengajuan dokumen)
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_code VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(255) NOT NULL,
    document_type_id INT NOT NULL,
    submitted_by INT NOT NULL,
    assigned_staff_id INT NULL,
    target_signer_id INT NULL,
    route_type ENUM('pejabat','langsung_dosen','tanda_tangan_mandiri') NOT NULL,
    status ENUM(
        'draft','submitted','checking_staff','in_verification',
        'waiting_signature','signed','rejected','revision_needed'
    ) NOT NULL DEFAULT 'draft',
    current_step INT DEFAULT 0,
    letter_number VARCHAR(100) NULL,
    rejection_reason TEXT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    FOREIGN KEY (submitted_by) REFERENCES users(id),
    FOREIGN KEY (assigned_staff_id) REFERENCES users(id),
    FOREIGN KEY (target_signer_id) REFERENCES users(id)
);

-- 8. Document Versions (histori versi file)
CREATE TABLE document_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    version_number INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    uploaded_by INT NOT NULL,
    change_notes TEXT NULL,
    is_final TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id),
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

-- 9. Verification Steps (catatan verifikasi berjenjang)
CREATE TABLE verification_steps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    step_order INT NOT NULL,
    verifier_id INT NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT NULL,
    verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id),
    FOREIGN KEY (verifier_id) REFERENCES users(id)
);

-- 10. Signatures (catatan tanda tangan pada dokumen)
CREATE TABLE signatures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    signer_id INT NOT NULL,
    signature_type ENUM('digital','self_sign') NOT NULL,
    signed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45) NULL,
    FOREIGN KEY (document_id) REFERENCES documents(id),
    FOREIGN KEY (signer_id) REFERENCES users(id)
);

-- 11. Audit Logs
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    document_id INT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (document_id) REFERENCES documents(id)
);

-- 12. Letter Numbers (penomoran surat)
CREATE TABLE letter_numbers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NULL,
    academic_unit_id INT NOT NULL,
    number_format VARCHAR(100) NOT NULL,
    sequence_number INT NOT NULL,
    year INT NOT NULL,
    allocated_by INT NOT NULL,
    allocated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id),
    FOREIGN KEY (academic_unit_id) REFERENCES academic_units(id),
    FOREIGN KEY (allocated_by) REFERENCES users(id),
    UNIQUE KEY unique_number_per_unit (academic_unit_id, sequence_number, year)
);

-- 13. Notifications
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    document_id INT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (document_id) REFERENCES documents(id)
);
```

---

## 4. Tahapan Eksekusi

### Fase 1 — Foundation (Core MVC Framework + Auth + Layout)

> [!IMPORTANT]
> Fase ini membangun seluruh fondasi yang akan digunakan semua halaman.

| # | Task | File yang dibuat |
|---|------|-----------------|
| 1.1 | Setup entry point, `.htaccess`, autoloader | `public/index.php`, `.htaccess`, `public/.htaccess` |
| 1.2 | Core MVC: Router, Controller, Model, Database, Request, Response, Middleware | `core/*.php` |
| 1.3 | Config: database, app, routes | `config/*.php` |
| 1.4 | Design System CSS sesuai Figma tokens | `public/css/style.css` |
| 1.5 | Layout: `app.php` (sidebar+topbar+content), `auth.php`, `public.php` | `app/Views/layouts/*.php` |
| 1.6 | Components: sidebar, topbar, breadcrumb, alert, modal | `app/Views/components/*.php` |
| 1.7 | Auth: Login dan Register (Model User, Controller, Views) | `app/Controllers/AuthController.php`, `app/Models/User.php`, `app/Views/auth/*.php` |
| 1.8 | Session dan Middleware (role guard) | `app/Helpers/Session.php`, `core/Middleware.php` |
| 1.9 | Database schema.sql + seeds.sql | `database/*.sql` |

### Fase 2 — Mahasiswa: Dashboard dan Template Dokumen

| # | Task | File yang dibuat |
|---|------|-----------------|
| 2.1 | Dashboard Mahasiswa (2 state: sudah/belum atur PIN dan TTD) | `app/Views/dashboard/index.php`, `app/Controllers/DashboardController.php` |
| 2.2 | Stat cards component (Dalam Proses, Perlu Revisi, Selesai) | `app/Views/components/stat-card.php` |
| 2.3 | Aktivitas terbaru (tabel pada dashboard) | Integrated in dashboard view |
| 2.4 | Template Dokumen — List (grid 3 kolom dengan search dan filter) | `app/Views/templates/index.php`, `app/Controllers/TemplateController.php`, `app/Models/DocumentTemplate.php` |
| 2.5 | Template Dokumen — Detail + unduh | `app/Views/templates/detail.php` |

### Fase 3 — Mahasiswa: Pengajuan Dokumen

| # | Task | File yang dibuat |
|---|------|-----------------|
| 3.1 | Model Document, DocumentType, Submission | `app/Models/Document.php`, `app/Models/DocumentType.php`, `app/Models/Submission.php` |
| 3.2 | Formulir Ajukan Dokumen (pilih jenis, jalur, upload PDF, pilih dosen) | `app/Views/submissions/create.php`, `app/Controllers/SubmissionController.php` |
| 3.3 | File upload component (drag-and-drop, validasi PDF max 10MB) | `app/Views/components/file-upload.php`, `public/js/file-upload.js`, `app/Helpers/FileUpload.php` |
| 3.4 | Routing logic: pejabat (ke Staff TU) vs langsung ke dosen (filter dosen per unit) | Logic in `SubmissionController.php` |
| 3.5 | Success page + notifikasi | `app/Views/submissions/success.php` |

### Fase 4 — Mahasiswa: Dokumen Saya

| # | Task | File yang dibuat |
|---|------|-----------------|
| 4.1 | Dalam Proses — list, empty state, detail dengan stepper | `app/Views/my-documents/in-progress.php`, `app/Controllers/MyDocumentController.php` |
| 4.2 | Stepper component (multi-level status tracker) | `app/Views/components/stepper.php` |
| 4.3 | Perlu Revisi — list dengan alasan penolakan | `app/Views/my-documents/revision.php` |
| 4.4 | Selesai — list + unduh dokumen final | `app/Views/my-documents/completed.php` |
| 4.5 | Ditandatangani Sendiri — list | `app/Views/my-documents/self-signed.php` |
| 4.6 | Detail Dokumen (timeline, PDF preview, metadata) | `app/Views/my-documents/detail.php` |

### Fase 5 — Mahasiswa: Tanda Tangan Mandiri

| # | Task | File yang dibuat |
|---|------|-----------------|
| 5.1 | Wizard 4 tahap: pilih dokumen, atur posisi, preview, konfirmasi PIN | `app/Views/self-sign/index.php`, `app/Controllers/SelfSignController.php` |
| 5.2 | Signature pad component (canvas drawing) | `app/Views/components/signature-pad.php`, `public/js/signature-pad.js` |
| 5.3 | PIN input component (6 digit, masked) | `app/Views/components/pin-input.php`, `public/js/pin-input.js` |
| 5.4 | Modal konfirmasi tanda tangan | `public/js/modal.js` |

### Fase 6 — Mahasiswa: Verifikasi Dokumen dan Pengaturan

| # | Task | File yang dibuat |
|---|------|-----------------|
| 6.1 | Verifikasi Dokumen — input QR / unggah PDF, hasil valid / tidak valid | `app/Views/verification/index.php`, `app/Controllers/VerificationController.php` |
| 6.2 | Pengaturan Tanda Tangan Saya — 3 tab: gambar, unggah, belum membuat | `app/Views/settings/signature.php`, `app/Controllers/SettingsController.php` |
| 6.3 | Pengaturan Keamanan PIN — atur / ubah PIN | `app/Views/settings/pin.php` |

### Fase 7 — Halaman Publik

| # | Task | File yang dibuat |
|---|------|-----------------|
| 7.1 | Landing Page (publik, tanpa login) | `app/Views/public/landing.php` |
| 7.2 | Halaman Verifikasi QR (publik, menampilkan status + riwayat verifikator) | `app/Views/public/verify.php` |
| 7.3 | Error pages (404, 500) | `app/Views/errors/*.php` |

### Fase 8 — Placeholder untuk Role Lain (Struktur Saja)

> [!NOTE]
> Desain Figma untuk role Staff TU, Verifikator, dan Penandatangan belum selesai. Fase ini hanya membuat **placeholder controller dan view kosong** agar routing dan navigasi role sudah siap.

| # | Task |
|---|------|
| 8.1 | StaffTU dashboard placeholder |
| 8.2 | Verifikator dashboard placeholder |
| 8.3 | Penandatangan dashboard placeholder |

---

## 5. Design System — Pemetaan Figma ke CSS

```css
/* === Design Tokens dari Figma === */
:root {
    /* Colors */
    --primary:        #0C7D9E;
    --primary-dark:   #064559;
    --primary-light:  #E6F4F8;
    --primary-hover:  #0A6B88;
    --bg-content:     #F5F6FA;
    --white:          #FFFFFF;
    --stroke:         #DDE3EC;
    --text-primary:   #0B1F3A;
    --text-secondary: #5B6B82;
    --text-muted:     #8A95A5;
    --success:        #22C55E;
    --warning:        #FFCC00;
    --danger:         #EF4444;
    --info-bg:        #F0F9FC;
    --info-border:    #0C7D9E;

    /* Typography — DM Sans */
    --font-family:    'DM Sans', sans-serif;
    --font-size-xs:   12px;
    --font-size-sm:   14px;
    --font-size-base: 16px;
    --font-size-lg:   18px;
    --font-size-xl:   24px;
    --font-size-2xl:  32px;

    /* Spacing */
    --space-xs:  4px;
    --space-sm:  8px;
    --space-md:  12px;
    --space-lg:  16px;
    --space-xl:  24px;
    --space-2xl: 32px;
    --space-3xl: 36px;

    /* Layout */
    --sidebar-width: 266px;
    --topbar-height: 74px;

    /* Borders and Radius */
    --radius-sm: 4px;
    --radius-md: 8px;

    /* Shadows */
    --shadow-card:  0px 1px 2px rgba(0,0,0,0.25);
    --shadow-light: 0px 1px 2px rgba(0,0,0,0.04);
    --shadow-btn:   0px 1px 2px rgba(0,0,0,0.05);
}
```

### Sidebar (dari Figma)
- Background: `--primary` (`#0C7D9E`)
- Width: `266px`, full height
- Logo area: padding `8px 32px`, tinggi `93px`, border-bottom `rgba(255,255,255,0.2)`
- Menu items: padding `12px`, gap `12px`, border-radius `4px`
- Active item: background `rgba(255,255,255,0.18)`, left border `4px solid #FFCC00`
- Expandable menus: "Dokumen Saya" dan "Pengaturan" dengan child items
- Footer area: user info + logout, background `rgba(0,0,0,0.1)`

### Topbar (dari Figma)
- Background: `--white`, border-bottom: `--stroke`
- Padding: `16px 36px`
- Content: breadcrumb (kiri) + notification bell + user avatar (kanan)

### Content Area
- Background: `--bg-content`
- Padding: `32px`
- Gap antar section: `24px`

---

## 6. Routing Plan

```php
// === Publik ===
GET  /                          -> LandingPage
GET  /login                     -> AuthController@loginForm
POST /login                     -> AuthController@login
GET  /register                  -> AuthController@registerForm
POST /register                  -> AuthController@register
POST /logout                    -> AuthController@logout
GET  /verify/{code}             -> VerificationController@publicVerify

// === Mahasiswa (middleware: auth + role:mahasiswa) ===
GET  /dashboard                 -> DashboardController@index
GET  /templates                 -> TemplateController@index
GET  /templates/{id}            -> TemplateController@detail
GET  /submissions/create        -> SubmissionController@create
POST /submissions/store         -> SubmissionController@store
GET  /self-sign                 -> SelfSignController@index
POST /self-sign/process         -> SelfSignController@process
GET  /verification              -> VerificationController@index
POST /verification/check        -> VerificationController@check
GET  /my-documents/in-progress  -> MyDocumentController@inProgress
GET  /my-documents/revision     -> MyDocumentController@revision
GET  /my-documents/completed    -> MyDocumentController@completed
GET  /my-documents/self-signed  -> MyDocumentController@selfSigned
GET  /my-documents/{id}         -> MyDocumentController@detail
GET  /settings/signature        -> SettingsController@signature
POST /settings/signature/save   -> SettingsController@saveSignature
GET  /settings/pin              -> SettingsController@pin
POST /settings/pin/save         -> SettingsController@savePin

// === Staff TU (placeholder) ===
GET  /staff/dashboard           -> StaffDashboardController@index

// === Verifikator (placeholder) ===
GET  /verifier/dashboard        -> VerifierDashboardController@index

// === Penandatangan (placeholder) ===
GET  /signer/dashboard          -> SignerDashboardController@index
```

---

## 7. Komponen Reusable (View Components)

Sesuai pola Figma, berikut komponen yang akan dibuat sebagai file PHP terpisah dan di-include di views:

| Komponen | File | Kegunaan |
|----------|------|----------|
| Sidebar | `sidebar.php` | Navigasi samping kiri, expandable menu, role-aware |
| Topbar | `topbar.php` | Breadcrumb + notifikasi + user info |
| Breadcrumb | `breadcrumb.php` | "Home / Template Dokumen" |
| Card | `card.php` | Kartu dengan shadow, border, padding |
| Stat Card | `stat-card.php` | Kartu statistik pada dashboard |
| Table | `table.php` | Tabel data dengan header/body |
| Modal | `modal.php` | Dialog popup centered overlay |
| Alert | `alert.php` | Info banner (background #E6F4F8, border #CDE9F1) |
| Status Badge | `status-badge.php` | Label status (Dalam Proses, Selesai, Ditolak) |
| Pagination | `pagination.php` | "Menampilkan 6 dari 14" + tombol "Lihat Semua" |
| File Upload | `file-upload.php` | Drag-and-drop area + validasi |
| Stepper | `stepper.php` | Multi-level status tracker |
| Signature Pad | `signature-pad.php` | Canvas untuk menggambar TTD |
| PIN Input | `pin-input.php` | 6 digit PIN masked input |
| Search dan Filter | `search-filter.php` | Input cari + dropdown filter |
| Empty State | `empty-state.php` | Ilustrasi + pesan ketika data kosong |

---

## 8. Catatan Penting

> [!WARNING]
> **Hal yang belum final** (sesuai SRS Appendix C.15):
> - Struktur unit akademik (jurusan vs prodi vs keduanya)
> - Metode tanda tangan mandiri mahasiswa (gambar TTD vs sertifikat)
> - Format penomoran surat dan scope urutan nomor
> - Urutan formulir akademik (berurutan vs paralel)
> - Batas pengeditan dokumen oleh Staff TU

> [!NOTE]
> **Batasan starter project ini:**
> - Fokus pada **role Mahasiswa** karena desain Figma-nya sudah selesai
> - Role Staff TU, Verifikator, Penandatangan dibuat **placeholder** saja
> - Fitur PDF processing, digital signature, watermark, QR Code **belum diimplementasikan** (memerlukan library khusus)
> - Email notification **belum diimplementasikan**
> - Starter ini menyediakan **fondasi arsitektur + UI + routing + database** yang siap dikembangkan

---

## 9. Checklist Deliverable

- [ ] Core MVC framework (Router, Controller, Model, Database)
- [ ] Database schema MySQL lengkap + seed data
- [ ] Design system CSS sesuai Figma tokens
- [ ] Auth (Login dan Register) dengan session
- [ ] Layout app (sidebar + topbar + content)
- [ ] Semua komponen reusable
- [ ] Dashboard Mahasiswa
- [ ] Template Dokumen (list + detail)
- [ ] Ajukan Dokumen (formulir + upload)
- [ ] Tanda Tangan Mandiri (wizard)
- [ ] Verifikasi Dokumen
- [ ] Dokumen Saya (4 sub-halaman + detail)
- [ ] Pengaturan (TTD + PIN)
- [ ] Landing Page publik
- [ ] Halaman verifikasi QR publik
- [ ] Placeholder dashboard untuk 3 role lainnya
