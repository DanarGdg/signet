# 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot

**What to build:** Memampukan basis data, engine pemindai serta penempel PDF, dan layanan pratinjau/penandatanganan (satuan maupun massal) untuk menyimpan dan menempelkan spesimen tanda tangan secara presisi berdasarkan slot **Penanda Sistem** eksplisit (`{{ttd_1}}`, `{{ttd_2}}`, ..., maupun `{{ttd}}`), sambil mempertahankan *fallback* sementara ketika slot belum terisi agar seluruh fitur eksisting tetap hijau selama proses *expand–contract* (mengacu **ADR-0016**).

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Skema basis data dan migrasi inkremental idempoten menambahkan kolom `signature_marker` (`VARCHAR(50) NULL`) pada tabel **Rute Persetujuan Default** (`approval_routes`) dan **Tahapan Persetujuan Dokumen** (`document_approval_steps`) tanpa merusak data atau prosedur eksisting.
- [ ] Engine pemindai penanda PDF mengenali token persis `{{ttd}}` selain `{{ttd_*}}` sehingga indikator keberadaan penanda tanda tangan (`has_ttd`) bernilai benar untuk `{{ttd}}` maupun `{{ttd_1}}`, `{{ttd_2}}`, dst.
- [ ] Engine penempel tanda tangan PDF memproses token persis `{{ttd}}` selain `{{ttd_*}}` pada mode penempatan berbasis koordinat penanda (menutup teks penanda dengan kotak putih lalu menempelkan spesimen tanda tangan) dan tidak pernah jatuh ke *fallback* sudut halaman saat koordinat `{{ttd}}` tersedia.
- [ ] Pembuatan pratinjau tanda tangan, penandatanganan tahap antara, penandatanganan tahap final (satuan), dan **Tanda Tangan Massal** (*bulk sign*) oleh **Dosen** membaca `signature_marker` dari baris langkah persetujuan aktif sebagai sumber utama penentuan koordinat penempelan, dan hanya menggunakan pemetaan lama sebagai *fallback* sementara jika `signature_marker` bernilai `NULL`.
- [ ] Pengalokasian **Nomor Surat Resmi** (`{{nomor_surat}}`) dan penempelan `{{qr_verifikasi}}` pada tahap final tetap berjalan utuh sesuai **ADR-0004** tanpa terganggu perubahan penanda tanda tangan.
- [ ] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi: (a) pemindaian dan penempelan presisi pada PDF berisi `{{ttd}}`, (b) penempelan multi-penandatangan pada PDF berisi `{{ttd_1}}` dan `{{ttd_2}}` tanpa bentrok (termasuk saat `role_label` keduanya sama-sama `Dosen` atau saat urutan `signature_marker` ditukar), serta (c) pratinjau, single sign, dan bulk sign berhasil menempel pada slot eksplisit masing-masing langkah, sementara seluruh suite pengujian eksisting tetap lulus.
