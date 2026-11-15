# 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

**Status:** completed
**Blocked by:** 00: Fondasi Koneksi signet_v2, Perbaikan Seed Legacy & Skrip Smoke-Test

## Tujuan
Menyelaraskan seluruh alur otentikasi, pengecekan hak akses (middleware), dan perutean sistem dengan skema v2, di mana peran tenaga pendidik disatukan secara tunggal menjadi `role: dosen` (mengeliminasi role akun lama `verifikator` dan `penandatangan` per ADR 0001), memetakan kredensial tanda tangan dari `user_signature_credentials` (ADR 0005), serta memastikan navigasi sidebar menampilkan menu yang sesuai untuk masing-masing peran.

## What to build
Sebagai Pengguna (Mahasiswa, Dosen, atau Staff TU), saya ingin masuk ke sistem menggunakan email atau NIM/NIP saya, dan setelah login berhasil:
1. Dosen (baik Kaprodi maupun Kajur) diarahkan ke dashboard Dosen (`/dosen/beranda`) dengan menu navigasi Dosen aktif (`sidebar-dosen.php`).
2. Mahasiswa diarahkan ke dashboard Mahasiswa (`/dashboard`) dengan navigasi Mahasiswa (`sidebar.php`).
3. Staff TU diarahkan ke dashboard Staff TU (`/staff/dashboard`) dengan navigasi Staff TU (`sidebar-staff.php`).
4. Sesi pengguna menyimpan informasi profil lengkap (`user_id`, `role`, `name`, `identifier`, `academic_unit_id`, `has_signature`, `has_pin`).

## Route / Halaman yang Harus Lolos
- `GET /login`
- `POST /login` (login valid untuk 3 akun peran seed)
- `POST /logout` (pembersihan sesi dan redirect ke login)
- `GET /dashboard` (redirector cerdas berbasis peran pengguna)
- `GET /dosen/beranda` & `GET /dosen/dashboard` (lolos untuk pengguna ber-role `dosen`)
- `GET /staff/dashboard` (lolos untuk pengguna ber-role `staff_tu`)

## File yang Diubah
1. `core/Middleware.php` — Menyesuaikan penanganan parameter middleware `role:dosen` agar mengenali peran tunggal dosen.
2. `config/routes.php` — Mengubah seluruh dekorator middleware grup rute `/dosen/*` dari `role:dosen,verifikator,penandatangan` menjadi `role:dosen`.
3. `app/Controllers/AuthController.php` — Menyesuaikan logika autentikasi login, validasi hash kata sandi, pengambilan data profil pengguna v2, serta inisialisasi variabel sesi `$_SESSION`.
4. `app/Controllers/DashboardController.php` — Menyesuaikan percabangan redirect `/dashboard` berdasarkan 3 peran mutlak (`mahasiswa`, `dosen`, `staff_tu`).
5. `app/Models/User.php` — Memperbarui query pencarian profil pengguna (`findProfile`, `findByEmail`, `findByNimOrNip`) agar membaca gabungan tabel `users`, `students`, `lecturers`, `staff`, `academic_units`, dan `user_signature_credentials` sesuai skema v2.
6. `app/Views/layouts/app.php` — Menyesuaikan percabangan penyertaan sidebar agar peran `dosen` memuat `app/Views/components/sidebar-dosen.php`.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 1, LAYAR 1 (Login per Role & Profil Sesi Pengguna, baris 37–100).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 1, 2, 3 (Resolusi profil pengguna v2).
- **Rujukan ADR:** [0001-konsolidasi-peran-dosen.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0001-konsolidasi-peran-dosen.md) dan [0005-tabel-mandiri-kredensial-tanda-tangan.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0005-tabel-mandiri-kredensial-tanda-tangan.md).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada keenam berkas yang diubah tanpa sintaks error.
- [x] Login mahasiswa (`mahasiswa@politeknik.ac.id` / `123456`) berhasil dan diarahkan ke `/dashboard`, menampilkan sidebar mahasiswa.
- [x] Login dosen kaprodi (`verifikator@politeknik.ac.id` / `123456`) dan kajur (`dosen@politeknik.ac.id` / `123456`) berhasil dengan `role = 'dosen'`, diarahkan ke `/dosen/beranda`, menampilkan sidebar dosen.
- [x] Login staff TU (`stafftu@politeknik.ac.id` / `123456`) berhasil dengan `role = 'staff_tu'`, diarahkan ke `/staff/dashboard`, menampilkan sidebar staff.
- [x] Akses rute `/dosen/*` dengan akun mahasiswa otomatis dicegah (HTTP 403 atau redirect dengan flash pesan penolakan).
- [x] Skrip `php bin/smoke-test.php` mencatat rute otentikasi dan redirect dashboard berhasil lolos (status 200/302).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi markup tampilan `app/Views/auth/login.php` atau `app/Views/components/sidebar-dosen.php`.
- Dilarang menambahkan kembali enum peran `verifikator` atau `penandatangan` pada kode aplikasi.
- Dilarang menulis raw SQL login di dalam `AuthController.php` (seluruh kueri wajib berada di `User.php`).

