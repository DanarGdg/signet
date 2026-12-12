/**
 * SIGNET — Pengaturan (Tanda Tangan Saya & Keamanan PIN)
 * Berkas: public/js/pengaturan.js
 * Dipakai bersama oleh role Mahasiswa dan Dosen
 */

(function () {
    'use strict';

    function initSignatureSettings() {
        const form = document.getElementById('form-signature');
        if (!form) return;

        let currentSigMethod = 'canvas';
        let isDrawing = false;
        let hasDrawn = false;
        let isUploadValid = false;
        let lastCanvasWidth = 0;

        const ALLOWED_SIG_TYPES = ['image/png', 'image/jpeg', 'image/jpg'];
        const ALLOWED_SIG_EXTS = ['png', 'jpg', 'jpeg'];
        const MAX_SIG_SIZE_BYTES = 2 * 1024 * 1024;

        const methodInput = document.getElementById('signature_method');
        const dataInput = document.getElementById('signature_data');
        const canvasBtn = document.getElementById('tab-canvas-btn');
        const uploadBtn = document.getElementById('tab-upload-btn');
        const sectionCanvas = document.getElementById('section-canvas');
        const sectionUpload = document.getElementById('section-upload');
        const canvas = document.getElementById('signature-canvas');
        const ctx = canvas ? canvas.getContext('2d') : null;
        const clearBtn = document.getElementById('btn-clear-canvas');
        const dropzone = document.getElementById('dropzone-box');
        const fileInput = document.getElementById('signature_file');
        const changeFileBtn = document.getElementById('btn-change-sig-file');
        const previewContainer = document.getElementById('upload-preview-container');
        const previewImg = document.getElementById('upload-preview-img');
        const previewName = document.getElementById('upload-filename');
        const previewSize = document.getElementById('upload-filesize');
        const uploadErrorEl = document.getElementById('upload-error-message');

        function switchSignatureTab(method) {
            currentSigMethod = method;
            if (methodInput) methodInput.value = method;

            if (method === 'canvas') {
                clearUploadError();
                if (canvasBtn) canvasBtn.classList.add('is-active');
                if (uploadBtn) uploadBtn.classList.remove('is-active');
                if (sectionCanvas) sectionCanvas.classList.remove('is-hidden');
                if (sectionUpload) sectionUpload.classList.add('is-hidden');
                window.requestAnimationFrame(initCanvas);
            } else {
                if (uploadBtn) uploadBtn.classList.add('is-active');
                if (canvasBtn) canvasBtn.classList.remove('is-active');
                if (sectionCanvas) sectionCanvas.classList.add('is-hidden');
                if (sectionUpload) sectionUpload.classList.remove('is-hidden');
            }
        }

        function initCanvas() {
            if (!canvas || !ctx) return;
            const rect = canvas.getBoundingClientRect();
            const cssWidth = Math.round(rect.width);
            if (cssWidth === 0) return;

            // Abaikan resize vertikal (mis. bilah alamat browser mobile) bila lebar kontainer tidak berubah
            if (lastCanvasWidth > 0 && cssWidth === lastCanvasWidth) {
                return;
            }

            const targetWidth = cssWidth * 2;
            const targetHeight = 250 * 2;
            lastCanvasWidth = cssWidth;
            if (canvas.width === targetWidth && canvas.height === targetHeight) {
                return;
            }

            let snapshot = null;
            if (hasDrawn && canvas.width > 0 && canvas.height > 0) {
                snapshot = document.createElement('canvas');
                snapshot.width = canvas.width;
                snapshot.height = canvas.height;
                const snapCtx = snapshot.getContext('2d');
                if (snapCtx) {
                    snapCtx.drawImage(canvas, 0, 0);
                }
            }

            canvas.width = targetWidth;
            canvas.height = targetHeight;
            ctx.setTransform(2, 0, 0, 2, 0, 0);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#0B1F3A';
            ctx.lineWidth = 2.5;

            if (snapshot) {
                ctx.drawImage(snapshot, 0, 0, cssWidth, 250);
            }
        }

        function getPos(e) {
            const rect = canvas.getBoundingClientRect();
            const clientX = e.touches ? e.touches[0].clientX : e.clientX;
            const clientY = e.touches ? e.touches[0].clientY : e.clientY;
            return {
                x: clientX - rect.left,
                y: clientY - rect.top
            };
        }

        function startDrawing(e) {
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

        function stopDrawing(e) {
            if (!isDrawing) return;
            e.preventDefault();
            isDrawing = false;
        }

        function clearCanvas() {
            if (!canvas || !ctx) return;
            const rect = canvas.getBoundingClientRect();
            ctx.clearRect(0, 0, rect.width, 250);
            hasDrawn = false;
            if (dataInput) dataInput.value = '';
        }

        function clearUploadError() {
            if (uploadErrorEl) {
                uploadErrorEl.textContent = '';
                uploadErrorEl.hidden = true;
            }
        }

        function showUploadError(message) {
            isUploadValid = false;
            if (fileInput) fileInput.value = '';
            if (previewImg) previewImg.src = '';
            if (previewContainer) previewContainer.classList.remove('is-visible');
            if (uploadErrorEl) {
                uploadErrorEl.textContent = message;
                uploadErrorEl.hidden = false;
            } else {
                alert(message);
            }
        }

        function validateSignatureFile(file) {
            if (!file) {
                return 'Harap pilih berkas gambar tanda tangan terlebih dahulu.';
            }
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const mime = (file.type || '').toLowerCase();
            const typeValid = mime ? ALLOWED_SIG_TYPES.includes(mime) : ALLOWED_SIG_EXTS.includes(ext);
            if (!typeValid || !ALLOWED_SIG_EXTS.includes(ext)) {
                return 'Format berkas tidak didukung. Harap unggah gambar PNG atau JPG/JPEG.';
            }
            if (file.size <= 0) {
                return 'Berkas gambar kosong atau rusak.';
            }
            if (file.size > MAX_SIG_SIZE_BYTES) {
                return 'Ukuran berkas melebihi batas maksimal 2 MB.';
            }
            return null;
        }

        function previewUploadedImage(input) {
            if (!input || !input.files || !input.files[0]) {
                isUploadValid = false;
                if (previewContainer) previewContainer.classList.remove('is-visible');
                return;
            }

            const file = input.files[0];
            const errorMsg = validateSignatureFile(file);
            if (errorMsg) {
                showUploadError(errorMsg);
                return;
            }

            clearUploadError();
            const reader = new FileReader();
            reader.onerror = function () {
                showUploadError('Gagal membaca berkas gambar. Silakan pilih berkas lain.');
            };
            reader.onload = function (e) {
                const dataUrl = e.target.result;
                const testImg = new Image();
                testImg.onload = function () {
                    isUploadValid = true;
                    if (previewImg) previewImg.src = dataUrl;
                    if (previewName) previewName.textContent = file.name;
                    if (previewSize) previewSize.textContent = Math.max(1, Math.round(file.size / 1024)) + ' KB';
                    if (previewContainer) previewContainer.classList.add('is-visible');
                };
                testImg.onerror = function () {
                    showUploadError('Berkas gambar rusak atau tidak dapat dibaca.');
                };
                testImg.src = dataUrl;
            };
            reader.readAsDataURL(file);
        }

        if (canvasBtn) {
            canvasBtn.addEventListener('click', () => switchSignatureTab('canvas'));
        }
        if (uploadBtn) {
            uploadBtn.addEventListener('click', () => switchSignatureTab('upload'));
        }

        if (canvas) {
            initCanvas();
            window.addEventListener('load', initCanvas);
            window.addEventListener('resize', initCanvas);

            canvas.addEventListener('mousedown', startDrawing);
            canvas.addEventListener('mousemove', draw);
            window.addEventListener('mouseup', stopDrawing);

            canvas.addEventListener('touchstart', startDrawing, { passive: false });
            canvas.addEventListener('touchmove', draw, { passive: false });
            window.addEventListener('touchend', stopDrawing, { passive: false });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', clearCanvas);
        }

        if (dropzone && fileInput) {
            dropzone.addEventListener('click', () => fileInput.click());

            ['dragenter', 'dragover'].forEach((eventName) => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'drop'].forEach((eventName) => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('is-dragover');
                });
            });

            dropzone.addEventListener('drop', (e) => {
                const files = e.dataTransfer && e.dataTransfer.files;
                if (files && files.length > 0) {
                    const errorMsg = validateSignatureFile(files[0]);
                    if (errorMsg) {
                        showUploadError(errorMsg);
                        return;
                    }
                    fileInput.files = files;
                    previewUploadedImage(fileInput);
                }
            });
        }

        if (fileInput) {
            fileInput.addEventListener('change', () => previewUploadedImage(fileInput));
        }

        if (changeFileBtn && fileInput) {
            changeFileBtn.addEventListener('click', () => fileInput.click());
        }

        form.addEventListener('submit', (e) => {
            if (currentSigMethod === 'canvas') {
                if (!hasDrawn) {
                    alert('Harap bubuhkan tanda tangan Anda pada kanvas terlebih dahulu.');
                    e.preventDefault();
                    return;
                }
                if (dataInput && canvas) {
                    dataInput.value = canvas.toDataURL('image/png');
                }
            } else {
                if (!isUploadValid || !fileInput || !fileInput.files || fileInput.files.length === 0) {
                    showUploadError('Harap pilih berkas gambar tanda tangan yang valid terlebih dahulu.');
                    e.preventDefault();
                }
            }
        });
    }

    function initPinSettings() {
        const form = document.getElementById('form-pin');
        if (!form) return;

        const oldPinInput = document.getElementById('old_pin');
        const pinInput = document.getElementById('pin');
        const confirmInput = document.getElementById('pin_confirmation');

        function toggleCheckItem(id, isValid) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('is-invalid', !isValid);
        }

        function updateChecklistRules() {
            const pinVal = pinInput ? pinInput.value : '';
            const oldPinVal = oldPinInput ? oldPinInput.value : '';

            const is6Digits = pinVal.length === 6 && /^[0-9]{6}$/.test(pinVal);
            const trivialList = ['123456', '654321', '000000', '111111', '222222', '333333', '444444', '555555', '666666', '777777', '888888', '999999'];
            const isNotTrivial = pinVal.length === 6 && !trivialList.includes(pinVal);
            const isDifferent = oldPinVal !== '' && pinVal.length === 6 ? pinVal !== oldPinVal : true;

            toggleCheckItem('check-item-digits', is6Digits);
            toggleCheckItem('check-item-nottrivial', isNotTrivial);
            if (document.getElementById('check-item-different')) {
                toggleCheckItem('check-item-different', isDifferent);
            }
        }

        function setupPinRow(className, hiddenInputId) {
            const boxes = document.querySelectorAll('.' + className);
            const hidden = document.getElementById(hiddenInputId);
            if (!boxes.length || !hidden) return;

            function syncValue() {
                let str = '';
                boxes.forEach((b) => { str += b.value; });
                hidden.value = str;
                updateChecklistRules();
            }

            boxes.forEach((box, idx) => {
                box.addEventListener('input', function () {
                    this.value = this.value.replace(/[^0-9]/g, '');
                    this.classList.remove('is-error');

                    const errBox = document.getElementById('old-pin-error-box');
                    if (errBox && className === 'pin-box-old') {
                        errBox.classList.add('is-hidden');
                    }

                    if (this.value.length === 1 && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                    syncValue();
                });

                box.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace') {
                        if (this.value === '' && idx > 0) {
                            boxes[idx - 1].focus();
                            boxes[idx - 1].value = '';
                            e.preventDefault();
                        } else {
                            this.value = '';
                        }
                        syncValue();
                    } else if (e.key === 'ArrowLeft' && idx > 0) {
                        boxes[idx - 1].focus();
                    } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                        boxes[idx + 1].focus();
                    }
                });

                box.addEventListener('paste', function (e) {
                    e.preventDefault();
                    const text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '');
                    if (text.length > 0) {
                        for (let i = 0; i < boxes.length; i++) {
                            if (text[i]) {
                                boxes[i].value = text[i];
                                boxes[i].classList.remove('is-error');
                            }
                        }
                        const focusIdx = Math.min(text.length, boxes.length - 1);
                        boxes[focusIdx].focus();
                        syncValue();
                    }
                });
            });
        }

        setupPinRow('pin-box-old', 'old_pin');
        setupPinRow('pin-box-new', 'pin');
        setupPinRow('pin-box-confirm', 'pin_confirmation');

        form.addEventListener('submit', (e) => {
            const pin = pinInput ? pinInput.value : '';
            const confirm = confirmInput ? confirmInput.value : '';

            if (oldPinInput && oldPinInput.value.length !== 6) {
                alert('PIN saat ini harus terdiri dari 6 digit angka!');
                e.preventDefault();
                return;
            }

            if (pin.length !== 6 || !/^[0-9]{6}$/.test(pin)) {
                alert('PIN baru harus terdiri dari tepat 6 digit angka!');
                e.preventDefault();
                return;
            }

            if (pin !== confirm) {
                alert('Konfirmasi PIN tidak cocok dengan PIN baru!');
                e.preventDefault();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSignatureSettings();
        initPinSettings();
    });
})();
