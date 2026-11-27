# 15: Revisi Lanjutan Ticket 04 & 11 — Perbaikan Alert Mismatch Dinamis dan Registrasi Uji Validasi DOCX

**What to build:** Memastikan fitur pemindaian penanda `.docx` pada formulir tambah dan ubah **Jenis Dokumen** aktif melalui builder terpadu, memperbaiki pesan peringatan submit agar menampilkan penanda `{{ttd_*}}` aktual yang tidak cocok (tidak lagi hardcoded `{{ttd_kajur}}`), serta mendaftarkan suite pengujian validasi DOCX ke runner pengujian utama `bin/test-workflow.php`.

**Penanggung jawab asal:** Ticket 04 (`04-validasi-penanda-template-berbasis-docx.md`) / Revisi Ticket 11 (`11-revisi-ticket-04-pemindaian-docx-dan-hapus-fallback-edit.md`)

**Blocked by:** 14: Revisi Lanjutan Ticket 03 & 10 — Penyertaan Partial Route Builder, Perbaikan Query Template, dan Penyelarasan Glossary

**Status:** done

- [x] Mengunggah atau mengganti berkas `.docx` pada halaman tambah maupun edit **Jenis Dokumen** memicu pemindaian penanda aktual melalui endpoint validasi template tanpa `scanDocxTemplateMarkers is not defined`.
- [x] Pesan peringatan submit ketika terjadi mismatch penanda menampilkan daftar penanda `{{ttd_*}}` aktual yang tidak cocok (tidak hardcoded `{{ttd_kajur}}`).
- [x] Suite pengujian validasi penanda DOCX terdaftar di `bin/test-workflow.php` dan seluruh kasus ujinya lulus.
