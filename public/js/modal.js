/**
 * SIGNET — Accessible Modal Dialog Manager
 */
(function () {
    'use strict';

    window.SignetModal = {
        open(modalId) {
            const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
            if (!modal) return;

            modal.style.display = 'flex';
            modal.classList.add('active');
            document.body.classList.add('modal-open');

            // Focus first input or button
            setTimeout(() => {
                const focusable = modal.querySelector('input:not([type="hidden"]), button:not(.modal-close), textarea, [tabindex="0"]');
                if (focusable) focusable.focus();
            }, 100);

            // Dispatch open event
            modal.dispatchEvent(new CustomEvent('modal:opened'));
        },

        close(modalId) {
            const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
            if (!modal) return;

            modal.style.display = 'none';
            modal.classList.remove('active');

            // Check if any other modal is active
            if (!document.querySelector('.modal-overlay.active, .staff-modal-backdrop.active')) {
                document.body.classList.remove('modal-open');
            }

            // Dispatch close event
            modal.dispatchEvent(new CustomEvent('modal:closed'));
        }
    };

    window.openModal = function (modalId) {
        window.SignetModal.open(modalId);
    };
    window.closeModal = function (modalId) {
        window.SignetModal.close(modalId);
    };

    document.addEventListener('DOMContentLoaded', function () {
        // Backdrop click & [data-dismiss="modal"] delegation
        document.addEventListener('click', function (e) {
            if (e.target.classList && (e.target.classList.contains('modal-overlay') || e.target.classList.contains('staff-modal-backdrop'))) {
                if (!e.target.hasAttribute('data-backdrop-static')) {
                    window.SignetModal.close(e.target);
                }
                return;
            }

            const dismissBtn = e.target.closest ? e.target.closest('[data-dismiss="modal"]') : null;
            if (dismissBtn) {
                const modal = dismissBtn.closest('.modal-overlay, .staff-modal-backdrop');
                if (modal) window.SignetModal.close(modal);
            }
        });

        // Escape key: tutup modal aktif teratas (.modal-overlay atau .staff-modal-backdrop)
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const activeModals = document.querySelectorAll('.modal-overlay.active, .staff-modal-backdrop.active');
                const activeModal = activeModals.length > 0 ? activeModals[activeModals.length - 1] : null;
                if (activeModal && !activeModal.hasAttribute('data-backdrop-static')) {
                    window.SignetModal.close(activeModal);
                }
            }
        });
    });
})();

