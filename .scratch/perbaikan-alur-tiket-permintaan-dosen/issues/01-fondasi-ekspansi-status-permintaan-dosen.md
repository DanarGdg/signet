# 01: Fondasi Ekspansi Status `permintaan_dosen` (`ditolak` & `dibatalkan`)

**What to build:** Menyiapkan fondasi fase *expand* untuk perubahan siklus status **Tiket Permintaan Dosen** sehingga basis data dan lapisan model mulai mendukung nilai status `ditolak` (penolakan oleh **Staff TU**) dan `dibatalkan` (pembatalan oleh **Dosen**) secara aman berdampingan sementara dengan nilai lama (`dialihkan`, `menunggu_info`), agar seluruh ticket migrasi berikutnya dapat bekerja bertahap sambil mempertahankan seluruh pengujian yang ada tetap hijau.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Skrip migrasi basis data fase *expand* yang idempoten memperbarui `CHECK` constraint kolom `status` pada tabel `permintaan_dosen` agar menerima seluruh nilai `('baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan', 'dialihkan', 'menunggu_info')` tanpa menghapus atau mengubah baris data yang sudah ada.
- [x] Model **Tiket Permintaan Dosen** menyediakan konstanta dan helper status kanonik yang jelas untuk mengelompokkan status aktif (`baru`, `diproses`, serta sementara `menunggu_info` demi kompatibilitas selama fase *expand*) dan status final (`selesai`, `ditolak`, `dibatalkan`, serta sementara `dialihkan`), termasuk helper untuk membedakan secara tegas apakah tiket final berstatus `ditolak` oleh **Staff TU** atau `dibatalkan` oleh **Dosen**.
- [x] Kueri daftar, ringkasan penghitungan tab, dan detail pada model **Tiket Permintaan Dosen** (baik untuk sisi **Dosen** maupun sisi **Staff TU**) sudah mengenali nilai status baru `ditolak` dan `dibatalkan` tanpa melempar error atau menghilangkan baris tersebut dari hasil kueri.
- [x] Pengujian integrasi berbasis proses terisolasi terhadap PostgreSQL nyata memverifikasi bahwa tiket dengan status `ditolak` dan `dibatalkan` dapat disimpan dan dibaca dengan benar oleh helper status model (termasuk dikenali sebagai status final yang tidak aktif), serta seluruh suite pengujian unit yang sudah ada tetap berjalan hijau tanpa regresi.

## Comments

- **[Code Review — Standards & Spec]**:
  1. *(Hard Test Integrity / Partial Spec)* `PermintaanDosenStatusExpandFoundationTest::testDatabaseConstraintAllowsDitolakAndDibatalkanAndMigrationIsIdempotent()` hanya mengecek file SQL tidak kosong tanpa mengeksekusi ulang `database/migration_permintaan_dosen_status_expand.sql` ke PostgreSQL dan memverifikasi baris data eksisting tidak berubah/terhapus.
  2. *(Spec Edge Case)* `PermintaanDosen::getListByRequester()` dan `getCountsByRequester()` masih mengelompokkan seluruh `status = 'dialihkan'` ke `'ditolak'` tanpa memisahkan berdasar `assigned_staff_id` seperti pada `isRejectedByStaff()` dan `isCancelledByDosen()`.
  3. *(Standards — Duplicated Code & Test Integrity)* Daftar literal status SQL (`'selesai', 'ditolak', 'dibatalkan', 'dialihkan'` dan `'baru', 'diproses', 'menunggu_info'`) diulang di beberapa kueri `PermintaanDosen` & `DocumentWorkflow`, serta pengujian `DocumentWorkflow` memakai inspeksi string sumber alih-alih uji perilaku nyata.
- **[Resolved & Re-Verified]**: Seluruh temuan telah diperbaiki (eksekusi idempoten 2x pada migrasi PostgreSQL dengan verifikasi distribusi baris, uji perilaku `DocumentWorkflow::signStep()`, klasifikasi konsisten `ditolak`/`dibatalkan` pada kueri requester, serta helper SQL terpusat `activeStatusesSql()` / `finalStatusesSql()`). Re-review Standards & Spec: **PASS**; `PermintaanDosenStatusExpandFoundationTest` (4/4 PASS) dan seluruh suite prior art hijau.
