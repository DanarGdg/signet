# 11: Buku Besar Arsip Surat Resmi, Log Aktivitas Audit & Notifikasi Pengguna

**Status:** ready-for-agent
**Blocked by:** 05: Staff TU: Antrean Dokumen, Telaah Berkas & Aksi Alur Persetujuan, 07: Dosen: Perlu Tindakan, Telaah Berkas, Persetujuan (ACC) & Tanda Tangan Pejabat

## Tujuan
Mengimplementasikan modul penelusuran Buku Besar Arsip Persuratan Resmi Staff TU (`/staff/archive` dan `/staff/arsip-surat`) berbasis pembacaan kueri database view `v_buku_besar_arsip` tanpa mock data (ADR 0009), modul pemantauan Jejak Audit Sistem (`/staff/logs`) yang terhubung langsung ke tabel `audit_logs`, serta modul layanan API Notifikasi pengguna terintegrasi (`/api/notifications`).

## What to build
1. **Buku Besar Arsip Surat Resmi (`/staff/archive`)**:
   - Sebagai Staff TU, saya dapat menelusuri seluruh surat resmi institusi yang telah disahkan (`signed`) atau ditolak/ditarik permanen melalui kueri proyeksi view `v_buku_besar_arsip`.
   - Saya dapat menyaring data berdasarkan tahun kalender, jenis surat, status, serta pencarian kata kunci pada nomor surat atau nama pemohon.
   - Saya dapat mengeklik baris arsip untuk membuka laci rincian (*drawer* di `/staff/archive/{id}/drawer`), melihat metadata legal penandatangan akhir, stempel digital, nomor urut buku besar, serta mengunduh berkas fisik resmi.
2. **Log Aktivitas Audit (`/staff/logs`)**:
   - Sebagai Staff TU, saya dapat meninjau kronologis jejak aktivitas pengguna di sistem (login, submit dokumen, verifikasi, tanda tangan, revisi, unduh) dari tabel `audit_logs` lengkap dengan nama aktor, alamat IP, dan waktu eksekusi.
3. **Notifikasi Terpadu (`/api/notifications`)**:
   - Sebagai Pengguna yang login (Mahasiswa, Dosen, Staff), saya menerima daftar pemberitahuan sistem terkini pada bilah atas (*topbar*) dan dapat menandai semua notifikasi telah dibaca (`POST /api/notifications/read-all`).

## Route / Halaman yang Harus Lolos
- `GET /staff/archive` & `GET /staff/arsip-surat`
- `GET /staff/archive/{id}/drawer` & `GET /staff/arsip-surat/{id}/drawer` (contoh ID: 17, 14, 16)
- `GET /staff/logs`
- `GET /api/notifications`
- `POST /api/notifications/read-all`

## File yang Diubah
1. `app/Controllers/Staff/ArchiveController.php` — Menghapus array data statis arsip dan membaca data dari kueri model view `v_buku_besar_arsip`.
2. `app/Controllers/Staff/ActivityLogController.php` — Menghubungkan log sistem ke tabel `audit_logs` dengan pagination dan filter aksi.
3. `app/Controllers/NotificationController.php` — Menangani pengambilan notifikasi per `user_id` dan pembaruan status `is_read = 1`.
4. `app/Models/Archive.php` — Model pembaca kueri view `v_buku_besar_arsip` dengan filter tahun, unit kerja, dan nomor surat.
5. `app/Models/AuditLog.php` — Model penelusuran audit log berbasis join ke `users` dan profil.
6. `app/Models/Notification.php` — Model manajemen notifikasi pengguna di basis data v2.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 1, LAYAR 8 (Buku Besar Arsip v_buku_besar_arsip, baris 595–635).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 3.9 (Arsip Surat), Bagian 3.11 (Log Aktivitas Staff TU), dan Bagian 4 (Notifikasi Sistem).
- **Rujukan ADR:** [0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0009-strategi-preservasi-data-dan-pembersihan-tabel-mati.md).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l` lolos pada keenam berkas yang dimodifikasi.
- [ ] Buka `/staff/archive` dengan login `stafftu@politeknik.ac.id`: buku besar arsip menampilkan daftar surat resmi dari `v_buku_besar_arsip` (dokumen ID 17, 14, 16, dll.), lengkap dengan nomor surat resmi, nama pemohon, dan penandatangan akhir.
- [ ] Filter arsip berdasarkan tahun (2026) dan pencarian nomor surat berfungsi tepat.
- [ ] Buka laci detail arsip (`/staff/archive/17/drawer`): data surat 17 tampil lengkap dengan tautan unduh berkas yang valid.
- [ ] Buka `/staff/logs`: tabel log menampilkan catatan peristiwa audit nyata (misal `SUBMIT_DOCUMENT`, `APPROVE_VERIFICATION`, `SIGN_DIGITAL`) dari tabel `audit_logs`.
- [ ] Panggil `GET /api/notifications`: respons JSON mengembalikan notifikasi milik pengguna yang sedang login; memanggil `POST /api/notifications/read-all` memperbarui `is_read = 1` pada database.
- [ ] Skrip `php bin/smoke-test.php` memastikan seluruh rute GET arsip, logs, dan notifikasi berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/archive/*.php` dan `app/Views/staff/logs/*.php`.
- Dilarang menggunakan fallback array data statis buatan pada halaman arsip.
- Dilarang mengedit atau memanipulasi baris data di tabel `audit_logs` (tabel audit bersifat *append-only*).
