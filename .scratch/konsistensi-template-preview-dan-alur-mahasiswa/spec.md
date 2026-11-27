# Spec: Pratinjau Native Iframe, Aturan Dinamis, dan Konsistensi Alur Template Dokumen

Status: ready-for-agent

## Problem Statement

Mahasiswa yang mengakses katalog template (`/templates`) dan halaman detail template (`/templates/{id}`) saat ini menghadapi ketidaksesuaian informasi yang serius antara pratinjau dokumen, berkas yang diunduh, aturan pengeditan, serta alur pengesahan:

1. **Pratinjau Dokumen Tidak Menampilkan Berkas Asli:**
   - Halaman detail template (`/templates/{id}`) merender *mockup* HTML/CSS surat magang yang *hardcoded* lengkap dengan kontrol zoom/reset, legenda warna penanda Word (`Bagian yang diisi mahasiswa (Edit di Word)` & `Diisi Sistem (Jangan Dihapus / Diubah)`), label *hardcoded* `Format Microsoft Word (.docx)`, teks `Dilengkapi penanda otomatis`, serta tautan duplikat `Unduh Berkas Mentah`.
   - Akibatnya, template seperti `Surat Rekomendasi Lomba JTIK` maupun `Surat Bebas Perpustakaan Mandiri` menampilkan pratinjau surat magang alih-alih isi berkas PDF yang sebenarnya diunduh.

2. **Komponen `Aturan Pengeditan` dan `Alur Dokumen` Tidak Sepenuhnya Bersumber dari Database:**
   - Komponen `Aturan Pengeditan` pada halaman detail template meng-*hardcode* aturan surat magang (`BOLEH DIUBAH`, `JANGAN DIUBAH`, `PENANDA SISTEM`, `Format Standar`, dan catatan peringatan admin prodi), meskipun basis data **Jenis Dokumen** sudah menyediakan kolom aturan dan penanda sistem.
   - Pada kasus `/templates/10` (`Surat Bebas Perpustakaan Mandiri`), **Jenis Dokumen** bertipe **Tanda Tangan Mandiri** (`SBM-01`) keliru memiliki **Lingkup Pemeriksaan** `jurusan` di seeder dan kehilangan atribut `category` saat dimuat oleh layanan detail template, sehingga komponen `Alur Dokumen` maupun kartu katalog jatuh ke *fallback* *hardcoded* `Kaprodi → Kajur` (serta menampilkan `Diperiksa: Admin Jurusan` dan subjudul `Sesuai pengaturan Prodi ...`) padahal dokumen **Tanda Tangan Mandiri** ditandatangani langsung oleh **Mahasiswa** tanpa verifikasi pihak lain.
   - Tombol aksi `Ajukan dengan Jenis Ini` pada template **Tanda Tangan Mandiri** tetap mengarah ke formulir pengajuan pejabat alih-alih ke alur **Tanda Tangan Mandiri**.

3. **Informasi Kartu Katalog `/templates` dan `/staff/templates` Berlebihan atau Tidak Akurat:**
   - Kartu katalog `/templates` meng-*hardcode* `Kaprodi → Kajur` untuk semua **Jenis Dokumen** non-dosen, menampilkan enum internal (`pejabat`, `tanda_tangan_mandiri`) sebagai badge kategori alih-alih kategori surat (`Magang`, `Kegiatan`, `Akademik`, dll.), serta menampilkan badge `"Baru diperbarui"` dan baris metadata `"Versi ... • Diperbarui ..."` serta `"Diperiksa: ..."` yang tidak diperlukan.
   - Halaman daftar template **Staff TU** (`/staff/templates`) juga masih memuat badge `"Baru diperbarui"` pada antarmukanya.

## Solution

Menyelaraskan katalog template **Mahasiswa** (`/templates`), detail template **Mahasiswa** (`/templates/{id}`), data seeder **Jenis Dokumen** `SBM-01`, serta daftar template **Staff TU** (`/staff/templates`) agar:

