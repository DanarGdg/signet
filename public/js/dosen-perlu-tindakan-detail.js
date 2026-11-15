(function () {
    'use strict';
    var overlays = Array.prototype.slice.call(document.querySelectorAll('.dptd-modal'));
    var activeModal = null;
    var previousFocus = null;
    var pinForm = document.querySelector('.dptd-pin-form');
    var pinFields = Array.prototype.slice.call(document.querySelectorAll('.dptd-pin'));
    var pinValue = document.getElementById('dptd-pin-value');
    var pinError = document.querySelector('.dptd-form-error');
    var pinSubmit = document.getElementById('dptd-pin-submit');
    var successOverlay = document.getElementById('dptd-success');

    function closeModal(restore) {
        if (!activeModal) return;
        activeModal.classList.remove('is-open');
        activeModal.setAttribute('aria-hidden', 'true');
        activeModal = null;
        document.body.classList.remove('modal-open');
        if (restore !== false && previousFocus && previousFocus.focus) previousFocus.focus();
    }

    function openModal(name, trigger) {
        var modal = document.getElementById('dptd-' + name);
        if (!modal) return;
        closeModal(false);
        previousFocus = trigger || document.activeElement;
        activeModal = modal;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        var focusable = modal.querySelector('input:not([type=hidden]), textarea, button:not([disabled])');
        if (focusable) window.setTimeout(function () { focusable.focus(); }, 20);
    }

    document.querySelectorAll('[data-open-modal]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (button.dataset.action && pinForm) pinForm.querySelector('[name="action"]').value = button.dataset.action;
            openModal(button.dataset.openModal, button);
        });
    });
    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', function () { closeModal(); });
    });
    overlays.forEach(function (overlay) {
        overlay.addEventListener('click', function (event) { if (event.target === overlay) closeModal(); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && activeModal) closeModal();
        if (event.key === 'Tab' && activeModal) {
            var focusable = Array.prototype.slice.call(activeModal.querySelectorAll('button:not([disabled]), input:not([type=hidden]), textarea, a[href]'));
            if (!focusable.length) return;
            var first = focusable[0], last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    pinFields.forEach(function (field, index) {
        field.addEventListener('input', function () {
            field.value = field.value.replace(/\D/g, '').slice(-1);
            if (field.value && pinFields[index + 1]) pinFields[index + 1].focus();
            if (pinError) pinError.hidden = true;
            if (pinValue) pinValue.value = pinFields.map(function (item) { return item.value; }).join('');
        });
        field.addEventListener('keydown', function (event) {
            if (event.key === 'Backspace' && !field.value && pinFields[index - 1]) pinFields[index - 1].focus();
            if (event.key === 'ArrowLeft' && pinFields[index - 1]) pinFields[index - 1].focus();
            if (event.key === 'ArrowRight' && pinFields[index + 1]) pinFields[index + 1].focus();
        });
        field.addEventListener('paste', function (event) {
            var pasted = (event.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            event.preventDefault();
            pasted.split('').forEach(function (digit, i) { if (pinFields[i]) pinFields[i].value = digit; });
            pinValue.value = pasted;
            if (pinFields[Math.min(pasted.length, 5)]) pinFields[Math.min(pasted.length, 5)].focus();
        });
    });

    if (pinSubmit) pinSubmit.addEventListener('click', function () {
        var value = pinFields.map(function (field) { return field.value; }).join('');
        pinValue.value = value;
        if (!/^\d{6}$/.test(value) || value !== '123456') {
            if (pinError) { pinError.hidden = false; pinError.textContent = value.length !== 6 ? 'Masukkan PIN enam angka.' : 'PIN salah. Coba lagi.'; }
            pinFields.forEach(function (field) { field.classList.add('is-invalid'); });
            if (pinFields[0]) pinFields[0].focus();
            return;
        }
        // TODO: Simulasi sukses client-side. PIN 123456 hanya dummy, bukan autentikasi atau tanda tangan sungguhan.
        closeModal(false);
        openModal('success', pinSubmit);
    });
    pinFields.forEach(function (field) { field.addEventListener('input', function () { pinFields.forEach(function (item) { item.classList.remove('is-invalid'); }); }); });
    var finish = document.getElementById('dptd-finish');
    if (finish && pinForm) finish.addEventListener('click', function () { pinForm.submit(); });

    document.querySelectorAll('.dptd-quick-option').forEach(function (button) {
        button.addEventListener('click', function () {
            var group = button.closest('.dptd-quick-options');
            group.querySelectorAll('.dptd-quick-option').forEach(function (item) { item.classList.remove('is-selected'); });
            button.classList.add('is-selected');
            var textarea = button.closest('form').querySelector('textarea');
            if (textarea && button.textContent.trim() !== 'Lainnya') textarea.value = button.textContent.trim();
            if (textarea) textarea.focus();
        });
    });
    document.addEventListener('submit', function (event) {
        if (event.target.matches('.dptd-dialog form') && event.target.querySelector('textarea') && !event.target.querySelector('textarea').value.trim()) {
            event.preventDefault();
            event.target.querySelector('textarea').focus();
            event.target.querySelector('textarea').setCustomValidity('Bagian ini wajib diisi.');
            event.target.querySelector('textarea').reportValidity();
        }
    });
})();
