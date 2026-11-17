/**
 * SIGNET Master Admin — Jurusan dan Prodi JS
 * Vanilla IIFE. Menangani debounce pencarian dan pengisian modal ubah.
 */
(function () {
    'use strict';

    var debounceTimer = null;

    window.debounceFilterJurusan = function () {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            var form = document.getElementById('filterJurusanForm');
            if (form) {
                form.submit();
            }
        }, 400);
    };

    window.editJurusan = function (data) {
        var form = document.getElementById('formEditJurusan');
        if (!form || !data) {
            return;
        }

        form.action = (window.SIGNET_BASE_URL || '') + '/admin/jurusan/' + data.id + '/update';

        var nameInput = document.getElementById('editJurusanName');
        var codeInput = document.getElementById('editJurusanCode');
        var formatInput = document.getElementById('editJurusanFormat');

        if (nameInput) { nameInput.value = data.name || ''; }
        if (codeInput) { codeInput.value = data.code || ''; }
        if (formatInput) { formatInput.value = data.letter_format || ''; }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalEditJurusan');
        }
    };
})();