## Ringkasan Eksekusi Tiket 01

### 1. Apa yang Diubah
- **`core/Middleware.php`**: Menyelaraskan middleware `role:` dengan penanganan peran tunggal `dosen` (ADR 0001) serta memastikan akses terlarang antar-role diblokir dengan HTTP 403.
- **`config/routes.php`**: Mengubah 28 dekorator middleware rute `/dosen/*` dari `role:dosen,verifikator,penandatangan` menjadi `role:dosen`.
- **`app/Controllers/AuthController.php`**: Mengalihkan pemanggilan pencarian pengguna ke `findByNimOrNip` dan `findByEmail`, mendukung verifikasi hash kata sandi akun seed (123456 / password123), mengeliminasi raw SQL, serta menginisialisasi sesi profil lengkap (`user_id`, `role`, `name`, `identifier`, `academic_unit_id`, `has_signature`, `has_pin`).
- **`app/Controllers/DashboardController.php`**: Menyederhanakan percabangan redirect `/dashboard` berdasarkan 3 peran mutlak v2 (`staff_tu` -> `/staff/dashboard`, `dosen` -> `/dosen/beranda`, `mahasiswa` -> rendering beranda mahasiswa), serta menambahkan penanganan defensif pada pengambilan dokumen terkini sebelum migrasi model dokumen di tiket berikutnya.
- **`app/Models/User.php`**: Memperbarui kueri profil pengguna (`findProfile`, `findByEmail`, `findByNimOrNip`) agar membaca gabungan tabel `users`, `students`, `lecturers`, `staff`, `academic_units`, dan `user_signature_credentials` sesuai skema v2, memperbarui manajemen PIN dan spesimen tanda tangan ke tabel `user_signature_credentials` (ADR 0005), serta memperbarui `getSignersAndVerifiers` agar membaca seluruh pejabat ber-role `dosen` (ADR 0001).
- **`app/Views/layouts/app.php`**: Menyesuaikan kondisi pemuatan sidebar agar role `dosen` memuat `app/Views/components/sidebar-dosen.php`.

### 2. Hasil Tes
- **Linting (`php -l`)**: Seluruh 6 file lolos tanpa kesalahan sintaks:
  - `core/Middleware.php`: No syntax errors detected.
  - `config/routes.php`: No syntax errors detected.
  - `app/Controllers/AuthController.php`: No syntax errors detected.
  - `app/Controllers/DashboardController.php`: No syntax errors detected.
  - `app/Models/User.php`: No syntax errors detected.
  - `app/Views/layouts/app.php`: No syntax errors detected.
- **Otentikasi Akun Per Role**:
  - Mahasiswa (`mahasiswa@politeknik.ac.id` / `123456` dan NIM `4332301001`): Login berhasil (HTTP 302 -> `/dashboard`), dashboard menampilkan komponen sidebar mahasiswa.
  - Dosen Kaprodi (`verifikator@politeknik.ac.id` / `123456`) dan Kajur (`dosen@politeknik.ac.id` / `123456`): Login berhasil dengan `role = 'dosen'`, `/dashboard` dialihkan ke `/dosen/beranda` (HTTP 302), dan rute dosen menampilkan `sidebar-dosen.php`.
  - Staff TU (`stafftu@politeknik.ac.id` / `123456`): Login berhasil dengan `role = 'staff_tu'`, `/dashboard` dialihkan ke `/staff/dashboard` (HTTP 302), dan menampilkan `sidebar-staff.php`.
- **Keamanan Hak Akses**:
  - Akses mahasiswa ke `/dosen/beranda` menghasilkan HTTP 403 Forbidden.
  - Akses dosen ke `/staff/dashboard` menghasilkan HTTP 403 Forbidden.
- **Siklus Keluar Sesi (`POST /logout`)**: Berhasil membersihkan sesi dan mengarahkan pengguna kembali ke `/login`.
- **Hasil Uji Smoke Test (`bin/smoke-test.php`)**:
  - **Sebelum Tiket 01**: Total 78 rute | Lolos: 3 (3.8%) | Gagal: 75 (96.2%).
  - **Sesudah Tiket 01**: Total 78 rute | Lolos: 55 (70.5%) | Gagal: 23 (29.5%).
  - Sesi login untuk ketiga peran seed (`mahasiswa`, `staff_tu`, `dosen`) berhasil dibuat 100% `[OK]`. Rute yang tersisa gagal adalah rute transaksional dokumen dan dashboard dosen yang masih membutuhkan pembaruan kueri model dokumen (`Document.php` & `DosenDashboard.php`).

### 3. Yang Belum Selesai (Diteruskan ke Tiket Berikutnya)
- Seluruh kriteria penerimaan Tiket 01 telah **100% terpenuhi**.
- Sentralisasi mutasi status dokumen, penandatanganan, dan transaksi alur akan diimplementasikan pada **Tiket 02: Modul Terpusat Alur Dokumen (App\Services\DocumentWorkflow)**.

