# 02: Seeder Mock Realistis Enam Skenario Transaksi Permintaan Dosen

**What to build:** Membangun mock seeder data yang merefleksikan pengisian form nyata dari dosen pada aplikasi (berbagai tujuan, keperluan, tanggal kegiatan, batas waktu, opsi kustom "Lainnya", dan pejabat penandatangan yang dituju) di dalam 6 skenario status antrean lengkap beserta berkas fisik lampiran pendukungnya.

**Blocked by:** None

**Status:** closed

- [x] Menyiapkan skenario 1 (Status `baru`): Surat Permohonan Kunjungan Industri oleh Dr. Rina Kartika dengan 2 berkas lampiran (undangan PDF & rencana kunjungan XLSX).
- [x] Menyiapkan skenario 2 (Status `baru` - Jenis Kustom/Lainnya): Surat Rekomendasi Hibah Lomba Inovasi oleh Ir. Hendra Wijaya dengan nama surat kustom dan usulan penandatangan Kaprodi.
- [x] Menyiapkan skenario 3 (Status `diproses`): Surat Permohonan Narasumber Kuliah Tamu oleh Agus Santoso, dengan penugasan ke Staff TU dan lampiran profil narasumber.
- [x] Menyiapkan skenario 4 (Status `menunggu_info`): Surat Pengantar Observasi Riset oleh Maya Indah, dengan catatan staf meminta kelengkapan proposal revisi.
- [x] Menyiapkan skenario 5 (Status `selesai` - Kirim Langsung): Surat Tugas Pengabdian Masyarakat oleh Ratna Juwita, lengkap dengan metadata berkas jadi PDF, catatan penyerahan staf, dan tanggal penyelesaian dalam bulan kalender berjalan agar metrik counter "Selesai Bulan Ini" terisi.
- [x] Menyiapkan skenario 6 (Status `dialihkan` / Dibatalkan): Surat Izin Studi Banding oleh Dr. Rina Kartika yang dibatalkan oleh dosen pemohon saat masih berstatus `baru`, lengkap dengan alasan pembatalan.
- [x] Membuat berkas fisik tiruan (PDF & XLSX) di direktori publik `public/uploads/permintaan_dosen/` dan `public/uploads/lr/` agar tautan unduhan dan pratinjau lampiran berfungsi nyata tanpa 404.
- [x] Memastikan skrip seeder aman dan bersifat idempoten (`INSERT ... ON DUPLICATE KEY UPDATE`).
