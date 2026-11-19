# 01: Fix Database Schema and Seeders for Review Scope

**What to build:**
Ensure the master database schema natively defines the `review_scope` column for document types and provides valid seed values, and patch active development database instances so that the Staff TU dashboard counters and document queues load without SQL errors.

**Blocked by:** None (can start immediately)

**Status:** completed

- [x] Document type table schema in `database/schema.sql` defines `review_scope ENUM('prodi', 'jurusan', 'dosen') NOT NULL DEFAULT 'prodi'` with an index.
- [x] Baseline database seeder in `database/seeds.sql` specifies `review_scope` for all inserted document type records.
- [x] Active development database `signet_db` has the `review_scope` column added and populated.
- [x] Navigating to the Staff TU dashboard (`/staff/dashboard`) loads cleanly without `PDOException: Unknown column 'dt.review_scope'`.
