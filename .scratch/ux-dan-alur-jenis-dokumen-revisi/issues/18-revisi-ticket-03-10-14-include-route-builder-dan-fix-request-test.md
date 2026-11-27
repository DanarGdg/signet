# 18: Revisi Ticket 03, 10 & 14 — Penyertaan Partial Route Builder di Create & Edit dan Perbaikan Setup Request Uji

**What to build:** Mengganti blok HTML dan JavaScript builder rute lama pada halaman tambah dan ubah **Jenis Dokumen** dengan menyertakan partial `_route-builder.php` (sehingga `+ Tambah Penandatangan`, langkah hardcoded, dan pratinjau statis `Dimas Prakoso` benar-benar terhapus di tampilan produksi), serta menyetel konteks metode `POST` sebelum membaca payload form pada pengujian validasi duplikasi jabatan agar seluruh suite pengujian Ticket 03/14 berjalan dan lulus.

**Penanggung jawab asal:** Ticket 03 (`03-penyatuan-editor-alur-default-dan-persistensi-rute.md`) / Ticket 10 (`10-revisi-ticket-03-integrasi-route-builder-dan-perbaikan-query.md`) / Ticket 14 (`14-revisi-lanjutan-ticket-03-10-integrasi-builder-dan-sql.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Halaman tambah dan ubah **Jenis Dokumen** menyertakan `_route-builder.php` dan tidak lagi memiliki markup `+ Tambah Penandatangan`, langkah hardcoded, pratinjau statis, maupun skrip validasi duplikat lama.
- [x] Seluruh duplikasi alert submit mismatch antara halaman tambah/ubah dan partial `_route-builder.php` tereliminasi.
- [x] Pengujian penolakan jabatan ganda case-insensitive menyetel metode permintaan `POST` sehingga `Request` membaca input payload dengan benar.
- [x] Seluruh 6 kasus uji pada `Issue03UnifiedRouteBuilderAndPersistenceTest` lulus di `bin/test-workflow.php`.
