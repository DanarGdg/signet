# 18: Revisi Code Review — Pembersihan Kode Mati Hapus Jenis Dokumen dan Deduplikasi Query Kredensial (Ticket #14, #11)

**What to build:** Menghapus variabel mati yang tersisa pada penghapusan **Jenis Dokumen** dan menyatukan kueri pengambilan **Kredensial Penandatanganan** yang terduplikasi antara layanan stamping PDF final dan pratinjau penandatanganan. **Delegasi revisi untuk agent pengerja Ticket #14 dan #11.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Aksi penghapusan **Jenis Dokumen** menghapus variabel mati yang menghitung label langkah tanpa pernah digunakan.
- [x] Kueri pengambilan **Kredensial Penandatanganan** dan identitas penandatangan disatukan ke satu method publik bersama pada layanan stamping terdedikasi sehingga alur pratinjau tanda tangan pada layanan workflow tidak menduplikasi kueri SQL yang sama.
- [x] Seluruh pengujian **Jenis Dokumen**, pratinjau tanda tangan **Dosen**, dan alur stamping final lulus tanpa regresi.
