# 01: Konfigurasi Koneksi .env, DSN pdo_pgsql UTF-8, dan Penyisipan RETURNING pada Core

**What to build:** Memungkinkan aplikasi membaca kredensial koneksi basis data PostgreSQL dari variabel lingkungan lokal (`.env`) dengan nilai bawaan ke `signet_db` pada port `5432`, membangun koneksi PDO `pgsql` dengan pengodean klien `UTF8` yang valid (tanpa atribut DSN khusus MySQL), menyiapkan basis data kosong `signet_db` bila belum tersedia di server PostgreSQL lokal, serta mengembalikan nilai kunci primer baris baru menggunakan klausa `RETURNING` pada metode simpan generik model dasar.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Konfigurasi basis data memuat nilai `DB_DRIVER`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dari berkas `.env` lokal bila ada, dengan nilai bawaan `pgsql`, `127.0.0.1`, `5432`, `signet_db`, dan `postgres`.
- [x] Templat contoh variabel lingkungan disediakan di repositori dan berkas `.env` lokal diabaikan pada daftar pengecualian kontrol versi.
- [x] Pembentukan DSN pada pengelola koneksi PDO menggunakan format yang valid untuk `pdo_pgsql` dengan *client encoding* `UTF8` tanpa atribut `charset=` yang menyebabkan kegagalan koneksi di PostgreSQL.
- [x] Basis data `signet_db` ber-encoding `UTF8` dipastikan tersedia pada layanan PostgreSQL lokal port `5432` dan koneksi PDO aplikasi berhasil tersambung tanpa error.
- [x] Metode pembuatan baris baru pada model dasar menggunakan klausa `RETURNING` pada kolom kunci primer tabel terkait dan mengembalikan ID baris yang baru disisipkan secara akurat di PostgreSQL.

## Comments

### Hasil Code Review
- **Status Review**: **PASS** (commit `f090090`). `.env.example`, `.gitignore`, `config/database.php`, `core/Database.php`, dan `core/Model.php` telah sesuai dengan spesifikasi dan standar repositori. Tidak diperlukan revisi kode pada tiket ini.
