# Master Admin and Unit Document Routing Implementation Plan

> Database setup was later consolidated. Fresh installs use only `database/schema.sql` and `database/seeds.sql`; the migration and fixture SQL referenced in this historical plan have been retired.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Complete unit-scoped initial document review and deliver usable, role-specific Master Admin user-management pages without category selectors.

**Architecture:** Represent the first review destination explicitly on `document_types.review_scope` (`prodi`, `jurusan`, `dosen`) rather than inferring it from display labels. Resolve the student's Prodi and parent Jurusan once at submission time, use the scope consistently for type visibility, notification, queue/dashboard scoping, and document-detail authorization. Replace the broken generic Pengguna screen with dedicated, server-rendered Mahasiswa, Dosen, and Staff TU pages backed by transaction-safe profile CRUD.

**Tech Stack:** PHP 8 strict types, custom Core Router/Controller/Model, PDO/MySQL, server-rendered PHP views, vanilla JavaScript, existing SIGNET components and CSS conventions.

**Spec:** User request dated 2026-11-17; `.scratch/master-admin-integration/spec.md`; `GLOSSARY.md`; ADR 0001, ADR 0002, ADR 0003, ADR 0008, ADR 0009.

## Global Constraints

- Keep work on the integrated Master Admin base currently checked out on `main`; do not reset, force-push, delete data, or overwrite correct prior changes.
- Respect ADR 0001: only `mahasiswa`, `dosen`, `staff_tu`, and `master_admin` are authentication roles; verifikator/penandatangan are functional document-step assignments.
- Respect ADR 0009: do not recreate eliminated `staff_assignments`; authoritative Staff TU mapping is `staff.academic_unit_id`, `staff.service_category`, and `academic_units.parent_id`/`admin_user_id`.
- Database changes must be idempotent and only in `database/master_admin.sql`; additional test seed data only in `database/seeds_master_admin.sql`; do not edit `database/schema.sql` or `database/seeds.sql`.
- Use `layouts/admin.php`, `Core\Controller`, `Core\Router`, `e()`, `base_url()`, `csrf_field()`, `AuditLog::log()`, server-side validation, and a single PDO transaction for user/profile writes.
- Use `#0C7D9E`, 4px radius, existing reusable components, `.modal-signet-*` modal styles, 40x40 icon table actions with tooltips, and separate `public/css/admin-*.css` / `public/js/admin-*.js` files.
- Direct-to-Dosen document types bypass Staff TU completely; a Jurusan document type is visible to students of every child Prodi; a Prodi type is visible only to students of that Prodi.
- No SQL against `db_signet` for destructive/integration validation; run the new SQL twice against a disposable temporary database.

## Review Focus

- A forged POST containing a document type from another Jurusan/Prodi must be rejected server-side; test in Task 2.
- A Staff TU who guesses a document ID outside their review scope must receive 404/denied for detail, API detail, preview, and download; test in Task 3.
- A `langsung_dosen` type with no chosen active lecturer must not create a document or pending step; test in Task 2.
- Duplicate NIM, NIP, email, NIDN, and a profile-insert failure must leave no orphan `users` row; test in Task 4.
- Re-running each SQL file, including with the added Jurusan test data already present, must not error or duplicate rows; test in Task 1 and Task 6.

---

## Planned File Structure

- `database/master_admin.sql`: idempotent schema/data migration for `review_scope`, indexes, and existing production-safe Master Admin adjustments.
- `database/seeds_master_admin.sql`: idempotent routing test seed for a second Jurusan, its Prodi, matching Staff TU accounts, and students in distinct Prodi.
- `app/Models/DocumentType.php`: authoritative scope-aware type availability and type ownership helpers.
- `app/Services/DocumentWorkflow.php`: central first-review recipient resolution and notifications; no label-based routing or global staff fallback.
- `app/Models/Document.php`: reusable scope predicates/authorization for Staff TU queues, counters, dashboard, and direct document checks.
- `app/Controllers/Mahasiswa/SubmissionController.php`: validated, scoped student submission and direct-Dosen selection.
- `app/Controllers/Staff/DocumentQueueController.php`: enforce scope for every document endpoint.
- `app/Controllers/Staff/DocumentTypeController.php` and `app/Views/staff/document-types/{create,edit}.php`: explicit review-scope form field and Jurusan-only ownership checks.
- `app/Controllers/Admin/AdminController.php` and `app/Models/User.php`: role-specific route/context preservation, full profile mutations, reset password, transaction-safe persistence.
- `app/Views/admin/pengguna-{mahasiswa,dosen,staff}.php`: dedicated category-free pages; the legacy `pengguna.php` becomes unused or a redirect-only compatibility view.
- `app/Views/components/sidebar-admin.php`, `config/routes.php`, `public/css/admin-pengguna.css`, `public/js/admin-pengguna.js`: navigation, REST-style paths, modal behavior, and isolated styling.
- `tests/Unit/*` and/or a focused `bin/test-master-admin-routing.php`: reproducible behavioral coverage using the repository's existing PDO-based test runner style.

