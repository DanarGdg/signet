/**
 * SIGNET Master Admin — Global Scripts
 * Reusable modal and interaction helpers
 */
(function () {
    'use strict';

    window.openAdminModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeAdminModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    };

    // Close on backdrop click
    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('admin-modal-backdrop')) {
            e.target.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    // Close on Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.admin-modal-backdrop.show').forEach(function (modal) {
                modal.classList.remove('show');
            });
            document.body.style.overflow = '';
        }
    });
})();
