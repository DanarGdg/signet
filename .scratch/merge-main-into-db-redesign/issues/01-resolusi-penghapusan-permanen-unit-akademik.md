# 01: Resolusi Penghapusan Permanen Unit Akademik dan Pembersihan Berkas Fisik

**What to build:** Menyelesaikan konflik penggabungan pada modul unit akademik dan controller admin dengan mengadopsi mekanisme penghapusan permanen jurusan dan program studi. Penghapusan mengeksekusi transaksi kaskade yang menghapus entitas anak, akun pengguna, dokumen, template, tiket permintaan, log audit, dan membersihkan berkas fisik yang tidak lagi dirujuk di direktori penyimpanan, serta memperbarui dialog konfirmasi dan pencatatan audit log.

**Blocked by:** None (can start immediately)

**Status:** completed

## Acceptance Criteria

- [x] Konflik Git pada controller admin dan model unit akademik terselesaikan tanpa penanda konflik.
- [x] Konflik Git pada tampilan daftar jurusan dan program studi terselesaikan dengan mengadopsi tombol dan teks konfirmasi penghapusan permanen.
- [x] Metode penonaktifan unit (*soft delete*) lama dieliminasi sepenuhnya dan digantikan oleh penghapusan permanen berkaskade dengan transaksi atomik dan penguncian pesimistik.
- [x] Berkas fisik penyimpanan yang terkait dengan unit, dokumen, dan template yang dihapus dibersihkan secara otomatis jika tidak lagi memiliki referensi di basis data.
- [x] Tindakan penghapusan jurusan dan program studi mencatat rincian entitas yang terhapus ke Log Audit.
