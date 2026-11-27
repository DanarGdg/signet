# 03: Penyatuan Editor Langkah Alur Default dan Persistensi Rute Persetujuan

**What to build:** Menyatukan dua tombol terpisah (`+ Tambah Penandatangan` dan `+ Tambah Langkah`) pada formulir tambah dan ubah **Jenis Dokumen** menjadi satu tombol `+ Tambah Langkah` yang memungkinkan **Staff TU Jurusan** memilih jabatan struktural (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) dan jenis aksi (`Verifikasi (ACC)` atau `Tanda Tangan`), mencegah jabatan ganda, memperbarui pratinjau alur mahasiswa secara langsung, mengunci alur ke `Dosen Tujuan` ketika opsi `Langsung ke dosen` dipilih, serta menyimpan dan memuat **Rute Persetujuan Default** secara permanen di basis data.

**Blocked by:** 01: Pemisahan Surat Pengantar Magang per Program Studi dan Perluasan Kewenangan Staff TU Jurusan

**Status:** done

- [x] Formulir tambah dan ubah **Jenis Dokumen** hanya memiliki satu tombol `+ Tambah Langkah` (tombol `+ Tambah Penandatangan` dihapus).
- [x] Setiap langkah yang ditambahkan melalui `+ Tambah Langkah` menyediakan pemilih jabatan struktural dari master jabatan (`Kaprodi`, `Kajur`, `Sekretaris Jurusan`) dan pemilih aksi (`Verifikasi (ACC)` atau `Tanda Tangan`), serta menolak jabatan duplikat baik di sisi klien maupun server.
- [x] Perubahan langkah pada builder langsung memperbarui kartu `Pratinjau untuk mahasiswa` secara real-time.
- [x] Ketika `Langsung ke dosen` dipilih pada `PILIHAN ALUR PENUGASAN`, kartu `Alur default` otomatis menampilkan langkah terkunci `Dosen Tujuan (dipilih mahasiswa)` dan menyembunyikan tombol `+ Tambah Langkah`.
- [x] Menyimpan **Jenis Dokumen** baru atau memperbarui **Jenis Dokumen** yang ada benar-benar menyimpan susunan langkah **Rute Persetujuan Default** ke basis data (tidak lagi menimpa dengan rute default hardcoded), dan halaman edit memuat langkah serta metadata template aktif yang tersimpan di basis data.
- [x] Pengujian controller simpan/ubah dan render view form tambah/edit lolos.