### Task 1: Establish idempotent routing schema and test fixtures

**Files:**
- Create: `database/master_admin.sql`
- Create: `database/seeds_master_admin.sql`
- Create: `bin/test-master-admin-routing.php`
- Test: disposable MySQL database created from the existing schema/seeds plus these two files

**Interfaces:**
- Produces: `document_types.review_scope ENUM('prodi','jurusan','dosen') NOT NULL DEFAULT 'prodi'` (or an equivalent CHECK-safe VARCHAR if target MySQL cannot safely alter ENUM), with documented mapping from existing category/routes.
- Produces: deterministic fixture identifiers for one non-JTIK Jurusan, two child Prodi, one Jurusan Staff TU, one Staff TU per Prodi, and a Mahasiswa per tested Prodi.

- [x] **Step 1: Write the disposable-database SQL test harness**

Create `bin/test-master-admin-routing.php` that reads connection settings from environment variables, creates a caller-named temporary database, imports baseline schema/seeds, applies `master_admin.sql` and `seeds_master_admin.sql` twice, and asserts `review_scope` plus all fixture identities exist exactly once.

- [x] **Step 2: Run the harness before implementing new SQL**

Run: `php bin/test-master-admin-routing.php`

Expected: FAIL because `database/master_admin.sql` and `database/seeds_master_admin.sql` do not exist.

- [x] **Step 3: Implement idempotent migration and seed files**

In `database/master_admin.sql`, use `information_schema`-guarded SQL / prepared dynamic SQL where MySQL lacks `ADD COLUMN IF NOT EXISTS`; never include `DROP`. Add `review_scope`, a lookup index appropriate to active unit/scope queries, and backfill scope from current direct-Dosen category and existing Staff TU route semantics. In `database/seeds_master_admin.sql`, use stable natural keys and `INSERT ... SELECT ... WHERE NOT EXISTS` / `ON DUPLICATE KEY UPDATE`; do not disable foreign-key checks and do not mutate baseline seed rows unexpectedly.

- [x] **Step 4: Run the SQL harness twice-equivalent verification**

Run: `php bin/test-master-admin-routing.php`

Expected: PASS; both application rounds complete without SQL errors and all fixture rows occur once.

- [x] **Step 5: Commit the isolated SQL foundation**

```powershell
git add database/master_admin.sql database/seeds_master_admin.sql bin/test-master-admin-routing.php
git commit -m "feat: add idempotent unit review routing schema"
```

### Task 2: Make document-type scope and student submission authoritative

**Files:**
- Modify: `app/Models/DocumentType.php`
- Modify: `app/Controllers/Mahasiswa/SubmissionController.php`
- Modify: `app/Controllers/Staff/DocumentTypeController.php`
- Modify: `app/Views/staff/document-types/create.php`
- Modify: `app/Views/staff/document-types/edit.php`
- Test: `tests/Unit/DocumentWorkflowTest.php` or new focused test methods invoked by `bin/test-master-admin-routing.php`

**Interfaces:**
- Consumes: `document_types.review_scope` from Task 1.
- Produces: `DocumentType::getActiveTypesForStudent(int $prodiId): array` and `DocumentType::findActiveTypeForStudent(int $typeId, int $prodiId): ?array`.
- Produces: document-type create/update data with `review_scope` validated as `prodi|jurusan|dosen`.

- [x] **Step 1: Write failing type-visibility and forged-submission tests**

Add tests asserting a Prodi-scoped type is visible only to its exact Prodi; a Jurusan-scoped type is visible to all child Prodi; and a Student POST attempting an inactive or foreign-unit type is rejected before file/workflow creation.

- [x] **Step 2: Run the focused tests to verify failure**

Run: `php bin/test-master-admin-routing.php`

Expected: FAIL because the model currently accepts `academic_unit_id = 1` and the controller does not validate the selected type against Student scope.

- [x] **Step 3: Implement type ownership/visibility and explicit form persistence**

Implement parent-Jurusan resolution using `academic_units.parent_id`; remove hard-coded unit ID assumptions; filter DocumentTypeController list/edit/update/toggle/delete to the logged-in Admin Jurusan's owned unit. Persist `review_scope` from the Staff TU form, hide/disable Staff TU examiner selection when scope is `dosen`, and map direct-Dosen types to `dosen` scope.

