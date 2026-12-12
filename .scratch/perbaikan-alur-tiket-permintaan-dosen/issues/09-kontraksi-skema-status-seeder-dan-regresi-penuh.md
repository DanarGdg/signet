# 09: Kontraksi Skema Status Final, Pembersihan Seeder & Verifikasi Regresi Penuh

**What to build:** Menuntaskan fase *contract* untuk migrasi siklus status **Tiket Permintaan Dosen** dengan memetakan seluruh data historis lama ke status baru, memperketat constraint basis data dan skema menjadi murni `('baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan')`, membersihkan seeder dan sisa referensi `dialihkan`/`menunggu_info`, serta menyelaraskan dan menjalankan seluruh suite regresi & smoke test agar 100% hijau.

**Blocked by:** 03: Validasi Lampiran Eksplisit & Pengiriman Notifikasi ke Staff TU Unit Tujuan, 04: Pembaruan Pembatalan (`dibatalkan`), Detail Alasan, Pencarian & Polish UI Sisi Dosen, 05: Filter Interaktif Unit (`Unit Saya` / `Semua di Jurusan`) & Perbaikan Tabel Daftar Tiket Staff TU, 06: Proteksi Aksi `Diproses`, Penolakan `ditolak`, Banner Lintas-Unit & Polish Detail Staff TU, 08: Dukungan Eksklusif `Lainnya (Bebas Template)` (`SYS-LAINNYA`) pada Buat Surat dari Tiket `Lainnya`

**Status:** done

- [x] Skrip migrasi basis data fase *contract* yang idempoten memetakan seluruh baris `permintaan_dosen` lama: status `dialihkan` dengan `assigned_staff_id IS NOT NULL` menjadi `ditolak`, status `dialihkan` dengan `assigned_staff_id IS NULL` menjadi `dibatalkan`, dan status `menunggu_info` menjadi `baru`, lalu memperketat `CHECK` constraint `permintaan_dosen.status` menjadi murni `('baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan')`.
- [x] Definisi skema utama, seeder master, dan seeder pengujian diperbarui agar konsisten dengan constraint status baru (tidak ada lagi data seed berstatus `dialihkan` atau `menunggu_info`, dan data pengujian mencakup contoh `ditolak` serta `dibatalkan` yang bersih), serta dapat dijalankan ulang dengan bersih lewat proses seeder segar.
- [x] Seluruh cabang kompatibilitas sementara untuk `dialihkan` dan `menunggu_info` pada model, controller, dan tampilan **Dosen** maupun **Staff TU** dihapus sehingga status aktif murni `('baru', 'diproses')` dan status final murni `('selesai', 'ditolak', 'dibatalkan')`.
- [x] Dokumentasi domain & ADR diselaraskan agar tidak ada konflik diam-diam (memperbarui **ADR-0007**, **ADR-0020**, **ADR-0021**, dan **GLOSSARY.md** sesuai siklus status final `ditolak`/`dibatalkan` serta pemakaian eksklusif `SYS-LAINNYA` dari **Tiket Permintaan Dosen** pada **Buat Surat** **Staff TU**), dan skrip migrasi fase *expand* yang sudah usang dihapus agar tidak berisiko melonggarkan ulang constraint DB.
- [x] Setelah seluruh revisi ticket `02, 04, 06, 07, 08` selesai, seluruh suite pengujian prior art yang terdampak diperbarui bila perlu dan runner pengujian unit penuh (`php bin/run-all-unit-tests.php`) serta smoke test rute dan tampilan dinamis (`php bin/smoke-test.php` & `php bin/test-dynamic-views.php`) lolos 100% hijau tanpa regresi.

## Comments

### Code Review Revision Required (2026-12-12)
- **[Standards — Hard Violation: Silent ADR-0021 & Glossary Conflict]**
  - `docs/adr/0021-pengajuan-bebas-template-berbasis-usulan-alur-dan-pemeriksaan-staff-tu.md` (Keputusan #6) masih menyatakan `/staff/submissions/create` tidak diubah, dan `GLOSSARY.md` (**Pengajuan Bebas Template**) masih membatasi konteks hanya ke **Mahasiswa**.
  - **Perbaikan:** Tambahkan catatan pembaruan/amandemen singkat pada ADR-0021 dan perbarui definisi **Pengajuan Bebas Template** (atau **Tiket Permintaan Dosen**) di `GLOSSARY.md` agar mencerminkan dukungan eksklusif `SYS-LAINNYA` ketika **Staff TU** memproses **Tiket Permintaan Dosen** bertipe `Lainnya`.
- **[Standards — Hard Violation: Silent ADR-0020 & ADR-0007 Conflict]**
  - `docs/adr/0020-penolakan-dokumen-permanen-tanpa-siklus-revisi.md` (Keputusan #3) masih menyebut `dialihkan` sebagai status penolakan **Tiket Permintaan Dosen**.
  - **Perbaikan:** Perbarui referensi status pada ADR-0020 dan ADR-0007 dari `dialihkan` menjadi `ditolak` / `dibatalkan` (siklus status final `baru`, `diproses`, `selesai`, `ditolak`, `dibatalkan`).
- **[Standards — Obsolete Expand Migration Script]**
  - Hapus berkas untracked `database/migration_permintaan_dosen_status_expand.sql` karena fase *contract* sudah selesai (menjalankan skrip *expand* tersebut akan secara keliru melonggarkan kembali `CHECK` constraint menjadi menerima `dialihkan`/`menunggu_info`).
- **[Final Gate]** Jalankan ulang `php bin/run-all-unit-tests.php`, `php bin/smoke-test.php`, dan `php bin/test-dynamic-views.php` setelah seluruh revisi pada ticket `02, 04, 06, 07, 08` selesai (pastikan juga perubahan working tree terkait fitur ini sudah bersih/terverifikasi).
