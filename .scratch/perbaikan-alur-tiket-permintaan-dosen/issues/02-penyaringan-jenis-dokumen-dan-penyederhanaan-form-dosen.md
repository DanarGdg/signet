# 02: Penyaringan `Jenis Dokumen` & Penyederhanaan Formulir Buat Tiket Dosen

**What to build:** Menyederhanakan formulir buat **Tiket Permintaan Dosen** milik **Dosen** agar hanya menawarkan **Jenis Dokumen** berkategori `pejabat` yang relevan dengan cakupan **Unit Akademik** terkait (ditambah opsi `Lainnya (Tulis Sendiri)`), menghilangkan isian yang tidak diperlukan (*Tanggal Kegiatan* dan *Usulan Penandatangan*), memperjelas label **Ditujukan Kepada** sebagai isian opsional, serta memastikan batas minimal tanggal **Dibutuhkan Paling Lambat** ditegakkan sejak di browser hingga server.

**Blocked by:** None (can start immediately)

**Status:** done

- [x] Dropdown **Jenis Dokumen** pada formulir buat **Tiket Permintaan Dosen** hanya menampilkan **Jenis Dokumen** aktif berkategori `pejabat` dalam cakupan **Unit Akademik** jurusan/prodi yang relevan (mengecualikan kode sistem tersembunyi, kategori `langsung_dosen`, kategori `tanda_tangan_mandiri`, dan **Jenis Dokumen** milik jurusan lain), diikuti opsi `Lainnya (Tulis Sendiri)` di bagian akhir.
- [x] Pada **Dosen** dengan **Afiliasi Mengajar** lintas jurusan (ADR-0017), pergantian pilihan jurusan tujuan pada formulir menyelaraskan daftar **Jenis Dokumen** sesuai cakupan jurusan yang dipilih; pada saat simpan di server, `document_type_id` divalidasi ulang agar menolak jenis non-`pejabat`, tidak aktif, atau di luar cakupan unit tujuan (kecuali `lainnya` yang dipetakan ke kode sistem `SYS-LAINNYA` dengan `nama_surat_kustom` wajib diisi).
- [x] Field *Tanggal Kegiatan* dan field *Usulan Penandatangan* dihapus sepenuhnya dari antarmuka formulir buat **Tiket Permintaan Dosen**; saat tiket baru disimpan, kolom `activity_date` dan `signer_role` tersimpan sebagai `NULL` (tetap kompatibel dengan tiket lama yang sudah memiliki data pada kedua kolom tersebut).
- [x] Label *Tujuan Surat* diubah menjadi **Ditujukan Kepada** dengan penanda opsional (tanpa tanda wajib `*` dan tanpa atribut `required` di HTML), dan server menerima nilai kosong (`NULL`) sambil tetap membatasi panjang maksimal 255 karakter bila diisi; field **Perihal / Keperluan** tetap wajib diisi.
- [x] Field **Dibutuhkan Paling Lambat** memiliki atribut `min` bernilai tanggal hari ini di antarmuka formulir dan tetap menolak tanggal sebelum hari ini di server.
- [x] Alur *Ajukan Ulang* (`?reapply={id}`) tetap berfungsi rapi dengan struktur formulir baru (mengisi ulang jenis surat/nama kustom, **Ditujukan Kepada**, **Perihal / Keperluan**, unit tujuan, catatan, dan **Dibutuhkan Paling Lambat** bila masih `>= hari ini`) tanpa error akibat hilangnya *Tanggal Kegiatan* atau *Usulan Penandatangan*.
- [x] Format `directed_to` tingkat jurusan pada formulir buat tiket **Dosen** (PHP & JS) tidak lagi menghasilkan pengulangan kata `"Jurusan Jurusan"` ketika nama jurusan sudah diawali `"Jurusan"`.
- [x] Parameter mati `$signerRole` pada validasi unit di controller dihapus dan pesan error unggah lampiran menggunakan istilah domain **Tiket Permintaan Dosen** (bukan `"permintaan surat"`).
- [x] Pengujian integrasi melalui boundary controller **Dosen** memverifikasi perbaikan revisi di atas via `php bin/run-single-test.php` pada test form buat tiket **Dosen** terkait.

## Comments

