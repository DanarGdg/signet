# 01: Penyelarasan Seeder Dasar dan Pengujian ke Template Resmi serta Tahapan Lengkap

**What to build:** Memperbarui seluruh data transaksi dokumen dan **Versi Berkas** pada seeder dasar serta seeder pengujian agar tidak lagi menunjuk ke `sample_template.pdf` maupun `sample_template_v1.pdf`, melainkan menggunakan berkas PDF template resmi di direktori penyimpanan template sesuai **Jenis Dokumen** masing-masing. Sekaligus melengkapi baris **Tahapan Persetujuan Dokumen** pada seeder untuk seluruh dokumen berjalur pejabat maupun langsung ke dosen di semua status, menyelaraskan `PGJ-2026-0232` (`Surat Rekomendasi Lomba`) ke **Rute Persetujuan Default** `REC-LOMBA`, serta menyesuaikan judul dan subjek dokumen **Tanda Tangan Mandiri** bertipe `SBM-01` (termasuk `MND-2026-0038`) dengan template `Surat Bebas Perpustakaan / Mandiri`.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Seluruh baris dokumen dan **Versi Berkas** pada seeder dasar serta seeder pengujian menunjuk ke berkas PDF nyata di penyimpanan template yang sesuai dengan `document_type_id` masing-masing (nol kemunculan `sample_template.pdf` dan `sample_template_v1.pdf` di kedua file seeder).
- [x] Dokumen `PGJ-2026-0232` (`Surat Rekomendasi Lomba`, `REC-LOMBA`) memiliki baris **Tahapan Persetujuan Dokumen** yang sesuai dengan **Rute Persetujuan Default** `REC-LOMBA`, yaitu **Staff TU** (pemeriksaan awal, `step_order = 0`, status `pending`) diikuti **Kajur** (`step_order = 1`, status `pending`), tanpa langkah `Kaprodi`.
- [x] Seluruh dokumen berjalur pejabat dan langsung ke dosen pada seeder dasar maupun seeder pengujian — termasuk yang berstatus `checking_staff`, `in_verification`, `waiting_signature`, `signed`, `revision_needed`, dan `rejected` — memiliki baris **Tahapan Persetujuan Dokumen** lengkap (termasuk baris `staff_tu` di `step_order = 0` untuk **Jenis Dokumen** ber-**Lingkup Pemeriksaan** `prodi` atau `jurusan`, dengan status `pending` saat `checking_staff`, `approved` setelah diteruskan, dan `rejected` jika ditolak di tahap **Staff TU**).
- [x] Judul dan subjek dokumen sampel **Tanda Tangan Mandiri** yang berelasi dengan `SBM-01` pada seeder dasar (termasuk `MND-2026-0038`) diselaraskan agar konsisten dengan template `Surat Bebas Perpustakaan / Mandiri`.
- [x] Pengujian integritas seeder (seperti `DocumentTemplatesAndApprovalRoutesSeederTest` dan `MultiDepartmentSampleTransactionsAndIntegrityTest`) lulus setelah seeder dijalankan ke basis data.
