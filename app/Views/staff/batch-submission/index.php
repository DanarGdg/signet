<?php
/**
 * View Pengajuan Massal (Batch Submission)
 * Sesuai Desain Figma Wrapper #289:10643
 * FULL, POV, KONDISI KOSONG, & SEDANG MENGUNGGAH
 */

$unitTitle = ($unitType === 'jurusan') ? 'Teknik Informatika & Komputer' : 'Teknik Informatika';
$unitCode = ($unitType === 'jurusan') ? 'JTIK' : 'TI';
?>

<div class="batch-submission-container">
    <!-- Page Header (Figma #289:10644) -->
    <div class="batch-page-header">
        <h1 class="batch-page-title">Pengajuan Massal</h1>
        <p class="batch-page-subtitle">Ajukan banyak dokumen sejenis sekaligus. Setiap berkas menjadi satu pengajuan dengan nomor sendiri.</p>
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
            Dokumen sejenis akan tampil berkelompok di daftar pejabat sehingga dapat ditandatangani sekaligus.
        </div>
    </div>

    <!-- Form Pengajuan Massal -->
    <form id="batchSubmissionForm" action="<?= base_url('/staff/batch/upload') ?>" method="POST" onsubmit="return handleFormSubmit(event)">
        <?= csrf_field() ?>
        <input type="hidden" name="document_type_id" id="hiddenDocTypeId" value="">
        <input type="hidden" name="documents_data" id="hiddenDocumentsData" value="">
        <input type="hidden" name="target_signer_id" id="hiddenTargetSignerId" value="4">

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
                                    <option value="1">Surat Keterangan Mahasiswa Aktif</option>
                                    <option value="2">Surat Pengantar Magang</option>
                                    <option value="3">Surat Persetujuan MBKM</option>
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
                        <div id="dynamicStepsContainer" style="display: flex; flex-direction: column; gap: 12px;"></div>

                        <!-- Tombol Tambah Langkah -->
                        <button type="button" class="btn-add-step" onclick="openAddStepModal()">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            <span>Tambah Langkah</span>
                        </button>

                        <!-- Banner Status Validasi Alur -->
                        <div class="batch-step-validation" id="stepValidationBanner">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span id="stepValidationText">Alur valid: 2 penandatangan.</span>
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
                        <input type="file" id="batchFileInput" multiple accept=".pdf" style="display: none;" onchange="handleFileSelect(event)">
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
                            Format PDF, maksimal 10 MB per berkas, hingga 50 berkas sekaligus.
                        </div>
                    </div>

                    <!-- Hint / Tips Penamaan Berkas -->
                    <div class="batch-hint-banner">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <span>Beri nama berkas <strong>NIM_Nama.pdf</strong> agar pemohon terdeteksi otomatis.</span>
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
                                    0 berkas · 0 siap · 0 perlu perhatian
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-clear-all" id="btnClearAll" onclick="clearAllFiles()" style="display: none;">
                            Hapus semua
                        </button>
                    </div>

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
                        <span>Pemeriksaan TU dilewati karena diajukan oleh Staff TU.</span>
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
                <label class="batch-form-label">Jabatan / Peran</label>
                <select id="modalRoleSelect" class="batch-form-input">
                    <option value="Kaprodi Teknik Informatika">Kaprodi Teknik Informatika</option>
                    <option value="Kajur JTIK">Kajur JTIK</option>
                    <option value="Sekretaris Jurusan">Sekretaris Jurusan</option>
                    <option value="Dosen Pembimbing">Dosen Pembimbing</option>
                </select>
            </div>
            <div class="batch-form-group">
                <label class="batch-form-label">Pejabat / Penandatangan</label>
                <select id="modalSignerSelect" class="batch-form-input">
                    <option value="Ir. Hendra Wijaya, M.T.">Ir. Hendra Wijaya, M.T. (Kaprodi)</option>
                    <option value="Ir. Malik, M. Kom" selected>Ir. Malik, M. Kom (Kajur)</option>
                    <option value="Dr. Hata Maulana, S.Si., M.T.">Dr. Hata Maulana, S.Si., M.T.</option>
                    <option value="Bambang Warsuta, S.Kom., M.T.I.">Bambang Warsuta, S.Kom., M.T.I.</option>
                    <option value="Dr. Budi Santoso, M.T.">Dr. Budi Santoso, M.T.</option>
                </select>
            </div>
            <div class="batch-form-group">
                <label class="batch-form-label">Tindakan</label>
                <select id="modalActionSelect" class="batch-form-input">
                    <option value="ACC">ACC / Verifikasi</option>
                    <option value="Tanda Tangan" selected>Tanda Tangan</option>
                </select>
            </div>
        </div>
        <div class="batch-modal-footer">
            <button type="button" class="btn-staff-secondary" onclick="closeAddStepModal()">Batal</button>
            <button type="button" class="btn-staff-primary" onclick="confirmAddStep()">Tambahkan Langkah</button>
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
// Data Master dari Controller
const MASTER_STUDENTS = <?= json_encode($students ?? []) ?>;
const MASTER_DOC_TYPES = <?= json_encode($documentTypes ?? []) ?>;
const UNIT_NAME = <?= json_encode($unitTitle) ?>;

// State Data Berkas & Alur (DEFAULT KOSONG)
let selectedDocTypeId = null;
let currentWorkflowSteps = [];
let batchFiles = [];
let currentPage = 1;
const pageSize = 7;
let activeStudentFileIndex = null;

// Template Alur Masuk Akal Sesuai Jenis Dokumen
const DEFAULT_ROUTES_MAP = {
    // 1: Surat Keterangan Mahasiswa Aktif -> Cukup Kajur tanda tangan
    '1': [
        { role: 'Kajur JTIK', signer: 'Ir. Malik, M. Kom', action: 'Tanda Tangan', highlighted: true }
    ],
    // 2: Surat Pengantar Magang -> Kaprodi ACC, lalu Kajur tanda tangan
    '2': [
        { role: 'Kaprodi Teknik Informatika', signer: 'Ir. Hendra Wijaya, M.T.', action: 'ACC', highlighted: false },
        { role: 'Kajur JTIK', signer: 'Ir. Malik, M. Kom', action: 'Tanda Tangan', highlighted: true }
    ],
    // 3: Surat Persetujuan MBKM -> Kaprodi ACC, lalu Kajur tanda tangan
    '3': [
        { role: 'Kaprodi Teknik Informatika', signer: 'Ir. Hendra Wijaya, M.T.', action: 'ACC', highlighted: false },
        { role: 'Kajur JTIK', signer: 'Ir. Malik, M. Kom', action: 'Tanda Tangan', highlighted: true }
    ],
    // 4: Tugas Akhir -> Dosen Pembimbing ACC, Kajur tanda tangan
    '4': [
        { role: 'Dosen Pembimbing', signer: 'Dr. Budi Santoso, M.T.', action: 'ACC', highlighted: false },
        { role: 'Kajur JTIK', signer: 'Ir. Malik, M. Kom', action: 'Tanda Tangan', highlighted: true }
    ],
    // Default fallback
    'default': [
        { role: 'Kaprodi Teknik Informatika', signer: 'Ir. Hendra Wijaya, M.T.', action: 'ACC', highlighted: false },
        { role: 'Kajur JTIK', signer: 'Ir. Malik, M. Kom', action: 'Tanda Tangan', highlighted: true }
    ]
};

// Preset 12 Berkas Sesuai Desain Figma Wrapper #289:10643
const FIGMA_PRESET_FILES = [
    {
        fileName: '2507411087_Rani_Maharani.pdf',
        fileSize: '236 KB',
        studentName: 'Rani Maharani',
        nim: '2507411087',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411112_Dimas_Prakoso.pdf',
        fileSize: '236 KB',
        studentName: 'Dimas Prakoso',
        nim: '2507411112',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411105_Intan_Permata.pdf',
        fileSize: '236 KB',
        studentName: 'Intan Permata',
        nim: '2507411105',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: 'surat_mahasiswa_aktif_final.pdf',
        fileSize: '236 KB',
        studentName: null,
        nim: null,
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'attention',
        errorMsg: 'Pemohon belum dipilih'
    },
    {
        fileName: '2507411064_Fikri_Alamsyah.pdf',
        fileSize: '236 KB',
        studentName: 'Fikri Alamsyah',
        nim: '2507411064',
        unit: 'Teknik Informatika',
        markersFound: 2,
        markersTotal: 3,
        status: 'attention',
        errorMsg: 'Penanda {{ttd_kajur}} tidak ditemukan'
    },
    {
        fileName: '2507411093_Salsabila_Putri.pdf',
        fileSize: '236 KB',
        studentName: 'Salsabila Putri',
        nim: '2507411093',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411058_Tika_Anggraini.pdf',
        fileSize: '236 KB',
        studentName: 'Tika Anggraini',
        nim: '2507411058',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411071_Bagus_Setiawan.pdf',
        fileSize: '236 KB',
        studentName: 'Bagus Setiawan',
        nim: '2507411071',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411082_Nabila_Khairunnisa.pdf',
        fileSize: '236 KB',
        studentName: 'Nabila Khairunnisa',
        nim: '2507411082',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411099_Rizky_Maulana.pdf',
        fileSize: '236 KB',
        studentName: 'Rizky Maulana',
        nim: '2507411099',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411044_Farhan_Ramadhan.pdf',
        fileSize: '236 KB',
        studentName: 'Farhan Ramadhan',
        nim: '2507411044',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    },
    {
        fileName: '2507411033_Anisa_Fitria.pdf',
        fileSize: '236 KB',
        studentName: 'Anisa Fitria',
        nim: '2507411033',
        unit: 'Teknik Informatika',
        markersFound: 3,
        markersTotal: 3,
        status: 'ready',
        errorMsg: ''
    }
];

// Inisialisasi: Start dengan KONDISI KOSONG (Empty Slate)
document.addEventListener('DOMContentLoaded', function() {
    setupDragAndDrop();
    // Render tampilan kondisi kosong awal
    renderAll();
});

// Trigger picker file (cek apakah jenis dokumen sudah dipilih)
function triggerFilePicker() {
    if (!selectedDocTypeId) {
        alert('Silakan pilih jenis dokumen terlebih dahulu pada Langkah 1.');
        document.getElementById('docTypeSelect').focus();
        return;
    }
    document.getElementById('batchFileInput').click();
}

// Handler Perubahan Jenis Dokumen (Langkah 1)
function handleDocTypeChange(val) {
    selectedDocTypeId = String(val);
    document.getElementById('hiddenDocTypeId').value = val;

    // Muat alur default yang masuk akal sesuai jenis dokumen
    const templateSteps = DEFAULT_ROUTES_MAP[selectedDocTypeId] || DEFAULT_ROUTES_MAP['default'];
    currentWorkflowSteps = JSON.parse(JSON.stringify(templateSteps));

    // Update UI Langkah 1
    document.getElementById('step1PromptEmpty').style.display = 'none';
    document.getElementById('workflowStepsList').style.display = 'flex';

    renderWorkflowSteps();
    renderAll();
}

// Render Elemen Langkah 1 (Alur Dokumen)
function renderWorkflowSteps() {
    const container = document.getElementById('dynamicStepsContainer');
    container.innerHTML = '';

    currentWorkflowSteps.forEach((step, idx) => {
        const stepNum = idx + 2; // Step 1 adalah Staff TU
        const stepDiv = document.createElement('div');
        stepDiv.className = `batch-step-item ${step.highlighted ? 'highlighted' : ''}`;
        stepDiv.id = `stepItem${stepNum}`;

        stepDiv.innerHTML = `
            <div class="batch-step-left">
                <div class="batch-grip-icon" title="Urutan ke-${stepNum}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#94A3B8">
                        <circle cx="9" cy="6" r="2"></circle><circle cx="15" cy="6" r="2"></circle>
                        <circle cx="9" cy="12" r="2"></circle><circle cx="15" cy="12" r="2"></circle>
                        <circle cx="9" cy="18" r="2"></circle><circle cx="15" cy="18" r="2"></circle>
                    </svg>
                </div>
                <div class="batch-step-num">${stepNum}</div>
                <div class="batch-step-info">
                    <div class="batch-step-role-title">${escapeHtml(step.role)}</div>
                    <div class="batch-step-user-row">
                        <svg class="batch-step-user-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>${escapeHtml(step.signer)}</span>
                    </div>
                </div>
            </div>
            <div class="batch-step-right">
                <select class="batch-step-action-select" onchange="updateStepAction(${idx}, this.value)">
                    <option value="ACC" ${step.action === 'ACC' ? 'selected' : ''}>ACC</option>
                    <option value="Tanda Tangan" ${step.action === 'Tanda Tangan' ? 'selected' : ''}>Tanda Tangan</option>
                </select>
                <button type="button" class="batch-btn-icon" onclick="moveStepItem(${idx}, -1)" title="Pindah ke Atas">▲</button>
                <button type="button" class="batch-btn-icon" onclick="moveStepItem(${idx}, 1)" title="Pindah ke Bawah">▼</button>
                <button type="button" class="batch-btn-icon danger" onclick="deleteStepItem(${idx})" title="Hapus Langkah">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                </button>
            </div>
        `;

        container.appendChild(stepDiv);
    });

    const signersCount = currentWorkflowSteps.length;
    document.getElementById('stepValidationText').textContent = `Alur valid: ${signersCount} pejabat/penandatangan.`;
}

// Update Tindakan pada Langkah
function updateStepAction(index, actionVal) {
    if (currentWorkflowSteps[index]) {
        currentWorkflowSteps[index].action = actionVal;
        renderTimelinePreview();
    }
}

// Pindahkan Urutan Langkah
function moveStepItem(index, direction) {
    const targetIdx = index + direction;
    if (targetIdx < 0 || targetIdx >= currentWorkflowSteps.length) return;
    const temp = currentWorkflowSteps[index];
    currentWorkflowSteps[index] = currentWorkflowSteps[targetIdx];
    currentWorkflowSteps[targetIdx] = temp;
    renderWorkflowSteps();
    renderTimelinePreview();
}

// Hapus Langkah
function deleteStepItem(index) {
    if (currentWorkflowSteps.length <= 1) {
        alert('Minimal harus memiliki 1 pejabat penandatangan.');
        return;
    }
    if (confirm('Hapus langkah ini dari alur persetujuan?')) {
        currentWorkflowSteps.splice(index, 1);
        renderWorkflowSteps();
        renderTimelinePreview();
    }
}

// Modal Tambah Langkah
function openAddStepModal() {
    if (!selectedDocTypeId) {
        alert('Silakan pilih jenis dokumen terlebih dahulu.');
        return;
    }
    document.getElementById('addStepModal').style.display = 'flex';
}

function closeAddStepModal() {
    document.getElementById('addStepModal').style.display = 'none';
}

function confirmAddStep() {
    const role = document.getElementById('modalRoleSelect').value;
    const signer = document.getElementById('modalSignerSelect').value;
    const action = document.getElementById('modalActionSelect').value;

    currentWorkflowSteps.push({
        role: role,
        signer: signer,
        action: action,
        highlighted: (action === 'Tanda Tangan')
    });

    renderWorkflowSteps();
    renderTimelinePreview();
    closeAddStepModal();
}

function clearAllFiles() {
    batchFiles = [];
    currentPage = 1;
    renderAll();
}

// Drag & Drop Setup
function setupDragAndDrop() {
    const dropzone = document.getElementById('batchDropzone');
    if (!dropzone) return;

    ['dragenter', 'dragover'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzone.addEventListener(eventName, (e) => {
            e.preventDefault();
            e.stopPropagation();
            dropzone.classList.remove('dragover');
        }, false);
    });

    dropzone.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        handleFiles(files);
    });
}

