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

Berdasarkan Keputusan Arsitektur [ADR-0001](docs/adr/0001-pemisahan-peran-pengguna-dan-penugasan-alur.md), peran akun otentikasi diselaraskan menjadi **`mahasiswa`**, **`dosen`**, **`staff_tu`**, dan **`admin`** (pada `database/seeds.sql` tercatat dengan nilai role **`master_admin`**).

- Kata sandi (*password*) default untuk seluruh akun: **`password123`**
- PIN keamanan 6 digit tanda tangan default: **`123456`**
- Total akun pada [`database/seeds.sql`](database/seeds.sql): **197 akun** (**66 Dosen**, **80 Mahasiswa**, **50 Staff TU**, dan **1 Master Admin**).

> [!TIP]  
> Pada halaman login (`/login`), Anda dapat memasukkan **Email** ATAU **NIM/NIP** pada kolom isian pertama.

### Akun Uji Cepat (Quick Start)

| Peran Sistem (Role) | Nama Pengguna / Jabatan | Email Login | NIM / NIP Login | Kata Sandi | Status |
|---|---|---|---|---|---|
| **Mahasiswa** | Danar Mahasiswa | `mahasiswa@politeknik.ac.id` | `4332301001` | `password123` | Aktif |
| **Staff TU** | Admin Prodi TI | `stafftu@politeknik.ac.id` | `198501012010121001` | `password123` | Aktif |
| **Dosen** *(Kaprodi / Verifikator)* | Bambang Warsuta, S.Kom., M.T.I. | `verifikator@politeknik.ac.id` | `197300781002045008` | `password123` | Aktif |
| **Dosen** *(Kajur / Penandatangan)* | Dr. Hata Maulana, S.Si., M.T. | `dosen@politeknik.ac.id` | `197905042006041002` | `password123` | Aktif |
| **Dosen** *(Pemohon Surat Dinas)* | Dr. Rina Kartika, M.Kom. | `rina.kartika@politeknik.ac.id` | `198204152008122001` | `password123` | Aktif |
| **Master Admin** | Aulia Rahma | `admin@politeknik.ac.id` | `198001012005011001` | `password123` | Aktif |

### Daftar Lengkap Akun Seeder (`database/seeds.sql`)

#### 1. Dosen (`dosen` — 66 Akun)

