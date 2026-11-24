const fs = require('fs');
const PDFParser = require('pdf2json');
const { PDFDocument } = require('pdf-lib');

async function scanMarkers() {
    const args = process.argv.slice(2);
    if (args.length < 1) {
        console.error(JSON.stringify({ status: 'error', message: 'Usage: node scan_markers.js <pdfPath>' }));
        process.exit(1);
    }

    const pdfPath = args[0];
    if (!fs.existsSync(pdfPath)) {
        console.error(JSON.stringify({ status: 'error', message: 'File not found' }));
        process.exit(1);
    }

    let pdfBytes = fs.readFileSync(pdfPath);

    // If PDF has malformed xref table, try repairing with pdf-lib first
    let fileToParse = pdfPath;
    let tempRepaired = null;
    try {
        const doc = await PDFDocument.load(pdfBytes, { ignoreEncryption: true });
        // Document loads, we can also ensure standard xref by resaving if needed
    } catch (e) {
        // Ignore load error here, let pdfParser handle it
    }

    const pdfParser = new PDFParser();

    pdfParser.on('pdfParser_dataError', async (errData) => {
        // Attempt recovery with pdf-lib resave if xref header issue
        try {
            const doc = await PDFDocument.load(pdfBytes, { ignoreEncryption: true });
            const savedBytes = await doc.save();
            tempRepaired = pdfPath + '.repaired.tmp';
            fs.writeFileSync(tempRepaired, savedBytes);

            const retryParser = new PDFParser();
            retryParser.on('pdfParser_dataError', (e) => {
                cleanup();
                console.log(JSON.stringify({
                    status: 'success',
                    has_markers: false,
                    markers: {},
                    missing: ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                    message: 'Could not parse PDF text: ' + (e.parserError || 'Unknown error')
                }));
                process.exit(0);
            });
            retryParser.on('pdfParser_dataReady', (data) => {
                cleanup();
                processPdfData(data);
            });
            retryParser.loadPDF(tempRepaired);
        } catch (recoverErr) {
            cleanup();
            console.log(JSON.stringify({
                status: 'success',
                has_markers: false,
                markers: {},
                missing: ['{{ttd_saya}}', '{{qr_verifikasi}}'],
                message: 'Failed to parse PDF'
            }));
            process.exit(0);
        }
    });

    function cleanup() {
        if (tempRepaired && fs.existsSync(tempRepaired)) {
            try { fs.unlinkSync(tempRepaired); } catch (e) {}
        }
    }

    pdfParser.on('pdfParser_dataReady', (pdfData) => {
        cleanup();
        processPdfData(pdfData);
    });

    function processPdfData(pdfData) {
        let ttdMarker = null;
        let qrMarker = null;
        let ttdDosenMarker = null;
        let ttdKaprodiMarker = null;
        let ttdKajurMarker = null;

        if (pdfData && pdfData.Pages) {
            pdfData.Pages.forEach((page, pageIdx) => {
                const pageHeightPt = page.Height * 16;
                const pageWidthPt = page.Width * 16;

                if (!page.Texts) return;

                page.Texts.forEach(t => {
                    if (!t.R || !t.R[0] || !t.R[0].T) return;
                    let text = '';
                    try {
                        text = decodeURIComponent(t.R[0].T);
                    } catch (e) {
                        text = t.R[0].T;
                    }

                    const xPt = t.x * 16;
                    const yPt = pageHeightPt - (t.y * 16);
                    // In pdf2json, t.w is font-metric specific. Bounding realistically:
                    const estimatedW = Math.max(65, Math.min(100, (t.w || 40) * 1.2));

                    // Match {{ttd_saya}}
                    if (!ttdMarker && (text.includes('{{ttd_saya}}') || text.includes('ttd_saya'))) {
                        ttdMarker = {
                            page: pageIdx + 1, // 1-indexed
                            pageIndex: pageIdx,
                            x: Math.round(xPt * 100) / 100,
                            y: Math.round(yPt * 100) / 100,
                            width: 85,
                            height: 24,
                            matched_text: text
                        };
                    }

                    // Match {{qr_verifikasi}}
                    if (!qrMarker && (text.includes('{{qr_verifikasi}}') || text.includes('qr_verifikasi'))) {
                        qrMarker = {
                            page: pageIdx + 1, // 1-indexed
                            pageIndex: pageIdx,
                            x: Math.round(xPt * 100) / 100,
                            y: Math.round(yPt * 100) / 100,
                            width: 85,
                            height: 70,
                            matched_text: text
                        };
                    }

                    // Match {{ttd_dosen}}
                    if (!ttdDosenMarker && (text.includes('{{ttd_dosen}}') || text.includes('ttd_dosen'))) {
                        ttdDosenMarker = {
                            page: pageIdx + 1,
                            pageIndex: pageIdx,
                            x: Math.round(xPt * 100) / 100,
                            y: Math.round(yPt * 100) / 100,
                            width: 85,
                            height: 24,
                            matched_text: text
                        };
                    }

                    // Match {{ttd_kaprodi}}
                    if (!ttdKaprodiMarker && (text.includes('{{ttd_kaprodi}}') || text.includes('ttd_kaprodi'))) {
                        ttdKaprodiMarker = {
                            page: pageIdx + 1,
                            pageIndex: pageIdx,
                            x: Math.round(xPt * 100) / 100,
                            y: Math.round(yPt * 100) / 100,
                            width: 85,
                            height: 24,
                            matched_text: text
                        };
                    }

                    // Match {{ttd_kajur}}
                    if (!ttdKajurMarker && (text.includes('{{ttd_kajur}}') || text.includes('ttd_kajur'))) {
                        ttdKajurMarker = {
                            page: pageIdx + 1,
                            pageIndex: pageIdx,
                            x: Math.round(xPt * 100) / 100,
                            y: Math.round(yPt * 100) / 100,
                            width: 85,
                            height: 24,
                            matched_text: text
                        };
                    }
                });
            });
        }

        const missing = [];
        if (!ttdMarker) missing.push('{{ttd_saya}}');
        if (!qrMarker) missing.push('{{qr_verifikasi}}');

        const result = {
            status: 'success',
            has_markers: (ttdMarker !== null && qrMarker !== null),
            has_ttd: ttdMarker !== null,
            has_qr: qrMarker !== null,
            markers: {
                ttd_saya: ttdMarker,
                qr_verifikasi: qrMarker,
                ttd_dosen: ttdDosenMarker,
                ttd_kaprodi: ttdKaprodiMarker,
                ttd_kajur: ttdKajurMarker
            },
            missing: missing,
            total_pages: pdfData.Pages ? pdfData.Pages.length : 1
        };

        console.log(JSON.stringify(result));
    }

    pdfParser.loadPDF(fileToParse);
}

scanMarkers();
