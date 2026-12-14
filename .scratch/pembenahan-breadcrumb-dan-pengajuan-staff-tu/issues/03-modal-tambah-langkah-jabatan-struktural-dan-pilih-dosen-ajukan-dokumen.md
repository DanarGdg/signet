# 03: Modal Tambah Langkah Berbasis Jabatan Struktural dan Pilih Dosen di Ajukan Dokumen Staff TU

**What to build:** Merombak modal **Tambah Langkah** pada formulir **Ajukan Dokumen** satuan **Staff TU** dari daftar datar per-dosen menjadi pemilihan 2-tahap yang rapi dan terbatas dalam lingkup **Unit Akademik** jurusan induk: dropdown **Jabatan** hanya menampilkan **Jabatan Struktural** aktif (**Kajur**, **Sekretaris Jurusan**, dan seluruh **Kaprodi** dalam jurusan induk) ditambah satu opsi **`Dosen`**, dan memilih **`Dosen`** memunculkan dropdown baru **"Pilih Dosen"** berisi nama seluruh **Dosen** aktif dalam jurusan induk (termasuk **Afiliasi Mengajar**). Mendukung beberapa langkah **`Dosen`** dengan personil berbeda sambil mencegah duplikasi **Jabatan Struktural** maupun duplikasi personil yang sama lintas jabatan dan dosen di antarmuka maupun validasi server.

**Blocked by:** None (can start immediately)

**Status:** resolved

- [x] Dropdown **Jabatan** pada modal **Tambah Langkah** di **Ajukan Dokumen** satuan **Staff TU** hanya menampilkan **Jabatan Struktural** yang sedang terisi aktif (`status != 'kosong'`) dalam lingkup **Unit Akademik** jurusan induk (**Kajur**, **Sekretaris Jurusan**, seluruh **Kaprodi** di bawah jurusan induk—sama bagi **Staff TU Program Studi** dan **Staff TU Jurusan** sesuai **ADR-0013 #3**) ditambah tepat satu opsi **`Dosen`**, tanpa teks jabatan bebas per-dosen yang berulang.
- [x] Memilih **Jabatan Struktural** menampilkan pratinjau nama pejabat aktif dan menyembunyikan dropdown **"Pilih Dosen"**; memilih opsi **`Dosen`** memunculkan dropdown baru **"Pilih Dosen"** yang memuat nama seluruh **Dosen** aktif dalam jurusan induk (termasuk **Afiliasi Mengajar** lintas jurusan sesuai **ADR-0017**) dan menonaktifkan/memvalidasi tombol konfirmasi bila belum ada **Dosen** yang dipilih.
- [x] **Staff TU** dapat menambahkan lebih dari satu langkah **`Dosen`** dengan personil berbeda (baik sebagai **Verifikator** maupun **Penandatangan**), dengan label peran `Dosen`, nama **Dosen** terpilih, dan pemetaan `signature_marker` bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.) yang konsisten (**ADR-0016**).
- [x] **Jabatan Struktural** yang sudah ada pada **Tahapan Persetujuan Dokumen** aktif (termasuk dari **Rute Persetujuan Default**) tidak ditawarkan lagi di dropdown **Jabatan**, dan satu personil **Dosen** yang sama tidak dapat dipilih dua kali dalam satu dokumen (baik dua kali lewat opsi **`Dosen`** maupun sekali lewat **Jabatan Struktural**-nya dan sekali lewat opsi **`Dosen`**).
- [x] Validasi server pada penyimpanan **Ajukan Dokumen** satuan menolak langkah dengan jabatan/dosen di luar cakupan **Unit Akademik** jurusan induk, jabatan kosong, maupun duplikasi jabatan atau personil, dan menyimpan langkah sah dengan `approver_user_id` serta `role_label` yang akurat.
- [x] Pengujian terarah memverifikasi komposisi opsi **Jabatan Struktural** dan daftar **Dosen** (termasuk **Afiliasi Mengajar** dan pengecualian jurusan lain), penambahan multi-**Dosen** berbeda, serta penolakan duplikasi lintas jabatan/dosen dan lulus seluruhnya.

## Comments

- Resolved on integration branch `feat/pembenahan-breadcrumb-dan-pengajuan-staff-tu` (commits `79791dd`, merge `b6a3049`). All targeted tests pass.
