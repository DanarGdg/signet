# 02: Resolusi Standardisasi Format Kelas Mahasiswa dan Batasan Semester

**What to build:** Menyelesaikan konflik penggabungan pada model pengguna, controller admin, tampilan direktori mahasiswa, dan skrip antarmuka dengan menerapkan validasi batas semester 1–8 serta standarisasi format nama kelas kerja sama yang dinamis.

**Blocked by:** None (can start immediately)

**Status:** closed

## Acceptance Criteria

- [x] Konflik Git pada model pengguna dan controller admin terselesaikan tanpa penanda konflik.
- [x] Semester mahasiswa dibatasi secara ketat pada rentang 1 sampai 8 pada masukan, pembaruan, dan filter direktori pengguna.
- [x] Nama kelas mahasiswa divalidasi sesuai pola baku kombinasi kode prodi, jalur kerja sama opsional (CCIT, MSU, JGU), semester, dan kelompok (A/B/C).
- [x] Konflik Git pada tampilan form tambah/edit mahasiswa dan skrip antarmuka pengguna terselesaikan dengan menyediakan pilihan dropdown jalur kerja sama, semester, dan penjana nama kelas dinamis.
- [x] Pembaruan profil mahasiswa yang tidak mengubah kelas tetap mempertahankan konsistensi kelas tanpa menimbulkan galat validasi.
