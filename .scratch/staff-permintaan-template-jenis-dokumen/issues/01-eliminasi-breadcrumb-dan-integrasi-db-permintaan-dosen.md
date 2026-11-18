# 01: Eliminasi Breadcrumb dan Pembersihan Data Statis Permintaan Dosen

**What to build:** Menghapus elemen navigasi breadcrumb di atas judul halaman index `http://localhost:8000/staff/permintaan-dosen` dan membersihkan seluruh nilai fallback hardcoded/dummy di view dan controller agar murni membaca dari basis data.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Menghapus kontainer `<nav class="breadcrumb-nav">` di atas judul utama "Permintaan Dosen" pada `app/Views/staff/permintaan-dosen/index.php`.
- [x] Memastikan judul halaman dan subjudul langsung berada di bagian paling atas konten utama dengan margin dan typography yang sesuai dengan Figma Frame `#296:15534`.
- [x] Mengaudit `PermintaanDosenController.php` dan `app/Views/staff/permintaan-dosen/detail.php` untuk menghapus array dummy statis fallback (seperti array lampiran dummy dan hardcoded string fallback).
- [x] Memastikan query `getDetail()` pada model `PermintaanDosen` mengembalikan relasi data otentik dari tabel `lecturers`, `academic_units`, `staff`, dan `lampiran_permintaan_dosen`.
