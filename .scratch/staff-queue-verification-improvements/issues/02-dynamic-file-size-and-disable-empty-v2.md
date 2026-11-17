# 02: Resolusi Ukuran Berkas Dinamis & Penonaktifan Tab Versi v2 Kosong

**What to build:**
Informasi berkas pada bilah pratinjau dokumen telaah menampilkan nama berkas asli dari storage dan ukuran berkas fisik nyata (terhitung dinamis dalam satuan KB atau MB dari database/file sistem), menghilangkan seluruh teks hardcode buatan `template-...docx · 48 KB`. Selain itu, tombol tab "Perbaikan Anda (v2)" dinonaktifkan secara tegas (`disabled`, kursor `not-allowed`, opacity redup) jika berkas versi kedua belum pernah diunggah.

**Blocked by:** None (can start immediately)

**Status:** closed

- [x] String hardcode `template-... · 48 KB` pada bilah atas pratinjau digantikan dengan nama berkas aktual dan ukuran berkas terhitung (format KB atau MB).
- [x] Resolusi ukuran berkas membaca kolom `file_size` dari riwayat versi berkas (`document_versions`) dengan fallback ke `filesize()` berkas fisik di server.
- [x] Tombol tab "Perbaikan Anda (v2)" memiliki atribut `disabled` dan visual non-aktif ketika jumlah versi berkas kurang dari 2.
- [x] Mengklik tombol v2 saat disabled tidak memicu perubahan versi pratinjau dokumen.
