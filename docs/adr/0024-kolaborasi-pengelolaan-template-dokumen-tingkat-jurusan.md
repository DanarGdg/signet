---
status: accepted
---

# Kolaborasi Pengelolaan Template Dokumen Tingkat Jurusan oleh Staff TU Program Studi

Menetapkan bahwa **Staff TU Program Studi** berwenang menyunting metadata, mengunggah versi baru, dan mengaktifkan ulang versi (*rollback*) pada **Template Dokumen** bersama milik **Unit Akademik** Jurusan induknya secara langsung, sementara aksi destruktif (penghapusan dan perubahan status aktif/nonaktif) serta pembuatan template tingkat jurusan tetap menjadi wewenang eksklusif **Staff TU Jurusan**, melengkapi [ADR-0013](0013-cakupan-unit-pengajuan-dan-arsip-staff-tu.md), [ADR-0018](0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md), dan [ADR-0023](0023-template-dokumen-dual-file-docx-dan-pratinjau-pdf.md).

## Context

Sebelumnya, hak mutasi **Template Dokumen** untuk **Staff TU Program Studi** dibatasi ketat hanya pada template yang dimiliki langsung oleh program studinya sendiri (`academic_unit_id = prodi_id`), sehingga seluruh template bersama tingkat jurusan (seperti *Surat Keterangan Mahasiswa Aktif*, *Surat Rekomendasi Lomba*, dan *Surat Persetujuan MBKM*) bersifat *read-only* bagi **Staff TU Program Studi**. Dalam praktik operasional tata usaha, **Staff TU Program Studi** dan **Staff TU Jurusan** dalam satu jurusan bekerja kolaboratif memelihara format surat bersama tingkat jurusan; pembatasan *read-only* penuh menghambat pembaruan cepat format surat bersama dan menciptakan ketimpangan antarmuka ketika hanya satu jenis template (mis. surat magang prodi) yang dapat dikelola oleh **Staff TU Program Studi**.

Di sisi lain, berbeda dari isolasi ketat antrean pemeriksaan dokumen pada [ADR-0018](0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md), pembaruan **Template Dokumen** memiliki jaring pengaman bawaan berupa riwayat versi *append-only* (dapat di-*rollback* kapan saja), **Log Audit**, dan **Notifikasi** lintas Staff TU dalam cakupan jurusan.

## Decision

1. **Kolaborasi Pemeliharaan Template Tingkat Jurusan**:
   - **Staff TU Program Studi** diizinkan menyunting metadata (**Edit Info**), mengunggah versi berkas baru (**Unggah Versi Baru**), dan mengaktifkan versi tertentu (*rollback* di Riwayat Versi) pada **Template Dokumen** milik **Unit Akademik** Jurusan induknya secara langsung (perubahan langsung berlaku bagi seluruh program studi di bawah jurusan tersebut).
   - Perubahan pada template jurusan oleh **Staff TU Program Studi** tetap memicu pencatatan **Log Audit** dan (bila opsi pemberitahuan aktif) mengirimkan **Notifikasi** ke **Staff TU Jurusan** serta seluruh **Staff TU Program Studi** lain di bawah jurusan induk.
2. **Pemisahan Aksi Destruktif & Siklus Hidup Katalog**:
   - **Hapus Template** (`delete`) dan **ubah status aktif/nonaktif** (`is_active`) pada **Template Dokumen** tingkat jurusan tetap menjadi wewenang eksklusif **Staff TU Jurusan** agar satu program studi tidak dapat secara sepihak menghilangkan template bersama dari katalog program studi lain.
   - Untuk **Template Dokumen** milik program studinya sendiri, **Staff TU Program Studi** tetap memiliki hak kelola penuh (termasuk hapus dan ubah status aktif/nonaktif).
3. **Penguncian Cakupan Jenis Dokumen & Kepemilikan Unit**:
   - Saat **Template Dokumen** tingkat jurusan disunting, kepemilikan `academic_unit_id` tetap berada pada unit jurusan dan pilihan **Jenis Dokumen** dibatasi hanya pada jenis berlingkup jurusan terkait atau global (`NULL`) agar template jurusan tidak secara tidak sengaja terikat ke **Jenis Dokumen** khusus satu program studi.
   - Pembuatan **Template Dokumen** baru (`+ Tambah Template`) oleh **Staff TU Program Studi** tetap otomatis berlingkup program studi miliknya sendiri; pembuatan template baru tingkat jurusan tetap menjadi wewenang **Staff TU Jurusan**.
4. **Batas Pengecualian yang Dipertahankan**:
   - **Staff TU Keuangan** tetap bersifat *read-only* penuh pada seluruh **Template Dokumen** sesuai [ADR-0018](0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md).
   - **Template Dokumen** global (`academic_unit_id IS NULL`, dikelola **Master Admin**) tetap bersifat *read-only* bagi seluruh **Staff TU** (baik jurusan maupun program studi).
5. **Visibilitas Template Nonaktif di Layar Pengelolaan Staff TU**:
   - Daftar pengelolaan `/staff/templates` tetap menampilkan **Template Dokumen** berstatus nonaktif (`is_active = 0`) dengan penanda `Nonaktif` agar **Staff TU** yang berwenang dapat mengaktifkannya kembali, sementara katalog **Mahasiswa** dan formulir pengajuan tetap hanya menampilkan template aktif (`is_active = 1`).

## Considered Options

- **Mempertahankan template jurusan sepenuhnya *read-only* bagi Staff TU Program Studi**: Ditolak karena menghambat pemeliharaan format surat bersama di operasional jurusan yang dikerjakan secara kolaboratif oleh staf TU jurusan dan prodi.
- **Membuat mekanisme salinan/*override* terpisah per program studi saat Staff TU Program Studi menyunting template jurusan**: Ditolak karena memicu duplikasi template bersama tingkat jurusan, memecah konsistensi format surat antar prodi se-jurusan, dan menambah kompleksitas pengelolaan versi.
- **Memberikan hak hapus dan nonaktifkan template jurusan kepada Staff TU Program Studi**: Ditolak karena penghapusan bersifat permanen dan penonaktifan langsung memutus akses katalog seluruh program studi saudara dalam satu jurusan.

## Consequences

- **Positif**:
  - **Staff TU Program Studi** dapat membantu memperbarui isi maupun metadata template bersama jurusan tanpa hambatan birokrasi akun, sementara risiko kesalahan isi tetap termitigasi oleh *rollback* riwayat versi, **Log Audit**, dan **Notifikasi** rekan se-jurusan.
  - Template jurusan tetap terlindungi dari penghapusan, penonaktifan, maupun perpindahan **Jenis Dokumen** ke prodi tunggal secara tidak sengaja.
- **Konsekuensi / Mitigasi**:
  - Lapisan otorisasi `DocumentTemplate` dan `TemplateController` perlu membedakan hak **kelola pembaruan** (edit metadata, unggah versi, aktivasi versi) dengan hak **kelola siklus hidup/destruktif** (hapus & ubah `is_active`), bukan lagi satu flag boolean tunggal `can_manage` saja.
  - Pengujian otomatis lintas peran wajib memverifikasi skenario **Staff TU Program Studi** pada template jurusan (diizinkan edit/unggah versi/aktivasi versi, ditolak `403` saat hapus, menonaktifkan, atau memindahkan ke **Jenis Dokumen** khusus prodi), serta memastikan **Staff TU Keuangan** dan template global tetap *read-only*.
