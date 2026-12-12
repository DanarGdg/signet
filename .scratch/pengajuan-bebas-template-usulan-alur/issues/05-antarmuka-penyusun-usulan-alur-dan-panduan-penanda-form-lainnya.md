# 05: Antarmuka Penyusun Usulan Alur & Panduan Penanda Real-Time di Form `Lainnya`

**What to build:** Mengganti pemilih tunggal dosen pada formulir pengajuan `Lainnya` **Mahasiswa** dengan antarmuka penyusun **Usulan Alur** yang sederhana dan interaktif: **Mahasiswa** dapat memilih 1 hingga 5 **Penandatangan** (dikelompokkan antara **Jabatan Struktural** aktif beserta nama pejabatnya dan **Dosen**), menambah/menghapus/mengubah urutan baris, melihat panduan pemetaan penanda `{{ttd_1}}..{{ttd_n}}` serta status deteksi `{{nomor_surat}}` secara real-time, dan memantau pratinjau alur di panel samping yang selalu diawali langkah pemeriksaan **Staff TU Program Studi**.

**Blocked by:** 03: Opsi Penerima Unit & Validasi Aturan Usulan Alur Mahasiswa, 04: Endpoint Validasi Unggah & Simpan Pengajuan `Lainnya` ke Antrean Staff TU

**Status:** done

- [x] Saat **Mahasiswa** memilih `Lainnya`, formulir menampilkan penyusun daftar **Usulan Alur** yang diawali 1 baris **Penandatangan** dan tombol tambah penerima hingga maksimal 5 baris (tanpa opsi **Verifikator**/`ACC`), dengan tombol hapus yang hanya aktif saat jumlah baris > 1 serta kontrol pengubah urutan (naik/turun atau drag-and-drop).
- [x] Pemilih penerima di setiap baris menampilkan opsi **Jabatan Struktural** aktif prodi sendiri & jurusan induk beserta nama pejabatnya dan opsi **Dosen** aktif jurusan induk, serta memberi umpan balik/mencegah pemilihan duplikat jabatan maupun personil yang sama.
- [x] Panduan **Penanda Sistem** di atas area unggah PDF selalu diperbarui secara real-time mengikuti daftar dan urutan **Usulan Alur** (menampilkan pemetaan `{{ttd_1}}` → penerima 1, `{{ttd_2}}` → penerima 2, dst., serta informasi bahwa `{{nomor_surat}}` dan `{{qr_verifikasi}}` bersifat opsional), dan tidak lagi menyebut `{{ttd}}` tunggal untuk `Lainnya`.
- [x] Panel kanan *Alur dokumen* untuk `Lainnya` selalu menampilkan langkah awal pemeriksaan **Staff TU Program Studi** diikuti daftar **Penandatangan** usulan secara real-time hingga tahap **Selesai**.
- [x] Ketika berkas PDF sudah dipilih lalu **Mahasiswa** menambah, menghapus, atau mengubah urutan **Usulan Alur**, formulir otomatis memicu validasi ulang unggah terhadap endpoint validasi dengan daftar alur terbaru dan menampilkan status kecocokan penanda (termasuk daftar penanda yatim bila gagal) beserta pemberitahuan yang akurat sesuai ADR-0021 bila `{{nomor_surat}}` terdeteksi pada `Lainnya`.
- [x] Apabila pengiriman formulir gagal validasi server, isian **Usulan Alur** sebelumnya (beserta urutan dan pesan errornya) dipulihkan kembali di formulir tanpa mengosongkan daftar penerima.
- [x] Formulir jenis dokumen lain (termasuk jenis **Pengajuan Langsung ke Dosen** bertemplate seperti `ACC-TA` dan surat resmi reguler seperti `SK-AKTIF`) tetap menampilkan perilaku sebelumnya tanpa regresi maupun pemberitahuan kondisional `{{nomor_surat}}` milik `Lainnya`, terverifikasi lewat pengujian render tampilan dan submit formulir.

## Comments

### Code Review Revision Required (2026-12-12)
1. **[Standards & Spec — Hard Violation (ADR-0021 §5, GLOSSARY `Nomor Surat Resmi`, Spec US #13)]** Di `public/js/file-upload.js:107`, teks notifikasi tertulis:
   > `'Penanda {{nomor_surat}} terdeteksi — Staff TU dapat mengisikan nomor surat resmi pada dokumen ini.'`
   Ini bertentangan dengan **ADR-0021 §5** dan **GLOSSARY.md**: **Nomor Surat Resmi** dialokasikan **otomatis dan atomik oleh sistem** atas nama Program Studi saat **Penandatangan** terakhir menandatangani, bukan diisi manual oleh Staff TU.
   - **Perbaikan yang diperlukan:** Perbaiki redaksi menjadi akurat, misalnya: `'Penanda {{nomor_surat}} terdeteksi — dokumen akan otomatis menerima Nomor Surat Resmi Program Studi setelah disahkan.'`
2. **[Spec — Scope Creep]** Di `public/js/file-upload.js:104-109`, blok `if (payload.has_nomor_surat)` dirender untuk *semua* jenis dokumen (termasuk template reguler seperti `SK-AKTIF`) dan bahkan saat `state === 'error'`.
   - **Perbaikan yang diperlukan:** Batasi tampilan notifikasi kondisional `{{nomor_surat}}` hanya ketika `documentTypeSelect.value === 'lainnya'` dan `state === 'success'`.
3. **[UX / Robustness]** Di `public/js/file-upload.js:91`, saat `state === 'error'` disebabkan penanda yatim (`payload.orphans` terisi namun `payload.missing` kosong), daftar penanda yatim belum ditampilkan sebagai badge kode seperti `payload.missing`. Gabungkan/tampilkan `payload.orphans` saat `state === 'error'` agar pengguna langsung melihat penanda yatim yang harus dihapus.
4. *(Opsional / Judgement Call)* Duplikasi parsing `proposed_flow` di `app/Views/mahasiswa/submissions/create.php:19-41` dan `SubmissionController.php:489-502` dapat disederhanakan dengan meneruskan `$initialProposedFlow` terstruktur dari controller ke view.
