/* =====================================================================
   SIGNET — Dosen > Perlu Tindakan > Tanda Tangan
   Berkas: public/js/dosen-perlu-tindakan.js
   Pencarian, filter jabatan, urutan, centang per grup, hitungan tombol massal,
   dan alur lengkap konfirmasi tanda tangan massal multi-state (Frame 1-6).
   Semua berjalan di sisi klien pada data dummy.
   ===================================================================== */
(function () {
    'use strict';

    function initDptPage() {
        var search = document.getElementById('dptSearch');
        var roleSelect = document.getElementById('dptRole');
        var sortSelect = document.getElementById('dptSort');
        var chip = document.getElementById('dptRoleChip');
        var chipText = document.getElementById('dptRoleChipText');
        var chipClear = document.getElementById('dptRoleChipClear');
        var noResult = document.getElementById('dptNoResult');
        var emptyState = document.getElementById('dptEmptyState');
        var groupsContainer = document.getElementById('dptGroups');
        var toolbar = document.querySelector('.dpt-toolbar');

    /* Elemen bar seleksi (Tanda Tangan Massal) */
    var selectionBar = document.getElementById('dptSelectionBar');
    var selectionCount = document.getElementById('dptSelectionCount');
    var selectionBadgeCount = document.getElementById('dptSelectionBadgeCount');
    var massSubmitCount = document.getElementById('dptMassSubmitCount');
    var selectionCancel = document.getElementById('dptSelectionCancel');
    var massSubmit = document.getElementById('dptMassSubmit');

    /* Tombol lama (top right) tetap didukung jika ada */
    var massAll = document.getElementById('dptMassAll');
    var massAllCount = document.getElementById('dptMassAllCount');

    var groupEls = Array.prototype.slice.call(document.querySelectorAll('.dpt-group'));

    /* Elemen Modal Multi-State (Frame 3, 4, 5, 6) */
    var modalOverlay = document.getElementById('dptMassModal');
    var modalCard = document.getElementById('dptMassCard');
    var stateConfirm = document.getElementById('dptStateConfirm');
    var stateProcessing = document.getElementById('dptStateProcessing');
    var stateSuccess = document.getElementById('dptStateSuccess');
    var stateFailure = document.getElementById('dptStateFailure');

    var modalCloseBtn = document.getElementById('dptModalCloseBtn');
    var modalCancelBtn = document.getElementById('dptModalCancelBtn');
    var modalSubmitBtn = document.getElementById('dptModalSubmitBtn');
    var modalSubmitBtnText = document.getElementById('dptModalSubmitBtnText');
    var modalDocsList = document.getElementById('dptModalDocsList');
    var modalTargetCountText = document.getElementById('dptModalTargetCountText');
    var modalRoleText = document.getElementById('dptModalRoleText');
    var modalHelperText = document.getElementById('dptModalHelperText');
    var modalCheckedCount = document.getElementById('dptModalCheckedCount');
    var modalTotalCount = document.getElementById('dptModalTotalCount');
    var reviewCheckbox = document.getElementById('dptReviewCheckbox');
    var pinBoxesGroup = document.getElementById('dptPinBoxesGroup');
    var pinError = document.getElementById('dptPinError');
    var pinBoxes = pinBoxesGroup ? Array.prototype.slice.call(pinBoxesGroup.querySelectorAll('.dpt-pin-box')) : [];

    /* Elemen State Processing (Frame 4) */
    var procProgressTitle = document.getElementById('dptProcProgressTitle');
    var procProgressFill = document.getElementById('dptProcProgressFill');
    var procItemsList = document.getElementById('dptProcItemsList');
    var procTargetCountText = document.getElementById('dptProcTargetCountText');
    var procSubmitBtnText = document.getElementById('dptProcSubmitBtnText');

    /* Elemen State Success (Frame 5) */
    var successTitle = document.getElementById('dptSuccessTitle');
    var successSubtitle = document.getElementById('dptSuccessSubtitle');
    var successTimestamp = document.getElementById('dptSuccessTimestamp');
    var successDoneBtn = document.getElementById('dptSuccessDoneBtn');

    /* Elemen State Failure (Frame 6) */
    var failureTitle = document.getElementById('dptFailureTitle');
    var failureSubtitle = document.getElementById('dptFailureSubtitle');
    var failedItemsList = document.getElementById('dptFailedItemsList');
    var failureDoneBtn = document.getElementById('dptFailureDoneBtn');

    /* State aktif modal */
    var activeModalState = null; // 'confirm' | 'processing' | 'success' | 'failure'
    var currentModalDocs = [];   // Array of { id, code, applicant, applicantMeta, groupName, role, rowEl, checked }
    var processingTimer = null;
    var lastSuccessfulDocs = [];
    var lastFailedDocs = [];

    if (!search || !roleSelect || !sortSelect) return;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getFormattedCurrentDate() {
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        var now = new Date();
        var day = now.getDate();
        var month = months[now.getMonth()];
        var year = now.getFullYear();
        return day + ' ' + month + ' ' + year;
    }

    function rowsOf(group) {
        return Array.prototype.slice.call(group.querySelectorAll('.dpt-row'));
    }

    function visibleRowsOf(group) {
        return rowsOf(group).filter(function (row) { return !row.hidden; });
    }

    function checkboxOf(row) {
        return row.querySelector('.dpt-row-check');
    }

    function isSelected(row) {
        var cb = checkboxOf(row);
        return !!cb && cb.checked;
    }

    function setRowSelected(row, selected) {
        var cb = checkboxOf(row);
        if (cb) cb.checked = selected;
        row.classList.toggle('is-selected', !!cb && selected);
    }

    /* Urutan baris di dalam grup. */
    function sortRows(group) {
        var tbody = group.querySelector('.dpt-tbody');
        var rows = rowsOf(group);
        var mode = sortSelect.value;

        rows.sort(function (a, b) {
            if (mode === 'code') {
                return a.dataset.code.localeCompare(b.dataset.code);
            }
            var diff = Number(a.dataset.wait) - Number(b.dataset.wait);
            return mode === 'newest' ? diff : -diff;
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
    }

    /* Hitungan dan status centang satu grup, berdasarkan baris yang terlihat. */
    function updateGroup(group) {
        var visible = visibleRowsOf(group);
        var selected = visible.filter(isSelected).length;
        var groupCheck = group.querySelector('.dpt-group-check');
        var tableCheck = group.querySelector('.dpt-table-check');
        var massBtn = group.querySelector('.dpt-btn-mass-group');

        var allChecked = visible.length > 0 && selected === visible.length;
        var someChecked = selected > 0 && selected < visible.length;

        if (groupCheck) {
            groupCheck.checked = allChecked;
            groupCheck.indeterminate = someChecked;
        }
        if (tableCheck) {
            tableCheck.checked = allChecked;
            tableCheck.indeterminate = someChecked;
        }
        if (massBtn) {
            var massCount = massBtn.querySelector('.dpt-count');
            massBtn.disabled = visible.length === 0;
            if (massCount) {
                massCount.hidden = selected === 0;
                massCount.textContent = '(' + selected + ')';
            }
        }
    }

    /* Hitungan tombol massal dan bar seleksi di bawah. */
    function updateTotals() {
        var total = 0;
        groupEls.forEach(function (group) {
            total += visibleRowsOf(group).filter(isSelected).length;
        });

        // Bar seleksi (sticky bottom)
        if (selectionBar) {
            selectionBar.hidden = total === 0;
            document.body.classList.toggle('has-selection-bar', total > 0);
            if (selectionCount) selectionCount.textContent = total;
            if (selectionBadgeCount) selectionBadgeCount.textContent = total;
            if (massSubmitCount) massSubmitCount.textContent = total;
        }

        // Tombol lama (top right)
        if (massAll) {
            massAll.disabled = total === 0;
            if (massAllCount) {
                massAllCount.hidden = total === 0;
                massAllCount.textContent = '(' + total + ')';
            }
        }
    }

    /* Pencarian, filter jabatan, dan urutan. */
    function applyFilters() {
        var query = search.value.trim().toLowerCase();
        var role = roleSelect.value;
        var anyVisible = false;

        groupEls.forEach(function (group) {
            var shown = 0;

            rowsOf(group).forEach(function (row) {
                var match = (query === '' || row.dataset.search.indexOf(query) !== -1)
                    && (role === '' || row.dataset.role === role);
                row.hidden = !match;
                if (!match) setRowSelected(row, false);
                if (match) shown++;
            });

            sortRows(group);
            group.hidden = shown === 0;
            var countEl = group.querySelector('.dpt-group-count');
            if (countEl) countEl.textContent = shown;
            if (shown > 0) anyVisible = true;
            updateGroup(group);
        });

        if (noResult) noResult.hidden = anyVisible;
        if (chip) {
            chip.hidden = role === '';
            chipText.textContent = role;
        }
        updateTotals();
    }

    // =========================================================================
    // MODAL MULTI-STATE LOGIC (FRAME 3, 4, 5, 6)
    // =========================================================================

    /**
     * Dapatkan nilai PIN saat ini dari 6 kotak input.
     */
    function getPinValue() {
        return pinBoxes.map(function (b) { return b.value; }).join('');
    }

    /**
     * Bersihkan kotak input PIN dan error.
     */
    function clearPinBoxes() {
        pinBoxes.forEach(function (box) {
            box.value = '';
            box.classList.remove('is-invalid');
        });
        if (pinError) pinError.hidden = true;
    }

    /**
     * Update status enabled/disabled tombol submit modal.
     */
    function updateModalSubmitState() {
        if (!modalSubmitBtn) return;
        var hasReview = reviewCheckbox ? reviewCheckbox.checked : false;
        var pinLen = getPinValue().length;
        var activeCount = currentModalDocs.filter(function (d) { return d.checked; }).length;

        var isValid = hasReview && pinLen === 6 && activeCount > 0;
        modalSubmitBtn.disabled = !isValid;
    }

    /**
     * Update teks header dan jumlah dokumen di dalam modal.
     */
    function updateModalHeaderAndCounts() {
        var activeDocs = currentModalDocs.filter(function (d) { return d.checked; });
        var activeCount = activeDocs.length;
        var totalCount = currentModalDocs.length;

        // Cari grup dokumen
        var groupNames = [];
        activeDocs.forEach(function (d) {
            if (d.groupName && groupNames.indexOf(d.groupName) === -1) {
                groupNames.push(d.groupName);
            }
        });

        var targetText = '';
        if (groupNames.length === 1 && activeCount > 0) {
            targetText = activeCount + ' ' + groupNames[0];
        } else if (activeCount === 1) {
            targetText = '1 dokumen';
        } else {
            targetText = activeCount + ' dokumen';
        }

        if (modalTargetCountText) modalTargetCountText.textContent = targetText;
        if (procTargetCountText) procTargetCountText.textContent = targetText;

        if (modalCheckedCount) modalCheckedCount.textContent = activeCount;
        if (modalTotalCount) modalTotalCount.textContent = totalCount;

        // Tombol submit
        var submitLabel = 'Tanda Tangani ' + (activeCount === 1 ? '1 Dokumen' : activeCount + ' Dokumen');
        if (modalSubmitBtnText) modalSubmitBtnText.textContent = submitLabel;
        if (procSubmitBtnText) procSubmitBtnText.textContent = submitLabel;

        // Title modal untuk tunggal vs massal
        var titleEl = document.getElementById('dptModalTitle');
        if (titleEl) {
            titleEl.textContent = (totalCount === 1) ? 'Tanda tangani dokumen' : 'Tanda tangan massal';
        }
    }

    /**
     * Buka modal dan tampilkan State 1 (Confirm, Frame 3).
     */
    function openMassModal(docs) {
        if (!modalOverlay) return;

        currentModalDocs = docs;
        activeModalState = 'confirm';

        // Tampilkan State Confirm, sembunyikan state lain
        if (stateConfirm) stateConfirm.hidden = false;
        if (stateProcessing) stateProcessing.hidden = true;
        if (stateSuccess) stateSuccess.hidden = true;
        if (stateFailure) stateFailure.hidden = true;
        if (modalCard) modalCard.classList.remove('is-compact');
        modalOverlay.removeAttribute('data-backdrop-static');

        // Reset review checkbox & PIN
        if (reviewCheckbox) reviewCheckbox.checked = false;
        clearPinBoxes();

        // Render daftar dokumen terpilih
        if (modalDocsList) {
            modalDocsList.innerHTML = '';
            docs.forEach(function (doc) {
                var itemEl = document.createElement('div');
                itemEl.className = 'dpt-modal-doc-item';
                itemEl.dataset.id = doc.id;

                var applicantMetaShort = doc.applicantMeta ? doc.applicantMeta.split('·')[0].trim() : '';

                itemEl.innerHTML =
                    '<div class="dpt-modal-doc-left">' +
                        '<input type="checkbox" class="dpt-check dpt-modal-item-check" data-id="' + escapeHtml(doc.id) + '" ' + (doc.checked ? 'checked' : '') + ' aria-label="Sertakan ' + escapeHtml(doc.applicant) + '">' +
                        '<span class="dpt-modal-doc-applicant">' + escapeHtml(doc.applicant) + '</span>' +
                    '</div>' +
                    '<div class="dpt-modal-doc-right">' +
                        '<span class="dpt-modal-doc-meta">' + escapeHtml(applicantMetaShort) + '</span>' +
                        '<span class="dpt-modal-doc-code">' + escapeHtml(doc.code) + '</span>' +
                        '<a href="/dosen/perlu-tindakan/dokumen/' + escapeHtml(doc.id) + '" target="_blank" class="dpt-modal-doc-view" title="Lihat detail dokumen">' +
                            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>' +
                            '<span>Lihat</span>' +
                        '</a>' +
                    '</div>';

                var check = itemEl.querySelector('.dpt-modal-item-check');
                check.addEventListener('change', function () {
                    doc.checked = check.checked;
                    updateModalHeaderAndCounts();
                    updateModalSubmitState();
                });

                modalDocsList.appendChild(itemEl);
            });
        }

        updateModalHeaderAndCounts();
        updateModalSubmitState();

        // Tampilkan modal overlay & kunci scroll body
        modalOverlay.classList.add('active');
        document.body.classList.add('modal-open');

        // Auto focus kotak PIN pertama setelah animasi buka
        setTimeout(function () {
            if (pinBoxes[0]) pinBoxes[0].focus();
        }, 120);
    }

    /**
     * Tutup modal dan reset scroll lock.
     */
    function closeMassModal() {
        if (activeModalState === 'processing') {
            // Dilarang menutup saat proses berlangsung
            return;
        }

        if (processingTimer) {
            clearTimeout(processingTimer);
            processingTimer = null;
        }

        if (modalOverlay) {
            modalOverlay.classList.remove('active');
            modalOverlay.removeAttribute('data-backdrop-static');
        }
        document.body.classList.remove('modal-open');
        activeModalState = null;
        clearPinBoxes();
    }

    /**
     * Placeholder kirim ke server.
     * JANGAN buat logika tanda tangan atau penyimpanan sungguhan.
     *
     * @param {Array<string|number>} documentIds Daftar ID dokumen
     * @param {string} pin Nilai PIN
     */
    function sendSignatureToServer(documentIds, pin) {
        // TODO: Integrasikan dengan endpoint backend riil saat sistem CA/tanda tangan digital tersedia.
        // Contoh pemanggilan API masa depan:
        // fetch('/api/dosen/perlu-tindakan/tanda-tangan-massal', {
        //     method: 'POST',
        //     headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content },
        //     body: JSON.stringify({ document_ids: documentIds, pin: pin })
        // });
        console.log('[SIGNET TODO] Placeholder kirim tanda tangan ke server:', {
            document_ids: documentIds,
            timestamp: new Date().toISOString()
        });
    }

    /**
     * Hapus baris yang berhasil diproses dari tabel DOM (sisi klien).
     */
    function removeProcessedRows(successfulDocIds) {
        var idStrs = successfulDocIds.map(String);

        groupEls.forEach(function (group) {
            var rows = rowsOf(group);
            rows.forEach(function (row) {
                var cb = checkboxOf(row);
                var rowId = cb ? String(cb.value) : (row.dataset.id || '');
                if (idStrs.indexOf(rowId) !== -1) {
                    row.remove();
                }
            });

            var remaining = visibleRowsOf(group).length;
            var countEl = group.querySelector('.dpt-group-count');
            if (countEl) countEl.textContent = remaining;

            if (rowsOf(group).length === 0) {
                group.hidden = true;
            } else {
                updateGroup(group);
            }
        });

        // Hitung total baris yang tersisa di seluruh halaman
        var totalRemaining = 0;
        groupEls.forEach(function (group) {
            totalRemaining += rowsOf(group).length;
        });

        updateTotals();

        // Jika semua baris habis, tampilkan kondisi kosong halaman ini
        if (totalRemaining === 0) {
            if (emptyState) emptyState.hidden = false;
            if (groupsContainer) groupsContainer.hidden = true;
            if (toolbar) toolbar.hidden = true;
            if (selectionBar) selectionBar.hidden = true;
            document.body.classList.remove('has-selection-bar');
        }
    }

    /**
     * Jalankan State 2: Processing (Frame 4).
     */
    function startProcessingState(docsToProcess, pinValue) {
        activeModalState = 'processing';

        if (stateConfirm) stateConfirm.hidden = true;
        if (stateProcessing) stateProcessing.hidden = false;
        if (stateSuccess) stateSuccess.hidden = true;
        if (stateFailure) stateFailure.hidden = true;

        // Kunci modal agar tidak bisa ditutup selama loading
        modalOverlay.setAttribute('data-backdrop-static', 'true');

        var total = docsToProcess.length;
        if (procProgressTitle) procProgressTitle.textContent = 'Menandatangani 1 dari ' + total + ' dokumen...';
        if (procProgressFill) procProgressFill.style.width = '10%';

        // Render daftar item proses
        if (procItemsList) {
            procItemsList.innerHTML = '';
            docsToProcess.forEach(function (doc, idx) {
                var itemEl = document.createElement('div');
                itemEl.className = 'dpt-proc-item';
                itemEl.id = 'dptProcItem_' + doc.id;

                var initialStatus = (idx === 0) ? 'Memproses' : 'Menunggu';
                var initialBadgeClass = (idx === 0) ? 'is-processing' : 'is-pending';
                var initialIconSvg = (idx === 0)
                    ? '<svg class="dpt-proc-spinner" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>'
                    : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/></svg>';

                itemEl.innerHTML =
                    '<div class="dpt-proc-item-left">' +
                        '<span class="dpt-proc-icon-wrapper" id="dptProcIcon_' + escapeHtml(doc.id) + '">' +
                            initialIconSvg +
                        '</span>' +
                        '<span class="dpt-proc-item-name">' + escapeHtml(doc.applicant) + '</span>' +
                        '<span class="dpt-proc-badge ' + initialBadgeClass + '" id="dptProcBadge_' + escapeHtml(doc.id) + '">' +
                            initialStatus +
                        '</span>' +
                    '</div>' +
                    '<span class="dpt-proc-item-code">' + escapeHtml(doc.code) + '</span>';

                procItemsList.appendChild(itemEl);
            });
        }

        // Simulasi proses langkah demi langkah
        // Catatan: Jika PIN adalah '654321', simulasikan dokumen terakhir gagal (Frame 6)
        var simulateFailure = (pinValue === '654321');
        var stepIndex = 0;

        function processNextStep() {
            if (stepIndex < total) {
                var currentDoc = docsToProcess[stepIndex];
                var isLast = (stepIndex === total - 1);
                var isThisFailed = simulateFailure && isLast;

                var iconEl = document.getElementById('dptProcIcon_' + currentDoc.id);
                var badgeEl = document.getElementById('dptProcBadge_' + currentDoc.id);

                if (isThisFailed) {
                    // Dokumen gagal
                    if (iconEl) {
                        iconEl.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
                    }
                    if (badgeEl) {
                        badgeEl.className = 'dpt-proc-badge is-error';
                        badgeEl.textContent = 'Gagal';
                    }
                } else {
                    // Dokumen sukses
                    if (iconEl) {
                        iconEl.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="16 8 10 14 7 11"></polyline></svg>';
                    }
                    if (badgeEl) {
                        badgeEl.className = 'dpt-proc-badge is-done';
                        badgeEl.textContent = 'Selesai';
                    }
                }

                stepIndex++;

                // Update progress bar & title
                var pct = Math.round((stepIndex / total) * 100);
                if (procProgressFill) procProgressFill.style.width = pct + '%';
                if (stepIndex < total) {
                    if (procProgressTitle) procProgressTitle.textContent = 'Menandatangani ' + (stepIndex + 1) + ' dari ' + total + ' dokumen...';
                    // Mulai proses dokumen berikutnya
                    var nextDoc = docsToProcess[stepIndex];
                    var nextIcon = document.getElementById('dptProcIcon_' + nextDoc.id);
                    var nextBadge = document.getElementById('dptProcBadge_' + nextDoc.id);
                    if (nextIcon) {
                        nextIcon.innerHTML = '<svg class="dpt-proc-spinner" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>';
                    }
                    if (nextBadge) {
                        nextBadge.className = 'dpt-proc-badge is-processing';
                        nextBadge.textContent = 'Memproses';
                    }
                    processingTimer = setTimeout(processNextStep, 750);
                } else {
                    // Semua langkah selesai
                    finishProcessing(docsToProcess, simulateFailure, pinValue);
                }
            }
        }

        processingTimer = setTimeout(processNextStep, 800);
    }

    /**
     * Selesai proses loading: Beralih ke State 3 (Success) atau State 4 (Partial Failure).
     */
    function finishProcessing(docsProcessed, hasFailure, pinValue) {
        lastSuccessfulDocs = [];
        lastFailedDocs = [];

        docsProcessed.forEach(function (doc, idx) {
            var isLast = (idx === docsProcessed.length - 1);
            if (hasFailure && isLast) {
                lastFailedDocs.push(doc);
            } else {
                lastSuccessfulDocs.push(doc);
            }
        });

        // Kirim ke server (placeholder)
        var successfulIds = lastSuccessfulDocs.map(function (d) { return d.id; });
        sendSignatureToServer(successfulIds, pinValue);

        processingTimer = setTimeout(function () {
            modalOverlay.removeAttribute('data-backdrop-static');

            if (lastFailedDocs.length === 0) {
                // Semua berhasil -> Frame 5: Variasi Berhasil
                showSuccessState(lastSuccessfulDocs);
            } else {
                // Ada yang gagal -> Frame 6: Variasi Sebagian Gagal
                showFailureState(lastSuccessfulDocs, lastFailedDocs);
            }
        }, 500);
    }

    /**
     * Tampilkan State 3: Berhasil (Frame 5).
     */
    function showSuccessState(successfulDocs) {
        activeModalState = 'success';

        if (stateConfirm) stateConfirm.hidden = true;
        if (stateProcessing) stateProcessing.hidden = true;
        if (stateSuccess) stateSuccess.hidden = false;
        if (stateFailure) stateFailure.hidden = true;

        if (modalCard) modalCard.classList.add('is-compact');

        var count = successfulDocs.length;
        var titleText = (count === 1) ? '1 Dokumen berhasil ditandatangani' : count + ' Dokumen berhasil ditandatangani';
        if (successTitle) successTitle.textContent = titleText;
        if (successSubtitle) successSubtitle.textContent = 'Dokumen diteruskan ke kajur';
        if (successTimestamp) successTimestamp.textContent = 'Ditandatangani ' + getFormattedCurrentDate();

        if (successDoneBtn) successDoneBtn.focus();
    }

    /**
     * Tampilkan State 4: Sebagian Gagal (Frame 6).
     */
    function showFailureState(successfulDocs, failedDocs) {
        activeModalState = 'failure';

        if (stateConfirm) stateConfirm.hidden = true;
        if (stateProcessing) stateProcessing.hidden = true;
        if (stateSuccess) stateSuccess.hidden = true;
        if (stateFailure) stateFailure.hidden = false;

        if (modalCard) modalCard.classList.add('is-compact');

        var successCount = successfulDocs.length;
        var totalCount = successfulDocs.length + failedDocs.length;
        var failedCount = failedDocs.length;

        if (failureTitle) failureTitle.textContent = successCount + ' dari ' + totalCount + ' dokumen berhasil ditandatangani';
        if (failureSubtitle) failureSubtitle.textContent = failedCount + ' dokumen gagal diproses dan tetap menunggu tanda tangan Anda.';

        // Render daftar item yang gagal
        if (failedItemsList) {
            failedItemsList.innerHTML = '';
            failedDocs.forEach(function (doc) {
                var itemEl = document.createElement('div');
                itemEl.className = 'dpt-failed-item';
                itemEl.innerHTML =
                    '<div class="dpt-failed-item-left">' +
                        '<div class="dpt-failed-item-icon" aria-hidden="true">' +
                            '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' +
                                '<circle cx="12" cy="12" r="10"></circle>' +
                                '<line x1="15" y1="9" x2="9" y2="15"></line>' +
                                '<line x1="9" y1="9" x2="15" y2="15"></line>' +
                            '</svg>' +
                        '</div>' +
                        '<div class="dpt-failed-item-text">' +
                            '<div class="dpt-failed-item-name">' + escapeHtml(doc.applicant) + ' · <span class="dpt-failed-item-code">' + escapeHtml(doc.code) + '</span></div>' +
                            '<div class="dpt-failed-item-msg">Berkas tidak dapat dibaca.</div>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="dpt-failed-item-retry" data-id="' + escapeHtml(doc.id) + '">Coba lagi</button>';

                var retryBtn = itemEl.querySelector('.dpt-failed-item-retry');
                retryBtn.addEventListener('click', function () {
                    // Buka kembali modal konfirmasi (Frame 3) khusus untuk dokumen yang gagal ini
                    openMassModal([doc]);
                });

                failedItemsList.appendChild(itemEl);
            });
        }

        if (failureDoneBtn) failureDoneBtn.focus();
    }

    /**
     * Aksi pemicu alur tanda tangan massal / baris.
     * Mengumpulkan dokumen dari baris tabel dan membuka modal Frame 3.
     *
     * @param {Array<HTMLElement>} rows Baris tabel yang dipilih
     */
    function triggerMassAction(rows) {
        if (!rows || rows.length === 0) return;

        // Jika komponen modal tidak ada di halaman (mis. ACC sebelum disambungkan), fallback ke alert placeholder
        if (!modalOverlay) {
            var ids = rows.map(function (r) { return checkboxOf(r) ? checkboxOf(r).value : r.dataset.id; });
            alert('Memproses ' + ids.length + ' dokumen (ID: ' + ids.join(', ') + '). Fitur sedang dikembangkan.');
            return;
        }

        var docs = rows.map(function (row) {
            var cb = checkboxOf(row);
            var id = cb ? cb.value : (row.dataset.id || '');
            var code = row.dataset.code || (row.querySelector('.dpt-code') ? row.querySelector('.dpt-code').textContent.trim() : '');
            var applicant = row.dataset.applicant || (row.querySelector('.dpt-applicant-name') ? row.querySelector('.dpt-applicant-name').textContent.trim() : '');
            var applicantMeta = row.dataset.applicantMeta || (row.querySelector('.dpt-applicant-meta') ? row.querySelector('.dpt-applicant-meta').textContent.trim() : '');
            var groupName = row.dataset.groupName || '';
            if (!groupName) {
                var group = row.closest('.dpt-group');
                if (group) {
                    var gt = group.querySelector('.dpt-group-title');
                    if (gt) groupName = gt.textContent.split('·')[0].trim();
                }
            }
            var role = row.dataset.role || '';

            return {
                id: id,
                code: code,
                applicant: applicant,
                applicantMeta: applicantMeta,
                groupName: groupName,
                role: role,
                rowEl: row,
                checked: true
            };
        });

        openMassModal(docs);
    }

    // =========================================================================
    // EVENT LISTENERS UNTUK MODAL
    // =========================================================================

    if (modalCloseBtn) {
        modalCloseBtn.addEventListener('click', closeMassModal);
    }
    if (modalCancelBtn) {
        modalCancelBtn.addEventListener('click', closeMassModal);
    }

    if (modalOverlay) {
        modalOverlay.addEventListener('click', function (e) {
            if (e.target === modalOverlay && !modalOverlay.hasAttribute('data-backdrop-static')) {
                closeMassModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalOverlay && modalOverlay.classList.contains('active')) {
            if (!modalOverlay.hasAttribute('data-backdrop-static')) {
                closeMassModal();
            }
        }
    });

    if (reviewCheckbox) {
        reviewCheckbox.addEventListener('change', updateModalSubmitState);
    }

    // Navigasi & Input 6 Kotak PIN
    pinBoxes.forEach(function (box, index) {
        box.addEventListener('input', function () {
            var val = this.value.replace(/[^0-9]/g, '');
            this.value = val ? val.slice(-1) : '';

            // Hapus status invalid dan pesan error saat user mengetik
            pinBoxes.forEach(function (b) { b.classList.remove('is-invalid'); });
            if (pinError) pinError.hidden = true;

            if (this.value && index < pinBoxes.length - 1) {
                pinBoxes[index + 1].focus();
            }
            updateModalSubmitState();
        });

        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace') {
                if (!this.value && index > 0) {
                    pinBoxes[index - 1].focus();
                    pinBoxes[index - 1].value = '';
                } else {
                    this.value = '';
                }
                pinBoxes.forEach(function (b) { b.classList.remove('is-invalid'); });
                if (pinError) pinError.hidden = true;
                updateModalSubmitState();
            } else if (e.key === 'ArrowLeft' && index > 0) {
                pinBoxes[index - 1].focus();
            } else if (e.key === 'ArrowRight' && index < pinBoxes.length - 1) {
                pinBoxes[index + 1].focus();
            }
        });

        box.addEventListener('paste', function (e) {
            e.preventDefault();
            var pasted = (e.clipboardData || window.clipboardData).getData('text') || '';
            var digits = pasted.replace(/[^0-9]/g, '').slice(0, 6);
            if (!digits) return;

            digits.split('').forEach(function (d, i) {
                if (pinBoxes[i]) pinBoxes[i].value = d;
            });

            var focusIdx = Math.min(digits.length, pinBoxes.length - 1);
            if (pinBoxes[focusIdx]) pinBoxes[focusIdx].focus();

            pinBoxes.forEach(function (b) { b.classList.remove('is-invalid'); });
            if (pinError) pinError.hidden = true;
            updateModalSubmitState();
        });

        box.addEventListener('focus', function () {
            this.select();
        });
    });

    // Submit PIN & Masuk ke State Processing
    if (modalSubmitBtn) {
        modalSubmitBtn.addEventListener('click', function () {
            var activeDocs = currentModalDocs.filter(function (d) { return d.checked; });
            if (activeDocs.length === 0) return;

            var pin = getPinValue();
            if (pin.length < 6) {
                if (pinError) {
                    pinError.textContent = 'Masukkan 6 digit PIN Anda.';
                    pinError.hidden = false;
                }
                return;
            }

            // Simulasi verifikasi PIN:
            // TODO: Hubungkan ke endpoint API verifikasi PIN saat backend siap.
            // PIN '123456': Berhasil penuh (Frame 5)
            // PIN '654321': Simulasi Sebagian Gagal (Frame 6)
            // PIN selain itu: Dianggap salah (Frame 3 dengan pesan error)
            if (pin !== '123456' && pin !== '654321') {
                if (pinError) {
                    pinError.textContent = 'PIN yang Anda masukkan salah. Silakan coba lagi.';
                    pinError.hidden = false;
                }
                pinBoxes.forEach(function (b) {
                    b.classList.add('is-invalid');
                    b.value = '';
                });
                if (pinBoxes[0]) pinBoxes[0].focus();
                updateModalSubmitState();
                return;
            }

            // PIN valid -> mulai State 2: Processing (Frame 4)
            startProcessingState(activeDocs, pin);
        });
    }

    // Tombol "Kembali ke Daftar" setelah Sukses (Frame 5)
    if (successDoneBtn) {
        successDoneBtn.addEventListener('click', function () {
            var ids = lastSuccessfulDocs.map(function (d) { return d.id; });
            closeMassModal();
            removeProcessedRows(ids);
        });
    }

    // Tombol "Kembali ke Daftar" setelah Sebagian Gagal (Frame 6)
    if (failureDoneBtn) {
        failureDoneBtn.addEventListener('click', function () {
            var successIds = lastSuccessfulDocs.map(function (d) { return d.id; });
            closeMassModal();
            // Hapus dokumen yang sukses dari daftar tabel
            removeProcessedRows(successIds);
            // Batalkan centang pada dokumen yang gagal agar tidak terus terpilih
            lastFailedDocs.forEach(function (d) {
                if (d.rowEl) setRowSelected(d.rowEl, false);
            });
            updateTotals();
        });
    }

    // Tombol aksi per baris "Tanda Tangani"
    document.querySelectorAll('.dpt-btn-sign').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var row = btn.closest('.dpt-row');
            if (row) {
                triggerMassAction([row]);
            }
        });
    });

    // =========================================================================
    // EVENT LISTENERS TABEL & TOOLBAR
    // =========================================================================

    groupEls.forEach(function (group) {
        var groupCheck = group.querySelector('.dpt-group-check');
        var tableCheck = group.querySelector('.dpt-table-check');
        var massBtn = group.querySelector('.dpt-btn-mass-group');

        function toggleAllInGroup(checked) {
            visibleRowsOf(group).forEach(function (row) { setRowSelected(row, checked); });
            updateGroup(group);
            updateTotals();
        }

        if (groupCheck) groupCheck.addEventListener('change', function () { toggleAllInGroup(groupCheck.checked); });
        if (tableCheck) tableCheck.addEventListener('change', function () { toggleAllInGroup(tableCheck.checked); });

        rowsOf(group).forEach(function (row) {
            var cb = checkboxOf(row);
            if (!cb) return;
            cb.addEventListener('change', function () {
                setRowSelected(row, cb.checked);
                updateGroup(group);
                updateTotals();
            });
        });

        if (massBtn) massBtn.addEventListener('click', function () {
            var visible = visibleRowsOf(group);
            var selected = visible.filter(isSelected);

            if (selected.length === 0) {
                // Jika belum ada pilihan, pilih semua di grup ini (masuk mode pilih)
                toggleAllInGroup(true);
            } else {
                // Jika sudah ada pilihan, pemicu aksi massal untuk pilihan di grup ini
                triggerMassAction(selected);
            }
        });
    });

    /* Event listener untuk bar seleksi massal. */
    if (selectionCancel) {
        selectionCancel.addEventListener('click', function () {
            groupEls.forEach(function (group) {
                rowsOf(group).forEach(function (row) { setRowSelected(row, false); });
                updateGroup(group);
            });
            updateTotals();
        });
    }

    if (massSubmit) {
        massSubmit.addEventListener('click', function () {
            var allSelected = [];
            groupEls.forEach(function (group) {
                allSelected = allSelected.concat(visibleRowsOf(group).filter(isSelected));
            });
            triggerMassAction(allSelected);
        });
    }

    /* Tombol lama lintas grup. */
    if (massAll) {
        massAll.addEventListener('click', function () {
            if (massSubmit) massSubmit.click();
        });
    }

    search.addEventListener('input', applyFilters);
    roleSelect.addEventListener('change', applyFilters);
    sortSelect.addEventListener('change', applyFilters);
    if (chipClear) {
        chipClear.addEventListener('click', function () {
            roleSelect.value = '';
            applyFilters();
        });
    }

    applyFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDptPage);
    } else {
        initDptPage();
    }
})();
