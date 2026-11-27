# 05: Konsistensi Kolom Alur dan Kartu Alur Dokumen pada Modul Staff TU

**What to build:** Menghapus seluruh *fallback* langkah *hardcoded* pada antrean **Staff TU** (model, controller detail, dan tabel daftar `Alur`), menyatukan logika status aktif rantai *pill* `Alur` agar membaca murni dari **Tahapan Persetujuan Dokumen**, serta menyeragamkan kartu `Alur dokumen` pada halaman detail **Antrean Dokumen** dan **Pengajuan Saya** agar mempertahankan `Diajukan` di atas langkah bernomor `1, 2, ...` dan memakai ikon *checklist* tanpa angka pada node penutup `Selesai & Terbit`.

**Blocked by:** 03: Persistensi Langkah Staff TU Sejak Pengajuan dan Sumber Tunggal Progres Basis Data

**Status:** ready-for-agent

- [ ] Model dan partial tabel **Antrean Dokumen Staff TU** tidak lagi memiliki *fallback* *hardcoded* ke `approval_routes` maupun label statis `Kaprodi`/`Kajur`, serta tidak menampilkan pill `Periksa` bila dokumen memang tidak memiliki langkah `staff_tu` (`review_scope = 'none'`).
- [ ] Pada rantai *pill* `Alur` di tabel **Antrean Dokumen** dan **Pengajuan Saya** serta kartu `Alur dokumen` di **Detail Antrean Dokumen**, ketika status dokumen adalah `checking_staff`, hanya langkah `Diperiksa TU`/`Periksa` yang berstatus `active`, sementara langkah **Verifikator**/**Penandatangan** berikutnya tetap berstatus `pending`.
- [ ] Halaman detail **Antrean Dokumen** dan **Pengajuan Saya** tetap mempertahankan node unnumbered `Diajukan` di posisi paling atas sebelum langkah kerja bernomor `1, 2, ...` (`Diperiksa TU` untuk pengajuan dengan pemeriksaan TU, atau pejabat pertama untuk tanpa pemeriksaan TU).
- [ ] Node penutup `Selesai & Terbit` / `Selesai` pada detail **Pengajuan Saya** maupun **Antrean Dokumen** selalu menggunakan ikon *checklist* (hijau saat selesai, abu-abu saat menunggu/terhenti) dan tidak pernah menampilkan angka urutan langkah.
- [ ] Pengujian **Antrean Dokumen** dan **Pengajuan Saya** **Staff TU** (`StaffQueueDynamicApprovalFlowTest`, `StaffPengajuanSayaIntegrationTest`, dan pengujian render detail terkait) lulus memverifikasi kesesuaian alur tanpa fallback statis.
