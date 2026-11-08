<?php
$user = $user ?? auth_user();
$hasSignature = $hasSignature ?? !empty($user['signature_image']);
$hasPin = $hasPin ?? !empty($user['pin_hash']);
$lastChangedDate = $lastChangedDate ?? '3 September 2026';
?>

<div class="signature-settings-container" style="max-width: 1140px; margin: 0 auto;">
    <!-- Page Header (Sesuai Figma Node & Screenshot) -->
    <div class="page-header" style="margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: 700; color: #0B1F3A; margin: 0 0 6px 0;">Tanda Tangan Saya</h1>
        <p style="font-size: 13px; color: #5B6B82; margin: 0;">
            Atur tanda tangan yang dipakai saat Anda menandatangani dokumen sendiri.
        </p>
    </div>

    <!-- Layout Grid: Form (Kiri) & Info Cards (Kanan) -->
    <div style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: flex-start;">
        
        <!-- KOLOM KIRI: KARTU FORMULIR (Ubah tanda tangan) -->
        <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 28px 32px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <h2 style="font-size: 18px; font-weight: 700; color: #0B1F3A; margin: 0 0 20px 0;">
                Ubah tanda tangan
            </h2>

            <!-- Segmented Control Tabs (Gambar Langsung | Unggah Gambar) -->
            <div style="display: flex; border: 1.5px solid #CBD5E1; border-radius: 6px; overflow: hidden; margin-bottom: 20px;">
                <button type="button" id="tab-canvas-btn" onclick="switchSignatureTab('canvas')" style="flex: 1; padding: 10px 16px; font-size: 13px; font-weight: 600; background: #0C7D9E; color: #FFFFFF; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span>Gambar langsung</span>
                </button>
                <button type="button" id="tab-upload-btn" onclick="switchSignatureTab('upload')" style="flex: 1; padding: 10px 16px; font-size: 13px; font-weight: 600; background: #FFFFFF; color: #5B6B82; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span>Unggah gambar</span>
                </button>
            </div>

            <form action="<?= base_url('/settings/signature/save') ?>" method="POST" enctype="multipart/form-data" id="form-signature" onsubmit="return handleSignatureSubmit();">
                <?= csrf_field() ?>
                <input type="hidden" name="signature_method" id="signature_method" value="canvas">
                <input type="hidden" name="signature_data" id="signature_data" value="">

                <!-- 1. AREA KANVAS GAMBAR LANGSUNG (Sesuai Foto 1) -->
                <div id="section-canvas" style="display: block;">
                    <div style="border: 1.5px dashed #CBD5E1; border-radius: 6px; position: relative; background: #FFFFFF; height: 250px; margin-bottom: 14px; overflow: hidden; touch-action: none;">
                        <canvas id="signature-canvas" width="600" height="250" style="width: 100%; height: 250px; display: block; cursor: crosshair;"></canvas>
                        <!-- Garis panduan dasar tanda tangan -->
                        <div style="position: absolute; bottom: 24px; left: 0; right: 0; text-align: center; pointer-events: none;">
                            <span style="font-size: 11px; color: #94A3B8; border-bottom: 1px dashed #CBD5E1; padding-bottom: 4px;">Tanda tangani di sini</span>
                        </div>
                    </div>

                    <!-- Keterangan Latar Transparan & Tombol Hapus -->
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px;">
                        <span style="font-size: 12px; color: #64748B;">
                            Gunakan mouse, layar sentuh, atau pena digital. Hasil disimpan dengan latar transparan.
                        </span>
                        <button type="button" onclick="clearCanvas()" style="padding: 6px 14px; font-size: 12px; font-weight: 600; border: 1px solid #CBD5E1; background: #FFFFFF; color: #0B1F3A; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>

                <!-- 2. AREA UNGGAH GAMBAR (Sesuai Foto 2 & 3) -->
                <div id="section-upload" style="display: none;">
                    <div class="file-upload-dropzone" id="dropzone-box" style="border: 1.5px dashed #0C7D9E; border-radius: 6px; padding: 44px 20px; text-align: center; background: #F8FAFC; cursor: pointer; margin-bottom: 16px; transition: all 0.2s;" onclick="document.getElementById('signature_file').click();">
                        <!-- Cloud Upload Icon Teal -->
                        <div style="width: 56px; height: 56px; border-radius: 50%; background: #E6F4F8; display: flex; align-items: center; justify-content: center; margin: 0 auto 14px;">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                        </div>
                        <div style="font-size: 13px; font-weight: 500; color: #0B1F3A; margin-bottom: 4px;">
                            Tarik gambar tanda tangan kesini atau <span style="color: #0C7D9E; font-weight: 700; text-decoration: underline;">Pilih Berkas</span>
                        </div>
                        <div style="font-size: 11px; color: #64748B;">
                            PNG atau JPG, maksimal 2 MB. Latar putih atau transparan
                        </div>
                        <input type="file" name="signature_file" id="signature_file" accept="image/png, image/jpeg, image/jpg" style="display: none;" onchange="previewUploadedImage(this)">
                    </div>

                    <!-- Pratinjau Berkas Gambar yang Dipilih (Sesuai Foto 2) -->
                    <div id="upload-preview-container" style="display: none; border: 1px solid #E2E8F0; border-radius: 6px; padding: 12px 16px; align-items: center; justify-content: space-between; background: #FFFFFF; margin-bottom: 24px;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <img id="upload-preview-img" src="" alt="Pratinjau" style="max-height: 38px; max-width: 100px; object-fit: contain; border-radius: 4px;">
                            <div>
                                <div id="upload-filename" style="font-size: 13px; font-weight: 700; color: #0B1F3A;">tanda-tangan-aulia.png</div>
                                <div id="upload-filesize" style="font-size: 11px; color: #64748B;">86 KB</div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <span style="font-size: 12px; font-weight: 600; color: #16A34A; display: inline-flex; align-items: center; gap: 4px;">
                                <svg width="14" height="14" viewBox="0 0 16 16" fill="none">
                                    <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                                    <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Gambar sesuai
                            </span>
                            <button type="button" onclick="document.getElementById('signature_file').click();" style="background: none; border: none; font-size: 12px; color: #0C7D9E; font-weight: 600; cursor: pointer; text-decoration: none; padding: 0;">
                                Ganti gambar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Bottom Row: Keterangan Gembok (Kiri) & Tombol Aksi (Kanan) -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 18px; border-top: 1px solid #EDF2F7; flex-wrap: wrap; gap: 16px;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 12px; color: #64748B;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Anda akan diminta memasukkan PIN untuk menyimpan perubahan.</span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px;">
                        <a href="<?= base_url('/dashboard') ?>" class="btn" style="padding: 9px 20px; font-size: 13px; font-weight: 600; border: 1.5px solid #0C7D9E; background: #FFFFFF; color: #0C7D9E; border-radius: 6px; text-decoration: none; cursor: pointer; transition: all 0.2s;">
                            Batal
                        </a>
                        <button type="submit" id="btn-submit-sig" class="btn" style="padding: 9px 20px; font-size: 13px; font-weight: 600; background: #0C7D9E; border: none; color: #FFFFFF; border-radius: 6px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: all 0.2s; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                            </svg>
                            <span>Simpan Tanda Tangan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- KOLOM KANAN: KARTU PRATINJAU -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            
            <?php if ($hasSignature): ?>
            <!-- ======================================================== -->
            <!-- STATE SUDAH MEMILIKI TANDA TANGAN (Sesuai Foto 1 & 2)    -->
            <!-- ======================================================== -->
            
            <!-- Kartu 1: Tanda tangan saat ini -->
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0 0 14px 0;">
                    Tanda tangan saat ini
                </h3>
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; height: 110px; display: flex; align-items: center; justify-content: center; position: relative; padding: 10px;">
                    <img src="<?= asset($user['signature_image']) ?>" alt="Tanda tangan saat ini" style="max-height: 80px; max-width: 200px; object-fit: contain;">
                    <div style="position: absolute; bottom: 12px; left: 20px; right: 20px; border-bottom: 1px dotted #CBD5E1;"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #0B1F3A; margin-top: 14px;">
                    <svg width="15" height="15" viewBox="0 0 16 16" fill="none">
                        <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                        <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tersimpan dan terenkripsi</span>
                </div>
                <div style="font-size: 11px; color: #64748B; margin-top: 4px;">
                    Diperbarui <?= e($lastChangedDate) ?>
                </div>
            </div>

            <!-- Kartu 2: Pratinjau pada dokumen -->
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0 0 14px 0;">
                    Pratinjau pada dokumen
                </h3>
                <!-- Document Paper Mockup -->
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div style="height: 6px; width: 36px; background: #E2E8F0; border-radius: 3px; margin-left: auto; margin-bottom: 14px;"></div>
                    <div style="height: 6px; width: 85%; background: #E2E8F0; border-radius: 3px; margin-bottom: 8px;"></div>
                    <div style="height: 6px; width: 68%; background: #E2E8F0; border-radius: 3px; margin-bottom: 8px;"></div>
                    <div style="height: 6px; width: 45%; background: #E2E8F0; border-radius: 3px; margin-bottom: 16px;"></div>
                    
                    <!-- Signer Block Bottom Right -->
                    <div style="text-align: right; margin-top: 8px;">
                        <img src="<?= asset($user['signature_image']) ?>" style="height: 38px; object-fit: contain; display: block; margin-left: auto; margin-bottom: 4px;" alt="">
                        <div style="font-size: 11px; font-weight: 700; color: #0B1F3A; line-height: 1.2;">
                            <?= e($user['name'] ?? 'Aulia Rahma') ?>
                        </div>
                        <div style="font-size: 10px; color: #64748B; line-height: 1.2;">
                            <?= e($user['nim_nip'] ?? '2507411110') ?>
                        </div>
                    </div>
                </div>
                <p style="font-size: 11px; color: #64748B; margin: 12px 0 0 0; line-height: 1.4;">
                    Nama dan tanggal dapat ditampilkan di bawah tanda tangan.
                </p>
            </div>

            <?php else: ?>
            <!-- ======================================================== -->
            <!-- STATE BELUM MEMBUAT TANDA TANGAN (Sesuai Foto 3)         -->
            <!-- ======================================================== -->
            
            <div class="card" style="background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 6px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <h3 style="font-size: 14px; font-weight: 700; color: #0B1F3A; margin: 0 0 14px 0;">
                    Tanda tangan saat ini
                </h3>
                
                <!-- Kotak Ilustrasi Belum Ada Tanda Tangan -->
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 6px; height: 110px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; margin-bottom: 16px;">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        <line x1="2" y1="2" x2="22" y2="22" stroke="#EF4444" stroke-width="1.8"/>
                    </svg>
                    <span style="font-size: 12px; color: #64748B;">Belum ada tanda tangan</span>
                </div>

                <!-- Status Baris: Tanda Tangan -->
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; margin-bottom: 10px;">
                    <div style="display: flex; align-items: center; gap: 6px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>Tanda tangan</span>
                    </div>
                    <span style="font-size: 11px; font-weight: 700; color: #B45309; background: #FEF3C7; padding: 2px 8px; border-radius: 4px;">
                        Belum diatur
                    </span>
                </div>

                <!-- Status Baris: PIN -->
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; margin-bottom: 16px;">
                    <div style="display: flex; align-items: center; gap: 6px; color: #64748B;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="<?= $hasPin ? '#16A34A' : '#D97706' ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>PIN</span>
                    </div>
                    <span style="font-size: 11px; font-weight: 700; color: <?= $hasPin ? '#15803D' : '#B45309' ?>; background: <?= $hasPin ? '#DCFCE7' : '#FEF3C7' ?>; padding: 2px 8px; border-radius: 4px;">
                        <?= $hasPin ? 'Aktif' : 'Belum diatur' ?>
                    </span>
                </div>

                <!-- Banner Informasi Biru Muda -->
                <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 6px; padding: 12px; font-size: 12px; color: #0369A1; line-height: 1.5;">
                    Setelah menyimpan tanda tangan, Anda akan membuat PIN.
                </div>
            </div>
            <?php endif; ?>

        </div>

    </div>
