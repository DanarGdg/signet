# 02: Generator dan Penerbitan Berkas Fisik Template PDF Resmi PNJ di Storage

**What to build:** Membangun generator PDF otomatis dan menerbitkan seluruh berkas fisik template PDF resmi di direktori penyimpanan publik/storage institusi menggunakan format standar kop Kementerian Pendidikan Tinggi, Sains, dan Teknologi - Politeknik Negeri Jakarta Kampus UI Depok. Berkas memuat tata letak surat formal akademik dan penanda (*placeholders*) yang dinamis sesuai kebutuhan pengesahan masing-masing surat (termasuk 3 penanda pada Lembar Pengesahan Tugas Akhir: `${{ttd_saya}}`, `${{ttd_dosen}}`, dan `${{qr_verifikasi}}`).

**Blocked by:** 01: Penyelarasan Pejabat Struktural Riil PNJ di JTIK

**Status:** ready-for-agent

- [ ] Berkas `template_pengantar_magang_prodi_TKJ.pdf` diterbitkan dengan kop PNJ, Kaprodi Eko Prasetyo, Kajur Dr. Hata Maulana, dan penanda `${{nomor_surat}}`, `${{ttd_kaprodi}}`, `${{ttd_kajur}}`, `${{qr_verifikasi}}`
- [ ] Berkas `template_surat_aktif_jtik.pdf` dan `template_rekomendasi_lomba_jtik.pdf` diterbitkan untuk tingkat jurusan dengan penanda `${{nomor_surat}}`, `${{ttd_kajur}}`, dan `${{qr_verifikasi}}` (tanpa kolom Kaprodi)
- [ ] Berkas `template_persetujuan_mbkm_jtik.pdf` diterbitkan dengan penanda `${{nomor_surat}}`, `${{ttd_kaprodi}}`, dan `${{qr_verifikasi}}` (tanpa kolom Kajur)
- [ ] Berkas `template_persetujuan_ta_jtik.pdf` diterbitkan dengan 3 penanda: `${{ttd_saya}}` (mahasiswa), `${{ttd_dosen}}` (dosen pembimbing), dan `${{qr_verifikasi}}`
- [ ] Berkas `template_bebas_pustaka_mandiri.pdf` diterbitkan dengan penanda `${{ttd_saya}}` dan `${{qr_verifikasi}}`
- [ ] Seluruh berkas PDF valid, dapat dipindai oleh modul pendeteksi penanda (`FileUpload::extractMarkers`), dan bebas dari teks *corrupted*
