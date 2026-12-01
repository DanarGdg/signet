# 03: Penanganan Revisi dari Pejabat Awal oleh Staff TU di Tab Ditolak

**What to build:** Memungkinkan **Staff TU** melihat dokumen `revision_needed` yang dikembalikan oleh pejabat awal (`revision_from_approver`) di tab **Ditolak** (`/staff/queue/rejected`), lalu langsung memperbaikinya dari halaman detail dokumen (**Unggah Perbaikan** **Versi Berkas** baru, **Ubah Alur**, **Checklist Verifikasi**) dan klik **Teruskan** kembali ke pejabat tanpa harus mengulang pengajuan dari **Mahasiswa**, sementara dokumen berstatus `rejected` permanen tetap terkunci.

**Blocked by:** 01 (Pemisahan Aksi "Minta Revisi" vs "Tolak Permanen" di Sisi Dosen & Notifikasi ke Staff TU), 02 (Pembatasan Hak "Minta Revisi" Khusus Pejabat Awal Sebelum Ada Persetujuan Dosen)

**Status:** ready-for-agent

- [ ] Antrean **Staff TU** tab **Ditolak** menampilkan dokumen `revision_needed` yang berasal dari pejabat awal dengan penanda visual yang membedakannya dari revisi yang menunggu **Mahasiswa** maupun penolakan permanen (`rejected`).
- [ ] Halaman detail dokumen **Staff TU** pada kondisi `revision_from_approver` menampilkan banner catatan revisi dari **Dosen**, serta membuka kembali kontrol **Unduh Dokumen**, **Unggah Perbaikan**, **Ubah Alur**, **Kriteria Kelayakan Berkas Awal** (**Checklist Verifikasi**), dan tombol **Teruskan**.
- [ ] Layanan unggah perbaikan **Staff TU** menerima dokumen berstatus `revision_needed` dengan asal `revision_from_approver` untuk menambah **Versi Berkas** baru secara *append-only*, serta menolaknya untuk dokumen berstatus `rejected` permanen maupun `revision_from_staff`.
- [ ] Layanan kustomisasi alur pada dokumen `revision_from_approver` membersihkan langkah non-**Staff TU** sebelumnya yang berstatus `pending` maupun `rejected` sebelum menyimpan **Tahapan Persetujuan Dokumen** yang baru dan mencatat **Log Audit** perubahan alur.
- [ ] Layanan penerusan **Staff TU** (`Teruskan`) pada dokumen `revision_from_approver` me-reset status langkah yang sebelumnya ditolak menjadi `pending` (membersihkan catatan dan waktu penolakannya), menghapus `documents.rejection_reason`, mengembalikan `current_step` ke langkah 1, memindahkan status ke antrean **Dosen**, dan mengirim **Notifikasi** dokumen masuk ke pejabat langkah 1.
- [ ] Halaman detail **Staff TU** dan endpoint aksinya tetap menyembunyikan serta memblokir seluruh kontrol perbaikan/penerusan pada dokumen berstatus terminal `rejected`.
- [ ] Pengujian integrasi workflow dan kontrak tampilan **Staff TU** memverifikasi siklus penuh: **Minta Revisi** dari **Dosen** → tampil di tab **Ditolak** **Staff TU** → **Unggah Perbaikan** (`v2`) + **Ubah Alur** + **Teruskan** → kembali ke antrean **Dosen** hingga sah (`signed`), serta penolakan aksi pada status `rejected`.
