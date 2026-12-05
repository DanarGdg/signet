# 04: Perbaikan Alur Dokumen, Overflow Tampilan, dan Cakupan pada Pengajuan Massal

**What to build:** Pada menu **Pengajuan Massal**, bagian **Alur Dokumen** menampilkan **nama dosen saja** pada dropdown pejabat di setiap baris langkah tanpa meluber ke sisi kanan menembus kartu *Ringkasan*, cakupan pilihan pejabat disetarakan antar **Staff TU Program Studi** dan **Staff TU Jurusan** (seluruh pejabat satu Jurusan induk), filter **Jenis Dokumen** dan validasi **Mahasiswa** selaras dengan aturan unit, serta seluruh kontrak pemanggilan rute default dan resolusi unit pejabat berjalan akurat.

**Blocked by:** 02: Pemisahan Konteks Cakupan Unit dan Filter Jenis Dokumen pada Ajukan Dokumen

**Status:** ready-for-agent

- [ ] Pada setiap baris langkah **Alur Dokumen** di **Pengajuan Massal**, dropdown pemilihan pejabat hanya menampilkan **nama dosen saja** (`holder_name`), sedangkan dropdown pejabat pada modal *Tambah Langkah* tetap menampilkan format `Jabatan — Nama Dosen`.
- [ ] Tata letak flex baris langkah **Alur Dokumen** tidak meluber ke sisi kanan meskipun nama dosen panjang; teks pada dropdown terpotong rapi (*ellipsis*) dan kontrol tindakan (*ACC / Tanda Tangan*, tombol naik/turun, dan tombol hapus) selalu tampil utuh di dalam batas kartu kiri.
- [ ] Dropdown **Jenis Dokumen** dan validasi backend pada **Pengajuan Massal** mengikuti aturan kategori `pejabat` dan cakupan unit yang sama dengan Ticket 02 (mengecualikan prodi saudara untuk **Staff TU Program Studi**, serta selalu mengecualikan `SYS-LAINNYA-DOSEN`, `langsung_dosen`, dan `tanda_tangan_mandiri`).
- [ ] Daftar pilihan pejabat pada **Alur Dokumen** di **Pengajuan Massal** setara antara **Staff TU Program Studi** dan **Staff TU Jurusan** (seluruh pejabat aktif dalam satu Jurusan induk) dan menyertakan atribut `academic_unit_id` agar resolusi rute per mahasiswa berjalan akurat.
- [ ] Pencarian mahasiswa berdasarkan NIM saat validasi massal dan penentuan langkah default rute menghormati cakupan unit aktif (**Staff TU Program Studi** hanya menerima mahasiswa prodinya sendiri; **Staff TU Jurusan** menerima seluruh mahasiswa di bawah jurusannya).
- [ ] Pengujian otomatis memverifikasi respons controller terhadap PostgreSQL nyata serta kontrak tampilan DOM dan aturan CSS pencegah overflow flex.