1. **Pratinjau Berkas Asli Menggunakan Native `<iframe>`:**
   - Menghapus seluruh kanvas *mockup* HTML/CSS, tombol zoom/reset, legenda warna, teks `Dilengkapi penanda otomatis`, dan tautan `Unduh Berkas Mentah`.
   - Menampilkan berkas aktif yang sama persis dengan berkas yang diunduh menggunakan elemen native `<iframe>` polos tanpa efek atau gaya tambahan untuk berkas berformat PDF (`Content-Disposition: inline`), disertai bilah info berkas ringkas (nama berkas asli, format berkas aktual PDF/DOCX, dan ukuran berkas aktual). Jika terdapat template berformat `.docx` yang tidak dapat dirender secara native oleh browser di dalam `<iframe>`, antarmuka menampilkan pesan informasi dan tombol unduh langsung.

2. **Komponen `Aturan Pengeditan` dan `Alur Dokumen` 100% Berbasis Database:**
   - Memuat `editable_rules`, `restricted_rules`, `format_rules`, `system_placeholders`, `category`, dan `review_scope` langsung dari database tanpa *fallback* *hardcoded* aturan magang maupun *fallback* rute `Kaprodi → Kajur`.
   - Menampilkan daftar token `PENANDA SISTEM` murni dari `system_placeholders` di database (ditambah label jabatan dari **Rute Persetujuan Default** di database jika relevan) tanpa kalimat deskripsi *hardcoded* per token.
   - Menyesuaikan kotak catatan peringatan sesuai **Lingkup Pemeriksaan** (`prodi` atau `jurusan`) dan menyembunyikannya untuk **Tanda Tangan Mandiri**, langsung ke **Dosen**, serta lingkup `none`.
   - Menyelaraskan `SBM-01` (`Surat Bebas Perpustakaan / Mandiri`) agar ber-**Lingkup Pemeriksaan** `none`, mengarahkan tombol aksinya ke alur **Tanda Tangan Mandiri** (`Tandatangani Sendiri`), memulai stepper `Alur Dokumen` pada detail **Mahasiswa** langsung dari langkah `1.` tanpa node `Diajukan`, menutup dengan ikon *checklist* `Selesai` tanpa angka, dan menampilkan subjudul sesuai `category`, `review_scope`, serta **Unit Akademik** pemilik.

3. **Penyederhanaan dan Akurasi Kartu `/templates` serta `/staff/templates`:**
   - Menghapus badge `"Baru diperbarui"` pada `/templates` dan `/staff/templates` (sambil mempertahankan kolom `VERSI` dan `DIPERBARUI` di `/staff/templates` untuk manajemen versi **Staff TU**).
   - Menghapus baris `"Diperiksa: ..."` dan `"Versi ... • Diperbarui ..."` pada kartu `/templates` **Mahasiswa** (header `/templates/{id}` tetap mempertahankan badge `Versi` dan `Diperbarui`).
   - Memperbaiki badge kategori kartu `/templates` agar menampilkan kategori fungsional surat (`Magang`, `Keterangan`, `Kegiatan`, `Akademik`, dll.) serta merender `ALUR PENGESAHAN` 100% dari database dengan menyertakan `Diperiksa TU` sebagai pill pertama untuk jalur `pejabat` ber-**Lingkup Pemeriksaan** `prodi` atau `jurusan`.

## User Stories