function handleFileSelect(e) {
    const files = e.target.files;
    handleFiles(files);
}

function handleFiles(files) {
    if (!files || files.length === 0) return;

    if (!selectedDocTypeId) {
        alert('Silakan pilih jenis dokumen terlebih dahulu pada Langkah 1 sebelum mengunggah berkas.');
        document.getElementById('docTypeSelect').focus();
        return;
    }

    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
            alert(`Berkas "${file.name}" bukan berformat PDF.`);
            continue;
        }

        const sizeKb = Math.round(file.size / 1024);
        const sizeStr = (sizeKb >= 1024) ? (sizeKb / 1024).toFixed(1) + ' MB' : sizeKb + ' KB';

        // Deteksi pola NIM_Nama.pdf
        const match = file.name.match(/^(\d{8,12})_([A-Za-z0-9_]+)\.pdf$/i);
        let studentName = null;
        let nim = null;
        let status = 'ready';
        let errorMsg = '';

        if (match) {
            nim = match[1];
            studentName = match[2].replace(/_/g, ' ');
            const found = MASTER_STUDENTS.find(s => s.nim_nip === nim);
            if (found) {
                studentName = found.name;
            }
        } else {
            status = 'attention';
            errorMsg = 'Pemohon belum dipilih';
        }

        batchFiles.push({
            fileName: file.name,
            fileSize: sizeStr,
            studentName: studentName,
            nim: nim,
            unit: 'Teknik Informatika',
            markersFound: 3,
            markersTotal: 3,
            status: status,
            errorMsg: errorMsg
        });
    }

    currentPage = 1;
    renderAll();
}

