# Spec: Pengajuan Bebas Template (`Lainnya`) Berbasis Usulan Alur dan Pemeriksaan Staff TU

Status: ready-for-agent

## Problem Statement

Saat ini, opsi **Pengajuan Bebas Template** (`Lainnya`) pada formulir pengajuan **Mahasiswa** terkunci pada jalur **Pengajuan Langsung ke Dosen** untuk 1 **Dosen** tunggal tanpa pemeriksaan **Staff TU**, tanpa dukungan **Jabatan Struktural**, tanpa **Nomor Surat Resmi**, dan di luar **Buku Besar Arsip**.

Dalam praktiknya, **Mahasiswa** memilih `Lainnya` ketika hendak mengajukan surat apa pun yang belum tersedia pada master **Jenis Dokumen**—termasuk surat yang membutuhkan tanda tangan lebih dari satu **Dosen** (misalnya dua dosen pembimbing atau penguji), melibatkan **Jabatan Struktural** (seperti Kaprodi, Sekretaris Jurusan, atau Kajur), maupun surat resmi yang memerlukan **Nomor Surat Resmi**. Keterbatasan saat ini memaksa **Mahasiswa** gagal mengajukan berkas multi-penandatangan di luar katalog template, sementara memindahkan penyusunan alur sepenuhnya ke **Staff TU** tanpa masukan **Mahasiswa** bertabrakan dengan kontrak **Penanda Sistem** 1-ke-1 serta risiko **Penolakan Dokumen** permanen.

## Solution

Memperluas **Pengajuan Bebas Template** (`Lainnya`) bagi **Mahasiswa** agar mampu menampung surat apa pun di luar daftar **Jenis Dokumen** bertemplate resmi melalui mekanisme **Usulan Alur** yang selalu diperiksa oleh **Staff TU Program Studi**:

- **Mahasiswa** menyusun **Usulan Alur** berisi 1 hingga 5 **Penandatangan** secara berurutan dari daftar **Dosen** lingkup jurusan induk dan **Jabatan Struktural** aktif unitnya (Program Studi sendiri dan Jurusan induk), lalu mendapatkan panduan **Penanda Sistem** bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.) secara real-time sebelum mengunggah berkas PDF.
- Sistem langsung memvalidasi kecocokan ketat 1-ke-1 antara daftar **Penandatangan** dan penanda tanda tangan di PDF (menolak penanda kurang maupun penanda yatim) serta mendeteksi keberadaan `{{nomor_surat}}` sejak unggah.
- Setiap pengajuan `Lainnya` selalu masuk ke antrean **Staff TU Program Studi** pemohon sebagai jalur resmi yang tercatat di **Buku Besar Arsip**. **Staff TU** melihat penanda visual jelas bahwa alur merupakan **Usulan Alur** **Mahasiswa**, dapat langsung meneruskannya bila sudah sesuai, atau memodifikasinya secara penuh melalui **Ubah Alur** (termasuk menyisipkan/mengubah tahapan menjadi **Verifikator**).
- Apabila berkas PDF aktif memuat penanda `{{nomor_surat}}` (baik sejak unggahan awal maupun setelah perbaikan internal oleh **Staff TU**), sistem secara kondisional mengalokasikan **Nomor Surat Resmi** atas nama **Program Studi** **Mahasiswa** saat finalisasi tanda tangan terakhir.

## User Stories

