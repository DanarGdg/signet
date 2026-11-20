'use strict';

const assert = require('node:assert/strict');
const path = require('node:path');
const { PNG } = require('pngjs');
const { createBrandedQr } = require('../../bin/stamp_pdf');

async function main() {
    const logoPath = path.join(__dirname, '..', '..', 'public', 'assets', 'images', 'logo_pnj.png');
    const pngBuffer = await createBrandedQr('https://signet.example/verification?code=TEST-001', logoPath);
    const qr = PNG.sync.read(pngBuffer);
    assert.equal(qr.width, 500);
    assert.equal(qr.height, 500);

    const plateCorner = (195 * qr.width + 195) << 2;
    assert.deepEqual(Array.from(qr.data.slice(plateCorner, plateCorner + 4)), [255, 255, 255, 255]);

    let hasRedLogoPixel = false;
    for (let y = 200; y < 300 && !hasRedLogoPixel; y++) {
        for (let x = 200; x < 300; x++) {
            const index = (y * qr.width + x) << 2;
            if (qr.data[index] > 180 && qr.data[index + 1] < 80 && qr.data[index + 2] < 80) {
                hasRedLogoPixel = true;
                break;
            }
        }
    }
    assert.ok(hasRedLogoPixel, 'PNJ red mark should be visible in the QR center');

    await assert.rejects(
        createBrandedQr('https://signet.example/verification?code=TEST-001', path.join(__dirname, 'missing-logo.png')),
        /Logo PNJ tidak ditemukan/
    );

    console.log('PASS: QR generation includes the centered PNJ logo.');
}

main().catch((error) => {
    console.error(error);
    process.exitCode = 1;
});
