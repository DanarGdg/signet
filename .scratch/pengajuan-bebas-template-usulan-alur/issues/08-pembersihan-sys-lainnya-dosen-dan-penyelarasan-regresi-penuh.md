# 08: Pembersihan Jenis Sistem Lama `SYS-LAINNYA-DOSEN` & Penyelarasan Suite Regresi Penuh

**What to build:** Menyelesaikan fase kontraksi cutover dengan menghapus jenis sistem lama `SYS-LAINNYA-DOSEN` dari skrip seeder, migrasi, dan kode aplikasi (tanpa preservasi data *dummy* sesuai ADR-0021), menyelaraskan seluruh pengujian regresi lama agar jalur **Pengajuan Langsung ke Dosen** bertemplate (`{{ttd}}`, seperti `ACC-TA`) tetap teruji utuh sementara cakupan `Lainnya` merujuk ke `SYS-LAINNYA`, serta memastikan keseluruhan runner pengujian proyek lulus hijau tanpa regresi.

**Blocked by:** 04: Endpoint Validasi Unggah & Simpan Pengajuan `Lainnya` ke Antrean Staff TU, 05: Antarmuka Penyusun Usulan Alur & Panduan Penanda Real-Time di Form `Lainnya`, 06: Pemeriksaan Usulan Alur, Indikator Nomor Surat, & Modal Ubah Alur Staff TU untuk `SYS-LAINNYA`, 07: Alokasi Nomor Surat Resmi Kondisional & Verifikasi Finalisasi Multi-Penandatangan `SYS-LAINNYA`

**Status:** done

- [x] Tidak ada lagi definisi aktif maupun referensi kode/seeder ke jenis sistem lama `SYS-LAINNYA-DOSEN` (kecuali catatan historis dokumentasi ADR bila relevan); seluruh jalur `Lainnya` merujuk secara tunggal ke `SYS-LAINNYA`.
- [x] Skrip seeder bersih berjalan idempoten dan menghasilkan `SYS-LAINNYA` sebagai satu-satunya jenis sistem tersembunyi untuk **Pengajuan Bebas Template**.
- [x] Pengujian regresi jalur **Pengajuan Langsung ke Dosen** (`DirectDosenTtdCutoverTest` dan pengujian terkait lainnya) diselaraskan agar tetap memverifikasi kontrak `{{ttd}}` pada **Jenis Dokumen** bertemplate berlingkup `dosen` (seperti `ACC-TA`) dan tidak lagi mengharapkan `Lainnya` masuk jalur `langsung_dosen`.
- [x] Pengujian terkait visibilitas katalog, arsip **Staff TU**, pengajuan atas nama, dan pengajuan massal yang sebelumnya mengecualikan `SYS-LAINNYA-DOSEN` diperbarui untuk memverifikasi `SYS-LAINNYA` tanpa regresi.
- [x] Seluruh runner pengujian unit dan integrasi proyek lulus 100% hijau pada basis data yang di-seed ulang secara bersih dan tidak meninggalkan berkas sementara `.tmp_*.php` di `tests/Unit/`.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Standards — Repo Hygiene]** Ditemukan berkas sementara tak terpantau yang tertinggal di working tree (`tests/Unit/.tmp_archive_dt_6b1cc6c68cbd1.php`). Hapus seluruh sisa berkas `tests/Unit/.tmp_*.php` dan pastikan runner test tidak meninggalkannya setelah selesai.
- **[Verification Gate]** Setelah revisi pada Tiket **01**, **04**, dan **05** diselesaikan, jalankan ulang `php bin/run-all-unit-tests.php` untuk memastikan keseluruhan suite lulus 100% hijau, lalu perbarui status tiket ini ke `done`.
