---
status: accepted
---

# Template Dokumen Dual-File (DOCX dan Pratinjau PDF)

Menetapkan bahwa setiap **Template Dokumen** resmi disimpan sebagai pasangan berkas **DOCX** (berkas utama pada `file_path`) dan **PDF** (`preview_pdf_path`), sehingga pemohon dapat memilih mengunduh format Word (`.docx`) atau PDF (`?format=pdf`) sesuai kenyamanan penyuntingan sekaligus melihat pratinjau langsung di peramban, sementara berkas yang diunggah saat pengajuan tetap wajib berformat **PDF**.

## Context

Sebelumnya, seluruh **Template Dokumen** pada katalog master hanya menyimpan satu berkas PDF di `file_path`. Meskipun mudah dipratinjau secara *inline* di peramban dan dipindai langsung oleh pemindai **Penanda Sistem** PDF, banyak **Mahasiswa** dan pengguna kesulitan menyunting identitas surat (nama, NIM, tujuan, tanggal) langsung pada berkas PDF tanpa mengubah tata letak atau merusak penanda. Di sisi lain, menyimpan DOCX saja tanpa pasangan PDF menghilangkan pratinjau *inline* di peramban dan menyulitkan pengguna yang lebih nyaman menyunting berkas PDF.

## Decision

1. **Pasangan Berkas per Versi Template**:
   - Kolom `file_path` pada `document_templates` dan `document_template_versions` menyimpan berkas utama **DOCX** untuk penyuntingan Word/Docs, sedangkan `preview_pdf_path` menyimpan padanan **PDF** yang memuat tata letak dan **Penanda Sistem** identik.
2. **Pilihan Unduhan & Pratinjau**:
   - Endpoint unduhan default (`/templates/{id}/download`, `/staff/templates/{id}/download`) menyajikan berkas utama (`file_path`, DOCX), sedangkan parameter `?format=pdf` dan endpoint pratinjau *inline* (`/templates/{id}/preview`, `/staff/templates/{id}/preview`) menyajikan `preview_pdf_path` (PDF).
   - Kedua format (Word dan PDF) disediakan sebagai pilihan agar pengguna bebas mengunduh format yang paling nyaman untuk disunting.
3. **Batas Format Pengajuan**:
   - Apa pun format template yang diunduh untuk disunting, berkas final yang diunggah saat pengajuan dokumen tetap wajib dikonversi ke **PDF** agar konsisten dengan pemindaian **Penanda Sistem** dan penandatanganan digital.

## Consequences

- **Positif**: Pengguna mendapat fleksibilitas menyunting template dalam Word maupun PDF sambil tetap memiliki pratinjau *inline* cepat di halaman detail template.
- **Konsekuensi / Mitigasi**: Setiap unggahan atau pembaruan versi **Template Dokumen** dan pengujian regresi terkait wajib memverifikasi kedua pasangan berkas (`file_path` DOCX dan `preview_pdf_path` PDF) beserta kecocokan **Penanda Sistem**-nya.
