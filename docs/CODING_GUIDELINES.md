# Panduan Penulisan Kode (Coding Guidelines) SIGNET

Dokumen ini menetapkan standar penulisan kode, struktur arsitektur, dokumentasi, dan pemeriksaan kualitas untuk proyek **SIGNET**. Seluruh kontributor dan agen AI wajib mengikuti panduan ini bersama [ADR-0022](adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md) dan kamus domain [GLOSSARY.md](../GLOSSARY.md).

---

## 1. Gaya Penulisan dan Pemformatan (Style & Formatting)

### 1.1 Konfigurasi Editor (`.editorconfig`)

Setiap editor wajib mengikuti berkas `.editorconfig` di root repositori:

- Gunakan encoding `UTF-8`.
- Gunakan indentasi **4 spasi** untuk berkas PHP, JavaScript, dan CSS (jangan gunakan tab).
- Hapus spasi kosong di akhir baris (*trailing whitespace*).
- Akhiri setiap berkas dengan satu baris baru (*final newline*).

### 1.2 Standar PHP (Profil PSR-12 dengan Kurung Kurawal K&R)

Sesuai [ADR-0022](adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md), **SIGNET** menerapkan aturan pemformatan PSR-12 dengan kurung kurawal **K&R** (kurung kurawal pembuka tetap di baris yang sama):

- Sertakan `declare(strict_types=1);` pada baris tepat setelah `<?php` di seluruh berkas PHP non-view (`app/Controllers/`, `app/Models/`, `app/Services/`, `app/Helpers/`, `core/`, `config/`).
- Letakkan kurung kurawal pembuka `{` di baris yang sama dengan deklarasi `class`, `interface`, `trait`, `method`, `function`, dan blok kendali (`if`, `foreach`, `try`).
- Gunakan 4 spasi per tingkat indentasi.
- Beri satu spasi setelah tanda koma pada daftar argumen dan elemen array.
- Urutkan deklarasi `use` secara alfabetis dan hapus impor yang tidak terpakai.
- Jangan sertakan tag tutup `?>` pada berkas PHP murni (non-view).
- Deklarasikan tipe parameter, tipe nilai kembalian, dan visibilitas (`public`, `protected`, `private`) secara eksplisit pada seluruh properti dan method.

```php
<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Document;
use InvalidArgumentException;

class SigningCredentialService {
    public function verifyPin(int $userId, string $pin): bool {
        if (strlen($pin) !== 6) {
            throw new InvalidArgumentException('PIN keamanan harus terdiri dari 6 digit.');
        }

        // Lanjutkan verifikasi hash PIN di sini.
        return true;
    }
}
```

### 1.3 Standar JavaScript Sisi Klien (ES6)

Seluruh skrip di `public/js/` wajib mengikuti standar ES6:

- Tulis `'use strict';` di awal berkas atau di awal fungsi pembungkus IIFE.
- Gunakan `const` secara default; gunakan `let` hanya ketika nilai variabel berubah.
- Larang penggunaan `var`.
- Gunakan indentasi 4 spasi dan titik koma `;` secara konsisten.
- Jangan tinggalkan komentar `TODO` data dummy atau kode yang dikomentari tanpa alasan aktif.

### 1.4 Standar View PHP dan CSS

- Jaga berkas di `app/Views/` tetap fokus pada tampilan HTML; hindari query database dan logika bisnis berat di dalam view.
- Gunakan tag pendek `<?= e($value) ?>` untuk mencetak teks dinamis agar aman dari XSS.
- Hindari penambahan atribut `style="..."` inline baru dan blok `<script>` besar di dalam view; tempatkan gaya di `public/css/` dan skrip di `public/js/`.

---

## 2. Konvensi Penamaan dan Kebijakan Bahasa (Naming Conventions)

Sesuai [ADR-0022](adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md), **SIGNET** menerapkan strategi penyelarasan bertahap tanpa merusak kontrak lama (*non-breaking gradual convergence*):

