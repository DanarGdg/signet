/**
 * SIGNET Master Admin — Pengguna JS
 * Vanilla IIFE. Filter debounce, modal ubah, sinkronisasi afiliasi dosen.
 */
(function () {
    'use strict';

    var baseUrl = window.SIGNET_BASE_URL || '';
    var debounceTimer = null;

    window.debounceFilterPengguna = function () {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            var form = document.getElementById('filterPenggunaForm');
            if (form) {
                form.submit();
            }
        }, 400);
    };

    window.editPengguna = function (data) {
        var form = document.getElementById('formEditPengguna');
        if (!form || !data) {
            return;
        }

        form.action = baseUrl + '/admin/pengguna/' + data.id + '/update';

        var name = document.getElementById('editUserName');
        var email = document.getElementById('editUserEmail');
        var phone = document.getElementById('editUserPhone');

        if (name) { name.value = data.name || ''; }
        if (email) { email.value = data.email || ''; }
        if (phone) { phone.value = data.phone || ''; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalEditPengguna');
        }
    };

    document.addEventListener('DOMContentLoaded', function () {
        var lecturerSelect = document.getElementById('afiliasiLecturer');
        var primarySelect = document.getElementById('afiliasiPrimary');
        var affForm = document.getElementById('formAfiliasiDosen');

        if (lecturerSelect) {
            lecturerSelect.addEventListener('change', function () {
                var option = lecturerSelect.options[lecturerSelect.selectedIndex];
                var unitId = option ? option.getAttribute('data-unit') : '';

                if (!unitId) {
                    return;
                }

                if (primarySelect) {
                    primarySelect.value = unitId;
                }

                var checkbox = affForm
                    ? affForm.querySelector('input[name="affiliation_unit_ids[]"][value="' + unitId + '"]')
                    : null;

                if (checkbox) {
                    checkbox.checked = true;
                }
            });
        }

        if (affForm) {
            affForm.addEventListener('submit', function (event) {
                var checked = affForm.querySelectorAll('input[name="affiliation_unit_ids[]"]:checked');
                if (checked.length === 0) {
                    event.preventDefault();
                    window.alert('Pilih minimal satu unit afiliasi untuk dosen.');
                }
            });
        }
    });
})();
