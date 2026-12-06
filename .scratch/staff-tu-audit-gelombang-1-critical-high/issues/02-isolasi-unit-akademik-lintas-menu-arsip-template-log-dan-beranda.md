# 02: Isolasi Unit Akademik Lintas Menu (Arsip, Template Surat, Riwayat & Log, Beranda)

**What to build:** Aturan cakupan **Unit Akademik** dan otorisasi baca/unduh berjalan konsisten sesuai **ADR-0010** dan **ADR-0013** pada pengunduhan **Buku Besar Arsip**, katalog/akses **Template Surat**, pilihan template **Ajukan Dokumen**, halaman **Riwayat & Log**, dan ringkasan **Beranda**, sekaligus menutup *Stored XSS* pada modal detail log.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Akses pratinjau dan unduh dokumen (`Document::staffCanAccessDocument()`) diselaraskan dengan **ADR-0013** dan `Archive::buildUnitScopeClause()` sehingga **Staff TU Program Studi** dapat mengunduh/pratinjau arsip surat **Dosen** dan `unit_internal` di Jurusan induknya serta arsip **Mahasiswa** prodi-nya tanpa terkena `403 Forbidden`, sementara isolasi **Antrean Dokumen** lintas prodi dan lintas jurusan tetap ketat.
- [ ] Katalog dan otorisasi **Template Surat** (`DocumentTemplate`) menghapus hardcode `academic_unit_id = 1`, mengizinkan **Staff TU Jurusan** melihat template seluruh prodi anaknya, mengizinkan **Staff TU Program Studi** membaca/mengunduh template Jurusan induknya tanpa `403`, memblokir **Staff TU Program Studi** dari memodifikasi/mengaktifkan versi template global (`NULL`), serta menyelaraskan dropdown template pada **Ajukan Dokumen** agar memakai cakupan `doc_type_unit_ids` (tidak membocorkan template prodi saudara).
- [ ] Halaman **Riwayat & Log** (`ActivityLogController` dan `AuditLog`) menerapkan isolasi unit dan peran: **Staff TU Program Studi** hanya melihat log aktivitas unit prodi-nya serta log alur dokumen **Dosen** dalam Jurusan induknya, **Staff TU Jurusan** melihat seluruh unit dalam Jurusan induknya, dan keduanya mengecualikan seluruh log **Master Admin**, log jurusan lain, serta aktivitas privat PIN/spesimen TTD pengguna lain; seluruh nilai dinamis di modal detail log (`komponen`, `no_dokumen`, nama tahap alur) di-escape aman terhadap XSS.
- [ ] Halaman **Beranda** (`BerandaController` dan `Document`) mengecualikan dokumen buatan sendiri (`created_by`) agar angka dan daftar antrean sinkron dengan **Antrean Dokumen**, menghitung jumlah **Tiket Permintaan Dosen** baru hanya untuk Jurusan induk Staff TU, dan gagal-tertutup (*fail-closed*) tanpa fallback unit hardcoded `2` atau `1` bila akun belum terhubung ke unit.
- [ ] Pengujian otomatis terhadap PostgreSQL nyata memverifikasi perilaku untuk **Staff TU Program Studi**, **Staff TU Jurusan**, dan **Staff TU** dari jurusan lain tanpa meninggalkan data yatim.