| No | Nama | Jabatan | Unit Akademik | Email Login | NIP Login | Status |
|---:|---|---|---|---|---|---|
| 1 | Bambang Warsuta, S.Kom., M.T.I. | Kepala Program Studi Teknik Informatika | D4 Teknik Informatika (`TI`) | `verifikator@politeknik.ac.id` | `197300781002045008` | Aktif |
| 2 | Dr. Hata Maulana, S.Si., M.T. | Ketua Jurusan Teknik Informatika dan Komputer | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `dosen@politeknik.ac.id` | `197905042006041002` | Aktif |
| 3 | Dr. Budi Santoso, M.T. | Dosen Penguji / Pembimbing | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `budi.santoso@politeknik.ac.id` | `197203031997021001` | Aktif |
| 4 | Ir. Hendra Wijaya, M.T. | Sekretaris Jurusan | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `hendra.wijaya@politeknik.ac.id` | `196808121994031002` | Aktif |
| 5 | Dr. Rina Kartika, M.Kom. | Dosen Jurusan TIK | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `rina.kartika@politeknik.ac.id` | `198204152008122001` | Aktif |
| 6 | Ratna Wulandari, M.T. | Dosen Jurusan TIK | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `ratna.wulandari@politeknik.ac.id` | `198607222010122002` | Aktif |
| 7 | Agus Prasetyo, M.Kom. | Dosen Jurusan TIK | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `agus.prasetyo@politeknik.ac.id` | `197911052005011003` | Aktif |
| 8 | Maya Anggraini, M.Kom. | Dosen Jurusan TIK | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `maya.anggraini@politeknik.ac.id` | `198403182008012004` | Aktif |
| 9 | Dr. Rina Wijaya, S.Kom., M.T. | Dosen Pengajar | D4 Teknik Informatika (`TI`) | `rina.wijaya@politeknik.ac.id` | `198705052012012005` | Aktif |
| 10 | Yusuf Hakim, S.T., M.Eng. | Dosen Pengajar | Jurusan Teknik Mesin (`JTM`) | `yusuf.hakim@politeknik.ac.id` | `198309092010011006` | Aktif |
| 11 | Sari Dewanti, S.Ak., M.Ak. | Dosen Pengajar | Jurusan Akuntansi (`JAK`) | `sari.dewanti@politeknik.ac.id` | `199101012016012007` | Aktif |
| 12 | Prof. Dr. Ir. Bambang Sugiarto, M.Eng. | Ketua Jurusan Teknik Mesin | Jurusan Teknik Mesin (`JTM`) | `kajur.jtm@politeknik.ac.id` | `197101011996031001` | Aktif |
| 13 | Dr. Ir. Kusumo Drajat, M.T. | Ketua Jurusan Teknik Sipil | Jurusan Teknik Sipil (`JTS`) | `kajur.jts@politeknik.ac.id` | `197202021997031002` | Aktif |
| 14 | Dr. Eng. Wahyu Wicaksono, S.T., M.T. | Ketua Jurusan Teknik Elektro | Jurusan Teknik Elektro (`JTE`) | `kajur.jte@politeknik.ac.id` | `197303031998031003` | Aktif |
| 15 | Dr. Sri Mulyani, S.E., M.Ak. | Ketua Jurusan Akuntansi | Jurusan Akuntansi (`JAK`) | `kajur.jak@politeknik.ac.id` | `197404041999032004` | Aktif |
| 16 | Drs. Triyono, M.M. | Ketua Jurusan Administrasi Niaga | Jurusan Administrasi Niaga (`JAN`) | `kajur.jan@politeknik.ac.id` | `197505052000031005` | Aktif |
| 17 | Drs. Heri Suprapto, M.Sn. | Ketua Jurusan Teknik Grafika dan Penerbitan | Jurusan Teknik Grafika dan Penerbitan (`JTGP`) | `kajur.jtgp@politeknik.ac.id` | `197606062001031006` | Aktif |
| 18 | Fajar Nugraha, S.T., M.T. | Sekretaris Jurusan Teknik Mesin | Jurusan Teknik Mesin (`JTM`) | `sekjur.jtm@politeknik.ac.id` | `197801152002121001` | Aktif |
| 19 | Anwar Sanusi, S.T., M.T. | Sekretaris Jurusan Teknik Sipil | Jurusan Teknik Sipil (`JTS`) | `sekjur.jts@politeknik.ac.id` | `197902162003121002` | Aktif |
| 20 | Imam Fachruddin, S.T., M.T. | Sekretaris Jurusan Teknik Elektro | Jurusan Teknik Elektro (`JTE`) | `sekjur.jte@politeknik.ac.id` | `198003172005011003` | Aktif |
| 21 | Nurul Hidayati, S.E., M.Si. | Sekretaris Jurusan Akuntansi | Jurusan Akuntansi (`JAK`) | `sekjur.jak@politeknik.ac.id` | `198104182006042004` | Aktif |
| 22 | Dedi Suryadi, S.Sos., M.AB. | Sekretaris Jurusan Administrasi Niaga | Jurusan Administrasi Niaga (`JAN`) | `sekjur.jan@politeknik.ac.id` | `198205192007011005` | Aktif |
| 23 | Ade Kurniawan, S.Sn., M.Ds. | Sekretaris Jurusan Teknik Grafika dan Penerbitan | Jurusan Teknik Grafika dan Penerbitan (`JTGP`) | `sekjur.jtgp@politeknik.ac.id` | `198306202008121006` | Aktif |
| 24 | Mira Rosalina, S.Pd., M.T. | Kepala Program Studi Teknik Multimedia Digital | D4 Teknik Multimedia Digital (`TMD`) | `kaprodi.tmd@politeknik.ac.id` | `198001012005012003` | Aktif |
| 25 | Susana Dwi Yulianti, M.Kom. | Kepala Program Studi Teknik Multimedia dan Jaringan | D4 Teknik Multimedia dan Jaringan (`TMJ`) | `kaprodi.tmj@politeknik.ac.id` | `198102022006021004` | Aktif |
| 26 | Iik Muhamad Malik Matin, S.Kom., M.T. | Kepala Program Studi Rekayasa Keamanan Siber | D4 Rekayasa Keamanan Siber (`RKS`) | `kaprodi.rks@politeknik.ac.id` | `199408202022031009` | Aktif |
| 27 | Eko Prasetyo, S.T., M.Kom. | Kepala Program Studi Teknik Komputer dan Jaringan | D1 Teknik Komputer dan Jaringan (`TKJ`) | `kaprodi.tkj@politeknik.ac.id` | `198304042008041006` | Aktif |
| 28 | Ir. Gatot Subroto, M.T. | Kepala Program Studi D3 Teknik Mesin | D3 Teknik Mesin (`D3-TM`) | `kaprodi.d3-tm@politeknik.ac.id` | `197701012002121201` | Aktif |
| 29 | Hadi Siswanto, S.T., M.T. | Kepala Program Studi D3 Teknik Konversi Energi | D3 Teknik Konversi Energi (`D3-TKE`) | `kaprodi.d3-tke@politeknik.ac.id` | `197802022003121202` | Aktif |
| 30 | Rahmat Hidayat, S.T., M.T. | Kepala Program Studi D3 Alat Berat | D3 Alat Berat (`D3-TAB`) | `kaprodi.d3-tab@politeknik.ac.id` | `197903032004121203` | Aktif |
| 31 | Dr. Arif Budiman, S.T., M.Eng. | Kepala Program Studi D4 Teknologi Rekayasa Manufaktur | D4 Teknologi Rekayasa Manufaktur (`D4-TRM`) | `kaprodi.d4-trm@politeknik.ac.id` | `198004042005011204` | Aktif |
| 32 | Dr. Suhendra, S.T., M.T. | Kepala Program Studi D4 Teknologi Rekayasa Pembangkit Energi | D4 Teknologi Rekayasa Pembangkit Energi (`D4-TRPE`) | `kaprodi.d4-trpe@politeknik.ac.id` | `198105052006021205` | Aktif |
| 33 | Dwi Cahyono, S.T., M.T. | Kepala Program Studi D4 Teknologi Rekayasa Konversi Energi | D4 Teknologi Rekayasa Konversi Energi (`D4-TRKE`) | `kaprodi.d4-trke@politeknik.ac.id` | `198206062007031206` | Aktif |
| 34 | Agus Riyanto, S.T., M.T. | Kepala Program Studi D4 Teknologi Rekayasa Pemeliharaan Alat Berat | D4 Teknologi Rekayasa Pemeliharaan Alat Berat (`D4-TRPAB`) | `kaprodi.d4-trpab@politeknik.ac.id` | `198307072008041207` | Aktif |
| 35 | Ir. Budi Darmawan, M.T. | Kepala Program Studi D3 Konstruksi Sipil | D3 Konstruksi Sipil (`D3-KS`) | `kaprodi.d3-ks@politeknik.ac.id` | `197808082003121208` | Aktif |
| 36 | Ir. Siti Rahayu, M.T. | Kepala Program Studi D3 Konstruksi Gedung | D3 Konstruksi Gedung (`D3-KG`) | `kaprodi.d3-kg@politeknik.ac.id` | `197909092004121209` | Aktif |
| 37 | Dr. Ir. Taufik Hidayat, M.T. | Kepala Program Studi D4 Teknik Perancangan Jalan dan Jembatan | D4 Teknik Perancangan Jalan dan Jembatan (`D4-TPJJ`) | `kaprodi.d4-tpjj@politeknik.ac.id` | `198010102005011210` | Aktif |
| 38 | Dr. Anita Indriani, S.T., M.T. | Kepala Program Studi D4 Teknik Konstruksi Gedung | D4 Teknik Konstruksi Gedung (`D4-TKG`) | `kaprodi.d4-tkg@politeknik.ac.id` | `198111112006021211` | Aktif |
| 39 | Hendra Sasongko, S.T., M.T. | Kepala Program Studi D3 Elektronika Industri | D3 Elektronika Industri (`D3-EI`) | `kaprodi.d3-ei@politeknik.ac.id` | `197812122003121212` | Aktif |
| 40 | Supriyadi, S.T., M.T. | Kepala Program Studi D3 Teknik Listrik | D3 Teknik Listrik (`D3-TL`) | `kaprodi.d3-tl@politeknik.ac.id` | `197901132004121213` | Aktif |
| 41 | Wahyudi, S.T., M.T. | Kepala Program Studi D3 Telekomunikasi | D3 Telekomunikasi (`D3-TEL`) | `kaprodi.d3-tel@politeknik.ac.id` | `198002142005011214` | Aktif |
| 42 | Dr. Kurniawan, S.T., M.Eng. | Kepala Program Studi D4 Instrumentasi Kontrol Industri | D4 Instrumentasi Kontrol Industri (`D4-IKI`) | `kaprodi.d4-iki@politeknik.ac.id` | `198103152006021215` | Aktif |
| 43 | Dr. Nugroho, S.T., M.T. | Kepala Program Studi D4 Teknik Otomasi Listrik Industri | D4 Teknik Otomasi Listrik Industri (`D4-TOLI`) | `kaprodi.d4-toli@politeknik.ac.id` | `198204162007031216` | Aktif |
| 44 | Budi Hartono, S.T., M.T. | Kepala Program Studi D4 Broadband Multimedia | D4 Broadband Multimedia (`D4-BM`) | `kaprodi.d4-bm@politeknik.ac.id` | `198305172008041217` | Aktif |
| 45 | Ratna Kusuma, S.E., M.Ak. | Kepala Program Studi D3 Akuntansi | D3 Akuntansi (`D3-AK`) | `kaprodi.d3-ak@politeknik.ac.id` | `197906182004122218` | Aktif |
| 46 | Endang Wahyuni, S.E., M.Si. | Kepala Program Studi D3 Keuangan dan Perbankan | D3 Keuangan dan Perbankan (`D3-KP`) | `kaprodi.d3-kp@politeknik.ac.id` | `198007192005012219` | Aktif |
| 47 | Dr. Rini Handayani, S.E., M.Ak. | Kepala Program Studi D4 Akuntansi Keuangan | D4 Akuntansi Keuangan (`D4-AK`) | `kaprodi.d4-ak@politeknik.ac.id` | `198108202006022220` | Aktif |
| 48 | Farida Aryani, S.E., M.M. | Kepala Program Studi D4 Keuangan dan Perbankan | D4 Keuangan dan Perbankan (`D4-KP`) | `kaprodi.d4-kp@politeknik.ac.id` | `198209212007032221` | Aktif |
| 49 | Ahmad Zaki, S.E., M.Sc. | Kepala Program Studi D4 Keuangan dan Perbankan Syariah | D4 Keuangan dan Perbankan Syariah (`D4-KPS`) | `kaprodi.d4-kps@politeknik.ac.id` | `198310222008042222` | Aktif |
| 50 | Diana Novita, S.E., M.Ak. | Kepala Program Studi D4 Manajemen Keuangan | D4 Manajemen Keuangan (`D4-MK`) | `kaprodi.d4-mk@politeknik.ac.id` | `198411232009052223` | Aktif |
| 51 | Yuniar Tri, S.E., M.M. | Kepala Program Studi D3 Manajemen Pemasaran (WNBK) | D3 Manajemen Pemasaran (WNBK) (`D3-MP-WNBK`) | `kaprodi.d3-mp-wnbk@politeknik.ac.id` | `198512242010062224` | Aktif |
| 52 | Mulyadi, S.Sos., M.Si. | Kepala Program Studi D3 Administrasi Bisnis | D3 Administrasi Bisnis (`D3-AB`) | `kaprodi.d3-ab@politeknik.ac.id` | `198001252005011225` | Aktif |
| 53 | Dr. Retno Widyaningsih, S.Sos., M.AB. | Kepala Program Studi D4 Administrasi Bisnis Terapan | D4 Administrasi Bisnis Terapan (`D4-ABT`) | `kaprodi.d4-abt@politeknik.ac.id` | `198102262006021226` | Aktif |
| 54 | Dra. Sri Utami, M.Par. | Kepala Program Studi D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE | D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE (`D4-MICE`) | `kaprodi.d4-mice@politeknik.ac.id` | `198203272007032227` | Aktif |
| 55 | Dr. Fitria Anggraini, S.Pd., M.Hum. | Kepala Program Studi D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional | D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional (`D4-BISPRO`) | `kaprodi.d4-bispro@politeknik.ac.id` | `198304282008042228` | Aktif |
| 56 | Wawan Gunawan, S.Sn., M.Ds. | Kepala Program Studi D3 Penerbitan | D3 Penerbitan (`D3-PNB`) | `kaprodi.d3-pnb@politeknik.ac.id` | `198005292005011229` | Aktif |
| 57 | Asep Saefullah, S.T., M.T. | Kepala Program Studi D3 Teknik Grafika | D3 Teknik Grafika (`D3-TG`) | `kaprodi.d3-tg@politeknik.ac.id` | `198106302006021230` | Aktif |
| 58 | Dr. Deden Rukman, S.Sn., M.Ds. | Kepala Program Studi D4 Desain Grafis | D4 Desain Grafis (`D4-DG`) | `kaprodi.d4-dg@politeknik.ac.id` | `198207312007031231` | Aktif |
| 59 | Dr. Ir. Rudi Hartono, M.T. | Kepala Program Studi D4 Teknologi Industri Cetak Kemasan | D4 Teknologi Industri Cetak Kemasan (`D4-TICK`) | `kaprodi.d4-tick@politeknik.ac.id` | `198308012008041232` | Aktif |
| 60 | Bambang Haryanto, S.T., M.Ds. | Kepala Program Studi D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi | D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi (`D4-TRCG3D`) | `kaprodi.d4-trcg3d@politeknik.ac.id` | `198409022009051233` | Aktif |
| 61 | Ir. Tri Mulyono, M.T. | Dosen Pengajar Mesin | Jurusan Teknik Mesin (`JTM`) | `dosen.jtm@politeknik.ac.id` | `198501012010011601` | Aktif |
| 62 | Ir. Hendro Susanto, M.T. | Dosen Pengajar Sipil | Jurusan Teknik Sipil (`JTS`) | `dosen.jts@politeknik.ac.id` | `198602022011011602` | Aktif |
| 63 | Teguh Wibowo, S.T., M.T. | Dosen Pengajar Elektro | Jurusan Teknik Elektro (`JTE`) | `dosen.jte@politeknik.ac.id` | `198703032012011603` | Aktif |
| 64 | Sri Wahyuni, S.E., M.Ak. | Dosen Pengajar Akuntansi | Jurusan Akuntansi (`JAK`) | `dosen.jak@politeknik.ac.id` | `198804042013012604` | Aktif |
| 65 | Rudi Permana, S.Sos., M.M. | Dosen Pengajar Administrasi Niaga | Jurusan Administrasi Niaga (`JAN`) | `dosen.jan@politeknik.ac.id` | `198905052014011605` | Aktif |
| 66 | Surya Saputra, S.Sn., M.Ds. | Dosen Pengajar Grafika | Jurusan Teknik Grafika dan Penerbitan (`JTGP`) | `dosen.jtgp@politeknik.ac.id` | `199006062015011606` | Aktif |

