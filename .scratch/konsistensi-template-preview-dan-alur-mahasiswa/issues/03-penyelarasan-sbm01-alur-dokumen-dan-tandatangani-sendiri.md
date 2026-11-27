# 03: Penyelarasan SBM-01, Alur Dokumen Dinamis, dan Aksi Tanda Tangan Mandiri pada Detail Template

**What to build:** Memperbaiki data **Jenis Dokumen** `SBM-01` (`Surat Bebas Perpustakaan / Mandiri`) serta komponen `Alur Dokumen` dan tombol aksi pada halaman detail template **Mahasiswa** (`/templates/{id}`) agar alur tahapan bersumber 100% dari database tanpa fallback `Kaprodi → Kajur`, khususnya agar `/templates/10` menampilkan alur **Tanda Tangan Mandiri** dan mengarahkan **Mahasiswa** ke wizard **Tanda Tangan Mandiri**.

**Blocked by:** 02

**Status:** ready-for-agent

- [ ] Data seeder untuk **Jenis Dokumen** `SBM-01` (`Surat Bebas Perpustakaan / Mandiri`, kategori `tanda_tangan_mandiri`) diselaraskan memiliki `review_scope = 'none'` (tanpa pemeriksaan **Staff TU** maupun verifikasi pejabat lain, selaras dengan `GLOSSARY.md`).
- [ ] `DocumentTemplate::getDetailsById()` dan `TemplateController::detail()` memastikan atribut `category` milik `document_types` diteruskan secara akurat ke `Submission::getDefaultRouteStepsForDisplay()` sehingga template `tanda_tangan_mandiri` dan `langsung_dosen` tidak jatuh ke jalur `pejabat`.
- [ ] Pada `Submission::getDefaultRouteStepsForDisplay()` dan tampilan detail template `/templates/{id}`, seluruh fallback *hardcoded* `Kaprodi → Kajur` dihapus saat **Rute Persetujuan Default** (`approval_routes`) kosong atau untuk jalur non-pejabat.
- [ ] Kartu `Alur Dokumen` pada `/templates/{id}` menghilangkan node `Diajukan` sehingga langkah kerja dimulai langsung dari angka `1.` (mis. `1. Diperiksa TU` untuk `prodi`/`jurusan`, `1. Tanda Tangan Mandiri` untuk `tanda_tangan_mandiri`, `1. Dosen Tujuan` untuk `langsung_dosen`) dan ditutup dengan node `Selesai` berikon *checklist* tanpa nomor urut.
- [ ] Subjudul di bawah judul `Alur Dokumen` bersifat dinamis sesuai `category`, `review_scope`, dan nama **Unit Akademik** pemilik (mis. `"Tanda tangan mandiri oleh Anda"` untuk `tanda_tangan_mandiri`, `"Dosen tujuan dipilih saat pengajuan"` untuk `langsung_dosen`, atau `"Sesuai pengaturan Jurusan ..."` / `"Sesuai pengaturan Prodi ..."` tanpa mengulang kata `"Prodi Jurusan ..."`).
- [ ] Pada header halaman detail `/templates/{id}`, badge kategori, `Versi`, dan `Diperbarui` tetap dipertahankan; tombol aksi utama untuk template `tanda_tangan_mandiri` (termasuk `/templates/10`) mengarah ke `/self-sign/create` dengan label `"Tandatangani Sendiri"`, sedangkan jalur `pejabat` dan `langsung_dosen` tetap mengarah ke `/submissions/create?type={document_type_id}` berlabel `"Ajukan dengan Jenis Ini"`.
- [ ] Pengujian integrasi database dan render view detail memverifikasi `/templates/10` (`Surat Bebas Perpustakaan Mandiri`) menampilkan `1. Tanda Tangan Mandiri` → `Selesai` (tanpa `Diajukan`, `Diperiksa TU`, `Kaprodi`, atau `Kajur`) dan tombol `"Tandatangani Sendiri"`, serta `/templates/7` (`Surat Rekomendasi Lomba JTIK`) menampilkan `1. Diperiksa TU` → `2. Kajur` → `Selesai`.