- **Kode baru**: Gunakan **Bahasa Inggris** yang deskriptif untuk seluruh identifier baru (nama class, method, fungsi, variabel, konstanta, kolom/tabel baru, dan segmen rute baru).
- **Kode lama**: Pertahankan nama class, tabel database, dan URL rute lama berbahasa Indonesia yang sudah terikat pada antarmuka atau unit test. Jangan mengganti nama secara massal tanpa spesifikasi migrasi tersendiri.
- **Istilah domain**: Gunakan istilah baku dari [GLOSSARY.md](../GLOSSARY.md) untuk dokumen, komentar, label domain, dan pengujian (misalnya **Mahasiswa**, **Dosen**, **Staff TU**, **Master Admin**, **Unit Akademik**, **Kredensial Penandatanganan**, **Tanda Tangan Mandiri**, **Penanda Sistem**, **Buku Besar Arsip**, dan **Log Audit**). Hindari kata terlarang pada daftar *Avoid* di `GLOSSARY.md`.

| Elemen | Konvensi | Contoh Benar |
|---|---|---|
| Class, Interface, Trait, Namespace | `PascalCase` | `App\Services\SelfSignService`, `UserSignatureCredential` |
| Method, Fungsi, Variabel, Properti PHP/JS | `camelCase` | `findByUserId()`, `$academicUnitId`, `verifyPin()` |
| Konstanta Class / Global | `UPPER_SNAKE_CASE` | `MAX_UPLOAD_BYTES`, `DEFAULT_PAGE_SIZE` |
| Tabel dan Kolom PostgreSQL | `snake_case` | `document_versions`, `applicant_academic_unit_id` |
| Berkas Aset JS / CSS dan URL Rute Baru | `kebab-case` | `public/js/signature-pad.js`, `/signing-credentials` |
| Berkas View PHP | `kebab-case` atau `snake_case` sesuai folder terkait | `app/Views/components/pin-form.php` |
| Berkas ADR | `NNNN-judul-ringkas-kebab-case.md` | `docs/adr/0022-standar-coding-guidelines-dan-gaya-penulisan.md` |

---

## 3. Struktur Proyek dan Pemisahan Layer (MVC + Service)

**SIGNET** menggunakan arsitektur MVC native PHP dengan layer Service tambahan:

| Direktori | Tanggung Jawab | Larangan |
|---|---|---|
| `core/` | Mesin framework (`App`, `Router`, `Controller`, `Model`, `Database`, `Middleware`, `Request`, `Response`). | Tidak menyimpan aturan bisnis spesifik domain surat. |
| `config/` | Konfigurasi aplikasi (`app.php`), koneksi PostgreSQL (`database.php`), dan daftar rute (`routes.php`). | Tidak mengeksekusi query bisnis atau logika kontrol alur. |
| `app/Controllers/` | Menerima request HTTP, memeriksa input dasar, memanggil Service/Model, lalu mengembalikan view, redirect, atau JSON. | **Dilarang** membuka koneksi `Database` langsung atau menulis query SQL mentah. |
| `app/Services/` | Mengatur logika bisnis lintas entitas, orkestrasi transaksi database, penomoran surat, dan pembubuhan tanda tangan. | Tidak merender HTML atau mengakses superglobal `$_POST`/`$_GET` secara langsung. |
| `app/Models/` | Membungkus akses data PostgreSQL (PDO prepared statements) dan pemetaan baris data per entitas. | Tidak mengirim respons HTTP, redirect, atau HTML. |
| `app/Helpers/` | Utilitas reusable lintas modul (`Session`, `Flash`, `Validator`, `FileUpload`, `AuditLog`, `PdfSigner`, `functions.php`). | Tidak menggantikan tanggung jawab Model atau Service bisnis. |
| `app/Views/` | Template HTML dan partial bersama (`components/`, `layouts/`, serta folder per peran). | Tidak memanggil query PDO langsung atau mengubah state database. |
| `public/` | Document root server (`index.php`, `css/`, `js/`, `assets/`, `qrcodes/`). | Tidak menyimpan kode bisnis atau kredensial. |
| `database/` | DDL utama (`schema.sql`), objek PL/pgSQL (`plpgsql.sql`), dan data seeder (`seeds.sql`, `seeds_testing.sql`). | Urutan pemuatan wajib: `schema.sql` -> `plpgsql.sql` -> `seeds.sql`. |
| `tests/` | Pengujian unit dan integrasi (`tests/Unit/`, `tests/Support/`). | Tidak bergantung pada detail implementasi privat. |
| `docs/` | Dokumentasi teknis, panduan ini, dan catatan keputusan arsitektur (`docs/adr/`). | Tidak menyimpang dari `GLOSSARY.md`. |

