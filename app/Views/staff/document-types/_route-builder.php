<?php
/**
 * Shared Route Builder & Student Preview partial for Document Type create/edit.
 *
 * Expected variables:
 * - array $initialRouteSteps (each item: ['role_type' => ..., 'role_label' => ..., 'action_type' => ...])
 * - string $initialReviewScope ('prodi' | 'jurusan' | 'none' | 'dosen')
 * - string $formId ('form-create-doctype' | 'form-edit-doctype')
 */
$initialRouteSteps = $initialRouteSteps ?? [];
$initialReviewScope = $initialReviewScope ?? 'prodi';
$formId = $formId ?? 'form-create-doctype';

$structuralRoles = !empty($structuralRoles) && is_array($structuralRoles)
    ? array_values($structuralRoles)
    : ['Kaprodi', 'Kajur', 'Sekretaris Jurusan'];
$hasDosenRole = false;
foreach ($structuralRoles as $roleOpt) {
    if (strcasecmp(trim((string) $roleOpt), 'Dosen') === 0) {
        $hasDosenRole = true;
        break;
    }
}
if (!$hasDosenRole) {
    $structuralRoles[] = 'Dosen';
}
$examinerStepLabel = $initialReviewScope === 'jurusan' ? 'Admin Jurusan' : ($initialReviewScope === 'none' ? 'Tanpa Pemeriksaan TU' : 'Admin Prodi');