// Render Seluruh Elemen
function renderAll() {
    renderTable();
    renderSummary();
    renderTimelinePreview();
    renderActionButtons();
}

// Render Tabel Pengajuan
function renderTable() {
    const emptyState = document.getElementById('batchEmptyState');
    const tableContainer = document.getElementById('batchTableContainer');
    const tbody = document.getElementById('batchTableBody');
    const countSummary = document.getElementById('fileCountSummary');
    const clearBtn = document.getElementById('btnClearAll');

    if (batchFiles.length === 0) {
        emptyState.style.display = 'flex';
        tableContainer.style.display = 'none';
        countSummary.textContent = '0 berkas · 0 siap · 0 perlu perhatian';
        clearBtn.style.display = 'none';
        return;
    }

    emptyState.style.display = 'none';
    tableContainer.style.display = 'block';
    clearBtn.style.display = 'block';

    const total = batchFiles.length;
    const ready = batchFiles.filter(f => f.status === 'ready').length;
    const attention = batchFiles.filter(f => f.status === 'attention').length;
    countSummary.textContent = `${total} berkas · ${ready} siap · ${attention} perlu perhatian`;

    // Pagination
    const totalPages = Math.ceil(total / pageSize);
    if (currentPage > totalPages) currentPage = totalPages;
    const startIdx = (currentPage - 1) * pageSize;
    const endIdx = Math.min(startIdx + pageSize, total);
    const visibleFiles = batchFiles.slice(startIdx, endIdx);

    tbody.innerHTML = '';
    visibleFiles.forEach((file, index) => {
        const realIdx = startIdx + index;
        const tr = document.createElement('tr');

        // Kolom 1: Berkas
        const tdBerkas = `
            <td>
                <div class="batch-file-cell">
                    <div class="batch-pdf-tag">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                        <span>PDF</span>
                    </div>
                    <div class="batch-file-info">
                        <div class="batch-file-name" title="${escapeHtml(file.fileName)}">${escapeHtml(file.fileName)}</div>
                        <div class="batch-file-size">${escapeHtml(file.fileSize)}</div>
                    </div>
                </div>
            </td>
        `;

        // Kolom 2: Pemohon
        let tdPemohonContent = '';
        if (file.studentName && file.nim) {
            tdPemohonContent = `
                <div class="batch-student-cell">
                    <div class="batch-student-name">${escapeHtml(file.studentName)}</div>
                    <div class="batch-student-nim">${escapeHtml(file.nim)}</div>
                    <div class="batch-student-unit-tag">${escapeHtml(file.unit || 'Teknik Informatika')}</div>
                    <div class="batch-detected-tag">Terdeteksi dari nama berkas</div>
                </div>
            `;
        } else {
            tdPemohonContent = `
                <div class="batch-student-cell">
                    <button type="button" class="btn-select-student" onclick="openSelectStudentModal(${realIdx})">
                        <span>Pilih pemohon</span>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"></polyline></svg>
                    </button>
                </div>
            `;
        }
        const tdPemohon = `<td>${tdPemohonContent}</td>`;

        // Kolom 3: Penanda
        const isMarkersFull = (file.markersFound >= file.markersTotal);
        const markerClass = isMarkersFull ? 'success' : 'warning';
        const markerIcon = isMarkersFull
            ? `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>`
            : `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>`;

        const tdPenanda = `
            <td>
                <div class="batch-badge ${markerClass}">
                    ${markerIcon}
                    <span>${file.markersFound} dari ${file.markersTotal}</span>
                </div>
            </td>
        `;

        // Kolom 4: Status
        const isReady = (file.status === 'ready');
        const statusBadgeClass = isReady ? 'success' : 'warning';
        const statusText = isReady ? 'Siap' : 'Perlu perhatian';
        const statusIcon = isReady
            ? `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#15803D" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>`
            : `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#B45309" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>`;

        const tdStatus = `
            <td>
                <div class="batch-status-cell">
                    <div class="batch-badge ${statusBadgeClass}">
                        ${statusIcon}
                        <span>${statusText}</span>
                    </div>
                    ${file.errorMsg ? `<div class="batch-status-error-msg">${escapeHtml(file.errorMsg)}</div>` : ''}
                </div>
            </td>
        `;

        // Kolom 5: Action (Hapus Row)
        const tdAction = `
            <td style="text-align: center;">
                <button type="button" class="batch-btn-icon" onclick="deleteFile(${realIdx})" title="Hapus Berkas">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#737780" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                </button>
            </td>
        `;

        tr.innerHTML = tdBerkas + tdPemohon + tdPenanda + tdStatus + tdAction;
        tbody.appendChild(tr);
    });

    renderPagination(total, startIdx, endIdx, totalPages);
}

