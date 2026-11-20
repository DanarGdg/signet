# 🚀 Panduan Setup Project SIGNET v2 (Setelah Clone)

**SIGNET (Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi) — Generasi ke-2 (v2)**  
Panduan instalasi, konfigurasi basis data `signet_v2`, kredensial seeder uji, dan tata cara pengujian otomatis alur persuratan digital institusi.

---

## 📋 Prasyarat Sistem (Prerequisites)

Sebelum memulai, pastikan komputer Anda telah terinstal:
- **PHP** versi 8.2 atau lebih baru (disarankan PHP 8.2 / 8.3 / 8.4)
  - Ekstensi PHP yang aktif: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `curl`
- **Node.js** versi **22.23.2** atau lebih baru (dibutuhkan untuk memindai penanda `{{ttd_saya}}` / `{{qr_verifikasi}}` dan menempelkan tanda tangan ke PDF)
- **MySQL** versi 8.0+ atau **MariaDB** versi 10.5+ (melalui Laragon, XAMPP, atau MySQL Server standalone)
- **Git**
- Web Browser modern (Chrome, Edge, Firefox)

> [!IMPORTANT]
> Fitur **Tanda Tangan Sendiri** (Mahasiswa & Dosen) memakai `pdf2json` di sisi Node.js.
> Tanpa Node.js dan dependensi npm, dokumen akan gagal dipindai dan penanda tidak akan terdeteksi.


---

## 🛠️ Langkah-Langkah Setup Lengkap

### Langkah 1: Clone Repository
Buka terminal (Git Bash, Command Prompt, atau PowerShell), lalu clone repository ke komputer Anda:
```bash
git clone https://github.com/DanarGdg/signet.git
cd signet
```

---

### Langkah 2: Instal Dependensi Node.js
Fitur pemindaian penanda dan penempelan tanda tangan pada PDF dijalankan oleh Node.js, sehingga dependensi npm wajib dipasang:
```bash
npm ci
```
> [!IMPORTANT]
> Gunakan `npm ci` (bukan `npm install`) agar versi paket sama persis dengan `package-lock.json`.
> `pdf2json` versi 4.x membutuhkan **Node.js 22.23.2+**; pada Node yang lebih lama proses pemindaian akan gagal.

---

### Langkah 3: Konfigurasi Koneksi Database
Buka file konfigurasi database di **`config/database.php`**:
```php
return [
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'port'      => 3306,
    'database'  => 'signet_v2', // Database SIGNET v2
    'username'  => 'root',
    'password'  => '', // Sesuaikan jika MySQL lokal Anda memiliki password
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    ...
];
```
> [!NOTE]  
> Jika menggunakan Laragon atau XAMPP default, username adalah `root` dan password kosong `''`. Pastikan nama database mengarah ke **`signet_v2`**.

---

### Langkah 4: Membuat & Mengimpor Database `signet_v2`

Sumber kebenaran tunggal (*single source of truth*) skema basis data institusi terpusat pada **`database/schema_v2.sql`** dan data awal pengujian pada **`database/seeds_v2.sql`**.

#### Opsi A: Melalui Terminal / CLI (Cepat & Disarankan)
1. Buka MySQL CLI dan buat database:
   ```sql
   CREATE DATABASE signet_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Impor struktur tabel (**`schema_v2.sql`**) dan data awal (**`seeds_v2.sql`**):
   ```bash
   mysql -u root signet_v2 < database/schema_v2.sql
   mysql -u root signet_v2 < database/seeds_v2.sql
   ```
   *(Tambahkan `-p` jika MySQL Anda menggunakan password: `mysql -u root -p signet_v2 < ...`)*

#### Opsi B: Melalui phpMyAdmin (Tampilan Grafis)
1. Buka browser dan akses **`http://localhost/phpmyadmin`**.
2. Klik tab **Databases / Basis data**, masukkan nama database: `signet_v2`, lalu klik **Create / Buat**.
3. Pilih database `signet_v2` di bilah kiri.
4. Klik tab **Import**:
   - Pilih file `database/schema_v2.sql` -> klik tombol **Import** di bagian bawah.
5. Ulangi untuk file seeder:
   - Pilih tab **Import** kembali -> pilih file `database/seeds_v2.sql` -> klik **Import**.

---

### Langkah 5: Menjalankan Server Lokal

Aplikasi SIGNET dijalankan secara eksklusif menggunakan **PHP Built-in Server** dengan menunjuk direktori `public` sebagai document root.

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

Berdasarkan Keputusan Arsitektur [ADR 0001](docs/adr/0001-harmonisasi-peran-pengguna-dan-pemisahan-tahapan-persetujuan.md), peran akun otentikasi diselaraskan menjadi 3 peran tunggal: **`mahasiswa`**, **`dosen`**, dan **`staff_tu`**. Tindakan verifikasi (ACC) dan tanda tangan digital ditangani oleh akun ber-role `dosen` berdasarkan penugasan tahapan dokumen.

- Kata sandi (*password*) default untuk seluruh akun: **`password123`**
- PIN keamanan 6 digit tanda tangan default: **`123456`**

