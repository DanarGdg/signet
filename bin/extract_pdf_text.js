'use strict';

/**
 * extract_pdf_text.js — Ekstraksi teks dari PDF menggunakan pdf2json
 * untuk kebutuhan identifikasi Kode Pengajuan / Nomor Surat Resmi / URL QR
 * pada layanan Verifikasi Dokumen publik.
 */

const fs = require('fs');
const PDFParser = require('pdf2json');

function decodeRun(value) {
    if (value === undefined || value === null) return '';
    let out = String(value);
    try {
        if (/%[0-9A-Fa-f]{2}/.test(out)) out = decodeURIComponent(out);
    } catch (e) {
        // Biarkan apa adanya jika encoding tidak valid
    }
    return out;
}

function normalizeText(text) {
    return text
        .replace(/[\u200B-\u200D\uFEFF\u00AD\u2060]/g, '')
        .replace(/\u00A0/g, ' ');
}

function emit(payload, exitCode = 0) {
    process.stdout.write(JSON.stringify(payload) + '\n');
    if (exitCode !== 0) process.exit(exitCode);
}

const pdfPath = process.argv[2];
if (!pdfPath || !fs.existsSync(pdfPath)) {
    emit({ status: 'error', code: 'file_not_found', message: 'File PDF tidak ditemukan.', text: '', lines: [] }, 1);
}

const parser = new PDFParser(null, 1);

parser.on('pdfParser_dataError', (errData) => {
    const msg = (errData && errData.parserError) ? String(errData.parserError) : 'Gagal membaca berkas PDF.';
    emit({ status: 'error', code: 'parse_error', message: msg, text: '', lines: [] }, 1);
});

parser.on('pdfParser_dataReady', (pdfData) => {
    try {
        const pages = Array.isArray(pdfData && pdfData.Pages) ? pdfData.Pages : [];
        const lines = [];

        for (const page of pages) {
            const texts = Array.isArray(page.Texts) ? page.Texts : [];
            const rowBuckets = [];

            for (const t of texts) {
                const runs = Array.isArray(t.R) ? t.R : [];
                let runText = '';
                for (const run of runs) {
                    runText += decodeRun(run && run.T);
                }
                runText = normalizeText(runText).trim();
                if (!runText) continue;

                const yForm = Number(t.y) || 0;
                const xForm = Number(t.x) || 0;

                let bucket = rowBuckets.find((b) => Math.abs(b.y - yForm) <= 0.35);
                if (!bucket) {
                    bucket = { y: yForm, items: [] };
                    rowBuckets.push(bucket);
                }
                bucket.items.push({ x: xForm, text: runText });
            }

            rowBuckets.sort((a, b) => a.y - b.y);
            for (const bucket of rowBuckets) {
                bucket.items.sort((a, b) => a.x - b.x);
                const lineText = bucket.items.map((i) => i.text).join(' ').replace(/\s+/g, ' ').trim();
                if (lineText) {
                    lines.push(lineText);
                }
            }
        }

        emit({
            status: 'ok',
            total_pages: pages.length,
            text: lines.join('\n'),
            lines,
        });
    } catch (e) {
        emit({ status: 'error', code: 'extract_failed', message: e.message || 'Ekstraksi teks gagal.', text: '', lines: [] }, 1);
    }
});

parser.loadPDF(pdfPath);
