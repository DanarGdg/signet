<?php
/**
 * View Pengajuan Massal (Batch Submission)
 * Sesuai Desain Figma Wrapper #289:10643
 * FULL, POV, KONDISI KOSONG, & SEDANG MENGUNGGAH
 */

$unitTitle = (string) ($unitName ?? '');
?>

<div class="batch-submission-container">
    <!-- Page Header (Figma #289:10644) -->
    <div class="batch-page-header">
        <h1 class="batch-page-title">Pengajuan Massal</h1>
        <p class="batch-page-subtitle">Unggah berkas sejenis sekaligus. Setiap file akan diperiksa sebelum dibuat sebagai pengajuan tersendiri.</p>
    </div>

    <!-- Alert / Notice Box (Figma #289:10647) -->
    <div class="batch-notice-banner">
        <div class="batch-notice-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="16" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
        </div>
        <div class="batch-notice-text">
            Semua berkas harus memiliki penanda sistem wajib (QR verifikasi, penanda tanda tangan bernomor sesuai alur seperti <code>{{ttd_1}}</code>, serta nomor surat bila diwajibkan jenis dokumen) sebelum dapat diajukan.
        </div>
    </div>

    <!-- Form Pengajuan Massal -->
    <form id="batchSubmissionForm" action="<?= base_url('/staff/batch/upload') ?>" method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="document_type_id" id="hiddenDocTypeId" value="">
        <input type="hidden" name="documents_data" id="hiddenDocumentsData" value="">
        <input type="hidden" name="route_steps" id="hiddenRouteSteps" value="">
        <input type="hidden" name="idempotency_key" id="hiddenIdempotencyKey" value="<?= e($batchIdempotencyToken ?? '') ?>">

        <!-- Two-Column Layout (Figma #289:10650) -->
        <div class="batch-main-grid">
            
            <!-- LEFT COLUMN: Steps 1, 2, 3 -->
            <div class="batch-left-column">
                
                <!-- STEP 1: Alur Dokumen (Figma #289:10652) -->
                <div class="batch-card batch-step-card" id="step1Card">
                    <div class="batch-card-header">
                        <div class="batch-step-badge">1</div>
                        <div>
                            <h2 class="batch-card-title">Alur Dokumen</h2>
                            <p class="batch-card-subtitle">Berlaku untuk semua berkas dalam pengajuan ini.</p>
                        </div>
                    </div>

                    <!-- Dropdown Pilihan Jenis Dokumen & Tombol Contoh Figma -->
                    <div class="batch-doctype-selector-row">
                        <div class="batch-select-wrapper">
                            <select id="docTypeSelect" class="batch-select" onchange="handleDocTypeChange(this.value)">
                                <option value="" disabled selected>Pilih jenis dokumen</option>
                                <?php if (!empty($documentTypes)): ?>
                                    <?php foreach ($documentTypes as $dt): ?>
                                        <option value="<?= (int) $dt['id'] ?>">
                                            <?= e($dt['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>Tidak ada jenis dokumen aktif untuk unit ini</option>
                                <?php endif; ?>
                            </select>
                            <div class="batch-select-chevron">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Placeholder Jika Belum Ada Jenis Dokumen Dipilih -->
                    <div id="step1PromptEmpty" style="padding: 16px; background: #F8FAFC; border: 1px dashed #CBD5E1; border-radius: 4px; text-align: center; color: #64748B; font-size: 13px;">
                        Pilih jenis dokumen di atas untuk memuat dan mengatur alur persetujuan berkas.
                    </div>

                    <!-- Kontainer Langkah Alur (Workflow List) -->
                    <div class="batch-workflow-steps" id="workflowStepsList" style="display: none;">
                        <!-- Step 1: Staff TU (Otomatis) -->
                        <div class="batch-step-item batch-step-auto">
                            <div class="batch-step-left">
                                <div class="batch-grip-icon" title="Otomatis terkunci">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#CBD5E1">
                                        <circle cx="9" cy="6" r="2"></circle><circle cx="15" cy="6" r="2"></circle>
                                        <circle cx="9" cy="12" r="2"></circle><circle cx="15" cy="12" r="2"></circle>
                                        <circle cx="9" cy="18" r="2"></circle><circle cx="15" cy="18" r="2"></circle>
                                    </svg>
                                </div>
                                <div class="batch-step-num">1</div>
                                <div class="batch-step-text" style="font-weight: 600; color: #334155; font-size: 15px;">
                                    Diajukan — Staff TU (Anda)
                                </div>
                            </div>
                            <div class="batch-step-right">
                                <span class="batch-auto-badge">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    <span>Otomatis</span>
                                </span>
                            </div>
                        </div>

                        <!-- Langkah Dinamis Pejabat diisi lewat JS renderWorkflowSteps() -->
                        <div id="dynamicStepsContainer" style="display: flex; flex-direction: column; gap: 12px; min-width: 0;"></div>

                        <!-- Tombol Tambah Langkah -->
                        <button type="button" class="btn-add-step" onclick="openAddStepModal()">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Langkah</span>
                        </button>

                        <!-- Banner Status Validasi Alur -->
                        <div class="batch-step-validation" id="stepValidationBanner">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span id="stepValidationText">Pilih jenis dokumen untuk memuat alur yang tersedia.</span>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Unggah Berkas (Figma #289:10747) -->
                <div class="batch-card batch-step-card" id="step2Card">
                    <div class="batch-card-header">
                        <div class="batch-step-badge">2</div>
                        <h2 class="batch-card-title">Unggah berkas</h2>
                    </div>

                    <!-- Area Dropzone -->
                    <div class="batch-dropzone" id="batchDropzone" onclick="triggerFilePicker()">
                        <input type="file" id="batchFileInput" multiple accept=".pdf" style="display: none;" onclick="event.stopPropagation()" onchange="handleFileSelect(event)">
                        <div class="batch-dropzone-icon">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="17 8 12 3 7 8"></polyline>
                                <line x1="12" y1="3" x2="12" y2="15"></line>
                            </svg>
                        </div>
                        <div class="batch-dropzone-prompt">
                            <span>Tarik beberapa berkas PDF ke sini atau </span>
                            <span class="batch-dropzone-link">pilih dari komputer</span>
                        </div>
                        <div class="batch-dropzone-sub">
                            Format PDF, maksimal 10 MB per berkas, hingga <?= (int) ($maxFiles ?? 20) ?> berkas sekaligus.
                        </div>
                    </div>

                    <!-- Hint / Tips Penamaan Berkas -->
                    <div class="batch-hint-banner">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <span>Nama <strong>NIM_Nama.pdf</strong> atau <strong>Nama_NIM.pdf</strong> (pemisah <code>_</code>, <code>-</code>, atau spasi) membantu deteksi pemohon otomatis. Penanda Sistem PDF tetap diperiksa langsung dari isi setiap berkas.</span>
                    </div>
                </div>

                <!-- STEP 3: Daftar Pengajuan (Figma #289:10756) -->
                <div class="batch-card batch-step-card" id="step3Card">
                    <div class="batch-card-header batch-header-space">
                        <div style="display: flex; align-items: flex-start; gap: 10px;">
                            <div class="batch-step-badge">3</div>
                            <div>
                                <h2 class="batch-card-title">Daftar pengajuan</h2>
                                <div class="batch-file-count-summary" id="fileCountSummary">
                                    0 berkas · 0 lolos cek awal · 0 perlu perhatian
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-clear-all" id="btnClearAll" onclick="clearAllFiles()" style="display: none;">
                            Hapus semua
                        </button>
                    </div>

                    <div class="batch-validation-banner" id="batchValidationBanner" role="status" aria-live="polite" style="display: none;"></div>

                    <!-- KONDISI KOSONG (Empty State Figma) -->
                    <div class="batch-empty-state" id="batchEmptyState">
                        <div class="batch-empty-icon-circle">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                <polyline points="14 2 14 8 20 8"></polyline>
                                <line x1="16" y1="13" x2="8" y2="13"></line>
                                <line x1="16" y1="17" x2="8" y2="17"></line>
                                <polyline points="10 9 9 9 8 9"></polyline>
                            </svg>
                        </div>
                        <div class="batch-empty-title">Belum ada berkas.</div>
                        <div class="batch-empty-desc">Pilih jenis dokumen lalu unggah beberapa berkas PDF.</div>
                    </div>

                    <!-- TABEL BERKAS TERPOPULASI (Populated State Figma) -->
                    <div class="batch-table-container" id="batchTableContainer" style="display: none;">
                        <div class="batch-table-scroll">
                            <table class="batch-table">
                                <thead>
                                    <tr>
                                        <th style="width: 242px;">BERKAS</th>
                                        <th style="width: 164px;">PEMOHON</th>
                                        <th style="width: 90px;">PENANDA</th>
                                        <th style="width: 176px;">STATUS</th>
                                        <th style="width: 40px; text-align: center;"></th>
                                    </tr>
                                </thead>
                                <tbody id="batchTableBody">
                                    <!-- Diisi secara dinamis via JavaScript -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Bar Navigasi Pagination -->
                        <div class="batch-pagination-bar" id="batchPaginationBar">
                            <div class="batch-pagination-info" id="batchPaginationInfo">
                                Menampilkan 0 dari 0 berkas
                            </div>
                            <div class="batch-pagination-controls" id="batchPaginationControls">
                                <!-- Kontrol halaman < 1 2 > -->
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN: Ringkasan, Pratinjau Alur, Tombol Aksi -->
            <div class="batch-right-column">
                
                <!-- Card 1: Ringkasan / Alur Dokumen Placeholder (Figma #289:10860 & Kondisi Kosong) -->
                <div class="batch-card batch-side-card" id="sideSummaryCard">
                    <!-- Dinamis: Rendered via JavaScript -->
                </div>

                <!-- Card 2: Pratinjau Alur (Figma #289:10878) -->
                <div class="batch-card batch-side-card" id="sideFlowCard" style="display: none;">
                    <h3 class="batch-side-title">Pratinjau alur</h3>
                    
                    <!-- Timeline Stepper Vertikal -->
                    <div class="batch-flow-timeline" id="batchFlowTimeline">
                        <!-- Step 1: Diajukan -->
                        <div class="batch-flow-node">
                            <div class="batch-flow-node-marker">
                                <div class="batch-flow-circle">1</div>
                                <div class="batch-flow-line"></div>
                            </div>
                            <div class="batch-flow-content">
                                <div class="batch-flow-step-title">Diajukan</div>
                                <div class="batch-flow-step-sub">Staff TU</div>
                            </div>
                        </div>

                        <!-- Step Pejabat (Dinamis via JS) -->
                        <div id="previewDynamicFlowNodes"></div>

                        <!-- Step Selesai -->
                        <div class="batch-flow-node">
                            <div class="batch-flow-node-marker">
                                <div class="batch-flow-circle" id="previewFinalStepNum">3</div>
                            </div>
                            <div class="batch-flow-content" style="padding-bottom: 0;">
                                <div class="batch-flow-step-title">Selesai</div>
                                <div class="batch-flow-step-sub">Nomor dokumen dibuat otomatis</div>
                            </div>
                        </div>
                    </div>

                    <!-- Catatan Otomatisasi Staff TU -->
                    <div class="batch-tu-note">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" style="flex-shrink: 0; margin-top: 1px;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <span id="batchFlowNote">Pemeriksaan TU dilewati karena diajukan oleh Staff TU.</span>
                    </div>
                </div>

                <!-- Card 3: Tombol Aksi Pengajuan (Figma #289:10905) -->
                <div class="batch-card batch-side-card batch-action-card">
                    <button type="submit" class="btn-batch-submit disabled" id="btnBatchSubmit" disabled>
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                        <span id="btnBatchSubmitText">Ajukan Dokumen</span>
                    </button>
                    <div class="batch-action-subtext" id="batchActionSubtext" style="display: none;">
                        2 dokumen yang perlu perhatian tidak ikut diajukan.
                    </div>
                    <button type="button" class="btn-batch-cancel" onclick="window.location.href='<?= base_url('/staff/queue/needs-review') ?>'">
                        Batal
                    </button>
                </div>

            </div>
        </div>
    </form>
</div>

<!-- Modal Tambah Langkah Alur -->
<div id="addStepModal" class="batch-modal-overlay" style="display: none;">
    <div class="batch-modal-card">
        <div class="batch-modal-header">
            <h3 class="batch-modal-title">Tambah Langkah Alur Dokumen</h3>
            <button type="button" class="batch-modal-close" onclick="closeAddStepModal()">&times;</button>
        </div>
        <div class="batch-modal-body">
            <div class="batch-form-group">
                <label class="batch-form-label" for="modalPositionSelect">Jabatan</label>
                <select id="modalPositionSelect" class="batch-form-input" onchange="syncModalStepSelection()">
                    <?php foreach (($structuralPositions ?? []) as $sp): ?>
                        <option value="<?= (int) $sp['structural_position_id'] ?>">
                            <?= e($sp['label']) ?>
                        </option>
                    <?php endforeach; ?>
                    <?php if (!empty($availableLecturers)): ?>
                        <option value="__dosen__">Dosen</option>
                    <?php endif; ?>
                </select>
                <p id="modalPositionHolder" class="batch-modal-hint" style="margin: 6px 0 0 0; font-size: 12px; color: #5B6B82;" hidden></p>
            </div>
            <div class="batch-form-group" id="modalDosenField" hidden>
                <label class="batch-form-label" for="modalDosenSelect">Pilih Dosen <span style="color: #DC2626;">*</span></label>
                <select id="modalDosenSelect" class="batch-form-input" onchange="syncModalConfirmState()">
                    <option value="">-- Pilih Dosen --</option>
                </select>
            </div>
            <div class="batch-form-group">
                <label class="batch-form-label" for="modalActionSelect">Tindakan</label>
                <select id="modalActionSelect" class="batch-form-input">
                    <option value="verify">ACC / Verifikasi</option>
                    <option value="sign">Tanda Tangan</option>
                </select>
            </div>
        </div>
        <div class="batch-modal-footer">
            <button type="button" class="btn-staff-secondary" onclick="closeAddStepModal()">Batal</button>
            <button type="button" class="btn-staff-primary" id="btnConfirmAddStep" onclick="confirmAddStep()">Tambahkan Langkah</button>
        </div>
    </div>
</div>

<!-- Modal Pilih Mahasiswa Pemohon -->
<div id="selectStudentModal" class="batch-modal-overlay" style="display: none;">
    <div class="batch-modal-card">
        <div class="batch-modal-header">
            <h3 class="batch-modal-title">Pilih Mahasiswa Pemohon</h3>
            <button type="button" class="batch-modal-close" onclick="closeSelectStudentModal()">&times;</button>
        </div>
        <div class="batch-modal-body">
            <p style="font-size: 13px; color: #5B6B82; margin: 0 0 12px 0;">
                Pilih mahasiswa untuk berkas: <strong id="modalFileNameSpan" style="color: #0B1F3A;"></strong>
            </p>
            <div class="batch-form-group">
                <input type="text" id="modalStudentSearch" placeholder="Cari nama atau NIM mahasiswa..." class="batch-form-input" oninput="filterStudentList(this.value)">
            </div>
            <div id="modalStudentListContainer" style="max-height: 220px; overflow-y: auto; border: 1px solid #DDE3EC; border-radius: 4px; margin-top: 8px;">
                <!-- Diisi via JavaScript -->
            </div>
        </div>
        <div class="batch-modal-footer">
            <button type="button" class="btn-staff-secondary" onclick="closeSelectStudentModal()">Tutup</button>
        </div>
    </div>
</div>

<!-- Modal Progress: SEDANG MENGUNGGAH (Figma) -->
<div id="uploadProgressModal" class="batch-modal-overlay" style="display: none;">
    <div class="batch-modal-card" style="max-width: 440px;">
        <div class="batch-progress-wrapper">
            <div class="batch-empty-icon-circle" style="width: 56px; height: 56px;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" class="spin-icon">
                    <line x1="12" y1="2" x2="12" y2="6"></line>
                    <line x1="12" y1="18" x2="12" y2="22"></line>
                    <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
                    <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
                    <line x1="2" y1="12" x2="6" y2="12"></line>
                    <line x1="18" y1="12" x2="22" y2="12"></line>
                    <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
                    <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
                </svg>
            </div>
            <div>
                <h3 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 600; color: #0B1F3A;">Sedang Mengajukan Dokumen...</h3>
                <p id="progressSubtitle" style="margin: 0; font-size: 13px; color: #5B6B82;">Menerbitkan nomor pengajuan dan meneruskan ke alur pejabat.</p>
            </div>
            
            <div class="batch-progress-bar-container">
                <div class="batch-progress-bar-fill" id="progressBarFill"></div>
            </div>
            <div id="progressPercentageText" style="font-size: 12px; font-weight: 600; color: #0C7D9E;">0%</div>

            <div class="batch-progress-list" id="progressFileList">
                <!-- Daftar berkas yang sedang diproses -->
            </div>
        </div>
    </div>
</div>

<style>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
.spin-icon {
    animation: spin 1.5s linear infinite;
}
</style>

<script>
const MASTER_STUDENTS = <?= json_encode($students ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const MASTER_DOC_TYPES = <?= json_encode($documentTypes ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const MASTER_POSITIONS = <?= json_encode($positions ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const STRUCTURAL_POSITIONS = <?= json_encode($structuralPositions ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const AVAILABLE_LECTURERS = <?= json_encode($availableLecturers ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const DOSEN_OPTION_VALUE = '__dosen__';
const DEFAULT_ROUTES_BY_TYPE = <?= json_encode($defaultRoutesByType ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const UNIT_NAME = <?= json_encode($unitTitle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const UNIT_TYPE = <?= json_encode((string) ($unitType ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const MAX_FILE_BYTES = 10 * 1024 * 1024;
const MAX_FILES = <?= (int) ($maxFiles ?? 20) ?>;

let selectedDocTypeId = null;
let currentWorkflowSteps = [];
let batchFiles = [];
let currentPage = 1;
const pageSize = 7;
let activeStudentFileIndex = null;
let validationRequest = null;
let validationSequence = 0;
let isValidatingFiles = false;
let isSubmittingBatch = false;

function rotateIdempotencyKey() {
    const input = document.getElementById('hiddenIdempotencyKey');
    if (!input) return;
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        input.value = 'batch_' + window.crypto.randomUUID().replace(/-/g, '');
    } else {
        input.value = 'batch_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 12);
    }
}

 document.addEventListener('DOMContentLoaded', function() {
    setupDragAndDrop();
    renderAll();
});

function triggerFilePicker() {
    if (!selectedDocTypeId) {
        alert('Pilih jenis dokumen terlebih dahulu.');
        document.getElementById('docTypeSelect').focus();
        return;
    }
    document.getElementById('batchFileInput').click();
}

function syncStepSignatureMarkers() {
    const signCount = currentWorkflowSteps.filter(step => step.action === 'sign').length;
    const used = {};
    currentWorkflowSteps.forEach(step => {
        if (step.action !== 'sign') {
            step.signatureMarker = null;
            return;
        }
        const normalized = typeof step.signatureMarker === 'string'
            ? step.signatureMarker.trim().toLowerCase()
            : '';
        const match = normalized.match(/^\{\{ttd_([1-9]\d*)\}\}$/);
        const slotNum = match ? Number(match[1]) : 0;
        if (slotNum >= 1 && slotNum <= signCount && !used[normalized]) {
            step.signatureMarker = normalized;
            used[normalized] = true;
        } else {
            step.signatureMarker = null;
        }
    });
    let nextSlot = 1;
    currentWorkflowSteps.forEach(step => {
        if (step.action === 'sign' && !step.signatureMarker) {
            while (used[`{{ttd_${nextSlot}}}`]) {
                nextSlot++;
            }
            step.signatureMarker = `{{ttd_${nextSlot}}}`;
            used[step.signatureMarker] = true;
            nextSlot++;
        }
    });
}

function handleDocTypeChange(value) {
    selectedDocTypeId = String(value || '');
    document.getElementById('hiddenDocTypeId').value = selectedDocTypeId;
    rotateIdempotencyKey();
    const route = DEFAULT_ROUTES_BY_TYPE[selectedDocTypeId] || [];
    currentWorkflowSteps = route.map(step => {
        const rawRole = String(step.role_label || step.short_role || 'Dosen');
        const positionId = Number(step.position_id || step.lecturer_id) || 0;
        const lecturerId = Number(step.lecturer_id || step.position_id) || 0;
        const approverUserId = Number(step.approver_user_id || step.holder_user_id) || 0;
        const structuralPositionId = step.structural_position_id ? Number(step.structural_position_id) : null;
        return {
            structuralPositionId: structuralPositionId,
            lecturerId: lecturerId,
            approverUserId: approverUserId,
            positionId: positionId,
            role: canonicalStepRole(rawRole),
            signer: String(step.holder_name || ''),
            action: step.action_type === 'sign' ? 'sign' : 'verify',
            signatureMarker: step.action_type === 'sign' && step.signature_marker
                ? String(step.signature_marker).trim().toLowerCase()
                : null
        };
    });
    syncStepSignatureMarkers();
    document.getElementById('step1PromptEmpty').style.display = 'none';
    document.getElementById('workflowStepsList').style.display = 'flex';
    revalidateAllFiles();
}

function isKaprodiRole(role) {
    return /kaprodi|ketua prodi|ketua program studi|kepala prodi|kepala program studi/.test(String(role || '').toLowerCase());
}

function isKajurRole(role) {
    return /kajur|ketua jurusan|kepala jurusan/.test(String(role || '').toLowerCase());
}

function isSekjurRole(role) {
    return /sekjur|sekretaris jurusan/.test(String(role || '').toLowerCase());
}

function classifyStructuralRole(role) {
    if (isKajurRole(role)) return 'kajur';
    if (isKaprodiRole(role)) return 'kaprodi';
    if (isSekjurRole(role)) return 'sekjur';
    return null;
}

function canonicalStepRole(role) {
    return classifyStructuralRole(role) !== null ? String(role || '').trim() : 'Dosen';
}

function getStructuralPositionsList() {
    return Array.isArray(STRUCTURAL_POSITIONS) ? STRUCTURAL_POSITIONS : [];
}

function getAvailableLecturersList() {
    return Array.isArray(AVAILABLE_LECTURERS) ? AVAILABLE_LECTURERS : [];
}

function getMasterPositionsList() {
    return Array.isArray(MASTER_POSITIONS) ? MASTER_POSITIONS : [];
}

function getUsedStepSets(excludeIndex = -1) {
    const usedStruct = {};
    const usedUsers = {};
    currentWorkflowSteps.forEach((step, idx) => {
        if (idx === excludeIndex) return;
        if (step.structuralPositionId) {
            usedStruct[String(step.structuralPositionId)] = true;
        }
        if (step.approverUserId) {
            usedUsers[String(step.approverUserId)] = true;
        }
    });
    return { usedStruct, usedUsers };
}

function getUnusedLecturers(usedUsers) {
    return getAvailableLecturersList().filter(lec => !usedUsers[String(lec.user_id)]);
}

function hasDuplicateStructuralPosition(steps) {
    const seen = new Set();
    for (const step of steps) {
        if (step.structuralPositionId) {
            const key = String(step.structuralPositionId);
            if (seen.has(key)) return true;
            seen.add(key);
        }
    }
    return false;
}

function hasDuplicateApproverUser(steps) {
    const seen = new Set();
    for (const step of steps) {
        const uid = Number(step.approverUserId || 0);
        if (uid > 0) {
            const key = String(uid);
            if (seen.has(key)) return true;
            seen.add(key);
        }
    }
    return false;
}

function hasDuplicateStructuralRole(steps) {
    const seen = new Set();
    for (const step of steps) {
        const key = classifyStructuralRole(step.role);
        if (key !== null) {
            if (seen.has(key)) return true;
            seen.add(key);
        }
    }
    return false;
}

function roleMatchesPosition(role, position) {
    const roleKey = classifyStructuralRole(role);
    const posKey = classifyStructuralRole(position);
    if (roleKey !== null) {
        return roleKey === posKey;
    }
    return posKey === null;
}

function candidatesForStep(step, stepIndex = -1) {
    const sets = getUsedStepSets(stepIndex);
    if (classifyStructuralRole(step.role) === null) {
        const lecturers = getAvailableLecturersList();
        if (lecturers.length) {
            return lecturers
                .filter(lec => Number(lec.id) === Number(step.positionId) || !sets.usedUsers[String(lec.user_id)])
                .map(lec => ({
                    id: Number(lec.id),
                    holder_name: String(lec.name || ''),
                    unit_name: String(lec.unit_name || ''),
                    holder_user_id: Number(lec.user_id || 0),
                    structural_position_id: null
                }));
        }
    }
    const structuralCandidates = getStructuralPositionsList().filter(sp =>
        roleMatchesPosition(step.role, sp.name || sp.short_role || '')
        && (Number(sp.structural_position_id) === Number(step.structuralPositionId)
            || (!sets.usedStruct[String(sp.structural_position_id)] && !sets.usedUsers[String(sp.holder_user_id)]))
    );
    if (structuralCandidates.length) {
        return structuralCandidates.map(sp => ({
            id: Number(sp.position_id),
            holder_name: String(sp.holder_name || ''),
            unit_name: String(sp.unit_name || ''),
            holder_user_id: Number(sp.holder_user_id || 0),
            structural_position_id: Number(sp.structural_position_id)
        }));
    }
    const candidates = getMasterPositionsList().filter(position => roleMatchesPosition(step.role, position.short_role));
    return candidates.length ? candidates : getMasterPositionsList();
}

function renderWorkflowSteps() {
    syncStepSignatureMarkers();
    const container = document.getElementById('dynamicStepsContainer');
    container.innerHTML = '';

    currentWorkflowSteps.forEach((step, index) => {
        const stepNum = index + 2;
        const candidates = candidatesForStep(step, index);
        const options = ['<option value="">Pilih pejabat dalam unit Anda</option>'].concat(candidates.map(position => {
            const selected = Number(step.positionId) === Number(position.id) ? ' selected' : '';
            const label = String(position.holder_name || '') + (position.unit_name ? ' (' + position.unit_name + ')' : '');
            return `<option value="${Number(position.id)}"${selected}>${escapeHtml(label)}</option>`;
        })).join('');
        const markerBadge = step.action === 'sign' && step.signatureMarker
            ? `<code class="batch-step-marker-tag">${escapeHtml(step.signatureMarker)}</code>`
            : '';
        const stepDiv = document.createElement('div');
        stepDiv.className = 'batch-step-item';
        stepDiv.innerHTML = `
            <div class="batch-step-left">
                <div class="batch-grip-icon" title="Urutan ke-${stepNum}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#94A3B8"><circle cx="9" cy="6" r="2"></circle><circle cx="15" cy="6" r="2"></circle><circle cx="9" cy="12" r="2"></circle><circle cx="15" cy="12" r="2"></circle><circle cx="9" cy="18" r="2"></circle><circle cx="15" cy="18" r="2"></circle></svg>
                </div>
                <div class="batch-step-num">${stepNum}</div>
                <div class="batch-step-info">
                    <div class="batch-step-role-title"><span>${escapeHtml(step.role)}</span>${markerBadge}</div>
                    <div class="batch-step-user-row">
                        <svg class="batch-step-user-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <select class="batch-step-action-select batch-step-position-select" aria-label="Pejabat langkah ${stepNum}" onchange="updateStepPosition(${index}, this.value)">${options}</select>
                    </div>
                </div>
            </div>
            <div class="batch-step-right">
                <select class="batch-step-action-select" aria-label="Tindakan langkah ${stepNum}" onchange="updateStepAction(${index}, this.value)">
                    <option value="verify" ${step.action === 'verify' ? 'selected' : ''}>ACC</option>
                    <option value="sign" ${step.action === 'sign' ? 'selected' : ''}>Tanda Tangan</option>
                </select>
                <button type="button" class="batch-btn-icon" onclick="moveStepItem(${index}, -1)" title="Pindah ke Atas" aria-label="Pindah ke Atas"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="18 15 12 9 6 15"></polyline></svg></button>
                <button type="button" class="batch-btn-icon" onclick="moveStepItem(${index}, 1)" title="Pindah ke Bawah" aria-label="Pindah ke Bawah"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"></polyline></svg></button>
                <button type="button" class="batch-btn-icon danger" onclick="deleteStepItem(${index})" title="Hapus Langkah"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button>
            </div>`;
        container.appendChild(stepDiv);
    });

    const valid = isWorkflowValid();
    const hasSignStep = currentWorkflowSteps.some(step => step.action === 'sign');
    const duplicateStructural = hasDuplicateStructuralPosition(currentWorkflowSteps);
    const duplicatePerson = hasDuplicateApproverUser(currentWorkflowSteps);
    document.getElementById('stepValidationText').textContent = valid
        ? `Alur berisi ${currentWorkflowSteps.length} langkah dari pejabat unit yang tersedia.`
        : (duplicateStructural
            ? 'Jabatan struktural tidak boleh duplikat dalam satu alur.'
            : (duplicatePerson
                ? 'Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.'
                : (!hasSignStep && currentWorkflowSteps.length > 0
                    ? 'Tambahkan minimal 1 langkah Tanda Tangan pada alur pengajuan.'
                    : 'Lengkapi pejabat aktif untuk setiap langkah alur.')));
    document.getElementById('stepValidationBanner').classList.toggle('invalid', !valid);
}

function isWorkflowValid() {
    return currentWorkflowSteps.length > 0
        && currentWorkflowSteps.length <= 8
        && currentWorkflowSteps.every(step => Number(step.positionId) > 0 && ['sign', 'verify'].includes(step.action))
        && currentWorkflowSteps.some(step => step.action === 'sign')
        && !hasDuplicateStructuralPosition(currentWorkflowSteps)
        && !hasDuplicateApproverUser(currentWorkflowSteps);
}

function updateStepPosition(index, positionId) {
    const step = currentWorkflowSteps[index];
    if (!step) return;
    const numericId = Number(positionId);
    const isDosenStep = classifyStructuralRole(step.role) === null;

    if (isDosenStep) {
        const lec = getAvailableLecturersList().find(item => Number(item.id) === numericId);
        if (lec) {
            const targetUid = Number(lec.user_id || 0);
            if (targetUid > 0 && currentWorkflowSteps.some((other, idx) => idx !== index && Number(other.approverUserId || 0) === targetUid)) {
                alert('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.');
                renderWorkflowSteps();
                return;
            }
            step.structuralPositionId = null;
            step.lecturerId = Number(lec.id);
            step.positionId = Number(lec.id);
            step.approverUserId = targetUid;
            step.role = 'Dosen';
            step.signer = String(lec.name || '');
        } else {
            step.positionId = 0;
            step.lecturerId = 0;
            step.approverUserId = 0;
            step.signer = '';
        }
        rotateIdempotencyKey();
        revalidateAllFiles();
        return;
    }

    const sp = getStructuralPositionsList().find(item => Number(item.position_id) === numericId && roleMatchesPosition(step.role, item.name || item.short_role || ''));
    if (sp) {
        const spId = Number(sp.structural_position_id);
        const targetUid = Number(sp.holder_user_id || 0);
        if (currentWorkflowSteps.some((other, idx) => idx !== index && Number(other.structuralPositionId || 0) === spId)) {
            alert(`Jabatan struktural ${sp.short_role} tidak boleh duplikat dalam satu alur.`);
            renderWorkflowSteps();
            return;
        }
        if (targetUid > 0 && currentWorkflowSteps.some((other, idx) => idx !== index && Number(other.approverUserId || 0) === targetUid)) {
            alert('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.');
            renderWorkflowSteps();
            return;
        }
        step.structuralPositionId = spId;
        step.lecturerId = Number(sp.position_id);
        step.positionId = Number(sp.position_id);
        step.approverUserId = targetUid;
        step.role = canonicalStepRole(sp.short_role || sp.name);
        step.signer = String(sp.holder_name || '');
    } else {
        const position = getMasterPositionsList().find(item => Number(item.id) === numericId);
        if (position) {
            const targetUid = Number(position.holder_user_id || 0);
            if (targetUid > 0 && currentWorkflowSteps.some((other, idx) => idx !== index && Number(other.approverUserId || 0) === targetUid)) {
                alert('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.');
                renderWorkflowSteps();
                return;
            }
            step.positionId = Number(position.id);
            step.lecturerId = Number(position.id);
            step.approverUserId = targetUid;
            step.role = canonicalStepRole(position.short_role);
            step.signer = String(position.holder_name || '');
        } else {
            step.positionId = 0;
            step.lecturerId = 0;
            step.approverUserId = 0;
            step.structuralPositionId = null;
            step.signer = '';
        }
    }
    rotateIdempotencyKey();
    revalidateAllFiles();
}

function updateStepAction(index, action) {
    if (currentWorkflowSteps[index]) {
        currentWorkflowSteps[index].action = action;
        syncStepSignatureMarkers();
        rotateIdempotencyKey();
        revalidateAllFiles();
    }
}

function moveStepItem(index, direction) {
    const target = index + direction;
    if (target < 0 || target >= currentWorkflowSteps.length) return;
    [currentWorkflowSteps[index], currentWorkflowSteps[target]] = [currentWorkflowSteps[target], currentWorkflowSteps[index]];
    syncStepSignatureMarkers();
    rotateIdempotencyKey();
    revalidateAllFiles();
}

function deleteStepItem(index) {
    if (!confirm('Hapus langkah ini dari alur pengajuan massal?')) return;
    currentWorkflowSteps.splice(index, 1);
    syncStepSignatureMarkers();
    rotateIdempotencyKey();
    revalidateAllFiles();
}

function populateModalDosenSelect(usedUsers) {
    const dosenSelect = document.getElementById('modalDosenSelect');
    if (!dosenSelect) return;
    const unused = getUnusedLecturers(usedUsers);
    dosenSelect.innerHTML = '';

    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = unused.length ? '-- Pilih Dosen --' : 'Tidak ada dosen yang tersedia';
    dosenSelect.appendChild(placeholder);

    unused.forEach(lec => {
        const opt = document.createElement('option');
        opt.value = String(lec.id);
        opt.textContent = String(lec.name || '');
        dosenSelect.appendChild(opt);
    });
    dosenSelect.value = '';
}

function syncModalConfirmState() {
    const posSelect = document.getElementById('modalPositionSelect');
    const dosenSelect = document.getElementById('modalDosenSelect');
    const confirmBtn = document.getElementById('btnConfirmAddStep');
    if (!confirmBtn) return;
    const val = posSelect ? posSelect.value : '';
    if (val === DOSEN_OPTION_VALUE) {
        confirmBtn.disabled = !(dosenSelect && dosenSelect.value);
        return;
    }
    const sp = getStructuralPositionsList().find(item => String(item.structural_position_id) === String(val));
    confirmBtn.disabled = !(sp && sp.holder_name);
}

function syncModalStepSelection() {
    const posSelect = document.getElementById('modalPositionSelect');
    const holder = document.getElementById('modalPositionHolder');
    const dosenField = document.getElementById('modalDosenField');
    const dosenSelect = document.getElementById('modalDosenSelect');
    const val = posSelect ? posSelect.value : '';

    if (val === DOSEN_OPTION_VALUE) {
        if (holder) {
            holder.textContent = '';
            holder.hidden = true;
        }
        if (dosenField) dosenField.hidden = false;
        const sets = getUsedStepSets();
        populateModalDosenSelect(sets.usedUsers);
        syncModalConfirmState();
        return;
    }

    if (dosenField) dosenField.hidden = true;
    if (dosenSelect) dosenSelect.value = '';

    const sp = getStructuralPositionsList().find(item => String(item.structural_position_id) === String(val));
    if (sp && sp.holder_name) {
        if (holder) {
            holder.textContent = 'Pemegang jabatan saat ini: ' + sp.holder_name;
            holder.hidden = false;
        }
    } else if (holder) {
        holder.textContent = '';
        holder.hidden = true;
    }
    syncModalConfirmState();
}

function openAddStepModal() {
    if (!selectedDocTypeId) {
        alert('Pilih jenis dokumen terlebih dahulu.');
        return;
    }
    const select = document.getElementById('modalPositionSelect');
    const sets = getUsedStepSets();
    const unusedLecturers = getUnusedLecturers(sets.usedUsers);

    select.innerHTML = '';
    let available = 0;

    getStructuralPositionsList().forEach(sp => {
        const spId = String(sp.structural_position_id);
        const holderUid = String(sp.holder_user_id || '');
        if (sets.usedStruct[spId] || (holderUid && sets.usedUsers[holderUid])) return;
        const opt = document.createElement('option');
        opt.value = spId;
        opt.textContent = String(sp.label || sp.name || '');
        select.appendChild(opt);
        available++;
    });

    if (unusedLecturers.length > 0) {
        const dosenOpt = document.createElement('option');
        dosenOpt.value = DOSEN_OPTION_VALUE;
        dosenOpt.textContent = 'Dosen';
        select.appendChild(dosenOpt);
        available++;
    }

    if (!available) {
        const none = document.createElement('option');
        none.value = '';
        none.textContent = 'Tidak ada jabatan atau dosen yang tersedia';
        select.appendChild(none);
        select.value = '';
    } else {
        select.value = select.options[0].value;
    }

    syncModalStepSelection();
    document.getElementById('addStepModal').style.display = 'flex';
}

function closeAddStepModal() {
    document.getElementById('addStepModal').style.display = 'none';
}

function confirmAddStep() {
    if (currentWorkflowSteps.length >= 8) {
        alert('Maksimal 8 langkah alur.');
        return;
    }
    const val = document.getElementById('modalPositionSelect').value;
    const action = document.getElementById('modalActionSelect').value;
    const sets = getUsedStepSets();

    if (val === DOSEN_OPTION_VALUE) {
        const lecId = document.getElementById('modalDosenSelect') ? document.getElementById('modalDosenSelect').value : '';
        const lec = getAvailableLecturersList().find(item => String(item.id) === String(lecId));
        if (!lec) {
            alert('Pilih dosen aktif dari daftar yang tersedia.');
            return;
        }
        const targetUid = Number(lec.user_id || 0);
        if (targetUid > 0 && sets.usedUsers[String(targetUid)]) {
            alert('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.');
            return;
        }
        currentWorkflowSteps.push({
            structuralPositionId: null,
            lecturerId: Number(lec.id),
            approverUserId: targetUid,
            positionId: Number(lec.id),
            role: 'Dosen',
            signer: String(lec.name || ''),
            action: action,
            signatureMarker: null
        });
        syncStepSignatureMarkers();
        rotateIdempotencyKey();
        closeAddStepModal();
        revalidateAllFiles();
        return;
    }

    const sp = getStructuralPositionsList().find(item => String(item.structural_position_id) === String(val));
    if (!sp) {
        alert('Pilih jabatan aktif dari unit yang tersedia.');
        return;
    }
    const spId = Number(sp.structural_position_id);
    const holderUid = Number(sp.holder_user_id || 0);
    if (sets.usedStruct[String(spId)]) {
        alert(`Jabatan struktural ${sp.short_role} tidak boleh duplikat dalam satu alur.`);
        return;
    }
    if (holderUid > 0 && sets.usedUsers[String(holderUid)]) {
        alert('Personil dosen yang sama tidak boleh dipilih lebih dari sekali dalam satu alur.');
        return;
    }

    currentWorkflowSteps.push({
        structuralPositionId: spId,
        lecturerId: Number(sp.position_id),
        approverUserId: holderUid,
        positionId: Number(sp.position_id),
        role: canonicalStepRole(sp.short_role || sp.name),
        signer: String(sp.holder_name || ''),
        action: action,
        signatureMarker: null
    });
    syncStepSignatureMarkers();
    rotateIdempotencyKey();
    closeAddStepModal();
    revalidateAllFiles();
}

function clearAllFiles() {
    cancelValidationRequest();
    batchFiles = [];
    currentPage = 1;
    rotateIdempotencyKey();
    document.getElementById('batchFileInput').value = '';
    renderAll();
}

function setupDragAndDrop() {
    const dropzone = document.getElementById('batchDropzone');
    if (!dropzone) return;
    ['dragenter', 'dragover'].forEach(name => dropzone.addEventListener(name, event => {
        event.preventDefault();
        event.stopPropagation();
        dropzone.classList.add('dragover');
    }));
    ['dragleave', 'drop'].forEach(name => dropzone.addEventListener(name, event => {
        event.preventDefault();
        event.stopPropagation();
        dropzone.classList.remove('dragover');
    }));
    dropzone.addEventListener('drop', event => handleFiles(event.dataTransfer.files));
}

function handleFileSelect(event) {
    handleFiles(event.target.files);
    event.target.value = '';
}

function handleFiles(files) {
    if (!files || files.length === 0) return;
    if (!selectedDocTypeId) {
        alert('Pilih jenis dokumen terlebih dahulu.');
        return;
    }
    if (batchFiles.length + files.length > MAX_FILES) {
        alert(`Maksimal ${MAX_FILES} berkas dalam satu pengajuan.`);
        return;
    }

    Array.from(files).forEach(file => {
        const item = {
            file: file,
            fileName: file.name,
            fileSize: formatSize(file.size),
            studentName: null,
            nim: null,
            unit: '',
            manualSelection: false,
            status: 'attention',
            markerValid: false,
            expectedMarkers: [],
            foundMarkers: [],
            missingMarkers: [],
            orphanMarkers: [],
            conflictType: null,
            clientInvalid: false,
            warningMsg: '',
            errorMsg: ''
        };
        if (!file.name.toLowerCase().endsWith('.pdf')) {
            item.clientInvalid = true;
            item.errorMsg = 'Ekstensi berkas harus PDF.';
        } else if (file.size <= 0 || file.size > MAX_FILE_BYTES) {
            item.clientInvalid = true;
            item.errorMsg = 'Ukuran berkas harus lebih dari 0 dan maksimal 10 MB.';
        } else {
            const detected = matchStudentFromFilename(file.name);
            if (detected) {
                item.nim = String(detected.student.nim_nip);
                item.studentName = String(detected.student.name);
                item.unit = String(detected.student.unit_name || '');
                item.warningMsg = detected.warning || '';
                item.status = 'pending';
            } else {
                item.errorMsg = 'NIM pada nama berkas tidak cocok dengan mahasiswa aktif dalam cakupan unit; pilih pemohon secara manual.';
            }
        }
        batchFiles.push(item);
    });
    currentPage = 1;
    rotateIdempotencyKey();
    renderAll();
    validatePendingFiles();
}

function renderAll() {
    renderWorkflowSteps();
    renderTable();
    renderSummary();
    renderTimelinePreview();
    renderActionButtons();
    renderValidationBanner();
}

function cancelValidationRequest() {
    validationSequence++;
    if (validationRequest) {
        validationRequest.abort();
        validationRequest = null;
    }
    isValidatingFiles = false;
}

function revalidateAllFiles() {
    cancelValidationRequest();
    batchFiles.forEach(file => {
        file.markerValid = false;
        file.expectedMarkers = [];
        file.foundMarkers = [];
        file.missingMarkers = [];
        file.orphanMarkers = [];
        file.conflictType = null;
        if (file.studentName && file.nim && file.file) {
            file.status = 'pending';
            file.errorMsg = '';
        }
    });
    renderAll();
    validatePendingFiles();
}

function createBatchFormData(form, files, existingQueue = null) {
    syncStepSignatureMarkers();
    document.getElementById('hiddenDocumentsData').value = JSON.stringify(files.map(file => ({
        nim: file.nim,
        manual: file.manualSelection === true
    })));
    document.getElementById('hiddenRouteSteps').value = JSON.stringify(currentWorkflowSteps.map(step => {
        const payload = {
            structural_position_id: step.structuralPositionId ? Number(step.structuralPositionId) : null,
            lecturer_id: Number(step.lecturerId || step.positionId || 0) || null,
            approver_user_id: Number(step.approverUserId || 0) || null,
            position_id: Number(step.positionId || step.lecturerId || 0),
            role_label: step.role,
            action_type: step.action
        };
        if (step.action === 'sign' && step.signatureMarker) {
            payload.signature_marker = step.signatureMarker;
        }
        return payload;
    }));

    const formData = new FormData(form);
    if (Array.isArray(existingQueue)) {
        formData.append('existing_queue', JSON.stringify(existingQueue));
    }
    files.forEach(file => formData.append('documents[]', file.file, file.fileName));
    return formData;
}

function validatePendingFiles() {
    const pendingFiles = batchFiles.filter(file => file.status === 'pending');
    if (pendingFiles.length === 0) {
        renderAll();
        return;
    }
    if (!selectedDocTypeId || !isWorkflowValid()) {
        pendingFiles.forEach(file => {
            file.status = 'attention';
            file.errorMsg = 'Pilih jenis dokumen dan lengkapi alur pejabat sebelum memeriksa berkas.';
        });
        renderAll();
        return;
    }

    cancelValidationRequest();
    const sequence = ++validationSequence;
    const requestFiles = [...pendingFiles];
    const requestSet = new Set(requestFiles);
    const existingQueue = [];
    batchFiles.forEach((file, idx) => {
        if (!requestSet.has(file) && !file.clientInvalid) {
            existingQueue.push({
                index: idx,
                file_name: String(file.fileName || ''),
                nim: String(file.nim || '')
            });
        }
    });
    const formData = createBatchFormData(document.getElementById('batchSubmissionForm'), requestFiles, existingQueue);
    const xhr = new XMLHttpRequest();
    validationRequest = xhr;
    isValidatingFiles = true;
    renderAll();
    xhr.open('POST', '<?= base_url('/staff/batch/validate') ?>', true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.onload = () => {
        if (sequence !== validationSequence) return;
        validationRequest = null;
        isValidatingFiles = false;
        const result = parseJsonResponse(xhr.responseText);
        if (result && Array.isArray(result.files)) {
            updateValidationResults(result.files, requestFiles);
        }
        if (xhr.status < 200 || xhr.status >= 300 || !result || !result.success) {
            const message = (result && result.message) || 'Pemeriksaan berkas gagal. Silakan coba lagi.';
            requestFiles.forEach(file => {
                if (file.status === 'pending') {
                    file.status = 'attention';
                    file.errorMsg = message;
                }
            });
        }
        renderAll();
    };
    xhr.onerror = () => {
        if (sequence !== validationSequence) return;
        validationRequest = null;
        isValidatingFiles = false;
        requestFiles.forEach(file => {
            if (file.status === 'pending') {
                file.status = 'attention';
                file.errorMsg = 'Koneksi terputus saat memeriksa PDF. Coba pilih ulang berkas.';
            }
        });
        renderAll();
    };
    xhr.onabort = () => {
        if (sequence !== validationSequence) return;
        validationRequest = null;
        isValidatingFiles = false;
    };
    xhr.send(formData);
}

function parseJsonResponse(body) {
    try {
        return JSON.parse(body);
    } catch (error) {
        return null;
    }
}

function updateValidationResults(results, requestFiles) {
    results.forEach(result => {
        const file = requestFiles[Number(result.index)];
        if (!file) return;
        file.expectedMarkers = Array.isArray(result.expected_markers) ? result.expected_markers : [];
        file.foundMarkers = Array.isArray(result.found_markers) ? result.found_markers : [];
        file.missingMarkers = Array.isArray(result.missing_markers) ? result.missing_markers : [];
        file.orphanMarkers = Array.isArray(result.orphan_markers) ? result.orphan_markers : [];
        file.conflictType = result.conflict_type || null;
        file.markerValid = result.success === true;
        file.status = result.success === true ? 'ready' : 'attention';
        file.errorMsg = result.error || '';
        if (typeof result.warning === 'string' && result.warning.trim() !== '') {
            file.warningMsg = result.warning.trim();
        } else if (result.warning === null && file.manualSelection) {
            file.warningMsg = '';
        }
        if (result.nim) file.nim = String(result.nim);
        if (result.student_name) file.studentName = String(result.student_name);
    });
}

function renderValidationBanner() {
    const banner = document.getElementById('batchValidationBanner');
    if (!banner) return;
    if (batchFiles.length === 0) {
        banner.style.display = 'none';
        return;
    }

    const readyCount = batchFiles.filter(file => file.status === 'ready' && file.markerValid).length;
    const attentionCount = batchFiles.filter(file => file.status === 'attention').length;
    const pendingCount = batchFiles.length - readyCount - attentionCount;
    banner.style.display = 'flex';
    banner.className = 'batch-validation-banner';
    if (isValidatingFiles || pendingCount > 0) {
        banner.classList.add('pending');
        banner.textContent = isValidatingFiles
            ? `Sedang memeriksa isi PDF dan variabel pada ${pendingCount || batchFiles.length} berkas...`
            : 'Pemeriksaan menunggu alur dokumen yang valid.';
    } else if (readyCount === batchFiles.length) {
        banner.classList.add('success');
        banner.textContent = `${readyCount} berkas lolos pemeriksaan. Setiap PDF memiliki penanda sistem sesuai jenis dokumen dan alur.`;
    } else {
        banner.classList.add('warning');
        banner.textContent = `${attentionCount} berkas perlu diperbaiki. Pengajuan akan terbuka setelah semua berkas lolos pemeriksaan.`;
    }
}

function renderTable() {
    const emptyState = document.getElementById('batchEmptyState');
    const tableContainer = document.getElementById('batchTableContainer');
    const tbody = document.getElementById('batchTableBody');
    const countSummary = document.getElementById('fileCountSummary');
    const clearButton = document.getElementById('btnClearAll');
    if (batchFiles.length === 0) {
        emptyState.style.display = 'flex';
        tableContainer.style.display = 'none';
        countSummary.textContent = '0 berkas · 0 lolos pemeriksaan · 0 perlu perhatian';
        clearButton.style.display = 'none';
        return;
    }

    emptyState.style.display = 'none';
    tableContainer.style.display = 'block';
    clearButton.style.display = 'block';
    const ready = batchFiles.filter(file => file.status === 'ready').length;
    const attention = batchFiles.filter(file => file.status === 'attention').length;
    const pending = batchFiles.length - ready - attention;
    countSummary.textContent = `${batchFiles.length} berkas · ${ready} lolos cek · ${pending} diperiksa · ${attention} perlu perhatian`;

    const totalPages = Math.ceil(batchFiles.length / pageSize);
    currentPage = Math.min(currentPage, totalPages);
    const start = (currentPage - 1) * pageSize;
    const end = Math.min(start + pageSize, batchFiles.length);
    tbody.innerHTML = '';
    batchFiles.slice(start, end).forEach((file, offset) => {
        const index = start + offset;
        const ready = file.status === 'ready' && file.markerValid;
        const markerClass = file.markerValid ? 'success' : (file.status === 'pending' ? 'pending' : 'warning');
        const markerLabel = file.markerValid
            ? 'Lengkap'
            : (file.status === 'pending'
                ? 'Memeriksa'
                : (Array.isArray(file.orphanMarkers) && file.orphanMarkers.length
                    ? 'Penanda yatim'
                    : (file.expectedMarkers.length ? 'Tidak lengkap' : 'Belum dicek')));
        const markerTitle = file.expectedMarkers.length
            ? `Wajib: ${file.expectedMarkers.join(', ')}${file.missingMarkers.length ? `; belum ada: ${file.missingMarkers.join(', ')}` : ''}${Array.isArray(file.orphanMarkers) && file.orphanMarkers.length ? `; yatim: ${file.orphanMarkers.join(', ')}` : ''}`
            : 'Penanda akan diperiksa dari isi PDF oleh server.';
        const tr = document.createElement('tr');
        const studentContent = file.clientInvalid
            ? `<div class="batch-student-cell"><span class="batch-client-invalid-hint">Perbaiki berkas terlebih dahulu</span></div>`
            : (file.studentName && file.nim
                ? `<div class="batch-student-cell"><div class="batch-student-name">${escapeHtml(file.studentName)}</div><div class="batch-student-nim">${escapeHtml(file.nim)}</div><div class="batch-student-unit-tag">${escapeHtml(file.unit)}</div><div class="batch-detected-tag${file.warningMsg ? ' warning' : ''}">${file.manualSelection ? 'Pemohon dipilih manual' : (file.warningMsg ? escapeHtml(file.warningMsg) : 'NIM dan nama cocok dengan database')}</div><button type="button" class="btn-select-student" data-student-index="${index}">Ubah pemohon</button></div>`
                : `<div class="batch-student-cell"><button type="button" class="btn-select-student" data-student-index="${index}"><span>Pilih pemohon</span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg></button></div>`);
        tr.innerHTML = `
            <td><div class="batch-file-cell"><div class="batch-pdf-tag"><span>PDF</span></div><div class="batch-file-info"><div class="batch-file-name" title="${escapeHtml(file.fileName)}">${escapeHtml(file.fileName)}</div><div class="batch-file-size">${escapeHtml(file.fileSize)}</div></div></div></td>
            <td>${studentContent}</td>
            <td><div class="batch-status-cell"><div class="batch-badge ${markerClass}" title="${escapeHtml(markerTitle)}"><span>${markerLabel}</span></div><div class="batch-marker-details">${file.foundMarkers.length}/${file.expectedMarkers.length || '—'} penanda</div></div></td>
            <td><div class="batch-status-cell"><div class="batch-badge ${ready ? 'success' : (file.status === 'pending' ? 'pending' : 'warning')}"><span>${ready ? 'Siap diajukan' : (file.status === 'pending' ? 'Memeriksa' : 'Perlu perhatian')}</span></div>${file.errorMsg ? `<div class="batch-status-error-msg">${escapeHtml(file.errorMsg)}</div>` : ''}</div></td>
            <td style="text-align:center"><button type="button" class="batch-btn-icon" data-delete-index="${index}" title="Hapus Berkas"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#737780" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg></button></td>`;
        tbody.appendChild(tr);
    });
    tbody.querySelectorAll('[data-student-index]').forEach(button => button.addEventListener('click', () => openSelectStudentModal(Number(button.dataset.studentIndex))));
    tbody.querySelectorAll('[data-delete-index]').forEach(button => button.addEventListener('click', () => deleteFile(Number(button.dataset.deleteIndex))));
    renderPagination(batchFiles.length, start, end, totalPages);
}

function renderPagination(total, start, end, totalPages) {
    const info = document.getElementById('batchPaginationInfo');
    const controls = document.getElementById('batchPaginationControls');
    info.textContent = `Menampilkan ${end - start} dari ${total} berkas`;
    controls.innerHTML = '';
    const previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'batch-page-btn';
    previous.textContent = '<';
    previous.disabled = currentPage <= 1;
    previous.onclick = () => { if (currentPage > 1) { currentPage--; renderTable(); } };
    controls.appendChild(previous);
    for (let page = 1; page <= totalPages; page++) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = `batch-page-btn ${page === currentPage ? 'active' : ''}`;
        button.textContent = page;
        button.onclick = () => { currentPage = page; renderTable(); };
        controls.appendChild(button);
    }
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'batch-page-btn';
    next.textContent = '>';
    next.disabled = currentPage >= totalPages;
    next.onclick = () => { if (currentPage < totalPages) { currentPage++; renderTable(); } };
    controls.appendChild(next);
}

function requeueDuplicateConflictFiles() {
    batchFiles.forEach(file => {
        if (
            file.status === 'attention'
            && !file.clientInvalid
            && file.studentName
            && file.nim
            && (file.conflictType === 'duplicate_file' || file.conflictType === 'duplicate_nim')
        ) {
            file.status = 'pending';
            file.markerValid = false;
            file.conflictType = null;
            file.errorMsg = '';
        }
    });
}

function deleteFile(index) {
    cancelValidationRequest();
    batchFiles.splice(index, 1);
    rotateIdempotencyKey();
    requeueDuplicateConflictFiles();
    renderAll();
    validatePendingFiles();
}

function renderSummary() {
    const summary = document.getElementById('sideSummaryCard');
    const ready = batchFiles.filter(file => file.status === 'ready' && file.markerValid).length;
    const attention = batchFiles.filter(file => file.status === 'attention').length;
    const pending = batchFiles.filter(file => file.status === 'pending').length;
    if (!selectedDocTypeId && batchFiles.length === 0) {
        summary.innerHTML = '<h3 class="batch-side-title">Alur dokumen</h3><div style="height:220px;padding:24px;background:#F8FBFD;border-radius:4px;border:1px solid #DDE3EC;display:flex;align-items:center;justify-content:center;text-align:center;color:#0B1F3A">Alur akan tampil setelah jenis dokumen dipilih.</div>';
        return;
    }
    const selectedType = MASTER_DOC_TYPES.find(type => String(type.id) === selectedDocTypeId);
    summary.innerHTML = `<h3 class="batch-side-title">Ringkasan</h3><div class="batch-summary-rows">
        <div class="batch-summary-row"><span class="batch-summary-label">Total berkas</span><span class="batch-summary-value">${batchFiles.length}</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Lolos pemeriksaan</span><span class="batch-summary-value success">${ready}</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Sedang diperiksa</span><span class="batch-summary-value text-sm">${pending}</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Perlu perhatian</span><span class="batch-summary-value warning">${attention}</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Alur</span><span class="batch-summary-value text-sm">${currentWorkflowSteps.length} langkah</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Unit staff</span><span class="batch-summary-value text-sm">${escapeHtml(UNIT_NAME || '-')}</span></div>
        <div class="batch-summary-row"><span class="batch-summary-label">Jenis dokumen</span><span class="batch-summary-value text-sm">${escapeHtml(selectedType ? selectedType.name : '-')}</span></div>
        </div>`;
}

function renderTimelinePreview() {
    const card = document.getElementById('sideFlowCard');
    const container = document.getElementById('previewDynamicFlowNodes');
    const finalNumber = document.getElementById('previewFinalStepNum');
    if (!selectedDocTypeId) {
        card.style.display = 'none';
        return;
    }
    card.style.display = 'block';
    container.innerHTML = '';
    currentWorkflowSteps.forEach((step, index) => {
        const position = getMasterPositionsList().find(item => Number(item.id) === Number(step.positionId));
        const candidateUnits = new Set(candidatesForStep(step, index).map(item => item.unit_name));
        const dynamicSigner = UNIT_TYPE === 'jurusan' && candidateUnits.size > 1 && isKaprodiRole(step.role);
        const node = document.createElement('div');
        node.className = 'batch-flow-node';
        const signerText = dynamicSigner
            ? 'Kaprodi sesuai unit mahasiswa'
            : (step.signer || (position ? position.holder_name : 'Pejabat belum dipilih'));
        const actionLabel = step.action === 'sign'
            ? (step.signatureMarker ? `Tanda Tangan · ${step.signatureMarker}` : 'Tanda Tangan')
            : 'ACC / Verifikasi';
        node.innerHTML = `<div class="batch-flow-node-marker"><div class="batch-flow-circle">${index + 2}</div><div class="batch-flow-line"></div></div><div class="batch-flow-content"><div class="batch-flow-step-title">${escapeHtml(step.role)}</div><div class="batch-flow-step-sub">${escapeHtml(signerText)}</div><div class="batch-flow-action-badge"><span>${escapeHtml(actionLabel)}</span></div></div>`;
        container.appendChild(node);
    });
    const hasUnitBasedApprover = UNIT_TYPE === 'jurusan'
        && currentWorkflowSteps.some(step => isKaprodiRole(step.role) || isKajurRole(step.role));
    document.getElementById('batchFlowNote').textContent = hasUnitBasedApprover
        ? 'Kaprodi dan Kajur ditetapkan berdasarkan unit akademik setiap mahasiswa.'
        : 'Pemeriksaan TU dilewati karena diajukan oleh Staff TU.';
    finalNumber.textContent = String(currentWorkflowSteps.length + 2);
}

function renderActionButtons() {
    const button = document.getElementById('btnBatchSubmit');
    const text = document.getElementById('btnBatchSubmitText');
    const subtext = document.getElementById('batchActionSubtext');
    const readyCount = batchFiles.filter(file => file.status === 'ready' && file.markerValid).length;
    const attentionCount = batchFiles.length - readyCount;
    const canSubmit = readyCount > 0
        && readyCount === batchFiles.length
        && !isValidatingFiles
        && selectedDocTypeId
        && isWorkflowValid();
    button.disabled = !canSubmit;
    button.classList.toggle('disabled', !canSubmit);
    text.textContent = canSubmit ? `Ajukan ${readyCount} Dokumen` : 'Ajukan Dokumen';
    subtext.style.display = attentionCount > 0 || isValidatingFiles ? 'block' : 'none';
    subtext.textContent = isValidatingFiles
        ? 'Tunggu sampai pemeriksaan variabel pada semua PDF selesai.'
        : (attentionCount > 0 ? `${attentionCount} berkas belum lolos. Perbaiki atau hapus sebelum mengajukan.` : '');
}

function openSelectStudentModal(index) {
    activeStudentFileIndex = index;
    document.getElementById('modalFileNameSpan').textContent = batchFiles[index].fileName;
    document.getElementById('modalStudentSearch').value = '';
    renderStudentModalList(MASTER_STUDENTS);
    document.getElementById('selectStudentModal').style.display = 'flex';
}

function closeSelectStudentModal() {
    document.getElementById('selectStudentModal').style.display = 'none';
    activeStudentFileIndex = null;
}

function filterStudentList(keyword) {
    const query = keyword.toLowerCase().trim();
    const filtered = MASTER_STUDENTS.filter(student => !query
        || String(student.name || '').toLowerCase().includes(query)
        || String(student.nim_nip || '').toLowerCase().includes(query));
    renderStudentModalList(filtered);
}

function renderStudentModalList(students) {
    const container = document.getElementById('modalStudentListContainer');
    container.innerHTML = '';
    if (!students.length) {
        container.innerHTML = '<div style="padding:16px;text-align:center;color:#5B6B82;font-size:13px">Tidak ada mahasiswa pada unit yang dikelola.</div>';
        return;
    }
    students.forEach(student => {
        const row = document.createElement('button');
        row.type = 'button';
        row.style.cssText = 'width:100%;padding:10px 14px;border:0;border-bottom:1px solid #EEF2F6;background:#FFFFFF;text-align:left;cursor:pointer';
        row.innerHTML = `<div style="font-weight:600;font-size:13px;color:#0B1F3A">${escapeHtml(student.name)}</div><div style="font-size:11px;color:#5B6B82;font-family:monospace">${escapeHtml(student.nim_nip)} - ${escapeHtml(student.unit_name || '')}</div>`;
        row.addEventListener('click', () => selectStudentForFile(student));
        container.appendChild(row);
    });
}

function selectStudentForFile(student) {
    const file = batchFiles[activeStudentFileIndex];
    if (!file || file.clientInvalid) {
        closeSelectStudentModal();
        return;
    }
    file.nim = String(student.nim_nip);
    file.studentName = String(student.name);
    file.unit = String(student.unit_name || '');
    file.manualSelection = true;
    file.warningMsg = '';
    file.status = 'pending';
    file.markerValid = false;
    file.expectedMarkers = [];
    file.foundMarkers = [];
    file.missingMarkers = [];
    file.orphanMarkers = [];
    file.conflictType = null;
    file.errorMsg = '';
    rotateIdempotencyKey();
    requeueDuplicateConflictFiles();
    closeSelectStudentModal();
    renderAll();
    validatePendingFiles();
}

function handleFormSubmit(event) {
    event.preventDefault();
    if (isSubmittingBatch) {
        return false;
    }
    if (!selectedDocTypeId || !isWorkflowValid()) {
        alert('Pilih jenis dokumen dan lengkapi alur dengan pejabat aktif dari unit Anda.');
        return false;
    }
    const readyFiles = batchFiles.filter(file => file.status === 'ready' && file.markerValid);
    if (readyFiles.length === 0 || readyFiles.length !== batchFiles.length || isValidatingFiles) {
        alert('Tunggu pemeriksaan seluruh berkas selesai dan perbaiki semua berkas yang belum lolos.');
        return false;
    }

    isSubmittingBatch = true;
    const form = document.getElementById('batchSubmissionForm');
    const formData = createBatchFormData(form, readyFiles);
    const modal = document.getElementById('uploadProgressModal');
    const bar = document.getElementById('progressBarFill');
    const percentage = document.getElementById('progressPercentageText');
    const list = document.getElementById('progressFileList');
    modal.style.display = 'flex';
    bar.style.width = '0%';
    percentage.textContent = '0%';
    list.innerHTML = readyFiles.map(file => `<div class="batch-progress-item"><span style="font-family:monospace">${escapeHtml(file.fileName)}</span><span style="color:#0C7D9E;font-size:11px">Menyimpan dan meneruskan ke alur...</span></div>`).join('');

    const xhr = new XMLHttpRequest();
    const submitButton = document.getElementById('btnBatchSubmit');
    submitButton.disabled = true;
    xhr.open('POST', form.action, true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
    xhr.setRequestHeader('Accept', 'application/json');
    const idempotencyKey = (document.getElementById('hiddenIdempotencyKey') || {}).value || '';
    if (idempotencyKey) {
        xhr.setRequestHeader('X-Idempotency-Key', idempotencyKey);
    }
    xhr.upload.onprogress = event => {
        if (!event.lengthComputable) return;
        const percent = Math.min(95, Math.round((event.loaded / event.total) * 100));
        bar.style.width = `${percent}%`;
        percentage.textContent = `${percent}%`;
    };
    xhr.onload = () => {
        const result = parseJsonResponse(xhr.responseText);
        if (xhr.status >= 200 && xhr.status < 300 && result && result.success) {
            bar.style.width = '100%';
            percentage.textContent = '100%';
            window.location.href = result.redirect || '/staff/batch/result';
            return;
        }
        isSubmittingBatch = false;
        modal.style.display = 'none';
        submitButton.disabled = false;
        updateValidationResults(result && Array.isArray(result.files) ? result.files : [], readyFiles);
        renderAll();
        alert((result && result.message) || 'Pengajuan gagal diproses. Silakan periksa kembali alur dan variabel PDF.');
    };
    xhr.onerror = () => {
        isSubmittingBatch = false;
        modal.style.display = 'none';
        submitButton.disabled = false;
        readyFiles.forEach(file => {
            file.status = 'attention';
            file.errorMsg = 'Koneksi terputus saat mengunggah berkas. Silakan coba kembali.';
        });
        renderAll();
        alert('Koneksi terputus saat mengunggah berkas. Silakan coba kembali.');
    };
    xhr.send(formData);
    return false;
}

function formatSize(bytes) {
    if (bytes >= 1024 * 1024) return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
    return `${Math.round(bytes / 1024)} KB`;
}

function parseFilenameStudentCandidates(fileName) {
    const baseName = String(fileName || '').replace(/^.*[\\/]/, '').trim();
    const extMatch = baseName.match(/^(.+)\.pdf$/i);
    if (!extMatch) return [];

    let stem = extMatch[1].trim();
    let hasDuplicateSuffix = false;
    const dupMatch = stem.match(/^(.*?)\s*\(\d+\)\s*$/);
    if (dupMatch) {
        stem = dupMatch[1].trim();
        hasDuplicateSuffix = true;
    }
    if (!stem) return [];

    const candidates = [];
    const leadingMatch = stem.match(/^(\d{4,25})[\s_\-]+(.+)$/);
    if (leadingMatch) {
        candidates.push({ nim: leadingMatch[1], name: leadingMatch[2].trim(), hasDuplicateSuffix });
    }
    const trailingMatch = stem.match(/^(.+?)[\s_\-]+(\d{4,25})$/);
    if (trailingMatch && !candidates.some(c => c.nim === trailingMatch[2])) {
        candidates.push({ nim: trailingMatch[2], name: trailingMatch[1].trim(), hasDuplicateSuffix });
    }
    if (candidates.length === 0) {
        const nimOnlyMatch = stem.match(/^(\d{4,25})$/);
        if (nimOnlyMatch) {
            candidates.push({ nim: nimOnlyMatch[1], name: '', hasDuplicateSuffix });
        }
    }
    return candidates;
}

function matchStudentFromFilename(fileName) {
    const candidates = parseFilenameStudentCandidates(fileName);
    for (const candidate of candidates) {
        const student = MASTER_STUDENTS.find(entry => String(entry.nim_nip) === candidate.nim);
        if (!student) continue;
        const normalizedCandidate = normalizeStudentName(candidate.name);
        const normalizedStudent = normalizeStudentName(student.name);
        const isExact = !candidate.hasDuplicateSuffix
            && normalizedCandidate !== ''
            && normalizedCandidate === normalizedStudent;
        return {
            student,
            exact: isExact,
            warning: isExact
                ? ''
                : 'NIM cocok, tetapi nama pada berkas tidak identik 100% dengan data terdaftar. Periksa atau ubah pemohon jika perlu.'
        };
    }

    // Fallback berbasis NIM aktif aktual dari MASTER_STUDENTS (mendukung panjang NIM apa pun atau alfanumerik)
    const baseName = String(fileName || '').replace(/^.*[\\/]/, '').trim();
    const extMatch = baseName.match(/^(.+)\.pdf$/i);
    if (!extMatch) return null;
    let stem = extMatch[1].trim();
    let hasDuplicateSuffix = false;
    const dupMatch = stem.match(/^(.*?)\s*\(\d+\)\s*$/);
    if (dupMatch) {
        stem = dupMatch[1].trim();
        hasDuplicateSuffix = true;
    }
    for (const student of MASTER_STUDENTS) {
        const targetNim = String(student.nim_nip || '').trim();
        if (!targetNim) continue;
        const escaped = targetNim.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        let matchedName = null;
        const lead = stem.match(new RegExp(`^${escaped}[\\s_\\-]+(.+)$`, 'i'));
        const trail = !lead ? stem.match(new RegExp(`^(.+?)[\\s_\\-]+${escaped}$`, 'i')) : null;
        if (lead) {
            matchedName = lead[1].trim();
        } else if (trail) {
            matchedName = trail[1].trim();
        } else if (stem.toLowerCase() === targetNim.toLowerCase()) {
            matchedName = '';
        }
        if (matchedName !== null) {
            const normalizedCandidate = normalizeStudentName(matchedName);
            const normalizedStudent = normalizeStudentName(student.name);
            const isExact = !hasDuplicateSuffix
                && normalizedCandidate !== ''
                && normalizedCandidate === normalizedStudent;
            return {
                student,
                exact: isExact,
                warning: isExact
                    ? ''
                    : 'NIM cocok, tetapi nama pada berkas tidak identik 100% dengan data terdaftar. Periksa atau ubah pemohon jika perlu.'
            };
        }
    }
    return null;
}

function normalizeStudentName(name) {
    return String(name || '').replace(/[_\-]+/g, ' ').trim().replace(/\s+/g, ' ').toLowerCase();
}

function escapeHtml(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}
</script>
