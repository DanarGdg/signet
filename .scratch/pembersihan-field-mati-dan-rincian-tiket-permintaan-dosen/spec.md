# Spec: Pembersihan Field Mati dan Penyelarasan Rincian Tiket Permintaan Dosen

Status: resolved

## Problem Statement

Setelah formulir pengajuan **Tiket Permintaan Dosen** disederhanakan dengan menghapus input *Tanggal Kegiatan* dan *Usulan Penandatangan* serta mengganti label penerima surat menjadi **Ditujukan Kepada** yang bersifat opsional, tampilan halaman detail dan struktur basis data masih menyisakan jejak skema lama yang membingungkan pengguna:

- **Baris field kosong dan fallback menyesatkan di halaman detail**: setiap **Tiket Permintaan Dosen** baru selalu menampilkan baris `Tanggal kegiatan: -` pada halaman detail **Dosen** maupun **Staff TU** (termasuk bug pengecekan kondisi di detail **Staff TU** yang menganggap tanda `'-'` sebagai nilai terisi). Di sisi **Dosen**, baris `Usulan Penandatangan` juga selalu muncul dengan teks *"Biar Staff TU yang menentukan"*, sedangkan di sisi **Staff TU** baris `Penandatangan` selalu tampil `-`—padahal **Dosen** tidak pernah lagi diberi input tersebut saat mengajukan tiket.
- **Ketidakkonsistenan antara tiket lama (seeder) dan tiket baru**: sebagian tiket seeder masih menyimpan nilai `activity_date` dan `signer_role` di basis data sementara tiket baru selalu bernilai `NULL`, sehingga saat demo atau pemakaian operasional, tiket lama menampilkan dua baris rincian yang tidak dimiliki tiket baru.
- **Label dan perilaku penerima surat tidak seragam**: formulir buat tiket dan panel ringkasan pada halaman **Buat Surat** memakai label **Ditujukan Kepada** yang bersifat opsional (disembunyikan jika kosong), namun halaman detail **Dosen** dan **Staff TU** masih memakai label lama *Tujuan surat* dan tetap menampilkan baris `-` saat kosong.
- **Keterangan penandatangan pada tiket selesai masih mengandalkan kolom mati**: pada daftar dan detail **Dosen** untuk **Tiket Permintaan Dosen** berstatus `selesai` melalui jalur resmi, label *"Ditandatangani ..."* pada kartu *Surat terbit* dan stepper bergantung pada kolom usulan lama `signer_role` sebelum jatuh ke teks generik `'Pejabat'`, bukan merujuk pada **Penandatangan** aktual yang benar-benar membubuhkan **Tanda Tangan Digital** pada dokumen resmi tertaut.
- **Kolom basis data yang tidak terpakai menjadi Entitas Mati**: kolom `activity_date` dan `signer_role` pada tabel `permintaan_dosen` tidak lagi dapat diisi oleh alur aplikasi mana pun, sehingga berisiko terus memicu regresi atau salah asumsi bila tidak dibersihkan melalui **Migrasi Skema**.

## Solution

Membersihkan seluruh jejak field mati *Tanggal Kegiatan* dan *Usulan Penandatangan* dari kode aplikasi, antarmuka, dan basis data, sekaligus menyelaraskan tampilan rincian **Tiket Permintaan Dosen** di sisi **Dosen** dan **Staff TU**:

