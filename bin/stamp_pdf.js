'use strict';

/**
 * stamp_pdf.js — Menempelkan tanda tangan & QR code ke PDF.
 *
 * Jika data penanda tersedia (hasil bin/scan_markers.js), gambar ditempatkan
 * tepat pada frame penanda: titik awal baseline, arah baca (rotasi), panjang,
 * dan ukuran font. Kotak putih penutup memakai kotak per-segmen sehingga teks
 * {{ttd_saya}} / {{qr_verifikasi}} benar-benar hilang tanpa menutupi teks lain.
 *
 * Tanpa penanda, dipakai mode lama: blok tanda tangan di sudut halaman.
 */

const fs = require('fs');
const path = require('path');
const { PDFDocument, rgb, StandardFonts, degrees } = require('pdf-lib');
const QRCode = require('qrcode');
const { PNG } = require('pngjs');

const DEFAULT_MARKER_WIDTH = { ttd_saya: 52.05, qr_verifikasi: 68.9, nomor_surat: 100 };
const SIGNATURE_MAX_W = 140;
const SIGNATURE_MAX_H = 28;
const QR_MIN = 46;
const QR_MAX = 72;
const PNJ_LOGO_PATH = path.join(__dirname, '..', 'public', 'assets', 'images', 'logo_pnj.png');

// ---------------------------------------------------------------------------
// Utilitas gambar
// ---------------------------------------------------------------------------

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

function cropLogo(logo) {
    let minX = logo.width;
    let minY = logo.height;
    let maxX = -1;
    let maxY = -1;

    for (let y = 0; y < logo.height; y++) {
        for (let x = 0; x < logo.width; x++) {
            const index = (y * logo.width + x) << 2;
            const alpha = logo.data[index + 3];
            const hasColor = logo.data[index] < 245
                || logo.data[index + 1] < 245
                || logo.data[index + 2] < 245;
            if (alpha > 10 && hasColor) {
                minX = Math.min(minX, x);
                minY = Math.min(minY, y);
                maxX = Math.max(maxX, x);
                maxY = Math.max(maxY, y);
            }
        }
    }

    if (maxX < minX || maxY < minY) {
        throw new Error('Logo PNJ tidak memiliki area gambar yang dapat digunakan.');
    }

    const cropped = new PNG({ width: maxX - minX + 1, height: maxY - minY + 1 });
    PNG.bitblt(logo, cropped, minX, minY, cropped.width, cropped.height, 0, 0);
    return cropped;
}

function composeQrWithLogo(qrBuffer, logoBuffer) {
    const qr = PNG.sync.read(qrBuffer);
    const logo = cropLogo(PNG.sync.read(logoBuffer));
    const plateSize = Math.round(qr.width * 0.24);
    const logoMaxSize = Math.round(qr.width * 0.18);
    const scale = Math.min(logoMaxSize / logo.width, logoMaxSize / logo.height);
    const logoWidth = Math.max(1, Math.round(logo.width * scale));
    const logoHeight = Math.max(1, Math.round(logo.height * scale));
    const plateX = Math.floor((qr.width - plateSize) / 2);
    const plateY = Math.floor((qr.height - plateSize) / 2);
    const logoX = Math.floor((qr.width - logoWidth) / 2);
    const logoY = Math.floor((qr.height - logoHeight) / 2);

    for (let y = plateY; y < plateY + plateSize; y++) {
        for (let x = plateX; x < plateX + plateSize; x++) {
            const index = (y * qr.width + x) << 2;
            qr.data[index] = 255;
            qr.data[index + 1] = 255;
            qr.data[index + 2] = 255;
            qr.data[index + 3] = 255;
        }
    }

    for (let y = 0; y < logoHeight; y++) {
        for (let x = 0; x < logoWidth; x++) {
            const sourceX = Math.min(logo.width - 1, Math.floor(x / scale));
            const sourceY = Math.min(logo.height - 1, Math.floor(y / scale));
            const sourceIndex = (sourceY * logo.width + sourceX) << 2;
            const targetIndex = ((logoY + y) * qr.width + logoX + x) << 2;
            const alpha = logo.data[sourceIndex + 3] / 255;

            for (let channel = 0; channel < 3; channel++) {
                qr.data[targetIndex + channel] = Math.round(
                    logo.data[sourceIndex + channel] * alpha
                    + qr.data[targetIndex + channel] * (1 - alpha)
                );
            }
            qr.data[targetIndex + 3] = 255;
        }
    }

    return PNG.sync.write(qr);
}