- [x] **Step 4: Correct Student submission validation**

Load the selected type before validating `target_signer_id`; validate it is active and visible for the logged-in student's Prodi; for `review_scope=dosen` require an active Dosen target valid for the permitted unit; remove numeric fallback document-type IDs. Preserve direct routing with no Staff TU notification or first-review step.

- [x] **Step 5: Run scope and existing workflow tests**

Run: `php bin/test-master-admin-routing.php; php bin/test-workflow.php`

Expected: scope tests PASS; existing workflow tests PASS or documented pre-existing failures only.

- [x] **Step 6: Commit document-type/submission scope**

```powershell
git add app/Models/DocumentType.php app/Controllers/Mahasiswa/SubmissionController.php app/Controllers/Staff/DocumentTypeController.php app/Views/staff/document-types
git commit -m "feat: scope document types by reviewing unit"
```

### Task 3: Route and authorize Staff TU document reviews by resolved scope

**Files:**
- Modify: `app/Services/DocumentWorkflow.php`
- Modify: `app/Models/Document.php`
- Modify: `app/Controllers/Staff/DocumentQueueController.php`
- Modify: `app/Models/StaffSubmission.php`
- Test: `tests/Unit/StaffDashboardTest.php`, `tests/Unit/DocumentWorkflowTest.php`, and `bin/test-master-admin-routing.php`

**Interfaces:**
- Consumes: `DocumentType.review_scope` and Staff/Prodi/Jurusan fixture identities.
- Produces: a single reusable predicate/helper such as `Document::staffCanAccessDocument(int $documentId, int $staffUserId): bool` plus scoped queue/count/dashboard query methods.
- Produces: `DocumentWorkflow` recipient resolution that returns only active Staff TU in the exact Prodi or exact parent Jurusan.

- [x] **Step 1: Write failing isolation and authorization tests**

Add fixture-based tests proving: TI-Prodi review notifies/appears only for TI Staff TU; Jurusan review for either child Prodi notifies/appears only for that Jurusan's Staff TU; direct-Dosen review appears for no Staff TU; and a Staff TU from another Jurusan cannot access a guessed document ID.

- [x] **Step 2: Run focused routing tests to verify failure**

Run: `php bin/test-master-admin-routing.php`

Expected: FAIL because scope is currently inferred from `role_label`, queue access checks only list results, and notification fallbacks can cross unit boundaries.

- [x] **Step 3: Implement central recipient and access resolution**

Make `DocumentWorkflow` use the persisted scope and the Student's actual Prodi/parent Jurusan. Select only `users.role='staff_tu' AND is_active=1` with exact `staff.academic_unit_id` and matching service category where necessary. Do not use `SELECT ... LIMIT` global fallback, `service_category='jurusan'`, or label text inference. Do not add legacy `documents.staff_id`; normalized unit-scoped review remains represented by type scope and Staff TU unit assignment.

- [x] **Step 4: Reuse the same scope rule everywhere**

Refactor `Document` queue, counts, Staff TU dashboard, and oldest-queue methods to one parameterized scope predicate. In `DocumentQueueController`, enforce authorization before `detail`, `apiDetail`, `preview`, download, and every mutation endpoint using the new helper; return/redirect with an access-denied response rather than exposing metadata/PDF.

- [x] **Step 5: Route revised documents through the same resolver**

Replace the revision-time global three-staff notification query with the central recipient resolver. Preserve existing notification/audit transaction behavior.

- [x] **Step 6: Run routing and regression suites**

Run: `php bin/test-master-admin-routing.php; php bin/test-workflow.php`

Expected: PASS; isolation assertions show no foreign queue row or notification.

- [x] **Step 7: Commit Staff TU routing**

```powershell
git add app/Services/DocumentWorkflow.php app/Models/Document.php app/Controllers/Staff/DocumentQueueController.php app/Models/StaffSubmission.php tests/Unit bin/test-master-admin-routing.php
git commit -m "fix: isolate staff document reviews by unit"
```

### Task 4: Provide atomic, complete role-profile CRUD

**Files:**
- Modify: `app/Models/User.php`
- Modify: `app/Controllers/Admin/AdminController.php`
- Modify: `config/routes.php`
- Test: `tests/Unit/AuthenticationAndUserTest.php`

**Interfaces:**
- Produces: `User::createUserWithProfile(array $data): int`, `User::updateUserWithProfile(int $userId, array $data): bool`, and `User::resetPassword(int $userId, string $plainPassword): bool`, all transaction-safe.
- Produces: role-specific controller endpoints preserving an approved local return path, including `POST /admin/pengguna/{id}/reset-password`.

