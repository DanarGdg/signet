# 12: Verifikasi Publik Dokumen & Validasi Keabsahan Kode QR

**Status:** ready-for-agent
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

## Query Rujukan & Traceability
- **Rujukan Traceability:** `docs/db-redesign/02-traceability.md` Bagian 5 (Verifikasi Dokumen & QR Code Publik).
- **Rujukan Spek:** `.scratch/db-redesign/spec.md` Bagian "User Stories" -> Poin 43 (Tamu / Publik).

## Kriteria Selesai (Acceptance Criteria)
- [ ] `php -l` lolos pada seluruh berkas yang dimodifikasi.
- [ ] Buka `/verification` di browser: form verifikasi dokumen tampil dengan input pencarian kode.
- [ ] Masukkan kode pengajuan resmi `PGJ-2026-0101` atau nomor surat `042/PL27.15/KM/2026`: sistem menampilkan detail surat keterangan aktif kuliah milik Danar Mahasiswa yang sah ditandatangani oleh Prof. Ahmad (Kajur JTIK).
- [ ] Masukkan kode acak yang tidak ada (misal `DOC-PALS-9999`): sistem menampilkan kartu peringatan bahwa dokumen tidak ditemukan di repositori institusi.
- [ ] Verifikasi juga berhasil mengenali dokumen bertanda tangan mandiri (tipe `mandiri`) dari tabel `signatures`.
- [ ] Skrip `php bin/smoke-test.php` memastikan rute `GET /verification` lolos dengan status HTTP 200.

## Hal yang Tidak Boleh Disentuh
- Dilarang memodifikasi berkas tampilan `app/Views/verification/*.php`.
- Halaman verifikasi publik tidak boleh mewajibkan sesi login (`guest` atau tanpa middleware `auth`).
- Dilarang membocorkan data pribadi yang bersifat rahasia (seperti hash PIN atau kata sandi) pada respons verifikasi publik.