$nonTuSteps = [];
$initialSignCount = 0;
$usedInitialMarkers = [];
foreach ($initialRouteSteps as $step) {
    $roleType = (string) ($step['role_type'] ?? '');
    $roleLabel = trim((string) ($step['role_label'] ?? ''));
    if ($roleType === 'staff_tu' || in_array($roleLabel, ['Admin Prodi', 'Admin Jurusan', 'Staff TU'], true)) {
        if ($roleLabel !== '') {
            $examinerStepLabel = $roleLabel;
        }
        continue;
    }
    if ($roleLabel === '') {
        continue;
    }
    $actionType = strtolower(trim((string) ($step['action_type'] ?? '')));
    if ($actionType !== 'verify' && $actionType !== 'sign') {
        $actionType = $roleLabel === 'Kaprodi' ? 'verify' : 'sign';
    }
    $explicitMarker = strtolower(trim((string) ($step['signature_marker'] ?? '')));
    if ($actionType === 'sign') {
        $initialSignCount++;
        if ($explicitMarker !== '' && preg_match('/^\{\{ttd_[1-9]\d*\}\}$/', $explicitMarker) === 1 && !isset($usedInitialMarkers[$explicitMarker])) {
            $usedInitialMarkers[$explicitMarker] = true;
        } else {
            $explicitMarker = '';
        }
    } else {
        $explicitMarker = '';
    }
    $nonTuSteps[] = [
        'role_label'       => $roleLabel,
        'action_type'      => $actionType,
        'signature_marker' => $explicitMarker,
    ];
}
$nextInitialSlot = 1;
foreach ($nonTuSteps as &$stepItem) {
    if ($stepItem['action_type'] === 'sign' && $stepItem['signature_marker'] === '') {
        while (isset($usedInitialMarkers['{{ttd_' . $nextInitialSlot . '}}'])) {
            $nextInitialSlot++;
        }
        $stepItem['signature_marker'] = '{{ttd_' . $nextInitialSlot . '}}';
        $usedInitialMarkers[$stepItem['signature_marker']] = true;
        $nextInitialSlot++;
    }
}
unset($stepItem);
$initialSlotOptions = [];
for ($slotIdx = 1; $slotIdx <= max(1, $initialSignCount); $slotIdx++) {
    $initialSlotOptions[] = '{{ttd_' . $slotIdx . '}}';
}
foreach ($nonTuSteps as $stepItem) {
    if ($stepItem['signature_marker'] !== '' && !in_array($stepItem['signature_marker'], $initialSlotOptions, true)) {
        $initialSlotOptions[] = $stepItem['signature_marker'];
    }
}
?>
<!-- Card 1: Alur default -->
<div class="form-section-card">
    <h2 class="form-section-title" style="font-size: 22px; color: #1E293B;">Alur default</h2>

    <!-- Locked state when Langsung ke dosen is selected -->
    <div id="direct-lecturer-locked-box" style="display: <?= $initialReviewScope === 'dosen' ? 'block' : 'none' ?>; margin-bottom: 16px;">
        <div class="route-step-card" style="background: #F1F5F9; border: 1px solid #CBD5E1; padding: 13px 25px;">
            <div class="route-step-left" style="flex-wrap: wrap; gap: 8px;">
                <span class="route-step-badge-num">1</span>
                <span class="route-pill-item">Dosen Tujuan (dipilih mahasiswa)</span>
                <span class="route-pill-item" style="font-weight: 500;">Tanda Tangan</span>
                <span class="route-pill-item" style="font-family: 'IBM Plex Mono', monospace; font-size: 12px; color: #0C7D9E; background: #E6F4F8; border-color: #BAE6FD;"><code>{{ttd}}</code></span>
                <svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="1.5" y="6.5" width="9" height="7.5" rx="1.2" stroke="#64748B" stroke-width="1.3"/>
                    <path d="M3.5 6.5V4.5C3.5 3.12 4.62 2 6 2C7.38 2 8.5 3.12 8.5 4.5V6.5" stroke="#64748B" stroke-width="1.3"/>
                </svg>
            </div>
        </div>
    </div>

    <div id="route-steps-list" style="margin-bottom: 16px; display: <?= $initialReviewScope === 'dosen' ? 'none' : 'block' ?>;">
        <!-- Step 1: Pemeriksaan Staff TU (Locked) -->
        <div class="route-step-card" id="step-card-1" style="background: #F1F5F9; border: 1px solid #CBD5E1; padding: 13px 25px;">
            <input type="hidden" name="workflow_steps[]" value="<?= e($examinerStepLabel) ?>" class="step-role-input" id="step-1-role-input">
            <input type="hidden" name="workflow_actions[]" value="verify" class="step-action-input">
            <input type="hidden" name="workflow_markers[]" value="" class="step-marker-hidden">
            <div class="route-step-left">
                <svg width="8" height="14" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="2" cy="2.5" r="1.2" fill="#64748B"/>
                    <circle cx="6" cy="2.5" r="1.2" fill="#64748B"/>
                    <circle cx="2" cy="7" r="1.2" fill="#64748B"/>
                    <circle cx="6" cy="7" r="1.2" fill="#64748B"/>
                    <circle cx="2" cy="11.5" r="1.2" fill="#64748B"/>
                    <circle cx="6" cy="11.5" r="1.2" fill="#64748B"/>
                </svg>
                <span class="route-step-badge-num">1</span>
                <span class="route-pill-item">Periksa</span>
                <span class="route-pill-item" id="step-1-examiner-label"><?= e($examinerStepLabel) ?></span>
                <svg width="12" height="16" viewBox="0 0 12 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="1.5" y="6.5" width="9" height="7.5" rx="1.2" stroke="#64748B" stroke-width="1.3"/>
                    <path d="M3.5 6.5V4.5C3.5 3.12 4.62 2 6 2C7.38 2 8.5 3.12 8.5 4.5V6.5" stroke="#64748B" stroke-width="1.3"/>
                </svg>
            </div>
            <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
        </div>

        <?php foreach ($nonTuSteps as $idx => $step): ?>
            <?php
            $stepNum = $idx + 2;
            $isSign = $step['action_type'] === 'sign';
            $cardStyle = $isSign
                ? 'background: #FFFFFF; border: 1px solid #FFCC00; border-left: 4px solid #FFCC00; border-radius: 12px; padding: 13px 17px 13px 20px;'
                : 'background: #FFFFFF; border: 1px solid #DDE3EC; border-radius: 12px; padding: 13px 17px;';
            ?>
            <div class="route-step-connector">
                <div class="route-step-connector-line"></div>
            </div>
            <div class="route-step-card dynamic-route-step" style="<?= $cardStyle ?>">
                <div class="route-step-left" style="flex-wrap: wrap; gap: 8px;">
                    <span class="route-step-badge-num"><?= $stepNum ?></span>
                    <select name="workflow_steps[]" class="step-role-input route-pill-select" onchange="onRouteStepChange()" style="border: 1px solid #CBD5E1; border-radius: 6px; padding: 4px 10px; font-size: 13px; font-weight: 600; color: #1E293B; background: #F8FAFC;">
                        <?php foreach ($structuralRoles as $roleOption): ?>
                            <option value="<?= e($roleOption) ?>" <?= $step['role_label'] === $roleOption ? 'selected' : '' ?>><?= e($roleOption) ?></option>
                        <?php endforeach; ?>
                        <?php if (!in_array($step['role_label'], $structuralRoles, true)): ?>
                            <option value="<?= e($step['role_label']) ?>" selected><?= e($step['role_label']) ?></option>
                        <?php endif; ?>
                    </select>
                    <select name="workflow_actions[]" class="step-action-input route-pill-select" onchange="onRouteStepChange()" style="border: 1px solid #CBD5E1; border-radius: 6px; padding: 4px 10px; font-size: 13px; font-weight: 500; color: #0C7D9E; background: #F8FAFC;">
                        <option value="verify" <?= $step['action_type'] === 'verify' ? 'selected' : '' ?>>Verifikasi (ACC)</option>
                        <option value="sign" <?= $step['action_type'] === 'sign' ? 'selected' : '' ?>>Tanda Tangan</option>
                    </select>
                    <select name="workflow_markers[]" class="step-marker-select route-pill-select" data-prev-value="<?= e($step['signature_marker']) ?>" onchange="onSlotMarkerChange(this)" style="<?= $isSign ? '' : 'display: none;' ?> border: 1px solid #BAE6FD; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; font-family: 'IBM Plex Mono', monospace; color: #0C7D9E; background: #F0F9FC;" <?= $isSign ? '' : 'disabled' ?> title="Slot Penanda Tanda Tangan">
                        <?php foreach ($initialSlotOptions as $slotOpt): ?>
                            <option value="<?= e($slotOpt) ?>" <?= $step['signature_marker'] === $slotOpt ? 'selected' : '' ?>><?= e($slotOpt) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="workflow_markers[]" value="" class="step-marker-hidden" <?= $isSign ? 'disabled' : '' ?>>
                </div>
                <div style="display: flex; align-items: center; gap: 6px; padding-left: 4px;">
                    <button type="button" onclick="removeRouteStep(this)" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;" title="Hapus langkah">
                        <svg width="11" height="12" viewBox="0 0 11 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1.5 3H9.5M3.8 3V2C3.8 1.45 4.25 1 4.8 1H6.2C6.75 1 7.2 1.45 7.2 2V3M2.6 3V9.5C2.6 10.05 3.05 10.5 3.6 10.5H7.4C7.95 10.5 8.4 10.05 8.4 9.5V3" stroke="#EF4444" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
                <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
            </div>
        <?php endforeach; ?>
    </div>

    <button type="button" id="btn-add-route-step" class="btn-route-add-step" onclick="addRouteStep()" style="display: <?= $initialReviewScope === 'dosen' ? 'none' : 'inline-flex' ?>;">
        <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M5.5 1V10M1 5.5H10" stroke="#0C7D9E" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <span>Tambah Langkah</span>
    </button>

    <div class="route-warning-banner" id="route-warning-box" style="display: none;">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M8 2L14.5 13.5H1.5L8 2Z" fill="#D97706"/>
            <path d="M8 6.5V9.2M8 11.2H8.007" stroke="white" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
        <span id="route-warning-text">Alur belum memiliki penandatangan.</span>
    </div>

    <!-- Banner Alur Valid -->
    <div id="route-valid-banner" style="background: #DCFCE7; border: 1px solid #86EFAC; border-radius: 8px; padding: 11px 15px; display: none; align-items: center; gap: 10px; font-size: 13px; font-weight: 400; color: #1E293B; margin-top: 16px;">
        <svg width="15" height="15" viewBox="0 0 15 15" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="7.5" cy="7.5" r="6.5" fill="#16A34A"/>
            <path d="M4.8 7.5L6.6 9.3L10.2 5.7" stroke="white" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <span id="route-valid-text">Alur valid.</span>
    </div>

    <!-- Figma Frame #257:1820 — Banner Peringatan Penanda Tidak Cocok -->
    <div class="route-mismatch-banner" id="route-mismatch-box" style="display: none;">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
            <path d="M9 2L16.5 15H1.5L9 2Z" fill="#F59E0B"/>
            <path d="M9 7V10M9 12.5H9.008" stroke="white" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
        <div>
            <strong>Penanda tidak cocok:</strong> <code>{{ttd_1}}</code> tidak sesuai dengan langkah Tanda Tangan pada alur.
        </div>
    </div>

    <!-- Figma Frame #257:1924 — Banner Status Alur Tidak Valid -->
    <div class="route-invalid-banner" id="route-invalid-banner" style="display: none;">
        <span class="badge-route-error">Error</span>
        <span>Alur tidak valid: jabatan ganda.</span>
    </div>
