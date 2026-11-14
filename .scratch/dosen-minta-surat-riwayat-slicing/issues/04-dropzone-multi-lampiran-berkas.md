# 04: Komponen Dropzone Multi-Lampiran Berkas & Handling Upload

**What to build:**
Membangun komponen area unggah berkas (*Dropzone File Upload*) interaktif di dalam formulir permohonan surat dosen (`/dosen/minta-surat/create`) sesuai desain Figma `#524:1582`. Mendukung penarikan berkas (*drag and drop*), pemilihan multi-berkas (PDF, DOCX, XLSX hingga 5 berkas, maksimal 10MB per berkas), daftar pratinjau berkas terunggah dengan tombol hapus, serta penyiapan data berkas untuk disimpan ke tabel `lampiran_permintaan_dosen`.

**Blocked by:**
03: Form Pembuatan Permintaan Surat (Input Fields, Unit Admin, & Sticky Action Bar)

**Status:** ready-for-agent

## Context & User Value
Pembuatan surat dinas hampir selalu membutuhkan lampiran acuan dari dosen pemohon (seperti surat undangan dari mitra SMK/industri, kerangka acuan kerja, atau daftar nama mahasiswa/peserta dalam format Excel). Komponen dropzone ini memastikan dosen dapat melampirkan berkas dengan mudah sebelum form dikirimkan, serta memberikan umpan balik visual langsung mengenai ukuran dan tipe berkas yang valid.

## Detailed Scope & UI Specifications
1. **Area Visual Dropzone (Figma `#524:1582`)**:
   - Dimensi tinggi `189px`, lebar penuh kolom kiri form.
   - Background: Biru sangat muda `#F5FAFC`.
   - Border: Putus-putus (`2px dashed #9DD3E3`), sudut rounded `12px`.
   - Status Drag-Over: Background berubah menjadi `#EBF5F8` dengan border solid `#0C7D9E`.
   - Ikon Unggah: Ilustrasi awan/dokumen biru `#0C7D9E`.
   - Teks Intruksi: *"Tarik & lepas berkas PDF di sini, atau **Pilih Berkas**"* (kata *Pilih Berkas* digarisbawahi dengan warna `#0C7D9E` dan memicu dialog file picker).
   - Teks Batasan: *"PDF, Word, atau Excel, maksimal 10 MB per berkas, hingga 5 berkas."* (`#5B6B82`, 12px).
2. **Daftar Berkas Terpilih (*Attached Files Preview List*, Figma `#524:1591`)**:
   - Ketika dosen memilih berkas, tampilkan daftar item di bawah area dropzone:
     - Item Format PDF: Kotak ikon latar merah `#FEE2E2` dengan teks merah `#DC2626` (Figma `#524:1593`).
     - Item Format Excel/Word: Kotak ikon latar hijau `#ECFDF5` dengan teks hijau `#059669` (Figma `#524:1605`).
     - Nama Berkas: Font DM Sans tebal 14px warna `#0B1F3A` (misal: `Surat_Pengantar_Magang_Aulia.pdf`).
     - Ukuran Berkas: Teks abu-abu (misal: `2.4 MB`).
     - Tombol Hapus: Ikon tempat sampah / silang merah di sebelah kanan untuk membatalkan berkas sebelum form disubmit.
3. **Validasi Sisi Klien**:
   - Peringatan jika berkas melebihi 10MB.
   - Peringatan jika ekstensi bukan `.pdf`, `.docx`, `.doc`, `.xlsx`, atau `.xls`.
   - Peringatan jika jumlah berkas melebihi 5.

## Acceptance Criteria
- [ ] Area dropzone dapat menerima berkas melalui drag-and-drop maupun klik pada teks "Pilih Berkas".
- [ ] Daftar berkas yang dipilih muncul seketika di bawah dropzone dengan ikon format file, nama, dan ukuran berkas yang akurat.
- [ ] Dosen dapat menghapus salah satu berkas dari daftar lampiran sebelum formulir dikirimkan.
- [ ] Validasi ukuran berkas (maksimal 10MB per berkas) dan jenis MIME berkas berjalan dengan notifikasi kesalahan yang jelas.
- [ ] Berkas yang dipilih siap dikirimkan melalui multipart form data bersama payload formulir utama.
