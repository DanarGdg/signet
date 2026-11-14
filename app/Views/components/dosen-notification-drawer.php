<div id="dosenNotifOverlay" class="dosen-notif-overlay" hidden onclick="closeDosenNotificationDrawer()">
    <aside id="dosenNotifDrawer" class="dosen-notif-drawer" role="dialog" aria-modal="true" aria-labelledby="dosenNotifTitle" tabindex="-1" onclick="event.stopPropagation()">
        <header class="dosen-notif-header">
            <div class="dosen-notif-title-row">
                <h2 id="dosenNotifTitle">Notifikasi</h2>
                <button type="button" class="dosen-notif-mark-all" onclick="markDosenNotificationsRead()">Tandai semua dibaca</button>
            </div>
            <div class="dosen-notif-tabs" role="tablist" aria-label="Filter notifikasi">
                <button type="button" class="is-active" role="tab" aria-selected="true" data-notif-filter="all" onclick="filterDosenNotifications('all')">Semua <span id="dosenNotifAllCount">0</span></button>
                <button type="button" role="tab" aria-selected="false" data-notif-filter="unread" onclick="filterDosenNotifications('unread')">Belum dibaca <span id="dosenNotifUnreadCount">0</span></button>
            </div>
        </header>
        <div id="dosenNotifList" class="dosen-notif-list" aria-live="polite">
            <div class="dosen-notif-loading">Memuat notifikasi...</div>
        </div>
        <footer class="dosen-notif-footer"><span id="dosenNotifFooterText">Menampilkan notifikasi terbaru</span></footer>
    </aside>
</div>
