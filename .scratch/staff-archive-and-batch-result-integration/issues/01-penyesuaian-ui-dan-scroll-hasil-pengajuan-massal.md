# 01: Penyesuaian UI Atas Tabel & Scrollable Horizontal pada Hasil Pengajuan Massal

**What to build:** Menyelaraskan tampilan antarmuka halaman hasil pengajuan massal (`/staff/batch/result`) dengan desain acuan Figma Frame `#293:13600`, menggantikan bilah atas lama dan 3 kartu metrik dengan kartu tunggal keberhasilan terbitan (*Submission success*), membungkus tabel dalam kontainer gulir horizontal responsif, serta menampilkan peringatan berkas yang dilewati/dikeluarkan secara kondisional.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Menghilangkan bilah judul ganda dan tiga kartu metrik lama (`TOTAL DITERBITKAN`, `JENIS DOKUMEN`, `STATUS ALUR`) dari bagian atas tabel hasil pengajuan massal.
- [x] Mengimplementasikan kartu "Submission success" sesuai Figma Frame `#293:13600` yang memuat indikator centang hijau melingkar, judul jumlah dokumen dinamis ("X dokumen berhasil diajukan"), keterangan alur penerusan tanda tangan, serta tombol aksi "Lihat di Antrean" dan "Ajukan Massal Lagi".
- [x] Membungkus tabel rincian dokumen dalam kontainer responsif `overflow-x: auto; width: 100%;` dengan batas `min-width` yang kokoh sehingga tabel dapat digeser horizontal tanpa merusak layout pada layar kecil/sedang.
- [x] Menata kolom tabel sesuai urutan Figma: KODE PENGAJUAN, PEMOHON, JENIS DOKUMEN, POSISI SAAT INI (chip target penandatangan dengan ikon pena), dan STATUS persetujuan.
- [x] Menampilkan komponen peringatan berkas terlewat/gagal (*Excluded files warning*) di bawah tabel secara kondisional jika terdapat berkas yang dikeluarkan saat proses unggah massal.
