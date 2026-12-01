const fs = require('fs');
const path = require('path');
const { PDFDocument, rgb, StandardFonts } = require('pdf-lib');

const templateDir = path.join(__dirname, '..', 'storage', 'templates');
if (!fs.existsSync(templateDir)) {
    fs.mkdirSync(templateDir, { recursive: true });
}

const templates = [
    // 1-5. Surat Pengantar Magang per Program Studi (JTIK PNJ)
    {
        fileName: 'template_pengantar_magang_prodi_TI.pdf',
        type: 'internship',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        prodiName: 'D4 Teknik Informatika',
        kaprodiName: 'Bambang Warsuta, S.Kom., M.T.I.',
        kaprodiNip: '197300781002045008',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },
    {
        fileName: 'template_pengantar_magang_prodi_TMD.pdf',
        type: 'internship',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        prodiName: 'D4 Teknik Multimedia Digital',
        kaprodiName: 'Mira Rosalina, S.Pd., M.T.',
        kaprodiNip: '198001012005012003',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },
    {
        fileName: 'template_pengantar_magang_prodi_TMJ.pdf',
        type: 'internship',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        prodiName: 'D4 Teknik Multimedia dan Jaringan',
        kaprodiName: 'Susana Dwi Yulianti, M.Kom.',
        kaprodiNip: '198102022006021004',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },
    {
        fileName: 'template_pengantar_magang_prodi_RKS.pdf',
        type: 'internship',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        prodiName: 'D4 Rekayasa Keamanan Siber',
        kaprodiName: 'Iik Muhamad Malik Matin, S.Kom., M.T.',
        kaprodiNip: '199408202022031009',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },
    {
        fileName: 'template_pengantar_magang_prodi_TKJ.pdf',
        type: 'internship',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        prodiName: 'D1 Teknik Komputer dan Jaringan',
        kaprodiName: 'Eko Prasetyo, S.T., M.Kom.',
        kaprodiNip: '198304042008041006',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },

    // 6. Surat Keterangan Mahasiswa Aktif (JTIK Bersama)
    {
        fileName: 'template_surat_aktif_jtik.pdf',
        type: 'dept_kajur',
        title: 'SURAT KETERANGAN MAHASISWA AKTIF',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        desc: 'Ketua Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta menerangkan dengan sebenarnya bahwa mahasiswa yang tercantum di bawah ini adalah benar mahasiswa aktif pada semester berjalan tahun akademik 2026/2027.',
        markers: ['{{nomor_surat}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },

    // 7. Surat Rekomendasi Delegasi Kompetisi / Lomba (JTIK Bersama)
    {
        fileName: 'template_rekomendasi_lomba_jtik.pdf',
        type: 'dept_kajur',
        title: 'SURAT REKOMENDASI DELEGASI KOMPETISI / LOMBA',
        kajurName: 'Dr. Hata Maulana, S.Si., M.T.',
        kajurNip: '197905042006041002',
        desc: 'Pimpinan Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta memberikan izin, penugasan resmi, dan rekomendasi penuh kepada mahasiswa berikut untuk mewakili kampus pada kompetisi akademik tingkat nasional.',
        markers: ['{{nomor_surat}}', '{{ttd_kajur}}', '{{qr_verifikasi}}']
    },

    // 8. Surat Persetujuan Program MBKM (JTIK Bersama)
    {
        fileName: 'template_persetujuan_mbkm_jtik.pdf',
        type: 'dept_kaprodi',
        title: 'SURAT PERSETUJUAN PROGRAM MBKM',
        kaprodiName: 'Bambang Warsuta, S.Kom., M.T.I.',
        kaprodiNip: '197300781002045008',
        desc: 'Kepala Program Studi di lingkungan Jurusan Teknik Informatika dan Komputer menyetujui keikutsertaan mahasiswa berikut pada program Merdeka Belajar Kampus Merdeka (MBKM) sesuai konversi mata kuliah kurikulum yang berlaku.',
        markers: ['{{nomor_surat}}', '{{ttd_kaprodi}}', '{{qr_verifikasi}}']
    },

    // 9. Lembar Persetujuan Tugas Akhir / Skripsi (3 Penanda)
    {
        fileName: 'template_persetujuan_ta_jtik.pdf',
        type: 'thesis_approval',
        title: 'LEMBAR PENGESAHAN TUGAS AKHIR',
        desc: 'Telah diperiksa dan disetujui Laporan Tugas Akhir / Skripsi mahasiswa di bawah ini untuk diajukan dalam sidang evaluasi Tugas Akhir Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta.',
        markers: ['{{ttd_saya}}', '{{ttd_dosen}}', '{{qr_verifikasi}}']
    },

    // 10. Surat Bebas Perpustakaan Mandiri (2 Penanda)
    {
        fileName: 'template_bebas_pustaka_mandiri.pdf',
        type: 'self_clearance',
        title: 'SURAT PERNYATAAN BEBAS PERPUSTAKAAN MANDIRI',
        desc: 'Yang bertanda tangan di bawah ini menyatakan dengan sesungguhnya bahwa saya tidak memiliki tanggungan atau tunggakan peminjaman buku perpustakaan maupun tanggungan administrasi terkait lainnya.',
        markers: ['{{ttd_saya}}', '{{qr_verifikasi}}']
    }
];

function drawKopSurat(page, width, height, fonts) {
    const { helveticaBold, helvetica } = fonts;

    const kopLines = [
        { text: 'KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI', font: helveticaBold, size: 10.5, yOffset: 45 },
        { text: 'POLITEKNIK NEGERI JAKARTA', font: helveticaBold, size: 13, yOffset: 60 },
        { text: 'JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER', font: helveticaBold, size: 11, yOffset: 75 },
        { text: 'Jalan Prof. DR. G. A. Siwabessy, Kampus UI, Depok 16425', font: helvetica, size: 8.5, yOffset: 89 },
        { text: 'Telepon (021) 7270036, Laman: http://www.pnj.ac.id, Posel: humas@pnj.ac.id', font: helvetica, size: 8, yOffset: 101 },
    ];

    kopLines.forEach(line => {
        const textWidth = line.font.widthOfTextAtSize(line.text, line.size);
        page.drawText(line.text, {
            x: (width - textWidth) / 2,
            y: height - line.yOffset,
            size: line.size,
            font: line.font,
            color: rgb(0, 0, 0),
        });
    });

    // Garis ganda pemisah kop surat
    page.drawLine({
        start: { x: 50, y: height - 108 },
        end: { x: width - 50, y: height - 108 },
        thickness: 1.5,
        color: rgb(0, 0, 0),
    });
    page.drawLine({
        start: { x: 50, y: height - 110.5 },
        end: { x: width - 50, y: height - 110.5 },
        thickness: 0.5,
        color: rgb(0, 0, 0),
    });
}

function drawTitleAndCode(page, width, height, fonts, title, hasNumber) {
    const { helveticaBold, courierBold } = fonts;

    // Judul Surat
    const titleWidth = helveticaBold.widthOfTextAtSize(title, 12);
    page.drawText(title, {
        x: (width - titleWidth) / 2,
        y: height - 138,
        size: 12,
        font: helveticaBold,
        color: rgb(0, 0, 0),
    });

    page.drawLine({
        start: { x: (width - titleWidth) / 2, y: height - 141 },
        end: { x: (width + titleWidth) / 2, y: height - 141 },
        thickness: 1,
        color: rgb(0, 0, 0),
    });

    if (hasNumber) {
        const prefixText = 'Nomor: ';
        const markerText = '${{nomor_surat}}';
        const prefixWidth = helveticaBold.widthOfTextAtSize(prefixText, 10.5);
        const markerWidth = courierBold.widthOfTextAtSize(markerText, 10.5);
        const startX = (width - (prefixWidth + markerWidth)) / 2;
        page.drawText(prefixText, {
            x: startX,
            y: height - 156,
            size: 10.5,
            font: helveticaBold,
            color: rgb(0.06, 0.09, 0.16),
        });
        page.drawText(markerText, {
            x: startX + prefixWidth,
            y: height - 156,
            size: 10.5,
            font: courierBold,
            color: rgb(0.06, 0.09, 0.16),
        });
    }
}

async function generateSingleTemplate(t) {
    const pdfDoc = await PDFDocument.create();
    const page = pdfDoc.addPage([595.28, 841.89]); // A4
    const { width, height } = page.getSize();

    const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
    const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);
    const courierBold = await pdfDoc.embedFont(StandardFonts.CourierBold);

    const fonts = { helveticaBold, helvetica, courierBold };

    // 1. Kop Surat Resmi PNJ
    drawKopSurat(page, width, height, fonts);

    // 2. Judul dan Penanda Nomor Surat (bila ada)
    const hasNumber = t.markers.includes('{{nomor_surat}}');
    drawTitleAndCode(page, width, height, fonts, t.title, hasNumber);

    // 3. Konten Dokumen Berdasarkan Tipe
    if (t.type === 'internship') {
        // Uraian pengantar magang
        page.drawText(
            'Yang bertanda tangan di bawah ini menerangkan bahwa mahasiswa Jurusan Teknik Informatika dan Komputer Politeknik Negeri Jakarta yang tercantum di bawah ini memenuhi syarat akademik untuk melaksanakan kegiatan Praktik Kerja Lapangan (PKL) / Magang:',
            {
                x: 60,
                y: height - 195,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
                maxWidth: width - 120,
                lineHeight: 15,
            }
        );

        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            `Program Studi  : ${t.prodiName}`,
            'Semester       : 5 (Ganjil)',
        ];
        let yOffset = height - 250;
        dataLines.forEach(line => {
            page.drawText(line, {
                x: 75,
                y: yOffset,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
            });
            yOffset -= 16;
        });

        page.drawText('Demikian surat pengantar ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.', {
            x: 60,
            y: yOffset - 20,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 14,
        });

        // Tanggal dan Blok Tanda Tangan Berdampingan
        page.drawText('Depok, 12 Agustus 2026', {
            x: width - 230,
            y: 445,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
        });

        // Kaprodi (Kiri)
        page.drawText('Mengetahui,', { x: 60, y: 430, size: 9.5, font: helvetica, color: rgb(0.1, 0.1, 0.1) });
        page.drawText(`Kepala Program Studi ${t.prodiName}`, { x: 60, y: 415, size: 9, font: helveticaBold, color: rgb(0.1, 0.1, 0.1), maxWidth: 220, lineHeight: 12 });
        page.drawText('${{ttd_kaprodi}}', { x: 60, y: 355, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText(t.kaprodiName, { x: 60, y: 300, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText(`NIP ${t.kaprodiNip}`, { x: 60, y: 287, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // Kajur (Kanan)
        page.drawText('Ketua Jurusan Teknik Informatika dan Komputer', { x: width - 230, y: 415, size: 9, font: helveticaBold, color: rgb(0.1, 0.1, 0.1), maxWidth: 200, lineHeight: 12 });
        page.drawText('${{ttd_kajur}}', { x: width - 230, y: 355, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText(t.kajurName, { x: width - 230, y: 300, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText(`NIP ${t.kajurNip}`, { x: width - 230, y: 287, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // QR Verifikasi (Tengah Bawah)
        const qrHeader = 'Kode QR Verifikasi Keabsahan:';
        const qrHeaderW = helvetica.widthOfTextAtSize(qrHeader, 8);
        page.drawText(qrHeader, { x: (width - qrHeaderW) / 2, y: 242, size: 8, font: helvetica, color: rgb(0.35, 0.35, 0.35) });

        const qrText = '${{qr_verifikasi}}';
        const qrWidth = courierBold.widthOfTextAtSize(qrText, 10);
        page.drawText(qrText, { x: (width - qrWidth) / 2, y: 214, size: 10, font: courierBold, color: rgb(0.05, 0.49, 0.62) });

    } else if (t.type === 'dept_kajur') {
        // Surat Tingkat Jurusan (Kajur saja, tanpa Kaprodi)
        page.drawText(t.desc, {
            x: 60,
            y: height - 195,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 15,
        });

        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            'Program Studi  : [Program Studi Terdaftar]',
            'Semester       : 5 (Ganjil)',
        ];
        let yOffset = height - 265;
        dataLines.forEach(line => {
            page.drawText(line, {
                x: 75,
                y: yOffset,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
            });
            yOffset -= 16;
        });

        page.drawText('Demikian surat ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.', {
            x: 60,
            y: yOffset - 25,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 14,
        });

        // Tanda Tangan Kajur (Kanan)
        page.drawText('Depok, 12 Agustus 2026', { x: width - 230, y: 285, size: 9.5, font: helvetica, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('Ketua Jurusan Teknik Informatika dan Komputer', { x: width - 230, y: 265, size: 9, font: helveticaBold, color: rgb(0.1, 0.1, 0.1), maxWidth: 190, lineHeight: 12 });
        page.drawText('${{ttd_kajur}}', { x: width - 230, y: 200, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText(t.kajurName, { x: width - 230, y: 145, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText(`NIP ${t.kajurNip}`, { x: width - 230, y: 132, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // QR Verifikasi (Kiri Bawah)
        page.drawText('Kode QR Verifikasi Dokumen:', { x: 60, y: 175, size: 8, font: helvetica, color: rgb(0.35, 0.35, 0.35) });
        page.drawText('${{qr_verifikasi}}', { x: 60, y: 155, size: 10, font: courierBold, color: rgb(0.05, 0.49, 0.62) });

    } else if (t.type === 'dept_kaprodi') {
        // Surat Tingkat Jurusan (Kaprodi saja, tanpa Kajur)
        page.drawText(t.desc, {
            x: 60,
            y: height - 195,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 15,
        });

        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            'Program Studi  : [Program Studi Mahasiswa]',
            'Mitra MBKM     : [Nama Perusahaan / Institusi Mitra]',
        ];
        let yOffset = height - 265;
        dataLines.forEach(line => {
            page.drawText(line, {
                x: 75,
                y: yOffset,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
            });
            yOffset -= 16;
        });

        page.drawText('Demikian surat persetujuan ini diterbitkan untuk dipergunakan sesuai ketentuan konversi SKS kurikulum.', {
            x: 60,
            y: yOffset - 25,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 14,
        });

        // Tanda Tangan Kaprodi (Kanan)
        page.drawText('Depok, 12 Agustus 2026', { x: width - 230, y: 285, size: 9.5, font: helvetica, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('Kepala Program Studi,', { x: width - 230, y: 265, size: 9, font: helveticaBold, color: rgb(0.1, 0.1, 0.1), maxWidth: 190, lineHeight: 12 });
        page.drawText('${{ttd_kaprodi}}', { x: width - 230, y: 200, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText(t.kaprodiName, { x: width - 230, y: 145, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText(`NIP ${t.kaprodiNip}`, { x: width - 230, y: 132, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // QR Verifikasi (Kiri Bawah)
        page.drawText('Kode QR Verifikasi Dokumen:', { x: 60, y: 175, size: 8, font: helvetica, color: rgb(0.35, 0.35, 0.35) });
        page.drawText('${{qr_verifikasi}}', { x: 60, y: 155, size: 10, font: courierBold, color: rgb(0.05, 0.49, 0.62) });

    } else if (t.type === 'thesis_approval') {
        // Lembar Pengesahan Tugas Akhir (3 Penanda: ttd_saya, ttd_dosen, qr_verifikasi)
        page.drawText(t.desc, {
            x: 60,
            y: height - 195,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 15,
        });

        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            'Program Studi  : [Program Studi Terdaftar]',
            'Judul Tugas Akhir: [Judul Lengkap Laporan Tugas Akhir / Skripsi]',
        ];
        let yOffset = height - 265;
        dataLines.forEach(line => {
            page.drawText(line, {
                x: 75,
                y: yOffset,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
            });
            yOffset -= 16;
        });

        page.drawText('Dinyatakan telah memenuhi syarat kelayakan untuk diujikan dalam sidang Tugas Akhir Jurusan Teknik Informatika dan Komputer.', {
            x: 60,
            y: yOffset - 25,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 14,
        });

        // Mahasiswa (Kiri)
        page.drawText('Pemohon / Mahasiswa,', { x: 60, y: 275, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('${{ttd_saya}}', { x: 60, y: 210, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText('[Nama Mahasiswa]', { x: 60, y: 150, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('NIM. [Nomor Induk Mahasiswa]', { x: 60, y: 137, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // Dosen Pembimbing (Kanan)
        page.drawText('Depok, 12 Agustus 2026', { x: width - 230, y: 290, size: 9.5, font: helvetica, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('Dosen Pembimbing Tugas Akhir,', { x: width - 230, y: 275, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('${{ttd_dosen}}', { x: width - 230, y: 210, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText('[Nama Dosen Pembimbing]', { x: width - 230, y: 150, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('NIP. [NIP Dosen Pembimbing]', { x: width - 230, y: 137, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // QR Verifikasi (Tengah Bawah)
        const qrHeader = 'Kode QR Verifikasi Pengesahan:';
        const qrHeaderW = helvetica.widthOfTextAtSize(qrHeader, 8);
        page.drawText(qrHeader, { x: (width - qrHeaderW) / 2, y: 80, size: 8, font: helvetica, color: rgb(0.35, 0.35, 0.35) });

        const qrText = '${{qr_verifikasi}}';
        const qrWidth = courierBold.widthOfTextAtSize(qrText, 10);
        page.drawText(qrText, { x: (width - qrWidth) / 2, y: 64, size: 10, font: courierBold, color: rgb(0.05, 0.49, 0.62) });

    } else if (t.type === 'self_clearance') {
        // Bebas Perpustakaan Mandiri (2 Penanda: ttd_saya, qr_verifikasi)
        page.drawText(t.desc, {
            x: 60,
            y: height - 195,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 15,
        });

        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            'Program Studi  : [Program Studi Terdaftar]',
            'Semester / TA  : Semester Akhir (Yudisium 2026)',
        ];
        let yOffset = height - 265;
        dataLines.forEach(line => {
            page.drawText(line, {
                x: 75,
                y: yOffset,
                size: 9.5,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1),
            });
            yOffset -= 16;
        });

        page.drawText('Surat pernyataan mandiri ini saya buat dengan sadar dan penuh tanggung jawab untuk keperluan administrasi yudisium kelulusan.', {
            x: 60,
            y: yOffset - 25,
            size: 9.5,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 14,
        });

        // Mahasiswa Pemohon (Kanan)
        page.drawText('Depok, 12 Agustus 2026', { x: width - 230, y: 285, size: 9.5, font: helvetica, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('Yang Membuat Pernyataan,', { x: width - 230, y: 265, size: 9, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('${{ttd_saya}}', { x: width - 230, y: 200, size: 10, font: courierBold, color: rgb(0.08, 0.5, 0.24) });
        page.drawText('[Nama Mahasiswa]', { x: width - 230, y: 145, size: 9.5, font: helveticaBold, color: rgb(0.1, 0.1, 0.1) });
        page.drawText('NIM. [Nomor Induk Mahasiswa]', { x: width - 230, y: 132, size: 8.5, font: helvetica, color: rgb(0.3, 0.3, 0.3) });

        // QR Verifikasi (Kiri Bawah)
        page.drawText('Kode QR Validasi Mandiri:', { x: 60, y: 175, size: 8, font: helvetica, color: rgb(0.35, 0.35, 0.35) });
        page.drawText('${{qr_verifikasi}}', { x: 60, y: 155, size: 10, font: courierBold, color: rgb(0.05, 0.49, 0.62) });
    }

    // Set Dokumen Metadata
    pdfDoc.setTitle(t.title);
    pdfDoc.setAuthor('Politeknik Negeri Jakarta - Jurusan Teknik Informatika dan Komputer');
    if (t.prodiName) {
        pdfDoc.setSubject(`Program Studi: ${t.prodiName} | Kaprodi: ${t.kaprodiName} (${t.kaprodiNip}) | Kajur: ${t.kajurName} (${t.kajurNip})`);
    } else if (t.kajurName) {
        pdfDoc.setSubject(`Kajur: ${t.kajurName} (${t.kajurNip})`);
    } else if (t.kaprodiName) {
        pdfDoc.setSubject(`Kaprodi: ${t.kaprodiName} (${t.kaprodiNip})`);
    }
    pdfDoc.setKeywords(t.markers);

    // Simpan PDF Bytes
    const pdfBytes = await pdfDoc.save();

    // Sertakan komentar penanda & pejabat di akhir PDF agar dapat diverifikasi dan dipindai langsung
    const infoLines = [];
    if (t.prodiName) infoLines.push(`Prodi: ${t.prodiName}`);
    if (t.kaprodiName) infoLines.push(`Kaprodi: ${t.kaprodiName} NIP ${t.kaprodiNip}`);
    if (t.kajurName) infoLines.push(`Kajur: ${t.kajurName} NIP ${t.kajurNip}`);
    infoLines.push(`Markers: ${t.markers.join(' ')}`);

    const markerComment = Buffer.from(`\n% ${infoLines.join(' | ')}\n`);
    const finalBuffer = Buffer.concat([Buffer.from(pdfBytes), markerComment]);

    const dest = path.join(templateDir, t.fileName);
    fs.writeFileSync(dest, finalBuffer);
    console.log(`Generated: ${dest} (${finalBuffer.length} bytes) - Markers: ${t.markers.join(', ')}`);
}

async function main() {
    console.log('--- Generating Official PNJ Document Templates ---');
    for (const t of templates) {
        await generateSingleTemplate(t);
    }

    // Maintain legacy generic file aliases for backwards compatibility
    const legacyAliases = [
        { src: 'template_pengantar_magang_prodi_TI.pdf', alias: 'template_pengantar_magang.pdf' },
        { src: 'template_surat_aktif_jtik.pdf', alias: 'template_surat_aktif.pdf' },
        { src: 'template_rekomendasi_lomba_jtik.pdf', alias: 'template_rekomendasi_lomba.pdf' },
        { src: 'template_persetujuan_mbkm_jtik.pdf', alias: 'template_rekomendasi_magang.pdf' },
    ];
    for (const item of legacyAliases) {
        const srcPath = path.join(templateDir, item.src);
        const aliasPath = path.join(templateDir, item.alias);
        if (fs.existsSync(srcPath)) {
            fs.copyFileSync(srcPath, aliasPath);
            console.log(`Aliased legacy: ${item.alias} -> ${item.src}`);
        }
    }

    console.log('--- All Official PNJ Templates Successfully Generated ---');
}

main().catch(err => {
    console.error('Template generation failed:', err);
    process.exit(1);
});