// Render Kontrol Pagination
function renderPagination(total, startIdx, endIdx, totalPages) {
    const info = document.getElementById('batchPaginationInfo');
    const controls = document.getElementById('batchPaginationControls');

    info.textContent = `Menampilkan ${endIdx - startIdx} dari ${total} berkas`;
    controls.innerHTML = '';

    // Tombol Prev <
    const btnPrev = document.createElement('button');
    btnPrev.type = 'button';
    btnPrev.className = 'batch-page-btn';
    btnPrev.innerHTML = '&lt;';
    btnPrev.disabled = (currentPage <= 1);
    btnPrev.onclick = () => { if (currentPage > 1) { currentPage--; renderTable(); } };
    controls.appendChild(btnPrev);

    // Nomor Halaman
    for (let p = 1; p <= totalPages; p++) {
        const btnPage = document.createElement('button');
        btnPage.type = 'button';
        btnPage.className = `batch-page-btn ${p === currentPage ? 'active' : ''}`;
        btnPage.textContent = p;
        btnPage.onclick = () => { currentPage = p; renderTable(); };
        controls.appendChild(btnPage);
    }

    // Tombol Next >
    const btnNext = document.createElement('button');
    btnNext.type = 'button';
    btnNext.className = 'batch-page-btn';
    btnNext.innerHTML = '&gt;';
    btnNext.disabled = (currentPage >= totalPages);
    btnNext.onclick = () => { if (currentPage < totalPages) { currentPage++; renderTable(); } };
    controls.appendChild(btnNext);
}