1. As a **Mahasiswa**, I want the document preview on `/templates/{id}` to render the exact active template file via a plain native `<iframe>` without CSS mockup pages or custom zoom/reset toolbars, so that what I preview is identical to the file I download.
2. As a **Mahasiswa**, I want `Surat Rekomendasi Lomba JTIK` on `/templates/{id}` to preview the actual competition recommendation PDF rather than an internship letter mockup, so that I can verify the exact official format before downloading.
3. As a **Mahasiswa**, I want `Surat Bebas Perpustakaan Mandiri` on `/templates/10` to preview its actual self-sign library clearance PDF rather than an internship letter mockup, so that the preview matches the downloaded template file.
4. As a **Mahasiswa**, I want the color legend (`Bagian yang diisi mahasiswa (Edit di Word)` / `Diisi Sistem (Jangan Dihapus / Diubah)`), `"Dilengkapi penanda otomatis"`, and `"Unduh Berkas Mentah"` removed from `/templates/{id}`, so that the preview area is clean and free of redundant or misleading labels.
5. As a **Mahasiswa**, I want the compact file info bar above the `<iframe>` to display the real filename, actual file format (PDF or DOCX), and actual file size instead of hardcoded `Format Microsoft Word (.docx)` and dummy sizes, so that the metadata reflects the real stored file.
6. As a **Mahasiswa**, I want templates stored as `.docx` (when uploaded by **Staff TU** without PDF format) to display a clear notice and direct download button instead of a broken empty `<iframe>` that forces an unexpected download, so that I understand how to open and edit `.docx` files.
7. As a **Mahasiswa**, I want the `Aturan Pengeditan` card (`BOLEH DIUBAH`, `JANGAN DIUBAH`, `Format Standar`, `PENANDA SISTEM`) on `/templates/{id}` to come 100% from database records for that **Jenis Dokumen** and active template version, so that I never see hardcoded internship rules on non-internship letters.
8. As a **Mahasiswa**, I want `PENANDA SISTEM` on `/templates/{id}` to display the exact marker tokens stored in the database (such as `{{ttd_saya}}` and `{{qr_verifikasi}}` for `Surat Bebas Perpustakaan Mandiri`) without hardcoded explanatory sentences, so that only authentic database-driven markers are shown.
9. As a **Mahasiswa**, I want the yellow formatting notice in `Aturan Pengeditan` to reference `admin jurusan` when **Lingkup Pemeriksaan** is `jurusan`, `admin prodi` when `prodi`, and remain hidden for **Tanda Tangan Mandiri**, direct-to-**Dosen**, and `none` scopes, so that I am never given inaccurate review instructions.
10. As a **Mahasiswa**, I want `Alur Dokumen` on `/templates/10` (`Surat Bebas Perpustakaan Mandiri`) to show a **Tanda Tangan Mandiri** workflow directly (`1. Tanda Tangan Mandiri` followed by `Selesai`) instead of `Diperiksa TU → Kaprodi → Kajur`, so that the displayed workflow matches how self-signed documents actually work.
11. As a **Mahasiswa**, I want `Alur Dokumen` on `/templates/{id}` to omit the redundant `Diajukan` step, start at step `1.`, end with an unnumbered `Selesai` checklist icon, and display an accurate subtitle for the **Unit Akademik** and workflow mode, so that it matches the workflow stepper across **Mahasiswa** detail pages.
12. As a **Mahasiswa**, I want the primary action button on `/templates/10` (and any **Tanda Tangan Mandiri** template) to link to the **Tanda Tangan Mandiri** wizard labeled `"Tandatangani Sendiri"` instead of `"Ajukan dengan Jenis Ini"`, so that I am routed directly to the right signing flow.
13. As a **Mahasiswa**, I want the catalog cards on `/templates` to display `ALUR PENGESAHAN` directly from the database (`Rute Persetujuan Default`, `category`, and `review_scope`)—including `Diperiksa TU` as the first pill when TU review applies—without hardcoded `Kaprodi → Kajur` fallbacks, so that competition, MBKM, active-student, and self-sign cards all show their true approval paths.
14. As a **Mahasiswa**, I want the catalog cards on `/templates` to remove `"Baru diperbarui"`, `"Diperiksa: ..."`, and `"Versi ... • Diperbarui ..."`, while keeping `Versi` and `Diperbarui` badges on the `/templates/{id}` detail header, so that the catalog grid is concise and uncluttered.
15. As a **Mahasiswa**, I want the category badge on each `/templates` catalog card to show the functional letter category (`Magang`, `Kegiatan`, `Keterangan`, `Akademik`) matching the filter pills instead of raw internal routing enums (`pejabat`, `tanda_tangan_mandiri`), so that filtering and scanning cards is intuitive.
16. As a **Staff TU**, I want the `"Baru diperbarui"` badge removed from `/staff/templates` while retaining the `VERSI` and `DIPERBARUI` columns, so that the template catalog UI stays consistent across roles without losing version management information.

