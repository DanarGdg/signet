# 17: Revisi Code Review — Pembersihan Sisa Istilah Terlarang Glossary pada Verifikasi Dokumen (Ticket #12)

**What to build:** Menghapus sisa istilah yang dilarang `GLOSSARY.md` (`tanda tangan sendiri` dan `pejabat institusi`) pada banner informasi hasil **Verifikasi Dokumen** agar seluruh teks antarmuka konsisten dengan kamus domain proyek. **Delegasi revisi untuk agent pengerja Ticket #12.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Antarmuka hasil **Verifikasi Dokumen** mengganti frasa `'Ditandatangani sendiri oleh dosen...'` dan `'pejabat institusi'` dengan istilah baku `GLOSSARY.md` (**Tanda Tangan Mandiri**, **Dosen**, dan **Penandatangan**).
- [x] Pengujian unit **Verifikasi Dokumen** memverifikasi hasil render tidak lagi memuat frasa `'Ditandatangani sendiri'` atau `'pejabat institusi'` dan seluruh pengujian verifikasi tetap lulus.