function deleteFile(index) {
    batchFiles.splice(index, 1);
    renderAll();
}

// Render Panel Kanan: Ringkasan
function renderSummary() {
    const summaryCard = document.getElementById('sideSummaryCard');
    const total = batchFiles.length;
    const ready = batchFiles.filter(f => f.status === 'ready').length;
    const attention = batchFiles.filter(f => f.status === 'attention').length;

    // KONDISI KOSONG AWAL (Figma Frame PENGAJUAN MASAL - KONDISI KOSONG)
    if (!selectedDocTypeId && total === 0) {
        summaryCard.innerHTML = `
            <div style="margin-bottom: 16px;">
                <h3 class="batch-side-title" style="margin: 0;">Alur dokumen</h3>
            </div>
            <div style="height: 220px; padding: 24px; background: #F8FBFD; border-radius: 4px; border: 1px solid #DDE3EC; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 14px; text-align: center;">
                <div class="batch-empty-icon-circle" style="width: 72px; height: 72px;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2">
                        <line x1="6" y1="3" x2="6" y2="15"></line>
                        <circle cx="18" cy="6" r="3"></circle>
                        <circle cx="6" cy="18" r="3"></circle>
                        <path d="M18 9a9 9 0 0 1-9 9"></path>
                    </svg>
                </div>
                <div style="color: #0B1F3A; font-size: 16px; font-weight: 600; line-height: 22px;">
                    Alur akan tampil setelah jenis dokumen dipilih.
                </div>
            </div>
        `;
        return;
    }

    // Tampilan Berisi (Figma FULL / POV)
    const selectElem = document.getElementById('docTypeSelect');
    const selectedDocName = selectElem && selectElem.selectedIndex > 0 ? selectElem.options[selectElem.selectedIndex].text : 'Belum dipilih';

    let alurSummaryText = 'Belum diatur';
    if (currentWorkflowSteps.length > 0) {
        const lastStep = currentWorkflowSteps[currentWorkflowSteps.length - 1];
        alurSummaryText = `${lastStep.role.split(' ')[0]} (${currentWorkflowSteps.length} alur)`;
    }

    summaryCard.innerHTML = `
        <h3 class="batch-side-title">Ringkasan</h3>
        <div class="batch-summary-rows">
            <div class="batch-summary-row">
                <span class="batch-summary-label">Total berkas</span>
                <span class="batch-summary-value">${total}</span>
            </div>
            <div class="batch-summary-row">
                <span class="batch-summary-label">Siap diajukan</span>
                <span class="batch-summary-value success">${ready}</span>
            </div>
            <div class="batch-summary-row">
                <span class="batch-summary-label">Perlu perhatian</span>
                <span class="batch-summary-value warning">${attention}</span>
            </div>
            <div class="batch-summary-row">
                <span class="batch-summary-label">Alur</span>
                <span class="batch-summary-value text-sm">${escapeHtml(alurSummaryText)}</span>
            </div>
            <div class="batch-summary-row">
                <span class="batch-summary-label">Prodi</span>
                <span class="batch-summary-value text-sm">${escapeHtml(UNIT_NAME)}</span>
            </div>
        </div>
    `;
}

