# 08: Revisi Ticket 01 — Perbaikan Parameter PDO Scope Staff TU Jurusan dan Pembaruan ADR-0010

**What to build:** Memperbaiki bug parameter binding ganda `:scope_parent_unit` pada query antrean dan pemeriksaan akses dokumen **Staff TU Jurusan** yang memicu `SQLSTATE[HY093]` ketika `ATTR_EMULATE_PREPARES` bernilai `false`, sekaligus menyatukan logika predikat cakupan unit yang terduplikasi agar tidak rawan menyimpang dan mendokumentasikan perluasan kewenangan **Staff TU Jurusan** terhadap ajuan `review_scope = 'prodi'` pada ADR terkait.

**Penanggung jawab asal:** Ticket 01 (`01-pemisahan-surat-magang-dan-akses-staff-jurusan.md`)

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Parameter PDO unik digunakan pada setiap kemunculan `parent_id` di predikat antrean dan pemeriksaan akses **Staff TU Jurusan** sehingga tidak terjadi `SQLSTATE[HY093]` saat emulasi prepare dimatikan.
- [x] Logika cakupan `jurusan` untuk `review_scope IN ('jurusan', 'prodi')` tidak lagi terduplikasi antara query daftar antrean dan query otorisasi dokumen tunggal.
- [ ] Pengujian `StaffDashboardTest::testStaffDashboardStatsJurusanScoping` serta pengujian antrean **Staff TU** lainnya lolos terhadap `signet_v2`.
- [x] Keputusan perluasan kewenangan **Staff TU Jurusan** memproses ajuan `review_scope = 'prodi'` dicatat/diperbarui pada ADR-0010 sehingga tidak ada konflik standar dokumentasi.
