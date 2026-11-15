# 08: Studio Tanda Tangan Mandiri (Self-Sign) & Pengelolaan Kredensial Pengguna

**Status:** ready-for-agent
**Blocked by:** 01: Harmonisasi Autentikasi, Role Akun & Navigasi Antarmuka, 02: Modul Alur Dokumen Terpadu (DocumentWorkflow) & Layanan Penomoran Surat Resmi

## Tujuan
Mengimplementasikan studio pembubuhan tanda tangan mandiri bagi Mahasiswa (`/self-sign/*`) dan Dosen (`/dosen/tanda-tangan-sendiri/*`) untuk dokumen kerja pribadi tanpa melalui tahapan verifikasi struktural, serta menyatukan pengelolaan kredensial keamanan (spesimen gambar tanda tangan visual dan kode PIN 6 digit) pada tabel ternormalisasi `user_signature_credentials` (ADR 0005).

## What to build
Sebagai Mahasiswa atau Dosen:
1. Pada menu Pengaturan (`/settings/*` untuk mahasiswa, `/dosen/pengaturan/*` untuk dosen):
   - Saya dapat mengatur atau mengganti kode PIN keamanan 6 digit saya (`POST .../pin/save`), yang disimpan dalam bentuk hash aman `password_hash()`.
   - Saya dapat menggambar spesimen tanda tangan visual pada kanvas digital atau mengunggah berkas PNG transparan (`POST .../signature/save`), yang tersimpan pada tabel `user_signature_credentials`.
2. Pada Studio Tanda Tangan Mandiri (`/self-sign` atau `/dosen/tanda-tangan-sendiri`):
   - Saya dapat melihat riwayat dokumen yang pernah saya sahkan sendiri.
   - Saya dapat membuka halaman studio (`/create`), mengunggah berkas PDF mandiri (`POST .../upload`), memosisikan tanda tangan visual pada pratinjau halaman PDF, memvalidasi PIN 6 digit saya (`POST .../verify-pin`), dan mengeksekusi tanda tangan (`POST .../sign`).
3. Sistem mencatat dokumen dengan `route_type = 'mandiri'`, `status = 'signed'`, mencatat rekaman di tabel `signatures` dengan `signature_type = 'self'`, dan menandai berkas final tanpa memerlukan alokasi nomor surat resmi prodi.

## Route / Halaman yang Harus Lolos
- `GET /self-sign` & `GET /self-sign/create`
- `POST /self-sign/upload`
- `POST /self-sign/verify-pin`
- `POST /self-sign/sign`
- `GET /dosen/tanda-tangan-sendiri` & `GET /dosen/tanda-tangan-sendiri/create`
- `POST /dosen/tanda-tangan-sendiri/upload`
- `POST /dosen/tanda-tangan-sendiri/verify-pin`
- `POST /dosen/tanda-tangan-sendiri/sign`
- `GET /settings/signature` & `POST /settings/signature/save` & `POST /settings/signature/delete`
- `GET /settings/pin` & `POST /settings/pin/save`
- `GET /dosen/pengaturan/tanda-tangan` & `POST /dosen/pengaturan/tanda-tangan/save` & `POST /dosen/pengaturan/tanda-tangan/delete`
- `GET /dosen/pengaturan/keamanan-pin` & `POST /dosen/pengaturan/keamanan-pin/save`

## File yang Diubah
1. `app/Controllers/Mahasiswa/SelfSignController.php` — Menangani alur wizard tanda tangan mandiri mahasiswa (unggah, validasi PIN, penandatanganan mandiri via `DocumentWorkflow::executeSelfSign`).
2. `app/Controllers/Dosen/SelfSignController.php` — Menangani alur wizard tanda tangan mandiri dosen.
3. `app/Controllers/SettingsController.php` — Pengaturan spesimen tanda tangan dan PIN untuk akun mahasiswa.
4. `app/Controllers/Dosen/SettingsController.php` — Pengaturan spesimen tanda tangan dan PIN untuk akun dosen.
5. `app/Models/UserSignatureCredential.php` (file baru) — Model penanganan data kredensial tabel `user_signature_credentials` (simpan spesimen, simpan PIN hash, verifikasi PIN).
6. `app/Models/User.php` — Penyesuaian delegasi pemanggilan kredensial tanda tangan dan PIN ke model kredensial.

## Query Rujukan & Traceability
- **Rujukan Query:** `docs/db-redesign/04-screen-queries.sql` Bagian 1, LAYAR 6 (Kueri 6.2 Validasi Kesiapan Spesimen & PIN Pengguna, baris 508–528).
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 1.9, 1.10, 1.11, 2.6, 2.7.
- **Rujukan ADR:** [0005-tabel-mandiri-kredensial-tanda-tangan.md](file:///d:/kuliah/semester%203/PBL%20ETTD/codes/signet/docs/adr/0005-tabel-mandiri-kredensial-tanda-tangan.md).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l` lolos pada keenam berkas yang diubah/dibuat.
- [ ] Buka pengaturan PIN (`/settings/pin` atau `/dosen/pengaturan/keamanan-pin`), simpan PIN baru 6 digit (misal `654321`): data `pin_hash` berhasil terbarui di tabel `user_signature_credentials`.
- [ ] Buka pengaturan tanda tangan, unggah atau gambar tanda tangan: data `signature_image` terbarui di tabel `user_signature_credentials`.
- [ ] Buka `/self-sign/create` dengan login `mahasiswa@politeknik.ac.id`, unggah berkas PDF uji coba, masukkan PIN, dan lakukan tanda tangan mandiri:
  - Berkas PDF baru bertanda tangan tersimpan.
  - Tabel `documents` memiliki baris baru berstatus langsung `signed` dengan `route_type = 'mandiri'`.
  - Tabel `signatures` memiliki baris bukti tanda tangan bertipe `self` untuk `user_id = 1`.
  - Dokumen muncul pada daftar riwayat tanda tangan mandiri mahasiswa.
- [ ] Alur yang sama berhasil dieksekusi oleh akun dosen pada `/dosen/tanda-tangan-sendiri/create`.
- [ ] Skrip `php bin/smoke-test.php` mencatat seluruh rute GET self-sign dan settings berstatus HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/mahasiswa/self-sign/*.php`, `app/Views/dosen/self-sign/*.php`, `app/Views/settings/*.php`, `app/Views/dosen/settings/*.php`.
- Dilarang menyimpan kolom `signature_image` atau `pin_hash` pada tabel `students` atau `lecturers` (wajib di `user_signature_credentials` per ADR 0005).
- Tanda tangan mandiri tidak boleh meminta pengesahan verifikator/penandatangan atau mengalokasikan nomor surat resmi institusi.
