/**
 * SIGNET Master Admin — Jabatan JS
 * Vanilla IIFE. Modal ubah jabatan dengan ringkasan dampak dokumen.
 */
(function () {
    'use strict';

    var baseUrl = window.SIGNET_BASE_URL || '';
    var debounceTimer = null;

    window.debounceFilterJabatan = function () {
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            var form = document.getElementById('filterJabatanForm');
            if (form) {
                form.submit();
            }
        }, 400);
    };

    function renderImpact(payload) {
        var box = document.getElementById('jabatanImpactBox');
        if (!box) {
            return;
        }

        box.classList.remove('is-danger');

        if (!payload || payload.status !== 'success') {
            box.textContent = 'Ringkasan dampak dokumen tidak tersedia.';
            return;
        }

        var count = payload.impact.count;
        var items = payload.impact.documents || [];

        if (count === 0) {
            box.textContent = 'Tidak ada dokumen menunggu yang terdampak. Perubahan aman dilakukan.';
            return;
        }

        box.classList.add('is-danger');

        var html = '<span class="impact-count">' + count + ' dokumen menunggu</span> akan dialihkan ke pemegang jabatan baru.';
        html += '<ul>';
        items.forEach(function (doc) {
            html += '<li><strong>' + escapeHtml(doc.code) + '</strong> — ' + escapeHtml(doc.title) +
                ' (' + escapeHtml(doc.student) + ')</li>';
        });
        html += '</ul>';

        if (count > items.length) {
            html += '<div class="admin-muted" style="margin-top:6px;">Menampilkan ' + items.length + ' dari ' + count + ' dokumen.</div>';
        }

        box.innerHTML = html;
    }

    function renderHistory(history) {
        var box = document.getElementById('jabatanHistoryBox');
        if (!box) {
            return;
        }

        if (!history || history.length === 0) {
            box.innerHTML = '<span class="admin-muted">Belum ada riwayat perubahan.</span>';
            return;
        }

        var html = '';
        history.forEach(function (item) {
            html += '<div class="admin-history-item">';
            html += '<strong>' + escapeHtml(item.date || '-') + '</strong><br>';
            html += escapeHtml(item.previous || '-') + ' &rarr; ' + escapeHtml(item.new || '-');
            html += ' &middot; status ' + escapeHtml(item.status || '-');
            html += ' &middot; ' + Number(item.affected || 0) + ' dokumen terdampak';
            if (item.notes) {
                html += '<div class="admin-muted" style="margin-top:4px;">' + escapeHtml(item.notes) + '</div>';
            }
            html += '</div>';
        });

        box.innerHTML = html;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    window.openUbahJabatan = function (data) {
        var form = document.getElementById('formUbahJabatan');
        if (!form || !data) {
            return;
        }

        form.action = baseUrl + '/admin/jabatan/' + data.id + '/update';

        var name = document.getElementById('ubahJabatanName');
        var unit = document.getElementById('ubahJabatanUnit');
        var lecturer = document.getElementById('ubahJabatanLecturer');
        var status = document.getElementById('ubahJabatanStatus');
        var start = document.getElementById('ubahJabatanStart');
        var end = document.getElementById('ubahJabatanEnd');
        var current = document.getElementById('ubahJabatanCurrent');
        var holder = document.getElementById('ubahJabatanCurrentHolder');
        var impactBox = document.getElementById('jabatanImpactBox');

        if (name) { name.value = data.name || ''; }
        if (unit) { unit.value = data.academic_unit_id || ''; }
        if (lecturer) { lecturer.value = data.lecturer_id || ''; }
        if (status) { status.value = data.status || 'definitif'; }
        if (start) { start.value = data.start_date || ''; }
        if (end) { end.value = data.end_date || ''; }

        if (current) {
            current.textContent = (data.name || '-') + ' · ' + (data.unit_name || '-');
        }
        if (holder) {
            holder.textContent = data.lecturer_name || 'Belum ada pemegang';
        }
        if (impactBox) {
            impactBox.textContent = 'Memuat ringkasan dampak dokumen...';
        }

        if (typeof window.openAdminModal === 'function') {
            window.openAdminModal('modalUbahJabatan');
        }

        fetch(baseUrl + '/admin/jabatan/' + data.id + '/impact', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (response) { return response.json(); })
            .then(function (payload) {
                renderImpact(payload);
                renderHistory(payload.history || []);
            })
            .catch(function () {
                if (impactBox) {
                    impactBox.textContent = 'Gagal memuat ringkasan dampak dokumen.';
                }
            });
    };
})();
