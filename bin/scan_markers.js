'use strict';

/**
 * scan_markers.js — Deteksi penanda {{ttd}} dan {{qr_verifikasi}} di dalam PDF.
 *
 * Prinsip:
 *  - pdf2json memecah teks menjadi item/run dengan cara yang tidak bisa diprediksi
 *    (satu item per baris, per kata, per karakter, atau per glyph karena kerning).
 *    Karena itu semua run digabung ulang, item dikelompokkan per baris, lalu
 *    pencocokan dilakukan tanpa peduli spasi.
 *  - Koordinat pdf2json memakai satuan grid 1/16 pt dengan offset 0.25 (x) dan
 *    0.75 (y). Tanpa offset ini posisi penanda meleset 4pt / 12pt.
 *  - Setiap penanda menghasilkan satu "segment" berisi frame lokal (titik awal
 *    baseline, arah baca/rotasi, panjang, ukuran font) plus kotak penutup
 *    (axis-aligned) supaya bin/stamp_pdf.js bisa menggambar presisi.
 *
 * Output JSON (stdout, satu baris):
 * {
 *   status, has_markers, has_ttd, has_qr, markers, missing, total_pages,
 *   coord_version, message?
 * }
 */

const fs = require('fs');
const PDFParser = require('pdf2json');
const { PDFDocument, StandardFonts } = require('pdf-lib');

const GRID = 16;              // 1 grid unit pdf2json = 1/16 pt
const X_OFFSET = 0.25;        // offset grid pada t.x
const Y_OFFSET = 0.75;        // offset grid pada t.y (= 12pt ascent tetap)
const COORD_VERSION = 2;
const COVER_PAD = 1.5;        // padding kotak penutup (pt)
const GLYPH_DESCENT = -0.22;  // relatif terhadap font size
const GLYPH_ASCENT = 0.78;

const DEFAULT_TOKENS = [
    ['ttd', '{{ttd}}'],
    ['qr_verifikasi', '{{qr_verifikasi}}'],
];
let TOKENS = DEFAULT_TOKENS;
let DISCOVER_TTD_MODE = false;
let STRICT_TTD_MODE = false;

const round2 = (n) => Math.round(n * 100) / 100;

let FONTS = null;

async function loadFonts() {
    if (FONTS) return FONTS;
    const scratch = await PDFDocument.create();
    FONTS = await Promise.all([
        StandardFonts.Helvetica,
        StandardFonts.HelveticaBold,
        StandardFonts.TimesRoman,
        StandardFonts.TimesRomanBold,
        StandardFonts.Courier,
        StandardFonts.CourierBold,
    ].map((name) => scratch.embedFont(name)));
    return FONTS;
}

function emit(payload, exitCode = 0) {
    process.stdout.write(JSON.stringify(payload) + '\n');
    if (exitCode !== 0) process.exit(exitCode);
}

function emitError(message, code = 'error') {
    emit({
        status: 'error',
        code,
        has_markers: false,
        has_ttd: false,
        has_qr: false,
        markers: { ttd: null, qr_verifikasi: null },
        missing: ['{{ttd}}'],
        total_pages: 0,
        coord_version: COORD_VERSION,
        message,
    }, 1);
}

function describeError(err) {
    if (!err) return 'Unknown error';
    if (typeof err === 'string') return err;
    if (err.parserError) return String(err.parserError);
    if (err.message) return String(err.message);
    try {
        return JSON.stringify(err);
    } catch (e) {
        return String(err);
    }
}

// ---------------------------------------------------------------------------
// Ekstraksi teks
// ---------------------------------------------------------------------------

function decodeRun(value) {
    if (value === undefined || value === null) return '';
    let out = String(value);
    try {
        if (/%[0-9A-Fa-f]{2}/.test(out)) out = decodeURIComponent(out);
    } catch (e) {
        // biarkan apa adanya kalau encoding rusak
    }
    return out;
}

function normalizeText(text) {
    return text
        .replace(/[\u200B-\u200D\uFEFF\u00AD\u2060]/g, '')
        .replace(/\u00A0/g, ' ');
}

