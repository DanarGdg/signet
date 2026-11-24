# Spec: Penyelarasan Halaman Katalog Template Dokumen & Detail Dokumen Mahasiswa Sesuai Desain Figma

Status: ready-for-agent

## Problem Statement

Pengguna sistem SIGNET dengan peran **Mahasiswa** saat ini menghadapi sejumlah ketidaksesuaian antarmuka dan fungsionalitas antara halaman web yang aktif (`http://localhost:8000/templates`) dengan desain resmi Figma (Canvas *MAHASISWA*, frame `TEMPLATE DOKUMEN - MAHASISWA` `#1:3518` dan frame `DETAIL TIPE DOKUMEN - MAHASISWA` `#2:2`):

1. **Struktur Halaman Katalog Tidak Sesuai Figma**:
   - Terdapat seksi ekstra *"Jenis Dokumen Jurusan dan Prodi"* di bagian atas halaman katalog yang tidak ada pada desain Figma, menyebabkan hierarki visual menjadi padat dan membingungkan pemohon.
   - Tata letak kartu template belum presisi mengikuti Figma (komposisi grid 3 kolom, ukuran ikon dokumen `40x40`, penempatan badge kategori dan status *Baru diperbarui*, visualisasi alur pengesahan ringkas dengan penunjuk panah, serta metadata pemeriksa berkas).
   - Tidak tersedianya indikator jumlah penayangan (*"Menampilkan X dari Y template"*) dan tombol interaktif *"Muat lebih banyak"* untuk pagination kartu template.

2. **Halaman Detail Dokumen Tidak Selaras dengan Kebutuhan Pratinjau**:
   - Halaman detail saat ini hanya menyematkan sebuah `<iframe>` berkas PDF statis generik, bukan lembar kanvas mockup pratinjau dokumen (`template-surat-pengantar-magang-v2.1.docx`) seperti yang dirancang di Figma frame `#2:2`. Mahasiswa tidak dapat melihat visualisasi jelas penanda variabel biru yang wajib mereka isi versus penanda sistem kriptografis yang tidak boleh diubah.
   - Kontrol pembesaran (*zoom controls* `-`, `100%`, `+`) dan legenda warna penanda (*Bagian yang diisi mahasiswa* vs *Diisi Sistem*) tidak tersedia.

3. **Ketiadaan Navigasi Lengkap pada Header Detail Dokumen**:
   - Header halaman detail hanya memiliki satu tombol aksi tunggal (*"Ajukan dengan Jenis Ini"*).
   - Tombol navigasi krusial pada Figma yaitu tombol garis luar **Kembali** (untuk kembali ke katalog `/templates`) dan tombol primer toska **Unduh Template** (untuk mengunduh berkas template fisik langsung dari halaman detail) tidak ada.

4. **Alur Dokumen Statis / Tidak Terintegrasi dengan Rute Blueprint Database**:
   - Komponen alur dokumen pada halaman detail masih bersifat statis dan belum terintegrasi secara dinamis dengan **Rute Persetujuan Default** (`approval_routes`) dari **Jenis Dokumen** terkait di basis data.

---

## Solution

Mengembangkan dan menyelaraskan antarmuka pengguna pada modul Template Dokumen Mahasiswa agar 100% identik dengan desain Figma, terintegrasi penuh secara dinamis dengan backend dan basis data SIGNET:

1. **Penyelarasan Katalog Template Dokumen (`/templates`) Sesuai Figma `#1:3518`**:
   - Menghilangkan seksi ekstra *"Jenis Dokumen Jurusan dan Prodi"* sehingga hierarki halaman langsung diawali dengan judul halaman beraksen garis emas, banner info toska, bar pencarian dan tombol filter kategori (*Semua*, *Magang*, *Keterangan*, *Kegiatan*, *Akademik*), diikuti grid 3-kolom kartu template.
   - Menyusun ulang kartu template dengan elemen visual presisi: kotak ikon toska `40x40`, badge kategori, badge hijau *Baru diperbarui* (jika diperbarui dalam kurun 30 hari), judul, deskripsi, alur pengesahan berpenunjuk panah, pemisah garis, info *Staff TU Pemeriksa Awal* dan versi/tanggal, serta tombol ganda (*Unduh* garis luar dan *Lihat Detail* toska lembut).
   - Menerapkan counter jumlah data dan tombol interaktif *"Muat lebih banyak"*.

