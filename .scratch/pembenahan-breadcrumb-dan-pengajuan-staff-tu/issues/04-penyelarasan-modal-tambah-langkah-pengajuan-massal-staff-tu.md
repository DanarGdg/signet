# 04: Penyelarasan Modal Tambah Langkah Jabatan Struktural dan Pilih Dosen di Pengajuan Massal Staff TU

**What to build:** Menerapkan pola modal **Tambah Langkah** 2-tahap yang sama dari **Ajukan Dokumen** satuan ke halaman **Pengajuan Massal** **Staff TU**—menggunakan sumber data terstruktur **Jabatan Struktural** aktif + satu opsi **`Dosen`** dengan dropdown kondisional **"Pilih Dosen"** dalam lingkup **Unit Akademik** jurusan induk serta validasi anti-duplikasi jabatan dan personil di sisi antarmuka maupun server—agar pengalaman penyusunan **Tahapan Persetujuan Dokumen** seragam di seluruh menu pengajuan **Staff TU**.

**Blocked by:** 03 (Modal Tambah Langkah Berbasis Jabatan Struktural dan Pilih Dosen di Ajukan Dokumen Staff TU)

**Status:** resolved

- [x] Modal **Tambah Langkah** pada halaman **Pengajuan Massal** **Staff TU** hanya menampilkan **Jabatan Struktural** aktif (**Kajur**, **Sekretaris Jurusan**, seluruh **Kaprodi** dalam lingkup **Unit Akademik** jurusan induk) ditambah satu opsi **`Dosen`**, tidak lagi menampilkan daftar panjang per-dosen mentah.
- [x] Memilih opsi **`Dosen`** pada modal **Pengajuan Massal** memunculkan dropdown **"Pilih Dosen"** berisi nama seluruh **Dosen** aktif dalam jurusan induk (termasuk **Afiliasi Mengajar**), dan menyembunyikannya kembali ketika **Jabatan Struktural** dipilih.
- [x] **Pengajuan Massal** mengizinkan penambahan beberapa langkah **`Dosen`** dengan personil berbeda (dengan pemetaan `signature_marker` bernomor yang akurat), sekaligus mencegah duplikasi **Jabatan Struktural** dan duplikasi personil yang sama lintas **Jabatan Struktural** dan **`Dosen`** baik di antarmuka maupun validasi server.
- [x] Pengajuan massal end-to-end dengan kombinasi **Jabatan Struktural** dan satu atau lebih **`Dosen`** menghasilkan dokumen-dokumen dengan **Tahapan Persetujuan Dokumen** yang valid untuk seluruh **Mahasiswa** terpilih.
- [x] Pengujian terarah **Pengajuan Massal** memverifikasi komposisi dropdown, dukungan multi-**Dosen**, isolasi jurusan induk, dan penolakan duplikasi personil serta lulus seluruhnya.

## Comments

- Resolved on integration branch `feat/pembenahan-breadcrumb-dan-pengajuan-staff-tu` (commits `e8e073f`, merge `1f086dc`, review fix `6e7205a`). All targeted tests pass.
