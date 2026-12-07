# 03: Pembaruan UI & Controller Master Admin Pengguna Dosen (Hapus Filter Prodi, Dropdown Kaprodi, Checkbox Multi-Jurusan)

**What to build:** Menyesuaikan controller, view, JavaScript, dan CSS halaman **Master Admin → Pengguna → Dosen** agar selaras dengan aturan dosen tingkat jurusan, penugasan **Jabatan Struktural** terstruktur dengan dropdown Prodi kondisional untuk Kaprodi, dan pemilihan multi-jurusan berbasis checkbox.

**Blocked by:** 01, 02

**Status:** done

- [x] `app/Controllers/Admin/AdminController.php` (`penggunaDosen`) menghapus filter `prodi_id` dan meneruskan daftar unit jurusan + prodi aktif (dengan status keterisian `positions`) ke view.
- [x] `app/Views/admin/pengguna-dosen.php` menghapus dropdown **Filter Program Studi**, membatasi dropdown **Unit homebase** di modal Tambah & Ubah hanya pada `type = 'jurusan'`, serta menampilkan label **Jabatan Struktural** (termasuk nama Prodi yang dipimpin bagi Kaprodi) secara jelas di tabel.
- [x] Modal Tambah & Ubah Dosen diseragamkan menggunakan dropdown **Jabatan** terstruktur (`Dosen Pengajar`, `Ketua Jurusan`, `Sekretaris Jurusan`, `Kaprodi`) dan menampilkan dropdown kondisional **Program Studi yang Dipimpin** (`name="position_prodi_id"`) hanya ketika `Kaprodi` dipilih.
- [x] Field **Afiliasi mengajar tambahan** di modal Tambah & Ubah Dosen diubah dari `<select multiple>` menjadi daftar **checkbox** Jurusan aktif, lengkap dengan styling rapi di `public/css/admin-pengguna.css`.
- [x] `public/js/admin-pengguna.js` menyaring opsi `position_prodi_id` berdasarkan jurusan homebase terpilih dan slot kosong (tetap mengizinkan slot milik dosen yang sedang diedit), menyembunyikan/menonaktifkan checkbox jurusan yang sama dengan homebase, serta mengisi ulang seluruh field modal Ubah Dosen dari payload `data-user`.
