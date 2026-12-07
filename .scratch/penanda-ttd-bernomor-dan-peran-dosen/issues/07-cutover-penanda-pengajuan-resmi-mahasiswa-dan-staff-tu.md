# 07: Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Resmi Mahasiswa dan Ajukan Dokumen Staff TU

**What to build:** Mengalihkan validasi PDF unggahan dan pembentukan **Tahapan Persetujuan Dokumen** pada jalur pengajuan resmi **Mahasiswa** serta menu **Ajukan Dokumen** oleh **Staff TU** agar sepenuhnya menggunakan `signature_marker` bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.), mendukung langkah `Dosen` generik pada **Ajukan Dokumen**, dan mewariskan `signature_marker` secara akurat ke setiap baris langkah persetujuan dokumen.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot; 04: Peran `Dosen` Generik, Slot `{{ttd_1}}`/`{{ttd_2}}`, & Validasi 1-ke-1 pada Master Jenis Dokumen, Template Surat, dan Detail Template Mahasiswa

**Status:** ready-for-agent

- [ ] Pengajuan dokumen resmi oleh **Mahasiswa** memvalidasi berkas PDF unggahan terhadap himpunan penanda wajib dari **Jenis Dokumen** (`{{ttd_1}}`, `{{ttd_2}}`, dst. beserta `{{nomor_surat}}` dan `{{qr_verifikasi}}` sesuai konfigurasi) dan menyalin `signature_marker` dari **Rute Persetujuan Default** ke setiap baris `document_approval_steps` saat pengajuan disimpan.
- [ ] Pada menu **Ajukan Dokumen** oleh **Staff TU**, perhitungan penanda PDF yang diharapkan (baik di validasi klien/AJAX maupun di sisi server) diturunkan dari slot `signature_marker` langkah `Tanda Tangan` (`{{ttd_1}}`, `{{ttd_2}}`, dst.) dan tidak lagi bergantung pada atribut penanda berbasis nama jabatan.
- [ ] **Ajukan Dokumen** oleh **Staff TU** mendukung langkah berlabel `Dosen` (termasuk lebih dari satu langkah `Dosen` dalam cakupan jurusan induk) dan menyimpan `signature_marker` eksplisit pada setiap langkah `Tanda Tangan` saat dokumen dibuat.
- [ ] Unggahan PDF pada pengajuan resmi **Mahasiswa** maupun **Ajukan Dokumen** **Staff TU** yang kekurangan penanda `{{ttd_N}}` (atau masih memakai penanda jabatan lama seperti `{{ttd_kaprodi}}`/`{{ttd_kajur}}` pada jenis dokumen yang sudah memakai `{{ttd_1}}`) ditolak dengan pesan kesalahan penanda yang jelas.
- [ ] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi validasi unggah PDF dan pewarisan `signature_marker` pada pengajuan resmi **Mahasiswa** serta **Ajukan Dokumen** oleh **Staff TU** (termasuk dokumen 1 dan 2 penandatangan serta dokumen berlangkah `Dosen`).