- **Halaman detail yang bersih dan seragam di kedua peran**: menghapus baris *Tanggal kegiatan* dan *Usulan Penandatangan*/*Penandatangan* dari halaman detail **Dosen** dan **Staff TU** sehingga setiap **Tiket Permintaan Dosen** menampilkan struktur rincian yang konsisten tanpa field hantu.
- **Penyelarasan *Ditujukan Kepada***: mengganti label *Tujuan surat* menjadi **Ditujukan Kepada** pada halaman detail **Dosen** dan **Staff TU**, serta menyembunyikan baris tersebut secara otomatis ketika nilainya kosong agar konsisten dengan panel ringkasan tiket di halaman **Buat Surat**.
- **Info Penandatangan aktual pada tiket selesai jalur resmi**: memperkaya pembacaan detail dan daftar **Tiket Permintaan Dosen** sisi **Dosen** agar menampilkan identitas **Penandatangan** aktual terakhir dari dokumen resmi tertaut (`related_document_id`), dengan fallback `'Pejabat'` bila informasi penandatangan tertaut tidak tersedia.
- **Kontraksi skema untuk menghapus Entitas Mati**: memutus seluruh pembacaan dan penulisan `activity_date` serta `signer_role` di lapisan aplikasi terlebih dahulu, kemudian menghapus kedua kolom tersebut secara permanen dari tabel `permintaan_dosen`, definisi skema utama, dan seluruh seeder, serta memperbarui catatan arsitektur pada **ADR-0007**.

## User Stories

1. Sebagai **Dosen**, saya ingin halaman detail **Tiket Permintaan Dosen** tidak lagi menampilkan baris *Tanggal kegiatan* berisi tanda `-`, agar rincian tiket yang saya lihat sesuai dengan data yang benar-benar saya isi di formulir.
2. Sebagai **Dosen**, saya ingin halaman detail **Tiket Permintaan Dosen** tidak lagi menampilkan baris *Usulan Penandatangan* dengan teks *"Biar Staff TU yang menentukan"*, agar saya tidak bingung mencari fitur usulan penandatangan yang memang sudah ditiadakan.
3. Sebagai **Dosen**, saya ingin label penerima surat pada halaman detail **Tiket Permintaan Dosen** tertulis **Ditujukan Kepada** (bukan *Tujuan surat*), agar istilahnya konsisten dengan formulir pengajuan.
4. Sebagai **Dosen**, saya ingin baris **Ditujukan Kepada** disembunyikan pada halaman detail **Tiket Permintaan Dosen** apabila saya mengosongkannya (misalnya untuk surat internal), agar tampilan rincian tetap ringkas tanpa baris `-`.
5. Sebagai **Dosen**, saya ingin baris **Ditujukan Kepada** tetap ditampilkan dengan jelas pada halaman detail **Tiket Permintaan Dosen** apabila saya mengisi penerima surat, agar saya dapat memverifikasi tujuan surat yang saya ajukan.
6. Sebagai **Dosen**, saya ingin kartu *Surat terbit* dan langkah *Surat Diajukan* pada halaman detail serta halaman daftar **Tiket Permintaan Dosen** berstatus `selesai` (jalur penandatanganan resmi) menampilkan nama atau jabatan **Penandatangan** aktual dari dokumen resmi yang telah disahkan, agar saya mengetahui siapa pejabat yang benar-benar menandatangani surat saya.
7. Sebagai **Dosen**, saya ingin keterangan penandatangan pada tiket `selesai` jalur resmi jatuh secara aman ke label `'Pejabat'` apabila dokumen resmi tertaut belum atau tidak memiliki catatan penandatangan, agar halaman tidak pernah menampilkan nilai kosong atau error.
8. Sebagai **Dosen**, saya ingin tampilan rincian tiket lama (hasil seeder) dan tiket yang baru saya buat memiliki struktur baris yang 100% seragam, agar tidak timbul kebingungan perbedaan fitur antar-tiket.
9. Sebagai **Staff TU**, saya ingin halaman detail **Tiket Permintaan Dosen** tidak lagi menampilkan baris *Tanggal kegiatan* (`-`) dan *Penandatangan* (`-`), agar fokus pemeriksaan tertuju pada informasi operasional yang relevan (*Jenis surat*, **Ditujukan Kepada**, *Keperluan*, *Dibutuhkan paling lambat*, *Ditujukan ke*, *Catatan dosen*, dan **Lampiran Permintaan Dosen**).
10. Sebagai **Staff TU**, saya ingin label penerima surat pada halaman detail **Tiket Permintaan Dosen** tertulis **Ditujukan Kepada** dan disembunyikan saat kosong, agar konsisten dengan panel *Ringkasan Tiket Permintaan Dosen* pada halaman **Buat Surat**.
11. Sebagai **Staff TU**, saya ingin proses pembuatan **Tiket Permintaan Dosen** baru dan penampilan daftar maupun detail tiket tetap berjalan mulus tanpa ketergantungan pada kolom `activity_date` dan `signer_role`.
12. Sebagai pengembang dan pengelola sistem, saya ingin kolom **Entitas Mati** `activity_date` dan `signer_role` dihapus permanen dari tabel `permintaan_dosen`, skema utama, dan seluruh seeder melalui **Migrasi Skema** yang idempoten, agar tidak ada kolom usang yang memicu bug berulang.
13. Sebagai pengembang dan pengelola sistem, saya ingin dokumentasi **ADR-0007** diperbarui singkat untuk mencerminkan penghapusan kolom mati `activity_date` dan `signer_role`, agar dokumentasi arsitektur tetap sinkron dengan skema dan perilaku aplikasi terkini.

## Implementation Decisions

- **Pemisahan Pemanggil Aplikasi Sebelum Kontraksi Skema (*Decouple → Contract*)**:
  - Seluruh pembacaan dan penulisan kolom `activity_date` serta `signer_role` dihapus terlebih dahulu dari modul model **Tiket Permintaan Dosen**, controller pengajuan **Dosen**, serta tampilan detail **Dosen** dan **Staff TU**. Pendekatan ini menjaga aplikasi dan pengujian tetap hijau sebelum kolom dihapus dari basis data.
  - Kontraksi basis data dijalankan setelah tidak ada lagi pemanggil aplikasi yang mengakses kedua kolom tersebut.
- **Pembersihan Antarmuka Detail Dosen & Staff TU**:
  - Pada halaman detail **Tiket Permintaan Dosen** sisi **Dosen** dan sisi **Staff TU**, baris *Tanggal kegiatan* dan baris *Usulan Penandatangan*/*Penandatangan* dihapus sepenuhnya. Penataan garis pemisah baris terakhir pada kartu rincian disesuaikan agar tetap rapi setelah baris terbawah bergeser ke *Ditujukan ke*.
  - Label *Tujuan surat* di kedua halaman detail diganti menjadi **Ditujukan Kepada**.
  - Baris **Ditujukan Kepada** hanya dirender ketika `target_recipient` memiliki isi non-kosong setelah trim; saat `NULL` atau kosong, seluruh baris disembunyikan.
