# 02: Cutover Penanda `{{ttd}}` pada Jalur Tanda Tangan Mandiri (Mahasiswa & Dosen)

**What to build:** Mengalihkan seluruh pengalaman **Tanda Tangan Mandiri** bagi **Mahasiswa** dan **Dosen** dari `{{ttd_saya}}` ke token tunggal `{{ttd}}` (sesuai **ADR-0016** yang memperbarui token pada **ADR-0015**), sehingga pengguna hanya perlu menyematkan `{{ttd}}` pada dokumen pribadinya sementara `{{qr_verifikasi}}` tetap opsional, tanpa *fallback* sudut halaman, dan privasi dokumen pribadi tetap terisolasi penuh dari **Buku Besar Arsip**.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot

**Status:** done

- [x] Pengunggahan PDF pada **Tanda Tangan Mandiri** (portal **Mahasiswa** maupun **Dosen**) memindai dan mewajibkan keberadaan penanda `{{ttd}}`, serta menolak berkas dengan respons validasi gagal (`422`) dan pesan panduan `{{ttd}}` yang jelas apabila `{{ttd}}` tidak ditemukan—termasuk apabila berkas hanya berisi token lama `{{ttd_saya}}`.
- [x] Penanda `{{qr_verifikasi}}` tetap bersifat sukarela pada **Tanda Tangan Mandiri**: dokumen yang memuat `{{ttd}}` tanpa `{{qr_verifikasi}}` tetap berhasil disahkan dengan spesimen tertempel tepat di lokasi `{{ttd}}` dan tanpa menggambar QR sudut halaman, sedangkan **Kode Pengajuan** (`MND-...`) tetap tersemat untuk **Verifikasi Dokumen** publik.
- [x] Seluruh panduan antarmuka, label, pesan status validasi klien, dan daftar penanda wajib untuk kategori `tanda_tangan_mandiri` di portal **Mahasiswa** dan **Dosen** menampilkan `{{ttd}}` dan tidak lagi menyebut `{{ttd_saya}}`.
- [x] Isolasi privasi berkas **Tanda Tangan Mandiri** (pengecualian dari **Buku Besar Arsip** serta pembatasan pratinjau/unduh eksklusif pemilik sesuai **ADR-0015**) tetap terjaga tanpa regresi.
- [x] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi alur unggah, validasi penolakan `{{ttd_saya}}`/tanpa penanda, dan pengesahan PDF ber-`{{ttd}}` (dengan dan tanpa `{{qr_verifikasi}}`) untuk aktor **Mahasiswa** maupun **Dosen**, beserta pemeriksaan kontrak teks UI pada halaman **Tanda Tangan Mandiri**.

## Revisi dari Code Review

- [x] **Pembersihan data uji patuh ADR-0012**: Ganti pemanggilan `set_config('signet.allow_maintenance', 'on', false)` pada level sesi di luar transaksi pada pengujian **Tanda Tangan Mandiri** agar menggunakan pembersihan *transaction-local* terstandar (`TestDbCleanup::deleteDocuments`) di dalam transaksi.
- [x] **Resolusi penanda wajib kategori `tanda_tangan_mandiri` tidak terbajak metadata template lama**: Pastikan resolusi **Penanda Sistem** wajib untuk kategori `tanda_tangan_mandiri` pada model **Jenis Dokumen** selalu mengembalikan `{{ttd}}` (tidak lagi `{{ttd_saya}}`), sekalipun metadata versi template bawaan di basis data sebelum Ticket 09 masih memuat `{{ttd_saya}}` (serta selaraskan ekspektasi `SBM-01` pada pengujian validasi penanda mahasiswa eksisting).
- [x] **Penyelarasan istilah Glossary pada UI**: Perbarui sisa frasa `"penanda variabel {{ttd}}"` / `"variabel {{ttd}}"` pada antarmuka **Tanda Tangan Mandiri** (**Mahasiswa** & **Dosen**) menjadi `"penanda sistem {{ttd}}"` atau `"penanda {{ttd}}"` agar patuh `GLOSSARY.md`.
