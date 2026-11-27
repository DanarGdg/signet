# 16: Revisi Lanjutan Ticket 05 & 12 — Resolusi Nama Sekretaris Jurusan pada Alur Dokumen dan Registrasi Uji Pengajuan

**What to build:** Memperbaiki resolusi nama pejabat pada kartu `Alur dokumen` halaman pengajuan **Mahasiswa** agar langkah berjabatan **Sekretaris Jurusan** menanyakan dan menampilkan pemegang jabatan `Sekretaris Jurusan` di unit jurusan terkait (bukan mengembalikan nama **Kajur**), merapikan duplikasi logika unit/pejabat dengan memanfaatkan helper yang sudah ada, serta mendaftarkan pengujian tampilan pengajuan **Mahasiswa** ke `bin/test-workflow.php`.

**Penanggung jawab asal:** Ticket 05 (`05-penyederhanaan-pengajuan-nama-alur-dan-tautan-template.md`) / Revisi Ticket 12 (`12-revisi-ticket-05-perbaikan-query-template-dan-resolusi-pejabat.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Langkah berlabel `Sekretaris Jurusan` pada `Alur dokumen` meresolusi dan menampilkan nama pemegang jabatan **Sekretaris Jurusan** pada Jurusan induk **Mahasiswa** (bukan nama **Kajur**).
- [x] Resolusi unit induk dan jabatan memanfaatkan helper domain yang sudah tersedia tanpa duplikasi switch berbasis substring yang rapuh.
- [x] Suite pengujian pengajuan **Mahasiswa** (`MahasiswaSubmissionCreateViewTest`) terdaftar di `bin/test-workflow.php` dan seluruh kasus ujinya lulus (termasuk kasus uji `Sekretaris Jurusan`).