1. Sebagai **Mahasiswa**, saya ingin memilih jenis dokumen `Lainnya` untuk mengajukan surat apa pun yang belum ada di katalog **Jenis Dokumen**, agar saya tidak terhambat ketika membutuhkan surat di luar template resmi.
2. Sebagai **Mahasiswa**, saya ingin menyusun **Usulan Alur** berisi minimal 1 dan maksimal 5 **Penandatangan** secara berurutan pada formulir `Lainnya`, agar dokumen yang memerlukan satu maupun beberapa penandatangan dapat diproses dalam satu pengajuan.
3. Sebagai **Mahasiswa**, saya ingin memilih **Dosen** aktif dalam lingkup jurusan induk saya (termasuk dosen dengan **Afiliasi Mengajar** lintas jurusan pada jurusan saya), agar saya dapat menugaskan pembimbing atau penguji yang relevan dengan tepat.
4. Sebagai **Mahasiswa**, saya ingin memilih **Jabatan Struktural** aktif di **Program Studi** saya sendiri dan **Jurusan** induk saya (seperti Kaprodi, Sekretaris Jurusan, atau Kajur) beserta nama pejabatnya, agar saya dapat mengajukan surat yang membutuhkan pengesahan pejabat tanpa salah pilih pejabat prodi lain.
5. Sebagai **Mahasiswa**, saya ingin **Jabatan Struktural** yang sedang kosong (tidak memiliki pejabat aktif) disembunyikan dari daftar pilihan, agar pengajuan saya tidak menggantung pada jabatan tanpa pemegang.
6. Sebagai **Mahasiswa**, saya ingin formulir `Lainnya` tetap sederhana tanpa perlu memahami perbedaan **Verifikator** (`ACC`) dan **Penandatangan**, agar saya cukup berfokus menentukan siapa saja yang menandatangani berkas saya.
7. Sebagai **Mahasiswa**, saya ingin menambah, menghapus, dan mengubah urutan baris **Penandatangan** pada **Usulan Alur**, agar urutan penandatanganan sesuai dengan kebutuhan surat saya.
8. Sebagai **Mahasiswa**, saya ingin sistem mencegah saya memilih **Jabatan Struktural** yang sama dua kali atau personil **Dosen** yang sama dua kali (termasuk ketika seorang **Dosen** dipilih sekaligus lewat nama personal dan **Jabatan Struktural**-nya), agar alur tidak mengandung tahapan ganda yang tidak sah.
9. Sebagai **Mahasiswa**, saya ingin melihat panduan **Penanda Sistem** bernomor (`{{ttd_1}}`, `{{ttd_2}}`, dst.) yang diperbarui otomatis setiap kali saya menambah, menghapus, atau mengubah urutan **Penandatangan**, agar saya tahu persis penanda mana yang harus ditulis untuk masing-masing penandatangan di berkas PDF saya.
10. Sebagai **Mahasiswa**, saya ingin melihat pratinjau panel alur dokumen di sisi formulir yang selalu diawali langkah pemeriksaan **Staff TU Program Studi** diikuti daftar **Penandatangan** usulan saya hingga selesai, agar saya memahami jalur pemrosesan dokumen sejak sebelum mengirim.
11. Sebagai **Mahasiswa**, saya ingin sistem langsung memvalidasi kecocokan ketat 1-ke-1 **Penanda Sistem** saat saya mengunggah PDF (memastikan seluruh `{{ttd_1}}..{{ttd_n}}` ada serta menolak penanda `{{ttd}}` atau `{{ttd_*}}` yatim), agar saya bisa segera memperbaiki berkas sebelum submit dan terhindar dari **Penolakan Dokumen** permanen di tahap berikutnya.
12. Sebagai **Mahasiswa**, saya ingin penanda `{{qr_verifikasi}}` tetap bersifat opsional pada **Pengajuan Bebas Template**, agar saya tetap dapat mengunggah berkas bebas tanpa gagal validasi bila tata letak dokumen tidak menyertakan kotak QR.
13. Sebagai **Mahasiswa**, saya ingin melihat pemberitahuan saat sistem mendeteksi penanda `{{nomor_surat}}` pada PDF yang saya unggah, agar saya tahu dokumen akan menerima **Nomor Surat Resmi** setelah disahkan.
14. Sebagai **Mahasiswa**, saya ingin melihat progres dokumen `Lainnya` yang sudah saya kirim dimulai dari status pemeriksaan **Staff TU** hingga selesai ditandatangani seluruh **Penandatangan**, agar saya dapat memantau perkembangan surat secara transparan.
15. Sebagai **Staff TU Program Studi**, saya ingin seluruh pengajuan `Lainnya` dari **Mahasiswa** di program studi saya masuk secara eksklusif ke antrean pemeriksaan prodi saya (dan tidak muncul ganda di antrean **Staff TU Jurusan** maupun prodi lain), agar tanggung jawab verifikasi tetap jelas dan terisolasi.
16. Sebagai **Staff TU Program Studi**, saya ingin melihat penanda visual yang jelas pada halaman detail pemeriksaan bahwa tahapan persetujuan awal dokumen `Lainnya` berasal dari **Usulan Alur** **Mahasiswa**, agar saya waspada untuk memeriksa kesesuaian urutan dan personilnya sebelum meneruskan.
17. Sebagai **Staff TU Program Studi**, saya ingin dapat langsung menekan **Teruskan** apabila **Usulan Alur** **Mahasiswa** dan penanda PDF sudah tepat tanpa wajib membuka modal **Ubah Alur**, agar pemrosesan pengajuan yang sudah benar berlangsung cepat.
18. Sebagai **Staff TU Program Studi**, saya ingin tetap memiliki kewenangan penuh melalui **Ubah Alur** pada dokumen `Lainnya`—termasuk menyisipkan atau mengubah tahapan menjadi **Verifikator** (`ACC`), mengganti personil, mengubah urutan, menambah atau mengurangi **Penandatangan**, serta menukar pasangan slot penanda—agar alur dokumen selalu patuh pada prosedur institusi.
19. Sebagai **Staff TU Program Studi**, saya ingin tombol *"Kembalikan ke alur default"* disembunyikan pada modal **Ubah Alur** untuk dokumen `Lainnya`, agar antarmuka tidak membingungkan karena dokumen bebas template tidak memiliki **Rute Persetujuan Default**.
20. Sebagai **Staff TU Program Studi**, saya ingin melihat indikator status **Nomor Surat Resmi** kondisional pada halaman detail pemeriksaan (apakah `{{nomor_surat}}` terdeteksi pada berkas PDF aktif saat ini), agar saya dapat memverifikasi kelayakan penomoran sebelum meneruskan dokumen.
21. Sebagai **Staff TU Program Studi**, saya ingin status deteksi `{{nomor_surat}}` otomatis dievaluasi ulang ketika saya mengunggah perbaikan berkas internal selama pemeriksaan awal, agar saya dapat menambahkan atau menghapus kebutuhan **Nomor Surat Resmi** sesuai kelayakan surat.
22. Sebagai **Staff TU Program Studi**, saya ingin sistem tetap memblokir penerusan dokumen apabila penyesuaian alur menyebabkan ketidakcocokan 1-ke-1 dengan slot penanda di PDF, agar tidak ada teks penanda mentah yang bocor ke dokumen final.
23. Sebagai **Staff TU Program Studi**, saya ingin dapat melakukan **Penolakan Dokumen** permanen disertai alasan apabila berkas `Lainnya` tidak layak, seharusnya memakai template resmi di katalog, atau formatnya keliru, agar disiplin tata naskah dinas tetap terjaga.
24. Sebagai **Verifikator** (bila disisipkan oleh **Staff TU**), saya ingin memeriksa dan menyetujui (`ACC`) dokumen `Lainnya` sesuai urutan tanpa perlu slot tanda tangan di PDF, agar verifikasi substansi berjalan mulus sebelum tahap penandatanganan.
25. Sebagai **Penandatangan** (**Dosen** maupun pemegang **Jabatan Struktural**), saya ingin mempratinjau dan membubuhkan **Tanda Tangan Digital** secara berurutan tepat pada koordinat slot `{{ttd_1}}..{{ttd_n}}` milik langkah saya, agar setiap tanda tangan tertempel presisi pada dokumen bebas template.
26. Sebagai **Penandatangan** terakhir, saya ingin sistem secara otomatis mengalokasikan dan menempelkan **Nomor Surat Resmi** atas nama **Program Studi** **Mahasiswa** hanya ketika berkas PDF aktif memuat `{{nomor_surat}}`, agar dokumen resmi bebas template tetap memiliki nomor urut legal instansi tanpa membuang nomor surat untuk berkas non-bernomor.
27. Sebagai **Staff TU** (**Staff TU Program Studi** dan **Staff TU Jurusan**), saya ingin seluruh dokumen `Lainnya` tercatat di **Buku Besar Arsip** beserta nomor surat (bila ada), jejak persetujuan, dan status akhirnya, agar seluruh layanan persuratan bebas template dapat diaudit.
28. Sebagai publik atau pemohon, saya ingin dapat menguji keabsahan dokumen final `Lainnya` pada layanan **Verifikasi Dokumen** baik lewat pindai QR (bila `{{qr_verifikasi}}` disertakan) maupun lewat **Kode Pengajuan** / unggah berkas PDF (pencocokan hash SHA-256), agar keaslian dokumen tetap terjamin.

