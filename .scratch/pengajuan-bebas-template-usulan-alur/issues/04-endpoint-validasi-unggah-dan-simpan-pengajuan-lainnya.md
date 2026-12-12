# 04: Endpoint Validasi Unggah & Simpan Pengajuan `Lainnya` ke Antrean Staff TU

**What to build:** Mengaktifkan alur backend lengkap untuk pengajuan `Lainnya` oleh **Mahasiswa** pada endpoint validasi unggah dan simpan pengajuan: menerima **Usulan Alur** berisi 1 hingga 5 **Penandatangan**, menegakkan validasi penanda PDF ketat 1-ke-1 (`{{ttd_1}}..{{ttd_n}}`, `{{qr_verifikasi}}` opsional), mendeteksi serta menyimpan status `{{nomor_surat}}`, dan menyimpan pengajuan di bawah jenis sistem `SYS-LAINNYA` dengan `route_type = 'pejabat'` serta status awal pemeriksaan **Staff TU** sehingga masuk secara eksklusif ke antrean **Staff TU Program Studi** pemohon dan tercatat di **Buku Besar Arsip**.

**Blocked by:** 01: Fondasi Jenis Sistem `SYS-LAINNYA` & Status Deteksi Nomor Surat per Dokumen, 02: Validasi Penanda PDF Ketat 1-ke-1 & Deteksi `{{nomor_surat}}`, 03: Opsi Penerima Unit & Validasi Aturan Usulan Alur Mahasiswa

**Status:** done

- [x] Endpoint validasi unggah untuk `Lainnya` membaca daftar **Usulan Alur** yang dikirim (1–5 **Penandatangan**), menghitung slot wajib `{{ttd_1}}..{{ttd_n}}`, menjalankan pemindaian PDF ketat 1-ke-1 (menolak penanda kurang maupun penanda yatim `{{ttd}}` / `{{ttd_*}}`), membiarkan `{{qr_verifikasi}}` opsional, dan mengembalikan status deteksi `{{nomor_surat}}` pada respons JSON.
- [x] Endpoint simpan pengajuan untuk `Lainnya` memvalidasi ulang **Usulan Alur** dan berkas PDF secara server-side (termasuk batas 1–5 penandatangan, anti-duplikasi langsung & silang, serta kecocokan ketat 1-ke-1 penanda tanda tangan) sebelum membuat berkas atau transaksi dokumen.
- [x] Pengajuan `Lainnya` yang sah disimpan menggunakan jenis sistem `SYS-LAINNYA` (serta fallback kode konstanta yang valid pada handler `create`) dengan `route_type = 'pejabat'`, `status = 'checking_staff'`, langkah pemeriksaan **Staff TU** aktif di urutan awal (`step_order = 0`), diikuti langkah 1..N dari **Usulan Alur** lengkap dengan `signature_marker` eksplisit `{{ttd_1}}..{{ttd_n}}`, serta menyimpan status deteksi `{{nomor_surat}}`.
- [x] Dokumen `Lainnya` yang baru diajukan **Mahasiswa** (baik 1 maupun >1 **Penandatangan**) muncul secara eksklusif di antrean pemeriksaan **Staff TU Program Studi** asal mahasiswa, ditolak aksesnya (`403`) oleh **Staff TU Jurusan** maupun **Staff TU Program Studi** lain sesuai isolasi antrean ADR-0018, dan tidak pernah langsung masuk ke antrean **Penandatangan** sebelum diteruskan **Staff TU**.
- [x] Dokumen `Lainnya` yang disimpan tercatat dalam cakupan **Buku Besar Arsip** (mengikuti aturan status arsip untuk `route_type = 'pejabat'`).
- [x] Pengujian integrasi melalui boundary controller terisolasi memverifikasi respons validasi unggah (sukses, penanda kurang, penanda yatim, dengan/tanpa QR, dengan/tanpa `{{nomor_surat}}`), penyimpanan sukses 1 maupun multi-penandatangan (kombinasi **Dosen** & **Jabatan Struktural**), penolakan input tidak sah, serta isolasi antrean **Staff TU Program Studi**.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Standards & Spec — Hard Violation / Fatal Bug]** Di `app/Controllers/Mahasiswa/SubmissionController.php:60`, fallback kode menggunakan konstanta `DocumentType::CODE_SYS_LAINNYA` yang tidak didefinisikan (konstanta yang ada di `app/Models/DocumentType.php:21` adalah `DocumentType::CODE_LAINNYA`). Jika `findActiveLainnyaType()` mengembalikan `null`, PHP akan melempar fatal `Error: Undefined constant`.
  - **Perbaikan yang diperlukan:** Ganti `DocumentType::CODE_SYS_LAINNYA` menjadi `DocumentType::CODE_LAINNYA`.
- **[Standards — Cleanliness / Judgement Call]** `SubmissionController` menginstansiasi `(new StudentProposedFlowService())` secara inline di dua tempat (baris 70 dan 431). Sebaiknya simpan sebagai properti di `__construct()` konsisten dengan `$docTypeModel` dan `$submissionModel`.