#### 2. Mahasiswa (`mahasiswa` — 80 Akun)

| No | Nama | Jabatan / Status Akademik | Program Studi | Semester / Kelas | Email Login | NIM Login | Status |
|---:|---|---|---|---:|---|---|---|
| 1 | Danar Mahasiswa | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 5 / 5C | `mahasiswa@politeknik.ac.id` | `4332301001` | Aktif |
| 2 | Ahmad Fauzi | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 5 / 5C | `demo1@politeknik.ac.id` | `4332301101` | Aktif |
| 3 | Dewi Lestari | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 5 / 5C | `demo2@politeknik.ac.id` | `4332301102` | Aktif |
| 4 | Rizki Pratama | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 5 / 5D | `demo3@politeknik.ac.id` | `4332301103` | Aktif |
| 5 | Bintang Ramadhan | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 3 / 3A | `mhs.ti.1@politeknik.ac.id` | `202400201` | Aktif |
| 6 | Annisa Wicaksono | Mahasiswa | D4 Teknik Informatika (`TI`) | Semester 5 / 5A | `mhs.ti.2@politeknik.ac.id` | `202400202` | Aktif |
| 7 | Dimas Aditya | Mahasiswa | D4 Teknik Multimedia Digital (`TMD`) | Semester 3 / 3A | `mhs.tmd.1@politeknik.ac.id` | `202400301` | Aktif |
| 8 | Nadya Hidayat | Mahasiswa | D4 Teknik Multimedia Digital (`TMD`) | Semester 5 / 5A | `mhs.tmd.2@politeknik.ac.id` | `202400302` | Aktif |
| 9 | Fikri Haikal | Mahasiswa | D4 Teknik Multimedia dan Jaringan (`TMJ`) | Semester 3 / 3A | `mhs.tmj.1@politeknik.ac.id` | `202400401` | Aktif |
| 10 | Tiara Saputra | Mahasiswa | D4 Teknik Multimedia dan Jaringan (`TMJ`) | Semester 5 / 5A | `mhs.tmj.2@politeknik.ac.id` | `202400402` | Aktif |
| 11 | Kevin Sanjaya | Mahasiswa | D4 Rekayasa Keamanan Siber (`RKS`) | Semester 3 / 3A | `mhs.rks.1@politeknik.ac.id` | `202400501` | Aktif |
| 12 | Putri Firmansyah | Mahasiswa | D4 Rekayasa Keamanan Siber (`RKS`) | Semester 5 / 5A | `mhs.rks.2@politeknik.ac.id` | `202400502` | Aktif |
| 13 | Ilham Pratama | Mahasiswa | D1 Teknik Komputer dan Jaringan (`TKJ`) | Semester 3 / 3A | `mhs.tkj.1@politeknik.ac.id` | `202400601` | Aktif |
| 14 | Salma Renaldi | Mahasiswa | D1 Teknik Komputer dan Jaringan (`TKJ`) | Semester 5 / 5A | `mhs.tkj.2@politeknik.ac.id` | `202400602` | Aktif |
| 15 | Bayu Wicaksono | Mahasiswa | D3 Teknik Mesin (`D3-TM`) | Semester 3 / 3A | `mhs.d3-tm.1@politeknik.ac.id` | `202420101` | Aktif |
| 16 | Sarah Maulana | Mahasiswa | D3 Teknik Mesin (`D3-TM`) | Semester 5 / 5A | `mhs.d3-tm.2@politeknik.ac.id` | `202420102` | Aktif |
| 17 | Rian Hidayat | Mahasiswa | D3 Teknik Konversi Energi (`D3-TKE`) | Semester 3 / 3A | `mhs.d3-tke.1@politeknik.ac.id` | `202420201` | Aktif |
| 18 | Gita Damara | Mahasiswa | D3 Teknik Konversi Energi (`D3-TKE`) | Semester 5 / 5A | `mhs.d3-tke.2@politeknik.ac.id` | `202420202` | Aktif |
| 19 | Surya Saputra | Mahasiswa | D3 Alat Berat (`D3-TAB`) | Semester 3 / 3A | `mhs.d3-tab.1@politeknik.ac.id` | `202420301` | Aktif |
| 20 | Maya Febian | Mahasiswa | D3 Alat Berat (`D3-TAB`) | Semester 5 / 5A | `mhs.d3-tab.2@politeknik.ac.id` | `202420302` | Aktif |
| 21 | Bagas Firmansyah | Mahasiswa | D4 Teknologi Rekayasa Manufaktur (`D4-TRM`) | Semester 3 / 3A | `mhs.d4-trm.1@politeknik.ac.id` | `202420401` | Aktif |
| 22 | Clarissa Kurniawan | Mahasiswa | D4 Teknologi Rekayasa Manufaktur (`D4-TRM`) | Semester 5 / 5A | `mhs.d4-trm.2@politeknik.ac.id` | `202420402` | Aktif |
| 23 | Aldy Renaldi | Mahasiswa | D4 Teknologi Rekayasa Pembangkit Energi (`D4-TRPE`) | Semester 3 / 3A | `mhs.d4-trpe.1@politeknik.ac.id` | `202420501` | Aktif |
| 24 | Vania Dirga | Mahasiswa | D4 Teknologi Rekayasa Pembangkit Energi (`D4-TRPE`) | Semester 5 / 5A | `mhs.d4-trpe.2@politeknik.ac.id` | `202420502` | Aktif |
| 25 | Farhan Maulana | Mahasiswa | D4 Teknologi Rekayasa Konversi Energi (`D4-TRKE`) | Semester 3 / 3A | `mhs.d4-trke.1@politeknik.ac.id` | `202420601` | Aktif |
| 26 | Jessica Dika | Mahasiswa | D4 Teknologi Rekayasa Konversi Energi (`D4-TRKE`) | Semester 5 / 5A | `mhs.d4-trke.2@politeknik.ac.id` | `202420602` | Aktif |
| 27 | Doni Damara | Mahasiswa | D4 Teknologi Rekayasa Pemeliharaan Alat Berat (`D4-TRPAB`) | Semester 3 / 3A | `mhs.d4-trpab.1@politeknik.ac.id` | `202420701` | Aktif |
| 28 | Shania Dewanto | Mahasiswa | D4 Teknologi Rekayasa Pemeliharaan Alat Berat (`D4-TRPAB`) | Semester 5 / 5A | `mhs.d4-trpab.2@politeknik.ac.id` | `202420702` | Aktif |
| 29 | Rizky Febian | Mahasiswa | D3 Konstruksi Sipil (`D3-KS`) | Semester 3 / 3A | `mhs.d3-ks.1@politeknik.ac.id` | `202420801` | Aktif |
| 30 | Chelsea Jerikho | Mahasiswa | D3 Konstruksi Sipil (`D3-KS`) | Semester 5 / 5A | `mhs.d3-ks.2@politeknik.ac.id` | `202420802` | Aktif |
| 31 | Taufik Kurniawan | Mahasiswa | D3 Konstruksi Gedung (`D3-KG`) | Semester 3 / 3A | `mhs.d3-kg.1@politeknik.ac.id` | `202420901` | Aktif |
| 32 | Amanda Bastian | Mahasiswa | D3 Konstruksi Gedung (`D3-KG`) | Semester 5 / 5A | `mhs.d3-kg.2@politeknik.ac.id` | `202420902` | Aktif |
| 33 | Gilang Dirga | Mahasiswa | D4 Teknik Perancangan Jalan dan Jembatan (`D4-TPJJ`) | Semester 3 / 3A | `mhs.d4-tpjj.1@politeknik.ac.id` | `202421001` | Aktif |
| 34 | Natasha Rahadian | Mahasiswa | D4 Teknik Perancangan Jalan dan Jembatan (`D4-TPJJ`) | Semester 5 / 5A | `mhs.d4-tpjj.2@politeknik.ac.id` | `202421002` | Aktif |
| 35 | Raditya Dika | Mahasiswa | D4 Teknik Konstruksi Gedung (`D4-TKG`) | Semester 3 / 3A | `mhs.d4-tkg.1@politeknik.ac.id` | `202421101` | Aktif |
| 36 | Raisa Uwais | Mahasiswa | D4 Teknik Konstruksi Gedung (`D4-TKG`) | Semester 5 / 5A | `mhs.d4-tkg.2@politeknik.ac.id` | `202421102` | Aktif |
| 37 | Rio Dewanto | Mahasiswa | D3 Elektronika Industri (`D3-EI`) | Semester 3 / 3A | `mhs.d3-ei.1@politeknik.ac.id` | `202421201` | Aktif |
| 38 | Isyana Taslim | Mahasiswa | D3 Elektronika Industri (`D3-EI`) | Semester 5 / 5A | `mhs.d3-ei.2@politeknik.ac.id` | `202421202` | Aktif |
| 39 | Chicco Jerikho | Mahasiswa | D3 Teknik Listrik (`D3-TL`) | Semester 3 / 3A | `mhs.d3-tl.1@politeknik.ac.id` | `202421301` | Aktif |
| 40 | Maudy Putra | Mahasiswa | D3 Teknik Listrik (`D3-TL`) | Semester 5 / 5A | `mhs.d3-tl.2@politeknik.ac.id` | `202421302` | Aktif |
| 41 | Vino Bastian | Mahasiswa | D3 Telekomunikasi (`D3-TEL`) | Semester 3 / 3A | `mhs.d3-tel.1@politeknik.ac.id` | `202421401` | Aktif |
| 42 | Pevita Oey | Mahasiswa | D3 Telekomunikasi (`D3-TEL`) | Semester 5 / 5A | `mhs.d3-tel.2@politeknik.ac.id` | `202421402` | Aktif |
| 43 | Reza Rahadian | Mahasiswa | D4 Instrumentasi Kontrol Industri (`D4-IKI`) | Semester 3 / 3A | `mhs.d4-iki.1@politeknik.ac.id` | `202421501` | Aktif |
| 44 | Prilly Wiyoko | Mahasiswa | D4 Instrumentasi Kontrol Industri (`D4-IKI`) | Semester 5 / 5A | `mhs.d4-iki.2@politeknik.ac.id` | `202421502` | Aktif |
| 45 | Iko Uwais | Mahasiswa | D4 Teknik Otomasi Listrik Industri (`D4-TOLI`) | Semester 3 / 3A | `mhs.d4-toli.1@politeknik.ac.id` | `202421601` | Aktif |
| 46 | Mikha Bayu | Mahasiswa | D4 Teknik Otomasi Listrik Industri (`D4-TOLI`) | Semester 5 / 5A | `mhs.d4-toli.2@politeknik.ac.id` | `202421602` | Aktif |
| 47 | Joe Taslim | Mahasiswa | D4 Broadband Multimedia (`D4-BM`) | Semester 3 / 3A | `mhs.d4-bm.1@politeknik.ac.id` | `202421701` | Aktif |
| 48 | Tatjana Aryasatya | Mahasiswa | D4 Broadband Multimedia (`D4-BM`) | Semester 5 / 5A | `mhs.d4-bm.2@politeknik.ac.id` | `202421702` | Aktif |
| 49 | Arifin Putra | Mahasiswa | D3 Akuntansi (`D3-AK`) | Semester 3 / 3A | `mhs.d3-ak.1@politeknik.ac.id` | `202421801` | Aktif |
| 50 | Laura Antara | Mahasiswa | D3 Akuntansi (`D3-AK`) | Semester 5 / 5A | `mhs.d3-ak.2@politeknik.ac.id` | `202421802` | Aktif |
| 51 | Morgan Oey | Mahasiswa | D3 Keuangan dan Perbankan (`D3-KP`) | Semester 3 / 3A | `mhs.d3-kp.1@politeknik.ac.id` | `202421901` | Aktif |
| 52 | Julie Sardi | Mahasiswa | D3 Keuangan dan Perbankan (`D3-KP`) | Semester 5 / 5A | `mhs.d3-kp.2@politeknik.ac.id` | `202421902` | Aktif |
| 53 | Dion Wiyoko | Mahasiswa | D4 Akuntansi Keuangan (`D4-AK`) | Semester 3 / 3A | `mhs.d4-ak.1@politeknik.ac.id` | `202422001` | Aktif |
| 54 | Dian Marten | Mahasiswa | D4 Akuntansi Keuangan (`D4-AK`) | Semester 5 / 5A | `mhs.d4-ak.2@politeknik.ac.id` | `202422002` | Aktif |
| 55 | Ario Bayu | Mahasiswa | D4 Keuangan dan Perbankan (`D4-KP`) | Semester 3 / 3A | `mhs.d4-kp.1@politeknik.ac.id` | `202422101` | Aktif |
| 56 | Adinia Sumargo | Mahasiswa | D4 Keuangan dan Perbankan (`D4-KP`) | Semester 5 / 5A | `mhs.d4-kp.2@politeknik.ac.id` | `202422102` | Aktif |
| 57 | Abimana Aryasatya | Mahasiswa | D4 Keuangan dan Perbankan Syariah (`D4-KPS`) | Semester 3 / 3A | `mhs.d4-kps.1@politeknik.ac.id` | `202422201` | Aktif |
| 58 | Tara William | Mahasiswa | D4 Keuangan dan Perbankan Syariah (`D4-KPS`) | Semester 5 / 5A | `mhs.d4-kps.2@politeknik.ac.id` | `202422202` | Aktif |
| 59 | Oka Antara | Mahasiswa | D4 Manajemen Keuangan (`D4-MK`) | Semester 3 / 3A | `mhs.d4-mk.1@politeknik.ac.id` | `202422301` | Aktif |
| 60 | Marsha Mananta | Mahasiswa | D4 Manajemen Keuangan (`D4-MK`) | Semester 5 / 5A | `mhs.d4-mk.2@politeknik.ac.id` | `202422302` | Aktif |
| 61 | Lukman Sardi | Mahasiswa | D3 Manajemen Pemasaran (WNBK) (`D3-MP-WNBK`) | Semester 3 / 3A | `mhs.d3-mp-wnbk.1@politeknik.ac.id` | `202422401` | Aktif |
| 62 | Eva Rompies | Mahasiswa | D3 Manajemen Pemasaran (WNBK) (`D3-MP-WNBK`) | Semester 5 / 5A | `mhs.d3-mp-wnbk.2@politeknik.ac.id` | `202422402` | Aktif |
| 63 | Gading Marten | Mahasiswa | D3 Administrasi Bisnis (`D3-AB`) | Semester 3 / 3A | `mhs.d3-ab.1@politeknik.ac.id` | `202422501` | Aktif |
| 64 | Sherina Taulany | Mahasiswa | D3 Administrasi Bisnis (`D3-AB`) | Semester 5 / 5A | `mhs.d3-ab.2@politeknik.ac.id` | `202422502` | Aktif |
| 65 | Denny Sumargo | Mahasiswa | D4 Administrasi Bisnis Terapan (`D4-ABT`) | Semester 3 / 3A | `mhs.d4-abt.1@politeknik.ac.id` | `202422601` | Aktif |
| 66 | Cinta Sutisna | Mahasiswa | D4 Administrasi Bisnis Terapan (`D4-ABT`) | Semester 5 / 5A | `mhs.d4-abt.2@politeknik.ac.id` | `202422602` | Aktif |
| 67 | Boy William | Mahasiswa | D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE (`D4-MICE`) | Semester 3 / 3A | `mhs.d4-mice.1@politeknik.ac.id` | `202422701` | Aktif |
| 68 | Enzy Patrio | Mahasiswa | D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE (`D4-MICE`) | Semester 5 / 5A | `mhs.d4-mice.2@politeknik.ac.id` | `202422702` | Aktif |
| 69 | Daniel Mananta | Mahasiswa | D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional (`D4-BISPRO`) | Semester 3 / 3A | `mhs.d4-bispro.1@politeknik.ac.id` | `202422801` | Aktif |
| 70 | Hesti Pancawati | Mahasiswa | D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional (`D4-BISPRO`) | Semester 5 / 5A | `mhs.d4-bispro.2@politeknik.ac.id` | `202422802` | Aktif |
| 71 | Vincent Rompies | Mahasiswa | D3 Penerbitan (`D3-PNB`) | Semester 3 / 3A | `mhs.d3-pnb.1@politeknik.ac.id` | `202422901` | Aktif |
| 72 | Desta Ramadhan | Mahasiswa | D3 Penerbitan (`D3-PNB`) | Semester 5 / 5A | `mhs.d3-pnb.2@politeknik.ac.id` | `202422902` | Aktif |
| 73 | Andre Taulany | Mahasiswa | D3 Teknik Grafika (`D3-TG`) | Semester 3 / 3A | `mhs.d3-tg.1@politeknik.ac.id` | `202423001` | Aktif |
| 74 | Ayu Aditya | Mahasiswa | D3 Teknik Grafika (`D3-TG`) | Semester 5 / 5A | `mhs.d3-tg.2@politeknik.ac.id` | `202423002` | Aktif |
| 75 | Sule Sutisna | Mahasiswa | D4 Desain Grafis (`D4-DG`) | Semester 3 / 3A | `mhs.d4-dg.1@politeknik.ac.id` | `202423101` | Aktif |
| 76 | Kiky Haikal | Mahasiswa | D4 Desain Grafis (`D4-DG`) | Semester 5 / 5A | `mhs.d4-dg.2@politeknik.ac.id` | `202423102` | Aktif |
| 77 | Parto Patrio | Mahasiswa | D4 Teknologi Industri Cetak Kemasan (`D4-TICK`) | Semester 3 / 3A | `mhs.d4-tick.1@politeknik.ac.id` | `202423201` | Aktif |
| 78 | Nunung Sanjaya | Mahasiswa | D4 Teknologi Industri Cetak Kemasan (`D4-TICK`) | Semester 5 / 5A | `mhs.d4-tick.2@politeknik.ac.id` | `202423202` | Aktif |
| 79 | Cak Lontong Pancawati | Mahasiswa | D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi (`D4-TRCG3D`) | Semester 3 / 3A | `mhs.d4-trcg3d.1@politeknik.ac.id` | `202423301` | Aktif |
| 80 | Soimah Pratama | Mahasiswa | D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi (`D4-TRCG3D`) | Semester 5 / 5A | `mhs.d4-trcg3d.2@politeknik.ac.id` | `202423302` | Aktif |

