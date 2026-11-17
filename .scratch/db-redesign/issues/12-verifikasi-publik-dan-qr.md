# 12: Verifikasi Publik Dokumen & Validasi Keabsahan Kode QR

**Status:** completed
**Blocked by:** 07: Dosen: Perlu Tindakan, Telaah Berkas, Persetujuan (ACC) & Tanda Tangan Pejabat, 08: Studio Tanda Tangan Mandiri (Self-Sign) & Pengelolaan Kredensial Pengguna

## Tujuan
Mengimplementasikan modul verifikasi keabsahan dokumen persuratan institusi pada antarmuka publik (`/verification` dan `POST /verification/check`) melalui pencarian kode pelacakan pengajuan (`submission_code`), nomor surat resmi institusi (`letter_number`), atau kode hash stempel digital (`signature_hash`) terhadap basis data `signet_v2`, membuktikan keaslian surat akademik secara transparan kepada pihak eksternal atau pemindai kode QR.

## What to build
Sebagai Pemeriksa Dokumen atau Pihak Luar (Tamu/Publik):
1. Saya dapat membuka halaman verifikasi dokumen (`/verification`) tanpa harus login ke sistem.
2. Saya dapat memasukkan kode pelacakan (misal `PGJ-2026-0101`), nomor surat resmi (misal `042/PL27.15/KM/2026`), atau memindai kode QR yang tertera pada berkas PDF.
3. Saat formulir verifikasi dikirimkan (`POST /verification/check`):
   - Jika dokumen valid dan telah disahkan (`status = 'signed'`), sistem menampilkan kartu status **DOKUMEN ASLI & TERVERIFIKASI**, memuat judul dokumen, nama pemohon, nomor surat resmi, nama pejabat penandatangan, tanggal penandatanganan, serta stempel keabsahan.
   - Jika dokumen masih dalam proses atau dibatalkan, sistem menampilkan status dokumen terkini.
   - Jika kode tidak ditemukan pada basis data, sistem menampilkan kartu peringatan bahwa dokumen tidak terdaftar pada repositori resmi institusi.

## Route / Halaman yang Harus Lolos
- `GET /verification` (halaman form verifikasi publik)
- `POST /verification/check` (pemeriksaan keabsahan dokumen)

## File yang Diubah
1. `app/Controllers/VerificationController.php` — Menangani sanitasi input kode verifikasi, eksekusi kueri pemeriksaan ke model, dan penyiapan data verifikasi untuk view.
2. `app/Models/Document.php` — Menambahkan/menyesuaikan method `verifyPublicDocument` untuk mencocokkan `submission_code`, `letter_number`, atau `signature_hash` ke tabel `documents`, `signatures`, `letter_numbers`, `document_approval_steps`, serta data pejabat.
3. `app/Helpers/QrCodeHelper.php` (atau helper verifikasi terkait) — Menyesuaikan pembuatan URL verifikasi QR code ke skema v2.
4. `config/routes.php` — Menghapus middleware `auth` pada rute `/verification` dan `/verification/check` agar dapat diakses oleh publik/guest tanpa sesi login (telah dikonfirmasi user).

## Query Rujukan & Traceability
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 5 (Verifikasi Dokumen & QR Code Publik).
- **Rujukan Spek:** `.scratch/db-redesign/spec.md` Bagian "User Stories" -> Poin 43 (Tamu / Publik).