## Implementation Decisions

- **Layanan Resolusi Berkas, Pratinjau Inline, dan Metadata Nyata (`TemplateController` & `DocumentTemplate`):**
  - Menambahkan mode pratinjau inline pada controller template **Mahasiswa** (baik melalui parameter `?inline=1` pada endpoint unduhan maupun rute pratinjau terdedikasi yang membaca berkas fisik yang sama persis melalui helper resolusi berkas tersimpan).
  - Untuk berkas `.pdf`, respons HTTP menggunakan `Content-Type: application/pdf` dan `Content-Disposition: inline` sehingga native `<iframe>` merender berkas persis sama dengan berkas unduhan.
  - Untuk berkas `.docx` (yang tidak dapat dirender native oleh browser di dalam `<iframe>`), tampilan detail tidak memasang `<iframe>` kosong yang memicu unduhan otomatis, melainkan menampilkan keterangan bahwa pratinjau langsung hanya tersedia untuk PDF beserta tombol unduh berkas `.docx`.
  - Metadata berkas di atas `<iframe>` menghitung format aktual dari ekstensi berkas fisik (`PDF` atau `DOCX`) dan ukuran aktual dari ukuran berkas di disk (atau kolom ukuran versi di database bila valid) tanpa nilai *hardcoded* `Format Microsoft Word (.docx)` maupun `38 KB`.

- **Penyelarasan Query Detail dan Katalog Template (`DocumentTemplate` & `Submission`):**
  - Memperluas query `DocumentTemplate::getDetailsById()` dan `DocumentTemplate::getTemplatesForUser()` untuk menyertakan kolom `category`, `editable_rules`, `restricted_rules`, `format_rules`, `system_placeholders` milik `document_types`, serta `academic_unit_type` / nama **Unit Akademik** terkait.
  - Menghapus fallback *hardcoded* array penanda magang di `DocumentTemplate::getDetailsById()` dan menggantinya dengan penguraian murni dari `document_template_versions.system_placeholders` lalu fallback ke `document_types.system_placeholders` (array kosong bila keduanya tidak terisi).
  - Memastikan `TemplateController::detail()` meneruskan struktur tipe dokumen yang memiliki kunci `category` yang tepat ke `Submission::getDefaultRouteStepsForDisplay()` serta menghapus fallback *hardcoded* `Kaprodi → Kajur` ketika `approval_routes` kosong atau saat kategori bukan `pejabat`.
  - Untuk daftar template **Mahasiswa** (`getTemplatesForUser()` / `TemplateController::index()`), melengkapi setiap baris template dengan ringkasan langkah `ALUR PENGESAHAN` yang diturunkan langsung dari database (`category`, `review_scope`, dan `approval_routes`), serta menetapkan `category_badge` menggunakan `DocumentTemplate::resolveCategoryBadge()`.

- **Penyelarasan Data Seeder `SBM-01` (`seeds.sql`):**
  - Mengubah `review_scope` untuk **Jenis Dokumen** `SBM-01` (`Surat Bebas Perpustakaan / Mandiri`, `category = 'tanda_tangan_mandiri'`) dari `'jurusan'` menjadi `'none'` agar selaras dengan definisi **Tanda Tangan Mandiri** di `GLOSSARY.md` (tanpa pemeriksaan **Staff TU** maupun verifikasi pihak lain).

