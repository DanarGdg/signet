# 04: Integrasi Kolom Aturan Pengeditan & Stepper Alur Dokumen Dinamis pada Halaman Detail

**What to build:** Mengintegrasikan dua kartu konten bawah pada `app/Views/mahasiswa/templates/detail.php`: kartu Aturan Pengeditan dan kartu Alur Dokumen dengan stepper vertikal dinamis yang terhubung ke `approval_routes` basis data sesuai Figma frame `DETAIL TIPE DOKUMEN - MAHASISWA` `#2:2`.

**Blocked by:** 03: Rekonstruksi Halaman Detail & Kanvas Pratinjau Dokumen Mockup (/templates/{id}) Sesuai Figma #2:2

**Status:** ready-for-agent

- [ ] Kartu kiri "Aturan pengeditan" menyajikan seksi:
  - "BOLEH DIUBAH" dengan daftar poin berikon centang hijau
  - "JANGAN DIUBAH" dengan daftar poin berikon silang merah
  - "PENANDA SISTEM (JANGAN DIHAPUS ATAU DIUBAH)" dengan tabel tag monospace `{{nomor_surat}}`, `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{qr_verifikasi}}` dan penjelasan fungsi
  - Keterangan format standar "Times New Roman 12 · Kertas A4 · Simpan sebagai PDF"
  - Kotak peringatan kuning mengenai fleksibilitas koreksi format kecil oleh Admin Prodi
- [ ] Kartu kanan "Alur dokumen" menyajikan stepper vertikal 5 tahap dinamis:
  - Tahap 1: Diajukan (Anda)
  - Tahap 2: Diperiksa TU (Admin Prodi TI / Admin Jurusan) dengan badge peran `[Periksa]`
  - Tahap 3 & 4: Pejabat Verifikator / Penandatangan (Kaprodi, Kajur, atau Dosen Pembimbing) dengan badge `[Tanda Tangan]` / `[Verifikasi]` sesuai rute persetujuan default basis data
  - Tahap 5: Selesai (Dokumen dapat diunduh)
- [ ] Garis penghubung vertikal antarlingkaran nomor urut stepper tersusun rapi sesuai proporsi desain Figma
- [ ] Responsif pada tampilan layar mobile dan desktop
