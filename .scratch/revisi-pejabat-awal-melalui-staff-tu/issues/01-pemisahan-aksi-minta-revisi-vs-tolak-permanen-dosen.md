# 01: Pemisahan Aksi "Minta Revisi" vs "Tolak Permanen" di Sisi Dosen & Notifikasi ke Staff TU

**What to build:** Memisahkan keputusan penolakan pada halaman detail **Perlu Tindakan** **Dosen** (`/dosen/perlu-tindakan/...`) agar pejabat **Dosen** dapat memilih secara eksplisit antara **Minta Revisi** (mengembalikan dokumen ke **Staff TU** untuk perbaikan dengan status `revision_needed`) dan **Tolak Permanen** (menghentikan pengajuan secara final dengan status terminal `rejected`), lengkap dengan pengiriman **Notifikasi** ke **Staff TU** yang berwenang dan pencatatan **Log Audit**.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Modal penolakan pada halaman detail **Perlu Tindakan** **Dosen** menyediakan pilihan eksplisit antara **Minta Revisi** dan **Tolak Permanen** beserta input alasan yang wajib diisi (termasuk pilihan cepat alasan).
- [ ] Ketika **Dosen** mengirimkan keputusan **Minta Revisi**, endpoint aksi **Dosen** memanggil layanan workflow permintaan revisi, menandai **Tahapan Persetujuan Dokumen** terkait sebagai `rejected` beserta `rejection_reason`, mengubah status dokumen menjadi `revision_needed`, dan menyimpannya ke `documents.rejection_reason`.
- [ ] Ketika **Minta Revisi** berhasil dieksekusi oleh **Dosen**, sistem mengirim **Notifikasi** kepada seluruh **Staff TU** yang berwenang sesuai **Jenis Dokumen** dan unit pemohon, mengirim **Notifikasi** informatif kepada **Pembuat Dokumen** bahwa berkas dikembalikan ke **Staff TU**, dan mencatat entri **Log Audit** (`REQUEST_REVISION`).
- [ ] Ketika **Dosen** memilih **Tolak Permanen**, sistem tetap menjalankan penolakan mutlak yang mengunci status dokumen menjadi `rejected` terminal dan mengirim **Notifikasi** penolakan permanen kepada **Pembuat Dokumen**.
- [ ] Pengujian integrasi workflow dan kontrak tampilan/controller **Dosen** memverifikasi jalur **Minta Revisi** (status `revision_needed`, status langkah `rejected`, notifikasi ke **Staff TU**, log audit) dan jalur **Tolak Permanen** (status `rejected` terminal).
