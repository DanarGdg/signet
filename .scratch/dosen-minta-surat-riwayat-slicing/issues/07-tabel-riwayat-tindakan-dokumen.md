# 07: Tabel Riwayat Tindakan Dokumen Dosen & Filter Audit Trail

**What to build:**
Membangun halaman arsip audit tindakan dosen pada rute `/dosen/riwayat` sesuai rancangan Figma `#537:5111` dan `#537:6005`. Halaman ini menampilkan tabel audit trail komprehensif 10 kolom yang mencatat seluruh dokumen yang pernah ditandatangani, disetujui (ACC), ditolak, atau dialihkan oleh dosen yang bersangkutan, dilengkapi filter pencarian kata kunci, filter periode tanggal (30 Hari Terakhir), serta empty-state saat belum ada riwayat.

**Blocked by:**
01: Layout, Navigasi Sidebar Dosen, dan Modular Routing

**Status:** ready-for-agent

## Context & User Value
Sebagai pejabat struktural, dosen pembimbing, atau verifikator, dosen membutuhkan pembuktian audit atas dokumen sivitas akademika (mahasiswa atau dosen lain) yang telah mereka beri tanda tangan elektronik atau pengesahan. Berbeda dengan daftar permohonan surat pribadi dosen (Ticket 02), halaman ini adalah rekaman pertanggungjawaban otorisasi resmi institusi.

## Detailed Scope & UI Specifications
1. **Header Halaman**:
   - Judul: `Riwayat` (DM Sans SemiBold 28px, `#0B1F3A`).
   - Subjudul: `Dokumen yang pernah Anda tandatangani, setujui, tolak, atau alihkan.` (`#5B6B82`, 14px).
   - Aksen dekoratif garis horizontal kuning (`width: 60px`, `height: 2px`, `#FFCC00`).
2. **Baris Filter Pencarian & Periode (Figma `#537:5253`)**:
   - Kotak Pencarian Kiri: Input teks dengan ikon kaca pembesar, placeholder *"Cari nama dokumen atau kode pengajuan"* (lebar responsif, border `#DDE3EC`, rounded 4px).
   - Dropdown Periode Kanan (lebar `264px`): Pilihan rentang waktu dengan label *"Periode:"* dan opsi aktif *"30 Hari Terakhir"*, *"3 Bulan Terakhir"*, *"Tahun Ini"*, atau *"Semua"*.
3. **Tabel Riwayat 10 Kolom (Figma Frame `#537:5265`)**:
   - Kolom 1: **NO. PENGAJUAN** (Kode monospaced `IBM Plex Mono` SemiBold `#0B1F3A`, misal: `REQ-2026-081`).
   - Kolom 2: **NAMA DOKUMEN** (Teks tebal 14px, misal: "Surat Keterangan Mahasiswa Aktif").
   - Kolom 3: **PEMOHON** (Nama lengkap pemohon mahasiswa/dosen, misal: "Ahmad Zaki").
   - Kolom 4: **PRODI** (Nama program studi, misal: "Teknik Informatika").
   - Kolom 5: **SEMESTER & KELAS** (Misal: "Semester 5 - TI 3A").
   - Kolom 6: **TINDAKAN SAYA** (Badge berwarna: Hijau untuk *Tanda Tangan*, Biru untuk *Disetujui / ACC*, Merah untuk *Ditolak*, Abu-abu untuk *Dialihkan*).
   - Kolom 7: **PERAN** (Badge peran dosen saat menandatangani, misal: *Kajur*, *Dosen Wali*, *Kaprodi*).
   - Kolom 8: **NO. DOKUMEN SAH** (Nomor surat resmi yang diterbitkan, font mono `IBM Plex Mono`, misal: `DSN/2026/0050`).
   - Kolom 9: **WAKTU** (Tanggal dan jam eksekusi tindakan, misal: "12 Nov 2026, 14:20").
   - Kolom 10: **AKSI** (Tombol ikon: Lihat Pratinjau Dokumen, Unduh Dokumen Sah, Verifikasi Keabsahan).
4. **Paginasi & Info Counter**:
   - Kiri: Teks *"Menampilkan X dari Y dokumen"*.
   - Kanan: Tombol halaman sebelumnya, nomor halaman aktif (`1`, `2`, `3`), dan tombol halaman selanjutnya.
5. **Empty State Display (Figma Frame `#537:6428`)**:
   - Ditampilkan jika query pencarian atau tabel riwayat kosong:
     - Ikon dokumen lingkaran biru muda `#E6F4F8`.
     - Judul: "Belum ada riwayat." (`#064559`, SemiBold 24px).
     - Subjudul: "Dokumen yang Anda tandatangani, setujui, tolak, atau alihkan akan tercatat di sini." (`#5B6B82`, 14px).

## Acceptance Criteria
- [ ] Route `GET /dosen/riwayat` ditangani oleh `App\Controllers\Dosen\RiwayatController::index()`.
- [ ] Query mengambil data riwayat tindakan berdasarkan `user_id = auth_id()` dari tabel `signatures` dan relasi dokumennya.
- [ ] Filter pencarian kata kunci menyaring nama dokumen dan kode pengajuan secara akurat.
- [ ] Filter dropdown periode membatasi data berdasarkan rentang tanggal yang dipilih.
- [ ] Tabel 10 kolom menampilkan seluruh informasi atribut yang ditentukan secara presisi dengan styling token warna Figma.
- [ ] Tombol aksi unduh mengunduh berkas dokumen yang telah dibubuhi tanda tangan sah.
- [ ] Empty state muncul saat tidak ada dokumen yang cocok dengan filter.
