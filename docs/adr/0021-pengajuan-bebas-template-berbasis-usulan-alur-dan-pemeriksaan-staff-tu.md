---
status: accepted
---

# Pengajuan Bebas Template Berbasis Usulan Alur dan Pemeriksaan Staff TU

Menetapkan bahwa **Pengajuan Bebas Template** (`Lainnya`) beralih dari jalur **Pengajuan Langsung ke Dosen** tunggal (`SYS-LAINNYA-DOSEN`) menjadi jalur resmi berbasis **Usulan Alur** oleh **Mahasiswa** yang selalu melalui pemeriksaan awal **Staff TU Program Studi** (`SYS-LAINNYA`, `route_type = 'pejabat'`), menggunakan **Penanda Sistem** bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.) dengan validasi ketat 1-ke-1 saat unggah, serta mengalokasikan **Nomor Surat Resmi** secara kondisional apabila penanda `{{nomor_surat}}` terdeteksi pada berkas PDF aktif. Keputusan ini memperbarui sebagian [ADR-0013](./0013-penanda-wajib-pengajuan-langsung-dosen.md) dan [ADR-0016](./0016-penanda-tanda-tangan-bernomor-dan-peran-dosen-generik.md) khusus untuk **Pengajuan Bebas Template**.

## Context

Sebelumnya, opsi `Lainnya` di formulir pengajuan **Mahasiswa** (`/submissions/create?type=lainnya`) terikat pada jenis sistem `SYS-LAINNYA-DOSEN` (`category = 'langsung_dosen'`, `review_scope = 'dosen'`, `requires_letter_number = 0`) yang mengunci alur hanya kepada **1 Dosen** tanpa pemeriksaan **Staff TU** dan di luar **Buku Besar Arsip**.

Dalam praktiknya, **Mahasiswa** memilih `Lainnya` untuk mengajukan surat apa pun yang belum tersedia pada master **Jenis Dokumen**—termasuk berkas yang membutuhkan lebih dari satu **Dosen**, melibatkan **Jabatan Struktural** (seperti Kaprodi atau Kajur), maupun surat resmi yang memerlukan **Nomor Surat Resmi**. Model 1-dosen sebelumnya terlalu sempit untuk kebutuhan tersebut. Di sisi lain, membiarkan **Staff TU** menyusun alur dari nol tanpa masukan **Mahasiswa** bertabrakan dengan kontrak validasi 1-ke-1 **Penanda Sistem** ([ADR-0016](./0016-penanda-tanda-tangan-bernomor-dan-peran-dosen-generik.md)) dan sifat **Penolakan Dokumen** permanen ([ADR-0020](./0020-penolakan-dokumen-permanen-tanpa-siklus-revisi.md)), karena **Mahasiswa** tidak akan mengetahui berapa banyak penanda tanda tangan yang wajib disisipkan sebelum mengunggah PDF.

## Decision

1. **Cutover Jenis Sistem Tunggal `SYS-LAINNYA` (Selalu Melalui Staff TU)**:
   - Seluruh **Pengajuan Bebas Template** (`Lainnya`) dari **Mahasiswa**—baik beranggotakan 1 maupun lebih dari 1 **Penandatangan**—beralih ke jenis sistem tersembunyi `SYS-LAINNYA` (`category = 'pejabat'`, `review_scope = 'prodi'`, `academic_unit_id = NULL`, `requires_letter_number = 0`) yang menggantikan `SYS-LAINNYA-DOSEN` (tanpa kebutuhan preservasi data *dummy*).
   - Pengajuan selalu berawal di status `checking_staff` dengan `route_type = 'pejabat'`, masuk secara eksklusif ke antrean **Staff TU Program Studi** asal **Mahasiswa** sesuai isolasi antrean [ADR-0018](./0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md), dan tercatat di **Buku Besar Arsip**.
   - Jalur **Pengajuan Langsung ke Dosen** (`langsung_dosen`) kini khusus berlaku bagi **Jenis Dokumen** bertemplate resmi yang dikonfigurasi dengan `review_scope = 'dosen'` (seperti `ACC-TA`).
