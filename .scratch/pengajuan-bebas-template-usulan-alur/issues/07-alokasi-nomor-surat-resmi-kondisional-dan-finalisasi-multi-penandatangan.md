# 07: Alokasi Nomor Surat Resmi Kondisional & Verifikasi Finalisasi Multi-Penandatangan `SYS-LAINNYA`

**What to build:** Mengaktifkan alokasi **Nomor Surat Resmi** kondisional pada tahap finalisasi **Penandatangan** terakhir untuk dokumen `SYS-LAINNYA` apabila berkas PDF aktif memuat penanda `{{nomor_surat}}` (diterbitkan atas nama **Unit Akademik Program Studi** pemohon dan ditempel pada posisi `{{nomor_surat}}`), memfinalisasi tanpa nomor surat apabila `{{nomor_surat}}` tidak ditemukan, serta memverifikasi siklus hidup *end-to-end* dokumen `SYS-LAINNYA` mulai dari pengajuan, pemeriksaan **Staff TU**, persetujuan **Verifikator**, penandatanganan bertahap `{{ttd_1}}..{{ttd_n}}`, **Buku Besar Arsip**, hingga **Penolakan Dokumen** permanen.

**Blocked by:** 01: Fondasi Jenis Sistem `SYS-LAINNYA` & Status Deteksi Nomor Surat per Dokumen, 04: Endpoint Validasi Unggah & Simpan Pengajuan `Lainnya` ke Antrean Staff TU, 06: Pemeriksaan Usulan Alur, Indikator Nomor Surat, & Modal Ubah Alur Staff TU untuk `SYS-LAINNYA`

**Status:** done

- [x] Pada finalisasi **Penandatangan** terakhir dokumen `SYS-LAINNYA` yang berkas PDF aktifnya memuat `{{nomor_surat}}`, sistem mengalokasikan **Nomor Surat Resmi** secara atomik atas nama **Unit Akademik Program Studi** milik **Subjek Pemohon** dan menempelkannya pada koordinat `{{nomor_surat}}` di berkas PDF final.
- [x] Pada finalisasi **Penandatangan** terakhir dokumen `SYS-LAINNYA` yang berkas PDF aktifnya tidak memuat `{{nomor_surat}}`, dokumen selesai (`signed`) tanpa mengalokasikan atau menambah nomor urut **Nomor Surat Resmi**.
- [x] Jika **Staff TU** menambahkan atau menghapus `{{nomor_surat}}` melalui perbaikan berkas internal sebelum meneruskan, keputusan alokasi **Nomor Surat Resmi** saat finalisasi mengikuti isi berkas PDF aktif terakhir tersebut.
- [x] Penandatanganan bertahap 2 atau lebih **Penandatangan** (termasuk kombinasi **Dosen** dan **Jabatan Struktural**, serta setelah **Verifikator** bila disisipkan **Staff TU**) menempelkan setiap spesimen tanda tangan presisi pada koordinat `{{ttd_1}}`, `{{ttd_2}}`, dst., dan menempelkan QR hanya apabila `{{qr_verifikasi}}` ada di PDF.
- [x] Dokumen `SYS-LAINNYA` yang selesai, sedang menunggu tanda tangan, maupun mengalami **Penolakan Dokumen** permanen tercatat konsisten di **Buku Besar Arsip** dan dapat diverifikasi melalui layanan **Verifikasi Dokumen** (baik dengan maupun tanpa QR).
- [x] Suite pengujian integrasi *end-to-end* terhadap PostgreSQL dan mesin PDF nyata memverifikasi seluruh alur di atas (multi-penandatangan dengan `{{nomor_surat}}`, multi-penandatangan tanpa `{{nomor_surat}}`, penambahan/penghapusan `{{nomor_surat}}` lewat perbaikan **Staff TU**, sifat opsional `{{qr_verifikasi}}`, **Buku Besar Arsip**, serta **Penolakan Dokumen** permanen).
