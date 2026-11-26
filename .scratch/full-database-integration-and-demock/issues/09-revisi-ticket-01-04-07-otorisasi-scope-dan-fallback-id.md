# 09: Revisi Code Review — Penegakan Role Guard Staff TU, Penghapusan Fallback ID Statis, dan Otorisasi Unduhan Lintas Peran (Ticket #01, #04, #07)

**What to build:** Menutup celah otorisasi dan sisa fallback ID statis hasil code review pada modul **Staff TU** serta penyesuaian skenario *smoke test* unduhan **Tiket Permintaan Dosen**. **Delegasi revisi untuk agent pengerja Ticket #01, #04, dan #07.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Controller katalog templat, **Buku Besar Arsip**, dan **Pengajuan Saya** wajib menegakkan otorisasi peran `staff_tu` melalui penjaga sesi terpusat (menghapus pembacaan sesi langsung dan seluruh fallback ID pengguna `1` maupun ID **Unit Akademik** `2`).
- [x] Katalog templat **Staff TU** menerapkan filter lingkup **Unit Akademik** sesuai unit akun **Staff TU** yang sedang login (mematuhi ADR-0010, tidak mengabaikan `$unitId` dengan `null`).
- [x] Endpoint unduhan dan pratinjau dokumen publik/internal memvalidasi hak akses pengguna non-`staff_tu` (**Mahasiswa** hanya dapat mengakses dokumen miliknya; **Dosen** hanya dapat mengakses dokumen yang diajukan olehnya atau menugaskannya pada **Tahapan Persetujuan Dokumen**), bukan membolehkan akses lintas pengguna hanya karena sudah login.
- [x] Penjaga peran mati (`$userRole !== 'dosen'`) yang tidak mungkin tercapai setelah guard `dosen` pada modul **Minta Surat** dihapus.
- [x] Skenario *smoke test* rute unduhan hasil **Tiket Permintaan Dosen** diselaraskan untuk menguji tiket berstatus selesai yang memiliki berkas fisik nyata di basis data (bukan tiket berstatus `baru` yang memang sah mengembalikan HTTP 404).
