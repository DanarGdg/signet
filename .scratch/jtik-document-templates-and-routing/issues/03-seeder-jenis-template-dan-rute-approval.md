# 03: Konfigurasi Master Jenis Dokumen, Template Dokumen, dan Rute Persetujuan di Seeder

**What to build:** Memperbarui data seeder `database/seeds.sql` untuk menghubungkan secara utuh master jenis dokumen, master berkas template dokumen, versi berkas, dan blueprint alur persetujuan default di Jurusan Teknik Informatika dan Komputer. Menetapkan aksi penandatanganan ganda (`sign` untuk Kaprodi dan `sign` untuk Kajur) pada Surat Pengantar Magang, menyelaraskan alur tunggal untuk surat lainnya, serta mengeksekusi migrasi seeder database sehingga seluruh tabel master terisi dengan relasi yang benar dan siap digunakan oleh aplikasi.

**Blocked by:** 01: Penyelarasan Pejabat Struktural Riil PNJ di JTIK, 02: Generator dan Penerbitan Berkas Fisik Template PDF Resmi PNJ di Storage

**Status:** ready-for-agent

- [ ] Seluruh 6 jenis dokumen di tabel `document_types` memiliki `academic_unit_id = 1` (JTIK) dan deskripsi operasional yang akurat
- [ ] Tabel `document_templates` memuat 10 master template aktif yang terikat ke berkas fisik PDF terkait di storage dengan pemisahan unit presisi (5 template spesifik prodi untuk magang dan 5 template bersama JTIK)
- [ ] Tabel `document_template_versions` memuat data riwayat versi (`v1.0`), ukuran berkas KB, dan daftar placeholder sistem yang sesuai
- [ ] Tabel `approval_routes` menetapkan rute default: `SP-MAGANG` (Staff TU -> Kaprodi `sign` -> Kajur `sign`), `SK-AKTIF` (Staff TU -> Kajur `sign`), `REC-LOMBA` (Staff TU -> Kajur `sign`), `ACC-MBKM` (Staff TU -> Kaprodi `sign`), dan `ACC-TA` (Dosen Pembimbing `sign`)
- [ ] Migrasi seeder dijalankan via skrip database runner dan seluruh query berakhir sukses tanpa pelanggaran foreign key
