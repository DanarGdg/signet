# 02: Perluasan Skema Buku Besar Arsip & Visibilitas Tab 'Menunggu TTD'

**What to build:** Memperluas kueri proyeksi Buku Besar Arsip (`v_buku_besar_arsip`) dan model backend arsip agar turut menyertakan dokumen berstatus `waiting_signature`, sehingga dokumen yang sedang dalam proses penandatanganan pejabat dapat dilihat pada tab "Menunggu TTD" dan terhitung secara dinamis pada kartu metrik ringkasan, disertai pembaruan kamus istilah domain dan catatan arsitektur sistem.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Memperbarui definisi view basis data `v_buku_besar_arsip` dan skema SQL pada `database/schema.sql` agar menyertakan status `waiting_signature` di samping status `signed`, `rejected`, dan `withdrawn`.
- [x] Memperbarui model `Archive` agar kueri tab `menunggu_ttd` dan kartu metrik `MENUNGGU TTD` menghitung data nyata dari basis data (tidak lagi nol/hardcoded).
- [x] Dokumen berstatus `waiting_signature` (seperti `PGJ-2026-0153`) tampil secara nyata pada daftar tabel tab *Menunggu TTD* dan tab *Semua*.
- [x] Memperbarui definisi `Buku Besar Arsip` pada `GLOSSARY.md` agar mencerminkan perluasan status mencakup dokumen dalam antrean penandatanganan.
- [x] Memperbarui catatan keputusan arsitektur `docs/adr/0008-arsip-transaksional-audit-dan-notifikasi.md` agar mencerminkan ketercakupan status `waiting_signature`.
