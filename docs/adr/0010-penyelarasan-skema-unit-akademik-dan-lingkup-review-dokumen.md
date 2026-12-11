# Penyelarasan Skema Unit Akademik dan Lingkup Pemeriksaan Dokumen

## Context
Sebelum integrasi modul Master Admin dan konsolidasi alur pengajuan, verifikasi draf dokumen oleh Staff TU tidak memiliki isolasi antrean berdasarkan unit akademik yang ketat. Staf tata usaha pada suatu program studi dapat melihat dan mengakses berkas pengajuan mahasiswa dari program studi lain. Selain itu, formulir pengajuan surat mahasiswa belum memvalidasi apakah jenis dokumen yang dipilih sesuai dengan program studi asal mahasiswa, dan mahasiswa dari kelas kerja sama atau kemitraan industri membutuhkan representasi penamaan kelas yang lebih panjang (hingga 50 karakter) agar tidak mengalami pemotongan data (*data truncation*).

Branch `main` memperkenalkan peran Master Admin, perombakan struktur unit kelembagaan (`academic_units`), pembatasan antrean pemeriksaan (`review_scope`), dan validasi kesesuaian jenis dokumen per unit akademik mahasiswa. Integrasi ke branch `mahasiswa` memerlukan pembakuan keputusan arsitektural ini untuk memastikan konsistensi hak akses, integritas persuratan, dan pemisahan wewenang.

## Decision
1. **Peran Master Admin dan Hirarki Unit Akademik**:
   Menetapkan Master Admin sebagai pengelola tunggal tingkat sistem untuk struktur kelembagaan kampus (`academic_units`), penugasan afiliasi dosen, dan manajemen akun pengguna lintas peran.
2. **Isolasi Antrean Melalui Lingkup Pemeriksaan (*Review Scope*)**:
   > _Diperbarui sebagian oleh [ADR-0018](0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md)_: Aturan kewenangan **Staff TU Jurusan** atas antrean berlingkup `prodi` telah digantikan dengan isolasi antrean ketat (`jurusan` hanya `review_scope = 'jurusan'`, `prodi` hanya `review_scope = 'prodi'`).

   Membatasi antrean dan detail pemeriksaan Staff TU berdasarkan unit akademik pemohon atau tujuan dokumen. Staff TU tingkat program studi hanya berhak memeriksa dan memproses pengajuan mahasiswa di bawah unit program studinya. Staff TU tingkat jurusan menangani dokumen yang berlingkup jurusan (`review_scope = 'jurusan'`) serta memiliki kewenangan melihat dan memproses (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`) pengajuan berlingkup program studi (`review_scope = 'prodi'`) dari seluruh program studi di bawah naungan jurusannya, sementara notifikasi awal pengajuan `prodi` tetap ditujukan kepada Staff TU Program Studi terkait. Akses terhadap dokumen di luar lingkup unit akademik ditolak secara otomatis oleh sistem.
3. **Validasi Formulir Pengajuan Mahasiswa Berbasis Unit**:
   Formulir pengajuan surat mahasiswa secara otomatis memfilter jenis dokumen yang aktif dan relevan bagi unit akademik mahasiswa bersangkutan. Mahasiswa tanpa afiliasi program studi yang valid dicegah dari membuat draf pengajuan baru.
4. **Penyelarasan Kapasitas Atribut Mahasiswa**:
   Menyesuaikan panjang kolom kelas mahasiswa menjadi 50 karakter pada skema basis data untuk mengakomodasi format penamaan kelas kemitraan industri dan kerja sama.

## Consequences
- **Positif**:
  - Kerahasiaan berkas antar program studi dan jurusan terlindungi melalui isolasi antrean verifikasi yang terotomatisasi.
  - Beban kerja Staff TU terfokus pada civitas academica di bawah unit tanggung jawabnya.
  - Mencegah kesalahan pengajuan dokumen lintas unit oleh mahasiswa.
  - Data kelas kerja sama mahasiswa tersimpan utuh dan akurat pada dokumen resmi.
- **Konsekuensi / Mitigasi**:
  - Akun mahasiswa yang belum terhubung dengan unit akademik yang valid harus diperbarui melalui Master Admin atau Staff TU sebelum dapat mengajukan surat.
  - Skrip pengujian otomatis (seperti *smoke test*) dan seed data harus mempertahankan data relasi unit akademik yang valid pada setiap akun uji.
