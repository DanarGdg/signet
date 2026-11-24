# 04: Seeder Mahasiswa 33 Prodi & Generalisasi Jenis Dokumen Institusi

**What to build:** Mahasiswa dari seluruh 33 program studi dapat masuk ke sistem, melihat jenis dokumen akademik institusional (seperti Surat Keterangan Mahasiswa Aktif dan Surat Pengantar Magang), serta mengajukan surat tanpa kendala ketiadaan jenis dokumen atau subjek pemohon.

**Blocked by:** 01: Penegakan Isolasi Dosen pada Pengajuan Mahasiswa, 02: Seeder Staff TU untuk Seluruh Jurusan & Program Studi, 03: Seeder Pejabat Struktural & Dosen Lintas Jurusan

**Status:** completed

- [x] Seluruh 33 program studi memiliki minimal 1–2 akun mahasiswa aktif di tabel `users` dan `students` dengan NIM terstruktur (`2024` + unit ID) dan password `password123`
- [x] Seluruh mahasiswa baru memiliki kredensial tanda tangan dan PIN `123456` di `user_signature_credentials`
- [x] Jenis dokumen umum institusi (`SK-AKTIF` dan `SP-MAGANG`) di tabel `document_types` memiliki `academic_unit_id = NULL` sehingga terdaftar secara global untuk seluruh mahasiswa institusi
- [x] Mahasiswa dari jurusan selain TIK (misal Teknik Mesin, Teknik Elektro, Akuntansi) berhasil melihat jenis dokumen aktif pada formulir pengajuan