// Render Pratinjau Alur Vertikal
function renderTimelinePreview() {
    const sideFlowCard = document.getElementById('sideFlowCard');
    const container = document.getElementById('previewDynamicFlowNodes');
    const finalStepNum = document.getElementById('previewFinalStepNum');

    if (!selectedDocTypeId) {
        sideFlowCard.style.display = 'none';
        return;
    }

    sideFlowCard.style.display = 'block';
    container.innerHTML = '';

    currentWorkflowSteps.forEach((step, idx) => {
        const stepNum = idx + 2;
        const node = document.createElement('div');
        node.className = 'batch-flow-node';

        node.innerHTML = `
            <div class="batch-flow-node-marker">
                <div class="batch-flow-circle">${stepNum}</div>
                <div class="batch-flow-line"></div>
            </div>
            <div class="batch-flow-content">
                <div class="batch-flow-step-title">${escapeHtml(step.role)}</div>
                <div class="batch-flow-step-sub">${escapeHtml(step.signer)}</div>
                <div class="batch-flow-action-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                    <span>${escapeHtml(step.action)}</span>
                </div>
            </div>
        `;
        container.appendChild(node);
    });

    if (finalStepNum) {
        finalStepNum.textContent = currentWorkflowSteps.length + 2;
    }
}

// Render Tombol Aksi
function renderActionButtons() {
    const btnSubmit = document.getElementById('btnBatchSubmit');
    const btnText = document.getElementById('btnBatchSubmitText');
    const subtext = document.getElementById('batchActionSubtext');

    const total = batchFiles.length;
    const ready = batchFiles.filter(f => f.status === 'ready').length;
    const attention = batchFiles.filter(f => f.status === 'attention').length;

    if (ready > 0 && selectedDocTypeId) {
        btnSubmit.disabled = false;
        btnSubmit.classList.remove('disabled');
        btnText.textContent = `Ajukan ${ready} Dokumen`;

        if (attention > 0) {
            subtext.style.display = 'block';
            subtext.textContent = `${attention} dokumen yang perlu perhatian tidak ikut diajukan.`;
        } else {
            subtext.style.display = 'none';
        }
    } else {
        btnSubmit.disabled = true;
        btnSubmit.classList.add('disabled');
        btnText.textContent = 'Ajukan Dokumen';
        subtext.style.display = 'none';
    }
}

