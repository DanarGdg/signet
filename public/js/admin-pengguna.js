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
        setValue('editUserClass', user.class_name);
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
        var unitSelect = document.getElementById('staffAddUnit');
        if (!categorySelect || !jurusanGroup || !jurusanSelect || !unitSelect) {
            return;
        }

        function updateUnits() {
            var category = categorySelect.value;
            var selectedJurusan = jurusanSelect.value;
            var selectedUnit = unitSelect.value;
            var isProdiAdmin = category === 'Admin Prodi';

            jurusanGroup.hidden = !isProdiAdmin;
            jurusanSelect.disabled = !isProdiAdmin;
            jurusanSelect.required = isProdiAdmin;
            if (!isProdiAdmin) {
                jurusanSelect.value = '';
            }

            var hasAvailableUnit = false;
            Array.prototype.forEach.call(unitSelect.options, function (option) {
                if (!option.value) {
                    return;
                }

                var matches = false;
                if (category === 'Admin Jurusan') {
                    matches = option.getAttribute('data-available-admin-jurusan') === '1';
                } else if (isProdiAdmin) {
                    matches = option.getAttribute('data-available-admin-prodi') === '1'
                        && option.getAttribute('data-parent-id') === selectedJurusan;
                } else if (category === 'Admin Keuangan') {
                    matches = true;
                }

                option.hidden = !matches;
                option.disabled = !matches;
                if (matches && String(option.value) === String(selectedUnit)) {
                    hasAvailableUnit = true;
                }
            });

            unitSelect.value = hasAvailableUnit ? selectedUnit : '';
            unitSelect.disabled = category === '';
            var placeholder = unitSelect.options[0];
            if (placeholder) {
                placeholder.textContent = category === 'Admin Jurusan'
                    ? 'Pilih Jurusan yang tersedia'
                    : (isProdiAdmin ? 'Pilih Program Studi yang tersedia' : 'Pilih unit kerja');
            }
        }

        categorySelect.addEventListener('change', updateUnits);
        jurusanSelect.addEventListener('change', updateUnits);
        updateUnits();
    }

    function setupLecturerPositionOptions() {
        var unitSelect = document.getElementById('addDosenUnit');
        var positionSelect = document.getElementById('addDosenPosition');
        if (!unitSelect || !positionSelect) {
            return;
        }

        function updateOptions() {
            var unit = unitSelect.options[unitSelect.selectedIndex];
            var unitType = unit ? unit.getAttribute('data-unit-type') : '';
            var selectedPosition = positionSelect.value;
            var selectedPositionAvailable = false;

            Array.prototype.forEach.call(positionSelect.options, function (option) {
                var slot = option.getAttribute('data-slot');
                var matches = !slot || (
                    unitType === option.getAttribute('data-unit-type')
                    && unit.getAttribute('data-has-' + slot) === '0'
                );
                option.hidden = !matches;
                option.disabled = !matches;
                if (matches && option.value === selectedPosition) {
                    selectedPositionAvailable = true;
                }
            });

            if (!selectedPositionAvailable) {
                positionSelect.value = 'Dosen Pengajar';
            }
        }

        unitSelect.addEventListener('change', updateOptions);
        updateOptions();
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

        setupStaffAssignmentFilter();
        setupLecturerPositionOptions();

        if (addJurusan && addProdi) {
            filterStudentProdis(addJurusan, addProdi, addProdi.value);
            addJurusan.addEventListener('change', function () {
                filterStudentProdis(addJurusan, addProdi, '');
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
