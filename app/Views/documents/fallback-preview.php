<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($document['title'] ?? 'Pratinjau Dokumen') ?> — SIGNET</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;600&family=Times+New+Roman&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            background-color: #525659;
            font-family: "Times New Roman", Times, serif;
            color: #111827;
            padding: 30px 15px;
            display: flex;
            justify-content: center;
            min-height: 100vh;
        }
        .a4-sheet {
            background: #FFFFFF;
            width: 100%;
            max-width: 794px; /* Standar A4 96 DPI */
            min-height: 1123px;
            padding: 50px 65px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-family: 'DM Sans', sans-serif;
            font-size: 58px;
            font-weight: 800;
            color: rgba(12, 125, 158, 0.06);
            letter-spacing: 6px;
            pointer-events: none;
            user-select: none;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .kop-header {
            display: flex;
            align-items: center;
            gap: 20px;
            border-bottom: 3px double #000;
            padding-bottom: 12px;
            margin-bottom: 24px;
        }
        .kop-logo {
            width: 82px;
            height: 82px;
            object-fit: contain;
            flex-shrink: 0;
        }
        .kop-text {
            text-align: center;
            flex: 1;
        }
        .kop-text h4 {
            font-size: 13pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.25;
        }
        .kop-text h3 {
            font-size: 15pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
        }
        .kop-text p {
            font-size: 10pt;
            margin-top: 3px;
            line-height: 1.3;
        }
        .doc-meta-table {
            width: 100%;
            font-size: 11pt;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        .doc-meta-table td {
            vertical-align: top;
            padding: 1px 0;
        }
        .doc-meta-table td.col-label {
            width: 100px;
        }
        .doc-meta-table td.col-colon {
            width: 20px;
            text-align: center;
        }
        .doc-meta-table td.col-date {
            text-align: right;
        }
        .doc-recipient {
            font-size: 11pt;
            line-height: 1.5;
            margin-bottom: 24px;
        }
        .doc-body-text {
            font-size: 11pt;
            line-height: 1.6;
            text-align: justify;
            margin-bottom: 20px;
        }
        .student-data-table {
            width: 90%;
            margin: 0 auto 24px;
            font-size: 11pt;
            line-height: 1.6;
        }
        .student-data-table td.s-label {
            width: 160px;
        }
        .student-data-table td.s-colon {
            width: 20px;
            text-align: center;
        }
        .student-data-table td.s-value {
            font-weight: 600;
        }
        .signatures-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 40px;
            page-break-inside: avoid;
        }
        @media (max-width: 768px) {
            body {
                padding: 12px 8px;
            }
            .a4-sheet {
                padding: 24px 18px;
                min-height: auto;
                overflow-x: hidden;
            }
            .kop-header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            .kop-logo {
                width: 60px;
                height: 60px;
            }
            .signatures-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            .watermark {
                font-size: 36px;
            }
            .doc-meta-table td.col-label {
                width: 80px;
            }
            .doc-meta-table td {
                word-break: break-word;
            }
        }
        .sig-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            font-size: 11pt;
            line-height: 1.4;
        }
        .sig-qr-mock {
            width: 80px;
            height: 80px;
            border: 1px dashed #94A3B8;
            border-radius: 4px;
            margin: 12px 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F8FAFC;
            font-family: 'IBM Plex Mono', monospace;
            font-size: 9px;
            color: #64748B;
            text-align: center;
            padding: 4px;
        }
        .sig-name {
            font-weight: 700;
            text-decoration: underline;
        }
        .sig-nip {
            font-size: 10pt;
        }
        .doc-footer-audit {
            border-top: 1px solid #E2E8F0;
            padding-top: 12px;
            margin-top: 30px;
            font-family: 'DM Sans', sans-serif;
            font-size: 10px;
            color: #64748B;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #0C7D9E;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="a4-sheet">
        <div class="watermark">PRATINJAU DOKUMEN RESMI</div>

        <div>
            <!-- Kop Surat Resmi PNJ -->
            <div class="kop-header">
                <svg class="kop-logo" viewBox="0 0 100 100" fill="none">
                    <circle cx="50" cy="50" r="48" fill="#0C7D9E" stroke="#064559" stroke-width="3"/>
                    <path d="M50 14L22 76H78L50 14Z" fill="#FFFFFF" fill-opacity="0.95"/>
                    <circle cx="50" cy="52" r="16" fill="#0C7D9E"/>
                    <path d="M38 68L50 42L62 68H38Z" fill="#FFCC00"/>
                </svg>
                <div class="kop-text">
                    <h4>KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</h4>
                    <h3>POLITEKNIK NEGERI JAKARTA</h3>
                    <p><b>JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</b><br>
                    Jalan Prof. Dr. G. A. Siwabessy, Kampus UI, Depok 16425<br>
                    Telepon (021) 7270036, Hunting, Fax (021) 7270034<br>
                    Laman: http://www.pnj.ac.id | Pos-el: humas@pnj.ac.id</p>
                </div>
            </div>

            <!-- Metadata Surat -->
            <table class="doc-meta-table">
                <tr>
                    <td class="col-label">Nomor</td>
                    <td class="col-colon">:</td>
                    <td><b><?= e($document['letter_number'] ?: ('[Draf Penerbitan] / ' . ($document['submission_code'] ?? 'PGJ-2026-0142'))) ?></b></td>
                    <td class="col-date">Depok, <?= date('j F Y', strtotime($document['created_at'] ?? 'now')) ?></td>
                </tr>
                <tr>
                    <td class="col-label">Lampiran</td>
                    <td class="col-colon">:</td>
                    <td>-</td>
                    <td></td>
                </tr>
                <tr>
                    <td class="col-label">Hal</td>
                    <td class="col-colon">:</td>
                    <td><b><?= e($document['subject'] ?? ($document['title'] ?? 'Permohonan Dokumen')) ?></b></td>
                    <td></td>
                </tr>
            </table>

            <!-- Penerima -->
            <div class="doc-recipient">
                Kepada Yth.<br>
                <b>Pimpinan / Mitra Instansi Terkait</b><br>
                Di Tempat
            </div>

            <!-- Isi Surat -->
            <div class="doc-body-text">
                Dengan hormat,<br>
                Sehubungan dengan penyelenggaraan tridharma perguruan tinggi dan administrasi akademik mahasiswa di lingkungan Politeknik Negeri Jakarta, bersama ini Ketua Program Studi dan Ketua Jurusan Teknik Informatika dan Komputer menerangkan bahwa mahasiswa berikut:
            </div>

            <!-- Tabel Data Mahasiswa Pemohon -->
            <table class="student-data-table">
                <tr>
                    <td class="s-label">Nama Mahasiswa</td>
                    <td class="s-colon">:</td>
                    <td class="s-value"><?= e($submitter['name'] ?? 'Dimas Prakoso') ?></td>
                </tr>
                <tr>
                    <td class="s-label">Nomor Induk Mahasiswa (NIM)</td>
                    <td class="s-colon">:</td>
                    <td class="s-value"><?= e($submitter['nim'] ?? '4332301001') ?></td>
                </tr>
                <tr>
                    <td class="s-label">Program Studi</td>
                    <td class="s-colon">:</td>
                    <td class="s-value"><?= e($submitter['academic_unit_name'] ?? 'Teknik Informatika') ?></td>
                </tr>
                <tr>
                    <td class="s-label">Kelas / Semester</td>
                    <td class="s-colon">:</td>
                    <td class="s-value"><?= e($submitter['class_name'] ?? '5C') ?> / Semester <?= (int) ($submitter['semester'] ?? 5) ?></td>
                </tr>
                <tr>
                    <td class="s-label">Perihal Dokumen</td>
                    <td class="s-colon">:</td>
                    <td class="s-value"><?= e($document['subject'] ?? $document['title']) ?></td>
                </tr>
            </table>

            <div class="doc-body-text">
                Adalah benar mahasiswa aktif yang terdaftar pada Pangkalan Data Pendidikan Tinggi (PDDikti) pada semester ini. Surat permohonan/keterangan ini diterbitkan secara sah melalui Sistem Tanda Tangan Elektronik Institusi (SIGNET) untuk dipergunakan sebagaimana mestinya.
            </div>

            <div class="doc-body-text">
                Demikian surat ini kami sampaikan, atas perhatian dan kerja sama yang baik kami ucapkan terima kasih.
            </div>

            <!-- Tanda Tangan Pejabat (Kaprodi & Kajur) -->
            <div class="signatures-grid">
                <!-- Kolom Kiri: Verifikasi Kaprodi -->
                <div class="sig-box">
                    <span>Mengetahui,<br>Ketua Program Studi <?= e($submitter['academic_unit_name'] ?? 'Teknik Informatika') ?></span>
                    <div class="sig-qr-mock">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>QR ACC</span>
                    </div>
                    <span class="sig-name">Bambang Warsuta, S.Kom., M.T.I.</span>
                    <span class="sig-nip">NIP. 197300781002045008</span>
                </div>

                <!-- Kolom Kanan: Pengesahan Kajur -->
                <div class="sig-box">
                    <span>Menyetujui,<br>Ketua Jurusan Teknik Informatika dan Komputer</span>
                    <div class="sig-qr-mock">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                            <rect x="3" y="3" width="7" height="7"></rect>
                            <rect x="14" y="3" width="7" height="7"></rect>
                            <rect x="14" y="14" width="7" height="7"></rect>
                            <rect x="3" y="14" width="7" height="7"></rect>
                        </svg>
                        <span>QR TTD</span>
                    </div>
                    <span class="sig-name">Dr. Hata Maulana, S.Si., M.T.</span>
                    <span class="sig-nip">NIP. 197905042006041002</span>
                </div>
            </div>
        </div>

        <!-- Footer Keamanan Dokumen -->
        <div class="doc-footer-audit">
            <div class="security-badge">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
                <span>SIGNET — Dokumen Elektronik Sah PNJ (SHA-256 Verified)</span>
            </div>
            <div>Kode Pelacakan: <b style="font-family: monospace;"><?= e($document['submission_code'] ?? 'PGJ-2026-0142') ?></b></div>
        </div>
    </div>
</body>
</html>
