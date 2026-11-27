# 02: Komponen Aturan Pengeditan 100% Berbasis Database pada Detail Template

**What to build:** Mengubah komponen `Aturan Pengeditan` pada halaman detail template **Mahasiswa** (`/templates/{id}`) agar seluruh isinya (`BOLEH DIUBAH`, `JANGAN DIUBAH`, `PENANDA SISTEM`, `Format Standar`, dan kotak catatan peringatan) dibaca 100% dari database (`document_types` dan `document_template_versions`) tanpa teks aturan magang yang *hardcoded*.

**Blocked by:** 01

**Status:** ready-for-agent

- [ ] Query `DocumentTemplate::getDetailsById()` menyertakan dan menguraikan kolom `editable_rules`, `restricted_rules`, `format_rules`, serta `system_placeholders` dari `document_types` (dan memprioritaskan `system_placeholders` dari versi aktif di `document_template_versions` dengan fallback ke `document_types.system_placeholders`), tanpa fallback array penanda magang yang *hardcoded*.
- [ ] Seksi `BOLEH DIUBAH` pada `/templates/{id}` merender seluruh butir dari `editable_rules` milik **Jenis Dokumen** terkait; jika kosong di database, seksi disembunyikan atau tidak menampilkan fallback teks magang.
- [ ] Seksi `JANGAN DIUBAH` pada `/templates/{id}` merender seluruh butir dari `restricted_rules` milik **Jenis Dokumen** terkait; jika kosong di database, seksi disembunyikan atau tidak menampilkan fallback teks magang.
- [ ] Seksi `Format Standar` pada `/templates/{id}` merender daftar aturan dari `format_rules` milik **Jenis Dokumen** terkait; jika kosong di database, baris format standar disembunyikan tanpa fallback *hardcoded*.
- [ ] Seksi `PENANDA SISTEM` pada `/templates/{id}` hanya merender daftar token penanda dari `system_placeholders` di database sebagai badge/kode (ditambah label jabatan dari `approval_routes` database bila relevan), tanpa kalimat penjelasan *hardcoded* per token dan disembunyikan bila daftar penanda kosong.
- [ ] Kotak catatan kuning di bagian bawah kartu `Aturan Pengeditan` hanya ditampilkan untuk jalur **Jenis Dokumen** yang memiliki pemeriksaan awal **Staff TU** (`review_scope = 'prodi'` menyebut `admin prodi`, `review_scope = 'jurusan'` menyebut `admin jurusan`), dan disembunyikan untuk `tanda_tangan_mandiri`, `langsung_dosen`, serta `review_scope = 'none'`.
- [ ] Pengujian integrasi data dan render view detail template memverifikasi bahwa template `REC-LOMBA` (ID 7), `SBM-01` (ID 10), serta kasus aturan kosong menampilkan aturan murni dari database tanpa sisa teks aturan magang *hardcoded*.