## Implementation Decisions

- **Cutover Jenis Sistem Tunggal (`SYS-LAINNYA`)**:
  - Mengganti jenis sistem tersembunyi lama (`SYS-LAINNYA-DOSEN` yang ber-`category = 'langsung_dosen'` dan `review_scope = 'dosen'`) dengan jenis sistem tersembunyi tunggal `SYS-LAINNYA` ber-`category = 'pejabat'`, `review_scope = 'prodi'`, `academic_unit_id = NULL`, `requires_letter_number = 0`, dan `is_active = 1`. Tidak diperlukan preservasi data *dummy* untuk kode lama.
  - Menyembunyikan `SYS-LAINNYA` dari katalog **Jenis Dokumen** publik/kelolaan sambil tetap menyediakannya secara idempoten melalui modul model **Jenis Dokumen** untuk rute pengajuan `Lainnya`.
  - Mempertahankan jalur **Pengajuan Langsung ke Dosen** (`langsung_dosen`, penanda tunggal `{{ttd}}`) secara utuh khusus bagi **Jenis Dokumen** bertemplate resmi yang dikonfigurasi ber-`review_scope = 'dosen'`.

- **Skema & Penanda Deteksi Nomor Surat Kondisional**:
  - Menambahkan penanda status kebutuhan **Nomor Surat Resmi** tingkat dokumen (per-dokumen) yang merekam hasil deteksi penanda `{{nomor_surat}}` pada berkas PDF aktif untuk dokumen `SYS-LAINNYA`, atau menurunkannya secara konsisten saat unggah awal dan setiap perbaikan internal berkas oleh **Staff TU** sehingga tampilan detail pemeriksaan **Staff TU** dan proses finalisasi di mesin alur dokumen selalu merujuk pada status berkas PDF aktif terbaru.
  - Pada finalisasi **Penandatangan** terakhir di mesin alur dokumen, alokasi **Nomor Surat Resmi** dipicu apabila `document_types.requires_letter_number = 1` **atau** (untuk `SYS-LAINNYA`) berkas PDF aktif terdeteksi memuat `{{nomor_surat}}`. Unit penerbit **Nomor Surat Resmi** untuk `SYS-LAINNYA` ditetapkan ke **Unit Akademik** tingkat **Program Studi** milik **Subjek Pemohon**.