2. **Penyelarasan Lembar Pratinjau Dokumen Mockup (`/templates/{id}`) Sesuai Figma `#2:2`**:
   - Menggantikan iframe PDF dengan komponen kanvas dokumen HTML/CSS responsif berbayang lembut (*document sheet mockup*) yang menampilkan kop resmi institusi, nomor surat `{{nomor_surat}}`, lampiran, perihal, tanggal, dan badan surat dengan blok sorot variabel biru (`[Nama Mahasiswa]`, `[NIM]`, `[Program Studi]`, `[Periode Magang]`), serta blok tanda tangan digital (`{{ttd_kaprodi}}`, `{{qr_verifikasi}}`, `{{ttd_kajur}}`).
   - Menyediakan bilah informasi berkas asli (`.docx` / ukuran KB), kontrol perbesaran kanvas (*zoom in/out*), dan legenda warna penanda.

3. **Penyediaan Tiga Tombol Aksi Header pada Halaman Detail**:
   - Menerapkan tombol **Kembali** (*outline*) untuk navigasi balik ke katalog `/templates`.
   - Menerapkan tombol **Ajukan dengan Jenis Ini** (*outline*) yang mengarahkan pemohon ke formulir pengajuan dengan parameter ID jenis dokumen terkait.
   - Menerapkan tombol **Unduh Template** (*primary teal*) untuk memicu pengunduhan berkas fisik template aktif secara langsung.

4. **Integrasi Backend & Database Dinamis untuk Stepper Alur Dokumen**:
   - Mengintegrasikan kartu *Alur Dokumen* pada halaman detail dengan query blueprint rute persetujuan default (`approval_routes`) dari jenis dokumen yang bersangkutan, lengkap dengan indikator badge tahapan (*Periksa* untuk Staff TU, *Tanda Tangan* untuk pejabat/verifikator).
   - Mengintegrasikan seksi *Aturan Pengeditan* (*BOLEH DIUBAH*, *JANGAN DIUBAH*, tabel daftar *PENANDA SISTEM*, format standar TNR 12 A4, dan boks peringatan fleksibilitas perbaikan Staff TU).

---

## User Stories

