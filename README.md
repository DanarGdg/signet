# 🚀 Panduan Setup Project SIGNET (Setelah Clone)

**SIGNET (Sistem Informasi Generasi & Tanda Tangan Elektronik Terintegrasi)**  
Panduan instalasi dan persiapan lingkungan pengembangan lokal bagi kolaborator setelah melakukan *clone* repository.

---

## 📋 Prasyarat Sistem (Prerequisites)

Sebelum memulai, pastikan komputer Anda telah terinstal:
- **PHP** versi 8.1 atau lebih baru (disarankan PHP 8.2 / 8.3 / 8.4)
  - Ekstensi PHP yang aktif: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `openssl`, `curl`
- **MySQL / MariaDB** (melalui Laragon, XAMPP, atau MySQL Server standalone)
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

### Langkah 2: Konfigurasi Koneksi Database
Buka file konfigurasi database di **`config/database.php`**:
```php
return [
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'port'      => 3306,
    'database'  => 'signet_db',
    'username'  => 'root',
    'password'  => '', // Sesuaikan jika MySQL lokal Anda memiliki password
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    ...
];
```
> [!NOTE]  
> Jika menggunakan Laragon atau XAMPP default, username adalah `root` dan password kosong `''`.

---

### Langkah 3: Membuat & Mengimpor Database

#### Opsi A: Melalui Terminal / CLI (Cepat)
1. Buka MySQL CLI dan buat database:
   ```sql
   CREATE DATABASE signet_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
2. Impor struktur tabel (**`schema.sql`**) dan data awal (**`seeds.sql`**):
   ```bash
   mysql -u root signet_db < database/schema.sql
   mysql -u root signet_db < database/seeds.sql
   ```
   *(Tambahkan `-p` jika MySQL Anda menggunakan password: `mysql -u root -p signet_db < ...`)*

#### Opsi B: Melalui phpMyAdmin (Tampilan Grafis)
1. Buka browser dan akses **`http://localhost/phpmyadmin`**.
2. Klik tab **Databases / Basis data**, masukkan nama database: `signet_db`, lalu klik **Create / Buat**.
3. Pilih database `signet_db` di bilah kiri.
4. Klik tab **Import**:
   - Pilih file `database/schema.sql` -> klik tombol **Import** di bawah.
5. Ulangi untuk file seeder:
   - Pilih tab **Import** kembali -> pilih file `database/seeds.sql` -> klik **Import**.

---

### Langkah 4: Menjalankan Server Lokal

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

Database seeder telah menyediakan 4 akun default untuk berbagai peran (role).  
Kata sandi default untuk seluruh akun seeder adalah: **`password123`**

| Peran (Role) | Email Login | NIM / NIP Login | Kata Sandi | Status |
|---|---|---|---|---|
| **Mahasiswa** | `mahasiswa@politeknik.ac.id` | `4332301001` | `password123` | Aktif |
| **Staff TU** | `stafftu@politeknik.ac.id` | `198501012010121001` | `password123` | Aktif |
| **Verifikator** | `verifikator@politeknik.ac.id` | `197505052003122002` | `password123` | Aktif |
| **Penandatangan (Dosen)** | `dosen@politeknik.ac.id` | `197002021998031001` | `password123` | Aktif |

> [!TIP]  
> Pada form login (`/login`), Anda dapat memasukkan **Email** ATAU **NIM/NIP** pada kolom isian pertama.

---

## 📁 Struktur Direktori Utama

```
signet/
├── app/
│   ├── Controllers/       # Controller logika aplikasi (Auth, Dashboard, dll)
│   ├── Helpers/           # Utility helpers (Session, Flash, Validator)
│   ├── Models/            # Model representasi data (User, AcademicUnit, dll)
│   └── Views/             # Tampilan Blade/PHP native (auth, dashboard, components, layouts)
├── config/
│   ├── app.php            # Pengaturan umum aplikasi
│   ├── database.php       # Konfigurasi koneksi MySQL
│   └── routes.php         # Definisi jalur URL dan middleware route guard
├── core/                  # Core MVC Engine (App, Router, Controller, Model, Database PDO)
├── database/
│   ├── schema.sql         # 13 Skema tabel DDL MySQL
│   └── seeds.sql          # Data awal seeder akun & unit akademik
├── docs/                  # Dokumentasi & panduan teknis proyek
├── public/                # Document root server (index.php, css, js, assets)
└── storage/               # Direktori penyimpanan unggahan berkas & tanda tangan
```

---

## ❓ Troubleshooting (Kendala Umum)

### 1. Pesan "Database connection failed / SQLSTATE[HY000]"
- Pastikan MySQL Service sudah berjalan di Laragon/XAMPP.
- Periksa kembali host, port, username, dan password pada [config/database.php](config/database.php).
- Pastikan database `signet_db` sudah dibuat di MySQL.

### 2. Gagal Login dengan Kredensial Seeder Default
- Pastikan Anda menggunakan file [database/seeds.sql](database/seeds.sql) versi terbaru dari repository (`git pull`).
- Jika Anda sebelumnya pernah mengimpor seeder lama, impor ulang file `database/seeds.sql` di MySQL atau jalankan query pembaruan:
  ```sql
  UPDATE users SET password = '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa' WHERE id IN (1, 2, 3, 4);
  ```

### 3. Tampilan CSS / Aset Tidak Muncul (404 Not Found)
- Pastikan Anda menjalankan server tepat di root direktori project `signet` dengan menyertakan flag `-t public`:
  ```bash
  php -S localhost:8000 -t public
  ```
- Jika dijalankan tanpa `-t public` (misal hanya `php -S localhost:8000`), berkas aset di dalam folder `public/` tidak akan terpanggil dan halaman akan kehilangan styling.
