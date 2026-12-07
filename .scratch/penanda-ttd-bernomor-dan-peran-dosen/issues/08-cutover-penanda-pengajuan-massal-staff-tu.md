# 08: Cutover Penanda Bernomor & `signature_marker` pada Pengajuan Massal Staff TU

**What to build:** Mengalihkan menu **Pengajuan Massal** oleh **Staff TU** agar validasi setiap berkas PDF dalam batch dan pembuatan **Tahapan Persetujuan Dokumen** menggunakan `signature_marker` bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.) alih-alih penanda berbasis nama jabatan, sehingga seluruh dokumen hasil pengajuan massal siap dipratinjau dan disahkan (satuan maupun *bulk sign*) pada koordinat yang tepat.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot; 04: Peran `Dosen` Generik, Slot `{{ttd_1}}`/`{{ttd_2}}`, & Validasi 1-ke-1 pada Master Jenis Dokumen, Template Surat, dan Detail Template Mahasiswa

**Status:** ready-for-agent

- [ ] Validasi berkas PDF per item pada **Pengajuan Massal** memeriksa keberadaan penanda `signature_marker` dari langkah `Tanda Tangan` pada rute yang dikonfigurasi (`{{ttd_1}}`, `{{ttd_2}}`, dst., plus `{{nomor_surat}}` dan `{{qr_verifikasi}}` sesuai ketentuan **Jenis Dokumen**), bukan lagi menurunkannya dari nama jabatan.
- [ ] Setiap dokumen yang berhasil dibuat dalam satu batch **Pengajuan Massal** menyimpan nilai `signature_marker` eksplisit pada seluruh baris `document_approval_steps` bertipe `Tanda Tangan` (`NULL` untuk langkah pemeriksaan dan verifikasi).
- [ ] Antarmuka **Pengajuan Massal** menyertakan `signature_marker` dalam serialisasi langkah alur dan menampilkan informasi penanda secara akurat tanpa merusak perbaikan tata letak dropdown alur yang sudah ada.
- [ ] Pengujian terisolasi terhadap PostgreSQL nyata dan engine PDF nyata memverifikasi validasi batch (menerima PDF ber-`{{ttd_1}}`/`{{ttd_2}}` dan menolak PDF yang tidak memiliki penanda wajib), penyimpanan `signature_marker` pada seluruh dokumen hasil batch, serta keberhasilan penandatanganan dokumen hasil batch tersebut.
