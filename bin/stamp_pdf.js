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

    const [
        sourcePdfPath,
        outputPdfPath,
        sigImagePath,
        signerName,
        signerNim,
        trackingCode,
        position,
        targetPage,
        markerJson,
        letterNumber = '',
        verifyUrlArg = '',
    ] = args;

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
                if (parsed && typeof parsed === 'object' && Object.values(parsed).some((m) => m && typeof m.x === 'number')) {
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

        // Generate real, dynamic QR code linking to verification URL from app config
        const qrIdentifier = (letterNumber && letterNumber.trim() !== '') ? letterNumber.trim() : trackingCode;
        const verifyUrl = (verifyUrlArg && verifyUrlArg.trim() !== '')
            ? verifyUrlArg.trim()
            : `/verification?code=${encodeURIComponent(qrIdentifier)}`;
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

        const ttdMarkerKeys = markers
            ? Object.keys(markers).filter((k) => (k === 'ttd' || k.startsWith('ttd_')) && markers[k] && typeof markers[k].x === 'number')
            : [];
        const hasMarkerTtd = ttdMarkerKeys.length > 0;
        const hasMarkerNomor = Boolean(letterNumber && letterNumber.trim() !== '' && markers && markers.nomor_surat && typeof markers.nomor_surat.x === 'number');
        const hasMarkerQr = Boolean(markers && markers.qr_verifikasi && typeof markers.qr_verifikasi.x === 'number');

        const resolvePage = (marker) => {
            const pIdx = Math.max(0, Math.min(pageCount - 1, (marker.pageIndex ?? (marker.page - 1)) || 0));
            return pages[pIdx];
        };

        const drawWhiteCover = (pageObj, marker, fallbackX, fallbackY, fallbackW, fallbackH) => {
            pageObj.drawRectangle({
                x: typeof marker.cover_x === 'number' ? marker.cover_x : fallbackX,
                y: typeof marker.cover_y === 'number' ? marker.cover_y : fallbackY,
                width: typeof marker.cover_w === 'number' ? marker.cover_w : fallbackW,
                height: typeof marker.cover_h === 'number' ? marker.cover_h : fallbackH,
                color: rgb(1, 1, 1),
            });
        };

        if (hasMarkerTtd || hasMarkerNomor || hasMarkerQr) {
            // ==========================================
            // MODE A: PENEMPATAN BERDASARKAN PENANDA (MARKER)
            // ==========================================

            // TAHAP 1: GAMBAR SEMUA KOTAK PENUTUP PUTIH TERLEBIH DAHULU
            // Agar kotak putih TIDAK AKAN PERNAH menimpa gambar stempel / QR / nomor surat
            const ttdTargets = [];
            let nomorPageObj = null;
            let qrPageObj = null;

            for (const key of ttdMarkerKeys) {
                const marker = markers[key];
                const pageObj = resolvePage(marker);
                ttdTargets.push({ marker, pageObj });
                drawWhiteCover(pageObj, marker, Math.max(0, marker.x - 14), marker.y - 15, 85, 20);
            }

            if (hasMarkerNomor) {
                const nomorMarker = markers.nomor_surat;
                nomorPageObj = resolvePage(nomorMarker);
                drawWhiteCover(nomorPageObj, nomorMarker, Math.max(0, nomorMarker.x - 2), nomorMarker.y - 4, 120, 16);
            }

            if (hasMarkerQr) {
                const qrMarker = markers.qr_verifikasi;
                qrPageObj = resolvePage(qrMarker);
                drawWhiteCover(qrPageObj, qrMarker, Math.max(0, qrMarker.x - 4), qrMarker.y - 15, 88, 20);
            }

            // TAHAP 2: GAMBAR TANDA TANGAN (DI ATAS AREA PUTIH)
            for (const { marker, pageObj: ttdPageObj } of ttdTargets) {
                if (sigImage) {
                    const sigW = 95;
                    const sigH = Math.min(50, sigW * (sigImage.height / sigImage.width));
                    ttdPageObj.drawImage(sigImage, {
                        x: Math.max(20, marker.x - 10),
                        y: Math.max(20, marker.y - (sigH / 2) + 4),
                        width: sigW,
                        height: sigH,
                    });
                } else {
                    ttdPageObj.drawText(signerName, {
                        x: marker.x,
                        y: marker.y,
                        size: 10,
                        font: helveticaBold,
                        color: rgb(0.05, 0.49, 0.62),
                    });
                }
            }

            // TAHAP 3: GAMBAR NOMOR SURAT RESMI (BILA PENANDA TERSEDIA)
            if (hasMarkerNomor && nomorPageObj) {
                const nomorMarker = markers.nomor_surat;
                nomorPageObj.drawText(letterNumber.trim(), {
                    x: nomorMarker.x,
                    y: nomorMarker.y,
                    size: nomorMarker.font_size || 10.5,
                    font: helveticaBold,
                    color: rgb(0.06, 0.09, 0.16),
                });
            }

            // TAHAP 4: GAMBAR QR CODE & TEKS VERIFIKASI (DI ATAS AREA PUTIH)
            if (hasMarkerQr && qrPageObj) {
                const qrMarker = markers.qr_verifikasi;
                const qrSize = 52;
                const qrX = qrMarker.x + 18;
                const qrY = qrMarker.y - 32;
                const displayCode = (letterNumber && letterNumber.trim() !== '') ? letterNumber.trim() : trackingCode;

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

                    const codeW = helvetica.widthOfTextAtSize(displayCode, 6.5);
                    qrPageObj.drawText(displayCode, {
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

            const fallbackDisplayCode = (letterNumber && letterNumber.trim() !== '') ? letterNumber.trim() : trackingCode;
            if (letterNumber && letterNumber.trim() !== '') {
                page.drawText(`No: ${letterNumber.trim()}`, {
                    x: sigX + 10,
                    y: sigY + sigBoxH + 4,
                    size: 8.5,
                    font: helveticaBold,
                    color: rgb(0.06, 0.09, 0.16),
                });
            }

            page.drawText('Validasi PNJ TTE', {
                x: qrX + 8,
                y: qrY + 12,
                size: 8,
                font: helveticaBold,
                color: rgb(0.05, 0.49, 0.62),
            });

            page.drawText(fallbackDisplayCode, {
                x: qrX + 10,
                y: qrY + 2,
                size: 7,
                font: helvetica,
                color: rgb(0.39, 0.45, 0.55),
            });
        }

        if (trackingCode && trackingCode.trim() !== '') {
            pdfDoc.setKeywords([trackingCode.trim()]);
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
