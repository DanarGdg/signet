# 02: Perampingan Kolom TEMPLATE, Menu Aksi Kebab (⋮), & Modal Edit Info

**What to build:** Merampingkan tabel `/staff/templates` agar bersih, lega, dan jelas kepemilikannya: kolom `TEMPLATE` hanya menampilkan ikon dokumen, judul template, badge kategori, badge cakupan unit pemilik (nama Prodi, nama Jurusan, atau `Global`), serta badge `Nonaktif` bila nonaktif (menghilangkan nama berkas `.docx` mentah dan badge `Preview PDF`); kolom `AKSI` diringkas menjadi tombol primer **`Unduh`**, tombol ikon **`Preview`** (bila pratinjau inline tersedia), dan menu dropdown mengambang **`⋮`** yang menampilkan *Riwayat Versi* serta *Unggah Versi Baru*, *Edit Info*, dan *Hapus* secara dinamis sesuai hak akses baris (termasuk penataan anti terpotong *overflow* pada desktop dan mobile); kolom `VERSI`, `PENANDA`, dan `DIPERBARUI` tetap terpisah. Menyesuaikan Modal Edit Info agar opsi **Jenis Dokumen** pada template tingkat jurusan tersaring hanya untuk cakupan jurusan terkait atau global, dan kontrol checkbox *Aktif/Nonaktif* disembunyikan atau dinonaktifkan beserta keterangan singkat bila pengguna tidak berwenang mengubah status.

**Blocked by:** 01: Otorisasi Kolaboratif Template Jurusan, Visibilitas Nonaktif, & Seed Pengunggah

**Status:** ready-for-agent

- [ ] Kolom `TEMPLATE` pada `/staff/templates` hanya menampilkan ikon dokumen, judul template (tautan ke Riwayat Versi), badge kategori, badge cakupan unit pemilik, dan badge `Nonaktif` saat `is_active = 0`; tidak lagi merender nama berkas `.docx` mentah maupun badge `Preview PDF`.
- [ ] Kolom `AKSI` pada `/staff/templates` hanya merender tombol **`Unduh`**, tombol ikon **`Preview`** (jika `can_preview_inline` benar, tanpa teks panjang dan dengan `title`/`aria-label`), serta menu dropdown **`⋮`** (*kebab menu*).
- [ ] Menu dropdown **`⋮`** menampilkan *Riwayat Versi* pada semua baris yang dapat diakses; menampilkan *Unggah Versi Baru* dan *Edit Info* hanya bila pengguna memiliki hak pembaruan; serta menampilkan pemisah dan aksi *Hapus* hanya bila pengguna memiliki hak destruktif.
- [ ] Interaksi dropdown **`⋮`** tidak terpotong oleh pembungkus tabel (`overflow`), membuka/menutup secara eksklusif per baris, tertutup saat klik di luar menu, menekan `Escape`, atau memilih aksi yang membuka modal, serta tetap rapi pada tampilan responsif mobile.
- [ ] Modal Edit Info menyaring opsi **Jenis Dokumen** agar template tingkat jurusan hanya menawarkan jenis berlingkup jurusan terkait atau global, dan menyembunyikan/menonaktifkan toggle status *Aktif/Nonaktif* (disertai catatan singkat) saat pengguna tidak memiliki hak ubah status.
- [ ] Kolom `VERSI`, `PENANDA`, dan `DIPERBARUI` tetap ditampilkan terpisah dan proporsional.
- [ ] Pengujian tampilan, interaksi modal/dropdown, dan responsivitas (termasuk penyelarasan tes UI eksisting) lulus seluruhnya.

