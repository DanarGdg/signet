/* =====================================================================
   SIGNET — Dosen > Perlu Tindakan > Tanda Tangan
   Berkas: public/js/dosen-perlu-tindakan.js
   Pencarian, filter jabatan, pengurutan, dan seleksi bekerja di sisi klien
   terhadap antrean dari basis data, sedangkan eksekusi massal mengirim
   permintaan ke server.
   ===================================================================== */
(function () {
    'use strict';

    function initDptPage() {
        const search = document.getElementById('dptSearch');
        const roleSelect = document.getElementById('dptRole');
        const sortSelect = document.getElementById('dptSort');
        const noResult = document.getElementById('dptNoResult');
        const emptyState = document.getElementById('dptEmptyState');
        const groupsContainer = document.getElementById('dptGroups');

        /* Elemen bar seleksi (Tanda Tangan Massal) */
        const selectionBar = document.getElementById('dptSelectionBar');
        const selectionCount = document.getElementById('dptSelectionCount');
        const selectionBadgeCount = document.getElementById('dptSelectionBadgeCount');
        const massSubmitCount = document.getElementById('dptMassSubmitCount');
        const selectionCancel = document.getElementById('dptSelectionCancel');
        const massSubmit = document.getElementById('dptMassSubmit');

        /* Tombol lama (top right) tetap didukung jika ada */
        const massAll = document.getElementById('dptMassAll');
        const massAllCount = document.getElementById('dptMassAllCount');

        const groupEls = Array.prototype.slice.call(document.querySelectorAll('.dpt-group'));

        /* Elemen Modal Multi-State (Frame 3, 4, 5, 6) */
        const modalOverlay = document.getElementById('dptMassModal');
        const modalCard = document.getElementById('dptMassCard');
        const stateConfirm = document.getElementById('dptStateConfirm');
        const stateProcessing = document.getElementById('dptStateProcessing');
        const stateSuccess = document.getElementById('dptStateSuccess');
        const stateFailure = document.getElementById('dptStateFailure');

        const modalCloseBtn = document.getElementById('dptModalCloseBtn');
        const modalCancelBtn = document.getElementById('dptModalCancelBtn');
        const modalSubmitBtn = document.getElementById('dptModalSubmitBtn');
        const modalSubmitBtnText = document.getElementById('dptModalSubmitBtnText');
        const modalDocsList = document.getElementById('dptModalDocsList');
        const modalTargetCountText = document.getElementById('dptModalTargetCountText');
        const modalCheckedCount = document.getElementById('dptModalCheckedCount');
        const modalTotalCount = document.getElementById('dptModalTotalCount');
        const reviewCheckbox = document.getElementById('dptReviewCheckbox');
        const pinBoxesGroup = document.getElementById('dptPinBoxesGroup');
        const pinError = document.getElementById('dptPinError');
        const pinBoxes = pinBoxesGroup ? Array.prototype.slice.call(pinBoxesGroup.querySelectorAll('.dpt-pin-box')) : [];

        /* Elemen State Processing (Frame 4) */
        const procProgressTitle = document.getElementById('dptProcProgressTitle');
        const procProgressFill = document.getElementById('dptProcProgressFill');
        const procItemsList = document.getElementById('dptProcItemsList');
        const procTargetCountText = document.getElementById('dptProcTargetCountText');
        const procSubmitBtnText = document.getElementById('dptProcSubmitBtnText');

        /* Elemen State Success (Frame 5) */
        const successTitle = document.getElementById('dptSuccessTitle');
        const successSubtitle = document.getElementById('dptSuccessSubtitle');
        const successTimestamp = document.getElementById('dptSuccessTimestamp');
        const successDoneBtn = document.getElementById('dptSuccessDoneBtn');

        /* Elemen State Failure (Frame 6) */
        const failureTitle = document.getElementById('dptFailureTitle');
        const failureSubtitle = document.getElementById('dptFailureSubtitle');
        const failedItemsList = document.getElementById('dptFailedItemsList');
        const failureDoneBtn = document.getElementById('dptFailureDoneBtn');

        /* State aktif modal */
        const modalContext = modalOverlay ? (modalOverlay.dataset.context || 'signature') : 'signature';
        const isAccContext = modalContext === 'acc';
        const actionVerb = isAccContext ? 'Setujui' : 'Tanda Tangani';
        const actionDoing = isAccContext ? 'Menyetujui' : 'Menandatangani';
        const actionDone = isAccContext ? 'disetujui' : 'ditandatangani';
        const actionDoneLabel = isAccContext ? 'Disetujui' : 'Ditandatangani';
        const actionNoun = isAccContext ? 'persetujuan' : 'tanda tangan';
        let activeModalState = null; // 'confirm' | 'processing' | 'success' | 'failure'
        let currentModalDocs = [];   // Array of { id, code, applicant, applicantMeta, groupName, role, rowEl, checked }
        let processingTimer = null;
        let lastSuccessfulDocs = [];
        let lastFailedDocs = [];

        if (!search || !roleSelect || !sortSelect) return;

        const baseUrlMeta = document.querySelector('meta[name="base-url"]');
        const appBaseUrl = baseUrlMeta ? String(baseUrlMeta.getAttribute('content') || '').replace(/\/+$/, '') : '';

        function withBaseUrl(path) {
            let cleanPath = String(path || '');
            if (!cleanPath.startsWith('/')) cleanPath = '/' + cleanPath;
            return appBaseUrl + cleanPath;
        }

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
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const now = new Date();
            const day = now.getDate();
            const month = months[now.getMonth()];
            const year = now.getFullYear();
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
            const cb = checkboxOf(row);
            return !!cb && cb.checked;
        }

        function setRowSelected(row, selected) {
            const cb = checkboxOf(row);
            if (cb) cb.checked = selected;
            row.classList.toggle('is-selected', !!cb && selected);
        }

        /* Urutan baris di dalam grup. */
        function sortRows(group) {
            const tbody = group.querySelector('.dpt-tbody');
            const rows = rowsOf(group);
            const mode = sortSelect.value;

            rows.sort(function (a, b) {
                if (mode === 'code') {
                    return a.dataset.code.localeCompare(b.dataset.code);
                }
                const diff = Number(a.dataset.wait) - Number(b.dataset.wait);
                return mode === 'newest' ? diff : -diff;
            });
            rows.forEach(function (row) { tbody.appendChild(row); });
        }

        /* Hitungan dan status centang satu grup, berdasarkan baris yang terlihat. */
        function updateGroup(group) {
            const visible = visibleRowsOf(group);
            const selected = visible.filter(isSelected).length;
            const groupCheck = group.querySelector('.dpt-group-check');
            const tableCheck = group.querySelector('.dpt-table-check');
            const massBtn = group.querySelector('.dpt-btn-mass-group');

            const allChecked = visible.length > 0 && selected === visible.length;
            const someChecked = selected > 0 && selected < visible.length;

            if (groupCheck) {
                groupCheck.checked = allChecked;
                groupCheck.indeterminate = someChecked;
            }
            if (tableCheck) {
                tableCheck.checked = allChecked;
                tableCheck.indeterminate = someChecked;
            }
            if (massBtn) {
                const massCount = massBtn.querySelector('.dpt-count');
                massBtn.disabled = visible.length === 0;
                if (massCount) {
                    massCount.hidden = selected === 0;
                    massCount.textContent = '(' + selected + ')';
                }
            }
        }

        /* Hitungan tombol massal dan bar seleksi di bawah. */
        function updateTotals() {
            let total = 0;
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

        function normalizeRoleKey(val) {
            const v = String(val || '').trim().toLowerCase();
            if (!v) return '';
            if (
                v.indexOf('kaprodi') !== -1
                || v.indexOf('kepala program studi') !== -1
                || v.indexOf('ketua program studi') !== -1
                || v.indexOf('ketua prodi') !== -1
                || v.indexOf('kepala prodi') !== -1
            ) {
                return 'kaprodi';
            }
            if (
                v.indexOf('sekjur') !== -1
                || v.indexOf('sekretaris jurusan') !== -1
            ) {
                return 'sekjur';
            }
            if (
                v.indexOf('kajur') !== -1
                || v.indexOf('kepala jurusan') !== -1
                || v.indexOf('ketua jurusan') !== -1
            ) {
                return 'kajur';
            }
            return v;
        }

        /* Pencarian, filter jabatan, urutan, dan batas tampil 4 baris awal per grup. */
        function applyFilters() {
            const query = search.value.trim().toLowerCase();
            const role = roleSelect.value;
            const roleKey = normalizeRoleKey(role);
            const hasActiveFilter = query !== '' || role !== '';
            let anyVisible = false;

            groupEls.forEach(function (group) {
                let matchedCount = 0;
                const isExpanded = group.dataset.expanded === 'true';
                const showMoreBtn = group.querySelector('.dpt-show-more-btn');

                sortRows(group);

                rowsOf(group).forEach(function (row) {
                    const rowRoleKey = normalizeRoleKey(row.dataset.role);
                    const match = (query === '' || row.dataset.search.indexOf(query) !== -1)
                        && (roleKey === '' || rowRoleKey === roleKey);
                    if (!match) {
                        row.hidden = true;
                        setRowSelected(row, false);
                        return;
                    }
                    matchedCount++;
                    const hideCollapsed = !!showMoreBtn && !hasActiveFilter && !isExpanded && matchedCount > 4;
                    row.hidden = hideCollapsed;
                    if (hideCollapsed) {
                        setRowSelected(row, false);
                    }
                });

                if (showMoreBtn) {
                    const extraCount = Math.max(0, matchedCount - 4);
                    showMoreBtn.hidden = hasActiveFilter || matchedCount <= 4;
                    showMoreBtn.setAttribute('data-expanded', isExpanded ? 'true' : 'false');
                    const btnText = showMoreBtn.querySelector('.dpt-show-more-text');
                    if (btnText) {
                        btnText.textContent = isExpanded
                            ? 'Tampilkan lebih sedikit'
                            : 'Tampilkan ' + extraCount + ' lainnya';
                    }
                }

                group.hidden = matchedCount === 0;
                const countEl = group.querySelector('.dpt-group-count');
                if (countEl) countEl.textContent = matchedCount;
                if (matchedCount > 0) anyVisible = true;
                updateGroup(group);
            });

            if (noResult) noResult.hidden = anyVisible;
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
            const hasReview = reviewCheckbox ? reviewCheckbox.checked : false;
            const pinLen = getPinValue().length;
            const activeCount = currentModalDocs.filter(function (d) { return d.checked; }).length;

            const isValid = hasReview && pinLen === 6 && activeCount > 0;
            modalSubmitBtn.disabled = !isValid;
        }

        /**
         * Update teks header dan jumlah dokumen di dalam modal.
         */
        function updateModalHeaderAndCounts() {
            const activeDocs = currentModalDocs.filter(function (d) { return d.checked; });
            const activeCount = activeDocs.length;
            const totalCount = currentModalDocs.length;

            // Cari grup dokumen
            const groupNames = [];
            activeDocs.forEach(function (d) {
                if (d.groupName && groupNames.indexOf(d.groupName) === -1) {
                    groupNames.push(d.groupName);
                }
            });

            let targetText;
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
            const submitLabel = actionVerb + ' ' + (activeCount === 1 ? '1 Dokumen' : activeCount + ' Dokumen');
            if (modalSubmitBtnText) modalSubmitBtnText.textContent = submitLabel;
            if (procSubmitBtnText) procSubmitBtnText.textContent = submitLabel;

            // Title modal untuk tunggal vs massal
            const titleEl = document.getElementById('dptModalTitle');
            if (titleEl) {
                if (isAccContext) {
                    titleEl.textContent = (totalCount === 1) ? 'Setujui dokumen' : 'Setujui Massal';
                } else {
                    titleEl.textContent = (totalCount === 1) ? 'Tanda tangani dokumen' : 'Tanda tangan massal';
                }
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
                    const itemEl = document.createElement('div');
                    itemEl.className = 'dpt-modal-doc-item';
                    itemEl.dataset.id = doc.id;

                    const applicantMetaShort = doc.applicantMeta ? doc.applicantMeta.split('·')[0].trim() : '';

                    itemEl.innerHTML =
                        '<div class="dpt-modal-doc-left">' +
                            '<input type="checkbox" class="dpt-check dpt-modal-item-check" data-id="' + escapeHtml(doc.id) + '" ' + (doc.checked ? 'checked' : '') + ' aria-label="Sertakan ' + escapeHtml(doc.applicant) + '">' +
                            '<span class="dpt-modal-doc-applicant">' + escapeHtml(doc.applicant) + '</span>' +
                        '</div>' +
                        '<div class="dpt-modal-doc-right">' +
                            '<span class="dpt-modal-doc-meta">' + escapeHtml(applicantMetaShort) + '</span>' +
                            '<span class="dpt-modal-doc-code">' + escapeHtml(doc.code) + '</span>' +
                            '<a href="' + escapeHtml(withBaseUrl('/dosen/perlu-tindakan/dokumen/' + doc.id)) + '" target="_blank" class="dpt-modal-doc-view" title="Lihat detail dokumen">' +
                                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>' +
                                '<span>Lihat</span>' +
                            '</a>' +
                        '</div>';

                    const check = itemEl.querySelector('.dpt-modal-item-check');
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
         * Kirim aksi massal (sign / approve) ke endpoint backend secara atomik per dokumen.
         */
        function submitMassToServer(documentIds, pin) {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
            return fetch(withBaseUrl('/dosen/perlu-tindakan/massal'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    _csrf_token: csrfToken,
                    action: isAccContext ? 'approve' : 'sign',
                    document_ids: documentIds,
                    pin: pin
                })
            }).then(function (res) {
                return res.text().then(function (rawText) {
                    let data;
                    try {
                        data = JSON.parse(rawText);
                    } catch (parseErr) {
                        if (window.console && console.error) {
                            console.error('Non-JSON mass action response (' + res.status + '):', rawText.slice(0, 500));
                        }
                        const fallbackMsg = (res.status === 401)
                            ? 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.'
                            : 'Server mengembalikan respons tidak valid (HTTP ' + res.status + '). Muat ulang halaman atau cek log server.';
                        return { status: res.status, ok: false, data: { error: fallbackMsg } };
                    }
                    return { status: res.status, ok: res.ok && data && data.ok, data: data || {} };
                });
            });
        }

        /**
         * Hapus baris yang berhasil diproses dari tabel DOM (sisi klien).
         */
        function removeProcessedRows(successfulDocIds) {
            const idStrs = successfulDocIds.map(String);

            groupEls.forEach(function (group) {
                const rows = rowsOf(group);
                rows.forEach(function (row) {
                    const cb = checkboxOf(row);
                    const rowId = cb ? String(cb.value) : (row.dataset.id || '');
                    if (idStrs.indexOf(rowId) !== -1) {
                        row.remove();
                    }
                });

                const remaining = visibleRowsOf(group).length;
                const countEl = group.querySelector('.dpt-group-count');
                if (countEl) countEl.textContent = remaining;

                if (rowsOf(group).length === 0) {
                    group.hidden = true;
                } else {
                    updateGroup(group);
                }
            });

            // Hitung total baris yang tersisa di seluruh halaman
            let totalRemaining = 0;
            groupEls.forEach(function (group) {
                totalRemaining += rowsOf(group).length;
            });

            updateTotals();

            // Jika semua baris habis, tampilkan kondisi kosong halaman ini
            if (totalRemaining === 0) {
                if (emptyState) emptyState.hidden = false;
                if (groupsContainer) groupsContainer.hidden = true;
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

            const total = docsToProcess.length;
            if (procProgressTitle) procProgressTitle.textContent = actionDoing + ' 1 dari ' + total + ' dokumen...';
            if (procProgressFill) procProgressFill.style.width = '10%';

            // Render daftar item proses
            if (procItemsList) {
                procItemsList.innerHTML = '';
                docsToProcess.forEach(function (doc) {
                    const itemEl = document.createElement('div');
                    itemEl.className = 'dpt-proc-item';
                    itemEl.id = 'dptProcItem_' + doc.id;

                    const initialIconSvg = '<svg class="dpt-proc-spinner" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>';

                    itemEl.innerHTML =
                        '<div class="dpt-proc-item-left">' +
                            '<span class="dpt-proc-icon-wrapper" id="dptProcIcon_' + escapeHtml(doc.id) + '">' +
                                initialIconSvg +
                            '</span>' +
                            '<span class="dpt-proc-item-name">' + escapeHtml(doc.applicant) + '</span>' +
                            '<span class="dpt-proc-badge is-processing" id="dptProcBadge_' + escapeHtml(doc.id) + '">Memproses</span>' +
                        '</div>' +
                        '<span class="dpt-proc-item-code">' + escapeHtml(doc.code) + '</span>';

                    procItemsList.appendChild(itemEl);
                });
            }

            const docIds = docsToProcess.map(function (d) { return d.id; });
            submitMassToServer(docIds, pinValue)
                .then(function (result) {
                    if (!result.ok) {
                        // Kembalikan ke layar konfirmasi jika PIN salah atau validasi gagal
                        activeModalState = 'confirm';
                        modalOverlay.removeAttribute('data-backdrop-static');
                        if (stateProcessing) stateProcessing.hidden = true;
                        if (stateConfirm) stateConfirm.hidden = false;

                        const errText = result.data.pin_error || result.data.error || result.data.message || 'Terjadi kesalahan saat memproses.';
                        if (pinError) {
                            pinError.textContent = errText;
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

                    const successSet = (result.data.success_ids || []).map(String);
                    const failedMap = {};
                    (result.data.failed || []).forEach(function (f) {
                        failedMap[String(f.id)] = f.error || 'Gagal diproses.';
                    });

                    lastSuccessfulDocs = [];
                    lastFailedDocs = [];

                    docsToProcess.forEach(function (doc) {
                        const iconEl = document.getElementById('dptProcIcon_' + doc.id);
                        const badgeEl = document.getElementById('dptProcBadge_' + doc.id);
                        const isSuccess = successSet.indexOf(String(doc.id)) !== -1;

                        if (isSuccess) {
                            lastSuccessfulDocs.push(doc);
                            if (iconEl) {
                                iconEl.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#047857" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="16 8 10 14 7 11"></polyline></svg>';
                            }
                            if (badgeEl) {
                                badgeEl.className = 'dpt-proc-badge is-done';
                                badgeEl.textContent = 'Selesai';
                            }
                        } else {
                            doc.errorMsg = failedMap[String(doc.id)] || 'Gagal diproses.';
                            lastFailedDocs.push(doc);
                            if (iconEl) {
                                iconEl.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
                            }
                            if (badgeEl) {
                                badgeEl.className = 'dpt-proc-badge is-error';
                                badgeEl.textContent = 'Gagal';
                            }
                        }
                    });

                    const summaryMessage = result.data.summary_message || '';

                    if (procProgressFill) procProgressFill.style.width = '100%';
                    processingTimer = setTimeout(function () {
                        modalOverlay.removeAttribute('data-backdrop-static');
                        if (lastFailedDocs.length === 0) {
                            showSuccessState(lastSuccessfulDocs, summaryMessage);
                        } else {
                            showFailureState(lastSuccessfulDocs, lastFailedDocs);
                        }
                    }, 400);
                })
                .catch(function () {
                    activeModalState = 'confirm';
                    modalOverlay.removeAttribute('data-backdrop-static');
                    if (stateProcessing) stateProcessing.hidden = true;
                    if (stateConfirm) stateConfirm.hidden = false;
                    if (pinError) {
                        pinError.textContent = 'Gagal terhubung ke server. Silakan coba lagi.';
                        pinError.hidden = false;
                    }
                });
        }

        /**
         * Tampilkan State 3: Berhasil (Frame 5).
         */
        function showSuccessState(successfulDocs, summaryMessage) {
            activeModalState = 'success';

            if (stateConfirm) stateConfirm.hidden = true;
            if (stateProcessing) stateProcessing.hidden = true;
            if (stateSuccess) stateSuccess.hidden = false;
            if (stateFailure) stateFailure.hidden = true;

            if (modalCard) modalCard.classList.add('is-compact');

            const count = successfulDocs.length;
            const titleText = (count === 1) ? '1 Dokumen berhasil ' + actionDone : count + ' Dokumen berhasil ' + actionDone;
            const defaultSubtitle = isAccContext
                ? 'Dokumen diteruskan ke tahap berikutnya.'
                : 'Dokumen telah selesai ditandatangani dan siap diunduh.';
            if (successTitle) successTitle.textContent = titleText;
            if (successSubtitle) successSubtitle.textContent = summaryMessage || defaultSubtitle;
            if (successTimestamp) successTimestamp.textContent = actionDoneLabel + ' ' + getFormattedCurrentDate();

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

            const successCount = successfulDocs.length;
            const totalCount = successfulDocs.length + failedDocs.length;
            const failedCount = failedDocs.length;

            if (failureTitle) failureTitle.textContent = successCount + ' dari ' + totalCount + ' dokumen berhasil ' + actionDone;
            if (failureSubtitle) failureSubtitle.textContent = failedCount + ' dokumen gagal diproses dan tetap menunggu ' + actionNoun + ' Anda.';

            // Render daftar item yang gagal
            if (failedItemsList) {
                failedItemsList.innerHTML = '';
                failedDocs.forEach(function (doc) {
                    const itemEl = document.createElement('div');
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
                                '<div class="dpt-failed-item-msg">' + escapeHtml(doc.errorMsg || 'Dokumen gagal diproses.') + '</div>' +
                            '</div>' +
                        '</div>' +
                        '<button type="button" class="dpt-failed-item-retry" data-id="' + escapeHtml(doc.id) + '">Coba lagi</button>';

                    const retryBtn = itemEl.querySelector('.dpt-failed-item-retry');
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
                const ids = rows.map(function (r) { return checkboxOf(r) ? checkboxOf(r).value : r.dataset.id; });
                alert('Memproses ' + ids.length + ' dokumen (ID: ' + ids.join(', ') + '). Fitur sedang dikembangkan.');
                return;
            }

            const docs = rows.map(function (row) {
                const cb = checkboxOf(row);
                const id = cb ? cb.value : (row.dataset.id || '');
                const code = row.dataset.code || (row.querySelector('.dpt-code') ? row.querySelector('.dpt-code').textContent.trim() : '');
                const applicant = row.dataset.applicant || (row.querySelector('.dpt-applicant-name') ? row.querySelector('.dpt-applicant-name').textContent.trim() : '');
                const applicantMeta = row.dataset.applicantMeta || (row.querySelector('.dpt-applicant-meta') ? row.querySelector('.dpt-applicant-meta').textContent.trim() : '');
                let groupName = row.dataset.groupName || '';
                if (!groupName) {
                    const group = row.closest('.dpt-group');
                    if (group) {
                        const gt = group.querySelector('.dpt-group-title');
                        if (gt) groupName = gt.textContent.split('·')[0].trim();
                    }
                }
                const role = row.dataset.role || '';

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
                const val = this.value.replace(/[^0-9]/g, '');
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
                const pasted = (e.clipboardData || window.clipboardData).getData('text') || '';
                const digits = pasted.replace(/[^0-9]/g, '').slice(0, 6);
                if (!digits) return;

                digits.split('').forEach(function (d, i) {
                    if (pinBoxes[i]) pinBoxes[i].value = d;
                });

                const focusIdx = Math.min(digits.length, pinBoxes.length - 1);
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
                const activeDocs = currentModalDocs.filter(function (d) { return d.checked; });
                if (activeDocs.length === 0) return;

                const pin = getPinValue();
                if (pin.length < 6) {
                    if (pinError) {
                        pinError.textContent = 'Masukkan 6 digit PIN Anda.';
                        pinError.hidden = false;
                    }
                    return;
                }

                // Verifikasi PIN & eksekusi ke backend dijalankan saat masuk state processing
                startProcessingState(activeDocs, pin);
            });
        }

        // Tombol "Kembali ke Daftar" setelah Sukses (Frame 5)
        if (successDoneBtn) {
            successDoneBtn.addEventListener('click', function () {
                const ids = lastSuccessfulDocs.map(function (d) { return d.id; });
                closeMassModal();
                removeProcessedRows(ids);
            });
        }

        // Tombol "Kembali ke Daftar" setelah Sebagian Gagal (Frame 6)
        if (failureDoneBtn) {
            failureDoneBtn.addEventListener('click', function () {
                const successIds = lastSuccessfulDocs.map(function (d) { return d.id; });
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

        // =========================================================================
        // EVENT LISTENERS TABEL & TOOLBAR
        // =========================================================================

        groupEls.forEach(function (group) {
            const groupCheck = group.querySelector('.dpt-group-check');
            const tableCheck = group.querySelector('.dpt-table-check');
            const massBtn = group.querySelector('.dpt-btn-mass-group');

            function toggleAllInGroup(checked) {
                visibleRowsOf(group).forEach(function (row) { setRowSelected(row, checked); });
                updateGroup(group);
                updateTotals();
            }

            if (groupCheck) groupCheck.addEventListener('change', function () { toggleAllInGroup(groupCheck.checked); });
            if (tableCheck) tableCheck.addEventListener('change', function () { toggleAllInGroup(tableCheck.checked); });

            rowsOf(group).forEach(function (row) {
                const cb = checkboxOf(row);
                if (!cb) return;
                cb.addEventListener('change', function () {
                    setRowSelected(row, cb.checked);
                    updateGroup(group);
                    updateTotals();
                });
            });

            const showMoreBtn = group.querySelector('.dpt-show-more-btn');
            if (showMoreBtn) {
                showMoreBtn.addEventListener('click', function () {
                    group.dataset.expanded = group.dataset.expanded === 'true' ? 'false' : 'true';
                    applyFilters();
                });
            }

            if (massBtn) massBtn.addEventListener('click', function () {
                const visible = visibleRowsOf(group);
                const selected = visible.filter(isSelected);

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
                let allSelected = [];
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

        applyFilters();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDptPage);
    } else {
        initDptPage();
    }
})();
