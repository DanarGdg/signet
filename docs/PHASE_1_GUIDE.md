# 🚀 Panduan Eksekusi Teknis Fase 1: Foundation (Core MVC + Auth + Layout)
**Sistem Tanda Tangan Elektronik & Watermark (SIGNET)**

---

## 📌 Ringkasan Fase 1

Fase 1 menyediakan fondasi arsitektur bagi seluruh aplikasi SIGNET:
- **Core MVC Engine**: Autoloader PSR-4, Front Controller (`public/index.php`), Router dengan parameter dinamis, Base Controller, Base Model dengan PDO Singleton, Request & Response wrapper, dan Pipeline Middleware.
- **Database**: 13 tabel MySQL relational schema (`database/schema.sql`) dan seed data awal (`database/seeds.sql`) lengkap dengan BCRYPT password hash.
- **Keamanan & Helper**: Helper Session, Flash notification, Form Validator, XSS protection (`e()`), CSRF token generator, URL helpers (`base_url()`, `asset()`).
- **Design System CSS**: Presisi mengikuti token Figma (Primary Teal `#0C7D9E`, Font DM Sans, Yellow active bar `#FFCC00`, Card shadows, responsive drawer).
- **Layout & Komponen**: Master Layout `app.php` (Sidebar 266px + Topbar 74px + Content area 32px padding), Auth Layout `auth.php`, Public Layout `public.php`, dan komponen reusable (`alert`, `topbar`, `sidebar`, `modal`, `breadcrumb`).
- **Autentikasi Mahasiswa**: Form Login (email / NIM + kata sandi), Form Registrasi Mahasiswa (dengan pilihan Prodi), dan Logout.
- **Dashboard Starter**: Halaman dashboard mahasiswa dengan status indikator keamanan PIN dan spesimen tanda tangan.

---

## 🗺️ Alur Request (Request Lifecycle)

```
Browser -> .htaccess -> public/index.php -> Core\App::run()
   -> Core\Router::resolve()
   -> Core\Middleware::execute() (auth, guest, role guard)
   -> App\Controllers\XController::method()
   -> App\Models\XModel (via Core\Database PDO)
   -> Core\Controller::render() (buffer view ke dalam layout)
   -> Output HTML ke Browser
```

---

## 🔑 Akun Uji Coba Default (Seed Data)

Semua akun default menggunakan kata sandi: **`password123`**

| Role | Email | NIM / NIP | Status |
|------|-------|-----------|--------|
| **Mahasiswa** | `mahasiswa@politeknik.ac.id` | `4332301001` | Aktif |
| **Staff TU** | `stafftu@politeknik.ac.id` | `198501012010121001` | Aktif |
| **Verifikator** | `verifikator@politeknik.ac.id` | `197505052003122002` | Aktif |
| **Penandatangan** | `dosen@politeknik.ac.id` | `197002021998031001` | Aktif |

---

## 🧪 Langkah Pengujian Lokal (Local Testing)

### 1. Persiapan Database MySQL
Buka phpMyAdmin atau MySQL CLI di Laragon / XAMPP:
```sql
CREATE DATABASE IF NOT EXISTS signet_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
Import skema dan data awal:
- File DDL: `database/schema.sql`
- File Seeds: `database/seeds.sql`

Pastikan konfigurasi `config/database.php` sesuai dengan kredensial database lokal Anda (secara default `root` tanpa password di port `3306`).

### 2. Menjalankan Server Lokal

**Opsi A: Menggunakan Laragon / Apache VirtualHost (Direkomendasikan)**
- Masukkan folder `signet` ke dalam `C:\laragon\www\signet`
- Akses melalui browser: `http://signet.test` atau `http://localhost/signet`

**Opsi B: Menggunakan PHP Built-in Server**
Buka terminal di root direktori `signet`, lalu jalankan:
```bash
php -S localhost:8000 -t public
```
Akses melalui browser: `http://localhost:8000`

---

## 📋 Checklist Verifikasi Penerimaan

- [x] Autoloader PSR-4 native aktif tanpa dependency Composer eksternal.
- [x] URL Rewriting Apache (.htaccess) mengarahkan request ke `public/index.php`.
- [x] Koneksi Database MySQL PDO Singleton dengan mode error `ERRMODE_EXCEPTION`.
- [x] 13 Tabel Skema Database & Relasi Foreign Key.
- [x] Seed data awal 4 role pengguna & jurusan / prodi.
- [x] Form Login Mahasiswa dengan dukungan identifier Email maupun NIM.
- [x] Form Registrasi Mahasiswa dengan validasi keunikan NIM & Email.
- [x] Session & Flash message auto-hide setelah 5 detik.
- [x] Middleware route protection: tamu tidak bisa buka `/dashboard`, user login tidak bisa buka `/login`.
- [x] Layout Sidebar 266px warna Teal `#0C7D9E` dengan menu aktif bergaris kuning `#FFCC00`.
- [x] Topbar 74px dengan avatar, nama user, dan breadcrumb.
- [x] Halaman Error kustom 403 (Akses Ditolak) dan 404 (Halaman Tidak Ditemukan).
