(function () {
    'use strict';

    var baseUrl = (window.SIGNET_BASE_URL || '').replace(/\/$/, '');
    var pendingForm = null;

    function appUrl(path) {
        return baseUrl + path;
    }

    function setValue(id, value) {
        var element = document.getElementById(id);
        if (element) {
            element.value = value == null ? '' : value;
        }
    }

    function collaborationPathFromClass(className) {
        var match = String(className || '').match(/(?:^|\s)(CCIT|MSU|JGU)\s+[1-8][ABC]$/);
        return match ? match[1] : '';
    }

    function updateStudentClasses(semesterSelect, classSelect, selectedClass, prodiSelect, collaborationSelect) {
        if (!semesterSelect || !classSelect) {
            return;
        }

        var semester = semesterSelect.value;
        var currentClass = selectedClass || classSelect.value;
        var classMatch = String(currentClass || '').match(/([1-8])([A-Z])$/);
        var classLetter = classMatch ? classMatch[2] : 'A';
        var selectedProdi = prodiSelect && prodiSelect.selectedIndex >= 0
            ? prodiSelect.options[prodiSelect.selectedIndex]
            : null;
        var prodiCode = selectedProdi ? selectedProdi.getAttribute('data-prodi-code') || '' : '';
        var collaborationPath = collaborationSelect ? collaborationSelect.value : '';
        classSelect.setAttribute('data-prodi-code', prodiCode);
        classSelect.innerHTML = '';
        classSelect.disabled = prodiCode === '';

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = 'Pilih kelas';
        classSelect.appendChild(placeholder);

        if (!prodiCode || !/^[1-8]$/.test(semester)) {
            classSelect.value = '';
            return;
        }

        ['A', 'B', 'C'].forEach(function (letter) {
            var value = prodiCode
                + (collaborationPath ? ' ' + collaborationPath : '')
                + ' ' + semester + letter;
            var option = document.createElement('option');
            option.value = value;
            option.textContent = value;
            classSelect.appendChild(option);
        });

        var preferredClass = prodiCode
            + (collaborationPath ? ' ' + collaborationPath : '')
            + ' ' + semester + classLetter;
        classSelect.value = preferredClass;
    }

    function filterStudentProdis(jurusanSelect, prodiSelect, selectedId) {
        if (!jurusanSelect || !prodiSelect) {
            return;
        }

        var jurusanId = jurusanSelect.value;
        var hasSelection = false;
        Array.prototype.forEach.call(prodiSelect.options, function (option) {
            var matches = option.value !== '' && option.getAttribute('data-jurusan-id') === jurusanId;
            option.hidden = option.value !== '' && !matches;
            option.disabled = option.value !== '' && !matches;
            if (matches && String(option.value) === String(selectedId || '')) {
                hasSelection = true;
            }
        });
        prodiSelect.value = hasSelection ? String(selectedId) : '';
    }

    function setEditForm(user) {
        var form = document.getElementById('formEditUser');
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

        var idInput = form.querySelector('input[name="id"]');
        if (idInput) {
            idInput.value = user.id;
        }

        var page = document.querySelector('.admin-users-page');
        if (page && page.dataset.userType === 'mahasiswa') {
            var jurusanSelect = document.getElementById('studentEditJurusan');
            var prodiSelect = document.getElementById('studentEditProdi');
            var option = null;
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
            var collaborationSelect = document.getElementById('editStudentCollaboration');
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
            var affiliationSelect = document.getElementById('editDosenAffiliations');
            var affiliationIds = String(user.lecturer_affiliation_ids || '')
                .split(',')
                .filter(function (id) { return id !== ''; });
            if (affiliationSelect) {
                Array.prototype.forEach.call(affiliationSelect.options, function (option) {
                    option.selected = String(option.value) !== String(user.academic_unit_id)
                        && affiliationIds.indexOf(String(option.value)) !== -1;
                });
                filterLecturerAffiliations(document.getElementById('editUserUnit'), affiliationSelect);
            }
        }

        window.openAdminModal('modalEditUser');
    }

    function openResetModal(button) {
        var userId = button.getAttribute('data-user-id') || '';
        var userName = button.getAttribute('data-user-name') || 'akun ini';
        var form = document.getElementById('formResetPassword');
        if (!form) {
            return;
        }

        form.action = appUrl('/admin/pengguna/' + encodeURIComponent(userId) + '/reset-password');
        setValue('resetUserId', userId);
        var description = document.getElementById('resetUserDescription');
        if (description) {
            description.textContent = 'Atur kata sandi baru untuk ' + userName + '.';
        }
        form.querySelectorAll('input[type="password"]').forEach(function (input) {
            input.value = '';
        });
        window.openAdminModal('modalResetPassword');
    }

    function openConfirmation(title, message, form) {
        pendingForm = form;
        var titleElement = document.getElementById('confirmUserTitle');
        var messageElement = document.getElementById('confirmUserMessage');
        if (titleElement) {
            titleElement.textContent = title || 'Konfirmasi tindakan';
        }
        if (messageElement) {
            messageElement.textContent = message || 'Lanjutkan tindakan ini?';
        }
        window.openAdminModal('modalConfirmPengguna');
    }

    function setupStaffAssignmentFilter() {
        var categorySelect = document.getElementById('staffAddCategory');
        var jurusanGroup = document.getElementById('staffAddJurusanGroup');
        var jurusanSelect = document.getElementById('staffAddJurusan');
        var unitGroup = document.getElementById('staffAddUnitGroup');
        var unitLabel = document.getElementById('staffAddUnitLabel');
        var unitSelect = document.getElementById('staffAddUnit');
        if (!categorySelect || !jurusanGroup || !jurusanSelect || !unitGroup || !unitSelect) {
            return;
        }

        function updateUnits() {
            var category = categorySelect.value;
            var selectedJurusan = jurusanSelect.value;
            var selectedUnit = unitSelect.value;
            var isProdiAdmin = category === 'Admin Prodi';
            var isJurusanAdmin = category === 'Admin Jurusan';
            var isFinanceAdmin = category === 'Admin Keuangan';

            jurusanGroup.hidden = category === '';
            jurusanSelect.disabled = category === '';
            jurusanSelect.required = category !== '';

            var hasSelectedJurusan = false;
            Array.prototype.forEach.call(jurusanSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                var matches = isProdiAdmin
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

            var hasAvailableUnit = false;
            Array.prototype.forEach.call(unitSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                var matches = false;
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
            var placeholder = unitSelect.options[0];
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

    function setupLecturerPositionOptions() {
        var unitSelect = document.getElementById('addDosenUnit');
        var positionSelect = document.getElementById('addDosenPosition');
        var unitLabel = document.getElementById('addDosenUnitLabel');
        if (!unitSelect || !positionSelect) {
            return;
        }

        function updateOptions() {
            var position = positionSelect.value;
            var unitType = position === 'Ketua Jurusan' ? 'jurusan' : (position === 'Kaprodi' ? 'prodi' : '');
            var roleSlot = position === 'Ketua Jurusan' ? 'kajur' : (position === 'Kaprodi' ? 'kaprodi' : '');
            var selectedUnit = unitSelect.value;
            var selectedUnitAvailable = false;

            Array.prototype.forEach.call(unitSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                var matches = !unitType || option.getAttribute('data-unit-type') === unitType;
                if (matches && roleSlot) {
                    matches = option.getAttribute('data-has-' + roleSlot) === '0';
                }
                option.hidden = !matches;
                option.disabled = !matches;
                if (matches && String(option.value) === String(selectedUnit)) {
                    selectedUnitAvailable = true;
                }
            });

            if (!selectedUnitAvailable) {
                unitSelect.value = '';
            }

            if (unitLabel) {
                unitLabel.textContent = position === 'Ketua Jurusan'
                    ? 'Jurusan *'
                    : (position === 'Kaprodi' ? 'Program Studi *' : 'Unit homebase *');
            }
        }

        positionSelect.addEventListener('change', updateOptions);
        unitSelect.addEventListener('change', updateOptions);
        updateOptions();
    }

    function filterLecturerAffiliations(primaryUnitSelect, affiliationSelect) {
        if (!primaryUnitSelect || !affiliationSelect) {
            return;
        }

        Array.prototype.forEach.call(affiliationSelect.options, function (option) {
            var isPrimary = String(option.value) === String(primaryUnitSelect.value);
            option.hidden = isPrimary;
            option.disabled = isPrimary;
            if (isPrimary) {
                option.selected = false;
            }
        });
    }

    function setupLecturerAffiliations() {
        var addPrimaryUnit = document.getElementById('addDosenUnit');
        var addAffiliations = document.getElementById('addDosenAffiliations');
        var editPrimaryUnit = document.getElementById('editUserUnit');
        var editAffiliations = document.getElementById('editDosenAffiliations');

        if (addPrimaryUnit && addAffiliations) {
            addPrimaryUnit.addEventListener('change', function () {
                filterLecturerAffiliations(addPrimaryUnit, addAffiliations);
            });
            filterLecturerAffiliations(addPrimaryUnit, addAffiliations);
        }

        if (editPrimaryUnit && editAffiliations) {
            editPrimaryUnit.addEventListener('change', function () {
                filterLecturerAffiliations(editPrimaryUnit, editAffiliations);
            });
            filterLecturerAffiliations(editPrimaryUnit, editAffiliations);
        }
    }

    document.addEventListener('click', function (event) {
        var openButton = event.target.closest('[data-open-modal]');
        if (openButton) {
            window.openAdminModal(openButton.getAttribute('data-open-modal'));
            return;
        }

        var closeButton = event.target.closest('[data-close-modal]');
        if (closeButton) {
            var modal = closeButton.closest('.admin-modal-backdrop');
            if (modal) {
                window.closeAdminModal(modal.id);
            }
            return;
        }

        var editButton = event.target.closest('[data-edit-user]');
        if (editButton) {
            try {
                setEditForm(JSON.parse(editButton.getAttribute('data-user') || '{}'));
            } catch (error) {
                console.error('Data pengguna untuk edit tidak valid.', error);
            }
            return;
        }

        var resetButton = event.target.closest('[data-reset-user]');
        if (resetButton) {
            openResetModal(resetButton);
            return;
        }

        if (event.target.closest('#confirmUserAction') && pendingForm) {
            var form = pendingForm;
            pendingForm = null;
            window.closeAdminModal('modalConfirmPengguna');
            form.submit();
        }
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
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
        var page = document.querySelector('.admin-users-page');
        if (!page) {
            return;
        }

        var addJurusan = document.getElementById('studentAddJurusan');
        var addProdi = document.getElementById('studentAddProdi');
        var editJurusan = document.getElementById('studentEditJurusan');
        var editProdi = document.getElementById('studentEditProdi');
        var addSemester = document.getElementById('studentAddSemester');
        var addClass = document.getElementById('studentAddClass');
        var addCollaboration = document.getElementById('studentAddCollaboration');
        var editSemester = document.getElementById('editUserSemester');
        var editClass = document.getElementById('editUserClass');
        var editCollaboration = document.getElementById('editStudentCollaboration');

        setupStaffAssignmentFilter();
        setupLecturerPositionOptions();
        setupLecturerAffiliations();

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
            var initialEditOption = editProdi.options[editProdi.selectedIndex];
            if (initialEditOption && initialEditOption.value) {
                editJurusan.value = initialEditOption.getAttribute('data-jurusan-id') || '';
                filterStudentProdis(editJurusan, editProdi, initialEditOption.value);
            }
            editJurusan.addEventListener('change', function () {
                filterStudentProdis(editJurusan, editProdi, '');
                updateStudentClasses(editSemester, editClass, '', editProdi, editCollaboration);
            });
        }

        var formMode = page.getAttribute('data-form-mode');
        if (formMode === 'add' && document.getElementById('modalAddUser')) {
            window.openAdminModal('modalAddUser');
        } else if (formMode === 'edit' && document.getElementById('modalEditUser')) {
            window.openAdminModal('modalEditUser');
        } else if (formMode === 'reset' && document.getElementById('modalResetPassword')) {
            var resetForm = document.getElementById('formResetPassword');
            var resetId = resetForm ? resetForm.querySelector('input[name="id"]').value : '';
            if (resetForm && resetId) {
                resetForm.action = appUrl('/admin/pengguna/' + encodeURIComponent(resetId) + '/reset-password');
            }
            window.openAdminModal('modalResetPassword');
        }
    });
})();