| Peran Sistem (Role) | Nama Pengguna / Jabatan | Email Login | NIM / NIP Login | Kata Sandi | Status |
|---|---|---|---|---|---|
| **Mahasiswa** | Danar Mahasiswa | `mahasiswa@politeknik.ac.id` | `4332301001` | `password123` | Aktif |
| **Staff TU** | Admin Prodi TI | `stafftu@politeknik.ac.id` | `198501012010121001` | `password123` | Aktif |
| **Dosen** *(Kaprodi / Verifikator)* | Dr. Siti - Kaprodi TI | `verifikator@politeknik.ac.id` | `197505052003122002` | `password123` | Aktif |
| **Dosen** *(Kajur / Penandatangan)* | Prof. Ahmad - Kajur JTIK | `dosen@politeknik.ac.id` | `197002021998031001` | `password123` | Aktif |
| **Dosen** *(Pemohon Surat Dinas)* | Dr. Rina Kartika, M.Kom. | `rina.kartika@politeknik.ac.id` | `198204152008122001` | `password123` | Aktif |

> [!TIP]  
> Pada halaman login (`/login`), Anda dapat memasukkan **Email** ATAU **NIM/NIP** pada kolom isian pertama.

---

## 🧪 Pengujian Otomatis (Automated Testing)

SIGNET v2 dilengkapi dengan runner pengujian mandiri untuk menjamin keandalan *state machine*, integritas alur dokumen, dan ketersediaan seluruh rute HTTP.

### 1. Pengujian State Machine & Alur Dokumen (`test-workflow.php`)
Menguji siklus hidup dokumen penuh (pengajuan pejabat, persetujuan bertingkat, siklus revisi, penolakan & penarikan, rollback atomik saat kegagalan ttd, validasi PIN 6-digit, tanda tangan mandiri/self-sign, dan alokasi nomor surat resmi atomik):
```bash
php bin/test-workflow.php
```
*Ekspektasi: 10/10 skenario pengujian lolos (100% PASS).*

### 2. Pengujian HTTP Route Smoke Test (`smoke-test.php`)
Menguji seluruh 78 rute GET aplikasi di berbagai role pengguna (Guest, Mahasiswa, Staff TU, Dosen) untuk memastikan tidak ada rute yang mengalami kesalahan fatal (HTTP 500/Crash):
```bash
php bin/smoke-test.php
```
*Ekspektasi: 78/78 rute berstatus HTTP 200 atau 302 yang valid (100% PASS, 0 FAIL).*

---

## 📁 Struktur Direktori Utama

```
signet/
├── app/
│   ├── Controllers/       # Controller logika MVC (Auth, Mahasiswa, Staff, Dosen, dll)
│   ├── Helpers/           # Utility helpers (Session, Flash, Validator, functions.php)
│   ├── Models/            # Model representasi data v2 (Document, User, StaffSubmission, dll)
│   ├── Services/          # Layanan bisnis inti (DocumentWorkflow, LetterNumberService, dll)
│   └── Views/             # Tampilan PHP native preserved (auth, mahasiswa, staff, dosen, layouts)
├── bin/
│   ├── smoke-test.php     # Skrip pengujian mandiri 78 rute HTTP GET
│   └── test-workflow.php  # Pengujian otomatis state machine alur dokumen & nomor surat
├── config/
│   ├── app.php            # Pengaturan umum aplikasi
│   ├── database.php       # Konfigurasi koneksi MySQL (signet_v2)
│   └── routes.php         # Definisi jalur URL dan middleware route guard
├── core/                  # Core MVC Engine (App, Router, Controller, Model, Database PDO)
├── database/
│   ├── schema_v2.sql      # Single source of truth skema DDL SIGNET v2 (16 tabel & views)
│   └── seeds_v2.sql       # Data seeder komprehensif (unit, user, kredensial, dokumen uji, tiket)
├── docs/
│   ├── adr/               # Architecture Decision Records (ADR 0001 - 0009)
│   └── db-redesign/       # Dokumentasi perancangan basis data v2 & migration map
├── public/                # Document root server (index.php, css, js, assets, qrcodes)
└── storage/               # Direktori berkas dinamis (dokumen pengajuan, template, tanda tangan)
```

---

## ❓ Troubleshooting (Kendala Umum)

### 1. Pesan "Database connection failed / SQLSTATE[HY000]"
- Pastikan MySQL Service sudah berjalan di Laragon/XAMPP.
- Periksa kembali host, port, username, dan password pada [config/database.php](config/database.php).
- Pastikan basis data `signet_v2` sudah dibuat dan diimpor menggunakan `database/schema_v2.sql` dan `database/seeds_v2.sql`.

### 2. Gagal Login dengan Kredensial Seeder Default
- Pastikan Anda telah mengimpor berkas [database/seeds_v2.sql](database/seeds_v2.sql) versi terbaru.
- Jika sebelumnya pernah memodifikasi data, impor ulang kedua berkas:
  ```bash
  mysql -u root signet_v2 < database/schema_v2.sql
  mysql -u root signet_v2 < database/seeds_v2.sql
  ```

### 3. Tampilan CSS / Aset Tidak Muncul (404 Not Found)
- Pastikan Anda menjalankan server tepat di root direktori project `signet` dengan menyertakan flag `-t public`:
  ```bash
  php -S localhost:8000 -t public
  ```
- Jika dijalankan tanpa `-t public` (misal hanya `php -S localhost:8000`), berkas aset di dalam folder `public/` tidak akan terpanggil dan halaman akan kehilangan styling.
