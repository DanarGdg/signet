Status: resolved

# 04 — Pembaruan & Eksekusi Pengujian Otomatis

## Scope
- Perbarui 15+ unit/integration test di `tests/Unit/` yang sebelumnya menguji siklus `revision_needed` agar memverifikasi:
  - Penolakan pada **Diperiksa TU**, **ACC**, **Tanda Tangan**, dan **Pengajuan Langsung ke Dosen** selalu menghasilkan `documents.status = 'rejected'` (permanen/terminal).
  - Request `action=revision` (Dosen), `reject_type=revision_needed` (Staff TU), atau endpoint `reupload` / `revisi` ditolak tegas (422/404/405).
  - `uploadStaffRevision()` oleh **Staff TU** saat `checking_staff` tetap bekerja *append-only*.
  - Penolakan permanen mengembalikan **Tiket Permintaan Dosen** tertaut (`diproses` -> `baru`, `related_document_id = NULL`).
  - Penolakan permanen mengirim notifikasi ke **Subjek Pemohon** sekaligus **Pembuat Dokumen** (bila berbeda) tanpa duplikasi, dan tidak mengubah langkah tersisa `K+1..N` menjadi `rejected`.
  - Perbaikan filter Mahasiswa (`Oleh Pemeriksa` vs `Oleh Pejabat`) dan badge **Beranda Mahasiswa** (`rejected`, `withdrawn`).
  - Trigger PostgreSQL `trg_documents_terminal_status_immutable` tetap mengunci dokumen `rejected`, dan `CHECK` constraint menolak `revision_needed`.

## Acceptance Criteria
- Seluruh test suite (`vendor/bin/phpunit` atau perintah tes proyek) lulus 100% tanpa regresi.