#### 3. Staff TU (`staff_tu` — 50 Akun)

| No | Nama | Jabatan / Kategori Layanan | Unit Akademik | Email Login | NIP Login | Status |
|---:|---|---|---|---|---|---|
| 1 | Admin Prodi Teknik Informatika | Layanan Akademik & Kemahasiswaan TI | D4 Teknik Informatika (`TI`) | `stafftu@politeknik.ac.id` | `198501012010121001` | Aktif |
| 2 | Rina Wulandari | Admin Prodi | D4 Teknik Informatika (`TI`) | `rina.wulandari@politeknik.ac.id` | `199001012015011001` | Aktif |
| 3 | Agus Setiawan | Admin Jurusan | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `agus.setiawan@politeknik.ac.id` | `198802022014011002` | Aktif |
| 4 | Maya Kartika | Admin Keuangan | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `maya.kartika@politeknik.ac.id` | `199203032018012003` | Aktif |
| 5 | Fajar Nugroho | Admin Prodi | D4 Teknik Multimedia Digital (`TMD`) | `fajar.nugroho@politeknik.ac.id` | `199404042020011004` | Nonaktif |
| 6 | Staff TU Jurusan Teknik Informatika dan Komputer | Admin Jurusan | Jurusan Teknik Informatika dan Komputer (`JTIK`) | `tu.jtik@politeknik.ac.id` | `199001012024011001` | Aktif |
| 7 | Staff TU Teknik Informatika | Admin Prodi | D4 Teknik Informatika (`TI`) | `tu.ti@politeknik.ac.id` | `199001012024011002` | Aktif |
| 8 | Staff TU Teknik Multimedia Digital | Admin Prodi | D4 Teknik Multimedia Digital (`TMD`) | `tu.tmd@politeknik.ac.id` | `199001012024011003` | Aktif |
| 9 | Staff TU Teknik Multimedia dan Jaringan | Admin Prodi | D4 Teknik Multimedia dan Jaringan (`TMJ`) | `tu.tmj@politeknik.ac.id` | `199001012024011004` | Aktif |
| 10 | Staff TU Rekayasa Keamanan Siber | Admin Prodi | D4 Rekayasa Keamanan Siber (`RKS`) | `tu.rks@politeknik.ac.id` | `199001012024011005` | Aktif |
| 11 | Staff TU Teknik Komputer dan Jaringan | Admin Prodi | D1 Teknik Komputer dan Jaringan (`TKJ`) | `tu.tkj@politeknik.ac.id` | `199001012024011006` | Aktif |
| 12 | Staff TU Jurusan Teknik Mesin | Admin Jurusan | Jurusan Teknik Mesin (`JTM`) | `tu.jtm@politeknik.ac.id` | `199001012024011101` | Aktif |
| 13 | Staff TU Teknik Mesin | Admin Prodi | D3 Teknik Mesin (`D3-TM`) | `tu.d3-tm@politeknik.ac.id` | `199001012024011201` | Aktif |
| 14 | Staff TU Teknik Konversi Energi | Admin Prodi | D3 Teknik Konversi Energi (`D3-TKE`) | `tu.d3-tke@politeknik.ac.id` | `199001012024011202` | Aktif |
| 15 | Staff TU Alat Berat | Admin Prodi | D3 Alat Berat (`D3-TAB`) | `tu.d3-tab@politeknik.ac.id` | `199001012024011203` | Aktif |
| 16 | Staff TU Teknologi Rekayasa Manufaktur | Admin Prodi | D4 Teknologi Rekayasa Manufaktur (`D4-TRM`) | `tu.d4-trm@politeknik.ac.id` | `199001012024011204` | Aktif |
| 17 | Staff TU Teknologi Rekayasa Pembangkit Energi | Admin Prodi | D4 Teknologi Rekayasa Pembangkit Energi (`D4-TRPE`) | `tu.d4-trpe@politeknik.ac.id` | `199001012024011205` | Aktif |
| 18 | Staff TU Teknologi Rekayasa Konversi Energi | Admin Prodi | D4 Teknologi Rekayasa Konversi Energi (`D4-TRKE`) | `tu.d4-trke@politeknik.ac.id` | `199001012024011206` | Aktif |
| 19 | Staff TU Teknologi Rekayasa Pemeliharaan Alat Berat | Admin Prodi | D4 Teknologi Rekayasa Pemeliharaan Alat Berat (`D4-TRPAB`) | `tu.d4-trpab@politeknik.ac.id` | `199001012024011207` | Aktif |
| 20 | Staff TU Jurusan Teknik Sipil | Admin Jurusan | Jurusan Teknik Sipil (`JTS`) | `tu.jts@politeknik.ac.id` | `199001012024011102` | Aktif |
| 21 | Staff TU Konstruksi Sipil | Admin Prodi | D3 Konstruksi Sipil (`D3-KS`) | `tu.d3-ks@politeknik.ac.id` | `199001012024011208` | Aktif |
| 22 | Staff TU Konstruksi Gedung | Admin Prodi | D3 Konstruksi Gedung (`D3-KG`) | `tu.d3-kg@politeknik.ac.id` | `199001012024011209` | Aktif |
| 23 | Staff TU Teknik Perancangan Jalan dan Jembatan | Admin Prodi | D4 Teknik Perancangan Jalan dan Jembatan (`D4-TPJJ`) | `tu.d4-tpjj@politeknik.ac.id` | `199001012024011210` | Aktif |
| 24 | Staff TU Teknik Konstruksi Gedung | Admin Prodi | D4 Teknik Konstruksi Gedung (`D4-TKG`) | `tu.d4-tkg@politeknik.ac.id` | `199001012024011211` | Aktif |
| 25 | Staff TU Jurusan Teknik Elektro | Admin Jurusan | Jurusan Teknik Elektro (`JTE`) | `tu.jte@politeknik.ac.id` | `199001012024011103` | Aktif |
| 26 | Staff TU Elektronika Industri | Admin Prodi | D3 Elektronika Industri (`D3-EI`) | `tu.d3-ei@politeknik.ac.id` | `199001012024011212` | Aktif |
| 27 | Staff TU Teknik Listrik | Admin Prodi | D3 Teknik Listrik (`D3-TL`) | `tu.d3-tl@politeknik.ac.id` | `199001012024011213` | Aktif |
| 28 | Staff TU Telekomunikasi | Admin Prodi | D3 Telekomunikasi (`D3-TEL`) | `tu.d3-tel@politeknik.ac.id` | `199001012024011214` | Aktif |
| 29 | Staff TU Instrumentasi Kontrol Industri | Admin Prodi | D4 Instrumentasi Kontrol Industri (`D4-IKI`) | `tu.d4-iki@politeknik.ac.id` | `199001012024011215` | Aktif |
| 30 | Staff TU Teknik Otomasi Listrik Industri | Admin Prodi | D4 Teknik Otomasi Listrik Industri (`D4-TOLI`) | `tu.d4-toli@politeknik.ac.id` | `199001012024011216` | Aktif |
| 31 | Staff TU Broadband Multimedia | Admin Prodi | D4 Broadband Multimedia (`D4-BM`) | `tu.d4-bm@politeknik.ac.id` | `199001012024011217` | Aktif |
| 32 | Staff TU Jurusan Akuntansi | Admin Jurusan | Jurusan Akuntansi (`JAK`) | `tu.jak@politeknik.ac.id` | `199001012024011104` | Aktif |
| 33 | Staff TU Akuntansi | Admin Prodi | D3 Akuntansi (`D3-AK`) | `tu.d3-ak@politeknik.ac.id` | `199001012024011218` | Aktif |
| 34 | Staff TU Keuangan dan Perbankan | Admin Prodi | D3 Keuangan dan Perbankan (`D3-KP`) | `tu.d3-kp@politeknik.ac.id` | `199001012024011219` | Aktif |
| 35 | Staff TU Akuntansi Keuangan | Admin Prodi | D4 Akuntansi Keuangan (`D4-AK`) | `tu.d4-ak@politeknik.ac.id` | `199001012024011220` | Aktif |
| 36 | Staff TU Keuangan dan Perbankan | Admin Prodi | D4 Keuangan dan Perbankan (`D4-KP`) | `tu.d4-kp@politeknik.ac.id` | `199001012024011221` | Aktif |
| 37 | Staff TU Keuangan dan Perbankan Syariah | Admin Prodi | D4 Keuangan dan Perbankan Syariah (`D4-KPS`) | `tu.d4-kps@politeknik.ac.id` | `199001012024011222` | Aktif |
| 38 | Staff TU Manajemen Keuangan | Admin Prodi | D4 Manajemen Keuangan (`D4-MK`) | `tu.d4-mk@politeknik.ac.id` | `199001012024011223` | Aktif |
| 39 | Staff TU Manajemen Pemasaran (WNBK) | Admin Prodi | D3 Manajemen Pemasaran (WNBK) (`D3-MP-WNBK`) | `tu.d3-mp-wnbk@politeknik.ac.id` | `199001012024011224` | Aktif |
| 40 | Staff TU Jurusan Administrasi Niaga | Admin Jurusan | Jurusan Administrasi Niaga (`JAN`) | `tu.jan@politeknik.ac.id` | `199001012024011105` | Aktif |
| 41 | Staff TU Administrasi Bisnis | Admin Prodi | D3 Administrasi Bisnis (`D3-AB`) | `tu.d3-ab@politeknik.ac.id` | `199001012024011225` | Aktif |
| 42 | Staff TU Administrasi Bisnis Terapan | Admin Prodi | D4 Administrasi Bisnis Terapan (`D4-ABT`) | `tu.d4-abt@politeknik.ac.id` | `199001012024011226` | Aktif |
| 43 | Staff TU Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE | Admin Prodi | D4 Usaha Jasa Konvensi, Perjalanan Insentif dan Pameran / MICE (`D4-MICE`) | `tu.d4-mice@politeknik.ac.id` | `199001012024011227` | Aktif |
| 44 | Staff TU Bahasa Inggris untuk Komunikasi Bisnis dan Profesional | Admin Prodi | D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional (`D4-BISPRO`) | `tu.d4-bispro@politeknik.ac.id` | `199001012024011228` | Aktif |
| 45 | Staff TU Jurusan Teknik Grafika dan Penerbitan | Admin Jurusan | Jurusan Teknik Grafika dan Penerbitan (`JTGP`) | `tu.jtgp@politeknik.ac.id` | `199001012024011106` | Aktif |
| 46 | Staff TU Penerbitan | Admin Prodi | D3 Penerbitan (`D3-PNB`) | `tu.d3-pnb@politeknik.ac.id` | `199001012024011229` | Aktif |
| 47 | Staff TU Teknik Grafika | Admin Prodi | D3 Teknik Grafika (`D3-TG`) | `tu.d3-tg@politeknik.ac.id` | `199001012024011230` | Aktif |
| 48 | Staff TU Desain Grafis | Admin Prodi | D4 Desain Grafis (`D4-DG`) | `tu.d4-dg@politeknik.ac.id` | `199001012024011231` | Aktif |
| 49 | Staff TU Teknologi Industri Cetak Kemasan | Admin Prodi | D4 Teknologi Industri Cetak Kemasan (`D4-TICK`) | `tu.d4-tick@politeknik.ac.id` | `199001012024011232` | Aktif |
| 50 | Staff TU Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi | Admin Prodi | D4 Teknologi Rekayasa Cetak Dan Grafis 3 Dimensi (`D4-TRCG3D`) | `tu.d4-trcg3d@politeknik.ac.id` | `199001012024011233` | Aktif |

