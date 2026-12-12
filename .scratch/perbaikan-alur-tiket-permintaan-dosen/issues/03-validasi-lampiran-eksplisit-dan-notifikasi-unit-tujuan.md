# 03: Validasi Lampiran Eksplisit & Pengiriman Notifikasi ke Staff TU Unit Tujuan

**What to build:** Memastikan **Dosen** menerima umpan balik validasi yang lengkap untuk setiap kesalahan isian maupun unggahan **Lampiran Permintaan Dosen** (tanpa berkas yang diam-diam hilang), sekaligus memperbaiki pengiriman **Notifikasi** saat **Tiket Permintaan Dosen** baru dibuat agar menjangkau seluruh **Staff TU** aktif pada **Unit Akademik** tujuan.

**Blocked by:** 02: Penyaringan `Jenis Dokumen` & Penyederhanaan Formulir Buat Tiket Dosen

**Status:** done

- [x] Seluruh kunci error validasi yang dikembalikan server pada pembuatan **Tiket Permintaan Dosen** (termasuk `document_type_id`, `nama_surat_kustom`, `target_recipient`, `purpose`, `needed_by`, `directed_to`, `target_academic_unit_id`, dan `attachments`) ditampilkan secara jelas di antarmuka formulir (baik pada respons AJAX JSON 422 maupun redirect flash non-AJAX) tanpa ada error yang tersembunyi diam-diam.
- [x] Validasi server atas **Lampiran Permintaan Dosen** menegakkan batas maksimal 5 berkas per tiket, ukuran maksimal 10 MB per berkas, serta kecocokan ekstensi dan tipe MIME nyata (`pdf`, `doc`, `docx`, `xls`, `xlsx`); apabila ada berkas yang melanggar batas jumlah, ukuran, ekstensi, atau MIME, pengajuan ditolak dengan pesan error eksplisit (422 / flash error) dan tidak ada tiket maupun berkas parsial yang tersimpan.
- [x] Saat **Tiket Permintaan Dosen** baru berhasil dibuat, sistem mengirimkan **Notifikasi** kepada seluruh akun **Staff TU** aktif yang terikat pada `target_academic_unit_id` (baik melalui tabel keanggotaan staff maupun penugasan admin unit), tidak lagi menggunakan kueri satu baris `LIMIT 1`.
- [x] Apabila **Unit Akademik** tingkat program studi yang menjadi `target_academic_unit_id` belum memiliki akun **Staff TU** aktif, **Notifikasi** otomatis dialihkan (fallback) ke seluruh akun **Staff TU** aktif pada **Unit Akademik** jurusan induknya, dan tidak pernah bocor ke **Staff TU** dari jurusan lain.
- [x] Pengujian integrasi melalui boundary controller **Dosen** memverifikasi penolakan eksplisit untuk >5 lampiran dan berkas dengan MIME palsu/tidak diizinkan, keberhasilan unggah lampiran valid, serta verifikasi tabel **Notifikasi** di PostgreSQL untuk skenario target prodi ber-staff, target jurusan, dan fallback prodi tanpa staff (termasuk isolasi lintas jurusan).

## Comments

- **[Code Review — Standards & Spec]**:
  1. *(Spec Bug — Fixed)* `FileUpload::validateLecturerAttachments()` untuk `.xlsx` sebelumnya memeriksa `['xl/workbook.xml', '[Content_Types].xml']` dengan logika OR, sehingga `.docx` yang diganti ekstensi menjadi `.xlsx` berpotensi lolos jika terdeteksi sebagai `application/zip`. Diperbaiki menjadi hanya memeriksa `['xl/workbook.xml']` pada `FileUpload::validateNonPdfAttachmentFormat()`, sekaligus menyederhanakan duplikasi validasi format lampiran non-PDF dan menambahkan kasus uji `fake_xlsx_docx` di `DosenMintaSuratAttachmentAndNotificationTest`.
