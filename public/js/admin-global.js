/**
 * SIGNET Master Admin — Global Scripts
 * Reusable modal and interaction helpers
 */
(function () {
    'use strict';

    const baseMeta = document.querySelector('meta[name="base-url"]');
    window.SIGNET_BASE_URL = baseMeta ? (baseMeta.getAttribute('content') || '') : '';
    window.SIGNET_CSRF = (function () {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        return csrfMeta ? (csrfMeta.getAttribute('content') || '') : '';
    })();

    function syncAdminModalBodyOverflow() {
        const openModals = document.querySelectorAll('.admin-modal-backdrop.show');
        document.body.style.overflow = openModals.length === 0 ? '' : 'hidden';
    }

    window.openAdminModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            syncAdminModalBodyOverflow();
        }
    };

    window.closeAdminModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            syncAdminModalBodyOverflow();
        }
    };

    // Close on backdrop click
    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('admin-modal-backdrop')) {
            e.target.classList.remove('show');
            syncAdminModalBodyOverflow();
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.admin-modal-backdrop.show').forEach(function (modal) {
                modal.classList.remove('show');
            });
            syncAdminModalBodyOverflow();
        }
    });
})();
