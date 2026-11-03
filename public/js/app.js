/**
 * SIGNET — Global JavaScript Utilities
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar Toggle
    const toggleBtn = document.querySelector('.sidebar-toggle-btn');
    const sidebar = document.querySelector('.sidebar');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });

        // Tutup sidebar saat klik di luar area mobile
        document.addEventListener('click', function (e) {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target) && sidebar.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
        });
    }

    // 2. Auto-hide Flash Alerts setelah 5 detik
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function () {
                alert.remove();
            }, 500);
        }, 5000);
    });

    // 3. Modal Helpers
    window.openModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('active');
        }
    };

    window.closeModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
        }
    };

    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) {
                overlay.classList.remove('active');
            }
        });
    });

    // 4. Sidebar Accordion Toggle
    window.toggleSidebarSubmenu = function (submenuId) {
        const submenu = document.getElementById(submenuId);
        if (!submenu) return;
        const parentItem = submenu.closest('.sidebar-accordion');
        const isOpen = submenu.style.display === 'block';

        if (isOpen) {
            submenu.style.display = 'none';
            if (parentItem) parentItem.classList.remove('open');
        } else {
            submenu.style.display = 'block';
            if (parentItem) parentItem.classList.add('open');
        }
    };

    // 5. Navbar User Dropdown Toggle
    window.toggleUserDropdown = function (event) {
        if (event) event.stopPropagation();
        const container = document.querySelector('.topbar-user-dropdown-container');
        if (container) {
            container.classList.toggle('open');
        }
    };

    // Tutup dropdown jika klik di luar
    document.addEventListener('click', function (e) {
        const dropdownContainer = document.querySelector('.topbar-user-dropdown-container');
        if (dropdownContainer && !dropdownContainer.contains(e.target)) {
            dropdownContainer.classList.remove('open');
        }
    });
});
