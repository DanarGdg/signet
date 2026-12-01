# 04: Penguncian Akses Unggah Ulang Mahasiswa Selama Revisi Ditangani Staff TU

**What to build:** Memastikan bahwa selama status `revision_needed` berasal dari permintaan revisi pejabat **Dosen** (`revision_from_approver`) dan sedang ditangani oleh **Staff TU**, halaman **Perlu Revisi** dan detail dokumen **Mahasiswa** menahan tombol **Unggah Ulang** dengan keterangan yang jelas serta menolak permintaan unggah ulang di sisi server, sambil tetap menjaga **Unggah Ulang** berjalan normal untuk revisi yang dikirim **Staff TU** ke **Mahasiswa** (`revision_from_staff`) dan tetap memblokir dokumen `rejected` permanen.

**Blocked by:** 01 (Pemisahan Aksi "Minta Revisi" vs "Tolak Permanen" di Sisi Dosen & Notifikasi ke Staff TU)

**Status:** ready-for-agent

- [ ] Query daftar **Perlu Revisi** dan detail dokumen **Mahasiswa** menandai secara deterministik apakah suatu dokumen `revision_needed` berasal dari permintaan revisi pejabat (`revision_from_approver`) atau dari pengembalian **Staff TU** (`revision_from_staff`).
- [ ] Pada halaman daftar **Perlu Revisi** (`/my-documents/revision`) dan halaman detail dokumen **Mahasiswa**, dokumen dengan status `revision_from_approver` menonaktifkan/menyembunyikan aksi **Unggah Ulang** dan menampilkan keterangan informatif bahwa revisi sedang ditinjau atau diperbaiki oleh **Staff TU**.
- [ ] Pada dokumen berstatus `rejected` permanen (**Tolak Permanen**), tampilan **Mahasiswa** tidak menyediakan tombol **Unggah Ulang** dan menampilkan keterangan penolakan permanen.
- [ ] Endpoint unggah ulang **Mahasiswa** dan layanan penerimaan revisi pemohon menolak unggahan apabila dokumen berstatus `rejected` maupun `revision_from_approver`, dengan pesan error yang jelas.
- [ ] Dokumen dengan status `revision_from_staff` (dikembalikan oleh **Staff TU** ke **Mahasiswa**) tetap menampilkan tombol **Unggah Ulang** aktif dan dapat diunggah ulang seperti biasa.
- [ ] Pengujian integrasi backend dan kontrak tampilan **Mahasiswa** memverifikasi penahanan **Unggah Ulang** pada `revision_from_approver` dan `rejected`, serta berfungsinya **Unggah Ulang** pada `revision_from_staff`.
