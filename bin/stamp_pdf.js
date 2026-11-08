const fs = require('fs');
const { PDFDocument, rgb, StandardFonts } = require('pdf-lib');

async function stampPdf() {
    const args = process.argv.slice(2);
    if (args.length < 8) {
        console.error('Usage: node stamp_pdf.js <sourcePdf> <outputPdf> <sigImage> <signerName> <signerNim> <trackingCode> <position> <targetPage>');
        process.exit(1);
    }

    const [sourcePdfPath, outputPdfPath, sigImagePath, signerName, signerNim, trackingCode, position, targetPage] = args;

    try {
        const existingPdfBytes = fs.readFileSync(sourcePdfPath);
        const pdfDoc = await PDFDocument.load(existingPdfBytes, { ignoreEncryption: true });
        const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
        const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);

        const pages = pdfDoc.getPages();
        const pageCount = pages.length;

        let pageIdx = 0;
        if (targetPage === 'last') {
            pageIdx = pageCount - 1;
        } else if (targetPage === 'first') {
            pageIdx = 0;
        } else {
            const num = parseInt(targetPage, 10);
            pageIdx = isNaN(num) ? pageCount - 1 : Math.max(0, Math.min(pageCount - 1, num - 1));
        }

        const page = pages[pageIdx];
        const { width, height } = page.getSize();

        // Coordinates in points (1 pt = 1/72 inch)
        const margin = 36; // 0.5 inch
        const sigBoxW = 160;
        const sigBoxH = 80;
        const qrBoxW = 90;
        const qrBoxH = 90;

        let sigX = margin;
        let sigY = margin;
        let qrX = width - qrBoxW - margin;
        let qrY = margin;

        if (position === 'bottom_right') {
            sigX = width - sigBoxW - margin;
            qrX = margin;
        } else if (position === 'bottom_center') {
            sigX = (width - sigBoxW) / 2;
            qrX = width - qrBoxW - margin;
        }

        // Embed signature image if provided and exists
        let sigImage = null;
        if (sigImagePath && fs.existsSync(sigImagePath)) {
            try {
                const imgBytes = fs.readFileSync(sigImagePath);
                if (sigImagePath.toLowerCase().endsWith('.png')) {
                    sigImage = await pdfDoc.embedPng(imgBytes);
                } else if (sigImagePath.toLowerCase().endsWith('.jpg') || sigImagePath.toLowerCase().endsWith('.jpeg')) {
                    sigImage = await pdfDoc.embedJpg(imgBytes);
                }
            } catch (err) {}
        }

        // Embed QR code mockup if exists
        let qrImage = null;
        const qrPath = 'public/assets/images/figma_qr_pnj.png';
        if (fs.existsSync(qrPath)) {
            try {
                const qrBytes = fs.readFileSync(qrPath);
                qrImage = await pdfDoc.embedPng(qrBytes);
            } catch (err) {}
        }

        // Draw Signature Box Content
        const dateStr = `Depok, ${new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`;
        page.drawText(dateStr, {
            x: sigX + 10,
            y: sigY + sigBoxH - 12,
            size: 9,
            font: helvetica,
            color: rgb(0.28, 0.33, 0.41),
        });

        page.drawText('Yang menyatakan,', {
            x: sigX + 10,
            y: sigY + sigBoxH - 24,
            size: 9,
            font: helvetica,
            color: rgb(0.28, 0.33, 0.41),
        });

        if (sigImage) {
            page.drawImage(sigImage, {
                x: sigX + 10,
                y: sigY + sigBoxH - 58,
                width: 90,
                height: 30,
            });
        }

        page.drawText(signerName, {
            x: sigX + 10,
            y: sigY + 16,
            size: 10,
            font: helveticaBold,
            color: rgb(0.06, 0.09, 0.16),
        });

        // Underline under name
        const nameWidth = helveticaBold.widthOfTextAtSize(signerName, 10);
        page.drawLine({
            start: { x: sigX + 10, y: sigY + 14 },
            end: { x: sigX + 10 + nameWidth, y: sigY + 14 },
            thickness: 1,
            color: rgb(0.06, 0.09, 0.16),
        });

        page.drawText(`NIM. ${signerNim}`, {
            x: sigX + 10,
            y: sigY + 3,
            size: 8,
            font: helvetica,
            color: rgb(0.28, 0.33, 0.41),
        });

        // Draw QR Box Content
        if (qrImage) {
            page.drawImage(qrImage, {
                x: qrX + 15,
                y: qrY + 22,
                width: 55,
                height: 55,
            });
        }

        page.drawText('Validasi PNJ TTE', {
            x: qrX + 8,
            y: qrY + 12,
            size: 8,
            font: helveticaBold,
            color: rgb(0.05, 0.49, 0.62),
        });

        page.drawText(trackingCode, {
            x: qrX + 10,
            y: qrY + 2,
            size: 7,
            font: helvetica,
            color: rgb(0.39, 0.45, 0.55),
        });

        const modifiedPdfBytes = await pdfDoc.save();
        fs.writeFileSync(outputPdfPath, modifiedPdfBytes);
        console.log('SUCCESS');
    } catch (err) {
        console.error('Error stamping PDF:', err.message);
        process.exit(1);
    }
}

stampPdf();

