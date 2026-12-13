/**
 * SIGNET — Signature Pad Component Script
 * Handles canvas drawing, erase, image upload preview, and base64 export.
 */
(function () {
    'use strict';

    class SignetSignaturePad {
        constructor(canvasElement, options = {}) {
            this.canvas = typeof canvasElement === 'string' ? document.getElementById(canvasElement) : canvasElement;
            if (!this.canvas) return;

            this.options = Object.assign({
                strokeColor: '#0A2540',
                strokeWidth: 2.5,
                onUpdate: null
            }, options);

            this.ctx = this.canvas.getContext('2d');
            this.isDrawing = false;
            this.hasDrawn = false;
            this.points = [];
            this._lastCanvasWidth = 0;

            this.wrapper = this.canvas.closest('.signature-pad-component') || this.canvas.parentElement;
            this.hiddenInput = this.wrapper ? this.wrapper.querySelector('input[type="hidden"]') : null;

            this.init();
        }

        init() {
            this.resizeCanvas();
            window.addEventListener('resize', () => this.resizeCanvas());

            // Mouse Events
            this.canvas.addEventListener('mousedown', (e) => this.startDrawing(e));
            this.canvas.addEventListener('mousemove', (e) => this.draw(e));
            window.addEventListener('mouseup', () => this.stopDrawing());

            // Touch Events
            this.canvas.addEventListener('touchstart', (e) => {
                e.preventDefault();
                this.startDrawing(e.touches[0]);
            }, { passive: false });
            this.canvas.addEventListener('touchmove', (e) => {
                e.preventDefault();
                this.draw(e.touches[0]);
            }, { passive: false });
            window.addEventListener('touchend', () => this.stopDrawing());

            // Clear Button Binding
            if (this.wrapper) {
                const clearBtns = this.wrapper.querySelectorAll('[data-action="clear-canvas"]');
                clearBtns.forEach(btn => {
                    btn.addEventListener('click', () => this.clear());
                });

                // Tabs Switcher
                const tabs = this.wrapper.querySelectorAll('.sig-tab');
                tabs.forEach(tab => {
                    tab.addEventListener('click', () => {
                        const targetSelector = tab.getAttribute('data-tab-target');
                        if (!targetSelector) return;

                        tabs.forEach(t => {
                            t.classList.remove('active');
                            t.setAttribute('aria-selected', 'false');
                        });
                        tab.classList.add('active');
                        tab.setAttribute('aria-selected', 'true');

                        this.wrapper.querySelectorAll('.sig-tab-pane').forEach(pane => {
                            pane.classList.remove('active');
                            pane.style.display = 'none';
                        });

                        const targetPane = this.wrapper.querySelector(targetSelector);
                        if (targetPane) {
                            targetPane.classList.add('active');
                            targetPane.style.display = 'block';
                        }
                        this.resizeCanvas();
                    });
                });

                // File Upload Binding
                this.initFileUpload();
            }
        }

        resizeCanvas() {
            if (!this.canvas) return;
            const rect = this.canvas.getBoundingClientRect();
            const cssWidth = Math.round(rect.width);
            const cssHeight = Math.round(rect.height);
            if (cssWidth === 0 || cssHeight === 0) return;

            // Abaikan event resize vertikal (mis. bilah alamat browser mobile) saat lebar kontainer tidak berubah
            if (this._lastCanvasWidth > 0 && cssWidth === this._lastCanvasWidth) {
                return;
            }

            const dpr = window.devicePixelRatio || 1;
            let tempCanvas = null;
            if (this.hasDrawn && this.canvas.width > 0 && this.canvas.height > 0) {
                tempCanvas = document.createElement('canvas');
                tempCanvas.width = this.canvas.width;
                tempCanvas.height = this.canvas.height;
                const tempCtx = tempCanvas.getContext('2d');
                if (tempCtx) {
                    tempCtx.drawImage(this.canvas, 0, 0);
                }
            }

            this._lastCanvasWidth = cssWidth;
            this.canvas.width = Math.round(cssWidth * dpr);
            this.canvas.height = Math.round(cssHeight * dpr);
            this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

            if (tempCanvas) {
                this.ctx.drawImage(tempCanvas, 0, 0, cssWidth, cssHeight);
            }
        }

        getPos(e) {
            const rect = this.canvas.getBoundingClientRect();
            return {
                x: e.clientX - rect.left,
                y: e.clientY - rect.top
            };
        }

        startDrawing(e) {
            this.isDrawing = true;
            this.points = [this.getPos(e)];
        }

        draw(e) {
            if (!this.isDrawing) return;
            const p = this.getPos(e);
            this.points.push(p);

            if (this.points.length < 3) return;

            this.hasDrawn = true;
            const guide = this.wrapper ? this.wrapper.querySelector('.signature-baseline-guide') : null;
            if (guide) guide.classList.add('faded');

            this.ctx.lineWidth = this.options.strokeWidth;
            this.ctx.lineCap = 'round';
            this.ctx.lineJoin = 'round';
            this.ctx.strokeStyle = this.options.strokeColor;

            const xc = (this.points[this.points.length - 1].x + this.points[this.points.length - 2].x) / 2;
            const yc = (this.points[this.points.length - 1].y + this.points[this.points.length - 2].y) / 2;

            this.ctx.beginPath();
            this.ctx.moveTo(this.points[this.points.length - 2].x, this.points[this.points.length - 2].y);
            this.ctx.quadraticCurveTo(this.points[this.points.length - 2].x, this.points[this.points.length - 2].y, xc, yc);
            this.ctx.stroke();
        }

        stopDrawing() {
            if (!this.isDrawing) return;
            this.isDrawing = false;
            this.points = [];

            if (this.hasDrawn) {
                const dataUrl = this.toDataURL();
                if (this.hiddenInput) {
                    this.hiddenInput.value = dataUrl;
                }
                if (typeof this.options.onUpdate === 'function') {
                    this.options.onUpdate(dataUrl);
                }
            }
        }

        clear() {
            if (!this.ctx || !this.canvas) return;
            this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);
            this.hasDrawn = false;
            this.points = [];

            const guide = this.wrapper ? this.wrapper.querySelector('.signature-baseline-guide') : null;
            if (guide) guide.classList.remove('faded');

            if (this.hiddenInput) {
                this.hiddenInput.value = '';
            }
            if (typeof this.options.onUpdate === 'function') {
                this.options.onUpdate(null);
            }
        }

        toDataURL(format = 'image/png') {
            return this.canvas.toDataURL(format);
        }

        isEmpty() {
            return !this.hasDrawn;
        }

        initFileUpload() {
            const fileInput = this.wrapper.querySelector('input[type="file"]');
            const dropzone = this.wrapper.querySelector('.signature-upload-dropzone');
            if (!fileInput || !dropzone) return;

            const previewContainer = dropzone.querySelector('.upload-preview-container');
            const previewImg = dropzone.querySelector('.uploaded-signature-preview');
            const iconBox = dropzone.querySelector('.upload-icon-box');
            const textBox = dropzone.querySelector('.upload-text-box');
            const removeBtn = dropzone.querySelector('.btn-remove-uploaded');

            const handleFile = (file) => {
                if (!file || !file.type.startsWith('image/')) {
                    alert('Silakan pilih berkas gambar yang valid (PNG atau JPG).');
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('Ukuran gambar maksimal adalah 2 MB.');
                    return;
                }

                const reader = new FileReader();
                reader.onload = (e) => {
                    const dataUrl = e.target.result;
                    if (previewImg) previewImg.src = dataUrl;
                    if (iconBox) iconBox.style.display = 'none';
                    if (textBox) textBox.style.display = 'none';
                    if (previewContainer) previewContainer.style.display = 'block';

                    if (this.hiddenInput) this.hiddenInput.value = dataUrl;
                    this.hasDrawn = true;

                    if (typeof this.options.onUpdate === 'function') {
                        this.options.onUpdate(dataUrl);
                    }
                };
                reader.readAsDataURL(file);
            };

            fileInput.addEventListener('change', (e) => {
                if (e.target.files && e.target.files[0]) {
                    handleFile(e.target.files[0]);
                }
            });

            dropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzone.classList.add('drag-active');
            });

            dropzone.addEventListener('dragleave', () => {
                dropzone.classList.remove('drag-active');
            });

            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzone.classList.remove('drag-active');
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    handleFile(e.dataTransfer.files[0]);
                }
            });

            if (removeBtn) {
                removeBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    fileInput.value = '';
                    if (previewImg) previewImg.src = '';
                    if (previewContainer) previewContainer.style.display = 'none';
                    if (iconBox) iconBox.style.display = 'block';
                    if (textBox) textBox.style.display = 'block';
                    if (this.hiddenInput) this.hiddenInput.value = '';
                    this.hasDrawn = false;
                    if (typeof this.options.onUpdate === 'function') {
                        this.options.onUpdate(null);
                    }
                });
            }
        }
    }

    // Auto-initialize signature pads on page load
    document.addEventListener('DOMContentLoaded', function () {
        const pads = document.querySelectorAll('[data-signature-pad]');
        pads.forEach(wrapper => {
            const canvas = wrapper.querySelector('canvas.signature-canvas');
            if (canvas && !canvas._signetPad) {
                canvas._signetPad = new SignetSignaturePad(canvas);
            }
        });
    });

    /**
     * Backward compatibility helper functions
     */
    function initSignaturePad(canvasId, hiddenInputId) {
        const canvas = typeof canvasId === 'string' ? document.getElementById(canvasId) : canvasId;
        if (!canvas) return null;
        if (!canvas._signetPad) {
            canvas._signetPad = new SignetSignaturePad(canvas, {
                onUpdate: function(dataUrl) {
                    const hidden = document.getElementById(hiddenInputId);
                    if (hidden) hidden.value = dataUrl || '';
                }
            });
        }
        return {
            clear: function() {
                canvas._signetPad.clear();
            },
            hasDrawn: function() {
                return !canvas._signetPad.isEmpty();
            },
            getDataUrl: function() {
                return canvas._signetPad.toDataURL();
            }
        };
    }

    function clearSignaturePad(canvasId, hiddenInputId) {
        const canvas = typeof canvasId === 'string' ? document.getElementById(canvasId) : canvasId;
        if (canvas && canvas._signetPad) {
            canvas._signetPad.clear();
        } else {
            const hidden = document.getElementById(hiddenInputId);
            if (hidden) hidden.value = '';
            if (canvas) {
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);
            }
        }
    }

    window.SignetSignaturePad = SignetSignaturePad;
    window.initSignaturePad = initSignaturePad;
    window.clearSignaturePad = clearSignaturePad;
})();
