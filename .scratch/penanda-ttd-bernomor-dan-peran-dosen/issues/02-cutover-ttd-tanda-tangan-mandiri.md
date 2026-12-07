# 02: Cutover Penanda `{{ttd}}` pada Jalur Tanda Tangan Mandiri (Mahasiswa & Dosen)

**What to build:** Mengalihkan seluruh pengalaman **Tanda Tangan Mandiri** bagi **Mahasiswa** dan **Dosen** dari `{{ttd_saya}}` ke token tunggal `{{ttd}}` (sesuai **ADR-0016** yang memperbarui token pada **ADR-0015**), sehingga pengguna hanya perlu menyematkan `{{ttd}}` pada dokumen pribadinya sementara `{{qr_verifikasi}}` tetap opsional, tanpa *fallback* sudut halaman, dan privasi dokumen pribadi tetap terisolasi penuh dari **Buku Besar Arsip**.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot

**Status:** ready-for-agent

- [ ] Pengunggahan PDF pada **Tanda Tangan Mandiri** (portal **Mahasiswa** maupun **Dosen**) memindai dan mewajibkan keberadaan penanda `{{ttd}}`, serta menolak berkas dengan respons validasi gagal (`422`) dan pesan panduan `{{ttd}}` yang jelas apabila `{{ttd}}` tidak ditemukan—termasuk apabila berkas hanya berisi token lama `{{ttd_saya}}`.
- [ ] Penanda `{{qr_verifikasi}}` tetap bersifat sukarela pada **Tanda Tangan Mandiri**: dokumen yang memuat `{{ttd}}` tanpa `{{qr_verifikasi}}` tetap berhasil disahkan dengan spesimen tertempel tepat di lokasi `{{ttd}}` dan tanpa menggambar QR sudut halaman, sedangkan **Kode Pengajuan** (`MND-...`) tetap tersemat untuk **Verifikasi Dokumen** publik.
- [ ] Seluruh panduan antarmuka, label, pesan status validasi klien, dan daftar penanda wajib untuk kategori `tanda_tangan_mandiri` di portal **Mahasiswa** dan **Dosen** menampilkan `{{ttd}}` dan tidak lagi menyebut `{{ttd_saya}}`.
- [ ] Isolasi privasi berkas **Tanda Tangan Mandiri** (pengecualian dari **Buku Besar Arsip** serta pembatasan pratinjau/unduh eksklusif pemilik sesuai **ADR-0015**) tetap terjaga tanpa regresi.
- [ ] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi alur unggah, validasi penolakan `{{ttd_saya}}`/tanpa penanda, dan pengesahan PDF ber-`{{ttd}}` (dengan dan tanpa `{{qr_verifikasi}}`) untuk aktor **Mahasiswa** maupun **Dosen**, beserta pemeriksaan kontrak teks UI pada halaman **Tanda Tangan Mandiri**.