function normalizeRotation(runs) {
    let raw = null;
    for (const run of runs) {
        if (run && typeof run.RA === 'number' && run.RA !== 0) {
            raw = run.RA;
            break;
        }
    }
    if (raw === null) return { rotation: 0, warning: null };

    const deg = ((raw % 360) + 360) % 360;
    const snapped = (Math.round(deg / 90) * 90) % 360;
    const diff = Math.min(Math.abs(deg - snapped), 360 - Math.abs(deg - snapped));
    if (diff <= 2) return { rotation: snapped, warning: null };
    return { rotation: 0, warning: `rotasi ${raw} derajat tidak didukung, dianggap 0` };
}

function estimateFontSize(wPt, text) {
    if (!(wPt > 0) || !text) return 11;
    let best = 0;
    for (const font of FONTS) {
        try {
            const unit = font.widthOfTextAtSize(text, 1);
            if (unit > 0) best = Math.max(best, wPt / unit);
        } catch (e) {
            // font tidak mendukung karakter ini
        }
    }
    if (!(best >= 3) || best > 96) return 11;
    return best;
}

function collectItems(page, pageHeightPt) {
    const items = [];
    const warnings = [];

    for (const t of page.Texts || []) {
        const runs = Array.isArray(t.R) ? t.R : [];
        if (!runs.length) continue;

        let text = '';
        for (const run of runs) text += decodeRun(run && run.T);
        text = normalizeText(text);
        if (!text.trim()) continue;

        const first = runs[0] || {};
        const ts = Array.isArray(first.TS) ? first.TS : [];
        const rawSize = typeof ts[1] === 'number' ? ts[1] : 0;
        const isBold = !!ts[2];

        const wPt = Number(t.w) || 0;
        // pdf2json menambahkan 3pt (dan +1pt lagi untuk bold ukuran >= 10pt)
        // ke nilai TS[1]; nilai asli dikembalikan di sini.
        let fontSize = rawSize > 0 ? rawSize - (isBold && rawSize > 12 ? 4 : 3) : 0;
        if (!(fontSize >= 3) || fontSize > 96) fontSize = estimateFontSize(wPt, text);

        const rotInfo = normalizeRotation(runs);
        if (rotInfo.warning) warnings.push(rotInfo.warning);

        items.push({
            text,
            xPt: (Number(t.x) + X_OFFSET) * GRID,
            baseline: pageHeightPt - (Number(t.y) + Y_OFFSET) * GRID,
            wPt,
            yForm: Number(t.y) || 0,
            fontSize,
            rotation: rotInfo.rotation,
        });
    }

    // pdf2json kadang menduplikasi item yang sama
    const seen = new Set();
    const unique = [];
    for (const item of items) {
        const key = [item.text, item.xPt.toFixed(2), item.baseline.toFixed(2), item.wPt.toFixed(2)].join('|');
        if (seen.has(key)) continue;
        seen.add(key);
        unique.push(item);
    }

    return { items: unique, warnings };
}

function buildLines(items) {
    const sorted = items.slice().sort((a, b) => (a.yForm - b.yForm) || (a.xPt - b.xPt));
    const lines = [];

    for (const item of sorted) {
        let line = null;
        for (const candidate of lines) {
            if (Math.abs(candidate.yForm - item.yForm) <= 0.35) {
                line = candidate;
                break;
            }
        }
        if (!line) {
            line = { yForm: item.yForm, items: [] };
            lines.push(line);
        }
        line.items.push(item);
    }

    for (const line of lines) {
        line.items.sort((a, b) => a.xPt - b.xPt);
    }
    return lines;
}

/**
 * Gabungkan item satu baris menjadi satu string, sambil menyimpan peta
 * karakter -> (item, index) agar posisi tiap huruf bisa dilacak.
 * Spasi disisipkan hanya bila jarak antar item memang lebar.
 */
