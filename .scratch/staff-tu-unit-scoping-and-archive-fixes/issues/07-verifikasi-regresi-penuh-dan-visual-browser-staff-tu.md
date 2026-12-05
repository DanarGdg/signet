# 07: Verifikasi Regresi Penuh dan Pemeriksaan Visual Browser Staff TU

**What to build:** Seluruh perubahan pada Antrean Dokumen, Ajukan Dokumen, Pengajuan Massal, dan **Buku Besar Arsip** diverifikasi secara menyeluruh melalui eksekusi penuh rangkaian pengujian otomatis (baru dan eksisting) serta inspeksi visual interaktif langsung di browser untuk memastikan tidak ada regresi fungsional maupun cacat tata letak.

**Blocked by:** 01: Filter Jenis Dokumen & Subjudul Dinamis pada Antrean Dokumen, 03: Isolasi Subjek Pemohon Mahasiswa & Cakupan Jurusan Subjek Pemohon Dosen pada Ajukan Dokumen, 04: Perbaikan Alur Dokumen, Overflow Tampilan, dan Cakupan pada Pengajuan Massal, 06: Popover Filter Tanggal Interaktif pada Buku Besar Arsip

**Status:** ready-for-agent

- [ ] Seluruh pengujian otomatis baru untuk Ticket 01 sampai Ticket 06 lulus 100% terhadap basis data PostgreSQL nyata tanpa meninggalkan data uji yatim.
- [ ] Seluruh suite pengujian regresi eksisting terkait Staff TU, arsip surat, pengajuan massal, dan otorisasi cakupan lulus 100% tanpa kegagalan baru.
- [ ] Verifikasi visual di browser saat login sebagai **Staff TU Program Studi** (Teknik Informatika) mengonfirmasi: dropdown Jenis Dokumen Antrean & Ajukan Dokumen sesuai unit, dropdown Mahasiswa hanya TI, dropdown Dosen menampilkan seluruh dosen JTIK berlabel *Jurusan Teknik Informatika dan Komputer*, **Pengajuan Massal** *Alur Dokumen* hanya menampilkan nama dosen saja dengan nol overflow horizontal ke kanan, dan **Buku Besar Arsip** menyembunyikan filter Prodi serta popover Tanggal berfungsi penuh.
- [ ] Verifikasi visual di browser saat login sebagai **Staff TU Jurusan** (JTIK) mengonfirmasi: dropdown Dosen menampilkan unit asli masing-masing dosen, dropdown Prodi & Jenis Dokumen pada **Buku Besar Arsip** terisi dinamis, dan seluruh filter termasuk popover Tanggal bekerja konsisten lintas tab dan paginasi.
