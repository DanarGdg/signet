# 03: Pengelolaan dan Penayangan Aturan Pengeditan Jenis Dokumen

**What to build:** Menghubungkan siklus lengkap aturan pengeditan template (*Boleh Diubah*, *Jangan Diubah*, *Format*) dan daftar penanda sistem dari pengelolaan Staff TU Jurusan hingga tampilan panduan Mahasiswa: mengisi aturan awal untuk 6 Jenis Dokumen bawaan di seeder dan basis data aktif, menguraikan serta menyandikan aturan pada model Jenis Dokumen, menyediakan input yang tersimpan dan terisi ulang pada formulir tambah serta ubah Jenis Dokumen oleh Staff TU Jurusan, sehingga Mahasiswa langsung melihat aturan template yang akurat pada kartu *Aturan template* di halaman pengajuan.

**Blocked by:** 01 (Pemulihan Pemilihan Jenis Dokumen, Penyelarasan Skema, dan Pembacaan Penanda Template Aktif)

Status: ready-for-human

- [x] Ke-6 Jenis Dokumen bawaan (`SK-AKTIF`, `SP-MAGANG`, `ACC-MBKM`, `ACC-TA`, `SBM-01`, `REC-LOMBA`) memiliki aturan awal (*Boleh Diubah*, *Jangan Diubah*, *Format*) pada seeder dan basis data aktif `signet_db` sehingga kartu *Aturan template* langsung terisi saat Mahasiswa memilih jenis dokumen tersebut.
- [x] Model Jenis Dokumen secara konsisten menguraikan empat kolom aturan/penanda menjadi array bersih saat dibaca dan menyandikannya sebagai JSON (atau `NULL` jika kosong) saat disimpan atau diperbarui.
- [x] Staff TU Jurusan dapat mengisi dan mengubah aturan *Boleh Diubah*, *Jangan Diubah*, *Format*, serta penanda template pada formulir tambah dan ubah Jenis Dokumen, dan nilai tersimpan tampil kembali saat membuka halaman ubah.
- [x] Perubahan aturan yang disimpan Staff TU Jurusan langsung tampil di halaman pengajuan Mahasiswa untuk Jenis Dokumen tersebut.
- [x] Seluruh pengujian UI, validasi duplikasi jabatan, ketidakcocokan penanda Staff TU, serta pengujian persistensi aturan Jenis Dokumen lulus tanpa regresi.