function buildLineText(items) {
    let text = '';
    const map = [];
    let prev = null;

    for (const item of items) {
        if (prev) {
            const sameDirection = prev.rotation === item.rotation;
            const gap = item.xPt - (prev.xPt + prev.wPt);
            const threshold = Math.max(1.5, Math.min(6, (item.fontSize || 10) * 0.3));
            const endsWithSpace = /\s$/.test(text);
            const startsWithSpace = /^\s/.test(item.text);
            if (sameDirection && prev.rotation === 0 && gap > threshold && !endsWithSpace && !startsWithSpace) {
                text += ' ';
                map.push(null);
            }
        }
        for (let i = 0; i < item.text.length; i++) {
            text += item.text[i];
            map.push({ item, idx: i });
        }
        prev = item;
    }

    return { text, map };
}

function buildPageText(lines) {
    let text = '';
    const map = [];

    for (const line of lines) {
        for (let i = 0; i < line.built.text.length; i++) {
            text += line.built.text[i];
            map.push(line.built.map[i]);
        }
        text += '\n';
        map.push(null);
    }

    return { text, map };
}

/** Hapus seluruh whitespace, simpan indeks aslinya. */
function compactOf(text) {
    let compact = '';
    const positions = [];
    for (let i = 0; i < text.length; i++) {
        if (!/\s/.test(text[i])) {
            compact += text[i];
            positions.push(i);
        }
    }
    return { compact, positions };
}

function findToken(built, token) {
    if (!built || !built.text) return null;
    const { compact, positions } = compactOf(built.text);
    const idx = compact.indexOf(token);
    if (idx < 0) return null;

    // Sertakan awalan '$' opsional pada baris yang sama (pola template ${{...}})
    const hasDollarPrefix = idx > 0
        && compact[idx - 1] === '$'
        && !/\n/.test(built.text.slice(positions[idx - 1], positions[idx]));
    const effectiveIdx = hasDollarPrefix ? idx - 1 : idx;

    const start = positions[effectiveIdx];
    const end = positions[idx + token.length - 1];
    if (start === undefined || end === undefined) return null;

    const entries = [];
    for (let i = start; i <= end; i++) {
        if (built.map[i]) entries.push(built.map[i]);
    }
    if (!entries.length) return null;

    return { entries, matchedText: built.text.slice(start, end + 1) };
}

/** Kelompokkan karakter hasil match menjadi potongan kontigu per item. */
function toPieces(entries) {
    const pieces = [];
    for (const entry of entries) {
        const last = pieces[pieces.length - 1];
        if (last && last.item === entry.item && entry.idx === last.i1 + 1) {
            last.i1 = entry.idx;
        } else {
            pieces.push({ item: entry.item, i0: entry.idx, i1: entry.idx });
        }
    }
    return pieces;
}

/**
 * Pastikan match lintas-baris masih wajar (tidak menyambung teks yang
 * letaknya berjauhan di halaman yang sama).
 */
function isPlausible(match) {
    const items = [];
    for (const entry of match.entries) {
        if (!items.includes(entry.item)) items.push(entry.item);
    }
    if (items.length < 2) return true;

    const base = items[0];
    const fontSize = base.fontSize || 11;
    for (let i = 1; i < items.length; i++) {
        if (items[i].rotation !== base.rotation) return false;
        if (base.rotation === 0 && Math.abs(items[i].baseline - base.baseline) > 4.5 * fontSize) {
            return false;
        }
    }
    return true;
}

// ---------------------------------------------------------------------------
// Pengukuran & geometri
// ---------------------------------------------------------------------------

/**
 * Perkiraan lebar teks di dalam satu item. Font asli tidak diketahui
 * (bisa subset), jadi dipilih font standar yang paling mendekati lebar item
 * lalu diskalakan ke lebar asli dari pdf2json.
 */
function measure(item, str) {
    if (!str) return 0;
    const size = item.fontSize || 11;
    const target = item.wPt;

    if (!(target > 0) || !item.text) {
        return str.length * size * 0.5;
    }

    let best = null;
    for (const font of FONTS) {
        let full = 0;
        try {
            full = font.widthOfTextAtSize(item.text, size);
        } catch (e) {
            continue;
        }
        if (!(full > 0)) continue;
        const diff = Math.abs(full - target);
        if (!best || diff < best.diff) best = { font, diff, full };
    }

    if (!best) return (str.length / Math.max(1, item.text.length)) * target;

    const scale = target / best.full;
    let width = 0;
    try {
        width = best.font.widthOfTextAtSize(str, size) * scale;
    } catch (e) {
        width = (str.length / Math.max(1, item.text.length)) * target;
    }
    return Number.isFinite(width) ? width : (str.length / Math.max(1, item.text.length)) * target;
}