1. As a Mahasiswa, I want to open the document template catalog (`/templates`) and see a clean, distraction-free page without redundant document type lists, so that I can quickly find the exact official form I need.
2. As a Mahasiswa, I want to read the informative notice banner stating that templates are updated by staff TU, so that I am reminded to download the latest version instead of reusing obsolete local files.
3. As a Mahasiswa, I want to type keywords into the search input bar, so that the displayed template cards filter instantly in real-time according to document title or description.
4. As a Mahasiswa, I want to click category filter pills (Semua, Magang, Keterangan, Kegiatan, Akademik), so that I can narrow down templates relevant to my current academic intention.
5. As a Mahasiswa, I want to see a distinct green "Baru diperbarui" badge on recently updated templates, so that I know which forms have received recent regulatory revisions.
6. As a Mahasiswa, I want each template card to display an "ALUR PENGESAHAN" flow pill, so that I understand in advance which officials will endorse my document.
7. As a Mahasiswa, I want to see who conducts the initial administrative check (e.g. Admin Prodi or Admin Jurusan) and the active version number on the card, so that I have complete procedural clarity.
8. As a Mahasiswa, I want to click the "Unduh" button directly on a template card, so that I can immediately obtain the official template file without visiting the detail page.
9. As a Mahasiswa, I want to click the "Lihat Detail" button on a template card, so that I am navigated to the comprehensive template preview page (`/templates/{id}`).
10. As a Mahasiswa, I want the catalog page to initially show the top 6 templates with a counter ("Menampilkan 6 dari X template") and a "Muat lebih banyak" button, so that the page loads fast and remains comfortable to browse.
11. As a Mahasiswa, I want to click "Muat lebih banyak", so that the remaining templates in the catalog reveal smoothly without a jarring full-page refresh.
12. As a Mahasiswa, I want the detail page header to show breadcrumbs (`Home / Template Dokumen / [Nama Template]`) and document metadata badges (category, version, updated date), so that I am always aware of my location in the site hierarchy.
13. As a Mahasiswa, I want to click the "Kembali" button on the detail page header, so that I can seamlessly navigate back to the template catalog.
14. As a Mahasiswa, I want to click the "Unduh Template" button on the detail page header, so that I can download the official document template directly from the detail view.
15. As a Mahasiswa, I want to click the "Ajukan dengan Jenis Ini" button, so that I am directed to the document submission form (`/submissions/create`) with the corresponding document type already pre-selected.
16. As a Mahasiswa, I want to inspect a realistic document mockup sheet on the detail page, so that I can preview the formal institutional letterhead, paragraph structure, and positioning before editing.
17. As a Mahasiswa, I want blue highlighted placeholder tags (such as `[Nama Mahasiswa]`, `[NIM]`, `[Program Studi]`, and `[Periode Magang]`) clearly displayed on the preview canvas, so that I know exactly which fields I must fill in my word processor.
18. As a Mahasiswa, I want cryptographic system placeholders (such as `{{nomor_surat}}`, `{{ttd_kaprodi}}`, `{{qr_verifikasi}}`, `{{ttd_kajur}}`) clearly demarcated on the preview canvas, so that I know which markers must never be deleted or altered.
19. As a Mahasiswa, I want zoom controls (`-`, `100%`, `+`) on the preview canvas, so that I can inspect the document text legibly on various screen resolutions.
20. As a Mahasiswa, I want a color-coded legend beneath the canvas explaining blue student tags vs grey system tags, so that I do not misunderstand my editing responsibilities.
21. As a Mahasiswa, I want to read the "Aturan pengeditan" card with green checks for editable elements and red marks for non-editable elements, so that my submission complies with faculty standards.
22. As a Mahasiswa, I want to consult the system placeholder table explaining the purpose of each tag (automatic letter numbering, digital signatures, public QR validation), so that I understand how SIGNET processes my draft.
23. As a Mahasiswa, I want to see the standard typography rule ("Times New Roman 12 · Kertas A4 · Simpan sebagai PDF"), so that my final document format matches institutional archival guidelines.
24. As a Mahasiswa, I want to read the reassuring note stating that minor formatting oversights can be remedied by staff TU before formal verification, so that I feel confident submitting my draft.
25. As a Mahasiswa, I want the "Alur dokumen" vertical stepper to dynamically reflect the real approval blueprint stored in the database for that document type, so that I see the authentic sequence of review stages.
26. As a Mahasiswa, I want each stage in the approval stepper to display its designated role name, academic unit, and action badge (e.g. `[Periksa]` or `[Tanda Tangan]`), so that I know who will evaluate my submission.
27. As a Staff TU Program Studi, I want students to view an accurate template preview matching the faculty standard, so that the initial review rejection rate decreases significantly.
28. As a Staff TU Jurusan, I want department-wide templates and program-specific templates to be isolated correctly per the student's academic unit, so that students only see documents they are legally permitted to submit.
29. As a Developer, I want template queries and detail views to degrade gracefully when optional database attributes (such as placeholder lists or custom routes) are null, so that the application never produces fatal errors.
30. As a System Auditor, I want document template download endpoints to stream authentic files with secure MIME types and sanitized attachment filenames, so that malicious file serving vulnerabilities are prevented.

---

## Implementation Decisions

