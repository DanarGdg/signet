/**
 * SIGNET Master Admin — Program Studi JS
 * Vanilla IIFE. Modal ubah prodi.
 */
(function () {
    'use strict';

    const baseUrl = window.SIGNET_BASE_URL || '';

    window.editProdi = function (data) {
        const form = document.getElementById('formEditProdi');
        if (!form || !data) {
            return;
        }

        form.action = baseUrl + '/admin/prodi/' + data.id + '/update';

        const parent = document.getElementById('editProdiParent');
        const name = document.getElementById('editProdiName');
        const code = document.getElementById('editProdiCode');
        const degree = document.getElementById('editProdiDegree');
        if (parent) { parent.value = data.parent_id || ''; }
        if (name) { name.value = data.name || ''; }
        if (code) { code.value = data.code || ''; }
        if (degree) { degree.value = data.degree_level || 'D4'; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalEditProdi');
        }
    };
})();