/** Titik pada frame lokal item -> koordinat halaman (origin kiri-bawah). */
function toPage(item, u, v, rotation) {
    const rad = (rotation * Math.PI) / 180;
    const cos = Math.cos(rad);
    const sin = Math.sin(rad);
    return {
        x: item.xPt + u * cos - v * sin,
        y: item.baseline + u * sin + v * cos,
    };
}

function clampBox(box, pageWidthPt, pageHeightPt) {
    let { x, y, w, h } = box;
    if (!(w > 0) || !(h > 0)) return { x: 0, y: 0, w: 0, h: 0 };

    if (pageWidthPt > 0) {
        if (x < 0) { w += x; x = 0; }
        if (x + w > pageWidthPt) w = pageWidthPt - x;
    }
    if (pageHeightPt > 0) {
        if (y < 0) { h += y; y = 0; }
        if (y + h > pageHeightPt) h = pageHeightPt - y;
    }
    if (!(w > 0) || !(h > 0)) return { x: 0, y: 0, w: 0, h: 0 };

    return { x: round2(x), y: round2(y), w: round2(w), h: round2(h) };
}

function unionBoxes(boxes) {
    const valid = boxes.filter((b) => b && b.w > 0 && b.h > 0);
    if (!valid.length) return { x: 0, y: 0, w: 0, h: 0 };

    let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
    for (const b of valid) {
        minX = Math.min(minX, b.x);
        minY = Math.min(minY, b.y);
        maxX = Math.max(maxX, b.x + b.w);
        maxY = Math.max(maxY, b.y + b.h);
    }
    return { x: round2(minX), y: round2(minY), w: round2(maxX - minX), h: round2(maxY - minY) };
}

function buildSegment(piece, pageWidthPt, pageHeightPt) {
    const item = piece.item;
    const fontSize = item.fontSize || 11;
    const rotation = item.rotation || 0;

    const u0 = measure(item, item.text.slice(0, piece.i0));
    const u1 = measure(item, item.text.slice(0, piece.i1 + 1));
    const v0 = GLYPH_DESCENT * fontSize;
    const v1 = GLYPH_ASCENT * fontSize;

    const corners = [
        toPage(item, u0, v0, rotation),
        toPage(item, u1, v0, rotation),
        toPage(item, u1, v1, rotation),
        toPage(item, u0, v1, rotation),
    ];
    const xs = corners.map((c) => c.x);
    const ys = corners.map((c) => c.y);
    const minX = Math.min(...xs);
    const maxX = Math.max(...xs);
    const minY = Math.min(...ys);
    const maxY = Math.max(...ys);

    const box = clampBox({
        x: minX - COVER_PAD,
        y: minY - COVER_PAD,
        w: (maxX - minX) + COVER_PAD * 2,
        h: (maxY - minY) + COVER_PAD * 2,
    }, pageWidthPt, pageHeightPt);

    const origin = toPage(item, u0, 0, rotation);

    return {
        x: round2(origin.x),
        y: round2(origin.y),
        rotation,
        length: round2(Math.max(0, u1 - u0)),
        font_size: round2(fontSize),
        box,
    };
}

/**
 * Gabungkan segment yang bersebelahan pada baseline yang sama supaya kotak
 * penutup tidak berupa puluhan kotak kecil (kasus teks digambar per karakter).
 */
