<?php
$user = $user ?? auth_user();

$signatureImage  = $user['signature_image'] ?? null;
$hasSignature    = $hasSignature ?? !empty($signatureImage);
$hasPin          = $hasPin ?? !empty($user['pin_hash']);
$lastChangedDate = $lastChangedDate ?? '3 September 2026';
$identityNumber  = $user['nim_nip'] ?? $user['nip'] ?? '198503152010121002';
?>

<style>
    .sig-container { max-width: 1280px; margin: 0 auto; }
    .sig-layout { display: grid; grid-template-columns: minmax(0, 1fr) 440px; gap: 28px; align-items: flex-start; }
    @media (max-width: 1100px) { .sig-layout { grid-template-columns: 1fr; } }

    .sig-card { background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 8px; box-shadow: 0 1px 3px rgba(11, 31, 58, 0.06); }
    .sig-card-title { font-size: 21px; font-weight: 700; color: #064559; margin: 0; line-height: 1.3; }

    .sig-tab {
        flex: 1; height: 52px; padding: 0 18px; font-size: 16px; font-family: var(--font-family, inherit); font-weight: 600;
        border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px;
        transition: background .15s ease, color .15s ease;
    }

    .sig-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; padding: 0 28px;
        font-family: inherit; font-size: 16px; font-weight: 600; border-radius: 8px; text-decoration: none; cursor: pointer;
        box-sizing: border-box; transition: background .15s ease, box-shadow .15s ease, transform .05s ease;
    }
    .sig-btn:active { transform: translateY(1px); }
    .sig-btn-primary { background: #0C7D9E; border: 1.5px solid #0C7D9E; color: #FFFFFF; box-shadow: 0 2px 4px -2px rgba(0, 99, 126, 0.25), 0 4px 8px -2px rgba(0, 99, 126, 0.2); }
    .sig-btn-primary:hover { background: #096A86; border-color: #096A86; }
    .sig-btn-outline { background: #FFFFFF; border: 1.5px solid #0C7D9E; color: #0C7D9E; }
    .sig-btn-outline:hover { background: #E6F4F8; }
    .sig-btn-danger-outline { background: #FFFFFF; border: 1.5px solid #DC2626; color: #DC2626; height: 44px; padding: 0 18px; font-size: 14px; }
    .sig-btn-danger-outline:hover { background: #FEF2F2; }
    .sig-btn-neutral { height: 44px; padding: 0 18px; font-size: 15px; background: #FFFFFF; border: 1.5px solid #CBD5E1; color: #0B1F3A; }
    .sig-btn-neutral:hover { background: #F1F5F9; border-color: #94A3B8; }

    .sig-status-row { display: flex; justify-content: space-between; align-items: center; font-size: 16px; }
    .sig-pill { font-size: 14px; font-weight: 700; padding: 4px 12px; border-radius: 6px; }
</style>

<div class="signature-settings-container sig-container">

    <!-- Page Header -->
    <div class="dosen-page-header" style="margin-bottom: 28px;">
        <div class="dosen-page-header-text">
            <h1 class="dosen-page-title" style="font-size: 32px; font-weight: 700; color: #0B1F3A; margin: 0 0 8px 0; letter-spacing: -0.01em; line-height: 1.2;">Tanda Tangan Saya</h1>
            <p class="dosen-page-subtitle" style="font-size: 17px; color: #5B6B82; margin: 0 0 14px 0; line-height: 1.5;">
                Kelola spesimen tanda tangan elektronik resmi Anda untuk pengesahan dan tanda tangan mandiri.
            </p>
            <div style="width: 100px; height: 3px; background: #FFCC00; border-radius: 2px; margin-top: 4px;"></div>
        </div>
    </div>

    <div class="sig-layout">

        <!-- KOLOM KIRI: FORMULIR -->
        <div class="sig-card" style="padding: 36px 40px;">
            <h2 style="font-size: 26px; font-weight: 700; color: #064559; margin: 0 0 24px 0; line-height: 1.25;">
                <?= $hasSignature ? 'Ubah spesimen tanda tangan' : 'Buat spesimen tanda tangan' ?>
            </h2>

            <!-- Segmented Control Tabs -->
            <div style="display: flex; border: 1.5px solid #CBD5E1; border-radius: 8px; overflow: hidden; margin-bottom: 24px;">
                <button type="button" id="tab-canvas-btn" class="sig-tab" onclick="switchSignatureTab('canvas')" style="background: #0C7D9E; color: #FFFFFF;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                    <span>Gambar langsung</span>
                </button>
                <button type="button" id="tab-upload-btn" class="sig-tab" onclick="switchSignatureTab('upload')" style="background: #FFFFFF; color: #5B6B82;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span>Unggah gambar</span>
                </button>
            </div>

            <form action="<?= base_url('/dosen/pengaturan/tanda-tangan/save') ?>" method="POST" enctype="multipart/form-data" id="form-signature" onsubmit="return handleSignatureSubmit();">
                <?= csrf_field() ?>
                <input type="hidden" name="signature_method" id="signature_method" value="canvas">
                <input type="hidden" name="signature_data" id="signature_data" value="">

                <!-- 1. KANVAS GAMBAR LANGSUNG -->
                <div id="section-canvas" style="display: block;">
                    <div style="border: 1.5px dashed #94A3B8; border-radius: 10px; position: relative; background: #FFFFFF; height: 252px; margin-bottom: 16px; overflow: hidden; touch-action: none;">
                        <canvas id="signature-canvas" width="600" height="250" style="width: 100%; height: 250px; display: block; cursor: crosshair;"></canvas>
                        <div style="position: absolute; bottom: 28px; left: 40px; right: 40px; border-bottom: 1.5px dashed #CBD5E1; pointer-events: none;"></div>
                        <div style="position: absolute; bottom: 6px; left: 0; right: 0; text-align: center; pointer-events: none;">
                            <span style="font-size: 14px; color: #94A3B8;">Tanda tangani di atas garis</span>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 14px;">
                        <span style="font-size: 14px; color: #64748B; line-height: 1.5; max-width: 420px;">
                            Gunakan mouse, layar sentuh, atau pen tablet. Hasil disimpan dengan latar transparan otomatis.
                        </span>
                        <button type="button" class="sig-btn sig-btn-neutral" onclick="clearCanvas()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </div>
                </div>

                <!-- 2. UNGGAH GAMBAR -->
                <div id="section-upload" style="display: none;">
                    <div class="file-upload-dropzone" id="dropzone-box" style="border: 1.5px dashed #0C7D9E; border-radius: 10px; padding: 48px 24px; text-align: center; background: #F8FAFC; cursor: pointer; margin-bottom: 18px; transition: all 0.2s;" onclick="document.getElementById('signature_file').click();">
                        <div style="width: 84px; height: 84px; border-radius: 50%; background: #E6F4F8; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px;">
                            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                        </div>
                        <div style="font-size: 17px; font-weight: 500; color: #0B1F3A; margin-bottom: 6px;">
                            Tarik gambar tanda tangan kesini atau <span style="color: #0C7D9E; font-weight: 700; text-decoration: underline;">Pilih Berkas</span>
                        </div>
                        <div style="font-size: 14px; color: #64748B;">PNG atau JPG, maksimal 2 MB. Latar transparan atau putih</div>
                        <input type="file" name="signature_file" id="signature_file" accept="image/png, image/jpeg, image/jpg, image/webp" style="display: none;" onchange="previewUploadedImage(this)">
                    </div>

                    <!-- Pratinjau berkas yang dipilih -->
                    <div id="upload-preview-container" style="display: none; border: 1px solid #E2E8F0; border-radius: 8px; padding: 18px 24px; align-items: center; justify-content: space-between; background: #FFFFFF; margin-bottom: 30px; gap: 16px; flex-wrap: wrap;">
                        <div style="display: flex; align-items: center; gap: 16px; min-width: 0;">
                            <img id="upload-preview-img" src="" alt="Pratinjau" style="max-height: 52px; max-width: 110px; object-fit: contain; border-radius: 4px;">
                            <div style="min-width: 0;">
                                <div id="upload-filename" style="font-size: 16px; font-weight: 700; color: #0B1F3A; word-break: break-all;">spesimen-ttd.png</div>
                                <div id="upload-filesize" style="font-size: 14px; color: #64748B;">86 KB</div>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <span style="font-size: 14px; font-weight: 600; color: #16A34A; display: inline-flex; align-items: center; gap: 6px;">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                                    <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                                    <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Gambar sesuai
                            </span>
                            <button type="button" class="sig-btn sig-btn-neutral" onclick="document.getElementById('signature_file').click();">Ganti gambar</button>
                        </div>
                    </div>
                </div>

                <!-- Keterangan & Tombol Aksi -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 24px; border-top: 1px solid #E5EAF1; flex-wrap: wrap; gap: 18px;">
                    <div style="display: flex; align-items: center; gap: 10px; font-size: 14px; color: #64748B; max-width: 320px; line-height: 1.45;">
                        <svg style="flex-shrink: 0;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                        <span>Spesimen tersimpan di server terenkripsi institusi.</span>
                    </div>

                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <a href="<?= base_url('/dosen/beranda') ?>" class="sig-btn sig-btn-outline">Batal</a>
                        <button type="submit" id="btn-submit-sig" class="sig-btn sig-btn-primary">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                                <polyline points="17 21 17 13 7 13 7 21"/>
                                <polyline points="7 3 7 8 15 8"/>
                            </svg>
                            <span>Simpan Tanda Tangan</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- KOLOM KANAN: PRATINJAU -->
        <div style="display: flex; flex-direction: column; gap: 20px;">

            <?php if ($hasSignature): ?>
            <!-- STATE: SUDAH PUNYA TANDA TANGAN -->

            <div class="sig-card" style="padding: 26px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 class="sig-card-title">Tanda tangan saat ini</h3>
                    <form action="<?= base_url('/dosen/pengaturan/tanda-tangan/delete') ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus spesimen tanda tangan ini?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="sig-btn sig-btn-danger-outline" title="Hapus spesimen tanda tangan">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>

                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; height: 130px; display: flex; align-items: center; justify-content: center; position: relative; padding: 12px;">
                    <img src="<?= asset($signatureImage) ?>" alt="Tanda tangan saat ini" style="max-height: 90px; max-width: 240px; object-fit: contain;">
                    <div style="position: absolute; bottom: 14px; left: 24px; right: 24px; border-bottom: 1px dotted #CBD5E1;"></div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 600; color: #0B1F3A; margin-top: 18px;">
                    <svg width="18" height="18" viewBox="0 0 16 16" fill="none">
                        <circle cx="8" cy="8" r="7.5" fill="#16A34A"/>
                        <path d="M5 8.2L7 10.2L11 5.8" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Tersimpan dan terenkripsi</span>
                </div>
                <div style="font-size: 14px; color: #64748B; margin-top: 6px; padding-left: 26px;">Diperbarui <?= e($lastChangedDate) ?></div>
            </div>

            <div class="sig-card" style="padding: 26px; background: #F8FBFC;">
                <h3 class="sig-card-title" style="margin-bottom: 18px;">Pratinjau pada dokumen</h3>
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 8px; padding: 22px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
                    <div style="height: 7px; width: 40px; background: #E2E8F0; border-radius: 3px; margin-left: auto; margin-bottom: 16px;"></div>
                    <div style="height: 7px; width: 85%; background: #E2E8F0; border-radius: 3px; margin-bottom: 9px;"></div>
                    <div style="height: 7px; width: 68%; background: #E2E8F0; border-radius: 3px; margin-bottom: 9px;"></div>
                    <div style="height: 7px; width: 45%; background: #E2E8F0; border-radius: 3px; margin-bottom: 18px;"></div>

                    <div style="text-align: right; margin-top: 10px;">
                        <img src="<?= asset($signatureImage) ?>" style="height: 44px; object-fit: contain; display: block; margin-left: auto; margin-bottom: 6px;" alt="">
                        <div style="font-size: 12px; font-weight: 700; color: #0B1F3A; line-height: 1.3;"><?= e($user['name'] ?? 'Ir. Hendra Wijaya, M.T.') ?></div>
                        <div style="font-size: 11px; color: #64748B; line-height: 1.3;">NIP. <?= e($identityNumber) ?></div>
                    </div>
                </div>
                <p style="font-size: 14px; color: #64748B; margin: 14px 0 0 0; line-height: 1.5;">
                    Nama dan NIP dosen resmi akan otomatis tercetak di bawah tanda tangan digital.
                </p>
            </div>

            <?php else: ?>
            <!-- STATE: BELUM PUNYA TANDA TANGAN -->

            <div class="sig-card" style="padding: 26px;">
                <h3 class="sig-card-title" style="margin-bottom: 18px;">Tanda tangan saat ini</h3>

                <div style="background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 8px; height: 170px; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; margin-bottom: 22px;">
                    <svg width="38" height="38" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/>
                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        <line x1="2" y1="2" x2="22" y2="22" stroke="#EF4444" stroke-width="1.8"/>
                    </svg>
                    <span style="font-size: 16px; color: #64748B;">Belum ada tanda tangan</span>
                </div>

                <div class="sig-status-row" style="margin-bottom: 14px;">
                    <div style="display: flex; align-items: center; gap: 8px; color: #64748B;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>Tanda tangan</span>
                    </div>
                    <span class="sig-pill" style="color: #B45309; background: #FEF3C7;">Belum diatur</span>
                </div>

                <div class="sig-status-row" style="margin-bottom: 22px;">
                    <div style="display: flex; align-items: center; gap: 8px; color: #64748B;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="<?= $hasPin ? '#16A34A' : '#D97706' ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                        </svg>
                        <span>PIN Keamanan</span>
                    </div>
                    <span class="sig-pill" style="color: <?= $hasPin ? '#15803D' : '#B45309' ?>; background: <?= $hasPin ? '#DCFCE7' : '#FEF3C7' ?>;">
                        <?= $hasPin ? 'Aktif' : 'Belum diatur' ?>
                    </span>
                </div>

                <div style="background: #F0F9FC; border: 1px solid #BAE6FD; border-radius: 8px; padding: 14px 16px; font-size: 14px; color: #0369A1; line-height: 1.55;">
                    Setelah menyimpan tanda tangan, pastikan PIN keamanan 6 digit Anda juga telah dikonfigurasi melalui menu <a href="<?= base_url('/dosen/pengaturan/keamanan-pin') ?>" style="color: #0284C7; font-weight: 700; text-decoration: underline;">Keamanan PIN</a>.
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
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