async function createBrandedQr(verifyUrl, logoPath = PNJ_LOGO_PATH) {
    if (!fs.existsSync(logoPath)) {
        throw new Error(`Logo PNJ tidak ditemukan: ${logoPath}`);
    }

    const qrBuffer = await QRCode.toBuffer(verifyUrl, {
        type: 'png',
        errorCorrectionLevel: 'H',
        margin: 4,
        width: 500,
        color: {
            dark: '#0C7D9E',
            light: '#FFFFFF',
        },
    });

    return composeQrWithLogo(qrBuffer, fs.readFileSync(logoPath));
}

// ---------------------------------------------------------------------------
// Geometri penanda
// ---------------------------------------------------------------------------

function normalizeRotationDeg(value) {
    if (!Number.isFinite(value)) return 0;
    const deg = ((value % 360) + 360) % 360;
    const snapped = (Math.round(deg / 90) * 90) % 360;
    const diff = Math.min(Math.abs(deg - snapped), 360 - Math.abs(deg - snapped));
    return diff <= 2 ? snapped : 0;
}

function unionOf(boxes) {
    const valid = boxes.filter((b) => b && Number.isFinite(b.x) && Number.isFinite(b.y) && b.w > 0 && b.h > 0);
    if (!valid.length) return null;

    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    for (const b of valid) {
        minX = Math.min(minX, b.x);
        minY = Math.min(minY, b.y);
        maxX = Math.max(maxX, b.x + b.w);
        maxY = Math.max(maxY, b.y + b.h);
    }
    return { x: minX, y: minY, w: maxX - minX, h: maxY - minY };
}

/** sin/cos eksak untuk kelipatan 90° (menghindari noise floating point). */
function trig(rotation) {
    const deg = ((rotation % 360) + 360) % 360;
    if (deg === 90) return { cos: 0, sin: 1 };
    if (deg === 180) return { cos: -1, sin: 0 };
    if (deg === 270) return { cos: 0, sin: -1 };
    return { cos: 1, sin: 0 };
}

/** Titik pada frame lokal penanda -> koordinat halaman. */
function localToPage(frame, u, v) {
    const { cos, sin } = trig(frame.rotation);
    return {
        x: frame.x + u * cos - v * sin,
        y: frame.y + u * sin + v * cos,
    };
}

function drawnBounds(opts) {
    const angle = opts.rotate && typeof opts.rotate.angle === 'number' ? opts.rotate.angle : 0;
    const { cos, sin } = trig(angle);
    const w = opts.width || 0;
    const h = opts.height || 0;
    const pts = [[0, 0], [w, 0], [w, h], [0, h]].map(([u, v]) => ({
        x: opts.x + u * cos - v * sin,
        y: opts.y + u * sin + v * cos,
    }));
    return {
        minX: Math.min(...pts.map((p) => p.x)),
        maxX: Math.max(...pts.map((p) => p.x)),
        minY: Math.min(...pts.map((p) => p.y)),
        maxY: Math.max(...pts.map((p) => p.y)),
    };
}

/** Geser gambar/teks agar seluruh badannya berada di dalam halaman. */
function clampDraw(page, opts) {
    const { width: pageW, height: pageH } = page.getSize();
    const b = drawnBounds(opts);
    let dx = 0;
    let dy = 0;
    if (b.minX < 0) dx = -b.minX;
    else if (b.maxX > pageW) dx = pageW - b.maxX;
    if (b.minY < 0) dy = -b.minY;
    else if (b.maxY > pageH) dy = pageH - b.maxY;
    return { ...opts, x: opts.x + dx, y: opts.y + dy };
}

/**
 * Normalisasi data penanda dari sesi. Draft lama (coord_version < 2) memakai
 * skema koordinat yang meleset 4pt di x dan 12pt di y.
 */
