# 04: Tiket Permintaan Dosen, Buku Besar Arsip & Log Aktivitas Staff TU

**What to build:** Memperbaiki integritas operasional seluruh menu layanan dan pencatatan **Staff TU**: **Tiket Permintaan Dosen**, **Buku Besar Arsip**, dan **Log Aktivitas** agar akurat, terisolasi sesuai **ADR-0013/0015/0018**, dan bebas galat 403/500. *(Batas kepemilikan paralel: khusus modul Permintaan Dosen Staff TU, Buku Besar Arsip termasuk view arsip, dan Log Aktivitas Staff TU.)*

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Pada **Tiket Permintaan Dosen**: pembuatan tiket baru mengirim **Notifikasi** ke **Staff TU** pada unit tujuan (`target_academic_unit_id`) bukan baris staff pertama sembarang; aksi *Kirim Langsung* dan *Tolak Permintaan* diblokir di server serta disembunyikan di UI bila tiket sudah memiliki dokumen resmi aktif (`diproses`); status `dialihkan` tampil dengan badge non-hijau yang tepat, stepper akurat, dan tanggal format Indonesia; dropdown filter terbatasi unit; `?from_request=` memvalidasi keberadaan jenis dokumen dalam cakupan; audit log mencatat IP & `academic_unit_id`; dan ID numerik melebihi INT32 mengembalikan 404.
- [ ] Pada **Buku Besar Arsip**: proyeksi menampilkan seluruh **Penandatangan** pada dokumen multi-penandatangan (tidak terpotong 1 orang); definisi ganda view arsip pada berkas PL/pgSQL dibersihkan; kolom *Tanggal Terbit* kosong selama status `waiting_signature`; badge kategori menampilkan kategori fungsional (bukan `"Pejabat"`); linimasa laci menampilkan status penolakan Staff TU, satu langkah aktif `current_step`, aktor penarikan sebenarnya, dan tanpa *fallback* unit hardcoded; kueri N+1 dihilangkan; jenis dokumen nonaktif tetap dapat difilter; dan ID di luar INT32 mengembalikan 404.
- [ ] Pada **Log Aktivitas** (`/staff/logs`): peristiwa `self_sign` disembunyikan sepenuhnya (**ADR-0015**); dokumen `unit_internal` milik Staff TU Prodi tampil; `UPDATE_FLOW` dan `REJECT_LECTURER_REQUEST` terpetakan dengan label akurat; tautan *"Buka Dokumen"* hanya ditampilkan/diarahkan ke URL yang sah sesuai lingkup **ADR-0018**; filter pengaturan memakai `ILIKE`; perpindahan tab mempertahankan `periode`; filter pelaku memakai `user_id`; dan seluruh waktu ditampilkan akurat dalam WIB (`Asia/Jakarta`).
- [ ] Pengujian unit/integrasi **Tiket Permintaan Dosen**, **Buku Besar Arsip**, dan **Log Aktivitas** lulus.
