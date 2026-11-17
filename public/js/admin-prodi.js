/**
 * SIGNET Master Admin — Program Studi JS
 * Vanilla IIFE. Modal ubah prodi dan kelola pemetaan admin prodi.
 */
(function () {
    'use strict';

    var baseUrl = window.SIGNET_BASE_URL || '';

    window.editProdi = function (data) {
        var form = document.getElementById('formEditProdi');
        if (!form || !data) {
            return;
        }

        form.action = baseUrl + '/admin/prodi/' + data.id + '/update';

        var parent = document.getElementById('editProdiParent');
        var name = document.getElementById('editProdiName');
        var code = document.getElementById('editProdiCode');
        var degree = document.getElementById('editProdiDegree');
        var admin = document.getElementById('editProdiAdmin');

        if (parent) { parent.value = data.parent_id || ''; }
        if (name) { name.value = data.name || ''; }
        if (code) { code.value = data.code || ''; }
        if (degree) { degree.value = data.degree_level || 'D4'; }
        if (admin) { admin.value = data.admin_user_id || ''; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalEditProdi');
        }
    };

    window.openPemetaanProdi = function (prodiId, prodiName, adminUserId) {
        var idInput = document.getElementById('pemetaanProdiId');
        var nameEl = document.getElementById('pemetaanProdiName');
        var adminSelect = document.getElementById('pemetaanAdminUser');

        if (idInput) { idInput.value = prodiId; }
        if (nameEl) { nameEl.textContent = prodiName || '-'; }
        if (adminSelect) { adminSelect.value = adminUserId || ''; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalPemetaanProdi');
        }
    };
})();