function normalizeMarker(raw, key, pageCount) {
    if (!raw || typeof raw !== 'object') return null;
    if (!Number.isFinite(raw.x) || !Number.isFinite(raw.y)) return null;

    let pageIndex = Number.isFinite(raw.pageIndex)
        ? raw.pageIndex
        : (Number.isFinite(raw.page) ? raw.page - 1 : 0);
    pageIndex = Math.max(0, Math.min(Math.max(0, pageCount - 1), pageIndex));

    const version = Number.isFinite(raw.coord_version) ? raw.coord_version : 1;
    const fallbackSize = Number.isFinite(raw.font_size)
        ? raw.font_size
        : (Number.isFinite(raw.height) ? raw.height : 11);
    const fontSize = Math.max(4, Math.min(72, fallbackSize));
    const rotation = normalizeRotationDeg(raw.rotation);
    const defaultWidth = DEFAULT_MARKER_WIDTH[key] || 60;

    if (version < 2) {
        // Skema lama: x kurang 4pt dan y berada 12pt di atas baseline asli.
        const baseline = raw.y - 12;
        const x = raw.x + 4;
        const width = Number.isFinite(raw.width) && raw.width > 0 && raw.width < 100
            ? raw.width
            : defaultWidth * (fontSize / 11);
        const box = {
            x: x - 1.5,
            y: baseline - 0.22 * fontSize - 1.5,
            w: width + 3,
            h: fontSize + 3,
        };
        const frame = { x, y: baseline, rotation: 0, length: width, font_size: fontSize };
        return {
            key,
            pageIndex,
            frame,
            cover: box,
            segments: [{ ...frame, box }],
            legacy: true,
        };
    }

    const width = Number.isFinite(raw.width) && raw.width > 0 ? raw.width : defaultWidth;
    const rawFrame = raw.frame && Number.isFinite(raw.frame.x) && Number.isFinite(raw.frame.y)
        ? raw.frame
        : {};

    const frame = {
        x: rawFrame.x !== undefined ? rawFrame.x : raw.x,
        y: rawFrame.y !== undefined ? rawFrame.y : raw.y,
        rotation: normalizeRotationDeg(rawFrame.rotation !== undefined ? rawFrame.rotation : rotation),
        length: Number.isFinite(rawFrame.length) && rawFrame.length > 0 ? rawFrame.length : width,
        font_size: Number.isFinite(rawFrame.font_size) ? rawFrame.font_size : fontSize,
    };

    const segments = Array.isArray(raw.segments)
        ? raw.segments
            .filter((s) => s && s.box && Number.isFinite(s.box.x) && Number.isFinite(s.box.y) && s.box.w > 0 && s.box.h > 0)
            .map((s) => ({
                x: Number.isFinite(s.x) ? s.x : frame.x,
                y: Number.isFinite(s.y) ? s.y : frame.y,
                rotation: normalizeRotationDeg(s.rotation),
                length: Number.isFinite(s.length) ? s.length : frame.length,
                font_size: Number.isFinite(s.font_size) ? s.font_size : frame.font_size,
                box: { x: s.box.x, y: s.box.y, w: s.box.w, h: s.box.h },
            }))
        : [];

    let cover = null;
    if (Number.isFinite(raw.cover_x) && Number.isFinite(raw.cover_y) && raw.cover_w > 0 && raw.cover_h > 0) {
        cover = { x: raw.cover_x, y: raw.cover_y, w: raw.cover_w, h: raw.cover_h };
    }
    if (!cover) {
        cover = unionOf(segments.map((s) => s.box)) || {
            x: frame.x,
            y: frame.y - frame.font_size,
            w: frame.length,
            h: frame.font_size * 1.2,
        };
    }
    if (!segments.length) {
        segments.push({ ...frame, box: cover });
    }

    return { key, pageIndex, frame, cover, segments, legacy: false };
}

// ---------------------------------------------------------------------------
// Penggambaran
// ---------------------------------------------------------------------------

function drawCover(page, marker) {
    const { width: pageW, height: pageH } = page.getSize();
    const boxes = marker.segments.length ? marker.segments.map((s) => s.box) : [marker.cover];

    for (const box of boxes) {
        const x = Math.max(0, box.x);
        const y = Math.max(0, box.y);
        const w = Math.min(box.x + box.w, pageW) - x;
        const h = Math.min(box.y + box.h, pageH) - y;
        if (!(w > 0) || !(h > 0)) continue;
        page.drawRectangle({ x, y, width: w, height: h, color: rgb(1, 1, 1) });
    }
}

function drawSignature(page, marker, sigImage, signerName, boldFont) {
    const frame = marker.frame;
    const fontSize = frame.font_size || 11;

    if (sigImage) {
        const padding = Math.max(1, fontSize * 0.12);
        const maxW = Math.max(1, Math.min(SIGNATURE_MAX_W, frame.length - padding * 2));
        const maxH = Math.min(SIGNATURE_MAX_H, Math.max(12, fontSize * 1.8));
        const scale = Math.min(maxW / sigImage.width, maxH / sigImage.height);
        const sigW = sigImage.width * scale;
        const sigH = sigImage.height * scale;

        const u = (frame.length - sigW) / 2;
        const v = -sigH - padding;
        const p = localToPage(frame, u, v);

        page.drawImage(sigImage, clampDraw(page, {
            x: p.x,
            y: p.y,
            width: sigW,
            height: sigH,
            rotate: degrees(frame.rotation),
        }));
        return;
    }

    const size = Math.max(8, Math.min(12, fontSize));
    const textWidth = boldFont.widthOfTextAtSize(signerName, size);
    const u = Math.max(0, (frame.length - textWidth) / 2);
    const p = localToPage(frame, u, -size * 0.15);

    page.drawText(signerName, clampDraw(page, {
        x: p.x,
        y: p.y,
        width: textWidth,
        height: size,
        rotate: degrees(frame.rotation),
        size,
        font: boldFont,
        color: rgb(0.05, 0.49, 0.62),
    }));
}