// Modal Pilih Mahasiswa Pemohon
function openSelectStudentModal(fileIndex) {
    activeStudentFileIndex = fileIndex;
    const file = batchFiles[fileIndex];
    document.getElementById('modalFileNameSpan').textContent = file.fileName;
    document.getElementById('modalStudentSearch').value = '';
    renderStudentModalList(MASTER_STUDENTS);
    document.getElementById('selectStudentModal').style.display = 'flex';
}

function closeSelectStudentModal() {
    document.getElementById('selectStudentModal').style.display = 'none';
    activeStudentFileIndex = null;
}

function filterStudentList(keyword) {
    const q = keyword.toLowerCase().trim();
    if (!q) {
        renderStudentModalList(MASTER_STUDENTS);
        return;
    }
    const filtered = MASTER_STUDENTS.filter(s => 
        (s.name && s.name.toLowerCase().includes(q)) || 
        (s.nim_nip && s.nim_nip.toLowerCase().includes(q))
    );
    renderStudentModalList(filtered);
}

function renderStudentModalList(students) {
    const container = document.getElementById('modalStudentListContainer');
    if (!students || students.length === 0) {
        container.innerHTML = '<div style="padding: 16px; text-align: center; color: #5B6B82; font-size: 13px;">Tidak ada mahasiswa ditemukan.</div>';
        return;
    }

    container.innerHTML = students.map(s => `
        <div style="padding: 10px 14px; border-bottom: 1px solid #EEF2F6; display: flex; align-items: center; justify-content: space-between; cursor: pointer; transition: background 0.15s;" 
             onmouseover="this.style.background='#F8FAFC'" 
             onmouseout="this.style.background='#FFFFFF'"
             onclick="selectStudentForFile('${escapeHtml(s.name)}', '${escapeHtml(s.nim_nip)}')">
            <div>
                <div style="font-weight: 600; font-size: 13px; color: #0B1F3A;">${escapeHtml(s.name)}</div>
                <div style="font-size: 11px; color: #5B6B82; font-family: monospace;">${escapeHtml(s.nim_nip)}</div>
            </div>
            <button type="button" class="btn-staff-secondary" style="padding: 4px 10px; font-size: 11px;">Pilih</button>
        </div>
    `).join('');
}

