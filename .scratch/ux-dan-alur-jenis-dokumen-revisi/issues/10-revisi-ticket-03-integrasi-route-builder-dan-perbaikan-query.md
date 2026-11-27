# 10: Revisi Ticket 03 — Integrasi Partial Route Builder, Perbaikan Query Template, Sumber Jabatan DB, dan Guard Update

**What to build:** Menghubungkan partial builder alur rute terpadu ke formulir tambah dan ubah **Jenis Dokumen** (serta menghapus markup lama `+ Tambah Penandatangan` dan langkah hardcoded), memperbaiki query metadata template aktif yang memilih kolom non-eksis pada `document_templates`, menyelaraskan selektor `review_scope` JS dengan elemen `<select>`, mengambil daftar jabatan struktural dari tabel master `positions` (bukan daftar statis), mencegah `update()` menimpa rute secara salah ketika `workflow_steps` kosong atau `review_scope = 'none'`, menyelaraskan istilah peran dengan `GLOSSARY.md` (atau memperbarui pengecualian glossary bila label UI memang membutuhkan kompatibilitas `approval_routes`), serta mendaftarkan pengujian ke runner pengujian utama.

**Penanggung jawab asal:** Ticket 03 (`03-penyatuan-editor-alur-default-dan-persistensi-rute.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Formulir tambah dan ubah **Jenis Dokumen** menyertakan partial route builder terpadu dan menghapus markup lama (`+ Tambah Penandatangan`, langkah hardcoded, dan pratinjau statis).
- [x] Query pembacaan detail **Jenis Dokumen** beserta metadata template aktif hanya mengambil kolom yang benar-benar ada pada tabel `document_templates` dan `document_template_versions` tanpa memicu `SQLSTATE[42S22]`.
- [x] JavaScript builder membaca nilai `review_scope` dari elemen `<select name="review_scope">` dengan benar, mengisi opsi jabatan dari tabel `positions`, dan mengunci alur ke `Dosen Tujuan` saat `Langsung ke dosen` dipilih.
- [x] Proses pembaruan **Jenis Dokumen** menangani `review_scope = 'none'` dan ketiadaan `workflow_steps` secara akurat tanpa memicu penyisipan rute default yang salah atau merusak metadata log audit.
- [x] Pengujian suite Ticket 03 terdaftar di runner pengujian utama dan seluruh 6 kasus ujinya lulus.
