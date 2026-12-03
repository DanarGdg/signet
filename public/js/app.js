/**
 * SIGNET — Global JavaScript Utilities
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar Toggle, Backdrop & Scroll Lock
    const toggleBtn = document.querySelector('.sidebar-toggle-btn');
    const sidebar = document.querySelector('.sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    window.openMobileSidebar = function () {
        if (!sidebar) return;
        sidebar.classList.add('open');
        if (backdrop) backdrop.classList.add('active');
        document.body.classList.add('sidebar-open');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
    };

    window.closeMobileSidebar = function () {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('active');
        document.body.classList.remove('sidebar-open');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    };

    window.toggleMobileSidebar = function () {
        if (!sidebar) return;
        if (sidebar.classList.contains('open')) {
            window.closeMobileSidebar();
        } else {
            window.openMobileSidebar();
        }
    };

    if (toggleBtn && sidebar) {
        toggleBtn.setAttribute('aria-expanded', 'false');
        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            window.toggleMobileSidebar();
        });

        // Tutup sidebar saat klik di luar area mobile
        document.addEventListener('click', function (e) {
            if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target) && sidebar.classList.contains('open')) {
                window.closeMobileSidebar();
            }
        });

        // Tutup sidebar saat menekan tombol Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && sidebar.classList.contains('open')) {
                window.closeMobileSidebar();
            }
        });

        // Tutup sidebar saat memilih tautan menu pada viewport mobile (kecuali toggle submenu/accordion)
        sidebar.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', function () {
                const href = (link.getAttribute('href') || '').trim();
                const onclickAttr = link.getAttribute('onclick') || '';
                const isSubmenuToggle =
                    href === '#' ||
                    href.startsWith('javascript:') ||
                    onclickAttr.includes('toggleSidebarSubmenu');

                if (isSubmenuToggle) {
                    return;
                }

                if (window.innerWidth <= 992 && sidebar.classList.contains('open')) {
                    window.closeMobileSidebar();
                }
            });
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

        const notifContainer = document.querySelector('.topbar-notification');
        const notifDropdown = document.getElementById('notifDropdown');
        if (notifDropdown && notifContainer && !notifContainer.contains(e.target)) {
            notifDropdown.style.display = 'none';
        }
    });

    // Inisialisasi polling badge notifikasi jika elemen lonceng ada
    if (document.getElementById('notifBadge')) {
        loadNotificationCount();
    }
});

// Kontrol Global Loading Overlay
window.showLoading = function(message = 'Memproses berkas dokumen...') {
    let overlay = document.getElementById('globalLoadingOverlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'globalLoadingOverlay';
        overlay.className = 'signet-loading-overlay';
        overlay.innerHTML = `
            <div class="signet-spinner-large"></div>
            <p id="globalLoadingMessage" style="font-size: 15px; font-weight: 600; margin: 0; letter-spacing: 0.02em;">${message}</p>
            <p style="font-size: 12px; color: rgba(255, 255, 255, 0.75); margin: 0;">Mohon jangan menutup atau memuat ulang halaman.</p>
        `;
        document.body.appendChild(overlay);
    } else {
        const msgEl = document.getElementById('globalLoadingMessage');
        if (msgEl) msgEl.textContent = message;
    }
    overlay.classList.add('active');
};

window.hideLoading = function() {
    const overlay = document.getElementById('globalLoadingOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
};

// Kontrol Toggle Sidebar Mobile
window.toggleMobileSidebar = function() {
    const sidebar = document.querySelector('.sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar) sidebar.classList.toggle('open');
    if (backdrop) backdrop.classList.toggle('active');
};

window.closeMobileSidebar = function() {
    const sidebar = document.querySelector('.sidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('active');
};

// Kontrol Dropdown Notifikasi Topbar
window.toggleNotificationDropdown = function(event) {
    if (event) event.stopPropagation();
    const dropdown = document.getElementById('notifDropdown');
    if (!dropdown) return;

    const isVisible = dropdown.style.display === 'block';
    if (isVisible) {
        dropdown.style.display = 'none';
    } else {
        dropdown.style.display = 'block';
        fetchNotificationsList();
    }
};

window.loadNotificationCount = async function() {
    try {
        const res = await fetch('/api/notifications');
        if (!res.ok) return;
        const data = await res.json();
        const badge = document.getElementById('notifBadge');
        if (badge) {
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count > 9 ? '9+' : data.unread_count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        }
    } catch (e) {
        // Silently fail for background check
    }
};

window.fetchNotificationsList = async function() {
    const container = document.getElementById('notifListContainer');
    if (!container) return;

    try {
        const res = await fetch('/api/notifications');
        if (!res.ok) throw new Error('Gagal memuat notifikasi');
        const data = await res.json();

        const badge = document.getElementById('notifBadge');
        if (badge) {
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count > 9 ? '9+' : data.unread_count;
                badge.style.display = 'flex';
            } else {
                badge.style.display = 'none';
            }
        }

        if (!data.notifications || data.notifications.length === 0) {
            container.innerHTML = `
                <div style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 13px;">
                    Tidak ada notifikasi baru
                </div>
            `;
            return;
        }

        container.innerHTML = data.notifications.map(n => `
            <div style="padding: 12px 16px; border-bottom: 1px solid var(--stroke); background: ${n.is_read ? '#FFFFFF' : '#F0F9FC'}; transition: background 0.2s;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <span style="font-size: 13px; font-weight: ${n.is_read ? '500' : '700'}; color: var(--text-primary);">${escapeHtml(n.title || 'Notifikasi')}</span>
                    ${!n.is_read ? '<span style="width: 8px; height: 8px; background: #0C7D9E; border-radius: 50%; flex-shrink: 0; margin-top: 4px;"></span>' : ''}
                </div>
                <p style="font-size: 12px; color: var(--text-secondary); margin: 4px 0 6px; line-height: 1.4;">${escapeHtml(n.message || '')}</p>
                <span style="font-size: 11px; color: var(--text-muted);">${escapeHtml(n.created_at || '')}</span>
            </div>
        `).join('');
    } catch (e) {
        container.innerHTML = `
            <div style="padding: 20px; text-align: center; color: var(--danger); font-size: 12px;">
                Gagal memuat daftar notifikasi.
            </div>
        `;
    }
};

window.markAllNotificationsRead = async function() {
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/api/notifications/read-all', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json'
            }
        });
        if (res.ok) {
            const badge = document.getElementById('notifBadge');
            if (badge) badge.style.display = 'none';
            fetchNotificationsList();
        }
    } catch (e) {
        console.error(e);
    }
};

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, function(m) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
    });
}

