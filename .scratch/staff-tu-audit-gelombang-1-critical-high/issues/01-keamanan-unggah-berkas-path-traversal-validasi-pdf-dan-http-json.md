# 01: Keamanan Unggah Berkas, Path Traversal, Validasi PDF, & HTTP Status JSON

**What to build:** Seluruh jalur unggah berkas dan validasi input berkas pada role **Staff TU** (**Template Surat**, **Jenis Dokumen**, **Ajukan Dokumen**, dan **Verifikasi Dokumen**) aman dari unggahan skrip berbahaya, penimpaan berkas, dan *path traversal*; endpoint AJAX validasi template terlindungi otorisasi **Staff TU Jurusan**; dan helper respon JSON selalu mempertahankan kode status HTTP error yang ditetapkan controller.

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [ ] Unggah berkas pada **Template Surat** (`TemplateController`) dan **Jenis Dokumen** (`DocumentTypeController::store()`) memvalidasi `UPLOAD_ERR_OK`, ekstensi berkas yang diizinkan (`.docx`/`.pdf` sesuai jenis aksi), tipe MIME/struktur arsip nyata, dan batas ukuran berkas, serta menyimpan dengan nama berkas unik yang aman sehingga file non-template (seperti `.php`) atau nama berkas kembar tidak dapat menimpa berkas lain maupun dieksekusi dari direktori publik.
- [ ] Pada **Ajukan Dokumen** (`SubmissionController::store()` dan `FileUpload::copyExistingFileToDocumentStorage()`), nilai `prefilled_file_path` divalidasi hanya berasal dari **Lampiran Permintaan Dosen** milik tiket `from_request_id` yang sah dan berada dalam direktori penyimpanan yang diizinkan (`realpath()` containment) serta berformat PDF valid; unggahan melampaui batas PHP (`UPLOAD_ERR_INI_SIZE`) gagal dengan pesan error ukuran berkas dan tidak diam-diam mundur ke lampiran lama.
- [ ] Validasi berkas pada **Verifikasi Dokumen** (`VerificationController::check()`) memperbaiki operator logika `&&` menjadi `||` sehingga berkas non-PDF yang hanya dinamai berakhiran `.pdf` ditolak sebelum ekstraksi kode.
- [ ] Endpoint `POST /staff/document-types/validate-template` memanggil pemeriksaan akses **Staff TU Jurusan** sehingga **Staff TU Program Studi** dan kategori Keuangan ditolak dengan status akses ditolak.
- [ ] Helper respon JSON (`Response::json()`) tidak menimpa status HTTP non-200 yang sudah disetel melalui `Response::status()`, sehingga endpoint seperti `/api/staff/documents/{id}` dan aksi antrean mengembalikan kode status HTTP 4xx/5xx yang akurat saat gagal.
- [ ] Pengujian otomatis memverifikasi penolakan payload berbahaya (`.php`, non-PDF, path traversal `../` atau `.env`), penolakan akses non-jurusan pada `validate-template`, serta pelestarian kode status HTTP error JSON tanpa meninggalkan berkas uji yatim.
