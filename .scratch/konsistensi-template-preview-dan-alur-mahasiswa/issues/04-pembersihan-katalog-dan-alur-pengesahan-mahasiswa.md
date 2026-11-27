# 04: Pembersihan Katalog /templates Mahasiswa dan Alur Pengesahan Berbasis Database

**What to build:** Menyederhanakan kartu katalog `/templates` untuk role **Mahasiswa** dan menghubungkan tag kategori serta bagian `ALUR PENGESAHAN` langsung ke database (`document_types` dan `approval_routes`), sehingga setiap kartu menampilkan kategori fungsional surat dan rantai pengesahan yang akurat tanpa teks yang dihapus maupun fallback `Kaprodi → Kajur`.

**Blocked by:** 03

**Status:** ready-for-agent

- [ ] Tag `"Baru diperbarui"` dihapus seluruhnya dari kartu template pada halaman `/templates`.
- [ ] Baris metadata `"Diperiksa: ..."` dan baris `"Versi ... • Diperbarui ..."` dihapus seluruhnya dari kartu template pada halaman `/templates`.
- [ ] Tag kategori di pojok kanan atas kartu `/templates` menampilkan kategori fungsional surat (`Magang`, `Kegiatan`, `Keterangan`, `Akademik`, dll. melalui `DocumentTemplate::resolveCategoryBadge()`) alih-alih enum alur mentah (`pejabat`, `langsung_dosen`, `tanda_tangan_mandiri`), dan tetap selaras dengan filter pill kategori.
- [ ] `DocumentTemplate::getTemplatesForUser()` (atau helper terkait pada `TemplateController::index()`) mengambil tahapan `Rute Persetujuan Default` (`approval_routes`) dari database untuk seluruh **Jenis Dokumen** yang tampil dan membangun ringkasan langkah per kartu secara dinamis tanpa fallback *hardcoded* `Kaprodi → Kajur`.
- [ ] Bagian `ALUR PENGESAHAN` pada kartu `/templates` menampilkan:
  - Jalur `pejabat`: pill `Diperiksa TU` sebagai langkah pertama bila `review_scope` bernilai `prodi` atau `jurusan`, diikuti seluruh jabatan dari `approval_routes` secara berurutan (mis. `Diperiksa TU → Kajur` untuk `REC-LOMBA`, `Diperiksa TU → Kaprodi → Kajur` untuk `SP-MAGANG-TI`).
  - Jalur `tanda_tangan_mandiri`: pill `Tanda Tangan Mandiri`.
  - Jalur `langsung_dosen`: pill dari `approval_routes` atau `Dosen Tujuan`.
- [ ] Pengujian tampilan katalog `StudentTemplateCatalogViewTest` (dan pengujian integrasi `DocumentTemplate::getTemplatesForUser()`) diperbarui dan lolos verifikasi untuk memastikan badge kategori fungsional, ketiadaan `"Baru diperbarui"`, `"Diperiksa:"`, dan `"Versi ... • Diperbarui ..."`, serta akurasi `ALUR PENGESAHAN` untuk `REC-LOMBA` dan `SBM-01`.