- [ ] **Step 1: Write failing atomic CRUD tests**

Add tests for a Mahasiswa with NIM/name/email/Prodi/semester/kelas/angkatan/telepon/password; Dosen with NIP/NIDN/unit/jabatan; Staff TU with NIP/unit/kategori layanan; duplicate email/NIM/NIP/NIDN rejection; profile-insert rollback; activation audit; reset password verification; and deletion refusal when activity exists.

- [ ] **Step 2: Run the focused tests to verify failure**

Run: `php bin/test-workflow.php`

Expected: FAIL for missing reset method, incomplete profile updates, or orphan-account behavior.

- [ ] **Step 3: Implement model-level transactions and uniqueness validation**

Use the shared PDO connection transaction around every users/profile create/update operation. Validate uniqueness in the corresponding tables before mutation and handle DB constraints as field-level validation input. Update role-specific editable attributes (including `entry_year`, `nidn`, unit, service category) without restoring legacy authentication roles.

- [ ] **Step 4: Implement secure controller actions**

Accept only the four supported authentication roles. Add a CSRF-protected reset-password handler with confirmation data and AuditLog. For create/update/toggle/delete, preserve the page context via a whitelisted `return_to` path, store per-field errors/old values in session, and offer deactivate instead of deletion for active-history accounts.

- [ ] **Step 5: Run CRUD tests and lint**

Run: `php bin/test-workflow.php; php -l app/Models/User.php; php -l app/Controllers/Admin/AdminController.php; php -l config/routes.php`

Expected: PASS with no PHP syntax errors.

- [ ] **Step 6: Commit atomic user management**

```powershell
git add app/Models/User.php app/Controllers/Admin/AdminController.php config/routes.php tests/Unit/AuthenticationAndUserTest.php
git commit -m "feat: complete atomic admin user CRUD"
```

### Task 5: Replace the broken generic Pengguna UI with category-free role pages

**Files:**
- Create: `app/Views/admin/pengguna-mahasiswa.php`
- Create: `app/Views/admin/pengguna-dosen.php`
- Create: `app/Views/admin/pengguna-staff.php`
- Modify: `app/Controllers/Admin/AdminController.php`
- Modify: `app/Models/AcademicUnit.php`
- Modify: `app/Models/User.php`
- Modify: `app/Views/components/sidebar-admin.php`
- Modify: `app/Views/admin/pengguna.php`
- Modify: `config/routes.php`
- Modify: `public/css/admin-pengguna.css`
- Modify: `public/js/admin-pengguna.js`
- Test: route smoke coverage in `bin/smoke-test.php` and manual checklist

**Interfaces:**
- Produces: `GET /admin/pengguna/mahasiswa`, `GET /admin/pengguna/mahasiswa/{jurusanId}`, and `GET /admin/pengguna/mahasiswa/{jurusanId}/{prodiId}`.
- Produces: `GET /admin/pengguna/dosen` and `GET /admin/pengguna/staff` with unit/status/search filters.
- Produces: contextual modal data attributes and `return_to` values understood by Task 4 endpoints.

- [ ] **Step 1: Write/extend smoke assertions for all user routes**

Add Master Admin route cases for each new user URL and assert the response does not contain the missing-view message. Add assertions for clean redirect compatibility from `/admin/pengguna`.

- [ ] **Step 2: Run smoke coverage to verify failure**

Run: `php bin/smoke-test.php`

Expected: FAIL or report the existing missing views for the new user page routes.

- [ ] **Step 3: Implement hierarchical Mahasiswa browse flow**

On `/mahasiswa`, render only Jurusan cards with student and Prodi counts. On `/{jurusanId}`, render breadcrumb `Pengguna / Mahasiswa / {Jurusan}`, Prodi cards, and the Jurusan student table. On `/{jurusanId}/{prodiId}`, validate the parent-child relationship, render breadcrumb through Prodi, preselect that Prodi in the Add Mahasiswa modal, and show columns NIM, name, email, semester, kelas, angkatan, status, and actions. Support semester, class, status, and search filters server-side.

- [ ] **Step 4: Implement Dosen and Staff TU pages**

Use one table each with Jurusan/unit, status, and search filters because their expected volume is lower; document this choice in the final report. Combine Staff TU into one `/admin/pengguna/staff` page; present service category as a table field/filter, not as separate navigation roles. Include role-specific add/edit modals with no role/category selector.

- [ ] **Step 5: Implement shared actions/modal UX without inline styles**

