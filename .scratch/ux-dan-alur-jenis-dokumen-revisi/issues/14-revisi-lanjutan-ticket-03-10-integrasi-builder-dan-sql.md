# 14: Revisi Lanjutan Ticket 03 & 10 — Penyertaan Partial Route Builder, Perbaikan Query Template, dan Penyelarasan Glossary

**What to build:** Menyelesaikan sisa temuan pada editor **Rute Persetujuan Default** dengan benar-benar menyertakan partial route builder terpadu ke dalam formulir tambah dan ubah **Jenis Dokumen** (sambil menghapus markup lama `+ Tambah Penandatangan`, langkah hardcoded, duplikasi JS validasi, dan pratinjau statis), memperbaiki query metadata template aktif pada `getTypeWithRoute()` agar tidak lagi memilih kolom non-eksis `file_name` dan `file_size_kb` pada tabel `document_templates` (memakai `document_template_versions` serta alias SQL yang konsisten), dan menyelaraskan istilah peran `'Admin Prodi'` / `'Admin Jurusan'` terhadap `GLOSSARY.md` (atau mendokumentasikan pengecualian kompatibilitas label alur pada `GLOSSARY.md`).

**Penanggung jawab asal:** Ticket 03 (`03-penyatuan-editor-alur-default-dan-persistensi-rute.md`) / Revisi Ticket 10 (`10-revisi-ticket-03-integrasi-route-builder-dan-perbaikan-query.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Formulir tambah dan ubah **Jenis Dokumen** menyertakan partial route builder terpadu dan tidak lagi memuat markup/script duplikat lama (`+ Tambah Penandatangan`, langkah hardcoded, dan pratinjau statis).
- [x] Query `getTypeWithRoute()` hanya membaca kolom yang benar-benar ada di `document_templates` dan `document_template_versions` (dengan alias tabel yang konsisten) sehingga `edit()`, `update()`, `Issue03UnifiedRouteBuilderAndPersistenceTest`, dan `StaffActivityLogTest::testDocumentTypeFlowAuditMetadataMatchesAuditLogTab` berjalan tanpa `SQLSTATE[42S22]`.
- [x] Seluruh 6 kasus uji pada suite Ticket 03 lulus pada `bin/test-workflow.php`.
- [x] Ketidaksesuaian istilah peran `Admin Prodi` / `Admin Jurusan` pada `Rute Persetujuan Default` diselaraskan atau dicatat secara eksplisit di `GLOSSARY.md`.
