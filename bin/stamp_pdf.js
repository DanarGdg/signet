const fs = require('fs');
const { PDFDocument, rgb, StandardFonts } = require('pdf-lib');
const QRCode = require('qrcode');
const { PNG } = require('pngjs');

function trimPng(pngBuffer) {
    try {
        const src = PNG.sync.read(pngBuffer);
        let minX = src.width, maxX = 0, minY = src.height, maxY = 0, hasPixels = false;
        for (let y = 0; y < src.height; y++) {
            for (let x = 0; x < src.width; x++) {
                const idx = (src.width * y + x) << 2;
                if (src.data[idx + 3] > 15) { // non-transparent
                    hasPixels = true;
                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                }
            }
        }
        if (!hasPixels) return pngBuffer;

        // Add 2px safety padding
        minX = Math.max(0, minX - 2);
        minY = Math.max(0, minY - 2);
        maxX = Math.min(src.width - 1, maxX + 2);
        maxY = Math.min(src.height - 1, maxY + 2);

        const cropW = maxX - minX + 1;
        const cropH = maxY - minY + 1;
        const dst = new PNG({ width: cropW, height: cropH });
        PNG.bitblt(src, dst, minX, minY, cropW, cropH, 0, 0);
        return PNG.sync.write(dst);
    } catch (e) {
        return pngBuffer;
    }
}