</div>

<!-- Card 2: Pratinjau untuk mahasiswa -->
<div class="form-section-card" style="margin-bottom: 0;">
    <h2 class="form-section-title" style="color: #064559; padding-bottom: 8px; border-bottom: 1px solid #DDE3EC;">Pratinjau untuk mahasiswa</h2>
    <div class="preview-timeline-container" id="preview-timeline-container"></div>
</div>

<script>
const STRUCTURAL_ROLES = <?= json_encode(array_values($structuralRoles), JSON_UNESCAPED_UNICODE) ?>;

function handleFlowChoiceChange(choice) {
    const scopeInput = document.getElementById('input-review-scope');
    if (scopeInput) {
        if (choice === 'dosen') {
            scopeInput.value = 'dosen';
        } else if (scopeInput.value === 'dosen') {
            scopeInput.value = 'prodi';
        }
    }
    syncReviewScope();
}

function getSelectedReviewScope() {
    const checked = document.querySelector('input[name="review_scope"]:checked');
    if (checked) return checked.value;
    const select = document.getElementById('input-review-scope') || document.querySelector('select[name="review_scope"]');
    return select ? select.value : 'prodi';
}

function syncReviewScope() {
    const scope = getSelectedReviewScope();
    const isDirectDosen = scope === 'dosen';
    const unitSelect = document.getElementById('input-academic-unit');
    const tuScopeWrapper = document.getElementById('tu-scope-wrapper');
    const cardTu = document.getElementById('card-option-tu');
    const cardDosen = document.getElementById('card-option-dosen');
    const radioTu = document.getElementById('flow-choice-tu');
    const radioDosen = document.getElementById('flow-choice-dosen');
    const examinerWrapper = document.getElementById('examiner-field-wrapper') || document.getElementById('examiner-input-wrapper');
    const examinerDisplay = document.getElementById('examiner-display') || document.getElementById('examiner-display-input');

    if (cardTu && cardDosen && radioTu && radioDosen) {
        if (isDirectDosen) {
            cardTu.classList.remove('active');
            cardDosen.classList.add('active');
            radioDosen.checked = true;
            if (tuScopeWrapper) tuScopeWrapper.style.display = 'none';
        } else {
            cardDosen.classList.remove('active');
            cardTu.classList.add('active');
            radioTu.checked = true;
            if (tuScopeWrapper) tuScopeWrapper.style.display = '';
        }
    }

    if (unitSelect) {
        const requiredUnitType = scope === 'jurusan' ? 'jurusan' : null;
        let selectedOption = unitSelect.options[unitSelect.selectedIndex];
        for (const option of unitSelect.options) {
            option.disabled = requiredUnitType !== null && option.dataset.type !== requiredUnitType;
        }
        if (requiredUnitType !== null && (!selectedOption || selectedOption.disabled)) {
            const firstAllowed = Array.from(unitSelect.options).find(option => !option.disabled);
            if (firstAllowed) {
                unitSelect.value = firstAllowed.value;
            }
        }
    }

    if (examinerWrapper) {
        examinerWrapper.style.display = isDirectDosen ? 'none' : 'flex';
    }
    if (examinerDisplay) {
        examinerDisplay.value = scope === 'none'
            ? '-'
            : (scope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi sesuai Prodi mahasiswa');
    }

    const step1Label = document.getElementById('step-1-examiner-label');
    const step1Input = document.getElementById('step-1-role-input');
    const labelText = scope === 'none'
        ? 'Tanpa Pemeriksaan TU'
        : (scope === 'jurusan' ? 'Admin Jurusan' : 'Admin Prodi');
    if (step1Label) {
        step1Label.textContent = labelText;
    }
    if (step1Input) {
        step1Input.value = labelText;
    }

    const lockedBox = document.getElementById('direct-lecturer-locked-box');
    const stepsList = document.getElementById('route-steps-list');
    const addBtn = document.getElementById('btn-add-route-step');

    if (lockedBox) lockedBox.style.display = isDirectDosen ? 'block' : 'none';
    if (stepsList) stepsList.style.display = isDirectDosen ? 'none' : 'block';
    if (addBtn) addBtn.style.display = isDirectDosen ? 'none' : 'inline-flex';

    // Disable inputs inside #route-steps-list when direct_lecturer so they are not submitted
    if (stepsList) {
        stepsList.querySelectorAll('input, select').forEach(el => {
            el.disabled = isDirectDosen;
        });
    }

    if (!isDirectDosen) {
        syncSignatureSlotSelectors();
    }
    validateWorkflow();
    renderPreviewTimeline();
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function addRouteStep(defaultRole, defaultAction) {
    const list = document.getElementById('route-steps-list');
    if (!list) return;

    const existingRoles = Array.from(list.querySelectorAll('.step-role-input')).map(el => el.value.trim());
    let chosenRole = defaultRole;
    if (!chosenRole) {
        chosenRole = STRUCTURAL_ROLES.find(r => r.toLowerCase() === 'dosen' || !existingRoles.includes(r)) || 'Dosen';
    }
    const chosenAction = defaultAction || (chosenRole === 'Kaprodi' ? 'verify' : 'sign');

    const connDiv = document.createElement('div');
    connDiv.className = 'route-step-connector';
    connDiv.innerHTML = '<div class="route-step-connector-line"></div>';
    list.appendChild(connDiv);

    const stepDiv = document.createElement('div');
    stepDiv.className = 'route-step-card dynamic-route-step';
    const isSign = chosenAction === 'sign';
    stepDiv.style.background = '#FFFFFF';
    stepDiv.style.border = isSign ? '1px solid #FFCC00' : '1px solid #DDE3EC';
    if (isSign) stepDiv.style.borderLeft = '4px solid #FFCC00';
    stepDiv.style.borderRadius = '12px';
    stepDiv.style.padding = isSign ? '13px 17px 13px 20px' : '13px 17px';

    const roleOptionsHtml = STRUCTURAL_ROLES.map(r =>
        `<option value="${r}" ${r === chosenRole ? 'selected' : ''}>${r}</option>`
    ).join('');

    stepDiv.innerHTML = `
        <div class="route-step-left" style="flex-wrap: wrap; gap: 8px;">
            <span class="route-step-badge-num"></span>
            <select name="workflow_steps[]" class="step-role-input route-pill-select" onchange="onRouteStepChange()" style="border: 1px solid #CBD5E1; border-radius: 6px; padding: 4px 10px; font-size: 13px; font-weight: 600; color: #1E293B; background: #F8FAFC;">
                ${roleOptionsHtml}
            </select>
            <select name="workflow_actions[]" class="step-action-input route-pill-select" onchange="onRouteStepChange()" style="border: 1px solid #CBD5E1; border-radius: 6px; padding: 4px 10px; font-size: 13px; font-weight: 500; color: #0C7D9E; background: #F8FAFC;">
                <option value="verify" ${chosenAction === 'verify' ? 'selected' : ''}>Verifikasi (ACC)</option>
                <option value="sign" ${chosenAction === 'sign' ? 'selected' : ''}>Tanda Tangan</option>
            </select>
            <select name="workflow_markers[]" class="step-marker-select route-pill-select" onchange="onSlotMarkerChange(this)" style="${isSign ? '' : 'display: none;'} border: 1px solid #BAE6FD; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; font-family: 'IBM Plex Mono', monospace; color: #0C7D9E; background: #F0F9FC;" ${isSign ? '' : 'disabled'} title="Slot Penanda Tanda Tangan"></select>
            <input type="hidden" name="workflow_markers[]" value="" class="step-marker-hidden" ${isSign ? 'disabled' : ''}>
        </div>
        <div style="display: flex; align-items: center; gap: 6px; padding-left: 4px;">
            <button type="button" onclick="removeRouteStep(this)" style="width: 28px; height: 28px; background: #FFFFFF; border: 1px solid #CBD5E1; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;" title="Hapus langkah">
                <svg width="11" height="12" viewBox="0 0 11 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M1.5 3H9.5M3.8 3V2C3.8 1.45 4.25 1 4.8 1H6.2C6.75 1 7.2 1.45 7.2 2V3M2.6 3V9.5C2.6 10.05 3.05 10.5 3.6 10.5H7.4C7.95 10.5 8.4 10.05 8.4 9.5V3" stroke="#EF4444" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
        <div class="route-step-error-msg" style="display: none;">Jabatan sudah ada di alur ini.</div>
    `;
    list.appendChild(stepDiv);

    resequenceStepNumbers();
    onRouteStepChange();
}

function removeRouteStep(btn) {
    const card = btn.closest('.route-step-card');
    if (!card) return;
    const prev = card.previousElementSibling;
    if (prev && prev.classList.contains('route-step-connector')) {
        prev.remove();
    }
    card.remove();
    resequenceStepNumbers();
    onRouteStepChange();
}

function resequenceStepNumbers() {
    const cards = document.querySelectorAll('#route-steps-list .route-step-card');
    cards.forEach((card, idx) => {
        const badge = card.querySelector('.route-step-badge-num');
        if (badge) badge.textContent = String(idx + 1);
    });
}

function syncSignatureSlotSelectors(changedSelect) {
    const scope = getSelectedReviewScope();
    if (scope === 'dosen') {
        return;
    }

    const dynamicCards = Array.from(document.querySelectorAll('#route-steps-list .dynamic-route-step'));
    const signSelects = [];

    dynamicCards.forEach(card => {
        const actionEl = card.querySelector('.step-action-input');
        const markerSel = card.querySelector('.step-marker-select');
        const markerHidden = card.querySelector('.step-marker-hidden');
        const isSign = actionEl && actionEl.value === 'sign';

        if (isSign) {
            if (markerSel) {
                markerSel.style.display = '';
                markerSel.disabled = false;
                signSelects.push(markerSel);
            }
            if (markerHidden) {
                markerHidden.disabled = true;
            }
        } else {
            if (markerSel) {
                markerSel.style.display = 'none';
                markerSel.disabled = true;
                markerSel.dataset.prevValue = '';
            }
            if (markerHidden) {
                markerHidden.disabled = false;
                markerHidden.value = '';
            }
        }
    });

    const totalSigners = signSelects.length;
    const validSlots = [];
    for (let i = 1; i <= totalSigners; i++) {
        validSlots.push(`{{ttd_${i}}}`);
    }

    // Jika user menukar slot secara manual pada salah satu langkah, tukar otomatis dengan pemegang slot sebelumnya
    if (changedSelect && validSlots.includes(changedSelect.value)) {
        const newVal = changedSelect.value;
        const oldVal = changedSelect.dataset.prevValue || '';
        if (oldVal && oldVal !== newVal && validSlots.includes(oldVal)) {
            const partner = signSelects.find(sel => sel !== changedSelect && sel.value === newVal);
            if (partner) {
                partner.value = oldVal;
                partner.dataset.prevValue = oldVal;
            }
        }
    }

    const assigned = new Set();
    const pendingSelects = [];
    signSelects.forEach(sel => {
        const current = (sel.value || sel.dataset.prevValue || '').trim().toLowerCase();
        if (validSlots.includes(current) && !assigned.has(current)) {
            assigned.add(current);
            sel.dataset.targetSlot = current;
        } else {
            pendingSelects.push(sel);
        }
    });

    const remainingSlots = validSlots.filter(slot => !assigned.has(slot));
    pendingSelects.forEach((sel, idx) => {
        sel.dataset.targetSlot = remainingSlots[idx] || validSlots[0] || '';
    });

    signSelects.forEach(sel => {
        const target = sel.dataset.targetSlot || '';
        sel.innerHTML = validSlots.map(slot =>
            `<option value="${slot}" ${slot === target ? 'selected' : ''}>${slot}</option>`
        ).join('');
        sel.value = target;
        sel.dataset.prevValue = target;
    });
}

function onSlotMarkerChange(selectEl) {
    syncSignatureSlotSelectors(selectEl);
    validateWorkflow();
    renderPreviewTimeline();
}

function onRouteStepChange() {
    document.querySelectorAll('#route-steps-list .dynamic-route-step').forEach(card => {
        const actionSel = card.querySelector('.step-action-input');
        const isSign = actionSel && actionSel.value === 'sign';
        card.style.border = isSign ? '1px solid #FFCC00' : '1px solid #DDE3EC';
        card.style.borderLeft = isSign ? '4px solid #FFCC00' : '1px solid #DDE3EC';
        card.style.padding = isSign ? '13px 17px 13px 20px' : '13px 17px';
    });
    syncSignatureSlotSelectors();
    validateWorkflow();
    renderPreviewTimeline();
}

function checkDuplicateRoles() {
    const scope = getSelectedReviewScope();
    if (scope === 'dosen') {
        const invalidBanner = document.getElementById('route-invalid-banner');
        if (invalidBanner) invalidBanner.style.display = 'none';
        return false;
    }

    const stepInputs = document.querySelectorAll('#route-steps-list .step-role-input');
    const roleCounts = {};

    stepInputs.forEach(input => {
        const role = input.value.trim().toLowerCase();
        if (role !== '' && role !== 'dosen') {
            roleCounts[role] = (roleCounts[role] || 0) + 1;
        }
    });

    let hasDuplicate = false;
    stepInputs.forEach(input => {
        const card = input.closest('.route-step-card');
        const errorMsg = card ? card.querySelector('.route-step-error-msg') : null;
        const role = input.value.trim().toLowerCase();

        if (role !== '' && role !== 'dosen' && roleCounts[role] > 1) {
            hasDuplicate = true;
            if (card) card.classList.add('error');
            if (errorMsg) errorMsg.style.display = 'flex';
        } else {
            if (card) card.classList.remove('error');
            if (errorMsg) errorMsg.style.display = 'none';
        }
    });

    const invalidBanner = document.getElementById('route-invalid-banner');
    if (invalidBanner) {
        invalidBanner.style.display = hasDuplicate ? 'flex' : 'none';
    }

    return hasDuplicate;
}

function checkTemplateMismatch() {
    const scope = getSelectedReviewScope();
    const mismatchBox = document.getElementById('route-mismatch-box');

    const markersInput = document.querySelector('textarea[name="template_markers"], input[name="template_markers"]');
    const markersText = markersInput ? markersInput.value.trim() : '';
    const hasScannedDocx = Boolean(window.__hasScannedDocx);
    if (!markersText && !hasScannedDocx) {
        window.__mismatchedTtdMarkers = [];
        if (mismatchBox) mismatchBox.style.display = 'none';
        return false;
    }

    const actualSigMarkers = [];
    const regex = /\{\{(ttd|ttd_[a-zA-Z0-9_]+)\}\}/gi;
    let m;
    while ((m = regex.exec(markersText)) !== null) {
        const tag = '{{' + m[1].toLowerCase() + '}}';
        if (!actualSigMarkers.includes(tag)) {
            actualSigMarkers.push(tag);
        }
    }

    let expectedSlots = [];
    if (scope === 'dosen') {
        expectedSlots = ['{{ttd}}'];
    } else {
        const stepCards = document.querySelectorAll('#route-steps-list .dynamic-route-step');
        let fallbackIdx = 1;
        stepCards.forEach(card => {
            const actionEl = card.querySelector('.step-action-input');
            const markerEl = card.querySelector('.step-marker-select');
            const action = actionEl ? actionEl.value.trim().toLowerCase() : 'sign';
            if (action === 'sign') {
                const slot = markerEl && markerEl.value ? markerEl.value.trim().toLowerCase() : `{{ttd_${fallbackIdx}}}`;
                fallbackIdx++;
                if (!expectedSlots.includes(slot)) {
                    expectedSlots.push(slot);
                }
            }
        });
    }

    const unexpectedMarkers = actualSigMarkers.filter(tag => !expectedSlots.includes(tag));
    const missingMarkers = expectedSlots.filter(slot => !actualSigMarkers.includes(slot));
    const allMismatches = [...unexpectedMarkers, ...missingMarkers];

    window.__mismatchedTtdMarkers = allMismatches;
    const hasMismatch = allMismatches.length > 0;
    if (mismatchBox) {
        if (hasMismatch) {
            const textDiv = mismatchBox.querySelector('div');
            if (textDiv) {
                const strongEl = document.createElement('strong');
                strongEl.textContent = 'Penanda tidak cocok:';
                const codeEl = document.createElement('code');
                if (unexpectedMarkers.length > 0) {
                    codeEl.textContent = unexpectedMarkers.join(', ');
                    const expectedText = expectedSlots.length > 0 ? expectedSlots.join(', ') : 'tidak ada langkah Tanda Tangan';
                    textDiv.replaceChildren(
                        strongEl,
                        document.createTextNode(' '),
                        codeEl,
                        document.createTextNode(' ada di template tetapi tidak sesuai dengan slot langkah Tanda Tangan pada alur (' + expectedText + ').')
                    );
                } else {
                    codeEl.textContent = missingMarkers.join(', ');
                    textDiv.replaceChildren(
                        strongEl,
                        document.createTextNode(' slot '),
                        codeEl,
                        document.createTextNode(' wajib ada di template sesuai langkah Tanda Tangan pada alur.')
                    );
                }
            }
            mismatchBox.style.display = 'flex';
        } else {
            mismatchBox.style.display = 'none';
        }
    }
    return hasMismatch;
}

function scanDocxTemplateMarkers(file) {
    if (!file) return;
    const csrfInput = document.querySelector('input[name="_csrf_token"]');
    const formData = new FormData();
    formData.append('template_file', file);
    if (csrfInput) {
        formData.append('_csrf_token', csrfInput.value);
    }

    fetch('<?= base_url('/staff/document-types/validate-template') ?>', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(res => res.json())
        .then(data => {
            if (data && data.success && Array.isArray(data.markers)) {
                window.__hasScannedDocx = true;
                const markersInput = document.querySelector('textarea[name="template_markers"], input[name="template_markers"]');
                if (markersInput) {
                    markersInput.value = data.markers.join(', ');
                }
                if (typeof validateWorkflow === 'function') {
                    validateWorkflow();
                }
            }
        })
        .catch(() => {});
}

function validateWorkflow() {
    const scope = getSelectedReviewScope();
    const warningBox = document.getElementById('route-warning-box');
    const validBanner = document.getElementById('route-valid-banner');
    const validText = document.getElementById('route-valid-text');

    if (scope === 'dosen') {
        checkDuplicateRoles();
        const hasMismatch = checkTemplateMismatch();
        if (warningBox) warningBox.style.display = 'none';
        if (validBanner) {
            validBanner.style.display = hasMismatch ? 'none' : 'flex';
            if (validText && !hasMismatch) validText.textContent = 'Alur valid: langsung ke Dosen Tujuan (slot {{ttd}}).';
        }
        if (typeof syncSubmitButtonState === 'function') syncSubmitButtonState();
        return !hasMismatch;
    }

    const hasDuplicate = checkDuplicateRoles();
    const hasMismatch = checkTemplateMismatch();
    const actions = Array.from(document.querySelectorAll('#route-steps-list .step-action-input'));
    const signerCount = actions.filter(a => a.value === 'sign').length;

    if (warningBox) {
        warningBox.style.display = signerCount === 0 ? 'flex' : 'none';
    }
    if (validBanner) {
        const isValid = !hasDuplicate && !hasMismatch && signerCount > 0;
        validBanner.style.display = isValid ? 'flex' : 'none';
        if (validText && isValid) {
            validText.textContent = `Alur valid: ada ${signerCount} penandatangan.`;
        }
    }

    if (typeof syncSubmitButtonState === 'function') syncSubmitButtonState();
    return !hasDuplicate && !hasMismatch && signerCount > 0;
}

function renderPreviewTimeline() {
    const container = document.getElementById('preview-timeline-container');
    if (!container) return;

    const scope = getSelectedReviewScope();
    let html = `
        <div class="preview-timeline-node">
            <div class="preview-timeline-indicator"></div>
            <div class="preview-timeline-content">
                <div>
                    <div class="preview-timeline-title">Diajukan</div>
                    <div class="preview-timeline-sub">Mahasiswa (Pemohon)</div>
                </div>
            </div>
        </div>
    `;

    if (scope === 'dosen') {
        html += `
            <div class="preview-timeline-node">
                <div class="preview-timeline-indicator dashed"></div>
                <div class="preview-timeline-content">
                    <div class="preview-timeline-title" style="color: #5B6B82;">Dosen Tujuan (dipilih mahasiswa)</div>
                    <span class="badge-timeline-ttd">Tanda Tangan</span>
                </div>
            </div>
        `;
    } else {
        const cards = document.querySelectorAll('#route-steps-list .route-step-card');
        cards.forEach((card, idx) => {
            const roleEl = card.querySelector('.step-role-input');
            const actionEl = card.querySelector('.step-action-input');
            const role = roleEl ? roleEl.value.trim() : '';
            const action = actionEl ? actionEl.value : 'verify';
            if (idx === 0 && scope === 'none') {
                return;
            }
            const titleText = idx === 0 ? 'Diperiksa TU' : role;
            const safeRole = escapeHtml(role);
            const safeTitleText = escapeHtml(titleText);
            const badgeHtml = idx === 0
                ? `<div class="preview-timeline-sub">${safeRole}</div>`
                : (action === 'sign'
                    ? `<span class="badge-timeline-ttd">Tanda Tangan</span>`
                    : `<span class="badge-timeline-acc">ACC</span>`);
            const indicatorClass = idx === 0 ? 'preview-timeline-indicator' : 'preview-timeline-indicator dashed';

            html += `
                <div class="preview-timeline-node">
                    <div class="${indicatorClass}"></div>
                    <div class="preview-timeline-content">
                        <div>
                            <div class="preview-timeline-title" style="${idx > 0 ? 'color: #5B6B82;' : ''}">${safeTitleText}</div>
                            ${idx === 0 ? badgeHtml : ''}
                        </div>
                        ${idx > 0 ? badgeHtml : ''}
                    </div>
                </div>
            `;
        });
    }

    html += `
        <div class="preview-timeline-node">
            <div class="preview-timeline-indicator dashed"></div>
            <div class="preview-timeline-content">
                <div class="preview-timeline-title" style="color: #94A3B8; font-weight: 400;">Selesai</div>
            </div>
        </div>
    `;

    container.innerHTML = html;
}

document.addEventListener('DOMContentLoaded', function () {
    syncReviewScope();
    resequenceStepNumbers();
    validateWorkflow();
    renderPreviewTimeline();

    const markersField = document.querySelector('textarea[name="template_markers"], input[name="template_markers"]');
    if (markersField) {
        markersField.addEventListener('input', function () {
            validateWorkflow();
        });
    }

    const form = document.getElementById('<?= e($formId) ?>');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (!validateWorkflow()) {
                e.preventDefault();
                if (checkDuplicateRoles()) {
                    alert('Tidak dapat menyimpan: Alur tidak valid (jabatan ganda).');
                } else if (checkTemplateMismatch()) {
                    const markersLabel = (window.__mismatchedTtdMarkers && window.__mismatchedTtdMarkers.length > 0) ? window.__mismatchedTtdMarkers.join(', ') : 'penanda tanda tangan';
                    alert('Tidak dapat menyimpan: Penanda template ' + markersLabel + ' tidak cocok dengan alur penandatangan.');
                } else if (getSelectedReviewScope() !== 'dosen') {
                    alert('Tidak dapat menyimpan: Alur pejabat wajib memiliki minimal 1 langkah Tanda Tangan.');
                }
                return false;
            }
        });
    }
});
</script>
