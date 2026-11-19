# 02: Migrasi dan Penyelarasan Panjang Kolom Kelas Mahasiswa

**What to build:** Memperluas kapasitas kolom nama kelas pada tabel mahasiswa di basis data aktif dari 20 karakter menjadi 50 karakter (`VARCHAR(50)`), sehingga format penamaan kelas kemitraan dan jalur kerja sama dapat disimpan utuh tanpa terpotong (*data truncation*).

**Blocked by:** 01 (Resolusi Konflik Konfigurasi Koneksi Basis Data)

**Status:** complete

## Acceptance Criteria

- [x] Definisi kolom `class_name` pada tabel `students` di basis data aktif terverifikasi memiliki kapasitas minimal `VARCHAR(50)`.
- [x] Nilai default kolom tetap mempertahankan nilai standar yang aman (`'1A'`).
- [x] Pengujian pembacaan dan pembaruan profil mahasiswa dengan format kelas panjang berhasil tanpa memicu pengecualian basis data.
