# 05: Isolasi Unit Akademik, Filter Prodi & Jenis Dokumen Dinamis, dan Proteksi Drawer pada Buku Besar Arsip

**What to build:** Halaman **Buku Besar Arsip** (*Arsip Surat*) menerapkan isolasi **Unit Akademik** sesuai ADR-0013 pada daftar tabel, kartu statistik, badge tab, dan endpoint detail drawer; mengganti dropdown **Prodi** dan **Jenis Dokumen** yang sebelumnya statis menjadi dinamis dari basis data; menyembunyikan filter **Prodi** bagi **Staff TU Program Studi**; serta merender subjudul halaman secara dinamis tanpa memutus kompatibilitas pengujian arsip yang sudah ada.

**Blocked by:** 02: Pemisahan Konteks Cakupan Unit dan Filter Jenis Dokumen pada Ajukan Dokumen

**Status:** ready-for-agent

- [ ] Pada **Buku Besar Arsip** (daftar, 4 kartu statistik, dan 4 badge tab), **Staff TU Program Studi** hanya melihat arsip **Mahasiswa** dari unit prodinya sendiri, sekaligus dapat melihat arsip **Dosen** (termasuk yang lahir dari **Tiket Permintaan Dosen**) dan `unit_internal` dalam cakupan Jurusan induknya.
- [ ] Pada **Buku Besar Arsip**, **Staff TU Jurusan** melihat seluruh arsip **Mahasiswa**, **Dosen**, dan `unit_internal` milik jurusan dan seluruh prodi di bawah jurusannya, serta tidak dapat melihat arsip dari jurusan lain.
- [ ] Endpoint detail drawer **Buku Besar Arsip** menegakkan aturan isolasi unit yang sama dan menolak akses lintas unit (mengembalikan respons gagal/tidak ditemukan untuk dokumen di luar cakupan Staff TU yang login).
- [ ] Dropdown **Prodi** dimuat dinamis dari seluruh program studi aktif di bawah jurusan bagi **Staff TU Jurusan**, sementara bagi **Staff TU Program Studi** dropdown **Prodi** disembunyikan dan parameter query `prodi` dari URL diabaikan.
- [ ] Dropdown **Jenis Dokumen** dimuat dinamis dari master `document_types` dengan cakupan sama seperti Ticket 02 dan memfilter arsip secara presisi berdasarkan `document_type_id` (sambil tetap kompatibel mundur untuk pemanggilan lama tanpa parameter cakupan).
- [ ] Subjudul halaman **Buku Besar Arsip** tampil dinamis sesuai nama **Unit Akademik** Staff TU yang login (tidak hardcoded *"mahasiswa Teknik Informatika"*).
- [ ] Pengujian otomatis lintas peran pada PostgreSQL nyata memverifikasi isolasi data, proteksi drawer, dan filter dinamis, sekaligus seluruh pengujian arsip eksisting tetap lulus 100%.
