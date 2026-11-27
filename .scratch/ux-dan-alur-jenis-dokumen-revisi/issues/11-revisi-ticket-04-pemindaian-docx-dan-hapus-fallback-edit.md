# 11: Revisi Ticket 04 — Penghubungan Pemindaian DOCX dan Penghapusan Fallback Marker Hardcoded pada Edit

**What to build:** Memastikan pemindaian penanda `.docx` (`scanDocxTemplateMarkers`) dan validasi ketidakcocokan penanda aktif berjalan di halaman tambah maupun edit **Jenis Dokumen** melalui builder terpadu, menghapus fallback penanda hardcoded dan banner validasi statis `"2 langkah Tanda Tangan"` pada halaman edit, memusatkan pemetaan jabatan-ke-penanda agar tidak terduplikasi antara backend dan JS, serta mendaftarkan pengujian Ticket 04 ke runner pengujian utama.

**Penanggung jawab asal:** Ticket 04 (`04-validasi-penanda-template-berbasis-docx.md`)

**Blocked by:** 10: Revisi Ticket 03 — Integrasi Partial Route Builder, Perbaikan Query Template, Sumber Jabatan DB, dan Guard Update

**Status:** done

- [x] Pada halaman tambah dan edit **Jenis Dokumen**, perubahan berkas `.docx` benar-benar memanggil endpoint pemindaian DOCX dan memvalidasi ketidakcocokan terhadap langkah `Tanda Tangan` aktif.
- [x] Halaman edit **Jenis Dokumen** tidak lagi menampilkan fallback penanda hardcoded maupun banner statis `"2 langkah Tanda Tangan"` ketika data template atau rute berbeda.
- [x] Pemetaan jabatan ke penanda `{{ttd_*}}` disatukan sumbernya dari backend agar tidak terjadi divergensi aturan antara controller dan JS.
- [x] Pengujian suite Ticket 04 terdaftar di runner pengujian utama dan lulus penuh.
