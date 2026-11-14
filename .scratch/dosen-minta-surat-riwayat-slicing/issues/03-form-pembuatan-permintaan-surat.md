# 03: Form Pembuatan Permintaan Surat (Input Fields, Unit Admin, & Sticky Action Bar)

**What to build:**
Membangun antarmuka form pengajuan surat dinas pada rute `/dosen/minta-surat/create` sesuai rancangan Figma `#524:1272`. Menyediakan form terstruktur yang membagi isian menjadi 4 bagian logis (*Surat yang Diminta, Waktu, Penanganan, Catatan Opsional*), didukung panel samping informasi alur permohonan (*Alur Permintaan & Tips Administrasi*) dan bilah aksi lengket di bagian bawah (*Sticky Bottom Action Bar*).

**Blocked by:**
02: Halaman Daftar Permintaan Surat & Filter Status

**Status:** ready-for-agent

## Context & User Value
Agar Staff TU tidak perlu bertanya ulang dan proses pembuatan draf surat berjalan cepat, dosen harus memberikan parameter yang jelas sejak awal. Formulir ini dirancang memandu dosen memilih jenis surat yang tepat, menetapkan tanggal kegiatan dan batas waktu pengerjaan yang realistis, serta mengarahkan surat ke unit penanganan yang berwenang (Prodi vs Jurusan).

## Detailed Scope & UI Specifications
1. **Struktur Layout Dua Kolom**:
   - Kolom Kiri (Form Utama, lebar `690px` di desktop):
     - **Bagian 1: Surat yang Diminta**:
       - Dropdown Pilihan `Jenis Surat` (mengambil dari tabel `document_types`).
       - Opsi "Lainnya (Tulis Sendiri)": jika dipilih, memunculkan input teks tambahan untuk mengetikkan nama surat kustom (Figma `#525:1705`).
       - Input Teks `Perihal / Keperluan` (misal: "Pengantar observasi penelitian dosen untuk 20 SMK mitra").
     - **Bagian 2: Waktu**:
       - Input Tanggal `Tanggal Kegiatan` (dengan date-picker icon).
       - Input Tanggal `Dibutuhkan Paling Lambat` (*needed by*).
       - Teks pembantu: *"Surat memerlukan waktu pemeriksaan dan tanda tangan."*
     - **Bagian 3: Penanganan**:
       - Pemilihan Radio Box interaktif untuk unit penanganan:
         - Kartu A: **Admin Prodi TI** (Deskripsi: "Surat dosen Prodi Anda", border aktif `#0C7D9E` latar `#F0F9FB`).
         - Kartu B: **Admin Jurusan** (Deskripsi: "Surat tingkat jurusan").
       - Dropdown `Usulan Penandatangan` (Default: *"Biar Staff TU yang menentukan"*, atau opsi spesifik seperti *"Kajur"*, *"Sekjur"*, *"Kaprodi"*).
     - **Bagian 4: Catatan Opsional**:
       - Textarea untuk catatan tambahan dosen (placeholder: *"Contoh: surat atas nama jurusan, daftar peserta menyusul."*).
   - Kolom Kanan (Informasi Bantuan, lebar responsif):
     - **Card A: Alur Permintaan**:
       - Indikator 4 tahapan berurutan: (1) Diajukan (Anda) -> (2) Diperiksa TU (Admin Prodi) -> (3) Surat Diajukan (Tanda tangan pejabat) -> (4) Terkirim ke Anda (Siap unduh).
     - **Card B: Tips Administrasi**:
       - Poin 1: Lampirkan undangan atau surat dari pihak tujuan.
       - Poin 2: Cantumkan tanggal kegiatan dan tujuan surat dengan jelas.
       - Poin 3: Surat tanda tangan Direktur/Wadir diproses via aplikasi Srikandi.
       - Tautan Buku Pedoman teknis.
2. **Sticky Bottom Action Footer Bar (Figma `#524:1689`)**:
   - Baris footer yang melayang di bagian bawah viewport (`position: sticky; bottom: 0`).
   - Latar belakang putih `#FFFFFF`, garis pembatas atas `1px solid #DDE3EC`, bayangan halus `box-shadow: 0px -4px 16px rgba(4, 48, 62, 0.06)`.
   - Tombol Kiri: Tombol "Batal" (tipe link/button sekunder yang mengarahkan kembali ke `/dosen/minta-surat`).
   - Tombol Kanan: Tombol utama "Kirim Permintaan" (warna `#0C7D9E`, teks putih tebal, ikon kirim panah).

## Acceptance Criteria
- [ ] Route `GET /dosen/minta-surat/create` ditangani oleh `App\Controllers\Dosen\MintaSuratController::create()`.
- [ ] Opsi dropdown `Jenis Surat` memuat data jenis dokumen yang aktif dari database.
- [ ] Memilih opsi "Lainnya" secara dinamis memunculkan input teks tambahan untuk jenis surat tanpa me-refresh halaman.
- [ ] Pemilihan unit admin (Admin Prodi vs Admin Jurusan) berfungsi dengan indikator status terpilih (*active radio card state*).
- [ ] Sticky bottom action footer bar tetap melayang di bagian bawah layar saat form di-scroll, dan terselaras rapi dengan lebar form.
- [ ] Panel samping "Alur Permintaan" dan "Tips Administrasi" ter-render sesuai rancangan visual Figma.
