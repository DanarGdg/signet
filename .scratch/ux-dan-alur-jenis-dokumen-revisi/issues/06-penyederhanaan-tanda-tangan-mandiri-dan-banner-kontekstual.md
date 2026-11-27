# 06: Penyederhanaan Kartu dan Banner Kontekstual Halaman Tanda Tangan Mandiri (Mahasiswa dan Dosen)

**What to build:** Membersihkan antarmuka halaman **Tanda Tangan Mandiri** untuk **Mahasiswa** dan **Dosen** dengan menghapus kartu `Ketentuan Pengguna` serta baris status dan tanggal yang redundan pada kartu `Tanda Tangan Saya`, sekaligus membuat banner peringatan atas dan tombol aksinya kontekstual terhadap bagian **Kredensial Penandatanganan** yang belum diatur (spesimen tanda tangan vs PIN keamanan 6 digit).

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Kartu `Ketentuan Pengguna` dihapus dari halaman **Tanda Tangan Mandiri** **Mahasiswa** dan **Dosen**.
- [x] Baris `Tanda tangan tersimpan`, `PIN aktif`, dan teks `Diperbarui ...` dihapus dari state terkonfigurasi kartu `Tanda Tangan Saya` pada view **Mahasiswa** dan **Dosen**.
- [x] Baris `Tanda tangan belum diatur [Belum diatur]` dan `PIN belum dibuat [Belum diatur]` dihapus dari state belum terkonfigurasi kartu `Tanda Tangan Saya` pada view **Mahasiswa** dan **Dosen**.
- [x] Jika spesimen tanda tangan sudah tersimpan tetapi PIN keamanan belum dibuat, kartu `Tanda Tangan Saya` tetap menampilkan pratinjau spesimen + tombol `Ubah Tanda Tangan` & `Buat PIN`, sedangkan banner peringatan atas menampilkan pesan khusus kekurangan PIN dan tombol yang langsung mengarah ke halaman pengaturan PIN.
- [x] Jika spesimen tanda tangan belum diatur, banner peringatan atas tetap mengarah ke halaman pengaturan tanda tangan.
- [x] Pengujian render view dan smoke test HTTP untuk halaman **Tanda Tangan Mandiri** **Mahasiswa** dan **Dosen** lolos.
