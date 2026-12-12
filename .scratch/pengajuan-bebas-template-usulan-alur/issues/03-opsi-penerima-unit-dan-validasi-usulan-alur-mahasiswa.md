# 03: Opsi Penerima Unit & Validasi Aturan Usulan Alur Mahasiswa

**What to build:** Menyediakan daftar penerima sah yang dapat dipilih **Mahasiswa** saat menyusun **Usulan Alur** pada **Pengajuan Bebas Template** (`Lainnya`)—terdiri dari seluruh **Dosen** aktif lingkup jurusan induk (termasuk **Afiliasi Mengajar**) serta **Jabatan Struktural** aktif di Program Studi sendiri dan Jurusan induk yang memiliki pemegang aktif—serta menyediakan validasi server terpusat untuk mengubah daftar 1 hingga 5 **Penandatangan** usulan menjadi struktur tahapan persetujuan bernomor `{{ttd_1}}..{{ttd_n}}` yang bebas duplikasi.

**Blocked by:** 01: Fondasi Jenis Sistem `SYS-LAINNYA` & Status Deteksi Nomor Surat per Dokumen

**Status:** done

- [x] Daftar opsi **Jabatan Struktural** untuk **Mahasiswa** hanya mencakup jabatan aktif milik **Program Studi** mahasiswa sendiri (misalnya Kaprodi prodi tersebut) dan **Jurusan** induknya (misalnya Kajur, Sekretaris Jurusan), dan tidak pernah menyertakan jabatan milik program studi lain.
- [x] Setiap opsi **Jabatan Struktural** menyertakan nama jabatan, nama pejabat aktif yang sedang menjabat, dan identitas pengguna pemegang jabatan; **Jabatan Struktural** yang sedang kosong (tanpa pemegang aktif) disembunyikan dari daftar dan ditolak oleh validasi server bila tetap dikirim.
- [x] Daftar opsi **Dosen** mencakup seluruh **Dosen** aktif dalam lingkup **Unit Akademik** jurusan induk (termasuk dosen dengan **Afiliasi Mengajar** lintas jurusan pada jurusan induk tersebut sesuai ADR-0017), dan menolak dosen nonaktif atau di luar cakupan jurusan induk.
- [x] Validasi **Usulan Alur** mewajibkan minimal **1** dan maksimal **5** penerima; seluruh langkah hasil validasi bertipe **Penandatangan** (`action_type = 'sign'`, `role_type = 'penandatangan'`) tanpa menerima langkah **Verifikator** (`ACC`) dari formulir **Mahasiswa**.
- [x] Validasi menolak duplikasi **Jabatan Struktural** yang sama maupun duplikasi personil **Dosen** yang sama dalam satu dokumen, termasuk duplikasi silang ketika seorang **Dosen** dipilih sekaligus lewat nama personal dan lewat **Jabatan Struktural** yang sedang diembannya.
- [x] Validasi menetapkan urutan `step_order` 1..N dan memetakan `signature_marker` secara berurutan `{{ttd_1}}` hingga `{{ttd_n}}` sesuai urutan masukan **Mahasiswa**.
- [x] Pengujian terintegrasi memverifikasi isolasi unit **Jabatan Struktural**, penyembunyian jabatan kosong, cakupan **Afiliasi Mengajar**, batas 1–5 penandatangan, penolakan duplikasi langsung & silang, serta pemetaan `{{ttd_1}}..{{ttd_n}}`.
