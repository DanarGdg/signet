# 06: Pemeriksaan Usulan Alur, Indikator Nomor Surat, & Modal Ubah Alur Staff TU untuk `SYS-LAINNYA`

**What to build:** Melengkapi halaman detail pemeriksaan antrean **Staff TU Program Studi** dan modal **Ubah Alur** agar mendukung dokumen `SYS-LAINNYA` dengan transparan: menampilkan penanda visual jelas bahwa tahapan awal berasal dari **Usulan Alur** **Mahasiswa**, menampilkan status **Nomor Surat Resmi** kondisional sesuai deteksi `{{nomor_surat}}` pada berkas PDF aktif (dan mengevaluasi ulang saat **Staff TU** melakukan perbaikan berkas internal), menyembunyikan tombol *"Kembalikan ke alur default"* pada modal **Ubah Alur**, serta mengizinkan **Staff TU** langsung meneruskan atau mengubah penuh alur termasuk menyisipkan **Verifikator** (`ACC`).

**Blocked by:** 01: Fondasi Jenis Sistem `SYS-LAINNYA` & Status Deteksi Nomor Surat per Dokumen, 04: Endpoint Validasi Unggah & Simpan Pengajuan `Lainnya` ke Antrean Staff TU

**Status:** done

- [x] Halaman detail pemeriksaan antrean **Staff TU Program Studi** menampilkan banner/penanda visual yang jelas untuk dokumen `SYS-LAINNYA` bahwa rangkaian tahapan awal merupakan **Usulan Alur** dari **Mahasiswa** yang perlu diverifikasi.
- [x] Halaman detail pemeriksaan menampilkan indikator status **Nomor Surat Resmi** kondisional yang akurat berdasarkan keberadaan `{{nomor_surat}}` pada berkas PDF aktif saat ini (aktif/akan diterbitkan atas nama Program Studi vs tidak bernomor surat).
- [x] Saat **Staff TU** mengunggah perbaikan berkas internal pada tahap pemeriksaan awal dokumen `SYS-LAINNYA`, sistem memindai ulang berkas PDF baru dan memperbarui status deteksi `{{nomor_surat}}` (misalnya berubah aktif bila `{{nomor_surat}}` ditambahkan, atau nonaktif bila dihapus).
- [x] Pada modal **Ubah Alur** untuk dokumen `SYS-LAINNYA`, tombol *"Kembalikan ke alur default"* disembunyikan, sedangkan pada **Jenis Dokumen** resmi lainnya tombol tersebut tetap tampil seperti semula.
- [x] **Staff TU Program Studi** dapat langsung menekan **Teruskan** pada dokumen `SYS-LAINNYA` bila **Usulan Alur** dan penanda PDF 1-ke-1 sudah tepat tanpa wajib membuka modal **Ubah Alur**.
- [x] **Staff TU Program Studi** dapat mengubah penuh tahapan dokumen `SYS-LAINNYA` lewat **Ubah Alur**—termasuk menyisipkan atau mengubah langkah menjadi **Verifikator** (`ACC`), mengganti personil, mengubah urutan, atau mengubah jumlah **Penandatangan**—dengan validasi kecocokan 1-ke-1 penanda tanda tangan tetap ditegakkan sebelum penerusan.
- [x] Pengujian integrasi antrean **Staff TU** memverifikasi seluruh tampilan dan aksi di atas (banner **Usulan Alur**, indikator `{{nomor_surat}}` sebelum & sesudah perbaikan berkas, penyembunyian tombol reset default, penerusan langsung, serta **Ubah Alur** dengan penyisipan **Verifikator**).
