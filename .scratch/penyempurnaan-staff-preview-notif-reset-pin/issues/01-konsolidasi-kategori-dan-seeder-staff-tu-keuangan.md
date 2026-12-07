# 01: Konsolidasi Kategori & Integritas Seeder Staff TU Keuangan (`Admin Keuangan`)

**What to build:** Memastikan **Staff TU Keuangan** (`Admin Keuangan`) pada **Unit Akademik** Jurusan TIK terdokumentasi dan terkelola sebagai kategori layanan resmi **Staff TU** tingkat jurusan (bukan percabangan *hardcoded* ad-hoc maupun peran fiktif), sehingga data *seed* lengkap maupun *seed* master konsisten, aturan slot pada **Master Admin** terjaga, dan pemblokiran pengelolaan master **Jenis Dokumen** bagi **Staff TU Keuangan** berjalan melalui predikat kategori terpusat.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Akun seeder **Staff TU Keuangan** (`Admin Keuangan`) pada **Unit Akademik** Jurusan TIK tersedia konsisten pada skrip *seed* lengkap maupun *seed* master (tanpa menambahkan seeder keuangan di luar Jurusan TIK).
- [x] Pengecekan kategori layanan **Staff TU** (`Admin Prodi`, `Admin Jurusan`, `Admin Keuangan`) dan penentuan hak akses khusus **Staff TU Keuangan** dikonsolidasikan pada predikat terpusat di lapisan model/helper tanpa duplikasi pengecekan string ad-hoc di controller maupun view.
- [x] Manajemen pengguna **Staff TU** pada portal **Master Admin** mempertahankan aturan maksimal 1 slot `Admin Keuangan` per **Unit Akademik** jurusan secara terpisah dari slot `Admin Jurusan`.
- [x] Bagi **Staff TU Keuangan**, menu **Jenis Dokumen** tidak tampil di sidebar dan seluruh endpoint pengelolaan master **Jenis Dokumen** mengembalikan `403`, sementara **Staff TU Jurusan** non-Keuangan tetap dapat melihat menu dan mengakses pengelolaan **Jenis Dokumen**.
- [x] Tidak terdapat sisa label atau fallback *hardcoded* peran fiktif `Admin Keuangan` pada tampilan alur pengajuan **Mahasiswa** maupun detail penindakan **Dosen**.
- [x] Pengujian unit/integrasi untuk integritas seeder **Staff TU Keuangan** JTIK, validasi slot `Admin Keuangan` di **Master Admin**, dan pembatasan menu/endpoint **Jenis Dokumen** berjalan dan lulus seluruhnya.
- [x] **Revisi (Code Review — Standards):** Perbarui `AuditLog::formatRole()` agar memeriksa `User::isStaffKeuangan($staffProfile)` terlebih dahulu dan mengembalikan label `'Staff TU Keuangan'` (bukan melipatnya menjadi `'Staff TU Jurusan'`), selaras dengan `GLOSSARY.md` dan **ADR-0018** #4, lalu tambahkan/perbarui pengujian unit terkait.
- [x] **Revisi (Opsional / Refactor):** Hapus method *Middle Man* `DocumentTypeController::isJurusanStaffCategory()` jika sudah tidak memiliki pemanggil di codebase maupun pengujian (atau pastikan seluruh pemanggil langsung memakai `User::canManageDocumentTypes()`).

## Comments

- **Code Review (2026-12-07):** Ditemukan pelanggaran standar domain (Hard) pada `app/Models/AuditLog.php` (`formatRole()`, baris 657–668) yang masih memetakan **Staff TU Keuangan** ke `'Staff TU Jurusan'`, serta method delegasi yatim `DocumentTypeController::isJurusanStaffCategory()`. Status tiket dikembalikan ke `ready-for-agent` untuk revisi.