### 1. Arsitektur Komponen dan Modul
- **Katalog Template Mahasiswa**:
  - Menghapus rendering seksi *"Jenis Dokumen Jurusan dan Prodi"* dari modul tampilan antarmuka katalog.
  - Memutakhirkan tata letak grid menjadi grid 3 kolom responsif dengan kartu template berstandar desain Figma `#1:3518`.
  - Menerapkan selektor badge kategori dinamis menggunakan resolver kategori yang memetakan nama jenis surat menjadi kategori baku (*Magang*, *Keterangan*, *Kegiatan*, *Akademik*).
  - Menyediakan filter pencarian di sisi klien (JavaScript *instant debounce filter*) dan filter kategori URL di sisi server.
  - Menerapkan mekanisme pembatasan tampilan 6 kartu awal dan tombol interaktif *"Muat lebih banyak"* via JavaScript tanpa *page reload*.

- **Pratinjau Lembar Dokumen Mockup**:
  - Menggantikan elemen `<iframe>` PDF statis dengan kanvas dokumen HTML/CSS berkop resmi PNJ (*Politeknik Negeri Jakarta, Jurusan Teknik Informatika dan Komputer*).
  - Lembar kanvas dirancang menyerupai lembaran kertas A4 dengan bayangan realistis, garis pembatas ganda (*double divider*), nomor surat otomatis `{{nomor_surat}}`, tanggal dinamis, dan penanda variabel mahasiswa yang disorot dengan latar biru lembut (`#0E8DD638`) serta teks biru gelap (`#0C7D9E`).
  - Menyertakan penanda tanda tangan pejabat struktural dinamis sesuai jenis dokumen (misal `{{ttd_kaprodi}}` dan `{{ttd_kajur}}`) dan kotak validasi kode QR kriptografis `{{qr_verifikasi}}`.
  - Menambahkan bar interaksi bawah kanvas yang memuat legenda warna dan kontrol zoom interaktif (skala kanvas 80%, 100%, 120%).

- **Header dan Tombol Aksi Halaman Detail**:
  - Menyusun header dua sisi: sisi kiri berisi judul dokumen dan badge metadata (*Kategori*, *Versi*, *Tanggal Update*); sisi kanan memuat 3 tombol aksi (*Kembali*, *Ajukan dengan Jenis Ini*, *Unduh Template*).
  - Menghubungkan tombol *Kembali* ke rute katalog `/templates`.
  - Menghubungkan tombol *Ajukan dengan Jenis Ini* ke rute pembuatan pengajuan `/submissions/create?type={document_type_id}`.
  - Menghubungkan tombol *Unduh Template* ke rute unduh `/templates/{id}/download`.

- **Dua Kolom Konten Bawah**:
  - **Kolom Kiri (Aturan Pengeditan)**: Menyajikan pedoman *BOLEH DIUBAH* (ikon centang hijau), *JANGAN DIUBAH* (ikon silang merah), tabel penjelasan tag penanda sistem, format standar (TNR 12, A4, PDF), dan kartu peringatan kuning toleransi perbaikan Staff TU.
  - **Kolom Kanan (Alur Dokumen)**: Menyajikan *stepper* 5-tahap vertikal dengan sumbu lingkaran nomor, garis penghubung, label peran (misal *Diajukan [Anda]*, *Diperiksa TU [Admin Prodi TI]*, *Kaprodi*, *Kajur*, *Selesai*), dan badge tipe aksi (`[Periksa]` dan `[Tanda Tangan]`).

### 2. Integrasi Backend dan Basis Data
- **Controller Layer**:
  - Mengoptimalkan metode `index` pada controller template untuk mengambil data template aktif sesuai *scoping* unit akademik mahasiswa.
  - Memperluas metode `detail` pada controller template untuk memuat data master template berserta relasi jenis dokumen, riwayat versi aktif (`document_template_versions`), dan rantai tahapan rute persetujuan default (`approval_routes`).
  - Memastikan metode `download` mengalirkan berkas fisik aktif yang valid dengan fallback cerdas ke template standar institusi.

- **Model Layer**:
  - Memanfaatkan fungsi penarikan data template ber-scoping (*boxing jurusan/prodi*) pada model template dokumen.
  - Memanfaatkan fungsi penarikan tahapan persetujuan default pada model pengajuan untuk menghasilkan array tahapan stepper yang akurat bagi antarmuka detail.

