/**
 * SIGNET — Signature Pad Utility
 */
function initSignaturePad(canvasId, hiddenInputId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const ctx = canvas.getContext('2d');
    let isDrawing = false;
    let hasDrawn = false;
    let strokeColor = '#0B1F3A';

    function resize() {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width * 2;
        canvas.height = (rect.height || 220) * 2;
        ctx.scale(2, 2);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = strokeColor;
        ctx.lineWidth = 2.5;
    }

    resize();
    window.addEventListener('resize', resize);

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: clientX - rect.left,
            y: clientY - rect.top
        };
    }

    function start(e) {
        e.preventDefault();
        isDrawing = true;
        hasDrawn = true;
        const pos = getPos(e);
        ctx.beginPath();
        ctx.moveTo(pos.x, pos.y);
    }

    function draw(e) {
        if (!isDrawing) return;
        e.preventDefault();
        const pos = getPos(e);
        ctx.lineTo(pos.x, pos.y);
        ctx.stroke();
    }

    function stop(e) {
        if (!isDrawing) return;
        e.preventDefault();
        isDrawing = false;
        const hidden = document.getElementById(hiddenInputId);
        if (hidden && hasDrawn) {
            hidden.value = canvas.toDataURL('image/png');
        }
    }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', draw);
    window.addEventListener('mouseup', stop);

    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    window.addEventListener('touchend', stop, { passive: false });

    return {
        clear: function() {
            const rect = canvas.getBoundingClientRect();
            ctx.clearRect(0, 0, rect.width, rect.height || 220);
            hasDrawn = false;
            const hidden = document.getElementById(hiddenInputId);
            if (hidden) hidden.value = '';
        },
        hasDrawn: function() {
            return hasDrawn;
        },
        getDataUrl: function() {
            return canvas.toDataURL('image/png');
        }
    };
}
