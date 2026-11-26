# 10: Revisi Code Review — Urutan Auth Unggah, Kegagalan Stamping, Hapus Fallback Template View, dan Deduplikasi Self-Sign (Ticket #03, #04)

**What to build:** Memperbaiki celah keamanan urutan autentikasi sebelum penulisan berkas, inkonsistensi hash saat stamping gagal, sisa fallback berkas contoh di view wizard **Tanda Tangan Mandiri**, serta duplikasi logika antara **Dosen** dan **Mahasiswa**. **Delegasi revisi untuk agent pengerja Ticket #03 dan #04.**

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Endpoint unggah berkas **Tanda Tangan Mandiri** (**Dosen** dan **Mahasiswa**) memverifikasi sesi pengguna terautentikasi *sebelum* memindahkan berkas unggahan ke penyimpanan disk.
- [x] Proses penandatanganan **Tanda Tangan Mandiri** mengembalikan respons error JSON yang jelas dan membatalkan transaksi apabila stamping PDF gagal, tanpa fallback ke berkas draf atau menyimpan hash berkas sumber yang tidak cocok dengan URL unduhan.
- [x] Tampilan wizard buat **Tanda Tangan Mandiri** (**Dosen** dan **Mahasiswa**) menghapus seluruh nilai awal draf dan tautan PDF contoh prototipe sehingga pratinjau hanya memuat berkas yang benar-benar diunggah oleh pengguna.
- [x] Logika pengecekan konfigurasi **Kredensial Penandatanganan**, resolusi **Jenis Dokumen** mandiri aktif, dan validasi berkas pada controller **Tanda Tangan Mandiri** **Dosen** dan **Mahasiswa** disatukan ke helper/layanan bersama tanpa duplikasi kode.