- **Kontrak Input & Validasi Usulan Alur pada Pengajuan Mahasiswa**:
  - Memperluas modul pengajuan **Mahasiswa** agar pada `type=lainnya` mengirimkan daftar opsi penerima yang terdiri dari:
    1. Seluruh **Dosen** aktif dalam lingkup **Unit Akademik** jurusan induk **Mahasiswa** (termasuk **Afiliasi Mengajar** sesuai ADR-0017).
    2. Seluruh **Jabatan Struktural** aktif pada **Program Studi** **Mahasiswa** sendiri dan **Jurusan** induknya yang saat ini memiliki pemegang jabatan aktif (menyertakan nama jabatan, nama pejabat, dan ID pengguna pemegang jabatan agar validasi duplikasi lintas-personil dapat berjalan deterministik).
  - Kontrak payload **Usulan Alur** pada endpoint validasi unggah dan simpan pengajuan membawa array terurut entri penerima (tipe penerima: `dosen` atau `structural`, identifier jabatan/pengguna). Server secara otoritatif memvalidasi:
    - Jumlah langkah antara 1 sampai 5, seluruhnya dipetakan sebagai `action_type = 'sign'` dan `role_type = 'penandatangan'`.
    - Setiap penerima sah berada dalam lingkup unit **Mahasiswa** dan aktif; jabatan struktural kosong ditolak.
    - Tidak ada duplikasi **Jabatan Struktural** dan tidak ada duplikasi `approver_user_id` (termasuk ketika personil **Dosen** sama dengan pemegang **Jabatan Struktural** yang turut dipilih).
    - Slot `signature_marker` ditetapkan berurutan `{{ttd_1}}` hingga `{{ttd_n}}` mengikuti urutan array usulan.

- **Validasi Penanda Sistem Ketat 1-ke-1 Saat Unggah**:
  - Memperluas utilitas pemindaian penanda PDF agar mendukung mode kecocokan ketat 1-ke-1 untuk slot tanda tangan: selain memeriksa penanda wajib yang hilang (`missing`), mode ketat juga mendeteksi dan menolak setiap penanda tanda tangan yatim (`{{ttd}}` maupun `{{ttd_*}}` di luar himpunan `{{ttd_1}}..{{ttd_n}}` yang diharapkan).
  - Endpoint validasi unggah AJAX maupun handler simpan pengajuan untuk `Lainnya` menerima jumlah/daftar **Usulan Alur** aktif, menghitung penanda wajib `{{ttd_1}}..{{ttd_n}}`, menegakkan validasi ketat 1-ke-1, membiarkan `{{qr_verifikasi}}` tetap opsional, dan mengembalikan status deteksi `{{nomor_surat}}` untuk ditampilkan sebagai umpan balik ke **Mahasiswa**.
  - Saat disimpan melalui mesin alur dokumen, dokumen `SYS-LAINNYA` dibuat dengan `route_type = 'pejabat'`, `status = 'checking_staff'`, langkah `step_order = 0` untuk **Staff TU**, diikuti langkah `1..n` dari **Usulan Alur** lengkap dengan `signature_marker` eksplisit.