- **Antarmuka Detail Template & Katalog Mahasiswa (`mahasiswa/templates/detail` & `mahasiswa/templates/index`):**
  - **Detail Template (`/templates/{id}`):**
    - Mengganti seluruh blok kanvas A4 mockup, skrip zoom/reset, dan legenda warna dengan bilah info berkas ringkas (nama berkas, format aktual, ukuran aktual; tanpa `"Dilengkapi penanda otomatis"` dan tanpa `"Unduh Berkas Mentah"`) diikuti tag `<iframe>` native polos (tanpa border/efek dekoratif tambahan selain ukuran wadah agar dokumen terbaca utuh).
    - Mengarahkan tombol aksi header ke `/self-sign/create` berlabel `"Tandatangani Sendiri"` bila `category === 'tanda_tangan_mandiri'`, dan mempertahankan `"Ajukan dengan Jenis Ini"` untuk jalur lainnya. Header tetap menampilkan badge kategori, `Versi`, dan `Diperbarui`.
    - Merender `Aturan Pengeditan` 100% dari `editable_rules`, `restricted_rules`, `format_rules`, dan `system_placeholders` database (menampilkan daftar token penanda beserta jabatan terkait dari `approval_routes` jika tersedia, tanpa kalimat deskripsi *hardcoded* per token; menyembunyikan seksi bila kosong di database). Menampilkan kotak catatan kuning secara kondisional hanya untuk `review_scope` `prodi` atau `jurusan`.
    - Merender stepper `Alur Dokumen` dimulai langsung dari langkah `1.` (tanpa node `Diajukan`), menutup dengan ikon *checklist* `Selesai` tanpa angka, dan menyusun subjudul secara dinamis berdasarkan `category`, `review_scope`, dan nama **Unit Akademik** pemilik.
  - **Katalog Template (`/templates`):**
    - Menghapus badge `"Baru diperbarui"`, baris `"Diperiksa: ..."`, dan baris `"Versi ... • Diperbarui ..."`.
    - Menampilkan `category_badge` (`Magang`, `Keterangan`, `Kegiatan`, `Akademik`, dll.) pada badge kanan atas kartu dan merender pill `ALUR PENGESAHAN` murni dari data alur database (menyertakan pill `Diperiksa TU` di awal untuk jalur `pejabat` dengan `review_scope` `prodi`/`jurusan`, `Tanda Tangan Mandiri` untuk `tanda_tangan_mandiri`, dan `Dosen Tujuan` / rute terkait untuk `langsung_dosen`).

- **Antarmuka Daftar Template Staff TU (`staff/templates/index`):**
  - Menghapus elemen badge `"Baru diperbarui"` pada baris judul tabel `/staff/templates`, sementara kolom `VERSI`, `PENANDA`, `DIPERBARUI`, dan `AKSI` tetap dipertahankan.

## Testing Decisions

Pengujian berfokus pada perilaku eksternal yang dapat diamati (output HTML yang dirender, header HTTP & streaming isi berkas fisik, serta resolusi data alur dan aturan dari basis data nyata) tanpa mengikatkan assertion pada helper privat atau aturan CSS detail.

- **Proposed Test Seams (Highest Practical Seams):**
  1. **Controller & HTTP Streaming Seam (`TemplateController` + Database Integration):** Menguji `TemplateController::detail()` dan `TemplateController::download()` (termasuk mode `?inline=1` / preview) terhadap basis data `signet_v2` untuk memverifikasi:
     - Pratinjau inline untuk template PDF (`Surat Pengantar Magang`, `Surat Rekomendasi Lomba JTIK` ID 7, `Surat Bebas Perpustakaan Mandiri` ID 10) mengirimkan `Content-Type: application/pdf` dan `Content-Disposition: inline` dengan isi byte yang identik dengan berkas unduhan masing-masing.
     - Template ID 7 (`REC-LOMBA`) dan ID 10 (`SBM-01`) mengembalikan data aturan (`editable_rules`, `restricted_rules`, `format_rules`, `system_placeholders`) dan langkah alur nyata tanpa fallback *hardcoded* `Kaprodi → Kajur`.
  2. **Rendered View Contract Seam (`mahasiswa/templates/detail`, `mahasiswa/templates/index`, `staff/templates/index`):** Merender view dengan data hasil query nyata (termasuk ID 7 dan ID 10 serta kasus berkas `.docx` dan kasus `aturan` kosong) untuk memverifikasi:
     - `/templates/{id}` memuat native `<iframe>`, tidak memuat CSS mockup surat magang, tombol zoom/reset, legenda Word, `"Dilengkapi penanda otomatis"`, `"Unduh Berkas Mentah"`, maupun teks aturan Magang *hardcoded* pada template non-magang.
     - `/templates/10` (`Surat Bebas Perpustakaan Mandiri`) menampilkan `1. Tanda Tangan Mandiri` -> `Selesai` (tanpa `Diajukan`, tanpa `Kaprodi`/`Kajur`, tanpa kotak peringatan admin prodi), token `{{ttd_saya}}` & `{{qr_verifikasi}}`, dan tombol `"Tandatangani Sendiri"`.
     - `/templates` tidak memuat `"Baru diperbarui"`, `"Diperiksa:"`, maupun `"Versi ... • Diperbarui ..."`, menampilkan `category_badge` fungsional, dan menampilkan `ALUR PENGESAHAN` sesuai database (`Diperiksa TU → Kajur` untuk lomba, `Tanda Tangan Mandiri` untuk bebas perpustakaan).
     - `/staff/templates` tidak memuat `"Baru diperbarui"` namun tetap mempertahankan kolom `VERSI` dan `DIPERBARUI`.

