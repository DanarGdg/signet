Status: resolved

# 01 — Pembersihan Status `revision_needed` pada Skema Database, Seed, dan Migrasi

## Scope
- `database/schema.sql`: hapus `'revision_needed'` dari `CHECK` constraint `documents.status`.
- `database/migration_permanent_reject_only.sql`: buat skrip migrasi idempoten PostgreSQL untuk mengubah seluruh baris `documents` berstatus `'revision_needed'` menjadi `'rejected'` dan memperbarui `CHECK` constraint `documents.status`.
- `database/seeds.sql`, `database/seeds_demo.sql`, `database/seeds_testing.sql`: ubah entri seed berstatus `'revision_needed'` menjadi `'rejected'` agar lolos constraint baru.
- `database/plpgsql.sql`: verifikasi tidak ada referensi aktif ke `'revision_needed'` dan pastikan `trg_documents_terminal_status_immutable` tetap mengunci `'rejected'`.

## Acceptance Criteria
- Skrip migrasi dapat dijalankan pada database aktif (jika terkoneksi) maupun database baru dari `schema.sql` + `seeds*.sql` tanpa error.
- `INSERT` / `UPDATE` dengan `status = 'revision_needed'` ditolak oleh PostgreSQL `CHECK` constraint.
