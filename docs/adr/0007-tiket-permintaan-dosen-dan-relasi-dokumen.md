# Tiket Permintaan Dosen dan Integrasi Antrean Dokumen Resmi

Memodelkan fitur permohonan surat dosen sebagai entitas `Tiket Permintaan Dosen` yang berdiri sendiri sebelum draf dokumen resmi dibuat. Mengatasi desinkronisasi skema SQL lama dengan menyatukan tabel lampiran dan menyelaraskan referensi pemohon secara konsisten ke `users.id`. Ketika Staff TU menindaklanjuti permohonan, dibuatkan dokumen resmi di tabel `documents` yang ditautkan via `related_document_id`. Begitu dokumen resmi mencapai status `signed`, tiket permintaan otomatis terselesaikan (`selesai`) dan berkas final siap diunduh oleh dosen.

Siklus status kanonik **Tiket Permintaan Dosen** terdiri dari status aktif (`baru`, `diproses`) dan status final (`selesai`, `ditolak` oleh **Staff TU**, serta `dibatalkan` oleh **Dosen** pemohon).