function mergeSegments(segments) {
    if (segments.length < 2) return segments;
    const merged = [];

    for (const seg of segments) {
        const last = merged[merged.length - 1];
        const adjacent = last
            && last.rotation === seg.rotation
            && Math.abs(last.box.y - seg.box.y) < 0.6
            && Math.abs(last.box.h - seg.box.h) < 0.6
            && (seg.box.x - (last.box.x + last.box.w)) < 4;

        if (!adjacent) {
            merged.push({ ...seg, box: { ...seg.box } });
            continue;
        }

        const right = Math.max(last.box.x + last.box.w, seg.box.x + seg.box.w);
        const bottom = Math.min(last.box.y, seg.box.y);
        const top = Math.max(last.box.y + last.box.h, seg.box.y + seg.box.h);
        last.box = {
            x: last.box.x,
            y: round2(bottom),
            w: round2(right - last.box.x),
            h: round2(top - bottom),
        };
        last.length = round2(last.length + seg.length);
    }

    return merged;
}

function buildMarkerRecord(match, pageIndex, pageWidthPt, pageHeightPt) {
    const pieces = toPieces(match.entries);
    const segments = mergeSegments(pieces.map((piece) => buildSegment(piece, pageWidthPt, pageHeightPt)));
    const first = segments[0];

    let width;
    const firstItem = pieces[0].item;
    const sameFrame = pieces.every(
        (p) => p.item.rotation === firstItem.rotation
            && Math.abs(p.item.baseline - firstItem.baseline) < 1
    );

    if (pieces.length === 1 || (sameFrame && firstItem.rotation === 0)) {
        const lastPiece = pieces[pieces.length - 1];
        const startU = measure(firstItem, firstItem.text.slice(0, pieces[0].i0));
        const endU = measure(lastPiece.item, lastPiece.item.text.slice(0, lastPiece.i1 + 1));
        const startX = firstItem.xPt + startU;
        const endX = lastPiece.item.xPt + endU;
        width = endX - startX;
    } else {
        width = first.length;
    }
    if (!(width > 0)) width = first.length || (firstItem.wPt || 0);

    const cover = unionBoxes(segments.map((s) => s.box));

    return {
        page: pageIndex + 1,
        pageIndex,
        x: first.x,
        y: first.y,
        width: round2(width),
        height: first.font_size,
        font_size: first.font_size,
        rotation: first.rotation,
        frame: {
            x: first.x,
            y: first.y,
            rotation: first.rotation,
            length: round2(width),
            font_size: first.font_size,
        },
        cover_x: cover.x,
        cover_y: cover.y,
        cover_w: cover.w,
        cover_h: cover.h,
        segments,
        matched_text: match.matchedText,
        coord_version: COORD_VERSION,
    };
}

