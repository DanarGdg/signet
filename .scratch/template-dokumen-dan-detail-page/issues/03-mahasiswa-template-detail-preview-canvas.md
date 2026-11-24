# 03: Rekonstruksi Halaman Detail & Kanvas Pratinjau Dokumen Mockup (/templates/{id}) Sesuai Figma #2:2

**What to build:** Merekonstruksi tampilan pratinjau dokumen pada `app/Views/mahasiswa/templates/detail.php` dengan menggantikan iframe PDF statis menjadi kanvas lembar dokumen mockup A4 resmi berbasis HTML/CSS sesuai Figma frame `DETAIL TIPE DOKUMEN - MAHASISWA` `#2:2`, serta melengkapi header navigasi 3 tombol aksi.

**Blocked by:** 01: Integrasi Data Backend & Scoping Controller Template

**Status:** ready-for-agent

- [ ] Header detail dokumen menampilkan breadcrumb (`Home / Template Dokumen / [Nama Dokumen]`), judul surat, dan badge metadata (Kategori, Versi X.X, Diperbarui [Tanggal])
- [ ] Header kanan memuat 3 tombol aksi lengkap:
  - Tombol outline "Kembali" yang mengarahkan ke `/templates`
  - Tombol outline "Ajukan dengan Jenis Ini" yang mengarahkan ke `/submissions/create?type=[document_type_id]`
  - Tombol solid primer toska "Unduh Template" yang memicu unduhan berkas template fisik
- [ ] Lembar kanvas mockup A4 menyajikan:
  - Header kop resmi institusi PNJ dan JTIK dengan garis pembatas ganda (double divider)
  - Meta nomor surat `{{nomor_surat}}`, lampiran, perihal, dan tanggal surat dinamis
  - Blok identitas mahasiswa dengan penanda biru jelas: `[Nama Mahasiswa]`, `[NIM]`, `[Program Studi]`, dan `[Periode Magang]`
  - Blok tanda tangan pejabat penandatangan dengan penanda `{{ttd_kaprodi}}`, `{{qr_verifikasi}}`, dan `{{ttd_kajur}}`
- [ ] Bilah informasi berkas menampilkan nama file `.docx` dan ukuran file KB
- [ ] Bilah kontrol bawah kanvas menyediakan legenda warna ("Bagian yang diisi mahasiswa" vs "Diisi Sistem") dan tombol perbesaran kanvas zoom (`-`, `100%`, `+`)
