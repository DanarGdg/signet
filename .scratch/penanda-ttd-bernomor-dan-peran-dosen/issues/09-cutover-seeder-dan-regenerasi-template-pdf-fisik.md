# 09: Cutover Data Seeder & Regenerasi Seluruh Template PDF Fisik

**What to build:** Menyelaraskan seluruh data *seeder* (master, demo, dan pengujian) serta meregenerasi seluruh berkas template PDF fisik di penyimpanan agar 100% mengikuti standar **ADR-0016**: `{{ttd_1}}`, `{{ttd_2}}`, dst. untuk seluruh template surat resmi bertahap, `{{ttd}}` untuk template jalur penandatangan tunggal (termasuk `ACC-TA` dan template **Tanda Tangan Mandiri**), pengisian kolom `signature_marker` pada seluruh baris langkah tanda tangan, serta pembaruan peran fungsional `Dosen Pembimbing` menjadi `Dosen`.

**Blocked by:** 02: Cutover Penanda `{{ttd}}` pada Jalur Tanda Tangan Mandiri (Mahasiswa & Dosen); 03: Cutover Penanda `{{ttd}}` pada Pengajuan Langsung ke Dosen & Pengajuan Bebas Template; 04: Peran `Dosen` Generik, Slot `{{ttd_1}}`/`{{ttd_2}}`, & Validasi 1-ke-1 pada Master Jenis Dokumen, Template Surat, dan Detail Template Mahasiswa; 06: Validasi Ketat 1-ke-1 Penanda PDF & Jembatan `{{ttd}}` Pengalihan ke Staff TU pada Antrean dan Ubah Alur; 07: Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Resmi Mahasiswa dan Ajukan Dokumen Staff TU; 08: Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Massal Staff TU

**Status:** ready-for-agent

- [ ] Generator template PDF fisik diperbarui dan dijalankan ulang sehingga seluruh 14 berkas template PDF di penyimpanan menggunakan `{{ttd_1}}`, `{{ttd_2}}` (untuk template resmi bertahap 1–2 penandatangan) dan `{{ttd}}` (untuk template `ACC-TA` dan template **Tanda Tangan Mandiri**), tanpa menyisakan token `{{ttd_kaprodi}}`, `{{ttd_kajur}}`, `{{ttd_saya}}`, atau `{{ttd_dosen}}`.
- [ ] Seluruh berkas *seeder* (master, utama, demo, dan testing) memperbarui kolom `system_placeholders` pada **Jenis Dokumen** dan versi template, mengisi `signature_marker` pada seluruh baris `approval_routes` dan `document_approval_steps` bertipe `sign`, serta mengubah `role_label` peran fungsional `Dosen Pembimbing` menjadi `Dosen`.
- [ ] Menjalankan ulang *seeder* dari awal pada PostgreSQL berjalan bersih tanpa error, dan pemindaian engine PDF nyata terhadap seluruh 14 berkas template PDF fisik membuktikan setiap berkas memuat tepat penanda yang tercatat pada metadata `system_placeholders`-nya.
- [ ] Seluruh pengujian integritas *seeder* dan template resmi PNJ diperbarui sesuai standar baru dan lulus sepenuhnya.
