const fs = require('fs');
const path = require('path');
const { PDFDocument, rgb, StandardFonts } = require('pdf-lib');

const templateDir = path.join(__dirname, '..', 'storage', 'templates');
if (!fs.existsSync(templateDir)) {
    fs.mkdirSync(templateDir, { recursive: true });
}

const templates = [
    {
        fileName: 'template_pengantar_magang.pdf',
        title: 'SURAT PENGANTAR PRAKTEK KERJA LAPANGAN / MAGANG',
        code: 'NOMOR: {{nomor_surat}}',
        desc: 'Yang bertanda tangan di bawah ini menerangkan bahwa mahasiswa bersangkutan memenuhi syarat untuk melaksanakan kegiatan PKL.',
        signers: ['Kaprodi: {{ttd_kaprodi}}', 'Kajur: {{ttd_kajur}}'],
        qr: '{{qr_verifikasi}}'
    },
    {
        fileName: 'template_rekomendasi_magang.pdf',
        title: 'SURAT REKOMENDASI MAGANG BERSERTIFIKAT (MBKM)',
        code: 'NOMOR: {{nomor_surat}}',
        desc: 'Memberikan rekomendasi penuh kepada mahasiswa berikut untuk mengikuti seleksi program magang industri.',
        signers: ['Kaprodi: {{ttd_kaprodi}}', 'Kajur: {{ttd_kajur}}'],
        qr: '{{qr_verifikasi}}'
    },
    {
        fileName: 'template_surat_aktif.pdf',
        title: 'SURAT KETERANGAN MAHASISWA AKTIF',
        code: 'NOMOR: {{nomor_surat}}',
        desc: 'Menerangkan dengan sebenarnya bahwa mahasiswa yang tercantum di bawah ini adalah benar mahasiswa aktif pada semester berjalan.',
        signers: ['Kaprodi: {{ttd_kaprodi}}', 'Kajur: {{ttd_kajur}}'],
        qr: '{{qr_verifikasi}}'
    },
    {
        fileName: 'template_rekomendasi_lomba.pdf',
        title: 'SURAT REKOMENDASI DELEGASI KOMPETISI / LOMBA',
        code: 'NOMOR: {{nomor_surat}}',
        desc: 'Memberikan izin dan penugasan resmi kepada mahasiswa delegasi untuk mewakili kampus pada kompetisi tingkat nasional.',
        signers: ['Kaprodi: {{ttd_kaprodi}}', 'Kajur: {{ttd_kajur}}'],
        qr: '{{qr_verifikasi}}'
    }
];

async function generateTemplates() {
    for (const t of templates) {
        const pdfDoc = await PDFDocument.create();
        const page = pdfDoc.addPage([595.28, 841.89]); // A4
        const { width, height } = page.getSize();

        const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
        const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);
        const courierBold = await pdfDoc.embedFont(StandardFonts.CourierBold);

        // Header / Kop Surat
        const h1 = 'KEMENTERIAN PENDIDIKAN, KEBUDAYAAN, RISET, DAN TEKNOLOGI';
        const h1Width = helveticaBold.widthOfTextAtSize(h1, 12);
        page.drawText(h1, {
            x: (width - h1Width) / 2,
            y: height - 50,
            size: 12,
            font: helveticaBold,
            color: rgb(0, 0, 0)
        });

        const h2 = 'POLITEKNIK NEGERI BATAM - JURUSAN TEKNIK INFORMATIKA';
        const h2Width = helveticaBold.widthOfTextAtSize(h2, 11);
        page.drawText(h2, {
            x: (width - h2Width) / 2,
            y: height - 68,
            size: 11,
            font: helveticaBold,
            color: rgb(0, 0, 0)
        });

        const h3 = 'Jl. Ahmad Yani, Batam Centre, Batam 29461 | www.polibatam.ac.id';
        const h3Width = helvetica.widthOfTextAtSize(h3, 9);
        page.drawText(h3, {
            x: (width - h3Width) / 2,
            y: height - 82,
            size: 9,
            font: helvetica,
            color: rgb(0.3, 0.3, 0.3)
        });

        // Garis Pembatas Kop Surat
        page.drawLine({
            start: { x: 50, y: height - 95 },
            end: { x: width - 50, y: height - 95 },
            thickness: 1.5,
            color: rgb(0, 0, 0)
        });

        // Judul Dokumen
        const titleWidth = helveticaBold.widthOfTextAtSize(t.title, 12);
        page.drawText(t.title, {
            x: (width - titleWidth) / 2,
            y: height - 130,
            size: 12,
            font: helveticaBold,
            color: rgb(0, 0, 0)
        });

        // Garis bawah judul
        page.drawLine({
            start: { x: (width - titleWidth) / 2, y: height - 133 },
            end: { x: (width + titleWidth) / 2, y: height - 133 },
            thickness: 1,
            color: rgb(0, 0, 0)
        });

        // Kode Dokumen
        const codeWidth = courierBold.widthOfTextAtSize(t.code, 11);
        page.drawText(t.code, {
            x: (width - codeWidth) / 2,
            y: height - 150,
            size: 11,
            font: courierBold,
            color: rgb(0.05, 0.49, 0.62) // Primary Teal
        });

        // Paragraf deskripsi
        page.drawText(t.desc, {
            x: 60,
            y: height - 200,
            size: 10,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1),
            maxWidth: width - 120,
            lineHeight: 16
        });

        // Data Mahasiswa
        const dataLines = [
            'Nama Mahasiswa : [Nama Lengkap Mahasiswa]',
            'NIM            : [Nomor Induk Mahasiswa]',
            'Program Studi  : Teknik Informatika',
            'Semester       : 5 (Ganjil)'
        ];
        let yOffset = height - 250;
        for (const line of dataLines) {
            page.drawText(line, {
                x: 60,
                y: yOffset,
                size: 10,
                font: helvetica,
                color: rgb(0.1, 0.1, 0.1)
            });
            yOffset -= 18;
        }

        // Keterangan penutup
        page.drawText('Demikian surat ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.', {
            x: 60,
            y: yOffset - 20,
            size: 10,
            font: helvetica,
            color: rgb(0.1, 0.1, 0.1)
        });

        // Bagian Tanda Tangan
        page.drawText(t.signers[0], {
            x: 60,
            y: 200,
            size: 11,
            font: courierBold,
            color: rgb(0.08, 0.5, 0.24)
        });

        page.drawText(t.signers[1], {
            x: width - 220,
            y: 200,
            size: 11,
            font: courierBold,
            color: rgb(0.08, 0.5, 0.24)
        });

        // QR Verifikasi
        const qrText = 'Kode QR Verifikasi: ' + t.qr;
        const qrWidth = courierBold.widthOfTextAtSize(qrText, 10);
        page.drawText(qrText, {
            x: (width - qrWidth) / 2,
            y: 90,
            size: 10,
            font: courierBold,
            color: rgb(0.05, 0.49, 0.62)
        });

        const pdfBytes = await pdfDoc.save();
        const dest = path.join(templateDir, t.fileName);
        fs.writeFileSync(dest, pdfBytes);
        console.log(`Generated: ${dest} (${pdfBytes.length} bytes)`);
    }
}

generateTemplates().catch(console.error);
