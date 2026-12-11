# 07: Reset PIN Kredensial Penandatanganan oleh Master Admin & Panduan Lupa PIN

**What to build:** Mengimplementasikan **ADR-0019** agar **Master Admin** dapat melakukan **Reset PIN** pada **Kredensial Penandatanganan** milik **Mahasiswa** dan **Dosen** melalui pengosongan `pin_hash` menjadi `NULL` tanpa menghapus spesimen tanda tangan, disertai pencatatan **Log Audit** dan pengiriman **Notifikasi** in-app, sekaligus menghapus tombol tiruan *"Atur Ulang Lewat Email"* dan menampilkan panduan hubungi **Master Admin** yang konsisten pada halaman pengaturan PIN **Dosen** dan **Mahasiswa**.

**Blocked by:** 06: Penyatuan Antarmuka Notifikasi Dosen ke Dropdown Lonceng Topbar

**Status:** done

- [x] Model **Kredensial Penandatanganan** menyediakan operasi pengosongan PIN yang menyetel `pin_hash = NULL` dan memperbarui `updated_at` tanpa mengubah atau menghapus gambar spesimen tanda tangan (`signature_image`).
- [x] Portal **Master Admin** menampilkan tombol aksi **Reset PIN** pada setiap baris di tabel manajemen pengguna **Mahasiswa** dan **Dosen**: tombol aktif apabila pengguna sudah mengatur PIN (`has_pin = true`) dan nonaktif dengan keterangan *"PIN belum diatur"* apabila belum memiliki PIN (`has_pin = false`); tombol tidak tampil pada manajemen pengguna **Staff TU**.
- [x] Menekan tombol **Reset PIN** membuka modal konfirmasi yang menampilkan identitas pengguna target dan menegaskan bahwa PIN akan dikosongkan sementara spesimen tanda tangan tetap aman sebelum mengirimkan permintaan `POST` ber-CSRF ke endpoint **Reset PIN**.
- [x] Endpoint **Reset PIN** pada controller **Master Admin** menegakkan otorisasi `master_admin` dan CSRF, menolak target non-`mahasiswa`/non-`dosen` maupun akun yang belum memiliki PIN, mengosongkan `pin_hash = NULL`, mencatat **Log Audit** dengan aksi `master_admin.user_pin_reset`, dan mengirim **Notifikasi** in-app ke pengguna bersangkutan dengan `target_url` menuju halaman pengaturan PIN masing-masing.
- [x] Setelah PIN direset oleh **Master Admin**, **Mahasiswa** atau **Dosen** yang membuka halaman pengaturan PIN otomatis masuk ke mode buat PIN baru (dapat menyimpan PIN 6 digit baru tanpa diminta `old_pin`) dengan spesimen tanda tangan sebelumnya tetap utuh.
- [x] Kartu dan tombol tiruan *"Atur Ulang Lewat Email"* beserta handler `alert()` palsunya pada halaman pengaturan PIN **Dosen** dihapus bersih.
- [x] Halaman pengaturan PIN **Dosen** dan **Mahasiswa** menampilkan pesan panduan konsisten (*"Lupa PIN? Hubungi Master Admin untuk melakukan reset PIN Anda."*) ketika pengguna sudah memiliki PIN aktif.
- [x] Pengujian endpoint **Reset PIN** (sukses, guard peran/status, keutuhan spesimen, **Log Audit**, **Notifikasi**), alur buat PIN ulang tanpa PIN lama pada **Mahasiswa** & **Dosen**, serta pengujian tampilan tabel **Master Admin** dan halaman pengaturan PIN lulus seluruhnya.
- [x] **Revisi (Code Review — Spec Bug Kritis):** Perbaiki `Dosen\ActionController::submitDetailAction()` agar ketika `pin_hash` kosong (`NULL`) pasca-**Reset PIN**, aksi **ACC (`approve`)** tidak lagi melewati pengecekan PIN (`!empty($user['pin_hash'])`), melainkan diblokir secara eksplisit dan mengarahkan **Dosen** untuk mengatur PIN 6 digit baru terlebih dahulu pada halaman Keamanan PIN (selaras dengan **ADR-0019** dan User Story 41).
- [x] **Revisi (Code Review — Spec Parsial):** Tambahkan penjaga status PIN belum diatur (`pin_hash = NULL`) pada alur **Tanda Tangan Digital** dokumen satuan **Dosen** (baik di `Dosen\ActionController::submitDetailAction()` maupun tampilan modal/banner pada halaman detail penindakan **Dosen**, selaras dengan tanda tangan massal **Dosen** dan **Tanda Tangan Mandiri**), sehingga **Dosen** yang PIN-nya baru direset langsung diberi tahu untuk membuat PIN baru di menu Keamanan PIN, bukan gagal dengan pesan generik `"PIN keamanan tanda tangan tidak valid."`.
- [x] **Revisi (Code Review — Pengujian):** Tambahkan pengujian integrasi pada `MasterAdminResetPinTest` yang memverifikasi bahwa setelah PIN **Dosen** direset (`pin_hash = NULL`), baik aksi **ACC (`approve`)** maupun **Tanda Tangan Digital (`sign`)** dokumen satuan ditolak dengan pesan/arahan pengaturan PIN baru (tidak lolos ACC dengan sembarang 6 digit dan tidak mengembalikan error PIN salah generik).
- [x] **Revisi (Code Review — Hygiene & Standards):**
  - Kembalikan 7 file terhapus di luar cakupan di bawah `.scratch/afiliasi-dosen-tingkat-jurusan-dan-multi-jurusan/` agar tidak ada *scope creep* di working tree.
  - Rapikan guard non-`master_admin` pada `AdminController::resetPinPengguna()` agar tidak menimpa status `403` dengan redirect `302` (konsisten dengan guard endpoint admin lainnya), serta hapus method yatim `User::resetSignaturePin()` (atau gunakan di `AdminController::resetPinPengguna()`).

## Comments

- **Code Review (2026-12-07):** Ditemukan 2 temuan Spec kritis/parsial dan kebersihan working tree:
  1. `app/Controllers/Dosen/ActionController.php` (`submitDetailAction()`, baris 309): `if (!empty($user['pin_hash']) && !verifyPin(...))` membuat aksi ACC (`approve`) lolos dengan sembarang 6 digit setelah `pin_hash` dikosongkan menjadi `NULL`.
  2. `app/Controllers/Dosen/ActionController.php` (`submitDetailAction()`, baris 334–359) & `app/Views/dosen/perlu-tindakan/detail.php`: penandatanganan satuan **Dosen** belum mendeteksi `pin_hash = NULL` sehingga menampilkan error generik `"PIN keamanan tanda tangan tidak valid."` alih-alih mengarahkan pembuatan PIN baru (User Story 41 & **ADR-0019**).
  3. Working tree juga memuat penghapusan tak terkait pada `.scratch/afiliasi-dosen-tingkat-jurusan-dan-multi-jurusan/`, method yatim `User::resetSignaturePin()`, dan status `403` yang tertimpa `302` di `AdminController::resetPinPengguna()`.
  Status tiket dikembalikan ke `ready-for-agent` untuk revisi.
