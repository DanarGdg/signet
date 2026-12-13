(function () {
    'use strict';

    const baseUrl = (window.SIGNET_BASE_URL || '').replace(/\/$/, '');
    let pendingForm = null;

    function appUrl(path) {
        return baseUrl + path;
    }

    function setValue(id, value) {
        const element = document.getElementById(id);
        if (element) {
            element.value = value == null ? '' : value;
        }
    }

    function collaborationPathFromClass(className) {
        const match = String(className || '').match(/(?:^|\s)(CCIT|MSU|JGU)\s+[1-8][ABC]$/);
        return match ? match[1] : '';
    }

    function updateStudentClasses(semesterSelect, classSelect, selectedClass, prodiSelect, collaborationSelect) {
        if (!semesterSelect || !classSelect) {
            return;
        }

        const semester = semesterSelect.value;
        const currentClass = selectedClass || classSelect.value;
        const classMatch = String(currentClass || '').match(/([1-8])([A-Z])$/);
        const classLetter = classMatch ? classMatch[2] : 'A';
        const selectedProdi = prodiSelect && prodiSelect.selectedIndex >= 0
            ? prodiSelect.options[prodiSelect.selectedIndex]
            : null;
        const prodiCode = selectedProdi ? selectedProdi.getAttribute('data-prodi-code') || '' : '';
        const collaborationPath = collaborationSelect ? collaborationSelect.value : '';
        classSelect.setAttribute('data-prodi-code', prodiCode);
        classSelect.innerHTML = '';
        classSelect.disabled = prodiCode === '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Pilih kelas';
        classSelect.appendChild(placeholder);

        if (!prodiCode || !/^[1-8]$/.test(semester)) {
            classSelect.value = '';
            return;
        }

        ['A', 'B', 'C'].forEach(function (letter) {
            const value = prodiCode
                + (collaborationPath ? ' ' + collaborationPath : '')
                + ' ' + semester + letter;
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            classSelect.appendChild(option);
        });

        const preferredClass = prodiCode
            + (collaborationPath ? ' ' + collaborationPath : '')
            + ' ' + semester + classLetter;
        classSelect.value = preferredClass;
    }

    function filterStudentProdis(jurusanSelect, prodiSelect, selectedId) {
        if (!jurusanSelect || !prodiSelect) {
            return;
        }

        const jurusanId = jurusanSelect.value;
        let hasSelection = false;
        Array.prototype.forEach.call(prodiSelect.options, function (option) {
            const matches = option.value !== '' && option.getAttribute('data-jurusan-id') === jurusanId;
            option.hidden = option.value !== '' && !matches;
            option.disabled = option.value !== '' && !matches;
            if (matches && String(option.value) === String(selectedId || '')) {
                hasSelection = true;
            }
        });
        prodiSelect.value = hasSelection ? String(selectedId) : '';
    }

    function setEditForm(user) {
        const form = document.getElementById('formEditUser');
        if (!form) {
            return;
        }

        form.action = appUrl('/admin/pengguna/' + encodeURIComponent(user.id) + '/update');
        setValue('editUserName', user.name);
        setValue('editUserEmail', user.email);
        setValue('editUserIdentifier', user.nim_nip);
        setValue('editUserPhone', user.phone);
        setValue('editUserUnit', user.academic_unit_id);
        setValue('editUserNidn', user.nidn);
        setValue('editUserPosition', user.position);
        setValue('editUserCategory', user.service_category);
        setValue('editUserSemester', user.semester);
        setValue('editUserEntryYear', user.entry_year);
        setValue('editUserId', user.id);

        const idInput = form.querySelector('input[name="id"]');
        if (idInput) {
            idInput.value = user.id;
        }

        const page = document.querySelector('.admin-users-page');
        if (page && page.dataset.userType === 'mahasiswa') {
            const jurusanSelect = document.getElementById('studentEditJurusan');
            const prodiSelect = document.getElementById('studentEditProdi');
            let option = null;
            if (prodiSelect) {
                Array.prototype.some.call(prodiSelect.options, function (candidate) {
                    if (String(candidate.value) === String(user.academic_unit_id)) {
                        option = candidate;
                        return true;
                    }
                    return false;
                });
            }
            if (jurusanSelect && option) {
                jurusanSelect.value = option.getAttribute('data-jurusan-id') || '';
                filterStudentProdis(jurusanSelect, prodiSelect, user.academic_unit_id);
            }
            const collaborationSelect = document.getElementById('editStudentCollaboration');
            if (collaborationSelect) {
                collaborationSelect.value = collaborationPathFromClass(user.class_name);
            }
            updateStudentClasses(
                document.getElementById('editUserSemester'),
                document.getElementById('editUserClass'),
                user.class_name,
                prodiSelect,
                collaborationSelect
            );
        } else if (page && page.dataset.userType === 'dosen') {
            const lecturerId = user.lecturer_id ? String(user.lecturer_id) : '';
            form.dataset.lecturerId = lecturerId;

            const positionSelect = document.getElementById('editUserPosition');
            const unitSelect = document.getElementById('editUserUnit');
            const prodiGroup = document.getElementById('editDosenPositionProdiGroup');
            const prodiSelect = document.getElementById('editDosenPositionProdi');
            const normalizedPosition = normalizeLecturerPosition(user.structural_position_name || user.position);

            if (positionSelect) {
                positionSelect.value = normalizedPosition;
            }
            if (unitSelect) {
                unitSelect.value = user.academic_unit_id != null ? String(user.academic_unit_id) : '';
            }
            if (prodiSelect) {
                prodiSelect.value = normalizedPosition === 'Kaprodi' && user.structural_position_unit_id
                    ? String(user.structural_position_unit_id)
                    : '';
            }

            syncLecturerPositionFields({
                positionSelect: positionSelect,
                unitSelect: unitSelect,
                prodiGroup: prodiGroup,
                prodiSelect: prodiSelect,
                currentLecturerId: lecturerId,
            });

            const affiliationContainer = document.getElementById('editDosenAffiliations');
            const affiliationIds = String(user.lecturer_affiliation_ids || '')
                .split(',')
                .filter(function (id) { return id !== ''; });
            if (affiliationContainer) {
                Array.prototype.forEach.call(
                    affiliationContainer.querySelectorAll('input[type="checkbox"]'),
                    function (checkbox) {
                        checkbox.checked = String(checkbox.value) !== String(user.academic_unit_id)
                            && affiliationIds.indexOf(String(checkbox.value)) !== -1;
                    }
                );
                filterLecturerAffiliations(unitSelect, affiliationContainer);
            }
        } else if (page && page.dataset.userType === 'staff_tu') {
            form.dataset.currentUnitId = user.academic_unit_id != null ? String(user.academic_unit_id) : '';
            form.dataset.currentCategory = String(user.service_category || '');
            filterEditStaffUnits(
                document.getElementById('editUserCategory'),
                document.getElementById('editUserUnit'),
                form.dataset.currentUnitId,
                form.dataset.currentCategory
            );
        }

        window.openAdminModal('modalEditUser');
    }

    function openResetModal(button) {
        const userId = button.getAttribute('data-user-id') || '';
        const userName = button.getAttribute('data-user-name') || 'akun ini';
        const form = document.getElementById('formResetPassword');
        if (!form) {
            return;
        }

        form.action = appUrl('/admin/pengguna/' + encodeURIComponent(userId) + '/reset-password');
        setValue('resetUserId', userId);
        const description = document.getElementById('resetUserDescription');
        if (description) {
            description.textContent = 'Atur kata sandi baru untuk ' + userName + '.';
        }
        form.querySelectorAll('input[type="password"]').forEach(function (input) {
            input.value = '';
        });
        window.openAdminModal('modalResetPassword');
    }

    function openResetPinModal(button) {
        const userId = button.getAttribute('data-user-id') || '';
        const userName = button.getAttribute('data-user-name') || 'akun ini';
        const userIdentifier = button.getAttribute('data-user-identifier') || '';
        const userRole = button.getAttribute('data-user-role') || '';
        const form = document.getElementById('formResetPin');
        if (!form) {
            return;
        }

        form.action = appUrl('/admin/pengguna/' + encodeURIComponent(userId) + '/reset-pin');
        setValue('resetPinUserId', userId);
        const nameEl = document.getElementById('resetPinUserName');
        if (nameEl) {
            nameEl.textContent = userName;
        }
        const metaEl = document.getElementById('resetPinUserMeta');
        if (metaEl) {
            const metaParts = [];
            if (userRole) {
                metaParts.push(userRole);
            }
            if (userIdentifier && userIdentifier !== '-') {
                metaParts.push(userIdentifier);
            }
            metaEl.textContent = metaParts.length > 0 ? '(' + metaParts.join(' · ') + ')' : '';
        }
        window.openAdminModal('modalResetPin');
    }

    function openConfirmation(title, message, form) {
        pendingForm = form;
        const titleElement = document.getElementById('confirmUserTitle');
        const messageElement = document.getElementById('confirmUserMessage');
        if (titleElement) {
            titleElement.textContent = title || 'Konfirmasi tindakan';
        }
        if (messageElement) {
            messageElement.textContent = message || 'Lanjutkan tindakan ini?';
        }
        window.openAdminModal('modalConfirmPengguna');
    }

    function setupStaffAssignmentFilter() {
        const categorySelect = document.getElementById('staffAddCategory');
        const jurusanGroup = document.getElementById('staffAddJurusanGroup');
        const jurusanSelect = document.getElementById('staffAddJurusan');
        const unitGroup = document.getElementById('staffAddUnitGroup');
        const unitLabel = document.getElementById('staffAddUnitLabel');
        const unitSelect = document.getElementById('staffAddUnit');
        if (!categorySelect || !jurusanGroup || !jurusanSelect || !unitGroup || !unitSelect) {
            return;
        }

        function updateUnits() {
            const category = categorySelect.value;
            let selectedJurusan = jurusanSelect.value;
            let selectedUnit = unitSelect.value;
            const isProdiAdmin = category === 'Admin Prodi';
            const isJurusanAdmin = category === 'Admin Jurusan';
            const isFinanceAdmin = category === 'Admin Keuangan';

            jurusanGroup.hidden = category === '';
            jurusanSelect.disabled = category === '';
            jurusanSelect.required = category !== '';

            let hasSelectedJurusan = false;
            Array.prototype.forEach.call(jurusanSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                const matches = isProdiAdmin
                    || (isJurusanAdmin && option.getAttribute('data-available-admin-jurusan') === '1')
                    || (isFinanceAdmin && option.getAttribute('data-available-admin-keuangan') === '1');
                option.hidden = !matches;
                option.disabled = !matches;
                if (matches && String(option.value) === String(selectedJurusan)) {
                    hasSelectedJurusan = true;
                }
            });
            if (!hasSelectedJurusan) {
                jurusanSelect.value = '';
                selectedJurusan = '';
            }

            let hasAvailableUnit = false;
            Array.prototype.forEach.call(unitSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                let matches = false;
                if (isJurusanAdmin) {
                    matches = option.getAttribute('data-unit-type') === 'jurusan'
                        && option.getAttribute('data-available-admin-jurusan') === '1'
                        && option.value === selectedJurusan;
                } else if (isProdiAdmin) {
                    matches = option.getAttribute('data-available-admin-prodi') === '1'
                        && option.getAttribute('data-parent-id') === selectedJurusan;
                } else if (isFinanceAdmin) {
                    matches = option.getAttribute('data-unit-type') === 'jurusan'
                        && option.getAttribute('data-available-admin-keuangan') === '1'
                        && option.value === selectedJurusan;
                }

                option.hidden = !matches;
                option.disabled = !matches;
                if (matches && String(option.value) === String(selectedUnit)) {
                    hasAvailableUnit = true;
                }
            });

            if (!isProdiAdmin && (isJurusanAdmin || isFinanceAdmin)) {
                selectedUnit = selectedJurusan;
                hasAvailableUnit = selectedJurusan !== '';
            }
            unitSelect.value = hasAvailableUnit ? selectedUnit : '';
            unitGroup.hidden = !isProdiAdmin;
            unitSelect.disabled = category === '';
            unitSelect.required = isProdiAdmin;
            if (unitLabel) {
                unitLabel.textContent = isProdiAdmin ? 'Program Studi *' : 'Unit kerja *';
            }
            const placeholder = unitSelect.options[0];
            if (placeholder) {
                placeholder.textContent = isProdiAdmin
                    ? 'Pilih Program Studi yang tersedia'
                    : 'Pilih kategori layanan terlebih dahulu';
            }
        }

        categorySelect.addEventListener('change', updateUnits);
        jurusanSelect.addEventListener('change', updateUnits);
        updateUnits();
    }

    function filterEditStaffUnits(categorySelect, unitSelect, currentUnitId, currentCategory) {
        if (!categorySelect || !unitSelect) {
            return;
        }

        const category = categorySelect.value;
        const selectedUnit = String(unitSelect.value || '');
        const isProdiAdmin = category === 'Admin Prodi';
        const isJurusanAdmin = category === 'Admin Jurusan';
        const isFinanceAdmin = category === 'Admin Keuangan';
        let hasSelected = false;

        Array.prototype.forEach.call(unitSelect.options, function (option) {
            if (!option.value) {
                return;
            }
            const unitType = option.getAttribute('data-unit-type') || '';
            const isOwnUnit = currentUnitId !== ''
                && String(option.value) === String(currentUnitId)
                && (currentCategory === '' || currentCategory === category);
            const matchesType = isProdiAdmin
                ? unitType === 'prodi'
                : ((isJurusanAdmin || isFinanceAdmin) ? unitType === 'jurusan' : true);
            let isAvailable = true;
            if (isProdiAdmin) {
                isAvailable = option.getAttribute('data-available-admin-prodi') === '1' || isOwnUnit;
            } else if (isJurusanAdmin) {
                isAvailable = option.getAttribute('data-available-admin-jurusan') === '1' || isOwnUnit;
            } else if (isFinanceAdmin) {
                isAvailable = option.getAttribute('data-available-admin-keuangan') === '1' || isOwnUnit;
            }

            const allowed = matchesType && isAvailable;
            option.hidden = !allowed;
            option.disabled = !allowed;
            if (allowed && String(option.value) === selectedUnit) {
                hasSelected = true;
            }
        });

        if (!hasSelected) {
            unitSelect.value = '';
        }
    }

    function setupEditStaffAssignmentFilter() {
        const form = document.getElementById('formEditUser');
        const categorySelect = document.getElementById('editUserCategory');
        const unitSelect = document.getElementById('editUserUnit');
        if (!form || !categorySelect || !unitSelect) {
            return;
        }

        const page = document.querySelector('.admin-users-page');
        if (!page || page.dataset.userType !== 'staff_tu') {
            return;
        }

        function sync() {
            filterEditStaffUnits(
                categorySelect,
                unitSelect,
                form.dataset.currentUnitId || '',
                form.dataset.currentCategory || ''
            );
        }

        categorySelect.addEventListener('change', sync);
        sync();
    }

    function matchesRolePrefix(normalized, prefixes) {
        return prefixes.some(function (prefix) {
            return normalized === prefix || normalized.indexOf(prefix + ' ') === 0;
        });
    }

    function normalizeLecturerPosition(rawPosition) {
        const normalized = String(rawPosition || '').trim().toLowerCase();
        if (matchesRolePrefix(normalized, ['kajur', 'ketua jurusan', 'kepala jurusan'])) {
            return 'Ketua Jurusan';
        }
        if (matchesRolePrefix(normalized, ['sekjur', 'sekretaris jurusan'])) {
            return 'Sekretaris Jurusan';
        }
        if (matchesRolePrefix(normalized, ['kaprodi', 'ketua prodi', 'ketua program studi', 'kepala prodi', 'kepala program studi'])) {
            return 'Kaprodi';
        }
        return 'Dosen Pengajar';
    }

    function filterSlotSelect(selectElement, isAllowed) {
        const selectedValue = String(selectElement.value || '');
        let selectedAvailable = false;

        Array.prototype.forEach.call(selectElement.options, function (option) {
            if (!option.value) {
                return;
            }
            const allowed = isAllowed(option);
            option.hidden = !allowed;
            option.disabled = !allowed;
            if (allowed && String(option.value) === selectedValue) {
                selectedAvailable = true;
            }
        });

        if (!selectedAvailable) {
            selectElement.value = '';
        }
    }

    function isSlotAvailableForLecturer(option, slotName, currentLecturerId) {
        const isOccupied = option.getAttribute('data-has-' + slotName) === '1';
        const ownerId = String(option.getAttribute('data-' + slotName + '-lecturer-id') || '');
        return !isOccupied || (currentLecturerId !== '' && ownerId === currentLecturerId);
    }

    function syncLecturerPositionFields(config) {
        const positionSelect = config.positionSelect;
        const unitSelect = config.unitSelect;
        const prodiGroup = config.prodiGroup;
        const prodiSelect = config.prodiSelect;
        const currentLecturerId = String(config.currentLecturerId || '');

        if (!positionSelect || !unitSelect) {
            return;
        }

        const position = positionSelect.value;
        const roleSlot = position === 'Ketua Jurusan'
            ? 'kajur'
            : (position === 'Sekretaris Jurusan' ? 'sekjur' : '');

        filterSlotSelect(unitSelect, function (option) {
            return !roleSlot || isSlotAvailableForLecturer(option, roleSlot, currentLecturerId);
        });

        if (!prodiGroup || !prodiSelect) {
            return;
        }

        const isKaprodi = position === 'Kaprodi';
        prodiGroup.hidden = !isKaprodi;
        prodiSelect.disabled = !isKaprodi;
        prodiSelect.required = isKaprodi;

        if (!isKaprodi) {
            prodiSelect.value = '';
            return;
        }

        const selectedJurusanId = String(unitSelect.value || '');
        filterSlotSelect(prodiSelect, function (option) {
            const matchesParent = selectedJurusanId !== ''
                && String(option.getAttribute('data-parent-id') || '') === selectedJurusanId;
            return matchesParent && isSlotAvailableForLecturer(option, 'kaprodi', currentLecturerId);
        });
    }

    function filterLecturerAffiliations(primaryUnitSelect, affiliationContainer) {
        if (!primaryUnitSelect || !affiliationContainer) {
            return;
        }

        const primaryId = String(primaryUnitSelect.value || '');
        Array.prototype.forEach.call(
            affiliationContainer.querySelectorAll('[data-affiliation-item]'),
            function (item) {
                const checkbox = item.querySelector('input[type="checkbox"]');
                if (!checkbox) {
                    return;
                }
                const isPrimary = primaryId !== '' && String(checkbox.value) === primaryId;
                item.hidden = isPrimary;
                checkbox.disabled = isPrimary;
                if (isPrimary) {
                    checkbox.checked = false;
                }
            }
        );
    }

    function setupLecturerForm(config) {
        const form = document.getElementById(config.formId);
        const positionSelect = document.getElementById(config.positionId);
        const unitSelect = document.getElementById(config.unitId);
        const prodiGroup = document.getElementById(config.prodiGroupId);
        const prodiSelect = document.getElementById(config.prodiId);
        const affiliationContainer = document.getElementById(config.affiliationsId);

        if (!positionSelect || !unitSelect) {
            return;
        }

        function sync() {
            syncLecturerPositionFields({
                positionSelect: positionSelect,
                unitSelect: unitSelect,
                prodiGroup: prodiGroup,
                prodiSelect: prodiSelect,
                currentLecturerId: form ? (form.dataset.lecturerId || '') : '',
            });
            filterLecturerAffiliations(unitSelect, affiliationContainer);
        }

        positionSelect.addEventListener('change', sync);
        unitSelect.addEventListener('change', sync);
        sync();
    }

    function setupLecturerForms() {
        setupLecturerForm({
            formId: 'formAddUser',
            positionId: 'addDosenPosition',
            unitId: 'addDosenUnit',
            prodiGroupId: 'addDosenPositionProdiGroup',
            prodiId: 'addDosenPositionProdi',
            affiliationsId: 'addDosenAffiliations',
        });
        setupLecturerForm({
            formId: 'formEditUser',
            positionId: 'editUserPosition',
            unitId: 'editUserUnit',
            prodiGroupId: 'editDosenPositionProdiGroup',
            prodiId: 'editDosenPositionProdi',
            affiliationsId: 'editDosenAffiliations',
        });
    }

    document.addEventListener('click', function (event) {
        const openButton = event.target.closest('[data-open-modal]');
        if (openButton) {
            window.openAdminModal(openButton.getAttribute('data-open-modal'));
            return;
        }

        const closeButton = event.target.closest('[data-close-modal]');
        if (closeButton) {
            const modal = closeButton.closest('.admin-modal-backdrop');
            if (modal) {
                window.closeAdminModal(modal.id);
            }
            return;
        }

        const editButton = event.target.closest('[data-edit-user]');
        if (editButton) {
            try {
                setEditForm(JSON.parse(editButton.getAttribute('data-user') || '{}'));
            } catch (error) {
                console.error('Data pengguna untuk edit tidak valid.', error);
            }
            return;
        }

        const resetButton = event.target.closest('[data-reset-user]');
        if (resetButton) {
            openResetModal(resetButton);
            return;
        }

        const resetPinButton = event.target.closest('[data-reset-pin]');
        if (resetPinButton && !resetPinButton.disabled) {
            openResetPinModal(resetPinButton);
            return;
        }

        if (event.target.closest('#confirmUserAction') && pendingForm) {
            const form = pendingForm;
            pendingForm = null;
            window.closeAdminModal('modalConfirmPengguna');
            form.submit();
        }
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (form.id === 'formResetPassword') {
            event.preventDefault();
            openConfirmation(
                'Konfirmasi reset kata sandi',
                'Kata sandi akun akan diganti. Pastikan konfirmasi kata sandi sudah benar.',
                form
            );
            return;
        }

        if (form.hasAttribute('data-confirm-title')) {
            event.preventDefault();
            openConfirmation(
                form.getAttribute('data-confirm-title'),
                form.getAttribute('data-confirm-message'),
                form
            );
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        const page = document.querySelector('.admin-users-page');
        if (!page) {
            return;
        }

        const addJurusan = document.getElementById('studentAddJurusan');
        const addProdi = document.getElementById('studentAddProdi');
        const editJurusan = document.getElementById('studentEditJurusan');
        const editProdi = document.getElementById('studentEditProdi');
        const addSemester = document.getElementById('studentAddSemester');
        const addClass = document.getElementById('studentAddClass');
        const addCollaboration = document.getElementById('studentAddCollaboration');
        const editSemester = document.getElementById('editUserSemester');
        const editClass = document.getElementById('editUserClass');
        const editCollaboration = document.getElementById('editStudentCollaboration');

        setupStaffAssignmentFilter();
        setupEditStaffAssignmentFilter();
        setupLecturerForms();

        if (addSemester && addClass) {
            updateStudentClasses(addSemester, addClass, addClass.getAttribute('data-initial-class'), addProdi, addCollaboration);
            addSemester.addEventListener('change', function () {
                updateStudentClasses(addSemester, addClass, '', addProdi, addCollaboration);
            });
            if (addCollaboration) {
                addCollaboration.addEventListener('change', function () {
                    updateStudentClasses(addSemester, addClass, '', addProdi, addCollaboration);
                });
            }
            if (addProdi) {
                addProdi.addEventListener('change', function () {
                    updateStudentClasses(addSemester, addClass, '', addProdi, addCollaboration);
                });
            }
        }

        if (editSemester && editClass) {
            updateStudentClasses(editSemester, editClass, editClass.getAttribute('data-initial-class'), editProdi, editCollaboration);
            editSemester.addEventListener('change', function () {
                updateStudentClasses(editSemester, editClass, '', editProdi, editCollaboration);
            });
            if (editCollaboration) {
                editCollaboration.addEventListener('change', function () {
                    updateStudentClasses(editSemester, editClass, '', editProdi, editCollaboration);
                });
            }
            if (editProdi) {
                editProdi.addEventListener('change', function () {
                    updateStudentClasses(editSemester, editClass, '', editProdi, editCollaboration);
                });
            }
        }

        if (addJurusan && addProdi) {
            filterStudentProdis(addJurusan, addProdi, addProdi.value);
            addJurusan.addEventListener('change', function () {
                filterStudentProdis(addJurusan, addProdi, '');
                updateStudentClasses(addSemester, addClass, '', addProdi, addCollaboration);
            });
        }

        if (editJurusan && editProdi) {
            const initialEditOption = editProdi.options[editProdi.selectedIndex];
            if (initialEditOption && initialEditOption.value) {
                editJurusan.value = initialEditOption.getAttribute('data-jurusan-id') || '';
                filterStudentProdis(editJurusan, editProdi, initialEditOption.value);
            }
            editJurusan.addEventListener('change', function () {
                filterStudentProdis(editJurusan, editProdi, '');
                updateStudentClasses(editSemester, editClass, '', editProdi, editCollaboration);
            });
        }

        const formMode = page.getAttribute('data-form-mode');
        if (formMode === 'add' && document.getElementById('modalAddUser')) {
            window.openAdminModal('modalAddUser');
        } else if (formMode === 'edit' && document.getElementById('modalEditUser')) {
            window.openAdminModal('modalEditUser');
        } else if (formMode === 'reset' && document.getElementById('modalResetPassword')) {
            const resetForm = document.getElementById('formResetPassword');
            const resetId = resetForm ? resetForm.querySelector('input[name="id"]').value : '';
            if (resetForm && resetId) {
                resetForm.action = appUrl('/admin/pengguna/' + encodeURIComponent(resetId) + '/reset-password');
            }
            window.openAdminModal('modalResetPassword');
        }
    });
})();
