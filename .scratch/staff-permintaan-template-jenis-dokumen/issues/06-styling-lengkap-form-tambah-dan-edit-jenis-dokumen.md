# 06: Styling Lengkap Form Tambah dan Edit Jenis Dokumen

**What to build:** Menerapkan sistem penataan gaya antarmuka CSS terpadu pada halaman Tambah Jenis Dokumen (`/staff/document-types/create`) dan Edit Jenis Dokumen (`/staff/document-types/{id}/edit`) mencakup tata letak grid 2 kolom, kartu pembagi informasi, radio cards pilihan alur penugasan, dan kontrol input institusional sesuai Figma Frame `#255:1050` & `#252:237`.

**Blocked by:** 05

**Status:** closed

- [x] Menambahkan penataan gaya CSS untuk grid layout 2 kolom: `.doc-type-grid` (kolom kiri konfigurasi dasar dan template, kolom kanan alur persetujuan default).
- [x] Menambahkan aturan CSS untuk `.form-section-card`: Kontainer berlatar `#FFFFFF`, border `1px solid #DDE3EC`, border-radius `6px`, padding `24px`, shadow tipis `0 1px 2px rgba(0,0,0,0.05)`, dan margin pemisah vertikal.
- [x] Menambahkan aturan CSS untuk form control kustom: `.form-control-signet`, label uppercase `.form-field-label`, dan teks keterangan `.form-field-subtext`.
- [x] Menambahkan aturan CSS untuk radio cards pilihan alur:
  - `.radio-cards-row`: Layout flex/grid berdampingan untuk opsi "Antrean TU" dan "Langsung ke dosen".
  - `.radio-card-option`: Kartu pilihan dengan border transisi, indikator dot lingkaran aktif/nonaktif, judul opsi, dan deskripsi ringkas.
- [x] Memastikan interaksi toggle JavaScript bekerja mulus saat memilih opsi "Langsung ke dosen" (menyembunyikan field pemeriksa TU) dan "Antrean TU" (menampilkan field pemeriksa TU).
