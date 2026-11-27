# 09: Revisi Ticket 05 — Penghapusan Sisa Fallback Staff TU dan Duplikasi Node Timeline Detail

**What to build:** Memperbaiki temuan pada modul **Staff TU** dari Ticket `05` dengan menghapus sisa *fallback* *hardcoded* di antrean tertua dasbor staf dan builder modal ubah alur, menghapus duplikasi node `Diperiksa TU` pada detail `Antrean Dokumen` serta duplikasi node `Diajukan` pada detail `Pengajuan Saya`, dan memperbaiki penentuan langkah aktif saat `checking_staff` pada `StaffSubmission`.

**Penanggung jawab asal:** Ticket 05 (`05-konsistensi-ui-alur-staff-tu.md`)

**Blocked by:** 08: Revisi Ticket 03 — Duplikasi Baris Staff TU, Penolakan/Revisi Langkah, Kustomisasi Rute, dan Helper Progres

**Status:** ready-for-agent

- [x] `Document::getOldestStaffQueueDocuments()` membaca langkah alur dari **Tahapan Persetujuan Dokumen** tanpa prepend `'Periksa'` statis maupun *fallback* ke `approval_routes`, dan query `$hasStaffTuByDoc` yang tidak terpakai pada `Document::getStaffDashboardPending()` dibersihkan (atau dipakai dengan benar).
- [x] `FlowBuilder.resetToDefault()` di view detail **Antrean Dokumen** tidak lagi memakai *fallback* hardcoded `Kaprodi`/`Kajur`, dan pemeriksaan `review_scope` memakai nilai kanonik (`'prodi'|'jurusan'|'none'`, bukan `'tu'`).
- [x] Halaman detail **Antrean Dokumen** tidak merender node `Diperiksa TU` ganda ketika `$steps` dari `getVerificationSteps()` sudah menyertakan baris `staff_tu`, dan halaman detail **Pengajuan Saya** tidak merender node `Diajukan` ganda karena `StaffSubmission::findSubmissionDetail()` sudah memasukkannya ke `$steps`.
- [x] `StaffSubmission::getSubmissionsByStaff()` dan `findSubmissionDetail()` menandai baris `staff_tu` (`step_order = 0`) sebagai `active` ketika status dokumen adalah `checking_staff` (bukan pejabat `step_order = 1`).
- [x] Pengujian modul **Staff TU** (`StaffDashboardTest`, `StaffQueueDynamicApprovalFlowTest`, `StaffPengajuanSayaIntegrationTest`) lulus.
