# 07: Penghapusan Catatan PIN Redundan pada Pengaturan Tanda Tangan dan Keamanan PIN (Mahasiswa dan Dosen)

**What to build:** Menghapus catatan `.pengaturan-lock-note` yang berbunyi `"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."` dari seluruh halaman pengaturan spesimen tanda tangan dan halaman pengaturan keamanan PIN, baik untuk **Mahasiswa** maupun **Dosen**, karena penyimpanan tanda tangan tidak meminta PIN dan halaman ubah PIN sudah memiliki kolom PIN saat ini.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Teks `"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."` dihapus dari halaman pengaturan tanda tangan **Mahasiswa** dan **Dosen**.
- [x] Teks `"Anda akan diminta memasukkan PIN untuk menyimpan perubahan."` dihapus dari halaman pengaturan keamanan PIN **Mahasiswa** dan **Dosen**.
- [x] Formulir simpan tanda tangan dan simpan PIN beserta tata letak tombol aksi di keempat halaman tetap berfungsi normal tanpa regresi visual.
- [ ] Pengujian render view dan smoke test HTTP untuk keempat rute pengaturan **Mahasiswa** dan **Dosen** lolos.
