# 12: Revisi Code Review — Vocabulary Glossary/ADR-0001, Reuse Path Resolver, dan Status Berkas Tanpa Referensi pada Verifikasi Dokumen (Ticket #06)

**What to build:** Menyelaraskan **Verifikasi Dokumen** dengan ADR-0001 dan `GLOSSARY.md`, menggunakan ulang helper resolusi berkas terpusat, serta menangani dokumen berstatus `signed` yang belum memiliki berkas fisik atau hash 64-hex agar tidak salah dilabeli sebagai berkas yang dimodifikasi. **Delegasi revisi untuk agent pengerja Ticket #06.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Penentuan layout pada controller **Verifikasi Dokumen** hanya memeriksa peran akun otentik (`dosen`, `staff_tu`, `mahasiswa`) sesuai ADR-0001 dan tidak memperlakukan `verifikator`/`penandatangan` sebagai peran akun login.
- [x] Tampilan hasil **Verifikasi Dokumen** mengganti istilah terlarang (`tanda tangan sendiri`) dengan istilah baku `GLOSSARY.md` (**Tanda Tangan Mandiri**).
- [x] Resolusi hash SHA-256 berkas final sah pada controller **Verifikasi Dokumen** menggunakan helper resolusi path tersimpan bersama (tanpa duplikasi pencarian direktori `public/`).
- [x] Ketika dokumen berstatus `signed` belum memiliki berkas fisik sah di penyimpanan maupun hash SHA-256 64-karakter di basis data, verifikasi unggahan PDF tidak secara keliru melabelinya sebagai `tampered` (*Isi Berkas Berbeda*), melainkan melaporkan bahwa integritas berkas belum dapat diverifikasi secara kriptografis (sementara dokumen dengan berkas/hash sah namun berbeda tetap berstatus `tampered`).