function drawLetterNumber(page, marker, letterNumber, font) {
    if (!letterNumber) return;
    const frame = marker.frame;
    const fontSize = Math.max(7, Math.min(16, frame.font_size || 11));
    const width = font.widthOfTextAtSize(letterNumber, fontSize);
    const point = localToPage(frame, Math.max(0, (frame.length - width) / 2), -fontSize * 0.15);
    page.drawText(letterNumber, clampDraw(page, {
        x: point.x,
        y: point.y,
        width,
        height: fontSize,
        rotate: degrees(frame.rotation),
        size: fontSize,
        font,
        color: rgb(0.05, 0.07, 0.1),
    }));
}

function drawQr(page, marker, qrImage, trackingCode, fonts) {
    if (!qrImage) return;

    const frame = marker.frame;
    const fontSize = frame.font_size || 11;
    const size = Math.max(QR_MIN, Math.min(QR_MAX, Math.max(frame.length, QR_MIN)));

    const u = (frame.length - size) / 2;
    const v = -0.22 * fontSize;
    const p = localToPage(frame, u, v);

    page.drawImage(qrImage, clampDraw(page, {
        x: p.x,
        y: p.y,
        width: size,
        height: size,
        rotate: degrees(frame.rotation),
    }));

    const title = 'Validasi PNJ TTE';
    const titleSize = 7;
    const titleWidth = fonts.bold.widthOfTextAtSize(title, titleSize);
    const titlePoint = localToPage(frame, u + (size - titleWidth) / 2, v - 9);
    page.drawText(title, {
        x: titlePoint.x,
        y: titlePoint.y,
        size: titleSize,
        font: fonts.bold,
        color: rgb(0.05, 0.49, 0.62),
        rotate: degrees(frame.rotation),
    });

    const codeSize = 6.5;
    const codeWidth = fonts.regular.widthOfTextAtSize(trackingCode, codeSize);
    const codePoint = localToPage(frame, u + (size - codeWidth) / 2, v - 17);
    page.drawText(trackingCode, {
        x: codePoint.x,
        y: codePoint.y,
        size: codeSize,
        font: fonts.regular,
        color: rgb(0.39, 0.45, 0.55),
        rotate: degrees(frame.rotation),
    });
}

// ---------------------------------------------------------------------------

async function stampPdf() {
    const args = process.argv.slice(2);
    if (args.length < 8) {
        console.error('Usage: node stamp_pdf.js <sourcePdf> <outputPdf> <sigImage> <signerName> <signerNim> <trackingCode> <position> <targetPage> [markerJson]');
        process.exit(1);
    }

    const [sourcePdfPath, outputPdfPath, sigImagePath, signerName, signerNim, trackingCode, position, targetPage, markerJson, letterNumber = ''] = args;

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
                if (parsed && Object.keys(parsed).length) {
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
        const qrImage = await pdfDoc.embedPng(await createBrandedQr(verifyUrl));

        const ttdEntry = markers && Object.entries(markers).find(([key]) => key.startsWith('ttd_'));
        const ttdMarker = ttdEntry ? normalizeMarker(ttdEntry[1], ttdEntry[0], pageCount) : null;
        const qrMarker = normalizeMarker(markers && markers.qr_verifikasi, 'qr_verifikasi', pageCount);
        const letterNumberMarker = normalizeMarker(markers && markers.nomor_surat, 'nomor_surat', pageCount);

        if (ttdMarker || qrMarker || letterNumberMarker) {
            // ==========================================
            // MODE A: PENEMPATAN BERDASARKAN PENANDA
            // ==========================================

            // TAHAP 1: tutup teks penanda lebih dulu agar tidak menimpa gambar.
            for (const marker of [ttdMarker, qrMarker, letterNumberMarker]) {
                if (marker) drawCover(pages[marker.pageIndex], marker);
            }

            // TAHAP 2: tanda tangan pada frame {{ttd_saya}}
            if (ttdMarker) {
                drawSignature(pages[ttdMarker.pageIndex], ttdMarker, sigImage, signerName, helveticaBold);
            }

            // TAHAP 3: QR & teks verifikasi pada frame {{qr_verifikasi}}
            if (qrMarker) {
                drawQr(pages[qrMarker.pageIndex], qrMarker, qrImage, trackingCode, {
                    regular: helvetica,
                    bold: helveticaBold,
                });
            }
            if (letterNumberMarker) {
                drawLetterNumber(pages[letterNumberMarker.pageIndex], letterNumberMarker, letterNumber, helvetica);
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

if (require.main === module) {
    stampPdf();
}

module.exports = { composeQrWithLogo, createBrandedQr };
