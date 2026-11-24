<?php
declare(strict_types=1);

/**
 * SIGNET — Seed Mock Physical Files (bin/seed-mock-files.php)
 * Membangun berkas tiruan fisik (PDF & XLSX) di direktori:
 * - public/uploads/permintaan_dosen/
 * - public/uploads/permintaan_dosen/selesai/
 * - public/uploads/lr/
 * agar seluruh tautan unduhan dan pratinjau lampiran berfungsi nyata tanpa 404.
 */

$baseDir = dirname(__DIR__);
$targetDirs = [
    $baseDir . '/public/uploads/permintaan_dosen',
    $baseDir . '/public/uploads/permintaan_dosen/selesai',
    $baseDir . '/public/uploads/lr',
];

foreach ($targetDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

function generateMockPdf(string $title, string $desc): string {
    $content = "%PDF-1.4\n";
    $content .= "%\xE2\xE3\xCF\xD3\n";
    $content .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $content .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $content .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R >>\nendobj\n";
    
    $streamText = "BT /F1 16 Tf 50 720 Td (" . addslashes($title) . ") Tj ET\n";
    $streamText .= "BT /F1 11 Tf 50 690 Td (" . addslashes($desc) . ") Tj ET\n";
    $streamText .= "BT /F1 9 Tf 50 660 Td (Sistem Informasi Tanda Tangan Elektronik Terpadu - SIGNET) Tj ET\n";
    
    $len = strlen($streamText);
    $content .= "4 0 obj\n<< /Length {$len} >>\nstream\n{$streamText}endstream\nendobj\n";
    $content .= "xref\n0 5\n0000000000 65535 f \n0000000015 00000 n \n0000000068 00000 n \n0000000125 00000 n \n0000000218 00000 n \n";
    $content .= "trailer\n<< /Size 5 /Root 1 0 R >>\nstartxref\n" . (strlen($content) + 50) . "\n%%EOF\n";
    return $content;
}

function generateMockXlsx(string $sheetName): string {
    // Minimal standard ZIP container header with XLSX signature
    $zipHeader = "\x50\x4B\x03\x04\x14\x00\x00\x00\x08\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x13\x00\x00\x00[Content_Types].xml";
    $padding = str_repeat("XLSX_SIGNET_DATA_{$sheetName}_", 100);
    $zipEnd = "\x50\x4B\x05\x06\x00\x00\x00\x00\x01\x00\x01\x00\x31\x00\x00\x00\x30\x00\x00\x00\x00\x00";
    return $zipHeader . $padding . $zipEnd;
}

$pdfFiles = [
    'undangan_kunjungan.pdf'                  => 'Surat Undangan Kunjungan Industri PT Nusantara Digital',
    'jadwal_praktikum.pdf'                    => 'Jadwal Praktikum Jaringan Komputer',
    'proposal_pengabdian.pdf'                 => 'Proposal Pengabdian Masyarakat KKN Tematik TI',
    'profil_narasumber.pdf'                   => 'Profil Narasumber Kuliah Tamu Pakar AI',
    'tor_kegiatan.pdf'                        => 'Term of Reference (TOR) Kegiatan',
    'proposal_penelitian.pdf'                 => 'Proposal Penelitian AI BUMN',
    'kuesioner.pdf'                           => 'Instrumen Kuesioner Observasi',
    'rundown.pdf'                             => 'Rundown Susunan Acara Seminar',
    'proposal_hibah_inovasi.pdf'              => 'Proposal Usulan Hibah Inovasi Mahasiswa',
    'tor_kuliah_tamu.pdf'                     => 'TOR Pelaksanaan Kuliah Tamu Artificial Intelligence',
    'kuesioner_riset.pdf'                     => 'Kuesioner Observasi Lapangan Riset AI',
    'kerangka_acuan_studi_banding.pdf'        => 'Kerangka Acuan Kerja (KAK) Studi Banding Vokasi PENS',
];

$xlsxFiles = [
    'rencana_kunjungan.xlsx'                  => 'Rencana Kunjungan',
    'daftar_alat.xlsx'                        => 'Daftar Alat Lab',
    'daftar_anggota.xlsx'                     => 'Daftar Anggota',
    'daftar_anggota_tim.xlsx'                 => 'Daftar Anggota Tim',
    'daftar_tim_pengabdian.xlsx'              => 'Daftar Tim Pengabdian',
    'estimasi_biaya_kegiatan.xlsx'            => 'Estimasi Biaya',
];

$pngFiles = [
    'poster_seminar.png'                      => 'PNG_MOCK',
];

// 1. Tulis ke public/uploads/permintaan_dosen/ dan public/uploads/lr/
$locations = [
    $baseDir . '/public/uploads/permintaan_dosen',
    $baseDir . '/public/uploads/lr',
];

foreach ($locations as $loc) {
    foreach ($pdfFiles as $name => $desc) {
        file_put_contents("{$loc}/{$name}", generateMockPdf($name, $desc));
    }
    foreach ($xlsxFiles as $name => $desc) {
        file_put_contents("{$loc}/{$name}", generateMockXlsx($desc));
    }
    // PNG file
    $pngDummy = "\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15c4\x00\x00\x00\nIDATx\x9cc\x00\x01\x00\x00\x05\x00\x01\r\n-\xb4\x00\x00\x00\x00IEND\xaeB`\x82";
    file_put_contents("{$loc}/poster_seminar.png", $pngDummy);
}

// 2. Berkas selesai di public/uploads/permintaan_dosen/selesai/
$selesaiDir = $baseDir . '/public/uploads/permintaan_dosen/selesai';
file_put_contents("{$selesaiDir}/Surat_Tugas_Pengabdian_Masyarakat_Final.pdf", generateMockPdf('Surat Tugas Pengabdian Masyarakat', 'Surat Tugas Resmi Dosen Pengabdian Desa Binaan'));
file_put_contents("{$selesaiDir}/Surat_Kunjungan_Industri_Final.pdf", generateMockPdf('Surat Kunjungan Industri Final', 'Surat Dinas Final Diserahkan Langsung'));
file_put_contents("{$selesaiDir}/Surat_Dinas_Final.pdf", generateMockPdf('Surat Dinas Final', 'Dokumen Surat Dinas Selesai'));

// 3. Bangun berkas spesimen tanda tangan master untuk seeds.sql
require_once __DIR__ . '/generate-signature-seeds.php';

echo "Mock physical files and signature seeds generated successfully!\n";