function hasWhiteStampCover(page, marker, pageHeightPt) {
    const box = {
        x: marker.cover_x,
        y: marker.cover_y,
        w: marker.cover_w,
        h: marker.cover_h,
    };

    return (page.Fills || []).some((fill) => {
        const isWhite = fill.clr === 1
            || (typeof fill.oc === 'string' && /^#?ffffff$/i.test(fill.oc));
        if (!isWhite) return false;

        const fillBox = {
            x: Number(fill.x) * GRID,
            y: pageHeightPt - (Number(fill.y) + Number(fill.h)) * GRID,
            w: Number(fill.w) * GRID,
            h: Number(fill.h) * GRID,
        };
        const tolerance = 2;
        return Math.abs(fillBox.x - box.x) <= tolerance
            && Math.abs(fillBox.y - box.y) <= tolerance
            && Math.abs(fillBox.w - box.w) <= tolerance
            && Math.abs(fillBox.h - box.h) <= tolerance;
    });
}

// ---------------------------------------------------------------------------
// Pemindaian per halaman
// ---------------------------------------------------------------------------

function collectTtdTokens(lines, pageBuilt) {
    const foundMap = new Map();
    const collectFromCompact = (compact) => {
        const matches = compact.match(/\{\{ttd(?:_[a-zA-Z0-9_]+)?\}\}/g) || [];
        for (const tok of matches) {
            const key = tok.slice(2, -2);
            if (!foundMap.has(key)) foundMap.set(key, tok);
        }
    };
    for (const entry of lines) {
        collectFromCompact(compactOf(entry.built.text).compact);
    }
    collectFromCompact(compactOf(pageBuilt.text).compact);
    return [...foundMap.entries()];
}

function scanPage(page, pageIndex) {
    const pageWidthPt = round2((Number(page.Width) || 0) * GRID);
    const pageHeightPt = round2((Number(page.Height) || 0) * GRID);

    const { items, warnings } = collectItems(page, pageHeightPt);
    if (!items.length) return { markers: {}, hiddenMarkers: [], warnings };

    const lines = buildLines(items).map((line) => ({ line, built: buildLineText(line.items) }));
    const pageBuilt = buildPageText(lines);

    let tokensForPage;
    if (DISCOVER_TTD_MODE) {
        tokensForPage = collectTtdTokens(lines, pageBuilt);
    } else if (STRICT_TTD_MODE) {
        const merged = new Map(TOKENS);
        for (const [key, tok] of collectTtdTokens(lines, pageBuilt)) {
            if (!merged.has(key)) merged.set(key, tok);
        }
        tokensForPage = [...merged.entries()];
    } else {
        tokensForPage = TOKENS;
    }

    const hasNomorInTokens = tokensForPage.some(([key]) => key === 'nomor_surat');
    const tokensToScan = hasNomorInTokens
        ? tokensForPage
        : [...tokensForPage, ['nomor_surat', '{{nomor_surat}}']];

    const markers = {};
    const hiddenMarkers = [];
    let detectedNomorSurat = false;
    for (const [key, token] of tokensToScan) {
        let match = null;

        // 1) cari dalam satu baris (kasus normal)
        for (const entry of lines) {
            match = findToken(entry.built, token);
            if (match) break;
        }

        // 2) fallback: penanda terlipat ke baris berikutnya
        if (!match) {
            const pageMatch = findToken(pageBuilt, token);
            if (pageMatch && isPlausible(pageMatch)) match = pageMatch;
        }

        if (match) {
            const marker = buildMarkerRecord(match, pageIndex, pageWidthPt, pageHeightPt);
            const isImplicitNomorProbe = key === 'nomor_surat' && !hasNomorInTokens;
            if (hasWhiteStampCover(page, marker, pageHeightPt)) {
                if (!isImplicitNomorProbe) hiddenMarkers.push(key);
            } else if (isImplicitNomorProbe) {
                detectedNomorSurat = true;
            } else {
                markers[key] = marker;
            }
        }
    }

    return { markers, hiddenMarkers, detectedNomorSurat, warnings };
}

// ---------------------------------------------------------------------------
// Parsing PDF (dengan perbaikan xref lewat pdf-lib bila perlu)
// ---------------------------------------------------------------------------

function parsePdfFile(filePath) {
    return new Promise((resolve, reject) => {
        const parser = new PDFParser();
        parser.on('pdfParser_dataError', (err) => reject(err && err.parserError ? err.parserError : err));
        parser.on('pdfParser_dataReady', (data) => resolve(data));
        try {
            parser.loadPDF(filePath);
        } catch (err) {
            reject(err);
        }
    });
}

async function parseWithRepair(pdfPath, pdfBytes) {
    try {
        return await parsePdfFile(pdfPath);
    } catch (firstError) {
        // Sebagian PDF punya tabel xref rusak; pdf-lib bisa menuliskannya ulang.
        const doc = await PDFDocument.load(pdfBytes, { ignoreEncryption: true });
        const repairedPath = pdfPath + '.repaired.tmp';
        fs.writeFileSync(repairedPath, await doc.save());
        try {
            return await parsePdfFile(repairedPath);
        } finally {
            try { fs.unlinkSync(repairedPath); } catch (e) { /* abaikan */ }
        }
    }
}

// ---------------------------------------------------------------------------

async function main() {
    const pdfPath = process.argv[2];
    if (!pdfPath) return emitError('Usage: node scan_markers.js <pdfPath>', 'usage');
    if (!fs.existsSync(pdfPath)) return emitError('File PDF tidak ditemukan: ' + pdfPath, 'file_not_found');

    for (const arg of process.argv.slice(3)) {
        if (arg === '--discover-ttd') {
            DISCOVER_TTD_MODE = true;
            TOKENS = [];
        } else if (arg === '--strict-ttd') {
            STRICT_TTD_MODE = true;
        } else if (arg) {
            try {
                const encoded = arg.replace(/^base64:/, '');
                const requested = JSON.parse(Buffer.from(encoded, 'base64').toString('utf8'));
                if (!Array.isArray(requested) || requested.length === 0 || requested.length > 30) {
                    return emitError('Daftar penanda PDF tidak valid.', 'invalid_markers');
                }
                const names = new Set();
                TOKENS = requested.map((marker) => {
                    if (typeof marker !== 'string' || !/^\{\{[a-zA-Z0-9_]+\}\}$/.test(marker)) {
                        throw new Error('Format penanda PDF tidak valid.');
                    }
                    const key = marker.slice(2, -2);
                    if (names.has(key)) throw new Error('Daftar penanda PDF berisi duplikat.');
                    names.add(key);
                    return [key, marker];
                });
            } catch (err) {
                return emitError('Daftar penanda PDF tidak valid: ' + describeError(err), 'invalid_markers');
            }
        }
    }

    const pdfBytes = fs.readFileSync(pdfPath);

    let data;
    try {
        data = await parseWithRepair(pdfPath, pdfBytes);
    } catch (err) {
        return emitError('Gagal membaca struktur PDF: ' + describeError(err), 'parse_error');
    }

    await loadFonts();

    const pages = Array.isArray(data.Pages) ? data.Pages : [];
    const markers = Object.fromEntries(TOKENS.map(([key]) => [key, null]));
    const hiddenMarkerKeys = new Set();
    const orphanKeys = new Set();
    let detectedNomorSurat = false;
    const warnings = [];

    pages.forEach((page, pageIndex) => {
        const result = scanPage(page, pageIndex);
        warnings.push(...result.warnings);
        if (result.detectedNomorSurat) detectedNomorSurat = true;
        for (const key of result.hiddenMarkers || []) hiddenMarkerKeys.add(key);
        for (const key of Object.keys(result.markers || {})) {
            if (!result.markers[key]) continue;
            if (DISCOVER_TTD_MODE || Object.prototype.hasOwnProperty.call(markers, key)) {
                markers[key] = result.markers[key];
                hiddenMarkerKeys.delete(key);
            } else if (STRICT_TTD_MODE && (key === 'ttd' || key.startsWith('ttd_'))) {
                orphanKeys.add(key);
            }
        }
    });

    if (DISCOVER_TTD_MODE) {
        TOKENS = [...new Set([...Object.keys(markers), ...hiddenMarkerKeys])]
            .map((key) => [key, `{{${key}}}`]);
    }

    const missing = TOKENS
        .filter(([key]) => !markers[key])
        .map(([, token]) => token);
    const orphanMarkers = STRICT_TTD_MODE
        ? [...orphanKeys].sort().map((key) => `{{${key}}}`)
        : [];
    const hiddenMarkers = TOKENS
        .filter(([key]) => !markers[key] && hiddenMarkerKeys.has(key))
        .map(([, token]) => token);

    const payload = {
        status: 'success',
        has_markers: missing.length === 0 && orphanMarkers.length === 0,
        has_ttd: TOKENS.some(([key]) => (key === 'ttd' || key.startsWith('ttd_')) && !!markers[key]),
        has_qr: !!markers.qr_verifikasi,
        has_nomor_surat: Boolean(markers.nomor_surat || detectedNomorSurat),
        markers,
        missing,
        orphan_markers: orphanMarkers,
        hidden_markers: hiddenMarkers,
        total_pages: pages.length || 1,
        coord_version: COORD_VERSION,
    };

    const messageParts = [];
    if (missing.length) messageParts.push('Penanda tidak ditemukan: ' + missing.join(', '));
    if (orphanMarkers.length) messageParts.push('Penanda tanda tangan yatim ditemukan: ' + orphanMarkers.join(', '));
    if (messageParts.length) payload.message = messageParts.join('. ');
    if (warnings.length) payload.warnings = [...new Set(warnings)];

    emit(payload);
}

main().catch((err) => emitError('Terjadi kesalahan saat memindai PDF: ' + describeError(err), 'scan_failed'));
