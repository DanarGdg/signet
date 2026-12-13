# Tiket Permintaan Dosen dan Integrasi Antrean Dokumen Resmi

Memodelkan fitur permohonan surat dosen sebagai entitas `Tiket Permintaan Dosen` yang berdiri sendiri sebelum draf dokumen resmi dibuat. Mengatasi desinkronisasi skema SQL lama dengan menyatukan tabel lampiran dan menyelaraskan referensi pemohon secara konsisten ke `users.id`. Ketika Staff TU menindaklanjuti permohonan, dibuatkan dokumen resmi di tabel `documents` yang ditautkan via `related_document_id`. Begitu dokumen resmi mencapai status `signed`, tiket permintaan otomatis terselesaikan (`selesai`) dan berkas final siap diunduh oleh dosen.

Siklus status kanonik **Tiket Permintaan Dosen** terdiri dari status aktif (`baru`, `diproses`) dan status final (`selesai`, `ditolak` oleh **Staff TU**, serta `dibatalkan` oleh **Dosen** pemohon).

Kolom **Entitas Mati** `activity_date` dan `signer_role` telah dihapus permanen dari tabel `permintaan_dosen` melalui **Migrasi Skema** idempoten (`database/migration_permintaan_dosen_drop_dead_columns.sql`) setelah formulir pengajuan disederhanakan. Untuk tiket berstatus `selesai` melalui jalur resmi, informasi **Penandatangan** aktual ditarik dari dokumen resmi tertaut (`related_document_id`) berdasarkan rekaman **Tanda Tangan Digital** terbaru (`signatures`) dengan cadangan **Tahapan Persetujuan Dokumen** penandatanganan yang disetujui dan fallback `'Pejabat'`.
