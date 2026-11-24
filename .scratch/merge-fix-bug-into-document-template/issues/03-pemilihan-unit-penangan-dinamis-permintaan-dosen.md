# 03: Pemilihan Unit Penangan Dinamis Permintaan Dosen (Minta Surat)

**What to build:** Dosen dapat memilih unit penangan surat dinas secara dinamis (antara Staff TU Jurusan induk atau Staff TU Program Studi di bawah homebase jurusannya) dengan validasi formulir dan feedback pesan `Flash` yang terstandarisasi, serta membersihkan seluruh residu peran non-domain (Admin Keuangan).

**Blocked by:** 01: Preservasi Master Seeder PNJ, Runner Pengujian, dan Sinkronisasi Dokumentasi

**Status:** done

- [x] Dosen dapat memilih unit penangan surat dinas antara Staff TU Jurusan induknya atau Staff TU Program Studi di lingkup homebasenya pada form permintaan.
- [x] Indikator visual, sticky bar keterangan tujuan surat, dan modal konfirmasi berhasil sinkron dengan unit penangan yang dipilih.
- [x] Controller permintaan dosen memvalidasi unit penangan dan format peran penandatangan tanpa memicu error.
- [x] Notifikasi error dan old input formulir diselaraskan menggunakan helper `\App\Helpers\Flash`.
- [x] Seluruh dependensi, percabangan, atau kategori peran fiktif 'Admin Keuangan' dibersihkan tuntas.
