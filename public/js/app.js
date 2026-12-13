/**
 * SIGNET — Global JavaScript Utilities
 */
(function () {
    'use strict';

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

        // 3. Modal Helpers (delegasi ke SignetModal; jangan menimpa kontrak modal.js)
        if (typeof window.openModal !== 'function') {
            window.openModal = function (modalId) {
                if (window.SignetModal && typeof window.SignetModal.open === 'function') {
                    window.SignetModal.open(modalId);
                    return;
                }
                const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
                if (modal) {
                    modal.style.display = 'flex';
                    modal.classList.add('active');
                    document.body.classList.add('modal-open');
                }
            };
        }

        if (typeof window.closeModal !== 'function') {
            window.closeModal = function (modalId) {
                if (window.SignetModal && typeof window.SignetModal.close === 'function') {
                    window.SignetModal.close(modalId);
                    return;
                }
                const modal = typeof modalId === 'string' ? document.getElementById(modalId) : modalId;
                if (modal) {
                    modal.style.display = 'none';
                    modal.classList.remove('active');
                    if (!document.querySelector('.modal-overlay.active, .staff-modal-backdrop.active')) {
                        document.body.classList.remove('modal-open');
                    }
                }
            };
        }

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
                <p id="globalLoadingMessage" style="font-size: 15px; font-weight: 600; margin: 0; letter-spacing: 0.02em;"></p>
                <p style="font-size: 12px; color: rgba(255, 255, 255, 0.75); margin: 0;">Mohon jangan menutup atau memuat ulang halaman.</p>
            `;
            document.body.appendChild(overlay);
        }
        const msgEl = document.getElementById('globalLoadingMessage');
        if (msgEl) msgEl.textContent = String(message ?? '');
        overlay.classList.add('active');
    };

    window.hideLoading = function() {
        const overlay = document.getElementById('globalLoadingOverlay');
        if (overlay) {
            overlay.classList.remove('active');
        }
    };

    // Helper base_url global
    function getAppBaseUrl() {
        const meta = document.querySelector('meta[name="base-url"]');
        const raw = meta ? (meta.getAttribute('content') || '') : (window.SIGNET_BASE_URL || '');
        return raw.replace(/\/$/, '');
    }

    function buildAppUrl(path) {
        if (/^https?:\/\//i.test(String(path || ''))) {
            return String(path);
        }
        const normalized = String(path || '').startsWith('/') ? String(path) : `/${String(path || '')}`;
        return `${getAppBaseUrl()}${normalized}`;
    }
    window.buildAppUrl = buildAppUrl;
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

    function updateNotificationBadge(unreadCount) {
        const badge = document.getElementById('notifBadge');
        if (!badge) return;
        const count = Number(unreadCount) || 0;
        badge.textContent = '';
        badge.style.display = count > 0 ? 'block' : 'none';
        const wrapper = typeof badge.closest === 'function' ? badge.closest('.topbar-notification') : null;
        if (wrapper) {
            wrapper.setAttribute('title', count > 0 ? `${count} notifikasi belum dibaca` : 'Notifikasi');
        }
    }

    window.loadNotificationCount = async function() {
        try {
            const res = await fetch(buildAppUrl('/api/notifications'), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!res.ok) return;
            const data = await res.json();
            updateNotificationBadge(data.unread_count);
        } catch (e) {
            // Silently fail for background check
        }
    };

    window.markNotificationRead = async function(notificationId, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const id = Number(notificationId || 0);
        if (!id) return false;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(buildAppUrl(`/api/notifications/${encodeURIComponent(id)}/read`), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });
            if (res.ok) {
                const data = await res.json().catch(() => ({}));
                if (typeof data.unread_count !== 'undefined') {
                    updateNotificationBadge(data.unread_count);
                }
                if (event) {
                    fetchNotificationsList();
                }
                return true;
            }
        } catch (e) {
            console.error(e);
        }
        return false;
    };

    window.handleNotificationItemClick = async function(event, notificationId, targetUrl, isRead) {
        if (event && (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button === 1)) {
            if (!isRead) {
                window.markNotificationRead(notificationId);
            }
            return true;
        }
        if (event) {
            event.preventDefault();
        }
        if (!isRead) {
            await window.markNotificationRead(notificationId);
        }
        if (targetUrl) {
            window.location.href = targetUrl;
        } else {
            fetchNotificationsList();
        }
        return false;
    };

    window.fetchNotificationsList = async function() {
        const container = document.getElementById('notifListContainer');
        if (!container) return;

        try {
            const res = await fetch(buildAppUrl('/api/notifications'), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            if (!res.ok) throw new Error('Gagal memuat notifikasi');
            const data = await res.json();

            updateNotificationBadge(data.unread_count);

            if (!data.notifications || data.notifications.length === 0) {
                container.innerHTML = `
                    <div style="padding: 24px; text-align: center; color: var(--text-muted); font-size: 13px;">
                        Tidak ada notifikasi baru
                    </div>
                `;
                return;
            }

            container.innerHTML = data.notifications.map(n => {
                const notifId = Number(n.id || 0);
                const isRead = Number(n.is_read) === 1 || n.is_read === true;
                const targetUrl = n.target_url ? String(n.target_url) : '';
                const safeTargetUrl = escapeHtml(targetUrl);
                const bgColor = isRead ? '#FFFFFF' : '#F0F9FC';
                const titleWeight = isRead ? '500' : '700';

                const headerHtml = `
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                        <span style="font-size: 13px; font-weight: ${titleWeight}; color: var(--text-primary);">${escapeHtml(n.title || 'Notifikasi')}</span>
                        ${!isRead ? '<span style="width: 8px; height: 8px; background: #0C7D9E; border-radius: 50%; flex-shrink: 0; margin-top: 4px;"></span>' : ''}
                    </div>
                    <p style="font-size: 12px; color: var(--text-secondary); margin: 4px 0 6px; line-height: 1.4;">${escapeHtml(n.message || '')}</p>
                `;

                const bodyLinkHtml = targetUrl
                    ? `<a href="${safeTargetUrl}" class="notif-item-link" onclick="return handleNotificationItemClick(event, ${notifId}, this.getAttribute('href'), ${isRead ? 'true' : 'false'})" style="display: block; text-decoration: none; color: inherit;">${headerHtml}</a>`
                    : `<div>${headerHtml}</div>`;

                const actionRowHtml = `
                    <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: 4px;">
                        <span style="font-size: 11px; color: var(--text-muted);">${escapeHtml(n.created_at || '')}</span>
                        <div style="display: inline-flex; align-items: center; gap: 10px;">
                            ${targetUrl ? `<a href="${safeTargetUrl}" onclick="return handleNotificationItemClick(event, ${notifId}, this.getAttribute('href'), ${isRead ? 'true' : 'false'})" style="font-size: 11px; font-weight: 600; color: var(--primary); text-decoration: none;">Lihat Detail</a>` : ''}
                            ${!isRead ? `<button type="button" onclick="markNotificationRead(${notifId}, event)" style="background: none; border: none; padding: 0; font-size: 11px; font-weight: 600; color: #5B6B82; cursor: pointer;">Tandai dibaca</button>` : ''}
                        </div>
                    </div>
                `;

                return `
                    <div class="notif-item ${isRead ? 'is-read' : 'is-unread'}" data-notif-id="${notifId}" style="padding: 12px 16px; border-bottom: 1px solid var(--stroke); background: ${bgColor}; transition: background 0.2s;">
                        ${bodyLinkHtml}
                        ${actionRowHtml}
                    </div>
                `;
            }).join('');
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
            const res = await fetch(buildAppUrl('/api/notifications/read-all'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });
            if (res.ok) {
                updateNotificationBadge(0);
                fetchNotificationsList();
            }
        } catch (e) {
            console.error(e);
        }
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }
})();
