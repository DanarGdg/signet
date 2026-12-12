# 06: Proteksi Aksi `Diproses`, Penolakan `ditolak`, Banner Lintas-Unit & Polish Detail Staff TU

**What to build:** Memperbaiki halaman detail dan aksi penanganan **Tiket Permintaan Dosen** oleh **Staff TU** agar aksi tolak memakai status `ditolak` tanpa istilah *Dialihkan*, seluruh tombol aksi terkunci (di UI maupun backend) selama tiket `diproses` memiliki dokumen resmi aktif, **Staff TU** mendapat penanda jelas saat membuka tiket lintas-unit dalam satu jurusan, dan seluruh detail visual/kebahasaan pada halaman detail menjadi konsisten.

**Blocked by:** 01: Fondasi Ekspansi Status `permintaan_dosen` (`ditolak` & `dibatalkan`)

**Status:** done

- [x] Aksi **Tolak Permintaan** oleh **Staff TU** menyimpan status `ditolak` (dengan `assigned_staff_id` dan alasan penolakan), serta seluruh teks modal dan tombol konfirmasi menghapus frasa *"dialihkan statusnya menjadi ditolak"*, tombol *"Tolak & Alihkan"*, jargon *"notifikasi in-app"*, dan istilah non-glossary *"Permintaan tiket"* (diganti bahasa lugas **Tiket Permintaan Dosen**, **Tolak Permintaan**, dan *"notifikasi di sistem"*).
- [x] Ketika tiket berstatus `diproses` dan memiliki dokumen resmi aktif (`related_document_id` menunjuk ke dokumen resmi yang belum `rejected`/`withdrawn`), panel `Tindakan` (*Buat Surat*, *Kirim Langsung*, *Tolak Permintaan*) disembunyikan dari halaman detail **Staff TU** dan digantikan ringkasan status sedang diproses beserta tautan langsung ke detail dokumen resmi terkait.
- [x] Endpoint backend **Kirim Langsung** dan **Tolak Permintaan** menegakkan guard otoritatif yang menolak permintaan apabila tiket berstatus final atau sedang memiliki dokumen resmi aktif, sehingga tidak mungkin terjadi pengubahan status tiket tanpa membatalkan dokumen resmi yang sedang berjalan.
- [x] Ketika **Staff TU** membuka detail tiket yang `target_academic_unit_id`-nya berbeda dari **Unit Akademik** milik **Staff TU** tersebut (masih dalam satu jurusan induk per **ADR-0013 & ADR-0018**), halaman menampilkan banner penanda informatif yang menyebutkan unit tujuan tiket sambil tetap mengizinkan penanganan.
- [x] Seluruh polish pada halaman detail **Staff TU** diterapkan (termasuk memakai helper unit eksisting alih-alih regex duplikat inline untuk mencegah *"Jurusan Jurusan"*):
  - Tidak menampilkan slug enum mentah (`langsung_dosen`, `tanda_tangan_mandiri`), melainkan label domain yang terbaca manusia (atau disembunyikan bila tidak relevan).
  - Format nama unit tujuan tidak pernah mengulang kata *"Jurusan Jurusan ..."* ketika nama **Unit Akademik** sudah diawali *"Jurusan"*.
  - Stepper status pada tiket `baru` hanya menandai langkah awal aktif dan tidak menyalakan indikator aktif pada tahap `Diproses TU`.
  - Hitung mundur (`X hari lagi`) disembunyikan pada tiket berstatus final (`selesai`, `ditolak`, `dibatalkan`).
  - Pada tiket `selesai` hasil pengiriman langsung tanpa tanda tangan pejabat, sidebar kanan tidak lagi mengulang penjelasan yang sama di tiga kartu terpisah.
  - Seluruh format tanggal dan bulan pada detail serta timeline diseragamkan ke Bahasa Indonesia.
- [x] Pengujian integrasi melalui boundary controller **Staff TU** memverifikasi revisi teks modal dan deduplikasi unit via `php bin/run-single-test.php` pada test detail **Staff TU** terkait.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Standards — Glossary Vocabulary]** Di `app/Views/staff/permintaan-dosen/detail.php` (modal penolakan), teks `'Permintaan tiket <strong>...</strong> akan ditandai sebagai ditolak.'` melanggar `GLOSSARY.md` (*Avoid: `request tiket`*). Ganti menjadi `'Tiket Permintaan Dosen <strong>...</strong> akan ditandai sebagai ditolak.'`.
- **[Standards — Duplicated Code]** Di `app/Views/staff/permintaan-dosen/detail.php`, fungsi closure inline `$dedupUnitPhrase` menduplikasi utilitas `format_unit_label()` / `strip_unit_prefix()` yang sudah ada di `app/Helpers/functions.php`. Ganti agar menggunakan helper bersama tersebut.
- **Verifikasi terfokus:** Jalankan `php bin/run-single-test.php tests/Unit/StaffPermintaanDosenDetailProtectionAndPolishTest.php`.
