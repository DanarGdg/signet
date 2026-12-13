/**
 * SIGNET Master Admin — Log Audit JS
 * Vanilla IIFE. Debounce filter dan modal detail log.
 */
(function () {
    'use strict';

    let debounceTimer = null;

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateTime(value) {
        if (!value) {
            return '-';
        }

        const normalized = String(value).replace(' ', 'T');
        const date = new Date(normalized);

        if (isNaN(date.getTime())) {
            return String(value);
        }

        const months = window.SIGNET_AUDIT_MONTHS || {};
        const monthLabel = months[date.getMonth() + 1] || '';

        function pad(num) {
            return num < 10 ? '0' + num : String(num);
        }

        return pad(date.getDate()) + ' ' + monthLabel + ' ' + date.getFullYear() +
            ' · ' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    window.debounceFilterAudit = function () {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            const form = document.getElementById('filterAuditForm');
            if (form) {
                form.submit();
            }
        }, 400);
    };

    window.openAuditDetail = function (log) {
        if (!log) {
            return;
        }

        const roles = window.SIGNET_AUDIT_ROLES || {};
        const roleKey = log.role || 'sistem';
        const roleLabel = roles[roleKey] || roleKey.replace(/_/g, ' ');

        const userName = log.user_name || 'Sistem';
        const email = log.email && log.email !== '' ? ' (' + log.email + ')' : '';

        let unit = '-';
        if (log.unit_name) {
            unit = log.unit_name + (log.unit_code ? ' (' + log.unit_code + ')' : '');
        }

        const setText = function (id, value) {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = value;
            }
        };

        setText('auditDetailTime', formatDateTime(log.created_at));
        setText('auditDetailUser', userName + email);
        setText('auditDetailRole', roleLabel);
        setText('auditDetailUnit', unit);
        setText('auditDetailAction', log.action || '-');
        setText('auditDetailDesc', log.description || '-');
        setText('auditDetailIp', log.ip_address || '-');
        setText('auditDetailId', log.id ? '#' + log.id : '-');

        const actionEl = document.getElementById('auditDetailAction');
        if (actionEl) {
            actionEl.innerHTML = '<span class="admin-code">' + escapeHtml(log.action || '-') + '</span>';
        }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalDetailAudit');
        }
    };
})();