- **Prior Art in Codebase:**
  - `TemplateControllerBackendScopingTest` (`tests/Unit/TemplateControllerBackendScopingTest.php`): sudah menguji `DocumentTemplate::getDetailsById()`, scoping unit, dan streaming berkas fisik di `TemplateController` — dapat diperluas untuk menguji mode pratinjau inline serta kolom aturan & alur ID 7 dan ID 10.
  - `StudentTemplateCatalogViewTest` (`tests/Unit/StudentTemplateCatalogViewTest.php`): sudah menguji rendering HTML `mahasiswa/templates/index.php` — perlu diperbarui pada assertion lama yang sebelumnya mensyaratkan badge `"Baru diperbarui"` dan `Kaprodi -> Kajur` statis.
  - `StaffTemplateSuratActionModalTest` (`tests/Unit/StaffTemplateSuratActionModalTest.php`): pengujian prior art untuk tampilan `/staff/templates`.

## Out of Scope

- Mengubah skema tabel MySQL (`schema.sql`) untuk menambah kolom deskripsi terpisah per token `system_placeholders` (daftar token sudah tersedia di `document_template_versions` dan `document_types`).
- Mengimplementasikan konversi server-side `.docx` ke `.pdf` (mis. LibreOffice headless) atau menyematkan penampil dokumen pihak ketiga di luar native `<iframe>`.
- Mengubah alur halaman `Ajukan Dokumen` (`/submissions/create`), `Tanda Tangan Sendiri` (`/self-sign/create`), atau detail dokumen transaksi (`/my-documents/{id}`).
- Menghapus kolom `VERSI` atau `DIPERBARUI` pada halaman pengelolaan template **Staff TU** (`/staff/templates` dan `/staff/templates/{id}/versions`).

## Further Notes

- Karena keputusan di atas tidak mengubah struktur tabel maupun memperkenalkan alur persetujuan baru di luar [ADR-0003](docs/adr/0003-alur-persetujuan-template-dan-kustomisasi-dokumen.md) dan [ADR-0010](docs/adr/0010-penyelarasan-skema-unit-akademik-dan-lingkup-review-dokumen.md), dan seluruh istilah domain (**Mahasiswa**, **Staff TU**, **Dosen**, **Jenis Dokumen**, **Rute Persetujuan Default**, **Lingkup Pemeriksaan**, **Tanda Tangan Mandiri**, **Unit Akademik**) sudah baku di [GLOSSARY.md](GLOSSARY.md), tidak diperlukan pembuatan ADR baru atau perubahan glosarium.
- Saat implementasi dimulai nanti, unit test lama yang masih mengharapkan teks `"Baru diperbarui"` atau *fallback* `Kaprodi -> Kajur` statis (seperti `StudentTemplateCatalogViewTest`) perlu diselaraskan dengan spesifikasi ini.
