# 06: Konsistensi Kolom Alur dan Kartu Alur Dokumen pada Modul Dosen

**What to build:** Menyelaraskan model dan tampilan **Perlu Tindakan** **Dosen** agar alur dokumen pada tabel `Alur`, halaman detail, dan modal `Periksa alur dokumen` membaca langsung langkah nyata dari **Tahapan Persetujuan Dokumen** (termasuk langkah `Diperiksa TU` yang sudah dipersistensikan) tanpa penyisipan paksa untuk **Jenis Dokumen** ber-`review_scope = 'none'`, sekaligus menyeragamkan node penutup `Selesai` agar memakai ikon *checklist* sementara node `Diajukan` tetap dipertahankan di atas langkah bernomor `1, 2, ...`.

**Blocked by:** 03: Persistensi Langkah Staff TU Sejak Pengajuan dan Sumber Tunggal Progres Basis Data

**Status:** ready-for-agent

- [ ] Model dasbor/antrean **Dosen** membangun rantai `timeline` dan `steps` tabel langsung dari **Tahapan Persetujuan Dokumen** di basis data tanpa menyisipkan `Diperiksa TU` secara paksa untuk dokumen dengan `review_scope = 'none'` atau `langsung_dosen`.
- [ ] Kolom `Alur` pada tabel **Perlu Tindakan** (`ACC`, `Tanda Tangan`, `Dari Mahasiswa`) dan kartu `Alur dokumen` pada halaman detail serta modal `Periksa alur dokumen` menampilkan urutan langkah dan status `done`/`active`/`pending`/`rejected` yang konsisten dengan **Tahapan Persetujuan Dokumen**.
- [ ] Kartu `Alur dokumen` pada halaman detail **Perlu Tindakan** dan modalnya tetap mempertahankan node unnumbered `Diajukan` di baris atas sebelum langkah kerja bernomor `1, 2, ...`.
- [ ] Node penutup `Selesai` pada halaman detail **Perlu Tindakan** dan modal `Periksa alur dokumen` diganti dari ikon bendera/angka menjadi ikon *checklist* (hijau saat selesai, abu-abu saat menunggu) agar seragam dengan peran **Mahasiswa** dan **Staff TU**.
- [ ] Pengujian render modul **Dosen** (`Perlu Tindakan` daftar, detail, dan modal) serta smoke test lintas peran lulus tanpa regresi.
