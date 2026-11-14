# 05: Logika Pengiriman Permintaan, Modal Konfirmasi, & Sinkronisasi Antrean Staff TU

**What to build:**
Membangun logika penanganan backend saat formulir permintaan surat dikirim (`POST /dosen/minta-surat/store`) beserta umpan balik antarmuka pengguna berupa modal konfirmasi berhasil (*Success Modal*, Figma `#527:2830` dan `#527:3179`). Memastikan data permohonan baru tersimpan ke tabel `permintaan_dosen`, berkas disimpan ke tabel `lampiran_permintaan_dosen` dan storage lokal, serta terintegrasi langsung dengan antrean Staff TU (`/staff/permintaan-dosen`).

**Blocked by:**
04: Komponen Dropzone Multi-Lampiran Berkas & Handling Upload

**Status:** ready-for-agent

## Context & User Value
Saat dosen menekan tombol "Kirim Permintaan" di sticky action bar, sistem harus memvalidasi data, mengunggah berkas ke tempat yang aman, membuat nomor kode permintaan otomatis (misal: `PMT-2026-0015`), dan menyajikannya ke Staff TU yang bertugas. Modal konfirmasi memberikan kepastian psikologis bagi dosen bahwa surat mereka telah masuk dalam antrean resmi institusi.

## Detailed Scope & UI Specifications
1. **Endpoint Backend (`POST /dosen/minta-surat/store`)**:
   - Validasi Server:
     - `title`: wajib, string maks 255 karakter.
     - `document_type_id`: wajib, integer valid.
     - `activity_date`: opsional / wajib sesuai jenis surat, format tanggal valid.
     - `needed_by`: wajib, tanggal tidak boleh sebelum hari ini.
     - `directed_to`: wajib ("Admin Prodi Teknik Informatika" atau "Admin Jurusan").
     - `signer_role`: string (misal: "Kajur", "Sekjur", "Kaprodi", atau null/default).
     - CSRF Token verification.
   - Penomoran Otomatis:
     - Generate nomor `request_code` dengan format `PMT-YYYY-XXXX` (berdasarkan urutan tahun berjalan).
   - Penyimpanan Entitas:
     - Insert ke tabel `permintaan_dosen` dengan `requester_id = auth_id()` dan `status = 'baru'`.
     - Proses penyimpanan file lampiran ke direktori `storage/uploads/permintaan_dosen/` dan insert ke tabel `lampiran_permintaan_dosen`.
2. **Modal Konfirmasi Berhasil (Figma Frame `#527:3179`)**:
   - Backdrop overlay gelap dengan efek blur: `rgba(4, 48, 62, 0.55)`, `backdrop-filter: blur(2px)`.
   - Card Modal di tengah layar (lebar `460px`, padding `32px`, latar putih, sudut melengkung `8px`):
     - Ikon Sukses: Lingkaran hijau lembut berdiameter 64px dengan centang hijau `#15803D`.
     - Judul: *"Permintaan Surat Berhasil Terkirim"* (DM Sans Bold 20px, `#0B1F3A`).
     - Teks Penjelasan: *"Permintaan Anda telah masuk ke antrean Staff TU dengan kode permohonan **[PMT-2026-XXXX]**. Anda dapat melacak prosesnya secara berkala."*
     - Tombol Aksi 1: *"Lihat Status Permintaan"* (tombol primer `#0C7D9E` mengarah ke `/dosen/minta-surat/{id}`).
     - Tombol Aksi 2: *"Kembali ke Daftar Permintaan"* (tombol sekunder bergaris tepi mengarah ke `/dosen/minta-surat`).

## Acceptance Criteria
- [ ] Route `POST /dosen/minta-surat/store` memvalidasi input dengan pesan error yang spesifik jika ada isian wajib yang kosong.
- [ ] Berkas lampiran berhasil dipindahkan ke `storage/uploads/permintaan_dosen/` dengan nama berkas acak yang aman dan tercatat di tabel `lampiran_permintaan_dosen`.
- [ ] Rekaman baru di tabel `permintaan_dosen` otomatis memiliki status awal `baru`.
- [ ] Modal konfirmasi berhasil muncul dengan kode permohonan yang sesuai setelah submit berhasil.
- [ ] Data yang baru dikirim oleh dosen langsung tampil di halaman antrean Staff TU pada rute `/staff/permintaan-dosen`.