2. **Penyusunan Usulan Alur Penandatangan oleh Mahasiswa**:
   - Di `/submissions/create?type=lainnya`, **Mahasiswa** menyusun **Usulan Alur** berisi **1 hingga 5 Penandatangan** secara berurutan (semua baris bersifat `Tanda Tangan` / **Penandatangan**, tanpa pilihan **Verifikator** / `ACC` di formulir **Mahasiswa**).
   - Opsi penerima yang dapat dipilih mencakup seluruh **Dosen** aktif dalam lingkup jurusan induk (termasuk **Afiliasi Mengajar** sesuai [ADR-0017](./0017-afiliasi-dosen-tingkat-jurusan-dan-multi-jurusan.md)) serta **Jabatan Struktural** aktif di **Program Studi** mahasiswa sendiri dan **Jurusan** induknya yang saat ini memiliki pejabat aktif (menampilkan nama jabatan sekaligus nama pejabatnya; jabatan kosong disembunyikan).
   - Sistem menolak duplikasi **Jabatan Struktural** maupun personil **Dosen** yang sama dalam satu dokumen (termasuk bila seorang **Dosen** dipilih sekaligus melalui nama personal dan **Jabatan Struktural**-nya), serta menyediakan pengaturan urutan langkah.
3. **Standar Penanda Sistem Bernomor dan Validasi Ketat 1-ke-1 Saat Unggah**:
   - Seluruh **Pengajuan Bebas Template** dibakukan menggunakan **Penanda Sistem** bernomor **`{{ttd_1}}`, `{{ttd_2}}`, dst.** sejak penandatangan pertama, dengan panduan pemetaan real-time di antarmuka formulir yang selalu sinkron dengan urutan **Usulan Alur**.
   - Validasi unggah PDF di sisi **Mahasiswa** menegakkan kecocokan ketat 1-ke-1: wajib memuat seluruh `{{ttd_1}}..{{ttd_n}}` yang dipetakan dan langsung menolak berkas bila terdapat penanda `{{ttd}}` atau `{{ttd_*}}` yatim.
   - Penanda `{{qr_verifikasi}}` tetap bersifat **opsional** (ditempel bila tersedia di PDF, tidak memblokir unggahan bila tidak ada).
4. **Pemeriksaan Staff TU atas Usulan Alur**:
   - Halaman detail antrean **Staff TU** menampilkan penanda visual eksplisit bahwa rangkaian tahapan awal berasal dari **Usulan Alur** **Mahasiswa**.
   - **Staff TU** tetap memiliki kewenangan penuh melalui **Ubah Alur**—termasuk menyisipkan atau mengubah langkah menjadi **Verifikator** (`ACC`), mengganti personil, mengubah urutan, maupun menambah/mengurangi **Penandatangan**—dan dapat langsung menekan **Teruskan** apabila **Usulan Alur** dinilai sudah tepat.
   - Pada modal **Ubah Alur** untuk dokumen `SYS-LAINNYA`, tombol *"Kembalikan ke alur default"* disembunyikan karena tidak memiliki **Rute Persetujuan Default**.
5. **Alokasi Nomor Surat Resmi Kondisional Berbasis Deteksi `{{nomor_surat}}`**:
   - Meskipun `SYS-LAINNYA` memiliki `requires_letter_number = 0` di master `document_types`, sistem mendeteksi keberadaan penanda `{{nomor_surat}}` pada berkas PDF aktif (saat unggah awal maupun setelah **Staff TU** mengunggah perbaikan berkas).
   - Apabila `{{nomor_surat}}` terdeteksi pada berkas PDF final ketika **Penandatangan** terakhir menandatangani, sistem mengalokasikan **Nomor Surat Resmi** secara atomik atas nama **Unit Akademik Program Studi Mahasiswa** dan membubuhkannya ke posisi `{{nomor_surat}}`.
