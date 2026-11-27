# 12: Revisi Ticket 05 — Perbaikan Nama Tabel Template Aktif, Resolusi Nama Jabatan Alur, dan Registrasi Pengujian

**What to build:** Memperbaiki query pencarian ID template aktif agar merujuk ke tabel `document_templates` (bukan tabel non-eksis `templates`) sehingga tautan `Unduh template untuk jenis ini` selalu mengarah ke `/templates/{templateId}` yang benar, memperbaiki logika resolusi nama pejabat pada tampilan `Alur dokumen` agar langkah **Kaprodi** tetap mencari pejabat **Kaprodi** Prodi **Mahasiswa** (meskipun `action_type = 'sign'`) serta mendukung jabatan **Sekretaris Jurusan**, dan mendaftarkan pengujian tampilan pengajuan **Mahasiswa** ke runner pengujian utama.

**Penanggung jawab asal:** Ticket 05 (`05-penyederhanaan-pengajuan-nama-alur-dan-tautan-template.md`)

**Blocked by:** 08: Revisi Ticket 01 — Perbaikan Parameter PDO Scope Staff TU Jurusan dan Pembaruan ADR-0010

**Status:** done

- [x] Pencarian ID template aktif berdasarkan **Jenis Dokumen** dan **Unit Akademik** **Mahasiswa** menanyakan tabel `document_templates` dan mengembalikan ID template Prodi/Jurusan yang akurat (termasuk saat hanya Prodi yang memiliki template atau saat nonaktif).
- [x] Resolusi nama pejabat pada `Alur dokumen` memetakan jabatan berdasarkan nama jabatan (`Kaprodi` -> Prodi **Mahasiswa**, `Kajur` / `Sekretaris Jurusan` -> Jurusan induk) alih-alih mengasumsikan semua langkah `sign` berada di tingkat Jurusan.
- [x] Pengujian tampilan pengajuan **Mahasiswa** terdaftar di runner pengujian utama dan lulus seluruh kasus uji tanpa gagal.
