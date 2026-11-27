# 19: Revisi Ticket 04, 11 & 15 — Ekstraksi Payload Validasi DOCX Tanpa Exit dan Aktifnya Pemindaian di Form

**What to build:** Mengekstrak logika pemindaian penanda `.docx` pada `validateTemplateUpload()` menjadi method helper murni yang mengembalikan payload array (sementara endpoint HTTP tetap membungkusnya ke `Response::json()`), lalu memperbarui `Issue04DocxMarkerValidationTest` agar menguji helper/ekstraksi payload tersebut tanpa memicu `exit;` yang memotong eksekusi `bin/test-workflow.php` di tengah jalan.

**Penanggung jawab asal:** Ticket 04 (`04-validasi-penanda-template-berbasis-docx.md`) / Ticket 11 (`11-revisi-ticket-04-pemindaian-docx-dan-hapus-fallback-edit.md`) / Ticket 15 (`15-revisi-lanjutan-ticket-04-11-alert-dinamis-dan-registrasi-uji.md`)

**Blocked by:** 18: Revisi Ticket 03, 10 & 14 — Penyertaan Partial Route Builder di Create & Edit dan Perbaikan Setup Request Uji

**Status:** done

- [x] Perubahan berkas `.docx` pada halaman tambah dan ubah **Jenis Dokumen** memanggil `scanDocxTemplateMarkers()` dari `_route-builder.php` tanpa galat referensi fungsi.
- [x] Endpoint `validateTemplateUpload()` mendelegasikan pemrosesan ke helper murni yang mengembalikan array status & daftar penanda tanpa memanggil `exit;`.
- [x] `Issue04DocxMarkerValidationTest` menjalankan seluruh blok pengujiannya sampai selesai (termasuk validasi JS dan penolakan penanda sisi server) tanpa menghentikan proses `php bin/test-workflow.php`.
- [x] `php bin/test-workflow.php` berjalan lengkap hingga ringkasan akhir dengan seluruh suite Ticket 04/15 lulus.
