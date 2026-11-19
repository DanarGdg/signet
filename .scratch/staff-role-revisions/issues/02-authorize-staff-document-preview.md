# 02: Authorize Staff TU Document Preview for Lecturer Request Letters

**What to build:**
Enable Staff TU users to preview official letters that they drafted on behalf of lecturers from incoming request tickets. When navigating to the document details page (`/staff/pengajuan/{id}`), the preview iframe renders the PDF draft successfully rather than returning an HTTP 404 "Dokumen tidak ditemukan." error.

**Blocked by:** 01: Fix Database Schema and Seeders for Review Scope

**Status:** completed

- [x] Staff TU user who created a document for a lecturer request ticket is recognized as authorized to view and preview the document (`d.created_by = :staff_user_id`).
- [x] Staff scope validation permits viewing documents where applicant is a lecturer within the staff member's academic unit.
- [x] Navigating to `/staff/pengajuan/{id}` and requesting the document preview stream returns HTTP 200 and renders the PDF preview.
- [x] Multi-tenant isolation is preserved: Staff TU users cannot view or preview documents belonging to unrelated departments unless they created them.
