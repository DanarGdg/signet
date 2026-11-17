# 03: Harmonisasi Model Jabatan (Position) & Pengalihan Wewenang Approval ke Skema v2

**What to build:** Merefaktor kueri SQL pada `app/Models/Position.php` agar membaca dan memutasi tabel `document_approval_steps` (bukan tabel mati `verification_steps`), membaca identitas pemohon melalui `documents.applicant_user_id` (bukan kolom sparse `student_id`), serta memastikan pengalihan wewenang persetujuan tertunda (*pending steps*) saat suksesi pejabat memutasi `approver_user_id` berbasis `users.id`.

**Blocked by:** 01: Fondasi Skema signet_v2, Integrasi Tabel Master Admin & Pemulihan Data Seed, 02: Resolusi Konflik Otentikasi, Perutean Global & Profil Pengguna 4 Peran

**Status:** closed

## Acceptance Criteria
- [x] Kueri penghitungan dokumen tertunda pada `Position::getAllWithDetails()` mengueri tabel `document_approval_steps das` dengan kondisi `approver_user_id = users.id` dan `status = 'pending'`.
- [x] Kueri kalkulasi dokumen terdampak pada `Position::getImpactedDocuments()` menggantikan join `d.student_id = s.id` menjadi `d.applicant_user_id = s.user_id AND d.applicant_type = 'mahasiswa'`.
- [x] Logika pengalihan wewenang pada `Position::updateWithHistory()` mengupdate baris berstatus pending di `document_approval_steps` dari user ID dosen lama ke user ID dosen baru.
- [x] Endpoint `/admin/jabatan` dapat dibuka tanpa memicu exception database.
- [x] Endpoint `/admin/jabatan/{id}/impact` mengembalikan data dokumen tertunda yang valid dalam format JSON/HTML.
- [x] Uji coba pembaruan pejabat pada sebuah posisi berhasil menyimpan riwayat suksesi ke tabel `position_history` dan mengalihkan antrean approval ke pejabat baru.
- [x] `php -l app/Models/Position.php` lolos tanpa kesalahan sintaks.
