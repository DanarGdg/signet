<?php
/**
 * Reusable Component: File Upload PDF (Drag-and-Drop)
 * Digunakan pada form pengajuan dokumen dan form upload berkas lainnya.
 */
?>
<div class="file-upload-wrapper">
    <!-- Drop Zone -->
    <div id="dropZone"
         onclick="document.getElementById('fileInput').click()"
         ondragover="onDragOver(event)"
         ondragleave="onDragLeave(event)"
         ondrop="onDrop(event)"
         style="padding: 32px; background: #F5FAFC; border-radius: 12px; border: 2px dashed #9DD3E3;
                display: flex; flex-direction: column; align-items: center; justify-content: center;
                gap: 16px; cursor: pointer; transition: all 0.2s;">
        <svg width="64" height="48" viewBox="0 0 77 56" fill="none">
            <path d="M38.5 2L52 18H42V40H35V18H25L38.5 2Z" fill="#0C7D9E"/>
            <rect x="10" y="42" width="57" height="6" rx="2" fill="#9DD3E3"/>
            <rect x="10" y="51" width="30" height="4" rx="2" fill="#C8E9F2"/>
        </svg>
        <div style="text-align: center;">
            <p style="font-size: 15px; font-weight: 500; color: var(--text-primary); margin: 0 0 4px;">
                Tarik &amp; lepas berkas PDF di sini, atau
                <span style="color: var(--primary); font-weight: 700; text-decoration: underline;">Pilih Berkas</span>
            </p>
            <p style="font-size: 12px; color: var(--text-secondary); margin: 0;">
                Format PDF saja, ukuran maksimal 10 MB.
            </p>
        </div>
    </div>

    <!-- Hidden Input File -->
    <input type="file"
           id="fileInput"
           name="document"
           accept="application/pdf,.pdf"
           style="display: none;"
           onchange="onFileSelected(this)">

    <!-- Preview Card -->
    <div id="filePreviewCard"
         style="display: none; border: 1px solid var(--stroke); border-radius: 4px;
                padding: 12px 16px; background: var(--white); align-items: center; gap: 12px; flex-wrap: wrap;">
        <div style="width: 40px; height: 40px; background: var(--danger-light); border-radius: 8px;
                    display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                <path d="M4 2H13L17 6V18H4V2Z" fill="#DC2626"/>
                <path d="M12 2V7H17" fill="#FCA5A5"/>
                <text x="6" y="14" font-size="5" fill="white" font-weight="600">PDF</text>
            </svg>
        </div>
        <div style="flex: 1; min-width: 0;">
            <p id="filePreviewName" style="font-size: 14px; font-weight: 700; color: var(--text-primary); margin: 0 0 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></p>
            <p id="filePreviewSize" style="font-size: 12px; color: var(--text-secondary); margin: 0;"></p>
        </div>
        <div style="display: flex; align-items: center; gap: 24px; flex-shrink: 0;">
            <span id="fileBadgeOk"
                  style="display: none; padding: 4px 8px; background: var(--success-light); border-radius: 4px;
                         font-size: 12px; font-weight: 600; color: #15803D; align-items: center; gap: 4px;">
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                    <path d="M2 6L5 9L10 3" stroke="#15803D" stroke-width="1.5" stroke-linecap="round"/>
                </svg>
                Berkas sesuai
            </span>
            <div style="display: flex; align-items: center; gap: 16px;">
                <button type="button" onclick="document.getElementById('fileInput').click()"
                        style="font-size: 12px; color: var(--primary); font-weight: 500; background: none;
                               border: none; cursor: pointer; padding: 0; font-family: var(--font-family);">
                    Ganti berkas
                </button>
                <button type="button" onclick="clearFile()"
                        style="background: none; border: none; cursor: pointer; padding: 0; display: flex; align-items: center;">
                    <svg width="11" height="11" viewBox="0 0 11 11" fill="none">
                        <path d="M1 1L10 10M1 10L10 1" stroke="#5B6B82" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>