function selectStudentForFile(name, nim) {
    if (activeStudentFileIndex !== null && batchFiles[activeStudentFileIndex]) {
        batchFiles[activeStudentFileIndex].studentName = name;
        batchFiles[activeStudentFileIndex].nim = nim;
        batchFiles[activeStudentFileIndex].status = 'ready';
        batchFiles[activeStudentFileIndex].errorMsg = '';
        closeSelectStudentModal();
        renderAll();
    }
}

// Submit Form dengan Animasi SEDANG MENGUNGGAH
function handleFormSubmit(e) {
    e.preventDefault();

    if (!selectedDocTypeId) {
        alert('Pilih jenis dokumen terlebih dahulu pada Langkah 1.');
        return false;
    }

    const readyFiles = batchFiles.filter(f => f.status === 'ready');
    if (readyFiles.length === 0) {
        alert('Tidak ada berkas yang siap diajukan. Silakan unggah berkas PDF terlebih dahulu.');
        return false;
    }

    document.getElementById('hiddenDocumentsData').value = JSON.stringify(readyFiles);

    // Buka Modal Progress: SEDANG MENGUNGGAH
    const progressModal = document.getElementById('uploadProgressModal');
    const barFill = document.getElementById('progressBarFill');
    const percentText = document.getElementById('progressPercentageText');
    const fileListContainer = document.getElementById('progressFileList');
    progressModal.style.display = 'flex';

    fileListContainer.innerHTML = readyFiles.map(f => `
        <div class="batch-progress-item">
            <span style="font-family: monospace;">${escapeHtml(f.fileName)}</span>
            <span style="color: #0C7D9E; font-size: 11px;">Menerbitkan nomor...</span>
        </div>
    `).join('');

    // Animasi Progress Bar
    let currentPct = 0;
    const interval = setInterval(() => {
        currentPct += 20;
        barFill.style.width = currentPct + '%';
        percentText.textContent = currentPct + '%';

        if (currentPct >= 100) {
            clearInterval(interval);
            setTimeout(() => {
                document.getElementById('batchSubmissionForm').submit();
            }, 300);
        }
    }, 120);

    return false;
}

// Utility: Escape HTML
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
</script>
