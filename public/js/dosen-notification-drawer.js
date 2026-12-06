(function () {
    const overlay = document.getElementById('dosenNotifOverlay');
    const list = document.getElementById('dosenNotifList');
    if (!overlay || !list) return;

    let notifications = [];
    let activeFilter = 'all';
    let loading = false;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    })[char]);

    const dateOf = (value) => {
        const text = String(value ?? '').trim();
        if (!text) return null;
        const date = new Date(text.includes('T') ? text : text.replace(' ', 'T'));
        return Number.isNaN(date.getTime()) ? null : date;
    };

    const dayKey = (date) => `${date.getFullYear()}-${date.getMonth()}-${date.getDate()}`;
    const getGroup = (date) => {
        if (!date) return 'Sebelumnya';
        const now = new Date();
        const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        const yesterday = new Date(today);
        yesterday.setDate(yesterday.getDate() - 1);
        if (dayKey(date) === dayKey(today)) return 'Hari ini';
        if (dayKey(date) === dayKey(yesterday)) return 'Kemarin';
        return 'Sebelumnya';
    };

    const timeLabel = (date) => date
        ? new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(date).replace(':', '.')
        : '';

    const updateCounts = () => {
        const all = document.getElementById('dosenNotifAllCount');
        const unread = document.getElementById('dosenNotifUnreadCount');
        const badge = document.getElementById('notifBadge');
        const unreadCount = notifications.filter((item) => Number(item.is_read) === 0).length;
        if (all) all.textContent = notifications.length;
        if (unread) unread.textContent = unreadCount;
        if (badge) {
            badge.textContent = '';
            badge.style.display = unreadCount > 0 ? 'block' : 'none';
            const wrapper = badge.closest('.topbar-notification');
            if (wrapper) {
                wrapper.setAttribute('title', unreadCount > 0 ? `${unreadCount} notifikasi belum dibaca` : 'Notifikasi');
            }
        }
    };

    const render = () => {
        const shown = activeFilter === 'unread'
            ? notifications.filter((item) => Number(item.is_read) === 0)
            : notifications;
        if (!shown.length) {
            list.innerHTML = `<div class="dosen-notif-empty">${activeFilter === 'unread' ? 'Tidak ada notifikasi belum dibaca.' : 'Belum ada notifikasi.'}</div>`;
            return;
        }

        const groups = new Map();
        shown.forEach((item) => {
            const date = dateOf(item.created_at);
            const group = getGroup(date);
            if (!groups.has(group)) groups.set(group, []);
            groups.get(group).push({ ...item, _date: date });
        });

        list.innerHTML = Array.from(groups.entries()).map(([group, items]) => `
            <section class="dosen-notif-group">
                <h3 class="dosen-notif-group-title">${escapeHtml(group)}</h3>
                ${items.map((item) => {
                    const unread = Number(item.is_read) === 0;
                    const isRejected = /tolak|ditolak|reject/i.test(`${item.title ?? ''} ${item.message ?? item.body ?? ''}`);
                    const documentId = Number(item.document_id || 0);
                    const action = documentId > 0
                        ? `<div class="dosen-notif-actions"><a href="/dosen/perlu-tindakan/dokumen/${encodeURIComponent(documentId)}">Tinjau</a></div>`
                        : '';
                    return `
                        <article class="dosen-notif-item ${unread ? 'is-unread' : 'is-read'}">
                            <div class="dosen-notif-item-head">
                                <div class="dosen-notif-item-title">${unread ? `<span class="dosen-notif-dot ${isRejected ? 'is-danger' : ''}" aria-hidden="true"></span>` : ''}${escapeHtml(item.title || 'Notifikasi')}</div>
                                <time class="dosen-notif-time" datetime="${escapeHtml(item.created_at || '')}">${escapeHtml(timeLabel(item._date))}</time>
                            </div>
                            <p class="dosen-notif-message">${escapeHtml(item.message || item.body || '')}</p>
                            ${action}
                        </article>`;
                }).join('')}
            </section>`).join('');
    };

    const load = async () => {
        if (loading) return;
        loading = true;
        list.innerHTML = '<div class="dosen-notif-loading">Memuat notifikasi...</div>';
        try {
            const response = await fetch('/api/notifications?limit=20', { headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('Gagal memuat notifikasi.');
            const data = await response.json();
            notifications = Array.isArray(data.notifications) ? data.notifications : [];
            updateCounts();
            render();
        } catch (error) {
            list.innerHTML = '<div class="dosen-notif-error">Gagal memuat daftar notifikasi.</div>';
        } finally {
            loading = false;
        }
    };

    window.openDosenNotificationDrawer = (event) => {
        if (event) event.stopPropagation();
        overlay.hidden = false;
        document.body.classList.add('dosen-notif-open');
        const trigger = document.getElementById('dosenNotifTrigger');
        if (trigger) trigger.setAttribute('aria-expanded', 'true');
        load();
        document.getElementById('dosenNotifDrawer')?.focus();
    };

    window.closeDosenNotificationDrawer = () => {
        overlay.hidden = true;
        document.body.classList.remove('dosen-notif-open');
        const trigger = document.getElementById('dosenNotifTrigger');
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
    };

    window.filterDosenNotifications = (filter) => {
        activeFilter = filter === 'unread' ? 'unread' : 'all';
        document.querySelectorAll('[data-notif-filter]').forEach((button) => {
            const active = button.dataset.notifFilter === activeFilter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        render();
    };

    window.markDosenNotificationsRead = async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const response = await fetch('/api/notifications/read-all', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal memperbarui notifikasi.');
            notifications = notifications.map((item) => ({ ...item, is_read: 1 }));
            updateCounts();
            render();
        } catch (error) {
            list.insertAdjacentHTML('afterbegin', '<div class="dosen-notif-error">Tidak dapat menandai notifikasi sebagai dibaca.</div>');
        }
    };

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !overlay.hidden) closeDosenNotificationDrawer();
    });
})();
