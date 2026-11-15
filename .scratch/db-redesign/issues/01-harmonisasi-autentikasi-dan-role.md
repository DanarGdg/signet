# 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka

**Status:** ready-for-agent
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
- [ ] `php -l` lolos pada keenam berkas yang diubah tanpa sintaks error.
- [ ] Login mahasiswa (`mahasiswa@politeknik.ac.id` / `123456`) berhasil dan diarahkan ke `/dashboard`, menampilkan sidebar mahasiswa.
- [ ] Login dosen kaprodi (`verifikator@politeknik.ac.id` / `123456`) dan kajur (`dosen@politeknik.ac.id` / `123456`) berhasil dengan `role = 'dosen'`, diarahkan ke `/dosen/beranda`, menampilkan sidebar dosen.
- [ ] Login staff TU (`stafftu@politeknik.ac.id` / `123456`) berhasil dengan `role = 'staff_tu'`, diarahkan ke `/staff/dashboard`, menampilkan sidebar staff.
- [ ] Akses rute `/dosen/*` dengan akun mahasiswa otomatis dicegah (HTTP 403 atau redirect dengan flash pesan penolakan).
- [ ] Skrip `php bin/smoke-test.php` mencatat rute otentikasi dan redirect dashboard berhasil lolos (status 200/302).

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi markup tampilan `app/Views/auth/login.php` atau `app/Views/components/sidebar-dosen.php`.
- Dilarang menambahkan kembali enum peran `verifikator` atau `penandatangan` pada kode aplikasi.
- Dilarang menulis raw SQL login di dalam `AuthController.php` (seluruh kueri wajib berada di `User.php`).