async function stampPdf() {
    const args = process.argv.slice(2);
    if (args.length < 8) {
        console.error('Usage: node stamp_pdf.js <sourcePdf> <outputPdf> <sigImage> <signerName> <signerNim> <trackingCode> <position> <targetPage> [markerJson]');
        process.exit(1);
    }

    const [sourcePdfPath, outputPdfPath, sigImagePath, signerName, signerNim, trackingCode, position, targetPage, markerJson] = args;

    try {
        const existingPdfBytes = fs.readFileSync(sourcePdfPath);
        const pdfDoc = await PDFDocument.load(existingPdfBytes, { ignoreEncryption: true });
        const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
        const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);

        const pages = pdfDoc.getPages();
        const pageCount = pages.length;

        // Parse marker info if provided
        let markers = null;
        if (markerJson) {
            try {
                let jsonStr = markerJson;
                if (jsonStr.startsWith('base64:')) {
                    jsonStr = Buffer.from(jsonStr.substring(7), 'base64').toString('utf8');
                }
                const parsed = JSON.parse(jsonStr);
                if (parsed && (parsed.ttd_saya || parsed.qr_verifikasi)) {
                    markers = parsed;
                }
            } catch (e) {
                // Ignore parse error, fallback to normal positioning
            }
        }

        // Embed signature image if provided and exists (with auto-trimming)
        let sigImage = null;
        if (sigImagePath && sigImagePath !== 'none' && fs.existsSync(sigImagePath)) {
            try {
                let imgBytes = fs.readFileSync(sigImagePath);
                if (sigImagePath.toLowerCase().endsWith('.png')) {
                    imgBytes = trimPng(imgBytes);
                    sigImage = await pdfDoc.embedPng(imgBytes);
                } else if (sigImagePath.toLowerCase().endsWith('.jpg') || sigImagePath.toLowerCase().endsWith('.jpeg')) {
                    sigImage = await pdfDoc.embedJpg(imgBytes);
                }
            } catch (err) {}
        }

        // Generate real, dynamic QR code linking to verification URL
        const verifyUrl = `http://localhost:8000/verification?code=${encodeURIComponent(trackingCode)}`;
        let qrImage = null;
        try {
            const qrPngBuffer = await QRCode.toBuffer(verifyUrl, {
                type: 'png',
                margin: 0,
                width: 250,
                color: {
                    dark: '#0C7D9E',
                    light: '#FFFFFF'
                }
            });
            qrImage = await pdfDoc.embedPng(qrPngBuffer);
        } catch (qrErr) {
            // Fallback to static mockup image if qrcode generation fails
            const fallbackQr = 'public/assets/images/figma_qr_pnj.png';
            if (fs.existsSync(fallbackQr)) {
                try {
                    const fallbackBytes = fs.readFileSync(fallbackQr);
                    qrImage = await pdfDoc.embedPng(fallbackBytes);
                } catch (e) {}
            }
        }

        const hasMarkerTtd = markers && markers.ttd_saya && typeof markers.ttd_saya.x === 'number';
        const hasMarkerQr = markers && markers.qr_verifikasi && typeof markers.qr_verifikasi.x === 'number';

        if (hasMarkerTtd || hasMarkerQr) {
            // ==========================================
            // MODE A: PENEMPATAN BERDASARKAN PENANDA (MARKER)
            // ==========================================

            // TAHAP 1: GAMBAR SEMUA KOTAK PENUTUP PUTIH TERLEBIH DAHULU
            // Agar kotak putih TIDAK AKAN PERNAH menimpa gambar stempel / QR
            let ttdPageObj = null;
            let qrPageObj = null;

            if (hasMarkerTtd) {
                const m = markers.ttd_saya;
                const pIdx = Math.max(0, Math.min(pageCount - 1, (m.pageIndex ?? (m.page - 1)) || 0));
                ttdPageObj = pages[pIdx];

                // Tutupi teks {{ttd_saya}} secara presisi (lebar maks 85pt agar tidak berlebih)
                const coverX = Math.max(0, m.x - 14);
                const coverY = m.y - 15;
                const coverW = 85;
                const coverH = 20;

                ttdPageObj.drawRectangle({
                    x: coverX,
                    y: coverY,
                    width: coverW,
                    height: coverH,
                    color: rgb(1, 1, 1),
                });
            }

            if (hasMarkerQr) {
                const q = markers.qr_verifikasi;
                const pIdx = Math.max(0, Math.min(pageCount - 1, (q.pageIndex ?? (q.page - 1)) || 0));
                qrPageObj = pages[pIdx];

                // Tutupi teks [{{qr_verifikasi}}] secara presisi (lebar maks 88pt, tidak melewati batas kolom)
                const coverX = Math.max(0, q.x - 4);
                const coverY = q.y - 15;
                const coverW = 88;
                const coverH = 20;

                qrPageObj.drawRectangle({
                    x: coverX,
                    y: coverY,
                    width: coverW,
                    height: coverH,
                    color: rgb(1, 1, 1),
                });
            }

            // TAHAP 2: GAMBAR TANDA TANGAN (DI ATAS AREA PUTIH)
            if (hasMarkerTtd && ttdPageObj) {
                const m = markers.ttd_saya;
                if (sigImage) {
                    const sigW = 95;
                    const sigH = sigW * (sigImage.height / sigImage.width);
                    ttdPageObj.drawImage(sigImage, {
                        x: m.x - 12,
                        y: 262, // Tepat di atas baris teks nama penandatangan
                        width: sigW,
                        height: sigH,
                    });
                } else {
                    ttdPageObj.drawText(signerName, {
                        x: m.x,
                        y: m.y - 8,
                        size: 10,
                        font: helveticaBold,
                        color: rgb(0.05, 0.49, 0.62),
                    });
                }
            }

            // TAHAP 3: GAMBAR QR CODE & TEKS VERIFIKASI (DI ATAS AREA PUTIH)
            if (hasMarkerQr && qrPageObj) {
                const q = markers.qr_verifikasi;
                const qrSize = 52;
                const qrX = q.x + 18;
                const qrY = q.y - 32;

                if (qrImage) {
                    qrPageObj.drawImage(qrImage, {
                        x: qrX,
                        y: qrY,
                        width: qrSize,
                        height: qrSize,
                    });

                    const titleText = 'Validasi PNJ TTE';
                    const titleW = helveticaBold.widthOfTextAtSize(titleText, 7);
                    qrPageObj.drawText(titleText, {
                        x: qrX + (qrSize - titleW) / 2,
                        y: qrY - 9,
                        size: 7,
                        font: helveticaBold,
                        color: rgb(0.05, 0.49, 0.62),
                    });

                    const codeW = helvetica.widthOfTextAtSize(trackingCode, 6.5);
                    qrPageObj.drawText(trackingCode, {
                        x: qrX + (qrSize - codeW) / 2,
                        y: qrY - 17,
                        size: 6.5,
                        font: helvetica,
                        color: rgb(0.39, 0.45, 0.55),
                    });
                }
            }
        } else {
            // ==========================================
            // MODE B: FALLBACK POSISI SUDUT HALAMAN
            // ==========================================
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

            const margin = 36;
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

            const dateStr = `Batam, ${new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })}`;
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
        }

        const modifiedPdfBytes = await pdfDoc.save();
        fs.writeFileSync(outputPdfPath, modifiedPdfBytes);
        console.log('SUCCESS');
    } catch (err) {
        console.error('Error stamping PDF:', err.message);
        process.exit(1);
    }
}

stampPdf();
