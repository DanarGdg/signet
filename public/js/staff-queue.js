/**
 * SIGNET — Staff TU Interactive Document Queue Manager
 * Replicating Figma Dev Mode States & Client-Side Interactivity
 */

(function () {
    'use strict';

    // State Variables
    let currentActiveDocId = null;
    let searchDebounceTimer = null;
    const urlParamsInit = new URLSearchParams(window.location.search);
    let currentPage = Math.max(1, parseInt(urlParamsInit.get('page') || '1', 10) || 1);
    const currentSort = urlParamsInit.get('sort') === 'oldest' ? 'oldest' : 'newest';
    const currentTab = urlParamsInit.get('tab') || getTabFromPath() || 'needs_review';

    function appUrl(path) {
        if (typeof window.buildAppUrl === 'function') {
            return window.buildAppUrl(path);
        }
        if (/^https?:\/\//i.test(String(path || ''))) {
            return String(path);
        }
        const meta = document.querySelector('meta[name="base-url"]');
        const base = (meta ? (meta.getAttribute('content') || '') : (window.SIGNET_BASE_URL || '')).replace(/\/$/, '');
        const normalized = String(path || '').startsWith('/') ? String(path) : `/${String(path || '')}`;
        return `${base}${normalized}`;
    }

    function getTabFromPath() {
        const path = window.location.pathname;
        if (path.includes('needs-review')) return 'needs_review';
        if (path.includes('in-progress')) return 'in_progress';
        if (path.includes('completed')) return 'completed';
        if (path.includes('rejected')) return 'rejected';
        return 'needs_review';
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSearchAndFilter();
        bindPaginationControls();
        initGlobalClickCloser();
    });

    // ==========================================
    // 1. Search Debounce & Instant Filter
    // ==========================================
    function initSearchAndFilter() {
        const searchInput = document.getElementById('queueSearchInput');
        const clearBtn = document.getElementById('btnClearSearch');
        const typeSelect = document.getElementById('queueTypeSelect');

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                const query = this.value.trim();
                if (clearBtn) {
                    clearBtn.style.display = query.length > 0 ? 'block' : 'none';
                }

                clearTimeout(searchDebounceTimer);
                searchDebounceTimer = setTimeout(() => {
                    currentPage = 1;
                    fetchQueueData();
                }, 300);
            });
        }

        if (clearBtn && searchInput) {
            clearBtn.addEventListener('click', function () {
                searchInput.value = '';
                clearBtn.style.display = 'none';
                currentPage = 1;
                fetchQueueData();
            });
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', function () {
                currentPage = 1;
                fetchQueueData();
            });
        }
    }

    function bindPaginationControls() {
        [
            { el: document.getElementById('btnPrevPage'), fallback: currentPage - 1 },
            { el: document.getElementById('btnNextPage'), fallback: currentPage + 1 }
        ].forEach(({ el, fallback }) => {
            if (!el) return;
            el.addEventListener('click', function (e) {
                if (this.disabled) return;
                e.preventDefault();
                const target = parseInt(this.dataset.page || String(fallback), 10);
                if (target >= 1) {
                    currentPage = target;
                    fetchQueueData();
                }
            });
        });
    }

    function syncQueueUrlAndTabLinks(search, typeId, page, sort) {
        const urlParams = new URLSearchParams();
        if (search) urlParams.set('search', search);
        if (typeId) urlParams.set('type', typeId);
        if (sort === 'oldest') urlParams.set('sort', 'oldest');
        if (page > 1) urlParams.set('page', String(page));

        const nextQuery = urlParams.toString();
        const nextUrl = window.location.pathname + (nextQuery ? `?${nextQuery}` : '');
        if (window.history && typeof window.history.replaceState === 'function') {
            window.history.replaceState(null, '', nextUrl);
        }

        const tabQuery = new URLSearchParams();
        if (search) tabQuery.set('search', search);
        if (typeId) tabQuery.set('type', typeId);
        if (sort === 'oldest') tabQuery.set('sort', 'oldest');
        const tabQueryStr = tabQuery.toString();

        document.querySelectorAll('.staff-tab-item').forEach(tabLink => {
            if (!tabLink || typeof tabLink.getAttribute !== 'function' || typeof tabLink.setAttribute !== 'function') return;
            const rawHref = tabLink.getAttribute('href');
            if (!rawHref) return;
            try {
                const parsed = new URL(rawHref, window.location.origin);
                tabLink.setAttribute('href', parsed.pathname + (tabQueryStr ? `?${tabQueryStr}` : ''));
            } catch (e) {
                const baseHref = rawHref.split('?')[0];
                tabLink.setAttribute('href', baseHref + (tabQueryStr ? `?${tabQueryStr}` : ''));
            }
        });
    }

    async function fetchQueueData() {
        const searchInput = document.getElementById('queueSearchInput');
        const typeSelect = document.getElementById('queueTypeSelect');
        const search = searchInput ? searchInput.value.trim() : '';
        const typeId = typeSelect ? typeSelect.value : '';

        const params = new URLSearchParams({
            tab: currentTab,
            search: search,
            type: typeId,
            page: String(currentPage),
            sort: currentSort
        });

        // Show skeleton shimmer
        const skeleton = document.getElementById('queueTableSkeleton');
        const tableContainer = document.getElementById('queueTableContainer');
        if (skeleton && tableContainer) {
            skeleton.style.display = 'block';
            tableContainer.style.opacity = '0.5';
        }

        try {
            const res = await fetch(appUrl(`/api/staff/queue?${params.toString()}`), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!res.ok) throw new Error('Gagal memuat data antrean');
            const data = await res.json();

            if (data.success) {
                currentPage = data.page || 1;
                syncQueueUrlAndTabLinks(search, typeId, currentPage, currentSort);
                renderQueueTable(data.data, data.total, currentPage, data.total_pages || 1);
                updateMetricCounts(data.counts);
            }
        } catch (error) {
            console.error('Fetch queue error:', error);
        } finally {
            if (skeleton && tableContainer) {
                skeleton.style.display = 'none';
                tableContainer.style.opacity = '1';
            }
        }
    }

    function ensureQueueTableElements(tableContainer) {
        let table = document.getElementById('staffQueueTable');
        let tbody = document.getElementById('queueTableBody');
        if (!table || !tbody) {
            tableContainer.innerHTML = `
                <div class="staff-table-card">
                    <div class="table-responsive">
                        <table class="staff-table" id="staffQueueTable">
                            <thead></thead>
                            <tbody id="queueTableBody"></tbody>
                        </table>
                    </div>
                    <div class="staff-table-footer">
                        <div class="staff-table-info" id="tablePaginationInfo">Menampilkan 0 dari 0 dokumen</div>
                        <div class="staff-pagination-controls" id="staffPaginationControls"></div>
                    </div>
                </div>
            `;
            table = document.getElementById('staffQueueTable');
            tbody = document.getElementById('queueTableBody');
        }
        return {
            tbody,
            thead: table ? table.querySelector('thead') : null
        };
    }

    function renderQueueTable(documents, total, page = 1, totalPages = 1) {
        const tableContainer = document.getElementById('queueTableContainer');
        if (!tableContainer) return;

        if (!documents || documents.length === 0) {
            tableContainer.innerHTML = `
                <div class="empty-state-card" style="background: var(--white); border: 1px solid var(--stroke); border-radius: 8px; padding: 60px 24px; text-align: center; margin-top: 16px;">
                    <div style="margin: 0 auto 16px; width: 64px; height: 64px; display: flex; align-items: center; justify-content: center; background: #F0F9FC; border-radius: 50%;">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#0C7D9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                        </svg>
                    </div>
                    <h3 style="font-size: 16px; font-weight: 600; color: var(--text-primary); margin-bottom: 8px;">
                        Tidak ada dokumen dalam kriteria ini.
                    </h3>
                    <p style="font-size: 13px; color: var(--text-secondary); max-width: 420px; margin: 0 auto 24px; line-height: 1.5;">
                        Coba sesuaikan kata kunci pencarian atau jenis dokumen yang dipilih.
                    </p>
                </div>
            `;
            return;
        }

        const { tbody, thead } = ensureQueueTableElements(tableContainer);
        if (!tbody) return;

        // Render dynamic header based on current active tab
        if (thead) {
            let headerCols = `
                <th style="min-width: 280px;">DOKUMEN</th>
                <th style="width: 180px; text-align: center;">KODE PENGAJUAN</th>
            `;
            if (currentTab === 'completed') {
                headerCols += `<th style="width: 200px; text-align: center;">NO. DOKUMEN SAH</th>`;
            }
            headerCols += `
                <th style="width: 180px;">TANGGAL AJUAN</th>
                <th style="width: 220px;">PEMOHON</th>
                <th style="width: 160px; text-align: center;">SEMESTER & KELAS</th>
            `;
            if (currentTab === 'needs_review') {
                headerCols += `<th style="min-width: 220px; text-align: center;">ALUR</th>`;
            } else if (currentTab === 'in_progress') {
                headerCols += `
                    <th style="min-width: 260px; text-align: center;">ALUR</th>
                    <th style="width: 180px; text-align: center;">STATUS</th>
                `;
            } else if (currentTab === 'completed') {
                headerCols += `
                    <th style="width: 180px;">TANGGAL SELESAI</th>
                    <th style="width: 160px; text-align: center;">STATUS</th>
                `;
            } else if (currentTab === 'rejected') {
                headerCols += `
                    <th style="min-width: 280px;">ALASAN PENOLAKAN</th>
                    <th style="width: 160px; text-align: center;">STATUS</th>
                `;
            }
            headerCols += `<th style="width: ${currentTab === 'completed' ? 170 : 100}px; text-align: center;">AKSI</th>`;
            thead.innerHTML = `<tr>${headerCols}</tr>`;
        }

        // Render Rows (selaras 1-to-1 dengan app/Views/components/data-table.php)
        tbody.innerHTML = documents.map(doc => {
            const docId = Number(doc.id);
            const rawDocCode = String(doc.tracking_number || doc.submission_code || '-');
            const docTitle = escapeHtml(doc.title || doc.document_type_name || 'Dokumen Tanpa Judul');
            const docCode = escapeHtml(rawDocCode);
            const studentName = escapeHtml(doc.student_name || 'Mahasiswa');
            const studentNim = escapeHtml(doc.student_nim || '-');
            const studentProdi = escapeHtml(doc.student_prodi || '-');
            const rawSem = doc.student_semester !== undefined && doc.student_semester !== null && String(doc.student_semester).trim() !== ''
                ? parseInt(doc.student_semester, 10)
                : 0;
            const rawClass = String(doc.student_class || '').trim() || '-';
            const semesterClassText = (rawSem > 0 && rawClass !== '-')
                ? `Sem ${rawSem} · ${rawClass}`
                : (rawSem > 0 ? `Semester ${rawSem}` : rawClass);
            const studentClass = escapeHtml(semesterClassText);
            const docCat = escapeHtml(doc.document_type_name || '');
            const createdAt = formatDate(doc.created_at);
            const updatedAt = formatDate(doc.updated_at || doc.created_at);
            const letterNumber = escapeHtml(doc.letter_number && doc.letter_number !== '-' ? doc.letter_number : '-');
            const rejectionReason = escapeHtml(doc.rejection_reason || 'Pengajuan ditolak secara permanen.');
            const detailUrl = appUrl(`/staff/queue/detail/${docId}`);
            const downloadUrl = appUrl(`/documents/download/${docId}`);
            const verifyUrl = appUrl(`/verification?code=${encodeURIComponent(rawDocCode)}`);

            const steps = Array.isArray(doc.steps) ? doc.steps : (Array.isArray(doc.approval_steps) ? doc.approval_steps : []);
            const hasStaffTuStep = doc.has_staff_tu_step === undefined ? true : Boolean(doc.has_staff_tu_step);

            let tabCols = '';
            if (currentTab === 'needs_review') {
                const pills = [];
                if (hasStaffTuStep) {
                    pills.push('<span class="staff-flow-pill-active">Periksa</span>');
                }
                steps.forEach(step => {
                    const roleLabel = escapeHtml(step.role_label || 'Verifikator');
                    pills.push(`<span class="staff-flow-pill-pending">${roleLabel}</span>`);
                });
                tabCols = `
                    <td style="text-align: center;">
                        <div class="staff-flow-chain-figma">
                            ${pills.join('<span class="flow-arrow-figma">→</span>')}
                        </div>
                    </td>
                `;
            } else if (currentTab === 'in_progress') {
                const isWaitingSig = doc.status === 'waiting_signature';
                const isCheckingStaff = doc.status === 'checking_staff';
                const pills = [];
                if (hasStaffTuStep) {
                    if (isCheckingStaff) {
                        pills.push('<span class="staff-flow-pill-active">Periksa</span>');
                    } else {
                        pills.push(`
                            <span class="staff-flow-pill-done">
                                <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                    <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>Periksa</span>
                            </span>
                        `);
                    }
                }
                steps.forEach(step => {
                    const roleLabel = escapeHtml(step.role_label || 'Verifikator');
                    const status = isCheckingStaff ? 'pending' : (step.status || 'pending');
                    if (status === 'approved') {
                        pills.push(`
                            <span class="staff-flow-pill-done">
                                <svg width="10" height="8" viewBox="0 0 10 8" fill="none">
                                    <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>${roleLabel}</span>
                            </span>
                        `);
                    } else if (status === 'active') {
                        pills.push(`<span class="staff-flow-pill-active">${roleLabel}</span>`);
                    } else {
                        pills.push(`<span class="staff-flow-pill-pending">${roleLabel}</span>`);
                    }
                });

                tabCols = `
                    <td style="text-align: center;">
                        <div class="staff-flow-chain-figma">
                            ${pills.join('<span class="flow-arrow-figma">→</span>')}
                        </div>
                    </td>
                    <td style="text-align: center;">
                        ${isWaitingSig ? `
                            <div class="badge-status-pill badge-waiting-ttd">Menunggu TTD</div>
                        ` : `
                            <div class="badge-status-pill badge-waiting-verif">Menunggu Verifikasi</div>
                        `}
                    </td>
                `;
            } else if (currentTab === 'completed') {
                tabCols = `
                    <td><div class="staff-date-text">${updatedAt}</div></td>
                    <td style="text-align: center;">
                        <div class="badge-status-pill badge-done-pill">
                            <svg width="11" height="9" viewBox="0 0 10 8" fill="none">
                                <path d="M1 4L3.8 7L9 1" stroke="#15803D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>Selesai</span>
                        </div>
                    </td>
                `;
            } else if (currentTab === 'rejected') {
                const rejectedBadgeHtml = `
                    <div class="badge-status-pill badge-rejected-pill">
                        <span class="badge-dot-red"></span>
                        <span>Ditolak Permanen</span>
                    </div>
                `;

                tabCols = `
                    <td>
                        <div class="staff-rejection-box" title="${rejectionReason}">
                            ${rejectionReason}
                        </div>
                    </td>
                    <td style="text-align: center;">
                        ${rejectedBadgeHtml}
                    </td>
                `;
            }

            let aksiCol = '';
            if (currentTab === 'completed') {
                aksiCol = `
                    <div class="staff-icon-action-group">
                        <a href="${downloadUrl}"
                           class="staff-icon-action staff-icon-action--tip-top"
                           data-tooltip="Unduh Dokumen Sah" aria-label="Unduh Dokumen Sah">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="7 10 12 15 17 10"></polyline>
                                <line x1="12" y1="15" x2="12" y2="3"></line>
                            </svg>
                        </a>
                        <a href="${verifyUrl}"
                           class="staff-icon-action staff-icon-action--outline staff-icon-action--tip-top"
                           data-tooltip="Verifikasi Keaslian" aria-label="Verifikasi Keaslian Dokumen">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                <path d="m9 12 2 2 4-4"></path>
                            </svg>
                        </a>
                        <a href="${detailUrl}"
                           class="staff-icon-action staff-icon-action--outline staff-icon-action--tip-top"
                           data-tooltip="Lihat Detail" aria-label="Lihat Detail">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </div>
                `;
            } else if (currentTab === 'needs_review') {
                aksiCol = `
                    <a href="${detailUrl}"
                       class="staff-icon-action"
                       data-tooltip="Periksa Dokumen" aria-label="Periksa Dokumen">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                            <path d="m9 14 2 2 4-4"></path>
                        </svg>
                    </a>
                `;
            } else {
                aksiCol = `
                    <a href="${detailUrl}"
                       class="staff-icon-action"
                       data-tooltip="Lihat Detail" aria-label="Lihat Detail Dokumen">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>
                `;
            }

            return `
                <tr id="doc-row-${docId}" data-doc-id="${docId}">
                    <td>
                        <div class="staff-doc-title">
                            <a href="${detailUrl}" class="doc-title-link">
                                ${docTitle}
                            </a>
                        </div>
                        <div class="staff-doc-category">${docCat}</div>
                    </td>
                    <td style="text-align: center;">
                        <span class="staff-doc-code font-mono">${docCode}</span>
                    </td>
                    ${currentTab === 'completed' ? `
                        <td style="text-align: center;">
                            <span class="staff-doc-code-sah font-mono">${letterNumber}</span>
                        </td>
                    ` : ''}
                    <td>
                        <div class="staff-date-text">${createdAt}</div>
                    </td>
                    <td>
                        <div class="staff-user-name">${studentName}</div>
                        <div class="staff-user-nim font-mono">${studentNim}</div>
                        <div class="staff-user-unit">${studentProdi}</div>
                    </td>
                    <td style="text-align: center;">
                        <div>${studentClass}</div>
                    </td>
                    ${tabCols}
                    <td style="text-align: center;">
                        ${aksiCol}
                    </td>
                </tr>
            `;
        }).join('');

        const paginationInfo = document.getElementById('tablePaginationInfo');
        if (paginationInfo) {
            paginationInfo.textContent = `Menampilkan ${documents.length} dari ${total} dokumen`;
        }

        const paginationControls = document.getElementById('staffPaginationControls');
        if (paginationControls) {
            const hasPrev = page > 1;
            const hasNext = page < totalPages;
            paginationControls.innerHTML = `
                <button type="button" class="btn-pagination-nav" ${hasPrev ? '' : 'disabled'} id="btnPrevPage" data-page="${page - 1}" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"></polyline>
                    </svg>
                </button>
                <span class="pagination-page-number active" id="currentPageLabel">${page} / ${totalPages}</span>
                <button type="button" class="btn-pagination-nav" ${hasNext ? '' : 'disabled'} id="btnNextPage" data-page="${page + 1}" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="9 18 15 12 9 6"></polyline>
                    </svg>
                </button>
            `;
            bindPaginationControls();
        }
    }

    function updateMetricCounts(counts) {
        if (!counts) return;
        const cards = document.querySelectorAll('.staff-stat-card');
        if (cards.length >= 4) {
            const v1 = cards[0].querySelector('.staff-stat-value');
            const v2 = cards[1].querySelector('.staff-stat-value');
            const v3 = cards[2].querySelector('.staff-stat-value');
            const v4 = cards[3].querySelector('.staff-stat-value');
            if (v1) v1.textContent = String(counts.needs_review || 0);
            if (v2) v2.textContent = String(counts.in_progress || 0);
            if (v3) v3.textContent = String(counts.waiting_signature || 0);
            if (v4) v4.textContent = String(counts.completed_today || 0);
        }

        const orderedTabKeys = ['needs_review', 'in_progress', 'completed', 'rejected'];
        const tabItems = document.querySelectorAll('.staff-tab-item');
        if (tabItems.length > 0) {
            tabItems.forEach((tabEl, idx) => {
                const badge = tabEl.querySelector('.staff-tab-badge');
                if (!badge) return;
                const key = (tabEl.dataset && tabEl.dataset.tab)
                    || (tabEl.getAttribute && tabEl.getAttribute('data-tab'))
                    || orderedTabKeys[idx];
                if (key && Object.prototype.hasOwnProperty.call(counts, key)) {
                    badge.textContent = String(counts[key] || 0);
                }
            });
        } else {
            const tabBadges = document.querySelectorAll('.staff-tab-badge');
            orderedTabKeys.forEach((key, idx) => {
                if (tabBadges[idx] && Object.prototype.hasOwnProperty.call(counts, key)) {
                    tabBadges[idx].textContent = String(counts[key] || 0);
                }
            });
        }
    }

    // ==========================================
    // 3. Navigation to Detail
    // ==========================================
    window.openDocumentPreview = function (docId) {
        window.location.href = appUrl(`/staff/queue/detail/${docId}`);
    };

    function openUnifiedModal(modalId) {
        if (window.SignetModal && typeof window.SignetModal.open === 'function') {
            window.SignetModal.open(modalId);
            return;
        }
        if (typeof window.openModal === 'function') {
            window.openModal(modalId);
            return;
        }
        const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.add('active');
            document.body.classList.add('modal-open');
        }
    }

    function closeUnifiedModal(modalId) {
        if (window.SignetModal && typeof window.SignetModal.close === 'function') {
            window.SignetModal.close(modalId);
            return;
        }
        if (typeof window.closeModal === 'function') {
            window.closeModal(modalId);
            return;
        }
        const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('active');
            if (!document.querySelector('.modal-overlay.active, .staff-modal-backdrop.active')) {
                document.body.classList.remove('modal-open');
            }
        }
    }

    window.openForwardModal = function (docId, code, title) {
        currentActiveDocId = docId;
        const modal = document.getElementById('modal-forward-doc');
        if (!modal) return;

        document.getElementById('forwardDocId').value = docId;
        document.getElementById('forwardModalDocCode').textContent = code;
        document.getElementById('forwardModalDocTitle').textContent = title;
        document.getElementById('formForwardDoc').action = appUrl(`/staff/documents/${docId}/forward`);

        openUnifiedModal(modal);
    };

    window.openRejectModal = function (docId, code, title) {
        currentActiveDocId = docId;
        const modal = document.getElementById('modal-reject-doc');
        if (!modal) return;

        document.getElementById('rejectDocId').value = docId;
        document.getElementById('rejectModalDocCode').textContent = code;
        document.getElementById('rejectModalDocTitle').textContent = title;
        document.getElementById('rejection_reason').value = '';
        document.getElementById('formRejectDoc').action = appUrl(`/staff/documents/${docId}/reject`);

        openUnifiedModal(modal);
    };

    window.openChangeRouteModal = function (docId, code, title) {
        currentActiveDocId = docId;
        const modal = document.getElementById('modal-change-route');
        if (!modal) return;

        document.getElementById('changeRouteDocId').value = docId;
        document.getElementById('changeRouteModalDocCode').textContent = code;
        document.getElementById('changeRouteModalDocTitle').textContent = title;
        document.getElementById('route_change_reason').value = '';
        document.getElementById('formChangeRoute').action = appUrl(`/staff/documents/${docId}/change-route`);

        openUnifiedModal(modal);
    };

    window.switchFromForwardToChangeRoute = function () {
        closeUnifiedModal('modal-forward-doc');
        if (currentActiveDocId) {
            const title = document.getElementById('forwardModalDocTitle').textContent;
            const code = document.getElementById('forwardModalDocCode').textContent;
            openChangeRouteModal(currentActiveDocId, code, title);
        }
    };

    window.resetToDefaultRoute = function () {
        const reasonInput = document.getElementById('route_change_reason');
        if (reasonInput) {
            reasonInput.value = 'Kembali ke alur default standar jurusan (Staff TU -> Kaprodi -> Kajur).';
            showToastNotification('Alur telah disetel ke default standar.', 'info');
        }
    };

    window.toggleRowActionMenu = function (event, docId) {
        event.stopPropagation();
        // Close others
        document.querySelectorAll('.table-action-menu').forEach(m => {
            if (m.id !== `actionMenu-${docId}`) m.style.display = 'none';
        });

        const menu = document.getElementById(`actionMenu-${docId}`);
        if (menu) {
            menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
        }
    };

    window.refreshStaffQueue = function () {
        const btn = document.querySelector('.btn-staff-icon-refresh');
        if (btn) btn.classList.add('spinning');
        fetchQueueData().finally(() => {
            if (btn) {
                setTimeout(() => btn.classList.remove('spinning'), 500);
            }
        });
    };

    function initGlobalClickCloser() {
        document.addEventListener('click', function (e) {
            // Close open action menus
            if (!e.target.closest('.table-dropdown-container')) {
                document.querySelectorAll('.table-action-menu').forEach(m => m.style.display = 'none');
            }
            // Close drawer when clicking backdrop (penutupan .staff-modal-backdrop dikelola tunggal oleh modal.js)
            if (e.target.classList.contains('staff-drawer-backdrop')) {
                e.target.style.display = 'none';
            }
        });

        // Intercept form submissions via AJAX for smooth experience
        ['formForwardDoc', 'formRejectDoc', 'formChangeRoute'].forEach(formId => {
            const form = document.getElementById(formId);
            if (!form) return;

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;

                try {
                    const formData = new FormData(this);
                    const actionUrl = this.action;
                    const res = await fetch(actionUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const data = await res.json();
                    if (data.success) {
                        showToastNotification(data.message, 'success');
                        const modalBackdrop = form.closest('.staff-modal-backdrop');
                        if (modalBackdrop) closeUnifiedModal(modalBackdrop);
                        fetchQueueData();
                    } else {
                        showToastNotification(data.message || 'Gagal memproses aksi.', 'danger');
                    }
                } catch (err) {
                    showToastNotification('Terjadi kesalahan saat memproses permintaan.', 'danger');
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });
        });
    }

    // ==========================================
    // 4. Toast Notification Utility
    // ==========================================
    function showToastNotification(message, type = 'success') {
        let toastContainer = document.getElementById('staffToastContainer');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'staffToastContainer';
            toastContainer.style.position = 'fixed';
            toastContainer.style.bottom = '24px';
            toastContainer.style.right = '24px';
            toastContainer.style.zIndex = '9999';
            toastContainer.style.display = 'flex';
            toastContainer.style.flexDirection = 'column';
            toastContainer.style.gap = '8px';
            document.body.appendChild(toastContainer);
        }

        const toast = document.createElement('div');
        const bgColor = type === 'success' ? '#0C7D9E' : (type === 'danger' ? '#DC2626' : '#0B1F3A');
        toast.style.background = bgColor;
        toast.style.color = '#FFFFFF';
        toast.style.padding = '12px 20px';
        toast.style.borderRadius = '6px';
        toast.style.fontSize = '13px';
        toast.style.fontWeight = '500';
        toast.style.boxShadow = '0 10px 25px rgba(0,0,0,0.15)';
        toast.style.display = 'flex';
        toast.style.alignItems = 'center';
        toast.style.gap = '8px';
        toast.style.transition = 'all 0.3s ease';
        toast.innerHTML = `<span>${escapeHtml(message)}</span>`;

        toastContainer.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;
        return d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

})();