#### 4. Master Admin (`master_admin` — 1 Akun)

| No | Nama | Jabatan | Email Login | NIP Login | Status |
|---:|---|---|---|---|---|
| 1 | Aulia Rahma | Master Admin | `admin@politeknik.ac.id` | `198001012005011001` | Aktif |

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

## 📚 Standar Kode dan Dokumentasi

Kontributor wajib membaca dokumen acuan berikut sebelum mengubah kode atau dokumentasi **SIGNET**:

- [Panduan Penulisan Kode (Coding Guidelines)](docs/CODING_GUIDELINES.md) — standar format PHP profil **K&R** ([ADR-0022](docs/adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md)), konvensi penamaan, arsitektur MVC/Service, standar JavaScript ES6, dan gerbang kualitas otomatis.
- [Kamus Istilah Domain (`GLOSSARY.md`)](GLOSSARY.md) — kosakata baku domain **SIGNET**.
- [Panduan dan Referensi Akun Pengujian (`TESTING_GUIDE.md`)](TESTING_GUIDE.md) — daftar akun uji dan skenario verifikasi lokal.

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
│   ├── CODING_GUIDELINES.md           # Panduan resmi penulisan kode dan kualitas SIGNET
│   ├── adr/                           # Architecture Decision Records (ADR)
│   └── db-redesign/                   # Dokumentasi perancangan basis data & migration map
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
