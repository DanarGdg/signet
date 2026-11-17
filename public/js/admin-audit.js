/**
 * SIGNET Master Admin — Log Audit JS
 * Vanilla IIFE. Debounce filter dan modal detail log.
 */
(function () {
    'use strict';

    var debounceTimer = null;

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

        var normalized = String(value).replace(' ', 'T');
        var date = new Date(normalized);

        if (isNaN(date.getTime())) {
            return String(value);
        }

        var months = window.SIGNET_AUDIT_MONTHS || {};
        var monthLabel = months[date.getMonth() + 1] || '';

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
            var form = document.getElementById('filterAuditForm');
            if (form) {
                form.submit();
            }
        }, 400);
    };

    window.openAuditDetail = function (log) {
        if (!log) {
            return;
        }

        var roles = window.SIGNET_AUDIT_ROLES || {};
        var roleKey = log.role || 'sistem';
        var roleLabel = roles[roleKey] || roleKey.replace(/_/g, ' ');

        var userName = log.user_name || 'Sistem';
        var email = log.email && log.email !== '' ? ' (' + log.email + ')' : '';

        var unit = '-';
        if (log.unit_name) {
            unit = log.unit_name + (log.unit_code ? ' (' + log.unit_code + ')' : '');
        }

        var setText = function (id, value) {
            var el = document.getElementById(id);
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

        var actionEl = document.getElementById('auditDetailAction');
        if (actionEl) {
            actionEl.innerHTML = '<span class="admin-code">' + escapeHtml(log.action || '-') + '</span>';
        }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalDetailAudit');
        }
    };
})();
