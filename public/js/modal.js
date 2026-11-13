/**
 * SIGNET — Accessible Modal Dialog Manager
 */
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

window.openModal = window.SignetModal.open;
window.closeModal = window.SignetModal.close;

document.addEventListener('DOMContentLoaded', function () {
    // Backdrop click
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('modal-overlay') || e.target.classList.contains('staff-modal-backdrop')) {
            if (!e.target.hasAttribute('data-backdrop-static')) {
                window.SignetModal.close(e.target);
            }
        }
    });

    // Close buttons
    document.querySelectorAll('[data-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function () {
            const modal = this.closest('.modal-overlay');
            if (modal) window.SignetModal.close(modal);
        });
    });

    // Escape key
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const activeModal = document.querySelector('.modal-overlay.active');
            if (activeModal && !activeModal.hasAttribute('data-backdrop-static')) {
                window.SignetModal.close(activeModal);
            }
        }
    });
});

