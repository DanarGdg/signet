# 03: Pembenahan Ajukan Dokumen, Pengajuan Saya, & Pengajuan Massal

**What to build:** **Ajukan Dokumen** memindai penanda PDF secara nyata dan menggunakan unit yang tepat untuk `unit_internal`, **Pengajuan Saya** memiliki kontrol detail PDF/status/tanggal yang bebas crash dan akurat, serta **Pengajuan Massal** menangani galat unggahan, batas ukuran PHP, duplikasi batch, dan responsivitas tabel dengan rapi.

**Blocked by:** 01: Konsistensi CSS Global, Alert Error, Skrip Layout, & Terminologi GLOSSARY

**Status:** ready-for-agent

- [ ] Pada **Ajukan Dokumen**:
  - Pemindaian penanda sistem saat unggah PDF memanggil validasi/scan penanda PDF nyata (bukan pesan hijau fiktif) dan nama tag penanda jabatan dibentuk sesuai konvensi baku (seperti `{{ttd_kajur}}` / `{{ttd_kaprodi}}`).
  - Pengajuan berpemohon `unit_internal` ("Surat internal jurusan") oleh **Staff TU Program Studi** disimpan dengan `applicant_academic_unit_id = jurusan_id` sehingga alokasi **Nomor Surat Resmi** mengikuti unit Jurusan.
  - Teks ringkasan alur membedakan jumlah langkah `ACC` vs `Penandatangan`, badge `"Lampiran dari Permintaan"` dan ukuran berkas diperbarui saat berkas diganti (tanpa fallback `'198 KB'`), grup radio `Atas Nama` memiliki atribut `name`, `maxlength` Perihal diselaraskan menjadi `255`, `querySelector` template meng-escape nilai input, duplikasi log audit saat submit dihilangkan, dan berkas unggahan dibersihkan (beserta preservasi `old_input`) jika penyimpanan DB gagal.
- [ ] Pada **Pengajuan Saya**:
  - Toolbar pratinjau PDF detail mendukung zoom fungsional (atau menonaktifkan tombol zoom dengan tampilan rapi yang konsisten), tombol mobile memakai class `.spd-btn--outline` yang valid, kunci `'signed'` dipopulasikan agar chip *Ditandatangani* tampil pada langkah yang sudah disahkan, dan `.flow-chain` di `.revision-card` diberi gulir horizontal atau wrapping aman agar tidak terpotong di mobile.
  - Deteksi badge **Pengajuan Massal** memakai penanda eksplisit (bukan sekadar substring em-dash `' — '` di judul) dan ikut tampil di tab *Perlu Revisi*; status `draft` dan `waiting_signature` di tab *Dalam Proses* dipetakan akurat; tautan **Verifikasi** pada tab *Selesai* dan detail menyertakan `?code=...`.
  - Seluruh pemformatan tanggal di `PengajuanSayaController` dan `StaffSubmission` menjaga `strtotime(...) !== false` agar aman dari `TypeError` di `strict_types=1` saat nilai NULL/kosong, halaman detail menampilkan nama bulan bahasa Indonesia, kurung kosong `()` disembunyikan jika NIM kosong, dan dead code dibersihkan.
- [ ] Pada **Pengajuan Massal**:
  - Saat unggah XHR gagal, `renderAll()` dipanggil agar status gagal langsung terlihat; payload melebihi `post_max_size` ditangani dengan pesan ukuran yang jelas (bukan error CSRF palsu); dan tombol *"Pilih pemohon"* tidak mengizinkan berkas yang sudah gagal validasi klien dikirim ke `/staff/batch/validate`.
  - Controller dan `StaffSubmission::staffContext()` memverifikasi ulang `is_active = 1` dan `role = 'staff_tu'` di basis data; validasi alur mewajibkan minimal 1 langkah `sign` (*Tanda Tangan*) dan mencegah duplikasi berkas atau NIM ganda untuk **Jenis Dokumen** yang sama dalam satu batch.
  - Tabel `.batch-table-container` mendukung `overflow-x: auto` di desktop 1025px–1366px, tombol `Up`/`Down` menggunakan ikon atau ukuran muat tanpa overflow, `.batch-step-validation.invalid` diberi gaya visual error, dropdown pejabat Step 1 menampilkan nama unit, refresh (F5) pada `/staff/batch/result` tidak langsung menghapus hasil, blok dead code `excluded_documents` & `cursor: grab` palsu dibersihkan, rollback menghapus folder kosong (`rmdir`), dan kapitalisasi pesan error dirapikan.
- [ ] Pengujian otomatis memverifikasi pemindaian penanda PDF, penomoran `unit_internal`, pengaman `strtotime(null)`, validasi duplikasi/penandatangan batch, serta kebersihan rollback.