Move user-page styles to `admin-pengguna.css` using existing 4px/routing conventions and define/consume `.modal-signet-*` styles. Use 40x40 icon actions with accessible labels/tooltips. Add confirmation modals for deactivate/delete/reset, render server-returned per-field errors in the originating role modal, and keep JavaScript role-page-specific rather than embedding PHP inline event logic.

- [ ] **Step 6: Remove legacy category UI safely**

Remove tabs/category inputs/sub-role picker from the rendered user pages. Keep `/admin/pengguna` only as a compatibility redirect to Mahasiswa. Delete no unrelated data/UI; make `pengguna.php` a minimal non-rendered compatibility artifact only if references require it.

- [ ] **Step 7: Run smoke, lint, and browser/manual flow**

Run: `php bin/smoke-test.php; php -l app/Views/admin/pengguna-mahasiswa.php; php -l app/Views/admin/pengguna-dosen.php; php -l app/Views/admin/pengguna-staff.php`

Manual: log in as `master_admin`; visit Jurusan card → Prodi card → student table; apply all filters; create/edit/deactivate/reset one Mahasiswa, Dosen, and Staff TU; verify contextual redirect and Audit Log entry.

- [ ] **Step 8: Commit role-specific user pages**

```powershell
git add app/Views/admin app/Views/components/sidebar-admin.php app/Controllers/Admin/AdminController.php app/Models/AcademicUnit.php app/Models/User.php config/routes.php public/css/admin-pengguna.css public/js/admin-pengguna.js bin/smoke-test.php
git commit -m "feat: split admin users into role pages"
```

### Task 6: Full verification, cleanup, and concise handoff

**Files:**
- Modify: only test/docs files required to record reproducible verification

**Interfaces:**
- Consumes: every task's committed implementation and temporary DB harness.
- Produces: verified final state and SQL execution order for HeidiSQL.

- [ ] **Step 1: Inspect the completed diff for unintended changes**

Run: `git status --short; git diff --check; git diff --stat HEAD~6..HEAD`

Expected: no untracked migration replacement, no whitespace errors in touched files, and no `schema.sql`/`seeds.sql` changes.

- [ ] **Step 2: Run all static and automated verification**

Run: `php -l app/Controllers/Admin/AdminController.php; php -l app/Controllers/Mahasiswa/SubmissionController.php; php -l app/Controllers/Staff/DocumentQueueController.php; php -l app/Controllers/Staff/DocumentTypeController.php; php -l app/Models/Document.php; php -l app/Models/DocumentType.php; php -l app/Models/User.php; php -l app/Services/DocumentWorkflow.php; php bin/test-master-admin-routing.php; php bin/test-workflow.php; php bin/smoke-test.php`

Expected: all commands pass; temporary DB SQL runs twice without error.

- [ ] **Step 3: Execute the specified manual security checks**

Verify as Master Admin all user flows; as Prodi Staff TU and Jurusan Staff TU verify own and foreign queue/document URLs; as a Student from each fixture Prodi verify type visibility and first review recipient/notification. Record exact fixture accounts and observed isolation in the final report.

- [ ] **Step 4: Commit verification-only adjustments if any**

```powershell
git add <verified-files>
git commit -m "test: verify master admin routing flows"
```

- [ ] **Step 5: Prepare final report**

Report each user task as complete/partial, provide HeidiSQL order `database/master_admin.sql` then `database/seeds_master_admin.sql`, state the Dosen/Staff table decision and ADR-0009 decision not to recreate `staff_assignments`, and list only genuine human decisions still needed.

## Self-Review

- **Spec coverage:** Tasks 1–3 cover routing, explicit reviewer selection, notifications, type visibility, staff queue isolation, fixture seed, and temporary DB re-run. Tasks 4–5 cover the user page hierarchy, filters, full role-profile CRUD, password reset, AuditLog, removal of categories, modal/UI convention, and sidebar. Task 6 covers required manual and automated verification/reporting.
- **Known constraint reconciled:** The request mentions `staff_assignments`, but ADR 0009 explicitly eliminates it. The plan audits it, then uses current normalized ownership fields rather than reintroducing a contradicted table.
- **Review focus ownership:** forged type/direct-Dosen checks are Task 2; guessed Staff TU identifiers are Task 3; uniqueness/atomic profile behavior is Task 4; SQL idempotence is Tasks 1 and 6.
- **Type consistency:** Task 2's scope values are consumed by Tasks 3 and 5; Task 3's `staffCanAccessDocument` is the controller authorization interface; Task 4's `return_to` is produced by Task 5.
