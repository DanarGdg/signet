# 03: Cutover Penanda `{{ttd}}` pada Pengajuan Langsung ke Dosen & Pengajuan Bebas Template

**What to build:** Mengalihkan jalur **Pengajuan Langsung ke Dosen**—baik jenis dokumen bertemplate seperti persetujuan tugas akhir (`ACC-TA`) maupun **Pengajuan Bebas Template** (`Lainnya`)—ke token tunggal `{{ttd}}` (sesuai **ADR-0016** yang memperbarui token pada **ADR-0013**), menyimpan `signature_marker = '{{ttd}}'` pada langkah persetujuan saat pengajuan dibuat, serta memastikan pratinjau dan pengesahan oleh **Dosen** menempel tepat di posisi `{{ttd}}`.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot

**Status:** ready-for-agent

- [ ] Resolusi **Penanda Sistem** wajib untuk **Pengajuan Bebas Template** (`SYS-LAINNYA-DOSEN`) maupun jenis dokumen berlingkup `dosen` tanpa metadata template aktif menggunakan `{{ttd}}` (bukan lagi `{{ttd_dosen}}` dan tidak lagi mewajibkan `{{ttd_saya}}` bersamaan pada template persetujuan tugas akhir).
- [ ] Formulir pengajuan **Mahasiswa** pada jalur **Pengajuan Langsung ke Dosen** dan **Pengajuan Bebas Template** menampilkan panduan penanda `{{ttd}}` secara eksplisit sebelum unggah berkas dan tidak lagi menyebut `{{ttd_dosen}}`.
- [ ] Validasi unggah dan penyimpanan pengajuan **Mahasiswa** menolak PDF tanpa `{{ttd}}` (termasuk PDF yang masih memakai `{{ttd_dosen}}`), tetap menjadikan `{{qr_verifikasi}}` opsional pada **Pengajuan Bebas Template**, dan menyimpan `signature_marker = '{{ttd}}'` pada baris **Tahapan Persetujuan Dokumen** milik **Dosen** tujuan.
- [ ] **Dosen** tujuan dapat membuka pratinjau tanda tangan dan mengesahkan dokumen jalur **Pengajuan Langsung ke Dosen** / **Pengajuan Bebas Template** dengan spesimen tertempel presisi pada koordinat `{{ttd}}` (baik satuan maupun melalui **Tanda Tangan Massal**).
- [ ] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi penolakan PDF tanpa `{{ttd}}` atau ber-`{{ttd_dosen}}`, keberhasilan submit dengan `signature_marker = '{{ttd}}'`, serta keberhasilan pratinjau dan pengesahan **Dosen** pada berkas ber-`{{ttd}}` (dengan dan tanpa `{{qr_verifikasi}}`), ditambah pemeriksaan kontrak teks UI pengajuan **Mahasiswa**.
