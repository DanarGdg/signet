# 09: Revisi Ticket 02 — Penyesuaian Pengujian Daftar Jenis Dokumen Tanpa Kotak System Default

**What to build:** Menyelaraskan pengujian komponen kunci daftar **Jenis Dokumen** Staff TU agar memverifikasi hilangnya kotak `Lainnya — System Default — TERKUNCI` serta memverifikasi rendering teks jumlah dokumen dan navigasi paginasi dinamis.

**Penanggung jawab asal:** Ticket 02 (`02-pembersihan-daftar-jenis-dokumen-dan-paginasi-dinamis.md`)

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Kasus uji daftar **Jenis Dokumen** tidak lagi mengharapkan keberadaan komponen/teks `Lainnya — System Default — TERKUNCI` yang sengaja dihapus.
- [x] Kasus uji memverifikasi teks `Menampilkan X dari Y dokumen` dan tautan paginasi dinamis sesuai jumlah item serta filter aktif.
- [x] Seluruh pengujian suite daftar **Jenis Dokumen** lulus penuh.
