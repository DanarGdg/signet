# 05: Eskalasi "Kembalikan ke Mahasiswa" oleh Staff TU & Pembaruan Runbook E2E

**What to build:** Memberikan opsi **Kembalikan ke Mahasiswa** pada halaman detail dokumen `revision_from_approver` di antrean **Staff TU** agar **Staff TU** dapat meneruskan permintaan revisi kepada **Pembuat Dokumen** bila perbaikan harus dilakukan oleh pemohon, sehingga membuka kembali tombol **Unggah Ulang** di sisi **Mahasiswa** sampai **Mahasiswa** mengirim **Versi Berkas** baru, serta menyelaraskan panduan pengujian E2E Modul 2.

**Blocked by:** 03 (Penanganan Revisi dari Pejabat Awal oleh Staff TU di Tab Ditolak), 04 (Penguncian Akses Unggah Ulang Mahasiswa Selama Revisi Ditangani Staff TU)

**Status:** ready-for-agent

- [ ] Halaman detail dokumen **Staff TU** pada kondisi `revision_from_approver` menampilkan tombol **Kembalikan ke Mahasiswa** (dengan modal pengisian alasan perbaikan wajib untuk pemohon).
- [ ] Ketika **Staff TU** mengeksekusi **Kembalikan ke Mahasiswa** pada dokumen `revision_from_approver`, layanan pengembalian revisi **Staff TU** mengembalikan status langkah non-**Staff TU** yang sebelumnya `rejected` menjadi `pending`, menandai langkah `staff_tu` sebagai `rejected` dengan alasan baru, menjaga status dokumen `revision_needed` (kini berstatus asal `revision_from_staff`), mengirim **Notifikasi** *Permintaan Revisi Dokumen* ke **Mahasiswa**, dan mencatat **Log Audit**.
- [ ] Setelah dokumen dialihkan menjadi `revision_from_staff`, halaman detail **Staff TU** menjadi *read-only* (menyembunyikan kontrol perbaikan/penerusan **Staff TU** selama menunggu unggah ulang **Mahasiswa**), dan tombol **Unggah Ulang** di sisi **Mahasiswa** otomatis aktif kembali.
- [ ] Setelah **Mahasiswa** mengunggah **Versi Berkas** perbaikan (`v2`), dokumen kembali ke tab **Perlu Diperiksa** (`checking_staff`) **Staff TU** dan dapat diteruskan kembali ke **Dosen** hingga disahkan (`signed`).
- [ ] Pengujian integrasi *end-to-end* memverifikasi alur lengkap eskalasi **Dosen (Minta Revisi) → Staff TU (Kembalikan ke Mahasiswa) → Mahasiswa (Unggah Ulang v2) → Staff TU (Teruskan) → Dosen (Sahkan)**.
- [ ] Panduan pengujian E2E Modul 2 pada berkas tracker lokal diperbarui untuk mencakup skenario **Minta Revisi** oleh pejabat awal (diperbaiki **Staff TU** dan/atau dikembalikan ke **Mahasiswa**) serta memastikan skenario **Tolak Permanen** pada pejabat berikutnya tetap teruji.
