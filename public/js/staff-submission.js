/* =====================================================================
   SIGNET — Ajukan Dokumen (Staff TU)
   Berkas: public/js/staff-submission.js
   Konfigurasi dibaca dari <script id="ssConfig" type="application/json">.
   ===================================================================== */
(function () {
    'use strict';

    let cfg = {};
    try {
        cfg = JSON.parse(document.getElementById('ssConfig').textContent) || {};
    } catch (e) { cfg = {}; }

    const positions = cfg.positions || [];
    const positionById = {};
    positions.forEach(function (p) { positionById[String(p.id)] = p; });

    const structuralPositions = cfg.structuralPositions || [];
    const structuralById = {};
    structuralPositions.forEach(function (sp) {
        structuralById[String(sp.structural_position_id)] = sp;
    });

    const availableLecturers = cfg.availableLecturers || [];
    const lecturerById = {};
    const lecturerByUserId = {};
    availableLecturers.forEach(function (lec) {
        lecturerById[String(lec.id)] = lec;
        if (lec.user_id) {
            lecturerByUserId[String(lec.user_id)] = lec;
        }
    });

    const DOSEN_OPTION_VALUE = '__dosen__';
    const ACTION_LABEL = { approve: 'ACC', sign: 'Tanda Tangan' };
    const MAX_STEPS = cfg.maxSteps || 8;
    const MAX_BYTES = (cfg.maxFileMb || 10) * 1024 * 1024;

    const NUMBERED_TTD_RE = /^\{\{ttd_[1-9]\d*\}\}$/;

    function isValidStepSource(s) {
        if (!s) return false;
        if (s.structural_position_id && structuralById[String(s.structural_position_id)]) return true;
        if (s.lecturer_id && lecturerById[String(s.lecturer_id)]) return true;
        if (s.approver_user_id && lecturerByUserId[String(s.approver_user_id)]) return true;
        if (s.holder_user_id && lecturerByUserId[String(s.holder_user_id)]) return true;
        if (s.position_id && (lecturerById[String(s.position_id)] || positionById[String(s.position_id)])) return true;
        return false;
    }

    function normalizeStep(s) {
        const action = s.action === 'approve' || s.action === 'verify' ? 'approve' : 'sign';
        const rawMarker = typeof s.signature_marker === 'string' ? s.signature_marker.trim().toLowerCase() : '';
        const rawRole = typeof s.role_label === 'string' ? s.role_label.trim() : '';
        const structId = s.structural_position_id ? String(s.structural_position_id) : null;
        const sp = structId ? structuralById[structId] : null;
        const isDosen = !sp && rawRole.toLowerCase() === 'dosen';

        let lec = null;
        if (s.approver_user_id && lecturerByUserId[String(s.approver_user_id)]) {
            lec = lecturerByUserId[String(s.approver_user_id)];
        } else if (s.holder_user_id && lecturerByUserId[String(s.holder_user_id)]) {
            lec = lecturerByUserId[String(s.holder_user_id)];
        } else if (s.lecturer_id && lecturerById[String(s.lecturer_id)]) {
            lec = lecturerById[String(s.lecturer_id)];
        } else if (s.position_id && lecturerById[String(s.position_id)]) {
            lec = lecturerById[String(s.position_id)];
        }
        const legacyPos = s.position_id ? positionById[String(s.position_id)] : null;

        const lecturerId = sp
            ? String(sp.position_id)
            : (lec ? String(lec.id) : (s.lecturer_id ? String(s.lecturer_id) : (s.position_id ? String(s.position_id) : '')));
        const approverUserId = sp
            ? String(sp.holder_user_id)
            : (lec ? String(lec.user_id) : (s.approver_user_id ? String(s.approver_user_id) : (s.holder_user_id ? String(s.holder_user_id) : (legacyPos && legacyPos.holder_user_id ? String(legacyPos.holder_user_id) : ''))));

        return {
            structural_position_id: sp ? String(sp.structural_position_id) : null,
            lecturer_id: lecturerId || null,
            position_id: lecturerId || String(s.position_id || ''),
            approver_user_id: approverUserId || null,
            action: action,
            role_label: isDosen ? 'Dosen' : (rawRole || (sp ? sp.short_role : null)),
            label: sp ? sp.label : (isDosen ? 'Dosen' : (s.label || (legacyPos ? legacyPos.label : rawRole))),
            unit_name: sp ? sp.unit_name : (lec ? (lec.unit_name || '') : (s.unit_name || (legacyPos ? legacyPos.unit_name : ''))),
            holder_name: sp ? sp.holder_name : (lec ? lec.name : (s.holder_name || (legacyPos ? legacyPos.holder_name : ''))),
            signature_marker: (action === 'sign' && NUMBERED_TTD_RE.test(rawMarker)) ? rawMarker : null
        };
    }

    function resolveStepMeta(step) {
        const sp = step.structural_position_id ? structuralById[String(step.structural_position_id)] : null;
        if (sp) {
            return {
                isDosen: false,
                roleDisplay: sp.label,
                shortRole: sp.short_role || sp.name,
                unitName: sp.unit_name || '',
                holderName: sp.holder_name || '',
                confirmLabel: sp.label
            };
        }
        const isDosen = step.role_label && step.role_label.toLowerCase() === 'dosen';
        const lec = (step.approver_user_id && lecturerByUserId[String(step.approver_user_id)])
            || (step.lecturer_id && lecturerById[String(step.lecturer_id)])
            || (step.position_id && lecturerById[String(step.position_id)])
            || null;
        const pos = step.position_id ? positionById[String(step.position_id)] : null;
        const holderName = (lec && lec.name) || step.holder_name || (pos && pos.holder_name) || '';
        const unitName = (lec && lec.unit_name) || step.unit_name || (pos && pos.unit_name) || '';

        if (isDosen) {
            return {
                isDosen: true,
                roleDisplay: 'Dosen',
                shortRole: 'Dosen',
                unitName: unitName,
                holderName: holderName,
                confirmLabel: holderName ? ('Dosen — ' + holderName) : 'Dosen'
            };
        }

        const roleDisplay = step.label
            || (step.role_label ? (step.role_label + (unitName ? ' — ' + unitName : '')) : (pos ? pos.label : 'Verifikator'));
        return {
            isDosen: false,
            roleDisplay: roleDisplay,
            shortRole: step.role_label || (pos && pos.short_role) || roleDisplay,
            unitName: unitName,
            holderName: holderName,
            confirmLabel: roleDisplay
        };
    }

    const state = {
        steps: (cfg.steps || []).filter(isValidStepSource).map(normalizeStep),
        subject: cfg.subject || 'mahasiswa',
        applicant: cfg.applicant || null
    };

    const documentTypes = cfg.documentTypes || [];
    const templatesByType = cfg.templatesByType || {};
    const defaultStepsByType = cfg.defaultStepsByType || {};
    let selectedType = String(cfg.selectedType || '');

    function $(id) { return document.getElementById(id); }

    const form = $('staffSubmissionForm');
    const fileInput = $('ssFileInput');

    function typeCategory(typeId) {
        for (let i = 0; i < documentTypes.length; i++) {
            if (String(documentTypes[i].id) === String(typeId)) return documentTypes[i].category || '';
        }
        return '';
    }

    function typeRequiresLetterNumber(typeId) {
        for (let i = 0; i < documentTypes.length; i++) {
            if (String(documentTypes[i].id) === String(typeId)) {
                return documentTypes[i].requires_letter_number === undefined
                    ? true
                    : Number(documentTypes[i].requires_letter_number) === 1;
            }
        }
        return true;
    }

    function typeCode(typeId) {
        for (let i = 0; i < documentTypes.length; i++) {
            if (String(documentTypes[i].id) === String(typeId)) return documentTypes[i].code || '';
        }
        return '';
    }

    function requiresSteps() {
        return typeCategory(selectedType) !== 'tanda_tangan_mandiri';
    }

    function stepsFromList(list) {
        return (list || []).filter(isValidStepSource).map(normalizeStep);
    }

    function syncStepSignatureMarkers() {
        const signCount = state.steps.filter(function (s) { return s.action === 'sign'; }).length;
        const used = {};
        state.steps.forEach(function (s) {
            if (s.action !== 'sign') {
                s.signature_marker = null;
                return;
            }
            const match = s.signature_marker ? s.signature_marker.match(/^\{\{ttd_([1-9]\d*)\}\}$/) : null;
            const slotNum = match ? Number(match[1]) : 0;
            if (slotNum >= 1 && slotNum <= signCount && !used[s.signature_marker]) {
                used[s.signature_marker] = true;
            } else {
                s.signature_marker = null;
            }
        });
        let nextSlot = 1;
        state.steps.forEach(function (s) {
            if (s.action === 'sign' && !s.signature_marker) {
                while (used['{{ttd_' + nextSlot + '}}']) {
                    nextSlot++;
                }
                s.signature_marker = '{{ttd_' + nextSlot + '}}';
                used[s.signature_marker] = true;
                nextSlot++;
            }
        });
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined && text !== null) node.textContent = text;
        return node;
    }

    const ICON = {
        user: '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>',
        sign: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>',
        approve: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 11 12 14 22 4"></polyline><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>',
        up: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="18 15 12 9 6 15"></polyline></svg>',
        down: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"></polyline></svg>',
        trash: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>',
        chevron: '<svg width="9" height="6" viewBox="0 0 9 6" fill="none" aria-hidden="true"><path d="M1 1L4.5 4.5L8 1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>',
        okCircle: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>',
        arrow: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>'
    };

    function withIcon(node, svg) {
        const wrap = el('span', 'ss-inline-icon');
        wrap.innerHTML = svg;
        node.insertBefore(wrap, node.firstChild);
        return node;
    }

    /* ---------------------------------------------------------------
       Modal sederhana (tanpa ketergantungan pada SignetModal)
       --------------------------------------------------------------- */
    let lastFocus = null;

    function openModal(modal) {
        lastFocus = document.activeElement;
        modal.hidden = false;
        document.body.classList.add('ss-modal-open');
        const focusable = modal.querySelector('select, input, button:not(.ss-modal-close)');
        if (focusable) focusable.focus();
    }

    function closeModal(modal) {
        modal.hidden = true;
        if (!document.querySelector('.ss-modal:not([hidden])')) {
            document.body.classList.remove('ss-modal-open');
        }
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    document.querySelectorAll('.ss-modal').forEach(function (modal) {
        modal.addEventListener('mousedown', function (e) { if (e.target === modal) closeModal(modal); });
        modal.querySelectorAll('[data-ss-close]').forEach(function (btn) {
            btn.addEventListener('click', function () { closeModal(modal); });
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        const open = document.querySelector('.ss-modal:not([hidden])');
        if (open) closeModal(open);
    });

    /* ---------------------------------------------------------------
       Alur dokumen
       --------------------------------------------------------------- */
    function setFlowError(message) {
        const box = $('ssFlowError');
        box.textContent = message || '';
        box.hidden = !message;
    }

    function renderSteps() {
        const list = $('ssFlowSteps');
        list.innerHTML = '';

        if (!state.steps.length) {
            list.appendChild(el('div', 'ss-flow-empty', requiresSteps()
                ? 'Belum ada langkah. Tambahkan jabatan yang perlu memberi ACC atau tanda tangan.'
                : 'Dokumen ini ditandatangani mandiri tanpa verifikasi berjenjang.'));
        }

        state.steps.forEach(function (step, index) {
            const meta = resolveStepMeta(step);
            const row = el('div', 'ss-step' + (step.action === 'sign' ? ' ss-step--sign' : ''));

            const left = el('div', 'ss-step-left');
            left.appendChild(el('div', 'ss-step-num', String(index + 2)));
            const info = el('div', 'ss-step-info');
            const roleLine = el('div', 'ss-step-role', meta.roleDisplay);
            if (step.action === 'sign' && step.signature_marker) {
                const slotBadge = el('code', 'ss-marker-tag', step.signature_marker);
                slotBadge.style.marginLeft = '8px';
                roleLine.appendChild(slotBadge);
            }
            info.appendChild(roleLine);
            const holder = el('div', 'ss-step-holder' + (meta.holderName ? '' : ' is-missing'));
            holder.innerHTML = ICON.user;
            holder.appendChild(el('span', null, meta.holderName || 'Belum ada pemegang jabatan'));
            info.appendChild(holder);
            left.appendChild(info);

            const right = el('div', 'ss-step-right');
            const wrap = el('div', 'ss-action-wrap');
            const icon = el('span', 'ss-action-icon');
            icon.innerHTML = ICON[step.action];
            const select = el('select', 'ss-action-select');
            select.setAttribute('aria-label', 'Tindakan langkah ' + (index + 2));
            Object.keys(ACTION_LABEL).forEach(function (value) {
                const opt = el('option', null, ACTION_LABEL[value]);
                opt.value = value;
                if (value === step.action) opt.selected = true;
                select.appendChild(opt);
            });
            select.addEventListener('change', function () {
                step.action = select.value;
                refresh();
            });
            const chevron = el('span', 'ss-action-chevron');
            chevron.innerHTML = ICON.chevron;
            wrap.appendChild(icon);
            wrap.appendChild(select);
            wrap.appendChild(chevron);
            right.appendChild(wrap);

            right.appendChild(iconButton(ICON.up, 'Pindah ke atas', index === 0, function () { move(index, -1); }));
            right.appendChild(iconButton(ICON.down, 'Pindah ke bawah', index === state.steps.length - 1, function () { move(index, 1); }));
            right.appendChild(iconButton(ICON.trash, 'Hapus langkah', false, function () { remove(index); }, true));

            row.appendChild(left);
            row.appendChild(right);
            list.appendChild(row);
        });

        $('ssAddStepBtn').disabled = state.steps.length >= MAX_STEPS;
        renderStatus();
    }

    function iconButton(svg, label, disabled, handler, danger) {
        const btn = el('button', 'ss-icon-btn' + (danger ? ' ss-icon-btn--danger' : ''));
        btn.type = 'button';
        btn.title = label;
        btn.setAttribute('aria-label', label);
        btn.disabled = !!disabled;
        btn.innerHTML = svg;
        btn.addEventListener('click', handler);
        return btn;
    }

    function move(index, dir) {
        const target = index + dir;
        if (target < 0 || target >= state.steps.length) return;
        const tmp = state.steps[index];
        state.steps[index] = state.steps[target];
        state.steps[target] = tmp;
        refresh();
    }

    function remove(index) {
        state.steps.splice(index, 1);
        refresh();
    }

    function stepProblem() {
        if (!requiresSteps()) return '';
        if (!state.steps.length) return 'Alur harus memiliki minimal 1 langkah.';
        const hasSign = state.steps.some(function (s) { return s.action === 'sign'; });
        if (!hasSign) return 'Tambahkan minimal 1 langkah Tanda Tangan.';
        return '';
    }

    function missingHolders() {
        return state.steps.filter(function (s) { return !resolveStepMeta(s).holderName; });
    }

    function renderStatus() {
        const box = $('ssFlowStatus');
        const problem = stepProblem();
        const missing = missingHolders();
        box.className = 'ss-flow-status';
        box.innerHTML = '';
        if (problem) {
            box.classList.add('is-warn');
            box.textContent = problem;
        } else if (!requiresSteps()) {
            withIcon(box, ICON.okCircle);
            box.appendChild(el('span', null, 'Tanda tangan mandiri: tanpa verifikasi berjenjang.'));
        } else if (missing.length) {
            box.classList.add('is-error');
            box.textContent = 'Jabatan ' + resolveStepMeta(missing[0]).roleDisplay + ' belum memiliki pemegang.';
        } else {
            const signCount = state.steps.filter(function (s) { return s.action === 'sign'; }).length;
            const approveCount = state.steps.length - signCount;
            const parts = [];
            if (approveCount > 0) parts.push(approveCount + ' ACC');
            if (signCount > 0) parts.push(signCount + ' penandatangan');
            withIcon(box, ICON.okCircle);
            box.appendChild(el('span', null, 'Alur valid: ' + parts.join(', ') + '.'));
        }
    }

    function renderTimeline() {
        const tl = $('ssTimeline');
        tl.innerHTML = '';
        const total = state.steps.length + 2;

        function node(opts) {
            const step = el('div', 'ss-tl-step');
            const axis = el('div', 'ss-tl-axis');
            const dot = el('div', 'ss-tl-dot' + (opts.muted ? ' ss-tl-dot--muted' : ''));
            dot.appendChild(el('span', 'ss-tl-num', String(opts.num)));
            axis.appendChild(dot);
            if (!opts.last) axis.appendChild(el('div', 'ss-tl-line'));
            const body = el('div', 'ss-tl-body');
            const text = el('div');
            text.appendChild(el('p', 'ss-tl-label' + (opts.muted ? ' ss-tl-label--muted' : ''), opts.label));
            text.appendChild(el('p', 'ss-tl-sub', opts.sub));
            body.appendChild(text);
            if (opts.action) {
                const badge = el('span', 'ss-tl-badge' + (opts.action === 'sign' ? ' ss-tl-badge--sign' : ''), ACTION_LABEL[opts.action]);
                if (opts.action === 'sign') withIcon(badge, ICON.sign);
                body.appendChild(badge);
            }
            step.appendChild(axis);
            step.appendChild(body);
            tl.appendChild(step);
        }

        node({ num: 1, label: 'Diajukan', sub: 'Anda' });
        state.steps.forEach(function (step, i) {
            const meta = resolveStepMeta(step);
            const subLabel = meta.isDosen ? (meta.holderName || meta.unitName) : (meta.unitName || meta.holderName || '');
            node({ num: i + 2, label: meta.shortRole, sub: subLabel, action: step.action });
        });
        node({ num: total, label: 'Selesai', sub: 'Dokumen dapat diunduh.', muted: true, last: true });
    }

    let markerScanState = {
        status: 'idle', // 'idle' | 'pending' | 'done' | 'error'
        found: [],
        missing: [],
        error: ''
    };
    let markerScanCtl = null;

    function expectedMarkersList() {
        syncStepSignatureMarkers();
        const markers = [];
        if (typeRequiresLetterNumber(selectedType)) {
            markers.push('{{nomor_surat}}');
        }
        state.steps.forEach(function (s) {
            if (s.action === 'sign' && s.signature_marker) {
                if (markers.indexOf(s.signature_marker) === -1) {
                    markers.push(s.signature_marker);
                }
            }
        });
        if (typeCode(selectedType) !== 'SYS-LAINNYA') {
            markers.push('{{qr_verifikasi}}');
        }
        return markers;
    }

    function scanUploadedPdf(file) {
        if (!file || !cfg.validatePdf) {
            markerScanState = { status: 'idle', found: [], missing: [], error: '' };
            renderMarkers();
            return;
        }
        if (markerScanCtl) markerScanCtl.abort();
        markerScanCtl = window.AbortController ? new AbortController() : null;

        const expected = expectedMarkersList();
        markerScanState = { status: 'pending', found: [], missing: [], error: '' };
        renderMarkers();

        const fd = new FormData();
        fd.append('document', file);
        fd.append('markers', JSON.stringify(expected));
        fd.append('route_steps', $('routeStepsInput').value || '[]');
        if (selectedType) {
            fd.append('document_type_id', selectedType);
        }
        const fromReqInput = form ? form.querySelector('input[name="from_request_id"]') : null;
        if (fromReqInput && fromReqInput.value) {
            fd.append('from_request_id', fromReqInput.value);
        }
        const csrfInput = form ? form.querySelector('input[name="_csrf_token"]') : null;
        if (csrfInput && csrfInput.value) {
            fd.append('_csrf_token', csrfInput.value);
        }

        fetch(cfg.validatePdf, {
            method: 'POST',
            body: fd,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfInput ? csrfInput.value : ''
            },
            credentials: 'same-origin',
            signal: markerScanCtl ? markerScanCtl.signal : undefined
        })
            .then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (data) {
                    return { ok: r.ok, data: data };
                });
            })
            .then(function (res) {
                const data = res.data || {};
                const found = Array.isArray(data.markers) ? data.markers : [];
                const missing = Array.isArray(data.missing) ? data.missing : [];
                if (res.ok && data.verified) {
                    markerScanState = { status: 'done', found: found, missing: [], error: '' };
                } else {
                    markerScanState = {
                        status: 'error',
                        found: found,
                        missing: missing,
                        error: data.error || 'Penanda sistem pada PDF belum lengkap.'
                    };
                }
                renderMarkers();
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                markerScanState = {
                    status: 'error',
                    found: [],
                    missing: expected,
                    error: 'Gagal memindai penanda PDF. Coba unggah ulang.'
                };
                renderMarkers();
            });
    }

    function renderMarkers() {
        const box = $('ssMarkerBox');
        const tags = $('ssMarkerTags');
        tags.innerHTML = '';
        box.classList.remove('is-pending', 'is-error');

        const hasCard = !$('ssFileCard').hidden;
        if (!hasCard || (!state.steps.length && requiresSteps())) {
            box.hidden = true;
            return;
        }

        const expected = expectedMarkersList();
        box.hidden = false;

        if (markerScanState.status === 'pending') {
            box.classList.add('is-pending');
            $('ssMarkerTitle').textContent = 'Memindai penanda sistem pada PDF...';
            return;
        }

        if (markerScanState.status === 'done') {
            const foundCount = markerScanState.found.length;
            $('ssMarkerTitle').textContent = 'Penanda sistem ditemukan (' + foundCount + ' dari ' + expected.length + ')';
            markerScanState.found.forEach(function (m) {
                tags.appendChild(el('span', 'ss-marker-tag', m));
            });
            return;
        }

        if (markerScanState.status === 'error') {
            box.classList.add('is-error');
            $('ssMarkerTitle').textContent = markerScanState.error || ('Penanda sistem belum lengkap (' + markerScanState.found.length + ' dari ' + expected.length + ' ditemukan)');
            markerScanState.found.forEach(function (m) {
                tags.appendChild(el('span', 'ss-marker-tag', m));
            });
            markerScanState.missing.forEach(function (m) {
                tags.appendChild(el('span', 'ss-marker-tag is-missing', 'Kurang: ' + m));
            });
            return;
        }

        // Prefilled file dari permintaan dosen (belum di-upload ulang di browser): tampilkan daftar penanda yang diharapkan tanpa klaim ditemukan.
        box.classList.add('is-pending');
        $('ssMarkerTitle').textContent = 'Penanda sistem yang diperlukan alur (' + expected.length + '):';
        expected.forEach(function (m) {
            tags.appendChild(el('span', 'ss-marker-tag', m));
        });
    }

    function refresh() {
        syncStepSignatureMarkers();
        $('routeStepsInput').value = JSON.stringify(state.steps.map(function (s) {
            const payload = {
                structural_position_id: s.structural_position_id ? Number(s.structural_position_id) : null,
                lecturer_id: s.lecturer_id ? Number(s.lecturer_id) : (s.position_id ? Number(s.position_id) : null),
                approver_user_id: s.approver_user_id ? Number(s.approver_user_id) : null,
                position_id: Number(s.position_id || s.lecturer_id || 0),
                action: s.action
            };
            if (s.role_label) {
                payload.role_label = s.role_label;
            }
            if (s.action === 'sign' && s.signature_marker) {
                payload.signature_marker = s.signature_marker;
            }
            return payload;
        }));
        renderSteps();
        renderTimeline();
        if (fileInput && fileInput.files && fileInput.files[0]) {
            scanUploadedPdf(fileInput.files[0]);
        } else {
            renderMarkers();
        }
        if (state.steps.length) setFlowError('');
    }

    /* ---------------------------------------------------------------
       Modal tambah langkah (2-tahap: Jabatan Struktural + Pilih Dosen)
       --------------------------------------------------------------- */
    function getUsedStepSets() {
        const usedStruct = {};
        const usedUsers = {};
        state.steps.forEach(function (s) {
            if (s.structural_position_id) {
                usedStruct[String(s.structural_position_id)] = true;
            }
            if (s.approver_user_id) {
                usedUsers[String(s.approver_user_id)] = true;
            }
        });
        return { usedStruct: usedStruct, usedUsers: usedUsers };
    }

    function getUnusedLecturers(usedUsers) {
        return availableLecturers.filter(function (lec) {
            return !usedUsers[String(lec.user_id)];
        });
    }

    function populateDosenSelect(usedUsers) {
        const dosenSelect = $('ssModalDosen');
        if (!dosenSelect) return;
        const unused = getUnusedLecturers(usedUsers);
        dosenSelect.innerHTML = '';

        const placeholder = el('option', null, unused.length ? '-- Pilih Dosen --' : 'Tidak ada dosen yang tersedia');
        placeholder.value = '';
        dosenSelect.appendChild(placeholder);

        unused.forEach(function (lec) {
            const opt = el('option', null, lec.name);
            opt.value = String(lec.id);
            dosenSelect.appendChild(opt);
        });
        dosenSelect.value = '';
    }

    function syncModalSelection() {
        const posSelect = $('ssModalPosition');
        const holder = $('ssModalHolder');
        const dosenField = $('ssModalDosenField');
        const dosenSelect = $('ssModalDosen');
        const confirmBtn = $('ssModalConfirm');
        const val = posSelect ? posSelect.value : '';

        if (val === DOSEN_OPTION_VALUE) {
            if (holder) {
                holder.textContent = '';
                holder.hidden = true;
            }
            if (dosenField) dosenField.hidden = false;
            const sets = getUsedStepSets();
            populateDosenSelect(sets.usedUsers);
            if (confirmBtn) confirmBtn.disabled = !(dosenSelect && dosenSelect.value);
            return;
        }

        if (dosenField) dosenField.hidden = true;
        if (dosenSelect) dosenSelect.value = '';

        const sp = structuralById[val];
        if (sp) {
            if (holder) {
                holder.textContent = sp.holder_name ? 'Pemegang jabatan saat ini: ' + sp.holder_name : '';
                holder.hidden = !sp.holder_name;
            }
            if (confirmBtn) confirmBtn.disabled = !sp.holder_name;
            return;
        }

        if (holder) {
            holder.textContent = '';
            holder.hidden = true;
        }
        if (confirmBtn) confirmBtn.disabled = true;
    }

    function openAddStep() {
        const select = $('ssModalPosition');
        const sets = getUsedStepSets();
        const unusedLecturers = getUnusedLecturers(sets.usedUsers);

        select.innerHTML = '';
        let available = 0;

        structuralPositions.forEach(function (sp) {
            const spId = String(sp.structural_position_id);
            const holderUid = String(sp.holder_user_id || '');
            if (sets.usedStruct[spId] || (holderUid && sets.usedUsers[holderUid])) return;
            const opt = el('option', null, sp.label);
            opt.value = spId;
            select.appendChild(opt);
            available++;
        });

        if (unusedLecturers.length > 0) {
            const dosenOpt = el('option', null, 'Dosen');
            dosenOpt.value = DOSEN_OPTION_VALUE;
            select.appendChild(dosenOpt);
            available++;
        }

        if (!available) {
            const none = el('option', null, 'Tidak ada jabatan atau dosen yang tersedia');
            none.value = '';
            select.appendChild(none);
            select.value = '';
        } else {
            select.value = select.options[0].value;
        }

        syncModalSelection();
        openModal($('ssAddStepModal'));
    }

    $('ssAddStepBtn').addEventListener('click', openAddStep);
    $('ssModalPosition').addEventListener('change', syncModalSelection);
    if ($('ssModalDosen')) {
        $('ssModalDosen').addEventListener('change', function () {
            if ($('ssModalPosition').value === DOSEN_OPTION_VALUE) {
                $('ssModalConfirm').disabled = !this.value;
            }
        });
    }
    $('ssModalConfirm').addEventListener('click', function () {
        const val = $('ssModalPosition').value;
        const action = $('ssModalAction').value;

        if (val === DOSEN_OPTION_VALUE) {
            const lecId = $('ssModalDosen') ? $('ssModalDosen').value : '';
            const lec = lecturerById[lecId];
            if (!lecId || !lec) return;
            state.steps.push(normalizeStep({
                structural_position_id: null,
                lecturer_id: lecId,
                position_id: lecId,
                approver_user_id: String(lec.user_id),
                action: action,
                role_label: 'Dosen',
                holder_name: lec.name,
                unit_name: lec.unit_name || '',
                label: 'Dosen'
            }));
            refresh();
            closeModal($('ssAddStepModal'));
            return;
        }

        const sp = structuralById[val];
        if (!val || !sp) return;
        state.steps.push(normalizeStep({
            structural_position_id: String(sp.structural_position_id),
            lecturer_id: String(sp.position_id),
            position_id: String(sp.position_id),
            approver_user_id: String(sp.holder_user_id),
            action: action,
            role_label: sp.short_role,
            holder_name: sp.holder_name,
            unit_name: sp.unit_name,
            label: sp.label
        }));
        refresh();
        closeModal($('ssAddStepModal'));
    });

    /* ---------------------------------------------------------------
       Jenis dokumen + template (tampilan nama + tag)
       --------------------------------------------------------------- */
    function syncTemplateDisplay() {
        const select = $('ssTemplate');
        const opt = select.options[select.selectedIndex];
        const name = $('ssTemplateName');
        const tag = $('ssTemplateScope');
        name.textContent = opt ? opt.textContent.trim() : 'Pilih template (opsional)';
        name.classList.toggle('is-placeholder', !select.value);
        tag.hidden = !select.value;
        tag.textContent = opt && opt.dataset.version ? opt.dataset.version : 'Template';
        syncTemplateDownload(select.value);
    }

    function isLainnyaDocumentType(typeId) {
        const types = Array.isArray(cfg.documentTypes) ? cfg.documentTypes : [];
        const matched = types.find(function (t) {
            return String(t.id) === String(typeId);
        });
        if (!matched) return false;
        const code = String(matched.code || '').trim().toUpperCase();
        const category = String(matched.category || '').trim().toLowerCase();
        return code === 'SYS-LAINNYA' || category === 'lainnya';
    }

    function rebuildTemplates(typeId, preserve) {
        const select = $('ssTemplate');
        const templateField = $('ssTemplateField');
        const isLainnya = isLainnyaDocumentType(typeId);
        const previous = (!isLainnya && preserve) ? select.value : '';
        const list = isLainnya ? [] : (templatesByType[String(typeId)] || []);
        select.innerHTML = '';
        const empty = el('option', null, 'Pilih template (opsional)');
        empty.value = '';
        select.appendChild(empty);
        list.forEach(function (tpl) {
            const opt = el('option', null, tpl.name);
            opt.value = String(tpl.id);
            opt.dataset.version = 'v' + (tpl.version || 1);
            select.appendChild(opt);
        });
        if (previous) {
            const hasPrevious = Array.prototype.some.call(select.options, function (opt) {
                return opt.value === String(previous);
            });
            if (hasPrevious) {
                select.value = previous;
            }
        }
        if (templateField) {
            templateField.hidden = isLainnya;
        }
        select.disabled = isLainnya;
        if (isLainnya) {
            select.value = '';
        }
        syncTemplateDisplay();
    }

    function syncDocumentTypeDisplay() {
        const select = $('ssDocumentType');
        const opt = select.options[select.selectedIndex];
        const name = $('ssDocumentTypeName');
        name.textContent = opt && select.value ? opt.textContent.trim() : 'Pilih jenis dokumen';
        name.classList.toggle('is-placeholder', !select.value);
    }

    function syncTemplateFieldVisibility(typeId) {
        const field = $('ssTemplateField');
        if (!field) return;
        const isLainnya = isLainnyaDocumentType(typeId);
        field.hidden = isLainnya;
        const select = $('ssTemplate');
        if (select) {
            select.disabled = isLainnya;
            if (isLainnya) select.value = '';
        }
        if (isLainnya) {
            const err = $('ssTemplateError');
            if (err) {
                err.textContent = '';
                err.hidden = true;
            }
            syncTemplateDisplay();
        }
    }

    function applyDocumentType(typeId) {
        selectedType = String(typeId || '');
        syncDocumentTypeDisplay();
        rebuildTemplates(selectedType);
        syncTemplateFieldVisibility(selectedType);
        state.steps = stepsFromList(defaultStepsByType[selectedType] || []);
        $('ssDocumentTypeError').hidden = true;
        $('ssDocumentType').classList.remove('is-invalid');
        refresh();
        setFlowError('');
    }

    $('ssDocumentType').addEventListener('change', function () {
        applyDocumentType(this.value);
    });

    $('ssTemplate').addEventListener('change', function () {
        syncTemplateDisplay();
    });

    /* ---------------------------------------------------------------
       Atas nama dan pencarian pemohon (ke server)
       --------------------------------------------------------------- */
    const combo = $('ssApplicantCombo');
    const appInput = $('ssApplicantInput');
    const appList = $('ssApplicantList');
    let appItems = [];
    let activeIdx = -1;
    let searchTimer = null;
    let searchCtl = null;

    function setPreviewApplicant() {
        let label = '-';
        if (state.subject === 'internal') label = 'Surat internal jurusan';
        else if (state.applicant) label = state.applicant.name;
        $('ssPreviewApplicant').textContent = label;
    }

    function setApplicant(item) {
        state.applicant = item || null;
        $('applicantIdInput').value = item ? item.id : '';
        appInput.value = item ? item.name : '';
        syncMeta(item);
        appInput.classList.remove('is-invalid');
        $('ssApplicantError').hidden = true;
        setPreviewApplicant();
        closeAppList();
    }

    const isSubjectLocked = Boolean(cfg.isSubjectLocked) || ($('ssSubjectCards') && $('ssSubjectCards').dataset.locked === '1');

    function syncMeta(item) {
        const meta = $('ssApplicantMeta');
        meta.textContent = item ? item.meta : '';
        meta.hidden = !item;
        $('ssApplicantClear').hidden = isSubjectLocked || !item;
    }

    function syncTemplateDownload(id) {
        const link = $('ssTemplateDownload');
        link.href = id ? (cfg.templateDownload || '/staff/templates') + '/' + encodeURIComponent(id) + '/download' : '#';
        link.classList.toggle('is-disabled', !id);
        link.setAttribute('aria-disabled', id ? 'false' : 'true');
    }

    function selectSubject(type) {
        if (isSubjectLocked) return;
        state.subject = type;
        $('subjectTypeInput').value = type;
        document.querySelectorAll('#ssSubjectCards .ss-radio-card').forEach(function (card) {
            const on = card.dataset.subject === type;
            card.classList.toggle('is-checked', on);
            card.querySelector('input').checked = on;
        });
        $('ssApplicantField').hidden = type === 'internal';
        $('ssApplicantError').hidden = true;
        appInput.classList.remove('is-invalid');
        if (type === 'internal') {
            setApplicant(null);
            return;
        }
        $('ssApplicantLabel').innerHTML = (type === 'dosen' ? 'Dosen' : 'Pemohon') + ' <span class="ss-required">*</span>';
        appInput.placeholder = type === 'dosen' ? 'Cari nama atau NIP/NIDN dosen...' : 'Cari nama atau NIM mahasiswa...';
        setApplicant(null);
    }

    document.querySelectorAll('#ssSubjectCards .ss-radio-card').forEach(function (card) {
        card.addEventListener('click', function (e) {
            e.preventDefault();
            if (isSubjectLocked) return;
            selectSubject(card.dataset.subject);
        });
        card.querySelector('input').addEventListener('change', function () {
            if (isSubjectLocked) return;
            selectSubject(card.dataset.subject);
        });
    });

    function openAppList() {
        appList.hidden = false;
        combo.classList.add('is-open');
        appInput.setAttribute('aria-expanded', 'true');
    }

    function closeAppList() {
        appList.hidden = true;
        combo.classList.remove('is-open');
        appInput.setAttribute('aria-expanded', 'false');
        activeIdx = -1;
    }

    function renderAppList(items, message) {
        appList.innerHTML = '';
        appItems = [];
        if (message || !items.length) {
            appList.appendChild(el('li', 'ss-combo-empty', message || 'Tidak ada hasil yang cocok.'));
            return;
        }
        items.forEach(function (item) {
            const li = el('li', 'ss-combo-item' + (state.applicant && state.applicant.id === item.id ? ' is-selected' : ''));
            li.setAttribute('role', 'option');
            li.appendChild(el('div', 'ss-combo-name', item.name));
            li.appendChild(el('div', 'ss-combo-meta', item.meta));
            li.addEventListener('mousedown', function (e) { e.preventDefault(); setApplicant(item); });
            appList.appendChild(li);
            appItems.push({ li: li, item: item });
        });
    }

    function searchApplicants(query) {
        if (searchCtl) searchCtl.abort();
        searchCtl = window.AbortController ? new AbortController() : null;
        renderAppList([], 'Mencari...');
        openAppList();
        const url = cfg.applicants + '?type=' + encodeURIComponent(state.subject) + '&q=' + encodeURIComponent(query || '');
        fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', signal: searchCtl ? searchCtl.signal : undefined })
            .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
            .then(function (data) { renderAppList(data.items || []); })
            .catch(function (err) {
                if (err && err.name === 'AbortError') return;
                renderAppList([], 'Gagal memuat daftar. Coba lagi.');
            });
    }

    function setActiveApp(i) {
        appItems.forEach(function (x) { x.li.classList.remove('is-active'); });
        if (!appItems.length) { activeIdx = -1; return; }
        activeIdx = (i + appItems.length) % appItems.length;
        appItems[activeIdx].li.classList.add('is-active');
        appItems[activeIdx].li.scrollIntoView({ block: 'nearest' });
    }

    appInput.addEventListener('focus', function () { if (isSubjectLocked) return; if (appList.hidden) searchApplicants(state.applicant ? '' : appInput.value); });
    appInput.addEventListener('click', function () { if (isSubjectLocked) return; if (appList.hidden) searchApplicants(state.applicant ? '' : appInput.value); });
    appInput.addEventListener('input', function () {
        if (isSubjectLocked) return;
        state.applicant = null;
        $('applicantIdInput').value = '';
        syncMeta(null);
        $('ssApplicantError').hidden = true;
        appInput.classList.remove('is-invalid');
        setPreviewApplicant();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () { searchApplicants(appInput.value); }, 250);
    });
    appInput.addEventListener('keydown', function (e) {
        if (isSubjectLocked) return;
        if (e.key === 'ArrowDown') { e.preventDefault(); setActiveApp(activeIdx + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); setActiveApp(activeIdx - 1); }
        else if (e.key === 'Enter') {
            if (!appList.hidden && appItems[activeIdx]) { e.preventDefault(); setApplicant(appItems[activeIdx].item); }
            else if (!appList.hidden) { e.preventDefault(); }
        } else if (e.key === 'Escape') { closeAppList(); }
    });
    appInput.addEventListener('blur', function () {
        if (isSubjectLocked) return;
        setTimeout(function () {
            closeAppList();
            appInput.value = state.applicant ? state.applicant.name : '';
        }, 120);
    });
    $('ssApplicantClear').addEventListener('mousedown', function (e) {
        e.preventDefault();
        if (isSubjectLocked) return;
        setApplicant(null);
        appInput.focus();
    });
    $('ssApplicantToggle').addEventListener('mousedown', function (e) {
        e.preventDefault();
        if (isSubjectLocked) return;
        if (appList.hidden) { appInput.focus(); searchApplicants(''); } else { closeAppList(); }
    });

    /* ---------------------------------------------------------------
       Unggah berkas
       --------------------------------------------------------------- */
    const dropzone = $('ssDropzone');

    function formatSize(bytes) {
        if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
    }

    function setFileError(message) {
        const box = $('ssFileError');
        box.textContent = message || '';
        box.hidden = !message;
        dropzone.classList.toggle('is-invalid', !!message);
    }

    function showFile(file) {
        $('ssFileName').textContent = file.name;
        $('ssFileSize').textContent = formatSize(file.size);
        const badge = $('ssFileBadge');
        if (badge) badge.textContent = 'Berkas sesuai';
        $('ssFileCard').hidden = false;
        dropzone.hidden = true;
        setFileError('');
        scanUploadedPdf(file);
    }

    function clearFile() {
        fileInput.value = '';
        const prefilled = $('ssPrefilledFilePath');
        if (prefilled) prefilled.value = '';
        markerScanState = { status: 'idle', found: [], missing: [], error: '' };
        $('ssFileCard').hidden = true;
        dropzone.hidden = false;
        renderMarkers();
    }

    function acceptFile(file) {
        if (!file) return false;
        const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
        if (!isPdf) { clearFile(); setFileError('Berkas harus berformat PDF.'); return false; }
        if (file.size > MAX_BYTES) { clearFile(); setFileError('Ukuran berkas melebihi ' + (cfg.maxFileMb || 10) + ' MB.'); return false; }
        showFile(file);
        return true;
    }

    dropzone.addEventListener('click', function () { fileInput.click(); });
    dropzone.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); }
    });
    ['dragenter', 'dragover'].forEach(function (name) {
        dropzone.addEventListener(name, function (e) { e.preventDefault(); dropzone.classList.add('is-dragover'); });
    });
    ['dragleave', 'drop'].forEach(function (name) {
        dropzone.addEventListener(name, function (e) { e.preventDefault(); dropzone.classList.remove('is-dragover'); });
    });
    dropzone.addEventListener('drop', function (e) {
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!file) return;
        try {
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
        } catch (err) { /* browser lama: pengguna memakai tombol pilih berkas */ }
        acceptFile(file);
    });
    fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files[0]) acceptFile(fileInput.files[0]);
    });
    $('ssFileRemove').addEventListener('click', clearFile);
    $('ssFileReplace').addEventListener('click', function () { fileInput.click(); });

    /* ---------------------------------------------------------------
       Kirim: validasi → konfirmasi → submit
       --------------------------------------------------------------- */

    function validate() {
        let ok = true;
        let first = null;
        function fail(node) { ok = false; if (!first) first = node; }

        const typeSelect = $('ssDocumentType');
        if (!typeSelect.value) {
            typeSelect.classList.add('is-invalid');
            $('ssDocumentTypeError').textContent = 'Jenis dokumen wajib dipilih.';
            $('ssDocumentTypeError').hidden = false;
            fail(typeSelect);
        }

        const title = $('ssTitle');
        if (!title.value.trim()) {
            title.classList.add('is-invalid');
            $('ssTitleError').textContent = 'Perihal wajib diisi.';
            $('ssTitleError').hidden = false;
            fail(title);
        }

        if (state.subject !== 'internal' && !state.applicant) {
            appInput.classList.add('is-invalid');
            $('ssApplicantError').textContent = 'Pemohon wajib dipilih.';
            $('ssApplicantError').hidden = false;
            fail(appInput);
        }

        let problem = stepProblem();
        const missing = missingHolders();
        if (!problem && missing.length) problem = 'Jabatan ' + positionById[missing[0].position_id].label + ' belum memiliki pemegang.';
        if (problem) { setFlowError(problem); fail($('ssAddStepBtn')); }

        const prefilledInput = $('ssPrefilledFilePath');
        const hasPrefilled = prefilledInput && prefilledInput.value.trim() !== '';
        const hasUploadedFile = Boolean(fileInput.files && fileInput.files[0]);
        if (!hasUploadedFile && !hasPrefilled) {
            setFileError('Harap unggah dokumen terlebih dahulu.');
            fail(dropzone);
        } else if (hasUploadedFile && requiresSteps()) {
            if (markerScanState.status === 'pending') {
                setFileError('Pemindaian penanda sistem pada PDF masih berjalan. Harap tunggu hingga selesai.');
                fail(dropzone);
            } else if (markerScanState.status !== 'done') {
                setFileError(markerScanState.error || 'Penanda sistem pada PDF belum lolos verifikasi.');
                fail(dropzone);
            }
        }

        const decInput = $('ssDeclaration');
        const decBox = $('ssDeclarationBox') || (decInput ? decInput.closest('.ss-check') : null);
        const decError = $('ssDeclarationError');

        if (!decInput.checked) {
            decError.textContent = 'Anda harus mencentang pernyataan ini sebelum mengajukan dokumen.';
            decError.hidden = false;
            if (decBox) {
                decBox.classList.add('has-error');
                decBox.classList.add('is-invalid');
            }
            fail(decBox || decInput);
        } else {
            decError.hidden = true;
            if (decBox) {
                decBox.classList.remove('has-error');
                decBox.classList.remove('is-invalid');
            }
        }

        if (first && first.scrollIntoView) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return ok;
    }

    $('ssTitle').addEventListener('input', function () {
        if (this.value.trim()) { this.classList.remove('is-invalid'); $('ssTitleError').hidden = true; }
    });
    $('ssDeclaration').addEventListener('change', function () {
        if (this.checked) {
            const err = $('ssDeclarationError');
            if (err) err.hidden = true;
            const box = $('ssDeclarationBox') || this.closest('.ss-check');
            if (box) {
                box.classList.remove('has-error');
                box.classList.remove('is-invalid');
            }
        }
    });

    function openConfirm() {
        const flow = $('ssConfirmFlow');
        flow.innerHTML = '';

        function pill(text, small) {
            const p = el('div', 'ss-pill');
            p.innerHTML = ICON.user;
            p.appendChild(el('span', null, text));
            if (small) p.appendChild(el('small', null, small));
            return p;
        }
        function arrow() {
            const a = el('div', 'ss-pill-arrow');
            a.innerHTML = ICON.arrow;
            return a;
        }

        flow.appendChild(pill('Staff TU (Anda)'));
        state.steps.forEach(function (s) {
            const meta = resolveStepMeta(s);
            flow.appendChild(arrow());
            flow.appendChild(pill(meta.confirmLabel, ACTION_LABEL[s.action]));
        });

        $('ssConfirmTitleText').textContent = $('ssTitle').value.trim() || '-';
        $('ssConfirmApplicant').textContent = $('ssPreviewApplicant').textContent || '-';
        openModal($('ssConfirmModal'));
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (validate()) openConfirm();
    });

    $('ssConfirmSubmit').addEventListener('click', function () {
        this.disabled = true;
        $('ssSubmitBtn').disabled = true;
        form.submit();
    });

    /* ---------------------------------------------------------------
       Awal
       --------------------------------------------------------------- */
    setPreviewApplicant();
    syncDocumentTypeDisplay();
    rebuildTemplates(selectedType, true);
    syncTemplateFieldVisibility(selectedType);
    refresh();
})();
