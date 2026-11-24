# 01: Integrasi Data Backend & Scoping Controller Template

**What to build:** Menyiapkan dan mengoptimalkan `TemplateController` (metode `index`, `detail`, dan `download`) agar mengintegrasikan data master template, riwayat versi aktif (`document_template_versions`), metadata berkas fisik, penanda sistem (`system_placeholders`), dan alur persetujuan default (`approval_routes`) dari basis data, dengan scoping unit akademik mahasiswa yang konsisten.

**Blocked by:** None (can start immediately)

**Status:** closed

- [x] `TemplateController::index` mengisolasi template sesuai unit akademik mahasiswa (`academic_unit_id`), mendukung pencarian kata kunci dan filter kategori
- [x] `TemplateController::detail` memuat template berdasarkan ID beserta versi aktif (`version_string`, `file_name`, `file_size_kb`, `system_placeholders`) dan data rute persetujuan default
- [x] `TemplateController::detail` mengalihkan ke `/templates` dengan pesan flash yang ramah jika ID template tidak ditemukan atau tidak aktif
- [x] Rantai tahapan persetujuan default dipetakan secara dinamis melalui relasi `document_types` dan `approval_routes`
- [x] `TemplateController::download` mengalirkan berkas template fisik dengan header unduhan dan MIME type yang tepat