</div>

<script>
// Switch antara Tab Gambar Langsung dan Tab Unggah Gambar
let currentSigMethod = 'canvas';

function switchSignatureTab(method) {
    currentSigMethod = method;
    document.getElementById('signature_method').value = method;

    const canvasBtn = document.getElementById('tab-canvas-btn');
    const uploadBtn = document.getElementById('tab-upload-btn');
    const sectionCanvas = document.getElementById('section-canvas');
    const sectionUpload = document.getElementById('section-upload');

    if (method === 'canvas') {
        canvasBtn.style.background = '#0C7D9E';
        canvasBtn.style.color = '#FFFFFF';

        uploadBtn.style.background = '#FFFFFF';
        uploadBtn.style.color = '#5B6B82';

        sectionCanvas.style.display = 'block';
        sectionUpload.style.display = 'none';
    } else {
        uploadBtn.style.background = '#0C7D9E';
        uploadBtn.style.color = '#FFFFFF';

        canvasBtn.style.background = '#FFFFFF';
        canvasBtn.style.color = '#5B6B82';

        sectionCanvas.style.display = 'none';
        sectionUpload.style.display = 'block';
    }
}

// Logic HTML5 Signature Canvas Drawing
const canvas = document.getElementById('signature-canvas');
const ctx = canvas ? canvas.getContext('2d') : null;
let isDrawing = false;
let hasDrawn = false;

