# 11: Buku Besar Arsip Surat Resmi, Log Aktivitas Audit & Notifikasi Pengguna

**Status:** closed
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
- [x] `php -l` lolos pada keenam berkas yang dimodifikasi.
- [x] Buka `/staff/archive` dengan login `stafftu@politeknik.ac.id`: buku besar arsip menampilkan daftar surat resmi dari `v_buku_besar_arsip` (dokumen ID 17, 14, 16, dll.), lengkap dengan nomor surat resmi, nama pemohon, dan penandatangan akhir.
- [x] Filter arsip berdasarkan tahun (2026) dan pencarian nomor surat berfungsi tepat.
- [x] Buka laci detail arsip (`/staff/archive/17/drawer`): data surat 17 tampil lengkap dengan tautan unduh berkas yang valid.
- [x] Buka `/staff/logs`: tabel log menampilkan catatan peristiwa audit nyata (misal `SUBMIT_DOCUMENT`, `APPROVE_VERIFICATION`, `SIGN_DIGITAL`) dari tabel `audit_logs`.
- [x] Panggil `GET /api/notifications`: respons JSON mengembalikan notifikasi milik pengguna yang sedang login; memanggil `POST /api/notifications/read-all` memperbarui `is_read = 1` pada database.
- [x] Skrip `php bin/smoke-test.php` memastikan seluruh rute GET arsip, logs, dan notifikasi berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/staff/archive/*.php` dan `app/Views/staff/logs/*.php`.
- Dilarang menggunakan fallback array data statis buatan pada halaman arsip.
- Dilarang mengedit atau memanipulasi baris data di tabel `audit_logs` (tabel audit bersifat *append-only*).

---

## Ringkasan Implementasi & Hasil Pengujian
1. **Perubahan yang Dilakukan**:
   - `app/Models/Archive.php`: Model baru yang memproyeksikan seluruh data surat resmi dari database view `v_buku_besar_arsip`, mendukung penyaringan status tab (`semua`, `selesai`, `dibatalkan`, `menunggu_ttd`), tahun kalender (`2026`, dll.), jenis dokumen, unit akademik/prodi, pencarian kata kunci atomik, kalkulasi metrik kartu dan hitungan tab dinamis, serta rincian laci (*drawer*) lengkap dengan kronologi alur tanda tangan dan tautan unduh berkas PDF legal.
   - `app/Controllers/Staff/ArchiveController.php`: Beralih dari model mock statis lama (`ArsipSurat`) ke model `Archive`, menyediakan data dinamis murni tanpa data tiruan.
   - `app/Models/AuditLog.php`: Model baru untuk membaca rekam jejak aktivitas audit sistem dari tabel `audit_logs` via relasi ke `users`, `students`, `lecturers`, `staff`, dan `documents`, serta pencatatan audit *append-only*.
   - `app/Controllers/Staff/ActivityLogController.php`: Menghilangkan seluruh kueri SQL langsung dari controller, mendelegasikannya ke `AuditLog` model, dan memetakan aksi nyata audit (seperti `SUBMIT_DOCUMENT`, `APPROVE_VERIFICATION`, `SIGN_DIGITAL`, `CHECK_DOCUMENT`, `FORWARD_DOCUMENT`, `SELF_SIGN`, dll.) ke label dan badge tampilan secara akurat.
   - `app/Models/Notification.php`: Penyempurnaan tipe PDO binding, pengambilan notifikasi berdasarkan `user_id`, pembaruan status `is_read = 1`, dan helper pembuatan notifikasi.
   - `app/Controllers/NotificationController.php`: Penyempurnaan resolusi sesi pengguna (`Session::get('user_id')`) dan konsistensi respons JSON pada endpoint `GET /api/notifications` dan `POST /api/notifications/read-all`.

2. **Hasil Pengujian**:
   - `php -l`: Lolos 100% tanpa kesalahan sintaks pada seluruh berkas yang dimodifikasi.
   - `php bin/smoke-test.php`: 
     - Sebelum implementasi: 78 rute lolos (100.0%)
     - Setelah implementasi: 78 rute lolos (100.0%)
   - `php bin/test-workflow.php`: 10 kasus uji lolos 100% (472.15 ms).
   - Pengujian integrasi HTTP & unit kriteria tiket: Lolos 100% (Buku Besar Arsip menampilkan dokumen resmi 17, 14, 16, filter pencarian '042' tepat, drawer 17 menyertakan data penandatangan akhir dan download URL valid, audit logs menampilkan kronologi peristiwa nyata, serta notifikasi terpadu dan mark-all-read beroperasi sempurna).

3. **Item yang Belum Selesai**:
   - Tidak ada (seluruh kriteria penerimaan telah terpenuhi).
