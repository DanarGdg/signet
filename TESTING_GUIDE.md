# Panduan Database dan Akun Contoh SIGNET

Database awal SIGNET hanya menggunakan dua berkas SQL:

1. `database/schema.sql` untuk membuat struktur database.
2. `database/seeds.sql` untuk memasukkan data dasar PNJ dan akun contoh.

> **Peringatan:** `schema.sql` menghapus tabel yang sudah ada. Jalankan hanya pada database baru atau setelah membuat cadangan.

## Instalasi lokal

```powershell
mysql -u root -e "CREATE DATABASE db_signet CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root db_signet -e "source database/schema.sql; source database/seeds.sql;"
```

Kredensial contoh untuk semua akun di bawah ini: **`password123`**.
PIN tanda tangan contoh untuk mahasiswa dan dosen: **`123456`**. Spesimen gambar tanda tangan mengambil file `public/assets/images/contoh-tanda-tangan-resmi.png`.

| Peran | Email |
| --- | --- |
| Mahasiswa | `mahasiswa@politeknik.ac.id` |
| Staff TU / Admin Prodi | `stafftu@politeknik.ac.id` |
| Kaprodi Teknik Informatika | `verifikator@politeknik.ac.id` |
| Kajur JTIK | `dosen@politeknik.ac.id` |
| Master Admin | `admin@politeknik.ac.id` |

Akun Staff TU disertakan sebagai contoh tambahan agar alur pemeriksaan dokumen dasar dapat dicoba. Akun dan data dosen/staf lainnya dapat dibuat melalui Master Admin.

## Daftar jurusan dan program studi

Seed berisi 7 jurusan dan 40 program studi, berdasarkan halaman resmi Akademik dan Kemahasiswaan PNJ:
[Program Studi PNJ](https://akademik.pnj.ac.id/readmore/5e2016a01c6cc70c3069bd00/Program-Studi).

Program yang ditawarkan di beberapa kampus hanya dimasukkan sekali karena model unit akademik SIGNET belum memiliki kolom lokasi kampus. Nama historis yang sudah digantikan nama program baru tidak dibuat sebagai baris terpisah.

## Pemeriksaan instalasi

Jika MySQL dan ekstensi PDO MySQL tersedia:

```powershell
php bin/test-master-admin-routing.php
```

Skrip membuat database sementara, mengimpor `schema.sql`, menjalankan `seeds.sql` dua kali untuk memeriksa idempotensi, lalu menghapus database sementara. Nama database dapat diberikan sebagai argumen, dan harus mengandung kata `test`.
