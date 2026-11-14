# 02: Halaman Daftar Permintaan Surat & Filter Status

**What to build:**
Membangun halaman index daftar permohonan surat dinas dosen pada rute `/dosen/minta-surat`. Halaman ini memungkinkan dosen memantau semua surat yang telah mereka ajukan kepada Staff TU, mengelompokkannya berdasarkan tab status (*Semua, Dalam Proses, Selesai, Ditolak*), serta menyajikan tampilan *empty state* yang ramah ketika dosen belum pernah membuat permohonan.

**Blocked by:**
01: Layout, Navigasi Sidebar Dosen, dan Modular Routing

**Status:** ready-for-agent

## Context & User Value
Dosen membutuhkan kejelasan mengenai posisi dan tindak lanjut surat dinas yang mereka minta. Pada kanvas Figma frame `#521:1009` dan `#520:248`, daftar permintaan surat menyajikan kartu ringkasan dokumen yang memuat kode permohonan, nama perihal surat, target admin penerima (Prodi TI / Jurusan), tanggal pengajuan, serta lencana status yang kontras. Dosen juga disediakan tombol aksi cepat "Buat Permintaan Surat" di bagian kanan atas.

## Detailed Scope & UI Specifications
1. **Header Halaman**:
   - Judul utama: `Permintaan Surat` (`font-size: 28px`, `font-weight: 600`, warna `#0B1F3A`).
   - Deskripsi: `Daftar surat yang Anda minta kepada Staff TU.` (`#5B6B82`, 14px).
   - Aksen dekoratif garis horizontal kuning (`width: 60px`, `height: 2px`, warna `#FFCC00`).
   - Tombol CTA: Tombol utama `+ Buat Permintaan Surat` (warna `#0C7D9E`, teks putih, sudut rounded 4px) yang mengarahkan ke `/dosen/minta-surat/create`.
2. **Tab Navigasi Status (*Filter Tabs*)**:
   - Tab 1: **Semua** (menampilkan seluruh riwayat pengajuan dosen).
   - Tab 2: **Dalam Proses** (status `baru`, `diproses`, atau `menunggu_info`).
   - Tab 3: **Selesai** (status `selesai`).
   - Tab 4: **Ditolak** (status dialihkan atau ditolak).
   - Setiap tab menampilkan counter badge jumlah dokumen, dengan tab aktif memiliki highlight garis bawah biru `#0C7D9E`.
3. **Daftar Kartu / Tabel Permintaan Surat**:
   - Tiap kartu/baris memuat:
     - Kode Permintaan (misal: `PMT-2026-0012` dalam font mono `IBM Plex Mono`).
     - Judul / Perihal Surat (misal: "Surat Pengantar Penelitian SMK Mitra").
     - Kategori jenis surat (badge abu-abu lembut: "Internal", "Eksternal", dll).
     - Tanggal pengajuan & tanggal dibutuhkan (*needed by*).
     - Unit Penanganan (Badge: *Admin Prodi TI* atau *Admin Jurusan*).
     - Badge Status berwarna (Kuning untuk *Diproses*, Hijau untuk *Selesai*, Merah untuk *Ditolak*).
     - Tombol Aksi: "Lihat Detail" (`/dosen/minta-surat/{id}`).
4. **Empty State Display (Figma Frame #521:1009)**:
   - Jika filter menghasilkan 0 data, tampilkan kartu putih dengan padding `80px 16px`:
     - Lingkaran ilustrasi latar biru muda `#E6F4F8` berdiameter 80px dengan ikon dokumen `#0C7D9E`.
     - Teks judul: "Belum ada permintaan surat." (SemiBold 24px, `#064559`).
     - Teks subjudul: "Surat yang Anda minta kepada Staff TU untuk dibuatkan draf akan tercatat di sini." (`#5B6B82`, 14px).
     - Tombol sekunder: "Minta Surat Sekarang" (`/dosen/minta-surat/create`).

## Acceptance Criteria
- [x] Route `GET /dosen/minta-surat` ditangani oleh `App\Controllers\Dosen\MintaSuratController::index()`.
- [x] Data permohonan diambil dari tabel `permintaan_dosen` dengan kondisi `requester_id = auth_id()`, diurutkan dari yang terbaru (`created_at DESC`).
- [x] Tab status dapat diklik untuk memfilter daftar tanpa merusak tata letak (bisa menggunakan parameter query `?status=...` atau filter sisi klien).
- [x] Kartu / baris data menampilkan atribut kode pengajuan, tanggal, jenis surat, unit penerima, dan lencana status sesuai spesifikasi desain.
- [x] Tombol CTA "+ Buat Permintaan Surat" mengarahkan pengguna ke halaman pembuatan surat.
- [x] Empty state muncul dengan presisi desain visual saat daftar permohonan kosong.