function initCanvas() {
    if (!canvas || !ctx) return;
    const rect = canvas.getBoundingClientRect();
    canvas.width = rect.width * 2;
    canvas.height = 250 * 2;
    ctx.scale(2, 2);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#0B1F3A';
    ctx.lineWidth = 2.5;
}

window.addEventListener('load', initCanvas);
window.addEventListener('resize', initCanvas);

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

if (canvas) {
    canvas.addEventListener('mousedown', startDrawing);
    canvas.addEventListener('mousemove', draw);
    window.addEventListener('mouseup', stopDrawing);

    canvas.addEventListener('touchstart', startDrawing, { passive: false });
    canvas.addEventListener('touchmove', draw, { passive: false });
    window.addEventListener('touchend', stopDrawing, { passive: false });
}

function clearCanvas() {
    if (!canvas || !ctx) return;
    const rect = canvas.getBoundingClientRect();
    ctx.clearRect(0, 0, rect.width, 250);
    hasDrawn = false;
    document.getElementById('signature_data').value = '';
}

// Logic Unggah Berkas & Pratinjau
function previewUploadedImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('upload-preview-img').src = e.target.result;
            document.getElementById('upload-filename').textContent = file.name;
            document.getElementById('upload-filesize').textContent = (file.size / 1024).toFixed(0) + ' KB';
            document.getElementById('upload-preview-container').style.display = 'flex';
        };
        reader.readAsDataURL(file);
    }
}

// Drag & drop dropzone support
const dropzone = document.getElementById('dropzone-box');
if (dropzone) {
    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = '#0C7D9E';
            dropzone.style.background = '#E6F4F8';
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.style.borderColor = '#0C7D9E';
            dropzone.style.background = '#F8FAFC';
        }, false);
    });

    dropzone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files && files.length > 0) {
            document.getElementById('signature_file').files = files;
            previewUploadedImage(document.getElementById('signature_file'));
        }
    }, false);
}

// Validasi Form sebelum submit
function handleSignatureSubmit() {
    if (currentSigMethod === 'canvas') {
        if (!hasDrawn) {
            alert('Harap bubuhkan tanda tangan Anda pada kanvas terlebih dahulu.');
            return false;
        }
        document.getElementById('signature_data').value = canvas.toDataURL('image/png');
    } else {
        const fileInput = document.getElementById('signature_file');
        if (!fileInput.files || fileInput.files.length === 0) {
            alert('Harap pilih berkas gambar tanda tangan terlebih dahulu.');
            return false;
        }
    }
    return true;
}
</script>
