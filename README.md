# 🚀 Panduan Setup Project SIGNET (PostgreSQL & Laragon)

**SIGNET (Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi)**  
Panduan instalasi, konfigurasi basis data PostgreSQL `signet_db` di Laragon, kredensial seeder uji, dan tata cara pengujian otomatis alur persuratan digital institusi.

---

## 📋 Prasyarat Sistem (Prerequisites)

Sebelum memulai, pastikan komputer Anda telah terinstal:
- **PHP** versi 8.2 atau lebih baru (disarankan PHP 8.2 / 8.3 / 8.4 melalui Laragon)
  - Ekstensi PHP yang wajib aktif: `pdo_pgsql`, `pgsql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `curl`
- **PostgreSQL** versi 14+ (melalui Laragon PostgreSQL atau PostgreSQL Server standalone di port `5432`)
- **Git**
- Web Browser modern (Chrome, Edge, Firefox)

---

## 🛠️ Langkah-Langkah Setup Lengkap

### Langkah 1: Clone Repository
Buka terminal (Git Bash, Command Prompt, atau PowerShell), lalu clone repository ke komputer Anda:
```bash
git clone https://github.com/DanarGdg/signet.git
cd signet
```

---

### Langkah 2: Aktifkan Ekstensi `pdo_pgsql` dan `pgsql` di PHP Laragon
1. Buka **Laragon** → klik **Menu** (ikon gerigi / klik kanan di panel Laragon) → **PHP** → **Extensions**.
2. Pastikan **`pdo_pgsql`** dan **`pgsql`** tercentang (aktif).
3. Alternatif manual: buka `php.ini` (via Laragon → **PHP** → **php.ini**), pastikan baris berikut tidak diberi tanda komentar (`;`):
   ```ini
   extension=pdo_pgsql
   extension=pgsql
   ```
4. Verifikasi melalui terminal:
   ```bash
   php -m | findstr pgsql
   ```
   Pastikan muncul `pdo_pgsql` dan `pgsql`.

---

### Langkah 3: Konfigurasi `.env` & Koneksi Database
Salin berkas `.env.example` menjadi `.env` di root direktori project:
```bash
copy .env.example .env
```
Sesuaikan isi `.env` untuk koneksi PostgreSQL lokal Anda:
```dotenv
DB_DRIVER=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=signet_db
DB_USERNAME=postgres
DB_PASSWORD=
```
Konfigurasi pada [config/database.php](config/database.php) membaca variabel dari `.env` secara otomatis.

---

### Langkah 4: Membuat & Memuat Database `signet_db` (Urutan Wajib)

> [!IMPORTANT]  
> Urutan pemuatan basis data PostgreSQL **wajib** mengikuti urutan:  
> **1. Skema (`database/schema.sql`) → 2. Objek PL/pgSQL (`database/plpgsql.sql`) → 3. Seeder (`database/seeds.sql`, dll.)**.

#### Opsi A: Melalui Terminal / `psql` CLI (Disarankan)
1. Pastikan layanan **PostgreSQL** sudah berjalan di Laragon pada port **`5432`**.
2. Buat basis data `signet_db`:
   ```bash
   psql -U postgres -h 127.0.0.1 -p 5432 -c "CREATE DATABASE signet_db;"
   ```
3. Muat skema, objek PL/pgSQL, dan seeder secara berurutan:
   ```bash
   psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/schema.sql
   psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/plpgsql.sql
   psql -U postgres -h 127.0.0.1 -p 5432 -d signet_db -f database/seeds.sql
   ```
   Atau gunakan skrip seeder PHP bawaan (`bin/run-seeder.php`):
   ```bash
   # Reset bersih hanya dengan data master minimal (tanpa dokumen/log demo, cocok untuk testing manual dari nol):
   php bin/run-seeder.php --fresh --master

   # Reset bersih lengkap dengan data master + data transaksional demo:
   php bin/run-seeder.php --fresh

   # Reset bersih lengkap + data skenario unit test (seeds_testing.sql):
   php bin/run-seeder.php --fresh --with-testing

   # Tambah data transaksional demo di atas data master yang sudah ada:
   php bin/run-seeder.php --demo
   ```
   *(Jalankan `php bin/run-seeder.php --help` untuk melihat seluruh opsi CLI).*

#### Opsi B: Melalui Klien GUI Laragon (HeidiSQL)
1. Buka **HeidiSQL** dari panel Laragon (klik tombol **Database**).
2. Buat sesi koneksi baru dengan pengaturan:
   - **Network type**: `PostgreSQL (TCP/IP)`
   - **Hostname / IP**: `127.0.0.1`
   - **User**: `postgres`
   - **Password**: *(kosongkan atau isi sesuai password PostgreSQL Anda)*
   - **Port**: `5432`
3. Klik **Open**, lalu buat database baru bernama **`signet_db`**.
4. Pilih database `signet_db`, buka menu **File → Run SQL file...** dan jalankan secara berurutan:
   1. `database/schema.sql`
   2. `database/plpgsql.sql`
   3. `database/seeds.sql`

---

### Langkah 5: Menjalankan Server Lokal

Aplikasi SIGNET dijalankan menggunakan **PHP Built-in Server** dengan menunjuk direktori `public` sebagai document root.

Buka terminal di root direktori project `signet`, lalu jalankan:
```bash
php -S localhost:8000 -t public
```

> [!IMPORTANT]  
> **Wajib menyertakan `-t public`** agar routing aplikasi dan aset statis (CSS, JS, gambar) dapat diakses dengan benar. Jangan jalankan server tanpa flag `-t public`.

Akses aplikasi melalui web browser di:  
👉 **[http://localhost:8000](http://localhost:8000)**

*(Untuk menghentikan server, tekan `Ctrl + C` di terminal).*

---

## 🔑 Akun Uji Coba Default (Seeder Credentials)

Berdasarkan Keputusan Arsitektur [ADR 0001](docs/adr/0001-harmonisasi-peran-pengguna-dan-pemisahan-tahapan-persetujuan.md), peran akun otentikasi diselaraskan menjadi **`mahasiswa`**, **`dosen`**, **`staff_tu`**, dan **`admin`**.

- Kata sandi (*password*) default untuk seluruh akun: **`password123`**
- PIN keamanan 6 digit tanda tangan default: **`123456`**

| Peran Sistem (Role) | Nama Pengguna / Jabatan | Email Login | NIM / NIP Login | Kata Sandi | Status |
|---|---|---|---|---|---|
| **Mahasiswa** | Danar Mahasiswa | `mahasiswa@politeknik.ac.id` | `4332301001` | `password123` | Aktif |
| **Staff TU** | Admin Prodi TI | `stafftu@politeknik.ac.id` | `198501012010121001` | `password123` | Aktif |
| **Dosen** *(Kaprodi / Verifikator)* | Bambang Warsuta, S.Kom., M.T.I. | `verifikator@politeknik.ac.id` | `197300781002045008` | `password123` | Aktif |
| **Dosen** *(Kajur / Penandatangan)* | Dr. Hata Maulana, S.Si., M.T. | `dosen@politeknik.ac.id` | `197905042006041002` | `password123` | Aktif |
| **Dosen** *(Pemohon Surat Dinas)* | Dr. Rina Kartika, M.Kom. | `rina.kartika@politeknik.ac.id` | `198204152008122001` | `password123` | Aktif |

> [!TIP]  
> Pada halaman login (`/login`), Anda dapat memasukkan **Email** ATAU **NIM/NIP** pada kolom isian pertama.

---

## 🧪 Pengujian Otomatis (Automated Testing)

SIGNET dilengkapi dengan runner pengujian mandiri di atas PostgreSQL `signet_db`:

### 1. Seluruh Pengujian Unit & Integrasi (`run-all-unit-tests.php`)
```bash
php bin/run-all-unit-tests.php
```

### 2. Pengujian State Machine & Alur Dokumen (`test-workflow.php`)
```bash
php bin/test-workflow.php
```

### 3. Pengujian Perutean Master Admin (`test-master-admin-routing.php`)
```bash
php bin/test-master-admin-routing.php
```

### 4. Pengujian Tampilan Dinamis (`test-dynamic-views.php`)
```bash
php bin/test-dynamic-views.php
```

### 5. Pengujian HTTP Route Smoke Test (`smoke-test.php`)
```bash
php bin/smoke-test.php
```

---

## 📁 Struktur Direktori Utama

```
signet/
├── app/
│   ├── Controllers/       # Controller logika MVC (Auth, Mahasiswa, Staff, Dosen, Admin, dll)
│   ├── Helpers/           # Utility helpers (Session, Flash, Validator, functions.php)
│   ├── Models/            # Model representasi data (Document, User, StaffSubmission, dll)
│   ├── Services/          # Layanan bisnis inti (DocumentWorkflow, LetterNumberService, dll)
│   └── Views/             # Tampilan PHP native (auth, mahasiswa, staff, dosen, admin, layouts)
├── bin/
│   ├── run-all-unit-tests.php         # Runner seluruh pengujian unit & integrasi
│   ├── run-single-test.php            # Runner satu berkas pengujian unit
│   ├── run-seeder.php                 # Runner seeder PostgreSQL
│   ├── smoke-test.php                 # Skrip pengujian mandiri rute HTTP GET
│   ├── test-dynamic-views.php         # Pengujian tampilan dinamis
│   ├── test-master-admin-routing.php  # Pengujian perutean Master Admin
│   └── test-workflow.php              # Pengujian otomatis state machine alur dokumen
├── config/
│   ├── app.php            # Pengaturan umum aplikasi
│   ├── database.php       # Konfigurasi koneksi PostgreSQL (membaca .env)
│   └── routes.php         # Definisi jalur URL dan middleware route guard
├── core/                  # Core MVC Engine (App, Router, Controller, Model, Database PDO)
├── database/
│   ├── schema.sql         # Single source of truth skema DDL PostgreSQL SIGNET
│   ├── plpgsql.sql        # Stored procedures, functions, dan triggers PL/pgSQL
│   └── seeds.sql          # Data seeder komprehensif (unit, user, kredensial, dokumen uji)
├── docs/
│   ├── adr/               # Architecture Decision Records (ADR)
│   └── db-redesign/       # Dokumentasi perancangan basis data & migration map
├── public/                # Document root server (index.php, css, js, assets, qrcodes)
└── storage/               # Direktori berkas dinamis (dokumen pengajuan, template, tanda tangan)
```

---

## ❓ Troubleshooting (Kendala Umum)

### 1. Pesan `"could not find driver"` atau `"SQLSTATE[08006]"`
- Pastikan ekstensi `pdo_pgsql` dan `pgsql` sudah aktif di PHP Laragon (`php -m | findstr pgsql`).
- Pastikan layanan **PostgreSQL** sudah berjalan di Laragon pada port **`5432`**.
- Periksa kembali `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada berkas `.env`.
- Pastikan basis data `signet_db` sudah dibuat dan dimuat berurutan: `database/schema.sql` → `database/plpgsql.sql` → `database/seeds.sql`.

### 2. Gagal Login dengan Kredensial Seeder Default
- Pastikan Anda telah memuat `database/seeds.sql` versi terbaru.
- Jika perlu reset data, muat ulang `schema.sql`, `plpgsql.sql`, dan `seeds.sql`.

### 3. Tampilan CSS / Aset Tidak Muncul (404 Not Found)
- Pastikan Anda menjalankan server tepat di root direktori project `signet` dengan menyertakan flag `-t public`:
  ```bash
  php -S localhost:8000 -t public
  ```
- Jika dijalankan tanpa `-t public`, berkas aset di dalam folder `public/` tidak akan terpanggil dan halaman akan kehilangan styling.
