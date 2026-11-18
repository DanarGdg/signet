/**
 * SIGNET Master Admin — Program Studi JS
 * Vanilla IIFE. Modal ubah prodi.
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
        if (parent) { parent.value = data.parent_id || ''; }
        if (name) { name.value = data.name || ''; }
        if (code) { code.value = data.code || ''; }
        if (degree) { degree.value = data.degree_level || 'D4'; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalEditProdi');
        }
    };
})();