- **Resolusi Penandatangan Aktual untuk Tiket `selesai` Jalur Resmi**:
  - Modul model **Tiket Permintaan Dosen** pada operasi pembacaan detail dan daftar milik **Dosen** mengambil informasi **Penandatangan** aktual terakhir dari dokumen resmi tertaut (`related_document_id`): memprioritaskan rekaman **Tanda Tangan Digital** terbaru pada tabel tanda tangan (`signatures` bertipe `digital`) yang digabungkan dengan profil **Dosen** dan label jabatan pada **Tahapan Persetujuan Dokumen** (`document_approval_steps`), dengan cadangan tahapan penandatanganan (`action_type = 'sign'`, `status = 'approved'`) terakhir apabila diperlukan.
  - Format informasi yang ditampilkan pada kartu *Surat terbit* dan stepper sisi **Dosen** tetap ringkas (`<identitas penandatangan aktual> · <tanggal Indonesia>`), menggunakan waktu penandatanganan aktual bila tersedia (atau waktu kirim/pembaruan tiket sebagai cadangan) serta fallback label `'Pejabat'` apabila tidak ada catatan **Penandatangan** tertaut.
  - Jalur kirim langsung oleh **Staff TU** tanpa tanda tangan pejabat (`is_sent_without_official = true`) tetap mempertahankan tampilan khusus pengiriman langsung tanpa label *"Ditandatangani"*.
- **Kontraksi Skema, Seeder, dan Dokumentasi Domain**:
  - Menyediakan skrip **Migrasi Skema** yang aman dan idempoten untuk menghapus kolom `activity_date` dan `signer_role` dari tabel `permintaan_dosen` (`DROP COLUMN IF EXISTS`), serta menerapkannya pada basis data lokal.
  - Menghapus definisi kolom dan komentar `activity_date` serta `signer_role` dari skema utama basis data dan membersihkan kedua kolom tersebut dari seluruh skrip seeder (utama, demo, dan pengujian) agar proses seeding ulang berjalan bersih tanpa error.
  - Memperbarui **ADR-0007** secara ringkas untuk mencatat penghapusan kolom **Entitas Mati** `activity_date` dan `signer_role` serta penarikan informasi **Penandatangan** aktual dari dokumen resmi tertaut. Tidak diperlukan ADR baru maupun perubahan pada **GLOSSARY.md** karena istilah **Tiket Permintaan Dosen**, **Penandatangan**, **Tanda Tangan Digital**, dan **Entitas Mati** sudah akurat.

