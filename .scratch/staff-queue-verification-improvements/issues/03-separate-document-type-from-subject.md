# 03: Pemisahan Metadata Jenis Dokumen dari Perihal pada Halaman Telaah

**What to build:**
Label "Jenis dokumen" pada kartu Informasi Pengajuan halaman telaah verifikasi menyajikan nama master klasifikasi surat yang sah dari database (`document_types.name`), seperti "Surat Keterangan Mahasiswa Aktif", terpisah secara tegas dari label "Perihal" yang menyajikan judul atau keperluan spesifik yang diinputkan oleh pemohon (misal: "testestest").

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Baris "Jenis dokumen" pada kartu Informasi Pengajuan merender nilai dari relasi master `document_types.name` (atau fallback `document_type_name`).
- [x] Dokumen dengan judul atau perihal pengajuan apa pun (contoh: "testestest") tetap menampilkan nama jenis dokumen yang benar dan tidak tertukar.
- [x] Baris "Perihal" di bawahnya tetap menampilkan teks permohonan/keperluan surat dari pemohon.
