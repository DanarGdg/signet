# 16: Revisi Code Review — Transaksi Atomik, Cek Upload, dan Pembersihan Wrapper Mati Self-Sign (Ticket #10)

**What to build:** Menjadikan eksekusi **Tanda Tangan Mandiri** benar-benar atomik di basis data dan penyimpanan berkas, memvalidasi hasil penulisan berkas unggahan, serta memangkas wrapper mati dan duplikasi di controller/layanan **Tanda Tangan Mandiri**. **Delegasi revisi untuk agent pengerja Ticket #10.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Proses penyimpanan dan pengesahan **Tanda Tangan Mandiri** membungkus pendaftaran dokumen dan eksekusi tanda tangan dalam satu transaksi basis data atomik; bila pengesahan gagal, transaksi melakukan rollback penuh (tanpa baris `draft` yatim) dan menghapus berkas PDF hasil stamping dari disk.
- [x] Pemrosesan unggahan PDF **Tanda Tangan Mandiri** memeriksa nilai balik pemindahan berkas ke disk dan mengembalikan error yang jelas jika penulisan berkas gagal.
- [x] Duplikasi proses pembuatan direktori, pemanggilan stamping PDF, dan pembersihan berkas gagal di layanan **Tanda Tangan Mandiri** disatukan ke satu helper internal, serta wrapper pass-through dan simbol mati pada controller **Tanda Tangan Mandiri** **Dosen** dan **Mahasiswa** dibersihkan.
- [x] Pengujian unit memverifikasi rollback atomik dan pembersihan berkas ketika pengesahan **Tanda Tangan Mandiri** gagal, serta seluruh test **Tanda Tangan Mandiri** lulus tanpa regresi.