## Testing Decisions

- **Prinsip Pengujian**: Pengujian hanya memverifikasi perilaku eksternal dan kontrak domain (HTML yang dirender pada detail/daftar **Dosen** dan detail **Staff TU**, status/respons penyimpanan tiket baru, keberadaan/ketiadaan kolom pada katalog skema PostgreSQL, jalannya seeder ulang, serta akurasi label **Penandatangan** aktual pada tiket `selesai`), tanpa mengikat pada detail implementasi internal.
- **Seam Pengujian Tunggal (Highest Existing Seam)**:
  - Menggunakan satu seam pengujian integrasi tertinggi yang sudah baku di repositori: eksekusi siklus hidup controller terisolasi melalui `IsolatedPhpRunner` terhadap basis data PostgreSQL nyata (dengan pembersihan `TestDbCleanup`), dijalankan via runner pengujian terarah per tiket dan runner regresi penuh + smoke test & pengujian tampilan dinamis pada tiket final.
- **Modul & Perilaku yang Diuji**:
  1. **Detail & Daftar Tiket Sisi Dosen dan Detail Sisi Staff TU**: memverifikasi ketiadaan label *Tanggal kegiatan*, *Usulan Penandatangan*, *Penandatangan*, dan *Tujuan surat*; kemunculan **Ditujukan Kepada** saat `target_recipient` terisi dan ketiadaannya saat kosong/`NULL`; serta tampilan **Penandatangan** aktual dari dokumen resmi tertaut pada tiket `selesai` jalur resmi (dan fallback `'Pejabat'` bila tanpa penandatangan tertaut).
  2. **Kontraksi Skema, Penyimpanan Tiket Baru & Regresi Prior Art**: memverifikasi kolom `activity_date` dan `signer_role` tidak lagi ada di tabel `permintaan_dosen`, pembuatan **Tiket Permintaan Dosen** baru berhasil tanpa kedua kolom tersebut, seeder berjalan bersih, dan seluruh suite prior art lolos tanpa regresi.
- **Prior Art Pengujian**:
  - Mengikuti pola dan menyelaraskan suite prior art yang sudah ada: `DosenMintaSuratCancelDetailSearchPolishTest`, `DosenMintaSuratFormSimplificationAndFilterTest`, `StaffPermintaanDosenDetailProtectionAndPolishTest`, `PermintaanDosenSeederTest`, `ControllerDatabaseSeparationTest`, `Issue08DosenPortalActionsHistoryDashboardMintaSuratTest`, `MultiJurusanPermintaanDosenIsolationTest`, `StaffPermintaanDosenIsolationModalStateAndDownloadTest`, `StaffSubmissionFromRequestHandoffTest`, dan `PermintaanDosenStatusExpandFoundationTest`.

## Out of Scope

- Mengembalikan input *Tanggal Kegiatan* (baik wajib maupun opsional) atau input *Usulan Penandatangan* pada formulir pembuatan **Tiket Permintaan Dosen**.
- Perubahan pada formulir **Buat Surat** milik **Staff TU**, alur **Tahapan Persetujuan Dokumen**, atau mekanisme **Tanda Tangan Digital** itu sendiri.
- Perubahan tampilan tabel daftar **Tiket Permintaan Dosen** sisi **Staff TU** di luar penghapusan ketergantungan kolom mati di lapisan query/model.
- Pembuatan ADR baru di luar pembaruan ringkas pada **ADR-0007**.

## Further Notes

- Spesifikasi ini melengkapi pekerjaan sebelumnya pada **Tiket Permintaan Dosen** dengan menuntaskan fase *contract* untuk dua kolom **Entitas Mati** (`activity_date` dan `signer_role`) yang sebelumnya masih dibiarkan nullable.
- Seluruh terminologi mengacu pada **GLOSSARY.md** dan menghormati **ADR-0007** serta **ADR-0009**.