6. **Batasan Ruang Lingkup**:
   - Perubahan awal ini khusus berlaku pada formulir pengajuan `Lainnya` milik **Mahasiswa** (`/submissions/create?type=lainnya`) serta tampilan pemeriksaan dan **Ubah Alur** pada antrean **Staff TU**; formulir pengajuan atas nama milik **Staff TU** (`/staff/submissions/create`) tidak diubah pada fase awal.
   - **Amandemen (Pembukaan Penuh di Pengajuan Satuan Staff TU)**: `/staff/submissions/create` kini **selalu** menyediakan `SYS-LAINNYA` (`Lainnya (Bebas Template)`) di dropdown **Jenis Dokumen**—baik untuk pengajuan reguler **Staff TU** (atas nama **Surat internal jurusan**, **Mahasiswa**, maupun **Dosen**) maupun ketika menindaklanjuti **Tiket Permintaan Dosen** bertipe `Lainnya` (`from_request`)—dengan alur persetujuan disusun manual oleh **Staff TU** (minimal 1 **Penandatangan**), penanda bernomor `{{ttd_1}}`, `{{ttd_2}}`, dst. (validasi 1-ke-1), deteksi kondisional `{{nomor_surat}}`, serta tanpa menampilkan input **Template (opsional)**. **Pengajuan Massal** (`/staff/batch`) tetap dibatasi khusus untuk **Jenis Dokumen** bertemplate resmi.

## Considered Options

- **Alternatif yang ditolak — Alur dikosongkan di sisi Mahasiswa dan disusun sepenuhnya oleh Staff TU**: Ditolak karena **Mahasiswa** tidak dapat mengetahui jumlah penanda `{{ttd_1}}..{{ttd_n}}` yang harus ditanam di PDF sebelum mengunggah, membebani **Staff TU** untuk menebak nama penerima dari isi berkas/catatan, serta mempertinggi risiko **Penolakan Dokumen** permanen ([ADR-0020](./0020-penolakan-dokumen-permanen-tanpa-siklus-revisi.md)).
- **Alternatif yang ditolak — Hybrid langsung multi-Dosen tanpa Staff TU untuk berkas non-pejabat**: Ditolak karena kebijakan operasional menetapkan seluruh **Pengajuan Bebas Template** (`Lainnya`) harus melewati pengawasan administratif **Staff TU** terlebih dahulu agar tata kelola dan pengarsipan seragam.
- **Alternatif yang ditolak — Memberikan opsi `Verifikator (ACC)` di formulir Mahasiswa**: Ditolak demi kesederhanaan UX bagi **Mahasiswa**; penilaian apakah suatu tahapan cukup `ACC` atau harus tanda tangan menjadi wewenang **Staff TU** melalui **Ubah Alur**.

## Consequences

- **Positif**:
  - **Mahasiswa** dapat mengajukan surat di luar katalog template dengan 1 hingga 5 **Penandatangan** (kombinasi **Dosen** dan **Jabatan Struktural**) disertai panduan penanda `{{ttd_1}}..{{ttd_n}}` yang presisi sebelum unggah.
  - **Staff TU Program Studi** memperoleh kontrol penuh atas kelayakan berkas, alur persetujuan, dan keberadaan `{{nomor_surat}}`, tanpa harus menyusun daftar penerima dari nol.
  - Seluruh dokumen `Lainnya` terintegrasi rapi dengan isolasi antrean **Staff TU** ([ADR-0018](./0018-isolasi-ketat-antrean-staff-tu-dan-status-staff-tu-keuangan.md)), standar penanda bernomor ([ADR-0016](./0016-penanda-tanda-tangan-bernomor-dan-peran-dosen-generik.md)), dan **Buku Besar Arsip**.
- **Konsekuensi / Mitigasi Implementasi**:
  - Seluruh dokumen `Lainnya` (termasuk yang hanya ditujukan kepada 1 **Dosen**) kini masuk ke antrean **Staff TU Program Studi**; beban antrean TU akan sedikit meningkat, namun terkendali karena **Usulan Alur** sudah terisi otomatis dan dapat langsung diteruskan bila valid.
  - Logika finalisasi penomoran surat di `DocumentWorkflow` dan pratinjau/detail pemeriksaan **Staff TU** perlu membaca status deteksi `{{nomor_surat}}` pada berkas PDF aktif (bukan semata kolom statis `document_types.requires_letter_number`), serta memperbaruinya setiap kali **Staff TU** mengunggah perbaikan berkas.
  - Skema master (`database/master_admin.sql`), `DocumentType`, `SubmissionController`, `FileUpload::scanPdfMarkers`, serta pengujian terkait `SYS-LAINNYA-DOSEN` perlu diselaraskan dengan jenis sistem tunggal `SYS-LAINNYA` dan validasi penanda 1-ke-1 saat implementasi dilakukan.
