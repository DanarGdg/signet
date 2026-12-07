# 03: Penegakan Otorisasi `403` pada Detail, Pratinjau/Unduh Antrean, dan Aksi Mutasi Staff TU

**What to build:** Melengkapi isolasi ketat **ADR-0018** pada seluruh endpoint akses langsung dan interaksi aksi **Staff TU**, sehingga **Staff TU Jurusan** (maupun **Staff TU Keuangan**) dan **Staff TU Program Studi** tidak dapat membuka halaman detail, API detail, pratinjau, unduh berkas, maupun menjalankan aksi mutasi (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, `Unggah Perbaikan`) terhadap dokumen berstatus antrean di luar lingkupnya, sementara akses baca pada dokumen berstatus **Buku Besar Arsip** tetap berjalan sesuai **ADR-0013**.

**Blocked by:** 02: Isolasi Ketat Daftar Antrean, Metrik Dashboard, Filter Jenis Dokumen, dan Pengalihan ke Staff TU

**Status:** done

- [x] Akses langsung ke halaman detail antrean dan endpoint API detail dokumen oleh **Staff TU Jurusan** (atau **Staff TU Keuangan**) terhadap dokumen berlingkup `prodi` yang masih berstatus antrean (`submitted`, `checking_staff`, `revision_needed`) ditolak dengan HTTP `403`.
- [x] Seluruh endpoint aksi mutasi **Staff TU** (`Teruskan`, `Tolak/Revisi`, `Ubah Alur`, dan `Unggah Perbaikan`) menolak permintaan lintas lingkup dengan HTTP `403` baik dari **Staff TU Jurusan**/**Staff TU Keuangan** terhadap dokumen `prodi` maupun dari **Staff TU Program Studi** terhadap dokumen `jurusan` atau prodi lain.
- [x] Endpoint pratinjau (`preview`) dan unduh (`download`) berkas untuk **Staff TU** membedakan status dokumen: menolak (`403`) akses lintas lingkup selama dokumen masih berstatus antrean (`submitted`, `checking_staff`, `revision_needed`), kecuali bagi pembuat dokumen itu sendiri apabila relevan.
- [x] Endpoint pratinjau dan unduh berkas untuk dokumen berstatus **Buku Besar Arsip** (`waiting_signature`, `signed`, `rejected`, `withdrawn`) maupun dokumen terkait **Tiket Permintaan Dosen** tetap menghormati cakupan **ADR-0013** (sehingga **Staff TU Jurusan** tetap dapat meninjau arsip surat prodi di bawah jurusannya tanpa regresi).
- [x] Dokumen hasil **Pengalihan ke Staff TU** hanya dapat diakses detail, pratinjau, unduh, dan aksinya oleh satu tingkat **Staff TU** yang berwenang sesuai **Subjek Pemohon** (**Staff TU Program Studi** untuk **Mahasiswa**, **Staff TU Jurusan** untuk **Dosen**/**Unit Kelembagaan**), dan mengembalikan `403` bagi tingkat lainnya.
- [x] Seluruh pengujian otorisasi dan isolasi lintas menu **Staff TU** (termasuk pembaruan ekspektasi uji lama dari **ADR-0010** ke **ADR-0018**) berjalan dan lulus seluruhnya tanpa regresi pada arsip, tiket dosen, dan pengajuan atas nama.
