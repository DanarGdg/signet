<?php
$user = $user ?? auth_user();
$fullName = trim((string) ($user['name'] ?? 'Ir. Hendra Wijaya, M.T.'));
// Catatan: Pada desain Figma terdapat teks dummy "Selamat datang, Aulia".
// Diimplementasikan dinamis sesuai pengguna yang sedang login.
?>

<div class="dosen-page-header">
    <div class="dosen-page-header-text">
        <h1 class="dosen-page-title">Selamat datang, <?= e($fullName) ?></h1>
        <p class="dosen-page-subtitle">Ringkasan dokumen yang menunggu tindakan Anda.</p>
        <div class="dosen-accent-line"></div>
    </div>
</div>

<!-- 
    TODO: Implementasi lengkap isi Beranda Dosen (Figma Frame #479:961):
    1. Kartu Pilihan Aksi Cepat (3 Kartu):
       - "Saya ingin menandatangani atau menyetujui dokumen"
       - "Saya ingin meninjau dokumen dari mahasiswa"
       - "Saya ingin meminta dibuatkan surat"
    2. Statistik Permintaan (4 Kartu Metrik):
       - Perlu Tanda Tangan
       - Perlu ACC
       - Dari Mahasiswa
       - Selesai Bulan Ini
    3. Bagian Dokumen "Menunggu Anda" (Empty state & list)
    Konten ini akan dikerjakan pada sesi / prompt terpisah.
-->
<div class="dosen-empty-container">
    <div class="dosen-empty-icon-wrapper">
        <img src="<?= asset('assets/icons/icon_home.svg') ?>" class="dosen-empty-icon" alt="">
    </div>
    <div class="dosen-empty-title">Beranda Dosen</div>
    <div class="dosen-empty-desc">
        Halaman ini telah disiapkan. Komponen kartu opsi, ringkasan statistik, dan daftar dokumen menunggu tindakan akan diintegrasikan pada tahap berikutnya.
    </div>
    <div class="dosen-badge-todo">
        <span>TODO: Isi Beranda Dosen (Prompt Terpisah)</span>
    </div>
</div>
