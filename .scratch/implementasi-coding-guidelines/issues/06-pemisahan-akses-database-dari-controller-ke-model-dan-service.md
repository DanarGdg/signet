# 06: Pemisahan Akses Database dari Controller ke Model & Service

**What to build:** Memindahkan seluruh pemanggilan koneksi database dan eksekusi query SQL langsung yang masih berada di layer controller (pengajuan massal **Staff TU**, pengajuan atas nama **Staff TU**, dan pengajuan **Tiket Permintaan Dosen** oleh **Dosen**) ke metode terenkapsulasi di layer Model atau Service sesuai prinsip *Single Responsibility* dan *Separation of Concerns*, tanpa mengubah perilaku transaksi maupun kontrak respons.

**Blocked by:** 03 (Auto-Fix Formatting PHP Profil K&R Seluruh Codebase)

**Status:** resolved

- [x] Controller pengajuan massal **Staff TU** tidak lagi memanggil koneksi database atau menyiapkan/menjalankan query SQL secara langsung; seluruh operasi database dipindahkan ke Model atau Service terkait dengan transaksi tetap atomik.
- [x] Controller pengajuan atas nama **Staff TU** tidak lagi memanggil koneksi database atau menjalankan query SQL secara langsung; seluruh operasi database dipindahkan ke Model atau Service terkait.
- [x] Controller pembuatan **Tiket Permintaan Dosen** milik **Dosen** tidak lagi memanggil koneksi database atau menjalankan query SQL secara langsung; seluruh operasi penyimpanan tiket dan **Lampiran Permintaan Dosen** dipindahkan ke Model atau Service terkait.
- [x] Hasil pencarian statis di seluruh direktori controller memastikan tidak ada lagi pemanggilan langsung ke singleton koneksi database (`Database::getInstance()`).
- [x] Pengujian unit terarah untuk pengajuan massal **Staff TU**, pengajuan atas nama **Staff TU** (termasuk `SYS-LAINNYA` dari tiket), dan **Tiket Permintaan Dosen** lulus melalui `php bin/run-single-test.php`.
- [x] `composer lint` dan `composer analyse` lulus bersih tanpa pelanggaran baru.

## Comments

- **2026-12-13**: Selesai pada commit `9f2944f` dan digabungkan ke `feat/implementasi-coding-guidelines` (`60ddb1b`); delegator `removeStoredFiles()` dipulihkan pada `6ae9f27` (`0c48327`), dan orkestrasi transaksi lintas-entitas dipindahkan ke `StaffSubmissionService` & `PermintaanDosenService` pada `d4f9bed` (`02fd98f`).
