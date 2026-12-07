# 04: Peran `Dosen` Generik, Slot `{{ttd_1}}`/`{{ttd_2}}`, & Validasi 1-ke-1 pada Master Jenis Dokumen, Template Surat, dan Detail Template Mahasiswa

**What to build:** Memampukan **Staff TU** menyusun **Rute Persetujuan Default** pada pembuatan dan pengeditan **Jenis Dokumen** dengan opsi peran fungsional `Dosen` (boleh dipilih lebih dari satu kali), penetapan slot eksplisit `signature_marker` (`{{ttd_1}}`, `{{ttd_2}}`, dst.; atau `{{ttd}}` untuk jalur Langsung ke Dosen) per langkah `Tanda Tangan`, validasi ketat 1-ke-1 terhadap berkas `.docx`, pembaruan panduan **Template Surat**, serta tampilan pasangan `token + role_label` pada halaman **Detail Template Dokumen** bagi **Mahasiswa**.

**Blocked by:** 01: Ekspansi Skema `signature_marker`, Engine PDF (`{{ttd}}` & `{{ttd_*}}`), dan Penandatanganan Berbasis Slot

**Status:** ready-for-agent

- [ ] Dropdown peran pada *route builder* pembuatan dan pengeditan **Jenis Dokumen** menyediakan opsi `Dosen` di samping seluruh jabatan struktural aktif.
- [ ] Validasi jabatan ganda (baik di antarmuka klien maupun sisi server controller **Jenis Dokumen**) mengizinkan penambahan lebih dari satu langkah `Dosen` dalam satu **Rute Persetujuan Default** (sebagai **Verifikator** maupun **Penandatangan**), sambil tetap menolak duplikasi jabatan struktural tunggal (seperti dua `Kaprodi` atau dua `Kajur`).
- [ ] Setiap langkah bertipe `Tanda Tangan` pada *route builder* otomatis memperoleh slot penanda berurutan (`{{ttd_1}}`, `{{ttd_2}}`, dst.) dengan melewatkan langkah `Periksa` **Staff TU** dan `Verifikasi (ACC)`, menampilkan kontrol pemilih slot yang dapat ditukar antar langkah `Tanda Tangan`, dan menyimpan `signature_marker` tersebut ke `approval_routes` (`NULL` untuk langkah non-tanda-tangan).
- [ ] Ketika **Staff TU** memilih alur Langsung ke Dosen (`review_scope = 'dosen'`), kotak alur terkunci secara otomatis mengikat slot `{{ttd}}`.
- [ ] Pengunggahan berkas `.docx` pada pembuatan/pengeditan **Jenis Dokumen** memindai penanda tanda tangan di dalam berkas dan memblokir penyimpanan (klien & server) apabila himpunan penanda tanda tangan pada `.docx` tidak cocok 1-ke-1 dengan himpunan `signature_marker` langkah `Tanda Tangan` pada **Rute Persetujuan Default**—baik saat slot kurang, terdapat slot yatim yang tidak terpakai, maupun masih memakai penanda berbasis jabatan lama seperti `{{ttd_kajur}}`.
- [ ] Contoh penanda dan panduan teks pada halaman **Jenis Dokumen** dan **Template Surat** diperbarui menggunakan `{{ttd_1}}`, `{{ttd_2}}`, dan `{{ttd}}` (tanpa contoh `{{ttd_kajur}}`).
- [ ] Halaman **Detail Template Dokumen** bagi **Mahasiswa** dan resolusi aturan pengeditannya memetakan setiap `signature_marker` langkah `Tanda Tangan` dengan `role_label` langkah tersebut sehingga chip **Penanda Sistem** tampil jelas dan informatif (misalnya `{{ttd_1}}` `Kaprodi`, `{{ttd_2}}` `Kajur`, atau `{{ttd}}` `Dosen`).
- [ ] Pengujian terisolasi dan pengujian kontrak tampilan memverifikasi seluruh skenario simpan/tolak `.docx`, multi-langkah `Dosen`, penukaran slot `signature_marker`, serta tampilan chip `token + role_label` pada **Detail Template Dokumen** **Mahasiswa**.
