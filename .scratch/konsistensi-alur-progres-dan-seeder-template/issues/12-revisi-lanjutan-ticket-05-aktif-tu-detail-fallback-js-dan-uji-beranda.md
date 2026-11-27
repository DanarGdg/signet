# 12: Revisi Lanjutan Ticket 05 — Status Aktif Diperiksa TU pada Detail Antrean, Hapus Fallback Constructor JS, dan Uji Beranda Staff

**What to build:** Memperbaiki tiga temuan tersisa pada modul **Staff TU** dari Ticket `05` / `09`: memastikan langkah `Diperiksa TU` (`staff_tu`, `step_order = 0`) benar-benar berstatus `active` saat `status === 'checking_staff'` pada halaman detail **Antrean Dokumen**, menghapus sisa fallback string hardcoded `'Kaprodi'`/`'Kajur'` pada constructor `FlowBuilder`, serta memperbaiki label `'Periksa'` dan pemenuhan uji `StaffDashboardTest::testOldestStaffQueueDocumentsDynamicFlow`.

**Penanggung jawab asal:** Ticket 05 (`05-konsistensi-ui-alur-staff-tu.md`)

**Blocked by:** None (can start immediately)

**Status:** ready-for-agent

- [x] Saat dokumen berstatus `checking_staff`, `Document::getVerificationSteps()` dan view detail **Antrean Dokumen Staff TU** menandai langkah `staff_tu` (`step_order = 0`) sebagai `active` (`Sedang Periksa`) sementara seluruh langkah pejabat (`step_order >= 1`) tetap berstatus `pending`.
- [x] Constructor `FlowBuilder` pada view detail **Antrean Dokumen** tidak lagi memakai fallback statis `'Kaprodi'` / `'Kajur'`.
- [x] `Document::getOldestStaffQueueDocuments()` memetakan langkah `staff_tu` ke label `'Periksa'` dengan `is_current = true` dan `status = 'active'` murni dari **Tahapan Persetujuan Dokumen**, serta `StaffDashboardTest::testOldestStaffQueueDocumentsDynamicFlow` lulus tanpa `flow` kosong maupun mismatch label.
- [x] Pengujian `StaffDashboardTest` dan `StaffPengajuanSayaIntegrationTest` lulus.
