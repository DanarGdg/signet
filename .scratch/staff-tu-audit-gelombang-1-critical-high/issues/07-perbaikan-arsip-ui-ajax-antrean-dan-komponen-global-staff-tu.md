# 07: Perbaikan Buku Besar Arsip, UI/AJAX Antrean Dokumen, & Komponen Global Staff TU

**What to build:** **Buku Besar Arsip** aman dari kebocoran dokumen non-arsip dan menampilkan urutan/pratinjau/verifikasi secara tepat; modal dan tampilan AJAX **Antrean Dokumen** tidak lagi rusak atau terjebak di bawah sidebar; serta topbar, sidebar, dan notifikasi global **Staff TU** menampilkan identitas unit yang benar dan berfungsi interaktif.

**Blocked by:** 02: Isolasi Unit Akademik Lintas Menu (Arsip, Template Surat, Riwayat & Log, Beranda), 03: Guard Status Antrean, Ubah Alur Dokumen, & Integritas Core Workflow

**Status:** ready-for-agent

- [ ] Pada `document-queue/detail.php`, tag `<div class="staff-decision-bar-sticky">` ditutup dengan benar sebelum blok include modal sehingga keempat modal berada di luar stacking context sticky bar dan tidak pernah tertutup oleh sidebar.
- [ ] Manajemen modal global (`app.js`, `modal.js`, `staff-queue.js`, dan `detail.php`) disatukan dalam satu kontrak yang konsisten: modal dapat dibuka kembali setelah ditutup lewat backdrop/Escape, tombol `Escape` juga menutup `.staff-modal-backdrop`, dan `body.modal-open` diterapkan/dihapus secara akurat untuk mengisolasi iframe preview; include 3 modal dengan `$docId` tak terdefinisi di `document-queue/index.php` dibersihkan agar nol PHP warning.
- [ ] Render AJAX pada `staff-queue.js` diselaraskan dengan tampilan SSR (`data-table.php`): mempertahankan 3 badge status revisi **ADR-0011** di tab Ditolak, menghilangkan nilai palsu `"Teknik Informatika"` / `"Semester 5"` / `"5C"`, mempertahankan tombol aksi ikon 40×40, memperbarui `.staff-tab-badge`, menjaga `.staff-table-footer` setelah pencarian kosong, dan memakai `base_url` (bukan path hardcoded).
- [ ] Pada **Buku Besar Arsip** (`Archive` & `archive/index.php`):
  - Fallback pada `Archive::getDetail()` hanya mengizinkan status arsip (`signed`, `rejected`, `withdrawn`, `waiting_signature`), menolak dokumen non-arsip (`draft`, `checking_staff`, `in_verification`, `revision_needed`) dengan 404/error, dan membuat join `signatures` deterministik.
  - Query daftar arsip menambahkan `NULLS LAST` pada `ORDER BY ... DESC` di PostgreSQL agar surat `Selesai` bernomor resmi tampil di atas surat `Menunggu TTD` / `Dibatalkan`.
  - Tombol **"Pratinjau Draf"** pada drawer dokumen `menunggu_ttd` membuka PDF secara inline (`?inline=1` atau `/documents/preview/{id}`) alih-alih memaksa unduh.
  - Tautan **Verifikasi** pada tabel dan drawer untuk dokumen tanpa **Nomor Surat Resmi** (`menunggu_ttd` dan `dibatalkan`) menggunakan **Kode Pengajuan** (`submission_code`) sehingga tautan tidak pernah mengarah ke `?code=-` atau kosong.
- [ ] Pada **Komponen Global** (`topbar.php`, `sidebar-staff.php`, `app.js`, `components.css`, `NotificationController`, `config/routes.php`):
  - Topbar menampilkan nama **Unit Akademik** asli Staff TU yang login (bukan hardcoded `'Admin Jurusan JTIK'` / `'Admin Prodi TI'`), menampilkan label **`NIP:`** (bukan `NIM:`), dan **menyembunyikan** tautan `"Pengaturan Akun"` untuk `staff_tu`.
  - Sidebar menyembunyikan menu **Jenis Dokumen** untuk Staff TU berkategori Keuangan (`stripos($serviceCat, 'Keuangan') !== false`), konsisten dengan `DocumentTypeController::checkAccess()`.
  - Notifikasi topbar: setiap item notifikasi yang memiliki `document_id` menautkan ke halaman detail terkait dan dapat ditandai dibaca satuan (mendaftarkan route `markRead`), `.topbar-bell-badge` ditata ulang agar tersembunyi default dan menampilkan badge angka dengan rapi, `markAllNotificationsRead()` mengirim header AJAX serta menggunakan `base_url`.
- [ ] Pengujian otomatis memverifikasi kontrak HTML/modal, topbar/sidebar per varian Staff TU, notifikasi, dan integritas drawer/urutan/tautan **Buku Besar Arsip** terhadap PostgreSQL nyata.