- **[Code Review — Standards & Spec]**:
  1. *(Spec Bug — Non-AJAX `old_input`)* `MintaSuratController::create()` memanggil `Session::remove('old_input')` sebelum `$this->render(...)`, sedangkan `create.php` memanggil helper `old(...)` yang membaca `Session::get('old_input')`, sehingga input lama hilang saat redirect validasi non-AJAX.
  2. *(Spec Bug — `?reapply` legacy/nonaktif)* Pada `create.php`, jika `$reapply` merujuk ke jenis dokumen nonaktif atau non-`pejabat` (`langsung_dosen`/`tanda_tangan_mandiri`), `$prefillDocTypeId` tetap berisi ID lama yang tidak ada di `$documentTypes`, sehingga browser otomatis memilih opsi aktif pertama alih-alih placeholder `Pilih jenis surat...`.
  3. *(Spec Bug — Validasi tanggal permisif)* `MintaSuratController::store()` memakai `strtotime($neededBy)` sehingga string kalender tidak valid seperti `'2026-02-31'` diam-diam bergeser menjadi `'2026-03-03'`.
  4. *(Partial Spec & Standards Duplication)* `DocumentType::getActivePejabatTypesForJurusan()` dan `findActivePejabatTypeForUnit()` menduplikasi query cakupan unit dan `MintaSuratController::create()` belum menangani fallback prodi tanpa `parent_id` (`$activeJurusanId <= 0`).
- **[Resolved & Re-Verified]**: Seluruh temuan telah diperbaiki (`Session::remove('old_input')` dipindah setelah `render()`, `Session::set` untuk `validation_errors`/`old_input`, validasi tanggal ketat `DateTimeImmutable::createFromFormat('Y-m-d')`, fallback `$prefillDocTypeId` non-tersedia ke placeholder kosong, dan penyatuan `pejabatUnitScopeSql()` di `DocumentType` plus fallback prodi tanpa `parent_id`). Re-review Standards & Spec: **PASS**; `DosenMintaSuratFormSimplificationAndFilterTest` (5/5 PASS) serta `DosenMintaSuratDynamicUnitHandlerTest`, `DosenMintaSuratResponsiveTest`, dan `MultiJurusanPermintaanDosenIsolationTest` hijau.

### Code Review Revision Required (2026-12-12)
- **[Spec — Implemented Wrong]** Di `app/Views/dosen/minta-surat/create.php` (baris ~85 dan ~788), penyusunan `$jurusanDirectedTarget` (PHP) dan JS `onJurusanAffiliationChange()` menggabungkan `'Admin Jurusan ' . $jurusanName`, padahal nama jurusan di seeder sudah diawali `"Jurusan"` (mis. `Jurusan Teknik Informatika dan Komputer`), sehingga menghasilkan & menyimpan `"Admin Jurusan Jurusan Teknik Informatika dan Komputer"`.
  - **Perbaikan:** Hilangkan awalan `"Jurusan "` yang dobel (pakai `strip_unit_prefix()` di PHP dan strip prefix yang sama di JS) sehingga tampil/tersimpan sebagai `"Admin Jurusan Teknik Informatika dan Komputer"`. Pastikan validasi `directed_to` di `MintaSuratController` tetap menerima format tersebut.
- **[Standards — Speculative Generality & Glossary]**
  1. Di `app/Controllers/Dosen/MintaSuratController.php`, hapus parameter mati `?string $signerRole = null` dan blok validasinya dari `validateDirectedToAndSigner()` (rename/sederhanakan menjadi validasi unit tujuan saja karena `signer_role` sudah dihapus dan `store()` selalu mengirim `null`).
  2. Di `app/Controllers/Dosen/MintaSuratController.php` (`store()`), ganti teks `'Gagal menyimpan lampiran permintaan surat.'` menjadi `'Gagal menyimpan lampiran Tiket Permintaan Dosen.'` agar mematuhi `GLOSSARY.md`.
- **Verifikasi terfokus:** Jalankan `php bin/run-single-test.php` hanya pada `DosenMintaSuratFormSimplificationAndFilterTest.php`, `DosenMintaSuratDynamicUnitHandlerTest.php`, dan `MultiJurusanPermintaanDosenIsolationTest.php`.
- **[Resolved (2026-12-12)]:**
  - `create.php` kini menggunakan `strip_unit_prefix($jurusanName)` (PHP) dan `stripUnitPrefix(group.name)` (JS) sehingga format `directed_to` menjadi `"Admin Jurusan Teknik Informatika dan Komputer"` tanpa pengulangan `"Jurusan Jurusan"`. `MintaSuratController::matchesUnitTarget()` juga disesuaikan untuk mencocokkan `strip_unit_prefix($name)`.
  - `MintaSuratController::validateDirectedToAndSigner()` disederhanakan menjadi `validateDirectedToUnit(?array $userProfile, string $directedTo, ?int $targetAcademicUnitId = null)` tanpa parameter mati `$signerRole`.
  - Pesan fallback penyimpanan lampiran di `MintaSuratController::store()` diubah menjadi `'Gagal menyimpan lampiran Tiket Permintaan Dosen. Silakan coba lagi.'`.
  - Seluruh test terfokus (`DosenMintaSuratFormSimplificationAndFilterTest`, `DosenMintaSuratDynamicUnitHandlerTest`, `MultiJurusanPermintaanDosenIsolationTest`, dan `DosenMintaSuratAttachmentAndNotificationTest`) lulus 100%.
