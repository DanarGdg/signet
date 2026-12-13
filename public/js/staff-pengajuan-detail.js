/* =====================================================================
   SIGNET — Detail Pengajuan Saya (Staff TU)
   Berkas: public/js/staff-pengajuan-detail.js
   ===================================================================== */
(function () {
    'use strict';

    const wrap = document.getElementById('spdPreviewWrap');
    const frame = document.getElementById('spdPreviewFrame');
    const zoomOut = document.getElementById('spdZoomOut');
    const zoomIn = document.getElementById('spdZoomIn');
    const zoomLabel = document.getElementById('spdZoomLabel');
    if (!wrap || !frame || !zoomOut || !zoomIn || !zoomLabel) {
        return;
    }

    const levels = [75, 100, 125, 150];
    let idx = 1;

    function applyZoom() {
        const pct = levels[idx];
        const scale = pct / 100;
        zoomLabel.textContent = pct + '%';
        zoomOut.disabled = idx <= 0;
        zoomIn.disabled = idx >= levels.length - 1;
        wrap.style.overflow = scale > 1 ? 'auto' : 'hidden';
        frame.style.transformOrigin = 'top left';
        frame.style.transform = scale === 1 ? '' : 'scale(' + scale + ')';
        frame.style.width = scale === 1 ? '100%' : (100 / scale) + '%';
        frame.style.height = scale === 1 ? '100%' : (100 / scale) + '%';
    }

    zoomOut.addEventListener('click', function () {
        if (idx > 0) {
            idx--;
            applyZoom();
        }
    });
    zoomIn.addEventListener('click', function () {
        if (idx < levels.length - 1) {
            idx++;
            applyZoom();
        }
    });
    applyZoom();
})();