- **Antarmuka Formulir Pengajuan Mahasiswa (`Lainnya`)**:
  - Mengganti pilihan tunggal *Dosen Tujuan* (khusus saat `type=lainnya`) dengan komponen penyusun daftar **Usulan Alur** berurutan (tambah penerima hingga maks 5, hapus baris selama tersisa ≥1, kontrol geser naik/turun atau drag-and-drop, pemilih penerima yang mengelompokkan **Jabatan Struktural** aktif dan **Dosen**).
  - Menyinkronkan secara real-time: (a) daftar panduan penanda di atas area unggah (`{{ttd_1}}` → Penerima 1, `{{ttd_2}}` → Penerima 2, dst. + keterangan opsional `{{nomor_surat}}` dan `{{qr_verifikasi}}`), (b) panel kanan *Alur dokumen* (`Diperiksa TU` → `Penandatangan 1..N` → `Selesai`), serta (c) validasi ulang otomatis apabila berkas PDF sudah dipilih lalu **Usulan Alur** diubah.

- **Antrean Pemeriksaan & Ubah Alur Staff TU**:
  - Karena `SYS-LAINNYA` memiliki `review_scope = 'prodi'` dan `academic_unit_id = NULL`, isolasi antrean ketat (ADR-0018) secara alami mengarahkan seluruh dokumen `Lainnya` **Mahasiswa** secara eksklusif ke **Staff TU Program Studi** pemohon tanpa memunculkannya di antrean **Staff TU Jurusan** maupun prodi lain, serta otomatis memasukkannya ke **Buku Besar Arsip**.
  - Pada halaman detail pemeriksaan antrean **Staff TU**, tambahkan banner/penanda eksplisit untuk dokumen `SYS-LAINNYA` bahwa tahapan awal berasal dari **Usulan Alur** **Mahasiswa** beserta indikator status **Nomor Surat Resmi** kondisional (`{{nomor_surat}}` terdeteksi / tidak terdeteksi pada berkas PDF aktif).
  - Pada modal **Ubah Alur**, sembunyikan tombol *"Kembalikan ke alur default"* ketika dokumen bertipe `SYS-LAINNYA`. Seluruh kapabilitas **Ubah Alur** (menambah/mengubah langkah menjadi **Verifikator**, mengubah urutan/personil, menukar slot `signature_marker`, validasi 1-ke-1 sebelum **Teruskan**) tetap berfungsi penuh.
  - Pada aksi **Unggah Perbaikan** oleh **Staff TU**, lakukan pemindaian ulang berkas PDF baru sehingga status deteksi `{{nomor_surat}}` dan kecocokan slot tanda tangan selalu akurat sebelum diteruskan.

- **Penyelarasan Dokumentasi & Seeder**:
  - Memperbarui skrip seeder master dan pengujian agar menyediakan `SYS-LAINNYA` menggantikan `SYS-LAINNYA-DOSEN`, sejalan dengan **ADR-0021** dan **GLOSSARY.md**.

## Testing Decisions