---

## 4. Prinsip Desain (SRP, DRY, KISS, YAGNI)

- **SRP (Single Responsibility Principle)**: Beri satu tanggung jawab utama pada setiap class dan method. Controller hanya mengurus HTTP; Model hanya mengurus akses data; Service mengurus orkestrasi proses bisnis.
- **DRY (Don't Repeat Yourself)**: Satukan logika dan tampilan yang berulang antar peran ke layanan, kelas dasar, atau partial view bersama. Contoh: Pengaturan **Kredensial Penandatanganan** dan modul **Tanda Tangan Mandiri** untuk **Mahasiswa** dan **Dosen** memakai komponen bersama yang menerima parameter konfigurasi per peran.
- **KISS (Keep It Simple, Stupid)**: Pilih solusi paling sederhana yang jelas dan langsung bekerja. Gunakan *early return* (guard clause) untuk mengurangi percabangan `if/else` yang bersarang dalam.
- **YAGNI (You Aren't Gonna Need It)**: Bangun hanya perilaku yang diminta spesifikasi atau tiket aktif. Jangan menambah abstraksi, konfigurasi, atau tabel yang belum memiliki kebutuhan nyata.

---

## 5. Dokumentasi, Komentar, dan Disiplin Bahasa Penulisan

### 5.1 Disiplin Bahasa Teknis

Aturan ini berlaku untuk seluruh dokumen Markdown, komentar kode, PHPDoc, dan pesan error:

- **Teks Bahasa Indonesia**: Gunakan **Bahasa Indonesia Teknis Sederhana** (adaptasi `asd-ste100-indonesian`):
  - Tulis kalimat pendek, bentuk aktif, dan pelaku yang jelas.
  - Gunakan kata kerja langsung (`memeriksa`, bukan `melakukan pemeriksaan`; `memvalidasi`, bukan `melakukan validasi`).
  - Tulis satu tindakan utama per kalimat instruksi dan gunakan daftar bernomor untuk langkah berurutan.
  - Pertahankan satu istilah untuk satu konsep sesuai [GLOSSARY.md](../GLOSSARY.md).
  - Hapus pengantar kosong, pengulangan, dan jargon yang tidak perlu.
- **Teks Bahasa Inggris**: Gunakan disiplin **ASD-STE100** (kalimat aktif, ringkas, satu makna per kata, dan tanpa kalimat berbelit).

### 5.2 Komentar Kode dan PHPDoc

- Tulis komentar untuk menjelaskan **alasan (*why*)** atau batasan bisnis penting, bukan mengulang sintaks kode (*what*).
- Sertakan PHPDoc pada method yang menerima atau mengembalikan struktur `array` asosiatif, melempar exception khusus, atau memiliki prasyarat bisnis non-trivial.
- Perbarui atau hapus komentar segera saat perilaku kode berubah; jangan biarkan komentar `TODO` usang tertinggal di repositori.
- Catat setiap keputusan arsitektur penting sebagai berkas ADR baru di `docs/adr/`.

---

## 6. Penanganan Error dan Pencatatan (Error Handling & Logging)

- Validasi seluruh input di awal aksi menggunakan `App\Helpers\Validator` atau guard clause eksplisit sebelum menjalankan proses inti.
- Kembalikan respons error sesuai jenis permintaan:
  - Untuk permintaan halaman HTML biasa, simpan pesan lewat `App\Helpers\Flash` lalu kirim respons redirect.
  - Untuk permintaan AJAX/JSON, kembalikan status HTTP yang tepat (`400`, `401`, `403`, `404`, `422`, `500`) dengan struktur JSON yang konsisten.
- Bungkus operasi tulis lintas tabel dalam transaksi PostgreSQL (`beginTransaction()`, `commit()`, dan `rollBack()` pada blok `catch`).
- Jangan abaikan exception dengan blok `catch (\Throwable $e) {}` kosong; catat galat atau kembalikan respons kegagalan yang jelas.
- Tulis pesan error yang lugas untuk pengguna tanpa membocorkan stack trace, query SQL, atau kredensial internal.
- Catat setiap mutasi status dokumen dan aksi keamanan penting ke **Log Audit** menggunakan `App\Helpers\AuditLog`.

---

## 7. Standar Keamanan (Security)

- **SQL Injection**: Seluruh query PostgreSQL wajib memakai PDO *prepared statements* dengan parameter terikat (`:param` atau `?`). Jangan pernah menyisipkan input pengguna langsung ke string SQL.
- **XSS (Cross-Site Scripting)**: Escape seluruh keluaran dinamis di berkas view dengan helper `e($value)`.
- **CSRF**: Sertakan `<?= csrf_field() ?>` pada setiap formulir mutasi (`POST`/`PUT`/`DELETE`) dan pastikan validasi token CSRF aktif.
- **Autentikasi dan Otorisasi**:
  - Pasang middleware `auth` dan `role:...` pada definisi rute di `config/routes.php`.
  - Validasi hak akses di backend berdasarkan peran akun, kepemilikan dokumen, dan **Lingkup Pemeriksaan** **Unit Akademik**. Jangan bergantung pada penyembunyian tombol di frontend.
- **Unggahan Berkas**: Gunakan `App\Helpers\FileUpload` untuk memeriksa ekstensi, tipe MIME aktual, dan batas ukuran berkas sebelum menyimpan file ke `storage/`.
- **Kredensial dan Rahasia**:
  - Simpan kata sandi dan PIN 6 digit **Kredensial Penandatanganan** hanya dalam bentuk hash kriptografis aman (`password_hash` / `password_verify`).
  - Simpan kredensial database dan konfigurasi sensitif di `.env` (gitignored), bukan di kode sumber atau berkas dokumentasi.

---

## 8. Standar Pengujian (Testing)

- Tulis pengujian yang memverifikasi **perilaku publik** (respons controller, kontrak layanan, mutasi data PostgreSQL, dan keluaran HTML), bukan detail internal implementasi.
- Gunakan istilah domain baku dari [GLOSSARY.md](../GLOSSARY.md) dalam nama pengujian dan skenario uji.
- Jalankan **pengujian unit terarah** pada setiap tiket menggunakan runner tunggal proyek:

```powershell
php bin/run-single-test.php tests/Unit/<NamaBerkasTest>.php
```

- Jalankan **rangkaian penuh** pada tiket regresi akhir atau sebelum menggabungkan cabang fitur besar:

```powershell
php bin/run-all-unit-tests.php
php bin/test-workflow.php
php bin/test-master-admin-routing.php
php bin/test-dynamic-views.php
php bin/smoke-test.php
```

- Gunakan [TESTING_GUIDE.md](../TESTING_GUIDE.md) sebagai referensi akun uji dan perintah reset basis data uji (`php bin/run-seeder.php --fresh --with-testing`).

---

## 9. Pengelolaan Dependensi (Dependency Management)

- Tetapkan kebutuhan versi minimum PHP `"php": ">=8.2"` pada `composer.json`.
- Gunakan pemetaan autoload PSR-4 (`App\\`, `Core\\`, `Tests\\`) di `composer.json`. Pertahankan autoloader bawaan di `core/App.php` sebagai cadangan jika autoloader Composer belum diperbarui.
- Pisahkan dependensi produksi (`require` / `dependencies`) dari perangkat pengembangan (`require-dev` / `devDependencies`).
- Sertakan pembaruan `composer.lock` dan `package-lock.json` setiap kali dependensi berubah agar versi paket seragam di seluruh mesin pengembang.
- Evaluasi kebutuhan sebelum menambah paket pihak ketiga baru; hindari paket duplikat atau tidak terawat.

---

## 10. Gerbang Kualitas Otomatis (Automated Quality Gates)

Proyek menyediakan perintah standar berikut untuk memverifikasi kepatuhan *Coding Guidelines* secara otomatis:

| Perintah | Perangkat | Fungsi |
|---|---|---|
| `composer lint` | `php-cs-fixer` (`--dry-run`) | Memeriksa format PHP profil **K&R** tanpa mengubah berkas. |
| `composer fix` | `php-cs-fixer` (`fix`) | Merapikan format PHP profil **K&R** secara otomatis. |
| `composer analyse` | `phpstan` (level 3 + baseline) | Mendeteksi galat tipe, properti hilang, dan pemanggilan tidak valid pada kode PHP baru maupun yang diubah. |
| `npm run lint:js` | `eslint` | Memeriksa kepatuhan ES6 (`const`/`let`, tanpa `var`, `'use strict'`, indentasi) pada `public/js/`. |
| `php bin/run-single-test.php <berkas>` | Runner unit test | Menjalankan satu berkas unit test terarah untuk modul yang terdampak. |
| `composer test` | `php bin/run-all-unit-tests.php` | Menjalankan seluruh rangkaian unit test dan integrasi. |

Jalankan urutan verifikasi standar sebelum membuat commit akhir pada tiket:

1. Jalankan `composer fix` jika Anda mengubah berkas PHP.
2. Jalankan `composer lint` untuk memverifikasi format PHP profil **K&R**.
3. Jalankan `composer analyse` untuk memastikan tidak ada galat baru di luar baseline.
4. Jalankan `npm run lint:js` jika Anda mengubah berkas JavaScript di `public/js/`.
5. Jalankan `php bin/run-single-test.php <berkas-uji-terkait>` untuk setiap modul yang berubah.

---

## 11. Daftar Periksa Review Sebelum Merge

Periksa seluruh butir berikut sebelum menggabungkan perubahan ke cabang integrasi atau `main`:

- [ ] Format PHP mematuhi kurung kurawal **K&R**, indentasi 4 spasi, dan `declare(strict_types=1)` (`composer lint` lulus).
- [ ] Analisis statis PHP tidak melaporkan galat baru (`composer analyse` lulus).
- [ ] Skrip JavaScript memakai ES6 (`const`/`let`, `'use strict'`, tanpa `var`) dan lolos `npm run lint:js`.
- [ ] Tidak ada koneksi database atau query SQL langsung di layer Controller.
- [ ] Tidak ada duplikasi logika atau tampilan yang seharusnya masuk layanan atau partial bersama.
- [ ] Seluruh query memakai PDO prepared statements, output view memakai `e()`, dan formulir mutasi menyertakan `csrf_field()`.
- [ ] Identifier kode baru memakai Bahasa Inggris yang konsisten; nama lama yang terikat kontrak tidak diubah sepihak.
- [ ] Seluruh dokumen, komentar, dan pesan error memakai **Bahasa Indonesia Teknis Sederhana** (atau **ASD-STE100** untuk Inggris) serta istilah baku [GLOSSARY.md](../GLOSSARY.md).
- [ ] Pengujian terarah lulus untuk modul yang berubah (dan rangkaian penuh lulus pada tiket regresi akhir).
- [ ] Tidak ada berkas sensitif (`.env`), berkas sampah, atau komentar `TODO` usang yang ikut ter-commit.
