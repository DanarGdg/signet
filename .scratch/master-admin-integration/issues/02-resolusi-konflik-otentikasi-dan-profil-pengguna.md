# 02: Resolusi Konflik Otentikasi, Perutean Global & Profil Pengguna 4 Peran

**What to build:** Menyelesaikan konflik git merge pada `app/Controllers/AuthController.php`, `app/Controllers/DashboardController.php`, `app/Models/User.php`, dan `config/routes.php`. Mengadopsi helper `home_url_for_role()` untuk 4 peran otentikasi mutlak, menyatukan profil `admins` pada kueri `User.php` tanpa merusak `user_signature_credentials`, serta memperbarui proteksi aktivitas akun `User::hasActivity()` agar mengueri tabel-tabel `signet_v2`.

**Blocked by:** 01: Fondasi Skema signet_v2, Integrasi Tabel Master Admin & Pemulihan Data Seed

**Status:** closed

## Acceptance Criteria
- [x] Konflik pada `app/Controllers/AuthController.php` terselesaikan: pencatatan log audit login dieksekusi dan pengguna diarahkan melalui `home_url_for_role((string) $user['role'])`.
- [x] Konflik pada `app/Controllers/DashboardController.php` terselesaikan: `master_admin` diarahkan ke `/admin/beranda`, `staff_tu` ke `/staff/dashboard`, `dosen` ke `/dosen/beranda`, dan `mahasiswa` tetap merender view dashboard mahasiswa. Pengecekan role lama `verifikator`/`penandatangan` dibersihkan.
- [x] Konflik pada `config/routes.php` terselesaikan: seluruh rute Master Admin (`/admin/*`) terdaftar dengan middleware `['auth', 'role:master_admin']`, dan seluruh rute dosen tetap menggunakan `role:dosen` murni.
- [x] Helper `home_url_for_role(?string $role)` pada `app/Helpers/functions.php` mendukung pemetaan 4 peran resmi (`master_admin`, `staff_tu`, `dosen`, `mahasiswa`).
- [x] Konflik pada `app/Models/User.php` terselesaikan: `getProfileBaseSql()` dan `findProfile()` menyertakan `LEFT JOIN admins adm ON u.id = adm.user_id AND u.role = 'master_admin'`, nama/NIP admin ter-resolusi, sementara PIN dan spesimen tanda tangan tetap dibaca dari `user_signature_credentials`.
- [x] Metode `User::hasActivity(int $userId)` disesuaikan untuk membaca tabel `documents` (`applicant_user_id`, `created_by`), `document_approval_steps`, `signatures`, dan `positions`, tanpa menyentuh kolom sparse lama.
- [x] Login menggunakan akun `admin@politeknik.ac.id` berhasil dan diarahkan ke `/admin/beranda` dengan `sidebar-admin.php` aktif.
- [x] Login mahasiswa, dosen, dan staff TU tetap berfungsi normal tanpa regresi.
- [x] `php -l` lolos pada seluruh berkas yang dimodifikasi.