- **Prinsip Pengujian**: Pengujian hanya memverifikasi perilaku eksternal dan kontrak domain (respons HTTP/JSON, tampilan antarmuka yang dirender, mutasi status dokumen dan tahapan di PostgreSQL, hasil pemindaian dan penempelan PDF fisik, alokasi **Nomor Surat Resmi**, serta keterlihatan antrean dan **Buku Besar Arsip**), tanpa mengunci detail implementasi internal.
- **Seam Pengujian Tunggal (Highest Existing Seam)**:
  - Menggunakan satu seam integrasi *end-to-end* berbasis proses PHP terisolasi (`IsolatedPhpRunner`) terhadap basis data PostgreSQL nyata (`TestDbCleanup`) dan mesin pemindai/penempel PDF nyata, yang dijalankan lewat runner pengujian unit utama proyek:
    1. **Boundary Pengajuan Mahasiswa**: verifikasi tampilan form `Lainnya` (opsi **Dosen** jurusan induk + **Jabatan Struktural** aktif prodi sendiri & jurusan induk; jabatan kosong tidak muncul; panduan `{{ttd_1}}`), validasi unggah (tolak penanda kurang, tolak `{{ttd}}`/`{{ttd_*}}` yatim, terima `{{ttd_1}}..{{ttd_n}}` dengan/tanpa `{{qr_verifikasi}}`, kembalikan status deteksi `{{nomor_surat}}`), serta simpan pengajuan (batas 1–5 penandatangan, tolak duplikasi jabatan & lintas-personil, persistensi `checking_staff`, `route_type = 'pejabat'`, `signature_marker` bernomor, dan isolasi eksklusif antrean **Staff TU Program Studi**).
    2. **Boundary Pemeriksaan Staff TU**: verifikasi banner **Usulan Alur** & indikator **Nomor Surat Resmi** kondisional pada halaman detail, penyembunyian tombol *"Kembalikan ke alur default"* pada modal **Ubah Alur**, penerusan langsung bila valid, **Ubah Alur** termasuk penyisipan **Verifikator** (`ACC`), serta re-evaluasi deteksi `{{nomor_surat}}` setelah **Unggah Perbaikan**.
    3. **Boundary Persetujuan, Finalisasi & Arsip**: verifikasi alur multi-penandatangan hingga selesai pada koordinat `{{ttd_1}}..{{ttd_n}}`, verifikasi alokasi **Nomor Surat Resmi** atas nama **Program Studi** **Mahasiswa** ketika `{{nomor_surat}}` ada pada PDF final (dan tidak mengalokasikan nomor surat ketika tidak ada), verifikasi **Buku Besar Arsip**, serta verifikasi **Penolakan Dokumen** permanen.
- **Prior Art & Penyelarasan Regresi**:
  - Mengikuti pola pengujian yang sudah ada pada suite `DirectDosenTtdCutoverTest`, `MahasiswaSubmissionCreateViewTest`, `Issue07OfficialSubmissionNumberedMarkersAndDosenTest`, dan `JtikTemplateVisibilityAndWorkflowE2ETest`.
  - Menyesuaikan suite regresi eksisting (khususnya `DirectDosenTtdCutoverTest` dan pengujian yang sebelumnya merujuk `SYS-LAINNYA-DOSEN`) agar tetap memverifikasi jalur `langsung_dosen` bertemplate (`{{ttd}}`, seperti `ACC-TA`), sementara cakupan `Lainnya` (`SYS-LAINNYA`) diuji penuh pada suite baru, lalu menjalankan seluruh rangkaian pengujian untuk memastikan nol regresi.

## Out of Scope

- Perubahan pada formulir pengajuan atas nama milik **Staff TU** maupun pengajuan massal (*batch submission*).
- Penambahan opsi langkah **Verifikator** (`ACC`) di formulir pengajuan **Mahasiswa** (wewenang penyisipan/pengubahan ke **Verifikator** tetap eksklusif pada **Staff TU** melalui **Ubah Alur**).
- Preservasi atau migrasi data *dummy* historis bertipe `SYS-LAINNYA-DOSEN`.
- Perubahan pada jalur **Pengajuan Langsung ke Dosen** untuk **Jenis Dokumen** bertemplate resmi (seperti `ACC-TA`) maupun **Tanda Tangan Mandiri**.
- Pembuatan antarmuka visual drag-and-drop koordinat tanda tangan di atas kanvas PDF (penempatan tanda tangan tetap berbasis **Penanda Sistem** teks `{{ttd_1}}`, `{{ttd_2}}`, dst.).
- Penyimpanan snapshot terpisah **Usulan Alur** awal untuk fitur reset alur di modal **Ubah Alur** **Staff TU**.

## Further Notes

- Keputusan arsitektur yang mendasari spesifikasi ini telah dicatat pada **ADR-0021** (*Pengajuan Bebas Template Berbasis Usulan Alur dan Pemeriksaan Staff TU*), yang memperbarui sebagian **ADR-0013** dan **ADR-0016**, serta tetap mematuhi **ADR-0017** (cakupan **Afiliasi Mengajar** jurusan induk), **ADR-0018** (isolasi ketat antrean **Staff TU**), dan **ADR-0020** (**Penolakan Dokumen** permanen).
- Istilah domain **Pengajuan Bebas Template** dan **Usulan Alur** telah diselaraskan pada **GLOSSARY.md**.
- Apabila di masa mendatang **Staff TU** menemukan suatu pola surat `Lainnya` diajukan berulang kali, **Staff TU Jurusan** tetap dianjurkan mengangkatnya menjadi master **Jenis Dokumen** resmi bertemplate agar kualitas tata naskah dan otomasi template lebih terjaga.