- **Skema Basis Data**:
  - Tidak diperlukan perubahan skema tabel (DDL), karena skema aktif pada tabel `document_templates`, `document_template_versions`, `document_types`, dan `approval_routes` telah memadai untuk mendukung seluruh kebutuhan data di atas.

---

## Testing Decisions

### Apa yang Menjadikan Pengujian Berkualitas
Pengujian harus memverifikasi perilaku eksternal sistem yang teramati oleh pengguna dan klien HTTP, bukan detail implementasi internal:
- Memastikan respons HTTP sukses (status code 200) untuk akses katalog `/templates` dan detail `/templates/{id}` oleh mahasiswa yang terotentikasi.
- Memverifikasi isolasi hak akses (redirection ke halaman login jika diakses tamu/unauthenticated).
- Memverifikasi bahwa seksi ekstra *"Jenis Dokumen Jurusan dan Prodi"* tidak muncul lagi dalam keluaran HTML katalog template.
- Memverifikasi keberadaan ketiga tombol aksi header (*Kembali*, *Ajukan dengan Jenis Ini*, *Unduh Template*) dengan atribut `href` yang mengarah ke target yang benar.
- Memverifikasi bahwa kanvas pratinjau dokumen memuat penanda variabel baku institusi (`{{nomor_surat}}`, `{{qr_verifikasi}}`) serta penanda bidang mahasiswa.
- Memverifikasi bahwa pengunduhan template mengembalikan header MIME biner yang valid (`application/pdf` atau `application/vnd.openxmlformats-officedocument.wordprocessingml.document`).

### Modul yang Diuji
1. **Modul HTTP Controller**: Pengujian integrasi terhadap rute `/templates`, `/templates/{id}`, dan `/templates/{id}/download`.
2. **Modul Scoping Data**: Pengujian bahwa mahasiswa Prodi Teknik Informatika hanya melihat template yang ditujukan untuk unitnya atau tingkat jurusan umum.
3. **Modul Render Antarmuka**: Pengujian integritas markup HTML template katalog dan detail dokumen.

### Prior Art
- Pengujian serupa di repositori ini telah diimplementasikan pada rangkaian pengujian integrasi berbasis PHPUnit di direktori `tests/Feature/` (seperti pengujian alur pengajuan dan pengujian otentikasi sesi).

---

## Out of Scope

1. **Pengubahan Modul Unggah Template Staff TU**: Tata cara pengunggahan berkas template baru atau revisi versi oleh Staff TU di `/staff/templates` berada di luar cakupan spesifikasi ini.
2. **Pengubahan Formulir Pengajuan Dokumen**: Formulir penginputan pengajuan di `/submissions/create` tidak dimodifikasi, selain memastikan penerimaan parameter query `type`.
3. **Modifikasi Skema Database**: Pembuatan tabel baru atau alter skema basis data berada di luar cakupan, karena skema yang ada telah sepenuhnya mendukung.
4. **Modifikasi Mesin Tanda Tangan Digital / PDF Stamping**: Logika kriptografis pembubuhan QR dan stempel tanda tangan PDF tetap menggunakan mesin yang sudah ada.

---

## Further Notes

- **Kepatuhan Kosakata Domain**: Seluruh teks antarmuka, komentar kode, dan dokumentasi wajib merujuk secara konsisten pada istilah baku di `GLOSSARY.md` (menggunakan istilah *Mahasiswa*, *Jenis Dokumen*, *Staff TU Program Studi*, *Staff TU Jurusan*, *Rute Persetujuan Default*, bukan istilah generik yang dilarang).
- **Kompatibilitas Tampilan**: Desain antarmuka menggunakan Vanilla CSS murni dengan variabel token warna HSL/Hex resmi institusi PNJ (#0C7D9E, #064559, #FFCC00, #F5F6FA) tanpa ketergantungan library eksternal baru.