## Kriteria Selesai (Acceptance Criteria)
- [x] `php -l` lolos pada seluruh berkas yang dimodifikasi.
- [x] Buka `/verification` di browser: form verifikasi dokumen tampil dengan input pencarian kode.
- [x] Masukkan kode pengajuan resmi `PGJ-2026-0101` atau nomor surat `042/PL27.15/KM/2026`: sistem menampilkan detail surat keterangan aktif kuliah milik Danar Mahasiswa yang sah ditandatangani oleh Prof. Ahmad (Kajur JTIK).
- [x] Masukkan kode acak yang tidak ada (misal `DOC-PALS-9999`): sistem menampilkan kartu peringatan bahwa dokumen tidak ditemukan di repositori institusi.
- [x] Verifikasi juga berhasil mengenali dokumen bertanda tangan mandiri (tipe `mandiri`) dari tabel `signatures`.
- [x] Skrip `php bin/smoke-test.php` memastikan rute `GET /verification` lolos dengan status HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/verification/*.php`.
- Halaman verifikasi publik tidak boleh mewajibkan sesi login (`guest` atau tanpa middleware `auth`).
- Dilarang membocorkan data pribadi yang bersifat rahasia (seperti hash PIN atau kata sandi) pada respons verifikasi publik.

---

## Ringkasan Implementasi

### Apa yang Diubah
1. **`app/Helpers/QrCodeHelper.php`**:
   - Dibuat helper baru untuk pembuatan URL verifikasi dokumen publik (`getVerificationUrl`) dan formatting payload QR code resmi institusi (`formatQrPayload`) berbasis skema v2.
2. **`app/Models/Document.php`**:
   - Ditambahkan method `verifyPublicDocument(string $code): ?array` yang mendukung pencarian via `submission_code`, `letter_number` (pada tabel `documents` maupun `letter_numbers`), dan `signature_hash` (pada tabel `signatures`). Query menyatukan relasi ke pemohon (mahasiswa/dosen/staf), unit akademik, tahapan pengesahan (`document_approval_steps`), dan data pejabat penandatangan (`lecturers`), tanpa mengekspos hash PIN atau data sensitif.
   - Method `findForVerification(string $code)` dialiaskan ke `verifyPublicDocument` untuk backwards compatibility.
3. **`app/Controllers/VerificationController.php`**:
   - Menghubungkan controller ke `verifyPublicDocument()`.
   - Mengambil parameter kode verifikasi dari query string GET (untuk pembacaan URL scan QR code langsung) maupun body formulir POST.
   - Mendukung sanitasi kode serta deteksi tipe status dokumen (`valid_official`, `valid_self_sign`, `valid_lecturer`, `tampered`, `not_found`).
   - Menyediakan layout aman untuk tamu (`guest`) jika belum login.
4. **`config/routes.php`**:
   - Menghapus middleware `auth` dari rute `GET /verification` dan `POST /verification/check` sehingga publik/tamu dapat mengakses halaman verifikasi tanpa login.

### Hasil Tes
1. **Linter Syntax (`php -l`)**:
   - `app/Helpers/QrCodeHelper.php` -> No syntax errors detected.
   - `app/Models/Document.php` -> No syntax errors detected.
   - `app/Controllers/VerificationController.php` -> No syntax errors detected.
   - `config/routes.php` -> No syntax errors detected.
2. **Smoke Test (`php bin/smoke-test.php`)**:
   - Sebelum implementasi: 78/78 rute lolos (100.0%), rute `/verification` diuji dengan role `mahasiswa`.
   - Sesudah implementasi: 78/78 rute lolos (100.0%), rute `/verification` kini diuji dengan role `guest` (publik) dan lolos HTTP 200 OK.
3. **Pengujian Verifikasi HTTP**:
   - `PGJ-2026-0101` -> HTTP 200 OK, terverifikasi Dokumen Asli ("Surat Keterangan Aktif Kuliah (Resmi)").
   - `042/PL27.15/KM/2026` -> HTTP 200 OK, terverifikasi Dokumen Asli milik Danar Mahasiswa ditandatangani Prof. Ahmad.
   - `DOC-PALS-9999` -> HTTP 200 OK, terdeteksi status "Dokumen tidak valid atau tidak ditemukan".
   - `MND-2026-0099` (tanda tangan mandiri) -> HTTP 200 OK, terdeteksi Dokumen Asli dengan badge "Tanda tangan sendiri".
   - URL QR Code `http://localhost:8000/verification?code=PGJ-2026-0101` -> Berhasil diekstrak dan diverifikasi secara langsung.

### Yang Belum Selesai
- Tidak ada (seluruh kriteria selesai 100%).
